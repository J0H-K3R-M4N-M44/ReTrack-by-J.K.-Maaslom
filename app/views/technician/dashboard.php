<?php
use App\Core\Auth;
use App\Core\Helpers;
use App\Services\StaffWorkflow;
$currentUser = Auth::user() ?? [];
?>
<link rel="stylesheet" href="<?= Helpers::e(Helpers::url('/assets/css/staff-workflows.css')) ?>">
<div class="rt-staff rt-staff--queue" data-staff-workspace="technician-queue">
    <header class="rt-staff-header">
        <div>
            <p class="rt-staff-eyebrow">Technician · <?= Helpers::e($currentUser['branch_name'] ?? 'Your branch') ?></p>
            <h1>My bench</h1>
            <p class="rt-staff-intro">Your assigned devices, with the next step for each repair.</p>
        </div>
        <a href="<?= Helpers::e(Helpers::url('/board')) ?>" class="btn btn-outline-secondary"><i class="bi bi-kanban" aria-hidden="true"></i> Status board</a>
    </header>
    <section class="rt-staff-queue" aria-labelledby="staffQueueTitle">
        <div class="rt-staff-queue-heading">
            <div>
                <h2 id="staffQueueTitle">Assigned tickets</h2>
                <p>All stages, including completed handoffs. Most recently updated first.</p>
            </div>
            <span class="rt-staff-page-count"><?= count($tickets) ?> on this page <span aria-hidden="true">·</span> <?= (int) $pagination['total'] ?> assigned</span>
        </div>
        <?php if (empty($tickets)): ?>
            <div class="rt-staff-empty">
                <i class="bi bi-tools" aria-hidden="true"></i>
                <h3>No tickets assigned yet</h3>
                <p>Incoming devices appear here after the cash desk assigns them to you. Use the status board to review branch activity.</p>
            </div>
        <?php else: ?>
            <ol class="rt-staff-queue-list">
                <?php foreach ($tickets as $t): $queueAction = StaffWorkflow::queueAction($t, 'technician'); ?>
                    <li class="rt-ticket-row">
                        <div class="rt-ticket-row__identity">
                            <span class="rt-staff-eyebrow font-monospace"><?= Helpers::e($t['ticket_code']) ?></span>
                            <h3><?= Helpers::e($t['brand'] . ' ' . $t['model']) ?></h3>
                            <p><?= Helpers::e($t['device_type']) ?></p>
                            <span class="rt-staff-help">Repair started: <?= Helpers::e(Helpers::formatDateTime($t['repair_started_at'])) ?></span>
                        </div>
                        <div class="rt-ticket-row__customer">
                            <span class="rt-staff-label">Customer & reported issue</span>
                            <strong><?= Helpers::e($t['customer_name']) ?></strong>
                            <p class="rt-ticket-row__issue"><?= Helpers::e($t['reported_issue']) ?></p>
                        </div>
                        <div class="rt-ticket-row__stage">
                            <span class="status-badge <?= Helpers::e(Helpers::statusBadgeClass($t['status'])) ?>"><?= Helpers::e($t['status']) ?></span>
                            <p><i class="bi bi-arrow-return-right" aria-hidden="true"></i><?= Helpers::e($queueAction['label']) ?></p>
                            <?php if ($aging = Helpers::agingBadge($t['status'], $t['updated_at'] ?? null)): ?>
                                <span class="rt-staff-aging" title="<?= Helpers::e($aging['title']) ?>"><i class="bi bi-clock-history" aria-hidden="true"></i><?= Helpers::e($aging['label']) ?></span>
                            <?php endif; ?>
                            <span class="rt-staff-help">Updated <?= Helpers::e(Helpers::formatDateTime($t['updated_at'])) ?></span>
                        </div>
                        <a class="btn btn-outline-primary rt-ticket-row__open" href="<?= Helpers::e(Helpers::url('/technician/ticket/' . (int) $t['id']) . $queueAction['target']) ?>" aria-label="Open ticket <?= Helpers::e($t['ticket_code']) ?>">Open <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
    <?php require __DIR__ . '/../components/TicketPages.php'; ?>
</div>
