<?php
declare(strict_types=1);

/**
 * Return one reusable PDO connection for this request.
 * Reads config/config.php (local/XAMPP) and overlays REPAIRTRACK_* environment
 * variables (Docker/cloud deployments).
 */
function getPDO(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = databaseConfig();
    $pdo = connectDatabase($config, $config['database'] ?? 'repairtrack');
    return $pdo;
}

/**
 * Schema upgrades use a separate credential and are only invoked by CLI tools.
 * Never silently fall back to the web application's runtime account.
 */
function getMigrationPDO(): PDO
{
    $config = databaseConfig();
    $username = trim((string) ($config['migration_username'] ?? ''));
    if ($username === '') {
        throw new RuntimeException('Configure migration_username and migration_password for controlled CLI schema upgrades.');
    }
    return connectDatabase(
        $config,
        $config['database'] ?? 'repairtrack',
        $username,
        (string) ($config['migration_password'] ?? ''),
    );
}

/** One-time schema bootstrap uses a separately controlled database-creation account. */
function getSetupPDO(): PDO
{
    $config = databaseConfig();
    $username = trim((string) ($config['setup_username'] ?? ''));
    if ($username === '') {
        throw new RuntimeException('Configure setup_username and setup_password for one-time schema bootstrap.');
    }
    return connectDatabase($config, null, $username, (string) ($config['setup_password'] ?? ''));
}

/**
 * Collect RepairTrack configuration overrides from process environment variables.
 * Supports cloud/container deployments without committing or mounting config/config.php.
 */
function rtEnvConfigOverrides(): array
{
    $overrides = [];

    $stringMap = [
        'REPAIRTRACK_DB_HOST' => 'host',
        'REPAIRTRACK_DB_NAME' => 'database',
        'REPAIRTRACK_DB_USER' => 'username',
        'REPAIRTRACK_DB_PASSWORD' => 'password',
        'REPAIRTRACK_DB_SSL_CA' => 'db_ssl_ca',
        'REPAIRTRACK_MIGRATION_DB_USER' => 'migration_username',
        'REPAIRTRACK_MIGRATION_DB_PASSWORD' => 'migration_password',
        'REPAIRTRACK_SETUP_DB_USER' => 'setup_username',
        'REPAIRTRACK_SETUP_DB_PASSWORD' => 'setup_password',
        'REPAIRTRACK_APP_URL' => 'app_url',
        'REPAIRTRACK_MAIL_FROM' => 'mail_from',
        'REPAIRTRACK_MAIL_HOST' => 'mail_host',
        'REPAIRTRACK_MAIL_USERNAME' => 'mail_username',
        'REPAIRTRACK_MAIL_PASSWORD' => 'mail_password',
        'REPAIRTRACK_MAIL_ENCRYPTION' => 'mail_encryption',
        'REPAIRTRACK_SMS_DRIVER' => 'sms_driver',
        'REPAIRTRACK_SMS_API_KEY' => 'sms_api_key',
        'REPAIRTRACK_SMS_SENDER_NAME' => 'sms_sender_name',
        'REPAIRTRACK_SMS_DEVICE_ID' => 'sms_device_id',
        'REPAIRTRACK_GOOGLE_MAPS_API_KEY' => 'google_maps_api_key',
        'REPAIRTRACK_INTAKE_STORAGE_PATH' => 'intake_storage_path',
        'REPAIRTRACK_INVENTORY_EVIDENCE_PATH' => 'inventory_evidence_path',
        'REPAIRTRACK_CLAMAV_BINARY' => 'clamav_binary',
        'REPAIRTRACK_INTAKE_HMAC_KEY' => 'intake_hmac_key',
    ];
    foreach ($stringMap as $envKey => $configKey) {
        $raw = getenv($envKey);
        if ($raw !== false) {
            $overrides[$configKey] = $raw;
        }
    }

    $intMap = [
        'REPAIRTRACK_DB_PORT' => 'port',
        'REPAIRTRACK_MAIL_PORT' => 'mail_port',
        'REPAIRTRACK_TECHNICIAN_ACTIVE_LIMIT' => 'technician_active_limit',
    ];
    foreach ($intMap as $envKey => $configKey) {
        $raw = getenv($envKey);
        if ($raw !== false && trim($raw) !== '' && ctype_digit(trim($raw))) {
            $overrides[$configKey] = (int) trim($raw);
        }
    }

    $boolMap = [
        'REPAIRTRACK_MAIL_ALLOW_PHP_MAIL' => 'mail_allow_php_mail',
        'REPAIRTRACK_DB_SSL_VERIFY' => 'db_ssl_verify',
    ];
    foreach ($boolMap as $envKey => $configKey) {
        $raw = getenv($envKey);
        if ($raw !== false && trim($raw) !== '') {
            $overrides[$configKey] = in_array(strtolower(trim($raw)), ['1', 'true', 'yes', 'on'], true);
        }
    }

    return $overrides;
}

function databaseConfig(): array
{
    $configFile = __DIR__ . '/../config/config.php';
    $fileConfig = [];
    $hasFile = is_file($configFile);
    if ($hasFile) {
        $loaded = require $configFile;
        if (is_array($loaded)) {
            $fileConfig = $loaded;
        }
    }

    $envOverrides = rtEnvConfigOverrides();
    if (!$hasFile && $envOverrides === []) {
        throw new RuntimeException(
            'Missing config/config.php. Copy config/config.example.php or configure REPAIRTRACK_* environment variables.',
        );
    }

    return array_merge($fileConfig, $envOverrides);
}

// Initial setup connects to MySQL before the repairtrack database exists.
function connectDatabase(
    array $config,
    ?string $database,
    ?string $usernameOverride = null,
    ?string $passwordOverride = null
): PDO {
    $host = $config['host'] ?? 'localhost';
    $port = (int) ($config['port'] ?? 3306);
    $username = $usernameOverride ?? ($config['username'] ?? 'root');
    $password = $passwordOverride ?? ($config['password'] ?? '');

    $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
    if ($database !== null) {
        $dsn .= ";dbname={$database}";
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $sslCa = trim((string) ($config['db_ssl_ca'] ?? ''));
    if ($sslCa !== '') {
        if (!is_file($sslCa) || !is_readable($sslCa)) {
            throw new RuntimeException('Configured db_ssl_ca certificate file is missing or unreadable.');
        }
        $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
        $verifySsl = array_key_exists('db_ssl_verify', $config) ? (bool) $config['db_ssl_verify'] : true;
        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = $verifySsl;
        }
    }

    $pdo = new PDO($dsn, $username, $password, $options);

    // Database session timestamps use UTC to match repair events and reports.
    $pdo->exec("SET time_zone = '+00:00'");

    return $pdo;
}
