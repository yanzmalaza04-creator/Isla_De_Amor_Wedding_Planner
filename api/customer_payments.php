<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/session.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/payment_accounting.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
function cp_out(int $code, array $data): never { http_response_code($code); echo json_encode($data); exit; }
$u = $_SESSION['user'] ?? null;
if (!is_array($u) || empty($u['id'])) cp_out(401, ['success'=>false, 'message'=>'Please sign in to view payments.']);
try {
    $pdo = islaDatabase();
    $refundsAvailable = paymentRefundsAvailable($pdo);
    $verified = paymentVerifiedSql('pp', $refundsAvailable); $unknown = paymentUnknownSql('pp');
    $refundTotal = $refundsAvailable ? paymentRefundTotalSql('p') : 'NULL';
    $recordedRefund = $refundsAvailable ? "CASE WHEN p.status='refunded' AND $refundTotal=0 THEN NULL ELSE $refundTotal END" : 'NULL';
    $s = $pdo->prepare("SELECT p.id,p.amount,p.received_amount,p.payment_method,p.reference_code,p.status,p.paid_at,p.created_at,
        $recordedRefund AS refunded_amount, b.booking_code,b.package_name,b.wedding_date,b.status AS booking_status,b.total_amount AS booking_total,
        COALESCE(t.verified_total,0) AS verified_total, COALESCE(t.unknown_count,0) AS unknown_count,
        CASE WHEN b.status IN ('cancelled','rejected') OR COALESCE(t.unknown_count,0)>0 THEN NULL ELSE GREATEST(b.total_amount-COALESCE(t.verified_total,0),0) END AS balance,
        GREATEST(COALESCE(t.verified_total,0)-b.total_amount,0) AS overpayment
        FROM payments p INNER JOIN bookings b ON b.id=p.booking_id
        LEFT JOIN (SELECT pp.booking_id, SUM($verified) AS verified_total, SUM($unknown) AS unknown_count FROM payments pp GROUP BY pp.booking_id) t ON t.booking_id=b.id
        WHERE b.user_id=:uid ORDER BY p.created_at DESC, p.id DESC");
    $s->execute(['uid'=>(int)$u['id']]);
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
    cp_out(200, ['success'=>true, 'payments'=>$rows, 'refund_tracking_available'=>$refundsAvailable]);
} catch (Throwable $e) {
    error_log('Customer payments: ' . $e->getMessage());
    cp_out(503, ['success'=>false, 'message'=>'Payment history is temporarily unavailable.']);
}
