<?php
use App\Core\Csrf;
use App\Core\Helpers;
use App\Services\StaffWorkflow;

$lastMsgId = !empty($messages) ? (int) end($messages)['id'] : 0;
$staffWorkflow = StaffWorkflow::technician($ticket, $quote, $currentUser);
$canCreateQuote = $staffWorkflow['can_quote'];
$canStartRepair = $staffWorkflow['can_start'];
$inRepairStage = $staffWorkflow['in_repair'];
$workflowMode = 'technician';
$staffSections = ['#staffActions' => 'Bench actions', '#staffDetails' => 'Device details', '#staffQuote' => 'Quote', '#staffReceipt' => 'Final receipt', '#staffProgress' => 'Progress notes', '#staffHistory' => 'History', '#staffMessages' => 'Messages'];
$staffFacts = [
    ['label' => 'Assigned technician', 'value' => $ticket['technician_name'] ?? 'Unassigned', 'hint' => $ticket['branch_name'] ?? 'Ticket branch'],
    ['label' => 'Quote', 'value' => $quote ? Helpers::formatPeso($quote['status'] === 'Approved by Customer' ? $quote['approved_total'] : $quote['subtotal']) : 'Not submitted', 'hint' => $quote ? 'v' . (int) $quote['version'] . ' · ' . $quote['status'] : 'Prepare after diagnosis'],
    ['label' => 'Repair started', 'value' => Helpers::formatDateTime($ticket['repair_started_at']), 'hint' => $ticket['status'] === 'Waiting for Parts' ? 'Paused for parts' : 'Recorded when repair begins'],
    ['label' => 'Final receipt', 'value' => $receipt ? Helpers::formatPeso($receipt['total_amount']) : 'Not submitted', 'hint' => $receipt ? (empty($receipt['validated_at']) ? 'Awaiting cashier validation' : 'Validated by cashier') : 'Actual items used and quality checks'],
];
$inStockSupplyIds = array_map(static fn(array $s): int => (int) $s['id'], $branchSupplies ?? []);
?>
<link rel="stylesheet" href="<?= Helpers::e(Helpers::url('/assets/css/staff-workflows.css')) ?>">
<div class="rt-staff" data-staff-workspace="technician-ticket">
<?php require __DIR__ . '/../components/StaffWorkflow.php'; ?>
<div class="row g-4">
    <!-- Left Column: Workflow Controls, Quote Builder, Repair & Receipt -->
    <div class="col-lg-7">
        <!-- Device Summary & Quick Stage Actions -->
        <div class="card border-0 shadow-sm mb-4" id="staffActions" tabindex="-1">
            <div class="card-header bg-white fw-semibold">Device & Workflow Actions</div>
            <div class="card-body">
                <details class="rt-staff-disclosure mb-3" id="staffDetails" tabindex="-1">
                    <summary>Device details and reported issue</summary>
                <div class="row g-2 small mb-3 pt-3">
                    <div class="col-sm-6"><strong>Device:</strong> <?= Helpers::e($ticket['brand'] . ' ' . $ticket['model']) ?> (<?= Helpers::e($ticket['device_type']) ?>)</div>
                    <div class="col-sm-6"><strong>Serial / IMEI:</strong> <span class="font-monospace"><?= Helpers::e($ticket['serial_imei']) ?></span></div>
                    <div class="col-sm-6"><strong>Accessories:</strong> <?= Helpers::e($ticket['accessories']) ?></div>
                    <div class="col-sm-6"><strong>Repair Started At:</strong> <span class="fw-semibold text-primary"><?= Helpers::e(Helpers::formatDateTime($ticket['repair_started_at'])) ?></span></div>
                    <div class="col-12"><strong>Reported Issue:</strong> <?= Helpers::e($ticket['reported_issue']) ?></div>
                </div>

                </details>
                <!-- Phase 2: Start Diagnosis -->
                <?php if ($staffWorkflow['can_diagnose']): ?>
                    <form method="POST" action="<?= Helpers::e(Helpers::url('/technician/ticket/' . $ticket['id'] . '/diagnose')) ?>" class="d-inline">
                        <?= Csrf::field() ?>
                        <button type="submit" class="btn btn-info text-dark fw-semibold">
                            <i class="bi bi-search me-1"></i>Start Diagnosis
                        </button>
                    </form>
                <?php endif; ?>

                <!-- Phase 4: Start Repair (after customer approved quote) -->
                <?php if ($canStartRepair): ?>
                    <div class="alert alert-success py-2 small mb-2">
                        <i class="bi bi-check-circle-fill me-1"></i>
                        Customer approved Quote v<?= (int) $quote['version'] ?> for <strong><?= Helpers::e(Helpers::formatPeso($quote['approved_total'])) ?></strong>!
                    </div>
                    <form method="POST" action="<?= Helpers::e(Helpers::url('/technician/ticket/' . $ticket['id'] . '/start-repair')) ?>" class="d-inline">
                        <?= Csrf::field() ?>
                        <button type="submit" class="btn btn-primary fw-semibold">
                            <i class="bi bi-play-fill me-1"></i>Start Repair (Record Start Timestamp)
                        </button>
                    </form>
                <?php endif; ?>

                <!-- Toggle Waiting for Parts <-> In Repair + Request Missing Part -->
                <?php if ($staffWorkflow['can_work'] && $inRepairStage): ?>
                    <form method="POST" action="<?= Helpers::e(Helpers::url('/technician/ticket/' . $ticket['id'] . '/toggle-parts')) ?>" class="row g-2 align-items-center mt-2">
                        <?= Csrf::field() ?>
                        <div class="col-sm-7">
                            <label for="staffPartsRemark" class="form-label">Parts status note <span class="text-muted">(optional)</span></label>
                            <input id="staffPartsRemark" type="text" name="remarks" class="form-control form-control-sm" placeholder="Optional note (e.g. Ordered OLED screen)...">
                        </div>
                        <div class="col-sm-5">
                            <button type="submit" class="btn btn-sm <?= $ticket['status'] === 'In Repair' ? 'btn-warning text-dark' : 'btn-primary' ?> w-100 fw-semibold">
                                <?= $ticket['status'] === 'In Repair' ? 'Switch to Waiting for Parts' : 'Resume In Repair' ?>
                            </button>
                        </div>
                    </form>
                <?php endif; ?>

                <?php if (!$staffWorkflow['can_diagnose'] && !$canStartRepair && !($staffWorkflow['can_work'] && $inRepairStage)): ?>
                    <p class="rt-staff-notice mb-3"><?= Helpers::e($staffWorkflow['description']) ?></p>
                <?php endif; ?>
                <!-- Supplies Integration Bar: Compatible Stock Summary + Request Missing Part -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-top pt-3 mt-3">
                    <div class="small text-muted">
                        <i class="bi bi-box2-seam me-1"></i>
                        Compatible stock for <strong><?= Helpers::e($ticket['brand'] . ' ' . $ticket['model']) ?></strong>:
                        <strong class="text-success"><?= count($branchSupplies ?? []) ?></strong> in stock
                        <?php if (!empty($outOfStockSupplies)): ?>
                            · <strong class="text-danger"><?= count($outOfStockSupplies) ?> out of stock</strong>
                        <?php endif; ?>
                        <?php if (!empty($ticketAllocations)): ?>
                            · <span class="text-primary fw-semibold"><?= count($ticketAllocations) ?> linked</span>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="<?= Helpers::e(Helpers::url('/supplies')) ?>" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-boxes me-1"></i>Browse Stock
                        </a>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="openTicketPartRequest()">
                            <i class="bi bi-cart-plus me-1"></i>Request Missing Part
                        </button>
                    </div>
                </div>

                <?php if (!empty($outOfStockSupplies)): ?>
                    <details class="rt-staff-disclosure mt-3 small">
                        <summary>Unavailable compatible stock (<?= count($outOfStockSupplies) ?>)</summary>
                        <div class="fw-semibold text-danger mt-3 mb-1">
                            <i class="bi bi-exclamation-triangle me-1"></i>Out of Stock for This Model — Notify Admin:
                        </div>
                        <div class="d-flex flex-column gap-1">
                            <?php foreach ($outOfStockSupplies as $oos): ?>
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <span>
                                        <span class="font-monospace text-muted"><?= Helpers::e($oos['sku']) ?></span>
                                        <strong><?= Helpers::e($oos['name']) ?></strong>
                                        <span class="badge bg-danger ms-1">0 avail</span>
                                    </span>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger py-0 px-2"
                                            onclick='openBulkRestockForPart(<?= json_encode($oos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                        <i class="bi bi-truck me-1"></i>Request Bulk Restock
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php endif; ?>

                <?php if (!empty($ticketRequests)): ?>
                    <details class="rt-staff-disclosure mt-3 small">
                        <summary>Part requests for this ticket (<?= count($ticketRequests) ?>)</summary>
                        <?php foreach ($ticketRequests as $tr): ?>
                            <div class="d-flex justify-content-between align-items-center py-1">
                                <span><?= Helpers::e($tr['part_name']) ?> (×<?= (int) $tr['qty'] ?>)</span>
                                <span class="badge bg-light text-dark border"><?= Helpers::e($tr['status']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </details>
                <?php endif; ?>
            </div>
        </div>

        <section id="staffQuote" aria-label="Repair quote" tabindex="-1">
        <!-- Admin Remarks if Returned for Revision -->
        <?php if ($quote && $quote['status'] === 'Returned for Revision'): ?>
            <div class="alert alert-warning">
                <strong><i class="bi bi-arrow-return-left me-1"></i>Quote Returned by Admin for Revision:</strong><br>
                <?= Helpers::e($quote['admin_remarks']) ?>
            </div>
        <?php endif; ?>

        <!-- Phase 2: Create / Revise Quote -->
        <?php if ($canCreateQuote): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-file-earmark-plus me-2 text-primary"></i>Create / Submit Repair Quote
                </div>
                <div class="card-body">
                    <p class="rt-staff-help">Add the work needed to repair this device. The customer can accept or decline optional items after administrator validation.</p>
                    <form method="POST" action="<?= Helpers::e(Helpers::url('/technician/ticket/' . $ticket['id'] . '/quote')) ?>" id="quoteBuilderForm">
                        <?= Csrf::field() ?>
                        <div id="quoteRows">
                            <div class="row g-2 mb-2 quote-row align-items-start">
                                <div class="col-md-2">
                                    <label class="rt-staff-field-label" for="qType0">Item type</label><select id="qType0" name="item_type[]" class="form-select form-select-sm q-type">
                                        <option value="Part">Part</option>
                                        <option value="Service">Service</option>
                                        <option value="Labor">Labor</option>
                                        <option value="Upgrade">Upgrade</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="rt-staff-field-label" for="qSupply0">Stock reference</label><select id="qSupply0" name="supply_id[]" class="form-select form-select-sm mb-1 q-supply-pick" aria-label="Pick compatible branch stock">
                                        <option value="other">Other (Custom / Part Not Listed)</option>
                                        <?php if (!empty($branchSupplies)): ?>
                                            <optgroup label="Compatible In-Stock Parts">
                                                <?php foreach ($branchSupplies as $bs): ?>
                                                    <option value="<?= (int) $bs['id'] ?>"
                                                            data-name="<?= Helpers::e($bs['name']) ?>"
                                                            data-price="<?= Helpers::e(number_format((float) $bs['selling_price'], 2, '.', '')) ?>">
                                                        <?= Helpers::e($bs['sku'] . ' · ' . $bs['name'] . ' (' . (int) $bs['available_qty'] . ' avail · ' . Helpers::formatPeso($bs['selling_price']) . ')') ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        <?php endif; ?>
                                        <?php if (!empty($outOfStockSupplies)): ?>
                                            <optgroup label="Out of Stock (Click to Request Bulk Restock)">
                                                <?php foreach ($outOfStockSupplies as $oos): ?>
                                                    <option value="oos:<?= (int) $oos['id'] ?>">
                                                        [OUT OF STOCK] <?= Helpers::e($oos['sku'] . ' · ' . $oos['name']) ?> — Notify Admin
                                                    </option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        <?php endif; ?>
                                    </select>
                                    <label class="rt-staff-field-label" for="qDesc0">Description</label><input id="qDesc0" type="text" name="description[]" class="form-control form-control-sm q-desc" required placeholder="Item description (or specify custom part)">
                                    <div class="small mt-1 q-other-hint">
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none q-req-missing" style="font-size:0.75rem;">
                                            <i class="bi bi-cart-plus me-1"></i>Not in stock? Request Admin to order
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-1">
                                    <label class="rt-staff-field-label" for="qQty0">Quantity</label><input id="qQty0" type="number" name="qty[]" class="form-control form-control-sm q-qty" min="1" value="1" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="rt-staff-field-label" for="qPrice0">Unit price (₱)</label><input id="qPrice0" type="number" step="0.01" min="0" name="unit_price[]" class="form-control form-control-sm q-price" value="0.00" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="rt-staff-field-label" for="qOptional0">Customer choice</label><select id="qOptional0" name="is_optional[]" class="form-select form-select-sm">
                                        <option value="0">Required</option>
                                        <option value="1">Optional</option>
                                    </select>
                                </div>
                                <div class="col-md-1 text-end">
                                    <button type="button" class="btn btn-sm btn-outline-danger remove-row" aria-label="Remove quote line">&times;</button>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center my-3">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="addQuoteRow">
                                <i class="bi bi-plus-lg me-1"></i>Add Line Item
                            </button>
                            <div class="fw-bold">Total including optional items: <span id="quoteBuilderTotal" class="text-primary">₱0.00</span></div>
                        </div>

                        <div class="row g-2 align-items-end">
                            <div class="col-sm-5">
                                <label for="staffQuoteDiagnostic" class="form-label small fw-semibold">Diagnostic fee if denied (₱)</label>
                                <input id="staffQuoteDiagnostic" type="number" step="0.01" min="0" name="diagnostic_fee" class="form-control form-control-sm" value="300.00">
                            </div>
                            <div class="col-sm-7 text-end">
                                <button type="submit" class="btn btn-primary fw-semibold">Submit Quote for Admin Validation</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <?php elseif ($quote): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Latest Quote (v<?= (int) $quote['version'] ?>)</span>
                    <span class="badge bg-secondary"><?= Helpers::e($quote['status']) ?></span>
                </div>
                <div class="card-body p-0 rt-table-wrap">
                    <table class="table table-sm mb-0 rt-staff-quote-table">
                        <caption class="visually-hidden">Latest repair quote items and customer selections</caption>
                        <thead class="table-light">
                            <tr><th>Type</th><th>Description</th><th class="text-end">Qty</th><th class="text-end">Total</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($quote['items'] as $qi): ?>
                                <tr class="<?= (int) $qi['customer_accepted'] === 0 && $quote['status'] === 'Approved by Customer' ? 'text-decoration-line-through text-muted' : '' ?>">
                                    <td><?= Helpers::e($qi['item_type']) ?></td>
                                    <td><?= Helpers::e($qi['description']) ?> <?= (int) $qi['is_optional'] === 1 ? '<span class="badge bg-info text-dark">Optional</span>' : '' ?></td>
                                    <td class="text-end"><?= (int) $qi['qty'] ?></td>
                                    <td class="text-end"><?= Helpers::e(Helpers::formatPeso($qi['line_total'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-light">
                                <td colspan="3" class="text-end fw-bold"><?= $quote['status'] === 'Approved by Customer' ? 'Accepted total:' : 'Quoted subtotal:' ?></td>
                                <td class="text-end fw-bold"><?= Helpers::e(Helpers::formatPeso($quote['status'] === 'Approved by Customer' ? $quote['approved_total'] : $quote['subtotal'])) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <div class="card mb-4"><div class="card-header">Repair quote</div><div class="card-body"><p class="rt-staff-help mb-0">No quote submitted yet. The assigned technician prepares it after diagnosis.</p></div></div>
        <?php endif; ?>
        </section>

        <?php
        $quoteHistoryDomId = 'rtTechQuoteHist_' . (int) $ticket['id'];
        require dirname(__DIR__) . '/components/QuoteHistoryAccordion.php';
        ?>

        <section id="staffReceipt" aria-label="Final repair receipt" tabindex="-1">
        <!-- Phase 4: Finish Repair (Submit Final Receipt) OR Mark Unrepairable -->
        <?php if ($staffWorkflow['can_unrepairable']): ?>
            <?php if ($staffWorkflow['can_finish']): ?>
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white fw-semibold text-success">
                        <i class="bi bi-check2-all me-2"></i>Finish Repair & Submit Final Receipt (Actual Items Used)
                    </div>
                    <div class="card-body">
                        <p class="rt-staff-help">Start with the customer's accepted items, then record the actual work and quality checks. Linked stock references remain attached to the receipt.</p>
                        <form method="POST" action="<?= Helpers::e(Helpers::url('/technician/ticket/' . $ticket['id'] . '/finish')) ?>" id="receiptBuilderForm" data-approved-total="<?= Helpers::e(number_format((float) ($quote['approved_total'] ?? 0), 2, '.', '')) ?>">
                            <?= Csrf::field() ?>
                            <div id="receiptRows">
                                <?php
                                $seedItems = [];
                                if ($quote && !empty($quote['items'])) {
                                    foreach ($quote['items'] as $qi) {
                                        if ((int) $qi['customer_accepted'] === 1) {
                                            $seedItems[] = $qi;
                                        }
                                    }
                                }
                                if (empty($seedItems)) {
                                    $seedItems[] = ['item_type' => 'Service', 'description' => '', 'qty' => 1, 'unit_price' => 0];
                                }
                                foreach ($seedItems as $lineIndex => $si):
                                ?>
                                    <div class="row g-2 mb-2 receipt-row align-items-start">
                                        <div class="col-md-2">
                                            <label class="rt-staff-field-label" for="rType<?= $lineIndex ?>">Item type</label><select id="rType<?= $lineIndex ?>" name="item_type[]" class="form-select form-select-sm r-type">
                                                <?php foreach (['Part', 'Service', 'Labor', 'Upgrade'] as $tp): ?>
                                                    <option value="<?= $tp ?>" <?= $si['item_type'] === $tp ? 'selected' : '' ?>><?= $tp ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="rt-staff-field-label" for="rSupply<?= $lineIndex ?>">Stock reference</label><select id="rSupply<?= $lineIndex ?>" name="supply_id[]" class="form-select form-select-sm mb-1 r-supply-pick" aria-label="Link compatible branch stock item" style="<?= in_array($si['item_type'], ['Part', 'Upgrade'], true) ? '' : 'display:none;' ?>">
                                                <option value="other">Other (Custom / Non-Stock Item)</option>
                                                <?php if (!empty($si['supply_id']) && !in_array((int) $si['supply_id'], $inStockSupplyIds, true)): ?>
                                                    <option value="<?= (int) $si['supply_id'] ?>" data-name="<?= Helpers::e($si['description']) ?>" data-price="<?= Helpers::e(number_format((float) $si['unit_price'], 2, '.', '')) ?>" data-approved-supply="1" selected>
                                                        <?= Helpers::e($si['description']) ?> · approved stock reference #<?= (int) $si['supply_id'] ?>
                                                    </option>
                                                <?php endif; ?>
                                                <?php if (!empty($branchSupplies)): ?>
                                                    <optgroup label="Compatible In-Stock Parts">
                                                        <?php foreach ($branchSupplies as $bs): ?>
                                                            <option value="<?= (int) $bs['id'] ?>"
                                                                    data-name="<?= Helpers::e($bs['name']) ?>"
                                                                    data-price="<?= Helpers::e(number_format((float) $bs['selling_price'], 2, '.', '')) ?>"
                                                                    <?= !empty($si['supply_id']) && (int) $si['supply_id'] === (int) $bs['id'] ? 'selected' : '' ?>>
                                                                <?= Helpers::e($bs['sku'] . ' · ' . $bs['name'] . ' (' . (int) $bs['available_qty'] . ' avail · ' . Helpers::formatPeso($bs['selling_price']) . ')') ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </optgroup>
                                                <?php endif; ?>
                                                <?php if (!empty($outOfStockSupplies)): ?>
                                                    <optgroup label="Out of Stock (Notify Admin)">
                                                        <?php foreach ($outOfStockSupplies as $oos): ?>
                                                            <option value="oos:<?= (int) $oos['id'] ?>">
                                                                [OUT OF STOCK] <?= Helpers::e($oos['sku'] . ' · ' . $oos['name']) ?> — Notify Admin
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </optgroup>
                                                <?php endif; ?>
                                            </select>
                                            <label class="rt-staff-field-label" for="rDesc<?= $lineIndex ?>">Description</label><input id="rDesc<?= $lineIndex ?>" type="text" name="description[]" class="form-control form-control-sm r-desc" required value="<?= Helpers::e($si['description']) ?>">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="rt-staff-field-label" for="rQty<?= $lineIndex ?>">Quantity</label><input id="rQty<?= $lineIndex ?>" type="number" name="qty[]" class="form-control form-control-sm" min="1" value="<?= (int) $si['qty'] ?>" required>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="rt-staff-field-label" for="rPrice<?= $lineIndex ?>">Unit price (₱)</label><input id="rPrice<?= $lineIndex ?>" type="number" step="0.01" min="0" name="unit_price[]" class="form-control form-control-sm r-price" value="<?= Helpers::e(number_format((float) $si['unit_price'], 2, '.', '')) ?>" required>
                                        </div>
                                        <div class="col-md-1 text-end">
                                            <button type="button" class="btn btn-sm btn-outline-danger remove-rrow" aria-label="Remove actual receipt line">&times;</button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary mb-3" id="addReceiptRow">+ Add Actual Item</button>
                            <div class="rt-staff-total mb-3" aria-live="polite" aria-atomic="true">
                                <div><span>Actual receipt total</span><strong id="receiptBuilderTotal"><?= Helpers::e(Helpers::formatPeso(array_reduce($seedItems, static fn(float $sum, array $item): float => $sum + (int) $item['qty'] * (float) $item['unit_price'], 0.0))) ?></strong></div>
                                <p id="receiptBuilderDifference" class="rt-staff-help mb-0">Accepted quote: <?= Helpers::e(Helpers::formatPeso($quote['approved_total'] ?? 0)) ?>. The cashier reviews any changes before billing.</p>
                            </div>
                            <div class="mb-3">
                                <label for="staffReceiptNotes" class="form-label small fw-semibold">Final repair / quality check notes</label>
                                <textarea id="staffReceiptNotes" name="receipt_notes" class="form-control form-control-sm" rows="2" placeholder="Explain any additional part used or QC test results..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-success fw-semibold">
                                <i class="bi bi-check-circle me-1"></i>Mark Repaired & Submit Receipt
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Mark Unrepairable -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold text-danger">
                    <i class="bi bi-x-octagon me-2"></i>Mark Device Unrepairable
                </div>
                <div class="card-body">
                    <form method="POST"
                          action="<?= Helpers::e(Helpers::url('/technician/ticket/' . $ticket['id'] . '/unrepairable')) ?>"
                          data-confirm-title="Mark device unrepairable?"
                          data-confirm-text="This moves ticket <?= Helpers::e($ticket['ticket_code']) ?> to Unrepairable - Ready for Return."
                          data-confirm-btn="Yes, mark unrepairable"
                          data-loading-text="Updating ticket…">
                        <?= Csrf::field() ?>
                        <div class="mb-2">
                            <label for="staffUnrepairableReason" class="form-label">Technical reason</label>
                            <textarea id="staffUnrepairableReason" name="unrepairable_reason" class="form-control form-control-sm" rows="2" required placeholder="Explain technical reason (e.g. severe motherboard corrosion)..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-outline-danger btn-sm">
                            Confirm Unrepairable
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        <?php if (!$staffWorkflow['can_finish']): ?>
            <div class="card mb-4">
                <div class="card-header d-flex flex-wrap justify-content-between gap-2"><span>Final repair receipt</span><?php if ($receipt): ?><span class="badge <?= empty($receipt['validated_at']) ? 'bg-warning text-dark' : 'bg-success' ?>"><?= empty($receipt['validated_at']) ? 'Awaiting validation' : 'Validated' ?></span><?php endif; ?></div>
                <div class="card-body">
                    <?php if ($receipt): ?>
                        <div class="rt-table-wrap"><table class="table table-sm rt-staff-quote-table"><caption class="visually-hidden">Actual parts and labor submitted on the final receipt</caption><thead><tr><th>Item</th><th class="text-end">Qty</th><th class="text-end">Total</th></tr></thead><tbody>
                        <?php foreach ($receipt['items'] ?? [] as $ri): ?><tr><td><?= Helpers::e($ri['description']) ?><?php if (!empty($ri['supply_sku'])): ?><div class="small text-muted font-monospace"><?= Helpers::e($ri['supply_sku']) ?></div><?php endif; ?></td><td class="text-end"><?= (int) $ri['qty'] ?></td><td class="text-end"><?= Helpers::e(Helpers::formatPeso($ri['line_total'])) ?></td></tr><?php endforeach; ?>
                        </tbody><tfoot><tr><th colspan="2">Receipt total</th><td class="text-end fw-bold"><?= Helpers::e(Helpers::formatPeso($receipt['total_amount'])) ?></td></tr></tfoot></table></div>
                        <?php if (!empty($receipt['notes'])): ?><p class="rt-staff-help mb-0"><strong>Repair / quality check notes:</strong> <?= nl2br(Helpers::e($receipt['notes'])) ?></p><?php endif; ?>
                    <?php else: ?><p class="rt-staff-help mb-0">No final receipt has been submitted. The technician records actual items used when the repair is complete.</p><?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        </section>
    </div>

    <!-- Right Column: Progress Notes & Live Customer Chat -->
    <div class="col-lg-5">
        <!-- Progress Notes -->
        <div class="card border-0 shadow-sm mb-4" id="staffProgress" tabindex="-1">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-journal-text me-2 text-primary"></i>Progress Notes (Visible to Customer)
            </div>
            <div class="card-body">
                <form method="POST" action="<?= Helpers::e(Helpers::url('/technician/ticket/' . $ticket['id'] . '/note')) ?>" class="mb-3">
                    <?= Csrf::field() ?>
                    <label for="staffProgressNote" class="form-label">Customer-visible repair update</label>
                    <textarea id="staffProgressNote" name="note" class="form-control form-control-sm mb-2" rows="2" required placeholder="Post a repair update for the customer..."></textarea>
                    <button type="submit" class="btn btn-sm btn-outline-primary">Post Note</button>
                </form>
                <?php if (empty($notes)): ?>
                    <p class="text-muted small mb-0">No progress notes yet.</p>
                <?php else: ?>
                    <details class="rt-staff-disclosure"><summary>Recorded progress notes (<?= count($notes) ?>)</summary>
                    <?php foreach ($notes as $n): ?>
                        <div class="border-top pt-2 mt-2 small">
                            <div class="text-muted"><strong><?= Helpers::e($n['author_name']) ?></strong> · <?= Helpers::e(Helpers::formatDateTime($n['created_at'])) ?></div>
                            <div><?= nl2br(Helpers::e($n['note'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                    </details>
                <?php endif; ?>
            </div>
        </div>

        <section id="staffMessages" aria-label="Customer messages" tabindex="-1">
        <!-- Live Chat with Customer -->
        <div class="card border-0 shadow-sm"
             id="rt-chat-widget"
             data-ticket-id="<?= (int) $ticket['id'] ?>"
             data-poll-url="<?= Helpers::e(Helpers::url('/api/chat/' . $ticket['id'])) ?>"
             data-send-url="<?= Helpers::e(Helpers::url('/api/chat/' . $ticket['id'])) ?>"
             data-current-role="staff"
             data-csrf="<?= Helpers::e(Csrf::token()) ?>"
             data-last-id="<?= $lastMsgId ?>"
             data-terminal="<?= $ticket['status'] === 'Released' ? '1' : '0' ?>">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-chat-dots me-2 text-primary"></i>Customer Chat</span>
                <span id="rt-chat-connection" class="small text-muted"><?= $ticket['status'] === 'Released' ? 'Ticket released' : 'Auto refresh' ?></span>
            </div>
            <div class="card-body">
                <div class="chat-messages mb-3" id="rt-chat-messages" role="log" aria-label="Ticket conversation" aria-live="polite" aria-relevant="additions">
                    <?php if (empty($messages)): ?>
                        <div class="text-center text-muted small py-5 rt-chat-empty">No messages yet.</div>
                    <?php else: ?>
                        <?php foreach ($messages as $m): ?>
                            <?php $isMine = $m['sender_type'] !== 'customer'; ?>
                            <div class="chat-bubble <?= $isMine ? 'chat-bubble-mine' : 'chat-bubble-theirs' ?>">
                                <div class="chat-meta">
                                    <strong><?= Helpers::e($m['sender_name']) ?></strong> · <?= Helpers::e(strtoupper($m['sender_type'])) ?> · <?= Helpers::e($m['created_at']) ?>
                                </div>
                                <div><?= nl2br(Helpers::e($m['message'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <form id="rt-chat-form" class="d-flex gap-2 no-print">
                    <label for="rt-chat-input" class="visually-hidden">Message to customer</label>
                    <input type="text" id="rt-chat-input" class="form-control" placeholder="Reply to customer..." required maxlength="1000">
                    <button type="submit" class="btn btn-primary" aria-label="Send message"><i class="bi bi-send" aria-hidden="true"></i></button>
                </form>
                <div id="rt-chat-status" class="small text-muted mt-1" role="status"></div>
                <noscript><style>.rt-staff #rt-chat-form { display: none !important; }</style><p class="rt-staff-help mt-2">Enable JavaScript to send and refresh messages.</p></noscript>
            </div>
        </div>
        </section>
    </div>
</div>

<details class="rt-staff-disclosure rt-staff-history" id="staffHistory" tabindex="-1" data-workflow-history>
            <summary><span><i class="bi bi-clock-history me-2" aria-hidden="true"></i>Status history</span><span class="rt-staff-help"><?= count($history ?? []) ?> recorded changes</span></summary>
            <?php if (empty($history)): ?>
                <p class="rt-staff-help pt-3 mb-0">No status changes have been recorded.</p>
            <?php else: ?>
                <ol class="rt-staff-timeline">
                    <?php foreach (array_reverse($history) as $event): ?>
                        <li>
                            <div><strong><?= Helpers::e($event['new_status']) ?></strong><time><?= Helpers::e(Helpers::formatDateTime($event['created_at'])) ?></time></div>
                            <p><?= Helpers::e($event['actor_name'] ?? 'System') ?><?php if (!empty($event['old_status'])): ?> · from <?= Helpers::e($event['old_status']) ?><?php endif; ?></p>
                            <?php if (!empty($event['remarks'])): ?><p class="rt-staff-timeline__note"><?= nl2br(Helpers::e($event['remarks'])) ?></p><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
</details>

<!-- Modal: Request Missing Part or Bulk Branch Restock -->
<div class="modal fade" id="ticketPartReqModal" tabindex="-1" aria-labelledby="tReqModalTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="<?= Helpers::e(Helpers::url('/supplies/requests/create')) ?>" class="modal-content">
            <?= Csrf::field() ?>
            <input type="hidden" name="ticket_id" value="<?= (int) $ticket['id'] ?>">
            <input type="hidden" name="supply_id" id="tReqSupplyId" value="">
            <input type="hidden" name="return_to" value="/technician/ticket/<?= (int) $ticket['id'] ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tReqModalTitle"><i class="bi bi-cart-plus me-2 text-primary"></i>Request Missing Part (<?= Helpers::e($ticket['ticket_code']) ?>)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close part request"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label for="tReqType" class="form-label small fw-semibold">Request Type</label>
                    <select name="request_type" id="tReqType" class="form-select form-select-sm">
                        <option value="single">Single Ticket Part Order (Not in catalog)</option>
                        <option value="bulk">Bulk Branch Restock Delivery (Out-of-stock / Low stock)</option>
                    </select>
                </div>
                <div class="col-12">
                    <label for="tReqPartName" class="form-label small fw-semibold">Part Name *</label>
                    <input type="text" name="part_name" id="tReqPartName" class="form-control form-control-sm" required placeholder="e.g. <?= Helpers::e($ticket['brand'] . ' ' . $ticket['model']) ?> Replacement Screen">
                </div>
                <div class="col-sm-6">
                    <label for="tReqCategory" class="form-label small fw-semibold">Category</label>
                    <select name="category" id="tReqCategory" class="form-select form-select-sm">
                        <?php foreach (($supplyCategories ?? ['Other']) as $cat): ?>
                            <option value="<?= Helpers::e($cat) ?>"><?= Helpers::e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-6">
                    <label for="tReqCompat" class="form-label small fw-semibold">Compatible Device</label>
                    <input type="text" name="compatible_device" id="tReqCompat" class="form-control form-control-sm" value="<?= Helpers::e($ticket['brand'] . ' ' . $ticket['model']) ?>">
                </div>
                <div class="col-sm-4">
                    <label for="tReqQty" class="form-label small fw-semibold">Qty *</label>
                    <input type="number" name="qty" id="tReqQty" min="1" value="1" class="form-control form-control-sm" required>
                </div>
                <div class="col-sm-4">
                    <label for="tReqCost" class="form-label small fw-semibold">Est. Cost (₱)</label>
                    <input id="tReqCost" type="number" name="estimated_unit_cost" step="0.01" min="0" value="0.00" class="form-control form-control-sm">
                </div>
                <div class="col-sm-4">
                    <label for="tReqUrgency" class="form-label small fw-semibold">Urgency</label>
                    <select name="urgency" id="tReqUrgency" class="form-select form-select-sm">
                        <option value="Urgent">Urgent</option>
                        <option value="Normal">Normal</option>
                    </select>
                </div>
                <div class="col-12">
                    <label for="tReqNotes" class="form-label small fw-semibold">Notes / Supplier Hint</label>
                    <input type="text" name="notes" id="tReqNotes" class="form-control form-control-sm" placeholder="Optional supplier or part number">
                </div>
                <?php if ($ticket['status'] === 'In Repair'): ?>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="set_waiting_parts" id="chkWaitParts" value="1" checked>
                            <label class="form-check-label small" for="chkWaitParts">Also switch ticket status to <strong>Waiting for Parts</strong></label>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary fw-semibold">Notify Admin &amp; Submit Request</button>
            </div>
        </form>
    </div>
</div>

</div>
<noscript><style>.rt-staff .collapse { display: block; }</style></noscript>
<script src="<?= Helpers::e(Helpers::url('/assets/js/chat.js')) ?>"></script>
<script src="<?= Helpers::e(Helpers::url('/assets/js/staff-workflows.js')) ?>" defer></script>
<script>
const RT_OOS_SUPPLIES = <?= json_encode($outOfStockSupplies ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const RT_TICKET_DEVICE = <?= json_encode($ticket['brand'] . ' ' . $ticket['model'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function openTicketPartRequest(prefillName = '') {
    document.getElementById('tReqModalTitle').innerHTML = '<i class="bi bi-cart-plus me-2 text-primary"></i>Request Missing Part';
    document.getElementById('tReqSupplyId').value = '';
    document.getElementById('tReqType').value = 'single';
    document.getElementById('tReqPartName').value = prefillName || '';
    document.getElementById('tReqCompat').value = RT_TICKET_DEVICE;
    document.getElementById('tReqQty').value = 1;
    document.getElementById('tReqUrgency').value = 'Urgent';
    document.getElementById('tReqNotes').value = '';
    new bootstrap.Modal(document.getElementById('ticketPartReqModal')).show();
}

function openBulkRestockForPart(part) {
    const bulkQty = Math.max(5, Number(part.reorder_level || 2) * 2);
    document.getElementById('tReqModalTitle').innerHTML = '<i class="bi bi-truck me-2 text-danger"></i>Notify Admin — Bulk Restock';
    document.getElementById('tReqSupplyId').value = part.id || '';
    document.getElementById('tReqType').value = 'bulk';
    document.getElementById('tReqPartName').value = part.name || '';
    document.getElementById('tReqCategory').value = part.category || 'Other';
    document.getElementById('tReqCompat').value = part.compatible_device || RT_TICKET_DEVICE;
    document.getElementById('tReqQty').value = bulkQty;
    document.getElementById('tReqUrgency').value = 'Urgent';
    document.getElementById('tReqNotes').value = `Out of stock (${part.sku}). Requesting bulk delivery of ${bulkQty} units.`;
    new bootstrap.Modal(document.getElementById('ticketPartReqModal')).show();
}

document.getElementById('tReqType')?.addEventListener('change', (e) => {
    const qtyEl = document.getElementById('tReqQty');
    if (e.target.value === 'bulk' && Number(qtyEl.value) < 5) qtyEl.value = 5;
});

// Dynamic Quote & Receipt Line Item Builders + Strict Compatible Stock Picker
(function() {
    const quoteRows = document.getElementById('quoteRows');
    const addQuoteBtn = document.getElementById('addQuoteRow');
    const quoteTotalEl = document.getElementById('quoteBuilderTotal');

    function recomputeQuote() {
        if (!quoteRows || !quoteTotalEl) return;
        let total = 0;
        quoteRows.querySelectorAll('.quote-row').forEach(r => {
            const q = parseFloat(r.querySelector('.q-qty')?.value || '0');
            const p = parseFloat(r.querySelector('.q-price')?.value || '0');
            total += q * p;
        });
        quoteTotalEl.textContent = '₱' + total.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    function syncRowPickerVisibility(row, typeSelCls, pickCls, hintCls) {
        const typeVal = row.querySelector('.' + typeSelCls)?.value || 'Part';
        const pick = row.querySelector('.' + pickCls);
        const hint = hintCls ? row.querySelector('.' + hintCls) : null;
        const isPart = (typeVal === 'Part' || typeVal === 'Upgrade');
        if (pick) {
            pick.style.display = isPart ? '' : 'none';
            if (!isPart) pick.value = 'other';
        }
        if (hint) {
            hint.style.display = (isPart && (!pick || pick.value === 'other')) ? '' : 'none';
        }
    }

    if (addQuoteBtn && quoteRows) {
        addQuoteBtn.addEventListener('click', () => {
            const clone = quoteRows.firstElementChild.cloneNode(true);
            clone.querySelectorAll('input').forEach(inp => { inp.value = inp.classList.contains('q-qty') ? '1' : (inp.classList.contains('q-price') ? '0.00' : ''); });
            clone.querySelectorAll('select.q-supply-pick').forEach(s => { s.value = 'other'; s.style.display = ''; });
            clone.querySelectorAll('select.q-type').forEach(s => { s.value = 'Part'; });
            clone.querySelectorAll('select[name="is_optional[]"]').forEach(s => { s.value = '0'; });
            syncRowPickerVisibility(clone, 'q-type', 'q-supply-pick', 'q-other-hint');
            quoteRows.appendChild(clone);
            recomputeQuote();
        });
        quoteRows.addEventListener('input', recomputeQuote);
        quoteRows.addEventListener('change', e => {
            const row = e.target.closest('.quote-row');
            if (!row) return;
            if (e.target.classList.contains('q-type')) {
                syncRowPickerVisibility(row, 'q-type', 'q-supply-pick', 'q-other-hint');
            }
            if (e.target.classList.contains('q-supply-pick')) {
                const val = e.target.value;
                if (val.startsWith('oos:')) {
                    const oosId = parseInt(val.slice(4), 10);
                    const part = RT_OOS_SUPPLIES.find(p => Number(p.id) === oosId);
                    e.target.value = 'other';
                    syncRowPickerVisibility(row, 'q-type', 'q-supply-pick', 'q-other-hint');
                    if (part) openBulkRestockForPart(part);
                    return;
                }
                const opt = e.target.options[e.target.selectedIndex];
                if (val && val !== 'other' && opt) {
                    const desc = row.querySelector('.q-desc');
                    const price = row.querySelector('.q-price');
                    if (desc) desc.value = opt.dataset.name || '';
                    if (price) price.value = opt.dataset.price || '0.00';
                    recomputeQuote();
                }
                syncRowPickerVisibility(row, 'q-type', 'q-supply-pick', 'q-other-hint');
            }
        });
        quoteRows.addEventListener('click', e => {
            if (e.target.closest('.q-req-missing')) {
                const row = e.target.closest('.quote-row');
                const typed = row?.querySelector('.q-desc')?.value?.trim() || '';
                openTicketPartRequest(typed);
                return;
            }
            if (e.target.classList.contains('remove-row') && quoteRows.children.length > 1) {
                e.target.closest('.quote-row').remove();
                recomputeQuote();
            }
        });
        quoteRows.querySelectorAll('.quote-row').forEach(r => syncRowPickerVisibility(r, 'q-type', 'q-supply-pick', 'q-other-hint'));
        recomputeQuote();
    }

    const receiptRows = document.getElementById('receiptRows');
    const addReceiptBtn = document.getElementById('addReceiptRow');
    if (addReceiptBtn && receiptRows) {
        addReceiptBtn.addEventListener('click', () => {
            const clone = receiptRows.firstElementChild.cloneNode(true);
            clone.querySelectorAll('input').forEach(inp => { inp.value = inp.name === 'qty[]' ? '1' : (inp.name === 'unit_price[]' ? '0.00' : ''); });
            clone.querySelectorAll('select.r-supply-pick').forEach(s => { s.value = 'other'; s.style.display = ''; });
            clone.querySelectorAll('select.r-type').forEach(s => { s.value = 'Part'; });
            receiptRows.appendChild(clone);
        });
        receiptRows.addEventListener('change', e => {
            const row = e.target.closest('.receipt-row');
            if (!row) return;
            if (e.target.classList.contains('r-type')) {
                syncRowPickerVisibility(row, 'r-type', 'r-supply-pick', null);
            }
            if (e.target.classList.contains('r-supply-pick')) {
                const val = e.target.value;
                if (val.startsWith('oos:')) {
                    const oosId = parseInt(val.slice(4), 10);
                    const part = RT_OOS_SUPPLIES.find(p => Number(p.id) === oosId);
                    e.target.value = 'other';
                    if (part) openBulkRestockForPart(part);
                    return;
                }
                const opt = e.target.options[e.target.selectedIndex];
                if (val && val !== 'other' && opt) {
                    const desc = row.querySelector('.r-desc');
                    const price = row.querySelector('.r-price');
                    if (desc) desc.value = opt.dataset.name || '';
                    if (price) price.value = opt.dataset.price || '0.00';
                }
            }
        });
        receiptRows.addEventListener('click', e => {
            if (e.target.classList.contains('remove-rrow') && receiptRows.children.length > 1) {
                e.target.closest('.receipt-row').remove();
            }
        });
    }
})();
</script>
