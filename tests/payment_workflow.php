<?php
declare(strict_types=1);

/** Database-independent billing and same-form payment replay checks. */
require dirname(__DIR__) . '/vendor/autoload.php';

use App\Services\InvoiceAmounts;
use App\Services\PaymentSubmission;

$checks = 0;
function paymentCheck(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException($label);
    }
    $checks++;
    echo "PASS: {$label}\n";
}

try {
    $repair = ['status' => 'Repaired - For Validation', 'diagnostic_fee' => '300.00', 'repair_completed_at' => '2026-12-15 09:00:00'];
    $receipt = ['total_amount' => '1234.56', 'validated_at' => '2026-12-15 10:00:00'];
    $amounts = InvoiceAmounts::forTicket($repair, $receipt);
    paymentCheck($amounts['ready'] && $amounts['total_cents'] === 123456 && $amounts['diagnostic_fee'] === 0
        && $amounts['source'] === 'receipt', 'A repaired ticket uses its validated receipt and does not add a diagnostic fee');

    paymentCheck(!InvoiceAmounts::forTicket($repair, null)['ready']
        && !InvoiceAmounts::forTicket($repair, ['total_amount' => '1234.56', 'validated_at' => null])['ready'],
        'Missing and unvalidated receipts cannot open repaired-ticket billing');
    paymentCheck(!InvoiceAmounts::forTicket($repair, ['total_amount' => '0.00', 'validated_at' => '2026-12-15'])['ready'],
        'A repaired device requires a positive final receipt total');

    foreach (['Unrepairable - Ready for Return', 'Denied - Ready for Return', 'Quote Expired'] as $status) {
        $return = InvoiceAmounts::forTicket(['status' => $status, 'diagnostic_fee' => '375.25'], $receipt);
        if (!$return['ready'] || $return['subtotal'] !== 0 || $return['total_cents'] !== 37525 || $return['source'] !== 'diagnostic') {
            throw new RuntimeException('Return billing must use only the recorded fee for ' . $status);
        }
    }
    paymentCheck(true, 'Denied, expired, and unrepairable returns use only their recorded diagnostic fee');
    $free = InvoiceAmounts::forTicket(['status' => 'Denied - Ready for Return', 'diagnostic_fee' => '0.00']);
    paymentCheck($free['ready'] && $free['total_cents'] === 0, 'An explicitly zero-fee return stays free');

    $invoice = ['subtotal' => '400.00', 'diagnostic_fee' => '0.00', 'total_amount' => '400.00', 'amount_paid' => '125.25', 'payment_status' => 'Partial'];
    $existing = InvoiceAmounts::forTicket($repair, $receipt, $invoice);
    paymentCheck($existing['ready'] && $existing['source'] === 'invoice' && $existing['total_cents'] === 40000
        && $existing['remaining_cents'] === 27475,
        'An existing invoice fixes its own charges and exact remaining balance');
    $oneCent = InvoiceAmounts::forTicket($repair, $receipt, array_replace($invoice, ['amount_paid' => '399.99']));
    paymentCheck($oneCent['remaining_cents'] === 1 && $oneCent['ready'], 'A one-cent balance remains due without tolerance-based forgiveness');
    paymentCheck(!InvoiceAmounts::forTicket($repair, $receipt, array_replace($invoice, ['amount_paid' => '400.00', 'payment_status' => 'Paid']))['ready']
        && !InvoiceAmounts::forTicket(['status' => 'Released'], $receipt, $invoice)['ready']
        && !InvoiceAmounts::forTicket(['status' => 'In Repair'], $receipt)['ready'],
        'Paid invoices, released devices, and unfinished repairs cannot accept another payment');

    paymentCheck(InvoiceAmounts::cents('0.10') === 10 && InvoiceAmounts::cents(0.1 + 0.2) === 30
        && InvoiceAmounts::cents('99999999.99') === InvoiceAmounts::MAX_CENTS,
        'Decimal amounts use integer cents and tolerate only harmless binary float noise');
    foreach ([-1, NAN, INF, -INF, 1.001, 1e20, '1.001', '1e3', 'not-money', [], true, null] as $invalid) {
        $rejected = false;
        try { InvoiceAmounts::cents($invalid); } catch (InvalidArgumentException $error) { $rejected = true; }
        if (!$rejected) throw new RuntimeException('Malformed, fractional-cent, or excessive amount accepted');
    }
    paymentCheck(true, 'Negative, non-finite, fractional-cent, oversized, and malformed amounts are rejected');
    paymentCheck(!InvoiceAmounts::forTicket($repair, ['total_amount' => '-10.00', 'validated_at' => '2026-12-15'])['ready']
        && !InvoiceAmounts::forTicket($repair, $receipt, array_replace($invoice, ['amount_paid' => '500.00']))['ready'],
        'Corrupt receipt or overpaid invoice values require review instead of enabling payment');

    $_SESSION = [];
    $first = PaymentSubmission::issue(5, 21, 3);
    $second = PaymentSubmission::issue(5, 21, 3);
    paymentCheck($first !== $second && PaymentSubmission::lookup($first, 5, 21, 3)['invoice_id'] === null
        && PaymentSubmission::lookup($second, 5, 21, 3)['invoice_id'] === null,
        'Independent open forms receive separate pending payment tokens');
    paymentCheck(PaymentSubmission::lookup($first, 6, 21, 3) === null
        && PaymentSubmission::lookup($first, 5, 22, 3) === null
        && PaymentSubmission::lookup($first, 5, 21, 4) === null
        && PaymentSubmission::lookup([], 5, 21, 3) === null,
        'Tokens cannot cross staff, ticket, or branch scope and reject malformed input');
    PaymentSubmission::complete($first, 5, 21, 3, 87);
    PaymentSubmission::complete($first, 5, 21, 3, 87);
    paymentCheck(PaymentSubmission::lookup($first, 5, 21, 3)['invoice_id'] === 87
        && PaymentSubmission::lookup($second, 5, 21, 3)['invoice_id'] === null,
        'A completed form returns its invoice on replay without consuming a different open form');
    $_SESSION['payment_submissions'][$second]['created_at'] = time() - 7201;
    paymentCheck(PaymentSubmission::lookup($second, 5, 21, 3) === null, 'Expired payment forms cannot submit a new payment');
    for ($i = 0; $i < 40; $i++) {
        $last = PaymentSubmission::issue(5, 21, 3);
    }
    paymentCheck(count($_SESSION['payment_submissions']) === 30
        && PaymentSubmission::lookup($first, 5, 21, 3) === null
        && PaymentSubmission::lookup($last, 5, 21, 3) !== null,
        'The session retains a bounded set of recent forms and rejects pruned forms');

    echo "Payment workflow: {$checks} checks passed. No database writes were exercised.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'FAIL: ' . $error->getMessage() . "\n");
    exit(1);
}
