<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/staff/branches.php';
$pdo = getPDO();
if (!str_starts_with((string)$pdo->query('SELECT DATABASE()')->fetchColumn(), 'repairtrack_test_')) {
    throw new RuntimeException('Disposable test database required.');
}
function branchCheck(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}
function branchReject(callable $action, string $message): void
{
    try {
        $action();
    } catch (DomainException $expected) {
        return;
    }
    throw new RuntimeException($message);
}
$adminId = (int)$pdo->query("SELECT user_id FROM users WHERE role='ADMIN' AND is_active=1 ORDER BY user_id LIMIT 1")->fetchColumn();
if (!$adminId) {
    throw new RuntimeException('Seed an active administrator before this test.');
}
$code = 'QA-' . strtoupper(bin2hex(random_bytes(4)));
$values = branchReadValues([
    'branch_code' => strtolower($code),
    'branch_name' => 'Browser Acceptance Branch',
    'address' => 'Sogod, Southern Leyte',
    'phone' => '+63 900 000 0000',
    'email' => 'branch@example.test',
]);
branchCheck($values['branch_code'] === $code, 'Branch code normalization failed.');
$values['latitude'] = '10.0000000';
$values['longitude'] = '124.0000000';
branchCheck(branchValidate($pdo, $values) === [], 'Valid branch profile rejected.');
branchCheck(
    branchValidate($pdo, array_replace($values, ['latitude' => '', 'longitude' => '124'])) !== [],
    'Partial coordinates were accepted.',
);
branchCheck(
    branchValidate($pdo, array_replace($values, ['latitude' => '91', 'longitude' => '124'])) !== [],
    'Out-of-range coordinates were accepted.',
);
branchCheck(
    branchValidate($pdo, array_replace($values, ['latitude' => 'north', 'longitude' => '124'])) !== [],
    'Non-numeric coordinates were accepted.',
);
foreach ([
    ['branch_code' => 'x'],
    ['branch_code' => 'BAD/CODE'],
    ['branch_name' => ''],
    ['email' => 'not-an-email'],
] as $bad) {
    branchCheck(branchValidate($pdo, array_replace($values, $bad)) !== [], 'Invalid branch profile accepted.');
}
branchSave($pdo, $adminId, 0, '', $values);
$branchId = (int)$pdo->query("SELECT branch_id FROM branches WHERE branch_code=" . $pdo->quote($code))->fetchColumn();
branchCheck($branchId > 0, 'Branch was not created.');
$created = branchLoad($pdo, $branchId);
branchCheck($created['branch_name'] === $values['branch_name'], 'Created branch values differ.');
branchCheck((string)$created['latitude'] === '10.0000000' && (string)$created['longitude'] === '124.0000000', 'Branch coordinates were not stored.');
$version = branchVersion($created);
$updated = array_replace($values, ['branch_name' => 'Updated Acceptance Branch']);
branchSave($pdo, $adminId, $branchId, $version, $updated);
$after = branchLoad($pdo, $branchId);
branchCheck($after['branch_name'] === 'Updated Acceptance Branch', 'Branch update failed.');
branchCheck((string)$after['latitude'] === '10.0000000' && (string)$after['longitude'] === '124.0000000', 'Branch coordinates were lost during update.');
branchReject(
    fn() => branchSave($pdo, $adminId, $branchId, $version, $values),
    'Stale branch update was accepted.'
);
$version = branchVersion($after);
$pdo->prepare(
    "INSERT INTO users (full_name,email,password_hash,role,is_active) VALUES ('Branch Test Manager',?,?, 'MANAGER',1)",
)->execute(['branch.' . strtolower($code) . '@example.test', password_hash('BranchTest2026!', PASSWORD_DEFAULT)]);
$assignedStaffId = (int)$pdo->lastInsertId();
$pdo->prepare('INSERT INTO user_branch_assignments (user_id,branch_id,is_default) VALUES (?,?,1)')
    ->execute([$assignedStaffId, $branchId]);

// Existing sessions must be revoked when a staff member's assigned branch scope changes.
$staffRowQuery = $pdo->prepare('SELECT user_id, role, email, password_hash FROM users WHERE user_id=?');
$staffRowQuery->execute([$assignedStaffId]);
$staffRow = $staffRowQuery->fetch();
$staffScope = accountScopeFingerprint($pdo, $assignedStaffId);
startAppSession();
$_SESSION = [
    'user_id' => $assignedStaffId,
    'account_role' => $staffRow['role'],
    'credential_version' => hash('sha256', $staffRow['password_hash'] . '|' . $staffRow['email']),
    'scope_version' => $staffScope,
    'last_activity' => time(),
];
branchCheck(currentAccount() !== null, 'A valid branch-scoped session was rejected.');
$pdo->prepare('UPDATE user_branch_assignments SET is_default=0 WHERE user_id=? AND branch_id=?')
    ->execute([$assignedStaffId, $branchId]);
branchCheck(currentAccount() === null, 'Changing the assigned default branch did not invalidate the existing session.');

// Branch deactivation must also invalidate an otherwise unchanged assignment session.
$pdo->prepare('UPDATE user_branch_assignments SET is_default=1 WHERE user_id=? AND branch_id=?')
    ->execute([$assignedStaffId, $branchId]);
startAppSession();
$_SESSION = [
    'user_id' => $assignedStaffId,
    'account_role' => $staffRow['role'],
    'credential_version' => hash('sha256', $staffRow['password_hash'] . '|' . $staffRow['email']),
    'scope_version' => accountScopeFingerprint($pdo, $assignedStaffId),
    'last_activity' => time(),
];
branchCheck(currentAccount() !== null, 'A refreshed branch-scoped session was rejected.');
$pdo->prepare('UPDATE branches SET is_active=0 WHERE branch_id=?')->execute([$branchId]);
branchCheck(currentAccount() === null, 'Deactivating an assigned branch did not invalidate the existing session.');
$pdo->prepare('UPDATE branches SET is_active=1 WHERE branch_id=?')->execute([$branchId]);
branchReject(
    fn() => branchSetActive($pdo, $adminId, $branchId, $version, false),
    'Branch with active staff assignment was deactivated.',
);
$pdo->prepare('DELETE FROM user_branch_assignments WHERE user_id=?')->execute([$assignedStaffId]);
$pdo->prepare('DELETE FROM users WHERE user_id=?')->execute([$assignedStaffId]);
branchSetActive($pdo, $adminId, $branchId, $version, false);
$inactive = branchLoad($pdo, $branchId);
branchCheck((int)$inactive['is_active'] === 0, 'Branch deactivation failed.');
branchSetActive($pdo, $adminId, $branchId, branchVersion($inactive), true);
$active = branchLoad($pdo, $branchId);
branchCheck((int)$active['is_active'] === 1, 'Branch reactivation failed.');
$duplicate = array_replace($values, ['branch_code' => $code]);
branchReject(fn() => branchSave($pdo, $adminId, 0, '', $duplicate), 'Duplicate branch code accepted.');
$audit = $pdo->prepare("SELECT COUNT(*) FROM audit_events WHERE entity_type='branch' AND entity_id=? AND actor_user_id=?");
$audit->execute([$branchId, $adminId]);
branchCheck((int)$audit->fetchColumn() >= 4, 'Branch create/update/active audit history missing.');
$listed = branchList($pdo);
branchCheck(in_array($branchId, array_map('intval', array_column($listed, 'branch_id')), true), 'Branch missing from directory.');
echo "PASS: branch profile and coordinate validation, create/update, stale-write rejection, deactivate/reactivate and audit history.\n";
