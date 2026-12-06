<?php

declare(strict_types=1);

/* ============================================================
   ISLA DE AMOR â€” ADMIN / SERVICES
   File: ADMIN/pages/Services_admin.php

   This file is BOTH the admin Services page and its JSON API.
   The Services admin page JavaScript is embedded below and
   calls `Services_admin.php` for every read and write, so the
   endpoint lives here rather than in a new file â€” no duplicate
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
        'featured'     => !empty($extra['featured']),
        'icon'         => (string)($row['icon'] ?? ''),
        'status'       => (string)($row['status'] ?? 'draft'),
        'is_available' => (int)($row['is_available'] ?? 1),
        'sort_order'   => (int)($row['sort_order'] ?? 0),
    ];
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

            $services = array_map('svcRow', $rows);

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
            $featured = (string)($_POST['featured'] ?? '0') === '1';
            $icon = trim((string)($_POST['icon'] ?? ''));
            $sortOrder = (int)($_POST['sort_order'] ?? 0);
            $status = (string)($_POST['status'] ?? 'draft');
            $isAvailable = (string)($_POST['is_available'] ?? '1') === '1' ? 1 : 0;

            if ($name === '' || mb_strlen($name) > 180) {
                svcJson(422, ['success' => false, 'message' => 'Enter a service name (max 180 characters).']);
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

            /* retained images sent by the editor */
            $retained = json_decode((string)($_POST['existing_images'] ?? '[]'), true);
            if (!is_array($retained)) {
                $retained = [];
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
            $createdUploads = [];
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
            $extraData['featured'] = $featured;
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
   Page render â€” HTML/CSS/JavaScript are embedded in this PHP file.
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
    <link rel="stylesheet" href="../css/services.css?v=20261202-ocean-dark-5">
    <style>
        /* Ensure custom service modal overrides Bootstrap modal resets */
        .modal-backdrop {
            position: fixed !important;
            inset: 0 !important;
            z-index: 1200 !important;
            display: none !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 20px !important;
            background: rgba(45, 32, 31, 0.48) !important;
            backdrop-filter: blur(5px) !important;
            opacity: 1 !important;
        }

        .modal-backdrop.open {
            display: flex !important;
            visibility: visible !important;
        }

        .modal-backdrop .modal {
            display: block !important;
            position: relative !important;
            top: auto !important;
            left: auto !important;
            width: min(760px, 100%) !important;
            height: auto !important;
            max-height: min(90vh, 850px) !important;
            overflow-y: auto !important;
            padding: 22px !important;
            border: 1px solid #eadbd5 !important;
            border-radius: 18px !important;
            background: #fffdfb !important;
            box-shadow: 0 25px 80px rgba(40, 25, 24, 0.22) !important;
            z-index: 1201 !important;
        }
    </style>
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
    <script src="../js/delete-confirm.js?v=20261205-site-dialogs"></script>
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
                <a href="Home_admin.php" <?= $isAdminPage('Home_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-chart-pie" aria-hidden="true"></i> Dashboard<?= $isAdminPage('Home_admin.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Bookings_admin.php" <?= $isAdminPage('Bookings_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-calendar-check" aria-hidden="true"></i> Bookings <span class="sidebar-count" data-sidebar-count="bookings" title="Pending bookings" hidden>0</span><?= $isAdminPage('Bookings_admin.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Calendar.php"<?= $isAdminPage('Calendar.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Booking Calendar<?= $isAdminPage('Calendar.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
                <a href="Customers.php" <?= $isAdminPage('Customers.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-user-group" aria-hidden="true"></i> Customers <span class="sidebar-count" data-sidebar-count="customers" title="Active customers" hidden>0</span><?= $isAdminPage('Customers.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Message.php" <?= $isAdminPage('Message.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-message" aria-hidden="true"></i> Messages <span class="sidebar-count message-badge" data-sidebar-count="messages" title="Unread customer messages" hidden>0</span><?= $isAdminPage('Message.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Services_admin.php" <?= $isAdminPage('Services_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-ring" aria-hidden="true"></i> Services<?= $isAdminPage('Services_admin.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Payments.php" <?= $isAdminPage('Payments.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-credit-card" aria-hidden="true"></i> Payments <span class="sidebar-count" data-sidebar-count="payments" title="Pending payments" hidden>0</span><?= $isAdminPage('Payments.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Gallery.php" <?= $isAdminPage('Gallery.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-images" aria-hidden="true"></i> Gallery<?= $isAdminPage('Gallery.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
            </nav>
            <p class="sidebar-label sidebar-label-bottom">PREFERENCES</p>
            <nav class="sidebar-menu" aria-label="Preferences">
                <a href="../../index.php" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> View customer site</a>
                <a href="Website_Content.php" <?= $isAdminPage('Website_Content.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-palette" aria-hidden="true"></i> Website Content &amp; Theme<?= $isAdminPage('Website_Content.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Settings.php" <?= $isAdminPage('Settings.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-gear" aria-hidden="true"></i> Settings<?= $isAdminPage('Settings.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Backup.php" <?= $isAdminPage('Backup.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-database" aria-hidden="true"></i> Backup &amp; Recovery<?= $isAdminPage('Backup.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Logout.php" class="logout<?= $isAdminPage('Logout.php') ? ' active' : '' ?>" <?= $isAdminPage('Logout.php') ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Log out<?= $isAdminPage('Logout.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
            </nav>
            <div class="sidebar-footer">
                <span class="status-dot" aria-hidden="true"></span>
                <span><strong>Workspace active</strong><small><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Â· Siargao</small></span>
            </div>
        </aside>
        <style>
            .sidebar-count {
                margin-left: auto;
                min-width: 19px;
                padding: 2px 6px;
                border-radius: 20px;
                background: #b97978;
                color: #fff;
                text-align: center;
                font-size: 10px;
                line-height: 1.4;
            }

            .sidebar-count[hidden] {
                display: none !important;
            }

            .sidebar-menu a .nav-current {
                margin-left: 4px;
            }

            .ida-notif-bell {
                position: fixed;
                right: 24px;
                bottom: 24px;
                z-index: 1080;
                display: grid;
                place-items: center;
                width: 56px;
                height: 56px;
                border: 0;
                border-radius: 50%;
                background: linear-gradient(145deg, #c7797d, #a95867);
                color: #fff;
                box-shadow: 0 12px 30px #67313e38;
                font-size: 19px;
                transition: transform .2s, box-shadow .2s;
            }

            .ida-notif-bell:hover {
                transform: translateY(-3px);
                box-shadow: 0 16px 34px #67313e4a;
            }

            .ida-notif-bell:focus-visible,
            .ida-notif-panel button:focus-visible {
                outline: 3px solid #d5a5a2;
                outline-offset: 3px;
            }

            .ida-notif-count {
                position: absolute;
                top: -4px;
                right: -5px;
                min-width: 20px;
                height: 20px;
                padding: 0 5px;
                border: 2px solid #fffaf7;
                border-radius: 20px;
                background: #8d3045;
                color: #fff;
                font: 700 10px/16px 'DM Sans', Arial, sans-serif;
            }

            .ida-notif-panel {
                position: fixed;
                right: 24px;
                bottom: 94px;
                z-index: 1080;
                display: none;
                width: min(410px, calc(100vw - 28px));
                max-height: min(590px, 70vh);
                overflow: hidden;
                border: 1px solid #ead8d2;
                border-radius: 20px;
                background: #fffdfa;
                color: #493b39;
                box-shadow: 0 22px 65px #38242630;
            }

            .ida-notif-panel.is-open {
                display: flex;
                flex-direction: column;
            }

            .ida-notif-heading {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 16px;
                padding: 19px 20px 15px;
            }

            .ida-notif-heading h2 {
                margin: 0;
                color: #503d3c;
                font: 600 21px/1.2 'Playfair Display', Georgia, serif;
            }

            .ida-notif-heading p {
                margin: 5px 0 0;
                color: #998681;
                font-size: 11px;
            }

            .ida-notif-close {
                display: grid;
                place-items: center;
                width: 34px;
                height: 34px;
                border: 1px solid #eee4df;
                border-radius: 10px;
                background: #fff;
                color: #816b67;
            }

            .ida-notif-toolbar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                padding: 0 18px 12px;
                border-bottom: 1px solid #f0e7e2;
            }

            .ida-notif-tabs {
                display: flex;
                gap: 5px;
            }

            .ida-notif-tab,
            .ida-notif-read-all {
                border: 0;
                border-radius: 9px;
                background: transparent;
                color: #8e7772;
                font: 600 11px 'DM Sans', Arial, sans-serif;
            }

            .ida-notif-tab {
                padding: 8px 10px;
            }

            .ida-notif-tab[aria-pressed="true"] {
                background: #f7e9e5;
                color: #87535b;
            }

            .ida-notif-read-all {
                padding: 8px 0 8px 8px;
                color: #a45e68;
                white-space: nowrap;
            }

            .ida-notif-read-all:disabled {
                opacity: .45;
                cursor: default;
            }

            .ida-notif-status {
                min-height: 0;
                padding: 0 20px;
                color: #9c7772;
                font-size: 11px;
            }

            .ida-notif-status:not(:empty) {
                padding-top: 10px;
            }

            .ida-notif-list {
                flex: 1 1 auto;
                min-height: 0;
                overflow-y: auto;
                padding: 7px 12px 13px;
                scrollbar-width: thin;
            }

            .ida-notif-card {
                display: grid;
                grid-template-columns: minmax(0, 1fr) auto;
                align-items: start;
                gap: 8px;
                margin: 6px 0;
                padding: 11px;
                border: 1px solid #f0e6e1;
                border-radius: 13px;
                background: #fff;
            }

            .ida-notif-card.is-unread {
                border-color: #e7c2c1;
                background: #fff8f6;
            }

            .ida-notif-card[data-tone="danger"] {
                border-left: 3px solid #c85458;
            }

            .ida-notif-card[data-tone="success"] {
                border-left: 3px solid #4f9a70;
            }

            .ida-notif-card[data-tone="message"] {
                border-left: 3px solid #5486b8;
            }

            .ida-notif-content {
                min-width: 0;
                padding: 0;
                border: 0;
                background: transparent;
                color: inherit;
                text-align: left;
            }

            .ida-notif-content strong {
                display: block;
                color: #51403e;
                font-size: 12px;
                font-weight: 700;
            }

            .ida-notif-content span {
                display: block;
                margin-top: 4px;
                color: #887b77;
                font-size: 11px;
                line-height: 1.45;
                overflow-wrap: anywhere;
            }

            .ida-notif-content time {
                display: block;
                margin-top: 6px;
                color: #aa9b96;
                font-size: 9px;
            }

            .ida-notif-actions {
                display: flex;
                gap: 4px;
            }

            .ida-notif-action {
                display: grid;
                place-items: center;
                width: 30px;
                height: 30px;
                border: 1px solid #f0e8e4;
                border-radius: 9px;
                background: #fff;
                color: #927d77;
            }

            .ida-notif-action:hover {
                background: #f8efec;
                color: #85585c;
            }

            .ida-notif-action.is-delete:hover {
                border-color: #e9c2c0;
                background: #fff0ef;
                color: #b6383d;
            }

            .ida-notif-empty {
                padding: 34px 20px;
                color: #968681;
                text-align: center;
                font-size: 12px;
            }

            .ida-notif-empty i {
                display: block;
                margin-bottom: 10px;
                color: #c99a94;
                font-size: 24px;
            }

            .ida-notif-toast {
                position: fixed;
                right: 24px;
                bottom: 94px;
                z-index: 1090;
                width: min(390px, calc(100vw - 28px));
                padding: 14px 16px;
                border: 1px solid #ead8d2;
                border-left: 4px solid #b97978;
                border-radius: 14px;
                background: #fffdfa;
                color: #493b39;
                box-shadow: 0 14px 38px #38242625;
                opacity: 0;
                transform: translateY(10px);
                transition: opacity .2s, transform .2s;
                cursor: pointer;
            }

            .ida-notif-toast.is-visible {
                opacity: 1;
                transform: translateY(0);
            }

            .ida-notif-toast strong,
            .ida-notif-toast span {
                display: block;
            }

            .ida-notif-toast strong {
                font-size: 12px;
            }

            .ida-notif-toast span {
                margin-top: 4px;
                color: #887b77;
                font-size: 11px;
            }

            .ida-notif-toast[data-tone="danger"] {
                border-left-color: #c85458;
            }

            .ida-notif-toast[data-tone="success"] {
                border-left-color: #4f9a70;
            }

            .ida-notif-toast[data-tone="message"] {
                border-left-color: #5486b8;
            }

            @media (max-width:575px) {
                .ida-notif-bell {
                    right: 16px;
                    bottom: 16px;
                }

                .ida-notif-panel,
                .ida-notif-toast {
                    right: 14px;
                    bottom: 84px;
                }

                .ida-notif-panel {
                    max-height: 72vh;
                }
            }
        </style>
        <script>
            (() => {
                const badges = [...document.querySelectorAll('[data-sidebar-count]')];
                const api = '../../api/admin_notifications.php';
                let csrf = '';
                let view = 'inbox';
                let polling = false;
                let refreshQueued = false;
                let initialLoad = true;
                let knownIds = new Set();
                let refreshTimer = 0;

                const bell = document.createElement('button');
                bell.type = 'button';
                bell.className = 'ida-notif-bell';
                bell.setAttribute('aria-label', 'Open admin notifications');
                bell.setAttribute('aria-expanded', 'false');
                bell.innerHTML = '<i class="fa-regular fa-bell" aria-hidden="true"></i><span class="ida-notif-count" hidden>0</span>';

                const panel = document.createElement('section');
                panel.className = 'ida-notif-panel';
                panel.setAttribute('aria-label', 'Admin notification center');
                panel.innerHTML = '<header class="ida-notif-heading"><div><h2>Notifications</h2><p>Booking and workspace updates</p></div><button class="ida-notif-close" type="button" aria-label="Close notifications"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></header><div class="ida-notif-toolbar"><div class="ida-notif-tabs"><button type="button" class="ida-notif-tab" data-view="inbox" aria-pressed="true">Inbox</button><button type="button" class="ida-notif-tab" data-view="archived" aria-pressed="false">Archived</button></div><button type="button" class="ida-notif-read-all">Mark all read</button></div><div class="ida-notif-status" role="status" aria-live="polite"></div><div class="ida-notif-list"></div>';
                document.body.append(bell, panel);

                const badgeCount = bell.querySelector('.ida-notif-count');
                const list = panel.querySelector('.ida-notif-list');
                const status = panel.querySelector('.ida-notif-status');
                const readAllButton = panel.querySelector('.ida-notif-read-all');

                function setOpen(open) {
                    panel.classList.toggle('is-open', open);
                    bell.setAttribute('aria-expanded', String(open));
                    if (open) panel.querySelector('.ida-notif-close').focus();
                }

                function toneFor(notification) {
                    const text = `${notification.type || ''} ${notification.title || ''} ${notification.body || ''}`.toLowerCase();
                    if (/cancel|declin|reject|failed|refund|delet/.test(text)) return 'danger';
                    if (/accept|confirm|approv|paid|complete|success/.test(text)) return 'success';
                    if (/message|reply|inquiry|contact/.test(text)) return 'message';
                    return 'general';
                }

                const unlockAdminNotificationAudio = () => {
                    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                    if (!AudioContextClass) return;
                    try {
                        const context = window.__islaWeddingNoticeContext ||
                            (window.__islaWeddingNoticeContext = new AudioContextClass());
                        if (context.state === 'suspended') context.resume().catch(() => {});
                    } catch (_) {}
                };
                window.addEventListener('pointerdown', unlockAdminNotificationAudio, { once: true, passive: true });
                window.addEventListener('keydown', unlockAdminNotificationAudio, { once: true });

                function playAdminNotificationSound() {
                    if (!window.IslaWeddingNotificationSound) {
                        window.IslaWeddingNotificationSound = function() {
                            const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                            if (!AudioContextClass) return;
                            let context = window.__islaWeddingNoticeContext;
                            try {
                                if (!context) {
                                    context = window.__islaWeddingNoticeContext = new AudioContextClass();
                                    const unlock = () => {
                                        if (context.state === 'suspended') context.resume().catch(() => {});
                                    };
                                    window.addEventListener('pointerdown', unlock, {
                                        once: true,
                                        passive: true
                                    });
                                    window.addEventListener('keydown', unlock, {
                                        once: true
                                    });
                                }
                                const play = () => [784, 988, 1175].forEach((frequency, index) => {
                                    const start = context.currentTime + index * 0.12;
                                    const oscillator = context.createOscillator();
                                    const volume = context.createGain();
                                    oscillator.type = 'sine';
                                    oscillator.frequency.value = frequency;
                                    volume.gain.setValueAtTime(0.0001, start);
                                    volume.gain.exponentialRampToValueAtTime(0.045, start + 0.025);
                                    volume.gain.exponentialRampToValueAtTime(0.0001, start + 0.28);
                                    oscillator.connect(volume);
                                    volume.connect(context.destination);
                                    oscillator.start(start);
                                    oscillator.stop(start + 0.3);
                                });
                                if (context.state === 'running') play();
                                else context.resume().then(play).catch(() => {});
                            } catch (_) {}
                        };
                    }
                    window.IslaWeddingNotificationSound();
                }

                function showToast(notification) {
                    playAdminNotificationSound();
                    const toast = document.createElement('button');
                    toast.type = 'button';
                    toast.className = 'ida-notif-toast';
                    toast.dataset.tone = toneFor(notification);
                    const title = document.createElement('strong');
                    title.textContent = notification.title || 'New notification';
                    const body = document.createElement('span');
                    body.textContent = notification.body || '';
                    toast.append(title, body);
                    document.body.appendChild(toast);
                    requestAnimationFrame(() => toast.classList.add('is-visible'));
                    toast.addEventListener('click', () => {
                        if (notification.link) window.location.href = notification.link;
                        else if (notification.booking_id || notification.booking_code) window.location.href = 'Bookings_admin.php';
                        toast.remove();
                    });
                    window.setTimeout(() => {
                        toast.classList.remove('is-visible');
                        window.setTimeout(() => toast.remove(), 220);
                    }, 6500);
                }

                function render(rows, listView, unreadCount) {
                    list.replaceChildren();
                    readAllButton.disabled = listView === 'archived' || unreadCount < 1;

                    if (!rows.length) {
                        const empty = document.createElement('div');
                        empty.className = 'ida-notif-empty';
                        empty.innerHTML = '<i class="fa-regular fa-bell-slash" aria-hidden="true"></i>';
                        empty.append(document.createTextNode(listView === 'archived' ? 'No archived notifications.' : 'You are all caught up.'));
                        list.appendChild(empty);
                        return;
                    }

                    rows.forEach(notification => {
                        const card = document.createElement('article');
                        card.className = 'ida-notif-card';
                        card.dataset.tone = toneFor(notification);
                        card.classList.toggle('is-unread', Number(notification.is_read) === 0);

                        const content = document.createElement('button');
                        content.type = 'button';
                        content.className = 'ida-notif-content';
                        const title = document.createElement('strong');
                        title.textContent = notification.title || 'Notification';
                        const body = document.createElement('span');
                        body.textContent = notification.body || '';
                        const time = document.createElement('time');
                        time.textContent = notification.created_at || '';
                        content.append(title, body, time);
                        content.addEventListener('click', async () => {
                            if (Number(notification.is_read) === 0) {
                                await sendAction('read', notification.id);
                            }
                            if (notification.link) window.location.href = notification.link;
                            else if (notification.booking_id || notification.booking_code) window.location.href = 'Bookings_admin.php';
                        });

                        const actions = document.createElement('div');
                        actions.className = 'ida-notif-actions';
                        const archive = document.createElement('button');
                        archive.type = 'button';
                        archive.className = 'ida-notif-action';
                        archive.title = listView === 'archived' ? 'Restore notification' : 'Archive notification';
                        archive.setAttribute('aria-label', archive.title);
                        archive.innerHTML = listView === 'archived' ?
                            '<i class="fa-solid fa-rotate-left" aria-hidden="true"></i>' :
                            '<i class="fa-regular fa-folder-open" aria-hidden="true"></i>';
                        archive.addEventListener('click', () => sendAction(listView === 'archived' ? 'restore' : 'archive', notification.id));

                        const remove = document.createElement('button');
                        remove.type = 'button';
                        remove.className = 'ida-notif-action is-delete';
                        remove.title = 'Delete notification';
                        remove.setAttribute('aria-label', remove.title);
                        remove.innerHTML = '<i class="fa-regular fa-trash-can" aria-hidden="true"></i>';
                        remove.addEventListener('click', async () => {
                            const confirmed = await window.IslaDeleteConfirm.confirm({
                                title: 'Delete notification?',
                                description: 'This notification will be permanently removed.',
                                requireWord: false,
                                confirmLabel: 'Delete permanently',
                                dangerClass: 'danger'
                            });
                            if (confirmed) await sendAction('delete', notification.id);
                        });

                        actions.append(archive, remove);
                        card.append(content, actions);
                        list.appendChild(card);
                    });
                }

                async function sendAction(action, id) {
                    status.textContent = '';
                    const data = new FormData();
                    data.set('action', action);
                    if (id !== undefined) data.set('id', String(id));

                    try {
                        const response = await fetch(api, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'X-CSRF-Token': csrf,
                                Accept: 'application/json'
                            },
                            body: data
                        });
                        const result = await response.json();
                        if (!response.ok || !result.success) {
                            throw new Error(result.message || 'The notification action failed.');
                        }
                        await refresh();
                    } catch (error) {
                        status.textContent = error.message || 'Could not update this notification.';
                    }
                }

                async function refresh() {
                    if (document.hidden) return;
                    if (polling) {
                        refreshQueued = true;
                        return;
                    }
                    polling = true;
                    const requestedView = view;
                    try {
                        const response = await fetch(`${api}?view=${encodeURIComponent(requestedView)}`, {
                            credentials: 'same-origin',
                            headers: {
                                Accept: 'application/json'
                            }
                        });
                        if (response.status === 401) {
                            bell.hidden = true;
                            panel.hidden = true;
                            return;
                        }
                        if (!response.ok) throw new Error('Unable to load admin notifications.');
                        const result = await response.json();
                        if (!result.success) throw new Error(result.message || 'Unable to load admin notifications.');
                        csrf = result.csrf_token || csrf;
                        const unread = Number(result.unread || 0);
                        badgeCount.textContent = unread > 99 ? '99+' : String(unread);
                        badgeCount.hidden = unread < 1;
                        if (result.counts) {
                            badges.forEach(badge => {
                                const count = Number(result.counts[badge.dataset.sidebarCount] || 0);
                                badge.textContent = count > 99 ? '99+' : String(count);
                                badge.hidden = count < 1;
                            });
                        }
                        const rows = Array.isArray(result.notifications) ? result.notifications : [];
                        render(rows, requestedView, unread);
                        if (requestedView === 'inbox') {
                            rows.slice().reverse().forEach(notification => {
                                const id = String(notification.id);
                                if (!initialLoad && requestedView === view && !knownIds.has(id)) showToast(notification);
                                knownIds.add(id);
                            });
                        }
                        initialLoad = false;
                        status.textContent = '';
                    } catch (error) {
                        status.textContent = error.message || 'Notifications are temporarily unavailable.';
                        console.error('Unable to refresh admin notifications.', error);
                    } finally {
                        polling = false;
                        if (refreshQueued) {
                            refreshQueued = false;
                            refresh();
                        }
                    }
                }

                bell.addEventListener('click', () => {
                    setOpen(!panel.classList.contains('is-open'));
                    if (panel.classList.contains('is-open')) refresh();
                });
                panel.querySelector('.ida-notif-close').addEventListener('click', () => setOpen(false));
                panel.querySelectorAll('.ida-notif-tab').forEach(button => {
                    button.addEventListener('click', () => {
                        view = button.dataset.view;
                        panel.querySelectorAll('.ida-notif-tab').forEach(tab => {
                            tab.setAttribute('aria-pressed', String(tab === button));
                        });
                        refresh();
                    });
                });
                readAllButton.addEventListener('click', () => sendAction('read_all'));
                document.addEventListener('click', event => {
                    if (!panel.contains(event.target) && !bell.contains(event.target)) setOpen(false);
                });
                document.addEventListener('keydown', event => {
                    if (event.key === 'Escape' && panel.classList.contains('is-open')) setOpen(false);
                });

                refresh();
                refreshTimer = window.setInterval(refresh, 20000);
                document.addEventListener('visibilitychange', () => {
                    if (!document.hidden) refresh();
                });
                window.addEventListener('pagehide', () => window.clearInterval(refreshTimer), {
                    once: true
                });
                window.IslaAdminNotifications = {
                    refresh,
                    open: () => {
                        setOpen(true);
                        refresh();
                    }
                };
            })();
        </script>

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
                    <select id="statusFilter">
                        <option value="">All statuses</option>
                        <option value="published">Published</option>
                        <option value="draft">Draft</option>
                        <option value="unpublished">Unpublished</option>
                    </select>
                </div>
                <button class="btn primary" id="addBtn" type="button">ï¼‹ Add Service</button>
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
                            <option value="__custom__">ï¼‹ Add a new categoryâ€¦</option>
                        </select><input id="customServiceCategory" type="text" maxlength="100" placeholder="e.g. Photography & Videography" style="display:none;margin-top:8px" aria-label="New category name">
                        <div class="hint">Choose an existing category or create a new one.</div>
                    </div>
                    <div class="field"><label for="servicePrice">Price (â‚±) *</label><input id="servicePrice" name="price" type="number" min="0" step="0.01" value="0" required></div>
                    <div class="field"><label for="serviceIcon">Icon (optional)</label><input id="serviceIcon" name="icon" placeholder="e.g. ðŸ’"></div>
                    <div class="field full"><label for="serviceDesc">Description</label><textarea id="serviceDesc" name="description" placeholder="Describe this service..."></textarea></div>
                    <div class="field full"><label for="serviceInclusions">Service Inclusions</label><textarea id="serviceInclusions" name="inclusions" placeholder="Separate each inclusion with a comma or new line"></textarea></div>
                    <div class="field full"><label for="serviceFreebies">Freebies</label><textarea id="serviceFreebies" name="freebies" placeholder="Separate each inclusion with a comma or new line"></textarea></div>
                    <div class="field full"><label for="serviceImages">Upload images (up to 5, max 4 MB each)</label><input id="serviceImages" name="images[]" type="file" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
                        <div class="hint">Supported: JPG, PNG, GIF, WEBP. Existing images are kept when editing.</div>
                        <div class="preview" id="imagePreview"></div>
                    </div>
                    <div class="field"><label><input type="checkbox" id="serviceFeatured" name="featured" value="1"> Feature in â€œBeautiful Moments Begin Hereâ€</label>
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
                    <div class="field"><label for="serviceSort">Sort order</label><input id="serviceSort" name="sort_order" type="number" value="0"></div>
                </div>
                <div class="modal-actions"><button class="btn soft" type="button" id="cancelBtn">Cancel</button><button class="btn primary" id="saveBtn" type="submit">Save Service</button></div>
            </form>
        </section>
    </div>

    <script>
        (() => {
            'use strict';
            const endpoint = window.location.pathname;
            let csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const $ = id => document.getElementById(id);
            let services = [];
            let retainedImages = [];

            function notice(message, type = 'ok') {
                const el = $('notice');
                el.textContent = message;
                el.className = `notice show ${type}`;
                window.clearTimeout(notice.timer);
                notice.timer = window.setTimeout(() => el.className = 'notice', 4500);
            }

            function esc(value) {
                return String(value ?? '').replace(/[&<>"']/g, c => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                } [c]));
            }

            function money(value) {
                return Number(value || 0).toLocaleString('en-PH', {
                    style: 'currency',
                    currency: 'PHP',
                    maximumFractionDigits: 2
                });
            }

            function imageUrl(path) {
                if (!path) return '';
                if (/^(https?:|\/\/|data:)/i.test(path)) return path;
                return new URL('../../' + String(path).replace(/^\/+/, ''), window.location.href).href;
            }
            async function request(url, options = {}) {
                const response = await fetch(url, options);
                let data;
                try {
                    data = await response.json();
                } catch (_) {
                    throw new Error('The server returned an invalid response.');
                }
                if (!response.ok || data.success === false) throw new Error(data.message || 'Request failed.');
                return data;
            }
            async function loadServices() {
                $('servicesGrid').innerHTML = '<div class="empty">Loading services...</div>';
                try {
                    const data = await request(endpoint + '?catalog=admin', {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    if (data.csrf_token) csrf = data.csrf_token;
                    services = Array.isArray(data.services) ? data.services : [];
                    const filter = $('categoryFilter');
                    const categorySelect = $('serviceCategory');
                    categorySelect.querySelectorAll('option[data-dynamic-category]').forEach(option => option.remove());
                    const known = new Map(Array.from(categorySelect.options).filter(o => o.value !== '__custom__').map(o => [o.value, o.textContent]));
                    const customLabels = new Map();
                    [...services].sort((a, b) => a.id - b.id).forEach(item => {
                        if (item.category && item.category_label && !customLabels.has(item.category)) customLabels.set(item.category, item.category_label);
                    });
                    services.forEach(item => {
                        if (item.category && !known.has(item.category)) {
                            const label = customLabels.get(item.category) || String(item.category).replace(/[_-]+/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
                            known.set(item.category, label);
                            const option = document.createElement('option');
                            option.value = item.category;
                            option.textContent = label;
                            option.dataset.dynamicCategory = 'true';
                            categorySelect.insertBefore(option, categorySelect.querySelector('option[value="__custom__"]'));
                        }
                    });
                    const selectedFilter = filter.value;
                    filter.innerHTML = '<option value="">All categories</option>' + Array.from(known.entries()).filter(([value]) => value !== '').map(([value, label]) => `<option value="${esc(value)}">${esc(label)}</option>`).join('');
                    filter.value = selectedFilter;
                    $('totalCount').textContent = data.stats?.total ?? services.length;
                    $('publishedCount').textContent = data.stats?.published ?? 0;
                    $('draftCount').textContent = data.stats?.draft ?? 0;
                    $('unpublishedCount').textContent = data.stats?.unpublished ?? 0;
                    renderServices();
                } catch (error) {
                    $('servicesGrid').innerHTML = `<div class="empty">${esc(error.message)}</div>`;
                    notice(error.message, 'err');
                }
            }

            function renderServices() {
                const q = $('searchInput').value.trim().toLowerCase();
                const category = $('categoryFilter').value,
                    status = $('statusFilter').value;
                const list = services.filter(s =>
                    (!q || `${s.name} ${s.description} ${s.category}`.toLowerCase().includes(q)) &&
                    (!category || s.category === category) && (!status || s.status === status)
                );
                if (!list.length) {
                    $('servicesGrid').innerHTML = '<div class="empty">No services found. Click â€œAdd Serviceâ€ to create your first item.</div>';
                    return;
                }
                $('servicesGrid').innerHTML = list.map(s => {
                    const img = s.image_path ? `<img src="${esc(imageUrl(s.image_path))}" alt="${esc(s.name)}">` : `<span>${esc(s.icon || 'â™¡')} No image uploaded</span>`;
                    const nextAction = s.status === 'published' ? 'unpublish' : 'publish';
                    const nextLabel = s.status === 'published' ? 'Unpublish' : 'Publish';
                    const categoryLabels = {
                        venues: 'Wedding Venue',
                        gowns: 'Wedding Gown Collection',
                        suits: 'Groom Suit Collection',
                        food: 'Food Packages',
                        services: 'Additional Wedding Services',
                        packages: 'Wedding Packages',
                        honeymoon_experience: 'Honeymoon Experience',
                        romantic_extras: 'Special Romantic Extras'
                    };
                    const categoryLabel = categoryLabels[s.category] || s.category_label || String(s.category || 'Other').replace(/[_-]+/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
                    return `<article class="service-card">
        <div class="photo">${img}</div>
        <div class="card-body">
          <div class="card-head"><div><h3>${esc(s.name)}</h3><div class="meta">${esc(categoryLabel)}</div></div><div class="price">${money(s.price)}</div></div>
          <p class="desc">${esc(s.description || 'No description provided.')}</p>
          <span class="pill ${esc(s.status)}">${esc(s.status)}</span>
          <span class="pill">${Number(s.is_available) === 1 ? 'Available' : 'Unavailable'}</span>
          <div class="card-actions">
            <button class="btn soft small" data-action="edit" data-id="${s.id}">Edit</button>
            <button class="btn soft small" data-action="${nextAction}" data-id="${s.id}">${nextLabel}</button>
            <button class="btn danger small" data-action="delete" data-id="${s.id}">Delete</button>
          </div>
        </div></article>`;
                }).join('');
            }

            function openModal(service = null) {
                $('serviceForm').reset();
                retainedImages = service && Array.isArray(service.images) ? [...service.images] : [];
                $('modalTitle').textContent = service ? 'Edit Service' : 'Add Service';
                $('serviceId').value = service?.id ?? '';
                $('serviceName').value = service?.name ?? '';
                const categorySelect = $('serviceCategory');
                const customCategory = $('customServiceCategory');
                const knownCategory = Array.from(categorySelect.options).some(option => option.value === (service?.category ?? 'venues'));
                categorySelect.value = knownCategory ? (service?.category ?? 'venues') : '__custom__';
                customCategory.style.display = knownCategory ? 'none' : 'block';
                customCategory.value = knownCategory ? '' : (service?.category_label || String(service?.category ?? '').replace(/_/g, ' '));
                $('servicePrice').value = service?.price ?? 0;
                $('serviceIcon').value = service?.icon ?? '';
                $('serviceDesc').value = service?.description ?? '';
                $('serviceFreebies').value = Array.isArray(service?.freebies) ? service.freebies.join('\n') : '';
                $('serviceInclusions').value = Array.isArray(service?.inclusions) ? service.inclusions.join('\n') : '';
                $('serviceFeatured').checked = Boolean(service?.featured);
                $('serviceStatus').value = service?.status ?? 'published';
                $('serviceAvailable').value = String(service?.is_available ?? 1);
                $('serviceSort').value = service?.sort_order ?? 0;
                $('serviceImages').value = '';
                syncImages();
                $('serviceModal').classList.add('open');
            }

            function syncImages() {
                $('existingImages').value = JSON.stringify(retainedImages);
                $('imagePreview').innerHTML = retainedImages.map((path, i) => `<span style="position:relative"><img src="${esc(imageUrl(path))}" alt="Existing image ${i+1}"><button type="button" data-remove-image="${i}" title="Remove image" style="position:absolute;right:-5px;top:-5px;border:0;border-radius:50%;background:#9d3932;color:white;width:20px;height:20px;cursor:pointer">Ã—</button></span>`).join('');
            }

            function closeModal() {
                $('serviceModal').classList.remove('open');
            }
            async function saveService(event) {
                event.preventDefault();
                const files = $('serviceImages').files;
                if (retainedImages.length + files.length > 5) {
                    notice('You can keep or upload a maximum of 5 images.', 'err');
                    return;
                }
                for (const file of files) {
                    if (file.size > 4 * 1024 * 1024) {
                        notice('Each image must be 4 MB or smaller.', 'err');
                        return;
                    }
                }
                const form = new FormData($('serviceForm'));
                const selectedCategory = $('serviceCategory').value;
                const categoryValue = selectedCategory === '__custom__' ? $('customServiceCategory').value.trim() : selectedCategory;
                if (!categoryValue) {
                    notice('Please enter the new category name.', 'err');
                    return;
                }
                form.set('category', categoryValue);
                const selectedOption = $('serviceCategory').selectedOptions[0];
                if (selectedCategory === '__custom__' || selectedOption?.dataset.dynamicCategory) {
                    form.set('category_label', selectedCategory === '__custom__' ? categoryValue : selectedOption.textContent);
                }
                form.set('action', 'save');
                form.set('csrf_token', csrf);
                form.set('existing_images', JSON.stringify(retainedImages));
                $('saveBtn').disabled = true;
                $('saveBtn').textContent = 'Saving...';
                try {
                    const data = await request(endpoint, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-Token': csrf
                        },
                        body: form
                    });
                    closeModal();
                    notice(data.message || 'Service saved successfully.');
                    await loadServices();
                } catch (error) {
                    notice(error.message, 'err');
                } finally {
                    $('saveBtn').disabled = false;
                    $('saveBtn').textContent = 'Save Service';
                }
            }
            async function changeAction(action, id) {
                if (action === 'delete' && !(await window.IslaDeleteConfirm.confirm({
                        title: 'Delete Service?',
                        description: 'This permanently deletes the service. Linked booking history will be retained where database relationships allow.',
                        confirmLabel: 'Delete Service',
                        word: 'DELETE'
                    }))) return;
                if (action === 'publish' || action === 'unpublish') {
                    const isPublish = action === 'publish';
                    const accepted = await window.IslaDeleteConfirm.confirm({
                        title: isPublish ? 'Publish Service?' : 'Unpublish Service?',
                        description: isPublish ? 'This service will become visible on the public website. Continue?' : 'This service will be hidden from the public website. Existing booking records will remain unchanged. Continue?',
                        confirmLabel: isPublish ? 'Publish Service' : 'Unpublish Service',
                        requireWord: false,
                        icon: isPublish ? '<span aria-hidden="true">âœ“</span>' : '<span aria-hidden="true">âŠ˜</span>',
                        dangerClass: isPublish ? 'publish-confirm' : ''
                    });
                    if (!accepted) return;
                }
                const form = new FormData();
                form.set('action', action);
                form.set('id', id);
                form.set('csrf_token', csrf);
                if (action === 'delete') form.set('confirm_word', 'DELETE');
                try {
                    const data = await request(endpoint, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-Token': csrf
                        },
                        body: form
                    });
                    notice(data.message || 'Service updated.');
                    await loadServices();
                } catch (error) {
                    notice(error.message, 'err');
                }
            }
            $('addBtn').addEventListener('click', () => openModal());
            $('closeModal').addEventListener('click', closeModal);
            $('cancelBtn').addEventListener('click', closeModal);
            $('serviceCategory').addEventListener('change', () => {
                const custom = $('serviceCategory').value === '__custom__';
                $('customServiceCategory').style.display = custom ? 'block' : 'none';
                if (custom) $('customServiceCategory').focus();
            });
            $('serviceForm').addEventListener('submit', saveService);
            ['searchInput', 'categoryFilter', 'statusFilter'].forEach(id => $(id).addEventListener('input', renderServices));
            $('servicesGrid').addEventListener('click', event => {
                const button = event.target.closest('button[data-action]');
                if (!button) return;
                const id = Number(button.dataset.id),
                    action = button.dataset.action;
                const service = services.find(s => Number(s.id) === id);
                if (action === 'edit') {
                    if (service) openModal(service);
                } else {
                    changeAction(action, id);
                }
            });
            $('imagePreview').addEventListener('click', event => {
                const button = event.target.closest('[data-remove-image]');
                if (!button) return;
                retainedImages.splice(Number(button.dataset.removeImage), 1);
                syncImages();
            });
            $('serviceModal').addEventListener('click', event => {
                if (event.target === $('serviceModal')) closeModal();
            });
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape') closeModal();
            });
            loadServices();
        })();
    </script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        /* Isla De Amor delete-confirmation helper embedded in existing page JS */
        /* Shared Isla De Amor confirmation dialog for irreversible actions. */
        (function() {
            'use strict';
            if (window.IslaDeleteConfirm) return;
            const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            } [c]));
            let modal = null,
                resolver = null,
                busy = false,
                runBusy = false;

            function toast(message, type) {
                let node = document.querySelector('.ida-global-toast');
                if (!node) {
                    node = document.createElement('div');
                    node.className = 'ida-global-toast';
                    node.setAttribute('role', 'status');
                    document.body.appendChild(node);
                }
                node.textContent = String(message || '');
                node.dataset.type = type || 'success';
                node.classList.add('visible');
                clearTimeout(node._hideTimer);
                node._hideTimer = setTimeout(() => node.classList.remove('visible'), 3600);
            }

            function ensure() {
                if (modal) return;
                modal = document.createElement('div');
                modal.className = 'ida-delete-overlay';
                modal.hidden = true;
                modal.innerHTML = `<section class="ida-delete-modal" role="dialog" aria-modal="true" aria-labelledby="ida-delete-title"><div class="ida-delete-icon"><span aria-hidden="true">âŒ«</span></div><h2 id="ida-delete-title">Delete Confirmation?</h2><p class="ida-delete-description"></p><div class="ida-delete-typed-wrap" hidden><label for="ida-delete-word">Type <strong class="ida-delete-required-word"></strong> to confirm</label><input id="ida-delete-word" type="text" autocomplete="off" spellcheck="false"><small class="ida-delete-validation">Enter the exact confirmation word.</small></div><div class="ida-delete-actions"><button type="button" class="ida-delete-cancel">Keep / Cancel</button><button type="button" class="ida-delete-confirm" disabled><span class="ida-delete-btn-text">Confirm Delete</span><span class="ida-delete-spinner" hidden></span></button></div></section>`;
                document.body.appendChild(modal);
                const input = modal.querySelector('#ida-delete-word'),
                    button = modal.querySelector('.ida-delete-confirm');
                input.addEventListener('input', () => {
                    const word = modal.dataset.required || '';
                    const valid = input.value.trim() === word;
                    button.disabled = !valid || busy;
                    modal.querySelector('.ida-delete-validation').textContent = valid ? 'Confirmation word accepted.' : 'The word must match exactly (case-sensitive).';
                });
                modal.querySelector('.ida-delete-cancel').addEventListener('click', () => close(false));
                modal.addEventListener('click', e => {
                    if (e.target === modal && !busy) close(false);
                });
                modal.addEventListener('keydown', e => {
                    if (e.key === 'Escape' && !busy) close(false);
                });
                button.addEventListener('click', () => {
                    if (busy) return;
                    const word = modal.dataset.required || '';
                    if (word && input.value.trim() !== word) return;
                    busy = true;
                    button.disabled = true;
                    modal.querySelector('.ida-delete-cancel').disabled = true;
                    button.querySelector('.ida-delete-btn-text').textContent = 'Processingâ€¦';
                    button.querySelector('.ida-delete-spinner').hidden = false;
                    if (modal.dataset.keepOpen === '1') {
                        const done = resolver;
                        resolver = null;
                        if (done) done(true);
                        return;
                    }
                    close(true);
                });
            }

            function close(value) {
                if (!modal) return;
                const done = resolver;
                resolver = null;
                busy = false;
                modal.classList.remove('is-open');
                modal.querySelector('.ida-delete-confirm').disabled = true;
                modal.querySelector('.ida-delete-cancel').disabled = false;
                modal.querySelector('.ida-delete-spinner').hidden = true;
                modal.querySelector('.ida-delete-btn-text').textContent = modal.dataset.confirmLabel || 'Confirm Delete';
                modal.querySelector('#ida-delete-word').value = '';
                setTimeout(() => {
                    modal.hidden = true;
                    document.body.classList.remove('ida-delete-modal-open');
                    done(value);
                }, 180);
            }

            function confirm(options = {}) {
                ensure();
                if (resolver || runBusy) return Promise.resolve(false);
                const word = options.requireWord === false ? '' : (options.word || 'DELETE');
                modal.dataset.required = word;
                modal.dataset.confirmLabel = options.confirmLabel || 'Confirm Delete';
                modal.dataset.keepOpen = options.keepOpen ? '1' : '0';
                modal.querySelector('#ida-delete-title').textContent = options.title || 'Delete Confirmation?';
                modal.querySelector('.ida-delete-description').textContent = options.description || 'This action cannot be undone. Please review before continuing.';
                modal.querySelector('.ida-delete-icon').innerHTML = options.icon || '<span aria-hidden="true">âŒ«</span>';
                modal.querySelector('.ida-delete-confirm').className = 'ida-delete-confirm ' + (options.dangerClass || '');
                modal.querySelector('.ida-delete-btn-text').textContent = options.confirmLabel || 'Confirm Delete';
                modal.querySelector('.ida-delete-typed-wrap').hidden = !word;
                modal.querySelector('.ida-delete-required-word').textContent = word;
                modal.querySelector('#ida-delete-word').value = '';
                modal.querySelector('.ida-delete-validation').textContent = word ? 'Enter the exact confirmation word.' : '';
                modal.querySelector('.ida-delete-confirm').disabled = !!word;
                modal.hidden = false;
                document.body.classList.add('ida-delete-modal-open');
                requestAnimationFrame(() => {
                    modal.classList.add('is-open');
                    if (word) modal.querySelector('#ida-delete-word').focus();
                    else modal.querySelector('.ida-delete-cancel').focus();
                });
                return new Promise(resolve => {
                    resolver = resolve;
                });
            }
            async function run(options, action) {
                if (runBusy) return false;
                if (!await confirm({
                        ...options,
                        keepOpen: true
                    })) return false;
                runBusy = true;
                try {
                    const result = await action();
                    close(true);
                    return result;
                } catch (error) {
                    close(false);
                    toast(error?.message || 'The action failed.', 'error');
                    throw error;
                } finally {
                    runBusy = false;
                }
            }
            window.IslaDeleteConfirm = {
                confirm,
                run,
                success: message => toast(message, 'success'),
                error: message => toast(message, 'error')
            };
        })();

        /* Admin notification center. Migrated from the former shared admin notifications file. */
        (() => {
            'use strict';
            if (window.IslaAdminNotifications) return;
            const api = '../../api/admin_notifications.php';
            let csrf = '',
                baseline = true,
                lastIds = new Set(),
                busy = false;
            const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            } [c]));
            const style = document.createElement('style');
            style.textContent = `.ida-notif-bell{position:fixed;right:20px;top:20px;z-index:1080;border:0;border-radius:50%;width:54px;height:54px;background:#d94f7d;color:#fff;box-shadow:0 8px 24px #b53a6240;font-size:20px;cursor:pointer}.ida-notif-count{position:absolute;top:-4px;right:-3px;background:#7b263f;color:#fff;border-radius:20px;min-width:20px;height:20px;padding:0 5px;font:700 11px/20px system-ui}.ida-notif-panel{position:fixed;right:20px;top:84px;width:min(380px,calc(100vw - 28px));max-height:65vh;overflow:auto;z-index:1080;background:#fffaf8;color:#513642;border:1px solid #f1c9d6;border-radius:18px;box-shadow:0 18px 48px #4c23302b;padding:14px;display:none}.ida-notif-panel.open{display:block}.ida-notif-head{display:flex;justify-content:space-between;align-items:center;gap:8px;font-weight:700;margin-bottom:8px}.ida-notif-head button{border:0;background:transparent;color:#a64a69;cursor:pointer}.ida-notif-item{display:block;text-align:left;width:100%;border:1px solid #f2dce2;background:#fff;border-radius:12px;padding:10px;margin:7px 0;color:inherit;cursor:pointer}.ida-notif-item.unread{border-color:#e9a7bd;background:#fff3f7}.ida-notif-item strong{display:block;font-size:13px}.ida-notif-item span{display:block;font-size:12px;opacity:.8;margin-top:3px}.ida-notif-empty{padding:20px;text-align:center;color:#927783;font-size:13px}.ida-notif-toast{position:fixed;top:84px;right:20px;z-index:1090;width:min(390px,calc(100vw - 28px));border:1px solid #f0c4d3;border-left:5px solid #d94f7d;border-radius:15px;background:#fffaf8;color:#513642;padding:14px 16px;box-shadow:0 14px 36px #5a2d3929;opacity:0;transform:translateY(-14px);transition:.25s;cursor:pointer}.ida-notif-toast.show{transform:translateY(0);opacity:1}@media(max-width:575px){.ida-notif-bell{right:14px;top:12px}.ida-notif-panel,.ida-notif-toast{right:14px;top:76px}}`;
            style.textContent += '.ida-notif-bell{top:auto!important;right:24px!important;bottom:84px!important}.ida-notif-panel{top:auto!important;right:24px!important;bottom:146px!important}.ida-notif-toast{top:auto!important;right:24px!important;bottom:146px!important}.ida-notif-item[data-tone="danger"],.ida-notif-toast[data-tone="danger"]{background:#fff0f0!important;border-color:#dc3545!important;color:#842029!important}.ida-notif-item[data-tone="success"],.ida-notif-toast[data-tone="success"]{background:#edfff3!important;border-color:#198754!important;color:#146c43!important}.ida-notif-item[data-tone="message"],.ida-notif-toast[data-tone="message"]{background:#eef7ff!important;border-color:#0d6efd!important;color:#084298!important}@media(max-width:575px){.ida-notif-bell{right:14px!important;bottom:84px!important}.ida-notif-panel,.ida-notif-toast{right:14px!important;bottom:146px!important}}';
            const notificationToneObserver = new MutationObserver(() => {
                document.querySelectorAll('.ida-notif-item,.ida-notif-toast').forEach(node => {
                    const text = ((node.dataset.type || '') + ' ' + node.textContent).toLowerCase();
                    node.dataset.tone = /cancel|declin|reject|failed|refund|delet/.test(text) ? 'danger' :
                        /accept|confirm|approv|paid|complete|success/.test(text) ? 'success' :
                        /message|reply|inquiry|contact/.test(text) ? 'message' : 'general';
                });
            });
            notificationToneObserver.observe(document.body, {
                childList: true,
                subtree: true
            });
            document.head.appendChild(style);
            const bell = document.createElement('button');
            bell.className = 'ida-notif-bell';
            bell.type = 'button';
            bell.title = 'Notifications';
            bell.setAttribute('aria-label', 'Notifications');
            bell.innerHTML = 'â™¡<span class="ida-notif-count" hidden>0</span>';
            const panel = document.createElement('section');
            panel.className = 'ida-notif-panel';
            panel.setAttribute('aria-label', 'Notification center');
            panel.innerHTML = '<div class="ida-notif-head"><span>Notifications</span><button type="button" class="ida-notif-read">Mark all read</button></div><div class="ida-notif-list"></div>';
            document.body.append(bell, panel);
            const count = bell.querySelector('.ida-notif-count'),
                list = panel.querySelector('.ida-notif-list');

            function go(n) {
                panel.classList.remove('open');
                if (n.link) location.href = n.link;
                else if (n.booking_id || n.booking_code) location.href = '../pages/Bookings_admin.php';
            }

            function toast(n) {
                const t = document.createElement('div');
                t.className = 'ida-notif-toast';
                t.innerHTML = `<b>${esc(n.title)}</b><small>${esc(n.body||'')}</small>`;
                document.body.appendChild(t);
                requestAnimationFrame(() => t.classList.add('show'));
                t.onclick = () => go(n);
                setTimeout(() => {
                    t.classList.remove('show');
                    setTimeout(() => t.remove(), 300)
                }, 7000)
            }

            function render(rows) {
                list.innerHTML = '';
                if (!rows.length) {
                    list.innerHTML = '<div class="ida-notif-empty">No notifications yet.</div>';
                    return
                }
                rows.forEach(n => {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'ida-notif-item' + (!Number(n.is_read) ? ' unread' : '');
                    b.innerHTML = `<strong>${esc(n.title)}</strong><span>${esc(n.body||'')} Â· ${esc(n.created_at||'')}</span>`;
                    b.onclick = () => {
                        if (!Number(n.is_read)) markRead(n.id);
                        go(n)
                    };
                    list.appendChild(b)
                })
            }
            async function markRead(id) {
                const fd = new FormData();
                fd.set('action', 'read');
                fd.set('id', id);
                fetch(api, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-Token': csrf
                    },
                    body: fd
                }).catch(() => {})
            }
            async function poll() {
                if (busy || document.hidden) return;
                busy = true;
                try {
                    const r = await fetch(api, {
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json'
                        }
                    });
                    if (r.status === 401) {
                        bell.hidden = true;
                        panel.hidden = true;
                        return
                    }
                    if (!r.ok) return;
                    const d = await r.json();
                    if (!d.success) return;
                    csrf = d.csrf_token || csrf;
                    count.textContent = d.unread > 99 ? '99+' : String(d.unread || 0);
                    count.hidden = Number(d.unread || 0) === 0;
                    const rows = Array.isArray(d.notifications) ? d.notifications : [];
                    render(rows);
                    if (baseline) {
                        lastIds = new Set(rows.map(x => String(x.id)));
                        baseline = false
                    } else {
                        rows.slice().reverse().forEach(n => {
                            const id = String(n.id);
                            if (!lastIds.has(id)) {
                                lastIds.add(id);
                                toast(n)
                            }
                        });
                        if (lastIds.size > 100) lastIds = new Set(rows.map(x => String(x.id)))
                    }
                } catch (_) {} finally {
                    busy = false
                }
            }
            bell.onclick = () => panel.classList.toggle('open');
            panel.querySelector('.ida-notif-read').onclick = () => {
                const fd = new FormData();
                fd.set('action', 'read_all');
                fetch(api, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-Token': csrf
                    },
                    body: fd
                }).then(poll)
            };
            document.addEventListener('click', e => {
                if (!panel.contains(e.target) && !bell.contains(e.target)) panel.classList.remove('open')
            });
            poll();
            setInterval(poll, 15000);
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) poll()
            });
            window.IslaAdminNotifications = {
                refresh: poll
            };
        })();


        (() => {
            'use strict';

            const sidebar = document.getElementById('adminSidebar');
            const toggle = document.querySelector('.sidebar-toggle');
            const backdrop = document.querySelector('.sidebar-backdrop');

            if (!sidebar || !toggle || !backdrop) {
                return;
            }

            // Keep the unread-message badge consistent across every admin page.
            function refreshAdminMessageBadge() {
                fetch('../../api/contact.php?action=list_threads', {
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json'
                        }
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (!result || !result.success || !Array.isArray(result.threads)) return;
                        const unread = result.threads.reduce((total, thread) =>
                            total + (thread.status === 'archived' ? 0 : Number(thread.unread_count || 0)), 0);
                        document.querySelectorAll('.message-badge').forEach(badge => {
                            badge.textContent = unread > 99 ? '99+' : String(unread);
                            badge.hidden = unread < 1;
                        });
                    })
                    .catch(() => {});
            }

            refreshAdminMessageBadge();

            // Refresh when returning to the tab and when the message nav is used.
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) refreshAdminMessageBadge();
            });

            document.querySelectorAll('.sidebar-menu a[href*="Message.php"]').forEach(link => {
                link.addEventListener('click', refreshAdminMessageBadge);
            });

            window.setInterval(() => {
                if (!document.hidden) refreshAdminMessageBadge();
            }, 30000);

            const mobileBreakpoint = 1023.98;

            const isMobile = () => {
                return window.innerWidth <= mobileBreakpoint;
            };

            const setOpen = open => {
                const shouldOpen = Boolean(open) && isMobile();

                document.body.classList.toggle(
                    'sidebar-open',
                    shouldOpen
                );

                document.body.style.overflow = shouldOpen ? 'hidden' : '';

                toggle.setAttribute(
                    'aria-expanded',
                    String(shouldOpen)
                );

                toggle.setAttribute(
                    'aria-label',
                    shouldOpen ?
                    'Close admin navigation' :
                    'Open admin navigation'
                );

                backdrop.hidden = !shouldOpen;
            };

            toggle.addEventListener('click', () => {
                const currentlyOpen =
                    toggle.getAttribute('aria-expanded') === 'true';

                setOpen(!currentlyOpen);
            });

            backdrop.addEventListener('click', () => {
                setOpen(false);
            });

            sidebar.addEventListener('click', event => {
                const link = event.target.closest('a');

                if (link) {
                    setOpen(false);
                }
            });

            document.addEventListener('keydown', event => {
                if (event.key === 'Escape') {
                    setOpen(false);
                }
            });

            window.addEventListener('resize', () => {
                if (!isMobile()) {
                    setOpen(false);
                }
            });

            // Initial state.
            setOpen(false);
        })();

        /* ============================================================
           MERGED: Isla_Motion.js â€” scroll choreography and micro-interactions
           ============================================================ */
        /* Isla De Amor â€” scroll choreography and micro-interactions */
        (() => {
            'use strict';
            if (window.__idaMotionReady) return;
            window.__idaMotionReady = true;
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            // Electric logo glow: activate only while the original logo is in view.
            // CSS provides the animation; this observer pauses off-screen logos and
            // respects reduced-motion and tab visibility without touching navigation.
            const electricLogos = [...document.querySelectorAll(
                '[data-electric-logo], [data-electric-logo-lockup], [data-electric-logo-text]'
            )];
            if (electricLogos.length && !reduced) {
                const setLogoMotion = (element, active) => {
                    element.classList.toggle('ida-electric-ready', active && !document.hidden);
                };
                if ('IntersectionObserver' in window) {
                    const logoObserver = new IntersectionObserver(entries => {
                        entries.forEach(entry => setLogoMotion(entry.target, entry.isIntersecting));
                    }, {
                        threshold: 0.08
                    });
                    electricLogos.forEach(element => logoObserver.observe(element));
                    document.addEventListener('visibilitychange', () => {
                        if (document.hidden) {
                            electricLogos.forEach(element => element.classList.remove('ida-electric-ready'));
                            return;
                        }
                        electricLogos.forEach(element => {
                            const rect = element.getBoundingClientRect();
                            setLogoMotion(element, rect.bottom > 0 && rect.top < window.innerHeight);
                        });
                    }, {
                        passive: true
                    });
                } else {
                    electricLogos.forEach(element => setLogoMotion(element, true));
                }
            }

            const progress = document.createElement('div');
            progress.className = 'ida-scroll-progress';
            progress.setAttribute('aria-hidden', 'true');
            document.body.appendChild(progress);

            const updateProgress = () => {
                const max = document.documentElement.scrollHeight - window.innerHeight;
                const ratio = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
                progress.style.width = `${ratio * 100}%`;
            };
            window.addEventListener('scroll', updateProgress, {
                passive: true
            });
            window.addEventListener('resize', updateProgress, {
                passive: true
            });
            updateProgress();

            const revealSelectors = [
                'main > section', '.service-section', '.section-heading', '.card',
                '.package-card', '.stat-card', '.extra-service-card', '.benefit-item',
                '.contact-grid > *', '.contact-intro', '.map-section', '.contact-cta',
                '.footer-container > *', '.details-card', '.details-hero .hero-content',
                '.admin-card', '.dashboard-card', '.message-card', '.service-item',
                '.booking-card', '.gallery-item', '.table-responsive', '.page-header'
            ].join(',');
            const candidates = [...document.querySelectorAll(revealSelectors)]
                .filter(el => !el.closest('.ida-no-reveal') && !el.classList.contains('ida-reveal'));
            candidates.forEach((el, i) => {
                el.classList.add('ida-reveal');
                if (el.matches('.contact-grid > :first-child, .footer-container > :nth-child(odd)')) el.classList.add('ida-reveal-left');
                else if (el.matches('.contact-grid > :last-child, .footer-container > :nth-child(even)')) el.classList.add('ida-reveal-right');
                else if (el.matches('.card, .package-card, .stat-card, .admin-card')) el.classList.add('ida-reveal-scale');
                el.style.setProperty('--ida-reveal-delay', `${Math.min(i % 5, 4) * 65}ms`);
            });

            if (reduced || !('IntersectionObserver' in window)) {
                candidates.forEach(el => el.classList.add('ida-visible'));
            } else {
                const observer = new IntersectionObserver(entries => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('ida-visible');
                            observer.unobserve(entry.target);
                        }
                    });
                }, {
                    threshold: 0.12,
                    rootMargin: '0px 0px -45px 0px'
                });
                candidates.forEach(el => observer.observe(el));
            }

            // Reveal content inserted later by filters, search, or admin-side rendering.
            if ('MutationObserver' in window && !reduced) {
                const liveObserver = new MutationObserver(records => {
                    records.forEach(record => record.addedNodes.forEach(node => {
                        if (!(node instanceof HTMLElement)) return;
                        const targets = [];
                        if (node.matches?.(revealSelectors)) targets.push(node);
                        targets.push(...(node.querySelectorAll?.(revealSelectors) || []));
                        targets.forEach(el => {
                            if (el.classList.contains('ida-reveal')) return;
                            el.classList.add('ida-reveal');
                            el.style.setProperty('--ida-reveal-delay', '0ms');
                            requestAnimationFrame(() => el.classList.add('ida-visible'));
                        });
                    }));
                });
                liveObserver.observe(document.body, {
                    childList: true,
                    subtree: true
                });
            }

            document.querySelectorAll('a[href^="#"]').forEach(link => {
                link.addEventListener('click', event => {
                    const id = link.getAttribute('href');
                    if (!id || id === '#') return;
                    const target = document.querySelector(id);
                    if (!target) return;
                    event.preventDefault();
                    target.scrollIntoView({
                        behavior: reduced ? 'auto' : 'smooth',
                        block: 'start'
                    });
                    if (history.replaceState) history.replaceState(null, '', id);
                });
            });

            document.querySelectorAll('.back-to-top, #backToTop').forEach(button => {
                button.addEventListener('click', () => window.scrollTo({
                    top: 0,
                    behavior: reduced ? 'auto' : 'smooth'
                }));
            });
        })();
        /* Isla De Amor â€” smooth theme switch motion. Kept inside existing page JS. */
        (function() {
            if (window.__idaSmoothThemeMotionInstalled) return;
            window.__idaSmoothThemeMotionInstalled = true;
            var timer = 0;
            document.addEventListener('click', function(event) {
                var toggle = event.target && event.target.closest && event.target.closest('#themeToggle, #pageThemeToggle, #guestThemeToggle, .theme-toggle, [data-theme-toggle]');
                if (!toggle) return;
                if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                document.body.classList.add('theme-transitioning');
                if (timer) window.clearTimeout(timer);
                timer = window.setTimeout(function() {
                    document.body.classList.remove('theme-transitioning');
                    timer = 0;
                }, 760);
            }, true);
            window.addEventListener('storage', function(event) {
                if (event.key !== 'islaTheme' && event.key !== 'adminTheme') return;
                if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                document.body.classList.add('theme-transitioning');
                if (timer) window.clearTimeout(timer);
                timer = window.setTimeout(function() {
                    document.body.classList.remove('theme-transitioning');
                    timer = 0;
                }, 760);
            });
        })();


        /* Shared admin theme controller + animated ocean topography for every admin page.
           One delegated click handler prevents pages from toggling the theme twice. */
        (function() {
            'use strict';
            if (window.__islaAdminSharedVisuals) return;
            window.__islaAdminSharedVisuals = true;
            const body = document.body,
                key = 'adminTheme';
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            function getButton() {
                return document.querySelector('.admin-page-header .theme-toggle, .logout-theme-toggle');
            }

            function applyTheme() {
                const dark = localStorage.getItem(key) === 'dark';
                body.classList.toggle('dark-mode', dark);
                body.classList.toggle('light-mode', !dark);
                const btn = getButton();
                if (btn) {
                    btn.innerHTML = '<i class="fa-solid ' + (dark ? 'fa-sun' : 'fa-moon') + '" aria-hidden="true"></i><span>' + (dark ? 'Light mode' : 'Dark mode') + '</span>';
                    btn.setAttribute('aria-pressed', String(dark));
                    btn.setAttribute('title', dark ? 'Switch to light mode' : 'Switch to dark mode');
                }
            }

            function ensureToggle() {
                const header = document.querySelector('.admin-page-header');
                if (!header) return;
                const existing = header.querySelectorAll('.theme-toggle');
                existing.forEach((btn, index) => {
                    if (index > 0) btn.remove();
                });
                if (header.querySelector('.theme-toggle')) return;
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'theme-toggle';
                btn.setAttribute('aria-label', 'Toggle light and dark mode');
                header.appendChild(btn);
            }
            ensureToggle();
            applyTheme();
            document.addEventListener('click', function(event) {
                const btn = event.target.closest('.admin-page-header .theme-toggle, .logout-theme-toggle');
                if (!btn) return;
                localStorage.setItem(key, body.classList.contains('dark-mode') ? 'light' : 'dark');
                applyTheme();
                window.dispatchEvent(new Event('admin:themechange'));
            });
            window.addEventListener('storage', event => {
                if (event.key === key) applyTheme();
            });
            window.addEventListener('admin:themechange', applyTheme);
            const canvas = document.createElement('canvas');
            canvas.className = 'admin-topography-bg';
            canvas.setAttribute('aria-hidden', 'true');
            canvas.id = 'admin-topography-bg';
            body.prepend(canvas);
            const ctx = canvas.getContext('2d', {
                alpha: true
            });
            if (!ctx) return;
            let w = 0,
                h = 0,
                raf = 0,
                t = 0,
                last = 0,
                visible = !document.hidden;

            function resize() {
                const d = Math.min(window.devicePixelRatio || 1, 1.5);
                w = innerWidth;
                h = innerHeight;
                canvas.width = Math.round(w * d);
                canvas.height = Math.round(h * d);
                canvas.style.width = w + 'px';
                canvas.style.height = h + 'px';
                ctx.setTransform(d, 0, 0, d, 0, 0);
            }

            function draw(now) {
                raf = 0;
                if (!visible) return;
                if (!reduced && now - last < 45) {
                    raf = requestAnimationFrame(draw);
                    return;
                }
                last = now;
                t += reduced ? 0 : .006;
                ctx.clearRect(0, 0, w, h);
                const dark = body.classList.contains('dark-mode');
                const line = dark ? '101,184,203' : '199,166,120',
                    accent = dark ? '101,184,203' : '184,92,120';
                const spacing = Math.max(32, Math.min(46, w / 28));
                for (let k = -5; k < Math.ceil(h / spacing) + 6; k++) {
                    ctx.beginPath();
                    for (let x = -20; x <= w + 20; x += 8) {
                        const y = k * spacing + Math.sin(x * .006 + t * 1.7 + k * .45) * 22 + Math.cos(x * .003 - t + k * .2) * 13;
                        if (x === -20) ctx.moveTo(x, y);
                        else ctx.lineTo(x, y);
                    }
                    ctx.strokeStyle = 'rgba(' + (k % 4 === 0 ? accent : line) + ',' + (dark ? .20 : .17) + ')';
                    ctx.lineWidth = k % 4 === 0 ? 1.2 : .8;
                    ctx.stroke();
                }
                if (!reduced) raf = requestAnimationFrame(draw);
            }

            function wake() {
                if (!raf && visible) raf = requestAnimationFrame(draw);
            }
            resize();
            wake();
            window.addEventListener('resize', () => {
                resize();
                wake();
            }, {
                passive: true
            });
            window.addEventListener('admin:themechange', () => {
                if (!reduced) {
                    t += .2;
                    wake();
                }
            });
            window.addEventListener('storage', e => {
                if (e.key === key) wake();
            });
            document.addEventListener('visibilitychange', () => {
                visible = !document.hidden;
                if (visible) wake();
                else if (raf) {
                    cancelAnimationFrame(raf);
                    raf = 0;
                }
            });
        })();
    </script>
</body>

</html>
