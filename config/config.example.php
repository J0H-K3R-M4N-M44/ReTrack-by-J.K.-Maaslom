<?php
/**
 * RepairTrack Application Configuration (Template)
 * Copy this file to config/config.php and update database, Gmail SMTP, and TextBee SMS settings.
 */

return [
    'app' => [
        'name' => 'RepairTrack',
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
    ],

    'email' => [
        // Transport driver: 'smtp' (Gmail App Password via PHPMailer), 'api' (HTTP JSON), or 'log' (demo mode)
        'driver' => 'log',
        'api_endpoint' => 'https://api.resend.com/emails',
        'api_key' => '',
        'from_email' => 'no-reply@repairtrack.local',
        'from_name' => 'RepairTrack Support',
        'check_dns' => false,
    ],

    'smtp' => [
        // Free Gmail SMTP: enable 2FA -> create App Password at myaccount.google.com/apppasswords
        'enabled' => false,
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'encryption' => 'tls',
        'username' => 'your-gmail@gmail.com',
        'password' => 'your-16-char-app-password',
        'from_email' => 'your-gmail@gmail.com',
        'from_name' => 'RepairTrack Support',
    ],

    'sms' => [
        // Provider: 'textbee' (Free Android SMS Gateway via textbee.dev) or 'mock' (logs to sms_logs only)
        'provider' => 'mock',
        'textbee_api_key' => '',
        'textbee_device_id' => '',
        'sender_name' => 'RepairTrack',
    ],
];
