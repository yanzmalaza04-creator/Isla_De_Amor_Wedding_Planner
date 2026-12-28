<?php

/* ============================================================
   ISLA DE AMOR — CUSTOMER HOMEPAGE
   DATABASE + SESSION + AUTHENTICATION
   ============================================================ */

/* ---------- CENTRALIZED SESSION ---------- */
require_once dirname(__DIR__, 2) . '/config/session.php';

/* ---------- CSRF TOKEN ---------- */

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* ---------- CENTRAL DATABASE CONNECTION ---------- */

require_once dirname(__DIR__, 2) . '/config/database.php';

try {
    $pdo = app_db();
} catch (Throwable $e) {
    error_log('Isla De Amor Home Database Error: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to connect to the database. Please try again later.');
}

/* ---------- ADMIN SESSION ---------- */
// Do not redirect an admin session back to this same URL. Customer-page
// access below is still governed by the signed-in customer account.

/* ---------- CUSTOMER SESSION ---------- */

$userId = $_SESSION['user']['id']
    ?? $_SESSION['user_id']
    ?? $_SESSION['id']
    ?? null;

if (!$userId || !is_numeric($userId)) {
    header('Location: Login.php');
    exit;
}
$loaderSettings = app_loader_settings();
$welcomeLoaderText = str_replace(
    '{site_name}',
    app_site_name(),
    $loaderSettings['home_loader_text']
);

/* ---------- FETCH CUSTOMER FROM DATABASE ---------- */

try {
    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, status
         FROM users
         WHERE id = ?
         LIMIT 1'
    );

    $stmt->execute([(int) $userId]);

    $sessionUser = $stmt->fetch();
} catch (PDOException $e) {
    error_log('Isla De Amor Customer Query Error: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to load your account information.');
}

/* ---------- VALIDATE CUSTOMER ---------- */

if (
    !$sessionUser ||
    !customer_can_access($sessionUser['status'])
) {
    unset(
        $_SESSION['user'],
        $_SESSION['user_id'],
        $_SESSION['id']
    );

    header('Location: Login.php');
    exit;
}

/* ---------- PAGE VARIABLES ---------- */

$currentUser = $sessionUser;
$year = date('Y');

/* Homepage sections are loaded from MySQL so Admin > Settings, Services,
   and Wedding Packages control what customers see. */
$homeContent = [];
$homePackages = [];
$homeServices = [];
$homeTestimonials = [];
$homeServiceGroups = [];
try {
    foreach ($pdo->query('SELECT content_key, content_value FROM homepage_content')->fetchAll() as $row) {
        $homeContent[$row['content_key']] = (string)($row['content_value'] ?? '');
    }
    $homePackages = $pdo->query("SELECT id, name, description, price, image_path, is_featured FROM packages WHERE is_active = 1 ORDER BY is_featured DESC, sort_order ASC, id ASC LIMIT 3")->fetchAll();
    if (array_key_exists('home_featured_services', $homeContent)) {
        $selectedHomeServiceIds = array_values(array_unique(array_filter(
            array_map('intval', explode(',', $homeContent['home_featured_services'])),
            static fn(int $id): bool => $id > 0
        )));
        if ($selectedHomeServiceIds) {
            $placeholders = implode(',', array_fill(0, count($selectedHomeServiceIds), '?'));
            $serviceQuery = $pdo->prepare("SELECT id, name, category, description, price, image_path, is_available FROM services WHERE status = 'published' AND id IN ({$placeholders}) ORDER BY sort_order ASC, id ASC");
            $serviceQuery->execute($selectedHomeServiceIds);
            $homeServices = $serviceQuery->fetchAll();
        }
    } else {
        $homeServices = $pdo->query("SELECT id, name, category, description, price, image_path, is_available FROM services WHERE status = 'published' ORDER BY sort_order ASC, id ASC")->fetchAll();
    }
    $homeServices = array_values(array_filter(
        $homeServices,
        static fn(array $service): bool => ($service['category'] ?? 'service') !== 'packages'
    ));
    $homeServiceGroups = [];
    foreach ($homeServices as $service) {
        $category = (string)($service['category'] ?? 'service');
        $homeServiceGroups[$category][] = $service;
    }
    $homeTestimonials = $pdo->query("SELECT couple_names, quote_text FROM testimonials WHERE is_published = 1 ORDER BY sort_order ASC, id ASC")->fetchAll();
} catch (Throwable $e) {
    error_log('Homepage content load: ' . $e->getMessage());
}
$homeValue = static fn(string $key, string $fallback): string => trim($homeContent[$key] ?? '') !== '' ? $homeContent[$key] : $fallback;
$homeImage = static function (?string $path): string {
    $path = trim((string)$path);
    if ($path === '') return '../../images/hero/placeholder.svg';
    if (preg_match('#^https?://#i', $path)) return $path;
    return '../../' . ltrim(str_replace('\\', '/', $path), '/');
};
$homeContentImage = static function (string $key, string $fallback) use ($homeValue): string {
    $path = $homeValue($key, $fallback);
    if (preg_match('#\Auploads/gallery/homepage-[a-z0-9_-]+-[a-f0-9]{24}\.(?:png|jpg|webp)\z#i', $path)
        && is_file(app_path($path))) {
        return url($path);
    }
    return preg_match('#\A(?:https?://|/)#i', $fallback) ? $fallback : url($fallback);
};
$carouselStyles = ['orbit', 'depth', 'stack', 'slider', 'filmstrip', 'mosaic', 'ribbon', 'coverflow', 'fade', 'wheel'];
$homeCarouselStyle = in_array($homeContent['home_carousel_style'] ?? '', $carouselStyles, true)
    ? $homeContent['home_carousel_style']
    : 'orbit';

?>


<!DOCTYPE html>

<html lang="en">

<head>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> - Luxury island wedding planning, romantic venues, wedding packages, and personalized wedding services.">

    <title><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> | Luxury Island Wedding Planner</title>

    <!-- BOOTSTRAP 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- MAIN CSS (custom design overrides Bootstrap where needed) -->
    <link rel="stylesheet" href="../css/Home_page.css?v=20261222-home-mobile-cards-gallery-text">

    <!-- GOOGLE FONTS -->
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- =====================================================
         SESSION -> LOCALSTORAGE SYNC
         Ginagawang alam ng Home_page.js na naka-login ka na,
         at dinala ang pangalan mo para sa heart/account menu.
    ====================================================== -->
    <script>
        (function() {
            try {
                var data = <?php echo json_encode([
                                'userName'  => $sessionUser['full_name'],
                                'userEmail' => $sessionUser['email'],
                                'userId'    => (int) $sessionUser['id']
                            ], JSON_UNESCAPED_UNICODE); ?>;

                localStorage.setItem("isLoggedIn", "true");
                localStorage.setItem("userName", data.userName);
                localStorage.setItem("userEmail", data.userEmail);
                localStorage.setItem("currentUserId", String(data.userId));
            } catch (error) {
                console.warn("Unable to sync session to localStorage:", error);
            }
        })();
    </script>
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
    <script src="../js/delete-confirm.js?v=20261205-site-dialogs"></script>
</head>

<body>

    <!-- =====================================================
        AERO SHARDS BACKGROUND LAYER
    ====================================================== -->

    <div class="aero-shards-background" aria-hidden="true">
        <span class="aero-shard"></span>
        <span class="aero-shard"></span>
        <span class="aero-shard"></span>
        <span class="aero-shard"></span>
        <span class="aero-shard"></span>
        <span class="aero-shard"></span>
    </div>

    <!-- =====================================================
        WELCOME LOADER
    ====================================================== -->

    <div id="welcomeLoader"
        data-loader-enabled="<?= htmlspecialchars($loaderSettings['home_loader_enabled'], ENT_QUOTES, 'UTF-8') ?>"
        data-loader-style="<?= htmlspecialchars($loaderSettings['home_loader_style'], ENT_QUOTES, 'UTF-8') ?>"
        style="<?= $loaderSettings['home_loader_enabled'] === '1' ? 'display:flex' : 'display:none' ?>"
        aria-hidden="<?= $loaderSettings['home_loader_enabled'] === '1' ? 'false' : 'true' ?>">
        <div class="heart-loader"></div>
        <h2><?= htmlspecialchars($welcomeLoaderText, ENT_QUOTES, 'UTF-8') ?></h2>
    </div>
    <script>
        (function () {
            var loader = document.getElementById("welcomeLoader");
            if (!loader) return;
            if (loader.dataset.loaderEnabled !== "1") {
                loader.style.display = "none";
                loader.setAttribute("aria-hidden", "true");
                return;
            }
            loader.style.display = "flex";
            loader.style.visibility = "visible";
            loader.style.opacity = "1";
            loader.setAttribute("aria-hidden", "false");
            var hideTimer = window.setTimeout(function () {
                loader.classList.add("loader-hidden");
                loader.style.display = "none";
                loader.style.visibility = "hidden";
                loader.style.opacity = "0";
                loader.style.pointerEvents = "none";
                loader.setAttribute("aria-hidden", "true");
            }, 3000);
            window.addEventListener("pageshow", function () {
                if (loader.dataset.loaderEnabled !== "1") return;
                window.clearTimeout(hideTimer);
                loader.style.display = "flex";
                loader.style.visibility = "visible";
                loader.style.opacity = "1";
                loader.classList.remove("loader-hidden");
                loader.setAttribute("aria-hidden", "false");
                hideTimer = window.setTimeout(function () {
                    loader.classList.add("loader-hidden");
                    loader.style.display = "none";
                    loader.style.visibility = "hidden";
                    loader.style.opacity = "0";
                    loader.style.pointerEvents = "none";
                    loader.setAttribute("aria-hidden", "true");
                }, 3000);
            }, { once: true });
        })();
    </script>

    <!-- =====================================================
        NAVIGATION
    ====================================================== -->

    <nav class="navbar" aria-label="Main navigation">

        <a href="../../index.php" class="logo-section">

            <img src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Logo" data-electric-logo="true">
            <span class="logo-text"><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span>

        </a>

        <div class="nav-links">

            <a href="../../index.php" class="active" aria-current="page">Home</a>

            <a href="Services.php">Services</a>

            <a href="Contact_Us.php">Contact</a>

            <a href="Book_Now.php" class="btn-booknow">
                <i class="fa-regular fa-calendar-check"
                    aria-hidden="true"></i>
                Book Now
            </a>

        </div>

        <div class="nav-right-section">

            <div class="nav-tools">

                <button type="button"
                    class="nav-icon-btn"
                    id="searchToggle"
                    aria-label="Open search"
                    aria-expanded="false"
                    aria-controls="floatingSearchPanel">

                    <i class="fas fa-search"></i>

                </button>

                <button type="button"
                    class="nav-icon-btn theme-toggle"
                    id="themeToggle"
                    aria-label="Switch theme"
                    aria-pressed="false">
                    <span id="themeIcon">☾</span>
                </button>

            </div>

            <!-- HEART ACCOUNT MENU -->
            <div class="heart-menu-wrapper">

                <button
                    type="button"
                    id="menuToggle"
                    class="heart-menu-btn"
                    aria-label="Open account menu"
                    aria-expanded="false"
                    aria-controls="menuDropdown">

                    <i
                        class="fa-regular fa-heart"
                        aria-hidden="true">
                    </i>
                </button>

                <div
                    id="menuDropdown"
                    class="heart-menu-dropdown"
                    aria-hidden="true">
                </div>

            </div>

        </div>

    </nav>

    <!-- =====================================================
         FLOATING SEARCH PANEL
    ======================================================= -->

    <section
        class="floating-search-panel"
        id="floatingSearchPanel"
        aria-label="Search wedding services"
        hidden>
        <label for="searchInput">Search wedding services</label>

        <div class="search-box">
            <input
                type="search"
                id="searchInput"
                placeholder="Search venues, gowns, catering...">

            <button type="button" id="searchBtn" aria-label="Search">
                <i class="fa-solid fa-magnifying-glass"></i>
            </button>
        </div>

        <p id="searchResultMessage" aria-live="polite"></p>
    </section>

    <!-- =====================================================
         HERO SECTION — ISLA DE AMOR
    ======================================================= -->

    <header class="hero-section" style="--page-hero-image: url('<?= htmlspecialchars($homeContentImage('home_hero_image', 'images/banner/home-hero.jpg'), ENT_QUOTES, 'UTF-8') ?>')">

        <div class="hero-overlay"></div>

        <div class="hero-content">

            <p class="eyebrow">Island Wedding Planning</p>

            <h1><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></h1>

            <p class="hero-description">
                Experience elegance, romance, and unforgettable moments.
                We help couples create beautiful weddings filled with
                love and lasting memories.
            </p>

            <div class="hero-actions">

                <a href="Book_Now.php" class="primary-link">
                    Book Your Dream Wedding
                    <span aria-hidden="true">→</span>
                </a>

                <a href="Services.php" class="secondary-link">
                    Explore Services
                </a>

            </div>

        </div>

    </header>

    <!-- =====================================================
        MAIN CONTENT
    ====================================================== -->

    <main>

        <!-- QUICK TOOLS -->

        <section class="quick-tools-section"
            aria-label="Wedding planning shortcuts">

            <div class="quick-tools-heading">

                <p class="eyebrow">Your Planning Companion</p>

                <h2>Make Wedding Planning Easier</h2>

                <p>
                    Quick access to the details couples often need
                    while planning their celebration.
                </p>

            </div>

            <div class="quick-tools-grid">

                <a class="quick-tool-card" href="Book_Now.php">

                    <span class="quick-tool-icon" aria-hidden="true">♡</span>

                    <span>
                        <strong>Start a Booking</strong>
                        <small>Send your wedding request and preferred details.</small>
                    </span>

                    <b aria-hidden="true">→</b>

                </a>

                <a class="quick-tool-card" href="My_bookings.php">

                    <span class="quick-tool-icon" aria-hidden="true">▣</span>

                    <span>
                        <strong>Track My Bookings</strong>
                        <small>Review your submitted wedding reservations.</small>
                    </span>

                    <b aria-hidden="true">→</b>

                </a>

                <a class="quick-tool-card" href="My_profile.php">

                    <span class="quick-tool-icon" aria-hidden="true">♙</span>

                    <span>
                        <strong>My Wedding Profile</strong>
                        <small>Check your account and personal details.</small>
                    </span>

                    <b aria-hidden="true">→</b>

                </a>

                <a class="quick-tool-card" href="Contact_Us.php">

                    <span class="quick-tool-icon" aria-hidden="true">✉</span>

                    <span>
                        <strong>Ask the Coordinator</strong>
                        <small>Send questions or special requests to our team.</small>
                    </span>

                    <b aria-hidden="true">→</b>

                </a>

            </div>

        </section>

        <!-- ABOUT -->

        <section id="aesthetic-about" class="about-section">

            <div class="about-image">

                <img src="<?= htmlspecialchars($homeContentImage('about_image', app_site_logo_url()), ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> wedding venue aesthetic" loading="lazy" decoding="async">

            </div>

            <div class="about-text">

                <p class="eyebrow"><?= htmlspecialchars($homeValue('about_eyebrow', 'Discover Our Passion'), ENT_QUOTES, 'UTF-8') ?></p>

                <h2><?= htmlspecialchars($homeValue('about_title', 'About Isla De Amor'), ENT_QUOTES, 'UTF-8') ?></h2>

                <p class="main-description"><?= htmlspecialchars($homeValue('about_description', 'Isla De Amor is a wedding planning platform dedicated to creating unforgettable celebrations of love. Our team helps couples plan every detail of their special day, from choosing the perfect venue to organizing catering, photography, decorations, and more.'), ENT_QUOTES, 'UTF-8') ?></p>

                <div class="pillars-grid">

                    <article class="pillar-item">
                        <img src="<?= htmlspecialchars($homeContentImage('story_image', 'images/bride_and_groom_outdoors.jpg'), ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($homeValue('story_title', 'Our Story'), ENT_QUOTES, 'UTF-8') ?>" loading="lazy" decoding="async">
                        <h3><?= htmlspecialchars($homeValue('story_title', 'Our Story'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <p><?= htmlspecialchars($homeValue('story_description', 'We believe every love story deserves a beautiful beginning through personalized planning and creative event styling.'), ENT_QUOTES, 'UTF-8') ?></p>
                    </article>

                    <article class="pillar-item">
                        <img src="<?= htmlspecialchars($homeContentImage('mission_image', 'images/decoration_styling.jpg'), ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($homeValue('mission_title', 'Our Mission'), ENT_QUOTES, 'UTF-8') ?>" loading="lazy" decoding="async">
                        <h3><?= htmlspecialchars($homeValue('mission_title', 'Our Mission'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <p><?= htmlspecialchars($homeValue('mission_description', 'We make wedding planning simple, joyful, and stress-free by connecting couples with trusted services.'), ENT_QUOTES, 'UTF-8') ?></p>
                    </article>

                    <article class="pillar-item">
                        <img src="<?= htmlspecialchars($homeContentImage('vision_image', 'images/beachside_bliss1.jpg'), ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($homeValue('vision_title', 'Our Vision'), ENT_QUOTES, 'UTF-8') ?>" loading="lazy" decoding="async">
                        <h3><?= htmlspecialchars($homeValue('vision_title', 'Our Vision'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <p><?= htmlspecialchars($homeValue('vision_description', 'We aim to become a trusted platform where couples can plan their dream wedding with confidence.'), ENT_QUOTES, 'UTF-8') ?></p>
                    </article>

                </div>

                <a href="Services.php" class="learn-more-btn">
                    Learn More About Our Services
                </a>

            </div>

        </section>

        <!-- STATISTICS -->

        <section class="stats-section">

            <div class="stat-box">
                <h2 class="counter" data-target="<?= (int)$homeValue('stat_weddings', '500') ?>" data-suffix="+">0</h2>
                <p>Successful Weddings</p>
            </div>

            <div class="stat-box">
                <h2 class="counter" data-target="<?= (int)$homeValue('stat_venues', '100') ?>" data-suffix="+">0</h2>
                <p>Luxury Venues</p>
            </div>

            <div class="stat-box">
                <h2 class="counter" data-target="<?= (int)$homeValue('stat_satisfaction', '98') ?>" data-suffix="%">0</h2>
                <p>Client Satisfaction</p>
            </div>

            <div class="stat-box">
                <h2 class="counter" data-target="<?= (int)$homeValue('stat_packages', '4') ?>">0</h2>
                <p>Exclusive Packages</p>
            </div>

        </section>

        <!-- WEDDING VIDEO -->

        <section class="video-section">

            <p class="eyebrow"><?= htmlspecialchars($homeValue('hero_eyebrow', 'A Glimpse of Forever'), ENT_QUOTES, 'UTF-8') ?></p>

            <h2 id="experienceTitle"><?= htmlspecialchars($homeValue('hero_title', 'Your Diamond Wedding Journey'), ENT_QUOTES, 'UTF-8') ?></h2>

            <div class="video-container">

                <video controls autoplay muted loop playsinline>

                    <source src="../../images/videoswedding.mp4" type="video/mp4">

                    Your browser does not support the video tag.

                </video>

            </div>

        </section>

        <!-- TESTIMONIALS: managed in Admin > Settings -->
        <section class="testimonial-section">
            <h2 id="coupleStatus">Happy Couples</h2>
            <div class="testimonial-slider">
                <?php if ($homeTestimonials): foreach ($homeTestimonials as $testimonial): ?>
                        <div class="testimonial">
                            <p>"<?= htmlspecialchars($testimonial['quote_text'], ENT_QUOTES, 'UTF-8') ?>"</p>
                            <h4>- <?= htmlspecialchars($testimonial['couple_names'], ENT_QUOTES, 'UTF-8') ?></h4>
                        </div>
                    <?php endforeach;
                else: ?>
                    <p>Couple stories will appear here soon.</p>
                <?php endif; ?>
            </div>
        </section>

        <!-- WEDDING PACKAGES: managed in Admin > Services > Wedding Packages -->
        <section class="premium-packages">
            <h2>Wedding Packages</h2>
            <div class="package-grid">
                <?php if ($homePackages): foreach ($homePackages as $index => $package): ?>
                        <article class="package-card<?= !empty($package['is_featured']) || $index === 1 ? ' featured' : '' ?>">
                            <img src="<?= htmlspecialchars($homeImage($package['image_path'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($package['name'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy" onerror="this.onerror=null;this.src='../../images/hero/placeholder.svg';">
                            <h3><?= htmlspecialchars($package['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p><?= htmlspecialchars((string)$package['description'], ENT_QUOTES, 'UTF-8') ?></p>
                            <strong>₱<?= number_format((float)$package['price'], 0) ?></strong>
                            <a class="service-btn" href="Services.php">View Package</a>
                        </article>
                    <?php endforeach;
                else: ?><p>Wedding packages will be available soon.</p><?php endif; ?>
            </div>
        </section>

        <!-- COUNTDOWN -->

        <section class="countdown-section">

            <h2><?= htmlspecialchars($homeValue('expo_title', 'Upcoming Wedding Expo'), ENT_QUOTES, 'UTF-8') ?></h2>
            <p><?= htmlspecialchars($homeValue('expo_description', 'Meet our wedding team and discover ideas for your celebration.'), ENT_QUOTES, 'UTF-8') ?></p>
            <div id="countdown" data-expo-date="<?= htmlspecialchars($homeValue('expo_date', ''), ENT_QUOTES, 'UTF-8') ?>"></div>

        </section>

        <!-- WEDDING SERVICES: managed in Admin > Services -->
        <section id="wedding-services" class="services-section">
            <div class="section-heading">
                <p class="eyebrow"><?= htmlspecialchars($homeValue('services_eyebrow', 'Curated Packages'), ENT_QUOTES, 'UTF-8') ?></p>
                <h2><?= htmlspecialchars($homeValue('services_title', 'Our Wedding Services'), ENT_QUOTES, 'UTF-8') ?></h2>
            </div>
            <?php if ($homeServiceGroups): ?>
                <?php foreach ($homeServiceGroups as $category => $categoryServices): ?>
                    <div class="catalog-preview-head rb-reveal catalog-preview-head-services">
                        <div>
                            <p class="catalog-preview-kicker">WEDDING SERVICES</p>
                            <h3><?= htmlspecialchars(ucwords(str_replace('_', ' ', $category)), ENT_QUOTES, 'UTF-8') ?></h3>
                        </div>
                    </div>
                    <div class="row g-4 catalog-preview-row">
                        <?php foreach ($categoryServices as $service): ?>
                            <div class="col-12 col-sm-6 col-lg-4">
                                <article class="catalog-preview-card rb-reveal" id="service-<?= (int)$service['id'] ?>">
                                    <div class="catalog-preview-media">
                                        <img src="<?= htmlspecialchars($homeImage($service['image_path'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                                        <span class="catalog-preview-badge"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $category)), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <div class="catalog-preview-body">
                                        <h4><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></h4>
                                        <p><?= htmlspecialchars(mb_strimwidth(trim((string)($service['description'] ?? 'A premium wedding service for your special day.')), 0, 90, '...'), ENT_QUOTES, 'UTF-8') ?></p>
                                        <div class="catalog-preview-meta"><span class="catalog-preview-price">₱<?= number_format((float)$service['price'], 0) ?></span></div>
                                        <?php if (!(int)$service['is_available']): ?><p class="catalog-preview-note">Currently unavailable</p><?php endif; ?>
                                        <div class="catalog-preview-actions">
                                            <a class="catalog-preview-btn primary" href="Book_Now.php"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Book Now</a>
                                            <a class="catalog-preview-btn ghost" href="View_Details.php?id=<?= (int)$service['id'] ?>">View Details</a>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?><p>Our wedding services will be announced soon.</p><?php endif; ?>
        </section>

        <section class="customer-gallery-feed section-padding" id="customerGallery">
            <div class="container">
                <div class="section-heading">
                    <span class="section-eyebrow">From Our Gallery</span>
                    <h2 class="section-title">Real Wedding <span>Moments</span></h2>
                    <p>Highlights selected by the <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> team.</p>
                </div>
                <div class="admin-gallery-feed" aria-live="polite" data-carousel-style="<?= htmlspecialchars($homeCarouselStyle, ENT_QUOTES, 'UTF-8') ?>"></div>
            </div>
        </section>

    </main>

    <!-- =====================================================
        LUXURY FOOTER
    ====================================================== -->

    <footer class="main-footer" id="mainFooter">

        <div class="footer-glow"></div>

        <div class="footer-container">

            <!-- FOOTER BRAND -->
            <a href="../../index.php" class="footer-logo">
                <img src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Logo" data-electric-logo="true">
                <span><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span>
            </a>

            <p>
                Where unforgettable weddings meet breathtaking
                island beauty. Let us turn your dream celebration
                into a beautiful forever.
            </p>

            <div class="footer-socials">

                <a href="https://www.facebook.com/"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Facebook">
                    <i class="fab fa-facebook-f"></i>
                </a>

                <a href="https://www.instagram.com/"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Instagram">
                    <i class="fab fa-instagram"></i>
                </a>

                <a href="https://www.tiktok.com/"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="TikTok">
                    <i class="fab fa-tiktok"></i>
                </a>

            </div>

            <!-- QUICK LINKS -->

            <div class="footer-column">

                <h3>Quick Links</h3>

                <!-- FOOTER QUICK LINKS (FIXED: tama ang case ng filenames) -->
                <ul>
                    <li><a href="../../index.php">Home</a></li>
                    <li><a href="Services.php">Our Services</a></li>
                    <li><a href="Contact_Us.php">Contact Us</a></li>
                    <li><a href="Book_Now.php">Book Now</a></li>
                    <li><a href="My_profile.php">My Profile</a></li>
                    <li><a href="My_bookings.php">My Bookings</a></li>
                </ul>

            </div>

            <!-- WEDDING SERVICES -->

            <div class="footer-column">

                <h3>Wedding Services</h3>

                <ul>
                    <li><a href="Services.php">Wedding Venue</a></li>
                    <li><a href="Services.php">Wedding Gowns</a></li>
                    <li><a href="Services.php">Groom Suits</a></li>
                    <li><a href="Services.php">Catering Packages</a></li>
                    <li><a href="Services.php">Photography &amp; Videography</a></li>
                    <li><a href="Services.php">Wedding Decoration</a></li>
                </ul>

            </div>

            <!-- CONTACT -->

            <div class="footer-contact">

                <h3>Get In Touch</h3>

                <div class="contact-item">

                    <i class="fas fa-envelope"></i>

                    <p>
                        <span>Email</span>
                        <a href="mailto:IslaDeAmor@gmail.com">
                            IslaDeAmor@gmail.com
                        </a>
                    </p>

                </div>

                <div class="contact-item">

                    <i class="fas fa-phone-alt"></i>

                    <p>
                        <span>Phone</span>
                        <a href="tel:+639000000000">
                            +63 900 000 0000
                        </a>
                    </p>

                </div>

                <div class="contact-item">

                    <i class="fas fa-map-marker-alt"></i>

                    <p>
                        <span>Location</span>
                        General Luna, Siargao Island, Philippines
                    </p>

                </div>

                <div class="contact-item">

                    <i class="far fa-clock"></i>

                    <p>
                        <span>Business Hours</span>
                        Monday - Friday: 9:00 AM - 6:00 PM
                        <br>
                        Saturday: 10:00 AM - 4:00 PM
                    </p>

                </div>

            </div>

            <!-- NEWSLETTER -->

            <div class="footer-newsletter">

                <h3>Stay Connected</h3>

                <p>
                    Receive wedding inspiration, exclusive updates,
                    and beautiful island wedding ideas.
                </p>

                <form id="newsletterForm">

                    <div class="newsletter-input">

                        <input
                            type="email"
                            id="newsletterEmail"
                            placeholder="Enter your email address"
                            aria-label="Email address"
                            required>

                        <button type="submit" aria-label="Subscribe">
                            <i class="fas fa-paper-plane"></i>
                        </button>

                    </div>

                </form>

                <small>
                    <i class="fas fa-heart"></i>
                    Made with love by <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>
                </small>

            </div>

        </div>

        <!-- FOOTER BOTTOM -->

        <div class="footer-bottom">

            <p>
                &copy; <?php echo (int) $year; ?>
                <strong><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Wedding Planner.</strong>
                All rights reserved.
            </p>

            <div class="footer-bottom-links">

                <a href="Booking_Information.php">Booking &amp; Privacy Information</a>

                <span>|</span>

                <a href="Contact_Us.php">Help &amp; Support</a>

            </div>

            <button
                type="button"
                id="customerNotificationBell"
                class="ida-notif-bell"
                aria-label="Open notifications"
                aria-expanded="false"
                title="Notifications">
                ♡
                <span class="ida-notif-count" hidden>0</span>
            </button>

            <button
                type="button"
                id="backToTop"
                class="back-to-top"
                aria-label="Back to top"
                title="Back to top">

                <i class="fas fa-arrow-up" aria-hidden="true"></i>

            </button>

        </div>

    </footer>

    <!-- =====================================================
        EXISTING JAVASCRIPT
    ====================================================== -->

    <!-- jQuery 3.x -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- Bootstrap 5 JavaScript bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Homepage interactions (keeps the existing IDs and storage keys) -->
    <script src="../js/catalog-search.js?v=20261202-live-categories" defer></script>
    <script src="../js/Home_page.js?v=20261222-home-loader-hard-3s-theme-toggle" defer></script>
    <script src="../js/Favorites.js?v=20261223-dark-fav-backtop-red-badge-contrast" defer></script>
<?php app_analytics_controls('homepage_visit'); ?>
</body>

</html>
