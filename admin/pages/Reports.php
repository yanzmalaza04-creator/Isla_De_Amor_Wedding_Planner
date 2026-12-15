<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/admin.php';
$admin = admin_require_login();

require_once dirname(__DIR__, 2) . '/api/database.php';
require_once dirname(__DIR__, 2) . '/api/payment_accounting.php';
require_once dirname(__DIR__, 2) . '/api/booking_completion.php';

function reportsEscape(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function reportsMoney(mixed $value): string
{
    return '₱' . number_format((float)$value, 2);
}

$totalBookings = 0;
$pendingBookings = 0;
$confirmedBookings = 0;
$completedBookings = 0;
$cancelledBookings = 0;
$totalRevenue = 0.0;
$pendingPayments = 0.0;
$totalUsers = 0;
$activeUsers = 0;
$totalServices = 0;
$recentBookings = [];
$reportContact = [];
$topServices = [];
$monthly = [];
$paymentBreakdown = [];
$dbError = '';
$maxMonthlyRevenue = 0.0;
$periodBookings = 0;
$periodPending = 0;
$periodConfirmed = 0;
$periodCompleted = 0;
$periodCancelled = 0;
$periodBookingValue = 0.0;
$periodVerifiedPayments = 0.0;
$periodInputError = '';

$periodValue = $_GET['period'] ?? null;
$reportPeriod = is_string($periodValue) ? $periodValue : 'month';
if (!in_array($reportPeriod, ['week', 'month', 'year'], true)) {
    if ($periodValue !== null) {
        $periodInputError = 'Choose a week, month, or year report period.';
    }
    $reportPeriod = 'month';
}
$today = new DateTimeImmutable('today');
$weekValue = is_string($_GET['week'] ?? null) ? trim($_GET['week']) : $today->format('Y-m-d');
$monthValue = is_string($_GET['month'] ?? null) ? trim($_GET['month']) : $today->format('Y-m');
$yearValue = is_string($_GET['year'] ?? null) ? trim($_GET['year']) : $today->format('Y');
$reportStart = $today->modify('first day of this month')->setTime(0, 0);

if ($reportPeriod === 'week') {
    $selectedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $weekValue);
    if (!$selectedDate || $selectedDate->format('Y-m-d') !== $weekValue) {
        $periodInputError = 'Invalid week date; showing the current week.';
        $selectedDate = $today;
        $weekValue = $today->format('Y-m-d');
    }
    $reportStart = $selectedDate->modify('monday this week')->setTime(0, 0);
    $reportEnd = $reportStart->modify('+7 days');
    $reportPeriodLabel = $reportStart->format('M j, Y') . ' to ' . $reportEnd->modify('-1 day')->format('M j, Y');
} elseif ($reportPeriod === 'year') {
    if (!preg_match('/\A\d{4}\z/', $yearValue) || (int)$yearValue < 1900 || (int)$yearValue > 2100) {
        $periodInputError = 'Invalid year; showing the current year.';
        $yearValue = $today->format('Y');
    }
    $reportStart = new DateTimeImmutable($yearValue . '-01-01');
    $reportEnd = $reportStart->modify('+1 year');
    $reportPeriodLabel = $reportStart->format('Y');
} else {
    $selectedMonth = DateTimeImmutable::createFromFormat('!Y-m-d', $monthValue . '-01');
    if (!$selectedMonth || $selectedMonth->format('Y-m') !== $monthValue) {
        $periodInputError = 'Invalid month; showing the current month.';
        $monthValue = $today->format('Y-m');
        $selectedMonth = $today->modify('first day of this month');
    }
    $reportStart = $selectedMonth->setTime(0, 0);
    $reportEnd = $reportStart->modify('+1 month');
    $reportPeriodLabel = $reportStart->format('F Y');
}

try {
    $pdo = islaDatabase();
    bookingCompletePastDuePaid($pdo);

    $contactStmt = $pdo->query(
        "SELECT content_key, content_value
         FROM homepage_content
         WHERE content_key IN (
            'contact_location_line1', 'contact_location_line2', 'contact_location_line3',
            'contact_phone_1', 'contact_phone_2', 'contact_email_1', 'contact_email_2'
         )"
    );
    foreach ($contactStmt->fetchAll(PDO::FETCH_KEY_PAIR) as $key => $value) {
        $reportContact[(string)$key] = trim((string)$value);
    }

    $totalBookings = (int)$pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
    $pendingBookings = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();
    $confirmedBookings = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'")->fetchColumn();
    $completedBookings = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'completed'")->fetchColumn();
    $cancelledBookings = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status IN ('cancelled','rejected')")->fetchColumn();

    $refundsAvailable = paymentRefundsAvailable($pdo);
    $verifiedPaymentSql = paymentVerifiedSql('p', $refundsAvailable);

    // Revenue uses verified received amounts (matches payment accounting rules).
    $totalRevenue = (float)($pdo->query(
        "SELECT COALESCE(SUM($verifiedPaymentSql),0) FROM payments p"
    )->fetchColumn() ?: 0);
    $pendingPayments = (float)($pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'pending'")->fetchColumn() ?: 0);

    $periodBookingsStmt = $pdo->prepare(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(status = 'pending'),0) AS pending,
                COALESCE(SUM(status = 'confirmed'),0) AS confirmed,
                COALESCE(SUM(status = 'completed'),0) AS completed,
                COALESCE(SUM(status IN ('cancelled','rejected')),0) AS cancelled,
                COALESCE(SUM(total_amount),0) AS booking_value
         FROM bookings
         WHERE created_at >= :start AND created_at < :end"
    );
    $periodStartSql = $reportStart->format('Y-m-d H:i:s');
    $periodEndSql = $reportEnd->format('Y-m-d H:i:s');
    $periodBookingsStmt->execute(['start' => $periodStartSql, 'end' => $periodEndSql]);
    $periodSummary = $periodBookingsStmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $periodBookings = (int)($periodSummary['total'] ?? 0);
    $periodPending = (int)($periodSummary['pending'] ?? 0);
    $periodConfirmed = (int)($periodSummary['confirmed'] ?? 0);
    $periodCompleted = (int)($periodSummary['completed'] ?? 0);
    $periodCancelled = (int)($periodSummary['cancelled'] ?? 0);
    $periodBookingValue = (float)($periodSummary['booking_value'] ?? 0);
    $periodPaymentsStmt = $pdo->prepare(
        "SELECT COALESCE(SUM($verifiedPaymentSql),0)
         FROM payments p
         WHERE p.created_at >= :start AND p.created_at < :end"
    );
    $periodPaymentsStmt->execute(['start' => $periodStartSql, 'end' => $periodEndSql]);
    $periodVerifiedPayments = (float)($periodPaymentsStmt->fetchColumn() ?: 0);

    $totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $activeUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status IN ('active','vip')")->fetchColumn();
    $totalServices = (int)$pdo->query("SELECT COUNT(*) FROM services WHERE status = 'published' AND is_available = 1")->fetchColumn();

    $recentBookings = $pdo->query(
        "SELECT b.id, b.booking_code, b.client_name, b.wedding_date, b.status, b.created_at,
                u.full_name AS account_name,
                (SELECT COALESCE(SUM($verifiedPaymentSql),0) FROM payments p WHERE p.booking_id = b.id) AS paid_amount
         FROM bookings b
         LEFT JOIN users u ON u.id = b.user_id
         LEFT JOIN packages pkg ON pkg.id = b.package_id
         ORDER BY b.created_at DESC
         LIMIT 10"
    )->fetchAll(PDO::FETCH_ASSOC);

    $topServices = $pdo->query(
        "SELECT s.name, COUNT(bs.id) AS total
         FROM booking_items bs
         INNER JOIN services s ON s.id = bs.service_id
         INNER JOIN bookings b ON b.id = bs.booking_id
         WHERE b.status NOT IN ('cancelled','rejected')
         GROUP BY s.id, s.name
         ORDER BY total DESC, s.name ASC
         LIMIT 5"
    )->fetchAll(PDO::FETCH_ASSOC);

        $monthStart = (new DateTime('first day of this month 00:00:00'))->modify('-5 months');
    $monthEnd = (new DateTime('first day of next month 00:00:00'));
    $monthlyStmt = $pdo->prepare(
        "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym,
                DATE_FORMAT(created_at, '%b %Y') AS label,
                COUNT(*) AS bookings,
                COALESCE(SUM(total_amount),0) AS amount
         FROM bookings
         WHERE created_at >= :start AND created_at < :end
         GROUP BY ym, label
         ORDER BY ym ASC"
    );
    $monthlyStmt->execute([
        'start' => $monthStart->format('Y-m-d H:i:s'),
        'end' => $monthEnd->format('Y-m-d H:i:s'),
    ]);
    $monthlyRows = $monthlyStmt->fetchAll(PDO::FETCH_ASSOC);
    $monthlyIndex = [];
    foreach ($monthlyRows as $row) {
        $monthlyIndex[(string) ($row['ym'] ?? '')] = $row;
    }
    $monthly = [];
    $cursor = clone $monthStart;
    for ($i = 0; $i < 6; $i++) {
        $ym = $cursor->format('Y-m');
        $monthly[] = $monthlyIndex[$ym] ?? [
            'ym' => $ym,
            'label' => $cursor->format('M Y'),
            'bookings' => 0,
            'amount' => 0,
        ];
        $cursor->modify('+1 month');
    }

    $monthlyRevenueStmt = $pdo->prepare(
        "SELECT DATE_FORMAT(p.created_at, '%Y-%m') AS ym,
                COALESCE(SUM($verifiedPaymentSql),0) AS revenue
         FROM payments p
         WHERE p.created_at >= :start AND p.created_at < :end
         GROUP BY ym
         ORDER BY ym ASC"
    );
    $monthlyRevenueStmt->execute([
        'start' => $monthStart->format('Y-m-d H:i:s'),
        'end' => $monthEnd->format('Y-m-d H:i:s'),
    ]);
    $monthlyRevenueIndex = [];
    foreach ($monthlyRevenueStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $monthlyRevenueIndex[(string)($row['ym'] ?? '')] = (float)($row['revenue'] ?? 0);
    }
    foreach ($monthly as &$month) {
        $month['verifiedRevenue'] = $monthlyRevenueIndex[(string)$month['ym']] ?? 0.0;
        $maxMonthlyRevenue = max($maxMonthlyRevenue, (float)$month['verifiedRevenue']);
    }
    unset($month);

    $paymentBreakdown = $pdo->query(
        "SELECT status, COUNT(*) AS total, COALESCE(SUM(amount),0) AS amount
         FROM payments
         GROUP BY status
         ORDER BY total DESC"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $error) {
    error_log('[ISLA REPORTS] ' . $error->getMessage());
    $dbError = 'Some report data could not be loaded. Please refresh or check the database connection.';
}

$maxMonthly = 1;
foreach ($monthly as $m) {
    $maxMonthly = max($maxMonthly, (int)$m['bookings']);
}
$maxService = 1;
foreach ($topServices as $s) {
    $maxService = max($maxService, (int)$s['total']);
}
$bookingStatusMix = [
    ['label' => 'Pending', 'count' => $pendingBookings, 'class' => 'pending'],
    ['label' => 'Confirmed', 'count' => $confirmedBookings, 'class' => 'confirmed'],
    ['label' => 'Completed', 'count' => $completedBookings, 'class' => 'completed'],
    ['label' => 'Cancelled / Rejected', 'count' => $cancelledBookings, 'class' => 'cancelled'],
];
$printContactParts = [];
$printLocation = array_filter([
    $reportContact['contact_location_line1'] ?? '',
    $reportContact['contact_location_line2'] ?? '',
    $reportContact['contact_location_line3'] ?? '',
], static fn(string $value): bool => $value !== '');
$printPhones = array_filter([
    $reportContact['contact_phone_1'] ?? '',
    $reportContact['contact_phone_2'] ?? '',
], static fn(string $value): bool => $value !== '');
$printEmails = array_filter([
    $reportContact['contact_email_1'] ?? '',
    $reportContact['contact_email_2'] ?? '',
], static fn(string $value): bool => $value !== '');
if ($printLocation !== []) {
    $printContactParts[] = implode(', ', $printLocation);
}
if ($printPhones !== []) {
    $printContactParts[] = 'Tel: ' . implode(' / ', $printPhones);
}
if ($printEmails !== []) {
    $printContactParts[] = 'Email: ' . implode(' / ', $printEmails);
}
$printAdminName = trim((string)($admin['full_name'] ?? $admin['name'] ?? ''));
$printAdminEmail = trim((string)($admin['email'] ?? ''));
$printAdminInfo = trim($printAdminName . ($printAdminEmail !== '' ? ' · ' . $printAdminEmail : ''));
if ($printAdminInfo !== '') {
    $printContactParts[] = 'Admin: ' . $printAdminInfo;
}

$csrfToken = $_SESSION['csrf_token'] ?? '';
if (!is_string($csrfToken) || $csrfToken === '') {
    $csrfToken = bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $csrfToken;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#fffaf7">
    <title>Reports | <?= reportsEscape(app_site_name()) ?> Admin</title>
    <link rel="icon" type="<?= reportsEscape(app_site_logo_mime_type()) ?>" href="<?= reportsEscape(app_site_logo_url()) ?>">
    <link rel="shortcut icon" type="<?= reportsEscape(app_site_logo_mime_type()) ?>" href="<?= reportsEscape(app_site_logo_url()) ?>">
    <link rel="apple-touch-icon" href="<?= reportsEscape(app_site_logo_url()) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/dashboard.css?v=20261215-mobile-card-grid">
    <link rel="stylesheet" href="../css/notifications.css?v=20261210-shared-sidebar-counts">
    <link rel="stylesheet" href="../css/reports.css?v=20261215-mobile-overflow-fix">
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
                    <img src="<?= reportsEscape(app_site_logo_url()) ?>" alt="" data-electric-logo="true">
                    <span><strong><?= reportsEscape(app_site_name()) ?></strong><small>WEDDING ADMIN</small></span>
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
                <span><strong>Workspace active</strong><small><?= reportsEscape(app_site_name()) ?> · Siargao</small></span>
            </div>
        </aside>

        <main class="admin-page-content reports-page" id="mainContent">
            <div class="reports-print-brand">
                <img src="<?= reportsEscape(app_site_logo_url()) ?>" alt="">
                <span>
                    <strong><?= reportsEscape(app_site_name()) ?></strong>
                    <small>Recent Activity &mdash; Latest Bookings</small>
                    <?php if ($printContactParts !== []): ?>
                        <small class="reports-print-contact"><?= reportsEscape(implode('  |  ', $printContactParts)) ?></small>
                    <?php endif; ?>
                </span>
            </div>
            <header class="admin-page-header reports-header">
                <div>
                    <p class="reports-eyebrow"><i class="fa-solid fa-chart-line" aria-hidden="true"></i> BUSINESS INSIGHTS</p>
                    <h1>Reports &amp; Analytics</h1>
                    <p>Live overview of bookings, revenue, customers, and service performance.</p>
                </div>
                <div class="reports-header-actions">
                    <span class="reports-date"><i class="fa-regular fa-calendar" aria-hidden="true"></i> <?= reportsEscape(date('F j, Y')) ?></span>
                    <button type="button" class="reports-print-btn" id="reportsPrintBtn"><i class="fa-solid fa-print" aria-hidden="true"></i> Print report</button>
                    <button class="theme-toggle" type="button" aria-label="Toggle light and dark mode" aria-pressed="false">
                        <i class="fa-solid fa-moon" aria-hidden="true"></i>
                        <span>Dark mode</span>
                    </button>
                </div>
            </header>

            <?php if ($dbError !== ''): ?>
                <div class="reports-alert" role="status">
                    <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                    <span><?= reportsEscape($dbError) ?></span>
                </div>
            <?php endif; ?>

            <section class="reports-period" aria-labelledby="periodReportTitle">
                <div class="reports-period-heading">
                    <div>
                        <p class="panel-kicker">CUSTOM REPORT</p>
                        <h2 id="periodReportTitle">Report for <?= reportsEscape($reportPeriodLabel) ?></h2>
                        <p>Bookings are grouped by submission date; verified payments are grouped by payment date.</p>
                    </div>
                    <form class="reports-period-toolbar" method="get" action="Reports.php">
                        <label for="reportPeriod">Period</label>
                        <select id="reportPeriod" name="period">
                            <option value="week" <?= $reportPeriod === 'week' ? 'selected' : '' ?>>Week</option>
                            <option value="month" <?= $reportPeriod === 'month' ? 'selected' : '' ?>>Month</option>
                            <option value="year" <?= $reportPeriod === 'year' ? 'selected' : '' ?>>Year</option>
                        </select>
                        <label class="period-date-field" data-period-field="week" <?= $reportPeriod === 'week' ? '' : 'hidden' ?> for="reportWeek">Week of</label>
                        <input class="period-date-field" data-period-field="week" id="reportWeek" type="date" name="week" value="<?= reportsEscape($weekValue) ?>" <?= $reportPeriod === 'week' ? '' : 'hidden' ?>>
                        <label class="period-date-field" data-period-field="month" <?= $reportPeriod === 'month' ? '' : 'hidden' ?> for="reportMonth">Month</label>
                        <input class="period-date-field" data-period-field="month" id="reportMonth" type="month" name="month" value="<?= reportsEscape($monthValue) ?>" <?= $reportPeriod === 'month' ? '' : 'hidden' ?>>
                        <label class="period-date-field" data-period-field="year" <?= $reportPeriod === 'year' ? '' : 'hidden' ?> for="reportYear">Year</label>
                        <input class="period-date-field" data-period-field="year" id="reportYear" type="number" name="year" min="1900" max="2100" step="1" value="<?= reportsEscape($yearValue) ?>" <?= $reportPeriod === 'year' ? '' : 'hidden' ?>>
                        <button class="reports-print-btn" type="submit"><i class="fa-solid fa-filter" aria-hidden="true"></i> Apply</button>
                    </form>
                </div>
                <?php if ($periodInputError !== ''): ?>
                    <p class="reports-alert" role="status"><?= reportsEscape($periodInputError) ?></p>
                <?php endif; ?>
                <div class="reports-period-metrics" aria-label="Selected period results">
                    <article><span>Bookings submitted</span><strong><?= number_format($periodBookings) ?></strong><small><?= reportsEscape(reportsMoney($periodBookingValue)) ?> booking value</small></article>
                    <article><span>Confirmed</span><strong><?= number_format($periodConfirmed) ?></strong><small><?= number_format($periodPending) ?> pending</small></article>
                    <article><span>Completed</span><strong><?= number_format($periodCompleted) ?></strong><small><?= number_format($periodCancelled) ?> cancelled / rejected</small></article>
                    <article><span>Verified payments</span><strong><?= reportsEscape(reportsMoney($periodVerifiedPayments)) ?></strong><small>Received in this period</small></article>
                </div>
            </section>

            <section class="reports-metrics" aria-label="Key metrics">
                <article class="reports-metric metric-bookings">
                    <div class="metric-icon"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i></div>
                    <div class="metric-body">
                        <span class="metric-label">Total Bookings</span>
                        <strong class="metric-value"><?= number_format($totalBookings) ?></strong>
                        <small><?= number_format($pendingBookings) ?> pending · <?= number_format($confirmedBookings) ?> confirmed</small>
                    </div>
                </article>
                <article class="reports-metric metric-revenue">
                    <div class="metric-icon"><i class="fa-solid fa-peso-sign" aria-hidden="true"></i></div>
                    <div class="metric-body">
                        <span class="metric-label">Verified Revenue</span>
                        <strong class="metric-value"><?= reportsEscape(reportsMoney($totalRevenue)) ?></strong>
                        <small><?= reportsEscape(reportsMoney($pendingPayments)) ?> pending payments</small>
                    </div>
                </article>
                <article class="reports-metric metric-users">
                    <div class="metric-icon"><i class="fa-solid fa-users" aria-hidden="true"></i></div>
                    <div class="metric-body">
                        <span class="metric-label">Registered Users</span>
                        <strong class="metric-value"><?= number_format($totalUsers) ?></strong>
                        <small><?= number_format($activeUsers) ?> active / VIP accounts</small>
                    </div>
                </article>
                <article class="reports-metric metric-services">
                    <div class="metric-icon"><i class="fa-solid fa-concierge-bell" aria-hidden="true"></i></div>
                    <div class="metric-body">
                        <span class="metric-label">Published Services</span>
                        <strong class="metric-value"><?= number_format($totalServices) ?></strong>
                        <small><?= number_format($completedBookings) ?> completed · <?= number_format($cancelledBookings) ?> cancelled</small>
                    </div>
                </article>
            </section>

            <section class="reports-grid" aria-label="Charts and breakdowns">
                <article class="reports-panel">
                    <div class="panel-head">
                        <div>
                            <p class="panel-kicker">TREND</p>
                            <h2>Bookings by Month</h2>
                            <p>Last 6 months of booking activity.</p>
                        </div>
                    </div>
                    <div class="month-bars" aria-label="Monthly bookings chart">
                        <?php if (empty($monthly)): ?>
                            <p class="reports-empty">No booking data for the last 6 months.</p>
                        <?php else: ?>
                            <?php foreach ($monthly as $m):
                                $count = (int)$m['bookings'];
                                $height = max(6, (int)round(($count / $maxMonthly) * 100));
                            ?>
                                <div class="month-bar-col">
                                    <span class="month-bar-value"><?= $count ?></span>
                                    <div class="month-bar-track">
                                        <div class="month-bar-fill" tabindex="0" style="height: <?= $height ?>%;" data-value="<?= $count ?>">
                                            <span class="month-bar-tooltip"><?= reportsEscape($m['label']) ?>: <?= $count ?> booking(s), <?= reportsEscape(reportsMoney($m['amount'])) ?></span>
                                        </div>
                                    </div>
                                    <span class="month-bar-summary"><?= reportsEscape($m['label']) ?>: <?= $count ?> booking(s), <?= reportsEscape(reportsMoney($m['amount'])) ?></span>
                                    <span class="month-bar-label"><?= reportsEscape(substr((string)$m['label'], 0, 3)) ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </article>

                <article class="reports-panel">
                    <div class="panel-head">
                        <div>
                            <p class="panel-kicker">TOP SERVICES</p>
                            <h2>Most Booked Services</h2>
                            <p>Based on confirmed, pending, and completed bookings.</p>
                        </div>
                    </div>
                    <div class="service-rank">
                        <?php if (empty($topServices)): ?>
                            <p class="reports-empty">No service booking data yet.</p>
                        <?php else: ?>
                            <?php foreach ($topServices as $index => $svc):
                                $total = (int)$svc['total'];
                                $pct = (int)round(($total / $maxService) * 100);
                            ?>
                                <div class="service-rank-row">
                                    <div class="service-rank-meta">
                                        <span class="service-rank-name"><span class="service-rank-num"><?= $index + 1 ?></span><?= reportsEscape($svc['name']) ?></span>
                                        <span class="service-rank-count"><?= $total ?> booking<?= $total === 1 ? '' : 's' ?></span>
                                    </div>
                                    <div class="service-rank-track">
                                        <div class="service-rank-fill" style="width: <?= $pct ?>%;"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </article>
            </section>

            <section class="reports-grid reports-grid-analytics" aria-label="Revenue and booking outcome analytics">
                <article class="reports-panel">
                    <div class="panel-head">
                        <div>
                            <p class="panel-kicker">REVENUE TREND</p>
                            <h2>Verified Revenue by Month</h2>
                            <p>Net payments received after recorded refunds · last 6 months.</p>
                        </div>
                    </div>
                    <div class="month-bars revenue-bars" aria-label="Verified revenue by month chart">
                        <?php if (empty($monthly)): ?>
                            <p class="reports-empty">Revenue trends could not be loaded.</p>
                        <?php else: ?>
                            <?php foreach ($monthly as $m):
                                $revenue = (float)($m['verifiedRevenue'] ?? 0);
                                $height = $maxMonthlyRevenue > 0
                                    ? ($revenue > 0 ? max(6, (int)round(($revenue / $maxMonthlyRevenue) * 100)) : 0)
                                    : 0;
                                $revenueDescription = (string)$m['label'] . ': ' . reportsMoney($revenue) . ' verified revenue';
                            ?>
                                <div class="month-bar-col">
                                    <span class="month-bar-value revenue-bar-value"><?= reportsEscape(reportsMoney($revenue)) ?></span>
                                    <div class="month-bar-track">
                                        <div class="month-bar-fill revenue-bar-fill" tabindex="0" role="img" aria-label="<?= reportsEscape($revenueDescription) ?>" style="height: <?= $height ?>%;">
                                            <span class="month-bar-tooltip"><?= reportsEscape($revenueDescription) ?></span>
                                        </div>
                                    </div>
                                    <span class="month-bar-summary"><?= reportsEscape($m['label']) ?>: <?= reportsEscape(reportsMoney($revenue)) ?> received</span>
                                    <span class="month-bar-label"><?= reportsEscape(substr((string)$m['label'], 0, 3)) ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </article>

                <article class="reports-panel">
                    <div class="panel-head">
                        <div>
                            <p class="panel-kicker">BOOKING OUTCOMES</p>
                            <h2>Booking Status Mix</h2>
                            <p>Share of all bookings by their current status.</p>
                        </div>
                    </div>
                    <div class="status-mix">
                        <?php foreach ($bookingStatusMix as $status):
                            $count = (int)$status['count'];
                            $share = $totalBookings > 0 ? round(($count / $totalBookings) * 100, 1) : 0;
                        ?>
                            <div class="status-mix-item">
                                <div class="status-mix-heading">
                                    <span><?= reportsEscape($status['label']) ?></span>
                                    <strong><?= number_format($count) ?> <small><?= number_format($share, 1) ?>%</small></strong>
                                </div>
                                <div class="status-mix-track" role="progressbar" aria-label="<?= reportsEscape($status['label']) ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= reportsEscape(number_format($share, 1, '.', '')) ?>">
                                    <span class="status-mix-fill status-mix-fill--<?= reportsEscape($status['class']) ?>" style="width: <?= reportsEscape(number_format($share, 1, '.', '')) ?>%;"></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </article>
            </section>

            <section class="reports-grid reports-grid-bottom reports-print-activity" aria-label="Payments and recent bookings">
                <article class="reports-panel">
                    <div class="panel-head">
                        <div>
                            <p class="panel-kicker">PAYMENTS</p>
                            <h2>Payment Status Breakdown</h2>
                            <p>All recorded payment transactions.</p>
                        </div>
                    </div>
                    <div class="payment-breakdown">
                        <?php if (empty($paymentBreakdown)): ?>
                            <p class="reports-empty">No payment records yet.</p>
                        <?php else: ?>
                            <?php foreach ($paymentBreakdown as $pay):
                                $status = strtolower((string)$pay['status']);
                                $label = ucwords(str_replace('_', ' ', $status));
                            ?>
                                <div class="payment-row">
                                    <div class="payment-row-left">
                                        <span class="status-pill status-<?= reportsEscape($status) ?>"><?= reportsEscape($label) ?></span>
                                        <span class="payment-count"><?= (int)$pay['total'] ?> record(s)</span>
                                    </div>
                                    <strong class="payment-amount"><?= reportsEscape(reportsMoney($pay['amount'])) ?></strong>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </article>

                <article class="reports-panel reports-panel-wide">
                    <div class="panel-head">
                        <div>
                            <p class="panel-kicker">RECENT ACTIVITY</p>
                            <h2>Latest Bookings</h2>
                            <p>Most recent booking records from the system.</p>
                        </div>
                        <a class="panel-link" href="Bookings_admin.php">View all bookings <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                    </div>
                    <div class="table-responsive reports-table-wrap">
                        <table class="reports-table">
                            <thead>
                                <tr>
                                    <th>Reference</th>
                                    <th>Client</th>
                                    <th>Wedding Date</th>
                                    <th>Paid</th>
                                    <th>Status</th>
                                    <th class="reports-screen-only-col">Created</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentBookings)): ?>
                                    <tr><td colspan="6" class="reports-empty-cell">No bookings found.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($recentBookings as $b):
                                        $status = strtolower((string)($b['status'] ?? 'pending'));
                                        $ref = $b['booking_code'] ?: ('#' . $b['id']);
                                        $client = trim((string)($b['client_name'] ?: $b['account_name'] ?: 'Guest'));
                                        $wDate = $b['wedding_date'] ? date('M j, Y', strtotime((string)$b['wedding_date'])) : 'N/A';
                                        $created = $b['created_at'] ? date('M j, Y g:i A', strtotime((string)$b['created_at'])) : '';
                                    ?>
                                        <tr>
                                            <td><span class="ref-code"><?= reportsEscape($ref) ?></span></td>
                                            <td><?= reportsEscape($client) ?></td>
                                            <td><?= reportsEscape($wDate) ?></td>
                                            <td><?= reportsEscape(reportsMoney($b['paid_amount'])) ?></td>
                                            <td><span class="status-pill status-<?= reportsEscape($status) ?>"><?= reportsEscape(ucwords(str_replace('_', ' ', $status))) ?></span></td>
                                            <td class="muted-cell reports-screen-only-col"><?= reportsEscape($created) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </article>
            </section>
            <footer class="reports-print-footer">
                <?= reportsEscape(app_site_name()) ?> &middot; Admin report &middot; Generated <?= reportsEscape(date('F j, Y g:i A')) ?>
            </footer>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="../js/notifications.js?v=20261210-a11y-stack"></script>
    <script src="../js/dashboard.js?v=20261210-shared-delete-confirm"></script>
    <script src="../js/reports.js?v=20261212-report-analytics"></script>
</body>
</html>
