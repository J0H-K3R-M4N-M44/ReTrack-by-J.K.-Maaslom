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
    <title>Reset Password | RepairTrack</title>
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
            <div class="rt-brand-tag"><i class="bi bi-key"></i> Account Recovery</div>
            <h1 class="rt-brand-title">RepairTrack</h1>
            <p class="rt-brand-sub">
                Staff members can request a 30-minute one-time reset link by email, or ask an Admin to issue one directly from Staff Accounts.
            </p>
            <div class="rt-role-pills">
                <span class="rt-role-pill"><i class="bi bi-hourglass-split me-1 text-info"></i>30-min Expiry</span>
                <span class="rt-role-pill"><i class="bi bi-shield-check me-1 text-info"></i>Single-Use Token</span>
                <span class="rt-role-pill"><i class="bi bi-lock me-1 text-info"></i>Anti-Enumeration</span>
            </div>
        </div>

        <section class="rt-login-panel" aria-label="Forgot password form">
            <h2>Reset Password</h2>
            <p class="small text-muted mb-4">Enter the email address for your active staff account. We’ll email a one-time link.</p>

            <form method="POST" action="<?= Helpers::e(Helpers::url('/staff/forgot-password')) ?>">
                <?= Csrf::field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-bold mb-1" for="reset_email">Work Email</label>
                    <div class="rt-input-wrap">
                        <i class="bi bi-envelope" aria-hidden="true"></i>
                        <input type="email" id="reset_email" name="email" required autofocus placeholder="name@repairtrack.local" autocomplete="email">
                    </div>
                </div>
                <button type="submit" class="rt-login-btn mb-3">Email Reset Link</button>
            </form>

            <div class="d-flex justify-content-between align-items-center small pt-3 border-top">
                <a href="<?= Helpers::e(Helpers::url('/staff/login')) ?>" class="text-decoration-none fw-semibold text-primary">&larr; Back to sign in</a>
                <a href="<?= Helpers::e(Helpers::url('/guide')) ?>" class="text-decoration-none text-muted">Playbook &rarr;</a>
            </div>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>window.__RT_FLASHES__ = <?= json_encode($flashes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;</script>
    <script src="<?= Helpers::e(Helpers::url('/assets/js/alerts.js')) ?>"></script>
</body>
</html>
