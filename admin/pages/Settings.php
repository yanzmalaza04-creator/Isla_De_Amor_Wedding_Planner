<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/admin.php';
$islaAdminSession = admin_require_login();
$websiteContentPage = basename($_SERVER['SCRIPT_NAME'] ?? '') === 'Website_Content.php';
$themeFontOptions = [
    'DM Sans', 'Arial', 'Verdana', 'Trebuchet MS', 'Georgia', 'Playfair Display',
    'Allura', 'Bodoni Moda', 'Cinzel', 'Cormorant Garamond', 'Crimson Text',
    'EB Garamond', 'Great Vibes', 'Lora', 'Libre Baskerville', 'Marcellus',
    'Parisienne', 'Pinyon Script', 'Prata', 'Sacramento', 'Tangerine',
];
?>
<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <title><?= $websiteContentPage ? 'Website Content & Theme' : 'Settings' ?> | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Admin</title>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">

    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/settings.css?v=20261202-ocean-dark-5">
    <link id="islaThemeStylesheet" rel="stylesheet" href="<?= htmlspecialchars(url('api/theme.css.php'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261202-restore-scope-1">
    <script src="../js/delete-confirm.js?v=20261202-admin-notifications-1"></script>
</head>

<body class="admin-page">

    <div class="admin-container">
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
            <span><strong data-site-brand><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></strong><small>WEDDING ADMIN</small></span>
        </a>
    </div>
    <p class="sidebar-label">WORKSPACE</p>
    <nav class="sidebar-menu" aria-label="Workspace">
        <a href="Home_admin.php"<?= $isAdminPage('Home_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-chart-pie" aria-hidden="true"></i> Dashboard<?= $isAdminPage('Home_admin.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
        <a href="Bookings_admin.php"<?= $isAdminPage('Bookings_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-calendar-check" aria-hidden="true"></i> Bookings <span class="sidebar-count" data-sidebar-count="bookings" title="Pending bookings" hidden>0</span><?= $isAdminPage('Bookings_admin.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
        <a href="Calendar.php"<?= $isAdminPage('Calendar.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Booking Calendar<?= $isAdminPage('Calendar.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
        <a href="Customers.php"<?= $isAdminPage('Customers.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-user-group" aria-hidden="true"></i> Customers <span class="sidebar-count" data-sidebar-count="customers" title="Active customers" hidden>0</span><?= $isAdminPage('Customers.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
        <a href="Message.php"<?= $isAdminPage('Message.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-message" aria-hidden="true"></i> Messages <span class="sidebar-count message-badge" data-sidebar-count="messages" title="Unread customer messages" hidden>0</span><?= $isAdminPage('Message.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
        <a href="Services_admin.php"<?= $isAdminPage('Services_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-ring" aria-hidden="true"></i> Services<?= $isAdminPage('Services_admin.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
        <a href="Payments.php"<?= $isAdminPage('Payments.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-credit-card" aria-hidden="true"></i> Payments <span class="sidebar-count" data-sidebar-count="payments" title="Pending payments" hidden>0</span><?= $isAdminPage('Payments.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
        <a href="Gallery.php"<?= $isAdminPage('Gallery.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-images" aria-hidden="true"></i> Gallery<?= $isAdminPage('Gallery.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
    </nav>
    <p class="sidebar-label sidebar-label-bottom">PREFERENCES</p>
    <nav class="sidebar-menu" aria-label="Preferences">
        <a href="../../index.php" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> View customer site</a>
        <a href="Website_Content.php"<?= $isAdminPage('Website_Content.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-palette" aria-hidden="true"></i> Website Content &amp; Theme<?= $isAdminPage('Website_Content.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
        <a href="Settings.php"<?= $isAdminPage('Settings.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-gear" aria-hidden="true"></i> Settings<?= $isAdminPage('Settings.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
        <a href="Backup.php"<?= $isAdminPage('Backup.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-database" aria-hidden="true"></i> Backup &amp; Recovery<?= $isAdminPage('Backup.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
        <a href="Logout.php" class="logout<?= $isAdminPage('Logout.php') ? ' active' : '' ?>"<?= $isAdminPage('Logout.php') ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Log out<?= $isAdminPage('Logout.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
    </nav>
    <div class="sidebar-footer">
        <span class="status-dot" aria-hidden="true"></span>
        <span><strong>Workspace active</strong><small><span data-site-brand><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span> Â· Siargao</small></span>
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
        if (!window.IslaWeddingNotificationSound) window.IslaWeddingNotificationSound = function () {
            const AudioContextClass = window.AudioContext || window.webkitAudioContext;
            if (!AudioContextClass) return;
            let context = window.__islaWeddingNoticeContext;
            try {
                if (!context) {
                    context = window.__islaWeddingNoticeContext = new AudioContextClass();
                    const unlock = () => { if (context.state === 'suspended') context.resume().catch(() => {}); };
                    window.addEventListener('pointerdown', unlock, { once: true, passive: true });
                    window.addEventListener('keydown', unlock, { once: true });
                }
                const play = () => [784, 988, 1175].forEach((frequency, index) => {
                    const start = context.currentTime + index * 0.12;
                    const oscillator = context.createOscillator(), volume = context.createGain();
                    oscillator.type = 'sine'; oscillator.frequency.value = frequency;
                    volume.gain.setValueAtTime(0.0001, start);
                    volume.gain.exponentialRampToValueAtTime(0.045, start + 0.025);
                    volume.gain.exponentialRampToValueAtTime(0.0001, start + 0.28);
                    oscillator.connect(volume); volume.connect(context.destination);
                    oscillator.start(start); oscillator.stop(start + 0.3);
                });
                if (context.state === 'running') play();
                else context.resume().then(play).catch(() => {});
            } catch (_) {}
        };
        if (notification && typeof notification === 'object' && (notification.id || notification.notification_id)) window.IslaWeddingNotificationSound();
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


        <!-- MAIN -->
        <main class="settings-section admin-page-content">

            <!-- HEADER -->
            <div class="section-header admin-page-header">

                <div>
                    <h1><?= $websiteContentPage ? 'Website Content & Theme' : 'Settings' ?></h1>
                    <p class="subtitle"><?= $websiteContentPage ? 'Organize the customer website content, images, colors, and fonts.' : 'Manage account and system preferences' ?></p>
                </div>
                <?php if ($websiteContentPage): ?>
                    <div class="website-mode-switch" role="group" aria-label="Admin panel display mode">
                        <button type="button" class="btn btn-outline-secondary" data-admin-mode="light" data-theme-toggle aria-pressed="false"><i class="fa-regular fa-sun" aria-hidden="true"></i> Light mode</button>
                        <button type="button" class="btn btn-outline-secondary" data-admin-mode="dark" data-theme-toggle aria-pressed="false"><i class="fa-regular fa-moon" aria-hidden="true"></i> Dark mode</button>
                    </div>
                <?php endif; ?>

            </div>

            <!-- SETTINGS GRID -->
            <div class="settings-grid">
                <?php if (!$websiteContentPage): ?>

                <!-- PROFILE -->
                <div class="settings-card">

                    <h3><i class="fas fa-user"></i> Profile Settings</h3>

                    <div class="profile-editor">
                        <div class="profile-avatar-preview" id="adminAvatarPreview">A</div>
                        <div><strong id="profilePreviewName">Administrator</strong><small id="profilePreviewEmail">admin@isla-de-amor.com</small></div>
                    </div>
                    <label for="adminName">Admin Name</label>
                    <input id="adminName" class="form-control" type="text" placeholder="Enter name" autocomplete="name">

                    <label for="adminEmail">Email</label>
                    <input id="adminEmail" class="form-control" type="email" placeholder="Enter email" autocomplete="email">

                    <button class="save-btn" id="saveAdminProfile">Save Changes</button>

                </div>

                <!-- PASSWORD -->
                <div class="settings-card">

                    <h3><i class="fas fa-lock"></i> Change Password</h3>

                    <label>Current Password</label>
                    <input class="form-control" type="password" placeholder="Current password">

                    <label>New Password</label>
                    <input class="form-control" type="password" placeholder="New password">

                    <label>Confirm Password</label>
                    <input class="form-control" type="password" placeholder="Confirm password">

                    <button class="save-btn" id="changeAdminPassword">Update Password</button>

                </div>

                <!-- SYSTEM -->
                <div class="settings-card">

                    <h3><i class="fas fa-sliders-h"></i> System Preferences</h3>

                    <label>Notifications</label>
                    <select id="notificationPreference" class="form-select">
                        <option>Enabled</option>
                        <option>Disabled</option>
                    </select>

                    <label>Dark Mode</label>
                    <select id="themePreference" class="form-select">
                        <option value="light">Off â€” Light mode</option>
                        <option value="dark">On â€” Ocean dark mode</option>
                    </select>

                    <button class="save-btn" id="applyAdminPreferences">Apply Settings</button>

                </div>
                <?php endif; ?>

                <!-- HOMEPAGE CONTENT -->
                <?php if ($websiteContentPage): ?>
                <div class="settings-card" style="grid-column:1/-1">
                    <h3 id="homepageText"><i class="fas fa-house-heart"></i> Website Content &amp; Theme</h3>
                    <p class="text-muted">Changes here save to MySQL and appear on the customer website. Use the shortcuts to jump to a section.</p>
                    <nav class="website-content-jump-links" aria-label="Website content sections">
                        <a href="#homepageTextFields">Homepage</a>
                        <a href="#bookingContent">Booking &amp; services</a>
                        <a href="#landingContent">Landing page</a>
                        <a href="#aboutContent">About</a>
                        <a href="#contactContent">Contact</a>
                        <a href="#testimonialContent">Testimonials</a>
                        <a href="#themeContent">Colors &amp; fonts</a>
                    </nav>
                    <div class="mb-4 p-3 border rounded-3">
                        <h4>Website identity</h4>
                        <p class="text-muted small">Set the logo and website name used in customer and admin branding. Logo uploads apply immediately; save the website name with Save Homepage Content below. This does not change customer-written content or booking records.</p>
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <div class="d-flex align-items-center gap-2 p-2 border rounded-3">
                                <img id="hpLogoPreview" src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>" alt="Current website logo" data-electric-logo="true" style="width:64px;height:64px;object-fit:contain">
                                <strong data-site-name-preview><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                            <div class="flex-grow-1" style="min-width:240px">
                                <label for="hpSiteName">Website name</label>
                                <input id="hpSiteName" class="form-control mb-2" type="text" maxlength="80" autocomplete="off" data-homepage-setting="site_name" value="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>">
                                <label for="hpLogoFile">Choose a logo image</label>
                                <input id="hpLogoFile" class="form-control" type="file" accept="image/png,image/jpeg,image/webp">
                                <button type="button" class="btn btn-outline-secondary mt-2" id="hpUploadLogo"><i class="fas fa-upload" aria-hidden="true"></i> Upload Logo</button>
                                <p id="hpLogoStatus" class="small mt-2 mb-0" role="status"></p>
                            </div>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-12"><h4 id="homepageTextFields" class="mt-2">Homepage text &amp; statistics</h4></div>
                        <div class="col-md-6"><label for="hpHeroEyebrow">Hero eyebrow</label><input id="hpHeroEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpHeroTitle">Hero title</label><input id="hpHeroTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpServicesEyebrow">Services eyebrow</label><input id="hpServicesEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpServicesTitle">Services heading</label><input id="hpServicesTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpExpoTitle">Wedding expo title</label><input id="hpExpoTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpExpoDate">Wedding expo date</label><input id="hpExpoDate" class="form-control" type="datetime-local"></div>
                        <div class="col-12"><label for="hpExpoDescription">Wedding expo description</label><textarea id="hpExpoDescription" class="form-control" rows="2"></textarea></div>
                        <div class="col-12"><h4 class="mt-2">Homepage Statistics</h4><p class="text-muted small">These values appear in the customer homepage statistics section.</p></div>
                        <div class="col-md-4"><label for="hpStatWeddings">Successful Weddings</label><input id="hpStatWeddings" class="form-control" type="number" min="0" max="999999"></div>
                        <div class="col-md-4"><label for="hpStatVenues">Luxury Venues</label><input id="hpStatVenues" class="form-control" type="number" min="0" max="999999"></div>
                        <div class="col-md-4"><label for="hpStatSatisfaction">Client Satisfaction (%)</label><input id="hpStatSatisfaction" class="form-control" type="number" min="0" max="100"></div>
                        <div class="col-md-4"><label for="hpStatPackages">Exclusive Packages</label><input id="hpStatPackages" class="form-control" type="number" min="0" max="999999"></div>
                    </div>
                    <hr>
                    <h4 id="bookingContent">Booking &amp; Services Section Content</h4>
                    <p class="text-muted small">Edit these headings and descriptions. Changes are saved in MySQL and shown on the customer Services and Book Now pages.</p>
                    <div class="row g-3">
                        <div class="col-md-6"><label for="hpBookingThemeTitle">Choose Your Wedding Theme heading</label><input id="hpBookingThemeTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpBookingThemeOptions">Wedding theme choices (one per line)</label><textarea id="hpBookingThemeOptions" class="form-control" rows="4" placeholder="Garden Romance&#10;Tropical Beach&#10;Royal Luxury&#10;Modern Elegant"></textarea></div>
                        <div class="col-md-6"><label for="hpFreebiesTitle">Exclusive Wedding Freebies heading</label><input id="hpFreebiesTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpFreebiesDescription">Exclusive Wedding Freebies description</label><textarea id="hpFreebiesDescription" class="form-control" rows="2"></textarea></div>
                        <div class="col-12"><label for="hpFreebiesItems">Exclusive Wedding Freebies items (one per line)</label><textarea id="hpFreebiesItems" class="form-control" rows="4" placeholder="Free Wedding Cake&#10;Bridal Car Service&#10;Floral Entrance Styling"></textarea></div>
                        <div class="col-12"><h4 id="landingContent" class="mt-2">Landing Page Sections</h4><p class="text-muted small">Edit the inspiration, experience, Isla Experience, and promise sections shown on the public index page.</p></div>
                        <div class="col-md-6"><label for="hpInspirationEyebrow">Inspiration eyebrow</label><input id="hpInspirationEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpInspirationTitle">Inspiration title</label><input id="hpInspirationTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpInspirationTitleAccent">Inspiration title accent</label><input id="hpInspirationTitleAccent" class="form-control" maxlength="180"></div>
                        <div class="col-12"><label for="hpInspirationDescription">Inspiration description</label><textarea id="hpInspirationDescription" class="form-control" rows="2"></textarea></div>
                        <div class="col-12"><h5 class="mt-2">Homepage &amp; Hero Images</h5><p class="text-muted small">Choose a PNG, JPG, or WebP image up to 4 MB for each listed section. Uploads use the existing uploads/gallery folder and are saved to MySQL.</p></div>
                        <?php foreach ([
                            'home_hero_image' => 'Home page hero image',
                            'services_hero_image' => 'Services page hero image',
                            'contact_hero_image' => 'Contact page hero image',
                            'booking_hero_image' => 'Book Now page hero image',
                            'about_image' => 'About ' . app_site_name() . ' image',
                            'story_image' => 'Our Story image',
                            'mission_image' => 'Our Mission image',
                            'vision_image' => 'Our Vision image',
                            'inspiration_image_1' => 'Inspiration carousel â€” 01 / The Ceremony',
                            'inspiration_image_2' => 'Inspiration carousel â€” 02 / The Celebration',
                            'inspiration_image_3' => 'Inspiration carousel â€” 03 / The Bride',
                            'inspiration_image_4' => 'Inspiration carousel â€” 04 / The Setting',
                            'inspiration_image_5' => 'Inspiration carousel â€” 05 / The Details',
                            'inspiration_image_6' => 'Inspiration carousel â€” 06 / The Moment',
                            'inspiration_image_7' => 'Inspiration carousel â€” 07 / The Island',
                            'inspiration_image_8' => 'Inspiration carousel â€” 08 / The Experience',
                            'experience_image' => 'Every love story section',
                            'isla_image_1' => 'Isla Experience â€” Exceptional Venues',
                            'isla_image_2' => 'Isla Experience â€” Signature Packages',
                            'isla_image_3' => 'Isla Experience â€” Personalized Planning',
                            'promise_image' => 'Our Promise section',
                        ] as $imageKey => $imageLabel): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="border rounded-3 p-3 h-100">
                                    <label class="d-block mb-2"><?= htmlspecialchars($imageLabel, ENT_QUOTES, 'UTF-8') ?></label>
                                    <img data-homepage-image-preview="<?= htmlspecialchars($imageKey, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($imageLabel, ENT_QUOTES, 'UTF-8') ?>" hidden style="width:100%;height:130px;object-fit:cover">
                                    <input class="form-control mt-2" type="file" accept="image/png,image/jpeg,image/webp" data-homepage-image-file="<?= htmlspecialchars($imageKey, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="button" class="btn btn-outline-secondary btn-sm mt-2" data-homepage-image-upload="<?= htmlspecialchars($imageKey, ENT_QUOTES, 'UTF-8') ?>"><i class="fas fa-upload" aria-hidden="true"></i> Upload Image</button>
                                    <p class="small mt-2 mb-0" role="status" data-homepage-image-status="<?= htmlspecialchars($imageKey, ENT_QUOTES, 'UTF-8') ?>"></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <div class="col-md-6"><label for="hpExperienceEyebrow">Experience eyebrow</label><input id="hpExperienceEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpExperienceLabel">Experience number/label</label><input id="hpExperienceLabel" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpExperienceTitle">Experience title</label><input id="hpExperienceTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpExperienceTitleAccent">Experience title accent</label><input id="hpExperienceTitleAccent" class="form-control" maxlength="180"></div>
                        <div class="col-12"><label for="hpExperienceDescription">Experience description</label><textarea id="hpExperienceDescription" class="form-control" rows="2"></textarea></div>
                        <div class="col-md-6"><label for="hpIslaEyebrow">Isla Experience eyebrow</label><input id="hpIslaEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpIslaTitle">Isla Experience title</label><input id="hpIslaTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpIslaTitleAccent">Isla Experience title accent</label><input id="hpIslaTitleAccent" class="form-control" maxlength="180"></div>
                        <div class="col-12"><label for="hpIslaDescription">Isla Experience description</label><textarea id="hpIslaDescription" class="form-control" rows="2"></textarea></div>
                        <div class="col-md-6"><label for="hpPromiseEyebrow">Promise eyebrow</label><input id="hpPromiseEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpPromiseTitle">Promise title</label><input id="hpPromiseTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpPromiseTitleAccent">Promise title accent</label><input id="hpPromiseTitleAccent" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpPromiseTitleFinal">Promise title final line</label><input id="hpPromiseTitleFinal" class="form-control" maxlength="180"></div>
                        <div class="col-12"><label for="hpPromiseDescription">Promise description</label><textarea id="hpPromiseDescription" class="form-control" rows="2"></textarea></div>
                        <div class="col-md-6"><label for="hpFreebiesEyebrow">Exclusive Wedding Freebies eyebrow</label><input id="hpFreebiesEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpFeaturedEyebrow">Beautiful Moments eyebrow</label><input id="hpFeaturedEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpFeaturedTitle">Beautiful Moments heading</label><input id="hpFeaturedTitle" class="form-control" maxlength="180"></div>
                        <div class="col-12"><label for="hpFeaturedDescription">Beautiful Moments description</label><textarea id="hpFeaturedDescription" class="form-control" rows="2"></textarea></div>
                        <div class="col-12"><h4 id="aboutContent" class="mt-3">About â€” Our Story, Mission &amp; Vision</h4><p class="text-muted small">Edit the About section copy and the three cards shown on the customer Home page.</p></div>
                        <div class="col-md-6"><label for="hpAboutEyebrow">About eyebrow</label><input id="hpAboutEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpAboutTitle">About heading</label><input id="hpAboutTitle" class="form-control" maxlength="180"></div>
                        <div class="col-12"><label for="hpAboutDescription">About description</label><textarea id="hpAboutDescription" class="form-control" rows="3" maxlength="1000"></textarea></div>
                        <div class="col-md-6"><label for="hpStoryTitle">Our Story heading</label><input id="hpStoryTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpStoryDescription">Our Story text</label><textarea id="hpStoryDescription" class="form-control" rows="2" maxlength="1000"></textarea></div>
                        <div class="col-md-6"><label for="hpMissionTitle">Our Mission heading</label><input id="hpMissionTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpMissionDescription">Our Mission text</label><textarea id="hpMissionDescription" class="form-control" rows="2" maxlength="1000"></textarea></div>
                        <div class="col-md-6"><label for="hpVisionTitle">Our Vision heading</label><input id="hpVisionTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpVisionDescription">Our Vision text</label><textarea id="hpVisionDescription" class="form-control" rows="2" maxlength="1000"></textarea></div>
                        <div class="col-12"><h4 id="contactContent" class="mt-3">Contact Page â€” Get in Touch</h4><p class="text-muted small">These details appear on the public Contact Us page, including its contact section and footer. Save them with Save Website Content &amp; Theme.</p></div>
                        <div class="col-md-6"><label for="hpContactEyebrow">Section eyebrow</label><input id="hpContactEyebrow" class="form-control" maxlength="120"></div>
                        <div class="col-md-6"><label for="hpContactTitle">Section title</label><input id="hpContactTitle" class="form-control" maxlength="180"></div>
                        <div class="col-12"><label for="hpContactDescription">Introduction</label><textarea id="hpContactDescription" class="form-control" rows="2" maxlength="1000"></textarea></div>
                        <div class="col-md-4"><label for="hpContactLocation1">Location line 1</label><input id="hpContactLocation1" class="form-control" maxlength="180"></div>
                        <div class="col-md-4"><label for="hpContactLocation2">Location line 2</label><input id="hpContactLocation2" class="form-control" maxlength="180"></div>
                        <div class="col-md-4"><label for="hpContactLocation3">Location line 3</label><input id="hpContactLocation3" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpContactPhone1">Phone number 1</label><input id="hpContactPhone1" class="form-control" type="tel" maxlength="80"></div>
                        <div class="col-md-6"><label for="hpContactPhone2">Phone number 2</label><input id="hpContactPhone2" class="form-control" type="tel" maxlength="80"></div>
                        <div class="col-md-6"><label for="hpContactEmail1">Email address 1</label><input id="hpContactEmail1" class="form-control" type="email" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpContactEmail2">Email address 2</label><input id="hpContactEmail2" class="form-control" type="email" maxlength="180"></div>
                        <div class="col-md-4"><label for="hpContactHoursWeekdays">Weekday business hours</label><input id="hpContactHoursWeekdays" class="form-control" maxlength="180"></div>
                        <div class="col-md-4"><label for="hpContactHoursSaturday">Saturday business hours</label><input id="hpContactHoursSaturday" class="form-control" maxlength="180"></div>
                        <div class="col-md-4"><label for="hpContactHoursSunday">Sunday business hours</label><input id="hpContactHoursSunday" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpContactSocialTitle">Social links heading</label><input id="hpContactSocialTitle" class="form-control" maxlength="180"></div>
                        <div class="col-md-6"><label for="hpContactSocialDescription">Social links description</label><input id="hpContactSocialDescription" class="form-control" maxlength="300"></div>
                        <div class="col-md-4"><label for="hpContactFacebookUrl">Facebook URL</label><input id="hpContactFacebookUrl" class="form-control" type="url" maxlength="500"></div>
                        <div class="col-md-4"><label for="hpContactInstagramUrl">Instagram URL</label><input id="hpContactInstagramUrl" class="form-control" type="url" maxlength="500"></div>
                        <div class="col-md-4"><label for="hpContactTiktokUrl">TikTok URL</label><input id="hpContactTiktokUrl" class="form-control" type="url" maxlength="500"></div>
                    </div>
                    <hr>
                    <h4 id="testimonialContent">Happy Couples Testimonials</h4>
                    <div id="hpTestimonials" class="d-grid gap-2"><p class="text-muted">Loading testimonials...</p></div>
                    <button type="button" class="btn btn-outline-secondary mt-2" id="hpAddTestimonial"><i class="fas fa-plus"></i> Add testimonial</button>
                    <hr>
                    <h4 id="themeContent">Colors &amp; Fonts</h4>
                    <p class="text-muted small">Choose separate palettes for the customer website and admin panel in light and dark mode. Existing mode buttons, page content, and background animations remain in place.</p>
                    <div class="theme-preview-grid">
                        <?php foreach ([
                            'frontend_light' => 'Customer website Â· Light mode',
                            'frontend_dark' => 'Customer website Â· Dark mode',
                            'admin_light' => 'Admin panel Â· Light mode',
                            'admin_dark' => 'Admin panel Â· Dark mode',
                        ] as $previewKey => $previewLabel): ?>
                            <article class="theme-preview-card" data-theme-preview="<?= htmlspecialchars($previewKey, ENT_QUOTES, 'UTF-8') ?>">
                                <span><?= htmlspecialchars($previewLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                <h5 data-site-name-preview><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></h5>
                                <p>Your wedding, thoughtfully planned.</p>
                                <button type="button" class="theme-preview-button">Preview button</button>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <?php
                    $themePalettes = [
                        'frontend_light' => 'Customer website â€” Light mode',
                        'frontend_dark' => 'Customer website â€” Dark mode',
                        'admin_light' => 'Admin panel â€” Light mode',
                        'admin_dark' => 'Admin panel â€” Dark mode',
                    ];
                    $themeColorFields = [
                        'bg' => 'Page background',
                        'surface' => 'Cards and panels',
                        'text' => 'Body text',
                        'heading' => 'Headings',
                        'primary' => 'Buttons and links',
                        'accent' => 'Accent color',
                        'border' => 'Borders',
                    ];
                    ?>
                    <div class="theme-palette-grid">
                        <?php foreach ($themePalettes as $paletteKey => $paletteLabel): ?>
                            <fieldset class="theme-palette">
                                <legend><?= htmlspecialchars($paletteLabel, ENT_QUOTES, 'UTF-8') ?></legend>
                                <div class="theme-color-grid">
                                    <?php foreach ($themeColorFields as $colorKey => $colorLabel):
                                        $settingKey = 'theme_' . $paletteKey . '_' . $colorKey;
                                        $inputId = 'hpSetting_' . $settingKey;
                                    ?>
                                        <div>
                                            <label for="<?= htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($colorLabel, ENT_QUOTES, 'UTF-8') ?></label>
                                            <input id="<?= htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8') ?>" class="form-control form-control-color theme-color-input" type="color" value="#ffffff" data-homepage-setting="<?= htmlspecialchars($settingKey, ENT_QUOTES, 'UTF-8') ?>">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>
                        <?php endforeach; ?>
                    </div>
                    <p class="text-muted small mt-2">Customer website footer text follows the Body text color in the matching light or dark palette.</p>
                    <p class="text-muted small mt-2">The customer website logo and Home page brand title keep the fixed Great Vibes script style. The heading font setting applies to other headings.</p>
                    <div class="row g-3 mt-2">
                        <div class="col-md-6">
                            <label for="hpSetting_theme_frontend_font_body">Customer website body font</label>
                            <select id="hpSetting_theme_frontend_font_body" class="form-select" data-homepage-setting="theme_frontend_font_body">
                                <?php foreach ($themeFontOptions as $font): ?>
                                    <option value="<?= htmlspecialchars($font, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($font, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="hpSetting_theme_frontend_font_heading">Customer website heading font</label>
                            <select id="hpSetting_theme_frontend_font_heading" class="form-select" data-homepage-setting="theme_frontend_font_heading">
                                <?php foreach ($themeFontOptions as $font): ?>
                                    <option value="<?= htmlspecialchars($font, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($font, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="hpSetting_theme_admin_font_body">Admin panel body font</label>
                            <select id="hpSetting_theme_admin_font_body" class="form-select" data-homepage-setting="theme_admin_font_body">
                                <?php foreach ($themeFontOptions as $font): ?>
                                    <option value="<?= htmlspecialchars($font, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($font, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="hpSetting_theme_admin_font_heading">Admin panel heading font</label>
                            <select id="hpSetting_theme_admin_font_heading" class="form-select" data-homepage-setting="theme_admin_font_heading">
                                <?php foreach ($themeFontOptions as $font): ?>
                                    <option value="<?= htmlspecialchars($font, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($font, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <button type="button" class="save-btn mt-3" id="hpSaveContent"><i class="fas fa-save"></i> Save Website Content &amp; Theme</button>
                    <p id="hpSaveStatus" class="small mt-2" role="status"></p>
                    <p class="small text-muted mb-0">Wedding Packages are managed separately in the Packages category. Additional Wedding Services, Honeymoon Experience, and Special Romantic Extras are managed in the Services catalog. The Book Now freebies list is edited above. Service-specific freebies on the Services page are managed in each service record.</p>
                </div>
                <?php endif; ?>

                <!-- SERVICE MANAGEMENT -->
                <?php if (!$websiteContentPage): ?>
                <div class="settings-card">

                    <h3><i class="fas fa-ring"></i> Service Management</h3>

                    <div id="serviceStats" style="display: flex; flex-direction: column; gap: 12px; margin: 16px 0;">
                        <p style="text-align: center; color: #888;">Loading service data...</p>
                    </div>

                    <button class="save-btn" id="manageServicesBtn" style="background-color: #c84d72;">
                        <i class="fas fa-edit"></i> Manage Services
                    </button>

                </div>
                <?php endif; ?>

            </div>

        </main>

    </div>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>window.ISLA_HP_CSRF = <?php echo json_encode(admin_csrf_token()); ?>;</script>
    <script src="../js/settings.js?v=20261202-notification-prefs-1"></script>
</body>

</html>
