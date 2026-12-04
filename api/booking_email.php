<?php
declare(strict_types=1);
require_once __DIR__ . '/reset_mail.php';

class BookingEmailSetupException extends RuntimeException {}

/** Existing booking views stay available until the optional email migration is applied. */
function bookingEmailSchemaAvailable(PDO $pdo): bool
{
    try { $pdo->query('SELECT id FROM booking_email_jobs LIMIT 0'); return true; }
    catch (PDOException $error) {
        if ((int)($error->errorInfo[1] ?? 0) === 1146) return false;
        throw $error;
    }
}

/** Queued alongside the confirmed status event, inside the caller's transaction. */
function queueBookingConfirmation(PDO $pdo, int $bookingId, int $eventId): int
{
    if (!bookingEmailSchemaAvailable($pdo)) {
        throw new BookingEmailSetupException('Booking email setup is incomplete. Import the booking email database migration, then try again.');
    }
    $stmt = $pdo->prepare("INSERT INTO booking_email_jobs (booking_id,event_key,kind,status_event_id) VALUES (?,?,'confirmation',?)");
    $stmt->execute([$bookingId, 'confirmation:' . $eventId, $eventId]);
    return (int)$pdo->lastInsertId();
}

/** Read reminder offsets without requiring SMTP to be configured yet. */
function bookingReminderDays(): array
{
    $path = dirname(__DIR__) . '/config/mail.php';
    $settings = is_file($path) ? require $path : [];
    if (!is_array($settings)) $settings = [];
    $env = getenv('BOOKING_REMINDER_DAYS');
    $value = $env !== false && $env !== '' ? $env : ($settings['booking_reminder_days'] ?? [7, 1]);
    $entries = is_array($value) ? $value : explode(',', (string)$value);
    $days = [];
    foreach ($entries as $entry) {
        $item = filter_var(trim((string)$entry), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1, 'max_range'=>365]]);
        if ($item === false) throw new RuntimeException('Invalid booking reminder days configuration.');
        $days[(int)$item] = (int)$item;
    }
    if (!$days) throw new RuntimeException('At least one reminder day is required.');
    rsort($days, SORT_NUMERIC);
    return array_values($days);
}

/** Add due reminders once per booking, date and interval. $today is local business date. */
function queueDueBookingReminders(PDO $pdo, DateTimeImmutable $today, array $days): void
{
    $select = $pdo->prepare("SELECT b.id, b.wedding_date, COALESCE((SELECT MAX(e.id) FROM booking_status_events e WHERE e.booking_id=b.id AND e.event_type IN ('created','admin_created','status_changed','customer_cancelled')),0) AS event_id FROM bookings b WHERE b.status='confirmed' AND b.wedding_date=?");
    $insert = $pdo->prepare("INSERT IGNORE INTO booking_email_jobs (booking_id,event_key,kind,status_event_id,reminder_days,wedding_date) VALUES (?,?,'reminder',?,?,?)");
    foreach ($days as $offset) {
        $date = $today->modify('+' . (int)$offset . ' days')->format('Y-m-d');
        $select->execute([$date]);
        foreach ($select->fetchAll(PDO::FETCH_ASSOC) as $booking) {
            $id = (int)$booking['id'];
            $eventId = (int)$booking['event_id'];
            $insert->execute([$id, 'reminder:' . $id . ':' . $date . ':' . $offset . ':' . $eventId, $eventId, (int)$offset, $date]);
        }
    }
}

/** A single SMTP attempt. A queued failure remains eligible for a later retry. */
function deliverBookingEmail(PDO $pdo, int $jobId): string
{
    $lockName = 'ida_email_' . $jobId;
    $lock = $pdo->prepare('SELECT GET_LOCK(?, 0)');
    $lock->execute([$lockName]);
    if ((int)$lock->fetchColumn() !== 1) return 'queued';
    try {
        // Lock the booking while checking its status and handing the message to SMTP.
        // Status updates and cancellations then cannot commit in the middle of a send.
        $pdo->beginTransaction();
        $find = $pdo->prepare("SELECT j.*, b.status AS booking_status, b.booking_code, b.client_name, b.client_email, b.wedding_date AS booking_date,
            (SELECT MAX(e.id) FROM booking_status_events e WHERE e.booking_id=b.id AND e.event_type IN ('created','admin_created','status_changed','customer_cancelled')) AS latest_event_id
            FROM booking_email_jobs j INNER JOIN bookings b ON b.id=j.booking_id WHERE j.id=? LIMIT 1 FOR UPDATE");
        $find->execute([$jobId]); $job = $find->fetch(PDO::FETCH_ASSOC);
        if (!$job) { $pdo->commit(); return 'cancelled'; }
        if ($job['status'] === 'sending' && $job['last_attempt_at'] !== null) {
            $stale = $pdo->prepare('SELECT ? < UTC_TIMESTAMP() - INTERVAL 10 MINUTE');
            $stale->execute([$job['last_attempt_at']]);
            if ((int)$stale->fetchColumn() === 1) {
                // Holding the per-job lock proves no other sender is still working.
                $pdo->prepare("UPDATE booking_email_jobs SET status='pending',next_attempt_at=NULL WHERE id=? AND status='sending'")->execute([$jobId]);
                $job['status'] = 'pending';
                $job['next_attempt_at'] = null;
            }
        }
        if ($job['status'] !== 'pending') { $pdo->commit(); return $job['status'] === 'sent' ? 'sent' : 'queued'; }
        if ($job['next_attempt_at'] !== null) {
            $due = $pdo->prepare('SELECT ? <= UTC_TIMESTAMP()'); $due->execute([$job['next_attempt_at']]);
            if ((int)$due->fetchColumn() !== 1) { $pdo->commit(); return 'queued'; }
        }
        $isCurrent = $job['booking_status'] === 'confirmed';
        if ($job['kind'] === 'confirmation') $isCurrent = $isCurrent && (int)$job['status_event_id'] === (int)$job['latest_event_id'];
        if ($job['kind'] === 'reminder') {
            $isCurrent = $isCurrent && $job['wedding_date'] === $job['booking_date'] && $job['wedding_date'] > date('Y-m-d')
                && (int)$job['status_event_id'] === (int)$job['latest_event_id'];
            $newer = $pdo->prepare("SELECT 1 FROM booking_email_jobs WHERE booking_id=? AND kind='reminder' AND wedding_date=? AND status_event_id=? AND reminder_days<? AND status IN ('pending','sending','sent') LIMIT 1");
            $newer->execute([(int)$job['booking_id'], $job['wedding_date'], (int)$job['status_event_id'], (int)$job['reminder_days']]);
            if ($newer->fetchColumn() !== false) $isCurrent = false;
        }
        if (!$isCurrent) {
            $pdo->prepare("UPDATE booking_email_jobs SET status='cancelled' WHERE id=? AND status='pending'")->execute([$jobId]);
            $pdo->commit();
            return 'cancelled';
        }
        $claim = $pdo->prepare("UPDATE booking_email_jobs SET status='sending',attempts=attempts+1,last_attempt_at=UTC_TIMESTAMP() WHERE id=? AND status='pending'");
        $claim->execute([$jobId]);
        if ($claim->rowCount() !== 1) { $pdo->commit(); return 'queued'; }
        try {
            $config = resetMailConfig();
            $mail = configuredMailer($config);
            $mail->addAddress((string)$job['client_email']);
            $date = $job['booking_date'] ?: 'To be arranged';
            if ($job['kind'] === 'confirmation') {
                $mail->Subject = 'Your Isla De Amor booking is confirmed';
                $mail->Body = "Hello " . $job['client_name'] . ",\n\nYour wedding booking has been confirmed by our team.\n"
                    . "Booking reference: " . $job['booking_code'] . "\nWedding date: " . $date
                    . "\n\nPlease sign in to Isla De Amor to view your booking details.\n";
            } else {
                $mail->Subject = 'Your Isla De Amor wedding reminder';
                $mail->Body = "Hello " . $job['client_name'] . ",\n\nThis is a reminder of your confirmed wedding booking.\n"
                    . "Booking reference: " . $job['booking_code'] . "\nWedding date: " . $date
                    . "\n\nPlease contact our team if you need assistance.\n";
            }
            $mail->send();
            $pdo->prepare("UPDATE booking_email_jobs SET status='sent',sent_at=UTC_TIMESTAMP(),next_attempt_at=NULL WHERE id=? AND status='sending'")->execute([$jobId]);
            $pdo->commit();
            return 'sent';
        } catch (Throwable $error) {
            $pdo->prepare("UPDATE booking_email_jobs SET status='pending',next_attempt_at=UTC_TIMESTAMP() + INTERVAL 15 MINUTE WHERE id=? AND status='sending'")->execute([$jobId]);
            $pdo->commit();
            error_log('Booking email could not be sent; it remains queued.');
            return 'queued';
        }
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    } finally {
        try { $release=$pdo->prepare('SELECT RELEASE_LOCK(?)'); $release->execute([$lockName]); }
        catch (Throwable $error) { error_log('Unable to release booking email lock.'); }
    }
}
