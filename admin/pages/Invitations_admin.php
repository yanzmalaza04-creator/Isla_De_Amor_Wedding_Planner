<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/admin.php';
$admin = admin_require_login();
header('Location: Home_admin.php', true, 303);
exit;

require_once dirname(__DIR__, 2) . '/api/database.php';
try {
  $pdo = islaDatabase();
  $stmt = $pdo->query("SELECT i.id, i.bride_name, i.groom_name, i.wedding_date, i.venue_name, i.is_published, i.created_at, u.full_name AS customer_name, u.email AS customer_email, COUNT(r.id) AS rsvp_count FROM invitations i LEFT JOIN users u ON u.id=i.user_id LEFT JOIN invitation_rsvps r ON r.invitation_id=i.id GROUP BY i.id ORDER BY i.created_at DESC");
  $invitations = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $rsvpStmt = $pdo->query("SELECT r.id, r.guest_name, r.guest_email, r.attendance, r.guest_count, r.message, r.created_at, i.bride_name, i.groom_name FROM invitation_rsvps r INNER JOIN invitations i ON i.id=r.invitation_id ORDER BY r.created_at DESC");
  $rsvps = $rsvpStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
  error_log('Admin invitations page: ' . $e->getMessage());
  http_response_code(500);
  exit('Unable to load invitations. Check the database connection and schema.');
}
function h(mixed $value): string
{
  return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Wedding Invitations | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/invitations.css">
    <link rel="stylesheet" href="../css/notifications.css?v=20261210-shared-sidebar-counts">
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
<link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
</head>

<body class="admin-page">
  <main class="wrap">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
      <div>
        <p class="muted mb-1"><?= h(mb_strtoupper(app_site_name(), 'UTF-8')) ?> &middot; ADMIN PANEL</p>
        <h1 class="h2 mb-0">Wedding Invitations</h1>
        <div class="muted">Signed in as <?= h($admin['full_name'] ?? 'Administrator') ?></div>
      </div><a class="btn btn-outline-secondary" href="Home_admin.php">Back to Dashboard</a>
    </div>
    <section class="panel">
      <h2 class="h4">Customer Invitations</h2>
      <p class="muted">Published status and RSVP totals from the database.</p>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th>Couple</th>
              <th>Customer</th>
              <th>Wedding date</th>
              <th>Venue</th>
              <th>RSVPs</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$invitations): ?><tr>
                <td colspan="6" class="text-center muted py-4">No invitations found.</td>
              </tr><?php else: foreach ($invitations as $item): ?><tr>
                  <td><?= h($item['bride_name']) ?> &amp; <?= h($item['groom_name']) ?></td>
                  <td><?= h($item['customer_name'] ?: 'Account unavailable') ?><br><small class="muted"><?= h($item['customer_email'] ?? '') ?></small></td>
                  <td><?= h($item['wedding_date']) ?></td>
                  <td><?= h($item['venue_name']) ?></td>
                  <td><?= (int)$item['rsvp_count'] ?></td>
                  <td><span class="badge <?= (int)$item['is_published'] ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= (int)$item['is_published'] ? 'Published' : 'Draft' ?></span></td>
                </tr><?php endforeach;
                  endif; ?></tbody>
        </table>
      </div>
    </section>
    <section class="panel">
      <h2 class="h4">Guest RSVP Responses</h2>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th>Couple</th>
              <th>Guest</th>
              <th>Email</th>
              <th>Attendance</th>
              <th>Guests</th>
              <th>Message</th>
              <th>Submitted</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$rsvps): ?><tr>
                <td colspan="7" class="text-center muted py-4">No RSVP responses yet.</td>
              </tr><?php else: foreach ($rsvps as $r): ?><tr>
                  <td><?= h($r['bride_name']) ?> &amp; <?= h($r['groom_name']) ?></td>
                  <td><?= h($r['guest_name']) ?></td>
                  <td><?= h($r['guest_email']) ?></td>
                  <td><?= h(ucfirst($r['attendance'])) ?></td>
                  <td><?= (int)$r['guest_count'] ?></td>
                  <td><?= h($r['message']) ?></td>
                  <td><?= h($r['created_at']) ?></td>
                </tr><?php endforeach;
                  endif; ?></tbody>
        </table>
      </div>
    </section>
  </main>
    <script src="../js/delete-confirm.js?v=20261210-shared-confirm-focus-fallback"></script>
    <script src="../js/notifications.js?v=20261210-a11y-stack"></script>
    <script src="../js/invitations.js?v=20261210-shared-delete-confirm"></script>
</body>

</html>
