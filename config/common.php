<?php
/**
 * RepairTrack Shared Environment-Neutral Application Defaults
 * Extended cleanly by both config.offline*.php and config.online*.php.
 */

return [
    'app' => [
        'name' => 'RepairTrack',
        'timezone' => 'Asia/Manila',
        'currency_symbol' => '₱',
        'default_diagnostic_fee' => 300.00,
        'quote_expiry_days' => 7,
        'quote_reminder_days' => 5,
        'max_upload_bytes' => 2 * 1024 * 1024, // 2 MB
        'allowed_image_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
    ],
];
