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
            'body'  => 'Scan the intake QR or enter your 5-char Ticket Code + 4-digit PIN. Five failed checks trigger a 15-min lockout.',
        ],
        [
            'num'   => '02',
            'icon'  => 'bi-check2-circle',
            'title' => 'Approve Quotes & Upgrades',
            'body'  => 'Review itemized parts/labor, toggle Optional Upgrades individually, then Approve or Deny directly from the portal.',
        ],
        [
            'num'   => '03',
            'icon'  => 'bi-chat-dots',
            'title' => 'Live Bench Chat & Notes',
            'body'  => 'Track live status timestamps, read technician progress notes, and chat in real time (auto-polls every 5 seconds).',
        ],
        [
            'num'   => '04',
            'icon'  => 'bi-box-seam',
            'title' => 'Pickup or Courier Release',
            'body'  => 'Pick Branch Pickup or Courier Delivery after billing. Present Code + PIN at release to receive your email e-receipt.',
        ],
    ],
    'cashier' => [
        [
            'num'   => '01',
            'icon'  => 'bi-plus-circle',
            'title' => 'Customer Lookup & Catalog Intake',
            'body'  => 'Find returning customers, verify OTP contacts, pick Device Type → Brand → Model & Issue, and assign a technician.',
        ],
        [
            'num'   => '02',
            'icon'  => 'bi-printer',
            'title' => 'Slip, QR Tag & Alerts',
            'body'  => 'Intake generates a unique 5-char HEX Ticket Code, PIN, and QR label, dispatches email/SMS, and prints the slip.',
        ],
        [
            'num'   => '03',
            'icon'  => 'bi-clipboard-check',
            'title' => 'Receipt Check & Billing',
            'body'  => 'Compare the final technician receipt against the approved quote (mismatches highlighted), validate, and record payment.',
        ],
        [
            'num'   => '04',
            'icon'  => 'bi-patch-check',
            'title' => 'Delivery & PIN Release',
            'body'  => 'Log courier tracking for deliveries or verify Ticket Code + PIN (or ID note) at pickup to finalize release & e-receipt.',
        ],
    ],
    'technician' => [
        [
            'num'   => '01',
            'icon'  => 'bi-search',
            'title' => 'Bench Queue & Start Diagnosis',
            'body'  => 'Open assigned tickets from My Bench or scan labels via TopBar QR, then click Start Diagnosis to inspect.',
        ],
        [
            'num'   => '02',
            'icon'  => 'bi-cpu',
            'title' => 'Model-Matched Quote Builder',
            'body'  => 'Select compatible branch stock parts, request missing parts if needed, flag optional upgrades, and submit to Admin.',
        ],
        [
            'num'   => '03',
            'icon'  => 'bi-play-circle',
            'title' => 'Stamp Repair Start & Parts',
            'body'  => 'After customer approval, click Start Repair to stamp repair_started_at and toggle Waiting for Parts with notes.',
        ],
        [
            'num'   => '04',
            'icon'  => 'bi-receipt',
            'title' => 'Final Receipt or Return',
            'body'  => 'Submit actual parts/labor used (deducting reserved branch stock) for validation, or document an unrepairable reason.',
        ],
    ],
    'admin' => [
        [
            'num'   => '01',
            'icon'  => 'bi-check2-square',
            'title' => 'Quote Validation & Remarks',
            'body'  => 'Approve pending quotes to notify customers with expiry timers, or return quotes with revision notes to technicians.',
        ],
        [
            'num'   => '02',
            'icon'  => 'bi-person-badge',
            'title' => 'Release Handlers & Expiry',
            'body'  => 'Assign same-branch Cashiers (or yourself) under Releases and trigger manual quote expiry checks on Overview.',
        ],
        [
            'num'   => '03',
            'icon'  => 'bi-boxes',
            'title' => 'Supplies & Stock Requests',
            'body'  => 'Approve technician missing-part requests and receive supplier restock invoices to keep branch stock accurate.',
        ],
        [
            'num'   => '04',
            'icon'  => 'bi-graph-up-arrow',
            'title' => 'Finances, Staff & Audit',
            'body'  => 'Monitor ₱ revenue charts, export filtered invoice CSVs, manage branches/staff password resets, and review audit logs.',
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
<body class="rt-login-page" style="padding:clamp(14px,2.2vw,28px);">
    <?php require dirname(__DIR__) . '/components/VideoBackdrop.php'; ?>

    <main class="rt-guide-shell">
        <!-- Left Side: RepairTrack Identity, Workshop Preview & Navigation -->
        <div class="rt-brand-wrap">
            <a class="rt-stage-brand mb-3" href="<?= Helpers::e(Helpers::url('/')) ?>">
                <span class="rt-stage-brand-mark"><i class="bi bi-wrench-adjustable"></i></span>
                <span>RepairTrack</span>
            </a>
            <div>
                <div class="rt-brand-tag mb-2"><i class="bi bi-compass"></i> Operations Playbook</div>
            </div>
            <h1 class="rt-brand-title" style="font-size:clamp(1.85rem,3.2vw,2.65rem);margin-bottom:10px;">
                How every repair flows cleanly.
            </h1>
            <p class="rt-brand-sub mb-3" style="font-size:0.94rem;line-height:1.55;">
                One connected workflow across QR intake, diagnostics, admin validation, bench repair, billing, and verified release.
            </p>

            <div class="rt-hero-frame mb-3">
                <img src="<?= Helpers::e(Helpers::url('/assets/img/admin-repair-illustration.jpg')) ?>"
                     alt="RepairTrack multi-branch workshop workflow">
                <div class="rt-hero-caption">
                    <span><i class="bi bi-diagram-3 me-1 text-info"></i>4 Roles · 13 Stages</span>
                    <span class="font-monospace text-info" style="font-size:0.72rem;">MNL-01 · CEB-02</span>
                </div>
            </div>

            <div class="rt-role-pills mb-3" id="guideHeroPills">
                <?php foreach ($roles as $rKey => $rMeta): ?>
                    <button type="button"
                            class="rt-role-pill border-1"
                            data-guide-jump="<?= Helpers::e($rKey) ?>"
                            style="cursor:pointer;<?= $activeRole === $rKey ? 'background:rgba(37,99,235,0.34);border-color:rgba(147,197,253,0.6);color:#ffffff;' : '' ?>">
                        <i class="bi <?= Helpers::e($rMeta['icon']) ?> me-1 text-info"></i><?= Helpers::e($rMeta['label']) ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="rt-role-pills">
                <a href="<?= Helpers::e(Helpers::url($returnHref)) ?>" class="rt-role-pill">
                    <i class="bi bi-arrow-left me-1"></i><?= Helpers::e($returnLabel) ?>
                </a>
                <?php if (!$staff): ?>
                    <a href="<?= Helpers::e(Helpers::url('/staff/login')) ?>" class="rt-role-pill" style="background:rgba(37,99,235,0.28);border-color:rgba(147,197,253,0.45);color:#ffffff;">
                        <i class="bi bi-shield-lock me-1"></i>Staff Sign In
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Side: Crisp Playbook Card (Fits Single Viewport Without Scrolling) -->
        <section class="rt-login-panel" style="padding:clamp(20px,2.5vw,28px);" aria-label="Role workflow playbook">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
                <div>
                    <h2 class="mb-0" style="font-size:1.3rem;">Role Workflow &amp; Rules</h2>
                    <div class="small text-muted">Switch roles to view exact handoffs.</div>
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
                                    style="padding:6px 12px;font-size:0.8rem;"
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
                        <div class="row g-2">
                            <?php foreach ($playbooks[$rKey] as $step): ?>
                                <div class="col-md-6">
                                    <article class="rt-step-tile" style="padding:14px;gap:8px;">
                                        <div class="rt-step-head">
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="rt-step-icon" style="width:32px;height:32px;font-size:0.95rem;"><i class="bi <?= Helpers::e($step['icon']) ?>"></i></span>
                                                <h3 class="mb-0 fw-bold" style="font-size:0.9rem;"><?= Helpers::e($step['title']) ?></h3>
                                            </div>
                                            <span class="rt-step-num"><?= Helpers::e($step['num']) ?></span>
                                        </div>
                                        <p class="small text-muted mb-0" style="font-size:0.8rem;line-height:1.45;"><?= Helpers::e($step['body']) ?></p>
                                    </article>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="rt-lifecycle-bar" style="margin-top:14px;padding-top:12px;">
                <span class="small fw-bold text-muted me-1" style="font-size:0.74rem;">Pipeline:</span>
                <?php foreach (['Received', 'Diagnosing', 'Validation', 'Approval', 'In Repair', 'Billing', 'Ready', 'Released'] as $idx => $stLabel): ?>
                    <?php if ($idx > 0): ?><i class="bi bi-arrow-right text-muted" style="font-size:0.68rem;"></i><?php endif; ?>
                    <span class="rt-lifecycle-pill" style="font-size:0.7rem;padding:3px 8px;"><?= Helpers::e($stLabel) ?></span>
                <?php endforeach; ?>
            </div>
        </section>
    </main>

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
