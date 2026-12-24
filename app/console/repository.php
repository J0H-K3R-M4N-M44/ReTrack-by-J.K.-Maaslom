<?php
declare(strict_types=1);
require_once __DIR__ . '/../dashboard_data.php';
require_once __DIR__ . '/../authorization/policy.php';
require_once __DIR__ . '/workspace.php';
require_once __DIR__ . '/../intake/repository.php';

// Ticket scope is shared by lists, details and writes.
require_once __DIR__ . '/../inventory/reservations.php';

function consoleScope(array $user): array
{
    $role = (string) ($user['role'] ?? '');
    if (!rtRoleHasCapability($role, 'branch.operations.view') &&
        !rtRoleHasCapability($role, 'branch.readonly.view') &&
        !rtRoleHasCapability($role, 'repair.queue.manage') &&
        !rtRoleHasCapability($role, 'repair.assigned.view') &&
        !rtRoleHasCapability($role, 'delivery.assigned.view')) {
        throw new DomainException('Your role cannot access branch operational records.');
    }
    $sql = "t.record_stage = 'ISSUED' AND EXISTS (
        SELECT 1 FROM user_branch_assignments a JOIN branches b ON b.branch_id = a.branch_id
        WHERE a.user_id = ? AND b.is_active = 1 AND a.branch_id = t.accountable_branch_id)";
    $params = [(int) $user['user_id']];
    if ($user['role'] === 'TECHNICIAN') {
        $sql .= ' AND d.assigned_technician_id = ?';
        $params[] = (int) $user['user_id'];
    } elseif (rtRoleHasCapability((string) $user['role'], 'delivery.assigned.view')) {
        // Courier workspace rows are limited to tickets with a run currently assigned to this courier.
        $sql .= " AND EXISTS (
            SELECT 1 FROM delivery_runs courier_run
            WHERE courier_run.ticket_id = t.ticket_id
                AND courier_run.courier_user_id = ?
                AND courier_run.run_status IN ('ASSIGNED','DISPATCHED','IN_PROGRESS','COMPLETED','RETURNED')
        )";
        $params[] = (int) $user['user_id'];
    }
    return [$sql, $params];
}

function consoleDevices(PDO $pdo, array $user, array $input): array
{
    $role = (string) ($user['role'] ?? '');
    if (!rtRoleHasCapability($role, 'repair.queue.manage') &&
        !rtRoleHasCapability($role, 'repair.assigned.view') &&
        !rtRoleHasCapability($role, 'branch.readonly.view') &&
        !rtRoleHasCapability($role, 'delivery.assigned.view')) {
        throw new DomainException('Your role cannot view the repair queue.');
    }
    [$scope, $params] = consoleScope($user);
    $scope .=
        consoleView($user, $input) === 'history'
            ? " AND (t.case_state <> 'OPEN' OR d.repair_status IN ('COMPLETED', 'CANCELLED'))"
            : ' AND ' . consoleActiveSql();
    $status = consoleStatusFilter($input);
    $q = likePattern(mb_substr(trim(requestText($input, 'q')), 0, 100));
    $sql = "SELECT d.ticket_device_id, d.item_code, d.device_type_snapshot, d.make_snapshot,
        d.model_snapshot, d.repair_status, d.updated_at, d.custody_state, d.repair_started_at,
        t.ticket_code, b.branch_name, u.full_name AS technician
        FROM ticket_devices d JOIN repair_tickets t ON t.ticket_id = d.ticket_id
        JOIN branches b ON b.branch_id = t.accountable_branch_id
        LEFT JOIN users u ON u.user_id = d.assigned_technician_id
        WHERE $scope AND (d.item_code LIKE ? ESCAPE '!' OR t.ticket_code LIKE ? ESCAPE '!'
        OR d.model_snapshot LIKE ? ESCAPE '!')";
    $pageParams = [...$params, $q, $q, $q];
    if ($status !== '') {
        $sql .= ' AND d.repair_status = ?';
        $pageParams[] = $status;
    }
    // Only the active repair queue needs an oldest-update-first attention order.
    $view = consoleView($user, $input);
    $order = in_array($view, ['overview', 'queue'], true)
        ? 'updated_at ASC, ticket_device_id ASC'
        : 'updated_at DESC, ticket_device_id DESC';
    $page = dashboardPage(
        $pdo,
        $sql,
        $pageParams,
        $order,
        requestText($input, 'page', '1'),
    );
    $count = $pdo->prepare("SELECT d.repair_status, COUNT(*) AS total FROM ticket_devices d
        JOIN repair_tickets t ON t.ticket_id = d.ticket_id WHERE $scope GROUP BY d.repair_status");
    $count->execute($params);
    return ['page' => $page, 'counts' => $count->fetchAll()];
}

function consoleDevice(PDO $pdo, array $user, int $id, bool $lock = false): array
{
    if (
        !rtRoleHasCapability((string) $user['role'], 'repair.queue.manage') &&
        !rtRoleHasCapability((string) $user['role'], 'repair.assigned.view') &&
        !rtRoleHasCapability((string) $user['role'], 'branch.readonly.view')
    ) {
        throw new DomainException('This role cannot open repair details.');
    }
    [$scope, $params] = consoleScope($user);
    $query = $pdo->prepare(
        "SELECT d.*, t.accountable_branch_id, t.ticket_code, t.case_state,
        b.branch_name, l.location_name,
        (SELECT MAX(e.status_event_id) FROM ticket_status_events e WHERE e.ticket_device_id = d.ticket_device_id) AS latest_event
        FROM ticket_devices d
        JOIN repair_tickets t ON t.ticket_id = d.ticket_id
        JOIN branches b ON b.branch_id = t.accountable_branch_id
        LEFT JOIN storage_locations l ON l.location_id = d.physical_location_id
        WHERE $scope AND d.ticket_device_id = ?" . ($lock ? ' FOR UPDATE' : ''),
    );
    $query->execute([...$params, $id]);
    $device = $query->fetch();
    if (!$device) {
        throw new DomainException('Device unavailable or outside your assigned work.');
    }
    return $device;
}

function consoleVersion(array $device): string
{
    return hash('sha256', json_encode($device, JSON_THROW_ON_ERROR));
}

function consoleCanAssignTechnicians(array $user): bool
{
    return rtRoleHasCapability((string) ($user['role'] ?? ''), 'repair.assign');
}

function consoleTechnicians(PDO $pdo, int $branchId): array
{
    $query = $pdo->prepare("SELECT u.user_id, u.full_name,
        (SELECT COUNT(*) FROM ticket_devices d JOIN repair_tickets t ON t.ticket_id = d.ticket_id
            WHERE d.assigned_technician_id = u.user_id AND t.record_stage = 'ISSUED'
            AND t.case_state = 'OPEN' AND d.repair_status NOT IN ('COMPLETED','CANCELLED')) AS active_count
        FROM users u JOIN user_branch_assignments a ON a.user_id = u.user_id
        WHERE a.branch_id = ? AND u.role = 'TECHNICIAN' AND u.is_active = 1 ORDER BY u.full_name");
    $query->execute([$branchId]);
    return $query->fetchAll();
}

// Completion/cancellation need handover and billing rules, so they are not shortcuts here.
function consoleNextStatuses(string $current): array
{
    return match ($current) {
        'RECEIVED' => ['DIAGNOSING'],
        'DIAGNOSING' => ['AWAITING_CUSTOMER_APPROVAL', 'AWAITING_PARTS', 'IN_PROGRESS'],
        'AWAITING_PARTS' => ['IN_PROGRESS'],
        'AWAITING_CUSTOMER_APPROVAL' => ['IN_PROGRESS'],
        'IN_PROGRESS' => ['AWAITING_PARTS', 'TESTING'],
        'TESTING' => ['IN_PROGRESS'],
        default => [],
    };
}

function consoleSave(PDO $pdo, int $actorId, int $id, string $version, array $input): void
{
    $pdo->beginTransaction();
    try {
        // Read a fresh account under a lock; never trust a posted role.
        $query = $pdo->prepare(
            'SELECT user_id, role, is_active FROM users WHERE user_id = ? FOR UPDATE',
        );
        $query->execute([$actorId]);
        $user = $query->fetch();
        if (!$user || !$user['is_active']) {
            throw new DomainException('Your account cannot make this change.');
        }
        $device = consoleDevice($pdo, $user, $id, true);
        if (!hash_equals(consoleVersion($device), $version)) {
            throw new DomainException('This device changed. Reload before saving.');
        }
        if (
            $device['case_state'] !== 'OPEN' ||
            in_array($device['repair_status'], ['COMPLETED', 'CANCELLED'], true)
        ) {
            throw new DomainException('This repair is closed.');
        }
        $action = requestText($input, 'action');
        if ($action === 'assign' && rtRoleHasCapability((string) $user['role'], 'repair.assign')) {
            $raw = requestText($input, 'technician');
            if (!ctype_digit($raw)) {
                throw new DomainException('Choose a technician.');
            }
            $tech = $pdo->prepare("SELECT u.user_id FROM users u JOIN user_branch_assignments a ON a.user_id = u.user_id
                WHERE u.user_id = ? AND u.is_active = 1 AND u.role = 'TECHNICIAN' AND a.branch_id = ? FOR UPDATE");
            $tech->execute([(int) $raw, $device['accountable_branch_id']]);
            if (!$tech->fetchColumn()) {
                throw new DomainException('Choose an active technician assigned to this branch.');
            }
            if (
                (int) $device['assigned_technician_id'] !== (int) $raw &&
                technicianActiveCount($pdo, (int) $raw) >= technicianActiveLimit()
            ) {
                throw new DomainException(
                    'This technician is at the active-device limit. Choose another technician or finish an existing repair.',
                );
            }
            $pdo->prepare(
                'UPDATE ticket_devices SET assigned_technician_id = ? WHERE ticket_device_id = ?',
            )->execute([(int) $raw, $id]);
            $details = ['assigned_technician_id' => (int) $raw];
        } elseif ($action === 'progress' && rtRoleHasCapability((string) $user['role'], 'repair.progress.update')) {
            $status = requestText($input, 'status');
            $note = trim(requestText($input, 'note'));
            $publicMessage = trim(requestText($input, 'public_message'));
            if (mb_strlen($publicMessage) > 1000) {
                throw new DomainException('Keep customer updates within 1000 characters.');
            }
            if (
                mb_strlen($note) > 2000 ||
                ($status === $device['repair_status'] && $note === '' && $publicMessage === '')
            ) {
                throw new DomainException(
                    'Add a private note, a customer update, or choose the next repair stage.',
                );
            }
            if (
                $status !== $device['repair_status'] &&
                !in_array($status, consoleNextStatuses($device['repair_status']), true)
            ) {
                throw new DomainException('Choose an allowed next repair stage.');
            }
            if (
                $status !== $device['repair_status'] &&
                $device['custody_state'] !== 'AT_LOCATION'
            ) {
                throw new DomainException(
                    'Repair stages cannot change while the device is away or in transit.',
                );
            }
            if ($status !== $device['repair_status'] && in_array($status, ['TESTING','READY_FOR_PICKUP'], true)) {
                $quoteId = stockRun($pdo, 'SELECT quote_id FROM repair_quotes WHERE ticket_device_id = ?
                    ORDER BY version_no DESC LIMIT 1', [$id])->fetchColumn();
                if ($quoteId) {
                    stockCheckInstalled($pdo, $id, (int) $quoteId);
                }
            }
            // This conservative gate avoids treating a technician click as customer consent.
            if ($status === 'IN_PROGRESS' && $device['repair_status'] !== 'TESTING') {
                $approval = $pdo->prepare(
                    'SELECT quote_status FROM repair_quotes WHERE ticket_device_id = ? ORDER BY version_no DESC LIMIT 1 FOR UPDATE',
                );
                $approval->execute([$id]);
                if ($approval->fetchColumn() !== 'APPROVED') {
                    throw new DomainException(
                        'An approved quote must be recorded before repair starts.',
                    );
                }
            }
            $pdo->prepare(
                "UPDATE ticket_devices SET repair_status = ?,
                    repair_started_at = CASE WHEN ? = 'IN_PROGRESS' AND ? <> 'IN_PROGRESS'
                    THEN COALESCE(repair_started_at, UTC_TIMESTAMP()) ELSE repair_started_at END
                    WHERE ticket_device_id = ?",
            )->execute([$status, $status, $device['repair_status'], $id]);
            $pdo->prepare(
                "INSERT INTO ticket_status_events
                (ticket_device_id, from_status, to_status, actor_type, actor_user_id, internal_note, public_summary, is_customer_visible, created_at)
                VALUES (?, ?, ?, 'USER', ?, ?, ?, ?, UTC_TIMESTAMP())",
            )->execute([
                $id,
                $device['repair_status'],
                $status,
                $actorId,
                $note ?: null,
                $publicMessage ?: null,
                (int) ($status !== $device['repair_status'] || $publicMessage !== ''),
            ]);
            if ($publicMessage !== '') {
                $pdo->prepare(
                    'UPDATE ticket_devices SET public_summary = ? WHERE ticket_device_id = ?',
                )->execute([$publicMessage, $id]);
            }
            $details = ['repair_status' => $status];
        } elseif ($action === 'qa_review' && rtRoleHasCapability((string) $user['role'], 'repair.qa.review')) {
            if ($device['repair_status'] !== 'TESTING') {
                throw new DomainException('Only devices in Testing can receive a QA decision.');
            }
            if ((int) ($device['assigned_technician_id'] ?? 0) === $actorId) {
                throw new DomainException('The assigned technician cannot approve their own repair.');
            }
            if ($device['custody_state'] !== 'AT_LOCATION') {
                throw new DomainException('QA can only be completed while the device is at its branch location.');
            }
            $result = requestText($input, 'qa_result');
            $note = trim(requestText($input, 'qa_note'));
            if (!in_array($result, ['PASS', 'FAIL'], true) || mb_strlen($note) > 2000 ||
                ($result === 'FAIL' && $note === '')) {
                throw new DomainException('Choose Pass or Fail. A failure must include the reason and required rework.');
            }
            if ($result === 'PASS') {
                $quoteId = stockRun($pdo, 'SELECT quote_id FROM repair_quotes WHERE ticket_device_id = ?
                    ORDER BY version_no DESC LIMIT 1', [$id])->fetchColumn();
                if ($quoteId) {
                    stockCheckInstalled($pdo, $id, (int) $quoteId);
                }
                $nextStatus = 'READY_FOR_PICKUP';
                $publicSummary = 'The repair passed its final quality check and is ready for pickup.';
            } else {
                $nextStatus = 'IN_PROGRESS';
                $publicSummary = 'The repair needs additional work and has returned to the repair stage.';
            }
            $pdo->prepare(
                'INSERT INTO repair_qa_reviews (ticket_device_id, reviewer_user_id, result, review_note, created_at)
                 VALUES (?, ?, ?, ?, UTC_TIMESTAMP())',
            )->execute([$id, $actorId, $result, $note ?: null]);
            $pdo->prepare('UPDATE ticket_devices SET repair_status = ?, public_summary = ? WHERE ticket_device_id = ?')
                ->execute([$nextStatus, $publicSummary, $id]);
            $pdo->prepare(
                "INSERT INTO ticket_status_events
                (ticket_device_id, from_status, to_status, actor_type, actor_user_id, internal_note, public_summary, is_customer_visible, created_at)
                VALUES (?, 'TESTING', ?, 'USER', ?, ?, ?, 1, UTC_TIMESTAMP())",
            )->execute([$id, $nextStatus, $actorId, $note ?: ('QA ' . strtolower($result)), $publicSummary]);
            $details = ['qa_result' => $result, 'repair_status' => $nextStatus];
        } else {
            throw new DomainException('Your role cannot perform this action.');
        }
        $pdo->prepare(
            "INSERT INTO audit_events
            (actor_type, actor_user_id, entity_type, entity_id, action, after_data, created_at)
            VALUES ('USER', ?, 'ticket_device', ?, ?, ?, UTC_TIMESTAMP())",
        )->execute([
            $actorId,
            $id,
            match ($action) { 'assign' => 'TECHNICIAN_ASSIGNED', 'qa_review' => 'REPAIR_QA_' . $details['qa_result'], default => 'TECHNICIAN_PROGRESS' },
            json_encode($details, JSON_THROW_ON_ERROR),
        ]);
        $pdo->commit();
        if ($action === 'qa_review' && ($details['qa_result'] ?? '') === 'PASS') {
            require_once __DIR__ . '/../notify.php';
            notifyCustomer(
                $pdo,
                (int) $device['ticket_id'],
                "Device {$device['item_code']} is ready for pickup",
                'Your device is ready for pickup',
                '<p>Quality review passed for <strong>' . h((string) $device['item_code']) . '</strong>. Please contact your branch to arrange payment and collection.</p>',
                "RepairTrack: Device {$device['item_code']} is ready for pickup. Contact your branch to arrange collection.",
            );
        }
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function consoleTransfers(PDO $pdo, array $user, array $input): array
{
    // Couriers handle destination-side custody only; Branch Managers retain either-branch visibility.
    $isCustodyReceiver = rtRoleHasCapability((string) ($user['role'] ?? ''), 'device.transfer.receive');
    $branchScope = $isCustodyReceiver
        ? 'a.branch_id = t.to_branch_id'
        : 'a.branch_id IN (t.from_branch_id, t.to_branch_id)';
    $sql = "SELECT x.device_transfer_item_id, x.item_status, x.sent_condition_note,
        x.receipt_condition_note, t.device_transfer_id, t.transfer_code, t.dispatched_at,
        t.from_branch_id, t.to_branch_id, d.ticket_id, rt.accountable_branch_id,
        f.branch_name AS origin, b.branch_name AS destination, d.item_code, l.location_name AS destination_location
        FROM device_transfer_items x JOIN device_transfers t ON t.device_transfer_id = x.device_transfer_id
        JOIN branches f ON f.branch_id = t.from_branch_id JOIN branches b ON b.branch_id = t.to_branch_id
        JOIN ticket_devices d ON d.ticket_device_id = x.ticket_device_id
        JOIN repair_tickets rt ON rt.ticket_id = d.ticket_id
        JOIN storage_locations l ON l.location_id = x.to_location_id
        WHERE EXISTS (SELECT 1 FROM user_branch_assignments a JOIN branches active ON active.branch_id = a.branch_id
            WHERE a.user_id = ? AND active.is_active = 1 AND $branchScope)
        AND t.transfer_code LIKE ? ESCAPE '!'";
    $sql .=
        consoleView($user, $input) === 'history'
            ? " AND x.item_status IN ('RECEIVED', 'CANCELLED')"
            : " AND x.item_status IN ('IN_TRANSIT', 'EXCEPTION')";
    return dashboardPage(
        $pdo,
        $sql,
        [(int) $user['user_id'], likePattern(requestText($input, 'q'))],
        'dispatched_at DESC, device_transfer_item_id DESC',
        requestText($input, 'page', '1'),
    );
}

function consoleDrafts(PDO $pdo, int $userId, array $input): array
{
    return dashboardPage(
        $pdo,
        "SELECT t.ticket_id, t.created_at, c.full_name AS customer_name, b.branch_name
        FROM repair_tickets t JOIN branches b ON b.branch_id = t.intake_branch_id
        LEFT JOIN customers c ON c.customer_id = t.customer_id
        WHERE t.record_stage = 'DRAFT' AND b.is_active = 1
        AND EXISTS (SELECT 1 FROM user_branch_assignments a WHERE a.user_id = ? AND a.branch_id = b.branch_id)
        AND (c.full_name LIKE ? ESCAPE '!' OR CAST(t.ticket_id AS CHAR) LIKE ? ESCAPE '!')",
        [$userId, likePattern(requestText($input, 'q')), likePattern(requestText($input, 'q'))],
        'created_at DESC, ticket_id DESC',
        requestText($input, 'draft_page', '1'),
    );
}

// Share the same allowed status values between the form and query.
function consoleStatuses(): array
{
    return [
        'RECEIVED',
        'DIAGNOSING',
        'AWAITING_CUSTOMER_APPROVAL',
        'AWAITING_PARTS',
        'IN_PROGRESS',
        'TESTING',
        'READY_FOR_PICKUP',
        'COMPLETED',
        'CANCELLED',
    ];
}

function consoleStatusFilter(array $input): string
{
    $status = requestText($input, 'status');
    return in_array($status, consoleStatuses(), true) ? $status : '';
}

// Changing one list must not reset the other list or its search filters.
function consolePageUrl(array $input, string $key, int $page, string $anchor): string
{
    $query = [
        'view' => requestText($input, 'view', 'queue'),
        'q' => mb_substr(requestText($input, 'q'), 0, 100),
        'status' => consoleStatusFilter($input),
        'page' => max(1, (int) requestText($input, 'page', '1')),
        'draft_page' => max(1, (int) requestText($input, 'draft_page', '1')),
    ];
    if (consoleDisplayMode($input) === 'cards') {
        $query['mode'] = 'cards';
    }
    $category = consoleEvidenceCategory($input);
    if ($category !== '') {
        $query['category'] = $category;
    }
    $query[$key] = $page;
    return '?' . http_build_query($query) . '#' . $anchor;
}
