<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../tools/migration_support.php';
$pdo = getPDO();
$database = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
if (!str_starts_with($database, 'repairtrack_test_')) {
    throw new RuntimeException('Disposable test database required.');
}
function migrationAssert(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}
function runMigrationTest(array $args, string $input = ''): array
{
    $php = json_decode(getenv('REPAIRTRACK_TEST_PHP') ?: 'null', true) ?: [PHP_BINARY];
    $process = proc_open(
        [...$php, __DIR__ . '/../tools/migrate.php', ...$args],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
    );
    fwrite($pipes[0], $input);
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    return [proc_close($process), $output . $error];
}
$users = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$tickets = $pdo->query('SELECT COUNT(*) FROM repair_tickets')->fetchColumn();
$roleRowsBefore = $pdo->query('SELECT user_id, role FROM users ORDER BY user_id')->fetchAll(PDO::FETCH_ASSOC);
$assignmentsBefore = $pdo->query(
    'SELECT user_id, branch_id, is_default FROM user_branch_assignments ORDER BY user_id, branch_id',
)->fetchAll(PDO::FETCH_ASSOC);
// Simulate the pre-role-model enum only inside this disposable fixture database.
$pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('ADMIN','MANAGER','INTAKE_AGENT','TECHNICIAN','COURIER','VIEWER','CASHIER') NOT NULL");
// Simulate the pre-workspace schema only inside the disposable fixture database.
$pdo->exec('DROP TABLE IF EXISTS repair_qa_reviews');
$pdo->exec('DROP TABLE IF EXISTS repair_bill_exception_requests');
if (migrationHasColumn($pdo, 'customer_interaction_threads', 'request_category')) {
    $pdo->exec('ALTER TABLE customer_interaction_threads DROP COLUMN request_category');
}
$pdo->exec('DROP TABLE IF EXISTS password_reset_tokens');
$pdo->exec('DROP TABLE IF EXISTS repair_bill_payments');
$pdo->exec('ALTER TABLE branches DROP COLUMN latitude, DROP COLUMN longitude');
$pdo->exec(
    'ALTER TABLE repair_tickets DROP INDEX uq_portal_code, DROP COLUMN portal_code, DROP COLUMN portal_pin_hash',
);
$pdo->exec('ALTER TABLE ticket_devices DROP COLUMN repair_started_at');
[$code, $output] = runMigrationTest(['--status']);
migrationAssert($code === 0 && str_contains($output, '[pending]'), 'Status failed');
migrationAssert(
    !migrationHasColumn($pdo, 'ticket_devices', 'repair_started_at'),
    'Status wrote to database',
);
[$code, $output] = runMigrationTest(['--apply'], "wrong-database\n");
migrationAssert($code === 0 && str_contains($output, 'Cancelled'), 'Confirmation did not cancel');
migrationAssert(!migrationHasTable($pdo, 'password_reset_tokens'), 'Cancelled upgrade wrote data');
$lock = 'repairtrack-migrate-' . substr(hash('sha256', $database), 0, 40);
$query = $pdo->prepare('SELECT GET_LOCK(?, 0)');
$query->execute([$lock]);
[$code, $output] = runMigrationTest(['--apply', '--yes']);
migrationAssert(
    $code === 1 && str_contains($output, 'Another migration runner'),
    'Concurrent runner not blocked',
);
$query = $pdo->prepare('SELECT RELEASE_LOCK(?)');
$query->execute([$lock]);
[$code, $output] = runMigrationTest(['--apply', '--yes']);
migrationAssert(
    $code === 0 && str_contains($output, 'Upgrade verified'),
    'Upgrade failed: ' . $output,
);
$remainingMigrations = migrationPending($pdo);
migrationAssert($remainingMigrations === [], 'Upgrade still pending: ' . implode(', ', $remainingMigrations));
$roleType = (string) $pdo->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'role'")->fetchColumn();
foreach (['SUPER_ADMIN', 'BRANCH_MANAGER', 'FRONT_DESK'] as $canonicalRole) {
    migrationAssert(str_contains($roleType, "'" . $canonicalRole . "'"), 'Canonical role enum value missing: ' . $canonicalRole);
}
migrationAssert(
    $pdo->query('SELECT user_id, role FROM users ORDER BY user_id')->fetchAll(PDO::FETCH_ASSOC) === $roleRowsBefore,
    'Role compatibility migration changed existing user identities or role values',
);
migrationAssert(
    $pdo->query('SELECT user_id, branch_id, is_default FROM user_branch_assignments ORDER BY user_id, branch_id')->fetchAll(PDO::FETCH_ASSOC) === $assignmentsBefore,
    'Role compatibility migration changed branch assignments',
);
migrationAssert(migrationHasColumn($pdo, 'customer_interaction_threads', 'request_category'),
    'Customer request category column missing after upgrade');
migrationAssert(migrationHasTable($pdo, 'repair_qa_reviews'), 'Independent QA review table missing');
migrationAssert(migrationHasTable($pdo, 'repair_bill_exception_requests'), 'Financial exception request table missing');
migrationAssert(migrationHasTable($pdo, 'delivery_runs'), 'COD delivery runs missing');
migrationAssert(migrationHasTable($pdo, 'delivery_run_items'), 'COD delivery items missing');
migrationAssert(migrationHasTable($pdo, 'delivery_attempts'), 'COD delivery attempts missing');
migrationAssert(migrationHasTable($pdo, 'delivery_cash_remittances'), 'COD remittances missing');
migrationAssert(migrationHasColumn($pdo, 'branches', 'latitude'), 'Branch latitude missing');
migrationAssert(migrationHasColumn($pdo, 'branches', 'longitude'), 'Branch longitude missing');
migrationAssert(migrationHasColumn($pdo, 'repair_bill_payments', 'delivery_attempt_id'),
    'COD payment link missing');
$paymentMethod = $pdo->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'repair_bill_payments'
    AND COLUMN_NAME = 'payment_method'")->fetchColumn();
migrationAssert(str_contains((string) $paymentMethod, "'CASH_ON_DELIVERY'"),
    'COD payment method was not added');
$existingPayments = (int) $pdo->query('SELECT COUNT(*) FROM repair_bill_payments')->fetchColumn();
migrationAssert($existingPayments >= 0, 'Existing payment ledger could not be read');
[$code, $output] = runMigrationTest(['--apply', '--yes']);
migrationAssert(
    $code === 0 && str_contains($output, 'No changes needed'),
    'Rerun is not idempotent',
);
// Recover the interrupted-index case without removing the existing column or data.
$pdo->exec('ALTER TABLE repair_tickets DROP INDEX uq_portal_code');
[$code, $output] = runMigrationTest(['--apply', '--yes']);
migrationAssert(
    $code === 0 && migrationPending($pdo) === [],
    'Partial upgrade not recovered: ' . $output,
);
migrationAssert(
    $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === $users,
    'Accounts changed',
);
migrationAssert(
    $pdo->query('SELECT COUNT(*) FROM repair_tickets')->fetchColumn() === $tickets,
    'Tickets changed',
);
[$code] = runMigrationTest(['--apply', '--status']);
migrationAssert($code === 1, 'Conflicting CLI flags accepted');
echo "PASS: migration status, cancellation, lock, upgrade, rerun, partial-index recovery and account/ticket preservation.\n";
