/* Shared admin page logic for Gallery. */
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
});

/* Persistent gallery: uploads and publication status are stored in MySQL. */
$(function () {
  const $grid = $("#galleryGrid");
  const $input = $("#imageUpload");
  const $categoryFilters = $("#galleryCategoryFilters");
  const $statusFilter = $("#galleryStatusFilter");
  const $search = $("#gallerySearch");
  const endpoint = "../../api/gallery.php";
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || "";
  const previewModal = document.getElementById("galleryPreviewModal");
  let selectedCategory = "All";
  let selectedStatus = "all";
  let searchTerm = "";
  let images = [];
  let loadSequence = 0;
  let previewReturnFocus = null;
  let previewImageId = null;
  let previewCloseTimer = 0;
  let previewOpenFrame = 0;

  if (!$grid.length) return;

  function updateSummary() {
    const published = images.filter((item) => item.isPublished).length;
    $("#galleryTotalCount").text(images.length);
    $("#galleryPublishedCount").text(published);
    $("#galleryArchivedCount").text(images.length - published);
  }

  function renderCategoryFilters() {
    const categoryCounts = images.reduce((counts, item) => {
      const category = String(item.category || "Wedding").trim();
      if (category) counts.set(category, (counts.get(category) || 0) + 1);
      return counts;
    }, new Map());
    const categories = [...categoryCounts.keys()].sort((a, b) => a.localeCompare(b));
    if (selectedCategory !== "All" && !categories.includes(selectedCategory)) {
      selectedCategory = "All";
    }

    $categoryFilters.empty();
    const values = ["All", ...categories];
    values.forEach((value) => {
      const count = value === "All" ? images.length : categoryCounts.get(value) || 0;
      const $button = $("<button type='button' class='nav-btn'>")
        .attr("data-category", value)
        .attr("aria-pressed", String(selectedCategory === value))
        .toggleClass("active", selectedCategory === value);
      $("<span class='gallery-filter-label'>")
        .text(value === "All" ? "All photos" : value)
        .appendTo($button);
      $("<span class='gallery-filter-count'>")
        .text(count)
        .appendTo($button);
      $categoryFilters.append($button);
    });
  }

  function render() {
    const list = images.filter((item) => {
      const categoryMatches =
        selectedCategory === "All" ||
        String(item.category || "Wedding").toLowerCase() === selectedCategory.toLowerCase();
      const statusMatches =
        selectedStatus === "all" ||
        (selectedStatus === "published" && item.isPublished) ||
        (selectedStatus === "archived" && !item.isPublished);
      const haystack = `${item.name || ""} ${item.category || ""} ${item.alt || ""}`.toLowerCase();
      return categoryMatches && statusMatches && haystack.includes(searchTerm);
    });

    $grid.empty();
    if (!list.length) {
      $grid.append(
        $("<p class='empty-gallery'>").text(
          images.length
            ? "No wedding photos match these filters."
            : "No wedding photos have been uploaded yet.",
        ),
      );
      return;
    }

    list.forEach((item) => {
      const $card = $("<article class='gallery-card'>")
        .toggleClass("is-archived", !item.isPublished);
      const $imageButton = $("<button type='button' class='gallery-image-button'>")
        .attr("data-gallery-preview", item.id)
        .attr("aria-label", `View photo: ${item.name || "Wedding highlight"}`);
      $("<img loading='lazy'>")
        .attr({
          src: item.src,
          alt: item.alt || item.name || "Wedding gallery image",
        })
        .on("error", function () {
          this.onerror = null;
          this.src = "../../images/hero/placeholder.svg";
        })
        .appendTo($imageButton);

      const $body = $("<div class='gallery-card-body'>");
      const $topline = $("<div class='gallery-card-topline'>");
      $("<span class='badge gallery-category-badge'>")
        .text(item.category || "Wedding")
        .appendTo($topline);
      $("<span class='gallery-publication-status'>")
        .toggleClass("is-published", item.isPublished)
        .text(item.isPublished ? "Published" : "Archived")
        .appendTo($topline);
      const pagePlacements = [
        item.showIndex ? "Index" : "",
        item.showHome ? "Home" : "",
      ].filter(Boolean);
      if (pagePlacements.length) {
        $("<span class='gallery-page-status'>")
          .text(pagePlacements.join(" + "))
          .appendTo($topline);
      }
      $("<h2 class='gallery-card-title'>")
        .text(item.name || "Wedding highlight")
        .appendTo($body);

      const $actions = $("<div class='gallery-card-actions'>");
      $("<button type='button' class='gallery-view-button'>")
        .attr("data-gallery-preview", item.id)
        .text("View photo")
        .appendTo($actions);
      $("<button type='button' class='gallery-status-button'>")
        .attr("data-gallery-status", item.isPublished ? "unpublish" : "publish")
        .attr("data-id", item.id)
        .text(item.isPublished ? "Archive" : "Restore")
        .appendTo($actions);
      $("<button type='button' class='gallery-delete-button'>")
        .attr("data-gallery-delete", item.id)
        .text("Delete")
        .appendTo($actions);

      $body.append($topline, $actions);
      $card.append($imageButton, $body);
      $grid.append($card);
    });
  }

  async function loadGallery() {
    const request = ++loadSequence;
    $grid.html("<p class='empty-gallery'>Loading wedding photos...</p>");
    try {
      const response = await fetch(`${endpoint}?scope=admin`, {
        credentials: "same-origin",
        cache: "no-store",
        headers: { Accept: "application/json" },
      });
      const data = await response.json();
      if (request !== loadSequence) return false;
      if (!response.ok || !data.ok) {
        throw new Error(data.message || "Could not load the wedding gallery.");
      }
      images = Array.isArray(data.images) ? data.images : [];
      renderCategoryFilters();
      updateSummary();
      render();
      return true;
    } catch (error) {
      if (request !== loadSequence) return false;
      $grid.text(error.message || "Could not load the wedding gallery.");
      return false;
    }
  }

  function openPreview(item, trigger) {
    if (!previewModal || !item) return;
    previewReturnFocus = trigger;
    previewImageId = Number(item.id);
    const previewImage = document.getElementById("galleryPreviewImage");
    previewImage.classList.remove("is-revealed");
    previewImage.alt =
      item.alt || item.name || "Wedding gallery image";
    previewImage.onload = () => previewImage.classList.add("is-revealed");
    previewImage.onerror = () => {
      previewImage.onerror = null;
      previewImage.classList.remove("is-revealed");
      previewImage.alt = "Wedding gallery photo could not be loaded; upload a replacement image.";
      previewImage.src = "../../images/hero/placeholder.svg";
    };
    previewImage.src = item.src;
    document.getElementById("galleryPreviewTitle").textContent =
      item.name || "Wedding highlight";
    document.getElementById("galleryPreviewCategory").textContent =
      item.category || "Wedding";
    document.getElementById("galleryPreviewStatus").textContent =
      item.isPublished
        ? `Published${item.showIndex || item.showHome ? ` · ${[
            item.showIndex ? "Index" : "",
            item.showHome ? "Home" : "",
          ].filter(Boolean).join(" + ")}` : " · Not placed on Index or Home"}`
        : "Archived and hidden from the customer site";
    document.getElementById("galleryEditTitle").value = item.name || "";
    document.getElementById("galleryEditCategory").value = item.category || "Wedding";
    document.getElementById("galleryEditAlt").value = item.alt || "";
    document.getElementById("galleryShowIndex").checked = item.showIndex === true || item.showIndex === 1;
    document.getElementById("galleryShowHome").checked = item.showHome === true || item.showHome === 1;
    window.clearTimeout(previewCloseTimer);
    window.cancelAnimationFrame(previewOpenFrame);
    previewModal.hidden = false;
    previewModal.setAttribute("aria-hidden", "false");
    previewOpenFrame = requestAnimationFrame(() => {
      if (!previewModal.hidden && previewModal.getAttribute("aria-hidden") === "false") {
        previewModal.classList.add("is-open");
      }
    });
    document.getElementById("galleryPreviewClose").focus();
  }

  function closePreview() {
    if (!previewModal || previewModal.hidden) return;
    window.cancelAnimationFrame(previewOpenFrame);
    previewModal.classList.remove("is-open");
    previewModal.setAttribute("aria-hidden", "true");
    if (previewReturnFocus?.isConnected) previewReturnFocus.focus();
    else $(".add-btn").trigger("focus");
    previewReturnFocus = null;
    previewImageId = null;
    window.clearTimeout(previewCloseTimer);
    previewCloseTimer = window.setTimeout(() => {
      if (!previewModal.classList.contains("is-open")) previewModal.hidden = true;
    }, 240);
  }

  $("#galleryEditForm").on("submit", async function (event) {
    event.preventDefault();
    if (!previewImageId) return;
    const form = this;
    const saveButton = form.querySelector("button[type='submit']");
    const payload = {
      action: "update",
      id: previewImageId,
      title: document.getElementById("galleryEditTitle").value.trim(),
      category: document.getElementById("galleryEditCategory").value.trim(),
      alt: document.getElementById("galleryEditAlt").value.trim(),
      show_index: document.getElementById("galleryShowIndex").checked ? 1 : 0,
      show_home: document.getElementById("galleryShowHome").checked ? 1 : 0,
    };
    if (!payload.title || !payload.category) {
      window.IslaDeleteConfirm.error("Photo title and category are required.");
      return;
    }

    saveButton.disabled = true;
    try {
      const response = await fetch(endpoint, {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-Token": csrf },
        credentials: "same-origin",
        body: JSON.stringify(payload),
      });
      const data = await response.json();
      if (!response.ok || !data.ok) {
        throw new Error(data.message || "Could not save photo details.");
      }
      if (!(await loadGallery())) {
        window.IslaDeleteConfirm.error(
          "Photo details were saved, but the gallery could not refresh. Please reload the page.",
        );
        return;
      }
      const updatedItem = images.find((item) => Number(item.id) === previewImageId);
      if (updatedItem) {
        document.getElementById("galleryPreviewTitle").textContent = updatedItem.name;
        document.getElementById("galleryPreviewCategory").textContent = updatedItem.category;
        const previewImage = document.getElementById("galleryPreviewImage");
        previewImage.classList.remove("is-revealed");
        previewImage.alt = updatedItem.alt;
        previewImage.src = updatedItem.src;
      }
      window.IslaDeleteConfirm.success(data.message || "Photo details saved.");
    } catch (error) {
      window.IslaDeleteConfirm.error(error.message || "Could not save photo details.");
    } finally {
      saveButton.disabled = false;
    }
  });

  $("#galleryPreviewClose").on("click", closePreview);
  $(previewModal).on("click", function (event) {
    if (event.target === previewModal || $(event.target).is("[data-gallery-preview-close]")) {
      closePreview();
    }
  });
  $(document).on("keydown", function (event) {
    if (!previewModal || previewModal.hidden) return;
    if (event.key === "Escape") {
      event.preventDefault();
      closePreview();
    } else if (event.key === "Tab") {
      event.preventDefault();
      $("#galleryPreviewClose").trigger("focus");
    }
  });

  $(".add-btn:not(.gallery-organize-btn)").on("click", () => $input.trigger("click"));
  $("#galleryOrganizeFolders").on("click", async function () {
    const button = this;
    if (!await window.IslaUI.confirm(
      "Move locally managed gallery photos into folders named after their saved categories? Missing and external images will be skipped.",
      { confirmLabel: "Organize", cancelLabel: "Cancel" },
    )) return;
    button.disabled = true;
    try {
      const response = await fetch(endpoint, {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-Token": csrf },
        credentials: "same-origin",
        body: JSON.stringify({ action: "organize" }),
      });
      const data = await response.json();
      const refreshed = await loadGallery();
      if (!response.ok || !data.ok) {
        throw new Error(data.message || "Some gallery photos could not be organized.");
      }
      if (!refreshed) {
        throw new Error("Photos were organized, but the gallery could not refresh. Reload the page to see the current list.");
      }
      window.IslaDeleteConfirm.success(data.message);
    } catch (error) {
      window.IslaDeleteConfirm.error(error.message || "Gallery folders could not be organized.");
    } finally {
      button.disabled = false;
    }
  });
  $categoryFilters.on("click", "[data-category]", function () {
    selectedCategory = String($(this).attr("data-category") || "All");
    renderCategoryFilters();
    render();
  });
  $statusFilter.on("change", function () {
    selectedStatus = String(this.value || "all");
    render();
  });
  $search.on("input", function () {
    searchTerm = String(this.value || "").trim().toLowerCase();
    render();
  });
  $grid.on("click", "[data-gallery-preview]", function () {
    const item = images.find(
      (image) => Number(image.id) === Number($(this).attr("data-gallery-preview")),
    );
    openPreview(item, this);
  });

  $input.on("change", async function () {
    const files = Array.from(this.files || []);
    if (!files.length) return;
    const category = await window.IslaUI.input(
      "Enter a wedding photo category (for example: Beach Ceremony, Garden, Reception, Bridal Details)",
      "Wedding Moments",
    );
    if (category === null) {
      this.value = "";
      return;
    }
    const normalizedCategory = category.trim();
    if (!normalizedCategory || normalizedCategory.length > 100) {
      window.IslaUI.notice("Enter a category between 1 and 100 characters.");
      this.value = "";
      return;
    }

    let uploaded = 0;
    for (const file of files) {
      if (!["image/jpeg", "image/png", "image/gif", "image/webp"].includes(file.type)) {
        window.IslaUI.notice(`${file.name}: only JPG, PNG, GIF, and WEBP images are allowed.`);
        continue;
      }
      if (file.size > 4 * 1024 * 1024) {
        window.IslaUI.notice(`${file.name}: image must be 4 MB or smaller.`);
        continue;
      }
      const title = file.name.replace(/\.[^.]+$/, "");
      const form = new FormData();
      form.append("action", "upload");
      form.append("category", normalizedCategory);
      form.append("title", title);
      form.append("alt", title);
      form.append("image", file);
      try {
        const response = await fetch(endpoint, {
          method: "POST",
          headers: { "X-CSRF-Token": csrf },
          body: form,
          credentials: "same-origin",
        });
        const data = await response.json();
        if (!response.ok || !data.ok) {
          throw new Error(data.message || "Upload failed.");
        }
        uploaded += 1;
      } catch (error) {
        window.IslaUI.notice(`${file.name}: ${error.message || "Upload failed."}`);
      }
    }
    this.value = "";
    const refreshed = await loadGallery();
    if (uploaded && refreshed) {
      window.IslaDeleteConfirm.success(
        `${uploaded} wedding photo${uploaded === 1 ? "" : "s"} uploaded and saved.`,
      );
    } else if (uploaded) {
      window.IslaDeleteConfirm.error(
        "The upload was saved, but the gallery could not refresh. Please reload the page.",
      );
    }
  });

  $grid.on("click", "[data-gallery-status]", async function () {
    const button = this;
    const id = Number($(button).attr("data-id"));
    const action = String($(button).attr("data-gallery-status") || "");
    if (!id || !["publish", "unpublish"].includes(action)) return;
    if (action === "unpublish") {
      const confirmed = await window.IslaDeleteConfirm.confirm({
        title: "Archive this wedding photo?",
        description:
          "The photo will be hidden from the customer site. The uploaded file and gallery record will be kept.",
        confirmLabel: "Archive Photo",
        requireWord: false,
      });
      if (!confirmed) return;
    }

    button.disabled = true;
    try {
      const response = await fetch(endpoint, {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-Token": csrf },
        credentials: "same-origin",
        body: JSON.stringify({ action, id }),
      });
      const data = await response.json();
      if (!response.ok || !data.ok) {
        throw new Error(data.message || "Could not update the photo.");
      }
      if (!(await loadGallery())) {
        window.IslaDeleteConfirm.error(
          "The photo status was saved, but the gallery could not refresh. Please reload the page.",
        );
        return;
      }
      window.IslaDeleteConfirm.success(data.message || "Gallery photo updated.");
    } catch (error) {
      button.disabled = false;
      window.IslaDeleteConfirm.error(error.message || "Could not update the photo.");
    }
  });

  $grid.on("click", "[data-gallery-delete]", async function () {
    const button = this;
    const id = Number($(button).attr("data-gallery-delete"));
    if (!id) return;
    const confirmed = await window.IslaDeleteConfirm.confirm({
      title: "Permanently delete this photo?",
      description:
        "This removes the photo from the gallery database and, when locally managed, deletes its uploaded file. This cannot be undone.",
      confirmLabel: "Delete Photo",
      requireWord: "DELETE",
    });
    if (!confirmed) return;

    button.disabled = true;
    try {
      const response = await fetch(endpoint, {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-Token": csrf },
        credentials: "same-origin",
        body: JSON.stringify({ action: "delete", id }),
      });
      const data = await response.json();
      if (!response.ok || !data.ok) {
        throw new Error(data.message || "Could not delete the photo.");
      }
      if (!(await loadGallery())) {
        window.IslaDeleteConfirm.error(
          "The photo was deleted, but the gallery could not refresh. Reload the page.",
        );
        return;
      }
      window.IslaDeleteConfirm.success(data.message || "Gallery photo deleted.");
    } catch (error) {
      button.disabled = false;
      window.IslaDeleteConfirm.error(error.message || "Could not delete the photo.");
    }
  });

  loadGallery();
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
