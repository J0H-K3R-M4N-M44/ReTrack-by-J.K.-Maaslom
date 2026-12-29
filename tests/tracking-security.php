<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/public/tracking.php';
require_once __DIR__ . '/../app/customer/interactions.php';
require_once __DIR__ . '/../app/login_throttle.php';

function trackingSecurityAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function trackingSecurityExpectRefusal(callable $action, string $message): void
{
    try {
        $action();
    } catch (DomainException) {
        return;
    }
    throw new RuntimeException('Expected a DomainException: ' . $message);
}

function trackingSecurityInsert(PDO $pdo, string $sql, array $values): int
{
    $pdo->prepare($sql)->execute($values);
    return (int) $pdo->lastInsertId();
}

function trackingSecurityCount(PDO $pdo, string $sql, array $values): int
{
    $statement = $pdo->prepare($sql);
    $statement->execute($values);
    return (int) $statement->fetchColumn();
}

$pdo = getPDO();
$database = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
trackingSecurityAssert(
    preg_match('/^repairtrack_test_[a-z0-9_]+$/', $database) === 1,
    'Tracking security tests require an isolated repairtrack_test_* database.',
);

$run = 'TRK-' . strtoupper(bin2hex(random_bytes(5)));
$activeBranch = trackingSecurityInsert(
    $pdo,
    'INSERT INTO branches (branch_code, branch_name, is_active) VALUES (?, ?, 1)',
    [$run . '-A', 'Tracking security active branch'],
);
$inactiveBranch = trackingSecurityInsert(
    $pdo,
    'INSERT INTO branches (branch_code, branch_name, is_active) VALUES (?, ?, 0)',
    [$run . '-I', 'Tracking security inactive branch'],
);
$userId = trackingSecurityInsert(
    $pdo,
    "INSERT INTO users (full_name, email, password_hash, role, is_active)
     VALUES (?, ?, ?, 'BRANCH_MANAGER', 1)",
    ['Tracking security manager', strtolower($run) . '@example.test', 'unused'],
);
$pdo->prepare('INSERT INTO user_branch_assignments (user_id, branch_id) VALUES (?, ?)')
    ->execute([$userId, $activeBranch]);

$makeCustomer = static function (string $suffix) use ($pdo, $run): int {
    $customerId = trackingSecurityInsert(
        $pdo,
        'INSERT INTO customers (full_name, normalized_name) VALUES (?, ?)',
        ['Synthetic tracking customer ' . $suffix, 'synthetic tracking customer ' . strtolower($suffix)],
    );
    $pdo->prepare(
        "INSERT INTO customer_contacts
         (customer_id, contact_type, contact_value, normalized_value, is_primary)
         VALUES (?, 'PHONE', ?, ?, 1)",
    )->execute([$customerId, '+63 917 555 ' . $suffix, '63917555' . $suffix]);
    return $customerId;
};

$makeTicket = static function (
    string $suffix,
    int $branchId,
    int $customerId,
    string $stage = 'ISSUED',
    string $caseState = 'OPEN',
    string $code = '',
    string $pin = '1234',
) use ($pdo, $userId, $run): int {
    $ticketCode = $run . '-' . $suffix;
    $ticketId = trackingSecurityInsert(
        $pdo,
        "INSERT INTO repair_tickets
         (ticket_code, record_stage, case_state, customer_id, intake_branch_id,
          accountable_branch_id, accepted_by_user_id, arrival_method, intake_date,
          portal_code, portal_pin_hash, tracking_token_hash, terms_accepted,
          terms_signature_path, terms_signed_at, issued_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, 'WALK_IN', UTC_DATE(), ?, ?, ?, 1, 'synthetic', UTC_TIMESTAMP(),
                 IF(? = 'ISSUED', UTC_TIMESTAMP(), NULL))",
        [
            $stage === 'ISSUED' ? $ticketCode : null,
            $stage,
            $stage === 'ISSUED' ? $caseState : null,
            $customerId,
            $branchId,
            $stage === 'ISSUED' ? $branchId : null,
            $userId,
            $code !== '' ? strtoupper($code) : null,
            $code !== '' ? password_hash($pin, PASSWORD_BCRYPT, ['cost' => 4]) : null,
            hash('sha256', random_bytes(32)),
            $stage,
        ],
    );
    return $ticketId;
};

$makeDevice = static function (
    int $ticketId,
    string $suffix,
    string $status = 'AWAITING_CUSTOMER_APPROVAL',
) use ($pdo, $run): int {
    return trackingSecurityInsert(
        $pdo,
        'INSERT INTO ticket_devices
         (ticket_id, child_sequence, item_code, device_type_snapshot, make_snapshot,
          model_snapshot, reported_symptoms, condition_notes, serial_number_snapshot,
          accessory_checklist_completed, repair_status, custody_state)
         VALUES (?, 1, ?, \'Laptop\', \'Synthetic\', \'Test unit\', \'Test symptom\',
                 \'Synthetic condition\', ?, 1, ?, \'AT_LOCATION\')',
        [$ticketId, $run . '-' . $suffix, $run . '-SERIAL-' . $suffix, $status],
    );
};

$makeQuote = static function (
    int $deviceId,
    int $version,
    int $userId,
    string $status = 'AWAITING_CUSTOMER',
    string $expiry = '+1 day',
) use ($pdo): int {
    $isDecided = in_array($status, ['APPROVED', 'DECLINED'], true);
    return trackingSecurityInsert(
        $pdo,
        'INSERT INTO repair_quotes
         (ticket_device_id, version_no, quote_status, labor_amount, total_amount,
          prepared_by_user_id, sent_at, expires_at, decision, decision_source, decided_at)
         VALUES (?, ?, ?, 100, 100, ?, UTC_TIMESTAMP(), ?, ?, ?, ?)',
        [
            $deviceId,
            $version,
            $status,
            $userId,
            gmdate('Y-m-d H:i:s', strtotime($expiry)),
            $isDecided ? $status : null,
            $isDecided ? 'STAFF_RECORDED' : null,
            $isDecided ? gmdate('Y-m-d H:i:s') : null,
        ],
    );
};

// Public tracking returns only the explicitly selected customer-safe fields.
$customer = $makeCustomer('1234');
$ticket = $makeTicket('ACTIVE', $activeBranch, $customer, 'ISSUED', 'OPEN', 'A1B2C');
$device = $makeDevice($ticket, 'ACTIVE');
$quote = $makeQuote($device, 1, $userId);
$repair = publicRepair($pdo, 'a1b2c', '1234');
trackingSecurityAssert(is_array($repair), 'Valid short code and phone-suffix PIN must grant tracking.');
trackingSecurityAssert(!array_key_exists('portal_pin_hash', $repair), 'PIN hash leaked from publicRepair().');
trackingSecurityAssert(!array_key_exists('customer_id', $repair), 'Customer internal ID leaked from publicRepair().');
trackingSecurityAssert(
    !array_key_exists('serial_number_snapshot', $repair['devices'][0]),
    'Device serial number leaked from public tracking.',
);
trackingSecurityAssert(
    publicRepair($pdo, 'a1b2c', '9999') === null,
    'Incorrect PIN must not grant tracking.',
);
trackingSecurityAssert(
    publicRepair($pdo, 'fffff', '1234') === null,
    'Unknown but well-formed code must not grant tracking.',
);
trackingSecurityAssert(
    publicRepair($pdo, 'not-a-code', '1234') === null,
    'Malformed code must not grant tracking.',
);

// Issued historical tickets remain readable by policy, but closed tickets cannot accept writes.
$closedCustomer = $makeCustomer('5678');
$closedTicket = $makeTicket('CLOSED', $activeBranch, $closedCustomer, 'ISSUED', 'CLOSED', 'C1D2E', '5678');
$closedDevice = $makeDevice($closedTicket, 'CLOSED', 'COMPLETED');
$closedLookup = $pdo->prepare(
    'SELECT t.ticket_id, t.record_stage, t.case_state, t.portal_code, t.portal_pin_hash, b.is_active
     FROM repair_tickets t JOIN branches b ON b.branch_id = t.accountable_branch_id
     WHERE t.portal_code = ?',
);
$closedLookup->execute(['C1D2E']);
$closedRecord = $closedLookup->fetch();
$closedReadable = publicRepair($pdo, 'c1d2e', '5678');
trackingSecurityAssert(
    is_array($closedReadable),
    'Closed issued ticket lookup failed; fixture=' . json_encode([
        'record' => $closedRecord ? [
            'ticket_id' => $closedRecord['ticket_id'],
            'record_stage' => $closedRecord['record_stage'],
            'case_state' => $closedRecord['case_state'],
            'portal_code' => $closedRecord['portal_code'],
            'branch_active' => $closedRecord['is_active'],
            'pin_matches' => password_verify('5678', (string) $closedRecord['portal_pin_hash']),
        ] : null,
    ], JSON_THROW_ON_ERROR),
);
$threadsBefore = trackingSecurityCount(
    $pdo,
    'SELECT COUNT(*) FROM customer_interaction_threads WHERE ticket_device_id = ?',
    [$closedDevice],
);
$messagesBefore = trackingSecurityCount(
    $pdo,
    'SELECT COUNT(*) FROM customer_interaction_messages m
     JOIN customer_interaction_threads t ON t.thread_id = m.thread_id
     WHERE t.ticket_device_id = ?',
    [$closedDevice],
);
trackingSecurityExpectRefusal(
    fn() => customerInteractionCreate(
        $pdo, 'c1d2e', '5678', $closedDevice, 'CANCELLATION',
        'Cancel request', 'Please cancel this service request.',
    ),
    'closed-ticket service request must be denied',
);
trackingSecurityAssert(
    trackingSecurityCount($pdo, 'SELECT COUNT(*) FROM customer_interaction_threads WHERE ticket_device_id = ?', [$closedDevice]) === $threadsBefore,
    'Denied closed-ticket request created a conversation thread.',
);
trackingSecurityAssert(
    trackingSecurityCount(
        $pdo,
        'SELECT COUNT(*) FROM customer_interaction_messages m
         JOIN customer_interaction_threads t ON t.thread_id = m.thread_id
         WHERE t.ticket_device_id = ?',
        [$closedDevice],
    ) === $messagesBefore,
    'Denied closed-ticket request created a message.',
);

// Draft tickets and issued tickets at inactive branches must never be disclosed.
$draftCustomer = $makeCustomer('1111');
$draftTicket = $makeTicket('DRAFT', $activeBranch, $draftCustomer, 'DRAFT', 'OPEN', 'D4E5F', '1111');
trackingSecurityAssert(publicRepair($pdo, 'd4e5f', '1111') === null, 'Draft ticket was exposed by public tracking.');

$inactiveCustomer = $makeCustomer('2222');
$inactiveTicket = $makeTicket('INACTIVE', $inactiveBranch, $inactiveCustomer, 'ISSUED', 'OPEN', 'E5F6A', '2222');
trackingSecurityAssert(publicRepair($pdo, 'e5f6a', '2222') === null, 'Inactive-branch ticket was exposed by public tracking.');
trackingSecurityExpectRefusal(
    fn() => customerInteractionCreate(
        $pdo, 'e5f6a', '2222', 999999999, 'CONVERSATION',
        '', 'This must not create a thread.',
    ),
    'inactive-branch write must be denied',
);

// Quote expiry and stale revisions must roll back every business-side effect.
$expiredCustomer = $makeCustomer('3333');
$expiredTicket = $makeTicket('EXPIRED', $activeBranch, $expiredCustomer, 'ISSUED', 'OPEN', 'B2C3D', '3333');
$expiredDevice = $makeDevice($expiredTicket, 'EXPIRED');
$expiredQuote = $makeQuote($expiredDevice, 1, $userId, 'AWAITING_CUSTOMER', '-1 hour');
$before = [
    'quote_status' => (string) $pdo->query('SELECT quote_status FROM repair_quotes WHERE quote_id = ' . $expiredQuote)->fetchColumn(),
    'device_status' => (string) $pdo->query('SELECT repair_status FROM ticket_devices WHERE ticket_device_id = ' . $expiredDevice)->fetchColumn(),
    'decisions' => trackingSecurityCount($pdo, 'SELECT COUNT(*) FROM repair_quotes WHERE quote_id = ? AND decision IS NOT NULL', [$expiredQuote]),
    'events' => trackingSecurityCount($pdo, 'SELECT COUNT(*) FROM ticket_status_events WHERE ticket_device_id = ?', [$expiredDevice]),
    'audits' => trackingSecurityCount($pdo, "SELECT COUNT(*) FROM audit_events WHERE entity_type = 'repair_quote' AND entity_id = ?", [$expiredQuote]),
];
trackingSecurityExpectRefusal(
    fn() => publicDecideQuote($pdo, 'b2c3d', '3333', $expiredDevice, 1, 'APPROVED'),
    'expired quote decision must be denied',
);
$after = [
    'quote_status' => (string) $pdo->query('SELECT quote_status FROM repair_quotes WHERE quote_id = ' . $expiredQuote)->fetchColumn(),
    'device_status' => (string) $pdo->query('SELECT repair_status FROM ticket_devices WHERE ticket_device_id = ' . $expiredDevice)->fetchColumn(),
    'decisions' => trackingSecurityCount($pdo, 'SELECT COUNT(*) FROM repair_quotes WHERE quote_id = ? AND decision IS NOT NULL', [$expiredQuote]),
    'events' => trackingSecurityCount($pdo, 'SELECT COUNT(*) FROM ticket_status_events WHERE ticket_device_id = ?', [$expiredDevice]),
    'audits' => trackingSecurityCount($pdo, "SELECT COUNT(*) FROM audit_events WHERE entity_type = 'repair_quote' AND entity_id = ?", [$expiredQuote]),
];
trackingSecurityAssert($before === $after, 'Expired quote denial changed quote, device, decision, event or audit state.');

$pdo->prepare('UPDATE repair_quotes SET expires_at = DATE_ADD(UTC_TIMESTAMP(), INTERVAL 1 DAY) WHERE quote_id = ?')
    ->execute([$expiredQuote]);
$makeQuote($expiredDevice, 2, $userId, 'DRAFT');
trackingSecurityExpectRefusal(
    fn() => publicDecideQuote($pdo, 'b2c3d', '3333', $expiredDevice, 1, 'APPROVED'),
    'superseded quote revision must be denied',
);
trackingSecurityAssert(
    trackingSecurityCount($pdo, 'SELECT COUNT(*) FROM repair_quotes WHERE quote_id = ? AND decision IS NOT NULL', [$expiredQuote]) === 0,
    'Stale quote revision unexpectedly created a decision.',
);

// A valid decision is recorded exactly once with the expected device-state transition.
$validCustomer = $makeCustomer('4444');
$validTicket = $makeTicket('VALID', $activeBranch, $validCustomer, 'ISSUED', 'OPEN', 'C3D4E', '4444');
$validDevice = $makeDevice($validTicket, 'VALID');
$validQuote = $makeQuote($validDevice, 1, $userId);
publicDecideQuote($pdo, 'c3d4e', '4444', $validDevice, 1, 'APPROVED', 'Synthetic approval');
trackingSecurityAssert(
    trackingSecurityCount($pdo, "SELECT COUNT(*) FROM repair_quotes WHERE quote_id = ? AND decision = 'APPROVED' AND decision_source = 'CUSTOMER_PORTAL'", [$validQuote]) === 1,
    'Valid customer approval was not recorded exactly once.',
);
trackingSecurityAssert(
    (string) $pdo->query('SELECT quote_status FROM repair_quotes WHERE quote_id = ' . $validQuote)->fetchColumn() === 'APPROVED',
    'Valid customer approval did not update quote status.',
);
trackingSecurityAssert(
    (string) $pdo->query('SELECT repair_status FROM ticket_devices WHERE ticket_device_id = ' . $validDevice)->fetchColumn() === 'DIAGNOSING',
    'Valid customer approval did not release the repair decision gate.',
);

// Replacing a code invalidates both the previous code and any session relying on it.
$expectedLegacyHash = (string) $pdo->query('SELECT tracking_token_hash FROM repair_tickets WHERE ticket_id = ' . $ticket)->fetchColumn();
$oldCode = 'A1B2C';
$newCode = replaceTrackingCode($pdo, $userId, $ticket, $expectedLegacyHash, true);
trackingSecurityAssert(
    preg_match('/^[A-F0-9]{5}$/D', $newCode) === 1 && $newCode !== $oldCode,
    'Replacement did not issue a fresh five-character hexadecimal code.',
);
trackingSecurityAssert(publicRepair($pdo, strtolower($oldCode), '1234') === null, 'Previous portal code still grants access after replacement.');
trackingSecurityAssert(is_array(publicRepair($pdo, $newCode, '1234')), 'New portal code does not grant access.');
trackingSecurityAssert(
    trackingSecurityCount(
        $pdo,
        "SELECT COUNT(*) FROM audit_events
         WHERE entity_type = 'repair_ticket' AND entity_id = ? AND action = 'TRACKING_ACCESS_REPLACED'",
        [$ticket],
    ) === 1,
    'Tracking replacement action was not audited exactly once.',
);
$replacementAudit = $pdo->prepare(
    "SELECT CONCAT_WS(' ', action, before_data, after_data) FROM audit_events
     WHERE entity_type = 'repair_ticket' AND entity_id = ? AND action = 'TRACKING_ACCESS_REPLACED'",
);
$replacementAudit->execute([$ticket]);
trackingSecurityAssert(
    !str_contains((string) $replacementAudit->fetchColumn(), $newCode),
    'Usable replacement code was written into the audit event.',
);

// Exercise both configured limiter dimensions without relying on wall-clock expiry.
$codeIdentity = 'portal-code:' . hash('sha256', 'A1B2C-' . bin2hex(random_bytes(6)));
for ($attempt = 1; $attempt <= 5; $attempt++) {
    trackingSecurityAssert(
        reserveLoginAttempt($codeIdentity, 'tracking-test-ip-' . $attempt),
        'Portal code limiter rejected an attempt before its configured fifth attempt.',
    );
}
trackingSecurityAssert(
    !reserveLoginAttempt($codeIdentity, 'tracking-test-ip-sixth'),
    'Portal code limiter did not reject attempt six.',
);
$ipIdentity = 'tracking-test-ip:' . bin2hex(random_bytes(12));
for ($attempt = 1; $attempt <= 20; $attempt++) {
    trackingSecurityAssert(
        reserveLoginAttempt('portal-code-test-' . $attempt, $ipIdentity),
        'Portal IP limiter rejected an attempt before its configured twentieth attempt.',
    );
}
trackingSecurityAssert(
    !reserveLoginAttempt('portal-code-test-twenty-first', $ipIdentity),
    'Portal IP limiter did not reject attempt twenty-one.',
);

// Controller-level contract: CSRF validation must precede all public POST action dispatch.
$controller = file_get_contents(__DIR__ . '/../track.php');
trackingSecurityAssert(is_string($controller), 'Could not read the public tracking controller.');
$csrfPosition = strpos($controller, "csrfIsValid(requestText(\$_POST, 'csrf_token'))");
$dispatchPosition = strpos($controller, "requestText(\$_POST, 'action')");
trackingSecurityAssert(
    $csrfPosition !== false && $dispatchPosition !== false && $csrfPosition < $dispatchPosition,
    'Public tracking POST action dispatch occurs before CSRF validation.',
);
foreach (['approve_quote', 'decline_quote', 'create_interaction', 'reply_interaction', 'withdraw_interaction', 'close'] as $action) {
    trackingSecurityAssert(
        str_contains($controller, "'" . $action . "'"),
        'Public tracking controller is missing expected action contract: ' . $action,
    );
}
trackingSecurityAssert(
    str_contains($controller, "header('Cache-Control: no-store, private')") &&
    str_contains($controller, "header('Referrer-Policy: no-referrer')"),
    'Public tracking controller is missing cache/referrer privacy headers.',
);

echo "PASS: public tracking privacy, issued/active scope, quote expiry/staleness, quote mutation rollback, credential replacement, limiter bounds and CSRF controller ordering.\n";
