<?php

declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/session.php';
if (empty($_SESSION['user']['id']) && empty($_SESSION['user_id'])) {
    header('Location: Login.php');
    exit;
}
header('Cache-Control: no-store, private');
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>

<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
        content="View your saved wedding venues, gowns, suits, catering and favorite services at <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>.">

    <meta name="theme-color" content="#fffaf7">

    <title>My Favorites | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- Your existing CSS -->
    <link rel="stylesheet" href="../css/Favorites.css?v=20261202-ocean-dark-5">

    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
    <script src="../js/delete-confirm.js?v=20261205-site-dialogs"></script>
</head>

<body class="light-mode">

    <div class="favorites-background" aria-hidden="true">
        <span></span>
        <span></span>
        <span></span>
        <span></span>
    </div>

    <nav class="navbar">
        <a href="Home_page.php" class="logo-section">
            <img src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> logo" data-electric-logo="true">
            <span class="logo-text"><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span>
        </a>

        <div class="nav-links">
            <a href="Home_page.php">Home</a>
            <a href="Services.php">Services</a>
            <a href="Favorites.php" class="active" aria-current="page">
                My Favorites
            </a>
            <a href="Contact_Us.php">Contact</a>
            <a href="Book_Now.php" class="btn-booknow">
                <i class="fa-regular fa-calendar-check" aria-hidden="true"></i>
                Book Now
            </a>
        </div>

        <div class="nav-tools">
            <button type="button"
                id="themeToggle"
                class="nav-icon-btn"
                aria-label="Switch to dark mode"
                aria-pressed="false">
                <span id="themeIcon" aria-hidden="true">☾</span>
            </button>
        </div>
    </nav>

    <header class="favorites-hero">
        <div class="hero-content">
            <span class="eyebrow">
                <i class="fa-solid fa-heart" aria-hidden="true"></i>
                YOUR PERSONAL WEDDING COLLECTION
            </span>

            <h1>My <span>Favorites</span></h1>

            <p>
                Keep the wedding services you love in one beautiful place.
                Revisit your favorite venues, gowns, suits and more whenever
                you are ready to plan your special day.
            </p>

            <a href="Services.php" class="btn-primary">
                <i class="fa-solid fa-compass" aria-hidden="true"></i>
                Explore Services
            </a>
        </div>
    </header>

    <main class="favorites-main">

        <section class="favorites-toolbar">
            <div>
                <span class="section-eyebrow">SAVED WITH LOVE</span>
                <h2>Your Saved Services</h2>
                <p id="favoritesSubtitle">
                    Your favorite wedding services will appear here.
                </p>
            </div>

            <div class="favorites-controls">
                <label for="favoritesSearch" class="sr-only">
                    Search saved favorites
                </label>

                <div class="search-control">
                    <i class="fa-solid fa-magnifying-glass"
                        aria-hidden="true"></i>

                    <input type="search"
                        id="favoritesSearch"
                        placeholder="Search your favorites..."
                        autocomplete="off">
                </div>

                <label for="favoritesCategory" class="sr-only">
                    Filter favorites by category
                </label>

                <select id="favoritesCategory">
                    <option value="all">All Categories</option>
                    <option value="venues">Wedding Venues</option>
                    <option value="gowns">Bridal Gowns</option>
                    <option value="suits">Groom Suits</option>
                    <option value="food">Food & Catering</option>
                    <option value="services">Other Services</option>
                    <option value="packages">Wedding Packages</option>
                </select>
            </div>
        </section>

        <section class="favorites-status" aria-live="polite">
            <span>
                <i class="fa-solid fa-heart" aria-hidden="true"></i>
                <strong id="favoritesCount">0</strong>
                saved items
            </span>

            <button type="button"
                id="clearFavorites"
                class="clear-favorites-btn">
                <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                Clear All
            </button>
        </section>

        <section id="favoritesGrid"
            class="favorites-grid"
            aria-label="Saved wedding services">
        </section>

        <section id="favoritesEmpty" class="favorites-empty" hidden>
            <div class="empty-heart">
                <i class="fa-regular fa-heart" aria-hidden="true"></i>
            </div>

            <h2>No Favorites Yet</h2>

            <p>
                Your favorite wedding services will appear here after you
                tap the heart button on a service card.
            </p>

            <a href="Services.php" class="btn-primary">
                Explore Wedding Services
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
        </section>

        <section id="favoritesNoMatches" class="favorites-empty" hidden>
            <div class="empty-heart">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            </div>

            <h2>No Matching Favorites</h2>

            <p>Try another search term or choose a different category.</p>

            <button type="button"
                id="resetFavoritesFilters"
                class="btn-primary">
                Show All Favorites
            </button>
        </section>

        <section class="favorites-bottom-cta">
            <div>
                <span class="section-eyebrow">YOUR FOREVER STARTS HERE</span>
                <h2>Found Something You Love?</h2>
                <p>Explore our services and start planning your dream wedding.</p>
            </div>

            <a href="Book_Now.php" class="btn-primary">
                Start Planning
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
        </section>

    </main>

    <footer class="favorites-footer">
        <a href="Home_page.php" class="footer-brand">
            <img src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>"
                alt=""
                aria-hidden="true" data-electric-logo="true">
            <span><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span>
        </a>

        <p>Where your love story becomes a beautiful forever.</p>

        <div>
            <a href="Home_page.php">Home</a>
            <a href="Services.php">Services</a>
            <a href="Contact_Us.php">Contact</a>
        </div>

        <small>&copy; 2026 <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Wedding Planner. All rights reserved.</small>
    </footer>

    <div id="favoritesToast"
        class="favorites-toast"
        role="status"
        aria-live="polite"></div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- Bootstrap 5 JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- My Favorites JavaScript -->
    <script src="../js/Favorites.js?v=20261223-dark-fav-backtop-red-badge-contrast"></script>
</body>

</html>
