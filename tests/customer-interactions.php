<?php
declare(strict_types=1);

putenv('REPAIRTRACK_DISABLE_NOTIFICATIONS=1');
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}
require_once __DIR__ . '/../app/console/repository.php';
require_once __DIR__ . '/../app/customer/interactions.php';
require_once __DIR__ . '/../app/customer/inbox.php';
require_once __DIR__ . '/../app/mailer.php';

$pdo = getPDO();
if (!str_starts_with((string) $pdo->query('SELECT DATABASE()')->fetchColumn(), 'repairtrack_test_')) {
    throw new RuntimeException('Use a disposable repairtrack_test_* database.');
}
function checkInteraction(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}
function rejectInteraction(callable $action, string $message): void
{
    try {
        $action();
    } catch (DomainException) {
        return;
    }
    throw new RuntimeException($message);
}

$staff = json_decode(file_get_contents(__DIR__ . '/console-fixture.json'), true, 512, JSON_THROW_ON_ERROR);
$portal = json_decode(file_get_contents(__DIR__ . '/public-fixture.json'), true, 512, JSON_THROW_ON_ERROR);
$manager = $staff['accounts']['MANAGER'];
$pdo->prepare("UPDATE users SET role='BRANCH_MANAGER' WHERE user_id=?")->execute([$manager['user_id']]);
$manager['role'] = 'BRANCH_MANAGER';
$tech = $staff['accounts']['TECHNICIAN'];
$deviceId = (int) $staff['device'];
$code = (string) $portal['code'];
$pin = (string) $portal['pin']; // The preceding public test leaves the short-code PIN fixture active.
$deviceRecord = consoleDevice($pdo, $manager, $deviceId);
$phoneQuery = $pdo->prepare(
    "SELECT cc.normalized_value
     FROM customer_contacts cc
     JOIN repair_tickets rt ON rt.customer_id = cc.customer_id
     WHERE rt.ticket_id = ? AND cc.contact_type = 'PHONE'
     ORDER BY cc.is_primary DESC, cc.contact_id DESC LIMIT 1",
);
$phoneQuery->execute([(int) $deviceRecord['ticket_id']]);
$phoneDigits = preg_replace('/[^0-9]/', '', (string) $phoneQuery->fetchColumn());
if (strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15) {
    throw new RuntimeException('The browser fixture needs a valid customer phone number.');
}
file_put_contents(
    __DIR__ . '/customer-interaction-fixture.json',
    json_encode([
        'device_id' => $deviceId,
        'ticket_id' => (int) $deviceRecord['ticket_id'],
        'item_code' => $deviceRecord['item_code'],
        'portal_pin' => substr($phoneDigits, -4),
    ], JSON_THROW_ON_ERROR),
);

// The service accepts only a private ticket token and a device on that exact ticket.
$first = customerInteractionCreate(
    $pdo,
    $code, $pin,
    $deviceId,
    'CONVERSATION',
    '',
    'Could you explain the next repair step?',
);
$second = customerInteractionCreate(
    $pdo,
    $code, $pin,
    $deviceId,
    'CONVERSATION',
    'Ignored conversation subject',
    'Thank you. Please keep me updated.',
);
checkInteraction($first === $second, 'The device should keep one continuing conversation.');
customerInteractionReply(
    $pdo,
    $code, $pin,
    $deviceId,
    $first,
    'One more detail: please contact me before changing the estimate.',
);

rejectInteraction(
    fn() => customerInteractionCreate(
        $pdo, $code, $pin, $deviceId, 'UPGRADE', 'Missing category', 'Please advise.',
    ),
    'Upgrade request without a controlled category was accepted.',
);
rejectInteraction(
    fn() => customerInteractionCreate(
        $pdo, $code, $pin, $deviceId, 'CANCELLATION', 'Wrong category', 'Please cancel.', 'STORAGE',
    ),
    'Non-upgrade request accepted an upgrade category.',
);

$upgrade = customerInteractionCreate(
    $pdo,
    $code, $pin,
    $deviceId,
    'UPGRADE',
    'Larger SSD',
    'Please tell me the cost of a larger SSD before proceeding.',
    'STORAGE',
);
rejectInteraction(
    fn() => customerInteractionCreate(
        $pdo, $code, $pin, $deviceId, 'UPGRADE', 'Second upgrade', 'Duplicate pending request.',
    ),
    'Duplicate active upgrade request was accepted.',
);
$customization = customerInteractionCreate(
    $pdo,
    $code, $pin,
    $deviceId,
    'CUSTOMIZATION',
    'Memory configuration',
    'Can the memory be upgraded to 16 GB?',
    'MEMORY',
);
$cancellation = customerInteractionCreate(
    $pdo,
    $code, $pin,
    $deviceId,
    'CANCELLATION',
    'Repair cancellation question',
    'I may need to cancel. Please explain any agreed diagnostic charge.',
);
$beforeStatus = consoleDevice($pdo, $manager, $deviceId)['repair_status'];

// A technician may reply, but request approval/decline is a manager/admin decision.
rejectInteraction(
    fn() => customerInteractionStaffSave(
        $pdo, $tech, $deviceId, $upgrade, 'Technicians cannot approve service requests.', 'APPROVED',
    ),
    'Technician was allowed to approve a customer request.',
);
rejectInteraction(
    fn() => customerInteractionStaffSave(
        $pdo, $tech, $deviceId, $upgrade, 'Technicians cannot close service requests.', 'RESOLVED',
    ),
    'Technician was allowed to close a customer request.',
);

// Conversation response state is independent of request decisions and follows guarded transitions.
customerInteractionStaffSave(
    $pdo, $manager, $deviceId, $first,
    'Please confirm whether you still need anything from the customer.',
    'IN_REVIEW',
    'WAITING_CUSTOMER',
);
$responseStateQuery = $pdo->prepare('SELECT response_state FROM customer_interaction_threads WHERE thread_id = ?');
$responseStateQuery->execute([$first]);
checkInteraction($responseStateQuery->fetchColumn() === 'WAITING_CUSTOMER',
    'Branch Manager could not move a conversation to Waiting for Customer.');
customerInteractionReply($pdo, $code, $pin, $deviceId, $first,
    'I have confirmed the additional details requested.');
$responseStateQuery->execute([$first]);
checkInteraction($responseStateQuery->fetchColumn() === 'NEW',
    'A customer reply did not reopen the conversation response state.');
customerInteractionStaffSave(
    $pdo, $manager, $deviceId, $first,
    'The conversation has been resolved.',
    'IN_REVIEW',
    'RESOLVED',
);
rejectInteraction(
    fn() => customerInteractionStaffSave(
        $pdo, $tech, $deviceId, $first, 'Technician cannot reopen a resolved conversation.',
        'IN_REVIEW', 'IN_REVIEW',
    ),
    'Technician was allowed to reopen a resolved conversation.',
);
customerInteractionStaffSave(
    $pdo, $manager, $deviceId, $first,
    'The customer has followed up; reopening for review.',
    'IN_REVIEW',
    'IN_REVIEW',
);
$responseStateQuery->execute([$first]);
checkInteraction($responseStateQuery->fetchColumn() === 'IN_REVIEW',
    'Branch Manager could not reopen a resolved conversation.');

$responseAudit = $pdo->prepare(
    "SELECT COUNT(*) FROM audit_events WHERE entity_type = 'customer_interaction'
     AND entity_id = ? AND action IN ('CUSTOMER_INTERACTION_REPLIED','STAFF_THREAD_UPDATED')",
);
$responseAudit->execute([$first]);
checkInteraction((int) $responseAudit->fetchColumn() >= 4,
    'Conversation response-state transitions and customer reopening were not fully audited.');

// Internal staff notes remain visible to authorized staff but are never returned to customers or emailed.
$internalNote = 'Internal coordination: confirm the replacement part arrival before the next customer update.';
customerInteractionMarkRead($pdo, $tech, $deviceId, $first);
putenv('REPAIRTRACK_DISABLE_NOTIFICATIONS');
customerInteractionStaffSave(
    $pdo, $manager, $deviceId, $first, $internalNote,
    'IN_REVIEW', 'WAITING_CUSTOMER', 'INTERNAL',
);
putenv('REPAIRTRACK_DISABLE_NOTIFICATIONS=1');
$responseStateQuery->execute([$first]);
checkInteraction($responseStateQuery->fetchColumn() === 'WAITING_INTERNAL',
    'An internal note did not move the conversation into internal coordination.');
$staffConversationData = customerInteractionStaffData($pdo, $manager, $deviceId);
$staffConversation = array_values(array_filter(
    $staffConversationData['threads'],
    static fn(array $row): bool => (int) $row['thread_id'] === $first,
))[0] ?? null;
$customerConversationData = customerInteractionPortalData($pdo, $deviceId);
$customerConversation = array_values(array_filter(
    $customerConversationData,
    static fn(array $row): bool => (int) $row['thread_id'] === $first,
))[0] ?? null;
$staffBodies = array_column($staffConversation['messages'] ?? [], 'message_body');
$customerBodies = array_column($customerConversation['messages'] ?? [], 'message_body');
checkInteraction(in_array($internalNote, $staffBodies, true),
    'Authorized staff cannot see the internal coordination note.');
checkInteraction(!in_array($internalNote, $customerBodies, true),
    'Internal coordination note leaked into the customer portal.');
$internalMessageIdQuery = $pdo->prepare(
    "SELECT message_id FROM customer_interaction_messages
     WHERE thread_id = ? AND visibility = 'INTERNAL' ORDER BY message_id DESC LIMIT 1",
);
$internalMessageIdQuery->execute([$first]);
$internalMessageId = (int) $internalMessageIdQuery->fetchColumn();
$internalQueueCount = $pdo->prepare('SELECT COUNT(*) FROM mail_delivery_queue WHERE message_id = ?');
$internalQueueCount->execute([$internalMessageId]);
checkInteraction((int) $internalQueueCount->fetchColumn() === 0,
    'An internal staff note was queued for customer email delivery.');

$techInternalInbox = customerInteractionInbox($pdo, $tech, ['response_state' => 'WAITING_INTERNAL']);
$techInternalRow = array_values(array_filter(
    $techInternalInbox['rows'],
    static fn(array $row): bool => (int) $row['thread_id'] === $first,
))[0] ?? null;
checkInteraction($techInternalRow !== null && (int) $techInternalRow['is_unread'] === 1 &&
    ($techInternalRow['last_visibility'] ?? '') === 'INTERNAL',
    'An internal note from another staff member did not create an unread staff activity.');

// Branch manager review and reply. Request approval is recorded separately from ticket cancellation.
customerInteractionStaffSave(
    $pdo, $manager, $deviceId, $upgrade, 'We can offer a compatible SSD. A revised estimate is required.', 'IN_REVIEW',
);
customerInteractionStaffSave(
    $pdo, $manager, $deviceId, $upgrade, 'The upgrade request is approved in principle; we will prepare a revised estimate.', 'APPROVED',
);
checkInteraction(
    consoleDevice($pdo, $manager, $deviceId)['repair_status'] === $beforeStatus,
    'Approving a customization or upgrade request must not silently change repair status.',
);
$categoryQuery = $pdo->prepare('SELECT request_category, subject FROM customer_interaction_threads WHERE thread_id = ?');
$categoryQuery->execute([$upgrade]);
$categoryRecord = $categoryQuery->fetch();
checkInteraction($categoryRecord['request_category'] === 'STORAGE' && $categoryRecord['subject'] === 'Larger SSD',
    'Upgrade category and optional details were not saved.');
$staffData = customerInteractionStaffData($pdo, $manager, $deviceId);
$upgradeView = null;
foreach ($staffData['threads'] as $thread) {
    if ((int) $thread['thread_id'] === $upgrade) {
        $upgradeView = $thread;
        break;
    }
}
checkInteraction(
    $upgradeView !== null &&
    $upgradeView['status'] === 'APPROVED' &&
    count($upgradeView['messages']) === 3 &&
    $upgradeView['messages'][2]['sender_type'] === 'STAFF',
    'Staff response, history and request status were not persisted.',
);

// A customer may withdraw an unreviewed request; this does not cancel the repair.
customerInteractionWithdraw($pdo, $code, $pin, $deviceId, $cancellation);
$portalThreads = customerInteractionPortalData($pdo, $deviceId);
$withdrawn = false;
foreach ($portalThreads as $thread) {
    if ((int) $thread['thread_id'] === $cancellation) {
        $withdrawn = $thread['status'] === 'WITHDRAWN' && !$thread['can_reply'];
    }
}
checkInteraction($withdrawn, 'Customer withdrawal did not close the pending request.');
rejectInteraction(
    fn() => customerInteractionReply($pdo, $code, $pin, $deviceId, $cancellation, 'Reopen this request.'),
    'Reply to withdrawn request was accepted.',
);

// Approval of a cancellation request records a decision only; billing and repair closure remain separate.
$secondCancellation = customerInteractionCreate(
    $pdo,
    $code, $pin,
    $deviceId,
    'CANCELLATION',
    'Cancellation review',
    'Please review whether this repair can be cancelled.',
);
$beforeTicketQuery = $pdo->prepare(
    'SELECT case_state FROM repair_tickets WHERE ticket_id = ?',
);
$beforeTicketQuery->execute([(int) $deviceRecord['ticket_id']]);
$beforeTicketState = $beforeTicketQuery->fetchColumn();
$beforeBillQuery = $pdo->prepare('SELECT COUNT(*) FROM repair_bills WHERE ticket_id = ?');
$beforeBillQuery->execute([(int) $deviceRecord['ticket_id']]);
$beforeBillCount = (int) $beforeBillQuery->fetchColumn();
customerInteractionStaffSave(
    $pdo,
    $manager,
    $deviceId,
    $secondCancellation,
    'The request is approved for branch follow-up. Staff will complete the separate cancellation and billing process.',
    'APPROVED',
);
$afterTicketQuery = $pdo->prepare('SELECT case_state FROM repair_tickets WHERE ticket_id = ?');
$afterTicketQuery->execute([(int) $deviceRecord['ticket_id']]);
$afterBillQuery = $pdo->prepare('SELECT COUNT(*) FROM repair_bills WHERE ticket_id = ?');
$afterBillQuery->execute([(int) $deviceRecord['ticket_id']]);
checkInteraction(
    $afterTicketQuery->fetchColumn() === $beforeTicketState &&
    (int) $afterBillQuery->fetchColumn() === $beforeBillCount,
    'Approving a cancellation request must not close the ticket or change billing.',
);

// Each staff account has an independent read cursor. A new customer reply is unread
// until that particular staff member opens the thread through the inbox.
customerInteractionReply(
    $pdo, $code, $pin, $deviceId, $first,
    'I have another question about the expected completion date.',
);
$managerUnread = customerInteractionInbox($pdo, $manager, ['q' => 'expected completion date']);
checkInteraction($managerUnread['total'] === 1 && (int) $managerUnread['rows'][0]['is_unread'] === 1,
    'New customer reply was not marked unread for the Branch Manager.');
customerInteractionMarkRead($pdo, $manager, $deviceId, $first);
$managerRead = customerInteractionInbox($pdo, $manager, ['q' => 'expected completion date']);
checkInteraction((int) $managerRead['rows'][0]['is_unread'] === 0,
    'Opening a conversation did not clear the manager unread indicator.');
$techStillUnread = customerInteractionInbox($pdo, $tech, ['q' => 'expected completion date']);
checkInteraction((int) $techStillUnread['rows'][0]['is_unread'] === 1,
    'One staff member marking a conversation read incorrectly cleared another staff member unread state.');
customerInteractionMarkRead($pdo, $tech, $deviceId, $first);
rejectInteraction(
    fn() => customerInteractionMarkRead($pdo, $staff['accounts']['VIEWER'], $deviceId, $first),
    'Viewer role was allowed to mark customer conversations read.',
);

// Queue events contain only identifiers, deduplicate by message/recipient and use bounded backoff.
$queueRefs = $pdo->prepare(
    'SELECT t.ticket_id, t.customer_id, t.accountable_branch_id, d.assigned_technician_id
     FROM ticket_devices d JOIN repair_tickets t ON t.ticket_id = d.ticket_id
     WHERE d.ticket_device_id = ?',
);
$queueRefs->execute([$deviceId]);
$queueTicket = $queueRefs->fetch();
$customerMessageIdQuery = $pdo->prepare(
    "SELECT message_id FROM customer_interaction_messages
     WHERE thread_id = ? AND sender_type = 'CUSTOMER' ORDER BY message_id DESC LIMIT 1",
);
$customerMessageIdQuery->execute([$first]);
$customerMessageId = (int) $customerMessageIdQuery->fetchColumn();
$staffMessageIdQuery = $pdo->prepare(
    "SELECT message_id FROM customer_interaction_messages
     WHERE thread_id = ? AND sender_type = 'STAFF' ORDER BY message_id DESC LIMIT 1",
);
$staffMessageIdQuery->execute([$upgrade]);
$staffMessageId = (int) $staffMessageIdQuery->fetchColumn();
checkInteraction($queueTicket && $customerMessageId > 0 && $staffMessageId > 0,
    'Mail queue test fixture is missing a customer or staff message.');
$techEvent = 'customer-message:' . $customerMessageId . ':' . (int) $queueTicket['assigned_technician_id'];
$customerEvent = 'staff-reply:' . $staffMessageId . ':' . (int) $queueTicket['customer_id'];
putenv('REPAIRTRACK_DISABLE_NOTIFICATIONS');
customerInteractionNotifyAssignedTechnician(
    $pdo,
    [
        'ticket_id' => (int) $queueTicket['ticket_id'],
        'accountable_branch_id' => (int) $queueTicket['accountable_branch_id'],
    ],
    ['assigned_technician_id' => (int) $queueTicket['assigned_technician_id']],
    $first,
    $customerMessageId,
);
customerInteractionNotifyBranchStaff($pdo, $queueTicket, $first, $customerMessageId);
customerInteractionNotifyBranchStaff($pdo, $queueTicket, $first, $customerMessageId);
customerInteractionQueueCustomerReply($pdo, (int) $queueTicket['ticket_id'], $upgrade, $staffMessageId);
putenv('REPAIRTRACK_DISABLE_NOTIFICATIONS=1');
checkInteraction(!queueRepairTrackEmail(
    $pdo, $techEvent, 'TECHNICIAN_MESSAGE', (int) $queueTicket['assigned_technician_id'], null,
    (int) $queueTicket['ticket_id'], $first, $customerMessageId,
), 'Duplicate technician notification was not suppressed.');
checkInteraction(!queueRepairTrackEmail(
    $pdo, $customerEvent, 'CUSTOMER_REPLY', null, (int) $queueTicket['customer_id'],
    (int) $queueTicket['ticket_id'], $upgrade, $staffMessageId,
), 'Duplicate customer reply notification was not suppressed.');
$queueCount = $pdo->prepare('SELECT COUNT(*) FROM mail_delivery_queue WHERE event_key IN (?, ?)');
$queueCount->execute([$techEvent, $customerEvent]);
checkInteraction((int) $queueCount->fetchColumn() === 2, 'Conversation services did not enqueue exactly two unique technician/customer jobs.');
$branchStaffQueueCount = $pdo->prepare(
    "SELECT COUNT(*) FROM mail_delivery_queue WHERE template_key = 'BRANCH_STAFF_MESSAGE' AND message_id = ?",
);
$branchStaffQueueCount->execute([$customerMessageId]);
checkInteraction((int) $branchStaffQueueCount->fetchColumn() >= 1,
    'Customer messages did not enqueue a branch-manager or Front Desk notification.');
$pdo->prepare('DELETE FROM mail_delivery_queue WHERE message_id IN (?, ?)')->execute([$customerMessageId, $staffMessageId]);
checkInteraction(mailQueueRetryDelaySeconds(1) === 60 &&
    mailQueueRetryDelaySeconds(2) === 300 &&
    mailQueueRetryDelaySeconds(3) === 900 &&
    mailQueueRetryDelaySeconds(4) === 3600 &&
    mailQueueRetryDelaySeconds(5) === 14400,
    'Mail queue retry backoff schedule is incorrect.');

// Exercise queue outcomes for simulated SMTP timeout, provider rejection,
// bounded retry exhaustion, provider acceptance and abandoned-worker recovery.
$workerEvents = [];
foreach (['timeout', 'rejection', 'acceptance', 'stale', 'exhausted', 'retry_ceiling'] as $case) {
    $event = 'worker-regression-' . $case . '-' . bin2hex(random_bytes(5));
    queueRepairTrackEmail(
        $pdo, $event, 'TECHNICIAN_MESSAGE', (int) $queueTicket['assigned_technician_id'], null,
        (int) $queueTicket['ticket_id'], $first, $customerMessageId,
    );
    $lookup = $pdo->prepare('SELECT job_id FROM mail_delivery_queue WHERE event_key = ?');
    $lookup->execute([$event]);
    $workerEvents[$case] = (int) $lookup->fetchColumn();
}
$timeoutJob = $workerEvents['timeout'];
$pdo->prepare("UPDATE mail_delivery_queue SET status='PROCESSING', attempt_count=1 WHERE job_id=?")->execute([$timeoutJob]);
mailQueueFinish($pdo, $timeoutJob, false, 1, 'smtp_timeout');
$timeoutState = $pdo->prepare('SELECT status, last_error_code, next_attempt_at > UTC_TIMESTAMP() AS is_delayed FROM mail_delivery_queue WHERE job_id=?');
$timeoutState->execute([$timeoutJob]);
$timeoutResult = $timeoutState->fetch();
checkInteraction($timeoutResult['status'] === 'QUEUED' && $timeoutResult['last_error_code'] === 'smtp_timeout' &&
    (int) $timeoutResult['is_delayed'] === 1, 'A simulated SMTP timeout was not deferred with backoff.');

$rejectionJob = $workerEvents['rejection'];
$pdo->prepare("UPDATE mail_delivery_queue SET status='PROCESSING', attempt_count=2 WHERE job_id=?")->execute([$rejectionJob]);
mailQueueFinish($pdo, $rejectionJob, false, 2, 'provider_rejected');
$rejectionState = $pdo->prepare('SELECT status, last_error_code FROM mail_delivery_queue WHERE job_id=?');
$rejectionState->execute([$rejectionJob]);
$rejectionResult = $rejectionState->fetch();
checkInteraction($rejectionResult['status'] === 'QUEUED' && $rejectionResult['last_error_code'] === 'provider_rejected',
    'A simulated SMTP provider rejection was not deferred for retry.');

$acceptanceJob = $workerEvents['acceptance'];
$pdo->prepare("UPDATE mail_delivery_queue SET status='PROCESSING', attempt_count=1 WHERE job_id=?")->execute([$acceptanceJob]);
mailQueueFinish($pdo, $acceptanceJob, true, 1);
$acceptedState = $pdo->prepare('SELECT status, sent_at FROM mail_delivery_queue WHERE job_id=?');
$acceptedState->execute([$acceptanceJob]);
$acceptedResult = $acceptedState->fetch();
checkInteraction($acceptedResult['status'] === 'SENT' && $acceptedResult['sent_at'] !== null,
    'Provider acceptance did not mark the queue item as sent.');

$retryCeilingJob = $workerEvents['retry_ceiling'];
$pdo->prepare("UPDATE mail_delivery_queue SET status='PROCESSING', attempt_count=6 WHERE job_id=?")->execute([$retryCeilingJob]);
mailQueueFinish($pdo, $retryCeilingJob, false, 6, 'smtp_timeout');
$retryCeilingState = $pdo->prepare('SELECT status, last_error_code FROM mail_delivery_queue WHERE job_id=?');
$retryCeilingState->execute([$retryCeilingJob]);
$retryCeilingResult = $retryCeilingState->fetch();
checkInteraction($retryCeilingResult['status'] === 'FAILED' && $retryCeilingResult['last_error_code'] === 'smtp_timeout',
    'A provider failure on the final allowed attempt was not exhausted.');

$staleJob = $workerEvents['stale'];
$pdo->prepare("UPDATE mail_delivery_queue SET status='PROCESSING', attempt_count=2, updated_at=UTC_TIMESTAMP() - INTERVAL 11 MINUTE WHERE job_id=?")->execute([$staleJob]);
$staleRecovery = mailQueueRecoverStale($pdo, 6, 600);
$staleState = $pdo->prepare('SELECT status, last_error_code FROM mail_delivery_queue WHERE job_id=?');
$staleState->execute([$staleJob]);
$staleResult = $staleState->fetch();
checkInteraction($staleRecovery['recovered'] >= 1 && $staleResult['status'] === 'QUEUED' &&
    $staleResult['last_error_code'] === 'stale_worker_recovery',
    'An abandoned in-progress job was not safely returned to the queue.');

$exhaustedJob = $workerEvents['exhausted'];
$pdo->prepare("UPDATE mail_delivery_queue SET status='PROCESSING', attempt_count=6, updated_at=UTC_TIMESTAMP() - INTERVAL 11 MINUTE WHERE job_id=?")->execute([$exhaustedJob]);
$exhaustedRecovery = mailQueueRecoverStale($pdo, 6, 600);
$exhaustedState = $pdo->prepare('SELECT status, last_error_code FROM mail_delivery_queue WHERE job_id=?');
$exhaustedState->execute([$exhaustedJob]);
$exhaustedResult = $exhaustedState->fetch();
checkInteraction($exhaustedRecovery['exhausted'] >= 1 && $exhaustedResult['status'] === 'FAILED' &&
    $exhaustedResult['last_error_code'] === 'worker_attempts_exhausted',
    'A stale job already at its retry ceiling was not failed.');
$pdo->prepare('DELETE FROM mail_delivery_queue WHERE job_id IN (?, ?, ?, ?, ?, ?)')->execute(array_values($workerEvents));

// Unanswered customer messages remain prioritized even when an internal note follows them.
$priorityThread = customerInteractionCreate(
    $pdo, $code, $pin, $deviceId, 'CONVERSATION', 'Priority inbox follow-up',
    'A customer message awaiting a public response.',
);
customerInteractionStaffSave(
    $pdo, $manager, $deviceId, $priorityThread,
    'Internal note: technician is checking the part status.', 'OPEN', 'WAITING_INTERNAL', 'INTERNAL',
);
$baselineThread = customerInteractionCreate(
    $pdo, $code, $pin, $deviceId, 'CONVERSATION', 'Priority inbox baseline',
    'A customer message that already received a public response.',
);
customerInteractionStaffSave(
    $pdo, $manager, $deviceId, $baselineThread,
    'The service team has responded to this customer.', 'OPEN', 'IN_REVIEW', 'CUSTOMER',
);
$priorityInbox = customerInteractionInbox($pdo, $manager, ['q' => 'Priority inbox']);
$priorityRow = array_values(array_filter(
    $priorityInbox['rows'],
    static fn(array $row): bool => (int) $row['thread_id'] === $priorityThread,
))[0] ?? null;
checkInteraction($priorityRow !== null && (int) $priorityRow['needs_customer_response'] === 1,
    'An internal-only note must not clear the customer reply-needed priority.');
checkInteraction(count($priorityInbox['rows']) >= 2 &&
    (int) $priorityInbox['rows'][0]['thread_id'] === $priorityThread,
    'The shared inbox did not sort an unanswered customer message ahead of an already answered conversation.');

// The unified inbox uses the same branch/assignment scope as the device console.
$managerInbox = customerInteractionInbox($pdo, $manager, ['q' => 'Could you explain']);
$managerInboxIds = array_map(static fn(array $row): int => (int) $row['thread_id'], $managerInbox['rows']);
checkInteraction(in_array($first, $managerInboxIds, true), 'Branch Manager inbox omitted an authorized customer conversation.');
$techInbox = customerInteractionInbox($pdo, $tech, ['q' => 'Could you explain']);
$techInboxIds = array_map(static fn(array $row): int => (int) $row['thread_id'], $techInbox['rows']);
checkInteraction(in_array($first, $techInboxIds, true), 'Assigned technician inbox omitted an assigned conversation.');
$outsideItem = $pdo->prepare('SELECT item_code FROM ticket_devices WHERE ticket_device_id = ?');
$outsideItem->execute([(int) $staff['outside']]);
$outsideSearch = customerInteractionInbox($pdo, $manager, ['q' => (string) $outsideItem->fetchColumn()]);
checkInteraction($outsideSearch['total'] === 0, 'Branch Manager inbox exposed another branch conversation.');
rejectInteraction(
    fn() => customerInteractionInbox($pdo, $staff['accounts']['VIEWER']),
    'Viewer role was allowed to access the customer inbox.',
);

// A technician can see/reply only where normal device assignment scope permits.
$techData = customerInteractionStaffData($pdo, $tech, $deviceId);
checkInteraction(is_array($techData['threads']), 'Assigned technician cannot read customer messages.');
customerInteractionStaffSave(
    $pdo,
    $tech,
    $deviceId,
    $first,
    'I have checked the device and will update you after the diagnostic test.',
    'OPEN',
);
$techData = customerInteractionStaffData($pdo, $tech, $deviceId);
$conversation = null;
foreach ($techData['threads'] as $thread) {
    if ((int) $thread['thread_id'] === $first) {
        $conversation = $thread;
        break;
    }
}
$messages = $conversation['messages'] ?? [];
$lastMessage = $messages[count($messages) - 1] ?? [];
checkInteraction(
    $conversation !== null &&
    ($lastMessage['sender_type'] ?? '') === 'STAFF' &&
    ($lastMessage['sender_label'] ?? '') === 'Technician' &&
    ($lastMessage['message_body'] ?? '') ===
        'I have checked the device and will update you after the diagnostic test.',
    'Assigned technician could not reply to the customer conversation.',
);
rejectInteraction(
    fn() => customerInteractionStaffSave(
        $pdo,
        ['user_id' => $manager['user_id'], 'role' => 'VIEWER'],
        $deviceId,
        $first,
        'Viewer must not reply.',
        'OPEN',
    ),
    'Viewer role was allowed to reply.',
);
rejectInteraction(
    fn() => customerInteractionStaffData($pdo, $staff['accounts']['VIEWER'], $deviceId),
    'Viewer role was allowed to read customer interactions.',
);
rejectInteraction(
    fn() => customerInteractionStaffData($pdo, $manager, (int) $staff['outside']),
    'Manager was allowed to read a device outside the assigned branch.',
);
rejectInteraction(
    fn() => customerInteractionStaffSave(
        $pdo,
        $manager,
        (int) $staff['outside'],
        $first,
        'Attempted cross-branch direct-ID thread mutation.',
        'IN_REVIEW',
    ),
    'Manager was allowed to mutate a thread using a foreign-branch device ID.',
);
rejectInteraction(
    fn() => customerInteractionAccess($pdo, $code, $pin, (int) $staff['outside']),
    'Private code opened a device from another ticket.',
);
rejectInteraction(
    fn() => customerInteractionReply($pdo, $code, $pin, $deviceId, 999999, 'Unknown thread.'),
    'Unknown thread was accepted.',
);

$createdAudit = $pdo->prepare(
    "SELECT COUNT(*) FROM audit_events WHERE entity_type='customer_interaction'
     AND entity_id IN (?, ?, ?, ?, ?) AND action='CUSTOMER_THREAD_CREATED'",
);
$createdAudit->execute([$first, $upgrade, $customization, $cancellation, $secondCancellation]);
checkInteraction((int) $createdAudit->fetchColumn() === 5, 'Request creation was not audited.');
$pdo->prepare("UPDATE users SET role='MANAGER' WHERE user_id=?")->execute([$manager['user_id']]);
echo "PASS: customer conversation, canonical Branch Manager decisions, technician replies, upgrade/customization/cancellation requests, duplicate prevention, customer replies/withdrawal, role/device scope and audit records.\n";
