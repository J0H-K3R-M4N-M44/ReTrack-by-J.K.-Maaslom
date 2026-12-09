<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/auth.php';
startAppSession();
$user = requireAccount();
if (!rtRoleHasCapability((string) $user['role'], 'platform.audit.view')) {
    unavailablePage('Only platform oversight can access the global email outbox.', 403);
}
header('Cache-Control: no-store, private');

$outboxDir = __DIR__ . '/../storage/mail_outbox';
$messages = [];
if (is_dir($outboxDir)) {
    $files = glob($outboxDir . '/*.json') ?: [];
    rsort($files);
    foreach (array_slice($files, 0, 50) as $file) {
        $raw = @file_get_contents($file);
        if (!is_string($raw)) {
            continue;
        }
        $data = json_decode($raw, true);
        if (is_array($data)) {
            $messages[] = $data;
        }
    }
}

$queueSummary = [];
$queueJobs = [];
$queueUnavailable = false;
try {
    $pdo = getPDO();
    $queueSummary = $pdo->query(
        'SELECT status, COUNT(*) AS total FROM mail_delivery_queue GROUP BY status ORDER BY status',
    )->fetchAll();
    $queueJobs = $pdo->query(
        'SELECT job_id, template_key, status, attempt_count, next_attempt_at,
                last_error_code, created_at, sent_at
         FROM mail_delivery_queue ORDER BY created_at DESC, job_id DESC LIMIT 20',
    )->fetchAll();
} catch (Throwable $error) {
    $queueUnavailable = true;
    error_log('RepairTrack mail queue overview failed: ' . get_class($error));
}

$workspaceUser = $user;
$currentSection = 'mail-outbox';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Email outbox | RepairTrack</title>
    <link rel="stylesheet" href="../css/base.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/staff.css">
    <link rel="stylesheet" href="../css/workspace.css">
    <link rel="stylesheet" href="../css/workspace-design.css">
    <script src="../js/workspace-design.js" defer></script>
</head>
<body class="dashboard-body rt-layout">
<?php require __DIR__ . '/../views/workspace/navigation.php'; ?>
<main id="rt-main" class="staff-page workspace rt-content" tabindex="-1">
    <header class="staff-heading rt-page-head">
        <div>
            <p class="eyebrow">RepairTrack · Notifications</p>
            <h1>Email outbox</h1>
            <p>Shows both offline-archived emails and live SMTP/PHP mail dispatches (latest 50).</p>
        </div>
        <a class="secondary-btn" href="dashboard.php">Back to dashboard</a>
    </header>

    <section class="dashboard-card rt-card">
        <h2>Notification delivery queue</h2>
        <p class="muted">This view contains delivery metadata only. Recipient addresses, message bodies and recovery credentials are not stored in the queue.</p>
        <?php if ($queueUnavailable): ?>
            <p class="muted">Queue data is unavailable. Confirm that database migrations have been applied.</p>
        <?php else: ?>
            <div style="display:flex;flex-wrap:wrap;gap:10px;margin:12px 0;">
                <?php foreach ($queueSummary as $statusRow): ?>
                    <span class="workspace-status"><?= h((string) $statusRow['status']) ?> · <?= h((string) $statusRow['total']) ?></span>
                <?php endforeach; ?>
                <?php if (!$queueSummary): ?><span class="muted">No notification jobs are queued.</span><?php endif; ?>
            </div>
            <?php if ($queueJobs): ?>
                <div class="workspace-table-wrap">
                    <table class="workspace-table">
                        <thead><tr><th>Job</th><th>Template</th><th>Status</th><th>Attempts</th><th>Next attempt</th><th>Last error</th></tr></thead>
                        <tbody>
                        <?php foreach ($queueJobs as $job): ?>
                            <tr>
                                <td><?= h((string) $job['job_id']) ?></td>
                                <td><?= h((string) $job['template_key']) ?></td>
                                <td><?= h((string) $job['status']) ?></td>
                                <td><?= h((string) $job['attempt_count']) ?></td>
                                <td><?= h((string) $job['next_attempt_at']) ?></td>
                                <td><?= h((string) ($job['last_error_code'] ?? '—')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <p class="muted">Process due jobs with <code>php tools/process_mail_queue.php --limit=25</code>. Requeue terminal failures with <code>php tools/process_mail_queue.php --retry-failed --limit=25</code>.</p>
        <?php endif; ?>
    </section>

    <section class="dashboard-card rt-card">
        <?php if (!$messages): ?>
            <p>No emails have been queued or sent yet. Trigger a password reset, ticket issuance, quote share, or QA pass to see messages here.</p>
        <?php else: ?>
            <div style="display:grid;gap:16px;">
            <?php foreach ($messages as $msg): ?>
                <article class="console-event" style="padding:14px;border:1px solid var(--rt-line);border-radius:10px;">
                    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;">
                        <strong><?= h((string) ($msg['subject'] ?? '(no subject)')) ?></strong>
                        <span class="workspace-status"><?= h(strtoupper(str_replace('_', ' ', (string) ($msg['delivery_status'] ?? $msg['delivery_mode'] ?? 'outbox')))) ?></span>
                    </div>
                    <p style="margin:6px 0;">
                        To: <strong><?= h((string) ($msg['to_email'] ?? '')) ?></strong>
                        · Mode: <?= h(strtoupper((string) ($msg['delivery_mode'] ?? 'outbox'))) ?>
                        · UTC: <?= h((string) ($msg['created_at_utc'] ?? '')) ?>
                    </p>
                    <?php $sensitiveMail = !empty($msg['content_redacted']) ||
                        preg_match('/password\\s+reset|new repairtrack reply|new customer message/i', (string) ($msg['subject'] ?? '')) === 1 ||
                        preg_match('/reset_password\\.php[^\\s]*token=|token=[a-f0-9]{64}/i', (string) ($msg['text_body'] ?? '')) === 1; ?>
                    <?php if ($sensitiveMail): ?>
                        <p class="muted">Sensitive account-security content is withheld. Recovery links are never displayed in the outbox.</p>
                    <?php else: ?>
                        <details>
                            <summary style="cursor:pointer;font-weight:600;">View email content</summary>
                            <pre style="white-space:pre-wrap;overflow-wrap:anywhere;margin-top:10px;padding:12px;border-radius:8px;background:var(--rt-soft);"><?= h((string) ($msg['text_body'] ?? '')) ?></pre>
                        </details>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
