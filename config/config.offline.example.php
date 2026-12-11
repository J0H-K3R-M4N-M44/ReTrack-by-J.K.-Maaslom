<?php
/**
 * RepairTrack OFFLINE Configuration Template (XAMPP / Laragon Localhost)
 * Copy to config/config.offline.php for local development (never committed to git).
 */

$common = is_file(__DIR__ . '/common.php') ? require __DIR__ . '/common.php' : [];

return array_replace_recursive($common, [
    'app' => [
        'env' => 'offline',
        'demo_mode' => true,
        'debug' => true,
        'force_https' => false,
        'assets_source' => 'local', // Serves self-hosted public/assets/vendor/* with zero internet required
        'allow_manual_reset_link' => true,
        'url' => 'http://localhost/RepairTrack/public',
    ],

    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'repairtrack',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
        'ssl' => false,
        'ssl_ca' => '',
    ],

    'email' => [
        'driver' => 'log', // 'smtp' | 'api' | 'log'
        'api_endpoint' => 'https://api.resend.com/emails',
        'api_key' => '',
        'from_email' => 'no-reply@repairtrack.local',
        'from_name' => 'RepairTrack Support',
        'check_dns' => false,
    ],

    'smtp' => [
        'enabled' => false,
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'encryption' => 'tls',
        'username' => '',
        'password' => '',
        'from_email' => '',
        'from_name' => 'RepairTrack Support',
    ],

    'sms' => [
        'provider' => 'mock', // 'textbee' | 'mock'
        'textbee_api_key' => '',
        'textbee_device_id' => '',
        'sender_name' => 'RepairTrack',
    ],
]);
