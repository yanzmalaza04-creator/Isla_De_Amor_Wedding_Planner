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
    <meta name="csrf-token" content="<?= htmlspecialchars((string)$_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

    <meta name="description" content="Manage your <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> account settings, profile information, security, and notification preferences.">

    <title>Settings | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">

    <!-- SETTINGS CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/Settings.css?v=20261202-ocean-dark-5">

    <!-- GOOGLE FONTS -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;600;700&family=Great+Vibes&display=swap" rel="stylesheet">

    <!-- FONT AWESOME -->
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
    <script src="../js/delete-confirm.js?v=20261205-site-dialogs"></script>
</head>

<body>

    <!-- =====================================================
     AURORA BACKGROUND
====================================================== -->

    <div class="aurora-background" aria-hidden="true">

        <div class="aurora aurora-one"></div>
        <div class="aurora aurora-two"></div>
        <div class="aurora aurora-three"></div>
        <div class="aurora aurora-four"></div>

    </div>

    <!-- =====================================================
     BACK BUTTON
====================================================== -->

    <button onclick="history.back()" class="back-btn" type="button">

        <i class="fas fa-arrow-left"></i>

        Back

    </button>
    <button type="button" id="pageThemeToggle" class="nav-icon-btn theme-toggle page-theme-toggle" aria-label="Switch to dark mode" aria-pressed="false"><span class="page-theme-icon" aria-hidden="true"><i class="fa-regular fa-moon"></i></span></button>

    <!-- =====================================================
     SETTINGS PAGE
====================================================== -->

    <main class="settings-page">

        <!-- PAGE HEADER -->

        <header class="settings-header">

            <div class="header-content">

                <p class="eyebrow">
                    <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Account Center
                </p>

                <h1>Account Settings</h1>

                <p>
                    Manage your personal information, security preferences,
                    notifications, and privacy settings in one place.
                </p>

            </div>

            <div class="settings-header-icon">
                <i class="fas fa-sliders"></i>
            </div>

        </header>

        <!-- SETTINGS LAYOUT -->

        <div class="settings-layout">

            <!-- =================================================
             SIDEBAR NAVIGATION
        ================================================== -->

            <aside class="settings-sidebar">

                <p class="sidebar-title">Settings Menu</p>

                <a href="#profileSettings"
                    class="sidebar-link active">

                    <i class="fas fa-user"></i>
                    Profile Information

                </a>

                <a href="#securitySettings"
                    class="sidebar-link">

                    <i class="fas fa-shield-halved"></i>
                    Security

                </a>

                <a href="#notificationSettings"
                    class="sidebar-link">

                    <i class="fas fa-bell"></i>
                    Notifications

                </a>

                <a href="#privacySettings"
                    class="sidebar-link">

                    <i class="fas fa-lock"></i>
                    Privacy

                </a>

                <div class="sidebar-divider"></div>

                <a href="My_profile.php" class="sidebar-link">

                    <i class="fas fa-id-card"></i>
                    My Profile

                </a>

                <a href="My_bookings.php" class="sidebar-link">

                    <i class="fas fa-calendar-check"></i>
                    My Bookings

                </a>

                <a href="Contact_Us.php" class="sidebar-link">

                    <i class="fas fa-headset"></i>
                    Help & Support

                </a>

                <div class="sidebar-help">

                    <i class="fas fa-heart"></i>

                    <h4>Need Assistance?</h4>

                    <p>
                        Our wedding coordination team is ready to help
                        with your account and wedding planning concerns.
                    </p>

                </div>

            </aside>

            <!-- =================================================
             SETTINGS CONTENT
        ================================================== -->

            <div class="settings-content">

                <!-- PROFILE INFORMATION -->

                <section class="settings-card" id="profileSettings">

                    <div class="card-heading">

                        <div class="card-icon">
                            <i class="fas fa-user"></i>
                        </div>

                        <div>
                            <h2>Profile Information</h2>

                            <p>
                                Update your personal details and contact information.
                            </p>
                        </div>

                    </div>

                    <div class="profile-overview">

                        <div class="profile-avatar">
                            <i class="fas fa-user"></i>
                        </div>

                        <div>

                            <h3>Account Profile</h3>

                            <p>
                                Keep your information accurate and up to date.
                            </p>

                            <span class="profile-badge">
                                <i class="fas fa-circle-check"></i>
                                Personal Account
                            </span>

                        </div>

                    </div>

                    <div class="form-grid">

                        <div class="settings-box">

                            <label for="fullName">
                                Full Name
                            </label>

                            <input
                                type="text"
                                id="fullName"
                                name="fullName"
                                placeholder="Enter your full name"
                                autocomplete="name">

                        </div>

                        <div class="settings-box">

                            <label for="email">
                                Email Address
                            </label>

                            <input
                                type="email"
                                id="email"
                                readonly aria-readonly="true" title="Email address is your account login identity and cannot be changed here."
                                name="email"
                                placeholder="Enter your email"
                                autocomplete="email">

                        </div>

                        <div class="settings-box">

                            <label for="phone">
                                Phone Number
                            </label>

                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                placeholder="+63 900 000 0000"
                                autocomplete="tel">

                        </div>

                        <div class="settings-box">

                            <label for="location">
                                Location
                            </label>

                            <input
                                type="text"
                                id="location"
                                name="location"
                                placeholder="City or province"
                                autocomplete="address-level2">

                        </div>

                    </div>

                </section>

                <!-- SECURITY -->

                <section class="settings-card" id="securitySettings">

                    <div class="card-heading">

                        <div class="card-icon">
                            <i class="fas fa-shield-halved"></i>
                        </div>

                        <div>

                            <h2>Security & Password</h2>

                            <p>
                                Protect your account with a secure password.
                            </p>

                        </div>

                    </div>

                    <div class="form-grid">

                        <div class="settings-box full-width">

                            <label for="currentPassword">
                                Current Password
                            </label>

                            <div class="password-wrap">

                                <input
                                    type="password"
                                    id="currentPassword"
                                    name="currentPassword"
                                    placeholder="Enter your current password"
                                    autocomplete="current-password">

                                <button
                                    type="button"
                                    class="password-toggle"
                                    data-target="currentPassword"
                                    aria-label="Show current password">

                                    <i class="fas fa-eye"></i>

                                </button>

                            </div>

                        </div>

                        <div class="settings-box">

                            <label for="newPassword">
                                New Password
                            </label>

                            <div class="password-wrap">

                                <input
                                    type="password"
                                    id="newPassword"
                                    name="newPassword"
                                    placeholder="Create a new password"
                                    autocomplete="new-password">

                                <button
                                    type="button"
                                    class="password-toggle"
                                    data-target="newPassword"
                                    aria-label="Show new password">

                                    <i class="fas fa-eye"></i>

                                </button>

                            </div>

                        </div>

                        <div class="settings-box">

                            <label for="confirmPassword">
                                Confirm New Password
                            </label>

                            <div class="password-wrap">

                                <input
                                    type="password"
                                    id="confirmPassword"
                                    name="confirmPassword"
                                    placeholder="Confirm your new password"
                                    autocomplete="new-password">

                                <button
                                    type="button"
                                    class="password-toggle"
                                    data-target="confirmPassword"
                                    aria-label="Show confirm password">

                                    <i class="fas fa-eye"></i>

                                </button>

                            </div>

                        </div>

                    </div>

                    <div class="security-notice">

                        <i class="fas fa-circle-info"></i>

                        <p>
                            For your protection, use a unique password.
                            Avoid sharing your password with anyone.
                            Password changes should be securely validated
                            by your account system.
                        </p>

                    </div>

                </section>

                <!-- NOTIFICATIONS -->

                <section class="settings-card" id="notificationSettings">

                    <div class="card-heading">

                        <div class="card-icon">
                            <i class="fas fa-bell"></i>
                        </div>

                        <div>

                            <h2>Notification Preferences</h2>

                            <p>
                                Choose how you want to receive wedding updates.
                            </p>

                        </div>

                    </div>

                    <div class="notification-list">

                        <div class="toggle-box">

                            <div class="toggle-description">

                                <strong>Email Notifications</strong>

                                <small>
                                    Save your email update preference. Email delivery requires an email service configured by the site.
                                </small>

                            </div>

                            <label class="switch">

                                <input
                                    type="checkbox"
                                    id="emailNotifications"
                                    name="emailNotifications"
                                    checked>

                                <span class="switch-slider"></span>

                            </label>

                        </div>

                        <div class="toggle-box">

                            <div class="toggle-description">

                                <strong>SMS Notifications</strong>

                                <small>
                                    Save your SMS update preference. Text delivery requires an SMS service configured by the site.
                                </small>

                            </div>

                            <label class="switch">

                                <input
                                    type="checkbox"
                                    id="smsNotifications"
                                    name="smsNotifications">

                                <span class="switch-slider"></span>

                            </label>

                        </div>

                        <div class="toggle-box">

                            <div class="toggle-description">

                                <strong>Push Notifications</strong>

                                <small>
                                    Receive instant updates about your
                                    account and wedding reservations in the in-app notification center. Browser push requires a push service configured by the site.
                                </small>

                            </div>

                            <label class="switch">

                                <input
                                    type="checkbox"
                                    id="pushNotifications"
                                    name="pushNotifications"
                                    checked>

                                <span class="switch-slider"></span>

                            </label>

                        </div>

                        <div class="toggle-box">

                            <div class="toggle-description">

                                <strong>Wedding Inspiration</strong>

                                <small>
                                    Receive wedding ideas, seasonal offers,
                                    and planning inspiration. Delivery requires a messaging service configured by the site.
                                </small>

                            </div>

                            <label class="switch">

                                <input
                                    type="checkbox"
                                    id="marketingNotifications"
                                    name="marketingNotifications">

                                <span class="switch-slider"></span>

                            </label>

                        </div>

                    </div>

                </section>

                <!-- PRIVACY -->

                <section class="settings-card" id="privacySettings">

                    <div class="card-heading">

                        <div class="card-icon">
                            <i class="fas fa-lock"></i>
                        </div>

                        <div>

                            <h2>Privacy & Preferences</h2>

                            <p>
                                Manage your account visibility and preferences.
                            </p>

                        </div>

                    </div>

                    <div class="privacy-option">

                        <i class="fas fa-user-shield"></i>

                        <div>

                            <strong>Account Privacy</strong>

                            <small>
                                Your personal account details should remain private.
                            </small>

                        </div>

                    </div>

                    <div class="privacy-option">

                        <i class="fas fa-envelope-circle-check"></i>

                        <div>

                            <strong>Communication Preferences</strong>

                            <small>
                                Choose which updates you want to receive.
                            </small>

                        </div>

                    </div>

                    <div class="privacy-option">

                        <i class="fas fa-database"></i>

                        <div>

                            <strong>Personal Information</strong>

                            <small>
                                Review and keep your account information accurate.
                            </small>

                        </div>

                    </div>

                </section>

                <!-- DANGER ZONE -->

                <section class="settings-card danger-card">

                    <div class="card-heading">

                        <div class="card-icon">
                            <i class="fas fa-triangle-exclamation"></i>
                        </div>

                        <div>

                            <h2>Account Management</h2>

                            <p>
                                Important actions related to your account.
                            </p>

                        </div>

                    </div>

                    <div class="danger-content">

                        <p>
                            If you no longer wish to use <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>
                            account, contact our team for assistance with
                            account deletion and data-related requests.
                        </p>

                        <a href="Contact_Us.php" class="delete-btn">
                            <i class="fas fa-headset"></i>
                            Contact Support
                        </a>

                    </div>

                </section>

                <!-- SAVE BUTTONS -->

                <div class="settings-actions">

                    <button
                        type="button"
                        class="cancel-btn"
                        id="cancelSettings">

                        Cancel

                    </button>

                    <button
                        type="button"
                        class="save-btn"
                        id="saveSettings">

                        <i class="fas fa-floppy-disk"></i>
                        Save Changes

                    </button>

                </div>

            </div>

        </div>

    </main>

    <!-- =====================================================
     SETTINGS JAVASCRIPT
====================================================== -->

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/Settings.js?v=20261205-site-dialogs"></script>
</body>

</html>
