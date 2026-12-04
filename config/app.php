<?php
/**
 * config/app.php
 * ---------------------------------------------------------------------------
 * Application-wide constants and path helpers.
 *
 * Every entry point (frontend page, API endpoint, admin page) includes this
 * file first. It defines the physical paths and computes the public base URL
 * dynamically so the project runs correctly whether it is placed at the
 * document root (http://localhost/) or in a sub-folder
 * (http://localhost/Isla_De_Amor_Wedding_Planner/).
 * ---------------------------------------------------------------------------
 */

declare(strict_types=1);

// ---------------------------------------------------------------- environment
$configuredEnvironment = getenv('APP_ENV');
$configuredEnvironment = strtolower(trim($configuredEnvironment === false || $configuredEnvironment === ''
    ? (is_file(__DIR__ . '/production.php') ? 'production' : 'development')
    : $configuredEnvironment));
if (!in_array($configuredEnvironment, ['development', 'production'], true)) {
    throw new RuntimeException('APP_ENV must be set to development or production.');
}
define('APP_ENV', $configuredEnvironment);
define('APP_DEBUG', APP_ENV === 'development');
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');

// ------------------------------------------------------------------- identity
define('APP_NAME', 'Isla De Amor');
define('APP_TAGLINE', 'Luxury Island Wedding Planner');
define('APP_CURRENCY', 'PHP');
define('APP_CURRENCY_SYMBOL', '₱');
define('APP_TIMEZONE', 'Asia/Manila');

date_default_timezone_set(APP_TIMEZONE);

// ------------------------------------------------------------------ filesystem
define('APP_ROOT', dirname(__DIR__));                       // .../Isla_De_Amor_Wedding_Planner
define('CONFIG_PATH', APP_ROOT . '/config');
define('INCLUDES_PATH', APP_ROOT . '/includes');
define('UPLOADS_PATH', APP_ROOT . '/uploads');
define('IMAGES_PATH', APP_ROOT . '/images');
define('UPLOAD_MAX_BYTES', 4 * 1024 * 1024);                // 4 MB per image

// --------------------------------------------------------------- public URLs
/**
 * Work out the URL path the project is served from, e.g. "/" or
 * "/Isla_De_Amor_Wedding_Planner/". SCRIPT_NAME always starts with that prefix.
 */
if (!defined('BASE_PATH')) {
    $scriptFile = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/'));
    $root       = str_replace('\\', '/', APP_ROOT);

    // Preferred: derive the URL prefix from where this script sits on disk
    // relative to the project root. This is exact regardless of nesting depth.
    if ($scriptFile !== '' && str_starts_with($scriptFile, $root)) {
        $relative = substr($scriptFile, strlen($root));          // e.g. /ADMIN/login.php
        $prefix   = substr($scriptName, 0, strlen($scriptName) - strlen($relative));
        define('BASE_PATH', rtrim($prefix, '/') . '/');
    } else {
        // Fallback: walk up SCRIPT_NAME until the folder matches the project.
        $scriptDir  = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        $projectDir = basename($root);
        $candidate  = $scriptDir;
        $depth      = 0;
        while ($depth < 8 && $candidate !== '' && $candidate !== '/' && basename($candidate) !== $projectDir) {
            $candidate = rtrim(dirname($candidate), '/');
            $depth++;
        }
        define('BASE_PATH', basename($candidate) === $projectDir
            ? $candidate . '/'
            : '/');
    }
}

define('BASE_URL', BASE_PATH);

/** Absolute URL for a project-relative path, e.g. url('pages/Services.php'). */
function url(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}

/** Resolve a project-relative filesystem path safely. */
function app_path(string $path = ''): string
{
    return APP_ROOT . ($path !== '' ? DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR) : '');
}

/** Detect HTTPS, including trusted reverse-proxy headers. */
function app_is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

/** Public URL for an uploaded file stored under /uploads. */
function upload_url(?string $file, string $fallback = 'images/hero/placeholder.svg'): string
{
    if ($file === null || trim($file) === '') {
        return url($fallback);
    }
    if (preg_match('#^https?://#i', $file)) {
        return $file;
    }
    // Stored paths are relative to the project root (e.g. "uploads/services/x.jpg")
    return url(ltrim($file, '/'));
}

/** Resolve the administrator-managed site name stored in homepage content. */
function app_site_name(): string
{
    static $siteName = null;
    if ($siteName !== null) {
        return $siteName;
    }

    $siteName = APP_NAME;
    try {
        require_once __DIR__ . '/database.php';
        $stmt = app_db()->prepare(
            'SELECT content_value FROM homepage_content WHERE content_key = ? LIMIT 1'
        );
        $stmt->execute(['site_name']);
        $storedName = $stmt->fetchColumn();

        if (is_string($storedName)) {
            $storedName = trim($storedName);
            if (
                $storedName !== ''
                && mb_strlen($storedName) <= 80
                && preg_match('/[\x00-\x1F\x7F]/u', $storedName) === 0
            ) {
                $siteName = $storedName;
            }
        }
    } catch (Throwable $error) {
        error_log('Unable to load the site name setting: ' . $error->getMessage());
    }

    return $siteName;
}

/** Resolve the administrator-managed logo path stored in homepage content. */
function app_site_logo_path(): string
{
    static $logoPath = null;
    if ($logoPath !== null) {
        return $logoPath;
    }

    $logoPath = 'images/logo/logo.png';
    try {
        require_once __DIR__ . '/database.php';
        $stmt = app_db()->prepare(
            'SELECT content_value FROM homepage_content WHERE content_key = ? LIMIT 1'
        );
        $stmt->execute(['site_logo_path']);
        $storedPath = $stmt->fetchColumn();

        if (
            is_string($storedPath)
            && preg_match('#\Aimages/logo/[A-Za-z0-9._-]+\.(?:png|jpe?g|webp)\z#i', $storedPath)
            && is_file(app_path($storedPath))
        ) {
            $logoPath = $storedPath;
        }
    } catch (Throwable $error) {
        error_log('Unable to load the site logo setting: ' . $error->getMessage());
    }

    return $logoPath;
}

function app_site_logo_url(): string
{
    return url(app_site_logo_path());
}

function app_site_logo_mime_type(): string
{
    $extension = strtolower(pathinfo(app_site_logo_path(), PATHINFO_EXTENSION));
    return [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
    ][$extension] ?? 'image/png';
}

function app_theme_defaults(): array
{
    return [
        'theme_frontend_light_bg' => '#fffaf7',
        'theme_frontend_light_surface' => '#ffffff',
        'theme_frontend_light_text' => '#624c5c',
        'theme_frontend_light_heading' => '#4c3446',
        'theme_frontend_light_primary' => '#b85c78',
        'theme_frontend_light_accent' => '#c7a66a',
        'theme_frontend_light_border' => '#e8dbe0',
        'theme_frontend_dark_bg' => '#071c2b',
        'theme_frontend_dark_surface' => '#102d40',
        'theme_frontend_dark_text' => '#d0e0e8',
        'theme_frontend_dark_heading' => '#f2e9d8',
        'theme_frontend_dark_primary' => '#65b8cb',
        'theme_frontend_dark_accent' => '#e1bd79',
        'theme_frontend_dark_border' => '#29495b',
        'theme_admin_light_bg' => '#fbf6f3',
        'theme_admin_light_surface' => '#ffffff',
        'theme_admin_light_text' => '#625454',
        'theme_admin_light_heading' => '#493737',
        'theme_admin_light_primary' => '#ad7374',
        'theme_admin_light_accent' => '#c6a477',
        'theme_admin_light_border' => '#eee4e0',
        'theme_admin_dark_bg' => '#071c2b',
        'theme_admin_dark_surface' => '#102d40',
        'theme_admin_dark_text' => '#d0e0e8',
        'theme_admin_dark_heading' => '#f2e9d8',
        'theme_admin_dark_primary' => '#65b8cb',
        'theme_admin_dark_accent' => '#e1bd79',
        'theme_admin_dark_border' => '#29495b',
        'theme_frontend_font_body' => 'DM Sans',
        'theme_frontend_font_heading' => 'Playfair Display',
        'theme_admin_font_body' => 'DM Sans',
        'theme_admin_font_heading' => 'Playfair Display',
    ];
}

// ------------------------------------------------------------------- security
define('SESSION_NAME', 'ISLADEAMOR_SESSID');
define('SESSION_LIFETIME', 60 * 60 * 4);      // 4 hours idle timeout
define('REMEMBER_LIFETIME', 60 * 60 * 24 * 30); // 30 days
define('LOGIN_MAX_ATTEMPTS', 5);              // per window below
define('LOGIN_WINDOW_SECONDS', 900);          // 15 minutes

// ---------------------------------------------------------------------- flags
define('DEFAULT_THEME', 'light');
