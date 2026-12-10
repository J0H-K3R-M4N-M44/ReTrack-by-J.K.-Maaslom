<?php
use App\Core\Csrf;
use App\Core\Helpers;
?>
<style>
.rt-hero-split {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr);
    gap: 28px;
    align-items: center;
    padding: 18px 0 32px;
}
@media (max-width: 991.98px) {
    .rt-hero-split {
        grid-template-columns: 1fr;
        gap: 20px;
        padding: 8px 0 24px;
    }
}
.rt-hero-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--rt-primary);
    background: var(--rt-primary-soft);
    padding: 5px 12px;
    border-radius: 999px;
    margin-bottom: 14px;
}
.rt-hero-title {
    font-size: clamp(1.85rem, 3.2vw, 2.75rem);
    font-weight: 800;
    letter-spacing: -0.03em;
    line-height: 1.12;
    color: var(--rt-ink);
    margin-bottom: 14px;
}
.rt-hero-lede {
    font-size: 1rem;
    color: var(--rt-ink-secondary);
    max-width: 560px;
    margin-bottom: 20px;
}
.rt-trust-row {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 18px;
    font-size: 0.84rem;
    font-weight: 500;
    color: var(--rt-ink-secondary);
    margin-bottom: 22px;
}
.rt-section {
    padding: 28px 0;
    border-top: 1px solid var(--rt-border);
}
.rt-step-num {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.78rem;
    font-weight: 700;
    color: var(--rt-primary);
}
.rt-faq details {
    background: var(--rt-surface);
    border: 1px solid var(--rt-border);
    border-radius: 10px;
    padding: 12px 16px;
    margin-bottom: 8px;
}
.rt-faq summary {
    font-weight: 600;
    cursor: pointer;
    color: var(--rt-ink);
    list-style: none;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.rt-faq summary::after {
    content: "+";
    font-weight: 700;
    color: var(--rt-primary);
}
.rt-faq details[open] summary::after {
    content: "−";
}
.rt-faq p {
    margin: 8px 0 0;
    font-size: 0.885rem;
    color: var(--rt-ink-secondary);
}
</style>

<!-- 1. Split Hero: Value Proposition + Instant Embedded Ticket Tracker -->
<section class="rt-hero-split" aria-labelledby="hero-title">
    <div>
        <div class="rt-hero-eyebrow">
            <i class="bi bi-shield-check"></i> No Customer Account Required
        </div>
        <h1 class="rt-hero-title" id="hero-title">
            Your repair, clearly recorded.<br>From check-in to release.
        </h1>
        <p class="rt-hero-lede">
            Follow your device's exact status, review itemized repair quotes with optional upgrades, message your assigned technician, and choose branch pickup or courier delivery—all with one private code and PIN.
        </p>
        <div class="rt-trust-row">
            <span><i class="bi bi-lock-fill text-primary me-1"></i>Private 5-char code + 4-digit PIN</span>
            <span><i class="bi bi-file-earmark-check-fill text-primary me-1"></i>Itemized quote approval</span>
            <span><i class="bi bi-chat-dots-fill text-primary me-1"></i>Direct technician chat</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="#how-it-works" class="btn btn-outline-secondary btn-sm">How it works</a>
            <a href="#prepare" class="btn btn-outline-secondary btn-sm">Before your visit</a>
            <a href="#faq" class="btn btn-outline-secondary btn-sm">FAQs</a>
            <a href="<?= Helpers::e(Helpers::url('/guide')) ?>" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-book me-1"></i>Customer &amp; Staff Guide
            </a>
            <button type="button" class="btn btn-primary btn-sm" data-start-tour data-tour-role="customer">
                <i class="bi bi-compass me-1"></i>Interactive Tour
            </button>
        </div>

        <figure class="mt-3 mb-0 p-2 rounded-3" style="background:var(--rt-surface);border:1px solid var(--rt-border);">
            <img src="<?= Helpers::e(Helpers::url('/assets/img/hero-workshop.jpg')) ?>"
                 alt="RepairTrack technician bench and diagnostic workstation"
                 class="w-100 d-block"
                 style="height:210px;object-fit:cover;border-radius:10px;border:1px solid var(--rt-border);">
            <figcaption class="small text-muted px-1 pt-2 d-flex align-items-center gap-2">
                <i class="bi bi-tools text-primary"></i>
                <span>Multi-branch repair benches &middot; Photo-documented intake &amp; live status updates</span>
            </figcaption>
        </figure>
    </div>

    <!-- Embedded Live Repair Tracker Card -->
    <div id="tracker-card">
        <div class="card rt-auth-card">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-0">Track Your Repair</h2>
                        <div class="small text-muted">Enter the credentials printed on your intake slip</div>
                    </div>
                    <i class="bi bi-qr-code-scan fs-4 text-primary" aria-hidden="true"></i>
                </div>

                <?php if (!empty($prefillCode)): ?>
                    <div class="alert alert-primary py-2 px-3 small mb-3 d-flex align-items-center gap-2">
                        <i class="bi bi-qr-code"></i>
                        <div>Ticket <strong class="font-monospace"><?= Helpers::e($prefillCode) ?></strong> loaded from QR. Enter your 4-digit PIN.</div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= Helpers::e(Helpers::url('/track')) ?>" id="trackForm">
                    <?= Csrf::field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="ticket_code">Ticket Code (5-char HEX)</label>
                        <input type="text"
                               id="ticket_code"
                               name="ticket_code"
                               class="form-control form-control-lg text-uppercase font-monospace"
                               maxlength="5"
                               required
                               value="<?= Helpers::e($prefillCode ?? '') ?>"
                               placeholder="A3F9C"
                               style="letter-spacing:0.12em;">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="portal_pin">Portal PIN <span class="text-muted fw-normal">(Last 4 digits of your phone)</span></label>
                        <input type="password"
                               id="portal_pin"
                               name="portal_pin"
                               class="form-control form-control-lg font-monospace"
                               maxlength="4"
                               pattern="[0-9]{4}"
                               inputmode="numeric"
                               required
                               <?= !empty($prefillCode) ? 'autofocus' : '' ?>
                               placeholder="••••"
                               style="letter-spacing:0.25em;">
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 fw-semibold">
                        <i class="bi bi-arrow-right-circle"></i>View Repair Status
                    </button>
                </form>

                <?php if (Helpers::isDemoMode()): ?>
                    <div class="border-top mt-3 pt-3">
                        <div class="small text-muted fw-medium mb-2">Quick demo tickets (offline mode):</div>
                        <div class="rt-demo-chips">
                            <button type="button" class="btn btn-sm rt-demo-chip" onclick="fillDemo('D9A1F','4504')">
                                <span class="font-monospace fw-semibold text-primary">D9A1F</span> · Quote Approval
                            </button>
                            <button type="button" class="btn btn-sm rt-demo-chip" onclick="fillDemo('E2B6C','4505')">
                                <span class="font-monospace fw-semibold text-primary">E2B6C</span> · In Repair
                            </button>
                            <button type="button" class="btn btn-sm rt-demo-chip" onclick="fillDemo('5E4C1','4511')">
                                <span class="font-monospace fw-semibold text-primary">5E4C1</span> · Ready for Pickup
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- 2. How It Works (4-Step Repair Journey) -->
<section class="rt-section" id="how-it-works">
    <div class="mb-3">
        <div class="small text-uppercase fw-bold text-primary" style="letter-spacing:0.06em;">How it works</div>
        <h2 class="h4 fw-bold mb-1">A transparent repair process from counter to collection.</h2>
    </div>
    <div class="row g-3">
        <div class="col-md-3 col-sm-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="rt-step-num mb-2">01 · CHECK-IN</div>
                    <h3 class="h6 fw-bold">Device Intake &amp; QR Slip</h3>
                    <p class="small text-muted mb-0">Our cashier records your device, accessories, and reported issue, then gives you a printable QR slip, 5-char code, and 4-digit PIN via email and SMS.</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="rt-step-num mb-2">02 · ESTIMATE</div>
                    <h3 class="h6 fw-bold">Diagnosis &amp; Quote Control</h3>
                    <p class="small text-muted mb-0">A technician diagnoses the fault and submits an itemized quote. Once validated, you can toggle optional upgrades and approve or decline right on your portal.</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="rt-step-num mb-2">03 · BENCH WORK</div>
                    <h3 class="h6 fw-bold">Timestamped Repair &amp; Chat</h3>
                    <p class="small text-muted mb-0">Track the exact repair start time, read technician progress notes, and message your technician directly in real time.</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="rt-step-num mb-2">04 · RELEASE</div>
                    <h3 class="h6 fw-bold">Validated Billing &amp; Pickup</h3>
                    <p class="small text-muted mb-0">Cashiers verify actual parts against your approved quote, record payment (Cash, GCash, Maya, Bank, or Card), and release via branch pickup or courier delivery with an E-Receipt.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-3 overflow-hidden" style="border-radius:12px;">
        <div class="row g-0 align-items-center">
            <div class="col-md-5">
                <img src="<?= Helpers::e(Helpers::url('/assets/img/services-repair.jpg')) ?>"
                     alt="Precision smartphone, laptop, and console hardware servicing"
                     loading="lazy"
                     class="w-100 h-100 d-block"
                     style="min-height:200px;max-height:260px;object-fit:cover;">
            </div>
            <div class="col-md-7">
                <div class="card-body p-4">
                    <div class="small text-uppercase fw-bold text-primary mb-1" style="letter-spacing:0.06em;">Precision Bench Standards</div>
                    <h3 class="h5 fw-bold mb-2">Transparent diagnostics &amp; branch-stocked parts</h3>
                    <p class="small text-muted mb-3">
                        Every ticket is matched only with model-verified replacement parts from your branch inventory. You review itemized pricing and optional upgrades before any bench work starts.
                    </p>
                    <div class="d-flex flex-wrap gap-3 small fw-medium">
                        <span><i class="bi bi-check2-circle text-primary me-1"></i>Model-matched supplies</span>
                        <span><i class="bi bi-check2-circle text-primary me-1"></i>Exact repair timestamps</span>
                        <span><i class="bi bi-check2-circle text-primary me-1"></i>Itemized A4 e-receipt</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 3. Before Your Visit Checklist -->
<section class="rt-section" id="prepare">
    <div class="mb-3">
        <div class="small text-uppercase fw-bold text-primary" style="letter-spacing:0.06em;">Before your visit</div>
        <h2 class="h4 fw-bold mb-1">A quick checklist for a smoother check-in.</h2>
    </div>
    <div class="row g-3">
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <i class="bi bi-plug fs-4 text-primary d-block mb-2"></i>
                    <h3 class="h6 fw-bold">Bring related accessories</h3>
                    <p class="small text-muted mb-0">Include your charger, cable, or adapter if the issue involves power or charging. All included accessories are listed on your intake slip.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <i class="bi bi-card-checklist fs-4 text-primary d-block mb-2"></i>
                    <h3 class="h6 fw-bold">Describe what happened</h3>
                    <p class="small text-muted mb-0">You don't need to know the technical fault—simply note when it started, any drops or liquid exposure, and error symptoms.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <i class="bi bi-phone-vibrate fs-4 text-primary d-block mb-2"></i>
                    <h3 class="h6 fw-bold">Use an active phone &amp; email</h3>
                    <p class="small text-muted mb-0">Your contact number's last 4 digits serve as your Portal PIN, and status/quote alerts are delivered directly to your verified email and phone.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 4. Plain-Language FAQ -->
<section class="rt-section rt-faq" id="faq">
    <div class="mb-3">
        <div class="small text-uppercase fw-bold text-primary" style="letter-spacing:0.06em;">Common questions</div>
        <h2 class="h4 fw-bold mb-1">Questions, answered plainly.</h2>
    </div>
    <div class="row g-3">
        <div class="col-lg-6">
            <details>
                <summary>Do I need to create an account to track my repair?</summary>
                <p>No account or password is required. Simply enter the 5-character Ticket Code from your intake slip and the last 4 digits of your contact number as your Portal PIN.</p>
            </details>
            <details>
                <summary>Does scanning the QR code unlock my ticket automatically?</summary>
                <p>No—for your privacy, scanning the QR code only pre-fills your Ticket Code. You still enter your 4-digit Portal PIN to view quotes, chat, or choose a release method.</p>
            </details>
            <details>
                <summary>What happens if I decline a repair quote?</summary>
                <p>You can decline any quote on the portal. Your ticket moves to <em>Denied - Ready for Return</em>, any disclosed diagnostic fee applies, and you can select branch pickup or delivery.</p>
            </details>
        </div>
        <div class="col-lg-6">
            <details>
                <summary>Can I choose optional upgrades without approving everything?</summary>
                <p>Yes. Required repair items and optional upgrades are listed separately on your quote—you can check or uncheck each optional upgrade individually and see your updated total before approving.</p>
            </details>
            <details>
                <summary>What payment and release methods are supported?</summary>
                <p>Branches record payments via Cash, GCash, Maya, Bank Transfer, or Card. Once ready, choose either Branch Pickup or Courier Delivery right on your tracking portal.</p>
            </details>
            <details>
                <summary>How do I get a printed official receipt?</summary>
                <p>Upon release, an electronic receipt is automatically emailed to you, and the branch cashier can print an official A4 receipt directly from the Cash Desk.</p>
            </details>
        </div>
    </div>
</section>

<script>
function fillDemo(code, pin) {
    document.getElementById('ticket_code').value = code;
    document.getElementById('portal_pin').value = pin;
    document.getElementById('portal_pin').focus();
}
</script>
