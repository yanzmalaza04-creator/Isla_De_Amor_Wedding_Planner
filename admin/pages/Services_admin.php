<?php
declare(strict_types=1);


/* ============================================================
   ISLA DE AMOR - ADMIN / SERVICES
   File: ADMIN/pages/Services_admin.php

   This file is BOTH the admin Services page and its JSON API.
   The Services admin page JavaScript is embedded below and
   calls `Services_admin.php` for every read and write, so the
   endpoint lives here rather than in a new file — no duplicate
   responsibility, no changed URL.

   GET  ?catalog=admin|public   -> list services
   POST action=save|publish|unpublish|draft|delete (+ CSRF)
============================================================ */

require_once dirname(__DIR__, 2) . '/config/admin.php';

require_once dirname(__DIR__, 2) . '/api/database.php';

/* ------------------------------------------------------------
   Helpers
------------------------------------------------------------ */
function svcJson(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function svcAdmin(): ?array
{
    $admin = $_SESSION['admin'] ?? null;
    if (!is_array($admin) || empty($admin['id'])) {
        return null;
    }
    return $admin;
}

function svcCanManage(?array $admin): bool
{
    return $admin !== null
        && in_array($admin['role'] ?? '', ['owner', 'admin'], true);
}

function svcValidateCsrf(): void
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $requestToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');

    if (
        !is_string($sessionToken) || $sessionToken === ''
        || !is_string($requestToken) || $requestToken === ''
        || !hash_equals($sessionToken, $requestToken)
    ) {
        svcJson(419, [
            'success' => false,
            'message' => 'Your session has expired. Please refresh the page and try again.',
        ]);
    }
}

/** Normalise a DB row into the shape the admin JS expects. */
function svcRow(array $row): array
{
    $images = json_decode((string)($row['gallery_images'] ?? ''), true);
    if (!is_array($images)) {
        $images = [];
    }
    $primary = (string)($row['image_path'] ?? '');
    if ($primary !== '' && !in_array($primary, $images, true)) {
        array_unshift($images, $primary);
    }
    $extra = json_decode((string)($row['extra_data'] ?? ''), true);
    if (!is_array($extra)) {
        $extra = [];
    }
    $guestCapacity = filter_var(
        $extra['guest_capacity'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 50000]]
    );
    $inclusionImages = is_array($extra['inclusion_images'] ?? null)
        ? $extra['inclusion_images']
        : [];
    $inclusionImages = array_filter(
        $inclusionImages,
        static fn($path, $name): bool => is_string($name) && trim($name) !== '' && is_string($path) && trim($path) !== '',
        ARRAY_FILTER_USE_BOTH
    );

    $freebies = json_decode((string)($row['freebies'] ?? ''), true);
    if (!is_array($freebies)) {
        $freebies = array_values(array_filter(array_map(
            'trim',
            preg_split('/[,\r\n|]+/', (string)($row['freebies'] ?? '')) ?: []
        )));
    }

    return [
        'id'           => (int)$row['id'],
        'service_key'  => (string)($row['service_key'] ?? ''),
        'name'         => (string)$row['name'],
        'description'  => (string)($row['description'] ?? ''),
        'category'     => in_array((string)$row['category'], ['add_ons', 'additional_services'], true) ? 'services' : (string)$row['category'],
        'category_label' => catalogCategoryLabels([$row])[(string)$row['category']] ?? '',
        'price'        => (float)$row['price'],
        'image_path'   => $primary,
        'images'       => array_values($images),
        'freebies'     => $freebies,
        'inclusions'   => is_array($extra['inclusions'] ?? null) ? $extra['inclusions'] : [],
        'inclusion_images' => $inclusionImages,
        'guest_capacity' => $guestCapacity === false ? null : $guestCapacity,
        'fitting_sizes' => is_array($extra['fitting_sizes'] ?? null) ? array_values($extra['fitting_sizes']) : [],
        'fitting_overlay_path' => is_string($extra['fitting_overlay'] ?? null) ? $extra['fitting_overlay'] : '',
        'featured'     => !empty($extra['featured']),
        'badge'        => (string)($extra['badge'] ?? ''),
        'icon'         => (string)($row['icon'] ?? ''),
        'status'       => (string)($row['status'] ?? 'draft'),
        'is_available' => (int)($row['is_available'] ?? 1),
        'sort_order'   => (int)($row['sort_order'] ?? 0),
    ];
}

function svcHomepageServiceSelections(PDO $pdo): array
{
    $keys = ['home_featured_services', 'index_featured_services'];
    $stmt = $pdo->prepare(
        'SELECT content_key, content_value FROM homepage_content WHERE content_key IN (?, ?)'
    );
    $stmt->execute($keys);
    $stored = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    $defaults = [
        'home_featured_services' => $pdo->query(
            "SELECT id FROM services WHERE status = 'published' ORDER BY sort_order, id"
        )->fetchAll(PDO::FETCH_COLUMN),
        'index_featured_services' => $pdo->query(
            "SELECT id FROM services WHERE status = 'published' AND is_available = 1 ORDER BY sort_order, id"
        )->fetchAll(PDO::FETCH_COLUMN),
    ];
    $selections = [];
    foreach ($keys as $key) {
        $raw = $stored[$key] ?? null;
        if (!is_string($raw)) {
            $raw = implode(',', array_map('intval', $defaults[$key]));
        }
        $selections[$key] = $raw === ''
            ? []
            : array_values(array_unique(array_filter(
                array_map('intval', explode(',', $raw)),
                static fn(int $id): bool => $id > 0
            )));
    }
    return $selections;
}

/** Return the storage folder for a validated catalog category. */
function svcCategoryFolder(string $category): string
{
    $builtInFolders = [
        'venues' => 'venues',
        'gowns' => 'gowns',
        'suits' => 'suits',
        'food' => 'food',
        'packages' => 'packages',
        'services' => 'services/additional_wedding_services',
        'honeymoon_experience' => 'services/honeymoon_experience',
        'romantic_extras' => 'services/special_romantic_extras',
    ];
    if (isset($builtInFolders[$category])) return $builtInFolders[$category];
    // Preserve a separate folder if a custom category has a built-in folder's label.
    if (in_array($category, ['additional_wedding_services', 'special_romantic_extras'], true)) {
        return 'services/' . $category . '__custom';
    }
    return 'services/' . $category;
}

function svcEnsureCategoryFolder(string $category): bool
{
    $folder = svcCategoryFolder($category);
    $root = UPLOADS_PATH;
    $dir = $root . '/' . $folder;
    // Never follow a category directory symlink outside the uploads tree.
    if (!is_dir($root) || is_link($root)) return false;
    if (str_starts_with($folder, 'services/') && is_link($root . '/services')) return false;
    if (is_link($dir)) return false;
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) return false;
    return is_dir($dir) && is_writable($dir);
}

/** Store one uploaded image, returning its project-relative path. */
function svcStoreUpload(array $file, string $category): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    $maxBytes = defined('UPLOAD_MAX_BYTES') ? UPLOAD_MAX_BYTES : (4 * 1024 * 1024);
    if (($file['size'] ?? 0) > $maxBytes) {
        return null;
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return null;
    }

    $info = @getimagesize($file['tmp_name']);
    $mime = $info['mime'] ?? '';
    if (!isset($allowed[$mime]) || !svcEnsureCategoryFolder($category)) {
        return null;
    }

    $folder = svcCategoryFolder($category);
    $name = basename($folder) . '-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOADS_PATH . '/' . $folder . '/' . $name)) {
        return null;
    }

    return 'uploads/' . $folder . '/' . $name;
}

function svcStoreFittingOverlay(array $file, string $category): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || ($file['size'] ?? 0) < 1
        || ($file['size'] ?? 0) > 4 * 1024 * 1024
        || !in_array($category, ['gowns', 'suits'], true)
        || empty($file['tmp_name'])
        || !is_uploaded_file((string)$file['tmp_name'])) {
        return null;
    }

    $image = @getimagesize((string)$file['tmp_name']);
    $bytes = @file_get_contents((string)$file['tmp_name']);
    if (!$image || ($image['mime'] ?? '') !== 'image/png'
        || !is_string($bytes) || strlen($bytes) < 33
        || substr($bytes, 0, 8) !== "\x89PNG\r\n\x1a\n") {
        return null;
    }

    $hasAlpha = ord($bytes[25]) === 4 || ord($bytes[25]) === 6;
    if (!$hasAlpha) {
        $offset = 8;
        $length = strlen($bytes);
        while ($offset + 12 <= $length) {
            $chunkLength = unpack('N', substr($bytes, $offset, 4))[1];
            $chunkType = substr($bytes, $offset + 4, 4);
            if ($chunkType === 'tRNS') {
                $hasAlpha = true;
                break;
            }
            if ($chunkType === 'IDAT' || $chunkType === 'IEND' || $chunkLength > $length - $offset - 12) {
                break;
            }
            $offset += 12 + $chunkLength;
        }
    }
    if (!$hasAlpha || !svcEnsureCategoryFolder($category)) {
        return null;
    }

    $name = $category . '-fitting-' . bin2hex(random_bytes(12)) . '.png';
    if (!move_uploaded_file((string)$file['tmp_name'], UPLOADS_PATH . '/' . $category . '/' . $name)) {
        return null;
    }
    return 'uploads/' . $category . '/' . $name;
}

/* ------------------------------------------------------------
   API: GET catalog
------------------------------------------------------------ */
$isApi = isset($_GET['catalog']) || ($_SERVER['REQUEST_METHOD'] === 'POST');

if ($isApi) {
    $admin = svcAdmin();
    $canManage = svcCanManage($admin);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $scope = ($_GET['catalog'] ?? '') === 'admin' ? 'admin' : 'public';

        if ($scope === 'admin' && !$canManage) {
            svcJson(401, [
                'success' => false,
                'message' => 'Administrator authentication required.',
            ]);
        }

        try {
            $pdo = islaDatabase();
            // One-time-safe normalization of legacy duplicate service categories.
            $pdo->exec("UPDATE services SET category = 'services' WHERE category IN ('add_ons', 'additional_services')");
            $pdo->exec("UPDATE services SET category = 'honeymoon_experience' WHERE service_key = 'honeymoon_resort' AND category = 'services'");
            $pdo->exec("UPDATE services SET category = 'romantic_extras' WHERE service_key IN ('fireworks', 'sky_lanterns', 'violin_perf') AND category = 'services'");

            // Auto-mirror packages from the packages table into services if not already present
            try {
                $packageRows = $pdo->query("SELECT package_code, name, description, price, image_path, inclusions, is_active, sort_order FROM packages")->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($packageRows)) {
                    $chkKeyStmt = $pdo->prepare("SELECT id FROM services WHERE service_key = :k1 OR service_key = :k2 LIMIT 1");
                    $insPkgStmt = $pdo->prepare(
                        "INSERT INTO services (service_key, name, category, description, price, image_path, freebies, status, is_available, sort_order)
                         VALUES (:key, :name, 'packages', :description, :price, :image, :freebies, :status, :avail, :sort)"
                    );
                    foreach ($packageRows as $pkg) {
                        $code = (string)$pkg['package_code'];
                        $pkgKey = 'pkg-' . $code;
                        $chkKeyStmt->execute(['k1' => $pkgKey, 'k2' => $code]);
                        if (!$chkKeyStmt->fetchColumn()) {
                            $insPkgStmt->execute([
                                'key' => $pkgKey,
                                'name' => (string)$pkg['name'],
                                'description' => (string)($pkg['description'] ?? ''),
                                'price' => (float)$pkg['price'],
                                'image' => (string)($pkg['image_path'] ?? ''),
                                'freebies' => (string)($pkg['inclusions'] ?? '[]'),
                                'status' => ((int)($pkg['is_active'] ?? 1) === 1) ? 'published' : 'unpublished',
                                'avail' => (int)($pkg['is_active'] ?? 1),
                                'sort' => (int)($pkg['sort_order'] ?? 0),
                            ]);
                        }
                    }
                }
            } catch (Throwable $syncError) {
                error_log('Isla De Amor package mirror notice: ' . $syncError->getMessage());
            }

            if ($scope === 'admin') {
                $rows = $pdo->query(
                    "SELECT id, service_key, name, description, category, price,
                            image_path, gallery_images, freebies, extra_data, icon,
                            status, is_available, sort_order
                     FROM services
                     ORDER BY sort_order, id"
                )->fetchAll();
            } else {
                $rows = $pdo->query(
                    "SELECT id, service_key, name, description, category, price,
                            image_path, gallery_images, freebies, extra_data, icon,
                            status, is_available, sort_order
                     FROM services
                     WHERE status = 'published' AND is_available = 1
                     ORDER BY sort_order, id"
                )->fetchAll();
            }

            $selections = svcHomepageServiceSelections($pdo);
            $homeIds = array_fill_keys($selections['home_featured_services'], true);
            $indexIds = array_fill_keys($selections['index_featured_services'], true);
            $services = array_map(static function (array $row) use ($homeIds, $indexIds): array {
                $service = svcRow($row);
                $service['show_on_home'] = isset($homeIds[$service['id']]);
                $service['show_on_index'] = isset($indexIds[$service['id']]);
                return $service;
            }, $rows);

            $stats = [
                'total'     => count($services),
                'published' => count(array_filter($services, static fn($s) => $s['status'] === 'published')),
                'draft'     => count(array_filter($services, static fn($s) => $s['status'] === 'draft')),
                'unpublished' => count(array_filter($services, static fn($s) => $s['status'] === 'unpublished')),
            ];

            svcJson(200, [
                'success'    => true,
                'message'    => 'Service catalog loaded.',
                'services'   => $services,
                'stats'      => $stats,
                'can_manage' => $canManage,
                'csrf_token' => admin_csrf_token(),
            ]);
        } catch (Throwable $error) {
            error_log('Isla De Amor admin services read error: ' . $error->getMessage());
            svcJson(503, [
                'success' => false,
                'message' => 'The service catalog could not be loaded. Please try again.',
            ]);
        }
    }

    /* ---------------- POST: writes ---------------- */
    if (!$canManage) {
        svcJson(401, [
            'success' => false,
            'message' => 'Administrator authentication required.',
        ]);
    }

    svcValidateCsrf();

    $action = (string)($_POST['action'] ?? '');

    try {
        $pdo = islaDatabase();

        if ($action === 'save') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $name = trim((string)($_POST['name'] ?? ''));
            $category = trim((string)($_POST['category'] ?? ''));
            $categoryInput = $category;
            $description = trim((string)($_POST['description'] ?? ''));
            $priceRaw = trim((string)($_POST['price'] ?? '0'));
            $freebies = trim((string)($_POST['freebies'] ?? ''));
            $inclusionsRaw = trim((string)($_POST['inclusions'] ?? ''));
            $inclusions = array_values(array_unique(array_filter(array_map(
                'trim',
                preg_split('/[,\\r\\n|]+/', $inclusionsRaw) ?: []
            ))));
            $badgeInput = $_POST['badge'] ?? '';
            if (!is_string($badgeInput)) {
                svcJson(422, ['success' => false, 'message' => 'Enter a valid service badge.']);
            }
            $badge = trim($badgeInput);
            $featured = (string)($_POST['featured'] ?? '0') === '1';
            $icon = trim((string)($_POST['icon'] ?? ''));
            $guestCapacityInput = $_POST['guest_capacity'] ?? '';
            if (!is_string($guestCapacityInput) && !is_int($guestCapacityInput)) {
                svcJson(422, ['success' => false, 'message' => 'Enter a valid estimated guest capacity.']);
            }
            $guestCapacityRaw = trim((string)$guestCapacityInput);
            $guestCapacity = $guestCapacityRaw === ''
                ? null
                : filter_var(
                    $guestCapacityRaw,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1, 'max_range' => 50000]]
                );
            $sortOrder = (int)($_POST['sort_order'] ?? 0);
            $status = (string)($_POST['status'] ?? 'draft');
            $isAvailable = (string)($_POST['is_available'] ?? '1') === '1' ? 1 : 0;
            $showOnHomeInput = $_POST['show_on_home'] ?? null;
            $showOnIndexInput = $_POST['show_on_index'] ?? null;
            if (!in_array($showOnHomeInput, ['0', '1'], true)
                || !in_array($showOnIndexInput, ['0', '1'], true)) {
                svcJson(422, ['success' => false, 'message' => 'Choose whether this service appears on Home and Index.']);
            }
            $showOnHome = $showOnHomeInput === '1';
            $showOnIndex = $showOnIndexInput === '1';

            if ($name === '' || mb_strlen($name) > 180) {
                svcJson(422, ['success' => false, 'message' => 'Enter a service name (max 180 characters).']);
            }
            if (mb_strlen($badge) > 40) {
                svcJson(422, ['success' => false, 'message' => 'The service badge must be 40 characters or fewer.']);
            }
            if ($guestCapacity === false) {
                svcJson(422, ['success' => false, 'message' => 'Estimated guest capacity must be a whole number between 1 and 50,000.']);
            }
            // Legacy category values are accepted from older forms, then saved
            // under the single canonical Additional Wedding Services category.
            if (in_array($category, ['add_ons', 'additional_services'], true)) {
                $category = 'services';
            }
            // Support both built-in and admin-created categories. Store a stable
            // lowercase slug so frontend filters and booking snapshots stay consistent.
            $category = catalogCategoryKey($category);
            if ($category === '' || strlen($category) > 100 || !preg_match('/^[a-z0-9][a-z0-9_]*$/', $category)) {
                svcJson(422, ['success' => false, 'message' => 'Enter a valid category name (letters and numbers only).']);
            }
            if (!is_numeric($priceRaw) || (float)$priceRaw < 0) {
                svcJson(422, ['success' => false, 'message' => 'Enter a valid price.']);
            }
            if (!in_array($status, ['draft', 'published', 'unpublished'], true)) {
                $status = 'draft';
            }

            $categoryLabel = null;
            $reservedCategories = ['venues', 'gowns', 'suits', 'food', 'packages', 'services', 'honeymoon_experience', 'romantic_extras'];
            if (!in_array($category, $reservedCategories, true)) {
                $labelInput = $_POST['category_label'] ?? $categoryInput;
                if (!is_string($labelInput) || mb_strlen(trim($labelInput)) > 100 || catalogCategoryKey($labelInput) !== $category) {
                    svcJson(422, ['success' => false, 'message' => 'Enter a valid category name (max 100 characters).']);
                }
                $categoryLookup = $pdo->prepare('SELECT id, category, extra_data FROM services WHERE category = :category ORDER BY id');
                $categoryLookup->execute(['category' => $category]);
                $existingLabels = catalogCategoryLabels($categoryLookup->fetchAll(PDO::FETCH_ASSOC));
                $categoryLabel = $existingLabels[$category] ?? trim($labelInput);
            }

            $price = number_format((float)$priceRaw, 2, '.', '');

            $previousService = null;
            if ($id !== false && $id !== null) {
                $previousLookup = $pdo->prepare('SELECT service_key, category, extra_data FROM services WHERE id = :id');
                $previousLookup->execute(['id' => (int)$id]);
                $previousService = $previousLookup->fetch(PDO::FETCH_ASSOC);
                if (!$previousService) {
                    svcJson(404, ['success' => false, 'message' => 'That service no longer exists.']);
                }
            }
            $previousExtraData = json_decode((string)($previousService['extra_data'] ?? ''), true);
            if (!is_array($previousExtraData)) {
                $previousExtraData = [];
            }
            $previousInclusionImages = is_array($previousExtraData['inclusion_images'] ?? null)
                ? $previousExtraData['inclusion_images']
                : [];
            $previousInclusionImagePaths = array_values(array_filter(
                $previousInclusionImages,
                static fn($path): bool => is_string($path) && trim($path) !== ''
            ));
            $fittingSizesInput = $_POST['fitting_sizes'] ?? '';
            if (!is_string($fittingSizesInput)) {
                svcJson(422, ['success' => false, 'message' => 'Choose valid fitting sizes.']);
            }
            $fittingSizes = array_values(array_unique(array_filter(array_map(
                static fn(string $size): string => strtoupper(trim($size)),
                preg_split('/[,\\s]+/', $fittingSizesInput) ?: []
            ))));
            $allowedFittingSizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
            if (array_diff($fittingSizes, $allowedFittingSizes)) {
                svcJson(422, ['success' => false, 'message' => 'Use only XS, S, M, L, XL or XXL for fitting sizes.']);
            }
            $createdUploads = [];
            $fittingOverlay = (string)($previousExtraData['fitting_overlay'] ?? '');
            if (isset($_FILES['fitting_overlay']) && (int)($_FILES['fitting_overlay']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                if (!in_array($category, ['gowns', 'suits'], true)) {
                    svcJson(422, ['success' => false, 'message' => 'Fitting overlays can only be added to gowns or suits.']);
                }
                $storedOverlay = svcStoreFittingOverlay($_FILES['fitting_overlay'], $category);
                if ($storedOverlay === null) {
                    svcJson(422, ['success' => false, 'message' => 'Upload a transparent PNG under 4 MB for the fitting overlay.']);
                }
                $fittingOverlay = $storedOverlay;
                $createdUploads[] = $storedOverlay;
            }
            if ((string)($_POST['remove_fitting_overlay'] ?? '0') === '1') {
                $fittingOverlay = '';
            }

            $inclusionImageItemsProvided = array_key_exists('inclusion_image_items', $_POST);
            $inclusionImageItems = [];
            $inclusionUpload = $_FILES['inclusion_image_uploads'] ?? [];
            if (!is_array($inclusionUpload)) {
                $inclusionUpload = [];
            }
            if ($inclusionImageItemsProvided) {
                if (!is_string($_POST['inclusion_image_items'])) {
                    svcJson(422, ['success' => false, 'message' => 'The inclusion photo list is invalid.']);
                }
                $decodedItems = json_decode($_POST['inclusion_image_items'], true);
                if (!is_array($decodedItems) || count($decodedItems) > 30) {
                    svcJson(422, ['success' => false, 'message' => 'The inclusion photo list is invalid.']);
                }
                $inclusionImageItems = array_values($decodedItems);
                $seenInclusionNames = [];
                $inclusionUploadCount = 0;
                foreach ($inclusionImageItems as $index => $item) {
                    if (!is_array($item)) {
                        svcJson(422, ['success' => false, 'message' => 'Each inclusion photo needs a valid item name.']);
                    }
                    $itemNameValue = $item['name'] ?? '';
                    if (!is_string($itemNameValue)) {
                        svcJson(422, ['success' => false, 'message' => 'Each inclusion photo needs a valid item name.']);
                    }
                    $itemName = trim($itemNameValue);
                    $existingImage = $item['image'] ?? '';
                    $fileError = (int)($inclusionUpload['error'][$index] ?? UPLOAD_ERR_NO_FILE);
                    if (!is_string($existingImage)) {
                        svcJson(422, ['success' => false, 'message' => 'An inclusion photo path is invalid.']);
                    }
                    $existingImage = trim($existingImage);
                    if ($itemName === '') {
                        if ($existingImage !== '' || $fileError !== UPLOAD_ERR_NO_FILE) {
                            svcJson(422, ['success' => false, 'message' => 'Enter the inclusion name for each photo.']);
                        }
                        continue;
                    }
                    if ((function_exists('mb_strlen') ? mb_strlen($itemName) : strlen($itemName)) > 180) {
                        svcJson(422, ['success' => false, 'message' => 'Inclusion names must be 180 characters or fewer.']);
                    }
                    $nameKey = strtolower($itemName);
                    if (isset($seenInclusionNames[$nameKey])) {
                        svcJson(422, ['success' => false, 'message' => 'Each inclusion photo must use a unique inclusion name.']);
                    }
                    $seenInclusionNames[$nameKey] = true;
                    if ($existingImage !== '' && !in_array($existingImage, $previousInclusionImagePaths, true)) {
                        svcJson(422, ['success' => false, 'message' => 'An existing inclusion photo is no longer available.']);
                    }
                    if ($fileError !== UPLOAD_ERR_NO_FILE) {
                        if ($fileError !== UPLOAD_ERR_OK) {
                            svcJson(422, ['success' => false, 'message' => 'An inclusion photo could not be uploaded. Please try again.']);
                        }
                        $inclusionUploadCount++;
                        if ($inclusionUploadCount > 15) {
                            svcJson(422, ['success' => false, 'message' => 'Upload no more than 15 inclusion photos at a time.']);
                        }
                    }
                }
                $gallerySizes = $_FILES['images']['size'] ?? [];
                $inclusionSizes = $inclusionUpload['size'] ?? [];
                $newUploadBytes = 0;
                foreach ([$gallerySizes, $inclusionSizes] as $sizes) {
                    if (!is_array($sizes)) {
                        continue;
                    }
                    foreach ($sizes as $size) {
                        if (is_numeric($size)) {
                            $newUploadBytes += (int)$size;
                        }
                    }
                }
                if ($newUploadBytes > 35 * 1024 * 1024) {
                    svcJson(422, ['success' => false, 'message' => 'Keep the total new images under 35 MB per save.']);
                }
            } elseif (!empty($inclusionUpload['name'])) {
                svcJson(422, ['success' => false, 'message' => 'The inclusion photo list is missing. Refresh the page and try again.']);
            }

            /* retained images sent by the editor */
            $retained = json_decode((string)($_POST['existing_images'] ?? '[]'), true);
            if (!is_array($retained)) {
                $retained = [];
            }
            foreach ($retained as $path) {
                if (!is_string($path)) {
                    svcJson(422, ['success' => false, 'message' => 'Existing service images must use local upload paths.']);
                }
                $path = trim((string)$path);
                $normalisedPath = str_replace('\\', '/', $path);
                if (
                    preg_match('/\A[a-z][a-z0-9+.-]*:/i', $path) ||
                    str_starts_with($normalisedPath, '//') ||
                    parse_url($path, PHP_URL_HOST) !== null
                ) {
                    svcJson(422, ['success' => false, 'message' => 'Existing service images must use local upload paths.']);
                }
            }
            $retained = array_values(array_filter(array_map(
                static function ($path): string {
                    $path = str_replace('\\', '/', ltrim((string)$path, '/'));
                    if ($path === '' || in_array('..', explode('/', $path), true)) {
                        return '';
                    }
                    return $path;
                },
                $retained
            )));

            // Create category folders even when the service has no image yet.
            $separateServiceFolders = ['services', 'honeymoon_experience', 'romantic_extras'];
            if ((!in_array($category, $reservedCategories, true) || in_array($category, $separateServiceFolders, true)) && !svcEnsureCategoryFolder($category)) {
                svcJson(503, ['success' => false, 'message' => 'Unable to create the category image folder. Check uploads folder permissions.']);
            }

            /* New uploads are routed by the selected catalog category. */
            if (!empty($_FILES['images']['name'][0])) {
                $count = count($_FILES['images']['name']);
                for ($i = 0; $i < $count && $i < 5; $i++) {
                    $stored = svcStoreUpload([
                        'name'     => $_FILES['images']['name'][$i],
                        'type'     => $_FILES['images']['type'][$i],
                        'tmp_name' => $_FILES['images']['tmp_name'][$i],
                        'error'    => $_FILES['images']['error'][$i],
                        'size'     => $_FILES['images']['size'][$i],
                    ], $category);
                    if ($stored === null) {
                        foreach ($createdUploads as $created) @unlink(APP_ROOT . '/' . $created);
                        svcJson(422, ['success' => false, 'message' => 'The image could not be uploaded. Choose a valid image of up to 4 MB and try again.']);
                    }
                    $createdUploads[] = $stored;
                    $retained[] = $stored;
                }
            }

            $inclusionImages = $previousInclusionImages;
            if ($inclusionImageItemsProvided) {
                $inclusionImages = [];
                foreach ($inclusionImageItems as $index => $item) {
                    $itemName = trim((string)($item['name'] ?? ''));
                    if ($itemName === '') {
                        continue;
                    }
                    $existingImage = trim((string)($item['image'] ?? ''));
                    $fileError = (int)($inclusionUpload['error'][$index] ?? UPLOAD_ERR_NO_FILE);
                    if ($fileError !== UPLOAD_ERR_NO_FILE) {
                        $stored = svcStoreUpload([
                            'name'     => $inclusionUpload['name'][$index] ?? '',
                            'type'     => $inclusionUpload['type'][$index] ?? '',
                            'tmp_name' => $inclusionUpload['tmp_name'][$index] ?? '',
                            'error'    => $fileError,
                            'size'     => $inclusionUpload['size'][$index] ?? 0,
                        ], $category);
                        if ($stored === null) {
                            foreach ($createdUploads as $created) @unlink(APP_ROOT . '/' . $created);
                            svcJson(422, ['success' => false, 'message' => 'Each inclusion photo must be a valid image up to 4 MB.']);
                        }
                        $createdUploads[] = $stored;
                        $existingImage = $stored;
                    }
                    if ($existingImage !== '') {
                        $inclusionImages[$itemName] = $existingImage;
                    }
                }
            }

            $retained = array_slice(array_values(array_unique($retained)), 0, 5);
            $primary = $retained[0] ?? null;
            $gallery = $retained ? json_encode($retained, JSON_UNESCAPED_SLASHES) : null;
            $freebiesJson = $freebies !== ''
                ? json_encode(array_values(array_filter(array_map('trim', preg_split('/[,\r\n|]+/', $freebies) ?: []))), JSON_UNESCAPED_UNICODE)
                : null;

            $extraData = [];
            if ($previousService && !empty($previousService['extra_data'])) {
                $decodedExtra = json_decode((string)$previousService['extra_data'], true);
                if (is_array($decodedExtra)) {
                    $extraData = $decodedExtra;
                }
            }
            $extraData['inclusions'] = $inclusions;
            if ($guestCapacity === null) {
                unset($extraData['guest_capacity']);
            } else {
                $extraData['guest_capacity'] = $guestCapacity;
            }
            if (in_array($category, ['gowns', 'suits'], true) && $fittingSizes) {
                $extraData['fitting_sizes'] = $fittingSizes;
            } else {
                unset($extraData['fitting_sizes']);
            }
            if ($fittingOverlay !== '' && in_array($category, ['gowns', 'suits'], true)) {
                $extraData['fitting_overlay'] = $fittingOverlay;
            } else {
                unset($extraData['fitting_overlay']);
            }
            if ($inclusionImageItemsProvided) {
                $extraData['inclusion_images'] = $inclusionImages;
            }
            $extraData['featured'] = $featured;
            $extraData['badge'] = $badge;
            if ($categoryLabel !== null) {
                $extraData['category_label'] = $categoryLabel;
            } else {
                unset($extraData['category_label']);
            }
            $extraDataJson = json_encode($extraData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $pdo->beginTransaction();
            if ($id !== false && $id !== null) {
                $stmt = $pdo->prepare(
                    'UPDATE services SET
                        name = :name, category = :category, description = :description,
                        price = :price, image_path = :image_path, gallery_images = :gallery,
                        freebies = :freebies, extra_data = :extra_data, icon = :icon, status = :status,
                        is_available = :is_available, sort_order = :sort_order
                     WHERE id = :id'
                );
                $stmt->execute([
                    'name' => $name,
                    'category' => $category,
                    'description' => $description,
                    'price' => $price,
                    'image_path' => $primary,
                    'gallery' => $gallery,
                    'freebies' => $freebiesJson,
                    'extra_data' => $extraDataJson,
                    'icon' => $icon !== '' ? $icon : null,
                    'status' => $status,
                    'is_available' => $isAvailable,
                    'sort_order' => $sortOrder,
                    'id' => (int)$id,
                ]);
                $message = 'Service updated successfully.';
            } else {
                $prefix = ($category === 'packages') ? 'pkg-' : 'svc-';
                $key = $prefix . bin2hex(random_bytes(6));
                $stmt = $pdo->prepare(
                    'INSERT INTO services
                        (service_key, name, category, description, price, image_path,
                         gallery_images, freebies, extra_data, icon, status, is_available, sort_order)
                     VALUES
                        (:key, :name, :category, :description, :price, :image_path,
                         :gallery, :freebies, :extra_data, :icon, :status, :is_available, :sort_order)'
                );
                $stmt->execute([
                    'key' => $key,
                    'name' => $name,
                    'category' => $category,
                    'description' => $description,
                    'price' => $price,
                    'image_path' => $primary,
                    'gallery' => $gallery,
                    'freebies' => $freebiesJson,
                    'extra_data' => $extraDataJson,
                    'icon' => $icon !== '' ? $icon : null,
                    'status' => $status,
                    'is_available' => $isAvailable,
                    'sort_order' => $sortOrder,
                ]);
                $message = 'Service added successfully.';
            }
            $savedServiceId = ($id !== false && $id !== null)
                ? (int)$id
                : (int)$pdo->lastInsertId();
            $serviceSelections = svcHomepageServiceSelections($pdo);
            foreach ([
                'home_featured_services' => $showOnHome,
                'index_featured_services' => $showOnIndex,
            ] as $settingKey => $shouldDisplay) {
                $selectedIds = $serviceSelections[$settingKey];
                $selectedIds = $shouldDisplay
                    ? array_values(array_unique(array_merge($selectedIds, [$savedServiceId])))
                    : array_values(array_diff($selectedIds, [$savedServiceId]));
                sort($selectedIds, SORT_NUMERIC);
                $saveSelection = $pdo->prepare(
                    'INSERT INTO homepage_content (content_key, content_value) VALUES (?, ?)
                     ON DUPLICATE KEY UPDATE content_value = VALUES(content_value)'
                );
                $saveSelection->execute([$settingKey, implode(',', $selectedIds)]);
            }

            /* Packages are mirrored in services for the admin editor and in
               packages for the booking flow. Keep both records in one write. */
            if ($previousService && $previousService['category'] === 'packages' && $category !== 'packages') {
                $oldPackageCode = preg_replace('/^pkg-/', '', (string)$previousService['service_key']);
                $removeOldPackage = $pdo->prepare('DELETE FROM packages WHERE package_code = :code OR package_code = :raw_key');
                $removeOldPackage->execute(['code' => $oldPackageCode, 'raw_key' => $previousService['service_key']]);
            }

            if ($category === 'packages') {
                if ($id !== false && $id !== null) {
                    $packageCode = (string)($previousService['service_key'] ?? '');
                } else {
                    $packageCode = $key ?? ('pkg-' . bin2hex(random_bytes(6)));
                }
                $cleanPackageCode = preg_replace('/^pkg-/', '', $packageCode);
                if (!$cleanPackageCode) {
                    $cleanPackageCode = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $name), '_'));
                }
                if (!$cleanPackageCode) {
                    $cleanPackageCode = 'pkg_' . bin2hex(random_bytes(4));
                }
                $packageInclusions = $freebiesJson ?: '[]';
                $packageActive = ($status === 'published' && $isAvailable === 1) ? 1 : 0;
                $packageStmt = $pdo->prepare(
                    'INSERT INTO packages
                        (package_code, name, description, price, image_path, inclusions, is_active, is_featured, sort_order)
                     VALUES (:code, :name, :description, :price, :image, :inclusions, :active, 0, :sort)
                     ON DUPLICATE KEY UPDATE
                        name = VALUES(name), description = VALUES(description),
                        price = VALUES(price), image_path = VALUES(image_path),
                        inclusions = VALUES(inclusions), is_active = VALUES(is_active),
                        sort_order = VALUES(sort_order)'
                );
                $packageStmt->execute([
                    'code' => $cleanPackageCode,
                    'name' => $name,
                    'description' => $description,
                    'price' => $price,
                    'image' => $primary,
                    'inclusions' => $packageInclusions,
                    'active' => $packageActive,
                    'sort' => $sortOrder,
                ]);
            }

            $pdo->commit();
            svcJson(200, ['success' => true, 'message' => $message, 'data' => []]);
        }

        if (in_array($action, ['publish', 'unpublish', 'draft'], true)) {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false || $id === null) {
                svcJson(422, ['success' => false, 'message' => 'Invalid service.']);
            }
            $map = ['publish' => 'published', 'unpublish' => 'unpublished', 'draft' => 'draft'];
            $packageKeyStmt = $pdo->prepare('SELECT service_key, category, is_available FROM services WHERE id = :id');
            $packageKeyStmt->execute(['id' => (int)$id]);
            $packageRow = $packageKeyStmt->fetch(PDO::FETCH_ASSOC);
            if (!$packageRow) {
                svcJson(404, ['success' => false, 'message' => 'That service no longer exists.']);
            }

            $pdo->beginTransaction();
            $stmt = $pdo->prepare('UPDATE services SET status = :status WHERE id = :id');
            $stmt->execute(['status' => $map[$action], 'id' => (int)$id]);

            $packageKeyStmt = $pdo->prepare('SELECT service_key, category, is_available FROM services WHERE id = :id');
            $packageKeyStmt->execute(['id' => (int)$id]);
            $packageRow = $packageKeyStmt->fetch(PDO::FETCH_ASSOC);
            if ($packageRow && $packageRow['category'] === 'packages') {
                $packageCode = preg_replace('/^pkg-/', '', (string)$packageRow['service_key']);
                $active = ($map[$action] === 'published' && (int)$packageRow['is_available'] === 1) ? 1 : 0;
                $syncPackage = $pdo->prepare('UPDATE packages SET is_active = :active WHERE package_code = :code OR package_code = :raw_key');
                $syncPackage->execute(['active' => $active, 'code' => $packageCode, 'raw_key' => $packageRow['service_key']]);
            }

            $pdo->commit();
            svcJson(200, [
                'success' => true,
                'message' => 'Service status updated successfully.',
                'data' => ['status' => $map[$action]],
            ]);
        }

        if ($action === 'delete') {
            if (trim((string)($_POST['confirm_word'] ?? '')) !== 'DELETE') svcJson(422, ['success' => false, 'message' => 'Deletion confirmation is required.']);
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false || $id === null) {
                svcJson(422, ['success' => false, 'message' => 'Invalid service.']);
            }

            $lookup = $pdo->prepare('SELECT service_key, category, is_available FROM services WHERE id = :id');
            $lookup->execute(['id' => (int)$id]);
            $deletedService = $lookup->fetch(PDO::FETCH_ASSOC);
            if (!$deletedService) {
                svcJson(404, ['success' => false, 'message' => 'That service no longer exists.']);
            }
            $pdo->beginTransaction();
            /* Keep the package catalog in sync with its admin service record. */
            if ($deletedService['category'] === 'packages') {
                $packageCode = preg_replace('/^pkg-/', '', (string)$deletedService['service_key']);
                $removePackage = $pdo->prepare('DELETE FROM packages WHERE package_code = :code OR package_code = :raw_key');
                $removePackage->execute(['code' => $packageCode, 'raw_key' => $deletedService['service_key']]);
            }

            /* booking_items.service_id is ON DELETE SET NULL, so history survives. */
            $stmt = $pdo->prepare('DELETE FROM services WHERE id = :id');
            $stmt->execute(['id' => (int)$id]);

            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                svcJson(404, ['success' => false, 'message' => 'That service no longer exists.']);
            }

            $serviceSelections = svcHomepageServiceSelections($pdo);
            foreach ($serviceSelections as $settingKey => $selectedIds) {
                $selectedIds = array_values(array_diff($selectedIds, [(int)$id]));
                sort($selectedIds, SORT_NUMERIC);
                $saveSelection = $pdo->prepare(
                    'INSERT INTO homepage_content (content_key, content_value) VALUES (?, ?)
                     ON DUPLICATE KEY UPDATE content_value = VALUES(content_value)'
                );
                $saveSelection->execute([$settingKey, implode(',', $selectedIds)]);
            }

            $pdo->commit();
            svcJson(200, ['success' => true, 'message' => 'Service deleted successfully.', 'data' => []]);
        }

        svcJson(400, ['success' => false, 'message' => 'Unknown action.']);
    } catch (Throwable $error) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        foreach ($createdUploads ?? [] as $created) @unlink(APP_ROOT . '/' . $created);
        error_log('Isla De Amor admin services write error: ' . $error->getMessage());
        svcJson(503, [
            'success' => false,
            'message' => 'The change could not be saved. Please try again.',
        ]);
    }
}

/* ------------------------------------------------------------
   Page render — HTML/CSS/JavaScript are embedded in this PHP file.
   No Services_admin.html dependency.
------------------------------------------------------------ */
$admin = admin_require_login();
// Empty directories cannot be tracked by Git. Create them for the admin on first visit.
foreach (['services', 'honeymoon_experience', 'romantic_extras'] as $category) {
    if (!svcEnsureCategoryFolder($category)) {
        error_log('Unable to create service category folder: ' . $category);
    }
}
$csrf = htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= $csrf ?>">
    <title>Services | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Admin</title>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">




    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/services.css?v=20261211-guest-capacity">
 <link rel="stylesheet" href="../css/notifications.css?v=20261210-shared-sidebar-counts">
<link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
    <script src="../js/delete-confirm.js?v=20261210-shared-confirm-focus-fallback"></script>
</head>


<body class="admin-page">
    <div class="admin-container">
        <?php
        $currentAdminPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
        $isAdminPage = static fn(string $page): bool => $currentAdminPage === $page;
        ?>
        <button class="sidebar-toggle" type="button" aria-controls="adminSidebar" aria-expanded="false" aria-label="Open admin navigation">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>
        <button class="sidebar-backdrop" type="button" aria-label="Close admin navigation" hidden></button>
        <aside class="sidebar" id="adminSidebar" aria-label="Admin navigation">
            <div class="logo-section">
                <a class="brand-lockup" href="Home_admin.php">
                    <img src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>" alt="" data-electric-logo="true">
                    <span><strong><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></strong><small>WEDDING ADMIN</small></span>
                </a>
            </div>
            <p class="sidebar-label">WORKSPACE</p>
            <nav class="sidebar-menu" aria-label="Workspace">
                <a href="Home_admin.php" <?= $isAdminPage('Home_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-chart-pie" aria-hidden="true"></i> Dashboard<?= $isAdminPage('Home_admin.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Bookings_admin.php" <?= $isAdminPage('Bookings_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-calendar-check" aria-hidden="true"></i> Bookings <span class="sidebar-count" data-sidebar-count="bookings" title="Pending bookings" hidden>0</span><?= $isAdminPage('Bookings_admin.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Calendar.php"<?= $isAdminPage('Calendar.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Booking Calendar<?= $isAdminPage('Calendar.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Customers.php" <?= $isAdminPage('Customers.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-user-group" aria-hidden="true"></i> Customers <span class="sidebar-count" data-sidebar-count="customers" title="Active customers" hidden>0</span><?= $isAdminPage('Customers.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Message.php" <?= $isAdminPage('Message.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-message" aria-hidden="true"></i> Messages <span class="sidebar-count message-badge" data-sidebar-count="messages" title="Unread customer messages" hidden>0</span><?= $isAdminPage('Message.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Services_admin.php" <?= $isAdminPage('Services_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-ring" aria-hidden="true"></i> Services<?= $isAdminPage('Services_admin.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Payments.php" <?= $isAdminPage('Payments.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-credit-card" aria-hidden="true"></i> Payments <span class="sidebar-count" data-sidebar-count="payments" title="Pending payments" hidden>0</span><?= $isAdminPage('Payments.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Reports.php" <?= $isAdminPage('Reports.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Reports<?= $isAdminPage('Reports.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Gallery.php" <?= $isAdminPage('Gallery.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-images" aria-hidden="true"></i> Gallery<?= $isAdminPage('Gallery.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
            </nav>
            <p class="sidebar-label sidebar-label-bottom">PREFERENCES</p>
            <nav class="sidebar-menu" aria-label="Preferences">
                <a href="../../index.php" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> View customer site</a>
                <a href="Website_Content.php" <?= $isAdminPage('Website_Content.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-palette" aria-hidden="true"></i> Website Content &amp; Theme<?= $isAdminPage('Website_Content.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Settings.php" <?= $isAdminPage('Settings.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-gear" aria-hidden="true"></i> Settings<?= $isAdminPage('Settings.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Backup.php" <?= $isAdminPage('Backup.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-database" aria-hidden="true"></i> Backup &amp; Recovery<?= $isAdminPage('Backup.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Logout.php" class="logout<?= $isAdminPage('Logout.php') ? ' active' : '' ?>" <?= $isAdminPage('Logout.php') ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Log out<?= $isAdminPage('Logout.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
            </nav>
            <div class="sidebar-footer">
                <span class="status-dot" aria-hidden="true"></span>
                <span><strong>Workspace active</strong><small><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> &middot; Siargao</small></span>
            </div>
        </aside>
<main class="main-content main admin-page-content">
            <header class="top admin-page-header">
                <div>
                    <div class="eyebrow">Catalog management</div>
                    <h1>Services & Packages</h1>
                    <div class="sub">Manage the services and packages displayed on your wedding planner website.</div>
                </div>
                <button class="theme-toggle" type="button" aria-label="Toggle light and dark mode" aria-pressed="false"><i class="fa-solid fa-moon" aria-hidden="true"></i><span>Dark mode</span></button>
            </header>
            <div id="notice" class="notice" role="status"></div>
            <section class="stats">
                <div class="stat"><span>Total services</span><strong id="totalCount">0</strong></div>
                <div class="stat"><span>Published</span><strong id="publishedCount">0</strong></div>
                <div class="stat"><span>Draft</span><strong id="draftCount">0</strong></div>
                <div class="stat"><span>Unpublished</span><strong id="unpublishedCount">0</strong></div>
            </section>
            <div class="toolbar">
                <div class="filters">
                    <input id="searchInput" type="search" placeholder="Search services...">
                    <div class="category-filter-control">
                        <select id="categoryFilter">
                            <option value="">All categories</option>
                            <option value="venues">Venues</option>
                            <option value="gowns">Gowns</option>
                            <option value="suits">Suits</option>
                            <option value="food">Food</option>
                            <option value="services">Additional Wedding Services</option>
                            <option value="packages">Packages</option>
                            <option value="honeymoon_experience">Honeymoon Experience</option>
                            <option value="romantic_extras">Special Romantic Extras</option>
                        </select>
                        <div class="category-filter-picker" id="categoryFilterPicker" hidden>
                            <button class="category-filter-button" id="categoryFilterButton" type="button" aria-haspopup="menu" aria-expanded="false" aria-controls="categoryFilterMenu">
                                <span id="categoryFilterLabel">All categories</span>
                                <span class="catalog-filter-count" id="categoryFilterCount" aria-live="polite">0</span>
                                <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                            </button>
                            <div class="category-filter-menu" id="categoryFilterMenu" role="menu" aria-label="Filter by category" hidden></div>
                        </div>
                    </div>
                    <select id="statusFilter">
                        <option value="">All statuses</option>
                        <option value="published">Published</option>
                        <option value="draft">Draft</option>
                        <option value="unpublished">Unpublished</option>
                    </select>
                </div>
                <button class="btn primary" id="addBtn" type="button">+ Add Service</button>
            </div>
            <div id="servicesGrid" class="grid">
                <div class="empty">Loading services...</div>
            </div>
        </main>
    </div>

    <div class="modal-backdrop" id="serviceModal">
        <section class="modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
            <div class="modal-top">
                <h2 id="modalTitle">Add Service</h2><button class="close" type="button" id="closeModal" aria-label="Close">&times;</button>
            </div>
            <form id="serviceForm" enctype="multipart/form-data">
                <input type="hidden" name="id" id="serviceId">
                <input type="hidden" name="existing_images" id="existingImages" value="[]">
                <div class="form-grid">
                    <div class="field"><label for="serviceName">Service name *</label><input id="serviceName" name="name" maxlength="180" required></div>
                    <div class="field"><label for="serviceCategory">Category *</label><select id="serviceCategory" name="category" required>
                            <option value="venues">Venues</option>
                            <option value="gowns">Gowns</option>
                            <option value="suits">Suits</option>
                            <option value="food">Food Packages</option>
                            <option value="services">Additional Wedding Services</option>
                            <option value="packages">Wedding Packages</option>
                            <option value="honeymoon_experience">Honeymoon Experience</option>
                            <option value="romantic_extras">Special Romantic Extras</option>
                            <option value="__custom__">+ Add a new category...</option>
                        </select><input id="customServiceCategory" type="text" maxlength="100" placeholder="e.g. Photography & Videography" style="display:none;margin-top:8px" aria-label="New category name">
                        <div class="hint">Choose an existing category or create a new one.</div>
                    </div>
                    <div class="field"><label for="servicePrice">Price (₱) *</label><input id="servicePrice" name="price" type="number" min="0" step="0.01" value="0" required></div>
                    <div class="field"><label for="serviceIcon">Icon (optional)</label><input id="serviceIcon" name="icon" placeholder="e.g. &#128144;"></div>
                    <div class="field"><label for="guestCapacity">Estimated guest capacity / servings</label><input id="guestCapacity" name="guest_capacity" type="number" min="1" max="50000" step="1" placeholder="e.g. 100"><div class="hint">Shown in Service Highlights as the estimated number of guests or servings. Leave blank if not applicable.</div></div>
                    <div class="field full"><label for="serviceDesc">Description</label><textarea id="serviceDesc" name="description" placeholder="Describe this service..."></textarea></div>
                    <div class="field"><label for="serviceBadge">Card badge</label><input id="serviceBadge" name="badge" type="text" maxlength="40" placeholder="e.g. Best Seller"><div class="hint">Optional badge shown on the customer-facing service card.</div></div>
                    <div class="field full"><label for="serviceInclusions">Service Inclusions</label><textarea id="serviceInclusions" name="inclusions" placeholder="Separate each inclusion with a comma or new line"></textarea></div>
                    <div class="field full">
                        <label>Separate Photos for Included Items</label>
                        <div class="hint">Current inclusion names are prefilled below. Choose a separate, clear original photo for each item; images at least 1200 px wide look best in the preview. New names should match Service Inclusions, or Freebies for wedding packages. Up to 15 photos per save, 4 MB each.</div>
                        <div class="inclusion-photo-list" id="inclusionPhotoList"></div>
                        <button class="btn btn-outline-secondary btn-sm" type="button" id="addInclusionPhoto">+ Add inclusion photo</button>
                        <input type="hidden" name="inclusion_image_items" id="inclusionImageItems" value="[]">
                    </div>
                    <div class="field full"><label for="serviceFreebies">Freebies</label><textarea id="serviceFreebies" name="freebies" placeholder="Separate each inclusion with a comma or new line"></textarea></div>
                    <div class="field full fitting-inventory-field">
                        <label for="fittingSizes">Virtual fitting sizes</label>
                        <input id="fittingSizes" name="fitting_sizes" maxlength="40" placeholder="XS, S, M, L, XL, XXL">
                        <div class="hint">For gowns and suits, enter the available sizes separated by commas.</div>
                    </div>
                    <div class="field full fitting-inventory-field">
                        <label for="fittingOverlay">Transparent PNG fitting overlay</label>
                        <input id="fittingOverlay" name="fitting_overlay" type="file" accept="image/png">
                        <div class="hint">Front-view PNG with transparent pixels, maximum 4 MB. This is the image layered over the camera preview.</div>
                        <div id="fittingOverlayPreview" class="hint" aria-live="polite"></div>
                    </div>
                    <div class="field full"><label for="serviceImages">Upload images (up to 5, max 4 MB each)</label><input id="serviceImages" name="images[]" type="file" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
                        <div class="hint">Supported: JPG, PNG, GIF, WEBP. Existing images are kept when editing.</div>
                        <div class="preview" id="imagePreview"></div>
                    </div>
                    <div class="field"><label><input type="checkbox" id="serviceFeatured" name="featured" value="1"> Feature in &ldquo;Beautiful Moments Begin Here&rdquo; showcase</label>
                        <div class="hint">Featured services appear in the homepage-style featured collection.</div>
                    </div>
                    <div class="field"><label for="serviceStatus">Status</label><select id="serviceStatus" name="status">
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
                            <option value="unpublished">Unpublished</option>
                        </select><div class="hint">Published and available services appear on Services and Book Now. Draft, unpublished or unavailable services are hidden.</div></div>
                    <div class="field"><label for="serviceAvailable">Availability</label><select id="serviceAvailable" name="is_available">
                            <option value="1">Available</option>
                            <option value="0">Not available</option>
                        </select></div>
                    <div class="field full"><strong>Display this service</strong>
                        <label><input type="checkbox" id="serviceShowOnIndex" name="show_on_index" value="1"> Show on Index</label>
                        <label><input type="checkbox" id="serviceShowOnHome" name="show_on_home" value="1"> Show on Home</label>
                        <div class="hint">Choose independently where this service appears. It will only display publicly when its status and availability meet that page's requirements.</div>
                    </div>
                    <div class="field"><label for="serviceSort">Sort order</label><input id="serviceSort" name="sort_order" type="number" value="0"></div>
                </div>
                <div class="modal-actions"><button class="btn soft" type="button" id="cancelBtn">Cancel</button><button class="btn primary" id="saveBtn" type="submit">Save Service</button></div>
            </form>
        </section>
    </div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/notifications.js?v=20261210-a11y-stack"></script>
    <script src="../js/services.js?v=20261223-page-service-selection"></script>
</body>

</html>
