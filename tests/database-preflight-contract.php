<?php
declare(strict_types=1);

function databasePreflightCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$root = dirname(__DIR__);
$preflight = file_get_contents($root . '/tools/database_preflight.php');
$migrations = file_get_contents($root . '/tests/migrations.php');
$workflow = file_get_contents($root . '/.github/workflows/staff-activity.yml');
if (!is_string($preflight) || !is_string($migrations) || !is_string($workflow)) {
    throw new RuntimeException('Database preflight or migration safety source is missing.');
}

databasePreflightCheck(str_contains($preflight, "PHP_SAPI !== 'cli'"), 'Database preflight must be CLI-only.');
databasePreflightCheck(str_contains($preflight, 'getSetupPDO()'), 'Preflight must use the separate setup account.');
databasePreflightCheck(str_contains($preflight, 'SHOW GRANTS'), 'Preflight must inspect setup-account grants.');
databasePreflightCheck(str_contains($preflight, 'information_schema.SCHEMATA'), 'Preflight must inspect database existence.');
databasePreflightCheck(str_contains($preflight, "'mode' => 'read-only'"), 'Preflight must identify its read-only mode.');
databasePreflightCheck(!preg_match('/(?:^|[;\n])\s*(?:CREATE\s+DATABASE|DROP\s+DATABASE|CREATE\s+USER|GRANT|REVOKE|ALTER\s+DATABASE)\b/im', $preflight),
    'Preflight must not contain database or account mutation statements.');
databasePreflightCheck(str_contains($migrations, 'REPAIRTRACK_MIGRATION_TEST_DATABASE'), 'Destructive migration tests must require an explicit database opt-in.');
databasePreflightCheck(str_contains($migrations, 'hash_equals($approvedDatabase, $database)'), 'Migration opt-in must exactly match the active database.');
databasePreflightCheck(str_contains($workflow, 'REPAIRTRACK_MIGRATION_TEST_DATABASE=repairtrack_test_activity'),
    'CI migration test must explicitly authorize its disposable fixture.');

echo "PASS: database preflight is read-only and destructive migration tests require exact database opt-in.\n";
