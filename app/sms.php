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
        return ['ok' => false, 'mode' => 'invalid_phone'];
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
    $mode = 'mock';
    $delivered = false;

    if ($driver === 'semaphore' && $apiKey !== '') {
        $payload = http_build_query([
            'apikey' => $apiKey,
            'number' => $clean,
            'message' => $message,
            'sendername' => $sender !== '' ? $sender : 'SEMAPHORE',
        ]);
        $ctx = stream_context_create(['http' => ['method' => 'GET', 'timeout' => 8]]);
        $resp = @file_get_contents('https://api.semaphore.co/api/v4/messages?' . $payload, false, $ctx);
        if (is_string($resp)) {
            $json = json_decode($resp, true);
            if (isset($json[0]['status']) && in_array($json[0]['status'], ['Queued', 'Sent'], true)) {
                $mode = 'semaphore';
                $delivered = true;
            }
        }
    }

    $outboxDir = __DIR__ . '/../storage/sms_outbox';
    $outboxSaved = false;
    if (is_dir($outboxDir) || @mkdir($outboxDir, 0755, true)) {
        $id = gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4));
        $written = @file_put_contents(
            $outboxDir . '/' . $id . '.json',
            json_encode(
                [
                    'id' => $id,
                    'created_at_utc' => gmdate('Y-m-d H:i:s'),
                    'to_phone' => $clean,
                    'message' => $message,
                    'delivery_mode' => $mode,
                ],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
            ),
        );
        $outboxSaved = $written !== false;
    }

    $providerFailed = ($driver === 'semaphore' && $apiKey !== '' && !$delivered);
    $status = $delivered ? 'sent' : ($providerFailed ? 'failed' : ($outboxSaved ? 'mock_logged' : 'failed'));
    return ['ok' => ($delivered || ($outboxSaved && !$providerFailed)), 'mode' => $mode, 'status' => $status, 'delivered' => $delivered, 'outbox_saved' => $outboxSaved];
}
