<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/../app/mailer.php';
$queueWorker = file_get_contents(__DIR__ . '/../tools/process_mail_queue.php');
mailSecurityCheck(is_string($queueWorker) &&
    str_contains($queueWorker, "m.visibility = 'CUSTOMER'") &&
    str_contains($queueWorker, "cc.verified_at IS NOT NULL") &&
    str_contains($queueWorker, "ORDER BY cc.preferred_for_notifications DESC, cc.is_primary DESC") &&
    str_contains($queueWorker, "th.response_state"),
    'Customer reply delivery must use only public messages and a verified contact, preferring configured contacts when present.');
mailSecurityCheck(str_contains($queueWorker, "'WAITING_INTERNAL' => 'The service team is coordinating your repair'"),
    'Customer email status labels must safely represent internal coordination without exposing internal note content.');


function mailSecurityCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$outboxOnlyTransport = repairTrackMailTransportStatus([
    'mail_from' => 'no-reply@example.test',
]);
mailSecurityCheck(
    $outboxOnlyTransport['mode'] === 'outbox' && !$outboxOnlyTransport['ready'],
    'Missing SMTP must be reported as outbox-only, not as delivered.',
);
$invalidSmtpTransport = repairTrackMailTransportStatus([
    'mail_from' => 'no-reply@example.test',
    'mail_host' => 'smtp.example.test',
    'mail_port' => 0,
    'mail_username' => 'test-user',
    'mail_password' => 'test-secret',
    'mail_encryption' => 'tls',
    'mail_allow_php_mail' => true,
]);
mailSecurityCheck(
    $invalidSmtpTransport['mode'] === 'smtp' && !$invalidSmtpTransport['ready'] &&
    in_array('SMTP port must be an integer between 1 and 65535.', $invalidSmtpTransport['issues'], true) &&
    !$invalidSmtpTransport['php_mail_enabled'],
    'Invalid SMTP configuration must not silently fall back to PHP mail.',
);
mailSecurityCheck(
    !str_contains(json_encode($invalidSmtpTransport, JSON_THROW_ON_ERROR), 'test-secret'),
    'Transport diagnostics must never expose SMTP credentials.',
);
$unencryptedAuthTransport = repairTrackMailTransportStatus([
    'mail_from' => 'no-reply@example.test',
    'mail_host' => 'smtp.example.test',
    'mail_port' => 25,
    'mail_username' => 'test-user',
    'mail_password' => 'test-secret',
    'mail_encryption' => 'none',
]);
mailSecurityCheck(
    !$unencryptedAuthTransport['ready'] &&
    in_array('SMTP authentication requires TLS or SSL; credentials cannot be sent with encryption disabled.',
        $unencryptedAuthTransport['issues'], true),
    'SMTP authentication must not permit plaintext credentials.',
);
$phpMailTransport = repairTrackMailTransportStatus([
    'mail_from' => 'no-reply@example.test',
    'mail_allow_php_mail' => true,
]);
mailSecurityCheck(mailQueueIsTerminalError('no_verified_customer_email'),
    'Missing preferred/verified customer email must fail without pointless retries.');
mailSecurityCheck(mailQueueIsTerminalError('branch_staff_assignment_no_longer_valid'),
    'A stale branch staff assignment must fail without repeated retries.');
mailSecurityCheck(mailQueueIsTerminalError('technician_assignment_no_longer_valid'),
    'A stale technician assignment must fail without repeated retries.');
mailSecurityCheck(!mailQueueIsTerminalError('provider_failed'),
    'Transient provider failures must remain eligible for bounded retry.');
mailSecurityCheck(mailTransportFailureCode(new RuntimeException('SMTP connection timed out')) === 'smtp_timeout',
    'SMTP timeout exceptions must be classified distinctly for retry diagnostics.');
mailSecurityCheck(mailTransportFailureCode(new RuntimeException('SMTP -> get_lines(): timed-out.')) === 'smtp_timeout',
    'PHPMailer hyphenated SMTP stream timeout classification');
mailSecurityCheck(mailTransportFailureCode(
    new RuntimeException('SMTP Error: Could not connect to SMTP host.'), true,
) === 'smtp_timeout', 'SMTP greeting timeout without a server reply classification');
mailSecurityCheck(mailTransportFailureCode(new RuntimeException('SMTP server rejected the message')) === 'provider_rejected',
    'SMTP provider rejection must be classified distinctly for retry diagnostics.');
mailSecurityCheck(!mailQueueIsTerminalError('smtp_timeout') && !mailQueueIsTerminalError('provider_rejected'),
    'SMTP timeout and provider rejection must remain retryable until the attempt ceiling.');

mailSecurityCheck(
    $phpMailTransport['mode'] === 'php_mail' && $phpMailTransport['ready'],
    'PHP mail must only be selected when explicitly enabled and valid.',
);

$template = repairTrackEmailTemplate('<script>alert(1)</script>', '<p>Safe message</p>', '<script>footer</script>');
mailSecurityCheck(str_contains($template, '&lt;script&gt;alert(1)&lt;/script&gt;'),
    'Email template headline must be HTML escaped.');
mailSecurityCheck(str_contains($template, '&lt;script&gt;footer&lt;/script&gt;'),
    'Email template footer must be HTML escaped.');
mailSecurityCheck(str_contains($template, '<p>Safe message</p>'),
    'Email template must retain authored, customer-safe body content.');

$token = str_repeat('a', 64);
$dispatch = sendRepairTrackMail(
    'security-test@example.test',
    'Security Test',
    'RepairTrack account password reset',
    '<p>Reset link: https://example.test/reset?token=' . $token . '</p>',
    'Reset link: https://example.test/reset?token=' . $token,
    true,
    false,
);

mailSecurityCheck(!empty($dispatch['outbox_saved']), 'Sensitive diagnostic email was not archived.');
mailSecurityCheck(isset($dispatch['outbox_file']) && is_string($dispatch['outbox_file']),
    'Outbox did not return the generated archive identifier.');

$archive = __DIR__ . '/../storage/mail_outbox/' . basename($dispatch['outbox_file']);
try {
    $record = json_decode((string) file_get_contents($archive), true, 512, JSON_THROW_ON_ERROR);
    $serialized = json_encode($record, JSON_THROW_ON_ERROR);
    mailSecurityCheck(!str_contains($serialized, $token), 'Raw reset token leaked into the outbox archive.');
    mailSecurityCheck(($record['content_redacted'] ?? false) === true, 'Sensitive archive is not marked redacted.');
    mailSecurityCheck(($record['html_body'] ?? null) === null, 'Sensitive HTML body was archived.');
    mailSecurityCheck(
        ($record['text_body'] ?? '') === '[Sensitive email content withheld]',
        'Sensitive plain-text body was archived.',
    );
    mailSecurityCheck(($record['delivery_status'] ?? '') === 'outbox_logged',
        'Outbox-only diagnostics must not be labelled as provider accepted.');
    mailSecurityCheck(
        ($dispatch['ok'] ?? null) === ($dispatch['provider_accepted'] ?? null),
        'Mailer ok flag must reflect provider acceptance, not local archive success.',
    );
} finally {
    if (is_file($archive)) {
        unlink($archive);
    }
}

$resetSource = file_get_contents(__DIR__ . '/../app/password_reset.php');
$mailerSource = file_get_contents(__DIR__ . '/../app/mailer.php');
mailSecurityCheck(
    is_string($mailerSource) &&
    str_contains($mailerSource, 'mailTransportFailureCode(new RuntimeException($diagnostics), $smtpHandshakeReceivedNoReply)') &&
    str_contains($mailerSource, "getLastReply()") &&
    str_contains($mailerSource, "'smtp_timeout'") && str_contains($mailerSource, "'provider_rejected'"),
    'The SMTP send path must map timeout and provider rejection to safe retry diagnostics.',
);
$outboxSource = file_get_contents(__DIR__ . '/../admin/mail_outbox.php');
$resetPageSource = file_get_contents(__DIR__ . '/../admin/reset_password.php');
$resetScriptSource = file_get_contents(__DIR__ . '/../js/password-reset.js');
$queueWorkerSource = file_get_contents(__DIR__ . '/../tools/process_mail_queue.php');
$queueWorkerSource = is_string($queueWorkerSource)
    ? str_replace(["\r\n", "\r"], "\n", $queueWorkerSource)
    : $queueWorkerSource;
$redactionTool = file_get_contents(__DIR__ . '/../tools/redact_mail_outbox.php');
mailSecurityCheck(
    is_string($resetSource) &&
    str_contains($resetSource, 'sendRepairTrackMail($email, \'RepairTrack Staff\', $subject, $htmlMessage, $message, true)') &&
    str_contains($resetSource, 'if (!$providerAccepted)') &&
    str_contains($resetSource, "'/admin/reset_password.php#token='") &&
    !str_contains($resetSource, "'/admin/reset_password.php?token='") &&
    str_contains($resetSource, 'DELETE FROM password_reset_tokens WHERE user_id = ? AND token_hash = ?'),
    'Password recovery must redact its message and revoke tokens when no provider accepts the email.',
);
mailSecurityCheck(
    is_string($mailerSource) && str_contains($mailerSource, 'cc.verified_at IS NOT NULL'),
    'Customer email notifications must only target verified email contacts.',
);
mailSecurityCheck(
    is_string($resetPageSource) && str_contains($resetPageSource, 'password-reset.js') &&
    is_string($resetScriptSource) && str_contains($resetScriptSource, 'URLSearchParams') &&
    str_contains($resetScriptSource, 'history.replaceState') &&
    str_contains($resetScriptSource, "addEventListener('hashchange'") &&
    str_contains($resetScriptSource, 'window.location.reload()') &&
    str_contains($resetPageSource, "header('Referrer-Policy: no-referrer')"),
    'Reset page must extract fragment tokens, clean browser history and suppress referrers.',
);
mailSecurityCheck(
    is_string($outboxSource) && str_contains($outboxSource, 'Sensitive notification content is withheld') &&
    str_contains($outboxSource, 'new repairtrack reply') &&
    str_contains($outboxSource, 'requeue_mail_job') &&
    str_contains($outboxSource, 'csrfIsValid') &&
    str_contains($outboxSource, 'MAIL_QUEUE_REQUEUED') &&
    is_string($queueWorkerSource) && str_contains($queueWorkerSource, "\$payload['text'],\n                true,") &&
    str_contains($queueWorkerSource, "m.sender_type = 'STAFF' AND m.visibility = 'CUSTOMER'") &&
    str_contains($queueWorkerSource, "m.sender_type = 'CUSTOMER' AND m.visibility = 'CUSTOMER'"),
    'Outbox must suppress sensitive bodies and never send internal conversation notes.',
);
mailSecurityCheck(
    is_string($redactionTool) && str_contains($redactionTool, 'if (!$apply)') &&
    str_contains($redactionTool, "'--apply'") && str_contains($redactionTool, "'content_redacted'") &&
    str_contains($redactionTool, 'new repairtrack reply'),
    'Legacy outbox redaction utility must default to a non-destructive dry run.',
);

echo "PASS: sensitive mail archive redaction, provider-acceptance semantics and recovery token fail-closed contract.\n";
