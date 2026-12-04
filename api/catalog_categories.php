<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

try {
    $pdo = islaDatabase();
    $rows = $pdo->query(
        "SELECT category, COUNT(*) AS service_count
         FROM services
         WHERE status = 'published' AND is_available = 1
         GROUP BY category
         ORDER BY MIN(sort_order), category"
    )->fetchAll(PDO::FETCH_ASSOC);

    $categories = [];
    foreach ($rows as $row) {
        $category = strtolower(trim((string)($row['category'] ?? '')));
        if ($category === '') continue;
        if (in_array($category, ['add_ons', 'additional_services'], true)) $category = 'services';

        $categories[$category] = [
            'category' => $category,
            'label' => ucwords(str_replace(['_', '-'], ' ', $category)),
            'count' => (int)($row['service_count'] ?? 0),
        ];
    }

    echo json_encode([
        'success' => true,
        'categories' => array_values($categories),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Public catalog categories error: ' . $error->getMessage());
    http_response_code(503);
    echo json_encode([
        'success' => false,
        'message' => 'Catalog categories are temporarily unavailable.',
        'categories' => [],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
