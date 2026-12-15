<?php
use App\Core\Helpers;
use App\Services\StaffWorkflow;

// Expects $ticket, $currentUser, $workflowMode, $staffWorkflow, and $staffSections.
$isCashDesk = $workflowMode === 'cashier';
$isAdminBench = !$isCashDesk && ($currentUser['role'] ?? '') === 'admin';
$workflowBack = $isCashDesk ? '/cashier' : ($isAdminBench ? '/admin/quotes?branch_id=' . (int) $ticket['branch_id'] : '/technician');
$workflowBackLabel = $isCashDesk ? 'Cash desk' : ($isAdminBench ? 'Quote validation' : 'My bench');
?>
<header class="rt-staff-header">
    <div>
        <a class="rt-staff-back no-print" href="<?= Helpers::e(Helpers::url($workflowBack)) ?>">
            <i class="bi bi-arrow-left" aria-hidden="true"></i><?= Helpers::e($workflowBackLabel) ?>
        </a>
        <p class="rt-staff-eyebrow"><?= $isCashDesk ? 'Cashier workspace' : ($isAdminBench ? 'Administrator review' : 'Technician workspace') ?></p>
        <h1>Ticket <span class="font-monospace"><?= Helpers::e($ticket['ticket_code']) ?></span></h1>
        <p class="rt-staff-intro"><?= Helpers::e($ticket['brand'] . ' ' . $ticket['model']) ?><span aria-hidden="true"> · </span><?= Helpers::e($ticket['customer_name']) ?></p>
    </div>
    <div class="rt-staff-header__side">
        <span class="status-badge <?= Helpers::e(Helpers::statusBadgeClass($ticket['status'])) ?>"><?= Helpers::e($ticket['status']) ?></span>
        <span class="rt-staff-branch"><i class="bi bi-building" aria-hidden="true"></i><?= Helpers::e($ticket['branch_name'] ?? $currentUser['branch_name'] ?? 'Ticket branch') ?></span>
        <?php if ($isCashDesk): ?>
            <a href="<?= Helpers::e(Helpers::url('/cashier/slip/' . (int) $ticket['id'])) ?>" class="btn btn-outline-secondary no-print">
                <i class="bi bi-printer" aria-hidden="true"></i> Print intake slip
            </a>
        <?php endif; ?>
    </div>
</header>

<div class="rt-staff-flow">
    <p class="visually-hidden" id="staffPhaseHelp">Workflow overview. The highlighted phase contains the current ticket status; this is not a record of completed steps.</p>
    <ol class="rt-staff-phases" aria-label="Repair workflow phases" aria-describedby="staffPhaseHelp">
        <?php foreach (StaffWorkflow::stages() as $key => $phase): ?>
            <li class="<?= $staffWorkflow['stage'] === $key ? 'is-current' : '' ?>"
                <?= $staffWorkflow['stage'] === $key ? 'aria-current="step"' : '' ?>>
                <i class="bi <?= Helpers::e($phase['icon']) ?>" aria-hidden="true"></i>
                <span><?= Helpers::e($phase['label']) ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
    <section class="rt-staff-next" data-tone="<?= Helpers::e($staffWorkflow['tone']) ?>" aria-labelledby="staffNextTitle">
        <div>
            <span class="rt-staff-eyebrow"><?= $staffWorkflow['tone'] === 'waiting' ? 'Current handoff' : ($staffWorkflow['tone'] === 'complete' ? 'Completed' : 'Next action') ?></span>
            <h2 id="staffNextTitle"><?= Helpers::e($staffWorkflow['title']) ?></h2>
            <p><?= Helpers::e($staffWorkflow['description']) ?></p>
        </div>
        <a href="<?= Helpers::e($staffWorkflow['target']) ?>" class="btn btn-primary no-print" data-workflow-jump>
            <?= Helpers::e($staffWorkflow['label']) ?><i class="bi bi-arrow-down" aria-hidden="true"></i>
        </a>
    </section>
</div>

<?php if (!empty($staffFacts)): ?>
    <dl class="rt-staff-facts" aria-label="Ticket summary">
        <?php foreach ($staffFacts as $fact): ?>
            <div>
                <dt><?= Helpers::e($fact['label']) ?></dt>
                <dd><?= Helpers::e($fact['value']) ?></dd>
                <?php if (!empty($fact['hint'])): ?><span><?= Helpers::e($fact['hint']) ?></span><?php endif; ?>
            </div>
        <?php endforeach; ?>
    </dl>
<?php endif; ?>

<nav class="rt-staff-jumps no-print" aria-label="Ticket sections">
    <?php foreach ($staffSections as $href => $label): ?>
        <a href="<?= Helpers::e($href) ?>" data-workflow-jump><?= Helpers::e($label) ?></a>
    <?php endforeach; ?>
</nav>
