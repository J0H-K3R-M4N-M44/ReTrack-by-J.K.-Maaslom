<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/delivery/repository.php';
require_once __DIR__ . '/../app/public/tracking.php';

$pdo = getPDO();
if (!str_starts_with((string) $pdo->query('SELECT DATABASE()')->fetchColumn(), 'repairtrack_test_')) {
    throw new RuntimeException('Disposable RepairTrack test database required.');
}
function codInsert(PDO $pdo, string $sql, array $values): int
{
    $pdo->prepare($sql)->execute($values);
    return (int) $pdo->lastInsertId();
}
function codAssert(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}
function codRefuse(callable $action, string $message): void
{
    try {
        $action();
    } catch (DomainException $error) {
        codAssert(str_contains(strtolower($error->getMessage()), strtolower($message)), $error->getMessage());
        return;
    }
    throw new RuntimeException('Expected refusal: ' . $message);
}

$token = bin2hex(random_bytes(5));
$branch = codInsert($pdo, 'INSERT INTO branches (branch_code,branch_name) VALUES (?,?)',
    [$token, 'COD test branch']);
$location = codInsert($pdo,
    "INSERT INTO storage_locations (branch_id,location_code,location_name) VALUES (?,'COD-BENCH','COD test bench')",
    [$branch]);
$transit = codInsert($pdo,
    "INSERT INTO storage_locations (branch_id,location_code,location_name,location_type) VALUES (?,'COD-TRANSIT','COD transit','TRANSIT')",
    [$branch]);
$browserFixture = in_array('--browser-fixture', $argv, true);
$browserPassword = $browserFixture ? bin2hex(random_bytes(16)) : '';
$users = [];
foreach ([
    ['MANAGER', 'Manager'],
    ['COURIER', 'Courier'],
    ['FRONT_DESK', 'Cashier'],
    ['COURIER', 'Other courier'],
] as [$role, $label]) {
    $id = codInsert($pdo,
        'INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,?)',
        [$label, $token . '-' . strtolower(str_replace(' ', '-', $label)) . '@example.test',
            password_hash($browserFixture ? $browserPassword : bin2hex(random_bytes(16)), PASSWORD_DEFAULT), $role]);
    $pdo->prepare('INSERT INTO user_branch_assignments (user_id,branch_id) VALUES (?,?)')
        ->execute([$id, $branch]);
    $users[$label] = ['user_id' => $id, 'role' => $role];
}
$manager = $users['Manager'];
$courier = $users['Courier'];
$cashier = $users['Cashier'];
$otherCourier = $users['Other courier'];
$independentManager = null;
if (!$browserFixture) {
    $independentId = codInsert($pdo,
        "INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,'MANAGER')",
        ['Independent financial checker', $token . '-independent-manager@example.test',
            password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
    $pdo->prepare('INSERT INTO user_branch_assignments (user_id,branch_id) VALUES (?,?)')
        ->execute([$independentId, $branch]);
    $independentManager = ['user_id' => $independentId, 'role' => 'MANAGER'];
}
codAssert(deliveryCanManage($manager), 'Branch Manager must retain delivery management.');
codAssert(!deliveryCanManage(['role' => 'ADMIN']), 'Super Admin must not inherit branch delivery management.');
codAssert(rtRoleHasCapability($courier['role'], 'delivery.run.execute'), 'Courier must retain delivery execution.');
codAssert(!rtRoleHasCapability($manager['role'], 'delivery.cod.collect'), 'Branch Manager must not collect courier COD.');
codAssert(rtRoleHasCapability($cashier['role'], 'delivery.remittance.receive'), 'Canonical Front Desk must receive courier remittances.');
codAssert(rtRoleHasCapability('CASHIER', 'delivery.remittance.receive'), 'Legacy Cashier alias must retain Front Desk remittance receiving.');
codAssert(!rtRoleHasCapability($cashier['role'], 'delivery.remittance.review'), 'Front Desk must not independently review remittances.');
codAssert(rtRoleHasCapability($manager['role'], 'delivery.remittance.review'), 'Branch Manager must review remittances.');
$unassignedCourier = codInsert($pdo,
    "INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,'COURIER')",
    ['Unassigned courier', $token.'-unassigned@example.test', password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
codRefuse(fn() => deliveryRequireAssignedBranch($pdo, $unassignedCourier, $branch),
    'not assigned to this active delivery branch');

$foreignBranch = codInsert($pdo,
    'INSERT INTO branches (branch_code,branch_name) VALUES (?,?)',
    [$token . '-FOREIGN', 'Unrelated delivery branch']);
$foreignManagerId = codInsert($pdo,
    "INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,'MANAGER')",
    ['Foreign branch manager', $token . '-foreign-manager@example.test',
        password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
$foreignCashierId = codInsert($pdo,
    "INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,'FRONT_DESK')",
    ['Foreign branch cashier', $token . '-foreign-cashier@example.test',
        password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
$pdo->prepare('INSERT INTO user_branch_assignments (user_id,branch_id) VALUES (?,?)')
    ->execute([$foreignManagerId, $foreignBranch]);
$pdo->prepare('INSERT INTO user_branch_assignments (user_id,branch_id) VALUES (?,?)')
    ->execute([$foreignCashierId, $foreignBranch]);
$foreignManager = ['user_id' => $foreignManagerId, 'role' => 'MANAGER'];


$customer = codInsert($pdo, 'INSERT INTO customers (full_name,normalized_name) VALUES (?,?)',
    ['COD Customer', 'cod customer']);
$ticket = codInsert($pdo,
    "INSERT INTO repair_tickets (ticket_code,record_stage,case_state,customer_id,intake_branch_id,
        accountable_branch_id,accepted_by_user_id,arrival_method,intake_date,issued_at,
        terms_accepted,terms_signature_path,terms_signed_at,portal_code,portal_pin_hash)
     VALUES (?,'ISSUED','OPEN',?,?,?,?,'WALK_IN',UTC_DATE(),UTC_TIMESTAMP(),1,'fixture',UTC_TIMESTAMP(),?,?)",
    [$token, $customer, $branch, $branch, $manager['user_id'], strtoupper(substr($token, 0, 5)), password_hash('1234', PASSWORD_DEFAULT)]);
$device = codInsert($pdo,
    "INSERT INTO ticket_devices (ticket_id,child_sequence,item_code,device_type_snapshot,reported_symptoms,
        condition_notes,serial_number_snapshot,accessory_checklist_completed,repair_status,custody_state,physical_location_id)
     VALUES (?,1,?,'Laptop','Power issue','Checked',?,1,'READY_FOR_PICKUP','AT_LOCATION',?)",
    [$ticket, $token . '-01', $token . '-serial', $location]);
$bill = codInsert($pdo,
    "INSERT INTO repair_bills (ticket_id,version_no,bill_number,bill_status,subtotal,total_amount,
        prepared_by_user_id,issued_at)
     VALUES (?,1,?,'ISSUED',125.00,125.00,?,UTC_TIMESTAMP())",
    [$ticket, 'COD-' . strtoupper($token), $manager['user_id']]);
if ($browserFixture) {
    echo json_encode([
        'manager' => $token . '-manager@example.test',
        'courier' => $token . '-courier@example.test',
        'other_courier' => $token . '-other-courier@example.test',
        'cashier' => $token . '-cashier@example.test',
        'password' => $browserPassword,
        'ticket_id' => $ticket,
        'ticket_code' => strtoupper(substr($token, 0, 5)),
        'portal_pin' => '1234',
        'courier_id' => $courier['user_id'],
        'other_courier_id' => $otherCourier['user_id'],
        'amount' => '125.00',
    ], JSON_THROW_ON_ERROR);
    exit();
}

$run = deliveryAssignRun($pdo, $manager['user_id'], $ticket, $courier['user_id'],
    'Private delivery address', 'COD Recipient', '09170000000', 'Call on arrival');
$courierQueue = consoleDevices($pdo, $courier, ['view' => 'queue'])['page']['rows'];
codAssert(count($courierQueue) === 1 && $courierQueue[0]['ticket_code'] === $token,
    'Courier workspace must be limited to tickets with a run currently assigned to that courier.');
codRefuse(fn() => consoleDevice($pdo, $courier, $device), 'cannot open repair details');
codRefuse(fn() => deliveryRunDetails($pdo, $foreignManager, $run),
    'unavailable or outside your assignment');
codRefuse(fn() => deliveryReassignRun($pdo, $foreignManager['user_id'], $run,
    $otherCourier['user_id']), 'not-yet-dispatched');
$managerRuns = deliveryRunList($pdo, $manager);
codAssert(count($managerRuns) === 1 && $managerRuns[0]['delivery_run_id'] === $run,
    'Manager cannot see assigned delivery run.');
deliveryReassignRun($pdo, $manager['user_id'], $run, $otherCourier['user_id']);
$reassigned = deliveryRunDetails($pdo, $otherCourier, $run);
codAssert($reassigned['courier_name'] === 'Other courier',
    'Manager reassignment did not update the assigned courier.');
codRefuse(fn() => deliveryRunDetails($pdo, $courier, $run), 'unavailable');
codRefuse(fn() => deliveryReassignRun($pdo, $courier['user_id'], $run, $courier['user_id']),
    'only a branch manager');
deliveryReassignRun($pdo, $manager['user_id'], $run, $courier['user_id']);
$runDetails = deliveryRunDetails($pdo, $courier, $run);
codAssert(deliveryLocationAccess($pdo, $manager, $ticket)['delivery_run_id'] === null,
    'Branch Manager must view locations only within the assigned branch.');
codRefuse(fn() => deliveryLocationAccess($pdo, $manager, $ticket, $run, true),
    'Only the assigned Courier');
codRefuse(fn() => deliveryLocationAccess($pdo, $courier, $ticket, $run, true),
    'not assigned to your active Courier account');
codRefuse(fn() => deliveryLocationAccess($pdo, $otherCourier, $ticket, $run, true),
    'not assigned to your active Courier account');
codRefuse(fn() => deliveryLocationAccess($pdo, $courier, $ticket, null, true),
    'run ID is required');
codRefuse(fn() => deliveryLocationAccess($pdo, $cashier, $ticket),
    'cannot view courier location');
codAssert($runDetails['destination_address'] === 'Private delivery address',
    'Assigned courier cannot see private destination.');
codRefuse(fn() => deliveryRunDetails($pdo, $otherCourier, $run), 'unavailable');
codRefuse(fn() => deliveryDispatchRun($pdo, $otherCourier['user_id'], $run), 'assigned courier');
$counterView = cashBillDetails($pdo, $cashier, $bill);
codRefuse(fn() => cashRecordPayment($pdo, $cashier['user_id'], $bill, $counterView['version'],
    '1.00', bin2hex(random_bytes(32))), 'active');
codRefuse(fn() => cashCompleteHandover($pdo, $cashier['user_id'], $bill, $counterView['version'],
    'COD Recipient', 'CUSTOMER', 'yes'), 'active');

// Bill corrections and refunds must also wait until the courier has physically returned the run.
codRefuse(fn() => cashRequestBillException($pdo, $manager['user_id'], $bill,
    $counterView['version'], 'CORRECTION', '120.00',
    'Attempted bill correction while courier still has custody.',
    bin2hex(random_bytes(32)), true), 'customer delivery is active');
codRefuse(fn() => cashRequestBillException($pdo, $cashier['user_id'], $bill,
    $counterView['version'], 'REFUND', '1.00',
    'Attempted refund while courier still has custody.',
    bin2hex(random_bytes(32)), true), 'customer delivery is active');
deliveryDispatchRun($pdo, $courier['user_id'], $run);
$ownLocation = deliveryLocationAccess($pdo, $courier, $ticket, $run, true);
codAssert((int) $ownLocation['delivery_run_id'] === $run,
    'Dispatched Courier must be able to submit a pin for the active assigned run.');
codRefuse(fn() => deliveryCancelAssignedRun($pdo, $manager['user_id'], $run,
    'Cancel after dispatch is not allowed.', true), 'not been dispatched');
codRefuse(fn() => deliveryReassignRun($pdo, $manager['user_id'], $run, $otherCourier['user_id']),
    'not-yet-dispatched');

deliveryRecordAttempt($pdo, $courier['user_id'], $run, 'CUSTOMER_UNAVAILABLE',
    'No one answered the door.', 'Delivery was attempted; we will contact you.', '', '', '', '');
codAssert((int) $pdo->query('SELECT COUNT(*) FROM repair_bill_payments WHERE bill_id=' . $bill)->fetchColumn() === 0,
    'Failed attempt created a payment.');
$publicProgress = publicDeliveryProgress($pdo, $device);
codAssert($publicProgress['status'] === 'IN_PROGRESS' &&
    $publicProgress['attempts'][0]['label'] === 'Customer unavailable' &&
    !str_contains(json_encode($publicProgress, JSON_THROW_ON_ERROR), 'Private COD address') &&
    !str_contains(json_encode($publicProgress, JSON_THROW_ON_ERROR), '09170000000'),
    'Customer delivery progress is missing or exposes private destination/contact details.');
$unchanged = $pdo->query('SELECT repair_status,custody_state FROM ticket_devices WHERE ticket_device_id=' . $device)->fetch();
codAssert($unchanged['repair_status'] === 'READY_FOR_PICKUP' && $unchanged['custody_state'] === 'IN_TRANSIT',
    'Failed attempt changed repair status or incorrectly cleared courier custody.');
codRefuse(fn() => deliveryRecordAttempt($pdo, $courier['user_id'], $run, 'DELIVERED',
    '', '', 'COD Recipient', 'CUSTOMER', 'yes', '124.99'), 'exact current bill balance');
codRefuse(fn() => deliveryRecordAttempt($pdo, $courier['user_id'], $run, 'DELIVERED',
    '', '', 'Different Person', 'CUSTOMER', 'yes', '125.00'), 'does not match the named delivery recipient');

// The COD receipt, delivery state and audit record are one transaction.
$pdo->exec("CREATE TRIGGER test_cod_delivery_audit BEFORE INSERT ON audit_events
    FOR EACH ROW BEGIN IF NEW.action='COD_DELIVERED'
    THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Injected COD audit failure'; END IF; END");
try {
    try {
        deliveryRecordAttempt($pdo, $courier['user_id'], $run, 'DELIVERED',
            '', 'Injected audit failure test.', 'COD Recipient', 'CUSTOMER', 'yes', '125.00');
        throw new RuntimeException('COD delivery survived an injected audit failure.');
    } catch (PDOException $expected) {
        codAssert(str_contains($expected->getMessage(), 'Injected COD audit failure'),
            'Unexpected COD audit rollback exception: ' . $expected->getMessage());
    }
} finally {
    $pdo->exec('DROP TRIGGER test_cod_delivery_audit');
}
$afterFailedCod = $pdo->query('SELECT run_status FROM delivery_runs WHERE delivery_run_id=' . (int)$run)->fetchColumn();
$afterFailedCustody = $pdo->query('SELECT custody_state FROM ticket_devices WHERE ticket_device_id=' . (int)$device)->fetchColumn();
codAssert($afterFailedCod === 'IN_PROGRESS' && $afterFailedCustody === 'IN_TRANSIT',
    'Failed COD audit did not roll back delivery state and physical custody.');
codAssert((int)$pdo->query('SELECT COUNT(*) FROM repair_bill_payments WHERE bill_id=' . (int)$bill)->fetchColumn() === 0,
    'Failed COD audit left a payment receipt.');
codAssert((int)$pdo->query("SELECT COUNT(*) FROM delivery_attempts WHERE delivery_run_id=" . (int)$run . " AND outcome='DELIVERED'")->fetchColumn() === 0,
    'Failed COD audit left a delivered attempt.');

deliveryRecordAttempt($pdo, $courier['user_id'], $run, 'DELIVERED',
    '', 'Your repaired device was delivered.', 'COD Recipient', 'CUSTOMER', 'yes', '125.00');
codRefuse(fn() => deliveryRecordAttempt($pdo, $courier['user_id'], $run, 'DELIVERED',
    '', 'Replay of the same successful handover.', 'COD Recipient', 'CUSTOMER', 'yes', '125.00'),
    'not currently assigned to your active delivery queue');
$cashierQueue = deliveryRemittanceQueue($pdo, $cashier);
codAssert(count($cashierQueue) === 1 &&
    $cashierQueue[0]['remittance_status'] === 'PENDING' &&
    (int) $cashierQueue[0]['delivery_run_id'] === $run,
    'Front Desk must see assigned-branch pending remittances so it can physically receive courier cash.');
codRefuse(fn() => deliveryRemittanceQueue($pdo, $courier),
    'cannot access courier cash remittances');
$payment = $pdo->query('SELECT payment_method,amount,delivery_attempt_id FROM repair_bill_payments WHERE bill_id=' . $bill)->fetch();
$attempt = $pdo->query('SELECT public_summary FROM delivery_attempts WHERE delivery_run_id=' . $run .
    " AND outcome='DELIVERED'")->fetch();
codAssert($attempt['public_summary'] === 'Your repaired device was delivered.',
    'Freeform courier text replaced the fixed customer-safe delivery update.');
$publicProgress = publicDeliveryProgress($pdo, $device);
codAssert($publicProgress['status'] === 'COMPLETED' &&
    $publicProgress['label'] === 'Delivered' &&
    $publicProgress['attempts'][0]['label'] === 'Delivered successfully',
    'Customer tracking did not show the completed COD delivery.');
codAssert($payment['payment_method'] === 'CASH_ON_DELIVERY' && $payment['amount'] === '125.00' &&
    (int) $payment['delivery_attempt_id'] > 0, 'COD payment was not uniquely linked to its successful attempt.');
$codLedger = $pdo->query('SELECT a.cash_received, r.expected_amount, p.amount,
        p.payment_method, p.delivery_attempt_id
    FROM delivery_cash_remittances r
    JOIN delivery_attempts a ON a.delivery_run_id=r.delivery_run_id AND a.outcome=\'DELIVERED\'
    JOIN repair_bill_payments p ON p.delivery_attempt_id=a.delivery_attempt_id
    WHERE r.delivery_run_id=' . (int) $run)->fetch();
codAssert($codLedger && $codLedger['cash_received'] === '125.00' &&
    $codLedger['amount'] === '125.00' && $codLedger['expected_amount'] === '125.00' &&
    $codLedger['payment_method'] === 'CASH_ON_DELIVERY' &&
    (int) $codLedger['delivery_attempt_id'] === (int) $payment['delivery_attempt_id'],
    'COD attempt, bill payment and courier remittance must reconcile to one exact collection.');
$counterRows = (int) $pdo->query('SELECT COUNT(*) FROM repair_bill_payments
    WHERE bill_id=' . (int) $bill . ' AND payment_method=\'COUNTER_CASH\'')->fetchColumn();
codAssert($counterRows === 0, 'COD must not be double-counted as a counter payment.');

// Reconciliation fixtures must detect an inconsistent COD source row, not merely
// assert that the happy-path records happen to agree.
$remittanceId = (int)$pdo->query('SELECT remittance_id FROM delivery_cash_remittances WHERE delivery_run_id=' . (int)$run)->fetchColumn();
$pdo->prepare('UPDATE delivery_cash_remittances SET expected_amount=? WHERE remittance_id=?')
    ->execute(['124.00',$remittanceId]);
$detectedCodMismatch = (int)$pdo->query("SELECT COUNT(*) FROM delivery_cash_remittances r
    JOIN delivery_attempts a ON a.delivery_run_id=r.delivery_run_id AND a.outcome='DELIVERED'
    JOIN repair_bill_payments p ON p.delivery_attempt_id=a.delivery_attempt_id
    WHERE r.remittance_id=" . $remittanceId . "
      AND (r.expected_amount<>a.cash_received OR r.expected_amount<>p.amount
        OR a.cash_received<>p.amount)")->fetchColumn();
codAssert($detectedCodMismatch === 1,
    'COD reconciliation failed to detect an intentionally inconsistent remittance amount.');
$pdo->prepare('UPDATE delivery_cash_remittances SET expected_amount=? WHERE remittance_id=?')
    ->execute(['125.00',$remittanceId]);

$auditChecks = [
    ['delivery_run','COD_DELIVERED',$run,$courier['user_id']],
];
foreach ($auditChecks as [$entityType,$action,$entityId,$actorId]) {
    $audit = $pdo->prepare('SELECT COUNT(*) FROM audit_events
        WHERE entity_type=? AND action=? AND entity_id=? AND actor_user_id=?');
    $audit->execute([$entityType,$action,$entityId,$actorId]);
    codAssert((int)$audit->fetchColumn() === 1,
        'Missing or incorrectly attributed COD audit event: ' . $action);
}

$closed = $pdo->query('SELECT case_state,closure_outcome FROM repair_tickets WHERE ticket_id=' . $ticket)->fetch();
$handedOver = $pdo->query('SELECT repair_status,custody_state,physical_location_id FROM ticket_devices WHERE ticket_device_id=' . $device)->fetch();
codAssert($closed['case_state'] === 'CLOSED' && $closed['closure_outcome'] === 'ALL_COMPLETED',
    'Successful COD did not close the ticket.');
codAssert($handedOver['repair_status'] === 'COMPLETED' && $handedOver['custody_state'] === 'WITH_CUSTOMER' &&
    $handedOver['physical_location_id'] === null, 'Successful COD did not transfer custody.');
codRefuse(fn() => deliveryRecordAttempt($pdo, $courier['user_id'], $run, 'DELIVERED',
    '', '', 'COD Recipient', 'CUSTOMER', 'yes', '125.00'), 'active delivery queue');

codRefuse(fn() => deliveryReceiveRemittance($pdo, $foreignCashierId, $run,
    '125.00', 'Foreign branch must not receive this remittance.'),
    'completed delivery assigned to your branch');
deliveryReceiveRemittance($pdo, $cashier['user_id'], $run, '124.00', 'PHP 1.00 short on physical count.');
$remittance = $pdo->query('SELECT * FROM delivery_cash_remittances WHERE delivery_run_id=' . $run)->fetch();
codAssert($remittance['remittance_status'] === 'RECEIVED' && $remittance['counted_amount'] === '124.00' &&
    $remittance['variance_reason'] === 'PHP 1.00 short on physical count.',
    'Cashier remittance or variance evidence was not retained.');
deliveryReviewRemittance($pdo, $manager['user_id'], $run, 'Reviewed shortage against the courier handover.');
$remittance = $pdo->query('SELECT remittance_id,remittance_status,received_by_user_id,reviewed_by_user_id
    FROM delivery_cash_remittances WHERE delivery_run_id=' . $run)->fetch();
codAssert($remittance['remittance_status'] === 'REVIEWED' &&
    (int) $remittance['received_by_user_id'] === $cashier['user_id'] &&
    (int) $remittance['reviewed_by_user_id'] === $manager['user_id'],
    'Independent cash receipt and review were not preserved.');
foreach ([
    ['COURIER_CASH_RECEIVED',$cashier['user_id']],
    ['COURIER_CASH_REVIEWED',$manager['user_id']],
] as [$action,$actorId]) {
    $audit = $pdo->prepare("SELECT COUNT(*) FROM audit_events
        WHERE entity_type='delivery_remittance' AND entity_id=? AND action=? AND actor_user_id=?");
    $audit->execute([(int)$remittance['remittance_id'],$action,$actorId]);
    codAssert((int)$audit->fetchColumn() === 1,
        'Missing or incorrectly attributed courier remittance audit event: ' . $action);
}
codRefuse(fn() => deliveryResolveRemittance($pdo, $cashier['user_id'], $run,
    'REPAYMENT_CONFIRMED', 'Cashier cannot decide a discrepancy.'), 'only a branch manager');
codRefuse(fn() => deliveryResolveRemittance($pdo, $foreignManagerId, $run,
    'REPAYMENT_CONFIRMED', 'Foreign branch must not resolve this remittance.'),
    'different assigned manager');
codRefuse(fn() => deliveryResolveRemittance($pdo, $manager['user_id'], $run,
    'VARIANCE_ACCEPTED', 'Shortage must not be silently accepted.'), 'shortage stays unresolved');
codRefuse(fn() => deliveryResolveRemittance($pdo, $manager['user_id'], $run,
    'FOLLOW_UP_REQUIRED', 'Do not close a discrepancy without evidence.'), 'valid discrepancy decision');
deliveryResolveRemittance($pdo, $manager['user_id'], $run,
    'REPAYMENT_CONFIRMED', 'Courier returned the missing PHP 1.00; receipt verified.');
$resolution = $pdo->query('SELECT decision, decision_note FROM delivery_remittance_resolutions
    WHERE remittance_id=' . (int) $remittance['remittance_id'])->fetch();
codAssert($resolution['decision'] === 'REPAYMENT_CONFIRMED' &&
    $resolution['decision_note'] === 'Courier returned the missing PHP 1.00; receipt verified.',
    'Manager discrepancy decision was not retained.');
$audit = $pdo->prepare("SELECT COUNT(*) FROM audit_events
    WHERE entity_type='delivery_remittance' AND entity_id=?
      AND action='COURIER_CASH_DISCREPANCY_DECIDED' AND actor_user_id=?");
$audit->execute([(int)$remittance['remittance_id'],$manager['user_id']]);
codAssert((int)$audit->fetchColumn() === 1,
    'Courier cash discrepancy resolution must have one manager-attributed audit event.');
codRefuse(fn() => deliveryResolveRemittance($pdo, $manager['user_id'], $run,
    'REPAYMENT_CONFIRMED', 'Duplicate decision.'), 'already been recorded');


// Preserve the original COD receipt and reviewed courier remittance during a later refund.
$codBillBefore = cashBillDetails($pdo, $cashier, $bill);
$codCorrectionRequest = cashRequestBillException($pdo, $manager['user_id'], $bill,
    $codBillBefore['version'], 'CORRECTION', '120.00',
    'Corrected an overcharged delivery invoice.', bin2hex(random_bytes(32)), true);
cashDecideBillException($pdo, $independentManager['user_id'], $codCorrectionRequest, true, '');
$codBillCorrected = cashBillDetails($pdo, $cashier, $bill);
codAssert($codBillCorrected['case_state'] === 'CLOSED' &&
    $codBillCorrected['refund_due_cents'] === 500 &&
    $codBillCorrected['balance_cents'] === 0,
    'Post-delivery COD correction did not calculate the PHP 5 refund due.');
$codRefundRequest = cashRequestBillException($pdo, $cashier['user_id'], $bill,
    $codBillCorrected['version'], 'REFUND', '5.00',
    'Returned the corrected COD overpayment.', bin2hex(random_bytes(32)), true);
codRefuse(fn() => cashRequestBillException($pdo, $cashier['user_id'], $bill,
    $codBillCorrected['version'], 'REFUND', '5.00',
    'Duplicate COD refund from a stale screen.', bin2hex(random_bytes(32)), true), 'already pending');
cashDecideBillException($pdo, $independentManager['user_id'], $codRefundRequest, true, '');
$codBillRefunded = cashBillDetails($pdo, $cashier, $bill);
codRefuse(fn() => cashRequestBillException($pdo, $cashier['user_id'], $bill,
    $codBillRefunded['version'], 'REFUND', '0.01',
    'COD refund beyond remaining due.', bin2hex(random_bytes(32)), true), 'exceeds the currently refundable balance');
codAssert($codBillRefunded['refund_due_cents'] === 0 &&
    count($codBillRefunded['payments']) === 1 &&
    $codBillRefunded['payments'][0]['payment_method'] === 'CASH_ON_DELIVERY' &&
    $codBillRefunded['payments'][0]['amount'] === '125.00',
    'Post-delivery refund changed the original COD receipt.');
$remittanceAfterRefund = $pdo->query('SELECT remittance_status,expected_amount,counted_amount
    FROM delivery_cash_remittances WHERE delivery_run_id=' . $run)->fetch();
codAssert($remittanceAfterRefund['remittance_status'] === 'REVIEWED' &&
    $remittanceAfterRefund['expected_amount'] === '125.00' &&
    $remittanceAfterRefund['counted_amount'] === '124.00' &&
    $remittanceAfterRefund['expected_amount'] === '125.00' &&
    $remittanceAfterRefund['counted_amount'] === '124.00',
    'Customer refund changed the separately reviewed courier remittance.');

$returnTicket = codInsert($pdo,
    "INSERT INTO repair_tickets (ticket_code,record_stage,case_state,customer_id,intake_branch_id,
        accountable_branch_id,accepted_by_user_id,arrival_method,intake_date,issued_at,
        terms_accepted,terms_signature_path,terms_signed_at)
     VALUES (?,'ISSUED','OPEN',?,?,?,?,'WALK_IN',UTC_DATE(),UTC_TIMESTAMP(),1,'fixture',UTC_TIMESTAMP())",
    [$token . 'R', $customer, $branch, $branch, $manager['user_id']]);
$returnDevice = codInsert($pdo,
    "INSERT INTO ticket_devices (ticket_id,child_sequence,item_code,device_type_snapshot,reported_symptoms,
        condition_notes,serial_number_snapshot,accessory_checklist_completed,repair_status,custody_state,physical_location_id)
     VALUES (?,1,?,'Laptop','Battery fault','Checked',?,1,'READY_FOR_PICKUP','AT_LOCATION',?)",
    [$returnTicket, $token . '-R1', $token . '-serial-r', $location]);
$returnBill = codInsert($pdo,
    "INSERT INTO repair_bills (ticket_id,version_no,bill_number,bill_status,subtotal,total_amount,
        prepared_by_user_id,issued_at)
     VALUES (?,1,?,'ISSUED',50.00,50.00,?,UTC_TIMESTAMP())",
    [$returnTicket, 'COD-R-' . strtoupper($token), $manager['user_id']]);
$cancelRun = deliveryAssignRun($pdo, $manager['user_id'], $returnTicket, $courier['user_id'],
    'Second private address', 'Return Recipient', '09171111111', 'Cancellation test');
deliveryCancelAssignedRun($pdo, $manager['user_id'], $cancelRun,
    'Customer changed the delivery arrangement before dispatch.', true);
$cancelled = $pdo->query("SELECT r.run_status, i.item_status, d.custody_state
    FROM delivery_runs r
    JOIN delivery_run_items i ON i.delivery_run_id = r.delivery_run_id
    JOIN ticket_devices d ON d.ticket_device_id = i.ticket_device_id
    WHERE r.delivery_run_id = " . $cancelRun)->fetch();
codAssert($cancelled['run_status'] === 'CANCELLED' &&
    $cancelled['item_status'] === 'CANCELLED' && $cancelled['custody_state'] === 'AT_LOCATION',
    'Pre-dispatch cancellation did not release the device while preserving branch custody.');
$returnRun = deliveryAssignRun($pdo, $manager['user_id'], $returnTicket, $courier['user_id'],
    'Second private address', 'Return Recipient', '09171111111', 'Return test');
deliveryDispatchRun($pdo, $courier['user_id'], $returnRun);
deliveryRecordAttempt($pdo, $courier['user_id'], $returnRun, 'CUSTOMER_UNAVAILABLE',
    'Customer unavailable again.', '', '', '', '', '');
deliveryReturnRun($pdo, $manager['user_id'], $returnRun, $location,
    'Courier physically returned the device to the branch bench.', true);
$returned = $pdo->query('SELECT repair_status,custody_state,physical_location_id
    FROM ticket_devices WHERE ticket_device_id=' . $returnDevice)->fetch();
codAssert($returned['repair_status'] === 'READY_FOR_PICKUP' &&
    $returned['custody_state'] === 'AT_LOCATION' &&
    (int) $returned['physical_location_id'] === $location,
    'Failed delivery return did not restore branch custody.');
codAssert((int) $pdo->query('SELECT COUNT(*) FROM repair_bill_payments WHERE bill_id=' . $returnBill)->fetchColumn() === 0,
    'Failed delivery return unexpectedly created a COD payment.');
codAssert((int) $pdo->query('SELECT COUNT(*) FROM delivery_cash_remittances WHERE delivery_run_id=' . $returnRun)->fetchColumn() === 0,
    'Failed delivery return unexpectedly created a cash remittance.');

// After physical return, normal counter settlement and later bill correction/refund may resume.
$staleReturnBill = cashBillDetails($pdo, $cashier, $returnBill);
cashRecordPayment($pdo, $cashier['user_id'], $returnBill, $staleReturnBill['version'],
    '50.00', bin2hex(random_bytes(32)));
$paidReturnBill = cashBillDetails($pdo, $cashier, $returnBill);
codRefuse(fn() => cashRequestBillException($pdo, $manager['user_id'], $returnBill,
    $staleReturnBill['version'], 'CORRECTION', '40.00',
    'Stale correction after counter payment.', bin2hex(random_bytes(32)), true), 'bill changed');
$returnCorrectionRequest = cashRequestBillException($pdo, $manager['user_id'], $returnBill,
    $paidReturnBill['version'], 'CORRECTION', '40.00',
    'Corrected charge after failed delivery return.', bin2hex(random_bytes(32)), true);
cashDecideBillException($pdo, $independentManager['user_id'], $returnCorrectionRequest, true, '');
$correctedReturnBill = cashBillDetails($pdo, $cashier, $returnBill);
codAssert($correctedReturnBill['refund_due_cents'] === 1000 &&
    $correctedReturnBill['balance_cents'] === 0,
    'Post-return bill correction did not calculate the PHP 10 refund due.');
$returnRefundRequest = cashRequestBillException($pdo, $cashier['user_id'], $returnBill,
    $correctedReturnBill['version'], 'REFUND', '10.00',
    'Returned excess counter payment.', bin2hex(random_bytes(32)), true);
codRefuse(fn() => cashRequestBillException($pdo, $cashier['user_id'], $returnBill,
    $correctedReturnBill['version'], 'REFUND', '10.00',
    'Duplicate refund from stale screen.', bin2hex(random_bytes(32)), true), 'already pending');
cashDecideBillException($pdo, $independentManager['user_id'], $returnRefundRequest, true, '');
$refundedReturnBill = cashBillDetails($pdo, $cashier, $returnBill);
codRefuse(fn() => cashRequestBillException($pdo, $cashier['user_id'], $returnBill,
    $refundedReturnBill['version'], 'REFUND', '0.01',
    'Refund beyond remaining due.', bin2hex(random_bytes(32)), true), 'exceeds the currently refundable balance');
codAssert($refundedReturnBill['refund_due_cents'] === 0 &&
    count($refundedReturnBill['payments']) === 1 &&
    $refundedReturnBill['payments'][0]['amount'] === '50.00',
    'Refund rewrote the original cash receipt or left a refund due.');
$stillAtBranch = $pdo->query('SELECT custody_state,physical_location_id FROM ticket_devices WHERE ticket_device_id=' .
    $returnDevice)->fetch();
codAssert($stillAtBranch['custody_state'] === 'AT_LOCATION' &&
    (int) $stillAtBranch['physical_location_id'] === $location,
    'Financial correction/refund changed physical device custody.');

// An overage is a separate physical discrepancy: only an independent manager may accept it.
$overTicket = codInsert($pdo,
    "INSERT INTO repair_tickets (ticket_code,record_stage,case_state,customer_id,intake_branch_id,
        accountable_branch_id,accepted_by_user_id,arrival_method,intake_date,issued_at,
        terms_accepted,terms_signature_path,terms_signed_at)
     VALUES (?,'ISSUED','OPEN',?,?,?,?,'WALK_IN',UTC_DATE(),UTC_TIMESTAMP(),1,'fixture',UTC_TIMESTAMP())",
    [$token . 'O', $customer, $branch, $branch, $manager['user_id']]);
$overDevice = codInsert($pdo,
    "INSERT INTO ticket_devices (ticket_id,child_sequence,item_code,device_type_snapshot,reported_symptoms,
        condition_notes,serial_number_snapshot,accessory_checklist_completed,repair_status,custody_state,physical_location_id)
     VALUES (?,1,?,'Laptop','Power fault','Checked',?,1,'READY_FOR_PICKUP','AT_LOCATION',?)",
    [$overTicket, $token . '-O1', $token . '-serial-o', $location]);
$overBill = codInsert($pdo,
    "INSERT INTO repair_bills (ticket_id,version_no,bill_number,bill_status,subtotal,total_amount,
        prepared_by_user_id,issued_at)
     VALUES (?,1,?,'ISSUED',125.00,125.00,?,UTC_TIMESTAMP())",
    [$overTicket, 'COD-O-' . strtoupper($token), $manager['user_id']]);
$overRun = deliveryAssignRun($pdo, $manager['user_id'], $overTicket, $courier['user_id'],
    'Third private address', 'Overage Recipient', '09172222222', 'Overage review');
deliveryDispatchRun($pdo, $courier['user_id'], $overRun);
deliveryRecordAttempt($pdo, $courier['user_id'], $overRun, 'DELIVERED',
    '', 'Your repaired device was delivered.', 'Overage Recipient', 'CUSTOMER', 'yes', '125.00');
deliveryReceiveRemittance($pdo, $cashier['user_id'], $overRun, '126.00',
    'PHP 1.00 excess physically counted and recorded.');
deliveryReviewRemittance($pdo, $manager['user_id'], $overRun,
    'Independently checked the counted cash against the courier handover.');
codRefuse(fn() => deliveryResolveRemittance($pdo, $manager['user_id'], $overRun,
    'REPAYMENT_CONFIRMED', 'No shortage exists.'), 'only valid for a cash shortage');
codRefuse(fn() => deliveryResolveRemittance($pdo, $cashier['user_id'], $overRun,
    'VARIANCE_ACCEPTED', 'Cashier cannot approve own cash count.'), 'only a branch manager');
deliveryResolveRemittance($pdo, $manager['user_id'], $overRun,
    'VARIANCE_ACCEPTED', 'Manager physically verified the PHP 1.00 overage.');
$overResolution = $pdo->query('SELECT decision, decision_note FROM delivery_remittance_resolutions
    WHERE remittance_id = (SELECT remittance_id FROM delivery_cash_remittances
        WHERE delivery_run_id = ' . (int) $overRun . ')')->fetch();
codAssert($overResolution['decision'] === 'VARIANCE_ACCEPTED' &&
    $overResolution['decision_note'] === 'Manager physically verified the PHP 1.00 overage.',
    'Overage acceptance evidence was not retained.');
$overAccounting = $pdo->query('SELECT
        (SELECT COUNT(*) FROM repair_bill_payments WHERE bill_id = ' . (int) $overBill . ') AS payment_count,
        (SELECT COALESCE(SUM(amount), 0) FROM repair_bill_payments WHERE bill_id = ' . (int) $overBill . ') AS payment_total,
        (SELECT total_amount FROM repair_bills WHERE bill_id = ' . (int) $overBill . ') AS bill_total,
        (SELECT expected_amount FROM delivery_cash_remittances WHERE delivery_run_id = ' . (int) $overRun . ') AS expected_cash,
        (SELECT counted_amount FROM delivery_cash_remittances WHERE delivery_run_id = ' . (int) $overRun . ') AS counted_cash')->fetch();
codAssert((int) $overAccounting['payment_count'] === 1 &&
    $overAccounting['payment_total'] === '125.00' &&
    $overAccounting['bill_total'] === '125.00' &&
    $overAccounting['expected_cash'] === '125.00' &&
    $overAccounting['counted_cash'] === '126.00',
    'Overage decision changed the original payment, bill, expected cash or physical count.');
codRefuse(fn() => deliveryResolveRemittance($pdo, $manager['user_id'], $overRun,
    'VARIANCE_ACCEPTED', 'Duplicate overage decision.'), 'already been recorded');

echo "PASS: COD delivery, failed physical return, post-return correction/refund, stale-write and custody safeguards.\n";
