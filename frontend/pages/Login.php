<?php


/* ============================================================
   ISLA DE AMOR — Login.php
   LOGIN • SIGNUP • FORGOT PASSWORD
   Customer Authentication Entry
============================================================ */

/* ---------- CENTRALIZED SESSION ---------- */
require_once dirname(__DIR__, 2) . '/config/session.php';

/* ---------- SECURITY HEADERS ---------- */
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

/* ---------- CSRF TOKEN ---------- */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* ---------- DATABASE CONNECTION ---------- */
try {
    require_once dirname(__DIR__, 2) . '/config/database.php';

    if (!function_exists('app_db')) {
        throw new RuntimeException(
            'Database connection function app_db() is missing.'
        );
    }

    $pdo = app_db();

    if (!$pdo instanceof PDO) {
        throw new RuntimeException('Invalid database connection.');
    }
} catch (Throwable $e) {
    error_log('Isla De Amor login error: ' . $e->getMessage());

    http_response_code(500);
    exit('Database connection failed. Please check your database configuration.');
}

/*
 * Customer login stays on the customer authentication page.
 * Administrator authentication is handled only by ADMIN/pages/Admin_Login.php.
 */

/* ---------- CUSTOMER SESSION VALIDATION ---------- */
function islaCurrentUser(PDO $pdo): ?array
{
    $userId = $_SESSION['user']['id']
        ?? $_SESSION['user_id']
        ?? null;

    if (!$userId || !is_numeric($userId)) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, status
         FROM users
         WHERE id = ?
         LIMIT 1'
    );

    $stmt->execute([(int) $userId]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        !$user ||
        !customer_can_access(strtolower((string) $user['status']))
    ) {
        unset($_SESSION['user'], $_SESSION['user_id']);
        return null;
    }

    return $user;
}

/* ---------- REDIRECT ALREADY LOGGED-IN CUSTOMER ---------- */
$sessionUser = islaCurrentUser($pdo);

if ($sessionUser !== null) {
    $_SESSION['user_id'] = $sessionUser['id'];

    $_SESSION['user'] = [
        'id' => $sessionUser['id'],
        'name' => $sessionUser['full_name'],
        'email' => $sessionUser['email'],
        'role' => 'customer',
    ];

    header('Location: Home_page.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta
        name="description"
        content="Login or create an account at <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Luxury Island Wedding Planner.">

    <meta
        name="csrf-token"
        content="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

    <title>Login &amp; Signup | <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">

    <!-- BOOTSTRAP 5 -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- LOGIN CSS -->
    <link rel="stylesheet" href="../css/Login.css?v=20261215-login-content-settings">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">

    <!-- GOOGLE FONTS -->
    <link
        href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <!-- FONT AWESOME -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- FRONTEND POLISH CSS -->
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <script src="../js/delete-confirm.js?v=20261205-site-dialogs"></script>
</head>

<body>

    <!-- LOGIN LOADING SCREEN -->
    <div class="login-loading" id="loginLoading">
        <div class="loading-content">
            <div class="heart-loader"></div>
            <h3>Welcome to <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></h3>
            <p>Preparing your wedding journey...</p>
        </div>
    </div>

    <!-- ANIMATED OCEAN BACKGROUND -->
    <div class="ocean-background" aria-hidden="true">

        <div class="ocean-gradient"></div>
        <div class="ocean-glow ocean-glow-one"></div>
        <div class="ocean-glow ocean-glow-two"></div>

        <div class="wave-container wave-back">
            <svg
                class="wave-svg"
                viewBox="0 0 1440 320"
                preserveAspectRatio="none"
                xmlns="http://www.w3.org/2000/svg">
                <path d="M0,160 C180,220 360,100 540,150 C720,200 900,250 1080,160 C1260,70 1350,100 1440,140 L1440,320 L0,320 Z"></path>
            </svg>
        </div>

        <div class="wave-container wave-middle">
            <svg
                class="wave-svg"
                viewBox="0 0 1440 320"
                preserveAspectRatio="none"
                xmlns="http://www.w3.org/2000/svg">
                <path d="M0,180 C160,120 320,220 480,180 C640,140 800,100 960,170 C1120,240 1280,220 1440,150 L1440,320 L0,320 Z"></path>
            </svg>
        </div>

        <div class="wave-container wave-front">
            <svg
                class="wave-svg"
                viewBox="0 0 1440 320"
                preserveAspectRatio="none"
                xmlns="http://www.w3.org/2000/svg">
                <path d="M0,200 C180,260 360,150 540,190 C720,230 900,280 1080,190 C1260,100 1350,150 1440,180 L1440,320 L0,320 Z"></path>
            </svg>
        </div>

        <div class="ocean-particle particle-one"></div>
        <div class="ocean-particle particle-two"></div>
        <div class="ocean-particle particle-three"></div>
        <div class="ocean-particle particle-four"></div>
        <div class="ocean-particle particle-five"></div>
        <div class="ocean-particle particle-six"></div>
        <div class="ocean-particle particle-seven"></div>
        <div class="ocean-particle particle-eight"></div>

        <div class="floating-light light-one"></div>
        <div class="floating-light light-two"></div>
        <div class="floating-light light-three"></div>

        <div class="ocean-grid"></div>

    </div>

    <!-- FLOATING DECORATIONS -->
    <div class="floating-decoration decoration-one" aria-hidden="true">
        <i class="fa-solid fa-star"></i>
    </div>

    <div class="floating-decoration decoration-two" aria-hidden="true">
        <i class="fa-solid fa-heart"></i>
    </div>

    <div class="floating-decoration decoration-three" aria-hidden="true">
        <i class="fa-regular fa-star"></i>
    </div>

    <div class="floating-decoration decoration-four" aria-hidden="true">
        <i class="fa-solid fa-heart"></i>
    </div>

    <!-- MAIN AUTHENTICATION PAGE -->
    <main class="auth-page">

        <section class="login-signup-wrapper">

            <!-- LEFT SIDE - HERO -->
            <div class="hero-side">

                <a href="../../index.php" class="brand-mark">

                    <div class="brand-logo-wrapper">
                        <img
                            src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> logo"
                            data-electric-logo="true">
                    </div>

                    <div class="brand-text">
                        <span><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span>
                        <small>LUXURY ISLAND WEDDING PLANNER</small>
                    </div>

                </a>

                <div class="hero-copy">

                    <p class="eyebrow">
                        <span class="eyebrow-line"></span>
                        <span data-login-content="login_customer_eyebrow">WEDDING CONCIERGE</span>
                        <span class="eyebrow-line"></span>
                    </p>

                    <h1>
                        <span class="login-title-primary" data-login-content="login_customer_title">Your Dream Wedding,</span>
                        <span data-login-content="login_customer_title_accent">Our Passion.</span>
                    </h1>

                    <p class="hero-description" data-login-content="login_customer_description">
                        Create beautiful memories with a celebration designed just for you. Discover your dream island wedding with Isla De Amor.
                    </p>

                    <div class="hero-features">

                        <div class="feature-item">
                            <div class="feature-icon">
                                <i class="fa-solid fa-ring"></i>
                            </div>

                            <div class="feature-text">
                                <h4>Elegant Celebrations</h4>
                                <p>Every detail made special.</p>
                            </div>
                        </div>

                        <div class="feature-item">
                            <div class="feature-icon">
                                <i class="fa-solid fa-umbrella-beach"></i>
                            </div>

                            <div class="feature-text">
                                <h4>Island Wedding Experiences</h4>
                                <p>Beautiful moments by the sea.</p>
                            </div>
                        </div>

                        <div class="feature-item">
                            <div class="feature-icon">
                                <i class="fa-solid fa-heart"></i>
                            </div>

                            <div class="feature-text">
                                <h4>Personalized Planning</h4>
                                <p>Your love story, your way.</p>
                            </div>
                        </div>

                    </div>

                    <div class="hero-quote">
                        <i class="fa-solid fa-quote-left"></i>
                        <p data-login-content="login_customer_quote">
                            The beginning of forever starts with a beautiful dream.
                        </p>
                    </div>

                </div>

                <div class="hero-footer">
                    <span>
                        <i class="fa-solid fa-location-dot"></i>
                        <span data-login-content="login_customer_location">Siargao Island, Philippines</span>
                    </span>

                    <span>
                        <i class="fa-solid fa-heart"></i>
                        <span data-login-content="login_customer_footer">Made for your forever</span>
                    </span>
                </div>

            </div>

            <!-- RIGHT SIDE - FORMS -->
            <div class="form-side">

                <div class="form-card">

                    <div class="form-card-top"></div>

                    <!-- LOGIN FORM -->
                    <div class="form-container login-container active">

                        <div class="form-heading">

                            <div class="form-icon">
                                <i class="fa-solid fa-user"></i>
                            </div>

                            <p class="eyebrow">WELCOME BACK</p>

                            <h2>Login</h2>

                            <p class="form-description">
                                Sign in to continue planning your dream island celebration.
                            </p>

                        </div>

                        <div class="floating-group">
                            <i class="fa-regular fa-envelope input-icon"></i>

                            <input
                                type="email"
                                id="loginEmail"
                                name="loginEmail"
                                placeholder=" "
                                autocomplete="email"
                                required>

                            <label for="loginEmail">Email Address</label>
                            <span class="input-line"></span>
                        </div>

                        <div class="password-wrapper">

                            <div class="floating-group">
                                <i class="fa-solid fa-lock input-icon"></i>

                                <input
                                    type="password"
                                    id="loginPassword"
                                    name="loginPassword"
                                    placeholder=" "
                                    autocomplete="current-password"
                                    required>

                                <label for="loginPassword">Password</label>
                                <span class="input-line"></span>
                            </div>

                            <button
                                class="toggle-password"
                                type="button"
                                data-target="loginPassword"
                                aria-label="Show password">
                                <i class="fa-regular fa-eye"></i>
                            </button>

                        </div>

                        <div class="login-options">

                            <label class="remember-me">

                                <input
                                    type="checkbox"
                                    id="rememberMe"
                                    name="rememberMe">

                                <span class="custom-checkbox">
                                    <i class="fa-solid fa-check"></i>
                                </span>

                                <span class="remember-text">Remember Me</span>

                            </label>

                            <button
                                id="showForgotPassword"
                                class="forgot-password"
                                type="button">
                                Forgot Password?
                            </button>

                        </div>

                        <button id="loginBtn" class="auth-btn" type="button">
                            <span class="button-shine"></span>
                            <span>Login to Your Account</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </button>

                        <div class="social-divider">
                            <span></span>
                            <p>OR CONTINUE WITH</p>
                            <span></span>
                        </div>

                        <div class="social-login">

                            <button id="googleLogin" class="google-btn" type="button">
                                <i class="fa-brands fa-google"></i>
                                <span>Google</span>
                            </button>

                            <button id="facebookLogin" class="facebook-btn" type="button">
                                <i class="fa-brands fa-facebook-f"></i>
                                <span>Facebook</span>
                            </button>

                        </div>

                        <p class="switch-text">
                            Don't have an account?
                            <span id="showSignup" role="button" tabindex="0">
                                Sign Up
                            </span>
                        </p>

                    </div>

                    <!-- SIGNUP FORM -->
                    <div class="form-container signup-container">

                        <div class="form-heading">

                            <div class="form-icon">
                                <i class="fa-solid fa-user-plus"></i>
                            </div>

                            <p class="eyebrow">START YOUR JOURNEY</p>

                            <h2>Create Account</h2>

                            <p class="form-description">
                                Join <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> and begin creating your unforgettable wedding experience.
                            </p>

                        </div>

                        <div class="floating-group">
                            <i class="fa-regular fa-user input-icon"></i>

                            <input
                                type="text"
                                id="signupName"
                                name="signupName"
                                placeholder=" "
                                autocomplete="name"
                                required>

                            <label for="signupName">Full Name</label>
                            <span class="input-line"></span>
                        </div>

                        <div class="floating-group">
                            <i class="fa-regular fa-envelope input-icon"></i>

                            <input
                                type="email"
                                id="signupEmail"
                                name="signupEmail"
                                placeholder=" "
                                autocomplete="email"
                                required>

                            <label for="signupEmail">Email Address</label>
                            <span class="input-line"></span>
                        </div>

                        <div class="password-wrapper">

                            <div class="floating-group">
                                <i class="fa-solid fa-lock input-icon"></i>

                                <input
                                    type="password"
                                    id="signupPassword"
                                    name="signupPassword"
                                    placeholder=" "
                                    autocomplete="new-password"
                                    required>

                                <label for="signupPassword">Password</label>
                                <span class="input-line"></span>
                            </div>

                            <button
                                class="toggle-password"
                                type="button"
                                data-target="signupPassword"
                                aria-label="Show password">
                                <i class="fa-regular fa-eye"></i>
                            </button>

                        </div>

                        <div class="password-wrapper">

                            <div class="floating-group">
                                <i class="fa-solid fa-lock input-icon"></i>

                                <input
                                    type="password"
                                    id="signupConfirmPassword"
                                    name="signupConfirmPassword"
                                    placeholder=" "
                                    autocomplete="new-password"
                                    required>

                                <label for="signupConfirmPassword">
                                    Confirm Password
                                </label>

                                <span class="input-line"></span>
                            </div>

                            <button
                                class="toggle-password"
                                type="button"
                                data-target="signupConfirmPassword"
                                aria-label="Show password">
                                <i class="fa-regular fa-eye"></i>
                            </button>

                        </div>

                        <button id="signupBtn" class="auth-btn" type="button">
                            <span class="button-shine"></span>
                            <span>Create My Account</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </button>

                        <div class="social-divider">
                            <span></span>
                            <p>OR SIGN UP WITH</p>
                            <span></span>
                        </div>

                        <div class="social-login">

                            <button
                                id="googleLoginSignup"
                                class="google-btn"
                                type="button">
                                <i class="fa-brands fa-google"></i>
                                <span>Google</span>
                            </button>

                            <button
                                id="facebookLoginSignup"
                                class="facebook-btn"
                                type="button">
                                <i class="fa-brands fa-facebook-f"></i>
                                <span>Facebook</span>
                            </button>

                        </div>

                        <p class="switch-text">
                            Already have an account?
                            <span id="showLogin" role="button" tabindex="0">
                                Login
                            </span>
                        </p>

                    </div>

                    <!-- FORGOT PASSWORD FORM -->
                    <div
                        class="form-container forgot-password-container"
                        id="forgotPasswordContainer">

                        <div class="form-heading">

                            <div class="form-icon">
                                <i class="fa-solid fa-key"></i>
                            </div>

                            <p class="eyebrow">ACCOUNT RECOVERY</p>

                            <h2>Forgot Password?</h2>

                            <p class="form-description">
                                Don't worry! It happens. Enter your registered email address
                                and we'll help you reset your password.
                            </p>

                        </div>

                        <div class="floating-group">
                            <i class="fa-regular fa-envelope input-icon"></i>

                            <input
                                type="email"
                                id="resetEmail"
                                name="resetEmail"
                                placeholder=" "
                                autocomplete="email"
                                required>

                            <label for="resetEmail">
                                Registered Email Address
                            </label>

                            <span class="input-line"></span>
                        </div>

                        <button
                            id="resetPasswordBtn"
                            class="auth-btn"
                            type="button">
                            <span class="button-shine"></span>
                            <span>Send Reset Link</span>
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>

                        <p class="switch-text recovery-switch">
                            Remembered your password?
                            <span id="backToLogin" role="button" tabindex="0">
                                Back to Login
                            </span>
                        </p>

                    </div>

                </div>

                <div class="form-footer">
                    <p>
                        <i class="fa-solid fa-shield-halved"></i>
                        Your account information is protected.
                    </p>
                </div>

            </div>

        </section>

    </main>

    <!-- JQUERY -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- BOOTSTRAP -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- LOGIN SYSTEM -->
    <script src="../js/Login.js?v=20261215-login-content-settings"></script>

    <!-- FRONTEND POLISH -->
</body>

</html>
