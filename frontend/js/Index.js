
/* ============================================================
   ISLA DE AMOR — INDEX.JS
   CELESTIAL ROMANCE — PREMIUM WEDDING CONCIERGE

   FEATURES:
   01. Safe localStorage helpers
   02. Automatic page loader dismissal
   03. Shared light/dark theme
   04. Footer current year
   05. Hero cursor glow
   06. Magnetic CTA buttons
   07. Scroll reveal animations
   08. Spotlight feature cards
   09. Animated statistics counters
   10. Responsive navigation
   11. Wedding services dropdown
   12. Sticky header
   13. Back-to-top button
   14. Hero carousel
   15. Accessible custom modals
   16. Load more inspiration
   17. Contact form API integration
   18. Website search
   19. Reduced-motion accessibility
   20. Safe error handling

   PHP SESSION AUTHENTICATION:
   Handled separately by PHP and Auth.js.
============================================================ */

(function ($, window, document) {

    "use strict";

    $(function () {

        /* ====================================================
           01. CONFIGURATION
        ==================================================== */

        const STORAGE = {
            theme: "islaTheme:user-" + (localStorage.getItem("currentUserId") || "guest")
        };

        const SELECTORS = {
            loader: "#pageLoader",
            themeToggle: "#themeToggle",
            themeIcon: "#themeIcon",
            backToTop: "#backToTop",
            header: ".site-header"
        };

        const reducedMotion = Boolean(
            window.matchMedia &&
            window.matchMedia("(prefers-reduced-motion: reduce)").matches
        );

        /* ====================================================
           02. SAFE HELPERS
        ==================================================== */

        function safeGet(key, fallback = null) {

            try {

                return window.localStorage.getItem(key) ?? fallback;

            } catch (error) {

                console.warn("Storage unavailable:", error);

                return fallback;

            }

        }

        function safeSet(key, value) {

            try {

                window.localStorage.setItem(key, value);

                return true;

            } catch (error) {

                console.warn("Could not save data:", error);

                return false;

            }

        }

        function escapeHTML(value) {

            return String(value ?? "").replace(/[&<>"']/g, character => ({

                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"

            })[character]);

        }

        function getCSRFToken() {

            return document
                .querySelector('meta[name="csrf-token"]')
                ?.getAttribute("content") || "";

        }

        /* ====================================================
           03. PAGE LOADER — IMPORTANT FIX
        ==================================================== */

        let loaderHidden = false;

        function hidePageLoader() {

            if (loaderHidden) return;

            const $loader = $(SELECTORS.loader);

            if (!$loader.length) {

                loaderHidden = true;

                return;

            }

            loaderHidden = true;

            $loader.addClass("loaded");

            /*
             * Remove the loader from the layout after
             * the CSS fade-out transition.
             */

            window.setTimeout(function () {

                $loader.css("display", "none");

            }, 850);

        }

        /*
         * Hide loader after all page resources load.
         */

        if (document.readyState === "complete") {

            hidePageLoader();

        } else {

            $(window).one("load", hidePageLoader);

        }

        /*
         * Fallback: do not leave the visitor trapped
         * behind the loader if a resource takes too long.
         */

        window.setTimeout(function () {

            hidePageLoader();

        }, 5000);

        /*
         * Additional fallback for browser restoration.
         */

        window.addEventListener("pageshow", function (event) {

            if (event.persisted) {

                hidePageLoader();

            }

        });

        /* ====================================================
           04. FOOTER YEAR
        ==================================================== */

        $("#currentYear").text(new Date().getFullYear());

        /* ====================================================
           05. SHARED LIGHT / DARK THEME
        ==================================================== */

        function applyTheme(theme, save = true) {

            const dark = theme === "dark";

            $("body").toggleClass("dark-mode", dark);

            $("#themeIcon").text(dark ? "☀" : "☾");

            $("#themeToggle")
                .attr(
                    "aria-label",
                    dark ? "Switch to light theme" : "Switch to dark theme"
                )
                .attr("aria-pressed", String(dark))
                .attr(
                    "title",
                    dark ? "Switch to light theme" : "Switch to dark theme"
                );

            if (save) {

                safeSet(STORAGE.theme, dark ? "dark" : "light");

            }

        }

        const preferredDark = Boolean(

            window.matchMedia &&
            window.matchMedia("(prefers-color-scheme: dark)").matches

        );

        const savedTheme = safeGet(

            STORAGE.theme,
            preferredDark ? "dark" : "light"

        );

        applyTheme(savedTheme, false);

        $("#themeToggle").on("click", function () {

            const currentTheme = $("body").hasClass("dark-mode")
                ? "dark"
                : "light";

            applyTheme(
                currentTheme === "dark" ? "light" : "dark"
            );

        });

        /*
         * Synchronize theme changes across browser tabs.
         */

        $(window).on("storage", function (event) {

            const original = event.originalEvent;

            if (!original) return;

            if (original.key === STORAGE.theme) {

                applyTheme(original.newValue || "light", false);

            }

        });

        /* ====================================================
           06. LANDING PAGE MODULE
        ==================================================== */

        const $landingBody = $("body.landing-page");

        if ($landingBody.length) {

            /* ------------------------------------------------
               06.1 HERO CURSOR GLOW
            ------------------------------------------------ */

            const $landingHero = $(".landing-hero");

            if ($landingHero.length && !reducedMotion) {

                $landingHero.on("mousemove", function (event) {

                    const rect = this.getBoundingClientRect();

                    if (!rect.width || !rect.height) return;

                    const x = (
                        (event.clientX - rect.left) / rect.width
                    ) * 100;

                    const y = (
                        (event.clientY - rect.top) / rect.height
                    ) * 100;

                    this.style.setProperty("--rb-mx", x + "%");

                    this.style.setProperty("--rb-my", y + "%");

                });

            }

            /* ------------------------------------------------
               06.2 MAGNETIC CTA BUTTONS
            ------------------------------------------------ */

            if (!reducedMotion) {

                $(".rb-magnet")
                    .on("mousemove", function (event) {

                        const rect = this.getBoundingClientRect();

                        const x = (
                            event.clientX -
                            rect.left -
                            rect.width / 2
                        ) / (rect.width / 2);

                        const y = (
                            event.clientY -
                            rect.top -
                            rect.height / 2
                        ) / (rect.height / 2);

                        this.style.transform =
                            "translate(" +
                            (x * 7) +
                            "px," +
                            (y * 7) +
                            "px)";

                    })
                    .on("mouseleave", function () {

                        this.style.transform = "";

                    });

            }

            /* ------------------------------------------------
               06.3 SCROLL REVEAL
            ------------------------------------------------ */

            const $revealItems = $(".rb-reveal");

            if ($revealItems.length) {

                if (
                    reducedMotion ||
                    !("IntersectionObserver" in window)
                ) {

                    $revealItems.addClass("rb-in");

                } else {

                    const revealObserver = new IntersectionObserver(

                        function (entries) {

                            entries.forEach(function (entry) {

                                if (entry.isIntersecting) {

                                    entry.target.classList.add("rb-in");

                                    revealObserver.unobserve(entry.target);

                                }

                            });

                        },

                        {
                            threshold: 0
                        }

                    );

                    $revealItems.each(function () {

                        revealObserver.observe(this);

                    });

                }

            }

            /* ------------------------------------------------
               06.4 SPOTLIGHT FEATURE CARDS
            ------------------------------------------------ */

            if (!reducedMotion) {

                $(".landing-feature").on("mousemove", function (event) {

                    const rect = this.getBoundingClientRect();

                    this.style.setProperty(
                        "--sp-x",
                        (event.clientX - rect.left) + "px"
                    );

                    this.style.setProperty(
                        "--sp-y",
                        (event.clientY - rect.top) + "px"
                    );

                });

            }

            /* ------------------------------------------------
               06.5 ANIMATED COUNTERS
            ------------------------------------------------ */

            const $counters = $(".rb-count");

            function runCount(element) {

                if (element.dataset.counted === "true") return;

                element.dataset.counted = "true";

                const target = parseFloat(
                    element.getAttribute("data-count")
                ) || 0;

                const suffix =
                    element.getAttribute("data-suffix") || "";

                if (reducedMotion) {

                    element.textContent = target + suffix;

                    return;

                }

                let start = null;

                const duration = 1500;

                function tick(timestamp) {

                    if (!start) start = timestamp;

                    const progress = Math.min(
                        (timestamp - start) / duration,
                        1
                    );

                    const eased = 1 - Math.pow(1 - progress, 3);

                    element.textContent =
                        Math.round(target * eased) + suffix;

                    if (progress < 1) {

                        window.requestAnimationFrame(tick);

                    }

                }

                window.requestAnimationFrame(tick);

            }

            if ($counters.length) {

                if (!("IntersectionObserver" in window)) {

                    $counters.each(function () {

                        runCount(this);

                    });

                } else {

                    const countObserver = new IntersectionObserver(

                        function (entries) {

                            entries.forEach(function (entry) {

                                if (entry.isIntersecting) {

                                    runCount(entry.target);

                                    countObserver.unobserve(entry.target);

                                }

                            });

                        },

                        {
                            threshold: 0.5
                        }

                    );

                    $counters.each(function () {

                        countObserver.observe(this);

                    });

                }

            }

        }

        /* ====================================================
           07. RESPONSIVE NAVIGATION
        ==================================================== */

        function closeMobileMenu() {

            $("#navMenu").removeClass("open");

            $("#menuToggle")
                .attr({
                    "aria-expanded": "false",
                    "aria-label": "Open navigation menu"
                })
                .find("i")
                .removeClass("bi-x-lg")
                .addClass("bi-list");

        }

        $("#menuToggle").on("click", function (event) {

            event.stopPropagation();

            const $menu = $("#navMenu");

            const isOpen = !$menu.hasClass("open");

            $menu.toggleClass("open", isOpen);

            $(this)
                .attr({
                    "aria-expanded": String(isOpen),
                    "aria-label": isOpen
                        ? "Close navigation menu"
                        : "Open navigation menu"
                })
                .find("i")
                .toggleClass("bi-list", !isOpen)
                .toggleClass("bi-x-lg", isOpen);

        });

        $(".nav-menu a").on("click", function () {

            if (
                !$(this).closest(".dropdown").length ||
                window.innerWidth <= 820
            ) {

                closeMobileMenu();

            }

        });

        $(document).on("click", function (event) {

            if (
                $("#navMenu").hasClass("open") &&
                !$(event.target).closest(".site-navbar").length
            ) {

                closeMobileMenu();

            }

            if (!$(event.target).closest(".dropdown").length) {

                $(".dropdown")
                    .removeClass("open")
                    .find(".dropdown-toggle")
                    .attr("aria-expanded", "false");

            }

        });

        $(window).on("resize", function () {

            if (window.innerWidth > 820) {

                closeMobileMenu();

            }

        });

        /* ====================================================
           08. WEDDING SERVICES DROPDOWN
        ==================================================== */

        $(".dropdown-toggle").on("click", function (event) {

            event.preventDefault();

            event.stopPropagation();

            const $dropdown = $(this).closest(".dropdown");

            const shouldOpen = !$dropdown.hasClass("open");

            $(".dropdown")
                .not($dropdown)
                .removeClass("open")
                .find(".dropdown-toggle")
                .attr("aria-expanded", "false");

            $dropdown.toggleClass("open", shouldOpen);

            $(this).attr(
                "aria-expanded",
                String(shouldOpen)
            );

        });

        /* ====================================================
           09. STICKY HEADER
        ==================================================== */

        function updateScrollUI() {

            const scrollTop = $(window).scrollTop() || 0;

            $(".site-header").toggleClass(
                "scrolled",
                scrollTop > 80
            );

            $("#backToTop").toggleClass(
                "show",
                scrollTop > 400
            );

        }

        $(window).on("scroll", updateScrollUI);

        updateScrollUI();

        /* ====================================================
           10. BACK TO TOP
        ==================================================== */

        $("#backToTop").on("click", function (event) {

            event.preventDefault();

            if (reducedMotion) {

                window.scrollTo(0, 0);

            } else {

                $("html, body").animate(
                    {
                        scrollTop: 0
                    },
                    550
                );

            }

        });

        /* ====================================================
           11. HERO HIGHLIGHT CAROUSEL
        ==================================================== */

        const $carousel = $(".carousel-container");

        const $slides = $carousel.find(".carousel-slide");

        const $indicators = $carousel.find(".carousel-indicator");

        let slideIndex = 0;

        let carouselTimer = null;

        const carouselDelay = 6000;

        function showSlide(index) {

            if (!$slides.length) return;

            slideIndex = (
                index + $slides.length
            ) % $slides.length;

            $slides.each(function (i) {

                $(this)
                    .toggleClass("active", i === slideIndex)
                    .attr(
                        "aria-hidden",
                        String(i !== slideIndex)
                    );

            });

            $indicators.each(function (i) {

                $(this).toggleClass(
                    "active",
                    i === slideIndex
                );

                if (i === slideIndex) {

                    $(this).attr("aria-current", "true");

                } else {

                    $(this).removeAttr("aria-current");

                }

            });

        }

        function stopCarousel() {

            if (carouselTimer) {

                window.clearInterval(carouselTimer);

            }

            carouselTimer = null;

        }

        function startCarousel() {

            stopCarousel();

            if (
                $slides.length > 1 &&
                !document.hidden &&
                !reducedMotion
            ) {

                carouselTimer = window.setInterval(function () {

                    showSlide(slideIndex + 1);

                }, carouselDelay);

            }

        }

        $carousel.find(".carousel-prev").on("click", function () {

            showSlide(slideIndex - 1);

            startCarousel();

        });

        $carousel.find(".carousel-next").on("click", function () {

            showSlide(slideIndex + 1);

            startCarousel();

        });

        $indicators.each(function (i) {

            $(this).on("click", function () {

                showSlide(i);

                startCarousel();

            });

        });

        $carousel
            .on("mouseenter focusin", stopCarousel)
            .on("mouseleave focusout", startCarousel);

        $(document).on("visibilitychange", function () {

            if (document.hidden) {

                stopCarousel();

            } else {

                startCarousel();

            }

        });

        if ($slides.length) {

            showSlide(0);

            startCarousel();

        }

        /* ====================================================
           12. ACCESSIBLE CUSTOM DETAIL MODALS
        ==================================================== */

        let $activeModal = $();

        let $previousFocus = $();

        function openModal($modal) {

            if (!$modal.length) return;

            $previousFocus = $(document.activeElement);

            $activeModal = $modal;

            $modal
                .addClass("open")
                .attr("aria-hidden", "false");

            $("body").addClass("modal-open");

            $modal.find(".modal-close").first().trigger("focus");

        }

        function closeModal($modal = $activeModal) {

            if (!$modal.length) return;

            $modal
                .removeClass("open")
                .attr("aria-hidden", "true");

            $("body").removeClass("modal-open");

            $activeModal = $();

            if ($previousFocus.length) {

                $previousFocus.trigger("focus");

            }

        }

        $(document).on("click", "[data-modal]", function (event) {

            event.preventDefault();

            const modalId = $(this).attr("data-modal");

            if (!modalId) return;

            openModal($("#" + modalId));

        });

        $(".modal").each(function () {

            const $modal = $(this);

            $modal.find(".modal-close, .modal-backdrop")
                .on("click", function () {

                    closeModal($modal);

                });

        });

        $(document).on("keydown", function (event) {

            if (
                event.key === "Escape" &&
                $activeModal.length
            ) {

                closeModal();

            }

        });

        /* ====================================================
           13. LOAD MORE WEDDING INSPIRATION
        ==================================================== */

        const extraInspiration = [

            {
                image: "images/decoration_styling3.jpg",
                alt: "Elegant wedding reception decorations",
                category: "Wedding Styling",
                title: "Details with Meaning",
                description: "Create a setting that feels personal and unforgettable."
            },

            {
                image: "images/garden_estate4.jpg",
                alt: "Beautiful garden wedding reception",
                category: "Wedding Venues",
                title: "A Garden of Romance",
                description: "Find a lovely setting for your celebration."
            },

            {
                image: "images/inspiration2.jpg",
                alt: "Outdoor wedding inspiration",
                category: "Wedding Ideas",
                title: "Your Day, Your Way",
                description: "Let your own story inspire every wedding detail."
            }

        ];

        let inspirationLoaded = false;

        $("#loadMoreBtn").on("click", function () {

            const $grid = $("#inspirationGrid");

            if (!$grid.length) return;

            if (inspirationLoaded) {

                $("#loadMoreStatus").text(
                    "You have viewed all available inspiration."
                );

                $(this).prop("disabled", true);

                return;

            }

            extraInspiration.forEach(function (item, index) {

                const card = `
                    <article
                        class="inspiration-card extra-inspiration"
                        style="animation-delay:${index * 100}ms"
                    >

                        <img
                            src="${escapeHTML(item.image)}"
                            alt="${escapeHTML(item.alt)}"
                            loading="lazy"
                        >

                        <div class="inspiration-content">

                            <span>${escapeHTML(item.category)}</span>

                            <h3>${escapeHTML(item.title)}</h3>

                            <p>${escapeHTML(item.description)}</p>

                        </div>

                    </article>
                `;

                $grid.append(card);

            });

            inspirationLoaded = true;

            $("#loadMoreStatus").text(
                "More wedding inspiration has been added."
            );

            $(this)
                .html(
                    'All Inspiration Loaded <i class="bi bi-check-lg" aria-hidden="true"></i>'
                )
                .prop("disabled", true);

        });

        /* ====================================================
           14. CONTACT FORM — DATABASE API
        ==================================================== */

        const $name = $("#contactName");

        const $email = $("#contactEmail");

        const $message = $("#contactMessage");

        const $submit = $("#contactSubmit");

        const $status = $("#contactFormStatus");

        function feedback($field, message, valid) {

            if (!$field.length) return false;

            const key = $field.attr("name");

            const $hint = key
                ? $("#" + key + "Feedback")
                : $();

            const hasValue = !!String(
                $field.val() || ""
            ).trim();

            $field
                .toggleClass("invalid", !valid)
                .toggleClass("valid", valid && hasValue);

            if ($hint.length) {

                $hint
                    .text(message)
                    .toggleClass(
                        "success",
                        valid && hasValue
                    );

            }

            return valid;

        }

        function validateName() {

            if (!$name.length) return false;

            const valid = (
                String($name.val() || "").trim().length >= 2
            );

            feedback(
                $name,
                valid
                    ? "Looks good."
                    : "Please enter at least 2 characters.",
                valid
            );

            return valid;

        }

        function validateEmail() {

            if (!$email.length) return false;

            const valid = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(
                String($email.val() || "").trim()
            );

            feedback(
                $email,
                valid
                    ? "Email format is valid."
                    : "Please enter a valid email address.",
                valid
            );

            return valid;

        }

        function validateMessage() {

            if (!$message.length) return false;

            const valid = (
                String($message.val() || "").trim().length >= 10
            );

            feedback(
                $message,
                valid
                    ? "Thank you for sharing."
                    : "Please enter at least 10 characters.",
                valid
            );

            return valid;

        }

        function allFieldsValid() {

            return (

                String($name.val() || "").trim().length >= 2 &&

                /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(
                    String($email.val() || "").trim()
                ) &&

                String($message.val() || "").trim().length >= 10

            );

        }

        if ($("#contactForm").length) {

            $submit.prop("disabled", true);

            $name.add($email).add($message)
                .on("input blur", function () {

                    validateName();

                    validateEmail();

                    validateMessage();

                    $submit.prop(
                        "disabled",
                        !allFieldsValid()
                    );

                    $status
                        .text("")
                        .removeClass("error success");

                });

            $("#contactForm").on("submit", function (event) {

                event.preventDefault();

                if (!allFieldsValid()) {

                    validateName();

                    validateEmail();

                    validateMessage();

                    $status
                        .text("Please correct the fields above.")
                        .addClass("error");

                    return;

                }

                const csrfToken = getCSRFToken();

                const payload = {

                    name: String($name.val()).trim(),

                    email: String($email.val()).trim(),

                    message: String($message.val()).trim()

                };

                const originalButtonHTML = $submit.html();

                $submit
                    .prop("disabled", true)
                    .html(
                        'Sending... <i class="bi bi-arrow-repeat" aria-hidden="true"></i>'
                    );

                $status
                    .text("")
                    .removeClass("error success");

                fetch("api/contact.php", {

                    method: "POST",

                    headers: {

                        "Content-Type": "application/json",

                        "X-CSRF-Token": csrfToken

                    },

                    credentials: "same-origin",

                    body: JSON.stringify(payload)

                })

                .then(async function (response) {

                    let data;

                    try {

                        data = await response.json();

                    } catch (error) {

                        throw new Error(
                            "The server returned an invalid response."
                        );

                    }

                    if (!response.ok) {

                        throw new Error(
                            data.message ||
                            "Could not send your message."
                        );

                    }

                    return data;

                })

                .then(function (data) {

                    const ok = Boolean(
                        data && (data.ok || data.success)
                    );

                    $status
                        .text(
                            data.message ||
                            (
                                ok
                                    ? "Message sent successfully!"
                                    : "Could not send your message."
                            )
                        )
                        .toggleClass("success", ok)
                        .toggleClass("error", !ok);

                    if (ok) {

                        $("#contactForm")[0].reset();

                        $name.add($email).add($message)
                            .removeClass("valid invalid");

                        $(".field-feedback").text("");

                        $submit
                            .prop("disabled", true)
                            .html(
                                'Message Sent <i class="bi bi-check-lg" aria-hidden="true"></i>'
                            );

                        window.setTimeout(function () {

                            $submit
                                .html(originalButtonHTML)
                                .prop("disabled", true);

                        }, 2500);

                    } else {

                        $submit
                            .prop("disabled", false)
                            .html(originalButtonHTML);

                    }

                })

                .catch(function (error) {

                    console.error(
                        "Contact form error:",
                        error
                    );

                    $status
                        .text(
                            error.message ||
                            "Network error. Please try again."
                        )
                        .addClass("error");

                    $submit
                        .prop("disabled", false)
                        .html(originalButtonHTML);

                });

            });

        }

        /* ====================================================
           15. WEBSITE SEARCH
        ==================================================== */

        $("#searchForm").on("submit", function (event) {

            event.preventDefault();

            const query = String(
                $("#siteSearch").val() || ""
            ).trim().toLowerCase();

            if (!query) {

                $("#siteSearch").trigger("focus");

                return;

            }

            /*
             * Check service dropdown links first.
             */

            const $serviceLink = $(".dropdown-menu a")
                .filter(function () {

                    return $(this)
                        .text()
                        .toLowerCase()
                        .includes(query);

                })
                .first();

            if ($serviceLink.length) {

                const destination = $serviceLink.attr("href");

                if (destination) {

                    window.location.href = destination;

                }

                return;

            }

            /*
             * Search visible landing page sections.
             */

            const $target = $("main section")
                .filter(function () {

                    return $(this)
                        .text()
                        .toLowerCase()
                        .includes(query);

                })
                .first();

            if ($target.length) {

                const targetPosition =
                    $target.offset().top - 100;

                $("html, body").animate(

                    {
                        scrollTop: targetPosition
                    },

                    reducedMotion ? 0 : 500

                );

                $target
                    .attr("tabindex", "-1")
                    .trigger("focus");

            } else {

                $("#siteSearch").addClass("search-no-result");

                window.setTimeout(function () {

                    $("#siteSearch").removeClass("search-no-result");

                }, 1400);

            }

        });

        /* ====================================================
           16. SEARCH INPUT RESET
        ==================================================== */

        $("#siteSearch").on("input", function () {

            $(this).removeClass("search-no-result");

        });

        /* ====================================================
           17. GLOBAL ERROR HANDLING
        ==================================================== */

        /*
         * If an unrelated feature encounters an error,
         * log it without intentionally blocking the page.
         */

        window.addEventListener("error", function (event) {

            console.error(
                "Isla De Amor JavaScript error:",
                event.message,
                event.filename,
                event.lineno
            );

        });

        window.addEventListener("unhandledrejection", function (event) {

            console.error(
                "Isla De Amor asynchronous error:",
                event.reason
            );

        });

        /* ====================================================
           18. INITIALIZE SCROLL UI
        ==================================================== */

        updateScrollUI();


        /* ====================================================
           19. WEDDING INSPIRATION CAROUSEL
           Vanilla JS; scoped to the homepage gallery only.
        ==================================================== */

        (function initWeddingInspirationCarousel() {

            const root = document.querySelector("[data-ida-carousel]");
            if (!root) return;

            const carouselStyles = ["orbit", "depth", "stack", "slider", "filmstrip", "mosaic", "ribbon", "coverflow", "fade", "wheel"];
            const carouselStyle = carouselStyles.includes(root.dataset.carouselStyle)
                ? root.dataset.carouselStyle
                : "depth";
            root.dataset.carouselStyle = carouselStyle;
            root.classList.add("ida-carousel-style-" + carouselStyle);
            const track = root.querySelector(".ida-carousel-track");
            const cards = Array.from(root.querySelectorAll("[data-gallery-card]"));
            const previous = root.querySelector(".ida-carousel-prev");
            const next = root.querySelector(".ida-carousel-next");
            const currentLabel = root.querySelector("[data-gallery-current]");
            const totalLabel = root.querySelector("[data-gallery-total]");

            if (!track || !previous || !next) return;
            if (totalLabel) {
                totalLabel.textContent = String(cards.length).padStart(2, "0");
            }
            if (cards.length < 2) {
                previous.disabled = true;
                next.disabled = true;
                return;
            }

            const reducedMotionQuery = window.matchMedia
                ? window.matchMedia("(prefers-reduced-motion: reduce)")
                : { matches: false };

            const step = 360 / cards.length;
            const autoplayDelay = 4300;
            let rotation = 0;
            let pointerStartX = 0;
            let rotationStart = 0;
            let pointerDown = false;
            let dragged = false;
            let hovering = false;
            let focused = false;
            let visible = true;
            let autoplayTimer = null;
            let animationFrame = null;
            let lastActive = -1;

            function showPhotoPreview(src, alt) {
                let dialog = document.getElementById("idaPhotoPreview");
                if (!dialog) {
                    dialog = document.createElement("dialog");
                    dialog.id = "idaPhotoPreview";
                    dialog.className = "ida-photo-preview-dialog";
                    dialog.innerHTML = '<button type="button" class="ida-photo-preview-close" aria-label="Close photo preview">&times;</button><img alt=""><p></p>';
                    dialog.addEventListener("click", function (event) {
                        if (event.target !== dialog) return;
                        if (typeof dialog.close === "function") dialog.close();
                        else {
                            dialog.removeAttribute("open");
                            dialog.style.display = "none";
                        }
                    });
                    dialog.querySelector(".ida-photo-preview-close").addEventListener("click", function () {
                        if (typeof dialog.close === "function") dialog.close();
                        else {
                            dialog.removeAttribute("open");
                            dialog.style.display = "none";
                        }
                    });
                    document.body.append(dialog);
                }
                const previewImage = dialog.querySelector("img");
                previewImage.src = src;
                previewImage.alt = alt;
                dialog.querySelector("p").textContent = alt;
                if (typeof dialog.showModal === "function") {
                    if (!dialog.open) dialog.showModal();
                } else {
                    dialog.setAttribute("open", "");
                    dialog.style.display = "block";
                }
                dialog.querySelector(".ida-photo-preview-close").focus();
            }

            function wrapAngle(value) {
                return ((value % 360) + 360) % 360;
            }

            function getActiveIndex() {
                let nearestIndex = 0;
                let nearestDistance = Infinity;

                cards.forEach(function (_, index) {
                    const angle = wrapAngle((index * step) + rotation);
                    const distance = Math.min(angle, 360 - angle);

                    if (distance < nearestDistance) {
                        nearestDistance = distance;
                        nearestIndex = index;
                    }
                });

                return nearestIndex;
            }

            function renderCarousel() {
                animationFrame = null;

                const activeIndex = getActiveIndex();

                cards.forEach(function (card, index) {
                    let offset = index - activeIndex;
                    if (offset > cards.length / 2) offset -= cards.length;
                    if (offset < -cards.length / 2) offset += cards.length;

                    const depth = Math.abs(offset);
                    const direction = Math.sign(offset);
                    const isActive = index === activeIndex;
                    let x = offset * (window.innerWidth < 768 ? 54 : 112);
                    let y = depth * (window.innerWidth < 768 ? 7 : 10);
                    let z = isActive ? 95 : -(depth * (window.innerWidth < 768 ? 88 : 118));
                    let scale = Math.max(window.innerWidth < 768 ? .62 : .58, 1 - depth * .095);
                    let tilt = -direction * Math.min(depth * 5, 18);
                    let opacity = Math.max(.25, 1 - depth * .16);

                    if (carouselStyle === "orbit") {
                        const theta = ((index * step + rotation) * Math.PI) / 180;
                        const radiusX = Math.min(root.clientWidth * .32, window.innerWidth < 768 ? 145 : 330);
                        const radiusY = window.innerWidth < 768 ? 92 : 142;
                        const front = Math.cos(theta);
                        x = Math.sin(theta) * radiusX;
                        y = Math.cos(theta) * radiusY;
                        z = front * 170;
                        scale = .78 + ((front + 1) / 2) * .22;
                        tilt = 0;
                        opacity = .6 + ((front + 1) / 2) * .4;
                    } else if (carouselStyle === "stack") {
                        x = offset * (window.innerWidth < 768 ? 13 : 22);
                        y = depth * (window.innerWidth < 768 ? 9 : 14);
                        z = -depth * 28;
                        scale = Math.max(.68, 1 - depth * .075);
                        tilt = direction * Math.min(depth * 5, 15);
                        opacity = Math.max(.42, 1 - depth * .13);
                    } else if (carouselStyle === "slider") {
                        x = offset * Math.max(root.clientWidth, 300);
                        y = 0;
                        z = 0;
                        scale = 1;
                        tilt = 0;
                        opacity = isActive ? 1 : 0;
                    } else if (carouselStyle === "filmstrip") {
                        x = offset * Math.max(root.clientWidth * .64, 210);
                        y = depth * 4;
                        z = -depth * 15;
                        scale = isActive ? 1 : .86;
                        tilt = 0;
                        opacity = Math.max(.38, 1 - depth * .24);
                    } else if (carouselStyle === "mosaic") {
                        x = offset * (window.innerWidth < 768 ? 72 : 130);
                        y = (offset % 2) * (window.innerWidth < 768 ? 24 : 38);
                        z = -depth * 45;
                        scale = isActive ? 1 : .82;
                        tilt = offset * 2;
                        opacity = Math.max(.42, 1 - depth * .18);
                    } else if (carouselStyle === "ribbon") {
                        x = offset * (window.innerWidth < 768 ? 82 : 155);
                        y = Math.sin(offset * 1.2) * (window.innerWidth < 768 ? 28 : 46);
                        z = -depth * 30;
                        scale = isActive ? 1 : .88;
                        tilt = offset * -4;
                        opacity = Math.max(.45, 1 - depth * .17);
                    } else if (carouselStyle === "coverflow") {
                        x = offset * (window.innerWidth < 768 ? 62 : 118);
                        y = depth * 10;
                        z = -depth * 72;
                        scale = isActive ? 1 : .82;
                        tilt = -Math.sign(offset) * Math.min(Math.abs(offset) * 38, 55);
                        opacity = Math.max(.34, 1 - depth * .16);
                    } else if (carouselStyle === "fade") {
                        x = 0;
                        y = 0;
                        z = 0;
                        scale = isActive ? 1 : .96;
                        tilt = 0;
                        opacity = isActive ? 1 : 0;
                    } else if (carouselStyle === "wheel") {
                        const wheelAngle = ((offset * 28) * Math.PI) / 180;
                        x = Math.sin(wheelAngle) * (window.innerWidth < 768 ? 145 : 270);
                        y = Math.abs(offset) * (window.innerWidth < 768 ? 8 : 14);
                        z = Math.cos(wheelAngle) * 90;
                        scale = isActive ? 1 : .72;
                        tilt = offset * -8;
                        opacity = Math.max(.38, 1 - depth * .14);
                    }

                    card.style.setProperty("--ida-depth-x", x + "px");
                    card.style.setProperty("--ida-depth-y", y + "px");
                    card.style.setProperty("--ida-depth-z", z + "px");
                    card.style.setProperty("--ida-depth-scale", scale);
                    card.style.setProperty("--ida-depth-tilt", tilt + "deg");
                    card.style.setProperty("--ida-depth-opacity", opacity);
                    card.style.setProperty("--ida-depth-order", String(cards.length - depth));
                    card.style.setProperty("--ida-depth-saturation", isActive ? "1" : ".78");
                    card.classList.toggle("ida-card-active", isActive);
                    card.setAttribute("aria-label",
                        (index + 1) + " of " + cards.length + ": " +
                        (card.querySelector("h3")?.textContent || "Wedding inspiration")
                    );
                    card.setAttribute("aria-current", isActive ? "true" : "false");
                    card.setAttribute("tabindex", isActive ? "0" : "-1");
                });

                if (currentLabel && activeIndex !== lastActive) {
                    currentLabel.textContent = String(activeIndex + 1).padStart(2, "0");
                    lastActive = activeIndex;
                }
            }

            function requestRender() {
                if (animationFrame !== null) {
                    window.cancelAnimationFrame(animationFrame);
                }
                animationFrame = window.requestAnimationFrame(renderCarousel);
            }

            function rotateBy(amount) {
                rotation += amount;
                requestRender();
                scheduleAutoplay();
            }

            function focusCard(index) {
                const target = ((index % cards.length) + cards.length) % cards.length;
                rotation = -(target * step);
                requestRender();
                scheduleAutoplay();
            }

            function stopAutoplay() {
                if (autoplayTimer !== null) {
                    window.clearTimeout(autoplayTimer);
                    autoplayTimer = null;
                }
            }

            function canAutoplay() {
                return !reducedMotionQuery.matches &&
                    !hovering && !focused && !pointerDown && visible &&
                    !document.hidden;
            }

            function scheduleAutoplay() {
                stopAutoplay();
                if (!canAutoplay()) return;

                autoplayTimer = window.setTimeout(function () {
                    rotateBy(-step);
                }, autoplayDelay);
            }

            previous.addEventListener("click", function () {
                rotateBy(step);
            });

            next.addEventListener("click", function () {
                rotateBy(-step);
            });

            cards.forEach(function (card, index) {
                const image = card.querySelector("img");

                if (image) {
                    image.title = "Double-click to view full photo";
                    image.style.cursor = "zoom-in";
                    image.addEventListener("error", function () {
                        card.classList.add("ida-image-missing");
                    }, { once: true });
                }

                card.addEventListener("click", function () {
                    if (dragged) return;
                    focusCard(index);
                });
                card.addEventListener("dblclick", function () {
                    if (!image) return;
                    showPhotoPreview(image.currentSrc || image.src, image.alt);
                });
                if (image) {
                    image.addEventListener("click", function (event) {
                        if (event.detail >= 2) {
                            event.preventDefault();
                            event.stopPropagation();
                            showPhotoPreview(image.currentSrc || image.src, image.alt);
                        }
                    });
                }
            });

            root.addEventListener("dblclick", function (event) {
                const card = event.target.closest("[data-gallery-card]");
                const image = card ? card.querySelector("img") : null;
                if (!image) return;
                event.preventDefault();
                event.stopPropagation();
                showPhotoPreview(image.currentSrc || image.src, image.alt);
            }, true);
            root.addEventListener("click", function (event) {
                if (event.detail < 2) return;
                const card = event.target.closest("[data-gallery-card]");
                const image = card ? card.querySelector("img") : null;
                if (!image) return;
                event.preventDefault();
                event.stopPropagation();
                showPhotoPreview(image.currentSrc || image.src, image.alt);
            }, true);

            root.addEventListener("pointerdown", function (event) {
                if (event.target.closest(".ida-carousel-arrow")) return;
                if (event.pointerType === "mouse" && event.button !== 0) return;

                pointerDown = true;
                dragged = false;
                pointerStartX = event.clientX;
                rotationStart = rotation;
                stopAutoplay();

            });

            root.addEventListener("pointermove", function (event) {
                if (!pointerDown) return;

                const delta = event.clientX - pointerStartX;
                if (Math.abs(delta) > 5) dragged = true;

                if (dragged) {
                    rotation = rotationStart + (delta * 0.34);
                    requestRender();
                }
            });

            function finishPointer() {
                if (!pointerDown) return;

                pointerDown = false;

                if (dragged) {
                    const activeIndex = getActiveIndex();
                    focusCard(activeIndex);
                    window.setTimeout(function () { dragged = false; }, 80);
                } else {
                    scheduleAutoplay();
                }
            }

            root.addEventListener("pointerup", finishPointer);
            root.addEventListener("pointercancel", finishPointer);
            root.addEventListener("lostpointercapture", finishPointer);

            root.addEventListener("keydown", function (event) {
                if (event.key === "ArrowLeft") {
                    event.preventDefault();
                    rotateBy(step);
                } else if (event.key === "ArrowRight") {
                    event.preventDefault();
                    rotateBy(-step);
                } else if (event.key === "Home") {
                    event.preventDefault();
                    focusCard(0);
                } else if (event.key === "End") {
                    event.preventDefault();
                    focusCard(cards.length - 1);
                }
            });

            root.addEventListener("mouseenter", function () {
                hovering = true;
                stopAutoplay();
            });

            root.addEventListener("mouseleave", function () {
                hovering = false;
                scheduleAutoplay();
            });

            root.addEventListener("focusin", function () {
                focused = true;
                stopAutoplay();
            });

            root.addEventListener("focusout", function (event) {
                if (!root.contains(event.relatedTarget)) {
                    focused = false;
                    scheduleAutoplay();
                }
            });

            document.addEventListener("visibilitychange", function () {
                if (document.hidden) stopAutoplay();
                else scheduleAutoplay();
            });

            if ("IntersectionObserver" in window) {
                const observer = new IntersectionObserver(function (entries) {
                    visible = Boolean(entries[0] && entries[0].isIntersecting);
                    if (visible) scheduleAutoplay();
                    else stopAutoplay();
                }, { threshold: 0.12 });

                observer.observe(root);
            }

            function onMotionPreferenceChange(event) {
                if (event.matches) stopAutoplay();
                else scheduleAutoplay();
            }

            if (reducedMotionQuery.addEventListener) {
                reducedMotionQuery.addEventListener("change", onMotionPreferenceChange);
            } else if (reducedMotionQuery.addListener) {
                reducedMotionQuery.addListener(onMotionPreferenceChange);
            }

            renderCarousel();
            scheduleAutoplay();

        })();

/* ====================================================
           END OF ISLA DE AMOR INDEX.JS
       ==================================================== */

    });

})(jQuery, window, document);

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
   END OF INDEX.JS (with Frontend_Polish.js + Isla_Motion.js merged)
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
