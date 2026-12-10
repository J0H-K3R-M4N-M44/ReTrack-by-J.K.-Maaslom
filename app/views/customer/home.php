<?php
use App\Core\Csrf;
use App\Core\Helpers;

$flashes = Helpers::getFlashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Helpers::e($title ?? 'RepairTrack — Precision Device Repair Tracking') ?></title>
    <meta name="description" content="Follow your device repair from counter check-in to final release with a private tracking code, itemized quotes, and live technician updates.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::url('/assets/css/swal-theme.css')) ?>" rel="stylesheet">
    <style>
        /* ======================================================================
           RepairTrack — 21st-Century Editorial SaaS Landing Page
           Monochrome Slate Neutrals · Single Cobalt Accent · Zero Gradients · 8pt Rhythm
           ====================================================================== */
        :root {
            --lp-bg: #ffffff;
            --lp-surface: #f8fafc;
            --lp-surface-alt: #f1f5f9;
            --lp-ink: #0f172a;
            --lp-ink-2: #475569;
            --lp-ink-3: #64748b;
            --lp-border: #e2e8f0;
            --lp-border-strong: #cbd5e1;
            --lp-accent: #2563eb;
            --lp-accent-hover: #1d4ed8;
            --lp-accent-soft: #eff6ff;
            --lp-dark: #090d16;
            --lp-dark-card: #111827;
            --lp-dark-border: #1f2937;
        }

        *, *::before, *::after { box-sizing: border-box; }
        html { scroll-behavior: smooth; scroll-padding-top: 84px; }
        body {
            margin: 0;
            background: var(--lp-bg);
            color: var(--lp-ink);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        h1, h2, h3, .lp-display {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            letter-spacing: -0.03em;
        }
        .lp-mono {
            font-family: 'JetBrains Mono', ui-monospace, monospace;
        }

        .lp-wrap {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
        }

        /* ---- Top Editorial Navbar (Calm, Pure Landing Nav — NOT Staff Board) ---- */
        .lp-nav {
            position: sticky;
            top: 0;
            z-index: 100;
            height: 72px;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--lp-border);
            display: flex;
            align-items: center;
        }
        .lp-nav-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }
        .lp-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--lp-ink);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            font-size: 1.05rem;
            letter-spacing: -0.02em;
        }
        .lp-brand-mark {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: var(--lp-ink);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
        }
        .lp-nav-links {
            display: flex;
            align-items: center;
            gap: 28px;
        }
        .lp-nav-links a {
            text-decoration: none;
            color: var(--lp-ink-2);
            font-size: 0.875rem;
            font-weight: 500;
            transition: color 150ms ease;
        }
        .lp-nav-links a:hover {
            color: var(--lp-ink);
        }
        .lp-nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .lp-btn-ghost {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 9px;
            border: 1px solid var(--lp-border);
            background: #ffffff;
            color: var(--lp-ink);
            font-size: 0.84rem;
            font-weight: 600;
            text-decoration: none;
            transition: border-color 150ms ease, background-color 150ms ease;
        }
        .lp-btn-ghost:hover {
            border-color: var(--lp-border-strong);
            background: var(--lp-surface);
            color: var(--lp-ink);
        }
        .lp-btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 9px 18px;
            border-radius: 9px;
            border: 1px solid var(--lp-accent);
            background: var(--lp-accent);
            color: #ffffff;
            font-size: 0.86rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 150ms ease, transform 150ms ease;
        }
        .lp-btn-primary:hover {
            background: var(--lp-accent-hover);
            color: #ffffff;
        }
        @media (max-width: 767.98px) {
            .lp-nav-links { display: none; }
            .lp-wrap { padding: 0 18px; }
        }

        /* ---- Asymmetric Editorial Hero (Generous Breathing Room) ---- */
        .lp-hero {
            padding: clamp(48px, 7vw, 88px) 0 clamp(56px, 7vw, 92px);
            border-bottom: 1px solid var(--lp-border);
        }
        .lp-hero-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.12fr) minmax(0, 0.88fr);
            gap: clamp(32px, 5vw, 72px);
            align-items: center;
        }
        @media (max-width: 991.98px) {
            .lp-hero-grid {
                grid-template-columns: 1fr;
            }
        }
        .lp-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 12px;
            border-radius: 999px;
            border: 1px solid var(--lp-border);
            background: var(--lp-surface);
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--lp-ink-2);
            margin-bottom: 20px;
        }
        .lp-pill-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--lp-accent);
        }
        .lp-hero h1 {
            font-size: clamp(2.4rem, 4.6vw, 3.85rem);
            font-weight: 800;
            line-height: 1.06;
            letter-spacing: -0.038em;
            color: var(--lp-ink);
            margin: 0 0 20px;
        }
        .lp-hero h1 span {
            color: var(--lp-accent);
        }
        .lp-hero-sub {
            font-size: 1.08rem;
            line-height: 1.65;
            color: var(--lp-ink-2);
            max-width: 520px;
            margin: 0 0 28px;
        }
        .lp-hero-cta-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            margin-bottom: 32px;
        }
        .lp-trust-strip {
            display: flex;
            flex-wrap: wrap;
            gap: 12px 24px;
            padding-top: 24px;
            border-top: 1px solid var(--lp-border);
            font-size: 0.82rem;
            font-weight: 500;
            color: var(--lp-ink-3);
        }
        .lp-trust-strip span {
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }
        .lp-trust-strip i {
            color: var(--lp-ink);
        }

        /* Hero Right: Crisp Architectural Tracker Card */
        .lp-tracker-card {
            background: var(--lp-bg);
            border: 1px solid var(--lp-border);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 20px 50px -20px rgba(15, 23, 42, 0.12);
        }
        .lp-tracker-media {
            position: relative;
            height: 164px;
            background: var(--lp-dark);
            overflow: hidden;
        }
        .lp-tracker-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            opacity: 0.88;
        }
        .lp-tracker-badge {
            position: absolute;
            bottom: 12px;
            left: 14px;
            padding: 4px 10px;
            border-radius: 999px;
            background: rgba(9, 13, 22, 0.84);
            color: #f8fafc;
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.02em;
        }
        .lp-tracker-body {
            padding: 24px;
        }
        .lp-input {
            width: 100%;
            height: 46px;
            padding: 0 14px;
            border-radius: 10px;
            border: 1px solid var(--lp-border-strong);
            background: var(--lp-surface);
            color: var(--lp-ink);
            font-size: 0.98rem;
            transition: border-color 150ms ease, background-color 150ms ease;
        }
        .lp-input:focus {
            outline: none;
            border-color: var(--lp-accent);
            background: #ffffff;
        }
        .lp-demo-chip {
            border: 1px solid var(--lp-border);
            background: var(--lp-surface);
            color: var(--lp-ink-2);
            border-radius: 999px;
            padding: 4px 10px;
            font-size: 0.74rem;
            font-weight: 500;
            cursor: pointer;
            transition: border-color 140ms ease, color 140ms ease;
        }
        .lp-demo-chip:hover {
            border-color: var(--lp-accent);
            color: var(--lp-accent);
        }

        /* ---- Bento Workflow Section ---- */
        .lp-section {
            padding: clamp(64px, 8vw, 104px) 0;
        }
        .lp-section-alt {
            background: var(--lp-surface);
            border-top: 1px solid var(--lp-border);
            border-bottom: 1px solid var(--lp-border);
        }
        .lp-eyebrow {
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--lp-accent);
            margin-bottom: 10px;
        }
        .lp-h2 {
            font-size: clamp(1.75rem, 3vw, 2.5rem);
            font-weight: 800;
            line-height: 1.14;
            color: var(--lp-ink);
            margin: 0 0 14px;
        }
        .lp-lede {
            font-size: 1rem;
            line-height: 1.65;
            color: var(--lp-ink-2);
            max-width: 580px;
        }

        .lp-bento {
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: 20px;
            margin-top: 40px;
        }
        .lp-bento-card {
            background: var(--lp-bg);
            border: 1px solid var(--lp-border);
            border-radius: 18px;
            padding: 28px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .lp-bento-7 { grid-column: span 7; }
        .lp-bento-5 { grid-column: span 5; }
        .lp-bento-12 { grid-column: span 12; }
        @media (max-width: 991.98px) {
            .lp-bento-7, .lp-bento-5 { grid-column: span 12; }
        }
        .lp-bento-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: var(--lp-accent-soft);
            color: var(--lp-accent);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            margin-bottom: 18px;
        }
        .lp-bento-photo {
            width: 100%;
            height: 220px;
            object-fit: cover;
            border-radius: 12px;
            border: 1px solid var(--lp-border);
        }

        /* ---- Dark Architectural Standards Band ---- */
        .lp-dark-band {
            background: var(--lp-dark);
            color: #f8fafc;
            padding: clamp(64px, 8vw, 96px) 0;
        }
        .lp-dark-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
            margin-top: 40px;
        }
        @media (max-width: 991.98px) {
            .lp-dark-grid { grid-template-columns: 1fr; }
        }
        .lp-dark-tile {
            background: var(--lp-dark-card);
            border: 1px solid var(--lp-dark-border);
            border-radius: 16px;
            padding: 28px;
        }
        .lp-dark-tile h3 {
            font-size: 1.05rem;
            font-weight: 700;
            color: #ffffff;
            margin: 14px 0 8px;
        }
        .lp-dark-tile p {
            font-size: 0.88rem;
            line-height: 1.6;
            color: #94a3b8;
            margin: 0;
        }

        /* ---- Clean Editorial FAQs ---- */
        .lp-faq-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px 36px;
            margin-top: 36px;
        }
        @media (max-width: 767.98px) {
            .lp-faq-grid { grid-template-columns: 1fr; }
        }
        .lp-faq details {
            border-bottom: 1px solid var(--lp-border);
            padding: 18px 0;
        }
        .lp-faq summary {
            list-style: none;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.96rem;
            color: var(--lp-ink);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .lp-faq summary::after {
            content: "+";
            font-size: 1.2rem;
            font-weight: 500;
            color: var(--lp-ink-3);
        }
        .lp-faq details[open] summary::after {
            content: "−";
            color: var(--lp-accent);
        }
        .lp-faq p {
            margin: 10px 0 0;
            font-size: 0.89rem;
            line-height: 1.65;
            color: var(--lp-ink-2);
        }

        /* ---- Closing CTA & Minimal Footer ---- */
        .lp-closing {
            border: 1px solid var(--lp-border);
            background: var(--lp-surface);
            border-radius: 20px;
            padding: clamp(28px, 4vw, 48px);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }
        .lp-footer {
            border-top: 1px solid var(--lp-border);
            padding: 28px 0;
            font-size: 0.82rem;
            color: var(--lp-ink-3);
        }
    </style>
</head>
<body>

    <!-- Pure Landing Top Bar (Separate from Staff Workspace UI) -->
    <header class="lp-nav">
        <div class="lp-wrap lp-nav-inner">
            <a class="lp-brand" href="<?= Helpers::e(Helpers::url('/')) ?>">
                <span class="lp-brand-mark"><i class="bi bi-wrench-adjustable"></i></span>
                <span>RepairTrack</span>
            </a>

            <nav class="lp-nav-links" aria-label="Landing sections">
                <a href="#workflow">Workflow</a>
                <a href="#standards">Standards</a>
                <a href="#faq">FAQs</a>
                <a href="<?= Helpers::e(Helpers::url('/guide')) ?>">Guide</a>
            </nav>

            <div class="lp-nav-actions">
                <a href="<?= Helpers::e(Helpers::url('/staff/login')) ?>" class="lp-btn-ghost">Staff Sign In</a>
                <a href="#track-form" class="lp-btn-primary">Track Repair</a>
            </div>
        </div>
    </header>

    <main>
        <!-- 1. Asymmetric Hero + Focused Tracker Card -->
        <section class="lp-hero" aria-labelledby="lp-hero-title">
            <div class="lp-wrap">
                <div class="lp-hero-grid">
                    <div>
                        <div class="lp-pill">
                            <span class="lp-pill-dot"></span>
                            Multi-Branch Repair Ledger
                        </div>
                        <h1 id="lp-hero-title">
                            Every repair,<br>
                            clearly recorded.<br>
                            <span>Check-in to release.</span>
                        </h1>
                        <p class="lp-hero-sub">
                            Follow live bench updates, review itemized quotes with optional upgrades, message your technician directly, and schedule pickup or delivery — with one private code and PIN.
                        </p>

                        <div class="lp-hero-cta-row">
                            <a href="#track-form" class="lp-btn-primary" style="padding:12px 22px;font-size:0.92rem;">
                                Track Your Repair <i class="bi bi-arrow-right"></i>
                            </a>
                            <a href="<?= Helpers::e(Helpers::url('/guide')) ?>" class="lp-btn-ghost" style="padding:12px 18px;font-size:0.92rem;">
                                Read Customer Guide
                            </a>
                        </div>

                        <div class="lp-trust-strip">
                            <span><i class="bi bi-shield-lock"></i> 5-Char Code + 4-Digit PIN</span>
                            <span><i class="bi bi-file-earmark-check"></i> Itemized Estimate Control</span>
                            <span><i class="bi bi-box2-seam"></i> Model-Matched Parts</span>
                        </div>
                    </div>

                    <!-- Focused Live Customer Portal Entry -->
                    <div class="lp-tracker-card" id="track-form">
                        <div class="lp-tracker-media">
                            <img src="<?= Helpers::e(Helpers::url('/assets/img/hero-workshop.jpg')) ?>"
                                 alt="RepairTrack technician bench">
                            <span class="lp-tracker-badge"><i class="bi bi-shield-check me-1"></i>Private Ticket Access</span>
                        </div>
                        <div class="lp-tracker-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <h2 class="h5 fw-bold mb-1">Open Your Repair Record</h2>
                                    <p class="small text-muted mb-0">Enter the code and PIN from your intake slip.</p>
                                </div>
                                <i class="bi bi-qr-code-scan fs-4 text-primary" aria-hidden="true"></i>
                            </div>

                            <?php if (!empty($prefillCode)): ?>
                                <div class="alert alert-primary py-2 px-3 small mb-3 d-flex align-items-center gap-2">
                                    <i class="bi bi-qr-code"></i>
                                    <div>Ticket <strong class="lp-mono"><?= Helpers::e($prefillCode) ?></strong> scanned. Enter your 4-digit PIN below.</div>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="<?= Helpers::e(Helpers::url('/track')) ?>" id="trackForm">
                                <?= Csrf::field() ?>
                                <div class="row g-3 mb-3">
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold mb-1" for="ticket_code">Ticket Code</label>
                                        <input type="text"
                                               id="ticket_code"
                                               name="ticket_code"
                                               class="lp-input lp-mono text-uppercase"
                                               maxlength="5"
                                               required
                                               value="<?= Helpers::e($prefillCode ?? '') ?>"
                                               placeholder="A3F9C"
                                               style="letter-spacing:0.12em;">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold mb-1" for="portal_pin">4-Digit PIN</label>
                                        <input type="password"
                                               id="portal_pin"
                                               name="portal_pin"
                                               class="lp-input lp-mono"
                                               maxlength="4"
                                               pattern="[0-9]{4}"
                                               inputmode="numeric"
                                               required
                                               <?= !empty($prefillCode) ? 'autofocus' : '' ?>
                                               placeholder="••••"
                                               style="letter-spacing:0.22em;">
                                    </div>
                                </div>

                                <button type="submit" class="lp-btn-primary w-100" style="height:46px;font-size:0.94rem;">
                                    View Repair Status <i class="bi bi-arrow-right"></i>
                                </button>
                            </form>

                            <?php if (Helpers::isDemoMode()): ?>
                                <div class="border-top mt-3 pt-3">
                                    <div class="small text-muted mb-2" style="font-size:0.74rem;">Offline demo tickets:</div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="button" class="lp-demo-chip" onclick="fillDemo('D9A1F','4504')">
                                            <span class="lp-mono fw-semibold text-primary">D9A1F</span> Quote
                                        </button>
                                        <button type="button" class="lp-demo-chip" onclick="fillDemo('E2B6C','4505')">
                                            <span class="lp-mono fw-semibold text-primary">E2B6C</span> Repair
                                        </button>
                                        <button type="button" class="lp-demo-chip" onclick="fillDemo('5E4C1','4511')">
                                            <span class="lp-mono fw-semibold text-primary">5E4C1</span> Pickup
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 2. Bento Workflow Architecture (4 Modular Cards) -->
        <section class="lp-section lp-section-alt" id="workflow" aria-labelledby="lp-wf-title">
            <div class="lp-wrap">
                <div class="lp-eyebrow">End-to-End Flow</div>
                <h2 class="lp-h2" id="lp-wf-title">Built for calm clarity at every counter.</h2>
                <p class="lp-lede mb-0">
                    Four coordinated stages connect counter intake, diagnostics, customer sign-off, and verified collection into one transparent timeline.
                </p>

                <div class="lp-bento">
                    <article class="lp-bento-card lp-bento-7">
                        <div>
                            <span class="lp-bento-icon"><i class="bi bi-qr-code"></i></span>
                            <div class="lp-mono small text-muted mb-1">01 · CHECK-IN</div>
                            <h3 class="h5 fw-bold mb-2">Instant QR Pass &amp; Contact Verification</h3>
                            <p class="small text-muted mb-0">
                                Every device intake generates a unique 5-character HEX code, a phone-verified 4-digit PIN, and a printable slip. Status and quote updates arrive via verified email and SMS.
                            </p>
                        </div>
                    </article>

                    <article class="lp-bento-card lp-bento-5">
                        <div>
                            <span class="lp-bento-icon"><i class="bi bi-cpu"></i></span>
                            <div class="lp-mono small text-muted mb-1">02 · DIAGNOSIS</div>
                            <h3 class="h5 fw-bold mb-2">Model-Matched Diagnostics</h3>
                            <p class="small text-muted mb-0">
                                Technicians inspect the fault and select strictly compatible parts from branch inventory before submitting an estimate for admin review.
                            </p>
                        </div>
                    </article>

                    <article class="lp-bento-card lp-bento-5">
                        <div>
                            <span class="lp-bento-icon"><i class="bi bi-sliders"></i></span>
                            <div class="lp-mono small text-muted mb-1">03 · ESTIMATE CONTROL</div>
                            <h3 class="h5 fw-bold mb-2">Approve Only What You Want</h3>
                            <p class="small text-muted mb-0">
                                Required fixes and optional upgrades (like SSD or battery bumps) appear separately. Toggle optional items live and approve or decline right from your portal.
                            </p>
                        </div>
                    </article>

                    <article class="lp-bento-card lp-bento-7">
                        <div class="row g-4 align-items-center">
                            <div class="col-md-6">
                                <span class="lp-bento-icon"><i class="bi bi-check2-circle"></i></span>
                                <div class="lp-mono small text-muted mb-1">04 · REPAIR &amp; RELEASE</div>
                                <h3 class="h5 fw-bold mb-2">Timestamped Bench &amp; A4 E-Receipt</h3>
                                <p class="small text-muted mb-0">
                                    Follow exact repair start times, chat directly with your technician, verify final parts used against your quote, and choose branch pickup or courier delivery.
                                </p>
                            </div>
                            <div class="col-md-6">
                                <img src="<?= Helpers::e(Helpers::url('/assets/img/services-repair.jpg')) ?>"
                                     alt="Precision hardware repair bench"
                                     loading="lazy"
                                     class="lp-bento-photo">
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- 3. Dark Architectural Standards Band -->
        <section class="lp-dark-band" id="standards" aria-labelledby="lp-std-title">
            <div class="lp-wrap">
                <div class="lp-eyebrow" style="color:#60a5fa;">Operational Integrity</div>
                <h2 class="lp-h2 text-white" id="lp-std-title">Zero guesswork for customers or branches.</h2>
                <p class="lp-lede mb-0" style="color:#94a3b8;">
                    Designed around accountable custody, private access controls, and real branch parts tracking.
                </p>

                <div class="lp-dark-grid">
                    <article class="lp-dark-tile">
                        <i class="bi bi-lock fs-4" style="color:#60a5fa;"></i>
                        <h3>Private, Accountless Access</h3>
                        <p>No customer registration needed. QR slips pre-fill your Ticket Code while your 4-digit PIN locks out brute-force tries after 5 failures for 15 minutes.</p>
                    </article>
                    <article class="lp-dark-tile">
                        <i class="bi bi-box-seam fs-4" style="color:#60a5fa;"></i>
                        <h3>Reserved Branch Stock</h3>
                        <p>Approving a quote automatically reserves compatible parts in your branch so inventory is never double-promised to another repair.</p>
                    </article>
                    <article class="lp-dark-tile">
                        <i class="bi bi-clipboard-check fs-4" style="color:#60a5fa;"></i>
                        <h3>Audited Price Comparison</h3>
                        <p>Cashiers check actual parts used against both your approved quote and the standard branch catalog price before issuing your official A4 e-receipt.</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- 4. Minimalist Two-Column FAQs -->
        <section class="lp-section lp-faq" id="faq" aria-labelledby="lp-faq-title">
            <div class="lp-wrap">
                <div class="lp-eyebrow">Common Questions</div>
                <h2 class="lp-h2" id="lp-faq-title">Clear answers before you visit.</h2>

                <div class="lp-faq-grid">
                    <div>
                        <details>
                            <summary>Do I need an account to track my repair?</summary>
                            <p>No. Enter the 5-character Ticket Code on your intake slip and the last 4 digits of your contact number as your Portal PIN.</p>
                        </details>
                        <details>
                            <summary>Does scanning the QR code unlock my ticket automatically?</summary>
                            <p>No. For privacy, scanning only pre-fills your Ticket Code; you still enter your 4-digit PIN to inspect quotes, chat, or pick delivery.</p>
                        </details>
                        <details>
                            <summary>What happens if I decline a repair quote?</summary>
                            <p>Your ticket moves cleanly to <em>Denied - Ready for Return</em>, any disclosed diagnostic fee applies, and any reserved parts return to branch stock.</p>
                        </details>
                    </div>
                    <div>
                        <details>
                            <summary>Can I accept or skip optional upgrades?</summary>
                            <p>Yes. Optional upgrades can be toggled individually on your portal, updating your approved total live before you confirm.</p>
                        </details>
                        <details>
                            <summary>What payment and release methods are available?</summary>
                            <p>Branches accept Cash, GCash, Maya, Bank Transfer, or Card, and support both Branch Pickup and tracked Courier Delivery.</p>
                        </details>
                        <details>
                            <summary>Will I receive an official receipt?</summary>
                            <p>Yes. Upon release, an electronic receipt is emailed automatically and the cashier can print a formal A4 receipt at the counter.</p>
                        </details>
                    </div>
                </div>
            </div>
        </section>

        <!-- 5. Clean Closing CTA -->
        <section class="pb-5">
            <div class="lp-wrap">
                <div class="lp-closing">
                    <div>
                        <div class="lp-eyebrow mb-1">Already Checked In?</div>
                        <h2 class="h4 fw-bold mb-1">Check your live status, quote, or technician messages.</h2>
                        <p class="small text-muted mb-0">Keep your Ticket Code and 4-digit PIN handy.</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="#track-form" class="lp-btn-primary">
                            Track Repair <i class="bi bi-arrow-up"></i>
                        </a>
                        <a href="<?= Helpers::e(Helpers::url('/staff/login')) ?>" class="lp-btn-ghost">
                            Staff Sign In
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="lp-footer">
        <div class="lp-wrap d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><strong>RepairTrack</strong> · Multi-Branch Device Repair Tracking</span>
            <span><a href="<?= Helpers::e(Helpers::url('/guide')) ?>" class="text-decoration-none text-muted me-3">Role Guide</a><a href="#top" class="text-decoration-none text-muted">Back to top &uarr;</a></span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    window.__RT_FLASHES__ = <?= json_encode($flashes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    function fillDemo(code, pin) {
        const c = document.getElementById('ticket_code');
        const p = document.getElementById('portal_pin');
        if (c) c.value = code;
        if (p) { p.value = pin; p.focus(); }
    }
    </script>
    <script src="<?= Helpers::e(Helpers::url('/assets/js/alerts.js')) ?>"></script>
</body>
</html>
