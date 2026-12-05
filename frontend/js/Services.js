/* ============================================================
   ISLA DE AMOR — SERVICES PAGE JAVASCRIPT (jQuery)
   Complete • Consolidated • Responsive 

   FEATURES:
   1. Shared light/dark theme
   2. Account / heart dropdown menu
   3. Floating search + suggestions + card filtering
   4. Admin-added services from localStorage
   5. Functional Favorites using favoriteServices
   6. Booking login guard + heart loader
   7. Quick View modal
   8. Scroll reveal 
   9. Active navigation
   10. Back to Top
   11. Keyboard accessibility
   12. Cross-tab storage synchronization

   IMPORTANT:
   - Requires jQuery 3.7.1 or compatible version.
   - Load this file only once on Services.php.
   - Keep existing HTML IDs and CSS classes.
   - Does not clear bookings, users, or adminServices.
============================================================ */

"use strict";

    // Build the exact customer Login.php URL from the project root.
    // This remains correct even when the page is opened from a nested route.
    const ISLA_APP_ROOT = window.location.pathname.split("/frontend/")[0];
    const ISLA_LOGIN_URL = ISLA_APP_ROOT + "/frontend/pages/Login.php";

(function ($) {
    if (window.__islaServicesInitialized) {
        console.info("Isla De Amor Services JS already initialized.");
        return;
    }

    window.__islaServicesInitialized = true;

    $(function () {
        /* ====================================================
           1. HELPERS
        ==================================================== */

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

                if (raw === null) return fallback;

                const value = JSON.parse(raw);
                return value ?? fallback;
            } catch (error) {
                console.warn("Invalid JSON in localStorage:", key, error);
                return fallback;
            }
        }

        function escapeHTML(value) {
            return String(value ?? "").replace(/[&<>"']/g, character => ({
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#39;"
            })[character]);
        }

        function normalizeText(value) {
            return String(value ?? "").trim().toLowerCase();
        }

        function isLoggedIn() {
            return (
                readStorage("isLoggedIn") === "true" ||
                Boolean(readStorage("currentUserId", ""))
            );
        }

        function getUserName() {
            return readStorage("userName", "My Account") || "My Account";
        }

        // Page helper is intentionally local to Services.js; Home_page.js has its own private scope.
        function getCurrentPage() {
            return (window.location.pathname.split("/").pop() || "Index.php").toLowerCase();
        }

        function getServiceId($card) {
            return String(
                $card.data("id") ||
                $card.attr("data-id") ||
                $card.data("service") ||
                $card.attr("data-service") ||
                ""
            );
        }

                  function getCardPriceText($card) {
            return String(
                $card.find(".price").first().text() ||
                $card.find(".package-price h2").first().text() ||
                $card.find(".extra-service-price").first().text() ||
                ""
            ).trim();
        }

function getCardDescriptionText($card) {
            return String(
                $card.find(".package-description").first().text() ||
                $card.find(".card-body p").first().text() ||
                $card.find("p").first().text() ||
                ""
            ).trim();
        }


        /* ====================================================
           2. SHARED LIGHT / DARK THEME
           Storage key: islaTheme
        ==================================================== */

        const THEME_KEY = "islaTheme:user-" + (localStorage.getItem("currentUserId") || "guest");
        const $themeToggle = $("#themeToggle");
        const $themeIcon = $("#themeIcon");

        function applyTheme(theme, save = false) {
            const selected = theme === "dark" ? "dark" : "light";
            const isDark = selected === "dark";

            $("body")
                .toggleClass("dark-mode", isDark)
                .toggleClass("light-mode", !isDark);

            if ($themeIcon.length) {
                $themeIcon.html(
                    isDark
                        ? '<i class="fa-regular fa-sun" aria-hidden="true"></i>'
                        : '<i class="fa-regular fa-moon" aria-hidden="true"></i>'
                );
            }

            if ($themeToggle.length) {
                $themeToggle
                    .attr("aria-pressed", String(isDark))
                    .attr(
                        "aria-label",
                        isDark ? "Switch to light mode" : "Switch to dark mode"
                    )
                    .prop(
                        "title",
                        isDark ? "Switch to Light Mode" : "Switch to Dark Mode"
                    );
            }

            if (save) {
                writeStorage(THEME_KEY, selected);
            }

            $(document).trigger("islaThemeChanged", [{
                theme: selected
            }]);
        }

        applyTheme(readStorage(THEME_KEY, "light"));

        // Services.js is the sole theme-toggle controller on Services.php.
        // Remove any stale copy of this namespaced handler before binding once.
        $themeToggle
            .off("click.islaServicesTheme")
            .on("click.islaServicesTheme", function (event) {
                event.preventDefault();

                const nextTheme = $("body").hasClass("dark-mode")
                    ? "light"
                    : "dark";

                applyTheme(nextTheme, true);
            });

        /* ====================================================
           3. ACCOUNT / HEART MENU
        ==================================================== */

        const $menuDropdown = $(
            "#menuDropdown, .heart-menu-dropdown, .profile-dropdown"
        ).first();

        const $menuToggle = $(
            "#menuToggle, #heartMenuToggle, #accountToggle, " +
            ".heart-menu-toggle, .account-toggle"
        ).first();

        const $profileBut = $(".profile-img");
        const $profileDropdown = $(".profile-dropdown");

        const $heartMenuWrapper = $(
            "#heartMenuWrapper, .heart-menu-wrapper"
        ).first().length
            ? $("#heartMenuWrapper, .heart-menu-wrapper").first()
            : $menuToggle.parent();

        function createAccountLinks() {
            if (!isLoggedIn()) {
                return `
                    <a href="${ISLA_LOGIN_URL}" class="dropdown-item">
                        <i class="fa-solid fa-right-to-bracket"
                           aria-hidden="true"></i>
                        <span>Sign In / Register</span>
                    </a>
                `;
            }

            const safeName = escapeHTML(getUserName());

            return `
                <div class="dropdown-user">
                    <span class="dropdown-avatar">
                        <i class="fa-regular fa-user"
                           aria-hidden="true"></i>
                    </span>

                    <div class="dropdown-user-info">
                        <strong>${safeName}</strong>
                        <small>Welcome to Isla De Amor</small>
                    </div>
                </div>

                <div class="dropdown-divider"></div>

                <a href="My_profile.php" class="dropdown-item">
                    <i class="fa-regular fa-user"
                       aria-hidden="true"></i>
                    <span>My Profile</span>
                </a>

                <a href="My_bookings.php" class="dropdown-item">
                    <i class="fa-regular fa-calendar-check"
                       aria-hidden="true"></i>
                    <span>My Bookings</span>
                </a>

                <a href="Settings.php" class="dropdown-item">
                    <i class="fa-solid fa-gear"
                       aria-hidden="true"></i>
                    <span>Settings</span>
                </a>

                <a href="Favorites.php" class="dropdown-item">
                    <i class="fa-regular fa-heart"
                       aria-hidden="true"></i>
                    <span>My Favorites</span>
                </a>

                <a href="Wedding_Invitation.php"
                   class="dropdown-item"
                   id="openWeddingInvitation">
                    <i class="fa-regular fa-envelope"
                       aria-hidden="true"></i>
                    <span>Wedding Invitation</span>
                </a>

                <div class="dropdown-divider"></div>

                <a href="Logout.php"
                   class="dropdown-item logout-item"
                   id="logoutBtn"
                   data-logout="true">
                    <i class="fa-solid fa-right-from-bracket"
                       aria-hidden="true"></i>
                    <span>Logout</span>
                </a>
            `;
        }

        
function renderAccountMenu() {
    const loggedIn = isLoggedIn();

    const dropdownElements = new Set();

    if ($menuDropdown.length) {
        dropdownElements.add($menuDropdown[0]);
    }

    $profileDropdown.each(function () {
        dropdownElements.add(this);
    });

    dropdownElements.forEach(function (element) {
        const $dropdown = $(element);

        
        $dropdown.html(createAccountLinks());

        
        $dropdown
            .removeClass("active show")
            .attr("aria-hidden", "true")
            .css("display", "none");
    });

    if ($menuToggle.length) {
        $menuToggle
            .html(loggedIn
                ? '<i class="fa-regular fa-heart" aria-hidden="true"></i>'
                : '<i class="fa-regular fa-user" aria-hidden="true"></i>')
            .attr({
                "aria-label": loggedIn
                    ? "Open my account menu"
                    : "Open sign in or register menu",
                "aria-expanded": "false"
            });

        if ($menuDropdown.attr("id")) {
            $menuToggle.attr(
                "aria-controls",
                $menuDropdown.attr("id")
            );
        }
    }
}

function openAccountMenu() {
    $profileDropdown.hide().attr("aria-hidden", "true");

    if ($menuDropdown.length) {
        $menuDropdown
            .addClass("active")
            .attr("aria-hidden", "false")
            .css("display", "block");
    }

    $menuToggle.attr("aria-expanded", "true");
}

function closeAccountMenu() {
    $menuDropdown
        .removeClass("active show")
        .attr("aria-hidden", "true")
        .css("display", "none");

    $menuToggle.attr("aria-expanded", "false");

    $profileDropdown
        .hide()
        .attr("aria-hidden", "true");
}

renderAccountMenu();

$menuToggle.off("click.servicesAccount").on(
    "click.servicesAccount",
    function (event) {
        event.preventDefault();
        event.stopPropagation();

        if ($menuDropdown.hasClass("active")) {
            closeAccountMenu();
        } else {
            openAccountMenu();
        }
    }
);

$(document)
    .off("click.servicesAccountOutside")
    .on("click.servicesAccountOutside", function (event) {
        const clickedInside = $(event.target).closest(
            "#menuDropdown, .heart-menu-dropdown, " +
            "#menuToggle, #heartMenuToggle, #accountToggle, " +
            ".heart-menu-toggle, .account-toggle"
        ).length > 0;

        if (!clickedInside) {
            closeAccountMenu();
        }
    });

$(document)
    .off("keydown.servicesAccountEscape")
    .on("keydown.servicesAccountEscape", function (event) {
        if (event.key === "Escape") {
            closeAccountMenu();
        }
    });


        /* ====================================================
           4. LOGOUT
           Preserves bookings, users, services and theme.
        ==================================================== */

        $(document).on(
            "click",
            "#logoutBtn, #profileLogoutBtn, [data-logout='true']",
            function (event) {
                event.preventDefault();

                const currentPage =
                    window.location.pathname.split("/").pop() ||
                    "Services.php";

                const allowedPages = [
                    "Home_page.php",
                    "Services.php",
                    "Contact_Us.php",
                    "Book_Now.php"
                ];

                const returnPage = allowedPages.includes(currentPage)
                    ? currentPage
                    : "Services.php";

                window.location.href =
                    "Logout.php?return=" + encodeURIComponent(returnPage);
            }
        );

        /* ====================================================
           5. FLOATING SEARCH
        ==================================================== */

        const $searchToggle = $("#searchToggle");
        const $searchPanel = $("#floatingSearchPanel");
        const $searchInput = $("#searchInput");
        const $clearSearch = $("#clearSearch");
        const $searchResultMessage = $("#searchResultMessage");

        let $searchResults = $("#searchResults");

        if ($searchPanel.length && !$searchResults.length) {
            $searchResults = $('<div>', {
                id: "searchResults",
                class: "search-results",
                "aria-live": "polite"
            });

            if ($searchResultMessage.length) {
                $searchResultMessage.after($searchResults);
            } else {
                $searchPanel.append($searchResults);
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
            if (!$searchResults.length) return;

            const query = normalizeText(rawQuery);
            $searchResults.empty();

            if (!query) {
                $("<div>", {
                    class: "no-search-results",
                    text: "Popular searches: venue, gown, catering, photography, packages."
                }).appendTo($searchResults);

                $searchResultMessage.text(
                    "Type a keyword to search wedding services."
                );

                return;
            }

            const words = query.split(/\s+/).filter(Boolean);

            const matches = searchItems.concat(window.IslaCatalogSearch?.items || []).filter(function (item) {
                const searchableText = (
                    item.title + " " +
                    item.description + " " +
                    item.keywords
                ).toLowerCase();

                return words.every(word => searchableText.includes(word));
            }).slice(0, 8);

            if (!matches.length) {
                $("<div>", {
                    class: "no-search-results",
                    text: "No matching results. Try venue, gown, catering, or photography."
                }).appendTo($searchResults);

                $searchResultMessage.text("No results found.");
                return;
            }

            matches.forEach(function (item) {
                const $link = $("<a>", {
                    class: "search-result",
                    href: item.url
                });

                const $copy = $("<span>", {
                    class: "search-result-copy"
                });

                $("<strong>", {
                    text: item.title
                }).appendTo($copy);

                $("<small>", {
                    text: item.description
                }).appendTo($copy);

                $("<span>", {
                    class: "result-arrow",
                    text: "→",
                    "aria-hidden": "true"
                }).appendTo($link);

                $link.empty().append($copy).append(
                    $("<span>", {
                        class: "result-arrow",
                        text: "→",
                        "aria-hidden": "true"
                    })
                );

                $searchResults.append($link);
            });

            $searchResultMessage.text(
                `${matches.length} result${matches.length === 1 ? "" : "s"} found.`
            );
        }

        window.addEventListener("isla:catalog-search-updated", function () {
            renderSearchResults($searchInput.val() || "");
        });

        function openSearch() {
            if (!$searchPanel.length) return;

            $searchPanel
                .prop("hidden", false)
                .addClass("active")
                .attr("aria-hidden", "false");

            $searchToggle
                .attr("aria-expanded", "true")
                .attr("aria-label", "Close search");

            window.IslaCatalogSearch?.refresh(true);
            renderSearchResults($searchInput.val() || "");
            filterCards();

            $searchInput.trigger("focus");
        }

        function closeSearch() {
            if (!$searchPanel.length) return;

            $searchPanel
                .removeClass("active")
                .attr("aria-hidden", "true");

            $searchToggle
                .attr("aria-expanded", "false")
                .attr("aria-label", "Open search");

            window.setTimeout(function () {
                if (!$searchPanel.hasClass("active")) {
                    $searchPanel.prop("hidden", true);
                }
            }, 260);
        }

        if ($searchPanel.length) {
            $searchPanel.attr("aria-hidden", "true");

            if (!$searchPanel.hasClass("active")) {
                $searchPanel.prop("hidden", true);
            }

            $searchPanel.on("click", function (event) {
                event.stopPropagation();
            });
        }

        $searchToggle.on("click", function (event) {
            event.preventDefault();
            event.stopPropagation();

            if (
                !$searchPanel.length ||
                $searchPanel.prop("hidden") ||
                !$searchPanel.hasClass("active")
            ) {
                openSearch();
            } else {
                closeSearch();
            }
        });

        $searchInput.on("input", function () {
            renderSearchResults($(this).val());
            filterCards();
        });

        $searchInput.on("keydown", function (event) {
            if (event.key === "Escape") {
                closeSearch();
            }

            if (event.key === "Enter" && $searchResults.length) {
                const $firstResult = $searchResults.find("a.search-result").first();

                if ($firstResult.length) {
                    window.location.href = $firstResult.attr("href");
                }
            }
        });

        $clearSearch.on("click", function () {
            if (!$searchInput.length) return;

            $searchInput.val("");
            renderSearchResults("");
            filterCards();
            $searchInput.trigger("focus");
        });

                /* Public service cards are rendered server-side from published database rows. */

        /* ====================================================
           7. SERVICE FILTERING
        ==================================================== */

        function filterCards() {
            const query = normalizeText($searchInput.val() || "");
            const queryWords = query.split(/\s+/).filter(Boolean);

            const $cards = $(".card, .package-card, .extra-service-card");

            let visibleCount = 0;

            $cards.each(function () {
                const $card = $(this);

                const title = normalizeText(
                    $card.find("h3").first().text()
                );

                const description = normalizeText(getCardDescriptionText($card));


                const price = normalizeText(getCardPriceText($card));

                const searchableText = `${title} ${description} ${price}`;

                const matches = queryWords.length === 0 ||
                    queryWords.every(word => searchableText.includes(word));

                $card.prop("hidden", !matches);
                $card.css("display", matches ? "" : "none");

                if (matches) visibleCount++;
            });

            if ($searchResultMessage.length && query) {
                $searchResultMessage.text(
                    visibleCount
                        ? `Showing ${visibleCount} result${visibleCount === 1 ? "" : "s"} for "${query}"`
                        : `No services found for "${query}"`
                );
            }
        }

        /* ====================================================
           8. FAVORITES
           Storage key: favoriteServices
        ==================================================== */

        function getFavorites() {
            const stored = readJSON("favoriteServices", []);

            if (!Array.isArray(stored)) return [];

            return stored.map(function (item) {
                if (item && typeof item === "object") {
                    return String(item.id ?? item.serviceId ?? "");
                }

                return String(item);
            }).filter(Boolean);
        }

        function restoreFavorites() {
            const favorites = getFavorites();

            $(".favorite-btn").each(function () {
                const $button = $(this);
                const $card = $button.closest("[data-id], [data-service]");
                const id = getServiceId($card);
                const isFavorite = id !== "" && favorites.includes(id);

                $button
                    .toggleClass("active", isFavorite)
                    .attr("aria-pressed", String(isFavorite))
                    .attr(
                        "aria-label",
                        isFavorite
                            ? "Remove from favorites"
                            : "Add to favorites"
                    )
                    .html(
                        isFavorite
                            ? '<i class="fa-solid fa-heart" aria-hidden="true"></i>'
                            : '<i class="fa-regular fa-heart" aria-hidden="true"></i>'
                    );
            });
        }

        // Favorite clicks are handled by the shared Favorites.js module,
        // which writes to MySQL for signed-in customers and local cache for guests.
        // This page keeps restoreFavorites() only for initial visual state.

        /* ====================================================
           9. QUICK VIEW / PREVIEW MODAL
        ==================================================== */

        const $modal = $("#quickView");
        const $closeModalButton = $("#closeModal");

        function openQuickView($card) {
            if (!$modal.length || !$card || !$card.length) return;

            const title = $card.find("h3").first().text() || "Wedding Service";
            const description = getCardDescriptionText($card);
            const image = $card.find("img").first().attr("src") || "";
            const price = getCardPriceText($card);

            $("#serviceTitle").text(title);
            $("#serviceDescription").text(description);

            if ($("#serviceImage").length && image) {
                $("#serviceImage")
                    .attr("src", image)
                    .attr("alt", title);
            }

            $("#servicePrice").text(price);

            $modal
                .css("display", "flex")
                .attr("aria-hidden", "false");

            $("body").addClass("modal-open");
            $closeModalButton.trigger("focus");
        }

        function closeQuickView() {
            if (!$modal.length) return;

            $modal
                .hide()
                .attr("aria-hidden", "true");

            $("body").removeClass("modal-open");
        }

        $(document).on("click", ".preview-btn", function (event) {
            event.preventDefault();

            openQuickView(
                $(this).closest(".card, .package-card, .extra-service-card")
            );
        });

        $(document).on(
            "dblclick",
            ".card, .package-card, .extra-service-card",
            function (event) {
                if ($(event.target).closest("a, button, input").length) {
                    return;
                }

                openQuickView($(this));
            }
        );

        $closeModalButton.on("click", closeQuickView);

        $modal.on("click", function (event) {
            if (event.target === this) {
                closeQuickView();
            }
        });

        /* ====================================================
           10. BOOKING LOGIN GUARD + HEART LOADER
        ==================================================== */

        function isBookingControl($element) {
            const href = $element.attr("href") || "";
            const text = normalizeText($element.text());
            const action = normalizeText(
             $element.is("[data-booking-link]") || ""
            );

            return (
                /book[_\s-]?now\.php/i.test(href) ||
                                /book now|book your dream wedding|start a booking|choose (essential|silver|gold|diamond)/i.test(text) ||

                action === "booking" ||
                $element.is("[data-booking-package]")
            );
        }

        $(document).on(
            "click",
                        'a[href], button[data-booking-link], [data-booking-link], [data-booking-package]',

            async function (event) {
                const $control = $(this);

                if (!isBookingControl($control)) return;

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

                const href = $control.attr("href") || "";

                if (!/book[_\s-]?now\.php/i.test(href)) return;

                const $loader = $("#heartLoader");

                if ($loader.length && $control.is("a")) {
                    event.preventDefault();

                    $loader
                        .addClass("show")
                        .attr("aria-hidden", "false");

                    const destination = $control.prop("href");

                    window.setTimeout(function () {
                        window.location.href = destination;
                    }, 700);
                }
            }
        );

        /* ====================================================
           11. SMOOTH SCROLL
        ==================================================== */

        $('a[href^="#"]').on("click", function (event) {
            const href = $(this).attr("href");

            if (!href || href === "#") return;

            let $target;

            try {
                $target = $(href);
            } catch (error) {
                return;
            }

            if (!$target.length) return;

            event.preventDefault();

            const targetElement = $target.get(0);

            if (targetElement && typeof targetElement.scrollIntoView === "function") {
                targetElement.scrollIntoView({
                    behavior: reducedMotion ? "auto" : "smooth",
                    block: "start"
                });
            }
        });

        /* ====================================================
           12. SCROLL REVEAL
        ==================================================== */

        let revealObserver = null;

        if (!reducedMotion && "IntersectionObserver" in window) {
            revealObserver = new IntersectionObserver(
                function (entries, observer) {
                    entries.forEach(function (entry) {
                        if (!entry.isIntersecting) return;

                        $(entry.target).addClass("visible is-visible");
                        observer.unobserve(entry.target);
                    });
                },
                {
                    threshold: 0.12,
                    rootMargin: "0px 0px -30px 0px"
                }
            );
        }

        function observeRevealItems() {
            const $items = $(
                ".stat-card, .stat-box, .package-card, .card, " +
                ".extra-service-card, .benefit-item, " +
                ".section-heading, .package-note, " +
                ".services-cta, .service-section"
            );

            $items.each(function (index) {
                const $item = $(this);

                $item.addClass("reveal");

                if ($item.attr("data-reveal-observed") === "true") {
                    return;
                }

                $item.attr("data-reveal-observed", "true");

                this.style.setProperty(
                    "--reveal-delay",
                    `${(index % 5) * 70}ms`
                );

                if (revealObserver) {
                    revealObserver.observe(this);
                } else {
                    $item.addClass("visible is-visible");
                }
            });
        }

        observeRevealItems();

        /* ====================================================
           14. BACK TO TOP
        ==================================================== */

        const $backToTop = $("#backToTop");

        function updateBackToTop() {
            if (!$backToTop.length) return;

            $backToTop.toggleClass("visible", window.scrollY > 350);
        }

        $(window).on("scroll", updateBackToTop);

        updateBackToTop();

        $backToTop.on("click", function (event) {
            event.preventDefault();

            window.scrollTo({
                top: 0,
                behavior: reducedMotion ? "auto" : "smooth"
            });
        });

        /* ====================================================
           15. ACTIVE NAVIGATION
        ==================================================== */

        const currentPage = getCurrentPage();

        $(".nav-links a[href], .navbar a[href]").each(function () {
            const $link = $(this);
            const href = $link.attr("href") || "";

            if (
                !href ||
                href === "#" ||
                href.startsWith("javascript:")
            ) {
                return;
            }

            let linkPage;

            try {
                linkPage = new URL(
                    href,
                    window.location.href
                ).pathname.split("/").pop().toLowerCase();
            } catch (error) {
                return;
            }

            const isCurrent = linkPage === currentPage;

            if (isCurrent && !$link.hasClass("btn-booknow")) {
                $link
                    .addClass("active")
                    .attr("aria-current", "page");
            } else {
                $link
                    .removeClass("active")
                    .removeAttr("aria-current");
            }
        });

        /* ====================================================
           16. CROSS-TAB STORAGE SYNC
        ==================================================== */

        $(window).on("storage", function (event) {
            const originalEvent = event.originalEvent || event;
            const key = originalEvent.key;

            if (key === THEME_KEY) {
                applyTheme(
                    originalEvent.newValue === "dark" ? "dark" : "light"
                );
            }

            if (
                [
                    "isLoggedIn",
                    "userName",
                    "userEmail",
                    "currentUserId"
                ].includes(key)
            ) {
                renderAccountMenu();
            }

            if (key === "favoriteServices") {
                restoreFavorites();
            }

        });

        /* ====================================================
           17. OUTSIDE CLICK
        ==================================================== */

        $(document).on("click", function (event) {
            const target = event.target;

            if (
                $menuDropdown.length &&
                !$menuDropdown.is(target) &&
                !$menuDropdown.has(target).length &&
                !$menuToggle.is(target) &&
                !$menuToggle.has(target).length &&
                !$heartMenuWrapper.is(target) &&
                !$heartMenuWrapper.has(target).length
            ) {
                closeAccountMenu();
            }

            if (
                $profileDropdown.length &&
                !$(target).closest(".profile-dropdown, .profile-img").length
            ) {
                $profileDropdown.hide();
            }

            if (
                $searchPanel.length &&
                !$searchPanel.prop("hidden") &&
                !$(target).closest("#floatingSearchPanel, #searchToggle").length
            ) {
                closeSearch();
            }
        });

        /* ====================================================
           18. ESCAPE KEY
        ==================================================== */

        $(document).on("keydown", function (event) {
            if (event.key !== "Escape") return;

            closeAccountMenu();
            closeSearch();
            closeQuickView();
        });

        /* ====================================================
           19. URL PARAMETERS
        ==================================================== */

        const params = new URLSearchParams(window.location.search);

        const selectedPackage = params.get("package");
        const selectedService = params.get("service");

        if (selectedPackage || selectedService) {
            console.info("Selected package:", selectedPackage);
            console.info("Selected service:", selectedService);
        }

        /* ====================================================
           20. FINAL INITIALIZATION
        ==================================================== */

        restoreFavorites();
        renderSearchResults($searchInput.val() || "");
        filterCards();

        console.info(
            "Isla De Amor Services initialized successfully with jQuery."
        );
    });
})(jQuery);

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
    }, { threshold: 0.12, rootMargin: '0px 0px -45px 0px' });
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
   END OF SERVICES.JS (with Frontend_Polish.js + Isla_Motion.js merged)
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
