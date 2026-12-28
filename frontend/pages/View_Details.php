<?php

declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/session.php';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once dirname(__DIR__, 2) . '/api/database.php';
function detailImageUrls($gallery, $cover): array
{
    $paths = json_decode((string)$gallery, true);
    $urls = [];
    foreach ([is_array($paths) ? $paths : [], [$cover]] as $candidates) {
        foreach ($candidates as $path) {
            if (!is_string($path)) continue;
            $path = str_replace('\\', '/', ltrim($path, '/'));
            if ($path !== '' && !in_array('..', explode('/', $path), true) && is_file(app_path($path))) {
                $urls[] = url($path);
            }
        }
        if ($urls) break;
    }
    return array_values(array_unique($urls));
}

function detailInclusionImageUrls(mixed $images): array
{
    if (!is_array($images)) {
        return [];
    }
    $result = [];
    foreach ($images as $name => $path) {
        if (!is_string($name) || trim($name) === '' || !is_string($path) || trim($path) === '') {
            continue;
        }
        $urls = detailImageUrls(json_encode([$path], JSON_UNESCAPED_SLASHES), null);
        if ($urls) {
            $result[$name] = $urls[0];
        }
    }
    return $result;
}

function detailGuestCapacity(mixed $value): ?int
{
    $capacity = filter_var(
        $value,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 50000]]
    );
    return $capacity === false ? null : $capacity;
}

function detailInclusionCatalogData(PDO $pdo, array $inclusions): array
{
    if (!$inclusions) {
        return ['availability' => [], 'images' => []];
    }

    $normalizeName = static function (string $name): string {
        $name = function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
        $name = str_replace('&', ' and ', $name);
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $name) ?? '');
    };
    $catalog = [];
    $statement = $pdo->query(
        "SELECT name, is_available, image_path, gallery_images
         FROM services
         WHERE status = 'published' AND category <> 'packages'"
    );
    foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $service) {
        $key = $normalizeName((string)$service['name']);
        if ($key === '') {
            continue;
        }
        $images = detailImageUrls($service['gallery_images'] ?? '', $service['image_path'] ?? null);
        if (!isset($catalog[$key])) {
            $catalog[$key] = ['available' => false, 'image' => ''];
        }
        $catalog[$key]['available'] = $catalog[$key]['available'] || (int)$service['is_available'] === 1;
        if ($catalog[$key]['image'] === '' && $images) {
            $catalog[$key]['image'] = $images[0];
        }
    }

    $availability = [];
    $images = [];
    foreach ($inclusions as $inclusion) {
        if (!is_string($inclusion)) {
            continue;
        }
        $key = $normalizeName($inclusion);
        if ($key === '' || !isset($catalog[$key])) {
            continue;
        }
        $availability[$inclusion] = $catalog[$key]['available'];
        if ($catalog[$key]['image'] !== '') {
            $images[$inclusion] = $catalog[$key]['image'];
        }
    }

    return ['availability' => $availability, 'images' => $images];
}

$databaseServiceDetails = null;
$serviceKey = is_string($_GET['id'] ?? null) ? trim($_GET['id']) : '';
$requestedServiceId = filter_var($serviceKey, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($serviceKey !== '' && strlen($serviceKey) <= 100) {
    try {
        $column = $requestedServiceId !== false ? 's.id' : 's.service_key';
        $detailStatement = islaDatabase()->prepare(
            "SELECT s.id, s.service_key, s.name, s.description, s.category, s.price,
                    s.image_path, s.gallery_images, s.freebies, s.extra_data, s.is_available,
                    p.inclusions AS package_inclusions
             FROM services s
             LEFT JOIN packages p
                 ON s.category = 'packages'
                 AND p.package_code = CASE
                     WHEN s.service_key LIKE 'pkg-%' THEN SUBSTRING(s.service_key, 5)
                     ELSE s.service_key
                 END
             WHERE $column = :id AND s.status = 'published'
             LIMIT 1"
        );
        $detailStatement->execute(['id' => $serviceKey]);
        $serviceRow = $detailStatement->fetch();
        if ($serviceRow) {
            $categoryLabels = ['venues' => 'venue', 'gowns' => 'gown', 'suits' => 'suit', 'food' => 'food'];
            $freebies = json_decode((string)($serviceRow['freebies'] ?? ''), true);
            if (!is_array($freebies)) {
                $freebies = array_values(array_filter(array_map('trim', preg_split('/[\r\n|]+/', (string)($serviceRow['freebies'] ?? '')) ?: [])));
            }
            $extraData = json_decode((string)($serviceRow['extra_data'] ?? ''), true);
            if (!is_array($extraData)) $extraData = [];
            $guestCapacity = detailGuestCapacity($extraData['guest_capacity'] ?? null);
            $fittingOverlayPath = $extraData['fitting_overlay'] ?? '';
            $fittingSizes = $extraData['fitting_sizes'] ?? [];
            $hasFittingOverlay = is_string($fittingOverlayPath)
                && preg_match('#\Auploads/(?:gowns|suits)/[a-z0-9_-]+\.png\z#i', $fittingOverlayPath)
                && is_file(app_path($fittingOverlayPath));
            $inclusions = is_array($extraData['inclusions'] ?? null)
                ? array_values(array_filter($extraData['inclusions'], static fn($item): bool => is_string($item) && trim($item) !== ''))
                : [];
            if (!$inclusions && $serviceRow['category'] === 'packages') {
                $packageInclusions = json_decode((string)($serviceRow['package_inclusions'] ?? ''), true);
                if (!is_array($packageInclusions)) {
                    $packageInclusions = preg_split('/[\r\n|,]+/', (string)($serviceRow['package_inclusions'] ?? '')) ?: [];
                }
                $inclusions = array_values(array_filter(
                    $packageInclusions,
                    static fn($item): bool => is_string($item) && trim($item) !== ''
                ));
            }
            $inclusionCatalogData = detailInclusionCatalogData(islaDatabase(), $inclusions);
            $inclusionImageUrls = array_merge(
                $inclusionCatalogData['images'],
                detailInclusionImageUrls($extraData['inclusion_images'] ?? [])
            );
            $imageUrls = detailImageUrls($serviceRow['gallery_images'], $serviceRow['image_path']);
            if (!$imageUrls) {
                $fallbacks = [
                    'packages' => 'images/garden_estate.jpg',
                    'venues' => 'images/garden_estate.jpg',
                    'gowns' => 'images/classic_bridal_gown.jpg',
                    'suits' => 'images/classic_black_suit.jpg',
                    'food' => 'images/premium_buffet.jpg',
                    'services' => 'images/services.jpg',
                ];
                $fallbackPath = $fallbacks[$serviceRow['category']] ?? $fallbacks['services'];
                $imageUrls[] = is_file(app_path($fallbackPath)) ? url($fallbackPath) : url('images/hero/placeholder.svg');
            }
            $databaseServiceDetails = [
                'id' => (string)$serviceRow['id'],
                'serviceKey' => $serviceRow['service_key'],
                'name' => $serviceRow['name'],
                'desc' => $serviceRow['description'] ?? '',
                'category' => $categoryLabels[$serviceRow['category']] ?? $serviceRow['category'],
                'categoryKey' => (string)$serviceRow['category'],
                'isAvailable' => (int)$serviceRow['is_available'] === 1,
                'fittingAvailable' => $hasFittingOverlay && is_array($fittingSizes) && count($fittingSizes) > 0,
                'guests' => $guestCapacity === null ? '' : 'Up to ' . number_format($guestCapacity) . ' Guests',
                'price' => '₱' . number_format((float)$serviceRow['price'], ((float)$serviceRow['price'] === floor((float)$serviceRow['price'])) ? 0 : 2),
                'images' => $imageUrls,
                'inclusions' => $inclusions,
                'inclusionImages' => $inclusionImageUrls,
                'inclusionAvailability' => $inclusionCatalogData['availability'],
                'freebies' => $freebies,
            ];
        }
    } catch (Throwable $error) {
        http_response_code(503);
        error_log('Isla De Amor service details error: ' . $error->getMessage());
    }
}
$requestedPackageCode = (is_string($_GET['package'] ?? null) ? trim($_GET['package']) : '');
if ($databaseServiceDetails === null && $requestedPackageCode !== '') {
    try {
        $packageStatement = islaDatabase()->prepare(
            "SELECT p.package_code, p.name, p.description, p.price, p.image_path, p.inclusions,
                    COALESCE(mirror.gallery_images, legacy.gallery_images) AS gallery_images,
                    COALESCE(NULLIF(mirror.extra_data, ''), NULLIF(legacy.extra_data, '')) AS extra_data,
                    COALESCE(mirror.is_available, legacy.is_available, CASE WHEN p.is_active = 1 THEN 1 ELSE 0 END) AS is_available
             FROM packages p
             LEFT JOIN services mirror ON mirror.service_key = CONCAT('pkg-', p.package_code)
                 AND mirror.category = 'packages' AND mirror.status = 'published'
             LEFT JOIN services legacy ON legacy.service_key = p.package_code
                 AND legacy.category = 'packages' AND legacy.status = 'published'
             WHERE p.package_code = :code LIMIT 1"
        );
        $packageStatement->execute(['code' => $requestedPackageCode]);
        $packageRow = $packageStatement->fetch();
        if ($packageRow) {
            // The admin stores the complete gallery in the mirrored services row.
            $imageUrls = detailImageUrls($packageRow['gallery_images'], $packageRow['image_path']);
            $inclusions = json_decode((string)($packageRow['inclusions'] ?? ''), true);
            if (!is_array($inclusions)) {
                $inclusions = array_values(array_filter(array_map('trim', preg_split('/[\\r\\n|,]+/', (string)$packageRow['inclusions']) ?: [])));
            }
            $packageExtraData = json_decode((string)($packageRow['extra_data'] ?? ''), true);
            if (!is_array($packageExtraData)) {
                $packageExtraData = [];
            }
            $guestCapacity = detailGuestCapacity($packageExtraData['guest_capacity'] ?? null);
            $inclusionCatalogData = detailInclusionCatalogData(islaDatabase(), $inclusions);
            $databaseServiceDetails = [
                'id' => (string)$packageRow['package_code'],
                'name' => $packageRow['name'],
                'desc' => $packageRow['description'] ?? '',
                'category' => 'packages',
                'isAvailable' => (int)$packageRow['is_available'] === 1,
                'guests' => $guestCapacity === null ? '' : 'Up to ' . number_format($guestCapacity) . ' Guests',
                'price' => '₱' . number_format((float)$packageRow['price'], ((float)$packageRow['price'] === floor((float)$packageRow['price'])) ? 0 : 2),
                'images' => $imageUrls ?: [url('images/beach_bless_wedding.jpg')],
                'inclusions' => $inclusions,
                'inclusionImages' => array_merge(
                    $inclusionCatalogData['images'],
                    detailInclusionImageUrls($packageExtraData['inclusion_images'] ?? [])
                ),
                'inclusionAvailability' => $inclusionCatalogData['availability'],
                'freebies' => [],
            ];
        }
    } catch (Throwable $error) {
        http_response_code(503);
        error_log('Isla De Amor package details error: ' . $error->getMessage());
    }
}
if ($databaseServiceDetails === null) {
    if (http_response_code() === 503) exit('Catalog temporarily unavailable.');
    app_not_found();
}
?>
<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">


    <meta name="theme-color" content="#123c5a">

    <?php app_public_meta($databaseServiceDetails['name'] ?? 'Wedding Service Details', ($databaseServiceDetails['desc'] ?? '') ?: 'Explore this wedding service and its inclusions.', 'frontend/pages/View_Details.php' . ($databaseServiceDetails ? (($databaseServiceDetails['category'] === 'packages' && $requestedPackageCode !== '') ? '?package=' . rawurlencode($requestedPackageCode) : '?id=' . (int)$databaseServiceDetails['id']) : '')); ?>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">


    <!-- =====================================================
         VIEW DETAILS CSS
    ====================================================== -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet"
        href="../css/View_Details.css?v=20261222-gallery-double-click-preview">


    <!-- =====================================================
         GOOGLE FONTS
    ====================================================== -->

    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap"
        rel="stylesheet">


    <!-- =====================================================
         FONT AWESOME
    ====================================================== -->

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
    <script src="../js/delete-confirm.js?v=20261205-site-dialogs"></script>
</head>


<body>


    <!-- =====================================================
     TOPOGRAPHY BACKGROUND
====================================================== -->

    <div class="topography-background" aria-hidden="true">

        <div class="topography-overlay"></div>

        <div class="topography-lines"></div>

        <div class="topography-glow glow-one"></div>

        <div class="topography-glow glow-two"></div>

        <div class="topography-glow glow-three"></div>

        <div class="floating-particles">

            <span></span>
            <span></span>
            <span></span>
            <span></span>
            <span></span>
            <span></span>
            <span></span>
            <span></span>

        </div>

    </div>



    <!-- =====================================================
     TOP NAVIGATION
====================================================== -->

    <header class="details-topbar">

        <div class="topbar-container">


            <!-- BACK BUTTON -->

            <button type="button"
                class="btn-back"
                onclick="history.back()">

                <i class="fas fa-arrow-left"></i>

                <span>Back to Services</span>

            </button>


            <!-- BRAND -->

            <a href="../../index.php" class="details-logo">

                <img src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Logo" data-electric-logo="true">

                <span><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span>

            </a>


            <!-- ACTIONS -->

            <div class="topbar-actions">
                <button type="button" id="pageThemeToggle" class="nav-icon-btn theme-toggle page-theme-toggle" aria-label="Switch to dark mode" aria-pressed="false"><span class="page-theme-icon" aria-hidden="true"><i class="fa-regular fa-moon"></i></span></button>

                <a href="Contact_Us.php"
                    class="topbar-contact">

                    <i class="fas fa-envelope"></i>

                    <span>Contact Us</span>

                </a>


                <a href="Book_Now.php"
                    class="topbar-book">

                    Book Now

                    <i class="fas fa-arrow-right"></i>

                </a>

            </div>

        </div>

    </header>



    <!-- =====================================================
     DETAILS HERO
====================================================== -->

    <header class="details-hero">

        <div class="hero-decoration hero-decoration-one"></div>

        <div class="hero-decoration hero-decoration-two"></div>


        <div class="hero-content">

            <span class="eyebrow">

                <i class="fas fa-gem"></i>

                THE <?= htmlspecialchars(mb_strtoupper(app_site_name(), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?> COLLECTION

            </span>


            <h1 id="hero-title">

                Discover Your

                <span>Dream Wedding</span>

            </h1>


            <p id="hero-copy">

                Explore every beautiful detail of your selected
                wedding service, carefully designed to create
                an unforgettable island celebration.

            </p>


            <div class="hero-breadcrumb">

                <a href="../../index.php">Home</a>

                <i class="fas fa-chevron-right"></i>

                <a href="Services.php">Services</a>

                <i class="fas fa-chevron-right"></i>

                <span>Details</span>

            </div>

        </div>

    </header>



    <!-- =====================================================
     MAIN DETAILS CONTENT
====================================================== -->

    <main class="details-shell">


        <!-- =================================================
         SERVICE DETAILS CARD
    ================================================== -->

        <section class="details-card" id="details-content">


            <!-- =============================================
             IMAGE GALLERY
        ============================================== -->

            <div class="details-gallery">


                <div class="image-slider isla-morph-slider" data-isla-morph-slider role="region" aria-label="Selected service image gallery" tabindex="0">

                    <img id="service-img"
                        src="../../images/beach_bless_wedding.jpg"
                        alt="Selected wedding service"
                        loading="eager">


                    <button class="slider-btn prev"
                        onclick="changeImage(-1)"
                        type="button"
                        aria-label="Previous image">

                        <i class="fas fa-chevron-left"></i>

                    </button>


                    <button class="slider-btn next"
                        onclick="changeImage(1)"
                        type="button"
                        aria-label="Next image">

                        <i class="fas fa-chevron-right"></i>

                    </button>

                    <button class="slider-autoplay-toggle"
                        id="galleryAutoplayToggle"
                        type="button"
                        aria-label="Pause slideshow"
                        aria-pressed="false">
                        <i class="fas fa-pause" aria-hidden="true"></i>
                    </button>

                    <span class="gallery-counter" id="galleryCounter">

                        01 / 01

                    </span>

                </div>


                <!-- IMAGE THUMBNAILS -->

                <div class="gallery-thumbnails"
                    id="galleryThumbnails" aria-label="Choose gallery image">

                    <!-- Generated dynamically by View_Details.js -->

                </div>
                <div class="isla-morph-indicators" id="morphIndicators"
                    role="group" aria-label="Gallery slide indicators"></div>


                <!-- IMAGE CAPTION -->

                <div class="gallery-caption">

                    <i class="fas fa-camera"></i>

                    <span id="galleryCaption">

                        <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Wedding Collection

                    </span>

                </div>


            </div>



            <!-- =============================================
             SERVICE INFORMATION
        ============================================== -->

            <div class="detail-info">


                <!-- CATEGORY -->

                <div class="details-category-row">

                    <p class="eyebrow" id="service-category">

                        WEDDING SELECTION

                    </p>


                    <span class="availability-badge"
                        id="service-availability">

                        <i class="fas <?= !empty($databaseServiceDetails['isAvailable']) ? 'fa-check-circle' : 'fa-ban' ?>"></i>

                        <?= !empty($databaseServiceDetails['isAvailable']) ? 'Available for Booking' : 'Not available for booking' ?>

                    </span>

                </div>



                <!-- SERVICE TITLE -->

                <h2 id="service-title">

                    Loading Wedding Details...

                </h2>


                <p class="tagline" id="service-tagline">

                    An Elegant Wedding Experience

                </p>



                <!-- RATING -->

                <div class="service-rating">

                    <div class="rating-stars">

                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>

                    </div>


                    <span>Premium Wedding Collection</span>

                </div>



                <!-- PRICE -->

                <div class="price-container">

                    <div class="price-information">

                        <span class="price-label">

                            Starting Price

                        </span>


                        <div class="price-tag"
                            id="service-price">

                            ₱0

                        </div>


                        <span class="price-note">

                            <i class="fas fa-info-circle"></i>

                            Final price depends on selected options.

                        </span>

                    </div>


                    <div class="price-decoration">

                        <i class="fas fa-gem"></i>

                    </div>

                </div>



                <!-- DESCRIPTION -->

                <div class="description-container">

                    <h3>

                        <i class="fas fa-heart"></i>

                        About This Selection

                    </h3>


                    <p id="service-desc" class="service-desc">

                        Discover the details of this beautiful
                        wedding service.

                    </p>

                </div>



                <!-- =========================================
                 PACKAGE FREEBIES
            ========================================== -->

                <section class="freebies-section">

                    <div class="subsection-heading">

                        <span class="section-icon">

                            <i class="fas fa-gift"></i>

                        </span>


                        <div>

                            <h3>Exclusive Freebies</h3>

                            <p>Special inclusions for your celebration.</p>

                        </div>

                    </div>


                    <div class="freebies"
                        id="service-freebies">

                        <!-- Generated by JavaScript -->

                    </div>

                </section>



                <!-- =========================================
                 SERVICE SPECIFICATIONS
            ========================================== -->

                <section class="specifications-section">

                    <div class="subsection-heading">

                        <span class="section-icon">

                            <i class="fas fa-list-check"></i>

                        </span>


                        <div>

                            <h3>Service Specifications</h3>

                            <p>Important information about your selection.</p>

                        </div>

                    </div>


                    <div class="service-specs"
                        id="service-specs">

                        <!-- Generated by JavaScript -->

                    </div>

                </section>



                <!-- =========================================
                 SERVICE STATS
            ========================================== -->

                <section class="stats-section">

                    <div class="stats-heading">

                        <h3>Service Highlights</h3>

                        <p>Everything you need to know.</p>

                    </div>


                    <div class="stats-grid">


                        <div class="stat-item">

                            <div class="stat-icon">

                                <i class="fas fa-users"></i>

                            </div>


                            <span class="stat-label">

                                Guest Capacity

                            </span>


                            <strong id="stat-guest">

                                Up to 100 Guests

                            </strong>

                        </div>



                        <div class="stat-item" id="food-inclusion-highlight" <?= ($databaseServiceDetails['category'] ?? '') !== 'food' ? 'hidden' : '' ?>>

                            <div class="stat-icon">

                                <i class="fas fa-utensils"></i>

                            </div>


                            <span class="stat-label">

                                Food Inclusion

                            </span>


                            <strong id="stat-wine">

                                Catering Available

                            </strong>

                        </div>



                        <div class="stat-item">

                            <div class="stat-icon">

                                <i class="fas fa-seedling"></i>

                            </div>


                            <span class="stat-label">

                                Floral Decoration

                            </span>


                            <strong id="stat-flower">

                                Included

                            </strong>

                        </div>



                        <div class="stat-item">

                            <div class="stat-icon">

                                <i class="fas fa-certificate"></i>

                            </div>


                            <span class="stat-label">

                                Service Quality

                            </span>


                            <strong id="stat-quality">

                                Premium Quality

                            </strong>

                        </div>


                    </div>

                </section>



                <!-- =========================================
                 FEATURES / INCLUSIONS
            ========================================== -->

                <section class="features-panel">

                    <div class="features-heading">

                        <div>

                            <span class="section-eyebrow">

                                WHAT YOU WILL RECEIVE

                            </span>


                            <h3>What's Included</h3>

                        </div>


                        <i class="fas fa-gem"></i>

                    </div>


                    <ul class="features-list"
                        id="service-features">

                        <!-- Dynamic package/service inclusions -->

                    </ul>

                </section>



                <!-- =========================================
                 ADDITIONAL INFORMATION
            ========================================== -->

                <section class="additional-information">

                    <div class="information-item">

                        <i class="fas fa-calendar-check"></i>

                        <div>

                            <h4>Flexible Planning</h4>

                            <p>
                                Customize your wedding requirements
                                with our planning team.
                            </p>

                        </div>

                    </div>


                    <div class="information-item">

                        <i class="fas fa-user-tie"></i>

                        <div>

                            <h4>Professional Assistance</h4>

                            <p>
                                Our team is ready to assist you
                                throughout your celebration.
                            </p>

                        </div>

                    </div>


                    <div class="information-item">

                        <i class="fas fa-shield-heart"></i>

                        <div>

                            <h4>Personalized Experience</h4>

                            <p>
                                Every detail can be tailored
                                to your wedding vision.
                            </p>

                        </div>

                    </div>

                </section>



                <!-- =========================================
                 BOOKING BUTTONS
            ========================================== -->

                <div class="btn-group">

                    <?php if (!empty($databaseServiceDetails['isAvailable']) && in_array($databaseServiceDetails['categoryKey'] ?? '', ['gowns', 'suits'], true)): ?>
                        <a href="Fitting_Room.php?outfit_id=<?= rawurlencode((string)$databaseServiceDetails['id']) ?>"
                            class="btn-inquire">
                            <i class="fa-solid fa-camera" aria-hidden="true"></i>
                            Virtual Fitting Room
                        </a>
                    <?php endif; ?>

                    <?php if (!array_key_exists('isAvailable', $databaseServiceDetails) || $databaseServiceDetails['isAvailable']): ?>
                        <a href="Book_Now.php<?= $databaseServiceDetails['category'] === 'packages' ? '?package=' . rawurlencode($databaseServiceDetails['name']) : '?service=' . rawurlencode((string)$databaseServiceDetails['id']) ?>"
                            class="btn-book rotating-border"
                            id="confirmBooking">
                            <span>Confirm Booking</span>
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    <?php else: ?>
                        <span class="btn-book service-unavailable" aria-disabled="true">Not available for booking</span>
                    <?php endif; ?>


                    <a href="Contact_Us.php"
                        class="btn-inquire">

                        <i class="fas fa-comments"></i>

                        Inquire About This Service

                    </a>

                </div>


                <p class="booking-note">

                    <i class="fas fa-lock"></i>

                    Your wedding details will be handled
                    with care by <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>.

                </p>


            </div>

        </section>



        <!-- =================================================
         PACKAGE COMPARISON / OTHER SERVICES
    ================================================== -->

        <section class="related-services-section"
            id="relatedServices">


            <div class="section-heading">

                <span class="section-eyebrow">

                    DISCOVER MORE

                </span>


                <h2>

                    Complete Your

                    <span>Wedding Experience</span>

                </h2>


                <p>

                    Explore more beautiful wedding selections
                    and create your perfect celebration.

                </p>

            </div>



            <div class="related-services-grid">


                <!-- WEDDING PACKAGES -->

                <article class="related-card">

                    <div class="related-image">

                        <img src="../../images/beach_bless_wedding.jpg"
                            alt="Luxury Wedding Packages"
                            loading="lazy">

                    </div>


                    <div class="related-content">

                        <i class="fas fa-gem"></i>

                        <h3>Wedding Packages</h3>

                        <p>

                            Explore Ocean Breeze, Silver Elegance,
                            Golden Romance, and Diamond Forever.

                        </p>


                        <a href="Services.php#weddingPackages">

                            Explore Packages

                            <i class="fas fa-arrow-right"></i>

                        </a>

                    </div>

                </article>



                <!-- WEDDING VENUES -->

                <article class="related-card">

                    <div class="related-image">

                        <img src="../../images/garden_estate.jpg"
                            alt="Wedding Venues"
                            loading="lazy">

                    </div>


                    <div class="related-content">

                        <i class="fas fa-umbrella-beach"></i>

                        <h3>Wedding Venues</h3>

                        <p>

                            Discover beautiful beach, garden,
                            and luxury ballroom venues.

                        </p>


                        <a href="Services.php">

                            Explore Venues

                            <i class="fas fa-arrow-right"></i>

                        </a>

                    </div>

                </article>



                <!-- BRIDAL GOWNS -->

                <article class="related-card">

                    <div class="related-image">

                        <img src="../../images/classic_bridal_gown.jpg"
                            alt="Bridal Gowns"
                            loading="lazy">

                    </div>


                    <div class="related-content">

                        <i class="fas fa-female"></i>

                        <h3>Bridal Gowns</h3>

                        <p>

                            Find your dream wedding gown
                            with our elegant collection.

                        </p>


                        <a href="Services.php">

                            Explore Gowns

                            <i class="fas fa-arrow-right"></i>

                        </a>

                    </div>

                </article>



                <!-- GROOM SUITS -->

                <article class="related-card">

                    <div class="related-image">

                        <img src="../../images/classic_black_suit.jpg"
                            alt="Groom Suits"
                            loading="lazy">

                    </div>


                    <div class="related-content">

                        <i class="fas fa-user-tie"></i>

                        <h3>Groom Suits</h3>

                        <p>

                            Discover sophisticated styles
                            for your special day.

                        </p>


                        <a href="Services.php">

                            Explore Suits

                            <i class="fas fa-arrow-right"></i>

                        </a>

                    </div>

                </article>



                <!-- FOOD PACKAGES -->

                <article class="related-card">

                    <div class="related-image">

                        <img src="../../images/premium_buffet.jpg"
                            alt="Wedding Catering"
                            loading="lazy">

                    </div>


                    <div class="related-content">

                        <i class="fas fa-utensils"></i>

                        <h3>Food Packages</h3>

                        <p>

                            Complete your celebration
                            with delicious catering options.

                        </p>


                        <a href="Services.php">

                            Explore Food

                            <i class="fas fa-arrow-right"></i>

                        </a>

                    </div>

                </article>



                <!-- PHOTOGRAPHY -->

                <article class="related-card">

                    <div class="related-image">

                        <img src="../../images/beach_bless_wedding.jpg"
                            alt="Wedding Photography"
                            loading="lazy">

                    </div>


                    <div class="related-content">

                        <i class="fas fa-camera"></i>

                        <h3>Photography & Videography</h3>

                        <p>

                            Preserve every beautiful
                            moment of your love story.

                        </p>


                        <a href="Services.php">

                            Explore Services

                            <i class="fas fa-arrow-right"></i>

                        </a>

                    </div>

                </article>


            </div>

        </section>



        <!-- =================================================
         FINAL CALL TO ACTION
    ================================================== -->

        <section class="details-cta">

            <div class="cta-decoration">

                <i class="fas fa-heart"></i>

            </div>


            <div class="cta-content">

                <span class="section-eyebrow">

                    LET'S MAKE IT FOREVER

                </span>


                <h2>

                    Your Dream Wedding

                    <span>Awaits You</span>

                </h2>


                <p>

                    Let <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> transform your dream
                    celebration into an unforgettable memory.

                </p>


                <div class="cta-buttons">

                    <a href="Book_Now.php" class="btn-primary">

                        Start Your Booking

                        <i class="fas fa-arrow-right"></i>

                    </a>


                    <a href="Contact_Us.php" class="btn-secondary">

                        Contact Our Team

                    </a>

                </div>

            </div>

        </section>


        <!-- =====================================================
         GALLERY PHOTO PREVIEW MODAL
    ====================================================== -->
        <dialog class="view-details-photo-dialog" id="viewDetailsPhotoModal" aria-labelledby="viewDetailsPhotoTitle">
            <button type="button" class="view-details-photo-close" id="viewDetailsPhotoClose" aria-label="Close photo preview">&times;</button>
            <img id="viewDetailsPhotoPreview" src="" alt="">
            <h2 id="viewDetailsPhotoTitle">Wedding photo preview</h2>
        </dialog>

    </main>



    <!-- =====================================================
     FREEBIE PREVIEW MODAL
====================================================== -->

    <div class="modal inclusion-preview-modal"
        id="freebie-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-title"
        aria-hidden="true"
        tabindex="-1">


        <div class="modal-backdrop" data-close-freebie>

        </div>


        <div class="modal-content">


            <button class="close-modal"
                data-close-freebie
                type="button"
                aria-label="Close modal">

                &times;

            </button>


            <span class="modal-eyebrow" id="modal-eyebrow">

                INCLUSION PHOTO

            </span>


            <h3 id="modal-title">

                Wedding Freebie

            </h3>


            <img id="modal-img"
                src=""
                alt="Freebie preview">


            <p id="modal-description">

                View the photo for this wedding inclusion from <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>.

            </p>


        </div>

    </div>



    <!-- =====================================================
     FOOTER
====================================================== -->

    <footer class="main-footer">


        <div class="footer-glow"></div>


        <div class="footer-container">


            <!-- BRAND -->

            <div class="footer-brand">

                <a href="../../index.php" class="footer-logo">

                    <img src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Logo" data-electric-logo="true">

                    <span><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span>

                </a>


                <p>

                    Where unforgettable weddings meet
                    breathtaking island beauty.

                    Let us turn your dream celebration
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

            </div>



            <!-- QUICK LINKS -->

            <div class="footer-column">

                <h3>Quick Links</h3>

                <ul>

                    <li><a href="../../index.php">Home</a></li>

                    <li><a href="Services.php">Our Services</a></li>

                    <li><a href="Contact_Us.php">Contact Us</a></li>

                    <li><a href="Book_Now.php">Book Now</a></li>

                    <li><a href="My_profile.php">My Profile</a></li>

                    <li><a href="My_bookings.php">My Bookings</a></li>

                </ul>

            </div>



            <!-- SERVICES -->

            <div class="footer-column">

                <h3>Wedding Services</h3>

                <ul>

                    <li><a href="Services.php#weddingPackages">Wedding Packages</a></li>

                    <li><a href="Services.php">Wedding Venues</a></li>

                    <li><a href="Services.php">Bridal Gowns</a></li>

                    <li><a href="Services.php">Groom Suits</a></li>

                    <li><a href="Services.php">Catering Packages</a></li>

                    <li><a href="Services.php">Photography</a></li>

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

                    Receive wedding inspiration,
                    exclusive updates, and beautiful
                    island wedding ideas.

                </p>


                <form id="newsletterForm">

                    <div class="newsletter-input">

                        <input type="email"
                            id="newsletterEmail"
                            placeholder="Enter your email address"
                            aria-label="Email address"
                            required>


                        <button type="submit"
                            aria-label="Subscribe">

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

                <a href="Booking_Information.php">

                    Booking &amp; Privacy Information

                </a>


                <span>|</span>


                <a href="Contact_Us.php">

                    Help & Support

                </a>

            </div>


            <button type="button"
                id="backToTop"
                class="back-to-top"
                aria-label="Back to top">

                <i class="fas fa-arrow-up"></i>

            </button>

        </div>


    </footer>



    <!-- =====================================================
     JAVASCRIPT
====================================================== -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        window.islaDatabaseService = <?= json_encode($databaseServiceDetails, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
    </script>
    <script src="../js/View_Details.js?v=20261222-gallery-double-click-preview"></script>
<?php app_analytics_controls($databaseServiceDetails ? ($databaseServiceDetails['category'] === 'packages' ? 'package_view' : 'service_view') : ''); ?>
</body>

</html>
