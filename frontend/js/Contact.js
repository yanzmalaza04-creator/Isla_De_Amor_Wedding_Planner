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
   ISLA DE AMOR — CONTACT PAGE JAVASCRIPT
   Database-connected customer messaging
   Rose Pink • Champagne Gold • Ivory
   Dark Mode: Ocean Blue • Teal • Champagne Gold
============================================================ */

(() => {
    "use strict";

    // Resolve Login.php from the project root, independent of the current page URL.
    const ISLA_APP_ROOT = window.location.pathname.split("/frontend/")[0];
    const ISLA_LOGIN_URL = ISLA_APP_ROOT + "/frontend/pages/Login.php";

    if (window.__islaContactInitialized) return;
    window.__islaContactInitialized = true;

    function startContactPage() {
        const body = document.body;
        if (!body) return;

        const API_URL = "../../api/contact.php";
        const THEME_KEY = "islaTheme:user-" + (localStorage.getItem("currentUserId") || "guest");

        const $ = id => document.getElementById(id);

        const themeToggle = $("themeToggle");
        const themeIcon = $("themeIcon");

        const menuToggle =
            $("menuToggle") ||
            $("heartMenuToggle") ||
            $("accountToggle");

        const menuDropdown = $("menuDropdown");

        const searchToggle = $("searchToggle");
        const searchPanel = $("floatingSearchPanel");
        const searchInput = $("searchInput");
        const searchBtn = $("searchBtn");
        const clearSearch = $("clearSearch");
        const searchMessage = $("searchResultMessage");

        const backToTop = $("backToTop");
        const contactForm = $("contactForm");
        const chatContainer = $("chatContainer");
        const inboxBadge = $("userInboxBadge");
        const archiveToggle = $("contactArchiveToggle");

        const nameInput = $("name");
        const emailInput = $("email");
        const phoneInput = $("phone");
        const subjectInput = $("subject");
        const messageInput = $("message");

        const emojiToggle = $("contactEmojiToggle");
        const emojiPicker = $("contactEmojiPicker");

        const newsletterForm = $("newsletterForm");

        let customerMessages = [];
        let currentThread = null;
        let editingMessageId = null;
        let editingMessageDraft = "";
        let showArchived = false;
        let toastTimer = null;
        let deleteOverlay = null;
        let refreshTimer = null;

        /* =====================================================
           1. SAFE STORAGE HELPERS
        ===================================================== */

        function readStorage(key, fallback = "") {
            try {
                return localStorage.getItem(key) ?? fallback;
            } catch (error) {
                return fallback;
            }
        }

        function writeStorage(key, value) {
            try {
                localStorage.setItem(key, value);
                return true;
            } catch (error) {
                console.warn("Storage unavailable:", error);
                return false;
            }
        }

        function isLoggedIn() {
            return (
                readStorage("isLoggedIn") === "true" ||
                Boolean(readStorage("currentUserId"))
            );
        }

        function getCurrentUserEmail() {
            if (isLoggedIn()) {
                return readStorage("userEmail").trim();
            }

            try {
                return (
                    sessionStorage.getItem("isla_contact_email") || ""
                ).trim();
            } catch (error) {
                return "";
            }
        }

        function getCurrentUserName() {
            if (isLoggedIn()) {
                return readStorage("userName").trim();
            }

            try {
                return (
                    sessionStorage.getItem("isla_contact_name") || ""
                ).trim();
            } catch (error) {
                return "";
            }
        }

        function getCsrfToken() {
            return document.querySelector(
                'meta[name="csrf-token"]'
            )?.getAttribute("content") || "";
        }

        /* =====================================================
           2. HTML SAFETY / DATE FORMATTING
        ===================================================== */

        function escapeHtml(value) {
            return String(value ?? "").replace(/[&<>"']/g, char => ({
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            })[char]);
        }

        function formatTime(value) {
            if (!value) return "";

            const date = new Date(
                String(value).replace(" ", "T")
            );

            if (Number.isNaN(date.getTime())) {
                return String(value);
            }

            return date.toLocaleString([], {
                month: "short",
                day: "numeric",
                hour: "2-digit",
                minute: "2-digit"
            });
        }

        /* =====================================================
           3. API REQUEST HELPER
        ===================================================== */

        async function apiRequest(action, method = "GET", data = {}) {
            let url = API_URL;
            const options = {
                method,
                credentials: "same-origin",
                headers: {
                    "Accept": "application/json"
                }
            };

            if (method === "GET") {
                const params = new URLSearchParams({
                    action,
                    ...data
                });

                url += "?" + params.toString();
            } else {
                options.headers["Content-Type"] = "application/json";
                options.headers["X-CSRF-Token"] = getCsrfToken();

                options.body = JSON.stringify({
                    action,
                    ...data
                });
            }

            const response = await fetch(url, options);

            let result;

            try {
                result = await response.json();
            } catch (error) {
                throw new Error("The server returned an invalid response.");
            }

            if (!response.ok || !result.success) {
                throw new Error(
                    result.error || "Unable to process your request."
                );
            }

            return result;
        }

        /* =====================================================
           4. NOTIFICATION TOAST
        ===================================================== */

        function showNotification(message, type = "info") {
            document.querySelectorAll(".notification-toast")
                .forEach(item => item.remove());

            if (toastTimer) {
                clearTimeout(toastTimer);
            }

            const toast = document.createElement("div");

            toast.className = `notification-toast ${type}`;
            toast.setAttribute("role", "status");
            toast.setAttribute("aria-live", "polite");
            toast.textContent = message;

            body.appendChild(toast);

            toastTimer = setTimeout(() => {
                toast.remove();
            }, 3200);
        }

        /* =====================================================
           5. LIGHT / DARK THEME
        ===================================================== */

        function applyTheme(theme, save = false) {
            const selected = theme === "dark" ? "dark" : "light";
            const dark = selected === "dark";

            body.classList.toggle("dark-mode", dark);
            body.classList.toggle("light-mode", !dark);

            if (themeIcon) {
                themeIcon.innerHTML = dark
                    ? '<i class="fa-regular fa-sun" aria-hidden="true"></i>'
                    : '<i class="fa-regular fa-moon" aria-hidden="true"></i>';
            }

            if (themeToggle) {
                themeToggle.setAttribute("aria-pressed", String(dark));
                themeToggle.setAttribute(
                    "aria-label",
                    dark ? "Switch to light mode" : "Switch to dark mode"
                );
            }

            if (save) {
                writeStorage(THEME_KEY, selected);
            }

            document.dispatchEvent(
                new CustomEvent("islaThemeChanged", {
                    detail: { theme: selected }
                })
            );
        }

        applyTheme(readStorage(THEME_KEY, "light"));

        themeToggle?.addEventListener("click", event => {
            event.preventDefault();

            applyTheme(
                body.classList.contains("dark-mode") ? "light" : "dark",
                true
            );
        });

        /* =====================================================
           6. ACCOUNT / HEART DROPDOWN
        ===================================================== */

        function getAccountName() {
            return (
                readStorage("userName") ||
                readStorage("username") ||
                "Guest"
            );
        }

        function renderAccountMenu() {
            const loggedIn = isLoggedIn();

            // Guest sees the person icon; authenticated users see the heart menu.
            if (menuToggle) {
                menuToggle.innerHTML = loggedIn
                    ? '<i class="fa-regular fa-heart" aria-hidden="true"></i>'
                    : '<i class="fa-regular fa-user" aria-hidden="true"></i>';
                menuToggle.setAttribute(
                    "aria-label",
                    loggedIn ? "Open my account menu" : "Open sign in or register menu"
                );
            }

            if (!menuDropdown) return;

            if (!loggedIn) {
                menuDropdown.innerHTML = `
                    <a href="${ISLA_LOGIN_URL}" class="dropdown-item">
                        <i class="fa-solid fa-right-to-bracket"></i>
                        <span>Sign In / Register</span>
                    </a>
                `;
            } else {
                menuDropdown.innerHTML = `
                    <div class="dropdown-user">
                        <span class="dropdown-avatar">
                            <i class="fa-regular fa-user"></i>
                        </span>
                        <div class="dropdown-user-info">
                            <strong>${escapeHtml(getAccountName())}</strong>
                            <small>Welcome to Isla De Amor</small>
                        </div>
                    </div>

                    <div class="dropdown-divider"></div>

                    <a href="My_profile.php" class="dropdown-item">
                        <i class="fa-regular fa-user"></i>
                        <span>My Profile</span>
                    </a>

                    <a href="My_bookings.php" class="dropdown-item">
                        <i class="fa-regular fa-calendar-check"></i>
                        <span>My Bookings</span>
                    </a>

                    <a href="Settings.php" class="dropdown-item">
                        <i class="fa-solid fa-gear"></i>
                        <span>Settings</span>
                    </a>

                    <a href="Favorites.php" class="dropdown-item">
                        <i class="fa-regular fa-heart"></i>
                        <span>My Favorites</span>
                    </a>

                    <a href="Wedding_Invitation.php"
                       class="dropdown-item">
                        <i class="fa-regular fa-envelope"></i>
                        <span>Wedding Invitation</span>
                    </a>

                    <div class="dropdown-divider"></div>

                    <a href="Logout.php"
                       class="dropdown-item logout-item"
                       data-logout="true">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        <span>Logout</span>
                    </a>
                `;
            }

            if (menuToggle) {
                menuToggle.setAttribute(
                    "aria-expanded",
                    String(menuDropdown.classList.contains("active"))
                );
            }
        }

        function closeAccountMenu() {
            menuDropdown?.classList.remove("active");
            menuDropdown?.setAttribute("aria-hidden", "true");
            menuToggle?.setAttribute("aria-expanded", "false");
        }

        menuToggle?.addEventListener("click", event => {
            event.preventDefault();
            event.stopPropagation();

            if (!menuDropdown) {
                if (!isLoggedIn()) {
                    window.location.href = ISLA_LOGIN_URL;
                }
                return;
            }

            const open = !menuDropdown.classList.contains("active");

            menuDropdown.classList.toggle("active", open);
            menuDropdown.setAttribute("aria-hidden", String(!open));
            menuToggle.setAttribute("aria-expanded", String(open));
        });

        document.addEventListener("click", event => {
            if (
                menuDropdown &&
                !menuDropdown.contains(event.target) &&
                !menuToggle?.contains(event.target)
            ) {
                closeAccountMenu();
            }
        });

        renderAccountMenu();

        window.refreshIslaAccountMenu = renderAccountMenu;

        document.addEventListener("click", event => {
            const logout = event.target.closest?.("[data-logout='true']");

            if (!logout) return;

            event.preventDefault();

            window.location.href =
                "Logout.php?return=" +
                encodeURIComponent("Contact_Us.php");
        });

        /* =====================================================
           7. FLOATING SEARCH
        ===================================================== */

        const searchItems = [
            {
                title: "All Wedding Services",
                description: "Explore our wedding services and packages",
                keywords: "services wedding packages",
                url: "Services.php#all-services"
            },
            {
                title: "Wedding Venues",
                description: "Beaches, gardens, resorts and ceremony locations",
                keywords: "venue venues beach garden resort",
                url: "Services.php#venues"
            },
            {
                title: "Bridal Gowns",
                description: "Elegant gowns and bridal styles",
                keywords: "gown gowns dress bridal bride",
                url: "Services.php#gowns"
            },
            {
                title: "Groom Suits",
                description: "Formal wear for the groom",
                keywords: "suit suits groom tuxedo",
                url: "Services.php#groom"
            },
            {
                title: "Food and Catering",
                description: "Wedding menus, buffet and dining",
                keywords: "food catering buffet menu",
                url: "Services.php#food"
            },
            {
                title: "Photography",
                description: "Capture your special wedding moments",
                keywords: "photo photography video videography",
                url: "Services.php#other-services"
            },
            {
                title: "Wedding Packages",
                description: "Compare available wedding packages",
                keywords: "package silver gold diamond price",
                url: "Services.php#all-services"
            },
            {
                title: "Book Your Wedding",
                description: "Start your wedding booking request",
                keywords: "booking reserve reservation",
                url: "Book_Now.php"
            },
            {
                title: "Contact the Coordinator",
                description: "Send a question or special request",
                keywords: "contact message help support",
                url: "Contact_Us.php"
            }
        ];

        let searchResults = $("searchResults");

        if (searchPanel && !searchResults) {
            searchResults = document.createElement("div");
            searchResults.id = "searchResults";
            searchResults.className = "search-results";
            searchResults.setAttribute("aria-live", "polite");

            if (searchMessage) {
                searchMessage.insertAdjacentElement(
                    "afterend",
                    searchResults
                );
            } else {
                searchPanel.appendChild(searchResults);
            }
        }

        function renderSearchResults(query = "") {
            if (!searchResults) return;

            searchResults.replaceChildren();

            const words = query.trim().toLowerCase()
                .split(/\s+/)
                .filter(Boolean);

            if (!words.length) {
                const hint = document.createElement("div");
                hint.className = "no-search-results";
                hint.textContent =
                    "Popular searches: venue, gown, catering, photography, packages.";

                searchResults.appendChild(hint);

                if (searchMessage) {
                    searchMessage.textContent =
                        "Type a keyword to search wedding services.";
                }

                return;
            }

            const matches = searchItems.concat(window.IslaCatalogSearch?.items || []).filter(item => {
                const text = (
                    item.title + " " +
                    item.description + " " +
                    item.keywords
                ).toLowerCase();

                return words.every(word => text.includes(word));
            }).slice(0, 8);

            if (!matches.length) {
                const empty = document.createElement("div");
                empty.className = "no-search-results";
                empty.textContent = "No matching results found.";
                searchResults.appendChild(empty);

                if (searchMessage) {
                    searchMessage.textContent = "No results found.";
                }

                return;
            }

            matches.forEach(item => {
                const link = document.createElement("a");
                link.className = "search-result";
                link.href = item.url;

                const copy = document.createElement("span");
                copy.className = "search-result-copy";

                const title = document.createElement("strong");
                title.textContent = item.title;

                const description = document.createElement("small");
                description.textContent = item.description;

                const arrow = document.createElement("span");
                arrow.className = "result-arrow";
                arrow.textContent = "→";

                copy.append(title, description);
                link.append(copy, arrow);
                searchResults.appendChild(link);
            });

            if (searchMessage) {
                searchMessage.textContent =
                    `${matches.length} result(s) found.`;
            }
        }

        window.addEventListener("isla:catalog-search-updated", () => {
            renderSearchResults(searchInput?.value || "");
        });

        function openSearch() {
            if (!searchPanel) return;

            searchPanel.hidden = false;
            searchPanel.classList.add("active");
            searchPanel.setAttribute("aria-hidden", "false");

            searchToggle?.setAttribute("aria-expanded", "true");

            window.IslaCatalogSearch?.refresh(true);
            renderSearchResults(searchInput?.value || "");

            searchInput?.focus();
        }

        function closeSearch() {
            if (!searchPanel) return;

            searchPanel.classList.remove("active");
            searchPanel.setAttribute("aria-hidden", "true");
            searchToggle?.setAttribute("aria-expanded", "false");

            setTimeout(() => {
                if (!searchPanel.classList.contains("active")) {
                    searchPanel.hidden = true;
                }
            }, 260);
        }

        if (searchPanel) {
            searchPanel.hidden = true;
            searchPanel.setAttribute("aria-hidden", "true");

            searchPanel.addEventListener("click", event => {
                event.stopPropagation();
            });
        }

        searchToggle?.addEventListener("click", event => {
            event.preventDefault();
            event.stopPropagation();

            if (searchPanel?.hidden) {
                openSearch();
            } else {
                closeSearch();
            }
        });

        searchInput?.addEventListener("input", () => {
            renderSearchResults(searchInput.value);
        });

        searchInput?.addEventListener("keydown", event => {
            if (event.key === "Escape") closeSearch();

            if (event.key === "Enter") {
                const first = searchResults?.querySelector(
                    "a.search-result"
                );

                if (first) window.location.href = first.href;
            }
        });

        clearSearch?.addEventListener("click", () => {
            if (!searchInput) return;

            searchInput.value = "";
            renderSearchResults("");
            searchInput.focus();
        });

        searchBtn?.addEventListener("click", event => {
            event.preventDefault();

            if (searchPanel?.hidden) {
                openSearch();
            } else {
                renderSearchResults(searchInput?.value || "");
            }
        });

        renderSearchResults("");

        document.addEventListener("click", event => {
            if (
                searchPanel &&
                !searchPanel.hidden &&
                !searchPanel.contains(event.target) &&
                !searchToggle?.contains(event.target)
            ) {
                closeSearch();
            }
        });

        /* =====================================================
           8. BACK TO TOP
        ===================================================== */

        function updateBackToTop() {
            backToTop?.classList.toggle(
                "visible",
                window.scrollY > 350
            );
        }

        window.addEventListener("scroll", updateBackToTop, {
            passive: true
        });

        updateBackToTop();

        backToTop?.addEventListener("click", event => {
            event.preventDefault();

            window.scrollTo({
                top: 0,
                behavior: window.matchMedia(
                    "(prefers-reduced-motion: reduce)"
                ).matches ? "auto" : "smooth"
            });
        });

        /* =====================================================
           9. CUSTOMER IDENTITY DEFAULTS
        ===================================================== */

        const savedEmail = getCurrentUserEmail();
        const savedName = getCurrentUserName();

        if (emailInput && savedEmail) {
            emailInput.value = savedEmail;
            emailInput.readOnly = isLoggedIn();
        }

        if (nameInput && savedName) {
            nameInput.value = savedName;
        }

        /* =====================================================
           10. CUSTOMER INBOX — DATABASE
        ===================================================== */

        function getUnreadCount() {
            return customerMessages.filter(message =>
                message.sender_type === "admin" &&
                Number(message.is_read) === 0
            ).length;
        }

        function updateInboxBadge() {
            if (!inboxBadge) return;

            const count = getUnreadCount();

            inboxBadge.textContent = String(count);
            inboxBadge.style.display =
                count > 0 ? "inline-flex" : "none";

            inboxBadge.setAttribute(
                "aria-label",
                `${count} unread messages`
            );
        }

        function renderUserInbox() {
            if (!chatContainer) {
                updateInboxBadge();
                return;
            }

            if (!currentThread || !customerMessages.length) {
                chatContainer.innerHTML = `
                    <div class="empty-state">
                        <div class="empty-state-icon">✉️</div>
                        <p>
                            Send a message to start a conversation
                            with our wedding coordinator.
                        </p>
                    </div>
                `;

                updateInboxBadge();

                if (archiveToggle) {
                    archiveToggle.hidden = true;
                }

                return;
            }

            const archived = currentThread.status === "archived";

            if (archiveToggle) {
                archiveToggle.hidden = false;
                archiveToggle.textContent = archived
                    ? "📥 Restore conversation"
                    : "📦 Archive conversation";

                archiveToggle.setAttribute(
                    "aria-pressed",
                    String(archived)
                );
            }

            if (showArchived !== archived) {
                // The database stores archive status for the whole thread.
                showArchived = archived;
            }

            const html = customerMessages.map(message => {
                const isAdmin = message.sender_type === "admin";
                const sender = isAdmin
                    ? (message.sender_name || "Isla De Amor")
                    : "You";

                const initials = sender.charAt(0).toUpperCase();
                const messageId = Number(message.id);
                const isEditing = !isAdmin && editingMessageId === messageId;

                const editButton = !isAdmin && !isEditing
                    ? `
                        <button
                            type="button"
                            class="message-btn edit"
                            data-message-id="${messageId}"
                            aria-label="Edit your message">
                            ✏️ Edit
                        </button>
                    `
                    : "";

                const deleteButton = !isAdmin && !isEditing
                    ? `
                        <button
                            type="button"
                            class="message-btn delete"
                            data-message-id="${messageId}"
                            aria-label="Delete your message">
                            🗑️ Delete
                        </button>
                    `
                    : "";

                return `
                    <div class="chat-message-group ${isAdmin ? "admin" : "user"}"
                         data-message-id="${messageId}">
                        <div class="chat-avatar">
                            ${escapeHtml(initials)}
                        </div>

                        <div class="chat-bubble-wrapper">
                            <div class="chat-sender-label">
                                ${escapeHtml(isAdmin ? "Isla De Amor Team" : "You")}
                            </div>
                            ${isEditing
                                ? `
                                    <div class="message-edit-form">
                                        <textarea class="message-edit-input" maxlength="5000" aria-label="Edit message">${escapeHtml(editingMessageDraft)}</textarea>
                                        <div class="message-edit-actions">
                                            <button type="button" class="message-btn edit-save" data-message-id="${messageId}">Save</button>
                                            <button type="button" class="message-btn edit-cancel" data-message-id="${messageId}">Cancel</button>
                                        </div>
                                        <p class="message-edit-error" role="alert" hidden></p>
                                    </div>
                                `
                                : `
                                    <div class="bubble-content">
                                        ${escapeHtml(message.display_body ?? message.body ?? "")}
                                    </div>
                                `}

                            <div class="bubble-footer">
                                <span class="bubble-time">
                                    ${escapeHtml(formatTime(message.created_at))}
                                </span>

                                <button
                                    type="button"
                                    class="customer-message-reaction${Number(message.reacted_by_me) === 1 ? " is-reacted" : ""}"
                                    data-message-id="${messageId}"
                                    aria-pressed="${Number(message.reacted_by_me) === 1 ? "true" : "false"}"
                                    aria-label="${Number(message.reacted_by_me) === 1 ? "Remove heart reaction" : "React with a heart"}"
                                    title="${Number(message.reacted_by_me) === 1 ? "Remove heart reaction" : "React with a heart"}">
                                    <span aria-hidden="true">♥</span>
                                    <span class="reaction-count"${Number(message.reaction_count) > 0 ? "" : " hidden"}>${Number(message.reaction_count) || 0}</span>
                                </button>

                                ${editButton}
                                ${deleteButton}
                            </div>
                        </div>
                    </div>
                `;
            }).join("");

            chatContainer.innerHTML = html;
            chatContainer.scrollTop = chatContainer.scrollHeight;

            updateInboxBadge();
        }

        async function loadCustomerMessages(options = {}) {
            const silent = Boolean(options.silent);

            try {
                const result = await apiRequest(
                    "get_customer_messages",
                    "GET"
                );

                currentThread = result.thread || null;
                customerMessages = Array.isArray(result.messages)
                    ? result.messages
                    : [];

                renderUserInbox();

                const unread = getUnreadCount();

                if (unread > 0 && !showArchived) {
                    await apiRequest(
                        "customer_mark_read",
                        "POST"
                    );

                    customerMessages = customerMessages.map(message => {
                        if (message.sender_type === "admin") {
                            return { ...message, is_read: 1 };
                        }

                        return message;
                    });

                    updateInboxBadge();
                }

                return true;
            } catch (error) {
                if (
                    error.message.includes("No customer conversation") ||
                    error.message.includes("Conversation not found")
                ) {
                    currentThread = null;
                    customerMessages = [];
                    renderUserInbox();
                    return false;
                }

                if (!silent) {
                    console.error("Customer inbox:", error);
                }

                return false;
            }
        }

        /* =====================================================
           11. SUBMIT CONTACT FORM TO DATABASE
        ===================================================== */

        contactForm?.addEventListener("submit", async event => {
            event.preventDefault();

            const name = nameInput?.value.trim() || "";
            const email = emailInput?.value.trim() || "";
            const phone = phoneInput?.value.trim() || "";
            const subject = subjectInput?.value || "";
            const message = messageInput?.value.trim() || "";

            if (!name || !email || !message) {
                showNotification(
                    "Please fill in Name, Email, and Message.",
                    "error"
                );
                return;
            }

            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/i;

            if (!emailPattern.test(email)) {
                showNotification(
                    "Please enter a valid email address.",
                    "error"
                );

                emailInput?.focus();
                return;
            }

            if (
                phone &&
                !/^[0-9+\-\s().]{5,40}$/.test(phone)
            ) {
                showNotification(
                    "Please enter a valid phone number.",
                    "error"
                );

                phoneInput?.focus();
                return;
            }

            const submitButton = contactForm.querySelector(
                '[type="submit"]'
            );

            const originalText = submitButton?.innerHTML;

            if (submitButton) {
                submitButton.disabled = true;
                submitButton.innerHTML = "Sending...";
            }

            try {
                const result = await apiRequest(
                    "contact_submit",
                    "POST",
                    {
                        name,
                        email,
                        phone,
                        subject,
                        message
                    }
                );

                // Remember guest identity only in this browser tab.
                if (!isLoggedIn()) {
                    try {
                        sessionStorage.setItem(
                            "isla_contact_email",
                            email
                        );

                        sessionStorage.setItem(
                            "isla_contact_name",
                            name
                        );
                    } catch (error) {
                        console.warn("Unable to store guest identity.");
                    }
                }

                showNotification(
                    result.message || "Your message has been sent!",
                    "success"
                );

                document.dispatchEvent(new Event('isla:inquiry-sent'));
                            contactForm.reset();

                if (isLoggedIn()) {
                    if (nameInput) nameInput.value = name;
                    if (emailInput) emailInput.value = email;
                }

                await loadCustomerMessages();

            } catch (error) {
                console.error("Contact submission:", error);

                showNotification(error.message, "error");
            } finally {
                if (submitButton) {
                    submitButton.disabled = false;
                    submitButton.innerHTML =
                        originalText || "Send Message";
                }
            }
        });

        /* =====================================================
           12. CUSTOMER ARCHIVE / RESTORE
        ===================================================== */

        archiveToggle?.addEventListener("click", async () => {
            if (!currentThread) return;

            const nextStatus =
                currentThread.status === "archived"
                    ? "open"
                    : "archived";

            archiveToggle.disabled = true;

            try {
                await apiRequest(
                    "customer_archive_thread",
                    "POST",
                    { status: nextStatus }
                );

                currentThread.status = nextStatus;
                showArchived = nextStatus === "archived";

                renderUserInbox();

                showNotification(
                    nextStatus === "archived"
                        ? "Conversation archived."
                        : "Conversation restored.",
                    "success"
                );
            } catch (error) {
                showNotification(error.message, "error");
            } finally {
                archiveToggle.disabled = false;
            }
        });

        /* =====================================================
           13. EMOJI PICKER
        ===================================================== */

        if (emojiToggle && emojiPicker && messageInput) {
            emojiToggle.addEventListener("click", () => {
                const open = emojiPicker.hidden;

                emojiPicker.hidden = !open;

                emojiToggle.setAttribute(
                    "aria-expanded",
                    String(open)
                );
            });

            emojiPicker.addEventListener("click", event => {
                const choice = event.target.closest("[data-emoji]");
                if (!choice) return;

                const start =
                    messageInput.selectionStart ??
                    messageInput.value.length;

                const end =
                    messageInput.selectionEnd ??
                    messageInput.value.length;

                messageInput.setRangeText(
                    choice.dataset.emoji,
                    start,
                    end,
                    "end"
                );

                messageInput.focus();
                emojiPicker.hidden = true;

                emojiToggle.setAttribute("aria-expanded", "false");
            });
        }

        /* =====================================================
           14. CUSTOMER MESSAGE DELETE
        ===================================================== */

        function closeDeleteConfirm() { deleteOverlay?.remove(); deleteOverlay = null; }

        async function showDeleteConfirm(messageId) {
            await window.IslaDeleteConfirm.run({title:"Delete Message?",description:"This permanently deletes the selected message from your conversation.",confirmLabel:"Delete Message",word:"DELETE"},async()=>{
                await apiRequest("customer_delete_message","POST",{message_id:messageId,confirm_word:"DELETE"});
                showNotification("Message deleted.","success");await loadCustomerMessages();
            }).catch(error=>showNotification(error.message||"Message could not be deleted.","error"));
        }

        chatContainer?.addEventListener("click", event => {
            const editButton = event.target.closest(".message-btn.edit");
            if (editButton) {
                editingMessageId = Number(editButton.dataset.messageId);
                const message = customerMessages.find(item => Number(item.id) === editingMessageId);
                editingMessageDraft = String(message?.body || "");
                renderUserInbox();
                chatContainer.querySelector(".message-edit-input")?.focus();
                return;
            }

            const cancelEditButton = event.target.closest(".message-btn.edit-cancel");
            if (cancelEditButton) {
                editingMessageId = null;
                editingMessageDraft = "";
                renderUserInbox();
                return;
            }

            const saveEditButton = event.target.closest(".message-btn.edit-save");
            if (saveEditButton) {
                const messageId = Number(saveEditButton.dataset.messageId);
                const message = customerMessages.find(item => Number(item.id) === messageId);
                const editor = saveEditButton.closest(".message-edit-form");
                const input = editor?.querySelector(".message-edit-input");
                const error = editor?.querySelector(".message-edit-error");
                const body = input?.value.trim() || "";

                if (!messageId || !message || !input || !body || body.length > 5000) {
                    if (error) {
                        error.textContent = "Enter a message of 1 to 5,000 characters.";
                        error.hidden = false;
                    }
                    return;
                }

                saveEditButton.disabled = true;
                apiRequest("customer_edit_message", "POST", {
                    message_id: messageId,
                    message: body
                }).then(() => {
                    message.body = body;
                    message.display_body = body;
                    editingMessageId = null;
                    editingMessageDraft = "";
                    showNotification("Your message was updated.", "success");
                    renderUserInbox();
                }).catch(requestError => {
                    if (error) {
                        error.textContent = requestError.message || "Unable to update your message.";
                        error.hidden = false;
                    }
                    saveEditButton.disabled = false;
                });
                return;
            }

            const reactionButton = event.target.closest(
                ".customer-message-reaction"
            );

            if (reactionButton) {
                const messageId = Number(reactionButton.dataset.messageId);
                const message = customerMessages.find(item =>
                    Number(item.id) === messageId
                );

                if (!messageId || !message || reactionButton.disabled) return;

                reactionButton.disabled = true;

                apiRequest("customer_react_message", "POST", {
                    message_id: messageId
                }).then(result => {
                    message.reaction_count = Number(result.reaction_count) || 0;
                    message.reacted_by_me =
                        Number(result.reacted_by_me) === 1 ? 1 : 0;

                    const reacted = message.reacted_by_me === 1;
                    reactionButton.classList.toggle("is-reacted", reacted);
                    reactionButton.setAttribute("aria-pressed", String(reacted));
                    reactionButton.setAttribute(
                        "aria-label",
                        reacted ? "Remove heart reaction" : "React with a heart"
                    );
                    reactionButton.title = reacted
                        ? "Remove heart reaction"
                        : "React with a heart";

                    const count = reactionButton.querySelector(".reaction-count");
                    count.textContent = String(message.reaction_count);
                    count.hidden = message.reaction_count < 1;
                }).catch(error => {
                    showNotification(
                        error.message || "Unable to update reaction.",
                        "error"
                    );
                }).finally(() => {
                    reactionButton.disabled = false;
                });

                return;
            }

            const button = event.target.closest(
                ".message-btn.delete"
            );

            if (!button) return;

            const messageId = Number(button.dataset.messageId);

            if (messageId > 0) {
                showDeleteConfirm(messageId);
            }
        });

        chatContainer?.addEventListener("input", event => {
            if (event.target.matches(".message-edit-input")) {
                editingMessageDraft = event.target.value;
            }
        });

        /* =====================================================
           15. NEWSLETTER DEMO
        ===================================================== */

        newsletterForm?.addEventListener("submit", event => {
            event.preventDefault();

            const input = $("newsletterEmail");
            const email = input?.value.trim() || "";

            if (!email) {
                showNotification(
                    "Please enter your email address.",
                    "error"
                );
                input?.focus();
                return;
            }

            if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/i.test(email)) {
                showNotification(
                    "Please enter a valid email address.",
                    "error"
                );
                input?.focus();
                return;
            }

            showNotification(
                "Thank you for your interest in Isla De Amor! Newsletter registration is still a demo.",
                "success"
            );

            newsletterForm.reset();
        });

        /* =====================================================
           16. SCROLL REVEAL ANIMATIONS
        ===================================================== */

        const revealElements = document.querySelectorAll(
            ".card, .map-section, #contactForm, .service-card, " +
            ".contact-card, .contact-info, .message-hub, " +
            ".section-title, .about-card"
        );

        const reduceMotion = window.matchMedia(
            "(prefers-reduced-motion: reduce)"
        ).matches;

        if (
            !reduceMotion &&
            "IntersectionObserver" in window
        ) {
            const observer = new IntersectionObserver(
                (entries, currentObserver) => {
                    entries.forEach(entry => {
                        if (!entry.isIntersecting) return;

                        entry.target.classList.add("is-visible");
                        entry.target.style.opacity = "1";
                        entry.target.style.transform = "translateY(0)";

                        currentObserver.unobserve(entry.target);
                    });
                },
                { threshold: 0 }
            );

            revealElements.forEach(element => {
                element.classList.add("scroll-reveal");
                observer.observe(element);
            });
        } else {
            revealElements.forEach(element => {
                element.style.opacity = "1";
                element.style.transform = "translateY(0)";
            });
        }

        /* =====================================================
           17. ACTIVE NAVIGATION LINK
        ===================================================== */

        document.querySelectorAll(
            ".navbar a, .nav-links a"
        ).forEach(link => {
            const href = link.getAttribute("href");
            if (!href) return;

            const page = href
                .split("/")
                .pop()
                .split("#")[0]
                .split("?")[0]
                .toLowerCase();

            if (page === "contact_us.php") {
                link.classList.add("active");
                link.setAttribute("aria-current", "page");
            }
        });

        /* =====================================================
           18. KEYBOARD SHORTCUTS
        ===================================================== */

        document.addEventListener("keydown", event => {
            if (event.key === "Escape") {
                closeSearch();
                closeAccountMenu();
                closeDeleteConfirm();

                if (emojiPicker) {
                    emojiPicker.hidden = true;
                }
            }

            const tag = document.activeElement?.tagName || "";

            const typing = [
                "INPUT",
                "TEXTAREA",
                "SELECT"
            ].includes(tag);

            if (
                event.key === "/" &&
                !typing &&
                !event.ctrlKey &&
                !event.metaKey &&
                !event.altKey
            ) {
                if (!searchPanel) return;

                event.preventDefault();

                if (searchPanel.hidden) {
                    openSearch();
                } else {
                    searchInput?.focus();
                }
            }
        });

        /* =====================================================
           19. CROSS-TAB THEME / ACCOUNT SYNC
        ===================================================== */

        window.addEventListener("storage", event => {
            if (event.key === THEME_KEY) {
                applyTheme(
                    event.newValue === "dark" ? "dark" : "light"
                );
            }

            if (
                [
                    "isLoggedIn",
                    "currentUserId",
                    "userName",
                    "userEmail"
                ].includes(event.key)
            ) {
                renderAccountMenu();
            }

            if (event.key === "favoriteServices") {
                document.dispatchEvent(
                    new CustomEvent("islaFavoritesChanged")
                );
            }
        });

        /* =====================================================
           20. DATABASE INBOX REFRESH
           Refresh when the customer returns to the page.
           Poll periodically so new admin replies appear.
        ===================================================== */

        loadCustomerMessages();

        window.addEventListener("focus", () => {
            loadCustomerMessages({ silent: true });
        });

        document.addEventListener("visibilitychange", () => {
            if (!document.hidden) {
                loadCustomerMessages({ silent: true });
            }
        });

        refreshTimer = window.setInterval(() => {
            if (!document.hidden) {
                loadCustomerMessages({ silent: true });
            }
        }, 15000);

        /* =====================================================
           21. INITIAL SETUP
        ===================================================== */

        console.log(
            "Isla De Amor Contact.js initialized — database messaging enabled."
        );
    }

    if (document.readyState === "loading") {
        document.addEventListener(
            "DOMContentLoaded",
            startContactPage,
            { once: true }
        );
    } else {
        startContactPage();
    }
})();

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
    }, { threshold: 0, rootMargin: '0px 0px -45px 0px' });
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
   END OF CONTACT.JS (with Frontend_Polish.js + Isla_Motion.js merged)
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
