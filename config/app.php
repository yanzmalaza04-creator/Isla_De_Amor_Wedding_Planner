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
        || (in_array($_SERVER['REMOTE_ADDR'] ?? '-', array_filter(array_map('trim', explode(',', getenv('APP_TRUSTED_PROXIES') ?: ''))), true)
            && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

/** Canonical installation URL supplied by the operator, never by a request header. */
function app_public_url(): string
{
    $url = rtrim((string)getenv('APP_PUBLIC_URL'), '/');
    $parts = parse_url($url);
    if (!$parts || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
        || isset($parts['query']) || isset($parts['fragment']) || !filter_var($url, FILTER_VALIDATE_URL)) return '';
    if (($parts['scheme'] ?? '') === 'https') return $url;
    return APP_ENV === 'development' && ($parts['scheme'] ?? '') === 'http'
        && in_array($parts['host'], ['localhost','127.0.0.1'], true) ? $url : '';
}

if (PHP_SAPI !== 'cli' && APP_ENV === 'production' && getenv('APP_FORCE_HTTPS') === '1' && !app_is_https()) {
    $base = app_public_url();
    if ($base === '') { http_response_code(503); exit('Secure site configuration required.'); }
    $parts = parse_url($base);
    $origin = 'https://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    header('Location: ' . $origin . '/' . ltrim($_SERVER['REQUEST_URI'] ?? '/', '/'), true, 307);
    exit;
}

function app_public_meta(string $title, string $description, string $path): void
{
    $escape = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $title = $escape($title . ' | ' . app_site_name());
    $desc = $escape($description);
    echo "<title>{$title}</title>", '<meta name="description" content="', $desc, '">',
         '<meta property="og:type" content="website"><meta property="og:title" content="', $title, '">',
         '<meta property="og:description" content="', $desc, '">';
    if ($base = app_public_url()) {
        $url = $escape($base . '/' . ltrim($path, '/'));
        echo '<link rel="canonical" href="', $url, '"><meta property="og:url" content="', $url, '">',
             '<meta property="og:image" content="', $escape($base . '/' . app_site_logo_path()), '">';
    }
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

/** Load the admin-managed loader text, visibility, and per-screen designs. */
function app_loader_settings(): array
{
    $settings = [
        'home_loader_enabled' => '1',
        'home_loader_text' => 'Welcome to {site_name}',
        'home_loader_style' => 'heart',
        'index_loader_enabled' => '1',
        'index_loader_text' => 'Creating moments that last forever',
        'index_loader_style' => 'heart',
    ];

    try {
        require_once __DIR__ . '/database.php';
        $keys = array_merge(array_keys($settings), ['loader_style', 'loader_second_enabled', 'loader_second_text', 'loader_second_style', 'loader_third_enabled', 'loader_third_text', 'loader_third_style']);
        $placeholders = implode(',', array_fill(0, count($keys), '?'));
        $query = app_db()->prepare(
            'SELECT content_key, content_value FROM homepage_content WHERE content_key IN (' . $placeholders . ')'
        );
        $query->execute($keys);
        $stored = $query->fetchAll(PDO::FETCH_KEY_PAIR);
        $validStyles = [
            'heart', 'rings', 'petals', 'bouquet', 'diamond',
            'champagne', 'bells', 'dove', 'cake', 'confetti',
        ];
        $legacyStyle = in_array($stored['loader_style'] ?? '', $validStyles, true)
            ? $stored['loader_style']
            : 'heart';
        foreach (['home_loader_style', 'index_loader_style'] as $styleKey) {
            $legacyKey = $styleKey === 'home_loader_style' ? 'loader_second_style' : 'loader_third_style';
            $value = $stored[$styleKey] ?? ($stored[$legacyKey] ?? $legacyStyle);
            $settings[$styleKey] = in_array($value, $validStyles, true) ? $value : 'heart';
        }
        $homeText = $stored['home_loader_text'] ?? ($stored['loader_second_text'] ?? 'Welcome to {site_name}');
        $indexText = $stored['index_loader_text'] ?? ($stored['loader_third_text'] ?? 'Creating moments that last forever');
        $settings['home_loader_text'] = is_string($homeText) && trim($homeText) !== '' ? trim($homeText) : 'Welcome to {site_name}';
        $settings['index_loader_text'] = is_string($indexText) && trim($indexText) !== '' ? trim($indexText) : 'Creating moments that last forever';
        $settings['home_loader_enabled'] = (($stored['home_loader_enabled'] ?? $stored['loader_second_enabled'] ?? '1') === '0') ? '0' : '1';
        $settings['index_loader_enabled'] = (($stored['index_loader_enabled'] ?? $stored['loader_third_enabled'] ?? '1') === '0') ? '0' : '1';
        foreach ($settings as $key => $default) {
            if (str_ends_with($key, '_style')) {
                continue;
            }
            $value = $stored[$key] ?? null;
            if (!is_string($value)) {
                continue;
            }
            $value = trim($value);
            if (str_ends_with($key, '_enabled')) {
                $settings[$key] = $value === '0' ? '0' : '1';
            } elseif ($value !== '' && mb_strlen($value) <= 180
                && preg_match('/[\x00-\x1F\x7F]/u', $value) === 0) {
                $settings[$key] = $value;
            }
        }
    } catch (Throwable $error) {
        error_log('Unable to load wedding loader settings: ' . $error->getMessage());
    }

    return $settings;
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

/** Render the optional counter controls only on the pages that measure events. */
function app_analytics_controls(string $event = ''): void
{
    if (getenv('APP_ANALYTICS') !== '1') return;
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    $choice = !isset($_SESSION['analytics_allowed']) ? '' : ($_SESSION['analytics_allowed'] ? 'accept' : 'reject');
    ?><aside data-analytics-choice><button type="button" data-settings>Privacy settings</button>
    <dialog aria-label="Optional website statistics" style="max-width:min(90vw,28rem);position:fixed;bottom:1rem;top:auto;z-index:9999;background:#fffaf7;color:#34272d;border:1px solid #713d53;border-radius:.7rem;padding:1rem">
    <strong>Optional website statistics</strong><p>May we count visits and booking actions? We store daily totals without names or contact details. Your choice lasts for this session.</p>
    <button type="button" data-value="accept">Accept</button> <button type="button" data-value="reject">Reject</button><span role="status"></span></dialog></aside>
    <script src="<?= htmlspecialchars(url('frontend/js/analytics.js'), ENT_QUOTES) ?>" data-token="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES) ?>" data-choice="<?= $choice ?>" data-event="<?= htmlspecialchars($event, ENT_QUOTES) ?>" data-endpoint="<?= htmlspecialchars(url('api/analytics.php'), ENT_QUOTES) ?>"></script><?php
}

function app_not_found(): never
{
    http_response_code(404);
    header('X-Robots-Tag: noindex');
    ?><!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Page not found | Isla De Amor</title>
    <main style="max-width:38rem;margin:12vh auto;padding:2rem;font:1.1rem/1.6 system-ui;color:#4d2838;background:#fffaf7"><p>Isla De Amor · 404</p><h1>Page not found</h1><p>This wedding page may have moved.</p>
    <a style="background:#643248;color:white;padding:.6em 1em" href="<?= htmlspecialchars(BASE_PATH, ENT_QUOTES) ?>">Return to homepage</a></main></html><?php exit;
}
