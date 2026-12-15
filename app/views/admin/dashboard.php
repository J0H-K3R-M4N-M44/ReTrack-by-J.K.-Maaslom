<?php
use App\Core\Csrf;
use App\Core\Helpers;
use App\Services\DashboardLayout;

$dashboardCatalog = $dashboardCatalog ?? DashboardLayout::catalog();
$dashboardLayout = DashboardLayout::normalize($dashboardLayout ?? null);
$branchId = !empty($activeBranch) ? (int) $activeBranch['id'] : null;
$branchQuery = $branchId !== null ? '?branch_id=' . $branchId : '';
$scopeLabel = !empty($activeBranch) ? (string) $activeBranch['name'] : 'All branches';
$refreshUrl = Helpers::url('/admin' . $branchQuery . ($branchQuery === '' ? '?' : '&') . 'refresh=1');
$totalStatusTickets = array_reduce($charts['status'], static fn($sum, $row) => $sum + (int) $row['cnt'], 0);
$maxStatusCount = max([1, ...array_map(static fn($row) => (int) $row['cnt'], $charts['status'])]);
$sizeLabels = ['compact' => 'Compact', 'wide' => 'Wide', 'full' => 'Full width'];
$jsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
?>
<link rel="stylesheet" href="<?= Helpers::e(Helpers::url('/assets/css/admin-dashboard.css')) ?>">

<div id="adminDashboard" class="rt-dashboard">
    <header class="rt-dashboard__header">
        <div>
            <p class="rt-dashboard__eyebrow">Admin workspace</p>
            <h1>Operations overview</h1>
            <p class="rt-dashboard__intro">Follow your repairs, collected payments, and team workload.</p>
        </div>
        <div class="rt-dashboard__actions no-print">
            <a class="btn btn-outline-secondary" href="<?= Helpers::e($refreshUrl) ?>" aria-label="Refresh dashboard totals">
                <i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Refresh
            </a>
            <button id="dashboardCustomize" class="btn btn-primary" type="button"
                    aria-expanded="false" aria-controls="dashboardCustomizer" hidden>
                <i class="bi bi-sliders2" aria-hidden="true"></i> Customize
            </button>
        </div>
    </header>

    <div class="rt-dashboard__toolbar">
        <div class="rt-dashboard__scope">
            <i class="bi <?= $branchId !== null ? 'bi-building' : 'bi-globe2' ?>" aria-hidden="true"></i>
            <span><?= Helpers::e($scopeLabel) ?></span>
            <?php if ($branchId !== null): ?>
                <span class="rt-dashboard__branch-code"><?= Helpers::e($activeBranch['code']) ?></span>
            <?php endif; ?>
        </div>
        <span class="rt-dashboard__hint">Use the branch menu to change the view.</span>
    </div>

    <section id="dashboardCustomizer" class="rt-layout no-print" aria-labelledby="dashboardLayoutTitle"
             aria-describedby="dashboardLayoutHelp" tabindex="-1" hidden>
        <div class="rt-layout__header">
            <div>
                <h2 id="dashboardLayoutTitle">Make this dashboard yours</h2>
                <p id="dashboardLayoutHelp">Choose your widgets and their sizes. Drag the handles or use the arrow buttons to change the order.</p>
            </div>
            <button id="dashboardLayoutClose" type="button" class="btn btn-outline-secondary rt-layout__close"
                    aria-label="Close dashboard customization">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <form id="dashboardLayoutForm" method="POST" action="<?= Helpers::e(Helpers::url('/settings/preferences')) ?>" autocomplete="off">
            <?= Csrf::field() ?>
            <input id="dashboardLayoutInput" type="hidden" name="dashboard_layout"
                   value="<?= Helpers::e(json_encode($dashboardLayout, $jsonFlags)) ?>">
            <?php if ($branchId !== null): ?>
                <input type="hidden" name="dashboard_branch_id" value="<?= $branchId ?>">
            <?php endif; ?>
            <ol id="dashboardLayoutList" class="rt-layout__list" aria-label="Dashboard widget order">
                <?php foreach ($dashboardLayout as $position => $widget): ?>
                    <?php $id = $widget['id']; $definition = $dashboardCatalog[$id]; ?>
                    <li class="rt-layout__item" data-layout-id="<?= Helpers::e($id) ?>" draggable="true">
                        <button type="button" class="rt-layout__handle" data-layout-handle
                                aria-label="Drag <?= Helpers::e($definition['label']) ?> to reorder"
                                title="Drag to reorder; the arrow buttons also change the order">
                            <i class="bi bi-grip-vertical" aria-hidden="true"></i>
                        </button>
                        <span class="rt-layout__position" data-layout-position aria-hidden="true"><?= $position + 1 ?></span>
                        <div class="rt-layout__identity">
                            <span id="layout-label-<?= Helpers::e($id) ?>" class="rt-layout__name">
                                <i class="bi <?= Helpers::e($definition['icon']) ?>" aria-hidden="true"></i>
                                <?= Helpers::e($definition['label']) ?>
                            </span>
                            <span class="rt-layout__description"><?= Helpers::e($definition['description']) ?></span>
                        </div>
                        <div class="rt-layout__controls">
                            <label class="rt-layout__visibility" for="layout-visible-<?= Helpers::e($id) ?>">
                                <input id="layout-visible-<?= Helpers::e($id) ?>" type="checkbox" class="form-check-input"
                                       data-layout-visible <?= $widget['visible'] ? 'checked' : '' ?>
                                       aria-label="Show <?= Helpers::e($definition['label']) ?>">
                                <span>Show</span>
                            </label>
                            <label class="rt-layout__size" for="layout-size-<?= Helpers::e($id) ?>">
                                <span class="visually-hidden">Size for <?= Helpers::e($definition['label']) ?></span>
                                <select id="layout-size-<?= Helpers::e($id) ?>" class="form-select form-select-sm" data-layout-size>
                                    <?php foreach ($definition['sizes'] as $size): ?>
                                        <option value="<?= Helpers::e($size) ?>" <?= $widget['size'] === $size ? 'selected' : '' ?>>
                                            <?= Helpers::e($sizeLabels[$size]) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <div class="rt-layout__move" role="group" aria-label="Move <?= Helpers::e($definition['label']) ?>">
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-layout-move="up"
                                        aria-label="Move <?= Helpers::e($definition['label']) ?> up" <?= $position === 0 ? 'disabled' : '' ?>>
                                    <i class="bi bi-arrow-up" aria-hidden="true"></i>
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-layout-move="down"
                                        aria-label="Move <?= Helpers::e($definition['label']) ?> down"
                                        <?= $position === count($dashboardLayout) - 1 ? 'disabled' : '' ?>>
                                    <i class="bi bi-arrow-down" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
            <div class="rt-layout__footer">
                <div>
                    <p id="dashboardLayoutStatus" class="rt-layout__status" role="status" aria-live="polite" aria-atomic="true">
                        Save your layout to use it wherever you sign in.
                    </p>
                    <p class="rt-layout__help">Keep at least one widget visible. Reset restores the default layout when you save.</p>
                </div>
                <div class="rt-layout__actions">
                    <button id="dashboardLayoutReset" type="button" class="btn btn-link">Reset to default</button>
                    <button id="dashboardLayoutCancel" type="button" class="btn btn-outline-secondary">Cancel</button>
                    <button id="dashboardLayoutSave" type="submit" class="btn btn-primary">
                        <i class="bi bi-check2" aria-hidden="true"></i> Save layout
                    </button>
                </div>
            </div>
        </form>
    </section>

    <div id="dashboardEmpty" class="rt-dashboard__empty" role="status" hidden>
        <i class="bi bi-grid" aria-hidden="true"></i>
        <h2>Your dashboard is empty</h2>
        <p>Show at least one widget in Customize, then save your layout.</p>
    </div>

    <div id="dashboardWidgets" class="rt-dashboard__grid" aria-label="Dashboard widgets">
        <?php foreach ($dashboardLayout as $widget): ?>
            <?php $id = $widget['id']; $definition = $dashboardCatalog[$id]; ?>
            <article class="rt-widget rt-widget--<?= Helpers::e($definition['kind']) ?>"
                     data-dashboard-widget="<?= Helpers::e($id) ?>" data-size="<?= Helpers::e($widget['size']) ?>"
                     data-kind="<?= Helpers::e($definition['kind']) ?>"
                     aria-labelledby="widget-title-<?= Helpers::e($id) ?>" <?= !$widget['visible'] ? 'hidden' : '' ?>>
                <header class="rt-widget__header">
                    <h2 id="widget-title-<?= Helpers::e($id) ?>"><?= Helpers::e($definition['label']) ?></h2>
                    <?php if ($definition['kind'] === 'metric'): ?>
                        <span class="rt-widget__icon"><i class="bi <?= Helpers::e($definition['icon']) ?>" aria-hidden="true"></i></span>
                    <?php elseif ($id === 'revenue'): ?>
                        <a href="<?= Helpers::e(Helpers::url('/admin/invoices' . $branchQuery)) ?>" class="rt-widget__link">
                            Invoices <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                        </a>
                    <?php elseif ($id === 'status'): ?>
                        <a href="<?= Helpers::e(Helpers::url('/board' . $branchQuery)) ?>" class="rt-widget__link">
                            Open board <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                        </a>
                    <?php elseif ($id === 'branch'): ?>
                        <a href="<?= Helpers::e(Helpers::url('/admin/branches')) ?>" class="rt-widget__link">
                            Branches <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                        </a>
                    <?php elseif ($id === 'technician'): ?>
                        <a href="<?= Helpers::e(Helpers::url('/admin/staff')) ?>" class="rt-widget__link">
                            Staff <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                        </a>
                    <?php endif; ?>
                </header>

                <div class="rt-widget__body">
                    <?php if ($id === 'open_tickets'): ?>
                        <p class="rt-widget__value"><?= number_format((int) $kpi['open_tickets']) ?></p>
                        <p class="rt-widget__note">
                            <a href="<?= Helpers::e(Helpers::url('/admin/quotes' . $branchQuery)) ?>">
                                <?= number_format((int) $kpi['pending_quotes']) ?>
                                quote<?= (int) $kpi['pending_quotes'] === 1 ? '' : 's' ?> awaiting validation
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        </p>
                    <?php elseif ($id === 'repaired_month'): ?>
                        <p class="rt-widget__value"><?= number_format((int) $kpi['repaired_month']) ?></p>
                        <p class="rt-widget__note">Repairs completed this calendar month</p>
                    <?php elseif ($id === 'total_revenue'): ?>
                        <p class="rt-widget__value rt-widget__value--money"><?= Helpers::e(Helpers::formatPeso($kpi['total_revenue'])) ?></p>
                        <p class="rt-widget__note">Collected payments, all time</p>
                    <?php elseif ($id === 'avg_repair_hours'): ?>
                        <p class="rt-widget__value"><?= number_format((float) $kpi['avg_repair_hours'], 1) ?> <span>hrs</span></p>
                        <p class="rt-widget__note">From repair start to completion, all time</p>
                    <?php elseif ($id === 'revenue'): ?>
                        <?php if (empty($charts['revenue'])): ?>
                            <div class="rt-widget__empty">
                                <i class="bi bi-wallet2" aria-hidden="true"></i>
                                <p>No payments recorded</p>
                                <span>Collected payments will appear here.</span>
                            </div>
                        <?php else: ?>
                            <p class="rt-widget__note">Daily collected payments, all time · Philippine pesos</p>
                            <div class="rt-widget__chart" data-chart-wrapper="revenue" hidden>
                                <canvas id="revenueChart" role="img" aria-label="Daily collected payments in Philippine pesos"
                                        aria-describedby="revenueData">
                                    Daily payment totals are listed in the table below.
                                </canvas>
                            </div>
                            <details id="revenueData" class="rt-widget__data" data-chart-details="revenue" open>
                                <summary>View payment data</summary>
                                <div class="rt-widget__data-scroll">
                                    <table class="table table-sm mb-0">
                                        <caption class="visually-hidden">Daily collected payments for <?= Helpers::e($scopeLabel) ?></caption>
                                        <thead><tr><th scope="col">Date</th><th scope="col" class="text-end">Collected</th></tr></thead>
                                        <tbody>
                                            <?php foreach ($charts['revenue'] as $row): ?>
                                                <tr>
                                                    <th scope="row"><?= Helpers::e($row['pay_date']) ?></th>
                                                    <td class="text-end"><?= Helpers::e(Helpers::formatPeso($row['daily_total'])) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        <?php endif; ?>
                    <?php elseif ($id === 'status'): ?>
                        <?php if (empty($charts['status'])): ?>
                            <div class="rt-widget__empty">
                                <i class="bi bi-kanban" aria-hidden="true"></i>
                                <p>No tickets yet</p>
                                <span>Repair stages will appear after the first intake.</span>
                            </div>
                        <?php else: ?>
                            <p class="rt-widget__note"><?= number_format($totalStatusTickets) ?> total tickets, including released devices</p>
                            <ul class="rt-widget__stages" aria-label="Tickets by repair status">
                                <?php foreach ($charts['status'] as $row): ?>
                                    <?php $count = (int) $row['cnt']; $width = round(($count / $maxStatusCount) * 100, 2); ?>
                                    <li class="rt-widget__stage">
                                        <div class="rt-widget__stage-label">
                                            <span><?= Helpers::e($row['status']) ?></span>
                                            <strong><?= number_format($count) ?><span class="visually-hidden"> tickets</span></strong>
                                        </div>
                                        <div class="rt-widget__stage-track" aria-hidden="true">
                                            <span style="width: <?= $width ?>%"></span>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    <?php elseif ($id === 'branch' || $id === 'technician'): ?>
                        <?php
                        $rows = $charts[$id];
                        $isBranch = $id === 'branch';
                        $canvasId = $isBranch ? 'branchChart' : 'techChart';
                        $dataId = $isBranch ? 'branchData' : 'technicianData';
                        ?>
                        <?php if (empty($rows)): ?>
                            <div class="rt-widget__empty">
                                <i class="bi <?= $isBranch ? 'bi-building' : 'bi-people' ?>" aria-hidden="true"></i>
                                <p><?= $isBranch ? 'No branches to show' : 'No technicians to show' ?></p>
                                <span><?= $isBranch ? 'Branch ticket totals will appear here.' : 'Technician assignments will appear here.' ?></span>
                            </div>
                        <?php else: ?>
                            <p class="rt-widget__note"><?= $isBranch ? 'Recorded tickets by branch, all time' : 'Assigned tickets by technician, all time' ?></p>
                            <div class="rt-widget__chart" data-chart-wrapper="<?= Helpers::e($id) ?>" hidden>
                                <canvas id="<?= Helpers::e($canvasId) ?>" role="img"
                                        aria-label="<?= $isBranch ? 'Recorded tickets by branch' : 'Assigned tickets by technician' ?>"
                                        aria-describedby="<?= Helpers::e($dataId) ?>">
                                    Exact ticket counts are listed in the table below.
                                </canvas>
                            </div>
                            <details id="<?= Helpers::e($dataId) ?>" class="rt-widget__data" data-chart-details="<?= Helpers::e($id) ?>" open>
                                <summary>View <?= $isBranch ? 'branch' : 'technician' ?> data</summary>
                                <div class="rt-widget__data-scroll">
                                    <table class="table table-sm mb-0">
                                        <caption class="visually-hidden"><?= $isBranch ? 'Branch ticket counts' : 'Technician assignments' ?> for <?= Helpers::e($scopeLabel) ?></caption>
                                        <thead>
                                            <tr>
                                                <th scope="col"><?= $isBranch ? 'Branch' : 'Technician' ?></th>
                                                <th scope="col" class="text-end"><?= $isBranch ? 'Tickets' : 'Assigned tickets' ?></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($rows as $row): ?>
                                                <tr>
                                                    <th scope="row"><?= Helpers::e($row['label']) ?></th>
                                                    <td class="text-end"><?= number_format((int) $row['cnt']) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="rt-dashboard__maintenance no-print">
        <div>
            <h2>Quote maintenance</h2>
            <p>Send reminders and expire overdue quotes across all branches.</p>
        </div>
        <form method="POST" action="<?= Helpers::e(Helpers::url('/admin/run-expiry-check')) ?>"
              data-confirm-title="Run quote expiry check?"
              data-confirm-text="This checks all branches, sends reminder emails for quotes nearing expiry, and expires overdue quotes."
              data-confirm-btn="Run expiry check" data-loading-text="Checking quotes…">
            <?= Csrf::field() ?>
            <button type="submit" class="btn btn-outline-secondary">
                <i class="bi bi-clock-history" aria-hidden="true"></i> Run expiry check
            </button>
        </form>
    </div>
</div>

<script id="adminDashboardConfig" type="application/json"><?= json_encode([
    'layout' => $dashboardLayout,
    'defaults' => DashboardLayout::defaults(),
    'catalog' => $dashboardCatalog,
    'endpoint' => Helpers::url('/settings/preferences'),
    'csrf' => Csrf::token(),
    'charts' => $charts,
], $jsonFlags) ?></script>
<script src="<?= Helpers::e(Helpers::url('/assets/libs/chart.js@4.4.3/dist/chart.umd.min.js')) ?>"></script>
<script src="<?= Helpers::e(Helpers::url('/assets/js/admin-dashboard.js')) ?>" defer></script>
