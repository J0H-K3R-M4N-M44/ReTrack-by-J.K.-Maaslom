<?php
use App\Core\Auth;
use App\Core\Helpers;

$staff = $staffUser ?? Auth::user();
$missingPath = (string) ($requestPath ?? '/');
$staffHome = $staff ? Auth::dashboardPathForRole($staff['role']) : '/staff/login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 Page Not Found | RepairTrack</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::url('/assets/css/auth-stage.css')) ?>" rel="stylesheet">
</head>
<body class="rt-login-page">
    <?php require dirname(__DIR__) . '/components/VideoBackdrop.php'; ?>

    <main class="rt-login-shell">
        <div class="rt-brand-wrap">
            <div class="rt-brand-tag"><i class="bi bi-exclamation-diamond"></i> Error 404 · Not Found</div>
            <h1 class="rt-brand-title">RepairTrack</h1>
            <p class="rt-brand-sub">
                The page or route you tried to open isn’t available on this branch portal. Use the quick links or jump straight to a repair ticket.
            </p>
            <div class="rt-role-pills">
                <a class="rt-role-pill" href="<?= Helpers::e(Helpers::url('/')) ?>"><i class="bi bi-qr-code-scan me-1 text-info"></i>Ticket Lookup</a>
                <a class="rt-role-pill" href="<?= Helpers::e(Helpers::url('/guide')) ?>"><i class="bi bi-compass me-1 text-info"></i>Playbook Guide</a>
                <a class="rt-role-pill" href="<?= Helpers::e(Helpers::url($staffHome)) ?>"><i class="bi bi-shield-lock me-1 text-info"></i><?= $staff ? 'Workspace' : 'Staff Login' ?></a>
            </div>
        </div>

        <section class="rt-login-panel" aria-label="Route recovery options">
            <div class="d-flex align-items-center gap-3 mb-3">
                <span class="rt-step-icon" style="width:46px;height:46px;border-radius:14px;font-size:1.3rem;">
                    <i class="bi bi-signpost-split"></i>
                </span>
                <div>
                    <h2 class="mb-0" style="font-size:1.5rem;">Page not found</h2>
                    <div class="small text-muted font-monospace text-truncate" style="max-width:290px;" title="<?= Helpers::e($missingPath) ?>">
                        <?= Helpers::e($missingPath) ?>
                    </div>
                </div>
            </div>

            <p class="small text-muted mb-3">
                Check the URL for typos, enter a 5-character Ticket Code below to open the customer tracker, or return to the homepage.
            </p>

            <form method="GET" action="<?= Helpers::e(Helpers::url('/track')) ?>" class="mb-3">
                <label class="form-label small fw-bold mb-1" for="nf_ticket_code">Quick Ticket Lookup</label>
                <div class="rt-input-wrap">
                    <i class="bi bi-ticket-perforated" aria-hidden="true"></i>
                    <input type="text"
                           id="nf_ticket_code"
                           name="code"
                           maxlength="5"
                           placeholder="A3F9C"
                           style="font-family:'JetBrains Mono',monospace;letter-spacing:0.12em;text-transform:uppercase;font-weight:600;"
                           oninput="this.value=this.value.toUpperCase().replace(/[^A-F0-9]/g,'').slice(0,5)">
                    <button type="submit" class="rt-pw-toggle" aria-label="Lookup ticket code">
                        <i class="bi bi-arrow-right-circle-fill fs-5 text-primary" aria-hidden="true"></i>
                    </button>
                </div>
            </form>

            <a href="<?= Helpers::e(Helpers::url('/')) ?>" class="rt-login-btn mb-3">
                <i class="bi bi-house-door"></i>
                <span>Go to Homepage &amp; Tracker</span>
            </a>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top small">
                <a href="<?= Helpers::e(Helpers::url('/guide')) ?>" class="text-decoration-none fw-semibold text-primary">
                    <i class="bi bi-compass me-1"></i>Role Playbook
                </a>
                <a href="<?= Helpers::e(Helpers::url($staffHome)) ?>" class="text-decoration-none fw-semibold text-muted">
                    <?= $staff ? 'Back to My Dashboard &rarr;' : 'Staff Sign In &rarr;' ?>
                </a>
            </div>
        </section>
    </main>
</body>
</html>
