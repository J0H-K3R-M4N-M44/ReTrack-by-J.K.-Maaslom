<?php
use App\Core\Helpers;
?>
<style>
@media print {
    .rt-topbar, .rt-tb-backdrop, .rt-tb-drawer, .no-print { display: none !important; }
    body { background: #fff !important; color: #000 !important; }
    .sup-inv-sheet { border: none !important; box-shadow: none !important; max-width: 100% !important; margin: 0 !important; padding: 0 !important; }
}
.sup-inv-sheet {
    max-width: 820px;
    margin: 0 auto;
    background: var(--rt-surface, #fff);
    border: 1px solid var(--rt-border, #e2e8f0);
    border-radius: 12px;
    padding: 28px 32px;
}
</style>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <a href="<?= Helpers::e(Helpers::url('/supplies?tab=invoices')) ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to Supplier Invoices
    </a>
    <button type="button" class="btn btn-sm btn-primary" onclick="window.print()">
        <i class="bi bi-printer me-1"></i>Print Supplier Invoice
    </button>
</div>

<div class="sup-inv-sheet">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
        <div>
            <div class="fw-bold fs-4">RepairTrack</div>
            <div class="small text-muted"><?= Helpers::e($invoice['branch_name']) ?> (<?= Helpers::e($invoice['branch_code']) ?>)</div>
            <div class="small text-muted"><?= Helpers::e($invoice['branch_address']) ?> · <?= Helpers::e($invoice['branch_contact']) ?></div>
        </div>
        <div class="text-end">
            <div class="text-uppercase small fw-semibold text-muted">Supplier Stock-In Invoice</div>
            <div class="font-monospace fs-5 fw-bold text-primary"><?= Helpers::e($invoice['invoice_number']) ?></div>
            <div class="small text-muted">Date: <?= Helpers::e($invoice['invoice_date']) ?></div>
        </div>
    </div>

    <div class="row g-2 small mb-4">
        <div class="col-sm-6">
            <div><strong>Supplier:</strong> <?= Helpers::e($invoice['supplier_name']) ?></div>
            <div><strong>Supplier Ref / DR:</strong> <?= Helpers::e($invoice['supplier_reference'] ?: '—') ?></div>
        </div>
        <div class="col-sm-6 text-sm-end">
            <div><strong>Received By:</strong> <?= Helpers::e($invoice['received_by_name']) ?></div>
            <div><strong>Recorded At:</strong> <?= Helpers::e(Helpers::formatDateTime($invoice['created_at'])) ?></div>
        </div>
        <?php if (!empty($invoice['notes'])): ?>
            <div class="col-12 mt-2"><strong>Notes:</strong> <?= Helpers::e($invoice['notes']) ?></div>
        <?php endif; ?>
    </div>

    <table class="table table-sm align-middle">
        <thead class="table-light">
            <tr>
                <th>SKU</th>
                <th>Part Description</th>
                <th class="text-center">Fulfilled Request</th>
                <th class="text-end">Qty</th>
                <th class="text-end">Unit Cost</th>
                <th class="text-end">Line Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($invoice['items'] as $it): ?>
                <tr>
                    <td class="font-monospace small"><?= Helpers::e($it['sku']) ?></td>
                    <td><?= Helpers::e($it['description']) ?></td>
                    <td class="text-center small">
                        <?php if (!empty($it['supply_request_id'])): ?>
                            Req #<?= (int) $it['supply_request_id'] ?>
                            <?= !empty($it['ticket_code']) ? '(' . Helpers::e($it['ticket_code']) . ')' : '' ?>
                        <?php else: ?>
                            <span class="text-muted">Restock</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end"><?= (int) $it['qty'] ?></td>
                    <td class="text-end"><?= Helpers::e(Helpers::formatPeso($it['unit_cost'])) ?></td>
                    <td class="text-end fw-semibold"><?= Helpers::e(Helpers::formatPeso($it['line_total'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr class="table-light">
                <td colspan="5" class="text-end fw-bold">Total Procurement Cost:</td>
                <td class="text-end fw-bold fs-6"><?= Helpers::e(Helpers::formatPeso($invoice['total_cost'])) ?></td>
            </tr>
        </tfoot>
    </table>
</div>
