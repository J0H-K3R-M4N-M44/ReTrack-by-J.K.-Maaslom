<?php
use App\Core\Helpers;

$activeRole = $currentRole ?? 'customer';
?>
<div class="card mb-3">
    <div class="card-body py-3 px-3 d-flex flex-wrap align-items-center gap-3">
        <img src="<?= Helpers::e(Helpers::url('/assets/img/admin-repair-illustration.jpg')) ?>"
             alt="RepairTrack workflow guide overview"
             loading="lazy"
             class="d-none d-md-block flex-shrink-0"
             style="width:140px;height:88px;object-fit:cover;border-radius:10px;border:1px solid var(--rt-border);">
        <div class="flex-grow-1">
            <h2 class="h6 fw-bold mb-1">Role Workflow &amp; Operations Playbook</h2>
            <p class="small text-muted mb-0">
                Select a role below to review step-by-step responsibilities across check-in, model-matched diagnostics, admin validation, cashier billing, and verified release.
            </p>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <ul class="nav rt-tabs mb-0" role="tablist">
            <li class="nav-item"><button class="nav-link <?= $activeRole === 'customer' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#guideCustomer" type="button">Customer</button></li>
            <li class="nav-item"><button class="nav-link <?= $activeRole === 'cashier' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#guideCashier" type="button">Cashier</button></li>
            <li class="nav-item"><button class="nav-link <?= $activeRole === 'technician' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#guideTech" type="button">Technician</button></li>
            <li class="nav-item"><button class="nav-link <?= $activeRole === 'admin' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#guideAdmin" type="button">Admin</button></li>
        </ul>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-primary btn-sm fw-semibold" data-start-tour data-tour-role="<?= Helpers::e($activeRole) ?>">
                <i class="bi bi-compass me-1"></i>Launch Interactive Tour
            </button>
            <a href="<?= Helpers::e(Helpers::url('/')) ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i>Back to Home
            </a>
        </div>
    </div>
</div>

<div class="tab-content">
    <div class="tab-pane fade <?= $activeRole === 'customer' ? 'show active' : '' ?>" id="guideCustomer">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-qr-code me-2 text-primary"></i>1. Opening Your Private Ticket</div>
                    <div class="card-body small">
                        Scan the QR code on your intake slip or visit the homepage. Enter your <strong>5-character Ticket Code</strong> and your <strong>4-digit Portal PIN</strong> (last 4 digits of your contact number). After 5 failed PIN attempts, access locks for 15 minutes for security.
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-check2-circle me-2 text-primary"></i>2. Approving Quotes &amp; Upgrades</div>
                    <div class="card-body small">
                        When your ticket reaches <strong>Awaiting Customer Approval</strong>, review the required items and toggle any <strong>Optional Upgrades</strong> individually. Click <strong>Approve Quote</strong> to authorize work, or <strong>Deny Quote</strong> to prepare your device for return.
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-chat-dots me-2 text-primary"></i>3. Live Technician Chat &amp; Notes</div>
                    <div class="card-body small">
                        Use the built-in chatbox to ask your assigned technician questions (auto-syncs every 5 seconds) and check the <strong>Status Timeline</strong> and <strong>Progress Notes</strong> for live bench updates.
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-box-seam me-2 text-primary"></i>4. Pickup or Delivery Release</div>
                    <div class="card-body small">
                        Once repaired and billed, select <strong>Branch Pickup</strong> or <strong>Courier Delivery</strong> on the portal. Present your Ticket Code &amp; PIN (or valid ID) at release to receive your official E-Receipt.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="tab-pane fade <?= $activeRole === 'cashier' ? 'show active' : '' ?>" id="guideCashier">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-plus-circle me-2 text-primary"></i>1. Intake &amp; Returning Customers</div>
                    <div class="card-body small">
                        Search for a returning customer first to avoid duplicate records. Verify customer phone/email via OTP if needed, pick Device Type → Brand → Model and Damages from the catalog (type only when selecting <em>Other</em>), assign a branch technician, and print the intake slip.
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-clipboard-check me-2 text-primary"></i>2. Receipt Validation, Billing &amp; Release</div>
                    <div class="card-body small">
                        Compare the technician's final receipt against the approved quote (mismatches are highlighted). Record the invoice and payment, print the official A4 receipt, dispatch delivery if requested, and verify Code + PIN before confirming final release.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="tab-pane fade <?= $activeRole === 'technician' ? 'show active' : '' ?>" id="guideTech">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-search me-2 text-primary"></i>1. Diagnosis &amp; Itemized Quotes</div>
                    <div class="card-body small">
                        Open assigned tickets from <strong>My Bench</strong> or scan the device tag using the top-bar <strong>QR Scanner</strong>. Click <strong>Start Diagnosis</strong>, build an itemized quote (marking upgrades as <em>Optional</em>), and submit for Admin validation.
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-tools me-2 text-primary"></i>2. Bench Repair &amp; Final Receipt</div>
                    <div class="card-body small">
                        Once customer approval arrives, click <strong>Start Repair</strong> to stamp <code>repair_started_at</code>. Toggle <em>Waiting for Parts</em> as needed, post customer-visible progress notes, and submit the actual items used in the final receipt when finished.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="tab-pane fade <?= $activeRole === 'admin' ? 'show active' : '' ?>" id="guideAdmin">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-check2-square me-2 text-primary"></i>1. Quote Validation &amp; Release Governance</div>
                    <div class="card-body small">
                        Review pending quotes in <strong>Quotes</strong>—approve to notify customers immediately, or return with revision remarks. Use <strong>Releases</strong> to assign authorized release handlers or release devices personally.
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-graph-up me-2 text-primary"></i>2. Analytics, Finances, Catalog &amp; Audit</div>
                    <div class="card-body small">
                        Monitor revenue and workload on <strong>Overview</strong>, filter &amp; export CSV invoices in <strong>Finances</strong>, manage branches/staff/catalog, and audit every status change, email, SMS, and QR scan under <strong>Audit</strong>. Customize themes and density under <strong>User Menu → Settings</strong>.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
