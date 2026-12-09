<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

$root = dirname(__DIR__);
$read = static function (string $relative) use ($root): string {
    $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    return is_file($path) ? (string) file_get_contents($path) : '';
};
$assert = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$db = $read('app/db.php');
$migrate = $read('tools/migrate.php');
$setup = $read('tools/setup_db.php');
$config = $read('config/config.example.php');
$assert(str_contains($db, 'function getPDO(): PDO'), 'Runtime PDO helper is missing.');
$assert(str_contains($db, "$"."config['username'] ?? 'root'"), 'Runtime connection no longer uses the runtime account.');
$assert(str_contains($db, 'function getMigrationPDO(): PDO'), 'Dedicated migration PDO helper is missing.');
$assert(str_contains($db, "migration_username"), 'Migration account key is missing.');
$assert(str_contains($db, "Configure migration_username and migration_password"), 'Missing migration credentials must fail closed.');
$assert(str_contains($db, 'function getSetupPDO(): PDO'), 'Dedicated setup PDO helper is missing.');
$assert(str_contains($db, "Configure setup_username and setup_password"), 'Missing setup credentials must fail closed.');
$assert(str_contains($db, '$usernameOverride ??'), 'Connection helper does not support dedicated credentials.');
$assert(str_contains($migrate, '$pdo = getMigrationPDO();'), 'Migration runner still uses the runtime account.');
$assert(str_contains($setup, '$pdo = getSetupPDO();'), 'Setup runner still uses the runtime account.');
$assert(str_contains($config, "'username' => 'repairtrack_app'"), 'Config example must default to the restricted runtime account.');
foreach (['migration_username', 'migration_password', 'setup_username', 'setup_password'] as $key) {
    $assert(str_contains($config, "'$key' =>"), 'Config example is missing ' . $key . '.');
}

$workflowFiles = glob($root . '/.github/workflows/*.yml') ?: [];
foreach ($workflowFiles as $workflowFile) {
    $source = (string) file_get_contents($workflowFile);
    if (!str_contains($source, 'cat > config/config.php')) {
        continue;
    }
    $assert(
        str_contains($source, "'migration_username' => 'root'") &&
        str_contains($source, "'migration_password' => getenv('MYSQL_PWD')"),
        basename($workflowFile) . ' generates a database config without explicit isolated migration credentials.',
    );
}

echo "PASS: runtime, migration and setup database credentials are separated; CI fixtures declare migration credentials.\n";
