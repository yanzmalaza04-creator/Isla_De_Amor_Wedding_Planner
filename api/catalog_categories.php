<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

try {
    $pdo = islaDatabase();
    $rows = $pdo->query(
        "SELECT id, name, category, description, is_available, extra_data
         FROM services
         WHERE status = 'published'
         ORDER BY sort_order, category, id"
    )->fetchAll(PDO::FETCH_ASSOC);

    $categories = [];
    $labels = catalogCategoryLabels($rows);
    foreach ($rows as $row) {
        $category = strtolower(trim((string)($row['category'] ?? '')));
        if ($category === '') continue;
        if (in_array($category, ['add_ons', 'additional_services'], true)) $category = 'services';

        if (!isset($categories[$category])) {
            $categories[$category] = [
                'category' => $category,
                'label' => $labels[$category] ?? ucwords(str_replace(['_', '-'], ' ', $category)),
                'count' => 0,
            ];
        }
        $categories[$category]['count']++;
    }

    $services = [];
    foreach ($rows as $row) {
        $category = strtolower(trim((string)($row['category'] ?? '')));
        if (in_array($category, ['add_ons', 'additional_services'], true)) $category = 'services';
        $services[] = [
            'id' => (int)$row['id'],
            'name' => (string)$row['name'],
            'category' => $category,
            'category_label' => $labels[$category] ?? ucwords(str_replace(['_', '-'], ' ', $category)),
            'description' => (string)($row['description'] ?? ''),
            'is_available' => (int)$row['is_available'],
        ];
    }

    echo json_encode([
        'success' => true,
        'categories' => array_values($categories),
        'services' => $services,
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
