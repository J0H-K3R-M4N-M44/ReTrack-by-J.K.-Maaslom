<?php
declare(strict_types=1);

require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/sms.php';

/**
 * Unified customer notification dispatcher respecting customer_contacts preferences.
 * Never throws so core repair/quote/issuance transactions are never interrupted.
 */
function notifyCustomer(
    PDO $pdo,
    int $ticketId,
    string $subject,
    string $headline,
    string $bodyHtml,
    string $smsText = '',
): void {
    try {
        $contactsStmt = $pdo->prepare(
            "SELECT contact_type, contact_value, preferred_for_notifications, is_primary
             FROM customer_contacts cc
             JOIN repair_tickets t ON t.customer_id = cc.customer_id
             WHERE t.ticket_id = ?
             ORDER BY cc.preferred_for_notifications DESC, cc.is_primary DESC, cc.contact_id ASC",
        );
        $contactsStmt->execute([$ticketId]);
        $contacts = $contactsStmt->fetchAll();

        $hasPreferred = false;
        foreach ($contacts as $c) {
            if ((int) ($c['preferred_for_notifications'] ?? 0) === 1) {
                $hasPreferred = true;
                break;
            }
        }

        $emailSent = false;
        $smsSent = false;
        foreach ($contacts as $c) {
            if ($hasPreferred && (int) ($c['preferred_for_notifications'] ?? 0) !== 1) {
                continue;
            }
            if ($c['contact_type'] === 'EMAIL' && !$emailSent) {
                notifyCustomerRepairEmail($pdo, $ticketId, $subject, $headline, $bodyHtml);
                $emailSent = true;
            } elseif ($c['contact_type'] === 'PHONE' && !$smsSent && $smsText !== '') {
                sendRepairTrackSms((string) $c['contact_value'], $smsText);
                $smsSent = true;
            }
        }
    } catch (Throwable $error) {
        error_log('RepairTrack notifyCustomer skipped: ' . $error->getMessage());
    }
}
