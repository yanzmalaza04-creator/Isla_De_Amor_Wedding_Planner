<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

$adminSessionCookie = SESSION_NAME . '_ADMIN';
$isAdminSession = isset($_COOKIE[$adminSessionCookie]);
$isAuthorizedAdmin = false;
$customerId = null;

if ($isAdminSession) {
    require_once dirname(__DIR__) . '/config/admin.php';
    $admin = admin_current_user();
    $isAuthorizedAdmin = $admin !== null && admin_is_authorized();
    if (!$isAuthorizedAdmin) {
        http_response_code(403);
        exit('Administrator access required.');
    }
} else {
    require_once dirname(__DIR__) . '/config/session.php';
    $sessionUserId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? $_SESSION['id'] ?? null;
    $validatedUserId = filter_var(
        $sessionUserId,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    if ($validatedUserId === false || $validatedUserId === null) {
        http_response_code(401);
        exit('Sign in to view this receipt.');
    }
    $customerId = (int)$validatedUserId;
}

$paymentId = filter_var(
    $_GET['payment_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
if ($paymentId === false || $paymentId === null) {
    http_response_code(404);
    exit('Receipt not found.');
}

require_once __DIR__ . '/database.php';
try {
    $pdo = app_db();
    $columns = $pdo->query('SHOW COLUMNS FROM payments')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('receipt_path', $columns, true)) {
        http_response_code(404);
        exit('Receipt not found.');
    }
    $statement = $pdo->prepare(
        'SELECT p.receipt_path, b.user_id
         FROM payments p
         INNER JOIN bookings b ON b.id = p.booking_id
         WHERE p.id = :payment_id
         LIMIT 1'
    );
    $statement->execute(['payment_id' => $paymentId]);
    $payment = $statement->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $error) {
    error_log('Unable to look up payment receipt: ' . $error->getMessage());
    http_response_code(503);
    exit('Receipt service is temporarily unavailable.');
}

if (!$payment || (!$isAuthorizedAdmin && (int)($payment['user_id'] ?? 0) !== $customerId)) {
    http_response_code(404);
    exit('Receipt not found.');
}

$relativePath = (string)($payment['receipt_path'] ?? '');
if (!preg_match(
    '~\Auploads/payments/receipt_[0-9]{8}_[0-9]{6}_[a-f0-9]{12}\.(?:jpg|png|webp)\z~i',
    $relativePath
)) {
    http_response_code(404);
    exit('Receipt not found.');
}

$receiptDirectory = realpath(dirname(__DIR__) . '/uploads/payments');
$receiptPath = realpath(dirname(__DIR__) . '/' . $relativePath);
if (
    $receiptDirectory === false ||
    $receiptPath === false ||
    !str_starts_with($receiptPath, $receiptDirectory . DIRECTORY_SEPARATOR) ||
    !is_file($receiptPath)
) {
    http_response_code(404);
    exit('Receipt not found.');
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($receiptPath);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
    http_response_code(404);
    exit('Receipt not found.');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string)filesize($receiptPath));
header('Content-Disposition: inline; filename="' . basename($receiptPath) . '"');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
readfile($receiptPath);
