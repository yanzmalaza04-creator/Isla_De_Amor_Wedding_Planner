<?php

/**
 * ============================================================
 * ISLA DE AMOR — INITIAL ADMIN ACCOUNT SETUP
 * File: ADMIN/pages/create_admin.php
 * Database: isla_de_amor
 * Table: admin_users
 * ============================================================
 */

require_once dirname(__DIR__, 2) . '/config/session.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

// ------------------------------------------------------------
// INITIALIZE VARIABLES
// ------------------------------------------------------------

$setupKey = (string)getenv('APP_OWNER_SETUP_KEY');
if (APP_ENV === 'production' && (strlen($setupKey) < 32 || !app_is_https())) { http_response_code(404); exit; }
$error = '';
$success = '';
$adminExists = false;
$pdo = null;

// ------------------------------------------------------------
// CSRF TOKEN
// ------------------------------------------------------------

if (empty($_SESSION['admin_setup_csrf'])) {
  $_SESSION['admin_setup_csrf'] = bin2hex(random_bytes(32));
}

// ------------------------------------------------------------
// DATABASE CONNECTION AND ACCOUNT CHECK
// ------------------------------------------------------------

try {

  // Initialize PDO connection.
  $pdo = app_db();

  // Check whether an admin account already exists.
  $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM admin_users
    ");

  $adminExists = (int) $stmt->fetchColumn() > 0;

  // Redirect to login if admin already exists (security: prevent
  // unauthorized creation of additional admin accounts).
  if ($adminExists) {
    header('Location: Admin_Login.php?created=1');
    exit;
  }
} catch (PDOException $e) {

  error_log('[ADMIN SETUP DATABASE ERROR] ' . $e->getMessage());

  $error = 'Unable to connect to the database. Please check your database configuration.';
}

// ------------------------------------------------------------
// CREATE ADMIN ACCOUNT
// ------------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$adminExists && $pdo instanceof PDO && $error === '') {

  $token = $_POST['csrf_token'] ?? '';

  if (
    !is_string($token) ||
    !hash_equals($_SESSION['admin_setup_csrf'], $token)
  ) {

    $error = 'Invalid security token. Please refresh the page.';
  } elseif (APP_ENV === 'production' && (!is_string($_POST['setup_key'] ?? null) || !hash_equals($setupKey, $_POST['setup_key']))) {
    $error = 'Invalid setup key.';
  } else {

    // Retrieve form values.
    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // ----------------------------------------------------
    // VALIDATION
    // ----------------------------------------------------

    if ($fullName === '') {

      $error = 'Please enter your full name.';
    } elseif (strlen($fullName) > 150) {

      $error = 'Full name must not exceed 150 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

      $error = 'Please enter a valid email address.';
    } elseif (strlen($email) > 190) {

      $error = 'Email address is too long.';
    } elseif (strlen($password) < 10) {

      $error = 'Password must contain at least 10 characters.';
    } elseif ($password !== $confirmPassword) {

      $error = 'Passwords do not match.';
    } else {

      try {

        // ------------------------------------------------
        // CHECK AGAIN BEFORE INSERTING
        // ------------------------------------------------

        $check = $pdo->query("
                    SELECT COUNT(*)
                    FROM admin_users
                ");

        $existingAccounts = (int) $check->fetchColumn();

        if ($existingAccounts > 0) {

          $adminExists = true;

          $error = 'An admin account already exists. Please use the login page.';
        } else {

          // ------------------------------------------------
          // HASH PASSWORD
          // ------------------------------------------------

          $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
          );

          if ($passwordHash === false) {
            throw new RuntimeException('Password hashing failed.');
          }

          // ------------------------------------------------
          // INSERT ADMIN ACCOUNT
          // ------------------------------------------------

          $stmt = $pdo->prepare("
                        INSERT INTO admin_users (
                            full_name,
                            email,
                            password_hash,
                            role,
                            status
                        ) VALUES (
                            :full_name,
                            :email,
                            :password_hash,
                            'owner',
                            'active'
                        )
                    ");

          $stmt->execute([
            ':full_name' => $fullName,
            ':email' => $email,
            ':password_hash' => $passwordHash
          ]);

          // Clear setup token.
          unset($_SESSION['admin_setup_csrf']);

          // Redirect to login.
          header('Location: Admin_Login.php?created=1');
          exit;
        }
      } catch (PDOException $e) {

        error_log('[ADMIN CREATE ERROR] ' . $e->getMessage());

        if ($e->getCode() === '23000') {

          $error = 'This email address is already registered.';
        } else {

          $error = 'Unable to create the admin account. Please check your database.';
        }
      } catch (RuntimeException $e) {

        error_log('[ADMIN PASSWORD ERROR] ' . $e->getMessage());

        $error = 'Unable to securely process the password.';
      }
    }
  }
}

// ------------------------------------------------------------
// HTML OUTPUT
// ------------------------------------------------------------

?>
<!DOCTYPE html>
<html lang="en">

<head>

  <meta charset="UTF-8">

  <meta
    name="viewport"
    content="width=device-width, initial-scale=1.0">

  <meta
    name="description"
    content="Initial administrator account setup for <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Wedding Planner.">

  <title>Create Admin | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
  <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
  <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">

  <!-- Bootstrap 5 -->


  <style>
    * {
      box-sizing: border-box;
    }

    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 25px;

      background:
        linear-gradient(135deg,
          #fff8f5,
          #f4dce3);

      font-family: Arial, sans-serif;
    }

    .setup-card {
      width: 100%;
      max-width: 470px;

      padding: 35px;

      background: #ffffff;

      border-radius: 20px;

      box-shadow:
        0 15px 45px rgba(80, 35, 50, 0.12);
    }

    .brand {
      color: #873b58;

      font-size: 27px;

      font-weight: 700;

      text-align: center;

      margin-bottom: 5px;
    }

    .subtitle {
      color: #888888;

      text-align: center;

      margin-bottom: 28px;
    }

    .form-label {
      color: #543442;

      font-weight: 600;
    }

    .form-control {
      min-height: 46px;

      border-radius: 9px;

      border: 1px solid #e4d5da;
    }

    .form-control:focus {
      border-color: #b85c78;

      box-shadow:
        0 0 0 0.2rem rgba(184, 92, 120, 0.15);
    }

    .btn-primary {
      width: 100%;

      min-height: 47px;

      border: none;

      border-radius: 9px;

      background: #a94e70;

      color: #ffffff;

      font-weight: 600;

      transition: 0.3s ease;
    }

    .btn-primary:hover {
      background: #873b58;
    }

    .login-link {
      display: block;

      margin-top: 20px;

      text-align: center;

      color: #873b58;

      text-decoration: none;
    }

    .login-link:hover {
      text-decoration: underline;
    }
  </style>


  <style>
    /* Migrated from Isla_Motion.css for the existing admin-setup page. */
    /* Isla De Amor — cinematic UI motion system */
    :root {
      --ida-motion-ease: cubic-bezier(.22, 1, .36, 1);
      --ida-champagne: #c9a77b;
      --ida-ink: #342b29;
    }

    html {
      scroll-behavior: smooth;
      scroll-padding-top: 88px;
    }

    body {
      text-rendering: optimizeLegibility;
    }

    .ida-scroll-progress {
      position: fixed;
      inset: 0 auto auto 0;
      height: 3px;
      width: 0;
      z-index: 99999;
      pointer-events: none;
      background: linear-gradient(90deg, #a77b55, #e5cda8, #fff2d9);
      box-shadow: 0 0 12px rgba(201, 167, 123, .55);
      transform-origin: left center;
    }

    .ida-reveal {
      opacity: 0;
      transform: translate3d(0, 34px, 0) scale(.985);
      filter: blur(5px);
      transition: opacity .85s var(--ida-motion-ease), transform .9s var(--ida-motion-ease), filter .9s var(--ida-motion-ease);
      transition-delay: var(--ida-reveal-delay, 0ms);
      will-change: opacity, transform, filter;
    }

    .ida-reveal.ida-visible {
      opacity: 1;
      transform: none;
      filter: none;
    }

    .ida-reveal-left {
      transform: translate3d(-36px, 12px, 0);
    }

    .ida-reveal-right {
      transform: translate3d(36px, 12px, 0);
    }

    .ida-reveal-scale {
      transform: translate3d(0, 22px, 0) scale(.94);
    }

    .card,
    .package-card,
    .stat-card,
    .extra-service-card,
    .benefit-item,
    .service-card,
    .details-card,
    .contact-info,
    .contact-form,
    .admin-card,
    .dashboard-card,
    .message-card,
    .service-item,
    .gallery-item,
    .booking-card {
      transition: transform .55s var(--ida-motion-ease), box-shadow .55s var(--ida-motion-ease), border-color .4s ease;
    }

    .card:hover,
    .package-card:hover,
    .stat-card:hover,
    .extra-service-card:hover,
    .benefit-item:hover,
    .service-card:hover,
    .admin-card:hover,
    .dashboard-card:hover,
    .gallery-item:hover,
    .booking-card:hover {
      transform: translateY(-7px);
      box-shadow: 0 22px 55px rgba(52, 43, 41, .13);
    }

    img:not([data-no-motion]) {
      transition: transform .8s var(--ida-motion-ease), filter .65s ease;
    }

    .card:hover img,
    .package-card:hover img,
    .gallery-item:hover img,
    .service-card:hover img {
      transform: scale(1.045);
      filter: saturate(1.06);
    }

    button,
    a,
    input,
    select,
    textarea {
      transition-timing-function: var(--ida-motion-ease);
    }

    a:not(.btn):not(.btn-primary):not(.btn-secondary):not(.package-btn) {
      text-underline-offset: 4px;
    }

    h1,
    h2,
    h3,
    .section-title,
    .logo-text {
      text-wrap: balance;
    }

    .main-footer,
    .footer-container,
    .footer-bottom {
      box-sizing: border-box;
    }

    .main-footer .footer-container {
      display: grid;
      grid-template-columns: minmax(220px, 1.25fr) repeat(2, minmax(145px, .8fr)) minmax(190px, 1fr) minmax(210px, 1.1fr);
      align-items: start;
      gap: clamp(22px, 3vw, 44px);
    }

    .main-footer .footer-brand,
    .main-footer .footer-column,
    .main-footer .footer-contact,
    .main-footer .footer-newsletter {
      min-width: 0;
    }

    .main-footer .footer-contact a {
      overflow-wrap: anywhere;
    }

    .main-footer .footer-bottom {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 18px;
      flex-wrap: wrap;
    }

    .main-footer .footer-bottom p {
      margin: 0;
    }

    .package-footer {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
    }

    .package-footer>a {
      flex: 1 1 145px;
      justify-content: center;
    }

    .package-details-btn {
      background: transparent !important;
      border: 1px solid currentColor !important;
    }

    #chatContainer,
    .chat-container,
    .contact-chat-panel {
      scroll-margin-top: 100px;
    }

    ::selection {
      background: rgba(201, 167, 123, .28);
      color: inherit;
    }

    @media (max-width: 1100px) {
      .main-footer .footer-container {
        grid-template-columns: repeat(3, minmax(0, 1fr));
      }
    }

    @media (max-width: 700px) {
      .ida-reveal {
        transform: translate3d(0, 20px, 0);
        filter: blur(3px);
      }

      .main-footer .footer-container {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px 18px;
      }

      .main-footer .footer-brand,
      .main-footer .footer-newsletter {
        grid-column: 1 / -1;
      }

      .main-footer .footer-bottom {
        align-items: flex-start;
        flex-direction: column;
      }

      .package-footer>a {
        flex-basis: 100%;
      }
    }

    @media (prefers-reduced-motion: reduce) {
      html {
        scroll-behavior: auto;
      }

      *,
      *::before,
      *::after {
        animation-duration: .01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: .01ms !important;
      }

      .ida-reveal {
        opacity: 1 !important;
        transform: none !important;
        filter: none !important;
      }
    }

    /* ============================================================
   ELECTRIC LOGO — Isla De Amor brand treatment
   Native CSS glow around the original transparent logo artwork.
   No image replacement, canvas, framework, or external request.
============================================================ */
    [data-electric-logo] {
      --ida-electric-gold: rgba(225, 189, 121, .78);
      --ida-electric-rose: rgba(184, 92, 120, .42);
      filter: drop-shadow(0 0 2px rgba(225, 189, 121, .30));
      transform: translateZ(0);
      animation: idaElectricLogoPulse 5.8s ease-in-out infinite;
      animation-play-state: paused;
      will-change: filter;
    }

    [data-electric-logo].ida-electric-ready {
      animation-play-state: running;
    }

    [data-electric-logo-lockup],
    [data-electric-logo-text] {
      text-shadow: 0 0 7px rgba(199, 166, 106, .20);
      animation: idaElectricWordmark 6.4s ease-in-out infinite;
      animation-play-state: paused;
    }

    [data-electric-logo-lockup].ida-electric-ready,
    [data-electric-logo-text].ida-electric-ready {
      animation-play-state: running;
    }

    body.dark-mode [data-electric-logo],
    body[data-theme="dark"] [data-electric-logo],
    .dark-mode [data-electric-logo] {
      --ida-electric-gold: rgba(225, 189, 121, .92);
      --ida-electric-rose: rgba(101, 184, 203, .54);
    }

    @keyframes idaElectricLogoPulse {

      0%,
      14%,
      18%,
      52%,
      100% {
        filter: drop-shadow(0 0 2px rgba(225, 189, 121, .25));
      }

      15% {
        filter: drop-shadow(0 0 4px var(--ida-electric-gold)) drop-shadow(0 0 8px var(--ida-electric-rose));
      }

      16% {
        filter: drop-shadow(0 0 1px rgba(225, 189, 121, .20));
      }

      54% {
        filter: drop-shadow(0 0 5px var(--ida-electric-gold)) drop-shadow(0 0 11px var(--ida-electric-rose));
      }

      56% {
        filter: drop-shadow(0 0 2px rgba(225, 189, 121, .25));
      }
    }

    @keyframes idaElectricWordmark {

      0%,
      15%,
      100% {
        text-shadow: 0 0 5px rgba(199, 166, 106, .16);
      }

      16%,
      18% {
        text-shadow: 0 0 8px rgba(225, 189, 121, .42), 0 0 14px rgba(184, 92, 120, .18);
      }

      54%,
      56% {
        text-shadow: 0 0 9px rgba(225, 189, 121, .38), 0 0 15px rgba(101, 184, 203, .18);
      }
    }

    @media (prefers-reduced-motion: reduce) {

      [data-electric-logo],
      [data-electric-logo-lockup],
      [data-electric-logo-text] {
        animation: none !important;
        filter: drop-shadow(0 0 2px rgba(199, 166, 106, .22));
        text-shadow: none;
        will-change: auto;
      }
    }

    /* ============================================================
   PAGE TRANSITIONS — shared cross-fade for admin/front nav
   ============================================================ */
    .page-fade-enter {
      opacity: 0;
      transform: translateY(12px);
      animation: pageFadeIn .5s var(--ida-motion-ease) both;
    }

    .page-fade-exit {
      opacity: 0;
      transform: translateY(-8px);
      animation: pageFadeOut .35s var(--ida-motion-ease) both;
    }

    @keyframes pageFadeIn {
      to {
        opacity: 1;
        transform: none
      }
    }

    @keyframes pageFadeOut {
      to {
        opacity: 0;
        transform: none
      }
    }


    /* BOOK NOW — FIX BLURRED CONTENT */
    body.booking-page .ida-reveal,
    body.booking-page .ida-reveal.ida-visible,
    body.booking-page main>section,
    body.booking-page .package-card,
    body.booking-page .booking-intro,
    body.booking-page .package-section {
      opacity: 1 !important;
      visibility: visible !important;
      filter: none !important;
      transform: none !important;
    }

    body.booking-page .ida-reveal {
      animation: none !important;
      transition: opacity .25s ease,
        transform .25s ease,
        box-shadow .25s ease !important;
    }
  </style>

  <style>
    .admin-topography-bg {
      position: fixed;
      inset: 0;
      z-index: 1;
      width: 100%;
      height: 100%;
      pointer-events: none;
      display: block
    }

    body {
      background: #fffaf7 !important;
      background-image: none !important
    }

    body.dark-mode {
      background: #071c2b !important;
      background-image: none !important
    }

    .setup-card,
    .login-wrapper,
    .admin-container {
      position: relative;
      z-index: 2
    }

    .ambient-background {
      z-index: 0 !important
    }
  </style>
  <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
</head>

<body class="admin-page">

  <main class="setup-card">

    <h1 class="brand">
      <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>
    </h1>

    <p class="subtitle">
      Initial Administrator Setup
    </p>

    <!-- ERROR MESSAGE -->

    <?php if ($error !== ''): ?>

      <div class="alert alert-danger" role="alert">

        <?= htmlspecialchars(
          $error,
          ENT_QUOTES,
          'UTF-8'
        ) ?>

      </div>

    <?php endif; ?>

    <!-- SUCCESS MESSAGE -->

    <?php if ($success !== ''): ?>

      <div class="alert alert-success" role="alert">

        <?= htmlspecialchars(
          $success,
          ENT_QUOTES,
          'UTF-8'
        ) ?>

      </div>

    <?php endif; ?>

    <!-- EXISTING ADMIN ACCOUNT -->

    <?php if ($adminExists): ?>

      <div class="alert alert-info">

        An administrator account already exists.

        Please proceed to the admin login page.

      </div>

      <a
        href="Admin_Login.php"
        class="btn btn-primary text-decoration-none">
        Go to Admin Login
      </a>

      <!-- CREATE ADMIN FORM -->

    <?php elseif ($pdo instanceof PDO && $error !== 'Unable to connect to the database. Please check your database configuration.'): ?>

      <form method="POST" action="">
        <?php if (APP_ENV === 'production'): ?><label>Private owner setup key<input type="password" name="setup_key" required autocomplete="off"></label><?php endif; ?>

        <input
          type="hidden"
          name="csrf_token"
          value="<?= htmlspecialchars(
                    $_SESSION['admin_setup_csrf'],
                    ENT_QUOTES,
                    'UTF-8'
                  ) ?>">

        <!-- FULL NAME -->

        <div class="mb-3">

          <label
            for="full_name"
            class="form-label">
            Full Name
          </label>

          <input
            type="text"
            name="full_name"
            id="full_name"
            class="form-control"
            placeholder="Enter administrator name"
            maxlength="150"
            value="<?= htmlspecialchars(
                      $_POST['full_name'] ?? '',
                      ENT_QUOTES,
                      'UTF-8'
                    ) ?>"
            required>

        </div>

        <!-- EMAIL -->

        <div class="mb-3">

          <label
            for="email"
            class="form-label">
            Admin Email
          </label>

          <input
            type="email"
            name="email"
            id="email"
            class="form-control"
            placeholder="Enter admin email"
            maxlength="190"
            value="<?= htmlspecialchars(
                      $_POST['email'] ?? '',
                      ENT_QUOTES,
                      'UTF-8'
                    ) ?>"
            required>

        </div>

        <!-- PASSWORD -->

        <div class="mb-3">

          <label
            for="password"
            class="form-label">
            Password
          </label>

          <input
            type="password"
            name="password"
            id="password"
            class="form-control"
            placeholder="Create a secure password"
            minlength="10"
            autocomplete="new-password"
            required>

          <small class="text-muted">
            Minimum of 10 characters.
          </small>

        </div>

        <!-- CONFIRM PASSWORD -->

        <div class="mb-4">

          <label
            for="confirm_password"
            class="form-label">
            Confirm Password
          </label>

          <input
            type="password"
            name="confirm_password"
            id="confirm_password"
            class="form-control"
            placeholder="Confirm your password"
            minlength="10"
            autocomplete="new-password"
            required>

        </div>

        <!-- SUBMIT -->

        <button
          type="submit"
          class="btn btn-primary">
          Create Admin Account
        </button>

      </form>

    <?php else: ?>

      <div class="alert alert-warning">
        Database connection is unavailable.
        Please check your database settings.
      </div>

    <?php endif; ?>

    <a
      href="Admin_Login.php"
      class="login-link">
      Already have an account? Login
    </a>

  </main>

  <script>
    /* Migrated from Isla_Motion.js for the existing admin-setup page. */
    /* Isla De Amor — scroll choreography and micro-interactions */
    (() => {
      'use strict';
      if (window.__idaMotionReady) return;
      window.__idaMotionReady = true;
      const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

      // Electric logo glow: activate only while the original logo is in view.
      // CSS provides the animation; this observer pauses off-screen logos and
      // respects reduced-motion and tab visibility without touching navigation.
      const electricLogos = [...document.querySelectorAll(
        '[data-electric-logo], [data-electric-logo-lockup], [data-electric-logo-text]'
      )];
      if (electricLogos.length && !reduced) {
        const setLogoMotion = (element, active) => {
          element.classList.toggle('ida-electric-ready', active && !document.hidden);
        };
        if ('IntersectionObserver' in window) {
          const logoObserver = new IntersectionObserver(entries => {
            entries.forEach(entry => setLogoMotion(entry.target, entry.isIntersecting));
          }, {
            threshold: 0.08
          });
          electricLogos.forEach(element => logoObserver.observe(element));
          document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
              electricLogos.forEach(element => element.classList.remove('ida-electric-ready'));
              return;
            }
            electricLogos.forEach(element => {
              const rect = element.getBoundingClientRect();
              setLogoMotion(element, rect.bottom > 0 && rect.top < window.innerHeight);
            });
          }, {
            passive: true
          });
        } else {
          electricLogos.forEach(element => setLogoMotion(element, true));
        }
      }

      const progress = document.createElement('div');
      progress.className = 'ida-scroll-progress';
      progress.setAttribute('aria-hidden', 'true');
      document.body.appendChild(progress);

      const updateProgress = () => {
        const max = document.documentElement.scrollHeight - window.innerHeight;
        const ratio = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
        progress.style.width = `${ratio * 100}%`;
      };
      window.addEventListener('scroll', updateProgress, {
        passive: true
      });
      window.addEventListener('resize', updateProgress, {
        passive: true
      });
      updateProgress();

      const revealSelectors = [
        'main > section', '.service-section', '.section-heading', '.card',
        '.package-card', '.stat-card', '.extra-service-card', '.benefit-item',
        '.contact-grid > *', '.contact-intro', '.map-section', '.contact-cta',
        '.footer-container > *', '.details-card', '.details-hero .hero-content',
        '.admin-card', '.dashboard-card', '.message-card', '.service-item',
        '.booking-card', '.gallery-item', '.table-responsive', '.page-header'
      ].join(',');
      const candidates = [...document.querySelectorAll(revealSelectors)]
        .filter(el => !el.closest('.ida-no-reveal') && !el.classList.contains('ida-reveal'));
      candidates.forEach((el, i) => {
        el.classList.add('ida-reveal');
        if (el.matches('.contact-grid > :first-child, .footer-container > :nth-child(odd)')) el.classList.add('ida-reveal-left');
        else if (el.matches('.contact-grid > :last-child, .footer-container > :nth-child(even)')) el.classList.add('ida-reveal-right');
        else if (el.matches('.card, .package-card, .stat-card, .admin-card')) el.classList.add('ida-reveal-scale');
        el.style.setProperty('--ida-reveal-delay', `${Math.min(i % 5, 4) * 65}ms`);
      });

      if (reduced || !('IntersectionObserver' in window)) {
        candidates.forEach(el => el.classList.add('ida-visible'));
      } else {
        const observer = new IntersectionObserver(entries => {
          entries.forEach(entry => {
            if (entry.isIntersecting) {
              entry.target.classList.add('ida-visible');
              observer.unobserve(entry.target);
            }
          });
        }, {
          threshold: 0.12,
          rootMargin: '0px 0px -45px 0px'
        });
        candidates.forEach(el => observer.observe(el));
      }

      // Reveal content inserted later by filters, search, or admin-side rendering.
      if ('MutationObserver' in window && !reduced) {
        const liveObserver = new MutationObserver(records => {
          records.forEach(record => record.addedNodes.forEach(node => {
            if (!(node instanceof HTMLElement)) return;
            const targets = [];
            if (node.matches?.(revealSelectors)) targets.push(node);
            targets.push(...(node.querySelectorAll?.(revealSelectors) || []));
            targets.forEach(el => {
              if (el.classList.contains('ida-reveal')) return;
              el.classList.add('ida-reveal');
              el.style.setProperty('--ida-reveal-delay', '0ms');
              requestAnimationFrame(() => el.classList.add('ida-visible'));
            });
          }));
        });
        liveObserver.observe(document.body, {
          childList: true,
          subtree: true
        });
      }

      document.querySelectorAll('a[href^="#"]').forEach(link => {
        link.addEventListener('click', event => {
          const id = link.getAttribute('href');
          if (!id || id === '#') return;
          const target = document.querySelector(id);
          if (!target) return;
          event.preventDefault();
          target.scrollIntoView({
            behavior: reduced ? 'auto' : 'smooth',
            block: 'start'
          });
          if (history.replaceState) history.replaceState(null, '', id);
        });
      });

      document.querySelectorAll('.back-to-top, #backToTop').forEach(button => {
        button.addEventListener('click', () => window.scrollTo({
          top: 0,
          behavior: reduced ? 'auto' : 'smooth'
        }));
      });
    })();
  </script>
  <script>
    (function() {
      'use strict';
      if (window.__islaAdminTopographyInit) return;
      window.__islaAdminTopographyInit = true;
      const b = document.body;
      const dark = () => b.classList.contains('dark-mode') || localStorage.getItem('adminTheme') === 'dark';
      if (dark()) b.classList.add('dark-mode');
      const c = document.createElement('canvas');
      c.id = 'admin-topography-bg';
      c.className = 'admin-topography-bg';
      c.setAttribute('aria-hidden', 'true');
      b.prepend(c);
      const x = c.getContext('2d', {
        alpha: true
      });
      if (!x) return;
      const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
      let w = 0,
        h = 0,
        t = 0,
        raf = 0,
        last = 0,
        visible = !document.hidden;

      function paint() {
        const d = Math.min(devicePixelRatio || 1, 1.25);
        w = innerWidth;
        h = innerHeight;
        c.width = Math.round(w * d);
        c.height = Math.round(h * d);
        c.style.width = w + 'px';
        c.style.height = h + 'px';
        x.setTransform(d, 0, 0, d, 0, 0);
        x.clearRect(0, 0, w, h);
        const isDark = dark(),
          line = isDark ? '101,184,203' : '199,166,106',
          accent = isDark ? '225,189,121' : '184,92,120',
          s = Math.max(25, Math.min(34, w / 34)),
          nx = Math.ceil(w / s) + 1,
          ny = Math.ceil(h / s) + 1,
          v = new Float32Array(nx * ny),
          f = (a, z) => Math.sin(a * .34 + t) * .48 + Math.cos(z * .31 - t * .72) * .42 + Math.sin((a + z) * .19 + t * .42) * .34 + Math.cos((a - z) * .16 - t * .3) * .26;
        for (let j = 0; j < ny; j++)
          for (let i = 0; i < nx; i++) v[j * nx + i] = f(i * .82, j * .82);
        [-1.05, -.84, -.63, -.42, -.21, 0, .21, .42, .63, .84, 1.05].forEach((q, k) => {
          x.beginPath();
          for (let j = 0; j < ny - 1; j++)
            for (let i = 0; i < nx - 1; i++) {
              const px = i * s,
                py = j * s,
                a = [v[j * nx + i], v[j * nx + i + 1], v[(j + 1) * nx + i + 1], v[(j + 1) * nx + i]],
                p = [
                  [px, py],
                  [px + s, py],
                  [px + s, py + s],
                  [px, py + s]
                ],
                hits = [];
              for (let e = 0; e < 4; e++) {
                const n = (e + 1) % 4;
                if ((a[e] < q) !== (a[n] < q)) {
                  const r = (q - a[e]) / (a[n] - a[e]);
                  hits.push([p[e][0] + (p[n][0] - p[e][0]) * r, p[e][1] + (p[n][1] - p[e][1]) * r])
                }
              }
              for (let z = 0; z + 1 < hits.length; z += 2) {
                x.moveTo(...hits[z]);
                x.lineTo(...hits[z + 1])
              }
            }
          const major = k % 5 === 0;
          x.strokeStyle = `rgba(${major?accent:line},${isDark?(major?.18:.17):(major?.18:.16)})`;
          x.lineWidth = major ? 1.15 : .8;
          x.stroke()
        })
      }

      function loop(n) {
        raf = 0;
        if (!visible || reduce) return;
        if (n - last > 42) {
          last = n;
          t += .0038;
          paint()
        }
        raf = requestAnimationFrame(loop)
      }

      function wake() {
        if (!reduce && visible && !raf) raf = requestAnimationFrame(loop)
      }

      function sync() {
        if (localStorage.getItem('adminTheme') === 'dark') b.classList.add('dark-mode');
        else b.classList.remove('dark-mode');
        paint()
      }
      addEventListener('resize', paint, {
        passive: true
      });
      addEventListener('admin:themechange', sync);
      addEventListener('storage', e => {
        if (e.key === 'adminTheme') sync()
      });
      document.addEventListener('visibilitychange', () => {
        visible = !document.hidden;
        if (visible) wake();
        else if (raf) cancelAnimationFrame(raf);
        raf = 0
      });
      new MutationObserver(paint).observe(b, {
        attributes: true,
        attributeFilter: ['class']
      });
      paint();
      wake()
    })();
  </script>
  <script>
    /* Isla De Amor delete-confirmation helper embedded in existing page JS */
    /* Shared Isla De Amor confirmation dialog for irreversible actions. */
    (function() {
      'use strict';
      if (window.IslaDeleteConfirm) return;
      const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
      } [c]));
      let modal = null,
        resolver = null,
        busy = false,
        runBusy = false;

      function toast(message, type) {
        let node = document.querySelector('.ida-global-toast');
        if (!node) {
          node = document.createElement('div');
          node.className = 'ida-global-toast';
          node.setAttribute('role', 'status');
          document.body.appendChild(node);
        }
        node.textContent = String(message || '');
        node.dataset.type = type || 'success';
        node.classList.add('visible');
        clearTimeout(node._hideTimer);
        node._hideTimer = setTimeout(() => node.classList.remove('visible'), 3600);
      }

      function ensure() {
        if (modal) return;
        modal = document.createElement('div');
        modal.className = 'ida-delete-overlay';
        modal.hidden = true;
        modal.innerHTML = `<section class="ida-delete-modal" role="dialog" aria-modal="true" aria-labelledby="ida-delete-title"><div class="ida-delete-icon"><span aria-hidden="true">⌫</span></div><h2 id="ida-delete-title">Delete Confirmation?</h2><p class="ida-delete-description"></p><div class="ida-delete-typed-wrap" hidden><label for="ida-delete-word">Type <strong class="ida-delete-required-word"></strong> to confirm</label><input id="ida-delete-word" type="text" autocomplete="off" spellcheck="false"><small class="ida-delete-validation">Enter the exact confirmation word.</small></div><div class="ida-delete-actions"><button type="button" class="ida-delete-cancel">Keep / Cancel</button><button type="button" class="ida-delete-confirm" disabled><span class="ida-delete-btn-text">Confirm Delete</span><span class="ida-delete-spinner" hidden></span></button></div></section>`;
        document.body.appendChild(modal);
        const input = modal.querySelector('#ida-delete-word'),
          button = modal.querySelector('.ida-delete-confirm');
        input.addEventListener('input', () => {
          const word = modal.dataset.required || '';
          const valid = input.value.trim() === word;
          button.disabled = !valid || busy;
          modal.querySelector('.ida-delete-validation').textContent = valid ? 'Confirmation word accepted.' : 'The word must match exactly (case-sensitive).';
        });
        modal.querySelector('.ida-delete-cancel').addEventListener('click', () => close(false));
        modal.addEventListener('click', e => {
          if (e.target === modal && !busy) close(false);
        });
        modal.addEventListener('keydown', e => {
          if (e.key === 'Escape' && !busy) close(false);
        });
        button.addEventListener('click', () => {
          if (busy) return;
          const word = modal.dataset.required || '';
          if (word && input.value.trim() !== word) return;
          busy = true;
          button.disabled = true;
          modal.querySelector('.ida-delete-cancel').disabled = true;
          button.querySelector('.ida-delete-btn-text').textContent = 'Processing…';
          button.querySelector('.ida-delete-spinner').hidden = false;
          if (modal.dataset.keepOpen === '1') {
            const done = resolver;
            resolver = null;
            if (done) done(true);
            return;
          }
          close(true);
        });
      }

      function close(value) {
        if (!modal) return;
        const done = resolver;
        resolver = null;
        busy = false;
        modal.classList.remove('is-open');
        modal.querySelector('.ida-delete-confirm').disabled = true;
        modal.querySelector('.ida-delete-cancel').disabled = false;
        modal.querySelector('.ida-delete-spinner').hidden = true;
        modal.querySelector('.ida-delete-btn-text').textContent = modal.dataset.confirmLabel || 'Confirm Delete';
        modal.querySelector('#ida-delete-word').value = '';
        setTimeout(() => {
          modal.hidden = true;
          document.body.classList.remove('ida-delete-modal-open');
          done(value);
        }, 180);
      }

      function confirm(options = {}) {
        ensure();
        if (resolver || runBusy) return Promise.resolve(false);
        const word = options.requireWord === false ? '' : (options.word || 'DELETE');
        modal.dataset.required = word;
        modal.dataset.confirmLabel = options.confirmLabel || 'Confirm Delete';
        modal.dataset.keepOpen = options.keepOpen ? '1' : '0';
        modal.querySelector('#ida-delete-title').textContent = options.title || 'Delete Confirmation?';
        modal.querySelector('.ida-delete-description').textContent = options.description || 'This action cannot be undone. Please review before continuing.';
        modal.querySelector('.ida-delete-icon').innerHTML = options.icon || '<span aria-hidden="true">⌫</span>';
        modal.querySelector('.ida-delete-confirm').className = 'ida-delete-confirm ' + (options.dangerClass || '');
        modal.querySelector('.ida-delete-btn-text').textContent = options.confirmLabel || 'Confirm Delete';
        modal.querySelector('.ida-delete-typed-wrap').hidden = !word;
        modal.querySelector('.ida-delete-required-word').textContent = word;
        modal.querySelector('#ida-delete-word').value = '';
        modal.querySelector('.ida-delete-validation').textContent = word ? 'Enter the exact confirmation word.' : '';
        modal.querySelector('.ida-delete-confirm').disabled = !!word;
        modal.hidden = false;
        document.body.classList.add('ida-delete-modal-open');
        requestAnimationFrame(() => {
          modal.classList.add('is-open');
          if (word) modal.querySelector('#ida-delete-word').focus();
          else modal.querySelector('.ida-delete-cancel').focus();
        });
        return new Promise(resolve => {
          resolver = resolve;
        });
      }
      async function run(options, action) {
        if (runBusy) return false;
        if (!await confirm({
            ...options,
            keepOpen: true
          })) return false;
        runBusy = true;
        try {
          const result = await action();
          close(true);
          return result;
        } catch (error) {
          close(false);
          toast(error?.message || 'The action failed.', 'error');
          throw error;
        } finally {
          runBusy = false;
        }
      }
      window.IslaDeleteConfirm = {
        confirm,
        run,
        success: message => toast(message, 'success'),
        error: message => toast(message, 'error')
      };
    })();

    /* Admin notification center. Migrated from the former shared admin notifications file. */
    (() => {
      'use strict';
      if (window.IslaAdminNotifications) return;
      const api = '../../api/admin_notifications.php';
      let csrf = '',
        baseline = true,
        lastIds = new Set(),
        busy = false;
      const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
      } [c]));
      const style = document.createElement('style');
      style.textContent = `.ida-notif-bell{position:fixed;right:20px;top:20px;z-index:1080;border:0;border-radius:50%;width:54px;height:54px;background:#d94f7d;color:#fff;box-shadow:0 8px 24px #b53a6240;font-size:20px;cursor:pointer}.ida-notif-count{position:absolute;top:-4px;right:-3px;background:#7b263f;color:#fff;border-radius:20px;min-width:20px;height:20px;padding:0 5px;font:700 11px/20px system-ui}.ida-notif-panel{position:fixed;right:20px;top:84px;width:min(380px,calc(100vw - 28px));max-height:65vh;overflow:auto;z-index:1080;background:#fffaf8;color:#513642;border:1px solid #f1c9d6;border-radius:18px;box-shadow:0 18px 48px #4c23302b;padding:14px;display:none}.ida-notif-panel.open{display:block}.ida-notif-head{display:flex;justify-content:space-between;align-items:center;gap:8px;font-weight:700;margin-bottom:8px}.ida-notif-head button{border:0;background:transparent;color:#a64a69;cursor:pointer}.ida-notif-item{display:block;text-align:left;width:100%;border:1px solid #f2dce2;background:#fff;border-radius:12px;padding:10px;margin:7px 0;color:inherit;cursor:pointer}.ida-notif-item.unread{border-color:#e9a7bd;background:#fff3f7}.ida-notif-item strong{display:block;font-size:13px}.ida-notif-item span{display:block;font-size:12px;opacity:.8;margin-top:3px}.ida-notif-empty{padding:20px;text-align:center;color:#927783;font-size:13px}.ida-notif-toast{position:fixed;top:84px;right:20px;z-index:1090;width:min(390px,calc(100vw - 28px));border:1px solid #f0c4d3;border-left:5px solid #d94f7d;border-radius:15px;background:#fffaf8;color:#513642;padding:14px 16px;box-shadow:0 14px 36px #5a2d3929;opacity:0;transform:translateY(-14px);transition:.25s;cursor:pointer}.ida-notif-toast.show{transform:translateY(0);opacity:1}@media(max-width:575px){.ida-notif-bell{right:14px;top:12px}.ida-notif-panel,.ida-notif-toast{right:14px;top:76px}}`;
      style.textContent += '.ida-notif-bell{top:auto!important;right:24px!important;bottom:84px!important}.ida-notif-panel{top:auto!important;right:24px!important;bottom:146px!important}.ida-notif-toast{top:auto!important;right:24px!important;bottom:146px!important}.ida-notif-item[data-tone="danger"],.ida-notif-toast[data-tone="danger"]{background:#fff0f0!important;border-color:#dc3545!important;color:#842029!important}.ida-notif-item[data-tone="success"],.ida-notif-toast[data-tone="success"]{background:#edfff3!important;border-color:#198754!important;color:#146c43!important}.ida-notif-item[data-tone="message"],.ida-notif-toast[data-tone="message"]{background:#eef7ff!important;border-color:#0d6efd!important;color:#084298!important}@media(max-width:575px){.ida-notif-bell{right:14px!important;bottom:84px!important}.ida-notif-panel,.ida-notif-toast{right:14px!important;bottom:146px!important}}';
      const notificationToneObserver = new MutationObserver(() => {
        document.querySelectorAll('.ida-notif-item,.ida-notif-toast').forEach(node => {
          const text = ((node.dataset.type || '') + ' ' + node.textContent).toLowerCase();
          node.dataset.tone = /cancel|declin|reject|failed|refund|delet/.test(text) ? 'danger' :
            /accept|confirm|approv|paid|complete|success/.test(text) ? 'success' :
            /message|reply|inquiry|contact/.test(text) ? 'message' : 'general';
        });
      });
      notificationToneObserver.observe(document.body, {
        childList: true,
        subtree: true
      });
      document.head.appendChild(style);
      const bell = document.createElement('button');
      bell.className = 'ida-notif-bell';
      bell.type = 'button';
      bell.title = 'Notifications';
      bell.setAttribute('aria-label', 'Notifications');
      bell.innerHTML = '♡<span class="ida-notif-count" hidden>0</span>';
      const panel = document.createElement('section');
      panel.className = 'ida-notif-panel';
      panel.setAttribute('aria-label', 'Notification center');
      panel.innerHTML = '<div class="ida-notif-head"><span>Notifications</span><button type="button" class="ida-notif-read">Mark all read</button></div><div class="ida-notif-list"></div>';
      document.body.append(bell, panel);
      const count = bell.querySelector('.ida-notif-count'),
        list = panel.querySelector('.ida-notif-list');

      function go(n) {
        panel.classList.remove('open');
        if (n.link) location.href = n.link;
        else if (n.booking_id || n.booking_code) location.href = '../pages/Bookings_admin.php';
      }

      function toast(n) {
        const t = document.createElement('div');
        t.className = 'ida-notif-toast';
        t.innerHTML = `<b>${esc(n.title)}</b><small>${esc(n.body||'')}</small>`;
        document.body.appendChild(t);
        requestAnimationFrame(() => t.classList.add('show'));
        t.onclick = () => go(n);
        setTimeout(() => {
          t.classList.remove('show');
          setTimeout(() => t.remove(), 300)
        }, 7000)
      }

      function render(rows) {
        list.innerHTML = '';
        if (!rows.length) {
          list.innerHTML = '<div class="ida-notif-empty">No notifications yet.</div>';
          return
        }
        rows.forEach(n => {
          const b = document.createElement('button');
          b.type = 'button';
          b.className = 'ida-notif-item' + (!Number(n.is_read) ? ' unread' : '');
          b.innerHTML = `<strong>${esc(n.title)}</strong><span>${esc(n.body||'')} · ${esc(n.created_at||'')}</span>`;
          b.onclick = () => {
            if (!Number(n.is_read)) markRead(n.id);
            go(n)
          };
          list.appendChild(b)
        })
      }
      async function markRead(id) {
        const fd = new FormData();
        fd.set('action', 'read');
        fd.set('id', id);
        fetch(api, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'X-CSRF-Token': csrf
          },
          body: fd
        }).catch(() => {})
      }
      async function poll() {
        if (busy || document.hidden) return;
        busy = true;
        try {
          const r = await fetch(api, {
            credentials: 'same-origin',
            headers: {
              Accept: 'application/json'
            }
          });
          if (r.status === 401) {
            bell.hidden = true;
            panel.hidden = true;
            return
          }
          if (!r.ok) return;
          const d = await r.json();
          if (!d.success) return;
          csrf = d.csrf_token || csrf;
          count.textContent = d.unread > 99 ? '99+' : String(d.unread || 0);
          count.hidden = Number(d.unread || 0) === 0;
          const rows = Array.isArray(d.notifications) ? d.notifications : [];
          render(rows);
          if (baseline) {
            lastIds = new Set(rows.map(x => String(x.id)));
            baseline = false
          } else {
            rows.slice().reverse().forEach(n => {
              const id = String(n.id);
              if (!lastIds.has(id)) {
                lastIds.add(id);
                toast(n)
              }
            });
            if (lastIds.size > 100) lastIds = new Set(rows.map(x => String(x.id)))
          }
        } catch (_) {} finally {
          busy = false
        }
      }
      bell.onclick = () => panel.classList.toggle('open');
      panel.querySelector('.ida-notif-read').onclick = () => {
        const fd = new FormData();
        fd.set('action', 'read_all');
        fetch(api, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'X-CSRF-Token': csrf
          },
          body: fd
        }).then(poll)
      };
      document.addEventListener('click', e => {
        if (!panel.contains(e.target) && !bell.contains(e.target)) panel.classList.remove('open')
      });
      poll();
      setInterval(poll, 15000);
      document.addEventListener('visibilitychange', () => {
        if (!document.hidden) poll()
      });
      window.IslaAdminNotifications = {
        refresh: poll
      };
    })();


    (() => {
      'use strict';

      const sidebar = document.getElementById('adminSidebar');
      const toggle = document.querySelector('.sidebar-toggle');
      const backdrop = document.querySelector('.sidebar-backdrop');

      if (!sidebar || !toggle || !backdrop) {
        return;
      }

      // Keep the unread-message badge consistent across every admin page.
      function refreshAdminMessageBadge() {
        fetch('../../api/contact.php?action=list_threads', {
            credentials: 'same-origin',
            headers: {
              Accept: 'application/json'
            }
          })
          .then(response => response.json())
          .then(result => {
            if (!result || !result.success || !Array.isArray(result.threads)) return;
            const unread = result.threads.reduce((total, thread) =>
              total + (thread.status === 'archived' ? 0 : Number(thread.unread_count || 0)), 0);
            document.querySelectorAll('.message-badge').forEach(badge => {
              badge.textContent = unread > 99 ? '99+' : String(unread);
              badge.hidden = unread < 1;
            });
          })
          .catch(() => {});
      }

      refreshAdminMessageBadge();

      // Refresh when returning to the tab and when the message nav is used.
      document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refreshAdminMessageBadge();
      });

      document.querySelectorAll('.sidebar-menu a[href*="Message.php"]').forEach(link => {
        link.addEventListener('click', refreshAdminMessageBadge);
      });

      window.setInterval(() => {
        if (!document.hidden) refreshAdminMessageBadge();
      }, 30000);

      const mobileBreakpoint = 1023.98;

      const isMobile = () => {
        return window.innerWidth <= mobileBreakpoint;
      };

      const setOpen = open => {
        const shouldOpen = Boolean(open) && isMobile();

        document.body.classList.toggle(
          'sidebar-open',
          shouldOpen
        );

        document.body.style.overflow = shouldOpen ? 'hidden' : '';

        toggle.setAttribute(
          'aria-expanded',
          String(shouldOpen)
        );

        toggle.setAttribute(
          'aria-label',
          shouldOpen ?
          'Close admin navigation' :
          'Open admin navigation'
        );

        backdrop.hidden = !shouldOpen;
      };

      toggle.addEventListener('click', () => {
        const currentlyOpen =
          toggle.getAttribute('aria-expanded') === 'true';

        setOpen(!currentlyOpen);
      });

      backdrop.addEventListener('click', () => {
        setOpen(false);
      });

      sidebar.addEventListener('click', event => {
        const link = event.target.closest('a');

        if (link) {
          setOpen(false);
        }
      });

      document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
          setOpen(false);
        }
      });

      window.addEventListener('resize', () => {
        if (!isMobile()) {
          setOpen(false);
        }
      });

      // Initial state.
      setOpen(false);
    })();

    /* ============================================================
       MERGED: Isla_Motion.js — scroll choreography and micro-interactions
       ============================================================ */
    /* Isla De Amor — scroll choreography and micro-interactions */
    (() => {
      'use strict';
      if (window.__idaMotionReady) return;
      window.__idaMotionReady = true;
      const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

      // Electric logo glow: activate only while the original logo is in view.
      // CSS provides the animation; this observer pauses off-screen logos and
      // respects reduced-motion and tab visibility without touching navigation.
      const electricLogos = [...document.querySelectorAll(
        '[data-electric-logo], [data-electric-logo-lockup], [data-electric-logo-text]'
      )];
      if (electricLogos.length && !reduced) {
        const setLogoMotion = (element, active) => {
          element.classList.toggle('ida-electric-ready', active && !document.hidden);
        };
        if ('IntersectionObserver' in window) {
          const logoObserver = new IntersectionObserver(entries => {
            entries.forEach(entry => setLogoMotion(entry.target, entry.isIntersecting));
          }, {
            threshold: 0.08
          });
          electricLogos.forEach(element => logoObserver.observe(element));
          document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
              electricLogos.forEach(element => element.classList.remove('ida-electric-ready'));
              return;
            }
            electricLogos.forEach(element => {
              const rect = element.getBoundingClientRect();
              setLogoMotion(element, rect.bottom > 0 && rect.top < window.innerHeight);
            });
          }, {
            passive: true
          });
        } else {
          electricLogos.forEach(element => setLogoMotion(element, true));
        }
      }

      const progress = document.createElement('div');
      progress.className = 'ida-scroll-progress';
      progress.setAttribute('aria-hidden', 'true');
      document.body.appendChild(progress);

      const updateProgress = () => {
        const max = document.documentElement.scrollHeight - window.innerHeight;
        const ratio = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
        progress.style.width = `${ratio * 100}%`;
      };
      window.addEventListener('scroll', updateProgress, {
        passive: true
      });
      window.addEventListener('resize', updateProgress, {
        passive: true
      });
      updateProgress();

      const revealSelectors = [
        'main > section', '.service-section', '.section-heading', '.card',
        '.package-card', '.stat-card', '.extra-service-card', '.benefit-item',
        '.contact-grid > *', '.contact-intro', '.map-section', '.contact-cta',
        '.footer-container > *', '.details-card', '.details-hero .hero-content',
        '.admin-card', '.dashboard-card', '.message-card', '.service-item',
        '.booking-card', '.gallery-item', '.table-responsive', '.page-header'
      ].join(',');
      const candidates = [...document.querySelectorAll(revealSelectors)]
        .filter(el => !el.closest('.ida-no-reveal') && !el.classList.contains('ida-reveal'));
      candidates.forEach((el, i) => {
        el.classList.add('ida-reveal');
        if (el.matches('.contact-grid > :first-child, .footer-container > :nth-child(odd)')) el.classList.add('ida-reveal-left');
        else if (el.matches('.contact-grid > :last-child, .footer-container > :nth-child(even)')) el.classList.add('ida-reveal-right');
        else if (el.matches('.card, .package-card, .stat-card, .admin-card')) el.classList.add('ida-reveal-scale');
        el.style.setProperty('--ida-reveal-delay', `${Math.min(i % 5, 4) * 65}ms`);
      });

      if (reduced || !('IntersectionObserver' in window)) {
        candidates.forEach(el => el.classList.add('ida-visible'));
      } else {
        const observer = new IntersectionObserver(entries => {
          entries.forEach(entry => {
            if (entry.isIntersecting) {
              entry.target.classList.add('ida-visible');
              observer.unobserve(entry.target);
            }
          });
        }, {
          threshold: 0.12,
          rootMargin: '0px 0px -45px 0px'
        });
        candidates.forEach(el => observer.observe(el));
      }

      // Reveal content inserted later by filters, search, or admin-side rendering.
      if ('MutationObserver' in window && !reduced) {
        const liveObserver = new MutationObserver(records => {
          records.forEach(record => record.addedNodes.forEach(node => {
            if (!(node instanceof HTMLElement)) return;
            const targets = [];
            if (node.matches?.(revealSelectors)) targets.push(node);
            targets.push(...(node.querySelectorAll?.(revealSelectors) || []));
            targets.forEach(el => {
              if (el.classList.contains('ida-reveal')) return;
              el.classList.add('ida-reveal');
              el.style.setProperty('--ida-reveal-delay', '0ms');
              requestAnimationFrame(() => el.classList.add('ida-visible'));
            });
          }));
        });
        liveObserver.observe(document.body, {
          childList: true,
          subtree: true
        });
      }

      document.querySelectorAll('a[href^="#"]').forEach(link => {
        link.addEventListener('click', event => {
          const id = link.getAttribute('href');
          if (!id || id === '#') return;
          const target = document.querySelector(id);
          if (!target) return;
          event.preventDefault();
          target.scrollIntoView({
            behavior: reduced ? 'auto' : 'smooth',
            block: 'start'
          });
          if (history.replaceState) history.replaceState(null, '', id);
        });
      });

      document.querySelectorAll('.back-to-top, #backToTop').forEach(button => {
        button.addEventListener('click', () => window.scrollTo({
          top: 0,
          behavior: reduced ? 'auto' : 'smooth'
        }));
      });
    })();
    /* Isla De Amor — smooth theme switch motion. Kept inside existing page JS. */
    (function() {
      if (window.__idaSmoothThemeMotionInstalled) return;
      window.__idaSmoothThemeMotionInstalled = true;
      var timer = 0;
      document.addEventListener('click', function(event) {
        var toggle = event.target && event.target.closest && event.target.closest('#themeToggle, #pageThemeToggle, #guestThemeToggle, .theme-toggle, [data-theme-toggle]');
        if (!toggle) return;
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        document.body.classList.add('theme-transitioning');
        if (timer) window.clearTimeout(timer);
        timer = window.setTimeout(function() {
          document.body.classList.remove('theme-transitioning');
          timer = 0;
        }, 760);
      }, true);
      window.addEventListener('storage', function(event) {
        if (event.key !== 'islaTheme' && event.key !== 'adminTheme') return;
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        document.body.classList.add('theme-transitioning');
        if (timer) window.clearTimeout(timer);
        timer = window.setTimeout(function() {
          document.body.classList.remove('theme-transitioning');
          timer = 0;
        }, 760);
      });
    })();


    /* Shared admin theme controller + animated ocean topography for every admin page.
       One delegated click handler prevents pages from toggling the theme twice. */
    (function() {
      'use strict';
      if (window.__islaAdminSharedVisuals) return;
      window.__islaAdminSharedVisuals = true;
      const body = document.body,
        key = 'adminTheme';
      const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

      function getButton() {
        return document.querySelector('.admin-page-header .theme-toggle, .logout-theme-toggle');
      }

      function applyTheme() {
        const dark = localStorage.getItem(key) === 'dark';
        body.classList.toggle('dark-mode', dark);
        body.classList.toggle('light-mode', !dark);
        const btn = getButton();
        if (btn) {
          btn.innerHTML = '<i class="fa-solid ' + (dark ? 'fa-sun' : 'fa-moon') + '" aria-hidden="true"></i><span>' + (dark ? 'Light mode' : 'Dark mode') + '</span>';
          btn.setAttribute('aria-pressed', String(dark));
          btn.setAttribute('title', dark ? 'Switch to light mode' : 'Switch to dark mode');
        }
      }

      function ensureToggle() {
        const header = document.querySelector('.admin-page-header');
        if (!header) return;
        const existing = header.querySelectorAll('.theme-toggle');
        existing.forEach((btn, index) => {
          if (index > 0) btn.remove();
        });
        if (header.querySelector('.theme-toggle')) return;
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'theme-toggle';
        btn.setAttribute('aria-label', 'Toggle light and dark mode');
        header.appendChild(btn);
      }
      ensureToggle();
      applyTheme();
      document.addEventListener('click', function(event) {
        const btn = event.target.closest('.admin-page-header .theme-toggle, .logout-theme-toggle');
        if (!btn) return;
        localStorage.setItem(key, body.classList.contains('dark-mode') ? 'light' : 'dark');
        applyTheme();
        window.dispatchEvent(new Event('admin:themechange'));
      });
      window.addEventListener('storage', event => {
        if (event.key === key) applyTheme();
      });
      window.addEventListener('admin:themechange', applyTheme);
      const canvas = document.createElement('canvas');
      canvas.className = 'admin-topography-bg';
      canvas.setAttribute('aria-hidden', 'true');
      canvas.id = 'admin-topography-bg';
      body.prepend(canvas);
      const ctx = canvas.getContext('2d', {
        alpha: true
      });
      if (!ctx) return;
      let w = 0,
        h = 0,
        raf = 0,
        t = 0,
        last = 0,
        visible = !document.hidden;

      function resize() {
        const d = Math.min(window.devicePixelRatio || 1, 1.5);
        w = innerWidth;
        h = innerHeight;
        canvas.width = Math.round(w * d);
        canvas.height = Math.round(h * d);
        canvas.style.width = w + 'px';
        canvas.style.height = h + 'px';
        ctx.setTransform(d, 0, 0, d, 0, 0);
      }

      function draw(now) {
        raf = 0;
        if (!visible) return;
        if (!reduced && now - last < 45) {
          raf = requestAnimationFrame(draw);
          return;
        }
        last = now;
        t += reduced ? 0 : .006;
        ctx.clearRect(0, 0, w, h);
        const dark = body.classList.contains('dark-mode');
        const line = dark ? '101,184,203' : '199,166,120',
          accent = dark ? '101,184,203' : '184,92,120';
        const spacing = Math.max(32, Math.min(46, w / 28));
        for (let k = -5; k < Math.ceil(h / spacing) + 6; k++) {
          ctx.beginPath();
          for (let x = -20; x <= w + 20; x += 8) {
            const y = k * spacing + Math.sin(x * .006 + t * 1.7 + k * .45) * 22 + Math.cos(x * .003 - t + k * .2) * 13;
            if (x === -20) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
          }
          ctx.strokeStyle = 'rgba(' + (k % 4 === 0 ? accent : line) + ',' + (dark ? .20 : .17) + ')';
          ctx.lineWidth = k % 4 === 0 ? 1.2 : .8;
          ctx.stroke();
        }
        if (!reduced) raf = requestAnimationFrame(draw);
      }

      function wake() {
        if (!raf && visible) raf = requestAnimationFrame(draw);
      }
      resize();
      wake();
      window.addEventListener('resize', () => {
        resize();
        wake();
      }, {
        passive: true
      });
      window.addEventListener('admin:themechange', () => {
        if (!reduced) {
          t += .2;
          wake();
        }
      });
      window.addEventListener('storage', e => {
        if (e.key === key) wake();
      });
      document.addEventListener('visibilitychange', () => {
        visible = !document.hidden;
        if (visible) wake();
        else if (raf) {
          cancelAnimationFrame(raf);
          raf = 0;
        }
      });
    })();
  </script>
</body>

</html>