<?php
declare(strict_types=1);

/** Shared bootstrap for every protected admin page and admin API. */
const ISLA_ADMIN_SESSION = true;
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

function admin_require_login(bool $allowStaff = false): array
{
    $admin = admin_current_user();
    if ($admin !== null && ($admin['role'] ?? '') === 'staff' && !$allowStaff) {
        http_response_code(403);
        exit('This page requires an administrator.');
    }
    if ($admin === null || !(admin_is_authorized() || ($allowStaff && ($admin['role'] ?? '') === 'staff'))) {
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

/** A staff booking summary deliberately excludes payment references and private notes. */
function admin_staff_bookings(PDO $pdo, int $page): array
{
    $offset = (max(1, min(1000000, $page)) - 1) * 25;
    return $pdo->query("SELECT booking_code AS code, client_name AS name, wedding_date AS date, status
        FROM bookings ORDER BY wedding_date DESC, id DESC LIMIT 26 OFFSET $offset")->fetchAll();
}
