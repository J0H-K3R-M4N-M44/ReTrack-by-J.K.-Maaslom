<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/../app/db.php';

function envContractAssert(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

$root = dirname(__DIR__);

// 1. Every runtime file (admin/, api/, app/, track.php, index.php, learn.php) must read config via databaseConfig().
$scanDirs = ['admin', 'api', 'app', 'views'];
$directConfigFiles = [];
foreach ($scanDirs as $dir) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root . DIRECTORY_SEPARATOR . $dir, FilesystemIterator::SKIP_DOTS),
    );
    foreach ($iterator as $fileInfo) {
        if (!$fileInfo->isFile() || $fileInfo->getExtension() !== 'php') {
            continue;
        }
        $rel = str_replace('\\', '/', substr($fileInfo->getPathname(), strlen($root) + 1));
        if ($rel === 'app/db.php') {
            continue;
        }
        $src = file_get_contents($fileInfo->getPathname());
        if (is_string($src) && preg_match('/require(?:_once)?\s+[^;]*config\/config\.php/', $src) === 1) {
            $directConfigFiles[] = $rel;
        }
    }
}
envContractAssert(
    $directConfigFiles === [],
    'Runtime PHP files must call databaseConfig() instead of requiring config/config.php directly: ' . implode(', ', $directConfigFiles),
);

// 2. Verify rtEnvConfigOverrides() parses string, integer, and boolean environment variables cleanly.
$probeCode = <<<'PHP'
require $argv[1] . '/app/db.php';
$ov = rtEnvConfigOverrides();
echo json_encode($ov, JSON_THROW_ON_ERROR);
PHP;
$env = [
    'REPAIRTRACK_DB_HOST' => 'cloud-db.example.test',
    'REPAIRTRACK_DB_PORT' => '4000',
    'REPAIRTRACK_DB_NAME' => 'repairtrack_prod',
    'REPAIRTRACK_DB_USER' => 'rt_app',
    'REPAIRTRACK_DB_PASSWORD' => 'secret_test_only',
    'REPAIRTRACK_DB_SSL_CA' => '/etc/ssl/certs/ca-certificates.crt',
    'REPAIRTRACK_DB_SSL_VERIFY' => 'true',
    'REPAIRTRACK_APP_URL' => 'https://shop.example.test',
    'REPAIRTRACK_TECHNICIAN_ACTIVE_LIMIT' => '8',
    'REPAIRTRACK_MAIL_PORT' => '587',
    'REPAIRTRACK_MAIL_ALLOW_PHP_MAIL' => '0',
    'REPAIRTRACK_INTAKE_STORAGE_PATH' => '/var/lib/repairtrack/intake',
    'REPAIRTRACK_INVENTORY_EVIDENCE_PATH' => '/var/lib/repairtrack/inventory-evidence',
];
$proc = proc_open(
    [PHP_BINARY, '-r', $probeCode, $root],
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
    $pipes,
    $root,
    array_merge($_ENV, getenv(), $env),
);
envContractAssert(is_resource($proc), 'Could not launch PHP subprocess for env config probe.');
fclose($pipes[0]);
$stdout = (string) stream_get_contents($pipes[1]);
$stderr = (string) stream_get_contents($pipes[2]);
fclose($pipes[1]);
fclose($pipes[2]);
$exitCode = proc_close($proc);
envContractAssert($exitCode === 0, 'Env probe failed: ' . $stderr);
$parsed = json_decode($stdout, true, 512, JSON_THROW_ON_ERROR);
envContractAssert($parsed['host'] === 'cloud-db.example.test', 'REPAIRTRACK_DB_HOST did not map.');
envContractAssert($parsed['port'] === 4000, 'REPAIRTRACK_DB_PORT did not cast to integer.');
envContractAssert($parsed['database'] === 'repairtrack_prod', 'REPAIRTRACK_DB_NAME did not map.');
envContractAssert($parsed['db_ssl_ca'] === '/etc/ssl/certs/ca-certificates.crt', 'REPAIRTRACK_DB_SSL_CA did not map.');
envContractAssert($parsed['db_ssl_verify'] === true, 'REPAIRTRACK_DB_SSL_VERIFY did not parse boolean true.');
envContractAssert($parsed['technician_active_limit'] === 8, 'REPAIRTRACK_TECHNICIAN_ACTIVE_LIMIT did not cast to integer.');
envContractAssert($parsed['mail_port'] === 587, 'REPAIRTRACK_MAIL_PORT did not cast to integer.');
envContractAssert($parsed['mail_allow_php_mail'] === false, 'REPAIRTRACK_MAIL_ALLOW_PHP_MAIL=0 did not parse false.');
envContractAssert($parsed['app_url'] === 'https://shop.example.test', 'REPAIRTRACK_APP_URL did not map.');

// 3. Verify databaseConfig() overlays REPAIRTRACK_* over any local config/config.php.
$overlayCode = <<<'PHP'
require $argv[1] . '/app/db.php';
$cfg = databaseConfig();
echo json_encode(['host' => $cfg['host'] ?? null, 'port' => $cfg['port'] ?? null, 'app_url' => $cfg['app_url'] ?? null], JSON_THROW_ON_ERROR);
PHP;
$proc2 = proc_open(
    [PHP_BINARY, '-r', $overlayCode, $root],
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
    $pipes2,
    $root,
    array_merge($_ENV, getenv(), $env),
);
envContractAssert(is_resource($proc2), 'Could not launch PHP subprocess for overlay probe.');
fclose($pipes2[0]);
$stdout2 = (string) stream_get_contents($pipes2[1]);
$stderr2 = (string) stream_get_contents($pipes2[2]);
fclose($pipes2[1]);
fclose($pipes2[2]);
$exitCode2 = proc_close($proc2);
envContractAssert($exitCode2 === 0, 'Overlay probe failed: ' . $stderr2);
$overlay = json_decode($stdout2, true, 512, JSON_THROW_ON_ERROR);
envContractAssert(
    $overlay['host'] === 'cloud-db.example.test' &&
    $overlay['port'] === 4000 &&
    $overlay['app_url'] === 'https://shop.example.test',
    'REPAIRTRACK_* environment variables did not override config/config.php values.',
);

// 4. Verify deployment artifacts exist and follow security guardrails.
foreach (['Dockerfile', '.dockerignore', '.env.example', 'docs/DEPLOYMENT_GUIDE.md'] as $artifact) {
    envContractAssert(is_file($root . '/' . $artifact), 'Missing deployment artifact: ' . $artifact);
}
$dockerfile = (string) file_get_contents($root . '/Dockerfile');
envContractAssert(str_contains($dockerfile, 'REPAIRTRACK_FORCE_SECURE_COOKIES=1'), 'Dockerfile must enforce secure cookies by default.');
envContractAssert(str_contains($dockerfile, '/var/lib/repairtrack/intake'), 'Dockerfile must place intake storage outside /var/www/html.');
envContractAssert(str_contains($dockerfile, 'AllowOverride All'), 'Dockerfile must enable .htaccess defense-in-depth.');

$htaccess = (string) file_get_contents($root . '/.htaccess');
envContractAssert(str_contains($htaccess, 'Dockerfile'), '.htaccess must deny HTTP access to Dockerfile.');

echo "PASS: env-driven databaseConfig() single-source contract, type parsing, overlay precedence, Dockerfile, and webroot guardrails.\n";
