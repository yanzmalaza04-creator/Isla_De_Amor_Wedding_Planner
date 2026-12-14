(() => {
  "use strict";
  if (window.IslaAdminNotifications) return;

  const hooks = window.ISLA_ADMIN_NOTIFICATION_HOOKS || {};
  if (hooks.enabled === false) return;
  const api = hooks.api || "../../api/admin_notifications.php";
  let csrf = "";
  let view = "inbox";
  let polling = false;
  let refreshQueued = false;
  let inboxBaselineSet = false;
  let knownInboxIds = new Set();
  let refreshTimer = 0;
  let selectedViewRevision = 0;
  let activeAccountId = "";
  const queuedToasts = [];

  const createBell = () => {
    const node = document.createElement("button");
    node.type = "button";
    node.className = "ida-notif-bell";
    node.setAttribute("aria-label", "Open admin notifications");
    node.setAttribute("aria-expanded", "false");
    node.innerHTML =
      '<i class="fa-regular fa-bell" aria-hidden="true"></i><span class="ida-notif-count" hidden>0</span>';
    document.body.appendChild(node);
    return node;
  };
  const createPanel = () => {
    const node = document.createElement("section");
    node.className = "ida-notif-panel";
    node.setAttribute("aria-label", "Admin notification center");
    node.setAttribute("aria-hidden", "true");
    node.innerHTML =
      '<header class="ida-notif-heading"><div><h2>Notifications</h2><p>Booking and workspace updates</p></div><button class="ida-notif-close" type="button" aria-label="Close notifications"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></header><div class="ida-notif-toolbar"><div class="ida-notif-tabs"><button type="button" class="ida-notif-tab" data-view="inbox" aria-pressed="true">Inbox</button><button type="button" class="ida-notif-tab" data-view="archived" aria-pressed="false">Archived</button></div><button type="button" class="ida-notif-read-all" disabled>Mark all read</button></div><div class="ida-notif-status" data-poll-status role="status" aria-live="polite"></div><div class="ida-notif-status ida-notif-action-status" data-action-status role="status" aria-live="polite"></div><div class="ida-notif-list"></div>';
    document.body.appendChild(node);
    return node;
  };

  const bell =
    (hooks.bellSelector && document.querySelector(hooks.bellSelector)) ||
    createBell();
  const panel =
    (hooks.panelSelector && document.querySelector(hooks.panelSelector)) ||
    createPanel();
  const list =
    (hooks.listSelector && panel.querySelector(hooks.listSelector)) ||
    panel.querySelector(".ida-notif-list");
  if (!list) throw new Error("The notification panel is missing its list.");

  const badgeCount = bell.querySelector(".ida-notif-count");
  const closeButton = panel.querySelector(".ida-notif-close");
  const readAllButton = panel.querySelector(".ida-notif-read-all");
  const pollStatus =
    panel.querySelector("[data-poll-status]") ||
    panel.querySelector(".ida-notif-status");
  let actionStatus = panel.querySelector("[data-action-status]");
  if (!actionStatus) {
    actionStatus = document.createElement("div");
    actionStatus.className = "ida-notif-status ida-notif-action-status";
    actionStatus.dataset.actionStatus = "";
    actionStatus.setAttribute("role", "status");
    actionStatus.setAttribute("aria-live", "polite");
    if (pollStatus) pollStatus.after(actionStatus);
    else panel.prepend(actionStatus);
  }
  const tabs = [...panel.querySelectorAll(".ida-notif-tab")];
  if (!badgeCount || !closeButton || !readAllButton || !pollStatus) {
    throw new Error("The notification panel markup is incomplete.");
  }
  readAllButton.disabled = true;
  const toastRegion =
    (hooks.toastRegionSelector &&
      document.querySelector(hooks.toastRegionSelector)) ||
    document.body;
  const toastStack = document.createElement("div");
  toastStack.className = "ida-notif-toast-stack";
  toastRegion.appendChild(toastStack);

  function toneFor(notification) {
    const text =
      `${notification.type || ""} ${notification.title || ""} ${notification.body || ""}`.toLowerCase();
    if (/cancel|declin|reject|failed|refund|delet/.test(text)) return "danger";
    if (/accept|confirm|approv|paid|complete|success/.test(text))
      return "success";
    if (/message|reply|inquiry|contact/.test(text)) return "message";
    return "general";
  }

  function defaultNavigate(notification) {
    if (notification.link) window.location.href = notification.link;
    else if (notification.booking_id || notification.booking_code)
      window.location.href = "Bookings_admin.php";
  }

  function navigate(notification) {
    if (typeof hooks.navigate === "function") {
      hooks.navigate(notification, defaultNavigate);
      return;
    }
    defaultNavigate(notification);
  }

  function setOpen(open, { restoreFocus = false } = {}) {
    const wasOpen = panel.classList.contains("is-open");
    const focusWasInside = panel.contains(document.activeElement);
    panel.classList.toggle("is-open", open);
    bell.setAttribute("aria-expanded", String(open));
    panel.setAttribute("aria-hidden", String(!open));
    if (open) closeButton.focus();
    else if (wasOpen) {
      if (restoreFocus && focusWasInside) bell.focus();
      queuedToasts.splice(0).forEach(({ notification, sound }) =>
        showToast(notification, sound),
      );
    }
  }

  function unlockAudio() {
    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
    if (!AudioContextClass) return;
    try {
      const context =
        window.__islaWeddingNoticeContext ||
        (window.__islaWeddingNoticeContext = new AudioContextClass());
      if (context.state === "suspended") context.resume().catch(() => {});
    } catch (error) {
      console.error("Unable to enable notification audio.", error);
    }
  }
  window.addEventListener("pointerdown", unlockAudio, {
    once: true,
    passive: true,
  });
  window.addEventListener("keydown", unlockAudio, { once: true });

  function playNotificationSound() {
    if (!window.IslaWeddingNotificationSound) {
      window.IslaWeddingNotificationSound = () => {
        const AudioContextClass =
          window.AudioContext || window.webkitAudioContext;
        if (!AudioContextClass) return;
        try {
          const context =
            window.__islaWeddingNoticeContext ||
            (window.__islaWeddingNoticeContext = new AudioContextClass());
          const play = () =>
            [784, 988, 1175].forEach((frequency, index) => {
              const start = context.currentTime + index * 0.12;
              const oscillator = context.createOscillator();
              const volume = context.createGain();
              oscillator.type = "sine";
              oscillator.frequency.value = frequency;
              volume.gain.setValueAtTime(0.0001, start);
              volume.gain.exponentialRampToValueAtTime(0.045, start + 0.025);
              volume.gain.exponentialRampToValueAtTime(0.0001, start + 0.28);
              oscillator.connect(volume);
              volume.connect(context.destination);
              oscillator.start(start);
              oscillator.stop(start + 0.3);
            });
          if (context.state === "running") play();
          else context.resume().then(play).catch(() => {});
        } catch (error) {
          console.error("Unable to play notification sound.", error);
        }
      };
    }
    window.IslaWeddingNotificationSound();
  }

  function showToast(notification, sound = true) {
    if (panel.classList.contains("is-open")) {
      queuedToasts.push({ notification, sound });
      return;
    }
    if (sound && typeof hooks.playSound === "function") hooks.playSound();
    else if (sound) playNotificationSound();
    const toast = document.createElement("button");
    toast.type = "button";
    toast.className = "ida-notif-toast";
    toast.dataset.tone = toneFor(notification);
    const title = document.createElement("strong");
    title.textContent = notification.title || "New notification";
    const body = document.createElement("span");
    body.textContent = notification.body || "";
    toast.append(title, body);
    toastStack.appendChild(toast);
    requestAnimationFrame(() => toast.classList.add("is-visible"));
    toast.addEventListener("click", () => {
      navigate(notification);
      toast.remove();
    });
    window.setTimeout(() => {
      toast.classList.remove("is-visible");
      window.setTimeout(() => toast.remove(), 220);
    }, 6500);
  }

  function updateInboxBaseline(rows) {
    if (!inboxBaselineSet) {
      knownInboxIds = new Set(rows.map((item) => String(item.id)));
      inboxBaselineSet = true;
      return;
    }
    rows
      .slice()
      .reverse()
      .forEach((notification) => {
        const id = String(notification.id);
        if (knownInboxIds.has(id)) return;
        knownInboxIds.add(id);
        showToast(notification);
        if (typeof hooks.onInboxNotification === "function") {
          hooks.onInboxNotification(notification);
        }
      });
    if (knownInboxIds.size > 500) {
      knownInboxIds = new Set(rows.map((item) => String(item.id)));
    }
  }

  function restoreFocus(notificationId, action) {
    if (!notificationId) return;
    const card = [...list.querySelectorAll(".ida-notif-card")].find(
      (item) => item.dataset.notificationId === notificationId,
    );
    const target = card?.querySelector(
      `[data-notification-action="${action}"]`,
    );
    if (target) target.focus();
    else closeButton.focus();
  }

  function render(rows, listView, unreadCount) {
    const focused = document.activeElement;
    const focusedCard = focused?.closest?.(".ida-notif-card");
    const focusId = focusedCard?.dataset.notificationId || "";
    const focusAction = focused?.dataset.notificationAction || "";
    list.replaceChildren();
    readAllButton.disabled =
      !csrf || listView === "archived" || unreadCount < 1;
    if (!rows.length) {
      const empty = document.createElement("div");
      empty.className = "ida-notif-empty";
      empty.textContent =
        listView === "archived"
          ? "No archived notifications."
          : "You are all caught up.";
      list.appendChild(empty);
      restoreFocus(focusId, focusAction);
      return;
    }

    rows.forEach((notification) => {
      const card = document.createElement("article");
      card.className = "ida-notif-card";
      card.dataset.notificationId = String(notification.id);
      card.dataset.tone = toneFor(notification);
      card.classList.toggle("is-unread", Number(notification.is_read) === 0);

      const content = document.createElement("button");
      content.type = "button";
      content.className = "ida-notif-content";
      content.dataset.notificationAction = "content";
      const title = document.createElement("strong");
      title.textContent = notification.title || "Notification";
      const body = document.createElement("span");
      body.textContent = notification.body || "";
      const time = document.createElement("time");
      time.textContent = notification.created_at || "";
      content.append(title, body, time);
      content.addEventListener("click", async () => {
        if (Number(notification.is_read) === 0) {
          const markedRead = await sendAction("read", notification.id, {
            timeoutMs: 5000,
            keepalive: true,
          });
          if (!markedRead) return;
        }
        navigate(notification);
      });

      const actions = document.createElement("div");
      actions.className = "ida-notif-actions";
      const archive = document.createElement("button");
      archive.type = "button";
      archive.className = "ida-notif-action";
      archive.dataset.notificationAction = "archive";
      archive.title =
        listView === "archived" ? "Restore notification" : "Archive notification";
      archive.setAttribute("aria-label", archive.title);
      archive.innerHTML =
        listView === "archived"
          ? '<i class="fa-solid fa-rotate-left" aria-hidden="true"></i>'
          : '<i class="fa-regular fa-folder-open" aria-hidden="true"></i>';
      archive.addEventListener("click", () => {
        void sendAction(
          listView === "archived" ? "restore" : "archive",
          notification.id,
        );
      });

      const remove = document.createElement("button");
      remove.type = "button";
      remove.className = "ida-notif-action is-delete";
      remove.dataset.notificationAction = "delete";
      remove.title = "Delete notification";
      remove.setAttribute("aria-label", remove.title);
      remove.innerHTML =
        '<i class="fa-regular fa-trash-can" aria-hidden="true"></i>';
      remove.addEventListener("click", async () => {
        const confirmed = await window.IslaDeleteConfirm.confirm({
          title: "Delete notification?",
          description: "This notification will be permanently removed.",
          requireWord: false,
          confirmLabel: "Delete permanently",
          dangerClass: "danger",
        });
        if (confirmed) void sendAction("delete", notification.id);
      });

      actions.append(archive, remove);
      card.append(content, actions);
      list.appendChild(card);
    });
    restoreFocus(focusId, focusAction);
  }

  async function getView(requestedView) {
    const controller =
      typeof AbortController !== "undefined" ? new AbortController() : null;
    let timeout = 0;
    const request = (async () => {
      const response = await fetch(
        `${api}?view=${encodeURIComponent(requestedView)}`,
        {
          credentials: "same-origin",
          headers: { Accept: "application/json" },
          cache: "no-store",
          signal: controller?.signal,
        },
      );
      if (response.status === 401) return { unauthenticated: true };
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || "Unable to load admin notifications.");
      }
      return result;
    })();
    try {
      return await Promise.race([
        request,
        new Promise((resolve, reject) => {
          timeout = window.setTimeout(() => {
            controller?.abort();
            reject(new Error("The notification request timed out."));
          }, 15000);
        }),
      ]);
    } finally {
      if (timeout) window.clearTimeout(timeout);
    }
  }

  function applyAccessState(result) {
    if (result.unauthenticated) {
      activeAccountId = "";
      queuedToasts.length = 0;
      bell.hidden = true;
      panel.hidden = true;
      return false;
    }
    const accountId = String(result.account_id ?? "");
    if (activeAccountId && accountId && activeAccountId !== accountId) {
      queuedToasts.length = 0;
    }
    if (accountId) activeAccountId = accountId;
    csrf = result.csrf_token || csrf;
    bell.hidden = false;
    panel.hidden = false;
    return true;
  }

  async function sendAction(
    action,
    id,
    { refreshAfter = true, timeoutMs = 0, keepalive = false } = {},
  ) {
    actionStatus.textContent = "";
    const data = new FormData();
    data.set("action", action);
    if (id !== undefined) data.set("id", String(id));
    if (action === "restore" && id !== undefined) {
      knownInboxIds.add(String(id));
    }
    const controller =
      timeoutMs && typeof AbortController !== "undefined"
        ? new AbortController()
        : null;
    let timedOut = false;
    let timeout = 0;
    try {
      const request = fetch(api, {
        method: "POST",
        credentials: "same-origin",
        headers: {
          "X-CSRF-Token": csrf,
          Accept: "application/json",
        },
        signal: controller?.signal,
        keepalive,
        body: data,
      }).then(async (response) => ({
        response,
        result: await response.json(),
      }));
      const { response, result } = timeoutMs
        ? await Promise.race([
            request,
            new Promise((resolve, reject) => {
              timeout = window.setTimeout(() => {
                timedOut = true;
                controller?.abort();
                reject(new Error("The read request timed out."));
              }, timeoutMs);
            }),
          ])
        : await request;
      if (!response.ok || !result.success) {
        throw new Error(result.message || "The notification action failed.");
      }
      if (typeof hooks.onAction === "function") hooks.onAction(action, result);
      if (refreshAfter) void refresh();
      return true;
    } catch (error) {
      const message = timedOut
        ? "The read request timed out. Please try again."
        : error.message || "Could not update this notification.";
      actionStatus.textContent = message;
      showToast({ title: "Notification action failed", body: message }, false);
      if (typeof hooks.onActionError === "function") {
        hooks.onActionError(action, error);
      }
      return false;
    } finally {
      if (timeout) window.clearTimeout(timeout);
    }
  }

  async function refreshInboxWhileArchived(expectedRevision) {
    const result = await getView("inbox");
    if (
      expectedRevision !== selectedViewRevision ||
      view !== "archived"
    ) return;
    if (!applyAccessState(result)) return;
    const rows = Array.isArray(result.notifications)
      ? result.notifications
      : [];
    updateInboxBaseline(rows);
  }

  async function refresh() {
    if (document.hidden) return;
    if (polling) {
      refreshQueued = true;
      return;
    }
    polling = true;
    const requestedView = view;
    const requestedRevision = selectedViewRevision;
    try {
      const result = await getView(requestedView);
      if (
        requestedView !== view ||
        requestedRevision !== selectedViewRevision
      ) return;
      if (!applyAccessState(result)) return;

      const unread = Number(result.unread || 0);
      badgeCount.textContent = unread > 99 ? "99+" : String(unread);
      badgeCount.hidden = unread < 1;
      bell.setAttribute(
        "aria-label",
        unread > 0
          ? `Open admin notifications, ${unread} unread`
          : "Open admin notifications",
      );
      const sidebarCounts = result.counts || {};
      document.querySelectorAll("[data-sidebar-count]").forEach((badge) => {
        const count = Number(sidebarCounts[badge.dataset.sidebarCount] || 0);
        badge.textContent = count > 99 ? "99+" : String(count);
        badge.hidden = count < 1;
      });
      if (typeof hooks.onCounts === "function") {
        hooks.onCounts(sidebarCounts, unread);
      }

      const rows = Array.isArray(result.notifications)
        ? result.notifications
        : [];
      render(rows, requestedView, unread);
      if (requestedView === "inbox") updateInboxBaseline(rows);
      else await refreshInboxWhileArchived(requestedRevision);
      if (
        requestedView === view &&
        requestedRevision === selectedViewRevision
      ) {
        pollStatus.textContent = "";
      }
    } catch (error) {
      if (
        requestedView === view &&
        requestedRevision === selectedViewRevision
      ) {
        pollStatus.textContent =
          error.message || "Notifications are temporarily unavailable.";
      }
      console.error("Unable to refresh admin notifications.", error);
    } finally {
      polling = false;
      if (refreshQueued) {
        refreshQueued = false;
        void refresh();
      }
    }
  }

  bell.addEventListener("click", () => {
    const opening = !panel.classList.contains("is-open");
    setOpen(opening);
    if (opening) void refresh();
  });
  closeButton.addEventListener("click", () =>
    setOpen(false, { restoreFocus: true }),
  );
  tabs.forEach((tab) =>
    tab.addEventListener("click", () => {
      const nextView = tab.dataset.view;
      if (nextView !== view) {
        view = nextView;
        selectedViewRevision += 1;
        list.replaceChildren();
        readAllButton.disabled = true;
        actionStatus.textContent = "";
      }
      tabs.forEach((item) =>
        item.setAttribute("aria-pressed", String(item === tab)),
      );
      void refresh();
    }),
  );
  readAllButton.addEventListener("click", () => void sendAction("read_all"));
  document.addEventListener("click", (event) => {
    if (!panel.contains(event.target) && !bell.contains(event.target))
      setOpen(false);
  });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && panel.classList.contains("is-open"))
      setOpen(false, { restoreFocus: true });
  });

  function startRefreshTimer() {
    if (refreshTimer) window.clearInterval(refreshTimer);
    refreshTimer = window.setInterval(refresh, 20000);
  }
  function stopRefreshTimer() {
    if (refreshTimer) window.clearInterval(refreshTimer);
    refreshTimer = 0;
  }
  startRefreshTimer();
  void refresh();
  document.addEventListener("visibilitychange", () => {
    if (!document.hidden) void refresh();
  });
  window.addEventListener("pagehide", stopRefreshTimer);
  window.addEventListener("pageshow", (event) => {
    if (event.persisted) {
      startRefreshTimer();
      void refresh();
    }
  });

  window.IslaAdminNotifications = {
    refresh,
    open: () => {
      setOpen(true);
      void refresh();
    },
    close: () => setOpen(false, { restoreFocus: true }),
  };
})();
