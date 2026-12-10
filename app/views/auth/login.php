<?php
use App\Core\Csrf;
use App\Core\Helpers;
?>
<div class="rt-auth-wrap">
    <div class="text-center mb-4">
        <span class="rt-brand-mark mx-auto mb-3" style="width:44px;height:44px;font-size:1.25rem;border-radius:12px;">
            <i class="bi bi-shield-lock"></i>
        </span>
        <h1 class="h3 fw-bold mb-1">Staff Workspace</h1>
        <p class="text-muted mb-0">Sign in as Admin, Cashier, or Technician</p>
    </div>

    <div class="card rt-auth-card">
        <div class="card-body p-4 p-sm-5">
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

            <div class="border-top mt-4 pt-3">
                <div class="small text-muted fw-medium mb-2">Quick demo accounts (password: <code>password123</code>):</div>
                <div class="rt-demo-chips">
                    <button type="button" class="btn btn-sm rt-demo-chip" onclick="fillStaff('admin@repairtrack.local')">Admin</button>
                    <button type="button" class="btn btn-sm rt-demo-chip" onclick="fillStaff('cashier.mnl@repairtrack.local')">Cashier (MNL)</button>
                    <button type="button" class="btn btn-sm rt-demo-chip" onclick="fillStaff('tech1.mnl@repairtrack.local')">Technician (MNL)</button>
                    <button type="button" class="btn btn-sm rt-demo-chip" onclick="fillStaff('cashier.ceb@repairtrack.local')">Cashier (CEB)</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function fillStaff(email) {
    document.getElementById('staff_email').value = email;
    document.getElementById('staff_password').value = 'password123';
}
</script>
