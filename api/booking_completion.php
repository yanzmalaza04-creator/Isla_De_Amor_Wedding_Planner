<?php
declare(strict_types=1);

require_once __DIR__ . '/payment_accounting.php';

function bookingCompletePastDuePaid(PDO $pdo): int
{
    if ($pdo->inTransaction()) {
        throw new LogicException('Past-due booking completion must run outside an existing transaction.');
    }

    $today = (new DateTimeImmutable('today'))->format('Y-m-d');
    $verifiedPayment = paymentVerifiedSql('p', paymentRefundsAvailable($pdo));
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            "SELECT b.id, b.user_id, b.booking_code, b.status
             FROM bookings b
             WHERE b.status IN ('pending', 'confirmed')
               AND b.wedding_date < ?
               AND b.total_amount > 0
               AND (
                   SELECT COALESCE(SUM($verifiedPayment), 0)
                   FROM payments p
                   WHERE p.booking_id = b.id
               ) >= b.total_amount
             ORDER BY b.id
             FOR UPDATE"
        );
        $stmt->execute([$today]);
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$bookings) {
            $pdo->commit();
            return 0;
        }

        $update = $pdo->prepare(
            "UPDATE bookings SET status = 'completed'
             WHERE id = ? AND status = ?"
        );
        $event = $pdo->prepare(
            "INSERT INTO booking_status_events
                (booking_id, booking_code, user_id, actor_type, actor_id, old_status, new_status, event_type, details)
             VALUES (?, ?, ?, 'system', NULL, ?, 'completed', 'status_changed', ?)"
        );
        $completed = 0;
        foreach ($bookings as $booking) {
            $bookingId = (int)$booking['id'];
            $oldStatus = (string)$booking['status'];
            $update->execute([$bookingId, $oldStatus]);
            if ($update->rowCount() !== 1) {
                continue;
            }

            $event->execute([
                $bookingId,
                (string)$booking['booking_code'],
                $booking['user_id'] !== null ? (int)$booking['user_id'] : null,
                $oldStatus,
                'Automatically completed after the wedding date passed and verified payments covered the booking total.',
            ]);

            $completed++;
        }

        $pdo->commit();
        return $completed;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
