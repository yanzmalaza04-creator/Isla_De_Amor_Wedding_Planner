<?php

/**
 * ============================================================
 * ISLA DE AMOR — PREMIUM ADMIN LOGIN
 * File: ADMIN/pages/Admin_Login.php
 * Database: isla_de_amor
 * Table: admin_users
 * ============================================================
 */

// ------------------------------------------------------------
// SHARED APPLICATION + SESSION CONFIGURATION
// ------------------------------------------------------------
require_once dirname(__DIR__, 2) . '/config/admin.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/api/login_limits.php';

// ------------------------------------------------------------
// REDIRECT IF ALREADY LOGGED IN
// ------------------------------------------------------------

if (!empty($_SESSION['admin']['id'])) {
    header('Location: ' . (($_SESSION['admin']['role'] ?? '') === 'staff' ? 'Bookings_admin.php' : 'Home_admin.php'));
    exit;
}

// ------------------------------------------------------------
// INITIAL VARIABLES
// ------------------------------------------------------------

$error = '';
$success = '';

$emailValue = '';

$pdo = null;

// ------------------------------------------------------------
// CSRF TOKEN
// ------------------------------------------------------------

if (empty($_SESSION['admin_login_csrf'])) {
    $_SESSION['admin_login_csrf'] = bin2hex(random_bytes(32));
}

// ------------------------------------------------------------
// SUCCESS MESSAGE
// ------------------------------------------------------------

if (isset($_GET['created']) && $_GET['created'] === '1') {
    $success = 'Your administrator account has been created. You can now sign in.';
}

// ------------------------------------------------------------
// LOGIN PROCESS
// ------------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $emailValue = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    // --------------------------------------------------------
    // VERIFY CSRF
    // --------------------------------------------------------

    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['admin_login_csrf'], $csrfToken)
    ) {

        $error = 'Your session has expired. Please refresh the page and try again.';
    } elseif (!filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {

        $error = 'Please enter a valid email address.';
    } elseif ($password === '') {

        $error = 'Please enter your password.';
    } else {

        try {

            // ------------------------------------------------
            // DATABASE CONNECTION
            // ------------------------------------------------

            $pdo = app_db();

            $loginEmail = strtolower($emailValue);
            $loginIp = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
            if (!loginAttemptAllowed($pdo, 'admin', $loginEmail, $loginIp)) {
                http_response_code(429);
                $error = 'Too many login attempts. Please wait up to 15 minutes and try again.';
            } else {

                // ------------------------------------------------
                // FIND ADMIN ACCOUNT
                // ------------------------------------------------

                $stmt = $pdo->prepare("
                    SELECT
                        id,
                        full_name,
                        email,
                        password_hash,
                        role,
                        status
                    FROM admin_users
                    WHERE email = :email
                    LIMIT 1
                ");

                $stmt->execute([
                    ':email' => strtolower($emailValue)
                ]);

                $admin = $stmt->fetch(PDO::FETCH_ASSOC);

                // ------------------------------------------------
                // VERIFY ACCOUNT AND PASSWORD
                // ------------------------------------------------

                if (
                    !$admin ||
                    $admin['status'] !== 'active' ||
                    !password_verify($password, $admin['password_hash'])
                ) {

                    $error = 'Invalid email address or password. Please try again.';
                } elseif (!in_array(
                    $admin['role'],
                    ['owner', 'admin', 'staff'],
                    true
                )) {

                    $error = 'Your account does not have administrator access.';
                } else {

                    loginAttemptSucceeded($pdo, 'admin', $loginEmail, $loginIp);
                    // ------------------------------------------------
                    // REGENERATE SESSION ID
                    // ------------------------------------------------

                    session_regenerate_id(true);

                    // ------------------------------------------------
                    // STORE ADMIN SESSION
                    // ------------------------------------------------

                    unset($_SESSION['user'], $_SESSION['user_id'], $_SESSION['id'], $_SESSION['contact_guest_key'], $_SESSION['contact_thread_id']);
                    $_SESSION['admin'] = [
                        'id' => (int) $admin['id'],
                        'full_name' => $admin['full_name'],
                        'email' => $admin['email'],
                        'role' => $admin['role']
                    ];

                    $_SESSION['admin_logged_in'] = true;

                    // ------------------------------------------------
                    // UPDATE LAST LOGIN
                    // ------------------------------------------------

                    $update = $pdo->prepare("
                        UPDATE admin_users
                        SET last_login_at = NOW()
                        WHERE id = :id
                    ");

                    $update->execute([
                        ':id' => $admin['id']
                    ]);

                    // ------------------------------------------------
                    // CLEAR CSRF TOKEN
                    // ------------------------------------------------

                    unset($_SESSION['admin_login_csrf']);

                    // ------------------------------------------------
                    // REDIRECT TO ADMIN DASHBOARD
                    // ------------------------------------------------

                    header('Location: ' . (($_SESSION['admin']['role'] ?? '') === 'staff' ? 'Bookings_admin.php' : 'Home_admin.php'));
                    exit;
                }
            }
        } catch (LoginLimitSetupException $e) {
            http_response_code(503);
            error_log('[ISLA ADMIN LOGIN] Login security setup is incomplete.');
            $error = 'Login is temporarily unavailable. Please contact the administrator.';
        } catch (PDOException $e) {

            error_log('[ISLA ADMIN LOGIN] ' . $e->getMessage());

            $error = 'Unable to process your login right now. Please try again later.';
        }
    }
}

// ------------------------------------------------------------
// GENERATE NEW TOKEN IF NEEDED
// ------------------------------------------------------------

if (empty($_SESSION['admin_login_csrf'])) {
    $_SESSION['admin_login_csrf'] = bin2hex(random_bytes(32));
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <meta
        name="theme-color"
        content="#fff8f5">

    <meta
        name="description"
        content="Secure administrator access for <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Luxury Wedding Planner.">

    <title>Administrator Access | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">

    <!-- GOOGLE FONTS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">

    <!-- ICONS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- ADMIN LOGIN CSS -->
    <link rel="stylesheet" href="../css/admin-login.css?v=20261215-login-content-settings">
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261210-unified-delete-confirm">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
    <script src="../js/delete-confirm.js?v=20261210-shared-confirm-focus-fallback"></script>
</head>

<body class="admin-page admin-login-page">

    <!-- BACKGROUND EFFECTS -->

    <div class="ambient-background" aria-hidden="true">

        <div class="ambient-orb orb-one"></div>
        <div class="ambient-orb orb-two"></div>
        <div class="ambient-orb orb-three"></div>

        <div class="ambient-grid"></div>

    </div>

    <!-- MAIN LOGIN WRAPPER -->

    <main class="login-wrapper">

        <section class="login-container">

            <!-- LEFT BRAND PANEL -->

            <aside class="brand-panel">

                <div class="brand-panel-overlay"></div>

                <div class="brand-content">

                    <a href="../../index.php" class="brand-logo" data-electric-logo-lockup="true">

                        <span class="brand-logo-icon">
                            <img src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>" alt="" data-electric-logo="true">
                        </span>

                        <span>
                            ISLA <span class="brand-light">DE AMOR</span>
                        </span>

                    </a>

                    <div class="brand-main">

                        <span class="eyebrow">
                            <span class="eyebrow-line"></span>
                            <span data-login-content="login_admin_eyebrow">THE ART OF CELEBRATION</span>
                        </span>

                        <h1>
                            <span class="login-title-primary" data-login-content="login_admin_title">Every Love Story</span>
                            <span data-login-content="login_admin_title_accent">Deserves a Beautiful Beginning.</span>
                        </h1>

                        <p data-login-content="login_admin_description">
                            Manage meaningful moments, create unforgettable
                            celebrations, and bring every dream wedding to life.
                        </p>

                        <div class="brand-divider"></div>

                        <div class="brand-quote">

                            <i class="fa-solid fa-quote-left"></i>

                            <p data-login-content="login_admin_quote">
                                Where timeless elegance meets island romance.
                            </p>

                        </div>

                    </div>

                    <div class="brand-footer">

                        <span>
                            <i class="fa-solid fa-location-dot"></i>
                            <span data-login-content="login_admin_location">SIARGAO ISLAND, PHILIPPINES</span>
                        </span>

                        <span>
                            © <?= date('Y') ?> <?= htmlspecialchars(mb_strtoupper(app_site_name(), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>
                        </span>

                    </div>

                </div>

            </aside>

            <!-- RIGHT LOGIN PANEL -->

            <section class="form-panel<?= $error !== '' ? ' has-login-error' : '' ?>">

                <div class="form-panel-top">

                    <span class="mobile-brand">
                        <img src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>" alt="" data-electric-logo="true">
                        <?= htmlspecialchars(mb_strtoupper(app_site_name(), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>
                    </span>

                    <div class="secure-indicator">

                        <span class="secure-dot"></span>

                        SECURE ADMIN PORTAL

                    </div>

                </div>

                <div class="form-content">

                    <div class="welcome-icon">

                        <i class="fa-solid fa-user-shield"></i>

                    </div>

                    <span class="form-eyebrow">
                        WELCOME BACK
                    </span>

                    <h2>
                        Administrator
                        <span>Sign In</span>
                    </h2>

                    <p class="form-description">
                        Access your workspace and continue managing
                        the <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> experience.
                    </p>

                    <!-- SUCCESS MESSAGE -->

                    <?php if ($success !== ''): ?>

                        <div class="alert-message alert-success" role="status">

                            <i class="fa-solid fa-circle-check"></i>

                            <span>
                                <?= htmlspecialchars(
                                    $success,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </span>

                        </div>

                    <?php endif; ?>

                    <!-- ERROR MESSAGE -->

                    <?php if ($error !== ''): ?>

                        <div class="alert-message alert-error" role="alert">

                            <i class="fa-solid fa-circle-exclamation"></i>

                            <span>
                                <?= htmlspecialchars(
                                    $error,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </span>

                        </div>

                    <?php endif; ?>

                    <!-- LOGIN FORM -->

                    <form
                        id="adminLoginForm"
                        method="POST"
                        action=""
                        autocomplete="on">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(
                                        $_SESSION['admin_login_csrf'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>">

                        <!-- EMAIL -->

                        <div class="form-group">

                            <label for="email">
                                Email Address
                            </label>

                            <div class="input-wrapper">

                                <span class="input-icon">
                                    <i class="fa-regular fa-envelope"></i>
                                </span>

                                <input
                                    type="email"
                                    name="email"
                                    id="email"
                                    placeholder="Enter your admin email"
                                    value="<?= htmlspecialchars(
                                                $emailValue,
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>"
                                    maxlength="190"
                                    autocomplete="username"
                                    required>

                                <span class="input-focus-line"></span>

                            </div>

                        </div>

                        <!-- PASSWORD -->

                        <div class="form-group">

                            <div class="password-label-row">

                                <label for="password">
                                    Password
                                </label>

                            </div>

                            <div class="input-wrapper">

                                <span class="input-icon">
                                    <i class="fa-solid fa-lock"></i>
                                </span>

                                <input
                                    type="password"
                                    name="password"
                                    id="password"
                                    placeholder="Enter your password"
                                    autocomplete="current-password"
                                    required>

                                <button
                                    type="button"
                                    class="password-toggle"
                                    id="togglePassword"
                                    aria-label="Show password"
                                    aria-pressed="false">
                                    <i class="fa-regular fa-eye"></i>
                                </button>

                                <span class="input-focus-line"></span>

                            </div>

                        </div>

                        <!-- REMEMBER ME -->

                        <div class="form-options">

                            <span class="security-note">
                                <i class="fa-solid fa-shield-halved"></i>
                                Protected administrator access
                            </span>

                        </div>

                        <!-- SUBMIT BUTTON -->

                        <button
                            type="submit"
                            class="login-button"
                            id="loginButton">

                            <span class="button-text">
                                Sign In to Dashboard
                            </span>

                            <span class="button-icon">
                                <i class="fa-solid fa-arrow-right"></i>
                            </span>

                            <span class="button-loader"></span>

                        </button>

                    </form>

                    <div class="form-bottom">

                        <span class="bottom-line"></span>

                        <span>
                            AUTHORIZED PERSONNEL ONLY
                        </span>

                        <span class="bottom-line"></span>

                    </div>

                </div>

                <div class="form-panel-footer">

                    <a href="../../index.php">
                        <i class="fa-solid fa-arrow-left"></i>
                        Back to Website
                    </a>

                    <span>
                        Made with <i class="fa-solid fa-heart"></i> in Siargao
                    </span>

                </div>

            </section>

        </section>

    </main>

    <!-- ADMIN LOGIN JAVASCRIPT -->
    <script src="../js/admin-login.js?v=20261215-login-content-settings"></script>
</body>

</html>
