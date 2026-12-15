/* ============================================================
   ISLA DE AMOR — ADMIN LOGIN INTERACTIONS
   File: ADMIN/js/Admin_Login.js
   ============================================================ */

document.addEventListener("DOMContentLoaded", () => {
  "use strict";

  fetch("../../api/homepage_content.php", {
    credentials: "same-origin",
    headers: { Accept: "application/json" },
  })
    .then((response) => {
      if (!response.ok) throw new Error("Login page content could not be loaded.");
      return response.json();
    })
    .then((data) => {
      if (!data.success || !data.settings) {
        throw new Error(data.message || "Login page content is unavailable.");
      }
      document.querySelectorAll("[data-login-content]").forEach((element) => {
        const value = data.settings[element.dataset.loginContent];
        if (typeof value === "string") element.textContent = value;
      });
    })
    .catch((error) => console.warn("Could not load editable login page content.", error));

  // --------------------------------------------------------
  // ELEMENTS
  // --------------------------------------------------------

  const loginForm = document.getElementById("adminLoginForm");

  const passwordInput = document.getElementById("password");

  const togglePassword = document.getElementById("togglePassword");

  const loginButton = document.getElementById("loginButton");

  const emailInput = document.getElementById("email");
  const formPanel = document.querySelector(".form-panel");

  if (formPanel && loginForm) {
    loginForm.addEventListener("input", () => {
      formPanel.classList.remove("has-login-error");
    });
  }

  // --------------------------------------------------------
  // PASSWORD VISIBILITY
  // --------------------------------------------------------

  if (passwordInput && togglePassword) {
    togglePassword.addEventListener("click", () => {
      const isPassword = passwordInput.type === "password";

      passwordInput.type = isPassword ? "text" : "password";

      togglePassword.innerHTML = isPassword
        ? '<i class="fa-regular fa-eye-slash"></i>'
        : '<i class="fa-regular fa-eye"></i>';

      togglePassword.setAttribute(
        "aria-label",
        isPassword ? "Hide password" : "Show password",
      );

      togglePassword.setAttribute("aria-pressed", String(isPassword));

      passwordInput.focus();
    });
  }

  // --------------------------------------------------------
  // EMAIL NORMALIZATION
  // --------------------------------------------------------

  if (emailInput) {
    emailInput.addEventListener("blur", () => {
      emailInput.value = emailInput.value.trim();
    });
  }

  // --------------------------------------------------------
  // INPUT FOCUS INTERACTIONS
  // --------------------------------------------------------

  document.querySelectorAll(".input-wrapper input").forEach((input) => {
    const wrapper = input.closest(".input-wrapper");

    if (!wrapper) return;

    input.addEventListener("focus", () => {
      wrapper.classList.add("is-focused");
    });

    input.addEventListener("blur", () => {
      wrapper.classList.remove("is-focused");
    });
  });

  // --------------------------------------------------------
  // LOGIN FORM SUBMISSION
  // --------------------------------------------------------

  if (loginForm && loginButton) {
    loginForm.addEventListener("submit", (event) => {
      // Let the browser validate required fields first.
      if (!loginForm.checkValidity()) {
        return;
      }

      // Prevent accidental multiple submissions.
      if (loginButton.classList.contains("is-loading")) {
        event.preventDefault();
        return;
      }

      loginButton.classList.add("is-loading");

      loginButton.disabled = true;

      const buttonText = loginButton.querySelector(".button-text");

      if (buttonText) {
        buttonText.textContent = "Authenticating...";
      }
    });
  }

  // --------------------------------------------------------
  // AMBIENT POINTER EFFECT
  // --------------------------------------------------------

  const ambientBackground = document.querySelector(".ambient-background");

  const supportsFinePointer = window.matchMedia(
    "(hover: hover) and (pointer: fine)",
  ).matches;

  if (ambientBackground && supportsFinePointer) {
    let pointerFrame = null;

    document.addEventListener("mousemove", (event) => {
      if (pointerFrame !== null) {
        cancelAnimationFrame(pointerFrame);
      }

      pointerFrame = requestAnimationFrame(() => {
        const x = (event.clientX / window.innerWidth) * 100;

        const y = (event.clientY / window.innerHeight) * 100;

        ambientBackground.style.setProperty("--pointer-x", `${x}%`);

        ambientBackground.style.setProperty("--pointer-y", `${y}%`);

        pointerFrame = null;
      });
    });
  }

  // --------------------------------------------------------
  // BUTTON KEYBOARD ACCESSIBILITY
  // --------------------------------------------------------

  if (togglePassword) {
    togglePassword.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && passwordInput) {
        passwordInput.type = "password";

        togglePassword.innerHTML = '<i class="fa-regular fa-eye"></i>';

        togglePassword.setAttribute("aria-label", "Show password");

        togglePassword.setAttribute("aria-pressed", "false");
      }
    });
  }
});

(function () {
  "use strict";
  if (window.__islaAdminTopographyInit) return;
  window.__islaAdminTopographyInit = true;
  const b = document.body;
  const dark = () =>
    b.classList.contains("dark-mode") ||
    localStorage.getItem("adminTheme") === "dark";
  if (dark()) b.classList.add("dark-mode");
  const c = document.createElement("canvas");
  c.id = "admin-topography-bg";
  c.className = "admin-topography-bg";
  c.setAttribute("aria-hidden", "true");
  b.prepend(c);
  const x = c.getContext("2d", { alpha: true });
  if (!x) return;
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
  let w = 0,
    h = 0,
    t = 0,
    raf = 0,
    last = 0,
    visible = !document.hidden;
  function paint() {
    const d = Math.min(devicePixelRatio || 1, 1.25);
    w = innerWidth;
    h = innerHeight;
    c.width = Math.round(w * d);
    c.height = Math.round(h * d);
    c.style.width = w + "px";
    c.style.height = h + "px";
    x.setTransform(d, 0, 0, d, 0, 0);
    x.clearRect(0, 0, w, h);
    const isDark = dark(),
      line = isDark ? "101,184,203" : "199,166,106",
      accent = isDark ? "225,189,121" : "184,92,120",
      s = Math.max(25, Math.min(34, w / 34)),
      nx = Math.ceil(w / s) + 1,
      ny = Math.ceil(h / s) + 1,
      v = new Float32Array(nx * ny),
      f = (a, z) =>
        Math.sin(a * 0.34 + t) * 0.48 +
        Math.cos(z * 0.31 - t * 0.72) * 0.42 +
        Math.sin((a + z) * 0.19 + t * 0.42) * 0.34 +
        Math.cos((a - z) * 0.16 - t * 0.3) * 0.26;
    for (let j = 0; j < ny; j++)
      for (let i = 0; i < nx; i++) v[j * nx + i] = f(i * 0.82, j * 0.82);
    [
      -1.05, -0.84, -0.63, -0.42, -0.21, 0, 0.21, 0.42, 0.63, 0.84, 1.05,
    ].forEach((q, k) => {
      x.beginPath();
      for (let j = 0; j < ny - 1; j++)
        for (let i = 0; i < nx - 1; i++) {
          const px = i * s,
            py = j * s,
            a = [
              v[j * nx + i],
              v[j * nx + i + 1],
              v[(j + 1) * nx + i + 1],
              v[(j + 1) * nx + i],
            ],
            p = [
              [px, py],
              [px + s, py],
              [px + s, py + s],
              [px, py + s],
            ],
            hits = [];
          for (let e = 0; e < 4; e++) {
            const n = (e + 1) % 4;
            if (a[e] < q !== a[n] < q) {
              const r = (q - a[e]) / (a[n] - a[e]);
              hits.push([
                p[e][0] + (p[n][0] - p[e][0]) * r,
                p[e][1] + (p[n][1] - p[e][1]) * r,
              ]);
            }
          }
          for (let z = 0; z + 1 < hits.length; z += 2) {
            x.moveTo(...hits[z]);
            x.lineTo(...hits[z + 1]);
          }
        }
      const major = k % 5 === 0;
      x.strokeStyle = `rgba(${major ? accent : line},${isDark ? (major ? 0.18 : 0.17) : major ? 0.18 : 0.16})`;
      x.lineWidth = major ? 1.15 : 0.8;
      x.stroke();
    });
  }
  function loop(n) {
    raf = 0;
    if (!visible || reduce) return;
    if (n - last > 42) {
      last = n;
      t += 0.0038;
      paint();
    }
    raf = requestAnimationFrame(loop);
  }
  function wake() {
    if (!reduce && visible && !raf) raf = requestAnimationFrame(loop);
  }
  function sync() {
    if (localStorage.getItem("adminTheme") === "dark")
      b.classList.add("dark-mode");
    else b.classList.remove("dark-mode");
    if (!reduce) t += 0.2;
    paint();
    wake();
  }
  addEventListener("resize", paint, { passive: true });
  addEventListener("admin:themechange", sync);
  addEventListener("storage", (e) => {
    if (e.key === "adminTheme") sync();
  });
  document.addEventListener("visibilitychange", () => {
    visible = !document.hidden;
    if (visible) wake();
    else if (raf) cancelAnimationFrame(raf);
    raf = 0;
  });
  new MutationObserver(paint).observe(b, {
    attributes: true,
    attributeFilter: ["class"],
  });
  paint();
  wake();
})();

/* Migrated from Isla_Motion.js: shared admin-login motion effects */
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


    (() => {
      'use strict';

      const sidebar = document.getElementById('adminSidebar');
      const toggle = document.querySelector('.sidebar-toggle');
      const backdrop = document.querySelector('.sidebar-backdrop');

      if (!sidebar || !toggle || !backdrop) {
        return;
      }

      // Keep the unread-message badge consistent across every admin page.
      let messageBadgeRequest = 0;
      let lastAppliedMessageBadgeRequest = 0;
      function refreshAdminMessageBadge() {
        const requestId = ++messageBadgeRequest;
        fetch('../../api/contact.php?action=list_threads', {
            credentials: 'same-origin',
            headers: {
              Accept: 'application/json'
            }
          })
          .then(response => response.json())
          .then(result => {
            if (!result || !result.success || !Array.isArray(result.threads)) return;
            if (requestId < lastAppliedMessageBadgeRequest) return;
            lastAppliedMessageBadgeRequest = requestId;
            const unread = result.threads.reduce((total, thread) =>
              total + (thread.status === 'archived' ? 0 : Number(thread.unread_count || 0)), 0);
            document.querySelectorAll('.message-badge').forEach(badge => {
              badge.textContent = unread > 99 ? '99+' : String(unread);
              badge.hidden = unread < 1;
            });
          })
          .catch(() => {});
      }

      refreshAdminMessageBadge();

      // Refresh when returning to the tab and when the message nav is used.
      document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refreshAdminMessageBadge();
      });

      document.querySelectorAll('.sidebar-menu a[href*="Message.php"]').forEach(link => {
        link.addEventListener('click', refreshAdminMessageBadge);
      });

      window.setInterval(() => {
        if (!document.hidden) refreshAdminMessageBadge();
      }, 30000);

      const mobileBreakpoint = 1023.98;

      const isMobile = () => {
        return window.innerWidth <= mobileBreakpoint;
      };

      const setOpen = open => {
        const shouldOpen = Boolean(open) && isMobile();

        document.body.classList.toggle(
          'sidebar-open',
          shouldOpen
        );

        document.body.style.overflow = shouldOpen ? 'hidden' : '';

        toggle.setAttribute(
          'aria-expanded',
          String(shouldOpen)
        );

        toggle.setAttribute(
          'aria-label',
          shouldOpen ?
          'Close admin navigation' :
          'Open admin navigation'
        );

        backdrop.hidden = !shouldOpen;
      };

      toggle.addEventListener('click', () => {
        const currentlyOpen =
          toggle.getAttribute('aria-expanded') === 'true';

        setOpen(!currentlyOpen);
      });

      backdrop.addEventListener('click', () => {
        setOpen(false);
      });

      sidebar.addEventListener('click', event => {
        const link = event.target.closest('a');

        if (link) {
          setOpen(false);
        }
      });

      document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
          setOpen(false);
        }
      });

      window.addEventListener('resize', () => {
        if (!isMobile()) {
          setOpen(false);
        }
      });

      // Initial state.
      setOpen(false);
    })();

    /* Isla De Amor — smooth theme switch motion. Kept inside existing page JS. */
    (function() {
      if (window.__idaSmoothThemeMotionInstalled) return;
      window.__idaSmoothThemeMotionInstalled = true;
      var timer = 0;
      document.addEventListener('click', function(event) {
        var toggle = event.target && event.target.closest && event.target.closest('#themeToggle, #pageThemeToggle, #guestThemeToggle, .theme-toggle, [data-theme-toggle]');
        if (!toggle) return;
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        document.body.classList.add('theme-transitioning');
        if (timer) window.clearTimeout(timer);
        timer = window.setTimeout(function() {
          document.body.classList.remove('theme-transitioning');
          timer = 0;
        }, 760);
      }, true);
      window.addEventListener('storage', function(event) {
        if (event.key !== 'islaTheme' && event.key !== 'adminTheme') return;
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        document.body.classList.add('theme-transitioning');
        if (timer) window.clearTimeout(timer);
        timer = window.setTimeout(function() {
          document.body.classList.remove('theme-transitioning');
          timer = 0;
        }, 760);
      });
    })();


    /* Shared admin theme controller + animated ocean topography for every admin page.
       One delegated click handler prevents pages from toggling the theme twice. */
    (function() {
      'use strict';
      if (window.__islaAdminSharedVisuals) return;
      window.__islaAdminSharedVisuals = true;
      const body = document.body,
        key = 'adminTheme';

      function getButton() {
        return document.querySelector('.admin-page-header .theme-toggle, .logout-theme-toggle');
      }

      function applyTheme() {
        const dark = localStorage.getItem(key) === 'dark';
        body.classList.toggle('dark-mode', dark);
        body.classList.toggle('light-mode', !dark);
        const btn = getButton();
        if (btn) {
          btn.innerHTML = '<i class="fa-solid ' + (dark ? 'fa-sun' : 'fa-moon') + '" aria-hidden="true"></i><span>' + (dark ? 'Light mode' : 'Dark mode') + '</span>';
          btn.setAttribute('aria-pressed', String(dark));
          btn.setAttribute('title', dark ? 'Switch to light mode' : 'Switch to dark mode');
        }
      }

      function ensureToggle() {
        const header = document.querySelector('.admin-page-header');
        if (!header) return;
        const existing = header.querySelectorAll('.theme-toggle');
        existing.forEach((btn, index) => {
          if (index > 0) btn.remove();
        });
        if (header.querySelector('.theme-toggle')) return;
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'theme-toggle';
        btn.setAttribute('aria-label', 'Toggle light and dark mode');
        header.appendChild(btn);
      }
      ensureToggle();
      applyTheme();
      document.addEventListener('click', function(event) {
        const btn = event.target.closest('.admin-page-header .theme-toggle, .logout-theme-toggle');
        if (!btn) return;
        localStorage.setItem(key, body.classList.contains('dark-mode') ? 'light' : 'dark');
        applyTheme();
        window.dispatchEvent(new Event('admin:themechange'));
      });
      window.addEventListener('storage', event => {
        if (event.key === key) applyTheme();
      });
      window.addEventListener('admin:themechange', applyTheme);
    })();
