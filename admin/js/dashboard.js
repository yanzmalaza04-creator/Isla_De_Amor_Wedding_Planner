$(function () {
  "use strict";

  const config = window.ADMIN_DASHBOARD || null;
  // Dashboard-only block: skip on pages that do not provide dashboard config.
  // Shared theme/notification/sidebar code below must still run on every admin page.
  if (!config || !config.csrfToken) return;
  const apiUrl = config.apiUrl || "../../api/admin_dashboard.php";
  const csrfToken = config.csrfToken || "";

  const money = (amount) =>
    "â‚±" +
    Number(amount || 0).toLocaleString("en-PH", {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    });

  const displayDate = (value) => {
    if (!value) return "Date to be confirmed";

    const parsed = new Date(value);

    if (Number.isNaN(parsed.getTime())) {
      return String(value);
    }

    return parsed.toLocaleDateString("en-PH", {
      month: "short",
      day: "numeric",
      year: "numeric",
    });
  };

  const escapeText = (value) => String(value ?? "");

  const setProfile = (profile) => {
    const name = profile?.name || "Administrator";
    const email = profile?.email || "";

    $(".admin-profile-name").text(name);
    $(".admin-profile-email").text(email);
    $(".welcome-admin-name").text(name);

    const initial = name.match(/[A-Za-z0-9]/);

    $(".admin-avatar").text(initial ? initial[0].toUpperCase() : "A");
  };

  const renderActivity = (activity) => {
    const $chart = $("#activityChart").empty();

    if (!Array.isArray(activity) || !activity.length) {
      $chart.css("--activity-columns", 1);
      $chart.append(
        $('<p class="dashboard-chart-empty">').text(
          "No booking activity available.",
        ),
      );
      return;
    }

    const max = Math.max(1, ...activity.map((item) => Number(item.count || 0)));
    $chart.css("--activity-columns", activity.length);

    activity.forEach((item) => {
      const count = Number(item.count || 0);
      const height =
        count > 0 ? Math.max(9, Math.round((count / max) * 100)) : 0;

      const month = String(item.label || item.month || "");
      const $column = $('<div class="chart-column">').attr(
        "title",
        `${month}: ${count} ${count === 1 ? "booking" : "bookings"}`,
      );

      $('<span class="chart-count">').text(count).appendTo($column);

      $('<div class="chart-track">')
        .append(
          $('<span class="chart-bar">')
            .toggleClass("is-empty", count === 0)
            .css("height", height + "%"),
        )
        .appendTo($column);

      $('<span class="chart-month">').text(month).appendTo($column);

      $chart.append($column);
    });
  };

  const renderRecentBookings = (bookings) => {
    const $body = $(".recent-bookings-table tbody").empty();

    const recent = Array.isArray(bookings) ? bookings : [];

    $(".dashboard-empty").prop("hidden", recent.length > 0);
    $(".recent-bookings-table").toggle(recent.length > 0);

    recent.forEach((item) => {
      const name = item.client_name || item.customer_name || "Guest";
      const packageName = item.package_name || "Wedding booking";
      const status = String(item.status || "pending").toLowerCase();

      const initial = name.match(/[A-Za-z0-9]/);

      const $row = $("<tr>");

      const $client = $('<div class="client-cell">')
        .append(
          $('<span class="client-avatar">').text(
            initial ? initial[0].toUpperCase() : "G",
          ),
        )
        .append($("<span>").text(name));

      $("<td>").append($client).appendTo($row);
      $("<td>").text(packageName).appendTo($row);
      $("<td>").text(displayDate(item.wedding_date)).appendTo($row);

      $("<td>")
        .append(
          $('<span class="booking-status">')
            .addClass("status-" + status.replace(/[^a-z]+/g, "-"))
            .text(status.charAt(0).toUpperCase() + status.slice(1)),
        )
        .appendTo($row);

      $("<td>")
        .append(
          $('<a class="row-view-link">')
            .attr("href", "Bookings_admin.php")
            .attr("aria-label", "View booking")
            .append($('<i class="fa-solid fa-arrow-right">')),
        )
        .appendTo($row);

      $body.append($row);
    });
  };

  const renderDashboard = (data) => {
    const bookings = data.bookings || {};
    const customers = data.customers || {};
    const services = data.services || {};

    $("#metricBookings").text(bookings.total || 0);
    $("#metricCustomers").text(customers.total || 0);
    $("#metricConfirmed").text(bookings.confirmed || 0);
    $("#metricRevenue").text(money(bookings.revenue || 0));

    $("#pendingBookingNote").text((bookings.pending || 0) + " pending review");

    $("#statusTotal").text(bookings.total || 0);
    $("#statusPending").text(bookings.pending || 0);
    $("#statusConfirmed").text(bookings.confirmed || 0);
    $("#statusCancelled").text(bookings.cancelled || 0);
    $("#statusCompleted").text(bookings.completed || 0);
    $("#statusRejected").text(bookings.rejected || 0);

    const activityBookings = data.periodBookings || {};
    const totalBookings = Number(activityBookings.total ?? bookings.total ?? 0);
    $("#chartTotal").text(totalBookings);
    $("#chartTotalLabel").text(
      totalBookings === 1
        ? "booking in selected period"
        : "bookings in selected period",
    );
    if (activityBookings.total !== undefined) {
      $("#activityPeriodDescription").text(
        `${data.activityPeriodLabel || "Selected period"} Â· ${activityBookings.confirmed || 0} confirmed, ${activityBookings.pending || 0} pending, ${activityBookings.cancelled || 0} cancelled`,
      );
    }

    $("#metricServicesTotal").text(services.total || 0);
    $("#metricServicesPublished").text(services.published || 0);
    $("#metricServicesDraft").text(services.draft || 0);
    $("#metricServicesUnpublished").text(services.unpublished || 0);

    if (!services.available) {
      $("#serviceMetricsError").text("Services table is not available.").show();
    } else {
      $("#serviceMetricsError").hide();
    }

    setProfile(data.profile);
    renderActivity(data.activity || data.monthlyActivity);
    renderRecentBookings(data.recentBookings);
  };

  const showError = (message) => {
    let $error = $("#dashboardApiError");

    if (!$error.length) {
      $error = $("<div>", {
        id: "dashboardApiError",
        class: "alert alert-danger",
        role: "alert",
      });

      $(".admin-dashboard-content, main, .dashboard-content")
        .first()
        .prepend($error);
    }

    $error.text(message || "Unable to load dashboard data.");
  };

  const loadDashboard = () => {
    if (!csrfToken) {
      showError("Missing CSRF token. Please refresh the page.");
      return;
    }

    $.ajax({
      url: apiUrl,
      method: "POST",
      contentType: "application/json",
      dataType: "json",
      cache: false,
      headers: {
        "X-CSRF-Token": csrfToken,
      },
      data: JSON.stringify({
        action: "dashboard",
        activityPeriod: $("#activityPeriod").val() || "month",
        activityWeek: $("#activityWeek").val() || "",
        activityMonth: $("#activityMonth").val() || "",
        activityYear: $("#activityYear").val() || "",
      }),
    })
      .done((response) => {
        if (!response || !response.ok) {
          showError(response?.message);
          return;
        }

        $("#dashboardApiError").remove();
        renderDashboard(response);

        $("#dashboardLastUpdated").text(
          "Last updated: " +
            new Date(response.generatedAt).toLocaleTimeString("en-PH"),
        );
      })
      .fail((xhr) => {
        const message =
          xhr.responseJSON?.message ||
          "Dashboard connection failed. Check your PHP API and database.";

        showError(message);
      });
  };

  const today = new Date();

  $("#todayDate").text(
    today.toLocaleDateString("en-PH", {
      weekday: "short",
      month: "long",
      day: "numeric",
      year: "numeric",
    }),
  );

  $("#currentYear").text(today.getFullYear());

  $("#activityWeek").val(
    `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, "0")}-${String(today.getDate()).padStart(2, "0")}`,
  );
  $("#activityMonth").val(
    `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, "0")}`,
  );
  $("#activityYear").val(today.getFullYear());
  const updateActivityFields = () => {
    const period = $("#activityPeriod").val() || "month";
    $("[data-activity-field]").each(function () {
      $(this).prop("hidden", this.dataset.activityField !== period);
    });
  };
  $("#activityPeriod").on("change", updateActivityFields);
  $("#dashboardActivityFilters").on("submit", function (event) {
    event.preventDefault();
    loadDashboard();
  });
  updateActivityFields();

  loadDashboard();
  // Refresh database-backed booking/payment counts while the dashboard is open.
  setInterval(function () {
    if (!document.hidden) loadDashboard();
  }, 30000);

  // Refresh when the browser tab becomes active again.
  document.addEventListener("visibilitychange", function () {
    if (!document.hidden) {
      loadDashboard();
    }
  });

  // Manual refresh support.
  $(document).on("click", "[data-dashboard-refresh]", function () {
    loadDashboard();
  });

  $(document).on("click", ".sidebar-menu a.logout", async function (event) {
    event.preventDefault();
    if (await window.IslaUI.confirm("Are you sure you want to log out?", { confirmLabel: "Log out", cancelLabel: "Cancel" })) {
      window.location.href = this.href;
    }
  });
});

/* Isla De Amor â€” smooth theme switch motion. Kept inside existing page JS. */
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
   MERGED: Isla_Motion.js â€” scroll choreography and micro-interactions
   ============================================================ */
/* Isla De Amor â€” scroll choreography and micro-interactions */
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
/* Isla De Amor â€” smooth theme switch motion. Kept inside existing page JS. */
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
