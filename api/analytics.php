<?php
declare(strict_types=1);
// Optional first-party counters. No user IDs, addresses, URLs or form fields are recorded.
require_once dirname(__DIR__) . '/config/session.php';
header('Cache-Control: no-store');
if (getenv('APP_ANALYTICS') !== '1') { http_response_code(404); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if ($token === '' || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) { http_response_code(403); exit; }
if (isset($_POST['consent'])) {
    $_SESSION['analytics_allowed'] = $_POST['consent'] === 'accept';
    http_response_code(204); exit;
}
if (empty($_SESSION['analytics_allowed']) || ($_SERVER['HTTP_SEC_GPC'] ?? '') === '1' || ($_SERVER['HTTP_DNT'] ?? '') === '1') {
    http_response_code(403); exit;
}
$event = $_POST['event'] ?? '';
if (!in_array($event, ['homepage_visit','package_view','service_view','booking_click','booking_saved','inquiry_sent'], true)) { http_response_code(422); exit; }
$minute = intdiv(time(), 60);
if (($_SESSION['analytics_minute'] ?? null) !== $minute) {
    $_SESSION['analytics_minute'] = $minute;
    $_SESSION['analytics_count'] = 0;
}
if (++$_SESSION['analytics_count'] > 60) { http_response_code(429); exit; }
try {
    require_once dirname(__DIR__) . '/config/database.php';
    app_db()->prepare('INSERT INTO analytics_daily (event_day,event_name,total) VALUES (UTC_DATE(),?,1) ON DUPLICATE KEY UPDATE total=total+1')->execute([$event]);
    http_response_code(204);
} catch (Throwable $error) {
    error_log('Analytics counter unavailable.');
    http_response_code(503);
}
