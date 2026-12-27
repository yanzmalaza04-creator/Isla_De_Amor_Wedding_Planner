/* Isla De Amor delete-confirmation helper embedded in existing page JS */
/* Shared Isla De Amor confirmation dialog for irreversible actions. */
(function () {
  'use strict';
  if (window.IslaDeleteConfirm) return;
  const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  let modal = null, resolver = null, busy = false, runBusy = false;
  function toast(message, type) {
    let node = document.querySelector('.ida-global-toast');
    if (!node) { node = document.createElement('div'); node.className = 'ida-global-toast'; node.setAttribute('role','status'); document.body.appendChild(node); }
    node.textContent = String(message || ''); node.dataset.type = type || 'success'; node.classList.add('visible');
    clearTimeout(node._hideTimer); node._hideTimer = setTimeout(() => node.classList.remove('visible'), 3600);
  }
  function ensure() {
    if (modal) return;
    modal = document.createElement('div'); modal.className = 'ida-delete-overlay'; modal.hidden = true;
    modal.innerHTML = `<section class="ida-delete-modal" role="dialog" aria-modal="true" aria-labelledby="ida-delete-title"><div class="ida-delete-icon"><span aria-hidden="true">⌫</span></div><h2 id="ida-delete-title">Delete Confirmation?</h2><p class="ida-delete-description"></p><div class="ida-delete-typed-wrap" hidden><label for="ida-delete-word">Type <strong class="ida-delete-required-word"></strong> to confirm</label><input id="ida-delete-word" type="text" autocomplete="off" spellcheck="false"><small class="ida-delete-validation">Enter the exact confirmation word.</small></div><div class="ida-delete-actions"><button type="button" class="ida-delete-cancel">Keep / Cancel</button><button type="button" class="ida-delete-confirm" disabled><span class="ida-delete-btn-text">Confirm Delete</span><span class="ida-delete-spinner" hidden></span></button></div></section>`;
    document.body.appendChild(modal);
    const input = modal.querySelector('#ida-delete-word'), button = modal.querySelector('.ida-delete-confirm');
    input.addEventListener('input', () => { const word=modal.dataset.required||''; const valid=input.value.trim()===word; button.disabled=!valid||busy; modal.querySelector('.ida-delete-validation').textContent=valid?'Confirmation word accepted.':'The word must match exactly (case-sensitive).'; });
    modal.querySelector('.ida-delete-cancel').addEventListener('click', () => close(false));
    modal.addEventListener('click', e => { if (e.target===modal&&!busy) close(false); });
    modal.addEventListener('keydown', e => { if(e.key==='Escape'&&!busy)close(false); });
    button.addEventListener('click', () => { if(busy)return; const word=modal.dataset.required||''; if(word&&input.value.trim()!==word)return; busy=true; button.disabled=true; modal.querySelector('.ida-delete-cancel').disabled=true; button.querySelector('.ida-delete-btn-text').textContent='Processing…'; button.querySelector('.ida-delete-spinner').hidden=false; if(modal.dataset.keepOpen==='1'){const done=resolver;resolver=null;if(done)done(true);return;} close(true); });
  }
  function close(value) {
    if(!modal)return; const done=resolver;resolver=null;busy=false;modal.classList.remove('is-open');
    modal.querySelector('.ida-delete-confirm').disabled=true;modal.querySelector('.ida-delete-cancel').disabled=false;modal.querySelector('.ida-delete-spinner').hidden=true;modal.querySelector('.ida-delete-btn-text').textContent=modal.dataset.confirmLabel||'Confirm Delete';modal.querySelector('#ida-delete-word').value='';
    setTimeout(()=>{modal.hidden=true;document.body.classList.remove('ida-delete-modal-open');done(value);},180);
  }
  function confirm(options={}) {
    ensure(); if(resolver||runBusy)return Promise.resolve(false);
    const word=options.requireWord===false?'':(options.word||'DELETE');modal.dataset.required=word;modal.dataset.confirmLabel=options.confirmLabel||'Confirm Delete';modal.dataset.keepOpen=options.keepOpen?'1':'0';
    modal.querySelector('#ida-delete-title').textContent=options.title||'Delete Confirmation?';modal.querySelector('.ida-delete-description').textContent=options.description||'This action cannot be undone. Please review before continuing.';
    modal.querySelector('.ida-delete-icon').innerHTML=options.icon||'<span aria-hidden="true">⌫</span>';modal.querySelector('.ida-delete-confirm').className='ida-delete-confirm '+(options.dangerClass||'');modal.querySelector('.ida-delete-btn-text').textContent=options.confirmLabel||'Confirm Delete';modal.querySelector('.ida-delete-typed-wrap').hidden=!word;modal.querySelector('.ida-delete-required-word').textContent=word;modal.querySelector('#ida-delete-word').value='';modal.querySelector('.ida-delete-validation').textContent=word?'Enter the exact confirmation word.':'';modal.querySelector('.ida-delete-confirm').disabled=!!word;
    modal.hidden=false;document.body.classList.add('ida-delete-modal-open');requestAnimationFrame(()=>{modal.classList.add('is-open');if(word)modal.querySelector('#ida-delete-word').focus();else modal.querySelector('.ida-delete-cancel').focus();});
    return new Promise(resolve=>{resolver=resolve;});
  }
  async function run(options, action) { if(runBusy)return false; if(!await confirm({...options,keepOpen:true}))return false; runBusy=true; try{const result=await action();close(true);return result;}catch(error){close(false);toast(error?.message||'The action failed.','error');throw error;}finally{runBusy=false;} }
  window.IslaDeleteConfirm={confirm,run,success:message=>toast(message,'success'),error:message=>toast(message,'error')};
})();
/* Isla De Amor — customer notification center (kept in this page script). */
(() => {
  if (window.IslaGlobalNotifications) return;

  const api = '../../api/notifications.php';
  let csrf = '';
  let currentView = 'inbox';
  let baseline = true;
  let lastIds = new Set();
  let busy = false;

  const style = document.createElement('style');
  style.textContent = `
    .ida-notif-bell{position:fixed;right:24px;bottom:84px;z-index:1080;width:54px;height:54px;border:0;border-radius:50%;background:#d94f7d;color:#fff;box-shadow:0 8px 24px #b53a6240;font-size:20px;cursor:pointer}
    .ida-notif-count{position:absolute;top:-4px;right:-3px;min-width:20px;height:20px;padding:0 5px;border-radius:20px;background:#7b263f;color:#fff;font:700 11px/20px system-ui}
    body.dark-mode #idaNotificationBell span.ida-notif-count{border:2px solid #102d40!important;background:#dc3545!important;color:#fff!important}
    .ida-notif-panel{position:fixed;right:24px;bottom:146px;z-index:1080;display:none;width:min(390px,calc(100vw - 28px));max-height:min(65vh,620px);overflow:auto;padding:16px;border:1px solid #f1c9d6;border-radius:18px;background:#fffaf8;color:#513642;box-shadow:0 18px 48px #4c23302b}
    .ida-notif-panel.open{display:block}.ida-notif-head{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:12px}.ida-notif-head strong{font-size:16px}.ida-notif-head button,.ida-notif-tabs button,.ida-notif-actions button{border:0;border-radius:8px;padding:7px 10px;background:#f8e8ed;color:#8f3655;font:600 12px system-ui;cursor:pointer}
    .ida-notif-tabs{display:flex;gap:8px;margin-bottom:10px}.ida-notif-tabs button[aria-selected="true"]{background:#d94f7d;color:#fff}
    .ida-notif-status{margin:8px 0;color:#a12635;font-size:12px}.ida-notif-card{margin:8px 0;padding:11px;border:1px solid #f2dce2;border-radius:12px;background:#fff}.ida-notif-card.unread{border-color:#e9a7bd;background:#fff3f7}
    .ida-notif-card[data-tone="danger"],.ida-notif-toast[data-tone="danger"]{border-color:#dc3545;background:#fff0f0;color:#842029}.ida-notif-card[data-tone="success"],.ida-notif-toast[data-tone="success"]{border-color:#198754;background:#edfff3;color:#146c43}.ida-notif-card[data-tone="message"],.ida-notif-toast[data-tone="message"]{border-color:#0d6efd;background:#eef7ff;color:#084298}
    .ida-notif-open{display:block;width:100%;padding:0;border:0;background:transparent;color:inherit;text-align:left;cursor:pointer}.ida-notif-open strong{display:block;font-size:13px}.ida-notif-open span{display:block;margin-top:4px;font-size:12px;line-height:1.45;opacity:.82}
    .ida-notif-actions{display:flex;justify-content:flex-end;gap:7px;margin-top:9px}.ida-notif-actions button{padding:6px 9px}.ida-notif-actions .delete{background:#fde7e7;color:#a12635}
    .ida-notif-empty{padding:22px;text-align:center;color:#927783;font-size:13px}.ida-notif-toast{position:fixed;right:24px;bottom:146px;z-index:1090;width:min(390px,calc(100vw - 28px));padding:14px 16px;border:1px solid #f0c4d3;border-left:5px solid #d94f7d;border-radius:15px;background:#fffaf8;color:#513642;box-shadow:0 14px 36px #5a2d3929;opacity:0;transform:translateY(14px);transition:.25s;cursor:pointer}.ida-notif-toast.show{transform:translateY(0);opacity:1}.ida-notif-toast strong{display:block;margin-bottom:4px}.ida-notif-toast small{display:block;line-height:1.45}
    @media(max-width:575px){.ida-notif-bell,.ida-notif-panel,.ida-notif-toast{right:14px}.ida-notif-bell{bottom:84px}.ida-notif-panel,.ida-notif-toast{bottom:146px}}
  `;
  document.head.appendChild(style);

  const bell = document.createElement('button');
  bell.id = 'idaNotificationBell';
  bell.className = 'ida-notif-bell';
  bell.type = 'button';
  bell.setAttribute('aria-label', 'Open notifications');
  bell.setAttribute('aria-expanded', 'false');
  bell.innerHTML = '♡<span class="ida-notif-count" hidden>0</span>';

  const panel = document.createElement('section');
  panel.className = 'ida-notif-panel';
  panel.setAttribute('aria-label', 'Notification center');
  panel.innerHTML = `
    <div class="ida-notif-head">
      <strong>Notifications</strong>
      <button type="button" class="ida-notif-read">Mark all read</button>
    </div>
    <div class="ida-notif-tabs" role="tablist" aria-label="Notification folders">
      <button type="button" data-view="inbox" role="tab" aria-selected="true">Inbox</button>
      <button type="button" data-view="archived" role="tab" aria-selected="false">Archived</button>
    </div>
    <p class="ida-notif-status" role="status" hidden></p>
    <div class="ida-notif-list"></div>`;
  document.body.append(bell, panel);

  const count = bell.querySelector('.ida-notif-count');
  const list = panel.querySelector('.ida-notif-list');
  const status = panel.querySelector('.ida-notif-status');

  function showError(message) {
    status.textContent = message;
    status.hidden = false;
  }

  function clearError() {
    status.textContent = '';
    status.hidden = true;
  }

  function toneFor(notification) {
    const text = `${notification.type || ''} ${notification.title || ''} ${notification.body || ''}`.toLowerCase();
    if (/cancel|declin|reject|failed|refund|delet/.test(text)) return 'danger';
    if (/accept|confirm|approv|paid|complete|success/.test(text)) return 'success';
    if (/message|reply|inquiry|contact/.test(text)) return 'message';
    return 'general';
  }

  function openNotification(notification) {
    if (notification.link) window.location.href = notification.link;
  }

  function showToast(notification) {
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
    const toast = document.createElement('div');
    toast.className = 'ida-notif-toast';
    toast.dataset.tone = toneFor(notification);
    const title = document.createElement('strong');
    title.textContent = notification.title || 'Notification';
    const body = document.createElement('small');
    body.textContent = notification.body || '';
    toast.append(title, body);
    document.body.appendChild(toast);
    requestAnimationFrame(() => toast.classList.add('show'));
    toast.addEventListener('click', () => openNotification(notification), { once: true });
    window.setTimeout(() => {
      toast.classList.remove('show');
      window.setTimeout(() => toast.remove(), 300);
    }, 7000);
  }

  function render(rows) {
    list.innerHTML = '';
    if (!rows.length) {
      const empty = document.createElement('div');
      empty.className = 'ida-notif-empty';
      empty.textContent = currentView === 'archived' ? 'No archived notifications.' : 'No notifications yet.';
      list.appendChild(empty);
      return;
    }

    rows.forEach(notification => {
      const card = document.createElement('article');
      card.className = `ida-notif-card${Number(notification.is_read) ? '' : ' unread'}`;
      card.dataset.tone = toneFor(notification);

      const openButton = document.createElement('button');
      openButton.type = 'button';
      openButton.className = 'ida-notif-open';
      const title = document.createElement('strong');
      title.textContent = notification.title || 'Notification';
      const body = document.createElement('span');
      body.textContent = [notification.body || '', notification.created_at || ''].filter(Boolean).join(' · ');
      openButton.append(title, body);
      openButton.addEventListener('click', () => handleOpen(notification));

      const actions = document.createElement('div');
      actions.className = 'ida-notif-actions';
      const archiveButton = document.createElement('button');
      archiveButton.type = 'button';
      archiveButton.dataset.action = currentView === 'archived' ? 'restore' : 'archive';
      archiveButton.dataset.id = String(notification.id);
      archiveButton.textContent = currentView === 'archived' ? 'Restore' : 'Archive';
      const deleteButton = document.createElement('button');
      deleteButton.type = 'button';
      deleteButton.className = 'delete';
      deleteButton.dataset.action = 'delete';
      deleteButton.dataset.id = String(notification.id);
      deleteButton.textContent = 'Delete';
      actions.append(archiveButton, deleteButton);
      card.append(openButton, actions);
      list.appendChild(card);
    });
  }

  async function postAction(action, id) {
    const data = new FormData();
    data.append('action', action);
    if (id !== undefined) data.append('id', String(id));
    const response = await fetch(api, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'X-CSRF-Token': csrf, Accept: 'application/json' },
      body: data
    });
    const result = await response.json();
    if (!response.ok || !result.success) {
      throw new Error(result.message || 'The notification action could not be completed.');
    }
    return result;
  }

  async function handleOpen(notification) {
    try {
      clearError();
      if (!Number(notification.is_read)) {
        await postAction('read', notification.id);
        await refresh();
      }
      openNotification(notification);
    } catch (error) {
      showError(error.message);
    }
  }

  async function handleAction(button) {
    const action = button.dataset.action;
    try {
      if (action === 'delete' && !await window.IslaDeleteConfirm.confirm({
        title: 'Delete notification?',
        description: 'This notification will be permanently removed.',
        requireWord: false,
        confirmLabel: 'Delete permanently',
        dangerClass: 'danger'
      })) return;
      button.disabled = true;
      clearError();
      await postAction(action, button.dataset.id);
      await refresh();
    } catch (error) {
      showError(error.message);
      button.disabled = false;
    }
  }

  async function refresh() {
    if (busy || document.hidden) return;
    busy = true;
    try {
      const response = await fetch(`${api}?view=${encodeURIComponent(currentView)}`, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' }
      });
      const data = await response.json();
      if (!response.ok || !data.success) {
        throw new Error(data.message || 'Notifications could not be loaded.');
      }
      if (!data.signed_in) {
        bell.hidden = true;
        panel.hidden = true;
        return;
      }
      bell.hidden = false;
      panel.hidden = false;
      csrf = data.csrf_token || csrf;
      count.textContent = Number(data.unread) > 99 ? '99+' : String(Number(data.unread) || 0);
      count.hidden = Number(data.unread) === 0;
      const rows = Array.isArray(data.notifications) ? data.notifications : [];
      render(rows);
      clearError();
      if (currentView === 'inbox') {
        if (baseline) {
          lastIds = new Set(rows.map(item => String(item.id)));
          baseline = false;
        } else {
          rows.slice().reverse().forEach(notification => {
            const id = String(notification.id);
            if (!lastIds.has(id)) {
              lastIds.add(id);
              showToast(notification);
            }
          });
          if (lastIds.size > 100) lastIds = new Set(rows.map(item => String(item.id)));
        }
      }
    } catch (error) {
      showError(error.message);
    } finally {
      busy = false;
    }
  }

  bell.addEventListener('click', () => {
    const isOpen = panel.classList.toggle('open');
    bell.setAttribute('aria-expanded', String(isOpen));
    if (isOpen) refresh();
  });
  panel.querySelectorAll('.ida-notif-tabs [data-view]').forEach(button => {
    button.addEventListener('click', () => {
      currentView = button.dataset.view;
      panel.querySelectorAll('.ida-notif-tabs [data-view]').forEach(tab => {
        tab.setAttribute('aria-selected', String(tab === button));
      });
      panel.querySelector('.ida-notif-read').hidden = currentView !== 'inbox';
      refresh();
    });
  });
  panel.querySelector('.ida-notif-read').addEventListener('click', async () => {
    try {
      clearError();
      await postAction('read_all');
      await refresh();
    } catch (error) {
      showError(error.message);
    }
  });
  panel.addEventListener('click', event => {
    const button = event.target.closest('[data-action]');
    if (button && panel.contains(button)) handleAction(button);
  });
  document.addEventListener('click', event => {
    if (!panel.contains(event.target) && !bell.contains(event.target)) {
      panel.classList.remove('open');
      bell.setAttribute('aria-expanded', 'false');
    }
  });

  refresh();
  window.setInterval(refresh, 15000);
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) refresh();
  });
  window.IslaGlobalNotifications = { refresh };
})();

/* ============================================================
   ISLA DE AMOR — MY BOOKINGS SYSTEM
   Complete • Responsive • LocalStorage Compatible

   FEATURES:
   1. Load bookings from Book-Now.js
   2. Supports array and user-grouped object storage
   3. User-specific booking access
   4. Booking statistics
   5. Search and status filters
   6. Booking details modal
   7. Booking cancellation confirmation
   8. Admin notification support
   9. Automatic refresh without resetting filters
   10. Safe HTML output
============================================================ */

document.addEventListener("DOMContentLoaded", () => {
    "use strict";

    /* ========================================================
       1. CONFIGURATION
    ======================================================== */

    const STORAGE_KEY = "bookings";

    const sessionUser = window.islaCurrentUser && typeof window.islaCurrentUser === "object"
        ? window.islaCurrentUser : {};
    const userEmail = String(sessionUser.email || "").trim().toLowerCase();
    const currentUserId = String(sessionUser.id || "");
    const isLoggedIn = Boolean(sessionUser.id);

    /* ========================================================
       2. HTML ELEMENTS
    ======================================================== */

    const bookingContainer =
        document.getElementById("bookingContainer");

    const bookingList =
        document.getElementById("bookingList") ||
        bookingContainer;

    const emptyBookings =
        document.getElementById("emptyBookings");

    const bookingEmptyMessage =
        document.getElementById("bookingEmptyMessage");

    const bookingSearch =
        document.getElementById("bookingSearch");

    const filterButtons =
        document.querySelectorAll(".filter-btn");

    const totalBookingCount =
        document.getElementById("totalBookingCount");

    const pendingBookingCount =
        document.getElementById("pendingBookingCount");

    const confirmedBookingCount =
        document.getElementById("confirmedBookingCount");

    const cancelledBookingCount =
        document.getElementById("cancelledBookingCount");

    const bookingDetailsModal =
        document.getElementById("bookingDetailsModal");

    const bookingModalContent =
        document.getElementById("bookingModalContent");

    const closeBookingModal =
        document.getElementById("closeBookingModal");

    const printBookingButton =
        document.getElementById("printBookingDetails");

    const cancelBookingModal =
        document.getElementById("cancelBookingModal");

    const keepBookingBtn =
        document.getElementById("keepBookingBtn");

    const confirmCancelBookingBtn =
        document.getElementById("confirmCancelBookingBtn");

    /* ========================================================
       3. STATE
    ======================================================== */

    let activeFilter = "all";
    let searchQuery = "";
    let pendingCancellationId = null;
    // When the server API responds, its user-scoped rows are authoritative.
    // Do not re-filter them using possibly stale browser localStorage values.
    let databaseBookings = [];
    let bookingCsrfToken = "";

    /* ========================================================
       4. LOGIN CHECK
    ======================================================== */

    if (!isLoggedIn || !userEmail) {
        window.IslaUI.redirect("Login.php", "Please log in first to view your bookings.", "warning");
        return;
    }

    /* ========================================================
       5. GENERAL HELPERS
    ======================================================== */

    function normalizeText(value) {
        return String(value ?? "").trim();
    }

    function escapeHTML(value) {
        return String(value ?? "").replace(
            /[&<>"']/g,
            character => ({
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#39;"
            })[character]
        );
    }

    function bookingImageUrl(value) {
        const path = String(value || "").trim();
        if (!path) return "";
        try {
            const projectBase = new URL("../../", window.location.href);
            const isAbsoluteUrl = /^[a-z][a-z0-9+.-]*:/i.test(path) || path.startsWith("//");
            const image = isAbsoluteUrl
                ? new URL(path, window.location.href)
                : path.startsWith(projectBase.pathname)
                    ? new URL(path, window.location.origin)
                    : new URL(path.replace(/^\/+/, ""), projectBase);
            return image.origin === window.location.origin ? image.href : "";
        } catch (error) {
            return "";
        }
    }

    function renderBookingImage(path, label, className) {
        const src = bookingImageUrl(path);
        if (!src) return "";
        const description = String(label || "Booking photo");
        return `<img class="${escapeHTML(className || "booking-detail-image")} booking-image-preview-trigger" src="${escapeHTML(src)}" alt="${escapeHTML(description)}" loading="lazy" tabindex="0" role="button" title="Double-click to view full-size" aria-label="Double-click or press Enter to view full-size: ${escapeHTML(description)}">`;
    }

    const bookingImagePreview = document.createElement("div");
    bookingImagePreview.className = "booking-image-preview";
    bookingImagePreview.hidden = true;
    bookingImagePreview.setAttribute("aria-hidden", "true");
    bookingImagePreview.innerHTML =
        '<div class="booking-image-preview-backdrop"></div><section class="booking-image-preview-dialog" role="dialog" aria-modal="true" aria-label="Booking photo preview"><button type="button" class="booking-image-preview-close" aria-label="Close photo preview"><span aria-hidden="true">&times;</span></button><img class="booking-image-preview-full" alt=""><p class="booking-image-preview-caption"></p></section>';
    document.body.appendChild(bookingImagePreview);
    const bookingPreviewImage = bookingImagePreview.querySelector(".booking-image-preview-full");
    const bookingPreviewCaption = bookingImagePreview.querySelector(".booking-image-preview-caption");
    const bookingPreviewClose = bookingImagePreview.querySelector(".booking-image-preview-close");
    let bookingPreviewReturnFocus = null;
    let bookingPreviewCloseTimer = 0;

    function closeBookingImagePreview() {
        if (bookingImagePreview.hidden) return;
        bookingImagePreview.classList.remove("is-open");
        bookingImagePreview.setAttribute("aria-hidden", "true");
        document.body.classList.remove("booking-image-preview-open");
        window.clearTimeout(bookingPreviewCloseTimer);
        bookingPreviewCloseTimer = window.setTimeout(() => {
            bookingImagePreview.hidden = true;
            if (bookingPreviewReturnFocus?.isConnected) bookingPreviewReturnFocus.focus();
            bookingPreviewReturnFocus = null;
        }, 180);
    }

    function openBookingImagePreview(image) {
        const source = image.currentSrc || image.src;
        if (!source) return;
        window.clearTimeout(bookingPreviewCloseTimer);
        bookingPreviewReturnFocus = image;
        bookingPreviewImage.src = source;
        bookingPreviewImage.alt = image.alt || "Booking photo";
        bookingPreviewCaption.textContent = image.alt || "Booking photo";
        bookingImagePreview.hidden = false;
        bookingImagePreview.setAttribute("aria-hidden", "false");
        document.body.classList.add("booking-image-preview-open");
        window.requestAnimationFrame(() => bookingImagePreview.classList.add("is-open"));
        bookingPreviewClose.focus();
    }

    bookingImagePreview.addEventListener("click", event => {
        if (!(event.target instanceof Element)) return;
        if (
            event.target === bookingImagePreview ||
            event.target.classList.contains("booking-image-preview-backdrop") ||
            event.target.closest(".booking-image-preview-close")
        ) {
            closeBookingImagePreview();
        }
    });
    document.addEventListener("keydown", event => {
        if (!bookingImagePreview.hidden && event.key === "Escape") {
            closeBookingImagePreview();
            return;
        }
        if ((event.key === "Enter" || event.key === " ") && event.target instanceof Element) {
            const image = event.target.closest(
                "#bookingModalContent .booking-image-preview-trigger",
            );
            if (image) {
                event.preventDefault();
                openBookingImagePreview(image);
            }
        }
    });
    document.addEventListener("dblclick", event => {
        if (!(event.target instanceof Element)) return;
        const image = event.target.closest(
            "#bookingModalContent .booking-image-preview-trigger",
        );
        if (!image) return;
        event.preventDefault();
        openBookingImagePreview(image);
    });

    function getFirstValue(...values) {
        for (const value of values) {
            if (
                value !== undefined &&
                value !== null &&
                String(value).trim() !== ""
            ) {
                return value;
            }
        }

        return "";
    }

    function getBookingId(booking) {
        return normalizeText(
            getFirstValue(
                booking.id,
                booking.bookingId,
                booking.referenceId
            )
        );
    }

    function getBookingEmail(booking) {
        return normalizeText(
            getFirstValue(
                booking.userEmail,
                booking.email,
                booking.clientEmail
            )
        ).toLowerCase();
    }

    function getBookingOwnerId(booking) {
        return normalizeText(
            getFirstValue(
                booking.userId,
                booking.ownerId,
                booking.customerId
            )
        );
    }

    function getStatus(booking) {
        const rawStatus = normalizeText(
            getFirstValue(
                booking.status,
                booking.bookingStatus,
                "Pending"
            )
        ).toLowerCase();

        if (
            rawStatus === "approved" ||
            rawStatus === "confirm" ||
            rawStatus === "confirmed"
        ) {
            return "confirmed";
        }

        if (
            rawStatus === "cancelled" ||
            rawStatus === "canceled" ||
            rawStatus === "cancelled by user" ||
            rawStatus === "cancelled by admin" ||
            rawStatus === "canceled by user"
        ) {
            return "cancelled";
        }

        if (
            rawStatus === "completed" ||
            rawStatus === "complete"
        ) {
            return "completed";
        }

        return "pending";
    }

    function getStatusLabel(booking) {
        const status = getStatus(booking);

        const labels = {
            pending: "Pending",
            confirmed: "Confirmed",
            cancelled: "Cancelled",
            completed: "Completed"
        };

        return labels[status] || "Pending";
    }

    function formatTotal(total) {
        let amount = total;

        if (typeof amount === "string") {
            amount = amount.replace(/[^\d.-]/g, "");
        }

        amount = Number(amount);

        if (!Number.isFinite(amount)) {
            amount = 0;
        }

        return amount.toLocaleString("en-PH", {
            style: "currency",
            currency: "PHP",
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function formatDate(value) {
        const text = normalizeText(value);

        if (!text) {
            return "Not specified";
        }

        // Preserve date-only strings to avoid timezone shifts.
        const match = text.match(/^(\d{4})-(\d{2})-(\d{2})$/);

        if (match) {
            const [, year, month, day] = match;
            return `${month}/${day}/${year}`;
        }

        const date = new Date(text);

        if (Number.isNaN(date.getTime())) {
            return text;
        }

        return date.toLocaleDateString("en-PH", {
            year: "numeric",
            month: "long",
            day: "numeric"
        });
    }

    function formatList(value) {
        if (Array.isArray(value)) {
            return value
                .map(item => {
                    if (typeof item === "object" && item !== null) {
                        return getFirstValue(
                            item.name,
                            item.title,
                            item.label,
                            item.service
                        );
                    }

                    return item;
                })
                .filter(Boolean)
                .join(", ");
        }

        if (typeof value === "object" && value !== null) {
            return Object.values(value)
                .map(item => {
                    if (typeof item === "object" && item !== null) {
                        return getFirstValue(
                            item.name,
                            item.title,
                            item.label
                        );
                    }

                    return item;
                })
                .filter(Boolean)
                .join(", ");
        }

        return normalizeText(value);
    }

    function displayValue(value, fallback = "Not specified") {
        const text = normalizeText(value);
        return text || fallback;
    }

    /* ========================================================
       6. LOAD BOOKINGS
       Supports:
       A. Array:
          [{ id, email, status, ... }]

       B. Object grouped by email or user ID:
          { "email@example.com": [{ ... }] }
          { "user123": [{ ... }] }
    ======================================================== */

    function getUserBookings() {
        return databaseBookings;
    }

    function showNotification(message) {
        const notification = document.createElement("div");

        notification.className = "booking-notification";
        notification.setAttribute("role", "status");
        notification.textContent = message;

        Object.assign(notification.style, {
            position: "fixed",
            right: "20px",
            bottom: "20px",
            zIndex: "10000",
            maxWidth: "min(420px, calc(100vw - 40px))",
            padding: "14px 18px",
            borderRadius: "12px",
            background: "#173b45",
            color: "#ffffff",
            boxShadow: "0 8px 25px rgba(0,0,0,0.2)",
            fontSize: "14px",
            lineHeight: "1.5"
        });

        document.body.appendChild(notification);

        window.setTimeout(() => {
            notification.remove();
        }, 4500);
    }

    /* ========================================================
       10. STATISTICS
       Counts include cancelled bookings so that the dashboard
       reflects the user's complete booking history.
    ======================================================== */

    function updateStatistics(bookings) {
        const total = bookings.length;

        const pending = bookings.filter(
            booking => getStatus(booking) === "pending"
        ).length;

        const confirmed = bookings.filter(
            booking => getStatus(booking) === "confirmed"
        ).length;

        const cancelled = bookings.filter(
            booking => getStatus(booking) === "cancelled"
        ).length;

        if (totalBookingCount) {
            totalBookingCount.textContent = total;
        }

        if (pendingBookingCount) {
            pendingBookingCount.textContent = pending;
        }

        if (confirmedBookingCount) {
            confirmedBookingCount.textContent = confirmed;
        }

        if (cancelledBookingCount) {
            cancelledBookingCount.textContent = cancelled;
        }
    }

    /* ========================================================
       11. SEARCH AND FILTER
    ======================================================== */

    function matchesSearch(booking, query) {
        if (!query) {
            return true;
        }

        const searchableValues = [
            booking.id,
            booking.bookingId,
            booking.title,
            booking.name,
            booking.clientName,
            booking.email,
            booking.clientEmail,
            booking.selectedPackage,
            booking.package,
            booking.packageName,
            booking.venue,
            booking.gown,
            booking.suit,
            booking.location,
            booking.eventLocation,
            booking.weddingTheme,
            booking.theme,
            booking.status,
            booking.bookingStatus,
            booking.weddingDate,
            booking.total
        ];

        return searchableValues.some(value => {
            if (value && typeof value === "object") {
                value = formatList(value);
            }

            return normalizeText(value)
                .toLowerCase()
                .includes(query);
        });
    }

    function getVisibleBookings(bookings) {
        return bookings.filter(booking => {
            const status = getStatus(booking);

            const matchesFilter =
                activeFilter === "all" ||
                status === activeFilter;

            return (
                matchesFilter &&
                matchesSearch(booking, searchQuery)
            );
        });
    }

    function updateFilterButtons() {
        filterButtons.forEach(button => {
            const isActive =
                button.dataset.filter === activeFilter;

            button.classList.toggle("active", isActive);

            button.setAttribute(
                "aria-pressed",
                String(isActive)
            );
        });
    }

    /* ========================================================
       12. BOOKING CARD
    ======================================================== */

    function createBookingCard(booking) {
        const card = document.createElement("article");

        card.className = "booking-card";

        const id = getBookingId(booking);
        const status = getStatus(booking);
        const statusLabel = getStatusLabel(booking);

        const clientName = getFirstValue(
            booking.clientName,
            booking.name,
            booking.customerName,
            "Wedding Customer"
        );

        const selectedPackage = getFirstValue(
            booking.selectedPackage,
            booking.packageName,
            booking.package,
            booking.weddingPackage
        );

        const venue = getFirstValue(
            booking.venue,
            booking.selectedVenue
        );

        const gown = getFirstValue(
            booking.gown,
            booking.selectedGown
        );

        const suit = getFirstValue(
            booking.suit,
            booking.selectedSuit
        );

        const guests = getFirstValue(
            booking.guests,
            booking.guestCount,
            booking.numberOfGuests,
            0
        );

        const location = getFirstValue(
            booking.location,
            booking.eventLocation
        );

        const weddingTheme = getFirstValue(
            booking.weddingTheme,
            booking.theme
        );

        const foodPackages = formatList(
            getFirstValue(
                booking.foodPackages,
                booking.food,
                booking.foodServices
            )
        );

        const otherServices = formatList(
            getFirstValue(
                booking.otherServices,
                booking.services,
                booking.additionalServices
            )
        );

        const weddingDate = getFirstValue(
            booking.weddingDate,
            booking.eventDate,
            booking.date
        );

        const total = getFirstValue(
            booking.total,
            booking.totalPrice,
            booking.grandTotal,
            booking.amount,
            0
        );
        const packageFreebies = booking.packageFreebies || booking.bookingDetails?.weddingPackage?.freebies || [];
        const packageFreebiesHtml = Array.isArray(packageFreebies) && packageFreebies.length
            ? `<section class="booking-freebies-section"><strong>Package Freebies</strong><ul>${packageFreebies.map(value => `<li>${escapeHTML(value)}</li>`).join('')}</ul></section>`
            : '';
        const serviceFreebiesHtml = (Array.isArray(booking.items) ? booking.items : [])
            .filter(item => String(item.category || '').toLowerCase() !== 'packages' && Array.isArray(item.freebies) && item.freebies.length)
            .map(item => `<section class="booking-freebies-section"><strong>${escapeHTML(item.name)} — Service Freebies</strong><ul>${item.freebies.map(value => `<li>${escapeHTML(value)}</li>`).join('')}</ul></section>`)
            .join('');
        const exclusiveFreebies = booking.exclusiveFreebies || booking.bookingDetails?.exclusiveWeddingFreebies || [];
        const exclusiveFreebiesHtml = Array.isArray(exclusiveFreebies) && exclusiveFreebies.length
            ? `<section class="booking-freebies-section booking-exclusive-freebies"><strong>Exclusive Wedding Freebies</strong><ul>${exclusiveFreebies.map(value => `<li>${escapeHTML(value)}</li>`).join('')}</ul></section>`
            : '';
        const loveStoryText = getFirstValue(booking.loveStory, booking.bookingDetails?.loveStory, 'Not provided');
        const reservedCategories = new Set(['venues','gowns','suits','food','packages','services','add_ons','additional_services','honeymoon_experience','romantic_extras']);
        const customCategoryMarkup = (Array.isArray(booking.items) ? booking.items : [])
            .filter(item => item.category && !reservedCategories.has(String(item.category).toLowerCase()))
            .reduce((groups, item) => {
                const key = String(item.category).replace(/[_-]+/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
                (groups[key] ||= []).push(item.name);
                return groups;
            }, {});
        const customCategoryHtml = Object.entries(customCategoryMarkup).map(([category, names]) =>
            `<p><strong>${escapeHTML(category)}:</strong> ${escapeHTML(formatList(names))}</p>`
        ).join('');

        card.innerHTML = `
            <div class="booking-card-header">

                <div class="booking-card-title">
                    <h3>${escapeHTML(clientName)}</h3>

                    <p class="booking-reference">
                        Booking ID:
                        ${escapeHTML(id || "Not available")}
                    </p>
                </div>

                <span class="status ${escapeHTML(status)}">
                    ${escapeHTML(statusLabel)}
                </span>

            </div>

            <div class="booking-card-details">

                <p>
                    <strong>Wedding Package:</strong>
                    ${escapeHTML(displayValue(selectedPackage))}
                </p>
                ${packageFreebiesHtml}
                <p><strong>Client Email:</strong> ${escapeHTML(displayValue(booking.email, "Not available"))}</p>
                <p><strong>Client Phone:</strong> ${escapeHTML(displayValue(booking.phone, "Not available"))}</p>
                <p><strong>Wedding Type:</strong> ${escapeHTML(displayValue(booking.weddingType, "Not specified"))}</p>
                <p><strong>Wedding Time:</strong> ${escapeHTML(displayValue(booking.eventTime, "Not specified"))}</p>

                <p>
                    <strong>Wedding Venue:</strong>
                    ${escapeHTML(displayValue(venue, "Not selected"))}
                </p>

                <p>
                    <strong>Wedding Gown Collection:</strong>
                    ${escapeHTML(displayValue(gown, "Not selected"))}
                </p>

                <p>
                    <strong>Groom Suit Collection:</strong>
                    ${escapeHTML(displayValue(suit, "Not selected"))}
                </p>

                <p>
                    <strong>Guests:</strong>
                    ${escapeHTML(guests)}
                </p>

                <p>
                    <strong>Event Location:</strong>
                    ${escapeHTML(displayValue(location))}
                </p>

                <p>
                    <strong>Wedding Theme:</strong>
                    ${escapeHTML(displayValue(weddingTheme))}
                </p>

                <p>
                    <strong>Wedding Date:</strong>
                    ${escapeHTML(formatDate(weddingDate))}
                </p>

                <p>
                    <strong>Food Packages:</strong>
                    ${escapeHTML(displayValue(foodPackages, "None"))}
                </p>

                <p>
                    <strong>Additional Wedding Services:</strong>
                    ${escapeHTML(displayValue(otherServices, "None"))}
                </p>

                <p>
                    <strong>Honeymoon Experience:</strong>
                    ${escapeHTML(displayValue(formatList(booking.honeymoonExperience), "None"))}
                </p>

                <p>
                    <strong>Special Romantic Extras:</strong>
                    ${escapeHTML(displayValue(formatList(booking.romanticExtras), "None"))}
                </p>
                ${customCategoryHtml}

                <p>
                    <strong>Your Love Meter:</strong>
                    ${escapeHTML(Number(booking.loveMeter || booking.bookingDetails?.yourLoveMeter || 0))}%
                </p>

                ${serviceFreebiesHtml}
                ${exclusiveFreebiesHtml}

                <p class="booking-love-story">
                    <strong>Your Love Story:</strong>
                    ${escapeHTML(displayValue(loveStoryText, "Not provided"))}
                </p>

                <p>
                    <strong>Preferred Payment Method:</strong>
                    ${escapeHTML(displayValue(booking.paymentMethod))}
                </p>

                <p>
                    <strong>Reservation payment:</strong>
                    ${escapeHTML(displayValue(booking.reservationPaymentStatus, booking.bookingPaymentStatus || "Awaiting confirmation"))}
                </p>

                <p class="booking-total">
                    <strong>Total:</strong>
                    ${escapeHTML(formatTotal(total))}
                </p>

            </div>

            <div class="booking-card-actions">

                <button
                    type="button"
                    class="view-booking-btn"
                    data-id="${escapeHTML(id)}">

                    <i class="fas fa-eye"></i>
                    View Details

                </button>

                ${
                    status === "pending" ||
                    status === "confirmed"
                        ? `
                            <button
                                type="button"
                                class="cancel-btn"
                                data-id="${escapeHTML(id)}">

                                <i class="fas fa-calendar-xmark"></i>
                                Cancel Booking

                            </button>
                        `
                        : ""
                }

            </div>
        `;

        return card;
    }

    /* ========================================================
       13. EMPTY STATES
    ======================================================== */

    function showNoBookingsState(show) {
        if (emptyBookings) {
            emptyBookings.hidden = !show;
        }

        if (bookingContainer) {
            bookingContainer.hidden = show;
        }

        if (bookingEmptyMessage) {
            bookingEmptyMessage.hidden = true;
        }
    }

    function showNoSearchResults(show) {
        if (!bookingEmptyMessage) {
            return;
        }

        bookingEmptyMessage.hidden = !show;

        if (show) {
            bookingEmptyMessage.textContent =
                "No bookings match your search or selected filter.";
        }
    }

    /* ========================================================
       14. RENDER BOOKINGS
    ======================================================== */

    function renderBookings() {
        if (!bookingList) {
            console.error(
                "Booking list element #bookingList was not found."
            );

            return;
        }

        const allBookings = getUserBookings();

        updateStatistics(allBookings);
        updateFilterButtons();

        // Truly empty account.
        if (allBookings.length === 0) {
            bookingList.replaceChildren();

            showNoBookingsState(true);
            showNoSearchResults(false);

            return;
        }

        showNoBookingsState(false);

        const visibleBookings = getVisibleBookings(allBookings);

        bookingList.replaceChildren();

        if (visibleBookings.length === 0) {
            showNoSearchResults(true);
            return;
        }

        showNoSearchResults(false);

        // Newest bookings appear first.
        visibleBookings.slice().reverse().forEach(booking => {
            bookingList.appendChild(
                createBookingCard(booking)
            );
        });
    }

    /* ========================================================
       15. FIND A BOOKING BY ID
    ======================================================== */

    function findUserBookingById(id) {
        return getUserBookings().find(
            booking => getBookingId(booking) === String(id)
        );
    }

    /* ========================================================
       16. BOOKING DETAILS MODAL
    ======================================================== */

    function openBookingDetails(id) {
        const booking = findUserBookingById(id);
        if (!booking || !bookingModalContent || !bookingDetailsModal) {
            showNotification("Booking details could not be found.");
            return;
        }

        const bd = booking.bookingDetails || {};
        const wedding = bd.weddingDetails || {};
        const pkg = bd.weddingPackage || {};
        const selectedServices = Array.isArray(bd.selectedServices) ? bd.selectedServices : [];
        const fallbackItems = Array.isArray(booking.items) ? booking.items : [];
        const categoryNames = {
            venues: 'Wedding Venue', gowns: 'Wedding Gown Collection', suits: 'Groom Suit Collection',
            food: 'Food Packages', services: 'Additional Wedding Services', add_ons: 'Additional Wedding Services',
            additional_services: 'Additional Wedding Services', honeymoon_experience: 'Honeymoon Experience',
            romantic_extras: 'Special Romantic Extras', packages: 'Wedding Package'
        };
        const esc = escapeHTML;
        const val = (...values) => displayValue(getFirstValue(...values), 'Not specified');
        const renderList = values => {
            const list = Array.isArray(values) ? values : (values ? [values] : []);
            return list.length ? `<ul>${list.map(v => `<li>${esc(typeof v === 'object' ? (v.name || v.title || JSON.stringify(v)) : v)}</li>`).join('')}</ul>` : '';
        };
        const renderFreebies = (values, label) => {
            const list = Array.isArray(values) ? values : [];
            return list.length ? `<div class="booking-freebies-section"><strong>${esc(label)}</strong>${renderList(list)}</div>` : '';
        };
        const renderPackageFreebies = (values, label) => {
            const list = Array.isArray(booking.packageFreebieItems) && booking.packageFreebieItems.length
                ? booking.packageFreebieItems
                : (Array.isArray(values) ? values : []).map(name => {
                    const matchedService = selectedServices.find(item =>
                        String(item.name || "").trim().toLowerCase() === String(name || "").trim().toLowerCase()
                    );
                    return { name, image: matchedService?.image || "" };
                });
            if (!list.length) return "";
            return `<div class="booking-freebies-section booking-inclusions-section"><strong>${esc(label)}</strong><div class="booking-inclusion-grid">${list.map(item => {
                const name = typeof item === "string" ? item : String(item.name || "");
                const image = typeof item === "string" ? "" : item.image;
                return `<article class="booking-inclusion-card">${renderBookingImage(image, name, "booking-inclusion-image")}<span>${esc(name)}</span></article>`;
            }).join("")}</div></div>`;
        };
        const section = (title, rows) => `<section class="booking-detail-section"><h3>${esc(title)}</h3>${rows.filter(row => row && row.value !== '' && row.value !== null && row.value !== undefined).map(row => `<div class="booking-detail-row"><strong>${esc(row.label)}:</strong><span>${esc(row.value)}</span></div>`).join('')}</section>`;
        const formatFitDetails = fit => {
            if (!fit || typeof fit !== 'object') return 'Not provided';
            return [
                fit.size ? (fit.size === 'custom' ? 'Custom / not sure' : `Size ${fit.size}`) : '',
                fit.heightCm !== undefined && fit.heightCm !== null && fit.heightCm !== '' ? `${fit.heightCm} cm` : '',
                fit.weightKg !== undefined && fit.weightKg !== null && fit.weightKg !== '' ? `${fit.weightKg} kg` : ''
            ].filter(Boolean).join(' · ') || 'Not provided';
        };

        const packageName = val(booking.packageName, booking.package, pkg.name, 'Not selected');
        const packagePrice = pkg.price !== undefined ? formatTotal(pkg.price) : '';
        const packageImage = booking.packageImage || selectedServices.find(item => item.category === "packages")?.image || "";
        const gownName = val(booking.gown, bd.weddingGown);
        const suitName = val(booking.suit, bd.groomSuit);
        const packageSection = `<section class="booking-detail-section"><h3>Wedding Package</h3>${renderBookingImage(packageImage, `Wedding package: ${packageName}`, "booking-package-image")}<div class="booking-detail-row"><strong>${esc(packageName)}</strong><span>${esc(packagePrice || 'Selected package')}</span></div>${renderPackageFreebies(booking.packageFreebies || pkg.freebies, 'Package Freebies')}</section>`;

        const servicesToRender = selectedServices.length ? selectedServices : fallbackItems;
        const serviceSections = servicesToRender.map(item => {
            const name = item.name || item.item_name || 'Selected service';
            const category = categoryNames[item.category] || String(item.category || 'Wedding Service').replace(/[_-]+/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
            const image = renderBookingImage(item.image || item.image_path, `${category}: ${name}`, "booking-selected-service-image");
            const price = item.price ?? item.unit_price ?? item.line_total;
            const rows = [
                {label:'Category', value:category},
                {label:'Description', value:item.description || ''},
                {label:'Price', value:item.packageIncluded ? 'Included in package' : (price !== undefined && price !== null ? formatTotal(price) : '')},
                {label:'Quantity', value:item.quantity && Number(item.quantity) > 1 ? item.quantity : ''}
            ];
            return `<section class="booking-detail-section"><h3>${esc(category)}</h3>${image}<div class="booking-detail-row"><strong>${esc(name)}</strong><span>Selected Service</span></div>${rows.map(row => row.value ? `<div class="booking-detail-row"><strong>${esc(row.label)}:</strong><span>${esc(row.value)}</span></div>` : '').join('')}${renderFreebies(item.freebies, 'Service Freebies')}</section>`;
        }).join('') || `<section class="booking-detail-section"><h3>Wedding Services</h3><p>No additional services selected.</p></section>`;

        const exclusive = booking.exclusiveFreebies || bd.exclusiveWeddingFreebies || [];
        const exclusiveSection = renderFreebies(exclusive, 'Exclusive Wedding Freebies');
        const detailsSections = [
            section('Booking & Client Information', [
                {label:'Booking Reference', value:val(booking.bookingCode, booking.bookingId, booking.id)},
                {label:'Client Name', value:val(booking.clientName, booking.name)},
                {label:'Email', value:val(booking.email, booking.clientEmail, userEmail)},
                {label:'Phone', value:val(booking.phone, booking.clientPhone)},
                {label:'Booking Status', value:getStatusLabel(booking)},
                {label:'Preferred Payment Method', value:val(booking.paymentMethod, bd.preferredPaymentMethod)},
                {label:'Payment Status', value:val(booking.bookingPaymentStatus, booking.paymentStatus, 'Pending verification')},
                {label:'Verified Payments', value:booking.verifiedPaymentTotal !== undefined ? formatTotal(booking.verifiedPaymentTotal) : ''},
                {label:'Balance', value:booking.paymentBalance === null ? 'Under review' : (booking.paymentBalance !== undefined ? formatTotal(booking.paymentBalance) : '')}
            ]),
            section('Wedding Details', [
                {label:'Wedding Type', value:val(booking.weddingType, wedding.type)},
                {label:'Wedding Date', value:formatDate(booking.weddingDate || wedding.date)},
                {label:'Wedding Time', value:val(booking.eventTime, wedding.time)},
                {label:'Guests', value:val(booking.guests, booking.guestCount, wedding.guests, 0)},
                {label:'Wedding Venue', value:val(booking.venue, bd.weddingVenue)},
                {label:'Preferred Location', value:val(booking.location, wedding.location)},
                {label:'Wedding Theme', value:val(booking.weddingTheme, booking.theme, bd.weddingTheme)}
            ]),
            section('Gown & Suit Fitting', [
                {label:'Gown Size / Measurements', value:gownName ? formatFitDetails(bd.weddingGownFit) : ''},
                {label:'Suit Size / Measurements', value:suitName ? formatFitDetails(bd.groomSuitFit) : ''}
            ]),
            section('Other Booking Selections', [
                {label:'Wedding Gown Collection', value:gownName},
                {label:'Groom Suit Collection', value:suitName},
                {label:'Your Love Meter', value:`${Number(booking.loveMeter || bd.yourLoveMeter || 0)}%`},
                {label:'Estimated Wedding Investment', value:formatTotal(booking.estimatedWeddingInvestment ?? booking.total)}
            ]),
            section('Your Love Story', [
                {label:'Story', value:val(booking.loveStory, bd.loveStory, 'No story provided')}
            ])
        ].join('');

        bookingModalContent.innerHTML = `${detailsSections}${packageSection}${serviceSections}${exclusiveSection}`;
        if (printBookingButton) {
            printBookingButton.dataset.bookingId = String(booking.id ?? booking.bookingId);
        }
        bookingDetailsModal.classList.add('active');
        bookingDetailsModal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
    }

    async function printBookingDetails(id) {
        const booking = findUserBookingById(id);
        if (!booking || !bookingModalContent) {
            showNotification("Booking details could not be found.");
            return;
        }
        try {
            const response = await fetch("../../api/homepage_content.php", {
                credentials: "same-origin",
                headers: { Accept: "application/json" },
                cache: "no-store",
            });
            const brand = await response.json();
            if (!response.ok || !brand.success || !brand.settings) {
                throw new Error(brand.message || "Current website information could not be loaded.");
            }

            const settings = brand.settings;
            const siteName = typeof settings.site_name === "string" ? settings.site_name.trim() : "";
            const siteLogo = bookingImageUrl(brand.logo_url || "");
            if (!siteName || !siteLogo) {
                throw new Error("The current website title or logo is missing from admin settings.");
            }

            const location = [
                settings.contact_location_line1,
                settings.contact_location_line2,
                settings.contact_location_line3,
            ].filter(value => typeof value === "string" && value.trim()).map(value => value.trim()).join(", ");
            const contact = [
                settings.contact_phone_1,
                settings.contact_phone_2,
                settings.contact_email_1,
                settings.contact_email_2,
            ].filter(value => typeof value === "string" && value.trim()).map(value => value.trim()).join(" · ");
            const brandInfo = [location, contact]
                .filter(Boolean)
                .map(line => `<small>${escapeHTML(line)}</small>`)
                .join("");
            const reference = booking.bookingCode || booking.bookingId || booking.id || "";
            const printedAt = new Intl.DateTimeFormat("en-PH", {
                dateStyle: "long",
                timeStyle: "short",
            }).format(new Date());

            const printDocumentHtml = `<!doctype html>
            <html lang="en">
            <head>
              <meta charset="utf-8">
              <meta name="viewport" content="width=device-width,initial-scale=1">
              <title>${escapeHTML(siteName)} · Booking ${escapeHTML(reference)}</title>
              <style>
                *{box-sizing:border-box}
                body{max-width:980px;margin:32px auto;padding:0 24px;color:#40343a;font:14px/1.55 "DM Sans",Arial,sans-serif}
                .print-brand{display:flex;align-items:center;gap:14px;padding-bottom:18px;border-bottom:2px solid #c7a66a}
                .print-brand img{width:64px;height:64px;object-fit:contain}
                .print-brand strong{display:block;color:#593b49;font:600 23px/1.2 Georgia,serif}
                .print-brand small{display:block;margin-top:5px;color:#786b73;font-size:10px;line-height:1.5}
                .print-heading{display:flex;justify-content:space-between;gap:20px;margin:24px 0}
                .print-heading h1{margin:0 0 5px;color:#593b49;font:600 26px/1.2 Georgia,serif}
                .print-heading p{margin:0;color:#786b73}
                .booking-detail-section{margin:14px 0;padding:16px;border:1px solid #eadfe2;border-radius:12px;break-inside:avoid}
                .booking-detail-section h3{margin:0 0 10px;color:#8f3655;font:600 17px Georgia,serif}
                .booking-detail-row{display:flex;justify-content:space-between;gap:14px;padding:7px 0;border-bottom:1px solid #f1e9eb}
                .booking-detail-row:last-child{border-bottom:0}
                .booking-detail-row span{text-align:right}
                .booking-detail-image{display:block;width:min(100%,360px);max-height:230px;margin:0 0 12px;border-radius:10px;object-fit:cover}
                .booking-inclusion-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-top:10px}
                .booking-inclusion-card{overflow:hidden;border:1px solid #eadfe2;border-radius:10px;background:#fff}
                .booking-inclusion-card img{display:block;width:100%;height:130px;object-fit:cover}
                .booking-inclusion-card span{display:block;padding:8px;color:#593b49;font-size:11px}
                .booking-freebies-section{margin-top:12px;padding-top:10px;border-top:1px solid #eadfe2}
                .booking-freebies-section strong{color:#8f3655}
                .booking-freebies-section ul{margin:8px 0 0;padding-left:20px}
                .print-footer{margin-top:28px;padding-top:12px;border-top:1px solid #eadfe2;color:#786b73;font-size:11px}
                @media print{body{margin:12mm auto;padding:0}.print-heading{break-inside:avoid}}
                @media(max-width:600px){body{margin:16px;padding:0}.booking-inclusion-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
              </style>
            </head>
            <body>
              <header class="print-brand"><img src="${escapeHTML(siteLogo)}" alt="${escapeHTML(siteName)} logo"><span><strong>${escapeHTML(siteName)}</strong>${brandInfo}</span></header>
              <div class="print-heading"><div><h1>Wedding Booking Details</h1><p>Reservation reference: <strong>${escapeHTML(reference)}</strong></p></div><p>Printed ${escapeHTML(printedAt)}</p></div>
              <main>${bookingModalContent.innerHTML}</main>
              <footer class="print-footer"><strong>${escapeHTML(siteName)}</strong>${location ? ` · ${escapeHTML(location)}` : ""}${contact ? `<br>${escapeHTML(contact)}` : ""}<br>Printed ${escapeHTML(printedAt)}</footer>
            </body>
            </html>`;
            const printFrame = document.createElement("iframe");
            printFrame.title = "Booking print view";
            printFrame.setAttribute("aria-hidden", "true");
            printFrame.tabIndex = -1;
            printFrame.style.cssText = "position:fixed;right:0;bottom:0;width:0;height:0;border:0;";
            printFrame.addEventListener("load", async () => {
                const printWindow = printFrame.contentWindow;
                const printDocument = printFrame.contentDocument;
                if (!printWindow || !printDocument) {
                    printFrame.remove();
                    showNotification("The booking print view could not be prepared.");
                    return;
                }

                try {
                    const images = Array.from(printDocument.images);
                    const logoImage = printDocument.querySelector(".print-brand img");
                    if (logoImage) await logoImage.decode();
                    await Promise.all(images
                        .filter(image => image !== logoImage)
                        .map(image => image.decode().catch(() => undefined)));

                    printWindow.addEventListener("afterprint", () => printFrame.remove(), { once: true });
                    printWindow.focus();
                    printWindow.print();
                    window.setTimeout(() => printFrame.remove(), 60000);
                } catch (error) {
                    printFrame.remove();
                    showNotification(error.message || "The booking print view could not be prepared.");
                }
            }, { once: true });
            document.body.appendChild(printFrame);
            printFrame.srcdoc = printDocumentHtml;
        } catch (error) {
            showNotification(error.message || "Updated website information could not be loaded for printing.");
        }
    }

    function closeDetailsModal() {
        if (!bookingDetailsModal) {
            return;
        }

        bookingDetailsModal.classList.remove("active");
        bookingDetailsModal.setAttribute("aria-hidden", "true");

        if (
            !cancelBookingModal ||
            cancelBookingModal.getAttribute("aria-hidden") !== "false"
        ) {
            document.body.classList.remove("modal-open");
        }
    }

    /* ========================================================
       17. CANCELLATION MODAL
    ======================================================== */

    async function openCancellationModal(id) {
        const booking=findUserBookingById(id);
        if(!booking){showNotification("Booking could not be found.");return;}
        const status=getStatus(booking);
        if(status!=="pending"&&status!=="confirmed"){showNotification("Only pending or confirmed bookings can be cancelled.");return;}
        pendingCancellationId=String(id);
        try { await window.IslaDeleteConfirm.run({title:"Cancel Booking?",description:"Your booking will be cancelled and the date may become available to others. Refunds are handled manually and may be reduced by previously agreed non-refundable booking costs. Review the refund information in My Bookings and contact our team to request a refund. Type CANCEL to confirm.",confirmLabel:"Cancel Booking",word:"CANCEL"},()=>cancelBooking(pendingCancellationId)); }
        finally { pendingCancellationId=null; }
    }

    function closeCancellationModal() {
        if (!cancelBookingModal) {
            return;
        }

        cancelBookingModal.classList.remove("active");
        cancelBookingModal.setAttribute("aria-hidden", "true");

        pendingCancellationId = null;

        if (
            !bookingDetailsModal ||
            bookingDetailsModal.getAttribute("aria-hidden") !== "false"
        ) {
            document.body.classList.remove("modal-open");
        }
    }

    /* ========================================================
       18. CANCEL BOOKING
    ======================================================== */

    async function cancelBooking(id) {
        const booking = findUserBookingById(id);
        if (!booking) { showNotification("Booking could not be found."); return; }
        const status = getStatus(booking);
        if (status !== "pending" && status !== "confirmed") { showNotification("Only pending or confirmed bookings can be cancelled."); return; }
        try {
            const form = new URLSearchParams({action:"cancel",id:String(id),csrf_token:bookingCsrfToken,confirm_word:"CANCEL"});
            const response = await fetch(BOOKINGS_API,{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/x-www-form-urlencoded","X-CSRF-Token":bookingCsrfToken,Accept:"application/json"},body:form.toString()});
            const result = await response.json();
            if (!response.ok || !result || !result.success) throw new Error(result?.message || "Cancellation failed. Please try again.");
            await syncBookingsFromDatabase();
            window.IslaGlobalNotifications?.refresh();
            closeCancellationModal();
            showNotification(result.message || "Your booking has been cancelled.");
        } catch(error) {
            closeCancellationModal();
            showNotification(error.message || "Unable to cancel your booking. Please try again.");
        }
    }

    /* ========================================================
       19. SEARCH EVENTS
    ======================================================== */

    if (bookingSearch) {
        bookingSearch.addEventListener("input", () => {
            searchQuery = bookingSearch.value
                .trim()
                .toLowerCase();

            renderBookings();
        });
    }

    /* ========================================================
       20. FILTER EVENTS
    ======================================================== */

    filterButtons.forEach(button => {
        button.addEventListener("click", () => {
            activeFilter = button.dataset.filter || "all";
            renderBookings();
        });
    });

    /* ========================================================
       21. BOOKING LIST BUTTON EVENTS
    ======================================================== */

    if (bookingList) {
        bookingList.addEventListener("click", event => {
            const viewButton = event.target.closest(
                ".view-booking-btn"
            );

            const cancelButton = event.target.closest(
                ".cancel-btn"
            );

            if (viewButton) {
                openBookingDetails(viewButton.dataset.id);
                return;
            }

            if (cancelButton) {
                openCancellationModal(cancelButton.dataset.id);
            }
        });
    }

    /* ========================================================
       22. MODAL EVENTS
    ======================================================== */

    if (closeBookingModal) {
        closeBookingModal.addEventListener(
            "click",
            closeDetailsModal
        );
    }

    if (printBookingButton) {
        printBookingButton.addEventListener("click", () => {
            printBookingDetails(printBookingButton.dataset.bookingId);
        });
    }

    if (bookingDetailsModal) {
        bookingDetailsModal.addEventListener("click", event => {
            if (event.target === bookingDetailsModal) {
                closeDetailsModal();
            }
        });
    }

    if (keepBookingBtn) {
        keepBookingBtn.addEventListener(
            "click",
            closeCancellationModal
        );
    }

    if (confirmCancelBookingBtn) {
        confirmCancelBookingBtn.addEventListener("click", () => {
            if (!pendingCancellationId) {
                closeCancellationModal();
                return;
            }

            const id = pendingCancellationId;
            cancelBooking(id);
        });
    }

    if (cancelBookingModal) {
        cancelBookingModal.addEventListener("click", event => {
            if (event.target === cancelBookingModal) {
                closeCancellationModal();
            }
        });
    }

    document.addEventListener("keydown", event => {
        if (event.key !== "Escape") {
            return;
        }

        closeDetailsModal();
        closeCancellationModal();
    });

    /* ========================================================
       23. ADMIN BOOKING UPDATE NOTIFICATIONS
    ======================================================== */

    function checkBookingUpdates() {
        const bookings = getUserBookings();

        bookings.forEach(booking => {
            const id = getBookingId(booking);

            if (!id) {
                return;
            }

            const key = `booking_notification_${id}`;
            const notification = localStorage.getItem(key);

            if (!notification) {
                return;
            }

            if (notification === "Confirmed") {
                showNotification(
                    `Your booking "${getFirstValue(
                        booking.title,
                        booking.selectedPackage,
                        booking.packageName,
                        "Wedding Booking"
                    )}" has been confirmed by the admin.`
                );

                localStorage.removeItem(key);
            } else if (notification === "Cancelled") {
                showNotification(
                    `Your booking "${getFirstValue(
                        booking.title,
                        booking.selectedPackage,
                        booking.packageName,
                        "Wedding Booking"
                    )}" has been cancelled by the admin.`
                );

                localStorage.removeItem(key);
            }
        });

        try {
            const deleted = JSON.parse(
                localStorage.getItem("deletedBookingNotification") || "null"
            );

            if (
                deleted &&
                normalizeText(deleted.email).toLowerCase() === userEmail
            ) {
                showNotification(
                    `Your booking "${getFirstValue(
                        deleted.title,
                        "Wedding Booking"
                    )}" was deleted by the admin.`
                );

                localStorage.removeItem(
                    "deletedBookingNotification"
                );
            }
        } catch (error) {
            console.warn(
                "Could not read the deletion notification:",
                error
            );
        }
    }

    /* ========================================================
       24. CROSS-TAB STORAGE UPDATES
    ======================================================== */

    window.addEventListener("storage", event => {
        if (
            event.key === STORAGE_KEY ||
            event.key === "booking_notification" ||
            event.key === "deletedBookingNotification"
        ) {
            checkBookingUpdates();
            renderBookings();
        }
    });

    const BOOKINGS_API = window.location.pathname.indexOf("/pages/") !== -1
        ? "../../api/bookings.php"
        : "api/bookings.php";
    const CUSTOMER_PAYMENTS_API = window.location.pathname.indexOf("/pages/") !== -1
        ? "../../api/customer_payments.php"
        : "api/customer_payments.php";
    const customerPaymentForm = document.getElementById("customerPaymentForm");
    const customerPaymentRows = document.getElementById("customerPaymentRows");
    const customerPaymentBooking = document.getElementById("customerPaymentBooking");
    const customerPaymentMessage = document.getElementById("customerPaymentMessage");
    let customerPayments = [];

    function renderCustomerPaymentOptions() {
        if (!customerPaymentForm || !customerPaymentBooking) return;
        const pendingProofs = new Set(customerPayments
            .filter(payment => payment.status === "pending" && payment.has_receipt)
            .map(payment => String(payment.booking_id)));
        const options = getUserBookings().filter(booking => {
            const method = String(booking.paymentMethod || "");
            const balance = Number(booking.paymentBalance);
            return ["pending", "confirmed"].includes(getStatus(booking))
                && ["GCash", "Bank Transfer"].includes(method)
                && booking.paymentBalance !== null
                && Number.isFinite(balance) && balance > 0
                && !pendingProofs.has(String(booking.id));
        });
        customerPaymentBooking.innerHTML = '<option value="">Select a booking</option>' + options.map(booking =>
            `<option value="${escapeHTML(booking.id)}">${escapeHTML(booking.bookingCode || booking.bookingId || `Booking #${booking.id}`)} · balance ${escapeHTML(formatTotal(booking.paymentBalance))}</option>`
        ).join("");
        customerPaymentForm.hidden = options.length === 0;
    }

    function renderCustomerPayments(rows) {
        if (!customerPaymentRows) return;
        if (!rows.length) {
            customerPaymentRows.innerHTML = '<tr><td colspan="12">No payment records yet. Payment records will appear after you submit a booking.</td></tr>';
            return;
        }
        customerPaymentRows.innerHTML = rows.map(payment => {
            const receipt = payment.has_receipt
                ? `<a href="../../api/admin_payment_receipt.php?payment_id=${encodeURIComponent(String(payment.id))}" target="_blank" rel="noopener">View receipt</a>`
                : "Not submitted";
            const balance = payment.balance === null ? "Under review" : formatTotal(payment.balance);
            return `<tr>
                <td>${escapeHTML(payment.reference_code || "—")}</td>
                <td>${escapeHTML(payment.booking_code || "—")}</td>
                <td>${escapeHTML(formatTotal(payment.amount))}</td>
                <td>${payment.verified_record_amount === null ? "Pending review" : escapeHTML(formatTotal(payment.verified_record_amount))}</td>
                <td>${payment.refunded_amount === null ? "—" : escapeHTML(formatTotal(payment.refunded_amount))}</td>
                <td>${escapeHTML(formatTotal(payment.booking_total))}</td>
                <td>${escapeHTML(formatTotal(payment.verified_total))}</td>
                <td>${escapeHTML(balance)}</td>
                <td>${escapeHTML(payment.payment_method || "—")}</td>
                <td>${escapeHTML(String(payment.status || "pending").replace(/_/g, " "))}</td>
                <td>${escapeHTML(payment.created_at || "")}</td>
                <td>${receipt}</td>
            </tr>`;
        }).join("");
    }

    async function loadCustomerPayments() {
        if (!customerPaymentRows) return;
        try {
            const response = await fetch(CUSTOMER_PAYMENTS_API, {
                credentials: "same-origin",
                headers: { Accept: "application/json" },
                cache: "no-store"
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || "Payment history could not be loaded.");
            customerPayments = Array.isArray(result.payments) ? result.payments : [];
            renderCustomerPayments(customerPayments);
            renderCustomerPaymentOptions();
        } catch (error) {
            customerPaymentRows.innerHTML = `<tr><td colspan="12">${escapeHTML(error.message || "Payment history could not be loaded. Refresh and try again.")}</td></tr>`;
        }
    }

    if (customerPaymentForm) {
        customerPaymentForm.addEventListener("submit", async event => {
            event.preventDefault();
            if (!customerPaymentForm.reportValidity()) return;
            const submit = document.getElementById("customerPaymentSubmit");
            const formData = new FormData(customerPaymentForm);
            formData.set("action", "submit_receipt");
            const csrf = bookingCsrfToken || document.querySelector('meta[name="csrf-token"]')?.content || "";
            try {
                submit.disabled = true;
                customerPaymentMessage.textContent = "Submitting payment proof…";
                const response = await fetch(CUSTOMER_PAYMENTS_API, {
                    method: "POST",
                    credentials: "same-origin",
                    headers: { "X-CSRF-Token": csrf, Accept: "application/json" },
                    body: formData
                });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || "Payment proof could not be submitted.");
                customerPaymentForm.reset();
                customerPaymentMessage.textContent = result.message || "Payment proof submitted for admin verification.";
                await Promise.all([loadCustomerPayments(), syncBookingsFromDatabase()]);
                window.IslaGlobalNotifications?.refresh();
            } catch (error) {
                customerPaymentMessage.textContent = error.message || "Payment proof could not be submitted.";
            } finally {
                submit.disabled = false;
            }
        });
    }

    function syncBookingsFromDatabase() {
        return fetch(BOOKINGS_API + "?list=1", {
            credentials: "same-origin",
            headers: { Accept: "application/json" }
        })
            .then(response => response.json())
            .then(data => {
                if (!data || !data.success || data.signed_in !== true) {
                    databaseBookings = [];
                    renderBookings();
                    return;
                }

                const rows = (data.bookings || []).map(booking => ({
                    ...booking,
                    userEmail: booking.email || booking.userEmail || "",
                    userId: String(booking.userId || currentUserId || "")
                }));

                // API already enforces ownership with bookings.user_id = session user.
                // Render these rows directly so stale localStorage email/ID cannot hide them.
                bookingCsrfToken = String(data.csrf_token || bookingCsrfToken || "");
                databaseBookings = rows;
                renderCustomerPaymentOptions();


                if (rows.length && rows[0].email) {
                    localStorage.setItem("userEmail", rows[0].email);
                }

                renderBookings();
            })
            .catch(error => {
                console.warn("Bookings could not be synced from the database:", error);
            });
    }

    window.islaBookingsSync = syncBookingsFromDatabase;

    checkBookingUpdates();
    renderBookings();
    loadCustomerPayments();
    syncBookingsFromDatabase();

    window.addEventListener("focus", syncBookingsFromDatabase);
    window.addEventListener("pageshow", event => {
        if (event.persisted) syncBookingsFromDatabase();
    });
});
