<?php
use App\Core\Csrf;
use App\Core\Helpers;

$defaultSubtotal = $receipt ? (float) $receipt['total_amount'] : ($quote && $quote['status'] === 'Approved by Customer' ? (float) $quote['approved_total'] : 0.0);
$defaultDiagFee = ($defaultSubtotal <= 0 && (float) $ticket['diagnostic_fee'] > 0) ? (float) $ticket['diagnostic_fee'] : 0.0;
$remainingBalance = $invoice ? max(0, (float) $invoice['total_amount'] - (float) $invoice['amount_paid']) : ($defaultSubtotal + $defaultDiagFee);

// Guided Next-Step Hint for Cashier
$nextStepHint = match (true) {
    empty($ticket['technician_id']) && $ticket['status'] === 'Received' => ['step' => 'Assign a branch technician to start diagnosis.', 'tone' => 'primary'],
    $ticket['status'] === 'Repaired - For Validation' && $receipt && empty($receipt['validated_at']) => ['step' => 'Review & validate the technician receipt below (check for mismatches).', 'tone' => 'warning'],
    in_array($ticket['status'], ['Repaired - For Validation', 'Denied - Ready for Return', 'Unrepairable - Ready for Return', 'Quote Expired', 'Ready for Pickup'], true) && (!$invoice || $invoice['payment_status'] !== 'Paid') => ['step' => 'Record invoice & payment (' . Helpers::formatPeso($remainingBalance) . ' due).', 'tone' => 'primary'],
    in_array($ticket['status'], ['Ready for Pickup', 'Out for Delivery'], true) => ['step' => 'Verify Ticket Code + PIN (or ID) and release device to customer.', 'tone' => 'success'],
    $ticket['status'] === 'Released' => ['step' => 'Ticket complete — device released and E-Receipt sent.', 'tone' => 'success'],
    default => ['step' => 'Currently with technician / customer (' . $ticket['status'] . ').', 'tone' => 'secondary'],
};
?>
<div class="card mb-3">
    <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="<?= Helpers::e(Helpers::url('/cashier')) ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
            <span class="font-monospace fw-bold text-primary"><?= Helpers::e($ticket['ticket_code']) ?></span>
            <span class="fw-semibold"><?= Helpers::e($ticket['customer_name']) ?></span>
            <span class="text-muted small d-none d-md-inline">· <?= Helpers::e($ticket['brand'] . ' ' . $ticket['model']) ?></span>
            <span class="status-badge <?= Helpers::e(Helpers::statusBadgeClass($ticket['status'])) ?>"><?= Helpers::e($ticket['status']) ?></span>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="small fw-medium text-<?= $nextStepHint['tone'] ?>"><i class="bi bi-arrow-right-circle me-1"></i><?= Helpers::e($nextStepHint['step']) ?></span>
            <a href="<?= Helpers::e(Helpers::url('/cashier/slip/' . $ticket['id'])) ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-printer"></i>Slip
            </a>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column: Ticket Info, Tech Assignment, Receipt vs Quote Validation -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Device & Assignment</div>
            <div class="card-body">
                <div class="row g-2 small mb-3">
                    <div class="col-sm-6"><strong>Customer:</strong> <?= Helpers::e($ticket['customer_name']) ?> (<?= Helpers::e($ticket['customer_contact']) ?>)</div>
                    <div class="col-sm-6"><strong>Email:</strong> <?= Helpers::e($ticket['customer_email']) ?></div>
                    <div class="col-sm-6"><strong>Device:</strong> <?= Helpers::e($ticket['brand'] . ' ' . $ticket['model']) ?> (<?= Helpers::e($ticket['device_type']) ?>)</div>
                    <div class="col-sm-6"><strong>Serial/IMEI:</strong> <span class="font-monospace"><?= Helpers::e($ticket['serial_imei']) ?></span></div>
                    <div class="col-sm-6"><strong>Intake Type:</strong> <?= Helpers::e($ticket['intake_type']) ?></div>
                    <div class="col-sm-6"><strong>Repair Started:</strong> <?= Helpers::e(Helpers::formatDateTime($ticket['repair_started_at'])) ?></div>
                    <div class="col-12"><strong>Issue:</strong> <?= Helpers::e($ticket['reported_issue']) ?></div>
                    <?php if (!empty($ticket['intake_photo_path'])): ?>
                        <div class="col-12 mt-2">
                            <img src="<?= Helpers::e(Helpers::url('/' . $ticket['intake_photo_path'])) ?>" alt="Arrival Photo" class="img-thumbnail" style="max-height:160px;">
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Assign Technician -->
                <form method="POST" action="<?= Helpers::e(Helpers::url('/cashier/ticket/' . $ticket['id'] . '/assign-tech')) ?>" class="row g-2 align-items-end border-top pt-3">
                    <?= Csrf::field() ?>
                    <div class="col-sm-8">
                        <label class="form-label small fw-semibold mb-1">Assigned Technician (Same Branch)</label>
                        <select name="technician_id" class="form-select form-select-sm" required>
                            <option value="">-- Select Technician --</option>
                            <?php foreach ($technicians as $tech): ?>
                                <option value="<?= (int) $tech['id'] ?>" <?= (int) $ticket['technician_id'] === (int) $tech['id'] ? 'selected' : '' ?>>
                                    <?= Helpers::e($tech['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <button type="submit" class="btn btn-sm btn-outline-primary w-100">Assign Technician</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Receipt vs Approved Quote Comparison -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-clipboard-check me-2 text-primary"></i>Receipt vs Approved Quote Comparison</span>
                <?php if ($receipt && $comparison['has_mismatch']): ?>
                    <span class="badge bg-danger">Mismatch Detected</span>
                <?php elseif ($receipt): ?>
                    <span class="badge bg-success">Matches Quote</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (!$receipt): ?>
                    <p class="text-muted small mb-0">No technician final receipt submitted yet.</p>
                <?php else: ?>
                    <?php if ($comparison['has_mismatch']): ?>
                        <div class="alert alert-warning py-2 small">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            <strong>Price/Item Mismatch:</strong> Approved quote was <strong><?= Helpers::e(Helpers::formatPeso($comparison['quote_total'])) ?></strong>,
                            but technician receipt is <strong><?= Helpers::e(Helpers::formatPeso($comparison['receipt_total'])) ?></strong>
                            (Difference: <strong><?= Helpers::e(Helpers::formatPeso($comparison['difference'])) ?></strong>). Highlighted rows below show changes.
                        </div>
                    <?php endif; ?>

                    <div class="rt-table-wrap">
                        <table class="table table-sm align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Type</th>
                                    <th>Item Used (Technician Receipt)</th>
                                    <th class="text-end">Qty</th>
                                    <th class="text-end">Unit Price</th>
                                    <th class="text-end d-none d-md-table-cell">Catalog Price</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-center">Check</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($comparison['receipt_items'] as $ri): ?>
                                    <tr class="<?= $ri['match_status'] !== 'matched' ? 'table-warning' : '' ?>">
                                        <td><?= Helpers::e($ri['item_type']) ?></td>
                                        <td>
                                            <div><?= Helpers::e($ri['description']) ?></div>
                                            <?php if (!empty($ri['supply_sku'])): ?>
                                                <div class="small font-monospace text-muted">SKU: <?= Helpers::e($ri['supply_sku']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end"><?= (int) $ri['qty'] ?></td>
                                        <td class="text-end"><?= Helpers::e(Helpers::formatPeso($ri['unit_price'])) ?></td>
                                        <td class="text-end d-none d-md-table-cell small">
                                            <?php if ($ri['catalog_price'] !== null): ?>
                                                <div><?= Helpers::e(Helpers::formatPeso($ri['catalog_price'])) ?></div>
                                                <?php if (abs((float) $ri['catalog_diff']) <= 0.01): ?>
                                                    <span class="badge bg-success-subtle text-success">Matches</span>
                                                <?php elseif ((float) $ri['catalog_diff'] > 0): ?>
                                                    <span class="badge bg-danger-subtle text-danger">+<?= Helpers::e(Helpers::formatPeso($ri['catalog_diff'])) ?></span>
                                                <?php else: ?>
                                                    <span class="badge bg-info-subtle text-info"><?= Helpers::e(Helpers::formatPeso($ri['catalog_diff'])) ?></span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">Custom</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end fw-semibold"><?= Helpers::e(Helpers::formatPeso($ri['line_total'])) ?></td>
                                        <td class="text-center">
                                            <?php if ($ri['match_status'] === 'matched'): ?>
                                                <span class="badge bg-success">OK</span>
                                            <?php elseif ($ri['match_status'] === 'added'): ?>
                                                <span class="badge bg-danger">Added</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">Changed</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="table-light">
                                    <td colspan="5" class="text-end fw-bold">Receipt Total:</td>
                                    <td class="text-end fw-bold"><?= Helpers::e(Helpers::formatPeso($comparison['receipt_total'])) ?></td>
                                    <td class="text-center">
                                        <a href="<?= Helpers::e(Helpers::url('/supplies')) ?>" class="small text-decoration-none" title="Compare against branch supplies catalog">Prices</a>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <?php if (!empty($receipt['notes'])): ?>
                        <div class="small text-muted mb-3"><strong>Technician Notes:</strong> <?= Helpers::e($receipt['notes']) ?></div>
                    <?php endif; ?>

                    <?php if (empty($receipt['validated_at'])): ?>
                        <form method="POST" action="<?= Helpers::e(Helpers::url('/cashier/ticket/' . $ticket['id'] . '/validate-receipt')) ?>">
                            <?= Csrf::field() ?>
                            <button type="submit" class="btn btn-success btn-sm fw-semibold">
                                <i class="bi bi-check2-circle me-1"></i>Validate Technician Receipt
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="small text-success fw-semibold">
                            <i class="bi bi-check-circle-fill me-1"></i>Validated by <?= Helpers::e($receipt['validator_name']) ?> on <?= Helpers::e(Helpers::formatDateTime($receipt['validated_at'])) ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right Column: Invoice & Payment, Delivery Dispatch, Device Release -->
    <div class="col-lg-5">
        <!-- Invoice & Payment -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-receipt me-2 text-primary"></i>Invoice & Payment
            </div>
            <div class="card-body">
                <?php if ($invoice): ?>
                    <div class="bg-light rounded p-3 mb-3 small">
                        <div class="d-flex justify-content-between"><span>Invoice No:</span><strong><?= Helpers::e($invoice['invoice_number']) ?></strong></div>
                        <div class="d-flex justify-content-between"><span>Total Due:</span><strong><?= Helpers::e(Helpers::formatPeso($invoice['total_amount'])) ?></strong></div>
                        <div class="d-flex justify-content-between"><span>Amount Paid:</span><strong class="text-success"><?= Helpers::e(Helpers::formatPeso($invoice['amount_paid'])) ?></strong></div>
                        <div class="d-flex justify-content-between"><span>Status:</span><span class="badge <?= $invoice['payment_status'] === 'Paid' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= Helpers::e($invoice['payment_status']) ?></span></div>
                        <div class="mt-2 pt-2 border-top text-end">
                            <a href="<?= Helpers::e(Helpers::url('/cashier/invoice/' . $ticket['id'] . '/print')) ?>" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-printer me-1"></i>Print Official Receipt
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!$invoice || $invoice['payment_status'] !== 'Paid'): ?>
                    <form method="POST" action="<?= Helpers::e(Helpers::url('/cashier/ticket/' . $ticket['id'] . '/payment')) ?>">
                        <?= Csrf::field() ?>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Repair Subtotal (₱)</label>
                                <input type="number" step="0.01" min="0" name="subtotal" class="form-control form-control-sm" value="<?= Helpers::e(number_format($defaultSubtotal, 2, '.', '')) ?>" <?= $invoice ? 'readonly' : '' ?>>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Diagnostic Fee (₱)</label>
                                <input type="number" step="0.01" min="0" name="diagnostic_fee" class="form-control form-control-sm" value="<?= Helpers::e(number_format($defaultDiagFee, 2, '.', '')) ?>" <?= $invoice ? 'readonly' : '' ?>>
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Payment Method</label>
                                <select name="payment_method" class="form-select form-select-sm">
                                    <option value="Cash">Cash</option>
                                    <option value="GCash">GCash</option>
                                    <option value="Maya">Maya</option>
                                    <option value="Bank Transfer">Bank Transfer</option>
                                    <option value="Card">Card</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Amount Paid (₱)</label>
                                <input type="number" step="0.01" min="0" name="amount" class="form-control form-control-sm" required value="<?= Helpers::e(number_format($remainingBalance, 2, '.', '')) ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Reference No. (Optional)</label>
                            <input type="text" name="reference_no" class="form-control form-control-sm" placeholder="GCash / Bank ref or receipt no.">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">Record Invoice & Payment</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Delivery Dispatch (when customer chooses Delivery or cashier ships out) -->
        <?php if ($ticket['status'] !== 'Released'): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-truck me-2 text-primary"></i>Courier Delivery Dispatch
                </div>
                <div class="card-body">
                    <div class="small text-muted mb-2">
                        Customer preference: <strong><?= Helpers::e($ticket['release_method'] ?? 'Not yet selected') ?></strong>
                    </div>
                    <form method="POST" action="<?= Helpers::e(Helpers::url('/cashier/ticket/' . $ticket['id'] . '/dispatch')) ?>">
                        <?= Csrf::field() ?>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <input type="text" name="delivery_courier" class="form-control form-control-sm" required placeholder="Courier (e.g. LBC)" value="<?= Helpers::e($ticket['delivery_courier']) ?>">
                            </div>
                            <div class="col-6">
                                <input type="text" name="delivery_tracking_no" class="form-control form-control-sm" required placeholder="Tracking No." value="<?= Helpers::e($ticket['delivery_tracking_no']) ?>">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-outline-info btn-sm w-100 fw-semibold">Mark Out for Delivery</button>
                    </form>
                </div>
            </div>

            <!-- Final Device Release -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-box-arrow-up-right me-2 text-success"></i>Release Device
                </div>
                <div class="card-body">
                    <div class="small text-muted mb-2">
                        Assigned Release Handler: <strong><?= Helpers::e($ticket['release_handler_name'] ?? 'Any Branch Cashier / Admin') ?></strong>
                    </div>
                    <form method="POST"
                          action="<?= Helpers::e(Helpers::url('/cashier/ticket/' . $ticket['id'] . '/release')) ?>"
                          data-confirm-title="Release device <?= Helpers::e($ticket['ticket_code']) ?>?"
                          data-confirm-text="This marks the ticket Released and sends the final E-Receipt to the customer."
                          data-confirm-btn="Yes, release device"
                          data-loading-text="Releasing device…">
                        <?= Csrf::field() ?>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Verify Ticket Code</label>
                                <input type="text" name="verify_code" class="form-control form-control-sm text-uppercase font-monospace" placeholder="<?= Helpers::e($ticket['ticket_code']) ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Verify Portal PIN</label>
                                <input type="text" name="verify_pin" class="form-control form-control-sm font-monospace" maxlength="4" placeholder="4-digit PIN">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">OR Government ID Verification Note</label>
                            <input type="text" name="id_note" class="form-control form-control-sm" placeholder="e.g. Verified Driver's License #...">
                        </div>
                        <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold">
                            <i class="bi bi-check-circle me-1"></i>Confirm Release & Send E-Receipt
                        </button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-success">
                <strong>Released</strong> on <?= Helpers::e(Helpers::formatDateTime($ticket['released_at'])) ?><br>
                <span class="small"><?= Helpers::e($ticket['release_verification_note']) ?></span>
            </div>
        <?php endif; ?>
    </div>
</div>
