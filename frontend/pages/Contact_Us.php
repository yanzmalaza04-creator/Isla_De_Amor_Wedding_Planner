<?php
require_once dirname(__DIR__, 2) . '/config/session.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

$contactDefaults = [
    'contact_hero_image' => 'images/contact_us.jpg',
    'contact_eyebrow' => 'GET IN TOUCH',
    'contact_title' => 'Contact Information',
    'contact_description' => 'Reach out to our team. We are here to make your wedding planning experience seamless and memorable.',
    'contact_location_line1' => 'General Luna',
    'contact_location_line2' => 'Siargao Island, Surigao del Norte',
    'contact_location_line3' => 'Philippines',
    'contact_phone_1' => '+63 912 345 6789',
    'contact_phone_2' => '+63 998 765 4321',
    'contact_email_1' => 'info@IslaDeAmor.com',
    'contact_email_2' => 'bookings@IslaDeAmor.com',
    'contact_hours_weekdays' => 'Monday - Friday: 9:00 AM - 6:00 PM',
    'contact_hours_saturday' => 'Saturday: 10:00 AM - 4:00 PM',
    'contact_hours_sunday' => 'Sunday: Closed',
    'contact_social_title' => 'Follow Our Journey',
    'contact_social_description' => 'Discover wedding inspirations and island moments.',
    'contact_facebook_url' => 'https://www.facebook.com/',
    'contact_instagram_url' => 'https://www.instagram.com/',
    'contact_tiktok_url' => 'https://www.tiktok.com/',
];
$contactSettings = $contactDefaults;
try {
    $contactStatement = app_db()->query(
        "SELECT content_key, content_value FROM homepage_content WHERE content_key LIKE 'contact_%'"
    );
    foreach ($contactStatement->fetchAll(PDO::FETCH_KEY_PAIR) as $key => $value) {
        if (array_key_exists($key, $contactDefaults) && trim((string)$value) !== '') {
            $contactSettings[$key] = (string)$value;
        }
    }
} catch (Throwable $error) {
    error_log('Unable to load public contact settings: ' . $error->getMessage());
}
$contactValue = static fn(string $key): string => (string)($contactSettings[$key] ?? $contactDefaults[$key] ?? '');
$contactHeroPath = $contactValue('contact_hero_image');
$contactHeroImage = preg_match('#\Auploads/gallery/homepage-[a-z0-9_-]+-[a-f0-9]{24}\.(?:png|jpg|webp)\z#i', $contactHeroPath)
    && is_file(app_path($contactHeroPath))
        ? url($contactHeroPath)
        : url('images/contact_us.jpg');
$contactEscape = static fn(string $key): string => htmlspecialchars($contactValue($key), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$contactEmail = static function (string $key) use ($contactValue, $contactDefaults): string {
    $email = $contactValue($key);
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : $contactDefaults[$key];
};
$contactPhoneLink = static fn(string $key): string => (string)preg_replace('/[^0-9+]/', '', $contactValue($key));
$contactSocialUrl = static function (string $key) use ($contactValue, $contactDefaults): string {
    $url = $contactValue($key);
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    return filter_var($url, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], true)
        ? $url
        : $contactDefaults[$key];
};
$contactLocation = implode(', ', array_filter([
    $contactValue('contact_location_line1'),
    $contactValue('contact_location_line2'),
    $contactValue('contact_location_line3'),
], static fn(string $line): bool => trim($line) !== ''));

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- CSRF TOKEN FOR SECURE CONTACT API REQUESTS -->
    <meta name="csrf-token"
        content="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

    <meta name="description"
        content="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> - Luxury island wedding planning, romantic venues, wedding packages, and personalized wedding services.">

    <meta name="theme-color" content="#fffaf7">

    <title><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> | Luxury Island Wedding Planner</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- MAIN CSS -->
    <link rel="stylesheet" href="../css/Contact.css?v=20261202-search-scroll">
    <!-- GOOGLE FONTS -->
    <link
        href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap"
        rel="stylesheet">

    <!-- FONT AWESOME -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
    <script src="../js/delete-confirm.js?v=20261205-site-dialogs"></script>
</head>

<body>

    <!-- ANIMATED BACKGROUND -->
    <div class="dot-field-background" aria-hidden="true">
        <div class="dot-layer dot-layer-one"></div>
        <div class="dot-layer dot-layer-two"></div>
        <div class="dot-layer dot-layer-three"></div>

        <div class="floating-orb orb-one"></div>
        <div class="floating-orb orb-two"></div>
        <div class="floating-orb orb-three"></div>
    </div>

    <!-- SHARED NAVBAR -->
    <nav class="navbar" aria-label="Main navigation">

        <a href="../../index.php" class="logo-section">
            <img src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> logo" data-electric-logo="true">
            <span class="logo-text"><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span>
        </a>

        <div class="nav-links">
            <a href="../../index.php">Home</a>
            <a href="Services.php">Services</a>
            <a href="Contact_Us.php" class="active" aria-current="page">Contact</a>

            <a href="Book_Now.php" class="btn-booknow">
                <i class="fa-regular fa-calendar-check" aria-hidden="true"></i>
                Book Now
            </a>
        </div>

        <div class="nav-right-section">

            <div class="nav-tools">
                <button
                    type="button"
                    class="nav-icon-btn"
                    id="searchToggle"
                    aria-label="Open search"
                    aria-expanded="false"
                    aria-controls="floatingSearchPanel"
                    title="Search services">

                    <i class="fas fa-search" aria-hidden="true"></i>
                </button>

                <button
                    type="button"
                    class="nav-icon-btn theme-toggle"
                    id="themeToggle"
                    aria-label="Switch theme"
                    aria-pressed="false"
                    title="Switch theme">

                    <span id="themeIcon" aria-hidden="true">☾</span>
                </button>
            </div>

            <div class="heart-menu-wrapper">
                <button
                    type="button"
                    id="menuToggle"
                    class="heart-menu-btn"
                    aria-label="Open account menu"
                    aria-expanded="false"
                    aria-controls="menuDropdown">

                    <i class="fa-regular fa-heart" aria-hidden="true"></i>
                </button>

                <div
                    id="menuDropdown"
                    class="heart-menu-dropdown"
                    aria-hidden="true">
                </div>
            </div>

        </div>
    </nav>

    <!-- FLOATING SEARCH PANEL -->
    <section
        class="floating-search-panel"
        id="floatingSearchPanel"
        aria-label="Search wedding services"
        hidden>

        <label for="searchInput">Search wedding services</label>

        <div class="search-box">
            <input
                type="search"
                id="searchInput"
                name="search"
                placeholder="Search venues, gowns, catering..."
                autocomplete="off">

            <button type="button" id="searchBtn" aria-label="Search">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            </button>
        </div>

        <p id="searchResultMessage" aria-live="polite"></p>
        <div id="searchResults" class="search-results" aria-live="polite"></div>
    </section>

    <!-- CONTACT HERO -->
    <header class="contact-hero" style="--page-hero-image: url('<?= htmlspecialchars($contactHeroImage, ENT_QUOTES, 'UTF-8') ?>')">

        <div class="hero-decoration hero-decoration-one"></div>
        <div class="hero-decoration hero-decoration-two"></div>

        <div class="hero-content">

            <span class="hero-icon">
                <i class="fas fa-envelope-open-text" aria-hidden="true"></i>
            </span>

            <p class="eyebrow">YOUR PERSONAL WEDDING CONCIERGE</p>

            <h1>
                Let's Create Your
                <span>Forever Story</span>
            </h1>

            <p class="hero-copy">
                Every beautiful wedding begins with a conversation.
                Tell us your dreams, share your ideas, and let our
                wedding specialists bring your island celebration to life.
            </p>

            <div class="hero-actions">
                <a href="#contactForm" class="btn-primary">
                    <i class="fas fa-comments" aria-hidden="true"></i>
                    Talk to Our Team
                </a>

                <a href="Services.php" class="btn-secondary">
                    Explore Services
                </a>
            </div>

            <div class="hero-trust">
                <span>
                    <i class="fas fa-heart" aria-hidden="true"></i>
                    Personalized Planning
                </span>

                <span>
                    <i class="fas fa-gem" aria-hidden="true"></i>
                    Luxury Experience
                </span>

                <span>
                    <i class="fas fa-headset" aria-hidden="true"></i>
                    Wedding Assistance
                </span>
            </div>

        </div>
    </header>

    <!-- MAIN CONTACT CONTENT -->
    <main class="contact-shell">

        <section class="contact-intro">
            <p class="eyebrow">WE WOULD LOVE TO HEAR FROM YOU</p>

            <h2>
                Let's Make Something
                <span>Beautiful Together</span>
            </h2>

            <p>
                Whether you are planning an intimate beach ceremony
                or a grand island celebration, our team is ready
                to help you with every detail.
            </p>
        </section>

        <!-- CONTACT INFORMATION AND FORM -->
        <section class="contact-grid">

            <!-- CONTACT INFORMATION -->
            <div class="contact-info card">

                <div class="contact-card-heading">
                    <span class="heading-icon">
                        <i class="fas fa-paper-plane" aria-hidden="true"></i>
                    </span>

                    <div>
                        <p class="eyebrow"><?= $contactEscape('contact_eyebrow') ?></p>
                        <h2><?= $contactEscape('contact_title') ?></h2>
                    </div>
                </div>

                <p class="info-description"><?= $contactEscape('contact_description') ?></p>

                <div class="info-list">

                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-location-dot" aria-hidden="true"></i>
                        </div>

                        <div>
                            <span>Our Location</span>
                            <p>
                                <?= $contactEscape('contact_location_line1') ?><br>
                                <?= $contactEscape('contact_location_line2') ?><br>
                                <?= $contactEscape('contact_location_line3') ?>
                            </p>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-phone" aria-hidden="true"></i>
                        </div>

                        <div>
                            <span>Phone Numbers</span>
                            <p>
                                <a href="tel:<?= htmlspecialchars($contactPhoneLink('contact_phone_1'), ENT_QUOTES, 'UTF-8') ?>"><?= $contactEscape('contact_phone_1') ?></a>
                                <br>
                                <a href="tel:<?= htmlspecialchars($contactPhoneLink('contact_phone_2'), ENT_QUOTES, 'UTF-8') ?>"><?= $contactEscape('contact_phone_2') ?></a>
                            </p>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-envelope" aria-hidden="true"></i>
                        </div>

                        <div>
                            <span>Email Address</span>
                            <p>
                                <a href="mailto:<?= htmlspecialchars($contactEmail('contact_email_1'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($contactEmail('contact_email_1'), ENT_QUOTES, 'UTF-8') ?></a>
                                <br>
                                <a href="mailto:<?= htmlspecialchars($contactEmail('contact_email_2'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($contactEmail('contact_email_2'), ENT_QUOTES, 'UTF-8') ?></a>
                            </p>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-clock" aria-hidden="true"></i>
                        </div>

                        <div>
                            <span>Business Hours</span>
                            <p>
                                <?= $contactEscape('contact_hours_weekdays') ?><br>
                                <?= $contactEscape('contact_hours_saturday') ?><br>
                                <?= $contactEscape('contact_hours_sunday') ?>
                            </p>
                        </div>
                    </div>

                </div>

                <div class="social-section">
                    <h3><?= $contactEscape('contact_social_title') ?></h3>
                    <p><?= $contactEscape('contact_social_description') ?></p>

                    <div class="social-links">
                        <a
                            href="<?= htmlspecialchars($contactSocialUrl('contact_facebook_url'), ENT_QUOTES, 'UTF-8') ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="Facebook">
                            <i class="fab fa-facebook-f" aria-hidden="true"></i>
                        </a>

                        <a
                            href="<?= htmlspecialchars($contactSocialUrl('contact_instagram_url'), ENT_QUOTES, 'UTF-8') ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="Instagram">
                            <i class="fab fa-instagram" aria-hidden="true"></i>
                        </a>

                        <a
                            href="<?= htmlspecialchars($contactSocialUrl('contact_tiktok_url'), ENT_QUOTES, 'UTF-8') ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="TikTok">
                            <i class="fab fa-tiktok" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>

            </div>

            <!-- CONTACT FORM -->
            <div class="contact-form card">

                <div class="form-heading">
                    <p class="eyebrow">SEND US A MESSAGE</p>

                    <h2>
                        Start The
                        <span>Conversation</span>
                    </h2>

                    <p>
                        Have a question about our packages or services?
                        Send us a message and our team will assist you.
                    </p>
                </div>

                <form id="contactForm" method="post">

                    <div class="form-row">

                        <div class="form-field">
                            <label for="name">Full Name</label>

                            <div class="input-wrapper">
                                <i class="fas fa-user" aria-hidden="true"></i>

                                <input
                                    type="text"
                                    id="name"
                                    name="name"
                                    placeholder="Enter your full name"
                                    autocomplete="name"
                                    maxlength="150"
                                    required>
                            </div>
                        </div>

                        <div class="form-field">
                            <label for="email">Email Address</label>

                            <div class="input-wrapper">
                                <i class="fas fa-envelope" aria-hidden="true"></i>

                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    placeholder="you@example.com"
                                    autocomplete="email"
                                    maxlength="190"
                                    required>
                            </div>
                        </div>

                    </div>

                    <div class="form-field">
                        <label for="phone">Phone Number</label>

                        <div class="input-wrapper">
                            <i class="fas fa-phone" aria-hidden="true"></i>

                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                placeholder="+63 900 000 0000"
                                autocomplete="tel"
                                maxlength="30">
                        </div>
                    </div>

                    <div class="form-field">
                        <label for="subject">Inquiry Type</label>

                        <div class="input-wrapper">
                            <i class="fas fa-list" aria-hidden="true"></i>

                            <select
                                id="subject"
                                name="subject"
                                class="contact-subject">

                                <option value="">Select your inquiry</option>
                                <option value="Wedding Packages">Wedding Packages</option>
                                <option value="Wedding Venue">Wedding Venue</option>
                                <option value="Wedding Gown">Wedding Gown</option>
                                <option value="Groom Suit">Groom Suit</option>
                                <option value="Food Packages">Food Packages</option>
                                <option value="Photography">Photography &amp; Videography</option>
                                <option value="Other Services">Other Services</option>
                                <option value="General Inquiry">General Inquiry</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-field">
                        <label for="message">Your Message</label>

                        <div class="input-wrapper textarea-wrapper">
                            <i class="fas fa-comment-dots" aria-hidden="true"></i>

                            <textarea
                                id="message"
                                name="message"
                                rows="6"
                                maxlength="5000"
                                placeholder="Tell us about your dream wedding..."
                                required></textarea>
                        </div>

                        <div class="contact-emoji-tools">
                            <button
                                type="button"
                                id="contactEmojiToggle"
                                class="contact-emoji-toggle"
                                aria-label="Choose an emoji"
                                aria-expanded="false"
                                aria-controls="contactEmojiPicker">
                                😊 Add emoji
                            </button>

                            <div
                                id="contactEmojiPicker"
                                class="contact-emoji-picker"
                                hidden
                                aria-label="Choose an emoji">

                                <button type="button" class="contact-emoji-choice" data-emoji="💍">💍</button>
                                <button type="button" class="contact-emoji-choice" data-emoji="💐">💐</button>
                                <button type="button" class="contact-emoji-choice" data-emoji="❤️">❤️</button>
                                <button type="button" class="contact-emoji-choice" data-emoji="🥂">🥂</button>
                                <button type="button" class="contact-emoji-choice" data-emoji="✨">✨</button>
                                <button type="button" class="contact-emoji-choice" data-emoji="😊">😊</button>
                            </div>
                        </div>
                    </div>

                    <div class="form-note">
                        <i class="fas fa-lock" aria-hidden="true"></i>

                        <span>
                            Your inquiry will be handled privately
                            by the <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> team.
                        </span>
                    </div>

                    <button type="submit" class="contact-submit-btn">
                        <span>Send Message</span>
                        <i class="fas fa-paper-plane" aria-hidden="true"></i>
                    </button>

                </form>

                <!-- CUSTOMER INBOX -->
                <section class="user-inbox" aria-labelledby="userInboxTitle">

                    <div class="user-inbox-heading">
                        <div>
                            <p class="eyebrow">YOUR CONVERSATION</p>
                            <h3 id="userInboxTitle">Messages from our team</h3>
                        </div>

                        <div class="user-inbox-tools">
                            <button
                                type="button"
                                id="contactArchiveToggle"
                                class="contact-archive-toggle"
                                aria-pressed="false">
                                📦 Show archived
                            </button>

                            <span
                                id="userInboxBadge"
                                class="user-inbox-badge"
                                aria-label="Unread replies">
                                0
                            </span>
                        </div>
                    </div>

                    <div
                        id="chatContainer"
                        class="user-chat-thread"
                        aria-live="polite">

                        <div class="empty-state">
                            <div class="empty-state-icon" aria-hidden="true">✉️</div>
                            <p>Send an inquiry and our team can reply here.</p>
                        </div>
                    </div>

                </section>

            </div>

        </section>

        <!-- LOCATION SECTION -->
        <section class="map-section">

            <div class="map-content">
                <p class="eyebrow">FIND YOUR WAY TO US</p>

                <h2>
                    Visit
                    <span><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span>
                </h2>

                <p>
                    Experience the beauty of <?= $contactEscape('contact_location_line1') ?>, <?= $contactEscape('contact_location_line2') ?>.
                    Our wedding planning team is ready to welcome you
                    and discuss your dream celebration.
                </p>

                <div class="map-details">
                    <span>
                        <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                        <?= $contactEscape('contact_location_line1') ?>, <?= $contactEscape('contact_location_line2') ?>
                    </span>

                    <span>
                        <i class="fas fa-water" aria-hidden="true"></i>
                        <?= $contactEscape('contact_location_line3') ?>
                    </span>
                </div>

                <a
                    href="<?= htmlspecialchars('https://www.google.com/maps/search/?api=1&query=' . rawurlencode($contactLocation), ENT_QUOTES, 'UTF-8') ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="map-button">

                    <i class="fas fa-location-arrow" aria-hidden="true"></i>
                    View Location
                </a>
            </div>

            <div class="map-visual">
                <div class="map-decoration">
                    <div class="map-circle map-circle-one"></div>
                    <div class="map-circle map-circle-two"></div>
                    <div class="map-circle map-circle-three"></div>

                    <div class="map-pin">
                        <i class="fas fa-location-dot" aria-hidden="true"></i>
                    </div>

                    <div class="map-location-label">
                        <i class="fas fa-heart" aria-hidden="true"></i>
                        <span><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span>
                        <small><?= $contactEscape('contact_location_line1') ?>, <?= $contactEscape('contact_location_line2') ?></small>
                    </div>
                </div>
            </div>

        </section>

        <!-- FINAL CALL TO ACTION -->
        <section class="contact-cta">

            <div class="cta-decoration"></div>

            <p class="eyebrow">YOUR DREAM WEDDING AWAITS</p>

            <h2>
                Ready to Say
                <span>"I Do"?</span>
            </h2>

            <p>
                Let's turn your dream island wedding into
                a beautiful memory that lasts forever.
            </p>

            <a href="Book_Now.php" class="btn-primary">
                Start Planning Today
                <i class="fas fa-arrow-right" aria-hidden="true"></i>
            </a>

        </section>

    </main>

    <!-- FOOTER -->
    <footer class="main-footer" id="mainFooter">

        <div class="footer-glow"></div>

        <div class="footer-container">

            <!-- FOOTER BRAND -->
            <a href="../../index.php" class="footer-logo">
                <img src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Logo" data-electric-logo="true">
                <span><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span>
            </a>

            <p>
                Where unforgettable weddings meet breathtaking
                island beauty. Let us turn your dream celebration
                into a beautiful forever.
            </p>

            <div class="footer-socials">

                <a href="<?= htmlspecialchars($contactSocialUrl('contact_facebook_url'), ENT_QUOTES, 'UTF-8') ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Facebook">
                    <i class="fab fa-facebook-f"></i>
                </a>

                <a href="<?= htmlspecialchars($contactSocialUrl('contact_instagram_url'), ENT_QUOTES, 'UTF-8') ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Instagram">
                    <i class="fab fa-instagram"></i>
                </a>

                <a href="<?= htmlspecialchars($contactSocialUrl('contact_tiktok_url'), ENT_QUOTES, 'UTF-8') ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="TikTok">
                    <i class="fab fa-tiktok"></i>
                </a>

            </div>

            <!-- QUICK LINKS -->

            <div class="footer-column">

                <h3>Quick Links</h3>

                <!-- FOOTER QUICK LINKS -->
                <ul>
                    <li><a href="../../index.php">Home</a></li>
                    <li><a href="Services.php">Our Services</a></li>
                    <li><a href="Contact_Us.php">Contact Us</a></li>
                    <li><a href="Book_Now.php">Book Now</a></li>
                    <li><a href="My_profile.php">My Profile</a></li>
                    <li><a href="My_bookings.php">My Bookings</a></li>
                </ul>

            </div>

            <!-- WEDDING SERVICES -->

            <div class="footer-column">

                <h3>Wedding Services</h3>

                <ul>
                    <li><a href="Services.php">Wedding Venue</a></li>
                    <li><a href="Services.php">Wedding Gowns</a></li>
                    <li><a href="Services.php">Groom Suits</a></li>
                    <li><a href="Services.php">Catering Packages</a></li>
                    <li><a href="Services.php">Photography &amp; Videography</a></li>
                    <li><a href="Services.php">Wedding Decoration</a></li>
                </ul>

            </div>

            <!-- CONTACT -->

            <div class="footer-contact">

                <h3>Get In Touch</h3>

                <div class="contact-item">

                    <i class="fas fa-envelope"></i>

                    <p>
                        <span>Email</span>
                        <a href="mailto:<?= htmlspecialchars($contactEmail('contact_email_1'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($contactEmail('contact_email_1'), ENT_QUOTES, 'UTF-8') ?></a>
                    </p>

                </div>

                <div class="contact-item">

                    <i class="fas fa-phone-alt"></i>

                    <p>
                        <span>Phone</span>
                        <a href="tel:<?= htmlspecialchars($contactPhoneLink('contact_phone_1'), ENT_QUOTES, 'UTF-8') ?>"><?= $contactEscape('contact_phone_1') ?></a>
                    </p>

                </div>

                <div class="contact-item">

                    <i class="fas fa-map-marker-alt"></i>

                    <p>
                        <span>Location</span>
                        <?= htmlspecialchars($contactLocation, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    </p>

                </div>

                <div class="contact-item">

                    <i class="far fa-clock"></i>

                    <p>
                        <span>Business Hours</span>
                        <?= $contactEscape('contact_hours_weekdays') ?><br>
                        <?= $contactEscape('contact_hours_saturday') ?><br>
                        <?= $contactEscape('contact_hours_sunday') ?>
                    </p>

                </div>

            </div>

            <!-- NEWSLETTER -->

            <div class="footer-newsletter">

                <h3>Stay Connected</h3>

                <p>
                    Receive wedding inspiration, exclusive updates,
                    and beautiful island wedding ideas.
                </p>

                <form id="newsletterForm">

                    <div class="newsletter-input">

                        <input
                            type="email"
                            id="newsletterEmail"
                            placeholder="Enter your email address"
                            aria-label="Email address"
                            required>

                        <button type="submit" aria-label="Subscribe">
                            <i class="fas fa-paper-plane"></i>
                        </button>

                    </div>

                </form>

                <small>
                    <i class="fas fa-heart"></i>
                    Made with love by <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>
                </small>

            </div>

        </div>

        <!-- FOOTER BOTTOM -->

        <div class="footer-bottom">

            <p>
                &copy; 2026
                <strong><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Wedding Planner.</strong>
                All rights reserved.
            </p>

            <div class="footer-bottom-links">

                <a href="Booking_Information.php">Booking &amp; Privacy Information</a>

                <span>|</span>

                <a href="Contact_Us.php">Help &amp; Support</a>

            </div>

            <button
                type="button"
                id="backToTop"
                class="back-to-top"
                aria-label="Back to top"
                title="Back to top">

                <i class="fas fa-arrow-up" aria-hidden="true"></i>

            </button>

        </div>

    </footer>

    <!-- JAVASCRIPT -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

    <script src="../js/catalog-search.js?v=20261202-live-categories" defer></script>
    <script src="../js/Contact.js?v=20261202-live-categories" defer></script>
</body>

</html>
