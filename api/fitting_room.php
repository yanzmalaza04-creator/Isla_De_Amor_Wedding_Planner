<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

try {
    $pdo = islaDatabase();
    $stmt = $pdo->query(
        "SELECT id, name, category, price, image_path, extra_data
         FROM services
         WHERE status = 'published'
           AND is_available = 1
           AND category IN ('gowns', 'suits')
         ORDER BY category, sort_order, id"
    );

    $outfits = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $extra = json_decode((string)($row['extra_data'] ?? ''), true);
        if (!is_array($extra)) {
            $extra = [];
        }

        $overlay = $extra['fitting_overlay'] ?? '';
        $sizes = $extra['fitting_sizes'] ?? [];
        if (!is_string($overlay)
            || !preg_match('#\Auploads/(?:gowns|suits)/[a-z0-9_-]+\.png\z#i', $overlay)
            || !is_file(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $overlay))) {
            $overlay = '';
        }

        $category = (string)$row['category'];
        $image = trim((string)($row['image_path'] ?? ''));
        $safeImage = preg_match('#\Aimages/[a-z0-9_-]+\.(?:png|jpe?g|webp|gif)\z#i', $image)
            || preg_match('#\Auploads/' . preg_quote($category, '#') . '/[a-z0-9_-]+\.(?:png|jpe?g|webp|gif)\z#i', $image);
        if (!$safeImage
            || !is_file(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $image))) {
            $image = '';
        }

        $sizes = is_array($sizes)
            ? array_values(array_unique(array_filter(
                array_map(static fn($size): string => strtoupper(trim((string)$size)), $sizes),
                static fn(string $size): bool => in_array($size, ['XS', 'S', 'M', 'L', 'XL', 'XXL'], true)
            )))
            : [];
        $sizesConfigured = count($sizes) > 0;
        if (!$sizes) {
            $sizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
        }

        $outfits[] = [
            'id' => (int)$row['id'],
            'name' => (string)$row['name'],
            'type' => $category,
            'price' => (float)$row['price'],
            'sizes' => $sizes,
            'overlay' => $overlay,
            'image' => $image,
            'has_overlay' => $overlay !== '',
            'sizes_configured' => $sizesConfigured,
        ];
    }

    echo json_encode([
        'success' => true,
        'outfits' => $outfits,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Virtual fitting room inventory read error: ' . $error->getMessage());
    http_response_code(503);
    echo json_encode([
        'success' => false,
        'message' => 'Fitting room inventory is temporarily unavailable.',
    ]);
}
