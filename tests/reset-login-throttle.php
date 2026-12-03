<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/../app/db.php';

$database = (string) getPDO()->query('SELECT DATABASE()')->fetchColumn();
if (!str_starts_with($database, 'repairtrack_test_')) {
    throw new RuntimeException('Disposable RepairTrack test database required.');
}

// The payment and COD browser suites share one local PHP server and loopback IP.
// Reset only this checkout's local login-throttle files between independent suites;
// the production throttle implementation and limits are not changed.
$folder = sys_get_temp_dir() . '/repairtrack-login-' . hash('sha256', dirname(__DIR__) . '/app');
if (is_dir($folder)) {
    foreach (glob($folder . '/*.json') ?: [] as $file) {
        if (is_file($file) && !unlink($file)) {
            throw new RuntimeException('Could not reset a disposable browser login-throttle file.');
        }
    }
}

echo "PASS: isolated browser login-throttle state between disposable test suites.\n";
