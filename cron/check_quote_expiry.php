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

Helpers::bootstrapCliEnv($argv ?? []);
date_default_timezone_set((string) Helpers::config('app.timezone', 'Asia/Manila'));

$service = new QuoteExpiryService();
$summary = $service->run();

echo sprintf(
    "[%s] RepairTrack Quote Expiry Check Complete | Reminders Sent: %d | Quotes Expired: %d%s\n",
    date('Y-m-d H:i:s'),
    $summary['reminders_sent'],
    $summary['quotes_expired'],
    !empty($summary['expired_codes']) ? ' | Expired Tickets: ' . implode(', ', $summary['expired_codes']) : ''
);
