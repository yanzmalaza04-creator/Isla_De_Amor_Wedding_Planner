<?php
require_once '../../config/db.php';
require_once '../../config/auth.php';
$admin = islaAdminUser($pdo);
if (!$admin) { header('Location: Admin_Login.php'); exit; }
$csrfToken = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
try {
    $totalBookings = (int) $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
    $totalRevenue = (float) ($pdo->query("SELECT SUM(total_amount) FROM payments WHERE status = 'completed'")->fetchColumn() ?: 0);
    $totalUsers = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $recentBookings = $pdo->query("SELECT b.*, u.full_name AS client_name FROM bookings b LEFT JOIN users u ON b.user_id = u.id ORDER BY b.created_at DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $totalBookings = 0; $totalRevenue = 0; $totalUsers = 0; $recentBookings = []; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Reports - <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></title>
<link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="../css/dashboard.css?v=20261206-reveal" rel="stylesheet">
</head>
<body class="admin-dashboard-body">
<div class="admin-dashboard-wrapper">
<aside class="admin-sidebar" aria-label="Admin Navigation">
<div class="sidebar-header">
<a href="Home_admin.php" class="sidebar-brand">
<img src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>" alt="Logo">
<span><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span>
</a>
</div>
<ul class="sidebar-menu">
<li><a href="Home_admin.php"><i class="fa-solid fa-chart-pie"></i><span>Dashboard</span></a></li>
<li><a href="Bookings_admin.php"><i class="fa-solid fa-calendar-days"></i><span>Bookings</span></a></li>
<li><a href="Services_admin.php"><i class="fa-solid fa-concierge-bell"></i><span>Services</span></a></li>
<li><a href="Customers.php"><i class="fa-solid fa-users"></i><span>Customers</span></a></li>
<li><a href="Payments.php"><i class="fa-solid fa-credit-card"></i><span>Payments</span></a></li>
<li><a href="Reports.php" class="active"><i class="fa-solid fa-chart-line"></i><span>Reports</span></a></li>
<li><a href="Calendar.php"><i class="fa-solid fa-calendar"></i><span>Calendar</span></a></li>
<li><a href="Message.php"><i class="fa-solid fa-envelope"></i><span>Messages</span></a></li>
<li><a href="Gallery.php"><i class="fa-solid fa-images"></i><span>Gallery</span></a></li>
<li><a href="Website_Content.php"><i class="fa-solid fa-globe"></i><span>Website Content</span></a></li>
<li><a href="Settings.php"><i class="fa-solid fa-gear"></i><span>Settings</span></a></li>
<li><a href="Admin_Logout.php" class="logout"><i class="fa-solid fa-right-from-bracket"></i><span>Log out</span></a></li>
</ul>
</aside>
<main class="admin-main-content">
<header class="admin-page-header">
<div><h1>Analytics & Reports</h1><p>Comprehensive system insights and financial summaries</p></div>
<div class="header-actions"><span id="todayDate" class="today-date"></span></div>
</header>
<section class="dashboard-metrics-grid">
<article class="metric-card"><div class="metric-icon"><i class="fa-solid fa-calendar-check"></i></div><div class="metric-info"><span>Total Bookings</span><strong><?= number_format($totalBookings) ?></strong></div></article>
<article class="metric-card"><div class="metric-icon"><i class="fa-solid fa-peso-sign"></i></div><div class="metric-info"><span>Total Revenue</span><strong>₱<?= number_format($totalRevenue, 2) ?></strong></div></article>
<article class="metric-card"><div class="metric-icon"><i class="fa-solid fa-users"></i></div><div class="metric-info"><span>Registered Users</span><strong><?= number_format($totalUsers) ?></strong></div></article>
</section>
<section class="dashboard-panel recent-panel">
<div class="panel-heading recent-panel-heading"><div><h2>Recent System Activities</h2><p>Latest bookings recorded in database</p></div></div>
<div class="table-responsive">
<table class="table align-middle mb-0 recent-bookings-table">
<thead><tr><th>Booking ID</th><th>Client Name</th><th>Wedding Date</th><th>Status</th><th>Created At</th></tr></thead>
<tbody>
<?php if (!empty($recentBookings)): foreach ($recentBookings as $b): ?>
<tr><td>#<?= (int)$b['id'] ?></td><td><?= htmlspecialchars($b['client_name'] ?? 'Guest', ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($b['wedding_date'] ?? 'N/A', ENT_QUOTES, 'UTF-8') ?></td><td><span class="badge bg-secondary"><?= htmlspecialchars($b['status'] ?? 'Pending', ENT_QUOTES, 'UTF-8') ?></span></td><td><?= htmlspecialchars($b['created_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></td></tr>
<?php endforeach; else: ?>
<tr><td colspan="5" class="text-center py-4 text-muted">No records found.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
</section>
<footer class="dashboard-footer"><span>&copy; <?= date('Y') ?> <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span><span>Reports & Analytics</span></footer>
</main>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/dashboard.js?v=20261206-reveal"></script>
</body>
</html>
