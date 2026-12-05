<?php

declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/admin.php';
$admin = admin_require_login();
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Backup & Recovery | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/dashboard.css?v=20261202-ocean-dark-5">
    <link rel="stylesheet" href="../css/backup.css?v=20261202-ocean-dark-5">
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
    <script src="../js/delete-confirm.js?v=20261205-site-dialogs"></script>
</head>

<body class="admin-page">
    <div class="admin-container"><?php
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
                <a href="Home_admin.php" <?= $isAdminPage('Home_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-chart-pie" aria-hidden="true"></i> Dashboard<?= $isAdminPage('Home_admin.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Bookings_admin.php" <?= $isAdminPage('Bookings_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-calendar-check" aria-hidden="true"></i> Bookings <span class="sidebar-count" data-sidebar-count="bookings" title="Pending bookings" hidden>0</span><?= $isAdminPage('Bookings_admin.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Calendar.php"<?= $isAdminPage('Calendar.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Booking Calendar<?= $isAdminPage('Calendar.php') ? ' <span class="nav-current" aria-hidden="true">●</span>' : '' ?></a>
                <a href="Customers.php" <?= $isAdminPage('Customers.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-user-group" aria-hidden="true"></i> Customers <span class="sidebar-count" data-sidebar-count="customers" title="Active customers" hidden>0</span><?= $isAdminPage('Customers.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Message.php" <?= $isAdminPage('Message.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-message" aria-hidden="true"></i> Messages <span class="sidebar-count message-badge" data-sidebar-count="messages" title="Unread customer messages" hidden>0</span><?= $isAdminPage('Message.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Services_admin.php" <?= $isAdminPage('Services_admin.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-ring" aria-hidden="true"></i> Services<?= $isAdminPage('Services_admin.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Payments.php" <?= $isAdminPage('Payments.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-credit-card" aria-hidden="true"></i> Payments <span class="sidebar-count" data-sidebar-count="payments" title="Pending payments" hidden>0</span><?= $isAdminPage('Payments.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Gallery.php" <?= $isAdminPage('Gallery.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-regular fa-images" aria-hidden="true"></i> Gallery<?= $isAdminPage('Gallery.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
            </nav>
            <p class="sidebar-label sidebar-label-bottom">PREFERENCES</p>
            <nav class="sidebar-menu" aria-label="Preferences">
                <a href="../../index.php" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> View customer site</a>
                <a href="Website_Content.php" <?= $isAdminPage('Website_Content.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-palette" aria-hidden="true"></i> Website Content &amp; Theme<?= $isAdminPage('Website_Content.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Settings.php" <?= $isAdminPage('Settings.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-gear" aria-hidden="true"></i> Settings<?= $isAdminPage('Settings.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Backup.php" <?= $isAdminPage('Backup.php') ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-database" aria-hidden="true"></i> Backup &amp; Recovery<?= $isAdminPage('Backup.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
                <a href="Logout.php" class="logout<?= $isAdminPage('Logout.php') ? ' active' : '' ?>" <?= $isAdminPage('Logout.php') ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Log out<?= $isAdminPage('Logout.php') ? ' <span class="nav-current" aria-hidden="true">â—</span>' : '' ?></a>
            </nav>
            <div class="sidebar-footer">
                <span class="status-dot" aria-hidden="true"></span>
                <span><strong>Workspace active</strong><small><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Â· Siargao</small></span>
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

            .sidebar-count[hidden] {
                display: none !important;
            }

            .sidebar-menu a .nav-current {
                margin-left: 4px;
            }

            .ida-notif-bell {
                position: fixed;
                right: 24px;
                bottom: 24px;
                z-index: 1080;
                display: grid;
                place-items: center;
                width: 56px;
                height: 56px;
                border: 0;
                border-radius: 50%;
                background: linear-gradient(145deg, #c7797d, #a95867);
                color: #fff;
                box-shadow: 0 12px 30px #67313e38;
                font-size: 19px;
                transition: transform .2s, box-shadow .2s;
            }

            .ida-notif-bell:hover {
                transform: translateY(-3px);
                box-shadow: 0 16px 34px #67313e4a;
            }

            .ida-notif-bell:focus-visible,
            .ida-notif-panel button:focus-visible {
                outline: 3px solid #d5a5a2;
                outline-offset: 3px;
            }

            .ida-notif-count {
                position: absolute;
                top: -4px;
                right: -5px;
                min-width: 20px;
                height: 20px;
                padding: 0 5px;
                border: 2px solid #fffaf7;
                border-radius: 20px;
                background: #8d3045;
                color: #fff;
                font: 700 10px/16px 'DM Sans', Arial, sans-serif;
            }

            .ida-notif-panel {
                position: fixed;
                right: 24px;
                bottom: 94px;
                z-index: 1080;
                display: none;
                width: min(410px, calc(100vw - 28px));
                max-height: min(590px, 70vh);
                overflow: hidden;
                border: 1px solid #ead8d2;
                border-radius: 20px;
                background: #fffdfa;
                color: #493b39;
                box-shadow: 0 22px 65px #38242630;
            }

            .ida-notif-panel.is-open {
                display: flex;
                flex-direction: column;
            }

            .ida-notif-heading {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 16px;
                padding: 19px 20px 15px;
            }

            .ida-notif-heading h2 {
                margin: 0;
                color: #503d3c;
                font: 600 21px/1.2 'Playfair Display', Georgia, serif;
            }

            .ida-notif-heading p {
                margin: 5px 0 0;
                color: #998681;
                font-size: 11px;
            }

            .ida-notif-close {
                display: grid;
                place-items: center;
                width: 34px;
                height: 34px;
                border: 1px solid #eee4df;
                border-radius: 10px;
                background: #fff;
                color: #816b67;
            }

            .ida-notif-toolbar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                padding: 0 18px 12px;
                border-bottom: 1px solid #f0e7e2;
            }

            .ida-notif-tabs {
                display: flex;
                gap: 5px;
            }

            .ida-notif-tab,
            .ida-notif-read-all {
                border: 0;
                border-radius: 9px;
                background: transparent;
                color: #8e7772;
                font: 600 11px 'DM Sans', Arial, sans-serif;
            }

            .ida-notif-tab {
                padding: 8px 10px;
            }

            .ida-notif-tab[aria-pressed="true"] {
                background: #f7e9e5;
                color: #87535b;
            }

            .ida-notif-read-all {
                padding: 8px 0 8px 8px;
                color: #a45e68;
                white-space: nowrap;
            }

            .ida-notif-read-all:disabled {
                opacity: .45;
                cursor: default;
            }

            .ida-notif-status {
                min-height: 0;
                padding: 0 20px;
                color: #9c7772;
                font-size: 11px;
            }

            .ida-notif-status:not(:empty) {
                padding-top: 10px;
            }

            .ida-notif-list {
                flex: 1 1 auto;
                min-height: 0;
                overflow-y: auto;
                padding: 7px 12px 13px;
                scrollbar-width: thin;
            }

            .ida-notif-card {
                display: grid;
                grid-template-columns: minmax(0, 1fr) auto;
                align-items: start;
                gap: 8px;
                margin: 6px 0;
                padding: 11px;
                border: 1px solid #f0e6e1;
                border-radius: 13px;
                background: #fff;
            }

            .ida-notif-card.is-unread {
                border-color: #e7c2c1;
                background: #fff8f6;
            }

            .ida-notif-card[data-tone="danger"] {
                border-left: 3px solid #c85458;
            }

            .ida-notif-card[data-tone="success"] {
                border-left: 3px solid #4f9a70;
            }

            .ida-notif-card[data-tone="message"] {
                border-left: 3px solid #5486b8;
            }

            .ida-notif-content {
                min-width: 0;
                padding: 0;
                border: 0;
                background: transparent;
                color: inherit;
                text-align: left;
            }

            .ida-notif-content strong {
                display: block;
                color: #51403e;
                font-size: 12px;
                font-weight: 700;
            }

            .ida-notif-content span {
                display: block;
                margin-top: 4px;
                color: #887b77;
                font-size: 11px;
                line-height: 1.45;
                overflow-wrap: anywhere;
            }

            .ida-notif-content time {
                display: block;
                margin-top: 6px;
                color: #aa9b96;
                font-size: 9px;
            }

            .ida-notif-actions {
                display: flex;
                gap: 4px;
            }

            .ida-notif-action {
                display: grid;
                place-items: center;
                width: 30px;
                height: 30px;
                border: 1px solid #f0e8e4;
                border-radius: 9px;
                background: #fff;
                color: #927d77;
            }

            .ida-notif-action:hover {
                background: #f8efec;
                color: #85585c;
            }

            .ida-notif-action.is-delete:hover {
                border-color: #e9c2c0;
                background: #fff0ef;
                color: #b6383d;
            }

            .ida-notif-empty {
                padding: 34px 20px;
                color: #968681;
                text-align: center;
                font-size: 12px;
            }

            .ida-notif-empty i {
                display: block;
                margin-bottom: 10px;
                color: #c99a94;
                font-size: 24px;
            }

            .ida-notif-toast {
                position: fixed;
                right: 24px;
                bottom: 94px;
                z-index: 1090;
                width: min(390px, calc(100vw - 28px));
                padding: 14px 16px;
                border: 1px solid #ead8d2;
                border-left: 4px solid #b97978;
                border-radius: 14px;
                background: #fffdfa;
                color: #493b39;
                box-shadow: 0 14px 38px #38242625;
                opacity: 0;
                transform: translateY(10px);
                transition: opacity .2s, transform .2s;
                cursor: pointer;
            }

            .ida-notif-toast.is-visible {
                opacity: 1;
                transform: translateY(0);
            }

            .ida-notif-toast strong,
            .ida-notif-toast span {
                display: block;
            }

            .ida-notif-toast strong {
                font-size: 12px;
            }

            .ida-notif-toast span {
                margin-top: 4px;
                color: #887b77;
                font-size: 11px;
            }

            .ida-notif-toast[data-tone="danger"] {
                border-left-color: #c85458;
            }

            .ida-notif-toast[data-tone="success"] {
                border-left-color: #4f9a70;
            }

            .ida-notif-toast[data-tone="message"] {
                border-left-color: #5486b8;
            }

            @media (max-width:575px) {
                .ida-notif-bell {
                    right: 16px;
                    bottom: 16px;
                }

                .ida-notif-panel,
                .ida-notif-toast {
                    right: 14px;
                    bottom: 84px;
                }

                .ida-notif-panel {
                    max-height: 72vh;
                }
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
                        archive.innerHTML = listView === 'archived' ?
                            '<i class="fa-solid fa-rotate-left" aria-hidden="true"></i>' :
                            '<i class="fa-regular fa-folder-open" aria-hidden="true"></i>';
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
                            headers: {
                                'X-CSRF-Token': csrf,
                                Accept: 'application/json'
                            },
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
                            headers: {
                                Accept: 'application/json'
                            }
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
                window.addEventListener('pagehide', () => window.clearInterval(refreshTimer), {
                    once: true
                });
                window.IslaAdminNotifications = {
                    refresh,
                    open: () => {
                        setOpen(true);
                        refresh();
                    }
                };
            })();
        </script>
        <main class="admin-page-content backup-page">
            <header class="admin-page-header">
                <div>
                    <h1>Backup &amp; Recovery</h1>
                    <p>Protect your wedding planner data and uploaded files</p>
                </div><span class="backup-secure"><i class="fa fa-shield-halved"></i> Admin protected</span>
            </header>
            <div class="backup-warning"><i class="fa fa-circle-info"></i>
                <div><strong>Before restoring:</strong> restoring an older database can overwrite newer bookings and payments. This build supports secure backup creation, download and integrity verification. Database restore is deliberately guided through phpMyAdmin after a safety backup.</div>
            </div>
            <section class="backup-options">
                <article><i class="fa fa-database"></i>
                    <h3>Database backup</h3>
                    <p>Export all detected MySQL base tables and records to SQL.</p><button data-type="database" class="backup-create">Create database backup</button>
                </article>
                <article><i class="fa fa-folder-open"></i>
                    <h3>Uploaded files</h3>
                    <p>Archive the uploads folder while retaining its folder structure.</p><button data-type="files" class="backup-create">Back up uploaded files</button>
                </article>
                <article><i class="fa fa-box-archive"></i>
                    <h3>Full project data</h3>
                    <p>Combine the database export, uploaded files and a manifest.</p><button data-type="full" class="backup-create">Create full backup</button>
                </article>
            </section>
            <section class="backup-reset-card" aria-labelledby="resetHeading">
                <div class="backup-reset-copy"><span class="backup-reset-badge"><i class="fa fa-triangle-exclamation"></i> Destructive action</span>
                    <h2 id="resetHeading">Reset System Test Data</h2>
                    <p>Clear customer accounts, bookings, booking items, payments, invitations and RSVP responses, messages, favorites, user settings, notifications, and booking history. Admin accounts, services, packages, gallery/catalog images, website content and testimonials will be preserved.</p>
                    <p><strong>A full database + uploads safety backup is created automatically before reset.</strong> Customer profile photos are removed; catalog and gallery images remain.</p>
                </div><button type="button" id="backupResetData" class="backup-reset-button"><i class="fa fa-broom"></i> Reset Test Data</button>
            </section>
            <section class="backup-history">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h2>Backup history</h2>
                        <p>Backups are stored in a private, access-blocked folder.</p>
                    </div><button class="backup-refresh" id="backupRefresh"><i class="fa fa-rotate"></i> Refresh</button>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Backup file</th>
                                <th>Created</th>
                                <th>Size</th>
                                <th>Integrity</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="backupRows">
                            <tr>
                                <td colspan="5">Loadingâ€¦</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <p class="backup-note"><strong>Automatic schedule:</strong> Local XAMPP does not run scheduled backups automatically. Configure Windows Task Scheduler to call a protected CLI script or schedule backups through your hosting control panel. No future backup is shown as successful until it actually runs.</p>
        </main>
    </div>
    <script>
        window.ISLA_ADMIN_CSRF = <?= json_encode(admin_csrf_token()) ?>;
    </script>
    <script>
        (() => {
            'use strict';
            const api = '../../api/admin_backup.php',
                csrf = window.ISLA_ADMIN_CSRF || '',
                body = document.getElementById('backupRows'),
                esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;'
                } [c]));
            async function call(url, opts = {}) {
                const r = await fetch(url, {
                    credentials: 'same-origin',
                    ...opts
                });
                if ((r.headers.get('content-type') || '').includes('application/json')) {
                    const d = await r.json();
                    if (!r.ok || !d.success) throw Error(d.message || 'Operation failed');
                    return d
                }
                if (!r.ok) throw Error('Download failed');
                return r.blob()
            }
            async function load() {
                const d = await call(api + '?action=list');
                body.innerHTML = d.backups.length ? d.backups.map(b => `<tr><td><strong>${esc(b.filename)}</strong></td><td>${esc(b.created)}</td><td>${(b.size/1048576).toFixed(2)} MB</td><td><span class="text-muted">Not yet verified</span></td><td><button class="backup-action" data-action="verify" data-file="${esc(b.filename)}" title="Verify"><i class="fa fa-shield-check"></i></button><button class="backup-action" data-action="download" data-file="${esc(b.filename)}" title="Download"><i class="fa fa-download"></i></button><button class="backup-action" data-action="restore" data-file="${esc(b.filename)}" title="Restore"><i class="fa fa-rotate-left"></i></button><button class="backup-action" data-action="delete" data-file="${esc(b.filename)}" title="Delete"><i class="fa fa-trash"></i></button></td></tr>`).join('') : '<tr><td colspan="5" class="text-center text-muted py-4">No backups created yet.</td></tr>'
            }
            document.querySelectorAll('.backup-create').forEach(btn => btn.addEventListener('click', async () => {
                const backupKind = btn.dataset.type;
                const title = backupKind === 'database' ? 'Create Database Backup?' :
                    backupKind === 'files' ? 'Back Up Uploaded Files?' : 'Create Full Backup?';
                const confirmLabel = backupKind === 'files' ? 'Back Up Files' : 'Create Backup';
                const confirmed = await window.IslaDeleteConfirm.confirm({
                    title,
                    description: 'This will create a backup archive in the private backups folder. Continue?',
                    confirmLabel,
                    requireWord: false,
                    icon: '<span aria-hidden="true">â–£</span>'
                });
                if (!confirmed) return;
                btn.disabled = true;
                const old = btn.textContent;
                btn.textContent = 'Creatingâ€¦';
                try {
                    const f = new FormData();
                    f.set('action', 'create');
                    f.set('type', btn.dataset.type);
                    const d = await call(api, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-Token': csrf
                        },
                        body: f
                    });
                    window.IslaUI.notice(d.message + ' (' + (d.size / 1048576).toFixed(2) + ' MB)');
                    await load()
                } catch (e) {
                    window.IslaUI.notice(e.message)
                } finally {
                    btn.disabled = false;
                    btn.textContent = old
                }
            }));
            body.addEventListener('click', async e => {
                const b = e.target.closest('button[data-action]');
                if (!b) return;
                const action = b.dataset.action,
                    file = b.dataset.file;
                try {
                    if (action === 'download') {
                        const blob = await call(api + '?action=download&file=' + encodeURIComponent(file));
                        const a = document.createElement('a');
                        a.href = URL.createObjectURL(blob);
                        a.download = file;
                        a.click();
                        URL.revokeObjectURL(a.href)
                    } else if (action === 'verify') {
                        const d = await call(api + '?action=verify&file=' + encodeURIComponent(file));
                        window.IslaUI.notice(d.message)
                    } else if (action === 'restore') {
                        const scope = await window.IslaDeleteConfirm.chooseScope({
                            title: 'Restore Backup?',
                            description: 'Choose what to restore from this backup. Restoring can overwrite newer data.'
                        });
                        if (!scope) return;
                        const confirmed = await window.IslaDeleteConfirm.confirm({
                            title: 'Confirm Backup Restore?',
                            description: `Restoring ${scope} can overwrite current data. A safety backup will be created first. Type RESTORE to continue.`,
                            confirmLabel: 'Restore Backup',
                            word: 'RESTORE',
                            icon: '<span aria-hidden="true">â†¶</span>'
                        });
                        if (!confirmed) return;
                        const f = new FormData();
                        f.set('action', 'restore');
                        f.set('file', file);
                        f.set('scope', scope);
                        f.set('confirm', 'RESTORE');
                        f.set('csrf_token', csrf);
                        const d = await call(api, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-Token': csrf
                            },
                            body: f
                        });
                        window.IslaUI.notice(d.message);
                        await load()
                    } else {
                        await window.IslaDeleteConfirm.run({
                            title: 'Delete Backup File?',
                            description: 'This permanently deletes the selected backup file. Ensure you have another usable backup.',
                            confirmLabel: 'Delete Backup',
                            word: 'DELETE'
                        }, async () => {
                            const f = new FormData();
                            f.set('action', 'delete');
                            f.set('file', file);
                            f.set('confirm_word', 'DELETE');
                            await call(api, {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-Token': csrf
                                },
                                body: f
                            });
                            await load()
                        })
                    }
                } catch (err) {
                    window.IslaUI.notice(err.message)
                }
            });
            const resetBtn = document.getElementById('backupResetData');
            if (resetBtn) {
                resetBtn.addEventListener('click', async () => {
                    if (!window.IslaDeleteConfirm) {
                        window.IslaUI.notice('The confirmation dialog is unavailable. Refresh the page and try again.');
                        return;
                    }
                    const firstConfirmed = await window.IslaDeleteConfirm.confirm({
                        title: 'Reset System Test Data?',
                        description: 'This clears customer accounts and transaction/test data. A full database and uploads backup will be created first. Type RESET ALL DATA to continue.',
                        confirmLabel: 'Continue to final confirmation',
                        word: 'RESET ALL DATA'
                    });
                    if (!firstConfirmed) return;
                    const finalConfirmed = await window.IslaDeleteConfirm.confirm({
                        title: 'Final Reset Confirmation',
                        description: 'Admin accounts, services, packages, gallery/catalog images, website content and testimonials will be preserved. This reset cannot be undone without restoring the safety backup. Type CLEAN SYSTEM to proceed.',
                        confirmLabel: 'Create Backup & Reset',
                        word: 'CLEAN SYSTEM'
                    });
                    if (!finalConfirmed) return;
                    resetBtn.disabled = true;
                    const old = resetBtn.innerHTML;
                    resetBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Backing up & resettingâ€¦';
                    try {
                        const f = new FormData();
                        f.set('action', 'reset_data');
                        f.set('confirm_word', 'RESET ALL DATA');
                        f.set('confirm_phrase', 'CLEAN SYSTEM');
                        const d = await call(api, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-Token': csrf
                            },
                            body: f
                        });
                        await load();
                        window.IslaDeleteConfirm.success(d.message + ' Safety backup: ' + d.safety_backup);
                    } catch (e) {
                        window.IslaDeleteConfirm.error(e.message || 'Reset failed. No data was cleared unless the server reports a partial reset.');
                    } finally {
                        resetBtn.disabled = false;
                        resetBtn.innerHTML = old;
                    }
                });
            }
            document.getElementById('backupRefresh').onclick = () => load().catch(e => window.IslaUI.notice(e.message));
            load().catch(e => body.innerHTML = `<tr><td colspan="5">${esc(e.message)}</td></tr>`);
        })();
        /* Isla De Amor â€” smooth theme switch motion. Kept inside existing page JS. */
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
                modal.innerHTML = `<section class="ida-delete-modal" role="dialog" aria-modal="true" aria-labelledby="ida-delete-title"><div class="ida-delete-icon"><span aria-hidden="true">âŒ«</span></div><h2 id="ida-delete-title">Delete Confirmation?</h2><p class="ida-delete-description"></p><div class="ida-delete-scope-wrap" hidden><label for="ida-restore-scope">Restore scope</label><select id="ida-restore-scope"><option value="database">Database</option><option value="files">Uploaded files</option><option value="full">Full backup</option></select></div><div class="ida-delete-typed-wrap" hidden><label for="ida-delete-word">Type <strong class="ida-delete-required-word"></strong> to confirm</label><input id="ida-delete-word" type="text" autocomplete="off" spellcheck="false"><small class="ida-delete-validation">Enter the exact confirmation word.</small></div><div class="ida-delete-actions"><button type="button" class="ida-delete-cancel">Keep / Cancel</button><button type="button" class="ida-delete-confirm" disabled><span class="ida-delete-btn-text">Confirm Delete</span><span class="ida-delete-spinner" hidden></span></button></div></section>`;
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
                    button.querySelector('.ida-delete-btn-text').textContent = 'Processingâ€¦';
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
                modal.querySelector('.ida-delete-icon').innerHTML = options.icon || '<span aria-hidden="true">âŒ«</span>';
                modal.querySelector('.ida-delete-confirm').className = 'ida-delete-confirm ' + (options.dangerClass || '');
                modal.querySelector('.ida-delete-btn-text').textContent = options.confirmLabel || 'Confirm Delete';
                modal.querySelector('.ida-delete-scope-wrap').hidden = !options.scopeSelect;
                modal.querySelector('.ida-delete-typed-wrap').hidden = !word;
                modal.querySelector('.ida-delete-required-word').textContent = word;
                modal.querySelector('#ida-delete-word').value = '';
                modal.querySelector('.ida-delete-validation').textContent = word ? 'Enter the exact confirmation word.' : '';
                modal.querySelector('.ida-delete-confirm').disabled = !!word;
                modal.hidden = false;
                document.body.classList.add('ida-delete-modal-open');
                requestAnimationFrame(() => {
                    modal.classList.add('is-open');
                    if (options.scopeSelect) modal.querySelector('#ida-restore-scope').focus();
                    else if (word) modal.querySelector('#ida-delete-word').focus();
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
                chooseScope: options => confirm({ ...options, requireWord: false, scopeSelect: true }).then(accepted => accepted ? modal.querySelector('#ida-restore-scope').value : null),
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
            document.head.appendChild(style);
            const bell = document.createElement('button');
            bell.className = 'ida-notif-bell';
            bell.type = 'button';
            bell.title = 'Notifications';
            bell.setAttribute('aria-label', 'Notifications');
            bell.innerHTML = 'â™¡<span class="ida-notif-count" hidden>0</span>';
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
                    b.innerHTML = `<strong>${esc(n.title)}</strong><span>${esc(n.body||'')} Â· ${esc(n.created_at||'')}</span>`;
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
           MERGED: Isla_Motion.js â€” scroll choreography and micro-interactions
           ============================================================ */
        /* Isla De Amor â€” scroll choreography and micro-interactions */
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
        /* Isla De Amor â€” smooth theme switch motion. Kept inside existing page JS. */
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
