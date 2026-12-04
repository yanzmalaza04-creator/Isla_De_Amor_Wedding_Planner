<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/admin.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once __DIR__ . '/payment_accounting.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function pay_out(int $code, array $data): never { http_response_code($code); echo json_encode($data); exit; }
$admin = admin_current_user();
if (!$admin || !admin_is_authorized()) pay_out(401, ['success' => false, 'message' => 'Administrator access required.']);
try {
$pdo = app_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'GET') {
    $where = []; $params = [];
    $q = trim((string)($_GET['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(b.booking_code LIKE :q1 OR b.client_name LIKE :q2 OR b.client_email LIKE :q3 OR p.reference_code LIKE :q4)';
        $params = ['q1' => '%' . $q . '%', 'q2' => '%' . $q . '%', 'q3' => '%' . $q . '%', 'q4' => '%' . $q . '%'];
    }
    $status = strtolower(trim((string)($_GET['status'] ?? '')));
    if (in_array($status, ['pending','paid','partially_paid','failed','refunded','cancelled'], true)) { $where[] = 'p.status=:status'; $params['status'] = $status; }
    $from = (string)($_GET['from'] ?? '');
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $where[] = 'DATE(p.created_at)>=:from'; $params['from'] = $from; }
    $to = (string)($_GET['to'] ?? '');
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) { $where[] = 'DATE(p.created_at)<=:to'; $params['to'] = $to; }
    $verified = paymentVerifiedSql('pp'); $unknown = paymentUnknownSql('pp');
    $sql = "SELECT p.*, CASE WHEN p.status='paid' THEN p.amount WHEN p.status='partially_paid' THEN p.received_amount ELSE NULL END AS verified_record_amount, b.booking_code, b.client_name, b.client_email, b.package_name, b.total_amount AS booking_total,
                   COALESCE(t.verified_total, 0) AS verified_total, COALESCE(t.unknown_count, 0) AS unknown_count,
                   CASE WHEN COALESCE(t.unknown_count, 0) > 0 THEN NULL ELSE GREATEST(b.total_amount - COALESCE(t.verified_total, 0), 0) END AS balance,
                   GREATEST(COALESCE(t.verified_total, 0) - b.total_amount, 0) AS overpayment
            FROM payments p INNER JOIN bookings b ON b.id=p.booking_id
            LEFT JOIN (SELECT pp.booking_id, SUM($verified) AS verified_total, SUM($unknown) AS unknown_count FROM payments pp GROUP BY pp.booking_id) t ON t.booking_id=b.id";
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY p.created_at DESC LIMIT 500';
    $st = $pdo->prepare($sql); $st->execute($params); $rows = $st->fetchAll();
    $verified = paymentVerifiedSql('p'); $unknown = paymentUnknownSql('p');
    $stats = $pdo->query("SELECT COUNT(*) total_payments, COALESCE(SUM(status='pending'),0) pending, COALESCE(SUM(status='paid'),0) paid, COALESCE(SUM(status='partially_paid'),0) partially_paid, COALESCE(SUM(status='cancelled'),0) cancelled, COALESCE(SUM(status='failed'),0) failed, COALESCE(SUM(status='refunded'),0) refunded, COALESCE(SUM($verified),0) revenue, COALESCE(SUM($unknown),0) unknown_count FROM payments p")->fetch();
    pay_out(200, ['success' => true, 'payments' => $rows, 'stats' => $stats]);
}
if ($method !== 'POST') pay_out(405, ['success'=>false, 'message'=>'Method not allowed.']);
$body = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
$token = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $body['csrf_token'] ?? '');
if (!hash_equals(admin_csrf_token(), $token)) pay_out(419, ['success'=>false, 'message'=>'Session expired. Refresh and retry.']);
$action = (string)($body['action'] ?? '');
if ($action === 'create') {
    $booking = (int)($body['booking_id'] ?? 0);
    $cents = paymentCentavos($body['amount'] ?? '');
    $paymentMethod = substr(trim((string)($body['payment_method'] ?? 'Manual')), 0, 80);
    $notes = substr(trim((string)($body['notes'] ?? '')), 0, 2000);
    if ($booking < 1 || $cents === null || $cents <= 0) pay_out(422, ['success'=>false, 'message'=>'Choose a booking and enter a valid amount (up to two decimal places).']);
    $check = $pdo->prepare('SELECT id FROM bookings WHERE id=?'); $check->execute([$booking]);
    if (!$check->fetchColumn()) pay_out(404, ['success'=>false, 'message'=>'Booking not found.']);
    $ref = 'IDA-PAY-' . strtoupper(bin2hex(random_bytes(5)));
    $st = $pdo->prepare("INSERT INTO payments(booking_id,amount,payment_method,reference_code,status,notes) VALUES(?,?,?,?, 'pending',?)");
    $st->execute([$booking, paymentAmountFromCentavos($cents), $paymentMethod, $ref, $notes]);
    pay_out(201, ['success'=>true, 'message'=>'Pending payment record created. It is not marked paid until verified.', 'reference'=>$ref]);
}
if ($action === 'status') {
    $id = (int)($body['id'] ?? 0);
    $status = strtolower((string)($body['status'] ?? ''));
    if (!in_array($status, ['pending','paid','partially_paid','failed','refunded','cancelled'], true)) pay_out(422, ['success'=>false, 'message'=>'Invalid payment status.']);
    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT amount FROM payments WHERE id=? FOR UPDATE'); $st->execute([$id]);
    $amount = $st->fetchColumn();
    if ($amount === false) { $pdo->rollBack(); pay_out(404, ['success'=>false, 'message'=>'Payment not found.']); }
    $received = null;
    if ($status === 'partially_paid') {
        $cents = paymentCentavos($body['received_amount'] ?? '');
        $amountCents = paymentCentavos($amount);
        if ($cents === null || $cents <= 0 || $amountCents === null || $cents >= $amountCents) {
            $pdo->rollBack();
            pay_out(422, ['success'=>false, 'message'=>'Enter the verified amount received, greater than zero and less than this payment amount.']);
        }
        $received = paymentAmountFromCentavos($cents);
    }
    if ($status === 'paid') $received = (string)$amount;
    $st = $pdo->prepare("UPDATE payments SET status=?, received_amount=CASE WHEN ? IN ('paid','partially_paid') THEN ? ELSE received_amount END, paid_at=CASE WHEN ? IN ('paid','partially_paid') THEN COALESCE(paid_at,NOW()) WHEN ?='refunded' THEN paid_at ELSE NULL END WHERE id=?");
    $st->execute([$status, $status, $received, $status, $status, $id]);
    $pdo->commit();
    pay_out(200, ['success'=>true, 'message'=>'Payment status updated.']);
}
pay_out(400, ['success'=>false, 'message'=>'Unknown action.']);
} catch (Throwable $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    error_log('Admin payments: ' . $error->getMessage());
    $missingColumn = $error instanceof PDOException && (int)($error->errorInfo[1] ?? 0) === 1054;
    pay_out(503, ['success'=>false, 'message'=>$missingColumn
        ? 'Payment balances require the database payment migration. Ask the administrator to update the database.'
        : 'Payment records are temporarily unavailable. Please try again.']);
}
