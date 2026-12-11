<?php
use App\Core\Auth;
use App\Core\Helpers;

$activeRole = $currentRole ?? 'customer';
$staff = $staffUser ?? null;
$returnHref = $staff ? Auth::dashboardPathForRole($staff['role']) : '/';
$returnLabel = $staff ? 'Back to Workspace' : 'Track Repair';

$roles = [
    'customer'   => ['label' => 'Customer',   'icon' => 'bi-person-check', 'target' => 'guideCustomer'],
    'cashier'    => ['label' => 'Cashier',    'icon' => 'bi-inboxes',      'target' => 'guideCashier'],
    'technician' => ['label' => 'Technician', 'icon' => 'bi-tools',        'target' => 'guideTech'],
    'admin'      => ['label' => 'Admin',      'icon' => 'bi-shield-check', 'target' => 'guideAdmin'],
];

$playbooks = [
    'customer' => [
        [
            'num'   => '01',
            'icon'  => 'bi-qr-code-scan',
            'title' => 'Open Your Private Ticket',
            'body'  => 'Scan the intake slip QR code or visit the home portal, then enter your 5-character Ticket Code and 4-digit PIN (last 4 digits of your contact number). Five failed PIN attempts lock portal access for 15 minutes.',
        ],
        [
            'num'   => '02',
            'icon'  => 'bi-check2-circle',
            'title' => 'Approve Quotes & Upgrades',
            'body'  => 'Once a ticket reaches Awaiting Customer Approval, inspect required parts/labor and toggle Optional Upgrades individually. Click Approve Quote to begin bench work, or Deny Quote to return the device.',
        ],
        [
            'num'   => '03',
            'icon'  => 'bi-chat-dots',
            'title' => 'Follow Bench Progress & Chat',
            'body'  => 'Watch live timestamps inside the status timeline, read technician progress notes, and ask questions in the ticket chatbox (auto-polls every 5 seconds).',
        ],
        [
            'num'   => '04',
            'icon'  => 'bi-box-seam',
            'title' => 'Choose Pickup or Delivery',
            'body'  => 'After repair validation and payment, choose Branch Pickup or Courier Delivery directly on your ticket. Verify Code + PIN (or ID note) at release to receive your email e-receipt.',
        ],
    ],
    'cashier' => [
        [
            'num'   => '01',
            'icon'  => 'bi-plus-circle',
            'title' => 'Returning Customer & Catalog Intake',
            'body'  => 'Look up returning customers before creating duplicate profiles, verify email/mobile via OTP when needed, pick Device Type → Brand → Model and Damages from the catalog, and assign a same-branch technician.',
        ],
        [
            'num'   => '02',
            'icon'  => 'bi-printer',
            'title' => 'Intake Slip, QR Tag & Notifications',
            'body'  => 'Saving intake generates a unique 5-char HEX Ticket Code, PIN, and QR tag, dispatches the customer email/SMS summary, and opens a print-ready slip.',
        ],
        [
            'num'   => '03',
            'icon'  => 'bi-clipboard-check',
            'title' => 'Receipt Reconciliation & Billing',
            'body'  => 'Review the technician’s final receipt side-by-side against the approved quote (mismatches are flagged), validate items, and record Cash/GCash/Maya/Card/Bank payment.',
        ],
        [
            'num'   => '04',
            'icon'  => 'bi-patch-check',
            'title' => 'Courier Dispatch & PIN Release',
            'body'  => 'Book courier tracking details for Delivery tickets or verify Ticket Code + Portal PIN (or ID note) at the counter to finalize release and send the digital e-receipt.',
        ],
    ],
    'technician' => [
        [
            'num'   => '01',
            'icon'  => 'bi-search',
            'title' => 'Bench Queue & Start Diagnosis',
            'body'  => 'Pick up assigned tickets from My Bench or scan device labels with the TopBar QR scanner. Click Start Diagnosis to transition from Received to Diagnosing.',
        ],
        [
            'num'   => '02',
            'icon'  => 'bi-cpu',
            'title' => 'Model-Matched Parts & Quote Builder',
            'body'  => 'Select branch stock parts filtered to the device brand/model, request missing stock if needed, mark optional upgrades separately, and submit for Admin validation.',
        ],
        [
            'num'   => '03',
            'icon'  => 'bi-play-circle',
            'title' => 'Stamp Repair Start & Toggle Parts',
            'body'  => 'Once customer approval arrives, click Start Repair to stamp repair_started_at on the ticket and Status Board. Switch between In Repair and Waiting for Parts with progress notes.',
        ],
        [
            'num'   => '04',
            'icon'  => 'bi-receipt',
            'title' => 'Final Receipt or Unrepairable Return',
            'body'  => 'Confirm actual parts/labor used (deducting reserved branch stock) to move to Repaired - For Validation, or document the technical reason for Unrepairable - Ready for Return.',
        ],
    ],
    'admin' => [
        [
            'num'   => '01',
            'icon'  => 'bi-check2-square',
            'title' => 'Quote Validation & Revision Remarks',
            'body'  => 'Inspect pending quotes across branches under Quotes. Approve to trigger customer notification and expiry timers, or return with specific remarks back to the technician.',
        ],
        [
            'num'   => '02',
            'icon'  => 'bi-person-badge',
            'title' => 'Release Handlers & Expiry Automation',
            'body'  => 'Assign a same-branch Cashier or yourself as release handler under Releases, and run manual quote expiry checks directly from Admin Overview alongside scheduled cron runs.',
        ],
        [
            'num'   => '03',
            'icon'  => 'bi-boxes',
            'title' => 'Supplies Restock & Part Requests',
            'body'  => 'Review technician missing-part requests, approve orders, and receive supplier restock invoices in Supplies to replenish branch inventory cleanly.',
        ],
        [
            'num'   => '04',
            'icon'  => 'bi-graph-up-arrow',
            'title' => 'Finances, Branches, Staff & Audit',
            'body'  => 'Track revenue charts with exact ₱ hover tooltips, export filtered invoice CSVs, manage branches, staff accounts & password resets, and inspect the system audit trail.',
        ],
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Role Playbook &amp; Guide | RepairTrack</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::url('/assets/css/auth-stage.css')) ?>" rel="stylesheet">
</head>
<body class="rt-stage-page">
    <?php require dirname(__DIR__) . '/components/VideoBackdrop.php'; ?>

    <div class="rt-stage-shell">
        <header class="rt-stage-topbar">
            <a class="rt-stage-brand" href="<?= Helpers::e(Helpers::url('/')) ?>">
                <span class="rt-stage-brand-mark"><i class="bi bi-wrench-adjustable"></i></span>
                <span>RepairTrack</span>
            </a>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="<?= Helpers::e(Helpers::url($returnHref)) ?>" class="rt-role-pill">
                    <i class="bi bi-arrow-left me-1"></i><?= Helpers::e($returnLabel) ?>
                </a>
                <?php if (!$staff): ?>
                    <a href="<?= Helpers::e(Helpers::url('/staff/login')) ?>" class="rt-role-pill" style="background:rgba(37,99,235,0.28);border-color:rgba(147,197,253,0.45);color:#ffffff;">
                        <i class="bi bi-shield-lock me-1"></i>Staff Sign In
                    </a>
                <?php endif; ?>
            </div>
        </header>

        <section class="rt-stage-hero">
            <div class="rt-brand-wrap">
                <div class="rt-brand-tag"><i class="bi bi-compass"></i> Operations Playbook</div>
                <h1 class="rt-brand-title" style="font-size:clamp(2.1rem,4.4vw,3.4rem);">How every repair flows cleanly.</h1>
                <p class="rt-brand-sub mb-3">
                    A role-by-role guide to RepairTrack—from QR intake and model-matched diagnostics to admin quote validation, bench repair, billing, and verified release.
                </p>
                <div class="rt-role-pills" id="guideHeroPills">
                    <?php foreach ($roles as $rKey => $rMeta): ?>
                        <button type="button"
                                class="rt-role-pill border-1"
                                data-guide-jump="<?= Helpers::e($rKey) ?>"
                                style="cursor:pointer;<?= $activeRole === $rKey ? 'background:rgba(37,99,235,0.34);border-color:rgba(147,197,253,0.6);color:#ffffff;' : '' ?>">
                            <i class="bi <?= Helpers::e($rMeta['icon']) ?> me-1 text-info"></i><?= Helpers::e($rMeta['label']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="rt-hero-frame">
                <img src="<?= Helpers::e(Helpers::url('/assets/img/admin-repair-illustration.jpg')) ?>"
                     alt="RepairTrack multi-branch workshop workflow">
                <div class="rt-hero-caption">
                    <span><i class="bi bi-diagram-3 me-1 text-info"></i>4 Roles · 13 Auditable Statuses</span>
                    <span class="font-monospace text-info" style="font-size:0.74rem;">MNL-01 · CEB-02</span>
                </div>
            </div>
        </section>

        <section class="rt-login-panel" aria-label="Role workflow playbook">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 mb-4 border-bottom">
                <div>
                    <h2 class="mb-1" style="font-size:1.45rem;">Role Workflow &amp; Responsibilities</h2>
                    <p class="small text-muted mb-0">Choose a role to inspect its exact handoffs and rules across the repair lifecycle.</p>
                </div>
                <ul class="nav rt-seg-tabs mb-0" role="tablist">
                    <?php foreach ($roles as $rKey => $rMeta): ?>
                        <li class="nav-item" role="presentation">
                            <button type="button"
                                    class="rt-seg-btn <?= $activeRole === $rKey ? 'active' : '' ?>"
                                    id="tab-<?= Helpers::e($rKey) ?>"
                                    data-bs-toggle="tab"
                                    data-bs-target="#<?= Helpers::e($rMeta['target']) ?>"
                                    data-role-key="<?= Helpers::e($rKey) ?>"
                                    role="tab"
                                    aria-selected="<?= $activeRole === $rKey ? 'true' : 'false' ?>">
                                <i class="bi <?= Helpers::e($rMeta['icon']) ?>"></i>
                                <span><?= Helpers::e($rMeta['label']) ?></span>
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="tab-content">
                <?php foreach ($roles as $rKey => $rMeta): ?>
                    <div class="tab-pane fade <?= $activeRole === $rKey ? 'show active' : '' ?>"
                         id="<?= Helpers::e($rMeta['target']) ?>"
                         role="tabpanel">
                        <div class="row g-3">
                            <?php foreach ($playbooks[$rKey] as $step): ?>
                                <div class="col-md-6">
                                    <article class="rt-step-tile">
                                        <div class="rt-step-head">
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="rt-step-icon"><i class="bi <?= Helpers::e($step['icon']) ?>"></i></span>
                                                <h3 class="h6 fw-bold mb-0"><?= Helpers::e($step['title']) ?></h3>
                                            </div>
                                            <span class="rt-step-num"><?= Helpers::e($step['num']) ?></span>
                                        </div>
                                        <p class="small text-muted mb-0" style="line-height:1.58;"><?= Helpers::e($step['body']) ?></p>
                                    </article>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="rt-lifecycle-bar">
                <span class="small fw-bold text-muted me-1">Pipeline:</span>
                <?php foreach (['Received', 'Diagnosing', 'Awaiting Admin Validation', 'Awaiting Customer Approval', 'In Repair', 'Repaired - For Validation', 'Ready for Pickup', 'Released'] as $idx => $stLabel): ?>
                    <?php if ($idx > 0): ?><i class="bi bi-arrow-right text-muted" style="font-size:0.72rem;"></i><?php endif; ?>
                    <span class="rt-lifecycle-pill"><?= Helpers::e($stLabel) ?></span>
                <?php endforeach; ?>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 mt-3 border-top">
                <a href="<?= Helpers::e(Helpers::url('/')) ?>" class="rt-outline-pill">
                    <i class="bi bi-qr-code-scan"></i>Open Ticket Tracker
                </a>
                <a href="<?= Helpers::e(Helpers::url($staff ? $returnHref : '/staff/login')) ?>" class="rt-login-btn" style="width:auto;padding:0 22px;min-height:42px;">
                    <i class="bi bi-<?= $staff ? 'grid' : 'shield-lock' ?>"></i>
                    <span><?= $staff ? 'Return to My Workspace' : 'Staff Sign In' ?></span>
                </a>
            </div>
        </section>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (function() {
        const heroButtons = document.querySelectorAll('[data-guide-jump]');
        const tabButtons = document.querySelectorAll('.rt-seg-btn[data-role-key]');

        function syncHeroPills(activeKey) {
            heroButtons.forEach(function(btn) {
                const on = btn.getAttribute('data-guide-jump') === activeKey;
                btn.style.background = on ? 'rgba(37,99,235,0.34)' : 'rgba(255,255,255,0.08)';
                btn.style.borderColor = on ? 'rgba(147,197,253,0.6)' : 'rgba(255,255,255,0.15)';
                btn.style.color = on ? '#ffffff' : '#e2e8f0';
            });
        }

        heroButtons.forEach(function(btn) {
            btn.addEventListener('click', function() {
                const role = btn.getAttribute('data-guide-jump');
                const tabBtn = document.getElementById('tab-' + role);
                if (tabBtn && window.bootstrap && bootstrap.Tab) {
                    bootstrap.Tab.getOrCreateInstance(tabBtn).show();
                } else if (tabBtn) {
                    tabBtn.click();
                }
                syncHeroPills(role);
            });
        });

        tabButtons.forEach(function(btn) {
            btn.addEventListener('shown.bs.tab', function() {
                syncHeroPills(btn.getAttribute('data-role-key'));
            });
        });
    })();
    </script>
</body>
</html>
