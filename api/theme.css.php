<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: text/css; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$settings = app_theme_defaults();
try {
    $keys = array_keys($settings);
    $placeholders = implode(',', array_fill(0, count($keys), '?'));
    $query = app_db()->prepare(
        'SELECT content_key, content_value FROM homepage_content WHERE content_key IN (' . $placeholders . ')'
    );
    $query->execute($keys);
    foreach ($query->fetchAll() as $row) {
        $settings[$row['content_key']] = $row['content_value'];
    }
} catch (Throwable $error) {
    error_log('[theme.css] Unable to load theme settings: ' . $error->getMessage());
}

$fontStacks = [
    'DM Sans' => '"DM Sans", Arial, sans-serif',
    'Playfair Display' => '"Playfair Display", Georgia, serif',
    'Arial' => 'Arial, sans-serif',
    'Georgia' => 'Georgia, serif',
    'Verdana' => 'Verdana, sans-serif',
    'Trebuchet MS' => '"Trebuchet MS", sans-serif',
    'Allura' => '"Allura", cursive',
    'Bodoni Moda' => '"Bodoni Moda", "Didot", serif',
    'Cinzel' => '"Cinzel", "Times New Roman", serif',
    'Cormorant Garamond' => '"Cormorant Garamond", Georgia, serif',
    'Crimson Text' => '"Crimson Text", Georgia, serif',
    'EB Garamond' => '"EB Garamond", Georgia, serif',
    'Great Vibes' => '"Great Vibes", cursive',
    'Lora' => '"Lora", Georgia, serif',
    'Libre Baskerville' => '"Libre Baskerville", Georgia, serif',
    'Marcellus' => '"Marcellus", Georgia, serif',
    'Parisienne' => '"Parisienne", cursive',
    'Pinyon Script' => '"Pinyon Script", cursive',
    'Prata' => '"Prata", "Times New Roman", serif',
    'Sacramento' => '"Sacramento", cursive',
    'Tangerine' => '"Tangerine", cursive',
];

// Include selected theme fonts and the fixed decorative fonts used by pages.
// Fixed, allowlisted URL fragments keep stored settings out of the CSS URL.
$googleFonts = [
    'DM Sans' => 'DM+Sans:wght@400;500;600;700',
    'Playfair Display' => 'Playfair+Display:wght@400;500;600;700',
    'Allura' => 'Allura',
    'Bodoni Moda' => 'Bodoni+Moda:ital,opsz,wght@0,6..96,400..900;1,6..96,400..900',
    'Cinzel' => 'Cinzel:wght@400..700',
    'Cormorant Garamond' => 'Cormorant+Garamond:ital,wght@0,400..700;1,400..700',
    'Crimson Text' => 'Crimson+Text:ital,wght@0,400;0,600;0,700;1,400;1,600;1,700',
    'EB Garamond' => 'EB+Garamond:ital,wght@0,400..700;1,400..700',
    'Great Vibes' => 'Great+Vibes',
    'Lora' => 'Lora:ital,wght@0,400..700;1,400..700',
    'Libre Baskerville' => 'Libre+Baskerville:ital,wght@0,400;0,700;1,400',
    'Marcellus' => 'Marcellus',
    'Parisienne' => 'Parisienne',
    'Pinyon Script' => 'Pinyon+Script',
    'Prata' => 'Prata',
    'Sacramento' => 'Sacramento',
    'Tangerine' => 'Tangerine:wght@400;700',
];
$neededFonts = ['Great Vibes' => true, 'Cormorant Garamond' => true];
foreach (['theme_frontend_font_body', 'theme_frontend_font_heading', 'theme_admin_font_body', 'theme_admin_font_heading'] as $key) {
    $font = (string)($settings[$key] ?? '');
    if (!isset($fontStacks[$font])) $font = app_theme_defaults()[$key];
    if (isset($googleFonts[$font])) $neededFonts[$font] = true;
}
$families = [];
foreach ($googleFonts as $font => $fragment) {
    if (isset($neededFonts[$font])) $families[] = 'family=' . $fragment;
}
echo '@import url("https://fonts.googleapis.com/css2?' . implode('&', $families) . '&display=swap");' . "\n";

$getColor = static function (string $key) use (&$settings): string {
    $value = (string)($settings[$key] ?? '');
    return preg_match('/\A#[0-9a-f]{6}\z/i', $value) ? strtolower($value) : app_theme_defaults()[$key];
};
$getFont = static function (string $key) use (&$settings, $fontStacks): string {
    $value = (string)($settings[$key] ?? '');
    return $fontStacks[$value] ?? $fontStacks[app_theme_defaults()[$key]];
};
$contrastColor = static function (string $hex): string {
    $channel = static function (string $part): float {
        $value = hexdec($part) / 255;
        return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    };
    $luminance = 0.2126 * $channel(substr($hex, 1, 2))
        + 0.7152 * $channel(substr($hex, 3, 2))
        + 0.0722 * $channel(substr($hex, 5, 2));
    // Choose the higher contrast of black and white for every admin-defined primary color.
    return ($luminance + 0.05) / 0.05 >= 1.05 / ($luminance + 0.05) ? '#000000' : '#ffffff';
};
$palette = static function (string $scope, string $mode) use ($getColor, $getFont, $contrastColor): array {
    $prefix = 'theme_' . $scope . '_' . $mode;
    $background = $getColor($prefix . '_bg');
    $surface = $getColor($prefix . '_surface');
    $text = $getColor($prefix . '_text');
    $heading = $getColor($prefix . '_heading');
    $primary = $getColor($prefix . '_primary');
    $accent = $getColor($prefix . '_accent');
    $border = $getColor($prefix . '_border');
    $fontPrefix = 'theme_' . $scope . '_font_';

    return [
        '--primary' => $primary,
        '--primary-dark' => $primary,
        '--primary-light' => $surface,
        '--rose' => $primary,
        '--soft-rose' => $accent,
        '--blush' => $accent,
        '--gold' => $accent,
        '--gold-light' => $accent,
        '--background' => $background,
        '--surface' => $surface,
        '--surface-soft' => $surface,
        '--surface-glass' => $surface,
        '--heading' => $heading,
        '--text' => $text,
        '--muted' => $text,
        '--border' => $border,
        '--footer-bg' => $background,
        '--footer-text' => $text,
        '--rose-dark' => $primary,
        '--rose-light' => $accent,
        '--ink' => $text,
        '--white' => $surface,
        '--line' => $border,
        '--ida-bg' => $background,
        '--ida-surface' => $surface,
        '--ida-surface-2' => $surface,
        '--ida-text' => $text,
        '--ida-heading' => $heading,
        '--ida-muted' => $text,
        '--ida-border' => $border,
        '--ida-accent' => $primary,
        '--ida-accent-strong' => $primary,
        '--ida-gold' => $accent,
        '--ida-admin-bg' => $background,
        '--ida-admin-surface' => $surface,
        '--ida-admin-surface-2' => $surface,
        '--ida-admin-text' => $text,
        '--ida-admin-heading' => $heading,
        '--ida-admin-muted' => $text,
        '--ida-admin-border' => $border,
        '--ida-admin-accent' => $primary,
        '--ida-admin-gold' => $accent,
        '--adm-ink' => $text,
        '--adm-muted' => $text,
        '--adm-rose' => $primary,
        '--adm-rose-dark' => $primary,
        '--adm-gold' => $accent,
        '--adm-blush' => $surface,
        '--adm-cream' => $background,
        '--adm-paper' => $surface,
        '--adm-line' => $border,
        '--theme-background' => $background,
        '--theme-surface' => $surface,
        '--theme-text' => $text,
        '--theme-heading' => $heading,
        '--theme-primary' => $primary,
        '--theme-primary-contrast' => $contrastColor($primary),
        '--theme-accent' => $accent,
        '--theme-border' => $border,
        '--theme-font-body' => $getFont($fontPrefix . 'body'),
        '--theme-font-heading' => $getFont($fontPrefix . 'heading'),
        '--font-body' => 'var(--theme-font-body)',
        '--font-display' => 'var(--theme-font-heading)',
    ];
};
$declarations = static function (array $variables): string {
    $rules = [];
    foreach ($variables as $name => $value) {
        $rules[] = $name . ':' . $value;
    }
    return implode(';', $rules);
};

echo ':root{' . $declarations($palette('frontend', 'light')) . '}';
echo 'body.light-mode:not(.admin-page){' . $declarations($palette('frontend', 'light')) . '}';
echo 'body.dark-mode:not(.admin-page){' . $declarations($palette('frontend', 'dark')) . '}';
echo 'body.admin-page{' . $declarations($palette('admin', 'light')) . '}';
echo 'body.admin-page.dark-mode{' . $declarations($palette('admin', 'dark')) . '}';
?>

/* Enlarge the established desktop layout on high-resolution displays. */
@supports (zoom: 1) {
  @media screen and (min-width: 2560px) { html { zoom: 1.5; } }
  @media screen and (min-width: 3400px) { html { zoom: 2; } }
}

html,body{font-family:var(--theme-font-body)!important}
body:not(.admin-page){background-color:var(--theme-background)!important;color:var(--theme-text)!important}
body.admin-page{background-color:var(--theme-background)!important;color:var(--theme-text)!important}
body :is(h1,h2,h3,h4,h5,h6){font-family:var(--theme-font-heading)!important}
body:not(.admin-page) :is(h1,h2,h3,h4,h5,h6){color:var(--theme-heading)!important}
body.admin-page :is(h1,h2,h3,h4,h5,h6){color:var(--theme-heading)!important}
body.dark-mode:not(.admin-page) :is(p,label,li,dt,dd,td,th,small,span:not(.badge):not([class*="status"]),strong,em,.description,.form-text):not(:where(.landing-cta-section *, .contact-cta *)){color:var(--theme-text)!important}
body.dark-mode:not(.admin-page) :is(.text-muted,.muted,.subtitle,.form-help,.helper-text){color:var(--theme-text)!important;opacity:.78}
body :is(.btn-primary,.save-btn,.primary-btn,.primary-link,.service-btn,.submit-btn,.contact-submit-btn,.booking-submit-btn,.add-btn,.add-booking-btn,.btn-rose,.auth-btn,.login-button){background:var(--theme-primary)!important;border-color:var(--theme-primary)!important;color:var(--theme-primary-contrast)!important}
body :is(.btn-primary,.save-btn,.primary-btn,.primary-link,.service-btn,.submit-btn,.contact-submit-btn,.booking-submit-btn,.add-btn,.add-booking-btn,.btn-rose,.auth-btn,.login-button):hover{filter:brightness(.94)}
body:not(.admin-page) :is(.card,.service-card,.contact-card,.contact-form,.booking-card,.testimonial-card,.package-card,.feature-card){background-color:var(--theme-surface)!important;border-color:var(--theme-border)!important;color:var(--theme-text)}
body.dark-mode:not(.admin-page) :is(.card,.panel,.box,.info-box,.stat-card,.feature-card,.service-card,.package-card,.booking-card,.favorite-card,.gallery-card,.modal-content,.dropdown-menu,.popover,.accordion-item,.list-group-item,.settings-card,.profile-card,.message-card,.rsvp-card,.invitation-card,.booking-modal-content,.cancel-modal-content,.form-card:not(:where(.auth-page .form-card)),.table-container,.table-wrapper,.contacts-panel,.chat-panel,.dashboard-card,.admin-card,.content-box){background-color:var(--theme-surface)!important;color:var(--theme-text)!important;border-color:var(--theme-border)!important}
body.dark-mode:not(.admin-page) :is(input:not([type="checkbox"]):not([type="radio"]):not([type="range"]),textarea,select,.form-control,.form-select){background-color:var(--theme-surface)!important;color:var(--theme-text)!important;border-color:var(--theme-border)!important}
body.admin-page :is(.card,.settings-card,.dashboard-card,.stat-card,.overview-card,.dashboard-panel,.chart-card,.recent-bookings,.dashboard-table,.contacts-panel,.chat-panel,.service-card,.gallery-card,.table-wrapper){background-color:var(--theme-surface)!important;border-color:var(--theme-border)!important;color:var(--theme-text)!important}
body.admin-page.dark-mode .admin-page-content :is(.card,.panel,.box,.info-box,.stat-card,.summary-card,.dashboard-card,.dashboard-panel,.table-card,.table-wrapper,.table-responsive,.settings-card,.profile-card,.customer-card,.booking-card,.message-card,.service-card,.gallery-card,.contacts-panel,.chat-panel,.pay-panel,.backup-history,.content-box,.empty-state,.loading-state,.error-state){background-color:var(--theme-surface)!important;color:var(--theme-text)!important;border-color:var(--theme-border)!important}
body.admin-page.dark-mode .admin-page-content :is(p,label,li,dt,dd,td,th,small,span:not(.badge):not([class*="status"]),strong,em,.description,.form-text){color:var(--theme-text)!important}
body.admin-page.dark-mode .admin-page-content :is(.text-muted,.muted,.subtitle,.form-help,.helper-text){color:var(--theme-text)!important;opacity:.78}
body.admin-page.dark-mode .admin-page-content :is(h1,h2,h3,h4,h5,h6,.page-title,.section-title,.card-title){color:var(--theme-heading)!important}
body.admin-page.dark-mode .admin-page-content :is(input:not([type="checkbox"]):not([type="radio"]):not([type="range"]),textarea,select,.form-control,.form-select){background-color:var(--theme-surface)!important;color:var(--theme-text)!important;border-color:var(--theme-border)!important}
body.admin-page.dark-mode{background-color:var(--theme-background)!important;color:var(--theme-text)!important}
body.admin-page .sidebar{background-color:var(--theme-surface)!important;border-color:var(--theme-border)!important}
body.admin-page:not(.dark-mode) .sidebar :is(.sidebar-label,.sidebar-footer small){color:var(--theme-text)!important}
body.admin-page .sidebar-menu a{color:var(--theme-text)!important}
body.admin-page .sidebar-menu a.active{background-color:var(--theme-background)!important;color:var(--theme-primary)!important}
body.admin-page :is(input,select,textarea,.form-control,.form-select){background-color:var(--theme-surface)!important;border-color:var(--theme-border)!important;color:var(--theme-text)!important}
body:not(.admin-page) .main-footer{color:var(--theme-text)!important}
body:not(.admin-page) .main-footer :is(p,small,li,.footer-bottom-links,.footer-bottom span,.footer-column a,.footer-contact a){color:var(--theme-text)!important}
/* The light footer uses the configured light background, so its text and
   newsletter field must not retain the old white-on-dark footer colors. */
body:not(.admin-page):not(.dark-mode) .main-footer :is(.footer-bottom strong,.footer-bottom-links a,.footer-contact .contact-item p span,.footer-logo span,.newsletter-input input){color:var(--theme-text)!important}
body:not(.admin-page):not(.dark-mode) .main-footer .newsletter-input{background-color:var(--theme-surface)!important;border-color:var(--theme-border)!important}
body:not(.admin-page):not(.dark-mode) .main-footer .newsletter-input input::placeholder{color:var(--theme-text)!important;opacity:.8}
body:not(.admin-page) .main-footer :is(.footer-column a,.footer-contact a,.footer-bottom-links a):hover{color:var(--theme-primary)!important}
/* Keep small labels legible on light cards and over service photographs. */
body:not(.admin-page):not(.dark-mode) .package-number{background:rgba(37,27,35,.78)!important;color:#fff!important}
body:not(.admin-page):not(.dark-mode) .service-badge{background:var(--theme-primary)!important;color:var(--theme-primary-contrast)!important}
body:not(.admin-page):not(.dark-mode) .package-ribbon,body:not(.admin-page):not(.dark-mode) .nav-links .btn-booknow{background:var(--theme-primary)!important;color:var(--theme-primary-contrast)!important}
body:not(.admin-page):not(.dark-mode) .diamond-package .package-label{color:#436b84!important}
body:not(.admin-page):not(.dark-mode) .clear-favorites-btn:disabled{color:#873b58!important;opacity:.8!important}
body:not(.admin-page):not(.dark-mode) .profile-shell :is(.card-top-heading .eyebrow,.recent-heading .eyebrow,.quick-access-card > .eyebrow){color:var(--theme-text)!important}
body:not(.admin-page):not(.dark-mode) .profile-shell .countdown-card .eyebrow{display:inline-flex;padding:.25rem .6rem;border-radius:999px;background:#fff8f2;color:#553a44!important}
body.admin-page:not(.dark-mode) .admin-page-content .message-time{color:var(--theme-text)!important}
body:not(.admin-page):not(.dark-mode) .invitation-card :is(.invitation-kicker,.ampersand){color:var(--invite-readable-accent,#815e26)!important}
body:not(.admin-page):not(.dark-mode) .invitation-card :is(.detail-label,.detail-value){color:var(--invite-readable-primary,#873b58)!important}
body:not(.admin-page):not(.dark-mode) .video-container video{color:#fff!important}
body.landing-page:not(.dark-mode) .feature-number{color:var(--theme-text)!important;opacity:1!important}
body:not(.admin-page):not(.dark-mode) .auth-page .form-heading .eyebrow{color:var(--theme-text)!important}

/* Preserve the fixed script wordmark and contrast on dark/photo-based hero panels. */
body:not(.admin-page) .logo-text{font-family:"Great Vibes","Brush Script MT",cursive!important}
body:not(.admin-page) .hero-section .hero-content h1{font-family:"Great Vibes","Brush Script MT",cursive!important;color:#b86f78!important}
body:not(.admin-page) .landing-hero .hero-title{color:#fff!important;text-shadow:0 2px 18px rgba(0,0,0,.42)}
body:not(.admin-page) .landing-hero .hero-script{font-family:"Great Vibes","Brush Script MT",cursive!important;color:#f1d9a6!important}
body:not(.admin-page) .landing-hero .hero-description{color:rgba(255,255,255,.9)!important}
body:not(.admin-page) :is(.services-hero,.contact-hero) .hero-content h1{color:#fff!important;text-shadow:0 2px 16px rgba(0,0,0,.5)}
body:not(.admin-page) :is(.services-hero,.contact-hero) .hero-content h1 span{color:#f1d9a6!important}
body:not(.admin-page) :is(.services-hero,.contact-hero) .hero-content .eyebrow{color:#f1d9a6!important}
body:not(.admin-page) :is(.services-hero,.contact-hero) .hero-content :is(.hero-copy,p){color:#fff!important;text-shadow:0 1px 10px rgba(0,0,0,.48)}
body:not(.admin-page) .auth-page .hero-side h1{color:#fff!important}
body:not(.admin-page):not(.dark-mode) .auth-page .hero-side .feature-text h4{color:#fff8f0!important}
@media (max-width:767px){body:not(.admin-page):not(.dark-mode) .auth-page .hero-side .feature-text h4{font-size:13px!important}}
body:not(.admin-page) .auth-page .hero-side h1 span{color:#f1d9a6!important}
body:not(.admin-page) .auth-page .hero-side :is(p,.hero-copy){color:rgba(255,255,255,.88)!important}

/* These sections keep dark backgrounds in both themes. */
body:not(.admin-page) :is(.countdown-section,.services-cta) h2,
body:not(.admin-page) main :is(.landing-cta-section,.contact-cta) h2,
body:not(.admin-page) main :is(.landing-cta-section,.contact-cta) p:not(.eyebrow){color:#fff!important}
body:not(.admin-page) .services-cta :is(h2 span,.section-eyebrow),
body:not(.admin-page) main :is(.landing-cta-section,.contact-cta) :is(h2 span,.section-eyebrow,.eyebrow){color:#f1d9a6!important}

/* The admin login has a dark brand panel and a light/dark form panel. */
body.admin-login-page .brand-panel .brand-main h1{color:#fff!important}
body.admin-login-page .brand-panel .brand-main h1 span,
body.admin-login-page .brand-panel :is(.eyebrow,.brand-light,.brand-quote,.brand-quote i,.brand-footer i){color:#f1d9a6!important}
body.admin-login-page .brand-panel :is(.brand-logo,.brand-main>p,.brand-quote p,.brand-footer){color:rgba(255,255,255,.88)!important}
body.admin-login-page:not(.dark-mode) .form-panel{color:#49363f}
body.admin-login-page:not(.dark-mode) .form-panel .form-content h2{color:#49363f!important}
body.admin-login-page:not(.dark-mode) .form-panel .form-content h2 span{color:#8d3045!important}
body.admin-login-page:not(.dark-mode) .form-panel :is(.form-eyebrow,.form-description,.form-group label,.secure-indicator,.form-panel-footer){color:#66545b!important}
body.admin-login-page:not(.dark-mode) .form-panel .input-wrapper input{color:#49363f!important}
body.admin-login-page:not(.dark-mode) .form-panel .input-wrapper input::placeholder{color:#887b80!important;opacity:1}
body.admin-login-page.dark-mode .form-panel .form-content h2{color:#f2e9d8!important}
body.admin-login-page.dark-mode .form-panel .form-content h2 span{color:#65b8cb!important}
body.admin-login-page.dark-mode .form-panel :is(.form-eyebrow,.form-description,.form-group label,.secure-indicator,.form-panel-footer){color:#d0e0e8!important}
body.admin-login-page.dark-mode .form-panel .input-wrapper input{color:#f2e9d8!important}
body.admin-login-page.dark-mode .form-panel .input-wrapper input::placeholder{color:#a0bac8!important;opacity:1}

/* Keep admin-only light surfaces and controls readable in the ocean dark theme. */
body.dark-mode.admin-page .settings-section .profile-editor{background:#12374a!important;border-color:rgba(101,184,203,.24)!important;color:#d0e0e8!important}
body.dark-mode.admin-page .settings-section .profile-editor strong{color:#f2e9d8!important}
body.dark-mode.admin-page .settings-section .profile-editor small{color:#a0bac8!important}
body.dark-mode.admin-page .status-panel .status-list>div{background:#12374a!important;color:#d0e0e8!important}
body.dark-mode.admin-page .status-panel .status-list>div strong{color:#f2e9d8!important}
body.dark-mode.admin-page .status-panel .status-total span{color:#a0bac8!important}

body.dark-mode.admin-page .admin-page-content :is(.booking-navbar,.customers-navbar,.gallery-navbar){background:#0a2435!important;border-color:rgba(101,184,203,.22)!important}
body.dark-mode.admin-page .admin-page-content :is(.nav-btn,.booking-nav-btn,.filter-btn,.tab-btn,.message-folder-tab){background:#12374a!important;border-color:rgba(101,184,203,.24)!important;color:#d0e0e8!important}
body.dark-mode.admin-page .admin-page-content :is(.nav-btn,.booking-nav-btn,.filter-btn,.tab-btn,.message-folder-tab).active,
body.dark-mode.admin-page .admin-page-content :is(.nav-btn,.booking-nav-btn,.filter-btn,.tab-btn,.message-folder-tab)[aria-pressed="true"]{background:#32889f!important;border-color:#65b8cb!important;color:#071c2b!important}

body.dark-mode.admin-page .admin-page-content :is(.status,.badge,.status-badge,.status-pill,.pill){background:#173f50!important;border-color:rgba(101,184,203,.3)!important;color:#d0e0e8!important}
body.dark-mode.admin-page .admin-page-content :is(.status.confirmed,.status.active,.status.paid,.pill.published){background:#173f35!important;color:#a6e8c1!important}
body.dark-mode.admin-page .admin-page-content :is(.status.pending,.status.draft,.pill.draft){background:#46371d!important;color:#ffe0a3!important}
body.dark-mode.admin-page .admin-page-content :is(.status.cancelled,.status.inactive,.status.failed,.pill.unpublished){background:#492933!important;color:#ffc5cb!important}
body.dark-mode.admin-page .admin-page-content .gallery-category-badge{background:#173f50!important;color:#d0e0e8!important}

body.dark-mode.admin-page .admin-page-content :is(.details-btn,.approve-btn,.cancel-btn,.delete-btn,.edit-btn,.delete-image-btn,.contact-actions button,.message-actions button,.emoji-toggle,.emoji-choice,.btn-light,.btn-outline-light,.btn-outline-secondary){background:#12374a!important;border-color:rgba(101,184,203,.28)!important;color:#d0e0e8!important}
body.dark-mode.admin-page .admin-page-content :is(.details-btn,.search-bar button,.booking-search button) :is(i,svg){color:#65b8cb!important}
body.dark-mode.admin-page .admin-page-content :is(.approve-btn,.edit-btn) :is(i,svg){color:#a6e8c1!important}
body.dark-mode.admin-page .admin-page-content :is(.cancel-btn,.delete-btn,.delete-image-btn) :is(i,svg){color:#ffc5cb!important}
body.dark-mode.admin-page .admin-page-content :is(.emoji-picker){background:#102d40!important;border-color:rgba(101,184,203,.28)!important}
body.dark-mode.admin-page .admin-page-content .emoji-choice:hover{background:#173f50!important}

body.dark-mode.admin-page :is(.ida-notif-panel,.ida-notif-toast){background:#102d40!important;border-color:rgba(101,184,203,.28)!important;color:#d0e0e8!important}
body.dark-mode.admin-page .ida-notif-panel :is(.ida-notif-heading h2,.ida-notif-content strong,.ida-notif-toast strong){color:#f2e9d8!important}
body.dark-mode.admin-page .ida-notif-panel :is(.ida-notif-heading p,.ida-notif-content span,.ida-notif-toast span,.ida-notif-empty,.ida-notif-status){color:#b8cbd4!important}
body.dark-mode.admin-page .ida-notif-panel :is(.ida-notif-content time,.ida-notif-empty i){color:#a0bac8!important}
body.dark-mode.admin-page .ida-notif-card{background:#12374a!important;border-color:rgba(101,184,203,.22)!important}
body.dark-mode.admin-page .ida-notif-card.is-unread{background:#173f50!important;border-color:rgba(101,184,203,.4)!important}
body.dark-mode.admin-page .ida-notif-panel :is(.ida-notif-close,.ida-notif-action){background:#12374a!important;border-color:rgba(101,184,203,.28)!important;color:#d0e0e8!important}
body.dark-mode.admin-page .ida-notif-panel .ida-notif-tab{color:#b8cbd4!important}
body.dark-mode.admin-page .ida-notif-panel .ida-notif-tab[aria-pressed="true"]{background:#173f50!important;color:#f1d9a6!important}
body.dark-mode.admin-page .ida-notif-panel .ida-notif-read-all{color:#f1aab2!important}

/* The invitation opening cover stays ivory in either site theme, so pin its
   typography to readable rose/green/ink colors instead of global theme colors. */
body:not(.admin-page) #recipientInvitationCover{z-index:200000!important;isolation:isolate;background-color:#fffaf5!important;color:#49363f!important}
body:not(.admin-page) #recipientInvitationCover .recipient-cover-card{position:relative;z-index:1;background:#fffdf9!important;color:#49363f!important}
body:not(.admin-page) #recipientInvitationCover .recipient-cover-eyebrow{color:#46614f!important}
body:not(.admin-page) #recipientInvitationCover .recipient-cover-seal{color:#fffaf5!important}
body:not(.admin-page) #recipientInvitationCover .recipient-cover-card h1{color:#8f3655!important;text-shadow:none!important}
body:not(.admin-page) #recipientInvitationCover .recipient-cover-subtitle{color:#805065!important}
body:not(.admin-page) #recipientInvitationCover .recipient-cover-names{color:#49363f!important}
body:not(.admin-page) #recipientInvitationCover .recipient-cover-card small{color:#6b5960!important}
body:not(.admin-page) #recipientInvitationCover .recipient-cover-open{color:#fff!important}
body.dark-mode:not(.admin-page) .back-to-top{background:linear-gradient(135deg,#e1bd79,#c49a52)!important;color:#172b35!important}
body.dark-mode:not(.admin-page) .back-to-top :is(i,svg){color:#172b35!important}

/* A shape keeps the active sidebar marker identical regardless of document encoding. */
body.admin-page .sidebar-menu a[aria-current="page"] .nav-current {
    display:inline-block; flex:0 0 .5rem; width:.5rem; height:.5rem;
    border-radius:50%; background:currentColor; font-size:0; overflow:hidden;
}

@media (max-width: 600px) {
    body:not(.admin-page) .heart-menu-dropdown#menuDropdown {
        width: min(220px, calc(100vw - 24px));
        max-height: min(50vh, 330px);
        max-height: min(50dvh, 330px);
        padding: .4rem;
        overscroll-behavior: contain;
    }

}

/* Wedding loader controls are shared by login, post-login welcome, and landing. */
#loginLoading[data-loader-enabled="0"],
#welcomeLoader[data-loader-enabled="0"],
#pageLoader[data-loader-enabled="0"]{display:none!important}
body.dark-mode #welcomeLoader{
    background:radial-gradient(circle at 50% 35%,rgba(101,184,203,.2),transparent 48%),var(--theme-background,#071c2b)!important;
    color:var(--theme-text,#d0e0e8)!important;
}
body.dark-mode #welcomeLoader h2{color:var(--theme-heading,#f2e9d8)!important;text-shadow:0 2px 16px rgba(0,0,0,.45)}
body.dark-mode #loginLoading{
    background:radial-gradient(circle at center,rgba(16,45,64,.96),rgba(4,21,33,.99))!important;
    color:#f2e9d8!important;
}
body.dark-mode #loginLoading .loading-content h3{color:#f2e9d8!important}
body.dark-mode #loginLoading .loading-content p{color:#d0e0e8!important;opacity:1}
body.dark-mode #pageLoader{background:var(--theme-background,#071c2b)!important}
body.dark-mode #pageLoader .loader-brand{color:var(--theme-heading,#f2e9d8)!important}
body.dark-mode #pageLoader .loader-content p{color:var(--theme-text,#d0e0e8)!important;opacity:1}
.wedding-loader-art{
    position:relative;
    display:block;
    width:42px;
    height:42px;
    margin:0 auto 16px;
    background:var(--theme-primary,#b85c78);
    transform:rotate(-45deg);
    animation:ida-loader-heartbeat 1s ease-in-out infinite;
}
.wedding-loader-art::before,.wedding-loader-art::after{
    position:absolute;
    width:42px;
    height:42px;
    border-radius:50%;
    background:inherit;
    content:"";
}
.wedding-loader-art::before{top:-21px;left:0}
.wedding-loader-art::after{top:0;left:21px}
@keyframes ida-loader-heartbeat{0%,100%{transform:rotate(-45deg) scale(.85)}50%{transform:rotate(-45deg) scale(1.08)}}
@keyframes ida-loader-spin{to{transform:rotate(360deg)}}
:is(#loginLoading,#welcomeLoader)[data-loader-style="rings"] .heart-loader,
#pageLoader[data-loader-style="rings"] .wedding-loader-art{
    border:4px solid var(--theme-accent,#c5a46d);
    border-left-color:transparent;
    border-radius:50%;
    background:transparent;
    box-shadow:none;
    transform:none;
    animation:ida-loader-spin 1.15s linear infinite;
}
:is(#loginLoading,#welcomeLoader)[data-loader-style="rings"] .heart-loader::before,
:is(#loginLoading,#welcomeLoader)[data-loader-style="rings"] .heart-loader::after,
#pageLoader[data-loader-style="rings"] .wedding-loader-art::before,
#pageLoader[data-loader-style="rings"] .wedding-loader-art::after{
    top:5px;
    left:5px;
    width:20px;
    height:20px;
    border:3px dashed var(--theme-primary,#b85c78);
    border-radius:50%;
    background:transparent;
}
:is(#loginLoading,#welcomeLoader)[data-loader-style="rings"] .heart-loader::after,
#pageLoader[data-loader-style="rings"] .wedding-loader-art::after{display:none}
:is(#loginLoading,#welcomeLoader)[data-loader-style="petals"] .heart-loader,
#pageLoader[data-loader-style="petals"] .wedding-loader-art{
    border-radius:50%;
    background:
        radial-gradient(ellipse at 50% 10%,var(--theme-primary,#b85c78) 0 17%,transparent 19%),
        radial-gradient(ellipse at 90% 40%,var(--theme-accent,#c5a46d) 0 17%,transparent 19%),
        radial-gradient(ellipse at 75% 88%,var(--theme-primary,#b85c78) 0 17%,transparent 19%),
        radial-gradient(ellipse at 25% 88%,var(--theme-accent,#c5a46d) 0 17%,transparent 19%),
        radial-gradient(ellipse at 10% 40%,var(--theme-primary,#b85c78) 0 17%,transparent 19%),
        radial-gradient(circle at 50% 50%,var(--theme-accent,#c5a46d) 0 14%,transparent 16%);
    box-shadow:none;
    transform:none;
    animation:ida-loader-spin 3s linear infinite;
}
:is(#loginLoading,#welcomeLoader)[data-loader-style="petals"] .heart-loader::before,
:is(#loginLoading,#welcomeLoader)[data-loader-style="petals"] .heart-loader::after,
#pageLoader[data-loader-style="petals"] .wedding-loader-art::before,
#pageLoader[data-loader-style="petals"] .wedding-loader-art::after{display:none}
@media(prefers-reduced-motion:reduce){
    .wedding-loader-art,:is(#loginLoading,#welcomeLoader)[data-loader-style] .heart-loader{animation:none!important}
}
:is(#loginLoading,#welcomeLoader)[data-loader-style="bouquet"] .heart-loader,
:is(#loginLoading,#welcomeLoader)[data-loader-style="diamond"] .heart-loader,
:is(#loginLoading,#welcomeLoader)[data-loader-style="champagne"] .heart-loader,
:is(#loginLoading,#welcomeLoader)[data-loader-style="bells"] .heart-loader,
:is(#loginLoading,#welcomeLoader)[data-loader-style="dove"] .heart-loader,
:is(#loginLoading,#welcomeLoader)[data-loader-style="cake"] .heart-loader,
:is(#loginLoading,#welcomeLoader)[data-loader-style="confetti"] .heart-loader,
#pageLoader[data-loader-style="bouquet"] .wedding-loader-art,
#pageLoader[data-loader-style="diamond"] .wedding-loader-art,
#pageLoader[data-loader-style="champagne"] .wedding-loader-art,
#pageLoader[data-loader-style="bells"] .wedding-loader-art,
#pageLoader[data-loader-style="dove"] .wedding-loader-art,
#pageLoader[data-loader-style="cake"] .wedding-loader-art,
#pageLoader[data-loader-style="confetti"] .wedding-loader-art{
    display:grid;
    width:56px;
    height:56px;
    place-items:center;
    border:0;
    border-radius:0;
    background:none;
    box-shadow:none;
    font-family:"Apple Color Emoji","Segoe UI Emoji","Noto Color Emoji",sans-serif;
    font-size:46px;
    line-height:1;
    transform:none;
    animation:ida-loader-celebrate 1.8s ease-in-out infinite;
}
:is(#loginLoading,#welcomeLoader)[data-loader-style="bouquet"] .heart-loader::before,
:is(#loginLoading,#welcomeLoader)[data-loader-style="diamond"] .heart-loader::before,
:is(#loginLoading,#welcomeLoader)[data-loader-style="champagne"] .heart-loader::before,
:is(#loginLoading,#welcomeLoader)[data-loader-style="bells"] .heart-loader::before,
:is(#loginLoading,#welcomeLoader)[data-loader-style="dove"] .heart-loader::before,
:is(#loginLoading,#welcomeLoader)[data-loader-style="cake"] .heart-loader::before,
:is(#loginLoading,#welcomeLoader)[data-loader-style="confetti"] .heart-loader::before,
#pageLoader[data-loader-style="bouquet"] .wedding-loader-art::before,
#pageLoader[data-loader-style="diamond"] .wedding-loader-art::before,
#pageLoader[data-loader-style="champagne"] .wedding-loader-art::before,
#pageLoader[data-loader-style="bells"] .wedding-loader-art::before,
#pageLoader[data-loader-style="dove"] .wedding-loader-art::before,
#pageLoader[data-loader-style="cake"] .wedding-loader-art::before,
#pageLoader[data-loader-style="confetti"] .wedding-loader-art::before{
    position:static;
    width:auto;
    height:auto;
    border:0;
    border-radius:0;
    background:none;
}
:is(#loginLoading,#welcomeLoader)[data-loader-style="bouquet"] .heart-loader::before,
#pageLoader[data-loader-style="bouquet"] .wedding-loader-art::before{content:"💐"}
:is(#loginLoading,#welcomeLoader)[data-loader-style="diamond"] .heart-loader::before,
#pageLoader[data-loader-style="diamond"] .wedding-loader-art::before{content:"💎"}
:is(#loginLoading,#welcomeLoader)[data-loader-style="champagne"] .heart-loader::before,
#pageLoader[data-loader-style="champagne"] .wedding-loader-art::before{content:"🥂"}
:is(#loginLoading,#welcomeLoader)[data-loader-style="bells"] .heart-loader::before,
#pageLoader[data-loader-style="bells"] .wedding-loader-art::before{content:"🔔"}
:is(#loginLoading,#welcomeLoader)[data-loader-style="dove"] .heart-loader::before,
#pageLoader[data-loader-style="dove"] .wedding-loader-art::before{content:"🕊️"}
:is(#loginLoading,#welcomeLoader)[data-loader-style="cake"] .heart-loader::before,
#pageLoader[data-loader-style="cake"] .wedding-loader-art::before{content:"🎂"}
:is(#loginLoading,#welcomeLoader)[data-loader-style="confetti"] .heart-loader::before,
#pageLoader[data-loader-style="confetti"] .wedding-loader-art::before{content:"🎊"}
:is(#loginLoading,#welcomeLoader)[data-loader-style="bouquet"] .heart-loader::after,
:is(#loginLoading,#welcomeLoader)[data-loader-style="diamond"] .heart-loader::after,
:is(#loginLoading,#welcomeLoader)[data-loader-style="champagne"] .heart-loader::after,
:is(#loginLoading,#welcomeLoader)[data-loader-style="bells"] .heart-loader::after,
:is(#loginLoading,#welcomeLoader)[data-loader-style="dove"] .heart-loader::after,
:is(#loginLoading,#welcomeLoader)[data-loader-style="cake"] .heart-loader::after,
:is(#loginLoading,#welcomeLoader)[data-loader-style="confetti"] .heart-loader::after,
#pageLoader[data-loader-style="bouquet"] .wedding-loader-art::after,
#pageLoader[data-loader-style="diamond"] .wedding-loader-art::after,
#pageLoader[data-loader-style="champagne"] .wedding-loader-art::after,
#pageLoader[data-loader-style="bells"] .wedding-loader-art::after,
#pageLoader[data-loader-style="dove"] .wedding-loader-art::after,
#pageLoader[data-loader-style="cake"] .wedding-loader-art::after,
#pageLoader[data-loader-style="confetti"] .wedding-loader-art::after{display:none}
@keyframes ida-loader-celebrate{0%,100%{transform:translateY(0) scale(.96)}50%{transform:translateY(-5px) scale(1.06)}}
@media(prefers-reduced-motion:reduce){
    :is(#loginLoading,#welcomeLoader)[data-loader-style] .heart-loader,
    #pageLoader[data-loader-style] .wedding-loader-art{animation:none!important}
}

@media (max-width: 600px) {
    body:not(.admin-page) .heart-menu-dropdown#menuDropdown a {
        min-height: 36px;
        padding: .35rem .5rem;
        gap: .5rem;
    }
    body:not(.admin-page) .heart-menu-dropdown#menuDropdown .dropdown-user {
        gap: .5rem;
        padding: .4rem;
    }
    body:not(.admin-page) .heart-menu-dropdown#menuDropdown .dropdown-avatar {
        width: 32px;
        height: 32px;
    }
    body .ida-notif-bell {
        width: 44px !important;
        height: 44px !important;
        font-size: 16px !important;
    }
    body :is(.ida-notif-panel, .ida-notif-toast) {
        width: min(270px, calc(100vw - 24px)) !important;
        max-width: calc(100vw - 24px);
        padding: 9px !important;
        overflow-wrap: anywhere;
    }
    body .ida-notif-panel {
        max-height: min(50vh, 330px) !important;
        max-height: min(50dvh, 330px) !important;
        overscroll-behavior: contain;
    }
    body .ida-notif-panel :is(.ida-notif-card, .ida-notif-item) {
        padding: 7px;
    }
    body .ida-notif-panel :is(.ida-notif-head, .ida-notif-heading, .ida-notif-actions) {
        flex-wrap: wrap;
    }
}

/* Keep the native form semantics; style the option popup where supported. */
@media (max-width: 600px) {
    body select {
        min-inline-size: 0;
        max-inline-size: 100%;
    }

    @supports (appearance: base-select) and selector(select::picker(select)) {
        body select:not([multiple]):not([size]),
        body select:not([multiple]):not([size])::picker(select) {
            appearance: base-select;
        }

        body select:not([multiple]):not([size]) {
            background-image: none;
        }

        body select:not([multiple]):not([size])::picker(select) {
            box-sizing: border-box;
            inline-size: anchor-size(width, 16rem);
            min-inline-size: 0;
            max-inline-size: calc(100dvw - 24px);
            max-block-size: min(45dvh, 260px);
            padding: .2rem;
            overflow: auto;
            overscroll-behavior: contain;
            border: 1px solid var(--theme-border);
            border-radius: .55rem;
            background: var(--theme-surface);
            color: var(--theme-text);
        }

        body select:not([multiple]):not([size]) option {
            box-sizing: border-box;
            min-block-size: 36px;
            padding: .35rem .55rem;
            white-space: normal;
            overflow-wrap: anywhere;
            line-height: 1.25;
        }

        body select:not([multiple]):not([size]) option:checked {
            background: var(--theme-primary);
            color: var(--theme-primary-contrast);
        }
    }

    body :is(.ida-delete-modal, .ida-ui-dialog, .cancel-modal-content, .calendar-action-modal) {
        box-sizing: border-box;
        width: min(280px, calc(100vw - 32px));
        max-width: 100%;
        max-height: calc(100vh - 32px);
        max-height: calc(100dvh - 32px);
        padding: .8rem;
        overflow-y: auto;
        overscroll-behavior: contain;
        border-radius: 14px;
        overflow-wrap: anywhere;
    }

    body .calendar-action-modal {
        padding: 0;
    }

    body .calendar-action-modal .calendar-action-card {
        padding: .8rem;
        border-radius: inherit;
    }

    body :is(.ida-delete-icon, .cancel-icon, .calendar-action-icon) {
        width: 38px;
        height: 38px;
        margin: 0 auto .45rem;
        font-size: 1.15rem;
    }

    body :is(.ida-delete-modal, .ida-ui-dialog, .cancel-modal-content, .calendar-action-card) h2 {
        margin: 0 0 .4rem;
        font-size: 1.15rem;
        line-height: 1.25;
    }

    body :is(.ida-delete-description, .ida-ui-dialog-message, .cancel-modal-content > p, .calendar-action-card > p) {
        margin: .25rem auto .6rem;
        font-size: .84rem;
        line-height: 1.4;
    }

    body :is(.ida-delete-typed-wrap, .ida-delete-scope-wrap) {
        margin: .55rem 0;
    }

    body :is(.ida-delete-typed-wrap input, .ida-delete-scope-wrap select) {
        box-sizing: border-box;
        max-width: 100%;
        min-height: 40px;
        padding: .3rem .5rem;
    }

    body :is(.ida-delete-actions, .ida-ui-dialog-actions, .cancel-actions, .calendar-action-buttons) {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .4rem;
        margin-top: .6rem;
    }

    body :is(.ida-delete-actions, .ida-ui-dialog-actions, .cancel-actions, .calendar-action-buttons) button {
        width: 100%;
        min-width: 0;
        min-height: 44px;
        margin: 0;
        padding: .3rem .4rem;
        border-radius: .55rem;
        font-size: .82rem;
        line-height: 1.2;
        white-space: normal;
    }
}

dialog.ida-photo-preview-dialog {
    position: fixed;
    inset: 50% auto auto 50%;
    width: min(94vw, 1100px);
    max-width: 94vw;
    max-height: 94vh;
    max-height: 94dvh;
    margin: 0;
    padding: 48px 16px 14px;
    overflow: auto;
    transform: translate(-50%, -50%);
    border: 1px solid rgba(225, 189, 121, .55);
    border-radius: 16px;
    background: #10151b;
    color: #fff;
    box-shadow: 0 24px 90px rgba(0, 0, 0, .6);
}
dialog.ida-photo-preview-dialog::backdrop { background: rgba(5, 9, 14, .82); }
dialog.ida-photo-preview-dialog img {
    display: block;
    max-width: 100%;
    max-height: calc(94vh - 86px);
    max-height: calc(94dvh - 86px);
    margin: 0 auto;
    object-fit: contain;
}
dialog.ida-photo-preview-dialog p { margin: 10px 0 0; color: #f3eadc; text-align: center; }
dialog.ida-photo-preview-dialog .ida-photo-preview-close {
    position: absolute;
    top: 8px;
    right: 10px;
    width: 36px;
    height: 36px;
    border: 1px solid rgba(255,255,255,.35);
    border-radius: 50%;
    background: rgba(255,255,255,.1);
    color: #fff;
    font-size: 24px;
    line-height: 1;
    cursor: pointer;
}

.catalog-preview-head-services { margin-top: 28px; }
.catalog-preview-row { --bs-gutter-y: 1.25rem; }
.catalog-preview-card {
    height: 100%;
    overflow: hidden;
    border: 1px solid var(--theme-border, #eadeda);
    border-radius: 18px;
    background: var(--theme-surface, #fff);
    box-shadow: 0 12px 32px rgba(52,31,42,.10);
}
.catalog-preview-media {
    position: relative;
    aspect-ratio: 4 / 3;
    overflow: hidden;
    background: #f4eee9;
}
.catalog-preview-media img {
    width: 100%;
    height: 100%;
    display: block;
    object-fit: cover;
}
.catalog-preview-badge {
    position: absolute;
    left: 12px;
    top: 12px;
    padding: 7px 10px;
    border-radius: 999px;
    background: rgba(255,255,255,.94);
    color: #8d5a61;
    font-size: 10px;
    font-weight: 700;
}
.catalog-preview-body {
    display: flex;
    min-height: 220px;
    flex-direction: column;
    gap: 9px;
    padding: 18px;
}
.catalog-preview-body h4 { margin: 0; font-size: 20px; }
.catalog-preview-body p { margin: 0; color: var(--theme-muted, #7d6d6a); font-size: 13px; }
.catalog-preview-meta { margin-top: auto; }
.catalog-preview-price { color: #b86f78; font-size: 18px; font-weight: 700; }
.catalog-preview-actions { display: flex; gap: 8px; }
.catalog-preview-btn {
    min-height: 42px;
    display: inline-flex;
    flex: 1;
    align-items: center;
    justify-content: center;
    gap: 7px;
    border-radius: 10px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 700;
}
.catalog-preview-btn.primary { background: #963f4b; color: #fff; }
.catalog-preview-btn.ghost { border: 1px solid var(--theme-border, #eadeda); color: #963f4b; }
.catalog-preview-note { color: #9a8581; font-size: 11px; }

body.dark-mode:not(.admin-page) .ida-ui-notice,
body.admin-page.dark-mode .ida-ui-notice {
    border-color: #4b8197 !important;
    background: #153446 !important;
    color: #e6f2f7 !important;
}
body.dark-mode:not(.admin-page) .ida-ui-notice[data-type="success"],
body.admin-page.dark-mode .ida-ui-notice[data-type="success"] {
    border-color: #4a9b78 !important;
    background: #19392e !important;
    color: #c8eadb !important;
}
body.dark-mode:not(.admin-page) .ida-ui-notice[data-type="error"],
body.admin-page.dark-mode .ida-ui-notice[data-type="error"] {
    border-color: #c85c70 !important;
    background: #43232c !important;
    color: #f3c6d0 !important;
}
body.dark-mode:not(.admin-page) .ida-ui-notice[data-type="warning"],
body.admin-page.dark-mode .ida-ui-notice[data-type="warning"] {
    border-color: #c8952f !important;
    background: #46371d !important;
    color: #ffe0a3 !important;
}
body.dark-mode:not(.admin-page) .ida-ui-notice[data-type="info"],
body.admin-page.dark-mode .ida-ui-notice[data-type="info"] {
    border-color: #4d86a8 !important;
    background: #193647 !important;
    color: #cfe8f5 !important;
}
body.dark-mode:not(.admin-page) .ida-ui-notice[data-type] :is(strong, span, p, button, i, svg),
body.admin-page.dark-mode .ida-ui-notice[data-type] :is(strong, span, p, button, i, svg) {
    color: inherit !important;
}
body.dark-mode:not(.admin-page) .ida-ui-notice[data-type] svg,
body.admin-page.dark-mode .ida-ui-notice[data-type] svg {
    fill: currentColor !important;
    stroke: currentColor !important;
}
body.dark-mode:not(.admin-page) .ida-ui-notice-close:focus-visible,
body.admin-page.dark-mode .ida-ui-notice-close:focus-visible {
    outline: 3px solid #f3c6d0 !important;
    outline-offset: 3px;
}
