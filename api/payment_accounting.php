<?php

declare(strict_types=1);

/** SQL expressions shared by customer and admin payment summaries. */
function paymentVerifiedSql(string $alias = 'p'): string
{
    return "CASE WHEN {$alias}.status = 'paid' THEN {$alias}.amount "
        . "WHEN {$alias}.status = 'partially_paid' THEN COALESCE({$alias}.received_amount, 0) ELSE 0 END";
}

function paymentUnknownSql(string $alias = 'p'): string
{
    return "CASE WHEN {$alias}.status = 'partially_paid' AND {$alias}.received_amount IS NULL THEN 1 ELSE 0 END";
}

/** Return integer centavos; reject rounding, exponents and out-of-range values. */
function paymentCentavos($value): ?int
{
    $text = trim((string)$value);
    if (!preg_match('/^(\d{1,10})(?:\.(\d{1,2}))?$/D', $text, $matches)) return null;
    return (int)$matches[1] * 100 + (int)str_pad($matches[2] ?? '', 2, '0');
}

function paymentAmountFromCentavos(int $amount): string
{
    return intdiv($amount, 100) . '.' . str_pad((string)($amount % 100), 2, '0', STR_PAD_LEFT);
}
