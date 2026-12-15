<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Helpers;
use App\Models\TicketModel;

/**
 * Checks pending customer quotes for:
 * 1) Reminder emails (e.g., within 2 days of expiry and no reminder sent yet)
 * 2) Expired quotes (expires_at <= NOW()) -> marks quote Expired, ticket = Quote Expired, applies diagnostic fee.
 * Runnable from CLI cron/check_quote_expiry.php OR Admin "Run expiry check" button.
 */
class QuoteExpiryService
{
    public function run(): array
    {
        $pdo = Database::getConnection();
        $notifier = new NotificationService();
        $ticketModel = new TicketModel();
        $reminderDays = (int) Helpers::config('app.quote_reminder_days', 5);
        $expiryDays = (int) Helpers::config('app.quote_expiry_days', 7);
        $hoursBeforeExpiry = max(24, ($expiryDays - $reminderDays) * 24);

        $summary = [
            'reminders_sent' => 0,
            'quotes_expired' => 0,
            'expired_codes' => [],
            'unclaimed_over_30_days' => 0,
        ];

        // 1. Send reminder emails for quotes approaching expiry
        $remStmt = $pdo->prepare(
            "SELECT q.*, t.id AS t_id
             FROM quotes q
             INNER JOIN tickets t ON t.id = q.ticket_id
             WHERE q.status = 'Awaiting Customer Approval'
               AND t.status = 'Awaiting Customer Approval'
               AND q.expires_at IS NOT NULL
               AND q.expires_at > NOW()
               AND q.expires_at <= DATE_ADD(NOW(), INTERVAL :hours HOUR)
               AND q.reminder_sent_at IS NULL"
        );
        $remStmt->execute(['hours' => $hoursBeforeExpiry]);
        $dueReminders = $remStmt->fetchAll();

        foreach ($dueReminders as $q) {
            $ticket = $ticketModel->findFullById((int) $q['ticket_id']);
            if (!$ticket) {
                continue;
            }
            $notifier->notifyQuoteReminder($ticket, $q);
            $pdo->prepare('UPDATE quotes SET reminder_sent_at = NOW() WHERE id = :id')
                ->execute(['id' => $q['id']]);
            AuditLogger::log('QUOTE_REMINDER_SENT', 'quote', (int) $q['id'], (int) $ticket['id'], 'Sent quote expiry reminder email', ['id' => null, 'role' => 'system', 'name' => 'Expiry Cron']);
            $summary['reminders_sent']++;
        }

        // 2. Expire overdue quotes
        $expStmt = $pdo->prepare(
            "SELECT q.*
             FROM quotes q
             INNER JOIN tickets t ON t.id = q.ticket_id
             WHERE q.status = 'Awaiting Customer Approval'
               AND t.status = 'Awaiting Customer Approval'
               AND q.expires_at IS NOT NULL
               AND q.expires_at <= NOW()"
        );
        $expStmt->execute();
        $expiredQuotes = $expStmt->fetchAll();

        foreach ($expiredQuotes as $q) {
            $pdo->beginTransaction();
            try {
                $lock = $pdo->prepare('SELECT status FROM tickets WHERE id=? FOR UPDATE');
                $lock->execute([$q['ticket_id']]);
                $check = $pdo->prepare("SELECT id, status, expires_at <= NOW() AS overdue FROM quotes
                    WHERE ticket_id=? ORDER BY version DESC,id DESC LIMIT 1 FOR UPDATE");
                $check->execute([$q['ticket_id']]);
                $current = $check->fetch();
                if ($lock->fetchColumn() !== 'Awaiting Customer Approval' || !$current || !$current['overdue']
                    || $current['id'] != $q['id'] || $current['status'] !== 'Awaiting Customer Approval') {
                    $pdo->rollBack();
                    continue;
                }
                $pdo->prepare("UPDATE quotes SET status='Expired', approved_total=0 WHERE id=?")->execute([$q['id']]);
                $diagFee = (float)$q['diagnostic_fee'];
                $pdo->prepare('UPDATE tickets SET diagnostic_fee=? WHERE id=?')->execute([$diagFee, $q['ticket_id']]);
                $remarks = 'Quote expired without a customer response. Diagnostic fee ' . Helpers::formatPeso($diagFee) . '.';
                $ticketModel->changeStatus((int)$q['ticket_id'], 'Quote Expired', $remarks,
                    ['id'=>null, 'role'=>'system', 'name'=>'Expiry Cron'], false);
                (new SupplyService())->releaseTicketReservations((int)$q['ticket_id'], null, 'Quote expired');
                $pdo->commit();
            } catch (\Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $error;
            }
            $t = $ticketModel->findFullById((int)$q['ticket_id']);
            if ($t) {
                $notifier->notifyStatusChange($t, 'Quote Expired', $remarks);
            }
            $summary['quotes_expired']++;
            if ($t) {
                $summary['expired_codes'][] = $t['ticket_code'];
            }
        }

        // 3. Non-destructive aging count for tickets exceeding 30-day storage policy
        $summary['unclaimed_over_30_days'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM tickets
             WHERE status IN ('Ready for Pickup', 'Unrepairable - Ready for Return', 'Denied - Ready for Return', 'Quote Expired')
               AND updated_at <= DATE_SUB(NOW(), INTERVAL 30 DAY)"
        )->fetchColumn();

        // 4. Prune expired auth lockouts, QR rate limits, and stale password reset tokens
        $this->pruneStaleSecurityTables($pdo);

        return $summary;
    }

    private function pruneStaleSecurityTables(\PDO $pdo): void
    {
        $cleanupSql = [
            'DELETE FROM login_attempts WHERE (locked_until IS NOT NULL AND locked_until < DATE_SUB(NOW(), INTERVAL 1 DAY)) OR last_attempt_at < DATE_SUB(NOW(), INTERVAL 7 DAY)',
            'DELETE FROM qr_rate_limits WHERE window_started_at < DATE_SUB(NOW(), INTERVAL 1 DAY)',
            'DELETE FROM password_reset_tokens WHERE (used_at IS NOT NULL OR expires_at < NOW()) AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)',
        ];
        foreach ($cleanupSql as $sql) {
            try {
                $pdo->exec($sql);
            } catch (\Throwable $e) {
                // Skip safely if optional migration table is absent
            }
        }
    }
}
