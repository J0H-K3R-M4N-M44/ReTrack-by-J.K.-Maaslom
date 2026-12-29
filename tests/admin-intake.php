<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/dashboard_data.php';
require_once __DIR__ . '/../app/intake/rules.php';
require_once __DIR__ . '/../app/intake/repository.php';
require_once __DIR__ . '/../app/intake/drafts.php';
require_once __DIR__ . '/../app/password_reset.php';

// Run against a fresh fixture database only. This suite deliberately writes data.
$pdo = getPDO();
if (
    !str_starts_with((string) $pdo->query('SELECT DATABASE()')->fetchColumn(), 'repairtrack_test_')
) {
    throw new RuntimeException('Tests require a disposable repairtrack_test_ database.');
}
function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}
function rejected(callable $action, string $message): void
{
    try {
        $action();
    } catch (Throwable $error) {
        return;
    }
    throw new RuntimeException($message);
}
startAppSession();
check(loginAdmin('admin@example.test', 'DemoRepair2026!'), 'Seeded admin signs in');
check(!loginAdmin('unknown@example.test', 'DemoRepair2026!'), 'Unknown email rejected');
check(!loginAdmin('admin@example.test', 'wrong'), 'Wrong password rejected');
$pdo->exec('UPDATE users SET is_active = 0 WHERE user_id = 1');
try {
    check(!loginAdmin('admin@example.test', 'DemoRepair2026!'), 'Inactive admin rejected');
} finally {
    $pdo->exec('UPDATE users SET is_active = 1 WHERE user_id = 1');
}
$pdo->exec("UPDATE users SET role = 'TECHNICIAN' WHERE user_id = 1");
try {
    check(!loginAdmin('admin@example.test', 'DemoRepair2026!'), 'Non-admin rejected');
} finally {
    $pdo->exec("UPDATE users SET role = 'ADMIN' WHERE user_id = 1");
}
$data = loadDashboardData($pdo, ['customers_page' => '2']);
check($data['pages']['customers']['total'] === 30, 'Count all customers');
check(
    count($data['customers']) === 10 && $data['pages']['customers']['from'] === 11,
    'Second customer page uses the dashboard’s current 10-row page size',
);
check(
    loadDashboardData($pdo, ['q' => '%'])['pages']['customers']['total'] === 0,
    'Literal wildcard search',
);
$intakeBranchId = (int) $pdo->query('SELECT MIN(branch_id) FROM branches WHERE is_active = 1')->fetchColumn();
$pdo->prepare("INSERT INTO users (full_name,email,password_hash,role) VALUES ('Canonical Intake Staff',?,?, 'FRONT_DESK')")
    ->execute(['canonical.intake@example.test', password_hash('CanonicalIntake2026!', PASSWORD_DEFAULT)]);
$intakeUserId = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO user_branch_assignments (user_id,branch_id,is_default) VALUES (?,?,1)')
    ->execute([$intakeUserId, $intakeBranchId]);
$branches = intakeBranches($pdo, $intakeUserId);
$values = array_replace(intakeDefaults($branches), [
    'customer_name' => 'Regression %_ Customer',
    'contact_value' => '0917-123-4567',
    'device_type' => 'Laptop',
    'make' => 'Test',
    'model' => 'Model',
    'reported_symptoms' => 'No power',
    'condition_notes' => 'No visible damage',
]);
check(intakeValidate($pdo, $values, $branches) === [], 'Valid draft accepted');
check(
    !intakePhoneIsValid('not a phone') && intakePhoneIsValid('+63 917 123 4567'),
    'Phone validation',
);
check(
    intakeValidate($pdo, array_replace($values, ['intake_branch_id' => '9999']), $branches) !== [],
    'Invalid branch rejected',
);
$count = (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
$pdo->exec(
    "CREATE TRIGGER test_reject_device BEFORE INSERT ON ticket_devices FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Injected failure'",
);
try {
    rejected(fn() => intakeSaveDraft($pdo, $values, $intakeUserId), 'Injected failure must reject save');
} finally {
    $pdo->exec('DROP TRIGGER test_reject_device');
}
check(
    (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn() === $count,
    'Customer insert rolled back',
);
$id = intakeSaveDraft($pdo, $values, $intakeUserId);
check(count(intakeSearchCustomers($pdo, 'Regression %_')) === 1, 'Literal customer lookup');
check(count(intakeSearchCustomers($pdo, '0917-123')) > 0, 'Formatted phone lookup');
$before = intakeLoadDraft($pdo, $id, $intakeUserId);
// Existing active repairs must be visible only to users assigned to the accountable branch.
$activeCode = 'RT-ACT-' . strtoupper(bin2hex(random_bytes(3)));
$activePortal = substr(strtoupper(bin2hex(random_bytes(3))), 0, 5);
$pdo->prepare("INSERT INTO repair_tickets
    (ticket_code,record_stage,case_state,customer_id,intake_branch_id,accountable_branch_id,
     accepted_by_user_id,arrival_method,intake_date,portal_code,terms_version,terms_accepted,
     terms_signature_path,terms_signed_at,issued_at)
    VALUES (?,'ISSUED','OPEN',?,?,?,?, 'WALK_IN',CURDATE(),?,'TEST',1,'test-only-signature.png',UTC_TIMESTAMP(),UTC_TIMESTAMP())")
    ->execute([$activeCode, (int) $before['customer_id'], $intakeBranchId, $intakeBranchId, $intakeUserId, $activePortal]);
$activeTicketId = (int) $pdo->lastInsertId();
$activeItem = 'ACT-' . strtoupper(bin2hex(random_bytes(4)));
$pdo->prepare("INSERT INTO ticket_devices
    (ticket_id,child_sequence,item_code,device_type_snapshot,make_snapshot,model_snapshot,
     serial_number_snapshot,reported_symptoms,condition_notes,accessory_checklist_completed,repair_status)
    VALUES (?,1,?,'Laptop','Test make','Existing active model','ACTIVE-TEST-SERIAL',
     'No power','Checked at intake',1,'RECEIVED')")
    ->execute([$activeTicketId, $activeItem]);
$activeRows = intakeActiveCustomerDevices($pdo, $intakeUserId, (int) $before['customer_id']);
check(count($activeRows) === 1 && $activeRows[0]['item_code'] === $activeItem,
    'Selected customer active repair is returned in assigned branch scope');
$assignedBranchIds = array_map(static fn(array $branch): int => (int) $branch['branch_id'], $branches);
$makeSuggestions = intakeDeviceSuggestions($pdo, $assignedBranchIds, 'make', 'TEST');
check(in_array('Test make', $makeSuggestions, true),
    'Make suggestions include previously issued devices in assigned branches');
$modelSuggestions = intakeDeviceSuggestions($pdo, $assignedBranchIds, 'model', 'Existing', 'test MAKE');
check(in_array('Existing active model', $modelSuggestions, true),
    'Model suggestions are brand-scoped and case-insensitive');
check(intakeDeviceSuggestions($pdo, $assignedBranchIds, 'model', 'Existing', 'Different brand') === [],
    'Model suggestions do not cross brand boundaries');
check(in_array('Apple', intakeDeviceSuggestions($pdo, $assignedBranchIds, 'make', 'App'), true),
    'Make suggestions include active device_catalog entries');
check(in_array('MacBook Air M2', intakeDeviceSuggestions($pdo, $assignedBranchIds, 'model', 'MacBook', 'Apple'), true),
    'Model suggestions include brand-scoped active device_catalog entries');
check(intakeDeviceSuggestions($pdo, [], 'make', 'Test') === [],
    'No branch assignments means no device suggestions');
$unknownDevice = intakeDeviceFields($values);
$unknownDevice['make'] = 'New / Unlisted Manufacturer';
$unknownDevice['model'] = 'Prototype Model 9000';
check(intakeValidateDevice($unknownDevice) === [],
    'Unlisted make and model remain valid free-text values without catalog membership');
$makeOnlyDevice = $unknownDevice;
$makeOnlyDevice['model'] = '';
check(intakeValidateDevice($makeOnlyDevice) === [],
    'A new make can be entered without a catalog model');
$modelOnlyDevice = $unknownDevice;
$modelOnlyDevice['make'] = '';
check(intakeValidateDevice($modelOnlyDevice) === [],
    'A model-only free-text entry remains valid');
check(intakeActiveCustomerDevices($pdo, $intakeUserId, 999999) === [],
    'A different customer cannot see this active repair');
$pdo->prepare("UPDATE repair_tickets SET case_state='CLOSED' WHERE ticket_id=?")->execute([$activeTicketId]);
check(intakeActiveCustomerDevices($pdo, $intakeUserId, (int) $before['customer_id']) === [],
    'Closed customer repair is not shown as ongoing');
$pdo->prepare('DELETE FROM ticket_devices WHERE ticket_id=?')->execute([$activeTicketId]);
$pdo->prepare('DELETE FROM repair_tickets WHERE ticket_id=?')->execute([$activeTicketId]);
check(intakeValidate($pdo, $values, $branches) !== [], 'Duplicate customer flagged');
$version = intakeDraftVersion($before);
$values['customer_id'] = (string) $before['customer_id'];
$values['condition_notes'] = 'Scratch on lid';
intakeUpdateDraft($pdo, $id, $intakeUserId, $version, $values);
check(
    intakeLoadDraft($pdo, $id, $intakeUserId)['condition_notes'] === 'Scratch on lid',
    'Draft edit persisted',
);
check(
    (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn() === $count + 1,
    'Existing customer reused',
);
rejected(fn() => intakeUpdateDraft($pdo, $id, $intakeUserId, $version, $values), 'Stale edit must fail');
rejected(fn() => intakeLoadDraft($pdo, 2, $intakeUserId), 'Issued ticket must not be editable');
rejected(fn() => intakeLoadDraft($pdo, $id, 9999), 'Unassigned user must not edit');
check(!passwordIsAcceptable(str_repeat('é', 6)), 'Twelve bytes is not twelve characters');
check(passwordIsAcceptable(str_repeat('é', 12)), 'Twelve Unicode characters accepted');
check(!passwordIsAcceptable(str_repeat('é', 37)), 'Bcrypt byte limit enforced');
$token = bin2hex(random_bytes(32));
$pdo->prepare(
    'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at, created_at) VALUES (1, ?, UTC_TIMESTAMP() + INTERVAL 30 MINUTE, UTC_TIMESTAMP())',
)->execute([hash('sha256', $token)]);
check(completeAdminPasswordReset($token, 'DemoRepair2026!'), 'Password reset completes');
check(!completeAdminPasswordReset($token, 'DemoRepair2026!'), 'Reset token is single-use');
check(currentAccount() === null, 'An authenticated session is rejected immediately after its password is reset');

// Race two independent PHP processes against one reset token. The row lock and
// single-use update must allow exactly one process to consume it.
$raceToken = bin2hex(random_bytes(32));
$pdo->prepare(
    'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at, created_at) VALUES (1, ?, UTC_TIMESTAMP() + INTERVAL 30 MINUTE, UTC_TIMESTAMP())',
)->execute([hash('sha256', $raceToken)]);
$childCode = 'require getenv("REPAIRTRACK_RESET_BOOTSTRAP"); echo completeAdminPasswordReset(getenv("REPAIRTRACK_RESET_TOKEN"), "ConcurrentReset2026!") ? "1" : "0";';
$children = [];
for ($i = 0; $i < 2; $i++) {
    $pipes = [];
    $process = proc_open([PHP_BINARY, '-r', $childCode], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, array_merge(getenv(), [
        'REPAIRTRACK_RESET_BOOTSTRAP' => __DIR__ . '/../app/password_reset.php',
        'REPAIRTRACK_RESET_TOKEN' => $raceToken,
    ]));
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start concurrent password-reset worker.');
    }
    fclose($pipes[0]);
    $children[] = [$process, $pipes];
}
$raceResults = [];
foreach ($children as [$process, $pipes]) {
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);
    check($exitCode === 0, 'Concurrent reset worker exited successfully: ' . $stderr);
    $raceResults[] = trim($stdout);
}
sort($raceResults);
check($raceResults === ['0', '1'], 'Exactly one concurrent request can consume a password-reset token');

// Without a provider-accepted SMTP/PHP transport, recovery must revoke the
// newly issued token rather than treating the local outbox as delivery.
$undeliverableEmail = bin2hex(random_bytes(8)) . '@example.test';
$pdo->prepare(
    "INSERT INTO users (full_name, email, password_hash, role, is_active) VALUES ('Undeliverable Recovery Test', ?, ?, 'FRONT_DESK', 1)",
)->execute([$undeliverableEmail, password_hash('TemporaryPass2026!', PASSWORD_DEFAULT)]);
$undeliverableUserId = (int) $pdo->lastInsertId();
requestAdminPasswordReset($undeliverableEmail);
$pendingRecovery = $pdo->prepare(
    'SELECT COUNT(*) FROM password_reset_tokens WHERE user_id = ? AND used_at IS NULL',
);
$pendingRecovery->execute([$undeliverableUserId]);
check((int) $pendingRecovery->fetchColumn() === 0,
    'A recovery token remains active when no email provider accepted the recovery message.');
$pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([$undeliverableUserId]);
$email = bin2hex(random_bytes(8)) . '@example.test';
for ($i = 0; $i < 5; $i++) {
    check(reserveLoginAttempt($email, 'test-' . $i), 'Attempt within limit');
}
check(!reserveLoginAttempt($email, 'another-address'), 'Account attempt limit');
echo "PASS: authentication, paging, search, validation, rollback, draft edit, stale edit, password reset and throttling.\n";
