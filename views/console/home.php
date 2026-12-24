<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> | RepairTrack</title>
    <link rel="stylesheet" href="../css/base.css"><link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/staff.css"><link rel="stylesheet" href="../css/console.css">
    <link rel="stylesheet" href="../css/workspace.css">
    <link rel="stylesheet" href="../css/workspace-design.css">
    <link rel="stylesheet" href="../assets/css/leaflet.css">
    <script src="../assets/js/leaflet.js" defer></script>
    <script src="../js/leaflet-offline-map.js" defer></script>
    <script src="../js/workspace-design.js" defer></script>
</head>
<body class="dashboard-body rt-layout">
<?php
$workspaceUser = $user;
$currentSection = $view;
require __DIR__ . '/../workspace/navigation.php';
?>
<main id="rt-main" class="staff-page workspace rt-content" tabindex="-1">
    <header class="staff-heading rt-page-head">
        <div><p class="eyebrow">RepairTrack · <?= h($roleLabel) ?></p>
            <h1><?= h($title) ?></h1><p><?= h($description) ?></p></div>
        <?php if ($canIntake): ?><a class="primary-btn" href="intake_create.php" data-rt-modal-link>New intake</a><?php endif; ?>
    </header>
    <?php if (
        $notice
    ): ?><p role="status" class="staff-notice">Intake draft saved.</p><?php endif; ?>
    <div class="workspace-context">
        <p><?= h(
            implode(' · ', array_column($branches, 'branch_name')) ?:
            'No active branch assigned — ask an administrator for access.',
        ) ?></p>
        <?php if (
            $activeLoad !== null
        ): ?><p><strong><?= $activeLoad ?> / <?= technicianActiveLimit() ?></strong> active assigned devices. Waiting and ready-for-pickup devices count until the repair is closed.</p><?php endif; ?>
        <?php if (
            $canonicalRole === RT_ROLE_VIEWER
        ): ?><p>Read-only access. Customer contacts and private notes are hidden.</p><?php endif; ?>
        <?php if (
            $isCourier
        ): ?><p><a href="transfers.php">Open device handovers</a> to confirm receipt or report discrepancies.</p><?php endif; ?>
    </div>
    <?php if ($view === 'overview'): ?>
        <?php require __DIR__ . '/overview.php'; ?>
    <?php else: ?>
    <section id="work-list" class="dashboard-card workspace-list rt-card">
        <?php $listTitle = match ($view) {
            'cash' => 'Cash desk bill lookup',
            'evidence' => 'Private evidence & document files',
            'drafts' => 'Saved intake drafts',
            'board' => 'Status board',
            'history' => $isCourier ? 'Transfer history' : 'Repair history',
            default => $isCourier ? 'Branch transfer manifest' : 'Repair queue',
        };
        $supportsCardDeck = !$isCourier && in_array($view, ['queue', 'board'], true);
        $displayMode = $supportsCardDeck ? consoleDisplayMode($_GET) : 'default';
        $modeBaseQuery = [
            'view' => $view,
            'q' => requestText($_GET, 'q'),
            'status' => consoleStatusFilter($_GET),
            'page' => max(1, (int) ($page['page'] ?? 1)),
        ];
        $defaultModeUrl = '?' . http_build_query($modeBaseQuery) . '#work-list';
        $cardsModeUrl = '?' . http_build_query($modeBaseQuery + ['mode' => 'cards']) . '#work-list';
        ?>
        <h2><?= h($listTitle) ?></h2>
        <?php if (
            $view === 'history'
        ): ?><p>Finished, cancelled or closed records stay here for reference. Nothing is deleted.</p><?php endif; ?>
        <?php if (
            $view === 'cash'
        ): ?><p>Search a bill to record counter cash or complete a paid customer pickup. COD and online payments are not available.</p><?php endif; ?>
        <?php if (
            $view === 'evidence'
        ): ?><p>Private intake photos, signed intake forms and authorized branch stock investigation files remain outside the public web root. Every view and download re-checks branch access and file integrity.</p><?php endif; ?>
        <form class="console-search" method="get">
            <input type="hidden" name="view" value="<?= h($view) ?>">
            <?php if ($supportsCardDeck): ?>
                <input type="hidden" name="mode" value="cards" data-deck-mode-input<?= $displayMode === 'cards' ? '' : ' disabled' ?>>
            <?php endif; ?>
            <label for="queue-search"><?= h(
                match ($view) {
                    'cash' => 'Ticket code, tracking code or bill number',
                    'evidence' => 'Ticket code, item code, customer or file name',
                    'drafts' => 'Customer name or draft number',
                    default => $isCourier ? 'Transfer code' : 'Item code, ticket code or model',
                },
            ) ?><input id="queue-search" type="search" name="q" value="<?= h(
    requestText($_GET, 'q'),
) ?>" maxlength="100"></label>
            <?php if ($view === 'evidence' && !empty($page['allowed_categories'])): ?><label for="evidence-category">Category<select id="evidence-category" name="category"><option value="">All authorized categories</option><?php foreach (
    $page['allowed_categories']
    as $catKey => $catLabel
): ?><option value="<?= h($catKey) ?>" <?= consoleEvidenceCategory($_GET) === $catKey ? 'selected' : '' ?>><?= h($catLabel) ?></option><?php endforeach; ?></select></label><?php endif; ?>
            <?php if (
                $data
            ): ?><label for="queue-status">Repair status<select id="queue-status" name="status"><option value="">All statuses</option><?php foreach (
    consoleStatuses()
    as $status
): ?><option value="<?= h($status) ?>" <?= consoleStatusFilter($_GET) === $status
    ? 'selected'
    : '' ?>><?= h(
    dashboardStatusLabel($status),
) ?></option><?php endforeach; ?></select></label><?php endif; ?>
            <button type="submit" class="secondary-btn">Search</button>
            <button class="rt-qr-scan-btn" type="button" data-qr-scan-target="queue-search">Scan QR</button>
            <a href="?view=<?= h(
                $view,
            ) ?>">Clear filters</a>
        </form>
        <p class="workspace-count">Showing <?= $page['from'] ?>–<?= $page['to'] ?> of <?= $page[
     'total'
 ] ?> · maximum 10 per page</p>
        <?php if ($view === 'queue' && !$isCourier): ?><p class="workspace-queue-guidance">Oldest last update appears first to help staff find repairs that may need attention. No automatic deadline or ETA is implied.</p><?php endif; ?>
        <?php if (!$page['rows']): ?>
            <div class="workspace-empty"><h3>No matching records</h3><p>Try clearing your filters or searching with a shorter term.</p></div>
        <?php else: ?>
            <?php if ($supportsCardDeck): ?>
            <div data-card-deck-root data-deck-active-mode="<?= h($displayMode) ?>">
                <div class="rt-view-bar">
                    <div class="rt-view-switcher" role="group" aria-label="Record display mode">
                        <a class="rt-view-tab" href="<?= h($defaultModeUrl) ?>" data-deck-mode="default"<?= $displayMode === 'default' ? ' aria-current="true"' : '' ?>><?= $view === 'board' ? 'Status lanes' : 'Table view' ?></a>
                        <a class="rt-view-tab" href="<?= h($cardsModeUrl) ?>" data-deck-mode="cards"<?= $displayMode === 'cards' ? ' aria-current="true"' : '' ?>>Card-by-card (<?= count($page['rows']) ?>)</a>
                    </div>
                </div>
                <div data-deck-default-panel<?= $displayMode === 'cards' ? ' hidden' : '' ?>>
            <?php endif; ?>
            <?php if ($view === 'board'): ?>
            <p>Cards show this page of filtered results. Active queue shows the same records as a table.</p>
            <div class="status-board" role="group" aria-label="Repair devices grouped by status">
            <?php foreach (consoleStatuses() as $status):

                $cards = array_filter($page['rows'], fn($row) => $row['repair_status'] === $status);
                if (!$cards) {
                    continue;
                }
                $laneHeadingId = 'board-lane-' . strtolower($status);
                ?>
                <section class="board-lane" role="group" aria-labelledby="<?= h($laneHeadingId) ?>"><h3 id="<?= h(
                    $laneHeadingId,
                ) ?>"><span class="workspace-status status-<?= h(
                    strtolower($status),
                ) ?>"><?= h(dashboardStatusLabel($status)) ?></span><small><?= count(
    $cards,
) ?> on this page</small></h3>
                <?php foreach ($cards as $row):
                    $cardHeadingId = 'board-device-' . (int) $row['ticket_device_id'];
                ?>
                    <article class="board-card" aria-labelledby="<?= h($cardHeadingId) ?>">
                        <h4 id="<?= h($cardHeadingId) ?>"><a href="device.php?id=<?= (int) $row['ticket_device_id'] ?>&amp;return=<?= h(urlencode($returnQuery)) ?>"><?= h($row['item_code']) ?></a></h4>
                        <p><?= h(dashboardDeviceLabel($row)) ?></p>
                        <p><?= h($row['technician'] ?: 'Needs assignment') ?></p>
                        <details class="board-preview">
                            <summary>Repair details<span class="sr-only"> for <?= h($row['item_code']) ?></span></summary>
                            <dl>
                                <dt>Ticket</dt><dd><?= h($row['ticket_code']) ?></dd>
                                <dt>Branch</dt><dd><?= h($row['branch_name']) ?></dd>
                                <dt>Custody</dt><dd><?= h(ucfirst(strtolower(str_replace('_', ' ', $row['custody_state'])))) ?></dd>
                                <dt>Repair started</dt><dd><?= h(workspaceDate($row['repair_started_at'])) ?></dd>
                            </dl>
                        </details>
                    </article>
                <?php endforeach; ?>
                </section>
            <?php
            endforeach; ?>
            </div>
            <?php else: ?>
            <?php if ($view === 'drafts'): ?><div id="drafts"><?php endif; ?>
            <p class="table-scroll-hint">On smaller screens, each record is shown as a stacked card.</p>
            <div class="staff-table-wrap" tabindex="0" aria-label="<?= h($listTitle) ?> records">
            <table class="staff-table workspace-table" role="table"><caption class="sr-only"><?= h(
                $listTitle,
            ) ?></caption>
                <thead role="rowgroup"><tr role="row">
                    <?php
                    $columns = match (true) {
                        $view === 'cash' => [
                            'Ticket / tracking code',
                            'Bill',
                            'Branch',
                            'Issued (PH time)',
                            'Status',
                            'Bill total',
                            'Cash received',
                            'Balance',
                            'Action',
                        ],
                        $view === 'evidence' => [
                            'Category / file',
                            'Record reference',
                            'Subject',
                            'Branch',
                            'Recorded (PH time)',
                            'Storage status',
                            'Action',
                        ],
                        $view === 'drafts' => [
                            'Draft',
                            'Customer',
                            'Branch',
                            'Created (PH time)',
                            'Action',
                        ],
                        $isCourier => [
                            'Transfer / item',
                            'Route',
                            'Destination',
                            'Status',
                            'Dispatched (PH time)',
                        ],
                        default => [
                            'Item / device',
                            'Branch',
                            'Technician',
                            'Status',
                            'Repair started (PH time)',
                            'Last updated (PH time)',
                            'Action',
                        ],
                    };
                    foreach ($columns as $column): ?><th scope="col" role="columnheader" class="<?= in_array($column, [
    'Bill total',
    'Cash received',
    'Balance',
], true)
    ? 'numeric'
    : '' ?>"><?= h($column) ?></th><?php endforeach;
                    ?>
                </tr></thead><tbody role="rowgroup">
                <?php foreach ($page['rows'] as $row): ?><tr role="row">
                    <?php if ($view === 'cash'): ?>
                        <td role="cell" data-label="Ticket / tracking code"><?= h($row['ticket_code']) ?><small><?= h(
    $row['portal_code'] ?: 'No short tracking code',
) ?></small></td><td role="cell" data-label="Bill"><?= h($row['bill_number']) ?></td><td role="cell" data-label="Branch"><?= h(
    $row['branch_name'],
) ?></td><td role="cell" data-label="Issued (PH time)"><?= h(workspaceDate($row['issued_at'])) ?></td><td role="cell" data-label="Status"><?= h(
    ucfirst(strtolower($row['bill_status'])),
) ?></td><td role="cell" class="numeric" data-label="Bill total"><?= h($row['currency']) ?> <?= number_format(
     (float) $row['total_amount'],
     2,
 ) ?></td><td role="cell" class="numeric" data-label="Cash received"><?= h($row['currency']) ?> <?= number_format(
     (float) $row['amount_paid'],
     2,
 ) ?></td><td role="cell" class="numeric" data-label="Balance"><?php $difference = (float) $row['total_amount'] - (float) $row['amount_paid']; ?>
    <?= $difference < 0 ? 'Refund due · ' : '' ?><?= h($row['currency']) ?> <?= number_format(abs($difference), 2) ?></td><td role="cell" data-label="Action"><a href="cash.php?bill_id=<?= (int) $row['bill_id'] ?>" data-rt-full-page>Open cash record</a></td>
                    <?php elseif ($view === 'evidence'): ?>
                        <td role="cell" data-label="Category / file"><?= h($row['category_label']) ?><small><?= h($row['file_label']) ?></small></td><td role="cell" data-label="Record reference"><?= h($row['primary_ref']) ?><small><?= h($row['secondary_ref']) ?></small></td><td role="cell" data-label="Subject"><?= h($row['subject_name'] ?: 'Not recorded') ?></td><td role="cell" data-label="Branch"><?= h($row['branch_name']) ?></td><td role="cell" data-label="Recorded (PH time)"><?= h(workspaceDate($row['recorded_at'])) ?></td><td role="cell" data-label="Storage status"><span class="workspace-status <?= $row['file_verified'] ? 'status-ready_for_pickup' : 'status-awaiting_parts' ?>"><?= h($row['file_state_label']) ?></span></td><td role="cell" data-label="Action"><div class="rt-evidence-row-actions"><a href="<?= h($row['parent_url']) ?>" data-rt-full-page><?= h($row['parent_label']) ?></a><?php if ($row['view_url'] !== ''): ?><a href="<?= h($row['view_url']) ?>" data-rt-full-page>View</a><?php endif; ?><?php if ($row['download_url'] !== ''): ?><a href="<?= h($row['download_url']) ?>" data-rt-full-page>Download</a><?php endif; ?></div></td>
                    <?php elseif ($view === 'drafts'): ?>
                        <td role="cell" data-label="Draft">#<?= (int) $row['ticket_id'] ?></td><td role="cell" data-label="Customer"><?= h(
    $row['customer_name'] ?? 'Not recorded',
) ?></td><td role="cell" data-label="Branch"><?= h($row['branch_name']) ?></td><td role="cell" data-label="Created (PH time)"><?= h(
    workspaceDate($row['created_at']),
) ?></td><td role="cell" data-label="Action"><a href="intake_create.php?id=<?= (int) $row['ticket_id'] ?>">Open draft</a></td>
                    <?php elseif ($isCourier): ?>
                        <td role="cell" data-label="Transfer / item"><?= h($row['transfer_code']) ?><small><?= h(
    $row['item_code'],
) ?></small></td><td role="cell" data-label="Route"><?= h($row['origin'] . ' → ' . $row['destination']) ?></td><td role="cell" data-label="Destination"><?= h(
    $row['destination_location'],
) ?></td><td role="cell" data-label="Status"><span class="workspace-status"><?= h(
    str_replace('_', ' ', $row['item_status']),
) ?></span></td><td role="cell" data-label="Dispatched (PH time)"><?= h(workspaceDate($row['dispatched_at'])) ?></td>
                    <?php else: ?>
                        <td role="cell" data-label="Item / device"><?= h($row['item_code']) ?><small><?= h(
    dashboardDeviceLabel($row),
) ?></small></td><td role="cell" data-label="Branch"><?= h($row['branch_name']) ?></td><td role="cell" data-label="Technician"><?= h(
    $row['technician'] ?: 'Unassigned',
) ?></td><td role="cell" data-label="Status"><span class="workspace-status status-<?= h(
    strtolower($row['repair_status']),
) ?>"><?= h(dashboardStatusLabel($row['repair_status'])) ?></span></td><td role="cell" data-label="Repair started (PH time)"><?= h(
    workspaceDate($row['repair_started_at']),
) ?></td><td role="cell" data-label="Last updated (PH time)"><?= h(
    workspaceDate($row['updated_at']),
) ?></td><td role="cell" data-label="Action"><a href="device.php?id=<?= (int) $row['ticket_device_id'] ?>&amp;return=<?= h(
    urlencode($returnQuery),
) ?>">Open device</a></td>
                    <?php endif; ?>
                </tr><?php endforeach; ?>
                </tbody></table>
            </div>
            <?php if ($view === 'drafts'): ?></div><?php endif; ?>
            <?php endif; ?>
            <?php if ($supportsCardDeck):
                $deckCount = count($page['rows']);
            ?>
                </div>
                <section class="rt-card-deck" data-card-deck data-deck-page="<?= (int) $page['page'] ?>" data-deck-pages="<?= (int) $page['pages'] ?>" aria-label="One-by-one repair card deck"<?= $displayMode === 'cards' ? '' : ' hidden' ?>>
                    <div class="rt-deck-toolbar">
                        <button type="button" class="rt-deck-nav" data-deck-prev aria-label="Previous device card" disabled><span aria-hidden="true">←</span> Previous</button>
                        <p class="rt-deck-position" data-deck-status aria-live="polite" aria-atomic="true">Card 1 of <?= $deckCount ?> · Page <?= (int) $page['page'] ?> of <?= (int) $page['pages'] ?></p>
                        <button type="button" class="rt-deck-nav" data-deck-next aria-label="Next device card"<?= $deckCount <= 1 ? ' disabled' : '' ?>>Next <span aria-hidden="true">→</span></button>
                    </div>
                    <div class="rt-deck-stage" data-deck-stage tabindex="0" role="region" aria-roledescription="card deck" aria-label="Focused repair device card">
                        <?php foreach ($page['rows'] as $deckIdx => $row):
                            $deckHeadingId = 'deck-device-' . (int) $row['ticket_device_id'];
                            $deckDeviceUrl = 'device.php?id=' . (int) $row['ticket_device_id'] . '&return=' . urlencode($returnQuery);
                            $deckStatusText = dashboardStatusLabel($row['repair_status']);
                        ?>
                        <article class="rt-deck-card" data-deck-card data-deck-index="<?= $deckIdx ?>" data-deck-code="<?= h($row['item_code']) ?>" data-deck-status-label="<?= h($deckStatusText) ?>" aria-labelledby="<?= h($deckHeadingId) ?>">
                            <div class="rt-deck-card-top">
                                <span class="workspace-status status-<?= h(strtolower($row['repair_status'])) ?>"><?= h($deckStatusText) ?></span>
                                <span class="rt-deck-card-meta-tag"><?= h($row['branch_name']) ?> · Card <?= $deckIdx + 1 ?> of <?= $deckCount ?></span>
                            </div>
                            <h3 id="<?= h($deckHeadingId) ?>" class="rt-deck-card-title"><a href="<?= h($deckDeviceUrl) ?>"><?= h($row['item_code']) ?></a></h3>
                            <p class="rt-deck-card-device"><?= h(dashboardDeviceLabel($row)) ?></p>
                            <dl class="rt-deck-meta">
                                <div><dt>Ticket</dt><dd><?= h($row['ticket_code']) ?></dd></div>
                                <div><dt>Technician</dt><dd><?= h($row['technician'] ?: 'Needs assignment') ?></dd></div>
                                <div><dt>Custody</dt><dd><?= h(ucfirst(strtolower(str_replace('_', ' ', $row['custody_state'])))) ?></dd></div>
                                <div><dt>Repair started (PH time)</dt><dd><?= h(workspaceDate($row['repair_started_at'])) ?></dd></div>
                                <div><dt>Last updated (PH time)</dt><dd><?= h(workspaceDate($row['updated_at'])) ?></dd></div>
                            </dl>
                            <div class="rt-deck-actions">
                                <a class="primary-btn" href="<?= h($deckDeviceUrl) ?>">Open repair</a>
                                <a class="rt-deck-full-link" href="<?= h($deckDeviceUrl) ?>" data-rt-full-page>Open full page</a>
                            </div>
                        </article>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($deckCount > 1): ?>
                    <div class="rt-deck-dots" role="group" aria-label="Jump to device card on this page">
                        <?php foreach ($page['rows'] as $deckIdx => $row): ?>
                        <button type="button" class="rt-deck-dot" data-deck-jump="<?= $deckIdx ?>"<?= $deckIdx === 0 ? ' aria-current="true"' : '' ?> aria-label="Card <?= $deckIdx + 1 ?> of <?= $deckCount ?>: <?= h($row['item_code']) ?> — <?= h(dashboardStatusLabel($row['repair_status'])) ?>"><?= $deckIdx + 1 ?> · <?= h($row['item_code']) ?></button>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <p class="rt-deck-hint">Use Previous/Next, Left/Right arrow keys, Home/End, or swipe horizontally. Use Search, Status filter, or Page links to find any record.</p>
                </section>
            </div>
            <?php endif; ?>
        <?php endif; ?>
        <nav class="workspace-pagination" aria-label="Work pages"><span>Page <?= $page[
            'page'
        ] ?> of <?= $page['pages'] ?></span>
            <?php foreach (
                ['Previous' => $page['page'] - 1, 'Next' => $page['page'] + 1]
                as $label => $number
            ):
                if ($number < 1 || $number > $page['pages']) {
                    continue;
                } ?>
                <a class="secondary-btn" href="<?= h(
                    consolePageUrl(
                        $_GET,
                        $view === 'drafts' ? 'draft_page' : 'page',
                        $number,
                        'work-list',
                    ),
                ) ?>"><?= h($label) ?></a>
            <?php
            endforeach; ?>
        </nav>
    </section>
    <?php if ($trend && $view !== 'history'): ?>
    <section class="workspace-trends" aria-labelledby="trend-heading">
        <h2 id="trend-heading">Repairs started · last 7 days</h2><p>Philippine time · your assigned scope. Hover, focus or tap a date for its count.</p>
        <div class="trend-days">
        <?php foreach ($trend as $index => $day): ?>
            <details class="trend-point"><summary aria-describedby="trend-<?= $index ?>"><span><?= h(
    $day['label'],
) ?></span><strong><?= $day[
    'total'
] ?></strong></summary><span class="trend-tooltip" id="trend-<?= $index ?>" role="tooltip"><?= h(
    $day['date'],
) ?> · <?= $day['total'] ?> repairs started</span></details>
        <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
    <?php endif; ?>
</main><script src="../assets/js/jsqr.min.js" defer></script><script src="../js/qr-scanner.js" defer></script><script src="../js/intake-wizard.js"></script><script src="../js/workspace.js"></script><script src="../js/ticket-card-deck.js" defer></script>
</body></html>
