<?php
// Copy this file to config.php for local/XAMPP setups, OR omit config.php in
// container/cloud deployments and supply REPAIRTRACK_* environment variables
// (see .env.example and docs/DEPLOYMENT_GUIDE.md).
// config.php is ignored by Git so local passwords are not committed.
return [
    // Open assigned devices across all branches, excluding finished/cancelled work.
    'technician_active_limit' => 5,

    'host' => 'localhost',
    'port' => 3306,
    'database' => 'repairtrack',
    // Optional TLS CA bundle for managed cloud MySQL (e.g. /etc/ssl/certs/ca-certificates.crt).
    'db_ssl_ca' => '',
    'db_ssl_verify' => true,
    // Web application account: table-level DML only; audit_events must be SELECT/INSERT only.
    'username' => 'repairtrack_app',
    'password' => '', // Set a unique password; never use root for web requests.

    // CLI-only schema upgrade account; never use this credential from PHP web routes.
    'migration_username' => 'repairtrack_migrator',
    'migration_password' => '',

    // CLI-only schema bootstrap and isolated demo seeding account used by tools/setup_db.php and tools/seed.php.
    // It needs database-creation rights; keep it separate from both accounts above.
    'setup_username' => 'repairtrack_setup',
    'setup_password' => '',

    // Use the full site URL including the project folder, with no trailing slash.
    'app_url' => 'http://localhost/ReTrack-by-J.K.-Maaslom',
    // Use a real sender address accepted by your configured PHP mail server.
    'mail_from' => 'no-reply@example.com',

    // SMTP is the preferred transport. Leave host/port blank for local outbox-only mode.
    'mail_host' => '',
    'mail_port' => '',
    'mail_username' => '',
    'mail_password' => '',
    'mail_encryption' => 'tls', // tls, ssl or none
    // PHP mail() is disabled unless explicitly enabled and no SMTP settings are supplied.
    'mail_allow_php_mail' => false,


    // Google Maps JavaScript API key. Restrict it to your website referrers in Google Cloud.
    // Enable Maps JavaScript API and configure billing; leave blank to use navigation links only.
    'google_maps_api_key' => '',

    // Issuance only: create this private folder outside htdocs and this project.
    // Example on Windows: C:/repairtrack-private/intake (give PHP write access).
    'intake_storage_path' => '',
    // Private stock investigation attachments (JPEG, PNG, PDF) - outside project/web root.
    // Example on Windows: C:/repairtrack-private/inventory-evidence
    'inventory_evidence_path' => '',
    'clamav_binary' => 'clamscan', // Required for PDF evidence uploads; install ClamAV on the host.
    // Generate once: php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
    // Keep the generated key unchanged and private; it protects duplicate fingerprints.
    'intake_hmac_key' => '',
];
