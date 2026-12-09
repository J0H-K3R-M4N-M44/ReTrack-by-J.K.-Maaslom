<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Customer interactions | RepairTrack</title>
    <link rel="stylesheet" href="../css/base.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/staff.css">
    <link rel="stylesheet" href="../css/console.css">
    <link rel="stylesheet" href="../css/workspace.css">
    <link rel="stylesheet" href="../css/workspace-design.css">
    <script src="../js/workspace-design.js" defer></script>
</head>
<body class="dashboard-body rt-layout">
<?php
$workspaceUser = $user;
$currentSection = 'queue';
require __DIR__ . '/../workspace/navigation.php';
?>
<main id="rt-main" class="staff-page workspace rt-content" tabindex="-1" data-live-refresh="conversation" data-refresh-revision="<?= h($conversationRevision) ?>">
    <header class="staff-heading rt-page-head">
        <div>
            <div class="eyebrow"><?= h($data['device']['branch_name']) ?></div>
            <h1>Customer conversations and requests</h1>
            <p><?= h($data['device']['item_code']) ?> · <?= h(dashboardDeviceLabel($data['device'])) ?></p>
        </div>
        <a class="secondary-btn" href="device.php?id=<?= $id ?>" data-rt-modal-close>Back to device</a>
    </header>
    <?php if ($saved): ?><p class="staff-notice" role="status">Your reply and status update were saved.</p><?php endif; ?>
    <?php if ($markedRead): ?><p class="staff-notice" role="status">Conversation marked as read for your account.</p><?php endif; ?>
    <?php if ($error): ?><p class="field-error" role="alert"><?= h($error) ?></p><?php endif; ?>
    <section class="dashboard-card">
        <h2>Handling guidance</h2>
        <p>Customer-visible replies appear in private tracking and may be emailed to the customer's preferred verified email address. Use internal staff notes for repair coordination that the customer does not need to see. Never include passwords, payment credentials or another customer's information in either channel.</p>
        <p>Approving a cancellation request records the service team's decision only. It does not cancel the repair ticket, reverse a bill or issue a refund. Complete those separate workflows where applicable.</p>
    </section>
    <?php if (!$data['threads']): ?>
        <section class="dashboard-card"><h2>No customer messages yet</h2><p>Messages and service requests submitted from private tracking will appear here.</p></section>
    <?php endif; ?>
    <?php foreach ($data['threads'] as $thread): ?>
        <section class="dashboard-card customer-thread-card">
            <div class="section-heading">
                <div>
                    <p class="eyebrow"><?= h(match ($thread['thread_type']) {
                        'CONVERSATION' => 'Conversation',
                        'UPGRADE' => 'Upgrade request',
                        'CUSTOMIZATION' => 'Customization request',
                        'CANCELLATION' => 'Cancellation request',
                        default => 'Customer request',
                    }) ?></p>
                    <h2><?= h($thread['subject']) ?></h2>
                    <?php if ($thread['request_category'] !== null): ?>
                        <p class="eyebrow">Request area: <?= h(customerInteractionRequestCategories()[$thread['request_category']] ?? 'Other') ?></p>
                    <?php endif; ?>
                </div>
                <div class="thread-state-stack">
                    <span class="workspace-status"><?= h(str_replace('_', ' ', $thread['response_state'])) ?></span>
                    <small>Request status: <?= h(str_replace('_', ' ', $thread['status'])) ?></small>
                </div>
            </div>
            <ol class="public-thread-messages">
                <?php foreach ($thread['messages'] as $message): ?>
                    <?php $messageTime = (new DateTimeImmutable($message['created_at'], new DateTimeZone('UTC')))
                        ->setTimezone(new DateTimeZone('Asia/Manila')); ?>
                    <li class="console-event <?= ($message['visibility'] ?? 'CUSTOMER') === 'INTERNAL' ? 'internal-note' : '' ?>">
                        <strong><?= h(($message['visibility'] ?? 'CUSTOMER') === 'INTERNAL'
                            ? 'Internal staff note · ' . match (rtCanonicalRole((string) ($message['sender_role'] ?? ''))) {
                                RT_ROLE_TECHNICIAN => 'Technician',
                                RT_ROLE_FRONT_DESK => 'Front Desk',
                                RT_ROLE_BRANCH_MANAGER => 'Branch Manager',
                                default => 'Staff',
                            }
                            : match ($message['sender_type']) {
                                'CUSTOMER' => 'Customer',
                                'STAFF' => match (rtCanonicalRole((string) ($message['sender_role'] ?? ''))) {
                                    RT_ROLE_TECHNICIAN => 'Technician reply',
                                    RT_ROLE_FRONT_DESK => 'Front Desk reply',
                                    RT_ROLE_BRANCH_MANAGER => 'Branch Manager reply',
                                    default => 'Staff reply',
                                },
                                default => 'System update',
                            }) ?></strong>
                        <time><?= h($messageTime->format('M j, Y · g:i a')) ?> PH time</time>
                        <p class="public-message"><?= h($message['message_body']) ?></p>
                    </li>
                <?php endforeach; ?>
            </ol>
            <?php if ($thread['can_reply']): ?>
                <form method="post" class="customer-thread-reply-form">
                    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                    <input type="hidden" name="device_id" value="<?= $id ?>">
                    <input type="hidden" name="thread_id" value="<?= (int) $thread['thread_id'] ?>">
                    <label for="staff-message-<?= (int) $thread['thread_id'] ?>">Message</label>
                    <textarea id="staff-message-<?= (int) $thread['thread_id'] ?>" name="message" rows="4" maxlength="2000" required></textarea>
                    <label for="thread-visibility-<?= (int) $thread['thread_id'] ?>">Message visibility</label>
                    <select id="thread-visibility-<?= (int) $thread['thread_id'] ?>" name="visibility">
                        <option value="CUSTOMER">Reply to customer</option>
                        <option value="INTERNAL">Internal staff note</option>
                    </select>
                    <small class="muted">Internal notes are visible only to authorized staff and are never emailed to the customer.</small>
                    <?php if ($thread['thread_type'] === 'CONVERSATION'): ?>
                        <input type="hidden" name="status" value="<?= h((string) $thread['status']) ?>">
                    <?php else: ?>
                        <label for="thread-status-<?= (int) $thread['thread_id'] ?>">Request status</label>
                        <select id="thread-status-<?= (int) $thread['thread_id'] ?>" name="status">
                            <option value="OPEN" <?= $thread['status'] === 'OPEN' ? 'selected' : '' ?>>Open</option>
                            <option value="IN_REVIEW" <?= $thread['status'] === 'IN_REVIEW' ? 'selected' : '' ?>>In review</option>
                            <?php if (rtRoleHasCapability((string) $user['role'], 'repair.queue.manage')): ?>
                                <option value="APPROVED" <?= $thread['status'] === 'APPROVED' ? 'selected' : '' ?>>Request approved</option>
                                <option value="DECLINED" <?= $thread['status'] === 'DECLINED' ? 'selected' : '' ?>>Request declined</option>
                                <option value="RESOLVED" <?= $thread['status'] === 'RESOLVED' ? 'selected' : '' ?>>Resolved / closed</option>
                            <?php endif; ?>
                        </select>
                    <?php endif; ?>
                    <label for="thread-response-state-<?= (int) $thread['thread_id'] ?>">Response state</label>
                    <?php $selectedResponseState = in_array($thread['response_state'], ['NEW', 'IN_REVIEW'], true)
                        ? 'WAITING_CUSTOMER' : $thread['response_state']; ?>
                    <?php $responseStateOptions = match ($thread['response_state']) {
                        'NEW' => ['NEW', 'IN_REVIEW', 'WAITING_CUSTOMER', 'WAITING_INTERNAL', 'RESOLVED'],
                        'IN_REVIEW' => ['IN_REVIEW', 'WAITING_CUSTOMER', 'WAITING_INTERNAL', 'RESOLVED'],
                        'WAITING_CUSTOMER' => ['WAITING_CUSTOMER', 'IN_REVIEW', 'WAITING_INTERNAL', 'RESOLVED'],
                        'WAITING_INTERNAL' => ['WAITING_INTERNAL', 'IN_REVIEW', 'WAITING_CUSTOMER', 'RESOLVED'],
                        'RESOLVED' => ['RESOLVED', 'IN_REVIEW'],
                        default => ['NEW'],
                    }; ?>
                    <select id="thread-response-state-<?= (int) $thread['thread_id'] ?>" name="response_state">
                        <?php foreach ($responseStateOptions as $responseOption): ?>
                            <option value="<?= h($responseOption) ?>" <?= $selectedResponseState === $responseOption ? 'selected' : '' ?>>
                                <?= h(ucwords(strtolower(str_replace('_', ' ', $responseOption)))) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="logout-btn" type="submit">Save message and workflow</button>
                </form>
            <?php elseif (
                in_array($thread['status'], ['OPEN', 'IN_REVIEW'], true) &&
                $thread['response_state'] === 'RESOLVED'
            ): ?>
                <p>This conversation is resolved. A new customer reply will reopen it; only a Branch Manager can reopen it manually.</p>
            <?php else: ?>
                <p>This thread is closed. Its message history remains available for review.</p>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</main>
<script src="../js/customer-conversation-refresh.js" defer></script>
</body>
</html>
