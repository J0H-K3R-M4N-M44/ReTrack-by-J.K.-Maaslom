<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/web.php';

/**
 * Submit email through PHPMailer/SMTP or PHP mail() and retain a local outbox
 * record for diagnostics. Local archival is not considered provider acceptance.
 */
/**
 * Queue only notification metadata and foreign keys; never store message bodies,
 * recipient addresses or account-recovery credentials in this queue.
 */
function queueRepairTrackEmail(
    PDO $pdo,
    string $eventKey,
    string $templateKey,
    ?int $recipientUserId,
    ?int $customerId,
    int $ticketId,
    int $threadId,
    int $messageId,
): bool {
    $eventKey = trim($eventKey);
    if ($eventKey === '' || strlen($eventKey) > 190 ||
        !in_array($templateKey, ['CUSTOMER_REPLY', 'TECHNICIAN_MESSAGE', 'BRANCH_STAFF_MESSAGE'], true) ||
        $ticketId < 1 || $threadId < 1 || $messageId < 1) {
        throw new InvalidArgumentException('Invalid RepairTrack mail queue event.');
    }
    if (($templateKey === 'CUSTOMER_REPLY' && ($customerId === null || $customerId < 1 || $recipientUserId !== null)) ||
        ($templateKey === 'TECHNICIAN_MESSAGE' && ($recipientUserId === null || $recipientUserId < 1 || $customerId !== null)) ||
        ($templateKey === 'BRANCH_STAFF_MESSAGE' && ($recipientUserId === null || $recipientUserId < 1 || $customerId !== null))) {
        throw new InvalidArgumentException('Mail queue recipient does not match its template.');
    }

    $insert = $pdo->prepare(
        'INSERT INTO mail_delivery_queue
         (event_key, template_key, recipient_user_id, customer_id, ticket_id, thread_id, message_id,
          status, attempt_count, next_attempt_at, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, \'QUEUED\', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP())
         ON DUPLICATE KEY UPDATE job_id = job_id',
    );
    $insert->execute([
        $eventKey,
        $templateKey,
        $recipientUserId,
        $customerId,
        $ticketId,
        $threadId,
        $messageId,
    ]);
    return $insert->rowCount() === 1;
}

function mailQueueRetryDelaySeconds(int $attempt): int
{
    return match (max(1, $attempt)) {
        1 => 60,
        2 => 300,
        3 => 900,
        4 => 3600,
        default => 14400,
    };
}

/** Return true only for delivery failures that cannot recover by retrying. */
function mailQueueIsTerminalError(string $errorCode): bool
{
    return in_array($errorCode, [
        'no_verified_customer_email',
        'technician_assignment_no_longer_valid',
        'branch_staff_assignment_no_longer_valid',
        'unknown_mail_template',
    ], true);
}

/** Reduce provider exceptions to safe, non-secret retry codes. */
function mailTransportFailureCode(Throwable $error, bool $smtpHandshakeReceivedNoReply = false): string
{
    if ($smtpHandshakeReceivedNoReply) {
        return 'smtp_timeout';
    }
    $message = strtolower($error->getMessage());
    // PHPMailer reports SMTP stream read timeouts as "timed-out" (hyphenated).
    return str_contains($message, 'timeout')
        || str_contains($message, 'timed out')
        || str_contains($message, 'timed-out')
        ? 'smtp_timeout'
        : 'provider_rejected';
}

/** Persist one worker outcome. Provider acceptance is not proof of inbox delivery. */
function mailQueueFinish(PDO $pdo, int $jobId, bool $accepted, int $attempt, string $errorCode = '', int $maxAttempts = 6): void
{
    if ($accepted) {
        $pdo->prepare(
            "UPDATE mail_delivery_queue SET status = 'SENT', sent_at = UTC_TIMESTAMP(),
             last_error_code = NULL, updated_at = UTC_TIMESTAMP() WHERE job_id = ?"
        )->execute([$jobId]);
        return;
    }
    if ($attempt >= $maxAttempts || mailQueueIsTerminalError($errorCode)) {
        $pdo->prepare(
            "UPDATE mail_delivery_queue SET status = 'FAILED', last_error_code = ?,
             updated_at = UTC_TIMESTAMP() WHERE job_id = ?"
        )->execute([substr($errorCode !== '' ? $errorCode : 'provider_not_accepted', 0, 80), $jobId]);
        return;
    }
    $delay = mailQueueRetryDelaySeconds($attempt);
    $pdo->prepare(
        "UPDATE mail_delivery_queue SET status = 'QUEUED',
         next_attempt_at = DATE_ADD(UTC_TIMESTAMP(), INTERVAL $delay SECOND),
         last_error_code = ?, updated_at = UTC_TIMESTAMP() WHERE job_id = ?"
    )->execute([substr($errorCode !== '' ? $errorCode : 'provider_not_accepted', 0, 80), $jobId]);
}

/** Recover jobs abandoned by a crashed worker, while exhausting jobs at the attempt ceiling. */
function mailQueueRecoverStale(PDO $pdo, int $maxAttempts = 6, int $staleSeconds = 600): array
{
    $staleSeconds = max(60, min(86400, $staleSeconds));
    $exhausted = $pdo->exec(
        "UPDATE mail_delivery_queue SET status = 'FAILED', last_error_code = 'worker_attempts_exhausted',
         updated_at = UTC_TIMESTAMP()
         WHERE status = 'PROCESSING' AND attempt_count >= " . max(1, $maxAttempts) . "
           AND updated_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL $staleSeconds SECOND)"
    );
    $recovered = $pdo->exec(
        "UPDATE mail_delivery_queue SET status = 'QUEUED', next_attempt_at = UTC_TIMESTAMP(),
         last_error_code = 'stale_worker_recovery', updated_at = UTC_TIMESTAMP()
         WHERE status = 'PROCESSING' AND attempt_count < " . max(1, $maxAttempts) . "
           AND updated_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL $staleSeconds SECOND)"
    );
    return ['recovered' => (int) $recovered, 'exhausted' => (int) $exhausted];
}

/** Shared branded HTML shell for RepairTrack transactional email templates. */
function repairTrackEmailTemplate(string $headline, string $contentHtml, string $footer = ''): string
{
    return '<!doctype html><html lang="en"><body style="margin:0;padding:24px;background:#f1f5f9;color:#17243a;font-family:Arial,Helvetica,sans-serif;">'
        . '<main style="max-width:600px;margin:0 auto;padding:28px;background:#ffffff;border:1px solid #dbe5f2;border-radius:14px;">'
        . '<p style="margin:0 0 8px;color:#285fce;font-size:12px;font-weight:700;letter-spacing:1px;text-transform:uppercase;">RepairTrack</p>'
        . '<h1 style="margin:0 0 18px;font-size:22px;line-height:1.3;color:#17243a;">' . h($headline) . '</h1>'
        . '<div style="font-size:15px;line-height:1.65;color:#334155;">' . $contentHtml . '</div>'
        . ($footer !== '' ? '<p style="margin:22px 0 0;padding-top:14px;border-top:1px solid #e2e8f0;font-size:12px;line-height:1.5;color:#64748b;">' . h($footer) . '</p>' : '')
        . '</main></body></html>';
}

/**
 * Return safe, non-secret transport diagnostics for the outbox administrator.
 */
function repairTrackMailTransportStatus(?array $cfg = null): array
{
    if ($cfg === null) {
        try {
            $cfg = databaseConfig();
        } catch (Throwable) {
            $cfg = [];
        }
    }

    $fromEmail = trim((string) ($cfg['mail_from'] ?? 'no-reply@repairtrack.local'));
    $mailHost = trim((string) ($cfg['mail_host'] ?? ''));
    $portValue = $cfg['mail_port'] ?? '';
    $mailPort = filter_var($portValue, FILTER_VALIDATE_INT);
    $mailUser = trim((string) ($cfg['mail_username'] ?? ''));
    $mailPass = (string) ($cfg['mail_password'] ?? '');
    $encryption = strtolower(trim((string) ($cfg['mail_encryption'] ?? 'tls')));
    $portSpecified = $portValue !== '' && $portValue !== null && (string) $portValue !== '0';
    $smtpRequested = $mailHost !== '' || $portSpecified || $mailUser !== '' || $mailPass !== '';
    $phpMailEnabled = filter_var($cfg['mail_allow_php_mail'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $issues = [];

    if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        $issues[] = 'A valid sender email address is required.';
    } elseif (str_ends_with(strtolower($fromEmail), '.local')) {
        $issues[] = 'The sender address uses a local-only domain; configure a real sender before delivery.';
    }

    if ($smtpRequested) {
        if ($mailHost === '') {
            $issues[] = 'SMTP host is missing.';
        }
        if (!is_int($mailPort) || $mailPort < 1 || $mailPort > 65535) {
            $issues[] = 'SMTP port must be an integer between 1 and 65535.';
        }
        if (($mailUser !== '' && $mailPass === '') || ($mailUser === '' && $mailPass !== '')) {
            $issues[] = 'SMTP username and password must be configured together.';
        }
        if (!in_array($encryption, ['tls', 'ssl', 'none'], true)) {
            $issues[] = 'SMTP encryption must be tls, ssl or none.';
        }
        if ($encryption === 'none' && $mailUser !== '') {
            $issues[] = 'SMTP authentication requires TLS or SSL; credentials cannot be sent with encryption disabled.';
        }
        if (!is_file(__DIR__ . '/../vendor/autoload.php')) {
            $issues[] = 'PHPMailer is not installed; install the project Composer dependencies.';
        }
        return [
            'mode' => 'smtp',
            'ready' => $issues === [],
            'label' => $issues === [] ? 'SMTP ready' : 'SMTP configuration needs attention',
            'smtp_configured' => true,
            'php_mail_enabled' => false,
            'issues' => $issues,
        ];
    }

    if ($phpMailEnabled) {
        return [
            'mode' => 'php_mail',
            'ready' => $issues === [],
            'label' => $issues === [] ? 'PHP mail fallback enabled' : 'PHP mail configuration needs attention',
            'smtp_configured' => false,
            'php_mail_enabled' => true,
            'issues' => $issues,
        ];
    }

    return [
        'mode' => 'outbox',
        'ready' => false,
        'label' => 'Outbox-only · SMTP not configured',
        'smtp_configured' => false,
        'php_mail_enabled' => false,
        'issues' => $issues,
    ];
}

function sendRepairTrackMail(
    string $toEmail,
    string $toName,
    string $subject,
    string $htmlBody,
    string $textBody = '',
    bool $sensitiveContent = false,
    bool $allowTransport = true,
): array {
    $toEmail = trim($toEmail);
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'mode' => 'invalid_email', 'status' => 'invalid_email', 'provider_accepted' => false, 'delivered' => false, 'outbox_saved' => false, 'retry_required' => false, 'outbox_file' => null];
    }

    $cfg = [];
    try {
        $cfg = databaseConfig();
    } catch (Throwable) {
        $cfg = [];
    }

    $fromEmail = (string) ($cfg['mail_from'] ?? 'no-reply@repairtrack.local');
    if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        $fromEmail = 'no-reply@repairtrack.local';
    }
    $fromName = (string) ($cfg['mail_from_name'] ?? 'RepairTrack');
    $plain = $textBody !== '' ? $textBody : trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $htmlBody)));

    // Always archive into storage/mail_outbox so offline XAMPP UAT never loses emails.
    $outboxDir = __DIR__ . '/../storage/mail_outbox';
    $outboxFile = null;
    if (is_dir($outboxDir) || @mkdir($outboxDir, 0700, true)) {
        if (DIRECTORY_SEPARATOR !== '\\') {
            @chmod($outboxDir, 0700);
        }
        $id = gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4));
        $outboxFile = $id . '.json';
        $record = [
            'id' => $id,
            'created_at_utc' => gmdate('Y-m-d H:i:s'),
            'to_email' => $toEmail,
            'to_name' => $toName,
            'from_email' => $fromEmail,
            'from_name' => $fromName,
            'subject' => $subject,
            // Sensitive credentials (especially recovery URLs) are never persisted.
            'content_redacted' => $sensitiveContent,
            'html_body' => $sensitiveContent ? null : $htmlBody,
            'text_body' => $sensitiveContent ? '[Sensitive email content withheld]' : $plain,
            'delivery_mode' => 'outbox',
        ];
    }

    $mode = 'outbox';
    $providerAccepted = false;
    $providerAttempted = false;
    $providerFailureCode = 'provider_rejected';
    $transportStatus = repairTrackMailTransportStatus($cfg);

    if ($allowTransport && $transportStatus['mode'] === 'smtp') {
        // Never fall back to PHP mail after an SMTP error: the SMTP server may have
        // accepted the message before the connection failed, so fallback could duplicate it.
        $providerAttempted = true;
        $mode = 'smtp';
        if ($transportStatus['ready']) {
            try {
                require_once __DIR__ . '/../vendor/autoload.php';
                if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
                    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                    $mail->isSMTP();
                    $mail->Host = trim((string) $cfg['mail_host']);
                    $mail->Port = (int) $cfg['mail_port'];
                    $mail->Timeout = 6;
                    $mail->CharSet = 'UTF-8';
                    $mail->SMTPAuth = trim((string) ($cfg['mail_username'] ?? '')) !== '';
                    if ($mail->SMTPAuth) {
                        $mail->Username = trim((string) $cfg['mail_username']);
                        $mail->Password = (string) $cfg['mail_password'];
                    }
                    $encryption = strtolower(trim((string) ($cfg['mail_encryption'] ?? 'tls')));
                    if ($encryption === 'tls') {
                        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                    } elseif ($encryption === 'ssl') {
                        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
                    } else {
                        $mail->SMTPSecure = '';
                        $mail->SMTPAutoTLS = false;
                    }
                    $mail->setFrom($fromEmail, $fromName);
                    $mail->addAddress($toEmail, $toName);
                    $mail->isHTML(true);
                    $mail->Subject = $subject;
                    $mail->Body = $htmlBody;
                    $mail->AltBody = $plain;
                    $mail->send();
                    $providerAccepted = true;
                }
            } catch (Throwable $error) {
                // PHPMailer may keep the socket timeout detail on its SMTP instance
                // while the thrown exception contains only a generic connect error.
                $diagnostics = $error->getMessage();
                $smtpHandshakeReceivedNoReply = false;
                if (isset($mail) && $mail instanceof \PHPMailer\PHPMailer\PHPMailer) {
                    $diagnostics .= ' ' . (string) $mail->ErrorInfo;
                    try {
                        $smtp = $mail->getSMTPInstance();
                        // An empty server reply means the SMTP greeting/handshake
                        // never completed; treat it as a transient connection timeout.
                        $smtpHandshakeReceivedNoReply = trim((string) $smtp->getLastReply()) === '';
                        $smtpError = $smtp->getError();
                        if (is_array($smtpError)) {
                            $diagnostics .= ' ' . implode(' ', array_map(
                                static fn(mixed $part): string => is_scalar($part) ? (string) $part : '',
                                $smtpError,
                            ));
                        }
                    } catch (Throwable) {
                        // Keep the original exception diagnostic if the SMTP object is unavailable.
                    }
                }
                $providerFailureCode = mailTransportFailureCode(new RuntimeException($diagnostics), $smtpHandshakeReceivedNoReply);
                error_log('RepairTrack SMTP delivery failed: ' . get_class($error));
            }
        } else {
            $providerFailureCode = 'smtp_configuration_not_ready';
            error_log('RepairTrack SMTP configuration is not ready: ' . implode('; ', $transportStatus['issues']));
        }
    } elseif ($allowTransport && $transportStatus['mode'] === 'php_mail' && $transportStatus['ready']) {
        $providerAttempted = true;
        $mode = 'php_mail';
        $headers = [
            'From' => $fromEmail,
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Mailer' => 'RepairTrack',
        ];
        if (@mail($toEmail, $subject, $htmlBody, $headers)) {
            $providerAccepted = true;
        } else {
            error_log('RepairTrack PHP mail transport rejected the message.');
        }
    }

    $outboxSaved = false;
    if (isset($record, $outboxFile)) {
        $record['delivery_mode'] = $mode;
        $record['delivery_status'] = $providerAccepted
            ? 'provider_accepted'
            : ($providerAttempted ? 'provider_failed' : 'outbox_logged');
        $recordJson = json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $filePath = $outboxDir . '/' . $outboxFile;
        $written = @file_put_contents($filePath, $recordJson);
        $outboxSaved = is_int($written) && $written === strlen($recordJson);
        if ($outboxSaved && DIRECTORY_SEPARATOR !== '\\') {
            @chmod($filePath, 0600);
        }
        if (!$outboxSaved) {
            @unlink($filePath);
        }
    }

    if (!$outboxSaved) {
        error_log('RepairTrack mail outbox archive write failed.');
    }
    if (!$providerAccepted && $providerAttempted && $outboxSaved) {
        error_log('RepairTrack mail is archived for manual retry; no provider accepted it.');
    }
    $status = $providerAccepted
        ? 'provider_accepted'
        : ($providerAttempted ? $providerFailureCode : ($outboxSaved ? 'outbox_logged' : 'failed'));
    return [
        'ok' => $providerAccepted,
        'mode' => $mode,
        'status' => $status,
        'provider_accepted' => $providerAccepted,
        // SMTP acceptance / PHP mail() success does not prove recipient delivery.
        'delivered' => false,
        'outbox_saved' => $outboxSaved,
        'retry_required' => (!$providerAccepted && $outboxSaved && $providerAttempted),
        'outbox_file' => $outboxSaved ? $outboxFile : null,
    ];
}

/**
 * Notify a ticket's customer via email when an EMAIL contact exists.
 * Never throws so core repair/billing transactions are never rolled back.
 */
function notifyCustomerRepairEmail(
    PDO $pdo,
    int $ticketId,
    string $subject,
    string $headline,
    string $bodyHtml,
): array {
    try {
        $stmt = $pdo->prepare(
            "SELECT c.full_name, cc.contact_value AS email, t.ticket_code, b.branch_name
             FROM repair_tickets t
             JOIN customers c ON c.customer_id = t.customer_id
             JOIN branches b ON b.branch_id = COALESCE(t.accountable_branch_id, t.intake_branch_id)
             JOIN customer_contacts cc ON cc.customer_id = c.customer_id AND cc.contact_type = 'EMAIL'
             WHERE t.ticket_id = ? AND cc.verified_at IS NOT NULL
             ORDER BY cc.preferred_for_notifications DESC, cc.is_primary DESC, cc.contact_id ASC
             LIMIT 1",
        );
        $stmt->execute([$ticketId]);
        $row = $stmt->fetch();
        if (!$row || !filter_var($row['email'], FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'status' => 'skipped_no_valid_email'];
        }
        $appUrl = '';
        try {
            $appUrl = rtrim((string) (databaseConfig()['app_url'] ?? ''), '/');
        } catch (Throwable) {
        }
        $trackLink = $appUrl !== '' ? $appUrl . '/track.php' : 'track.php';
        $content = '<p>Hello ' . h($row['full_name']) . ',</p>'
            . $bodyHtml
            . '<p style="margin-top:18px;"><a href="' . h($trackLink) . '" style="display:inline-block;padding:11px 16px;background:#285fce;color:#fff;text-decoration:none;border-radius:8px;font-weight:700;">Open customer tracking</a></p>';
        $html = repairTrackEmailTemplate(
            $headline,
            $content,
            'Branch: ' . (string) $row['branch_name'] . ' · Ticket reference: ' . (string) ($row['ticket_code'] ?? ''),
        );
        $result = sendRepairTrackMail((string) $row['email'], (string) $row['full_name'], $subject, $html);
        if (empty($result['ok'])) {
            error_log('RepairTrack customer email notification failed: ' . (string) ($result['status'] ?? 'unknown'));
        }
        return $result;
    } catch (Throwable $error) {
        error_log('RepairTrack customer email notify failed: ' . get_class($error));
        return ['ok' => false, 'status' => 'failed', 'error' => 'Notification dispatch failed.'];
    }
}
