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

    session_name(SESSION_NAME);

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

// Reset versions revoke existing customer sessions after a successful reset.
// Pre-existing sessions have implicit version zero, preserving them until a reset.
$sessionUser = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? null;
if (empty($_SESSION['user']['is_admin']) && $sessionUser !== null && filter_var($sessionUser, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false) {
    try {
        require_once __DIR__ . '/database.php';
        $versionQuery = app_db()->prepare('SELECT version FROM password_reset_versions WHERE user_id=?');
        $versionQuery->execute([(int)$sessionUser]);
        $currentVersion = (int)($versionQuery->fetchColumn() ?: 0);
        if ($currentVersion !== (int)($_SESSION['password_reset_version'] ?? 0)) {
            unset($_SESSION['user'], $_SESSION['user_id'], $_SESSION['id'], $_SESSION['password_reset_version']);
        }
    } catch (Throwable $error) {
        error_log('Customer session verification unavailable: ' . $error->getMessage());
        http_response_code(503);
        header('Cache-Control: no-store');
        exit('Session verification is temporarily unavailable. Please try again later.');
    }
}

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
