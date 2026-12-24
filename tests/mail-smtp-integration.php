<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' || getenv('REPAIRTRACK_SMTP_INTEGRATION') !== '1') {
    fwrite(STDERR, "This test requires the explicit isolated SMTP integration flag.\n");
    exit(2);
}
require_once __DIR__ . '/../app/mailer.php';

function smtpIntegrationExpect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo "PASS {$message}\n";
}

$config = databaseConfig();
smtpIntegrationExpect(($config['mail_host'] ?? '') === '127.0.0.1'
    && (int) ($config['mail_port'] ?? 0) === 25287
    && ($config['mail_encryption'] ?? '') === 'none'
    && empty($config['mail_username']) && empty($config['mail_password']),
    'SMTP integration points only to the unauthenticated loopback stub');

$results = [];
try {
    $results['accepted'] = sendRepairTrackMail(
        'accepted@example.test', 'SMTP Acceptance Fixture', 'SMTP acceptance integration',
        '<p>Local SMTP acceptance fixture.</p>', 'Local SMTP acceptance fixture.',
    );
    smtpIntegrationExpect($results['accepted']['provider_accepted'] === true
        && $results['accepted']['status'] === 'provider_accepted'
        && $results['accepted']['delivered'] === false,
        'real SMTP dialogue accepts a message without claiming inbox delivery');

    $results['rejected'] = sendRepairTrackMail(
        'rejected@example.test', 'SMTP Rejection Fixture', 'SMTP rejection integration',
        '<p>Local SMTP rejection fixture.</p>', 'Local SMTP rejection fixture.',
    );
    smtpIntegrationExpect($results['rejected']['provider_accepted'] === false
        && $results['rejected']['status'] === 'provider_rejected'
        && $results['rejected']['retry_required'] === true
        && $results['rejected']['outbox_saved'] === true,
        'real SMTP 550 recipient rejection remains retryable and safely archived');

    $results['timeout'] = sendRepairTrackMail(
        'timeout@example.test', 'SMTP Timeout Fixture', 'SMTP timeout integration',
        '<p>Local SMTP timeout fixture.</p>', 'Local SMTP timeout fixture.',
    );
    smtpIntegrationExpect($results['timeout']['provider_accepted'] === false
        && $results['timeout']['status'] === 'smtp_timeout'
        && $results['timeout']['retry_required'] === true
        && $results['timeout']['outbox_saved'] === true,
        'real SMTP greeting timeout is classified and remains retryable; actual='
            . json_encode(array_intersect_key($results['timeout'], array_flip([
                'status', 'retry_required', 'outbox_saved', 'provider_accepted',
            ]))));
} finally {
    foreach ($results as $result) {
        if (!empty($result['outbox_file'])) {
            $path = __DIR__ . '/../storage/mail_outbox/' . basename((string) $result['outbox_file']);
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
