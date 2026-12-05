<?php

declare(strict_types=1);

/* ---------- SESSION ---------- */
require_once dirname(__DIR__, 2) . '/config/session.php';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* ---------- DATABASE CONNECTION (pareho ng Home_page.php) ---------- */
try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=isla_de_amor;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]
    );
} catch (PDOException $e) {
    error_log('Isla De Amor profile error: ' . $e->getMessage());
    http_response_code(500);
    exit('Database connection failed.');
}

/* ---------- HELPERS (pareho ng Home_page.php) ---------- */
function islaCurrentUser(PDO $pdo): ?array
{
    $userId = $_SESSION['user']['id']
        ?? $_SESSION['user_id']
        ?? $_SESSION['id']
        ?? null;

    if (!$userId || !is_numeric($userId)) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, status
         FROM users
         WHERE id = ?
         LIMIT 1'
    );
    $stmt->execute([(int) $userId]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'active') {
        unset($_SESSION['user'], $_SESSION['user_id'], $_SESSION['id']);
        return null;
    }

    return $user;
}

/* ---------- AUTH GUARD ---------- */
$sessionUser = islaCurrentUser($pdo);

if ($sessionUser === null) {
    // Hindi naka-login -> balik sa Login.php (nasa ROOT)
    header('Location: Login.php');
    exit;
}

$currentUser = $sessionUser;
?>
<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
        content="Manage your <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> wedding profile, personal information, bookings and wedding planning progress.">

    <title>My Profile | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">

    <!-- PROFILE CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet"
        href="../css/My_profile.css?v=20261202-ocean-dark-7">

    <!-- GOOGLE FONTS -->
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap"
        rel="stylesheet">

    <!-- FONT AWESOME -->
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <!-- =====================================================
         SESSION -> LOCALSTORAGE SYNC
         Para ma-fill ng My_profile.js ang pangalan/email mo
         sa #displayName, #profileName, #profileEmail.
    ====================================================== -->
    <script>
        (function() {
            try {
                var data = <?php echo json_encode([
                                'userName'  => $sessionUser['full_name'],
                                'userEmail' => $sessionUser['email'],
                                'userId'    => (int) $sessionUser['id']
                            ], JSON_UNESCAPED_UNICODE); ?>;

                localStorage.setItem("isLoggedIn", "true");
                localStorage.setItem("userName", data.userName);
                localStorage.setItem("userEmail", data.userEmail);
                localStorage.setItem("currentUserId", String(data.userId));
            } catch (error) {
                console.warn("Unable to sync session to localStorage:", error);
            }
        })();
    </script>
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
    <script src="../js/delete-confirm.js?v=20261205-site-dialogs"></script>
</head>

<body>

    <!-- =====================================================
     ANIMATED SCANNER BACKGROUND
====================================================== -->

    <div class="scanner-background">

        <div class="scanner-grid"></div>

        <div class="scanner-glow scanner-glow-one"></div>
        <div class="scanner-glow scanner-glow-two"></div>

        <div class="scanner-line"></div>
        <div class="scanner-horizontal-line"></div>

        <div class="scanner-orbit orbit-one"></div>
        <div class="scanner-orbit orbit-two"></div>

        <div class="scanner-particles"></div>

    </div>

    <!-- FIXED: dati <main> ito na naka-nest sa loob ng isa pang <main> (invalid HTML) -->
    <div class="bookings-page">

        <!-- BACK BUTTON -->

        <button
            onclick="history.back()"
            class="back-btn"
            type="button">

            <i class="fas fa-arrow-left"></i>
            Back

        </button>
        <button type="button" id="pageThemeToggle" class="nav-icon-btn theme-toggle page-theme-toggle" aria-label="Switch to dark mode" aria-pressed="false"><span class="page-theme-icon" aria-hidden="true"><i class="fa-regular fa-moon"></i></span></button>

        <!-- =====================================================
         MAIN PROFILE DASHBOARD
    ======================================================= -->

        <main class="profile-shell">

            <!-- DASHBOARD INTRO -->

            <section class="dashboard-heading">

                <div>

                    <p class="eyebrow">
                        PERSONAL DASHBOARD
                    </p>

                    <h2>
                        Welcome to Your Love Story
                    </h2>

                    <p>
                        Everything about your wedding journey,
                        beautifully organized in one place.
                    </p>

                </div>

                <div class="dashboard-date">

                    <i class="fas fa-heart"></i>

                    <span>
                        <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Member
                    </span>

                </div>

            </section>

            <!-- =================================================
             PROFILE GRID
        ================================================== -->

            <section class="profile-dashboard">

                <!-- =============================================
                 LEFT PROFILE PANEL
            ============================================== -->

                <div class="left-panel">

                    <div class="profile-card">

                        <!-- PROFILE HEADER -->

                        <div class="profile-header">

                            <div class="profile-image-wrapper">

                                <img
                                    src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>"
                                    class="profile-img"
                                    id="profileImage"
                                    alt="Profile Image" data-electric-logo="true">

                                <span class="online-indicator"></span>

                            </div>

                            <h2 id="displayName">
                                Welcome, <?php echo htmlspecialchars($currentUser['full_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </h2>

                            <p class="profile-role">
                                <i class="fas fa-heart"></i>
                                <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Member
                            </p>

                            <input type="file"
                                id="profileUpload"
                                accept="image/*"
                                hidden>

                            <div class="profile-buttons">

                                <button type="button"
                                    id="changePhotoBtn"
                                    class="change-photo-btn">

                                    <i class="fas fa-camera"></i>
                                    Change Photo

                                </button>

                                <button type="button"
                                    class="edit-btn"
                                    id="editProfileBtn">

                                    <i class="fas fa-pen"></i>
                                    Edit Profile

                                </button>

                            </div>

                        </div>

                        <!-- PERSONAL INFORMATION -->

                        <div class="profile-info">

                            <div class="section-heading">

                                <div>
                                    <span class="section-icon">
                                        <i class="fas fa-user"></i>
                                    </span>

                                    <h3>
                                        Personal Information
                                    </h3>
                                </div>

                            </div>

                            <div class="info-box">

                                <label>
                                    <i class="fas fa-user"></i>
                                    Full Name
                                </label>

                                <p id="profileName">
                                    <?php echo htmlspecialchars($currentUser['full_name'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>

                            </div>

                            <div class="info-box">

                                <label>
                                    <i class="fas fa-envelope"></i>
                                    Email Address
                                </label>

                                <p id="profileEmail">
                                    <?php echo htmlspecialchars($currentUser['email'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>

                            </div>

                            <div class="info-box">

                                <label>
                                    <i class="fas fa-phone"></i>
                                    Phone Number
                                </label>

                                <p id="profilePhone">
                                    Not Provided
                                </p>

                            </div>

                            <div class="info-box">

                                <label>
                                    <i class="fas fa-location-dot"></i>
                                    Location
                                </label>

                                <p id="profileLocation">
                                    General Luna, Siargao Island, Philippines
                                </p>

                            </div>

                        </div>

                        <!-- EDIT PROFILE FORM -->

                        <div class="edit-profile-panel"
                            id="editProfilePanel"
                            hidden>

                            <h3>
                                <i class="fas fa-user-pen"></i>
                                Update Your Information
                            </h3>

                            <form id="profileEditForm">

                                <div class="field">

                                    <label for="editName">
                                        Full Name
                                    </label>

                                    <input type="text"
                                        id="editName"
                                        value="<?php echo htmlspecialchars($currentUser['full_name'], ENT_QUOTES, 'UTF-8'); ?>">

                                </div>

                                <div class="field">

                                    <label for="editEmail">
                                        Email Address
                                    </label>

                                    <input type="email"
                                        id="editEmail"
                                        readonly aria-readonly="true" title="Email address is your account login identity and cannot be changed here."
                                        value="<?php echo htmlspecialchars($currentUser['email'], ENT_QUOTES, 'UTF-8'); ?>">

                                </div>

                                <div class="field">

                                    <label for="editPhone">
                                        Phone Number
                                    </label>

                                    <input type="tel"
                                        id="editPhone"
                                        placeholder="+63 900 000 0000">

                                </div>

                                <div class="field">

                                    <label for="editLocation">
                                        Location
                                    </label>

                                    <input type="text"
                                        id="editLocation"
                                        placeholder="Your location">

                                </div>

                                <div class="edit-actions">

                                    <button type="submit"
                                        class="save-profile-btn">

                                        <i class="fas fa-save"></i>
                                        Save Changes

                                    </button>

                                    <button type="button"
                                        id="cancelEditBtn"
                                        class="cancel-edit-btn">

                                        Cancel

                                    </button>

                                </div>

                            </form>

                        </div>

                        <!-- WEDDING DETAILS -->

                        <div class="wedding-details">

                            <div class="section-heading">

                                <div>

                                    <span class="section-icon">
                                        <i class="fas fa-ring"></i>
                                    </span>

                                    <h3>
                                        Wedding Details
                                    </h3>

                                </div>

                            </div>

                            <div class="info-box">

                                <label>
                                    <i class="fas fa-calendar-day"></i>
                                    Wedding Date
                                </label>

                                <p id="profileWeddingDate">
                                    Not Booked Yet
                                </p>

                            </div>

                            <div class="info-box">

                                <label>
                                    <i class="fas fa-champagne-glasses"></i>
                                    Wedding Venue
                                </label>

                                <p id="profileVenue">
                                    Not Booked Yet
                                </p>

                            </div>

                            <div class="info-box">

                                <label>
                                    <i class="fas fa-users"></i>
                                    Expected Guests
                                </label>

                                <p id="profileGuests">
                                    0 Guests
                                </p>

                            </div>

                            <div class="info-box">

                                <label>
                                    <i class="fas fa-box-open"></i>
                                    Selected Package
                                </label>

                                <p id="profilePackage">
                                    Not Selected
                                </p>

                            </div>

                            <div class="info-box">

                                <label>
                                    <i class="fas fa-receipt"></i>
                                    Booking Status
                                </label>

                                <p id="profileBookingStatus">
                                    No Active Booking
                                </p>

                            </div>

                        </div>

                        <!-- PROFILE COMPLETION -->

                        <div class="completion-card">

                            <div class="completion-heading">

                                <h3>
                                    Profile Completion
                                </h3>

                                <i class="fas fa-chart-pie"></i>

                            </div>

                            <div class="circle-progress">

                                <svg viewBox="0 0 120 120">

                                    <circle
                                        class="progress-circle-bg"
                                        cx="60"
                                        cy="60"
                                        r="50">
                                    </circle>

                                    <circle
                                        class="progress-circle-fill"
                                        cx="60"
                                        cy="60"
                                        r="50">
                                    </circle>

                                </svg>

                                <span id="completionPercent">
                                    80%
                                </span>

                            </div>

                            <p>
                                Complete your personal information
                                to make your profile more complete.
                            </p>

                        </div>

                    </div>

                </div>

                <!-- =============================================
                 RIGHT DASHBOARD PANEL
            ============================================== -->

                <div class="right-panel">

                    <!-- WEDDING PROGRESS -->

                    <div class="progress-card">

                        <div class="card-top-heading">

                            <div>

                                <p class="eyebrow">
                                    YOUR JOURNEY
                                </p>

                                <h3>
                                    Wedding Planning Progress
                                </h3>

                            </div>

                            <span class="progress-icon">
                                <i class="fas fa-chart-line"></i>
                            </span>

                        </div>

                        <div class="progress-bar">

                            <div class="progress-fill"
                                id="progressFill">
                            </div>

                        </div>

                        <div class="progress-labels">

                            <span id="progressText">
                                0% Complete
                            </span>

                            <span>
                                Dream Wedding Journey
                            </span>

                        </div>

                    </div>

                    <!-- STATISTICS -->

                    <div class="stats-container">

                        <div class="stat-card">

                            <div class="stat-icon">
                                <i class="fas fa-calendar-check"></i>
                            </div>

                            <h2 id="totalBookings">
                                0
                            </h2>

                            <p>
                                Total Bookings
                            </p>

                        </div>

                        <div class="stat-card">

                            <div class="stat-icon">
                                <i class="fas fa-paper-plane"></i>
                            </div>

                            <h2 id="messageCount">
                                0
                            </h2>

                            <p>
                                Messages Sent
                            </p>

                        </div>

                        <div class="stat-card">

                            <div class="stat-icon">
                                <i class="fas fa-comments"></i>
                            </div>

                            <h2 id="replyCount">
                                0
                            </h2>

                            <p>
                                Admin Replies
                            </p>

                        </div>

                    </div>

                    <!-- WEDDING COUNTDOWN -->

                    <div class="countdown-card">

                        <div class="countdown-decoration">
                            <i class="fas fa-heart"></i>
                        </div>

                        <p class="eyebrow">
                            COUNTING EVERY MOMENT
                        </p>

                        <h3>
                            Wedding Countdown
                        </h3>

                        <div class="countdown-main">

                            <h2 id="daysLeft">
                                120
                            </h2>

                            <span>
                                Days Remaining
                            </span>

                        </div>

                        <p class="countdown-note">
                            Your beautiful forever is getting closer.
                        </p>

                    </div>

                    <!-- RECENT BOOKINGS -->

                    <div class="recent-bookings">

                        <div class="recent-heading">

                            <div>

                                <p class="eyebrow">
                                    YOUR RESERVATIONS
                                </p>

                                <h3>
                                    Recent Bookings
                                </h3>

                            </div>

                            <a href="My_bookings.php"
                                class="view-all-btn">

                                View All
                                <i class="fas fa-arrow-right"></i>

                            </a>

                        </div>

                        <ul id="bookingList">

                            <li class="empty-booking">

                                <i class="fas fa-calendar-plus"></i>

                                <p>
                                    No bookings available yet.
                                </p>

                                <a href="Services.php">
                                    Explore Wedding Services
                                </a>

                            </li>

                        </ul>

                    </div>

                    <!-- QUICK ACCESS -->

                    <div class="quick-access-card">

                        <p class="eyebrow">
                            QUICK ACCESS
                        </p>

                        <h3>
                            Continue Your Wedding Journey
                        </h3>

                        <div class="quick-access-grid">

                            <a href="Services.php"
                                class="quick-access-item">

                                <i class="fas fa-gem"></i>

                                <span>
                                    Explore Services
                                </span>

                            </a>

                            <a href="Book_Now.php"
                                class="quick-access-item">

                                <i class="fas fa-calendar-plus"></i>

                                <span>
                                    New Booking
                                </span>

                            </a>

                            <a href="Contact_Us.php"
                                class="quick-access-item">

                                <i class="fas fa-envelope"></i>

                                <span>
                                    Contact Team
                                </span>

                            </a>

                            <a href="My_bookings.php"
                                class="quick-access-item">

                                <i class="fas fa-clipboard-list"></i>

                                <span>
                                    My Reservations
                                </span>

                            </a>

                        </div>

                    </div>

                </div>

            </section>

        </main>

    </div>

    <!-- =====================================================
     JAVASCRIPT
====================================================== -->

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/My_profile.js?v=20261205-site-dialogs"></script>

    <script src="../js/Home_page.js?v=20261205-site-dialogs"></script>
</body>

</html>
