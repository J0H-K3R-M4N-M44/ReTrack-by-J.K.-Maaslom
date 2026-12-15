<?php
use App\Core\Auth;
use App\Core\Helpers;
use App\Services\StaffWorkflow;
$currentUser = Auth::user() ?? [];
$tabDefs = [
    'intake' => ['label' => 'Intake & diagnosis', 'icon' => 'bi-inbox', 'help' => 'Assign incoming devices and follow diagnosis.'],
    'validation' => ['label' => 'Receipt validation', 'icon' => 'bi-clipboard-check', 'help' => 'Compare the final work with the accepted quote before billing.'],
    'payment' => ['label' => 'Payment', 'icon' => 'bi-credit-card', 'help' => 'Review repair charges or diagnostic fees and record payments.'],
    'release' => ['label' => 'Release & return', 'icon' => 'bi-box-arrow-up-right', 'help' => 'Check payment and customer verification before the final handoff.'],
];
$rows = $pagination['rows'];
?>
<link rel="stylesheet" href="<?= Helpers::e(Helpers::url('/assets/css/staff-workflows.css')) ?>">
<div class="rt-staff rt-staff--queue" data-staff-workspace="cashier-queue">
    <header class="rt-staff-header">
        <div>
            <p class="rt-staff-eyebrow">Front desk · <?= Helpers::e(($currentUser['role'] ?? '') === 'admin' ? 'All branches' : ($currentUser['branch_name'] ?? 'Your branch')) ?></p>
            <h1>Cash desk</h1>
            <p class="rt-staff-intro">Move each device from arrival to a verified handoff.</p>
        </div>
        <?php if (($currentUser['role'] ?? '') === 'cashier'): ?>
            <a href="<?= Helpers::e(Helpers::url('/cashier/intake')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i> New intake</a>
        <?php endif; ?>
    </header>
    <section class="rt-staff-queue-tools" aria-label="Cash desk queues and search">
        <nav class="rt-staff-queue-tabs" aria-label="Cash desk queues">
            <?php foreach ($tabDefs as $key => $meta): ?>
                <a class="<?= $search === '' && $activeTab === $key ? 'is-active' : '' ?>" href="<?= Helpers::e(Helpers::url('/cashier?tab=' . $key)) ?>" <?= $search === '' && $activeTab === $key ? 'aria-current="page"' : '' ?>>
                    <i class="bi <?= Helpers::e($meta['icon']) ?>" aria-hidden="true"></i>
                    <span><?= Helpers::e($meta['label']) ?></span><?php if (isset($counts[$key])): ?><span class="rt-staff-count"><?= (int) $counts[$key] ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <form method="GET" action="<?= Helpers::e(Helpers::url('/cashier')) ?>" class="rt-staff-search" role="search">
            <div>
                <label for="staffQueueSearch">Find a ticket across queues</label>
                <input id="staffQueueSearch" type="search" name="q" class="form-control" value="<?= Helpers::e($search) ?>" placeholder="Ticket code, customer, or device model">
            </div>
            <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search" aria-hidden="true"></i> Search</button>
            <?php if ($search !== ''): ?><a href="<?= Helpers::e(Helpers::url('/cashier')) ?>" class="btn btn-outline-secondary">Clear search</a><?php endif; ?>
        </form>
        <p class="rt-staff-help mb-0"><?= $search === '' ? 'Queue counts cover all matching tickets in your branch scope. A ticket can appear in more than one queue.' : 'Search covers matching tickets in your branch scope, including completed handoffs.' ?></p>
    </section>
    <section class="rt-staff-queue" aria-labelledby="staffQueueTitle">
        <div class="rt-staff-queue-heading">
            <div>
                <h2 id="staffQueueTitle"><?= $search !== '' ? 'Search results' : Helpers::e($tabDefs[$activeTab]['label']) ?></h2>
                <p><?= $search !== '' ? 'Matches for “' . Helpers::e($search) . '” across all queues.' : Helpers::e($tabDefs[$activeTab]['help']) ?></p>
            </div>
            <span class="rt-staff-page-count"><?= count($rows) ?> on this page <span aria-hidden="true">·</span> <?= (int) $pagination['total'] ?> total</span>
        </div>
        <?php if (empty($rows)): ?>
            <div class="rt-staff-empty">
                <i class="bi <?= $search !== '' ? 'bi-search' : 'bi-check2-circle' ?>" aria-hidden="true"></i>
                <h3><?= $search !== '' ? 'No matching tickets' : 'This queue is clear' ?></h3>
                <p><?= $search !== '' ? 'Try a ticket code, a customer name, or another device model.' : 'Tickets that need this step will appear here. Check another queue for the rest of the workflow.' ?></p>
            </div>
        <?php else: ?>
            <ol class="rt-staff-queue-list">
                <?php foreach ($rows as $t): $queueAction = StaffWorkflow::queueAction($t, 'cashier'); ?>
                    <li class="rt-ticket-row">
                        <div class="rt-ticket-row__identity">
                            <span class="rt-staff-eyebrow font-monospace"><?= Helpers::e($t['ticket_code']) ?></span>
                            <h3><?= Helpers::e($t['brand'] . ' ' . $t['model']) ?></h3>
                            <p><?= Helpers::e($t['device_type']) ?><?php if (($currentUser['role'] ?? '') === 'admin'): ?> · <?= Helpers::e($t['branch_name'] ?? '') ?><?php endif; ?></p>
                            <span class="rt-staff-help">Technician: <?= Helpers::e($t['technician_name'] ?? 'Unassigned') ?></span>
                        </div>
                        <div class="rt-ticket-row__customer">
                            <span class="rt-staff-label">Customer</span>
                            <strong><?= Helpers::e($t['customer_name']) ?></strong>
                            <span><?= Helpers::e($t['customer_contact']) ?></span>
                            <span class="rt-staff-help">Payment: <?= Helpers::e($t['payment_status'] ?? 'No invoice') ?></span>
                        </div>
                        <div class="rt-ticket-row__stage">
                            <span class="status-badge <?= Helpers::e(Helpers::statusBadgeClass($t['status'])) ?>"><?= Helpers::e($t['status']) ?></span>
                            <p><i class="bi bi-arrow-return-right" aria-hidden="true"></i><?= Helpers::e($queueAction['label']) ?></p>
                            <?php if ($aging = Helpers::agingBadge($t['status'], $t['updated_at'] ?? null)): ?>
                                <span class="rt-staff-aging" title="<?= Helpers::e($aging['title']) ?>"><i class="bi bi-clock-history" aria-hidden="true"></i><?= Helpers::e($aging['label']) ?></span>
                            <?php endif; ?>
                            <span class="rt-staff-help">Updated <?= Helpers::e(Helpers::formatDateTime($t['updated_at'])) ?></span>
                        </div>
                        <a class="btn btn-outline-primary rt-ticket-row__open" href="<?= Helpers::e(Helpers::url('/cashier/ticket/' . (int) $t['id']) . $queueAction['target']) ?>" aria-label="Open ticket <?= Helpers::e($t['ticket_code']) ?>">Open <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
    <?php require __DIR__ . '/../components/TicketPages.php'; ?>
</div>
