<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

// FIXED: safe COUNT — kung wala ang table, ibabalik 'missing' sa halip na
// i-throw ang error at maging 503 kahit konektado ang database.
function serviceTableCount(PDO $pdo, string $table): int|string
{
    try {
        return (int)$pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
    } catch (Throwable $error) {
        error_log("Isla De Amor database.php table check failed ({$table}): " . $error->getMessage());
        return 'missing';
    }
}

try {
    $pdo = islaDatabase();
    $pdo->query('SELECT 1'); // tunay na connection check

if (APP_ENV === 'production') { echo json_encode(['ok' => true]); exit; }
    $packages = serviceTableCount($pdo, 'packages');
    $services = serviceTableCount($pdo, 'services');
    $contacts = serviceTableCount($pdo, 'message_threads');

http_response_code(200);
    echo json_encode([
        'ok'               => true,
        'database'         => 'connected',
        'name'             => 'isla_de_amor',
        'packages'         => $packages,
        'services'         => $services,
        'contact_messages' => $contacts,
        'checked'          => date('c'),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    error_log('Isla De Amor database connection failed: ' . $error->getMessage());
    http_response_code(503);
    echo json_encode([
        'ok'       => false,
        'database' => 'unavailable',
        'message'  => 'Check that MySQL is running and the database has been imported.',
    ], JSON_UNESCAPED_UNICODE);
}
