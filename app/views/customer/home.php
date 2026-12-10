<?php
use App\Core\Csrf;
use App\Core\Helpers;
?>
<style>
/* ==========================================================================
   RepairTrack Editorial Homepage (Aligned with integrity-review layout,
   Flat Zero-Gradient Solid Colors & Responsive Zero-Overflow Grid)
   ========================================================================== */
.rt-lp {
    color: var(--rt-ink);
}
.rt-lp-hero {
    background: #0f172a;
    color: #f8fafc;
    border: 1px solid #1e293b;
    border-radius: 16px;
    padding: clamp(24px, 4vw, 48px);
    margin-bottom: 28px;
}
.rt-lp-hero-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.12fr) minmax(0, 0.88fr);
    gap: clamp(24px, 4vw, 48px);
    align-items: start;
}
@media (max-width: 991.98px) {
    .rt-lp-hero-grid {
        grid-template-columns: 1fr;
    }
}
.rt-lp-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 0.74rem;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: #93c5fd;
    margin-bottom: 14px;
}
.rt-lp-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #3b82f6;
    display: inline-block;
}
.rt-lp-dot.is-live {
    background: #22c55e;
}
.rt-lp-hero h1 {
    font-size: clamp(2rem, 3.8vw, 3.15rem);
    font-weight: 800;
    line-height: 1.06;
    letter-spacing: -0.035em;
    color: #ffffff;
    margin-bottom: 16px;
}
.rt-lp-hero h1 em {
    font-style: normal;
    color: #93c5fd;
}
.rt-lp-hero-lede {
    font-size: 1rem;
    line-height: 1.68;
    color: #cbd5e1;
    max-width: 580px;
    margin-bottom: 22px;
}
.rt-lp-hero-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 22px;
}
.rt-lp-hero-trust {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 18px;
    font-size: 0.82rem;
    color: #cbd5e1;
    margin-bottom: 18px;
}
.rt-lp-hero-trust i {
    color: #93c5fd;
}
.rt-lp-hero-meta {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 0.78rem;
    color: #94a3b8;
}
.rt-lp-showcase {
    background: #17243a;
    border: 1px solid #263854;
    border-radius: 14px;
    padding: 18px;
    color: #f8fafc;
}
.rt-lp-showcase-photo {
    margin: 0 0 14px;
    position: relative;
    border-radius: 10px;
    overflow: hidden;
    border: 1px solid #263854;
}
.rt-lp-showcase-photo img {
    width: 100%;
    height: 168px;
    object-fit: cover;
    display: block;
}
.rt-lp-showcase-photo figcaption {
    background: rgba(15, 23, 42, 0.82);
    color: #e2e8f0;
    font-size: 0.74rem;
    font-weight: 600;
    padding: 6px 12px;
}
.rt-lp-tracker-box {
    background: var(--rt-surface);
    color: var(--rt-ink);
    border: 1px solid var(--rt-border);
    border-radius: 12px;
    padding: 18px;
}
.rt-lp-mini-timeline {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 8px;
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px solid #263854;
}
@media (max-width: 575.98px) {
    .rt-lp-mini-timeline {
        grid-template-columns: 1fr;
    }
}
.rt-lp-mini-step {
    background: #111c2e;
    border: 1px solid #263854;
    border-radius: 8px;
    padding: 8px 10px;
    font-size: 0.72rem;
}
.rt-lp-mini-step.is-current {
    border-color: #3b82f6;
}

/* Section Typography & Spacing */
.rt-lp-sec {
    padding: 36px 0;
    border-top: 1px solid var(--rt-border);
}
.rt-lp-sec-eyebrow {
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: var(--rt-primary);
    margin-bottom: 6px;
}
.rt-lp-sec-title {
    font-size: clamp(1.35rem, 2.3vw, 1.85rem);
    font-weight: 800;
    letter-spacing: -0.025em;
    color: var(--rt-ink);
    margin-bottom: 8px;
}
.rt-lp-sec-sub {
    font-size: 0.94rem;
    color: var(--rt-ink-secondary);
    max-width: 680px;
}

/* Interactive Hardware Teardown */
.rt-teardown-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 24px;
    align-items: start;
}
@media (max-width: 991.98px) {
    .rt-teardown-grid {
        grid-template-columns: 1fr;
    }
}
.rt-teardown-visual {
    background: var(--rt-surface);
    border: 1px solid var(--rt-border);
    border-radius: 14px;
    padding: 16px;
}
.rt-teardown-photo {
    margin: 0 0 14px;
    border-radius: 10px;
    overflow: hidden;
    border: 1px solid var(--rt-border);
}
.rt-teardown-photo img {
    width: 100%;
    height: 190px;
    object-fit: cover;
    display: block;
}
.rt-teardown-photo figcaption {
    font-size: 0.72rem;
    color: var(--rt-ink-muted);
    padding: 6px 10px;
    background: var(--rt-surface-subtle);
}
.rt-exploded-rig {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.rt-layer-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 12px;
    border-radius: 8px;
    border: 1px solid var(--rt-border);
    background: var(--rt-surface-subtle);
    font-size: 0.8rem;
    cursor: pointer;
    transition: border-color 160ms ease, background-color 160ms ease, transform 160ms ease;
}
.rt-layer-item:hover,
.rt-layer-item.is-active {
    border-color: var(--rt-primary);
    background: var(--rt-primary-soft);
    transform: translateX(4px);
}
.rt-layer-tag {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.72rem;
    font-weight: 600;
    color: var(--rt-primary);
}
.rt-teardown-card {
    background: var(--rt-surface);
    border: 1px solid var(--rt-border);
    border-radius: 12px;
    padding: 16px 18px;
    cursor: pointer;
    transition: border-color 160ms ease, background-color 160ms ease;
}
.rt-teardown-card.is-active {
    border-color: var(--rt-primary);
    background: var(--rt-primary-soft);
}

/* Dark Shared Record & Interactive 3-Step Intake Preview */
.rt-lp-dark-panel {
    background: #0f172a;
    color: #f8fafc;
    border: 1px solid #1e293b;
    border-radius: 14px;
    padding: 22px;
}
.rt-preview-tabs {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
    margin-bottom: 14px;
}
.rt-preview-btn {
    border: 1px solid #334155;
    background: #1e293b;
    color: #cbd5e1;
    border-radius: 8px;
    padding: 8px 10px;
    font-size: 0.78rem;
    font-weight: 600;
    text-align: left;
    cursor: pointer;
    transition: border-color 150ms ease, background-color 150ms ease, color 150ms ease;
}
.rt-preview-btn.is-active {
    border-color: #3b82f6;
    background: #1d4ed8;
    color: #ffffff;
}
.rt-preview-stage {
    background: var(--rt-surface);
    color: var(--rt-ink);
    border: 1px solid var(--rt-border);
    border-radius: 10px;
    padding: 16px;
}

.rt-step-num {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.76rem;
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
.rt-closing-cta {
    background: #0f172a;
    color: #f8fafc;
    border: 1px solid #1e293b;
    border-radius: 14px;
    padding: 28px 32px;
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    margin-top: 12px;
}
@media (prefers-reduced-motion: reduce) {
    .rt-layer-item, .rt-teardown-card, .rt-preview-btn {
        transition: none !important;
    }
}
</style>

<div class="rt-lp" id="top">

    <!-- 1. HERO: Editorial Value Proposition + Workshop Visual & Live Tracker -->
    <section class="rt-lp-hero" aria-labelledby="hero-title">
        <div class="rt-lp-hero-grid">
            <div>
                <div class="rt-lp-eyebrow">
                    <span class="rt-lp-dot"></span> Repair updates, without the guesswork
                </div>
                <h1 id="hero-title">
                    Your repair, clearly recorded.<br>
                    <em>From check-in to collection.</em>
                </h1>
                <p class="rt-lp-hero-lede">
                    One place for the details that matter: device intake, estimate decisions, service messages, and recorded handoffs. Follow the updates your repair team has shared, without relying on scattered messages or guesswork.
                </p>
                <div class="rt-lp-hero-actions">
                    <a class="btn btn-primary fw-semibold px-4" href="#tracker-card">
                        Track your repair <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                    <a class="btn btn-outline-light fw-semibold px-3" href="#services">See how checks work</a>
                    <a class="btn btn-outline-light fw-semibold px-3" href="<?= Helpers::e(Helpers::url('/guide')) ?>">
                        <i class="bi bi-book me-1"></i>Customer Guide
                    </a>
                </div>
                <div class="rt-lp-hero-trust">
                    <span><i class="bi bi-shield-lock me-1"></i>Private code + PIN</span>
                    <span><i class="bi bi-file-earmark-check me-1"></i>Itemized estimate decisions</span>
                    <span><i class="bi bi-diagram-3 me-1"></i>Branch custody history</span>
                </div>
                <div class="rt-lp-hero-meta">
                    <span class="rt-lp-dot is-live"></span> A shared record for customers and repair teams
                </div>
            </div>

            <!-- Right Showcase + Embedded Live Ticket Tracker -->
            <aside class="rt-lp-showcase" id="tracker-card" aria-label="Track your repair and workflow preview">
                <figure class="rt-lp-showcase-photo">
                    <img src="<?= Helpers::e(Helpers::url('/assets/img/hero-workshop.jpg')) ?>"
                         alt="Technician carefully working on a laptop at a repair bench"
                         loading="eager">
                    <figcaption><i class="bi bi-tools me-1 text-info"></i>Careful work. Clear records.</figcaption>
                </figure>

                <div class="rt-lp-tracker-box">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <h2 class="h6 fw-bold mb-0">Track Your Repair</h2>
                            <div class="small text-muted">Enter credentials from your intake slip</div>
                        </div>
                        <i class="bi bi-qr-code-scan fs-5 text-primary" aria-hidden="true"></i>
                    </div>

                    <?php if (!empty($prefillCode)): ?>
                        <div class="alert alert-primary py-2 px-3 small mb-2 d-flex align-items-center gap-2">
                            <i class="bi bi-qr-code"></i>
                            <div>Ticket <strong class="font-monospace"><?= Helpers::e($prefillCode) ?></strong> loaded from QR. Enter your 4-digit PIN.</div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= Helpers::e(Helpers::url('/track')) ?>" id="trackForm">
                        <?= Csrf::field() ?>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1" for="ticket_code">Ticket Code</label>
                                <input type="text"
                                       id="ticket_code"
                                       name="ticket_code"
                                       class="form-control text-uppercase font-monospace"
                                       maxlength="5"
                                       required
                                       value="<?= Helpers::e($prefillCode ?? '') ?>"
                                       placeholder="A3F9C"
                                       style="letter-spacing:0.12em;">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1" for="portal_pin">Portal PIN</label>
                                <input type="password"
                                       id="portal_pin"
                                       name="portal_pin"
                                       class="form-control font-monospace"
                                       maxlength="4"
                                       pattern="[0-9]{4}"
                                       inputmode="numeric"
                                       required
                                       <?= !empty($prefillCode) ? 'autofocus' : '' ?>
                                       placeholder="••••"
                                       style="letter-spacing:0.2em;">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            <i class="bi bi-arrow-right-circle me-1"></i>View Repair Status
                        </button>
                    </form>

                    <?php if (Helpers::isDemoMode()): ?>
                        <div class="border-top mt-2 pt-2">
                            <div class="small text-muted fw-medium mb-1" style="font-size:0.74rem;">Quick demo tickets (offline only):</div>
                            <div class="rt-demo-chips">
                                <button type="button" class="btn btn-sm rt-demo-chip" onclick="fillDemo('D9A1F','4504')">
                                    <span class="font-monospace fw-semibold text-primary">D9A1F</span> · Quote
                                </button>
                                <button type="button" class="btn btn-sm rt-demo-chip" onclick="fillDemo('E2B6C','4505')">
                                    <span class="font-monospace fw-semibold text-primary">E2B6C</span> · Repair
                                </button>
                                <button type="button" class="btn btn-sm rt-demo-chip" onclick="fillDemo('5E4C1','4511')">
                                    <span class="font-monospace fw-semibold text-primary">5E4C1</span> · Pickup
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="rt-lp-mini-timeline" aria-hidden="true">
                    <div class="rt-lp-mini-step">
                        <div class="fw-semibold text-success"><i class="bi bi-check2 me-1"></i>Checked in</div>
                        <div style="color:#94a3b8;">Device &amp; condition logged</div>
                    </div>
                    <div class="rt-lp-mini-step is-current">
                        <div class="fw-semibold text-info"><i class="bi bi-clipboard-check me-1"></i>Estimate review</div>
                        <div style="color:#94a3b8;">Itemized quote approval</div>
                    </div>
                    <div class="rt-lp-mini-step">
                        <div class="fw-semibold text-white"><i class="bi bi-wrench me-1"></i>Repair &amp; QA</div>
                        <div style="color:#94a3b8;">Timestamped progress</div>
                    </div>
                </div>
            </aside>
        </div>
    </section>

    <!-- 2. INTERACTIVE HARDWARE TEARDOWN (#services) -->
    <section class="rt-lp-sec" id="services" aria-labelledby="services-title">
        <div class="mb-4">
            <div class="rt-lp-sec-eyebrow">Interactive hardware teardown</div>
            <h2 class="rt-lp-sec-title" id="services-title">Good repairs start with careful checks.</h2>
            <p class="rt-lp-sec-sub">Click any hardware layer or inspection step below to see how our technicians document assemblies from counter intake through QA.</p>
        </div>

        <div class="rt-teardown-grid mb-4">
            <div class="rt-teardown-visual">
                <figure class="rt-teardown-photo">
                    <img src="<?= Helpers::e(Helpers::url('/assets/img/services-repair.jpg')) ?>"
                         alt="Computer repair service work in progress"
                         loading="lazy">
                    <figcaption>Precision multi-branch bench inspection &amp; parts verification</figcaption>
                </figure>
                <div class="rt-exploded-rig" id="rtExplodedRig">
                    <div class="rt-layer-item is-active" data-layer-idx="0">
                        <span class="rt-layer-tag">01 · Display &amp; Hinge</span>
                        <span class="small text-muted">LCD / OLED / eDP</span>
                    </div>
                    <div class="rt-layer-item" data-layer-idx="1">
                        <span class="rt-layer-tag">02 · Top Case &amp; Input</span>
                        <span class="small text-muted">Keyboard &amp; Trackpad</span>
                    </div>
                    <div class="rt-layer-item" data-layer-idx="2">
                        <span class="rt-layer-tag">03 · Logic Board &amp; CPU</span>
                        <span class="small text-muted">Power Rails &amp; Charging IC</span>
                    </div>
                    <div class="rt-layer-item" data-layer-idx="3">
                        <span class="rt-layer-tag">04 · NVMe, RAM &amp; Cooling</span>
                        <span class="small text-muted">Model-Matched Supplies</span>
                    </div>
                    <div class="rt-layer-item" data-layer-idx="3">
                        <span class="rt-layer-tag">05 · Base Chassis &amp; Battery</span>
                        <span class="small text-muted">Serial &amp; Custody Tag</span>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-column gap-2" id="rtTeardownSteps">
                <article class="rt-teardown-card is-active" data-teardown-step="0">
                    <div class="rt-step-num mb-1">01 · DISPLAY &amp; HINGE CHECK</div>
                    <h3 class="h6 fw-bold mb-1">Screen, backlight &amp; chassis condition</h3>
                    <p class="small text-muted mb-0">Backlight, panel fractures, cable flex, and hinge tension are documented at intake before any disassembly.</p>
                </article>
                <article class="rt-teardown-card" data-teardown-step="1">
                    <div class="rt-step-num mb-1">02 · KEYBOARD &amp; LIQUID TRACE</div>
                    <h3 class="h6 fw-bold mb-1">Top case switches &amp; visible indicators</h3>
                    <p class="small text-muted mb-0">Switches, trackpad response, ports, and corrosion indicators are inspected and logged with evidence.</p>
                </article>
                <article class="rt-teardown-card" data-teardown-step="2">
                    <div class="rt-step-num mb-1">03 · BOARD-LEVEL DIAGNOSTICS</div>
                    <h3 class="h6 fw-bold mb-1">Fault isolation before work begins</h3>
                    <p class="small text-muted mb-0">Power rails, charging ICs, and thermals are tested. Itemized quotes require admin validation and your approval before repair starts.</p>
                </article>
                <article class="rt-teardown-card" data-teardown-step="3">
                    <div class="rt-step-num mb-1">04 · PARTS, UPGRADES &amp; QA</div>
                    <h3 class="h6 fw-bold mb-1">Model-matched branch stock &amp; verification</h3>
                    <p class="small text-muted mb-2">Compatible memory, batteries, and displays are reserved per branch and verified against the final receipt before release.</p>
                    <a class="small fw-semibold text-decoration-none" href="#tracker-card">Open tracking <i class="bi bi-arrow-right ms-1"></i></a>
                </article>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-3 col-sm-6">
                <div class="card h-100"><div class="card-body">
                    <h3 class="h6 fw-bold">Laptops &amp; desktops</h3>
                    <p class="small text-muted mb-0">Power issues, slow storage, startup failures, display damage, and thermal servicing.</p>
                </div></div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card h-100"><div class="card-body">
                    <h3 class="h6 fw-bold">Phones, tablets &amp; consoles</h3>
                    <p class="small text-muted mb-0">iOS, Android, and console diagnostics with model-verified replacement screens and ports.</p>
                </div></div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card h-100"><div class="card-body">
                    <h3 class="h6 fw-bold">Parts &amp; optional upgrades</h3>
                    <p class="small text-muted mb-0">Toggle optional RAM/SSD upgrades individually on your quote without slowing down base repair.</p>
                </div></div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card h-100"><div class="card-body">
                    <h3 class="h6 fw-bold">Live repair updates</h3>
                    <p class="small text-muted mb-0">Use your 5-char code and 4-digit PIN to inspect notes, chat live, and choose pickup or delivery.</p>
                </div></div>
            </div>
        </div>
    </section>

    <!-- 3. A SIMPLE SERVICE PATH (#how-it-works) -->
    <section class="rt-lp-sec" id="how-it-works" aria-labelledby="process-title">
        <div class="mb-4">
            <div class="rt-lp-sec-eyebrow">A simple service path</div>
            <h2 class="rt-lp-sec-title" id="process-title">A clear process starts at the counter.</h2>
            <p class="rt-lp-sec-sub">Our workflow keeps customer details, device identifiers, diagnosis, and branch custody together in one record.</p>
        </div>
        <div class="row g-3">
            <div class="col-md-3 col-sm-6">
                <div class="card h-100"><div class="card-body">
                    <div class="rt-step-num mb-2">01</div>
                    <i class="bi bi-clipboard-check fs-4 text-primary d-block mb-2"></i>
                    <h3 class="h6 fw-bold">Check in &amp; QR slip</h3>
                    <p class="small text-muted mb-0">Cashier records customer, device, accessories, and issue, then sends your Code, PIN, and printable QR slip.</p>
                </div></div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card h-100"><div class="card-body">
                    <div class="rt-step-num mb-2">02</div>
                    <i class="bi bi-file-earmark-ruled fs-4 text-primary d-block mb-2"></i>
                    <h3 class="h6 fw-bold">Diagnose &amp; quote</h3>
                    <p class="small text-muted mb-0">Technician diagnoses the device and submits an itemized quote. Admin validates pricing before customer review.</p>
                </div></div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card h-100"><div class="card-body">
                    <div class="rt-step-num mb-2">03</div>
                    <i class="bi bi-wrench-adjustable fs-4 text-primary d-block mb-2"></i>
                    <h3 class="h6 fw-bold">Approve &amp; repair</h3>
                    <p class="small text-muted mb-0">Customer toggles optional upgrades and approves. Repair start timestamp, progress notes, and live chat activate.</p>
                </div></div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card h-100"><div class="card-body">
                    <div class="rt-step-num mb-2">04</div>
                    <i class="bi bi-receipt fs-4 text-primary d-block mb-2"></i>
                    <h3 class="h6 fw-bold">Validate &amp; release</h3>
                    <p class="small text-muted mb-0">Cashier compares actual parts used vs. quote, records payment, and releases via branch pickup or courier delivery.</p>
                </div></div>
            </div>
        </div>
    </section>

    <!-- 4. ONE SHARED RECORD (#for-everyone) + INTERACTIVE 3-STEP INTAKE PREVIEW (#service-flow) -->
    <section class="rt-lp-sec" id="for-everyone" aria-labelledby="audience-title">
        <div class="mb-4">
            <div class="rt-lp-sec-eyebrow">One shared record</div>
            <h2 class="rt-lp-sec-title" id="audience-title">A shared record that keeps everyone aligned.</h2>
        </div>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="rt-lp-dark-panel h-100">
                    <div class="small text-info fw-semibold mb-2"><i class="bi bi-person me-1"></i>For customers</div>
                    <h3 class="h5 fw-bold text-white mb-3">Know what to expect.</h3>
                    <ul class="list-unstyled small d-flex flex-column gap-2 mb-3" style="color:#cbd5e1;">
                        <li><i class="bi bi-check2 text-info me-2"></i>Bring the device and any power accessories.</li>
                        <li><i class="bi bi-check2 text-info me-2"></i>Review itemized quotes and optional upgrades at your own pace.</li>
                        <li><i class="bi bi-check2 text-info me-2"></i>Keep your private 5-char code and 4-digit PIN for live chat &amp; pickup.</li>
                    </ul>
                    <a class="small fw-semibold text-info text-decoration-none" href="#prepare">View pre-visit checklist <i class="bi bi-arrow-right ms-1"></i></a>
                </div>
            </div>
            <div class="col-md-6">
                <div class="rt-lp-dark-panel h-100">
                    <div class="small text-info fw-semibold mb-2"><i class="bi bi-tools me-1"></i>For the service team</div>
                    <h3 class="h5 fw-bold text-white mb-3">Keep handoffs in one place.</h3>
                    <ul class="list-unstyled small d-flex flex-column gap-2 mb-3" style="color:#cbd5e1;">
                        <li><i class="bi bi-check2 text-info me-2"></i>Cashiers capture cascading Brand/Model intake &amp; verify OTP contacts.</li>
                        <li><i class="bi bi-check2 text-info me-2"></i>Technicians pick strictly model-compatible parts and request bulk restocks.</li>
                        <li><i class="bi bi-check2 text-info me-2"></i>Admins oversee KPI analytics, quote approvals, supply invoices, and audit logs.</li>
                    </ul>
                    <a class="small fw-semibold text-info text-decoration-none" href="<?= Helpers::e(Helpers::url('/staff/login')) ?>">Go to staff sign in <i class="bi bi-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>

        <!-- Interactive 3-Step Intake Preview -->
        <div class="row g-4 align-items-center pt-2" id="service-flow">
            <div class="col-lg-6">
                <div class="rt-lp-sec-eyebrow">A better check-in</div>
                <h2 class="h4 fw-bold mb-2">Start with the details that help the repair.</h2>
                <p class="small text-muted mb-3">
                    Cashiers look up returning customers automatically, verify email and phone via 6-digit OTP, pick exact device models and symptoms from the branch catalog, and issue a QR intake slip in seconds.
                </p>
                <a class="btn btn-primary btn-sm fw-semibold" href="<?= Helpers::e(Helpers::url('/staff/login')) ?>">
                    Staff Workspace Sign In <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="col-lg-6">
                <div class="rt-lp-dark-panel" aria-label="Interactive intake flow preview">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="small fw-semibold text-info"><i class="bi bi-window me-1"></i>Interactive Intake Preview</span>
                        <span class="small" style="color:#94a3b8;">Click a step</span>
                    </div>
                    <div class="rt-preview-tabs" role="tablist">
                        <button type="button" class="rt-preview-btn is-active" data-preview-step="0">1 · Customer</button>
                        <button type="button" class="rt-preview-btn" data-preview-step="1">2 · Device</button>
                        <button type="button" class="rt-preview-btn" data-preview-step="2">3 · QR Slip</button>
                    </div>
                    <div class="rt-preview-stage" id="rtPreviewStage">
                        <div class="fw-bold mb-1" id="rtPrevTitle">Customer &amp; verified contact</div>
                        <p class="small text-muted mb-2" id="rtPrevCopy">Match a returning customer record or verify email and phone number via 6-digit OTP.</p>
                        <div class="d-flex flex-wrap gap-2">
                            <span class="badge bg-light text-dark border" id="rtPrevPill1">4-digit Phone PIN</span>
                            <span class="badge bg-light text-dark border" id="rtPrevPill2">Returning Lookup</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. BEFORE YOUR VISIT CHECKLIST (#prepare) -->
    <section class="rt-lp-sec" id="prepare" aria-labelledby="prepare-title">
        <div class="mb-4">
            <div class="rt-lp-sec-eyebrow">Before your visit</div>
            <h2 class="rt-lp-sec-title" id="prepare-title">A little preparation makes check-in smoother.</h2>
        </div>
        <div class="row g-3">
            <div class="col-md-3 col-sm-6">
                <div class="card h-100"><div class="card-body">
                    <div class="rt-step-num mb-2">01</div>
                    <h3 class="h6 fw-bold">Bring the device</h3>
                    <p class="small text-muted mb-0">Include chargers, adapters, or cases tied to the issue so all accessories are logged on your intake slip.</p>
                </div></div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card h-100"><div class="card-body">
                    <div class="rt-step-num mb-2">02</div>
                    <h3 class="h6 fw-bold">Explain symptoms</h3>
                    <p class="small text-muted mb-0">Note when the problem began, error messages, drops, or liquid exposure—you don't need to guess the part.</p>
                </div></div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card h-100"><div class="card-body">
                    <div class="rt-step-num mb-2">03</div>
                    <h3 class="h6 fw-bold">Back up files</h3>
                    <p class="small text-muted mb-0">If the device still powers on, back up important personal data before handing it over for hardware servicing.</p>
                </div></div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card h-100"><div class="card-body">
                    <div class="rt-step-num mb-2">04</div>
                    <h3 class="h6 fw-bold">Keep your Code &amp; PIN</h3>
                    <p class="small text-muted mb-0">Use an active phone and email so you receive your QR slip, quote approvals, and final A4 e-receipt.</p>
                </div></div>
            </div>
        </div>
    </section>

    <!-- 6. FOLLOW THE WORK (#repair-record) & ACCESS WITH CARE (#privacy) -->
    <section class="rt-lp-sec" id="repair-record" aria-labelledby="record-title">
        <div class="row g-4 align-items-center mb-4">
            <div class="col-lg-6">
                <div class="rt-lp-sec-eyebrow">A record you can refer back to</div>
                <h2 class="rt-lp-sec-title" id="record-title">Follow the work, not just a status.</h2>
                <p class="small text-muted mb-3">A repair involves several people, estimates, and handoffs. RepairTrack keeps every recorded update tied to one ticket.</p>
                <div class="d-flex flex-column gap-2 small">
                    <div class="p-2 px-3 rounded-3 border bg-white"><i class="bi bi-check-circle-fill text-primary me-2"></i><strong>Timestamped timeline:</strong> Exact repair start datetime &amp; stage logs.</div>
                    <div class="p-2 px-3 rounded-3 border bg-white"><i class="bi bi-check-circle-fill text-primary me-2"></i><strong>Estimate control:</strong> Accept or decline optional upgrades individually.</div>
                    <div class="p-2 px-3 rounded-3 border bg-white"><i class="bi bi-check-circle-fill text-primary me-2"></i><strong>Live 5-second chat:</strong> Direct messages with your assigned bench technician.</div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="rt-lp-dark-panel">
                    <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom" style="border-color:#263854 !important;">
                        <span class="small fw-bold text-uppercase" style="letter-spacing:0.08em;"><i class="bi bi-layers me-2 text-info"></i>Repair Record</span>
                        <span class="badge rounded-pill" style="background:rgba(22,163,74,0.2);color:#86efac;"><i class="bi bi-lock me-1"></i>Private Access</span>
                    </div>
                    <div class="d-flex flex-column gap-3 small">
                        <div class="d-flex align-items-center gap-3">
                            <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:38px;height:38px;background:#1e293b;color:#93c5fd;"><i class="bi bi-clock-history"></i></span>
                            <div><div class="fw-semibold text-white">Progress history</div><div style="color:#94a3b8;">Saved bench updates &amp; technician notes</div></div>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:38px;height:38px;background:#1e293b;color:#93c5fd;"><i class="bi bi-file-earmark-check"></i></span>
                            <div><div class="fw-semibold text-white">Estimate &amp; receipt check</div><div style="color:#94a3b8;">Catalog-verified part pricing &amp; variance check</div></div>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:38px;height:38px;background:#1e293b;color:#93c5fd;"><i class="bi bi-chat-dots"></i></span>
                            <div><div class="fw-semibold text-white">Service conversation</div><div style="color:#94a3b8;">Customer &amp; technician messages per device</div></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3" id="privacy">
            <div class="col-md-4">
                <div class="card h-100"><div class="card-body">
                    <i class="bi bi-key fs-4 text-primary d-block mb-2"></i>
                    <h3 class="h6 fw-bold">Use your private code</h3>
                    <p class="small text-muted mb-0">Your 5-character HEX code or slip QR opens your tracker pre-filled—never exposed to other customers.</p>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card h-100"><div class="card-body">
                    <i class="bi bi-phone fs-4 text-primary d-block mb-2"></i>
                    <h3 class="h6 fw-bold">Verify with your phone PIN</h3>
                    <p class="small text-muted mb-0">Your 4-digit PIN (last 4 digits of your phone) is always required. Five failed tries lock access for 15 minutes.</p>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card h-100"><div class="card-body">
                    <i class="bi bi-shield-check fs-4 text-primary d-block mb-2"></i>
                    <h3 class="h6 fw-bold">Role-based staff security</h3>
                    <p class="small text-muted mb-0">Cashiers and technicians are scoped strictly to their branch; admins oversee approvals and the full audit log.</p>
                </div></div>
            </div>
        </div>
    </section>

    <!-- 7. PLAIN-LANGUAGE FAQ (#faq) -->
    <section class="rt-lp-sec rt-faq" id="faq" aria-labelledby="questions-title">
        <div class="mb-3">
            <div class="rt-lp-sec-eyebrow">Common questions</div>
            <h2 class="rt-lp-sec-title" id="questions-title">Questions, answered plainly.</h2>
        </div>
        <div class="row g-3">
            <div class="col-lg-6">
                <details>
                    <summary>Do I need to create an account to track my repair?</summary>
                    <p>No account or password is required. Enter the 5-character Ticket Code from your intake slip and the last 4 digits of your contact number as your Portal PIN.</p>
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

    <!-- 8. CLOSING CTA BANNER -->
    <section class="rt-closing-cta" aria-labelledby="closing-title">
        <div>
            <div class="rt-lp-sec-eyebrow" style="color:#93c5fd;">Repair work, made easier to follow</div>
            <h2 class="h4 fw-bold text-white mb-0" id="closing-title">Already checked in? Follow the updates shared by your branch.</h2>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary fw-semibold px-4" href="#tracker-card">
                Track your repair <i class="bi bi-arrow-up ms-1"></i>
            </a>
            <a class="btn btn-outline-light fw-semibold px-3" href="<?= Helpers::e(Helpers::url('/guide')) ?>">
                Read Guide
            </a>
        </div>
    </section>
</div>

<script>
function fillDemo(code, pin) {
    const codeEl = document.getElementById('ticket_code');
    const pinEl = document.getElementById('portal_pin');
    if (codeEl) codeEl.value = code;
    if (pinEl) {
        pinEl.value = pin;
        pinEl.focus();
    }
}

(function() {
    // Interactive Hardware Teardown synchronization
    const layers = document.querySelectorAll('#rtExplodedRig .rt-layer-item');
    const cards = document.querySelectorAll('#rtTeardownSteps .rt-teardown-card');
    function activateTeardown(stepIdx) {
        layers.forEach(l => l.classList.toggle('is-active', Number(l.dataset.layerIdx) === stepIdx));
        cards.forEach(c => c.classList.toggle('is-active', Number(c.dataset.teardownStep) === stepIdx));
    }
    layers.forEach(l => l.addEventListener('click', () => activateTeardown(Number(l.dataset.layerIdx))));
    cards.forEach(c => c.addEventListener('click', () => activateTeardown(Number(c.dataset.teardownStep))));

    // Interactive 3-Step Intake Preview switcher
    const stepData = [
        {
            title: 'Customer & verified contact',
            copy: 'Match a returning customer record or verify email and phone number via 6-digit OTP.',
            p1: '4-digit Phone PIN',
            p2: 'Returning Lookup',
        },
        {
            title: 'Device, catalog & symptoms',
            copy: 'Pick cascading Device Type, Brand, and Model plus preset symptoms from the branch catalog.',
            p1: 'Serial / IMEI checked',
            p2: 'Accessories logged',
        },
        {
            title: 'QR intake slip & issuance',
            copy: 'Generate the 5-char Ticket Code, private QR code, and notify customer via Gmail SMTP & TextBee SMS.',
            p1: 'Printable QR Slip',
            p2: 'Email + SMS Alert',
        },
    ];
    const pBtns = document.querySelectorAll('[data-preview-step]');
    pBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const idx = Number(btn.dataset.previewStep);
            const item = stepData[idx];
            if (!item) return;
            pBtns.forEach((b, i) => b.classList.toggle('is-active', i === idx));
            document.getElementById('rtPrevTitle').textContent = item.title;
            document.getElementById('rtPrevCopy').textContent = item.copy;
            document.getElementById('rtPrevPill1').textContent = item.p1;
            document.getElementById('rtPrevPill2').textContent = item.p2;
        });
    });
})();
</script>
