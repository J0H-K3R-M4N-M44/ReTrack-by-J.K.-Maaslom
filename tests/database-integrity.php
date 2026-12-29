<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/../app/db.php';

function databaseIntegrityAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$pdo = getPDO();
$database = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
databaseIntegrityAssert(
    preg_match('/^repairtrack_test_[a-z0-9_]+$/', $database) === 1,
    'Fresh-schema integrity checks require a dedicated disposable database.',
);

$tableCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'",
)->fetchColumn();
databaseIntegrityAssert($tableCount >= 40, 'Fresh schema is incomplete; expected the full application table set.');

$nonInnoDb = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' AND ENGINE <> 'InnoDB'",
)->fetchColumn();
databaseIntegrityAssert($nonInnoDb === 0, 'Every application table must use InnoDB for transactional and FK guarantees.');

$foreignKeys = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE()",
)->fetchColumn();
$uniqueKeys = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.STATISTICS
     WHERE TABLE_SCHEMA = DATABASE() AND NON_UNIQUE = 0",
)->fetchColumn();
databaseIntegrityAssert($foreignKeys >= 20, 'Fresh schema is missing expected foreign-key constraints.');
databaseIntegrityAssert($uniqueKeys >= 20, 'Fresh schema is missing expected primary/unique constraints.');

$schemaMigrationsPresent = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'schema_migrations'",
)->fetchColumn();
databaseIntegrityAssert($schemaMigrationsPresent === 1, 'Fresh schema is missing schema_migrations ledger table.');

$deadTablesPresent = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME IN ('mock_notification_log', 'ticket_correction_notes', 'ticket_intake_gate_events', 'ticket_operational_events', 'stock_quarantine_dispositions', 'delivery_remittance_resolutions', 'ticket_device_photos', 'stock_transfer_evidence', 'repair_quote_decisions', 'stock_transfer_loss_cases', 'stock_transfer_recoveries')",
)->fetchColumn();
databaseIntegrityAssert($deadTablesPresent === 0, 'Removed/consolidated legacy tables should not exist in fresh schema.');

$legacyTimestampCols = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND DATA_TYPE = 'timestamp'",
)->fetchColumn();
databaseIntegrityAssert($legacyTimestampCols === 0, "Expected 0 TIMESTAMP columns after UTC DATETIME standardization, found $legacyTimestampCols.");

$implicitFkIndexes = (int) $pdo->query(
    "SELECT COUNT(*) FROM (
       SELECT DISTINCT s.TABLE_NAME, s.INDEX_NAME
       FROM information_schema.STATISTICS s
       JOIN information_schema.TABLE_CONSTRAINTS tc
         ON tc.CONSTRAINT_SCHEMA = s.TABLE_SCHEMA
        AND tc.TABLE_NAME = s.TABLE_NAME
        AND tc.CONSTRAINT_NAME = s.INDEX_NAME
        AND tc.CONSTRAINT_TYPE = 'FOREIGN KEY'
       WHERE s.TABLE_SCHEMA = DATABASE()
     ) implicit_fk_idx",
)->fetchColumn();
databaseIntegrityAssert($implicitFkIndexes === 0, "Expected 0 implicit-only FK indexes in fresh schema, found $implicitFkIndexes.");

$code = 'CI-' . strtoupper(bin2hex(random_bytes(5)));
$branch = $pdo->prepare('INSERT INTO branches (branch_code, branch_name) VALUES (?, ?)');
$branch->execute([$code, 'Synthetic integrity branch']);
$branchId = (int) $pdo->lastInsertId();

$duplicateRejected = false;
try {
    $branch->execute([$code, 'Duplicate synthetic branch']);
} catch (PDOException $error) {
    $duplicateRejected = (string) ($error->errorInfo[0] ?? $error->getCode()) === '23000';
}
databaseIntegrityAssert($duplicateRejected, 'Duplicate branch code was not rejected by the unique constraint.');
databaseIntegrityAssert(
    (int) $pdo->query('SELECT COUNT(*) FROM branches WHERE branch_code = ' . $pdo->quote($code))->fetchColumn() === 1,
    'Duplicate branch attempt changed the branch row count.',
);

$email = 'unique-' . strtolower(bin2hex(random_bytes(6))) . '@example.test';
$userInsert = $pdo->prepare(
    'INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)',
);
$userInsert->execute([
    'Synthetic uniqueness user',
    $email,
    password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
    'FRONT_DESK',
]);
$emailDuplicateRejected = false;
try {
    $userInsert->execute([
        'Duplicate synthetic user',
        $email,
        password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
        'FRONT_DESK',
    ]);
} catch (PDOException $error) {
    $emailDuplicateRejected = (string) ($error->errorInfo[0] ?? $error->getCode()) === '23000';
}
databaseIntegrityAssert($emailDuplicateRejected, 'Duplicate account email was not rejected by the unique constraint.');
databaseIntegrityAssert(
    (int) $pdo->query('SELECT COUNT(*) FROM users WHERE email = ' . $pdo->quote($email))->fetchColumn() === 1,
    'Duplicate email attempt changed the account row count.',
);

$fkRejected = false;
try {
    $pdo->prepare(
        'INSERT INTO user_branch_assignments (user_id, branch_id) VALUES (?, ?)',
    )->execute(['18446744073709550000', $branchId]);
} catch (PDOException $error) {
    $fkRejected = (string) ($error->errorInfo[0] ?? $error->getCode()) === '23000';
}
databaseIntegrityAssert($fkRejected, 'Invalid user/branch reference was not rejected by a foreign key.');

$rollbackCode = $code . '-RB';
$pdo->beginTransaction();
try {
    $pdo->prepare('INSERT INTO branches (branch_code, branch_name) VALUES (?, ?)')->execute([
        $rollbackCode,
        'Synthetic transaction rollback branch',
    ]);
    $pdo->prepare(
        'INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)',
    )->execute([
        'Synthetic rollback user',
        strtolower($rollbackCode) . '@example.test',
        password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
        'FRONT_DESK',
    ]);
    $userId = (int) $pdo->lastInsertId();
    // Force a real FK failure after both parent rows have been inserted.
    $pdo->prepare(
        'INSERT INTO user_branch_assignments (user_id, branch_id) VALUES (?, ?)',
    )->execute([$userId, '18446744073709550001']);
    $pdo->commit();
    throw new RuntimeException('Injected FK failure unexpectedly committed.');
} catch (PDOException $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    databaseIntegrityAssert(
        (string) ($error->errorInfo[0] ?? $error->getCode()) === '23000',
        'Transaction failed for an unexpected database error.',
    );
}
databaseIntegrityAssert(
    (int) $pdo->query('SELECT COUNT(*) FROM branches WHERE branch_code = ' . $pdo->quote($rollbackCode))->fetchColumn() === 0,
    'Branch row survived a failed multi-table transaction.',
);
databaseIntegrityAssert(
    (int) $pdo->query('SELECT COUNT(*) FROM users WHERE email = ' . $pdo->quote(strtolower($rollbackCode) . '@example.test'))->fetchColumn() === 0,
    'User row survived a failed multi-table transaction.',
);

$triggerNames = $pdo->query(
    "SELECT TRIGGER_NAME FROM information_schema.TRIGGERS
     WHERE TRIGGER_SCHEMA = DATABASE()
       AND TRIGGER_NAME IN ('trg_audit_events_no_update', 'trg_audit_events_no_delete')",
)->fetchAll(PDO::FETCH_COLUMN);
sort($triggerNames);
databaseIntegrityAssert(
    $triggerNames === ['trg_audit_events_no_delete', 'trg_audit_events_no_update'],
    'Fresh schema is missing audit immutability triggers.',
);

$pdo->prepare(
    "INSERT INTO audit_events
     (actor_type, actor_user_id, entity_type, entity_id, action, created_at)
     VALUES ('SYSTEM', NULL, 'ci_integrity', 1, 'FRESH_SCHEMA_AUDIT_IMMUTABILITY', UTC_TIMESTAMP())",
)->execute();
$auditId = (int) $pdo->lastInsertId();
$auditUpdateRejected = false;
try {
    $pdo->prepare('UPDATE audit_events SET action = ? WHERE audit_event_id = ?')
        ->execute(['MUTATED', $auditId]);
} catch (PDOException $error) {
    $auditUpdateRejected = (string) ($error->errorInfo[0] ?? $error->getCode()) === '45000';
}
databaseIntegrityAssert($auditUpdateRejected, 'Fresh-schema audit UPDATE trigger did not reject mutation.');

$auditDeleteRejected = false;
try {
    $pdo->prepare('DELETE FROM audit_events WHERE audit_event_id = ?')->execute([$auditId]);
} catch (PDOException $error) {
    $auditDeleteRejected = (string) ($error->errorInfo[0] ?? $error->getCode()) === '45000';
}
databaseIntegrityAssert($auditDeleteRejected, 'Fresh-schema audit DELETE trigger did not reject deletion.');
$preserved = $pdo->prepare('SELECT action FROM audit_events WHERE audit_event_id = ?');
$preserved->execute([$auditId]);
databaseIntegrityAssert(
    $preserved->fetchColumn() === 'FRESH_SCHEMA_AUDIT_IMMUTABILITY',
    'Fresh-schema audit event changed after rejected mutation attempts.',
);

echo "PASS: fresh schema ($tableCount tables), InnoDB engines, FK/unique constraints, injected transaction rollback and append-only audit triggers.\n";
