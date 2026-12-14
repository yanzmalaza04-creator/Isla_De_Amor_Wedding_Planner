<?php

/**
 * ============================================================
 * ISLA DE AMOR Ã¢â‚¬â€ INITIAL ADMIN ACCOUNT SETUP
 * File: ADMIN/pages/create_admin.php
 * Database: isla_de_amor
 * Table: admin_users
 * ============================================================
 */

require_once dirname(__DIR__, 2) . '/config/admin.php';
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


<link rel="stylesheet" href="../css/admin-login.css">
<link rel="stylesheet" href="../css/delete-confirm.css?v=20261210-unified-delete-confirm">
<link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
<script src="../js/delete-confirm.js?v=20261210-shared-confirm-focus-fallback"></script>
</head>

<body class="admin-setup-page">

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


    <script src="../js/admin-login.js?v=20261210-badge-order"></script>
</body>

</html>
