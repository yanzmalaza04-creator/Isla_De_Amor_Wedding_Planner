/* Shared in-page notices and dialogs. */
(function () {
  "use strict";
  if (window.IslaUI) return;
  const queue = [];
  let visible = 0;
  let placementTimer = null;
  let dialogQueue = Promise.resolve();

  function positionNotices(region) {
    let bottom = 16;
    const own = region.getBoundingClientRect();
    const others = [
      ...document.querySelectorAll(
        ".ida-notif-toast.show, .ida-notif-toast.is-visible, .ida-global-toast.visible",
      ),
    ]
      .map((other) => other.getBoundingClientRect())
      .filter(
        (rect) =>
          rect.width &&
          rect.height &&
          rect.left < own.right &&
          rect.right > own.left,
      )
      .sort((a, b) => b.bottom - a.bottom);
    others.forEach((rect) => {
      const noticeBottom = window.innerHeight - bottom;
      if (rect.bottom > noticeBottom - own.height && rect.top < noticeBottom)
        bottom = window.innerHeight - rect.top + 12;
    });
    region.style.bottom =
      Math.min(bottom, Math.max(16, window.innerHeight - own.height - 16)) +
      "px";
  }

  function renderNotices() {
    if (!document.body) return;
    let region = document.querySelector(".ida-ui-notices");
    if (!region) {
      region = document.createElement("div");
      region.className = "ida-ui-notices";
      region.setAttribute("aria-live", "polite");
      region.setAttribute("aria-relevant", "additions");
      document.body.appendChild(region);
    }
    positionNotices(region);
    if (visible && !placementTimer)
      placementTimer = window.setInterval(() => positionNotices(region), 250);
    while (visible < 4 && queue.length) {
      const item = queue.shift();
      const notice = document.createElement("div");
      notice.className = "ida-ui-notice";
      notice.dataset.type = item.type;
      notice.setAttribute("role", item.type === "error" ? "alert" : "status");
      const title = document.createElement("strong");
      title.textContent =
        {
          success: "Success",
          error: "Please check",
          warning: "Attention",
          info: "Notice",
        }[item.type] || "Notice";
      const text = document.createElement("span");
      text.textContent = item.message;
      const close = document.createElement("button");
      close.type = "button";
      close.className = "ida-ui-notice-close";
      close.setAttribute("aria-label", "Dismiss notification");
      close.textContent = "Ã—";
      notice.append(title, text, close);
      region.appendChild(notice);
      visible++;
      if (!placementTimer)
        placementTimer = window.setInterval(() => positionNotices(region), 250);
      let closed = false;
      const dismiss = () => {
        if (closed) return;
        closed = true;
        notice.remove();
        visible--;
        if (!visible && !queue.length && placementTimer) {
          window.clearInterval(placementTimer);
          placementTimer = null;
        }
        renderNotices();
      };
      close.addEventListener("click", dismiss);
      if (item.type !== "error" && item.type !== "warning")
        window.setTimeout(dismiss, 7000);
    }
  }
  function notice(message, type) {
    const text = String(message ?? "");
    const inferred =
      /\b(error|failed|failure|invalid|unable|cannot|required|could not|please (?:enter|choose|select|use|log in|sign in))\b/i.test(
        text,
      )
        ? "error"
        : /\b(success|successfully|saved|updated|created|completed)\b/i.test(
              text,
            )
          ? "success"
          : "info";
    queue.push({ message: text, type: type || inferred });
    if (document.body) renderNotices();
    else
      document.addEventListener("DOMContentLoaded", renderNotices, {
        once: true,
      });
  }
  function redirect(url, message, type) {
    try {
      sessionStorage.setItem(
        "islaNextNotice",
        JSON.stringify({ message: String(message), type: type || "info" }),
      );
      window.location.href = url;
    } catch (error) {
      notice(message, type);
      window.setTimeout(() => {
        window.location.href = url;
      }, 2500);
    }
  }
  document.addEventListener("DOMContentLoaded", () => {
    try {
      const saved = sessionStorage.getItem("islaNextNotice");
      if (saved) {
        sessionStorage.removeItem("islaNextNotice");
        const item = JSON.parse(saved);
        notice(item.message, item.type);
      }
    } catch (error) {
      /* Storage is optional. */
    }
  });

  function dialog(message, value, options) {
    options = options || {};
    const task = () =>
      new Promise((resolve) => {
        const previous = document.activeElement;
        const box = document.createElement("dialog");
        box.className = "ida-ui-dialog";
        box.setAttribute("aria-labelledby", "ida-ui-dialog-title");
        box.setAttribute("aria-describedby", "ida-ui-dialog-message");
        box.innerHTML =
          '<form><h2 id="ida-ui-dialog-title"></h2><p id="ida-ui-dialog-message" class="ida-ui-dialog-message"></p><label class="ida-ui-dialog-label" hidden><span></span></label><div class="ida-ui-dialog-actions"><button type="button" class="ida-ui-dialog-cancel"></button><button type="submit" class="ida-ui-dialog-confirm"></button></div></form>';
        const form = box.querySelector("form");
        const isInput = options.input === true;
        box.querySelector("h2").textContent =
          options.title || (isInput ? "Enter details" : "Please confirm");
        box.querySelector(".ida-ui-dialog-message").textContent = String(
          message ?? "",
        );
        box.querySelector(".ida-ui-dialog-cancel").textContent =
          options.cancelLabel || (isInput ? "Cancel" : "No");
        box.querySelector(".ida-ui-dialog-confirm").textContent =
          options.confirmLabel || (isInput ? "Save" : "Yes");
        let field = null;
        if (isInput) {
          const label = box.querySelector(".ida-ui-dialog-label");
          label.hidden = false;
          label.querySelector("span").textContent =
            options.label || "Your response";
          field = document.createElement(
            options.multiline ? "textarea" : "input",
          );
          if (!options.multiline) field.type = options.type || "text";
          field.value = String(value ?? "");
          field.readOnly = Boolean(options.readOnly);
          field.autocomplete = options.type === "password" ? "off" : "on";
          label.appendChild(field);
        }
        document.body.appendChild(box);
        box.addEventListener(
          "close",
          () => {
            const answer =
              box.returnValue === "accept"
                ? field
                  ? field.value
                  : true
                : isInput
                  ? null
                  : false;
            box.remove();
            if (
              previous &&
              typeof previous.focus === "function" &&
              previous.isConnected
            )
              previous.focus();
            resolve(answer);
          },
          { once: true },
        );
        box
          .querySelector(".ida-ui-dialog-cancel")
          .addEventListener("click", () => box.close("cancel"));
        form.addEventListener("submit", (event) => {
          event.preventDefault();
          box.close("accept");
        });
        box.showModal();
        if (field) {
          field.focus();
          if (options.select) field.select();
        } else box.querySelector(".ida-ui-dialog-cancel").focus();
      });
    const result = dialogQueue.then(task, task);
    dialogQueue = result.catch(() => {});
    return result;
  }
  window.IslaUI = {
    notice,
    redirect,
    confirm: (message, options) => dialog(message, "", options),
    input: (message, value, options) =>
      dialog(message, value, Object.assign({}, options, { input: true })),
  };
})();

(function () {
  "use strict";
  if (window.IslaDeleteConfirm) return;

  let modal = null;
  let resolver = null;
  let busy = false;
  let runBusy = false;
  let closing = false;
  let returnFocus = null;
  let inertedElements = [];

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
    node._hideTimer = window.setTimeout(
      () => node.classList.remove("visible"),
      3600,
    );
  }

  function ensure() {
    if (modal) return;
    modal = document.createElement("div");
    modal.className = "ida-delete-overlay";
    modal.hidden = true;
    modal.innerHTML =
      '<section class="ida-delete-modal" role="dialog" aria-modal="true" aria-labelledby="ida-delete-title"><div class="ida-delete-icon"><span aria-hidden="true">âŒ«</span></div><h2 id="ida-delete-title">Delete Confirmation?</h2><p class="ida-delete-description"></p><div class="ida-delete-typed-wrap" hidden><label for="ida-delete-word">Type <strong class="ida-delete-required-word"></strong> to confirm</label><input id="ida-delete-word" type="text" autocomplete="off" spellcheck="false"><small class="ida-delete-validation">Enter the exact confirmation word.</small></div><div class="ida-delete-actions"><button type="button" class="ida-delete-cancel">Keep / Cancel</button><button type="button" class="ida-delete-confirm" disabled><span class="ida-delete-btn-text">Confirm Delete</span><span class="ida-delete-spinner" hidden></span></button></div></section>';
    document.body.appendChild(modal);

    const input = modal.querySelector("#ida-delete-word");
    const confirmButton = modal.querySelector(".ida-delete-confirm");
    input.addEventListener("input", () => {
      const word = modal.dataset.required || "";
      const valid = input.value.trim() === word;
      confirmButton.disabled = !valid || busy;
      modal.querySelector(".ida-delete-validation").textContent = valid
        ? "Confirmation word accepted."
        : "The word must match exactly (case-sensitive).";
    });
    modal
      .querySelector(".ida-delete-cancel")
      .addEventListener("click", () => close(false));
    modal.addEventListener("click", (event) => {
      if (event.target === modal && !busy) close(false);
    });
    modal.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && !busy) {
        close(false);
        return;
      }
      if (event.key !== "Tab") return;
      const dialog = modal.querySelector(".ida-delete-modal");
      const focusable = [
        ...modal.querySelectorAll(
          'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
        ),
      ].filter((element) => !element.closest("[hidden]") && element.getClientRects().length);
      if (!focusable.length) {
        event.preventDefault();
        dialog.focus();
        return;
      }
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    });
    modal.querySelector(".ida-delete-modal").tabIndex = -1;
    confirmButton.addEventListener("click", () => {
      if (busy) return;
      const word = modal.dataset.required || "";
      if (word && input.value.trim() !== word) return;
      modal.querySelector(".ida-delete-modal").focus();
      busy = true;
      confirmButton.disabled = true;
      modal.querySelector(".ida-delete-cancel").disabled = true;
      modal.querySelector(".ida-delete-btn-text").textContent = "Processingâ€¦";
      modal.querySelector(".ida-delete-spinner").hidden = false;
      if (modal.dataset.keepOpen === "1") {
        const done = resolver;
        resolver = null;
        if (done) done(true);
        return;
      }
      close(true);
    });
  }

  function close(value, fallbackFocus = null) {
    if (!modal || closing) return;
    closing = true;
    const done = resolver;
    resolver = null;
    const focusTarget = returnFocus;
    returnFocus = null;
    busy = false;
    modal.classList.remove("is-open");
    modal.querySelector(".ida-delete-confirm").disabled = true;
    modal.querySelector(".ida-delete-cancel").disabled = false;
    modal.querySelector(".ida-delete-spinner").hidden = true;
    modal.querySelector(".ida-delete-btn-text").textContent =
      modal.dataset.confirmLabel || "Confirm Delete";
    modal.querySelector("#ida-delete-word").value = "";
    window.setTimeout(() => {
      modal.hidden = true;
      document.body.classList.remove("ida-delete-modal-open");
      inertedElements.forEach((element) => {
        element.inert = false;
      });
      inertedElements = [];
      closing = false;
      if (done) done(value);
      if (focusTarget && focusTarget.isConnected && !focusTarget.disabled)
        focusTarget.focus();
      else if (
        fallbackFocus &&
        fallbackFocus.isConnected &&
        !fallbackFocus.disabled
      )
        fallbackFocus.focus();
    }, 180);
  }

  function confirm(options) {
    options = options || {};
    ensure();
    if (resolver || runBusy || closing) return Promise.resolve(false);

    returnFocus = document.activeElement;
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
      options.icon || '<span aria-hidden="true">âŒ«</span>';
    modal.querySelector(".ida-delete-confirm").className =
      "ida-delete-confirm " + (options.dangerClass || "");
    modal.querySelector(".ida-delete-cancel").hidden = Boolean(
      options.singleAction,
    );
    modal.querySelector(".ida-delete-btn-text").textContent =
      options.confirmLabel || "Confirm Delete";
    modal.querySelector(".ida-delete-typed-wrap").hidden = !word;
    modal.querySelector(".ida-delete-required-word").textContent = word;
    modal.querySelector("#ida-delete-word").value = "";
    modal.querySelector(".ida-delete-validation").textContent = word
      ? "Enter the exact confirmation word."
      : "";
    modal.querySelector(".ida-delete-confirm").disabled = Boolean(word);
    inertedElements = [...document.body.children].filter(
      (element) => element !== modal && !element.inert,
    );
    inertedElements.forEach((element) => {
      element.inert = true;
    });
    modal.hidden = false;
    document.body.classList.add("ida-delete-modal-open");
    window.requestAnimationFrame(() => {
      modal.classList.add("is-open");
      if (word) modal.querySelector("#ida-delete-word").focus();
      else if (options.singleAction)
        modal.querySelector(".ida-delete-confirm").focus();
      else modal.querySelector(".ida-delete-cancel").focus();
    });
    return new Promise((resolve) => {
      resolver = resolve;
    });
  }

  function chooseScope(options) {
    options = options || {};
    const overlay = document.createElement("div");
    overlay.className = "ida-delete-overlay";
    overlay.innerHTML =
      '<section class="ida-delete-modal" role="dialog" aria-modal="true" aria-labelledby="ida-restore-title"><div class="ida-delete-icon"><span aria-hidden="true">â†¶</span></div><h2 id="ida-restore-title"></h2><p class="ida-delete-description"></p><div class="ida-delete-scope-wrap"><label for="ida-restore-scope">Restore scope</label><select id="ida-restore-scope"><option value="database">Database</option><option value="files">Uploaded files</option><option value="full">Full backup</option></select></div><div class="ida-delete-actions"><button type="button" class="ida-delete-cancel">Keep / Cancel</button><button type="button" class="ida-delete-confirm">Choose Scope</button></div></section>';
    const title = overlay.querySelector("#ida-restore-title");
    const description = overlay.querySelector(".ida-delete-description");
    const select = overlay.querySelector("#ida-restore-scope");
    const cancel = overlay.querySelector(".ida-delete-cancel");
    const accept = overlay.querySelector(".ida-delete-confirm");
    title.textContent = options.title || "Restore Backup?";
    description.textContent =
      options.description || "Choose what to restore from this backup.";
    document.body.appendChild(overlay);
    document.body.classList.add("ida-delete-modal-open");
    window.requestAnimationFrame(() => {
      overlay.classList.add("is-open");
      select.focus();
    });
    return new Promise((resolve) => {
      let settled = false;
      const finish = (value) => {
        if (settled) return;
        settled = true;
        overlay.classList.remove("is-open");
        window.setTimeout(() => {
          overlay.remove();
          document.body.classList.remove("ida-delete-modal-open");
          resolve(value);
        }, 180);
      };
      cancel.addEventListener("click", () => finish(null));
      accept.addEventListener("click", () => finish(select.value));
      overlay.addEventListener("click", (event) => {
        if (event.target === overlay) finish(null);
      });
      overlay.addEventListener("keydown", (event) => {
        if (event.key === "Escape") finish(null);
      });
    });
  }

  async function run(options, action) {
    if (runBusy) return false;
    if (!(await confirm(Object.assign({}, options, { keepOpen: true }))))
      return false;
    runBusy = true;
    try {
      const result = await action();
      const stableFocus = [
        document.querySelector("#backupRefresh"),
        document.querySelector(".ida-notif-bell"),
        document.querySelector("a[href='Home_admin.php']"),
      ].find(
        (element) =>
          element &&
          element.isConnected &&
          !element.disabled &&
          element.getClientRects().length > 0 &&
          window.getComputedStyle(element).visibility !== "hidden",
      );
      close(true, stableFocus);
      return result;
    } catch (error) {
      close(false);
      toast(
        error && error.message ? error.message : "The action failed.",
        "error",
      );
      throw error;
    } finally {
      runBusy = false;
    }
  }

  window.IslaDeleteConfirm = {
    confirm,
    chooseScope,
    run,
    success: (message) => toast(message, "success"),
    error: (message) => toast(message, "error"),
  };
})();
