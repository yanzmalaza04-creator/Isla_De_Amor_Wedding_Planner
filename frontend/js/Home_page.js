/* ============================================================
   ISLA DE AMOR — HOMEPAGE JAVASCRIPT
   Luxury Romantic Wedding Planner
   Rose Pink • Champagne Gold • Ivory

   COMPLETE CORRECTED VERSION

   Features:
   - Shared light/dark theme
   - Account / heart dropdown menu
   - Logout confirmation
   - Floating search with live results
   - Login guard for booking links
   - Smooth scrolling and hover effects
   - Statistics counters and floating hearts
   - Welcome loader
   - Wedding expo countdown
   - Silver, Gold and Diamond package selection
   - Couple booking status
   - Favorites using localStorage
   - Newsletter demo
   - Back-to-top button
   - Scroll reveal animations
   - Active navigation and keyboard accessibility

   IMPORTANT:
   1. Load this file only once on the Homepage.
   2. Keep existing HTML IDs and localStorage keys.
   3. Never delete bookings, allUsers, or adminServices.
   4. Services.js should handle Services-page-specific behavior.
============================================================ */

"use strict";

    // Resolve Login.php from the project root, independent of the current page URL.
    const ISLA_APP_ROOT = window.location.pathname.split("/frontend/")[0];
    const ISLA_LOGIN_URL = ISLA_APP_ROOT + "/frontend/pages/Login.php";

(function () {
    if (window.__islaHomeInitialized) {
        console.info("Isla De Amor Homepage JS already initialized.");
        return;
    }

    window.__islaHomeInitialized = true;

    function initHomePage() {

        /* ====================================================
           1. HELPERS
        ==================================================== */

        const qs = (selector, parent = document) =>
            parent.querySelector(selector);

        const qsa = (selector, parent = document) =>
            Array.from(parent.querySelectorAll(selector));

        const reducedMotion = window.matchMedia(
            "(prefers-reduced-motion: reduce)"
        ).matches;

        function readStorage(key, fallback = null) {
            try {
                const value = localStorage.getItem(key);
                return value === null ? fallback : value;
            } catch (error) {
                console.warn("Unable to read storage:", key, error);
                return fallback;
            }
        }

        function writeStorage(key, value) {
            try {
                localStorage.setItem(key, String(value));
                return true;
            } catch (error) {
                console.warn("Unable to save storage:", key, error);
                return false;
            }
        }

        function readJSON(key, fallback = []) {
            try {
                const raw = readStorage(key, null);

                if (raw === null) {
                    return fallback;
                }

                const parsed = JSON.parse(raw);
                return parsed ?? fallback;
            } catch (error) {
                console.warn("Invalid stored JSON:", key, error);
                return fallback;
            }
        }

        function isLoggedIn() {
            return readStorage("isLoggedIn") === "true";
        }

        function getUserName() {
            return readStorage("userName", "My Account") || "My Account";
        }

        function getUserEmail() {
            return (readStorage("userEmail", "") || "").trim();
        }

        function getCurrentPage() {
            return (
                window.location.pathname.split("/").pop() ||
                "Index.php"
            ).toLowerCase();
        }

        function showMessage(message) {
            window.IslaUI.notice(message);
        }

        function escapeHTML(value) {
            return String(value)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        /* ====================================================
           2. SHARED LIGHT / DARK THEME
           Shared localStorage key: islaTheme
        ==================================================== */

        const THEME_KEY = "islaTheme:user-" + (localStorage.getItem("currentUserId") || "guest");
        const themeToggle = qs("#themeToggle, #pageThemeToggle");
        const themeIcon = qs("#themeIcon, #pageThemeToggle .page-theme-icon");

        function applyTheme(theme, save = false) {
            const selected = theme === "dark" ? "dark" : "light";
            const isDark = selected === "dark";

            document.body.classList.toggle("dark-mode", isDark);
            document.body.classList.toggle("light-mode", !isDark);

            if (themeIcon) {
                themeIcon.innerHTML = isDark
                    ? '<i class="fa-regular fa-sun" aria-hidden="true"></i>'
                    : '<i class="fa-regular fa-moon" aria-hidden="true"></i>';

                themeIcon.setAttribute("aria-hidden", "true");
            }

            if (themeToggle) {
                themeToggle.setAttribute(
                    "aria-pressed",
                    String(isDark)
                );

                themeToggle.setAttribute(
                    "aria-label",
                    isDark ? "Switch to light mode" : "Switch to dark mode"
                );

                themeToggle.title = isDark
                    ? "Switch to Light Mode"
                    : "Switch to Dark Mode";
            }

            if (save) {
                writeStorage(THEME_KEY, selected);
            }

            document.dispatchEvent(
                new CustomEvent("islaThemeChanged", {
                    detail: { theme: selected }
                })
            );
        }

        applyTheme(readStorage(THEME_KEY, "light"));

        themeToggle?.addEventListener("click", function () {
            const nextTheme = document.body.classList.contains("dark-mode")
                ? "light"
                : "dark";

            applyTheme(nextTheme, true);
        });


/* ====================================================
   3. ACCOUNT / HEART MENU
   ISLA DE AMOR — JQUERY + BOOTSTRAP 5
==================================================== */

(function ($, window, document) {
    "use strict";

    if (!$) {
        console.error("Isla De Amor Account Menu requires jQuery.");
        return;
    }

    const accountToggleSelector =
        "#menuToggle, #heartMenuToggle, #accountToggle, .heart-menu-toggle, .account-toggle";

    const $menuToggle = $(accountToggleSelector).first();
    const $menuDropdown = $("#menuDropdown, .heart-menu-dropdown").first();
    const $profileButton = $(".profile-img").first();
    const $profileDropdown = $(".profile-dropdown").first();

    function accountIsLoggedIn() {
        if (typeof window.isLoggedIn === "function") {
            return Boolean(window.isLoggedIn());
        }
        return localStorage.getItem("isLoggedIn") === "true";
    }

    function accountUserName() {
        if (typeof window.getUserName === "function") {
            return window.getUserName() || "User";
        }
        return localStorage.getItem("userName") || "User";
    }

    function accountEscapeHTML(value) {
        if (typeof window.escapeHTML === "function") {
            return window.escapeHTML(String(value ?? ""));
        }
        return String(value ?? "").replace(/[&<>"']/g, function (character) {
            return ({
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#39;"
            })[character];
        });
    }

    function createAccountLinks() {
        if (!accountIsLoggedIn()) {
            return `
                <a href="${ISLA_LOGIN_URL}" class="dropdown-item">
                    <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                    <span>Sign In / Register</span>
                </a>
            `;
        }

        const safeName = accountEscapeHTML(accountUserName());

        return `
            <div class="dropdown-user">
                <span class="dropdown-avatar">
                    <i class="fa-regular fa-user" aria-hidden="true"></i>
                </span>
                <div class="dropdown-user-info">
                    <strong>${safeName}</strong>
                    <small>Welcome to Isla De Amor</small>
                </div>
            </div>

            <div class="dropdown-divider"></div>

            <a href="My_profile.php" class="dropdown-item">
                <i class="fa-regular fa-user" aria-hidden="true"></i>
                <span>My Profile</span>
            </a>

            <a href="My_bookings.php" class="dropdown-item">
                <i class="fa-regular fa-calendar-check" aria-hidden="true"></i>
                <span>My Bookings</span>
            </a>

            <a href="Settings.php" class="dropdown-item">
                <i class="fa-solid fa-gear" aria-hidden="true"></i>
                <span>Settings</span>
            </a>

            <a href="Favorites.php" class="dropdown-item">
                <i class="fa-regular fa-heart" aria-hidden="true"></i>
                <span>My Favorites</span>
            </a>

            <a href="Wedding_Invitation.php"
               class="dropdown-item"
               id="openWeddingInvitation">
                <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                <span>Wedding Invitation</span>
            </a>

            <div class="dropdown-divider"></div>

            <a href="Logout.php"
               class="dropdown-item logout-item"
               id="logoutBtn"
               data-logout="true">
                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                <span>Logout</span>
            </a>
        `;
    }

    function closeAccountMenu() {
        if ($menuDropdown.length) {
            $menuDropdown
                .removeClass("active show")
                .attr("aria-hidden", "true")
                .css("display", "none");
        }
        $menuToggle.attr("aria-expanded", "false");
    }

    function closeProfileMenu() {
        if ($profileDropdown.length) {
            $profileDropdown.hide().attr("aria-hidden", "true");
        }
        $profileButton.attr("aria-expanded", "false");
    }

    function openAccountMenu() {
        closeProfileMenu();

        if ($menuDropdown.length) {
            $menuDropdown
                .addClass("active")
                .removeClass("show")
                .attr("aria-hidden", "false")
                .css("display", "block");
        }

        $menuToggle.attr("aria-expanded", "true");
    }

    function renderAccountMenu() {
        const loggedIn = accountIsLoggedIn();

        if ($menuDropdown.length) {
            $menuDropdown.html(createAccountLinks());
        }
        if ($profileDropdown.length) {
            $profileDropdown.html(createAccountLinks());
        }

        if ($menuToggle.length) {
            $menuToggle.html(loggedIn
                ? '<i class="fa-regular fa-heart" aria-hidden="true"></i>'
                : '<i class="fa-regular fa-user" aria-hidden="true"></i>'
            );

            $menuToggle.attr({
                "aria-label": loggedIn ? "Open my account menu" : "Sign in or register",
                "aria-expanded": "false"
            });

            if ($menuDropdown.attr("id")) {
                $menuToggle.attr("aria-controls", $menuDropdown.attr("id"));
            }
        }


        closeAccountMenu();
        closeProfileMenu();
    }

    function toggleAccountMenu(event) {
        event.preventDefault();
        event.stopPropagation();

        if ($menuDropdown.hasClass("active")) {
            closeAccountMenu();
        } else {
            openAccountMenu();
        }
    }

    window.createAccountLinks = createAccountLinks;
    window.renderAccountMenu = renderAccountMenu;
    window.openAccountMenu = openAccountMenu;
    window.closeAccountMenu = closeAccountMenu;
    window.closeProfileMenu = closeProfileMenu;
    window.refreshIslaAccountMenu = renderAccountMenu;


    renderAccountMenu();


    $(document)
        .off("click.islaHomeAccount", accountToggleSelector)
        .on("click.islaHomeAccount", accountToggleSelector, toggleAccountMenu);


    $(document)
        .off("click.islaHomeProfile", ".profile-img")
        .on("click.islaHomeProfile", ".profile-img", function (event) {
            event.preventDefault();
            event.stopPropagation();

            if (!accountIsLoggedIn()) {
                window.location.href = ISLA_LOGIN_URL;
                return;
            }

            if (!$profileDropdown.length) return;

            const opening = $profileDropdown.css("display") === "none";
            closeAccountMenu();

            if (opening) {
                $profileDropdown.show().attr("aria-hidden", "false");
                $profileButton.attr("aria-expanded", "true");
            } else {
                closeProfileMenu();
            }
        });

    $(document)
        .off("click.islaHomeInvitation", "#openWeddingInvitation")
        .on("click.islaHomeInvitation", "#openWeddingInvitation", function (event) {
            event.preventDefault();

            if (!accountIsLoggedIn()) {
                window.location.href = ISLA_LOGIN_URL;
                return;
            }

            window.location.href = "Wedding_Invitation.php";
        });

    $(document)
        .off("click.islaHomeOutside")
        .on("click.islaHomeOutside", function (event) {
            const clickedInsideAccount = $(event.target).closest(
                "#menuDropdown, .heart-menu-dropdown, " + accountToggleSelector
            ).length > 0;

            const clickedInsideProfile = $(event.target).closest(
                ".profile-dropdown, .profile-img"
            ).length > 0;

            if (!clickedInsideAccount) closeAccountMenu();
            if (!clickedInsideProfile) closeProfileMenu();
        })
        .off("keydown.islaHomeMenus")
        .on("keydown.islaHomeMenus", function (event) {
            if (event.key === "Escape") {
                closeAccountMenu();
                closeProfileMenu();
            }
        });

    $(window)
        .off("storage.islaHomeAccount")
        .on("storage.islaHomeAccount", function (event) {
            const key = event.originalEvent && event.originalEvent.key;
            if (["isLoggedIn", "currentUserId", "userName"].includes(key)) {
                renderAccountMenu();
            }
        });

})(window.jQuery, window, document);


        /* ====================================================
           4. LOGOUT
           Remove session information only.
           Do not remove bookings, users, services, or theme.
        ==================================================== */

        document.addEventListener("click", function (event) {
            const target = event.target;
            if (!target?.closest) return;

            const logoutLink = target.closest(
                "#logoutBtn, #profileLogoutBtn, [data-logout='true']"
            );

            if (!logoutLink) return;

            event.preventDefault();

            window.location.href = "Logout.php";
        });

        /* ====================================================
           5. FLOATING SEARCH BELOW THE NAVBAR
        ==================================================== */

        const searchToggle = qs("#searchToggle");
        const searchPanel = qs("#floatingSearchPanel");
        const searchInput = qs("#searchInput");
        const clearSearch = qs("#clearSearch");

        let searchResults = qs("#searchResults");
        const searchResultMessage = qs("#searchResultMessage");

        /*
         * If #searchResults is missing from the HTML, create it
         * automatically so the search still displays results.
         */
        if (searchPanel && !searchResults) {
            searchResults = document.createElement("div");
            searchResults.id = "searchResults";
            searchResults.className = "search-results";
            searchResults.setAttribute("aria-live", "polite");

            if (searchResultMessage) {
                searchResultMessage.insertAdjacentElement(
                    "afterend",
                    searchResults
                );
            } else {
                searchPanel.appendChild(searchResults);
            }
        }

        const searchItems = [
            {
                title: "All Wedding Services",
                description: "Explore wedding packages and available services",
                keywords: "all services wedding packages",
                url: "Services.php#all-services"
            },
            {
                title: "Wedding Venues",
                description: "Beaches, gardens, resorts and ceremony locations",
                keywords: "venue venues beach garden resort ceremony location",
                url: "Services.php#venues"
            },
            {
                title: "Bridal Gowns",
                description: "Elegant gowns and bridal styles",
                keywords: "gown gowns dress bridal bride lace fashion",
                url: "Services.php#gowns"
            },
            {
                title: "Groom Suits",
                description: "Formal wear for the groom",
                keywords: "suit suits groom tuxedo formal wear",
                url: "Services.php#groom"
            },
            {
                title: "Food and Catering",
                description: "Wedding menus, buffet and dining packages",
                keywords: "food catering buffet menu meals filipino",
                url: "Services.php#food"
            },
            {
                title: "Photography and Videography",
                description: "Capture and preserve wedding memories",
                keywords: "photo photography video videography camera",
                url: "Services.php#other-services"
            },
            {
                title: "Wedding Decoration",
                description: "Flowers, ceremony styling and reception design",
                keywords: "decoration styling flowers floral design",
                url: "Services.php#other-services"
            },
            {
                title: "Wedding Packages",
                description: "Compare Silver, Gold and Diamond packages",
                keywords: "package packages silver gold diamond price budget",
                url: "Services.php#all-services"
            },
            {
                title: "Book Your Wedding",
                description: "Start your wedding booking request",
                keywords: "booking reserve reservation book date",
                url: "Book_Now.php"
            },
            {
                title: "My Bookings",
                description: "View your wedding booking requests",
                keywords: "my bookings status reservation confirmed",
                url: "My_bookings.php"
            },
            {
                title: "My Favorites",
                description: "Find your saved wedding services",
                keywords: "favorites favorite saved heart",
                url: "Favorites.php"
            },
            {
                title: "Contact the Coordinator",
                description: "Send a question or special request",
                keywords: "contact message help question support",
                url: "Contact_Us.php"
            }
        ];

        function renderSearchResults(rawQuery = "") {
            if (!searchResults) return;

            const query = String(rawQuery).trim().toLowerCase();

            searchResults.replaceChildren();

            if (!query) {
                const hint = document.createElement("div");
                hint.className = "no-search-results";
                hint.textContent =
                    "Popular searches: venue, gown, catering, photography, packages.";

                searchResults.appendChild(hint);

                if (searchResultMessage) {
                    searchResultMessage.textContent =
                        "Type a keyword to search wedding services.";
                }

                return;
            }

            const words = query.split(/\s+/).filter(Boolean);

            const matches = searchItems.concat(window.IslaCatalogSearch?.items || []).filter(function (item) {
                const searchableText = (
                    item.title + " " +
                    item.description + " " +
                    item.keywords
                ).toLowerCase();

                return words.every(function (word) {
                    return searchableText.includes(word);
                });
            }).slice(0, 8);

            if (!matches.length) {
                const empty = document.createElement("div");
                empty.className = "no-search-results";
                empty.textContent =
                    "No matching results. Try venue, gown, catering, or photography.";

                searchResults.appendChild(empty);

                if (searchResultMessage) {
                    searchResultMessage.textContent = "No results found.";
                }

                return;
            }

            matches.forEach(function (item) {
                const link = document.createElement("a");
                link.className = "search-result";
                link.href = item.url;

                const copy = document.createElement("span");
                copy.className = "search-result-copy";

                const title = document.createElement("strong");
                title.textContent = item.title;

                const description = document.createElement("small");
                description.textContent = item.description;

                copy.append(title, description);

                const arrow = document.createElement("span");
                arrow.className = "result-arrow";
                arrow.textContent = "→";
                arrow.setAttribute("aria-hidden", "true");

                link.append(copy, arrow);
                searchResults.appendChild(link);
            });

            if (searchResultMessage) {
                searchResultMessage.textContent =
                    `${matches.length} result${matches.length === 1 ? "" : "s"} found.`;
            }
        }

        window.addEventListener("isla:catalog-search-updated", function () {
            renderSearchResults(searchInput?.value || "");
        });

        function openSearch() {
            if (!searchPanel) return;

            searchPanel.hidden = false;
            searchPanel.classList.add("active");
            searchPanel.setAttribute("aria-hidden", "false");

            searchToggle?.setAttribute("aria-expanded", "true");
            searchToggle?.setAttribute("aria-label", "Close search");

            window.IslaCatalogSearch?.refresh(true);
            renderSearchResults(searchInput?.value || "");

            if (searchInput) {
                window.setTimeout(function () {
                    searchInput.focus();
                }, 50);
            }
        }

        function closeSearch() {
            if (!searchPanel) return;

            searchPanel.classList.remove("active");
            searchPanel.setAttribute("aria-hidden", "true");

            searchToggle?.setAttribute("aria-expanded", "false");
            searchToggle?.setAttribute("aria-label", "Open search");

            if (searchPanel.hidden) return;

            window.setTimeout(function () {
                if (!searchPanel.classList.contains("active")) {
                    searchPanel.hidden = true;
                }
            }, 260);
        }

        if (searchPanel) {
            searchPanel.setAttribute("aria-hidden", "true");

            if (!searchPanel.classList.contains("active")) {
                searchPanel.hidden = true;
            }

            searchPanel.addEventListener("click", function (event) {
                event.stopPropagation();
            });
        }

        searchToggle?.addEventListener("click", function (event) {
            event.preventDefault();
            event.stopPropagation();

            if (
                !searchPanel ||
                searchPanel.hidden ||
                !searchPanel.classList.contains("active")
            ) {
                openSearch();
            } else {
                closeSearch();
            }
        });

        searchInput?.addEventListener("input", function () {
            renderSearchResults(searchInput.value);
        });

        searchInput?.addEventListener("keydown", function (event) {
            if (event.key === "Escape") {
                closeSearch();
            }

            if (event.key === "Enter" && searchResults) {
                const firstResult = qs("a.search-result", searchResults);

                if (firstResult) {
                    window.location.href = firstResult.href;
                }
            }
        });

        clearSearch?.addEventListener("click", function () {
            if (!searchInput) return;

            searchInput.value = "";
            renderSearchResults("");
            searchInput.focus();
        });

        renderSearchResults("");

        document.addEventListener("click", function (event) {
            if (
                searchPanel &&
                !searchPanel.hidden &&
                !searchPanel.contains(event.target) &&
                !searchToggle?.contains(event.target)
            ) {
                closeSearch();
            }
        });

        /* ====================================================
           6. BOOKING LOGIN GUARD + OPTIONAL HEART LOADER
        ==================================================== */

        function isBookingControl(element) {
            const href = element.getAttribute("href") || "";
            const text = (element.textContent || "").trim().toLowerCase();
            const action = (
                element.getAttribute("data-action") || ""
            ).toLowerCase();

            return (
                /book[_\s-]?now\.php/i.test(href) ||
                /my_bookings\.php/i.test(href) ||
                /book now|book your dream wedding|start a booking/i.test(text) ||
                action === "booking" ||
                element.hasAttribute("data-booking-link")
            );
        }

        document.addEventListener("click", async function (event) {
            const target = event.target;
            if (!target?.closest) return;

            const control = target.closest(
                "a[href], button[data-booking-link], [data-booking-link]"
            );

            if (!control || !isBookingControl(control)) return;

            if (!isLoggedIn()) {
                event.preventDefault();

                const goToLogin = await window.IslaUI.confirm(
                    "Please sign in or register before booking a wedding service. Go to the login page?"
                );

                if (goToLogin) {
                    window.location.href = ISLA_LOGIN_URL;
                }

                return;
            }

            const href = control.getAttribute("href") || "";

            if (!/book[_\s-]?now\.php/i.test(href)) {
                return;
            }

            const loader = qs("#heartLoader");

            if (loader && control.tagName === "A") {
                event.preventDefault();

                loader.classList.add("show");
                loader.setAttribute("aria-hidden", "false");

                window.setTimeout(function () {
                    window.location.href = control.href;
                }, 700);
            }
        });

        /* ====================================================
           7. SMOOTH SCROLL
        ==================================================== */

        qsa('a[href^="#"]').forEach(function (anchor) {
            anchor.addEventListener("click", function (event) {
                const href = anchor.getAttribute("href");

                if (!href || href === "#") return;

                let target;

                try {
                    target = document.querySelector(href);
                } catch (error) {
                    return;
                }

                if (!target) return;

                event.preventDefault();

                target.scrollIntoView({
                    behavior: reducedMotion ? "auto" : "smooth",
                    block: "start"
                });
            });
        });

        /* ====================================================
           8. BUTTON AND CARD HOVER EFFECTS
        ==================================================== */

        qsa(
            "button, .primary-link, .secondary-link, .service-btn, " +
            ".learn-more-btn, .quick-tool-card"
        ).forEach(function (element) {
            element.addEventListener("pointerenter", function () {
                element.classList.add("is-hovered");
            });

            element.addEventListener("pointerleave", function () {
                element.classList.remove("is-hovered");
            });
        });

        /* ====================================================
           9. STATISTICS COUNTERS
        ==================================================== */

        const counters = qsa(".counter[data-target]");

        function animateCounter(counter) {
            if (counter.dataset.animated === "true") return;

            const target = Number(counter.dataset.target);

            if (!Number.isFinite(target) || target < 0) return;

            counter.dataset.animated = "true";

            if (reducedMotion) {
                counter.textContent = Math.round(target).toLocaleString() + (counter.dataset.suffix || "");
                return;
            }

            const duration = 1500;
            const startTime = performance.now();

            function updateCounter(now) {
                const progress = Math.min(
                    (now - startTime) / duration,
                    1
                );

                const eased = 1 - Math.pow(1 - progress, 3);

                counter.textContent = Math.round(
                    target * eased
                ).toLocaleString() + (counter.dataset.suffix || "");

                if (progress < 1) {
                    requestAnimationFrame(updateCounter);
                }
            }

            requestAnimationFrame(updateCounter);
        }

        if ("IntersectionObserver" in window && counters.length) {
            const counterObserver = new IntersectionObserver(
                function (entries, observer) {
                    entries.forEach(function (entry) {
                        if (!entry.isIntersecting) return;

                        animateCounter(entry.target);
                        observer.unobserve(entry.target);
                    });
                },
                { threshold: 0.35 }
            );

            counters.forEach(function (counter) {
                counterObserver.observe(counter);
            });
        } else {
            counters.forEach(animateCounter);
        }

        /* ====================================================
           10. FLOATING HEARTS
        ==================================================== */

        let heartTimer = null;

        function createFloatingHeart() {
            if (reducedMotion || document.hidden) return;

            if (qsa(".floating-heart").length >= 8) return;

            const heart = document.createElement("span");

            heart.className = "floating-heart";
            heart.textContent = "♡";
            heart.setAttribute("aria-hidden", "true");

            heart.style.left = `${Math.random() * 96}%`;
            heart.style.fontSize = `${14 + Math.random() * 12}px`;

            heart.style.setProperty(
                "--heart-duration",
                `${6 + Math.random() * 4}s`
            );

            document.body.appendChild(heart);

            window.setTimeout(function () {
                heart.remove();
            }, 10500);
        }

        function startHeartEffect() {
            if (reducedMotion || heartTimer !== null || document.hidden) {
                return;
            }

            heartTimer = window.setInterval(createFloatingHeart, 1800);
        }

        function stopHeartEffect() {
            if (heartTimer !== null) {
                window.clearInterval(heartTimer);
                heartTimer = null;
            }
        }

        startHeartEffect();

        document.addEventListener("visibilitychange", function () {
            if (document.hidden) {
                stopHeartEffect();
            } else {
                startHeartEffect();
            }
        });

        /* ====================================================
           11. WELCOME LOADER
        ==================================================== */


        /* ====================================================
           12. WEDDING EXPO COUNTDOWN
           Event: December 31, 2026 at 9:00 AM local time
        ==================================================== */

        const countdown = qs("#countdown");

        if (countdown) {
            const configuredExpoDate = countdown.dataset.expoDate || "";
            const expoDate = configuredExpoDate
                ? new Date(configuredExpoDate.replace(" ", "T"))
                : new Date(2026, 11, 31, 9, 0, 0);
            let countdownTimer = null;

            function renderCountdown() {
                const remaining = expoDate.getTime() - Date.now();

                if (remaining <= 0) {
                    countdown.textContent =
                        "The Wedding Expo has started or the event date has passed.";

                    if (countdownTimer !== null) {
                        window.clearInterval(countdownTimer);
                        countdownTimer = null;
                    }

                    return false;
                }

                const units = [
                    ["Days", Math.floor(remaining / 86400000)],
                    [
                        "Hours",
                        Math.floor((remaining % 86400000) / 3600000)
                    ],
                    [
                        "Minutes",
                        Math.floor((remaining % 3600000) / 60000)
                    ],
                    [
                        "Seconds",
                        Math.floor((remaining % 60000) / 1000)
                    ]
                ];

                countdown.replaceChildren();

                units.forEach(function (unit) {
                    const box = document.createElement("div");
                    box.className = "countdown-unit";

                    const number = document.createElement("strong");
                    number.textContent = String(unit[1]).padStart(2, "0");

                    const label = document.createElement("span");
                    label.textContent = unit[0];

                    box.append(number, label);
                    countdown.appendChild(box);
                });

                return true;
            }

            if (renderCountdown()) {
                countdownTimer = window.setInterval(
                    renderCountdown,
                    1000
                );
            }
        }

        /* ====================================================
           13. WEDDING PACKAGE SELECTION
           Preserves package_<email> and packagePrice_<email>.
        ==================================================== */

        const packageOptions = [
            { id: "silverPackage", name: "Silver", price: 80000 },
            { id: "goldPackage", name: "Gold", price: 150000 },
            { id: "diamondPackage", name: "Diamond", price: 250000 }
        ];

        const experienceTitle = qs("#experienceTitle");

        function refreshSelectedPackage() {
            const email = getUserEmail();

            const selectedPackage = email
                ? readStorage(`package_${email}`)
                : null;

            if (experienceTitle) {
                experienceTitle.textContent = selectedPackage
                    ? `Your ${selectedPackage} Wedding Journey`
                    : "Experience Isla De Amor";
            }

            packageOptions.forEach(function (option) {
                const card = document.getElementById(option.id);
                if (!card) return;

                const selected = selectedPackage === option.name;

                card.classList.toggle("selected-package", selected);
                card.setAttribute("aria-pressed", String(selected));
            });
        }

        async function selectPackage(option) {
            if (!isLoggedIn()) {
                const goToLogin = await window.IslaUI.confirm(
                    "Please log in to save your wedding package. Go to the login page?"
                );

                if (goToLogin) {
                    window.location.href = ISLA_LOGIN_URL;
                }

                return;
            }

            const email = getUserEmail();

            if (!email) {
                showMessage(
                    "Your account email was not found. Please sign in again."
                );
                return;
            }

            const savedName = writeStorage(
                `package_${email}`,
                option.name
            );

            const savedPrice = writeStorage(
                `packagePrice_${email}`,
                option.price
            );

            if (!savedName || !savedPrice) {
                showMessage(
                    "Unable to save your package. Please check browser storage."
                );
                return;
            }

            packageOptions.forEach(function (item) {
                const card = document.getElementById(item.id);
                if (!card) return;

                const selected = item.id === option.id;

                card.classList.toggle("selected-package", selected);
                card.setAttribute("aria-pressed", String(selected));
            });

            if (experienceTitle) {
                experienceTitle.textContent =
                    `Your ${option.name} Wedding Journey`;
            }

            showMessage(
                `${option.name} Package selected!\n` +
                `Package price: ₱${option.price.toLocaleString()}\n\n` +
                "Your selection has been saved. Continue to Book Now to submit your wedding details."
            );
        }

        packageOptions.forEach(function (option) {
            const card = document.getElementById(option.id);
            if (!card) return;

            const nativeInteractive = card.matches("button, a");

            if (!nativeInteractive) {
                card.setAttribute("role", "button");
                card.setAttribute("tabindex", "0");
            }

            card.setAttribute("aria-pressed", "false");

            card.addEventListener("click", function (event) {
                if (card.matches("a")) {
                    event.preventDefault();
                }

                selectPackage(option);
            });

            if (!nativeInteractive) {
                card.addEventListener("keydown", function (event) {
                    if (event.key === "Enter" || event.key === " ") {
                        event.preventDefault();
                        selectPackage(option);
                    }
                });
            }
        });

        refreshSelectedPackage();

        /* ====================================================
           14. COUPLE BOOKING STATUS
           Read-only; never modifies saved bookings.
        ==================================================== */

        function renderCoupleStatus() {
            const coupleStatus = qs("#coupleStatus");
            if (!coupleStatus) return;

            const email = getUserEmail();
            const allBookings = readJSON("bookings", []);

            if (!Array.isArray(allBookings)) {
                coupleStatus.textContent = "Happy Couples";
                return;
            }

            const myBookings = email
                ? allBookings.filter(function (booking) {
                    return (
                        booking &&
                        String(booking.userEmail || "").toLowerCase() ===
                        email.toLowerCase()
                    );
                })
                : [];

            const hasConfirmed = myBookings.some(function (booking) {
                return String(booking.status || "").toLowerCase() ===
                    "confirmed";
            });

            if (hasConfirmed) {
                coupleStatus.textContent =
                    "Wedding Successfully Confirmed 💍";
            } else if (myBookings.length > 0) {
                coupleStatus.textContent =
                    "Your Wedding Journey Is in Progress 💕";
            } else {
                coupleStatus.textContent = "Happy Couples";
            }
        }

        renderCoupleStatus();

        /* ====================================================
           15. FAVORITES
           Shared localStorage key: favoriteServices
        ==================================================== */

        function getCardServiceId(card) {
            return card?.dataset.id || card?.dataset.service || "";
        }

        function restoreFavorites() {
            let favorites = readJSON("favoriteServices", []);

            if (!Array.isArray(favorites)) {
                favorites = [];
            }

            qsa(".favorite-btn").forEach(function (button) {
                const card = button.closest("[data-id], [data-service]");
                const id = getCardServiceId(card);

                const isFavorite = Boolean(
                    id && favorites.includes(String(id))
                );

                button.classList.toggle("active", isFavorite);
                button.setAttribute(
                    "aria-pressed",
                    String(isFavorite)
                );

                button.innerHTML = isFavorite
                    ? '<i class="fa-solid fa-heart" aria-hidden="true"></i>'
                    : '<i class="fa-regular fa-heart" aria-hidden="true"></i>';
            });
        }

        document.addEventListener("click", function (event) {
            const target = event.target;
            const button = target?.closest?.(".favorite-btn");

            if (!button) return;

            event.preventDefault();
            event.stopPropagation();

            const card = button.closest("[data-id], [data-service]");
            const id = getCardServiceId(card);

            if (!id) {
                console.warn(
                    "Favorite button needs a parent with data-id or data-service."
                );
                return;
            }

            let favorites = readJSON("favoriteServices", []);

            if (!Array.isArray(favorites)) {
                favorites = [];
            }

            const stringId = String(id);
            const alreadyFavorite = favorites.includes(stringId);

            favorites = alreadyFavorite
                ? favorites.filter(function (item) {
                    return item !== stringId;
                })
                : [...favorites, stringId];

            if (!writeStorage(
                "favoriteServices",
                JSON.stringify(favorites)
            )) {
                showMessage(
                    "Unable to save your favorite. Please try again."
                );
                return;
            }

            const isFavorite = !alreadyFavorite;

            button.classList.toggle("active", isFavorite);
            button.setAttribute("aria-pressed", String(isFavorite));

            button.innerHTML = isFavorite
                ? '<i class="fa-solid fa-heart" aria-hidden="true"></i>'
                : '<i class="fa-regular fa-heart" aria-hidden="true"></i>';
        });

        restoreFavorites();

        /* ====================================================
           16. NEWSLETTER DEMO
           Front-end only; no email backend connected.
        ==================================================== */

        const newsletterForm = qs("#newsletterForm");
        const newsletterEmail = qs("#newsletterEmail");

        newsletterForm?.addEventListener("submit", function (event) {
            event.preventDefault();

            if (
                !newsletterEmail ||
                !newsletterEmail.checkValidity()
            ) {
                newsletterEmail?.reportValidity();
                return;
            }

            const email = newsletterEmail.value.trim().toLowerCase();
            const newsletterMessage = qs("#newsletterMessage");

            try {
                let subscribers = readJSON("islaNewsletterSubscribers", []);
                if (!Array.isArray(subscribers)) subscribers = [];

                if (subscribers.includes(email)) {
                    const message = "This email is already on the local demo list.";
                    if (newsletterMessage) newsletterMessage.textContent = message;
                    else showMessage(message);
                    return;
                }

                subscribers.push(email);
                if (!writeStorage("islaNewsletterSubscribers", JSON.stringify(subscribers))) {
                    throw new Error("Browser storage is unavailable.");
                }

                const message =
                    "Thank you! Your email was saved in this browser demo. Real newsletter delivery requires a backend.";
                if (newsletterMessage) newsletterMessage.textContent = message;
                else showMessage(message);

                newsletterForm.reset();
            } catch (error) {
                const message = "Unable to save your subscription in this browser.";
                if (newsletterMessage) newsletterMessage.textContent = message;
                else showMessage(message);
                console.warn("Newsletter demo storage failed.", error);
            }
        });

        /* ====================================================
           17. BACK TO TOP
        ==================================================== */

        const backToTop = qs("#backToTop");

        function updateBackToTop() {
            if (!backToTop) return;

            backToTop.classList.toggle(
                "visible",
                window.scrollY > 350
            );
        }

        window.addEventListener("scroll", updateBackToTop, {
            passive: true
        });

        updateBackToTop();

        backToTop?.addEventListener("click", function () {
            window.scrollTo({
                top: 0,
                behavior: reducedMotion ? "auto" : "smooth"
            });
        });

        /* ====================================================
           18. SCROLL REVEAL
        ==================================================== */

        const revealSelectors = [
            ".quick-tools-heading",
            ".quick-tool-card",
            ".about-image",
            ".about-text",
            ".stat-box",
            ".stat-card",
            ".video-section",
            ".feature-card",
            ".testimonial",
            ".package-card",
            ".service-card",
            ".card",
            ".extra-service-card",
            ".benefit-item",
            ".section-heading",
            ".package-note",
            ".services-cta",
            ".service-section"
        ];

        const revealElements = qsa(revealSelectors.join(","));

        if (
            reducedMotion ||
            !("IntersectionObserver" in window)
        ) {
            revealElements.forEach(function (element) {
                element.classList.add("visible", "is-visible");
            });
        } else {
            const revealObserver = new IntersectionObserver(
                function (entries, observer) {
                    entries.forEach(function (entry) {
                        if (!entry.isIntersecting) return;

                        entry.target.classList.add(
                            "visible",
                            "is-visible"
                        );

                        observer.unobserve(entry.target);
                    });
                },
                {
                    threshold: 0,
                    rootMargin: "0px 0px -35px 0px"
                }
            );

            revealElements.forEach(function (element, index) {
                const delay = `${(index % 5) * 70}ms`;

                element.style.setProperty("--reveal-delay", delay);
                element.style.transitionDelay = delay;

                revealObserver.observe(element);
            });
        }

        /* ====================================================
           19. ACTIVE NAVIGATION
        ==================================================== */

        const currentPage = getCurrentPage();

        qsa(".nav-links a[href], .navbar a[href]").forEach(
            function (link) {
                const rawHref = link.getAttribute("href") || "";

                if (
                    !rawHref ||
                    rawHref === "#" ||
                    rawHref.startsWith("javascript:")
                ) {
                    return;
                }

                let linkPage;

                try {
                    linkPage = new URL(
                        rawHref,
                        window.location.href
                    ).pathname.split("/").pop().toLowerCase();
                } catch (error) {
                    return;
                }

                const isCurrent = linkPage === currentPage;

                if (
                    isCurrent &&
                    !link.classList.contains("btn-booknow")
                ) {
                    link.classList.add("active");
                    link.setAttribute("aria-current", "page");
                } else {
                    link.classList.remove("active");
                    link.removeAttribute("aria-current");
                }
            }
        );

        /* ====================================================
           20. STORAGE SYNCHRONIZATION
           Respond when another page or tab changes shared data.
        ==================================================== */

        window.addEventListener("storage", function (event) {
            if (event.key === THEME_KEY) {
                applyTheme(
                    event.newValue === "dark" ? "dark" : "light"
                );
            }

            if (
                [
                    "isLoggedIn",
                    "userName",
                    "userEmail",
                    "currentUserId"
                ].includes(event.key)
            ) {
                renderAccountMenu();
                refreshSelectedPackage();
                renderCoupleStatus();
            }

            if (event.key === "favoriteServices") {
                restoreFavorites();
            }

            if (event.key === "bookings") {
                renderCoupleStatus();
            }
        });

        /* ====================================================
           21. KEYBOARD ACCESSIBILITY
           One Escape handler only.
        ==================================================== */

        document.addEventListener("keydown", function (event) {
            const active = document.activeElement;

            const isTyping = active?.matches?.(
                "input, textarea, select, [contenteditable='true']"
            );

            if (event.key === "/" && !isTyping && searchPanel) {
                event.preventDefault();
                openSearch();
            }

            if (event.key === "Escape") {
                closeSearch();
                closeAccountMenu();
            }
        });


        /* ============================================================
   MERGED: Gallery_Feed.js — DB-driven gallery feed
   ============================================================ */
/* ============================================================
   ISLA DE AMOR — GALLERY FEED
   DB-driven na (api/gallery.php), may localStorage fallback
   para hindi mawala ang mga lumang in-add ng admin.
   ============================================================ */

(() => {
  'use strict';

const containers = document.querySelectorAll('.admin-gallery-feed');
  if (!containers.length) return;

// ---------- source 1: localStorage (legacy/fallback) ----------
  function readLocalGallery() {
    try {
      const value = JSON.parse(localStorage.getItem('galleryImages') || '[]');
      return Array.isArray(value)
        ? value.filter(item => item && typeof item.src === 'string' && item.src)
        : [];
    } catch (error) {
      return [];
    }
  }

// ---------- source 2: DB via api/gallery.php ----------
  function readDatabaseGallery() {
    // root: api/gallery.php | pages/: ../../api/gallery.php — auto-detect
    const base = window.location.pathname.split('/').pop() === '' || !window.location.pathname.includes('/pages/')
      ? 'api/gallery.php'
      : '../../api/gallery.php';

return fetch(base + '?display=home', {
      method: 'GET',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin'
    })
  .then(response => {
    if (!response.ok) throw new Error('The wedding gallery could not be loaded.');
    return response.json();
  })
  .then(data => {
    if (!data || !data.ok || !Array.isArray(data.images)) {
      throw new Error('The wedding gallery returned an invalid response.');
    }
    return data.images.filter(item => item && typeof item.src === 'string' && item.src);
  })
  .catch(error => {
    console.warn('Isla De Amor wedding gallery is using its local fallback:', error);
    return null;
  });
  }

window.showGalleryPhotoPreview = function showGalleryPhotoPreview(src, alt) {
    let dialog = document.getElementById('idaPhotoPreview');
    if (!dialog) {
      dialog = document.createElement('dialog');
      dialog.id = 'idaPhotoPreview';
      dialog.className = 'ida-photo-preview-dialog';
      dialog.innerHTML = '<button type="button" class="ida-photo-preview-close" aria-label="Close photo preview">&times;</button><img alt=""><p></p>';
      dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        if (typeof dialog.close === 'function') dialog.close();
        else {
          dialog.removeAttribute('open');
          dialog.style.display = 'none';
        }
      });
      dialog.querySelector('.ida-photo-preview-close').addEventListener('click', () => {
        if (typeof dialog.close === 'function') dialog.close();
        else {
          dialog.removeAttribute('open');
          dialog.style.display = 'none';
        }
      });
      document.body.append(dialog);
    }
    const previewImage = dialog.querySelector('img');
    previewImage.src = src;
    previewImage.alt = alt;
    dialog.querySelector('p').textContent = alt;
    if (typeof dialog.showModal === 'function') {
      if (!dialog.open) dialog.showModal();
    } else {
      dialog.setAttribute('open', '');
      dialog.style.display = 'block';
    }
    dialog.querySelector('.ida-photo-preview-close').focus();
};

function buildCard(item) {
    const card = document.createElement('article');
    card.className = 'gallery-feed-card';

    const image = document.createElement('img');
    const source = String(item.src || '').trim();
    image.src = /^(https?:|data:|blob:|\/)/i.test(source)
      ? source
      : (source.startsWith('../../') ? source : '../../' + source.replace(/^\.\//, ''));
    image.alt = item.alt || item.name || `${item.category || 'Wedding'} highlight`;
    image.loading = 'lazy';
    image.title = 'Double-click to view full photo';
    image.style.cursor = 'zoom-in';
    image.addEventListener('dblclick', () => {
      showGalleryPhotoPreview(image.currentSrc || image.src, image.alt);
    });
    image.addEventListener('click', event => {
      if (event.detail >= 2) {
        event.preventDefault();
        event.stopPropagation();
        showGalleryPhotoPreview(image.currentSrc || image.src, image.alt);
      }
    });


const caption = document.createElement('div');
    caption.className = 'gallery-feed-caption';

const title = document.createElement('strong');
    title.textContent = (item.name || 'Wedding highlight').replace(/\.[^.]+$/, '');

const category = document.createElement('span');
    category.textContent = item.category || 'Wedding';

caption.append(title, category);
    card.append(image, caption);
    return card;
  }

function render(images) {
containers.forEach(container => {
      container.replaceChildren();
const latest = images;

if (!latest.length) {
        const empty = document.createElement('p');
        empty.className = 'gallery-feed-empty';
        empty.textContent = 'Published wedding photos from Admin > Gallery will appear here.';
        container.append(empty);
        return;
      }

latest.forEach(item => container.append(buildCard(item)));
    });
  }

function renderEmpty() {
    containers.forEach(container => {
      container.replaceChildren();
      const empty = document.createElement('p');
      empty.className = 'gallery-feed-empty';
      empty.textContent = 'Wedding highlights added by our team will appear here.';
      container.append(empty);
    });
  }

// DB muna, localStorage fallback, i-render pagtapos
  readDatabaseGallery().then(dbImages => {
    if (dbImages !== null) {
      render(dbImages);
      return;
    }
    const localImages = readLocalGallery();
    if (localImages.length) {
      render(localImages);
    } else {
      renderEmpty();
    }
  });

// Legacy sync: kapag nag-add ang admin sa ibang tab (localStorage event)
  window.addEventListener('storage', event => {
    if (event.key === 'galleryImages' || event.key === null) {
      readDatabaseGallery().then(dbImages => {
        if (dbImages === null) {
          const localImages = readLocalGallery();
          if (localImages.length) render(localImages);
          return;
        }
        render(dbImages);
      });
    }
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

  const bell = document.querySelector('#customerNotificationBell') || document.createElement('button');
  bell.id = 'customerNotificationBell';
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
   END OF GALLERY_FEED.JS MERGED SECTION
   ============================================================ */

        /* ====================================================
           21A. HOME GALLERY — SELECTABLE CAROUSEL STYLES
           Uses only the existing DB-backed Gallery_Feed.js cards.
        ==================================================== */
        (function initHomeGalleryCarousel() {
            const gallery = qs("#customerGallery .admin-gallery-feed");
            if (!gallery || gallery.dataset.carouselControllerReady === "true") return;
            gallery.dataset.carouselControllerReady = "true";

            let carouselRoot = null;
            let cards = [];
            let angle = 0;
            let lastFrame = 0;
            let animationFrame = null;
            let isVisible = true;
            let isPaused = false;
            let resizeFrame = null;
            const motionPreference = window.matchMedia("(prefers-reduced-motion: reduce)");
            const speed = 10; // degrees per second
            const carouselStyles = ["orbit", "depth", "stack", "slider", "filmstrip", "mosaic", "ribbon", "coverflow", "fade", "wheel"];
            const carouselStyle = carouselStyles.includes(gallery.dataset.carouselStyle)
                ? gallery.dataset.carouselStyle
                : "orbit";

            function dimensions() {
                const mobile = window.matchMedia("(max-width: 600px)").matches;
                const tablet = window.matchMedia("(max-width: 900px)").matches;
                const width = gallery.clientWidth || window.innerWidth;
                const radiusX = mobile ? Math.min(130, width * 0.38) : tablet ? Math.min(205, width * 0.34) : Math.min(300, width * 0.34);
                const radiusY = mobile ? 102 : tablet ? 112 : 145;
                const cardWidth = carouselStyle === "slider"
                    ? Math.min(width * .82, 620)
                    : carouselStyle === "filmstrip"
                        ? Math.min(width * (mobile ? .72 : .45), 500)
                        : carouselStyle === "orbit"
                            ? mobile ? 92 : tablet ? 150 : 178
                            : carouselStyle === "depth"
                                ? mobile ? 150 : tablet ? 205 : 245
                                : ["mosaic","ribbon","coverflow","wheel"].includes(carouselStyle)
                                    ? mobile ? 150 : tablet ? 190 : 230
                                    : mobile ? 132 : tablet ? 180 : 218;
                const cardHeight = carouselStyle === "slider"
                    ? Math.min(cardWidth * (mobile ? 1.05 : 1.18), mobile ? 320 : 430)
                    : carouselStyle === "filmstrip"
                        ? mobile ? 220 : 300
                        : carouselStyle === "orbit"
                            ? mobile ? 124 : tablet ? 195 : 232
                            : carouselStyle === "depth"
                                ? mobile ? 215 : tablet ? 285 : 340
                                : mobile ? 190 : tablet ? 250 : 300;
                return { radiusX, radiusY, cardWidth, cardHeight, mobile, width };
            }

            function positionCards() {
                if (!carouselRoot || !cards.length) return;
                const { radiusX, radiusY, cardWidth, cardHeight, mobile, width } = dimensions();
                carouselRoot.style.setProperty("--ida-orbit-card-width", cardWidth + "px");
                carouselRoot.style.setProperty("--ida-orbit-card-height", cardHeight + "px");
                const step = 360 / cards.length;
                const activeIndex = ((Math.round(angle / step) % cards.length) + cards.length) % cards.length;
                const currentLabel = carouselRoot.querySelector("[data-gallery-current]");
                cards.forEach((card, index) => {
                    let offset = index - activeIndex;
                    if (offset > cards.length / 2) offset -= cards.length;
                    if (offset < -cards.length / 2) offset += cards.length;
                    const depth = Math.abs(offset);
                    const active = index === activeIndex;
                    let x = 0;
                    let y = 0;
                    let z = 0;
                    let scale = 1;
                    let tilt = 0;
                    let opacity = Math.max(.25, 1 - depth * .16);

                    if (carouselStyle === "orbit") {
                        const theta = ((360 / cards.length) * index - angle + 90) * Math.PI / 180;
                        const front = (Math.sin(theta) + 1) / 2;
                        x = Math.cos(theta) * radiusX;
                        y = Math.sin(theta) * radiusY;
                        z = front * 110;
                        scale = .78 + front * .22;
                        opacity = .72 + front * .28;
                    } else if (carouselStyle === "depth") {
                        x = offset * (mobile ? 110 : 150);
                        y = depth * (mobile ? 7 : 10);
                        z = active ? 95 : -(depth * (mobile ? 72 : 105));
                        scale = Math.max(mobile ? .64 : .58, 1 - depth * .095);
                        tilt = -Math.sign(offset) * Math.min(depth * 5, 18);
                    } else if (carouselStyle === "stack") {
                        x = offset * (mobile ? 13 : 22);
                        y = depth * (mobile ? 9 : 14);
                        z = -depth * 28;
                        scale = Math.max(.68, 1 - depth * .075);
                        tilt = Math.sign(offset) * Math.min(depth * 5, 15);
                        opacity = Math.max(.42, 1 - depth * .13);
                    } else if (carouselStyle === "slider") {
                        x = offset * Math.max(width, 300);
                        opacity = active ? 1 : 0;
                    } else if (carouselStyle === "filmstrip") {
                        x = offset * Math.max(width * .64, 210);
                        y = depth * 4;
                        z = -depth * 15;
                        scale = active ? 1 : .86;
                        opacity = Math.max(.38, 1 - depth * .24);
                    } else if (carouselStyle === "mosaic") {
                        x = offset * (mobile ? 72 : 130);
                        y = (offset % 2) * (mobile ? 24 : 38);
                        z = -depth * 45;
                        scale = active ? 1 : .82;
                        tilt = offset * 2;
                        opacity = Math.max(.42, 1 - depth * .18);
                    } else if (carouselStyle === "ribbon") {
                        x = offset * (mobile ? 82 : 155);
                        y = Math.sin(offset * 1.2) * (mobile ? 28 : 46);
                        z = -depth * 30;
                        scale = active ? 1 : .88;
                        tilt = offset * -4;
                        opacity = Math.max(.45, 1 - depth * .17);
                    } else if (carouselStyle === "coverflow") {
                        x = offset * (mobile ? 62 : 118);
                        y = depth * 10;
                        z = -depth * 72;
                        scale = active ? 1 : .82;
                        tilt = -Math.sign(offset) * Math.min(Math.abs(offset) * 38, 55);
                        opacity = Math.max(.34, 1 - depth * .16);
                    } else if (carouselStyle === "fade") {
                        x = 0;
                        y = 0;
                        z = 0;
                        scale = active ? 1 : .96;
                        tilt = 0;
                        opacity = active ? 1 : 0;
                    } else if (carouselStyle === "wheel") {
                        const wheelAngle = (offset * 28 * Math.PI) / 180;
                        x = Math.sin(wheelAngle) * (mobile ? 145 : 270);
                        y = depth * (mobile ? 8 : 14);
                        z = Math.cos(wheelAngle) * 90;
                        scale = active ? 1 : .72;
                        tilt = offset * -8;
                        opacity = Math.max(.38, 1 - depth * .14);
                    }

                    card.style.transform = `translate(-50%, -50%) translate3d(${x}px, ${y}px, ${z}px) rotate(${tilt}deg) scale(${scale})`;
                    card.style.zIndex = String(active ? cards.length + 1 : cards.length - depth);
                    card.style.opacity = String(opacity);
                    card.classList.toggle("ida-home-carousel-active", active);
                    card.setAttribute("aria-current", active ? "true" : "false");
                    card.setAttribute("aria-label", `Wedding photograph ${index + 1} of ${cards.length}`);
                });
                if (currentLabel) currentLabel.textContent = String(activeIndex + 1).padStart(2, "0");
            }

            function stopAnimation() {
                if (animationFrame !== null) cancelAnimationFrame(animationFrame);
                animationFrame = null;
                lastFrame = 0;
            }

            function animate(timestamp) {
                animationFrame = null;
                if (!carouselRoot || !cards.length || motionPreference.matches || isPaused || !isVisible || document.hidden) return;
                if (lastFrame) {
                    const delta = Math.min(48, timestamp - lastFrame);
                    angle = (angle + speed * delta / 1000) % 360;
                    positionCards();
                }
                lastFrame = timestamp;
                animationFrame = requestAnimationFrame(animate);
            }

            function startAnimation() {
                stopAnimation();
                if (cards.length > 1 && !motionPreference.matches && !isPaused && isVisible && !document.hidden) {
                    animationFrame = requestAnimationFrame(animate);
                }
            }

            function buildCarousel() {
                const sourceCards = Array.from(gallery.querySelectorAll(":scope > .gallery-feed-card"));
                if (!sourceCards.length) return;
                if (carouselRoot && sourceCards.length === cards.length && sourceCards.every((card, index) => card === cards[index])) return;

                stopAnimation();
                const wrapper = document.createElement("div");
                wrapper.className = `ida-orbit-gallery ida-carousel-style-${carouselStyle}`;
                wrapper.dataset.carouselStyle = carouselStyle;
                wrapper.setAttribute("role", "region");
                wrapper.setAttribute("aria-roledescription", "carousel");
                wrapper.setAttribute("aria-label", "Real wedding moments");
                const stage = document.createElement("div");
                stage.className = "ida-orbit-stage";
                const center = document.createElement("div");
                center.className = "ida-orbit-center";
                center.setAttribute("aria-hidden", "true");
                center.hidden = carouselStyle !== "orbit";
                center.innerHTML = '<span>✧</span><small>REAL LOVE<br>STORIES</small>';
                stage.append(center);

                sourceCards.forEach((card, index) => {
                    card.classList.remove("gallery-feed-card");
                    card.classList.add("ida-orbit-card");
                    card.dataset.orbitIndex = String(index);
                    const image = card.querySelector("img");
                    if (image) {
                        image.draggable = false;
                        image.loading = "lazy";
                    }
                    const caption = card.querySelector(".gallery-feed-caption");
                    if (caption) caption.classList.add("ida-orbit-caption");
                    stage.append(card);
                });
                wrapper.append(stage);
                const note = document.createElement("p");
                note.className = "ida-orbit-note";
                note.textContent = carouselStyle === "orbit"
                    ? "A CIRCLE OF UNFORGETTABLE MOMENTS"
                    : `${carouselStyle.toUpperCase()} WEDDING CAROUSEL`;
                note.hidden = carouselStyle !== "orbit";
                wrapper.append(note);

                const controls = document.createElement("div");
                controls.className = "ida-carousel-controls";
                controls.innerHTML = '<button class="ida-carousel-arrow ida-carousel-prev" type="button" aria-label="Previous wedding photo"><span aria-hidden="true">‹</span></button><div class="ida-carousel-status" aria-live="polite"><span data-gallery-current>01</span><span class="ida-carousel-status-line"></span><span data-gallery-total></span></div><button class="ida-carousel-arrow ida-carousel-next" type="button" aria-label="Next wedding photo"><span aria-hidden="true">›</span></button>';
                const totalLabel = controls.querySelector("[data-gallery-total]");
                controls.querySelectorAll("button").forEach(button => {
                    button.disabled = sourceCards.length < 2;
                });
                totalLabel.textContent = String(sourceCards.length).padStart(2, "0");
                controls.querySelector(".ida-carousel-prev").addEventListener("click", () => {
                    angle = (angle + 360 / cards.length) % 360;
                    positionCards();
                });
                controls.querySelector(".ida-carousel-next").addEventListener("click", () => {
                    angle = (angle - 360 / cards.length + 360) % 360;
                    positionCards();
                });
                wrapper.append(controls);
                gallery.replaceChildren(wrapper);
                carouselRoot = wrapper;
                cards = sourceCards;
                angle = 0;
                positionCards();
                startAnimation();
            }

            const feedObserver = new MutationObserver(() => {
                if (gallery.querySelector(":scope > .gallery-feed-card")) buildCarousel();
            });
            feedObserver.observe(gallery, { childList: true });

            if ("IntersectionObserver" in window) {
                const visibilityObserver = new IntersectionObserver(entries => {
                    isVisible = Boolean(entries[0] && entries[0].isIntersecting);
                    if (isVisible) startAnimation(); else stopAnimation();
                }, { threshold: 0.08 });
                visibilityObserver.observe(gallery);
            }

            gallery.addEventListener("mouseenter", () => { isPaused = true; stopAnimation(); });
            gallery.addEventListener("mouseleave", () => { isPaused = false; startAnimation(); });
            gallery.addEventListener("focusin", () => { isPaused = true; stopAnimation(); });
            gallery.addEventListener("focusout", event => {
                if (!gallery.contains(event.relatedTarget)) { isPaused = false; startAnimation(); }
            });
            document.addEventListener("visibilitychange", () => document.hidden ? stopAnimation() : startAnimation());
            const onMotionChange = () => motionPreference.matches ? stopAnimation() : startAnimation();
            if (motionPreference.addEventListener) motionPreference.addEventListener("change", onMotionChange);
            else if (motionPreference.addListener) motionPreference.addListener(onMotionChange);
            window.addEventListener("resize", () => {
                if (resizeFrame !== null) cancelAnimationFrame(resizeFrame);
                resizeFrame = requestAnimationFrame(() => { resizeFrame = null; positionCards(); });
            }, { passive: true });

            gallery.addEventListener("dblclick", function (event) {
                const image = event.target.closest("img");
                if (!image || !gallery.contains(image)) return;
                event.preventDefault();
                event.stopPropagation();
                showGalleryPhotoPreview(image.currentSrc || image.src, image.alt);
            }, true);
            gallery.addEventListener("click", function (event) {
                if (event.detail < 2) return;
                const image = event.target.closest("img");
                if (!image || !gallery.contains(image)) return;
                event.preventDefault();
                event.stopPropagation();
                showGalleryPhotoPreview(image.currentSrc || image.src, image.alt);
            }, true);

            if (gallery.querySelector(":scope > .gallery-feed-card")) buildCarousel();
        })();

        /* ====================================================
           22. FINAL INITIALIZATION
        ==================================================== */

        console.info(
            "Isla De Amor Homepage initialized successfully."
        );
    }

    // jQuery-ready initialization; all existing homepage features and storage keys are preserved.
    if (window.jQuery) {
        jQuery(function () {
            initHomePage();
        });
    } else if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", initHomePage, { once: true });
    } else {
        initHomePage();
    }
})();

/* ============================================================
   MERGED: Frontend_Polish.js — homepage-only shared visual polish
   ============================================================ */
/* Shared jQuery scroll reveals and interactive polish for customer pages. */
(function ($, window, document) {
  'use strict';
  if (!document.querySelector('#customerGallery')) return;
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
   MERGED: Isla_Motion.js — shared homepage motion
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
