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
    <title>Staff Sign In | RepairTrack</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::url('/assets/css/swal-theme.css')) ?>" rel="stylesheet">
    <style>
        :root {
            --lg-bg: #0b131e;
            --lg-ink: #0f172a;
            --lg-muted: #64748b;
            --lg-accent: #2563eb;
            --lg-accent-hover: #1d4ed8;
            --lg-border: #dbe4ef;
        }
        *, *::before, *::after { box-sizing: border-box; }
        body.rt-login-page {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: clamp(18px, 3vw, 36px);
            background: var(--lg-bg);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            overflow-x: hidden;
        }
        .rt-bg-video,
        .rt-bg-poster {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 0;
            filter: saturate(0.8) contrast(1.12) brightness(0.58);
        }
        .rt-bg-poster { display: none; }
        .rt-video-overlay {
            position: fixed;
            inset: 0;
            z-index: 1;
            background: rgba(11, 19, 30, 0.72);
        }
        @media (prefers-reduced-motion: reduce) {
            .rt-bg-video { display: none; }
            .rt-bg-poster { display: block; }
        }
        .rt-login-shell {
            position: relative;
            z-index: 2;
            width: min(1060px, 100%);
            display: grid;
            grid-template-columns: minmax(0, 0.92fr) minmax(340px, 470px);
            align-items: center;
            gap: clamp(28px, 6vw, 76px);
        }
        @media (max-width: 860px) {
            .rt-login-shell {
                grid-template-columns: 1fr;
                max-width: 480px;
                gap: 24px;
            }
            .rt-brand-wrap { text-align: center; }
            .rt-brand-sub { margin-inline: auto; }
        }
        .rt-brand-tag {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 14px;
            border: 1px solid rgba(147, 197, 253, 0.35);
            border-radius: 999px;
            background: rgba(37, 99, 235, 0.16);
            color: #bfdbfe;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.13em;
            text-transform: uppercase;
            margin-bottom: 16px;
        }
        .rt-brand-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: clamp(2.6rem, 5.5vw, 4.6rem);
            font-weight: 800;
            letter-spacing: -0.045em;
            line-height: 1;
            color: #ffffff;
            margin: 0 0 18px;
        }
        .rt-brand-sub {
            max-width: 410px;
            color: #cbd5e1;
            font-size: 1.02rem;
            line-height: 1.65;
            margin: 0 0 22px;
        }
        .rt-role-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        @media (max-width: 860px) {
            .rt-role-pills { justify-content: center; }
        }
        .rt-role-pill {
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            color: #e2e8f0;
            font-size: 0.76rem;
            font-weight: 600;
        }
        .rt-login-panel {
            background: #ffffff;
            color: var(--lg-ink);
            border: 1px solid var(--lg-border);
            border-radius: 24px;
            padding: clamp(26px, 4vw, 40px);
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.42);
        }
        .rt-login-panel h2 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 1.75rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            margin: 0 0 6px;
        }
        .rt-input-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 50px;
            padding: 0 12px;
            border: 1px solid var(--lg-border);
            border-radius: 12px;
            background: #f8fafc;
            transition: border-color 160ms ease, box-shadow 160ms ease, background-color 160ms ease;
        }
        .rt-input-wrap:focus-within {
            background: #ffffff;
            border-color: var(--lg-accent);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
        }
        .rt-input-wrap i {
            color: var(--lg-muted);
            font-size: 1rem;
        }
        .rt-input-wrap:focus-within i {
            color: var(--lg-accent);
        }
        .rt-input-wrap input {
            flex: 1 1 auto;
            min-width: 0;
            border: none;
            background: transparent;
            outline: none;
            color: var(--lg-ink);
            font-size: 0.96rem;
            padding: 10px 0;
        }
        .rt-pw-toggle {
            border: none;
            background: transparent;
            color: var(--lg-muted);
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .rt-pw-toggle:hover {
            background: #eff6ff;
            color: var(--lg-accent);
        }
        .rt-login-btn {
            width: 100%;
            min-height: 50px;
            border: none;
            border-radius: 999px;
            background: var(--lg-accent);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.96rem;
            cursor: pointer;
            transition: background-color 150ms ease, transform 150ms ease;
        }
        .rt-login-btn:hover {
            background: var(--lg-accent-hover);
            transform: translateY(-1px);
        }
        .rt-demo-chip {
            border: 1px solid var(--lg-border);
            background: #f8fafc;
            color: var(--lg-ink);
            border-radius: 999px;
            padding: 4px 10px;
            font-size: 0.74rem;
            font-weight: 600;
            cursor: pointer;
        }
        .rt-demo-chip:hover {
            border-color: var(--lg-accent);
            color: var(--lg-accent);
        }
    </style>
</head>
<body class="rt-login-page">
    <video class="rt-bg-video" autoplay muted loop playsinline preload="metadata"
           poster="<?= Helpers::e(Helpers::url('/assets/img/hero-workshop.jpg')) ?>" aria-hidden="true">
        <source src="<?= Helpers::e(Helpers::url('/assets/media/login-bg.mp4')) ?>" type="video/mp4">
    </video>
    <img class="rt-bg-poster" src="<?= Helpers::e(Helpers::url('/assets/img/hero-workshop.jpg')) ?>" alt="" aria-hidden="true">
    <div class="rt-video-overlay" aria-hidden="true"></div>

    <main class="rt-login-shell">
        <div class="rt-brand-wrap">
            <div class="rt-brand-tag"><i class="bi bi-shield-lock"></i> RepairTrack staff access</div>
            <h1 class="rt-brand-title">RepairTrack</h1>
            <p class="rt-brand-sub">
                A focused workspace for repair teams. Sign in to continue to the tools and branch records assigned to your role.
            </p>
            <div class="rt-role-pills">
                <span class="rt-role-pill"><i class="bi bi-grid me-1 text-info"></i>Admin</span>
                <span class="rt-role-pill"><i class="bi bi-inboxes me-1 text-info"></i>Cashier</span>
                <span class="rt-role-pill"><i class="bi bi-tools me-1 text-info"></i>Technician</span>
            </div>
        </div>

        <section class="rt-login-panel" aria-label="Staff sign in form">
            <h2>Staff sign in</h2>
            <p class="small text-muted mb-4">Use your work email. Your account opens the workspace for your assigned role.</p>

            <form method="POST" action="<?= Helpers::e(Helpers::url('/staff/login')) ?>" autocomplete="on">
                <?= Csrf::field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-bold mb-1" for="staff_email">Email</label>
                    <div class="rt-input-wrap">
                        <i class="bi bi-person" aria-hidden="true"></i>
                        <input type="email" id="staff_email" name="email" placeholder="name@repairtrack.local" autocomplete="username" required autofocus>
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-bold mb-1" for="staff_password">Password</label>
                    <div class="rt-input-wrap">
                        <i class="bi bi-lock" aria-hidden="true"></i>
                        <input type="password" id="staff_password" name="password" placeholder="Password" autocomplete="current-password" required>
                        <button type="button" class="rt-pw-toggle" id="togglePwBtn" aria-label="Show password" aria-pressed="false">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div class="small fw-semibold text-warning mb-2" id="capsLockWarn" role="status" hidden>
                    <i class="bi bi-exclamation-triangle me-1"></i>Caps Lock is on
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 small">
                    <a href="<?= Helpers::e(Helpers::url('/')) ?>" class="text-decoration-none fw-semibold text-primary">
                        &larr; Back to home
                    </a>
                    <a href="<?= Helpers::e(Helpers::url('/staff/forgot-password')) ?>" class="text-decoration-none fw-semibold text-primary">
                        Forgot Password?
                    </a>
                </div>

                <button type="submit" class="rt-login-btn">Login</button>
            </form>

            <?php if (Helpers::isDemoMode()): ?>
                <div class="border-top mt-4 pt-3">
                    <div class="small text-muted fw-medium mb-2" style="font-size:0.74rem;">Quick demo accounts (offline mode · <code>password123</code>):</div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="rt-demo-chip" onclick="fillStaff('admin@repairtrack.local')">Admin</button>
                        <button type="button" class="rt-demo-chip" onclick="fillStaff('cashier.mnl@repairtrack.local')">Cashier (MNL)</button>
                        <button type="button" class="rt-demo-chip" onclick="fillStaff('tech1.mnl@repairtrack.local')">Technician (MNL)</button>
                        <button type="button" class="rt-demo-chip" onclick="fillStaff('cashier.ceb@repairtrack.local')">Cashier (CEB)</button>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    window.__RT_FLASHES__ = <?= json_encode($flashes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    function fillStaff(email) {
        document.getElementById('staff_email').value = email;
        document.getElementById('staff_password').value = 'password123';
    }
    (function() {
        const pw = document.getElementById('staff_password');
        const btn = document.getElementById('togglePwBtn');
        const caps = document.getElementById('capsLockWarn');
        if (btn && pw) {
            btn.addEventListener('click', () => {
                const show = pw.type === 'password';
                pw.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', String(show));
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                btn.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            });
            pw.addEventListener('keyup', (e) => {
                if (caps && typeof e.getModifierState === 'function') {
                    caps.hidden = !e.getModifierState('CapsLock');
                }
            });
        }
    })();
    </script>
    <script src="<?= Helpers::e(Helpers::url('/assets/js/alerts.js')) ?>"></script>
</body>
</html>
