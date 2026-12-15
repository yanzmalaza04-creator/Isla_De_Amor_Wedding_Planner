<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/api/booking_email.php';
require_once dirname(__DIR__) . '/api/booking_completion.php';
try {
    $pdo = app_db();
    $workerLock = $pdo->query("SELECT GET_LOCK('ida_booking_email_worker', 0)");
    if ((int)$workerLock->fetchColumn() !== 1) { echo "Booking email worker already running.\n"; exit(0); }
    bookingCompletePastDuePaid($pdo);
    queueDueBookingReminders($pdo, new DateTimeImmutable('today'), bookingReminderDays());
    // Do not send an older overdue reminder after a closer one has been queued.
    $pdo->exec("UPDATE booking_email_jobs older INNER JOIN booking_email_jobs newer ON newer.booking_id=older.booking_id AND newer.kind='reminder' AND newer.wedding_date=older.wedding_date AND newer.status_event_id=older.status_event_id AND newer.reminder_days<older.reminder_days AND newer.status IN ('pending','sending','sent') SET older.status='cancelled' WHERE older.kind='reminder' AND older.status='pending'");
    $jobs = $pdo->query("SELECT id FROM booking_email_jobs WHERE (status='pending' AND (next_attempt_at IS NULL OR next_attempt_at <= UTC_TIMESTAMP())) OR (status='sending' AND last_attempt_at < UTC_TIMESTAMP() - INTERVAL 10 MINUTE) ORDER BY id LIMIT 100")->fetchAll(PDO::FETCH_COLUMN);
    $sent = 0; $queued = 0; $notConfigured = 0;
    foreach ($jobs as $id) {
        $result = deliverBookingEmail($pdo, (int)$id);
        if ($result === 'sent') $sent++;
        elseif ($result === 'queued') $queued++;
        elseif ($result === 'mail_not_configured') $notConfigured++;
    }
    echo "Booking email run completed: {$sent} sent, {$queued} still queued, {$notConfigured} blocked by mail configuration.\n";
} catch (Throwable $error) {
    error_log('Booking email worker failed: ' . $error->getMessage());
    fwrite(STDERR, "Booking email run failed. Check the server configuration and logs.\n");
    exit(1);
}
