<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/session.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/calendar_blocks_store.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

$admin = $_SESSION['admin'] ?? null;
$adminId = (int)(is_array($admin) ? ($admin['id'] ?? 0) : 0);
$role = strtolower((string)(is_array($admin) ? ($admin['role'] ?? '') : ''));
$respond = static function (int $status, array $payload): never {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};
if ($adminId < 1 || !in_array($role, ['owner', 'admin'], true)) $respond(401, ['success'=>false, 'message'=>'Admin authentication required.']);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') $respond(405, ['success'=>false, 'message'=>'POST required.']);
$csrf = (string)($_SESSION['csrf_token'] ?? '');
$sentCsrf = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if ($csrf === '' || $sentCsrf === '' || !hash_equals($csrf, $sentCsrf)) $respond(403, ['success'=>false, 'message'=>'Your session expired. Reload the calendar and try again.']);

$input = json_decode((string)file_get_contents('php://input'), true);
$action = is_array($input) ? (string)($input['action'] ?? '') : '';
if (!in_array($action, ['block', 'unblock'], true)) $respond(422, ['success'=>false, 'message'=>'Choose a valid calendar action.']);
$rawDates = is_array($input['dates'] ?? null) ? $input['dates'] : [$input['date'] ?? ''];
if (!$rawDates || count($rawDates) > 62) $respond(422, ['success'=>false, 'message'=>'Select between 1 and 62 dates at a time.']);
$dates = [];
foreach ($rawDates as $value) {
    if (!is_string($value)) $respond(422, ['success'=>false, 'message'=>'Choose valid calendar dates.']);
    $value = trim($value);
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) $respond(422, ['success'=>false, 'message'=>'Choose valid calendar dates.']);
    $dates[$value] = $value;
}
$dates = array_values($dates);
sort($dates, SORT_STRING);
$reason = trim((string)($input['reason'] ?? ''));
$reason = function_exists('mb_substr') ? mb_substr($reason, 0, 255) : substr($reason, 0, 255);

$pdo = null;
$locks = [];
try {
    $pdo = islaDatabase();
    ensureCalendarBlocksTable($pdo);
    $lock = $pdo->prepare('SELECT GET_LOCK(:lock_name, 5)');
    foreach ($dates as $dateValue) {
        $lockName = 'ida_wedding_' . $dateValue;
        $lock->execute(['lock_name'=>$lockName]);
        if ((int)$lock->fetchColumn() !== 1) throw new RuntimeException('A selected date is being updated. Please try again.');
        $locks[] = $lockName;
    }

    if ($action === 'block') {
        $today = date('Y-m-d');
        foreach ($dates as $dateValue) {
            if ($dateValue < $today) throw new DomainException('Past dates cannot be blocked.');
        }
        $placeholders = implode(',', array_fill(0, count($dates), '?'));
        $booking = $pdo->prepare("SELECT wedding_date FROM bookings WHERE wedding_date IN ($placeholders) AND status NOT IN ('cancelled','rejected') LIMIT 1");
        $booking->execute($dates);
        $bookedDate = $booking->fetchColumn();
        if ($bookedDate) throw new DomainException('At least one selected date already has a booking. Remove booked dates from your selection and try again.');
    }

    $pdo->beginTransaction();
    if ($action === 'block') {
        $save = $pdo->prepare('INSERT INTO wedding_date_blocks (wedding_date, reason, blocked_by) VALUES (:date, :reason, :admin_id) ON DUPLICATE KEY UPDATE reason = VALUES(reason), blocked_by = VALUES(blocked_by)');
        foreach ($dates as $dateValue) $save->execute(['date'=>$dateValue, 'reason'=>$reason !== '' ? $reason : null, 'admin_id'=>$adminId]);
        $message = count($dates) === 1 ? 'Date marked unavailable.' : count($dates) . ' dates marked unavailable.';
    } else {
        $placeholders = implode(',', array_fill(0, count($dates), '?'));
        $remove = $pdo->prepare("DELETE FROM wedding_date_blocks WHERE wedding_date IN ($placeholders)");
        $remove->execute($dates);
        $message = count($dates) === 1 ? 'Date is available for booking again.' : count($dates) . ' dates are available for booking again.';
    }
    $pdo->commit();
    foreach ($locks as $lockName) { $release = $pdo->prepare('SELECT RELEASE_LOCK(:lock_name)'); $release->execute(['lock_name'=>$lockName]); }
    $respond(200, ['success'=>true, 'message'=>$message, 'dates'=>$dates]);
} catch (DomainException $error) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    foreach ($locks as $lockName) { try { $release = $pdo->prepare('SELECT RELEASE_LOCK(:lock_name)'); $release->execute(['lock_name'=>$lockName]); } catch (Throwable $ignored) {} }
    $respond(409, ['success'=>false, 'message'=>$error->getMessage()]);
} catch (Throwable $error) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    foreach ($locks as $lockName) { try { $release = $pdo->prepare('SELECT RELEASE_LOCK(:lock_name)'); $release->execute(['lock_name'=>$lockName]); } catch (Throwable $ignored) {} }
    $respond(503, ['success'=>false, 'message'=>$error instanceof RuntimeException ? $error->getMessage() : 'The calendar could not be updated. Please try again.']);
}
