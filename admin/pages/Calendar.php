<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/admin.php';
admin_require_login();
$currentAdminPage = 'Calendar.php';
$isAdminPage = static fn(string $page): bool => $currentAdminPage === $page;
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Booking Calendar | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Admin</title>
    <link rel="icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/bookings.css?v=20261210-nav-indicator">
    <link rel="stylesheet" href="../css/notifications.css?v=20261210-shared-sidebar-counts">
    <link rel="stylesheet" href="../../api/theme.css.php">
    <link rel="stylesheet" href="../css/calendar.css?v=20261210-notification-toast-dark">
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <script src="../js/delete-confirm.js?v=20261210-shared-confirm-focus-fallback"></script>
</head>

<body class="admin-page">
    <div class="admin-container">
        <button class="sidebar-toggle" type="button" aria-controls="adminSidebar" aria-expanded="false" aria-label="Open admin navigation"><i class="fa-solid fa-bars"></i></button><button class="sidebar-backdrop" type="button" aria-label="Close admin navigation" hidden></button>
        <aside class="sidebar" id="adminSidebar" aria-label="Admin navigation">
            <div class="logo-section"><a class="brand-lockup" href="Home_admin.php"><img src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>" alt=""><span><strong><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></strong><small>WEDDING ADMIN</small></span></a></div>
            <p class="sidebar-label">WORKSPACE</p>
            <nav class="sidebar-menu" aria-label="Workspace"><a href="Home_admin.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a><a href="Bookings_admin.php"><i class="fa-regular fa-calendar-check"></i> Bookings <span class="sidebar-count" data-sidebar-count="bookings" hidden>0</span></a><a class="active" href="Calendar.php" aria-current="page"><i class="fa-solid fa-calendar-days"></i> Booking Calendar <span class="sidebar-count calendar-booking-count" data-calendar-booking-count title="Active bookings" hidden>0</span><span class="nav-current" aria-hidden="true">â—</span></a><a href="Customers.php"><i class="fa-solid fa-user-group"></i> Customers <span class="sidebar-count" data-sidebar-count="customers" hidden>0</span></a><a href="Message.php"><i class="fa-regular fa-message"></i> Messages <span class="sidebar-count" data-sidebar-count="messages" hidden>0</span></a><a href="Services_admin.php"><i class="fa-solid fa-ring"></i> Services</a><a href="Payments.php"><i class="fa-solid fa-credit-card"></i> Payments <span class="sidebar-count" data-sidebar-count="payments" hidden>0</span></a>                <a href="Reports.php" <?= $isAdminPage('Reports.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Reports<?= $isAdminPage('Reports.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
<a href="Gallery.php"><i class="fa-regular fa-images"></i> Gallery</a></nav>
            <p class="sidebar-label sidebar-label-bottom">PREFERENCES</p>
            <nav class="sidebar-menu" aria-label="Preferences"><a href="../../index.php" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i> View customer site</a><a href="Website_Content.php"><i class="fa-solid fa-palette"></i> Website Content &amp; Theme</a><a href="Settings.php"><i class="fa-solid fa-gear"></i> Settings</a><a href="Backup.php"><i class="fa-solid fa-database"></i> Backup &amp; Recovery</a><a href="Logout.php" class="logout"><i class="fa-solid fa-arrow-right-from-bracket"></i> Log out</a></nav>
            <div class="sidebar-footer"><span class="status-dot"></span><span><strong>Workspace active</strong><small><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Â· Siargao</small></span></div>
        </aside>
        <main class="calendar-main">
            <header class="calendar-page-header admin-page-header">
                <div>
                    <h1>Booking Calendar</h1>
                    <p>View reserved wedding dates and check availability</p>
                </div><button type="button" class="calendar-theme-toggle theme-toggle" id="calendarThemeToggle" aria-label="Toggle light and dark mode" aria-pressed="false"><i class="fa-solid fa-moon" aria-hidden="true"></i><span>Dark mode</span></button>
            </header>
            <section class="calendar-card" aria-label="Wedding booking calendar">
                <div class="calendar-toolbar"><button id="prev" aria-label="Previous month"><i class="fa-solid fa-chevron-left"></i></button>
                    <h2 id="month"></h2><button id="next" aria-label="Next month"><i class="fa-solid fa-chevron-right"></i></button>
                </div>
                <div class="calendar-selection-tools" aria-label="Bulk date availability controls">
                    <button type="button" id="toggleDateSelection" aria-pressed="false"><i class="fa-regular fa-square-check" aria-hidden="true"></i> Select multiple dates</button>
                    <span id="selectedDateCount" role="status" aria-live="polite">0 dates selected</span>
                    <button type="button" id="blockSelectedDates" disabled><i class="fa-solid fa-ban" aria-hidden="true"></i> Mark selected unavailable</button>
                    <button type="button" id="makeSelectedAvailable" disabled><i class="fa-solid fa-check" aria-hidden="true"></i> Make selected available</button>
                    <button type="button" id="clearSelectedDates" disabled>Clear selection</button>
                </div>
                <div class="weekdays"><b>Sun</b><b>Mon</b><b>Tue</b><b>Wed</b><b>Thu</b><b>Fri</b><b>Sat</b></div>
                <div id="days" class="days" aria-live="polite"></div>
                <div class="calendar-legend"><span><i class="legend-booked"></i> Booked</span><span><i class="legend-blocked"></i> Admin unavailable</span><span><i class="legend-open"></i> Available</span><span><i class="legend-today"></i> Today</span></div>
            </section>
            <section class="calendar-bookings">
                <h3>Booked dates this month</h3>
                <ul id="calendarBookingNames">
                    <li>Loading bookings...</li>
                </ul>
            </section>
            <section class="calendar-bookings">
                <h3>Admin blocked dates this month</h3>
                <ul id="calendarBlockedNames">
                    <li>Loading unavailable dates...</li>
                </ul>
            </section>
            <section class="calendar-bookings calendar-holidays">
                <h3>Philippine holidays this month</h3>
                <ul id="calendarHolidays"><li>Loading holidays...</li></ul>
                <small>National holidays are shown for 2026 and 2027; 2027 Eid dates will be added after official proclamation. Holidays do not automatically block bookings.</small>
            </section>
            <aside id="detail" class="calendar-detail" aria-live="polite"><span id="calendarDayInfo">Select a date to view its booking status.</span>
                <div id="calendarDayAction"></div>
            </aside>
        </main>
    </div><button type="button" class="ida-notif-bell" id="calendarNotifBell" aria-label="Open notifications" aria-expanded="false"><i class="fa-regular fa-bell"></i><span class="ida-notif-count" hidden>0</span></button>
    <section class="ida-notif-panel" id="calendarNotifPanel" aria-label="Admin notifications" aria-hidden="true">
        <header class="ida-notif-heading"><div><h2>Notifications</h2><p>Booking and workspace updates</p></div><button class="ida-notif-close" type="button" aria-label="Close notifications"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></header>
        <div class="ida-notif-toolbar"><div class="ida-notif-tabs"><button type="button" class="ida-notif-tab" data-view="inbox" aria-pressed="true">Inbox</button><button type="button" class="ida-notif-tab" data-view="archived" aria-pressed="false">Archived</button></div><button type="button" class="ida-notif-read-all">Mark all read</button></div>
        <div class="ida-notif-status" role="status" aria-live="polite"></div><div class="ida-notif-list" id="calendarNotifItems"></div>
    </section>
    <dialog class="calendar-action-modal" id="calendarActionModal" aria-labelledby="calendarActionTitle" aria-describedby="calendarActionDescription">
        <form method="dialog" class="calendar-action-card">
            <button class="calendar-action-close" type="button" id="calendarActionClose" aria-label="Close dialog"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            <div class="calendar-action-icon" aria-hidden="true"><i class="fa-regular fa-calendar-check"></i></div>
            <h2 id="calendarActionTitle">Update calendar availability?</h2>
            <p id="calendarActionDescription">Review this calendar action before saving.</p>
            <div class="calendar-action-dates" id="calendarActionDates"></div>
            <label class="calendar-action-reason" id="calendarActionReasonWrap" for="calendarActionReason">Reason <span>(optional)</span>
                <textarea id="calendarActionReason" maxlength="255" rows="2" placeholder="Add a note for the admin calendar"></textarea>
            </label>
            <div class="calendar-action-error" id="calendarActionError" role="alert"></div>
            <div class="calendar-action-buttons"><button type="button" class="calendar-action-cancel" id="calendarActionCancel">Cancel</button><button type="button" class="calendar-action-confirm" id="calendarActionConfirm">Confirm</button></div>
        </form>
    </dialog>
    <div class="calendar-action-toast" id="calendarActionToast" role="status" aria-live="polite"></div>
    <div id="calendarNotifLive" role="status" aria-live="polite" aria-relevant="additions"></div>
    <script>
        window.calendarCsrfToken = <?= json_encode(admin_csrf_token(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
    <script src="../js/calendar.js?v=20261210-calendar-request-order"></script>
    <script src="../js/notifications.js?v=20261210-a11y-stack"></script>
</body>

</html>
