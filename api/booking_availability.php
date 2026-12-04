<?php
declare(strict_types=1);
require_once __DIR__ . '/calendar_blocks_store.php';

/** Coordinate every booking writer and calendar block for the same date. */
function bookingAcquireDateLock(PDO $pdo, string $date): string
{
    $name = 'ida_wedding_' . $date;
    $lock = $pdo->prepare('SELECT GET_LOCK(?, 5)');
    $lock->execute([$name]);
    if ((int)$lock->fetchColumn() !== 1) {
        throw new DomainException('That date is being booked right now. Please try again.');
    }
    return $name;
}

/** Call only while holding the date lock, before writing a reserving booking. */
function bookingAssertDateAvailable(PDO $pdo, string $date, ?int $excludeBookingId = null): void
{
    $blocked = $pdo->prepare('SELECT 1 FROM wedding_date_blocks WHERE wedding_date = ? LIMIT 1');
    $blocked->execute([$date]);
    if ($blocked->fetchColumn() !== false) {
        throw new DomainException('That date is unavailable. Please select another wedding date.');
    }
    $sql = "SELECT id FROM bookings WHERE wedding_date = ? AND status NOT IN ('cancelled','rejected')";
    $params = [$date];
    if ($excludeBookingId !== null) { $sql .= ' AND id <> ?'; $params[] = $excludeBookingId; }
    $query = $pdo->prepare($sql . ' LIMIT 1');
    $query->execute($params);
    if ($query->fetchColumn() !== false) {
        throw new DomainException('That wedding date is already reserved. Please choose another available date.');
    }
}

function bookingReleaseDateLock(PDO $pdo, ?string $name): void
{
    if ($name === null) return;
    try { $release = $pdo->prepare('SELECT RELEASE_LOCK(?)'); $release->execute([$name]); }
    catch (Throwable $error) { error_log('Could not release booking date lock: ' . $error->getMessage()); }
}
