<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/admin.php';
$islaAdminSession = admin_require_login(true);
?>
<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Bookings | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Admin</title>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">


    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/bookings.css?v=20261215-completed-bookings-love-story-layout">
    <link rel="stylesheet" href="../css/notifications.css?v=20261210-shared-sidebar-counts">
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
    <script src="../js/delete-confirm.js?v=20261210-shared-confirm-focus-fallback"></script>
</head>

<?php if ($islaAdminSession['role'] === 'staff'):
    require_once dirname(__DIR__, 2) . '/config/database.php';
    $page = max(1, min(1000000, (int)($_GET['page'] ?? 1)));
    $rows = admin_staff_bookings(app_db(), $page);
?>
<body class="admin-page"><main class="container py-4"><h1>Bookings</h1>
<nav><a href="Message.php">Customer inquiries</a> · <a href="Admin_Logout.php">Sign out</a></nav>
<div class="table-responsive"><table class="table"><caption>Wedding reservations</caption><thead><tr><th>Reference</th><th>Customer</th><th>Date</th><th>Status</th></tr></thead><tbody>
<?php foreach (array_slice($rows, 0, 25) as $row): ?><tr><?php foreach ($row as $value): ?><td><?= htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') ?></td><?php endforeach; ?></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="4">No bookings on this page.</td></tr><?php endif; ?></tbody></table></div>
<?php if ($page > 1): ?><a href="?page=<?= $page-1 ?>">Previous</a><?php endif; ?>
<?php if (count($rows)>25): ?><a href="?page=<?= $page+1 ?>">Next</a><?php endif; ?></main></body></html><?php return; endif; ?>
<body class="admin-page"
    data-print-site-name="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>"
    data-print-site-logo="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">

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
<!-- BOOKINGS MANAGEMENT -->
        <main class="booking-section admin-page-content">

            <!-- HEADER -->
            <div class="section-header admin-page-header">

                <div>
                    <h1>Booking Management</h1>
                    <p class="booking-subtitle">
                        Manage wedding reservations and customer bookings
                    </p>
                </div>

                <button class="add-booking-btn" type="button">
                    <i class="fas fa-plus"></i> Add Booking
                </button>

            </div>

            <!-- BOOKING NAVBAR -->
            <div class="booking-navbar">

                <button class="booking-nav-btn active" type="button" data-booking-filter="All">
                    <i class="fas fa-list"></i> All <span class="booking-filter-count" data-booking-count="all">0</span>
                </button>

                <button class="booking-nav-btn" type="button" data-booking-filter="Confirmed">
                    <i class="fas fa-check-circle"></i> Confirmed <span class="booking-filter-count" data-booking-count="confirmed">0</span>
                </button>

                <button class="booking-nav-btn" type="button" data-booking-filter="Pending">
                    <i class="fas fa-clock"></i> Pending <span class="booking-filter-count" data-booking-count="pending">0</span>
                </button>

                <button class="booking-nav-btn" type="button" data-booking-filter="Cancelled">
                    <i class="fas fa-times-circle"></i> Cancelled <span class="booking-filter-count" data-booking-count="cancelled">0</span>
                </button>
                <button class="booking-nav-btn" type="button" data-booking-filter="Completed">
                    <i class="fas fa-heart"></i> Completed <span class="booking-filter-count" data-booking-count="completed">0</span>
                </button>

            </div>

            <!-- SEARCH -->
            <div class="booking-search">

                <input class="form-control" type="text" placeholder="Search customer booking...">

                <button>
                    <i class="fas fa-search"></i>
                </button>

            </div>

            <!-- TABLE -->
            <div class="table-wrapper table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Package</th>
                            <th>Date</th>
                            <th>Guests</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody id="adminBookingsTable" class="skeleton-table">
                        <div class="skeleton-row">
                            <div class="skeleton-cell wide"></div>
                            <div class="skeleton-cell med"></div>
                            <div class="skeleton-cell narrow"></div>
                            <div class="skeleton-cell narrow"></div>
                            <div class="skeleton-cell narrow"></div>
                            <div class="skeleton-cell narrow"></div>
                            <div class="skeleton-cell short"></div>
                        </div>
                        <div class="skeleton-row">
                            <div class="skeleton-cell wide"></div>
                            <div class="skeleton-cell med"></div>
                            <div class="skeleton-cell narrow"></div>
                            <div class="skeleton-cell narrow"></div>
                            <div class="skeleton-cell narrow"></div>
                            <div class="skeleton-cell narrow"></div>
                            <div class="skeleton-cell short"></div>
                        </div>
                        <div class="skeleton-row">
                            <div class="skeleton-cell wide"></div>
                            <div class="skeleton-cell med"></div>
                            <div class="skeleton-cell narrow"></div>
                            <div class="skeleton-cell narrow"></div>
                            <div class="skeleton-cell narrow"></div>
                            <div class="skeleton-cell narrow"></div>
                            <div class="skeleton-cell short"></div>
                        </div>
                    </tbody>

                </table>

            </div>

        </main>

        <div class="modal fade booking-create-modal" id="bookingCreateModal" tabindex="-1" aria-labelledby="bookingCreateTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <form id="bookingCreateForm">
                        <div class="modal-header">
                            <h2 class="modal-title fs-5" id="bookingCreateTitle">Add Wedding Booking</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p class="booking-create-help">If the email belongs to an existing customer account, this booking will be linked to it automatically.</p>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="bookingClientName">Client name</label>
                                    <input class="form-control" id="bookingClientName" name="client_name" type="text" maxlength="150" autocomplete="name" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="bookingClientEmail">Client email</label>
                                    <input class="form-control" id="bookingClientEmail" name="client_email" type="email" maxlength="190" autocomplete="email" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="bookingClientPhone">Phone number</label>
                                    <input class="form-control" id="bookingClientPhone" name="client_phone" type="tel" maxlength="40" autocomplete="tel">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="bookingWeddingDate">Wedding date</label>
                                    <input class="form-control" id="bookingWeddingDate" name="wedding_date" type="date">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="bookingWeddingType">Wedding type</label>
                                    <input class="form-control" id="bookingWeddingType" name="wedding_type" type="text" maxlength="100" placeholder="e.g. Beach ceremony">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="bookingPackageName">Package or service</label>
                                    <input class="form-control" id="bookingPackageName" name="package_name" type="text" maxlength="180" placeholder="e.g. Isla Signature Package">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="bookingGuestCount">Number of guests</label>
                                    <input class="form-control" id="bookingGuestCount" name="guest_count" type="number" min="1" max="65535" value="1" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="bookingTotalAmount">Total amount (PHP)</label>
                                    <input class="form-control" id="bookingTotalAmount" name="total_amount" type="number" min="0" max="9999999999.99" step="0.01" value="0.00" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="bookingAdminNotes">Admin notes</label>
                                    <textarea class="form-control" id="bookingAdminNotes" name="admin_notes" rows="3" maxlength="5000"></textarea>
                                </div>
                            </div>
                            <p class="booking-create-error" id="bookingCreateError" role="alert" hidden></p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary" id="bookingCreateSubmit">Add Booking</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script src="../js/notifications.js?v=20261210-a11y-stack"></script>
    <script src="../js/bookings.js?v=20261221-booking-print-photos-details"></script>
</body>

</html>
