<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../web.php';
require_once __DIR__ . '/../authorization/policy.php';

/**
 * Validate the short code + PIN (or legacy token) and confirm the device belongs
 * to the ticket. The optional lock is used by every write path.
 */
function customerInteractionAccess(
    PDO $pdo,
    string $token,
    string $pin,
    int $deviceId,
    bool $lock = false,
): array {
    $token = strtolower(trim($token));
    $shortCode = preg_match('/^[a-f0-9]{5}$/D', $token) === 1;
    if (!$shortCode && !preg_match('/^[a-f0-9]{64}$/D', $token)) {
        throw new DomainException('Tracking access could not be verified. Re-enter your current code and PIN.');
    }
    if ($deviceId < 1 || ($shortCode && !preg_match('/^[0-9]{4}$/D', $pin))) {
        throw new DomainException('Tracking access could not be verified. Re-enter your current code and PIN.');
    }

    $lookup = $shortCode ? 't.portal_code = ?' : 't.tracking_token_hash = ?';
    $lookupValue = $shortCode ? strtoupper($token) : hash('sha256', $token);
    $query = $pdo->prepare(
        "SELECT t.ticket_id, t.portal_pin_hash, t.case_state, t.accountable_branch_id
         FROM repair_tickets t
         JOIN branches b ON b.branch_id = t.accountable_branch_id AND b.is_active = 1
         WHERE {$lookup} AND t.record_stage = 'ISSUED'
         LIMIT 1" . ($lock ? ' FOR UPDATE' : ''),
    );
    $query->execute([$lookupValue]);
    $ticket = $query->fetch();

    if (
        !$ticket ||
        ($shortCode && !password_verify($pin, (string) ($ticket['portal_pin_hash'] ?? '')))
    ) {
        throw new DomainException('Tracking access could not be verified. Re-enter your current code and PIN.');
    }

    $deviceQuery = $pdo->prepare(
        'SELECT ticket_device_id, repair_status, custody_state, assigned_technician_id
         FROM ticket_devices WHERE ticket_device_id = ? AND ticket_id = ?' .
            ($lock ? ' FOR UPDATE' : ''),
    );
    $deviceQuery->execute([$deviceId, (int) $ticket['ticket_id']]);
    $device = $deviceQuery->fetch();
    if (!$device) {
        throw new DomainException('That device is not part of this private tracking record.');
    }

    return ['ticket' => $ticket, 'device' => $device];
}

function customerInteractionRequestCategories(): array
{
    return [
        'MEMORY' => 'Memory / RAM', 'STORAGE' => 'Storage / SSD',
        'BATTERY' => 'Battery / power', 'DISPLAY' => 'Display / screen',
        'COOLING' => 'Cooling / fan', 'NETWORK' => 'Network / connectivity',
        'SOFTWARE' => 'Software / operating system', 'OTHER' => 'Other',
    ];
}

function customerInteractionValidateMessage(string $message): string
{
    $message = trim($message);
    if ($message === '' || mb_strlen($message) > 2000) {
        throw new DomainException('Enter a message between 1 and 2000 characters.');
    }
    return $message;
}

function customerInteractionInsertMessage(
    PDO $pdo,
    int $threadId,
    string $senderType,
    ?int $senderUserId,
    string $message,
    string $visibility = 'CUSTOMER',
): int {
    if (!in_array($visibility, ['CUSTOMER', 'INTERNAL'], true) ||
        ($senderType !== 'STAFF' && $visibility !== 'CUSTOMER')) {
        throw new DomainException('Choose a valid message visibility.');
    }
    $pdo->prepare(
        'INSERT INTO customer_interaction_messages
         (thread_id, sender_type, visibility, sender_user_id, message_body, created_at)
         VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP())',
    )->execute([$threadId, $senderType, $visibility, $senderUserId, $message]);
    return (int) $pdo->lastInsertId();
}

/** Queue a minimal email alert for the currently assigned technician. */
function customerInteractionNotifyAssignedTechnician(
    PDO $pdo,
    array $ticket,
    array $device,
    int $threadId,
    int $messageId,
): void {
    if (getenv('REPAIRTRACK_DISABLE_NOTIFICATIONS') === '1') {
        return;
    }
    $technicianId = (int) ($device['assigned_technician_id'] ?? 0);
    $branchId = (int) ($ticket['accountable_branch_id'] ?? 0);
    $ticketId = (int) ($ticket['ticket_id'] ?? 0);
    if ($technicianId < 1 || $branchId < 1 || $ticketId < 1 || $threadId < 1 || $messageId < 1) {
        return;
    }

    try {
        $query = $pdo->prepare(
            'SELECT u.email, u.role
             FROM users u
             JOIN user_branch_assignments a ON a.user_id = u.user_id
             WHERE u.user_id = ? AND a.branch_id = ? AND u.is_active = 1',
        );
        $query->execute([$technicianId, $branchId]);
        $staff = $query->fetch();
        if (!$staff || rtCanonicalRole((string) $staff['role']) !== RT_ROLE_TECHNICIAN ||
            !filter_var($staff['email'], FILTER_VALIDATE_EMAIL)) {
            return;
        }

        require_once __DIR__ . '/../mailer.php';
        queueRepairTrackEmail(
            $pdo,
            'customer-message:' . $messageId . ':' . $technicianId,
            'TECHNICIAN_MESSAGE',
            $technicianId,
            null,
            $ticketId,
            $threadId,
            $messageId,
        );
    } catch (Throwable $error) {
        error_log('RepairTrack technician message queue failed: ' . get_class($error));
    }
}

/**
 * Notify authorized Front Desk and Branch Manager accounts when a customer writes.
 * The queue stores only recipient IDs; the worker rechecks branch membership before sending.
 */
function customerInteractionNotifyBranchStaff(
    PDO $pdo,
    array $ticket,
    int $threadId,
    int $messageId,
): void {
    if (getenv('REPAIRTRACK_DISABLE_NOTIFICATIONS') === '1') {
        return;
    }
    $branchId = (int) ($ticket['accountable_branch_id'] ?? 0);
    $ticketId = (int) ($ticket['ticket_id'] ?? 0);
    if ($branchId < 1 || $ticketId < 1 || $threadId < 1 || $messageId < 1) {
        return;
    }

    try {
        $query = $pdo->prepare(
            'SELECT u.user_id, u.email, u.role
             FROM users u
             JOIN user_branch_assignments a ON a.user_id = u.user_id
             WHERE a.branch_id = ? AND u.is_active = 1',
        );
        $query->execute([$branchId]);
        foreach ($query->fetchAll() as $staff) {
            $role = rtCanonicalRole((string) $staff['role']);
            $userId = (int) $staff['user_id'];
            if (!in_array($role, [RT_ROLE_BRANCH_MANAGER, RT_ROLE_FRONT_DESK], true) ||
                !filter_var($staff['email'], FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            require_once __DIR__ . '/../mailer.php';
            queueRepairTrackEmail(
                $pdo,
                'branch-staff-message:' . $messageId . ':' . $userId,
                'BRANCH_STAFF_MESSAGE',
                $userId,
                null,
                $ticketId,
                $threadId,
                $messageId,
            );
        }
    } catch (Throwable $error) {
        error_log('RepairTrack branch staff message queue failed: ' . get_class($error));
    }
}

/** Queue a customer email after a staff-visible reply; no email address/body is duplicated. */
function customerInteractionQueueCustomerReply(PDO $pdo, int $ticketId, int $threadId, int $messageId): void
{
    if (getenv('REPAIRTRACK_DISABLE_NOTIFICATIONS') === '1') {
        return;
    }
    if ($ticketId < 1 || $threadId < 1 || $messageId < 1) {
        return;
    }
    try {
        $customerQuery = $pdo->prepare('SELECT customer_id FROM repair_tickets WHERE ticket_id = ?');
        $customerQuery->execute([$ticketId]);
        $customerId = (int) $customerQuery->fetchColumn();
        if ($customerId < 1) {
            return;
        }
        require_once __DIR__ . '/../mailer.php';
        queueRepairTrackEmail(
            $pdo,
            'staff-reply:' . $messageId . ':' . $customerId,
            'CUSTOMER_REPLY',
            null,
            $customerId,
            $ticketId,
            $threadId,
            $messageId,
        );
    } catch (Throwable $error) {
        error_log('RepairTrack customer reply queue failed: ' . get_class($error));
    }
}

/** Create a new customer conversation/request, or append to the existing open conversation. */
function customerInteractionCreate(
    PDO $pdo,
    string $token,
    string $pin,
    int $deviceId,
    string $type,
    string $subject,
    string $message,
    string $category = '',
): int {
    $allowed = ['CONVERSATION', 'UPGRADE', 'CUSTOMIZATION', 'CANCELLATION'];
    if (!in_array($type, $allowed, true)) {
        throw new DomainException('Choose a valid conversation or request type.');
    }
    $message = customerInteractionValidateMessage($message);
    $subject = trim($subject);
    $category = strtoupper(trim($category));
    $requestCategories = customerInteractionRequestCategories();
    if (in_array($type, ['UPGRADE', 'CUSTOMIZATION'], true)) {
        if (!array_key_exists($category, $requestCategories)) {
            throw new DomainException('Choose a category for this upgrade or customization request.');
        }
        if ($subject !== '' && mb_strlen($subject) > 160) {
            throw new DomainException('Keep request details within 160 characters.');
        }
        if ($subject === '') {
            $subject = $requestCategories[$category];
        }
    } elseif ($category !== '') {
        throw new DomainException('A category is only used for upgrade or customization requests.');
    }
    if ($type === 'CONVERSATION') {
        $subject = 'Conversation with the service team';
    } elseif (!in_array($type, ['UPGRADE', 'CUSTOMIZATION'], true) &&
        ($subject === '' || mb_strlen($subject) > 160)) {
        throw new DomainException('Enter a short subject (up to 160 characters) for this request.');
    }

    $pdo->beginTransaction();
    try {
        $access = customerInteractionAccess($pdo, $token, $pin, $deviceId, true);
        $ticket = $access['ticket'];
        $device = $access['device'];
        $isRequest = $type !== 'CONVERSATION';
        if (
            $isRequest &&
            ($ticket['case_state'] !== 'OPEN' ||
                in_array($device['repair_status'], ['COMPLETED', 'CANCELLED'], true) ||
                $device['custody_state'] === 'WITH_CUSTOMER')
        ) {
            throw new DomainException('New service requests are unavailable after this device has been returned or closed.');
        }

        // A device has one continuing conversation; new customer messages reuse it.
        if ($type === 'CONVERSATION') {
            $existing = $pdo->prepare(
                "SELECT thread_id, response_state FROM customer_interaction_threads
                 WHERE ticket_device_id = ? AND thread_type = 'CONVERSATION'
                   AND status IN ('OPEN','IN_REVIEW')
                 ORDER BY thread_id DESC LIMIT 1 FOR UPDATE",
            );
            $existing->execute([$deviceId]);
            $existingThread = $existing->fetch();
            $threadId = (int) ($existingThread['thread_id'] ?? 0);
            if ($threadId > 0) {
                $messageId = customerInteractionInsertMessage($pdo, $threadId, 'CUSTOMER', null, $message);
                $pdo->prepare(
                    "UPDATE customer_interaction_threads SET response_state = 'NEW', updated_at = UTC_TIMESTAMP() WHERE thread_id = ?",
                )->execute([$threadId]);
                $pdo->prepare(
                    "INSERT INTO audit_events
                     (actor_type, actor_user_id, entity_type, entity_id, action, before_data, after_data, created_at)
                     VALUES ('CUSTOMER', NULL, 'customer_interaction', ?, 'CUSTOMER_CONVERSATION_MESSAGE_ADDED', ?, ?, UTC_TIMESTAMP())",
                )->execute([
                    $threadId,
                    json_encode(['response_state' => (string) $existingThread['response_state']], JSON_THROW_ON_ERROR),
                    json_encode(['response_state' => 'NEW', 'message_id' => $messageId], JSON_THROW_ON_ERROR),
                ]);
                $pdo->commit();
                customerInteractionNotifyAssignedTechnician($pdo, $ticket, $device, $threadId, $messageId);
                customerInteractionNotifyBranchStaff($pdo, $ticket, $threadId, $messageId);
                return $threadId;
            }
        } else {
            $existing = $pdo->prepare(
                'SELECT thread_id FROM customer_interaction_threads
                 WHERE ticket_device_id = ? AND thread_type = ?
                   AND status IN (\'OPEN\',\'IN_REVIEW\')
                 LIMIT 1 FOR UPDATE',
            );
            $existing->execute([$deviceId, $type]);
            if ($existing->fetchColumn()) {
                throw new DomainException('A request of this type is already waiting for the service team.');
            }
        }

        $pdo->prepare(
            'INSERT INTO customer_interaction_threads
             (ticket_device_id, thread_type, subject, request_category, status, opened_by, opened_by_user_id, created_at, updated_at)
             VALUES (?, ?, ?, ?, \'OPEN\', \'CUSTOMER\', NULL, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
        )->execute([$deviceId, $type, $subject, in_array($type, ['UPGRADE', 'CUSTOMIZATION'], true) ? $category : null]);
        $threadId = (int) $pdo->lastInsertId();
        $messageId = customerInteractionInsertMessage($pdo, $threadId, 'CUSTOMER', null, $message);
        $pdo->prepare(
            "INSERT INTO audit_events
             (actor_type, actor_user_id, entity_type, entity_id, action, after_data, created_at)
             VALUES ('CUSTOMER', NULL, 'customer_interaction', ?, 'CUSTOMER_THREAD_CREATED', ?, UTC_TIMESTAMP())",
        )->execute([
            $threadId,
            json_encode([
                'ticket_device_id' => $deviceId,
                'thread_type' => $type,
                'subject' => $subject,
            ], JSON_THROW_ON_ERROR),
        ]);
        $pdo->commit();
        customerInteractionNotifyAssignedTechnician($pdo, $ticket, $device, $threadId, $messageId);
                customerInteractionNotifyBranchStaff($pdo, $ticket, $threadId, $messageId);
        return $threadId;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

/** Add a customer reply to an open thread belonging to this authenticated device. */
function customerInteractionReply(
    PDO $pdo,
    string $token,
    string $pin,
    int $deviceId,
    int $threadId,
    string $message,
): void {
    $message = customerInteractionValidateMessage($message);
    if ($threadId < 1) {
        throw new DomainException('Refresh tracking and open the conversation again.');
    }

    $pdo->beginTransaction();
    try {
        $access = customerInteractionAccess($pdo, $token, $pin, $deviceId, true);
        $query = $pdo->prepare(
            'SELECT status, response_state FROM customer_interaction_threads
             WHERE thread_id = ? AND ticket_device_id = ? FOR UPDATE',
        );
        $query->execute([$threadId, $deviceId]);
        $thread = $query->fetch();
        if (!$thread || !in_array($thread['status'], ['OPEN', 'IN_REVIEW'], true)) {
            throw new DomainException('This conversation or request is closed to new replies.');
        }
        $messageId = customerInteractionInsertMessage($pdo, $threadId, 'CUSTOMER', null, $message);
        $pdo->prepare(
            "UPDATE customer_interaction_threads SET response_state = 'NEW', updated_at = UTC_TIMESTAMP() WHERE thread_id = ?",
        )->execute([$threadId]);
        $pdo->prepare(
            "INSERT INTO audit_events
             (actor_type, actor_user_id, entity_type, entity_id, action, before_data, after_data, created_at)
             VALUES ('CUSTOMER', NULL, 'customer_interaction', ?, 'CUSTOMER_INTERACTION_REPLIED', ?, ?, UTC_TIMESTAMP())",
        )->execute([
            $threadId,
            json_encode(['response_state' => (string) $thread['response_state']], JSON_THROW_ON_ERROR),
            json_encode(['response_state' => 'NEW', 'message_id' => $messageId], JSON_THROW_ON_ERROR),
        ]);
        $pdo->commit();
        customerInteractionNotifyAssignedTechnician($pdo, $access['ticket'], $access['device'], $threadId, $messageId);
    customerInteractionNotifyBranchStaff($pdo, $access['ticket'], $threadId, $messageId);
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

/** Customers may withdraw their own still-pending service request, not cancel the repair. */
function customerInteractionWithdraw(
    PDO $pdo,
    string $token,
    string $pin,
    int $deviceId,
    int $threadId,
): void {
    $pdo->beginTransaction();
    try {
        customerInteractionAccess($pdo, $token, $pin, $deviceId, true);
        $query = $pdo->prepare(
            'SELECT thread_type, status, response_state FROM customer_interaction_threads
             WHERE thread_id = ? AND ticket_device_id = ? FOR UPDATE',
        );
        $query->execute([$threadId, $deviceId]);
        $thread = $query->fetch();
        if (
            !$thread ||
            $thread['thread_type'] === 'CONVERSATION' ||
            !in_array($thread['status'], ['OPEN', 'IN_REVIEW'], true)
        ) {
            throw new DomainException('Only a pending service request can be withdrawn.');
        }
        $pdo->prepare(
            "UPDATE customer_interaction_threads
             SET status = 'WITHDRAWN', response_state = 'RESOLVED', updated_at = UTC_TIMESTAMP() WHERE thread_id = ?",
        )->execute([$threadId]);
        customerInteractionInsertMessage(
            $pdo,
            $threadId,
            'SYSTEM',
            null,
            'The customer withdrew this request. This did not cancel the repair ticket.',
        );
        $pdo->prepare(
            "INSERT INTO audit_events
             (actor_type, actor_user_id, entity_type, entity_id, action, after_data, created_at)
             VALUES ('CUSTOMER', NULL, 'customer_interaction', ?, 'CUSTOMER_REQUEST_WITHDRAWN', ?, UTC_TIMESTAMP())",
        )->execute([
            $threadId,
            json_encode(['status' => 'WITHDRAWN'], JSON_THROW_ON_ERROR),
        ]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

/** Explicitly return only customer-safe thread and message fields. */
function customerInteractionPortalData(PDO $pdo, int $deviceId, bool $includeInternal = false, bool $canReopenResolved = false): array
{
    $query = $pdo->prepare(
        'SELECT thread_id, thread_type, subject, request_category, status, response_state, created_at, updated_at
         FROM customer_interaction_threads
         WHERE ticket_device_id = ? ORDER BY updated_at DESC, thread_id DESC',
    );
    $query->execute([$deviceId]);
    $threads = $query->fetchAll();
    if (!$threads) {
        return [];
    }

    $ids = array_map(static fn(array $thread): int => (int) $thread['thread_id'], $threads);
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $messagesSql = "SELECT m.thread_id, m.sender_type, m.visibility, m.message_body, m.created_at, u.role AS sender_role
        FROM customer_interaction_messages m
        LEFT JOIN users u ON u.user_id = m.sender_user_id
        WHERE m.thread_id IN ($marks)";
    if (!$includeInternal) {
        $messagesSql .= " AND m.visibility = 'CUSTOMER'";
    }
    $messagesSql .= ' ORDER BY m.created_at, m.message_id';
    $messagesQuery = $pdo->prepare($messagesSql);
    $messagesQuery->execute($ids);
    $messages = [];
    foreach ($messagesQuery->fetchAll() as $message) {
        $message['sender_label'] = $message['visibility'] === 'INTERNAL'
            ? 'Internal staff note'
            : match ($message['sender_type']) {
            'CUSTOMER' => 'You',
            'STAFF' => match (rtCanonicalRole((string) ($message['sender_role'] ?? ''))) {
                RT_ROLE_TECHNICIAN => 'Technician',
                RT_ROLE_FRONT_DESK => 'Front Desk',
                RT_ROLE_BRANCH_MANAGER => 'Branch Manager',
                default => 'RepairTrack team',
            },
            default => 'System update',
        };
        $messages[(int) $message['thread_id']][] = $message;
    }
    foreach ($threads as &$thread) {
        $thread['messages'] = $messages[(int) $thread['thread_id']] ?? [];
        $thread['can_reply'] = in_array($thread['status'], ['OPEN', 'IN_REVIEW'], true) &&
            (!$includeInternal || ($thread['response_state'] ?? 'NEW') !== 'RESOLVED' || $canReopenResolved);
        $thread['can_withdraw'] = $thread['can_reply'] &&
            $thread['thread_type'] !== 'CONVERSATION';
    }
    unset($thread);
    return $threads;
}

/** Staff view is additionally scoped by consoleDevice() before any thread is returned. */
function customerInteractionStaffData(PDO $pdo, array $user, int $deviceId): array
{
    if (!rtRoleHasCapability((string) ($user['role'] ?? ''), 'repair.queue.manage') &&
        !rtRoleHasCapability((string) ($user['role'] ?? ''), 'repair.assigned.view')) {
        throw new DomainException('This role cannot manage customer conversations and requests.');
    }
    if (!function_exists('consoleDevice')) {
        throw new RuntimeException('Staff device scope is unavailable.');
    }
    $device = consoleDevice($pdo, $user, $deviceId);
    $canReopenResolved = rtRoleHasCapability((string) ($user['role'] ?? ''), 'repair.queue.manage');
    return [
        'device' => $device,
        'threads' => customerInteractionPortalData($pdo, $deviceId, true, $canReopenResolved),
    ];
}

/** Staff replies and request decisions are branch/assignment scoped and audited. */
function customerInteractionStaffSave(
    PDO $pdo,
    array $user,
    int $deviceId,
    int $threadId,
    string $message,
    string $status,
    ?string $responseState = null,
    string $visibility = 'CUSTOMER',
): void {
    $message = customerInteractionValidateMessage($message);
    if (!rtRoleHasCapability((string) ($user['role'] ?? ''), 'repair.queue.manage') &&
        !rtRoleHasCapability((string) ($user['role'] ?? ''), 'repair.assigned.view')) {
        throw new DomainException('This role cannot respond to customer interactions.');
    }
    if (!in_array($status, ['OPEN', 'IN_REVIEW', 'APPROVED', 'DECLINED', 'RESOLVED'], true)) {
        throw new DomainException('Choose a valid thread status.');
    }
    $allowedResponseStates = ['NEW', 'IN_REVIEW', 'WAITING_CUSTOMER', 'WAITING_INTERNAL', 'RESOLVED'];
    $visibility = strtoupper(trim($visibility));
    if (!in_array($visibility, ['CUSTOMER', 'INTERNAL'], true)) {
        throw new DomainException('Choose a valid message visibility.');
    }
    if ($responseState !== null) {
        $responseState = strtoupper(trim($responseState));
        if (!in_array($responseState, $allowedResponseStates, true)) {
            throw new DomainException('Choose a valid conversation response state.');
        }
    }
    if (!function_exists('consoleDevice')) {
        throw new RuntimeException('Staff device scope is unavailable.');
    }

    $pdo->beginTransaction();
    try {
        $account = $pdo->prepare(
            'SELECT user_id, role, is_active FROM users WHERE user_id = ? FOR UPDATE',
        );
        $account->execute([(int) $user['user_id']]);
        $freshUser = $account->fetch();
        if (!$freshUser || !(int) $freshUser['is_active'] ||
            !rtRoleHasCapability((string) $freshUser['role'], 'repair.queue.manage') &&
            !rtRoleHasCapability((string) $freshUser['role'], 'repair.assigned.view')) {
            throw new DomainException('Your staff account cannot respond to customer interactions.');
        }
        $isManager = rtRoleHasCapability((string) $freshUser['role'], 'repair.queue.manage');
        if (in_array($status, ['APPROVED', 'DECLINED'], true) && !$isManager) {
            throw new DomainException('Only an administrator or manager can decide a customer service request.');
        }

        $device = consoleDevice($pdo, $freshUser, $deviceId, true);
        $threadQuery = $pdo->prepare(
            'SELECT thread_type, status, response_state FROM customer_interaction_threads
             WHERE thread_id = ? AND ticket_device_id = ? FOR UPDATE',
        );
        $threadQuery->execute([$threadId, $deviceId]);
        $thread = $threadQuery->fetch();
        if (!$thread || !in_array($thread['status'], ['OPEN', 'IN_REVIEW'], true)) {
            throw new DomainException('This conversation or request is already closed.');
        }
        if ($thread['thread_type'] === 'CONVERSATION' &&
            !in_array($status, ['OPEN', 'IN_REVIEW', 'RESOLVED'], true)) {
            throw new DomainException('A conversation can only remain open, be reviewed or be resolved.');
        }
        if ($thread['thread_type'] !== 'CONVERSATION' &&
            $status === 'RESOLVED' && !$isManager) {
            throw new DomainException('Only an administrator or manager can close a service request.');
        }

        $currentResponseState = (string) ($thread['response_state'] ?? 'NEW');
        $nextResponseState = $responseState ?? match (true) {
            $visibility === 'INTERNAL' && $currentResponseState === 'RESOLVED' => 'IN_REVIEW',
            $visibility === 'INTERNAL' => 'WAITING_INTERNAL',
            $status === 'IN_REVIEW' => 'IN_REVIEW',
            in_array($status, ['APPROVED', 'DECLINED', 'RESOLVED'], true) => 'RESOLVED',
            default => $currentResponseState,
        };
        if (in_array($status, ['APPROVED', 'DECLINED', 'RESOLVED'], true)) {
            $nextResponseState = 'RESOLVED';
        }
        if ($visibility === 'INTERNAL' && $nextResponseState === 'WAITING_CUSTOMER') {
            $nextResponseState = 'WAITING_INTERNAL';
        }
        $transitions = [
            'NEW' => ['NEW', 'IN_REVIEW', 'WAITING_CUSTOMER', 'WAITING_INTERNAL', 'RESOLVED'],
            'IN_REVIEW' => ['IN_REVIEW', 'WAITING_CUSTOMER', 'WAITING_INTERNAL', 'RESOLVED'],
            'WAITING_CUSTOMER' => ['WAITING_CUSTOMER', 'IN_REVIEW', 'WAITING_INTERNAL', 'RESOLVED'],
            'WAITING_INTERNAL' => ['WAITING_INTERNAL', 'IN_REVIEW', 'WAITING_CUSTOMER', 'RESOLVED'],
            'RESOLVED' => ['RESOLVED', 'IN_REVIEW'],
        ];
        if (!in_array($nextResponseState, $transitions[$currentResponseState] ?? [], true)) {
            throw new DomainException('That conversation response-state transition is not allowed.');
        }
        if ($currentResponseState === 'RESOLVED' && $nextResponseState === 'IN_REVIEW' && !$isManager) {
            throw new DomainException('Only a Branch Manager can reopen a resolved conversation.');
        }

        $pdo->prepare(
            'UPDATE customer_interaction_threads
             SET status = ?, response_state = ?, updated_at = UTC_TIMESTAMP() WHERE thread_id = ?',
        )->execute([$status, $nextResponseState, $threadId]);
        $messageId = customerInteractionInsertMessage(
            $pdo, $threadId, 'STAFF', (int) $freshUser['user_id'], $message, $visibility,
        );
        $pdo->prepare(
            "INSERT INTO audit_events
             (actor_type, actor_user_id, entity_type, entity_id, action, before_data, after_data, created_at)
             VALUES ('USER', ?, 'customer_interaction', ?, ?, ?, ?, UTC_TIMESTAMP())",
        )->execute([
            (int) $freshUser['user_id'],
            $threadId,
            $visibility === 'INTERNAL' ? 'STAFF_INTERNAL_NOTE_ADDED' : 'STAFF_THREAD_UPDATED',
            json_encode([
                'status' => $thread['status'],
                'response_state' => $currentResponseState,
            ], JSON_THROW_ON_ERROR),
            json_encode([
                'status' => $status,
                'response_state' => $nextResponseState,
                'visibility' => $visibility,
                'ticket_device_id' => $deviceId,
            ], JSON_THROW_ON_ERROR),
        ]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }

    // Enqueue after commit. Delivery failures never roll back the saved reply.
    if ($visibility === 'CUSTOMER') {
        customerInteractionQueueCustomerReply(
            $pdo,
            (int) $device['ticket_id'],
            $threadId,
            $messageId,
        );
    }
}


/** Persist the latest visible message read by one authorized staff member. */
function customerInteractionMarkRead(PDO $pdo, array $user, int $deviceId, int $threadId): void
{
    if (!rtRoleHasCapability((string) ($user['role'] ?? ''), 'repair.queue.manage') &&
        !rtRoleHasCapability((string) ($user['role'] ?? ''), 'repair.assigned.view')) {
        throw new DomainException('Your role cannot mark customer conversations as read.');
    }
    if (!function_exists('consoleDevice')) {
        throw new RuntimeException('Staff device scope is unavailable.');
    }

    $pdo->beginTransaction();
    try {
        $account = $pdo->prepare('SELECT user_id, role, is_active FROM users WHERE user_id = ? FOR UPDATE');
        $account->execute([(int) $user['user_id']]);
        $freshUser = $account->fetch();
        if (!$freshUser || !(int) $freshUser['is_active'] ||
            (!rtRoleHasCapability((string) $freshUser['role'], 'repair.queue.manage') &&
             !rtRoleHasCapability((string) $freshUser['role'], 'repair.assigned.view'))) {
            throw new DomainException('Your staff account cannot access customer conversations.');
        }

        consoleDevice($pdo, $freshUser, $deviceId, true);
        $latest = $pdo->prepare(
            'SELECT MAX(m.message_id)
             FROM customer_interaction_threads th
             JOIN customer_interaction_messages m ON m.thread_id = th.thread_id
             WHERE th.thread_id = ? AND th.ticket_device_id = ?',
        );
        $latest->execute([$threadId, $deviceId]);
        $messageId = $latest->fetchColumn();
        if ($messageId === false || $messageId === null) {
            throw new DomainException('Conversation unavailable or outside your assigned work.');
        }

        $pdo->prepare(
            'INSERT INTO customer_interaction_reads (thread_id, user_id, last_read_message_id, last_read_at)
             VALUES (?, ?, ?, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE
                last_read_message_id = GREATEST(COALESCE(last_read_message_id, 0), VALUES(last_read_message_id)),
                last_read_at = UTC_TIMESTAMP()',
        )->execute([$threadId, (int) $freshUser['user_id'], (int) $messageId]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
