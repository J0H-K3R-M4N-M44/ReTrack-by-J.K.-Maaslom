<?php
declare(strict_types=1);

function demoSeederCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$root = dirname(__DIR__);
$seeder = file_get_contents($root . '/tools/seed_demo.php');
$wrapper = file_get_contents($root . '/tools/seed.php');
$docs = file_get_contents($root . '/docs/demo-seeder.md');
if (!is_string($seeder) || !is_string($wrapper) || !is_string($docs)) {
    throw new RuntimeException('Demo seeder source or documentation is missing.');
}

demoSeederCheck(str_contains($seeder, "PHP_SAPI !== 'cli'"), 'Seeder must be CLI-only.');
demoSeederCheck(str_contains($seeder, "const DEMO_DATABASE = 'repairtrack_demo'"), 'Target database must be fixed.');
demoSeederCheck(str_contains($seeder, 'getSetupPDO()'), 'Seeder must use the separate setup account.');
demoSeederCheck(str_contains($seeder, 'demoAssertDatabaseEmpty($pdo)'), 'Seeder must refuse populated tables.');
demoSeederCheck(str_contains($seeder, 'demoAssertTargetDatabaseAbsent($pdo)'), 'Seeder must refuse an existing demo database before executing schema SQL.');
demoSeederCheck(strpos($seeder, 'demoAssertTargetDatabaseAbsent($pdo);') < strpos($seeder, 'demoRunSqlFile($pdo, $schemaPath)'), 'Existing-database guard must run before schema creation.');
demoSeederCheck(str_contains($seeder, 'check_demo_integrity.sql'), 'Base integrity checks are required.');
demoSeederCheck(str_contains($seeder, 'check_demo_extended.sql'), 'Extended relationship checks are required.');
demoSeederCheck(str_contains($seeder, 'test_demo_constraints.sql'), 'Constraint checks are required.');
demoSeederCheck(!preg_match('/\b(?:DROP\s+DATABASE|TRUNCATE\s+TABLE)\b/i', $seeder), 'Seeder must never drop or truncate data.');
demoSeederCheck(str_contains($wrapper, "require __DIR__ . '/seed_demo.php';"), 'Legacy seed command must route to the automated seeder.');
demoSeederCheck(str_contains($docs, 'repairtrack_test_xampp'), 'Documentation must explicitly protect the existing XAMPP test database.');

echo "PASS: automated demo seeder is CLI-only, target-pinned, setup-account-only, non-destructive and fully validated.\n";
