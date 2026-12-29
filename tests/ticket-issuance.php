<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/intake/issuance.php';
$pdo = getPDO();
if (
    !str_starts_with((string) $pdo->query('SELECT DATABASE()')->fetchColumn(), 'repairtrack_test_')
) {
    throw new RuntimeException('Use a disposable repairtrack_test_ database.');
}
function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}
function mustReject(callable $action, string $message): void
{
    try {
        $action();
    } catch (Throwable $error) {
        return;
    }
    throw new RuntimeException($message);
}
function newIssueDraft(PDO $pdo, string $serial, array $extra = [], int $customerId = 1): int
{
    global $issuerId;
    $values = array_replace(intakeDefaults(intakeBranches($pdo, $issuerId)), [
        'customer_id' => (string) $customerId,
        'device_type' => 'Laptop',
        'make' => 'Demo',
        'model' => 'Test',
        'serial_number' => $serial,
        'reported_symptoms' => 'No power',
        'condition_notes' => 'No visible damage',
    ]);
    $values['extra_devices'] = $extra;
    return intakeSaveDraft($pdo, $values, $issuerId);
}
function testEvidence(): array
{
    $files = [];
    foreach (['photo', 'signed_form'] as $kind) {
        $name = bin2hex(random_bytes(24)) . '.png';
        file_put_contents(
            intakeEvidencePath($name),
            base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a5FoAAAAASUVORK5CYII=',
            ),
        );
        $files[$kind] = ['name' => $name] + intakeInspectImage(intakeEvidencePath($name));
    }
    return $files;
}
$issuerBranch = (int) $pdo->query('SELECT MIN(branch_id) FROM branches WHERE is_active = 1')->fetchColumn();
$pdo->prepare("INSERT INTO users (full_name,email,password_hash,role) VALUES ('Canonical Issuer',?,?, 'FRONT_DESK')")
    ->execute(['canonical.issuer@example.test', password_hash('CanonicalIssuer2026!', PASSWORD_DEFAULT)]);
$issuerId = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO user_branch_assignments (user_id,branch_id,is_default) VALUES (?,?,1)')
    ->execute([$issuerId, $issuerBranch]);
$id = newIssueDraft($pdo, 'ISSUE-TEST-001');
$draft = intakeIssueDraft($pdo, $id, $issuerId);
$version = intakeDraftVersion($draft);
$locations = intakeLocations($pdo, (int) $draft['intake_branch_id']);
$values = intakeIssueValues([
    'location_id' => (string) $locations[0]['location_id'],
    'terms_version' => 'TEST-ONLY-v1',
    'signer_name' => 'Demo Customer Signer',
    'checklist_confirmed' => '1',
    'signature_confirmed' => '1',
    'duplicate_confirmed' => '1',
    'charger' => '1',
]);
$evidence = testEvidence();
expect(intakeValidateIssue($pdo, $draft, $values, $issuerId) === [], 'Valid issuance checks');
foreach (
    [
        'location_id' => '9999',
        'signature_confirmed' => '',
        'checklist_confirmed' => '',
        'duplicate_confirmed' => '',
        'terms_version' => '',
        'signer_name' => '',
    ]
    as $key => $bad
) {
    mustReject(
        fn() => intakeIssueTicket(
            $pdo,
            $id,
            1,
            $version,
            array_replace($values, [$key => $bad]),
            $evidence,
        ),
        'Invalid ' . $key . ' accepted',
    );
}
mustReject(
    fn() => intakeIssueTicket($pdo, $id, 4, $version, $values, $evidence),
    'Non-intake role accepted',
);
mustReject(
    fn() => intakeIssueTicket($pdo, $id, $issuerId, 'stale', $values, $evidence),
    'Stale review accepted',
);
mustReject(
    fn() => intakeIssueTicket($pdo, $id, $issuerId, $version, $values, []),
    'Missing evidence accepted',
);
mustReject(fn() => intakeEvidencePath('../config.php'), 'Traversal accepted');
mustReject(fn() => intakeEvidencePath(str_repeat('a', 48) . ".png\n"), 'Trailing newline in evidence filename accepted');
$fake = intakePrivateDirectory() . '/fake.png';
file_put_contents($fake, '<?php echo "not an image";');
mustReject(fn() => intakeInspectImage($fake), 'Renamed PHP accepted');
unlink($fake);
// A late audit failure must undo all earlier ticket/device/evidence inserts.
$pdo->exec(
    "CREATE TRIGGER test_reject_issue BEFORE INSERT ON audit_events FOR EACH ROW BEGIN IF NEW.action = 'TICKET_ISSUED' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Injected failure'; END IF; END",
);
try {
    mustReject(
        fn() => intakeIssueTicket($pdo, $id, $issuerId, $version, $values, $evidence),
        'Injected failure accepted',
    );
} finally {
    $pdo->exec('DROP TRIGGER test_reject_issue');
}
expect(intakeDraftVersion(intakeIssueDraft($pdo, $id, $issuerId)) === $version, 'Ticket/device rollback');
foreach (
    [
        'ticket_accessory_items',
        'ticket_device_photos',
        'ticket_device_acknowledgments',
        'ticket_status_events',
    ]
    as $table
) {
    $query = $pdo->prepare('SELECT COUNT(*) FROM ' . $table . ' WHERE ticket_device_id = ?');
    $query->execute([$draft['ticket_device_id']]);
    expect((int) $query->fetchColumn() === 0, 'Child records rolled back: ' . $table);
}
$code = intakeIssueTicket($pdo, $id, $issuerId, $version, $values, $evidence);
expect((bool) preg_match('/^RT-[A-F0-9]{12}$/', $code), 'Ticket reference created');
$ackQuery = $pdo->prepare('SELECT customer_name_at_signing, signature_path, accepted FROM ticket_device_acknowledgments WHERE ticket_device_id = ?');
$ackQuery->execute([$draft['ticket_device_id']]);
$acknowledgment = $ackQuery->fetch();
expect($acknowledgment['customer_name_at_signing'] === 'Demo Customer Signer' && $acknowledgment['signature_path'] === $evidence['signed_form']['name'] && (int) $acknowledgment['accepted'] === 1, 'Named customer acknowledgement and private signature evidence recorded');
$query = $pdo->prepare(
    'SELECT record_stage, accountable_branch_id, tracking_token_hash FROM repair_tickets WHERE ticket_id = ?',
);
$query->execute([$id]);
$issued = $query->fetch();
expect(
    $issued['record_stage'] === 'ISSUED' && strlen($issued['tracking_token_hash']) === 64,
    'Ticket issued with opaque hash',
);
$query = $pdo->prepare(
    'SELECT repair_status, item_code, custody_state, customer_device_id FROM ticket_devices WHERE ticket_id = ?',
);
$query->execute([$id]);
$device = $query->fetch();
expect(
    $device['repair_status'] === 'RECEIVED' &&
        $device['item_code'] === $code . '-01' &&
        $device['custody_state'] === 'AT_LOCATION' &&
        (int) $device['customer_device_id'] > 0,
    'Device received at location and linked to customer_devices registry',
);
$knownDevices = intakeCustomerKnownDevices($pdo, 1);
expect(
    in_array((int) $device['customer_device_id'], array_map(static fn(array $r): int => (int) $r['customer_device_id'], $knownDevices), true),
    'Customer known devices includes newly issued device',
);
// Verify repeat serial for the same customer reuses customer_device_id without creating a duplicate row.
$reusedCustomerDeviceId = intakeResolveCustomerDevice($pdo, 1, [
    'device_type' => 'Laptop',
    'make' => 'Demo',
    'model' => 'Test',
    'serial_number' => '  issue-test-001  ',
]);
expect(
    $reusedCustomerDeviceId === (int) $device['customer_device_id'],
    'Same customer + normalized serial reuses customer_device_id',
);
// Serial-less devices must never auto-merge with prior devices.
$noSerialDeviceId = intakeResolveCustomerDevice($pdo, 1, [
    'device_type' => 'Laptop',
    'make' => 'Demo',
    'model' => 'Test',
    'serial_number' => '',
]);
expect(
    $noSerialDeviceId !== (int) $device['customer_device_id'],
    'Serial-less device is registered separately without weak auto-merge',
);
// Verify intake_terms_versions linkage helper matches active seeded version.
$activeTerms = intakeActiveTermsVersion($pdo);
expect(
    $activeTerms !== null && intakeFindTermsVersionId($pdo, (string) $activeTerms['version_code']) === (int) $activeTerms['terms_version_id'],
    'Active intake terms snapshot resolves cleanly',
);
$query = $pdo->prepare("SELECT COUNT(*) FROM ticket_events WHERE ticket_id = ? AND event_category = 'INTAKE_GATE'");
$query->execute([$id]);
expect((int) $query->fetchColumn() === 9, 'Nine gate records');
mustReject(
    fn() => intakeIssueTicket($pdo, $id, $issuerId, $version, $values, $evidence),
    'Repeat issue accepted',
);
$duplicateId = newIssueDraft($pdo, 'issue test 001');
$duplicate = intakeIssueDraft($pdo, $duplicateId, $issuerId);
mustReject(
    fn() => intakeIssueTicket(
        $pdo,
        $duplicateId,
        1,
        intakeDraftVersion($duplicate),
        $values,
        $evidence,
    ),
    'Normalized same-day duplicate accepted',
);
$noSerialId = newIssueDraft($pdo, '');
$noSerial = intakeIssueDraft($pdo, $noSerialId, $issuerId);
expect(
    intakeValidateIssue($pdo, $noSerial, $values, $issuerId) !== [],
    'Missing alternate identity rejected',
);
// The second device must pass its own evidence gates before either device is issued.
$multiId = newIssueDraft($pdo, 'MULTI-INTAKE-01', [intakeDeviceFields([
    'device_type' => 'Laptop', 'make' => 'Demo', 'model' => 'Second',
    'serial_number' => 'MULTI-INTAKE-02', 'reported_symptoms' => 'No display',
    'condition_notes' => 'Case scratched',
])]);
$multiDraft = intakeIssueDraft($pdo, $multiId, $issuerId);
expect(count($multiDraft['devices']) === 2, 'Draft retains both devices');
$multiVersion = intakeDraftVersion($multiDraft);
$multiValues = $values + ['extra_devices' => [$values]];
$multiEvidence = testEvidence();
mustReject(fn() => intakeVerifyEvidence($multiEvidence, 2), 'Direct evidence check accepted missing photo_2');
mustReject(fn() => intakeIssueTicket($pdo, $multiId, $issuerId, $multiVersion, $multiValues, $multiEvidence),
    'Issuance accepted without the second photo');
expect(intakeDraftVersion(intakeIssueDraft($pdo, $multiId, $issuerId)) === $multiVersion,
    'Missing second photo must roll back the entire ticket');
$extraEvidence = testEvidence();
$multiEvidence['photo_2'] = $extraEvidence['photo'];
$tamperedMulti = $multiEvidence;
$tamperedMulti['photo_2'] = array_replace($extraEvidence['photo'], ['hash' => str_repeat('0', 64)]);
mustReject(fn() => intakeVerifyEvidence($tamperedMulti), 'Tampered photo_2 hash accepted by default evidence check');
mustReject(fn() => intakeVerifyEvidence($tamperedMulti, 2), 'Tampered photo_2 hash accepted by multi-device evidence check');
intakeDiscardEvidence(['unused' => $extraEvidence['signed_form']]);
$multiCode = intakeIssueTicket($pdo, $multiId, $issuerId, $multiVersion, $multiValues, $multiEvidence);
$items = $pdo->prepare('SELECT item_code FROM ticket_devices WHERE ticket_id = ? ORDER BY child_sequence');
$items->execute([$multiId]);
expect($items->fetchAll(PDO::FETCH_COLUMN) === [$multiCode . '-01', $multiCode . '-02'],
    'Issued devices should have distinct item codes');
$multiAckQuery = $pdo->prepare('SELECT a.customer_name_at_signing, a.signature_path FROM ticket_device_acknowledgments a JOIN ticket_devices d ON d.ticket_device_id = a.ticket_device_id WHERE d.ticket_id = ? ORDER BY d.child_sequence');
$multiAckQuery->execute([$multiId]);
$multiAcks = $multiAckQuery->fetchAll();
expect(count($multiAcks) === 2 && array_column($multiAcks, 'customer_name_at_signing') === ['Demo Customer Signer', 'Demo Customer Signer'], 'Named signer must be recorded for every device in a multi-device ticket');
expect($multiAcks[0]['signature_path'] === $multiAcks[1]['signature_path'], 'One signed intake evidence record must be linked to every device covered by the form');

// WP-9: Verify stored evidence checksum inspection, authorized registry scoping, and orphan audit.
require_once __DIR__ . '/../app/console/workspace.php';
$storedPhoto = intakeEvidenceInspectStored(
    $multiEvidence['photo_2']['name'],
    $multiEvidence['photo_2']['hash'],
    (int) $multiEvidence['photo_2']['bytes'],
    $multiEvidence['photo_2']['mime'],
);
expect(
    $storedPhoto !== null && $storedPhoto['checksum_verified'] === true,
    'Valid stored condition photo failed checksum verification',
);
expect(
    intakeEvidenceInspectStored(
        $multiEvidence['photo_2']['name'],
        str_repeat('0', 64),
        (int) $multiEvidence['photo_2']['bytes'],
        $multiEvidence['photo_2']['mime'],
    ) === null,
    'Tampered SHA-256 hash was accepted by intakeEvidenceInspectStored',
);
$issuerUser = ['user_id' => $issuerId, 'role' => 'FRONT_DESK'];
$frontDeskRegistry = consoleEvidenceRegistry($pdo, $issuerUser, ['q' => $multiCode]);
expect(
    $frontDeskRegistry['total'] === 3 &&
        count($frontDeskRegistry['rows']) === 3 &&
        !isset($frontDeskRegistry['allowed_categories']['STOCK_EVIDENCE']),
    'Front Desk evidence registry should list 2 photos + 1 signed form and omit stock evidence',
);
foreach ($frontDeskRegistry['rows'] as $regRow) {
    expect(
        $regRow['file_verified'] === true &&
            str_contains((string) $regRow['download_url'], 'download=1') &&
            $regRow['evidence_category'] !== 'STOCK_EVIDENCE',
        'Front Desk evidence row missing verified state or safe download URL',
    );
}
$frontDeskStockFilter = consoleEvidenceRegistry($pdo, $issuerUser, ['category' => 'STOCK_EVIDENCE']);
expect($frontDeskStockFilter['total'] === 0, 'Front Desk must not list stock evidence via category filter');
$techUser = ['user_id' => 4, 'role' => 'TECHNICIAN'];
expect(consoleView($techUser, ['view' => 'evidence']) !== 'evidence', 'Technician must not access evidence view');
mustReject(fn() => consoleEvidenceRegistry($pdo, $techUser, []), 'Technician evidence registry access accepted');

// Save a fresh draft with a fictional phone number for the public tracking browser test.
$pdo->prepare('INSERT INTO customers (full_name, normalized_name) VALUES (?, ?)')->execute([
    'Browser Journey Customer', 'browser journey customer',
]);
$browserCustomerId = (int) $pdo->lastInsertId();
$pdo->prepare("INSERT INTO customer_contacts
    (customer_id, contact_type, contact_value, normalized_value, is_primary, preferred_for_notifications)
    VALUES (?, 'PHONE', '09171234567', '09171234567', 1, 0)")->execute([$browserCustomerId]);
$browserId = newIssueDraft($pdo, 'BROWSER-ISSUE-001', [], $browserCustomerId);
file_put_contents(__DIR__ . '/browser-issue-id.txt', (string) $browserId);
if (getenv('INTAKE_PUBLIC_FIXTURE')) {
    file_put_contents(getenv('INTAKE_PUBLIC_FIXTURE'), json_encode([
        'id' => $browserId,
        'pin' => '4567',
    ], JSON_THROW_ON_ERROR));
}
echo "PASS: issue gates, evidence checks, stale/access rejection, complete rollback, issuance, repeat and duplicate protection.\n";

// A separate administrator can sign in but must not access this branch's evidence.
$otherEmail = 'other-branch-admin@example.test';
$pdo->prepare(
    "INSERT INTO users (full_name, email, password_hash, role) VALUES ('Other Branch Admin', ?, ?, 'ADMIN')",
)->execute([$otherEmail, password_hash('DemoRepair2026!', PASSWORD_DEFAULT)]);
$otherId = (int) $pdo->lastInsertId();
$pdo->prepare(
    'INSERT INTO user_branch_assignments (user_id, branch_id, is_default) SELECT ?, branch_id, 0 FROM branches WHERE branch_id <> ? LIMIT 1',
)->execute([$otherId, $draft['intake_branch_id']]);
$otherManagerRegistry = consoleEvidenceRegistry(
    $pdo,
    ['user_id' => $otherId, 'role' => 'BRANCH_MANAGER'],
    ['q' => $multiCode],
);
expect(
    $otherManagerRegistry['total'] === 0,
    'Unassigned branch manager must not see foreign ticket evidence in registry',
);

// Only the disposable browser job requests this two-device receipt fixture.
if (getenv('INTAKE_RECEIPT_FIXTURE')) {
    file_put_contents(getenv('INTAKE_RECEIPT_FIXTURE'), json_encode([
        'id' => $multiId,
        'code' => $multiCode,
        'secondPhoto' => intakeEvidencePath($multiEvidence['photo_2']['name']),
        'signedForm' => intakeEvidencePath($multiEvidence['signed_form']['name']),
    ], JSON_THROW_ON_ERROR));
}
