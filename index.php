<?php

/* ============================================================
   ISLA DE AMOR â€” index.php
   ENTRY GATE + GUEST LANDING PAGE

   GUEST       -> Landing page
   CUSTOMER    -> pages/Home_page.php
   ADMIN       -> Landing page (admin routes remain separate)

   Features:
   Aurora â€¢ Shiny Text â€¢ Floating Petals
   Magnetic Buttons â€¢ Scroll Reveal â€¢ Count Up
============================================================ */

/* ============================================================
   1. SESSION
============================================================ */

require_once __DIR__ . '/config/app.php';
// Apache routes these public resources here at both the domain root and a subdirectory.
$resource = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($resource === url('robots.txt')) {
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\n";
    foreach (['admin/', 'api/', 'config/', 'database/', 'scripts/', 'storage/', 'tests/', 'uploads/profiles/', 'frontend/pages/Login.php', 'frontend/pages/My_', 'frontend/pages/Reset_Password.php', 'frontend/pages/Settings.php', 'frontend/pages/Wedding_Invitation.php', 'frontend/pages/Favorites.php', 'frontend/pages/Book_Now.php', 'frontend/pages/Logout.php'] as $private) echo 'Disallow: ', url($private), "\n";
    if ($base = app_public_url()) echo 'Sitemap: ', $base, "/sitemap.xml\n";
    exit;
}
if ($resource === url('sitemap.xml')) {
    $base = app_public_url();
    if (!$base) {
        http_response_code(503);
        exit('Public site URL is not configured.');
    }
    require_once __DIR__ . '/config/database.php';
    $paths = ['', 'frontend/pages/Services.php', 'frontend/pages/Contact_Us.php', 'frontend/pages/Booking_Information.php'];
    try {
        foreach (app_db()->query("SELECT id FROM services WHERE status='published' AND is_available=1 ORDER BY id") as $row) $paths[] = 'frontend/pages/View_Details.php?id=' . (int)$row['id'];
        foreach (app_db()->query("SELECT package_code FROM packages WHERE is_active=1 ORDER BY id") as $row) $paths[] = 'frontend/pages/View_Details.php?package=' . rawurlencode($row['package_code']);
    } catch (Throwable $error) {
        http_response_code(503);
        exit('Catalog temporarily unavailable.');
    }
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($paths as $path) echo '<url><loc>', htmlspecialchars($base . '/' . $path, ENT_XML1, 'UTF-8'), '</loc></url>';
    echo '</urlset>';
    exit;
}
if (!in_array($resource, [BASE_PATH, url('index.php')], true)) {
    app_not_found();
}
require_once __DIR__ . '/config/session.php';

/* ============================================================
   2. CSRF TOKEN
============================================================ */

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* ============================================================
   3. CENTRALIZED DATABASE CONNECTION
============================================================ */

require_once __DIR__ . '/config/database.php';

try {

    if (!function_exists('app_db')) {
        throw new RuntimeException(
            'The app_db() database function was not found.'
        );
    }

    $pdo = app_db();

    if (!$pdo instanceof PDO) {
        throw new RuntimeException(
            'The database connection did not return a PDO instance.'
        );
    }

    $pdo->query('SELECT 1');
} catch (Throwable $e) {

    error_log(
        'Isla De Amor index database error: ' . $e->getMessage()
    );

    http_response_code(503);

    exit('Database connection failed. Please check your database configuration.');
}

/* ============================================================
   4. CURRENT CUSTOMER
============================================================ */

function islaIndexCurrentUser(PDO $pdo): ?array
{
    $userId = $_SESSION['user']['id'] ?? null;

    if (
        !$userId ||
        !is_numeric($userId) ||
        (int) $userId <= 0
    ) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, status
         FROM users
         WHERE id = ?
         LIMIT 1'
    );

    $stmt->execute([(int) $userId]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        !$user ||
        !customer_can_access(strtolower((string) $user['status']))
    ) {
        unset($_SESSION['user'], $_SESSION['user_id']);

        return null;
    }

    return $user;
}

/* ============================================================
   5. CURRENT ADMIN
============================================================ */

function islaIndexCurrentAdmin(PDO $pdo): ?array
{
    $adminId = $_SESSION['admin']['id'] ?? null;

    if (
        !$adminId ||
        !is_numeric($adminId) ||
        (int) $adminId <= 0
    ) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, role, status
         FROM admin_users
         WHERE id = ?
         LIMIT 1'
    );

    $stmt->execute([(int) $adminId]);

    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        !$admin ||
        strtolower((string) $admin['status']) !== 'active'
    ) {
        unset($_SESSION['admin']);

        return null;
    }

    $_SESSION['admin'] = [
        'id' => (int) $admin['id'],
        'full_name' => $admin['full_name'],
        'email' => $admin['email'],
        'role' => $admin['role'],
    ];

    return $admin;
}

/* ============================================================
   6. AUTHENTICATION GATE
============================================================ */

// Keep the public landing page available even while an administrator
// is signed in. Admin pages enforce their own session guard.
// Customer sessions may still continue to the customer home page.
$sessionUser = islaIndexCurrentUser($pdo);

if ($sessionUser !== null) {
    header('Location: frontend/pages/Home_page.php');
    exit;
}
/* ============================================================
   7. PAGE DATA
============================================================ */

$year = date('Y');

$csrfToken = htmlspecialchars(
    $_SESSION['csrf_token'],
    ENT_QUOTES,
    'UTF-8'
);

$loginUrl = 'frontend/pages/Login.php';
$registerUrl = 'frontend/pages/Login.php#signup';
$landingContent = [];
foreach ($pdo->query('SELECT content_key, content_value FROM homepage_content')->fetchAll(PDO::FETCH_ASSOC) as $contentRow) {
    $landingContent[(string)$contentRow['content_key']] = (string)($contentRow['content_value'] ?? '');
}
$landingValue = static fn(string $key, string $fallback): string =>
trim($landingContent[$key] ?? '') !== '' ? $landingContent[$key] : $fallback;
$landingEscape = static fn(string $key, string $fallback): string =>
htmlspecialchars($landingValue($key, $fallback), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$landingImage = static function (string $key, string $fallback) use ($landingValue): string {
    $path = $landingValue($key, $fallback);
    if (
        !preg_match('#\Auploads/gallery/homepage-[a-z0-9_-]+-[a-f0-9]{24}\.(?:png|jpg|webp)\z#i', $path)
        || !is_file(app_path($path))
    ) {
        $path = $fallback;
    }
    return htmlspecialchars(url($path), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$landingGalleryImages = [];
try {
    $galleryRows = $pdo->query(
        "SELECT title, category, image_url, alt_text
         FROM gallery_images
         WHERE is_published = 1
         ORDER BY sort_order ASC, id DESC
         LIMIT 12"
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($galleryRows as $galleryRow) {
        $storedImage = trim((string)($galleryRow['image_url'] ?? ''));
        $isExternalImage = (bool)preg_match('#^https?://#i', $storedImage);
        $localImage = ltrim(str_replace('\\', '/', $storedImage), '/');
        $safeLocalImage = $localImage !== ''
            && !in_array('..', explode('/', $localImage), true)
            && is_file(app_path($localImage));
        if (!$isExternalImage && !$safeLocalImage) {
            continue;
        }
        $landingGalleryImages[] = [
            'src' => $isExternalImage ? $storedImage : url($localImage),
            'title' => trim((string)($galleryRow['title'] ?? '')) ?: 'Wedding highlight',
            'category' => trim((string)($galleryRow['category'] ?? '')) ?: 'Wedding moment',
            'alt' => trim((string)($galleryRow['alt_text'] ?? '')) ?: (trim((string)($galleryRow['title'] ?? '')) ?: 'Wedding highlight'),
        ];
    }
} catch (Throwable $e) {
    error_log('Index wedding gallery error: ' . $e->getMessage());
}
$landingServices = [];
$landingPackages = [];
try {
    $svcStmt = $pdo->query(
        "SELECT id, service_key, name, category, description, price, image_path
         FROM services
         WHERE status = 'published' AND is_available = 1
         ORDER BY sort_order ASC, id ASC
         LIMIT 6"
    );
    $landingServices = $svcStmt->fetchAll(PDO::FETCH_ASSOC);

    $pkgStmt = $pdo->query(
        "SELECT id, package_code, name, description, price, image_path
         FROM packages
         WHERE is_active = 1
         ORDER BY sort_order ASC, id ASC
         LIMIT 4"
    );
    $landingPackages = $pkgStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Index catalog preview error: ' . $e->getMessage());
}

$landingResolveImage = static function (string $path, string $fallback = 'images/services.jpg'): string {
    $path = str_replace('\\', '/', ltrim(trim($path), '/'));
    if ($path !== '' && !preg_match('#^[a-z][a-z0-9+.-]*://#i', $path) && !in_array('..', explode('/', $path), true) && is_file(app_path($path))) {
        return url($path);
    }
    $fallback = str_replace('\\', '/', ltrim($fallback, '/'));
    return is_file(app_path($fallback)) ? url($fallback) : url('images/hero/placeholder.svg');
};
$landingFormatPrice = static function (mixed $value): string {
    $amount = (float)$value;
    return 'â‚±' . number_format($amount, ($amount === floor($amount)) ? 0 : 2);
};

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#FFFAF5">

    <meta name="csrf-token"
        content="<?= $csrfToken ?>">



    <meta name="keywords"
        content="Luxury Wedding Planner, Island Wedding, Destination Wedding, Siargao Wedding">

    <meta name="author" content="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>">

    <?php app_public_meta('Siargao Wedding Planner', 'Plan a destination wedding in Siargao. Explore island wedding packages, venues and celebrations with Isla De Amor.', ''); ?>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">

    <!-- BOOTSTRAP 5 -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- BOOTSTRAP ICONS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet">

    <!-- GOOGLE FONTS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Great+Vibes&family=Poppins:wght@300;400;500;600;700&family=Cormorant+Garamond:wght@400;500;600&display=swap"
        rel="stylesheet">

    <!-- LANDING PAGE CSS -->
    <link
        rel="stylesheet"
        href="frontend/css/index.css?v=20261208-mobile-gallery">
    <link id="islaThemeStylesheet" rel="stylesheet" href="api/theme.css.php">
</head>

<body class="landing-page">

    <!-- ==========================================
         PAGE LOADER
    =========================================== -->

    <div class="page-loader"
        id="pageLoader"
        aria-hidden="true">

        <div class="loader-content">

            <span class="loader-brand" data-electric-logo-text="true">
                <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>
            </span>

            <span class="loader-line"></span>

            <p>
                Creating moments that last forever
            </p>

        </div>

    </div>

    <!-- ==========================================
         NAVIGATION
    =========================================== -->

    <header class="site-header">

        <nav class="navbar navbar-expand-lg"
            aria-label="Main navigation">

            <div class="container">

                <!-- BRAND -->

                <a href="index.php"
                    class="logo-section"
                    aria-label="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Home">

                    <img
                        src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> logo" data-electric-logo="true">

                    <span class="logo-text">

                        <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>

                        <small>
                            WEDDING CONCIERGE
                        </small>

                    </span>

                </a>

                <!-- MOBILE MENU -->

                <button
                    class="navbar-toggler"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#landingNavigation"
                    aria-controls="landingNavigation"
                    aria-expanded="false"
                    aria-label="Toggle navigation">

                    <span class="navbar-toggler-icon"></span>

                </button>

                <!-- NAV LINKS -->

                <div
                    class="collapse navbar-collapse"
                    id="landingNavigation">

                    <ul class="navbar-nav mx-auto">

                        <li class="nav-item">
                            <a class="nav-link active" href="#home">
                                Home
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="#experience">
                                Our Experience
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="#services">
                                Services
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="#about">
                                Our Story
                            </a>
                        </li>

                    </ul>

                    <!-- ACTIONS -->

                    <div class="landing-actions">

                        <button
                            id="themeToggle"
                            class="nav-icon-btn theme-toggle"
                            type="button"
                            aria-label="Switch to dark theme"
                            aria-pressed="false">

                            <span id="themeIcon">
                                â˜¾
                            </span>

                        </button>

                        <a href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>"
                            class="nav-login">
                            Log In
                        </a>

                        <a
                            href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>#signup"
                            class="btn btn-gold nav-cta">

                            Begin Your Journey

                            <i class="bi bi-arrow-up-right"></i>

                        </a>

                    </div>

                </div>

            </div>

        </nav>

    </header>

    <main>

        <!-- ==========================================
             HERO SECTION
        =========================================== -->

        <section class="landing-hero" id="home">

            <div class="hero-background">

                <img
                    src="images/banner/home-hero.jpg"
                    alt="Luxury tropical island wedding ceremony overlooking the ocean"
                    class="hero-image">

                <div class="hero-overlay"></div>

            </div>

            <!-- AURORA -->

            <div class="aurora-layer" aria-hidden="true">

                <span class="aurora-orb o1"></span>
                <span class="aurora-orb o2"></span>
                <span class="aurora-orb o3"></span>

            </div>

            <!-- FLOATING PETALS -->

            <div class="petal-field" aria-hidden="true">

                <span class="petal">âœ¿</span>
                <span class="petal">âœ§</span>
                <span class="petal">â€</span>
                <span class="petal">âœ¿</span>
                <span class="petal">âœ§</span>
                <span class="petal">â€</span>

            </div>

            <div class="container hero-container">

                <div class="hero-content">

                    <span class="hero-eyebrow land-anim d1">

                        <span class="eyebrow-line"></span>

                        THE ART OF DESTINATION WEDDINGS

                        <span class="eyebrow-line"></span>

                    </span>

                    <h1 class="hero-title land-anim d2">

                        Where Your

                        <span class="hero-script">
                            Forever
                        </span>

                        Begins.

                    </h1>

                    <p class="hero-description land-anim d3">

                        A beautiful beginning deserves an extraordinary setting.
                        Let us transform your island wedding dreams into
                        an unforgettable celebration of love.

                    </p>

                    <div class="hero-actions land-anim d4">

                        <a
                            href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>#signup"
                            class="btn btn-gold btn-lg rb-magnet">

                            Start Planning Your Wedding

                            <i class="bi bi-arrow-up-right"></i>

                        </a>

                        <a
                            href="#experience"
                            class="btn btn-outline-light btn-lg rb-magnet">

                            Explore Our World

                            <i class="bi bi-arrow-down"></i>

                        </a>

                    </div>

                    <div class="hero-note land-anim d5">

                        <i class="bi bi-geo-alt"></i>

                        <span>
                            Inspired by the beauty of island celebrations
                        </span>

                    </div>

                </div>

                <!-- SIDE INFORMATION -->

                <div class="hero-side-note">

                    <span>
                        LOVE IN EVERY DETAIL
                    </span>

                    <div class="hero-side-line"></div>

                    <span>
                        01 â€” 03
                    </span>

                </div>

                <!-- SCROLL INDICATOR -->

                <a
                    href="#experience"
                    class="scroll-indicator"
                    aria-label="Scroll to discover">

                    <span>
                        SCROLL TO DISCOVER
                    </span>

                    <i class="bi bi-arrow-down"></i>

                </a>

            </div>

        </section>

        <!-- ==========================================
             CIRCULAR WEDDING INSPIRATION GALLERY
        =========================================== -->

        <section class="ida-gallery-section" id="wedding-inspiration"
            aria-labelledby="ida-gallery-title">
            <div class="container">
                <div class="ida-gallery-heading">
                    <span class="section-eyebrow"><?= $landingEscape('inspiration_eyebrow', 'CURATED ISLAND INSPIRATION') ?></span>
                    <h2 class="section-title" id="ida-gallery-title">
                        <?= $landingEscape('inspiration_title', 'A Love Story') ?>
                        <span><?= $landingEscape('inspiration_title_accent', 'in Every Detail') ?></span>
                    </h2>
                    <p class="section-description">
                        <?= $landingEscape('inspiration_description', 'Discover beautiful wedding inspirations, unforgettable moments, and timeless celebrations at Isla De Amor.') ?>
                    </p>
                </div>

                <div class="ida-carousel ida-depth-carousel" data-ida-carousel
                    role="region" aria-roledescription="carousel"
                    aria-label="Wedding inspiration gallery" tabindex="0">
                    <div class="ida-carousel-stage">
                        <div class="ida-carousel-track">
                            <?php if ($landingGalleryImages): ?>
                                <?php foreach ($landingGalleryImages as $index => $galleryPhoto): ?>
                                    <?php
                                    $categoryLabel = strtoupper(str_replace('_', ' ', $galleryPhoto['category']));
                                    $photoNumber = str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT);
                                    ?>
                                    <article class="ida-carousel-card" data-gallery-card>
                                        <img src="<?= htmlspecialchars($galleryPhoto['src'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                            alt="<?= htmlspecialchars($galleryPhoto['alt'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                            loading="lazy" decoding="async">
                                        <div class="ida-carousel-caption">
                                            <span><?= htmlspecialchars($photoNumber . ' / ' . $categoryLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                            <h3><?= htmlspecialchars($galleryPhoto['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h3>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            <?php else: ?>
                            <article class="ida-carousel-card" data-gallery-card>
                                <img src="<?= $landingImage('inspiration_image_1', 'images/beach_bless_wedding.jpg') ?>"
                                    alt="Romantic beach wedding ceremony framed by tropical palms"
                                    loading="lazy" decoding="async">
                                <div class="ida-carousel-caption">
                                    <span>01 / THE CEREMONY</span>
                                    <h3>Beachside Vows</h3>
                                </div>
                            </article>
                            <article class="ida-carousel-card" data-gallery-card>
                                <img src="<?= $landingImage('inspiration_image_2', 'images/royal_ballroom.jpg') ?>"
                                    alt="Elegant wedding reception with a beautifully styled ballroom"
                                    loading="lazy" decoding="async">
                                <div class="ida-carousel-caption">
                                    <span>02 / THE CELEBRATION</span>
                                    <h3>Romantic Reception</h3>
                                </div>
                            </article>
                            <article class="ida-carousel-card" data-gallery-card>
                                <img src="<?= $landingImage('inspiration_image_3', 'images/garden_ceremony_gown.jpg') ?>"
                                    alt="Bride in an elegant gown in a garden wedding setting"
                                    loading="lazy" decoding="async">
                                <div class="ida-carousel-caption">
                                    <span>03 / THE BRIDE</span>
                                    <h3>Garden Elegance</h3>
                                </div>
                            </article>
                            <article class="ida-carousel-card" data-gallery-card>
                                <img src="<?= $landingImage('inspiration_image_4', 'images/garden_estate.jpg') ?>"
                                    alt="Grand garden estate wedding venue surrounded by greenery"
                                    loading="lazy" decoding="async">
                                <div class="ida-carousel-caption">
                                    <span>04 / THE SETTING</span>
                                    <h3>Island Estate</h3>
                                </div>
                            </article>
                            <article class="ida-carousel-card" data-gallery-card>
                                <img src="<?= $landingImage('inspiration_image_5', 'images/decoration_styling.jpg') ?>"
                                    alt="Luxury wedding table styling with floral centerpieces"
                                    loading="lazy" decoding="async">
                                <div class="ida-carousel-caption">
                                    <span>05 / THE DETAILS</span>
                                    <h3>Table Styling</h3>
                                </div>
                            </article>
                            <article class="ida-carousel-card" data-gallery-card>
                                <img src="<?= $landingImage('inspiration_image_6', 'images/bride_and_groom_outdoors.jpg') ?>"
                                    alt="Bride and groom sharing a tender outdoor wedding moment"
                                    loading="lazy" decoding="async">
                                <div class="ida-carousel-caption">
                                    <span>06 / THE MOMENT</span>
                                    <h3>Forever Together</h3>
                                </div>
                            </article>
                            <article class="ida-carousel-card" data-gallery-card>
                                <img src="<?= $landingImage('inspiration_image_7', 'images/beachside_bliss1.jpg') ?>"
                                    alt="Tropical beach wedding guests celebrating beneath palm trees"
                                    loading="lazy" decoding="async">
                                <div class="ida-carousel-caption">
                                    <span>07 / THE ISLAND</span>
                                    <h3>Tropical Celebration</h3>
                                </div>
                            </article>
                            <article class="ida-carousel-card" data-gallery-card>
                                <img src="<?= $landingImage('inspiration_image_8', 'images/nuptials.jpg') ?>"
                                    alt="Beautifully arranged wedding dining and floral details"
                                    loading="lazy" decoding="async">
                                <div class="ida-carousel-caption">
                                    <span>08 / THE EXPERIENCE</span>
                                    <h3>Thoughtful Details</h3>
                                </div>
                            </article>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="ida-carousel-controls">
                        <button class="ida-carousel-arrow ida-carousel-prev" type="button"
                            aria-label="Previous wedding inspiration">
                            <i class="bi bi-arrow-left" aria-hidden="true"></i>
                        </button>
                        <div class="ida-carousel-status" aria-live="polite">
                            <span data-gallery-current>01</span>
                            <span class="ida-carousel-status-line"></span>
                            <span data-gallery-total><?= str_pad((string)($landingGalleryImages ? count($landingGalleryImages) : 8), 2, '0', STR_PAD_LEFT) ?></span>
                        </div>
                        <button class="ida-carousel-arrow ida-carousel-next" type="button"
                            aria-label="Next wedding inspiration">
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </button>
                    </div>
                    <p class="ida-carousel-hint">DRAG TO EXPLORE <span aria-hidden="true">âœ§</span></p>
                </div>
            </div>
        </section>

        <!-- ==========================================
             INTRODUCTION
        =========================================== -->

        <section class="landing-intro" id="experience">

            <div class="container">

                <div class="intro-grid">

                    <div class="intro-label rb-reveal">

                        <span class="section-number">
                            <?= $landingEscape('experience_label', '01 / THE EXPERIENCE') ?>
                        </span>

                        <span class="intro-decoration">
                            âœ§
                        </span>

                    </div>

                    <div class="intro-content rb-reveal">

                        <span class="section-eyebrow">
                            <?= $landingEscape('experience_eyebrow', 'MORE THAN A WEDDING') ?>
                        </span>

                        <h2 class="section-title">

                            <?= $landingEscape('experience_title', 'Every love story deserves a') ?>
                            <span><?= $landingEscape('experience_title_accent', 'beautiful setting.') ?></span>

                        </h2>

                        <p class="section-description">

                            <?= $landingEscape('experience_description', 'At Isla De Amor, we believe a wedding is more than a single day. It is a collection of meaningful moments, thoughtful details, and memories that stay with you forever.') ?>

                        </p>

                        <a
                            href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>#signup"
                            class="text-link">

                            Begin Planning

                            <i class="bi bi-arrow-up-right"></i>

                        </a>

                    </div>

                    <div class="intro-image rb-reveal">

                        <img loading="lazy" decoding="async"
                            src="<?= $landingImage('experience_image', 'images/nuptials1.jpg') ?>"
                            alt="Romantic wedding reception decorated with elegant flowers">

                        <div class="image-caption">

                            <span>
                                THE BEGINNING OF FOREVER
                            </span>

                        </div>

                    </div>

                </div>

            </div>

        </section>

        <!-- ==========================================
             SERVICES CATALOG PREVIEW (from DB)
        =========================================== -->

        <section class="landing-catalog-preview" id="catalog-preview">
            <div class="container">
                <div class="section-heading text-center rb-reveal">
                    <span class="section-eyebrow">OUR SERVICES &amp; PACKAGES</span>
                    <h2 class="section-title">
                        Discover What We
                        <span>Offer</span>
                    </h2>
                    <p class="section-description">
                        Explore our wedding services and packages. Sign in or create an account to book your dream celebration.
                    </p>
                </div>

                <?php if (!empty($landingPackages)): ?>
                    <div class="catalog-preview-head rb-reveal">
                        <div>
                            <p class="catalog-preview-kicker">WEDDING PACKAGES</p>
                            <h3>Curated Packages</h3>
                        </div>
                        <a class="catalog-preview-link" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>#signup">Book now <i class="bi bi-arrow-up-right"></i></a>
                    </div>
                    <div class="row g-4 catalog-preview-row">
                        <?php foreach (array_slice($landingPackages, 0, 4) as $pkg): ?>
                            <div class="col-12 col-sm-6 col-lg-3">
                                <article class="catalog-preview-card rb-reveal">
                                    <div class="catalog-preview-media">
                                        <img loading="lazy" decoding="async"
                                            src="<?= htmlspecialchars($landingResolveImage((string)($pkg['image_path'] ?? ''), 'images/beach_bless_wedding.jpg'), ENT_QUOTES, 'UTF-8') ?>"
                                            alt="<?= htmlspecialchars((string)$pkg['name'], ENT_QUOTES, 'UTF-8') ?>">
                                        <span class="catalog-preview-badge">Package</span>
                                    </div>
                                    <div class="catalog-preview-body">
                                        <h4><?= htmlspecialchars((string)$pkg['name'], ENT_QUOTES, 'UTF-8') ?></h4>
                                        <p><?= htmlspecialchars(mb_strimwidth(trim((string)($pkg['description'] ?? 'A beautiful wedding package curated for your celebration.')), 0, 90, '...'), ENT_QUOTES, 'UTF-8') ?></p>
                                        <div class="catalog-preview-meta">
                                            <span class="catalog-preview-price"><?= htmlspecialchars($landingFormatPrice($pkg['price'] ?? 0), ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <div class="catalog-preview-actions">
                                            <a class="catalog-preview-btn primary" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">
                                                <i class="bi bi-calendar-heart" aria-hidden="true"></i> Book Now
                                            </a>
                                            <a class="catalog-preview-btn ghost" href="<?= htmlspecialchars(url('frontend/pages/View_Details.php?package=' . rawurlencode((string)($pkg['package_code'] ?? ''))), ENT_QUOTES, 'UTF-8') ?>">View Details</a>
                                        </div>
                                        <p class="catalog-preview-note">View details is available anytime. Sign in to book.</p>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($landingServices)): ?>
                    <div class="catalog-preview-head rb-reveal catalog-preview-head-services">
                        <div>
                            <p class="catalog-preview-kicker">WEDDING SERVICES</p>
                            <h3>Services for Your Day</h3>
                        </div>
                        <a class="catalog-preview-link" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">View &amp; book <i class="bi bi-arrow-up-right"></i></a>
                    </div>
                    <div class="row g-4 catalog-preview-row">
                        <?php foreach (array_slice($landingServices, 0, 6) as $svc): ?>
                            <div class="col-12 col-sm-6 col-lg-4">
                                <article class="catalog-preview-card rb-reveal">
                                    <div class="catalog-preview-media">
                                        <img loading="lazy" decoding="async"
                                            src="<?= htmlspecialchars($landingResolveImage((string)($svc['image_path'] ?? ''), 'images/services.jpg'), ENT_QUOTES, 'UTF-8') ?>"
                                            alt="<?= htmlspecialchars((string)$svc['name'], ENT_QUOTES, 'UTF-8') ?>">
                                        <span class="catalog-preview-badge"><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string)($svc['category'] ?? 'service'))), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <div class="catalog-preview-body">
                                        <h4><?= htmlspecialchars((string)$svc['name'], ENT_QUOTES, 'UTF-8') ?></h4>
                                        <p><?= htmlspecialchars(mb_strimwidth(trim((string)($svc['description'] ?? 'A premium wedding service for your special day.')), 0, 90, '...'), ENT_QUOTES, 'UTF-8') ?></p>
                                        <div class="catalog-preview-meta">
                                            <span class="catalog-preview-price"><?= htmlspecialchars($landingFormatPrice($svc['price'] ?? 0), ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <div class="catalog-preview-actions">
                                            <a class="catalog-preview-btn primary" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">
                                                <i class="bi bi-calendar-heart" aria-hidden="true"></i> Book Now
                                            </a>
                                            <a class="catalog-preview-btn ghost" href="<?= htmlspecialchars(url('frontend/pages/View_Details.php?id=' . (int)($svc['id'] ?? 0)), ENT_QUOTES, 'UTF-8') ?>">View Details</a>
                                        </div>
                                        <p class="catalog-preview-note">View details is available anytime. Sign in to book.</p>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($landingPackages) && empty($landingServices)): ?>
                    <div class="catalog-preview-empty rb-reveal">
                        <i class="bi bi-stars" aria-hidden="true"></i>
                        <p>Our services and packages are being prepared. Please check back soon.</p>
                        <a class="catalog-preview-btn primary" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">Sign in</a>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- ==========================================
             FEATURES / SERVICES
        =========================================== -->

        <section class="landing-features" id="services">

            <div class="container">

                <div class="section-heading text-center rb-reveal">

                    <span class="section-eyebrow">
                        <?= $landingEscape('isla_eyebrow', 'THE ISLA EXPERIENCE') ?>
                    </span>

                    <h2 class="section-title">

                        <?= $landingEscape('isla_title', 'Thoughtfully Curated.') ?>
                        <span><?= $landingEscape('isla_title_accent', 'Beautifully Celebrated.') ?></span>

                    </h2>

                    <p class="section-description">

                        <?= $landingEscape('isla_description', 'Everything you need to create a celebration that feels uniquely yours.') ?>

                    </p>

                </div>

                <div class="row g-4 landing-feature-row">

                    <!-- FEATURE 1 -->

                    <div class="col-4 col-md-6 col-lg-4">

                        <article
                            class="landing-feature rb-reveal"
                            style="--rb-delay:0s">

                            <div class="feature-image">

                                <img loading="lazy" decoding="async"
                                    src="<?= $landingImage('isla_image_1', 'images/garden_estate1.jpg') ?>"
                                    alt="Elegant tropical beach wedding venue">

                            </div>

                            <div class="feature-content">

                                <span class="feature-number">
                                    01
                                </span>

                                <span class="landing-feature-icon">
                                    ðŸï¸
                                </span>

                                <h3>
                                    Exceptional Venues
                                </h3>

                                <p>

                                    Discover breathtaking island,
                                    beachfront, and garden settings
                                    for your special day.

                                </p>

                            </div>

                        </article>

                    </div>

                    <!-- FEATURE 2 -->

                    <div class="col-4 col-md-6 col-lg-4">

                        <article
                            class="landing-feature rb-reveal"
                            style="--rb-delay:.12s">

                            <div class="feature-image">

                                <img loading="lazy" decoding="async"
                                    src="<?= $landingImage('isla_image_2', 'images/premium_buffet1.jpg') ?>"
                                    alt="Luxury wedding reception table styling">

                            </div>

                            <div class="feature-content">

                                <span class="feature-number">
                                    02
                                </span>

                                <span class="landing-feature-icon">
                                    âœ¨
                                </span>

                                <h3>
                                    Signature Packages
                                </h3>

                                <p>

                                    Explore thoughtfully prepared
                                    wedding collections tailored
                                    to your celebration.

                                </p>

                            </div>

                        </article>

                    </div>

                    <!-- FEATURE 3 -->

                    <div class="col-4 col-md-6 col-lg-4">

                        <article
                            class="landing-feature rb-reveal"
                            style="--rb-delay:.24s">

                            <div class="feature-image">

                                <img loading="lazy" decoding="async"
                                    src="<?= $landingImage('isla_image_3', 'images/on_the_day_coordination1.jpg') ?>"
                                    alt="Wedding planner arranging elegant floral details">

                            </div>

                            <div class="feature-content">

                                <span class="feature-number">
                                    03
                                </span>

                                <span class="landing-feature-icon">
                                    ðŸ’Œ
                                </span>

                                <h3>
                                    Personalized Planning
                                </h3>

                                <p>

                                    Manage your bookings, save
                                    favorites, and coordinate
                                    your wedding in one place.

                                </p>

                            </div>

                        </article>

                    </div>

                </div>

            </div>

        </section>

        <!-- ==========================================
             BRAND STORY
        =========================================== -->

        <section class="landing-story" id="about">

            <div class="container">

                <div class="story-wrapper">

                    <div class="story-image rb-reveal">

                        <img loading="lazy" decoding="async"
                            src="<?= $landingImage('promise_image', 'images/bride_and_groom_outdoors.jpg') ?>"
                            alt="Romantic sunset wedding celebration by the sea">

                    </div>

                    <div class="story-content rb-reveal">

                        <span class="section-eyebrow">
                            <?= $landingEscape('promise_eyebrow', 'OUR PROMISE TO YOU') ?>
                        </span>

                        <h2 class="section-title">

                            <?= $landingEscape('promise_title', 'Your vision.') ?>
                            <span><?= $landingEscape('promise_title_accent', 'Our passion.') ?></span>
                            <?= $landingEscape('promise_title_final', 'One unforgettable day.') ?>

                        </h2>

                        <p>

                            <?= $landingEscape('promise_description', 'From the first inspiration to the final celebration, every detail deserves care. Our goal is to make your wedding journey beautiful, seamless, and memorable.') ?>

                        </p>

                        <a
                            href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>#signup"
                            class="btn btn-gold rb-magnet">

                            Start Your Story

                            <i class="bi bi-arrow-up-right"></i>

                        </a>

                    </div>

                </div>

            </div>

        </section>

        <!-- ==========================================
             FINAL CALL TO ACTION
        =========================================== -->

        <section class="landing-cta-section">

            <div class="container text-center">

                <span class="section-eyebrow">
                    YOUR FOREVER STARTS HERE
                </span>

                <h2>

                    Let's create something

                    <span>
                        beautiful together.
                    </span>

                </h2>

                <p>
                    Your dream island wedding is only the beginning.
                </p>

                <a
                    href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>#signup"
                    class="btn btn-gold btn-lg rb-magnet">

                    Create Your Account

                    <i class="bi bi-arrow-up-right"></i>

                </a>

            </div>

        </section>

    </main>

    <!-- ==========================================
         FOOTER
    =========================================== -->

    <footer class="landing-footer">

        <div class="container">

            <div class="footer-main">

                <a href="index.php" class="logo-section">

                    <img
                        src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> logo" data-electric-logo="true">

                    <span class="logo-text">

                        <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>

                        <small>
                            WEDDING CONCIERGE
                        </small>

                    </span>

                </a>

                <p>

                    Where beautiful beginnings become
                    unforgettable memories.

                </p>

                <div class="footer-links">

                    <a href="#home">Home</a>

                    <a href="#experience">Experience</a>

                    <a href="#services">Services</a>

                    <a href="#about">Our Story</a>
                    <a href="frontend/pages/Book_Now.php">Book Your Dream Wedding</a>
                    <a href="frontend/pages/Services.php#packagesTitle">Explore Wedding Packages</a>
                    <a href="frontend/pages/Services.php">View Our Services</a>
                    <a href="frontend/pages/Contact_Us.php">Contact Us</a>
                    <a href="frontend/pages/Booking_Information.php#booking-title">Booking Terms</a>
                    <a href="frontend/pages/Booking_Information.php#privacy-title">Privacy Policy</a>

                    <a href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">
                        Log In
                    </a>

                </div>

            </div>

            <div class="footer-bottom">

                <p>

                    &copy;
                    <?= htmlspecialchars((string) $year, ENT_QUOTES, 'UTF-8') ?>

                    <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Wedding Planner.
                    All rights reserved.

                </p>

                <span>

                    MADE WITH LOVE

                    <i class="bi bi-heart-fill"></i>

                </span>

            </div>

        </div>

    </footer>

    <!-- BACK TO TOP -->

    <button
        class="back-to-top"
        id="backToTop"
        type="button"
        aria-label="Back to top"
        title="Back to top">

        <i class="bi bi-arrow-up" aria-hidden="true"></i>

    </button>

    <!-- ==========================================
         SCRIPTS
    =========================================== -->

    <!-- JQUERY FIRST -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- BOOTSTRAP AFTER JQUERY -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- LANDING PAGE JAVASCRIPT -->
    <script src="frontend/js/Index.js?v=20261210-gallery-db-carousel"></script>
    <?php app_analytics_controls('homepage_visit'); ?>
</body>
</html>
