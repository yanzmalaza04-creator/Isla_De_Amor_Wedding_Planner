<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/admin.php';
$islaAdminSession = admin_require_login();
?>
<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gallery | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Admin</title>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="csrf-token" content="<?= htmlspecialchars((string)admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/gallery.css?v=20261222-gallery-page-placement">
    <link rel="stylesheet" href="../css/notifications.css?v=20261210-shared-sidebar-counts">
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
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
                    <span><strong><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></strong><small>WEDDING ADMIN</small></span>
                </a>
            </div>
            <p class="sidebar-label">WORKSPACE</p>
            <nav class="sidebar-menu" aria-label="Workspace">
                <a href="Home_admin.php" <?= $isAdminPage('Home_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-chart-pie" aria-hidden="true"></i> Dashboard<?= $isAdminPage('Home_admin.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
                <a href="Bookings_admin.php" <?= $isAdminPage('Bookings_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-calendar-check" aria-hidden="true"></i> Bookings <span class="sidebar-count" data-sidebar-count="bookings" title="Pending bookings" hidden>0</span><?= $isAdminPage('Bookings_admin.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
                <a href="Calendar.php"<?= $isAdminPage('Calendar.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Booking Calendar<?= $isAdminPage('Calendar.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
                <a href="Customers.php" <?= $isAdminPage('Customers.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-user-group" aria-hidden="true"></i> Customers <span class="sidebar-count" data-sidebar-count="customers" title="Active customers" hidden>0</span><?= $isAdminPage('Customers.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
                <a href="Message.php" <?= $isAdminPage('Message.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-message" aria-hidden="true"></i> Messages <span class="sidebar-count message-badge" data-sidebar-count="messages" title="Unread customer messages" hidden>0</span><?= $isAdminPage('Message.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
                <a href="Services_admin.php" <?= $isAdminPage('Services_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-ring" aria-hidden="true"></i> Services<?= $isAdminPage('Services_admin.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
                <a href="Payments.php" <?= $isAdminPage('Payments.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-credit-card" aria-hidden="true"></i> Payments <span class="sidebar-count" data-sidebar-count="payments" title="Pending payments" hidden>0</span><?= $isAdminPage('Payments.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
                <a href="Reports.php" <?= $isAdminPage('Reports.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Reports<?= $isAdminPage('Reports.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
                <a href="Gallery.php" <?= $isAdminPage('Gallery.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-images" aria-hidden="true"></i> Gallery<?= $isAdminPage('Gallery.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
            </nav>
            <p class="sidebar-label sidebar-label-bottom">PREFERENCES</p>
            <nav class="sidebar-menu" aria-label="Preferences">
                <a href="../../index.php" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> View customer site</a>
                <a href="Website_Content.php" <?= $isAdminPage('Website_Content.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-palette" aria-hidden="true"></i> Website Content &amp; Theme<?= $isAdminPage('Website_Content.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
                <a href="Settings.php" <?= $isAdminPage('Settings.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-gear" aria-hidden="true"></i> Settings<?= $isAdminPage('Settings.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
                <a href="Backup.php" <?= $isAdminPage('Backup.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-database" aria-hidden="true"></i> Backup &amp; Recovery<?= $isAdminPage('Backup.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
                <a href="Logout.php" class="logout<?= $isAdminPage('Logout.php') ? ' active' : '' ?>" <?= $isAdminPage('Logout.php') ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Log out<?= $isAdminPage('Logout.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
            </nav>
            <div class="sidebar-footer">
                <span class="status-dot" aria-hidden="true"></span>
                <span><strong>Workspace active</strong><small><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> · Siargao</small></span>
            </div>
        </aside>
<!-- MAIN -->
        <main class="gallery-section admin-page-content">

            <!-- HEADER -->
            <div class="section-header admin-page-header">

                <div>
                    <h1>Gallery</h1>
                    <p class="subtitle">Manage the wedding moments shown on your customer site.</p>
                </div>

                <button class="add-btn" type="button">
                    <i class="fas fa-plus"></i> Upload Image
                </button>
                <button class="add-btn gallery-organize-btn" id="galleryOrganizeFolders" type="button">
                    <i class="fas fa-folder-tree" aria-hidden="true"></i> Organize folders
                </button>
                <input type="file" id="imageUpload" accept="image/*" multiple hidden>

            </div>

            <!-- FILTER NAV -->
            <section class="gallery-overview" aria-label="Gallery summary">
                <article class="gallery-stat">
                    <span>Total photos</span>
                    <strong id="galleryTotalCount">0</strong>
                </article>
                <article class="gallery-stat">
                    <span>Published</span>
                    <strong id="galleryPublishedCount">0</strong>
                </article>
                <article class="gallery-stat">
                    <span>Archived</span>
                    <strong id="galleryArchivedCount">0</strong>
                </article>
            </section>

            <div class="gallery-navbar">
                <div class="gallery-category-filters" id="galleryCategoryFilters" aria-label="Filter by wedding category">
                    <button class="nav-btn active" type="button" data-category="All">All photos</button>
                </div>
                <div class="gallery-controls">
                    <label class="visually-hidden" for="gallerySearch">Search wedding photos</label>
                    <input id="gallerySearch" type="search" placeholder="Search wedding photos...">
                    <label class="visually-hidden" for="galleryStatusFilter">Filter by publication status</label>
                    <select id="galleryStatusFilter">
                        <option value="all">All statuses</option>
                        <option value="published">Published</option>
                        <option value="archived">Archived</option>
                    </select>
                </div>
            </div>

            <!-- GALLERY GRID -->
            <div class="gallery-grid" id="galleryGrid">
                <p class="empty-gallery">Loading gallery...</p>
            </div>

            <div class="gallery-preview-modal" id="galleryPreviewModal" hidden aria-hidden="true">
                <div class="gallery-preview-backdrop" data-gallery-preview-close></div>
                <section class="gallery-preview-dialog" role="dialog" aria-modal="true" aria-labelledby="galleryPreviewTitle" tabindex="-1">
                    <button class="gallery-preview-close" type="button" id="galleryPreviewClose" aria-label="Close photo preview">&times;</button>
                    <img id="galleryPreviewImage" src="" alt="">
                    <div class="gallery-preview-caption">
                        <span class="badge gallery-category-badge" id="galleryPreviewCategory"></span>
                        <h2 id="galleryPreviewTitle"></h2>
                        <p id="galleryPreviewStatus"></p>
                        <form class="gallery-edit-form" id="galleryEditForm">
                            <label for="galleryEditTitle">Photo title</label>
                            <input id="galleryEditTitle" name="title" maxlength="180" required>
                            <label for="galleryEditCategory">Wedding category</label>
                            <input id="galleryEditCategory" name="category" maxlength="100" required>
                            <label for="galleryEditAlt">Accessible photo description</label>
                            <input id="galleryEditAlt" name="alt" maxlength="255">
                            <div class="gallery-page-placement">
                                <strong>Publish on website pages</strong>
                                <label><input id="galleryShowIndex" name="show_index" type="checkbox" value="1"> Display on Public Index</label>
                                <label><input id="galleryShowHome" name="show_home" type="checkbox" value="1"> Display on signed-in Home</label>
                            </div>
                            <button class="gallery-save-details-button" type="submit">Save photo details</button>
                        </form>
                    </div>
                </section>
            </div>

        </main>

    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script src="../js/notifications.js?v=20261210-a11y-stack"></script>
    <script src="../js/gallery.js?v=20261222-gallery-page-placement"></script>
</body>

</html>
