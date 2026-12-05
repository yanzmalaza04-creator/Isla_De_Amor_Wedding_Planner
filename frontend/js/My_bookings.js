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
    const REFRESH_INTERVAL = 5000;

    const sessionUser = window.islaCurrentUser && typeof window.islaCurrentUser === "object"
        ? window.islaCurrentUser : {};
    const userEmail = (
        localStorage.getItem("userEmail") || sessionUser.email || ""
    ).trim().toLowerCase();

    const currentUserId =
        localStorage.getItem("currentUserId") || String(sessionUser.id || "");

    const isLoggedIn =
        localStorage.getItem("isLoggedIn") === "true" || Boolean(sessionUser.id || currentUserId);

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
    let lastBookingsSnapshot = "";
    let refreshTimer = null;
    // When the server API responds, its user-scoped rows are authoritative.
    // Do not re-filter them using possibly stale browser localStorage values.
    let databaseBookings = null;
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

    function readStoredBookings() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);

            if (!raw) {
                return [];
            }
            const parsed = JSON.parse(raw);

            if (Array.isArray(parsed)) {
                return parsed
                    .filter(item =>
                        item && typeof item === "object"
                    )
                    .map((booking, index) => ({
                        ...booking,
                        __storageIndex: index,
                        __storageGroup: null
                    }));
            }

            if (
                parsed &&
                typeof parsed === "object"
            ) {
                const results = [];

                Object.entries(parsed).forEach(
                    ([groupKey, groupBookings]) => {
                        if (!Array.isArray(groupBookings)) {
                            return;
                        }

                        groupBookings.forEach(
                            (booking, index) => {
                                if (
                                    !booking ||
                                    typeof booking !== "object"
                                ) {
                                    return;
                                }

                                results.push({
                                    ...booking,

                                    userEmail:
                                        booking.userEmail ||
                                        booking.email ||
                                        booking.clientEmail ||
                                        (
                                            groupKey.includes("@")
                                                ? groupKey
                                                : ""
                                        ),

                                    userId:
                                        booking.userId ||
                                        booking.ownerId ||
                                        (
                                            groupKey.includes("@")
                                                ? ""
                                                : groupKey
                                        ),

                                    __storageIndex: index,
                                    __storageGroup: groupKey
                                });
                            }
                        );
                    }
                );

                return results;
            }

            return [];
        } catch (error) {
            console.error(
                "Unable to read bookings from localStorage:",
                error
            );

            return [];
        }
    }

    /* ========================================================
       7. GET CURRENT USER'S BOOKINGS
    ======================================================== */

    function getUserBookings() {
        if (Array.isArray(databaseBookings)) {
            return databaseBookings;
        }

        return readStoredBookings().filter(booking => {
            const bookingEmail = getBookingEmail(booking);
            const bookingOwnerId = getBookingOwnerId(booking);

            // Prefer email matching when the booking has an email.
            if (bookingEmail) {
                return bookingEmail === userEmail;
            }

            // Fall back to the current user ID if no email is saved.
            return Boolean(
                currentUserId &&
                bookingOwnerId === currentUserId
            );
        });
    }

    /* ========================================================
       8. SAVE UPDATED BOOKING
       Preserves the original array/object storage structure.
    ======================================================== */

    function updateStoredBooking(bookingId, updates) {
        if (!bookingId) {
            return false;
        }

        try {
            const raw = localStorage.getItem(STORAGE_KEY);

            if (!raw) {
                return false;
            }

            const stored = JSON.parse(raw);
            let updated = false;

            function shouldUpdate(booking) {
                if (!booking || typeof booking !== "object") {
                    return false;
                }

                if (getBookingId(booking) !== String(bookingId)) {
                    return false;
                }

                const email = getBookingEmail(booking);
                const ownerId = getBookingOwnerId(booking);

                if (email) {
                    return email === userEmail;
                }

                return Boolean(
                    currentUserId &&
                    ownerId === currentUserId
                );
            }

            if (Array.isArray(stored)) {
                const next = stored.map(booking => {
                    if (!shouldUpdate(booking)) {
                        return booking;
                    }

                    updated = true;

                    return {
                        ...booking,
                        ...updates
                    };
                });

                if (updated) {
                    localStorage.setItem(
                        STORAGE_KEY,
                        JSON.stringify(next)
                    );
                }

                return updated;
            }

            if (stored && typeof stored === "object") {
                Object.keys(stored).forEach(groupKey => {
                    if (!Array.isArray(stored[groupKey])) {
                        return;
                    }

                    stored[groupKey] = stored[groupKey].map(
                        booking => {
                            if (!shouldUpdate(booking)) {
                                return booking;
                            }

                            updated = true;

                            return {
                                ...booking,
                                ...updates
                            };
                        }
                    );
                });

                if (updated) {
                    localStorage.setItem(
                        STORAGE_KEY,
                        JSON.stringify(stored)
                    );
                }

                return updated;
            }

            return false;
        } catch (error) {
            console.error(
                "Unable to update booking:",
                error
            );

            showNotification(
                "Unable to update this booking. Please try again."
            );

            return false;
        }
    }

    /* ========================================================
       9. NOTIFICATIONS
    ======================================================== */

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

                <p>
                    <strong>Your Love Story:</strong>
                    ${escapeHTML(displayValue(loveStoryText, "Not provided"))}
                </p>

                <p>
                    <strong>Preferred Payment Method:</strong>
                    ${escapeHTML(displayValue(booking.paymentMethod))}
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
        const section = (title, rows) => `<section class="booking-detail-section"><h3>${esc(title)}</h3>${rows.filter(row => row && row.value !== '' && row.value !== null && row.value !== undefined).map(row => `<div class="booking-detail-row"><strong>${esc(row.label)}:</strong><span>${esc(row.value)}</span></div>`).join('')}</section>`;

        const packageName = val(booking.packageName, booking.package, pkg.name, 'Not selected');
        const packagePrice = pkg.price !== undefined ? formatTotal(pkg.price) : '';
        const packageSection = `<section class="booking-detail-section"><h3>Wedding Package</h3><div class="booking-detail-row"><strong>${esc(packageName)}</strong><span>${esc(packagePrice || 'Selected package')}</span></div>${renderFreebies(booking.packageFreebies || pkg.freebies, 'Package Freebies')}</section>`;

        const servicesToRender = selectedServices.length ? selectedServices : fallbackItems;
        const serviceSections = servicesToRender.map(item => {
            const name = item.name || item.item_name || 'Selected service';
            const category = categoryNames[item.category] || String(item.category || 'Wedding Service').replace(/[_-]+/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
            const price = item.price ?? item.unit_price ?? item.line_total;
            const rows = [
                {label:'Category', value:category},
                {label:'Description', value:item.description || ''},
                {label:'Price', value:item.packageIncluded ? 'Included in package' : (price !== undefined && price !== null ? formatTotal(price) : '')},
                {label:'Quantity', value:item.quantity && Number(item.quantity) > 1 ? item.quantity : ''}
            ];
            return `<section class="booking-detail-section"><h3>${esc(category)}</h3><div class="booking-detail-row"><strong>${esc(name)}</strong><span>Selected Service</span></div>${rows.map(row => row.value ? `<div class="booking-detail-row"><strong>${esc(row.label)}:</strong><span>${esc(row.value)}</span></div>` : '').join('')}${renderFreebies(item.freebies, 'Service Freebies')}</section>`;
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
                {label:'Venue / Location', value:val(booking.venue, booking.location, wedding.location)},
                {label:'Wedding Theme', value:val(booking.weddingTheme, booking.theme, bd.weddingTheme)}
            ]),
            section('Other Booking Selections', [
                {label:'Wedding Gown Collection', value:val(booking.gown, bd.weddingGown)},
                {label:'Groom Suit Collection', value:val(booking.suit, bd.groomSuit)},
                {label:'Your Love Meter', value:`${Number(booking.loveMeter || bd.yourLoveMeter || 0)}%`},
                {label:'Estimated Wedding Investment', value:formatTotal(booking.estimatedWeddingInvestment ?? booking.total)},
                {label:'Your Love Story', value:val(booking.loveStory, bd.loveStory, 'No story provided')},
                {label:'Notes / Special Requests', value:val(booking.specialRequests, booking.notes, bd.specialRequests, 'None')}
            ])
        ].join('');

        bookingModalContent.innerHTML = `${detailsSections}${packageSection}${serviceSections}${exclusiveSection}`;
        bookingDetailsModal.classList.add('active');
        bookingDetailsModal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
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
            showNotification("Your booking has been cancelled.");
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

    /* ========================================================
       25. AUTO-REFRESH
       Avoid unnecessary DOM updates when the stored data
       has not changed.
    ======================================================== */

    function refreshBookings() {
        try {
            const snapshot = JSON.stringify({
                bookings: localStorage.getItem(STORAGE_KEY),
                notifications: localStorage.getItem(
                    "deletedBookingNotification"
                )
            });

            checkBookingUpdates();

            const updatedSnapshot = JSON.stringify({
                bookings: localStorage.getItem(STORAGE_KEY),
                notifications: localStorage.getItem(
                    "deletedBookingNotification"
                )
            });

            if (updatedSnapshot !== lastBookingsSnapshot) {
                lastBookingsSnapshot = updatedSnapshot;
                renderBookings();
            } else if (snapshot !== updatedSnapshot) {
                lastBookingsSnapshot = updatedSnapshot;
                renderBookings();
            }
        } catch (error) {
            console.error(
                "Unable to refresh bookings:",
                error
            );
        }
    }

    /* ========================================================
       26. INITIALIZE
    ======================================================== */

    /* ========================================================
       DATABASE SYNC
       The page renders from the "bookings" cache. When a customer
       is signed in, api/bookings.php is the source of truth: the
       cache is replaced with the customer's own rows from MySQL,
       so an admin status change shows up here and the list
       survives logout, refresh and another device.
    ======================================================== */

    const BOOKINGS_API = window.location.pathname.indexOf("/pages/") !== -1
        ? "../../api/bookings.php"
        : "api/bookings.php";

    function syncBookingsFromDatabase() {
        return fetch(BOOKINGS_API + "?list=1", {
            credentials: "same-origin",
            headers: { Accept: "application/json" }
        })
            .then(response => response.json())
            .then(data => {
                if (!data || !data.success || data.signed_in !== true) {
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
                localStorage.setItem(STORAGE_KEY, JSON.stringify(rows));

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
    syncBookingsFromDatabase();

    lastBookingsSnapshot = JSON.stringify({
        bookings: localStorage.getItem(STORAGE_KEY),
        notifications: localStorage.getItem(
            "deletedBookingNotification"
        )
    });

    refreshTimer = window.setInterval(
        refreshBookings,
        REFRESH_INTERVAL
    );

    // Stop the interval when the page is being unloaded.
    window.addEventListener("pagehide", () => {
        if (refreshTimer !== null) {
            window.clearInterval(refreshTimer);
            refreshTimer = null;
        }
    });

});

/* jQuery theme switch shared through the islaTheme preference key. */
(function($,window){
 "use strict";
 $(function(){
  const key="islaTheme:user-"+(localStorage.getItem("currentUserId")||"guest"),$body=$("body"),$toggle=$("#pageThemeToggle");
  function getTheme(){try{return window.localStorage.getItem(key)==="dark"?"dark":"light"}catch(error){return "light"}}
  function applyTheme(theme,save){
   const dark=theme==="dark";
   $body.toggleClass("dark-mode",dark).toggleClass("light-mode",!dark);
   $toggle.attr("aria-pressed",String(dark)).attr("aria-label",dark?"Switch to light mode":"Switch to dark mode");
   $toggle.find(".page-theme-icon").html(dark?'<i class="fa-regular fa-sun" aria-hidden="true"></i>':'<i class="fa-regular fa-moon" aria-hidden="true"></i>');
   $("meta[name=theme-color]").attr("content",dark?"#071c2b":"#fffaf7");
   if(save){try{window.localStorage.setItem(key,dark?"dark":"light")}catch(error){}}
  }
  applyTheme(getTheme(),false);
  $toggle.off("click.islaThemeSwitch").on("click.islaThemeSwitch",function(){applyTheme($body.hasClass("dark-mode")?"light":"dark",true)});
  $(window).off("storage.islaThemeSwitch").on("storage.islaThemeSwitch",function(event){if(event.originalEvent.key===key)applyTheme(getTheme(),false)});
 });
})(window.jQuery,window);

/* ============================================================
   MERGED: Frontend_Polish.js — jQuery scroll reveals
   ============================================================ */
/* Shared jQuery scroll reveals and interactive polish for customer pages. */
(function ($, window, document) {
  'use strict';
  if (window.__idaFrontendPolishReady) return;
  window.__idaFrontendPolishReady = true;
  $(function () {
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion) return;
    var selectors = [
      'main > section', 'main > .container > section',
      '.quick-tool-card', '.feature-card', '.package-card', '.experience-card',
      '.contact-info.card', '.contact-form.card', '.profile-card', '.settings-card',
      '.stat-card', '.details-card', '.related-card', '.rsvp-card', '.form-card',
      '.logout-card', '.favorites-bottom-cta', '.package-promotion', '.booking-assistance'
    ].join(',');
    var seen = new WeakSet();
    var observer = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('ida-visible');
        observer.unobserve(entry.target);
      });
    }, { threshold: 0, rootMargin: '0px 0px -24px 0px' }) : null;

    function register(root) {
      if (!root || !root.querySelectorAll) return;
      var nodes = [];
      if (root.matches && root.matches(selectors)) nodes.push(root);
      nodes = nodes.concat(Array.prototype.slice.call(root.querySelectorAll(selectors)));
      nodes.forEach(function (node, index) {
        if (seen.has(node) || node.classList.contains('ida-reveal') || node.hidden || node.classList.contains('d-none') || node.getClientRects().length === 0) return;
        seen.add(node);
        node.classList.add('ida-scroll-reveal');
        node.style.setProperty('--ida-delay', Math.min(index % 4, 3) * 65 + 'ms');
        if (observer) observer.observe(node); else node.classList.add('ida-visible');
      });
      Array.prototype.forEach.call(root.querySelectorAll('main img:not([class*="icon"]):not([class*="logo"])'), function (image) {
        if (seen.has(image) || image.classList.contains('ida-reveal') || image.hidden || image.getClientRects().length === 0) return;
        seen.add(image);
        image.classList.add('ida-media-reveal');
        if (observer) observer.observe(image); else image.classList.add('ida-visible');
      });
    }

    document.documentElement.classList.add('ida-motion-ready');
    register(document);
    if ('MutationObserver' in window) {
      var mutations = new MutationObserver(function (records) {
        records.forEach(function (record) {
          Array.prototype.forEach.call(record.addedNodes, function (node) {
            if (node.nodeType === 1) register(node);
          });
        });
      });
      mutations.observe(document.body, { childList: true, subtree: true });
    }
    if (!window.__idaMotionReady) $(document).on('click', 'a[href^="#"]', function (event) {
      var target = $(this).attr('href');
      if (!target || target === '#') return;
      var section;
      try { section = document.getElementById(decodeURIComponent(target.slice(1))); }
      catch (error) { return; }
      if (!section) return;
      event.preventDefault();
      section.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });
})(jQuery, window, document);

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
      }, { threshold: 0.08 });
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
      }, { passive: true });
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
  window.addEventListener('scroll', updateProgress, { passive: true });
  window.addEventListener('resize', updateProgress, { passive: true });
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
    }, { threshold: 0.12, rootMargin: '0px 0px -45px 0px' });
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
    liveObserver.observe(document.body, { childList: true, subtree: true });
  }

  document.querySelectorAll('a[href^="#"]').forEach(link => {
    link.addEventListener('click', event => {
      const id = link.getAttribute('href');
      if (!id || id === '#') return;
      const target = document.querySelector(id);
      if (!target) return;
      event.preventDefault();
      target.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
      if (history.replaceState) history.replaceState(null, '', id);
    });
  });

  document.querySelectorAll('.back-to-top, #backToTop').forEach(button => {
    button.addEventListener('click', () => window.scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' }));
  });
})();

/* ============================================================
   END OF MY_BOOKINGS.JS (with Frontend_Polish.js + Isla_Motion.js merged)
   ============================================================
*/
/* Isla De Amor — smooth theme switch motion. Kept inside existing page JS. */
(function(){
  if (window.__idaSmoothThemeMotionInstalled) return;
  window.__idaSmoothThemeMotionInstalled = true;
  var timer = 0;
  document.addEventListener('click', function(event){
    var toggle = event.target && event.target.closest && event.target.closest('#themeToggle, #pageThemeToggle, #guestThemeToggle, .theme-toggle, [data-theme-toggle]');
    if (!toggle) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.body.classList.add('theme-transitioning');
    if (timer) window.clearTimeout(timer);
    timer = window.setTimeout(function(){ document.body.classList.remove('theme-transitioning'); timer = 0; }, 760);
  }, true);
  window.addEventListener('storage', function(event){
    if (event.key !== 'adminTheme' && !event.key?.startsWith('islaTheme:user-')) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.body.classList.add('theme-transitioning');
    if (timer) window.clearTimeout(timer);
    timer = window.setTimeout(function(){ document.body.classList.remove('theme-transitioning'); timer = 0; }, 760);
  });
})();

(() => {
  const body = document.getElementById('customerPaymentRows');
  if (!body) return;
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const peso = n => '₱' + Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const recordReceived = p => p.status === 'paid' ? peso(p.amount) : p.status === 'partially_paid' ? (p.received_amount === null ? 'Needs review' : peso(p.received_amount)) : p.status === 'refunded' && p.refunds?.length && p.received_amount !== null ? peso(p.received_amount) : 'Not recorded';
  const bookingVerified = p => peso(p.verified_total) + (Number(p.unknown_count) ? ' + amount under review' : '');
  const balance = p => p.balance === null ? 'For review' : peso(p.balance) + (Number(p.overpayment) > 0 ? ' (overpaid ' + peso(p.overpayment) + ')' : '');
  fetch('../../api/customer_payments.php', {credentials:'same-origin', headers:{Accept:'application/json'}})
    .then(r => r.json()).then(d => {
      if (!d.success) throw Error(d.message);
      if (!d.payments.length) { body.innerHTML = '<tr><td colspan="12" class="text-center text-muted py-4">No payment records yet.</td></tr>'; return; }
      const refunded = p => !d.refund_tracking_available ? 'Unavailable' : p.refunded_amount === null ? 'Not recorded' : peso(p.refunded_amount);
      const history = p => (p.refunds || []).map(r => `${peso(r.amount)} · ${r.created_at}`);
      body.innerHTML = d.payments.map(p => `<tr><td>${esc(p.reference_code || '—')}</td><td>${esc(p.booking_code)}<small class="d-block text-muted">${esc(p.package_name || '')}</small></td><td>${esc(peso(p.amount))}</td><td>${esc(recordReceived(p))}</td><td>${esc(refunded(p))}${history(p).length ? `<details><summary>Refund history</summary>${history(p).map(item => `<div>${esc(item)}</div>`).join('')}</details>` : ''}</td><td>${esc(peso(p.booking_total))}</td><td>${esc(bookingVerified(p))}</td><td>${esc(balance(p))}</td><td>${esc(p.payment_method || '—')}</td><td><span class="customer-pay-status ${esc(p.status)}">${esc(Number(p.refunded_amount) > 0 && p.status !== 'refunded' ? 'partially refunded' : p.status)}</span></td><td>${esc(p.created_at)}</td><td><button class="customer-receipt" data-id="${esc(p.id)}">Print record</button></td></tr>`).join('');
      body.querySelectorAll('.customer-receipt').forEach(button => button.onclick = () => {
        const p = d.payments.find(item => String(item.id) === button.dataset.id);
        if (!p) return;
        const w = window.open('', '_blank', 'width=700,height=650');
        if (!w) return;
        w.document.write(`<title>Payment record</title><style>body{font:15px Arial;padding:40px;color:#333}h1{font-family:Georgia;color:#80535d}hr{border:0;border-top:1px solid #ddd}</style><h1>Isla De Amor</h1><h2>Payment record</h2><hr><p><b>Reference:</b> ${esc(p.reference_code || '—')}</p><p><b>Booking:</b> ${esc(p.booking_code)}</p><p><b>Package:</b> ${esc(p.package_name || '—')}</p><p><b>Record amount:</b> ${esc(peso(p.amount))}</p><p><b>Verified for record:</b> ${esc(recordReceived(p))}</p><p><b>Refunded:</b> ${esc(refunded(p))}</p>${history(p).map(item => `<p>${esc(item)}</p>`).join('')}<p><b>Booking total:</b> ${esc(peso(p.booking_total))}</p><p><b>Net received for booking:</b> ${esc(bookingVerified(p))}</p><p><b>Balance:</b> ${esc(balance(p))}</p><p><b>Method:</b> ${esc(p.payment_method || '—')}</p><p><b>Status:</b> ${esc(Number(p.refunded_amount) > 0 && p.status !== 'refunded' ? 'partially refunded' : p.status)}</p><p><b>Date:</b> ${esc(p.created_at)}</p><hr><small>System-generated payment record. Status reflects the latest admin verification.</small><script>window.onload=()=>window.print()<\/script>`);
        w.document.close();
      });
    }).catch(e => body.innerHTML = `<tr><td colspan="12">${esc(e.message)}</td></tr>`);
})();

/* Isla De Amor — smooth theme switch motion. Kept inside existing page JS. */
(function(){
  if (window.__idaSmoothThemeMotionInstalled) return;
  window.__idaSmoothThemeMotionInstalled = true;
  var timer = 0;
  document.addEventListener('click', function(event){
    var toggle = event.target && event.target.closest && event.target.closest('#themeToggle, #pageThemeToggle, #guestThemeToggle, .theme-toggle, [data-theme-toggle]');
    if (!toggle) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.body.classList.add('theme-transitioning');
    if (timer) window.clearTimeout(timer);
    timer = window.setTimeout(function(){ document.body.classList.remove('theme-transitioning'); timer = 0; }, 760);
  }, true);
  window.addEventListener('storage', function(event){
    if (event.key !== 'adminTheme' && !event.key?.startsWith('islaTheme:user-')) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.body.classList.add('theme-transitioning');
    if (timer) window.clearTimeout(timer);
    timer = window.setTimeout(function(){ document.body.classList.remove('theme-transitioning'); timer = 0; }, 760);
  });
})();

