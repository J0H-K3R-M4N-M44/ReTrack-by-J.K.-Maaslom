<?php
declare(strict_types=1);

/** Database-free validation and same-session authority checks. */
require dirname(__DIR__) . '/vendor/autoload.php';

use App\Services\BoardUndo;
use App\Services\InvoiceAmounts;
use App\Services\SupplyInput;
use App\Services\SupplySubmission;

$checks = 0;
function supplyCheck(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) throw new RuntimeException($label);
    $checks++;
    echo "PASS: {$label}\n";
}
function supplyInvalid(callable $action): bool
{
    try { $action(); } catch (InvalidArgumentException) { return true; }
    return false;
}

foreach (['1.5', '-1', '1e2', '2units', [], true, PHP_INT_MAX] as $value) {
    supplyCheck(supplyInvalid(fn() => SupplyInput::integer($value, 'Requested quantity', 1)),
        'Malformed/out-of-range requested quantity rejected: ' . json_encode($value));
}
supplyCheck(SupplyInput::integer('-2', 'Adjustment', -SupplyInput::MAX_QUANTITY) === -2
    && SupplyInput::integer('0', 'Opening stock') === 0, 'Signed stock corrections and zero opening stock remain valid');
foreach (['-0.01', '1.001', 'NaN', '1e2', [], INF] as $value) {
    supplyCheck(supplyInvalid(fn() => InvoiceAmounts::cents($value, 'Unit cost')),
        'Malformed/negative/fractional-cent inventory cost rejected: ' . (is_float($value) ? 'non-finite' : json_encode($value)));
}
supplyCheck(SupplyInput::date('2024-02-29') === '2024-02-29'
    && supplyInvalid(fn() => SupplyInput::date('2025-02-29'))
    && supplyInvalid(fn() => SupplyInput::date('2026-13-01'))
    && supplyInvalid(fn() => SupplyInput::date('2026-2-1')), 'Dates use calendar validation without silent replacement');
$valid = [
    'line_supply_id' => ['1'], 'line_request_id' => [''], 'line_part_name' => [''], 'line_sku' => [''],
    'line_category' => ['Other'], 'line_compat' => [''], 'line_qty' => ['2'], 'line_unit_cost' => ['1.23'],
    'line_selling_price' => ['0'],
];
$parsed = SupplyInput::invoiceLines($valid);
supplyCheck($parsed[0]['qty'] === '2' && $parsed[0]['selling_price'] === '0', 'Invoice row parser preserves exact input for service validation');
foreach ([array_replace($valid, ['line_qty' => '2']), array_replace($valid, ['line_qty' => [2 => '2']]),
    array_replace($valid, ['line_request_id' => []])] as $malformed) {
    supplyCheck(supplyInvalid(fn() => SupplyInput::invoiceLines($malformed)), 'Malformed or misaligned invoice arrays cannot shift stock between rows');
}

$_SESSION = [];
$form = SupplySubmission::issue(7);
supplyCheck(SupplySubmission::lookup($form, 8, 'invoice') === null
    && SupplySubmission::lookup(['token' => $form], 7, 'invoice') === null,
    'Stock submission tokens reject another user and malformed token shapes');
SupplySubmission::complete($form, 7, 'invoice', ['id' => 15]);
supplyCheck(SupplySubmission::lookup($form, 7, 'invoice')['result']['id'] === 15
    && SupplySubmission::lookup($form, 7, 'adjust:1') === null,
    'Completed stock forms preserve their saved result and cannot authorize a different operation');
$fresh = SupplySubmission::issue(7);
$_SESSION['supply_submissions'][$fresh]['created_at'] = time() - 7201;
supplyCheck(SupplySubmission::lookup($fresh, 7, 'invoice') === null, 'Expired stock forms cannot authorize another write');
$inFlight = SupplySubmission::issue(7);
$_SESSION['supply_submissions'][$inFlight]['created_at'] = time() - 7201;
SupplySubmission::complete($inFlight, 7, 'invoice', ['id' => 16]);
supplyCheck($_SESSION['supply_submissions'][$inFlight]['result']['id'] === 16,
    'A validated form can record its commit even if processing crosses the expiry boundary');

$user = ['id' => 7, 'role' => 'technician'];
$before = ['id' => 3, 'branch_id' => 2, 'status' => 'Awaiting Customer Approval', 'repair_started_at' => null];
$after = array_replace($before, ['status' => 'In Repair', 'repair_started_at' => '2026-01-01 10:00:00']);
$undo = BoardUndo::issue($user, $before, 'In Repair', 'event-and-row-fingerprint');
supplyCheck(BoardUndo::lookup($undo, $user, $after, $before['status'], 'event-and-row-fingerprint')['repair_started_at'] === null,
    'A board undo retains the original repair-start timestamp');
foreach ([
    [array_replace($user, ['id' => 8]), $after, $before['status'], 'event-and-row-fingerprint'],
    [array_replace($user, ['role' => 'admin']), $after, $before['status'], 'event-and-row-fingerprint'],
    [$user, array_replace($after, ['id' => 4]), $before['status'], 'event-and-row-fingerprint'],
    [$user, array_replace($after, ['branch_id' => 1]), $before['status'], 'event-and-row-fingerprint'],
    [$user, $after, 'Released', 'event-and-row-fingerprint'],
    [$user, $after, $before['status'], 'same-second-new-event'],
] as [$actor, $ticket, $target, $fingerprint]) {
    supplyCheck(BoardUndo::lookup($undo, $actor, $ticket, $target, $fingerprint) === null,
        'Undo authority rejects altered actor, role, ticket, branch, target, or downstream state');
}
BoardUndo::consume($undo);
supplyCheck(BoardUndo::lookup($undo, $user, $after, $before['status'], 'event-and-row-fingerprint') === null,
    'A board undo token can be consumed only once');
$expired = BoardUndo::issue($user, $before, 'In Repair', 'event-and-row-fingerprint');
$_SESSION['board_undo'][$expired]['created_at'] = time() - 121;
supplyCheck(BoardUndo::lookup($expired, $user, $after, $before['status'], 'event-and-row-fingerprint') === null,
    'Board undo authority expires after two minutes');
echo "Supply and board rules: {$checks} checks passed. No database or locking behavior was exercised.\n";
