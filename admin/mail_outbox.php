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
