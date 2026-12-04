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
if ($adminId < 1 || !in_array($role, ['owner', 'admin', 'staff'], true)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Admin authentication required.']);
    exit;
}
try {
    $pdo = islaDatabase();
    ensureCalendarBlocksTable($pdo);
    $rows = $pdo->query("SELECT wedding_date AS date, client_name AS name FROM bookings WHERE wedding_date IS NOT NULL AND status NOT IN ('cancelled','rejected') ORDER BY wedding_date ASC, client_name ASC")->fetchAll(PDO::FETCH_ASSOC);
    $blocked = $pdo->query('SELECT wedding_date AS date, reason FROM wedding_date_blocks ORDER BY wedding_date ASC')->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'bookings' => $rows, 'blockedDates' => $blocked], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $error) {
    http_response_code(503);
    echo json_encode(['success' => false, 'message' => 'Booking calendar is temporarily unavailable.']);
}
