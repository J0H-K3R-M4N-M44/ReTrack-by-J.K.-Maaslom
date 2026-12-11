<?php
use App\Core\Csrf;
use App\Core\Helpers;

$lastMsgId = !empty($messages) ? (int) end($messages)['id'] : 0;
$canSelectRelease = in_array($ticket['status'], [
    'Repaired - For Validation',
    'Unrepairable - Ready for Return',
    'Denied - Ready for Return',
    'Quote Expired',
    'Ready for Pickup',
], true);
?>
<div class="rt-page-header">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="rt-page-title">Ticket <span class="font-monospace text-primary"><?= Helpers::e($ticket['ticket_code']) ?></span></h1>
            <span class="status-badge <?= Helpers::e(Helpers::statusBadgeClass($ticket['status'])) ?>">
                <?= Helpers::e($ticket['status']) ?>
            </span>
        </div>
        <div class="rt-page-subtitle">
            <?= Helpers::e($ticket['branch_name']) ?> · Checked in <?= Helpers::e(Helpers::formatDateTime($ticket['created_at'])) ?>
        </div>
    </div>
    <div class="text-muted small">
        <i class="bi bi-person me-1"></i><?= Helpers::e($ticket['customer_name']) ?>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column: Device Summary, Quote, Billing/Release, Progress Notes -->
    <div class="col-lg-7">
        <!-- Device Overview -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-laptop me-2 text-primary"></i>Device & Repair Summary</span>
                <span class="badge bg-light text-secondary border"><?= Helpers::e($ticket['intake_type']) ?></span>
            </div>
            <div class="card-body">
                <div class="rt-meta-grid mb-3">
                    <div>
                        <div class="rt-meta-label">Device</div>
                        <div class="rt-meta-value fw-semibold"><?= Helpers::e($ticket['brand'] . ' ' . $ticket['model']) ?></div>
                        <div class="small text-muted"><?= Helpers::e($ticket['device_type']) ?></div>
                    </div>
                    <div>
                        <div class="rt-meta-label">Serial / IMEI</div>
                        <div class="rt-meta-value font-monospace"><?= Helpers::e($ticket['serial_imei']) ?></div>
                    </div>
                    <div>
                        <div class="rt-meta-label">Assigned Technician</div>
                        <div class="rt-meta-value"><?= Helpers::e($ticket['technician_name'] ?? 'Pending Assignment') ?></div>
                    </div>
                    <div>
                        <div class="rt-meta-label">Repair Started</div>
                        <div class="rt-meta-value text-primary fw-semibold"><?= Helpers::e(Helpers::formatDateTime($ticket['repair_started_at'])) ?></div>
                    </div>
                </div>

                <div class="p-3 rounded-3 bg-light border">
                    <div class="rt-meta-label">Reported Issue</div>
                    <div class="small text-dark"><?= nl2br(Helpers::e($ticket['reported_issue'])) ?></div>
                </div>

                <?php if (!empty($ticket['unrepairable_reason'])): ?>
                    <div class="alert alert-danger mt-3 mb-0 py-2">
                        <strong>Unrepairable Assessment:</strong> <?= Helpers::e($ticket['unrepairable_reason']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quote Section -->
        <?php if ($quote): ?>
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-file-earmark-text me-2 text-primary"></i>Repair Quote <span class="text-muted fw-normal">v<?= (int) $quote['version'] ?></span></span>
                    <span class="badge bg-light text-dark border"><?= Helpers::e($quote['status']) ?></span>
                </div>
                <div class="card-body">
                    <?php if ($ticket['status'] === 'Awaiting Customer Approval' && $quote['status'] === 'Awaiting Customer Approval'): ?>
                        <div class="alert alert-primary py-2 px-3 small mb-3 d-flex align-items-center gap-2">
                            <i class="bi bi-clock"></i>
                            <div>Review items below and toggle optional upgrades before approving. Valid until <strong><?= Helpers::e(Helpers::formatDateTime($quote['expires_at'])) ?></strong>.</div>
                        </div>

                        <form method="POST" action="<?= Helpers::e(Helpers::url('/portal/quote/respond')) ?>" id="customerQuoteForm">
                            <?= Csrf::field() ?>
                            <div class="table-responsive border rounded-3 mb-3">
                                <table class="table table-sm align-middle">
                                    <thead>
                                        <tr>
                                            <th>Option</th>
                                            <th>Type</th>
                                            <th>Description</th>
                                            <th class="text-end">Qty</th>
                                            <th class="text-end">Unit Price</th>
                                            <th class="text-end">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($quote['items'] as $item): ?>
                                            <tr>
                                                <td>
                                                    <?php if ((int) $item['is_optional'] === 1): ?>
                                                        <label class="d-inline-flex align-items-center gap-1 mb-0" style="cursor:pointer;">
                                                            <input type="checkbox"
                                                                   class="form-check-input optional-toggle mt-0"
                                                                   name="optional_items[]"
                                                                   value="<?= (int) $item['id'] ?>"
                                                                   data-amount="<?= (float) $item['line_total'] ?>"
                                                                   checked>
                                                            <span class="badge bg-primary-subtle text-primary">Optional</span>
                                                        </label>
                                                    <?php else: ?>
                                                        <span class="badge bg-light text-secondary border">Required</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="small text-muted"><?= Helpers::e($item['item_type']) ?></td>
                                                <td class="fw-medium"><?= Helpers::e($item['description']) ?></td>
                                                <td class="text-end"><?= (int) $item['qty'] ?></td>
                                                <td class="text-end"><?= Helpers::e(Helpers::formatPeso($item['unit_price'])) ?></td>
                                                <td class="text-end fw-semibold"><?= Helpers::e(Helpers::formatPeso($item['line_total'])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr class="table-light">
                                            <td colspan="5" class="text-end fw-semibold">Selected Total</td>
                                            <td class="text-end fw-bold text-primary fs-5" id="quoteDynamicTotal">
                                                <?= Helpers::e(Helpers::formatPeso($quote['subtotal'])) ?>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span class="small text-muted">
                                    Declining applies a <?= Helpers::e(Helpers::formatPeso($quote['diagnostic_fee'])) ?> diagnostic fee.
                                </span>
                                <div class="d-flex gap-2">
                                    <button type="submit"
                                            name="decision"
                                            value="deny"
                                            class="btn btn-outline-danger"
                                            data-confirm-title="Deny this repair quote?"
                                            data-confirm-text="A diagnostic fee of <?= Helpers::e(Helpers::formatPeso($quote['diagnostic_fee'])) ?> will apply and your device will be prepared for return."
                                            data-confirm-btn="Yes, deny quote"
                                            data-loading-text="Updating quote…">
                                        <i class="bi bi-x-lg"></i>Deny Quote
                                    </button>
                                    <button type="submit" name="decision" value="approve" class="btn btn-primary fw-semibold">
                                        <i class="bi bi-check-lg"></i>Approve Quote
                                    </button>
                                </div>
                            </div>
                        </form>
                        <script>
                        (function() {
                            const requiredTotal = <?= json_encode(array_reduce($quote['items'], fn($c, $i) => $c + ((int)$i['is_optional'] === 0 ? (float)$i['line_total'] : 0), 0.0)) ?>;
                            const checkboxes = document.querySelectorAll('.optional-toggle');
                            const totalEl = document.getElementById('quoteDynamicTotal');
                            function recompute() {
                                let sum = requiredTotal;
                                checkboxes.forEach(cb => { if (cb.checked) sum += parseFloat(cb.dataset.amount || '0'); });
                                totalEl.textContent = '₱' + sum.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                            }
                            checkboxes.forEach(cb => cb.addEventListener('change', recompute));
                        })();
                        </script>
                    <?php else: ?>
                        <div class="table-responsive border rounded-3">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr><th>Type</th><th>Description</th><th class="text-end">Qty</th><th class="text-end">Total</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($quote['items'] as $item): ?>
                                        <tr class="<?= (int) $item['customer_accepted'] === 0 ? 'text-decoration-line-through text-muted' : '' ?>">
                                            <td class="small text-muted"><?= Helpers::e($item['item_type']) ?></td>
                                            <td>
                                                <?= Helpers::e($item['description']) ?>
                                                <?php if ((int) $item['is_optional'] === 1): ?>
                                                    <span class="badge bg-light text-secondary border ms-1">Optional</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end"><?= (int) $item['qty'] ?></td>
                                            <td class="text-end fw-medium"><?= Helpers::e(Helpers::formatPeso($item['line_total'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-light">
                                        <td colspan="3" class="text-end fw-semibold">Approved Total</td>
                                        <td class="text-end fw-bold"><?= Helpers::e(Helpers::formatPeso($quote['approved_total'])) ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php
        $quoteHistoryDomId = 'rtCustQuoteHist_' . (int) $ticket['id'];
        require dirname(__DIR__) . '/components/QuoteHistoryAccordion.php';
        ?>

        <!-- Billing & Release Method -->
        <?php if ($canSelectRelease || $invoice || !empty($ticket['release_method'])): ?>
            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-box-seam me-2 text-primary"></i>Billing & Release Preference</div>
                <div class="card-body">
                    <?php if ($invoice): ?>
                        <div class="d-flex justify-content-between align-items-center p-3 rounded-3 bg-light border mb-3">
                            <div>
                                <div class="small text-muted">Invoice <span class="font-monospace"><?= Helpers::e($invoice['invoice_number']) ?></span></div>
                                <div class="fw-bold fs-5"><?= Helpers::e(Helpers::formatPeso($invoice['total_amount'])) ?></div>
                            </div>
                            <span class="badge rounded-pill px-3 py-2 <?= $invoice['payment_status'] === 'Paid' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning border border-warning-subtle' ?>">
                                <?= Helpers::e($invoice['payment_status']) ?>
                            </span>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($ticket['delivery_tracking_no'])): ?>
                        <div class="alert alert-info py-2 px-3 small mb-3">
                            <i class="bi bi-truck me-1"></i>
                            <strong>Delivery:</strong> <?= Helpers::e($ticket['delivery_courier']) ?> · Tracking <code class="fw-semibold"><?= Helpers::e($ticket['delivery_tracking_no']) ?></code>
                        </div>
                    <?php endif; ?>

                    <?php if ($canSelectRelease): ?>
                        <form method="POST" action="<?= Helpers::e(Helpers::url('/portal/release-method')) ?>" class="row g-2 align-items-end">
                            <?= Csrf::field() ?>
                            <div class="col-sm-8">
                                <label class="form-label">Preferred Release Method</label>
                                <select name="release_method" class="form-select">
                                    <option value="Pickup" <?= ($ticket['release_method'] ?? '') === 'Pickup' ? 'selected' : '' ?>>Branch Pickup (<?= Helpers::e($ticket['branch_name']) ?>)</option>
                                    <option value="Delivery" <?= ($ticket['release_method'] ?? '') === 'Delivery' ? 'selected' : '' ?>>Courier Delivery</option>
                                </select>
                            </div>
                            <div class="col-sm-4">
                                <button type="submit" class="btn btn-primary w-100">Save Method</button>
                            </div>
                        </form>
                    <?php endif; ?>

                    <div class="small text-muted mt-3">
                        <i class="bi bi-info-circle me-1"></i><?= Helpers::e($ticket['unclaimed_policy_note']) ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Progress Notes -->
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-journal-text me-2 text-primary"></i>Technician Progress Notes</div>
            <div class="card-body">
                <?php if (empty($notes)): ?>
                    <p class="text-muted small mb-0">No progress notes posted yet.</p>
                <?php else: ?>
                    <?php foreach ($notes as $n): ?>
                        <div class="pb-3 mb-3 border-bottom last-border-none">
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <strong class="text-dark"><?= Helpers::e($n['author_name']) ?></strong>
                                <span><?= Helpers::e(Helpers::formatDateTime($n['created_at'])) ?></span>
                            </div>
                            <div class="small"><?= nl2br(Helpers::e($n['note'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right Column: Timeline & Live Chat -->
    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-clock-history me-2 text-primary"></i>Status Timeline</div>
            <div class="card-body">
                <ul class="rt-timeline">
                    <?php foreach ($history as $h): ?>
                        <li class="rt-timeline-item">
                            <span class="rt-timeline-dot"></span>
                            <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                <span class="status-badge <?= Helpers::e(Helpers::statusBadgeClass($h['new_status'])) ?>">
                                    <?= Helpers::e($h['new_status']) ?>
                                </span>
                                <span class="small text-muted"><?= Helpers::e(Helpers::formatDateTime($h['created_at'])) ?></span>
                            </div>
                            <?php if (!empty($h['remarks'])): ?>
                                <div class="small text-muted mt-1"><?= Helpers::e($h['remarks']) ?></div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div class="card"
             id="rt-chat-widget"
             data-ticket-id="<?= (int) $ticket['id'] ?>"
             data-poll-url="<?= Helpers::e(Helpers::url('/api/chat/' . $ticket['id'])) ?>"
             data-send-url="<?= Helpers::e(Helpers::url('/api/chat/' . $ticket['id'])) ?>"
             data-current-role="customer"
             data-csrf="<?= Helpers::e(Csrf::token()) ?>"
             data-last-id="<?= $lastMsgId ?>"
             data-terminal="<?= $ticket['status'] === 'Released' ? '1' : '0' ?>">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-chat-dots me-2 text-primary"></i>Chat with Technician</span>
                <span class="badge bg-success-subtle text-success border border-success-subtle">Live · 5s sync</span>
            </div>
            <div class="card-body">
                <div class="chat-messages mb-3" id="rt-chat-messages">
                    <?php if (empty($messages)): ?>
                        <div class="text-center text-muted small py-5 rt-chat-empty">No messages yet. Ask your technician a question!</div>
                    <?php else: ?>
                        <?php foreach ($messages as $m): ?>
                            <?php $isMine = $m['sender_type'] === 'customer'; ?>
                            <div class="chat-bubble <?= $isMine ? 'chat-bubble-mine' : 'chat-bubble-theirs' ?>">
                                <div class="chat-meta">
                                    <strong><?= Helpers::e($m['sender_name']) ?></strong> · <?= Helpers::e($m['created_at']) ?>
                                </div>
                                <div><?= nl2br(Helpers::e($m['message'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <form id="rt-chat-form" class="d-flex gap-2">
                    <input type="text" id="rt-chat-input" class="form-control" placeholder="Write a message..." required maxlength="1000">
                    <button type="submit" class="btn btn-primary px-3"><i class="bi bi-send"></i></button>
                </form>
                <div id="rt-chat-status" class="small text-muted mt-1"></div>
            </div>
        </div>
    </div>
</div>

<script src="<?= Helpers::e(Helpers::url('/assets/js/chat.js')) ?>"></script>
