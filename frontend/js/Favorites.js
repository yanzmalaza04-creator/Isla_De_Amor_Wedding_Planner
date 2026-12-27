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
   ISLA DE AMOR — SHARED FAVORITES SYSTEM
   jQuery + Bootstrap 5
   Compatible with Services.php and Favorites.php

   IMPORTANT:
   Storage key stays "favoriteServices" to match the original
   Services/Favorites data and avoid losing existing saved items.
============================================================ */
(function ($, window, document) {
    "use strict";

    if (!$) {
        console.error("Isla De Amor Favorites requires jQuery.");
        return;
    }

    if (window.__islaFavoritesJQueryInitialized) return;
    window.__islaFavoritesJQueryInitialized = true;

    if (!document.getElementById("isla-shared-floating-controls-css")) {
        const $countCss = $("<style id='isla-shared-floating-controls-css'></style>");
        $countCss.text(`
            .heart-menu-btn,.heart-menu-toggle,#menuToggle,#heartMenuToggle{position:relative}
            .favorite-menu-count{position:absolute;top:-7px;right:-7px;min-width:20px;height:20px;padding:0 5px;border:2px solid #fff;border-radius:999px;background:#d94f7d;color:#fff;font-size:10px;font-weight:800;line-height:16px;text-align:center;box-shadow:0 4px 12px rgba(121,58,79,.24)}
            .favorite-menu-inline-count,.booking-menu-inline-count{margin-left:4px;font-size:11px;font-weight:800;color:#d94f7d}
            body.dark-mode #menuToggle span.favorite-menu-count,body.dark-mode #heartMenuToggle span.favorite-menu-count,body.dark-mode .heart-menu-btn span.favorite-menu-count,body.dark-mode .heart-menu-toggle span.favorite-menu-count{border-color:#fff!important;background:#dc3545!important;color:#fff!important}
            body.dark-mode .favorite-menu-inline-count,body.dark-mode .booking-menu-inline-count{color:#ff6478!important}
            body.dark-mode .heart-menu-btn,body.dark-mode .heart-menu-toggle{border-color:#d94f7d!important;background:#d94f7d!important;color:#fff!important}
            body.dark-mode .favorite-btn.active,body.dark-mode .favorite-btn.is-favorite,body.dark-mode .favorite-btn[aria-pressed="true"]{border-color:#d94f7d!important;background:#d94f7d!important;color:#fff!important}
            body.dark-mode .card .favorite-btn.active>i,body.dark-mode .card .favorite-btn.is-favorite>i,body.dark-mode .card .favorite-btn[aria-pressed="true"]>i,body.dark-mode .package-card .favorite-btn.active>i,body.dark-mode .package-card .favorite-btn.is-favorite>i,body.dark-mode .package-card .favorite-btn[aria-pressed="true"]>i{color:#fff!important}
            body.dark-mode #menuToggle.heart-menu-btn>i,body.dark-mode #heartMenuToggle.heart-menu-btn>i{color:#fff!important}
            #backToTop>i{display:block;color:inherit;line-height:1}
            body.dark-mode #backToTop{border-color:#e1bd79!important;background:#e1bd79!important;color:#102d40!important}
            body.dark-mode #backToTop>i{color:#102d40!important}
            @media(max-width:600px){#backToTop{right:16px!important;bottom:132px!important;width:44px!important;height:44px!important}}
            @media(max-width:380px){#backToTop{right:14px!important;bottom:14px!important;width:43px!important;height:43px!important}}
        `);
        $("head").append($countCss);
    }

    const STORAGE_KEY = "favoriteServices";
    const THEME_KEY = "islaTheme:user-" + (localStorage.getItem("currentUserId") || "guest");
    let toastTimer = null;

    const text = value => String(value == null ? "" : value);
    const normalize = value => text(value)
        .toLowerCase()
        .replace(/[_-]+/g, " ")
        .replace(/\s+/g, " ")
        .trim();

    const escapeHTML = value => text(value).replace(/[&<>"']/g, character => ({
        "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
    })[character]);

    function readJSON(key, fallback) {
        try {
            const value = localStorage.getItem(key);
            return value === null ? fallback : JSON.parse(value);
        } catch (error) {
            console.error("Unable to read " + key + ":", error);
            return fallback;
        }
    }

    function writeJSON(key, value) {
        try {
            localStorage.setItem(key, JSON.stringify(value));
            return true;
        } catch (error) {
            console.error("Unable to save " + key + ":", error);
            showToast("Unable to save favorites. Check your browser storage.");
            return false;
        }
    }

    function getFavoriteId(item) {
        if (item && typeof item === "object") {
            return text(item.id ?? item.serviceId ?? item.service ?? item.name ?? item.title).trim();
        }
        return text(item).trim();
    }

    function resolveFavoriteImage(value) {
        const image = text(value).trim();
        if (!image) return "";
        // Keep absolute URLs, data URLs and root-relative paths unchanged.
        if (/^(https?:)?\/\//i.test(image) || /^(data:|blob:|\/)/i.test(image)) return image;
        // MySQL stores paths relative to the project root, while Favorites.php
        // is nested in frontend/pages/.
        if (/^(\.\.\/)+/.test(image)) return image;
        return "../../" + image.replace(/^\.\//, "").replace(/^\/+/, "");
    }

    function normalizeFavorite(item) {
        if (typeof item === "string" || typeof item === "number") {
            return {
                id: text(item), name: text(item), category: "services",
                description: "", price: 0, image: "", detailsUrl: "", bookUrl: ""
            };
        }
        if (!item || typeof item !== "object") return null;

        const id = getFavoriteId(item);
        if (!id) return null;

        return {
            ...item,
            id,
            name: text(item.name || item.title || id),
            category: normalize(item.category || "services"),
            description: text(item.description || item.details || ""),
            price: Number(String(item.price ?? item.amount ?? 0).replace(/[^0-9.]/g, "")) || 0,
            image: resolveFavoriteImage(item.image || item.image_path || item.img || ""),
            detailsUrl: text(item.detailsUrl || item.viewUrl || item.details || ""),
            bookUrl: text(item.bookUrl || item.bookingUrl || "")
        };
    }

    function getFavorites() {
        const stored = readJSON(STORAGE_KEY, []);
        let items = [];

        if (Array.isArray(stored)) {
            items = stored;
        } else if (stored && typeof stored === "object") {
            Object.entries(stored).forEach(([category, list]) => {
                if (!Array.isArray(list)) return;
                list.forEach(item => {
                    if (item && typeof item === "object") {
                        items.push({ ...item, category: item.category || category });
                    } else {
                        items.push({ id: text(item), name: text(item), category });
                    }
                });
            });
        }

        const unique = new Map();
        items.forEach(item => {
            const normalized = normalizeFavorite(item);
            if (normalized) unique.set(normalized.id, normalized);
        });
        return Array.from(unique.values());
    }

    function saveFavorites(items) {
        return writeJSON(STORAGE_KEY, items.map(normalizeFavorite).filter(Boolean));
    }

    /* ============================================================
       DATABASE SYNC
       localStorage stays as an instant cache so the heart toggles
       without a round trip and still works when signed out. When a
       customer is signed in, MySQL is the source of truth: the list
       is pulled from api/favorites.php on load and every toggle is
       written there, so favorites survive logout and another device.
    ============================================================ */

    const FAVORITES_API = (function () {
        const path = window.location.pathname;
        return path.indexOf("/pages/") !== -1
            ? "../../api/favorites.php"
            : "api/favorites.php";
    })();
    const BOOKINGS_API = window.location.pathname.indexOf("/pages/") !== -1
        ? "../../api/bookings.php"
        : "api/bookings.php";

    let favoritesSignedIn = false;
    let favoritesCsrf = "";
    let customerBookingCount = null;

    async function syncCustomerBookingCount() {
        try {
            const response = await fetch(BOOKINGS_API + "?list=1", {
                credentials: "same-origin",
                headers: { Accept: "application/json" },
                cache: "no-store"
            });
            const payload = await response.json();
            if (!response.ok || !payload || payload.success !== true ||
                typeof payload.signed_in !== "boolean") {
                throw new Error(payload && payload.message
                    ? payload.message
                    : "The booking list response was invalid.");
            }

            if (!payload.signed_in) {
                customerBookingCount = 0;
            } else {
                customerBookingCount = Array.isArray(payload.bookings)
                    ? payload.bookings.length
                    : 0;
            }
            showFavoriteHeartState();
        } catch (error) {
            console.error("Unable to load the customer booking count:", error);
        }
    }

    function favoritesRequest(action, payload) {
        const body = new FormData();
        body.append("action", action);
        Object.keys(payload || {}).forEach(key => body.append(key, payload[key]));

        return fetch(FAVORITES_API, {
            method: "POST",
            credentials: "same-origin",
            headers: favoritesCsrf ? { "X-CSRF-Token": favoritesCsrf } : {},
            body: body
        }).then(response => response.json().then(data => {
            if (!response.ok || !data.success) {
                throw new Error(data.message || "Favorites could not be saved.");
            }
            return data;
        }));
    }

    function favoritesSyncFromDatabase() {
        return fetch(FAVORITES_API + "?list=1", {
            credentials: "same-origin",
            headers: { Accept: "application/json" }
        })
            .then(response => response.json())
            .then(data => {
                if (!data || !data.success) return;
                favoritesSignedIn = data.signed_in === true;
                favoritesCsrf = data.csrf_token || "";

                if (!favoritesSignedIn) return;

                const remote = (data.favorites || []).map(entry => normalizeFavorite({
                    id: entry.service_key,
                    name: entry.name,
                    category: entry.category,
                    description: entry.description,
                    price: entry.price,
                    image: entry.image_path,
                    icon: entry.icon
                })).filter(Boolean);

                // One-time migration: keep favorites saved by the older localStorage-only version.
                // After migration, MySQL remains authoritative across devices.
                let migrationKey = "islaFavoritesMigrated:account";
                try {
                    const accountId = localStorage.getItem("currentUserId") || "account";
                    migrationKey = "islaFavoritesMigrated:" + accountId;
                } catch (error) {}

                let merged = remote;
                let legacyToUpload = [];
                let migrated = false;
                try { migrated = localStorage.getItem(migrationKey) === "1"; } catch (error) {}

                if (!migrated) {
                    const remoteIds = new Set(remote.map(item => item.id));
                    legacyToUpload = getFavorites().filter(item => !remoteIds.has(item.id));
                    merged = remote.concat(legacyToUpload);
                }

                writeJSON(STORAGE_KEY, merged);
                showFavoriteHeartState();
                renderFavoritesPage();

                if (!migrated && legacyToUpload.length) {
                    let migrationFailed = false;
                    legacyToUpload.reduce((queue, item) => queue.then(() =>
                        favoritesRequest("toggle", { service_key: item.id }).catch(error => {
                            migrationFailed = true;
                            console.warn("Could not migrate a saved favorite:", item.id, error);
                        })
                    ), Promise.resolve()).then(() => {
                        if (!migrationFailed) {
                            try { localStorage.setItem(migrationKey, "1"); } catch (error) {}
                        }
                    });
                } else if (!migrated) {
                    try { localStorage.setItem(migrationKey, "1"); } catch (error) {}
                }
            })
            .catch(error => {
                console.warn("Favorites could not be synced from the database:", error);
            });
    }

    function favoritesPersistToggle(serviceKey, shouldExist) {
        if (!favoritesSignedIn || !serviceKey) return Promise.resolve();

        return favoritesRequest("toggle", { service_key: serviceKey })
            .then(data => {
                /* the server is authoritative: if it disagrees with the
                   optimistic local state, correct the local cache */
                if (typeof data.favorite === "boolean" && data.favorite !== shouldExist) {
                    const current = getFavorites();
                    const without = current.filter(entry => entry.id !== serviceKey);
                    writeJSON(STORAGE_KEY, data.favorite
                        ? without.concat({ id: serviceKey, name: serviceKey })
                        : without);
                    showFavoriteHeartState();
                    renderFavoritesPage();
                }
            })
            .catch(error => {
                showToast(error.message || "Favorites could not be saved.", "error");
            });
    }

    window.islaFavoritesSync = favoritesSyncFromDatabase;

    function showToast(message, type) {
        let $toast = $("#favoritesToast");
        if (!$toast.length) {
            $toast = $('<div id="favoritesToast" class="favorites-toast" role="status" aria-live="polite"></div>');
            $("body").append($toast);
        }
        $toast
            .toggleClass("toast-error", type === "error")
            .text(message)
            .addClass("show");

        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(function () {
            $toast.removeClass("show");
        }, 2600);
    }

    function formatPrice(price) {
        return "₱" + (Number(price) || 0).toLocaleString("en-PH", {
            minimumFractionDigits: 0,
            maximumFractionDigits: 2
        });
    }

    function inferCategory($element, packageCard) {
        if (packageCard) return "packages";

        const explicit = normalize(
            $element.attr("data-category") ||
            $element.closest("[data-category]").attr("data-category") || ""
        );

        if (explicit) {
            if (["venue", "venues"].includes(explicit)) return "venues";
            if (["gown", "gowns", "bridal gown"].includes(explicit)) return "gowns";
            if (["suit", "suits"].includes(explicit)) return "suits";
            if (["food", "catering"].includes(explicit)) return "food";
            if (["package", "packages"].includes(explicit)) return "packages";
            if (["other services", "other service"].includes(explicit)) return "services";
            return explicit;
        }

        const sectionId = normalize($element.closest("section").attr("id") || "");
        if (["venues", "wedding venues"].includes(sectionId)) return "venues";
        if (["gowns", "bridal gowns"].includes(sectionId)) return "gowns";
        if (["groom", "suits"].includes(sectionId)) return "suits";
        if (["food", "catering"].includes(sectionId)) return "food";
        if (["weddingpackages", "packages"].includes(sectionId)) return "packages";
        return "services";
    }

    function getCardData($card, packageCard) {
        const title = text($card.find("h3").first().text() || $card.attr("data-service") || "Wedding Service").trim();
        const $image = $card.find("img").first();
        const image = $image.length ? ($image.attr("src") || $image[0].src) : "";
        const description = text(
            $card.find(".package-description").first().text() ||
            $card.find(".card-body p").first().text() ||
            $card.find("p").first().text() || ""
        ).trim();

        const priceText = text(
            $card.attr("data-price") ||
            $card.find(".package-price h2, .card-body .price, .price").first().text() || "0"
        );
        const price = Number(priceText.replace(/[^0-9.]/g, "")) || 0;
        const category = inferCategory($card, packageCard);

        let id = text(
            $card.attr("data-service") ||
            $card.attr("data-package") ||
            $card.attr("id") || title
        ).trim();

        if (packageCard && $card.attr("data-package")) id = $card.attr("data-package");

        const $detailLink = $card.find('a[href*="View_Details.php"]').first();
        const $bookingLink = $card.find('a[href*="Book_Now.php"]').first();

        let detailsUrl = $detailLink.attr("href") || "";
        let bookUrl = $bookingLink.attr("href") || "";

        if (packageCard) {
            const packageId = $card.attr("data-package") || id;
            bookUrl = "Book_Now.php?package=" + encodeURIComponent(packageId);
            detailsUrl = "Services.php#weddingPackages";
        } else {
            if (!detailsUrl) detailsUrl = "View_Details.php?id=" + encodeURIComponent(id);
            if (!bookUrl) bookUrl = "Book_Now.php?service=" + encodeURIComponent(id);
        }

        return { id, name: title, category, description, price, image, detailsUrl, bookUrl };
    }

    function showFavoriteHeartState() {
        const favorites = getFavorites();
        const ids = new Set(favorites.map(item => item.id));
        const favoriteCount = favorites.length;
        const bookingCount = customerBookingCount ?? 0;
        const count = favoriteCount + bookingCount;

        $(".heart-menu-btn, #menuToggle").each(function () {
            const $button = $(this);
            let $badge = $button.find(".favorite-menu-count").first();
            if (!$badge.length) {
                $badge = $('<span class="favorite-menu-count" aria-hidden="true"></span>');
                $button.append($badge);
            }
            const badgeText = count > 99 ? "99+" : String(count);
            if ($badge.text() !== badgeText) $badge.text(badgeText);
            $badge.toggle(count > 0);
            const ariaLabel = count > 0
                ? "Open account menu, " + count + " item" + (count === 1 ? "" : "s") +
                  " saved (" + bookingCount + " booking" + (bookingCount === 1 ? "" : "s") +
                  ", " + favoriteCount + " favorite" + (favoriteCount === 1 ? "" : "s") + ")"
                : "Open account menu";
            if ($button.attr("aria-label") !== ariaLabel) $button.attr("aria-label", ariaLabel);
        });

        $('a[href="Favorites.php"], a[href="./Favorites.php"]').each(function () {
            const $link = $(this);
            let $inline = $link.find(".favorite-menu-inline-count").first();
            if (!$inline.length) {
                $inline = $('<span class="favorite-menu-inline-count"></span>');
                $link.append($inline);
            }
            const inlineText = favoriteCount > 0 ? " (" + favoriteCount + ")" : "";
            if ($inline.text() !== inlineText) $inline.text(inlineText);
        });

        if (customerBookingCount !== null) {
            $("#menuDropdown a[href*='My_bookings.php'], .heart-menu-dropdown a[href*='My_bookings.php'], .profile-dropdown a[href*='My_bookings.php']")
                .each(function () {
                    const $link = $(this);
                    let $inline = $link.find(".booking-menu-inline-count").first();
                    if (!$inline.length) {
                        $inline = $('<span class="booking-menu-inline-count"></span>');
                        $link.append($inline);
                    }
                    const inlineText = customerBookingCount > 0 ? " (" + customerBookingCount + ")" : "";
                    if ($inline.text() !== inlineText) $inline.text(inlineText);
                });
        }

        $(".card[data-service], .package-card[data-package]").each(function () {
            const $card = $(this);
            const isPackage = $card.is(".package-card");
            const data = getCardData($card, isPackage);
            const $button = $card.find(".favorite-btn").first();
            if (!$button.length) return;

            const active = ids.has(data.id);
            $button.toggleClass("is-favorite active", active)
                .attr("aria-pressed", String(active))
                .attr("aria-label", (active ? "Remove " : "Add ") + data.name +
                    (active ? " from" : " to") + " favorites");
        });
    }

    function showPackageHeartButtons() {
        $(".package-card[data-package]").each(function () {
            const $card = $(this);
            const $image = $card.find(".package-image").first();
            if (!$image.length || $image.find(".favorite-btn").length) return;

            const name = $card.find("h3").first().text().trim() || "package";
            $('<button type="button" class="favorite-btn package-favorite-btn" aria-pressed="false"></button>')
                .attr("aria-label", "Add " + name + " to favorites")
                .html('<i class="fa-solid fa-heart" aria-hidden="true"></i>')
                .appendTo($image);
        });
    }

    function toggleFavorite(item) {
        const favorite = normalizeFavorite(item);
        if (!favorite) {
            showToast("This service could not be saved.", "error");
            return;
        }

        const favorites = getFavorites();
        const exists = favorites.some(entry => entry.id === favorite.id);
        const updated = exists
            ? favorites.filter(entry => entry.id !== favorite.id)
            : favorites.concat(favorite);

        if (!saveFavorites(updated)) return;

        showFavoriteHeartState();
        renderFavoritesPage();
        showToast(exists
            ? favorite.name + " removed from favorites."
            : favorite.name + " added to favorites.");

        /* mirror the change into MySQL when a customer is signed in */
        favoritesPersistToggle(favorite.id, !exists);
    }

    /* Services page: delegated jQuery click handler */
    $(document)
        .off("click.islaFavorites", ".favorite-btn")
        .on("click.islaFavorites", ".favorite-btn", function (event) {
            const $button = $(this);
            const $card = $button.closest(".card[data-service], .package-card[data-package]");
            if (!$card.length) return;

            event.preventDefault();
            event.stopPropagation();

            toggleFavorite(getCardData($card, $card.is(".package-card")));
        });

    /* Favorites page selectors */
    const $favoritesGrid = $("#favoritesGrid");
    const $favoritesEmpty = $("#favoritesEmpty");
    const $favoritesNoMatches = $("#favoritesNoMatches");
    const $favoritesCount = $("#favoritesCount");
    const $favoritesSubtitle = $("#favoritesSubtitle");
    const $favoritesSearch = $("#favoritesSearch");
    const $favoritesCategory = $("#favoritesCategory");
    const $clearFavorites = $("#clearFavorites");
    const $resetFilters = $("#resetFavoritesFilters");

    function categoryLabel(category) {
        const labels = {
            venues: "Wedding Venues",
            gowns: "Bridal Gowns",
            suits: "Groom Suits",
            food: "Food & Catering",
            services: "Other Services",
            packages: "Wedding Packages"
        };
        return labels[normalize(category)] || "Wedding Services";
    }

    function categoryMatches(item, selected) {
        if (!selected || selected === "all") return true;
        const category = normalize(item.category);
        const aliases = {
            venues: ["venue", "venues"],
            gowns: ["gown", "gowns", "bridal gown"],
            suits: ["suit", "suits"],
            food: ["food", "catering"],
            services: ["services", "service", "other services", "other service"],
            packages: ["package", "packages"]
        };
        return (aliases[selected] || [selected]).includes(category);
    }

    function matchesSearch(item, query) {
        if (!query) return true;
        const haystack = normalize([
            item.name, item.description, item.category, item.price, item.id
        ].join(" "));
        return query.split(/\s+/).every(word => haystack.includes(word));
    }

    function createFavoriteCard(item, index) {
        const imageMarkup = item.image
            ? '<img src="' + escapeHTML(item.image) + '" alt="' + escapeHTML(item.name) + '" loading="lazy" onerror="this.onerror=null;this.hidden=true;this.nextElementSibling.hidden=false;"><div class="favorite-image-placeholder" hidden><i class="fa-regular fa-heart" aria-hidden="true"></i></div>'
            : '<div class="favorite-image-placeholder"><i class="fa-regular fa-heart" aria-hidden="true"></i></div>';

        const priceMarkup = item.price > 0
            ? '<div class="favorite-price"><small>Listed price</small>' + formatPrice(item.price) + '</div>'
            : '<div class="favorite-price">Price upon inquiry</div>';

        const detailsUrl = item.detailsUrl || "Services.php";
        const bookUrl = item.bookUrl || "Book_Now.php";
        const categoryKey = normalize(item.category);
        const tryOnMarkup = ["gown", "gowns", "bridal gown", "bridal gowns", "suit", "suits", "groom suit", "groom suits"].includes(categoryKey)
            ? `<a class="favorite-details-btn" href="Fitting_Room.php?outfit_id=${encodeURIComponent(item.id)}">Try it on</a>`
            : "";

        return $(`
            <article class="favorite-card" style="animation-delay:${Math.min(index, 8) * 45}ms">
                <div class="favorite-image">
                    ${imageMarkup}
                    <span class="favorite-category">${escapeHTML(categoryLabel(item.category))}</span>
                    <button type="button"
                            class="remove-favorite-btn"
                            data-remove-favorite="${escapeHTML(item.id)}"
                            aria-label="Remove ${escapeHTML(item.name)} from favorites">
                        <i class="fa-solid fa-heart" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="favorite-card-content">
                    <h3>${escapeHTML(item.name)}</h3>
                    <p class="favorite-description">${escapeHTML(item.description || "A beautiful choice for your wedding celebration.")}</p>
                    ${priceMarkup}
                    <div class="favorite-actions">
                        <a class="favorite-details-btn" href="${escapeHTML(detailsUrl)}">View Details</a>
                        ${tryOnMarkup}
                        <a class="favorite-book-btn" href="${escapeHTML(bookUrl)}">Book Now <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                    </div>
                </div>
            </article>
        `);
    }

    function renderFavoritesPage() {
        if (!$favoritesGrid.length) return;

        const allFavorites = getFavorites();
        const query = normalize($favoritesSearch.val() || "");
        const selectedCategory = $favoritesCategory.val() || "all";
        const filtered = allFavorites.filter(item =>
            categoryMatches(item, selectedCategory) && matchesSearch(item, query)
        );

        $favoritesGrid.empty();
        $.each(filtered, function (index, item) {
            $favoritesGrid.append(createFavoriteCard(item, index));
        });

        $favoritesCount.text(allFavorites.length);
        $favoritesSubtitle.text(allFavorites.length
            ? "You have saved " + allFavorites.length + " wedding service" + (allFavorites.length === 1 ? "" : "s") + "."
            : "Your favorite wedding services will appear here.");

        const hasAny = allFavorites.length > 0;
        const hasMatches = filtered.length > 0;

        $favoritesEmpty.prop("hidden", hasAny);
        $favoritesNoMatches.prop("hidden", !hasAny || hasMatches);
        $clearFavorites.prop("disabled", !hasAny).css("opacity", hasAny ? "1" : "0.5");
    }

    /* Remove one saved item */
    $(document)
        .off("click.islaFavoritesRemove", "[data-remove-favorite]")
        .on("click.islaFavoritesRemove", "[data-remove-favorite]", async function () {
            const id = text($(this).attr("data-remove-favorite"));
            const item = getFavorites().find(favorite => favorite.id === id);
            await window.IslaDeleteConfirm.run({title:"Remove Favorite?",description:`Remove ${item?.name || "this item"} from your saved favorites?`,confirmLabel:"Remove",requireWord:false},async()=>{
                if (favoritesSignedIn) await favoritesRequest("toggle", {service_key:id});
                const updated = getFavorites().filter(favorite => favorite.id !== id);
                if (!saveFavorites(updated)) throw new Error("The favorite could not be removed from local storage.");
                showFavoriteHeartState(); renderFavoritesPage();
                showToast(item ? item.name + " removed from favorites." : "Favorite removed.");
            }).catch(error=>showToast(error.message||"Favorite could not be removed.","error"));
        });

    $favoritesSearch.off("input.islaFavorites").on("input.islaFavorites", renderFavoritesPage);
    $favoritesCategory.off("change.islaFavorites").on("change.islaFavorites", renderFavoritesPage);

    $resetFilters.off("click.islaFavorites").on("click.islaFavorites", function () {
        $favoritesSearch.val("");
        $favoritesCategory.val("all");
        renderFavoritesPage();
    });

    /* Clear all favorites: Bootstrap modal if available, confirm fallback */
    async function clearAllFavorites() {
        const favorites = getFavorites(); if (!favorites.length) return;
        try { if (favoritesSignedIn) await favoritesRequest("clear", {confirm_word:"DELETE"}); }
        catch(error){showToast(error.message||"Favorites could not be cleared on the server.","error");return;}
        if(!saveFavorites([]))return; showFavoriteHeartState(); renderFavoritesPage(); showToast("All favorites have been removed.");
    }

    async function showClearConfirmation() {
        if (!getFavorites().length) return;
        await window.IslaDeleteConfirm.run({title:"Clear All Favorites?",description:"This will remove every saved favorite from your account. Your bookings and account will remain untouched.",confirmLabel:"Clear Favorites",word:"DELETE"},clearAllFavorites).catch(error=>showToast(error.message||"Favorites could not be cleared.","error"));
    }

    $clearFavorites.off("click.islaFavorites").on("click.islaFavorites", showClearConfirmation);

    /* Light/dark mode */
    function applyTheme(theme, persist) {
        const dark = theme === "dark";
        $("body").toggleClass("dark-mode", dark).toggleClass("light-mode", !dark);

        $("#themeIcon").html(dark
            ? '<i class="fa-regular fa-sun" aria-hidden="true"></i>'
            : '<i class="fa-regular fa-moon" aria-hidden="true"></i>');

        $("#themeToggle")
            .attr("aria-pressed", String(dark))
            .attr("aria-label", dark ? "Switch to light mode" : "Switch to dark mode");

        if (persist) {
            try {
                localStorage.setItem(THEME_KEY, dark ? "dark" : "light");
            } catch (error) {
                console.error("Could not save theme:", error);
            }
        }
    }

    const ownsPageTheme = /\/(?:Home_page|Contact_Us|Book_Now|Services)\.php$/i.test(window.location.pathname) ||
        Boolean(window.__islaServicesInitialized);
    if (!ownsPageTheme) {
        let savedTheme = "light";
        try {
            savedTheme = localStorage.getItem(THEME_KEY) || "light";
        } catch (error) {
            // Use light mode when storage is unavailable.
        }
        applyTheme(savedTheme, false);
    }

    // These pages already initialize their own theme controller.
    const isServicesPage = /\/Services\.php$/i.test(window.location.pathname);
    if (ownsPageTheme || isServicesPage) {
        $("#themeToggle").off("click.islaFavorites");
    } else {
        $("#themeToggle").off("click.islaFavorites").on("click.islaFavorites", function (event) {
            event.preventDefault();
            applyTheme($("body").hasClass("dark-mode") ? "light" : "dark", true);
        });
    }

    /* Sync changes made in another browser tab */
    $(window).off("storage.islaFavorites").on("storage.islaFavorites", function (event) {
        const original = event.originalEvent;
        if (!original) return;

        if (original.key === STORAGE_KEY) {
            showFavoriteHeartState();
            renderFavoritesPage();
        }

        if (original.key === THEME_KEY && original.newValue) {
            applyTheme(original.newValue, false);
        }
    });

    /* Public helpers for Services.js or other pages */
    window.addIslaFavorite = function (item) {
        const favorite = normalizeFavorite(item);
        if (!favorite) return false;

        const favorites = getFavorites();
        if (favorites.some(entry => entry.id === favorite.id)) return true;

        const updated = favorites.concat(favorite);
        if (!saveFavorites(updated)) return false;

        showFavoriteHeartState();
        renderFavoritesPage();
        showToast(favorite.name + " added to favorites.");
        return true;
    };

    window.removeIslaFavorite = function (id) {
        const updated = getFavorites().filter(item => item.id !== text(id));
        const saved = saveFavorites(updated);
        if (saved) {
            showFavoriteHeartState();
            renderFavoritesPage();
        }
        return saved;
    };

    window.refreshIslaFavorites = function () {
        showPackageHeartButtons();
        showFavoriteHeartState();
        renderFavoritesPage();
    };

    /* Initialize */
    showPackageHeartButtons();
    showFavoriteHeartState();
    renderFavoritesPage();

    const accountMenuObserver = new MutationObserver(function () {
        showFavoriteHeartState();
    });
    $("#menuToggle, #heartMenuToggle, #accountToggle, .heart-menu-btn, .heart-menu-toggle, #menuDropdown, .heart-menu-dropdown")
        .each(function () {
            accountMenuObserver.observe(this, { childList: true, subtree: true });
        });

    /* pull the signed-in customer's favorites from MySQL */
    favoritesSyncFromDatabase();
    syncCustomerBookingCount();

    console.info("Isla De Amor Favorites (jQuery) initialized.");
})(window.jQuery, window, document);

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
   END OF FAVORITES.JS (with Frontend_Polish.js + Isla_Motion.js merged)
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
