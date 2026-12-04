<?php
declare(strict_types=1);

// Reserve attempts before checking passwords. Files live outside the public site.
// This small local limiter is for a single server, not a distributed deployment.
function loginAttemptStorageDirectory(): string
{
    $temporaryRoot = realpath(sys_get_temp_dir());
    if ($temporaryRoot === false) {
        throw new RuntimeException('Cannot resolve login attempt storage root.');
    }

    $folder = $temporaryRoot . DIRECTORY_SEPARATOR . 'repairtrack-login-' . hash('sha256', __DIR__);
    if (is_link($folder)) {
        throw new RuntimeException('Login attempt storage must not be a symbolic link.');
    }
    if (!is_dir($folder) && !@mkdir($folder, 0700)) {
        if (is_link($folder) || !is_dir($folder)) {
            throw new RuntimeException('Cannot create login attempt storage.');
        }
    }
    if (is_link($folder) || realpath($folder) !== $folder) {
        throw new RuntimeException('Login attempt storage must be a private directory.');
    }

    // chmod bits are meaningful on Unix filesystems; Windows access is governed
    // by NTFS ACLs on the private directory and is not inferred from Unix mode bits.
    if (DIRECTORY_SEPARATOR !== '\\') {
        $permissions = fileperms($folder);
        if ($permissions === false || ($permissions & 0077) !== 0) {
            if (!@chmod($folder, 0700)) {
                throw new RuntimeException('Login attempt storage permissions are not private.');
            }
            clearstatcache(true, $folder);
            $permissions = fileperms($folder);
            if ($permissions === false || ($permissions & 0077) !== 0) {
                throw new RuntimeException('Login attempt storage permissions are not private.');
            }
        }
    }

    return $folder;
}

function reserveLoginAttempt(string $email, string $address): bool
{
    $folder = loginAttemptStorageDirectory();

    foreach (
        ['ip:' . $address => 20, 'email:' . strtolower(trim($email)) => 5]
        as $identity => $limit
    ) {
        $path = $folder . DIRECTORY_SEPARATOR . hash('sha256', $identity) . '.json';
        if (is_link($path)) {
            throw new RuntimeException('Login attempt counter must not be a symbolic link.');
        }
        $file = @fopen($path, 'c+');
        if (!$file) {
            throw new RuntimeException('Cannot open login attempt storage.');
        }
        try {
            if (is_link($path)) {
                throw new RuntimeException('Login attempt counter must not be a symbolic link.');
            }
            $stat = fstat($file);
            if (
                !$stat ||
                !is_file($path) ||
                (DIRECTORY_SEPARATOR !== '\\' && ($stat['mode'] & 0170000) !== 0100000)
            ) {
                throw new RuntimeException('Login attempt counter is not a regular file.');
            }
            if (DIRECTORY_SEPARATOR !== '\\') {
                @chmod($path, 0600);
            }
            if (!flock($file, LOCK_EX)) {
                throw new RuntimeException('Cannot lock login attempt storage.');
            }
            $attempt = json_decode(stream_get_contents($file), true);
            if (!is_array($attempt) || ($attempt['until'] ?? 0) <= time()) {
                $attempt = ['count' => 0, 'until' => time() + 900];
            }
            if ($attempt['count'] >= $limit) {
                return false;
            }
            $attempt['count']++;
            rewind($file);
            if (
                !ftruncate($file, 0) ||
                fwrite($file, json_encode($attempt, JSON_THROW_ON_ERROR)) === false ||
                !fflush($file)
            ) {
                throw new RuntimeException('Cannot save login attempt.');
            }
        } finally {
            flock($file, LOCK_UN);
            fclose($file);
        }
    }
    return true;
}
