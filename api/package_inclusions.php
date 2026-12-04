<?php

declare(strict_types=1);

/** Match only named catalog items, never broad descriptions such as "gown assistance". */
function packageInclusionName(string $value): string
{
    $value = function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    $value = str_replace('&', ' and ', $value);
    return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? '');
}

function packageIncludedServiceIds($inclusions, array $catalog): array
{
    $decoded = json_decode((string)$inclusions, true);
    $entries = is_array($decoded) ? $decoded : (preg_split('/[\r\n,|]+/', (string)$inclusions) ?: []);
    $names = [];
    foreach ($entries as $entry) {
        if (!is_string($entry)) continue;
        $name = packageInclusionName($entry);
        if ($name !== '') $names[$name] = true;
    }
    $ids = [];
    foreach ($catalog as $service) {
        $category = (string)($service['category'] ?? '');
        if ($category === '' || $category === 'packages') continue;
        $name = packageInclusionName((string)($service['name'] ?? ''));
        if ($name !== '' && isset($names[$name])) $ids[] = (int)$service['id'];
    }
    return array_values(array_unique($ids));
}
