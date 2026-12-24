<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/web.php';

/**
 * Send an SMS via Semaphore PH when configured, or log to storage/sms_outbox/ in offline UAT mode.
 */
function sendRepairTrackSms(string $phone, string $message): array
{
    $clean = preg_replace('/\s+/', '', trim($phone));
    if (!preg_match('/^(\+?63|0)[0-9]{9,10}$/', (string) $clean)) {
        return ['ok' => false, 'mode' => 'invalid_phone', 'status' => 'invalid_phone', 'provider_accepted' => false, 'delivered' => false, 'outbox_saved' => false, 'retry_required' => false];
    }

    $cfg = [];
    try {
        $cfg = databaseConfig();
    } catch (Throwable) {
        $cfg = [];
    }

    $driver = (string) ($cfg['sms_driver'] ?? 'mock');
    $apiKey = trim((string) ($cfg['sms_api_key'] ?? ''));
    $sender = trim((string) ($cfg['sms_sender_name'] ?? 'SEMAPHORE'));
    $mode = $driver === 'mock' ? 'mock' : 'semaphore';
    $providerAccepted = false;
    $providerStatus = null;
    $providerError = null;

    if ($driver === 'semaphore' && $apiKey !== '') {
        $payload = http_build_query([
            'apikey' => $apiKey,
            'number' => $clean,
            'message' => $message,
            'sendername' => $sender !== '' ? $sender : 'SEMAPHORE',
        ]);
        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $payload,
                'timeout' => 8,
            ],
        ]);
        $resp = @file_get_contents('https://api.semaphore.co/api/v4/messages', false, $ctx);
        if (is_string($resp)) {
            $json = json_decode($resp, true);
            $providerStatus = is_array($json) && isset($json[0]['status'])
                ? (string) $json[0]['status'] : null;
            if (in_array($providerStatus, ['Queued', 'Sent'], true)) {
                $providerAccepted = true;
            } else {
                $providerError = 'Semaphore did not accept the message.';
            }
        } else {
            $providerError = 'Semaphore request failed or timed out.';
        }
    } elseif ($driver !== 'mock') {
        $providerError = 'SMS provider is selected but its API key is missing or invalid.';
    }

    $outboxDir = __DIR__ . '/../storage/sms_outbox';
    $outboxSaved = false;
    $outboxFile = null;
    if (is_dir($outboxDir) || @mkdir($outboxDir, 0755, true)) {
        $id = gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4));
        $outboxFile = $id . '.json';
        $filePath = $outboxDir . '/' . $outboxFile;
        $recordJson = json_encode(
            [
                'id' => $id,
                'created_at_utc' => gmdate('Y-m-d H:i:s'),
                'to_phone' => $clean,
                'message' => $message,
                'delivery_mode' => $providerAccepted ? 'semaphore_accepted' : ($driver === 'mock' ? 'mock' : 'semaphore_failed'),
                'delivery_status' => $providerAccepted ? 'provider_accepted' : ($driver === 'mock' ? 'mock_logged' : 'provider_failed'),
                'provider_status' => $providerStatus,
                'provider_error' => $providerError,
            ],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );
        $written = @file_put_contents($filePath, $recordJson);
        $outboxSaved = is_int($written) && $written === strlen($recordJson);
        if (!$outboxSaved) {
            @unlink($filePath);
            $outboxFile = null;
        }
    }

    $mockLogged = ($driver === 'mock' && $outboxSaved);
    $status = $providerAccepted ? 'provider_accepted' : ($mockLogged ? 'mock_logged' : 'failed');
    if (!$outboxSaved) {
        error_log('RepairTrack SMS outbox write failed.');
    }
    return [
        'ok' => ($providerAccepted || $mockLogged),
        'mode' => $mode,
        'status' => $status,
        'provider_accepted' => $providerAccepted,
        // Semaphore Queued/Sent confirms gateway acceptance, not handset delivery.
        'delivered' => false,
        'provider_status' => $providerStatus,
        'error' => $providerError,
        'outbox_saved' => $outboxSaved,
        'outbox_file' => $outboxFile,
        'retry_required' => (!$providerAccepted && $outboxSaved && $driver !== 'mock'),
    ];
}
