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
    <style>
        body.rt-login-page {
            margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
            padding: clamp(18px, 3vw, 36px); background: #0b131e;
            font-family: 'Inter', sans-serif;
        }
        .rt-bg-video, .rt-bg-poster {
            position: fixed; inset: 0; width: 100%; height: 100%; object-fit: cover; z-index: 0;
            filter: saturate(0.8) contrast(1.12) brightness(0.58);
        }
        .rt-bg-poster { display: none; }
        .rt-video-overlay { position: fixed; inset: 0; z-index: 1; background: rgba(11, 19, 30, 0.72); }
        @media (prefers-reduced-motion: reduce) { .rt-bg-video { display: none; } .rt-bg-poster { display: block; } }
        .rt-login-shell {
            position: relative; z-index: 2; width: min(1020px, 100%);
            display: grid; grid-template-columns: minmax(0, 0.9fr) minmax(340px, 460px);
            align-items: center; gap: clamp(28px, 6vw, 72px);
        }
        @media (max-width: 860px) { .rt-login-shell { grid-template-columns: 1fr; max-width: 460px; } .rt-brand-wrap { text-align: center; } }
        .rt-brand-tag {
            display: inline-flex; padding: 7px 14px; border: 1px solid rgba(147, 197, 253, 0.35); border-radius: 999px;
            background: rgba(37, 99, 235, 0.16); color: #bfdbfe; font-size: 0.72rem; font-weight: 700;
            letter-spacing: 0.13em; text-transform: uppercase; margin-bottom: 16px;
        }
        .rt-brand-title {
            font-family: 'Plus Jakarta Sans', sans-serif; font-size: clamp(2.4rem, 5vw, 4.2rem);
            font-weight: 800; letter-spacing: -0.045em; line-height: 1; color: #ffffff; margin: 0 0 14px;
        }
        .rt-login-panel {
            background: #ffffff; color: #0f172a; border: 1px solid #dbe4ef; border-radius: 24px;
            padding: clamp(26px, 4vw, 38px); box-shadow: 0 30px 80px rgba(0, 0, 0, 0.42);
        }
        .rt-input-wrap {
            display: flex; align-items: center; gap: 10px; min-height: 50px; padding: 0 12px;
            border: 1px solid #dbe4ef; border-radius: 12px; background: #f8fafc;
        }
        .rt-input-wrap:focus-within { background: #fff; border-color: #2563eb; box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12); }
        .rt-input-wrap input { flex: 1; border: none; background: transparent; outline: none; font-size: 0.96rem; }
        .rt-login-btn {
            width: 100%; min-height: 48px; border: none; border-radius: 999px; background: #2563eb;
            color: #ffffff; font-weight: 700; cursor: pointer;
        }
        .rt-login-btn:hover { background: #1d4ed8; }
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
            <div class="rt-brand-tag"><i class="bi bi-key me-1"></i> Account Recovery</div>
            <h1 class="rt-brand-title">RepairTrack</h1>
            <p class="small mb-0" style="color:#cbd5e1;max-width:380px;">
                Staff members can request a 30-minute one-time reset link by email, or ask an Admin to issue one from Staff Accounts.
            </p>
        </div>

        <section class="rt-login-panel">
            <h2 class="h4 fw-bold mb-1">Reset Password</h2>
            <p class="small text-muted mb-4">Enter the email address for your active staff account. We'll email a one-time link.</p>

            <form method="POST" action="<?= Helpers::e(Helpers::url('/staff/forgot-password')) ?>">
                <?= Csrf::field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-bold mb-1" for="reset_email">Work Email</label>
                    <div class="rt-input-wrap">
                        <i class="bi bi-envelope text-muted"></i>
                        <input type="email" id="reset_email" name="email" required autofocus placeholder="name@repairtrack.local" autocomplete="email">
                    </div>
                </div>
                <button type="submit" class="rt-login-btn mb-3">Email Reset Link</button>
            </form>

            <div class="d-flex justify-content-between align-items-center small pt-2 border-top">
                <a href="<?= Helpers::e(Helpers::url('/staff/login')) ?>" class="text-decoration-none fw-semibold text-primary">&larr; Back to sign in</a>
                <a href="<?= Helpers::e(Helpers::url('/')) ?>" class="text-decoration-none text-muted">Home</a>
            </div>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>window.__RT_FLASHES__ = <?= json_encode($flashes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;</script>
    <script src="<?= Helpers::e(Helpers::url('/assets/js/alerts.js')) ?>"></script>
</body>
</html>
