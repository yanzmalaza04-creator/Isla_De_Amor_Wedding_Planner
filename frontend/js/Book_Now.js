
        /* ============================================================
        ISLA DE AMOR — BOOKING SYSTEM & SHARED INTERACTIONS (jQuery 3.7.1)
        Complete • Consolidated • Responsive • jQuery event handling

        FEATURES:
        1. Booking form and booking history
        2. Dynamic admin services (array or category-object storage)
        3. Price calculator
        4. Service preselection from URL/localStorage
        5. Wedding package auto-fill
        6. Guest recommendations
        7. Love meter
        8. Wedding countdown
        9. Light/dark theme switcher
        10. Heart/account dropdown
        11. Floating search below the navbar
        12. Search keyboard shortcuts
        13. Booking loader, success modal and confetti
        14. Newsletter demo
        15. Back-to-top button
        16. Escape key and outside-click handling

        IMPORTANT:
        - Keep your existing HTML IDs and CSS class names.
        - Keep existing localStorage keys.
        - Never intentionally clear existing bookings.
        - Only ONE booking submit listener.
        - Only ONE theme listener and account-menu handler.
        ============================================================ */

        (() => {
            "use strict";

    // Build the exact customer Login.php URL from the project root.
    // This remains correct even when the page is opened from a nested route.
    const ISLA_APP_ROOT = window.location.pathname.split("/frontend/")[0];
    const ISLA_LOGIN_URL = ISLA_APP_ROOT + "/frontend/pages/Login.php";

            // jQuery must be loaded before this file.
            if (!window.jQuery) {
                console.error("Isla De Amor requires jQuery 3.7.1 before this script.");
                return;
            }

            // Prevent this script from initializing twice.
            if (window.__islaBookingSystemInitialized) return;
            window.__islaBookingSystemInitialized = true;

            $(document).ready(initializeIslaDeAmor);

            function initializeIslaDeAmor() {
                const getEl = (selector, parent = document) =>
                    parent.querySelector(selector);

                const getAll = (selector, parent = document) =>
                    Array.from(parent.querySelectorAll(selector));

                const body = document.body;

                // ====================================================
                // 1. SHARED ELEMENTS
                // ====================================================

                const bookingForm = getEl("#bookingForm");
                const totalDisplay = getEl("#totalPrice");
                const guestCount = getEl("#guestCount");
                const weddingDateInput = getEl("#weddingDate");
                const recommendation = getEl("#guestRecommendation");

                const bookingLoader = getEl("#bookingLoader");
                const successModal = getEl("#successModal");
                const closeSuccess = getEl("#closeSuccess");

                const countdownDays = getEl("#countDays");
                const countdownHours = getEl("#countHours");
                const countdownMinutes = getEl("#countMinutes");

                const lovePercent = getEl("#lovePercent");

                const themeToggle = getEl("#themeToggle");
                const themeIcon = getEl("#themeIcon");

                const menuDropdown =
            document.getElementById("menuDropdown") ||
            document.querySelector(".profile-dropdown");

        const profileButton =
            document.querySelector(".profile-img");

        const profileDropdown =
            document.querySelector(".profile-dropdown");

        const menuToggle =
            document.getElementById("menuToggle") ||
            document.getElementById("heartMenuToggle") ||
            document.querySelector(".heart-menu-toggle") ||
            document.querySelector(".menu-toggle");

        const heartMenuWrapper =
            document.getElementById("heartMenuWrapper") ||
            document.querySelector(".heart-menu-wrapper") ||
            menuToggle?.parentElement;

                const searchToggle = document.getElementById("searchToggle");
                const searchPanel =
                    document.getElementById("floatingSearchPanel");

                const searchInput = document.getElementById("searchInput");
                let searchResults = document.getElementById("searchResults");

                const clearSearch = document.getElementById("clearSearch");
                const searchBtn = document.getElementById("searchBtn");

                const backToTop = getEl("#backToTop");
                const newsletterForm = getEl("#newsletterForm");

                let selectedPackage = "";
                let isSubmitting = false;
                let loveMeterDirection = 1;
                let loveMeterValue = 90;

                const THEME_KEY = "islaTheme:user-" + (window.islaCurrentUser?.id || localStorage.getItem("currentUserId") || "guest");
                const LEGACY_THEME_KEY = "islaTheme";

                // ====================================================
                // 2. SAFE HELPERS
                // ====================================================

                function readStorage(key, fallback = null) {
                    try {
                        const value = localStorage.getItem(key);
                        return value === null ? fallback : value;
                    } catch (error) {
                        console.error("Could not read storage:", key, error);
                        return fallback;
                    }
                }

                function writeStorage(key, value) {
                    try {
                        localStorage.setItem(key, value);
                        return true;
                    } catch (error) {
                        console.error("Could not write storage:", key, error);
                        return false;
                    }
                }

                function removeStorage(key) {
                    try {
                        localStorage.removeItem(key);
                    } catch (error) {
                        console.error("Could not remove storage:", key, error);
                    }
                }

                /* ============================================================
        SAFE JSON STORAGE HELPER
        Fixed • Validated • Error-Handled
        ============================================================ */

        function getSavedJSON(key, fallback = null) {
            try {
                const value = localStorage.getItem(key);
                if (value === null || value.trim() === "") {
                    return fallback;
                }
                return JSON.parse(value);

            } catch (error) {
                console.error(
                    `Could not read saved JSON for "${key}":`,
                    error
                );

                return fallback;
            }
        }

                function safeText(value) {
                    return String(value == null ? "" : value);
                }

                function escapeHTML(value) {
                    return safeText(value).replace(/[&<>"']/g, character => ({
                        "&": "&amp;",
                        "<": "&lt;",
                        ">": "&gt;",
                        '"': "&quot;",
                        "'": "&#39;"
                    })[character]);
                }

                function normalizeText(value) {
                    return safeText(value)
                        .toLowerCase()
                        .replace(/[_-]+/g, " ")
                        .replace(/\s+/g, " ")
                        .trim();
                }


        /* ============================================================
        ISLA DE AMOR — SHARED HELPER FUNCTIONS
        Fixed • Consolidated • Safe Storage Values
        ============================================================ */

        if (window.islaCurrentUser && window.islaCurrentUser.id) {
            writeStorage("isLoggedIn", "true");
            writeStorage("currentUserId", String(window.islaCurrentUser.id));
            if (window.islaCurrentUser.name && !readStorage("userName", "")) {
                writeStorage("userName", window.islaCurrentUser.name);
            }
            if (window.islaCurrentUser.email && !readStorage("userEmail", "")) {
                writeStorage("userEmail", window.islaCurrentUser.email);
            }
        }

        function isLoggedIn() {
            if (window.islaCurrentUser && window.islaCurrentUser.id) {
                return true;
            }

            const loggedIn =
                readStorage("isLoggedIn", "false") === "true";

            const userId = String(
                readStorage("currentUserId", "") ?? ""
            ).trim();

            const validUserId =
                userId !== "" &&
                userId !== "null" &&
                userId !== "undefined";

            return loggedIn || validUserId;
        }

        function getUserName() {
            if (window.islaCurrentUser && window.islaCurrentUser.name) {
                return window.islaCurrentUser.name;
            }

            return (
                String(readStorage("userName", "") ?? "").trim() ||
                String(readStorage("name", "") ?? "").trim() ||
                "Wedding Planner"
            );
        }

        function getCurrentEmail() {
            if (window.islaCurrentUser && window.islaCurrentUser.email) {
                return window.islaCurrentUser.email;
            }

            return (
                String(readStorage("userEmail", "") ?? "").trim() ||
                String(readStorage("currentUserEmail", "") ?? "").trim()
            );
        }

        function formatPrice(amount) {
            const numericAmount = Number(amount);

            const validAmount = Number.isFinite(numericAmount)
                ? numericAmount
                : 0;

            return "₱" + validAmount.toLocaleString("en-PH", {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function getNumberFromPrice(priceText) {
            if (typeof priceText === "number") {
                return Number.isFinite(priceText) ? priceText : 0;
            }

            const cleanedPrice = String(priceText ?? "")
                .replace(/,/g, "")
                .replace(/[^0-9.-]/g, "");

            const amount = Number(cleanedPrice);

            return Number.isFinite(amount) ? amount : 0;
        }

        function showNotice(message) {
            window.IslaUI.notice(String(message ?? ""));
        }

                // ====================================================
                // 3. LIGHT / DARK THEME — ONE IMPLEMENTATION
                // ====================================================

                function applyTheme(theme, save = false) {
                    const selected = theme === "dark" ? "dark" : "light";
                    const isDark = selected === "dark";

                    body.classList.toggle("dark-mode", isDark);
                    body.classList.toggle("light-mode", !isDark);

                    if (themeIcon) {
                        themeIcon.innerHTML = isDark
                            ? '<i class="fa-regular fa-sun" aria-hidden="true"></i>'
                            : '<i class="fa-regular fa-moon" aria-hidden="true"></i>';

                        themeIcon.setAttribute("aria-hidden", "true");
                    }

                    if (themeToggle) {
                        themeToggle.setAttribute("aria-pressed", String(isDark));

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

                const savedTheme = readStorage(THEME_KEY, readStorage(LEGACY_THEME_KEY, "light"));
                applyTheme(savedTheme === "dark" ? "dark" : "light");

                if (themeToggle) {
                    $(themeToggle).on("click", event => {
                        event.preventDefault();

                        const nextTheme = body.classList.contains("dark-mode")
                            ? "light"
                            : "dark";

                        applyTheme(nextTheme, true);
                    });
                }


        /* ====================================================
        3. ACCOUNT / HEART MENU
        ISLA DE AMOR — JQUERY + BOOTSTRAP 5
        ==================================================== */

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


        <!-- WEDDING INVITATION LINK -->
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

                    <i class="fa-solid fa-right-from-bracket"
                    aria-hidden="true"></i>

                    <span>Logout</span>
                </a>
            `;
        }


        /* ====================================================
        WEDDING INVITATION NAVIGATION
        Isla De Amor Homepage
        ==================================================== */

        $(document)
            .off("click.islaInvitation", "#openWeddingInvitation")
            .on(
                "click.islaInvitation",
                "#openWeddingInvitation",
                function (event) {

                    event.preventDefault();


                    if (readStorage("isLoggedIn") !== "true") {
                        window.location.href = ISLA_LOGIN_URL;
                        return;
                    }


                    window.location.href = "Wedding_Invitation.php";
                }
            );



                function renderAccountMenu() {
                    const loggedIn = isLoggedIn();

                    const dropdowns = new Set([
                        menuDropdown,
                        profileDropdown
                    ]);

                    dropdowns.forEach(dropdown => {
                        if (!dropdown) return;

                        const wasOpen =
                            dropdown.classList.contains("active") ||
                            dropdown.style.display === "block";

                        dropdown.innerHTML = createAccountLinks();

                        if (dropdown === menuDropdown) {
                            dropdown.classList.toggle("active", wasOpen);

                            dropdown.setAttribute(
                                "aria-hidden",
                                String(!wasOpen)
                            );
                        } else {
                            dropdown.style.display =
                                wasOpen ? "block" : "none";
                        }
                    });

                    if (menuToggle) {
                        menuToggle.innerHTML = loggedIn
                            ? '<i class="fa-regular fa-heart" aria-hidden="true"></i>'
                            : '<i class="fa-regular fa-user" aria-hidden="true"></i>';

                        menuToggle.setAttribute(
                            "aria-label",
                            loggedIn
                                ? "Open my account menu"
                                : "Sign in or register"
                        );

                        menuToggle.setAttribute(
                            "aria-expanded",
                            String(
                                menuDropdown?.classList.contains("active") || false
                            )
                        );

                        if (menuDropdown?.id) {
                            menuToggle.setAttribute(
                                "aria-controls",
                                menuDropdown.id
                            );
                        }
                    }
                }

                function openAccountMenu() {
                    if (menuDropdown) {
                        menuDropdown.classList.add("active");
                        menuDropdown.setAttribute("aria-hidden", "false");
                    }

                    menuToggle?.setAttribute("aria-expanded", "true");

                    if (profileDropdown) {
                        profileDropdown.style.display = "none";
                    }
                }

                function closeAccountMenu() {
                    menuDropdown?.classList.remove("active");

                    menuDropdown?.setAttribute("aria-hidden", "true");

                    menuToggle?.setAttribute("aria-expanded", "false");

                    if (profileDropdown) {
                        profileDropdown.style.display = "none";
                    }
                }

                function closeProfileMenu() {
            if (profileDropdown) {
                profileDropdown.style.display = "none";
            }

            if (profileButton) {
                profileButton.setAttribute("aria-expanded", "false");
            }
        }

                renderAccountMenu();

                $(menuToggle).on("click", event => {
                    event.preventDefault();
                    event.stopPropagation();

                    if (menuDropdown?.classList.contains("active")) {
                        closeAccountMenu();
                    } else {
                        openAccountMenu();
                    }
                });

                $(profileButton).on("click", event => {
            event.preventDefault();
            event.stopPropagation();

            if (!isLoggedIn()) {
                window.location.href = ISLA_LOGIN_URL;
                return;
            }

            if (!profileDropdown) return;

            const opening =
                profileDropdown.style.display !== "block";

            profileDropdown.style.display =
                opening ? "block" : "none";

            profileButton.setAttribute(
                "aria-expanded",
                String(opening)
            );

            menuDropdown?.classList.remove("active");
            menuDropdown?.setAttribute("aria-hidden", "true");

            menuToggle?.setAttribute("aria-expanded", "false");
        });


        /* ====================================================
        4. LOGOUT
        Preserves bookings, users, admin services and theme
        Cancel = keep account logged in
        OK = log out and redirect to Logout.php
        ==================================================== */

        $(document).on("click", function (event) {
            const target = event.target;
            if (!target?.closest) return;

            const logoutLink = target.closest(
                "#logoutBtn, #profileLogoutBtn, [data-logout='true']"
            );

            if (!logoutLink) return;

            event.preventDefault();

            const currentPage =
                window.location.pathname.split("/").pop() || "Home_page.php";

            const allowedPages = [
                "Home_page.php",
                "Services.php",
                "Contact_Us.php",
                "Book_Now.php"
            ];

            const returnPage = allowedPages.includes(currentPage)
                ? currentPage
                : "Book_Now.php";

            window.location.href =
                "Logout.php?return=" + encodeURIComponent(returnPage);
        });


                // ====================================================
                // 5. PRICE CALCULATOR
                // ====================================================

                function calculateTotal() {
                    let total = 0;

                    // Include the selected wedding package exactly once.
                    const packageSelect = getEl("#selectedPackage");
                    if (packageSelect && packageSelect.tagName === "SELECT") {
                        const packageOption = packageSelect.options[packageSelect.selectedIndex];
                        if (packageOption && packageOption.value) {
                            total += Number(packageOption.dataset.price) || 0;
                        }
                    } else if (packageSelect && packageSelect.value) {
                        total += Number(packageSelect.dataset.price) || 0;
                    }

                    getAll(".price-select").forEach(select => {
                        const option = select.options[select.selectedIndex];

                        if (option && select.dataset.packageIncluded !== "true") {
                            total += Number(option.dataset.price) || 0;
                        }
                    });

                    getAll(".price-check:checked").forEach(check => {
                        if (check.dataset.packageIncluded !== "true") {
                            total += Number(check.dataset.price) || 0;
                        }
                    });

                    if (totalDisplay) {
                        totalDisplay.textContent = formatPrice(total);
                    }

                    const depositEstimate = getEl("#paymentDepositEstimate");
                    const paymentMethod = getEl("#paymentMethod")?.value || "";
                    if (depositEstimate) {
                        depositEstimate.textContent =
                            paymentMethod === "GCash" || paymentMethod === "Bank Transfer"
                                ? `Required 50% deposit: ${formatPrice(Math.round(total * 50) / 100)}. Upload proof after transferring.`
                                : paymentMethod === "Cash / On-site"
                                    ? "No upfront receipt is required for cash / on-site payment."
                                    : "Choose GCash or bank transfer to see the required 50% deposit.";
                    }

                    return total;
                }

                // One delegated listener supports static and dynamic price fields.
                $(document).on("change", event => {
                    if (
                        event.target.matches(".price-select") ||
                        event.target.matches(".price-check") ||
                        event.target.matches("#selectedPackage") ||
                        event.target.matches("#paymentMethod")
                    ) {
                        if (event.target.matches("#selectedPackage")) {
                            selectedPackage = event.target.value || "";
                            const summary = getEl("#selectedServiceSummary");
                            if (summary) {
                                const price = event.target.selectedOptions[0]?.dataset.price || 0;
                                summary.textContent = selectedPackage
                                    ? `${selectedPackage} package selected — ${formatPrice(price)}`
                                    : "No package selected yet. You can choose one above.";
                            }
                        }
                        window.islaApplyPackageInclusions?.(event.target);
                        calculateTotal();
                    }
                });

                // Keep the booking form and total in sync with the package cards.
                $(document).on("isla:packageSelected", function (_event, packageData) {
                    if (!packageData) return;
                    selectedPackage = safeText(packageData.name).trim();
                    writeStorage("selectedPackage", selectedPackage);
                    writeStorage("selectedPackagePrice", Number(packageData.price) || 0);
                    const summary = getEl("#selectedServiceSummary");
                    if (summary) {
                        summary.textContent = selectedPackage
                            ? `${selectedPackage} package selected — ${formatPrice(packageData.price)}`
                            : "No package selected yet. You can choose one above.";
                    }
                    calculateTotal();
                });

                // ====================================================
                // 6. PUBLIC DATABASE SERVICE CATALOG
                // ====================================================

                let publicServiceCatalog = [];

                function getAdminServices() {
                    return publicServiceCatalog;
                }

                function categoryMatches(service, category) {
                    const actual = normalizeText(service.category);
                    const wanted = normalizeText(category);

                    const aliases = {
                        venue: ["venue", "venues"],
                        venues: ["venue", "venues"],
                        gown: ["gown", "gowns", "bridal gown", "bridal gowns"],
                        gowns: ["gown", "gowns", "bridal gown", "bridal gowns"],
                        suit: ["suit", "suits", "groom suit", "groom suits"],
                        suits: ["suit", "suits", "groom suit", "groom suits"],
                        food: ["food", "catering", "food catering"],
                        services: ["service", "services", "other services", "additional wedding services", "additional services"],
                        "additional wedding services": ["additional wedding services", "services", "additional services"],
                        "additional services": ["additional services", "services", "additional wedding services"],
                        "honeymoon experience": ["honeymoon experience", "honeymoon"],
                        honeymoon: ["honeymoon", "honeymoon experience"],
                        "romantic extras": ["romantic extras", "special romantic extras"],
                        "special romantic extras": ["special romantic extras", "romantic extras"]
                    };

                    return (aliases[wanted] || [wanted]).includes(actual);
                }

                function populateSelect(select, category, placeholder) {
                    if (!select) return;

                    const categoryServices = getAdminServices().filter(service =>
                        categoryMatches(service, category)
                    );

                    if (categoryServices.length === 0) return;

                    const currentValue = select.value;
                    const currentId = select.options[select.selectedIndex]?.dataset?.id;

                    select.replaceChildren();

                    const firstOption = document.createElement("option");
                    firstOption.value = "";
                    firstOption.dataset.price = "0";
                    firstOption.textContent = placeholder;
                    select.appendChild(firstOption);

                    categoryServices.forEach(service => {
                        const option = document.createElement("option");

                        option.value = safeText(service.name);
                        option.dataset.id = safeText(service.id);
                        option.dataset.price = getNumberFromPrice(service.price);
                        option.textContent =
                            `${safeText(service.name)} - ${formatPrice(service.price)}`;

                        select.appendChild(option);
                    });

                    if (currentValue) {
                        const matched = Array.from(select.options).find(
                            option => option.value === currentValue || (currentId && option.dataset.id === currentId)
                        );
                        if (matched) {
                            select.value = matched.value;
                        }
                    }
                }

                function populateCheckboxContainer(container, category) {
                    if (!container) return;

                    const categoryServices = getAdminServices().filter(service =>
                        categoryMatches(service, category)
                    );

                    if (categoryServices.length === 0) return;

                    const previouslyChecked = new Set(
                        getAll(".price-check:checked", container).map(check =>
                            safeText(check.dataset.id || check.value)
                        )
                    );

                    container.replaceChildren();

                    categoryServices.forEach(service => {
                        const label = document.createElement("label");
                        const checkbox = document.createElement("input");

                        checkbox.type = "checkbox";
                        checkbox.className = "price-check";
                        checkbox.name = category === "services" ? "otherServices" : category;
                        checkbox.dataset.price = getNumberFromPrice(service.price);
                        checkbox.dataset.id = safeText(service.id);
                        checkbox.value = safeText(service.name);
                        checkbox.checked = previouslyChecked.has(safeText(service.id)) || previouslyChecked.has(safeText(service.name));

                        label.appendChild(checkbox);
                        label.appendChild(
                            document.createTextNode(
                                ` ${safeText(service.name)}`
                            )
                        );
                        const priceSpan = document.createElement("span");
                        priceSpan.textContent = ` ${formatPrice(service.price)}`;
                        label.appendChild(priceSpan);

                        container.appendChild(label);
                    });
                }

                function syncOptionAndCheckboxIds() {
                    const catalog = getAdminServices();
                    if (!catalog || !catalog.length) return;

                    getAll(".price-select").forEach(select => {
                        Array.from(select.options).forEach(opt => {
                            if (!opt.value || (opt.dataset.id && opt.dataset.id !== "0")) return;
                            const match = catalog.find(s => normalizeText(s.name) === normalizeText(opt.value));
                            if (match) {
                                opt.dataset.id = String(match.id);
                                if (!opt.dataset.price || opt.dataset.price === "0") {
                                    opt.dataset.price = String(match.price);
                                }
                            }
                        });
                    });

                    getAll(".price-check").forEach(check => {
                        if (check.dataset.id && check.dataset.id !== "0") return;
                        const match = catalog.find(s => normalizeText(s.name) === normalizeText(check.value));
                        if (match) {
                            check.dataset.id = String(match.id);
                            if (!check.dataset.price || check.dataset.price === "0") {
                                check.dataset.price = String(match.price);
                            }
                        }
                    });
                }

                function populateBookingOptions() {
                    const priceSelects = getAll(".price-select");

                    const venueSelect =
                        getEl('select[data-category="venues"]') || priceSelects[0];

                    const gownSelect =
                        getEl('select[data-category="gowns"]') || priceSelects[1];

                    const suitSelect =
                        getEl('select[data-category="suits"]') || priceSelects[2];

                    const foodContainer = getEl(
                        '.choice-panel[data-category="food"]'
                    );

                    populateSelect(venueSelect, "venues", "Select Venue");
                    populateSelect(gownSelect, "gowns", "Select Wedding Gown");
                    populateSelect(suitSelect, "suits", "Select Groom Suit");

                    if (foodContainer && (!foodContainer.children.length || foodContainer.querySelectorAll('.price-check').length === 0)) {
                        populateCheckboxContainer(foodContainer, "food");
                    }

                    // Add-on categories are rendered from the same published DB catalog.
                    // Preserve server-rendered selections; populate only empty panels.
                    getAll('.choice-panel[data-category]').forEach(container => {
                        const category = normalizeText(container.dataset.category);
                        if (category === "food") return;
                        if (!container.querySelector(".price-check")) {
                            const targetCategory = category === "additional wedding services"
                                ? "services" : category;
                            populateCheckboxContainer(container, targetCategory);
                        }
                    });

                    syncOptionAndCheckboxIds();

                    calculateTotal();
                }

                // ====================================================
                // 7. SERVICE PRESELECTION
                // ====================================================

                const urlParams = new URLSearchParams(window.location.search);

                let preselectedServiceId = urlParams.get("service");
                const preselectedPackageParam = urlParams.get("package");

                if (!urlParams.has("service") && !preselectedPackageParam) {
                    const savedService = getSavedJSON("selectedService", null);

                    if (savedService && savedService.id != null) {
                        preselectedServiceId = String(savedService.id);
                    }
                }

                function preselectService(shouldFocus = false) {
                    if (!preselectedServiceId) return;

                    const service = getAdminServices().find(item =>
                        String(item.id) === String(preselectedServiceId)
                    );

                    const summary = getEl("#selectedServiceSummary");

                    // Match the rendered control by catalog ID, including custom categories.
                    const matchingSelect = getAll(".price-select").find(select =>
                        Array.from(select.options).some(option =>
                            String(option.dataset.id || "") === String(preselectedServiceId)
                        )
                    );
                    const matchingCheck = getAll(".price-check").find(check =>
                        String(check.dataset.id || "") === String(preselectedServiceId)
                    );
                    const target = matchingSelect || matchingCheck;

                    if (!service || !target) {
                        if (shouldFocus && summary) {
                            summary.textContent = "The selected service is no longer available. Please choose another item below.";
                        }
                        return;
                    }

                    if (matchingSelect) {
                        matchingSelect.selectedIndex = Array.from(matchingSelect.options).findIndex(option =>
                            String(option.dataset.id || "") === String(preselectedServiceId)
                        );
                    } else {
                        matchingCheck.checked = true;
                        // An explicitly chosen item should remain if the package is later removed.
                        delete matchingCheck.dataset.packageAutoSelected;
                    }
                    target.dispatchEvent(new Event("change", { bubbles: true }));

                    if (summary) {
                        summary.replaceChildren();

                        const imagePath = safeText(service.image_path || "").replace(/\\/g, "/");
                        if (imagePath && !imagePath.split("/").includes("..")) {
                            const image = document.createElement("img");
                            image.src = `../../${imagePath}`;
                            image.alt = safeText(service.name);
                            image.loading = "lazy";
                            image.style.cssText = "width:88px;height:64px;object-fit:cover;border-radius:8px;margin-bottom:8px";
                            summary.appendChild(image);
                        }

                        const title = document.createElement("p");
                        const strong = document.createElement("strong");

                        strong.textContent = "From selected detail: ";
                        title.appendChild(strong);
                        title.appendChild(
                            document.createTextNode(safeText(service.name))
                        );

                        const description = document.createElement("p");
                        description.textContent = safeText(service.description);
                        const price = document.createElement("p");
                        price.textContent = formatPrice(service.price);

                        const note = document.createElement("p");
                        note.style.fontSize = "12px";
                        note.style.color = "#888";
                        note.style.marginTop = "6px";
                        note.textContent =
                            "You can change or add more items below.";

                        summary.append(title, description, price, note);
                    }

                    writeStorage("selectedService", JSON.stringify({
                        id: service.id,
                        name: service.name,
                        timestamp: Date.now()
                    }));

                    calculateTotal();
                    if (shouldFocus) {
                        target.focus({ preventScroll: true });
                        const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
                        target.scrollIntoView({ behavior: reducedMotion ? "auto" : "smooth", block: "center" });
                    }
                }

                async function loadPublicServices() {
                    try {
                        if (!Array.isArray(window.islaBookingCatalog)) {
                            throw new Error('The published service catalog is unavailable. Refresh this page and try again.');
                        }
                        publicServiceCatalog = window.islaBookingCatalog;
                        populateBookingOptions();
                        applyFittingHandoff();
                    } catch (error) {
                        console.error('Unable to load the booking service catalog:', error);
                        const summary = getEl('#selectedServiceSummary');
                        if (summary) {
                            summary.textContent = 'The current service catalog could not be loaded. Please refresh this page or contact us.';
                        }
                    }
                }

                function applyFittingHandoff() {
                    let handoff;
                    try {
                        handoff = JSON.parse(sessionStorage.getItem("islaFittingSelection") || "null");
                    } catch (error) {
                        console.warn("The fitting-room selection could not be read.", error);
                    }
                    if (!handoff || typeof handoff !== "object") return;

                    const restoredItems = [];
                    const missingItems = [];
                    const restoredTypes = [];
                    const restoreOutfit = (select, sizeSelect, id, size, type) => {
                        if (!id) return;
                        if (!select) {
                            missingItems.push(type);
                            return;
                        }
                        const option = Array.from(select.options).find(item => item.dataset.id === String(id));
                        if (!option) {
                            missingItems.push(type);
                            return;
                        }
                        select.value = option.value;
                        select.dispatchEvent(new Event("change", { bubbles: true }));
                        let restoredSize = "";
                        if (sizeSelect && size) {
                            const matchingSize = Array.from(sizeSelect.options).find(item => item.value === String(size));
                            if (matchingSize) {
                                sizeSelect.value = matchingSize.value;
                                restoredSize = matchingSize.textContent.trim();
                            }
                        }
                        restoredItems.push(`${option.value}${restoredSize ? ` (size ${restoredSize})` : ""}`);
                        restoredTypes.push(type);
                    };
                    restoreOutfit(getEl('#gownSelect'), getEl('#gownSize'), handoff.gownId, handoff.gownSize, "gown");
                    restoreOutfit(getEl('#suitSelect'), getEl('#suitSize'), handoff.suitId, handoff.suitSize, "suit");

                    const height = Number(handoff.heightCm);
                    const weight = Number(handoff.weightKg);
                    const hasValidHeight = handoff.heightCm !== "" && Number.isFinite(height) && height >= 80 && height <= 250;
                    const hasValidWeight = handoff.weightKg !== "" && Number.isFinite(weight) && weight >= 10 && weight <= 350;
                    restoredTypes.forEach(type => {
                        const prefix = type === "gown" ? "gown" : "suit";
                        const heightField = getEl(`#${prefix}HeightCm`);
                        const weightField = getEl(`#${prefix}WeightKg`);
                        if (heightField && hasValidHeight) {
                            heightField.value = String(handoff.heightCm);
                        }
                        if (weightField && hasValidWeight) {
                            weightField.value = String(handoff.weightKg);
                        }
                    });
                    const summary = getEl("#selectedServiceSummary");
                    if (missingItems.length) {
                        if (summary) {
                            const restoredMessage = restoredItems.length ? ` Restored: ${restoredItems.join(", ")}.` : "";
                            const unavailableMessage = missingItems.length > 1
                                ? "The selected fitting-room gown and suit are no longer available. Please choose another gown or suit."
                                : `The fitting-room ${missingItems[0]} is no longer available. Please choose another ${missingItems[0]}.`;
                            summary.textContent = `${unavailableMessage}${restoredMessage}`;
                        }
                    } else if (restoredItems.length) {
                        const measurementMessage = hasValidHeight || hasValidWeight ? " Height and weight were copied where provided." : "";
                        if (summary) summary.textContent = `Fitting selection loaded: ${restoredItems.join(", ")}.${measurementMessage} Review the details and complete the remaining booking fields.`;
                        try {
                            sessionStorage.removeItem("islaFittingSelection");
                        } catch (error) {
                            console.warn("The fitting-room handoff could not be cleared.", error);
                        }
                    }
                    if (restoredItems.length) calculateTotal();
                }

                loadPublicServices();
                window.islaApplyPackageInclusions?.();
                calculateTotal();
                // Package restoration also runs on ready; apply the requested service afterwards.
                window.setTimeout(() => preselectService(Boolean(urlParams.get("service"))), 0);

                $(window).on("storage", event => {
                    if (event.key === "selectedService") preselectService();

                    if (
                        event.key === THEME_KEY &&
                        event.newValue
                    ) {
                        applyTheme(event.newValue);
                    }

                    if (
                        ["isLoggedIn", "userName", "userEmail", "currentUserId"]
                            .includes(event.key)
                    ) {
                        renderAccountMenu();
                    }
                });

                // ====================================================
                // 8. GUEST RECOMMENDATIONS
                // ====================================================

                function updateGuestRecommendation() {
                    if (!guestCount || !recommendation) return;

                    const guests = parseInt(guestCount.value, 10) || 0;

                    if (guests >= 300) {
                        recommendation.textContent = "👑 Diamond Package Recommended";
                    } else if (guests >= 150) {
                        recommendation.textContent = "✨ Gold Package Recommended";
                    } else if (guests >= 50) {
                        recommendation.textContent = "💍 Silver Package Recommended";
                    } else {
                        recommendation.textContent = "";
                    }
                }

                $(guestCount).on("input", updateGuestRecommendation);

                // ====================================================
                // 9. WEDDING PACKAGE AUTO-FILL
                // ====================================================

                function selectOptionByIndex(select, index) {
                    if (select && select.options.length > index) {
                        select.selectedIndex = index;
                    }
                }

                function selectCheckboxByText(searchText) {
                    getAll(".price-check").forEach(check => {
                        const labelText = check.parentElement?.textContent || "";

                        if (labelText.toLowerCase().includes(searchText.toLowerCase())) {
                            check.checked = true;
                        }
                    });
                }

                function persistPackageSelection() {
                    const email = getCurrentEmail();

                    if (email && selectedPackage) {
                        writeStorage(`package_${email}`, selectedPackage);
                    }
                }

                function persistExpoDate() {
                    const email = getCurrentEmail();

                    if (email && weddingDateInput) {
                        writeStorage(`expoDate_${email}`, weddingDateInput.value);
                    }
                }

                // ====================================================
                // 10. LOVE METER ANIMATION
                // ====================================================

                function calculateLoveMeterScore() {
                    const hasChecked = selector => Boolean(getEl(selector)?.checked);
                    const hasSelected = selector => {
                        const element = getEl(selector);
                        return Boolean(element && element.value && element.selectedIndex > 0);
                    };
                    const checks = [
                        Boolean(getEl('#selectedPackage')?.value || selectedPackage),
                        Boolean(getEl('#clientName')?.value.trim()),
                        Boolean(getEl('#clientEmail')?.value.trim()),
                        Boolean(weddingDateInput?.value),
                        hasChecked('input[name="theme"]:checked'),
                        hasSelected('select[data-category="venues"]'),
                        hasSelected('select[data-category="gowns"]'),
                        hasSelected('select[data-category="suits"]'),
                        getAll('.choice-panel[data-category="food"] .price-check:checked').length > 0,
                        getAll('.choice-panel[data-category="additional_services"] .price-check:checked').length > 0,
                        getAll('.choice-panel[data-category="honeymoon_experience"] .price-check:checked').length > 0,
                        getAll('.choice-panel[data-category="romantic_extras"] .price-check:checked').length > 0,
                        Boolean(getEl('#loveStory')?.value.trim()),
                        Boolean(getEl('#paymentMethod')?.value)
                    ];
                    const score = Math.round((checks.filter(Boolean).length / checks.length) * 100);
                    if (lovePercent) lovePercent.textContent = `${score}%`;
                    const meterFill = getEl('.love-meter .meter-fill');
                    if (meterFill) meterFill.style.width = `${score}%`;
                    loveMeterValue = score;
                    return score;
                }
                calculateLoveMeterScore();
                $(document).on('input change', '#clientName, #clientEmail, #weddingDate, #loveStory, #paymentMethod, .price-select, .price-check, #selectedPackage, input[name="theme"]', calculateLoveMeterScore);

                // ====================================================
                // 11. WEDDING COUNTDOWN
                // ====================================================

                function updateCountdown() {
                    if (!weddingDateInput) return;

                    const value = weddingDateInput.value;

                    if (!value) {
                        if (countdownDays) countdownDays.textContent = "0";
                        if (countdownHours) countdownHours.textContent = "0";
                        if (countdownMinutes) countdownMinutes.textContent = "0";
                        return;
                    }

                    const target = new Date(`${value}T00:00:00`);
                    const difference = target.getTime() - Date.now();

                    if (Number.isNaN(target.getTime()) || difference <= 0) {
                        if (countdownDays) countdownDays.textContent = "0";
                        if (countdownHours) countdownHours.textContent = "0";
                        if (countdownMinutes) countdownMinutes.textContent = "0";
                        return;
                    }

                    if (countdownDays) {
                        countdownDays.textContent = Math.floor(
                            difference / (1000 * 60 * 60 * 24)
                        );
                    }

                    if (countdownHours) {
                        countdownHours.textContent = Math.floor(
                            (difference / (1000 * 60 * 60)) % 24
                        );
                    }

                    if (countdownMinutes) {
                        countdownMinutes.textContent = Math.floor(
                            (difference / (1000 * 60)) % 60
                        );
                    }
                }

                $(weddingDateInput).on("change", () => {
                    updateCountdown();
                    persistExpoDate();
                });

                if (weddingDateInput) {
                    window.setInterval(updateCountdown, 60000);
                }

                // ====================================================
                // 12. WEDDING THEME SELECTOR
                // ====================================================

                getAll('.theme-options input[type="radio"]').forEach(radio => {
                    const updateBorder = () => {
                        getAll(".theme-options label").forEach(label => {
                            label.style.border = "2px solid transparent";
                        });

                        if (radio.checked && radio.parentElement) {
                            radio.parentElement.style.border = "2px solid #d86b87";
                        }
                    };

                    $(radio).on("change", updateBorder);

                    if (radio.checked) updateBorder();
                });

                // ====================================================
                // 13. COLLECT BOOKING FORM DATA
                // ====================================================

                function getSelectedOptionText(select) {
                    if (!select || select.selectedIndex <= 0) return "";

                    return select.options[select.selectedIndex].text.trim();
                }

                function collectBookingData() {
                    const formData = new FormData(bookingForm);

                    function getValue(id, name, fallbackIndex) {
                        const element =
                            getEl(`#${id}`) ||
                            bookingForm.querySelector(`[name="${name}"]`) ||
                            bookingForm.querySelectorAll("input")[fallbackIndex];

                        return element ? safeText(element.value).trim() : "";
                    }

                    const priceSelects = getAll(".price-select");

                    const venueSelect =
                        getEl('select[data-category="venues"]') || priceSelects[0];

                    const gownSelect =
                        getEl('select[data-category="gowns"]') || priceSelects[1];

                    const suitSelect =
                        getEl('select[data-category="suits"]') || priceSelects[2];

                    const foodPackages = [];
                    const otherServices = [];
                    const honeymoonExperience = [];
                    const romanticExtras = [];
                    const selectedServiceIds = [];
                    const selectedServiceDetails = [];

                    const catalog = getAdminServices();
                    const findCatalogItem = val => catalog.find(item => normalizeText(item.name) === normalizeText(val));
                    const findId = val => {
                        if (!val) return "";
                        const item = findCatalogItem(val);
                        return item ? String(item.id) : "";
                    };

                    getAll(".price-check:checked").forEach(check => {
                        const label = safeText(check.value || check.parentElement?.textContent).trim();
                        const checkId = check.dataset.id || findId(check.value);
                        const item = (checkId && catalog.find(entry => String(entry.id) === String(checkId))) || findCatalogItem(check.value);
                        if (checkId && checkId !== "0") selectedServiceIds.push(String(checkId));
                        const panel = check.closest('[data-category]');
                        const category = normalizeText(panel?.dataset.category || item?.category || 'services');
                        const summary = { id: checkId || item?.id || null, name: item?.name || check.value, category: item?.category || category, price: Number(item?.price ?? check.dataset.price ?? 0), freebies: item?.freebies || [] };
                        selectedServiceDetails.push(summary);
                        if (category === 'food') foodPackages.push(summary.name);
                        else if (category === 'honeymoon experience') honeymoonExperience.push(summary.name);
                        else if (category === 'romantic extras') romanticExtras.push(summary.name);
                        else otherServices.push(summary.name);
                    });
                    const uniqueServiceIds = [...new Set(selectedServiceIds)];
                    const packageOptionForFreebies = getEl('#selectedPackage')?.selectedOptions?.[0];
                    const selectedPackageId = packageOptionForFreebies?.dataset?.id || '';
                    const packageCatalogItem = (window.islaPackages || []).find(item => String(item.id) === String(selectedPackageId)) || null;
                    const exclusiveFreebies = getAll('.bonus-grid .bonus-item span').map(node => safeText(node.textContent).trim()).filter(Boolean);

                    const checkedTheme = getEl('input[name="theme"]:checked');
                    const loveStoryElement = getEl("#loveStory");
                    const notesElement = getEl("#notes");
                    const selectedOptionId = select => {
                        if (!select || select.selectedIndex <= 0) return "";
                        const opt = select.options[select.selectedIndex];
                        let id = opt.dataset.id || findId(opt.value);
                        return id && id !== "0" ? safeText(id) : "";
                    };
                    // Wedding package cards are loaded from the `packages`
                    // table. Their option[data-id] is packages.id, not services.id.
                    const packageOption = getEl("#selectedPackage")?.selectedOptions?.[0];
                    const packageId = packageOption
                        ? safeText(packageOption.dataset.id || ( /^\d+$/.test(packageOption.value) ? packageOption.value : "" ))
                        : "";

                    return {
                        clientName: getValue("clientName", "clientName", 0),
                        email: getValue("clientEmail", "email", 1),
                        phone: getValue("clientPhone", "phone", 2),
                        location: getValue("eventLocation", "location", 3),

                        guests: parseInt(
                            getValue("guestCount", "guestCount", 4),
                            10
                        ) || 0,

                        weddingDate: weddingDateInput
                            ? weddingDateInput.value
                            : "",
                        weddingType: getValue("weddingType", "weddingType", 0),

                        weddingTheme: checkedTheme
                            ? checkedTheme.value
                            : "Not selected",

                        venue: getSelectedOptionText(venueSelect),
                        venueId: selectedOptionId(venueSelect),
                        gown: getSelectedOptionText(gownSelect),
                        gownId: selectedOptionId(gownSelect),
                        gownSize: getValue("gownSize", "gownSize", 0),
                        gownHeightCm: getValue("gownHeightCm", "gownHeightCm", 0),
                        gownWeightKg: getValue("gownWeightKg", "gownWeightKg", 0),
                        suit: getSelectedOptionText(suitSelect),
                        suitId: selectedOptionId(suitSelect),
                        suitSize: getValue("suitSize", "suitSize", 0),
                        suitHeightCm: getValue("suitHeightCm", "suitHeightCm", 0),
                        suitWeightKg: getValue("suitWeightKg", "suitWeightKg", 0),

                        foodPackages,
                        otherServices,
                        honeymoonExperience,
                        romanticExtras,
                        selectedServiceDetails,
                        exclusiveFreebies,
                        packageFreebies: packageCatalogItem?.freebies || packageCatalogItem?.inclusions || [],
                        serviceIds: uniqueServiceIds,
                        packageServiceId: packageId,
                        eventTime: getValue('eventTime', 'eventTime', 0),
                        loveMeter: calculateLoveMeterScore(),

                        loveStory: loveStoryElement
                            ? loveStoryElement.value.trim() || "No story provided"
                            : "No story provided",

                        notes: notesElement
                            ? notesElement.value.trim() || "No notes provided"
                            : "No notes provided",

                        packageName: selectedPackage,
                        paymentMethod: getValue("paymentMethod", "paymentMethod", 0),
                        paymentReference: getValue("paymentReference", "paymentReference", 0),
                        total: calculateTotal(),
                        formEmail: formData.get("email") || ""
                    };
                }

                // ====================================================
                // 14. SAVE BOOKING — PRESERVE EXISTING BOOKINGS
                // ====================================================

        /* =========================================================
        ISLA DE AMOR — BOOKING DASHBOARD
        Connected to Book-Now.js localStorage key: "bookings"
        ========================================================= */

        (function () {
            "use strict";

            const STORAGE_KEY = "bookings";

            const list = document.getElementById("bookingList");
            const emptyMessage = document.getElementById(
                "bookingEmptyMessage"
            );

            const searchInput = document.getElementById("bookingSearch");

            if (!list) return;

            let activeFilter = "all";
            let searchTerm = "";

            function readBookings() {
                try {
                    const raw = localStorage.getItem(STORAGE_KEY);
                    const bookings = raw ? JSON.parse(raw) : [];

                    return Array.isArray(bookings) ? bookings : [];
                } catch (error) {
                    console.error("Unable to read bookings:", error);
                    return [];
                }
            }

            function normalizeStatus(booking) {
                const status = String(
                    booking.status || booking.bookingStatus || "pending"
                ).toLowerCase().trim();

                if (["confirmed", "approved", "accepted"].includes(status)) {
                    return "confirmed";
                }

                if (["cancelled", "canceled", "rejected"].includes(status)) {
                    return "cancelled";
                }

                if (["completed", "complete", "finished"].includes(status)) {
                    return "completed";
                }

                return "pending";
            }

            function peso(value) {
                const amount = Number(value) || 0;

                return amount.toLocaleString("en-PH", {
                    style: "currency",
                    currency: "PHP"
                });
            }

            function addText(parent, tag, className, text) {
                const element = document.createElement(tag);

                if (className) element.className = className;

                element.textContent = text || "";
                parent.appendChild(element);

                return element;
            }

            function getBookingName(booking) {
                return (
                    booking.clientName ||
                    booking.name ||
                    "Wedding Reservation"
                );
            }

            function getBookingItems(booking) {
                const items = [];

                if (booking.selectedPackage) {
                    items.push(
                        "Package: " +
                        (typeof booking.selectedPackage === "string"
                            ? booking.selectedPackage
                            : booking.selectedPackage.name || "Selected package")
                    );
                }

                if (booking.venue) items.push("Venue: " + booking.venue);
                if (booking.gown) items.push("Gown: " + booking.gown);
                if (booking.suit) items.push("Suit: " + booking.suit);

                if (booking.confirmedService?.name) {
                    items.push(
                        "Selected service: " + booking.confirmedService.name
                    );
                }

                if (Array.isArray(booking.foodPackages)) {
                    booking.foodPackages.forEach(item => {
                        if (typeof item === "string") {
                            items.push("Food: " + item);
                        } else if (item?.name || item?.value) {
                            items.push("Food: " + (item.name || item.value));
                        }
                    });
                }

                return items;
            }

            function renderBookingCard(booking) {
                const card = document.createElement("article");
                card.className = "booking-item-card";

                const status = normalizeStatus(booking);

                const heading = document.createElement("div");
                heading.className = "booking-item-heading";

                addText(heading, "h3", "", getBookingName(booking));

                const badge = addText(
                    heading,
                    "span",
                    "booking-status status-" + status,
                    status.charAt(0).toUpperCase() + status.slice(1)
                );

                card.appendChild(heading);

                addText(
                    card,
                    "p",
                    "booking-reference",
                    "Booking ID: " + (booking.id || "Not available")
                );

                addText(
                    card,
                    "p",
                    "",
                    "Wedding date: " + (booking.weddingDate || "Not selected")
                );

                addText(
                    card,
                    "p",
                    "",
                    "Guests: " + (booking.guests ?? booking.guestCount ?? "Not specified")
                );

                const items = getBookingItems(booking);

                if (items.length) {
                    const details = document.createElement("ul");
                    details.className = "booking-item-details";

                    items.forEach(item => addText(details, "li", "", item));

                    card.appendChild(details);
                }

                addText(
                    card,
                    "p",
                    "booking-total",
                    "Estimated total: " + peso(booking.total)
                );

                addText(
                    card,
                    "p",
                    "booking-email",
                    booking.email || ""
                );

                return card;
            }

            function renderDashboard() {
                const bookings = readBookings();

                const counts = {
                    all: bookings.length,
                    pending: 0,
                    confirmed: 0,
                    cancelled: 0,
                    completed: 0
                };

                bookings.forEach(booking => {
                    counts[normalizeStatus(booking)]++;
                });

                const countElements = {
                    totalBookingCount: counts.all,
                    pendingBookingCount: counts.pending,
                    confirmedBookingCount: counts.confirmed,
                    cancelledBookingCount: counts.cancelled
                };

                Object.entries(countElements).forEach(([id, value]) => {
                    const element = document.getElementById(id);
                    if (element) element.textContent = value;
                });

                const filtered = bookings.filter(booking => {
                    const status = normalizeStatus(booking);

                    const matchesFilter =
                        activeFilter === "all" || status === activeFilter;

                    const searchable = [
                        getBookingName(booking),
                        booking.id,
                        booking.email,
                        booking.weddingDate,
                        booking.venue,
                        booking.gown,
                        booking.suit,
                        booking.selectedPackage,
                        booking.confirmedService?.name
                    ].map(value => String(value || "").toLowerCase()).join(" ");

                    return matchesFilter && searchable.includes(searchTerm);
                });

                list.replaceChildren();

                filtered.forEach(booking => {
                    list.appendChild(renderBookingCard(booking));
                });

                if (emptyMessage) {
                    emptyMessage.hidden = filtered.length !== 0;
                }
            }

            document.querySelectorAll(".filter-btn").forEach(button => {
                $(button).on("click", function () {
                    document.querySelectorAll(".filter-btn").forEach(item => {
                        item.classList.remove("active");
                    });

                    this.classList.add("active");
                    activeFilter = this.dataset.filter || "all";

                    renderDashboard();
                });
            });

            if (searchInput) {
                $(searchInput).on("input", function () {
                    searchTerm = this.value.trim().toLowerCase();
                    renderDashboard();
                });
            }

            // Update if another page or tab changes saved bookings.
            $(window).on("storage", function (event) {
                if (event.key === STORAGE_KEY) {
                    renderDashboard();
                }
            });

            renderDashboard();

            // Optional refresh function for the current page.
            window.refreshBookingDashboard = renderDashboard;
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

                // ====================================================
                // 15. LOADER, SUCCESS MODAL AND CONFETTI
                // ====================================================

                function showBookingLoader() {
                    bookingLoader?.classList.add("show");
                    bookingLoader?.setAttribute("aria-hidden", "false");
                }

                function hideBookingLoader() {
                    bookingLoader?.classList.remove("show");
                    bookingLoader?.setAttribute("aria-hidden", "true");
                }

                function showSuccessModal() {
                    if (successModal) {
                        successModal.hidden = false;
                        successModal.classList.add("active");
                        successModal.setAttribute("aria-hidden", "false");
                        closeSuccess?.focus();
                        return;
                    }

                    showNotice(
                        "Booking successful! Your booking is pending admin approval."
                    );

                    window.location.href = "My_bookings.php";
                }

                function launchConfetti() {
                    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
                        return;
                    }

                    const fragment = document.createDocumentFragment();

                    for (let i = 0; i < 120; i++) {
                        const confetti = document.createElement("div");

                        confetti.style.position = "fixed";
                        confetti.style.width = "10px";
                        confetti.style.height = "10px";
                        confetti.style.left = `${Math.random() * window.innerWidth}px`;
                        confetti.style.top = "-20px";
                        confetti.style.borderRadius = "50%";
                        confetti.style.background =
                            `hsl(${Math.random() * 360}, 100%, 70%)`;
                        confetti.style.zIndex = "999999";
                        confetti.style.pointerEvents = "none";
                        confetti.style.transition =
                            "transform 4s linear, opacity 4s linear";

                        fragment.appendChild(confetti);

                        requestAnimationFrame(() => {
                            confetti.style.transform =
                                `translateY(${window.innerHeight + 100}px) rotate(720deg)`;
                            confetti.style.opacity = "0";
                        });

                        window.setTimeout(() => confetti.remove(), 4100);
                    }

                    body.appendChild(fragment);
                }

                // ====================================================
                // 16. ONE BOOKING SUBMIT LISTENER
                // ====================================================

                if (bookingForm) {
                    $(bookingForm).on("submit", async event => {
                        event.preventDefault();

                        if (isSubmitting) return;

                        if (!isLoggedIn()) {
                            showNotice("Please log in or sign up first before booking.");
                            window.location.href = ISLA_LOGIN_URL;
                            return;
                        }

                        if (!bookingForm.checkValidity()) {
                            bookingForm.reportValidity();
                            return;
                        }

                        const bookingData = collectBookingData();

                        if (!bookingData.clientName) {
                            showNotice("Please enter the client's name.");
                            return;
                        }

                        if (!bookingData.email) {
                            showNotice("Please enter your email address.");
                            return;
                        }

                        if (
                            bookingData.weddingDate &&
                            bookingData.weddingDate <
                            new Date().toISOString().slice(0, 10)
                        ) {
                            showNotice("Please choose a valid future wedding date.");
                            return;
                        }

                        const method = String(bookingData.paymentMethod || '');
                        isSubmitting = true;
                        const submitButton = bookingForm.querySelector('[type="submit"]');
                        if (submitButton) submitButton.disabled = true;
                        showBookingLoader();

                        try {
                            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || "";
                            const submissionToken = document.querySelector('meta[name="booking-submission-token"]')?.content || "";
                            const payload = { ...bookingData, bookingSubmissionToken: submissionToken };
                            const receiptInput = document.getElementById('paymentReceipt');
                            const receiptFile = receiptInput && receiptInput.files ? receiptInput.files[0] : null;
                            let response;
                            if (receiptFile) {
                                const fd = new FormData();
                                Object.entries(payload).forEach(([key, value]) => {
                                    if (Array.isArray(value) || (value && typeof value === 'object')) fd.append(key, JSON.stringify(value));
                                    else fd.append(key, value == null ? '' : String(value));
                                });
                                fd.append('paymentReceipt', receiptFile);
                                response = await fetch("Book_Now.php", { method: "POST", credentials: "same-origin", headers: { "X-CSRF-Token": csrfToken }, body: fd });
                            } else {
                                response = await fetch("Book_Now.php", {
                                    method: "POST",
                                    credentials: "same-origin",
                                    headers: { "Content-Type": "application/json", "X-CSRF-Token": csrfToken },
                                    body: JSON.stringify(payload)
                                });
                            }
                            const result = await response.json();
                            if (!response.ok || !result.success) {
                                throw new Error(result.message || "Your booking could not be saved.");
                            }
                            document.dispatchEvent(new Event('isla:booking-saved'));
                            if (result.bookingSubmissionToken) {
                                const tokenMeta = document.querySelector('meta[name="booking-submission-token"]');
                                if (tokenMeta) tokenMeta.content = result.bookingSubmissionToken;
                            }
                            window.IslaGlobalNotifications?.refresh();
                            removeStorage("selectedService");
                            hideBookingLoader();
                            launchConfetti();
                            showSuccessModal();
                            bookingForm.reset();
                            selectedPackage = "";
                            $("#selectedPackage").trigger("change");
                            window.islaApplyPackageInclusions?.();
                            calculateTotal();
                            updateGuestRecommendation();
                            updateCountdown();
                        } catch (error) {
                            hideBookingLoader();
                            console.error("Booking could not be saved:", error);
                            showNotice(error.message || "Your booking could not be saved. Please try again.");
                        } finally {
                            isSubmitting = false;
                            if (submitButton) submitButton.disabled = false;
                        }
                    });
                }

                // ====================================================
                // 17. CLOSE SUCCESS MODAL
                // ====================================================

                function closeSuccessAndOpenBookings() {
                    successModal?.classList.remove("active");
                    if (successModal) successModal.hidden = true;
                    successModal?.setAttribute("aria-hidden", "true");
                    window.location.href = "My_bookings.php";
                }

                $(closeSuccess).on(
                    "click",
                    closeSuccessAndOpenBookings
                );

                $(successModal).on("click", event => {
                    if (event.target === successModal) {
                        closeSuccessAndOpenBookings();
                    }
                });

                // ====================================================
                // 8. FLOATING SEARCH BELOW THE NAVBAR
                // FIXED:
                // - No duplicate const declarations.
                // - No undeclared jQuery $() dependency.
                // - Reuses the shared search element references.
                // ====================================================

                const searchResultMessage =
                    document.getElementById("searchResultMessage");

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

                    const matches = searchItems.concat(window.IslaCatalogSearch?.items || []).filter(item => {
                        const searchableText = (
                            item.title + " " +
                            item.description + " " +
                            item.keywords
                        ).toLowerCase();

                        return words.every(word =>
                            searchableText.includes(word)
                        );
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

                    matches.forEach(item => {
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

                window.addEventListener("isla:catalog-search-updated", () => {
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
                        window.setTimeout(() => {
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

                    window.setTimeout(() => {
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

                    $(searchPanel).on("click", event => {
                        event.stopPropagation();
                    });
                }

                $(searchToggle).on("click", event => {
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

                $(searchInput).on("input", () => {
                    renderSearchResults(searchInput.value);
                });

                $(searchInput).on("keydown", event => {
                    if (event.key === "Escape") {
                        closeSearch();
                    }

                    if (event.key === "Enter" && searchResults) {
                        const firstResult =
                            searchResults.querySelector("a.search-result");

                        if (firstResult) {
                            window.location.href = firstResult.href;
                        }
                    }
                });

                $(clearSearch).on("click", () => {
                    if (!searchInput) return;

                    searchInput.value = "";
                    renderSearchResults("");
                    searchInput.focus();
                });

                // Keep the existing optional search button functional.
                $(searchBtn).on("click", event => {
                    event.preventDefault();

                    if (searchPanel?.hidden) {
                        openSearch();
                    } else {
                        renderSearchResults(searchInput?.value || "");
                        searchInput?.focus();
                    }
                });

                renderSearchResults("");

                $(document).on("click", event => {
                    if (
                        searchPanel &&
                        !searchPanel.hidden &&
                        !searchPanel.contains(event.target) &&
                        !searchToggle?.contains(event.target)
                    ) {
                        closeSearch();
                    }
                });

                // ====================================================
                // 19. OUTSIDE CLICK + KEYBOARD SHORTCUTS
                // ====================================================

                $(document).on("click", event => {
                    const target = event.target;

                    // Close search when clicking outside its panel and toggle.
                    if (
                        searchPanel &&
                        !searchPanel.hidden &&
                        !searchPanel.contains(target) &&
                        !searchToggle?.contains(target) &&
                        !searchBtn?.contains(target)
                    ) {
                        closeSearch();
                    }

                    // Close heart/account dropdown.
                    if (
                        menuDropdown &&
                        !menuDropdown.contains(target) &&
                        !menuToggle?.contains(target) &&
                        !heartMenuWrapper?.contains(target)
                    ) {
                        closeAccountMenu();
                    }

                    // Close profile dropdown.
                    if (
                        profileDropdown &&
                        !profileDropdown.contains(target) &&
                        !profileButton?.contains(target)
                    ) {
                        closeProfileMenu();
                    }
                });

                $(document).on("keydown", event => {
                    if (event.key === "Escape") {
                        closeSearch();
                        closeAccountMenu();
                        closeProfileMenu();

                        if (successModal?.classList.contains("active")) {
                            successModal.classList.remove("active");
                            successModal.setAttribute("aria-hidden", "true");
                        }
                    }

                    const activeElement = document.activeElement;

                    const isTyping = activeElement && (
                        ["INPUT", "TEXTAREA", "SELECT"].includes(
                            activeElement.tagName
                        ) ||
                        activeElement.isContentEditable
                    );

                    // "/" opens search when the user is not typing in a field.
                    if (event.key === "/" && !isTyping) {
                        event.preventDefault();

                        if (searchPanel?.hidden) {
                            openSearch();
                        } else {
                            searchInput?.focus();
                        }
                    }

                    // Ctrl/Cmd + K is an alternative search shortcut.
                    if (
                        event.key.toLowerCase() === "k" &&
                        (event.ctrlKey || event.metaKey)
                    ) {
                        event.preventDefault();
                        openSearch();
                    }
                });

                // ====================================================
                // 20. NEWSLETTER DEMO
                // ====================================================

                $(newsletterForm).on("submit", event => {
                    event.preventDefault();

                    const emailInput = getEl("#newsletterEmail");
                    const email = emailInput ? emailInput.value.trim() : "";

                    if (!email) {
                        showNotice("Please enter your email address.");
                        emailInput?.focus();
                        return;
                    }

                    if (!emailInput.checkValidity()) {
                        emailInput.reportValidity();
                        return;
                    }

                    showNotice(
                        "Thank you for your interest in Isla De Amor! " +
                        "Newsletter registration is a demo until connected to a backend."
                    );

                    newsletterForm.reset();
                });

                // ====================================================
                // 21. BACK-TO-TOP — ONE IMPLEMENTATION
                // ====================================================

                function updateBackToTop() {
                    if (!backToTop) return;

                    backToTop.classList.toggle("visible", window.scrollY > 350);
                }

                if (backToTop) {
                    $(window).on("scroll", updateBackToTop);

                    updateBackToTop();

                    $(backToTop).on("click", event => {
                        event.preventDefault();

                        window.scrollTo({
                            top: 0,
                            behavior: window.matchMedia(
                                "(prefers-reduced-motion: reduce)"
                            ).matches ? "auto" : "smooth"
                        });
                    });
                }

                // ====================================================
                // 22. FINAL INITIALIZATION
                // ====================================================

                calculateTotal();
                updateGuestRecommendation();
                updateCountdown();
                renderAccountMenu();

                // Refresh account links when login/logout changes in this tab.
                $(window).on("pageshow", renderAccountMenu);

                console.info("Isla De Amor booking system initialized.");
            }
        })();


        /* =========================================================
        ISLA DE AMOR — WEDDING PACKAGES
        jQuery 3.7.1
        Package selection, price update, storage and animations
        ========================================================= */

        (function ($, window, document) {
            "use strict";

            if (!$) {
                console.error("jQuery is required for Wedding Packages.");
                return;
            }

            $(function () {
                const $packageSection = $("#weddingPackages");
                const $packageCards = $packageSection.find(".package-card");
                const $packageButtons = $packageSection.find(".package-select-btn");

                // Existing booking form fields, if available
                const $selectedPackage = $("#selectedPackage");
                const $totalPrice = $("#totalPrice");

                // Existing localStorage keys are preserved.
                const PACKAGE_STORAGE_KEY = "selectedPackage";
                const PACKAGE_PRICE_KEY = "selectedPackagePrice";

                // Avoid initializing this package component twice.
                if (window.__islaWeddingPackagesInitialized) {
                    return;
                }
                window.__islaWeddingPackagesInitialized = true;

                if (!$packageSection.length || !$packageCards.length) {
                    return;
                }

                const packages = {
                    Essential: 75000,
                    Silver: 100000,
                    Gold: 125000,
                    Diamond: 150000
                };

                let selectedPackage = "";
                let selectedPrice = 0;
                let selectedPackageId = "";

                /* -----------------------------------------
                SAFE STORAGE HELPERS
                ----------------------------------------- */

                function saveValue(key, value) {
                    try {
                        localStorage.setItem(key, String(value));
                    } catch (error) {
                        console.warn("Unable to save package selection:", error);
                    }
                }

                /* -----------------------------------------
                FORMAT PRICE
                ----------------------------------------- */

                function formatPeso(amount) {
                    return "₱" + Number(amount).toLocaleString("en-PH", {
                        maximumFractionDigits: 0
                    });
                }

                /* -----------------------------------------
                FIND AND VALIDATE PACKAGE
                ----------------------------------------- */

                function getPackageData(button) {
                    const $button = $(button);
                    const name = String($button.attr("data-package") || "").trim();
                    const rawPrice = $button.attr("data-price");
                    const price = Number(rawPrice);

                    if (!name || !Number.isFinite(price) || price < 0) {
                        console.error("Invalid wedding package button:", button);
                        return null;
                    }

                    // The HTML data-price value is the source of truth.
                    // Keep it consistent with the package price map.
                    if (
                        Object.prototype.hasOwnProperty.call(packages, name) &&
                        packages[name] !== price
                    ) {
                        console.warn(
                            "Package price mismatch for " + name +
                            ". HTML price: " + price +
                            ", expected: " + packages[name]
                        );
                    }

                    const packageId = String($button.attr("data-service-id") || $button.attr("data-package-id") || "").trim();
                    return { name, price, id: packageId };
                }

                /* -----------------------------------------
                UPDATE BOOKING FORM
                ----------------------------------------- */

                function updateBookingFields() {
                    const packageDataId = selectedPackageId;
                    if ($selectedPackage.length) {
                        // Supports either a select or a text input.
                        if ($selectedPackage.is("select")) {
                            let matchingOption = $selectedPackage.find("option").filter(
                                function () {
                                    return $(this).val() === selectedPackage ||
                                        $(this).text().trim() === selectedPackage;
                                }
                            ).first();

                            // Add the option if the booking form does not have it.
                            if (!matchingOption.length && selectedPackage) {
                                matchingOption = $("<option>", {
                                    value: selectedPackage,
                                    text: selectedPackage
                                });
                                if (packageDataId) matchingOption.attr("data-id", packageDataId);
                                $selectedPackage.append(matchingOption);
                            }

                            if (matchingOption.length && selectedPackageId) {
                                matchingOption.attr("data-id", selectedPackageId);
                            }
                            $selectedPackage.val(selectedPackage).trigger("change");
                        } else {
                            $selectedPackage.val(selectedPackage).trigger("change");
                        }

                        $selectedPackage.attr("data-price", selectedPrice);
                    }

                    // This is the package starting price.
                    // If your existing calculator adds venue/add-ons,
                    // let that calculator calculate the final total.
                    $packageSection.trigger("package:selected", [{
                        name: selectedPackage,
                        price: selectedPrice
                    }]);
                }

                /* -----------------------------------------
                SELECT PACKAGE
                ----------------------------------------- */

                function selectPackage(button, shouldScroll) {
                    const packageData = getPackageData(button);

                    if (!packageData) {
                        return;
                    }

                    selectedPackage = packageData.name;
                    selectedPrice = packageData.price;
                    selectedPackageId = packageData.id || "";

                    // Update selected card styling and accessibility.
                    $packageCards
                        .removeClass("package-selected")
                        .attr("aria-selected", "false");

                    $packageButtons
                        .removeClass("selected")
                        .attr("aria-pressed", "false")
                        .each(function () {
                            const originalName = $(this).attr("data-package");
                            $(this).text("Choose " + originalName);
                        });

                    const $card = $(button).closest(".package-card");

                    $card
                        .addClass("package-selected")
                        .attr("aria-selected", "true");

                    $(button)
                        .addClass("selected")
                        .attr("aria-pressed", "true")
                        .text("Selected ✓");

                    // Save the selected package without deleting other data.
                    saveValue(PACKAGE_STORAGE_KEY, selectedPackage);
                    saveValue(PACKAGE_PRICE_KEY, selectedPrice);

                    // Update connected booking form fields.
                    updateBookingFields();

                    // Update total only if this field is specifically
                    // designated as the package price display.
                    const $packagePriceDisplay = $("#packagePrice");

                    if ($packagePriceDisplay.length) {
                        $packagePriceDisplay.text(formatPeso(selectedPrice));
                    }

                    // Notify other existing scripts that the package changed.
                    $(document).trigger("isla:packageSelected", [{
                        name: selectedPackage,
                        price: selectedPrice
                    }]);

                    // Optional scroll to the booking form.
                    if (shouldScroll) {
                        const $bookingForm = $("#bookingForm");

                        if ($bookingForm.length) {
                            $("html, body").stop(true).animate({
                                scrollTop: $bookingForm.offset().top - 90
                            }, 600);
                        }
                    }
                }

                /* -----------------------------------------
                PACKAGE BUTTON CLICK
                ----------------------------------------- */

                // Delegated handler supports dynamically inserted cards.
                $packageSection
                    .off("click.islaPackages", ".package-select-btn")
                    .on("click.islaPackages", ".package-select-btn", function (event) {
                        event.preventDefault();
                        selectPackage(this, true);
                    });

                // Keep the package cards in sync when the form dropdown is changed or cleared.
                $selectedPackage.on("change.islaPackages", function () {
                    selectedPackage = String(this.value || "");
                    const option = this.selectedOptions?.[0];
                    selectedPrice = Number(option?.dataset.price) || 0;
                    selectedPackageId = option?.dataset.id || "";
                    $packageButtons.each(function () {
                        const name = String($(this).attr("data-package") || "");
                        const selected = selectedPackage !== "" && name === selectedPackage;
                        $(this).toggleClass("selected", selected)
                            .attr("aria-pressed", String(selected))
                            .text(selected ? "Selected ✓" : "Choose " + name);
                        $(this).closest(".package-card")
                            .toggleClass("package-selected", selected)
                            .attr("aria-selected", String(selected));
                    });
                });

                /* -----------------------------------------
                SELECT A PACKAGE EXPLICITLY PASSED IN THE URL
                ----------------------------------------- */

                function restoreSelection() {
                    const urlPackage = new URLSearchParams(window.location.search).get("package");
                    if (!urlPackage) return;

                    const requested = urlPackage.toLowerCase();
                    const catalogPackage = (window.islaPackages || []).find(item =>
                        String(item.name || "").toLowerCase() === requested ||
                        String(item.package_code || "").toLowerCase() === requested
                    );
                    const packageName = catalogPackage ? String(catalogPackage.name) : urlPackage;
                    const $button = $packageButtons.filter(function () {
                        return String($(this).attr("data-package") || "").toLowerCase() === packageName.toLowerCase();
                    }).first();

                    if ($button.length) {
                        selectPackage($button[0], false);
                    } else {
                        $("#selectedServiceSummary").text("The selected package is no longer available. Please choose another package.");
                    }
                }

                /* -----------------------------------------
                SCROLL REVEAL ANIMATION
                ----------------------------------------- */

                function initializeScrollReveal() {
                    const $revealItems = $packageSection.find(
                        ".section-heading, .package-card, .package-note"
                    );

                    if (
                        !("IntersectionObserver" in window) ||
                        window.matchMedia("(prefers-reduced-motion: reduce)").matches
                    ) {
                        $revealItems.addClass("reveal visible");
                        return;
                    }

                    $revealItems.addClass("reveal");

                    const observer = new IntersectionObserver(function (entries) {
                        entries.forEach(function (entry) {
                            if (entry.isIntersecting) {
                                $(entry.target).addClass("visible");
                                observer.unobserve(entry.target);
                            }
                        });
                    }, {
                        threshold: 0
                    });

                    $revealItems.each(function () {
                        observer.observe(this);
                    });
                }

                /* -----------------------------------------
                ACCESSIBILITY: KEYBOARD SUPPORT
                ----------------------------------------- */

                $packageButtons.attr("aria-pressed", "false");

                $packageCards.attr("aria-selected", "false");

                // Buttons are already keyboard accessible by default.
                // This handler adds visible focus feedback.
                $packageButtons.on("focus.islaPackages", function () {
                    $(this).closest(".package-card").addClass("package-focused");
                });

                $packageButtons.on("blur.islaPackages", function () {
                    $(this).closest(".package-card").removeClass("package-focused");
                });

                /* -----------------------------------------
                INITIALIZE
                ----------------------------------------- */

                initializeScrollReveal();
                restoreSelection();

                // Allow other scripts to read the current selection.
                window.islaWeddingPackages = {
                    getSelectedPackage: function () {
                        return selectedPackage;
                    },
                    getSelectedPrice: function () {
                        return selectedPrice;
                    },
                    selectPackageByName: function (name) {
                        const $button = $packageButtons.filter(function () {
                            return $(this).attr("data-package").toLowerCase() ===
                                String(name).toLowerCase();
                        }).first();

                        if ($button.length) {
                            selectPackage($button[0], false);
                            return true;
                        }

                        return false;
                    }
                };
            });
        })(window.jQuery, window, document);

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

/* ============================================================
   END OF BOOK_NOW.JS (with Frontend_Polish.js + Isla_Motion.js merged)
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
