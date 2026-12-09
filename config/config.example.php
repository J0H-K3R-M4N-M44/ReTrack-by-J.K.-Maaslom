<?php
// Copy this file to config.php and enter your local MySQL settings.
// config.php is ignored by Git so local passwords are not committed.
return [
    // Open assigned devices across all branches, excluding finished/cancelled work.
    'technician_active_limit' => 5,

    'host' => 'localhost',
    'port' => 3306,
    'database' => 'repairtrack',
    // Web application account: grant only required table-level DML; never use root for web requests.
    'username' => 'repairtrack_app',
    'password' => '', // Set the runtime account's unique password.

    // CLI-only schema upgrades; never use these credentials for web requests.
    'migration_username' => '',
    'migration_password' => '',
    // One-time schema bootstrap; this account needs database creation privileges.
    'setup_username' => '',
    'setup_password' => '',

    // Use the full site URL including the project folder, with no trailing slash.
    'app_url' => 'http://localhost/ReTrack-by-J.K.-Maaslom',
    // Use a real sender address accepted by your configured PHP mail server.
    'mail_from' => 'no-reply@example.com',

    // Google Maps JavaScript API key. Restrict it to your website referrers in Google Cloud.
    // Enable Maps JavaScript API and configure billing; leave blank to use navigation links only.
    'google_maps_api_key' => '',

    // Issuance only: create this private folder outside htdocs and this project.
    // Example on Windows: C:/repairtrack-private/intake (give PHP write access).
    'intake_storage_path' => '',
    // Private stock investigation attachments (JPEG, PNG, PDF) - outside project/web root.
    // Example on Windows: C:/repairtrack-private/inventory-evidence
    'inventory_evidence_path' => '',
    // Generate once: php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
    // Keep the generated key unchanged and private; it protects duplicate fingerprints.
    'intake_hmac_key' => '',
];
