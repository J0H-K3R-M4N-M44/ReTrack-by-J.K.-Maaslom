<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/staff/repository.php';
require_once __DIR__ . '/../app/password_reset.php';
$pdo = getPDO();
if (
    !str_starts_with((string) $pdo->query('SELECT DATABASE()')->fetchColumn(), 'repairtrack_test_')
) {
    throw new RuntimeException('Use a disposable test database.');
}
function ensure(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}
function fails(callable $action, string $message): void
{
    try {
        $action();
    } catch (Throwable $error) {
        return;
    }
    throw new RuntimeException($message);
}
startAppSession();
$otherBranchCode = 'STF-' . strtoupper(bin2hex(random_bytes(3)));
$pdo->prepare('INSERT INTO branches (branch_code,branch_name) VALUES (?,?)')
    ->execute([$otherBranchCode, 'Staff Scope Test Branch']);
$branches = intakeBranches($pdo, 1);
ensure(count($branches) >= 2, 'Super Admin must see all active branches');
$branchId = (int) $branches[0]['branch_id'];
$otherBranchId = (int) $branches[1]['branch_id'];
$managerEmail = 'branch.manager.' . bin2hex(random_bytes(3)) . '@example.test';
$pdo->prepare(
    "INSERT INTO users (full_name,email,password_hash,role) VALUES ('Scoped Branch Manager',?,?, 'BRANCH_MANAGER')",
)->execute([$managerEmail, password_hash('BranchManager2026!', PASSWORD_DEFAULT)]);
$managerId = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO user_branch_assignments (user_id,branch_id,is_default) VALUES (?,?,1)')
    ->execute([$managerId, $branchId]);
// Branch deactivation must invalidate an already-authenticated session immediately.
ensure(loginAccount($managerEmail, 'BranchManager2026!'), 'Branch Manager login for branch-deactivation test failed.');
ensure(currentAccount() !== null, 'Active assigned branch should permit the initial session.');
$pdo->prepare('UPDATE branches SET is_active=0 WHERE branch_id=?')->execute([$branchId]);
ensure(currentAccount() === null, 'Deactivating an assigned branch must invalidate an existing staff session.');
$pdo->prepare('UPDATE branches SET is_active=1 WHERE branch_id=?')->execute([$branchId]);
ensure(loginAccount($managerEmail, 'BranchManager2026!'), 'Branch Manager must be able to sign in after branch reactivation.');
ensure(currentAccount() !== null, 'Reactivated assigned branch should permit a fresh session.');
$legacyManagerEmail = 'legacy.branch.manager.' . bin2hex(random_bytes(3)) . '@example.test';
$pdo->prepare(
    "INSERT INTO users (full_name,email,password_hash,role) VALUES ('Legacy Branch Manager',?,?, 'MANAGER')",
)->execute([$legacyManagerEmail, password_hash('BranchManager2026!', PASSWORD_DEFAULT)]);
$legacyManagerId = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO user_branch_assignments (user_id,branch_id,is_default) VALUES (?,?,1)')
    ->execute([$legacyManagerId, $branchId]);
ensure(count(staffBranches($pdo, $legacyManagerId)) === 1, 'Legacy Manager branch scope remains compatible.');

if (($fixturePath = getenv('STAFF_GOVERNANCE_FIXTURE')) !== false && $fixturePath !== '') {
    $directory = dirname($fixturePath);
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to create staff governance fixture directory.');
    }
    file_put_contents($fixturePath, json_encode([
        'manager_email' => $managerEmail,
        'manager_password' => 'BranchManager2026!',
    ], JSON_THROW_ON_ERROR), LOCK_EX);
    chmod($fixturePath, 0600);
}
$values = staffReadValues([
    'full_name' => 'Test Technician',
    'email' => ' Staff.Test@Example.test ',
    'role' => 'TECHNICIAN',
    'branches' => [(string) $branchId],
    'default_branch' => (string) $branchId,
]);
ensure(staffValidate($pdo, $values, $legacyManagerId) === [], 'Legacy Manager retains branch staff permissions.');
ensure($values['email'] === 'staff.test@example.test', 'Email normalized');
ensure(staffValidate($pdo, $values, 1) === [], 'Valid staff fields');
ensure(
    staffValidate($pdo, array_replace($values, ['role' => 'BRANCH_MANAGER']), 1) === [],
    'Super Admin can create a Branch Manager.',
);
$multiBranchManagerValues = array_replace($values, [
    'email' => 'multi.branch.manager.' . bin2hex(random_bytes(3)) . '@example.test',
    'role' => 'BRANCH_MANAGER',
    'branches' => [$branchId, $otherBranchId],
    'default_branch' => (string) $branchId,
]);
ensure(
    staffValidate($pdo, $multiBranchManagerValues, 1) !== [],
    'Super Admin cannot assign a Branch Manager to multiple branches.',
);
$pdo->beginTransaction();
try {
    fails(
        fn() => staffWriteBranches($pdo, $managerId, $multiBranchManagerValues),
        'The assignment persistence boundary must reject multi-branch Branch Managers.',
    );
} finally {
    $pdo->rollBack();
}
$createdBranchManagerValues = array_replace($values, [
    'email' => 'created.branch.manager.' . bin2hex(random_bytes(3)) . '@example.test',
    'role' => 'BRANCH_MANAGER',
]);
$createdBranchManager = staffCreate($pdo, 1, $createdBranchManagerValues);
$createdBranchManagerRecord = staffLoad($pdo, $createdBranchManager['user_id'], 1);
ensure(
    count($createdBranchManagerRecord['assignments']) === 1 &&
    (int) $createdBranchManagerRecord['assignments'][0]['branch_id'] === $branchId &&
    (int) $createdBranchManagerRecord['assignments'][0]['is_default'] === 1,
    'Created Branch Manager must receive exactly one assignment, marked as home branch.',
);
ensure(
    staffValidate($pdo, array_replace($values, ['role' => 'SUPER_ADMIN']), 1) !== [],
    'Super Admin cannot create another Super Admin.',
);

ensure(staffValidate($pdo, $values, $managerId) === [], 'Branch Manager can create staff in their branch.');
foreach (['MANAGER', 'BRANCH_MANAGER', 'ADMIN', 'SUPER_ADMIN'] as $forbiddenRole) {
    ensure(
        staffValidate($pdo, array_replace($values, ['role' => $forbiddenRole]), $managerId) !== [],
        'Branch Manager cannot grant ' . $forbiddenRole . ' access.',
    );
}
ensure(
    staffValidate($pdo, array_replace($values, [
        'branches' => [$branchId, $otherBranchId],
        'default_branch' => (string) $branchId,
    ]), $managerId) !== [],
    'Branch Manager cannot assign staff outside their own branch.',
);
$branchStaffValues = array_replace($values, [
    'email' => 'branch.staff.' . bin2hex(random_bytes(3)) . '@example.test',
    'role' => 'FRONT_DESK',
]);
$branchStaff = staffCreate($pdo, $managerId, $branchStaffValues);
ensure(
    staffLoad($pdo, $branchStaff['user_id'], $managerId)['role'] === 'FRONT_DESK',
    'Branch Manager can load staff assigned exclusively to their branch.',
);
ensure(
    staffList($pdo, $managerId, ['q' => $branchStaffValues['email']])['total'] === 1,
    'Branch Manager roster includes assigned branch staff.',
);
ensure(
    staffList($pdo, $managerId, ['role' => 'FRONT_DESK'])['total'] === 1,
    'Canonical Front Desk role filter finds newly created account.',
);
$branchStaffBefore = staffLoad($pdo, $branchStaff['user_id'], $managerId);
$foreignManagerEmail = 'foreign.branch.manager.' . bin2hex(random_bytes(3)) . '@example.test';
$pdo->prepare("INSERT INTO users (full_name,email,password_hash,role) VALUES ('Foreign Branch Manager',?,?, 'BRANCH_MANAGER')")
    ->execute([$foreignManagerEmail, password_hash('ForeignBranch2026!', PASSWORD_DEFAULT)]);
$foreignManagerId = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO user_branch_assignments (user_id,branch_id,is_default) VALUES (?,?,1)')
    ->execute([$foreignManagerId, $otherBranchId]);
fails(
    fn() => staffLoad($pdo, $branchStaff['user_id'], $foreignManagerId),
    'A manager from another branch loaded a foreign staff record by direct ID.',
);
fails(
    fn() => staffUpdate($pdo, $foreignManagerId, $branchStaff['user_id'],
        staffVersion($branchStaffBefore), $branchStaffValues),
    'A manager from another branch updated a foreign staff record by direct ID.',
);
$branchStaffUpdated = array_replace($branchStaffValues, ['full_name' => 'Updated Branch Front Desk']);
staffUpdate(
    $pdo,
    $managerId,
    $branchStaff['user_id'],
    staffVersion($branchStaffBefore),
    $branchStaffUpdated,
);
ensure(
    staffLoad($pdo, $branchStaff['user_id'], $managerId)['full_name'] === 'Updated Branch Front Desk',
    'Branch Manager can update staff inside their branch.',
);
// A Super Admin branch reassignment must immediately remove the old manager's access.
$reassignedValues = array_replace($branchStaffValues, [
    'email' => 'reassigned.staff.' . bin2hex(random_bytes(3)) . '@example.test',
]);
$reassigned = staffCreate($pdo, 1, $reassignedValues);
ensure(staffActivate($pdo, $reassigned['token'], 'ReassignedStaff2026!'),
    'Reassigned staff account activation failed.');
ensure(loginAccount($reassignedValues['email'], 'ReassignedStaff2026!'),
    'Reassigned staff account login failed.');
ensure(currentAccount() !== null, 'Newly activated staff session should be valid before reassignment.');
$reassignedBefore = staffLoad($pdo, $reassigned['user_id'], 1);
$reassignedValues['branches'] = [$otherBranchId];
$reassignedValues['default_branch'] = (string) $otherBranchId;
staffUpdate($pdo, 1, $reassigned['user_id'], staffVersion($reassignedBefore), $reassignedValues);
ensure(currentAccount() === null, 'Branch reassignment must invalidate the existing staff session.');
fails(fn() => staffLoad($pdo, $reassigned['user_id'], $managerId),
    'Former Branch Manager must immediately lose access after staff is reassigned.');
$reassignedBranches = intakeBranches($pdo, $reassigned['user_id']);
ensure(count($reassignedBranches) === 1 && (int) $reassignedBranches[0]['branch_id'] === $otherBranchId,
    'Reassigned staff session must resolve only the new active branch on subsequent requests.');
$roleChangeValues = array_replace($branchStaffValues, [
    'email' => 'role.changed.' . bin2hex(random_bytes(3)) . '@example.test',
]);
$roleChanged = staffCreate($pdo, 1, $roleChangeValues);
ensure(staffActivate($pdo, $roleChanged['token'], 'RoleChangeStaff2026!'),
    'Role-change staff account activation failed.');
ensure(loginAccount($roleChangeValues['email'], 'RoleChangeStaff2026!'),
    'Role-change staff account login failed.');
$roleChangeBefore = staffLoad($pdo, $roleChanged['user_id'], 1);
$roleChangeValues['role'] = 'TECHNICIAN';
staffUpdate($pdo, 1, $roleChanged['user_id'], staffVersion($roleChangeBefore), $roleChangeValues);
ensure(currentAccount() === null, 'Role change must invalidate the existing staff session.');
$branchStaffBefore = staffLoad($pdo, $branchStaff['user_id'], $managerId);
staffChangeAccess(
    $pdo,
    $managerId,
    $branchStaff['user_id'],
    staffVersion($branchStaffBefore),
    'deactivate',
);
ensure(
    (int) staffLoad($pdo, $branchStaff['user_id'], $managerId)['is_active'] === 0,
    'Branch Manager can deactivate staff inside their branch.',
);
fails(fn() => staffLoad($pdo, 1, $managerId), 'Branch Manager cannot manage Super Admin.');
$peerManagerEmail = 'peer.manager.' . bin2hex(random_bytes(3)) . '@example.test';
$pdo->prepare(
    "INSERT INTO users (full_name,email,password_hash,role) VALUES ('Peer Branch Manager',?,?, 'MANAGER')",
)->execute([$peerManagerEmail, password_hash('BranchManager2026!', PASSWORD_DEFAULT)]);
$peerManagerId = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO user_branch_assignments (user_id,branch_id,is_default) VALUES (?,?,1)')
    ->execute([$peerManagerId, $branchId]);
fails(fn() => staffLoad($pdo, $peerManagerId, $managerId),
    'Branch Manager cannot manage another Branch Manager.');


foreach (
    [
        'role' => 'ADMIN',
        'branches' => [9999],
        'default_branch' => '9999',
        'email' => 'bad',
        'full_name' => '',
    ]
    as $key => $bad
) {
    ensure(
        staffValidate($pdo, array_replace($values, [$key => $bad]), 1) !== [],
        'Reject invalid ' . $key,
    );
}
// A late audit failure must not leave a user, assignment or token behind.
$pdo->exec(
    "CREATE TRIGGER test_staff_failure BEFORE INSERT ON audit_events FOR EACH ROW BEGIN IF NEW.action = 'STAFF_CREATED' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Injected staff failure'; END IF; END",
);
try {
    fails(fn() => staffCreate($pdo, 1, $values), 'Audit failure must roll back');
} finally {
    $pdo->exec('DROP TRIGGER test_staff_failure');
}
$find = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
$find->execute([$values['email']]);
ensure((int) $find->fetchColumn() === 0, 'User rollback');
$created = staffCreate($pdo, 1, $values);
$id = $created['user_id'];
$token = $created['token'];
ensure(!loginAccount($values['email'], 'DemoRepair2026!'), 'Unactivated staff cannot log in');
$tokenQuery = $pdo->prepare(
    'SELECT token_hash FROM password_reset_tokens WHERE user_id = ? AND used_at IS NULL',
);
$tokenQuery->execute([$id]);
ensure($tokenQuery->fetchColumn() === hash('sha256', $token), 'Store only token hash');
ensure(
    !completeAdminPasswordReset($token, 'NewStaffPass2026!'),
    'Activation token cannot reset password',
);
ensure(staffActivate($pdo, $token, 'NewStaffPass2026!'), 'Staff activation');
ensure(!staffActivate($pdo, $token, 'NewStaffPass2026!'), 'Activation single use');
ensure(loginAccount($values['email'], 'NewStaffPass2026!'), 'Activated staff login');
ensure(
    accountHome() === 'staff_home.php' &&
        currentAdmin() === null &&
        currentAccount()['role'] === 'TECHNICIAN',
    'Staff cannot become admin',
);
fails(
    fn() => staffCreate($pdo, $id, array_replace($values, ['email' => 'forbidden@example.test'])),
    'Staff cannot create accounts',
);
fails(fn() => staffCreate($pdo, 1, $values), 'Duplicate email must fail');
fails(fn() => staffLoad($pdo, 1, 1), 'Cannot manage administrator');
$before = staffLoad($pdo, $id, 1);
$updated = array_replace($values, ['full_name' => 'Updated Technician']);
staffUpdate($pdo, 1, $id, staffVersion($before), $updated);
fails(fn() => staffUpdate($pdo, 1, $id, staffVersion($before), $values), 'Stale edit rejected');
$before = staffLoad($pdo, $id, 1);
staffChangeAccess($pdo, 1, $id, staffVersion($before), 'deactivate');
ensure(currentAccount() === null, 'Deactivation invalidates staff session');
$before = staffLoad($pdo, $id, 1);
$replacement = staffChangeAccess($pdo, 1, $id, staffVersion($before), 'invite');
$pdo->prepare(
    'UPDATE password_reset_tokens SET expires_at = UTC_TIMESTAMP() - INTERVAL 1 SECOND WHERE user_id = ?',
)->execute([$id]);
ensure(!staffActivate($pdo, $replacement, 'NewStaffPass2026!'), 'Expired activation rejected');
$replacement = staffChangeAccess($pdo, 1, $id, staffVersion(staffLoad($pdo, $id, 1)), 'invite');
$next = staffChangeAccess($pdo, 1, $id, staffVersion(staffLoad($pdo, $id, 1)), 'invite');
ensure(
    !staffActivate($pdo, $replacement, 'NewStaffPass2026!') &&
        staffActivate($pdo, $next, 'NewStaffPass2026!'),
    'Replacement invalidates previous link',
);
// A Branch Manager cannot manage a user shared with an unowned branch.
$scopedId = $managerId;
$shared = staffCreate(
    $pdo,
    1,
    array_replace($values, [
        'email' => 'shared.staff@example.test',
        'branches' => array_map('intval', array_column($branches, 'branch_id')),
    ]),
);
$sharedAssignments = staffLoad($pdo, $shared['user_id'], 1)['assignments'];
ensure(
    count($sharedAssignments) === count($branches) &&
    count(array_filter($sharedAssignments, static fn(array $a): bool => (int) $a['is_default'] === 1)) === 1,
    'Multi-branch staff must retain every assignment and exactly one home branch.',
);
fails(
    fn() => staffLoad($pdo, $shared['user_id'], $scopedId),
    'Branch Manager cannot edit staff shared with an unowned branch',
);
ensure(
    !in_array(
        $shared['user_id'],
        array_map(
            'intval',
            array_column(staffList($pdo, $scopedId, ['q' => 'shared.staff'])['rows'], 'user_id'),
        ),
        true,
    ),
    'Shared account excluded from Branch Manager roster',
);
ensure(
    staffList($pdo, 1, ['q' => '%_notfound'])['total'] === 0,
    'Literal search escapes wildcard characters',
);
// Existing indexes support the roster's filters and bounded page size.
for ($i = 0; $i < 13; $i++) {
    staffCreate(
        $pdo,
        1,
        array_replace($values, [
            'email' => 'paging' . $i . '@example.test',
            'full_name' => 'Paging Staff ' . $i,
        ]),
    );
}
$page = staffList($pdo, 1, ['q' => 'Paging Staff', 'page' => '2']);
ensure(
    $page['total'] === 13 && count($page['rows']) === 3 && $page['from'] === 11 && $page['to'] === 13,
    'Staff pagination',
);
// Active staff can reset passwords; password changes invalidate earlier sessions.
startAppSession();
ensure(loginAccount($values['email'], 'NewStaffPass2026!'), 'Reactivated staff login');
$reset = bin2hex(random_bytes(32));
$pdo->prepare(
    'INSERT INTO password_reset_tokens (user_id,token_hash,expires_at,created_at) VALUES (?,?,UTC_TIMESTAMP()+INTERVAL 30 MINUTE,UTC_TIMESTAMP())',
)->execute([$id, hash('sha256', $reset)]);
ensure(!staffActivate($pdo, $reset, 'ChangedStaff2026!'), 'Reset token cannot activate an account');
ensure(completeAdminPasswordReset($reset, 'ChangedStaff2026!'), 'Staff password reset works');
ensure(currentAccount() === null, 'Password reset invalidates earlier session');
echo "PASS: staff validation, rollback, activation, token separation/reuse/expiry, permissions, stale edits, disable, scoped listing, paging and staff recovery.\n";
