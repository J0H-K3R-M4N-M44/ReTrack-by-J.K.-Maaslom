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

echo "PASS: limiter storage is a real private directory with private regular counter files.\n";
