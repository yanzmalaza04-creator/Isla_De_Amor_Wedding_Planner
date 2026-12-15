
/* ============================================================
   ISLA DE AMOR — LOGIN, SIGNUP, PASSWORD RECOVERY & BOOKINGS
   ------------------------------------------------------------
   jQuery + Bootstrap 5

   FEATURES:
   1. PHP/MySQL registration
   2. PHP/MySQL email/password login
   3. Remember email
   4. Password visibility toggle
   5. Login / Signup / Forgot Password form switching
   6. Authentication session handling
   7. Customer / Admin redirects
   8. Booking price calculation
   9. Local booking demo storage
   10. Logout confirmation
   11. CSRF protection
============================================================ */

(function ($) {
    "use strict";

    $(function () {

        /* ====================================================
           1. CONFIGURATION
        ==================================================== */

        /* Login.js is loaded from BOTH the project root (index.php) and
           frontend/pages/Login.php. A bare "api/auth.php" resolves against
           the current page, so from /frontend/pages/ it became
           /frontend/pages/api/auth.php (404). The api/ folder lives at the
           project root, which is TWO levels up from frontend/pages/. */
        const ISLA_IN_PAGES = window.location.pathname.indexOf("/pages/") !== -1;
        const ISLA_ROOT = ISLA_IN_PAGES ? "../../" : "";

        const CONFIG = {
            authAPI: ISLA_ROOT + "api/auth.php",

            loginPage: ISLA_IN_PAGES ? "Login.php" : "frontend/pages/Login.php",

            customerHome: ISLA_ROOT + "frontend/pages/Home_page.php",

            adminHome: ISLA_ROOT + "admin/pages/Home_admin.php",

            defaultHome: ISLA_ROOT + "frontend/pages/Home_page.php",

            logoutPage: ISLA_ROOT + "frontend/pages/Logout.php"
        };

        fetch(ISLA_ROOT + "api/homepage_content.php", {
            credentials: "same-origin",
            headers: { Accept: "application/json" }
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

        const KEYS = {
            users: "allUsers",
            loggedIn: "isLoggedIn",
            userId: "currentUserId",
            name: "userName",
            email: "userEmail",
            role: "userRole",
            phone: "userPhone",
            location: "userLocation",
            bookings: "bookings",
            rememberedEmail: "rememberedEmail"
        };


        /* ====================================================
           2. SAFE STORAGE HELPERS
        ==================================================== */

        function readJSON(key, fallback) {
            try {
                const value = localStorage.getItem(key);

                return value === null
                    ? fallback
                    : JSON.parse(value);

            } catch (error) {
                console.error("Unable to read " + key, error);
                return fallback;
            }
        }


        function saveJSON(key, value) {
            try {
                localStorage.setItem(
                    key,
                    JSON.stringify(value)
                );

                return true;

            } catch (error) {
                console.error("Unable to save " + key, error);
                return false;
            }
        }


        function allUsers() {
            const users = readJSON(KEYS.users, []);

            return Array.isArray(users) ? users : [];
        }


        function normalizeEmail(email) {
            return String(email || "")
                .trim()
                .toLowerCase();
        }


        function getCsrfToken() {
            return $("meta[name='csrf-token']")
                .attr("content") || "";
        }


        /* ====================================================
           3. USER SESSION HELPERS
        ==================================================== */

        function normalizeUser(user) {
            user = user || {};

            return {
                id: user.id || user.user_id || "",

                name:
                    user.name ||
                    user.full_name ||
                    user.fullName ||
                    "",

                email: normalizeEmail(user.email),

                phone: user.phone || "",

                role: String(
                    user.role ||
                    user.user_role ||
                    "customer"
                ).toLowerCase()
            };
        }


        function setSession(user, remember) {
            const normalized = normalizeUser(user);

            localStorage.setItem(KEYS.loggedIn, "true");
            localStorage.setItem(KEYS.userId, String(normalized.id));
            localStorage.setItem(KEYS.name, normalized.name);
            localStorage.setItem(KEYS.email, normalized.email);
            localStorage.setItem(KEYS.role, normalized.role);
            localStorage.setItem(KEYS.phone, normalized.phone);

            if (remember) {
                localStorage.setItem(
                    KEYS.rememberedEmail,
                    normalized.email
                );
            } else {
                localStorage.removeItem(KEYS.rememberedEmail);
            }

            return normalized;
        }


        function clearLocalSession() {
            [
                KEYS.loggedIn,
                KEYS.userId,
                KEYS.name,
                KEYS.email,
                KEYS.role,
                KEYS.phone,
                KEYS.location
            ].forEach(function (key) {
                localStorage.removeItem(key);
            });
        }


        function signedInDestination(user) {
            const normalized = normalizeUser(user);

            const adminRoles = [
                "admin",
                "owner",
                "staff"
            ];

            return adminRoles.includes(normalized.role)
                ? CONFIG.adminHome
                : CONFIG.customerHome;
        }


        function mirrorUser(user) {
            const normalized = normalizeUser(user);

            const users = allUsers().filter(function (item) {
                return normalizeEmail(item.email) !== normalized.email;
            });

            users.push({
                id: String(normalized.id),
                name: normalized.name,
                email: normalized.email,
                phone: normalized.phone
            });

            saveJSON(KEYS.users, users);
        }


        /* ====================================================
           4. AJAX AUTHENTICATION
        ==================================================== */

        function authRequest(action, payload) {
            return $.ajax({
                url: CONFIG.authAPI,

                method: "POST",

                contentType: "application/json; charset=utf-8",

                dataType: "json",

                headers: {
                    "X-CSRF-Token": getCsrfToken()
                },

                data: JSON.stringify(
                    Object.assign(
                        {
                            action: action,
                            csrf_token: getCsrfToken()
                        },
                        payload || {}
                    )
                )
            });
        }


        function isAuthSuccessful(response) {
            return !!(
                response &&
                (
                    response.success === true ||
                    response.ok === true
                )
            );
        }


        function authError(xhr) {
            if (
                xhr &&
                xhr.responseJSON &&
                xhr.responseJSON.message
            ) {
                return xhr.responseJSON.message;
            }

            if (xhr && xhr.status === 404) {
                return "Authentication API was not found. Please check api/auth.php.";
            }

            if (xhr && xhr.status === 403) {
                return "Your request was rejected. Please refresh the page and try again.";
            }

            if (xhr && xhr.status === 500) {
                return "A server error occurred. Please check the PHP error log.";
            }

            return "The authentication service is unavailable. Check Apache, MySQL, and your database connection.";
        }


        /* ====================================================
           5. NOTIFICATIONS
        ==================================================== */

        function notify(message, type) {
            window.IslaUI.notice(message, type);
        }

        function animateLoginError() {
            const card = document.querySelector(".form-card");
            if (card) {
                card.classList.remove("auth-error-shake");
                void card.offsetWidth;
                card.classList.add("auth-error-shake");
            }
            document
                .querySelectorAll(".login-container .floating-group")
                .forEach((group) => group.classList.add("auth-login-invalid"));
        }

        $("#loginEmail, #loginPassword").on("input", function () {
            $(this)
                .closest(".floating-group")
                .removeClass("auth-login-invalid");
            $(".form-card").removeClass("auth-error-shake");
        });


        /* ====================================================
           6. FORM SWITCHING
        ==================================================== */

        function showForm(formName) {
            $(".form-container").removeClass("active");

            let $target;

            if (formName === "signup") {
                $target = $(".signup-container");
            } else if (formName === "forgot") {
                $target = $("#forgotPasswordContainer");
            } else {
                $target = $(".login-container");
            }

            $target.addClass("active");

            const $firstInput = $target
                .find("input:visible")
                .first();

            if ($firstInput.length) {
                $firstInput.trigger("focus");
            }
        }


        // Open the requested form when the homepage links to #signup.
        if (window.location.hash.toLowerCase() === "#signup") {
            showForm("signup");
        } else if (window.location.hash.toLowerCase() === "#login") {
            showForm("login");
        }


        /* ====================================================
           7. BUTTON LOADING STATE
        ==================================================== */

        function setButtonLoading($button, loading, text) {
            if (!$button || !$button.length) {
                return;
            }

            const $text = $button
                .find("span:not(.button-shine)")
                .first();

            if (loading) {
                if (!$button.data("original-text")) {
                    $button.data(
                        "original-text",
                        $text.text()
                    );
                }

                $button
                    .prop("disabled", true)
                    .attr("aria-busy", "true");

                if (text && $text.length) {
                    $text.text(text);
                }

            } else {
                $button
                    .prop("disabled", false)
                    .removeAttr("aria-busy");

                const original = $button.data("original-text");

                if (original && $text.length) {
                    $text.text(original);
                }
            }
        }


        /* ====================================================
           8. REMEMBER EMAIL
        ==================================================== */

        const rememberedEmail = localStorage.getItem(
            KEYS.rememberedEmail
        );

        if (rememberedEmail && $("#loginEmail").length) {
            $("#loginEmail").val(rememberedEmail);
            $("#rememberMe").prop("checked", true);
        }


        /* ====================================================
           9. PAGE LOADERS
        ==================================================== */

        $(window).on("load", function () {
            const $loginLoading = $("#loginLoading");
            if ($loginLoading.length) {
                $loginLoading.removeClass("show");
            }
        });


        /* ====================================================
           10. SWITCH LOGIN / SIGNUP / FORGOT
        ==================================================== */

        $("#showSignup").on("click keydown", function (event) {
            if (
                event.type === "keydown" &&
                event.key !== "Enter" &&
                event.key !== " "
            ) {
                return;
            }

            event.preventDefault();
            showForm("signup");
        });


        $("#showLogin, #backToLogin").on(
            "click keydown",
            function (event) {
                if (
                    event.type === "keydown" &&
                    event.key !== "Enter" &&
                    event.key !== " "
                ) {
                    return;
                }

                event.preventDefault();
                showForm("login");
            }
        );


        $("#showForgotPassword").on("click", function () {
            showForm("forgot");
        });


        /* ====================================================
           11. SHOW / HIDE PASSWORD
        ==================================================== */

        $(document).on(
            "click",
            ".toggle-password",
            function () {
                const targetId = $(this).attr("data-target");
                const $input = $("#" + targetId);

                if (!$input.length) {
                    return;
                }

                const show = $input.attr("type") === "password";

                $input.attr(
                    "type",
                    show ? "text" : "password"
                );

                $(this).attr(
                    "aria-label",
                    show ? "Hide password" : "Show password"
                );

                $(this)
                    .find("i")
                    .toggleClass("fa-eye fa-eye-slash");
            }
        );


        /* ====================================================
           12. SIGNUP
        ==================================================== */

        $("#signupBtn").on("click", function (event) {
            event.preventDefault();

            const $button = $(this);

            const name = $.trim(
                $("#signupName").val() || ""
            );

            const email = normalizeEmail(
                $("#signupEmail").val()
            );

            const password = String(
                $("#signupPassword").val() || ""
            );

            const confirmPassword = String(
                $("#signupConfirmPassword").val() || ""
            );


            if (!name || !email || !password || !confirmPassword) {
                notify("Please fill in all fields.", "error");
                return;
            }


            if (name.length < 2 || name.length > 100) {
                notify(
                    "Your name must contain between 2 and 100 characters.",
                    "error"
                );

                $("#signupName").trigger("focus");
                return;
            }


            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                notify("Please enter a valid email address.", "error");

                $("#signupEmail").trigger("focus");
                return;
            }


            if (password.length < 8 || password.length > 72) {
                notify(
                    "Use a password between 8 and 72 characters.",
                    "error"
                );

                $("#signupPassword").trigger("focus");
                return;
            }


            if (password !== confirmPassword) {
                notify("Passwords do not match.", "error");

                $("#signupConfirmPassword").trigger("focus");
                return;
            }


            setButtonLoading(
                $button,
                true,
                "Creating account..."
            );


            /*
             * IMPORTANT:
             * api/auth.php expects "signup", NOT "register".
             */

            authRequest("signup", {
                name: name,
                email: email,
                password: password
            })

            .done(function (response) {
                if (
                    !isAuthSuccessful(response) ||
                    !response.user
                ) {
                    animateLoginError();
                    notify(
                        response && response.message
                            ? response.message
                            : "Unable to create your account.",
                        "error"
                    );

                    return;
                }

                const user = normalizeUser(response.user);

                mirrorUser(user);

                setSession(
                    user,
                    $("#rememberMe").is(":checked")
                );

                notify(
                    "Welcome, " + user.name +
                    "! Your account has been created.",
                    "success"
                );

                window.setTimeout(function () {
                    window.location.replace(
                        signedInDestination(user)
                    );
                }, 700);
            })

            .fail(function (xhr) {
                notify(authError(xhr), "error");
            })

            .always(function () {
                setButtonLoading($button, false);
            });
        });


        /* ====================================================
           13. LOGIN
        ==================================================== */

        $("#loginBtn").on("click", function (event) {
            event.preventDefault();

            const $button = $(this);

            const email = normalizeEmail(
                $("#loginEmail").val()
            );

            const password = String(
                $("#loginPassword").val() || ""
            );


            if (!email || !password) {
                notify(
                    "Please enter your email and password.",
                    "error"
                );

                return;
            }


            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                notify("Please enter a valid email address.", "error");

                $("#loginEmail").trigger("focus");
                return;
            }


            setButtonLoading(
                $button,
                true,
                "Signing in..."
            );

            $("#loginLoading").addClass("show");


            authRequest("login", {
                email: email,
                password: password
            })

            .done(function (response) {
                if (
                    !isAuthSuccessful(response) ||
                    !response.user
                ) {
                    notify(
                        response && response.message
                            ? response.message
                            : "Invalid email or password.",
                        "error"
                    );

                    $("#loginLoading").removeClass("show");
                    return;
                }


                const user = normalizeUser(response.user);

                mirrorUser(user);

                setSession(
                    user,
                    $("#rememberMe").is(":checked")
                );


                notify(
                    "Login successful. Welcome back, " +
                    user.name + "!",
                    "success"
                );


                window.setTimeout(function () {
                    window.location.replace(
                        signedInDestination(user)
                    );
                }, 500);
            })

            .fail(function (xhr) {
                animateLoginError();
                notify(authError(xhr), "error");
                $("#loginLoading").removeClass("show");
            })

            .always(function () {
                setButtonLoading($button, false);
            });
        });


        /* ====================================================
           14. SOCIAL LOGIN
        ==================================================== */

        $(document).on(
            "click",
            "#googleLogin, #facebookLogin, #googleLoginSignup, #facebookLoginSignup",
            function (event) {
                event.preventDefault();

                notify(
                    "Social login is not connected to the PHP authentication system yet.",
                    "info"
                );
            }
        );


        /* ====================================================
           15. FORGOT PASSWORD
        ==================================================== */

        $("#resetPasswordBtn").on("click", function (event) {
            event.preventDefault();

            const email = normalizeEmail(
                $("#resetEmail").val()
            );

            if (!email) {
                notify(
                    "Please enter your registered email address.",
                    "error"
                );

                $("#resetEmail").trigger("focus");
                return;
            }

            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                notify("Please enter a valid email address.", "error");
                return;
            }

            const $button = $(this);
            setButtonLoading($button, true, "Sending...");
            $.ajax({
                url: ISLA_ROOT + "api/password_reset.php",
                method: "POST",
                contentType: "application/json; charset=utf-8",
                dataType: "json",
                headers: { "X-CSRF-Token": getCsrfToken() },
                data: JSON.stringify({ action: "request", email: email })
            }).done(function (response) {
                notify(response.message || "If an active account exists for that email, a reset link will be sent.", "success");
            }).fail(function (xhr) {
                notify(authError(xhr), "error");
            }).always(function () { setButtonLoading($button, false); });
        });


        /* ====================================================
           16. LOGOUT CONFIRMATION
        ==================================================== */

        $("#confirmLogout").on("click", function () {
            $(this)
                .prop("disabled", true)
                .text("Logging out...");

            /*
             * Do not clear local data before the PHP logout
             * request. The server must destroy its session.
             */

            window.location.replace(CONFIG.logoutPage);
        });


        $("#cancelLogout").on("click", function () {
            const params = new URLSearchParams(
                window.location.search
            );

            const allowed = [
                "Home_page.php",
                "Services.php",
                "Contact_Us.php",
                "Book_Now.php",
                "My_bookings.php",
                "My_profile.php",
                "Settings.php"
            ];

            const returnPage = params.get("return");

            window.location.replace(
                allowed.includes(returnPage)
                    ? returnPage
                    : CONFIG.customerHome
            );
        });


        /* ====================================================
           17. BOOKING PRICE CALCULATION
        ==================================================== */

        function formatPrice(amount) {
            return "₱" + Number(amount || 0).toLocaleString(
                "en-PH",
                {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }
            );
        }


        function calculateTotal() {
            let total = 0;

            $(".price-select").each(function () {
                const $option = $(this).find("option:selected");

                total +=
                    parseFloat($option.attr("data-price")) || 0;
            });


            $(".price-check:checked").each(function () {
                total +=
                    parseFloat($(this).attr("data-price")) || 0;
            });


            $("#totalPrice").text(formatPrice(total));

            return total;
        }


        $(document).on(
            "change",
            ".price-select, .price-check",
            calculateTotal
        );


        if ($("#totalPrice").length) {
            calculateTotal();
        }


        /* ====================================================
           18. BOOKING FORM — LOCAL DEMO STORAGE
        ==================================================== */

        $("#bookingForm").on("submit", function (event) {
            event.preventDefault();

            const $form = $(this);

            if (
                localStorage.getItem(KEYS.loggedIn) !== "true"
            ) {
                notify(
                    "Please log in or sign up first before booking.",
                    "error"
                );

                window.location.href = CONFIG.loginPage;
                return;
            }


            const phone = $.trim(
                $form.find('input[type="tel"]').val() || ""
            );

            const date = $form.find(
                'input[type="date"]'
            ).val() || "";


            if (!phone || !date) {
                notify(
                    "Please enter your phone number and wedding date.",
                    "error"
                );

                return;
            }


            const services = [];


            $(".price-select").each(function () {
                if (this.selectedIndex > 0) {
                    services.push(
                        $(this)
                            .find("option:selected")
                            .text()
                    );
                }
            });


            $(".price-check:checked").each(function () {
                const label = $(this)
                    .closest("label")
                    .text()
                    .trim();

                services.push(
                    label || "Additional service"
                );
            });


            const email = normalizeEmail(
                localStorage.getItem(KEYS.email)
            );


            if (!email) {
                notify(
                    "Your session is missing an email. Please log in again.",
                    "error"
                );

                return;
            }


            const totalText =
                $("#totalPrice").text() ||
                formatPrice(calculateTotal());


            bookings[email].push({
                id: String(Date.now()),

                title: "Custom Wedding Package",

                description:
                    "Phone: " + phone +
                    " | Services: " + services.join(", "),

                date: date,

                total: totalText,

                status: "Pending",

                createdAt: new Date().toISOString()
            });


            if (!saveJSON(KEYS.bookings, bookings)) {
                notify(
                    "Unable to save your booking. Please try again.",
                    "error"
                );

                return;
            }


            notify(
                "Booking saved successfully. Total: " +
                totalText,
                "success"
            );


            this.reset();

            calculateTotal();


            setButtonLoading($button, true, "Submitting booking...");

            $.ajax({
                url: CONFIG.authAPI.replace("auth.php", "bookings.php"),
                method: "POST",
                contentType: "application/x-www-form-urlencoded; charset=utf-8",
                dataType: "json",
                headers: {
                    "X-CSRF-Token": getCsrfToken(),
                },
                data: {
                    action: "create",
                    csrf_token: getCsrfToken(),
                    client_name: normalized.name,
                    client_email: normalized.email,
                    client_phone: phone,
                    package_name: services.length > 0 ? services.join(", ") : "Custom Wedding Package",
                    wedding_date: date,
                    guest_count: 1,
                    special_requests: "Phone: " + phone + " | Services: " + services.join(", "),
                    subtotal: calculateTotal(),
                    total_amount: calculateTotal(),
                    items: JSON.stringify(services.map(function (svc, idx) {
                        return {
                            name: svc,
                            category: "services",
                            quantity: 1,
                            unit_price: 0,
                            line_total: 0,
                        };
                    })),
                },
            })
                .done(function (response) {
                    if (response && response.success) {
                        const bookings = readJSON(KEYS.bookings, {});
                        if (!Array.isArray(bookings[email])) {
                            bookings[email] = [];
                        }
                        bookings[email].push({
                            id: response.booking?.id || String(Date.now()),
                            booking_code: response.booking?.booking_code || "",
                            title: services.length > 0 ? services.join(", ") : "Custom Wedding Package",
                            description: "Phone: " + phone + " | Services: " + services.join(", "),
                            date: date,
                            total: totalText,
                            status: "Pending",
                            createdAt: new Date().toISOString(),
                        });
                        saveJSON(KEYS.bookings, bookings);

                        notify(
                            "Booking submitted successfully! Reference: " +
                            (response.booking?.booking_code || ""),
                            "success"
                        );

                        this.reset();
                        calculateTotal();

                        window.setTimeout(function () {
                            window.location.href = "My_bookings.php";
                        }, 1000);
                    } else {
                        notify(
                            response && response.message
                                ? response.message
                                : "Unable to submit your booking.",
                            "error"
                        );
                        setButtonLoading($button, false);
                    }
                }.bind(this))
                .fail(function (xhr) {
                    notify(
                        xhr && xhr.responseJSON && xhr.responseJSON.message
                            ? xhr.responseJSON.message
                            : "Unable to reach the booking server. Please try again.",
                        "error"
                    );
                    setButtonLoading($button, false);
                });
        });


        /* ====================================================
           19. INITIALIZATION
        ==================================================== */

console.info(
            "Isla De Amor Login.js initialized successfully."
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
   END OF LOGIN.JS (with Frontend_Polish.js + Isla_Motion.js merged)
   ============================================================
*/
/* Apply the shared saved theme on authentication/exit screens (no separate theme system). */
(function () {
  try {
    var saved = localStorage.getItem('islaTheme:user-guest') === 'dark' ? 'dark' : 'light';
    document.body.classList.toggle('dark-mode', saved === 'dark');
    document.body.classList.toggle('light-mode', saved !== 'dark');
    document.body.setAttribute('data-theme', saved);
  } catch (error) {
    document.body.classList.add('light-mode');
  }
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
