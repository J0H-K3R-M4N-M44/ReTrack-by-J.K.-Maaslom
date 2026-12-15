<?php
use App\Core\Csrf;
use App\Core\Helpers;

$flashes = Helpers::getFlashes();
$prefill = strtoupper(trim((string) ($prefillCode ?? '')));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="<?= Helpers::e(Helpers::url('/assets/brand/favicon.svg')) ?>">
    <title>RepairTrack | Track Your Device Repair</title>
    <link href="<?= Helpers::e(Helpers::url('/assets/css/local.css')) ?>" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::url('/assets/libs/bootstrap@5.3.3/dist/css/bootstrap.min.css')) ?>" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::url('/assets/libs/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css')) ?>" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::url('/assets/css/swal-theme.css')) ?>" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::url('/assets/css/walkthroughs.css')) ?>" rel="stylesheet">
    <style>
        :root {
            --lp-bg: #070b11;
            --lp-stage: rgba(8, 12, 18, 0.64);
            --lp-glass: rgba(255, 255, 255, 0.08);
            --lp-glass-strong: rgba(255, 255, 255, 0.12);
            --lp-glass-border: rgba(255, 255, 255, 0.19);
            --lp-glass-rim: rgba(255, 255, 255, 0.28);
            --lp-ink: #f8fafc;
            --lp-muted: #cbd5e1;
            --lp-subtle: #94a3b8;
            --lp-accent: #2563eb;
            --lp-accent-hover: #1d4ed8;
            --lp-accent-soft: rgba(37, 99, 235, 0.22);
            --lp-radius: 16px;
        }
        *, *::before, *::after { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body.lp-body {
            margin: 0;
            min-height: 100vh;
            background: var(--lp-bg);
            color: var(--lp-ink);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            overflow-x: hidden;
            line-height: 1.55;
        }
        /* Encompassing darkened video background (matching integrity-review) */
        .rt-bg-video,
        .rt-bg-poster {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 0;
            filter: saturate(0.78) contrast(1.12) brightness(0.54);
            pointer-events: none;
        }
        .rt-bg-poster { display: none; }
        .rt-video-overlay {
            position: fixed;
            inset: 0;
            z-index: 1;
            background: rgba(8, 12, 18, 0.60);
            pointer-events: none;
        }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            .rt-bg-video { display: none; }
            .rt-bg-poster { display: block; }
        }

        /* Centered black half-opaque vertical placeholder */
        .lp-vertical-stage {
            position: relative;
            z-index: 2;
            width: min(1160px, 100%);
            min-height: 100vh;
            margin: 0 auto;
            padding: 20px clamp(16px, 3vw, 36px) 44px;
            background: var(--lp-stage);
            border-left: 1px solid rgba(255, 255, 255, 0.11);
            border-right: 1px solid rgba(255, 255, 255, 0.11);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }

        /* Glossy transparent glass surface */
        .lp-glass {
            background: var(--lp-glass);
            border: 1px solid var(--lp-glass-border);
            border-radius: var(--lp-radius);
            box-shadow: inset 0 1px 0 var(--lp-glass-rim), 0 18px 36px -22px rgba(0, 0, 0, 0.72);
            backdrop-filter: blur(18px) saturate(1.35);
            -webkit-backdrop-filter: blur(18px) saturate(1.35);
            transition: border-color 160ms ease, background-color 160ms ease, transform 160ms ease;
        }
        .lp-glass-hover:hover {
            background: var(--lp-glass-strong);
            border-color: rgba(255, 255, 255, 0.30);
            transform: translateY(-2px);
        }

        /* Top Navigation Bar */
        .lp-nav {
            position: sticky;
            top: 14px;
            z-index: 20;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 12px 18px;
            margin-bottom: 32px;
        }
        .lp-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: #ffffff;
            text-decoration: none;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            font-size: 1.08rem;
            letter-spacing: -0.02em;
            white-space: nowrap;
        }
        .lp-brand-mark {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: var(--lp-accent);
            display: grid;
            place-items: center;
            color: #ffffff;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .lp-nav-links {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .lp-nav-link {
            color: var(--lp-muted);
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            padding: 7px 12px;
            border-radius: 10px;
            transition: background-color 150ms ease, color 150ms ease;
            white-space: nowrap;
        }
        .lp-nav-link:hover,
        .lp-nav-link:focus-visible {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.10);
            outline: none;
        }
        .lp-nav-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }
        .lp-btn-ghost {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.22);
            background: rgba(255, 255, 255, 0.06);
            color: #ffffff;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            white-space: nowrap;
            transition: background-color 150ms ease, border-color 150ms ease;
        }
        .lp-btn-ghost:hover {
            background: rgba(255, 255, 255, 0.14);
            border-color: rgba(255, 255, 255, 0.36);
            color: #ffffff;
        }
        .lp-btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 9px 16px;
            border-radius: 10px;
            border: 1px solid rgba(147, 197, 253, 0.35);
            background: var(--lp-accent);
            color: #ffffff;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 600;
            white-space: nowrap;
            cursor: pointer;
            transition: background-color 150ms ease, transform 150ms ease;
        }
        .lp-btn-primary:hover {
            background: var(--lp-accent-hover);
            color: #ffffff;
        }
        .lp-menu-toggle {
            display: none;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.22);
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
            cursor: pointer;
        }
        @media (max-width: 900px) {
            .lp-nav { flex-wrap: wrap; }
            .lp-menu-toggle { display: inline-flex; }
            .lp-nav-links {
                display: none;
                width: 100%;
                flex-direction: column;
                align-items: stretch;
                padding-top: 10px;
                border-top: 1px solid rgba(255, 255, 255, 0.14);
            }
            .lp-nav.is-open .lp-nav-links { display: flex; }
        }
        @media (max-width: 520px) {
            .lp-nav-actions .lp-hide-xs { display: none; }
        }

        /* Hero Grid */
        .lp-hero {
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.95fr);
            gap: 24px;
            align-items: stretch;
            margin-bottom: 28px;
        }
        @media (max-width: 920px) {
            .lp-hero { grid-template-columns: 1fr; }
        }
        .lp-hero-copy {
            padding: clamp(22px, 3vw, 34px);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 20px;
        }
        .lp-kicker {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            align-self: flex-start;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(37, 99, 235, 0.20);
            border: 1px solid rgba(147, 197, 253, 0.35);
            color: #dbeafe;
            font-size: 0.78rem;
            font-weight: 600;
            letter-spacing: 0.02em;
        }
        .lp-hero-title {
            margin: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            font-size: clamp(1.9rem, 3.6vw, 2.75rem);
            line-height: 1.12;
            letter-spacing: -0.03em;
            color: #ffffff;
        }
        .lp-hero-sub {
            margin: 0;
            font-size: 0.98rem;
            color: var(--lp-muted);
            max-width: 52ch;
        }
        .lp-hero-highlights {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }
        @media (max-width: 560px) {
            .lp-hero-highlights { grid-template-columns: 1fr; }
        }
        .lp-mini-stat {
            padding: 12px 14px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.14);
        }
        .lp-mini-stat strong {
            display: block;
            color: #ffffff;
            font-size: 0.92rem;
            font-weight: 700;
        }
        .lp-mini-stat span {
            display: block;
            color: var(--lp-subtle);
            font-size: 0.78rem;
            margin-top: 2px;
        }

        /* Tracker Glass Card */
        .lp-tracker {
            padding: clamp(22px, 3vw, 30px);
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .lp-tracker-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 16px;
        }
        .lp-tracker-head h2 {
            margin: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 1.25rem;
            font-weight: 700;
            color: #ffffff;
        }
        .lp-secure-tag {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            background: rgba(16, 185, 129, 0.18);
            border: 1px solid rgba(110, 231, 183, 0.35);
            color: #d1fae5;
            font-size: 0.74rem;
            font-weight: 600;
        }
        .lp-field-label {
            display: block;
            margin-bottom: 6px;
            font-size: 0.82rem;
            font-weight: 600;
            color: #e2e8f0;
        }
        .lp-input-wrap {
            position: relative;
            margin-bottom: 14px;
        }
        .lp-input-icon {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--lp-subtle);
            pointer-events: none;
        }
        .lp-input {
            width: 100%;
            height: 46px;
            padding: 0 14px 0 40px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.22);
            background: rgba(10, 16, 26, 0.62);
            color: #ffffff;
            font-size: 0.96rem;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }
        .lp-input::placeholder { color: #94a3b8; }
        .lp-input.is-mono {
            font-family: 'JetBrains Mono', monospace;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            font-weight: 600;
        }
        .lp-input:focus {
            outline: none;
            border-color: #60a5fa;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.32);
        }
        .lp-submit-btn {
            width: 100%;
            height: 46px;
            border-radius: 12px;
            border: 1px solid rgba(147, 197, 253, 0.38);
            background: var(--lp-accent);
            color: #ffffff;
            font-weight: 600;
            font-size: 0.95rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: background-color 150ms ease;
        }
        .lp-submit-btn:hover { background: var(--lp-accent-hover); }
        .lp-helper-note {
            margin: 10px 0 0;
            font-size: 0.78rem;
            color: var(--lp-subtle);
        }
        .lp-demo-box {
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid rgba(255, 255, 255, 0.14);
        }
        .lp-demo-title {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            color: var(--lp-subtle);
            font-weight: 700;
            margin-bottom: 8px;
        }
        .lp-demo-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .lp-demo-chip {
            padding: 6px 10px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.20);
            background: rgba(255, 255, 255, 0.08);
            color: #e2e8f0;
            font-size: 0.76rem;
            font-family: 'JetBrains Mono', monospace;
            cursor: pointer;
            transition: background-color 150ms ease, border-color 150ms ease;
        }
        .lp-demo-chip:hover {
            background: rgba(37, 99, 235, 0.28);
            border-color: rgba(147, 197, 253, 0.45);
            color: #ffffff;
        }

        /* Section headings inside stage */
        .lp-section {
            margin-top: 34px;
        }
        .lp-section-head {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }
        .lp-section-head h2 {
            margin: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: clamp(1.3rem, 2.2vw, 1.65rem);
            font-weight: 800;
            color: #ffffff;
            letter-spacing: -0.02em;
        }
        .lp-section-head p {
            margin: 4px 0 0;
            color: var(--lp-subtle);
            font-size: 0.9rem;
        }

        /* Bento Workflow Grid */
        .lp-bento {
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: 16px;
        }
        .lp-bento-card {
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .lp-col-7 { grid-column: span 7; }
        .lp-col-5 { grid-column: span 5; }
        .lp-col-4 { grid-column: span 4; }
        @media (max-width: 900px) {
            .lp-col-7, .lp-col-5, .lp-col-4 { grid-column: span 12; }
        }
        .lp-step-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            align-self: flex-start;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.72rem;
            font-weight: 600;
            color: #93c5fd;
            background: rgba(37, 99, 235, 0.22);
            border: 1px solid rgba(147, 197, 253, 0.30);
            border-radius: 999px;
            padding: 3px 10px;
        }
        .lp-bento-card h3 {
            margin: 0;
            font-size: 1.05rem;
            font-weight: 700;
            color: #ffffff;
        }
        .lp-bento-card p {
            margin: 0;
            font-size: 0.88rem;
            color: var(--lp-muted);
        }
        .lp-photo-wrap {
            margin-top: auto;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.16);
            aspect-ratio: 16 / 9;
            background: rgba(0, 0, 0, 0.35);
        }
        .lp-photo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        /* Standards 3-up cards */
        .lp-standards-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }
        @media (max-width: 820px) {
            .lp-standards-grid { grid-template-columns: 1fr; }
        }
        .lp-std-card {
            padding: 20px;
        }
        .lp-icon-tile {
            width: 40px;
            height: 40px;
            border-radius: 11px;
            background: rgba(37, 99, 235, 0.24);
            border: 1px solid rgba(147, 197, 253, 0.32);
            color: #dbeafe;
            display: grid;
            place-items: center;
            font-size: 1.15rem;
            margin-bottom: 12px;
        }
        .lp-std-card h3 {
            margin: 0 0 6px;
            font-size: 1rem;
            font-weight: 700;
            color: #ffffff;
        }
        .lp-std-card p {
            margin: 0;
            font-size: 0.86rem;
            color: var(--lp-muted);
        }

        /* Glass FAQ Cards (Hover / Focus Reveal) */
        .lp-faq-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
            align-items: start;
        }
        @media (max-width: 820px) {
            .lp-faq-grid { grid-template-columns: 1fr; }
        }
        .lp-faq-item {
            padding: 16px 18px;
            cursor: default;
        }
        .lp-faq-item:focus-visible {
            outline: 2px solid #60a5fa;
            outline-offset: 2px;
        }
        .lp-faq-q {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-weight: 600;
            font-size: 0.94rem;
            color: #ffffff;
        }
        .lp-faq-q i {
            color: var(--lp-subtle);
            transition: transform 200ms ease, color 200ms ease;
            flex-shrink: 0;
        }
        .lp-faq-collapse {
            display: grid;
            grid-template-rows: 0fr;
            opacity: 0;
            transition: grid-template-rows 220ms ease, opacity 200ms ease;
        }
        .lp-faq-collapse > .lp-faq-body-inner {
            overflow: hidden;
        }
        .lp-faq-body {
            margin-top: 12px;
            padding-top: 12px;
            font-size: 0.86rem;
            color: var(--lp-muted);
            border-top: 1px solid rgba(255, 255, 255, 0.12);
        }
        .lp-faq-item:hover .lp-faq-collapse,
        .lp-faq-item:focus-within .lp-faq-collapse,
        .lp-faq-item.is-open .lp-faq-collapse {
            grid-template-rows: 1fr;
            opacity: 1;
        }
        .lp-faq-item:hover .lp-faq-q i,
        .lp-faq-item:focus-within .lp-faq-q i,
        .lp-faq-item.is-open .lp-faq-q i {
            transform: rotate(180deg);
            color: #93c5fd;
        }
        .lp-faq-item:hover,
        .lp-faq-item:focus-within,
        .lp-faq-item.is-open {
            background: var(--lp-glass-strong);
            border-color: rgba(255, 255, 255, 0.30);
        }

        /* Closing CTA Glass Card + Footer */
        .lp-cta-card {
            margin-top: 32px;
            padding: clamp(20px, 3vw, 28px);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
        }
        .lp-cta-card h2 {
            margin: 0 0 4px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 1.25rem;
            font-weight: 800;
            color: #ffffff;
        }
        .lp-cta-card p {
            margin: 0;
            color: var(--lp-muted);
            font-size: 0.88rem;
        }
        .lp-footer {
            margin-top: 26px;
            padding-top: 18px;
            border-top: 1px solid rgba(255, 255, 255, 0.12);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            color: var(--lp-subtle);
            font-size: 0.8rem;
        }
        .lp-footer a {
            color: var(--lp-muted);
            text-decoration: none;
        }
        .lp-footer a:hover { color: #ffffff; }
    </style>
</head>
<body class="lp-body" id="top">
    <video class="rt-bg-video" autoplay muted loop playsinline poster="<?= Helpers::e(Helpers::url('/assets/img/hero-workshop.webp')) ?>" aria-hidden="true">
        <source media="(min-width: 769px) and (prefers-reduced-motion: no-preference)" src="<?= Helpers::e(Helpers::url('/assets/media/login-bg.mp4')) ?>" type="video/mp4">
    </video>
    <img class="rt-bg-poster" src="<?= Helpers::e(Helpers::url('/assets/img/hero-workshop.webp')) ?>" alt="" aria-hidden="true">
    <div class="rt-video-overlay" aria-hidden="true"></div>

    <div class="lp-vertical-stage">
        <header class="lp-nav lp-glass" id="lpNav">
            <a class="lp-brand" href="<?= Helpers::e(Helpers::url('/')) ?>">
                <span class="lp-brand-mark"><img width="32" height="32" src="<?= Helpers::e(Helpers::url('/assets/brand/symbol.svg')) ?>" alt=""></span>
                <span>RepairTrack</span>
            </a>

            <nav class="lp-nav-links" aria-label="Primary Navigation">
                <a class="lp-nav-link" href="#workflow">Workflow</a>
                <a class="lp-nav-link" href="#standards">Standards</a>
                <a class="lp-nav-link" href="#faq">FAQ</a>
                <a class="lp-nav-link" href="<?= Helpers::e(Helpers::url('/guide')) ?>">Guide</a>
            </nav>

            <div class="lp-nav-actions">
                <button type="button" class="lp-menu-toggle" id="lpMenuToggle" aria-expanded="false" aria-label="Toggle navigation menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
            </div>
        </header>

        <main id="rtMain" tabindex="-1">
            <?php require dirname(__DIR__) . '/components/Walkthrough.php'; ?>
            <section class="lp-hero">
                <div class="lp-hero-copy lp-glass">
                    <div>
                        <span class="lp-kicker"><i class="bi bi-broadcast"></i> Live Multi-Branch Tracking</span>
                        <h1 class="lp-hero-title mt-3">Every diagnostic step, quote, and bench update in one clear portal.</h1>
                        <p class="lp-hero-sub mt-3">
                            Scan your intake QR code or enter your 5-character ticket code and 4-digit PIN to check live repair status, approve itemized quotes, and message your assigned technician.
                        </p>
                    </div>

                    <div class="lp-hero-highlights">
                        <div class="lp-mini-stat">
                            <strong>Code + PIN</strong>
                            <span>15-min lockout protection</span>
                        </div>
                        <div class="lp-mini-stat">
                            <strong>Itemized Quotes</strong>
                            <span>Accept or decline upgrades</span>
                        </div>
                        <div class="lp-mini-stat">
                            <strong>Verified Release</strong>
                            <span>Pickup or tracked courier</span>
                        </div>
                    </div>
                </div>

                <div class="lp-tracker lp-glass" id="track-form">
                    <div class="lp-tracker-head">
                        <h2>Check Ticket Status</h2>
                        <span class="lp-secure-tag"><i class="bi bi-lock-fill"></i> PIN Protected</span>
                    </div>

                    <form method="POST" action="<?= Helpers::e(Helpers::url('/track')) ?>" id="trackForm" novalidate>
                        <?= Csrf::field() ?>
                        <label class="lp-field-label" for="ticket_code">Ticket Code (5-Character Hex)</label>
                        <div class="lp-input-wrap">
                            <i class="bi bi-ticket-perforated lp-input-icon"></i>
                            <input
                                type="text"
                                class="lp-input is-mono"
                                id="ticket_code"
                                name="ticket_code"
                                maxlength="5"
                                value="<?= Helpers::e($prefill) ?>"
                                placeholder="A3F9C"
                                autocomplete="off"
                                required>
                        </div>

                        <label class="lp-field-label" for="portal_pin">Portal PIN (Last 4 Digits of Mobile)</label>
                        <div class="lp-input-wrap">
                            <i class="bi bi-key lp-input-icon"></i>
                            <input
                                type="password"
                                class="lp-input is-mono"
                                id="portal_pin"
                                name="portal_pin"
                                maxlength="4"
                                inputmode="numeric"
                                placeholder="••••"
                                autocomplete="off"
                                required>
                        </div>

                        <button type="submit" class="lp-submit-btn">
                            <i class="bi bi-search"></i> Open My Repair Ticket
                        </button>

                        <p class="lp-helper-note">
                            <i class="bi bi-info-circle me-1"></i>
                            Found on your printed intake slip, QR label, or confirmation email.
                        </p>
                    </form>

                    <?php if (Helpers::isDemoMode()): ?>
                        <div class="lp-demo-box">
                            <div class="lp-demo-title">Offline Demo Tickets (One-Click Fill)</div>
                            <div class="lp-demo-chips">
                                <button type="button" class="lp-demo-chip" onclick="fillDemo('D9A1F','4504')">D9A1F · Quote Approval</button>
                                <button type="button" class="lp-demo-chip" onclick="fillDemo('E2B6C','4505')">E2B6C · In Repair</button>
                                <button type="button" class="lp-demo-chip" onclick="fillDemo('5E4C1','4511')">5E4C1 · Ready / Billing</button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="lp-section" id="workflow">
                <div class="lp-section-head">
                    <div>
                        <h2>How RepairTrack Keeps You Informed</h2>
                        <p>Four auditable stages from front-desk intake to verified device release.</p>
                    </div>
                    <a class="lp-btn-ghost" href="<?= Helpers::e(Helpers::url('/guide')) ?>">
                        <i class="bi bi-compass"></i> Read Portal Guide
                    </a>
                </div>

                <div class="lp-bento">
                    <article class="lp-bento-card lp-glass lp-glass-hover lp-col-7">
                        <span class="lp-step-tag">01 · INTAKE & QR SLIP</span>
                        <h3>Walk-In or Mail-In Registration With Instant QR Tracking</h3>
                        <p>Your cashier logs device serial/IMEI, included accessories, and reported symptoms, generating a unique 5-character code, PIN, and QR link.</p>
                        <div class="lp-photo-wrap">
                            <img loading="lazy" decoding="async" src="<?= Helpers::e(Helpers::url('/assets/img/services-repair.webp')) ?>" alt="Device intake and diagnostic bench">
                        </div>
                    </article>

                    <article class="lp-bento-card lp-glass lp-glass-hover lp-col-5">
                        <span class="lp-step-tag">02 · QUOTE VALIDATION</span>
                        <h3>No Surprise Charges Before Wrench Time</h3>
                        <p>Technicians itemize parts, labor, and optional upgrades. Admins verify pricing before your portal enables individual upgrade toggles and final approval.</p>
                        <div class="lp-photo-wrap">
                            <img loading="lazy" decoding="async" src="<?= Helpers::e(Helpers::url('/assets/img/hero-workshop.webp')) ?>" alt="Precision repair workshop bench">
                        </div>
                    </article>

                    <article class="lp-bento-card lp-glass lp-glass-hover lp-col-5">
                        <span class="lp-step-tag">03 · BENCH PROGRESS & CHAT</span>
                        <h3>Live Bench Timestamps &amp; Direct Technician Chat</h3>
                        <p>Follow repair start timestamps, Waiting for Parts transitions, progress notes, and message your technician directly inside your ticket view.</p>
                    </article>

                    <article class="lp-bento-card lp-glass lp-glass-hover lp-col-7">
                        <span class="lp-step-tag">04 · RECONCILIATION &amp; RELEASE</span>
                        <h3>Receipt Check, Choice of Release &amp; E-Receipt</h3>
                        <p>Cashiers compare used parts against your approved quote, record payment, and release your device only after verifying your ticket code and PIN—then email your digital e-receipt.</p>
                    </article>
                </div>
            </section>

            <section class="lp-section" id="standards">
                <div class="lp-section-head">
                    <div>
                        <h2>Built for Security &amp; Accountability</h2>
                        <p>Every action carries an audit trail without requiring customers to register an account.</p>
                    </div>
                </div>

                <div class="lp-standards-grid">
                    <article class="lp-std-card lp-glass lp-glass-hover">
                        <div class="lp-icon-tile"><i class="bi bi-shield-check"></i></div>
                        <h3>Code + PIN Rate Guard</h3>
                        <p>QR scans pre-fill only the ticket code. Five failed PIN checks lock portal access for 15 minutes per ticket and IP.</p>
                    </article>

                    <article class="lp-std-card lp-glass lp-glass-hover">
                        <div class="lp-icon-tile"><i class="bi bi-clock-history"></i></div>
                        <h3>Timestamped Status Timeline</h3>
                        <p>Every transition writes to status history and staff audit logs, keeping intake, diagnosis, repair start, and release verifiable.</p>
                    </article>

                    <article class="lp-std-card lp-glass lp-glass-hover">
                        <div class="lp-icon-tile"><i class="bi bi-envelope-paper"></i></div>
                        <h3>Email &amp; SMS Dispatch</h3>
                        <p>Automatic notifications on intake, quote approval requests, expiry reminders, ready-for-release status, and final digital receipt.</p>
                    </article>
                </div>
            </section>

            <section class="lp-section" id="faq">
                <div class="lp-section-head">
                    <div>
                        <h2>Frequently Asked Questions</h2>
                        <p>Hover over any question card to reveal the answer.</p>
                    </div>
                </div>

                <div class="lp-faq-grid">
                    <article class="lp-faq-item lp-glass" tabindex="0">
                        <div class="lp-faq-q">Where do I find my Ticket Code and Portal PIN? <i class="bi bi-chevron-down" aria-hidden="true"></i></div>
                        <div class="lp-faq-collapse">
                            <div class="lp-faq-body-inner">
                                <div class="lp-faq-body">Your 5-character Ticket Code (like <code>A3F9C</code>) is on your printed intake slip and confirmation email. Your Portal PIN is the last 4 digits of the mobile number registered at intake.</div>
                            </div>
                        </div>
                    </article>

                    <article class="lp-faq-item lp-glass" tabindex="0">
                        <div class="lp-faq-q">Can I decline optional upgrades without cancelling the repair? <i class="bi bi-chevron-down" aria-hidden="true"></i></div>
                        <div class="lp-faq-collapse">
                            <div class="lp-faq-body-inner">
                                <div class="lp-faq-body">Yes. Items marked as optional upgrades have individual checkboxes on your ticket quote card so you only pay for the upgrades you want.</div>
                            </div>
                        </div>
                    </article>

                    <article class="lp-faq-item lp-glass" tabindex="0">
                        <div class="lp-faq-q">What happens if my quote expires or I deny the repair? <i class="bi bi-chevron-down" aria-hidden="true"></i></div>
                        <div class="lp-faq-collapse">
                            <div class="lp-faq-body-inner">
                                <div class="lp-faq-body">Denied or expired quotes transition your device to ready-for-return status with any applicable diagnostic fee shown clearly before release.</div>
                            </div>
                        </div>
                    </article>

                    <article class="lp-faq-item lp-glass" tabindex="0">
                        <div class="lp-faq-q">How do I switch between branch pickup and courier delivery? <i class="bi bi-chevron-down" aria-hidden="true"></i></div>
                        <div class="lp-faq-collapse">
                            <div class="lp-faq-body-inner">
                                <div class="lp-faq-body">Once your repair passes validation and billing, choose Pickup or Delivery directly inside your portal so the cashier can record courier tracking details.</div>
                            </div>
                        </div>
                    </article>
                </div>
            </section>

            <section class="lp-cta-card lp-glass">
                <div>
                    <h2>Ready to check your device?</h2>
                    <p>Jump back to the top tracker or sign in as branch staff.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a class="lp-btn-primary" href="#top" data-jump-top><i class="bi bi-arrow-up-circle"></i> Track a Ticket</a>
                    <a class="lp-btn-ghost" href="<?= Helpers::e(Helpers::url('/staff/login')) ?>"><i class="bi bi-person-badge"></i> Staff Sign In</a>
                </div>
            </section>
        </main>

        <footer class="lp-footer">
            <span>&copy; <?= date('Y') ?> RepairTrack &bull; Multi-Branch Device Repair Management</span>
            <div class="d-flex gap-3">
                <a href="<?= Helpers::e(Helpers::url('/guide')) ?>">Guide</a>
                <a href="<?= Helpers::e(Helpers::url('/staff/login')) ?>">Staff Portal</a>
            </div>
        </footer>
    </div>

    <script src="<?= Helpers::e(Helpers::url('/assets/libs/sweetalert2.js')) ?>"></script>
    <script>
    window.__RT_FLASHES__ = <?= json_encode($flashes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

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
        const toggle = document.getElementById('lpMenuToggle');
        const nav = document.getElementById('lpNav');
        if (toggle && nav) {
            toggle.addEventListener('click', function() {
                const open = nav.classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            nav.querySelectorAll('.lp-nav-link').forEach(function(link) {
                link.addEventListener('click', function() {
                    nav.classList.remove('is-open');
                    toggle.setAttribute('aria-expanded', 'false');
                });
            });
        }

        const codeInput = document.getElementById('ticket_code');
        if (codeInput) {
            codeInput.addEventListener('input', function() {
                this.value = this.value.toUpperCase().replace(/[^A-F0-9]/g, '').slice(0, 5);
            });
        }

        document.querySelectorAll('[data-jump-top]').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                window.scrollTo({ top: 0, behavior: 'smooth' });
                if (codeInput && typeof codeInput.focus === 'function') {
                    try { codeInput.focus({ preventScroll: true }); } catch (_) {}
                }
            });
        });

        document.querySelectorAll('.lp-faq-item').forEach(function(item) {
            item.addEventListener('click', function() {
                if (window.matchMedia && window.matchMedia('(hover: none)').matches) {
                    item.classList.toggle('is-open');
                }
            });
        });
    })();
    </script>
    <script src="<?= Helpers::e(Helpers::url('/assets/js/alerts.js')) ?>"></script>
    <script src="<?= Helpers::e(Helpers::url('/assets/js/walkthroughs.js')) ?>" defer></script>
</body>
</html>
