<?php
declare(strict_types=1);

/**
 * Read-only local database preflight.
 *
 * Connects with the configured setup account without selecting a database.
 * It does not create schemas, tables, users, grants, or configuration files.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/../app/db.php';

function preflightEmit(array $report, bool $json): never
{
    if ($json) {
        echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
        exit(($report['status'] === 'PASS') ? 0 : 1);
    }

    echo "RepairTrack database preflight (read-only)\n";
    echo "Status: " . $report['status'] . "\n";
    foreach ($report['checks'] as $check) {
        echo sprintf("[%s] %s: %s\n", $check['status'], $check['name'], $check['detail']);
    }
    echo "No database or configuration changes were made.\n";
    exit(($report['status'] === 'PASS') ? 0 : 1);
}

$args = array_slice($argv, 1);
$jsonOutput = $args === ['--json'];
if ($args !== [] && !$jsonOutput) {
    fwrite(STDERR, "Usage: php tools/database_preflight.php [--json]\n");
    exit(2);
}

$checks = [];
$add = static function (string $name, bool $ok, string $detail) use (&$checks): void {
    $checks[] = ['name' => $name, 'status' => $ok ? 'PASS' : 'FAIL', 'detail' => $detail];
};

try {
    $config = databaseConfig();
    $host = strtolower(trim((string) ($config['host'] ?? 'localhost')));
    $localHost = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
    $add('Local database host', $localHost, $localHost ? 'Configured host is local.' : 'Configured host is not a recognized local host; no remote connection attempted.');

    $runtimeDatabase = trim((string) ($config['database'] ?? ''));
    $protected = ['repairtrack', 'repairtrack_test_xampp'];
    $safeRuntimeTarget = $runtimeDatabase !== '' && !in_array($runtimeDatabase, $protected, true);
    $add(
        'Configured runtime database',
        $safeRuntimeTarget,
        $runtimeDatabase === '' ? 'No runtime database is configured.' :
            ($safeRuntimeTarget ? 'Configured database name: ' . $runtimeDatabase :
                'Configured database is a protected operational/XAMPP database: ' . $runtimeDatabase . '.'),
    );

    if (!$localHost) {
        throw new RuntimeException('Preflight stopped because the configured host is not local.');
    }

    $pdo = getSetupPDO();
    $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
    $account = (string) $pdo->query('SELECT CURRENT_USER()')->fetchColumn();
    $add('Setup account connection', true, 'Connected as ' . $account . ' to MySQL/MariaDB ' . $version . '.');

    $grants = $pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN);
    $grantText = strtoupper(implode("\n", array_map('strval', $grants)));
    $globalCreate = preg_match('/GRANT\\s+ALL\\s+PRIVILEGES\\s+ON\\s+\\*\\.\\*/', $grantText) === 1 ||
        preg_match('/GRANT\\s+[^;]*\\bCREATE\\b[^;]*\\sON\\s+\\*\\.\\*/', $grantText) === 1;
    $add(
        'Database creation privilege',
        $globalCreate,
        $globalCreate ? 'Setup account appears to have global CREATE capability.' :
            'No global CREATE grant was detected. The demo seeder may be unable to create repairtrack_demo.',
    );

    $query = $pdo->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
    $query->execute(['repairtrack_demo']);
    $demoExists = (int) $query->fetchColumn() > 0;
    $add(
        'Dedicated demo database availability',
        !$demoExists,
        $demoExists ? 'repairtrack_demo already exists. The seeder will refuse to modify it.' :
            'repairtrack_demo does not exist and is eligible for separate provisioning.',
    );

    $runtimeExists = false;
    if ($runtimeDatabase !== '') {
        $query->execute([$runtimeDatabase]);
        $runtimeExists = (int) $query->fetchColumn() > 0;
    }
    $add(
        'Runtime database presence',
        $runtimeExists,
        $runtimeExists ? 'Configured runtime database exists; it was not selected or modified.' :
            'Configured runtime database was not found.',
    );

    $report = [
        'report_type' => 'repairtrack-database-preflight',
        'report_version' => 1,
        'created_at_utc' => gmdate('c'),
        'mode' => 'read-only',
        'server_version' => $version,
        'setup_account' => $account,
        'runtime_database' => $runtimeDatabase,
        'demo_database_exists' => $demoExists,
        'checks' => $checks,
        'status' => count(array_filter($checks, static fn(array $item): bool => $item['status'] === 'FAIL')) === 0 ? 'PASS' : 'BLOCKED',
    ];
    preflightEmit($report, $jsonOutput);
} catch (Throwable $error) {
    $checks[] = [
        'name' => 'Preflight connection',
        'status' => 'FAIL',
        'detail' => 'Connection or inspection failed: ' . get_class($error) . '. Credentials and exception text are withheld.',
    ];
    preflightEmit([
        'report_type' => 'repairtrack-database-preflight',
        'report_version' => 1,
        'created_at_utc' => gmdate('c'),
        'mode' => 'read-only',
        'checks' => $checks,
        'status' => 'BLOCKED',
    ], $jsonOutput);
}
