<?php
/**
 * config/session.php
 * ---------------------------------------------------------------------------
 * Centralized session bootstrapping. Every entry point requires this file
 * before any output so the session cookie is configured consistently.
 * ---------------------------------------------------------------------------
 */

declare(strict_types=1);

require_once __DIR__ . '/app.php';

if (session_status() === PHP_SESSION_NONE) {
    $https = app_is_https();

    // Independent IDs also keep CSRF tokens, session rotation and logout local to each area.
    session_name(SESSION_NAME . (defined('ISLA_ADMIN_SESSION') && ISLA_ADMIN_SESSION ? '_ADMIN' : '_CUSTOMER'));

    session_set_cookie_params([
        'lifetime' => 0,          // browser session cookie; "remember me" is token-based
        'path'     => BASE_PATH,  // keeps the cookie scoped to the project folder
        'domain'   => '',
        'secure'   => $https,
        'httponly' => true,       // not readable from JavaScript
        'samesite' => 'Lax',
    ]);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string) SESSION_LIFETIME);

    session_start();
}

/** VIP is a customer classification with the same access as an active account. */
function customer_can_access(mixed $status): bool
{
    return in_array($status, ['active', 'vip'], true);
}

// Recheck signed-in accounts on every request. A blocked, deleted or demoted
// account must not retain access through an already-issued session.
function session_validate_current_accounts(): void
{
    $sessionAdmin = $_SESSION['admin'] ?? null;
    $sessionUser = $_SESSION['user'] ?? null;
    $legacyRole = is_array($sessionUser) ? strtolower((string)($sessionUser['role'] ?? '')) : '';
    $legacyAdmin = is_array($sessionUser) && (!empty($sessionUser['is_admin']) || in_array($legacyRole, ['owner', 'admin', 'staff'], true));
    $customerId = !$legacyAdmin ? ($_SESSION['user_id'] ?? (is_array($sessionUser) ? ($sessionUser['id'] ?? null) : null) ?? $_SESSION['id'] ?? null) : null;

    try {
        if ($sessionAdmin !== null || $legacyAdmin || $customerId !== null) {
            require_once __DIR__ . '/database.php';
            $pdo = app_db();
        }
        if ($customerId !== null) {
            $id = filter_var($customerId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $row = false;
            if ($id !== false && $id !== null) {
                $query = $pdo->prepare('SELECT u.status, COALESCE(v.version, 0) AS reset_version FROM users u LEFT JOIN password_reset_versions v ON v.user_id=u.id WHERE u.id=?');
                $query->execute([(int)$id]);
                $row = $query->fetch(PDO::FETCH_ASSOC);
            }
            if (!$row || !customer_can_access($row['status']) || (int)$row['reset_version'] !== (int)($_SESSION['password_reset_version'] ?? 0)) {
                unset($_SESSION['user'], $_SESSION['user_id'], $_SESSION['id'], $_SESSION['password_reset_version']);
            }
        }
        if ($sessionAdmin !== null || $legacyAdmin) {
            $query = $pdo->prepare('SELECT role, status FROM admin_users WHERE id=?');
            foreach (['admin' => $sessionAdmin, 'legacy' => $legacyAdmin ? $sessionUser : null] as $kind => $principal) {
                if ($principal === null) continue;
                $id = is_array($principal) ? filter_var($principal['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
                $row = false;
                if ($id !== false && $id !== null) {
                    $query->execute([(int)$id]);
                    $row = $query->fetch(PDO::FETCH_ASSOC);
                }
                $sessionRole = is_array($principal) ? strtolower((string)($principal['role'] ?? '')) : '';
                $valid = $row && $row['status'] === 'active' && in_array($row['role'], ['owner', 'admin', 'staff'], true)
                    && ($sessionRole === '' ? $kind === 'legacy' : $sessionRole === $row['role']);
                if (!$valid) {
                    if ($kind === 'admin') {
                        unset($_SESSION['admin'], $_SESSION['admin_logged_in']);
                    } else {
                        unset($_SESSION['user'], $_SESSION['user_id'], $_SESSION['id'], $_SESSION['password_reset_version']);
                    }
                } elseif ($kind === 'legacy') {
                    $_SESSION['user']['role'] = $row['role'];
                }
            }
        }
    } catch (Throwable $error) {
        error_log('Account session verification unavailable: ' . $error->getMessage());
        http_response_code(503);
        header('Cache-Control: no-store');
        exit('Session verification is temporarily unavailable. Please try again later.');
    }
}

session_validate_current_accounts();

/**
 * Destroy the current session completely (logout).
 */
function session_destroy_all(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

/** Check whether the shared PHP session has been started. */
function session_is_active(): bool
{
    return session_status() === PHP_SESSION_ACTIVE;
}

/** Rotate the session identifier after authentication state changes. */
function session_rotate_id(): void
{
    if (session_is_active()) {
        session_regenerate_id(true);
    }
}
