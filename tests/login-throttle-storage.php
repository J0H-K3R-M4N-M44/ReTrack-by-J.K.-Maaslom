<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/login_throttle.php';

$identity = 'storage-regression-' . bin2hex(random_bytes(12));
$address = 'storage-regression-' . bin2hex(random_bytes(12));
if (!reserveLoginAttempt($identity, $address)) {
    throw new RuntimeException('A fresh limiter identity was unexpectedly rejected.');
}

$folder = loginAttemptStorageDirectory();
if (is_link($folder) || !is_dir($folder)) {
    throw new RuntimeException('Limiter storage is not a real directory.');
}

if (DIRECTORY_SEPARATOR !== '\\') {
    $directoryPermissions = fileperms($folder);
    if ($directoryPermissions === false || ($directoryPermissions & 0077) !== 0) {
        throw new RuntimeException('Limiter directory permissions are not private.');
    }

    $counter = $folder . DIRECTORY_SEPARATOR .
        hash('sha256', 'email:' . strtolower(trim($identity))) . '.json';
    if (is_link($counter)) {
        throw new RuntimeException('Limiter counter unexpectedly became a symbolic link.');
    }
    $counterPermissions = fileperms($counter);
    if ($counterPermissions === false || ($counterPermissions & 0077) !== 0) {
        throw new RuntimeException('Limiter counter permissions are not private.');
    }
}


$now = time();
$expiredPath = $folder . DIRECTORY_SEPARATOR . hash('sha256', 'expired-regression') . '.json';
$freshPath = $folder . DIRECTORY_SEPARATOR . hash('sha256', 'fresh-regression') . '.json';
$invalidPath = $folder . DIRECTORY_SEPARATOR . hash('sha256', 'invalid-regression') . '.json';
$unrelatedPath = $folder . DIRECTORY_SEPARATOR . 'keep-this.tmp';
$symlinkPath = $folder . DIRECTORY_SEPARATOR . hash('sha256', 'symlink-regression') . '.json';

file_put_contents($expiredPath, json_encode(['count' => 4, 'until' => $now - 1]));
file_put_contents($freshPath, json_encode(['count' => 2, 'until' => $now + 900]));
file_put_contents($invalidPath, '{not-json');
file_put_contents($unrelatedPath, 'keep');

$symlinkCreated = @symlink($freshPath, $symlinkPath);
$lockPath = $folder . DIRECTORY_SEPARATOR . '.cleanup.lock';
$lock = fopen($lockPath, 'c+');
if (!$lock || !flock($lock, LOCK_EX)) {
    throw new RuntimeException('Could not acquire limiter cleanup lock for regression.');
}
try {
    $removed = loginAttemptCleanupExpired($folder, $now);
} finally {
    flock($lock, LOCK_UN);
    fclose($lock);
}

if ($removed !== 1 || file_exists($expiredPath)) {
    throw new RuntimeException('Cleanup did not remove exactly the expired counter.');
}
if (!file_exists($freshPath) || !file_exists($invalidPath) || !file_exists($unrelatedPath)) {
    throw new RuntimeException('Cleanup removed a fresh, malformed or unrelated file.');
}
if ($symlinkCreated && !is_link($symlinkPath)) {
    throw new RuntimeException('Cleanup followed or removed a symlinked counter.');
}
// Exercise the automatic threshold path with synthetic expired identities.
$thresholdPaths = [];
for ($i = 0; $i < LOGIN_THROTTLE_CLEANUP_THRESHOLD + 1; $i++) {
    $path = $folder . DIRECTORY_SEPARATOR . hash('sha256', 'threshold-' . $i) . '.json';
    file_put_contents($path, json_encode(['count' => 1, 'until' => $now - 1]));
    $thresholdPaths[] = $path;
}
$triggerIdentity = 'threshold-trigger-' . bin2hex(random_bytes(8));
$triggerAddress = 'threshold-address-' . bin2hex(random_bytes(8));
if (!reserveLoginAttempt($triggerIdentity, $triggerAddress)) {
    throw new RuntimeException('A fresh identity was rejected after threshold cleanup.');
}
foreach ($thresholdPaths as $path) {
    if (file_exists($path)) {
        throw new RuntimeException('Automatic cleanup left an expired threshold counter behind.');
    }
}
if (LOGIN_THROTTLE_MAX_COUNTER_FILES !== 2048 ||
    LOGIN_THROTTLE_CLEANUP_THRESHOLD >= LOGIN_THROTTLE_MAX_COUNTER_FILES) {
    throw new RuntimeException('Limiter counter storage bounds are not configured safely.');
}

echo "PASS: limiter storage permissions, bounded expired-counter cleanup and symlink-safe retention.\n";
