<?php
declare(strict_types=1);

/**
 * Build the complete synthetic RepairTrack demo database.
 *
 * Safety contract:
 * - CLI only.
 * - The target database name is fixed to repairtrack_demo.
 * - Uses the separately configured setup account; never falls back to app credentials.
 * - Refuses to seed any database containing rows.
 * - Never drops, truncates, or resets a database.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/../app/db.php';

const DEMO_DATABASE = 'repairtrack_demo';

function demoUsage(): void
{
    fwrite(STDOUT, "RepairTrack synthetic demo database\n\n");
    fwrite(STDOUT, "Usage: php tools/seed.php\n");
    fwrite(STDOUT, "       php tools/seed_demo.php\n\n");
    fwrite(STDOUT, "Creates schema + synthetic rows in the fixed repairtrack_demo database,\n");
    fwrite(STDOUT, "then runs integrity, extended relationship and constraint checks.\n\n");
    fwrite(STDOUT, "No reset/drop/overwrite option exists. Existing rows cause a safe refusal.\n");
    fwrite(STDOUT, "Requires setup_username and setup_password in config/config.php.\n");
}

function demoStripSqlComment(string $line): string
{
    $quote = null;
    $length = strlen($line);
    for ($i = 0; $i < $length; $i++) {
        $char = $line[$i];
        if ($quote !== null) {
            if ($char === chr(92) && $quote !== chr(96)) {
                $i++;
                continue;
            }
            if ($char === $quote) {
                if ($quote !== chr(96) && ($line[$i + 1] ?? '') === $quote) {
                    $i++;
                    continue;
                }
                $quote = null;
            }
            continue;
        }
        if ($char === "'" || $char === '"' || $char === chr(96)) {
            $quote = $char;
            continue;
        }
        if ($char === '#' || ($char === '-' && ($line[$i + 1] ?? '') === '-' &&
            (($line[$i + 2] ?? '') === '' || ctype_space($line[$i + 2])))) {
            return substr($line, 0, $i);
        }
    }
    return $line;
}

/**
 * Execute trusted repository SQL files one statement at a time.
 * Supports Workbench DELIMITER directives and stored procedures.
 */
function demoRunSqlFile(PDO $pdo, string $path, bool $validateResults = false): int
{
    $lines = file($path);
    if ($lines === false) {
        throw new RuntimeException('Cannot read SQL fixture: ' . basename($path));
    }

    $delimiter = ';';
    $statement = '';
    $passed = 0;

    $execute = static function (string $sql) use ($pdo, $validateResults, &$passed): void {
        $query = $pdo->query($sql);
        if (!$query instanceof PDOStatement) {
            return;
        }
        do {
            if ($query->columnCount() > 0) {
                while (($row = $query->fetch(PDO::FETCH_ASSOC)) !== false) {
                    if (!$validateResults) {
                        continue;
                    }
                    if (array_key_exists('violations', $row) && (int) $row['violations'] !== 0) {
                        throw new RuntimeException(
                            'Integrity check failed: ' . (string) ($row['check_name'] ?? 'unknown check') .
                            ' (' . (int) $row['violations'] . ' violations).',
                        );
                    }
                    if (isset($row['result']) && strtoupper((string) $row['result']) === 'FAIL') {
                        throw new RuntimeException(
                            'SQL validation failed: ' . (string) ($row['test_name'] ?? 'unnamed check'),
                        );
                    }
                    $expectedKey = array_key_exists('initial_expected_rows', $row)
                        ? 'initial_expected_rows'
                        : (array_key_exists('expected_rows', $row) ? 'expected_rows' : null);
                    if (array_key_exists('actual_rows', $row) && $expectedKey !== null &&
                        (int) $row['actual_rows'] !== (int) $row[$expectedKey]) {
                        throw new RuntimeException(
                            'Fixture row-count mismatch for ' . (string) $row['table_name'] .
                            ': expected ' . (int) $row[$expectedKey] .
                            ', found ' . (int) $row['actual_rows'] . '.',
                        );
                    }
                    if (array_key_exists('violations', $row) ||
                        array_key_exists('actual_rows', $row) ||
                        (isset($row['result']) && strtoupper((string) $row['result']) === 'PASS')) {
                        $passed++;
                    }
                }
            }
        } while ($query->nextRowset());
        $query->closeCursor();
    };

    foreach ($lines as $line) {
        $line = demoStripSqlComment($line);
        $trimmed = trim($line);
        if ($trimmed === '') {
            continue;
        }
        if (preg_match('/^DELIMITER\s+(\S+)$/i', $trimmed, $match)) {
            if (trim($statement) !== '') {
                throw new RuntimeException('Unexpected DELIMITER inside a SQL statement in ' . basename($path));
            }
            $delimiter = $match[1];
            continue;
        }

        $statement .= $line;
        if (str_ends_with(rtrim($statement), $delimiter)) {
            $sql = substr(rtrim($statement), 0, -strlen($delimiter));
            if (trim($sql) !== '') {
                $execute($sql);
            }
            $statement = '';
        }
    }

    if (trim($statement) !== '') {
        throw new RuntimeException('Unterminated SQL in ' . basename($path));
    }
    return $passed;
}

/** Refuse before schema SQL can modify an existing demo database. */
function demoAssertTargetDatabaseAbsent(PDO $pdo): void
{
    $query = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?',
    );
    $query->execute([DEMO_DATABASE]);
    if ((int) $query->fetchColumn() !== 0) {
        throw new RuntimeException(
            'Seed refused: the dedicated demo database already exists. No schema or rows were changed. ' .
            'Inspect it first; this seeder will not reuse, repair, overwrite or remove an existing database.',
        );
    }
}

/** Refuse to seed any existing table that already contains records. */
function demoAssertDatabaseEmpty(PDO $pdo): int
{
    $tables = $pdo->query(
        "SELECT TABLE_NAME FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'
         ORDER BY TABLE_NAME",
    )->fetchAll(PDO::FETCH_COLUMN);

    if (!$tables) {
        throw new RuntimeException('The demo schema was not created; no base tables were found.');
    }

    foreach ($tables as $table) {
        $identifier = str_replace('`', '``', (string) $table);
        $hasRows = $pdo->query("SELECT 1 FROM `{$identifier}` LIMIT 1")->fetchColumn();
        if ($hasRows !== false) {
            throw new RuntimeException(
                'Seed refused: repairtrack_demo is not empty (table ' . (string) $table .
                ' contains data). No rows were changed. Use a new disposable database for a fresh demo.',
            );
        }
    }
    return count($tables);
}

try {
    $arguments = array_slice($argv, 1);
    if (in_array('--help', $arguments, true) || in_array('-h', $arguments, true)) {
        demoUsage();
        exit(0);
    }
    if ($arguments !== []) {
        throw new InvalidArgumentException('Unknown option: ' . implode(' ', $arguments));
    }
    if (!extension_loaded('pdo_mysql')) {
        throw new RuntimeException('Enable pdo_mysql in the PHP CLI used by XAMPP.');
    }

    // getSetupPDO() deliberately does not use the configured application database
    // and has no fallback to the application runtime account.
    $pdo = getSetupPDO();
    // Check before executing CREATE DATABASE / CREATE TABLE IF NOT EXISTS.
    // An existing database is never modified by an attempted fresh seed.
    demoAssertTargetDatabaseAbsent($pdo);
    $schemaPath = __DIR__ . '/../tests/fixtures/demo/create_demo_database.sql';
    $seedPath = __DIR__ . '/../tests/fixtures/demo/seed_demo.sql';

    fwrite(STDOUT, "[1/5] Creating the isolated demo schema...\n");
    demoRunSqlFile($pdo, $schemaPath);
    $selectedDatabase = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($selectedDatabase !== DEMO_DATABASE) {
        throw new RuntimeException(
            'Safety stop: schema selected ' . ($selectedDatabase !== '' ? $selectedDatabase : '(no database)') .
            ', expected ' . DEMO_DATABASE . '.',
        );
    }

    $tableCount = demoAssertDatabaseEmpty($pdo);
    fwrite(STDOUT, "[2/5] Confirmed {$tableCount} empty tables; inserting synthetic records...\n");
    demoRunSqlFile($pdo, $seedPath);

    fwrite(STDOUT, "[3/5] Checking base integrity and initial row counts...\n");
    $baseChecks = demoRunSqlFile(
        $pdo,
        __DIR__ . '/../tests/fixtures/demo/check_demo_integrity.sql',
        true,
    );
    fwrite(STDOUT, "[4/5] Checking extended workflow relationships...\n");
    $extendedChecks = demoRunSqlFile(
        $pdo,
        __DIR__ . '/../tests/fixtures/demo/check_demo_extended.sql',
        true,
    );
    fwrite(STDOUT, "[5/5] Exercising database constraint rejection tests...\n");
    $constraintChecks = demoRunSqlFile(
        $pdo,
        __DIR__ . '/../tests/fixtures/demo/test_demo_constraints.sql',
        true,
    );

    if ($baseChecks < 1 || $extendedChecks < 1 || $constraintChecks < 1) {
        throw new RuntimeException('A validation file returned no passing checks.');
    }

    fwrite(
        STDOUT,
        "PASS: repairtrack_demo seeded and verified. " .
        "{$baseChecks} base checks, {$extendedChecks} extended checks, " .
        "{$constraintChecks} constraint checks passed.\n",
    );
    fwrite(STDOUT, "All sample identities and activity are fictional. No external notifications were sent.\n");
} catch (Throwable $error) {
    fwrite(STDERR, 'Demo seeding stopped: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
