<?php
// CI trigger: exercise latest stocktake privacy and maker-checker concurrency regression.
// Maker-checker regression mode covers concurrent requests, approvals, stale state, rollback, supplier-review separation and private stocktake denial.
// Unauthorized inventory history and count workspaces must fail without branch-detail disclosure.
declare(strict_types=1);

// Run after loading the RepairTrack schema into a disposable repairtrack_test_* database.
// Each run creates a separate branch, two cashier accounts and one repair ticket.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/payments/repository.php';
require_once __DIR__ . '/../app/intake/evidence.php';

$pdo = getPDO();
if (!str_starts_with((string) $pdo->query('SELECT DATABASE()')->fetchColumn(), 'repairtrack_test_')) {
    throw new RuntimeException('Select a disposable repairtrack_test_* database first.');
}

function insertFixture(PDO $pdo, string $sql, array $values): int
{
    $pdo->prepare($sql)->execute($values);
    return (int) $pdo->lastInsertId();
}

function expectResult(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

// Service-level checks must honor the canonical capability matrix, including legacy aliases.
expectResult(cashCanOpen(['role' => 'MANAGER']), 'Branch Manager must be able to open billing to issue bills.');
expectResult(cashCanOpen(['role' => 'INTAKE_AGENT']), 'Legacy Intake Agent must map to Front Desk billing access.');
expectResult(cashCanOpen(['role' => 'CASHIER']), 'Legacy Cashier must map to Front Desk billing access.');
expectResult(!cashCanOpen(['role' => 'ADMIN']), 'Super Admin must not inherit branch cash-desk access.');
expectResult(!cashCanOpen(['role' => 'SUPER_ADMIN']), 'Canonical Super Admin must not inherit branch cash-desk access.');
expectResult(!cashCanCollect(['role' => 'BRANCH_MANAGER']), 'Branch Manager cannot collect counter cash or complete pickup.');
expectResult(cashCanCollect(['role' => 'FRONT_DESK']), 'Front Desk can collect counter cash and complete pickup.');
expectResult(rtRoleHasCapability('MANAGER', 'billing.issue'), 'Legacy manager must retain final-bill issue capability.');
expectResult(!rtRoleHasCapability('MANAGER', 'billing.payment.record'), 'Branch Manager must not record counter payments.');
expectResult(!rtRoleHasCapability('MANAGER', 'billing.pickup.complete'), 'Branch Manager must not complete counter pickup.');
expectResult(rtRoleHasCapability('CASHIER', 'billing.payment.record'), 'Legacy cashier must retain Front Desk payment capability.');
expectResult(rtRoleHasCapability('INTAKE_AGENT', 'billing.pickup.complete'), 'Legacy intake agent must retain Front Desk pickup capability.');
expectResult(!rtRoleHasCapability('ADMIN', 'billing.issue'), 'Super Admin must not issue branch bills.');

function expectRefusal(callable $action, string $reason): void
{
    try {
        $action();
    } catch (DomainException $error) {
        expectResult(str_contains($error->getMessage(), $reason), $error->getMessage());
        return;
    }
    throw new RuntimeException('Expected refusal: ' . $reason);
}

$run = bin2hex(random_bytes(5));
$branch = insertFixture($pdo, 'INSERT INTO branches (branch_code,branch_name) VALUES (?,?)',
    [$run, 'Pickup test branch']);
$location = insertFixture($pdo,
    "INSERT INTO storage_locations (branch_id,location_code,location_name) VALUES (?,'BENCH','Bench')", [$branch]);

$browserFixture = in_array('--browser-fixture', $argv, true);
$password = $browserFixture ? bin2hex(random_bytes(20)) : '';
$hash = $browserFixture ? password_hash($password, PASSWORD_DEFAULT) : 'unused';
$staff = [];
$roles = ['MANAGER', 'CASHIER', 'CASHIER'];
if (in_array('--concurrency', $argv, true) || in_array('--stock-pilot', $argv, true) ||
    in_array('--stock-operations', $argv, true) || in_array('--parts-transfer', $argv, true) ||
    in_array('--parts-loss', $argv, true) || in_array('--parts-recovery', $argv, true) || in_array('--stock-evidence', $argv, true) || in_array('--stock-valuation', $argv, true) ||
    in_array('--part-costs', $argv, true) || in_array('--stocktaking', $argv, true)) {
    $roles[] = 'MANAGER';
    $roles[] = 'TECHNICIAN';
}
if ($browserFixture) {
    $roles = array_merge($roles, ['ADMIN', 'INTAKE_AGENT', 'TECHNICIAN', 'COURIER', 'VIEWER']);
}
$emails = [];
$destinationManagerMode = array_intersect($argv, [
    '--parts-transfer', '--parts-loss', '--parts-recovery', '--stock-evidence',
    '--stock-valuation', '--part-costs',
]) !== [];
foreach ($roles as $index => $role) {
    $emails[strtolower($role)] ??= "$run-$index@example.test";
    $id = insertFixture($pdo,
        'INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,?)',
        ['Test ' . $role, "$run-$index@example.test", $hash, $role]);
    // Super Admin is platform-scoped, never a branch assignee. In transfer/exception
    // fixtures the second Branch Manager is reserved for the receiving branch.
    $isReceivingManager = $destinationManagerMode && $index === 3 && $role === 'MANAGER';
    if ($role !== 'ADMIN' && !$isReceivingManager) {
        $pdo->prepare('INSERT INTO user_branch_assignments (user_id,branch_id) VALUES (?,?)')->execute([$id,$branch]);
    }
    $staff[] = ['user_id' => $id, 'role' => $role];
}
[$manager,$first,$second] = $staff;
$independentManagerId = 0;
if (!$browserFixture) {
    $independentManagerId = insertFixture($pdo,
        "INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,'MANAGER')",
        ['Independent Branch Manager', "$run-independent-manager@example.test", $hash]);
    $pdo->prepare('INSERT INTO user_branch_assignments (user_id,branch_id) VALUES (?,?)')
        ->execute([$independentManagerId, $branch]);
}
$customer = insertFixture($pdo, 'INSERT INTO customers (full_name,normalized_name) VALUES (?,?)',
    ['Pickup Test','pickup test']);
$ticket = insertFixture($pdo,
    "INSERT INTO repair_tickets (ticket_code,record_stage,case_state,customer_id,intake_branch_id,
        accountable_branch_id,accepted_by_user_id,arrival_method,intake_date,issued_at,
        terms_accepted,terms_signature_path,terms_signed_at)
     VALUES (?,'ISSUED','OPEN',?,?,?,?,'WALK_IN',UTC_DATE(),UTC_TIMESTAMP(),1,'fixture',UTC_TIMESTAMP())",
    [$run,$customer,$branch,$branch,$manager['user_id']]);
$device = insertFixture($pdo,
    "INSERT INTO ticket_devices (ticket_id,child_sequence,item_code,device_type_snapshot,reported_symptoms,
        condition_notes,serial_number_snapshot,accessory_checklist_completed,repair_status,custody_state,physical_location_id)
     VALUES (?,1,?,'Laptop','Charging fault','Checked',?,1,'READY_FOR_PICKUP','AT_LOCATION',?)",
    [$ticket,$run.'-01',$run,$location]);
$quote = insertFixture($pdo,
    "INSERT INTO repair_quotes (ticket_device_id,version_no,quote_status,labor_amount,total_amount,prepared_by_user_id,decision,decision_source,decided_at)
     VALUES (?,1,'APPROVED',100,100,?,'APPROVED','STAFF_RECORDED',UTC_TIMESTAMP())", [$device,$manager['user_id']]);
$pdo->prepare("INSERT INTO repair_quote_items (quote_id,item_type,description,quantity,unit_price,line_total)
    VALUES (?,'LABOR','Charging repair',1,100,100)")->execute([$quote]);

if (in_array('--financial-exceptions', $argv, true)) {
    $exceptionCustomer = insertFixture($pdo,
        'INSERT INTO customers (full_name,normalized_name) VALUES (?,?)',
        ['Exception workflow customer', 'exception workflow customer']);
    $exceptionTicket = insertFixture($pdo,
        "INSERT INTO repair_tickets (ticket_code,record_stage,case_state,customer_id,intake_branch_id,
            accountable_branch_id,accepted_by_user_id,arrival_method,intake_date,issued_at,
            terms_accepted,terms_signature_path,terms_signed_at)
         VALUES (?,'ISSUED','OPEN',?,?,?,?,'WALK_IN',UTC_DATE(),UTC_TIMESTAMP(),1,'fixture',UTC_TIMESTAMP())",
        [$run . '-EXCEPTION', $exceptionCustomer, $branch, $branch, $manager['user_id']]);
    $exceptionDevice = insertFixture($pdo,
        "INSERT INTO ticket_devices (ticket_id,child_sequence,item_code,device_type_snapshot,reported_symptoms,
            condition_notes,serial_number_snapshot,accessory_checklist_completed,repair_status,custody_state,physical_location_id)
         VALUES (?,1,?,'Laptop','Exception workflow test','Checked',?,1,'READY_FOR_PICKUP','AT_LOCATION',?)",
        [$exceptionTicket, $run . '-EX-01', $run . '-EX-SN', $location]);
    $exceptionQuote = insertFixture($pdo,
        "INSERT INTO repair_quotes (ticket_device_id,version_no,quote_status,labor_amount,total_amount,prepared_by_user_id,decision,decision_source,decided_at)
         VALUES (?,1,'APPROVED',75,75,?,'APPROVED','STAFF_RECORDED',UTC_TIMESTAMP())", [$exceptionDevice, $manager['user_id']]);
    $pdo->prepare("INSERT INTO repair_quote_items (quote_id,item_type,description,quantity,unit_price,line_total)
        VALUES (?,'LABOR','Exception workflow fixture repair',1,75,75)")->execute([$exceptionQuote]);
    $exceptionTicketVersion = cashTicketVersion(cashPageTicket($pdo, $manager, $exceptionTicket));
    $voidBill = cashIssueFinalBill($pdo, $manager['user_id'], $exceptionTicket, $exceptionTicketVersion);
    $makeActor = static function (string $role, int $assignedBranch) use ($pdo, $run): int {
        $email = $run . '-' . strtolower($role) . '-' . bin2hex(random_bytes(3)) . '@example.test';
        $id = insertFixture($pdo,
            'INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,?)',
            ['Exception ' . $role, $email, 'unused', $role]);
        $pdo->prepare('INSERT INTO user_branch_assignments (user_id,branch_id) VALUES (?,?)')
            ->execute([$id, $assignedBranch]);
        return $id;
    };
    $makerManager = $makeActor('BRANCH_MANAGER', $branch);
    $checkerManager = $makeActor('BRANCH_MANAGER', $branch);
    $frontDesk = $makeActor('FRONT_DESK', $branch);
    $superAdmin = $makeActor('SUPER_ADMIN', $branch);
    $otherBranch = insertFixture($pdo,
        'INSERT INTO branches (branch_code,branch_name) VALUES (?,?)',
        [$run . '-OTHER', 'Exception isolation branch']);
    $otherManager = $makeActor('BRANCH_MANAGER', $otherBranch);

    $voidRecord = cashBillDetails($pdo, $first, $voidBill);
    $makerNonce = bin2hex(random_bytes(32));
    $makerRequest = cashRequestBillException(
        $pdo, $makerManager, $voidBill, $voidRecord['version'], 'VOID', null,
        'Duplicate bill created during counter review.', $makerNonce, true,
    );
    expectRefusal(
        fn() => cashDecideBillException($pdo, $makerManager, $makerRequest, true, ''),
        'requester cannot approve',
    );
    expectRefusal(
        fn() => cashDecideBillException($pdo, $otherManager, $makerRequest, true, ''),
        'unavailable or outside',
    );
    expectRefusal(
        fn() => cashDecideBillException($pdo, $superAdmin, $makerRequest, true, ''),
        'Only an assigned Branch Manager',
    );
    expectResult(
        cashDecideBillException($pdo, $checkerManager, $makerRequest, true, 'Verified duplicate bill. ') === 'APPROVED',
        'Independent same-branch Branch Manager should approve and execute the void.',
    );
    expectResult(
        cashRequestBillException(
            $pdo, $makerManager, $voidBill, $voidRecord['version'], 'VOID', null,
            'Duplicate bill created during counter review.', $makerNonce, true,
        ) === $makerRequest,
        'An identical nonce retry must return the existing request after execution.',
    );
    expectResult(
        cashBillDetails($pdo, $first, $voidBill)['bill_status'] === 'VOIDED',
        'Approved exception must void the bill.',
    );
    foreach ([
        ['repair_bill_exception','BILL_EXCEPTION_REQUESTED',$makerRequest,$makerManager],
        ['repair_bill_exception','BILL_EXCEPTION_APPROVED',$makerRequest,$checkerManager],
        ['repair_bill','BILL_VOIDED',$voidBill,$checkerManager],
    ] as [$entityType,$action,$entityId,$actorId]) {
        $audit = $pdo->prepare('SELECT COUNT(*) FROM audit_events
            WHERE entity_type=? AND action=? AND entity_id=? AND actor_user_id=?');
        $audit->execute([$entityType,$action,$entityId,$actorId]);
        expectResult((int)$audit->fetchColumn() === 1,
            'Missing or incorrectly attributed financial exception audit event: ' . $action);
    }

    // Reissue the same still-open ticket after its prior bill was voided. This
    // protects the full replacement path, not merely the void state transition.
    $replacementTicket = cashPageTicket($pdo, $manager, $exceptionTicket);
    $replacementVersion = cashTicketVersion($replacementTicket);
    $replacementBill = cashIssueFinalBill(
        $pdo, $manager['user_id'], $exceptionTicket, $replacementVersion,
    );
    expectResult($replacementBill !== $voidBill,
        'A replacement bill must receive a new bill ID after an approved void.');
    expectResult(cashBillDetails($pdo, $first, $voidBill)['bill_status'] === 'VOIDED',
        'Issuing a replacement must not reactivate or overwrite the original voided bill.');
    expectResult(cashBillDetails($pdo, $first, $replacementBill)['bill_status'] === 'ISSUED',
        'Replacement bill must be issued as a separate bill record.');

    $primaryVersion = cashTicketVersion(cashPageTicket($pdo, $manager, $ticket));
    $primaryBill = cashIssueFinalBill($pdo, $manager['user_id'], $ticket, $primaryVersion);
    $primaryRecord = cashBillDetails($pdo, $first, $primaryBill);
    expectRefusal(
        fn() => cashRequestBillException(
            $pdo, $superAdmin, $primaryBill, $primaryRecord['version'], 'VOID', null,
            'Unauthorized governance request.', bin2hex(random_bytes(32)), true,
        ),
        'cannot request',
    );
    $frontNonce = bin2hex(random_bytes(32));
    $frontRequest = cashRequestBillException(
        $pdo, $frontDesk, $primaryBill, $primaryRecord['version'], 'VOID', null,
        'Customer record was duplicated.', $frontNonce, true,
    );

    $pendingQueue = cashPendingBillExceptions($pdo, ['user_id' => $checkerManager, 'role' => 'BRANCH_MANAGER']);
    expectResult(
        count(array_filter($pendingQueue, static fn(array $row): bool =>
            (int) $row['request_id'] === $frontRequest)) === 1,
        'Assigned Branch Manager should see another staff member’s pending request.',
    );
    expectResult(
        cashBillExceptionForReview($pdo, ['user_id' => $checkerManager, 'role' => 'BRANCH_MANAGER'], $frontRequest)['requester_name'] !== '',
        'Assigned Branch Manager should be able to open the scoped pending request.',
    );
    expectResult(
        cashPendingBillExceptions($pdo, ['user_id' => $otherManager, 'role' => 'BRANCH_MANAGER']) === [],
        'A Branch Manager in another branch must not see this pending request.',
    );
    expectRefusal(
        fn() => cashBillExceptionForReview($pdo, ['user_id' => $otherManager, 'role' => 'BRANCH_MANAGER'], $frontRequest),
        'outside your assigned branches',
    );
    expectRefusal(
        fn() => cashPendingBillExceptions($pdo, ['user_id' => $frontDesk, 'role' => 'FRONT_DESK']),
        'Only a Branch Manager',
    );
    expectRefusal(
        fn() => cashRequestBillException(
            $pdo, $frontDesk, $primaryBill, $primaryRecord['version'], 'VOID', null,
            'Second pending request.', bin2hex(random_bytes(32)), true,
        ),
        'already pending',
    );
    cashRecordPayment(
        $pdo, $first['user_id'], $primaryBill, $primaryRecord['version'], '1.00',
        bin2hex(random_bytes(32)),
    );
    expectResult(
        cashDecideBillException($pdo, $checkerManager, $frontRequest, true, '') === 'STALE',
        'A bill changed after submission must close as STALE without executing the void.',
    );
    expectResult(
        cashBillDetails($pdo, $first, $primaryBill)['bill_status'] === 'ISSUED',
        'A stale request must not mutate the bill.',
    );
    $staleAudit = $pdo->prepare("SELECT COUNT(*) FROM audit_events
        WHERE entity_type='repair_bill_exception' AND entity_id=?
          AND action='BILL_EXCEPTION_STALE' AND actor_user_id=?");
    $staleAudit->execute([$frontRequest,$checkerManager]);
    expectResult((int)$staleAudit->fetchColumn() === 1,
        'A stale financial exception must have one checker-attributed audit event.');

    $afterStale = cashBillDetails($pdo, $first, $primaryBill);
    $correctionNonce = bin2hex(random_bytes(32));
    $correctionRequest = cashRequestBillException(
        $pdo, $makerManager, $primaryBill, $afterStale['version'], 'CORRECTION', '0.50',
        'Corrected final total after review.', $correctionNonce, true,
    );
    expectResult(
        cashDecideBillException($pdo, $checkerManager, $correctionRequest, true, '') === 'APPROVED',
        'Independent Branch Manager should approve and execute a paid-bill correction.',
    );
    $correctionChange = $pdo->prepare(
        "SELECT change_type, amount, actor_user_id FROM repair_bill_changes
         WHERE bill_id = ? ORDER BY bill_change_id DESC LIMIT 1",
    );
    $correctionChange->execute([$primaryBill]);
    $correctionRow = $correctionChange->fetch();
    expectResult(
        $correctionRow && $correctionRow['change_type'] === 'CORRECTION' &&
        $correctionRow['amount'] === '0.50' &&
        (int) $correctionRow['actor_user_id'] === $checkerManager,
        'Correction ledger must record the checker as the executor.',
    );
    expectRefusal(
        fn() => cashDecideBillException($pdo, $checkerManager, $correctionRequest, true, ''),
        'no longer pending',
    );

    $afterCorrection = cashBillDetails($pdo, $first, $primaryBill);
    expectResult((int) $afterCorrection['refund_due_cents'] === 50, 'Correction should expose the 0.50 overpayment.');
    expectRefusal(
        fn() => cashRequestBillException(
            $pdo, $frontDesk, $primaryBill, $afterCorrection['version'], 'REFUND', '0.51',
            'Over the remaining refundable balance.', bin2hex(random_bytes(32)), true,
        ),
        'exceeds the currently refundable balance',
    );
    $refundNonce = bin2hex(random_bytes(32));
    $refundRequest = cashRequestBillException(
        $pdo, $frontDesk, $primaryBill, $afterCorrection['version'], 'REFUND', '0.25',
        'Partial approved refund.', $refundNonce, true,
    );

    // Force the final audit insert to fail after the ledger and request updates.
    // The approval transaction must roll every write back to PENDING.
    $trigger = 'rt_exception_audit_fail_' . substr($run, 0, 8);
    $pdo->exec("CREATE TRIGGER $trigger BEFORE INSERT ON audit_events FOR EACH ROW
        BEGIN
            IF NEW.action = 'BILL_EXCEPTION_APPROVED' THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'injected financial exception audit failure';
            END IF;
        END");
    $beforeChangeCount = (int) $pdo->query(
        'SELECT COUNT(*) FROM repair_bill_changes WHERE bill_id = ' . (int) $primaryBill,
    )->fetchColumn();
    try {
        cashDecideBillException($pdo, $checkerManager, $refundRequest, true, '');
        throw new RuntimeException('Expected injected audit failure during refund approval.');
    } catch (PDOException $error) {
        expectResult(str_contains($error->getMessage(), 'injected financial exception audit failure'),
            'Unexpected failure while testing atomic rollback: ' . $error->getMessage());
    } finally {
        $pdo->exec("DROP TRIGGER IF EXISTS $trigger");
    }
    $requestStatus = $pdo->prepare(
        'SELECT status FROM repair_bill_exception_requests WHERE request_id = ?',
    );
    $requestStatus->execute([$refundRequest]);
    expectResult($requestStatus->fetchColumn() === 'PENDING', 'Failed approval must roll back the request decision.');
    expectResult(
        (int) $pdo->query('SELECT COUNT(*) FROM repair_bill_changes WHERE bill_id = ' . (int) $primaryBill)
            ->fetchColumn() === $beforeChangeCount,
        'Failed approval must roll back the refund ledger insert.',
    );

    expectResult(
        cashDecideBillException($pdo, $checkerManager, $refundRequest, true, '') === 'APPROVED',
        'Refund approval should succeed after the injected audit failure is removed.',
    );
    $afterRefund = cashBillDetails($pdo, $first, $primaryBill);
    expectResult((int) $afterRefund['refunded_cents'] === 25, 'Approved refund must be reflected in bill history.');

    $rejectRequest = cashRequestBillException(
        $pdo, $frontDesk, $primaryBill, $afterRefund['version'], 'REFUND', '0.25',
        'Request the remaining refund for rejection test.', bin2hex(random_bytes(32)), true,
    );
    $changesBeforeReject = (int) $pdo->query(
        'SELECT COUNT(*) FROM repair_bill_changes WHERE bill_id = ' . (int) $primaryBill,
    )->fetchColumn();
    expectRefusal(
        fn() => cashDecideBillException($pdo, $checkerManager, $rejectRequest, false, ''),
        'rejection reason',
    );
    expectResult(
        cashDecideBillException($pdo, $checkerManager, $rejectRequest, false, 'Refund evidence was insufficient.') === 'REJECTED',
        'A reasoned rejection should close the request.',
    );
    expectResult(
        (int) $pdo->query('SELECT COUNT(*) FROM repair_bill_changes WHERE bill_id = ' . (int) $primaryBill)
            ->fetchColumn() === $changesBeforeReject,
        'Rejected requests must not create a financial ledger mutation.',
    );

    require_once __DIR__ . '/checkout-concurrency.php';
    $makerTwo = $makeActor('FRONT_DESK', $branch);
    $raceTicket = insertFixture($pdo,
        "INSERT INTO repair_tickets (ticket_code,record_stage,case_state,customer_id,intake_branch_id,
            accountable_branch_id,accepted_by_user_id,arrival_method,intake_date,issued_at,
            terms_accepted,terms_signature_path,terms_signed_at)
         VALUES (?,'ISSUED','OPEN',?,?,?,?,'WALK_IN',UTC_DATE(),UTC_TIMESTAMP(),1,'fixture',UTC_TIMESTAMP())",
        [$run . '-RACE', $customer, $branch, $branch, $manager['user_id']]);
    $raceDevice = insertFixture($pdo,
        "INSERT INTO ticket_devices (ticket_id,child_sequence,item_code,device_type_snapshot,reported_symptoms,
            condition_notes,serial_number_snapshot,accessory_checklist_completed,repair_status,custody_state,physical_location_id)
         VALUES (?,1,?,'Laptop','Exception concurrency test','Checked',?,1,'READY_FOR_PICKUP','AT_LOCATION',?)",
        [$raceTicket, $run . '-RACE-01', $run . '-RACE-SN', $location]);
    $raceQuote = insertFixture($pdo,
        "INSERT INTO repair_quotes (ticket_device_id,version_no,quote_status,labor_amount,total_amount,prepared_by_user_id,decision,decision_source,decided_at)
         VALUES (?,1,'APPROVED',60,60,?,'APPROVED','STAFF_RECORDED',UTC_TIMESTAMP())", [$raceDevice, $manager['user_id']]);
    $pdo->prepare("INSERT INTO repair_quote_items (quote_id,item_type,description,quantity,unit_price,line_total)
        VALUES (?,'LABOR','Concurrency fixture repair',1,60,60)")->execute([$raceQuote]);
    $raceTicketVersion = cashTicketVersion(cashPageTicket($pdo, $manager, $raceTicket));
    $raceBill = cashIssueFinalBill($pdo, $manager['user_id'], $raceTicket, $raceTicketVersion);
    $raceBillRecord = cashBillDetails($pdo, $first, $raceBill);
    $raceReason = 'Duplicate bill request concurrency test.';
    $raceResults = raceCheckout('exception-request', [
        [
            'user_id' => $frontDesk,
            'target_id' => $raceBill,
            'item_id' => $raceBillRecord['version'],
            'technician_id' => json_encode([
                'action' => 'VOID', 'amount' => null, 'reason' => $raceReason,
                'nonce' => bin2hex(random_bytes(32)),
            ], JSON_THROW_ON_ERROR),
        ],
        [
            'user_id' => $makerTwo,
            'target_id' => $raceBill,
            'item_id' => $raceBillRecord['version'],
            'technician_id' => json_encode([
                'action' => 'VOID', 'amount' => null, 'reason' => $raceReason,
                'nonce' => bin2hex(random_bytes(32)),
            ], JSON_THROW_ON_ERROR),
        ],
    ], $raceBill, $raceBillRecord['version']);
    $acceptedRequests = array_values(array_filter(
        $raceResults, static fn(string $result): bool => str_starts_with($result, 'ok:'),
    ));
    expectResult(
        count($acceptedRequests) === 1 && count(array_filter(
            $raceResults, static fn(string $result): bool => str_contains($result, 'already pending'),
        )) === 1,
        'Concurrent makers must create exactly one pending request: ' . implode(' / ', $raceResults),
    );
    preg_match('/^ok:([0-9]+)$/D', $acceptedRequests[0], $requestMatch);
    $raceRequestId = (int) $requestMatch[1];
    $approvalResults = raceCheckout('exception-approve', [
        ['user_id' => $makerManager],
        ['user_id' => $checkerManager],
    ], $raceRequestId, 'approve');
    expectResult(
        count(array_filter($approvalResults, static fn(string $result): bool => $result === 'APPROVED')) === 1 &&
        count(array_filter($approvalResults, static fn(string $result): bool => str_contains($result, 'no longer pending'))) === 1,
        'Concurrent checkers must execute exactly one approval: ' . implode(' / ', $approvalResults),
    );
    expectResult(
        cashBillDetails($pdo, $first, $raceBill)['bill_status'] === 'VOIDED',
        'Concurrent approval race did not leave the bill voided exactly once.',
    );
    echo "PASS: financial exception maker/checker, branch isolation, void/correction/refund, rejection, idempotency, stale-state, rollback and concurrency controls.\\n";
    exit();
}

if (in_array('--stock-pilot', $argv, true)) {
    require __DIR__ . '/stock-pilot.php';
    exit();
}
if (in_array('--stock-operations', $argv, true)) {
    require __DIR__ . '/stock-quarantine.php';
    exit();
}
if (in_array('--parts-transfer', $argv, true)) {
    require __DIR__ . '/parts-transfer.php';
    exit();
}
if (in_array('--parts-loss', $argv, true)) {
    require __DIR__ . '/parts-loss.php';
    exit();
}
if (in_array('--parts-recovery', $argv, true)) {
    require __DIR__ . '/parts-recovery.php';
    exit();
}
if (in_array('--stock-evidence', $argv, true)) {
    require __DIR__ . '/stock-evidence.php';
    exit();
}
if (in_array('--stock-valuation', $argv, true)) {
    require __DIR__ . '/stock-valuation.php';
    exit();
}
if (in_array('--part-costs', $argv, true)) {
    require __DIR__ . '/part-acquisition-costs.php';
    exit();
}
if (in_array('--stocktaking', $argv, true)) {
    require __DIR__ . '/stocktaking.php';
    exit();
}
if (in_array('--concurrency', $argv, true)) {
    require __DIR__ . '/checkout-concurrency.php';
    testCheckoutRaces($pdo, $ticket, $device, $staff);
    exit();
}

// Stream these temporary credentials to the browser runner, outside the web root.
if ($browserFixture) {
    $part = insertFixture($pdo, 'INSERT INTO parts (sku,part_name) VALUES (?,?)', [$run,'Demo SSD']);
    stockRun($pdo, 'INSERT INTO branch_inventory (branch_id,part_id,quantity_on_hand) VALUES (?,?,1)', [$branch,$part]);
    $stockPart = insertFixture($pdo,'INSERT INTO parts (sku,part_name) VALUES (?,?)',
        [$run.'-BAT','Quarantine test battery']);
    stockRun($pdo,'INSERT INTO branch_inventory (branch_id,part_id,quantity_on_hand) VALUES (?,?,3)',
        [$branch,$stockPart]);
    // A dedicated SKU is reserved for the Phase 3 browser suite so preceding
    // payment/transfer journeys cannot consume its stock or create cost history.
    $phase3StockPart = insertFixture($pdo,'INSERT INTO parts (sku,part_name) VALUES (?,?)',
        [$run.'-P3','Phase Three browser audit part']);
    stockRun($pdo,'INSERT INTO branch_inventory (branch_id,part_id,quantity_on_hand) VALUES (?,?,3)',
        [$branch,$phase3StockPart]);
    // A distinct Branch Manager owns the receiving branch; Super Admin remains
    // platform-only and is never granted operational branch membership.
    $transferBranch = insertFixture($pdo,
        'INSERT INTO branches (branch_code,branch_name) VALUES (?,?)',
        [$run.'-RECV','Browser receiving branch']);
    $receivingManagerEmail = "$run-receiving-manager@example.test";
    $receivingManagerId = insertFixture($pdo,
        "INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,'MANAGER')",
        ['Receiving Branch Manager', $receivingManagerEmail, $hash]);
    stockRun($pdo,'INSERT INTO user_branch_assignments (user_id,branch_id) VALUES (?,?)',
        [$receivingManagerId,$transferBranch]);
    $emails['receiving_manager'] = $receivingManagerEmail;

    // A separate untouched branch provides deterministic empty-state coverage.
    $emptyBranch = insertFixture($pdo,
        'INSERT INTO branches (branch_code,branch_name) VALUES (?,?)',
        [$run.'-EMPTY','Browser empty-state branch']);
    $emptyManagerEmail = "$run-empty-manager@example.test";
    $emptyManagerId = insertFixture($pdo,
        "INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,'MANAGER')",
        ['Empty-State Branch Manager',$emptyManagerEmail,$hash]);
    stockRun($pdo,'INSERT INTO user_branch_assignments (user_id,branch_id) VALUES (?,?)',
        [$emptyManagerId,$emptyBranch]);
    $emails['empty_manager'] = $emptyManagerEmail;

    // A dedicated branch isolates the monthly stocktake UI journey from the
    // primary branch's earlier payment-browser stocktake.
    $stocktakeBranch = insertFixture($pdo,
        'INSERT INTO branches (branch_code,branch_name) VALUES (?,?)',
        [$run.'-P3STK','Phase Three stocktake branch']);
    $stocktakeManagerEmail = "$run-stocktake-manager@example.test";
    $stocktakeManagerId = insertFixture($pdo,
        "INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,'MANAGER')",
        ['Phase Three Stocktake Manager',$stocktakeManagerEmail,$hash]);
    stockRun($pdo,'INSERT INTO user_branch_assignments (user_id,branch_id) VALUES (?,?)',
        [$stocktakeManagerId,$stocktakeBranch]);
    $emails['stocktake_manager'] = $stocktakeManagerEmail;
    $stocktakeReviewerEmail = "$run-stocktake-reviewer@example.test";
    $stocktakeReviewerId = insertFixture($pdo,
        "INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,'MANAGER')",
        ['Phase Three Independent Stocktake Reviewer',$stocktakeReviewerEmail,$hash]);
    stockRun($pdo,'INSERT INTO user_branch_assignments (user_id,branch_id) VALUES (?,?)',
        [$stocktakeReviewerId,$stocktakeBranch]);
    $emails['stocktake_reviewer'] = $stocktakeReviewerEmail;
    $stocktakePart = insertFixture($pdo,'INSERT INTO parts (sku,part_name) VALUES (?,?)',
        [$run.'-P3-STK-A','Phase Three stocktake test part A']);
    $stocktakeStockPart = insertFixture($pdo,'INSERT INTO parts (sku,part_name) VALUES (?,?)',
        [$run.'-P3-STK-B','Phase Three stocktake test part B']);
    stockRun($pdo,'INSERT INTO branch_inventory (branch_id,part_id,quantity_on_hand) VALUES (?,?,1)',
        [$stocktakeBranch,$stocktakePart]);
    stockRun($pdo,'INSERT INTO branch_inventory (branch_id,part_id,quantity_on_hand) VALUES (?,?,3)',
        [$stocktakeBranch,$stocktakeStockPart]);

    // Third branch actor is intentionally unrelated to both ends of the transfer.
    $unrelatedBranch = insertFixture($pdo,
        'INSERT INTO branches (branch_code,branch_name) VALUES (?,?)',
        [$run.'-UNRELATED','Unrelated security-test branch']);
    $unrelatedManagerEmail = "$run-unrelated-manager@example.test";
    $unrelatedManagerId = insertFixture($pdo,
        "INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,'MANAGER')",
        ['Unrelated Branch Manager',$unrelatedManagerEmail,$hash]);
    stockRun($pdo,'INSERT INTO user_branch_assignments (user_id,branch_id) VALUES (?,?)',
        [$unrelatedManagerId,$unrelatedBranch]);
    $emails['unrelated_manager'] = $unrelatedManagerEmail;

    // Supply genuine private intake evidence so HTTP tests can distinguish an
    // authorized 200 from the uniform 404 returned to an unrelated branch.
    $intakeEvidenceName = bin2hex(random_bytes(24)).'.png';
    $intakeEvidenceBytes = base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a5FoAAAAASUVORK5CYII=',
        true
    );
    if ($intakeEvidenceBytes === false ||
        file_put_contents(intakeEvidencePath($intakeEvidenceName), $intakeEvidenceBytes) === false) {
        throw new RuntimeException('Could not prepare private intake evidence fixture.');
    }
    @chmod(intakeEvidencePath($intakeEvidenceName), 0600);
    $pdo->prepare('UPDATE repair_tickets SET terms_signature_path=? WHERE ticket_id=?')
        ->execute([$intakeEvidenceName,$ticket]);

    $lossReviewerEmail = "$run-independent-origin@example.test";
    $lossReviewerId = insertFixture($pdo,
        "INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,'MANAGER')",
        ['Independent origin manager',$lossReviewerEmail,$hash]);
    stockRun($pdo,'INSERT INTO user_branch_assignments (user_id,branch_id) VALUES (?,?)',
        [$lossReviewerId,$branch]);
    $emails['loss_reviewer'] = $lossReviewerEmail;
    // A distinct source-branch Branch Manager reviews cost, independent of dispatcher and loss reviewer.
    $valuationReviewerEmail="$run-independent-finance@example.test";
    $valuationReviewerId=insertFixture($pdo,
        "INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,'MANAGER')",
        ['Independent financial valuation manager',$valuationReviewerEmail,$hash]);
    stockRun($pdo,'INSERT INTO user_branch_assignments (user_id,branch_id) VALUES (?,?)',
        [$valuationReviewerId,$branch]);
    $emails['valuation_reviewer']=$valuationReviewerEmail;
    // A fourth independent manager approves the financial-loss valuation. The
    // supplier-cost approver cannot also approve the resulting loss valuation.
    $lossFinanceReviewerEmail="$run-independent-loss-finance@example.test";
    $lossFinanceReviewerId=insertFixture($pdo,
        "INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,'MANAGER')",
        ['Independent loss valuation manager',$lossFinanceReviewerEmail,$hash]);
    stockRun($pdo,'INSERT INTO user_branch_assignments (user_id,branch_id) VALUES (?,?)',
        [$lossFinanceReviewerId,$branch]);
    $emails['loss_finance_reviewer']=$lossFinanceReviewerEmail;
    $techId = stockRun($pdo, 'SELECT user_id FROM users WHERE email=?', [$emails['technician']])->fetchColumn();
    stockRun($pdo, "UPDATE ticket_devices SET repair_status='DIAGNOSING',assigned_technician_id=?
        WHERE ticket_device_id=?", [$techId,$device]);

    // A separate ready-to-pick-up ticket supplies an unpaid bill for the void/reissue browser journey.
    $voidCustomer = insertFixture($pdo,
        'INSERT INTO customers (full_name,normalized_name) VALUES (?,?)',
        ['Void browser test','void browser test']);
    // Keep the void-test ticket code independent so a full-code cashier search
    // cannot also match it as a substring of the primary fixture ticket.
    $voidTicketCode = strtoupper(bin2hex(random_bytes(3)));
    $voidTicket = insertFixture($pdo,
        "INSERT INTO repair_tickets (ticket_code,record_stage,case_state,customer_id,intake_branch_id,
            accountable_branch_id,accepted_by_user_id,arrival_method,intake_date,issued_at,
            terms_accepted,terms_signature_path,terms_signed_at)
         VALUES (?,'ISSUED','OPEN',?,?,?,?,'WALK_IN',UTC_DATE(),UTC_TIMESTAMP(),1,'fixture',UTC_TIMESTAMP())",
        [$voidTicketCode, $voidCustomer, $branch, $branch, $manager['user_id']]);
    $voidDevice = insertFixture($pdo,
        "INSERT INTO ticket_devices (ticket_id,child_sequence,item_code,device_type_snapshot,reported_symptoms,
            condition_notes,serial_number_snapshot,accessory_checklist_completed,repair_status,custody_state,physical_location_id)
         VALUES (?,1,?,'Laptop','Charging fault','Checked',?,1,'READY_FOR_PICKUP','AT_LOCATION',?)",
        [$voidTicket, $run . '-VOID-01', $run . '-VOID-SN', $location]);
    $voidQuote = insertFixture($pdo,
        "INSERT INTO repair_quotes (ticket_device_id,version_no,quote_status,labor_amount,total_amount,prepared_by_user_id,decision,decision_source,decided_at)
         VALUES (?,1,'APPROVED',125,125,?,'APPROVED','STAFF_RECORDED',UTC_TIMESTAMP())", [$voidDevice, $manager['user_id']]);
    $pdo->prepare("INSERT INTO repair_quote_items (quote_id,item_type,description,quantity,unit_price,line_total)
        VALUES (?,'LABOR','Replacement browser test repair',1,125,125)")->execute([$voidQuote]);
    $voidBillVersion = cashTicketVersion(cashPageTicket($pdo, $manager, $voidTicket));
    $voidBill = cashIssueFinalBill($pdo, $manager['user_id'], $voidTicket, $voidBillVersion);

    echo json_encode($emails + [
        'password' => $password,
        'ticket' => $run,
        'ticket_id' => $ticket,
        'device' => $device,
        'void_bill' => $voidBill,
        'void_ticket' => $voidTicket,
        'part' => $part,
        'stock_part' => $stockPart,
        'phase3_stock_part' => $phase3StockPart,
        'phase3_sku' => $run.'-P3',
        'branch' => $branch,
        'transfer_branch' => $transferBranch,
        'empty_branch' => $emptyBranch,
        'stocktake_branch' => $stocktakeBranch,
        'stocktake_part' => $stocktakePart,
        'stocktake_stock_part' => $stocktakeStockPart,
        'transfer_sku' => $run.'-BAT',
    ], JSON_THROW_ON_ERROR);
    exit();
}

if (in_array('--cancel', $argv, true) || in_array('--cancel-free', $argv, true)) {
    $fee = in_array('--cancel-free', $argv, true) ? '0.00' : '350.00';
    $pdo->prepare("UPDATE repair_quotes SET total_amount=2750, parts_amount=2650 WHERE quote_id=?")->execute([$quote]);
    $pdo->prepare("INSERT INTO repair_quote_items (quote_id,item_type,description,quantity,unit_price,line_total)
        VALUES (?,'PART','Unused SSD',1,2650,2650)")->execute([$quote]);
    $version = cashTicketVersion(cashPageTicket($pdo, $manager, $ticket));
    $decision = ['amount' => $fee, 'reason' => 'Customer agreed at the counter.', 'confirm' => 'yes'];
    $issue = fn(array $values) => cashIssueFinalBill($pdo, $manager['user_id'], $ticket, $version, $values);
    expectRefusal(fn() => $issue(['confirm' => 'no'] + $decision), 'agreed');
    $bill = $issue($decision);
    expectRefusal(fn() => $issue($decision), 'ticket changed');
    $record = cashBillDetails($pdo, $first, $bill);
    expectResult($record['total_amount'] === $fee, 'Cancellation fee was replaced by the quote.');
    expectResult(quoteLatest($pdo, $device)['total_amount'] === '2750.00', 'Original estimate changed.');
    if ($fee !== '0.00') {
        cashRecordPayment($pdo, $first['user_id'], $bill, $record['version'], $fee, bin2hex(random_bytes(32)));
        $record = cashBillDetails($pdo, $first, $bill);
    }
    cashCompleteHandover($pdo, $first['user_id'], $bill, $record['version'], 'Pickup Test', 'CUSTOMER', 'yes');
    $closed = cashBillDetails($pdo, $first, $bill);
    $returned = cashHandoverPreview($pdo, $first, $ticket)['devices'][0];
    expectResult($closed['closure_outcome'] === 'ALL_CANCELLED' && $returned['repair_status'] === 'CANCELLED'
        && $returned['custody_state'] === 'WITH_CUSTOMER', 'Cancellation handover was lost.');
    echo "PASS: cancellation, fee $fee, stale retry, quote preservation and return.\n";
    exit();
}

// Void/reissue uses a separate ticket so the normal payment/pickup fixture stays independent.
$voidTicket = insertFixture($pdo,
    "INSERT INTO repair_tickets (ticket_code,record_stage,case_state,customer_id,intake_branch_id,
        accountable_branch_id,accepted_by_user_id,arrival_method,intake_date,issued_at,
        terms_accepted,terms_signature_path,terms_signed_at)
     VALUES (?,'ISSUED','OPEN',?,?,?,?,'WALK_IN',UTC_DATE(),UTC_TIMESTAMP(),1,'fixture',UTC_TIMESTAMP())",
    [$run . '-VOID', $customer, $branch, $branch, $manager['user_id']]);
$voidDevice = insertFixture($pdo,
    "INSERT INTO ticket_devices (ticket_id,child_sequence,item_code,device_type_snapshot,reported_symptoms,
        condition_notes,serial_number_snapshot,accessory_checklist_completed,repair_status,custody_state,physical_location_id)
     VALUES (?,1,?,'Laptop','Battery fault','Checked',?,1,'READY_FOR_PICKUP','AT_LOCATION',?)",
    [$voidTicket, $run . '-VOID-01', $run . '-VOID-SN', $location]);
$voidQuote = insertFixture($pdo,
    "INSERT INTO repair_quotes (ticket_device_id,version_no,quote_status,labor_amount,total_amount,prepared_by_user_id,decision,decision_source,decided_at)
     VALUES (?,1,'APPROVED',75,75,?,'APPROVED','STAFF_RECORDED',UTC_TIMESTAMP())", [$voidDevice, $manager['user_id']]);
$pdo->prepare("INSERT INTO repair_quote_items (quote_id,item_type,description,quantity,unit_price,line_total)
    VALUES (?,'LABOR','Battery diagnosis',1,75,75)")->execute([$voidQuote]);
$voidVersion = cashTicketVersion(cashPageTicket($pdo, $manager, $voidTicket));
$voidBill = cashIssueFinalBill($pdo, $manager['user_id'], $voidTicket, $voidVersion);
$voidRecord = cashBillDetails($pdo, $first, $voidBill);
$originalLineCount = count($voidRecord['items']);
expectRefusal(fn() => cashVoidUnpaidBill($pdo, $first['user_id'], $voidBill,
    $voidRecord['version'], 'Wrong amount', true), 'disabled');
$voidRequest = cashRequestBillException(
    $pdo, $manager['user_id'], $voidBill, $voidRecord['version'], 'VOID', null,
    'Incorrect approved estimate was selected; preparing corrected bill.',
    bin2hex(random_bytes(32)), true,
);
expectResult(
    cashDecideBillException($pdo, $independentManagerId, $voidRequest, true, '') === 'APPROVED',
    'Independent Branch Manager must approve and execute the unpaid-bill void.',
);
$voided = cashBillDetails($pdo, $first, $voidBill);
expectResult($voided['bill_status'] === 'VOIDED' && count($voided['items']) === $originalLineCount &&
    trim((string) $voided['void_reason']) !== '', 'Voiding must retain the original bill and line items.');
expectRefusal(fn() => cashVoidUnpaidBill($pdo, $manager['user_id'], $voidBill,
    $voided['version'], 'Duplicate void', true), 'disabled');
$replacementVersion = cashTicketVersion(cashPageTicket($pdo, $manager, $voidTicket));
$replacementBill = cashIssueFinalBill($pdo, $manager['user_id'], $voidTicket, $replacementVersion);
$replacement = cashBillDetails($pdo, $first, $replacementBill);
expectResult($replacementBill !== $voidBill && $replacement['bill_status'] === 'ISSUED' &&
    (int) $replacement['version_no'] > (int) $voided['version_no'] &&
    count($replacement['items']) === $originalLineCount,
    'Replacement bill must be a new version with copied line snapshots.');
expectResult((int) $pdo->query('SELECT COUNT(*) FROM repair_bills WHERE ticket_id = ' .
    (int) $voidTicket)->fetchColumn() === 2, 'Original and replacement bills must both remain.');
echo "PASS: unpaid bill void, role denial, immutable original and replacement version.\\n";

// Add a second device for the PHP regression while keeping the browser fixture single-device.
$delayed = insertFixture($pdo,
    "INSERT INTO ticket_devices (ticket_id,child_sequence,item_code,device_type_snapshot,reported_symptoms,
        condition_notes,serial_number_snapshot,accessory_checklist_completed,repair_status,custody_state,physical_location_id)
     VALUES (?,2,?,'Laptop','No display','Checked',?,1,'READY_FOR_PICKUP','AT_LOCATION',?)",
    [$ticket, $run . '-02', $run . '-device-2', $location]);
$secondQuote = insertFixture($pdo,
    "INSERT INTO repair_quotes (ticket_device_id,version_no,quote_status,labor_amount,total_amount,prepared_by_user_id,decision,decision_source,decided_at)
     VALUES (?,1,'APPROVED',100,100,?,'APPROVED','STAFF_RECORDED',UTC_TIMESTAMP())", [$delayed, $manager['user_id']]);
$pdo->prepare("INSERT INTO repair_quote_items (quote_id,item_type,description,quantity,unit_price,line_total)
    VALUES (?,'LABOR','Display repair',1,100,100)")->execute([$secondQuote]);

$version = cashTicketVersion(cashPageTicket($pdo,$manager,$ticket));
$bill = cashIssueFinalBill($pdo,$manager['user_id'],$ticket,$version);
$retryBill = cashIssueFinalBill($pdo,$manager['user_id'],$ticket,$version);
expectResult($retryBill === $bill, 'A repeated bill-issue request created a duplicate active bill.');
$issuedCount = (int) $pdo->query("SELECT COUNT(*) FROM repair_bills WHERE ticket_id = " . $ticket .
    " AND bill_status = 'ISSUED'")->fetchColumn();
expectResult($issuedCount === 1, 'A ticket must have only one active issued bill.');
$pay = static function (array $cashier, string $version, string $amount) use ($pdo,$bill): void {
    cashRecordPayment($pdo,$cashier['user_id'],$bill,$version,$amount,bin2hex(random_bytes(32)));
};
$pickup = static function (string $version) use ($pdo,$bill,$second): void {
    cashCompleteHandover($pdo,$second['user_id'],$bill,$version,'Pickup Test','CUSTOMER','yes');
};

// Both cashiers open the bill before either records money.
$firstView = cashBillDetails($pdo,$first,$bill);
$secondView = cashBillDetails($pdo,$second,$bill);

// A receipt and its audit event are one atomic operation. If the audit sink
// rejects the event, neither the payment row nor the bill version may change.
$paymentFailureKey = bin2hex(random_bytes(32));
$paymentCountBeforeFailure = (int)$pdo->query(
    'SELECT COUNT(*) FROM repair_bill_payments WHERE bill_id=' . (int)$bill,
)->fetchColumn();
$paymentAuditCountBeforeFailure = (int)$pdo->query(
    "SELECT COUNT(*) FROM audit_events WHERE entity_type='repair_bill' AND entity_id=" .
    (int)$bill . " AND action='COUNTER_CASH_RECEIVED'",
)->fetchColumn();
$billUpdatedAtBeforeFailure = (string)$pdo->query(
    'SELECT updated_at FROM repair_bills WHERE bill_id=' . (int)$bill,
)->fetchColumn();
$paymentAuditTrigger = 'rt_payment_audit_fail_' . substr($run, 0, 8);
$pdo->exec("CREATE TRIGGER $paymentAuditTrigger BEFORE INSERT ON audit_events FOR EACH ROW
    BEGIN
        IF NEW.action = 'COUNTER_CASH_RECEIVED' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'injected counter payment audit failure';
        END IF;
    END");
try {
    cashRecordPayment(
        $pdo, $first['user_id'], $bill, $firstView['version'], '40.00', $paymentFailureKey,
    );
    throw new RuntimeException('Expected injected audit failure during counter payment.');
} catch (PDOException $error) {
    expectResult(str_contains($error->getMessage(), 'injected counter payment audit failure'),
        'Unexpected counter payment rollback failure: ' . $error->getMessage());
} finally {
    $pdo->exec("DROP TRIGGER IF EXISTS $paymentAuditTrigger");
}
expectResult((int)$pdo->query(
    'SELECT COUNT(*) FROM repair_bill_payments WHERE bill_id=' . (int)$bill,
)->fetchColumn() === $paymentCountBeforeFailure, 'Failed payment audit must roll back the receipt row.');
expectResult((int)$pdo->query(
    "SELECT COUNT(*) FROM audit_events WHERE entity_type='repair_bill' AND entity_id=" .
    (int)$bill . " AND action='COUNTER_CASH_RECEIVED'",
)->fetchColumn() === $paymentAuditCountBeforeFailure, 'Failed payment audit must not leave a partial audit event.');
expectResult((string)$pdo->query(
    'SELECT updated_at FROM repair_bills WHERE bill_id=' . (int)$bill,
)->fetchColumn() === $billUpdatedAtBeforeFailure, 'Failed payment audit must roll back the bill version timestamp.');

$firstPaymentKey = bin2hex(random_bytes(32));
cashRecordPayment($pdo,$first['user_id'],$bill,$firstView['version'],'40.00',$firstPaymentKey);
// Replay the exact submission with the stale form version and identical idempotency key.
// The service must return success without creating a second receipt or audit event.
cashRecordPayment($pdo,$first['user_id'],$bill,$firstView['version'],'40.00',$firstPaymentKey);
expectRefusal(
    fn() => cashRecordPayment($pdo,$first['user_id'],$bill,$firstView['version'],'41.00',$firstPaymentKey),
    'already used for different payment data',
);
$replayedPaymentQuery = $pdo->prepare('SELECT COUNT(*) FROM repair_bill_payments WHERE request_key=?');
$replayedPaymentQuery->execute([$firstPaymentKey]);
expectResult((int)$replayedPaymentQuery->fetchColumn() === 1,
    'A duplicate payment submission created more than one receipt.');
$firstPaymentAudit = $pdo->prepare("SELECT COUNT(*) FROM audit_events
    WHERE entity_type='repair_bill' AND entity_id=? AND action='COUNTER_CASH_RECEIVED'
      AND actor_user_id=?");
$firstPaymentAudit->execute([$bill,$first['user_id']]);
expectResult((int)$firstPaymentAudit->fetchColumn() === 1,
    'The accepted counter payment must have exactly one correctly attributed audit event.');
expectRefusal(fn() => $pay($second,$secondView['version'],'100.00'), 'bill changed');
$partPaid = cashBillDetails($pdo, $manager, $bill);
expectRefusal(fn() => cashVoidUnpaidBill($pdo, $manager['user_id'], $bill,
    $partPaid['version'], 'Cannot void a bill after cash collection.', true), 'disabled');
$current = cashBillDetails($pdo,$second,$bill);
expectResult($current['balance_cents'] === 16000, 'Expected a PHP 160 balance.');
expectRefusal(fn() => $pickup($current['version']), 'full bill balance');
expectRefusal(fn() => $pay($second,$current['version'],'160.01'), 'remaining balance');
$pay($second,$current['version'],'160.00');

$paid = cashBillDetails($pdo,$second,$bill);
expectResult($paid['balance_cents'] === 0 && count($paid['payments']) === 2, 'Payment history mismatch.');
// Simulate a final check finding a fault after the bill has been paid.
$pdo->prepare("UPDATE ticket_devices SET repair_status = 'TESTING' WHERE ticket_device_id = ?")->execute([$delayed]);
$preview = cashHandoverPreview($pdo, $second, $ticket);
expectResult(str_contains(implode(' ', cashHandoverBlockers($paid, $preview)), $run . '-02 is testing'),
    'Preview must name the delayed device.');
expectRefusal(fn() => $pickup($paid['version']), $run . '-02 is testing');
expectResult(cashHandoverPreview($pdo, $second, $ticket)['devices'][0]['custody_state'] === 'AT_LOCATION',
    'Refused handover must leave the ready device at the branch.');
$pdo->prepare("UPDATE ticket_devices SET repair_status = 'READY_FOR_PICKUP' WHERE ticket_device_id = ?")->execute([$delayed]);
$pickup($paid['version']);
$closed = cashBillDetails($pdo,$second,$bill);
$returned = cashHandoverPreview($pdo,$second,$ticket)['devices'][0];
expectResult($closed['case_state'] === 'CLOSED' && $closed['closure_outcome'] === 'ALL_COMPLETED', 'Ticket still open.');
expectResult($returned['repair_status'] === 'COMPLETED' && $returned['custody_state'] === 'WITH_CUSTOMER'
    && $returned['physical_location_id'] === null, 'Device custody mismatch.');
echo "PASS: bill issuance, stale review, partial payment, overpayment refusal, pickup and closure.\n";

// Correct a paid bill after pickup and race two refund reviews against the same version.
$correctionRequest = cashRequestBillException(
    $pdo, $manager['user_id'], $bill, $closed['version'], 'CORRECTION', '180.00',
    'Remove duplicate work charge', bin2hex(random_bytes(32)), true,
);
expectResult(
    cashDecideBillException($pdo, $independentManagerId, $correctionRequest, true, '') === 'APPROVED',
    'Independent Branch Manager must approve the paid-bill correction.',
);
$corrected = cashBillDetails($pdo, $first, $bill);
expectResult($corrected['refund_due_cents'] === 2000 && cashAmountCents($corrected['total_amount']) === 20000,
    'The reduction should preserve the original total and create a PHP 20 refund due.');
$refundRequest = cashRequestBillException(
    $pdo, $first['user_id'], $bill, $corrected['version'], 'REFUND', '20.00',
    'Returned at counter', bin2hex(random_bytes(32)), true,
);
expectRefusal(fn() => cashRequestBillException(
    $pdo, $second['user_id'], $bill, $corrected['version'], 'REFUND', '20.00',
    'Duplicate cashier review', bin2hex(random_bytes(32)), true,
), 'already pending');
expectResult(
    cashDecideBillException($pdo, $independentManagerId, $refundRequest, true, '') === 'APPROVED',
    'Independent Branch Manager must approve and execute the refund.',
);
$refunded = cashBillDetails($pdo, $first, $bill);
expectRefusal(fn() => cashRequestBillException(
    $pdo, $second['user_id'], $bill, $refunded['version'], 'REFUND', '0.01',
    'Excess cash', bin2hex(random_bytes(32)), true,
), 'exceeds the currently refundable balance');
expectResult($refunded['refund_due_cents'] === 0 && $refunded['case_state'] === 'CLOSED'
    && count($refunded['payments']) === 2, 'Refund changed closure or original receipts.');
$secondCorrectionRequest = cashRequestBillException(
    $pdo, $manager['user_id'], $bill, $refunded['version'], 'CORRECTION', '190.00',
    'Customer approved replacement charge', bin2hex(random_bytes(32)), true,
);
expectResult(
    cashDecideBillException($pdo, $independentManagerId, $secondCorrectionRequest, true, '') === 'APPROVED',
    'Independent Branch Manager must approve the second correction.',
);
$increased = cashBillDetails($pdo, $second, $bill);
expectResult($increased['balance_cents'] === 1000, 'Expected PHP 10 due after the second correction.');
$pay($second, $increased['version'], '10.00');
expectResult(cashBillDetails($pdo, $second, $bill)['balance_cents'] === 0, 'Corrected bill was not settled.');
$financialAuditActions = $pdo->prepare("SELECT action,COUNT(*) AS total FROM audit_events
    WHERE (entity_type='repair_bill' AND entity_id=?)
       OR (entity_type='repair_bill_exception' AND entity_id IN (
            SELECT request_id FROM repair_bill_exception_requests WHERE bill_id=?
       ))
    GROUP BY action");
$financialAuditActions->execute([$bill,$bill]);
$auditedActions = [];
foreach ($financialAuditActions->fetchAll() as $auditRow) {
    $auditedActions[$auditRow['action']] = (int)$auditRow['total'];
}
foreach (['BILL_ISSUED','COUNTER_CASH_RECEIVED','BILL_EXCEPTION_REQUESTED',
    'BILL_EXCEPTION_APPROVED','CORRECTION_RECORDED',
    'REFUND_RECORDED'] as $requiredAuditAction) {
    expectResult(($auditedActions[$requiredAuditAction] ?? 0) > 0,
        'Missing financial audit event: ' . $requiredAuditAction);
}
echo "PASS: paid bill correction, refund, stale duplicate refund refusal, payment replay and financial audit coverage.\n";
