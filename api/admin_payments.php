<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/admin.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once __DIR__ . '/payment_accounting.php';
require_once __DIR__ . '/booking_email.php';
require_once __DIR__ . '/booking_completion.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function pay_out(int $code, array $data): never { http_response_code($code); echo json_encode($data); exit; }
$admin = admin_current_user();
if (!$admin || !admin_is_authorized()) pay_out(401, ['success' => false, 'message' => 'Administrator access required.']);
try {
$pdo = app_db();
bookingCompletePastDuePaid($pdo);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'GET') {
    $refundsAvailable = paymentRefundsAvailable($pdo);
    $where = []; $params = [];
    $q = trim((string)($_GET['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(b.booking_code LIKE :q1 OR b.client_name LIKE :q2 OR b.client_email LIKE :q3 OR p.reference_code LIKE :q4)';
        $params = ['q1' => '%' . $q . '%', 'q2' => '%' . $q . '%', 'q3' => '%' . $q . '%', 'q4' => '%' . $q . '%'];
    }
    $status = strtolower(trim((string)($_GET['status'] ?? '')));
    if ($status === 'refunded' && $refundsAvailable) {
        $where[] = "(p.status='refunded' OR " . paymentRefundTotalSql('p') . ' > 0)';
    } elseif (in_array($status, ['pending','paid','partially_paid','failed','refunded','cancelled'], true)) {
        $where[] = 'p.status=:status'; $params['status'] = $status;
    }
    $from = (string)($_GET['from'] ?? '');
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $where[] = 'DATE(p.created_at)>=:from'; $params['from'] = $from; }
    $to = (string)($_GET['to'] ?? '');
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) { $where[] = 'DATE(p.created_at)<=:to'; $params['to'] = $to; }
    $verified = paymentVerifiedSql('pp', $refundsAvailable); $unknown = paymentUnknownSql('pp');
    $refundTotal = $refundsAvailable ? paymentRefundTotalSql('p') : 'NULL';
    $recordedRefund = $refundsAvailable ? "CASE WHEN p.status='refunded' AND $refundTotal=0 THEN NULL ELSE $refundTotal END" : 'NULL';
    $recordReceived = $refundsAvailable
        ? "CASE WHEN p.status='paid' THEN p.amount WHEN p.status='partially_paid' THEN p.received_amount WHEN p.status='refunded' AND $refundTotal>0 THEN p.received_amount ELSE NULL END"
        : "CASE WHEN p.status='paid' THEN p.amount WHEN p.status='partially_paid' THEN p.received_amount ELSE NULL END";
    $receiptCol = "NULL AS receipt_path,";
    $receiptRequirementEnforced = false;
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM payments")->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('receipt_path', $cols, true)) {
            $receiptCol = 'p.receipt_path,';
            $receiptRequirementEnforced = true;
        }
    } catch (Throwable $e) {
        $receiptCol = "NULL AS receipt_path,";
    }
    $sql = "SELECT p.*, $receiptCol $recordReceived AS verified_record_amount, $recordedRefund AS refunded_amount, b.booking_code, b.client_name, b.client_email, b.package_name, b.status AS booking_status, b.total_amount AS booking_total,
                   COALESCE(t.verified_total, 0) AS verified_total, COALESCE(t.unknown_count, 0) AS unknown_count,
                   CASE WHEN b.status IN ('cancelled','rejected') OR COALESCE(t.unknown_count, 0) > 0 THEN NULL ELSE GREATEST(b.total_amount - COALESCE(t.verified_total, 0), 0) END AS balance,
                   GREATEST(COALESCE(t.verified_total, 0) - b.total_amount, 0) AS overpayment
            FROM payments p INNER JOIN bookings b ON b.id=p.booking_id
            LEFT JOIN (SELECT pp.booking_id, SUM($verified) AS verified_total, SUM($unknown) AS unknown_count FROM payments pp GROUP BY pp.booking_id) t ON t.booking_id=b.id";
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY p.created_at DESC LIMIT 500';
    $st = $pdo->prepare($sql); $st->execute($params); $rows = $st->fetchAll();
    if ($refundsAvailable && $rows) {
        $ids = array_map(static fn($row) => (int)$row['id'], $rows);
        $history = $pdo->prepare("SELECT r.payment_id, r.amount, r.reference, r.created_at, COALESCE(NULLIF(a.full_name,''), CONCAT('Account #', r.created_by_id)) AS recorded_by FROM payment_refunds r LEFT JOIN admin_users a ON a.id=r.created_by_id WHERE r.payment_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY r.id');
        $history->execute($ids);
        $byPayment = [];
        foreach ($history->fetchAll(PDO::FETCH_ASSOC) as $entry) $byPayment[(int)$entry['payment_id']][] = $entry;
        foreach ($rows as &$row) $row['refunds'] = $byPayment[(int)$row['id']] ?? [];
        unset($row);
    }
    $verified = paymentVerifiedSql('p', $refundsAvailable); $unknown = paymentUnknownSql('p');
    $stats = $pdo->query("SELECT COUNT(*) total_payments, COALESCE(SUM(status='pending'),0) pending, COALESCE(SUM(status='paid'),0) paid, COALESCE(SUM(status='partially_paid'),0) partially_paid, COALESCE(SUM(status='cancelled'),0) cancelled, COALESCE(SUM(status='failed'),0) failed, COALESCE(SUM(status='refunded'),0) refunded, COALESCE(SUM($verified),0) revenue, COALESCE(SUM($unknown),0) unknown_count FROM payments p")->fetch();
    pay_out(200, [
        'success' => true,
        'payments' => $rows,
        'stats' => $stats,
        'refund_tracking_available' => $refundsAvailable,
        'receipt_requirement_enforced' => $receiptRequirementEnforced,
    ]);
}
if ($method !== 'POST') pay_out(405, ['success'=>false, 'message'=>'Method not allowed.']);
$body = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $body['csrf_token'] ?? '';
if (!is_string($token) || !hash_equals(admin_csrf_token(), $token)) pay_out(419, ['success'=>false, 'message'=>'Session expired. Refresh and retry.']);
$action = $body['action'] ?? '';
if (!is_string($action)) pay_out(400, ['success'=>false, 'message'=>'Invalid action.']);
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
    $idInput = $body['id'] ?? null;
    $id = is_int($idInput) || is_string($idInput) ? filter_var($idInput, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) : false;
    $status = $body['status'] ?? '';
    if (!$id || !is_string($status)) pay_out(422, ['success'=>false, 'message'=>'Invalid payment or status.']);
    $status = strtolower($status);
    if (in_array($status, ['paid','partially_paid'], true)) {
        $cols = $pdo->query("SHOW COLUMNS FROM payments")->fetchAll(PDO::FETCH_COLUMN);
        $hasReceipt = in_array('receipt_path', $cols, true);
        $sel = $hasReceipt ? 'booking_id, payment_method, receipt_path, notes' : 'booking_id, payment_method, notes';
        $st = $pdo->prepare("SELECT $sel FROM payments WHERE id=?");
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) pay_out(404, ['success'=>false, 'message'=>'Payment not found.']);
        $method = (string)($row['payment_method'] ?? '');
        $notes = (string)($row['notes'] ?? '');
        $isCustomerSubmitted = stripos($notes, 'customer booking payment') !== false
            || stripos($notes, 'customer submitted') !== false
            || stripos($notes, 'awaiting admin verification') !== false;
        $needsReceipt = $isCustomerSubmitted && in_array($method, ['GCash', 'Bank Transfer'], true);
        $hasReceiptValue = $hasReceipt && trim((string)($row['receipt_path'] ?? '')) !== '';
        // Require receipt for customer-submitted GCash/Bank payments when receipt storage exists.
        // Admin-recorded/manual payments are not blocked by this customer receipt rule.
        if ($needsReceipt && (!$hasReceipt || !$hasReceiptValue)) {
            pay_out(422, ['success'=>false, 'message'=>'A GCash/bank receipt screenshot and the payment-receipt database migration are required before verifying this customer payment.']);
        }
    }
    paymentChangeStatus($pdo, $id, $status, $body['received_amount'] ?? null);
    bookingCompletePastDuePaid($pdo);
    $emailStatus = null;
    if (in_array($status, ['paid', 'partially_paid'], true)) {
        try {
            $jobId = queuePaymentVerifiedEmail($pdo, (int)$id);
            $emailStatus = deliverBookingEmail($pdo, $jobId);
        } catch (BookingEmailSetupException $error) {
            error_log('Payment status updated, but email setup is incomplete.');
            $emailStatus = 'not_configured';
        } catch (Throwable $error) {
            error_log('Payment status updated, but its customer email could not be queued.');
            $emailStatus = 'failed';
        }
    }
    $message = 'Payment status updated.';
    if ($emailStatus === 'queued') $message .= ' The customer email is queued for retry.';
    elseif ($emailStatus === 'not_configured') $message .= ' Customer email is unavailable until the booking-email migration and SMTP settings are configured.';
    elseif ($emailStatus === 'mail_not_configured') $message .= ' The customer email was not sent because SMTP is not configured on the server.';
    elseif ($emailStatus === 'failed') $message .= ' The customer email could not be queued; check the server logs.';
    pay_out(200, ['success'=>true, 'message'=>$message, 'email_status'=>$emailStatus]);
}
if ($action === 'refund') {
    $idInput = $body['id'] ?? null;
    $id = is_int($idInput) || is_string($idInput) ? filter_var($idInput, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) : false;
    $reference = $body['reference'] ?? '';
    $requestKey = $body['request_key'] ?? '';
    if (!$id || !is_string($reference) || !is_string($requestKey)) pay_out(422, ['success'=>false, 'message'=>'Invalid refund details.']);
    $created = paymentRecordRefund($pdo, $id, $body['amount'] ?? '', $reference, $requestKey, (int)$admin['id']);
    pay_out(200, ['success'=>true, 'message'=>$created ? 'Refund recorded. No money was transferred by this website.' : 'This refund was already recorded.', 'created'=>$created]);
}
pay_out(400, ['success'=>false, 'message'=>'Unknown action.']);
} catch (Throwable $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    if ($error instanceof InvalidArgumentException) pay_out(422, ['success'=>false, 'message'=>$error->getMessage()]);
    if ($error instanceof OutOfBoundsException) pay_out(404, ['success'=>false, 'message'=>$error->getMessage()]);
    if ($error instanceof DomainException) pay_out(409, ['success'=>false, 'message'=>$error->getMessage()]);
    if ($error instanceof RuntimeException && $error->getMessage() === 'Refund tracking requires the payment refunds database update.') pay_out(503, ['success'=>false, 'message'=>$error->getMessage()]);
    error_log('Admin payments: ' . $error->getMessage());
    $missingColumn = $error instanceof PDOException && (int)($error->errorInfo[1] ?? 0) === 1054;
    pay_out(503, ['success'=>false, 'message'=>$missingColumn
        ? 'Payment balances require the database payment migration. Ask the administrator to update the database.'
        : 'Payment records are temporarily unavailable. Please try again.']);
}
