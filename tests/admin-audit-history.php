<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/console/audit_history.php';
require_once __DIR__ . '/../tools/simulation_data.php';

function auditExpect(mixed $expected, mixed $actual, string $case): void
{
    if ($actual !== $expected) {
        throw new RuntimeException($case . ' failed: ' . json_encode($actual));
    }
    echo "PASS $case\n";
}

$pdo = getPDO();
if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'repairtrack_test_qa') {
    throw new RuntimeException('Use the disposable repairtrack_test_qa database.');
}

$pdo->beginTransaction();
try {
    seedSimulation($pdo);
    $branchId = (int) $pdo->query("SELECT branch_id FROM branches WHERE branch_code = 'SIM-SOGOD'")
        ->fetchColumn();
    $adminId = seedRow($pdo, 'users', [
        'full_name' => 'Audit Administrator',
        'email' => 'audit.admin@example.test',
        'password_hash' => password_hash('AuditTest2026!', PASSWORD_DEFAULT),
        'role' => 'ADMIN',
    ]);
    $pdo->prepare('INSERT INTO user_branch_assignments (user_id, branch_id) VALUES (?, ?)')
        ->execute([$adminId, $branchId]);
    $platformId = seedRow($pdo, 'users', [
        'full_name' => 'Unassigned Super Administrator',
        'email' => 'audit.super@example.test',
        'password_hash' => password_hash('AuditTest2026!', PASSWORD_DEFAULT),
        'role' => 'SUPER_ADMIN',
    ]);
    $managerId = seedRow($pdo, 'users', [
        'full_name' => 'Audit Branch Manager',
        'email' => 'audit.manager@example.test',
        'password_hash' => password_hash('AuditTest2026!', PASSWORD_DEFAULT),
        'role' => 'MANAGER',
    ]);
    $pdo->prepare('INSERT INTO user_branch_assignments (user_id, branch_id) VALUES (?, ?)')
        ->execute([$managerId, $branchId]);
    $ticketId = (int) $pdo->query("SELECT ticket_id FROM repair_tickets WHERE ticket_code = 'SIM-RT-001'")
        ->fetchColumn();
    $deviceId = (int) $pdo->query("SELECT ticket_device_id FROM ticket_devices WHERE ticket_id = $ticketId LIMIT 1")
        ->fetchColumn();
    $quoteId = seedRow($pdo, 'repair_quotes', [
        'ticket_device_id' => $deviceId,
        'version_no' => 1,
        'prepared_by_user_id' => $adminId,
    ]);

    $insert = $pdo->prepare("INSERT INTO audit_events
        (actor_type, actor_user_id, entity_type, entity_id, action, created_at)
        VALUES ('USER', ?, ?, ?, ?, UTC_TIMESTAMP())");
    $insert->execute([$adminId, 'repair_ticket', $ticketId, 'TICKET_REVIEWED']);
    $insert->execute([$adminId, 'ticket_device', $deviceId, 'DEVICE_ASSIGNED']);
    $insert->execute([$adminId, 'repair_quote', $quoteId, 'QUOTE_PREPARED']);
    $insert->execute([$adminId, 'branch', $branchId, 'BRANCH_SETTINGS_UPDATED']);

    $nextBillVersion = $pdo->prepare(
        'SELECT COALESCE(MAX(version_no), 0) + 1 FROM repair_bills WHERE ticket_id = ?'
    );
    $nextBillVersion->execute([$ticketId]);
    $firstBillVersion = (int) $nextBillVersion->fetchColumn();
    $voidBillId = seedRow($pdo, 'repair_bills', [
        'ticket_id' => $ticketId,
        'version_no' => $firstBillVersion,
        'bill_number' => 'RTB-AUDIT-VOID',
        'bill_status' => 'VOIDED',
        'currency' => 'PHP',
        'subtotal' => '125.00',
        'total_amount' => '125.00',
        'prepared_by_user_id' => $adminId,
        'issued_at' => gmdate('Y-m-d H:i:s'),
        'voided_at' => gmdate('Y-m-d H:i:s'),
        'void_reason' => 'Private reason must not appear in the history list.',
    ]);
    $paidBillId = seedRow($pdo, 'repair_bills', [
        'ticket_id' => $ticketId,
        'version_no' => $firstBillVersion + 1,
        'bill_number' => 'RTB-AUDIT-PAID',
        'bill_status' => 'ISSUED',
        'currency' => 'PHP',
        'subtotal' => '125.00',
        'total_amount' => '125.00',
        'prepared_by_user_id' => $adminId,
        'issued_at' => gmdate('Y-m-d H:i:s'),
    ]);
    $insert->execute([$adminId, 'repair_bill', $voidBillId, 'BILL_ISSUED']);
    $insert->execute([$adminId, 'repair_bill', $voidBillId, 'BILL_VOIDED']);
    $insert->execute([$adminId, 'repair_bill', $paidBillId, 'BILL_ISSUED']);
    $insert->execute([$adminId, 'repair_bill', $paidBillId, 'COUNTER_CASH_RECEIVED']);
    $insert->execute([$adminId, 'repair_bill', $paidBillId, 'CORRECTION_RECORDED']);
    $insert->execute([$adminId, 'repair_bill', $paidBillId, 'REFUND_RECORDED']);

    $technicianQuery = $pdo->prepare(
        'SELECT u.user_id FROM users u JOIN user_branch_assignments a ON a.user_id = u.user_id
         WHERE u.role = \'TECHNICIAN\' AND a.branch_id = ? LIMIT 1'
    );
    $technicianQuery->execute([$branchId]);
    $technicianId = (int) $technicianQuery->fetchColumn();
    if ($technicianId <= 0) {
        throw new RuntimeException('Simulation data must include an assigned technician.');
    }
    $threadId = seedRow($pdo, 'customer_interaction_threads', [
        'ticket_device_id' => $deviceId,
        'thread_type' => 'UPGRADE',
        'subject' => 'Audit SSD upgrade',
        'request_category' => 'STORAGE',
        'status' => 'APPROVED',
        'opened_by' => 'CUSTOMER',
    ]);
    $pdo->prepare("INSERT INTO customer_interaction_messages
        (thread_id, sender_type, sender_user_id, message_body)
        VALUES (?, 'CUSTOMER', NULL, ?)")->execute([
            $threadId, 'PRIVATE_AUDIT_CUSTOMER_MESSAGE_DO_NOT_DISPLAY',
        ]);
    $customerEvent = $pdo->prepare("INSERT INTO audit_events
        (actor_type, actor_user_id, entity_type, entity_id, action, after_data, created_at)
        VALUES (?, ?, 'customer_interaction', ?, ?, ?, UTC_TIMESTAMP())");
    $customerEvent->execute(['CUSTOMER', null, $threadId, 'CUSTOMER_THREAD_CREATED',
        json_encode(['ticket_device_id' => $deviceId, 'thread_type' => 'UPGRADE',
            'subject' => 'Audit SSD upgrade'], JSON_THROW_ON_ERROR)]);
    $customerEvent->execute(['USER', $adminId, $threadId, 'STAFF_THREAD_UPDATED',
        json_encode(['ticket_device_id' => $deviceId, 'status' => 'APPROVED'], JSON_THROW_ON_ERROR)]);

    $partRequestId = seedRow($pdo, 'repair_part_requests', [
        'ticket_device_id' => $deviceId,
        'branch_id' => $branchId,
        'part_description' => 'Audit SSD request',
        'quantity' => '1.000',
        'reason' => 'Private technician request reason must not appear.',
        'status' => 'RESOLVED',
        'requested_by_user_id' => $technicianId,
        'reviewed_by_user_id' => $adminId,
        'review_note' => 'Private review note must not appear.',
        'reviewed_at' => gmdate('Y-m-d H:i:s'),
        'resolved_by_user_id' => $adminId,
        'resolution_note' => 'Private resolution note must not appear.',
        'resolved_at' => gmdate('Y-m-d H:i:s'),
        'version_no' => 3,
    ]);
    $partRequestEvent = $pdo->prepare("INSERT INTO audit_events
        (actor_type, actor_user_id, entity_type, entity_id, action, created_at)
        VALUES ('USER', ?, 'repair_part_request', ?, ?, UTC_TIMESTAMP())");
    $partRequestEvent->execute([$technicianId, $partRequestId, 'PART_REQUEST_CREATED']);
    $partRequestEvent->execute([$adminId, $partRequestId, 'PART_REQUEST_RESOLVE']);

    $stocktakeEvent = $pdo->prepare("INSERT INTO audit_events
        (actor_type, actor_user_id, entity_type, entity_id, action, after_data, reason, created_at)
        VALUES ('USER', ?, 'branch', ?, 'STOCKTAKE_COUNT_RECORDED', ?, 'Private count reason must stay hidden.', UTC_TIMESTAMP())");
    $stocktakeEvent->execute([$adminId, $branchId,
        json_encode(['branch_id' => $branchId, 'stocktake_id' => 42, 'part_id' => 1,
            'counted_on_hand' => 4, 'inventory_movement' => false], JSON_THROW_ON_ERROR)]);

    $unassignedBranch = seedRow($pdo, 'branches', [
        'branch_code' => 'AUDIT-OTHER',
        'branch_name' => 'Unassigned audit branch',
    ]);
    $insert->execute([$adminId, 'branch', $unassignedBranch, 'UNASSIGNED_BRANCH_CHANGE']);
    $insert->execute([$adminId, 'user', $adminId, 'STAFF_ACCOUNT_CHANGED']);

    $partId = (int) $pdo->query('SELECT part_id FROM parts ORDER BY part_id LIMIT 1')->fetchColumn();
    if ($partId <= 0) {
        throw new RuntimeException('Simulation data must include at least one inventory part.');
    }
    $insert->execute([$adminId, 'branch_inventory', $partId, 'STOCK_COUNT_ADJUSTED']);
    $pdo->prepare("UPDATE audit_events SET after_data = ?
        WHERE entity_type = 'branch_inventory' AND entity_id = ? AND action = 'STOCK_COUNT_ADJUSTED'
        ORDER BY audit_event_id DESC LIMIT 1")->execute([
            json_encode(['branch_id' => $branchId, 'quantity_on_hand' => 4], JSON_THROW_ON_ERROR),
            $partId,
        ]);
    $insert->execute([$adminId, 'part', $partId, 'ACQUISITION_COST_PROPOSED']);
    $pdo->prepare("UPDATE audit_events SET after_data = ?
        WHERE entity_type = 'part' AND entity_id = ? AND action = 'ACQUISITION_COST_PROPOSED'
        ORDER BY audit_event_id DESC LIMIT 1")->execute([
            json_encode(['branch_id' => $branchId, 'record_id' => 1], JSON_THROW_ON_ERROR),
            $partId,
        ]);

    $pdo->prepare("INSERT INTO inventory_transfers
        (transfer_code, from_branch_id, to_branch_id, status, initiated_by_user_id, dispatched_at)
        VALUES ('AUDIT-XFER-01', ?, ?, 'IN_TRANSIT', ?, UTC_TIMESTAMP())")
        ->execute([$branchId, $unassignedBranch, $adminId]);
    $transferId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO inventory_transfer_items
        (inventory_transfer_id, part_id, quantity, item_status)
        VALUES (?, ?, 2, 'IN_TRANSIT')")->execute([$transferId, $partId]);
    $transferItemId = (int) $pdo->lastInsertId();
    $insert->execute([$adminId, 'inventory_transfer', $transferId, 'PARTS_DISPATCHED']);
    $insert->execute([$adminId, 'inventory_transfer_item', $transferItemId, 'PARTS_RECEIVED']);

    $insert->execute([$adminId, 'inventory_transfer_item', $transferItemId, 'PARTS_MISSING']);
    $missingEventId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stock_transfer_loss_cases
        (inventory_transfer_item_id, missing_audit_event_id, received_at_report,
         missing_quantity, evidence_reference, report_reason, reported_by_user_id,
         reported_at, status)
        VALUES (?, ?, 0, 1, 'AUDIT-EVIDENCE-REF', 'Synthetic audit evidence fixture',
            ?, UTC_TIMESTAMP(), 'PENDING')")
        ->execute([$transferItemId, $missingEventId, $adminId]);
    $lossId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stock_transfer_evidence
        (loss_case_id, stored_name, original_filename, mime_type, file_bytes,
         sha256, uploaded_by_user_id, uploaded_at)
        VALUES (?, ?, 'audit-evidence.pdf', 'application/pdf', 100, ?, ?, UTC_TIMESTAMP())")
        ->execute([$lossId, str_repeat('a', 48) . '.pdf', str_repeat('a', 64), $adminId]);
    $evidenceId = (int) $pdo->lastInsertId();
    $insert->execute([$adminId, 'stock_transfer_evidence', $evidenceId, 'STOCK_EVIDENCE_DOWNLOADED']);

    $admin = ['role' => 'MANAGER', 'user_id' => $managerId];
    $all = auditHistoryPage($pdo, $admin, []);
    auditExpect(22, $all['total'], 'Branch Manager sees only supported events in assigned branches');
    $platform = ['role' => 'SUPER_ADMIN', 'user_id' => $platformId];
    $global = auditHistoryPage($pdo, $platform, []);
    auditExpect(true, $global['total'] > $all['total'],
        'platform Super Admin sees additional supported events across active branches without operational assignments');
    auditExpect(2, auditHistoryPage($pdo, $admin, ['category' => 'repairs'])['total'],
        'repair and device event category');
    auditExpect(1, auditHistoryPage($pdo, $admin, ['category' => 'estimates'])['total'],
        'estimate event category');
    auditExpect(6, auditHistoryPage($pdo, $admin, ['category' => 'billing'])['total'],
        'bill issuance, cash, void, correction and refund event category');
    auditExpect(4, auditHistoryPage($pdo, $admin, ['category' => 'requests'])['total'],
        'customer conversation and technician part-request event category');
    auditExpect(2, auditHistoryPage($pdo, $admin, ['q' => 'RTB-AUDIT-VOID'])['total'],
        'bill search shows issuance and void events under the original bill number');
    auditExpect(1, auditHistoryPage($pdo, $admin, ['category' => 'branches'])['total'],
        'Branch Manager branch event category is restricted to the assigned branch');
    auditExpect(7, auditHistoryPage($pdo, $admin, ['category' => 'inventory'])['total'],
        'inventory stock, acquisition-cost, transfer, loss, evidence-access and stocktake event category');
    auditExpect(1, auditHistoryPage($pdo, $admin, ['q' => 'Stocktake #42'])['total'],
        'stocktake event search uses the recorded stocktake reference');
    $billingRows = auditHistoryPage($pdo, $admin, ['category' => 'billing'])['rows'];
    auditExpect(false, array_key_exists('after_data', $billingRows[0]),
        'billing history does not expose stored before/after data or private reasons');
    $requestRows = auditHistoryPage($pdo, $admin, ['category' => 'requests'])['rows'];
    $requestJson = json_encode($requestRows, JSON_THROW_ON_ERROR);
    auditExpect(false, array_key_exists('after_data', $requestRows[0]),
        'request history does not expose stored before/after data');
    foreach (['PRIVATE_AUDIT_CUSTOMER_MESSAGE_DO_NOT_DISPLAY',
        'Private technician request reason must not appear.',
        'Private review note must not appear.',
        'Private resolution note must not appear.'] as $privateValue) {
        auditExpect(false, str_contains($requestJson, $privateValue),
            'request history omits private message and internal notes');
    }
    auditExpect(1, auditHistoryPage($pdo, $admin, ['category' => 'staff'])['total'],
        'staff-account events resolve through current active branch assignments');
    auditExpect(1, auditHistoryPage($pdo, $admin, ['q' => 'audit.admin@example.test'])['total'],
        'staff-account search includes the target account email');
    auditExpect(4, auditHistoryPage($pdo, $admin, ['q' => 'AUDIT-XFER-01'])['total'],
        'transfer and item events resolve through both transfer endpoints');
    auditExpect(6, auditHistoryPage($pdo, $admin, ['q' => 'SIM-RT-001'])['total'],
        'search matches ticket, device, customer request and technician part-request references');
    auditExpect(0, auditHistoryPage($pdo, $admin, ['q' => 'PRIVATE_AUDIT_CUSTOMER_MESSAGE_DO_NOT_DISPLAY'])['total'],
        'private customer message body is not searchable in audit history');
    auditExpect(0, auditHistoryPage($pdo, $admin, ['q' => 'UNASSIGNED_BRANCH_CHANGE'])['total'],
        'Branch Manager cannot search events from an unassigned branch');
    auditExpect(1, auditHistoryPage($pdo, $platform, ['q' => 'UNASSIGNED_BRANCH_CHANGE'])['total'],
        'platform Super Admin can review events for branches without operational assignment');

    $destinationManagerId = seedRow($pdo, 'users', [
        'full_name' => 'Destination Branch Manager',
        'email' => 'audit.destination@example.test',
        'password_hash' => password_hash('AuditTest2026!', PASSWORD_DEFAULT),
        'role' => 'MANAGER',
    ]);
    $pdo->prepare('INSERT INTO user_branch_assignments (user_id, branch_id) VALUES (?, ?)')
        ->execute([$destinationManagerId, $unassignedBranch]);
    auditExpect(4, auditHistoryPage($pdo,
        ['role' => 'MANAGER', 'user_id' => $destinationManagerId], ['category' => 'inventory'])['total'],
        'destination Branch Manager sees only transfers addressed to their assigned branch');

    $manager = ['role' => 'MANAGER', 'user_id' => $managerId];
    auditExpect(22, auditHistoryPage($pdo, $manager, [])['total'],
        'Branch Manager audit history is restricted to assigned branch records');
    auditExpect(0, auditHistoryPage($pdo, $manager, ['q' => 'UNASSIGNED_BRANCH_CHANGE'])['total'],
        'Branch Manager cannot search events from an unassigned branch');
    try {
        auditHistoryPage($pdo, ['role' => 'TECHNICIAN', 'user_id' => $technicianId], []);
        throw new RuntimeException('Technician audit access was not rejected.');
    } catch (DomainException) {
        echo "PASS unauthorized audit access rejected\\n";
    }
} finally {
    $pdo->rollBack();
}
