<?php

declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/session.php';
if (empty($_SESSION['user']['id']) && empty($_SESSION['user_id'])) {
    header('Location: Login.php');
    exit;
}
header('Cache-Control: no-store, private');
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>

<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
        content="Manage and review your <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> wedding reservations, packages, and booking status.">

    <meta name="theme-color" content="#fffaf7">
    <meta name="csrf-token" content="<?= htmlspecialchars((string)$_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

    <title>My Bookings | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">

    <!-- MY BOOKINGS CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/My_bookings.css?v=20261215-booking-fit-story-layout">

    <!-- GOOGLE FONTS -->
    <link
        href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Poppins:wght@300;400;500;600;700;800&family=Playfair+Display:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <!-- FONT AWESOME -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
    <script src="../js/delete-confirm.js?v=20261205-site-dialogs"></script>
</head>

<body
    data-print-site-name="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>"
    data-print-site-logo="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">

    <!-- BACKGROUND -->
    <div class="light-pillar-background" aria-hidden="true">
        <div class="pillar pillar-one"></div>
        <div class="pillar pillar-two"></div>
        <div class="pillar pillar-three"></div>
        <div class="pillar pillar-four"></div>
        <div class="pillar pillar-five"></div>
        <div class="floating-particles"></div>
    </div>


    <!-- MAIN PAGE -->
    <main class="bookings-page">

        <!-- BACK BUTTON -->
        <button
            onclick="history.back()"
            class="back-btn"
            type="button">

            <i class="fas fa-arrow-left"></i>
            Back

        </button>
        <button type="button" id="pageThemeToggle" class="nav-icon-btn theme-toggle page-theme-toggle" aria-label="Switch to dark mode" aria-pressed="false"><span class="page-theme-icon" aria-hidden="true"><i class="fa-regular fa-moon"></i></span></button>


        <!-- HERO SECTION -->
        <header class="booking-hero">

            <div class="hero-decoration">
                <span class="decoration-circle circle-one"></span>
                <span class="decoration-circle circle-two"></span>
                <span class="decoration-circle circle-three"></span>
            </div>

            <div class="hero-content">

                <p class="eyebrow">
                    <i class="fas fa-heart"></i>
                    YOUR LOVE STORY, BEAUTIFULLY PLANNED
                </p>

                <h1>
                    My <span>Wedding</span> Bookings
                </h1>

                <p class="hero-description">
                    Every beautiful celebration begins with a dream.
                    Keep track of your wedding reservations, selected
                    packages, and special arrangements all in one place.
                </p>

                <div class="hero-buttons">

                    <a href="Services.php" class="btn-explore">
                        <i class="fas fa-gem"></i>
                        Explore Services
                    </a>

                    <a href="Book_Now.php" class="btn-create">
                        <i class="fas fa-plus"></i>
                        New Booking
                    </a>

                </div>

            </div>

            <div class="hero-bottom-decoration">
                <span></span>
                <i class="fas fa-heart"></i>
                <span></span>
            </div>

        </header>


        <!-- BOOKING DASHBOARD -->
        <section class="booking-dashboard">

            <div class="dashboard-heading">

                <div>

                    <p class="eyebrow">YOUR WEDDING DASHBOARD</p>

                    <h2>Reservation Overview</h2>

                    <p>
                        Monitor your wedding arrangements and booking activity.
                    </p>

                </div>

                <div class="dashboard-heading-actions">
                    <a class="my-profile-shortcut" href="My_profile.php"><i class="fas fa-user-circle"></i> My Profile</a>
                    <div class="dashboard-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                </div>

            </div>


            <!-- BOOKING STATISTICS -->
            <div class="booking-stats">

                <article class="stat-card">

                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>

                    <div>
                        <h3 id="totalBookingCount">0</h3>
                        <p>Total Bookings</p>
                    </div>

                </article>


                <article class="stat-card">

                    <div class="stat-icon pending-icon">
                        <i class="fas fa-clock"></i>
                    </div>

                    <div>
                        <h3 id="pendingBookingCount">0</h3>
                        <p>Pending</p>
                    </div>

                </article>


                <article class="stat-card">

                    <div class="stat-icon confirmed-icon">
                        <i class="fas fa-circle-check"></i>
                    </div>

                    <div>
                        <h3 id="confirmedBookingCount">0</h3>
                        <p>Confirmed</p>
                    </div>

                </article>


                <article class="stat-card">

                    <div class="stat-icon cancelled-icon">
                        <i class="fas fa-calendar-xmark"></i>
                    </div>

                    <div>
                        <h3 id="cancelledBookingCount">0</h3>
                        <p>Cancelled</p>
                    </div>

                </article>

            </div>


            <!-- BOOKING CONTROLS -->
            <section class="booking-controls">

                <div class="filter-heading">

                    <div>

                        <h3>
                            <i class="fas fa-list-check"></i>
                            Your Reservations
                        </h3>

                        <p>
                            View and manage your wedding bookings.
                        </p>

                    </div>

                    <div class="booking-search">

                        <i class="fas fa-search"></i>

                        <input
                            type="search"
                            id="bookingSearch"
                            placeholder="Search your bookings..."
                            aria-label="Search bookings">

                    </div>

                </div>


                <!-- STATUS FILTERS -->
                <div class="booking-filter-tabs">

                    <button
                        type="button"
                        class="filter-btn active"
                        data-filter="all"
                        aria-pressed="true">

                        All Bookings

                    </button>

                    <button
                        type="button"
                        class="filter-btn"
                        data-filter="pending"
                        aria-pressed="false">

                        Pending

                    </button>

                    <button
                        type="button"
                        class="filter-btn"
                        data-filter="confirmed"
                        aria-pressed="false">

                        Confirmed

                    </button>

                    <button
                        type="button"
                        class="filter-btn"
                        data-filter="cancelled"
                        aria-pressed="false">

                        Cancelled

                    </button>

                    <button
                        type="button"
                        class="filter-btn"
                        data-filter="completed"
                        aria-pressed="false">

                        Completed

                    </button>

                </div>

            </section>


            <!-- BOOKING LIST
                 My_bookings.js should render booking cards
                 inside #bookingList.
            -->

            <section
                class="booking-container"
                id="bookingContainer"
                aria-live="polite"
                aria-label="Your wedding reservations">

                <div class="booking-loading">
                    <i class="fas fa-heart"></i>
                    <p>Preparing your wedding reservations...</p>
                </div>

            </section>

            <!-- EMPTY BOOKING STATE -->
            <section
                class="empty-bookings"
                id="emptyBookings"
                hidden>

                <div class="empty-icon">
                    <i class="fas fa-calendar-heart"></i>
                </div>

                <h2>No Wedding Bookings Yet</h2>

                <p>
                    Your dream wedding journey starts here.
                    Explore our exclusive services and create
                    your first reservation with <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>.
                </p>

                <a href="Services.php" class="btn-explore">
                    <i class="fas fa-gem"></i>
                    Explore Wedding Services
                </a>

            </section>


            <!-- SEARCH/FILTER EMPTY MESSAGE -->
            <p
                id="bookingEmptyMessage"
                class="booking-empty-message"
                role="status"
                hidden>

                No bookings match your search or selected filter.

            </p>

        </section>


        <!-- WEDDING PACKAGE PROMOTION -->
        <section class="package-promotion">

            <div class="promotion-content">

                <p class="eyebrow">
                    <i class="fas fa-crown"></i>
                    EXCLUSIVE WEDDING EXPERIENCE
                </p>

                <h2>
                    Your Perfect Day Deserves
                    <span>Something Extraordinary.</span>
                </h2>

                <p>
                    From breathtaking island venues to elegant
                    wedding gowns, premium catering, and personalized
                    coordination, let <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> bring your vision
                    to life.
                </p>

                <a href="Services.php" class="promotion-btn">
                    Discover Our Packages
                    <i class="fas fa-arrow-right"></i>
                </a>

            </div>

            <div class="promotion-decoration">
                <i class="fas fa-gem"></i>
            </div>

        </section>


        <!-- BOOKING ASSISTANCE -->
        <section class="booking-assistance">

            <div class="assistance-icon">
                <i class="fas fa-headset"></i>
            </div>

            <div class="assistance-content">

                <h2>Need Help With Your Reservation?</h2>

                <p>
                    Our wedding concierge team is ready to assist
                    you with booking updates, package inquiries,
                    and special wedding requests.
                </p>
                <p><a href="Booking_Information.php">Booking, cancellation, refund and privacy information</a></p>

            </div>

            <a href="Contact_Us.php" class="assistance-btn">
                Contact Our Team
                <i class="fas fa-arrow-right"></i>
            </a>

        </section>


        <section class="customer-payments-panel" aria-labelledby="customerPaymentsTitle">
            <div class="dashboard-heading">
                <div>
                    <p class="eyebrow">SECURE TRANSACTION HISTORY</p>
                    <h2 id="customerPaymentsTitle">My Payments</h2>
                    <p>View verified payments, recorded refunds and booking balances.</p>
                </div><i class="fas fa-receipt"></i>
            </div>
            <form id="customerPaymentForm" class="customer-payment-submit" hidden>
                <h3>Submit a deposit or final payment</h3>
                <p>After booking, submit your GCash/bank reference and receipt here. The team manually verifies transfers; this website does not process payments.</p>
                <div class="customer-payment-fields">
                    <div>
                        <label for="customerPaymentBooking">Booking</label>
                        <select id="customerPaymentBooking" name="booking_id" required>
                            <option value="">Loading eligible bookings…</option>
                        </select>
                    </div>
                    <div>
                        <label for="customerPaymentStage">Payment stage</label>
                        <select id="customerPaymentStage" name="stage" required>
                            <option value="deposit">50% deposit</option>
                            <option value="full">Remaining balance / full payment</option>
                        </select>
                    </div>
                    <div>
                        <label for="customerPaymentReference">Transfer reference</label>
                        <input id="customerPaymentReference" name="reference_code" type="text" maxlength="120" required>
                    </div>
                    <div>
                        <label for="customerPaymentReceipt">Receipt image</label>
                        <input id="customerPaymentReceipt" name="receipt" type="file" accept="image/jpeg,image/png,image/webp" required>
                    </div>
                </div>
                <button class="btn-create" type="submit" id="customerPaymentSubmit">Submit for verification</button>
                <p id="customerPaymentMessage" class="customer-payment-message" role="status" aria-live="polite"></p>
            </form>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Booking</th>
                            <th>Record amount</th>
                            <th>Verified for record</th>
                            <th>Refunded</th>
                            <th>Booking total</th>
                            <th>Net received for booking</th>
                            <th>Balance</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Receipt</th>
                        </tr>
                    </thead>
                    <tbody id="customerPaymentRows">
                        <tr>
                            <td colspan="12">Loading payment history…</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>


    <!-- BOOKING DETAILS MODAL -->
    <div
        class="booking-modal"
        id="bookingDetailsModal"
        aria-hidden="true"
        role="dialog"
        aria-modal="true"
        aria-labelledby="bookingModalTitle">

        <div class="booking-modal-content">

            <button
                type="button"
                class="modal-close"
                id="closeBookingModal"
                aria-label="Close booking details">

                <i class="fas fa-times"></i>

            </button>

            <p class="eyebrow"><?= htmlspecialchars(mb_strtoupper(app_site_name(), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?> RESERVATION</p>

            <h2 id="bookingModalTitle">Booking Details</h2>

            <button type="button" class="booking-modal-print" id="printBookingDetails">
                <i class="fa-solid fa-print" aria-hidden="true"></i> Print booking
            </button>

            <div id="bookingModalContent">
                <!-- Booking details are rendered by My_bookings.js -->
            </div>

        </div>

    </div>


    <!-- CANCEL BOOKING CONFIRMATION MODAL -->
    <div
        class="cancel-modal"
        id="cancelBookingModal"
        aria-hidden="true"
        role="dialog"
        aria-modal="true"
        aria-labelledby="cancelModalTitle">

        <div class="cancel-modal-content">

            <div class="cancel-icon">
                <i class="fas fa-calendar-xmark"></i>
            </div>

            <h2 id="cancelModalTitle">Cancel Reservation?</h2>

            <p>
                Are you sure you want to cancel this wedding
                reservation? Please review your booking details
                before proceeding. Cancellation does not automatically return
                any payment. Refunds are handled manually and may be reduced by previously agreed non-refundable booking costs. Please review the refund information in My Bookings and contact our team to request a refund.
            </p>

            <div class="cancel-actions">

                <button
                    type="button"
                    id="keepBookingBtn">

                    Keep Booking

                </button>

                <button
                    type="button"
                    id="confirmCancelBookingBtn">

                    Confirm Cancellation

                </button>

            </div>

        </div>

    </div>


    <!-- JAVASCRIPT -->
    <script>
        window.islaCurrentUser = <?= json_encode($_SESSION['user'] ?? null, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?: 'null' ?>;
    </script>
    <!-- Load booking logic first. -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/My_bookings.js?v=20261215-booking-measurements-dark-badge-contrast" defer></script>
    <script src="../js/Home_page.js?v=20261206-page-theme-toggle" defer></script>

</body>

</html>
