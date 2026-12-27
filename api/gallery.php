<?php
declare(strict_types=1);

/* FIXED: this file used to open its own PDO connection with the
   credentials hardcoded inline. Every other endpoint uses the single
   shared connection in api/database.php, so this now reuses it — one
   connection, one place to change the credentials. */
require_once __DIR__ . '/database.php';

$requestMethod = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
$adminListing = $requestMethod === 'GET' && ($_GET['scope'] ?? '') === 'admin';
require_once dirname(__DIR__) . (($requestMethod === 'POST' || $adminListing) ? '/config/admin.php' : '/config/session.php');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

function galleryResponse(int $code, array $payload): never
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function galleryTextLength(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function galleryCategoryFolder(string $category): string
{
    $ascii = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $category) : $category;
    if (!is_string($ascii)) $ascii = $category;
    $slug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $ascii), '-'));
    return $slug !== '' ? substr($slug, 0, 60) : 'category-' . substr(hash('sha256', $category), 0, 10);
}

function galleryManagedImage(string $relativePath): ?array
{
    $path = str_replace('\\', '/', $relativePath);
    if (!preg_match(
        '#\Auploads/gallery/(?:[a-z0-9-]+/)?(gallery-[a-f0-9]{24}\.(?:jpg|png|gif|webp))\z#i',
        $path,
        $matches
    )) {
        return null;
    }
    return [
        'relative' => $path,
        'filename' => $matches[1],
        'absolute' => app_path($path),
    ];
}

function galleryPageSelections(PDO $pdo): array
{
    $keys = ['index_gallery_image_ids', 'home_gallery_image_ids'];
    $stmt = $pdo->prepare(
        'SELECT content_key, content_value FROM homepage_content WHERE content_key IN (?, ?)'
    );
    $stmt->execute($keys);
    $stored = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    $selections = [];
    foreach ($keys as $key) {
        $ids = [];
        if (isset($stored[$key]) && is_string($stored[$key])) {
            $ids = array_values(array_unique(array_filter(
                array_map('intval', explode(',', $stored[$key])),
                static fn(int $id): bool => $id > 0
            )));
        }
        $selections[$key] = $ids;
    }
    return $selections;
}

function gallerySavePageSelection(PDO $pdo, string $key, int $imageId, bool $display): void
{
    $selection = galleryPageSelections($pdo);
    $ids = $selection[$key];
    $ids = $display
        ? array_values(array_unique(array_merge($ids, [$imageId])))
        : array_values(array_diff($ids, [$imageId]));
    sort($ids, SORT_NUMERIC);
    $stmt = $pdo->prepare(
        'INSERT INTO homepage_content (content_key, content_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE content_value = VALUES(content_value)'
    );
    $stmt->execute([$key, implode(',', $ids)]);
}

try {
    $pdo    = islaDatabase();
    $method = $requestMethod;
    $rawInput = file_get_contents('php://input');
    $input = json_decode((string)$rawInput, true);
    if (!is_array($input)) {
        $input = $_POST;
    }
    $action = (string)($input['action'] ?? 'add');

// ---------- READ (public) ----------
    if ($method === 'GET') {
        if ($adminListing && !admin_is_authorized()) {
            galleryResponse(403, ['ok' => false, 'message' => 'Administrator login required.']);
        }

        $selections = galleryPageSelections($pdo);
        $indexIds = array_fill_keys($selections['index_gallery_image_ids'], true);
        $homeIds = array_fill_keys($selections['home_gallery_image_ids'], true);
        $displayPage = strtolower(trim((string)($_GET['display'] ?? '')));
        $publishedFilter = $adminListing ? '' : 'WHERE is_published = 1';
        if (!$adminListing && in_array($displayPage, ['index', 'home'], true)) {
            $settingKey = $displayPage === 'index'
                ? 'index_gallery_image_ids'
                : 'home_gallery_image_ids';
            $selectedIds = $selections[$settingKey];
            $settingCheck = $pdo->prepare('SELECT content_value FROM homepage_content WHERE content_key = ? LIMIT 1');
            $settingCheck->execute([$settingKey]);
            $settingExists = $settingCheck->fetchColumn() !== false;
            if ($settingExists && !$selectedIds) {
                $publishedFilter .= $publishedFilter ? ' AND ' : 'WHERE ';
                $publishedFilter .= '1 = 0';
            } elseif ($selectedIds) {
                $placeholders = implode(',', array_fill(0, count($selectedIds), '?'));
                $publishedFilter .= $publishedFilter ? ' AND ' : 'WHERE ';
                $publishedFilter .= "id IN ({$placeholders})";
            }
        }
        $sql = "SELECT id, image_url, title, category, alt_text, is_published
                FROM gallery_images
                {$publishedFilter}
                ORDER BY sort_order ASC, id DESC";
        $stmt = $pdo->prepare($sql);
        $activeDisplayIds = in_array($displayPage, ['index', 'home'], true)
            ? $selections[$displayPage === 'index' ? 'index_gallery_image_ids' : 'home_gallery_image_ids']
            : [];
        if (!$adminListing && in_array($displayPage, ['index', 'home'], true) && $activeDisplayIds) {
            $stmt->execute($activeDisplayIds);
        } else {
            $stmt->execute();
        }

$images = array_map(static function (array $row): array {
            $storedPath = (string)($row['image_url'] ?? '');
            $isExternal = (bool)preg_match('#^https?://#i', $storedPath);
            $localPath = ltrim(str_replace('\\', '/', $storedPath), '/');
            $safeLocal = $localPath !== '' && !in_array('..', explode('/', $localPath), true);
            $imageSrc = ($isExternal || ($safeLocal && is_file(app_path($localPath))))
                ? upload_url($storedPath)
                : url('images/hero/placeholder.svg');
            return [
                'id'       => (int)$row['id'],
                'src'      => $imageSrc,
                'name'     => $row['title'] ?: 'Wedding highlight',
                'category' => $row['category'] ?: 'Wedding',
                'alt'      => $row['alt_text'] ?: ($row['title'] ?: 'Wedding highlight'),
                'isPublished' => (int)($row['is_published'] ?? 1) === 1,
                'showIndex' => isset($indexIds[(int)$row['id']]),
                'showHome' => isset($homeIds[(int)$row['id']]),
            ];
        }, $stmt->fetchAll());

galleryResponse(200, ['ok' => true, 'images' => $images]);
    }

// ---------- WRITE (admin only) ----------
    if ($method !== 'POST') {
        galleryResponse(405, ['ok' => false, 'message' => 'Method not allowed.']);
    }

$adminSession = $_SESSION['admin'] ?? null;
    $isAdminSession = is_array($adminSession)
        && !empty($adminSession['id'])
        && in_array(($adminSession['role'] ?? ''), ['owner', 'admin'], true);
    $legacyAdminSession = !empty($_SESSION['user']['is_admin']) && in_array($_SESSION['user']['role'] ?? '', ['owner','admin'], true);
    if (!$isAdminSession && !$legacyAdminSession) {
        galleryResponse(403, ['ok' => false, 'message' => 'Admin login required.']);
    }

// CSRF check — pareho ng contact.php
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if ($token === '' || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        galleryResponse(403, ['ok' => false, 'message' => 'Invalid security token. Please refresh the page.']);
    }

if ($action === 'upload') {
        $file = $_FILES['image'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            galleryResponse(400, ['ok' => false, 'message' => 'Choose an image to upload.']);
        }
        if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > UPLOAD_MAX_BYTES) {
            galleryResponse(400, ['ok' => false, 'message' => 'Each image must be 4 MB or smaller.']);
        }
        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            galleryResponse(400, ['ok' => false, 'message' => 'The uploaded file is invalid.']);
        }
        $defaultTitle = pathinfo((string)($file['name'] ?? ''), PATHINFO_FILENAME);
        $title = trim((string)($_POST['title'] ?? $defaultTitle));
        $category = trim((string)($_POST['category'] ?? 'Wedding'));
        $alt = trim((string)($_POST['alt'] ?? $title));
        if (galleryTextLength($title) > 180 || galleryTextLength($category) < 1 || galleryTextLength($category) > 100 || galleryTextLength($alt) > 255) {
            galleryResponse(422, ['ok' => false, 'message' => 'Enter a valid photo title, category, and alt text.']);
        }
        $imageInfo = @getimagesize($file['tmp_name']);
        $mime = $imageInfo['mime'] ?? '';
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
        if (!isset($allowed[$mime])) {
            galleryResponse(400, ['ok' => false, 'message' => 'Only JPG, PNG, GIF, and WEBP images are allowed.']);
        }
        $categoryFolder = galleryCategoryFolder($category);
        $directory = UPLOADS_PATH . '/gallery/' . $categoryFolder;
        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            galleryResponse(500, ['ok' => false, 'message' => 'The category folder could not be created in the gallery.']);
        }
        $filename = 'gallery-' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
            galleryResponse(500, ['ok' => false, 'message' => 'The image could not be saved. Check uploads directory permissions.']);
        }
        $relativePath = 'uploads/gallery/' . $categoryFolder . '/' . $filename;
        try {
            $pdo->prepare(
                "INSERT INTO gallery_images (image_url, title, category, alt_text, is_published, sort_order) VALUES (?, ?, ?, ?, 1, 0)"
            )->execute([$relativePath, $title ?: 'Wedding highlight', $category ?: 'Wedding', $alt ?: 'Wedding highlight']);
        } catch (Throwable $error) {
            if (is_file($directory . '/' . $filename) && !@unlink($directory . '/' . $filename)) {
                error_log('Unable to remove a gallery upload after its database insert failed.');
            }
            throw $error;
        }
        galleryResponse(201, ['ok' => true, 'message' => 'Image uploaded.', 'src' => upload_url($relativePath)]);
    }

    if ($action === 'add') {
        $src      = trim((string)($input['src'] ?? ''));
        $title    = trim((string)($input['title'] ?? ''));
        $category = trim((string)($input['category'] ?? ''));
        $altText  = trim((string)($input['alt'] ?? ''));

if ($src === '') {
            galleryResponse(400, ['ok' => false, 'message' => 'A valid image URL is required.']);
        }

$pdo->prepare(
            "INSERT INTO gallery_images (image_url, title, category, alt_text, is_published, sort_order)
             VALUES (?, ?, ?, ?, 1, 0)"
                )->execute([
            $src,
            $title ?: 'Wedding highlight',
            $category ?: 'Wedding',
            $altText ?: ($title ?: 'Wedding highlight'),
        ]);


galleryResponse(201, ['ok' => true, 'message' => 'Image added to gallery.']);
    }

if ($action === 'update') {
    $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        galleryResponse(400, ['ok' => false, 'message' => 'A valid image id is required.']);
    }
    $title = trim((string)($input['title'] ?? ''));
    $category = trim((string)($input['category'] ?? ''));
    $alt = trim((string)($input['alt'] ?? ''));
    $showIndex = (int)($input['show_index'] ?? 0) === 1;
    $showHome = (int)($input['show_home'] ?? 0) === 1;
    if (
        $title === '' || $category === ''
        || galleryTextLength($title) > 180
        || galleryTextLength($category) > 100
        || galleryTextLength($alt) > 255
    ) {
        galleryResponse(422, ['ok' => false, 'message' => 'Enter a photo title and category within the allowed lengths.']);
    }
    $check = $pdo->prepare('SELECT id, image_url FROM gallery_images WHERE id = ? LIMIT 1');
    $check->execute([$id]);
    $existing = $check->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        galleryResponse(404, ['ok' => false, 'message' => 'That gallery image no longer exists.']);
    }
    $storedImage = galleryManagedImage((string)$existing['image_url']);
    $newRelativePath = (string)$existing['image_url'];
    $movedImage = false;
    if ($storedImage && is_file($storedImage['absolute'])) {
        $newRelativePath = 'uploads/gallery/' . galleryCategoryFolder($category) . '/' . $storedImage['filename'];
    }
    if ($storedImage && $storedImage['relative'] !== $newRelativePath && is_file($storedImage['absolute'])) {
        $targetDirectory = UPLOADS_PATH . '/gallery/' . galleryCategoryFolder($category);
        if (!is_dir($targetDirectory) && !@mkdir($targetDirectory, 0775, true) && !is_dir($targetDirectory)) {
            galleryResponse(500, ['ok' => false, 'message' => 'The category folder could not be created in the gallery.']);
        }
        $targetPath = app_path($newRelativePath);
        if (file_exists($targetPath) || !@rename($storedImage['absolute'], $targetPath)) {
            galleryResponse(500, ['ok' => false, 'message' => 'The photo could not be moved into its category folder.']);
        }
        $movedImage = true;
    }
    try {
        $update = $pdo->prepare('UPDATE gallery_images SET image_url = ?, title = ?, category = ?, alt_text = ? WHERE id = ?');
        $update->execute([$newRelativePath, $title, $category, $alt, $id]);
        if ($movedImage && $update->rowCount() !== 1) {
            throw new RuntimeException('The gallery photo changed while its category was being updated.');
        }
    } catch (Throwable $error) {
        if ($movedImage && !@rename(app_path($newRelativePath), $storedImage['absolute'])) {
            error_log('Unable to restore a gallery image after its category update failed.');
        }
        throw $error;
    }
    $pdo->beginTransaction();
    try {
        gallerySavePageSelection($pdo, 'index_gallery_image_ids', (int)$id, $showIndex);
        gallerySavePageSelection($pdo, 'home_gallery_image_ids', (int)$id, $showHome);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
    galleryResponse(200, ['ok' => true, 'message' => 'Photo details saved.']);
}

if ($action === 'organize') {
    $stmt = $pdo->query('SELECT id, image_url, category FROM gallery_images ORDER BY id');
    $update = $pdo->prepare('UPDATE gallery_images SET image_url = ? WHERE id = ?');
    $moved = 0;
    $skipped = 0;
    $failed = 0;
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $image) {
        $storedImage = galleryManagedImage((string)$image['image_url']);
        if (!$storedImage || !is_file($storedImage['absolute'])) {
            $skipped++;
            continue;
        }
        $categoryFolder = galleryCategoryFolder((string)($image['category'] ?? 'Wedding'));
        $newRelativePath = 'uploads/gallery/' . $categoryFolder . '/' . $storedImage['filename'];
        if ($storedImage['relative'] === $newRelativePath) {
            $skipped++;
            continue;
        }
        $targetDirectory = UPLOADS_PATH . '/gallery/' . $categoryFolder;
        if (!is_dir($targetDirectory) && !@mkdir($targetDirectory, 0775, true) && !is_dir($targetDirectory)) {
            error_log('Unable to create a gallery category folder for image ' . (int)$image['id'] . '.');
            $failed++;
            continue;
        }
        $targetPath = app_path($newRelativePath);
        if (file_exists($targetPath) || !@rename($storedImage['absolute'], $targetPath)) {
            error_log('Unable to move gallery image ' . (int)$image['id'] . ' into its category folder.');
            $failed++;
            continue;
        }
        try {
            $update->execute([$newRelativePath, (int)$image['id']]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('The gallery photo changed while folders were being organized.');
            }
            $moved++;
        } catch (Throwable $error) {
            if (!@rename($targetPath, $storedImage['absolute'])) {
                error_log('Unable to restore a gallery image after its organization update failed.');
            }
            error_log('Gallery image organization failed for image ' . (int)$image['id'] . ': ' . $error->getMessage());
            $failed++;
        }
    }
    $message = $failed
        ? "Moved {$moved} photo(s); {$skipped} skipped and {$failed} could not be moved."
        : "Moved {$moved} photo(s) into category folders; {$skipped} already organized or not locally managed.";
    galleryResponse($failed ? 207 : 200, [
        'ok' => $failed === 0,
        'message' => $message,
        'moved' => $moved,
        'skipped' => $skipped,
        'failed' => $failed,
    ]);
}

if ($action === 'unpublish' || $action === 'publish') {
    $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
            galleryResponse(400, ['ok' => false, 'message' => 'A valid image id is required.']);
        }
    $published = $action === 'publish' ? 1 : 0;
    $check = $pdo->prepare('SELECT id FROM gallery_images WHERE id = ? LIMIT 1');
    $check->execute([$id]);
    if (!$check->fetchColumn()) {
        galleryResponse(404, ['ok' => false, 'message' => 'That gallery image no longer exists.']);
    }
    $pdo->prepare('UPDATE gallery_images SET is_published = ? WHERE id = ?')
        ->execute([$published, $id]);
    galleryResponse(200, [
        'ok' => true,
        'message' => $published ? 'Image restored to the public gallery.' : 'Image removed from the public gallery.',
    ]);
    }

if ($action === 'delete') {
    $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        galleryResponse(400, ['ok' => false, 'message' => 'A valid image id is required.']);
    }
    $check = $pdo->prepare('SELECT id, image_url FROM gallery_images WHERE id = ? LIMIT 1');
    $check->execute([$id]);
    $existing = $check->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        galleryResponse(404, ['ok' => false, 'message' => 'That gallery image no longer exists.']);
    }

    $pdo->beginTransaction();
    try {
        foreach (['index_gallery_image_ids', 'home_gallery_image_ids'] as $settingKey) {
            gallerySavePageSelection($pdo, $settingKey, (int)$id, false);
        }
        $delete = $pdo->prepare('DELETE FROM gallery_images WHERE id = ?');
        $delete->execute([$id]);
        if ($delete->rowCount() !== 1) {
            throw new RuntimeException('The gallery photo changed before it could be deleted.');
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }

    $managed = galleryManagedImage((string)$existing['image_url']);
    if ($managed && is_file($managed['absolute'])) {
        if (!@unlink($managed['absolute'])) {
            error_log('Gallery photo database row deleted, but uploaded file could not be removed: ' . $managed['absolute']);
        }
    }
    galleryResponse(200, ['ok' => true, 'message' => 'Gallery photo deleted permanently.']);
}

galleryResponse(400, ['ok' => false, 'message' => 'Unknown action.']);
} catch (Throwable $error) {
    error_log('Isla De Amor gallery error: ' . $error->getMessage());
    galleryResponse(500, ['ok' => false, 'message' => 'Server error.']);
}
