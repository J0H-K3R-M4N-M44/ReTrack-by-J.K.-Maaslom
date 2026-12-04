<?php
declare(strict_types=1);

require_once __DIR__ . '/../payments/repository.php';
require_once __DIR__ . '/../console/transfers.php';
require_once __DIR__ . '/../authorization/policy.php';

function deliveryCanManage(array $user): bool
{
    return rtRoleHasCapability((string) ($user['role'] ?? ''), 'delivery.manage');
}

/** Delivery actions use the Courier's assigned run plus an active branch assignment. */
function deliveryRequireAssignedBranch(PDO $pdo, int $actorId, int $branchId): void
{
    $query = $pdo->prepare("SELECT a.user_id FROM user_branch_assignments a
        JOIN users u ON u.user_id=a.user_id
        JOIN branches b ON b.branch_id=a.branch_id
        WHERE a.user_id=? AND a.branch_id=? AND u.is_active=1 AND b.is_active=1 FOR UPDATE");
    $query->execute([$actorId, $branchId]);
    if (!$query->fetchColumn()) {
        throw new DomainException('Your account is not assigned to this active delivery branch.');
    }
}

/**
 * Resolve staff access to a delivery location without allowing branch membership
 * to substitute for courier ownership.
 *
 * Branch Managers may view runs for their assigned branches. Couriers may view
 * only their own assigned run, and only an assigned Courier may post a live pin.
 */
function deliveryLocationAccess(
    PDO $pdo,
    array $user,
    int $ticketId,
    ?int $runId = null,
    bool $forWrite = false,
): array {
    $actorId = (int) ($user['user_id'] ?? 0);
    $role = (string) ($user['role'] ?? '');
    if ($actorId < 1 || $ticketId < 1) {
        throw new DomainException('A signed-in staff account and valid ticket are required.');
    }

    if ($forWrite) {
        if (!rtRoleHasCapability($role, 'delivery.assigned.view') ||
            !rtRoleHasCapability($role, 'delivery.run.execute')) {
            throw new DomainException('Only the assigned Courier may submit delivery location.');
        }
        if ($runId === null || $runId < 1) {
            throw new DomainException('An assigned delivery run ID is required.');
        }
        $query = $pdo->prepare(
            "SELECT r.delivery_run_id, r.run_status
             FROM delivery_runs r
             JOIN repair_tickets t ON t.ticket_id = r.ticket_id
             JOIN user_branch_assignments a
               ON a.user_id = ? AND a.branch_id = t.accountable_branch_id
             JOIN branches b ON b.branch_id = a.branch_id AND b.is_active = 1
             WHERE r.delivery_run_id = ? AND r.ticket_id = ? AND r.courier_user_id = ?
               AND r.run_status IN ('DISPATCHED','IN_PROGRESS')
               AND t.record_stage = 'ISSUED'
             LIMIT 1",
        );
        $query->execute([$actorId, $runId, $ticketId, $actorId]);
        $run = $query->fetch();
        if (!$run) {
            throw new DomainException('This delivery run is not assigned to your active Courier account.');
        }
        return $run;
    }

    if (deliveryCanManage($user)) {
        $query = $pdo->prepare(
            "SELECT t.ticket_id
             FROM repair_tickets t
             JOIN user_branch_assignments a
               ON a.branch_id = t.accountable_branch_id AND a.user_id = ?
             JOIN branches b ON b.branch_id = a.branch_id AND b.is_active = 1
             WHERE t.ticket_id = ? AND t.record_stage = 'ISSUED'
             LIMIT 1",
        );
        $query->execute([$actorId, $ticketId]);
        if (!$query->fetchColumn()) {
            throw new DomainException('Ticket is unavailable or outside your assigned branches.');
        }
        return ['delivery_run_id' => null];
    }

    if (rtRoleHasCapability($role, 'delivery.assigned.view')) {
        $query = $pdo->prepare(
            "SELECT r.delivery_run_id
             FROM delivery_runs r
             JOIN repair_tickets t ON t.ticket_id = r.ticket_id
             JOIN user_branch_assignments a
               ON a.user_id = ? AND a.branch_id = t.accountable_branch_id
             JOIN branches b ON b.branch_id = a.branch_id AND b.is_active = 1
             WHERE r.ticket_id = ? AND r.courier_user_id = ? AND t.record_stage = 'ISSUED'
             ORDER BY r.delivery_run_id DESC LIMIT 1",
        );
        $query->execute([$actorId, $ticketId, $actorId]);
        $run = $query->fetch();
        if (!$run) {
            throw new DomainException('No delivery run for this ticket is assigned to your Courier account.');
        }
        return $run;
    }

    throw new DomainException('Your role cannot view courier location.');
}

function deliveryMoneyCents(string $value): int
{
    return cashAmountCents($value);
}

function deliveryRunList(PDO $pdo, array $user): array
{
    $role = (string) ($user['role'] ?? '');
    $isCourier = rtRoleHasCapability($role, 'delivery.assigned.view');
    if (!deliveryCanManage($user) && !$isCourier) {
        throw new DomainException('Your role cannot view delivery runs.');
    }
    $query = $pdo->prepare(
        "SELECT r.delivery_run_id, r.run_code, r.run_status, r.assigned_at,
            r.destination_address, r.recipient_name, r.recipient_phone,
            t.ticket_code, b.bill_number, u.full_name AS courier_name,
            (SELECT COUNT(*) FROM delivery_run_items i WHERE i.delivery_run_id = r.delivery_run_id) AS device_count
        FROM delivery_runs r
        JOIN repair_tickets t ON t.ticket_id = r.ticket_id
        JOIN repair_bills b ON b.bill_id = r.bill_id
        JOIN users u ON u.user_id = r.courier_user_id
        JOIN user_branch_assignments a ON a.branch_id = r.branch_id AND a.user_id = ?
        JOIN branches active ON active.branch_id = a.branch_id AND active.is_active = 1
        WHERE (? = 0 OR r.courier_user_id = ?)
        ORDER BY r.assigned_at DESC, r.delivery_run_id DESC LIMIT 100"
    );
    $query->execute([(int) $user['user_id'], $isCourier && !deliveryCanManage($user) ? 1 : 0, (int) $user['user_id']]);
    return $query->fetchAll();
}

function deliveryAssignRun(
    PDO $pdo,
    int $actorId,
    int $ticketId,
    int $courierId,
    string $address,
    string $recipient,
    string $phone,
    string $note,
): int {
    $address = trim($address);
    $recipient = trim($recipient);
    $phone = trim($phone);
    $note = trim($note);
    if ($ticketId <= 0 || $courierId <= 0 || $address === '' || mb_strlen($address) > 500 ||
        $recipient === '' || mb_strlen($recipient) > 160 || $phone === '' || mb_strlen($phone) > 40 ||
        mb_strlen($note) > 500) {
        throw new DomainException('Enter a valid delivery destination, recipient, contact number and short note.');
    }

    $pdo->beginTransaction();
    try {
        $actor = cashLockActor($pdo, $actorId);
        if (!deliveryCanManage($actor)) {
            throw new DomainException('Only a Branch Manager can assign customer delivery.');
        }
        $ticketQuery = $pdo->prepare(
            "SELECT t.ticket_id, t.ticket_code, t.case_state, t.accountable_branch_id
            FROM repair_tickets t
            JOIN user_branch_assignments a ON a.branch_id = t.accountable_branch_id AND a.user_id = ?
            JOIN branches b ON b.branch_id = a.branch_id AND b.is_active = 1
            WHERE t.ticket_id = ? AND t.record_stage = 'ISSUED' AND t.case_state = 'OPEN'
            FOR UPDATE"
        );
        $ticketQuery->execute([$actorId, $ticketId]);
        $ticket = $ticketQuery->fetch();
        if (!$ticket) {
            throw new DomainException('Ticket unavailable, closed, or outside your assigned branches.');
        }
        $branchId = (int) $ticket['accountable_branch_id'];

        $courierQuery = $pdo->prepare(
            "SELECT u.user_id FROM users u
            JOIN user_branch_assignments a ON a.user_id = u.user_id
            JOIN branches b ON b.branch_id = a.branch_id
            WHERE u.user_id = ? AND u.role = 'COURIER' AND u.is_active = 1
                AND a.branch_id = ? AND b.is_active = 1 FOR UPDATE"
        );
        $courierQuery->execute([$courierId, $branchId]);
        if (!$courierQuery->fetchColumn()) {
            throw new DomainException('Choose an active courier assigned to the ticket branch.');
        }

        $billQuery = $pdo->prepare(
            "SELECT bill_id FROM repair_bills WHERE ticket_id = ? AND bill_status = 'ISSUED'
            ORDER BY version_no DESC LIMIT 1 FOR UPDATE"
        );
        $billQuery->execute([$ticketId]);
        $billId = (int) $billQuery->fetchColumn();
        if (!$billId) {
            throw new DomainException('Issue a final bill before assigning delivery.');
        }
        $bill = cashBillForUpdate($pdo, $actor, $billId);
        cashRefreshPaymentTotals($pdo, $bill);
        cashLoadBillChanges($pdo, $bill, true);
        if ($bill['bill_status'] !== 'ISSUED' || $bill['case_state'] !== 'OPEN' ||
            $bill['balance_cents'] <= 0 || $bill['refund_due_cents'] > 0) {
            throw new DomainException('Delivery requires an open ticket with a positive outstanding bill balance.');
        }

        $devicesQuery = $pdo->prepare(
            "SELECT d.ticket_device_id, d.repair_status, d.custody_state, d.physical_location_id,
                l.branch_id AS location_branch_id
            FROM ticket_devices d
            LEFT JOIN storage_locations l ON l.location_id = d.physical_location_id
            WHERE d.ticket_id = ? ORDER BY d.child_sequence FOR UPDATE"
        );
        $devicesQuery->execute([$ticketId]);
        $devices = $devicesQuery->fetchAll();
        if (!$devices) {
            throw new DomainException('A ticket without devices cannot be assigned for delivery.');
        }
        foreach ($devices as $device) {
            if ($device['repair_status'] !== 'READY_FOR_PICKUP' ||
                $device['custody_state'] !== 'AT_LOCATION' ||
                !$device['physical_location_id'] ||
                (int) $device['location_branch_id'] !== $branchId) {
                throw new DomainException('Every device must be ready and physically present at the accountable branch.');
            }
        }

        $code = strtoupper(bin2hex(random_bytes(8)));
        $pdo->prepare(
            "INSERT INTO delivery_runs
            (run_code, branch_id, courier_user_id, ticket_id, bill_id, destination_address,
                recipient_name, recipient_phone, delivery_note, run_status, assigned_by_user_id, assigned_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'ASSIGNED', ?, UTC_TIMESTAMP())"
        )->execute([$code, $branchId, $courierId, $ticketId, $billId, $address, $recipient, $phone,
            $note !== '' ? $note : null, $actorId]);
        $runId = (int) $pdo->lastInsertId();
        $insertItem = $pdo->prepare(
            "INSERT INTO delivery_run_items (delivery_run_id, ticket_device_id) VALUES (?, ?)"
        );
        foreach ($devices as $device) {
            $insertItem->execute([$runId, (int) $device['ticket_device_id']]);
        }
        cashAudit($pdo, $actorId, 'delivery_run', $runId, 'DELIVERY_ASSIGNED', [
            'ticket_code' => $ticket['ticket_code'],
            'courier_user_id' => $courierId,
            'device_count' => count($devices),
        ]);
        $pdo->commit();
        return $runId;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

// Reassignment is allowed only before dispatch; locking the run revokes the prior courier atomically.
function deliveryReassignRun(PDO $pdo, int $actorId, int $runId, int $courierId): void
{
    if ($runId < 1 || $courierId < 1) {
        throw new DomainException('Choose a valid delivery run and courier.');
    }

    $pdo->beginTransaction();
    try {
        $actor = cashLockActor($pdo, $actorId);
        if (!deliveryCanManage($actor)) {
            throw new DomainException('Only a Branch Manager can reassign customer delivery.');
        }
        $runQuery = $pdo->prepare(
            "SELECT r.branch_id, r.courier_user_id, r.run_status
             FROM delivery_runs r
             JOIN user_branch_assignments a ON a.branch_id = r.branch_id AND a.user_id = ?
             JOIN branches b ON b.branch_id = r.branch_id AND b.is_active = 1
             WHERE r.delivery_run_id = ? FOR UPDATE"
        );
        $runQuery->execute([$actorId, $runId]);
        $run = $runQuery->fetch();
        if (!$run || $run['run_status'] !== 'ASSIGNED') {
            throw new DomainException('Only an assigned, not-yet-dispatched delivery can be reassigned.');
        }
        if ((int) $run['courier_user_id'] === $courierId) {
            throw new DomainException('Choose a different courier for reassignment.');
        }
        $courierQuery = $pdo->prepare(
            "SELECT u.user_id FROM users u
             JOIN user_branch_assignments a ON a.user_id = u.user_id
             JOIN branches b ON b.branch_id = a.branch_id
             WHERE u.user_id = ? AND u.role = 'COURIER' AND u.is_active = 1
               AND a.branch_id = ? AND b.is_active = 1 FOR UPDATE"
        );
        $courierQuery->execute([$courierId, (int) $run['branch_id']]);
        if (!$courierQuery->fetchColumn()) {
            throw new DomainException('Choose an active courier assigned to this delivery branch.');
        }

        $pdo->prepare(
            "UPDATE delivery_runs SET courier_user_id = ?
             WHERE delivery_run_id = ? AND run_status = 'ASSIGNED'"
        )->execute([$courierId, $runId]);
        cashAudit($pdo, $actorId, 'delivery_run', $runId, 'DELIVERY_COURIER_REASSIGNED', [
            'previous_courier_user_id' => (int) $run['courier_user_id'],
            'new_courier_user_id' => $courierId,
        ]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function deliveryRunDetails(PDO $pdo, array $user, int $runId): array
{
    $role = (string) ($user['role'] ?? '');
    $isCourier = rtRoleHasCapability($role, 'delivery.assigned.view');
    if (!deliveryCanManage($user) && !$isCourier) {
        throw new DomainException('Your role cannot open delivery details.');
    }
    $query = $pdo->prepare(
        "SELECT r.*, t.ticket_code, b.bill_number, b.total_amount, u.full_name AS courier_name,
            COALESCE(paid.amount_paid, 0) AS amount_paid
        FROM delivery_runs r
        JOIN repair_tickets t ON t.ticket_id = r.ticket_id
        JOIN repair_bills b ON b.bill_id = r.bill_id
        JOIN users u ON u.user_id = r.courier_user_id
        JOIN user_branch_assignments a ON a.branch_id = r.branch_id AND a.user_id = ?
        JOIN branches active ON active.branch_id = a.branch_id AND active.is_active = 1
        LEFT JOIN (
            SELECT bill_id, SUM(amount) AS amount_paid FROM repair_bill_payments GROUP BY bill_id
        ) paid ON paid.bill_id = b.bill_id
        WHERE r.delivery_run_id = ? AND (? = 0 OR r.courier_user_id = ?)"
    );
    $query->execute([(int) $user['user_id'], $runId, $isCourier && !deliveryCanManage($user) ? 1 : 0, (int) $user['user_id']]);
    $run = $query->fetch();
    if (!$run) {
        throw new DomainException('Delivery run unavailable or outside your assignment.');
    }
    cashRefreshPaymentTotals($pdo, $run);
    cashLoadBillChanges($pdo, $run);
    $items = $pdo->prepare(
        "SELECT i.delivery_run_item_id, i.item_status, d.item_code, d.device_type_snapshot,
            d.model_snapshot, d.repair_status, d.custody_state
        FROM delivery_run_items i JOIN ticket_devices d ON d.ticket_device_id = i.ticket_device_id
        WHERE i.delivery_run_id = ? ORDER BY d.child_sequence"
    );
    $items->execute([$runId]);
    $run['items'] = $items->fetchAll();
    $attempts = $pdo->prepare(
        "SELECT a.attempt_no, a.outcome, a.note, a.public_summary, a.attempted_at,
            a.recipient_name, a.cash_received, u.full_name AS recorded_by
        FROM delivery_attempts a JOIN users u ON u.user_id = a.recorded_by_user_id
        WHERE a.delivery_run_id = ? ORDER BY a.attempt_no DESC"
    );
    $attempts->execute([$runId]);
    $run['attempts'] = $attempts->fetchAll();
    return $run;
}

function deliveryTicketForUpdate(PDO $pdo, array $actor, int $ticketId): array
{
    $query = $pdo->prepare(
        "SELECT ticket_id, case_state, accountable_branch_id FROM repair_tickets
        WHERE ticket_id = ? AND record_stage = 'ISSUED' AND case_state = 'OPEN'
        AND EXISTS (
            SELECT 1 FROM user_branch_assignments a
            JOIN branches b ON b.branch_id = a.branch_id AND b.is_active = 1
            WHERE a.user_id = ? AND a.branch_id = repair_tickets.accountable_branch_id
        ) FOR UPDATE"
    );
    $query->execute([$ticketId, (int) $actor['user_id']]);
    $ticket = $query->fetch();
    if (!$ticket) {
        throw new DomainException('Ticket unavailable or already closed.');
    }
    $devices = $pdo->prepare(
        "SELECT d.ticket_device_id, d.item_code, d.repair_status, d.custody_state,
            d.physical_location_id, l.branch_id AS location_branch_id, l.location_type
        FROM ticket_devices d LEFT JOIN storage_locations l ON l.location_id = d.physical_location_id
        WHERE d.ticket_id = ? ORDER BY d.child_sequence FOR UPDATE"
    );
    $devices->execute([$ticketId]);
    $ticket['devices'] = $devices->fetchAll();
    return $ticket;
}

function deliveryTransitBlockers(array $bill, array $ticket): array
{
    $blockers = [];
    if ($bill['bill_status'] !== 'ISSUED' || $bill['case_state'] !== 'OPEN') {
        $blockers[] = 'Only an issued bill on an open ticket can be delivered.';
    }
    if ($bill['balance_cents'] <= 0 || $bill['refund_due_cents'] > 0) {
        $blockers[] = 'Collect the exact positive remaining bill balance before delivery.';
    }
    if (!$ticket['devices']) {
        $blockers[] = 'This ticket has no devices to deliver.';
    }
    foreach ($ticket['devices'] as $device) {
        if ($device['repair_status'] !== 'READY_FOR_PICKUP') {
            $blockers[] = $device['item_code'] . ' is not ready for pickup.';
        }
        if ($device['custody_state'] !== 'IN_TRANSIT' || !$device['physical_location_id'] ||
            $device['location_type'] !== 'TRANSIT' ||
            (int) $device['location_branch_id'] !== (int) $ticket['accountable_branch_id']) {
            $blockers[] = $device['item_code'] . ' is not in the assigned courier transit custody.';
        }
    }
    return $blockers;
}

function deliveryDispatchRun(PDO $pdo, int $actorId, int $runId): void
{
    $pdo->beginTransaction();
    try {
        $actor = cashLockActor($pdo, $actorId);
        $query = $pdo->prepare('SELECT * FROM delivery_runs WHERE delivery_run_id = ? FOR UPDATE');
        $query->execute([$runId]);
        $run = $query->fetch();
        if (!$run || !rtRoleHasCapability((string) $actor['role'], 'delivery.run.execute') ||
            (int) $run['courier_user_id'] !== $actorId || $run['run_status'] !== 'ASSIGNED') {
            throw new DomainException('Only the currently assigned courier can dispatch this run.');
        }
        deliveryRequireAssignedBranch($pdo, $actorId, (int) $run['branch_id']);
        $transitQuery = $pdo->prepare(
            "SELECT location_id FROM storage_locations WHERE location_type = 'TRANSIT'
            AND is_active = 1 AND (branch_id = ? OR branch_id IS NULL)
            ORDER BY branch_id DESC, location_id LIMIT 1 FOR UPDATE"
        );
        $transitQuery->execute([(int) $run['branch_id']]);
        $transitId = (int) $transitQuery->fetchColumn();
        if (!$transitId) {
            throw new DomainException('The branch needs an active transit location before dispatch.');
        }
        $ticket = deliveryTicketForUpdate($pdo, $actor, (int) $run['ticket_id']);
        $itemsQuery = $pdo->prepare(
            'SELECT ticket_device_id FROM delivery_run_items WHERE delivery_run_id = ? ORDER BY ticket_device_id FOR UPDATE'
        );
        $itemsQuery->execute([$runId]);
        $runDeviceIds = array_map('intval', $itemsQuery->fetchAll(PDO::FETCH_COLUMN));
        $ticketDeviceIds = array_map(static fn(array $device): int => (int) $device['ticket_device_id'], $ticket['devices']);
        sort($runDeviceIds);
        sort($ticketDeviceIds);
        if (!$runDeviceIds || $runDeviceIds !== $ticketDeviceIds) {
            throw new DomainException('Every device on the ticket must be included in this delivery run.');
        }
        foreach ($ticket['devices'] as $device) {
            if ($device['repair_status'] !== 'READY_FOR_PICKUP' ||
                $device['custody_state'] !== 'AT_LOCATION' || !$device['physical_location_id'] ||
                (int) $device['location_branch_id'] !== (int) $run['branch_id']) {
                throw new DomainException('Every device must still be ready and present at the branch before dispatch.');
            }
            $deviceId = (int) $device['ticket_device_id'];
            $pdo->prepare("UPDATE ticket_devices SET custody_state = 'IN_TRANSIT', physical_location_id = ?
                WHERE ticket_device_id = ?")->execute([$transitId, $deviceId]);
            $pdo->prepare("INSERT INTO device_custody_events
                (ticket_device_id,event_type,from_location_id,to_location_id,performed_by_user_id,note,happened_at)
                VALUES (?,'LOCATION_CHANGED',?,?,?,'Dispatched for customer delivery',UTC_TIMESTAMP())")
                ->execute([$deviceId, (int) $device['physical_location_id'], $transitId, $actorId]);
            $pdo->prepare("INSERT INTO ticket_operational_events
                (ticket_device_id,event_type,note,customer_visible,recorded_by_user_id,occurred_at)
                VALUES (?,'OUT_FOR_DELIVERY','Device dispatched for customer delivery',1,?,UTC_TIMESTAMP())")
                ->execute([$deviceId, $actorId]);
        }
        $pdo->prepare(
            "UPDATE delivery_runs SET run_status = 'DISPATCHED', dispatched_at = UTC_TIMESTAMP()
            WHERE delivery_run_id = ? AND run_status = 'ASSIGNED'"
        )->execute([$runId]);
        cashAudit($pdo, $actorId, 'delivery_run', $runId, 'DELIVERY_DISPATCHED', []);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function deliveryBillForUpdate(PDO $pdo, array $actor, int $billId): array
{
    if (!rtRoleHasCapability((string) ($actor['role'] ?? ''), 'delivery.cod.collect')) {
        throw new DomainException('Your role cannot collect a delivery payment.');
    }
    $query = $pdo->prepare(
        "SELECT rb.bill_id, rb.ticket_id, rb.bill_number, rb.bill_status, rb.total_amount,
            rb.currency, rb.updated_at, t.ticket_code, t.case_state, t.closure_outcome,
            t.accountable_branch_id, b.branch_name,
            COALESCE(payments.amount_paid, 0) AS amount_paid,
            COALESCE(payments.latest_payment_id, 0) AS latest_payment_id
        FROM repair_bills rb
        JOIN repair_tickets t ON t.ticket_id = rb.ticket_id
        JOIN branches b ON b.branch_id = t.accountable_branch_id
        LEFT JOIN (
            SELECT bill_id, SUM(amount) AS amount_paid, MAX(payment_id) AS latest_payment_id
            FROM repair_bill_payments GROUP BY bill_id
        ) payments ON payments.bill_id = rb.bill_id
        WHERE rb.bill_id = ? AND t.record_stage = 'ISSUED'
        AND EXISTS (
            SELECT 1 FROM user_branch_assignments a
            JOIN branches active ON active.branch_id = a.branch_id
            WHERE a.user_id = ? AND active.is_active = 1
                AND a.branch_id = t.accountable_branch_id
        ) FOR UPDATE"
    );
    $query->execute([$billId, (int) $actor['user_id']]);
    $bill = $query->fetch();
    if (!$bill) {
        throw new DomainException('Bill unavailable or outside your assigned branch.');
    }
    return $bill;
}

function deliveryRecordAttempt(
    PDO $pdo,
    int $actorId,
    int $runId,
    string $outcome,
    string $note,
    string $publicSummary,
    string $recipient,
    string $relationship,
    string $conditionConfirmed,
    string $cashText,
): void {
    $outcomes = ['DELIVERED', 'CUSTOMER_UNAVAILABLE', 'ADDRESS_ISSUE', 'CUSTOMER_DECLINED', 'OTHER_EXCEPTION'];
    $note = trim($note);
    $recipient = trim($recipient);
    $publicSummary = match ($outcome) {
        'DELIVERED' => 'Your repaired device was delivered.',
        'CUSTOMER_UNAVAILABLE' => 'A delivery attempt was made. Our team will contact you about the next step.',
        'ADDRESS_ISSUE' => 'Our team needs to confirm the delivery address and will contact you.',
        'CUSTOMER_DECLINED' => 'Delivery was not completed. Our team will contact you about the next step.',
        default => 'Delivery could not be completed. Our team will contact you about the next step.',
    };
    if (!in_array($outcome, $outcomes, true) || mb_strlen($note) > 500 ||
        mb_strlen($publicSummary) > 240) {
        throw new DomainException('Choose a valid delivery outcome and keep notes within the limits.');
    }
    $successful = $outcome === 'DELIVERED';
    if (!$successful && ($recipient !== '' || $relationship !== '' ||
        $conditionConfirmed === 'yes' || trim($cashText) !== '')) {
        throw new DomainException('A failed attempt cannot record recipient confirmation or cash.');
    }
    if ($successful && ($recipient === '' || mb_strlen($recipient) > 160 ||
        !in_array($relationship, ['CUSTOMER', 'AUTHORIZED_REPRESENTATIVE'], true) ||
        $conditionConfirmed !== 'yes')) {
        throw new DomainException('Successful delivery needs a recipient, relationship and device-condition confirmation.');
    }

    $pdo->beginTransaction();
    try {
        $actor = cashLockActor($pdo, $actorId);
        if (!rtRoleHasCapability((string) $actor['role'], 'delivery.run.execute')) {
            throw new DomainException('Only an assigned Courier can record a delivery attempt.');
        }
        $runQuery = $pdo->prepare('SELECT * FROM delivery_runs WHERE delivery_run_id = ? FOR UPDATE');
        $runQuery->execute([$runId]);
        $run = $runQuery->fetch();
        if (!$run || (int) $run['courier_user_id'] !== $actorId ||
            !in_array($run['run_status'], ['DISPATCHED', 'IN_PROGRESS'], true)) {
            throw new DomainException('This run is not currently assigned to your active delivery queue.');
        }
        deliveryRequireAssignedBranch($pdo, $actorId, (int) $run['branch_id']);

        // A CUSTOMER confirmation must match the recipient verified at dispatch.
        // A different person must be explicitly recorded as an authorized representative.
        if ($successful && $relationship === 'CUSTOMER') {
            $normalizeRecipient = static function (string $value): string {
                $normalized = preg_replace('/\\s+/u', ' ', mb_strtolower(trim($value)));
                return is_string($normalized) ? $normalized : '';
            };
            if ($normalizeRecipient($recipient) !==
                $normalizeRecipient((string) ($run['recipient_name'] ?? ''))) {
                throw new DomainException('The recipient does not match the named delivery recipient. Confirm an authorized representative instead.');
            }
        }

        $attemptCount = $pdo->prepare(
            'SELECT attempt_no FROM delivery_attempts WHERE delivery_run_id = ? ORDER BY attempt_no DESC LIMIT 1 FOR UPDATE'
        );
        $attemptCount->execute([$runId]);
        $attemptNo = (int) $attemptCount->fetchColumn() + 1;
        if ($attemptNo > 65535) {
            throw new DomainException('The delivery attempt limit has been reached.');
        }

        if (!$successful) {
            $pdo->prepare(
                "INSERT INTO delivery_attempts
                (delivery_run_id, attempt_no, outcome, note, public_summary, recorded_by_user_id, attempted_at)
                VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())"
            )->execute([$runId, $attemptNo, $outcome, $note !== '' ? $note : null,
                $publicSummary !== '' ? $publicSummary : null, $actorId]);
            $pdo->prepare("UPDATE delivery_runs SET run_status = 'IN_PROGRESS' WHERE delivery_run_id = ?")
                ->execute([$runId]);
            $deviceQuery = $pdo->prepare(
                "SELECT i.ticket_device_id, d.physical_location_id FROM delivery_run_items i
                JOIN ticket_devices d ON d.ticket_device_id = i.ticket_device_id
                WHERE i.delivery_run_id = ? ORDER BY i.ticket_device_id FOR UPDATE"
            );
            $deviceQuery->execute([$runId]);
            foreach ($deviceQuery->fetchAll() as $device) {
            $pdo->prepare("INSERT INTO device_custody_events
                    (ticket_device_id,event_type,from_location_id,to_location_id,performed_by_user_id,note,happened_at)
                    VALUES (?,'DELIVERY_ATTEMPTED',?,?,?, ?,UTC_TIMESTAMP())")
                    ->execute([(int) $device['ticket_device_id'], (int) $device['physical_location_id'],
                        (int) $device['physical_location_id'], $actorId, $note !== '' ? $note : $outcome]);
                $pdo->prepare("INSERT INTO ticket_operational_events
                    (ticket_device_id,event_type,note,customer_visible,recorded_by_user_id,occurred_at)
                    VALUES (?,'DELIVERY_ATTEMPTED',?,?,?,UTC_TIMESTAMP())")
                    ->execute([(int) $device['ticket_device_id'],
                        $publicSummary !== '' ? $publicSummary : 'Delivery was attempted. Staff will follow up.',
                        $publicSummary !== '' ? 1 : 0, $actorId]);
            }
            cashAudit($pdo, $actorId, 'delivery_run', $runId, 'DELIVERY_ATTEMPT_FAILED', [
                'outcome' => $outcome,
            ]);
            $pdo->commit();
            return;
        }

        $bill = deliveryBillForUpdate($pdo, $actor, (int) $run['bill_id']);
        cashRefreshPaymentTotals($pdo, $bill);
        cashLoadBillChanges($pdo, $bill, true);
        if ($bill['bill_status'] !== 'ISSUED' || $bill['case_state'] !== 'OPEN' ||
            $bill['balance_cents'] <= 0 || $bill['refund_due_cents'] > 0) {
            throw new DomainException('COD requires an open issued bill with a positive remaining balance.');
        }
        $cashCents = cashAmountCents($cashText);
        if ($cashCents !== $bill['balance_cents']) {
            throw new DomainException('Collect the exact current bill balance. Partial COD and overpayment are not allowed.');
        }
        $ticket = deliveryTicketForUpdate($pdo, $actor, (int) $run['ticket_id']);
        if ((int) $ticket['ticket_id'] !== (int) $bill['ticket_id']) {
            throw new DomainException('The delivery run and bill no longer match.');
        }
        $blockers = deliveryTransitBlockers($bill, $ticket);
        if ($blockers) {
            throw new DomainException($blockers[0]);
        }
        $itemsQuery = $pdo->prepare(
            'SELECT ticket_device_id FROM delivery_run_items WHERE delivery_run_id = ? ORDER BY ticket_device_id FOR UPDATE'
        );
        $itemsQuery->execute([$runId]);
        $runDeviceIds = array_map('intval', $itemsQuery->fetchAll(PDO::FETCH_COLUMN));
        $ticketDeviceIds = array_map(
            static fn(array $device): int => (int) $device['ticket_device_id'],
            $ticket['devices'],
        );
        sort($runDeviceIds);
        sort($ticketDeviceIds);
        if (!$runDeviceIds || $runDeviceIds !== $ticketDeviceIds) {
            throw new DomainException('Every device on the ticket must be included in this delivery run.');
        }

        $pdo->prepare(
            "INSERT INTO delivery_attempts
            (delivery_run_id, attempt_no, outcome, note, public_summary, recipient_name,
                recipient_relationship, condition_confirmed, cash_received, recorded_by_user_id, attempted_at)
            VALUES (?, ?, 'DELIVERED', ?, ?, ?, ?, 1, ?, ?, UTC_TIMESTAMP())"
        )->execute([$runId, $attemptNo, $note !== '' ? $note : null,
            $publicSummary !== '' ? $publicSummary : 'Repair delivered to the customer.',
            $recipient, $relationship, cashAmountText($cashCents), $actorId]);
        $attemptId = (int) $pdo->lastInsertId();
        $pdo->prepare(
            "INSERT INTO repair_bill_payments
            (bill_id, payment_method, amount, request_key, delivery_attempt_id, received_by_user_id, received_at)
            VALUES (?, 'CASH_ON_DELIVERY', ?, ?, ?, ?, UTC_TIMESTAMP())"
        )->execute([(int) $run['bill_id'], cashAmountText($cashCents),
            bin2hex(random_bytes(32)), $attemptId, $actorId]);
        $pdo->prepare('UPDATE repair_bills SET updated_at = UTC_TIMESTAMP() WHERE bill_id = ?')
            ->execute([(int) $run['bill_id']]);

        $relationshipLabel = $relationship === 'CUSTOMER' ? 'customer' : 'authorized representative';
        $handoverNote = 'Delivered to ' . $recipient . ' (' . $relationshipLabel .
            '). Recipient confirmed the device and accessories were checked.';
        foreach ($ticket['devices'] as $device) {
            $deviceId = (int) $device['ticket_device_id'];
            $pdo->prepare(
                "UPDATE ticket_devices SET repair_status = 'COMPLETED', custody_state = 'WITH_CUSTOMER',
                    physical_location_id = NULL, return_handover_at = UTC_TIMESTAMP(), return_handover_by = ?
                WHERE ticket_device_id = ?"
            )->execute([$actorId, $deviceId]);
            $pdo->prepare(
                "INSERT INTO ticket_status_events
                (ticket_device_id, from_status, to_status, actor_type, actor_user_id,
                    internal_note, public_summary, is_customer_visible, created_at)
                VALUES (?, ?, 'COMPLETED', 'USER', ?, ?, ?, 1, UTC_TIMESTAMP())"
            )->execute([$deviceId, $device['repair_status'], $actorId, $handoverNote,
                $publicSummary !== '' ? $publicSummary : 'Repair delivered to the customer.']);
            $pdo->prepare(
                "INSERT INTO device_custody_events
                (ticket_device_id, event_type, from_location_id, performed_by_user_id, note, happened_at)
                VALUES (?, 'RETURNED_TO_CUSTOMER', ?, ?, ?, UTC_TIMESTAMP())"
            )->execute([$deviceId, $device['physical_location_id'], $actorId, $handoverNote]);
            $pdo->prepare(
                "INSERT INTO ticket_operational_events
                (ticket_device_id, event_type, note, customer_visible, recorded_by_user_id, occurred_at)
                VALUES (?, 'DELIVERY_CONFIRMED', ?, 1, ?, UTC_TIMESTAMP())"
            )->execute([$deviceId, $publicSummary !== '' ? $publicSummary : 'Repair delivered to the customer.', $actorId]);
        }
        $pdo->prepare(
            "UPDATE delivery_run_items SET item_status = 'DELIVERED', delivered_at = UTC_TIMESTAMP()
            WHERE delivery_run_id = ? AND item_status = 'OPEN'"
        )->execute([$runId]);
        $pdo->prepare(
            "UPDATE repair_tickets SET case_state = 'CLOSED', closure_outcome = 'ALL_COMPLETED',
                closed_at = UTC_TIMESTAMP() WHERE ticket_id = ? AND case_state = 'OPEN'"
        )->execute([(int) $run['ticket_id']]);
        $pdo->prepare(
            "UPDATE delivery_runs SET run_status = 'COMPLETED' WHERE delivery_run_id = ?"
        )->execute([$runId]);
        $pdo->prepare(
            "INSERT INTO delivery_cash_remittances
            (delivery_run_id, courier_user_id, expected_amount, remittance_status, created_at)
            VALUES (?, ?, ?, 'PENDING', UTC_TIMESTAMP())"
        )->execute([$runId, $actorId, cashAmountText($cashCents)]);
        cashAudit($pdo, $actorId, 'delivery_run', $runId, 'COD_DELIVERED', [
            'bill_id' => (int) $run['bill_id'],
            'amount' => cashAmountText($cashCents),
            'delivery_attempt_id' => $attemptId,
        ]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function deliveryReceiveRemittance(
    PDO $pdo,
    int $actorId,
    int $runId,
    string $countedText,
    string $varianceReason,
): void {
    $counted = cashAmountCents($countedText);
    $reason = trim($varianceReason);
    if ($counted < 0 || mb_strlen($reason) > 500) {
        throw new DomainException('Enter a valid counted amount and a short variance reason.');
    }
    $pdo->beginTransaction();
    try {
        $actor = cashLockActor($pdo, $actorId);
        if (!rtRoleHasCapability((string) $actor['role'], 'delivery.remittance.receive')) {
            throw new DomainException('Only Front Desk can receive courier remittances.');
        }
        $query = $pdo->prepare(
            "SELECT r.*, b.branch_name FROM delivery_runs r
            JOIN branches b ON b.branch_id = r.branch_id
            JOIN user_branch_assignments a ON a.branch_id = r.branch_id AND a.user_id = ?
            WHERE r.delivery_run_id = ? AND b.is_active = 1 FOR UPDATE"
        );
        $query->execute([$actorId, $runId]);
        $run = $query->fetch();
        if (!$run || $run['run_status'] !== 'COMPLETED') {
            throw new DomainException('Only a completed delivery assigned to your branch can be reconciled.');
        }
        $remittanceQuery = $pdo->prepare(
            'SELECT * FROM delivery_cash_remittances WHERE delivery_run_id = ? FOR UPDATE'
        );
        $remittanceQuery->execute([$runId]);
        $remittance = $remittanceQuery->fetch();
        if (!$remittance || $remittance['remittance_status'] !== 'PENDING' ||
            (int) $remittance['courier_user_id'] === $actorId) {
            throw new DomainException('This remittance is unavailable or must be received by someone other than the courier.');
        }
        $expected = cashAmountCents((string) $remittance['expected_amount']);
        if ($counted !== $expected && $reason === '') {
            throw new DomainException('Explain any difference between the courier collection and the counted cash.');
        }
        $pdo->prepare(
            "UPDATE delivery_cash_remittances SET counted_amount = ?, variance_reason = ?,
                remittance_status = 'RECEIVED', received_by_user_id = ?, received_at = UTC_TIMESTAMP()
            WHERE remittance_id = ? AND remittance_status = 'PENDING'"
        )->execute([cashAmountText($counted), $reason !== '' ? $reason : null, $actorId,
            (int) $remittance['remittance_id']]);
        cashAudit($pdo, $actorId, 'delivery_remittance', (int) $remittance['remittance_id'],
            'COURIER_CASH_RECEIVED', [
                'expected_amount' => cashAmountText($expected),
                'counted_amount' => cashAmountText($counted),
                'variance' => cashAmountText($counted - $expected),
            ]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function deliveryReviewRemittance(
    PDO $pdo,
    int $actorId,
    int $runId,
    string $decisionNote,
): void {
    $note = trim($decisionNote);
    if ($note === '' || mb_strlen($note) > 500) {
        throw new DomainException('Enter a short independent remittance review note.');
    }
    $pdo->beginTransaction();
    try {
        $actor = cashLockActor($pdo, $actorId);
        if (!rtRoleHasCapability((string) $actor['role'], 'delivery.remittance.review')) {
            throw new DomainException('Only a Branch Manager can review a courier remittance.');
        }
        $query = $pdo->prepare(
            "SELECT r.remittance_id, r.courier_user_id, r.received_by_user_id,
                r.expected_amount, r.counted_amount, r.variance_reason, r.remittance_status,
                b.branch_id
            FROM delivery_cash_remittances r
            JOIN delivery_runs d ON d.delivery_run_id = r.delivery_run_id
            JOIN branches b ON b.branch_id = d.branch_id
            JOIN user_branch_assignments a ON a.branch_id = b.branch_id AND a.user_id = ?
            WHERE r.delivery_run_id = ? AND b.is_active = 1 FOR UPDATE"
        );
        $query->execute([$actorId, $runId]);
        $remittance = $query->fetch();
        if (!$remittance || $remittance['remittance_status'] !== 'RECEIVED' ||
            (int) $remittance['courier_user_id'] === $actorId ||
            (int) $remittance['received_by_user_id'] === $actorId) {
            throw new DomainException('A different assigned manager must review a cashier-received remittance.');
        }
        $expected = cashAmountCents((string) $remittance['expected_amount']);
        $counted = cashAmountCents((string) $remittance['counted_amount']);
        if ($expected !== $counted && !$remittance['variance_reason']) {
            throw new DomainException('A cash variance must retain its reason before review.');
        }
        $pdo->prepare(
            "UPDATE delivery_cash_remittances SET remittance_status = 'REVIEWED',
                reviewed_by_user_id = ?, reviewed_at = UTC_TIMESTAMP()
            WHERE remittance_id = ? AND remittance_status = 'RECEIVED'"
        )->execute([$actorId, (int) $remittance['remittance_id']]);
        cashAudit($pdo, $actorId, 'delivery_remittance', (int) $remittance['remittance_id'],
            'COURIER_CASH_REVIEWED', [
                'expected_amount' => cashAmountText($expected),
                'counted_amount' => cashAmountText($counted),
                'review_note' => $note,
            ]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}


function deliveryRemittanceQueue(PDO $pdo, array $user): array
{
    $role = (string) ($user['role'] ?? '');
    if (!rtRoleHasCapability($role, 'delivery.remittance.review') &&
        !rtRoleHasCapability($role, 'delivery.remittance.receive')) {
        throw new DomainException('Your role cannot access courier cash remittances.');
    }
    $query = $pdo->prepare(
        "SELECT r.remittance_id, r.delivery_run_id, r.expected_amount, r.counted_amount,
            r.variance_reason, r.remittance_status, r.created_at, d.run_code, t.ticket_code,
            courier.full_name AS courier_name, receiver.full_name AS receiver_name,
            resolution.decision AS resolution_decision, resolution.decision_note AS resolution_note
        FROM delivery_cash_remittances r
        JOIN delivery_runs d ON d.delivery_run_id = r.delivery_run_id
        JOIN repair_tickets t ON t.ticket_id = d.ticket_id
        JOIN users courier ON courier.user_id = r.courier_user_id
        LEFT JOIN users receiver ON receiver.user_id = r.received_by_user_id
        LEFT JOIN delivery_remittance_resolutions resolution ON resolution.remittance_id = r.remittance_id
        JOIN user_branch_assignments a ON a.branch_id = d.branch_id AND a.user_id = ?
        JOIN branches b ON b.branch_id = a.branch_id AND b.is_active = 1
        ORDER BY r.created_at DESC, r.remittance_id DESC LIMIT 100"
    );
    $query->execute([(int) $user['user_id']]);
    return $query->fetchAll();
}


function deliveryResolveRemittance(
    PDO $pdo,
    int $actorId,
    int $runId,
    string $decision,
    string $note,
): void {
    // Only final, evidence-backed decisions are recorded. An unresolved shortage stays open.
    $decisions = ['VARIANCE_ACCEPTED', 'REPAYMENT_CONFIRMED'];
    $note = trim($note);
    if (!in_array($decision, $decisions, true) || $note === '' || mb_strlen($note) > 500) {
        throw new DomainException('Choose a valid discrepancy decision and enter a note of 1–500 characters.');
    }

    $pdo->beginTransaction();
    try {
        $actor = cashLockActor($pdo, $actorId);
        if (!rtRoleHasCapability((string) $actor['role'], 'delivery.remittance.review')) {
            throw new DomainException('Only a Branch Manager can resolve a remittance discrepancy.');
        }
        $query = $pdo->prepare(
            "SELECT r.remittance_id, r.courier_user_id, r.received_by_user_id,
                r.expected_amount, r.counted_amount, r.remittance_status
             FROM delivery_cash_remittances r
             JOIN delivery_runs d ON d.delivery_run_id = r.delivery_run_id
             JOIN user_branch_assignments a ON a.branch_id = d.branch_id AND a.user_id = ?
             JOIN branches b ON b.branch_id = d.branch_id AND b.is_active = 1
             WHERE r.delivery_run_id = ? FOR UPDATE"
        );
        $query->execute([$actorId, $runId]);
        $remittance = $query->fetch();
        if (!$remittance || $remittance['remittance_status'] !== 'REVIEWED' ||
            (int) $remittance['courier_user_id'] === $actorId ||
            (int) $remittance['received_by_user_id'] === $actorId) {
            throw new DomainException('A different assigned manager must resolve an independently reviewed remittance.');
        }
        $expected = cashAmountCents((string) $remittance['expected_amount']);
        $counted = cashAmountCents((string) $remittance['counted_amount']);
        if ($expected === $counted) {
            throw new DomainException('This remittance has no cash discrepancy to resolve.');
        }
        $existing = $pdo->prepare(
            'SELECT resolution_id FROM delivery_remittance_resolutions WHERE remittance_id = ? FOR UPDATE'
        );
        $existing->execute([(int) $remittance['remittance_id']]);
        if ($existing->fetchColumn()) {
            throw new DomainException('A discrepancy decision has already been recorded for this remittance.');
        }
        if ($decision === 'REPAYMENT_CONFIRMED' && $counted >= $expected) {
            throw new DomainException('Repayment confirmation is only valid for a cash shortage.');
        }
        if ($decision === 'VARIANCE_ACCEPTED' && $counted < $expected) {
            throw new DomainException('A shortage stays unresolved until the returned cash is physically verified.');
        }
        $insert = $pdo->prepare(
            "INSERT INTO delivery_remittance_resolutions
                (remittance_id, decision, decision_note, decided_by_user_id, decided_at)
             VALUES (?, ?, ?, ?, UTC_TIMESTAMP())"
        );
        $insert->execute([(int) $remittance['remittance_id'], $decision, $note, $actorId]);
        cashAudit($pdo, $actorId, 'delivery_remittance', (int) $remittance['remittance_id'],
            'COURIER_CASH_DISCREPANCY_DECIDED', [
                'decision' => $decision,
                'expected_amount' => cashAmountText($expected),
                'counted_amount' => cashAmountText($counted),
                'decision_note' => $note,
            ]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}


function deliveryCancelAssignedRun(
    PDO $pdo,
    int $actorId,
    int $runId,
    string $reason,
    bool $confirmed,
): void {
    $reason = trim($reason);
    if (!$confirmed || $reason === '' || mb_strlen($reason) < 10 || mb_strlen($reason) > 500) {
        throw new DomainException('Confirm the run was not dispatched and enter a reason of 10–500 characters.');
    }

    $pdo->beginTransaction();
    try {
        $actor = cashLockActor($pdo, $actorId);
        if (!deliveryCanManage($actor)) {
            throw new DomainException('Only a Branch Manager can cancel an assigned delivery.');
        }
        $query = $pdo->prepare(
            "SELECT r.* FROM delivery_runs r
             JOIN user_branch_assignments a ON a.branch_id = r.branch_id AND a.user_id = ?
             JOIN branches b ON b.branch_id = a.branch_id AND b.is_active = 1
             WHERE r.delivery_run_id = ? FOR UPDATE"
        );
        $query->execute([$actorId, $runId]);
        $run = $query->fetch();
        if (!$run || $run['run_status'] !== 'ASSIGNED') {
            throw new DomainException('Only a delivery that has not been dispatched can be cancelled here.');
        }
        $attemptQuery = $pdo->prepare(
            'SELECT COUNT(*) FROM delivery_attempts WHERE delivery_run_id = ?'
        );
        $attemptQuery->execute([$runId]);
        if ((int) $attemptQuery->fetchColumn() !== 0) {
            throw new DomainException('A delivery with recorded attempts must be physically returned to the branch.');
        }
        $ticket = deliveryTicketForUpdate($pdo, $actor, (int) $run['ticket_id']);
        foreach ($ticket['devices'] as $device) {
            if ($device['custody_state'] !== 'AT_LOCATION' ||
                (int) $device['location_branch_id'] !== (int) $run['branch_id']) {
                throw new DomainException('Every device must remain in branch custody before an assigned delivery can be cancelled.');
            }
        }

        $pdo->prepare(
            "UPDATE delivery_run_items SET item_status = 'CANCELLED'
             WHERE delivery_run_id = ? AND item_status = 'OPEN'"
        )->execute([$runId]);
        $pdo->prepare(
            "UPDATE delivery_runs SET run_status = 'CANCELLED'
             WHERE delivery_run_id = ? AND run_status = 'ASSIGNED'"
        )->execute([$runId]);
        cashAudit($pdo, $actorId, 'delivery_run', $runId, 'DELIVERY_CANCELLED_BEFORE_DISPATCH', [
            'reason' => $reason,
            'courier_user_id' => (int) $run['courier_user_id'],
        ]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function deliveryReturnRun(
    PDO $pdo,
    int $actorId,
    int $runId,
    int $locationId,
    string $reason,
    bool $confirmed,
): void {
    $reason = trim($reason);
    if (!$confirmed || $reason === '' || mb_strlen($reason) < 10 || mb_strlen($reason) > 500) {
        throw new DomainException('Confirm the physical return and enter a reason of 10–500 characters.');
    }
    $pdo->beginTransaction();
    try {
        $actor = cashLockActor($pdo, $actorId);
        if (!deliveryCanManage($actor)) {
            throw new DomainException('Only a Branch Manager can confirm a returned delivery.');
        }
        $query = $pdo->prepare(
            "SELECT r.* FROM delivery_runs r
            JOIN user_branch_assignments a ON a.branch_id = r.branch_id AND a.user_id = ?
            JOIN branches b ON b.branch_id = a.branch_id AND b.is_active = 1
            WHERE r.delivery_run_id = ? FOR UPDATE"
        );
        $query->execute([$actorId, $runId]);
        $run = $query->fetch();
        if (!$run || !in_array($run['run_status'], ['DISPATCHED', 'IN_PROGRESS'], true)) {
            throw new DomainException('Only a dispatched, active delivery run can be physically returned.');
        }

        $locationQuery = $pdo->prepare(
            "SELECT location_id FROM storage_locations WHERE location_id = ? AND branch_id = ?
            AND is_active = 1 AND location_type IN ('BRANCH_BIN','WORKBENCH') FOR UPDATE"
        );
        $locationQuery->execute([$locationId, (int) $run['branch_id']]);
        if (!$locationQuery->fetchColumn()) {
            throw new DomainException('Choose an active branch bin or workbench for the physically returned devices.');
        }

        $ticket = deliveryTicketForUpdate($pdo, $actor, (int) $run['ticket_id']);
        foreach ($ticket['devices'] as $device) {
            if ($device['custody_state'] !== 'IN_TRANSIT' ||
                (int) $device['location_branch_id'] !== (int) $run['branch_id'] ||
                $device['location_type'] !== 'TRANSIT') {
                throw new DomainException('Every device must still be in this courier run before confirming its physical return.');
            }
            $deviceId = (int) $device['ticket_device_id'];
            $pdo->prepare(
                "UPDATE ticket_devices SET custody_state = 'AT_LOCATION', physical_location_id = ?
                WHERE ticket_device_id = ?"
            )->execute([$locationId, $deviceId]);
            $pdo->prepare(
                "INSERT INTO device_custody_events
                (ticket_device_id,event_type,from_location_id,to_location_id,performed_by_user_id,note,happened_at)
                VALUES (?,'LOCATION_CHANGED',?,?,?, ?,UTC_TIMESTAMP())"
            )->execute([$deviceId, (int) $device['physical_location_id'], $locationId, $actorId, $reason]);
        }

        $pdo->prepare(
            "UPDATE delivery_run_items SET item_status = 'RETURNED', returned_at = UTC_TIMESTAMP()
            WHERE delivery_run_id = ? AND item_status = 'OPEN'"
        )->execute([$runId]);
        $pdo->prepare(
            "UPDATE delivery_runs SET run_status = 'RETURNED', returned_at = UTC_TIMESTAMP()
            WHERE delivery_run_id = ?"
        )->execute([$runId]);
        cashAudit($pdo, $actorId, 'delivery_run', $runId, 'DELIVERY_RETURNED_TO_BRANCH', [
            'location_id' => $locationId,
            'reason' => $reason,
        ]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
