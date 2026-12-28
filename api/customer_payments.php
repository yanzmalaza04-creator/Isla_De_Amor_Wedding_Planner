<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/session.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/payment_accounting.php';
require_once __DIR__ . '/booking_completion.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
function cp_out(int $code, array $data): never { http_response_code($code); echo json_encode($data); exit; }
$sessionUserId = $_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? null);
$userId = filter_var($sessionUserId, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
if ($userId === false || $userId === null) cp_out(401, ['success'=>false, 'message'=>'Please sign in to view payments.']);

function cp_storePaymentProof(PDO $pdo, int $userId): array
{
    if (($_POST['action'] ?? '') !== 'submit_receipt') {
        throw new InvalidArgumentException('Unknown payment action.');
    }
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($token) || !is_string($sessionToken) || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
        cp_out(419, ['success'=>false, 'message'=>'Your session expired. Refresh the page and try again.']);
    }

    $bookingId = filter_var($_POST['booking_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    $stage = $_POST['stage'] ?? '';
    $reference = trim((string)($_POST['reference_code'] ?? ''));
    if ($bookingId === false || !in_array($stage, ['deposit', 'full'], true)) {
        throw new InvalidArgumentException('Choose a valid booking and payment stage.');
    }
    if ($reference === '' || strlen($reference) > 120) {
        throw new InvalidArgumentException('Enter the GCash or bank transfer reference number (maximum 120 characters).');
    }

    $columns = $pdo->query('SHOW COLUMNS FROM payments')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('receipt_path', $columns, true)) {
        throw new RuntimeException('Payment receipt storage is not configured. Apply the payment receipt migration first.');
    }
    $upload = $_FILES['receipt'] ?? null;
    if (!is_array($upload) || (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Upload a JPG, PNG, or WEBP payment receipt up to 5 MB.');
    }
    $size = (int)($upload['size'] ?? 0);
    $tmp = (string)($upload['tmp_name'] ?? '');
    if ($size < 1 || $size > 5 * 1024 * 1024 || $tmp === '' || !is_uploaded_file($tmp)) {
        throw new InvalidArgumentException('Receipt must be a valid image up to 5 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $extensions = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];
    if (!is_string($mime) || !isset($extensions[$mime])) {
        throw new InvalidArgumentException('Receipt must be a JPG, PNG, or WEBP image.');
    }

    $receiptPath = null;
    $pdo->beginTransaction();
    try {
        $bookingQuery = $pdo->prepare(
            "SELECT b.id, b.booking_code, b.client_name, b.status, b.total_amount,
                    (SELECT p.payment_method FROM payments p WHERE p.booking_id=b.id ORDER BY p.id DESC LIMIT 1) AS payment_method
             FROM bookings b WHERE b.id=? AND b.user_id=? LIMIT 1 FOR UPDATE"
        );
        $bookingQuery->execute([(int)$bookingId, $userId]);
        $booking = $bookingQuery->fetch(PDO::FETCH_ASSOC);
        if (!$booking) throw new OutOfBoundsException('Booking not found.');
        if (in_array((string)$booking['status'], ['cancelled', 'rejected', 'completed'], true)) {
            throw new DomainException('This booking is not accepting payment submissions.');
        }
        $method = (string)($booking['payment_method'] ?? '');
        if (!in_array($method, ['GCash', 'Bank Transfer'], true)) {
            throw new DomainException('Receipt upload is available for GCash or bank transfer bookings. Ask the team to record cash/on-site payments.');
        }

        $refundsAvailable = paymentRefundsAvailable($pdo);
        $verifiedSql = paymentVerifiedSql('p', $refundsAvailable);
        $unknownSql = paymentUnknownSql('p');
        $totals = $pdo->prepare("SELECT COALESCE(SUM($verifiedSql),0) AS verified_total, COALESCE(SUM($unknownSql),0) AS unknown_count FROM payments p WHERE p.booking_id=?");
        $totals->execute([(int)$bookingId]);
        $totalsRow = $totals->fetch(PDO::FETCH_ASSOC);
        if ((int)($totalsRow['unknown_count'] ?? 0) > 0) {
            throw new DomainException('An earlier payment amount needs admin review before you can submit another payment.');
        }
        $totalCents = paymentCentavos((string)$booking['total_amount']);
        $verifiedCents = paymentCentavos((string)($totalsRow['verified_total'] ?? '0'));
        $deposit = paymentDepositAmount((string)$booking['total_amount']);
        $depositCents = $deposit !== null ? paymentCentavos($deposit) : null;
        if ($totalCents === null || $totalCents <= 0 || $verifiedCents === null || $depositCents === null) {
            throw new DomainException('A payment cannot be submitted for this booking total.');
        }
        $balanceCents = max(0, $totalCents - $verifiedCents);
        $amountCents = $stage === 'deposit'
            ? max(0, min($depositCents, $totalCents) - $verifiedCents)
            : $balanceCents;
        if ($amountCents <= 0 || $balanceCents <= 0) {
            throw new DomainException($stage === 'deposit' ? 'The required deposit has already been verified.' : 'This booking has no remaining balance.');
        }

        $pendingProof = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE booking_id=? AND status='pending' AND receipt_path IS NOT NULL AND receipt_path<>''");
        $pendingProof->execute([(int)$bookingId]);
        if ((int)$pendingProof->fetchColumn() > 0) {
            throw new DomainException('A payment proof is already waiting for admin verification. Please wait for the review before submitting another.');
        }

        $directory = dirname(__DIR__) . '/uploads/payments';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('The payment receipt folder could not be created.');
        }
        $filename = 'receipt_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extensions[$mime];
        $absolutePath = $directory . '/' . $filename;
        if (!move_uploaded_file($tmp, $absolutePath)) {
            throw new RuntimeException('The payment receipt image could not be saved.');
        }
        $receiptPath = 'uploads/payments/' . $filename;

        $pending = $pdo->prepare("SELECT id FROM payments WHERE booking_id=? AND status='pending' AND payment_method=? AND (receipt_path IS NULL OR receipt_path='') ORDER BY id LIMIT 1 FOR UPDATE");
        $pending->execute([(int)$bookingId, $method]);
        $pendingId = $pending->fetchColumn();
        $amount = paymentAmountFromCentavos($amountCents);
        $stageLabel = $stage === 'deposit' ? 'deposit' : 'full payment';
        $notes = 'Customer submitted ' . $stageLabel . ' proof; awaiting admin verification. No online payment was processed.';
        if ($pendingId !== false) {
            $save = $pdo->prepare('UPDATE payments SET amount=?, reference_code=?, receipt_path=?, notes=? WHERE id=? AND booking_id=?');
            $save->execute([$amount, $reference, $receiptPath, $notes, (int)$pendingId, (int)$bookingId]);
            $paymentId = (int)$pendingId;
        } else {
            $save = $pdo->prepare("INSERT INTO payments (booking_id, amount, payment_method, reference_code, receipt_path, status, notes) VALUES (?, ?, ?, ?, ?, 'pending', ?)");
            $save->execute([(int)$bookingId, $amount, $method, $reference, $receiptPath, $notes]);
            $paymentId = (int)$pdo->lastInsertId();
        }

        $message = 'Payment proof was submitted for ' . $stageLabel . ' (' . paymentAmountFromCentavos($amountCents) . '). It is not verified until the admin reviews it.';
        $pdo->prepare("INSERT INTO admin_notifications (title, body, type, booking_id, booking_code, link) VALUES ('Payment proof submitted', ?, 'booking', ?, ?, '../pages/Payments.php')")
            ->execute([(string)$booking['client_name'] . ' submitted ' . $stageLabel . ' proof.', (int)$bookingId, (string)$booking['booking_code']]);
        $pdo->prepare("INSERT INTO notifications (user_id, title, body, type, link) VALUES (?, ?, ?, 'payment', ?)")
            ->execute([$userId, 'Payment proof received Â· ' . $booking['booking_code'], 'Your transfer proof is waiting for admin verification. The booking is not marked paid yet.', 'My_bookings.php#booking-' . (int)$bookingId]);
        $pdo->commit();
        return ['payment_id'=>$paymentId, 'amount'=>$amount, 'message'=>$message];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($receiptPath !== null) {
            $absolutePath = dirname(__DIR__) . '/' . $receiptPath;
            if (is_file($absolutePath) && !unlink($absolutePath)) {
                error_log('Unable to remove uncommitted payment receipt: ' . $receiptPath);
            }
        }
        throw $error;
    }
}

try {
    $pdo = islaDatabase();
    bookingCompletePastDuePaid($pdo);
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $result = cp_storePaymentProof($pdo, (int)$userId);
        cp_out(201, ['success'=>true] + $result);
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') cp_out(405, ['success'=>false, 'message'=>'Method not allowed.']);
    $refundsAvailable = paymentRefundsAvailable($pdo);
    $verified = paymentVerifiedSql('pp', $refundsAvailable); $unknown = paymentUnknownSql('pp');
    $refundTotal = $refundsAvailable ? paymentRefundTotalSql('p') : 'NULL';
    $recordedRefund = $refundsAvailable ? "CASE WHEN p.status='refunded' AND $refundTotal=0 THEN NULL ELSE $refundTotal END" : 'NULL';
    $paymentColumns = $pdo->query('SHOW COLUMNS FROM payments')->fetchAll(PDO::FETCH_COLUMN);
    $receiptSelect = in_array('receipt_path', $paymentColumns, true) ? "p.receipt_path" : "NULL AS receipt_path";
    $recordReceived = "CASE WHEN p.status='paid' THEN p.amount WHEN p.status='partially_paid' THEN p.received_amount WHEN p.status='refunded' THEN p.received_amount ELSE NULL END";
    $s = $pdo->prepare("SELECT p.id,p.booking_id,p.amount,p.received_amount,p.payment_method,p.reference_code,p.status,p.paid_at,p.created_at,$receiptSelect,
        $recordReceived AS verified_record_amount, $recordedRefund AS refunded_amount, b.booking_code,b.package_name,b.wedding_date,b.status AS booking_status,b.total_amount AS booking_total,
        COALESCE(t.verified_total,0) AS verified_total, COALESCE(t.unknown_count,0) AS unknown_count,
        CASE WHEN b.status IN ('cancelled','rejected') OR COALESCE(t.unknown_count,0)>0 THEN NULL ELSE GREATEST(b.total_amount-COALESCE(t.verified_total,0),0) END AS balance,
        GREATEST(COALESCE(t.verified_total,0)-b.total_amount,0) AS overpayment
        FROM payments p INNER JOIN bookings b ON b.id=p.booking_id
        LEFT JOIN (SELECT pp.booking_id, SUM($verified) AS verified_total, SUM($unknown) AS unknown_count FROM payments pp GROUP BY pp.booking_id) t ON t.booking_id=b.id
        WHERE b.user_id=:uid ORDER BY p.created_at DESC, p.id DESC");
    $s->execute(['uid'=>(int)$userId]);
    $rows = $s->fetchAll();
    if ($refundsAvailable && $rows) {
        $ids = array_map(static fn($row) => (int)$row['id'], $rows);
        $history = $pdo->prepare('SELECT payment_id, amount, created_at FROM payment_refunds WHERE payment_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY id');
        $history->execute($ids);
        $byPayment = [];
        foreach ($history->fetchAll(PDO::FETCH_ASSOC) as $entry) $byPayment[(int)$entry['payment_id']][] = $entry;
        foreach ($rows as &$row) $row['refunds'] = $byPayment[(int)$row['id']] ?? [];
        unset($row);
    }
    foreach ($rows as &$row) {
        $row['has_receipt'] = trim((string)($row['receipt_path'] ?? '')) !== '';
        unset($row['receipt_path']);
    }
    unset($row);
    cp_out(200, ['success'=>true, 'payments'=>$rows, 'refund_tracking_available'=>$refundsAvailable]);
} catch (Throwable $e) {
    if ($e instanceof InvalidArgumentException) cp_out(422, ['success'=>false, 'message'=>$e->getMessage()]);
    if ($e instanceof OutOfBoundsException) cp_out(404, ['success'=>false, 'message'=>$e->getMessage()]);
    if ($e instanceof DomainException) cp_out(409, ['success'=>false, 'message'=>$e->getMessage()]);
    if ($e instanceof RuntimeException && str_starts_with($e->getMessage(), 'Payment receipt storage is not configured')) {
        cp_out(503, ['success'=>false, 'message'=>$e->getMessage()]);
    }
    error_log('Customer payments: ' . $e->getMessage());
    cp_out(503, ['success'=>false, 'message'=>'Payment history is temporarily unavailable.']);
}
