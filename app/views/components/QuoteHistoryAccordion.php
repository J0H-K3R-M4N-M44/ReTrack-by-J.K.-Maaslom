<?php
/**
 * Collapsible Previous Quote Versions Panel
 * Expects $quoteHistory (array of prior quotes ordered newest first) and optional $quoteHistoryDomId.
 */
use App\Core\Helpers;

if (empty($quoteHistory)) {
    return;
}
$domId = $quoteHistoryDomId ?? ('rtQuoteHist_' . (int) ($quoteHistory[0]['ticket_id'] ?? 0));
?>
<div class="card border shadow-sm mb-3">
    <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
        <button class="btn btn-link btn-sm text-decoration-none fw-semibold p-0 text-start d-flex align-items-center gap-2"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#<?= Helpers::e($domId) ?>"
                aria-expanded="false"
                aria-controls="<?= Helpers::e($domId) ?>">
            <i class="bi bi-clock-history text-primary"></i>
            <span>Previous Quote Versions (<?= count($quoteHistory) ?>)</span>
            <i class="bi bi-chevron-down small text-muted"></i>
        </button>
        <span class="small text-muted">Audit &amp; revision trail</span>
    </div>
    <div id="<?= Helpers::e($domId) ?>" class="collapse">
        <div class="card-body p-3 d-flex flex-column gap-3">
            <?php foreach ($quoteHistory as $hq): ?>
                <div class="border rounded-3 p-2 bg-light">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div class="small fw-semibold">
                            Quote v<?= (int) $hq['version'] ?>
                            <span class="text-muted fw-normal">· <?= Helpers::e(Helpers::formatDateTime($hq['created_at'])) ?></span>
                        </div>
                        <span class="badge bg-secondary"><?= Helpers::e($hq['status']) ?></span>
                    </div>
                    <?php if (!empty($hq['admin_remarks'])): ?>
                        <div class="small text-muted mb-2">
                            <strong>Admin note:</strong> <?= Helpers::e($hq['admin_remarks']) ?>
                        </div>
                    <?php endif; ?>
                    <div class="rt-table-wrap">
                        <table class="table table-sm mb-0 bg-white rounded">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Description</th>
                                    <th class="text-end">Qty</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($hq['items'] as $hi): ?>
                                    <tr>
                                        <td class="small text-muted"><?= Helpers::e($hi['item_type']) ?></td>
                                        <td class="small">
                                            <?= Helpers::e($hi['description']) ?>
                                            <?php if ((int) $hi['is_optional'] === 1): ?>
                                                <span class="badge bg-light text-secondary border ms-1">Optional</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end small"><?= (int) $hi['qty'] ?></td>
                                        <td class="text-end small fw-medium"><?= Helpers::e(Helpers::formatPeso($hi['line_total'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-end small fw-semibold">Subtotal / Approved</td>
                                    <td class="text-end small fw-bold">
                                        <?= Helpers::e(Helpers::formatPeso($hq['subtotal'])) ?>
                                        <?php if ((float) $hq['approved_total'] > 0 && abs((float) $hq['approved_total'] - (float) $hq['subtotal']) > 0.01): ?>
                                            (Approved: <?= Helpers::e(Helpers::formatPeso($hq['approved_total'])) ?>)
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
