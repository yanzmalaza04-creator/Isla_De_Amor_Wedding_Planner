<?php
declare(strict_types=1);
require_once __DIR__ . '/../api/payment_accounting.php';
$cases = ['0' => 0, '0.01' => 1, '12.3' => 1230, '9999999999.99' => 999999999999];
foreach ($cases as $input => $expected) {
    if (paymentCentavos($input) !== $expected) throw new RuntimeException('Invalid conversion for ' . $input);
    if (paymentCentavos(paymentAmountFromCentavos($expected)) !== $expected) throw new RuntimeException('Invalid round trip');
}
foreach (['-1', '0.001', '1e3', '', '10000000000', '1,000', '.50', [], true] as $input) {
    if (paymentCentavos($input) !== null) throw new RuntimeException('Invalid amount accepted: ' . get_debug_type($input));
}
foreach (['100.00' => '50.00', '100.01' => '50.01', '0.01' => '0.01'] as $total => $deposit) {
    if (paymentDepositAmount($total) !== $deposit) throw new RuntimeException('Invalid 50% deposit for ' . $total);
}
if (paymentDepositAmount('0.00') !== null) throw new RuntimeException('A zero deposit total was accepted.');
echo "Payment amount validation passed.\n";
