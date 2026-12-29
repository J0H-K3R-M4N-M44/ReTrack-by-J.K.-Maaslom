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
$approvedDatabase = trim((string) (getenv('REPAIRTRACK_MIGRATION_TEST_DATABASE') ?: ''));
if (
    $approvedDatabase === '' ||
    !preg_match('/^repairtrack_test_[a-z0-9_]+$/D', $database) ||
    !hash_equals($approvedDatabase, $database)
) {
    throw new RuntimeException(
        'Migration test refused. This test destructively rewrites schema fixtures and requires ' .
        'REPAIRTRACK_MIGRATION_TEST_DATABASE to exactly match a separately provisioned disposable database. ' .
        'Database-name prefix alone is not sufficient authorization.',
    );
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
// Recreate the previous enum inside this disposable fixture to exercise the additive upgrade.
$pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('ADMIN','MANAGER','INTAKE_AGENT','TECHNICIAN','COURIER','VIEWER','CASHIER') NOT NULL");
// Simulate the pre-workspace schema only inside the disposable fixture database.
$pdo->exec('ALTER TABLE customer_interaction_threads DROP COLUMN response_state');
$pdo->exec('ALTER TABLE customer_interaction_messages DROP COLUMN visibility');
$pdo->exec('DROP TABLE IF EXISTS mail_delivery_queue');
$pdo->exec('DROP TABLE IF EXISTS customer_interaction_reads');
$pdo->exec('DROP TABLE IF EXISTS repair_qa_reviews');
if (migrationHasColumn($pdo, 'customer_interaction_threads', 'request_category')) {
    $pdo->exec('ALTER TABLE customer_interaction_threads DROP COLUMN request_category');
}
$pdo->exec('DROP TABLE IF EXISTS password_reset_tokens');
$pdo->exec('DROP TABLE IF EXISTS repair_bill_exception_requests');
$pdo->exec('ALTER TABLE repair_tickets DROP FOREIGN KEY fk_ticket_terms_version, DROP INDEX idx_fk_ticket_terms_version, DROP COLUMN terms_version_id');
$pdo->exec('DROP TABLE IF EXISTS intake_terms_versions');
$pdo->exec('DROP TABLE IF EXISTS shop_settings');
$pdo->exec('DROP TABLE IF EXISTS device_catalog');
$pdo->exec('DROP TABLE IF EXISTS schema_migrations');
$pdo->exec('ALTER TABLE branches MODIFY COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
$pdo->exec('DROP TRIGGER IF EXISTS trg_audit_events_no_update');
$pdo->exec('DROP TRIGGER IF EXISTS trg_audit_events_no_delete');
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
migrationAssert(migrationPending($pdo) === [], 'Upgrade still pending');
migrationAssert(migrationHasTable($pdo, 'schema_migrations'), 'schema_migrations ledger missing after upgrade');
$recordedHardening = (int) $pdo->query(
    "SELECT COUNT(*) FROM schema_migrations WHERE migration_name = 'schema_hardening_v2.sql'",
)->fetchColumn();
migrationAssert($recordedHardening === 1, 'schema_hardening_v2.sql was not recorded in schema_migrations');
$tsRemaining = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND DATA_TYPE = 'timestamp'",
)->fetchColumn();
migrationAssert($tsRemaining === 0, "Expected 0 TIMESTAMP columns after migration, found $tsRemaining");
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
migrationAssert(migrationHasTable($pdo, 'customer_interaction_reads'),
    'Per-user customer conversation read table missing after upgrade');
migrationAssert(migrationHasTable($pdo, 'mail_delivery_queue'),
    'Durable mail delivery queue missing after upgrade');
migrationAssert(migrationHasColumn($pdo, 'customer_interaction_threads', 'response_state'),
    'Independent conversation response state missing after upgrade');
migrationAssert(migrationHasColumn($pdo, 'customer_interaction_messages', 'visibility'),
    'Customer/internal message visibility missing after upgrade');
$pdo->exec("ALTER TABLE customer_interaction_threads
    MODIFY response_state ENUM('NEW','IN_REVIEW','WAITING_CUSTOMER','RESOLVED') NOT NULL DEFAULT 'NEW'");
migrationAssert(
    in_array('customer_interaction_waiting_internal_state.sql', migrationPending($pdo), true),
    'Legacy response-state enum was not detected for internal coordination upgrade',
);
[$code, $output] = runMigrationTest(['--apply', '--yes']);
migrationAssert($code === 0 && str_contains($output, 'Upgrade verified'),
    'Internal coordination response-state migration failed: ' . $output);
migrationAssert(
    str_contains((string) migrationColumnType($pdo, 'customer_interaction_threads', 'response_state'), "'WAITING_INTERNAL'"),
    'WAITING_INTERNAL response state missing after enum upgrade',
);
migrationAssert(migrationHasTable($pdo, 'repair_qa_reviews'), 'Independent QA review table missing');
migrationAssert(migrationHasTable($pdo, 'repair_bill_exception_requests'), 'Financial exception request table missing after upgrade');
$auditTriggers = $pdo->query("SELECT TRIGGER_NAME FROM information_schema.TRIGGERS
    WHERE TRIGGER_SCHEMA = DATABASE()
      AND TRIGGER_NAME IN ('trg_audit_events_no_update','trg_audit_events_no_delete')")
    ->fetchAll(PDO::FETCH_COLUMN);
sort($auditTriggers);
migrationAssert($auditTriggers === ['trg_audit_events_no_delete','trg_audit_events_no_update'],
    'Audit append-only triggers missing after upgrade');
$pdo->prepare("INSERT INTO audit_events
    (actor_type, actor_user_id, entity_type, entity_id, action, created_at)
    VALUES ('SYSTEM', NULL, 'migration_test', 1, 'AUDIT_IMMUTABILITY_TEST', UTC_TIMESTAMP())")->execute();
$auditTestId = (int) $pdo->lastInsertId();
$updateBlocked = false;
try {
    $pdo->prepare('UPDATE audit_events SET action = ? WHERE audit_event_id = ?')
        ->execute(['ALTERED', $auditTestId]);
} catch (PDOException $error) {
    $updateBlocked = (string) ($error->errorInfo[0] ?? $error->getCode()) === '45000';
}
migrationAssert($updateBlocked, 'Audit UPDATE was not rejected by the database trigger');
$deleteBlocked = false;
try {
    $pdo->prepare('DELETE FROM audit_events WHERE audit_event_id = ?')->execute([$auditTestId]);
} catch (PDOException $error) {
    $deleteBlocked = (string) ($error->errorInfo[0] ?? $error->getCode()) === '45000';
}
migrationAssert($deleteBlocked, 'Audit DELETE was not rejected by the database trigger');
$preservedAudit = $pdo->prepare('SELECT action FROM audit_events WHERE audit_event_id = ?');
$preservedAudit->execute([$auditTestId]);
migrationAssert($preservedAudit->fetchColumn() === 'AUDIT_IMMUTABILITY_TEST',
    'Audit event changed despite append-only guards');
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
// Representative legacy profile B: a partially rolled-out release missing
// independent QA and maker/checker schema additions. This is a second upgrade
// path, not merely a rerun of the fully upgraded schema.
$pdo->prepare("INSERT INTO audit_events
    (actor_type, actor_user_id, entity_type, entity_id, action, created_at)
    VALUES ('SYSTEM', NULL, 'migration_test', 2, 'LEGACY_PROFILE_B_SENTINEL', UTC_TIMESTAMP())")->execute();
$legacyAuditCount = (int) $pdo->query('SELECT COUNT(*) FROM audit_events')->fetchColumn();
$pdo->exec('DROP TABLE repair_qa_reviews');
$pdo->exec('DROP TABLE repair_bill_exception_requests');
$pdo->exec('DROP TRIGGER trg_audit_events_no_update');
$pdo->exec('DROP TRIGGER trg_audit_events_no_delete');
$profileBPending = migrationPending($pdo);
migrationAssert(
    in_array('repair_qa.sql', $profileBPending, true) &&
    in_array('financial_exception_approvals.sql', $profileBPending, true) &&
    in_array('audit_events_append_only.sql', $profileBPending, true),
    'Second legacy profile was not detected completely',
);
[$code, $output] = runMigrationTest(['--apply', '--yes']);
migrationAssert(
    $code === 0 && migrationPending($pdo) === [],
    'Second legacy profile upgrade failed: ' . $output,
);
migrationAssert(
    (int) $pdo->query('SELECT COUNT(*) FROM audit_events')->fetchColumn() === $legacyAuditCount,
    'Second legacy profile upgrade changed historical audit row count',
);
$legacySentinel = $pdo->query("SELECT COUNT(*) FROM audit_events WHERE action='LEGACY_PROFILE_B_SENTINEL'")->fetchColumn();
migrationAssert((int) $legacySentinel === 1, 'Second legacy profile lost its historical audit sentinel');
$profileBTriggers = $pdo->query("SELECT COUNT(*) FROM information_schema.TRIGGERS
    WHERE TRIGGER_SCHEMA = DATABASE()
      AND TRIGGER_NAME IN ('trg_audit_events_no_update','trg_audit_events_no_delete')")->fetchColumn();
migrationAssert((int) $profileBTriggers === 2, 'Second legacy profile did not restore both audit triggers');
[$code, $output] = runMigrationTest(['--apply', '--yes']);
migrationAssert($code === 0 && str_contains($output, 'No changes needed'),
    'Second legacy profile rerun is not idempotent');

[$code] = runMigrationTest(['--apply', '--status']);
migrationAssert($code === 1, 'Conflicting CLI flags accepted');
echo "PASS: migration status, cancellation, lock, upgrade, rerun, partial-index recovery and account/ticket preservation.\n";
