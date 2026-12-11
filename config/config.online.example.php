<?php
/**
 * RepairTrack ONLINE Configuration Template (Render / Koyeb / Cloud Docker + Free Cloud MySQL)
 * Reads credentials strictly from Environment Variables. Demo mode is always OFF.
 * Copy to config/config.online.php for file overrides, or rely purely on ENV vars.
 */

$common = is_file(__DIR__ . '/common.php') ? require __DIR__ . '/common.php' : [];

$env = static fn(string $key, string $default = ''): string => ($v = getenv($key)) !== false && $v !== '' ? $v : $default;
$boolEnv = static fn(string $key, bool $default = false): bool => ($v = getenv($key)) !== false && $v !== ''
    ? in_array(strtolower($v), ['1', 'true', 'yes', 'on'], true)
    : $default;

return array_replace_recursive($common, [
    'app' => [
        'env' => 'online',
        'demo_mode' => false,
        'debug' => $boolEnv('APP_DEBUG', false),
        'force_https' => $boolEnv('FORCE_HTTPS', true),
        'assets_source' => $env('ASSETS_SOURCE', 'cdn'), // 'cdn' | 'local'
        'allow_manual_reset_link' => $boolEnv('ALLOW_MANUAL_RESET_LINK', false),
        'url' => rtrim($env('APP_URL', ''), '/'),
        'timezone' => $env('APP_TIMEZONE', $common['app']['timezone'] ?? 'Asia/Manila'),
    ],

    'db' => [
        'host' => $env('DB_HOST', '127.0.0.1'),
        'port' => (int) $env('DB_PORT', '3306'),
        'name' => $env('DB_NAME', 'repairtrack'),
        'user' => $env('DB_USER', 'root'),
        'pass' => $env('DB_PASS', ''),
        'charset' => 'utf8mb4',
        'ssl' => $boolEnv('DB_SSL', true),
        'ssl_ca' => $env('DB_SSL_CA', ''),
    ],

    'email' => [
        'driver' => $env('EMAIL_DRIVER', $boolEnv('SMTP_ENABLED', false) ? 'smtp' : 'log'),
        'api_endpoint' => $env('EMAIL_API_ENDPOINT', 'https://api.resend.com/emails'),
        'api_key' => $env('EMAIL_API_KEY', ''),
        'from_email' => $env('MAIL_FROM_EMAIL', $env('SMTP_USER', 'no-reply@repairtrack.local')),
        'from_name' => $env('MAIL_FROM_NAME', 'RepairTrack Support'),
        'check_dns' => $boolEnv('EMAIL_CHECK_DNS', true),
    ],

    'smtp' => [
        'enabled' => $boolEnv('SMTP_ENABLED', false),
        'host' => $env('SMTP_HOST', 'smtp.gmail.com'),
        'port' => (int) $env('SMTP_PORT', '587'),
        'encryption' => $env('SMTP_ENCRYPTION', 'tls'),
        'username' => $env('SMTP_USER', ''),
        'password' => $env('SMTP_PASS', ''),
        'from_email' => $env('MAIL_FROM_EMAIL', $env('SMTP_USER', '')),
        'from_name' => $env('MAIL_FROM_NAME', 'RepairTrack Support'),
    ],

    'sms' => [
        'provider' => $env('SMS_PROVIDER', $env('TEXTBEE_API_KEY') !== '' ? 'textbee' : 'mock'),
        'textbee_api_key' => $env('TEXTBEE_API_KEY', ''),
        'textbee_device_id' => $env('TEXTBEE_DEVICE_ID', ''),
        'sender_name' => $env('SMS_SENDER_NAME', 'RepairTrack'),
    ],
]);
