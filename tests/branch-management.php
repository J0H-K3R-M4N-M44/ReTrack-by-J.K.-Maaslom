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
$fixture = json_decode(file_get_contents(__DIR__ . '/console-fixture.json'), true, 512, JSON_THROW_ON_ERROR);
$adminId = (int)$fixture['accounts']['ADMIN']['user_id'];
$code = 'QA-' . strtoupper(bin2hex(random_bytes(4)));
$values = branchReadValues([
    'branch_code' => strtolower($code),
    'branch_name' => 'Browser Acceptance Branch',
    'address' => 'Sogod, Southern Leyte',
    'phone' => '+63 900 000 0000',
    'email' => 'branch@example.test',
]);
branchCheck($values['branch_code'] === $code, 'Branch code normalization failed.');
branchCheck(branchValidate($pdo, $values) === [], 'Valid branch profile rejected.');
foreach ([
    ['branch_code' => 'x'],
    ['branch_code' => 'BAD/CODE'],
    ['branch_name' => ''],
    ['email' => 'not-an-email'],
] as $bad) {
    branchCheck(branchValidate($pdo, array_replace($values, $bad)) !== [], 'Invalid branch profile accepted.');
}
$locationId = branchSave($pdo, $adminId, 0, '', $values);
$created = branchLoad($pdo, $locationId ?: (int)$pdo->lastInsertId());
$branchId = (int)$pdo->query("SELECT branch_id FROM branches WHERE branch_code=" . $pdo->quote($code))->fetchColumn();
branchCheck($branchId > 0, 'Branch was not created.');
$created = branchLoad($pdo, $branchId);
branchCheck($created['branch_name'] === $values['branch_name'], 'Created branch values differ.');
$version = (string)$created['updated_at'];
$updated = array_replace($values, ['branch_name' => 'Updated Acceptance Branch']);
branchSave($pdo, $adminId, $branchId, $version, $updated);
$after = branchLoad($pdo, $branchId);
branchCheck($after['branch_name'] === 'Updated Acceptance Branch', 'Branch update failed.');
branchReject(
    fn() => branchSave($pdo, $adminId, $branchId, $version, $values),
    'Stale branch update was accepted.'
);
$version = (string)$after['updated_at'];
branchSetActive($pdo, $adminId, $branchId, $version, false);
$inactive = branchLoad($pdo, $branchId);
branchCheck((int)$inactive['is_active'] === 0, 'Branch deactivation failed.');
branchSetActive($pdo, $adminId, $branchId, (string)$inactive['updated_at'], true);
$active = branchLoad($pdo, $branchId);
branchCheck((int)$active['is_active'] === 1, 'Branch reactivation failed.');
$duplicate = array_replace($values, ['branch_code' => $code]);
branchReject(fn() => branchSave($pdo, $adminId, 0, '', $duplicate), 'Duplicate branch code accepted.');
$audit = $pdo->prepare("SELECT COUNT(*) FROM audit_events WHERE entity_type='branch' AND entity_id=? AND actor_user_id=?");
$audit->execute([$branchId, $adminId]);
branchCheck((int)$audit->fetchColumn() >= 4, 'Branch create/update/active audit history missing.');
$listed = branchList($pdo);
branchCheck(in_array($branchId, array_map('intval', array_column($listed, 'branch_id')), true), 'Branch missing from directory.');
echo "PASS: branch profile validation, create/update, stale-write rejection, deactivate/reactivate and audit history.\n";
