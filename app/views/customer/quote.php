<?php
use App\Core\Csrf;
use App\Core\Helpers;

$quoteStatus = $quote && !empty($quote['is_overdue']) && $quote['status'] === 'Awaiting Customer Approval'
    ? 'Expired' : ($quote['status'] ?? null);
$initialTotal = 0;
$requiredTotal = 0;
if ($canRespond) {
    foreach ($quote['items'] as $item) {
        $cents = (int) round((float) $item['line_total'] * 100);
        if (!(int) $item['is_optional']) {
            $requiredTotal += $cents;
        }
        if (!(int) $item['is_optional'] || $selectedOptionalIds === null || in_array((int) $item['id'], $selectedOptionalIds, true)) {
            $initialTotal += $cents;
        }
    }
}
?>
<section class="card rt-portal-card mb-4" id="rtTicketQuote" aria-labelledby="rtQuoteTitle">
    <div class="card-body">
        <div class="rt-portal-section-head">
            <div>
                <h2 id="rtQuoteTitle">Repair quote</h2>
                <?php if ($quote): ?>
                    <div class="small text-muted">Version <?= (int) $quote['version'] ?></div>
                <?php endif; ?>
            </div>
            <?php if ($quoteStatus && $quoteStatus !== $ticket['status']): ?>
                <span class="status-badge <?= Helpers::e(Helpers::statusBadgeClass($quoteStatus)) ?>"><?= Helpers::e($quoteStatus) ?></span>
            <?php endif; ?>
        </div>

        <?php if ($review): ?>
            <?php $approving = $review['decision'] === 'approve'; ?>
            <h3 class="h6 mt-3"><?= $approving ? 'Review your approval' : 'Review your decline' ?></h3>
            <?php if ($approving): ?>
                <ul class="rt-quote-lines list-unstyled">
                    <?php foreach ($review['items'] as $item): ?>
                        <li>
                            <span><?= (int) $item['qty'] ?> × <?= Helpers::e($item['description']) ?></span>
                            <strong><?= Helpers::e(Helpers::formatPeso($item['line_total'])) ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="small text-muted">The shop will prepare your device for return. The diagnostic fee below will apply.</p>
            <?php endif; ?>
            <div class="rt-quote-total">
                <span><?= $approving ? 'Total to approve' : 'Diagnostic fee' ?></span>
                <strong id="rtQuoteReviewTotal"><?= Helpers::e(Helpers::formatPeso($review['total_cents'] / 100)) ?></strong>
            </div>
            <form method="POST" action="<?= Helpers::e(Helpers::url('/portal/quote/respond')) ?>" class="rt-portal-actions">
                <?= Csrf::field() ?>
                <input type="hidden" name="quote_id" value="<?= (int) $quote['id'] ?>">
                <input type="hidden" name="review_token" value="<?= Helpers::e($review['token']) ?>">
                <a class="btn btn-outline-secondary" href="<?= Helpers::e(Helpers::url('/portal/ticket?review=' . $review['token'] . '&edit=1')) ?>#rtTicketQuote">Back to quote</a>
                <button type="submit" name="decision" value="<?= $approving ? 'approve' : 'deny' ?>"
                        class="btn <?= $approving ? 'btn-primary' : 'btn-danger' ?>">
                    <?= $approving ? 'Confirm approval' : 'Confirm decline' ?>
                </button>
            </form>

        <?php elseif ($canRespond): ?>
            <p class="small text-muted mt-3">Choose any optional items, then review your decision.
                <?php if ($quote['expires_at']): ?>
                    Respond by <time datetime="<?= Helpers::e(date(DATE_ATOM, strtotime($quote['expires_at']))) ?>"><?= Helpers::e(Helpers::formatDateTime($quote['expires_at'])) ?></time>.
                <?php endif; ?>
            </p>
            <form method="POST" action="<?= Helpers::e(Helpers::url('/portal/quote/respond')) ?>" id="customerQuoteForm"
                  data-required-cents="<?= $requiredTotal ?>" data-currency-symbol="<?= Helpers::e(Helpers::config('app.currency_symbol', '₱')) ?>">
                <?= Csrf::field() ?>
                <input type="hidden" name="quote_id" value="<?= (int) $quote['id'] ?>">
                <ul class="rt-quote-lines list-unstyled">
                    <?php foreach ($quote['items'] as $item): ?>
                        <?php $optional = (int) $item['is_optional'] === 1; ?>
                        <li>
                            <div>
                                <?php if ($optional): ?>
                                    <label class="rt-quote-option">
                                        <input type="checkbox" class="form-check-input" name="optional_items[]" value="<?= (int) $item['id'] ?>"
                                               data-cents="<?= (int) round((float) $item['line_total'] * 100) ?>"
                                               <?= $selectedOptionalIds === null || in_array((int) $item['id'], $selectedOptionalIds, true) ? 'checked' : '' ?>>
                                        <span class="fw-semibold"><?= Helpers::e($item['description']) ?></span>
                                    </label>
                                <?php else: ?>
                                    <div class="fw-semibold"><?= Helpers::e($item['description']) ?></div>
                                <?php endif; ?>
                                <div class="small text-muted">
                                    <?= $optional ? 'Optional' : 'Required' ?> · <?= (int) $item['qty'] ?> × <?= Helpers::e(Helpers::formatPeso($item['unit_price'])) ?>
                                </div>
                            </div>
                            <strong><?= Helpers::e(Helpers::formatPeso($item['line_total'])) ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="rt-quote-total">
                    <span>Selected total</span>
                    <output id="quoteDynamicTotal" aria-live="polite"><?= Helpers::e(Helpers::formatPeso($initialTotal / 100)) ?></output>
                </div>
                <div class="rt-portal-actions">
                    <button type="submit" name="decision" value="review_deny" class="btn btn-outline-danger">Review decline</button>
                    <button type="submit" name="decision" value="review_approve" class="btn btn-primary">Review approval</button>
                </div>
            </form>

        <?php elseif ($quote): ?>
            <?php $approved = $quoteStatus === 'Approved by Customer'; ?>
            <?php if ($quoteStatus === 'Expired'): ?>
                <p class="small text-muted mt-3">The response deadline passed. Contact the shop for your next steps.</p>
            <?php elseif ($quoteStatus === 'Denied by Customer'): ?>
                <p class="small text-muted mt-3">You declined this repair quote. See the ticket’s billing and release details for next steps.</p>
            <?php endif; ?>
            <ul class="rt-quote-lines list-unstyled">
                <?php foreach ($quote['items'] as $item): ?>
                    <?php $included = !$approved || (int) $item['customer_accepted'] === 1; ?>
                    <li>
                        <span>
                            <?= (int) $item['qty'] ?> × <?= Helpers::e($item['description']) ?>
                            <?php if (!$included): ?><small class="d-block text-muted">Not included in approval</small><?php endif; ?>
                        </span>
                        <strong class="<?= $included ? '' : 'text-muted' ?>"><?= Helpers::e(Helpers::formatPeso($item['line_total'])) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php
            $feeApplies = in_array($quoteStatus, ['Denied by Customer', 'Expired'], true);
            $amount = $approved ? $quote['approved_total'] : ($feeApplies ? $quote['diagnostic_fee'] : $quote['subtotal']);
            ?>
            <div class="rt-quote-total">
                <span><?= $approved ? 'Approved total' : ($feeApplies ? 'Diagnostic fee' : 'Quoted total') ?></span>
                <strong><?= Helpers::e(Helpers::formatPeso($amount)) ?></strong>
            </div>

        <?php else: ?>
            <p class="small text-muted my-3 mb-0">
                <?= $quoteInReview ? 'The shop is reviewing a quote. It will appear here when it is ready for your decision.' : 'Your quote will appear here once the shop has reviewed it.' ?>
            </p>
        <?php endif; ?>

        <?php if ($quoteHistory): ?>
            <div class="rt-quote-history">
                <h3 class="h6">Previous quotes</h3>
                <?php foreach ($quoteHistory as $previous): ?>
                    <details>
                        <summary>
                            Version <?= (int) $previous['version'] ?>
                            <span class="text-muted">· <?= Helpers::e(Helpers::formatDate($previous['created_at'])) ?></span>
                        </summary>
                        <ul class="rt-quote-lines list-unstyled mb-0">
                            <?php foreach ($previous['items'] as $item): ?>
                                <li>
                                    <span><?= (int) $item['qty'] ?> × <?= Helpers::e($item['description']) ?></span>
                                    <strong><?= Helpers::e(Helpers::formatPeso($item['line_total'])) ?></strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="small text-muted mt-2">
                            <?php if ($previous['status'] === 'Approved by Customer'): ?>
                                Approved total <?= Helpers::e(Helpers::formatPeso($previous['approved_total'])) ?>
                            <?php else: ?>
                                <?= Helpers::e($previous['status'] === 'Awaiting Customer Approval' ? 'Previous version' : $previous['status']) ?>
                                · Quoted total <?= Helpers::e(Helpers::formatPeso($previous['subtotal'])) ?>
                            <?php endif; ?>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
