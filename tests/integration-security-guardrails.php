<?php
declare(strict_types=1);

/**
 * Static integration guardrails for source-snapshot security blockers.
 * This suite verifies that unsafe source-only features stay excluded from the
 * Visual-based integration candidate until they are redesigned and approved.
 * It does not replace runtime authorization, host, penetration or UAT testing.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

$root = dirname(__DIR__);
$failures = [];
$checks = 0;

$assert = static function (bool $condition, string $message) use (&$failures, &$checks): void {
    $checks++;
    if (!$condition) {
        $failures[] = $message;
    }
};
$path = static fn(string $relative): string => $root . DIRECTORY_SEPARATOR .
    str_replace('/', DIRECTORY_SEPARATOR, $relative);
$read = static function (string $relative) use ($path): string {
    $file = $path($relative);
    return is_file($file) ? (string) file_get_contents($file) : '';
};

// 1. Password-reset bearer links must not be archived or rendered to staff.
$assert(!is_file($path('app/mailer.php')), 'Unsafe mailer/outbox implementation was imported.');
$assert(!is_file($path('admin/mail_outbox.php')), 'Staff-accessible email outbox was imported.');
$assert(!is_file($path('app/notify.php')), 'Unreviewed notification dispatcher was imported.');
$assert(!is_dir($path('storage/mail_outbox')), 'Mail outbox storage directory exists in the integration tree.');
$passwordReset = $read('app/password_reset.php');
$assert($passwordReset !== '', 'Visual password-reset implementation is missing.');
$assert(!str_contains($passwordReset, "require_once __DIR__ . '/mailer.php'"), 'Password reset depends on the outbox mailer.');
$assert(!str_contains($passwordReset, 'storage/mail_outbox'), 'Password reset references archived mail content.');
$assert(!str_contains($passwordReset, 'html_body'), 'Password reset exposes archived message-body fields.');
$assert(!str_contains($read('views/workspace/navigation.php'), 'mail_outbox.php'), 'Staff navigation exposes an email outbox.');

// 2. Customer tracking must expose saved branch custody/status, never live courier GPS.
$assert(!is_file($path('api/get_location.php')), 'Customer-accessible live courier location endpoint was imported.');
$assert(!is_file($path('api/courier_location.php')), 'Courier GPS write endpoint was imported.');
$assert(!is_file($path('api/all_courier_locations.php')), 'Live courier location listing endpoint was imported.');
$assert(!is_file($path('database/migrations/courier_locations.sql')), 'Courier GPS migration was imported.');
$assert(!str_contains($read('database/schema.sql'), 'CREATE TABLE IF NOT EXISTS courier_locations'), 'Courier GPS table exists in the integration schema.');
$publicTracking = strtolower($read('views/public/tracking.php'));
$publicMapJs = strtolower($read('js/public-location-map.js'));
$assert(!str_contains($publicTracking, 'public-live-courier'), 'Customer tracking contains live-courier markup.');
$assert(!str_contains($publicTracking, 'data-ticket-id='), 'Customer tracking contains a courier-ticket polling hook.');
$assert(!str_contains($publicMapJs, 'get_location.php'), 'Public map JavaScript calls the live-location endpoint.');
$assert(!str_contains($publicMapJs, 'courier_locations'), 'Public map JavaScript references courier GPS data.');

// 3. Unprotected tile delivery/cache operations remain excluded until split safely.
$assert(!is_file($path('api/tiles.php')), 'Unauthenticated tile endpoint was imported.');
$assert(!is_file($path('api/cache_viewport_tiles.php')), 'Unthrottled tile-cache endpoint was imported.');
$assert(!is_file($path('js/leaflet-offline-map.js')), 'Offline map client was imported without a reviewed tile architecture.');
$assert(!is_file($path('tools/cache_offline_tiles.php')), 'Offline tile cache tool was imported without a security review.');

// 4. Any session-authenticated route that reads a JSON request body must validate CSRF.
$scanRoots = ['admin', 'app', 'api'];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
    $root,
    FilesystemIterator::SKIP_DOTS,
));
foreach ($iterator as $file) {
    if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
        continue;
    }
    $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    $top = explode('/', $relative, 2)[0] ?? '';
    if (!in_array($top, $scanRoots, true)) {
        continue;
    }
    $source = (string) file_get_contents($file->getPathname());
    if (str_contains($source, 'php://input')) {
        $assert(str_contains($source, 'csrfIsValid('), $relative . ' reads php://input without an explicit CSRF check.');
    }
}

// 5. SMS provider credentials must never travel in a GET query string.
// The source SMS adapter is deliberately not imported. If a future adapter is
// introduced, it must use POST and keep credentials out of URLs and logs.
$smsFile = $path('app/sms.php');
$assert(!is_file($smsFile), 'Unreviewed SMS adapter was imported.');
if (is_file($smsFile)) {
    $smsSource = (string) file_get_contents($smsFile);
    $assert(
        preg_match('/(?:CURLOPT_POST|\'method\'\s*=>\s*\'POST\'|\"method\"\s*=>\s*\"POST\")/i', $smsSource) === 1,
        'SMS adapter does not use an explicit POST request.',
    );
    $assert(!preg_match('/api\.semaphore\.co[^\n]*\?[^\n]*(?:apikey|api_key)/i', $smsSource), 'SMS API key appears in a GET URL.');
}

// 6. The research DOCX must not sit in the application/release root.
$rootDocs = glob($root . DIRECTORY_SEPARATOR . '*.docx') ?: [];
$assert($rootDocs === [], 'A DOCX research/support file is present at repository root.');

if ($failures) {
    fwrite(STDERR, "FAIL: " . count($failures) . " of {$checks} security guardrails failed.\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, "- {$failure}\n");
    }
    exit(1);
}

echo "PASS: {$checks} integration security guardrails. Unsafe source-only features remain excluded; runtime/host validation is still required.\n";
