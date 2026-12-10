<?php
use App\Core\Csrf;
use App\Core\Helpers;

$role = $currentUser['role'];
$actionLabel = match ($role) {
    'technician' => 'need your action',
    'admin'      => 'awaiting validation',
    'cashier'    => 'waiting on front desk',
    default      => 'need action',
};
?>
<link href="<?= Helpers::e(Helpers::url('/assets/css/board.css')) ?>" rel="stylesheet">

<div class="bd-shell"
     id="rtBoardApp"
     data-csrf="<?= Helpers::e(Csrf::token()) ?>"
     data-api-base="<?= Helpers::e(Helpers::url('/api/board')) ?>">

    <!-- Compact Single-Row Filter Card (Preferences moved to User Menu -> Settings) -->
    <section class="card mb-3" aria-label="Ticket filters">
        <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="bd-chips">
                <span class="bd-summary-text me-2">
                    <span class="bd-summary-count" id="bdNeedActionNum">0</span>
                    <?= Helpers::e($actionLabel) ?>
                    <span id="bdOverdueMeta"></span>
                </span>
                <button type="button" class="bd-chip" data-chip="mine" aria-pressed="false">Mine</button>
                <button type="button" class="bd-chip" data-chip="needsAction" aria-pressed="false">Needs action</button>
                <button type="button" class="bd-chip" data-chip="overdue" aria-pressed="false">Overdue</button>

                <select id="bdDeviceFilter" class="bd-select" aria-label="Filter by device type">
                    <option value="">All devices</option>
                    <?php foreach ($initialPayload['device_types'] as $dt): ?>
                        <option value="<?= Helpers::e($dt) ?>"><?= Helpers::e($dt) ?></option>
                    <?php endforeach; ?>
                </select>

                <span id="bdFocusedStageSlot"></span>
            </div>

            <div class="d-flex align-items-center gap-2">
                <span class="bd-sync-pill d-none d-md-inline-flex" aria-live="polite">
                    <span class="bd-sync-dot"></span>
                    <span id="bdSyncText">Updated just now</span>
                </span>

                <button type="button" class="bd-chip" id="bdCompletedBtn" title="View released/completed tickets">
                    <i class="bi bi-check2-circle"></i>
                    Completed <span class="bd-code" id="bdCompletedCount">0</span>
                </button>
            </div>
        </div>
    </section>

    <!-- Clickable & Arrow-Assisted Pipeline Stage Navigator (Kanban mode) -->
    <nav class="bd-stage-nav" id="bdStageNav" aria-label="Pipeline categories"></nav>

    <!-- Main Interactive View (Kanban / Table / Compact List — configured in User Menu -> Settings) -->
    <div id="bdMainView" aria-live="polite"></div>
</div>

<!-- Backdrop & Slide-Over Ticket Drawer (Bottom Sheet on Mobile) -->
<div class="bd-backdrop" id="bdBackdrop"></div>
<aside class="bd-drawer" id="bdDrawer" role="dialog" aria-modal="true" aria-labelledby="bdDrawerTitle">
    <div class="bd-drawer-head">
        <div>
            <h2 class="h6 fw-bold mb-1" id="bdDrawerTitle">Ticket</h2>
            <div class="small" id="bdDrawerSub"></div>
        </div>
        <button type="button" class="bd-icon-btn" id="bdDrawerClose" aria-label="Close details drawer">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <div class="bd-drawer-body" id="bdDrawerBody"></div>
    <div class="bd-drawer-foot" id="bdDrawerFoot"></div>
</aside>

<!-- Command Palette (Cmd/Ctrl + K) -->
<div class="bd-palette-wrap" id="bdPaletteWrap" role="dialog" aria-modal="true" aria-label="Command palette">
    <div class="bd-palette">
        <input type="text" class="bd-palette-input" id="bdPaletteInput" placeholder="Search tickets, jump to a stage, or run an action…">
        <div class="bd-palette-list" id="bdPaletteList"></div>
    </div>
</div>

<script>
window.__RT_BOARD_BOOT__ = <?= json_encode($initialPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>
<script src="<?= Helpers::e(Helpers::url('/assets/js/board.js')) ?>"></script>
