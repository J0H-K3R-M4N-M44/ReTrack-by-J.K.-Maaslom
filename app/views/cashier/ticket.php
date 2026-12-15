<?php
use App\Core\Csrf;
use App\Core\Helpers;
use App\Services\InvoiceAmounts;
use App\Services\StaffWorkflow;

$billing = InvoiceAmounts::forTicket($ticket, $receipt, $invoice);
$staffWorkflow = StaffWorkflow::cashier($ticket, $receipt, $invoice, $currentUser, $billing);
$workflowMode = 'cashier';
$staffSections = ['#staffActions' => 'Actions', '#staffDetails' => 'Device details', '#staffReceipt' => 'Quote & receipt', '#staffPayment' => 'Payment', '#staffRelease' => 'Release', '#staffHistory' => 'History', '#staffMessages' => 'Messages'];
$staffFacts = [
    ['label' => 'Technician', 'value' => $ticket['technician_name'] ?? 'Unassigned', 'hint' => $ticket['branch_name'] ?? 'Ticket branch'],
    ['label' => 'Accepted quote', 'value' => $quote && $quote['status'] === 'Approved by Customer' ? Helpers::formatPeso($quote['approved_total']) : 'Not yet approved', 'hint' => $quote ? 'Quote v' . (int) $quote['version'] . ' · ' . $quote['status'] : 'No quote submitted'],
    ['label' => 'Final receipt', 'value' => $receipt ? Helpers::formatPeso($receipt['total_amount']) : 'Not submitted', 'hint' => $receipt ? (empty($receipt['validated_at']) ? 'Awaiting validation' : 'Validated') : 'Prepared after the repair'],
    ['label' => 'Outstanding balance', 'value' => $billing['source'] !== 'none' && ($invoice || $billing['ready']) ? Helpers::formatPeso($billing['remaining_balance']) : ($invoice ? 'Review billing' : 'Not yet billable'), 'hint' => $invoice ? $invoice['payment_status'] : 'Based on the recorded charges'],
];
$messages = $messages ?? [];
$lastMsgId = !empty($messages) ? (int) end($messages)['id'] : 0;
?>
<link rel="stylesheet" href="<?= Helpers::e(Helpers::url('/assets/css/staff-workflows.css')) ?>">
<div class="rt-staff" data-staff-workspace="cashier-ticket">
<?php require __DIR__ . '/../components/StaffWorkflow.php'; ?>
<div class="row g-4" id="staffActions" tabindex="-1">
    <!-- Left Column: Ticket Info, Tech Assignment, Receipt vs Quote Validation -->
    <div class="col-lg-7">
        <section class="card border-0 shadow-sm mb-4" id="staffAssignment" aria-label="Device and technician assignment" tabindex="-1">
            <div class="card-header bg-white fw-semibold">Device & Assignment</div>
            <div class="card-body">
                <details class="rt-staff-disclosure" id="staffDetails" tabindex="-1">
                    <summary>Customer and device details</summary>
                <div class="row g-2 small mb-3 pt-3">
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

                </details>
                <!-- Assign Technician -->
                <?php if ($staffWorkflow['can_assign']): ?>
                <form method="POST" action="<?= Helpers::e(Helpers::url('/cashier/ticket/' . $ticket['id'] . '/assign-tech')) ?>" class="row g-2 align-items-end border-top pt-3">
                    <?= Csrf::field() ?>
                    <div class="col-sm-8">
                        <label for="staffTechnician" class="form-label small fw-semibold mb-1">Assigned technician · same branch</label>
                        <select id="staffTechnician" name="technician_id" class="form-select form-select-sm" required>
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
                <?php else: ?>
                    <p class="rt-staff-help mb-0 mt-3">Assigned technician: <?= Helpers::e($ticket['technician_name'] ?? 'Unassigned') ?></p>
                <?php endif; ?>
            </div>
        </section>

        <!-- Quote & final receipt -->
        <div class="card border-0 shadow-sm mb-4" id="staffReceipt" tabindex="-1">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-clipboard-check me-2 text-primary" aria-hidden="true"></i>Quote & final receipt</span>
                <?php if ($receipt && $comparison['has_mismatch']): ?>
                    <span class="badge bg-danger">Mismatch Detected</span>
                <?php elseif ($receipt): ?>
                    <span class="badge bg-success">Matches Quote</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if ($quote): ?>
                    <details class="rt-staff-disclosure mb-3">
                        <summary>Quote v<?= (int) $quote['version'] ?> · <?= Helpers::e($quote['status']) ?></summary>
                        <div class="rt-staff-quote-lines">
                            <?php foreach ($quote['items'] ?? [] as $qi): ?>
                                <div class="<?= (int) $qi['customer_accepted'] === 0 && $quote['status'] === 'Approved by Customer' ? 'rt-staff-declined' : '' ?>">
                                    <span><?= Helpers::e($qi['description']) ?> <small>×<?= (int) $qi['qty'] ?><?= (int) $qi['is_optional'] === 1 ? ' · Optional' : '' ?></small></span>
                                    <strong><?= Helpers::e(Helpers::formatPeso($qi['line_total'])) ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <p class="rt-staff-help mb-0"><?= $quote['status'] === 'Approved by Customer' ? 'Accepted total: ' . Helpers::e(Helpers::formatPeso($quote['approved_total'])) : 'Quoted subtotal: ' . Helpers::e(Helpers::formatPeso($quote['subtotal'])) ?></p>
                    </details>
                <?php endif; ?>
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
                        <table class="table table-sm align-middle rt-staff-receipt-table">
                            <caption class="visually-hidden">Actual receipt items compared with the accepted quote and catalog prices</caption>
                            <thead class="table-light">
                                <tr>
                                    <th>Type</th>
                                    <th>Item Used (Technician Receipt)</th>
                                    <th class="text-end">Qty</th>
                                    <th class="text-end">Unit Price</th>
                                    <th class="text-end ">Catalog Price</th>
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
                                        <td class="text-end  small">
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

                    <?php if ($staffWorkflow['can_validate']): ?>
                        <form method="POST" action="<?= Helpers::e(Helpers::url('/cashier/ticket/' . $ticket['id'] . '/validate-receipt')) ?>">
                            <?= Csrf::field() ?>
                            <button type="submit" class="btn btn-success btn-sm fw-semibold">
                                <i class="bi bi-check2-circle me-1"></i>Validate Technician Receipt
                            </button>
                        </form>
                    <?php elseif (!empty($receipt['validated_at'])): ?>
                        <div class="small text-success fw-semibold">
                            <i class="bi bi-check-circle-fill me-1"></i>Validated by <?= Helpers::e($receipt['validator_name']) ?> on <?= Helpers::e(Helpers::formatDateTime($receipt['validated_at'])) ?>
                        </div>
                    <?php else: ?>
                        <p class="rt-staff-help mb-0">Receipt validation is available when this ticket reaches Repaired - For Validation.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right Column: Invoice & Payment, Delivery Dispatch, Device Release -->
    <div class="col-lg-5">
        <section class="card border-0 shadow-sm mb-4" id="staffPayment" aria-labelledby="staffPaymentTitle" tabindex="-1">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-receipt me-2 text-primary" aria-hidden="true"></i><span id="staffPaymentTitle">Invoice & payment</span></div>
            <div class="card-body">
                <?php if ($billing['source'] !== 'none'): ?>
                <dl class="rt-staff-billing">
                    <?php if ($invoice): ?><div><dt>Invoice number</dt><dd class="font-monospace"><?= Helpers::e($invoice['invoice_number']) ?></dd></div><?php endif; ?>
                    <div><dt>Recorded charges</dt><dd><?= Helpers::e(Helpers::formatPeso($billing['total_amount'])) ?></dd></div>
                    <div><dt>Paid to date</dt><dd><?= Helpers::e(Helpers::formatPeso($invoice['amount_paid'] ?? 0)) ?></dd></div>
                    <div class="rt-staff-billing__balance"><dt>Remaining balance</dt><dd><?= Helpers::e(Helpers::formatPeso($billing['remaining_balance'])) ?></dd></div>
                </dl>
                <?php endif; ?>
                <?php if ($invoice): ?>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <span class="status-badge <?= $invoice['payment_status'] === 'Paid' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= Helpers::e($invoice['payment_status']) ?></span>
                        <a href="<?= Helpers::e(Helpers::url('/cashier/invoice/' . $ticket['id'] . '/print')) ?>" class="btn btn-outline-secondary btn-sm no-print"><i class="bi bi-printer me-1" aria-hidden="true"></i>Print official receipt</a>
                    </div>
                <?php endif; ?>
                <?php if ($staffWorkflow['can_pay']): ?>
                    <form method="POST" action="<?= Helpers::e(Helpers::url('/cashier/ticket/' . $ticket['id'] . '/payment')) ?>" id="staffPaymentForm" aria-describedby="staffBillingSource">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="payment_submission_token" value="<?= Helpers::e($paymentSubmissionToken ?? '') ?>">
                        <p id="staffBillingSource" class="rt-staff-help"><?= $billing['source'] === 'invoice' ? 'Charges are fixed to the existing invoice. Record only the payment collected now.' : ($billing['source'] === 'receipt' ? 'Charges come from the validated final receipt. The diagnostic fee is waived for the completed repair.' : 'This return uses the diagnostic fee recorded on the ticket.') ?></p>
                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <label for="staffSubtotal" class="form-label">Repair subtotal (₱)</label>
                                <input id="staffSubtotal" type="number" step="0.01" min="0" name="subtotal" class="form-control" value="<?= Helpers::e(number_format($billing['subtotal'], 2, '.', '')) ?>" readonly>
                            </div>
                            <div class="col-sm-6">
                                <label for="staffDiagnostic" class="form-label">Diagnostic fee (₱)</label>
                                <input id="staffDiagnostic" type="number" step="0.01" min="0" name="diagnostic_fee" class="form-control" value="<?= Helpers::e(number_format($billing['diagnostic_fee'], 2, '.', '')) ?>" readonly>
                            </div>
                            <div class="col-sm-6">
                                <label for="staffPaymentMethod" class="form-label">Payment method</label>
                                <select id="staffPaymentMethod" name="payment_method" class="form-select"><option value="Cash">Cash</option><option value="GCash">GCash</option><option value="Maya">Maya</option><option value="Bank Transfer">Bank Transfer</option><option value="Card">Card</option></select>
                            </div>
                            <div class="col-sm-6">
                                <label for="staffPaymentAmount" class="form-label">Payment collected now (₱)</label>
                                <input id="staffPaymentAmount" type="number" step="0.01" min="<?= $billing['remaining_cents'] > 0 ? '0.01' : '0' ?>" max="<?= Helpers::e(number_format($billing['remaining_balance'], 2, '.', '')) ?>" name="amount" class="form-control" required value="<?= Helpers::e(number_format($billing['remaining_balance'], 2, '.', '')) ?>" aria-describedby="staffPaymentHelp">
                            </div>
                        </div>
                        <p id="staffPaymentHelp" class="rt-staff-help">Enter the amount received toward this balance. Partial payments keep the remaining balance open.</p>
                        <div class="mb-3">
                            <label for="staffPaymentReference" class="form-label">Reference number <span class="text-muted">(optional)</span></label>
                            <input id="staffPaymentReference" type="text" name="reference_no" class="form-control" maxlength="100" placeholder="GCash, bank reference, or receipt number">
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">Record invoice & payment</button>
                    </form>
                <?php else: ?>
                    <p class="rt-staff-notice mb-0"><?= Helpers::e($billing['message']) ?></p>
                <?php endif; ?>
            </div>
        </section>

        <!-- Delivery Dispatch (when customer chooses Delivery or cashier ships out) -->
        <?php if ($ticket['status'] !== 'Released'): ?>
            <div class="card border-0 shadow-sm mb-4" id="staffDispatch" tabindex="-1">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-truck me-2 text-primary"></i>Courier Delivery Dispatch
                </div>
                <div class="card-body">
                    <div class="small text-muted mb-2">
                        Customer preference: <strong><?= Helpers::e($ticket['release_method'] ?? 'Not yet selected') ?></strong>
                    </div>
                    <?php if ($staffWorkflow['can_dispatch']): ?>
                    <form method="POST" action="<?= Helpers::e(Helpers::url('/cashier/ticket/' . $ticket['id'] . '/dispatch')) ?>">
                        <?= Csrf::field() ?>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label for="staffCourier" class="form-label">Courier</label>
                                <input id="staffCourier" type="text" name="delivery_courier" class="form-control form-control-sm" required placeholder="Courier (e.g. LBC)" value="<?= Helpers::e($ticket['delivery_courier']) ?>">
                            </div>
                            <div class="col-6">
                                <label for="staffTracking" class="form-label">Tracking number</label>
                                <input id="staffTracking" type="text" name="delivery_tracking_no" class="form-control form-control-sm" required placeholder="Tracking No." value="<?= Helpers::e($ticket['delivery_tracking_no']) ?>">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-outline-info btn-sm w-100 fw-semibold">Mark Out for Delivery</button>
                    </form>
                    <?php elseif ($ticket['status'] === 'Out for Delivery'): ?>
                        <p class="mb-1"><strong><?= Helpers::e($ticket['delivery_courier'] ?? 'Courier') ?></strong> · <span class="font-monospace"><?= Helpers::e($ticket['delivery_tracking_no'] ?? '') ?></span></p>
                        <p class="rt-staff-help mb-0">Record the final handoff in Release device when delivery is confirmed.</p>
                    <?php else: ?>
                        <p class="rt-staff-help mb-0">Courier dispatch becomes available at checkout or return once any required invoice is paid.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Final Device Release -->
            <div class="card border-0 shadow-sm" id="staffRelease" tabindex="-1">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-box-arrow-up-right me-2 text-success"></i>Release Device
                </div>
                <div class="card-body">
                    <div class="small text-muted mb-2">
                        Assigned Release Handler: <strong><?= Helpers::e($ticket['release_handler_name'] ?? 'Any Branch Cashier / Admin') ?></strong>
                    </div>
                    <?php if ($staffWorkflow['can_release']): ?>
                    <p class="rt-staff-help">Enter the matching ticket code and portal PIN, or document the government-ID check. Either verification method can authorize the handoff.</p>
                    <form method="POST"
                          action="<?= Helpers::e(Helpers::url('/cashier/ticket/' . $ticket['id'] . '/release')) ?>"
                          data-confirm-title="Release device <?= Helpers::e($ticket['ticket_code']) ?>?"
                          data-confirm-text="This marks the ticket Released and sends the final E-Receipt to the customer."
                          data-confirm-btn="Yes, release device"
                          data-loading-text="Releasing device…">
                        <?= Csrf::field() ?>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label for="staffVerifyCode" class="form-label small fw-semibold">Verify ticket code</label>
                                <input id="staffVerifyCode" type="text" name="verify_code" class="form-control form-control-sm text-uppercase font-monospace" maxlength="5" placeholder="<?= Helpers::e($ticket['ticket_code']) ?>">
                            </div>
                            <div class="col-6">
                                <label for="staffVerifyPin" class="form-label small fw-semibold">Verify portal PIN</label>
                                <input id="staffVerifyPin" type="text" inputmode="numeric" name="verify_pin" class="form-control form-control-sm font-monospace" maxlength="4" placeholder="4-digit PIN">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="staffIdNote" class="form-label small fw-semibold">Or government-ID verification note</label>
                            <input id="staffIdNote" type="text" name="id_note" class="form-control form-control-sm" placeholder="e.g. Verified Driver's License #...">
                        </div>
                        <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold">
                            <i class="bi bi-check-circle me-1"></i>Confirm Release & Send E-Receipt
                        </button>
                    </form>
                    <?php else: ?>
                        <p class="rt-staff-notice mb-0"><?= !$staffWorkflow['handler_allowed'] ? 'The assigned release handler or an administrator must complete this handoff.' : (!$staffWorkflow['financially_clear'] ? 'Complete the required payment before releasing this device.' : 'Release is available when the device reaches checkout or return.') ?></p>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-success" id="staffRelease" tabindex="-1">
                <strong>Released</strong> on <?= Helpers::e(Helpers::formatDateTime($ticket['released_at'])) ?><br>
                <span class="small"><?= Helpers::e($ticket['release_verification_note']) ?></span>
            </div>
        <?php endif; ?>
    </div>
</div>
<div class="row g-4 mt-1">
    <div class="col-lg-7">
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
    </div>
    <section class="col-lg-5" id="staffMessages" aria-label="Customer messages" tabindex="-1">
        <div class="card" id="rt-chat-widget"
             data-ticket-id="<?= (int) $ticket['id'] ?>"
             data-poll-url="<?= Helpers::e(Helpers::url('/api/chat/' . $ticket['id'])) ?>"
             data-send-url="<?= Helpers::e(Helpers::url('/api/chat/' . $ticket['id'])) ?>"
             data-current-role="staff" data-csrf="<?= Helpers::e(Csrf::token()) ?>"
             data-last-id="<?= $lastMsgId ?>" data-terminal="<?= $ticket['status'] === 'Released' ? '1' : '0' ?>">
            <div class="card-header d-flex justify-content-between align-items-center gap-2"><span><i class="bi bi-chat-dots me-2 text-primary" aria-hidden="true"></i>Customer messages</span><span id="rt-chat-connection" class="small text-muted"><?= $ticket['status'] === 'Released' ? 'Ticket released' : 'Auto refresh' ?></span></div>
            <div class="card-body">
                <div class="chat-messages mb-3" id="rt-chat-messages" role="log" aria-label="Ticket conversation" aria-live="polite" aria-relevant="additions">
                    <?php if (empty($messages)): ?>
                        <div class="text-center text-muted small py-4 rt-chat-empty">No messages yet. Send an update to the customer when needed.</div>
                    <?php else: ?>
                        <?php foreach ($messages as $m): ?>
                            <div class="chat-bubble <?= $m['sender_type'] !== 'customer' ? 'chat-bubble-mine' : 'chat-bubble-theirs' ?>">
                                <div class="chat-meta"><strong><?= Helpers::e($m['sender_name']) ?></strong> · <?= Helpers::e(strtoupper($m['sender_type'])) ?> · <?= Helpers::e($m['created_at']) ?></div>
                                <div><?= nl2br(Helpers::e($m['message'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <form id="rt-chat-form" class="d-flex gap-2 no-print">
                    <label for="rt-chat-input" class="visually-hidden">Message to customer</label>
                    <input type="text" id="rt-chat-input" class="form-control" placeholder="Message the customer…" required maxlength="1000">
                    <button type="submit" class="btn btn-primary" aria-label="Send message"><i class="bi bi-send" aria-hidden="true"></i></button>
                </form>
                <div id="rt-chat-status" class="small text-muted mt-1" role="status"></div>
                <noscript><style>.rt-staff #rt-chat-form { display: none !important; }</style><p class="rt-staff-help mt-2">Enable JavaScript to send and refresh messages.</p></noscript>
            </div>
        </div>
    </section>
</div>
</div>
<script src="<?= Helpers::e(Helpers::url('/assets/js/chat.js')) ?>"></script>
<script src="<?= Helpers::e(Helpers::url('/assets/js/staff-workflows.js')) ?>" defer></script>
