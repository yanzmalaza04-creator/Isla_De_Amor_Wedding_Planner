<?php

declare(strict_types=1);

/* ============================================================
   ISLA DE AMOR - Services.php
   Same markup, classes, ids and design as Services.html.
   The package cards and service cards are now rendered from
   MySQL so admin changes appear here automatically.
============================================================ */

require_once dirname(__DIR__, 2) . '/config/session.php';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once dirname(__DIR__, 2) . '/api/database.php';

function servicesEscape(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function servicesPrice(mixed $value): string
{
    $amount = (float)$value;
    $decimals = ($amount === floor($amount)) ? 0 : 2;
    return '₱' . number_format($amount, $decimals);
}

$catalogPackages = [];
$catalogServices = [];
$catalogCategoryLabels = [];
$catalogError = false;
$servicesContent = [
    'services_hero_image' => 'images/services.jpg',
    'freebies_eyebrow' => 'A LITTLE SOMETHING EXTRA',
    'freebies_title' => 'Exclusive Wedding Freebies',
    'freebies_description' => 'Complimentary extras included with selected published services.',
    'featured_eyebrow' => 'CURATED WITH LOVE',
    'featured_title' => 'Beautiful Moments Begin Here',
    'featured_description' => 'Our featured services, handpicked by the Isla De Amor team.',
];
try {
    $contentStmt = islaDatabase()->query('SELECT content_key, content_value FROM homepage_content');
    foreach ($contentStmt->fetchAll() as $contentRow) {
        if (array_key_exists($contentRow['content_key'], $servicesContent)) {
            $servicesContent[$contentRow['content_key']] = (string)$contentRow['content_value'];
        }
    }
} catch (Throwable $contentError) {
    error_log('Isla De Amor services content notice: ' . $contentError->getMessage());
}
$servicesHeroPath = trim((string)$servicesContent['services_hero_image']);
$servicesHeroImage = preg_match('#\Auploads/gallery/homepage-[a-z0-9_-]+-[a-f0-9]{24}\.(?:png|jpg|webp)\z#i', $servicesHeroPath)
    && is_file(app_path($servicesHeroPath))
        ? url($servicesHeroPath)
        : url('images/services.jpg');


try {
    $pdo = islaDatabase();

    $packageRows = $pdo->query(
        "SELECT p.id, p.package_code, p.name, p.description, p.price, p.image_path, p.inclusions, p.is_featured, p.sort_order,
                COALESCE(
                    (SELECT s.is_available FROM services s
                     WHERE s.service_key = CONCAT('pkg-', p.package_code)
                       AND s.category = 'packages' AND s.status = 'published'
                     ORDER BY s.id LIMIT 1),
                    (SELECT s.is_available FROM services s
                     WHERE s.service_key = p.package_code
                       AND s.category = 'packages' AND s.status = 'published'
                     ORDER BY s.id LIMIT 1),
                    p.is_active
                ) AS is_available
         FROM packages p
         WHERE p.is_active = 1
            OR EXISTS (SELECT 1 FROM services s
                       WHERE s.service_key = CONCAT('pkg-', p.package_code)
                         AND s.category = 'packages' AND s.status = 'published')
            OR EXISTS (SELECT 1 FROM services s
                       WHERE s.service_key = p.package_code
                         AND s.category = 'packages' AND s.status = 'published')
         ORDER BY sort_order, id"
    )->fetchAll();

    foreach ($packageRows as $row) {
        $inclusions = json_decode((string)($row['inclusions'] ?? ''), true);
        if (!is_array($inclusions)) {
            $inclusions = [];
        }
        $catalogPackages[] = [
            'id'          => (int)$row['id'],
            'code'        => (string)$row['package_code'],
            'name'        => (string)$row['name'],
            'description' => (string)($row['description'] ?? ''),
            'price'       => (float)$row['price'],
            'image'       => (string)($row['image_path'] ?? ''),
            'inclusions'  => $inclusions,
            'featured'    => (int)$row['is_featured'] === 1,
            'is_available' => (int)$row['is_available'] === 1,
        ];
    }

    $serviceRows = $pdo->query(
        "        SELECT id, service_key, name, category, description, price, image_path, is_available,
                gallery_images, freebies, icon, extra_data
         FROM services
        WHERE status = 'published'
         ORDER BY sort_order, id"
    )->fetchAll();

    $catalogCategoryLabels = catalogCategoryLabels($serviceRows);
    foreach ($serviceRows as $row) {
        $extra = json_decode((string)($row['extra_data'] ?? ''), true);
        if (!is_array($extra)) {
            $extra = [];
        }
        $catalogServices[] = [
            'id'          => (int)$row['id'],
            'key'         => (string)($row['service_key'] ?? $row['id']),
            'name'        => (string)$row['name'],
            'category'    => in_array((string)$row['category'], ['add_ons', 'additional_services'], true) ? 'services' : ((string)$row['service_key'] === 'honeymoon_resort' && (string)$row['category'] === 'services' ? 'honeymoon_experience' : (in_array((string)$row['service_key'], ['fireworks', 'sky_lanterns', 'violin_perf'], true) && (string)$row['category'] === 'services' ? 'romantic_extras' : (string)$row['category'])),
            'description' => (string)($row['description'] ?? ''),
            'price'       => (float)$row['price'],
            'is_available' => (int)$row['is_available'] === 1,
            'image'       => (string)($row['image_path'] ?? ''),
            'images'      => json_decode((string)($row['gallery_images'] ?? ''), true) ?: [],
            'freebies'    => (static function ($value): array {
                $decoded = json_decode((string)$value, true);
                if (is_array($decoded)) return array_values(array_filter(array_map('strval', $decoded)));
                return array_values(array_filter(array_map('trim', preg_split('/[,\\r\\n|]+/', (string)$value) ?: [])));
            })($row['freebies'] ?? ''),
            'inclusions'  => is_array($extra['inclusions'] ?? null) ? $extra['inclusions'] : [],
            'featured'    => !empty($extra['featured']),
            'icon'        => (string)($row['icon'] ?? ''),
            'badge'       => (string)($extra['badge'] ?? ''),
            'alt'         => (string)($extra['alt'] ?? ''),
        ];
    }
} catch (Throwable $error) {
    error_log('Isla De Amor services catalog error: ' . $error->getMessage());
    $catalogError = true;
}


/* Shared homepage statistics: use the exact same homepage_content records
   edited by Admin > Settings and displayed on Home_page.php. */
$servicesStats = [
    'stat_weddings' => '500',
    'stat_satisfaction' => '98',
    'stat_venues' => '100',
    'stat_packages' => '4',
];
try {
    $statsPdo = islaDatabase();
    $statsStmt = $statsPdo->prepare(
        'SELECT content_key, content_value FROM homepage_content
         WHERE content_key IN (?, ?, ?, ?)'
    );
    $statsStmt->execute([
        'stat_weddings',
        'stat_satisfaction',
        'stat_venues',
        'stat_packages'
    ]);
    foreach ($statsStmt->fetchAll() as $statRow) {
        $servicesStats[$statRow['content_key']] = (string)$statRow['content_value'];
    }
} catch (Throwable $statsError) {
    error_log('Isla De Amor services statistics error: ' . $statsError->getMessage());
}

function servicesStatValue(array $stats, string $key, string $suffix = ''): string
{
    $value = trim((string)($stats[$key] ?? ''));
    if ($value === '') {
        $value = '0';
    }
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . $suffix;
}

$servicesByCategory = [];
foreach ($catalogServices as $service) {
    $servicesByCategory[$service['category']][] = $service;
}

/* Presentation map for the four original packages. New packages added in the
   admin panel fall back to a neutral card class and an auto label, so the
   design stays consistent without hardcoding content. */
$packagePresentation = [
    'ocean_breeze'    => ['class' => 'ocean-package',   'label' => 'SIMPLE &amp; BEAUTIFUL'],
    'silver_elegance' => ['class' => 'silver-package',  'label' => 'ELEGANT CELEBRATION'],
    'golden_romance'  => ['class' => 'gold-package',    'label' => 'PREMIUM WEDDING EXPERIENCE'],
    'diamond_forever' => ['class' => 'diamond-package', 'label' => 'ULTIMATE LUXURY'],
];

$serviceFallbackImage = [
    'venues'   => 'images/garden_estate.jpg',
    'gowns'    => 'images/classic_bridal_gown.jpg',
    'suits'    => 'images/classic_black_suit.jpg',
    'food'     => 'images/premium_buffet.jpg',
    'services' => 'images/services.jpg',
    'honeymoon_experience' => 'images/services.jpg',
    'romantic_extras' => 'images/services.jpg',
    'packages' => 'images/beach_bless_wedding.jpg',
];

function servicesImage(string $path, string $category, array $fallbacks): string
{
    $path = str_replace('\\', '/', ltrim(trim($path), '/'));
    // DB paths are always project-root-relative (images/... or uploads/...).
    if (
        $path !== '' && !preg_match('#^[a-z][a-z0-9+.-]*://#i', $path)
        && !in_array('..', explode('/', $path), true)
        && is_file(app_path($path))
    ) {
        return url($path);
    }

    $fallback = $fallbacks[$category] ?? $fallbacks['services'];
    return is_file(app_path($fallback)) ? url($fallback) : url('images/hero/placeholder.svg');
}

function servicesRenderCard(array $service, array $fallbacks): void
{
    $category = (string)($service['category'] ?? 'services');
    $image = servicesImage((string)($service['image'] ?? ''), $category, $fallbacks);
    $name = (string)($service['name'] ?? 'Wedding service');
    $description = (string)($service['description'] ?? '');
?>
    <article class="card catalog-extra-card" id="service-<?= (int)($service['id'] ?? 0) ?>"
        data-service="<?= servicesEscape($service['key'] ?? $service['id'] ?? '') ?>"
        data-price="<?= servicesEscape((string)($service['price'] ?? 0)) ?>">
        <div class="image-wrapper">
            <?php if (!empty($service['badge'])): ?>
                <span class="service-badge"><?= servicesEscape($service['badge']) ?></span>
            <?php endif; ?>
            <button class="favorite-btn" type="button"
                aria-label="Add <?= servicesEscape($name) ?> to favorites" aria-pressed="false">
                <i class="fas fa-heart" aria-hidden="true"></i>
            </button>
            <img src="<?= servicesEscape($image) ?>"
                alt="<?= servicesEscape($service['alt'] ?: $name) ?>" loading="lazy">
        </div>
        <div class="card-body">
            <h3><?= servicesEscape($name) ?></h3>
            <p><?= servicesEscape($description) ?></p>
            <span class="price"><?= servicesPrice($service['price'] ?? 0) ?></span>
            <?php if (!empty($service['freebies'])): ?>
                <div class="service-freebies"><strong><i class="fas fa-gift" aria-hidden="true"></i> Freebies:</strong>
                    <ul><?php foreach ($service['freebies'] as $freebie): ?><li><?= servicesEscape($freebie) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
            <div class="card-actions">
                <a class="btn-secondary" href="View_Details.php?id=<?= (int)($service['id'] ?? 0) ?>">View Details</a>
                <?php if (!empty($service['is_available'])): ?>
                    <a class="btn-primary" href="Book_Now.php?service=<?= (int)($service['id'] ?? 0) ?>">Book Now</a>
                <?php else: ?>
                    <span class="btn-primary service-unavailable" aria-disabled="true">Not available</span>
                <?php endif; ?>
            </div>
        </div>
    </article>
<?php
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">


    <meta name="theme-color" content="#fffaf7">

    <?php app_public_meta('Wedding Packages & Services', 'Explore island wedding packages, bridal gowns, venues, catering and photography for your Siargao celebration.', 'frontend/pages/Services.php'); ?>

    <!-- Bootstrap 5 CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap"
        rel="stylesheet">

    <!-- Font Awesome -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Original Isla De Amor CSS: preserve custom design -->
    <link rel="stylesheet" href="../css/Services.css?v=20261212-package-availability">
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
    <script src="../js/delete-confirm.js?v=20261205-site-dialogs"></script>
</head>

<body>

    <!-- ================================================
         ANIMATED BACKGROUND
    ================================================= -->

    <div class="ghost-fibers-background" aria-hidden="true">
        <div class="fiber fiber-one"></div>
        <div class="fiber fiber-two"></div>
        <div class="fiber fiber-three"></div>
        <div class="fiber fiber-four"></div>
        <div class="fiber fiber-five"></div>
        <div class="fiber fiber-six"></div>
        <div class="fiber fiber-seven"></div>
        <div class="fiber fiber-eight"></div>
        <div class="fiber-glow"></div>
    </div>

    <!-- ================================================
         NAVIGATION BAR
    ================================================= -->

    <nav class="navbar" aria-label="Main navigation">

        <!-- BRAND -->
        <a href="../../index.php"
            class="logo-section"
            aria-label="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> home">

            <img
                src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> logo" data-electric-logo="true">

            <span class="logo-text"><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span>
        </a>

        <!-- NAVIGATION LINKS -->
        <div class="nav-links">

            <a href="../../index.php">Home</a>

            <a href="Services.php"
                class="active"
                aria-current="page">
                Services
            </a>

            <a href="Contact_Us.php">Contact</a>

            <a href="Book_Now.php" class="btn-booknow">
                <i class="fa-regular fa-calendar-check"
                    aria-hidden="true"></i>
                Book Now
            </a>

        </div>

        <!-- SEARCH, THEME AND ACCOUNT -->
        <div class="nav-right-section">

            <div class="nav-tools">

                <button
                    type="button"
                    class="nav-icon-btn"
                    id="searchToggle"
                    aria-label="Open search"
                    aria-expanded="false"
                    aria-controls="floatingSearchPanel">

                    <i class="fas fa-search" aria-hidden="true"></i>
                </button>

                <button
                    type="button"
                    class="nav-icon-btn theme-toggle"
                    id="themeToggle"
                    aria-label="Switch theme"
                    aria-pressed="false">

                    <span id="themeIcon" aria-hidden="true">☾</span>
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

    <!-- ================================================
         FLOATING SEARCH PANEL
         Positioned below the navbar
    ================================================= -->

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
                name="search"
                placeholder="Search venues, gowns, catering..."
                autocomplete="off">

            <button
                type="button"
                id="searchBtn"
                aria-label="Search services">

                <i class="fa-solid fa-magnifying-glass"
                    aria-hidden="true"></i>
            </button>

        </div>

        <p id="searchResultMessage" aria-live="polite"></p>

    </section>

    <!-- ================================================
         SERVICES HERO
    ================================================= -->

    <header class="services-hero" style="--page-hero-image: url('<?= servicesEscape($servicesHeroImage) ?>')">

        <div class="hero-overlay" aria-hidden="true"></div>

        <div class="hero-content">

            <span class="eyebrow">
                <i class="fas fa-heart" aria-hidden="true"></i>
                YOUR DREAM WEDDING STARTS HERE
            </span>

            <h1>
                Exceptional Wedding
                <span>Experiences</span>
            </h1>

            <p class="hero-copy">
                Celebrate your love in paradise. Discover beautifully
                curated wedding packages, breathtaking island venues,
                elegant bridal gowns, groom suits, and unforgettable
                dining experiences.
            </p>

            <div class="hero-actions">

                <a href="#weddingPackages" class="btn-primary">
                    Explore Packages
                    <i class="fas fa-arrow-right"
                        aria-hidden="true"></i>
                </a>

                <a href="Contact_Us.php" class="btn-secondary">
                    Contact Our Team
                </a>

            </div>

            <div class="hero-decoration" aria-label="Luxury, romance, forever">
                <span>Luxury</span>
                <i class="fas fa-heart" aria-hidden="true"></i>
                <span>Romance</span>
                <i class="fas fa-heart" aria-hidden="true"></i>
                <span>Forever</span>
            </div>

        </div>

    </header>

    <!-- ================================================
         MAIN CONTENT
    ================================================= -->

    <main class="services-shell">

        <!-- STATISTICS -->

        <section class="stats-section"
            aria-label="Our wedding services statistics">

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-ring" aria-hidden="true"></i>
                </div>
                <h3><?= servicesStatValue($servicesStats, 'stat_weddings', '+') ?></h3>
                <p>Weddings Celebrated</p>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-heart" aria-hidden="true"></i>
                </div>
                <h3><?= servicesStatValue($servicesStats, 'stat_satisfaction', '%') ?></h3>
                <p>Client Satisfaction</p>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-umbrella-beach"
                        aria-hidden="true"></i>
                </div>
                <h3><?= servicesStatValue($servicesStats, 'stat_venues', '+') ?></h3>
                <p>Luxury Venues</p>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-gem" aria-hidden="true"></i>
                </div>
                <h3><?= servicesStatValue($servicesStats, 'stat_packages') ?></h3>
                <p>Exclusive Packages</p>
            </div>

        </section>


        <!-- =========================================================
     ISLA DE AMOR — FOUR WEDDING PACKAGES
     Matched with Book_Now.php
     Includes Children's Wedding Attire
========================================================= -->

        <section
            class="package-section"
            id="weddingPackages"
            aria-labelledby="packagesTitle">

            <!-- SECTION HEADING -->
            <div class="section-heading">

                <span class="section-eyebrow">
                    OUR EXCLUSIVE COLLECTION
                </span>

                <h2 class="section-title" id="packagesTitle">
                    Wedding Packages
                    <span>Made With Love</span>
                </h2>

                <p class="section-subtitle">
                    Every love story deserves a beautiful beginning.
                    Choose your perfect wedding experience, complete with
                    elegant styling, wedding coordination, and adorable
                    outfits for your little wedding entourage.
                </p>

            </div>

            <!-- FOUR PACKAGE CARDS -->
            <div class="package-container">

                <?php if ($catalogError): ?>
                    <p class="catalog-message" role="status">Wedding packages are temporarily unavailable. Please try again later.</p>
                <?php elseif (!$catalogPackages): ?>
                    <p class="catalog-message">No published wedding packages are available right now.</p>
                <?php else: ?>
                    <?php foreach ($catalogPackages as $index => $package):
                        $presentation = $packagePresentation[$package['code']] ?? [
                            'class' => 'ocean-package',
                            'label' => strtoupper(servicesEscape($package['name'])),
                        ];
                        $cardClass = 'package-card ' . $presentation['class'] . ($package['featured'] ? ' featured-package' : '');
                        $packageImage = servicesImage($package['image'], 'packages', $serviceFallbackImage);
                    ?>
                        <article
                            class="<?= servicesEscape($cardClass) ?>"
                            data-package="<?= servicesEscape($package['code']) ?>"
                            data-booking-package="<?= servicesEscape($package['name']) ?>"
                            data-price="<?= servicesEscape((string)(int)$package['price']) ?>">

                            <div class="package-image">

                                <?php if (empty($package['is_available'])): ?>
                                    <span class="service-availability-badge">Not available</span>
                                <?php endif; ?>

                                <img
                                    src="<?= servicesEscape($packageImage) ?>"
                                    alt="<?= servicesEscape($package['name']) ?> wedding package"
                                    loading="lazy">

                                <span class="package-number"><?= str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) ?></span>

                            </div>

                            <div class="package-content">

                                <span class="package-label">
                                    <?= $presentation['label'] ?>
                                </span>

                                <h3><?= servicesEscape($package['name']) ?></h3>

                                <p class="package-description">
                                    <?= servicesEscape($package['description']) ?>
                                </p>

                                <div class="package-price">
                                    <span>Starting at</span>
                                    <h2><?= servicesPrice($package['price']) ?></h2>
                                </div>

                                <div class="package-divider"></div>

                                <h4>Package Includes</h4>

                                <ul class="package-features">
                                    <?php foreach ($package['inclusions'] as $inclusion): ?>
                                        <li>
                                            <i class="fas fa-check-circle" aria-hidden="true"></i>
                                            <?= servicesEscape($inclusion) ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>

                                <div class="package-footer">
                                    <a
                                        href="View_Details.php?package=<?= rawurlencode($package['code']) ?>"
                                        class="package-btn package-details-btn">
                                        View Details
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                    </a>
                                    <?php if (!empty($package['is_available'])): ?>
                                        <a
                                            href="Book_Now.php?package=<?= rawurlencode($package['name']) ?>"
                                            class="package-btn"
                                            aria-label="Choose <?= servicesEscape($package['name']) ?> wedding package for <?= servicesEscape((string)(int)$package['price']) ?> pesos">

                                            Choose <?= servicesEscape($package['name']) ?>

                                            <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="package-btn service-unavailable" aria-disabled="true">Not available</span>
                                    <?php endif; ?>
                                </div>

                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>

            </div>

            <!-- CHILDREN'S ATTIRE NOTE -->
            <p class="package-note">
                <i class="fas fa-info-circle" aria-hidden="true"></i>

                Children's attire includes outfits for 5 girls and 5 boys
                in each package. Sizes, colors, shoe availability, rental
                or purchase options, and final outfit selections are subject
                to confirmation. Package prices are starting rates and may
                vary depending on guest count, venue availability, and
                customization.
            </p>

        </section>


        <!-- ============================================
             WEDDING VENUES
        ============================================= -->

        <section class="service-section" id="venues" data-category="venues">

            <div class="section-heading">
                <span class="section-eyebrow">BEAUTIFUL DESTINATIONS</span>
                <h2 class="section-title">Wedding Venues</h2>
                <p class="section-subtitle">
                    Discover breathtaking places where your forever begins.
                </p>
            </div>

            <div class="card-container">

                <?php if ($catalogError): ?>
                    <p class="catalog-message" role="status">Services are temporarily unavailable. Please try again later.</p>
                <?php elseif (empty($servicesByCategory['venues'])): ?>
                    <p class="catalog-message">No published services in this collection right now.</p>
                <?php else: ?>
                    <?php foreach ($servicesByCategory['venues'] as $service):
                        $serviceImage = servicesImage($service['image'], 'venues', $serviceFallbackImage);
                        $serviceAlt = $service['alt'] !== '' ? $service['alt'] : $service['name'];
                    ?>
                        <article class="card" id="service-<?= (int)$service['id'] ?>"
                            data-service="<?= servicesEscape($service['key']) ?>"
                            data-price="<?= servicesEscape((string)(int)$service['price']) ?>">

                            <div class="image-wrapper">
                                <?php if (empty($service['is_available'])): ?>
                                    <span class="service-availability-badge">Not available</span>
                                <?php endif; ?>
                                <?php if ($service['badge'] !== ''): ?>
                                    <span class="service-badge"><?= servicesEscape($service['badge']) ?></span>
                                <?php endif; ?>

                                <button class="favorite-btn"
                                    type="button"
                                    aria-label="Add <?= servicesEscape($service['name']) ?> to favorites"
                                    aria-pressed="false">
                                    <i class="fas fa-heart" aria-hidden="true"></i>
                                </button>

                                <img
                                    src="<?= servicesEscape($serviceImage) ?>"
                                    alt="<?= servicesEscape($serviceAlt) ?>"
                                    loading="lazy">
                            </div>

                            <div class="card-body">
                                <h3><?= servicesEscape($service['name']) ?></h3>
                                <p><?= servicesEscape($service['description']) ?></p>
                                <span class="price"><?= servicesPrice($service['price']) ?></span>

                                <div class="card-actions">
                                    <a href="View_Details.php?id=<?= (int)$service['id'] ?>"
                                        class="btn-secondary">View Details</a>
                                    <?php if (!empty($service['is_available'])): ?>
                                        <a href="Book_Now.php?service=<?= (int)$service['id'] ?>"
                                            class="btn-primary">Book Now</a>
                                    <?php else: ?>
                                        <span class="btn-primary service-unavailable" aria-disabled="true">Not available</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>

            </div>
        </section>

        <!-- ============================================
             BRIDAL GOWNS
        ============================================= -->

        <section class="service-section" id="gowns" data-category="gowns">

            <div class="section-heading">
                <span class="section-eyebrow">FOR YOUR SPECIAL DAY</span>
                <h2 class="section-title">Bridal Gown Collection</h2>
                <p class="section-subtitle">
                    Beautiful gowns designed to make every bride feel
                    confident, radiant, and unforgettable.
                </p>
            </div>

            <div class="card-container">

                <?php if ($catalogError): ?>
                    <p class="catalog-message" role="status">Services are temporarily unavailable. Please try again later.</p>
                <?php elseif (empty($servicesByCategory['gowns'])): ?>
                    <p class="catalog-message">No published services in this collection right now.</p>
                <?php else: ?>
                    <?php foreach ($servicesByCategory['gowns'] as $service):
                        $serviceImage = servicesImage($service['image'], 'gowns', $serviceFallbackImage);
                        $serviceAlt = $service['alt'] !== '' ? $service['alt'] : $service['name'];
                    ?>
                        <article class="card" id="service-<?= (int)$service['id'] ?>"
                            data-service="<?= servicesEscape($service['key']) ?>"
                            data-price="<?= servicesEscape((string)(int)$service['price']) ?>">

                            <div class="image-wrapper">
                                <?php if (empty($service['is_available'])): ?>
                                    <span class="service-availability-badge">Not available</span>
                                <?php endif; ?>
                                <?php if ($service['badge'] !== ''): ?>
                                    <span class="service-badge"><?= servicesEscape($service['badge']) ?></span>
                                <?php endif; ?>

                                <button class="favorite-btn"
                                    type="button"
                                    aria-label="Add <?= servicesEscape($service['name']) ?> to favorites"
                                    aria-pressed="false">
                                    <i class="fas fa-heart" aria-hidden="true"></i>
                                </button>

                                <img
                                    src="<?= servicesEscape($serviceImage) ?>"
                                    alt="<?= servicesEscape($serviceAlt) ?>"
                                    loading="lazy">
                            </div>

                            <div class="card-body">
                                <h3><?= servicesEscape($service['name']) ?></h3>
                                <p><?= servicesEscape($service['description']) ?></p>
                                <span class="price"><?= servicesPrice($service['price']) ?></span>

                                <div class="card-actions">
                                    <a href="View_Details.php?id=<?= (int)$service['id'] ?>"
                                        class="btn-secondary">View Details</a>
                                    <?php if (!empty($service['is_available'])): ?>
                                        <a href="Book_Now.php?service=<?= (int)$service['id'] ?>"
                                            class="btn-primary">Book Now</a>
                                    <?php else: ?>
                                        <span class="btn-primary service-unavailable" aria-disabled="true">Not available</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>

            </div>
        </section>

        <!-- ============================================
             GROOM SUITS
        ============================================= -->

        <section class="service-section" id="groom" data-category="suits">

            <div class="section-heading">
                <span class="section-eyebrow">THE PERFECT LOOK</span>
                <h2 class="section-title">Groom Suit Collection</h2>
                <p class="section-subtitle">
                    Sophisticated and modern styles for the groom
                    on his unforgettable wedding day.
                </p>
            </div>

            <div class="card-container">

                <?php if ($catalogError): ?>
                    <p class="catalog-message" role="status">Services are temporarily unavailable. Please try again later.</p>
                <?php elseif (empty($servicesByCategory['suits'])): ?>
                    <p class="catalog-message">No published services in this collection right now.</p>
                <?php else: ?>
                    <?php foreach ($servicesByCategory['suits'] as $service):
                        $serviceImage = servicesImage($service['image'], 'suits', $serviceFallbackImage);
                        $serviceAlt = $service['alt'] !== '' ? $service['alt'] : $service['name'];
                    ?>
                        <article class="card" id="service-<?= (int)$service['id'] ?>"
                            data-service="<?= servicesEscape($service['key']) ?>"
                            data-price="<?= servicesEscape((string)(int)$service['price']) ?>">

                            <div class="image-wrapper">
                                <?php if (empty($service['is_available'])): ?>
                                    <span class="service-availability-badge">Not available</span>
                                <?php endif; ?>
                                <?php if ($service['badge'] !== ''): ?>
                                    <span class="service-badge"><?= servicesEscape($service['badge']) ?></span>
                                <?php endif; ?>

                                <button class="favorite-btn"
                                    type="button"
                                    aria-label="Add <?= servicesEscape($service['name']) ?> to favorites"
                                    aria-pressed="false">
                                    <i class="fas fa-heart" aria-hidden="true"></i>
                                </button>

                                <img
                                    src="<?= servicesEscape($serviceImage) ?>"
                                    alt="<?= servicesEscape($serviceAlt) ?>"
                                    loading="lazy">
                            </div>

                            <div class="card-body">
                                <h3><?= servicesEscape($service['name']) ?></h3>
                                <p><?= servicesEscape($service['description']) ?></p>
                                <span class="price"><?= servicesPrice($service['price']) ?></span>

                                <div class="card-actions">
                                    <a href="View_Details.php?id=<?= (int)$service['id'] ?>"
                                        class="btn-secondary">View Details</a>
                                    <?php if (!empty($service['is_available'])): ?>
                                        <a href="Book_Now.php?service=<?= (int)$service['id'] ?>"
                                            class="btn-primary">Book Now</a>
                                    <?php else: ?>
                                        <span class="btn-primary service-unavailable" aria-disabled="true">Not available</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>

            </div>
        </section>

        <!-- ============================================
             CATERING
        ============================================= -->

        <section class="service-section" id="food" data-category="food">

            <div class="section-heading">
                <span class="section-eyebrow">A FEAST TO REMEMBER</span>
                <h2 class="section-title">Wedding Food Packages</h2>
                <p class="section-subtitle">
                    Delicious selections and beautifully presented
                    meals for a memorable wedding celebration.
                </p>
            </div>

            <div class="card-container">

                <?php if ($catalogError): ?>
                    <p class="catalog-message" role="status">Services are temporarily unavailable. Please try again later.</p>
                <?php elseif (empty($servicesByCategory['food'])): ?>
                    <p class="catalog-message">No published services in this collection right now.</p>
                <?php else: ?>
                    <?php foreach ($servicesByCategory['food'] as $service):
                        $serviceImage = servicesImage($service['image'], 'food', $serviceFallbackImage);
                        $serviceAlt = $service['alt'] !== '' ? $service['alt'] : $service['name'];
                    ?>
                        <article class="card" id="service-<?= (int)$service['id'] ?>"
                            data-service="<?= servicesEscape($service['key']) ?>"
                            data-price="<?= servicesEscape((string)(int)$service['price']) ?>">

                            <div class="image-wrapper">
                                <?php if (empty($service['is_available'])): ?>
                                    <span class="service-availability-badge">Not available</span>
                                <?php endif; ?>
                                <?php if ($service['badge'] !== ''): ?>
                                    <span class="service-badge"><?= servicesEscape($service['badge']) ?></span>
                                <?php endif; ?>

                                <button class="favorite-btn"
                                    type="button"
                                    aria-label="Add <?= servicesEscape($service['name']) ?> to favorites"
                                    aria-pressed="false">
                                    <i class="fas fa-heart" aria-hidden="true"></i>
                                </button>

                                <img
                                    src="<?= servicesEscape($serviceImage) ?>"
                                    alt="<?= servicesEscape($serviceAlt) ?>"
                                    loading="lazy">
                            </div>

                            <div class="card-body">
                                <h3><?= servicesEscape($service['name']) ?></h3>
                                <p><?= servicesEscape($service['description']) ?></p>
                                <span class="price"><?= servicesPrice($service['price']) ?></span>

                                <div class="card-actions">
                                    <a href="View_Details.php?id=<?= (int)$service['id'] ?>"
                                        class="btn-secondary">View Details</a>
                                    <?php if (!empty($service['is_available'])): ?>
                                        <a href="Book_Now.php?service=<?= (int)$service['id'] ?>"
                                            class="btn-primary">Book Now</a>
                                    <?php else: ?>
                                        <span class="btn-primary service-unavailable" aria-disabled="true">Not available</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>

            </div>
        </section>

        <!-- DATABASE-DRIVEN WEDDING SERVICE COLLECTIONS -->
        <?php
        $additionalWeddingServices = array_values(array_filter($catalogServices, static fn($item) => $item['category'] === 'services'));
        $honeymoonServices = $servicesByCategory['honeymoon_experience'] ?? [];
        $romanticExtraServices = $servicesByCategory['romantic_extras'] ?? [];
        $featuredServices = array_values(array_filter($catalogServices, static fn($item) => !empty($item['featured'])));
        $freebieServices = array_values(array_filter($catalogServices, static fn($item) => !empty($item['freebies'])));
        ?>

        <section class="extra-services-section catalog-collection" id="additional-wedding-services" data-category="additional_services">
            <div class="section-heading"><span class="section-eyebrow">EVERY DETAIL MATTERS</span>
                <h2 class="section-title">Additional Wedding Services</h2>
                <p class="section-subtitle">Thoughtful services to complete your celebration.</p>
            </div>
            <div class="extra-services-grid catalog-collection-grid">
                <?php if ($catalogError): ?><p class="catalog-message" role="status">Services are temporarily unavailable. Please try again later.</p>
                <?php elseif (!$additionalWeddingServices): ?><p class="catalog-message">No additional wedding services are published right now.</p>
                    <?php else: ?><?php foreach ($additionalWeddingServices as $service) servicesRenderCard($service, $serviceFallbackImage); ?><?php endif; ?>
            </div>
        </section>

        <section class="extra-services-section catalog-collection" id="honeymoon-experience" data-category="honeymoon_experience">
            <div class="section-heading"><span class="section-eyebrow">A ROMANTIC ESCAPE</span>
                <h2 class="section-title">Honeymoon Experience</h2>
                <p class="section-subtitle">Beautiful experiences for the beginning of your forever.</p>
            </div>
            <div class="extra-services-grid catalog-collection-grid">
                <?php if ($catalogError): ?><p class="catalog-message" role="status">Services are temporarily unavailable. Please try again later.</p>
                <?php elseif (!$honeymoonServices): ?><p class="catalog-message">No honeymoon experiences are published right now.</p>
                    <?php else: ?><?php foreach ($honeymoonServices as $service) servicesRenderCard($service, $serviceFallbackImage); ?><?php endif; ?>
            </div>
        </section>

        <section class="extra-services-section catalog-collection" id="special-romantic-extras" data-category="romantic_extras">
            <div class="section-heading"><span class="section-eyebrow">LITTLE TOUCHES, BIG MEMORIES</span>
                <h2 class="section-title">Special Romantic Extras</h2>
                <p class="section-subtitle">Personal touches that make your day unforgettable.</p>
            </div>
            <div class="extra-services-grid catalog-collection-grid">
                <?php if ($catalogError): ?><p class="catalog-message" role="status">Services are temporarily unavailable. Please try again later.</p>
                <?php elseif (!$romanticExtraServices): ?><p class="catalog-message">No romantic extras are published right now.</p>
                    <?php else: ?><?php foreach ($romanticExtraServices as $service) servicesRenderCard($service, $serviceFallbackImage); ?><?php endif; ?>
            </div>
        </section>

        <?php
        $reservedServiceCategories = ['venues', 'gowns', 'suits', 'food', 'packages', 'services', 'add_ons', 'additional_services', 'honeymoon_experience', 'romantic_extras'];
        foreach ($servicesByCategory as $customCategoryKey => $customCategoryItems):
            if (in_array($customCategoryKey, $reservedServiceCategories, true)) continue;
            $customCategoryTitle = $catalogCategoryLabels[$customCategoryKey] ?? ucwords(str_replace(['_', '-'], ' ', $customCategoryKey));
            $customCategoryId = 'catalog-' . preg_replace('/[^a-z0-9-]+/', '-', strtolower($customCategoryKey));
        ?>
            <section class="extra-services-section catalog-collection" id="<?= servicesEscape($customCategoryId) ?>" data-category="<?= servicesEscape($customCategoryKey) ?>">
                <div class="section-heading"><span class="section-eyebrow">MORE WAYS TO PERSONALIZE</span>
                    <h2 class="section-title"><?= servicesEscape($customCategoryTitle) ?></h2>
                    <p class="section-subtitle">Explore our <?= servicesEscape(strtolower($customCategoryTitle)) ?> collection.</p>
                </div>
                <div class="extra-services-grid catalog-collection-grid">
                    <?php foreach ($customCategoryItems as $service) servicesRenderCard($service, $serviceFallbackImage); ?>
                </div>
            </section>
        <?php endforeach; ?>

        <section class="extra-services-section catalog-collection" id="exclusive-wedding-freebies" data-category="freebies">
            <div class="section-heading"><span class="section-eyebrow"><?= servicesEscape($servicesContent['freebies_eyebrow']) ?></span>
                <h2 class="section-title"><?= servicesEscape($servicesContent['freebies_title']) ?></h2>
                <p class="section-subtitle"><?= servicesEscape($servicesContent['freebies_description']) ?></p>
            </div>
            <div class="extra-services-grid catalog-collection-grid freebies-grid">
                <?php if ($catalogError): ?><p class="catalog-message" role="status">Services are temporarily unavailable. Please try again later.</p>
                <?php elseif (!$freebieServices): ?><p class="catalog-message">Exclusive freebies will appear here when available.</p>
                <?php else: ?>
                    <?php foreach ($freebieServices as $service): ?>
                        <article class="extra-service-card freebie-card"><i class="fas fa-gift" aria-hidden="true"></i>
                            <h3><?= servicesEscape($service['name']) ?></h3>
                            <ul><?php foreach ($service['freebies'] as $freebie): ?><li><?= servicesEscape($freebie) ?></li><?php endforeach; ?></ul>
                            <a class="btn-secondary" href="View_Details.php?id=<?= (int)$service['id'] ?>">View Details</a>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <section class="extra-services-section catalog-collection" id="beautiful-moments-begin-here" data-category="featured">
            <div class="section-heading"><span class="section-eyebrow"><?= servicesEscape($servicesContent['featured_eyebrow']) ?></span>
                <h2 class="section-title"><?= servicesEscape($servicesContent['featured_title']) ?></h2>
                <p class="section-subtitle"><?= servicesEscape($servicesContent['featured_description']) ?></p>
            </div>
            <div class="extra-services-grid catalog-collection-grid">
                <?php if ($catalogError): ?><p class="catalog-message" role="status">Services are temporarily unavailable. Please try again later.</p>
                <?php elseif (!$featuredServices): ?><p class="catalog-message">Featured services will appear here when selected by our team.</p>
                    <?php else: ?><?php foreach ($featuredServices as $service) servicesRenderCard($service, $serviceFallbackImage); ?><?php endif; ?>
            </div>
        </section>

        <!-- ============================================
             WHY CHOOSE US
        ============================================= -->

        <section class="compare-box">

            <div class="section-heading">
                <span class="section-eyebrow">THE <?= htmlspecialchars(mb_strtoupper(app_site_name(), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?> EXPERIENCE</span>
                <h2 class="section-title">Why Choose <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>?</h2>
            </div>

            <div class="benefits-grid">

                <article class="benefit-item">
                    <i class="fas fa-gem" aria-hidden="true"></i>
                    <h3>Luxury Packages</h3>
                    <p>Beautifully curated wedding experiences for every couple.</p>
                </article>

                <article class="benefit-item">
                    <i class="fas fa-heart" aria-hidden="true"></i>
                    <h3>Personalized Planning</h3>
                    <p>Every detail is designed around your love story.</p>
                </article>

                <article class="benefit-item">
                    <i class="fas fa-user-tie" aria-hidden="true"></i>
                    <h3>Expert Coordinators</h3>
                    <p>Experienced professionals to guide your special day.</p>
                </article>

                <article class="benefit-item">
                    <i class="fas fa-umbrella-beach" aria-hidden="true"></i>
                    <h3>Beautiful Destinations</h3>
                    <p>Celebrate your forever in breathtaking island locations.</p>
                </article>

            </div>
        </section>

        <!-- FINAL CALL TO ACTION -->

        <section class="services-cta">

            <div class="cta-content">

                <span class="section-eyebrow">
                    YOUR FOREVER STARTS HERE
                </span>

                <h2>
                    Let's Create Your
                    <span>Dream Wedding</span>
                </h2>

                <p>
                    Your love story deserves something extraordinary.
                    Let our team create a beautiful island wedding
                    experience that you will cherish forever.
                </p>

                <div class="cta-actions">
                    <a href="Book_Now.php" class="btn-primary">
                        Start Planning
                        <i class="fas fa-arrow-right"
                            aria-hidden="true"></i>
                    </a>

                    <a href="Contact_Us.php" class="btn-secondary">
                        Talk to Our Team
                    </a>
                </div>

            </div>
        </section>

        <!-- DYNAMIC SERVICES CONTAINER -->
        <div class="services-grid" id="userServices"></div>

    </main>

    <!-- ================================================
         QUICK VIEW MODAL
    ================================================= -->

    <div
        class="quick-view-modal"
        id="quickView"
        role="dialog"
        aria-modal="true"
        aria-labelledby="serviceTitle"
        aria-describedby="serviceDescription"
        hidden>

        <div class="quick-view-content">

            <button
                type="button"
                id="closeModal"
                aria-label="Close service details">
                &times;
            </button>

            <h2 id="serviceTitle"></h2>
            <p id="serviceDescription"></p>

        </div>
    </div>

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

                <!-- FOOTER QUICK LINKS -->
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
                &copy; 2026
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
                id="backToTop"
                class="back-to-top"
                aria-label="Back to top"
                title="Back to top">

                <i class="fas fa-arrow-up" aria-hidden="true"></i>

            </button>

        </div>

    </footer>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- Bootstrap 5 JavaScript Bundle -->
    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
    </script>

    <!-- Isla De Amor Services JavaScript -->
    <script src="../js/catalog-search.js?v=20261202-live-categories"></script>
    <script src="../js/Services.js?v=20261206-reveal"></script>
    <!-- Shared favorites module: syncs service/package hearts with MySQL -->
    <script src="../js/Favorites.js?v=20261223-dark-fav-backtop-red-badge-contrast"></script>
<?php app_analytics_controls(''); ?>
</body>

</html>
