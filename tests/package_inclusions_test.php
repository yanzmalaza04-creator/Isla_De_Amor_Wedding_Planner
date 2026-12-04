<?php

declare(strict_types=1);
require_once __DIR__ . '/../api/package_inclusions.php';

$catalog = [
    ['id' => 1, 'name' => 'Classic Black Suit', 'category' => 'suits'],
    ['id' => 2, 'name' => 'Classic Filipino Set', 'category' => 'food'],
    ['id' => 3, 'name' => 'Garden Ceremony Gown', 'category' => 'gowns'],
    ['id' => 4, 'name' => 'Modern Lace Gown', 'category' => 'gowns'],
    ['id' => 5, 'name' => 'Photography & Videography', 'category' => 'services'],
    ['id' => 6, 'name' => 'Classic Black Suit', 'category' => 'packages'],
    ['id' => 7, 'name' => 'Classic Black Suit Deluxe', 'category' => 'suits'],
];
$cases = [
    ['["Classic Black Suit", "Classic Filipino Set", "Garden Ceremony Gown"]', [1, 2, 3]],
    [" classic black suit | PHOTOGRAPHY and VIDEOGRAPHY\nUnknown item", [1, 5]],
    ['["Bridal Gown Assistance", "Suit", "Photography"]', []],
    ['', []],
];
foreach ($cases as [$inclusions, $expected]) {
    $actual = packageIncludedServiceIds($inclusions, $catalog);
    if ($actual !== $expected) {
        fwrite(STDERR, 'Unexpected inclusion match: ' . json_encode($actual) . PHP_EOL);
        exit(1);
    }
}
echo "Package inclusion matching passed.\n";
