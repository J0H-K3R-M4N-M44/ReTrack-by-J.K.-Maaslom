<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Financial exception approvals | RepairTrack</title>
    <link rel="stylesheet" href="../css/base.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/staff.css">
    <link rel="stylesheet" href="../css/console.css">
    <link rel="stylesheet" href="../css/workspace.css">
    <link rel="stylesheet" href="../css/payments.css">
    <link rel="stylesheet" href="../css/workspace-design.css">
    <script src="../js/workspace-design.js" defer></script>
</head>
<body class="dashboard-body rt-layout">
<?php
$workspaceUser = $user;
$currentSection = 'cash';
require __DIR__ . '/../workspace/navigation.php';
?>
<main id="rt-main" class="staff-page workspace payments-page rt-content" tabindex="-1">
    <header class="staff-heading rt-page-head">
        <div>
            <p class="eyebrow">Branch financial controls</p>
            <h1>Financial exception approvals</h1>
            <p>Review requests from other staff assigned to your branch. Approval executes the bill change immediately and atomically.</p>
        </div>
        <div class="staff-actions">
            <a class="secondary-btn" href="cash.php">Cash desk</a>
            <a class="secondary-btn" href="cash-exceptions.php">Pending requests</a>
        </div>
    </header>
    <?php if ($notice): ?><p class="staff-notice" role="status"><?= h($notice) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="field-error" role="alert"><?= h($error) ?></p><?php endif; ?>

    <?php if ($request): ?>
        <section class="dashboard-card">
            <p class="eyebrow"><?= h($request['branch_name']) ?> · Ticket <?= h($request['ticket_code']) ?></p>
            <h2><?= h($request['bill_number']) ?> · <?= h(str_replace('_', ' ', $request['action_type'])) ?></h2>
            <dl class="staff-review">
                <div><dt>Requested by</dt><dd><?= h($request['requester_name']) ?></dd></div>
                <div><dt>Submitted</dt><dd><?= h(workspaceDate($request['requested_at'])) ?></dd></div>
                <div><dt>Bill status</dt><dd><?= h($request['bill_status']) ?></dd></div>
                <div><dt>Original total</dt><dd>PHP <?= number_format((float) $request['total_amount'], 2) ?></dd></div>
                <?php if ($request['requested_amount'] !== null): ?>
                    <div><dt><?= $request['action_type'] === 'CORRECTION' ? 'Requested new total' : 'Requested refund' ?></dt>
                        <dd>PHP <?= number_format((float) $request['requested_amount'], 2) ?></dd></div>
                <?php endif; ?>
            </dl>
            <h3>Maker's reason</h3>
            <p><?= nl2br(h($request['reason'])) ?></p>
            <form method="post" class="payments-action">
                <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                <input type="hidden" name="form_key" value="<?= h($formKey) ?>">
                <label for="decision-reason">Decision note (required when rejecting)</label>
                <textarea id="decision-reason" name="decision_reason" maxlength="500"
                    placeholder="Explain the rejection or add an approval note"></textarea>
                <div class="staff-actions">
                    <button class="logout-btn" name="decision" value="approve">Approve and execute</button>
                    <button class="secondary-btn" name="decision" value="reject">Reject request</button>
                </div>
            </form>
        </section>
    <?php else: ?>
        <section class="dashboard-card">
            <h2>Pending requests</h2>
            <?php if (!$requests): ?>
                <p>No pending requests from other staff in your assigned branches.</p>
            <?php else: ?>
                <div class="payments-table-wrap">
                    <table class="staff-table">
                        <caption class="sr-only">Financial exception requests awaiting an independent Branch Manager</caption>
                        <thead><tr><th scope="col">Branch / ticket</th><th scope="col">Bill / action</th><th scope="col">Requested by</th><th scope="col">Amount</th><th scope="col">Submitted</th><th scope="col">Review</th></tr></thead>
                        <tbody>
                        <?php foreach ($requests as $item): ?>
                            <tr>
                                <td><?= h($item['branch_name']) ?><small><?= h($item['ticket_code']) ?></small></td>
                                <td><?= h($item['bill_number']) ?><small><?= h($item['action_type']) ?></small></td>
                                <td><?= h($item['requester_name']) ?></td>
                                <td><?= $item['requested_amount'] === null ? '—' : 'PHP ' . number_format((float) $item['requested_amount'], 2) ?></td>
                                <td><?= h(workspaceDate($item['requested_at'])) ?></td>
                                <td><a class="secondary-btn" href="cash-exceptions.php?request_id=<?= (int) $item['request_id'] ?>">Review</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
