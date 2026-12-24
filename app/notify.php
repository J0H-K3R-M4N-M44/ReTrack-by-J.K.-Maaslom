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
): array {
    $results = ['email' => ['ok' => false, 'status' => 'not_attempted'], 'sms' => ['ok' => false, 'status' => 'not_attempted']];
    if (getenv('REPAIRTRACK_DISABLE_NOTIFICATIONS') === '1') {
        return [
            'email' => ['ok' => false, 'status' => 'disabled_in_test'],
            'sms' => ['ok' => false, 'status' => 'disabled_in_test'],
        ];
    }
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
        if (!$contacts) {
            return [
                'email' => ['ok' => false, 'status' => 'skipped_no_contact'],
                'sms' => ['ok' => false, 'status' => 'skipped_no_contact'],
            ];
        }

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
                $results['email'] = notifyCustomerRepairEmail($pdo, $ticketId, $subject, $headline, $bodyHtml);
                if (empty($results['email']['ok'])) {
                    error_log('RepairTrack customer email notification failed: ' . (string) ($results['email']['status'] ?? 'unknown'));
                }
                $emailSent = true;
            } elseif ($c['contact_type'] === 'PHONE' && !$smsSent && $smsText !== '') {
                $results['sms'] = sendRepairTrackSms((string) $c['contact_value'], $smsText);
                if (empty($results['sms']['ok'])) {
                    error_log('RepairTrack customer SMS notification failed: ' . (string) ($results['sms']['status'] ?? 'unknown'));
                }
                $smsSent = true;
            }
        }
        return $results;
    } catch (Throwable $error) {
        error_log('RepairTrack notifyCustomer failed: ' . $error->getMessage());
        return [
            'email' => ['ok' => false, 'status' => 'failed'],
            'sms' => ['ok' => false, 'status' => 'failed'],
        ];
    }
}
