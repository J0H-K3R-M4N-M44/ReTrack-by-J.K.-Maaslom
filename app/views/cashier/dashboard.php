<?php
use App\Core\Helpers;

$tabDefs = [
    'intake' => ['label' => 'For Intake', 'icon' => 'bi-inbox'],
    'validation' => ['label' => 'For Validation', 'icon' => 'bi-clipboard-check'],
    'payment' => ['label' => 'For Payment', 'icon' => 'bi-credit-card'],
    'release' => ['label' => 'For Release', 'icon' => 'bi-box-arrow-up-right'],
];
$rows = $search !== '' ? $allTickets : ($tabs[$activeTab] ?? $tabs['intake']);
?>
<!-- Compact Queue Toolbar Card (No bulky header -> fits cleanly without scroll) -->
<div class="card mb-3">
    <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <?php if ($search === ''): ?>
            <ul class="nav rt-tabs mb-0">
                <?php foreach ($tabDefs as $key => $meta): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $activeTab === $key ? 'active' : '' ?>"
                           href="<?= Helpers::e(Helpers::url('/cashier?tab=' . $key)) ?>">
                            <i class="bi <?= $meta['icon'] ?>"></i><?= $meta['label'] ?>
                            <span class="badge rounded-pill bg-light text-secondary border ms-1"><?= count($tabs[$key]) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="d-flex align-items-center gap-2">
                <span class="small text-muted">Showing <strong><?= count($rows) ?></strong> result(s) for <strong>"<?= Helpers::e($search) ?>"</strong></span>
                <a href="<?= Helpers::e(Helpers::url('/cashier')) ?>" class="btn btn-sm btn-outline-secondary">Clear</a>
            </div>
        <?php endif; ?>

        <div class="d-flex align-items-center gap-2 flex-grow-1 justify-content-end">
            <form method="GET" action="<?= Helpers::e(Helpers::url('/cashier')) ?>" class="d-flex gap-2" style="min-width:220px;max-width:340px;flex:1;">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" value="<?= Helpers::e($search) ?>"
                           placeholder="Search code, customer, model...">
                </div>
                <button type="submit" class="btn btn-sm btn-outline-secondary">Search</button>
            </form>
            <a href="<?= Helpers::e(Helpers::url('/cashier/intake')) ?>" class="btn btn-primary btn-sm fw-semibold text-nowrap">
                <i class="bi bi-plus-lg"></i>New Intake
            </a>
        </div>
    </div>
</div>

<!-- Results Table -->
<div class="card">
    <div class="rt-table-wrap">
        <table class="table table-hover align-middle" data-paginate="10">
            <thead>
                <tr>
                    <th style="width:9%;">Ticket</th>
                    <th style="width:17%;">Customer</th>
                    <th style="width:19%;" class="d-none d-md-table-cell">Device</th>
                    <th style="width:12%;" class="d-none d-xl-table-cell">Technician</th>
                    <th style="width:17%;" class="text-center">Status</th>
                    <th style="width:8%;" class="text-center d-none d-lg-table-cell">Payment</th>
                    <th style="width:10%;" class="text-end d-none d-xl-table-cell">Updated</th>
                    <th style="width:8%;" class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr class="rt-empty-row">
                        <td colspan="8" class="text-center text-muted py-5">
                            <i class="bi bi-inbox fs-3 d-block mb-2 opacity-50"></i>
                            No tickets in this queue.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $t): ?>
                        <tr>
                            <td class="font-monospace fw-bold text-primary"><?= Helpers::e($t['ticket_code']) ?></td>
                            <td>
                                <div class="fw-medium text-truncate" title="<?= Helpers::e($t['customer_name']) ?>"><?= Helpers::e($t['customer_name']) ?></div>
                                <div class="small text-muted text-truncate"><?= Helpers::e($t['customer_contact']) ?></div>
                                <div class="d-md-none small text-muted text-truncate"><?= Helpers::e($t['brand'] . ' ' . $t['model']) ?></div>
                            </td>
                            <td class="d-none d-md-table-cell">
                                <div class="text-truncate" title="<?= Helpers::e($t['brand'] . ' ' . $t['model']) ?>"><?= Helpers::e($t['brand'] . ' ' . $t['model']) ?></div>
                                <div class="small text-muted"><?= Helpers::e($t['device_type']) ?></div>
                            </td>
                            <td class="small text-muted text-truncate d-none d-xl-table-cell"><?= Helpers::e($t['technician_name'] ?? 'Unassigned') ?></td>
                            <td class="text-center">
                                <span class="status-badge <?= Helpers::e(Helpers::statusBadgeClass($t['status'])) ?>" title="<?= Helpers::e($t['status']) ?>">
                                    <?= Helpers::e($t['status']) ?>
                                </span>
                                <?php if ($aging = Helpers::agingBadge($t['status'], $t['updated_at'] ?? null)): ?>
                                    <div class="mt-1">
                                        <span class="badge rounded-pill bg-<?= $aging['level'] ?>-subtle text-<?= $aging['level'] ?> border border-<?= $aging['level'] ?>-subtle" title="<?= Helpers::e($aging['title']) ?>">
                                            <i class="bi bi-clock-history me-1"></i><?= Helpers::e($aging['label']) ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center d-none d-lg-table-cell">
                                <?php $ps = $t['payment_status'] ?? 'Unpaid'; ?>
                                <span class="badge rounded-pill <?= $ps === 'Paid' ? 'bg-success-subtle text-success border border-success-subtle' : ($ps === 'Partial' ? 'bg-warning-subtle text-warning border border-warning-subtle' : 'bg-light text-secondary border') ?>">
                                    <?= Helpers::e($ps) ?>
                                </span>
                            </td>
                            <td class="text-end small text-muted d-none d-xl-table-cell"><?= Helpers::e(Helpers::formatDateTime($t['updated_at'])) ?></td>
                            <td class="text-center text-nowrap">
                                <a href="<?= Helpers::e(Helpers::url('/cashier/ticket/' . $t['id'])) ?>" class="btn-rt-open">Open</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
