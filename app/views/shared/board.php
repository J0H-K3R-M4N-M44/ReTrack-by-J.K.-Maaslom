<?php
use App\Core\Csrf;
use App\Core\Helpers;

$role = $currentUser['role'];
$actionLabel = match ($role) {
    'technician' => 'need your action',
    'admin' => 'awaiting validation',
    'cashier' => 'waiting on front desk',
    default => 'need action',
};
$activeTickets = array_values(array_filter($initialPayload['tickets'], static fn(array $ticket): bool => $ticket['status'] !== 'Released'));
$actionCount = count(array_filter($activeTickets, static fn(array $ticket): bool => !empty($ticket['needs_action'])));
$completedCount = count($initialPayload['tickets']) - count($activeTickets);
$scopeLabel = $role === 'admin' ? 'All branches' : ($currentUser['branch_name'] ?? 'Your branch');
if ($role === 'admin' && $selectedBranch) {
    foreach ($branches as $branch) {
        if ((int) $branch['id'] === (int) $selectedBranch) {
            $scopeLabel = $branch['code'] . ' — ' . $branch['name'];
            break;
        }
    }
}
$queueUrl = Helpers::url($role === 'technician' ? '/technician' : '/cashier');
?>
<link href="<?= Helpers::e(Helpers::url('/assets/css/board.css')) ?>" rel="stylesheet">
<div class="bd-shell" id="rtBoardApp" data-csrf="<?= Helpers::e(Csrf::token()) ?>" data-api-base="<?= Helpers::e(Helpers::url('/api/board')) ?>">
    <header class="bd-workspace-header">
        <div><p class="bd-eyebrow">Operations · <span id="bdScopeLabel"><?= Helpers::e($scopeLabel) ?></span></p><h1 class="bd-title">Status board</h1><p class="bd-intro">Follow each repair, spot the next handoff, and open its workspace when details are needed.</p></div>
        <div class="bd-header-actions">
            <button type="button" class="bd-chip" id="bdPaletteOpen" aria-haspopup="dialog" aria-controls="bdPaletteWrap"><i class="bi bi-command" aria-hidden="true"></i> Find or jump <kbd>Ctrl K</kbd></button>
            <a class="bd-chip" href="<?= Helpers::e(Helpers::url('/supplies')) ?>"><i class="bi bi-box-seam" aria-hidden="true"></i> Parts & supplies</a>
        </div>
    </header>
    <section class="bd-controls" aria-labelledby="bdControlsTitle">
        <h2 class="visually-hidden" id="bdControlsTitle">Board filters and display</h2>
        <div class="bd-summary-row">
            <p class="bd-summary-text"><span class="bd-summary-count" id="bdNeedActionNum"><?= $actionCount ?></span> <?= Helpers::e($actionLabel) ?><span id="bdOverdueMeta"></span></p>
            <button type="button" class="bd-chip" id="bdCompletedBtn" aria-haspopup="dialog" aria-controls="bdDrawer"><i class="bi bi-check2-circle" aria-hidden="true"></i> Completed <span class="bd-code" id="bdCompletedCount"><?= $completedCount ?></span></button>
        </div>
        <div class="bd-filter-fields">
            <div class="bd-field bd-field--search"><label for="bdSearchInput">Search active tickets</label><div class="bd-search-field"><i class="bi bi-search" aria-hidden="true"></i><input id="bdSearchInput" type="search" class="bd-select" placeholder="Ticket code, customer, device, or technician" autocomplete="off" maxlength="150" aria-controls="bdMainView"></div></div>
            <?php if ($role === 'admin'): ?>
                <div class="bd-field"><label for="bdBranchSelect">Branch scope</label><select id="bdBranchSelect" class="bd-select"><option value="">All branches</option><?php foreach ($branches as $branch): ?><option value="<?= (int) $branch['id'] ?>" <?= (int) $selectedBranch === (int) $branch['id'] ? 'selected' : '' ?>><?= Helpers::e($branch['code'] . ' — ' . $branch['name']) ?></option><?php endforeach; ?></select></div>
            <?php endif; ?>
            <div class="bd-field"><label for="bdDeviceFilter">Device type</label><select id="bdDeviceFilter" class="bd-select"><option value="">All devices</option><?php foreach ($initialPayload['device_types'] as $deviceType): ?><option value="<?= Helpers::e($deviceType) ?>"><?= Helpers::e($deviceType) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="bd-filter-chips">
            <div class="bd-chips" role="group" aria-label="Ticket filters"><button type="button" class="bd-chip" data-chip="mine" aria-pressed="false">Mine</button><button type="button" class="bd-chip" data-chip="needsAction" aria-pressed="false">Needs action</button><button type="button" class="bd-chip" data-chip="overdue" aria-pressed="false">Overdue</button><span id="bdFocusedStageSlot"></span></div>
            <button type="button" class="bd-clear-filters" id="bdClearFilters">Clear filters</button>
        </div>
        <div class="bd-display-controls">
            <fieldset class="bd-control-set"><legend>View</legend><div class="bd-view-options"><button type="button" class="bd-chip" data-view-mode="kanban" aria-pressed="false" aria-controls="bdMainView"><i class="bi bi-kanban" aria-hidden="true"></i> Board</button><button type="button" class="bd-chip" data-view-mode="table" aria-pressed="false" aria-controls="bdMainView"><i class="bi bi-table" aria-hidden="true"></i> Table</button><button type="button" class="bd-chip" data-view-mode="list" aria-pressed="false" aria-controls="bdMainView"><i class="bi bi-list-ul" aria-hidden="true"></i> Compact</button></div></fieldset>
            <div class="bd-field bd-field--sort"><label for="bdSortSelect">Order</label><select id="bdSortSelect" class="bd-select"><option value="urgency">Urgency first</option><option value="newest">Recently updated</option><option value="oldest">Longest waiting</option></select></div>
            <div class="bd-field bd-field--page" id="bdPageSizeControl"><label for="bdPageSizeSelect">Table/list rows</label><select id="bdPageSizeSelect" class="bd-select"><?php foreach ([8, 10, 25, 50] as $pageSize): ?><option value="<?= $pageSize ?>"><?= $pageSize ?> per page</option><?php endforeach; ?></select></div>
        </div>
        <div class="bd-monitor-controls">
            <span class="bd-sync-pill" role="status" aria-live="polite"><span class="bd-sync-dot" aria-hidden="true"></span><span id="bdSyncText">Updated just now</span></span>
            <div class="bd-monitor-actions"><button type="button" class="bd-chip" id="bdRefreshBtn"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Refresh now</button><button type="button" class="bd-chip" id="bdPauseBtn" aria-pressed="false"><i class="bi bi-pause-circle" aria-hidden="true"></i> Pause updates</button><button type="button" class="bd-chip" id="bdFullscreenBtn" aria-pressed="false"><i class="bi bi-fullscreen" aria-hidden="true"></i> Fullscreen</button></div>
        </div>
        <p class="bd-help mb-0">Automatic refresh runs every 30 seconds while this tab is visible. View controls apply to this board; set your account defaults in <a href="<?= Helpers::e(Helpers::url('/settings')) ?>">Settings</a>.</p>
    </section>
    <p id="bdBoardStatus" class="bd-board-status" role="status" aria-live="polite"></p>
    <p id="bdResultSummary" class="bd-results-summary" role="status" aria-live="polite"><?= count($activeTickets) ?> active tickets in this scope.</p>
    <nav class="bd-stage-nav" id="bdStageNav" aria-label="Pipeline categories"></nav>
    <div id="bdMainView" aria-label="Active repair tickets"></div>
    <noscript>
        <style>.bd-controls,.bd-header-actions button,#bdResultSummary,#bdMainView { display: none !important; }</style>
        <section class="bd-no-script" aria-labelledby="bdNoScriptTitle"><h2 id="bdNoScriptTitle">Current ticket snapshot</h2><p>Enable JavaScript for live refresh, board filters, and quick actions. You can open tickets below or use <a href="<?= Helpers::e($queueUrl) ?>">your staff queue</a>.</p>
            <?php if (!$activeTickets): ?><p>No active tickets in this scope.</p><?php else: ?><p><?= min(25, count($activeTickets)) ?> of <?= count($activeTickets) ?> active tickets shown.</p><ul><?php foreach (array_slice($activeTickets, 0, 25) as $ticket): ?><li><a href="<?= Helpers::e($ticket['open_url']) ?>"><?= Helpers::e($ticket['ticket_code']) ?></a><span><?= Helpers::e($ticket['device_label']) ?> · <?= Helpers::e($ticket['status']) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
        </section>
    </noscript>
</div>
<div class="bd-backdrop" id="bdBackdrop"></div>
<aside class="bd-drawer" id="bdDrawer" role="dialog" aria-modal="true" aria-labelledby="bdDrawerTitle" aria-hidden="true" inert>
    <div class="bd-drawer-head"><div><h2 class="h6 fw-bold mb-1" id="bdDrawerTitle">Ticket</h2><div class="small" id="bdDrawerSub"></div></div><button type="button" class="bd-icon-btn" id="bdDrawerClose" aria-label="Close ticket details"><i class="bi bi-x-lg" aria-hidden="true"></i></button></div>
    <div class="bd-drawer-body" id="bdDrawerBody"></div><div class="bd-drawer-foot" id="bdDrawerFoot"></div>
</aside>
<div class="bd-palette-wrap" id="bdPaletteWrap" role="dialog" aria-modal="true" aria-label="Find tickets and actions" aria-hidden="true" inert>
    <div class="bd-palette"><div class="bd-palette-head"><label for="bdPaletteInput">Find tickets or jump to a stage</label><button type="button" class="bd-icon-btn" id="bdPaletteClose" aria-label="Close search"><i class="bi bi-x-lg" aria-hidden="true"></i></button></div><input type="search" class="bd-palette-input" id="bdPaletteInput" placeholder="Ticket, customer, stage, or action…" aria-label="Search tickets, stages, and permitted actions" autocomplete="off"><div class="bd-palette-list" id="bdPaletteList"></div><p class="bd-palette-help">Use ↑ and ↓ to choose, Enter to open, or Esc to close.</p></div>
</div>
<script>
window.__RT_BOARD_BOOT__ = <?= json_encode($initialPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
</script>
<script defer src="<?= Helpers::e(Helpers::url('/assets/js/board.js')) ?>"></script>
