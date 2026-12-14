<?php

declare(strict_types=1);

/** Allow existing databases to keep working until the refund migration is applied. */
function paymentRefundsAvailable(PDO $pdo): bool
{
    $stmt = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payment_refunds'");
    return (int)$stmt->fetchColumn() === 1;
}

/** SQL expressions shared by customer and admin payment summaries. */
function paymentRefundTotalSql(string $alias = 'p'): string
{
    return "COALESCE((SELECT SUM(pr.amount) FROM payment_refunds pr WHERE pr.payment_id = {$alias}.id), 0)";
}

function paymentVerifiedSql(string $alias = 'p', bool $refundsAvailable = true): string
{
    $gross = "CASE WHEN {$alias}.status = 'paid' THEN {$alias}.amount "
        . "WHEN {$alias}.status = 'partially_paid' THEN COALESCE({$alias}.received_amount, 0) ELSE 0 END";
    return $refundsAvailable ? "GREATEST(($gross) - " . paymentRefundTotalSql($alias) . ", 0)" : $gross;
}

function paymentUnknownSql(string $alias = 'p'): string
{
    return "CASE WHEN {$alias}.status = 'partially_paid' AND {$alias}.received_amount IS NULL THEN 1 ELSE 0 END";
}

/** Return integer centavos; reject rounding, exponents and out-of-range values. */
function paymentCentavos($value): ?int
{
    if (!is_string($value) && !is_int($value) && !is_float($value)) return null;
    $text = trim((string)$value);
    if (!preg_match('/^(\d{1,10})(?:\.(\d{1,2}))?$/D', $text, $matches)) return null;
    return (int)$matches[1] * 100 + (int)str_pad($matches[2] ?? '', 2, '0');
}

function paymentAmountFromCentavos(int $amount): string
{
    return intdiv($amount, 100) . '.' . str_pad((string)($amount % 100), 2, '0', STR_PAD_LEFT);
}

function paymentDepositAmount(mixed $total): ?string
{
    $totalCents = paymentCentavos($total);
    if ($totalCents === null || $totalCents <= 0) return null;
    return paymentAmountFromCentavos(intdiv($totalCents + 1, 2));
}

/** A payment with refund entries must not be changed behind the refund ledger. */
function paymentChangeStatus(PDO $pdo, int $id, string $status, mixed $receivedInput = null): void
{
    if ($id < 1 || !in_array($status, ['pending', 'paid', 'partially_paid', 'failed', 'cancelled'], true)) {
        throw new InvalidArgumentException('Record refunds with an amount on the Payments page.');
    }
    $refundsAvailable = paymentRefundsAvailable($pdo);
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT amount, status FROM payments WHERE id=? FOR UPDATE');
        $stmt->execute([$id]);
        $payment = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$payment) throw new OutOfBoundsException('Payment not found.');
        if ($payment['status'] === 'refunded') {
            throw new DomainException('This payment is marked refunded and must be reviewed separately.');
        }
        $amount = $payment['amount'];
        if ($refundsAvailable) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM payment_refunds WHERE payment_id=?');
            $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn() > 0) {
                throw new DomainException('This payment has recorded refunds. Its payment status cannot be changed.');
            }
        }
        $received = null;
        if ($status === 'partially_paid') {
            $cents = paymentCentavos($receivedInput ?? '');
            $amountCents = paymentCentavos($amount);
            if ($cents === null || $cents <= 0 || $amountCents === null || $cents >= $amountCents) {
                throw new InvalidArgumentException('Enter the verified amount received, greater than zero and less than this payment amount.');
            }
            $received = paymentAmountFromCentavos($cents);
        }
        if ($status === 'paid') $received = (string)$amount;
        $stmt = $pdo->prepare("UPDATE payments SET status=?, received_amount=CASE WHEN ? IN ('paid','partially_paid') THEN ? ELSE received_amount END, paid_at=CASE WHEN ? IN ('paid','partially_paid') THEN COALESCE(paid_at,NOW()) ELSE NULL END WHERE id=?");
        $stmt->execute([$status, $status, $received, $status, $id]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}

/** Record a verified external refund once, without transferring money. */
function paymentRecordRefund(PDO $pdo, int $id, mixed $amountInput, string $reference, string $requestKey, int $adminId): bool
{
    $cents = paymentCentavos($amountInput);
    if ($id < 1 || $adminId < 1 || $cents === null || $cents <= 0 || !preg_match('/\A[a-f0-9]{32}\z/', $requestKey)) {
        throw new InvalidArgumentException('Enter a valid refund amount and refresh the form if needed.');
    }
    $reference = trim($reference);
    if ((function_exists('mb_strlen') ? mb_strlen($reference) : strlen($reference)) > 120) {
        throw new InvalidArgumentException('Refund reference must be 120 characters or fewer.');
    }
    if (!paymentRefundsAvailable($pdo)) {
        throw new RuntimeException('Refund tracking requires the payment refunds database update.');
    }
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT amount, received_amount, status FROM payments WHERE id=? FOR UPDATE');
        $stmt->execute([$id]);
        $payment = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$payment) throw new OutOfBoundsException('Payment not found.');

        $stmt = $pdo->prepare('SELECT payment_id, amount, reference, created_by_id FROM payment_refunds WHERE request_key=?');
        $stmt->execute([$requestKey]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($existing) {
            if ((int)$existing['payment_id'] !== $id || paymentCentavos($existing['amount']) !== $cents
                || (string)($existing['reference'] ?? '') !== $reference || (int)$existing['created_by_id'] !== $adminId) {
                throw new DomainException('This refund request was already used with different details.');
            }
            $pdo->commit();
            return false;
        }
        $received = $payment['status'] === 'paid' ? paymentCentavos($payment['amount'])
            : ($payment['status'] === 'partially_paid' && $payment['received_amount'] !== null ? paymentCentavos($payment['received_amount']) : null);
        if ($received === null || $received <= 0) {
            throw new DomainException('Verify the amount received before recording a refund.');
        }
        $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM payment_refunds WHERE payment_id=?');
        $stmt->execute([$id]);
        $alreadyRefunded = paymentCentavos($stmt->fetchColumn());
        if ($alreadyRefunded === null || $cents > $received - $alreadyRefunded) {
            throw new DomainException('The refund exceeds the remaining verified amount for this payment.');
        }
        $stmt = $pdo->prepare('INSERT INTO payment_refunds (payment_id, amount, reference, request_key, created_by_id) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$id, paymentAmountFromCentavos($cents), $reference === '' ? null : $reference, $requestKey, $adminId]);
        if ($alreadyRefunded + $cents === $received) {
            $stmt = $pdo->prepare("UPDATE payments SET status='refunded', received_amount=? WHERE id=?");
            $stmt->execute([paymentAmountFromCentavos($received), $id]);
        }
        $pdo->commit();
        return true;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($error instanceof PDOException && (int)($error->errorInfo[1] ?? 0) === 1062) {
            throw new DomainException('This refund request was already used. Refresh the payment record.');
        }
        throw $error;
    }
}
