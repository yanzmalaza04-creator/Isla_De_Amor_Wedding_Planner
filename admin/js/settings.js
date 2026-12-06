/* Shared admin page logic for Settings. */
$(function () {
  function profile() {
    try {
      return JSON.parse(localStorage.getItem("adminProfile") || "{}");
    } catch (e) {
      return {};
    }
  }
  function paintProfile() {
    const p = profile(),
      name = p.name || localStorage.getItem("adminName") || "Administrator",
      email =
        p.email ||
        localStorage.getItem("adminEmail") ||
        "admin@isla-de-amor.com",
      initial = (name.match(/[A-Za-z0-9]/) || ["A"])[0].toUpperCase();
    $(".admin-profile-name").text(name);
    $(".admin-profile-email").text(email);
    $(".admin-avatar").text(initial);
  }
  paintProfile();
  $(window).on("admin:profilechange storage", function (e) {
    if (
      e.type === "admin:profilechange" ||
      ["adminProfile", "adminName", "adminEmail"].includes(e.originalEvent?.key)
    )
      paintProfile();
  });
  function refreshBadge() {
    let msgs = [];
    try {
      msgs = JSON.parse(localStorage.getItem("isla_messages") || "[]");
    } catch (e) {}
    const n = msgs.filter(
      (m) => m.from === "user" && m.unread && !m.archived,
    ).length;
    $(".message-badge")
      .text(n > 99 ? "99+" : String(n))
      .toggle(n > 0);
  }
  refreshBadge();
  $(window).on("storage", refreshBadge);
  $(document).on("click", ".details-btn", function () {
    const $r = $(this).closest("tr").next(".details-row");
    $r.toggle();
    $(this).attr("aria-expanded", String($r.is(":visible")));
  });
});

$(function () {
  const csrf = window.ISLA_HP_CSRF || "";
  const $name = $("#adminName"),
    $email = $("#adminEmail"),
    $notify = $("#notificationPreference"),
    $theme = $("#themePreference");

  function preview() {
    const name = $name.val().trim() || "Administrator",
      email = $email.val().trim() || "admin@isla-de-amor.com",
      initial = (name.match(/[A-Za-z0-9]/) || ["A"])[0].toUpperCase();
    $("#profilePreviewName").text(name);
    $("#profilePreviewEmail").text(email);
    $("#adminAvatarPreview").text(initial);
  }
  preview();
  $name.add($email).on("input", preview);
  const $profileSave = $("#saveAdminProfile"),
    $passwordSave = $("#changeAdminPassword"),
    $preferencesSave = $("#applyAdminPreferences");
  function setAdminMode(mode) {
    const dark = mode === "dark";
    $("body").toggleClass("dark-mode", dark);
    localStorage.setItem("adminTheme", dark ? "dark" : "light");
    $("[data-admin-mode]").attr("aria-pressed", function () {
      return $(this).attr("data-admin-mode") === (dark ? "dark" : "light")
        ? "true"
        : "false";
    });
    $(window).trigger("admin:themechange");
  }
  const savedAdminMode = localStorage.getItem("adminTheme");
  if (savedAdminMode === "light" || savedAdminMode === "dark")
    setAdminMode(savedAdminMode);
  $(document).on("click", "[data-admin-mode]", function () {
    setAdminMode($(this).attr("data-admin-mode"));
  });

  async function loadSettings() {
    try {
      const response = await fetch("../../api/admin_settings.php?profile=1", {
        credentials: "same-origin",
        headers: { Accept: "application/json" },
      });
      const data = await response.json();
      if (!response.ok || !data.success)
        throw new Error(data.message || "Could not load settings.");
      const p = data.profile || {};
      $name.val(p.name || "");
      $email.val(p.email || "");
      preview();
      const prefs = data.preferences || {};
      $notify.val(prefs.notifications || "Enabled");
      $theme.val(prefs.theme || "light");
      if (
        !savedAdminMode &&
        document.querySelector("[data-admin-mode]") &&
        (prefs.theme === "light" || prefs.theme === "dark")
      )
        setAdminMode(prefs.theme);
      if (data.csrf_token) window.ISLA_HP_CSRF = data.csrf_token;
    } catch (err) {
      console.warn("Settings could not be loaded from the database:", err);
    }
  }

  async function apiPost(action, body) {
    const form = new URLSearchParams();
    form.set("action", action);
    for (const [k, v] of Object.entries(body)) form.set(k, String(v));
    const response = await fetch("../../api/admin_settings.php", {
      method: "POST",
      credentials: "same-origin",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
        "X-CSRF-Token": window.ISLA_HP_CSRF || "",
        Accept: "application/json",
      },
      body: form.toString(),
    });
    const data = await response.json();
    if (!response.ok || !data.success)
      throw new Error(data.message || "Request failed.");
    if (data.csrf_token) window.ISLA_HP_CSRF = data.csrf_token;
    return data;
  }

  $profileSave.on("click", async function () {
    const name = $name.val().trim(),
      email = $email.val().trim();
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      window.IslaUI.notice("Enter an admin name and valid email address.");
      return;
    }
    try {
      await apiPost("update_profile", { name, email });
      preview();
      $(window).trigger("admin:profilechange");
      window.IslaUI.notice("Profile saved to the database.", "success");
      await loadSettings();
    } catch (err) {
      window.IslaUI.notice(err.message || "Could not save profile.");
    }
  });

  $passwordSave.on("click", async function () {
    const current = await window.IslaUI.input("Current password:", "", { type: "password" });
    if (current === null || current === "") return;
    const newPass = await window.IslaUI.input("New password (min 8 chars):", "", { type: "password" });
    if (newPass === null || newPass === "") return;
    const confirmPass = await window.IslaUI.input("Confirm new password:", "", { type: "password" });
    if (confirmPass === null || confirmPass === "") return;
    try {
      await apiPost("change_password", {
        current_password: current,
        new_password: newPass,
        confirm_password: confirmPass,
      });
      window.IslaUI.notice("Password changed successfully.", "success");
    } catch (err) {
      window.IslaUI.notice(err.message || "Could not change password.");
    }
  });

  $preferencesSave.on("click", async function () {
    const theme = $theme.val() === "dark" ? "dark" : "light";
    const notifications = $notify.val();
    try {
      const result = await apiPost("update_preferences", { theme, notifications });
      localStorage.setItem("adminTheme", theme);
      $("body").toggleClass("dark-mode", theme === "dark");
      $(window).trigger("admin:themechange");
      localStorage.setItem("adminNotificationsEnabled", notifications === "Enabled" ? "true" : "false");
      $(window).trigger("admin:notificationschange", [notifications]);
      await window.IslaAdminNotifications?.refresh?.();
      await window.IslaDeleteConfirm?.confirm({
        title: notifications === "Enabled" ? "Notifications Enabled" : "Notifications Disabled",
        description: notifications === "Enabled"
          ? "Admin notifications are on. New alerts and unread updates will appear in the notification center."
          : "Admin notifications are off. Alerts and unread counts are hidden until you enable them again.",
        confirmLabel: "OK",
        requireWord: false,
        singleAction: true,
        icon: notifications === "Enabled"
          ? '<span aria-hidden="true">✓</span>'
          : '<span aria-hidden="true">🔕</span>'
      });
      await loadSettings();
    } catch (err) {
      await window.IslaDeleteConfirm?.confirm({
        title: "Preferences Not Saved",
        description: err.message || "Could not save preferences.",
        confirmLabel: "OK",
        requireWord: false,
        singleAction: true,
        dangerClass: "danger",
        icon: '<span aria-hidden="true">!</span>'
      });
    }
  });

  $("#manageServicesBtn").on(
    "click",
    () => (location.href = "Services_admin.php"),
  );

  loadSettings();
  async function stats() {
    const $stats = $("#serviceStats");
    $stats.html('<p class="text-muted">Loading service data...</p>');
    try {
      const response = await fetch("Services_admin.php?catalog=admin", {
        credentials: "same-origin",
        cache: "no-store",
        headers: { Accept: "application/json" },
      });
      const data = await response.json();
      if (!response.ok || data.success !== true)
        throw new Error(
          data.message || "Could not load services from the database.",
        );
      const items = Array.isArray(data.services) ? data.services : [];
      const cats = [
        ["venues", "Venues"],
        ["gowns", "Gowns"],
        ["suits", "Suits"],
        ["food", "Food"],
        ["services", "Additional Wedding Services"],
        ["honeymoon_experience", "Honeymoon Experience"],
        ["romantic_extras", "Special Romantic Extras"],
        ["packages", "Wedding Packages"],
      ];
      $stats.empty();
      const row = (label, count) =>
        $('<div class="stat-row">').append(
          $("<span>").text(label),
          $("<strong>").text(count),
        );
      $stats.append(row("Total offerings", items.length));
      cats.forEach(([key, label]) => {
        const count = items.filter((item) =>
          String(item.category || "")
            .toLowerCase()
            .includes(key),
        ).length;
        $stats.append(row(label, count));
      });
    } catch (error) {
      $stats.html("");
      $('<p class="text-danger">')
        .text(error.message || "Service data is unavailable.")
        .appendTo($stats);
      $('<p class="small text-muted">')
        .text("Check the Services catalog and database connection.")
        .appendTo($stats);
    }
  }
  stats();
});

/* Homepage copy + couple testimonials are stored in MySQL. */
$(function () {
  const endpoint = "../../api/homepage_content.php";
  const fields = {
    hero_eyebrow: "#hpHeroEyebrow",
    hero_title: "#hpHeroTitle",
    services_eyebrow: "#hpServicesEyebrow",
    services_title: "#hpServicesTitle",
    expo_title: "#hpExpoTitle",
    expo_description: "#hpExpoDescription",
    expo_date: "#hpExpoDate",
    stat_weddings: "#hpStatWeddings",
    stat_venues: "#hpStatVenues",
    stat_satisfaction: "#hpStatSatisfaction",
    stat_packages: "#hpStatPackages",
    booking_theme_title: "#hpBookingThemeTitle",
    booking_theme_options: "#hpBookingThemeOptions",
    freebies_title: "#hpFreebiesTitle",
    freebies_description: "#hpFreebiesDescription",
    freebies_items: "#hpFreebiesItems",
    inspiration_eyebrow: "#hpInspirationEyebrow",
    inspiration_title: "#hpInspirationTitle",
    inspiration_title_accent: "#hpInspirationTitleAccent",
    inspiration_description: "#hpInspirationDescription",
    experience_eyebrow: "#hpExperienceEyebrow",
    experience_label: "#hpExperienceLabel",
    experience_title: "#hpExperienceTitle",
    experience_title_accent: "#hpExperienceTitleAccent",
    experience_description: "#hpExperienceDescription",
    isla_eyebrow: "#hpIslaEyebrow",
    isla_title: "#hpIslaTitle",
    isla_title_accent: "#hpIslaTitleAccent",
    isla_description: "#hpIslaDescription",
    promise_eyebrow: "#hpPromiseEyebrow",
    promise_title: "#hpPromiseTitle",
    promise_title_accent: "#hpPromiseTitleAccent",
    promise_title_final: "#hpPromiseTitleFinal",
    promise_description: "#hpPromiseDescription",
    freebies_eyebrow: "#hpFreebiesEyebrow",
    featured_eyebrow: "#hpFeaturedEyebrow",
    featured_title: "#hpFeaturedTitle",
    featured_description: "#hpFeaturedDescription",
    about_eyebrow: "#hpAboutEyebrow",
    about_title: "#hpAboutTitle",
    about_description: "#hpAboutDescription",
    story_title: "#hpStoryTitle",
    story_description: "#hpStoryDescription",
    mission_title: "#hpMissionTitle",
    mission_description: "#hpMissionDescription",
    vision_title: "#hpVisionTitle",
    vision_description: "#hpVisionDescription",
    contact_eyebrow: "#hpContactEyebrow",
    contact_title: "#hpContactTitle",
    contact_description: "#hpContactDescription",
    contact_location_line1: "#hpContactLocation1",
    contact_location_line2: "#hpContactLocation2",
    contact_location_line3: "#hpContactLocation3",
    contact_phone_1: "#hpContactPhone1",
    contact_phone_2: "#hpContactPhone2",
    contact_email_1: "#hpContactEmail1",
    contact_email_2: "#hpContactEmail2",
    contact_hours_weekdays: "#hpContactHoursWeekdays",
    contact_hours_saturday: "#hpContactHoursSaturday",
    contact_hours_sunday: "#hpContactHoursSunday",
    contact_social_title: "#hpContactSocialTitle",
    contact_social_description: "#hpContactSocialDescription",
    contact_facebook_url: "#hpContactFacebookUrl",
    contact_instagram_url: "#hpContactInstagramUrl",
    contact_tiktok_url: "#hpContactTiktokUrl",
  };
  document.querySelectorAll("[data-homepage-setting]").forEach((input) => {
    const key = input.getAttribute("data-homepage-setting");
    if (key && input.id) fields[key] = "#" + input.id;
  });
  const $list = $("#hpTestimonials");
  if (!$list.length) return;
  let deleteIds = [];
  function updateThemePreviews() {
    const siteNameInput = document.querySelector(
      '[data-homepage-setting="site_name"]',
    );
    const siteName = siteNameInput
      ? siteNameInput.value.trim()
      : "Isla De Amor";
    document.querySelectorAll("[data-site-name-preview]").forEach((node) => {
      node.textContent = siteName;
    });
    const fontStacks = {
      "DM Sans": '"DM Sans",Arial,sans-serif',
      "Playfair Display": '"Playfair Display",Georgia,serif',
      Arial: "Arial,sans-serif",
      Georgia: "Georgia,serif",
      Verdana: "Verdana,sans-serif",
      "Trebuchet MS": '"Trebuchet MS",sans-serif',
    };
    document.querySelectorAll("[data-theme-preview]").forEach((card) => {
      const palette = card.getAttribute("data-theme-preview");
      const read = (suffix) =>
        document.querySelector(
          `[data-homepage-setting="theme_${palette}_${suffix}"]`,
        )?.value || "#ffffff";
      card.style.setProperty("--preview-bg", read("bg"));
      card.style.setProperty("--preview-surface", read("surface"));
      card.style.setProperty("--preview-text", read("text"));
      card.style.setProperty("--preview-heading", read("heading"));
      card.style.setProperty("--preview-primary", read("primary"));
      card.style.setProperty("--preview-accent", read("accent"));
      card.style.setProperty("--preview-border", read("border"));
      const fontKey = palette.startsWith("admin_")
        ? "theme_admin_font_"
        : "theme_frontend_font_";
      const bodyFont =
        document.querySelector(`[data-homepage-setting="${fontKey}body"]`)
          ?.value || "DM Sans";
      const headingFont =
        document.querySelector(`[data-homepage-setting="${fontKey}heading"]`)
          ?.value || "Playfair Display";
      card.style.setProperty(
        "--preview-font-body",
        fontStacks[bodyFont] || fontStacks["DM Sans"],
      );
      card.style.setProperty(
        "--preview-font-heading",
        fontStacks[headingFont] || fontStacks["Playfair Display"],
      );
    });
  }
  function refreshThemeStylesheet() {
    const link = document.getElementById("islaThemeStylesheet");
    if (link) {
      const url = new URL(link.href);
      url.searchParams.set("refresh", String(Date.now()));
      link.href = url.toString();
    }
  }
  function addRow(item = {}) {
    const $row = $(
      '<div class="border rounded p-3 hp-testimonial-row row g-2 align-items-end">',
    ).attr("data-id", item.id || "");
    const $name = $(
      '<div class="col-md-3"><label>Couple names</label></div>',
    ).append(
      $('<input class="form-control hp-couple">').val(item.couple_names || ""),
    );
    const $quote = $(
      '<div class="col-md-6"><label>Testimonial</label></div>',
    ).append(
      $('<textarea class="form-control hp-quote" rows="2">').val(
        item.quote_text || "",
      ),
    );
    const $pub = $(
      '<div class="col-md-2"><label class="d-block">Published</label></div>',
    ).append(
      $(
        '<input type="checkbox" class="form-check-input hp-published" checked>',
      ),
    );
    $pub
      .find("input")
      .prop(
        "checked",
        item.is_published === undefined
          ? true
          : Number(item.is_published) === 1,
      );
    const $del = $('<div class="col-md-1">').append(
      $(
        '<button type="button" class="btn btn-outline-danger hp-remove" aria-label="Remove testimonial"><i class="fas fa-trash"></i></button>',
      ),
    );
    $row.append($name, $quote, $pub, $del);
    $list.append($row);
  }
  async function load() {
    try {
      const r = await fetch(endpoint + "?view=editor", {
        credentials: "same-origin",
        cache: "no-store",
      });
      const d = await r.json();
      if (!r.ok || !d.success)
        throw Error(d.message || "Unable to load homepage content.");
      Object.entries(fields).forEach(([k, sel]) => {
        let v = d.settings?.[k] || "";
        if (k === "expo_date" && v && !v.includes("T"))
          v = v.replace(" ", "T").slice(0, 16);
        $(sel).val(v);
      });
      Object.entries(d.image_urls || {}).forEach(([key, imageUrl]) =>
        $(`[data-homepage-image-preview="${key}"]`)
          .attr("src", imageUrl)
          .prop("hidden", false),
      );
      if (d.logo_url) $("#hpLogoPreview").attr("src", d.logo_url);
      $list.empty();
      (d.testimonials || []).forEach(addRow);
      updateThemePreviews();
    } catch (e) {
      $list.html($('<p class="text-danger">').text(e.message));
    }
  }
  $(document).on(
    "input change",
    "[data-homepage-setting]",
    updateThemePreviews,
  );
  $("[data-homepage-image-upload]").on("click", async function () {
    const key = $(this).attr("data-homepage-image-upload"),
      input = document.querySelector(`[data-homepage-image-file="${key}"]`),
      file = input?.files?.[0],
      $status = $(`[data-homepage-image-status="${key}"]`),
      $button = $(this);
    if (!file) {
      $status
        .text("Choose an image first.")
        .removeClass("text-success")
        .addClass("text-danger");
      return;
    }
    if (file.size > 4 * 1024 * 1024) {
      $status
        .text("The image must be no larger than 4 MB.")
        .removeClass("text-success")
        .addClass("text-danger");
      return;
    }
    const form = new FormData();
    form.append("action", "upload_homepage_image");
    form.append("image_key", key);
    form.append("image", file);
    form.append("csrf_token", window.ISLA_HP_CSRF || "");
    $button.prop("disabled", true);
    $status.text("Uploading image...").removeClass("text-danger text-success");
    try {
      const r = await fetch(endpoint, {
          method: "POST",
          credentials: "same-origin",
          headers: { "X-CSRF-Token": window.ISLA_HP_CSRF || "" },
          body: form,
        }),
        d = await r.json();
      if (!r.ok || !d.success) throw Error(d.message || "Image upload failed.");
      $(`[data-homepage-image-preview="${key}"]`)
        .attr("src", d.image_url)
        .prop("hidden", false);
      input.value = "";
      $status.text(d.message).addClass("text-success");
    } catch (error) {
      $status
        .text(error.message || "Image upload failed.")
        .addClass("text-danger");
    } finally {
      $button.prop("disabled", false);
    }
  });
  $("#hpUploadLogo").on("click", async function () {
    const input = document.getElementById("hpLogoFile"),
      file = input?.files?.[0],
      $status = $("#hpLogoStatus"),
      $button = $(this);
    if (!file) {
      $status
        .text("Choose a logo image first.")
        .removeClass("text-success")
        .addClass("text-danger");
      return;
    }
    if (file.size > 4 * 1024 * 1024) {
      $status
        .text("The logo must be no larger than 4 MB.")
        .removeClass("text-success")
        .addClass("text-danger");
      return;
    }
    const form = new FormData();
    form.append("action", "upload_logo");
    form.append("logo", file);
    form.append("csrf_token", window.ISLA_HP_CSRF || "");
    $button.prop("disabled", true);
    $status.text("Uploading logo...").removeClass("text-danger text-success");
    try {
      const r = await fetch(endpoint, {
          method: "POST",
          credentials: "same-origin",
          headers: { "X-CSRF-Token": window.ISLA_HP_CSRF || "" },
          body: form,
        }),
        d = await r.json();
      if (!r.ok || !d.success) throw Error(d.message || "Logo upload failed.");
      $("#hpLogoPreview").attr("src", d.logo_url);
      window.islaSiteLogoUrl = d.logo_url;
      document.querySelectorAll("[data-electric-logo]").forEach((image) => {
        if (image instanceof HTMLImageElement) image.src = d.logo_url;
      });
      document
        .querySelectorAll(
          'link[rel="icon"],link[rel="shortcut icon"],link[rel="apple-touch-icon"]',
        )
        .forEach((link) => (link.href = d.logo_url));
      input.value = "";
      $status
        .text(d.message || "Logo updated across the website.")
        .addClass("text-success");
    } catch (error) {
      $status
        .text(error.message || "Logo upload failed.")
        .addClass("text-danger");
    } finally {
      $button.prop("disabled", false);
    }
  });
  $("#hpAddTestimonial").on("click", () => addRow());
  $list.on("click", ".hp-remove", async function () {
    const row = $(this).closest(".hp-testimonial-row");
    const id = Number(row.attr("data-id") || 0);
    if (
      !(await window.IslaDeleteConfirm.confirm({
        title: "Remove Testimonial?",
        description:
          "This testimonial will be removed from homepage content when you save these settings.",
        confirmLabel: "Remove Testimonial",
        word: id ? "DELETE" : "",
        requireWord: !!id,
      }))
    )
      return;
    if (id) deleteIds.push(id);
    row.remove();
  });
  $("#hpSaveContent").on("click", async function () {
    const settings = {};
    Object.entries(fields).forEach(
      ([k, sel]) => (settings[k] = $(sel).val().trim()),
    );
    const testimonials = [];
    $list.find(".hp-testimonial-row").each(function () {
      testimonials.push({
        id: Number($(this).attr("data-id") || 0),
        couple_names: $(this).find(".hp-couple").val().trim(),
        quote_text: $(this).find(".hp-quote").val().trim(),
        is_published: $(this).find(".hp-published").is(":checked") ? 1 : 0,
      });
    });
    const $status = $("#hpSaveStatus");
    $status.text("Saving...").removeClass("text-danger text-success");
    try {
      const r = await fetch(endpoint, {
        method: "POST",
        credentials: "same-origin",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": window.ISLA_HP_CSRF || "",
        },
        body: JSON.stringify({
          settings,
          testimonials,
          delete_ids: deleteIds,
          confirm_word: deleteIds.length ? "DELETE" : "",
        }),
      });
      const d = await r.json();
      if (!r.ok || !d.success) throw Error(d.message || "Save failed.");
      deleteIds = [];
      document.querySelectorAll("[data-site-brand]").forEach((node) => {
        node.textContent = settings.site_name;
      });
      document.title = `${document.title.split(" | ")[0]} | ${settings.site_name} Admin`;
      refreshThemeStylesheet();
      $status
        .text(
          "Saved to MySQL. New colors and fonts are active across the website.",
        )
        .addClass("text-success");
      await load();
    } catch (e) {
      $status.text(e.message).addClass("text-danger");
    }
  });
  load();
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
