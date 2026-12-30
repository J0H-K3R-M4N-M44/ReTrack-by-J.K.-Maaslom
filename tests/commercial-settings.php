<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/settings/repository.php';
require_once __DIR__ . '/../app/intake/issuance.php';
require_once __DIR__ . '/../app/intake/repository.php';
require_once __DIR__ . '/../app/quotes/repository.php';

$pdo = getPDO();
$database = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
if (preg_match('/^repairtrack_test_[a-z0-9_]+$/', $database) !== 1) {
    throw new RuntimeException('Commercial settings test requires a disposable repairtrack_test_* database.');
}

function csAssert(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function csExpectRefusal(callable $fn, string $expectedSubstring): void
{
    try {
        $fn();
    } catch (DomainException $error) {
        if (!str_contains(strtolower($error->getMessage()), strtolower($expectedSubstring))) {
            throw new RuntimeException(
                'Expected refusal containing "' . $expectedSubstring . '", got: ' . $error->getMessage(),
            );
        }
        return;
    }
    throw new RuntimeException('Expected DomainException containing "' . $expectedSubstring . '", but succeeded.');
}

$run = 'CS-' . bin2hex(random_bytes(4));
$makeUser = static function (string $role, int $active = 1) use ($pdo, $run): int {
    $email = strtolower($run . '-' . $role . '-' . bin2hex(random_bytes(2))) . '@example.test';
    $stmt = $pdo->prepare(
        'INSERT INTO users (full_name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, ?)',
    );
    $stmt->execute(['Settings ' . $role, $email, 'unused', $role, $active]);
    return (int) $pdo->lastInsertId();
};

$superAdmin = $makeUser('SUPER_ADMIN', 1);
$inactiveAdmin = $makeUser('SUPER_ADMIN', 0);
$branchManager = $makeUser('BRANCH_MANAGER', 1);
$frontDesk = $makeUser('FRONT_DESK', 1);
$technician = $makeUser('TECHNICIAN', 1);
$courier = $makeUser('COURIER', 1);
$viewer = $makeUser('VIEWER', 1);

$validSettings = [
    'shop_name' => 'Apex Commercial Repair',
    'shop_tagline' => 'Fast micro-soldering & diagnostics',
    'support_email' => 'desk@apexrepair.example.test',
    'support_phone' => '+63 917 555 0199',
    'currency_code' => 'PHP',
    'display_timezone' => 'Asia/Manila',
    'quote_expiry_days' => '14',
    'receipt_footer' => 'Unclaimed devices after 60 days incur storage review.',
];

// 1. Strict role/capability enforcement on all commercial mutations.
foreach ([$inactiveAdmin, $branchManager, $frontDesk, $technician, $courier, $viewer] as $deniedActor) {
    csExpectRefusal(
        fn() => shopSettingsSave($pdo, $deniedActor, $validSettings),
        'Super Admin',
    );
    csExpectRefusal(
        fn() => termsPublish($pdo, $deniedActor, [
            'version_code' => $run . '-DENIED',
            'title' => 'Denied terms',
            'body_text' => str_repeat('Terms text ', 6),
        ]),
        'Super Admin',
    );
    csExpectRefusal(
        fn() => deviceCatalogAdd($pdo, $deniedActor, [
            'device_type' => 'Laptop',
            'make' => 'DeniedBrand',
            'model' => 'DeniedModel',
        ]),
        'Super Admin',
    );
}

// 2. Shop settings validation, persistence, audit event, and quote expiry wiring.
csExpectRefusal(fn() => shopSettingsSave($pdo, $superAdmin, ['shop_name' => 'A'] + $validSettings), 'display name');
csExpectRefusal(fn() => shopSettingsSave($pdo, $superAdmin, ['currency_code' => 'ZZZ'] + $validSettings), 'currency');
csExpectRefusal(fn() => shopSettingsSave($pdo, $superAdmin, ['display_timezone' => 'Mars/Olympus'] + $validSettings), 'timezone');
csExpectRefusal(fn() => shopSettingsSave($pdo, $superAdmin, ['quote_expiry_days' => '0'] + $validSettings), 'between 1 and 90');
csExpectRefusal(fn() => shopSettingsSave($pdo, $superAdmin, ['quote_expiry_days' => '91'] + $validSettings), 'between 1 and 90');
csExpectRefusal(fn() => shopSettingsSave($pdo, $superAdmin, ['support_email' => 'not-an-email'] + $validSettings), 'support email');

$savedSettings = shopSettingsSave($pdo, $superAdmin, $validSettings);
csAssert($savedSettings['shop_name'] === 'Apex Commercial Repair', 'Shop name was not saved.');
csAssert(shopSettingValue($pdo, 'receipt_footer') === $validSettings['receipt_footer'], 'Receipt footer did not round-trip.');
csAssert(shopQuoteExpiryDays($pdo) === 14, 'Configured quote_expiry_days (14) was not returned.');

$settingsAudit = (int) $pdo->query(
    "SELECT COUNT(*) FROM audit_events WHERE entity_type = 'shop_settings' AND action = 'SHOP_SETTINGS_UPDATED' AND actor_user_id = " . $superAdmin,
)->fetchColumn();
csAssert($settingsAudit >= 1, 'Updating shop settings did not record an audit event.');

// Verify quoteSave(..., 'share') respects shop_settings.quote_expiry_days = 14.
$branchId = (int) $pdo->query('SELECT branch_id FROM branches WHERE is_active = 1 ORDER BY branch_id LIMIT 1')->fetchColumn();
csAssert($branchId > 0, 'Expected at least one active branch.');
$pdo->prepare('INSERT IGNORE INTO user_branch_assignments (user_id, branch_id, is_default) VALUES (?, ?, 1)')
    ->execute([$branchManager, $branchId]);
$pdo->prepare('INSERT INTO customers (full_name, normalized_name) VALUES (?, ?)')
    ->execute(['Settings Quote Customer ' . $run, strtolower('Settings Quote Customer ' . $run)]);
$customerId = (int) $pdo->lastInsertId();
$pdo->prepare(
    "INSERT INTO repair_tickets
        (ticket_code, record_stage, case_state, customer_id, intake_branch_id, accountable_branch_id,
         accepted_by_user_id, arrival_method, intake_date, issued_at, terms_accepted, terms_signature_path, terms_signed_at)
     VALUES (?, 'ISSUED', 'OPEN', ?, ?, ?, ?, 'WALK_IN', UTC_DATE(), UTC_TIMESTAMP(), 1, 'fixture', UTC_TIMESTAMP())",
)->execute([$run . '-Q', $customerId, $branchId, $branchId, $branchManager]);
$ticketId = (int) $pdo->lastInsertId();
$pdo->prepare(
    "INSERT INTO ticket_devices
        (ticket_id, child_sequence, item_code, device_type_snapshot, make_snapshot, model_snapshot,
         serial_number_snapshot, reported_symptoms, condition_notes, accessory_checklist_completed, repair_status, custody_state)
     VALUES (?, 1, ?, 'Laptop', 'ApexMake', 'ApexModel', ?, 'No boot', 'Clean', 1, 'DIAGNOSING', 'AT_LOCATION')",
)->execute([$ticketId, $run . '-Q-01', $run . '-SN-Q1']);
$deviceId = (int) $pdo->lastInsertId();

quoteSave($pdo, $branchManager, $deviceId, quoteVersion(quoteLatest($pdo, $deviceId)), 'draft', [
    'labor_amount' => '500.00',
    'labor_description' => 'Board diagnostic',
]);
quoteSave($pdo, $branchManager, $deviceId, quoteVersion(quoteLatest($pdo, $deviceId)), 'share', [
    'confirm' => '1',
]);
$sharedQuote = quoteLatest($pdo, $deviceId);
$diffDays = (int) $pdo->query(
    'SELECT TIMESTAMPDIFF(DAY, sent_at, expires_at) FROM repair_quotes WHERE quote_id = ' . (int) $sharedQuote['quote_id'],
)->fetchColumn();
csAssert($diffDays === 14, 'Shared quote did not apply configured 14-day expiry window; got ' . $diffDays);

// 3. Immutable intake terms publishing, duplicate prevention, SHA-256, and activation switch.
$v1Body = "All repairs require diagnostic sign-off before component replacement.\nUnclaimed devices held for 45 days.";
$v1Code = $run . '-T1';
$v1Id = termsPublish($pdo, $superAdmin, [
    'version_code' => $v1Code,
    'title' => 'Commercial Terms v1',
    'body_text' => $v1Body,
    'make_active' => '1',
]);
csExpectRefusal(
    fn() => termsPublish($pdo, $superAdmin, [
        'version_code' => $v1Code,
        'title' => 'Duplicate Terms',
        'body_text' => $v1Body . ' updated',
        'make_active' => '1',
    ]),
    'already exists',
);
$activeNow = intakeActiveTermsVersion($pdo);
csAssert($activeNow !== null && $activeNow['version_code'] === $v1Code, 'Newly published active terms not returned by intakeActiveTermsVersion().');
csAssert($activeNow['body_sha256'] === hash('sha256', $v1Body), 'Stored terms SHA-256 did not match normalized body text.');

$v2Body = "Revised 2026 terms covering water-damage liability and 60-day pickup window.";
$v2Code = $run . '-T2';
$v2Id = termsPublish($pdo, $superAdmin, [
    'version_code' => $v2Code,
    'title' => 'Commercial Terms v2',
    'body_text' => $v2Body,
    'make_active' => '0',
]);
csAssert(intakeActiveTermsVersion($pdo)['version_code'] === $v1Code, 'Inactive draft publication unexpectedly replaced active terms.');
termsActivate($pdo, $superAdmin, $v2Id);
csAssert(intakeActiveTermsVersion($pdo)['version_code'] === $v2Code, 'Activating v2 did not switch active terms.');
$activeCount = (int) $pdo->query('SELECT COUNT(*) FROM intake_terms_versions WHERE is_active = 1')->fetchColumn();
csAssert($activeCount === 1, 'Expected exactly one active terms version after activation, found ' . $activeCount);

// 4. Device catalog add, duplicate refusal, pagination/filter, toggle, and live autocomplete integration.
$uniqueMake = 'ZetaLab' . substr($run, -4);
$catId = deviceCatalogAdd($pdo, $superAdmin, [
    'device_type' => 'Other',
    'device_other' => 'Handheld Console',
    'make' => $uniqueMake,
    'model' => 'PocketPro X1',
]);
csAssert($catId > 0, 'Device catalog insert failed.');
csExpectRefusal(
    fn() => deviceCatalogAdd($pdo, $superAdmin, [
        'device_type' => 'Other',
        'device_other' => 'Handheld Console',
        'make' => strtolower($uniqueMake),
        'model' => 'pocketpro x1',
    ]),
    'already exists',
);

$listed = deviceCatalogList($pdo, $uniqueMake, 'Handheld Console', 'active', 1, 10);
csAssert($listed['total'] === 1 && $listed['rows'][0]['model'] === 'PocketPro X1', 'Catalog search/filter did not find newly added device.');

$makeSuggestions = intakeDeviceSuggestions($pdo, [$branchId], 'make', substr($uniqueMake, 0, 5));
csAssert(in_array($uniqueMake, $makeSuggestions, true), 'Active device_catalog make did not appear in intake autocomplete.');
$modelSuggestions = intakeDeviceSuggestions($pdo, [$branchId], 'model', 'Pock', $uniqueMake);
csAssert(in_array('PocketPro X1', $modelSuggestions, true), 'Active device_catalog model did not appear in intake autocomplete.');

deviceCatalogSetActive($pdo, $superAdmin, $catId, false);
$afterDeactivate = intakeDeviceSuggestions($pdo, [$branchId], 'make', substr($uniqueMake, 0, 5));
csAssert(!in_array($uniqueMake, $afterDeactivate, true), 'Deactivated catalog entry still appeared in intake autocomplete.');
deviceCatalogSetActive($pdo, $superAdmin, $catId, true);
$afterReactivate = intakeDeviceSuggestions($pdo, [$branchId], 'make', substr($uniqueMake, 0, 5));
csAssert(in_array($uniqueMake, $afterReactivate, true), 'Reactivated catalog entry did not reappear in intake autocomplete.');

// 5. Returning customer known-devices lookup isolation.
$pdo->prepare(
    'INSERT INTO customer_devices (customer_id, device_type, make, model, serial_number) VALUES (?, ?, ?, ?, ?)',
)->execute([$customerId, 'Laptop', 'Framework', 'Laptop 13', $run . '-SN-01']);
$known = intakeCustomerKnownDevices($pdo, $customerId);
csAssert(count($known) === 1 && $known[0]['serial_number'] === $run . '-SN-01', 'intakeCustomerKnownDevices() did not return customer device.');
csAssert(intakeCustomerKnownDevices($pdo, 99999999) === [], 'Unknown customer unexpectedly returned devices.');

// Restore default 7-day quote expiry if other tests share the disposable DB.
shopSettingsSave($pdo, $superAdmin, ['quote_expiry_days' => '7'] + $validSettings);

echo "PASS: commercial settings RBAC, branding, quote expiry wiring, immutable intake terms, device catalog autocomplete, and customer device picker.\n";
