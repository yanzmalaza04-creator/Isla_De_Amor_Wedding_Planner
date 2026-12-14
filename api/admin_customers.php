<?php

declare(strict_types=1);

/* ============================================================
   ISLA DE AMOR â€” ADMIN CUSTOMERS API
   File: api/admin_customers.php

   GET  ?list=1      -> all customer users with booking counts
   POST action=update_status -> set user status (active/vip/inactive)
   POST action=create   -> create a new customer user
   POST action=delete   -> mark a user inactive
 ============================================================ */

require_once dirname(__DIR__) . '/config/admin.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/database.php';

function acJson(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function acAdmin(): ?array
{
    $admin = $_SESSION['admin'] ?? null;
    if (!is_array($admin) || empty($admin['id'])) {
        return null;
    }
    $role = strtolower((string)($admin['role'] ?? ''));
    if (!in_array($role, ['owner', 'admin'], true)) {
        return null;
    }
    return $admin;
}

$admin = acAdmin();

if ($admin === null) {
    acJson(401, [
        'success' => false,
        'message' => 'Administrator authentication required.',
    ]);
}

try {
    $pdo = islaDatabase();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt = $pdo->query(
            "SELECT u.id, u.full_name, u.email, u.phone, u.profile_image, u.status, u.created_at,
                    COUNT(b.id) AS booking_count
             FROM users u
             LEFT JOIN bookings b ON b.user_id = u.id
             GROUP BY u.id, u.full_name, u.email, u.phone, u.status, u.created_at
             ORDER BY u.created_at DESC, u.id DESC"
        );

        $customers = [];
        foreach ($stmt->fetchAll() as $row) {
            $customers[] = [
                'id'            => (int)$row['id'],
                'name'          => (string)$row['full_name'],
                'email'         => (string)$row['email'],
                'phone'         => (string)($row['phone'] ?? ''),
                'profileImage'  => !empty($row['profile_image']) ? BASE_URL . ltrim((string)$row['profile_image'], '/') : '',
                'status'        => (string)($row['status'] ?? 'active'),
                'bookingCount'  => (int)$row['booking_count'],
                'createdAt'     => (string)$row['created_at'],
            ];
        }

        acJson(200, [
            'success'    => true,
            'message'    => 'Customers loaded.',
            'customers'  => $customers,
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    }

    /* ---- POST ---- */
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $requestToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    if (
        !is_string($sessionToken) || $sessionToken === ''
        || !is_string($requestToken) || $requestToken === ''
        || !hash_equals($sessionToken, $requestToken)
    ) {
        acJson(419, [
            'success' => false,
            'message' => 'Your session has expired. Please refresh the page and try again.',
        ]);
    }

    $action = (string)($_POST['action'] ?? '');
    $userId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($action === 'update_status') {
        if ($userId === false || $userId === null) {
            acJson(422, ['success' => false, 'message' => 'A valid customer is required.']);
        }

        $status = strtolower(trim((string)($_POST['status'] ?? '')));
        if (!in_array($status, ['active', 'vip', 'inactive'], true)) {
            acJson(422, ['success' => false, 'message' => 'That status is not valid.']);
        }

        $exists = $pdo->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
        $exists->execute(['id' => (int)$userId]);
        if (!$exists->fetchColumn()) {
            acJson(404, ['success' => false, 'message' => 'That customer no longer exists.']);
        }

        $update = $pdo->prepare("UPDATE users SET status = :status WHERE id = :id");
        $update->execute(['status' => $status, 'id' => (int)$userId]);

        acJson(200, [
            'success' => true,
            'message' => 'Customer status updated to ' . ucfirst($status) . '.',
            'data'    => ['id' => (int)$userId, 'status' => ucfirst($status)],
        ]);
    }


    if ($action === 'update_customer') {
        if ($userId === false || $userId === null) {
            acJson(422, ['success' => false, 'message' => 'A valid customer is required.']);
        }

        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $status = strtolower(trim((string)($_POST['status'] ?? 'active')));

        if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            acJson(422, ['success' => false, 'message' => 'Please enter a valid name and email.']);
        }
        if (!in_array($status, ['active', 'vip', 'inactive'], true)) {
            acJson(422, ['success' => false, 'message' => 'That status is not valid.']);
        }

        $customer = $pdo->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
        $customer->execute(['id' => (int)$userId]);
        if (!$customer->fetchColumn()) {
            acJson(404, ['success' => false, 'message' => 'That customer no longer exists.']);
        }

        $exists = $pdo->prepare('SELECT id FROM users WHERE email = :email AND id <> :id LIMIT 1');
        $exists->execute(['email' => $email, 'id' => (int)$userId]);
        if ($exists->fetchColumn()) {
            acJson(422, ['success' => false, 'message' => 'Another customer already uses this email address.']);
        }

        $update = $pdo->prepare('UPDATE users SET full_name = :name, email = :email, phone = :phone, status = :status WHERE id = :id');
        $update->execute([
            'name' => $name,
            'email' => $email,
            'phone' => $phone !== '' ? $phone : null,
            'status' => $status,
            'id' => (int)$userId,
        ]);

        acJson(200, [
            'success' => true,
            'message' => 'Customer details updated successfully.',
            'data' => ['id' => (int)$userId, 'name' => $name, 'email' => $email, 'phone' => $phone, 'status' => ucfirst($status)],
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    }

    if ($action === 'create') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $status = strtolower(trim((string)($_POST['status'] ?? 'active')));

        if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            acJson(422, ['success' => false, 'message' => 'Please enter a valid name and email.']);
        }

        if (!in_array($status, ['active', 'vip', 'inactive'], true)) {
            $status = 'active';
        }

        $exists = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $exists->execute(['email' => $email]);
        if ($exists->fetchColumn()) {
            acJson(422, ['success' => false, 'message' => 'A customer with this email already exists.']);
        }

        $passwordHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);

        $insert = $pdo->prepare(
            "INSERT INTO users (full_name, email, phone, status, password_hash, created_at)
             VALUES (:name, :email, :phone, :status, :password_hash, NOW())"
        );
        $insert->execute([
            'name'     => $name,
            'email'    => $email,
            'phone'    => $phone !== '' ? $phone : null,
            'status'   => $status,
            'password_hash' => $passwordHash,
        ]);

        $newId = (int)$pdo->lastInsertId();

        acJson(200, [
            'success' => true,
            'message' => 'Customer created. They must use Forgot Password to set a password before logging in.',
            'data'    => [
                'id'      => $newId,
                'name'    => $name,
                'email'   => $email,
                'phone'   => $phone,
                'status'  => ucfirst($status),
            ],
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    }

    if ($action === 'delete') {
        if ($userId === false || $userId === null) {
            acJson(422, ['success' => false, 'message' => 'A valid customer is required.']);
        }

        $exists = $pdo->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
        $exists->execute(['id' => (int)$userId]);
        if (!$exists->fetchColumn()) {
            acJson(404, ['success' => false, 'message' => 'That customer no longer exists.']);
        }

        $update = $pdo->prepare("UPDATE users SET status = 'inactive' WHERE id = :id");
        $update->execute(['id' => (int)$userId]);

        acJson(200, [
            'success' => true,
            'message' => 'Customer marked as inactive.',
        ]);
    }

    acJson(400, ['success' => false, 'message' => 'Unknown action.']);
} catch (Throwable $error) {
    error_log('Isla De Amor admin customers error: ' . $error->getMessage());
    acJson(503, [
        'success' => false,
        'message' => 'The customer request could not be completed. Please try again.',
    ]);
}
