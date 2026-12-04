<?php
declare(strict_types=1);

/* ============================================================
   ISLA DE AMOR — ADMIN SETTINGS API
   File: api/admin_settings.php

   GET  ?profile=1        -> admin profile from admin_users table
   POST action=update_profile -> update full_name and email
   POST action=change_password -> update password_hash
   GET  ?preferences=1    -> admin theme/notification preferences
   POST action=update_preferences -> save theme and notifications
 ============================================================ */

require_once dirname(__DIR__) . '/config/session.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/database.php';

function stJson(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function stAdmin(): ?array
{
    $admin = $_SESSION['admin'] ?? null;
    if (!is_array($admin) || empty($admin['id'])) {
        return null;
    }
    $role = strtolower((string)($admin['role'] ?? ''));
    if (!in_array($role, ['owner', 'admin', 'staff'], true)) {
        return null;
    }
    return $admin;
}

$admin = stAdmin();

if ($admin === null) {
    stJson(401, [
        'success' => false,
        'message' => 'Administrator authentication required.',
    ]);
}

try {
    $pdo = islaDatabase();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if ((string)($_GET['profile'] ?? '') === '1') {
            $stmt = $pdo->prepare(
                'SELECT id, full_name, email, role, status FROM admin_users WHERE id = :id LIMIT 1'
            );
            $stmt->execute(['id' => (int)$admin['id']]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                stJson(404, ['success' => false, 'message' => 'Admin account not found.']);
            }
            stJson(200, [
                'success' => true,
                'profile' => [
                    'id'    => (int)$row['id'],
                    'name'  => (string)$row['full_name'],
                    'email' => (string)$row['email'],
                    'role'  => (string)$row['role'],
                ],
                'preferences' => [
                    'theme'       => $_SESSION['admin_theme'] ?? 'light',
                    'notifications' => $_SESSION['admin_notifications'] ?? 'Enabled',
                ],
                'csrf_token' => $_SESSION['csrf_token'],
            ]);
        }

        stJson(400, ['success' => false, 'message' => 'Unknown query.']);
    }

    /* ---- POST ---- */
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $requestToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    if (!is_string($sessionToken) || $sessionToken === ''
        || !is_string($requestToken) || $requestToken === ''
        || !hash_equals($sessionToken, $requestToken)) {
        stJson(419, [
            'success' => false,
            'message' => 'Your session has expired. Please refresh the page and try again.',
        ]);
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));

        if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            stJson(422, ['success' => false, 'message' => 'Please enter a valid name and email.']);
        }

        $exists = $pdo->prepare('SELECT id FROM admin_users WHERE email = :email AND id <> :id LIMIT 1');
        $exists->execute(['email' => $email, 'id' => (int)$admin['id']]);
        if ($exists->fetchColumn()) {
            stJson(422, ['success' => false, 'message' => 'That email is already in use by another admin.']);
        }

        $update = $pdo->prepare(
            'UPDATE admin_users SET full_name = :name, email = :email, updated_at = NOW() WHERE id = :id'
        );
        $update->execute([
            'name' => $name,
            'email' => $email,
            'id' => (int)$admin['id'],
        ]);

        $_SESSION['admin']['full_name'] = $name;
        $_SESSION['admin']['email'] = $email;

        stJson(200, [
            'success' => true,
            'message' => 'Profile updated.',
            'profile' => ['name' => $name, 'email' => $email],
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    }

    if ($action === 'change_password') {
        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            stJson(422, ['success' => false, 'message' => 'Please fill in all password fields.']);
        }
        if ($newPassword !== $confirmPassword) {
            stJson(422, ['success' => false, 'message' => 'New password and confirmation do not match.']);
        }
        if (strlen($newPassword) < 8) {
            stJson(422, ['success' => false, 'message' => 'New password must be at least 8 characters.']);
        }

        $stmt = $pdo->prepare('SELECT password_hash FROM admin_users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => (int)$admin['id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || !password_verify($currentPassword, $row['password_hash'] ?? '')) {
            stJson(403, ['success' => false, 'message' => 'Current password is incorrect.']);
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $update = $pdo->prepare(
            'UPDATE admin_users SET password_hash = :hash, updated_at = NOW() WHERE id = :id'
        );
        $update->execute(['hash' => $hash, 'id' => (int)$admin['id']]);

        stJson(200, [
            'success' => true,
            'message' => 'Password changed successfully.',
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    }

    if ($action === 'update_preferences') {
        $theme = strtolower(trim((string)($_POST['theme'] ?? 'light')));
        $notifications = trim((string)($_POST['notifications'] ?? 'Enabled'));

        if (!in_array($theme, ['light', 'dark'], true)) {
            $theme = 'light';
        }
        if (!in_array($notifications, ['Enabled', 'Disabled'], true)) {
            $notifications = 'Enabled';
        }

        $_SESSION['admin_theme'] = $theme;
        $_SESSION['admin_notifications'] = $notifications;

        stJson(200, [
            'success' => true,
            'message' => 'Preferences saved.',
            'preferences' => ['theme' => $theme, 'notifications' => $notifications],
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    }

    stJson(400, ['success' => false, 'message' => 'Unknown action.']);
} catch (Throwable $error) {
    error_log('Isla De Amor admin settings error: ' . $error->getMessage());
    stJson(503, [
        'success' => false,
        'message' => 'The settings request could not be completed. Please try again.',
    ]);
}
