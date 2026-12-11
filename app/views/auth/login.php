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
    <link href="<?= Helpers::e(Helpers::url('/assets/css/auth-stage.css')) ?>" rel="stylesheet">
</head>
<body class="rt-login-page">
    <?php require dirname(__DIR__) . '/components/VideoBackdrop.php'; ?>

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
