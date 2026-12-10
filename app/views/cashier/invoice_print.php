<?php
use App\Core\Helpers;

$lineItems = [];
if ($receipt && !empty($receipt['items'])) {
    $lineItems = $receipt['items'];
} elseif ($quote && !empty($quote['items'])) {
    foreach ($quote['items'] as $qi) {
        if ((int) $qi['customer_accepted'] === 1) {
            $lineItems[] = $qi;
        }
    }
}
?>
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <a href="<?= Helpers::e(Helpers::url('/cashier/ticket/' . $ticket['id'])) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back to Ticket
    </a>
    <button onclick="window.print()" class="btn btn-primary btn-sm fw-semibold">
        <i class="bi bi-printer me-1"></i>Print Official A4 Receipt
    </button>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
                    <div>
                        <h4 class="fw-bold mb-1">RepairTrack — Official Receipt / Invoice</h4>
                        <div class="small text-muted">
                            <?= Helpers::e($ticket['branch_name']) ?> (<?= Helpers::e($ticket['branch_code']) ?>)<br>
                            <?= Helpers::e($ticket['branch_address']) ?> · <?= Helpers::e($ticket['branch_contact']) ?>
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="small text-muted">Invoice No.</div>
                        <div class="fs-5 fw-bold font-monospace text-primary"><?= Helpers::e($invoice['invoice_number']) ?></div>
                        <div class="small text-muted"><?= Helpers::e(Helpers::formatDateTime($invoice['created_at'])) ?></div>
                    </div>
                </div>

                <div class="row g-3 small mb-3">
                    <div class="col-sm-6">
                        <div class="text-muted text-uppercase fw-semibold" style="font-size:0.7rem;">Billed To</div>
                        <div class="fw-semibold"><?= Helpers::e($ticket['customer_name']) ?></div>
                        <div><?= Helpers::e($ticket['customer_contact']) ?> · <?= Helpers::e($ticket['customer_email']) ?></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted text-uppercase fw-semibold" style="font-size:0.7rem;">Device &amp; Ticket</div>
                        <div class="fw-semibold">Ticket <span class="font-monospace"><?= Helpers::e($ticket['ticket_code']) ?></span> · <?= Helpers::e($ticket['brand'] . ' ' . $ticket['model']) ?></div>
                        <div>Serial / IMEI: <span class="font-monospace"><?= Helpers::e($ticket['serial_imei']) ?></span></div>
                    </div>
                </div>

                <div class="rt-table-wrap border rounded-3 mb-3">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th style="width:16%;">Type</th>
                                <th style="width:46%;">Description</th>
                                <th style="width:10%;" class="text-end">Qty</th>
                                <th style="width:14%;" class="text-end">Unit Price</th>
                                <th style="width:14%;" class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($lineItems)): ?>
                                <tr>
                                    <td>Service</td>
                                    <td>Diagnostic / Repair Service</td>
                                    <td class="text-end">1</td>
                                    <td class="text-end"><?= Helpers::e(Helpers::formatPeso($invoice['total_amount'])) ?></td>
                                    <td class="text-end fw-semibold"><?= Helpers::e(Helpers::formatPeso($invoice['total_amount'])) ?></td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($lineItems as $item): ?>
                                    <tr>
                                        <td class="small text-muted"><?= Helpers::e($item['item_type']) ?></td>
                                        <td><?= Helpers::e($item['description']) ?></td>
                                        <td class="text-end"><?= (int) $item['qty'] ?></td>
                                        <td class="text-end"><?= Helpers::e(Helpers::formatPeso($item['unit_price'])) ?></td>
                                        <td class="text-end fw-semibold"><?= Helpers::e(Helpers::formatPeso($item['line_total'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <tfoot>
                            <?php if ((float) $invoice['diagnostic_fee'] > 0): ?>
                                <tr>
                                    <td colspan="4" class="text-end small text-muted">Diagnostic Fee</td>
                                    <td class="text-end small"><?= Helpers::e(Helpers::formatPeso($invoice['diagnostic_fee'])) ?></td>
                                </tr>
                            <?php endif; ?>
                            <tr class="table-light">
                                <td colspan="4" class="text-end fw-bold">Total Amount</td>
                                <td class="text-end fw-bold fs-6"><?= Helpers::e(Helpers::formatPeso($invoice['total_amount'])) ?></td>
                            </tr>
                            <tr>
                                <td colspan="4" class="text-end fw-semibold text-success">Amount Paid (<?= Helpers::e($invoice['payment_status']) ?>)</td>
                                <td class="text-end fw-semibold text-success"><?= Helpers::e(Helpers::formatPeso($invoice['amount_paid'])) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <?php if (!empty($invoice['payments'])): ?>
                    <div class="mb-3">
                        <div class="small fw-semibold text-muted text-uppercase mb-1" style="font-size:0.7rem;">Payment Records</div>
                        <?php foreach ($invoice['payments'] as $p): ?>
                            <div class="d-flex justify-content-between small border-bottom py-1">
                                <span><?= Helpers::e($p['payment_method']) ?><?= !empty($p['reference_no']) ? ' · Ref: ' . Helpers::e($p['reference_no']) : '' ?></span>
                                <span><?= Helpers::e(Helpers::formatPeso($p['amount'])) ?> · <?= Helpers::e(Helpers::formatDateTime($p['paid_at'])) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="small text-muted border-top pt-2 d-flex justify-content-between flex-wrap gap-2">
                    <span>Release Method: <strong><?= Helpers::e($ticket['release_method'] ?? 'Pickup') ?></strong></span>
                    <span>Status: <strong><?= Helpers::e($ticket['status']) ?></strong></span>
                </div>
            </div>
        </div>
    </div>
</div>
