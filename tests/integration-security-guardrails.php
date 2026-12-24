<?php
declare(strict_types=1);

/**
 * Static integration security guardrails for the fused integrate-main-features branch.
 * Enforces active security invariants across redesigned mailer/reset, courier/tracking,
 * offline tile delivery/caching, JSON CSRF boundaries, SMS transport, and clean webroot.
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

// 1. Password-reset & mailer redaction invariants (no plaintext bearer links stored or exposed).
$passwordReset = $read('app/password_reset.php');
$mailer = $read('app/mailer.php');
$outboxAdmin = $read('admin/mail_outbox.php');
$assert($passwordReset !== '', 'Password-reset implementation is missing.');
$assert(str_contains($passwordReset, 'FOR UPDATE'), 'Password-reset request must serialize concurrent requests with FOR UPDATE.');
$assert(str_contains($mailer, 'repairTrackMailTransportStatus'), 'Mailer transport diagnostics helper is missing.');
$assert(str_contains($mailer, 'redact') || str_contains($mailer, 'sensitive'), 'Mailer must support redacting sensitive messages such as password reset links.');
$assert(!str_contains($outboxAdmin, 'reset_password.php?token='), 'Admin mail outbox must never expose password-reset tokens.');

// 2. Courier location & public tracking access-control invariants.
$getLoc = $read('api/get_location.php');
$courierLoc = $read('api/courier_location.php');
$allCourierLoc = $read('api/all_courier_locations.php');
$assert(str_contains($getLoc, "['public_tracking']") && str_contains($getLoc, 'http_response_code(403)'),
    'api/get_location.php must require authenticated staff or a verified public tracking session.');
$assert(str_contains($courierLoc, "delivery.run.execute") && str_contains($courierLoc, 'csrfIsValid('),
    'api/courier_location.php must enforce courier execution capability and CSRF validation.');
$assert(str_contains($allCourierLoc, 'deliveryCanManage(') && str_contains($allCourierLoc, 'user_branch_assignments'),
    'api/all_courier_locations.php must enforce delivery management capability and branch assignment scope.');

// 3. Offline tile serving & viewport caching security invariants (merged Legacy-Main + integrity-review).
$tilesApi = $read('api/tiles.php');
$cacheTilesApi = $read('api/cache_viewport_tiles.php');
$assert($tilesApi !== '', 'api/tiles.php is missing.');
$assert(!str_contains($tilesApi, 'file_put_contents') && !str_contains($tilesApi, 'rename('),
    'api/tiles.php must never persist unauthenticated public tile fetches to disk.');
$assert(str_contains($tilesApi, 'X-Content-Type-Options: nosniff'),
    'api/tiles.php must send X-Content-Type-Options: nosniff.');
$assert(str_contains($tilesApi, 'image/webp') && str_contains($tilesApi, 'tile_row IN (?, ?)'),
    'api/tiles.php must retain Legacy-Main multi-format MIME detection and dual TMS/XYZ MBTiles lookup.');
$assert(str_contains($cacheTilesApi, 'deliveryCanManage(') && str_contains($cacheTilesApi, 'csrfIsValid(') &&
    str_contains($cacheTilesApi, 'tile-cache-global'),
    'api/cache_viewport_tiles.php must enforce delivery management capability, CSRF validation, and shared rate limiting.');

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

// 5. SMS provider credentials must travel via POST body and never in a GET query string.
$smsSource = $read('app/sms.php');
$assert($smsSource !== '', 'app/sms.php is missing.');
$assert(
    preg_match('/(?:CURLOPT_POST|\'method\'\s*=>\s*\'POST\'|"method"\s*=>\s*"POST")/i', $smsSource) === 1,
    'SMS adapter must use an explicit POST request.',
);
$assert(!preg_match('/api\.semaphore\.co[^\n]*\?[^\n]*(?:apikey|api_key|\$payload)/i', $smsSource),
    'SMS API key or payload must never appear in a GET query string.');

// 6. Research/support DOCX files must not sit in the repository/web root.
$rootDocs = glob($root . DIRECTORY_SEPARATOR . '*.docx') ?: [];
$assert($rootDocs === [], 'A DOCX research/support file is present at repository root.');

// 7. Canonical role capability parity & WP-4/WP-6 presentation contracts.
$deviceView = $read('views/console/device.php');
$issueView = $read('views/intake/issue.php');
$quoteEditorView = $read('views/quotes/editor.php');
$assert(!str_contains($deviceView, "['ADMIN', 'MANAGER']"), 'views/console/device.php must not hardcode legacy-only ADMIN/MANAGER role arrays.');
$assert(str_contains($deviceView, 'consoleCanAssignTechnicians(') && str_contains($deviceView, 'Estimate summary'),
    'views/console/device.php must use canonical capability checks and render the Glance-Quote summary.');
$assert(!str_contains($issueView, "['ADMIN','MANAGER']"), 'views/intake/issue.php must use locations.manage capability instead of legacy role array.');
$assert(!str_contains($quoteEditorView, "['ADMIN', 'MANAGER']"), 'views/quotes/editor.php must use inventory.manage capability instead of legacy role array.');
$assert(str_contains($read('views/intake/create.php'), 'Bundle policy:') && str_contains($read('views/public/tracking.php'), 'as one bundle'),
    'WP-4 Option A multi-device bundle policy wording must remain visible in intake and public tracking.');

// 8. Multi-device evidence integrity, signature capture, drawer POST resilience, and production User-Agent hygiene.
$evidenceSource = $read('app/intake/evidence.php');
$signatureJs = $read('js/intake-signature.js');
$drawerJs = $read('js/workspace-drawer.js');
$mapJs = $read('js/leaflet-offline-map.js');
$assert(!str_contains($tilesApi, 'RepairTrack-UAT') && !str_contains($cacheTilesApi, 'RepairTrack-UAT'),
    'Map tile clients must not send hardcoded localhost/RepairTrack-UAT User-Agent headers.');
$assert(str_contains($evidenceSource, '/^[a-f0-9]{48}\.(jpg|png)$/D') && str_contains($evidenceSource, "'photo_' . \$seq"),
    'app/intake/evidence.php must anchor filenames with /D and verify photo_2+ multi-device evidence.');
$assert(str_contains($signatureJs, "fileInput.addEventListener('change'") && str_contains($signatureJs, "exportCtx.fillStyle = '#ffffff'") && str_contains($signatureJs, 'let submitting = false'),
    'js/intake-signature.js must respect paper-form uploads, export on a solid white backdrop, and block double submits.');
$assert(str_contains($drawerJs, 'new AbortController()') && str_contains($drawerJs, 'inFlightPost') && str_contains($drawerJs, 'rt-drawer-error'),
    'js/workspace-drawer.js must guard concurrent POSTs, enforce timeouts, and show accessible in-drawer POST error banners.');
$assert(str_contains($mapJs, 'new AbortController()'),
    'js/leaflet-offline-map.js must enforce a fetch timeout in cacheArea().');

// 9. WP-8 accessible ticket card deck & staff motion search-button contract.
$consoleHome = $read('views/console/home.php');
$cardDeckJs = $read('js/ticket-card-deck.js');
$workspaceCss = $read('css/workspace-design.css');
$assert($cardDeckJs !== '' && str_contains($cardDeckJs, 'ArrowLeft') && str_contains($cardDeckJs, 'ArrowRight') &&
    str_contains($cardDeckJs, 'prefers-reduced-motion: reduce'),
    'js/ticket-card-deck.js must provide keyboard navigation and respect prefers-reduced-motion.');
$assert(str_contains($consoleHome, 'data-card-deck-root') && str_contains($consoleHome, 'data-deck-prev') &&
    str_contains($consoleHome, 'data-deck-next') && str_contains($consoleHome, 'aria-live="polite"'),
    'views/console/home.php must render the accessible WP-8 card deck controls and live position status.');
$assert(!str_contains($consoleHome, "setAttribute('draggable'") && !str_contains($consoleHome, 'is-drop-target'),
    'views/console/home.php must not retain misleading fake drag-and-drop handlers on status-board cards.');
preg_match('/<form class="console-search"[\s\S]*?<\/form>/', $consoleHome, $searchFormMatch);
$searchFormHtml = $searchFormMatch[0] ?? '';
$assert(substr_count($searchFormHtml, 'secondary-btn') === 1 && str_contains($searchFormHtml, 'rt-qr-scan-btn'),
    'views/console/home.php .console-search must keep exactly one .secondary-btn (Search) and a separate .rt-qr-scan-btn.');
$assert(str_contains($workspaceCss, 'rt-deck-slide-next') && str_contains($workspaceCss, '.rt-layout .rt-deck-card'),
    'css/workspace-design.css must style the WP-8 card deck with reduced-motion fallback.');

// 10. WP-9 private evidence integrity, download headers, registry scoping, and safe orphan cleanup.
$intakeEvidenceRoute = $read('admin/intake_evidence.php');
$evidenceRegistry = $read('app/console/evidence.php');
$intakeCleanupCli = $read('tools/cleanup_intake_evidence.php');
$assert(str_contains($intakeEvidenceRoute, 'X-Frame-Options: DENY') &&
    str_contains($intakeEvidenceRoute, 'photo_sha256') &&
    str_contains($intakeEvidenceRoute, 'hash_equals(') &&
    str_contains($intakeEvidenceRoute, "Content-Disposition: ' . \$disposition"),
    'admin/intake_evidence.php must enforce X-Frame-Options: DENY, SHA-256 verification, and safe attachment download mode.');
$assert($evidenceRegistry !== '' &&
    str_contains($evidenceRegistry, 'consoleCanViewEvidence(') &&
    str_contains($evidenceRegistry, 'user_branch_assignments') &&
    str_contains($evidenceRegistry, 'b.is_active = 1') &&
    str_contains($evidenceRegistry, "'stock_evidence.php?id='"),
    'app/console/evidence.php must enforce capability, active branch assignment, and download-only stock links.');
$assert($intakeCleanupCli !== '' &&
    str_contains($intakeCleanupCli, "PHP_SAPI !== 'cli'") &&
    str_contains($intakeCleanupCli, '--apply') &&
    str_contains($intakeCleanupCli, '/^[a-f0-9]{48}\.(jpg|png)$/D') &&
    str_contains($intakeCleanupCli, 'repair_tickets') &&
    str_contains($intakeCleanupCli, 'ticket_device_photos') &&
    str_contains($intakeCleanupCli, 'ticket_device_acknowledgments'),
    'tools/cleanup_intake_evidence.php must be CLI-only, dry-run by default, anchored with /D, and check all 3 DB reference tables.');

if ($failures) {
    fwrite(STDERR, 'FAIL: ' . count($failures) . " of {$checks} security guardrails failed.\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, "- {$failure}\n");
    }
    exit(1);
}

echo "PASS: {$checks} fused integration security guardrails verified.\n";
