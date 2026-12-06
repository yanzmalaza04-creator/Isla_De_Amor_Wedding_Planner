<?php

declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/app.php';
$siteName = htmlspecialchars(app_site_name(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <?php app_public_meta('Booking Terms & Privacy Policy', 'Read our reservation, cancellation, payment and refund terms and how we use your information.', 'frontend/pages/Booking_Information.php'); ?>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <style>
        /* Enlarge the established desktop layout on high-resolution displays. */
        @supports (zoom: 1) {
          @media screen and (min-width: 2560px) { html { zoom: 1.5; } }
          @media screen and (min-width: 3400px) { html { zoom: 2; } }
        }

        :root { color-scheme: light dark; font-family: system-ui, sans-serif; background: #fffaf7; color: #34272d; }
        * { box-sizing: border-box; }
        body { margin: 0; line-height: 1.65; }
        header { background: #4d2838; color: #fffaf7; padding: 2.5rem 1.25rem; }
        .wrap { width: min(100%, 50rem); margin: auto; }
        header a { color: #fffaf7; }
        .eyebrow { text-transform: uppercase; letter-spacing: .15em; font-size: .8rem; }
        h1, h2 { font-family: Georgia, serif; line-height: 1.25; }
        h1 { font-size: clamp(2rem, 5vw, 3.2rem); margin: .5rem 0; }
        h2 { font-size: 1.5rem; color: #713d53; }
        main { padding: 2rem 1.25rem 4rem; }
        section { background: white; border: 1px solid #ebdce1; border-radius: 1rem; padding: 1.25rem 1.5rem; margin-bottom: 1rem; }
        a { color: #8d345b; text-underline-offset: .2em; }
        :focus-visible { outline: 3px solid #bd527b; outline-offset: 3px; }
        li + li { margin-top: .45rem; }
        @media (prefers-color-scheme: dark) {
            :root { background: #19151a; color: #f3eaf0; }
            header { background: #3e2432; }
            section { background: #292129; border-color: #58434f; }
            h2 { color: #f5c6d8; }
            a { color: #f3bad0; }
        }
    </style>
</head>
<body>
<header>
    <div class="wrap">
        <a href="Services.php">&larr; Explore services</a>
        <p class="eyebrow"><?= $siteName ?> Wedding Planner</p>
        <h1>Booking &amp; privacy information</h1>
        <p>Helpful information before and after making a reservation.</p>
    </div>
</header>
<main class="wrap">
    <section aria-labelledby="booking-title">
        <h2 id="booking-title">Booking terms and cancellation</h2>
        <p>Please give accurate contact details, review the date, inclusions and extras before submitting, and contact the team promptly about any changes. Keep your booking and payment references private.</p>
        <ul>
            <li>A booking request is pending until the administrator approves or rejects it. Pending and approved bookings reserve the wedding date.</li>
            <li>You can cancel your own pending or approved booking from My Bookings. Once cancelled, the date may become available for another reservation.</li>
            <li>For help with another booking status, <a href="Contact_Us.php">contact our team</a>.</li>
        </ul>
    </section>
    <section aria-labelledby="payments-title">
        <h2 id="payments-title">Payments and refunds</h2>
        <p>Choosing a payment method on this website does not make an online payment. The team records and verifies payments separately.</p>
        <p>Cancelling a booking does not automatically return any payment. To request a refund, <a href="Contact_Us.php">contact our team</a> and provide your booking reference and payment details. The team will verify your payment and process any refund manually.</p>
        <ul>
            <li>If you cancel, the refund is the verified amount paid, less any actual non-refundable costs for your booking that were explained and agreed in advance. Deductions from the refund cannot exceed the amount paid. The team will provide a breakdown of any deductions.</li>
            <li>If our team rejects or cancels your booking, the verified amount paid will be refunded in full.</li>
            <li>We aim to respond to a refund request within 5 working days and complete an agreed refund within 14 working days after verification and agreement on the refund amount. Working days exclude weekends and public holidays.</li>
        </ul>
    </section>
    <section aria-labelledby="privacy-title">
        <h2 id="privacy-title">Privacy policy</h2>
        <p>When you use the website, the information you provide can include your name and contact details, booking and payment details, messages, and invitation or RSVP information. The team uses these records to manage accounts, reservations, payments and inquiries.</p>
        <p>The website uses a session cookie for sign-in and can save preferences on your device. If optional statistics are enabled, you can accept or reject them and change your choice under Privacy settings. Only daily event counts are stored. Information may also be stored in backups. When you publish an invitation, anyone with its link can view the invitation details.</p>
        <p>Account and booking records are stored in the site database. Passwords are stored as hashes. Authorized team members review the records needed for their work. Our email provider processes messages for confirmations, reminders and password resets. External font and design providers receive connection information when your browser loads their resources.</p>
        <p>To ask for access, correction or deletion of your information, or for details about retention, please <a href="Contact_Us.php">contact our team</a>.</p>
    </section>
</main>
</body>
</html>
