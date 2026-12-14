<?php
declare(strict_types=1);
require_once __DIR__ . '/reset_mail.php';
require_once __DIR__ . '/payment_accounting.php';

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

function bookingPaymentEmailSchemaAvailable(PDO $pdo): bool
{
    $stmt = $pdo->query(
        "SELECT COUNT(DISTINCT COLUMN_NAME)
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_email_jobs'
           AND (COLUMN_NAME = 'payment_id' OR (COLUMN_NAME = 'kind' AND COLUMN_TYPE LIKE '%payment_verified%'))"
    );
    return (int)$stmt->fetchColumn() === 2;
}

function bookingCongratulationsEmailSchemaAvailable(PDO $pdo): bool
{
    $stmt = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_email_jobs'
           AND COLUMN_NAME = 'kind' AND COLUMN_TYPE LIKE '%congratulations%'"
    );
    return (int)$stmt->fetchColumn() === 1;
}

function bookingCancellationEmailSchemaAvailable(PDO $pdo): bool
{
    $stmt = $pdo->prepare(
        "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_email_jobs'
           AND COLUMN_NAME = 'kind' LIMIT 1"
    );
    $stmt->execute();
    $columnType = $stmt->fetchColumn();
    return is_string($columnType) && strpos($columnType, "'cancellation'") !== false;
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

/** Queue a cancellation email alongside its status event. */
function queueBookingCancellation(PDO $pdo, int $bookingId, int $eventId): int
{
    if (!bookingEmailSchemaAvailable($pdo) || !bookingCancellationEmailSchemaAvailable($pdo)) {
        throw new BookingEmailSetupException('Booking cancellation email setup is incomplete. Apply the latest booking email database migration, then try again.');
    }
    $stmt = $pdo->prepare("INSERT INTO booking_email_jobs (booking_id,event_key,kind,status_event_id) VALUES (?,?,'cancellation',?)");
    $stmt->execute([$bookingId, 'cancellation:' . $eventId, $eventId]);
    return (int)$pdo->lastInsertId();
}

/** Queue one email per verified payment amount, including partial deposits. */
function queuePaymentVerifiedEmail(PDO $pdo, int $paymentId): int
{
    if (!bookingPaymentEmailSchemaAvailable($pdo)) {
        throw new BookingEmailSetupException('Booking email setup is incomplete. Apply the booking email database migration, then try again.');
    }

    $stmt = $pdo->prepare(
        "SELECT p.booking_id, p.status, p.amount, p.received_amount,
                b.user_id, b.booking_code
         FROM payments p
         INNER JOIN bookings b ON b.id = p.booking_id
         WHERE p.id = ? LIMIT 1"
    );
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$payment || !in_array($payment['status'], ['paid', 'partially_paid'], true)) {
        throw new DomainException('Only a verified payment can trigger a customer email.');
    }

    $received = $payment['status'] === 'paid' ? $payment['amount'] : $payment['received_amount'];
    if ($received === null) {
        throw new DomainException('The verified payment amount is unavailable.');
    }
    $amountKey = str_replace('.', '-', (string)$received);
    $eventKey = 'payment-verified:' . $paymentId . ':' . $payment['status'] . ':' . $amountKey;
    $stmt = $pdo->prepare(
        "UPDATE booking_email_jobs SET status='cancelled'
         WHERE payment_id = ? AND kind = 'payment_verified' AND status = 'pending'"
    );
    $stmt->execute([$paymentId]);
    $stmt = $pdo->prepare(
        "INSERT IGNORE INTO booking_email_jobs (booking_id, payment_id, event_key, kind)
         VALUES (?, ?, ?, 'payment_verified')"
    );
    $stmt->execute([(int)$payment['booking_id'], $paymentId, $eventKey]);
    $isNewEvent = $stmt->rowCount() === 1;
    $stmt = $pdo->prepare('SELECT id FROM booking_email_jobs WHERE event_key = ? LIMIT 1');
    $stmt->execute([$eventKey]);
    $jobId = (int)$stmt->fetchColumn();
    if ($jobId < 1) throw new RuntimeException('Payment email job could not be created.');
    if ($isNewEvent && (int)($payment['user_id'] ?? 0) > 0) {
        $refundsAvailable = paymentRefundsAvailable($pdo);
        $verifiedPayment = paymentVerifiedSql('verified_payment', $refundsAvailable);
        $balanceQuery = $pdo->prepare(
            "SELECT GREATEST(b.total_amount - COALESCE(SUM($verifiedPayment), 0), 0)
             FROM bookings b
             LEFT JOIN payments verified_payment ON verified_payment.booking_id = b.id
             WHERE b.id = ?
             GROUP BY b.id, b.total_amount"
        );
        $balanceQuery->execute([(int)$payment['booking_id']]);
        $balance = (float)$balanceQuery->fetchColumn();
        $title = $balance <= 0 ? 'Booking fully paid' : 'Payment verified';
        $message = 'We verified your payment of PHP ' . number_format((float)$received, 2)
            . ' for booking ' . (string)$payment['booking_code'] . '. ';
        $message .= $balance <= 0
            ? 'Your booking is fully paid.'
            : 'Your remaining balance is PHP ' . number_format($balance, 2) . '.';
        $notification = $pdo->prepare(
            "INSERT INTO notifications (user_id, title, body, type, link)
             VALUES (?, ?, ?, 'payment', ?)"
        );
        $notification->execute([
            (int)$payment['user_id'],
            $title,
            $message,
            'My_bookings.php#booking-' . (int)$payment['booking_id'],
        ]);
    }
    return $jobId;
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

    queueDueWeddingCongratulations($pdo, $today);
}

/** Queue one congratulations message per completed wedding date. */
function queueDueWeddingCongratulations(PDO $pdo, DateTimeImmutable $today): void
{
    if (!bookingCongratulationsEmailSchemaAvailable($pdo)) {
        throw new BookingEmailSetupException('Wedding congratulations require the updated booking email database migration.');
    }

    $select = $pdo->prepare(
        "SELECT id, user_id, booking_code, wedding_date
         FROM bookings
         WHERE status IN ('confirmed','completed') AND wedding_date < ?"
    );
    $select->execute([$today->format('Y-m-d')]);
    $insertEmail = $pdo->prepare(
        "INSERT IGNORE INTO booking_email_jobs (booking_id,event_key,kind,wedding_date)
         VALUES (?,?,'congratulations',?)"
    );
    $insertNotification = $pdo->prepare(
        "INSERT INTO notifications (user_id,title,body,type,link)
         VALUES (?,?,?,'booking',?)"
    );

    foreach ($select->fetchAll(PDO::FETCH_ASSOC) as $booking) {
        $bookingId = (int)$booking['id'];
        $weddingDate = (string)$booking['wedding_date'];
        $link = 'My_bookings.php#booking-' . $bookingId;
        $title = 'Congratulations on your wedding! Â· ' . (string)$booking['booking_code'];
        $body = 'We hope your wedding day was filled with love and joy. Thank you for celebrating with us.';

        $pdo->beginTransaction();
        try {
            $insertEmail->execute([
                $bookingId,
                'congratulations:' . $bookingId . ':' . $weddingDate,
                $weddingDate,
            ]);
            if ($insertEmail->rowCount() === 1 && !empty($booking['user_id'])) {
                $insertNotification->execute([(int)$booking['user_id'], $title, $body, $link]);
            }
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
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
        $refundsAvailable = paymentRefundsAvailable($pdo);
        $verifiedBookingPayments = paymentVerifiedSql('bp', $refundsAvailable);
        $find = $pdo->prepare("SELECT j.*, b.status AS booking_status, b.booking_code, b.client_name, b.client_email, b.wedding_date AS booking_date, b.total_amount AS booking_total,
            p.status AS payment_status, p.amount AS payment_amount, p.received_amount AS payment_received_amount, p.payment_method AS payment_method,
            (SELECT COALESCE(SUM($verifiedBookingPayments),0) FROM payments bp WHERE bp.booking_id=b.id) AS verified_booking_payments,
            (SELECT MAX(e.id) FROM booking_status_events e WHERE e.booking_id=b.id AND e.event_type IN ('created','admin_created','status_changed','customer_cancelled')) AS latest_event_id
            FROM booking_email_jobs j INNER JOIN bookings b ON b.id=j.booking_id
            LEFT JOIN payments p ON p.id=j.payment_id WHERE j.id=? LIMIT 1 FOR UPDATE");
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
        if ($job['kind'] === 'cancellation') {
            $isCurrent = $job['booking_status'] === 'cancelled'
                && (int)$job['status_event_id'] === (int)$job['latest_event_id'];
        }
        if ($job['kind'] === 'reminder') {
            $isCurrent = $isCurrent && $job['wedding_date'] === $job['booking_date'] && $job['wedding_date'] > date('Y-m-d')
                && (int)$job['status_event_id'] === (int)$job['latest_event_id'];
            $newer = $pdo->prepare("SELECT 1 FROM booking_email_jobs WHERE booking_id=? AND kind='reminder' AND wedding_date=? AND status_event_id=? AND reminder_days<? AND status IN ('pending','sending','sent') LIMIT 1");
            $newer->execute([(int)$job['booking_id'], $job['wedding_date'], (int)$job['status_event_id'], (int)$job['reminder_days']]);
            if ($newer->fetchColumn() !== false) $isCurrent = false;
        }
        if ($job['kind'] === 'payment_verified') {
            $isCurrent = $job['payment_id'] !== null
                && in_array($job['payment_status'], ['paid', 'partially_paid'], true)
                && ($job['payment_status'] !== 'partially_paid' || $job['payment_received_amount'] !== null);
        }
        if ($job['kind'] === 'congratulations') {
            $isCurrent = in_array($job['booking_status'], ['confirmed', 'completed'], true)
                && $job['wedding_date'] === $job['booking_date']
                && $job['booking_date'] < date('Y-m-d');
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
                $deposit = paymentDepositAmount((string)$job['booking_total']);
                $message = $deposit === null
                    ? 'Your wedding booking has been confirmed by our team. Please contact us to verify payment arrangements.'
                    : 'Your wedding booking is confirmed. A 50% deposit of PHP ' . number_format((float)$deposit, 2)
                        . ' is now due. The booking is not financially secured until the team verifies the payment.';
                $closing = 'Sign in to ' . $siteName . ' > My Bookings to submit GCash/bank proof, or contact the team to arrange cash/on-site payment. No online payment was processed by this website.';
            } elseif ($job['kind'] === 'cancellation') {
                $mail->Subject = 'Your ' . $siteName . ' booking was cancelled';
                $message = 'Your wedding booking has been cancelled by our team.';
                $closing = 'If you believe this was a mistake or have a question about any payment, please contact our team.';
            } elseif ($job['kind'] === 'reminder') {
                $mail->Subject = 'Your ' . $siteName . ' wedding reminder';
                $balance = max(0, (float)$job['booking_total'] - (float)$job['verified_booking_payments']);
                $message = 'This is a reminder of your confirmed wedding booking.';
                if ($balance > 0) {
                    $message .= ' PHP ' . number_format($balance, 2) . ' remains outstanding. Please complete payment before your wedding date.';
                    $closing = 'Sign in to ' . $siteName . ' > My Bookings to submit the remaining GCash/bank payment proof, or contact the team to arrange cash/on-site payment. The team must verify payment.';
                } else {
                    $closing = 'Your booking is fully paid. Please contact our team if you need assistance.';
                }
            } elseif ($job['kind'] === 'congratulations') {
                $mail->Subject = 'Congratulations on your wedding!';
                $message = 'Congratulations on your wedding! We hope your special day on '
                    . date('F j, Y', strtotime((string)$date)) . ' was filled with love and joy.';
                $closing = 'Thank you for celebrating with ' . $siteName . '. We wish you both a lifetime of happiness.';
            } else {
                $receivedAmount = $job['payment_status'] === 'paid'
                    ? $job['payment_amount']
                    : $job['payment_received_amount'];
                $remainingBalance = max(
                    0,
                    (float)$job['booking_total'] - (float)$job['verified_booking_payments'],
                );
                $message = 'Our team verified your payment of PHP '
                    . number_format((float)$receivedAmount, 2)
                    . ' via ' . (string)$job['payment_method'] . '.';
                if ($remainingBalance <= 0) {
                    $mail->Subject = 'Your ' . $siteName . ' booking is fully paid';
                    $message .= ' Your wedding booking is now fully paid.';
                    $closing = 'Thank you. Sign in to ' . $siteName . ' to view your booking receipt.';
                } else {
                    $mail->Subject = 'Payment verified for your ' . $siteName . ' booking';
                    $message .= ' PHP ' . number_format($remainingBalance, 2)
                        . ' remains outstanding and must be paid before your wedding date.';
                    $closing = 'Sign in to ' . $siteName . ' to view your updated booking balance.';
                }
            }
            $mail->AltBody = "Hello " . $job['client_name'] . ",\n\n" . $message
                . "\nBooking reference: " . $job['booking_code'] . "\nWedding date: " . $date
                . "\n\n" . $closing . "\n\n" . $siteName
                . "\nWebsite: " . $config['url'] . "/\n";
            $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $logo = '';
            $logoPath = app_path(app_site_logo_path());
            if (is_readable($logoPath)) {
                $logoUrl = $config['url'] . '/' . ltrim(app_site_logo_path(), '/');
                $logo = '<img src="' . $escape($logoUrl) . '" alt="' . $escape($siteName) . ' logo" style="display:block;max-width:180px;max-height:100px;width:auto;height:auto;margin:0 auto 10px;">';
            }
            $mail->isHTML(true);
            $preheader = '<span style="display:none!important;visibility:hidden;opacity:0;color:transparent;height:0;width:0;max-height:0;max-width:0;overflow:hidden;">'
                . $escape($message) . '</span>';
            $mail->Body = '<!doctype html><html><body style="margin:0;padding:24px;background:#f7f2ef;color:#302b2b;">'
                . '<div style="max-width:560px;margin:0 auto;padding:28px;background:#ffffff;border-radius:12px;font-family:Georgia,serif;font-size:15px;line-height:1.65;color:#302b2b;">'
                . $preheader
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
        } catch (MailConfigurationException $error) {
            $pdo->prepare("UPDATE booking_email_jobs SET status='pending',next_attempt_at=NULL WHERE id=? AND status='sending'")->execute([$jobId]);
            $pdo->commit();
            error_log('Booking email was not sent because mail configuration is incomplete.');
            return 'mail_not_configured';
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
