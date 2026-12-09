<?php
declare(strict_types=1);

/**
 * RepairTrack local XAMPP test runner.
 *
 * CLI-only, fixed test allowlist, no arbitrary command execution, no DB writes.
 * Database/browser suites are intentionally not exposed here until their
 * disposable-fixture provisioning is explicitly configured.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

$root = dirname(__DIR__);
$reportRoot = $root . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'local-test-reports';

function runnerUsage(): void
{
    echo "RepairTrack Local Test Runner\n\n";
    echo "Usage:\n";
    echo "  php tools/local_test_runner.php --list\n";
    echo "  php tools/local_test_runner.php --suite static\n\n";
    echo "The static suite performs PHP syntax checks and fixed, non-database\n";
    echo "security/contract checks. It does not connect to MySQL or modify app data.\n";
    echo "Database and browser suites are deliberately excluded until a disposable\n";
    echo "repairtrack_test_* fixture is provisioned and verified.\n";
}

$args = array_slice($argv, 1);
if ($args === ['--help'] || $args === ['-h']) {
    runnerUsage();
    exit(0);
}
if ($args === ['--list']) {
    echo "static - PHP syntax, role/auth/learning/mail contracts and route inventory\n";
    echo "No database access; no browser automation; no application-data writes.\n";
    exit(0);
}
if ($args !== ['--suite', 'static']) {
    fwrite(STDERR, "Invalid or unsupported options.\n\n");
    runnerUsage();
    exit(2);
}

$phpVersion = PHP_VERSION;
if (version_compare($phpVersion, '8.1.0', '<')) {
    fwrite(STDERR, "FAIL: PHP 8.1 or newer is required; found {$phpVersion}.\n");
    exit(1);
}

$requiredExtensions = ['pdo_mysql', 'mbstring', 'ctype', 'fileinfo'];
$missingExtensions = array_values(array_filter(
    $requiredExtensions,
    static fn(string $extension): bool => !extension_loaded($extension),
));
if ($missingExtensions !== []) {
    fwrite(STDERR, 'FAIL: Missing PHP extensions: ' . implode(', ', $missingExtensions) . "\n");
    exit(1);
}

$results = [];
$startedAt = gmdate('c');
$startClock = microtime(true);

$run = static function (string $label, array $command) use (&$results, $root): void {
    $started = microtime(true);
    $pipes = [];
    $process = proc_open(
        $command,
        [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ],
        $pipes,
        $root,
        null,
        ['bypass_shell' => true],
    );
    if (!is_resource($process)) {
        $results[] = [
            'name' => $label,
            'status' => 'ERROR',
            'exit_code' => null,
            'duration_seconds' => 0,
            'output' => 'Unable to start the test process.',
        ];
        return;
    }

    fclose($pipes[0]);
    stream_set_blocking($pipes[1], true);
    stream_set_blocking($pipes[2], true);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    $output = trim((string) $stdout . "\n" . (string) $stderr);
    // Reports are intended for sharing. Redact common credential-like values
    // and cap output so a verbose failing test cannot dump large local logs.
    $output = preg_replace(
        '/(password|passwd|secret|token|api[_-]?key)(\\s*[=:]\\s*)[^\\s,;]+/i',
        '$1$2[REDACTED]',
        $output,
    ) ?? '[Output redaction failed; output withheld]';
    $output = preg_replace(
        '/(mysql:\\w+:)([^@\\s]+)@/i',
        '$1[REDACTED]@',
        $output,
    ) ?? '[Output redaction failed; output withheld]';
    if (strlen($output) > 5000) {
        $output = substr($output, 0, 5000) . "\n[output truncated]";
    }

    $results[] = [
        'name' => $label,
        'status' => $exitCode === 0 ? 'PASS' : 'FAIL',
        'exit_code' => $exitCode,
        'duration_seconds' => round(microtime(true) - $started, 3),
        'output' => $output,
    ];
};

$phpFiles = [];
$scanRoots = ['app', 'admin', 'api', 'tools', 'tests', 'views'];
foreach ($scanRoots as $relativeRoot) {
    $directory = $root . DIRECTORY_SEPARATOR . $relativeRoot;
    if (!is_dir($directory)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
    );
    foreach ($iterator as $file) {
        if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
            continue;
        }
        $path = $file->getPathname();
        if (str_contains($path, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR) ||
            str_contains($path, DIRECTORY_SEPARATOR . 'node_modules' . DIRECTORY_SEPARATOR)) {
            continue;
        }
        $phpFiles[] = $path;
    }
}
foreach (glob($root . DIRECTORY_SEPARATOR . '*.php') ?: [] as $path) {
    $phpFiles[] = $path;
}
sort($phpFiles, SORT_STRING);

foreach ($phpFiles as $path) {
    $relative = str_replace($root . DIRECTORY_SEPARATOR, '', $path);
    $run('PHP syntax: ' . $relative, [PHP_BINARY, '-l', $path]);
}

$phpContracts = [
    'tests/authorization-policy.php',
    'tests/auth-role-compatibility.php',
    'tests/role-migration-contract.php',
    'tests/learning-center-contract.php',
    'tests/mail-security-contract.php',
    'tests/demo-seeder-contract.php',
    'tests/database-preflight-contract.php',
];
foreach ($phpContracts as $relative) {
    $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    if (!is_file($path)) {
        $results[] = [
            'name' => $relative,
            'status' => 'SKIP',
            'exit_code' => null,
            'duration_seconds' => 0,
            'output' => 'Expected contract test is not present in this checkout.',
        ];
        continue;
    }
    $run($relative, [PHP_BINARY, $path]);
}

$node = getenv('REPAIRTRACK_NODE') ?: 'node';
$nodeScripts = [
    'tests/route-security-inventory.mjs',
    'tests/customer-interactions-browser.mjs',
    'tests/public-browser.mjs',
    'tests/home-browser.mjs',
];
$nodeAvailable = false;
$nodePipes = [];
$nodeProcess = @proc_open(
    [$node, '--version'],
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
    $nodePipes,
    $root,
    null,
    ['bypass_shell' => true],
);
if (is_resource($nodeProcess)) {
    fclose($nodePipes[0]);
    $nodeVersion = stream_get_contents($nodePipes[1]);
    fclose($nodePipes[1]);
    stream_get_contents($nodePipes[2]);
    fclose($nodePipes[2]);
    $nodeExit = proc_close($nodeProcess);
    $nodeAvailable = $nodeExit === 0 && is_string($nodeVersion) &&
        preg_match('/^v\\d+/m', trim($nodeVersion)) === 1;
}
if ($nodeAvailable) {
    foreach ($nodeScripts as $relative) {
        $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (!is_file($path)) {
            $results[] = [
                'name' => 'Node syntax: ' . $relative,
                'status' => 'SKIP',
                'exit_code' => null,
                'duration_seconds' => 0,
                'output' => 'Expected script is not present in this checkout.',
            ];
            continue;
        }
        $run('Node syntax: ' . $relative, [$node, '--check', $path]);
    }
    $inventory = $root . DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR . 'route-security-inventory.mjs';
    if (is_file($inventory)) {
        $run('Route security inventory', [$node, $inventory]);
    }
} else {
    $results[] = [
        'name' => 'Node.js checks',
        'status' => 'SKIP',
        'exit_code' => null,
        'duration_seconds' => 0,
        'output' => 'Node.js was not found. Set REPAIRTRACK_NODE to the full node.exe path to enable these checks.',
    ];
}

$passed = count(array_filter($results, static fn(array $item): bool => $item['status'] === 'PASS'));
$failed = count(array_filter($results, static fn(array $item): bool => in_array($item['status'], ['FAIL', 'ERROR'], true)));
$skipped = count(array_filter($results, static fn(array $item): bool => $item['status'] === 'SKIP'));
$report = [
    'report_type' => 'repairtrack-local-test-run',
    'report_version' => 1,
    'created_at_utc' => $startedAt,
    'completed_at_utc' => gmdate('c'),
    'runtime' => [
        'php_version' => PHP_VERSION,
        'php_sapi' => PHP_SAPI,
        'os_family' => PHP_OS_FAMILY,
        'required_extensions' => array_fill_keys($requiredExtensions, true),
        'node_checks_enabled' => $nodeAvailable,
    ],
    'suite' => 'static',
    'summary' => [
        'passed' => $passed,
        'failed' => $failed,
        'skipped' => $skipped,
        'duration_seconds' => round(microtime(true) - $startClock, 3),
    ],
    'results' => $results,
];

if (!is_dir($reportRoot) && !mkdir($reportRoot, 0700, true) && !is_dir($reportRoot)) {
    fwrite(STDERR, "Unable to create the private test report directory.\n");
    exit(1);
}
@chmod($reportRoot, 0700);
$reportPath = $reportRoot . DIRECTORY_SEPARATOR . 'local-test-' . gmdate('Ymd-His') . '.json';
$json = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
if (!is_string($json) || file_put_contents($reportPath, $json . PHP_EOL, LOCK_EX) === false) {
    fwrite(STDERR, "Unable to write the test report.\n");
    exit(1);
}
@chmod($reportPath, 0600);

echo $json . PHP_EOL;
echo "\nReport saved to: " . str_replace($root . DIRECTORY_SEPARATOR, '', $reportPath) . PHP_EOL;
exit($failed === 0 ? 0 : 1);
