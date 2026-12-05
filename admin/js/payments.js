(() => {
  "use strict";
  const $ = (id) => document.getElementById(id),
    api = "../../api/admin_payments.php",
    csrf = window.ISLA_ADMIN_CSRF || "";
  let rows = [], refundTrackingAvailable = false;
  const peso = (n) =>
    "₱" + Number(n || 0).toLocaleString("en-PH", { minimumFractionDigits: 2 });
  const esc = (s) =>
    String(s ?? "").replace(
      /[&<>"']/g,
      (c) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#39;",
        })[c],
    );
  async function req(url, opts = {}) {
    const r = await fetch(url, { credentials: "same-origin", ...opts });
    const j = await r.json();
    if (!r.ok || !j.success) throw Error(j.message || "Request failed");
    return j;
  }
  function stats(s) {
    $("revenue").textContent = peso(s.revenue);
    $("total").textContent = s.total_payments || 0;
    $("pending").textContent = s.pending || 0;
    $("paid").textContent = s.paid || 0;
    $("exceptions").textContent =
      (Number(s.failed) || 0) + (Number(s.refunded) || 0);
    $("paymentReviewNotice").textContent = !refundTrackingAvailable
      ? "Refund tracking needs the payment refunds database update. Existing payments remain available."
      : Number(s.unknown_count) > 0
      ? `${s.unknown_count} partial payment(s) need review: enter the verified amount received. These amounts are not included in verified payments.`
      : "Net received is the verified amount less recorded refunds. Older refunded records may not have a refund amount.";
  }
  function refundInfo(p) {
    if (!refundTrackingAvailable) return "Update required";
    if (p.refunded_amount === null) return "Not recorded";
    const history = p.refunds || [];
    return esc(peso(p.refunded_amount)) + (history.length
      ? `<details><summary>Refund history</summary>${history.map(r => `<div>${esc(peso(r.amount))} · ${esc(r.created_at)} · ${esc(r.recorded_by)}${r.reference ? ' · ' + esc(r.reference) : ''}</div>`).join('')}</details>`
      : "");
  }
  function render() {
    const body = $("paymentsRows");
    if (!rows.length) {
      body.innerHTML =
        '<tr><td colspan="14" class="text-center py-5 text-muted">No payment records match your filters.</td></tr>';
      return;
    }
    body.innerHTML = rows
      .map(
        (p) => {
          const hasRefund = Number(p.refunded_amount) > 0 || p.status === "refunded";
          const refundable = refundTrackingAvailable && ["paid", "partially_paid"].includes(p.status) && p.verified_record_amount !== null && Number(p.verified_record_amount) > Number(p.refunded_amount || 0);
          const status = hasRefund && p.status !== "refunded" ? "partially refunded" : p.status;
          return `<tr><td><strong>${esc(p.reference_code || "—")}</strong></td><td>${esc(p.booking_code)}</td><td>${esc(p.client_name)}<small class="d-block text-muted">${esc(p.client_email)}</small></td><td>${esc(p.package_name || "—")}</td><td>${peso(p.amount)}</td><td>${p.verified_record_amount === null ? (p.status === "partially_paid" ? "Needs review" : "—") : peso(p.verified_record_amount)}</td><td>${refundInfo(p)}</td><td>${peso(p.booking_total)}</td><td>${peso(p.verified_total)}${Number(p.unknown_count) ? " + review needed" : ""}</td><td>${p.balance === null ? "For review" : peso(p.balance) + (Number(p.overpayment) > 0 ? " (overpaid " + peso(p.overpayment) + ")" : "")}</td><td>${esc(p.payment_method || "—")}</td><td>${esc(p.created_at)}</td><td><span class="pay-status ${esc(p.status)}">${esc(status)}</span></td><td><select class="form-select form-select-sm status-select" data-id="${esc(p.id)}" aria-label="Update status" ${hasRefund ? 'disabled title="Payment has recorded refunds"' : ''}>${["pending", "paid", "partially_paid", "failed", "refunded", "cancelled"].map((v) => `<option value="${v}" ${p.status === v ? "selected" : ""} ${v === "refunded" ? "disabled" : ""}>${v}</option>`).join("")}</select>${p.status === "partially_paid" && !hasRefund ? `<button type="button" class="ida-outline review-partial" data-id="${esc(p.id)}">Enter received amount</button>` : ""}${refundable ? `<button type="button" class="ida-outline record-refund" data-id="${esc(p.id)}">Record refund</button>` : ""}</td></tr>`;
        },
      )
      .join("");
    async function updatePayment(el, status) {
      const previous = el.dataset.previous;
      let receivedAmount;
      if (status === "partially_paid") {
        const row = rows.find((item) => String(item.id) === String(el.dataset.id));
        receivedAmount = await window.IslaUI.input("Enter the amount actually received and verified for this payment (₱):", row?.received_amount ?? "");
        if (receivedAmount === null) { el.value = previous; return; }
      } else if (status === "paid" && !await window.IslaUI.confirm("Confirm the full record amount was received and verified?", { confirmLabel: "Confirm", cancelLabel: "Cancel" })) {
        el.value = previous;
        return;
      }
      try {
        await req(api, {
          method: "POST",
          headers: { "Content-Type": "application/json", "X-CSRF-Token": csrf },
          body: JSON.stringify({ action: "status", id: el.dataset.id, status, received_amount: receivedAmount }),
        });
        await load();
      } catch (e) {
        el.value = previous;
        window.IslaUI.notice(e.message);
      }
    }
    body.querySelectorAll(".status-select").forEach((el) => {
      el.dataset.previous = el.value;
      el.addEventListener("change", () => updatePayment(el, el.value));
    });
    body.querySelectorAll(".review-partial").forEach((button) => {
      button.addEventListener("click", () => {
        const select = button.parentElement.querySelector(".status-select");
        updatePayment(select, "partially_paid");
      });
    });
    body.querySelectorAll(".record-refund").forEach((button) => {
      button.addEventListener("click", () => openRefund(button.dataset.id));
    });
  }

  async function load() {
    const p = new URLSearchParams({
      q: $("paySearch").value,
      status: $("payStatus").value,
      from: $("payFrom").value,
      to: $("payTo").value,
    });
    const d = await req(api + "?" + p);
    rows = d.payments;
    refundTrackingAvailable = d.refund_tracking_available === true;
    stats(d.stats);
    render();
  }
  $("paySearch").addEventListener("input", () =>
    load().catch((e) => console.error(e)),
  );
  ["payStatus", "payFrom", "payTo"].forEach((id) =>
    $(id).addEventListener("change", () =>
      load().catch((e) => window.IslaUI.notice(e.message)),
    ),
  );
  $("payExport").addEventListener("click", () => {
    const cols = [
      "reference_code",
      "booking_code",
      "client_name",
      "client_email",
      "package_name",
      "amount",
      "verified_record_amount",
      "refunded_amount",
      "booking_total",
      "verified_total",
      "balance",
      "unknown_count",
      "overpayment",
      "payment_method",
      "created_at",
      "status",
    ];
    const csv = [
      cols.join(","),
      ...rows.map((r) =>
        cols
          .map((k) => '"' + String(r[k] ?? "").replace(/"/g, '""') + '"')
          .join(","),
      ),
    ].join("\r\n");
    const a = document.createElement("a");
    a.href = URL.createObjectURL(new Blob([csv], { type: "text/csv" }));
    a.download = "isla-payments.csv";
    a.click();
    URL.revokeObjectURL(a.href);
  });
  const modal = new bootstrap.Modal($("paymentModal"));
  const refundModal = new bootstrap.Modal($("refundModal"));
  let refundPaymentId = "", refundRequestKey = "";
  function openRefund(id) {
    const row = rows.find(item => String(item.id) === String(id));
    if (!row || !window.crypto?.getRandomValues) {
      window.IslaUI.notice("Unable to prepare a refund. Refresh the page and try again.", "error");
      return;
    }
    const bytes = new Uint8Array(16);
    window.crypto.getRandomValues(bytes);
    refundRequestKey = Array.from(bytes, byte => byte.toString(16).padStart(2, "0")).join("");
    refundPaymentId = String(id);
    $("refundForm").reset();
    const remaining = Number(row.verified_record_amount) - Number(row.refunded_amount || 0);
    $("refundAmount").max = remaining.toFixed(2);
    $("refundSummary").textContent = `Booking ${row.booking_code}: up to ${peso(remaining)} can be recorded for this payment.`;
    refundModal.show();
  }
  $("refundForm").onsubmit = async (event) => {
    event.preventDefault();
    const button = $("refundSubmit");
    if (button.disabled) return;
    button.disabled = true;
    try {
      const result = await req(api, {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-Token": csrf },
        body: JSON.stringify({ action: "refund", id: refundPaymentId, amount: $("refundAmount").value, reference: $("refundReference").value, request_key: refundRequestKey }),
      });
      refundModal.hide();
      window.IslaUI.notice(result.message, "success");
      await load();
    } catch (error) {
      window.IslaUI.notice(error.message + " Check the refund history before starting a new request.", "error");
    } finally {
      button.disabled = false;
    }
  };
  $("addPayment").onclick = async () => {
    try {
      const d = await req("../../api/admin_bookings.php?list=1");
      const bookings = d.bookings || [];
      $("bookingId").innerHTML =
        '<option value="">Choose booking</option>' +
        bookings
          .map(
            (b) =>
              `<option value="${b.id}">${esc(b.code)} · ${esc(b.clientName)} · ${peso(b.total)}</option>`,
          )
          .join("");
      modal.show();
    } catch (e) {
      window.IslaUI.notice("Could not load bookings: " + e.message);
    }
  };
  $("paymentForm").onsubmit = async (e) => {
    e.preventDefault();
    try {
      const d = await req(api, {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-Token": csrf },
        body: JSON.stringify({
          action: "create",
          booking_id: $("bookingId").value,
          amount: $("paymentAmount").value,
          payment_method: $("paymentMethod").value,
          notes: $("paymentNotes").value,
        }),
      });
      window.IslaUI.notice(d.message + " Reference: " + d.reference, "success");
      modal.hide();
      e.target.reset();
      await load();
    } catch (err) {
      window.IslaUI.notice(err.message);
    }
  };
  load().catch((e) => {
    $("paymentsRows").innerHTML =
      `<tr><td colspan="14">${esc(e.message)}</td></tr>`;
  });
})();
/* Isla De Amor — smooth theme switch motion. Kept inside existing page JS. */
(function () {
  if (window.__idaSmoothThemeMotionInstalled) return;
  window.__idaSmoothThemeMotionInstalled = true;
  var timer = 0;
  document.addEventListener(
    "click",
    function (event) {
      var toggle =
        event.target &&
        event.target.closest &&
        event.target.closest(
          "#themeToggle, #pageThemeToggle, #guestThemeToggle, .theme-toggle, [data-theme-toggle]",
        );
      if (!toggle) return;
      if (
        window.matchMedia &&
        window.matchMedia("(prefers-reduced-motion: reduce)").matches
      )
        return;
      document.body.classList.add("theme-transitioning");
      if (timer) window.clearTimeout(timer);
      timer = window.setTimeout(function () {
        document.body.classList.remove("theme-transitioning");
        timer = 0;
      }, 760);
    },
    true,
  );
  window.addEventListener("storage", function (event) {
    if (event.key !== "islaTheme" && event.key !== "adminTheme") return;
    if (
      window.matchMedia &&
      window.matchMedia("(prefers-reduced-motion: reduce)").matches
    )
      return;
    document.body.classList.add("theme-transitioning");
    if (timer) window.clearTimeout(timer);
    timer = window.setTimeout(function () {
      document.body.classList.remove("theme-transitioning");
      timer = 0;
    }, 760);
  });
})();

/* Isla De Amor delete-confirmation helper embedded in existing page JS */
/* Shared Isla De Amor confirmation dialog for irreversible actions. */
(function () {
  "use strict";
  if (window.IslaDeleteConfirm) return;
  const esc = (value) =>
    String(value ?? "").replace(
      /[&<>"']/g,
      (c) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#39;",
        })[c],
    );
  let modal = null,
    resolver = null,
    busy = false,
    runBusy = false;
  function toast(message, type) {
    let node = document.querySelector(".ida-global-toast");
    if (!node) {
      node = document.createElement("div");
      node.className = "ida-global-toast";
      node.setAttribute("role", "status");
      document.body.appendChild(node);
    }
    node.textContent = String(message || "");
    node.dataset.type = type || "success";
    node.classList.add("visible");
    clearTimeout(node._hideTimer);
    node._hideTimer = setTimeout(() => node.classList.remove("visible"), 3600);
  }
  function ensure() {
    if (modal) return;
    modal = document.createElement("div");
    modal.className = "ida-delete-overlay";
    modal.hidden = true;
    modal.innerHTML = `<section class="ida-delete-modal" role="dialog" aria-modal="true" aria-labelledby="ida-delete-title"><div class="ida-delete-icon"><span aria-hidden="true">⌫</span></div><h2 id="ida-delete-title">Delete Confirmation?</h2><p class="ida-delete-description"></p><div class="ida-delete-typed-wrap" hidden><label for="ida-delete-word">Type <strong class="ida-delete-required-word"></strong> to confirm</label><input id="ida-delete-word" type="text" autocomplete="off" spellcheck="false"><small class="ida-delete-validation">Enter the exact confirmation word.</small></div><div class="ida-delete-actions"><button type="button" class="ida-delete-cancel">Keep / Cancel</button><button type="button" class="ida-delete-confirm" disabled><span class="ida-delete-btn-text">Confirm Delete</span><span class="ida-delete-spinner" hidden></span></button></div></section>`;
    document.body.appendChild(modal);
    const input = modal.querySelector("#ida-delete-word"),
      button = modal.querySelector(".ida-delete-confirm");
    input.addEventListener("input", () => {
      const word = modal.dataset.required || "";
      const valid = input.value.trim() === word;
      button.disabled = !valid || busy;
      modal.querySelector(".ida-delete-validation").textContent = valid
        ? "Confirmation word accepted."
        : "The word must match exactly (case-sensitive).";
    });
    modal
      .querySelector(".ida-delete-cancel")
      .addEventListener("click", () => close(false));
    modal.addEventListener("click", (e) => {
      if (e.target === modal && !busy) close(false);
    });
    modal.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && !busy) close(false);
    });
    button.addEventListener("click", () => {
      if (busy) return;
      const word = modal.dataset.required || "";
      if (word && input.value.trim() !== word) return;
      busy = true;
      button.disabled = true;
      modal.querySelector(".ida-delete-cancel").disabled = true;
      button.querySelector(".ida-delete-btn-text").textContent = "Processing…";
      button.querySelector(".ida-delete-spinner").hidden = false;
      if (modal.dataset.keepOpen === "1") {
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
    modal.classList.remove("is-open");
    modal.querySelector(".ida-delete-confirm").disabled = true;
    modal.querySelector(".ida-delete-cancel").disabled = false;
    modal.querySelector(".ida-delete-spinner").hidden = true;
    modal.querySelector(".ida-delete-btn-text").textContent =
      modal.dataset.confirmLabel || "Confirm Delete";
    modal.querySelector("#ida-delete-word").value = "";
    setTimeout(() => {
      modal.hidden = true;
      document.body.classList.remove("ida-delete-modal-open");
      done(value);
    }, 180);
  }
  function confirm(options = {}) {
    ensure();
    if (resolver || runBusy) return Promise.resolve(false);
    const word = options.requireWord === false ? "" : options.word || "DELETE";
    modal.dataset.required = word;
    modal.dataset.confirmLabel = options.confirmLabel || "Confirm Delete";
    modal.dataset.keepOpen = options.keepOpen ? "1" : "0";
    modal.querySelector("#ida-delete-title").textContent =
      options.title || "Delete Confirmation?";
    modal.querySelector(".ida-delete-description").textContent =
      options.description ||
      "This action cannot be undone. Please review before continuing.";
    modal.querySelector(".ida-delete-icon").innerHTML =
      options.icon || '<span aria-hidden="true">⌫</span>';
    modal.querySelector(".ida-delete-confirm").className =
      "ida-delete-confirm " + (options.dangerClass || "");
    modal.querySelector(".ida-delete-btn-text").textContent =
      options.confirmLabel || "Confirm Delete";
    modal.querySelector(".ida-delete-typed-wrap").hidden = !word;
    modal.querySelector(".ida-delete-required-word").textContent = word;
    modal.querySelector("#ida-delete-word").value = "";
    modal.querySelector(".ida-delete-validation").textContent = word
      ? "Enter the exact confirmation word."
      : "";
    modal.querySelector(".ida-delete-confirm").disabled = !!word;
    modal.hidden = false;
    document.body.classList.add("ida-delete-modal-open");
    requestAnimationFrame(() => {
      modal.classList.add("is-open");
      if (word) modal.querySelector("#ida-delete-word").focus();
      else modal.querySelector(".ida-delete-cancel").focus();
    });
    return new Promise((resolve) => {
      resolver = resolve;
    });
  }
  async function run(options, action) {
    if (runBusy) return false;
    if (!(await confirm({ ...options, keepOpen: true }))) return false;
    runBusy = true;
    try {
      const result = await action();
      close(true);
      return result;
    } catch (error) {
      close(false);
      toast(error?.message || "The action failed.", "error");
      throw error;
    } finally {
      runBusy = false;
    }
  }
  window.IslaDeleteConfirm = {
    confirm,
    run,
    success: (message) => toast(message, "success"),
    error: (message) => toast(message, "error"),
  };
})();

/* Admin notification center. Migrated from the former shared admin notifications file. */
(() => {
  "use strict";
  if (window.IslaAdminNotifications) return;
  const api = "../../api/admin_notifications.php";
  let csrf = "",
    baseline = true,
    lastIds = new Set(),
    busy = false;
  const esc = (v) =>
    String(v ?? "").replace(
      /[&<>"']/g,
      (c) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#39;",
        })[c],
    );
  const style = document.createElement("style");
  style.textContent = `.ida-notif-bell{position:fixed;right:20px;top:20px;z-index:1080;border:0;border-radius:50%;width:54px;height:54px;background:#d94f7d;color:#fff;box-shadow:0 8px 24px #b53a6240;font-size:20px;cursor:pointer}.ida-notif-count{position:absolute;top:-4px;right:-3px;background:#7b263f;color:#fff;border-radius:20px;min-width:20px;height:20px;padding:0 5px;font:700 11px/20px system-ui}.ida-notif-panel{position:fixed;right:20px;top:84px;width:min(380px,calc(100vw - 28px));max-height:65vh;overflow:auto;z-index:1080;background:#fffaf8;color:#513642;border:1px solid #f1c9d6;border-radius:18px;box-shadow:0 18px 48px #4c23302b;padding:14px;display:none}.ida-notif-panel.open{display:block}.ida-notif-head{display:flex;justify-content:space-between;align-items:center;gap:8px;font-weight:700;margin-bottom:8px}.ida-notif-head button{border:0;background:transparent;color:#a64a69;cursor:pointer}.ida-notif-item{display:block;text-align:left;width:100%;border:1px solid #f2dce2;background:#fff;border-radius:12px;padding:10px;margin:7px 0;color:inherit;cursor:pointer}.ida-notif-item.unread{border-color:#e9a7bd;background:#fff3f7}.ida-notif-item strong{display:block;font-size:13px}.ida-notif-item span{display:block;font-size:12px;opacity:.8;margin-top:3px}.ida-notif-empty{padding:20px;text-align:center;color:#927783;font-size:13px}.ida-notif-toast{position:fixed;top:84px;right:20px;z-index:1090;width:min(390px,calc(100vw - 28px));border:1px solid #f0c4d3;border-left:5px solid #d94f7d;border-radius:15px;background:#fffaf8;color:#513642;padding:14px 16px;box-shadow:0 14px 36px #5a2d3929;opacity:0;transform:translateY(-14px);transition:.25s;cursor:pointer}.ida-notif-toast.show{transform:translateY(0);opacity:1}@media(max-width:575px){.ida-notif-bell{right:14px;top:12px}.ida-notif-panel,.ida-notif-toast{right:14px;top:76px}}`;
  style.textContent +=
    '.ida-notif-bell{top:auto!important;right:24px!important;bottom:84px!important}.ida-notif-panel{top:auto!important;right:24px!important;bottom:146px!important}.ida-notif-toast{top:auto!important;right:24px!important;bottom:146px!important}.ida-notif-item[data-tone="danger"],.ida-notif-toast[data-tone="danger"]{background:#fff0f0!important;border-color:#dc3545!important;color:#842029!important}.ida-notif-item[data-tone="success"],.ida-notif-toast[data-tone="success"]{background:#edfff3!important;border-color:#198754!important;color:#146c43!important}.ida-notif-item[data-tone="message"],.ida-notif-toast[data-tone="message"]{background:#eef7ff!important;border-color:#0d6efd!important;color:#084298!important}@media(max-width:575px){.ida-notif-bell{right:14px!important;bottom:84px!important}.ida-notif-panel,.ida-notif-toast{right:14px!important;bottom:146px!important}}';
  const notificationToneObserver = new MutationObserver(() => {
    document
      .querySelectorAll(".ida-notif-item,.ida-notif-toast")
      .forEach((node) => {
        const text = (
          (node.dataset.type || "") +
          " " +
          node.textContent
        ).toLowerCase();
        node.dataset.tone = /cancel|declin|reject|failed|refund|delet/.test(
          text,
        )
          ? "danger"
          : /accept|confirm|approv|paid|complete|success/.test(text)
            ? "success"
            : /message|reply|inquiry|contact/.test(text)
              ? "message"
              : "general";
      });
  });
  notificationToneObserver.observe(document.body, {
    childList: true,
    subtree: true,
  });
  document.head.appendChild(style);
  const bell = document.createElement("button");
  bell.className = "ida-notif-bell";
  bell.type = "button";
  bell.title = "Notifications";
  bell.setAttribute("aria-label", "Notifications");
  bell.innerHTML = '♡<span class="ida-notif-count" hidden>0</span>';
  const panel = document.createElement("section");
  panel.className = "ida-notif-panel";
  panel.setAttribute("aria-label", "Notification center");
  panel.innerHTML =
    '<div class="ida-notif-head"><span>Notifications</span><button type="button" class="ida-notif-read">Mark all read</button></div><div class="ida-notif-list"></div>';
  document.body.append(bell, panel);
  const count = bell.querySelector(".ida-notif-count"),
    list = panel.querySelector(".ida-notif-list");
  function go(n) {
    panel.classList.remove("open");
    if (n.link) location.href = n.link;
    else if (n.booking_id || n.booking_code)
      location.href = "../pages/Bookings_admin.php";
  }
  function toast(n) {
    const t = document.createElement("div");
    t.className = "ida-notif-toast";
    t.innerHTML = `<b>${esc(n.title)}</b><small>${esc(n.body || "")}</small>`;
    document.body.appendChild(t);
    requestAnimationFrame(() => t.classList.add("show"));
    t.onclick = () => go(n);
    setTimeout(() => {
      t.classList.remove("show");
      setTimeout(() => t.remove(), 300);
    }, 7000);
  }
  function render(rows) {
    list.innerHTML = "";
    if (!rows.length) {
      list.innerHTML =
        '<div class="ida-notif-empty">No notifications yet.</div>';
      return;
    }
    rows.forEach((n) => {
      const b = document.createElement("button");
      b.type = "button";
      b.className = "ida-notif-item" + (!Number(n.is_read) ? " unread" : "");
      b.innerHTML = `<strong>${esc(n.title)}</strong><span>${esc(n.body || "")} · ${esc(n.created_at || "")}</span>`;
      b.onclick = () => {
        if (!Number(n.is_read)) markRead(n.id);
        go(n);
      };
      list.appendChild(b);
    });
  }
  async function markRead(id) {
    const fd = new FormData();
    fd.set("action", "read");
    fd.set("id", id);
    fetch(api, {
      method: "POST",
      credentials: "same-origin",
      headers: { "X-CSRF-Token": csrf },
      body: fd,
    }).catch(() => {});
  }
  async function poll() {
    if (busy || document.hidden) return;
    busy = true;
    try {
      const r = await fetch(api, {
        credentials: "same-origin",
        headers: { Accept: "application/json" },
      });
      if (r.status === 401) {
        bell.hidden = true;
        panel.hidden = true;
        return;
      }
      if (!r.ok) return;
      const d = await r.json();
      if (!d.success) return;
      csrf = d.csrf_token || csrf;
      count.textContent = d.unread > 99 ? "99+" : String(d.unread || 0);
      count.hidden = Number(d.unread || 0) === 0;
      const rows = Array.isArray(d.notifications) ? d.notifications : [];
      render(rows);
      if (baseline) {
        lastIds = new Set(rows.map((x) => String(x.id)));
        baseline = false;
      } else {
        rows
          .slice()
          .reverse()
          .forEach((n) => {
            const id = String(n.id);
            if (!lastIds.has(id)) {
              lastIds.add(id);
              toast(n);
            }
          });
        if (lastIds.size > 100)
          lastIds = new Set(rows.map((x) => String(x.id)));
      }
    } catch (_) {
    } finally {
      busy = false;
    }
  }
  bell.onclick = () => panel.classList.toggle("open");
  panel.querySelector(".ida-notif-read").onclick = () => {
    const fd = new FormData();
    fd.set("action", "read_all");
    fetch(api, {
      method: "POST",
      credentials: "same-origin",
      headers: { "X-CSRF-Token": csrf },
      body: fd,
    }).then(poll);
  };
  document.addEventListener("click", (e) => {
    if (!panel.contains(e.target) && !bell.contains(e.target))
      panel.classList.remove("open");
  });
  poll();
  setInterval(poll, 15000);
  document.addEventListener("visibilitychange", () => {
    if (!document.hidden) poll();
  });
  window.IslaAdminNotifications = { refresh: poll };
})();

(() => {
  "use strict";

  const sidebar = document.getElementById("adminSidebar");
  const toggle = document.querySelector(".sidebar-toggle");
  const backdrop = document.querySelector(".sidebar-backdrop");

  if (!sidebar || !toggle || !backdrop) {
    return;
  }

  // Keep the unread-message badge consistent across every admin page.
  function refreshAdminMessageBadge() {
    fetch("../../api/contact.php?action=list_threads", {
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    })
      .then((response) => response.json())
      .then((result) => {
        if (!result || !result.success || !Array.isArray(result.threads))
          return;
        const unread = result.threads.reduce(
          (total, thread) =>
            total +
            (thread.status === "archived"
              ? 0
              : Number(thread.unread_count || 0)),
          0,
        );
        document.querySelectorAll(".message-badge").forEach((badge) => {
          badge.textContent = unread > 99 ? "99+" : String(unread);
          badge.hidden = unread < 1;
        });
      })
      .catch(() => {});
  }

  refreshAdminMessageBadge();

  // Refresh when returning to the tab and when the message nav is used.
  document.addEventListener("visibilitychange", () => {
    if (!document.hidden) refreshAdminMessageBadge();
  });

  document
    .querySelectorAll('.sidebar-menu a[href*="Message.php"]')
    .forEach((link) => {
      link.addEventListener("click", refreshAdminMessageBadge);
    });

  window.setInterval(() => {
    if (!document.hidden) refreshAdminMessageBadge();
  }, 30000);

  const mobileBreakpoint = 1023.98;

  const isMobile = () => {
    return window.innerWidth <= mobileBreakpoint;
  };

  const setOpen = (open) => {
    const shouldOpen = Boolean(open) && isMobile();

    document.body.classList.toggle("sidebar-open", shouldOpen);

    document.body.style.overflow = shouldOpen ? "hidden" : "";

    toggle.setAttribute("aria-expanded", String(shouldOpen));

    toggle.setAttribute(
      "aria-label",
      shouldOpen ? "Close admin navigation" : "Open admin navigation",
    );

    backdrop.hidden = !shouldOpen;
  };

  toggle.addEventListener("click", () => {
    const currentlyOpen = toggle.getAttribute("aria-expanded") === "true";

    setOpen(!currentlyOpen);
  });

  backdrop.addEventListener("click", () => {
    setOpen(false);
  });

  sidebar.addEventListener("click", (event) => {
    const link = event.target.closest("a");

    if (link) {
      setOpen(false);
    }
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
      setOpen(false);
    }
  });

  window.addEventListener("resize", () => {
    if (!isMobile()) {
      setOpen(false);
    }
  });

  // Initial state.
  setOpen(false);
})();

/* ============================================================
   MERGED: Isla_Motion.js — scroll choreography and micro-interactions
   ============================================================ */
/* Isla De Amor — scroll choreography and micro-interactions */
(() => {
  "use strict";
  if (window.__idaMotionReady) return;
  window.__idaMotionReady = true;
  const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  // Electric logo glow: activate only while the original logo is in view.
  // CSS provides the animation; this observer pauses off-screen logos and
  // respects reduced-motion and tab visibility without touching navigation.
  const electricLogos = [
    ...document.querySelectorAll(
      "[data-electric-logo], [data-electric-logo-lockup], [data-electric-logo-text]",
    ),
  ];
  if (electricLogos.length && !reduced) {
    const setLogoMotion = (element, active) => {
      element.classList.toggle(
        "ida-electric-ready",
        active && !document.hidden,
      );
    };
    if ("IntersectionObserver" in window) {
      const logoObserver = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) =>
            setLogoMotion(entry.target, entry.isIntersecting),
          );
        },
        { threshold: 0.08 },
      );
      electricLogos.forEach((element) => logoObserver.observe(element));
      document.addEventListener(
        "visibilitychange",
        () => {
          if (document.hidden) {
            electricLogos.forEach((element) =>
              element.classList.remove("ida-electric-ready"),
            );
            return;
          }
          electricLogos.forEach((element) => {
            const rect = element.getBoundingClientRect();
            setLogoMotion(
              element,
              rect.bottom > 0 && rect.top < window.innerHeight,
            );
          });
        },
        { passive: true },
      );
    } else {
      electricLogos.forEach((element) => setLogoMotion(element, true));
    }
  }

  const progress = document.createElement("div");
  progress.className = "ida-scroll-progress";
  progress.setAttribute("aria-hidden", "true");
  document.body.appendChild(progress);

  const updateProgress = () => {
    const max = document.documentElement.scrollHeight - window.innerHeight;
    const ratio = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
    progress.style.width = `${ratio * 100}%`;
  };
  window.addEventListener("scroll", updateProgress, { passive: true });
  window.addEventListener("resize", updateProgress, { passive: true });
  updateProgress();

  const revealSelectors = [
    "main > section",
    ".service-section",
    ".section-heading",
    ".card",
    ".package-card",
    ".stat-card",
    ".extra-service-card",
    ".benefit-item",
    ".contact-grid > *",
    ".contact-intro",
    ".map-section",
    ".contact-cta",
    ".footer-container > *",
    ".details-card",
    ".details-hero .hero-content",
    ".admin-card",
    ".dashboard-card",
    ".message-card",
    ".service-item",
    ".booking-card",
    ".gallery-item",
    ".table-responsive",
    ".page-header",
  ].join(",");
  const candidates = [...document.querySelectorAll(revealSelectors)].filter(
    (el) =>
      !el.closest(".ida-no-reveal") && !el.classList.contains("ida-reveal"),
  );
  candidates.forEach((el, i) => {
    el.classList.add("ida-reveal");
    if (
      el.matches(
        ".contact-grid > :first-child, .footer-container > :nth-child(odd)",
      )
    )
      el.classList.add("ida-reveal-left");
    else if (
      el.matches(
        ".contact-grid > :last-child, .footer-container > :nth-child(even)",
      )
    )
      el.classList.add("ida-reveal-right");
    else if (el.matches(".card, .package-card, .stat-card, .admin-card"))
      el.classList.add("ida-reveal-scale");
    el.style.setProperty("--ida-reveal-delay", `${Math.min(i % 5, 4) * 65}ms`);
  });

  if (reduced || !("IntersectionObserver" in window)) {
    candidates.forEach((el) => el.classList.add("ida-visible"));
  } else {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add("ida-visible");
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.12, rootMargin: "0px 0px -45px 0px" },
    );
    candidates.forEach((el) => observer.observe(el));
  }

  // Reveal content inserted later by filters, search, or admin-side rendering.
  if ("MutationObserver" in window && !reduced) {
    const liveObserver = new MutationObserver((records) => {
      records.forEach((record) =>
        record.addedNodes.forEach((node) => {
          if (!(node instanceof HTMLElement)) return;
          const targets = [];
          if (node.matches?.(revealSelectors)) targets.push(node);
          targets.push(...(node.querySelectorAll?.(revealSelectors) || []));
          targets.forEach((el) => {
            if (el.classList.contains("ida-reveal")) return;
            el.classList.add("ida-reveal");
            el.style.setProperty("--ida-reveal-delay", "0ms");
            requestAnimationFrame(() => el.classList.add("ida-visible"));
          });
        }),
      );
    });
    liveObserver.observe(document.body, { childList: true, subtree: true });
  }

  document.querySelectorAll('a[href^="#"]').forEach((link) => {
    link.addEventListener("click", (event) => {
      const id = link.getAttribute("href");
      if (!id || id === "#") return;
      const target = document.querySelector(id);
      if (!target) return;
      event.preventDefault();
      target.scrollIntoView({
        behavior: reduced ? "auto" : "smooth",
        block: "start",
      });
      if (history.replaceState) history.replaceState(null, "", id);
    });
  });

  document.querySelectorAll(".back-to-top, #backToTop").forEach((button) => {
    button.addEventListener("click", () =>
      window.scrollTo({ top: 0, behavior: reduced ? "auto" : "smooth" }),
    );
  });
})();
/* Isla De Amor — smooth theme switch motion. Kept inside existing page JS. */
(function () {
  if (window.__idaSmoothThemeMotionInstalled) return;
  window.__idaSmoothThemeMotionInstalled = true;
  var timer = 0;
  document.addEventListener(
    "click",
    function (event) {
      var toggle =
        event.target &&
        event.target.closest &&
        event.target.closest(
          "#themeToggle, #pageThemeToggle, #guestThemeToggle, .theme-toggle, [data-theme-toggle]",
        );
      if (!toggle) return;
      if (
        window.matchMedia &&
        window.matchMedia("(prefers-reduced-motion: reduce)").matches
      )
        return;
      document.body.classList.add("theme-transitioning");
      if (timer) window.clearTimeout(timer);
      timer = window.setTimeout(function () {
        document.body.classList.remove("theme-transitioning");
        timer = 0;
      }, 760);
    },
    true,
  );
  window.addEventListener("storage", function (event) {
    if (event.key !== "islaTheme" && event.key !== "adminTheme") return;
    if (
      window.matchMedia &&
      window.matchMedia("(prefers-reduced-motion: reduce)").matches
    )
      return;
    document.body.classList.add("theme-transitioning");
    if (timer) window.clearTimeout(timer);
    timer = window.setTimeout(function () {
      document.body.classList.remove("theme-transitioning");
      timer = 0;
    }, 760);
  });
})();

/* Shared admin theme controller + animated ocean topography for every admin page.
   One delegated click handler prevents pages from toggling the theme twice. */
(function () {
  "use strict";
  if (window.__islaAdminSharedVisuals) return;
  window.__islaAdminSharedVisuals = true;
  const body = document.body,
    key = "adminTheme";
  const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  function getButton() {
    return document.querySelector(
      ".admin-page-header .theme-toggle, .logout-theme-toggle",
    );
  }
  function applyTheme() {
    const dark = localStorage.getItem(key) === "dark";
    body.classList.toggle("dark-mode", dark);
    body.classList.toggle("light-mode", !dark);
    const btn = getButton();
    if (btn) {
      btn.innerHTML =
        '<i class="fa-solid ' +
        (dark ? "fa-sun" : "fa-moon") +
        '" aria-hidden="true"></i><span>' +
        (dark ? "Light mode" : "Dark mode") +
        "</span>";
      btn.setAttribute("aria-pressed", String(dark));
      btn.setAttribute(
        "title",
        dark ? "Switch to light mode" : "Switch to dark mode",
      );
    }
  }
  function ensureToggle() {
    const header = document.querySelector(".admin-page-header");
    if (!header) return;
    const existing = header.querySelectorAll(".theme-toggle");
    existing.forEach((btn, index) => {
      if (index > 0) btn.remove();
    });
    if (header.querySelector(".theme-toggle")) return;
    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "theme-toggle";
    btn.setAttribute("aria-label", "Toggle light and dark mode");
    header.appendChild(btn);
  }
  ensureToggle();
  applyTheme();
  document.addEventListener("click", function (event) {
    const btn = event.target.closest(
      ".admin-page-header .theme-toggle, .logout-theme-toggle",
    );
    if (!btn) return;
    localStorage.setItem(
      key,
      body.classList.contains("dark-mode") ? "light" : "dark",
    );
    applyTheme();
    window.dispatchEvent(new Event("admin:themechange"));
  });
  window.addEventListener("storage", (event) => {
    if (event.key === key) applyTheme();
  });
  window.addEventListener("admin:themechange", applyTheme);
  const canvas = document.createElement("canvas");
  canvas.className = "admin-topography-bg";
  canvas.setAttribute("aria-hidden", "true");
  canvas.id = "admin-topography-bg";
  body.prepend(canvas);
  const ctx = canvas.getContext("2d", { alpha: true });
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
    canvas.style.width = w + "px";
    canvas.style.height = h + "px";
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
    t += reduced ? 0 : 0.006;
    ctx.clearRect(0, 0, w, h);
    const dark = body.classList.contains("dark-mode");
    const line = dark ? "101,184,203" : "199,166,120",
      accent = dark ? "101,184,203" : "184,92,120";
    const spacing = Math.max(32, Math.min(46, w / 28));
    for (let k = -5; k < Math.ceil(h / spacing) + 6; k++) {
      ctx.beginPath();
      for (let x = -20; x <= w + 20; x += 8) {
        const y =
          k * spacing +
          Math.sin(x * 0.006 + t * 1.7 + k * 0.45) * 22 +
          Math.cos(x * 0.003 - t + k * 0.2) * 13;
        if (x === -20) ctx.moveTo(x, y);
        else ctx.lineTo(x, y);
      }
      ctx.strokeStyle =
        "rgba(" +
        (k % 4 === 0 ? accent : line) +
        "," +
        (dark ? 0.2 : 0.17) +
        ")";
      ctx.lineWidth = k % 4 === 0 ? 1.2 : 0.8;
      ctx.stroke();
    }
    if (!reduced) raf = requestAnimationFrame(draw);
  }
  function wake() {
    if (!raf && visible) raf = requestAnimationFrame(draw);
  }
  resize();
  wake();
  window.addEventListener(
    "resize",
    () => {
      resize();
      wake();
    },
    { passive: true },
  );
  window.addEventListener("admin:themechange", () => {
    if (!reduced) {
      t += 0.2;
      wake();
    }
  });
  window.addEventListener("storage", (e) => {
    if (e.key === key) wake();
  });
  document.addEventListener("visibilitychange", () => {
    visible = !document.hidden;
    if (visible) wake();
    else if (raf) {
      cancelAnimationFrame(raf);
      raf = 0;
    }
  });
})();
