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
            $siteName = app_site_name();
            // Booking messages follow the website's administrator-managed identity.
            $mail->setFrom($config['from'], $siteName);
            $mail->addAddress((string)$job['client_email']);
            $date = $job['booking_date'] ?: 'To be arranged';
            if ($job['kind'] === 'confirmation') {
                $mail->Subject = 'Your ' . $siteName . ' booking is confirmed';
                $message = 'Your wedding booking has been confirmed by our team.';
                $closing = 'Please sign in to ' . $siteName . ' to view your booking details.';
            } else {
                $mail->Subject = 'Your ' . $siteName . ' wedding reminder';
                $message = 'This is a reminder of your confirmed wedding booking.';
                $closing = 'Please contact our team if you need assistance.';
            }
            $mail->AltBody = "Hello " . $job['client_name'] . ",\n\n" . $message
                . "\nBooking reference: " . $job['booking_code'] . "\nWedding date: " . $date
                . "\n\n" . $closing . "\n\nWebsite: " . $config['url'] . "/\n";
            $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $logo = '';
            $logoPath = app_path(app_site_logo_path());
            if (is_readable($logoPath)) {
                try {
                    if ($mail->addEmbeddedImage($logoPath, 'site-logo', '', 'base64', app_site_logo_mime_type())) {
                        $logo = '<img src="cid:site-logo" alt="' . $escape($siteName) . ' logo" style="max-width:180px;max-height:100px;width:auto;height:auto;">';
                    }
                } catch (Throwable $error) {
                    error_log('Booking email logo could not be attached.');
                }
            }
            $mail->isHTML(true);
            $mail->Body = '<!doctype html><html><body style="margin:0;padding:24px;background:#f7f2ef;color:#302b2b;">'
                . '<div style="max-width:560px;margin:0 auto;padding:28px;background:#ffffff;border-radius:12px;font-family:Georgia,serif;font-size:15px;line-height:1.65;color:#302b2b;">'
                . '<div style="text-align:center;"><a href="' . $escape($config['url'] . '/') . '" style="color:#49313a;text-decoration:none;">'
                . $logo . '<p style="font-family:Georgia,serif;font-size:26px;font-weight:normal;letter-spacing:1px;">' . $escape($siteName) . '</p></a></div>'
                . '<p>Hello ' . $escape((string)$job['client_name']) . ',</p><p>' . $escape($message) . '</p>'
                . '<p><strong>Booking reference:</strong> ' . $escape((string)$job['booking_code'])
                . '<br><strong>Wedding date:</strong> ' . $escape((string)$date) . '</p>'
                . '<p>' . $escape($closing) . '</p></div></body></html>';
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
