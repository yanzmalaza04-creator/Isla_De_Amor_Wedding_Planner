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
