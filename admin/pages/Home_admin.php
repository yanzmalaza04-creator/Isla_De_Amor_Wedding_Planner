<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/admin.php';
$adminSession = admin_require_login();

// ============================================================
// 2. DATABASE CONNECTION
// ============================================================

require_once dirname(__DIR__, 2) . '/api/database.php';

try {
    $pdo = islaDatabase();
} catch (Throwable $error) {
    error_log('[ISLA ADMIN DASHBOARD DB] ' . $error->getMessage());

    http_response_code(500);
    exit('Database connection failed. Please try again later.');
}

// ============================================================
// 3. ADMIN AUTHENTICATION
// ============================================================

$adminId = (int)$adminSession['id'];

// ============================================================
// 4. VERIFY ADMIN ACCOUNT FROM DATABASE
// ============================================================

try {
    $adminStmt = $pdo->prepare(
        'SELECT
            id,
            full_name,
            email,
            role,
            status
         FROM admin_users
         WHERE id = :id
         LIMIT 1'
    );

    $adminStmt->execute([
        ':id' => $adminId,
    ]);

    $admin = $adminStmt->fetch(PDO::FETCH_ASSOC);

    if (
        !$admin ||
        $admin['status'] !== 'active' ||
        !in_array(
            $admin['role'],
            ['owner', 'admin'],
            true
        )
    ) {
        unset($_SESSION['admin']);

        session_regenerate_id(true);

        header('Location: Admin_Login.php?access=denied');
        exit;
    }

} catch (Throwable $error) {
    error_log('[ISLA ADMIN AUTH] ' . $error->getMessage());

    http_response_code(500);
    exit('Unable to verify administrator account.');
}

// ============================================================
// 5. REFRESH ADMIN SESSION
// ============================================================

$adminId = (int)$admin['id'];
$adminName = (string)$admin['full_name'];
$adminEmail = (string)$admin['email'];
$adminRole = (string)$admin['role'];

$_SESSION['admin']['id'] = $adminId;
$_SESSION['admin']['full_name'] = $adminName;
$_SESSION['admin']['email'] = $adminEmail;
$_SESSION['admin']['role'] = $adminRole;

// ============================================================
// 6. ADMIN INITIAL
// ============================================================

$adminInitial = strtoupper(
    substr(trim($adminName), 0, 1)
);

if ($adminInitial === '') {
    $adminInitial = 'A';
}

// ============================================================
// 7. CSRF TOKEN
// ============================================================

if (
    empty($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token'])
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

// ============================================================
// 8. HTML ESCAPE HELPER
// ============================================================

function adminHtml(mixed $value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <!-- BASIC META -->
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="theme-color"
        content="#fffaf7"
    >

    <meta
        name="description"
        content="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Wedding Planner Administration Dashboard."
    >

    <!-- CSRF SECURITY TOKEN -->
    <meta
        name="csrf-token"
        content="<?= adminHtml($csrfToken) ?>"
    >

    <title>Dashboard | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Admin</title>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">

    <!-- ADMIN DASHBOARD CONFIGURATION -->
    <script>
        window.ADMIN_DASHBOARD = {
            apiUrl: '../../api/admin_dashboard.php',

            csrfToken: <?= json_encode(
                $csrfToken,
                JSON_HEX_TAG |
                JSON_HEX_APOS |
                JSON_HEX_AMP |
                JSON_HEX_QUOT
            ) ?>
        };
    </script>

    <!-- GOOGLE FONTS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    

    <!-- BOOTSTRAP 5 -->
    

    <!-- FONT AWESOME -->
    

    <!-- ADMIN DASHBOARD CSS -->
    


    
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/dashboard.css?v=20261205-dashboard-fixes">
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
    <script src="../js/delete-confirm.js?v=20261205-site-dialogs"></script>
</head>

    

<body class="admin-page">

<div class="admin-container">

    <!-- ==================================================
         SIDEBAR
    =================================================== -->

    <?php
$currentAdminPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$isAdminPage = static fn(string $page): bool => $currentAdminPage === $page;
?>
<button class="sidebar-toggle" type="button" aria-controls="adminSidebar" aria-expanded="false" aria-label="Open admin navigation">
    <i class="fa-solid fa-bars" aria-hidden="true"></i>
</button>
<button class="sidebar-backdrop" type="button" aria-label="Close admin navigation" hidden></button>
<aside class="sidebar" id="adminSidebar" aria-label="Admin navigation">
    <div class="logo-section">
        <a class="brand-lockup" href="Home_admin.php">
            <img src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>" alt="" data-electric-logo="true">
            <span><strong><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></strong><small>WEDDING ADMIN</small></span>
        </a>
    </div>
    <p class="sidebar-label">WORKSPACE</p>
    <nav class="sidebar-menu" aria-label="Workspace">
        <a href="Home_admin.php"<?= $isAdminPage('Home_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-chart-pie" aria-hidden="true"></i> Dashboard<?= $isAdminPage('Home_admin.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Bookings_admin.php"<?= $isAdminPage('Bookings_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-calendar-check" aria-hidden="true"></i> Bookings <span class="sidebar-count" data-sidebar-count="bookings" title="Pending bookings" hidden>0</span><?= $isAdminPage('Bookings_admin.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Calendar.php"<?= $isAdminPage('Calendar.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Booking Calendar<?= $isAdminPage('Calendar.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Customers.php"<?= $isAdminPage('Customers.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-user-group" aria-hidden="true"></i> Customers <span class="sidebar-count" data-sidebar-count="customers" title="Active customers" hidden>0</span><?= $isAdminPage('Customers.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Message.php"<?= $isAdminPage('Message.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-message" aria-hidden="true"></i> Messages <span class="sidebar-count message-badge" data-sidebar-count="messages" title="Unread customer messages" hidden>0</span><?= $isAdminPage('Message.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Services_admin.php"<?= $isAdminPage('Services_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-ring" aria-hidden="true"></i> Services<?= $isAdminPage('Services_admin.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Payments.php"<?= $isAdminPage('Payments.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-credit-card" aria-hidden="true"></i> Payments <span class="sidebar-count" data-sidebar-count="payments" title="Pending payments" hidden>0</span><?= $isAdminPage('Payments.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Gallery.php"<?= $isAdminPage('Gallery.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-images" aria-hidden="true"></i> Gallery<?= $isAdminPage('Gallery.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
    </nav>
    <p class="sidebar-label sidebar-label-bottom">PREFERENCES</p>
    <nav class="sidebar-menu" aria-label="Preferences">
        <a href="../../index.php" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> View customer site</a>
        <a href="Website_Content.php"<?= $isAdminPage('Website_Content.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-palette" aria-hidden="true"></i> Website Content &amp; Theme<?= $isAdminPage('Website_Content.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Settings.php"<?= $isAdminPage('Settings.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-gear" aria-hidden="true"></i> Settings<?= $isAdminPage('Settings.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Backup.php"<?= $isAdminPage('Backup.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-database" aria-hidden="true"></i> Backup &amp; Recovery<?= $isAdminPage('Backup.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Logout.php" class="logout<?= $isAdminPage('Logout.php') ? ' active' : '' ?>"<?= $isAdminPage('Logout.php') ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Log out<?= $isAdminPage('Logout.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
    </nav>
    <div class="sidebar-footer">
        <span class="status-dot" aria-hidden="true"></span>
        <span><strong>Workspace active</strong><small><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> · Siargao</small></span>
    </div>
</aside>
<style>
    .sidebar-count {
        margin-left: auto;
        min-width: 19px;
        padding: 2px 6px;
        border-radius: 20px;
        background: #b97978;
        color: #fff;
        text-align: center;
        font-size: 10px;
        line-height: 1.4;
    }
    .sidebar-count[hidden] { display: none !important; }
    .sidebar-menu a .nav-current { margin-left: 4px; }
    .ida-notif-bell {
        position: fixed; right: 24px; bottom: 24px; z-index: 1080;
        display: grid; place-items: center; width: 56px; height: 56px;
        border: 0; border-radius: 50%; background: linear-gradient(145deg,#c7797d,#a95867);
        color: #fff; box-shadow: 0 12px 30px #67313e38; font-size: 19px;
        transition: transform .2s, box-shadow .2s;
    }
    .ida-notif-bell:hover { transform: translateY(-3px); box-shadow: 0 16px 34px #67313e4a; }
    .ida-notif-bell:focus-visible, .ida-notif-panel button:focus-visible {
        outline: 3px solid #d5a5a2; outline-offset: 3px;
    }
    .ida-notif-count {
        position: absolute; top: -4px; right: -5px; min-width: 20px; height: 20px;
        padding: 0 5px; border: 2px solid #fffaf7; border-radius: 20px;
        background: #8d3045; color: #fff; font: 700 10px/16px 'DM Sans',Arial,sans-serif;
    }
    .ida-notif-panel {
        position: fixed; right: 24px; bottom: 94px; z-index: 1080;
        display: none; width: min(410px,calc(100vw - 28px)); max-height: min(590px,70vh);
        overflow: hidden; border: 1px solid #ead8d2; border-radius: 20px;
        background: #fffdfa; color: #493b39; box-shadow: 0 22px 65px #38242630;
    }
    .ida-notif-panel.is-open { display: flex; flex-direction: column; }
    .ida-notif-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; padding: 19px 20px 15px; }
    .ida-notif-heading h2 { margin: 0; color: #503d3c; font: 600 21px/1.2 'Playfair Display',Georgia,serif; }
    .ida-notif-heading p { margin: 5px 0 0; color: #998681; font-size: 11px; }
    .ida-notif-close { display: grid; place-items: center; width: 34px; height: 34px; border: 1px solid #eee4df; border-radius: 10px; background: #fff; color: #816b67; }
    .ida-notif-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 0 18px 12px; border-bottom: 1px solid #f0e7e2; }
    .ida-notif-tabs { display: flex; gap: 5px; }
    .ida-notif-tab, .ida-notif-read-all { border: 0; border-radius: 9px; background: transparent; color: #8e7772; font: 600 11px 'DM Sans',Arial,sans-serif; }
    .ida-notif-tab { padding: 8px 10px; }
    .ida-notif-tab[aria-pressed="true"] { background: #f7e9e5; color: #87535b; }
    .ida-notif-read-all { padding: 8px 0 8px 8px; color: #a45e68; white-space: nowrap; }
    .ida-notif-read-all:disabled { opacity: .45; cursor: default; }
    .ida-notif-status { min-height: 0; padding: 0 20px; color: #9c7772; font-size: 11px; }
    .ida-notif-status:not(:empty) { padding-top: 10px; }
    .ida-notif-list { flex: 1 1 auto; min-height: 0; overflow-y: auto; padding: 7px 12px 13px; scrollbar-width: thin; }
    .ida-notif-card { display: grid; grid-template-columns: minmax(0,1fr) auto; align-items: start; gap: 8px; margin: 6px 0; padding: 11px; border: 1px solid #f0e6e1; border-radius: 13px; background: #fff; }
    .ida-notif-card.is-unread { border-color: #e7c2c1; background: #fff8f6; }
    .ida-notif-card[data-tone="danger"] { border-left: 3px solid #c85458; }
    .ida-notif-card[data-tone="success"] { border-left: 3px solid #4f9a70; }
    .ida-notif-card[data-tone="message"] { border-left: 3px solid #5486b8; }
    .ida-notif-content { min-width: 0; padding: 0; border: 0; background: transparent; color: inherit; text-align: left; }
    .ida-notif-content strong { display: block; color: #51403e; font-size: 12px; font-weight: 700; }
    .ida-notif-content span { display: block; margin-top: 4px; color: #887b77; font-size: 11px; line-height: 1.45; overflow-wrap: anywhere; }
    .ida-notif-content time { display: block; margin-top: 6px; color: #aa9b96; font-size: 9px; }
    .ida-notif-actions { display: flex; gap: 4px; }
    .ida-notif-action { display: grid; place-items: center; width: 30px; height: 30px; border: 1px solid #f0e8e4; border-radius: 9px; background: #fff; color: #927d77; }
    .ida-notif-action:hover { background: #f8efec; color: #85585c; }
    .ida-notif-action.is-delete:hover { border-color: #e9c2c0; background: #fff0ef; color: #b6383d; }
    .ida-notif-empty { padding: 34px 20px; color: #968681; text-align: center; font-size: 12px; }
    .ida-notif-empty i { display: block; margin-bottom: 10px; color: #c99a94; font-size: 24px; }
    .ida-notif-toast { position: fixed; right: 24px; bottom: 94px; z-index: 1090; width: min(390px,calc(100vw - 28px)); padding: 14px 16px; border: 1px solid #ead8d2; border-left: 4px solid #b97978; border-radius: 14px; background: #fffdfa; color: #493b39; box-shadow: 0 14px 38px #38242625; opacity: 0; transform: translateY(10px); transition: opacity .2s,transform .2s; cursor: pointer; }
    .ida-notif-toast.is-visible { opacity: 1; transform: translateY(0); }
    .ida-notif-toast strong, .ida-notif-toast span { display: block; }
    .ida-notif-toast strong { font-size: 12px; }
    .ida-notif-toast span { margin-top: 4px; color: #887b77; font-size: 11px; }
    .ida-notif-toast[data-tone="danger"] { border-left-color: #c85458; }
    .ida-notif-toast[data-tone="success"] { border-left-color: #4f9a70; }
    .ida-notif-toast[data-tone="message"] { border-left-color: #5486b8; }
    @media (max-width:575px) {
        .ida-notif-bell { right: 16px; bottom: 16px; }
        .ida-notif-panel, .ida-notif-toast { right: 14px; bottom: 84px; }
        .ida-notif-panel { max-height: 72vh; }
    }
</style>
<script>
(() => {
    const badges = [...document.querySelectorAll('[data-sidebar-count]')];
    const api = '../../api/admin_notifications.php';
    let csrf = '';
    let view = 'inbox';
    let polling = false;
    let refreshQueued = false;
    let initialLoad = true;
    let knownIds = new Set();
    let refreshTimer = 0;

    const bell = document.createElement('button');
    bell.type = 'button';
    bell.className = 'ida-notif-bell';
    bell.setAttribute('aria-label', 'Open admin notifications');
    bell.setAttribute('aria-expanded', 'false');
    bell.innerHTML = '<i class="fa-regular fa-bell" aria-hidden="true"></i><span class="ida-notif-count" hidden>0</span>';

    const panel = document.createElement('section');
    panel.className = 'ida-notif-panel';
    panel.setAttribute('aria-label', 'Admin notification center');
    panel.innerHTML = '<header class="ida-notif-heading"><div><h2>Notifications</h2><p>Booking and workspace updates</p></div><button class="ida-notif-close" type="button" aria-label="Close notifications"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></header><div class="ida-notif-toolbar"><div class="ida-notif-tabs"><button type="button" class="ida-notif-tab" data-view="inbox" aria-pressed="true">Inbox</button><button type="button" class="ida-notif-tab" data-view="archived" aria-pressed="false">Archived</button></div><button type="button" class="ida-notif-read-all">Mark all read</button></div><div class="ida-notif-status" role="status" aria-live="polite"></div><div class="ida-notif-list"></div>';
    document.body.append(bell, panel);

    const badgeCount = bell.querySelector('.ida-notif-count');
    const list = panel.querySelector('.ida-notif-list');
    const status = panel.querySelector('.ida-notif-status');
    const readAllButton = panel.querySelector('.ida-notif-read-all');

    function setOpen(open) {
        panel.classList.toggle('is-open', open);
        bell.setAttribute('aria-expanded', String(open));
        if (open) panel.querySelector('.ida-notif-close').focus();
    }

    function toneFor(notification) {
        const text = `${notification.type || ''} ${notification.title || ''} ${notification.body || ''}`.toLowerCase();
        if (/cancel|declin|reject|failed|refund|delet/.test(text)) return 'danger';
        if (/accept|confirm|approv|paid|complete|success/.test(text)) return 'success';
        if (/message|reply|inquiry|contact/.test(text)) return 'message';
        return 'general';
    }

    const unlockAdminNotificationAudio = () => {
        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        if (!AudioContextClass) return;
        try {
            const context = window.__islaWeddingNoticeContext ||
                (window.__islaWeddingNoticeContext = new AudioContextClass());
            if (context.state === 'suspended') context.resume().catch(() => {});
        } catch (_) {}
    };
    window.addEventListener('pointerdown', unlockAdminNotificationAudio, { once: true, passive: true });
    window.addEventListener('keydown', unlockAdminNotificationAudio, { once: true });

    function playAdminNotificationSound() {
        if (!window.IslaWeddingNotificationSound) {
            window.IslaWeddingNotificationSound = function () {
                const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                if (!AudioContextClass) return;
                let context = window.__islaWeddingNoticeContext;
                try {
                    if (!context) {
                        context = window.__islaWeddingNoticeContext = new AudioContextClass();
                        const unlock = () => {
                            if (context.state === 'suspended') context.resume().catch(() => {});
                        };
                        window.addEventListener('pointerdown', unlock, { once: true, passive: true });
                        window.addEventListener('keydown', unlock, { once: true });
                    }
                    const play = () => [784, 988, 1175].forEach((frequency, index) => {
                        const start = context.currentTime + index * 0.12;
                        const oscillator = context.createOscillator();
                        const volume = context.createGain();
                        oscillator.type = 'sine';
                        oscillator.frequency.value = frequency;
                        volume.gain.setValueAtTime(0.0001, start);
                        volume.gain.exponentialRampToValueAtTime(0.045, start + 0.025);
                        volume.gain.exponentialRampToValueAtTime(0.0001, start + 0.28);
                        oscillator.connect(volume);
                        volume.connect(context.destination);
                        oscillator.start(start);
                        oscillator.stop(start + 0.3);
                    });
                    if (context.state === 'running') play();
                    else context.resume().then(play).catch(() => {});
                } catch (_) {}
            };
        }
        window.IslaWeddingNotificationSound();
    }
    function showToast(notification) {
        playAdminNotificationSound();
        const toast = document.createElement('button');
        toast.type = 'button';
        toast.className = 'ida-notif-toast';
        toast.dataset.tone = toneFor(notification);
        const title = document.createElement('strong');
        title.textContent = notification.title || 'New notification';
        const body = document.createElement('span');
        body.textContent = notification.body || '';
        toast.append(title, body);
        document.body.appendChild(toast);
        requestAnimationFrame(() => toast.classList.add('is-visible'));
        toast.addEventListener('click', () => {
            if (notification.link) window.location.href = notification.link;
            else if (notification.booking_id || notification.booking_code) window.location.href = 'Bookings_admin.php';
            toast.remove();
        });
        window.setTimeout(() => {
            toast.classList.remove('is-visible');
            window.setTimeout(() => toast.remove(), 220);
        }, 6500);
    }

    function render(rows, listView, unreadCount) {
        list.replaceChildren();
        readAllButton.disabled = listView === 'archived' || unreadCount < 1;

        if (!rows.length) {
            const empty = document.createElement('div');
            empty.className = 'ida-notif-empty';
            empty.innerHTML = '<i class="fa-regular fa-bell-slash" aria-hidden="true"></i>';
            empty.append(document.createTextNode(listView === 'archived' ? 'No archived notifications.' : 'You are all caught up.'));
            list.appendChild(empty);
            return;
        }

        rows.forEach(notification => {
            const card = document.createElement('article');
            card.className = 'ida-notif-card';
            card.dataset.tone = toneFor(notification);
            card.classList.toggle('is-unread', Number(notification.is_read) === 0);

            const content = document.createElement('button');
            content.type = 'button';
            content.className = 'ida-notif-content';
            const title = document.createElement('strong');
            title.textContent = notification.title || 'Notification';
            const body = document.createElement('span');
            body.textContent = notification.body || '';
            const time = document.createElement('time');
            time.textContent = notification.created_at || '';
            content.append(title, body, time);
            content.addEventListener('click', async () => {
                if (Number(notification.is_read) === 0) {
                    await sendAction('read', notification.id);
                }
                if (notification.link) window.location.href = notification.link;
                else if (notification.booking_id || notification.booking_code) window.location.href = 'Bookings_admin.php';
            });

            const actions = document.createElement('div');
            actions.className = 'ida-notif-actions';
            const archive = document.createElement('button');
            archive.type = 'button';
            archive.className = 'ida-notif-action';
            archive.title = listView === 'archived' ? 'Restore notification' : 'Archive notification';
            archive.setAttribute('aria-label', archive.title);
            archive.innerHTML = listView === 'archived'
                ? '<i class="fa-solid fa-rotate-left" aria-hidden="true"></i>'
                : '<i class="fa-regular fa-folder-open" aria-hidden="true"></i>';
            archive.addEventListener('click', () => sendAction(listView === 'archived' ? 'restore' : 'archive', notification.id));

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'ida-notif-action is-delete';
            remove.title = 'Delete notification';
            remove.setAttribute('aria-label', remove.title);
            remove.innerHTML = '<i class="fa-regular fa-trash-can" aria-hidden="true"></i>';
            remove.addEventListener('click', async () => {
                const confirmed = await window.IslaDeleteConfirm.confirm({
                    title: 'Delete notification?',
                    description: 'This notification will be permanently removed.',
                    requireWord: false,
                    confirmLabel: 'Delete permanently',
                    dangerClass: 'danger'
                });
                if (confirmed) await sendAction('delete', notification.id);
            });

            actions.append(archive, remove);
            card.append(content, actions);
            list.appendChild(card);
        });
    }

    async function sendAction(action, id) {
        status.textContent = '';
        const data = new FormData();
        data.set('action', action);
        if (id !== undefined) data.set('id', String(id));

        try {
            const response = await fetch(api, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-CSRF-Token': csrf, Accept: 'application/json' },
                body: data
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'The notification action failed.');
            }
            await refresh();
        } catch (error) {
            status.textContent = error.message || 'Could not update this notification.';
        }
    }

    async function refresh() {
        if (document.hidden) return;
        if (polling) {
            refreshQueued = true;
            return;
        }
        polling = true;
        const requestedView = view;
        try {
            const response = await fetch(`${api}?view=${encodeURIComponent(requestedView)}`, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            });
            if (response.status === 401) {
                bell.hidden = true;
                panel.hidden = true;
                return;
            }
            if (!response.ok) throw new Error('Unable to load admin notifications.');
            const result = await response.json();
            if (!result.success) throw new Error(result.message || 'Unable to load admin notifications.');
            csrf = result.csrf_token || csrf;
            const unread = Number(result.unread || 0);
            badgeCount.textContent = unread > 99 ? '99+' : String(unread);
            badgeCount.hidden = unread < 1;
            if (result.counts) {
                badges.forEach(badge => {
                    const count = Number(result.counts[badge.dataset.sidebarCount] || 0);
                    badge.textContent = count > 99 ? '99+' : String(count);
                    badge.hidden = count < 1;
                });
            }
            const rows = Array.isArray(result.notifications) ? result.notifications : [];
            render(rows, requestedView, unread);
            if (requestedView === 'inbox') {
                rows.slice().reverse().forEach(notification => {
                    const id = String(notification.id);
                    if (!initialLoad && requestedView === view && !knownIds.has(id)) showToast(notification);
                    knownIds.add(id);
                });
            }
            initialLoad = false;
            status.textContent = '';
        } catch (error) {
            status.textContent = error.message || 'Notifications are temporarily unavailable.';
            console.error('Unable to refresh admin notifications.', error);
        } finally {
            polling = false;
            if (refreshQueued) {
                refreshQueued = false;
                refresh();
            }
        }
    }

    bell.addEventListener('click', () => {
        setOpen(!panel.classList.contains('is-open'));
        if (panel.classList.contains('is-open')) refresh();
    });
    panel.querySelector('.ida-notif-close').addEventListener('click', () => setOpen(false));
    panel.querySelectorAll('.ida-notif-tab').forEach(button => {
        button.addEventListener('click', () => {
            view = button.dataset.view;
            panel.querySelectorAll('.ida-notif-tab').forEach(tab => {
                tab.setAttribute('aria-pressed', String(tab === button));
            });
            refresh();
        });
    });
    readAllButton.addEventListener('click', () => sendAction('read_all'));
    document.addEventListener('click', event => {
        if (!panel.contains(event.target) && !bell.contains(event.target)) setOpen(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && panel.classList.contains('is-open')) setOpen(false);
    });

    refresh();
    refreshTimer = window.setInterval(refresh, 20000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refresh();
    });
    window.addEventListener('pagehide', () => window.clearInterval(refreshTimer), { once: true });
    window.IslaAdminNotifications = {
        refresh,
        open: () => {
            setOpen(true);
            refresh();
        }
    };
})();
</script>



    <!-- ==================================================
         MAIN CONTENT
    =================================================== -->

    <main class="main-content dashboard-main admin-page-content">

        <!-- TOPBAR -->

        <header class="dashboard-topbar admin-page-header">

            <div class="breadcrumb-line">

                <span>Workspace</span>

                <i class="fa-solid fa-chevron-right"></i>

                <strong>Dashboard</strong>

            </div>

            <div class="topbar-tools">

                <span class="today-label">

                    <i class="fa-regular fa-calendar"></i>

                    <span id="todayDate"></span>

                </span>

                <button class="theme-toggle" type="button" aria-label="Toggle light and dark mode" aria-pressed="false">
                    <i class="fa-solid fa-moon" aria-hidden="true"></i>
                    <span>Dark mode</span>
                </button>

                <a
                    class="admin-profile"
                    href="Settings.php"
                    aria-label="Edit administrator profile"
                >

                    <span class="admin-avatar">
                        <?= adminHtml($adminInitial) ?>
                    </span>

                    <span class="admin-profile-copy">

                        <strong class="admin-profile-name">
                            <?= adminHtml($adminName) ?>
                        </strong>

                        <small class="admin-profile-email">
                            <?= adminHtml($adminEmail) ?>
                        </small>

                    </span>

                    <i class="fa-solid fa-chevron-down profile-chevron"></i>

                </a>

            </div>

        </header>


        <!-- ==================================================
             WELCOME SECTION
        =================================================== -->

        <section class="dashboard-welcome">

            <div>

                <p class="eyebrow">
                    <?= htmlspecialchars(mb_strtoupper(app_site_name(), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?> · ADMINISTRATION
                </p>

                <h1>

                    Good day,

                    <span class="welcome-admin-name">
                        <?= adminHtml($adminName) ?>
                    </span>

                </h1>

                <p>
                    Here's what's happening with your wedding reservations.
                </p>

            </div>

            <a
                class="primary-action"
                href="Bookings_admin.php"
            >

                <i class="fa-solid fa-arrow-right-long"></i>

                Manage bookings

            </a>

        </section>


        <!-- ==================================================
             RESERVATION OVERVIEW
        =================================================== -->

        <section
            class="dashboard-cards"
            aria-label="Reservation overview"
        >

            <!-- TOTAL BOOKINGS -->

            <article class="card metric-card">

                <div class="metric-top">

                    <span>Total bookings</span>

                    <span class="metric-icon rose-icon">
                        <i class="fa-regular fa-calendar-check"></i>
                    </span>

                </div>

                <div
                    class="metric-value"
                    id="metricBookings"
                >
                    0
                </div>

                <div class="metric-note">

                    <span class="metric-dot rose-dot"></span>

                    <span id="pendingBookingNote">
                        0 pending review
                    </span>

                </div>

            </article>


            <!-- CUSTOMERS -->

            <article class="card metric-card">

                <div class="metric-top">

                    <span>Registered customers</span>

                    <span class="metric-icon gold-icon">
                        <i class="fa-solid fa-user-group"></i>
                    </span>

                </div>

                <div
                    class="metric-value"
                    id="metricCustomers"
                >
                    0
                </div>

                <div class="metric-note">
                    Couples in your community
                </div>

            </article>


            <!-- CONFIRMED WEDDINGS -->

            <article class="card metric-card">

                <div class="metric-top">

                    <span>Confirmed weddings</span>

                    <span class="metric-icon green-icon">
                        <i class="fa-solid fa-heart"></i>
                    </span>

                </div>

                <div
                    class="metric-value"
                    id="metricConfirmed"
                >
                    0
                </div>

                <div class="metric-note">
                    Ready for their big day
                </div>

            </article>


            <!-- REVENUE -->

            <article class="card metric-card">

                <div class="metric-top">

                    <span>Estimated revenue</span>

                    <span class="metric-icon blue-icon">
                        <i class="fa-solid fa-peso-sign"></i>
                    </span>

                </div>

                <div
                    class="metric-value"
                    id="metricRevenue"
                >
                    ₱0
                </div>

                <div class="metric-note">
                    Based on pending, confirmed and completed bookings
                </div>

            </article>

        </section>


        <!-- ==================================================
             SERVICE CATALOG
        =================================================== -->

        <section
            class="dashboard-panel services-summary-panel"
            aria-label="Service catalog overview"
        >

            <div class="panel-heading">

                <div>

                    <h2>Service catalog</h2>

                    <p>
                        Publication status for customer-facing services
                    </p>

                </div>

                <a
                    href="Services_admin.php"
                    class="view-all-link"
                >

                    Manage services

                    <i class="fa-solid fa-arrow-right"></i>

                </a>

            </div>


            <div class="dashboard-cards service-summary-cards">

                <!-- TOTAL SERVICES -->

                <article class="card metric-card">

                    <div class="metric-top">
                        <span>Total services</span>
                    </div>

                    <div
                        class="metric-value"
                        id="metricServicesTotal"
                    >
                        0
                    </div>

                </article>


                <!-- PUBLISHED -->

                <article class="card metric-card">

                    <div class="metric-top">
                        <span>Published</span>
                    </div>

                    <div
                        class="metric-value"
                        id="metricServicesPublished"
                    >
                        0
                    </div>

                </article>


                <!-- DRAFT -->

                <article class="card metric-card">

                    <div class="metric-top">
                        <span>Drafts</span>
                    </div>

                    <div
                        class="metric-value"
                        id="metricServicesDraft"
                    >
                        0
                    </div>

                </article>


                <!-- UNPUBLISHED -->

                <article class="card metric-card">

                    <div class="metric-top">
                        <span>Unpublished</span>
                    </div>

                    <div
                        class="metric-value"
                        id="metricServicesUnpublished"
                    >
                        0
                    </div>

                </article>

            </div>


            <p
                id="serviceMetricsError"
                class="small text-danger mb-0"
                role="status"
                hidden
            ></p>

        </section>


        <!-- ==================================================
             DASHBOARD CHARTS
        =================================================== -->

        <section class="dashboard-grid">


            <!-- BOOKING ACTIVITY -->

            <article class="dashboard-panel performance-panel">

                <div class="panel-heading">

                    <div>

                        <h2>Booking activity</h2>

                        <p>Reservations by month</p>

                    </div>

                    <span class="chart-legend">
                        <i></i> Bookings
                    </span>

                </div>

                <div class="chart-summary">

                    <strong id="chartTotal">0</strong>

                    <span id="chartTotalLabel">bookings recorded</span>

                </div>

                <div
                    class="activity-chart"
                    id="activityChart"
                    role="img"
                    aria-label="Monthly booking activity chart"
                ></div>

            </article>


            <!-- BOOKING STATUS -->

            <article class="dashboard-panel status-panel">

                <div class="panel-heading">

                    <div>

                        <h2>Booking status</h2>

                        <p>Current reservation pipeline</p>

                    </div>

                    <a
                        href="Bookings_admin.php"
                        class="panel-link"
                        aria-label="View all bookings"
                    >

                        <i class="fa-solid fa-arrow-up-right-from-square"></i>

                    </a>

                </div>


                <div class="status-total">

                    <strong id="statusTotal">0</strong>

                    <span>Total reservations</span>

                </div>


                <div class="status-list">

                    <div>

                        <span class="status-key">
                            <i class="pending-key"></i>
                            Pending
                        </span>

                        <strong id="statusPending">0</strong>

                    </div>


                    <div>

                        <span class="status-key">
                            <i class="confirmed-key"></i>
                            Confirmed
                        </span>

                        <strong id="statusConfirmed">0</strong>

                    </div>


                    <div>

                        <span class="status-key">
                            <i class="completed-key"></i>
                            Completed
                        </span>

                        <strong id="statusCompleted">0</strong>

                    </div>


                    <div>

                        <span class="status-key">
                            <i class="cancelled-key"></i>
                            Cancelled
                        </span>

                        <strong id="statusCancelled">0</strong>

                    </div>


                    <div>

                        <span class="status-key">
                            <i class="rejected-key"></i>
                            Rejected
                        </span>

                        <strong id="statusRejected">0</strong>

                    </div>

                </div>

            </article>

        </section>


        <!-- ==================================================
             RECENT BOOKINGS
        =================================================== -->

        <section class="dashboard-panel recent-panel">

            <div class="panel-heading recent-panel-heading">

                <div>

                    <h2>Recent bookings</h2>

                    <p>Your latest customer reservations</p>

                </div>

                <a
                    href="Bookings_admin.php"
                    class="view-all-link"
                >

                    View all bookings

                    <i class="fa-solid fa-arrow-right"></i>

                </a>

            </div>


            <div class="table-responsive">

                <table class="table align-middle mb-0 recent-bookings-table">

                    <thead>

                        <tr>

                            <th>Couple / Client</th>

                            <th>Wedding package</th>

                            <th>Wedding date</th>

                            <th>Booking status</th>

                            <th></th>

                        </tr>

                    </thead>


                    <tbody>

                        <tr>

                            <td
                                colspan="5"
                                class="empty-loading"
                            >
                                Loading reservations…
                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>


            <div
                class="dashboard-empty"
                hidden
            >

                <span>
                    <i class="fa-regular fa-calendar"></i>
                </span>

                <strong>No reservations yet</strong>

                <p>
                    Customer bookings from the website will appear here.
                </p>

                <a href="../../index.php">
                    Explore customer site
                </a>

            </div>

        </section>


        <!-- ==================================================
             FOOTER
        =================================================== -->

        <footer class="dashboard-footer">

            <span>

                ©

                <span id="currentYear">
                    <?= date('Y') ?>
                </span>

                <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>

            </span>

            <span>
                Wedding planning, made personal.
            </span>

        </footer>

    </main>

</div>


<!-- ======================================================
     JAVASCRIPT LIBRARIES
======================================================= -->

<!-- JQUERY -->
<script
    src="https://code.jquery.com/jquery-3.7.1.min.js"
></script>

<!-- BOOTSTRAP -->
<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>


<!-- ======================================================
     ADMIN JAVASCRIPT
======================================================= -->

<!-- DASHBOARD AND ADMIN SHELL -->
<script
    src="../js/dashboard.js?v=20261205-dashboard-fixes"
></script>

</body>
</html>
