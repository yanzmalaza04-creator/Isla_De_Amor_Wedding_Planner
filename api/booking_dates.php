<?php
declare(strict_types=1);
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/calendar_blocks_store.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
try {
    $pdo = islaDatabase();
    ensureCalendarBlocksTable($pdo);
    $rows = $pdo->query("SELECT wedding_date FROM bookings WHERE wedding_date >= CURRENT_DATE AND status NOT IN ('cancelled','rejected') GROUP BY wedding_date ORDER BY wedding_date")->fetchAll(PDO::FETCH_COLUMN);
    $blocked = $pdo->query('SELECT wedding_date FROM wedding_date_blocks WHERE wedding_date >= CURRENT_DATE ORDER BY wedding_date')->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode(['success'=>true, 'dates'=>array_values(array_unique(array_merge($rows, $blocked))), 'unavailableDates'=>$blocked]);
} catch (Throwable $e) { http_response_code(503); echo json_encode(['success'=>false,'dates'=>[],'unavailableDates'=>[]]); }
