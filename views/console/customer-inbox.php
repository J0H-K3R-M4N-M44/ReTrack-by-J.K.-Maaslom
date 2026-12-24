<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Customer inbox | RepairTrack</title>
    <link rel="stylesheet" href="../css/base.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/staff.css">
    <link rel="stylesheet" href="../css/console.css">
    <link rel="stylesheet" href="../css/workspace.css">
    <link rel="stylesheet" href="../css/workspace-design.css">
    <script src="../js/workspace-design.js" defer></script>
</head>
<body class="dashboard-body rt-layout">
<?php require __DIR__ . '/../workspace/navigation.php'; ?>
<main id="rt-main" class="staff-page workspace rt-content" tabindex="-1" data-live-refresh="inbox" data-refresh-revision="<?= h(hash('sha256', json_encode(array_map(static fn(array $row): array => [(int) $row['thread_id'], (int) ($row['last_message_id'] ?? 0), (string) $row['response_state'], (int) $row['is_unread']], $page['rows']), JSON_THROW_ON_ERROR))) ?>">
    <header class="staff-heading rt-page-head">
        <div>
            <p class="eyebrow">RepairTrack · Customer service</p>
            <h1>Customer communication</h1>
            <p>Conversations for repairs within your authorized branch and assignment scope. Unanswered customer messages are prioritized and updates refresh automatically.</p>
        </div>
    </header>
    <section class="dashboard-card">
        <form method="get" class="filter-row" role="search">
            <label for="communication-search">Search conversations</label>
            <input id="communication-search" type="search" name="q" maxlength="100"
                value="<?= h($queryText) ?>" placeholder="Ticket, device, customer or message">
            <label for="communication-status">Status</label>
            <select id="communication-status" name="status">
                <option value="">All statuses</option>
                <?php foreach (['OPEN','IN_REVIEW','APPROVED','DECLINED','RESOLVED','WITHDRAWN'] as $option): ?>
                    <option value="<?= h($option) ?>" <?= $statusFilter === $option ? 'selected' : '' ?>>
                        <?= h(ucwords(strtolower(str_replace('_', ' ', $option)))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label for="communication-response-state">Response state</label>
            <select id="communication-response-state" name="response_state">
                <option value="">All response states</option>
                <?php foreach (['NEW','IN_REVIEW','WAITING_CUSTOMER','WAITING_INTERNAL','RESOLVED'] as $option): ?>
                    <option value="<?= h($option) ?>" <?= $responseStateFilter === $option ? 'selected' : '' ?>>
                        <?= h(ucwords(strtolower(str_replace('_', ' ', $option)))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="secondary-btn" type="submit">Apply filters</button>
        </form>
    </section>
    <?php if (!$page['rows']): ?>
        <section class="dashboard-card">
            <h2>No conversations found</h2>
            <p>New customer messages and service requests will appear here when submitted through private tracking.</p>
        </section>
    <?php else: ?>
        <section class="dashboard-card" aria-label="Customer conversations">
            <p><?= (int) $page['total'] ?> conversation(s)</p>
            <div class="workspace-table-wrap">
                <table class="workspace-table">
                    <thead><tr>
                        <th scope="col">Customer / repair</th>
                        <th scope="col">Conversation</th>
                        <th scope="col">Assigned technician</th>
                        <th scope="col">Latest message</th>
                        <th scope="col">Priority / response</th>
                        <th scope="col">Updated</th>
                        <th scope="col">Action</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($page['rows'] as $thread): ?>
                        <tr>
                            <td>
                                <strong><?= h($thread['customer_name'] ?: 'Customer') ?></strong>
                                <small><?= h($thread['ticket_code']) ?> · <?= h($thread['item_code']) ?></small>
                                <small><?= h($thread['branch_name']) ?></small>
                            </td>
                            <td>
                                <strong><?= h($thread['subject']) ?></strong>
                                <small><?= h(ucwords(strtolower(str_replace('_', ' ', $thread['thread_type'])))) ?></small>
                            </td>
                            <td><?= h($thread['assigned_technician'] ?: 'Unassigned') ?></td>
                            <td>
                                <small><?= h(($thread['last_visibility'] ?? 'CUSTOMER') === 'INTERNAL'
                                    ? 'Internal staff note'
                                    : ($thread['last_sender_type'] === 'CUSTOMER' ? 'Customer' : ($thread['last_sender_type'] === 'STAFF' ? 'Staff' : 'System'))) ?></small>
                                <p><?= h(mb_strimwidth((string) ($thread['last_message'] ?? ''), 0, 120, '…')) ?></p>
                            </td>
                            <td>
                                <?php if (!empty($thread['needs_customer_response'])): ?>
                                    <span class="workspace-status communication-priority" aria-label="Customer is waiting for a reply">Reply needed</span>
                                <?php endif; ?>
                                <?php if (!empty($thread['is_unread'])): ?>
                                    <span class="workspace-status communication-priority" aria-label="Unread conversation activity">Unread activity</span>
                                <?php endif; ?>
                                <span class="workspace-status"><?= h(str_replace('_', ' ', $thread['response_state'])) ?></span>
                                <small>Request status: <?= h(str_replace('_', ' ', $thread['status'])) ?></small>
                            </td>
                            <td><?= h(workspaceDate($thread['last_message_at'] ?? $thread['updated_at'])) ?></td>
                            <td>
                                <form method="post" action="customer-interactions.php" class="inbox-open-form">
                                    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                                    <input type="hidden" name="action" value="mark_read">
                                    <input type="hidden" name="device_id" value="<?= (int) $thread['ticket_device_id'] ?>">
                                    <input type="hidden" name="thread_id" value="<?= (int) $thread['thread_id'] ?>">
                                    <button class="secondary-btn" type="submit">Open conversation</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($page['pages'] > 1): ?>
                <nav class="pagination" aria-label="Conversation pages">
                    <?php for ($number = 1; $number <= $page['pages']; $number++): ?>
                        <a href="?<?= h(http_build_query(['q' => $queryText, 'status' => $statusFilter, 'response_state' => $responseStateFilter, 'page' => $number])) ?>"
                           <?= $number === $page['page'] ? 'aria-current="page"' : '' ?>><?= $number ?></a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
<script src="../js/customer-conversation-refresh.js" defer></script>
</body>
</html>
