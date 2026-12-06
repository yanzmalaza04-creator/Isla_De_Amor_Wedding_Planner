<?php
/**
 * =========================================================
 * ISLA DE AMOR — AUTHENTICATION API
 * =========================================================
 * File: api/auth.php
 *
 * Features:
 * - Customer Login
 * - Admin Login
 * - Customer Signup
 * - Logout
 * - CSRF Protection
 * - PHP Session Authentication
 * - Centralized PDO Connection
 * =========================================================
 */

require_once __DIR__ . '/../config/session.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/login_limits.php';

/**
 * ---------------------------------------------------------
 * JSON RESPONSE
 * ---------------------------------------------------------
 */
function authResponse(int $status, array $data): never
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

/**
 * ---------------------------------------------------------
 * PROJECT ROOT REDIRECT
 * ---------------------------------------------------------
 */
function authRedirectPath(string $page): string
{
    $base = str_replace(
        '\\',
        '/',
        dirname(
            dirname($_SERVER['SCRIPT_NAME'] ?? '/api/auth.php')
        )
    );

    $base = rtrim($base, '/');

    return $base . '/' . ltrim($page, '/');
}

/**
 * ---------------------------------------------------------
 * SUCCESS RESPONSE
 * ---------------------------------------------------------
 */
function authSuccess(
    int $status,
    string $message,
    array $user,
    string $redirect
): never {
    authResponse($status, [
        'success' => true,
        'ok' => true,
        'message' => $message,
        'redirect' => $redirect,
        'user' => $user,
    ]);
}

/**
 * ---------------------------------------------------------
 * CSRF VALIDATION
 * ---------------------------------------------------------
 */
function authValidateCsrf(array $input): void
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    $requestToken =
        $_SERVER['HTTP_X_CSRF_TOKEN']
        ?? $input['csrf_token']
        ?? '';

    if (
        !is_string($sessionToken) ||
        $sessionToken === '' ||
        !is_string($requestToken) ||
        $requestToken === '' ||
        !hash_equals($sessionToken, $requestToken)
    ) {
        authResponse(419, [
            'success' => false,
            'ok' => false,
            'message' => 'Your session has expired. Please refresh the page and try again.',
        ]);
    }
}

/**
 * ---------------------------------------------------------
 * READ REQUEST DATA
 * ---------------------------------------------------------
 */
$rawInput = file_get_contents('php://input');
$jsonInput = json_decode($rawInput ?: '', true);

$input = is_array($jsonInput)
    ? $jsonInput
    : $_POST;

$action = strtolower(
    trim((string) ($input['action'] ?? ''))
);

// Backward compatibility for older JavaScript files.
if ($action === 'register') {
    $action = 'signup';
}

/**
 * ---------------------------------------------------------
 * AUTHENTICATION PROCESS
 * ---------------------------------------------------------
 */
try {

    $pdo = app_db();

    // =====================================================
    // LOGOUT
    // =====================================================

    if ($action === 'logout') {

        authValidateCsrf($input);

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {

            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]
            );
        }

        session_destroy();

        authResponse(200, [
    'success' => true,
    'ok' => true,
    'message' => 'You have successfully logged out.',
    'redirect' => authRedirectPath('index.php'),
]);
    }

    // =====================================================
    // LOGIN
    // =====================================================

    if ($action === 'login') {

        authValidateCsrf($input);

        $email = strtolower(
            trim((string) ($input['email'] ?? ''))
        );

        $password = (string) ($input['password'] ?? '');

        if (
            $email === '' ||
            $password === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            authResponse(400, [
                'success' => false,
                'ok' => false,
                'message' => 'Please enter a valid email and password.',
            ]);
        }

        $loginIp = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (!loginAttemptAllowed($pdo, 'customer', $email, $loginIp)) {
            authResponse(429, ['success' => false, 'ok' => false, 'message' => 'Too many login attempts. Please wait up to 15 minutes and try again.']);
        }

        // Customer login is intentionally restricted to the users table.
        // Administrator sign-in is handled by ADMIN/pages/Admin_Login.php.

        // -------------------------------------------------
        // CHECK CUSTOMER ACCOUNT
        // -------------------------------------------------

        $userStmt = $pdo->prepare(
            'SELECT
                id,
                full_name,
                email,
                password_hash,
                status,
                COALESCE((SELECT version FROM password_reset_versions WHERE user_id=users.id),0) AS reset_version
             FROM users
             WHERE email = ?
             LIMIT 1'
        );

        $userStmt->execute([$email]);

        $user = $userStmt->fetch(PDO::FETCH_ASSOC);

        if (
            !$user ||
            !password_verify(
                $password,
                $user['password_hash']
            )
        ) {
            authResponse(401, [
                'success' => false,
                'ok' => false,
                'message' => 'Invalid email or password.',
            ]);
        }

        if (!customer_can_access($user['status'])) {
            authResponse(403, [
                'success' => false,
                'ok' => false,
                'message' => 'Your account is inactive or blocked. Please contact support.',
            ]);
        }

        if (
            password_needs_rehash(
                $user['password_hash'],
                PASSWORD_DEFAULT
            )
        ) {
            $updatePassword = $pdo->prepare(
                'UPDATE users
                 SET password_hash = ?
                 WHERE id = ? AND BINARY password_hash = BINARY ?'
            );

            $updatePassword->execute([
                password_hash($password, PASSWORD_DEFAULT),
                $user['id'],
                $user['password_hash'],
            ]);
            if ($updatePassword->rowCount() !== 1) {
                authResponse(401, ['success' => false, 'ok' => false, 'message' => 'Please sign in again.']);
            }
        }

        loginAttemptSucceeded($pdo, 'customer', $email, $loginIp);
        session_regenerate_id(true);

        unset($_SESSION['admin']);

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['password_reset_version'] = (int)$user['reset_version'];

        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'is_admin' => false,
            'role' => 'customer',
        ];

        $userData = [
            'id' => (int) $user['id'],
            'name' => $user['full_name'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'role' => 'customer',
            'is_admin' => false,
        ];

        authSuccess(
            200,
            'Welcome back, ' . $user['full_name'] . '!',
            $userData,
            authRedirectPath('pages/Home_page.php')
        );
    }

    // =====================================================
    // SIGNUP
    // =====================================================

    if ($action === 'signup') {

        authValidateCsrf($input);

        // Accept both name and full_name.
        $fullName = trim(
            (string) (
                $input['name']
                ?? $input['full_name']
                ?? ''
            )
        );

        $email = strtolower(
            trim((string) ($input['email'] ?? ''))
        );

        $password = (string) ($input['password'] ?? '');

        $nameLength = function_exists('mb_strlen')
            ? mb_strlen($fullName)
            : strlen($fullName);

        if (
            $nameLength < 2 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($password) < 8
        ) {
            authResponse(400, [
                'success' => false,
                'ok' => false,
                'message' => 'Please provide a valid name, email, and password with at least 8 characters.',
            ]);
        }

        if (!loginAttemptAllowed($pdo, 'signup', $email, $_SERVER['REMOTE_ADDR'] ?? '')) {
            authResponse(429, ['success' => false, 'ok' => false, 'message' => 'Too many registrations. Please try again in 15 minutes.']);
        }

        // Prevent customer registration with an admin email.
        $adminCheck = $pdo->prepare(
            'SELECT id
             FROM admin_users
             WHERE email = ?
             LIMIT 1'
        );

        $adminCheck->execute([$email]);

        if ($adminCheck->fetch()) {
            authResponse(409, [
                'success' => false,
                'ok' => false,
                'message' => 'This email is already assigned to an administrator account.',
            ]);
        }

        // Check duplicate customer email.
        $duplicate = $pdo->prepare(
            'SELECT id
             FROM users
             WHERE email = ?
             LIMIT 1'
        );

        $duplicate->execute([$email]);

        if ($duplicate->fetch()) {
            authResponse(409, [
                'success' => false,
                'ok' => false,
                'message' => 'This email is already registered. Please log in instead.',
            ]);
        }

        // Create customer account.
        try {

            $pdo->beginTransaction();

            $insert = $pdo->prepare(
                "INSERT INTO users
                    (full_name, email, password_hash, status)
                 VALUES
                    (?, ?, ?, 'active')"
            );

            $insert->execute([
                $fullName,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
            ]);

            $userId = (int) $pdo->lastInsertId();

            $pdo->commit();

        } catch (Throwable $error) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $error;
        }

        // Automatically log in new customer.
        session_regenerate_id(true);

        unset($_SESSION['admin']);

        $_SESSION['user_id'] = $userId;
        $_SESSION['password_reset_version'] = 0;

        $_SESSION['user'] = [
            'id' => $userId,
            'full_name' => $fullName,
            'email' => $email,
            'is_admin' => false,
            'role' => 'customer',
        ];

        $userData = [
            'id' => $userId,
            'name' => $fullName,
            'full_name' => $fullName,
            'email' => $email,
            'role' => 'customer',
            'is_admin' => false,
        ];

        authSuccess(
            201,
            'Welcome to Isla De Amor, ' . $fullName . '!',
            $userData,
            authRedirectPath('pages/Home_page.php')
        );
    }

    // =====================================================
    // UNKNOWN ACTION
    // =====================================================

    authResponse(400, [
        'success' => false,
        'ok' => false,
        'message' => 'Invalid or unsupported authentication action.',
    ]);

} catch (LoginLimitSetupException $error) {
    error_log('Login security setup is incomplete.');
    authResponse(503, ['success' => false, 'ok' => false, 'message' => 'Login is temporarily unavailable. Please contact the administrator.']);
} catch (Throwable $error) {

    error_log(
        'Isla De Amor Authentication Error: '
        . $error->getMessage()
    );

    authResponse(500, [
        'success' => false,
        'ok' => false,
        'message' => 'A server error occurred. Please try again later.',
    ]);
}
