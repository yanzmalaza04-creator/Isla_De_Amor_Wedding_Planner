<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/session.php';
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
    <title>Reset Password | Isla De Amor</title>
    <link rel="stylesheet" href="../css/Reset_Password.css?v=20261206-tv">
    <script src="../js/Reset_Password.js?v=20261204" defer></script>
</head>
<body>
    <main class="reset-card">
        <p class="eyebrow">ISLA DE AMOR</p>
        <h1>Choose a new password</h1>
        <p>Enter a new password for your customer account.</p>
        <p id="resetMessage" role="status" aria-live="polite"></p>
        <form id="resetForm">
            <label for="newPassword">New password</label>
            <input id="newPassword" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
            <label for="confirmPassword">Confirm password</label>
            <input id="confirmPassword" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
            <button type="submit">Reset password</button>
        </form>
        <a href="Login.php">Back to login</a>
    </main>
</body>
</html>
