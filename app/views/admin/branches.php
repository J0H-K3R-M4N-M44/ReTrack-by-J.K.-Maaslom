<?php
use App\Core\Csrf;
use App\Core\Helpers;
?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-building me-2 text-primary"></i>Branches <span class="badge rounded-pill bg-light text-secondary border ms-1"><?= count($branches) ?></span></span>
        <button class="btn btn-primary btn-sm fw-semibold" onclick="openBranchModal()">
            <i class="bi bi-plus-lg"></i>Add Branch
        </button>
    </div>
    <div class="rt-table-wrap">
        <table class="table table-hover align-middle" data-paginate="10">
            <thead>
                <tr>
                    <th style="width:10%;">Code</th>
                    <th style="width:18%;">Branch Name</th>
                    <th style="width:28%;" class="d-none d-md-table-cell">Address</th>
                    <th style="width:14%;" class="d-none d-lg-table-cell">Contact</th>
                    <th style="width:14%;" class="d-none d-xl-table-cell">Email</th>
                    <th style="width:8%;" class="text-center">Status</th>
                    <th style="width:8%;" class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($branches as $b): ?>
                    <tr>
                        <td class="font-monospace fw-bold"><?= Helpers::e($b['code']) ?></td>
                        <td class="fw-semibold text-truncate"><?= Helpers::e($b['name']) ?></td>
                        <td class="small text-truncate d-none d-md-table-cell"><?= Helpers::e($b['address']) ?></td>
                        <td class="small d-none d-lg-table-cell"><?= Helpers::e($b['contact_number']) ?></td>
                        <td class="small text-truncate d-none d-xl-table-cell"><?= Helpers::e($b['email']) ?></td>
                        <td class="text-center">
                            <span class="badge rounded-pill <?= (int) $b['is_active'] ? 'bg-success-subtle text-success' : 'bg-light text-secondary border' ?>">
                                <?= (int) $b['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <button class="btn-rt-open"
                                    onclick='openBranchModal(<?= json_encode($b, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                Edit
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Branch Modal -->
<div class="modal fade" id="branchModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="<?= Helpers::e(Helpers::url('/admin/branches/save')) ?>" class="modal-content">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" id="b_id" value="0">
            <div class="modal-header">
                <h5 class="modal-title" id="branchModalTitle">Add Branch</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Branch Name *</label>
                    <input type="text" name="name" id="b_name" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Branch Code *</label>
                    <input type="text" name="code" id="b_code" class="form-control text-uppercase" required placeholder="e.g. DVO-03">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Address *</label>
                    <input type="text" name="address" id="b_address" class="form-control" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Contact Number *</label>
                        <input type="text" name="contact_number" id="b_contact" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Email *</label>
                        <input type="email" name="email" id="b_email" class="form-control" required>
                    </div>
                </div>
                <div class="form-check mt-2">
                    <input type="checkbox" name="is_active" id="b_active" class="form-check-input" checked>
                    <label class="form-check-label small" for="b_active">Branch is Active</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Save Branch</button>
            </div>
        </form>
    </div>
</div>

<script>
function openBranchModal(b) {
    document.getElementById('branchModalTitle').textContent = b ? 'Edit Branch' : 'Add Branch';
    document.getElementById('b_id').value = b ? b.id : 0;
    document.getElementById('b_name').value = b ? b.name : '';
    document.getElementById('b_code').value = b ? b.code : '';
    document.getElementById('b_address').value = b ? b.address : '';
    document.getElementById('b_contact').value = b ? b.contact_number : '';
    document.getElementById('b_email').value = b ? b.email : '';
    document.getElementById('b_active').checked = b ? Number(b.is_active) === 1 : true;
    new bootstrap.Modal(document.getElementById('branchModal')).show();
}
</script>
