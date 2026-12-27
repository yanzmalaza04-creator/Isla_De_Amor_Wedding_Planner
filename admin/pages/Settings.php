<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/admin.php';
$islaAdminSession = admin_require_login();
$websiteContentPage = basename($_SERVER['SCRIPT_NAME'] ?? '') === 'Website_Content.php';
$themeFontOptions = [
    'DM Sans', 'Arial', 'Verdana', 'Trebuchet MS', 'Georgia', 'Playfair Display',
    'Allura', 'Bodoni Moda', 'Cinzel', 'Cormorant Garamond', 'Crimson Text',
    'EB Garamond', 'Great Vibes', 'Lora', 'Libre Baskerville', 'Marcellus',
    'Parisienne', 'Pinyon Script', 'Prata', 'Sacramento', 'Tangerine',
];
?>
<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $websiteContentPage ? 'Website Content & Theme' : 'Settings' ?> | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Admin</title>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">


    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/settings.css?v=20261202-ocean-dark-5">
    <link rel="stylesheet" href="../css/notifications.css?v=20261210-shared-sidebar-counts">
    <link id="islaThemeStylesheet" rel="stylesheet" href="<?= htmlspecialchars(url('api/theme.css.php'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <script src="../js/delete-confirm.js?v=20261210-shared-confirm-focus-fallback"></script>
</head>

<body class="admin-page">

    <div class="admin-container">
        <?php
$currentAdminPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$isAdminPage = static fn(string $page): bool => $currentAdminPage === $page;
?>
<button class="sidebar-toggle" type="button" aria-controls="adminSidebar" aria-expanded="false" aria-label="Open admin navigation">
    <i class="fa-solid fa-bars" aria-hidden="true"></i>
</button>
<button class="sidebar-backdrop" type="button" aria-label="Close admin navigation" hidden></button>
<aside class="sidebar" id="adminSidebar" aria-label="Admin navigation">
    <div class="logo-section">
        <a class="brand-lockup" href="Home_admin.php">
            <img src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>" alt="" data-electric-logo="true">
            <span><strong data-site-brand><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></strong><small>WEDDING ADMIN</small></span>
        </a>
    </div>
    <p class="sidebar-label">WORKSPACE</p>
    <nav class="sidebar-menu" aria-label="Workspace">
        <a href="Home_admin.php"<?= $isAdminPage('Home_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-chart-pie" aria-hidden="true"></i> Dashboard<?= $isAdminPage('Home_admin.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Bookings_admin.php"<?= $isAdminPage('Bookings_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-calendar-check" aria-hidden="true"></i> Bookings <span class="sidebar-count" data-sidebar-count="bookings" title="Pending bookings" hidden>0</span><?= $isAdminPage('Bookings_admin.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Calendar.php"<?= $isAdminPage('Calendar.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Booking Calendar<?= $isAdminPage('Calendar.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Customers.php"<?= $isAdminPage('Customers.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-user-group" aria-hidden="true"></i> Customers <span class="sidebar-count" data-sidebar-count="customers" title="Active customers" hidden>0</span><?= $isAdminPage('Customers.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Message.php"<?= $isAdminPage('Message.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-message" aria-hidden="true"></i> Messages <span class="sidebar-count message-badge" data-sidebar-count="messages" title="Unread customer messages" hidden>0</span><?= $isAdminPage('Message.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Services_admin.php"<?= $isAdminPage('Services_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-ring" aria-hidden="true"></i> Services<?= $isAdminPage('Services_admin.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Payments.php"<?= $isAdminPage('Payments.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-credit-card" aria-hidden="true"></i> Payments <span class="sidebar-count" data-sidebar-count="payments" title="Pending payments" hidden>0</span><?= $isAdminPage('Payments.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
                <a href="Reports.php" <?= $isAdminPage('Reports.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Reports<?= $isAdminPage('Reports.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Gallery.php"<?= $isAdminPage('Gallery.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-images" aria-hidden="true"></i> Gallery<?= $isAdminPage('Gallery.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
    </nav>
    <p class="sidebar-label sidebar-label-bottom">PREFERENCES</p>
    <nav class="sidebar-menu" aria-label="Preferences">
        <a href="../../index.php" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> View customer site</a>
        <a href="Website_Content.php"<?= $isAdminPage('Website_Content.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-palette" aria-hidden="true"></i> Website Content &amp; Theme<?= $isAdminPage('Website_Content.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Settings.php"<?= $isAdminPage('Settings.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-gear" aria-hidden="true"></i> Settings<?= $isAdminPage('Settings.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Backup.php"<?= $isAdminPage('Backup.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-database" aria-hidden="true"></i> Backup &amp; Recovery<?= $isAdminPage('Backup.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Logout.php" class="logout<?= $isAdminPage('Logout.php') ? ' active' : '' ?>"<?= $isAdminPage('Logout.php') ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Log out<?= $isAdminPage('Logout.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
    </nav>
    <div class="sidebar-footer">
        <span class="status-dot" aria-hidden="true"></span>
        <span><strong>Workspace active</strong><small><span data-site-brand><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span> · Siargao</small></span>
    </div>
</aside>
<!-- MAIN -->
        <main class="settings-section admin-page-content">

            <!-- HEADER -->
            <div class="section-header admin-page-header">

                <div>
                    <h1><?= $websiteContentPage ? 'Website Content & Theme' : 'Settings' ?></h1>
                    <p class="subtitle"><?= $websiteContentPage ? 'Organize the customer website content, images, colors, and fonts.' : 'Manage account and system preferences' ?></p>
                </div>
                <?php if ($websiteContentPage): ?>
                    <div class="website-mode-switch" role="group" aria-label="Admin panel display mode">
                        <button type="button" class="btn btn-outline-secondary" data-admin-mode="light" data-theme-toggle aria-pressed="false"><i class="fa-regular fa-sun" aria-hidden="true"></i> Light mode</button>
                        <button type="button" class="btn btn-outline-secondary" data-admin-mode="dark" data-theme-toggle aria-pressed="false"><i class="fa-regular fa-moon" aria-hidden="true"></i> Dark mode</button>
                    </div>
                <?php endif; ?>

            </div>

            <!-- SETTINGS GRID -->
            <div class="settings-grid">
                <?php if (!$websiteContentPage): ?>

                <!-- PROFILE -->
                <div class="settings-card">

                    <h3><i class="fas fa-user"></i> Profile Settings</h3>

                    <div class="profile-editor">
                        <div class="profile-avatar-preview" id="adminAvatarPreview">A</div>
                        <div><strong id="profilePreviewName">Administrator</strong><small id="profilePreviewEmail">admin@isla-de-amor.com</small></div>
                    </div>
                    <label for="adminName">Admin Name</label>
                    <input id="adminName" class="form-control" type="text" placeholder="Enter name" autocomplete="name">

                    <label for="adminEmail">Email</label>
                    <input id="adminEmail" class="form-control" type="email" placeholder="Enter email" autocomplete="email">

                    <button class="save-btn" id="saveAdminProfile">Save Changes</button>

                </div>

                <!-- PASSWORD -->
                <div class="settings-card">

                    <h3><i class="fas fa-lock"></i> Change Password</h3>

                    <label>Current Password</label>
                    <input class="form-control" type="password" placeholder="Current password">

                    <label>New Password</label>
                    <input class="form-control" type="password" placeholder="New password">

                    <label>Confirm Password</label>
                    <input class="form-control" type="password" placeholder="Confirm password">

                    <button class="save-btn" id="changeAdminPassword">Update Password</button>

                </div>

                <!-- SYSTEM -->
                <div class="settings-card">

                    <h3><i class="fas fa-sliders-h"></i> System Preferences</h3>

                    <label>Notifications</label>
                    <select id="notificationPreference" class="form-select">
                        <option>Enabled</option>
                        <option>Disabled</option>
                    </select>

                    <label>Dark Mode</label>
                    <select id="themePreference" class="form-select">
                        <option value="light">Off — Light mode</option>
                        <option value="dark">On — Ocean dark mode</option>
                    </select>

                    <button class="save-btn" id="applyAdminPreferences">Apply Settings</button>

                </div>
                <?php endif; ?>

                <!-- HOMEPAGE CONTENT -->
                <?php if ($websiteContentPage): ?>
                <div class="settings-card" style="grid-column:1/-1">
                    <h3 id="homepageText"><i class="fas fa-house-heart"></i> Website Content &amp; Theme</h3>
                    <p class="text-muted">Changes here save to MySQL and appear on the customer website. Use the shortcuts to jump to a section.</p>
                    <nav class="website-content-jump-links" aria-label="Website content sections">
                        <a href="#homepageTextFields">Homepage</a>
                        <a href="#loginContent">Login pages</a>
                        <a href="#loaderContent">Loaders</a>
                        <a href="#bookingContent">Booking &amp; services</a>
                        <a href="#landingContent">Landing page</a>
                        <a href="#aboutContent">About</a>
                        <a href="#contactContent">Contact</a>
                        <a href="#testimonialContent">Testimonials</a>
                        <a href="#themeContent">Colors &amp; fonts</a>
                    </nav>
                    <div class="mb-4 p-3 border rounded-3">
                        <h4>Website identity</h4>
                        <p class="text-muted small">Set the logo and website name used in customer and admin branding. Logo uploads apply immediately; save the website name with Save Homepage Content below. This does not change customer-written content or booking records.</p>
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <div class="d-flex align-items-center gap-2 p-2 border rounded-3">
                                <img id="hpLogoPreview" src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>" alt="Current website logo" data-electric-logo="true" style="width:64px;height:64px;object-fit:contain">
                                <strong data-site-name-preview><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                            <div class="flex-grow-1" style="min-width:240px">
                                <label for="hpSiteName">Website name</label>
                                <input id="hpSiteName" class="form-control mb-2" type="text" maxlength="80" autocomplete="off" data-homepage-setting="site_name" value="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>">
                                <label for="hpLogoFile">Choose a logo image</label>
                                <input id="hpLogoFile" class="form-control" type="file" accept="image/png,image/jpeg,image/webp">
                                <button type="button" class="btn btn-outline-secondary mt-2" id="hpUploadLogo"><i class="fas fa-upload" aria-hidden="true"></i> Upload Logo</button>
                                <p id="hpLogoStatus" class="small mt-2 mb-0" role="status"></p>
                            </div>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-12"><h4 id="homepageTextFields" class="mt-2">Homepage text &amp; statistics</h4></div>
                        <div class="col-md-6"><label for="hpHeroEyebrow">Hero eyebrow</label><input id="hpHeroEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpHeroTitle">Hero title</label><input id="hpHeroTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpServicesEyebrow">Services eyebrow</label><input id="hpServicesEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpServicesTitle">Services heading</label><input id="hpServicesTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpExpoTitle">Wedding expo title</label><input id="hpExpoTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpExpoDate">Wedding expo date</label><input id="hpExpoDate" class="form-control" type="datetime-local"></div>
                        <div class="col-12"><label for="hpExpoDescription">Wedding expo description</label><textarea id="hpExpoDescription" class="form-control" rows="2"></textarea></div>
                        <div class="col-12"><h4 class="mt-2">Homepage Statistics</h4><p class="text-muted small">These values appear in the customer homepage statistics section.</p></div>
                        <div class="col-md-4"><label for="hpStatWeddings">Successful Weddings</label><input id="hpStatWeddings" class="form-control" type="number" min="0" max="999999"></div>
                        <div class="col-md-4"><label for="hpStatVenues">Luxury Venues</label><input id="hpStatVenues" class="form-control" type="number" min="0" max="999999"></div>
                        <div class="col-md-4"><label for="hpStatSatisfaction">Client Satisfaction (%)</label><input id="hpStatSatisfaction" class="form-control" type="number" min="0" max="100"></div>
                        <div class="col-md-4"><label for="hpStatPackages">Exclusive Packages</label><input id="hpStatPackages" class="form-control" type="number" min="0" max="999999"></div>
                    </div>
                    <hr>
                    <h4 id="loginContent">Customer &amp; Admin Login Pages</h4>
                    <p class="text-muted small">Edit the wedding-themed copy shown on the customer and admin sign-in pages. The existing website name and logo remain shared across the site.</p>
                    <div class="row g-3">
                        <div class="col-12"><h5 class="mt-2">Customer login</h5></div>
                        <div class="col-md-6"><label for="hpLoginCustomerEyebrow">Eyebrow</label><input id="hpLoginCustomerEyebrow" class="form-control" maxlength="120" data-homepage-setting="login_customer_eyebrow"></div>
                        <div class="col-md-6"><label for="hpLoginCustomerTitle">Title (first line)</label><input id="hpLoginCustomerTitle" class="form-control" maxlength="180" data-homepage-setting="login_customer_title"></div>
                        <div class="col-md-6"><label for="hpLoginCustomerTitleAccent">Title (accent line)</label><input id="hpLoginCustomerTitleAccent" class="form-control" maxlength="180" data-homepage-setting="login_customer_title_accent"></div>
                        <div class="col-12"><label for="hpLoginCustomerDescription">Description</label><textarea id="hpLoginCustomerDescription" class="form-control" rows="2" maxlength="1000" data-homepage-setting="login_customer_description"></textarea></div>
                        <div class="col-md-6"><label for="hpLoginCustomerQuote">Quote</label><textarea id="hpLoginCustomerQuote" class="form-control" rows="2" maxlength="1000" data-homepage-setting="login_customer_quote"></textarea></div>
                        <div class="col-md-6"><label for="hpLoginCustomerLocation">Location</label><input id="hpLoginCustomerLocation" class="form-control" maxlength="180" data-homepage-setting="login_customer_location"></div>
                        <div class="col-md-6"><label for="hpLoginCustomerFooter">Footer tagline</label><input id="hpLoginCustomerFooter" class="form-control" maxlength="180" data-homepage-setting="login_customer_footer"></div>
                        <div class="col-12"><h5 class="mt-2">Admin login</h5></div>
                        <div class="col-md-6"><label for="hpLoginAdminEyebrow">Eyebrow</label><input id="hpLoginAdminEyebrow" class="form-control" maxlength="120" data-homepage-setting="login_admin_eyebrow"></div>
                        <div class="col-md-6"><label for="hpLoginAdminTitle">Title (first line)</label><input id="hpLoginAdminTitle" class="form-control" maxlength="180" data-homepage-setting="login_admin_title"></div>
                        <div class="col-md-6"><label for="hpLoginAdminTitleAccent">Title (accent line)</label><input id="hpLoginAdminTitleAccent" class="form-control" maxlength="180" data-homepage-setting="login_admin_title_accent"></div>
                        <div class="col-12"><label for="hpLoginAdminDescription">Description</label><textarea id="hpLoginAdminDescription" class="form-control" rows="2" maxlength="1000" data-homepage-setting="login_admin_description"></textarea></div>
                        <div class="col-md-6"><label for="hpLoginAdminQuote">Quote</label><textarea id="hpLoginAdminQuote" class="form-control" rows="2" maxlength="1000" data-homepage-setting="login_admin_quote"></textarea></div>
                        <div class="col-md-6"><label for="hpLoginAdminLocation">Location</label><input id="hpLoginAdminLocation" class="form-control" maxlength="180" data-homepage-setting="login_admin_location"></div>
                    </div>
                    <hr>
                    <h4 id="loaderContent">Wedding Loaders</h4>
                    <p class="text-muted small">Configure the loader shown on the signed-in Home page and the public Index page.</p>
                    <?php foreach ([
                        'home' => ['Home page', 'home_loader'],
                        'index' => ['Public Index page', 'index_loader'],
                    ] as $loaderPage => [$loaderLabel, $loaderPrefix]): ?>
                        <div class="border rounded-3 p-3 mb-3">
                            <h6><?= htmlspecialchars($loaderLabel, ENT_QUOTES, 'UTF-8') ?></h6>
                            <label class="d-flex align-items-center gap-2" for="hp<?= ucfirst($loaderPage) ?>LoaderEnabled">
                                <input id="hp<?= ucfirst($loaderPage) ?>LoaderEnabled" type="checkbox" class="form-check-input m-0" data-homepage-setting="<?= $loaderPrefix ?>_enabled" value="1">
                                Show loader
                            </label>
                            <label for="hp<?= ucfirst($loaderPage) ?>LoaderStyle" class="mt-2">Loader design</label>
                            <select id="hp<?= ucfirst($loaderPage) ?>LoaderStyle" class="form-select" data-homepage-setting="<?= $loaderPrefix ?>_style">
                                <option value="heart">Heart — romantic heartbeat</option>
                                <option value="rings">Rings — wedding bands</option>
                                <option value="petals">Petals — floral bloom</option>
                                <option value="bouquet">Bouquet — bridal flowers</option>
                                <option value="diamond">Diamond — engagement sparkle</option>
                                <option value="champagne">Champagne — wedding toast</option>
                                <option value="bells">Bells — ceremony bells</option>
                                <option value="dove">Dove — symbols of love</option>
                                <option value="cake">Cake — wedding cake</option>
                                <option value="confetti">Confetti — celebration</option>
                            </select>
                            <label for="hp<?= ucfirst($loaderPage) ?>LoaderText" class="mt-2">Message</label>
                            <input id="hp<?= ucfirst($loaderPage) ?>LoaderText" class="form-control" maxlength="180" data-homepage-setting="<?= $loaderPrefix ?>_text">
                        </div>
                    <?php endforeach; ?>
                    <hr>
                    <h4 id="bookingContent">Booking &amp; Services Section Content</h4>
                    <p class="text-muted small">Edit these headings and descriptions. Changes are saved in MySQL and shown on the customer Services and Book Now pages.</p>
                    <div class="row g-3">
                        <div class="col-md-6"><label for="hpBookingThemeTitle">Choose Your Wedding Theme heading</label><input id="hpBookingThemeTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpBookingThemeOptions">Wedding theme choices (one per line)</label><textarea id="hpBookingThemeOptions" class="form-control" rows="4" placeholder="Garden Romance&#10;Tropical Beach&#10;Royal Luxury&#10;Modern Elegant"></textarea></div>
                        <div class="col-md-6"><label for="hpFreebiesTitle">Exclusive Wedding Freebies heading</label><input id="hpFreebiesTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpFreebiesDescription">Exclusive Wedding Freebies description</label><textarea id="hpFreebiesDescription" class="form-control" rows="2"></textarea></div>
                        <div class="col-12"><label for="hpFreebiesItems">Exclusive Wedding Freebies items (one per line)</label><textarea id="hpFreebiesItems" class="form-control" rows="4" placeholder="Free Wedding Cake&#10;Bridal Car Service&#10;Floral Entrance Styling"></textarea></div>
                        <div class="col-12"><h4 id="landingContent" class="mt-2">Landing Page Sections</h4><p class="text-muted small">Edit the visual sections on the public Index and signed-in Home pages.</p></div>
                        <div class="col-12">
                            <h5 class="mt-2">Home &amp; Index Wedding Carousel</h5>
                            <p class="text-muted small">Choose the carousel layout independently for Home and Index. Each page keeps using its published wedding photos; this setting changes the carousel style only.</p>
                        </div>
                        <?php foreach ([
                            'home' => ['Home page', 'home_carousel_style'],
                            'index' => ['Public Index page', 'index_carousel_style'],
                        ] as $carouselPage => [$carouselLabel, $carouselSetting]): ?>
                            <div class="col-md-6">
                                <div class="border rounded-3 p-3 h-100">
                                    <h6><?= htmlspecialchars($carouselLabel, ENT_QUOTES, 'UTF-8') ?></h6>
                                    <label for="hp<?= ucfirst($carouselPage) ?>CarouselStyle">Carousel design</label>
                                    <select id="hp<?= ucfirst($carouselPage) ?>CarouselStyle" class="form-select" data-homepage-setting="<?= htmlspecialchars($carouselSetting, ENT_QUOTES, 'UTF-8') ?>">
                                        <option value="orbit">Orbit — circular rotation</option>
                                        <option value="depth">Depth — 3D featured cards</option>
                                        <option value="stack">Stack — layered cards</option>
                                        <option value="slider">Slider — one photo at a time</option>
                                        <option value="filmstrip">Filmstrip — horizontal preview</option>
                                        <option value="mosaic">Mosaic — editorial grid</option>
                                        <option value="ribbon">Ribbon — flowing ribbon</option>
                                        <option value="coverflow">Coverflow — angled cover cards</option>
                                        <option value="fade">Fade — cinematic crossfade</option>
                                        <option value="wheel">Wheel — elegant turning wheel</option>
                                    </select>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <div class="col-md-6"><label for="hpInspirationEyebrow">Inspiration eyebrow</label><input id="hpInspirationEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpInspirationTitle">Inspiration title</label><input id="hpInspirationTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpInspirationTitleAccent">Inspiration title accent</label><input id="hpInspirationTitleAccent" class="form-control" maxlength="180"></div>
                        <div class="col-12"><label for="hpInspirationDescription">Inspiration description</label><textarea id="hpInspirationDescription" class="form-control" rows="2"></textarea></div>
                        <div class="col-12"><h5 class="mt-2">Homepage &amp; Hero Images</h5><p class="text-muted small">Choose a PNG, JPG, or WebP image up to 4 MB for each listed section. Uploads use the existing uploads/gallery folder and are saved to MySQL.</p></div>
                        <?php foreach ([
                            'home_hero_image' => 'Home page hero image',
                            'index_hero_image' => 'Public Index hero image',
                            'services_hero_image' => 'Services page hero image',
                            'contact_hero_image' => 'Contact page hero image',
                            'booking_hero_image' => 'Book Now page hero image',
                            'about_image' => 'About ' . app_site_name() . ' image',
                            'story_image' => 'Our Story image',
                            'mission_image' => 'Our Mission image',
                            'vision_image' => 'Our Vision image',
                            'inspiration_image_1' => 'Inspiration carousel — 01 / The Ceremony',
                            'inspiration_image_2' => 'Inspiration carousel — 02 / The Celebration',
                            'inspiration_image_3' => 'Inspiration carousel — 03 / The Bride',
                            'inspiration_image_4' => 'Inspiration carousel — 04 / The Setting',
                            'inspiration_image_5' => 'Inspiration carousel — 05 / The Details',
                            'inspiration_image_6' => 'Inspiration carousel — 06 / The Moment',
                            'inspiration_image_7' => 'Inspiration carousel — 07 / The Island',
                            'inspiration_image_8' => 'Inspiration carousel — 08 / The Experience',
                            'experience_image' => 'Every love story section',
                            'isla_image_1' => 'Isla Experience — Exceptional Venues',
                            'isla_image_2' => 'Isla Experience — Signature Packages',
                            'isla_image_3' => 'Isla Experience — Personalized Planning',
                            'promise_image' => 'Our Promise section',
                        ] as $imageKey => $imageLabel): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="border rounded-3 p-3 h-100">
                                    <label class="d-block mb-2"><?= htmlspecialchars($imageLabel, ENT_QUOTES, 'UTF-8') ?></label>
                                    <img data-homepage-image-preview="<?= htmlspecialchars($imageKey, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($imageLabel, ENT_QUOTES, 'UTF-8') ?>" hidden style="width:100%;height:130px;object-fit:cover">
                                    <input class="form-control mt-2" type="file" accept="image/png,image/jpeg,image/webp" data-homepage-image-file="<?= htmlspecialchars($imageKey, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="button" class="btn btn-outline-secondary btn-sm mt-2" data-homepage-image-upload="<?= htmlspecialchars($imageKey, ENT_QUOTES, 'UTF-8') ?>"><i class="fas fa-upload" aria-hidden="true"></i> Upload Image</button>
                                    <p class="small mt-2 mb-0" role="status" data-homepage-image-status="<?= htmlspecialchars($imageKey, ENT_QUOTES, 'UTF-8') ?>"></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <div class="col-md-6"><label for="hpExperienceEyebrow">Experience eyebrow</label><input id="hpExperienceEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpExperienceLabel">Experience number/label</label><input id="hpExperienceLabel" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpExperienceTitle">Experience title</label><input id="hpExperienceTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpExperienceTitleAccent">Experience title accent</label><input id="hpExperienceTitleAccent" class="form-control" maxlength="180"></div>
                        <div class="col-12"><label for="hpExperienceDescription">Experience description</label><textarea id="hpExperienceDescription" class="form-control" rows="2"></textarea></div>
                        <div class="col-md-6"><label for="hpIslaEyebrow">Isla Experience eyebrow</label><input id="hpIslaEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpIslaTitle">Isla Experience title</label><input id="hpIslaTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpIslaTitleAccent">Isla Experience title accent</label><input id="hpIslaTitleAccent" class="form-control" maxlength="180"></div>
                        <div class="col-12"><label for="hpIslaDescription">Isla Experience description</label><textarea id="hpIslaDescription" class="form-control" rows="2"></textarea></div>
                        <div class="col-md-6"><label for="hpPromiseEyebrow">Promise eyebrow</label><input id="hpPromiseEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpPromiseTitle">Promise title</label><input id="hpPromiseTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpPromiseTitleAccent">Promise title accent</label><input id="hpPromiseTitleAccent" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpPromiseTitleFinal">Promise title final line</label><input id="hpPromiseTitleFinal" class="form-control" maxlength="180"></div>
                        <div class="col-12"><label for="hpPromiseDescription">Promise description</label><textarea id="hpPromiseDescription" class="form-control" rows="2"></textarea></div>
                        <div class="col-md-6"><label for="hpFreebiesEyebrow">Exclusive Wedding Freebies eyebrow</label><input id="hpFreebiesEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpFeaturedEyebrow">Beautiful Moments eyebrow</label><input id="hpFeaturedEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpFeaturedTitle">Beautiful Moments heading</label><input id="hpFeaturedTitle" class="form-control" maxlength="180"></div>
                        <div class="col-12"><label for="hpFeaturedDescription">Beautiful Moments description</label><textarea id="hpFeaturedDescription" class="form-control" rows="2"></textarea></div>
                        <div class="col-12"><h4 id="aboutContent" class="mt-3">About — Our Story, Mission &amp; Vision</h4><p class="text-muted small">Edit the About section copy and the three cards shown on the customer Home page.</p></div>
                        <div class="col-md-6"><label for="hpAboutEyebrow">About eyebrow</label><input id="hpAboutEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpAboutTitle">About heading</label><input id="hpAboutTitle" class="form-control" maxlength="180"></div>
                        <div class="col-12"><label for="hpAboutDescription">About description</label><textarea id="hpAboutDescription" class="form-control" rows="3" maxlength="1000"></textarea></div>
                        <div class="col-md-6"><label for="hpStoryTitle">Our Story heading</label><input id="hpStoryTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpStoryDescription">Our Story text</label><textarea id="hpStoryDescription" class="form-control" rows="2" maxlength="1000"></textarea></div>
                        <div class="col-md-6"><label for="hpMissionTitle">Our Mission heading</label><input id="hpMissionTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpMissionDescription">Our Mission text</label><textarea id="hpMissionDescription" class="form-control" rows="2" maxlength="1000"></textarea></div>
                        <div class="col-md-6"><label for="hpVisionTitle">Our Vision heading</label><input id="hpVisionTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpVisionDescription">Our Vision text</label><textarea id="hpVisionDescription" class="form-control" rows="2" maxlength="1000"></textarea></div>
                        <div class="col-12"><h4 id="contactContent" class="mt-3">Contact Page — Get in Touch</h4><p class="text-muted small">These details appear on the public Contact Us page, including its contact section and footer. Save them with Save Website Content &amp; Theme.</p></div>
                        <div class="col-md-6"><label for="hpContactEyebrow">Section eyebrow</label><input id="hpContactEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpContactTitle">Section title</label><input id="hpContactTitle" class="form-control" maxlength="180"></div>
                        <div class="col-12"><label for="hpContactDescription">Introduction</label><textarea id="hpContactDescription" class="form-control" rows="2" maxlength="1000"></textarea></div>
                        <div class="col-md-4"><label for="hpContactLocation1">Location line 1</label><input id="hpContactLocation1" class="form-control" maxlength="180"></div>
                        <div class="col-md-4"><label for="hpContactLocation2">Location line 2</label><input id="hpContactLocation2" class="form-control" maxlength="180"></div>
                        <div class="col-md-4"><label for="hpContactLocation3">Location line 3</label><input id="hpContactLocation3" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpContactPhone1">Phone number 1</label><input id="hpContactPhone1" class="form-control" type="tel" maxlength="80"></div>
                        <div class="col-md-6"><label for="hpContactPhone2">Phone number 2</label><input id="hpContactPhone2" class="form-control" type="tel" maxlength="80"></div>
                        <div class="col-md-6"><label for="hpContactEmail1">Email address 1</label><input id="hpContactEmail1" class="form-control" type="email" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpContactEmail2">Email address 2</label><input id="hpContactEmail2" class="form-control" type="email" maxlength="180"></div>
                        <div class="col-md-4"><label for="hpContactHoursWeekdays">Weekday business hours</label><input id="hpContactHoursWeekdays" class="form-control" maxlength="180"></div>
                        <div class="col-md-4"><label for="hpContactHoursSaturday">Saturday business hours</label><input id="hpContactHoursSaturday" class="form-control" maxlength="180"></div>
                        <div class="col-md-4"><label for="hpContactHoursSunday">Sunday business hours</label><input id="hpContactHoursSunday" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpContactSocialTitle">Social links heading</label><input id="hpContactSocialTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpContactSocialDescription">Social links description</label><input id="hpContactSocialDescription" class="form-control" maxlength="300"></div>
                        <div class="col-md-4"><label for="hpContactFacebookUrl">Facebook URL</label><input id="hpContactFacebookUrl" class="form-control" type="url" maxlength="500"></div>
                        <div class="col-md-4"><label for="hpContactInstagramUrl">Instagram URL</label><input id="hpContactInstagramUrl" class="form-control" type="url" maxlength="500"></div>
                        <div class="col-md-4"><label for="hpContactTiktokUrl">TikTok URL</label><input id="hpContactTiktokUrl" class="form-control" type="url" maxlength="500"></div>
                    </div>
                    <hr>
                    <h4 id="testimonialContent">Happy Couples Testimonials</h4>
                    <div id="hpTestimonials" class="d-grid gap-2"><p class="text-muted">Loading testimonials...</p></div>
                    <button type="button" class="btn btn-outline-secondary mt-2" id="hpAddTestimonial"><i class="fas fa-plus"></i> Add testimonial</button>
                    <hr>
                    <h4 id="themeContent">Colors &amp; Fonts</h4>
                    <p class="text-muted small">Choose separate palettes for the customer website and admin panel in light and dark mode. Existing mode buttons, page content, and background animations remain in place.</p>
                    <div class="theme-preview-grid">
                        <?php foreach ([
                            'frontend_light' => 'Customer website · Light mode',
                            'frontend_dark' => 'Customer website · Dark mode',
                            'admin_light' => 'Admin panel · Light mode',
                            'admin_dark' => 'Admin panel · Dark mode',
                        ] as $previewKey => $previewLabel): ?>
                            <article class="theme-preview-card" data-theme-preview="<?= htmlspecialchars($previewKey, ENT_QUOTES, 'UTF-8') ?>">
                                <span><?= htmlspecialchars($previewLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                <h5 data-site-name-preview><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></h5>
                                <p>Your wedding, thoughtfully planned.</p>
                                <button type="button" class="theme-preview-button">Preview button</button>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <?php
                    $themePalettes = [
                        'frontend_light' => 'Customer website — Light mode',
                        'frontend_dark' => 'Customer website — Dark mode',
                        'admin_light' => 'Admin panel — Light mode',
                        'admin_dark' => 'Admin panel — Dark mode',
                    ];
                    $themeColorFields = [
                        'bg' => 'Page background',
                        'surface' => 'Cards and panels',
                        'text' => 'Body text',
                        'heading' => 'Headings',
                        'primary' => 'Buttons and links',
                        'accent' => 'Accent color',
                        'border' => 'Borders',
                    ];
                    ?>
                    <div class="theme-palette-grid">
                        <?php foreach ($themePalettes as $paletteKey => $paletteLabel): ?>
                            <fieldset class="theme-palette">
                                <legend><?= htmlspecialchars($paletteLabel, ENT_QUOTES, 'UTF-8') ?></legend>
                                <div class="theme-color-grid">
                                    <?php foreach ($themeColorFields as $colorKey => $colorLabel):
                                        $settingKey = 'theme_' . $paletteKey . '_' . $colorKey;
                                        $inputId = 'hpSetting_' . $settingKey;
                                    ?>
                                        <div>
                                            <label for="<?= htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($colorLabel, ENT_QUOTES, 'UTF-8') ?></label>
                                            <input id="<?= htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8') ?>" class="form-control form-control-color theme-color-input" type="color" value="#ffffff" data-homepage-setting="<?= htmlspecialchars($settingKey, ENT_QUOTES, 'UTF-8') ?>">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>
                        <?php endforeach; ?>
                    </div>
                    <p class="text-muted small mt-2">Customer website footer text follows the Body text color in the matching light or dark palette.</p>
                    <p class="text-muted small mt-2">The customer website logo and Home page brand title keep the fixed Great Vibes script style. The heading font setting applies to other headings.</p>
                    <div class="row g-3 mt-2">
                        <div class="col-md-6">
                            <label for="hpSetting_theme_frontend_font_body">Customer website body font</label>
                            <select id="hpSetting_theme_frontend_font_body" class="form-select" data-homepage-setting="theme_frontend_font_body">
                                <?php foreach ($themeFontOptions as $font): ?>
                                    <option value="<?= htmlspecialchars($font, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($font, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="hpSetting_theme_frontend_font_heading">Customer website heading font</label>
                            <select id="hpSetting_theme_frontend_font_heading" class="form-select" data-homepage-setting="theme_frontend_font_heading">
                                <?php foreach ($themeFontOptions as $font): ?>
                                    <option value="<?= htmlspecialchars($font, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($font, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="hpSetting_theme_admin_font_body">Admin panel body font</label>
                            <select id="hpSetting_theme_admin_font_body" class="form-select" data-homepage-setting="theme_admin_font_body">
                                <?php foreach ($themeFontOptions as $font): ?>
                                    <option value="<?= htmlspecialchars($font, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($font, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="hpSetting_theme_admin_font_heading">Admin panel heading font</label>
                            <select id="hpSetting_theme_admin_font_heading" class="form-select" data-homepage-setting="theme_admin_font_heading">
                                <?php foreach ($themeFontOptions as $font): ?>
                                    <option value="<?= htmlspecialchars($font, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($font, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <button type="button" class="save-btn mt-3" id="hpSaveContent"><i class="fas fa-save"></i> Save Website Content &amp; Theme</button>
                    <p id="hpSaveStatus" class="small mt-2" role="status"></p>
                    <p class="small text-muted mb-0">Wedding Packages are managed separately in the Packages category. Additional Wedding Services, Honeymoon Experience, and Special Romantic Extras are managed in the Services catalog. The Book Now freebies list is edited above. Service-specific freebies on the Services page are managed in each service record.</p>
                </div>
                <?php endif; ?>

                <!-- SERVICE MANAGEMENT -->
                <?php if (!$websiteContentPage): ?>
                <div class="settings-card">

                    <h3><i class="fas fa-ring"></i> Service Management</h3>

                    <div id="serviceStats" style="display: flex; flex-direction: column; gap: 12px; margin: 16px 0;">
                        <p style="text-align: center; color: #888;">Loading service data...</p>
                    </div>

                    <button class="save-btn" id="manageServicesBtn" style="background-color: #c84d72;">
                        <i class="fas fa-edit"></i> Manage Services
                    </button>

                </div>
                <?php endif; ?>

            </div>

        </main>

    </div>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>window.ISLA_HP_CSRF = <?php echo json_encode(admin_csrf_token()); ?>;</script>
    <script src="../js/notifications.js?v=20261210-a11y-stack"></script>
    <script src="../js/settings.js?v=20261222-home-loader-admin-save-fix"></script>
</body>

</html>
