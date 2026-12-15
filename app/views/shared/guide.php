<?php
use App\Core\Auth;
use App\Core\Helpers;
use App\Services\WalkthroughCatalog;

$activeRole = WalkthroughCatalog::guideRole($currentRole ?? null);
$staffRole = $signedInRole ?? WalkthroughCatalog::staffRole($staffUser ?? null);
$portalReady = !empty($customerAuthenticated);
$tourCards = $guideTours ?? WalkthroughCatalog::guideTours($activeRole, $staffRole, $portalReady);
$roles = [
    'customer' => ['label' => 'Customer', 'icon' => 'bi-person', 'tagline' => 'Follow your repair'],
    'cashier' => ['label' => 'Cashier', 'icon' => 'bi-receipt', 'tagline' => 'Arrival to handoff'],
    'technician' => ['label' => 'Technician', 'icon' => 'bi-tools', 'tagline' => 'Diagnosis to repair'],
    'admin' => ['label' => 'Administrator', 'icon' => 'bi-grid-1x2', 'tagline' => 'Oversee the operation'],
];
$playbooks = [
    'customer' => [
        'eyebrow' => 'Your repair, clearly explained',
        'title' => 'Follow the work from quote to collection.',
        'intro' => 'Keep your intake details handy, review the proposed work, and check the record whenever you need an update.',
        'scope' => 'Your authenticated ticket',
        'scope_detail' => 'Your Ticket Code and Portal PIN open the repair associated with those details.',
        'responsibility' => 'Review a validated quote, choose optional work when offered, read progress, and message the repair team.',
        'handoff' => 'The technician records the repair. The cashier handles payment, dispatch, and customer verification at release.',
        'steps' => [
            ['title' => 'Open the ticket from your intake details', 'body' => 'Use the Ticket Code and Portal PIN provided at intake. Scanning the QR can fill the code; you still enter the PIN. If the details do not match, check with the receiving branch before retrying.'],
            ['title' => 'Review the proposed work before deciding', 'body' => 'A quote becomes available for your decision after administrator validation. Check the required and optional items, the amount, and any response deadline. Review your selection, then confirm approval or decline.'],
            ['title' => 'Follow the recorded progress', 'body' => 'Read the newest timeline events and their timestamps. Use Messages to ask the repair team about the work or a waiting stage. A quote decision and a chat message are separate actions.'],
            ['title' => 'Check billing and collection options', 'body' => 'When the ticket reaches an eligible release or return stage, choose a pickup or delivery preference if offered. Check the invoice and payment status shown in the portal; arrange payment with the branch.'],
            ['title' => 'Complete the verified handoff', 'body' => 'Keep your Ticket Code and PIN ready, and follow the branch’s identity-check instructions. The cashier completes release after the required billing and verification checks.'],
        ],
    ],
    'cashier' => [
        'eyebrow' => 'The front desk workflow',
        'title' => 'Turn an arrival into a verified handoff.',
        'intro' => 'Use the cash desk queues to find the next piece of work, then open the ticket for its current action and supporting records.',
        'scope' => 'Your assigned branch',
        'scope_detail' => 'Cashier queues, technician choices, ticket access, and supply lookup follow your branch scope.',
        'responsibility' => 'Register devices, assign a branch technician, validate final receipts, record collected payments, and verify release.',
        'handoff' => 'Technicians diagnose and repair. Administrators validate quotes, and customers decide whether to approve the proposed work.',
        'steps' => [
            ['title' => 'Record and review the arrival', 'body' => 'Find a returning customer or enter their details. Record the device, serial or IMEI, accessories, and reported issues. For mail-in devices, include courier and tracking details. Review the summary and acknowledgement before creating the ticket.'],
            ['title' => 'Give the customer the tracking details', 'body' => 'The completed intake opens a printable slip. Confirm the Ticket Code and Portal PIN instructions with the customer, and assign an active technician from the receiving branch when ready.'],
            ['title' => 'Validate the actual repair charges', 'body' => 'When the technician submits a final receipt, compare the recorded parts and labor with the accepted quote. Review any differences before validating the receipt for billing.'],
            ['title' => 'Record the payment actually collected', 'body' => 'Review the charges calculated from the recorded receipt or applicable diagnostic fee. Collect payment through the branch’s normal process, then record the amount, method, and reference against the outstanding balance.'],
            ['title' => 'Verify dispatch or release', 'body' => 'Complete required billing and respect any assigned release handler. For delivery, record the courier and tracking information. For final release, verify the matching Ticket Code and PIN or record the government-ID check performed.'],
        ],
    ],
    'technician' => [
        'eyebrow' => 'The bench workflow',
        'title' => 'Make each repair step easy to follow.',
        'intro' => 'Start with My bench, check the current handoff, and keep proposed work, actual work, and customer updates clearly recorded.',
        'scope' => 'Assigned repairs and branch stock',
        'scope_detail' => 'My bench lists your assigned tickets. The status board and supplies workspace use your permitted branch scope.',
        'responsibility' => 'Diagnose, itemize quotes, check parts, record repair progress, and submit the final receipt or an unrepairable assessment.',
        'handoff' => 'An administrator validates the quote; the customer approves or declines it. The cashier validates the final receipt and handles checkout.',
        'steps' => [
            ['title' => 'Inspect the assigned device', 'body' => 'Open a ticket from My bench and check the reported issue, device details, and current handoff. Start diagnosis when the ticket is ready for that step.'],
            ['title' => 'Build a clear repair quote', 'body' => 'Itemize parts, services, and labor, identifying optional items. Submit the quote for administrator validation. If it is returned, review the remarks and revise it before the customer is asked to decide.'],
            ['title' => 'Plan the parts the repair needs', 'body' => 'Check compatible branch stock and available units. Request a missing part or a restock with enough detail to identify it. Request approval or an order does not mean the stock has been received.'],
            ['title' => 'Repair after customer approval', 'body' => 'Start repair after the customer has approved the validated quote. Record useful progress notes, use Waiting for Parts when appropriate, and resume once the required parts are ready.'],
            ['title' => 'Record the actual outcome', 'body' => 'Submit a final receipt with the actual parts and labor used to hand the completed repair to the cashier. If the device cannot be repaired, record the assessment and reason through the available ticket action.'],
        ],
    ],
    'admin' => [
        'eyebrow' => 'The operations workflow',
        'title' => 'Keep decisions and branch handoffs visible.',
        'intro' => 'Use the overview for context, then review the underlying quote, inventory, payment, or staff record before taking action.',
        'scope' => 'All branches or a selected branch',
        'scope_detail' => 'Check the branch scope on dashboards and shared workspaces before interpreting their totals.',
        'responsibility' => 'Validate quotes, oversee branch activity, manage staff and branches, review release assignments, and maintain stock records.',
        'handoff' => 'Cashiers perform intake and checkout. Technicians perform bench actions. Administrator review does not replace the customer’s quote decision.',
        'steps' => [
            ['title' => 'Read the operational context', 'body' => 'Check dashboard scope, open work, collected payments, and team workload. Refresh the totals when needed. Customize widgets to keep the information you use visible.'],
            ['title' => 'Validate the proposed repair', 'body' => 'Review technician quote items and charges. Approve the quote for customer review, or return it with clear remarks. The customer then makes the separate approval or decline decision.'],
            ['title' => 'Keep procurement and receiving distinct', 'body' => 'Review part requests, record orders, and receive deliveries into the correct branch. Receiving creates a supplier invoice and adds the delivered stock. Reservations reduce availability before stock is consumed by a repair.'],
            ['title' => 'Review the checkout handoff', 'body' => 'Follow repaired and returnable devices, assign a same-branch release handler when needed, and review the recorded invoices. Payment and customer-verification checks still apply before release.'],
            ['title' => 'Maintain the operating records', 'body' => 'Manage staff accounts and branches, and use audit and invoice views to review recorded activity. Each staff member can personalize their own workspace; role-specific actions remain governed by the application.'],
        ],
    ],
];
$playbook = $playbooks[$activeRole];
$returnPath = $staffRole ? Auth::dashboardPathForRole($staffRole) : ($portalReady ? '/portal/ticket' : '/track');
$returnLabel = $staffRole ? 'Back to workspace' : ($portalReady ? 'Back to my ticket' : 'Open tracker');
$startPath = '/staff/login';
$startLabel = 'Staff sign in';
if ($activeRole === 'customer') {
    $startPath = $portalReady ? '/portal/ticket' : '/track';
    $startLabel = $portalReady ? 'Open my ticket' : 'Open tracker';
} elseif ($activeRole === $staffRole) {
    $startPath = Auth::dashboardPathForRole($staffRole);
    $startLabel = $activeRole === 'cashier' ? 'Open cash desk' : ($activeRole === 'technician' ? 'Open my bench' : 'Open overview');
} elseif ($staffRole === 'admin' && $activeRole === 'cashier') {
    $startPath = '/cashier';
    $startLabel = 'Review cash desk';
} elseif ($staffRole === 'admin' && $activeRole === 'technician') {
    $startPath = '/admin/quotes';
    $startLabel = 'Open quote validation';
} elseif ($staffRole !== null) {
    $startPath = '/guide?role=' . $staffRole;
    $startLabel = 'Read my role guide';
}
?>
<link rel="stylesheet" href="<?= Helpers::e(Helpers::url('/assets/css/guide.css')) ?>">

<div id="rtGuideHub" class="rt-guide" data-guide-role="<?= Helpers::e($activeRole) ?>">
    <header class="rt-guide-hero">
        <div class="rt-guide-hero-copy">
            <p class="rt-guide-eyebrow"><i class="bi bi-compass" aria-hidden="true"></i> Help &amp; guided walkthroughs</p>
            <h1>Know the next step.</h1>
            <p class="rt-guide-lead">A practical guide to every repair handoff, with short tours of the pages you use.</p>
            <a class="btn btn-outline-secondary" href="<?= Helpers::e(Helpers::url($returnPath)) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> <?= Helpers::e($returnLabel) ?></a>
        </div>
        <div class="rt-guide-hero-note">
            <span class="rt-guide-hero-icon" aria-hidden="true"><i class="bi bi-signpost-split"></i></span>
            <div><strong>Choose your role. Follow the handoff.</strong><p>Read the workflow, then explore a page at your own pace. You stay in control of every repair action.</p></div>
            <span class="rt-guide-format"><i class="bi bi-book" aria-hidden="true"></i> Written guides <span aria-hidden="true">·</span> <i class="bi bi-play-circle" aria-hidden="true"></i> Page tours</span>
        </div>
    </header>

    <nav class="rt-guide-role-nav" aria-label="Choose a role guide">
        <?php foreach ($roles as $roleKey => $roleMeta): ?>
            <a class="rt-guide-role<?= $roleKey === $activeRole ? ' is-active' : '' ?>" href="<?= Helpers::e(Helpers::url('/guide?role=' . $roleKey)) ?>"<?= $roleKey === $activeRole ? ' aria-current="page"' : '' ?>>
                <span class="rt-guide-role-icon" aria-hidden="true"><i class="bi <?= Helpers::e($roleMeta['icon']) ?>"></i></span>
                <span><strong><?= Helpers::e($roleMeta['label']) ?></strong><small><?= Helpers::e($roleMeta['tagline']) ?></small></span>
                <?php if ($roleKey === $activeRole): ?><i class="bi bi-check-circle-fill rt-guide-role-check" aria-hidden="true"></i><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <p class="rt-guide-access-note">
        <?php if ($staffRole !== null): ?>
            <i class="bi bi-person-check" aria-hidden="true"></i> Signed in as <?= Helpers::e($roles[$staffRole]['label']) ?>. Reading another role’s guide keeps your account access the same.
        <?php else: ?>
            <i class="bi bi-book" aria-hidden="true"></i> Everyone can read these role guides. Staff tours become available after sign-in with a permitted account.
        <?php endif; ?>
    </p>

    <div class="rt-guide-workflow-grid">
        <section class="rt-guide-workflow" aria-labelledby="rtGuideWorkflowTitle">
            <header class="rt-guide-section-head">
                <p class="rt-guide-eyebrow"><?= Helpers::e($playbook['eyebrow']) ?></p>
                <h2 id="rtGuideWorkflowTitle"><?= Helpers::e($playbook['title']) ?></h2>
                <p><?= Helpers::e($playbook['intro']) ?></p>
            </header>
            <ol class="rt-guide-steps">
                <?php foreach ($playbook['steps'] as $index => $step): ?>
                    <li class="rt-guide-step">
                        <span class="rt-guide-step-number" aria-hidden="true"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <div><h3><?= Helpers::e($step['title']) ?></h3><p><?= Helpers::e($step['body']) ?></p></div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>

        <aside class="rt-guide-role-summary" aria-labelledby="rtGuideScopeTitle">
            <span class="rt-guide-summary-icon" aria-hidden="true"><i class="bi <?= Helpers::e($roles[$activeRole]['icon']) ?>"></i></span>
            <h2 id="rtGuideScopeTitle"><?= Helpers::e($roles[$activeRole]['label']) ?> at a glance</h2>
            <dl>
                <div><dt>Your scope</dt><dd><strong><?= Helpers::e($playbook['scope']) ?></strong><span><?= Helpers::e($playbook['scope_detail']) ?></span></dd></div>
                <div><dt>Your part</dt><dd><?= Helpers::e($playbook['responsibility']) ?></dd></div>
                <div><dt>The next handoff</dt><dd><?= Helpers::e($playbook['handoff']) ?></dd></div>
            </dl>
            <a class="btn btn-primary" href="<?= Helpers::e(Helpers::url($startPath)) ?>"><?= Helpers::e($startLabel) ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            <a class="rt-guide-text-link" href="#rtGuideTours">Explore the page tours <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
        </aside>
    </div>

    <section id="rtGuideTours" class="rt-guide-tours" aria-labelledby="rtGuideToursTitle">
        <header class="rt-guide-section-head rt-guide-tours-head">
            <div><p class="rt-guide-eyebrow">Learn on the page</p><h2 id="rtGuideToursTitle">Guided walkthroughs</h2><p>Each tour points out the relevant controls and explains the next handoff. Use Back, Next, or close the tour whenever you need.</p></div>
            <span class="rt-guide-tour-count"><?= count($tourCards) ?> tours for this role</span>
        </header>
        <div class="rt-guide-tour-grid">
            <?php foreach ($tourCards as $card): ?>
                <article class="rt-guide-tour-card" data-guide-tour="<?= Helpers::e($card['id']) ?>">
                    <div class="rt-guide-tour-card-top"><i class="bi bi-play-circle" aria-hidden="true"></i><span><?= (int) $card['steps'] ?> steps</span></div>
                    <h3><?= Helpers::e($card['title']) ?></h3>
                    <p class="rt-guide-tour-description"><?= Helpers::e($card['description']) ?></p>
                    <p class="rt-guide-tour-requirement"><i class="bi <?= $card['kind'] === 'locked' ? 'bi-lock' : 'bi-info-circle' ?>" aria-hidden="true"></i><span><?= Helpers::e($card['requirement']) ?></span></p>
                    <?php if ($card['path'] !== null): ?>
                        <a class="btn <?= $card['kind'] === 'tour' ? 'btn-outline-primary' : 'btn-outline-secondary' ?>" href="<?= Helpers::e(Helpers::url($card['path'])) ?>"><?= Helpers::e($card['label']) ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    <?php else: ?>
                        <span class="rt-guide-tour-locked"><i class="bi bi-lock" aria-hidden="true"></i> <?= $staffRole === null ? 'Staff sign-in required' : 'Different staff role required' ?></span>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="rt-guide-tour-help"><i class="bi bi-lightbulb" aria-hidden="true"></i><span>On a supported page, use <strong>Start page tour</strong> near the top. Return to the same control to resume or replay. Tours need JavaScript; this written guide and role selection work without it.</span></p>
    </section>

    <section class="rt-guide-help" aria-labelledby="rtGuideHelpTitle">
        <header class="rt-guide-section-head"><p class="rt-guide-eyebrow">A few useful details</p><h2 id="rtGuideHelpTitle">Before you continue</h2></header>
        <div class="rt-guide-faq-grid">
            <details class="rt-guide-faq"><summary>What changes when I take a tour?</summary><p>A tour explains the page and highlights its controls. It does not submit intake forms, approve quotes, collect payments, change stock, send messages, or move repairs through stages. Complete those actions yourself after reviewing their details.</p></details>
            <details class="rt-guide-faq"><summary>Why is a control or section unavailable?</summary><p>Available actions depend on your signed-in role, branch scope, and the current ticket or request stage. Some sections appear only when the relevant record exists. A tour explains that situation without changing the record to reveal a control.</p></details>
            <details class="rt-guide-faq"><summary>How do I revisit a page tour?</summary><p>Use the page’s tour control to resume or replay. Progress is kept for this browser when browser storage is available. Clearing browser data or using another browser may start the tour again. Tour completion does not mark repair work as complete.</p></details>
            <details class="rt-guide-faq"><summary>Are email and SMS always delivered?</summary><p>Delivery depends on the configured email or SMS provider. Log or mock mode records a notification for review; it does not prove a message reached a recipient. Use the ticket record and recorded workflow state to confirm what the application has saved.</p></details>
        </div>
        <?php if (Helpers::isDemoMode()): ?>
            <div class="rt-guide-demo-note"><i class="bi bi-laptop" aria-hidden="true"></i><div><strong>Using the local demo</strong><p>Demo shortcuts are available only in local demo mode. A page tour is safe to explore without entering sample data. Normal forms still save real changes to this local installation; use the intended demo records when practicing a workflow.</p></div></div>
        <?php endif; ?>
    </section>
</div>
