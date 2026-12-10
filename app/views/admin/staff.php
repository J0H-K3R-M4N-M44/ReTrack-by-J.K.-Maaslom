<?php
use App\Core\Csrf;
use App\Core\Helpers;
$adminGenReset = $_SESSION['admin_generated_reset'] ?? null;
unset($_SESSION['admin_generated_reset']);
?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-people me-2 text-primary"></i>Staff Accounts <span class="badge rounded-pill bg-light text-secondary border ms-1"><?= count($staffList) ?></span></span>
        <button class="btn btn-primary btn-sm fw-semibold" onclick="openStaffModal()">
            <i class="bi bi-person-plus"></i>Add Staff
        </button>
    </div>
    <div class="rt-table-wrap">
        <table class="table table-hover align-middle" data-paginate="10">
            <thead>
                <tr>
                    <th style="width:20%;">Full Name</th>
                    <th style="width:22%;" class="d-none d-md-table-cell">Email</th>
                    <th style="width:12%;" class="text-center">Role</th>
                    <th style="width:22%;" class="d-none d-lg-table-cell">Assigned Branch</th>
                    <th style="width:10%;" class="text-center">Status</th>
                    <th style="width:14%;" class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($staffList as $s): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold text-truncate"><?= Helpers::e($s['full_name']) ?></div>
                            <div class="d-md-none small text-muted text-truncate"><?= Helpers::e($s['email']) ?></div>
                        </td>
                        <td class="small text-truncate d-none d-md-table-cell">
                            <div>
                                <?= Helpers::e($s['email']) ?>
                                <?php if (!empty($s['email_verified_at'])): ?>
                                    <i class="bi bi-patch-check-fill text-success ms-1" title="Email verified"></i>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($s['contact_number'])): ?>
                                <div class="text-muted font-monospace" style="font-size:0.74rem;">
                                    <?= Helpers::e($s['contact_number']) ?>
                                    <?php if (!empty($s['phone_verified_at'])): ?>
                                        <i class="bi bi-patch-check-fill text-success ms-1" title="Phone verified"></i>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <span class="badge rounded-pill text-uppercase <?= $s['role'] === 'admin' ? 'bg-dark text-white' : ($s['role'] === 'cashier' ? 'bg-primary-subtle text-primary' : 'bg-info-subtle text-info') ?>">
                                <?= Helpers::e($s['role']) ?>
                            </span>
                        </td>
                        <td class="small text-truncate d-none d-lg-table-cell"><?= Helpers::e($s['branch_name'] ?? 'All Branches (Admin)') ?></td>
                        <td class="text-center">
                            <span class="badge rounded-pill <?= (int) $s['is_active'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>">
                                <?= (int) $s['is_active'] ? 'Active' : 'Disabled' ?>
                            </span>
                        </td>
                        <td class="text-center text-nowrap">
                            <button class="btn-rt-open me-1"
                                    onclick='openStaffModal(<?= json_encode($s, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                Edit
                            </button>
                            <?php if ((int) $s['is_active'] === 1): ?>
                                <form method="POST"
                                      action="<?= Helpers::e(Helpers::url('/admin/staff/' . (int) $s['id'] . '/reset-password')) ?>"
                                      class="d-inline"
                                      data-confirm-title="Send password reset?"
                                      data-confirm-text="Emails a 30-minute one-time password reset link to <?= Helpers::e($s['email']) ?>."
                                      data-confirm-btn="Send Reset Link"
                                      data-loading-text="Sending reset email…">
                                    <?= Csrf::field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-warning py-0 px-2" title="Email password reset link">
                                        <i class="bi bi-key"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Staff Modal -->
<div class="modal fade" id="staffModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="<?= Helpers::e(Helpers::url('/admin/staff/save')) ?>" class="modal-content">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" id="s_id" value="0">
            <div class="modal-header">
                <h5 class="modal-title" id="staffModalTitle">Add Staff Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Full Name *</label>
                    <input type="text" name="full_name" id="s_name" class="form-control" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Email *</label>
                        <input type="email" name="email" id="s_email" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Contact Number</label>
                        <input type="tel" name="contact_number" id="s_phone" class="form-control" placeholder="09171234567">
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Role *</label>
                        <select name="role" id="s_role" class="form-select" required>
                            <option value="cashier">Cashier</option>
                            <option value="technician">Technician</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Branch (Cashier/Tech)</label>
                        <select name="branch_id" id="s_branch" class="form-select">
                            <option value="">All Branches (Admin)</option>
                            <?php foreach ($branches as $b): ?>
                                <option value="<?= (int) $b['id'] ?>"><?= Helpers::e($b['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Password <span class="text-muted fw-normal" id="s_pass_hint">(min 8 chars)</span></label>
                    <input type="password" name="password" id="s_password" class="form-control" placeholder="••••••••">
                </div>
                <div class="form-check mt-2">
                    <input type="checkbox" name="is_active" id="s_active" class="form-check-input" checked>
                    <label class="form-check-label small" for="s_active">Account Active</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Save Staff</button>
            </div>
        </form>
    </div>
</div>

<script>
function openStaffModal(s) {
    document.getElementById('staffModalTitle').textContent = s ? 'Edit Staff Account' : 'Add Staff Account';
    document.getElementById('s_id').value = s ? s.id : 0;
    document.getElementById('s_name').value = s ? s.full_name : '';
    document.getElementById('s_email').value = s ? s.email : '';
    document.getElementById('s_phone').value = s && s.contact_number ? s.contact_number : '';
    document.getElementById('s_role').value = s ? s.role : 'cashier';
    document.getElementById('s_branch').value = s && s.branch_id ? s.branch_id : '';
    document.getElementById('s_password').value = '';
    document.getElementById('s_password').required = !s;
    document.getElementById('s_pass_hint').textContent = s ? '(leave blank to keep current)' : '(required, min 8 chars)';
    document.getElementById('s_active').checked = s ? Number(s.is_active) === 1 : true;
    new bootstrap.Modal(document.getElementById('staffModal')).show();
}

<?php if ($adminGenReset): ?>
document.addEventListener('DOMContentLoaded', () => {
    Swal.fire({
        icon: 'info',
        title: 'One-Time Reset Link Ready',
        html: `<div class="small text-start">Email delivery is in log mode. Share this 30-minute link with <strong>${<?= json_encode($adminGenReset['name']) ?>}</strong>:<br><input type="text" class="form-control form-control-sm font-monospace mt-2" value="${<?= json_encode($adminGenReset['url']) ?>}" readonly onclick="this.select()"></div>`,
        confirmButtonColor: '#2563eb',
        confirmButtonText: 'Done',
    });
});
<?php endif; ?>
</script>
