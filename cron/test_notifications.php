<?php
/**
 * RepairTrack Live Notification & Contact Validation Verification Script
 * Usage:
 *   php cron/test_notifications.php
 *   php cron/test_notifications.php johnkervzmanatadmaaslom@gmail.com 09659425124
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Database;
use App\Core\Helpers;
use App\Services\ContactValidator;
use App\Services\NotificationService;

Helpers::bootstrapCliEnv($argv ?? []);
date_default_timezone_set((string) Helpers::config('app.timezone', 'Asia/Manila'));

$targetEmail = $argv[1] ?? 'johnkervzmanatadmaaslom@gmail.com';
$targetPhone = $argv[2] ?? '09659425124';

echo "=== RepairTrack Email & Phone Notification Verification ===\n\n";

// 1. Validate Email (Syntax + Live MX DNS check)
$emailCheck = ContactValidator::validateEmail($targetEmail);
$domain = substr(strrchr($emailCheck['normalized'], '@') ?: '', 1);
$hasMx = ($domain !== '' && function_exists('checkdnsrr')) ? (checkdnsrr($domain, 'MX') || checkdnsrr($domain, 'A')) : false;

echo "[EMAIL VALIDATION]\n";
echo "  Input      : {$targetEmail}\n";
echo "  Normalized : {$emailCheck['normalized']}\n";
echo "  Format OK  : " . ($emailCheck['valid'] ? 'YES' : 'NO (' . $emailCheck['error'] . ')') . "\n";
echo "  MX/A DNS   : " . ($hasMx ? "PASS ({$domain} accepts mail)" : "UNVERIFIED") . "\n\n";

// 2. Validate Phone (PH Mobile + E.164 normalization)
$phoneCheck = ContactValidator::validatePhone($targetPhone);
echo "[PHONE VALIDATION]\n";
echo "  Input      : {$targetPhone}\n";
echo "  Normalized : {$phoneCheck['normalized']}\n";
echo "  E.164      : {$phoneCheck['e164']}\n";
echo "  Format OK  : " . ($phoneCheck['valid'] ? 'YES' : 'NO (' . $phoneCheck['error'] . ')') . "\n\n";

$notifier = new NotificationService();

// 3. Send Test Email (Gmail SMTP / API / Log)
echo "[EMAIL DISPATCH]\n";
$emailDriver = Helpers::config('email.driver', 'log');
$smtpEnabled = (bool) Helpers::config('smtp.enabled', false);
echo "  Config     : email.driver={$emailDriver}, smtp.enabled=" . ($smtpEnabled ? 'true' : 'false') . "\n";

$html = $notifier->renderTemplate(
    'RepairTrack Live Notification Test',
    '<p>Hello!</p><p>This is a live verification email from <strong>RepairTrack</strong> confirming your email integration is working properly.</p>'
);
$emailSent = $notifier->sendEmail(
    $emailCheck['normalized'],
    'RepairTrack Test Recipient',
    '[RepairTrack] Live Email Verification Test',
    $html,
    'live_test'
);

$pdo = Database::getConnection();
$lastEmailLog = $pdo->query('SELECT status, error_message FROM notifications_log ORDER BY id DESC LIMIT 1')->fetch();
echo "  Result     : " . ($emailSent ? 'SENT LIVE' : strtoupper((string) ($lastEmailLog['status'] ?? 'LOGGED'))) . "\n";
if (!empty($lastEmailLog['error_message'])) {
    echo "  Details    : {$lastEmailLog['error_message']}\n";
}
echo "\n";

// 4. Send Test SMS (TextBee / Mock)
echo "[SMS DISPATCH]\n";
$smsProvider = Helpers::config('sms.provider', 'mock');
$tbReady = !empty(Helpers::config('sms.textbee_api_key')) && !empty(Helpers::config('sms.textbee_device_id'));
echo "  Config     : sms.provider={$smsProvider}, textbee_configured=" . ($tbReady ? 'true' : 'false') . "\n";

$smsSent = $notifier->sendSms(
    $phoneCheck['normalized'],
    'RepairTrack Test: Your SMS notification integration is working!',
    'live_test'
);
$lastSmsLog = $pdo->query('SELECT provider, status FROM sms_logs ORDER BY id DESC LIMIT 1')->fetch();
echo "  Provider   : " . ($lastSmsLog['provider'] ?? 'mock') . "\n";
echo "  Result     : " . strtoupper((string) ($lastSmsLog['status'] ?? 'logged')) . "\n\n";

echo "=== Done ===\n";
