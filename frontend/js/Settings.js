
/* ============================================================
   ISLA DE AMOR — SETTINGS JAVASCRIPT
   Complete • Consolidated • LocalStorage Connected

   FEATURES:
   1. Login protection
   2. Profile loading and saving
   3. Email synchronization with allUsers
   4. Current, new and confirm password validation
   5. Password changes synchronized with Login&Signup.js
   6. Notification and privacy preferences
   7. Save feedback and Cancel restoration
   8. Sidebar navigation and active section
   9. Scroll reveal animations
   10. My Profile integration
============================================================ */

document.addEventListener("DOMContentLoaded", () => {
    "use strict";

    /* ========================================================
       1. SELECTORS
    ======================================================== */

    const $ = (selector, parent = document) =>
        parent.querySelector(selector);

    const $$ = (selector, parent = document) =>
        [...parent.querySelectorAll(selector)];

    const getElement = id => document.getElementById(id);

    const LOGIN_PAGE = "Login.php";
    const PROFILE_API = "../../api/profile.php";
    let profileCsrfToken = "";
    let profileLoadPromise = null;

    const fullNameInput = getElement("fullName");
    const emailInput = getElement("email");
    const phoneInput = getElement("phone");
    const locationInput = getElement("location");

    const currentPasswordInput = getElement("currentPassword");
    const newPasswordInput = getElement("newPassword");
    const confirmPasswordInput = getElement("confirmPassword");

    const saveBtn = getElement("saveSettings");
    const cancelBtn = getElement("cancelSettings");

    const cards = $$(".settings-card");
    const toggles = $$(".toggle-box input[type='checkbox']");
    const sidebarLinks = $$(".sidebar-link[href^='#']");

    const notificationDefaults = {
        emailNotifications: true,
        smsNotifications: false,
        pushNotifications: true,
        marketingNotifications: false
    };

    const defaultSaveButtonHTML = saveBtn
        ? saveBtn.innerHTML
        : "";

    async function showSettingsMessage(title, description, isError = false) {
        if (!window.IslaDeleteConfirm?.confirm) return;
        await window.IslaDeleteConfirm.confirm({
            title,
            description,
            confirmLabel: "OK",
            requireWord: false,
            singleAction: true,
            dangerClass: isError ? "danger" : "",
            icon: isError
                ? '<span aria-hidden="true">!</span>'
                : '<span aria-hidden="true">✓</span>'
        });
    }

    /* ========================================================
       2. LOCALSTORAGE HELPERS
    ======================================================== */

    function readJSON(key, fallback = {}) {
        try {
            const stored = localStorage.getItem(key);

            return stored === null
                ? fallback
                : JSON.parse(stored);
        } catch (error) {
            console.error(`Unable to read ${key}.`, error);
            return fallback;
        }
    }

    function saveJSON(key, value) {
        try {
            localStorage.setItem(key, JSON.stringify(value));
            return true;
        } catch (error) {
            console.error(`Unable to save ${key}.`, error);
            return false;
        }
    }

    function normalizeEmail(email) {
        return String(email || "").trim().toLowerCase();
    }

    function getAuthUsers() {
        const users = readJSON("allUsers", []);

        return Array.isArray(users) ? users : null;
    }

    function findAuthUser(email, users = getAuthUsers()) {
        if (!Array.isArray(users)) {
            return null;
        }

        const normalizedEmail = normalizeEmail(email);

        return users.find(user =>
            normalizeEmail(user.email) === normalizedEmail
        ) || null;
    }

    function hasDuplicateEmail(email, users, excludedIndex = -1) {
        const normalizedEmail = normalizeEmail(email);

        return users.some((user, index) =>
            index !== excludedIndex &&
            normalizeEmail(user.email) === normalizedEmail
        );
    }

    /* ========================================================
       3. LOGIN PROTECTION
    ======================================================== */

    if (localStorage.getItem("isLoggedIn") !== "true") {
        window.IslaUI.redirect(LOGIN_PAGE, "Please log in first.", "warning");
        return;
    }

    let currentEmail = normalizeEmail(
        localStorage.getItem("userEmail")
    );

    if (!currentEmail) {
        window.IslaUI.redirect(LOGIN_PAGE, "Your account email could not be found. Please log in again.", "warning");
        return;
    }

    /* ========================================================
       API: load profile from MySQL (api/profile.php)
       localStorage stays as an instant cache, but the database
       is the source of truth. */
    async function loadProfileFromAPI() {
        try {
            const response = await fetch(PROFILE_API + "?load=1", {
                credentials: "same-origin",
                headers: { Accept: "application/json" }
            });
            const data = await response.json();
            if (!response.ok || !data || !data.success || data.signed_in !== true || !data.profile) {
                return;
            }
            profileCsrfToken = data.csrf_token || "";
            const profile = data.profile;
            localStorage.setItem("userName", profile.name || "");
            localStorage.setItem("userEmail", profile.email || "");
            localStorage.setItem("userPhone", profile.phone || "");
            localStorage.setItem("userLocation", profile.location || "");
            if (profile.notifications && typeof profile.notifications === "object" && Object.keys(profile.notifications).length) {
                saveJSON(`notificationSettings_${normalizeEmail(profile.email)}`, profile.notifications);
            }
            if (profile.privacy && typeof profile.privacy === "object") {
                saveJSON(`privacySettings_${normalizeEmail(profile.email)}`, profile.privacy);
            }
            currentEmail = normalizeEmail(profile.email || currentEmail);
            allUsers = readJSON("userData", {});
            userData = allUsers[currentEmail] || {};
            loadProfileInputs();
            loadNotificationPreferences();
            originalSnapshot = captureFormSnapshot();
        } catch (error) {
            console.warn("Profile could not be synced from the database:", error);
        }
    }

    profileLoadPromise = loadProfileFromAPI();

    /* ========================================================
       4. PROFILE DATA

       userData: existing profile storage
       allUsers: authentication storage used by Login&Signup.js
    ======================================================== */

    let allUsers = readJSON("userData", {});
    let userData = allUsers[currentEmail] || {};

    function getCurrentProfile() {
        return {
            fullName:
                userData.fullName ||
                userData.name ||
                localStorage.getItem("userName") ||
                "",

            email:
                userData.email ||
                localStorage.getItem("userEmail") ||
                currentEmail,

            phone:
                userData.phone ||
                localStorage.getItem("userPhone") ||
                "",

            location:
                userData.location ||
                localStorage.getItem("userLocation") ||
                ""
        };
    }

    function loadProfileInputs() {
        const profile = getCurrentProfile();

        if (fullNameInput) {
            fullNameInput.value = profile.fullName;
        }

        if (emailInput) {
            emailInput.value = profile.email;
        }

        if (phoneInput) {
            phoneInput.value = profile.phone;
        }

        if (locationInput) {
            locationInput.value = profile.location;
        }
    }

    /* ========================================================
       5. NOTIFICATION PREFERENCES
    ======================================================== */

    function getNotificationKey(email = currentEmail) {
        return `notificationSettings_${normalizeEmail(email)}`;
    }

    function loadNotificationPreferences() {
        const saved = readJSON(
            getNotificationKey(),
            notificationDefaults
        );

        toggles.forEach(toggle => {
            if (!toggle.id) return;

            if (
                saved &&
                Object.prototype.hasOwnProperty.call(saved, toggle.id)
            ) {
                toggle.checked = Boolean(saved[toggle.id]);
            } else if (
                Object.prototype.hasOwnProperty.call(
                    notificationDefaults,
                    toggle.id
                )
            ) {
                toggle.checked = notificationDefaults[toggle.id];
            }
        });
    }

    function getNotificationPreferences() {
        const preferences = {};

        toggles.forEach(toggle => {
            if (toggle.id) {
                preferences[toggle.id] = toggle.checked;
            }
        });

        return preferences;
    }

    /* ========================================================
       6. PRIVACY PREFERENCES
    ======================================================== */

    function getPrivacyKey(email = currentEmail) {
        return `privacySettings_${normalizeEmail(email)}`;
    }

    function getPrivacyPreferences(email = currentEmail) {
        return readJSON(getPrivacyKey(email), {});
    }

    /* ========================================================
       7. SHOW / HIDE PASSWORD
    ======================================================== */

    $$("button.password-toggle[data-target]").forEach(button => {
        button.addEventListener("click", () => {
            const input = getElement(button.dataset.target);

            if (!input) return;

            const showPassword = input.type === "password";

            input.type = showPassword ? "text" : "password";

            const icon = $("i", button);

            if (icon) {
                icon.classList.toggle("fa-eye", !showPassword);
                icon.classList.toggle("fa-eye-slash", showPassword);
            }

            button.setAttribute(
                "aria-label",
                `${showPassword ? "Hide" : "Show"} ${input.id}`
            );
        });
    });

    /* ========================================================
       8. VALIDATE PROFILE
    ======================================================== */

    function validateProfile() {
        const fullName = (fullNameInput?.value || "").trim();
        const email = normalizeEmail(emailInput?.value);

        if (!fullName) {
            window.IslaUI.notice("Full Name is required.");
            fullNameInput?.focus();
            return false;
        }

        if (!email) {
            window.IslaUI.notice("Email Address is required.");
            emailInput?.focus();
            return false;
        }

        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (!emailPattern.test(email)) {
            window.IslaUI.notice("Please enter a valid email address.");
            emailInput?.focus();
            return false;
        }

        return true;
    }

    /* ========================================================
       9. VALIDATE PASSWORD

       Checks the password in allUsers, the same account list
       used by Login&Signup.js.
    ======================================================== */

    function validatePasswordFields() {
        const currentPassword =
            currentPasswordInput?.value || "";

        const newPassword =
            newPasswordInput?.value || "";

        const confirmPassword =
            confirmPasswordInput?.value || "";

        // A current-password autofill alone must not block preference saves.
        if (!newPassword && !confirmPassword) {
            return {
                valid: true,
                newPassword: ""
            };
        }

        if (!currentPassword) {
            window.IslaUI.notice("Please enter your current password.");
            currentPasswordInput?.focus();
            return { valid: false };
        }

        if (!newPassword) {
            window.IslaUI.notice("Please enter your new password.");
            newPasswordInput?.focus();
            return { valid: false };
        }

        if (newPassword.length < 8) {
            window.IslaUI.notice("Your new password must contain at least 8 characters.");
            newPasswordInput?.focus();
            return { valid: false };
        }

        if (new TextEncoder().encode(newPassword).length > 72) {
            window.IslaUI.notice("Your new password must not exceed 72 bytes.");
            newPasswordInput?.focus();
            return { valid: false };
        }

        if (newPassword !== confirmPassword) {
            window.IslaUI.notice("Your new password and confirmation do not match.");
            confirmPasswordInput?.focus();
            return { valid: false };
        }

        if (newPassword === currentPassword) {
            window.IslaUI.notice("Your new password must be different from your current password.");
            newPasswordInput?.focus();
            return { valid: false };
        }

        // The server verifies the current password against password_hash.
        // Never compare or persist a plaintext password in browser storage.
        return {
            valid: true,
            newPassword
        };
    }

    /* ========================================================
       10. SAVE BUTTON FEEDBACK
    ======================================================== */

    function setSavingState(isSaving, html = defaultSaveButtonHTML) {
        if (!saveBtn) return;

        saveBtn.disabled = isSaving;
        saveBtn.style.opacity = isSaving ? "0.7" : "1";
        saveBtn.style.pointerEvents = isSaving ? "none" : "auto";
        saveBtn.innerHTML = html;
    }

    /* ========================================================
       11. SNAPSHOT FOR CANCEL
    ======================================================== */

    function captureFormSnapshot() {
        const fields = [
            fullNameInput,
            emailInput,
            phoneInput,
            locationInput,
            currentPasswordInput,
            newPasswordInput,
            confirmPasswordInput
        ];

        const values = {};

        fields.forEach(field => {
            if (field?.id) {
                values[field.id] = field.value;
            }
        });

        const notificationValues = {};

        toggles.forEach(toggle => {
            if (toggle.id) {
                notificationValues[toggle.id] = toggle.checked;
            }
        });

        return {
            fields: values,
            notifications: notificationValues
        };
    }

    let originalSnapshot = null;

    function restoreSnapshot() {
        if (!originalSnapshot) {
            loadProfileInputs();
            loadNotificationPreferences();

            [
                currentPasswordInput,
                newPasswordInput,
                confirmPasswordInput
            ].forEach(input => {
                if (input) input.value = "";
            });

            return;
        }

        Object.entries(originalSnapshot.fields).forEach(
            ([id, value]) => {
                const field = getElement(id);

                if (field) {
                    field.value = value;
                }
            }
        );

        Object.entries(originalSnapshot.notifications).forEach(
            ([id, checked]) => {
                const toggle = getElement(id);

                if (toggle) {
                    toggle.checked = checked;
                }
            }
        );
    }

    /* ========================================================
       12. SAVE PROFILE, LOGIN ACCOUNT AND SETTINGS

       Important:
       - allUsers is the login account list.
       - userData is the existing profile data object.
       - Password updates are saved into allUsers.
    ======================================================== */

    async function saveSettings() {
        if (!profileCsrfToken && profileLoadPromise) {
            await profileLoadPromise;
        }
        if (!validateProfile()) return;

        const passwordResult = validatePasswordFields();

        if (!passwordResult.valid) return;

        const newFullName = fullNameInput.value.trim();
        const newEmail = normalizeEmail(emailInput.value);
        const newPhone = (phoneInput?.value || "").trim();
        const newLocation = (locationInput?.value || "").trim();
        if (newEmail !== currentEmail) {
            window.IslaUI.notice("Your account email cannot be changed from Settings.");
            emailInput?.focus();
            return;
        }

        const notifications = getNotificationPreferences();
        const privacy = getPrivacyPreferences();

        setSavingState(
            true,
            '<i class="fas fa-spinner fa-spin"></i> Saving...'
        );

        try {
            if (!profileCsrfToken) {
                throw new Error("Your secure session is unavailable. Refresh this page and sign in again.");
            }

            const profileBody = new URLSearchParams();
            profileBody.set("action", "update");
            profileBody.set("name", newFullName);
            profileBody.set("phone", newPhone);
            profileBody.set("location", newLocation);
            profileBody.set("notifications", JSON.stringify(notifications));
            profileBody.set("privacy", JSON.stringify(privacy));
            if (passwordResult.newPassword) {
                profileBody.set("currentPassword", currentPasswordInput.value);
                profileBody.set("newPassword", passwordResult.newPassword);
            }

            const apiResponse = await fetch(PROFILE_API, {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded",
                    "X-CSRF-Token": profileCsrfToken,
                    Accept: "application/json"
                },
                body: profileBody.toString()
            });
            const apiResult = await apiResponse.json();
            if (!apiResponse.ok || !apiResult || !apiResult.success) {
                throw new Error((apiResult && apiResult.message) || "Settings could not be saved to the database.");
            }

            const newUserData = {
                ...(userData || {}),
                fullName: newFullName,
                name: newFullName,
                email: newEmail,
                phone: newPhone,
                location: newLocation
            };

            let cacheSaved = true;
            try {
                localStorage.setItem("userName", newFullName);
                localStorage.setItem("userEmail", newEmail);
                localStorage.setItem("userPhone", newPhone);
                localStorage.setItem("userLocation", newLocation);
                cacheSaved = saveJSON("notificationSettings_" + newEmail, notifications) && cacheSaved;
                cacheSaved = saveJSON("privacySettings_" + newEmail, privacy) && cacheSaved;

                const latestProfileData = readJSON("userData", {});
                if (latestProfileData && typeof latestProfileData === "object" && !Array.isArray(latestProfileData)) {
                    latestProfileData[newEmail] = newUserData;
                    cacheSaved = saveJSON("userData", latestProfileData) && cacheSaved;
                    allUsers = latestProfileData;
                }

                const authUsers = getAuthUsers();
                if (Array.isArray(authUsers)) {
                    const authIndex = authUsers.findIndex(user => normalizeEmail(user.email) === newEmail);
                    if (authIndex >= 0) {
                        authUsers[authIndex] = { ...authUsers[authIndex], name: newFullName };
                        cacheSaved = saveJSON("allUsers", authUsers) && cacheSaved;
                    }
                }
            } catch (cacheError) {
                cacheSaved = false;
                console.warn("Settings were saved to the account but the browser cache could not be updated.", cacheError);
            }

            userData = newUserData;
            Promise.resolve(window.IslaGlobalNotifications?.refresh?.()).catch(error => {
                console.warn("Notification preferences were saved, but the notification center did not refresh.", error);
            });
            [
                currentPasswordInput,
                newPasswordInput,
                confirmPasswordInput
            ].forEach(input => {
                if (input) input.value = "";
            });

            setSavingState(false, '<i class="fas fa-circle-check"></i> Saved!');
            originalSnapshot = captureFormSnapshot();
            window.setTimeout(() => setSavingState(false), 1800);
            await showSettingsMessage(
                "Settings Saved",
                cacheSaved
                    ? "Your account settings have been saved."
                    : "Your account settings were saved, but this browser could not update its local cache."
            );
        } catch (error) {
            console.error("Unable to save account settings.", error);
            await showSettingsMessage(
                "Settings Not Saved",
                error.message || "Something went wrong while saving. Please try again.",
                true
            );
            setSavingState(false);
        }
    }

    if (saveBtn) {
        saveBtn.addEventListener("click", saveSettings);
    }

    /* ========================================================
       13. CANCEL BUTTON
    ======================================================== */

    if (cancelBtn) {
        cancelBtn.addEventListener("click", () => {
            restoreSnapshot();
            window.IslaUI.notice("Unsaved changes have been discarded.");
        });
    }

    /* ========================================================
       14. LIVE NOTIFICATION FEEDBACK
    ======================================================== */

    toggles.forEach(toggle => {
        toggle.addEventListener("change", () => {
            console.info(
                `${toggle.name || toggle.id}: ` +
                `${toggle.checked ? "Enabled" : "Disabled"}`
            );
        });
    });

    /* ========================================================
       15. SIDEBAR NAVIGATION
    ======================================================== */

    sidebarLinks.forEach(link => {
        link.addEventListener("click", event => {
            const targetId = link.getAttribute("href");

            if (!targetId || !targetId.startsWith("#")) return;

            const target = getElement(targetId.slice(1));

            if (!target) return;

            event.preventDefault();

            sidebarLinks.forEach(item => {
                item.classList.remove("active");
                item.removeAttribute("aria-current");
            });

            link.classList.add("active");
            link.setAttribute("aria-current", "location");

            target.scrollIntoView({
                behavior: "smooth",
                block: "start"
            });

            if (history.replaceState) {
                history.replaceState(null, "", targetId);
            }
        });
    });

    /* ========================================================
       16. ACTIVE SECTION WHILE SCROLLING
    ======================================================== */

    if ("IntersectionObserver" in window) {
        const sectionObserver = new IntersectionObserver(
            entries => {
                const visibleEntries = entries
                    .filter(entry => entry.isIntersecting)
                    .sort(
                        (a, b) =>
                            b.intersectionRatio - a.intersectionRatio
                    );

                if (!visibleEntries.length) return;

                const activeId = visibleEntries[0].target.id;

                sidebarLinks.forEach(link => {
                    const matches =
                        link.getAttribute("href") === `#${activeId}`;

                    link.classList.toggle("active", matches);

                    if (matches) {
                        link.setAttribute("aria-current", "location");
                    } else {
                        link.removeAttribute("aria-current");
                    }
                });
            },
            {
                rootMargin: "-15% 0px -65% 0px",
                threshold: [0.1, 0.25, 0.5]
            }
        );

        cards.forEach(card => {
            if (card.id) sectionObserver.observe(card);
        });
    }

    /* ========================================================
       17. SCROLL REVEAL
    ======================================================== */

    if ("IntersectionObserver" in window) {
        const revealObserver = new IntersectionObserver(
            entries => {
                entries.forEach(entry => {
                    if (!entry.isIntersecting) return;

                    entry.target.style.opacity = "1";
                    entry.target.style.transform = "translateY(0)";

                    revealObserver.unobserve(entry.target);
                });
            },
            { threshold: 0 }
        );

        cards.forEach(card => {
            card.style.opacity = "0";
            card.style.transform = "translateY(24px)";
            card.style.transition =
                "opacity 0.6s ease, transform 0.6s ease";

            revealObserver.observe(card);
        });
    } else {
        cards.forEach(card => {
            card.style.opacity = "1";
            card.style.transform = "translateY(0)";
        });
    }

    /* ========================================================
       18. INITIALIZE SETTINGS
    ======================================================== */

    loadProfileInputs();
    loadNotificationPreferences();
    getPrivacyPreferences();

    originalSnapshot = captureFormSnapshot();

    if (window.location.hash) {
        const target = $(window.location.hash);

        if (target?.classList.contains("settings-card")) {
            sidebarLinks.forEach(link => {
                const active =
                    link.getAttribute("href") === window.location.hash;

                link.classList.toggle("active", active);

                if (active) {
                    link.setAttribute("aria-current", "location");
                } else {
                    link.removeAttribute("aria-current");
                }
            });
        }
    }

    console.info("Isla De Amor Settings initialized successfully.");
});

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
/* Isla De Amor — customer notification center (kept in this page script). */
(() => {
  if (window.IslaGlobalNotifications) return;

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

/* ============================================================
   END OF SETTINGS.JS (with Frontend_Polish.js + Isla_Motion.js merged)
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
    if (event.key !== 'adminTheme' && !event.key?.startsWith('islaTheme:user-')) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.body.classList.add('theme-transitioning');
    if (timer) window.clearTimeout(timer);
    timer = window.setTimeout(function(){ document.body.classList.remove('theme-transitioning'); timer = 0; }, 760);
  });
})();



/* Frontend Settings theme controller — single delegated handler.
   Uses the same islaTheme key as the other customer pages. */
(function () {
    'use strict';
    var STORAGE_KEY = 'islaTheme:user-' + (localStorage.getItem('currentUserId') || 'guest');

    function readTheme() {
        try {
            return localStorage.getItem(STORAGE_KEY) === 'dark' ? 'dark' : 'light';
        } catch (error) {
            return 'light';
        }
    }

    function applyTheme(theme, persist) {
        var dark = theme === 'dark';
        var body = document.body;
        if (!body) return;

        body.classList.toggle('dark-mode', dark);
        body.classList.toggle('light-mode', !dark);
        body.setAttribute('data-theme', dark ? 'dark' : 'light');

        var toggle = document.getElementById('pageThemeToggle');
        if (toggle) {
            toggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
            toggle.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
            var icon = toggle.querySelector('.page-theme-icon');
            if (icon) {
                icon.innerHTML = dark
                    ? '<i class="fa-regular fa-sun" aria-hidden="true"></i>'
                    : '<i class="fa-regular fa-moon" aria-hidden="true"></i>';
            }
        }

        var meta = document.querySelector('meta[name="theme-color"]');
        if (meta) meta.setAttribute('content', dark ? '#071c2b' : '#fffaf7');

        if (persist) {
            try { localStorage.setItem(STORAGE_KEY, dark ? 'dark' : 'light'); } catch (error) {}
        }
    }

    function initialize() {
        applyTheme(readTheme(), false);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize, { once: true });
    } else {
        initialize();
    }

    /* Delegation guarantees the toggle still works if markup is re-rendered. */
    document.addEventListener('click', function (event) {
        var toggle = event.target && event.target.closest
            ? event.target.closest('#pageThemeToggle')
            : null;
        if (!toggle) return;
        event.preventDefault();
        var next = document.body.classList.contains('dark-mode') ? 'light' : 'dark';
        applyTheme(next, true);
    });

    window.addEventListener('storage', function (event) {
        if (event.key === STORAGE_KEY) applyTheme(readTheme(), false);
    });
})();
