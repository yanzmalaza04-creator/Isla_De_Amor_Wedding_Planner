<?php

/*
|--------------------------------------------------------------------------
| ISLA DE AMOR â€” LOGOUT CONFIRMATION PAGE
|--------------------------------------------------------------------------
*/

require_once dirname(__DIR__, 2) . '/config/session.php';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Prevent caching
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta
        name="csrf-token"
        content="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

    <meta
        name="description"
        content="Logout confirmation page of <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Luxury Island Wedding Planner.">

    <title>Logout | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">

    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- Logout CSS -->
    <link rel="stylesheet" href="../css/Logout.css?v=20261211-wedding-chase">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">

    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <!-- Font Awesome -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Additional CSS -->
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <script src="../js/delete-confirm.js?v=20261205-site-dialogs"></script>
</head>

<body data-theme-user-id="<?= (int) ($_SESSION['user']['id'] ?? 0) ?>">

    <!-- Background -->
    <div class="grid-scan-background" aria-hidden="true">
        <div class="grid-layer"></div>
        <div class="horizontal-scan"></div>
        <div class="vertical-scan"></div>
        <div class="scan-beam scan-beam-one"></div>
        <div class="scan-beam scan-beam-two"></div>
        <div class="grid-glow grid-glow-one"></div>
        <div class="grid-glow grid-glow-two"></div>

        <div class="grid-particle particle-one"></div>
        <div class="grid-particle particle-two"></div>
        <div class="grid-particle particle-three"></div>
        <div class="grid-particle particle-four"></div>
        <div class="grid-particle particle-five"></div>
        <div class="grid-particle particle-six"></div>

        <div class="corner-frame corner-top-left"></div>
        <div class="corner-frame corner-top-right"></div>
        <div class="corner-frame corner-bottom-left"></div>
        <div class="corner-frame corner-bottom-right"></div>
    </div>

    <!-- Floating Decorations -->
    <div class="floating-decoration decoration-one" aria-hidden="true">
        <i class="fa-solid fa-heart"></i>
    </div>

    <div class="floating-decoration decoration-two" aria-hidden="true">
        <i class="fa-regular fa-star"></i>
    </div>

    <div class="floating-decoration decoration-three" aria-hidden="true">
        <i class="fa-solid fa-star"></i>
    </div>

    <div class="floating-decoration decoration-four" aria-hidden="true">
        <i class="fa-solid fa-heart"></i>
    </div>

    <!-- Main Container -->
    <main class="logout-container">

        <section class="logout-card">

            <div class="card-border-glow"></div>
            <div class="card-top-line"></div>

            <!-- Logo -->
            <div class="logout-brand">

                <div class="logo-wrapper">
                    <div class="logo-ring"></div>

                    <img
                        src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>"
                        class="logout-logo"
                        alt="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> logo"
                        data-electric-logo="true">
                </div>

                <span class="brand-name"><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span>

                <span class="brand-caption">
                    LUXURY ISLAND WEDDING PLANNER
                </span>

            </div>

            <!-- Divider -->
            <div class="gold-divider">
                <span></span>
                <i class="fa-solid fa-heart"></i>
                <span></span>
            </div>

            <!-- Logout Icon -->
            <div class="logout-icon-section">

                <div class="logout-icon-circle">
                    <div class="icon-inner-circle">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </div>
                </div>

                <div class="icon-orbit orbit-one"></div>
                <div class="icon-orbit orbit-two"></div>

                <span class="icon-particle icon-particle-one"></span>
                <span class="icon-particle icon-particle-two"></span>
                <span class="icon-particle icon-particle-three"></span>

            </div>

            <!-- Content -->
            <div class="logout-content">

                <p class="eyebrow">
                    <i class="fa-solid fa-shield-halved"></i>
                    ACCOUNT SESSION
                </p>

                <h1>Logout Confirmation</h1>

                <p class="logout-subtitle">
                    Every beautiful journey deserves a little pause.
                </p>

                <p class="logout-message">
                    Are you sure you want to logout from
                    <strong><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></strong>?
                </p>

            </div>

            <!-- Notice -->
            <div class="session-notice">

                <div class="notice-icon">
                    <i class="fa-solid fa-circle-info"></i>
                </div>

                <div class="notice-content">

                    <h3>Before You Leave</h3>

                    <p>
                        You will need to sign in again to access
                        your wedding bookings, profile, and account details.
                    </p>

                </div>

            </div>

            <!-- Buttons -->
            <div class="logout-buttons">

                <button
                    id="confirmLogout"
                    class="logout-btn"
                    type="button">
                    <span class="button-shine"></span>

                    <i class="fa-solid fa-right-from-bracket"></i>

                    <span>Yes, Logout</span>
                </button>

                <button
                    id="cancelLogout"
                    class="cancel-btn"
                    type="button">
                    <i class="fa-solid fa-arrow-left"></i>

                    <span>Stay Logged In</span>
                </button>

            </div>

            <!-- Footer -->
            <div class="logout-footer">

                <div class="footer-divider"></div>

                <p class="footer-message">
                    Made with
                    <i class="fa-solid fa-heart"></i>
                    for your forever memories.
                </p>

                <span class="copyright">
                    &copy; 2026 <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>. All Rights Reserved.
                </span>

            </div>

        </section>
        <div class="logout-celebration" aria-hidden="true">
            <div class="logout-chase-scene">
                <span class="logout-chase-runner logout-chase-groom">ðŸ¤µðŸ»</span>
                <span class="logout-chase-runner logout-chase-bride">ðŸ‘°ðŸ»</span>
                <i class="fa-solid fa-door-open logout-chase-door"></i>
            </div>
            <p>See you again soon!</p>
        </div>

        <!-- Bottom Message -->
        <div class="bottom-message">

            <span class="message-line"></span>

            <i class="fa-solid fa-water"></i>

            <p>
                Every love story deserves a beautiful destination.
            </p>

            <i class="fa-solid fa-water"></i>

            <span class="message-line"></span>

        </div>

    </main>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Logout JavaScript -->
    <script src="../js/Logout.js?v=20261211-wedding-chase"></script>

    <!-- Other JavaScript -->
</body>

</html>
