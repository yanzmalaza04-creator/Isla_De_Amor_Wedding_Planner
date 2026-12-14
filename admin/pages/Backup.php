<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/admin.php';
$admin = admin_require_login();
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Backup & Recovery | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/dashboard.css?v=20261202-ocean-dark-5">
    <link rel="stylesheet" href="../css/backup.css?v=20261210-sidebar-shared">
    <link rel="stylesheet" href="../css/notifications.css?v=20261210-shared-sidebar-counts">
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
    <script src="../js/delete-confirm.js?v=20261210-shared-confirm-focus-fallback"></script>
</head>

<body class="admin-page">
    <div class="admin-container"><?php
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
                <a href="Home_admin.php" <?= $isAdminPage('Home_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-chart-pie" aria-hidden="true"></i> Dashboard<?= $isAdminPage('Home_admin.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Bookings_admin.php" <?= $isAdminPage('Bookings_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-calendar-check" aria-hidden="true"></i> Bookings <span class="sidebar-count" data-sidebar-count="bookings" title="Pending bookings" hidden>0</span><?= $isAdminPage('Bookings_admin.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Calendar.php"<?= $isAdminPage('Calendar.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Booking Calendar<?= $isAdminPage('Calendar.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Customers.php" <?= $isAdminPage('Customers.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-user-group" aria-hidden="true"></i> Customers <span class="sidebar-count" data-sidebar-count="customers" title="Active customers" hidden>0</span><?= $isAdminPage('Customers.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Message.php" <?= $isAdminPage('Message.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-message" aria-hidden="true"></i> Messages <span class="sidebar-count message-badge" data-sidebar-count="messages" title="Unread customer messages" hidden>0</span><?= $isAdminPage('Message.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Services_admin.php" <?= $isAdminPage('Services_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-ring" aria-hidden="true"></i> Services<?= $isAdminPage('Services_admin.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Payments.php" <?= $isAdminPage('Payments.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-credit-card" aria-hidden="true"></i> Payments <span class="sidebar-count" data-sidebar-count="payments" title="Pending payments" hidden>0</span><?= $isAdminPage('Payments.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Reports.php" <?= $isAdminPage('Reports.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Reports<?= $isAdminPage('Reports.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Gallery.php" <?= $isAdminPage('Gallery.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-images" aria-hidden="true"></i> Gallery<?= $isAdminPage('Gallery.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
            </nav>
            <p class="sidebar-label sidebar-label-bottom">PREFERENCES</p>
            <nav class="sidebar-menu" aria-label="Preferences">
                <a href="../../index.php" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> View customer site</a>
                <a href="Website_Content.php" <?= $isAdminPage('Website_Content.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-palette" aria-hidden="true"></i> Website Content &amp; Theme<?= $isAdminPage('Website_Content.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Settings.php" <?= $isAdminPage('Settings.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-gear" aria-hidden="true"></i> Settings<?= $isAdminPage('Settings.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Backup.php" <?= $isAdminPage('Backup.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-database" aria-hidden="true"></i> Backup &amp; Recovery<?= $isAdminPage('Backup.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Logout.php" class="logout<?= $isAdminPage('Logout.php') ? ' active' : '' ?>" <?= $isAdminPage('Logout.php') ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Log out<?= $isAdminPage('Logout.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
            </nav>
            <div class="sidebar-footer">
                <span class="status-dot" aria-hidden="true"></span>
                <span><strong>Workspace active</strong><small><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Â· Siargao</small></span>
            </div>
        </aside>
<main class="admin-page-content backup-page">
            <header class="admin-page-header">
                <div>
                    <h1>Backup &amp; Recovery</h1>
                    <p>Protect your wedding planner data and uploaded files</p>
                </div><span class="backup-secure"><i class="fa fa-shield-halved"></i> Admin protected</span>
            </header>
            <div class="backup-warning"><i class="fa fa-circle-info"></i>
                <div><strong>Before restoring:</strong> restoring an older database can overwrite newer bookings and payments. This build supports secure backup creation, download and integrity verification. Database restore is deliberately guided through phpMyAdmin after a safety backup.</div>
            </div>
            <section class="backup-options">
                <article><i class="fa fa-database"></i>
                    <h3>Database backup</h3>
                    <p>Export all detected MySQL base tables and records to SQL.</p><button data-type="database" class="backup-create">Create database backup</button>
                </article>
                <article><i class="fa fa-folder-open"></i>
                    <h3>Uploaded files</h3>
                    <p>Archive the uploads folder while retaining its folder structure.</p><button data-type="files" class="backup-create">Back up uploaded files</button>
                </article>
                <article><i class="fa fa-box-archive"></i>
                    <h3>Full project data</h3>
                    <p>Combine the database export, uploaded files and a manifest.</p><button data-type="full" class="backup-create">Create full backup</button>
                </article>
            </section>
            <section class="backup-reset-card" aria-labelledby="resetHeading">
                <div class="backup-reset-copy"><span class="backup-reset-badge"><i class="fa fa-triangle-exclamation"></i> Destructive action</span>
                    <h2 id="resetHeading">Reset System Test Data</h2>
                    <p>Clear customer accounts, bookings, booking items, payments, invitations and RSVP responses, messages, favorites, user settings, notifications, and booking history. Admin accounts, services, packages, gallery/catalog images, website content and testimonials will be preserved.</p>
                    <p><strong>A full database + uploads safety backup is created automatically before reset.</strong> Customer profile photos are removed; catalog and gallery images remain.</p>
                </div><button type="button" id="backupResetData" class="backup-reset-button"><i class="fa fa-broom"></i> Reset Test Data</button>
            </section>
            <section class="backup-history">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h2>Backup history</h2>
                        <p>Backups are stored in a private, access-blocked folder.</p>
                    </div><button class="backup-refresh" id="backupRefresh"><i class="fa fa-rotate"></i> Refresh</button>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Backup file</th>
                                <th>Created</th>
                                <th>Size</th>
                                <th>Integrity</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="backupRows">
                            <tr>
                                <td colspan="5">Loadingâ€¦</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <p class="backup-note"><strong>Automatic schedule:</strong> Local XAMPP does not run scheduled backups automatically. Configure Windows Task Scheduler to call a protected CLI script or schedule backups through your hosting control panel. No future backup is shown as successful until it actually runs.</p>
        </main>
    </div>
    <script>
        window.ISLA_ADMIN_CSRF = <?= json_encode(admin_csrf_token()) ?>;
    </script>
    <script src="../js/notifications.js?v=20261210-a11y-stack"></script>
    <script src="../js/backup.js?v=20261210-shared-confirmation"></script>
</body>

</html>
