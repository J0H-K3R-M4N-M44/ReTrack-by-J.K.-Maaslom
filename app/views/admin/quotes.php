<?php
use App\Core\Csrf;
use App\Core\Helpers;
?>

<?php if (!empty($activeBranch)): ?>
    <div class="alert alert-light border py-2 px-3 mb-3 d-flex justify-content-between align-items-center small">
        <span><i class="bi bi-funnel me-1 text-primary"></i>Filtered to branch: <strong><?= Helpers::e($activeBranch['name'] . ' (' . $activeBranch['code'] . ')') ?></strong></span>
        <a href="<?= Helpers::e(Helpers::url('/admin/quotes')) ?>" class="btn btn-sm btn-outline-secondary py-0 px-2">Show All Branches</a>
    </div>
<?php endif; ?>

<?php if (empty($quotes)): ?>
    <div class="card border-0 shadow-sm p-5 text-center text-muted">
        <i class="bi bi-check-circle fs-1 text-success mb-2"></i>
        <div>All caught up! No quotes pending admin validation.</div>
    </div>
<?php else: ?>
    <?php foreach ($quotes as $q): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <span class="font-monospace fw-bold text-primary fs-5"><?= Helpers::e($q['ticket_code']) ?></span>
                    <span class="ms-2 fw-semibold"><?= Helpers::e($q['brand'] . ' ' . $q['model']) ?></span>
                    <span class="text-muted small ms-2">· <?= Helpers::e($q['branch_name']) ?> · Tech: <?= Helpers::e($q['technician_name']) ?></span>
                </div>
                <span class="badge bg-warning text-dark">Quote v<?= (int) $q['version'] ?> · Pending Validation</span>
            </div>
            <div class="card-body">
                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle">
                        <thead class="table-light">
                            <tr><th>Type</th><th>Description</th><th>Flag</th><th class="text-end">Qty</th><th class="text-end">Unit Price</th><th class="text-end">Total</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($q['items'] as $item): ?>
                                <tr>
                                    <td><?= Helpers::e($item['item_type']) ?></td>
                                    <td><?= Helpers::e($item['description']) ?></td>
                                    <td><?= (int) $item['is_optional'] === 1 ? '<span class="badge bg-info text-dark">Optional</span>' : '<span class="badge bg-light text-dark border">Required</span>' ?></td>
                                    <td class="text-end"><?= (int) $item['qty'] ?></td>
                                    <td class="text-end"><?= Helpers::e(Helpers::formatPeso($item['unit_price'])) ?></td>
                                    <td class="text-end fw-semibold"><?= Helpers::e(Helpers::formatPeso($item['line_total'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-light">
                                <td colspan="5" class="text-end fw-bold">Quote Subtotal (Diag. Fee if denied: <?= Helpers::e(Helpers::formatPeso($q['diagnostic_fee'])) ?>):</td>
                                <td class="text-end fw-bold text-primary fs-5"><?= Helpers::e(Helpers::formatPeso($q['subtotal'])) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <form method="POST" action="<?= Helpers::e(Helpers::url('/admin/quotes/' . $q['id'] . '/approve')) ?>" class="d-flex gap-2">
                            <?= Csrf::field() ?>
                            <input type="text" name="admin_remarks" class="form-control form-control-sm" placeholder="Optional approval note...">
                            <button type="submit" class="btn btn-success btn-sm text-nowrap fw-semibold">
                                <i class="bi bi-check-lg me-1"></i>Approve & Notify Customer
                            </button>
                        </form>
                    </div>
                    <div class="col-md-6">
                        <form method="POST" action="<?= Helpers::e(Helpers::url('/admin/quotes/' . $q['id'] . '/return')) ?>" class="d-flex gap-2">
                            <?= Csrf::field() ?>
                            <input type="text" name="admin_remarks" class="form-control form-control-sm" required placeholder="Revision remarks for technician...">
                            <button type="submit" class="btn btn-outline-danger btn-sm text-nowrap fw-semibold">
                                <i class="bi bi-arrow-return-left me-1"></i>Return for Revision
                            </button>
                        </form>
                    </div>
                </div>
                <?php if (!empty($q['previous_versions'])): ?>
                    <div class="mt-3">
                        <?php
                        $quoteHistory = $q['previous_versions'];
                        $quoteHistoryDomId = 'rtAdminQuoteHist_' . (int) $q['ticket_id'] . '_' . (int) $q['id'];
                        require dirname(__DIR__) . '/components/QuoteHistoryAccordion.php';
                        ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
