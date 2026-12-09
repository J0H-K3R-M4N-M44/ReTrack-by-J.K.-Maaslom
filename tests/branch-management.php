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

function branchRejectAny(callable $action, string $message): void
{
    try {
        $action();
    } catch (Throwable $expected) {
        return;
    }
    throw new RuntimeException($message);
}
$legacyAdminId = (int) $pdo->query(
    "SELECT user_id FROM users WHERE role='ADMIN' AND is_active=1 ORDER BY user_id LIMIT 1",
)->fetchColumn();
if (!$legacyAdminId) {
    throw new RuntimeException('Seed an active legacy administrator before this test.');
}
$pdo->prepare(
    "INSERT INTO users (full_name,email,password_hash,role,is_active)
     VALUES ('Canonical Super Admin Test',?,?, 'SUPER_ADMIN',1)",
)->execute(['super.admin.' . bin2hex(random_bytes(4)) . '@example.test',
    password_hash('SuperAdminTest2026!', PASSWORD_DEFAULT)]);
$adminId = (int) $pdo->lastInsertId();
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
$managerEmail = 'initial.manager.' . bin2hex(random_bytes(4)) . '@example.test';
$createdSetup = branchCreateWithManager($pdo, $adminId, $values, [
    'full_name' => 'Initial Branch Manager',
    'email' => $managerEmail,
]);
$branchId = (int) $createdSetup['branch_id'];
$managerId = (int) $createdSetup['manager_user_id'];
$managerCheck = $pdo->prepare("SELECT role,is_active,email FROM users WHERE user_id=?");
$managerCheck->execute([$managerId]);
$managerRecord = $managerCheck->fetch();
branchCheck($managerRecord && $managerRecord['role'] === 'BRANCH_MANAGER' && (int) $managerRecord['is_active'] === 0 && $managerRecord['email'] === $managerEmail, 'Initial manager account was not created as inactive Branch Manager.');
$managerAssignment = $pdo->prepare('SELECT branch_id,is_default FROM user_branch_assignments WHERE user_id=?');
$managerAssignment->execute([$managerId]);
$assignment = $managerAssignment->fetch();
branchCheck($assignment && (int) $assignment['branch_id'] === $branchId && (int) $assignment['is_default'] === 1, 'Initial manager must be assigned exclusively to the new branch.');
branchCheck(is_string($createdSetup['token']) && str_starts_with($createdSetup['token'], 'staff_'), 'Initial manager activation token was not issued.');
branchCheck($branchId > 0, 'Branch was not created.');
$superAdminAssignments = $pdo->prepare(
    "SELECT COUNT(*) FROM user_branch_assignments a JOIN users u ON u.user_id=a.user_id
     WHERE a.branch_id=? AND u.role IN ('ADMIN','SUPER_ADMIN')",
);
$superAdminAssignments->execute([$branchId]);
branchCheck((int) $superAdminAssignments->fetchColumn() === 0,
    'Global Super Admin accounts must not receive implicit operational branch assignments.');
$created = branchLoad($pdo, $branchId, $adminId);
branchCheck(
    count(branchList($pdo, $legacyAdminId)) > 0 &&
        (int) branchLoad($pdo, $branchId, $legacyAdminId)['branch_id'] === $branchId,
    'Legacy ADMIN alias must retain Super Admin global branch governance.',
);
branchCheck($created['branch_name'] === $values['branch_name'], 'Created branch values differ.');
branchCheck((string)$created['latitude'] === '10.0000000' && (string)$created['longitude'] === '124.0000000', 'Branch coordinates were not stored.');
$version = branchVersion($created);
$updated = array_replace($values, ['branch_name' => 'Updated Acceptance Branch']);
branchSave($pdo, $adminId, $branchId, $version, $updated);
$after = branchLoad($pdo, $branchId, $adminId);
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
branchReject(
    fn() => branchSave($pdo, $assignedStaffId, $branchId, $version, $values),
    'Branch Manager must not create or edit global branch records.',
);
branchReject(
    fn() => branchSetActive($pdo, $assignedStaffId, $branchId, $version, false),
    'Branch Manager must not activate or deactivate global branches.',
);
branchReject(
    fn() => branchLoad($pdo, $branchId, $assignedStaffId),
    'Branch Manager must not load global branch records through the service layer.',
);
branchReject(
    fn() => branchList($pdo, $assignedStaffId),
    'Branch Manager must not list global branches through the service layer.',
);
branchReject(
    fn() => branchSetActive($pdo, $adminId, $branchId, $version, false),
    'Branch with active staff assignment was deactivated.',
);
$pdo->prepare('DELETE FROM user_branch_assignments WHERE user_id=?')->execute([$assignedStaffId]);
$pdo->prepare('DELETE FROM users WHERE user_id=?')->execute([$assignedStaffId]);
branchSetActive($pdo, $adminId, $branchId, $version, false);
$inactive = branchLoad($pdo, $branchId, $adminId);
branchCheck((int)$inactive['is_active'] === 0, 'Branch deactivation failed.');
branchSetActive($pdo, $adminId, $branchId, branchVersion($inactive), true);
$active = branchLoad($pdo, $branchId, $adminId);
branchCheck((int)$active['is_active'] === 1, 'Branch reactivation failed.');
$duplicate = array_replace($values, ['branch_code' => $code]);
branchReject(fn() => branchCreateWithManager($pdo, $adminId, $duplicate, ['full_name' => 'Duplicate Manager', 'email' => 'duplicate.' . bin2hex(random_bytes(3)) . '@example.test']), 'Duplicate branch code accepted.');

$audit = $pdo->prepare("SELECT COUNT(*) FROM audit_events WHERE entity_type='branch' AND entity_id=? AND actor_user_id=?");
$audit->execute([$branchId, $adminId]);
branchCheck((int)$audit->fetchColumn() >= 4, 'Branch create/update/active audit history missing.');
$listed = branchList($pdo, $adminId);
branchCheck(in_array($branchId, array_map('intval', array_column($listed, 'branch_id')), true), 'Branch missing from directory.');
// Invalid initial manager details must not leave an orphan branch.
$rollbackCode = 'RB-' . strtoupper(bin2hex(random_bytes(3)));
branchReject(
    fn() => branchCreateWithManager(
        $pdo,
        $adminId,
        array_replace($values, ['branch_code' => $rollbackCode]),
        ['full_name' => 'Invalid Manager', 'email' => 'not-an-email'],
    ),
    'Invalid initial manager details must reject branch creation.',
);
$orphanCheck = $pdo->prepare('SELECT COUNT(*) FROM branches WHERE branch_code=?');
$orphanCheck->execute([$rollbackCode]);
branchCheck((int) $orphanCheck->fetchColumn() === 0, 'Invalid manager left an orphan branch.');

// A failure after manager creation must roll back the branch, account, assignment and token.
$failureCode = 'RF-' . strtoupper(bin2hex(random_bytes(3)));
$failureManagerEmail = 'failure.manager.' . bin2hex(random_bytes(3)) . '@example.test';
$pdo->exec(
    "CREATE TRIGGER test_branch_manager_failure BEFORE INSERT ON audit_events FOR EACH ROW BEGIN IF NEW.action = 'BRANCH_MANAGER_APPOINTED' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Injected manager audit failure'; END IF; END",
);
try {
    branchRejectAny(
        fn() => branchCreateWithManager(
            $pdo,
            $adminId,
            array_replace($values, ['branch_code' => $failureCode]),
            ['full_name' => 'Failure Manager', 'email' => $failureManagerEmail],
        ),
        'Manager audit failure must roll back the entire branch setup.',
    );
} finally {
    $pdo->exec('DROP TRIGGER test_branch_manager_failure');
}
$orphanCheck->execute([$failureCode]);
branchCheck((int) $orphanCheck->fetchColumn() === 0, 'Failed setup left an orphan branch.');
$userCheck = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email=?');
$userCheck->execute([$failureManagerEmail]);
branchCheck((int) $userCheck->fetchColumn() === 0, 'Failed setup left an orphan manager account.');
echo "PASS: branch profile and coordinate validation, create/update, stale-write rejection, deactivate/reactivate and audit history.\n";
