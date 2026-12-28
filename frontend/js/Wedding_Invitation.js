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
  const invitationUrl = new URL(window.location.href);
  if (invitationUrl.searchParams.has('token')
      || invitationUrl.searchParams.has('public')
      || invitationUrl.hash.startsWith('#invite=')) return;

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


$(function () {
    "use strict";

    /* =====================================================
       1. SETTINGS + GUEST INVITATION VIEW
    ===================================================== */

    let couplePhoto = "";
    let storyPhoto = "";
    let galleryPhotos = [];
    let isSharedInvitation = false;
    let activeInvitationId = "";
    let previewMotionTimer = 0;
    const MAX_INVITATION_GALLERY_PHOTOS = 6;
    const INVITATION_PHOTO_DATA_URL = /^data:image\/(jpeg|png|webp);base64,[A-Za-z0-9+/=]+$/;
    // Background database refreshes must never replace text the organizer is editing.
    let invitationEditorDirty = false;
    let invitationEditorRevision = 0;

    /* =====================================================
       DATABASE SYNC
       The invitation lives in MySQL (api/invitations.php).
       localStorage stays as an instant cache so the editor paints
       immediately, but the database remains the source of truth.
    ===================================================== */

    let invitationCsrfToken = "";
    // Set only from the authenticated PHP session response. Browser storage is
    // not an authority for deciding which account owns an invitation cache.
    let invitationOwnerId = "";
    let invitationDraft = {};
    let invitationDraftSnapshot = null;
    let invitationInitialSync;
    let invitationSyncGeneration = 0;

    function invitationDraftKey() {
        return "islaWeddingInvitationDraft:" + encodeURIComponent(invitationOwnerId);
    }

    function persistInvitationDraft() {
        if (!invitationOwnerId) return;
        try {
            const snapshot = JSON.stringify(invitationDraft);
            localStorage.setItem(invitationDraftKey(), snapshot);
            invitationDraftSnapshot = snapshot;
            showStatus("editorStatus", "Draft kept in this browser. Save Invitation to save it to your account.");
        } catch (_) {
            showStatus("editorStatus", "This browser could not keep the draft. Save Invitation before leaving.", true);
        }
    }

    function markInvitationEdited(field, value) {
        if (isGuestInvitationLink()) return;
        invitationEditorDirty = true;
        invitationEditorRevision++;
        invitationDraft[field] = value;
        persistInvitationDraft();
    }

    function finishInvitationSave(owner, revision) {
        invitationSyncGeneration++;
        if (owner !== invitationOwnerId || revision !== invitationEditorRevision) return;
        invitationEditorDirty = false;
        invitationDraft = {};
        if (owner) {
            try {
                const key = invitationDraftKey();
                if (localStorage.getItem(key) === invitationDraftSnapshot) localStorage.removeItem(key);
            } catch (_) {}
        }
        invitationDraftSnapshot = null;
    }

    function clearInvitationEditor() {
        const form = document.getElementById("invitationForm");
        if (form) form.reset();
        couplePhoto = "";
        storyPhoto = "";
        galleryPhotos = [];
        $id("galleryFiles").val("");
        setImage("couplePhotoThumb", "");
        setImage("storyPhotoThumb", "");
        renderGalleryThumbs();
        syncInvitationMusicPreviewButton();
        document.dispatchEvent(new Event("isla:invitation-music-changed"));
        activeInvitationId = generateInvitationId();
        updatePreview();
    }

    function syncInvitationMusicPreviewButton() {
        const button = document.getElementById("invitationMusicPreviewToggle");
        const musicUrl = String(document.getElementById("musicUrl")?.value || "").trim();
        if (!button) return;
        button.hidden = !musicUrl;
        button.disabled = !musicUrl;
    }

    function invitationApiUrl() {
        return window.location.pathname.indexOf("/pages/") !== -1
            ? "../../api/invitations.php"
            : "api/invitations.php";
    }

    function syncInvitationFromDatabase() {
        const generation = ++invitationSyncGeneration;
        return fetch(invitationApiUrl() + "?load=1", {
            credentials: "same-origin",
            headers: { Accept: "application/json" }
        })
            .then(response => response.json())
            .then(data => {
                if (generation !== invitationSyncGeneration) return;
                if (!data || !data.success) {
                    throw new Error((data && data.message) || "Invitation could not be loaded.");
                }
                if (data.signed_in !== true) {
                    if (invitationOwnerId) {
                        invitationOwnerId = "";
                        invitationCsrfToken = "";
                        invitationDraft = {};
                        invitationDraftSnapshot = null;
                        invitationEditorDirty = false;
                        clearInvitationEditor();
                        setPublicLinkState(false);
                    }
                    showStatus("editorStatus", "Sign in to save an invitation to your account.", true);
                    return;
                }

                const owner = String(data.user_id || "");
                const firstLoad = owner !== invitationOwnerId;
                if (firstLoad && invitationOwnerId) {
                    invitationDraft = {};
                    invitationDraftSnapshot = null;
                    invitationEditorDirty = false;
                }
                invitationOwnerId = owner;
                invitationCsrfToken = data.csrf_token || "";

                const invitation = data.invitation;
                if (firstLoad || !invitationEditorDirty) {
                    const storedDraft = firstLoad && owner ? readStorage(invitationDraftKey(), {}) : {};
                    const recovered = {};
                    [...invitationEditorFields, "dressCodeColors", "couplePhoto", "storyPhoto"].forEach(field => {
                        if (field === "dressCodeColors" && Array.isArray(storedDraft?.[field])) {
                            recovered[field] = normalizeDressCodeColors(storedDraft[field]).map(color => color.value);
                        } else if (field === "galleryPhotos" && Array.isArray(storedDraft?.[field])) {
                            recovered[field] = safeGalleryPhotos(storedDraft[field]);
                        } else if (typeof storedDraft?.[field] === "string") {
                            recovered[field] = storedDraft[field];
                        }
                    });
                    const draft = firstLoad ? { ...recovered, ...invitationDraft } : {};
                    if (invitation) loadInvitation(invitation);
                    else clearInvitationEditor();
                    setPublicLinkState(Boolean(invitation?.isPublished));
                    if (Object.keys(draft).length) {
                        invitationDraft = draft;
                        loadInvitation({ ...getInvitation(), ...draft });
                        invitationEditorDirty = true;
                        persistInvitationDraft();
                    }
                }

            })
            .catch(error => {
                console.warn("Invitation could not be synced from the database:", error);
            if (!invitationOwnerId) showStatus("editorStatus", "Could not load your account. Your current edits are still here; try saving again.", true);
            });
    }

    function ensureInvitationCsrf() {
        if (invitationCsrfToken) return Promise.resolve(invitationCsrfToken);
        return fetch(invitationApiUrl() + "?load=1", {
            credentials: "same-origin",
            headers: { Accept: "application/json" }
        }).then(response => response.json()).then(result => {
            if (!result || !result.success || !result.signed_in) {
                throw new Error((result && result.message) || "Please sign in to publish your invitation.");
            }
            if (invitationOwnerId && invitationOwnerId !== String(result.user_id || "")) {
                throw new Error("Your account changed. Reload the page before saving.");
            }
            invitationCsrfToken = result.csrf_token || "";
            if (!invitationCsrfToken) throw new Error("Security token unavailable. Refresh and try again.");
            return invitationCsrfToken;
        });
    }

    function saveInvitationToDatabase(data) {
        if (!invitationOwnerId) return Promise.reject(new Error("Please sign in and load your account before saving."));
        return ensureInvitationCsrf().then(() => {
        const body = new URLSearchParams();
        body.set("action", "save");
        body.set("brideName", data.brideName || "");
        body.set("groomName", data.groomName || "");
        body.set("weddingDate", data.weddingDate || "");
        body.set("venue", data.venueName || data.venue || "");
        body.set("payload", JSON.stringify(data));

        return fetch(invitationApiUrl(), {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded",
                "X-CSRF-Token": invitationCsrfToken,
                Accept: "application/json"
            },
            body: body.toString()
        })
            .then(response => response.json())
            .then(result => {
                if (!result || !result.success) {
                    throw new Error((result && result.message) || "The invitation could not be saved.");
                }
                return result;
            });
        });
    }

    function publishInvitationToDatabase() {
        return ensureInvitationCsrf().then(() => fetch(invitationApiUrl(), {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded",
                "X-CSRF-Token": invitationCsrfToken,
                Accept: "application/json"
            },
            body: new URLSearchParams({ action: "publish", publish: "1" }).toString()
        })).then(response => response.json()).then(result => {
            if (!result || !result.success) {
                throw new Error((result && result.message) || "The invitation could not be published.");
            }
            return result;
        });
    }

    function setPublicLinkState(enabled) {
        const button = document.getElementById("invitationPublishToggle");
        const status = document.getElementById("publishStatusLabel");
        if (button) {
            button.checked = Boolean(enabled);
            button.setAttribute("aria-checked", String(Boolean(enabled)));
        }
        if (status) status.textContent = enabled ? "Public link is active" : "Public link is unavailable";
    }

    function updatePublicLinkState(enabled) {
        return ensureInvitationCsrf().then(() => fetch(invitationApiUrl(), {
            method: "POST", credentials: "same-origin",
            headers: { "Content-Type": "application/x-www-form-urlencoded", "X-CSRF-Token": invitationCsrfToken, Accept: "application/json" },
            body: new URLSearchParams({ action: "publish", publish: enabled ? "1" : "0" }).toString()
        })).then(response => response.json()).then(result => {
            if (!result || !result.success) throw new Error(result?.message || "Unable to update public access.");
            setPublicLinkState(Boolean(result.data?.isPublished));
            showStatus("previewStatus", result.message || "Public link setting updated.");
            return result;
        });
    }

    function showRecipientInvitationCover(invitation) {
        if (!document.body.classList.contains("guest-invitation-view")) return;
        const old = document.getElementById("recipientInvitationCover");
        if (old) old.remove();
        const cover = document.createElement("section");
        cover.id = "recipientInvitationCover";
        cover.className = "recipient-invitation-cover";
        const card = document.createElement("div");
        card.className = "recipient-cover-card cover-design-" + safeCoverDesign(invitation.coverDesign);
        const flower = document.createElement("span"); flower.className = "recipient-cover-flower"; flower.textContent = "✿";
        const eyebrow = document.createElement("p"); eyebrow.className = "recipient-cover-eyebrow"; eyebrow.textContent = "A LITTLE NOTE FROM OUR HEARTS";
        const seal = document.createElement("div"); seal.className = "recipient-cover-seal";
        const initials = ((invitation.brideName || "B").trim()[0] || "B") + " & " + ((invitation.groomName || "G").trim()[0] || "G");
        seal.textContent = initials;
        const heading = document.createElement("h1"); heading.className = "recipient-cover-title"; heading.textContent = "You're invited";
        const sub = document.createElement("p"); sub.className = "recipient-cover-subtitle"; sub.textContent = "to celebrate our love";
        const names = document.createElement("p"); names.className = "recipient-cover-names"; names.textContent = `${invitation.brideName || "Bride"}  &  ${invitation.groomName || "Groom"}`;
        const open = document.createElement("button"); open.type = "button"; open.className = "recipient-cover-open"; open.textContent = "Open Invitation ♡";
        const note = document.createElement("small"); note.textContent = "Please open our invitation with love";
        card.append(flower, eyebrow, seal, heading, sub, names, open, note); cover.append(card);
        document.body.append(cover);
        const guestToolbar = document.getElementById("sharedNotice");
        if (guestToolbar) guestToolbar.classList.add("recipient-content-locked");
        const invitationCard = document.getElementById("invitationCard");
        if (invitationCard) invitationCard.classList.add("recipient-content-locked");
        open.addEventListener("click", () => {
            cover.classList.add("recipient-cover-opening");
            window.setTimeout(() => {
                cover.remove();
                if (guestToolbar) guestToolbar.classList.remove("recipient-content-locked");
                if (invitationCard) invitationCard.classList.remove("recipient-content-locked");
                if (invitationCard) invitationCard.scrollIntoView({ behavior: "smooth", block: "start" });
            }, 650);
        });
    }

    function loadPublicInvitation(token) {
        return fetch(invitationApiUrl() + "?public=" + encodeURIComponent(token), {
            credentials: "same-origin",
            headers: { Accept: "application/json" }
        }).then(response => response.json()).then(result => {
            if (!result || !result.success || !result.invitation) {
                throw new Error((result && result.message) || "This invitation is not available.");
            }
            isSharedInvitation = true;
            loadInvitation(result.invitation);
            showRecipientInvitationCover(result.invitation);
            setInvitationRsvpUrl(token);
            $id("editorColumn").addClass("d-none");
            $id("sharedNotice").removeClass("d-none");
            showStatus("previewStatus", "You're viewing the shared wedding invitation.");
        });
    }

    const $id = id => $("#" + id);

    function setInvitationRsvpUrl(token) {
        const topLink = document.getElementById("topInvitationRsvpLink");
        const links = [
            document.getElementById("invitationRSVPLink"),
            document.getElementById("invitationCardRSVPButton")
        ].filter(Boolean);
        if (!token) {
            links.forEach(link => { link.hidden = true; });
            if (topLink) {
                topLink.href = "Wedding_Invitation_RSVP.php?manage=1";
                topLink.hidden = isSharedInvitation;
            }
            return;
        }
        const rsvpUrl = "Wedding_Invitation_RSVP.php?token=" + encodeURIComponent(token);
        [...links, topLink].filter(Boolean).forEach(link => {
            link.href = rsvpUrl;
            link.hidden = false;
        });
    }

    function getPublicInvitationToken() {
        try { const params = new URL(window.location.href).searchParams; return params.get("token") || params.get("public") || ""; }
        catch (error) { return ""; }
    }

    function isGuestInvitationLink() {
        return Boolean(getPublicInvitationToken()) || window.location.hash.startsWith("#invite=");
    }

    function getInvitationOwnerKey() {
        try {
            if (invitationOwnerId) return "user-id-" + invitationOwnerId;
            const userId = String(localStorage.getItem("currentUserId") || "").trim();
            const email = String(localStorage.getItem("userEmail") || "").trim().toLowerCase();
            const loggedIn = localStorage.getItem("isLoggedIn") === "true";
            if (userId) return "user-id-" + userId;
            if (loggedIn && email) return "user-email-" + email;

            let guestId = sessionStorage.getItem("islaInvitationGuestId");
            if (!guestId) {
                guestId = typeof crypto !== "undefined" && crypto.randomUUID
                    ? crypto.randomUUID()
                    : Date.now().toString(36) + Math.random().toString(36).slice(2);
                sessionStorage.setItem("islaInvitationGuestId", guestId);
            }
            return "guest-" + guestId;
        } catch (error) {
            return "guest-this-browser";
        }
    }

    function getInvitationStorageKey() {
        return "islaWeddingInvitation:" + encodeURIComponent(getInvitationOwnerKey());
    }

    function generateInvitationId() {
        return typeof crypto !== "undefined" && crypto.randomUUID
            ? crypto.randomUUID()
            : "invite-" + Date.now().toString(36) + "-" + Math.random().toString(36).slice(2);
    }

    function stableInvitationId(data) {
        const copy = { ...data };
        delete copy.invitationId;
        const text = JSON.stringify(copy);
        let first = 2166136261;
        let second = 0;
        for (let index = 0; index < text.length; index += 1) {
            const code = text.charCodeAt(index);
            first = Math.imul(first ^ code, 16777619);
            second = (Math.imul(second, 31) + code) | 0;
        }
        return "legacy-" + (first >>> 0).toString(36) + "-" + (second >>> 0).toString(36);
    }

    const params = new URLSearchParams(window.location.search);
const invitationId = params.get("invitation");

if (invitationId) {
    document.body.classList.add("guest-invitation-view");
}

    function setGuestInvitationView() {
        const guestView = isGuestInvitationLink();

        document.body.classList.toggle("invitation-editor-view", !guestView);
        if (guestView) setInvitationRsvpUrl(getPublicInvitationToken());
        document.body.classList.toggle(
            "guest-invitation-view",
            guestView
        );

        if (!guestView) {
            return;
        }

        /*
         * Hide the normal website interface.
         * Keep the invitation preview and RSVP link available.
         */
        const selectorsToHide = [
            ".navbar",
            ".topbar",
            "header",
            "footer",
            ".home-section",
            ".hero-section",
            ".quick-tools",
            ".site-footer",
            "#editorColumn",
            ".organizer-dashboard",
            "#saveInvitation",
            "#downloadPdf",
            "#copyInvitationLink",
            "#shareInvitation",
        ];

        selectorsToHide.forEach(function (selector) {
            document.querySelectorAll(selector).forEach(function (element) {
                element.style.setProperty(
                    "display",
                    "none",
                    "important"
                );
            });
        });

        const preview = document.getElementById("previewColumn");

        if (preview) {
            preview.classList.remove("col-lg-7");
            preview.classList.add("col-lg-12");

            preview.style.setProperty("display", "block", "important");
            preview.style.setProperty("width", "100%", "important");
            preview.style.setProperty("max-width", "850px", "important");
            preview.style.setProperty("margin", "0 auto", "important");
            preview.style.setProperty("float", "none", "important");
        }

        const notice = document.getElementById("sharedNotice");

        if (notice) {
            notice.classList.remove("d-none");
            notice.style.setProperty("display", "block", "important");
        }
    }

    /*
     * Call immediately. Do not wait for DOMContentLoaded here.
     */
    setGuestInvitationView();

    window.addEventListener("hashchange", function () {
        window.location.reload();
    });

    /* =====================================================
       2. TOAST ALERTS
    ===================================================== */

    if (!$("#invitationToastContainer").length) {
        $("body").append(
            '<div id="invitationToastContainer" ' +
            'aria-live="polite" aria-atomic="false"></div>'
        );
    }

    function showAlert(title, message, type = "success") {
        const iconNames = {
            success: "fa-circle-check",
            error: "fa-circle-exclamation",
            info: "fa-circle-info"
        };

        const $toast = $("<div>", {
            class: "invitation-toast toast-" + type,
            role: "status"
        });

        const $icon = $("<i>", {
            class: "fa-solid " +
                (iconNames[type] || iconNames.info) +
                " toast-icon",
            "aria-hidden": "true"
        });

        const $content = $("<div>", {
            class: "toast-content"
        });

        $("<strong>").text(title).appendTo($content);
        $("<span>").text(message).appendTo($content);

        const $close = $("<button>", {
            type: "button",
            class: "toast-close",
            "aria-label": "Close notification",
            text: "×"
        });

        $toast.append($icon, $content, $close);
        $("#invitationToastContainer").append($toast);

        let removed = false;

        function removeToast() {
            if (removed) return;
            removed = true;

            $toast.addClass("toast-leave");

            window.setTimeout(function () {
                $toast.remove();
            }, 300);
        }

        $close.on("click", removeToast);
        window.setTimeout(removeToast, 4500);
    }

    window.showInvitationAlert = showAlert;

    /* =====================================================
       3. STATUS + STORAGE
    ===================================================== */

    function showStatus(id, message, error = false) {
        $id(id)
            .text(message)
            .toggleClass("text-danger", error)
            .toggleClass("text-success", !error);
    }

    function readStorage(key, fallback) {
        try {
            const value = localStorage.getItem(key);
            return value ? JSON.parse(value) : fallback;
        } catch (error) {
            return fallback;
        }
    }

    function isValidHexColor(value) {
        return typeof value === "string" &&
            /^#[0-9a-fA-F]{6}$/.test(value);
    }

    function safeColor(value, fallback) {
        return isValidHexColor(value) ? value : fallback;
    }

    const INVITATION_DRESS_CODE_COLORS = [
        { value: "blush", label: "Blush", hex: "#e8a6b8" },
        { value: "rose", label: "Rose", hex: "#c45b76" },
        { value: "burgundy", label: "Burgundy", hex: "#7a263a" },
        { value: "champagne", label: "Champagne", hex: "#e8d3a5" },
        { value: "terracotta", label: "Terracotta", hex: "#c87852" },
        { value: "sage", label: "Sage", hex: "#a3b18a" },
        { value: "emerald", label: "Emerald", hex: "#1b6b50" },
        { value: "dusty-blue", label: "Dusty blue", hex: "#7897b5" },
        { value: "lavender", label: "Lavender", hex: "#b7a1d4" },
        { value: "navy", label: "Navy", hex: "#23395b" }
    ];

    function normalizeDressCodeColors(value) {
        if (!Array.isArray(value)) return [];
        return INVITATION_DRESS_CODE_COLORS.filter(color => value.includes(color.value));
    }

    function getSelectedDressCodeColors() {
        return Array.from(document.querySelectorAll('input[name="dressCodeColors"]:checked'))
            .map(input => input.value);
    }

    function renderDressCodeColors(value) {
        const palette = document.getElementById("previewDressCodeColors");
        const section = document.getElementById("previewDressCodeSection");
        if (!palette) return;
        palette.replaceChildren();
        normalizeDressCodeColors(value).forEach(color => {
            const swatch = document.createElement("span");
            swatch.className = "dress-code-color-swatch";
            swatch.setAttribute("role", "listitem");
            swatch.setAttribute("aria-label", color.label);
            swatch.style.backgroundColor = color.hex;
            palette.appendChild(swatch);
        });
        const hasColors = palette.childElementCount > 0;
        palette.hidden = !hasColors;
        if (section) section.hidden = !hasColors;
    }

    // Retain the chosen hue when possible, darkening or lightening only text
    // that would otherwise be difficult to read on the light theme background.
    function readableInvitationColor(foreground, background) {
        const rgb = hex => [1, 3, 5].map(i => parseInt(hex.slice(i, i + 2), 16));
        const luminance = color => {
            const linear = color.map(channel => {
                const value = channel / 255;
                return value <= .04045 ? value / 12.92 : ((value + .055) / 1.055) ** 2.4;
            });
            return .2126 * linear[0] + .7152 * linear[1] + .0722 * linear[2];
        };
        const bg = rgb(background);
        const source = rgb(foreground);
        const contrast = color => {
            const a = luminance(color), b = luminance(bg);
            return (Math.max(a, b) + .05) / (Math.min(a, b) + .05);
        };
        if (contrast(source) >= 4.7) return foreground;
        const target = contrast([0, 0, 0]) >= contrast([255, 255, 255]) ? 0 : 255;
        for (let step = 1; step <= 100; step++) {
            const color = source.map(channel => Math.round(channel + (target - channel) * step / 100));
            if (contrast(color) >= 4.7) return '#' + color.map(channel => channel.toString(16).padStart(2, '0')).join('');
        }
        return target === 0 ? '#000000' : '#ffffff';
    }

    function updateInvitationReadableColors(card) {
        if (document.body.classList.contains("dark-mode")) return;
        const layers = [];
        for (let node = card; node; node = node.parentElement) {
            const match = getComputedStyle(node).backgroundColor.match(/^rgba?\(([^)]+)\)$/);
            if (!match) continue;
            const values = match[1].split(/[,/\s]+/).filter(Boolean).map(Number);
            if (values.length >= 3 && values.every(Number.isFinite)) {
                layers.push([values[0], values[1], values[2], values[3] ?? 1]);
            }
        }
        const background = [255, 255, 255];
        for (const [r, g, b, alpha] of layers.reverse()) {
            [r, g, b].forEach((value, i) => { background[i] = Math.round(value * alpha + background[i] * (1 - alpha)); });
        }
        const bg = '#' + background.map(value => value.toString(16).padStart(2, '0')).join('');
        const primary = safeColor(card.style.getPropertyValue("--invite-primary").trim(), "#b85c78");
        const accent = safeColor(card.style.getPropertyValue("--invite-accent").trim(), "#c5a46d");
        card.style.setProperty("--invite-readable-primary", readableInvitationColor(primary, bg));
        card.style.setProperty("--invite-readable-accent", readableInvitationColor(accent, bg));
    }

    // The theme toggle changes the rendered paper background without editing
    // the saved invitation. Recalculate after a switch back to light mode.
    new MutationObserver(() => {
        const card = document.getElementById("invitationCard");
        if (card) updateInvitationReadableColors(card);
    }).observe(document.body, { attributes: true, attributeFilter: ["class"] });

    const INVITATION_DESIGN_OPTIONS = [
        { value: "design-floral", label: "Romantic Floral" },
        { value: "design-classic", label: "Classic Elegant" },
        { value: "design-modern", label: "Modern Minimalist" },
        { value: "design-rose", label: "Rose Romance" },
        { value: "design-ocean", label: "Ocean Romance" },
        { value: "design-gold", label: "Golden Luxe" },
        { value: "design-garden", label: "Garden Botanical" },
        { value: "design-vintage", label: "Vintage Lace" },
        { value: "design-royal", label: "Royal Navy & Gold" },
        { value: "design-sunset", label: "Tropical Sunset" }
    ];

    function safeDesign(value) {
        return INVITATION_DESIGN_OPTIONS.some(option => option.value === value)
            ? value
            : "design-floral";
    }

    function safeFrame(value) {
        const allowed = [
            "frame-circle", "frame-oval", "frame-arch", "frame-heart",
            "frame-hexagon", "frame-diamond", "frame-squircle",
            "frame-polaroid", "frame-ring", "frame-leaf"
        ];
        return allowed.includes(value) ? value : "";
    }

    function safeGalleryPhotos(value) {
        if (!Array.isArray(value)) return [];
        return value
            .filter(photo => typeof photo === "string" && INVITATION_PHOTO_DATA_URL.test(photo))
            .slice(0, MAX_INVITATION_GALLERY_PHOTOS);
    }

    function updateDesignStyleChoices(selectedStyle) {
        document.querySelectorAll(".design-style-choice").forEach(button => {
            const selected = button.dataset.designStyle === selectedStyle;
            button.classList.toggle("selected", selected);
            button.setAttribute("aria-pressed", String(selected));
        });
    }

    function initDesignStyleChoices() {
        const container = document.getElementById("designStyleChoices");
        const select = document.getElementById("designStyle");
        if (!container || !select) return;

        container.replaceChildren();
        INVITATION_DESIGN_OPTIONS.forEach(option => {
            const button = document.createElement("button");
            button.type = "button";
            button.className = "design-style-choice";
            button.dataset.designStyle = option.value;
            button.setAttribute("aria-pressed", "false");

            const swatch = document.createElement("span");
            swatch.className = "design-style-swatch " + option.value;
            swatch.setAttribute("aria-hidden", "true");
            const photoFrame = document.createElement("span");
            photoFrame.className = "design-style-photo-frame";
            swatch.appendChild(photoFrame);

            const label = document.createElement("span");
            label.className = "design-style-label";
            label.textContent = option.label;
            button.append(swatch, label);
            button.addEventListener("click", () => {
                select.value = option.value;
                select.dispatchEvent(new Event("change", { bubbles: true }));
            });
            container.appendChild(button);
        });
    }

    function safeCoverDesign(value) {
        const allowed = [
            "blush-garden",
            "ivory-heirloom",
            "champagne-pearl",
            "sage-estate",
            "midnight-gold",
            "black-tie",
            "botanical-vows",
            "french-romance",
            "terracotta-sunset",
            "modern-minimal"
        ];

        return allowed.includes(value) ? value : "blush-garden";
    }

    function safeFont(value) {
        const allowed = [
            '"Playfair Display", serif',
            '"Poppins", sans-serif',
            '"Great Vibes", cursive',
            "Georgia, serif",
            "Arial, sans-serif",
            '"Times New Roman", serif'
        ];

        return allowed.includes(value)
            ? value
            : '"Playfair Display", serif';
    }

    /* =====================================================
       4. GET INVITATION DATA
    ===================================================== */

    const INVITATION_PARTY_SECTIONS = [
        {
            title: "Couple's Parents",
            fields: [
                { id: "brideParents", label: "Bride's Parents" },
                { id: "groomParents", label: "Groom's Parents" }
            ]
        },
        {
            title: "Sponsors",
            fields: [
                { id: "principalSponsors", label: "Principal Sponsors" },
                { id: "secondarySponsors", label: "Secondary Sponsors" }
            ]
        },
        {
            title: "Wedding Party",
            fields: [
                { id: "maidOfHonor", label: "Maid / Matron of Honor" },
                { id: "bestMan", label: "Best Man" },
                { id: "bridesmaids", label: "Bridesmaids" },
                { id: "groomsmen", label: "Groomsmen" }
            ]
        },
        {
            title: "Ceremony Roles",
            fields: [
                { id: "flowerGirls", label: "Flower Girls" },
                { id: "ringBearer", label: "Ring Bearer" },
                { id: "coinBearer", label: "Coin Bearer" },
                { id: "bibleBearer", label: "Bible Bearer" },
                { id: "candleSponsors", label: "Candle Sponsors" },
                { id: "veilSponsors", label: "Veil Sponsors" },
                { id: "cordSponsors", label: "Cord Sponsors" }
            ]
        }
    ];
    const INVITATION_PARTY_FIELDS = INVITATION_PARTY_SECTIONS.flatMap(group => group.fields);

    function getInvitation() {
        return {
            invitationId: activeInvitationId || (activeInvitationId = generateInvitationId()),
            brideName: String($id("brideName").val() || "").trim(),
            groomName: String($id("groomName").val() || "").trim(),
            ...Object.fromEntries(INVITATION_PARTY_FIELDS.map(field => [
                field.id,
                String($id(field.id).val() || "").trim()
            ])),
            weddingDate: $id("weddingDate").val() || "",
            weddingTime: $id("weddingTime").val() || "",
            venueName: String($id("venueName").val() || "").trim(),
            venueAddress: String($id("venueAddress").val() || "").trim(),
            receptionVenue: String($id("receptionVenue").val() || "").trim(),
            receptionAddress: String($id("receptionAddress").val() || "").trim(),
            dressCodeColors: getSelectedDressCodeColors(),
            mapUrl: String($id("mapUrl").val() || "").trim(),
            invitationMessage: String(
                $id("invitationMessage").val() || ""
            ).trim(),
            loveStory: String($id("loveStory").val() || "").trim(),
            closingText: String($id("closingText").val() || "").trim(),
            primaryColor: safeColor(
                $id("primaryColor").val(),
                "#b85c78"
            ),
            accentColor: safeColor(
                $id("accentColor").val(),
                "#c5a46d"
            ),
            paperColor: safeColor(
                $id("paperColor").val(),
                "#fffaf7"
            ),
            fontStyle: safeFont($id("fontStyle").val()),
            designStyle: safeDesign($id("designStyle").val()),
            photoFrame: safeFrame($id("photoFrame").val()),
            coverDesign: safeCoverDesign($id("coverDesign").val()),
            couplePhoto: couplePhoto,
            storyPhoto: storyPhoto,
            galleryPhotos: safeGalleryPhotos(galleryPhotos),
            musicUrl: String($id("musicUrl").val() || "").trim()
        };
    }

    function hasRequiredInvitationDetails(data) {
        return Boolean(
            data &&
            data.brideName &&
            data.groomName &&
            data.weddingDate &&
            data.weddingTime &&
            data.venueName
        );
    }

    /* =====================================================
       5. IMAGE DISPLAY
    ===================================================== */

    function setImage(id, source) {
        const $image = $id(id);

        if (!$image.length) return;

        if (source) {
            $image.attr("src", source).prop("hidden", false);
        } else {
            $image.removeAttr("src").prop("hidden", true);
        }
    }

    function renderGalleryThumbs() {
        const thumbs = document.getElementById("galleryThumbs");
        const count = document.getElementById("galleryCount");
        if (!thumbs || !count) return;

        galleryPhotos = safeGalleryPhotos(galleryPhotos);
        const fragment = document.createDocumentFragment();
        galleryPhotos.forEach((photo, index) => {
            const item = document.createElement("div");
            item.className = "invitation-gallery-thumb";
            const image = document.createElement("img");
            image.src = photo;
            image.alt = `Gallery photo ${index + 1} preview`;
            const remove = document.createElement("button");
            remove.type = "button";
            remove.className = "btn btn-sm btn-outline-danger";
            remove.dataset.galleryIndex = String(index);
            remove.setAttribute("aria-label", `Remove gallery photo ${index + 1}`);
            remove.textContent = "Remove";
            item.append(image, remove);
            fragment.appendChild(item);
        });
        thumbs.replaceChildren(fragment);
        count.textContent = `${galleryPhotos.length}/${MAX_INVITATION_GALLERY_PHOTOS} photos`;
    }

    function renderInvitationGalleryPhotos(photos) {
        const gallery = document.getElementById("invitationGallery");
        const grid = gallery?.querySelector(".invitation-gallery-grid");
        if (!gallery || !grid) return;

        grid.querySelectorAll(".gallery-extra").forEach(image => image.remove());
        const safePhotos = safeGalleryPhotos(photos);
        safePhotos.forEach((photo, index) => {
            const image = document.createElement("img");
            image.className = "gallery-extra invitation-image-view-trigger";
            image.src = photo;
            image.alt = `Wedding gallery photo ${index + 1}`;
            image.tabIndex = 0;
            image.setAttribute("role", "button");
            image.title = "Click to view full-size";
            grid.appendChild(image);
        });
        gallery.hidden = !(couplePhoto || storyPhoto || safePhotos.length);
    }

    function renderInvitationParty(data) {
        const section = document.getElementById("invitationParty");
        const container = document.getElementById("previewPartyGroups");
        if (!section || !container) return;

        const content = document.createDocumentFragment();
        let hasContent = false;
        INVITATION_PARTY_SECTIONS.forEach(group => {
            const roles = [];
            group.fields.forEach(field => {
                const names = String(data[field.id] || "")
                    .split(/\r\n?|\n/)
                    .map(name => name.trim())
                    .filter(Boolean);
                if (!names.length) return;

                const role = document.createElement("section");
                role.className = "entourage-role";
                const heading = document.createElement("h5");
                heading.textContent = field.label;
                const list = document.createElement("ul");
                names.forEach(name => {
                    const item = document.createElement("li");
                    item.textContent = name;
                    list.appendChild(item);
                });
                role.append(heading, list);
                roles.push(role);
            });
            if (!roles.length) return;

            hasContent = true;
            const groupSection = document.createElement("section");
            groupSection.className = "entourage-group";
            const heading = document.createElement("h4");
            heading.textContent = group.title;
            const grid = document.createElement("div");
            grid.className = "entourage-role-grid";
            grid.append(...roles);
            groupSection.append(heading, grid);
            content.appendChild(groupSection);
        });

        container.replaceChildren(content);
        section.hidden = !hasContent;
    }

    const invitationImageViewer = document.createElement("div");
    invitationImageViewer.className = "invitation-image-viewer";
    invitationImageViewer.hidden = true;
    invitationImageViewer.setAttribute("aria-hidden", "true");
    invitationImageViewer.innerHTML =
        '<div class="invitation-image-viewer-backdrop"></div><section class="invitation-image-viewer-dialog" role="dialog" aria-modal="true" aria-label="Invitation photo preview"><button type="button" class="invitation-image-viewer-close" aria-label="Close photo preview"><span aria-hidden="true">&times;</span></button><img class="invitation-image-viewer-full" alt=""><p class="invitation-image-viewer-caption"></p></section>';
    document.body.appendChild(invitationImageViewer);
    const invitationViewerImage = invitationImageViewer.querySelector(".invitation-image-viewer-full");
    const invitationViewerCaption = invitationImageViewer.querySelector(".invitation-image-viewer-caption");
    const invitationViewerClose = invitationImageViewer.querySelector(".invitation-image-viewer-close");
    let invitationViewerReturnFocus = null;

    function closeInvitationImageViewer() {
        if (invitationImageViewer.hidden) return;
        invitationImageViewer.hidden = true;
        invitationImageViewer.setAttribute("aria-hidden", "true");
        document.body.classList.remove("invitation-image-viewer-open");
        invitationViewerImage.removeAttribute("src");
        if (invitationViewerReturnFocus?.isConnected) invitationViewerReturnFocus.focus();
        invitationViewerReturnFocus = null;
    }

    function openInvitationImageViewer(image) {
        const source = image.currentSrc || image.src;
        if (!source) return;
        invitationViewerReturnFocus = image;
        invitationViewerImage.src = source;
        invitationViewerImage.alt = image.alt || "Wedding invitation photo";
        invitationViewerCaption.textContent = image.alt || "Wedding invitation photo";
        invitationImageViewer.hidden = false;
        invitationImageViewer.setAttribute("aria-hidden", "false");
        document.body.classList.add("invitation-image-viewer-open");
        invitationViewerClose.focus();
    }

    invitationImageViewer.addEventListener("click", event => {
        if (!(event.target instanceof Element)) return;
        if (
            event.target === invitationImageViewer ||
            event.target.classList.contains("invitation-image-viewer-backdrop") ||
            event.target.closest(".invitation-image-viewer-close")
        ) {
            closeInvitationImageViewer();
        }
    });

    document.addEventListener("click", event => {
        if (!(event.target instanceof Element)) return;
        const image = event.target.closest(".invitation-image-view-trigger");
        if (image instanceof HTMLImageElement && !image.hidden) {
            openInvitationImageViewer(image);
        }
    });

    document.addEventListener("keydown", event => {
        if (!invitationImageViewer.hidden && event.key === "Escape") {
            closeInvitationImageViewer();
            return;
        }
        if (
            (event.key === "Enter" || event.key === " ") &&
            event.target instanceof Element
        ) {
            const image = event.target.closest(".invitation-image-view-trigger");
            if (image instanceof HTMLImageElement && !image.hidden) {
                event.preventDefault();
                openInvitationImageViewer(image);
            }
        }
    });

    /* =====================================================
       6. LIVE PREVIEW
    ===================================================== */

    function animatePreviewUpdate() {
        const card = document.getElementById("invitationCard");
        if (!card || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
        window.clearTimeout(previewMotionTimer);
        card.classList.remove("preview-refresh");
        void card.offsetWidth;
        card.classList.add("preview-refresh");
        previewMotionTimer = window.setTimeout(function () {
            card.classList.remove("preview-refresh");
        }, 450);
    }
    function updatePreview(data = getInvitation()) {
        const bride = data.brideName || "Bride's Name";
        const groom = data.groomName || "Groom's Name";
        const designStyle = safeDesign(data.designStyle);
        updateDesignStyleChoices(designStyle);
        const photoFrame = safeFrame(data.photoFrame);

        const coverPreview = document.getElementById("coverDesignPreview");
        if (coverPreview) {
            coverPreview.className = "recipient-cover-card cover-design-editor-preview cover-design-" +
                safeCoverDesign(data.coverDesign);
            const previewNames = document.getElementById("coverDesignPreviewNames");
            const previewSeal = document.getElementById("coverDesignPreviewSeal");
            if (previewNames) previewNames.textContent = `${bride} & ${groom}`;
            if (previewSeal) {
                previewSeal.textContent =
                    `${(bride.trim()[0] || "B")} & ${(groom.trim()[0] || "G")}`;
            }
        }

        $id("previewBride").text(bride);
        $id("previewGroom").text(groom);
        $id("previewSignature").text(bride + " & " + groom);

        $id("previewMessage").text(
            data.invitationMessage ||
            "Together with our families, we joyfully invite you to celebrate our wedding."
        );

        $id("previewVenue").text(data.venueName || "Your wedding venue");
        $id("previewAddress").text(data.venueAddress || "");
        const receptionText = [data.receptionVenue, data.receptionAddress].filter(Boolean).join(" · ");
        $id("previewReception").text(receptionText || "");
        renderDressCodeColors(data.dressCodeColors);
        const mapLink = document.getElementById("previewMapLink");
        const safeMapUrl = /^https:\/\/(?:www\.)?(?:google\.com\/maps|maps\.google\.com)\//i.test(String(data.mapUrl || "")) ? data.mapUrl : "";
        if (mapLink) { mapLink.href = safeMapUrl || "#"; mapLink.hidden = !safeMapUrl; }
        renderInvitationParty(data);

        $id("previewStory").text(
            data.loveStory ||
            "Every love story is beautiful, and this is ours."
        );

        $id("previewClosing").text(
            data.closingText || "We can't wait to celebrate with you!"
        );

        if (data.weddingDate) {
            const date = new Date(data.weddingDate + "T12:00:00");

            $id("previewDate").text(
                Number.isNaN(date.getTime())
                    ? "Choose your wedding date"
                    : date.toLocaleDateString("en-US", {
                        year: "numeric",
                        month: "long",
                        day: "numeric"
                    })
            );
        } else {
            $id("previewDate").text("Choose your wedding date");
        }

        if (data.weddingTime) {
            const time = new Date("2000-01-01T" + data.weddingTime);

            $id("previewTime").text(
                Number.isNaN(time.getTime())
                    ? data.weddingTime
                    : time.toLocaleTimeString([], {
                        hour: "numeric",
                        minute: "2-digit"
                    })
            );
        } else {
            $id("previewTime").text("4:00 PM");
        }

        const card = document.getElementById("invitationCard");

        if (card) {
            card.style.setProperty(
                "--invite-primary",
                safeColor(data.primaryColor, "#b85c78")
            );

            card.style.setProperty(
                "--invite-accent",
                safeColor(data.accentColor, "#c5a46d")
            );

            card.style.setProperty(
                "--invite-paper",
                safeColor(data.paperColor, "#fffaf7")
            );

            card.style.fontFamily = safeFont(data.fontStyle);
            card.className = "invitation-card " + designStyle + (photoFrame ? " " + photoFrame : "");
            updateInvitationReadableColors(card);
        }

        setImage("previewCouplePhoto", data.couplePhoto);
        setImage("previewStoryPhoto", data.storyPhoto);
        setImage("galleryCouplePhoto", data.couplePhoto);
        setImage("galleryStoryPhoto", data.storyPhoto);
        renderInvitationGalleryPhotos(data.galleryPhotos);

        updateCountdown(data);
    }

    /* =====================================================
       7. LOAD SAVED INVITATION
    ===================================================== */

    function loadInvitation(data) {
        if (!data || typeof data !== "object") {
            if (!activeInvitationId) activeInvitationId = generateInvitationId();
            updatePreview();
            return;
        }

        invitationEditorDirty = false;

        activeInvitationId = String(data.publicToken || data.invitationId || stableInvitationId(data));

        const fields = [
            "brideName",
            "groomName",
            ...INVITATION_PARTY_FIELDS.map(field => field.id),
            "weddingDate",
            "weddingTime",
            "venueName",
            "venueAddress",
            "receptionVenue",
            "receptionAddress",
            "mapUrl",
            "invitationMessage",
            "loveStory",
            "closingText",
            "musicUrl",
            "primaryColor",
            "accentColor",
            "paperColor",
            "fontStyle",
            "designStyle",
            "photoFrame",
            "coverDesign"
        ];

        fields.forEach(function (field) {
            if (
                data[field] !== undefined &&
                $id(field).length
            ) {
                $id(field).val(
                    field === "coverDesign"
                        ? safeCoverDesign(data[field])
                        : field === "designStyle"
                            ? safeDesign(data[field])
                            : field === "photoFrame"
                                ? safeFrame(data[field])
                            : data[field]
                );
            }
        });
        if (data.musicUrl === undefined) $id("musicUrl").val("");
        syncInvitationMusicPreviewButton();
        document.dispatchEvent(new Event("isla:invitation-music-changed"));

        const selectedDressCodeColors = new Set(
            normalizeDressCodeColors(data.dressCodeColors).map(color => color.value)
        );
        document.querySelectorAll('input[name="dressCodeColors"]').forEach(input => {
            input.checked = selectedDressCodeColors.has(input.value);
        });

        couplePhoto = typeof data.couplePhoto === "string"
            ? data.couplePhoto
            : "";

        storyPhoto = typeof data.storyPhoto === "string"
            ? data.storyPhoto
            : "";
        galleryPhotos = safeGalleryPhotos(data.galleryPhotos);

        setImage("couplePhotoThumb", couplePhoto);
        setImage("storyPhotoThumb", storyPhoto);
        renderGalleryThumbs();

        updatePreview(getInvitation());
    }

    /* =====================================================
       8. SAVE INVITATION
    ===================================================== */

    async function saveInvitation() {
        if (isGuestInvitationLink()) return false;
        await invitationInitialSync;
        if (!invitationOwnerId) await syncInvitationFromDatabase();

        const data = getInvitation();

        if (!hasRequiredInvitationDetails(data)) {
            showStatus(
                "editorStatus",
                "Complete the couple's names, wedding date, time, and venue.",
                true
            );

            showAlert(
                "Missing Details",
                "Please complete all required invitation fields.",
                "error"
            );

            return false;
        }

        try {
            /* MySQL is authoritative. Save remotely before touching the optional browser cache. */
            const savedRevision = invitationEditorRevision;
            const savedOwner = invitationOwnerId;
            await saveInvitationToDatabase(data);
            finishInvitationSave(savedOwner, savedRevision);

            try {
                localStorage.setItem(getInvitationStorageKey(), JSON.stringify(data));
            } catch (storageError) {
                console.warn("Invitation saved to MySQL, but the optional browser cache is full.", storageError);
            }

            showStatus("editorStatus", "Invitation saved to your account successfully.");
            showAlert(
                "Invitation Saved!",
                "Your wedding invitation has been saved to your account.",
                "success"
            );
            return true;
        } catch (error) {
            const message = error && error.message
                ? error.message
                : "The invitation could not be saved. Please try again.";
            showStatus("editorStatus", message, true);
            showAlert("Save Failed", message, "error");

            return false;
        }
    }

    /* =====================================================
       9. PHOTO UPLOAD
    ===================================================== */

    function handlePhoto(inputId, type) {
        const input = $id(inputId)[0];
        const file = input && input.files ? input.files[0] : null;

        if (!file) return;

        if (isGuestInvitationLink()) {
            $id(inputId).val("");
            return;
        }

        const allowedTypes = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];

        if (!allowedTypes.includes(file.type)) {
            showStatus(
                "editorStatus",
                "Please upload a JPG, PNG, or WebP image.",
                true
            );

            $id(inputId).val("");
            return;
        }

        if (file.size > 1024 * 1024) {
            showStatus(
                "editorStatus",
                "Please use a photo smaller than 1 MB.",
                true
            );

            $id(inputId).val("");
            return;
        }

        const reader = new FileReader();

        reader.onload = function (event) {
            if (type === "couple") {
                couplePhoto = event.target.result;
                setImage("couplePhotoThumb", couplePhoto);
            } else {
                storyPhoto = event.target.result;
                setImage("storyPhotoThumb", storyPhoto);
            }

            markInvitationEdited(type === "couple" ? "couplePhoto" : "storyPhoto", event.target.result);
            updatePreview();
        };

        reader.onerror = function () {
            showStatus(
                "editorStatus",
                "Could not read the selected photo.",
                true
            );
        };

        reader.readAsDataURL(file);
    }

    function resizeGalleryPhoto(file) {
        return new Promise((resolve, reject) => {
            const objectUrl = URL.createObjectURL(file);
            const image = new Image();
            image.onload = function () {
                try {
                    const scale = Math.min(1, 1000 / Math.max(image.naturalWidth, image.naturalHeight));
                    const canvas = document.createElement("canvas");
                    canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
                    canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
                    const context = canvas.getContext("2d");
                    if (!context) throw new Error("This browser cannot process the selected photo.");
                    context.drawImage(image, 0, 0, canvas.width, canvas.height);
                    resolve(canvas.toDataURL("image/jpeg", 0.8));
                } catch (error) {
                    reject(error);
                } finally {
                    URL.revokeObjectURL(objectUrl);
                }
            };
            image.onerror = function () {
                URL.revokeObjectURL(objectUrl);
                reject(new Error("Could not read one of the selected photos."));
            };
            image.src = objectUrl;
        });
    }

    async function addGalleryPhotos(files) {
        if (isGuestInvitationLink()) return;
        const input = document.getElementById("galleryFiles");
        const selectedFiles = Array.from(files || []);
        if (input) input.value = "";
        const available = MAX_INVITATION_GALLERY_PHOTOS - galleryPhotos.length;
        if (available <= 0) {
            showStatus("editorStatus", "The gallery already has the maximum of 6 photos. Remove one before adding another.", true);
            return;
        }

        const allowedTypes = ["image/jpeg", "image/png", "image/webp"];
        const filesToProcess = selectedFiles.slice(0, available);
        let skipped = selectedFiles.length - filesToProcess.length;
        const added = [];
        for (const file of filesToProcess) {
            if (!allowedTypes.includes(file.type)) {
                skipped++;
                continue;
            }
            try {
                const dataUrl = await resizeGalleryPhoto(file);
                if (!INVITATION_PHOTO_DATA_URL.test(dataUrl)) {
                    throw new Error("The selected photo could not be converted to a supported image.");
                }
                added.push(dataUrl);
            } catch (error) {
                skipped++;
            }
        }

        if (added.length) {
            galleryPhotos = safeGalleryPhotos([...galleryPhotos, ...added]);
            renderGalleryThumbs();
            markInvitationEdited("galleryPhotos", galleryPhotos.slice());
            updatePreview();
        }
        if (skipped) {
            showStatus("editorStatus", `Added ${added.length} photo(s); ${skipped} could not be added. The gallery limit is 6 photos.`, true);
        } else if (added.length) {
            showStatus("editorStatus", `${added.length} gallery photo(s) added. Save Invitation to keep them.`, false);
        } else {
            showStatus("editorStatus", "Choose JPG, PNG, or WebP photos to add to the gallery.", true);
        }
    }

    function removePhoto(type) {
        if (isGuestInvitationLink()) return;

        if (type === "couple") {
            couplePhoto = "";
            $id("couplePhoto").val("");
            setImage("couplePhotoThumb", "");
        } else {
            storyPhoto = "";
            $id("storyPhoto").val("");
            setImage("storyPhotoThumb", "");
        }

        markInvitationEdited(type === "couple" ? "couplePhoto" : "storyPhoto", "");
        updatePreview();
    }

    /* =====================================================
       10. COUNTDOWN
    ===================================================== */

    function updateCountdown(data = getInvitation()) {
        const fields = [
            ["countDays", "0"],
            ["countHours", "00"],
            ["countMinutes", "00"],
            ["countSeconds", "00"]
        ];

        if (!data.weddingDate) {
            fields.forEach(([id, value]) => $id(id).text(value));

            $id("countdownStatus").text(
                "Choose your wedding date to start the countdown."
            );

            return;
        }

        const time = data.weddingTime || "16:00";
        const normalizedTime = time.length === 5
            ? time + ":00"
            : time;

        const target = new Date(
            data.weddingDate + "T" + normalizedTime
        ).getTime();

        if (Number.isNaN(target)) return;

        const difference = target - Date.now();

        if (difference <= 0) {
            fields.forEach(([id, value]) => $id(id).text(value));

            $id("countdownStatus").text(
                "The wedding day has arrived or has passed. Congratulations!"
            );

            return;
        }

        $id("countDays").text(
            Math.floor(difference / 86400000)
        );

        $id("countHours").text(
            String(Math.floor(difference / 3600000) % 24).padStart(2, "0")
        );

        $id("countMinutes").text(
            String(Math.floor(difference / 60000) % 60).padStart(2, "0")
        );

        $id("countSeconds").text(
            String(Math.floor(difference / 1000) % 60).padStart(2, "0")
        );

        $id("countdownStatus").text("Counting down to the big day.");
    }

    /* =====================================================
       11. DECODE LEGACY SHARED INVITATION
    ===================================================== */

    function decodeInvitation(encoded) {
        try {
            const normalized = encoded
                .replace(/-/g, "+")
                .replace(/_/g, "/");

            const padded = normalized +
                "=".repeat((4 - normalized.length % 4) % 4);

            const binary = atob(padded);

            const bytes = Uint8Array.from(
                binary,
                char => char.charCodeAt(0)
            );

            const data = JSON.parse(
                new TextDecoder().decode(bytes)
            );

            if (
                !data ||
                typeof data !== "object" ||
                Array.isArray(data)
            ) {
                return null;
            }

            if (!hasRequiredInvitationDetails(data)) {
                return null;
            }

            data.invitationId = String(data.invitationId || stableInvitationId(data));

            data.primaryColor = safeColor(
                data.primaryColor,
                "#b85c78"
            );

            data.accentColor = safeColor(
                data.accentColor,
                "#c5a46d"
            );

            data.paperColor = safeColor(
                data.paperColor,
                "#fffaf7"
            );

            data.fontStyle = safeFont(data.fontStyle);
            data.designStyle = safeDesign(data.designStyle);
            data.photoFrame = safeFrame(data.photoFrame);
            data.galleryPhotos = safeGalleryPhotos(data.galleryPhotos);
            data.coverDesign = safeCoverDesign(data.coverDesign);

            return data;
        } catch (error) {
            return null;
        }
    }

    async function createInvitationLink() {
        if (isGuestInvitationLink()) return "";
        await invitationInitialSync;
        if (!invitationOwnerId) await syncInvitationFromDatabase();

        const data = getInvitation();
        if (!hasRequiredInvitationDetails(data)) {
            showStatus("previewStatus", "Enter the couple's names, date, time, and venue before sharing.", true);
            showAlert("Cannot Create Link", "Complete the required invitation details first.", "error");
            return "";
        }

        try {
            const savedRevision = invitationEditorRevision;
            const savedOwner = invitationOwnerId;
            const saved = await saveInvitationToDatabase(data);
            const published = await publishInvitationToDatabase();
            const token = saved && saved.data && saved.data.publicToken;
            if (!token || !published || !published.success) {
                throw new Error("The invitation was saved but no public link was returned.");
            }
            data.publicToken = token;
            data.isPublished = true;
            finishInvitationSave(savedOwner, savedRevision);

            const url = new URL(window.location.href);
            url.hash = "";
            url.search = "";
            url.searchParams.set("token", token);
            return url.toString();
        } catch (error) {
            showStatus("previewStatus", error.message || "Could not publish the invitation.", true);
            showAlert("Invitation Not Published", error.message || "Please save the invitation and try again.", "error");
            return "";
        }
    }

    async function copyText(text) {
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(text);
            } else {
                const textarea = document.createElement("textarea");

                textarea.value = text;
                textarea.setAttribute("readonly", "");
                textarea.style.position = "fixed";
                textarea.style.left = "-9999px";

                document.body.appendChild(textarea);
                textarea.select();

                const copied = document.execCommand("copy");
                textarea.remove();

                if (!copied) {
                    await window.IslaUI.input("Copy your invitation link:", text, { readOnly: true, select: true, confirmLabel: "Done" });
                    return false;
                }
            }

            return true;
        } catch (error) {
            await window.IslaUI.input("Copy your invitation link:", text, { readOnly: true, select: true, confirmLabel: "Done" });
            return false;
        }
    }

    /* =====================================================
       13. FORM EVENTS
    ===================================================== */

    $("#invitationForm").on(
        "input change",
        "input, textarea, select",
        function () {
            if (!isGuestInvitationLink()) {
                updatePreview();
                animatePreviewUpdate();
            }
        }
    );

    $id("couplePhoto").on("change", function () {
        handlePhoto("couplePhoto", "couple");
    });

    $id("storyPhoto").on("change", function () {
        handlePhoto("storyPhoto", "story");
    });

    $id("galleryFiles").on("change", function () {
        addGalleryPhotos(this.files);
    });

    document.getElementById("galleryThumbs")?.addEventListener("click", event => {
        const button = event.target.closest("[data-gallery-index]");
        if (!button) return;
        const index = Number(button.dataset.galleryIndex);
        if (!Number.isInteger(index) || index < 0 || index >= galleryPhotos.length) return;
        galleryPhotos.splice(index, 1);
        renderGalleryThumbs();
        markInvitationEdited("galleryPhotos", galleryPhotos.slice());
        updatePreview();
    });

    $id("uploadInvitationMusic").on("click", async function () {
        const input = document.getElementById("invitationMusicFile");
        const file = input && input.files ? input.files[0] : null;
        if (!file) {
            showStatus("editorStatus", "Choose an audio file first.", true);
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            showStatus("editorStatus", "Please choose an audio file smaller than 5 MB.", true);
            return;
        }

        const button = document.getElementById("uploadInvitationMusic");
        const originalLabel = button ? button.innerHTML : "Upload Music";
        if (button) { button.disabled = true; button.textContent = "Uploading…"; }
        try {
            await ensureInvitationCsrf();
            const form = new FormData();
            form.set("action", "music_upload");
            form.set("musicFile", file);
            const response = await fetch(invitationApiUrl(), {
                method: "POST",
                credentials: "same-origin",
                headers: { "X-CSRF-Token": invitationCsrfToken, Accept: "application/json" },
                body: form
            });
            const result = await response.json();
            if (!response.ok || !result || !result.success || !result.music_url) {
                throw new Error((result && result.message) || "The music file could not be uploaded.");
            }
            $id("musicUrl").val(result.music_url);
            syncInvitationMusicPreviewButton();
            document.dispatchEvent(new Event("isla:invitation-music-changed"));
            markInvitationEdited("musicUrl", result.music_url);
            showAlert("Music Uploaded", "Save your invitation, then share its link with your guests.", "success");
        } catch (error) {
            showStatus("editorStatus", error.message || "The music file could not be uploaded.", true);
        } finally {
            if (button) { button.disabled = false; button.innerHTML = originalLabel; }
        }
    });

    $id("removeInvitationMusic").on("click", function () {
        $id("musicUrl").val("");
        $id("invitationMusicFile").val("");
        syncInvitationMusicPreviewButton();
        document.dispatchEvent(new Event("isla:invitation-music-changed"));
        markInvitationEdited("musicUrl", "");
    });

    $id("removeCouplePhoto").on("click", function (event) {
        event.preventDefault();
        removePhoto("couple");
    });

    $id("removeStoryPhoto").on("click", function (event) {
        event.preventDefault();
        removePhoto("story");
    });

    $("#invitationForm").on("submit", function (event) {
        event.preventDefault();
        saveInvitation();
    });

    /* =====================================================
       14. PRINT / PDF
    ===================================================== */

    $id("downloadPdf").on("click", function (event) {
        event.preventDefault();

        if (isGuestInvitationLink()) return;

        showAlert(
            "Print / Save as PDF",
            "Choose Save as PDF in the print window.",
            "info"
        );

        window.setTimeout(function () {
            window.print();
        }, 250);
    });

    /* =====================================================
       15. COPY LINK
    ===================================================== */

    $id("invitationPublishToggle").on("change", function () {
        const enabled = this.checked;
        updatePublicLinkState(enabled).catch(error => {
            setPublicLinkState(!enabled);
            showAlert("Public Link Setting", error.message || "Could not update the invitation status.", "error");
        });
    });

    $id("copyInvitationLink").on("click", async function (event) {
        event.preventDefault();

        const link = await createInvitationLink();

        if (link) {
            await copyText(link);
        }
    });

    /* =====================================================
       16. SHARE LINK
    ===================================================== */

    $id("shareInvitation").on("click", async function (event) {
        event.preventDefault();

        const link = await createInvitationLink();

        if (!link) return;

        if (navigator.share) {
            try {
                await navigator.share({
                    title: "Our Wedding Invitation | Isla De Amor",
                    text: "We would love you to celebrate our special day with us!",
                    url: link
                });

                showStatus(
                    "previewStatus",
                    "Invitation sharing was completed."
                );
            } catch (error) {
                if (error.name !== "AbortError") {
                    await copyText(link);
                }
            }
        } else {
            await copyText(link);
        }
    });

    /* Guest-side ambient audio control. Audio starts only after explicit user interaction. */
    (function initAmbientControl() {
        const buttons = Array.from(document.querySelectorAll(
            "#invitationMusicToggle, #invitationMusicPreviewToggle"
        ));
        if (!buttons.length) return;
        let ctx = null, oscillators = [], gain = null, active = false;
        let player = null;
        function setButton(isPlaying) {
            buttons.forEach(button => {
                const isPreview = button.id === "invitationMusicPreviewToggle";
                button.innerHTML = isPlaying
                    ? '<i class="fa-solid fa-volume-xmark" aria-hidden="true"></i><span>' + (isPreview ? "Stop Preview" : "Music On") + '</span>'
                    : '<i class="fa-solid fa-music" aria-hidden="true"></i><span>' + (isPreview ? "Preview Music" : "Music Off") + '</span>';
                const label = isPlaying
                    ? (isPreview ? "Stop music preview" : "Turn invitation music off")
                    : (isPreview ? "Play music preview" : "Play invitation music");
                button.setAttribute("aria-label", label);
                button.title = label;
                button.setAttribute("aria-pressed", String(isPlaying));
            });
        }
        function stop() {
            active = false;
            if (gain && ctx) { try { gain.gain.setTargetAtTime(0, ctx.currentTime, .15); } catch (_) {} }
            oscillators.forEach(o => { try { o.stop(); } catch (_) {} }); oscillators = [];
            if (player) { player.pause(); player.currentTime = 0; }
            setButton(false);
        }
        function playbackFailed() {
            active = false;
            setButton(false);
            showStatus("previewStatus", "Could not play this audio file. Please try another music format.", true);
        }
        function start() {
            const musicUrl = String(document.getElementById("musicUrl")?.value || "").trim();
            if (musicUrl) {
                let source;
                try { source = new URL(musicUrl, window.location.href); }
                catch (_) { showStatus("previewStatus", "This invitation music link is invalid.", true); return; }
                if (source.origin !== window.location.origin) {
                    showStatus("previewStatus", "This invitation music link is not available on this site.", true);
                    return;
                }
                player = new Audio(source.href);
                player.loop = true;
                player.preload = "none";
                player.volume = 0.38;
                player.addEventListener("error", playbackFailed, { once: true });
                active = true;
                setButton(true);
                player.play().catch(playbackFailed);
                return;
            }
            const AC = window.AudioContext || window.webkitAudioContext;
            if (!AC) { showStatus("previewStatus", "Ambient audio is not supported in this browser.", true); return; }
            ctx = ctx || new AC();
            ctx.resume();
            gain = ctx.createGain(); gain.gain.value = 0; gain.connect(ctx.destination);
            // A quiet, original synthesized ambient chord; no external track or autoplay.
            [220, 277.18, 329.63].forEach((freq, i) => {
                const osc = ctx.createOscillator(), g = ctx.createGain();
                osc.type = "sine"; osc.frequency.value = freq;
                g.gain.value = .035 / (i + 1); osc.connect(g); g.connect(gain); osc.start(); oscillators.push(osc);
            });
            gain.gain.setTargetAtTime(.16, ctx.currentTime, .5);
            active = true;
            setButton(true);
        }
        buttons.forEach(button => {
            button.addEventListener("click", () => {
                if (button.disabled) return;
                if (active) stop();
                else start();
            });
        });
        document.addEventListener("isla:invitation-music-changed", () => {
            if (active) stop();
        });
        setButton(false);
    })();

    /* =====================================================
       20. INITIALIZE SHARED OR LOCAL INVITATION
    ===================================================== */

    const invitationEditorFields = [
        "brideName", "groomName", ...INVITATION_PARTY_FIELDS.map(field => field.id),
        "weddingDate", "weddingTime", "venueName",
        "venueAddress", "receptionVenue", "receptionAddress",
        "mapUrl", "invitationMessage", "loveStory", "closingText", "musicUrl",
        "primaryColor", "accentColor", "paperColor", "fontStyle", "designStyle",
        "photoFrame", "galleryPhotos", "coverDesign"
    ];
    invitationEditorFields.forEach(function (id) {
        $id(id).on("input change", function () {
            markInvitationEdited(id, String(this.value));
        });
    });
    document.querySelectorAll('input[name="dressCodeColors"]').forEach(input => {
        input.addEventListener("change", () => {
            markInvitationEdited("dressCodeColors", getSelectedDressCodeColors());
        });
    });
    initDesignStyleChoices();

    if (getPublicInvitationToken()) {
        // Set this synchronously so organizer-local data cannot overwrite the guest view.
        isSharedInvitation = true;
        loadPublicInvitation(getPublicInvitationToken()).catch(error => {
            isSharedInvitation = false;
            document.body.classList.add("invalid-invitation-view");
            $id("previewColumn").empty().append($("<div>", {
                class: "alert alert-warning text-center",
                role: "alert",
                text: error.message || "This invitation is not available. Please ask the couple for a new link."
            }));
            $id("editorColumn").addClass("d-none");
            setInvitationRsvpUrl("");
        });
    } else if (window.location.hash.startsWith("#invite=")) {
        const encoded = window.location.hash.slice("#invite=".length);
        const sharedData = decodeInvitation(encoded);
        if (sharedData) {
            isSharedInvitation = true;
            loadInvitation(sharedData);
            setInvitationRsvpUrl("");
            $id("editorColumn").addClass("d-none");
            $id("sharedNotice").removeClass("d-none");
            showStatus("previewStatus", "You're viewing the shared wedding invitation.");
        } else {
            isSharedInvitation = false;
            document.body.classList.add("invalid-invitation-view");
            $id("previewColumn").empty().append($("<div>", {
                class: "alert alert-warning text-center", role: "alert",
                text: "This invitation link is invalid or incomplete. Please ask the couple for a new link."
            }));
            $id("editorColumn").addClass("d-none");
            setInvitationRsvpUrl("");
        }
    } else {
        isSharedInvitation = false;
        // Do not paint a cached invitation until the server confirms the
        // current session owner. That prevents another account's stale browser
        // cache from flashing in the editor during account switches.
        loadInvitation(null);
    }

    /* Pull the authoritative invitation from MySQL. */
    if (!isSharedInvitation) {
        invitationInitialSync = syncInvitationFromDatabase();
        window.setInterval(function () {
            if (document.visibilityState === "visible") syncInvitationFromDatabase();
        }, 30000);
    }

    window.setInterval(function () {
        updateCountdown();
    }, 1000);
});


/* Keep each account's theme independent; public-link visitors get a separate preference. */
(function($,window){
 "use strict";
 $(function(){
  const isGuestInvitation=document.body.classList.contains("guest-invitation-view");
  const ownerId=Number(document.body.dataset.themeUserId)>0?document.body.dataset.themeUserId:"guest";
  const key=isGuestInvitation?"islaTheme:invitation-guest":"islaTheme:user-"+ownerId;
  const $body=$("body"),$toggles=$("#pageThemeToggle, #guestThemeToggle");
  function getTheme(){try{return window.localStorage.getItem(key)==="dark"?"dark":"light"}catch(error){return "light"}}
  function applyTheme(theme,save){
   const dark=theme==="dark";
   $body.toggleClass("dark-mode",dark).toggleClass("light-mode",!dark);
   $toggles.attr("aria-pressed",String(dark)).attr("aria-label",dark?"Switch to light mode":"Switch to dark mode");
   $toggles.find(".page-theme-icon, .guest-theme-icon").html(dark?'<i class="fa-regular fa-sun" aria-hidden="true"></i>':'<i class="fa-regular fa-moon" aria-hidden="true"></i>');
   $("meta[name=theme-color]").attr("content",dark?"#071c2b":"#fffaf7");
   if(save){try{window.localStorage.setItem(key,dark?"dark":"light")}catch(error){}}
  }
  applyTheme(getTheme(),false);
  $toggles.off("click.islaThemeSwitch").on("click.islaThemeSwitch",function(){applyTheme($body.hasClass("dark-mode")?"light":"dark",true)});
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
   END OF WEDDING_INVITATION.JS (with Frontend_Polish.js + Isla_Motion.js merged)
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
    if (event.key !== 'adminTheme' && !event.key?.startsWith('islaTheme:')) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.body.classList.add('theme-transitioning');
    if (timer) window.clearTimeout(timer);
    timer = window.setTimeout(function(){ document.body.classList.remove('theme-transitioning'); timer = 0; }, 760);
  });
})();
