<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/web.php';

/**
 * Submit email through PHPMailer/SMTP or PHP mail() and retain a local outbox
 * record for diagnostics. Local archival is not considered provider acceptance.
 */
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

    $phpmailerAutoload = __DIR__ . '/../vendor/autoload.php';
    $mailHost = trim((string) ($cfg['mail_host'] ?? ''));
    $mailPort = (int) ($cfg['mail_port'] ?? 0);
    if ($allowTransport && $mailHost !== '' && $mailPort > 0 && is_file($phpmailerAutoload)) {
        $providerAttempted = true;
        try {
            require_once $phpmailerAutoload;
            if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
                $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                $mail->isSMTP();
                $mail->Host = $mailHost;
                $mail->Port = $mailPort;
                $user = trim((string) ($cfg['mail_username'] ?? ''));
                $pass = (string) ($cfg['mail_password'] ?? '');
                if ($user !== '') {
                    $mail->SMTPAuth = true;
                    $mail->Username = $user;
                    $mail->Password = $pass;
                    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                } else {
                    $mail->SMTPAuth = false;
                    $mail->SMTPSecure = '';
                    $mail->SMTPAutoTLS = false;
                }
                $mail->Timeout = 6;
                $mail->CharSet = 'UTF-8';
                $mail->setFrom($fromEmail, $fromName);
                $mail->addAddress($toEmail, $toName);
                $mail->isHTML(true);
                $mail->Subject = $subject;
                $mail->Body = $htmlBody;
                $mail->AltBody = $plain;
                $mail->send();
                $mode = 'smtp';
                $providerAccepted = true;
            }
        } catch (Throwable $error) {
            error_log('RepairTrack SMTP mail fallback to outbox: ' . get_class($error));
        }
    }

    if ($allowTransport && !$providerAccepted && $fromEmail !== 'no-reply@example.com' && $fromEmail !== 'no-reply@repairtrack.local') {
        $providerAttempted = true;
        $headers = [
            'From' => $fromEmail,
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Mailer' => 'RepairTrack',
        ];
        if (@mail($toEmail, $subject, $htmlBody, $headers)) {
            $mode = 'php_mail';
            $providerAccepted = true;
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
        : ($outboxSaved && $providerAttempted ? 'queued_for_manual_retry' : ($outboxSaved ? 'outbox_logged' : 'failed'));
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
             WHERE t.ticket_id = ?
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
        $html = '<div style="font-family:Georgia,serif;max-width:560px;margin:0 auto;padding:20px;background:#fffbeb;border:1px solid #b7791f;border-radius:8px;color:#1c0d02;">'
            . '<p style="margin:0 0 8px;font-size:12px;text-transform:uppercase;letter-spacing:1px;color:#854d0e;">RepairTrack · ' . h($row['branch_name']) . '</p>'
            . '<h2 style="margin:0 0 12px;color:#451a03;">' . h($headline) . '</h2>'
            . '<p>Hello ' . h($row['full_name']) . ',</p>'
            . $bodyHtml
            . '<p style="margin-top:16px;"><a href="' . h($trackLink) . '" style="display:inline-block;padding:10px 16px;background:#a16207;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;">Open customer tracking</a></p>'
            . '<p style="font-size:12px;color:#5b3215;margin-top:16px;">Ticket reference: ' . h((string) ($row['ticket_code'] ?? '')) . '</p>'
            . '</div>';
        $result = sendRepairTrackMail((string) $row['email'], (string) $row['full_name'], $subject, $html);
        if (empty($result['ok'])) {
            error_log('RepairTrack customer email notification failed: ' . (string) ($result['status'] ?? 'unknown'));
        }
        return $result;
    } catch (Throwable $error) {
        error_log('RepairTrack customer email notify failed: ' . $error->getMessage());
        return ['ok' => false, 'status' => 'failed', 'error' => 'Notification dispatch failed.'];
    }
}
