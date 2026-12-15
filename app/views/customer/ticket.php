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
<link rel="stylesheet" href="<?= Helpers::e(Helpers::url('/assets/css/customer-ticket.css')) ?>">
<div class="rt-portal">
<header class="rt-portal-hero">
    <div>
        <p class="small text-muted mb-1"><?= Helpers::e($ticket['branch_name']) ?></p>
        <h1>Ticket <span class="font-monospace"><?= Helpers::e($ticket['ticket_code']) ?></span></h1>
        <p class="mb-0"><?= Helpers::e($ticket['brand'] . ' ' . $ticket['model']) ?></p>
    </div>
    <div class="rt-portal-current">
        <span class="small text-muted">Current repair status</span>
        <span class="status-badge <?= Helpers::e(Helpers::statusBadgeClass($ticket['status'])) ?>">
            <?= Helpers::e($ticket['status']) ?>
        </span>
    </div>
</header>
<nav class="rt-portal-links" aria-label="Ticket sections">
    <a href="#rtTicketQuote"><i class="bi bi-receipt" aria-hidden="true"></i> Quote</a>
    <a href="#rtTicketTimeline"><i class="bi bi-clock-history" aria-hidden="true"></i> Progress</a>
    <a href="#rt-chat-widget"><i class="bi bi-chat-dots" aria-hidden="true"></i> Messages</a>
</nav>

<div class="row g-4">
    <div class="col-lg-7">
        <?php require __DIR__ . '/quote.php'; ?>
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
                                <label class="form-label" for="rtReleaseMethod">Preferred Release Method</label>
                                <select id="rtReleaseMethod" name="release_method" class="form-select">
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

    </div>

    <div class="col-lg-5">
        <section id="rtTicketTimeline" class="card rt-portal-card mb-4" aria-labelledby="rtTimelineTitle">
            <div class="card-body">
                <div class="rt-portal-section-head">
                    <h2 id="rtTimelineTitle">Repair progress</h2>
                    <span class="small text-muted">Newest first</span>
                </div>
                <ol class="rt-timeline rt-portal-timeline">
                    <?php foreach ($timeline as $event): ?>
                        <li class="rt-timeline-item">
                            <span class="rt-timeline-dot" aria-hidden="true"></span>
                            <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                                <?php if (isset($event['status'])): ?>
                                    <span class="status-badge <?= Helpers::e(Helpers::statusBadgeClass($event['status'])) ?>">
                                        <?= Helpers::e($event['title']) ?>
                                    </span>
                                <?php else: ?>
                                    <strong><?= Helpers::e($event['title']) ?></strong>
                                <?php endif; ?>
                                <time class="small text-muted" datetime="<?= Helpers::e(date(DATE_ATOM, strtotime($event['time']))) ?>">
                                    <?= Helpers::e(Helpers::formatDateTime($event['time'])) ?>
                                </time>
                            </div>
                            <?php if (isset($event['body'])): ?>
                                <div class="small mt-2"><?= nl2br(Helpers::e($event['body'])) ?></div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </section>

        <section class="card rt-portal-card"
             id="rt-chat-widget"
             aria-labelledby="rtChatTitle"
             data-ticket-id="<?= (int) $ticket['id'] ?>"
             data-poll-url="<?= Helpers::e(Helpers::url('/api/chat/' . $ticket['id'] . '?context=customer')) ?>"
             data-send-url="<?= Helpers::e(Helpers::url('/api/chat/' . $ticket['id'] . '?context=customer')) ?>"
             data-current-role="customer"
             data-csrf="<?= Helpers::e(Csrf::token()) ?>"
             data-last-id="<?= $lastMsgId ?>"
             data-terminal="<?= $ticket['status'] === 'Released' ? '1' : '0' ?>">
            <div class="card-body">
                <div class="rt-portal-section-head">
                    <h2 id="rtChatTitle">Messages</h2>
                    <span class="small text-muted">Repair team</span>
                </div>
                <div class="chat-messages mt-3 mb-3" id="rt-chat-messages"
                     role="log" aria-label="Repair conversation" tabindex="0">
                    <?php if (empty($messages)): ?>
                        <div class="text-center text-muted small py-5 rt-chat-empty">No messages yet. You can ask the repair team a question here.</div>
                    <?php else: ?>
                        <?php foreach ($messages as $m): ?>
                            <?php $isMine = $m['sender_type'] === 'customer'; ?>
                            <div class="chat-bubble <?= $isMine ? 'chat-bubble-mine' : 'chat-bubble-theirs' ?>">
                                <div class="chat-meta">
                                    <strong><?= Helpers::e($m['sender_name']) ?></strong> · <?= Helpers::e(Helpers::formatDateTime($m['created_at'])) ?>
                                </div>
                                <div><?= nl2br(Helpers::e($m['message'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <form id="rt-chat-form" class="d-flex gap-2">
                    <label for="rt-chat-input" class="visually-hidden">Message to the repair team</label>
                    <input type="text" id="rt-chat-input" class="form-control" placeholder="Write a message" required maxlength="1000">
                    <button type="submit" class="btn btn-primary px-3"><i class="bi bi-send me-1" aria-hidden="true"></i>Send</button>
                </form>
                <div id="rt-chat-status" class="small text-muted mt-1" role="status"></div>
                <div id="rt-chat-connection" class="small text-muted" role="status"></div>
            </div>
        </section>
    </div>
</div>
</div>

<script defer src="<?= Helpers::e(Helpers::url('/assets/js/customer-ticket.js')) ?>"></script>
<script defer src="<?= Helpers::e(Helpers::url('/assets/js/chat.js')) ?>"></script>
