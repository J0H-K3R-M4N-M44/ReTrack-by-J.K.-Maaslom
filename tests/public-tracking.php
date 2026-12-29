<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}
require_once __DIR__ . '/../app/public/tracking.php';
require_once __DIR__ . '/../app/console/repository.php';
$pdo = getPDO();
if (
    !str_starts_with((string) $pdo->query('SELECT DATABASE()')->fetchColumn(), 'repairtrack_test_')
) {
    throw new RuntimeException('Use a disposable database and run staff-consoles.php first.');
}
function checkPublic(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}
function rejectPublic(callable $action): void
{
    try {
        $action();
    } catch (DomainException $expected) {
        return;
    }
    throw new RuntimeException('Expected access rejection.');
}
$fixture = json_decode(
    file_get_contents(__DIR__ . '/console-fixture.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
$manager = $fixture['accounts']['MANAGER'];
$pdo->prepare("UPDATE users SET role='BRANCH_MANAGER' WHERE user_id=?")->execute([$manager['user_id']]);
$manager['role'] = 'BRANCH_MANAGER';
$tech = $fixture['accounts']['TECHNICIAN'];
$device = consoleDevice($pdo, $manager, $fixture['device']);
$ticketId = (int) $device['ticket_id'];
// Older seed customers only have email; short-code access requires a recorded phone.
$pdo->prepare(
    "INSERT INTO customer_contacts
    (customer_id, contact_type, contact_value, normalized_value, is_primary)
    SELECT customer_id, 'PHONE', '09171234567', '09171234567', 0
    FROM repair_tickets WHERE ticket_id = ?",
)->execute([$ticketId]);

$query = $pdo->prepare('SELECT tracking_token_hash FROM repair_tickets WHERE ticket_id = ?');
$query->execute([$ticketId]);
$code = replaceTrackingCode($pdo, $manager['user_id'], $ticketId, $query->fetchColumn());
$repair = publicRepair($pdo, $code);
checkPublic($repair !== null, 'Private code opens issued repair');
$initialDeviceCount = count($repair['devices']);


checkPublic(
    publicRepair($pdo, $repair['ticket_code']) === null,
    'Receipt numbers do not grant access',
);
checkPublic(publicRepair($pdo, str_repeat('0', 64)) === null, 'Unknown token denied');
foreach ([$fixture['accounts']['VIEWER'], $tech] as $deniedUser) {
    rejectPublic(
        fn() => replaceTrackingCode($pdo, $deniedUser['user_id'], $ticketId, hash('sha256', $code)),
    );
}
$outside = $pdo
    ->query(
        'SELECT ticket_id, tracking_token_hash FROM repair_tickets WHERE ticket_id = (SELECT ticket_id FROM ticket_devices WHERE ticket_device_id = ' .
            (int) $fixture['outside'] .
            ')',
    )
    ->fetch();
rejectPublic(
    fn() => replaceTrackingCode(
        $pdo,
        $manager['user_id'],
        (int) $outside['ticket_id'],
        $outside['tracking_token_hash'],
    ),
);
$newCode = replaceTrackingCode($pdo, $manager['user_id'], $ticketId, hash('sha256', $code));
checkPublic(publicRepair($pdo, $code) === null, 'Old tracking code revoked');
rejectPublic(
    fn() => replaceTrackingCode($pdo, $manager['user_id'], $ticketId, hash('sha256', $code)),
);
// Exercise physical-branch location data using synthetic coordinates in the disposable DB.
// The test location is deliberately distinct from the accountable branch when possible.
$locationStateQuery = $pdo->prepare(
    'SELECT d.physical_location_id, d.custody_state, t.accountable_branch_id
     FROM ticket_devices d JOIN repair_tickets t ON t.ticket_id = d.ticket_id
     WHERE d.ticket_device_id = ?',
);
$locationStateQuery->execute([$fixture['device']]);
$originalLocationState = $locationStateQuery->fetch();
$originalBranchQuery = $pdo->prepare(
    'SELECT branch_id, latitude, longitude FROM branches WHERE branch_id = ?',
);
$otherBranchQuery = $pdo->prepare(
    'SELECT branch_id FROM branches WHERE branch_id <> ? ORDER BY branch_id LIMIT 1',
);
$otherBranchQuery->execute([$originalLocationState['accountable_branch_id']]);
$physicalBranchId = (int) ($otherBranchQuery->fetchColumn() ?: $originalLocationState['accountable_branch_id']);
$originalBranchQuery->execute([$physicalBranchId]);
$originalBranchCoordinates = $originalBranchQuery->fetch();
$testLocationCode = 'PUBLIC-MAP-TEST-' . (int) $fixture['device'];
$pdo->prepare(
    'INSERT INTO storage_locations (branch_id, location_code, location_name, location_type)
     VALUES (?, ?, ?, \'BRANCH_BIN\')',
)->execute([$physicalBranchId, $testLocationCode, 'Synthetic public map test location']);
$testLocationId = (int) $pdo->lastInsertId();
$pdo->prepare('UPDATE branches SET latitude = 10.0000000, longitude = 124.0000000 WHERE branch_id = ?')
    ->execute([$physicalBranchId]);
$pdo->prepare(
    "UPDATE ticket_devices SET physical_location_id = ?, custody_state = 'AT_LOCATION'
     WHERE ticket_device_id = ?",
)->execute([$testLocationId, $fixture['device']]);
$mappedRepair = publicRepair($pdo, $newCode);
$mappedDevice = array_values(array_filter(
    $mappedRepair['devices'],
    static fn(array $item): bool => (int) $item['ticket_device_id'] === (int) $fixture['device'],
))[0] ?? null;
checkPublic(is_array($mappedDevice), 'Test device is missing from the customer portal');
$physicalBranchNameQuery = $pdo->prepare('SELECT branch_name FROM branches WHERE branch_id = ?');
$physicalBranchNameQuery->execute([$physicalBranchId]);
checkPublic(
    $mappedDevice['location_branch'] === $physicalBranchNameQuery->fetchColumn(),
    'Customer map location must follow physical custody, not the accountable ticket branch',
);
checkPublic(
    (float) $mappedDevice['location_latitude'] === 10.0 &&
    (float) $mappedDevice['location_longitude'] === 124.0,
    'Recorded branch coordinates were not returned for a device at that location',
);
$pdo->prepare("UPDATE ticket_devices SET custody_state = 'IN_TRANSIT' WHERE ticket_device_id = ?")
    ->execute([$fixture['device']]);
$transitRepair = publicRepair($pdo, $newCode);
checkPublic(
    ($transitDevice = array_values(array_filter(
        $transitRepair['devices'],
        static fn(array $item): bool => (int) $item['ticket_device_id'] === (int) $fixture['device'],
    ))[0] ?? null) !== null &&
    $transitDevice['location_latitude'] === null &&
    $transitDevice['location_longitude'] === null,
    'An in-transit device must not be shown at its previous branch',
);
$pdo->prepare("UPDATE ticket_devices SET custody_state = 'WITH_CUSTOMER' WHERE ticket_device_id = ?")
    ->execute([$fixture['device']]);
$customerHeldRepair = publicRepair($pdo, $newCode);
checkPublic(
    ($customerHeldDevice = array_values(array_filter(
        $customerHeldRepair['devices'],
        static fn(array $item): bool => (int) $item['ticket_device_id'] === (int) $fixture['device'],
    ))[0] ?? null) !== null &&
    $customerHeldDevice['location_latitude'] === null &&
    $customerHeldDevice['location_longitude'] === null,
    'A device with the customer must not be shown at a branch',
);
$pdo->prepare("UPDATE ticket_devices SET custody_state = 'AT_LOCATION' WHERE ticket_device_id = ?")
    ->execute([$fixture['device']]);
$pdo->prepare('UPDATE branches SET latitude = NULL, longitude = NULL WHERE branch_id = ?')
    ->execute([$physicalBranchId]);
$noCoordinatesRepair = publicRepair($pdo, $newCode);
checkPublic(
    ($noCoordinatesDevice = array_values(array_filter(
        $noCoordinatesRepair['devices'],
        static fn(array $item): bool => (int) $item['ticket_device_id'] === (int) $fixture['device'],
    ))[0] ?? null) !== null &&
    $noCoordinatesDevice['location_latitude'] === null &&
    $noCoordinatesDevice['location_longitude'] === null,
    'A branch without coordinates must not produce a map location',
);

// Restore the disposable fixture so later portal assertions retain their original custody data.
$restoreLocation = $pdo->prepare(
    'UPDATE ticket_devices SET physical_location_id = ?, custody_state = ? WHERE ticket_device_id = ?',
);
$restoreLocation->execute([
    $originalLocationState['physical_location_id'],
    $originalLocationState['custody_state'],
    $fixture['device'],
]);
$pdo->prepare('UPDATE branches SET latitude = ?, longitude = ? WHERE branch_id = ?')
    ->execute([
        $originalBranchCoordinates['latitude'],
        $originalBranchCoordinates['longitude'],
        $physicalBranchId,
    ]);
$pdo->prepare('DELETE FROM storage_locations WHERE location_id = ?')->execute([$testLocationId]);

$device = consoleDevice($pdo, $tech, $fixture['device']);
consoleSave($pdo, $tech['user_id'], $fixture['device'], consoleVersion($device), [
    'action' => 'progress',
    'status' => $device['repair_status'],
    'note' => 'PRIVATE_SENTINEL_NEVER_PUBLIC',
    'public_message' => 'Your device is being assessed. <script>alert(1)</script>',
]);
$visibleEventCount = count(publicRepair($pdo, $newCode)['events']);
// A newer internal-only staff event must not enter the customer timeline.
$pdo->prepare(
    "INSERT INTO ticket_status_events
     (ticket_device_id, from_status, to_status, actor_type, actor_user_id,
      internal_note, public_summary, is_customer_visible, created_at)
     VALUES (?, ?, ?, 'USER', ?, ?, NULL, 0, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 1 MINUTE))",
)->execute([
    $fixture['device'],
    $device['repair_status'],
    $device['repair_status'],
    $tech['user_id'],
    'PRIVATE_TIMELINE_SENTINEL_NEVER_PUBLIC',
]);
$repair = publicRepair($pdo, $newCode);
$json = json_encode($repair);
checkPublic(!str_contains($json, 'PRIVATE_SENTINEL'), 'Private note leaked');
checkPublic(!str_contains($json, 'PRIVATE_TIMELINE_SENTINEL'), 'Internal-only timeline event leaked');
checkPublic(count($repair['events']) === $visibleEventCount, 'Internal-only event changed customer timeline count');
checkPublic(!str_contains($json, 'internal_note'), 'Private field returned');
checkPublic(str_contains($json, 'Your device is being assessed.'), 'Customer update missing');
$technicianUpdate = array_values(array_filter(
    $repair['events'],
    static fn(array $event): bool =>
        $event['public_summary'] === 'Your device is being assessed. <script>alert(1)</script>',
));
checkPublic(
    count($technicianUpdate) === 1,
    'Technician update was not attached to the customer timeline',
);
checkPublic(
    $repair['events'][0]['item_code'] === $repair['devices'][0]['item_code'],
    'Customer timeline update was attributed to the wrong device',
);

checkPublic(!isset($repair['devices'][0]['serial_number_snapshot']), 'Serial number leaked');
$filtered = consoleDevices($pdo, $manager, ['status' => 'DIAGNOSING']);
foreach ($filtered['page']['rows'] as $row) {
    checkPublic($row['repair_status'] === 'DIAGNOSING', 'Status filter ignored');
}
checkPublic(consoleStatusFilter(['status' => ['bad']]) === '', 'Malformed filter accepted');
$url = consolePageUrl(
    ['q' => 'Laptop', 'status' => 'DIAGNOSING', 'page' => '2'],
    'draft_page',
    2,
    'drafts',
);
checkPublic(
    str_contains($url, 'q=Laptop') &&
        str_contains($url, 'page=2') &&
        str_contains($url, 'status=DIAGNOSING') &&
        !str_contains($url, 'mode='),
    'Pagination lost state',
);
$cardsUrl = consolePageUrl(
    ['view' => 'board', 'q' => 'Laptop', 'status' => 'DIAGNOSING', 'page' => '1', 'mode' => 'cards'],
    'page',
    2,
    'work-list',
);
checkPublic(
    consoleDisplayMode(['mode' => 'cards']) === 'cards' &&
        consoleDisplayMode(['mode' => 'bogus']) === 'default' &&
        str_contains($cardsUrl, 'mode=cards') &&
        str_contains(workspaceReturnQuery($manager, 'view=board&q=Laptop&mode=cards'), 'mode=cards') &&
        !str_contains(workspaceReturnQuery($manager, 'view=board&q=Laptop'), 'mode='),
    'WP-8 card-deck mode state was not preserved cleanly in pagination and return URLs',
);
// Customer estimates are read-only and resolve to the newest revision only.
// Create fictional versions in the disposable fixture; never expose staff fields.
// Seeded demo devices may already have quote history. Append new versions instead
// of relying on a blank fixture or overwriting an existing customer decision.
$versionQuery = $pdo->prepare(
    'SELECT COALESCE(MAX(version_no), 0) FROM repair_quotes WHERE ticket_device_id=?',
);
$versionQuery->execute([$fixture['device']]);
$firstVersion = (int) $versionQuery->fetchColumn() + 1;
$pdo->prepare(
    "INSERT INTO repair_quotes
    (ticket_device_id, version_no, quote_status, labor_amount, parts_amount,
     other_amount, total_amount, prepared_by_user_id)
    VALUES (?, ?, 'DRAFT', 325.35, 0, 0, 325.35, ?)",
)->execute([$fixture['device'], $firstVersion, $manager['user_id']]);
$firstQuoteId = (int) $pdo->lastInsertId();
$pdo->prepare(
    "INSERT INTO repair_quote_items
    (quote_id, item_type, description, quantity, unit_price, line_total)
    VALUES (?, 'LABOR', 'Diagnosis and repair labor', 1, 325.35, 325.35)",
)->execute([$firstQuoteId]);
$draftView = publicRepair($pdo, $newCode);
checkPublic($draftView['devices'][0]['estimate'] === null, 'Draft estimate leaked');

$pdo->prepare(
    "UPDATE repair_quotes SET quote_status='AWAITING_CUSTOMER',
     sent_at=UTC_TIMESTAMP(), expires_at=DATE_ADD(UTC_TIMESTAMP(), INTERVAL 7 DAY)
     WHERE quote_id=?",
)->execute([$firstQuoteId]);
$pdo->prepare(
    "UPDATE ticket_devices SET repair_status='AWAITING_CUSTOMER_APPROVAL' WHERE ticket_device_id=?",
)->execute([$fixture['device']]);
$sharedView = publicRepair($pdo, $newCode);
checkPublic($sharedView['devices'][0]['estimate']['total'] === '325.35', 'Shared total absent');
checkPublic($sharedView['devices'][0]['estimate']['revision'] === $firstVersion, 'Wrong shared version');
checkPublic(
    count($sharedView['devices'][0]['estimate']['items']) === 1 &&
    $sharedView['devices'][0]['estimate']['items'][0]['description'] === 'Diagnosis and repair labor',
    'Customer estimate line item missing',
);
checkPublic(
    !isset($sharedView['devices'][0]['estimate']['items'][0]['part_id']) &&
    !isset($sharedView['devices'][0]['estimate']['items'][0]['tracks_branch_stock']),
    'Internal inventory fields leaked into the customer estimate',
);
checkPublic(!$sharedView['devices'][0]['estimate']['expired'], 'Future estimate treated as expired');
checkPublic(str_contains(publicNextStep($sharedView['devices'][0]), 'decision'), 'No response instruction');

$pdo->prepare(
    'UPDATE repair_quotes SET expires_at=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY) WHERE quote_id=?',
)->execute([$firstQuoteId]);
$expiredView = publicRepair($pdo, $newCode);
checkPublic($expiredView['devices'][0]['estimate']['expired'], 'Expired response not identified');
rejectPublic(
    fn() => publicDecideQuote($pdo, $newCode, '', (int) $fixture['device'], $firstVersion, 'APPROVED'),
);
checkPublic(str_contains(publicNextStep($expiredView['devices'][0]), 'updated estimate'),
    'Expired quote action misleading');

$pdo->prepare("UPDATE repair_quotes SET quote_status='DECLINED', decision='DECLINED', decision_source='STAFF_RECORDED', decided_at=UTC_TIMESTAMP() WHERE quote_id=?")
    ->execute([$firstQuoteId]);
$declinedView = publicRepair($pdo, $newCode);
checkPublic(str_contains(publicNextStep($declinedView['devices'][0]), 'declined'),
    'Declined estimate lacks next action');

$pdo->prepare(
    "INSERT INTO repair_quotes
    (ticket_device_id, version_no, quote_status, labor_amount, parts_amount,
     other_amount, total_amount, prepared_by_user_id)
    VALUES (?, ?, 'DRAFT', 99, 0, 0, 99, ?)",
)->execute([$fixture['device'], $firstVersion + 1, $manager['user_id']]);
$secondQuoteId = (int) $pdo->lastInsertId();
$newDraftView = publicRepair($pdo, $newCode);
checkPublic($newDraftView['devices'][0]['estimate'] === null,
    'Latest private draft should hide the obsolete estimate');
checkPublic(!str_contains(json_encode($newDraftView, JSON_THROW_ON_ERROR), '325.35'),
    'Superseded estimate amount leaked');
checkPublic(!str_contains(json_encode($newDraftView, JSON_THROW_ON_ERROR), '99.00'),
    'Latest draft price leaked');

$pdo->prepare(
    "UPDATE repair_quotes SET quote_status='AWAITING_CUSTOMER',
     sent_at=UTC_TIMESTAMP(), expires_at=DATE_ADD(UTC_TIMESTAMP(), INTERVAL 7 DAY)
     WHERE quote_id=?",
)->execute([$secondQuoteId]);
$latestView = publicRepair($pdo, $newCode);
checkPublic($latestView['devices'][0]['estimate']['total'] === '99.00',
    'Newest shared estimate missing');
checkPublic(!str_contains(json_encode($latestView, JSON_THROW_ON_ERROR), '325.35'),
    'Old shared estimate leaked when revised');
checkPublic(publicRepair($pdo, str_repeat('0', 64)) === null,
    'Unknown tracking secret obtained estimate');
checkPublic(publicRepair($pdo, $code) === null,
    'Revoked tracking secret obtained estimate');
checkPublic(!isset($latestView['devices'][0]['estimate']['prepared_by_user_id']) &&
    !isset($latestView['devices'][0]['estimate']['quote_id']),
    'Staff estimate metadata leaked');

$latestRevision = $firstVersion + 1;
rejectPublic(
    fn() => publicDecideQuote(
        $pdo, $newCode, '', (int) $fixture['device'], $firstVersion, 'APPROVED',
    ),
);
publicDecideQuote(
    $pdo,
    $newCode,
    '',
    (int) $fixture['device'],
    $latestRevision,
    'APPROVED',
    'Please proceed with the approved repair.',
);
$customerApproved = publicRepair($pdo, $newCode);
checkPublic(
    $customerApproved['devices'][0]['estimate']['status'] === 'APPROVED' &&
    $customerApproved['devices'][0]['estimate']['decision_source'] === 'CUSTOMER_PORTAL',
    'Customer portal approval was not recorded on the displayed revision',
);
checkPublic(
    publicEstimateLabel($customerApproved['devices'][0]['estimate']) === 'Approved by you',
    'Customer portal approval label is misleading',
);
checkPublic(
    $customerApproved['devices'][0]['repair_status'] === 'DIAGNOSING',
    'Approved estimate did not leave the customer-waiting stage',
);
$decisionQuery = $pdo->prepare(
    'SELECT decision, decision_source, decision_recorded_by_user_id AS recorded_by_user_id, customer_comment
     FROM repair_quotes WHERE quote_id=?',
);
$decisionQuery->execute([$secondQuoteId]);
$customerDecision = $decisionQuery->fetch();
checkPublic(
    $customerDecision['decision'] === 'APPROVED' &&
    $customerDecision['decision_source'] === 'CUSTOMER_PORTAL' &&
    $customerDecision['recorded_by_user_id'] === null &&
    $customerDecision['customer_comment'] === 'Please proceed with the approved repair.',
    'Customer approval audit details were not retained correctly',
);
$eventQuery = $pdo->prepare(
    "SELECT actor_type, public_summary FROM ticket_status_events
     WHERE ticket_device_id=? ORDER BY status_event_id DESC LIMIT 1",
);
$eventQuery->execute([$fixture['device']]);
$customerEvent = $eventQuery->fetch();
checkPublic(
    $customerEvent['actor_type'] === 'CUSTOMER' &&
    str_contains($customerEvent['public_summary'], 'You approved the estimate'),
    'Customer decision did not produce a customer-visible timeline event',
);
rejectPublic(
    fn() => publicDecideQuote(
        $pdo, $newCode, '', (int) $fixture['device'], $latestRevision, 'APPROVED',
    ),
);
checkPublic(publicNextStep(['custody_state' => 'WITH_CUSTOMER']) !== '',
    'Returned device lacks next action');

$partsWaiting = [
    'custody_state' => 'AT_LOCATION',
    'repair_status' => 'AWAITING_PARTS',
    'estimate' => null,
];
checkPublic(publicStageLabel($partsWaiting) === 'Waiting for parts',
    'Parts wait was presented as a generic assessment stage');
checkPublic(str_contains(publicNextStep($partsWaiting), 'required parts'),
    'Parts wait lacks a parts-specific customer action');

$customerDecisionWaiting = [
    'custody_state' => 'AT_LOCATION',
    'repair_status' => 'AWAITING_CUSTOMER_APPROVAL',
    'estimate' => null,
];
checkPublic(publicStageLabel($customerDecisionWaiting) === 'Waiting for customer decision',
    'Customer approval wait was not clearly labelled');
checkPublic(str_contains(publicNextStep($customerDecisionWaiting), 'Contact the branch'),
    'Customer approval wait lacks a branch contact action');

// Keep the customer wording aligned with the actual repair and checkout workflow.
$publicStageCases = [
    ['RECEIVED', 'Received', 'begin the assessment'],
    ['DIAGNOSING', 'Diagnosing', 'Diagnosis is underway'],
    ['IN_PROGRESS', 'In repair', 'Repair work is in progress'],
    ['TESTING', 'Testing', 'being tested'],
    ['READY_FOR_PICKUP', 'Ready for pickup', 'Staff must complete checkout'],
    ['COMPLETED', 'Completed', 'final handover details'],
];
foreach ($publicStageCases as [$status, $label, $nextStep]) {
    $stageDevice = [
        'custody_state' => 'AT_LOCATION',
        'repair_status' => $status,
        'estimate' => null,
    ];
    checkPublic(
        publicStageLabel($stageDevice) === $label,
        'Customer tracking label mismatch for ' . $status,
    );
    checkPublic(
        str_contains(publicNextStep($stageDevice), $nextStep),
        'Customer tracking next step mismatch for ' . $status,
    );
}
$readyForPickup = [
    'custody_state' => 'AT_LOCATION',
    'repair_status' => 'READY_FOR_PICKUP',
    'estimate' => null,
];
checkPublic(
    !str_contains(publicNextStep($readyForPickup), 'has been returned'),
    'Ready-for-pickup was incorrectly described as a completed handover',
);

// Add a second, fictional device to exercise the grouped customer portal view.
$sequenceQuery = $pdo->prepare(
    'SELECT COALESCE(MAX(child_sequence), 0) + 1 FROM ticket_devices WHERE ticket_id = ?',
);
$sequenceQuery->execute([$ticketId]);
$secondSequence = (int) $sequenceQuery->fetchColumn();
$secondItemCode = 'PORTAL-' . $ticketId . '-' . $secondSequence;
$longPublicMessage = str_repeat(
    'This fictional customer-visible update is intentionally long so the portal can be checked for readable wrapping on narrow screens. ',
    7,
) . "\nThe device remains at the service branch while staff arrange the required part.";

$insertSecondDevice = $pdo->prepare(
    "INSERT INTO ticket_devices (
        ticket_id, child_sequence, item_code, device_type_snapshot, make_snapshot,
        model_snapshot, alternative_identifiers, reported_symptoms, condition_notes,
        accessory_checklist_completed, repair_status, public_summary, custody_state
    ) VALUES (?, ?, ?, 'Laptop', 'RepairTrack Test', 'Second portal device',
        'SYNTHETIC-PORTAL-DEVICE', 'Illustrative reported symptom',
        'Synthetic condition notes', 1, 'AWAITING_PARTS', ?, 'AT_LOCATION')",
);
$insertSecondDevice->execute([$ticketId, $secondSequence, $secondItemCode, $longPublicMessage]);
$secondDeviceId = (int) $pdo->lastInsertId();
$pdo->prepare(
    "INSERT INTO repair_quotes
    (ticket_device_id, version_no, quote_status, labor_amount, parts_amount,
     other_amount, total_amount, prepared_by_user_id, sent_at, expires_at)
    VALUES (?, 1, 'AWAITING_CUSTOMER', 75, 0, 0, 75, ?, UTC_TIMESTAMP(),
        DATE_ADD(UTC_TIMESTAMP(), INTERVAL 7 DAY))",
)->execute([$secondDeviceId, $manager['user_id']]);
$pdo->prepare(
    "UPDATE ticket_devices SET repair_status='AWAITING_CUSTOMER_APPROVAL' WHERE ticket_device_id=?",
)->execute([$secondDeviceId]);
publicDecideQuote($pdo, $newCode, '', $secondDeviceId, 1, 'DECLINED', 'Please contact me before proceeding.');
$declinedPortalView = publicRepair($pdo, $newCode);
$declinedDevice = null;
foreach ($declinedPortalView['devices'] as $portalDevice) {
    if ((int) $portalDevice['ticket_device_id'] === $secondDeviceId) {
        $declinedDevice = $portalDevice;
        break;
    }
}
checkPublic(
    is_array($declinedDevice) &&
    $declinedDevice['estimate']['status'] === 'DECLINED' &&
    $declinedDevice['estimate']['decision_source'] === 'CUSTOMER_PORTAL',
    'Customer portal decline was not retained',
);
checkPublic(
    $declinedDevice['repair_status'] === 'AWAITING_CUSTOMER_APPROVAL' &&
    publicStageLabel($declinedDevice) === 'Estimate declined · branch follow-up' &&
    str_contains(publicNextStep($declinedDevice), 'does not cancel the repair'),
    'Declining an estimate incorrectly advanced the repair or showed a customer-decision wait',
);
$declineEventQuery = $pdo->prepare(
    'SELECT from_status, to_status, public_summary FROM ticket_status_events
     WHERE ticket_device_id = ? ORDER BY status_event_id DESC LIMIT 1',
);
$declineEventQuery->execute([$secondDeviceId]);
$declineEvent = $declineEventQuery->fetch();
checkPublic(
    $declineEvent['from_status'] === 'AWAITING_CUSTOMER_APPROVAL' &&
    $declineEvent['to_status'] === 'AWAITING_CUSTOMER_APPROVAL' &&
    str_contains($declineEvent['public_summary'], 'You declined the estimate'),
    'Decline was not retained as a customer-visible follow-up event',
);
$pdo->prepare(
    "UPDATE ticket_devices SET repair_status='AWAITING_PARTS' WHERE ticket_device_id=?",
)->execute([$secondDeviceId]);
$pdo->prepare(
    "INSERT INTO ticket_status_events (
        ticket_device_id, from_status, to_status, actor_type, actor_user_id,
        public_summary, is_customer_visible, created_at
    ) VALUES (?, 'RECEIVED', 'AWAITING_PARTS', 'USER', ?, ?, 1, UTC_TIMESTAMP())",
)->execute([$secondDeviceId, $tech['user_id'], $longPublicMessage]);

$historySequence = $secondSequence + 1;
$historyItemCode = 'PORTAL-HISTORY-' . $ticketId . '-' . $historySequence;
$insertHistoryDevice = $pdo->prepare(
    "INSERT INTO ticket_devices (
        ticket_id, child_sequence, item_code, device_type_snapshot, make_snapshot,
        model_snapshot, alternative_identifiers, reported_symptoms, condition_notes,
        accessory_checklist_completed, repair_status, public_summary, custody_state
    ) VALUES (?, ?, ?, 'Laptop', 'RepairTrack Test', 'Archived portal device',
        'SYNTHETIC-HISTORY-DEVICE', 'Synthetic completed repair fixture',
        'Synthetic condition notes', 1, 'CANCELLED',
        'Synthetic archived device for responsive history testing.', 'AT_LOCATION')",
);
$insertHistoryDevice->execute([$ticketId, $historySequence, $historyItemCode]);

$multiDeviceView = publicRepair($pdo, $newCode);
checkPublic(
    count($multiDeviceView['devices']) === $initialDeviceCount + 2,
    'Customer portal did not return both additional devices',
);
checkPublic(
    $multiDeviceView['devices'][$initialDeviceCount]['item_code'] === $secondItemCode,
    'Additional device is not grouped under its issued ticket',
);
$longDevice = null;
foreach ($multiDeviceView['devices'] as $portalDevice) {
    if ($portalDevice['item_code'] === $secondItemCode) {
        $longDevice = $portalDevice;
        break;
    }
}
checkPublic(
    is_array($longDevice) &&
        str_contains((string) ($longDevice['public_summary'] ?? ''), 'intentionally long'),
    'Long customer-visible device update is missing',
);
checkPublic(
    ($multiDeviceView['events'][0]['item_code'] ?? '') === $secondItemCode,
    'Newest customer-visible event is not associated with its device',
);

// Add enough fictional public events to exercise both timeline pages.
$insertHistory = $pdo->prepare(
    "INSERT INTO ticket_status_events
     (ticket_device_id, from_status, to_status, actor_type, actor_user_id,
      public_summary, is_customer_visible, created_at)
     VALUES (?, ?, ?, 'USER', ?, ?, 1, DATE_ADD('2099-01-01 00:00:00', INTERVAL ? SECOND))",
);
for ($sequence = 1; $sequence <= 11; $sequence++) {
    $insertHistory->execute([
        $fixture['device'],
        $device['repair_status'],
        $device['repair_status'],
        $tech['user_id'],
        'PAGINATION_SENTINEL_' . $sequence,
        $sequence,
    ]);
}
$firstHistoryPage = publicRepair($pdo, $newCode, '', '1')['history_page'];
$secondHistoryPage = publicRepair($pdo, $newCode, '', '2')['history_page'];
checkPublic($firstHistoryPage['pages'] >= 2, 'Customer timeline did not create a second page');
checkPublic(count($firstHistoryPage['rows']) === 10, 'Customer timeline page size is not ten');
checkPublic(count($secondHistoryPage['rows']) > 0, 'Customer timeline second page is empty');
$combinedHistory = array_merge($firstHistoryPage['rows'], $secondHistoryPage['rows']);
$paginationSentinels = array_values(array_filter(
    $combinedHistory,
    static fn(array $event): bool =>
        str_starts_with((string) $event['public_summary'], 'PAGINATION_SENTINEL_'),
));
$sentinelNumbers = array_map(
    static fn(array $event): int => (int) substr((string) $event['public_summary'], strlen('PAGINATION_SENTINEL_')),
    $paginationSentinels,
);
$sortedSentinelNumbers = $sentinelNumbers;
rsort($sortedSentinelNumbers);
checkPublic(
    $sentinelNumbers === $sortedSentinelNumbers && count($sentinelNumbers) > 0,
    'Customer timeline pagination sentinels are not consistently newest-first: ' .
        implode(', ', array_column($paginationSentinels, 'public_summary')),
);
$historyIds = array_column($combinedHistory, 'status_event_id');
checkPublic(
    count($historyIds) === count(array_unique($historyIds)),
    'Customer timeline pages contain duplicate events',
);
for ($index = 1; $index < count($combinedHistory); $index++) {
    $previous = $combinedHistory[$index - 1];
    $current = $combinedHistory[$index];
    checkPublic(
        $previous['created_at'] > $current['created_at'] ||
            ($previous['created_at'] === $current['created_at'] &&
                (int) $previous['status_event_id'] > (int) $current['status_event_id']),
        'Customer timeline is not consistently newest-first across pages',
    );
}

// Prepare a synthetic, explicitly labelled branch location for the public browser test.
// This database is disposable; the browser test verifies the no-API-key fallback and directions link.
$mapBranchQuery = $pdo->prepare('SELECT accountable_branch_id FROM repair_tickets WHERE ticket_id = ?');
$mapBranchQuery->execute([$ticketId]);
$mapBranchId = (int) $mapBranchQuery->fetchColumn();
$mapLocationCode = 'PUBLIC-BROWSER-MAP-' . (int) $fixture['device'];
$pdo->prepare(
    "INSERT INTO storage_locations (branch_id, location_code, location_name, location_type)
     VALUES (?, ?, 'Synthetic public browser map location', 'BRANCH_BIN')",
)->execute([$mapBranchId, $mapLocationCode]);
$mapLocationId = (int) $pdo->lastInsertId();
$pdo->prepare('UPDATE branches SET latitude = 10.0000000, longitude = 124.0000000 WHERE branch_id = ?')
    ->execute([$mapBranchId]);
$pdo->prepare(
    "UPDATE ticket_devices SET physical_location_id = ?, custody_state = 'AT_LOCATION'
     WHERE ticket_device_id = ?",
)->execute([$mapLocationId, $fixture['device']]);

// Create a separate pending estimate for the real browser decision dialogue.
$decisionSequenceQuery = $pdo->prepare(
    'SELECT COALESCE(MAX(child_sequence), 0) + 1 FROM ticket_devices WHERE ticket_id = ?',
);
$decisionSequenceQuery->execute([$ticketId]);
$decisionSequence = (int) $decisionSequenceQuery->fetchColumn();
$decisionItemCode = 'PORTAL-DECISION-' . $ticketId . '-' . $decisionSequence;
$pdo->prepare(
    "INSERT INTO ticket_devices (
        ticket_id, child_sequence, item_code, device_type_snapshot, make_snapshot,
        model_snapshot, alternative_identifiers, reported_symptoms, condition_notes,
        accessory_checklist_completed, repair_status, custody_state
    ) VALUES (?, ?, ?, 'Laptop', 'RepairTrack Test', 'Estimate decision browser device',
        'SYNTHETIC-PORTAL-DECISION', 'Synthetic browser estimate decision',
        'Synthetic condition notes', 1, 'AWAITING_CUSTOMER_APPROVAL', 'AT_LOCATION')",
)->execute([$ticketId, $decisionSequence, $decisionItemCode]);
$decisionDeviceId = (int) $pdo->lastInsertId();
$pdo->prepare(
    "INSERT INTO repair_quotes
    (ticket_device_id, version_no, quote_status, labor_amount, parts_amount,
     other_amount, total_amount, prepared_by_user_id, sent_at, expires_at)
    VALUES (?, 1, 'AWAITING_CUSTOMER', 250, 125, 0, 375, ?, UTC_TIMESTAMP(),
        DATE_ADD(UTC_TIMESTAMP(), INTERVAL 7 DAY))",
)->execute([$decisionDeviceId, $manager['user_id']]);
$decisionQuoteId = (int) $pdo->lastInsertId();
$pdo->prepare(
    "INSERT INTO repair_quote_items
    (quote_id, item_type, description, quantity, unit_price, line_total)
    VALUES (?, 'LABOR', 'Synthetic browser diagnostic labor', 1, 250, 250),
           (?, 'PART', 'Synthetic replacement component', 1, 125, 125)",
)->execute([$decisionQuoteId, $decisionQuoteId]);

$phoneQuery = $pdo->prepare(
    "SELECT cc.normalized_value FROM customer_contacts cc
     JOIN repair_tickets rt ON rt.customer_id = cc.customer_id
     WHERE rt.ticket_id = ? AND cc.contact_type = 'PHONE'
     ORDER BY cc.is_primary DESC, cc.contact_id DESC LIMIT 1",
);
$phoneQuery->execute([$ticketId]);
$portalPin = substr(preg_replace('/[^0-9]/', '', (string) $phoneQuery->fetchColumn()), -4);
$trackingHashQuery = $pdo->prepare(
    'SELECT tracking_token_hash FROM repair_tickets WHERE ticket_id = ?',
);
$trackingHashQuery->execute([$ticketId]);
$shortCode = replaceTrackingCode(
    $pdo, $manager['user_id'], $ticketId, (string) $trackingHashQuery->fetchColumn(), true,
);
checkPublic(publicRepair($pdo, $shortCode, $portalPin) !== null,
    'Short-code portal access failed with the recorded phone suffix');
checkPublic(publicRepair($pdo, $shortCode, '0000') === null,
    'Incorrect PIN opened customer tracking');
rejectPublic(
    fn() => publicDecideQuote(
        $pdo, $shortCode, '0000', $decisionDeviceId, 1, 'APPROVED',
    ),
);
rejectPublic(
    fn() => publicDecideQuote(
        $pdo, $shortCode, $portalPin, (int) $fixture['outside'], 1, 'APPROVED',
    ),
);
$pendingDecisionQuery = $pdo->prepare(
    'SELECT quote_status FROM repair_quotes WHERE quote_id = ?',
);
$pendingDecisionQuery->execute([$decisionQuoteId]);
checkPublic($pendingDecisionQuery->fetchColumn() === 'AWAITING_CUSTOMER',
    'Rejected portal decision changed the estimate');

// Keep the approved short-code/PIN flow and prove inactive-branch denial at the service boundary.
// An inactive accountable branch must deny both public reads and quote writes.
// Assert the rejected decision leaves quote, decision and audit records unchanged.
$branchStateQuery = $pdo->prepare('SELECT is_active FROM branches WHERE branch_id = ?');
$branchStateQuery->execute([$mapBranchId]);
$originalBranchActive = (int) $branchStateQuery->fetchColumn();
$decisionCountQuery = $pdo->prepare('SELECT COUNT(*) FROM repair_quotes WHERE quote_id = ? AND decision IS NOT NULL');
$decisionCountQuery->execute([$decisionQuoteId]);
$decisionCountBeforeInactive = (int) $decisionCountQuery->fetchColumn();
$quoteAuditCountQuery = $pdo->prepare(
    "SELECT COUNT(*) FROM audit_events WHERE entity_type = 'repair_quote'
     AND entity_id = ? AND action IN ('QUOTE_CUSTOMER_APPROVED', 'QUOTE_CUSTOMER_DECLINED')",
);
$quoteAuditCountQuery->execute([$decisionQuoteId]);
$auditCountBeforeInactive = (int) $quoteAuditCountQuery->fetchColumn();
$pdo->prepare('UPDATE branches SET is_active = 0 WHERE branch_id = ?')->execute([$mapBranchId]);
checkPublic(publicRepair($pdo, $shortCode, $portalPin) === null,
    'Inactive accountable branch still exposes customer tracking');
rejectPublic(
    fn() => publicDecideQuote(
        $pdo, $shortCode, $portalPin, $decisionDeviceId, 1, 'APPROVED',
    ),
);
$pendingDecisionQuery->execute([$decisionQuoteId]);
checkPublic($pendingDecisionQuery->fetchColumn() === 'AWAITING_CUSTOMER',
    'Inactive-branch quote decision changed the estimate');
$decisionCountQuery->execute([$decisionQuoteId]);
checkPublic((int) $decisionCountQuery->fetchColumn() === $decisionCountBeforeInactive,
    'Inactive-branch quote decision created a decision record');
$quoteAuditCountQuery->execute([$decisionQuoteId]);
checkPublic((int) $quoteAuditCountQuery->fetchColumn() === $auditCountBeforeInactive,
    'Inactive-branch quote decision emitted an audit event');
$pdo->prepare('UPDATE branches SET is_active = ? WHERE branch_id = ?')
    ->execute([$originalBranchActive, $mapBranchId]);

$historyView = consoleDevices($pdo, $manager, ['view' => 'history', 'q' => $historyItemCode]);
checkPublic(
    $historyView['page']['total'] === 1 &&
        $historyView['page']['rows'][0]['item_code'] === $historyItemCode,
    'Synthetic cancelled device is missing from scoped repair history',
);

file_put_contents(
    __DIR__ . '/public-fixture.json',
    json_encode([
        'ticket' => $ticketId,
        'code' => $shortCode,
        'pin' => $portalPin,
        'decision_item_code' => $decisionItemCode,
        'decision_revision' => 1,
        'second_item_code' => $secondItemCode,
        'second_device_number' => $initialDeviceCount + 1,
        'history_item_code' => $historyItemCode,
        'device_count' => count($multiDeviceView['devices']) + 1, // Include the browser-only decision device seeded above.
    ]),
);
$pdo->prepare("UPDATE users SET role='MANAGER' WHERE user_id=?")->execute([$manager['user_id']]);
echo "PASS: public privacy, canonical Branch Manager tracking access, revocation, estimate boundaries, multi-device grouping, long updates, role/branch boundaries and pagination.\n";
