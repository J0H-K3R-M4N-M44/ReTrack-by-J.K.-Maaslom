<?php
/**
 * RepairTrack OFFLINE Configuration Template (XAMPP / Laragon Localhost)
 * Copy to config/config.offline.php (or config/config.php) for local development.
 */

return [
    'app' => [
        'name' => 'RepairTrack',
        'env' => 'offline',
        'demo_mode' => true,
        'debug' => true,
        'force_https' => false,
        'url' => 'http://localhost/RepairTrack/public',
        'timezone' => 'Asia/Manila',
        'currency_symbol' => '₱',
        'default_diagnostic_fee' => 300.00,
        'quote_expiry_days' => 7,
        'quote_reminder_days' => 5,
        'max_upload_bytes' => 2 * 1024 * 1024, // 2 MB
        'allowed_image_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
    ],

    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'repairtrack',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
        'ssl' => false,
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
];
