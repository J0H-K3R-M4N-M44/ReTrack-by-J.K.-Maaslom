<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/web.php';
require_once __DIR__ . '/../app/authorization/policy.php';
require_once __DIR__ . '/../app/mailer.php';

const REPAIRTRACK_MAIL_MAX_ATTEMPTS = 6;

function mailQueueUsage(): never
{
    fwrite(STDERR, "Usage: php tools/process_mail_queue.php [--limit=25] [--dry-run] [--retry-failed]\n");
    exit(2);
}

$limit = 25;
$dryRun = false;
$retryFailed = false;
foreach (array_slice($argv, 1) as $argument) {
    if ($argument === '--dry-run') {
        $dryRun = true;
    } elseif ($argument === '--retry-failed') {
        $retryFailed = true;
    } elseif (preg_match('/^--limit=(\d{1,3})$/', $argument, $match)) {
        $limit = (int) $match[1];
        if ($limit < 1 || $limit > 100) {
            mailQueueUsage();
        }
    } else {
        mailQueueUsage();
    }
}

if ($dryRun && $retryFailed) {
    mailQueueUsage();
}

$pdo = getPDO();
$lock = (int) $pdo->query("SELECT GET_LOCK('repairtrack_mail_delivery_worker', 0)")->fetchColumn();
if ($lock !== 1) {
    fwrite(STDERR, "Another RepairTrack mail worker is already running.\n");
    exit(1);
}

function mailQueueLoadPayload(PDO $pdo, array $job): array
{
    if ($job['template_key'] === 'CUSTOMER_REPLY') {
        $query = $pdo->prepare(
            "SELECT c.full_name, cc.contact_value AS email, t.ticket_code, b.branch_name,
                    d.item_code, m.message_body, th.status, th.response_state
             FROM mail_delivery_queue q
             JOIN customer_interaction_messages m
               ON m.message_id = q.message_id AND m.thread_id = q.thread_id AND m.sender_type = 'STAFF' AND m.visibility = 'CUSTOMER'
             JOIN customer_interaction_threads th ON th.thread_id = q.thread_id
             JOIN ticket_devices d ON d.ticket_device_id = th.ticket_device_id
             JOIN repair_tickets t ON t.ticket_id = q.ticket_id AND t.ticket_id = d.ticket_id
             JOIN branches b ON b.branch_id = t.accountable_branch_id
             JOIN customers c ON c.customer_id = q.customer_id AND c.customer_id = t.customer_id
             JOIN customer_contacts cc ON cc.customer_id = c.customer_id
               AND cc.contact_type = 'EMAIL' AND cc.verified_at IS NOT NULL
               AND cc.preferred_for_notifications = 1
             WHERE q.job_id = ?
             ORDER BY cc.preferred_for_notifications DESC, cc.is_primary DESC, cc.contact_id ASC
             LIMIT 1",
        );
        $query->execute([(int) $job['job_id']]);
        $row = $query->fetch();
        if (!$row || !filter_var($row['email'], FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('no_preferred_verified_customer_email');
        }

        $appUrl = rtrim((string) (databaseConfig()['app_url'] ?? ''), '/');
        $trackingAction = $appUrl !== ''
            ? '<p><a href="' . h($appUrl . '/track.php') . '" style="display:inline-block;padding:11px 16px;background:#285fce;color:#fff;text-decoration:none;border-radius:8px;font-weight:700;">Open customer tracking</a></p>'
            : '<p>Open RepairTrack customer tracking and enter your private tracking credentials.</p>';
        $responseStateLabel = match ((string) $row['response_state']) {
            'NEW' => 'New message received',
            'IN_REVIEW' => 'Under review',
            'WAITING_CUSTOMER' => 'Your response is needed',
            'WAITING_INTERNAL' => 'The service team is coordinating your repair',
            'RESOLVED' => 'Conversation resolved',
            default => 'Conversation updated',
        };
        $content = '<p>Hello ' . h((string) $row['full_name']) . ',</p>'
            . '<p>The service team replied about your repair. Current conversation status: <strong>'
            . h($responseStateLabel) . '</strong>.</p>'
            . '<blockquote style="margin:14px 0;padding:12px 16px;border-left:3px solid #285fce;background:#f1f5f9;">'
            . nl2br(h((string) $row['message_body'])) . '</blockquote>'
            . $trackingAction;
        return [
            'email' => (string) $row['email'],
            'name' => (string) $row['full_name'],
            'subject' => 'New RepairTrack reply for ' . (string) $row['item_code'],
            'text' => 'Hello ' . (string) $row['full_name'] . "\n\nThe service team replied about your repair. Current conversation status: " . $responseStateLabel . "\n\n" . (string) $row['message_body'] . "\n\nOpen customer tracking: " . ($appUrl !== '' ? $appUrl . '/track.php' : 'RepairTrack customer tracking') . "\nTicket reference: " . (string) $row['ticket_code'],
            'html' => repairTrackEmailTemplate(
                'The service team replied',
                $content,
                'Branch: ' . (string) $row['branch_name'] . ' · Ticket reference: ' . (string) $row['ticket_code'],
            ),
        ];
    }

    if ($job['template_key'] === 'TECHNICIAN_MESSAGE') {
        $query = $pdo->prepare(
            "SELECT u.full_name, u.email, u.role, t.ticket_code, b.branch_name, d.item_code
             FROM mail_delivery_queue q
             JOIN customer_interaction_messages m
               ON m.message_id = q.message_id AND m.thread_id = q.thread_id AND m.sender_type = 'CUSTOMER' AND m.visibility = 'CUSTOMER'
             JOIN customer_interaction_threads th ON th.thread_id = q.thread_id
             JOIN ticket_devices d ON d.ticket_device_id = th.ticket_device_id
             JOIN repair_tickets t ON t.ticket_id = q.ticket_id AND t.ticket_id = d.ticket_id
             JOIN branches b ON b.branch_id = t.accountable_branch_id
             JOIN users u ON u.user_id = q.recipient_user_id AND u.is_active = 1 AND u.user_id = d.assigned_technician_id
             JOIN user_branch_assignments a ON a.user_id = u.user_id AND a.branch_id = t.accountable_branch_id
             WHERE q.job_id = ?",
        );
        $query->execute([(int) $job['job_id']]);
        $row = $query->fetch();
        if (!$row || rtCanonicalRole((string) $row['role']) !== RT_ROLE_TECHNICIAN ||
            !filter_var($row['email'], FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('technician_assignment_no_longer_valid');
        }

        $appUrl = rtrim((string) (databaseConfig()['app_url'] ?? ''), '/');
        $inboxAction = $appUrl !== ''
            ? '<p><a href="' . h($appUrl . '/admin/customer-inbox.php') . '" style="display:inline-block;padding:11px 16px;background:#285fce;color:#fff;text-decoration:none;border-radius:8px;font-weight:700;">Open customer inbox</a></p>'
            : '<p>Sign in to RepairTrack and open Customer inbox to review this message.</p>';
        $content = '<p>A customer has sent a new message about a repair assigned to you.</p>'
            . '<p>Ticket reference: ' . h((string) $row['ticket_code']) . '</p>'
            . $inboxAction;
        return [
            'email' => (string) $row['email'],
            'name' => (string) $row['full_name'],
            'subject' => 'New customer message · ' . (string) $row['ticket_code'],
            'text' => "A customer sent a new message about a repair assigned to you.\nTicket reference: " . (string) $row['ticket_code'] . "\nOpen customer inbox: " . ($appUrl !== '' ? $appUrl . '/admin/customer-inbox.php' : 'RepairTrack Customer inbox'),
            'html' => repairTrackEmailTemplate(
                'New customer message',
                $content,
                'Branch: ' . (string) $row['branch_name'] . ' · Device reference: ' . (string) $row['item_code'],
            ),
        ];
    }

    if ($job['template_key'] === 'BRANCH_STAFF_MESSAGE') {
        $query = $pdo->prepare(
            "SELECT u.full_name, u.email, u.role, t.ticket_code, b.branch_name, d.item_code
             FROM mail_delivery_queue q
             JOIN customer_interaction_messages m
               ON m.message_id = q.message_id AND m.thread_id = q.thread_id
              AND m.sender_type = 'CUSTOMER' AND m.visibility = 'CUSTOMER'
             JOIN customer_interaction_threads th ON th.thread_id = q.thread_id
             JOIN ticket_devices d ON d.ticket_device_id = th.ticket_device_id
             JOIN repair_tickets t ON t.ticket_id = q.ticket_id AND t.ticket_id = d.ticket_id
             JOIN branches b ON b.branch_id = t.accountable_branch_id
             JOIN users u ON u.user_id = q.recipient_user_id AND u.is_active = 1
             JOIN user_branch_assignments a ON a.user_id = u.user_id AND a.branch_id = t.accountable_branch_id
             WHERE q.job_id = ?",
        );
        $query->execute([(int) $job['job_id']]);
        $row = $query->fetch();
        if (!$row || !in_array(
            rtCanonicalRole((string) $row['role']),
            [RT_ROLE_BRANCH_MANAGER, RT_ROLE_FRONT_DESK],
            true,
        ) || !filter_var($row['email'], FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('branch_staff_assignment_no_longer_valid');
        }

        $appUrl = rtrim((string) (databaseConfig()['app_url'] ?? ''), '/');
        $inboxAction = $appUrl !== ''
            ? '<p><a href="' . h($appUrl . '/admin/customer-inbox.php') . '" style="display:inline-block;padding:11px 16px;background:#285fce;color:#fff;text-decoration:none;border-radius:8px;font-weight:700;">Open customer inbox</a></p>'
            : '<p>Sign in to RepairTrack and open Customer inbox to review this message.</p>';
        $content = '<p>A customer has sent a new message about a repair in your branch.</p>'
            . '<p>Ticket reference: ' . h((string) $row['ticket_code']) . '</p>'
            . $inboxAction;
        return [
            'email' => (string) $row['email'],
            'name' => (string) $row['full_name'],
            'subject' => 'New customer message in ' . (string) $row['branch_name'],
            'text' => 'Hello ' . (string) $row['full_name'] . "\n\nA customer has sent a new message about a repair in your branch.\nTicket reference: " . (string) $row['ticket_code'] . "\n\nOpen customer inbox: " . ($appUrl !== '' ? $appUrl . '/admin/customer-inbox.php' : 'RepairTrack customer inbox'),
            'html' => repairTrackEmailTemplate(
                'New customer message in your branch',
                $content,
                'Branch: ' . (string) $row['branch_name'] . ' · Device: ' . (string) $row['item_code'],
            ),
        ];
    }

    throw new DomainException('unknown_mail_template');
}

function mailQueueFinish(PDO $pdo, int $jobId, bool $accepted, int $attempt, string $errorCode = ''): void
{
    if ($accepted) {
        $pdo->prepare(
            "UPDATE mail_delivery_queue SET status = 'SENT', sent_at = UTC_TIMESTAMP(),
             last_error_code = NULL, updated_at = UTC_TIMESTAMP() WHERE job_id = ?",
        )->execute([$jobId]);
        return;
    }

    $terminal = $attempt >= REPAIRTRACK_MAIL_MAX_ATTEMPTS ||
        in_array($errorCode, ['no_verified_customer_email', 'technician_assignment_no_longer_valid', 'unknown_mail_template'], true);
    if ($terminal) {
        $pdo->prepare(
            "UPDATE mail_delivery_queue SET status = 'FAILED', last_error_code = ?,
             updated_at = UTC_TIMESTAMP() WHERE job_id = ?",
        )->execute([substr($errorCode !== '' ? $errorCode : 'provider_not_accepted', 0, 80), $jobId]);
        return;
    }

    $delay = mailQueueRetryDelaySeconds($attempt);
    $pdo->prepare(
        "UPDATE mail_delivery_queue SET status = 'QUEUED',
         next_attempt_at = DATE_ADD(UTC_TIMESTAMP(), INTERVAL $delay SECOND),
         last_error_code = ?, updated_at = UTC_TIMESTAMP() WHERE job_id = ?",
    )->execute([substr($errorCode !== '' ? $errorCode : 'provider_not_accepted', 0, 80), $jobId]);
}

try {
    if ($dryRun) {
        $count = (int) $pdo->query(
            "SELECT COUNT(*) FROM mail_delivery_queue
             WHERE status = 'QUEUED' AND attempt_count < " . REPAIRTRACK_MAIL_MAX_ATTEMPTS . "
               AND next_attempt_at <= UTC_TIMESTAMP()",
        )->fetchColumn();
        echo "Due mail jobs: $count (dry run; no messages sent or states changed).\\n";
        exit(0);
    }

    $pdo->exec(
        "UPDATE mail_delivery_queue SET status = 'FAILED', last_error_code = 'worker_attempts_exhausted',
         updated_at = UTC_TIMESTAMP()
         WHERE status = 'PROCESSING' AND attempt_count >= " . REPAIRTRACK_MAIL_MAX_ATTEMPTS . "
           AND updated_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 10 MINUTE)",
    );
    $pdo->exec(
        "UPDATE mail_delivery_queue SET status = 'QUEUED', next_attempt_at = UTC_TIMESTAMP(),
         last_error_code = 'stale_worker_recovery', updated_at = UTC_TIMESTAMP()
         WHERE status = 'PROCESSING' AND attempt_count < " . REPAIRTRACK_MAIL_MAX_ATTEMPTS . "
           AND updated_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 10 MINUTE)",
    );

    if ($retryFailed) {
        $pdo->exec(
            "UPDATE mail_delivery_queue SET status = 'QUEUED', attempt_count = 0,
             next_attempt_at = UTC_TIMESTAMP(), last_error_code = 'manual_retry', updated_at = UTC_TIMESTAMP()
             WHERE status = 'FAILED'",
        );
    }

    $count = (int) $pdo->query(
        "SELECT COUNT(*) FROM mail_delivery_queue
         WHERE status = 'QUEUED' AND attempt_count < " . REPAIRTRACK_MAIL_MAX_ATTEMPTS . "
           AND next_attempt_at <= UTC_TIMESTAMP()",
    )->fetchColumn();

    $ids = $pdo->query(
        "SELECT job_id FROM mail_delivery_queue
         WHERE status = 'QUEUED' AND attempt_count < " . REPAIRTRACK_MAIL_MAX_ATTEMPTS . "
           AND next_attempt_at <= UTC_TIMESTAMP()
         ORDER BY created_at, job_id LIMIT " . $limit,
    )->fetchAll(PDO::FETCH_COLUMN);

    $sent = 0;
    $deferred = 0;
    $failed = 0;
    foreach ($ids as $rawId) {
        $jobId = (int) $rawId;
        $claim = $pdo->prepare(
            "UPDATE mail_delivery_queue SET status = 'PROCESSING',
             attempt_count = attempt_count + 1, updated_at = UTC_TIMESTAMP()
             WHERE job_id = ? AND status = 'QUEUED'",
        );
        $claim->execute([$jobId]);
        if ($claim->rowCount() !== 1) {
            continue;
        }

        $jobQuery = $pdo->prepare('SELECT * FROM mail_delivery_queue WHERE job_id = ?');
        $jobQuery->execute([$jobId]);
        $job = $jobQuery->fetch();
        if (!$job) {
            continue;
        }
        $attempt = (int) $job['attempt_count'];
        try {
            $payload = mailQueueLoadPayload($pdo, $job);
            $result = sendRepairTrackMail(
                $payload['email'],
                $payload['name'],
                $payload['subject'],
                $payload['html'],
                $payload['text'],
                true,
            );
            $accepted = !empty($result['provider_accepted']);
            mailQueueFinish($pdo, $jobId, $accepted, $attempt, (string) ($result['status'] ?? 'provider_not_accepted'));
            if ($accepted) {
                $sent++;
            } elseif ($attempt >= REPAIRTRACK_MAIL_MAX_ATTEMPTS) {
                $failed++;
            } else {
                $deferred++;
            }
        } catch (DomainException $error) {
            mailQueueFinish($pdo, $jobId, false, $attempt, $error->getMessage());
            $failed++;
        } catch (Throwable $error) {
            mailQueueFinish($pdo, $jobId, false, $attempt, 'worker_' . get_class($error));
            $deferred++;
            error_log('RepairTrack mail queue worker error: ' . get_class($error));
        }
    }

    echo "Processed " . count($ids) . " due job(s): $sent provider-accepted, $deferred deferred, $failed failed.\n";
} finally {
    $pdo->query("SELECT RELEASE_LOCK('repairtrack_mail_delivery_worker')");
}
