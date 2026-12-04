<?php
declare(strict_types=1);

/** Shared bootstrap for every protected admin page and admin API. */
require_once __DIR__ . '/session.php';

function admin_current_user(): ?array
{
    $admin = $_SESSION['admin'] ?? null;
    return (is_array($admin) && !empty($admin['id'])) ? $admin : null;
}

function admin_is_authorized(): bool
{
    $admin = admin_current_user();
    return $admin !== null && in_array($admin['role'] ?? '', ['owner', 'admin'], true);
}

function admin_require_login(): array
{
    $admin = admin_current_user();
    if ($admin === null || !admin_is_authorized()) {
        header('Location: ' . url('admin/pages/Admin_Login.php'));
        exit;
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $admin;
}

function admin_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}
