<?php
use App\Core\Csrf;
use App\Core\Helpers;
?>
<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>
            <i class="bi bi-box-seam me-2 text-primary"></i>Release Handler Assignment
            <?php if (!empty($activeBranch)): ?>
                <span class="badge bg-primary-subtle text-primary ms-2"><?= Helpers::e($activeBranch['code']) ?></span>
                <a href="<?= Helpers::e(Helpers::url('/admin/releases')) ?>" class="small ms-1 text-decoration-none">(All)</a>
            <?php endif; ?>
        </span>
        <span class="small text-muted"><?= $pagination['total'] ?> ticket(s)</span>
    </div>
    <div class="rt-table-wrap">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th style="width:8%;">Ticket</th>
                    <th style="width:12%;" class="d-none d-lg-table-cell">Branch</th>
                    <th style="width:14%;">Customer</th>
                    <th style="width:15%;" class="d-none d-md-table-cell">Device</th>
                    <th style="width:18%;" class="text-center">Status</th>
                    <th style="width:23%;">Assign Release Handler</th>
                    <th style="width:10%;" class="text-center">Desk</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tickets)): ?>
                    <tr class="rt-empty-row"><td colspan="7" class="text-center text-muted py-4">No tickets awaiting release assignment.</td></tr>
                <?php else: ?>
                    <?php foreach ($tickets as $t): ?>
                        <?php $handlers = $handlersByBranch[(int) $t['branch_id']] ?? []; ?>
                        <tr>
                            <td class="font-monospace fw-bold text-primary"><?= Helpers::e($t['ticket_code']) ?></td>
                            <td class="small text-truncate d-none d-lg-table-cell"><?= Helpers::e($t['branch_name']) ?></td>
                            <td class="text-truncate"><?= Helpers::e($t['customer_name']) ?></td>
                            <td class="small text-truncate d-none d-md-table-cell"><?= Helpers::e($t['brand'] . ' ' . $t['model']) ?></td>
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
                            <td>
                                <form method="POST"
                                      action="<?= Helpers::e(Helpers::url('/admin/releases/' . $t['id'] . '/assign')) ?>"
                                      class="d-flex gap-1"
                                      data-confirm-title="Assign release handler?"
                                      data-confirm-text="Update the authorized release handler for ticket <?= Helpers::e($t['ticket_code']) ?>."
                                      data-confirm-btn="Yes, assign handler"
                                      data-loading-text="Saving assignment…">
                                    <?= Csrf::field() ?>
                                    <select name="release_handler_id" class="form-select form-select-sm" required>
                                        <option value="">Select...</option>
                                        <?php foreach ($handlers as $h): ?>
                                            <option value="<?= (int) $h['id'] ?>" <?= (int) $t['release_handler_id'] === (int) $h['id'] ? 'selected' : '' ?>>
                                                <?= Helpers::e($h['full_name']) ?> (<?= Helpers::e(ucfirst($h['role'])) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary">Save</button>
                                </form>
                            </td>
                            <td class="text-center">
                                <a href="<?= Helpers::e(Helpers::url('/cashier/ticket/' . $t['id'])) ?>" class="btn-rt-open">Open</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../components/TicketPages.php'; ?>
