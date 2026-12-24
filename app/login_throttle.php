<?php
declare(strict_types=1);

// Reserve attempts before checking passwords. Files live outside the public site.
// This small local limiter is for a single server, not a distributed deployment.
const LOGIN_THROTTLE_CLEANUP_THRESHOLD = 512;
const LOGIN_THROTTLE_MAX_COUNTER_FILES = 2048;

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

/** @return list<string> */
function loginAttemptCounterPaths(string $folder): array
{
    $paths = [];
    foreach (@scandir($folder) ?: [] as $name) {
        if (preg_match('/\\A[a-f0-9]{64}\\.json\\z/D', $name) === 1) {
            $paths[] = $folder . DIRECTORY_SEPARATOR . $name;
        }
    }
    return $paths;
}

/**
 * Delete only expired, correctly named regular counter files. The caller must
 * hold the directory cleanup lock so this cannot race another app request.
 */
function loginAttemptCleanupExpired(string $folder, ?int $now = null): int
{
    $now ??= time();
    $removed = 0;

    foreach (loginAttemptCounterPaths($folder) as $path) {
        if (is_link($path) || !is_file($path)) {
            continue;
        }

        $file = @fopen($path, 'r');
        if (!$file) {
            continue;
        }
        $expired = false;
        try {
            $stat = fstat($file);
            if (
                !$stat ||
                (DIRECTORY_SEPARATOR !== '\\' && ($stat['mode'] & 0170000) !== 0100000) ||
                !flock($file, LOCK_EX | LOCK_NB)
            ) {
                continue;
            }
            $attempt = json_decode(stream_get_contents($file), true);
            $expired = is_array($attempt) &&
                isset($attempt['until']) &&
                is_numeric($attempt['until']) &&
                (int) $attempt['until'] > 0 &&
                (int) $attempt['until'] <= $now;
        } finally {
            flock($file, LOCK_UN);
            fclose($file);
        }

        // The directory is private and all application writers hold the global
        // cleanup lock. Recheck symlink state after closing for Windows compatibility.
        clearstatcache(true, $path);
        if ($expired && !is_link($path) && is_file($path) && @unlink($path)) {
            $removed++;
        }
    }

    return $removed;
}

function reserveLoginAttempt(string $email, string $address): bool
{
    $folder = loginAttemptStorageDirectory();
    $lockPath = $folder . DIRECTORY_SEPARATOR . '.cleanup.lock';
    if (is_link($lockPath)) {
        throw new RuntimeException('Login attempt cleanup lock must not be a symbolic link.');
    }
    $cleanupLock = @fopen($lockPath, 'c+');
    if (!$cleanupLock) {
        throw new RuntimeException('Cannot open login attempt cleanup lock.');
    }

    try {
        if (is_link($lockPath) || !flock($cleanupLock, LOCK_EX)) {
            throw new RuntimeException('Cannot lock login attempt cleanup.');
        }
        $lockStat = fstat($cleanupLock);
        if (
            !$lockStat ||
            !is_file($lockPath) ||
            (DIRECTORY_SEPARATOR !== '\\' && ($lockStat['mode'] & 0170000) !== 0100000)
        ) {
            throw new RuntimeException('Login attempt cleanup lock is not a regular file.');
        }
        if (DIRECTORY_SEPARATOR !== '\\') {
            @chmod($lockPath, 0600);
        }

        $identities = [
            'ip:' . $address => 20,
            'email:' . strtolower(trim($email)) => 5,
        ];
        $missing = 0;
        foreach ($identities as $identity => $_limit) {
            $path = $folder . DIRECTORY_SEPARATOR . hash('sha256', $identity) . '.json';
            if (!file_exists($path) && !is_link($path)) {
                $missing++;
            }
        }

        $counterPaths = loginAttemptCounterPaths($folder);
        $counterCount = count($counterPaths);
        if ($counterCount + $missing > LOGIN_THROTTLE_CLEANUP_THRESHOLD) {
            loginAttemptCleanupExpired($folder);
            $counterCount = count(loginAttemptCounterPaths($folder));
        }
        if ($counterCount + $missing > LOGIN_THROTTLE_MAX_COUNTER_FILES) {
            // Fail closed rather than permit unbounded temp-directory growth.
            throw new RuntimeException('Login attempt storage reached its safe counter-file limit.');
        }

        foreach ($identities as $identity => $limit) {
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
                if (!isset($attempt['count']) || !is_numeric($attempt['count'])) {
                    $attempt['count'] = 0;
                }
                if ((int) $attempt['count'] >= $limit) {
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
    } finally {
        flock($cleanupLock, LOCK_UN);
        fclose($cleanupLock);
    }
}
