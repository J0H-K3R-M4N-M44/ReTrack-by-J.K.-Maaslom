<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Helpers;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

/**
 * NotificationService
 * - sendEmail(): PHPMailer with SMTP config + HTML templates + operational_logs persistence.
 * - sendSms(): Logs SMS details in operational_logs.
 */
class NotificationService
{
    private function usesRemoteDelivery(): bool
    {
        return in_array(Helpers::config('email.driver'), ['api', 'smtp'], true)
            || Helpers::config('sms.provider') === 'textbee';
    }

    public function sendEmail(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $eventType,
        ?int $ticketId = null,
        array $attachments = []
    ): bool {
        $emailCfg = Helpers::config('email', []);
        $smtp = Helpers::config('smtp', []);
        $driver = $emailCfg['driver'] ?? (!empty($smtp['enabled']) ? 'smtp' : 'log');

        $status = 'logged';
        $errorMessage = null;
        $sent = false;

        if ($driver === 'api' && !empty($emailCfg['api_endpoint']) && !empty($emailCfg['api_key'])) {
            [$sent, $errorMessage] = $this->sendViaEmailApi($emailCfg, $toEmail, $toName, $subject, $htmlBody);
            $status = $sent ? 'sent' : 'failed';
        } elseif ($driver === 'smtp' || !empty($smtp['enabled'])) {
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = $smtp['host'];
                $mail->SMTPAuth = true;
                $mail->Username = $smtp['username'];
                $mail->Password = $smtp['password'];
                $mail->SMTPSecure = ($smtp['encryption'] ?? 'tls') === 'ssl'
                    ? PHPMailer::ENCRYPTION_SMTPS
                    : PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = (int) ($smtp['port'] ?? 587);
                $mail->CharSet = 'UTF-8';

                $mail->setFrom($smtp['from_email'], $smtp['from_name'] ?? 'RepairTrack');
                $mail->addAddress($toEmail, $toName);
                $mail->isHTML(true);
                $mail->Subject = $subject;
                $mail->Body = $htmlBody;
                $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $htmlBody));

                foreach ($attachments as $path) {
                    if (is_file($path)) {
                        $mail->addAttachment($path);
                    }
                }

                $mail->send();
                $status = 'sent';
                $sent = true;
            } catch (MailException $e) {
                $status = 'failed';
                $errorMessage = $e->getMessage();
            }
        } else {
            $status = 'logged';
            $errorMessage = 'Email API/SMTP in demo log mode (configure email.driver in config.php).';
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "INSERT INTO operational_logs (channel, ticket_id, event_type, status, details, created_at)
             VALUES ('email', :ticket_id, :event_type, :status, JSON_OBJECT('recipient_email', :email, 'subject', :subject, 'error_message', :error_message), NOW())"
        );
        $stmt->execute([
            'ticket_id' => $ticketId,
            'email' => $toEmail,
            'subject' => $subject,
            'event_type' => $eventType,
            'status' => $status,
            'error_message' => $errorMessage,
        ]);

        return $sent;
    }

    /**
     * Send email via HTTP JSON Email API (e.g., Resend / Brevo / custom gateway).
     *
     * @return array{0: bool, 1: ?string}
     */
    private function sendViaEmailApi(array $cfg, string $toEmail, string $toName, string $subject, string $htmlBody): array
    {
        if (!function_exists('curl_init')) {
            return [false, 'PHP cURL extension is required for Email API driver.'];
        }

        $payload = json_encode([
            'from' => sprintf('%s <%s>', $cfg['from_name'] ?? 'RepairTrack', $cfg['from_email'] ?? 'no-reply@repairtrack.local'),
            'to' => [$toEmail],
            'subject' => $subject,
            'html' => $htmlBody,
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init($cfg['api_endpoint']);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $cfg['api_key'],
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => $payload,
        ]);
        $resp = AfterResponse::execute($ch);
        $err = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($err !== '') {
            return [false, 'Email API cURL error: ' . $err];
        }
        if ($httpCode >= 200 && $httpCode < 300) {
            return [true, null];
        }
        return [false, "Email API HTTP {$httpCode}: " . substr((string) $resp, 0, 200)];
    }

    /**
     * Staff Notification Helper (Email + SMS) for internal workflow events.
     */
    public function notifyStaff(array $staffUser, string $subject, string $message, string $eventType, ?int $ticketId = null, ?string $ctaPath = null): void
    {
        if ($this->usesRemoteDelivery() && AfterResponse::defer(fn() => $this->notifyStaff($staffUser, $subject, $message, $eventType, $ticketId, $ctaPath))) {
            return;
        }

        $ctaUrl = $ctaPath ? Helpers::fullUrl($ctaPath) : null;
        $body = sprintf(
            '<p>Hi <strong>%s</strong>,</p><p>%s</p>',
            Helpers::e($staffUser['full_name'] ?? 'Team Member'),
            nl2br(Helpers::e($message))
        );
        $html = $this->renderTemplate($subject, $body, $ctaUrl, $ctaUrl ? 'Open in RepairTrack' : null);

        if (!empty($staffUser['email'])) {
            $this->sendEmail($staffUser['email'], $staffUser['full_name'] ?? 'Staff', '[RepairTrack Staff] ' . $subject, $html, $eventType, $ticketId);
        }
        if (!empty($staffUser['contact_number'])) {
            $this->sendSms($staffUser['contact_number'], "RepairTrack: {$subject} - {$message}", $eventType, $ticketId);
        }
    }

    /**
     * SMS Sender: supports TextBee (free Android SMS Gateway via textbee.dev) or mock DB logging.
     * Normalizes PH numbers to E.164 (+639XXXXXXXXX) before sending via TextBee.
     */
    public function sendSms(string $phoneNumber, string $message, string $eventType, ?int $ticketId = null): bool
    {
        $smsCfg = Helpers::config('sms', []);
        $provider = strtolower((string) ($smsCfg['provider'] ?? 'mock'));
        $status = 'logged';
        $sent = false;

        $phoneCheck = ContactValidator::validatePhone($phoneNumber);
        $e164 = $phoneCheck['valid'] ? $phoneCheck['e164'] : $phoneNumber;

        if ($provider === 'textbee' && !empty($smsCfg['textbee_api_key']) && !empty($smsCfg['textbee_device_id'])) {
            [$sent, $err] = $this->sendViaTextBee(
                (string) $smsCfg['textbee_device_id'],
                (string) $smsCfg['textbee_api_key'],
                $e164,
                $message
            );
            $status = $sent ? 'sent' : ('failed: ' . substr((string) $err, 0, 12));
            if (!$sent) {
                $logDir = dirname(__DIR__, 2) . '/storage/logs';
                if (is_dir($logDir) || @mkdir($logDir, 0775, true)) {
                    @error_log(
                        sprintf('[%s] TextBee SMS failed (%s | ticket=%s): %s%s', date('c'), $e164, (string) ($ticketId ?? 'none'), (string) $err, PHP_EOL),
                        3,
                        $logDir . '/app.log'
                    );
                }
            }
        } else {
            $provider = 'mock';
            $status = 'logged';
            $sent = true;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "INSERT INTO operational_logs (channel, ticket_id, event_type, status, details, created_at)
             VALUES ('sms', :ticket_id, :event_type, :status, JSON_OBJECT('recipient_number', :recipient_number, 'message', :message, 'provider', :provider), NOW())"
        );
        $stmt->execute([
            'ticket_id' => $ticketId,
            'recipient_number' => $phoneNumber,
            'message' => $message,
            'event_type' => $eventType,
            'provider' => $provider,
            'status' => substr($status, 0, 20),
        ]);

        return $sent;
    }

    /**
     * Send real SMS via TextBee (textbee.dev) Android Gateway HTTP API.
     *
     * @return array{0: bool, 1: ?string}
     */
    private function sendViaTextBee(string $deviceId, string $apiKey, string $e164Recipient, string $message): array
    {
        if (!function_exists('curl_init')) {
            return [false, 'cURL missing'];
        }

        $endpoint = sprintf('https://api.textbee.dev/api/v1/gateway/devices/%s/send-sms', urlencode($deviceId));
        $payload = json_encode([
            'recipients' => [$e164Recipient],
            'message' => $message,
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_HTTPHEADER => [
                'x-api-key: ' . $apiKey,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => $payload,
        ]);
        $resp = AfterResponse::execute($ch);
        $err = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($err !== '') {
            return [false, $err];
        }
        if ($httpCode >= 200 && $httpCode < 300) {
            return [true, null];
        }
        return [false, "HTTP {$httpCode}: " . substr((string) $resp, 0, 120)];
    }

    /**
     * Notify all active staff matching a role (and optional branch).
     */
    public function notifyRole(string $role, ?int $branchId, string $subject, string $message, string $eventType, ?int $ticketId = null, ?string $ctaPath = null): void
    {
        $pdo = Database::getConnection();
        if ($branchId !== null) {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE role = :role AND branch_id = :bid AND is_active = 1');
            $stmt->execute(['role' => $role, 'bid' => $branchId]);
        } else {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE role = :role AND is_active = 1');
            $stmt->execute(['role' => $role]);
        }
        foreach ($stmt->fetchAll() as $staffUser) {
            $this->notifyStaff($staffUser, $subject, $message, $eventType, $ticketId, $ctaPath);
        }
    }

    /**
     * Render HTML email using shared branded layout.
     */
    public function renderTemplate(string $heading, string $bodyHtml, ?string $ctaUrl = null, ?string $ctaLabel = null): string
    {
        ob_start();
        require dirname(__DIR__) . '/views/emails/layout.php';
        return (string) ob_get_clean();
    }

    public function notifyIntake(array $ticket): void
    {
        if ($this->usesRemoteDelivery() && AfterResponse::defer(fn() => $this->notifyIntake($ticket))) {
            return;
        }

        $trackUrl = !empty($ticket['qr_token'])
            ? QrService::payloadForToken($ticket['qr_token'])
            : Helpers::fullUrl('/track?code=' . urlencode($ticket['ticket_code']));
        $body = sprintf(
            '<p>Hi <strong>%s</strong>,</p>
             <p>Your device (<strong>%s %s %s</strong>) has been checked in at <strong>%s</strong>.</p>
             <table style="width:100%%;border-collapse:collapse;margin:16px 0;background:#f8fafc;border:1px solid #e2e8f0;">
               <tr><td style="padding:10px;border-bottom:1px solid #e2e8f0;"><strong>Ticket Code</strong></td><td style="padding:10px;border-bottom:1px solid #e2e8f0;font-size:18px;font-weight:bold;color:#0d6efd;">%s</td></tr>
               <tr><td style="padding:10px;border-bottom:1px solid #e2e8f0;"><strong>Portal PIN</strong></td><td style="padding:10px;border-bottom:1px solid #e2e8f0;font-size:18px;font-weight:bold;">%s</td></tr>
               <tr><td style="padding:10px;"><strong>Status</strong></td><td style="padding:10px;">%s</td></tr>
             </table>
             <p>Scan the attached QR code or click below and enter your Ticket Code and Portal PIN to track your repair live.</p>',
            Helpers::e($ticket['customer_name']),
            Helpers::e($ticket['brand']),
            Helpers::e($ticket['model']),
            Helpers::e($ticket['device_type']),
            Helpers::e($ticket['branch_name'] ?? 'RepairTrack'),
            Helpers::e($ticket['ticket_code']),
            Helpers::e($ticket['portal_pin']),
            Helpers::e($ticket['status'])
        );

        $html = $this->renderTemplate('Device Checked In — Ticket ' . $ticket['ticket_code'], $body, $trackUrl, 'Track Your Repair');
        $attachments = [];
        if (!empty($ticket['qr_code_path'])) {
            $rel = ltrim($ticket['qr_code_path'], '/');
            $rootDir = dirname(__DIR__, 2);
            $qrCandidates = str_starts_with($rel, 'storage/')
                ? [$rootDir . '/' . $rel, $rootDir . '/public/' . $rel]
                : [$rootDir . '/public/' . $rel, $rootDir . '/storage/' . $rel];
            foreach ($qrCandidates as $qrAbs) {
                if (is_file($qrAbs)) {
                    $attachments[] = $qrAbs;
                    break;
                }
            }
        }

        $this->sendEmail(
            $ticket['customer_email'],
            $ticket['customer_name'],
            '[RepairTrack] Intake Confirmation - Ticket ' . $ticket['ticket_code'],
            $html,
            'intake',
            (int) $ticket['id'],
            $attachments
        );

        $this->sendSms(
            $ticket['customer_contact'],
            sprintf(
                'RepairTrack: Ticket %s created for your %s %s. Portal PIN: %s. Track at %s',
                $ticket['ticket_code'],
                $ticket['brand'],
                $ticket['model'],
                $ticket['portal_pin'],
                $trackUrl
            ),
            'intake',
            (int) $ticket['id']
        );
    }

    public function notifyStatusChange(array $ticket, string $newStatus, ?string $remarks = null): void
    {
        if ($this->usesRemoteDelivery() && AfterResponse::defer(fn() => $this->notifyStatusChange($ticket, $newStatus, $remarks))) {
            return;
        }

        $trackUrl = Helpers::fullUrl('/track?code=' . urlencode($ticket['ticket_code']));
        $remarksHtml = $remarks ? '<p><strong>Notes:</strong> ' . Helpers::e($remarks) . '</p>' : '';

        $body = sprintf(
            '<p>Hi <strong>%s</strong>,</p>
             <p>The status of your repair ticket <strong>%s</strong> (%s %s) has been updated:</p>
             <p style="font-size:16px;padding:12px;background:#eef2ff;border-left:4px solid #0d6efd;"><strong>New Status:</strong> %s</p>
             %s',
            Helpers::e($ticket['customer_name']),
            Helpers::e($ticket['ticket_code']),
            Helpers::e($ticket['brand']),
            Helpers::e($ticket['model']),
            Helpers::e($newStatus),
            $remarksHtml
        );

        $html = $this->renderTemplate('Repair Status Update — ' . $ticket['ticket_code'], $body, $trackUrl, 'View Ticket Portal');

        $this->sendEmail(
            $ticket['customer_email'],
            $ticket['customer_name'],
            '[RepairTrack] Ticket ' . $ticket['ticket_code'] . ' is now ' . $newStatus,
            $html,
            'status_change',
            (int) $ticket['id']
        );

        $this->sendSms(
            $ticket['customer_contact'],
            sprintf('RepairTrack: Ticket %s status updated to "%s".', $ticket['ticket_code'], $newStatus),
            'status_change',
            (int) $ticket['id']
        );
    }

    public function notifyQuoteReminder(array $ticket, array $quote): void
    {
        if ($this->usesRemoteDelivery() && AfterResponse::defer(fn() => $this->notifyQuoteReminder($ticket, $quote))) {
            return;
        }

        $trackUrl = Helpers::fullUrl('/track?code=' . urlencode($ticket['ticket_code']));
        $body = sprintf(
            '<p>Hi <strong>%s</strong>,</p>
             <p>This is a friendly reminder that your repair quote for ticket <strong>%s</strong> (%s %s) is awaiting your approval.</p>
             <p><strong>Quoted Total:</strong> %s<br><strong>Expires On:</strong> %s</p>
             <p>Please review and approve or decline the quote before it expires.</p>',
            Helpers::e($ticket['customer_name']),
            Helpers::e($ticket['ticket_code']),
            Helpers::e($ticket['brand']),
            Helpers::e($ticket['model']),
            Helpers::formatPeso($quote['subtotal']),
            Helpers::formatDateTime($quote['expires_at'])
        );

        $html = $this->renderTemplate('Reminder: Quote Awaiting Approval', $body, $trackUrl, 'Review Quote Now');

        $this->sendEmail(
            $ticket['customer_email'],
            $ticket['customer_name'],
            '[RepairTrack] Reminder: Approve Quote for Ticket ' . $ticket['ticket_code'],
            $html,
            'quote_reminder',
            (int) $ticket['id']
        );

        $this->sendSms(
            $ticket['customer_contact'],
            sprintf('RepairTrack Reminder: Your quote for Ticket %s expires on %s. Please respond on the portal.', $ticket['ticket_code'], Helpers::formatDate($quote['expires_at'])),
            'quote_reminder',
            (int) $ticket['id']
        );
    }

    public function notifyReleasedWithReceipt(array $ticket, ?array $invoice): void
    {
        if ($this->usesRemoteDelivery() && AfterResponse::defer(fn() => $this->notifyReleasedWithReceipt($ticket, $invoice))) {
            return;
        }

        $trackUrl = Helpers::fullUrl('/track?code=' . urlencode($ticket['ticket_code']));
        $invoiceHtml = '';
        if ($invoice) {
            $invoiceHtml = sprintf(
                '<table style="width:100%%;border-collapse:collapse;margin:16px 0;background:#f8fafc;border:1px solid #e2e8f0;">
                   <tr><td style="padding:8px;border-bottom:1px solid #e2e8f0;"><strong>Invoice No.</strong></td><td style="padding:8px;border-bottom:1px solid #e2e8f0;">%s</td></tr>
                   <tr><td style="padding:8px;border-bottom:1px solid #e2e8f0;"><strong>Total Amount</strong></td><td style="padding:8px;border-bottom:1px solid #e2e8f0;">%s</td></tr>
                   <tr><td style="padding:8px;border-bottom:1px solid #e2e8f0;"><strong>Amount Paid</strong></td><td style="padding:8px;border-bottom:1px solid #e2e8f0;">%s</td></tr>
                   <tr><td style="padding:8px;"><strong>Payment Status</strong></td><td style="padding:8px;">%s</td></tr>
                 </table>',
                Helpers::e($invoice['invoice_number']),
                Helpers::formatPeso($invoice['total_amount']),
                Helpers::formatPeso($invoice['amount_paid']),
                Helpers::e($invoice['payment_status'])
            );
        }

        $body = sprintf(
            '<p>Hi <strong>%s</strong>,</p>
             <p>Your device (<strong>%s %s</strong>, Ticket <strong>%s</strong>) has been <strong>Released</strong>. Thank you for trusting RepairTrack!</p>
             <h4>Electronic Receipt (E-Receipt)</h4>
             %s
             <p><strong>Release Method:</strong> %s<br><strong>Released At:</strong> %s</p>',
            Helpers::e($ticket['customer_name']),
            Helpers::e($ticket['brand']),
            Helpers::e($ticket['model']),
            Helpers::e($ticket['ticket_code']),
            $invoiceHtml,
            Helpers::e($ticket['release_method'] ?? 'Pickup'),
            Helpers::formatDateTime($ticket['released_at'] ?? date('Y-m-d H:i:s'))
        );

        $html = $this->renderTemplate('Device Released & E-Receipt — ' . $ticket['ticket_code'], $body, $trackUrl, 'View Ticket History');

        $this->sendEmail(
            $ticket['customer_email'],
            $ticket['customer_name'],
            '[RepairTrack] E-Receipt & Release Confirmation - Ticket ' . $ticket['ticket_code'],
            $html,
            'released',
            (int) $ticket['id']
        );

        $this->sendSms(
            $ticket['customer_contact'],
            sprintf('RepairTrack: Ticket %s has been released. Thank you for choosing RepairTrack!', $ticket['ticket_code']),
            'released',
            (int) $ticket['id']
        );
    }
}
