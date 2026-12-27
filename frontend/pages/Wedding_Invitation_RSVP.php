<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/session.php';

$manageInvitationResponses = (string)($_GET['manage'] ?? '') === '1';
$rsvpUserId = filter_var(
    $_SESSION['user']['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
if ($manageInvitationResponses && ($rsvpUserId === false || $rsvpUserId === null)) {
    header('Location: Login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fffaf7">
    <title>Wedding RSVP | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../api/theme.css.php">
    <link rel="stylesheet" href="../css/Wedding_Invitation_RSVP.css?v=20261223-responsive-animated">
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
</head>
<body class="light-mode invitation-rsvp-page <?= $manageInvitationResponses ? 'rsvp-manager-view' : 'rsvp-guest-view' ?>"
      data-rsvp-mode="<?= $manageInvitationResponses ? 'manage' : 'guest' ?>"
      data-theme-user-id="<?= (int)($rsvpUserId === false || $rsvpUserId === null ? 0 : $rsvpUserId) ?>">
    <header class="rsvp-topbar">
        <a class="rsvp-brand" href="Wedding_Invitation.php">
            <img src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>" alt="">
            <span><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?><small>Wedding invitation</small></span>
        </a>
        <div class="rsvp-topbar-actions">
            <a id="backToInvitation" class="rsvp-nav-link" href="Wedding_Invitation.php" hidden>
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to invitation
            </a>
            <a id="editInvitation" class="rsvp-nav-link" href="Wedding_Invitation.php" hidden>
                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit invitation
            </a>
            <button type="button" class="rsvp-theme-toggle" id="rsvpThemeToggle" aria-label="Switch to dark mode" aria-pressed="false">
                <i class="fa-regular fa-moon" aria-hidden="true"></i>
            </button>
        </div>
    </header>

    <main class="rsvp-main">
        <section class="rsvp-page-heading">
            <span class="rsvp-eyebrow">A celebration to remember</span>
            <h1 id="rsvpPageHeading">Wedding RSVP</h1>
            <p id="rsvpPageSubheading">Your response will be sent directly to the couple.</p>
        </section>

        <p id="rsvpPageStatus" class="rsvp-page-status" role="status" aria-live="polite" hidden></p>

        <section id="guestRSVPPanel" class="rsvp-panel" hidden>
            <div class="rsvp-panel-heading">
                <span class="rsvp-icon" aria-hidden="true"><i class="fa-regular fa-envelope"></i></span>
                <div>
                    <span class="rsvp-eyebrow">Your presence means everything</span>
                    <h2>Will you join us?</h2>
                    <p id="guestCoupleNames" class="rsvp-muted"></p>
                </div>
            </div>
            <p class="rsvp-intro">Kindly let us know if you can celebrate this special day with us. If you have already replied, submit again using the same email to update your response.</p>

            <form id="guestRSVPForm" novalidate>
                <label for="guestName">Full name</label>
                <input id="guestName" name="name" class="form-control" maxlength="150" autocomplete="name" required>

                <label for="guestEmail">Email address</label>
                <input id="guestEmail" name="email" type="email" class="form-control" maxlength="190" autocomplete="email" required>

                <label for="guestAttendance">Your response</label>
                <select id="guestAttendance" name="attendance" class="form-select" required>
                    <option value="">Select your response</option>
                    <option value="accepted">Joyfully accept</option>
                    <option value="declined">Regretfully decline</option>
                    <option value="maybe">Maybe</option>
                </select>

                <label for="guestCount">Number of guests, including you</label>
                <select id="guestCount" name="guests" class="form-select" required>
                    <option value="1">1 guest</option>
                    <option value="2">2 guests</option>
                    <option value="3">3 guests</option>
                    <option value="4">4 guests</option>
                    <option value="5">5 guests</option>
                </select>

                <label for="guestReplyMessage">Message for the couple <span>(optional)</span></label>
                <textarea id="guestReplyMessage" name="message" class="form-control" rows="4" maxlength="1000"></textarea>

                <button type="submit" class="rsvp-submit-btn" id="submitRSVP">
                    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Send my response
                </button>
                <p id="guestRSVPStatus" class="rsvp-inline-status" role="status" aria-live="polite"></p>
            </form>
        </section>

        <section id="organizerRSVPPanel" class="rsvp-panel rsvp-manager-panel" hidden>
            <div class="rsvp-manager-heading">
                <div>
                    <span class="rsvp-eyebrow">Wedding guest management</span>
                    <h2>Guest responses</h2>
                    <p id="managerInvitationSummary" class="rsvp-muted">Responses are saved to your invitation.</p>
                </div>
                <button type="button" id="exportRSVPs" class="rsvp-export-btn">
                    <i class="fa-solid fa-file-csv" aria-hidden="true"></i> Export CSV
                </button>
            </div>

            <div class="rsvp-stats" aria-label="RSVP response totals">
                <article class="rsvp-stat"><span>Accepted</span><strong id="acceptedCount">0</strong></article>
                <article class="rsvp-stat"><span>Declined</span><strong id="declinedCount">0</strong></article>
                <article class="rsvp-stat"><span>Maybe</span><strong id="maybeCount">0</strong></article>
                <article class="rsvp-stat"><span>Total replies</span><strong id="totalRSVPCount">0</strong></article>
            </div>

            <div class="rsvp-table-scroll">
                <table class="rsvp-table">
                    <thead>
                        <tr>
                            <th scope="col">Guest</th>
                            <th scope="col">Email</th>
                            <th scope="col">Response</th>
                            <th scope="col">Guests</th>
                            <th scope="col">Message</th>
                            <th scope="col">Date received</th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody id="organizerRSVPBody">
                        <tr><td colspan="7" class="rsvp-empty-cell">Loading responses…</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <footer class="rsvp-footer">Made with love by <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></footer>

    <script src="../js/delete-confirm.js?v=20261205-site-dialogs"></script>
    <script src="../js/Wedding_Invitation_RSVP.js?v=20261221"></script>
</body>
</html>
