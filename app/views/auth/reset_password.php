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
    <title>Choose a New Password | RepairTrack</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::url('/assets/css/swal-theme.css')) ?>" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::url('/assets/css/auth-stage.css')) ?>" rel="stylesheet">
</head>
<body class="rt-login-page">
    <?php require dirname(__DIR__) . '/components/VideoBackdrop.php'; ?>

    <main class="rt-login-shell">
        <div class="rt-brand-wrap">
            <div class="rt-brand-tag"><i class="bi bi-shield-check"></i> Account Recovery</div>
            <h1 class="rt-brand-title">RepairTrack</h1>
            <p class="rt-brand-sub">
                Set a strong new password (8–72 characters). This reset link works once and expires automatically after 30 minutes.
            </p>
            <div class="rt-role-pills">
                <span class="rt-role-pill"><i class="bi bi-key me-1 text-info"></i>8–72 Characters</span>
                <span class="rt-role-pill"><i class="bi bi-shield-lock me-1 text-info"></i>Hashed &amp; Audited</span>
            </div>
        </div>

        <section class="rt-login-panel" aria-label="Choose new password form">
            <h2>Choose a New Password</h2>

            <?php if (empty($tokenValid)): ?>
                <div class="alert alert-danger small mt-3 mb-3">
                    <i class="bi bi-exclamation-octagon me-1"></i>
                    This password reset link is invalid, expired, or has already been used.
                </div>
                <a href="<?= Helpers::e(Helpers::url('/staff/forgot-password')) ?>" class="rt-login-btn mb-3">
                    Request a New Reset Link
                </a>
            <?php else: ?>
                <p class="small text-muted mb-4">Resetting password for <strong><?= Helpers::e($targetEmail ?? '') ?></strong></p>
                <form method="POST" action="<?= Helpers::e(Helpers::url('/staff/reset-password')) ?>">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="token" value="<?= Helpers::e($token ?? '') ?>">

                    <div class="mb-3">
                        <label class="form-label small fw-bold mb-1" for="new_pw">New Password</label>
                        <div class="rt-input-wrap">
                            <i class="bi bi-lock" aria-hidden="true"></i>
                            <input type="password" id="new_pw" name="password" placeholder="At least 8 characters" required minlength="8" maxlength="72" autocomplete="new-password" autofocus>
                            <button type="button" class="rt-pw-toggle" data-pw-toggle="new_pw" aria-label="Show password" aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1" for="conf_pw">Confirm Password</label>
                        <div class="rt-input-wrap">
                            <i class="bi bi-lock-fill" aria-hidden="true"></i>
                            <input type="password" id="conf_pw" name="confirm_password" placeholder="Re-enter password" required minlength="8" maxlength="72" autocomplete="new-password">
                            <button type="button" class="rt-pw-toggle" data-pw-toggle="conf_pw" aria-label="Show password" aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="small fw-semibold text-warning mb-2" id="capsLockWarnReset" role="status" hidden>
                        <i class="bi bi-exclamation-triangle me-1"></i>Caps Lock is on
                    </div>
                    <div class="small mb-3" id="pwMatchHint" aria-live="polite"></div>

                    <button type="submit" class="rt-login-btn mb-3" id="updatePwBtn">Update Password</button>
                </form>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center small pt-3 border-top">
                <a href="<?= Helpers::e(Helpers::url('/staff/login')) ?>" class="text-decoration-none fw-semibold text-primary">&larr; Back to sign in</a>
                <a href="<?= Helpers::e(Helpers::url('/')) ?>" class="text-decoration-none text-muted">Home</a>
            </div>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    window.__RT_FLASHES__ = <?= json_encode($flashes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    (function() {
        document.querySelectorAll('[data-pw-toggle]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const target = document.getElementById(btn.getAttribute('data-pw-toggle'));
                if (!target) return;
                const show = target.type === 'password';
                target.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', String(show));
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                btn.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            });
        });

        const pw = document.getElementById('new_pw');
        const cf = document.getElementById('conf_pw');
        const caps = document.getElementById('capsLockWarnReset');
        const hint = document.getElementById('pwMatchHint');
        const submitBtn = document.getElementById('updatePwBtn');

        [pw, cf].forEach(function(el) {
            if (!el) return;
            el.addEventListener('keyup', function(e) {
                if (caps && typeof e.getModifierState === 'function') {
                    caps.hidden = !e.getModifierState('CapsLock');
                }
            });
            el.addEventListener('input', function() {
                if (!hint || !pw || !cf) return;
                if (cf.value === '') {
                    hint.textContent = '';
                    if (submitBtn) submitBtn.disabled = false;
                    return;
                }
                const match = pw.value === cf.value;
                hint.className = 'small fw-semibold mb-3 ' + (match ? 'text-success' : 'text-danger');
                hint.innerHTML = match
                    ? '<i class="bi bi-check-circle me-1"></i>Passwords match'
                    : '<i class="bi bi-x-circle me-1"></i>Passwords do not match yet';
                if (submitBtn) submitBtn.disabled = !match;
            });
        });
    })();
    </script>
    <script src="<?= Helpers::e(Helpers::url('/assets/js/alerts.js')) ?>"></script>
</body>
</html>
