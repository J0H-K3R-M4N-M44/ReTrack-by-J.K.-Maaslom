<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/sms.php';
require_once __DIR__ . '/../app/mailer.php';

function notificationAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$configFile = __DIR__ . '/../config/config.php';
if (!is_file($configFile)) {
    throw new RuntimeException('Notification test requires the disposable CI config/config.php.');
}
$originalConfigBytes = file_get_contents($configFile);
if (!is_string($originalConfigBytes)) {
    throw new RuntimeException('Could not read disposable application config.');
}
$createdFiles = [];
try {
    $config = require $configFile;
    if (!is_array($config)) {
        throw new RuntimeException('Disposable application config must return an array.');
    }

    // Missing provider credentials must fail closed, not silently become mock success.
    $providerConfig = $config;
    $providerConfig['sms_driver'] = 'semaphore';
    $providerConfig['sms_api_key'] = '';
    if (file_put_contents($configFile, "<?php\nreturn " . var_export($providerConfig, true) . ";\n") === false) {
        throw new RuntimeException('Could not write isolated notification test config.');
    }
    $failedSms = sendRepairTrackSms('09171234567', 'Notification failure test');
    notificationAssert(($failedSms['status'] ?? '') === 'failed', 'Missing SMS provider credentials must return failed.');
    notificationAssert(($failedSms['provider_accepted'] ?? true) === false, 'Missing SMS credentials must not be provider accepted.');
    notificationAssert(($failedSms['delivered'] ?? true) === false, 'SMS must never claim handset delivery without delivery receipts.');
    notificationAssert(($failedSms['retry_required'] ?? false) === true, 'Failed SMS with an outbox copy must be marked for retry.');
    if (!empty($failedSms['outbox_file'])) {
        $createdFiles[] = __DIR__ . '/../storage/sms_outbox/' . basename($failedSms['outbox_file']);
    }

    // Restore normal test configuration and verify explicit mock mode is only a local log.
    if (file_put_contents($configFile, $originalConfigBytes) === false) {
        throw new RuntimeException('Could not restore disposable application config.');
    }
    $mockSms = sendRepairTrackSms('09171234567', 'Mock notification test');
    notificationAssert(($mockSms['status'] ?? '') === 'mock_logged', 'Mock SMS must be identified as mock_logged.');
    notificationAssert(($mockSms['delivered'] ?? true) === false, 'Mock SMS must not claim delivery.');
    if (!empty($mockSms['outbox_file'])) {
        $createdFiles[] = __DIR__ . '/../storage/sms_outbox/' . basename($mockSms['outbox_file']);
    }

    $invalidMail = sendRepairTrackMail('not-an-email', 'Test', 'Test', '<p>Test</p>');
    notificationAssert(($invalidMail['status'] ?? 'invalid_email') === 'invalid_email', 'Invalid email must be rejected.');

    $mail = sendRepairTrackMail('notification-test@example.invalid', 'Test Recipient', 'Notification test', '<p>Test body</p>');
    notificationAssert(($mail['status'] ?? '') === 'outbox_logged', 'Unconfigured email must be reported as outbox_logged.');
    notificationAssert(($mail['provider_accepted'] ?? true) === false, 'Outbox-only email must not be provider accepted.');
    notificationAssert(($mail['delivered'] ?? true) === false, 'Outbox-only email must not claim delivery.');
    if (!empty($mail['outbox_file'])) {
        $createdFiles[] = __DIR__ . '/../storage/mail_outbox/' . basename($mail['outbox_file']);
    }

    echo "PASS: notification provider failure, mock logging, outbox-only email and delivery-status semantics.\\n";
} finally {
    file_put_contents($configFile, $originalConfigBytes);
    foreach ($createdFiles as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
}
