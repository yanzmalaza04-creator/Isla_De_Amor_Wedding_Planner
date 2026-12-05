<?php
/**
 * ISLA DE AMOR — DATABASE COMPATIBILITY WRAPPER
 * File: api/database.php
 */

require_once __DIR__ . '/../config/database.php';

if (!function_exists('serviceCatalogDb')) {
    function serviceCatalogDb(): PDO
    {
        return app_db();
    }
}

if (!function_exists('islaDatabase')) {
    function islaDatabase(): PDO
    {
        return app_db();
    }
}

/** Keep catalog category identifiers stable while retaining a readable label. */
function catalogCategoryKey(string $value): string
{
    return trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(trim($value))) ?? '', '_');
}

/** @return array<string, string> Category labels from the oldest matching service. */
function catalogCategoryLabels(array $rows): array
{
    $labels = [];
    $ids = [];
    foreach ($rows as $row) {
        $key = (string)($row['category'] ?? '');
        $extra = json_decode((string)($row['extra_data'] ?? ''), true);
        $label = is_array($extra) && is_string($extra['category_label'] ?? null) ? trim($extra['category_label']) : '';
        $id = (int)($row['id'] ?? 0);
        if ($label === '' || mb_strlen($label) > 100 || catalogCategoryKey($label) !== $key) continue;
        if (!isset($ids[$key]) || $id < $ids[$key]) {
            $labels[$key] = $label;
            $ids[$key] = $id;
        }
    }
    return $labels;
}
