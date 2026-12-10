<?php
use App\Core\Csrf;
use App\Core\Helpers;
?>
<style>
.rt-login-split {
    max-width: 920px;
    margin: 28px auto;
    display: grid;
    grid-template-columns: 1.05fr 1fr;
    background: var(--rt-surface);
    border: 1px solid var(--rt-border);
    border-radius: 12px;
    overflow: hidden;
    box-shadow: var(--rt-shadow-card, 0 1px 3px rgba(15, 23, 42, 0.06));
}
.rt-login-media {
    position: relative;
    min-height: 460px;
    background: #0f172a;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding: 28px;
    color: #f8fafc;
}
.rt-login-media video,
.rt-login-media img.rt-login-poster {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    z-index: 0;
}
.rt-login-media img.rt-login-poster {
    display: none;
}
.rt-login-scrim {
    position: absolute;
    inset: 0;
    background: rgba(15, 23, 42, 0.58);
    z-index: 1;
}
.rt-login-media-content {
    position: relative;
    z-index: 2;
}
@media (max-width: 991.98px) {
    .rt-login-split {
        max-width: 480px;
        grid-template-columns: 1fr;
    }
    .rt-login-media {
        display: none;
    }
}
@media (prefers-reduced-motion: reduce) {
    .rt-login-media video {
        display: none;
    }
    .rt-login-media img.rt-login-poster {
        display: block;
    }
}
</style>

<div class="rt-login-split">
    <aside class="rt-login-media" aria-label="Workshop overview">
        <video autoplay muted loop playsinline preload="metadata"
               poster="<?= Helpers::e(Helpers::url('/assets/img/hero-workshop.jpg')) ?>">
            <source src="<?= Helpers::e(Helpers::url('/assets/media/login-bg.mp4')) ?>" type="video/mp4">
        </video>
        <img class="rt-login-poster"
             src="<?= Helpers::e(Helpers::url('/assets/img/hero-workshop.jpg')) ?>"
             alt="RepairTrack workshop bench">
        <div class="rt-login-scrim" aria-hidden="true"></div>
        <div class="rt-login-media-content">
            <div class="small text-uppercase fw-bold mb-2" style="letter-spacing:0.08em;color:#93c5fd;">
                Multi-Branch Operations
            </div>
            <h2 class="h4 fw-bold mb-2 text-white">RepairTrack Staff Portal</h2>
            <p class="small mb-3" style="color:#e2e8f0;">
                Coordinated intake, repair diagnostics, branch parts control, and audited device handovers.
            </p>
            <div class="d-flex flex-column gap-2 small" style="color:#f1f5f9;">
                <div><i class="bi bi-shield-check me-2 text-info"></i><strong>Admin:</strong> Quote validation, finances &amp; supply invoices</div>
                <div><i class="bi bi-inboxes me-2 text-info"></i><strong>Cashier:</strong> Intake slips, receipt check &amp; release</div>
                <div><i class="bi bi-tools me-2 text-info"></i><strong>Technician:</strong> Diagnostics, model-matched parts &amp; chat</div>
            </div>
        </div>
    </aside>

    <div class="p-4 p-sm-5">
        <div class="mb-4">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="rt-brand-mark" style="width:36px;height:36px;font-size:1rem;border-radius:10px;">
                    <i class="bi bi-shield-lock"></i>
                </span>
                <h1 class="h4 fw-bold mb-0">Staff Workspace</h1>
            </div>
            <p class="text-muted small mb-0">Sign in as Admin, Cashier, or Technician</p>
        </div>

        <form method="POST" action="<?= Helpers::e(Helpers::url('/staff/login')) ?>">
            <?= Csrf::field() ?>
            <div class="mb-3">
                <label class="form-label" for="staff_email">Email Address</label>
                <input type="email" id="staff_email" name="email" class="form-control form-control-lg" required autofocus placeholder="name@repairtrack.local">
            </div>
            <div class="mb-4">
                <label class="form-label" for="staff_password">Password</label>
                <input type="password" id="staff_password" name="password" class="form-control form-control-lg" required placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primary btn-lg w-100 fw-semibold">
                <i class="bi bi-box-arrow-in-right"></i>Sign In
            </button>
        </form>

        <?php if (Helpers::isDemoMode()): ?>
            <div class="border-top mt-4 pt-3">
                <div class="small text-muted fw-medium mb-2">Quick demo accounts (offline mode · password: <code>password123</code>):</div>
                <div class="rt-demo-chips">
                    <button type="button" class="btn btn-sm rt-demo-chip" onclick="fillStaff('admin@repairtrack.local')">Admin</button>
                    <button type="button" class="btn btn-sm rt-demo-chip" onclick="fillStaff('cashier.mnl@repairtrack.local')">Cashier (MNL)</button>
                    <button type="button" class="btn btn-sm rt-demo-chip" onclick="fillStaff('tech1.mnl@repairtrack.local')">Technician (MNL)</button>
                    <button type="button" class="btn btn-sm rt-demo-chip" onclick="fillStaff('cashier.ceb@repairtrack.local')">Cashier (CEB)</button>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function fillStaff(email) {
    document.getElementById('staff_email').value = email;
    document.getElementById('staff_password').value = 'password123';
}
</script>
