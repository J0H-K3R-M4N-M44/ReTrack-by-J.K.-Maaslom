<?php use App\Core\Helpers; ?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-tools me-2 text-primary"></i>My Assigned Bench <span class="badge rounded-pill bg-light text-secondary border ms-1"><?= count($tickets) ?></span></span>
        <a href="<?= Helpers::e(Helpers::url('/board')) ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-kanban"></i>Status Board
        </a>
    </div>
    <div class="rt-table-wrap">
        <table class="table table-hover align-middle" data-paginate="10">
            <thead>
                <tr>
                    <th style="width:9%;">Ticket</th>
                    <th style="width:14%;">Customer</th>
                    <th style="width:18%;" class="d-none d-md-table-cell">Device</th>
                    <th style="width:18%;" class="d-none d-lg-table-cell">Reported Issue</th>
                    <th style="width:18%;" class="text-center">Status</th>
                    <th style="width:12%;" class="text-end d-none d-xl-table-cell">Repair Started</th>
                    <th style="width:11%;" class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tickets)): ?>
                    <tr class="rt-empty-row">
                        <td colspan="7" class="text-center text-muted py-5">
                            <i class="bi bi-tools fs-3 d-block mb-2 opacity-50"></i>
                            No tickets currently assigned to you.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tickets as $t): ?>
                        <tr>
                            <td class="font-monospace fw-bold text-primary"><?= Helpers::e($t['ticket_code']) ?></td>
                            <td>
                                <div class="fw-medium text-truncate"><?= Helpers::e($t['customer_name']) ?></div>
                                <div class="d-md-none small text-muted text-truncate"><?= Helpers::e($t['brand'] . ' ' . $t['model']) ?></div>
                            </td>
                            <td class="d-none d-md-table-cell">
                                <div class="text-truncate" title="<?= Helpers::e($t['brand'] . ' ' . $t['model']) ?>"><?= Helpers::e($t['brand'] . ' ' . $t['model']) ?></div>
                                <div class="small text-muted"><?= Helpers::e($t['device_type']) ?></div>
                            </td>
                            <td class="small text-muted text-truncate d-none d-lg-table-cell" title="<?= Helpers::e($t['reported_issue']) ?>"><?= Helpers::e($t['reported_issue']) ?></td>
                            <td class="text-center">
                                <span class="status-badge <?= Helpers::e(Helpers::statusBadgeClass($t['status'])) ?>" title="<?= Helpers::e($t['status']) ?>">
                                    <?= Helpers::e($t['status']) ?>
                                </span>
                            </td>
                            <td class="text-end small d-none d-xl-table-cell"><?= Helpers::e(Helpers::formatDateTime($t['repair_started_at'])) ?></td>
                            <td class="text-center">
                                <a href="<?= Helpers::e(Helpers::url('/technician/ticket/' . $t['id'])) ?>" class="btn-rt-open">Open</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
