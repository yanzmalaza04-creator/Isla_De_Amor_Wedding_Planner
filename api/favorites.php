<?php
declare(strict_types=1);

/* ============================================================
   ISLA DE AMOR — FAVORITES API
   File: api/favorites.php

   New file, placed in the existing api/ folder next to the other
   endpoints. It exists because the Favorites page previously kept
   its list only in localStorage while the `favorites` table sat
   unused — there was no endpoint to talk to.

   GET  ?list=1        -> the signed-in customer's favorites
   POST action=toggle  -> add or remove one favorite (CSRF)
   POST action=clear   -> remove all favorites (CSRF)

   The `favorites` table keys on (user_id, service_key), so a
   duplicate favorite is impossible at the database level.
============================================================ */

require_once dirname(__DIR__) . '/config/session.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/database.php';

function favJson(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function favUser(): ?array
{
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user) || empty($user['id'])) {
        return null;
    }
    return $user;
}

function favValidateCsrf(): void
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $requestToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');

    if (!is_string($sessionToken) || $sessionToken === ''
        || !is_string($requestToken) || $requestToken === ''
        || !hash_equals($sessionToken, $requestToken)) {
        favJson(419, [
            'success' => false,
            'message' => 'Your session has expired. Please refresh the page and try again.',
        ]);
    }
}

$user = favUser();

/* ------------------------------------------------------------
   GET — list favorites, joined to the live service record so the
   page always shows current names, prices and images.
------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($user === null) {
        favJson(200, [
            'success'    => true,
            'message'    => 'Sign in to keep your favorites.',
            'favorites'  => [],
            'signed_in'  => false,
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    }

    try {
        $pdo = islaDatabase();
        $stmt = $pdo->prepare(
            "SELECT f.service_key, f.created_at,
                    COALESCE(s.id, p.id) AS id,
                    COALESCE(s.name, p.name) AS name,
                    CASE WHEN p.id IS NOT NULL THEN 'packages' ELSE COALESCE(s.category, 'services') END AS category,
                    COALESCE(s.description, p.description, '') AS description,
                    COALESCE(s.price, p.price) AS price,
                    COALESCE(s.image_path, p.image_path, '') AS image_path,
                    COALESCE(s.icon, '') AS icon
             FROM favorites f
             LEFT JOIN services s
                    ON s.service_key = f.service_key
             LEFT JOIN packages p
                    ON p.package_code = f.service_key AND p.is_active = 1
             WHERE f.user_id = :user_id
             ORDER BY f.created_at DESC"
        );
        $stmt->execute(['user_id' => (int)$user['id']]);

        $favorites = [];
        foreach ($stmt->fetchAll() as $row) {
            $favorites[] = [
                'service_key' => (string)$row['service_key'],
                'id'          => $row['id'] !== null ? (int)$row['id'] : null,
                'name'        => (string)($row['name'] ?? ''),
                'category'    => (string)($row['category'] ?? ''),
                'description' => (string)($row['description'] ?? ''),
                'price'       => $row['price'] !== null ? (float)$row['price'] : null,
                'image_path'  => (string)($row['image_path'] ?? ''),
                'icon'        => (string)($row['icon'] ?? ''),
                'available'   => $row['id'] !== null,
            ];
        }

        favJson(200, [
            'success'    => true,
            'message'    => 'Favorites loaded.',
            'favorites'  => $favorites,
            'signed_in'  => true,
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    } catch (Throwable $error) {
        error_log('Isla De Amor favorites read error: ' . $error->getMessage());
        favJson(503, [
            'success' => false,
            'message' => 'Your favorites could not be loaded. Please try again.',
        ]);
    }
}

/* ------------------------------------------------------------
   POST — writes
------------------------------------------------------------ */
if ($user === null) {
    favJson(401, [
        'success' => false,
        'message' => 'Please sign in to save favorites.',
    ]);
}

favValidateCsrf();

$action = (string)($_POST['action'] ?? '');

try {
    $pdo = islaDatabase();

    if ($action === 'toggle') {
        $key = trim((string)($_POST['service_key'] ?? ''));
        if ($key === '' || mb_strlen($key) > 100) {
            favJson(422, ['success' => false, 'message' => 'Invalid service.']);
        }

        $exists = $pdo->prepare(
            'SELECT id FROM favorites WHERE user_id = :user_id AND service_key = :key LIMIT 1'
        );
        $exists->execute(['user_id' => (int)$user['id'], 'key' => $key]);
        $row = $exists->fetch();

        if ($row) {
            $delete = $pdo->prepare('DELETE FROM favorites WHERE id = :id');
            $delete->execute(['id' => (int)$row['id']]);
            favJson(200, [
                'success'  => true,
                'message'  => 'Removed from favorites.',
                'favorite' => false,
            ]);
        }

        $insert = $pdo->prepare(
            'INSERT INTO favorites (user_id, service_key) VALUES (:user_id, :key)'
        );
        $insert->execute(['user_id' => (int)$user['id'], 'key' => $key]);

        favJson(200, [
            'success'  => true,
            'message'  => 'Added to favorites.',
            'favorite' => true,
        ]);
    }

    if ($action === 'clear') {
        if (trim((string)($_POST['confirm_word'] ?? '')) !== 'DELETE') favJson(422, ['success'=>false,'message'=>'Deletion confirmation is required.']);
        $delete = $pdo->prepare('DELETE FROM favorites WHERE user_id = :user_id');
        $delete->execute(['user_id' => (int)$user['id']]);
        favJson(200, ['success' => true, 'message' => 'Favorites cleared.']);
    }

    favJson(400, ['success' => false, 'message' => 'Unknown action.']);
} catch (Throwable $error) {
    error_log('Isla De Amor favorites write error: ' . $error->getMessage());
    favJson(503, [
        'success' => false,
        'message' => 'Your favorites could not be saved. Please try again.',
    ]);
}
