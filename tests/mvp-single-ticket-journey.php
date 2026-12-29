<?php
declare(strict_types=1);

// Real service-layer path on ONE fictional ticket, from intake to pickup.
// Intentionally CLI-only; never invoke against an existing shop database.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/intake/issuance.php';
require_once __DIR__ . '/../app/console/repository.php';
require_once __DIR__ . '/../app/quotes/repository.php';
require_once __DIR__ . '/../app/public/tracking.php';
require_once __DIR__ . '/../app/payments/repository.php';
require_once __DIR__ . '/../app/customer/interactions.php';
require_once __DIR__ . '/../app/parts/requests.php';
require_once __DIR__ . '/../app/inventory/reservations.php';
require_once __DIR__ . '/../app/staff/branches.php';

function journeyCheck(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException('Journey: ' . $message);
    }
}
function journeyDeny(callable $action, string $message): void
{
    try {
        $action();
    } catch (DomainException $expected) {
        return;
    }
    throw new RuntimeException('Expected refusal: ' . $message);
}
function journeyInsert(PDO $pdo, string $sql, array $parameters): int
{
    $pdo->prepare($sql)->execute($parameters);
    return (int) $pdo->lastInsertId();
}
function journeyEvidence(): array
{
    $evidence = [];
    $pixel = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a5FoAAAAASUVORK5CYII=');
    foreach (['photo', 'signed_form'] as $key) {
        $name = bin2hex(random_bytes(24)) . '.png';
        $path = intakeEvidencePath($name);
        if (file_put_contents($path, $pixel) === false) {
            throw new RuntimeException('Could not prepare fictional intake evidence.');
        }
        $evidence[$key] = ['name' => $name] + intakeInspectImage($path);
    }
    return $evidence;
}

$pdo = getPDO();
$database = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
journeyCheck($database === 'repairtrack_test_journey', 'Refusing any non-disposable database.');
journeyCheck((int) $pdo->query('SELECT @@SESSION.foreign_key_checks')->fetchColumn() === 1,
    'Foreign keys must be enforced.');
$evidence = [];
try {
    $run = strtoupper(bin2hex(random_bytes(5)));
    $branch = journeyInsert($pdo, 'INSERT INTO branches (branch_code,branch_name) VALUES (?,?)',
        [$run, 'Single ticket MVP fixture']);
    $location = journeyInsert($pdo,
        "INSERT INTO storage_locations (branch_id,location_code,location_name,location_type)
         VALUES (?,'JOURNEY','Fixture workbench','WORKBENCH')", [$branch]);
    $createActor = static function (string $role) use ($pdo, $branch, $run): array {
        $id = journeyInsert($pdo,
            'INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,?)',
            ['Journey ' . $role, strtolower($run) . '-' . strtolower($role) . '-' . bin2hex(random_bytes(3)) . '@example.test',
                'non-login-test-password', $role]);
        $pdo->prepare('INSERT INTO user_branch_assignments (user_id,branch_id,is_default) VALUES (?,?,1)')
            ->execute([$id, $branch]);
        return ['user_id' => $id, 'role' => $role];
    };
    $manager = $createActor('MANAGER');
    $technician = $createActor('TECHNICIAN');
    $backupTechnician = $createActor('TECHNICIAN');
    $cashier = $createActor('CASHIER');
    $checker = $createActor('BRANCH_MANAGER');
    $viewer = $createActor('VIEWER');
    $platformAdminId = journeyInsert($pdo,
        "INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,'SUPER_ADMIN')",
        ['Journey Platform Admin', strtolower($run) . '-platform@example.test', 'non-login-test-password']);

    $customer = journeyInsert($pdo,
        'INSERT INTO customers (full_name,normalized_name) VALUES (?,?)',
        ['Journey Test Customer', 'journey test customer']);
    $pdo->prepare("INSERT INTO customer_contacts
        (customer_id,contact_type,contact_value,normalized_value,is_primary)
        VALUES (?,'PHONE','09171234567','09171234567',1)")->execute([$customer]);

    // 1. Actual intake draft and signed, photo-backed issuance functions.
    $values = array_replace(intakeDefaults(intakeBranches($pdo, $manager['user_id'])), [
        'customer_id' => (string) $customer,
        'device_type' => 'Laptop',
        'make' => 'Demo',
        'model' => 'Journey Laptop',
        'serial_number' => $run . '-SN',
        'reported_symptoms' => 'Won\'t charge',
        'condition_notes' => 'Case inspected at counter',
    ]);
    $ticketId = intakeSaveDraft($pdo, $values, $manager['user_id']);
    $draft = intakeIssueDraft($pdo, $ticketId, $manager['user_id']);
    $issue = intakeIssueValues([
        'location_id' => (string) $location, 'terms_version' => 'JOURNEY-TEST-v1',
        'signer_name' => 'Journey Test Customer',
        'checklist_confirmed' => '1', 'signature_confirmed' => '1',
        'duplicate_confirmed' => '1', 'charger' => '1',
    ]);
    $evidence = journeyEvidence();
    journeyDeny(fn() => intakeIssueTicket($pdo, $ticketId, $manager['user_id'],
        intakeDraftVersion($draft), array_replace($issue, ['signature_confirmed' => '']), $evidence),
        'Unsigned ticket cannot issue.');
    $ticketCode = intakeIssueTicket($pdo, $ticketId, $manager['user_id'],
        intakeDraftVersion($draft), $issue, $evidence);
    journeyCheck((bool) preg_match('/^RT-[A-F0-9]{12}$/D', $ticketCode), 'Issued receipt code missing.');
    $stmt = $pdo->prepare('SELECT ticket_device_id FROM ticket_devices WHERE ticket_id=?');
    $stmt->execute([$ticketId]);
    $deviceId = (int) $stmt->fetchColumn();
    journeyCheck($deviceId > 0, 'Issued ticket has no device.');

    // An open repair prevents branch deactivation. The failed closure attempt
    // must not move the device or silently change its accountable branch.
    $branchSnapshot = branchLoad($pdo, $branch, $platformAdminId);
    journeyDeny(fn() => branchSetActive($pdo, $platformAdminId, $branch,
        branchVersion($branchSnapshot), false), 'Branch with an open ticket was deactivated.');
    $custodyQuery = $pdo->prepare('SELECT d.custody_state,t.accountable_branch_id
        FROM ticket_devices d JOIN repair_tickets t ON t.ticket_id=d.ticket_id
        WHERE d.ticket_device_id=?');
    $custodyQuery->execute([$deviceId]);
    $custodySnapshot = $custodyQuery->fetch();
    journeyCheck($custodySnapshot['custody_state'] === 'AT_LOCATION' &&
        (int) $custodySnapshot['accountable_branch_id'] === $branch,
        'Refused branch closure changed device custody or repair accountability.');

    // 2. Customer portal must require a private code plus PIN; receipt is not a secret.
    $stmt = $pdo->prepare('SELECT tracking_token_hash FROM repair_tickets WHERE ticket_id=?');
    $stmt->execute([$ticketId]);
    $portalCode = replaceTrackingCode($pdo, $manager['user_id'], $ticketId, $stmt->fetchColumn(), true);
    journeyCheck(publicRepair($pdo, $ticketCode) === null, 'Receipt wrongly grants portal access.');
    journeyCheck(publicRepair($pdo, $portalCode, '0000') === null, 'Wrong PIN accepted.');
    $initial = publicRepair($pdo, $portalCode, '4567');
    journeyCheck(($initial['devices'][0]['repair_status'] ?? null) === 'RECEIVED',
        'Public intake status missing.');

    // 3. Authorized assignment and technician diagnosis with private/public separation.
    $current = consoleDevice($pdo, $manager, $deviceId);
    consoleSave($pdo, $manager['user_id'], $deviceId, consoleVersion($current),
        ['action' => 'assign', 'technician' => (string) $technician['user_id']]);

    // The customer requests a storage upgrade through the same private portal.
    $upgradeThread = customerInteractionCreate(
        $pdo, $portalCode, '4567', $deviceId, 'UPGRADE',
        'Larger SSD', 'Please quote a 1 TB SSD upgrade.', 'STORAGE',
    );
    $staffThreads = customerInteractionStaffData($pdo, $technician, $deviceId)['threads'];
    journeyCheck(count($staffThreads) === 1 &&
        (int) $staffThreads[0]['thread_id'] === $upgradeThread,
        'Assigned technician cannot see the customer upgrade request.');
    customerInteractionStaffSave(
        $pdo, $technician, $deviceId, $upgradeThread,
        'I will confirm a compatible 1 TB SSD with the branch.', 'IN_REVIEW',
    );
    journeyDeny(fn() => customerInteractionStaffSave(
        $pdo, $technician, $deviceId, $upgradeThread,
        'The upgrade is approved.', 'APPROVED',
    ), 'Technician approved a customer service request.');
    customerInteractionStaffSave(
        $pdo, $manager, $deviceId, $upgradeThread,
        'The 1 TB SSD upgrade is approved for a revised estimate.', 'APPROVED',
    );
    $customerThreads = customerInteractionPortalData($pdo, $deviceId);
    journeyCheck(($customerThreads[0]['status'] ?? '') === 'APPROVED' &&
        count($customerThreads[0]['messages']) === 3,
        'Customer portal did not show the staff-reviewed upgrade conversation.');
    journeyCheck(consoleDevice($pdo, $manager, $deviceId)['repair_status'] === 'RECEIVED',
        'Approving an upgrade request silently changed repair progress.');

    $viewerDevice = consoleDevice($pdo, $viewer, $deviceId);
    journeyCheck($viewerDevice['repair_status'] === 'RECEIVED',
        'Read-only branch viewer could not inspect repair status.');
    journeyDeny(fn() => consoleSave($pdo, $viewer['user_id'], $deviceId,
        consoleVersion($viewerDevice), ['action' => 'progress', 'status' => 'DIAGNOSING']),
        'Viewer must not change repair progress.');
    $current = consoleDevice($pdo, $technician, $deviceId);
    consoleSave($pdo, $technician['user_id'], $deviceId, consoleVersion($current),
        ['action' => 'progress', 'status' => 'DIAGNOSING',
         'note' => 'PRIVATE_JOURNEY_DIAGNOSTIC', 'public_message' => 'Diagnosis started.']);
    $diagnosing = consoleDevice($pdo, $technician, $deviceId);
    journeyDeny(fn() => consoleSave($pdo, $technician['user_id'], $deviceId,
        consoleVersion($diagnosing), ['action' => 'progress', 'status' => 'IN_PROGRESS']),
        'Repair started without an approved quote.');

    // The technician's part request is a needs record, not an inventory movement.
    $partRequest = partRequestCreate($pdo, $technician['user_id'], $deviceId,
        partRequestValues([
            'part_description' => '1 TB SSD for customer-approved upgrade',
            'quantity' => '1',
            'reason' => 'The approved customer upgrade requires a compatible storage drive.',
        ]));
    $request = partRequestLoad($pdo, $manager, $partRequest);
    journeyCheck($request['status'] === 'OPEN', 'Technician part request was not opened.');
    partRequestChange($pdo, $manager['user_id'], $partRequest,
        partRequestVersion($request), 'acknowledge', 'Checking branch and supplier availability.');
    $request = partRequestLoad($pdo, $manager, $partRequest);
    partRequestChange($pdo, $manager['user_id'], $partRequest,
        partRequestVersion($request), 'resolve', 'A compatible 1 TB SSD is available for the revised estimate.');
    journeyCheck(partRequestLoad($pdo, $technician, $partRequest)['status'] === 'RESOLVED',
        'Manager resolution of the technician part request was not visible.');
    journeyCheck(consoleDevice($pdo, $technician, $deviceId)['repair_status'] === 'DIAGNOSING',
        'Part request resolution silently changed repair progress.');

    // 4. The revised estimate includes the customer-approved storage upgrade.
    $quoteInput = [
        'labor_description' => 'Battery connector labor',
        'labor_amount' => '375.00',
        'parts_description' => '1 TB SSD upgrade',
        'parts_amount' => '2650.00',
        'other_amount' => '0',
    ];
    quoteSave($pdo, $manager['user_id'], $deviceId, quoteVersion(null), 'draft', $quoteInput);
    $q = quoteLatest($pdo, $deviceId);
    journeyCheck($q['total_amount'] === '3025.00', 'Revised estimate does not include the approved SSD upgrade.');
    quoteSave($pdo, $manager['user_id'], $deviceId, quoteVersion($q), 'share', ['confirm' => '1']);
    $q = quoteLatest($pdo, $deviceId);
    quoteSave($pdo, $manager['user_id'], $deviceId, quoteVersion($q), 'decision', [
        'decision' => 'APPROVED', 'customer_name' => 'Journey Test Customer',
        'reference' => 'Test-only confirmed counter conversation', 'confirm' => '1',
    ]);
    $approvedQuote = quoteLatest($pdo, $deviceId);
    journeyCheck($approvedQuote['quote_status'] === 'APPROVED', 'Quote decision missing.');

    // Bind the quoted SSD line to a real catalog SKU so this same ticket must
    // reserve, issue, install, return and reinstall physical branch stock.
    $partId = journeyInsert($pdo, 'INSERT INTO parts (sku,part_name) VALUES (?,?)',
        [$run . '-SSD', 'Journey 1 TB SSD']);
    $pdo->prepare('INSERT INTO branch_inventory (branch_id,part_id,quantity_on_hand) VALUES (?,?,2)')
        ->execute([$branch, $partId]);
    $itemQuery = $pdo->prepare("SELECT quote_item_id FROM repair_quote_items
        WHERE quote_id=? AND item_type='PART' ORDER BY quote_item_id LIMIT 1");
    $itemQuery->execute([(int) $approvedQuote['quote_id']]);
    $stockItemId = (int) $itemQuery->fetchColumn();
    journeyCheck($stockItemId > 0, 'Approved estimate did not retain its parts line.');
    $pdo->prepare('UPDATE repair_quote_items SET part_id=?,tracks_branch_stock=1 WHERE quote_item_id=?')
        ->execute([$partId, $stockItemId]);

    // 5. Technician submits to Testing; QA rejects once, then independently passes rework.
    $current = consoleDevice($pdo, $technician, $deviceId);
    consoleSave($pdo, $technician['user_id'], $deviceId, consoleVersion($current), [
        'action' => 'progress', 'status' => 'IN_PROGRESS',
        'public_message' => 'Repair update: IN_PROGRESS',
    ]);
    stockChange($pdo, $manager['user_id'], $deviceId, $stockItemId, 0, 'reserve');
    $holdQuery = $pdo->prepare('SELECT reservation_id FROM stock_reservations WHERE quote_item_id=?');
    $holdQuery->execute([$stockItemId]);
    $firstHoldId = (int) $holdQuery->fetchColumn();
    journeyCheck($firstHoldId > 0, 'Approved catalog part was not reserved.');
    stockChange($pdo, $technician['user_id'], $deviceId, $stockItemId, $firstHoldId, 'install');
    $firstUseId = stockActiveInstallation($pdo, $deviceId, $stockItemId);
    journeyCheck($firstUseId > 0, 'Technician installation did not create a stock movement.');

    $current = consoleDevice($pdo, $technician, $deviceId);
    consoleSave($pdo, $technician['user_id'], $deviceId, consoleVersion($current), [
        'action' => 'progress', 'status' => 'TESTING',
        'public_message' => 'Repair update: TESTING',
    ]);
    $testing = consoleDevice($pdo, $technician, $deviceId);
    journeyDeny(fn() => consoleSave($pdo, $technician['user_id'], $deviceId,
        consoleVersion($testing), [
            'action' => 'qa_review', 'qa_result' => 'PASS',
            'qa_note' => 'Technician must not approve own repair.',
        ]), 'Assigned technician approved their own repair.');
    $current = consoleDevice($pdo, $manager, $deviceId);
    consoleSave($pdo, $manager['user_id'], $deviceId, consoleVersion($current), [
        'action' => 'qa_review',
        'qa_result' => 'FAIL',
        'qa_note' => 'First inspection found an intermittent charging fault; rework the connector and repeat the load test.',
    ]);
    $rework = consoleDevice($pdo, $technician, $deviceId);
    journeyCheck($rework['repair_status'] === 'IN_PROGRESS',
        'Failed QA did not return the device to active repair.');

    // The failed QA path returns the first installed SSD and records the original
    // technician's unavailability by reassigning this open repair to a backup tech.
    stockChange($pdo, $manager['user_id'], $deviceId, $stockItemId, $firstUseId,
        'return', 'Removed during QA rework; physically reusable SSD.', true);
    $current = consoleDevice($pdo, $manager, $deviceId);
    consoleSave($pdo, $manager['user_id'], $deviceId, consoleVersion($current), [
        'action' => 'assign', 'technician' => (string) $backupTechnician['user_id'],
    ]);
    journeyDeny(fn() => consoleDevice($pdo, $technician, $deviceId),
        'Former technician retained access after reassignment.');
    $reassignedDevice = consoleDevice($pdo, $backupTechnician, $deviceId);
    journeyCheck($reassignedDevice['repair_status'] === 'IN_PROGRESS',
        'Backup technician could not continue the open repair.');
    $oldWork = $pdo->prepare("SELECT COUNT(*) FROM audit_events
        WHERE entity_type='ticket_device' AND entity_id=? AND action='TECHNICIAN_PROGRESS' AND actor_user_id=?");
    $oldWork->execute([$deviceId, $technician['user_id']]);
    journeyCheck((int) $oldWork->fetchColumn() > 0,
        'Original technician work attribution disappeared after reassignment.');
    $returnCount = (int) $pdo->query("SELECT COUNT(*) FROM inventory_transactions
        WHERE ticket_device_id=" . (int) $deviceId . " AND transaction_type='RETURN'
        AND reference_code=" . $pdo->quote('RETURN-USE-' . $firstUseId))->fetchColumn();
    journeyCheck($returnCount === 1, 'The original installation was not reversed exactly once.');
    stockChange($pdo, $manager['user_id'], $deviceId, $stockItemId, 0, 'reserve');
    $holdQuery->execute([$stockItemId]);
    $secondHoldId = (int) $holdQuery->fetchColumn();
    journeyCheck($secondHoldId > 0, 'Rework could not reserve the returned part.');
    stockChange($pdo, $backupTechnician['user_id'], $deviceId, $stockItemId, $secondHoldId, 'install');
    $secondUseId = stockActiveInstallation($pdo, $deviceId, $stockItemId);
    journeyCheck($secondUseId > 0 && $secondUseId !== $firstUseId,
        'Rework installation did not create a distinct stock movement.');
    $movementCheck = $pdo->prepare("SELECT COUNT(*) FROM ticket_parts_used u
        JOIN inventory_transactions m ON m.inventory_transaction_id=u.inventory_transaction_id
        WHERE u.ticket_device_id=? AND u.part_id=? AND m.transaction_type='TICKET_USE'
          AND m.quantity_delta=-u.quantity_used");
    $movementCheck->execute([$deviceId, $partId]);
    journeyCheck((int) $movementCheck->fetchColumn() === 2,
        'Installed-part usage does not reconcile to its exact inventory issue movements.');
    $shelf = $pdo->prepare('SELECT quantity_on_hand FROM branch_inventory WHERE branch_id=? AND part_id=?');
    $shelf->execute([$branch, $partId]);
    journeyCheck((float) $shelf->fetchColumn() === 1.0,
        'Shelf balance does not reconcile after return and reinstallation.');
    journeyCheck((int) $pdo->query("SELECT COUNT(*) FROM stock_reservations
        WHERE quote_item_id=" . (int) $stockItemId)->fetchColumn() === 0,
        'A completed installation left an outstanding reservation.');
    $reworkUpdate = publicRepair($pdo, $portalCode, '4567');
    journeyCheck($reworkUpdate['devices'][0]['repair_status'] === 'IN_PROGRESS',
        'Customer portal did not reflect QA rejection and rework.');
    $current = consoleDevice($pdo, $backupTechnician, $deviceId);
    consoleSave($pdo, $backupTechnician['user_id'], $deviceId, consoleVersion($current), [
        'action' => 'progress', 'status' => 'TESTING',
        'public_message' => 'Rework completed; the device is undergoing a second quality check.',
    ]);
    $newWork = $pdo->prepare("SELECT COUNT(*) FROM audit_events
        WHERE entity_type='ticket_device' AND entity_id=? AND action='TECHNICIAN_PROGRESS' AND actor_user_id=?");
    $newWork->execute([$deviceId, $backupTechnician['user_id']]);
    journeyCheck((int) $newWork->fetchColumn() > 0,
        'Reassigned technician work was not separately attributed.');
    $current = consoleDevice($pdo, $manager, $deviceId);
    consoleSave($pdo, $manager['user_id'], $deviceId, consoleVersion($current), [
        'action' => 'qa_review',
        'qa_result' => 'PASS',
        'qa_note' => 'Rework verified; repeat charging and load tests passed.',
    ]);
    $qa = $pdo->prepare('SELECT result, review_note FROM repair_qa_reviews WHERE ticket_device_id=? ORDER BY review_id');
    $qa->execute([$deviceId]);
    $reviews = $qa->fetchAll();
    journeyCheck(count($reviews) === 2 && $reviews[0]['result'] === 'FAIL' &&
        $reviews[1]['result'] === 'PASS',
        'QA rejection and subsequent independent pass were not both retained.');
    $update = publicRepair($pdo, $portalCode, '4567');
    journeyCheck($update['devices'][0]['repair_status'] === 'READY_FOR_PICKUP',
        'Customer portal did not show pickup readiness.');
    journeyCheck(!str_contains(json_encode($update, JSON_THROW_ON_ERROR),
        'PRIVATE_JOURNEY_DIAGNOSTIC'), 'Private technician notes leaked.');

    // 6. Manager issues contract bill; cashier cannot hand over before full cash settlement.
    $billId = cashIssueFinalBill($pdo, $manager['user_id'], $ticketId,
        cashTicketVersion(cashPageTicket($pdo, $manager, $ticketId)));
    $bill = cashBillDetails($pdo, $cashier, $billId);
    journeyCheck($bill['balance_cents'] === 302500, 'Bill does not match the approved repair and SSD upgrade.');
    journeyDeny(fn() => cashCompleteHandover($pdo, $cashier['user_id'], $billId,
        $bill['version'], 'Journey Test Customer', 'CUSTOMER', 'yes'),
        'Unpaid device was released.');
    cashRecordPayment($pdo, $cashier['user_id'], $billId, $bill['version'], '150.00',
        bin2hex(random_bytes(32)));
    $partPaid = cashBillDetails($pdo, $cashier, $billId);
    journeyCheck($partPaid['balance_cents'] === 287500, 'Partial payment not preserved.');
    journeyDeny(fn() => cashCompleteHandover($pdo, $cashier['user_id'], $billId,
        $partPaid['version'], 'Journey Test Customer', 'CUSTOMER', 'yes'),
        'Partially paid device was released.');
    cashRecordPayment($pdo, $cashier['user_id'], $billId, $partPaid['version'], '2875.00',
        bin2hex(random_bytes(32)));
    $settled = cashBillDetails($pdo, $cashier, $billId);
    journeyCheck($settled['balance_cents'] === 0 && count($settled['payments']) === 2,
        'Complete settlement failed.');
    cashCompleteHandover($pdo, $cashier['user_id'], $billId, $settled['version'],
        'Journey Test Customer', 'CUSTOMER', 'yes');

    // Reconcile a post-payment correction and approved refund on this same
    // closed ticket. The original two receipts remain immutable; net retained
    // cash must equal the corrected bill total.
    $afterHandover = cashBillDetails($pdo, $cashier, $billId);
    $correctionRequest = cashRequestBillException(
        $pdo, $manager['user_id'], $billId, $afterHandover['version'], 'CORRECTION',
        '3000.00', 'Remove an approved duplicate SSD handling charge.',
        bin2hex(random_bytes(32)), true,
    );
    journeyCheck(cashDecideBillException($pdo, $checker['user_id'], $correctionRequest, true, '') === 'APPROVED',
        'Independent Branch Manager did not approve the post-payment correction.');
    $corrected = cashBillDetails($pdo, $cashier, $billId);
    journeyCheck($corrected['corrected_cents'] === 300000 && $corrected['refund_due_cents'] === 2500,
        'Corrected bill does not reconcile to the PHP 25 refund due.');
    $refundRequest = cashRequestBillException(
        $pdo, $cashier['user_id'], $billId, $corrected['version'], 'REFUND',
        '25.00', 'Return the approved post-payment difference.',
        bin2hex(random_bytes(32)), true,
    );
    journeyCheck(cashDecideBillException($pdo, $checker['user_id'], $refundRequest, true, '') === 'APPROVED',
        'Independent Branch Manager did not approve the refund.');
    $refunded = cashBillDetails($pdo, $cashier, $billId);
    journeyCheck($refunded['corrected_cents'] === 300000 && $refunded['refunded_cents'] === 2500
        && $refunded['amount_paid'] === '3025.00' && $refunded['balance_cents'] === 0
        && $refunded['refund_due_cents'] === 0 && count($refunded['payments']) === 2,
        'Corrected bill, original collections and refund ledger do not reconcile.');
    journeyCheck($refunded['corrected_cents'] ===
        (cashAmountCents((string) $refunded['amount_paid']) - $refunded['refunded_cents']),
        'Net retained cash does not equal the corrected bill total.');

    // 7. The same portal code now shows delivered custody, without exposing secrets.
    $final = publicRepair($pdo, $portalCode, '4567');
    journeyCheck($final['devices'][0]['custody_state'] === 'WITH_CUSTOMER',
        'Portal did not show customer handover.');
    $stmt = $pdo->prepare('SELECT case_state FROM repair_tickets WHERE ticket_id=?');
    $stmt->execute([$ticketId]);
    journeyCheck($stmt->fetchColumn() === 'CLOSED', 'Ticket remains open after handover.');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM ticket_events WHERE ticket_id=? AND event_category='INTAKE_GATE'");
    $stmt->execute([$ticketId]);
    journeyCheck((int) $stmt->fetchColumn() >= 9, 'Intake evidence gates were lost.');
    echo "PASS: ONE ticket: intake -> PIN portal -> customer upgrade request -> technician review -> manager approval -> technician part request -> manager resolution -> revised estimate -> repair/QA -> cashier settlement -> customer handover.\n";
} finally {
    // Only the disposable recovery job needs to retain genuine issued image
    // evidence until its independent backup/restore comparison completes.
    if ($evidence !== [] && getenv('JOURNEY_KEEP_EVIDENCE') !== '1') {
        intakeDiscardEvidence($evidence);
    }
}
