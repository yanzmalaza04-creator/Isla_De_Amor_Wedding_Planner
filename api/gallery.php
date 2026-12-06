<?php
declare(strict_types=1);

/* FIXED: this file used to open its own PDO connection with the
   credentials hardcoded inline. Every other endpoint uses the single
   shared connection in api/database.php, so this now reuses it — one
   connection, one place to change the credentials. */
require_once __DIR__ . '/database.php';

require_once dirname(__DIR__) . (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? '/config/admin.php' : '/config/session.php');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

function galleryResponse(int $code, array $payload): never
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo    = islaDatabase();
    $method = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $rawInput = file_get_contents('php://input');
    $input = json_decode((string)$rawInput, true);
    if (!is_array($input)) {
        $input = $_POST;
    }
    $action = (string)($input['action'] ?? 'add');

// ---------- READ (public) ----------
    if ($method === 'GET') {
        $stmt = $pdo->prepare(
            "SELECT id, image_url, title, category, alt_text
             FROM gallery_images
             WHERE is_published = 1
             ORDER BY sort_order ASC, id DESC
             LIMIT 24"
        );
        $stmt->execute();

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
        $imageInfo = @getimagesize($file['tmp_name']);
        $mime = $imageInfo['mime'] ?? '';
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
        if (!isset($allowed[$mime])) {
            galleryResponse(400, ['ok' => false, 'message' => 'Only JPG, PNG, GIF, and WEBP images are allowed.']);
        }
        $directory = UPLOADS_PATH . '/gallery';
        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            galleryResponse(500, ['ok' => false, 'message' => 'The gallery upload directory could not be created.']);
        }
        $filename = 'gallery-' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
            galleryResponse(500, ['ok' => false, 'message' => 'The image could not be saved. Check uploads directory permissions.']);
        }
        $relativePath = 'uploads/gallery/' . $filename;
        $title = trim((string)($_POST['title'] ?? pathinfo((string)$file['name'], PATHINFO_FILENAME)));
        $category = trim((string)($_POST['category'] ?? 'Beach'));
        $alt = trim((string)($_POST['alt'] ?? $title));
        $pdo->prepare(
            "INSERT INTO gallery_images (image_url, title, category, alt_text, is_published, sort_order) VALUES (?, ?, ?, ?, 1, 0)"
        )->execute([$relativePath, $title ?: 'Wedding highlight', $category ?: 'Wedding', $alt ?: 'Wedding highlight']);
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

if ($action === 'unpublish') {
        $id = (int)($input['id'] ?? 0);
        if ($id <= 0) {
            galleryResponse(400, ['ok' => false, 'message' => 'A valid image id is required.']);
        }
        $pdo->prepare('UPDATE gallery_images SET is_published = 0 WHERE id = ?')
            ->execute([$id]);
        galleryResponse(200, ['ok' => true, 'message' => 'Image removed from public gallery.']);
    }

galleryResponse(400, ['ok' => false, 'message' => 'Unknown action.']);
} catch (Throwable $error) {
    error_log('Isla De Amor gallery error: ' . $error->getMessage());
    galleryResponse(500, ['ok' => false, 'message' => 'Server error.']);
}
