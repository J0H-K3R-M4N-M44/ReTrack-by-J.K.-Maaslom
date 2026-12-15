<?php
/**
 * RepairTrack Quote Expiry & Reminder Cron Script
 *
 * Run via Linux cron:
 *   0 * * * * php /path/to/RepairTrack/cron/check_quote_expiry.php
 *
 * Run via Windows Task Scheduler (XAMPP):
 *   C:\xampp\php\php.exe C:\xampp\htdocs\RepairTrack\cron\check_quote_expiry.php
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Helpers;
use App\Services\QuoteExpiryService;

date_default_timezone_set((string) Helpers::config('app.timezone', 'Asia/Manila'));

$lockDir = dirname(__DIR__) . '/storage/logs';
if (!is_dir($lockDir)) {
    @mkdir($lockDir, 0775, true);
}
$lockHandle = @fopen($lockDir . '/expiry_cron.lock', 'c');
if ($lockHandle && !flock($lockHandle, LOCK_EX | LOCK_NB)) {
    echo '[' . date('Y-m-d H:i:s') . "] Quote expiry check skipped (already running).\n";
    exit(0);
}

try {
    $service = new QuoteExpiryService();
    $summary = $service->run();

    echo sprintf(
        "[%s] RepairTrack Quote Expiry Check Complete | Reminders Sent: %d | Quotes Expired: %d%s | Unclaimed >30d: %d\n",
        date('Y-m-d H:i:s'),
        $summary['reminders_sent'],
        $summary['quotes_expired'],
        !empty($summary['expired_codes']) ? ' | Expired Tickets: ' . implode(', ', $summary['expired_codes']) : '',
        (int) ($summary['unclaimed_over_30_days'] ?? 0)
    );
} finally {
    if ($lockHandle) {
        flock($lockHandle, LOCK_UN);
        fclose($lockHandle);
    }
}
