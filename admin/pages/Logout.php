<?php

declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/admin.php';
$admin = admin_require_login(true);
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log out | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Admin</title>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/dashboard.css?v=20261202-ocean-dark-5">
    <link rel="stylesheet" href="../css/logout.css?v=20261211-wedding-chase">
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
                <a href="Home_admin.php" <?= $isAdminPage('Home_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-chart-pie" aria-hidden="true"></i> Dashboard<?= $isAdminPage('Home_admin.php') ? ' <span class="nav-current" aria-hidden="true">ÃƒÂ¢Ã¢â‚¬â€Ã‚Â</span>' : '' ?></a>
                <a href="Bookings_admin.php" <?= $isAdminPage('Bookings_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-calendar-check" aria-hidden="true"></i> Bookings <span class="sidebar-count" data-sidebar-count="bookings" title="Pending bookings" hidden>0</span><?= $isAdminPage('Bookings_admin.php') ? ' <span class="nav-current" aria-hidden="true">ÃƒÂ¢Ã¢â‚¬â€Ã‚Â</span>' : '' ?></a>
                <a href="Calendar.php"<?= $isAdminPage('Calendar.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Booking Calendar<?= $isAdminPage('Calendar.php') ? ' <span class="nav-current" aria-hidden="true">ÃƒÂ¢Ã¢â‚¬â€Ã‚Â</span>' : '' ?></a>
                <a href="Customers.php" <?= $isAdminPage('Customers.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-user-group" aria-hidden="true"></i> Customers <span class="sidebar-count" data-sidebar-count="customers" title="Active customers" hidden>0</span><?= $isAdminPage('Customers.php') ? ' <span class="nav-current" aria-hidden="true">ÃƒÂ¢Ã¢â‚¬â€Ã‚Â</span>' : '' ?></a>
                <a href="Message.php" <?= $isAdminPage('Message.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-message" aria-hidden="true"></i> Messages <span class="sidebar-count message-badge" data-sidebar-count="messages" title="Unread customer messages" hidden>0</span><?= $isAdminPage('Message.php') ? ' <span class="nav-current" aria-hidden="true">ÃƒÂ¢Ã¢â‚¬â€Ã‚Â</span>' : '' ?></a>
                <a href="Services_admin.php" <?= $isAdminPage('Services_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-ring" aria-hidden="true"></i> Services<?= $isAdminPage('Services_admin.php') ? ' <span class="nav-current" aria-hidden="true">ÃƒÂ¢Ã¢â‚¬â€Ã‚Â</span>' : '' ?></a>
                <a href="Payments.php" <?= $isAdminPage('Payments.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-credit-card" aria-hidden="true"></i> Payments <span class="sidebar-count" data-sidebar-count="payments" title="Pending payments" hidden>0</span><?= $isAdminPage('Payments.php') ? ' <span class="nav-current" aria-hidden="true">ÃƒÂ¢Ã¢â‚¬â€Ã‚Â</span>' : '' ?></a>
                <a href="Reports.php" <?= $isAdminPage('Reports.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Reports<?= $isAdminPage('Reports.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Gallery.php" <?= $isAdminPage('Gallery.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-images" aria-hidden="true"></i> Gallery<?= $isAdminPage('Gallery.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
            </nav>
            <p class="sidebar-label sidebar-label-bottom">PREFERENCES</p>
            <nav class="sidebar-menu" aria-label="Preferences">
                <a href="../../index.php" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> View customer site</a>
                <a href="Website_Content.php" <?= $isAdminPage('Website_Content.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-palette" aria-hidden="true"></i> Website Content &amp; Theme<?= $isAdminPage('Website_Content.php') ? ' <span class="nav-current" aria-hidden="true">ÃƒÂ¢Ã¢â‚¬â€Ã‚Â</span>' : '' ?></a>
                <a href="Settings.php" <?= $isAdminPage('Settings.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-gear" aria-hidden="true"></i> Settings<?= $isAdminPage('Settings.php') ? ' <span class="nav-current" aria-hidden="true">ÃƒÂ¢Ã¢â‚¬â€Ã‚Â</span>' : '' ?></a>
                <a href="Backup.php" <?= $isAdminPage('Backup.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-database" aria-hidden="true"></i> Backup &amp; Recovery<?= $isAdminPage('Backup.php') ? ' <span class="nav-current" aria-hidden="true">ÃƒÂ¢Ã¢â‚¬â€Ã‚Â</span>' : '' ?></a>
                <a href="Logout.php" class="logout<?= $isAdminPage('Logout.php') ? ' active' : '' ?>" <?= $isAdminPage('Logout.php') ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Log out <span class="nav-current" aria-hidden="true">&#9679;</span></a>
            </nav>
            <div class="sidebar-footer">
                <span class="status-dot" aria-hidden="true"></span>
                <span><strong>Workspace active</strong><small><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> &middot; Siargao</small></span>
            </div>
        </aside>
<main class="admin-page-content logout-page">
            <header class="admin-page-header">
                <div>
                    <h1>Log out</h1>
                    <p>End your administrator session securely</p>
                </div>
            </header>
            <section class="logout-card" aria-labelledby="logoutTitle">
                <div class="logout-icon"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i></div>
                <h2 id="logoutTitle">Are you sure you want to log out?</h2>
                <p>You will be redirected to the administrator login page.</p>
                <div class="logout-actions">
                    <a href="Admin_Logout.php" class="confirm-btn" id="confirmAdminLogout">Yes, Log out</a>
                    <a href="Home_admin.php" class="cancel-btn">Cancel</a>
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
        </main>
    </div>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="../js/notifications.js?v=20261210-a11y-stack"></script>
    <script src="../js/logout.js?v=20261211-wedding-chase"></script>
</body>

</html>
