(function () {
  "use strict";
  if (window.IslaDeleteConfirm) return;

  let modal = null;
  let resolver = null;
  let busy = false;
  let runBusy = false;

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
      '<section class="ida-delete-modal" role="dialog" aria-modal="true" aria-labelledby="ida-delete-title"><div class="ida-delete-icon"><span aria-hidden="true">⌫</span></div><h2 id="ida-delete-title">Delete Confirmation?</h2><p class="ida-delete-description"></p><div class="ida-delete-typed-wrap" hidden><label for="ida-delete-word">Type <strong class="ida-delete-required-word"></strong> to confirm</label><input id="ida-delete-word" type="text" autocomplete="off" spellcheck="false"><small class="ida-delete-validation">Enter the exact confirmation word.</small></div><div class="ida-delete-actions"><button type="button" class="ida-delete-cancel">Keep / Cancel</button><button type="button" class="ida-delete-confirm" disabled><span class="ida-delete-btn-text">Confirm Delete</span><span class="ida-delete-spinner" hidden></span></button></div></section>';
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
      if (event.key === "Escape" && !busy) close(false);
    });
    confirmButton.addEventListener("click", () => {
      if (busy) return;
      const word = modal.dataset.required || "";
      if (word && input.value.trim() !== word) return;
      busy = true;
      confirmButton.disabled = true;
      modal.querySelector(".ida-delete-cancel").disabled = true;
      modal.querySelector(".ida-delete-btn-text").textContent = "Processing…";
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
    window.setTimeout(() => {
      modal.hidden = true;
      document.body.classList.remove("ida-delete-modal-open");
      if (done) done(value);
    }, 180);
  }

  function confirm(options) {
    options = options || {};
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
    modal.querySelector(".ida-delete-cancel").hidden = Boolean(options.singleAction);
    modal.querySelector(".ida-delete-btn-text").textContent =
      options.confirmLabel || "Confirm Delete";
    modal.querySelector(".ida-delete-typed-wrap").hidden = !word;
    modal.querySelector(".ida-delete-required-word").textContent = word;
    modal.querySelector("#ida-delete-word").value = "";
    modal.querySelector(".ida-delete-validation").textContent = word
      ? "Enter the exact confirmation word."
      : "";
    modal.querySelector(".ida-delete-confirm").disabled = Boolean(word);
    modal.hidden = false;
    document.body.classList.add("ida-delete-modal-open");
    window.requestAnimationFrame(() => {
      modal.classList.add("is-open");
      if (word) modal.querySelector("#ida-delete-word").focus();
      else if (options.singleAction) modal.querySelector(".ida-delete-confirm").focus();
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
    overlay.innerHTML = '<section class="ida-delete-modal" role="dialog" aria-modal="true" aria-labelledby="ida-restore-title"><div class="ida-delete-icon"><span aria-hidden="true">↶</span></div><h2 id="ida-restore-title"></h2><p class="ida-delete-description"></p><div class="ida-delete-scope-wrap"><label for="ida-restore-scope">Restore scope</label><select id="ida-restore-scope"><option value="database">Database</option><option value="files">Uploaded files</option><option value="full">Full backup</option></select></div><div class="ida-delete-actions"><button type="button" class="ida-delete-cancel">Keep / Cancel</button><button type="button" class="ida-delete-confirm">Choose Scope</button></div></section>';
    const title = overlay.querySelector("#ida-restore-title");
    const description = overlay.querySelector(".ida-delete-description");
    const select = overlay.querySelector("#ida-restore-scope");
    const cancel = overlay.querySelector(".ida-delete-cancel");
    const accept = overlay.querySelector(".ida-delete-confirm");
    title.textContent = options.title || "Restore Backup?";
    description.textContent = options.description || "Choose what to restore from this backup.";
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
      close(true);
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
