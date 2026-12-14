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
    <title>Payments | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/dashboard.css?v=20261202-ocean-dark-5">
    <link rel="stylesheet" href="../css/payments.css?v=20261202-ocean-dark-5">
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
<main class="admin-page-content pay-page">
            <header class="admin-page-header">
                <div>
                    <h1>Payments</h1>
                    <p>Review and manage booking payment records</p>
                </div><button class="ida-primary" id="addPayment"><i class="fa fa-plus"></i> Record manual payment</button>
            </header>
            <div class="pay-stats" id="payStats">
                <article><small>Net received</small><strong id="revenue">â‚±0.00</strong></article>
                <article><small>Total payments</small><strong id="total">0</strong></article>
                <article><small>Pending</small><strong id="pending">0</strong></article>
                <article><small>Completed</small><strong id="paid">0</strong></article>
                <article><small>Failed / refunded</small><strong id="exceptions">0</strong></article>
            </div>
            <section class="pay-panel">
                <div class="pay-toolbar"><input id="paySearch" class="form-control" placeholder="Search booking, customer or reference"><select id="payStatus" class="form-select">
                        <option value="">All statuses</option>
                        <option value="pending">Pending</option>
                        <option value="paid">Paid</option>
                        <option value="partially_paid">Partially Paid</option>
                        <option value="failed">Failed</option>
                        <option value="refunded">Refunded</option>
                        <option value="cancelled">Cancelled</option>
                    </select><input id="payFrom" type="date" class="form-control"><input id="payTo" type="date" class="form-control"><button class="ida-outline" id="payExport">Export CSV</button></div>
                <p class="small text-muted" id="paymentReviewNotice" role="status"></p>
                <p class="small text-muted">GCash/bank transfers are verified manually from the submitted receipt; this website does not process transactions. Refunds are also handled outside this website. Cancelled or rejected booking balances require review.</p>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Booking</th>
                                <th>Customer</th>
                                <th>Package</th>
                                <th>Record amount</th>
                                <th>Verified for record</th>
                                <th>Refunded</th>
                                <th>Booking total</th>
                                <th>Net received for booking</th>
                                <th>Balance</th>
                                <th>Method</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Update</th>
                            </tr>
                        </thead>
                        <tbody id="paymentsRows">
                            <tr>
                                <td colspan="14">Loading payment recordsâ€¦</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
    <div class="modal fade" id="paymentModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" id="paymentForm">
                <div class="modal-header">
                    <h5 class="modal-title">Record a manual payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body"><label class="form-label" for="bookingId">Booking</label><select class="form-select mb-3" id="bookingId" required>
                        <option value="">Loading bookingsâ€¦</option>
                    </select><label class="form-label" for="paymentAmount">Amount (â‚±)</label><input class="form-control mb-3" id="paymentAmount" type="number" min="0.01" step="0.01" required><label class="form-label" for="paymentMethod">Method</label><select class="form-select mb-3" id="paymentMethod">
                        <option>Cash</option>
                        <option>Bank Transfer</option>
                        <option>GCash</option>
                        <option>Manual</option>
                    </select><label class="form-label" for="paymentNotes">Notes / verification details</label><textarea class="form-control" id="paymentNotes" rows="2"></textarea>
                    <p class="small text-muted mt-2 mb-0">New records start as Pending. Enter each payment once; mark it Paid only after verifying the money received.</p>
                </div>
                <div class="modal-footer"><button class="ida-outline" type="button" data-bs-dismiss="modal">Cancel</button><button class="ida-primary" type="submit">Save payment</button></div>
            </form>
        </div>
    </div>
    <div class="modal fade" id="refundModal" tabindex="-1" aria-labelledby="refundModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" id="refundForm">
                <div class="modal-header"><h5 class="modal-title" id="refundModalTitle">Record a refund</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body">
                    <p id="refundSummary"></p>
                    <label class="form-label" for="refundAmount">Amount returned (â‚±)</label>
                    <input class="form-control mb-3" id="refundAmount" type="number" min="0.01" step="0.01" required>
                    <label class="form-label" for="refundReference">Transfer reference or note (optional)</label>
                    <input class="form-control mb-3" id="refundReference" type="text" maxlength="120">
                    <label><input type="checkbox" id="refundVerified" required> I have verified that this amount was returned to the customer.</label>
                    <p class="small text-muted mt-2 mb-0">This records a refund; the website does not transfer money. Check the amount carefully: recorded refunds cannot be edited here.</p>
                </div>
                <div class="modal-footer"><button class="ida-outline" type="button" data-bs-dismiss="modal">Cancel</button><button class="ida-primary" id="refundSubmit" type="submit">Record refund</button></div>
            </form>
        </div>
    </div>
    <script>
        window.ISLA_ADMIN_CSRF = <?= json_encode(admin_csrf_token()) ?>;
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/notifications.js?v=20261210-a11y-stack"></script>
    <script src="../js/payments.js?v=20261210-shared-delete-confirm"></script>
</body>

</html>
