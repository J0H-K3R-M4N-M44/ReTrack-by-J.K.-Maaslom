<?php
declare(strict_types=1);

/** Pure presentation guards: unavailable operations must not be offered as next actions. */
require dirname(__DIR__) . '/vendor/autoload.php';

use App\Services\InvoiceAmounts;
use App\Services\StaffWorkflow;

$checks = 0;
function staffCheck(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException($label);
    }
    $checks++;
    echo "PASS: {$label}\n";
}
function cashWorkspace(array $ticket, ?array $receipt = null, ?array $invoice = null, ?array $user = null): array
{
    return StaffWorkflow::cashier($ticket, $receipt, $invoice, $user ?? ['id' => 7, 'role' => 'cashier'], InvoiceAmounts::forTicket($ticket, $receipt, $invoice));
}

try {
    $ticket = ['status' => 'Received', 'diagnostic_fee' => '0.00', 'technician_id' => null, 'release_handler_id' => null, 'release_method' => 'Pickup', 'repair_completed_at' => null];
    $received = cashWorkspace($ticket);
    staffCheck($received['target'] === '#staffAssignment' && $received['can_assign'] && !$received['can_pay'] && !$received['can_release'], 'Incoming unassigned devices lead to assignment, without premature billing or release');

    $repair = array_replace($ticket, ['status' => 'Repaired - For Validation', 'technician_id' => 4, 'diagnostic_fee' => '300.00', 'repair_completed_at' => '2026-12-15 10:00:00']);
    $receipt = ['total_amount' => '1200.00', 'validated_at' => null];
    $review = cashWorkspace($repair, $receipt);
    staffCheck($review['can_validate'] && !$review['can_pay'] && !$review['can_release'] && $review['target'] === '#staffReceipt', 'Unvalidated repair receipts lead to review and cannot invite payment or handoff');
    $receipt['validated_at'] = '2026-12-15 10:30:00';
    $billing = cashWorkspace($repair, $receipt);
    staffCheck(!$billing['can_validate'] && $billing['can_pay'] && !$billing['can_release'] && $billing['target'] === '#staffPayment', 'Validated repair charges lead to payment while release stays blocked');

    $invoice = ['subtotal' => '1200.00', 'diagnostic_fee' => '0.00', 'total_amount' => '1200.00', 'amount_paid' => '400.00', 'payment_status' => 'Partial'];
    $partial = cashWorkspace($repair, $receipt, $invoice);
    staffCheck($partial['can_pay'] && !$partial['can_release'] && !$partial['can_dispatch'], 'A partial payment cannot invite dispatch or device release');
    $invoice['amount_paid'] = '1200.00';
    $invoice['payment_status'] = 'Paid';
    $pickup = array_replace($repair, ['status' => 'Ready for Pickup']);
    $paid = cashWorkspace($pickup, $receipt, $invoice);
    staffCheck(!$paid['can_pay'] && $paid['can_release'] && $paid['can_dispatch'] && $paid['target'] === '#staffRelease', 'Paid pickup tickets lead to customer verification without another payment form');
    $delivery = cashWorkspace(array_replace($pickup, ['release_method' => 'Delivery']), $receipt, $invoice);
    staffCheck($delivery['target'] === '#staffDispatch', 'Paid delivery preference leads to courier details');
    $inTransit = cashWorkspace(array_replace($pickup, ['status' => 'Out for Delivery', 'release_method' => 'Delivery']), $receipt, $invoice);
    staffCheck(!$inTransit['can_dispatch'] && $inTransit['can_release'] && $inTransit['target'] === '#staffRelease', 'An already dispatched device leads to handoff, without another dispatch form');

    $assigned = array_replace($pickup, ['release_handler_id' => 22]);
    $otherHandler = cashWorkspace($assigned, $receipt, $invoice);
    staffCheck(!$otherHandler['can_release'] && !$otherHandler['handler_allowed'] && $otherHandler['target'] === '#staffRelease', 'Another cashier cannot be invited to submit an assigned handoff');
    staffCheck(cashWorkspace($assigned, $receipt, $invoice, ['id' => 9, 'role' => 'admin'])['can_release'], 'An administrator can perform the assigned handoff');

    $freeReturn = array_replace($ticket, ['status' => 'Denied - Ready for Return']);
    $returnView = cashWorkspace($freeReturn);
    staffCheck($returnView['can_release'] && $returnView['target'] === '#staffRelease', 'A recorded zero-fee return leads directly to verification');
    $feeReturn = cashWorkspace(array_replace($freeReturn, ['diagnostic_fee' => '300.00']));
    staffCheck(!$feeReturn['can_release'] && $feeReturn['target'] === '#staffPayment', 'A return with a diagnostic fee leads to payment first');
    $released = cashWorkspace(array_replace($pickup, ['status' => 'Released']), $receipt, $invoice);
    staffCheck(!$released['can_assign'] && !$released['can_pay'] && !$released['can_dispatch'] && !$released['can_release'] && $released['stage'] === 'released', 'Released records offer no operational handoff forms');

    $technician = ['role' => 'technician', 'id' => 4];
    $admin = ['role' => 'admin', 'id' => 9];
    foreach (['Received', 'Diagnosing', 'Awaiting Customer Approval', 'In Repair', 'Waiting for Parts'] as $status) {
        $view = StaffWorkflow::technician(['status' => $status], ['status' => 'Approved by Customer'], $admin);
        foreach (['can_work', 'can_diagnose', 'can_quote', 'can_start', 'can_finish', 'can_unrepairable'] as $permission) {
            if ($view[$permission]) throw new RuntimeException('Administrator was offered ' . $permission . ' in ' . $status);
        }
    }
    staffCheck(true, 'Administrator ticket review never advertises a technician-only mutation');
    staffCheck(StaffWorkflow::technician(['status' => 'Diagnosing'], null, $technician)['can_quote'], 'Diagnosis can begin a first quote');
    $pending = StaffWorkflow::technician(['status' => 'Diagnosing'], ['status' => 'Pending Admin Validation'], $technician);
    staffCheck(!$pending['can_quote'] && $pending['target'] === '#staffQuote', 'A pending quote leads to review instead of a new quote submission');
    staffCheck(StaffWorkflow::technician(['status' => 'Diagnosing'], ['status' => 'Returned for Revision'], $technician)['can_quote']
        && !StaffWorkflow::technician(['status' => 'Awaiting Customer Approval'], ['status' => 'Returned for Revision'], $technician)['can_quote'], 'Returned quotes can be revised only while diagnosing');
    staffCheck(StaffWorkflow::technician(['status' => 'Awaiting Customer Approval'], ['status' => 'Approved by Customer'], $technician)['can_start']
        && !StaffWorkflow::technician(['status' => 'Awaiting Customer Approval'], ['status' => 'Pending Customer Approval'], $technician)['can_start'], 'Repair starts only after an approved customer decision');
    staffCheck(StaffWorkflow::technician(['status' => 'Waiting for Parts'], null, $technician)['can_finish']
        && !StaffWorkflow::technician(['status' => 'Released'], null, $technician)['can_finish'], 'Final receipts are available on the bench and absent from released records');
    staffCheck(StaffWorkflow::queueAction(['status' => 'Out for Delivery'], 'cashier')['target'] === '#staffRelease'
        && StaffWorkflow::queueAction(['status' => 'Awaiting Customer Approval', 'quote_status' => 'Approved by Customer'], 'technician')['target'] === '#staffActions', 'Queue links reach the next relevant ticket section');
    staffCheck(StaffWorkflow::stage('Quote Expired') === 'checkout' && StaffWorkflow::stage('Unknown future status') === null, 'Return paths highlight checkout and unknown statuses do not invent a completed phase');
    echo "\n{$checks} staff workflow checks passed.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "FAIL: " . $error->getMessage() . "\n");
    exit(1);
}
