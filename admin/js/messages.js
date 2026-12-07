/* =========================================================
   SHARED ADMIN SHELL
   Theme, profile preferences, sidebar and message badge
========================================================= */

$(function () {
  const $body = $("body");

  function profile() {
    try {
      return JSON.parse(localStorage.getItem("adminProfile") || "{}");
    } catch (error) {
      return {};
    }
  }

  function paintProfile() {
    const p = profile();

    const name = p.name || localStorage.getItem("adminName") || "Administrator";

    const email =
      p.email || localStorage.getItem("adminEmail") || "admin@isla-de-amor.com";

    const initial = (name.match(/[A-Za-z0-9]/) || ["A"])[0].toUpperCase();

    $(".admin-profile-name").text(name);
    $(".admin-profile-email").text(email);
    $(".admin-avatar").text(initial);
  }

  // Theme state and the single toggle are managed in this page script.
  paintProfile();

  $(".sidebar-menu a").each(function () {
    const href = $(this).attr("href");

    if (
      href &&
      href === decodeURIComponent(location.pathname.split("/").pop())
    ) {
      $(this).addClass("active");
    }
  });

  $(window).on("admin:profilechange storage", function (event) {
    const key = event.originalEvent?.key;
    if (
      event.type === "admin:profilechange" ||
      ["adminProfile", "adminName", "adminEmail"].includes(key)
    )
      paintProfile();
  });

  $(document).on("click", ".details-btn", function () {
    const $row = $(this).closest("tr").next(".details-row");

    $row.toggle();

    $(this).attr("aria-expanded", String($row.is(":visible")));
  });
});

/* =========================================================
   CUSTOMER MESSAGES
   MySQL-backed inbox through api/contact.php
========================================================= */

$(function () {
  const API_URL = new URL(
    "../../api/contact.php",
    window.location.href,
  ).toString();

  let threads = [];
  let messages = [];
  let selectedThread = null;
  let folder = "inbox";
  let loading = false;

  const csrfToken = $('meta[name="csrf-token"]').attr("content") || "";

  function escapeText(value) {
    return String(value ?? "");
  }

  function request(action, data = {}, method = "POST") {
    const options = {
      url: API_URL,
      method,
      dataType: "json",
      credentials: "same-origin",
    };

    if (method === "GET") {
      options.data = {
        action,
        ...data,
      };
    } else {
      options.contentType = "application/json; charset=utf-8";

      options.headers = {
        "X-CSRF-TOKEN": csrfToken,
      };

      options.data = JSON.stringify({
        action,
        ...data,
      });
    }

    return $.ajax(options);
  }

  function showError(error, fallback) {
    const message =
      error?.responseJSON?.error || fallback || "Something went wrong.";

    window.IslaUI.notice(message);
  }

  function formatTime(value) {
    if (!value) {
      return "Time unavailable";
    }

    const date = new Date(String(value).replace(" ", "T"));

    if (Number.isNaN(date.getTime())) {
      return "Time unavailable";
    }

    return new Intl.DateTimeFormat(undefined, {
      month: "short",
      day: "numeric",
      year: "numeric",
      hour: "numeric",
      minute: "2-digit",
    }).format(date);
  }

  function getInitial(name) {
    return (String(name || "Customer").match(/[A-Za-z0-9]/) || [
      "?",
    ])[0].toUpperCase();
  }

  function getName(customer) {
    return customer.customer_name || "Customer";
  }

  function paintAvatar($avatar, customer) {
    const name = getName(customer);
    const image = customer.profile_image || "";

    $avatar.empty();

    if (
      image &&
      /^(https?:\/\/|data:image\/(png|jpeg|webp|gif);base64,)/i.test(image)
    ) {
      $("<img>")
        .attr("src", image)
        .attr("alt", name + " profile photo")
        .appendTo($avatar);
    } else {
      $avatar.text(getInitial(name));
    }
  }

  function renderProfile(customer) {
    const name = getName(customer);
    const email = customer.customer_email || "";
    const phone = customer.customer_phone || "";

    $(".customer-profile-details h3").text(name);

    $(".customer-profile-email").text(email || "Customer conversation");

    $(".customer-profile-phone")
      .text(phone ? "Phone: " + phone : "")
      .toggle(Boolean(phone));

    paintAvatar($(".customer-profile-avatar"), customer);
  }

  function refreshBadge() {
    const count = threads.reduce((total, thread) => {
      if (thread.status === "archived") {
        return total;
      }

      return total + Number(thread.unread_count || 0);
    }, 0);

    $(".message-badge")
      .text(count)
      .toggle(count > 0);
  }

  function loadThreads(keepSelection = true) {
    if (loading) {
      return;
    }

    loading = true;

    return request("list_threads", {}, "GET")
      .done(function (response) {
        if (!response.success) {
          window.IslaUI.notice(response.error || "Unable to load inbox.");
          return;
        }

        threads = Array.isArray(response.threads) ? response.threads : [];

        refreshBadge();

        const visible = getVisibleThreads();

        if (
          !keepSelection ||
          !visible.some(
            (thread) => Number(thread.id) === Number(selectedThread),
          )
        ) {
          selectedThread = visible.length ? Number(visible[0].id) : null;
        }

        renderThreads();

        if (selectedThread) {
          loadMessages(selectedThread, true);
        } else {
          renderEmptyConversation();
        }
      })
      .fail(function (error) {
        showError(error, "Unable to load customer conversations.");
      })
      .always(function () {
        loading = false;
      });
  }

  function getVisibleThreads() {
    return threads.filter((thread) => {
      return folder === "archive"
        ? thread.status === "archived"
        : thread.status !== "archived";
    });
  }

  function renderThreads() {
    const $panel = $(".contacts-panel").empty();

    const $header = $('<div class="contacts-header">');

    $("<h2>").text("Customer Inbox").appendTo($header);

    $("<input>")
      .attr({
        type: "search",
        id: "messageSearch",
        placeholder: "Search inbox",
        "aria-label": "Search customer conversations",
      })
      .addClass("form-control mt-2")
      .appendTo($header);

    $panel.append($header);

    const $folders = $(
      '<div class="message-folder-tabs" role="tablist" aria-label="Message folders">',
    );

    $('<button type="button" class="message-folder-tab">')
      .toggleClass("active", folder === "inbox")
      .attr("data-folder", "inbox")
      .html('<i class="fa-solid fa-inbox"></i> Inbox')
      .appendTo($folders);

    $('<button type="button" class="message-folder-tab">')
      .toggleClass("active", folder === "archive")
      .attr("data-folder", "archive")
      .html('<i class="fa-solid fa-box-archive"></i> Archived')
      .appendTo($folders);

    $panel.append($folders);

    const visible = getVisibleThreads();

    if (!visible.length) {
      $('<div class="message-empty-state">')
        .text(
          folder === "archive"
            ? "No archived conversations."
            : "No customer messages yet. Inquiries from the customer Contact page will appear here.",
        )
        .appendTo($panel);
    }

    visible.forEach((thread) => {
      const customer = {
        customer_name: thread.customer_name,
        customer_email: thread.customer_email,
        customer_phone: thread.customer_phone,
        profile_image: thread.profile_image,
      };

      const $row = $('<div class="contact-row">');

      const $contact = $(
        '<button type="button" class="contact w-100 text-start">',
      )
        .toggleClass("active", Number(thread.id) === Number(selectedThread))
        .attr("data-thread", thread.id);

      const $avatar = $('<div class="avatar">');

      paintAvatar($avatar, customer);

      const $info = $('<div class="contact-info">');

      $("<h4>").text(getName(customer)).appendTo($info);

      $("<p>")
        .text(thread.display_latest_message || thread.latest_message || "No messages")
        .appendTo($info);

      $contact.append($avatar, $info);

      const unread = Number(thread.unread_count || 0);

      if (unread > 0) {
        $('<span class="unread-count">').text(unread).appendTo($contact);
      }

      const $actions = $('<div class="contact-actions">');

      $('<button type="button" class="thread-archive">')
        .attr({
          "data-thread": thread.id,
          "aria-label":
            folder === "archive"
              ? "Restore conversation"
              : "Archive conversation",
          title: folder === "archive" ? "Restore" : "Archive",
        })
        .html(
          folder === "archive"
            ? '<i class="fa-solid fa-box-open"></i>'
            : '<i class="fa-solid fa-box-archive"></i>',
        )
        .appendTo($actions);

      $('<button type="button" class="thread-delete">')
        .attr({
          "data-thread": thread.id,
          "aria-label": "Delete conversation",
          title: "Delete conversation",
        })
        .html('<i class="fa-solid fa-trash"></i>')
        .appendTo($actions);

      $row.append($contact, $actions);

      $panel.append($row);
    });

    $("#messageSearch")
      .off("input")
      .on("input", function () {
        const query = String($(this).val() || "").toLowerCase();

        $(".contact-row").each(function () {
          $(this).toggle($(this).text().toLowerCase().includes(query));
        });
      });
  }

  function renderEmptyConversation() {
    $(".customer-profile-details h3").text(
      folder === "archive" ? "Archived Messages" : "Inbox",
    );

    $(".customer-profile-email").text("Select a conversation");

    $(".customer-profile-phone").hide();

    paintAvatar($(".customer-profile-avatar"), {
      customer_name: "Customer",
    });

    $(".chat-body").html(
      '<div class="text-secondary text-center py-5">' +
        "No conversation selected." +
        "</div>",
    );

    messages = [];
  }

  function loadMessages(threadId, markRead = false) {
    if (!threadId) {
      renderEmptyConversation();
      return;
    }

    const thread = threads.find((item) => Number(item.id) === Number(threadId));

    if (thread) {
      renderProfile({
        customer_name: thread.customer_name,
        customer_email: thread.customer_email,
        customer_phone: thread.customer_phone,
        profile_image: thread.profile_image,
      });
    }

    request(
      "get_messages",
      {
        thread_id: threadId,
      },
      "GET",
    )
      .done(function (response) {
        if (!response.success) {
          window.IslaUI.notice(response.error || "Unable to load messages.");
          return;
        }

        messages = Array.isArray(response.messages) ? response.messages : [];

        renderMessages();

        if (markRead) {
          request("mark_read", {
            thread_id: threadId,
          })
            .done(function () {
              // Refresh badge and re-render using existing threads
              // data instead of re-fetching from the server. This
              // avoids race conditions when the admin switches
              // between conversations.
              refreshBadge();
              renderThreads();
            })
            .fail(function (error) {
              showError(error, "Unable to mark messages as read.");
            });
        }
      })
      .fail(function (error) {
        showError(error, "Unable to load conversation messages.");
      });
  }

  function renderMessages() {
    const $body = $(".chat-body").empty();

    if (!messages.length) {
      $('<div class="text-secondary text-center py-5">')
        .text("No messages in this conversation.")
        .appendTo($body);

      return;
    }

    messages.forEach((message) => {
      const isAdmin = message.sender_type === "admin";

      const $row = $('<div class="message-row">').addClass(
        isAdmin ? "admin-row" : "customer-row",
      );

      const $bubble = $('<div class="message">').addClass(
        isAdmin ? "admin" : "customer",
      );

      $('<span class="message-sender">')
        .text(isAdmin ? message.sender_name || "Isla De Amor Team" : "Customer")
        .appendTo($bubble);

      $('<div class="message-text">')
        .text(message.display_body ?? message.body ?? "")
        .appendTo($bubble);

      $('<time class="message-time">')
        .attr("datetime", message.created_at || "")
        .text(formatTime(message.created_at))
        .appendTo($bubble);

      const reactionCount = Number(message.reaction_count) || 0;
      const reacted = Number(message.reacted_by_me) === 1;
      const $reaction = $('<button type="button" class="message-reaction">')
        .attr({
          "data-message": message.id,
          "aria-pressed": String(reacted),
          "aria-label": reacted
            ? "Remove heart reaction"
            : "React with a heart",
          title: reacted ? "Remove heart reaction" : "React with a heart",
        })
        .toggleClass("is-reacted", reacted)
        .append('<i class="fa-solid fa-heart" aria-hidden="true"></i>');
      $('<span class="reaction-count">')
        .text(String(reactionCount))
        .prop("hidden", reactionCount < 1)
        .appendTo($reaction);
      $reaction.appendTo($bubble);

      const $actions = $('<div class="message-actions">');

      if (isAdmin) {
        $('<button type="button" class="edit-message">')
          .attr({
            "data-message": message.id,
            title: "Edit reply",
            "aria-label": "Edit reply",
          })
          .html('<i class="fa-solid fa-pen"></i>')
          .appendTo($actions);
      }

      $('<button type="button" class="delete-message">')
        .attr({
          "data-message": message.id,
          title: "Delete message",
          "aria-label": "Delete message",
        })
        .html('<i class="fa-solid fa-trash"></i>')
        .appendTo($actions);

      $row.append($bubble, $actions);

      $body.append($row);
    });

    if ($body.length) {
      $body.scrollTop($body[0].scrollHeight);
    }
  }

  $(document).on("click", ".message-reaction", function () {
    const $button = $(this);
    const messageId = Number($button.attr("data-message"));
    const message = messages.find((item) => Number(item.id) === messageId);

    if (!messageId || !message || $button.prop("disabled")) {
      return;
    }

    $button.prop("disabled", true);

    request("react_message", {
      message_id: messageId,
    })
      .done(function (response) {
        if (!response.success) {
          window.IslaUI.notice(response.error || "Unable to update reaction.");
          return;
        }

        message.reaction_count = Number(response.reaction_count) || 0;
        message.reacted_by_me = Number(response.reacted_by_me) === 1 ? 1 : 0;
        const reacted = message.reacted_by_me === 1;
        const count = $button.find(".reaction-count");

        $button.toggleClass("is-reacted", reacted).attr({
          "aria-pressed": String(reacted),
          "aria-label": reacted
            ? "Remove heart reaction"
            : "React with a heart",
          title: reacted ? "Remove heart reaction" : "React with a heart",
        });
        count
          .text(String(message.reaction_count))
          .prop("hidden", message.reaction_count < 1);
      })
      .fail(function (error) {
        showError(error, "Unable to update reaction.");
      })
      .always(function () {
        $button.prop("disabled", false);
      });
  });

  function reloadSelectedConversation() {
    loadThreads(true);
  }

  /* Switch between Inbox and Archived. */
  $(document).on("click", ".message-folder-tab", function () {
    folder = $(this).attr("data-folder") || "inbox";

    selectedThread = null;

    loadThreads(false);
  });

  /* Open a customer conversation. */
  $(document).on("click", ".contact", function () {
    selectedThread = Number($(this).attr("data-thread"));

    renderThreads();

    loadMessages(selectedThread, true);
  });

  /* Archive or restore a conversation. */
  $(document).on("click", ".thread-archive", function (event) {
    event.stopPropagation();

    const threadId = Number($(this).attr("data-thread"));

    const thread = threads.find((item) => Number(item.id) === threadId);

    if (!thread) {
      return;
    }

    const newStatus = thread.status === "archived" ? "open" : "archived";

    request("archive_thread", {
      thread_id: threadId,
      status: newStatus,
    })
      .done(function (response) {
        if (!response.success) {
          window.IslaUI.notice(response.error || "Unable to update conversation.");
          return;
        }

        if (Number(selectedThread) === threadId) {
          selectedThread = null;
        }

        loadThreads(false);
      })
      .fail(function (error) {
        showError(error, "Unable to update conversation.");
      });
  });

  /* Delete an entire conversation. */
  $(document).on("click", ".thread-delete", async function (event) {
    event.stopPropagation();
    const threadId = Number($(this).attr("data-thread"));
    await window.IslaDeleteConfirm.run(
      {
        title: "Delete Conversation?",
        description:
          "This permanently deletes the conversation and all associated messages.",
        confirmLabel: "Delete Conversation",
        word: "DELETE",
      },
      async () => {
        const response = await request("delete_thread", {
          thread_id: threadId,
          confirm_word: "DELETE",
        });
        if (!response.success)
          throw new Error(response.error || "Unable to delete conversation.");
        if (Number(selectedThread) === threadId) selectedThread = null;
        loadThreads(false);
      },
    ).catch((error) => showError(error, "Unable to delete conversation."));
  });

  /* Delete one message. */
  $(document).on("click", ".delete-message", async function () {
    const messageId = Number($(this).attr("data-message"));
    await window.IslaDeleteConfirm.run(
      {
        title: "Delete Message?",
        description:
          "This permanently deletes the selected message from the database.",
        confirmLabel: "Delete Message",
        word: "DELETE",
      },
      async () => {
        const response = await request("delete_message", {
          message_id: messageId,
          confirm_word: "DELETE",
        });
        if (!response.success)
          throw new Error(response.error || "Unable to delete message.");
        loadMessages(selectedThread);
        loadThreads(true);
      },
    ).catch((error) => showError(error, "Unable to delete message."));
  });

  /* Edit an admin reply. */
  $(document).on("click", ".edit-message", async function () {
    const messageId = Number($(this).attr("data-message"));

    const message = messages.find((item) => Number(item.id) === messageId);

    if (!message || message.sender_type !== "admin") {
      return;
    }

    const updated = await window.IslaUI.input("Edit your reply:", message.display_body ?? message.body ?? "", { multiline: true });

    if (updated === null) {
      return;
    }

    const body = updated.trim();

    if (!body) {
      window.IslaUI.notice("Message cannot be empty.");
      return;
    }

    request("edit_message", {
      message_id: messageId,
      message: body,
    })
      .done(function (response) {
        if (!response.success) {
          window.IslaUI.notice(response.error || "Unable to edit reply.");
          return;
        }

        loadMessages(selectedThread);
      })
      .fail(function (error) {
        showError(error, "Unable to edit reply.");
      });
  });

  /* Emoji picker. */
  $("#toggleEmoji").on("click", function () {
    const $picker = $("#emojiPicker");

    const show = $picker.prop("hidden");

    $picker.prop("hidden", !show);

    $(this).attr("aria-expanded", String(show));
  });

  $("#emojiPicker").on("click", ".emoji-choice", function () {
    const input = document.getElementById("replyMessage");

    if (!input) {
      return;
    }

    const emoji = $(this).attr("data-emoji") || "";

    const start = input.selectionStart ?? input.value.length;
    const end = input.selectionEnd ?? input.value.length;

    input.setRangeText(emoji, start, end, "end");

    $(input).trigger("input").trigger("focus");

    $("#emojiPicker").prop("hidden", true);

    $("#toggleEmoji").attr("aria-expanded", "false");
  });

  $(document).on("click", function (event) {
    if (!$(event.target).closest(".chat-compose-tools").length) {
      $("#emojiPicker").prop("hidden", true);

      $("#toggleEmoji").attr("aria-expanded", "false");
    }
  });

  /* Send admin reply to MySQL. */
  $("#sendMessage").on("click", function () {
    const $button = $(this);
    const body = String($("#replyMessage").val() || "").trim();

    if (!selectedThread) {
      window.IslaUI.notice("Please select a customer conversation first.");
      return;
    }

    if (!body) {
      $("#replyMessage").trigger("focus");
      return;
    }

    $button.prop("disabled", true);

    request("send_reply", {
      thread_id: selectedThread,
      message: body,
    })
      .done(function (response) {
        if (!response.success) {
          window.IslaUI.notice(response.error || "Unable to send reply.");
          return;
        }

        $("#replyMessage").val("");

        loadMessages(selectedThread);

        loadThreads(true);
      })
      .fail(function (error) {
        showError(error, "Unable to send your reply.");
      })
      .always(function () {
        $button.prop("disabled", false);
      });
  });

  /* Enter sends; Shift + Enter creates a new line. */
  $("#replyMessage").on("keydown", function (event) {
    if (event.key === "Enter" && !event.shiftKey) {
      event.preventDefault();

      $("#sendMessage").trigger("click");
    }
  });

  /* Refresh the inbox when the page regains focus. */
  $(window).on("focus", function () {
    loadThreads(true);
  });

  /* Initial inbox load. */
  loadThreads(false);

  // Keep the admin inbox current when customers send a new inquiry.
  window.setInterval(function () {
    if (!document.hidden) loadThreads(true);
  }, 15000);
});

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
      { threshold: 0, rootMargin: "0px 0px -45px 0px" },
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
