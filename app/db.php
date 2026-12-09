<?php
declare(strict_types=1);

/**
 * Return one reusable PDO connection for this request.
 * Edit config/config.php with your local MySQL settings.
 * PDO lets the app send SQL queries safely and read their results.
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

function databaseConfig(): array
{
    $configFile = __DIR__ . '/../config/config.php';
    if (!is_file($configFile)) {
        throw new RuntimeException(
            'Missing config/config.php. Copy config/config.example.php and add your MySQL settings.',
        );
    }

    return require $configFile;
}

// Initial setup connects to MySQL before the repairtrack database exists.
function connectDatabase(array $config, ?string $database, ?string $usernameOverride = null, ?string $passwordOverride = null): PDO
{
    $host = $config['host'] ?? 'localhost';
    $port = (int) ($config['port'] ?? 3306);
    $username = $usernameOverride ?? ($config['username'] ?? 'root');
    $password = $passwordOverride ?? ($config['password'] ?? '');

    $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
    if ($database !== null) {
        $dsn .= ";dbname={$database}";
    }

    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // TIMESTAMP values must match the UTC dates used by repair events and reports.
    $pdo->exec("SET time_zone = '+00:00'");

    return $pdo;
}
