<?php
declare(strict_types=1);

$failures = [];
function assertTrue(bool $cond, string $label, array &$failures): void {
    if ($cond) {
        echo "PASS: $label\n";
    } else {
        echo "FAIL: $label\n";
        $failures[] = $label;
    }
}

// Test A (LOGIC-01): Courier location isolation
$allLocSrc = file_get_contents(__DIR__ . '/../api/all_courier_locations.php');
assertTrue(
    str_contains($allLocSrc, 'cl.ticket_id = r.ticket_id AND cl.delivery_run_id = r.delivery_run_id'),
    'Test A: all_courier_locations.php joins courier_locations on both ticket_id and delivery_run_id',
    $failures
);

// Test B (LOGIC-02): Tile-cache write failure check
$tileSrc = file_get_contents(__DIR__ . '/../api/cache_viewport_tiles.php');
assertTrue(
    str_contains($tileSrc, '$written !== false && $written === strlen($bytes)') && str_contains($tileSrc, '@unlink($dest)'),
    'Test B: cache_viewport_tiles.php verifies written byte count and unlinks/counts failed writes',
    $failures
);

// Test C (LOGIC-03): SMS status & outbox check
require_once __DIR__ . '/../app/sms.php';
$smsRes = sendRepairTrackSms('09171234567', 'Regression test SMS');
assertTrue(
    isset($smsRes['status']) && in_array($smsRes['status'], ['mock_logged', 'sent', 'failed'], true) && array_key_exists('outbox_saved', $smsRes),
    'Test C: sendRepairTrackSms() returns explicit status and outbox_saved',
    $failures
);

// Test D (LOGIC-04): Mailer outbox persistence check
$mailerSrc = file_get_contents(__DIR__ . '/../app/mailer.php');
assertTrue(
    str_contains($mailerSrc, '$outboxSaved = $written !== false;') && str_contains($mailerSrc, "'ok' => (\$delivered || \$outboxSaved)"),
    'Test D: mailer.php checks outbox write success before reporting ok',
    $failures
);

if ($failures) {
    fwrite(STDERR, count($failures) . " regression check(s) failed.\n");
    exit(1);
}
echo "ALL LOGIC REGRESSION CHECKS PASSED.\n";
