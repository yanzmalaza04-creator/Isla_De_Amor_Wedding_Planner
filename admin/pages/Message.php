<?php

/**
 * ADMIN/pages/Message.php
 * Customer Messages Admin Page
 */

require_once dirname(__DIR__, 2) . '/config/admin.php';
$islaAdminSession = admin_require_login(true);
$csrfToken = admin_csrf_token();

?>
<!doctype html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta
        name="csrf-token"
        content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

    <title>Messages | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Admin</title>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">

    <!-- Bootstrap -->


    <!-- Admin CSS -->







    <!-- Font Awesome -->



    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/messages.css?v=20261202-ocean-dark-5">
    <link rel="stylesheet" href="../css/notifications.css?v=20261210-shared-sidebar-counts">
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
    <script src="../js/delete-confirm.js?v=20261210-shared-confirm-focus-fallback"></script>
</head>



<body class="admin-page <?= htmlspecialchars((string)($islaAdminSession['role'] ?? 'admin'), ENT_QUOTES, 'UTF-8') === 'staff' ? 'admin-role-staff' : 'admin-role-admin' ?>">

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
                <a class="brand-lockup" href="<?= $islaAdminSession['role'] === 'staff' ? 'Bookings_admin.php' : 'Home_admin.php' ?>">
                    <img src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>" alt="" data-electric-logo="true">
                    <span><strong><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></strong><small>WEDDING ADMIN</small></span>
                </a>
            </div>
            <p class="sidebar-label">WORKSPACE</p>
            <?php if ($islaAdminSession['role'] === 'staff'): ?>
            <nav class="sidebar-menu"><a href="Bookings_admin.php">Bookings</a><a href="Message.php" aria-current="page">Inquiries</a><a href="Admin_Logout.php">Sign out</a></nav>
<?php else: ?><nav class="sidebar-menu" aria-label="Workspace">
                <a href="Home_admin.php" <?= $isAdminPage('Home_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-chart-pie" aria-hidden="true"></i> Dashboard<?= $isAdminPage('Home_admin.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Bookings_admin.php" <?= $isAdminPage('Bookings_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-calendar-check" aria-hidden="true"></i> Bookings <span class="sidebar-count" data-sidebar-count="bookings" title="Pending bookings" hidden>0</span><?= $isAdminPage('Bookings_admin.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Calendar.php"<?= $isAdminPage('Calendar.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Booking Calendar<?= $isAdminPage('Calendar.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Customers.php" <?= $isAdminPage('Customers.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-user-group" aria-hidden="true"></i> Customers <span class="sidebar-count" data-sidebar-count="customers" title="Active customers" hidden>0</span><?= $isAdminPage('Customers.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Message.php" <?= $isAdminPage('Message.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-message" aria-hidden="true"></i> Messages <span class="sidebar-count message-badge" data-sidebar-count="messages" title="Unread customer messages" hidden>0</span><?= $isAdminPage('Message.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Services_admin.php" <?= $isAdminPage('Services_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-ring" aria-hidden="true"></i> Services<?= $isAdminPage('Services_admin.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Payments.php" <?= $isAdminPage('Payments.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-credit-card" aria-hidden="true"></i> Payments <span class="sidebar-count" data-sidebar-count="payments" title="Pending payments" hidden>0</span><?= $isAdminPage('Payments.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Reports.php" <?= $isAdminPage('Reports.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Reports<?= $isAdminPage('Reports.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Gallery.php" <?= $isAdminPage('Gallery.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-images" aria-hidden="true"></i> Gallery<?= $isAdminPage('Gallery.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
            </nav>
            <p class="sidebar-label sidebar-label-bottom">PREFERENCES</p>
            <nav class="sidebar-menu" aria-label="Preferences">
                <a href="../../index.php" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> View customer site</a>
                <a href="Website_Content.php" <?= $isAdminPage('Website_Content.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-palette" aria-hidden="true"></i> Website Content &amp; Theme<?= $isAdminPage('Website_Content.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Settings.php" <?= $isAdminPage('Settings.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-gear" aria-hidden="true"></i> Settings<?= $isAdminPage('Settings.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Backup.php" <?= $isAdminPage('Backup.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-database" aria-hidden="true"></i> Backup &amp; Recovery<?= $isAdminPage('Backup.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
                <a href="Logout.php" class="logout<?= $isAdminPage('Logout.php') ? ' active' : '' ?>" <?= $isAdminPage('Logout.php') ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Log out<?= $isAdminPage('Logout.php') ? ' <span class="nav-current" aria-hidden="true">&#9679;</span>' : '' ?></a>
            </nav>
            <?php endif; ?><div class="sidebar-footer">
                <span class="status-dot" aria-hidden="true"></span>
                <span><strong>Workspace active</strong><small><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> &middot; Siargao</small></span>
            </div>
        </aside>
<script>
    window.ISLA_ADMIN_NOTIFICATION_HOOKS = {
        enabled: <?= $islaAdminSession['role'] === 'staff' ? 'false' : 'true' ?>
    };
        </script>


        <main class="main-content admin-page-content">

            <!-- TOPBAR -->
            <header class="topbar messages-topbar admin-page-header">

                <div class="messages-heading">
                    <div class="breadcrumb-line">
                        <span>Workspace</span>
                        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                        <strong>Messages</strong>
                    </div>
                    <h1>Customer Messages</h1>
                    <p>View and reply to inquiries sent from the customer Contact page.</p>
                </div>

                <div class="messages-topbar-tools" aria-label="Page controls"></div>

            </header>

            <!-- MESSAGES SECTION -->
            <section class="messages-section p-3">

                <div class="messages-layout">

                    <!-- CONTACT LIST -->
                    <div class="contacts-panel"></div>

                    <!-- CHAT PANEL -->
                    <div class="chat-panel">

                        <!-- CHAT HEADER -->
                        <div class="chat-header">

                            <div class="customer-profile-card">

                                <div class="avatar customer-profile-avatar">
                                    ?
                                </div>

                                <div class="customer-profile-details">

                                    <h3>Inbox</h3>

                                    <span class="customer-profile-email">
                                        Select a conversation
                                    </span>

                                </div>

                            </div>

                            <div class="customer-profile-phone"></div>

                        </div>

                        <!-- CHAT BODY -->
                        <div class="chat-body"></div>

                        <!-- CHAT FOOTER -->
                        <div class="chat-footer">

                            <div class="chat-compose-tools">

                                <!-- EMOJI BUTTON -->
                                <button
                                    type="button"
                                    id="toggleEmoji"
                                    class="emoji-toggle"
                                    aria-expanded="false"
                                    aria-controls="emojiPicker"
                                    aria-label="Choose an emoji"
                                    title="Choose an emoji">

                                    <i class="fa-regular fa-face-smile"></i>

                                    <span>Emoji</span>

                                </button>

                                <!-- EMOJI PICKER -->
                                <div
                                    id="emojiPicker"
                                    class="emoji-picker"
                                    role="group"
                                    aria-label="Choose an emoji"
                                    hidden>

                                    <button type="button" class="emoji-choice" data-emoji="ðŸ˜Š" aria-label="smiling face">ðŸ˜Š</button>

                                    <button type="button" class="emoji-choice" data-emoji="ðŸ˜" aria-label="heart eyes">ðŸ˜</button>

                                    <button type="button" class="emoji-choice" data-emoji="ðŸ¥°" aria-label="smiling face with hearts">ðŸ¥°</button>

                                    <button type="button" class="emoji-choice" data-emoji="â¤ï¸" aria-label="red heart">â¤ï¸</button>

                                    <button type="button" class="emoji-choice" data-emoji="ðŸ’•" aria-label="two hearts">ðŸ’•</button>

                                    <button type="button" class="emoji-choice" data-emoji="ðŸ’" aria-label="bouquet">ðŸ’</button>

                                    <button type="button" class="emoji-choice" data-emoji="ðŸ’" aria-label="ring">ðŸ’</button>

                                    <button type="button" class="emoji-choice" data-emoji="âœ¨" aria-label="sparkles">âœ¨</button>

                                    <button type="button" class="emoji-choice" data-emoji="ðŸŽ‰" aria-label="party popper">ðŸŽ‰</button>

                                    <button type="button" class="emoji-choice" data-emoji="ðŸ™" aria-label="folded hands">ðŸ™</button>

                                    <button type="button" class="emoji-choice" data-emoji="ðŸ‘" aria-label="thumbs up">ðŸ‘</button>

                                    <button type="button" class="emoji-choice" data-emoji="ðŸŒ¸" aria-label="cherry blossom">ðŸŒ¸</button>

                                </div>

                            </div>

                            <!-- REPLY INPUT -->
                            <textarea
                                id="replyMessage"
                                class="form-control"
                                rows="2"
                                placeholder="Write a reply..."
                                aria-label="Write a reply"></textarea>

                            <!-- SEND REPLY -->
                            <button
                                class="btn btn-primary mt-2"
                                id="sendMessage"
                                type="button">

                                <i class="fa-solid fa-paper-plane"></i>

                                Send reply

                            </button>

                        </div>

                    </div>

                </div>

            </section>

        </main>

    </div>

    <!-- JAVASCRIPT -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script src="../js/notifications.js?v=20261210-a11y-stack"></script>
    <script src="../js/messages.js?v=20261210-shared-delete-confirm"></script>

</body>

</html>
