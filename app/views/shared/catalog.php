<?php
use App\Core\Csrf;
use App\Core\Helpers;

$tabDefs = [
    'types'  => ['label' => 'Device Types',    'icon' => 'bi-phone',       'count' => count($types)],
    'brands' => ['label' => 'Brands',          'icon' => 'bi-tag',         'count' => count($brands)],
    'models' => ['label' => 'Models',          'icon' => 'bi-cpu',         'count' => count($models)],
    'issues' => ['label' => 'Damages / Issues','icon' => 'bi-exclamation-triangle', 'count' => count($issues)],
];
?>
<!-- Compact Catalog Toolbar Card -->
<div class="card mb-3">
    <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <ul class="nav rt-tabs mb-0">
            <?php foreach ($tabDefs as $key => $meta): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $activeTab === $key ? 'active' : '' ?>"
                       href="<?= Helpers::e(Helpers::url('/catalog?tab=' . $key)) ?>">
                        <i class="bi <?= $meta['icon'] ?>"></i><?= $meta['label'] ?>
                        <span class="badge rounded-pill bg-light text-secondary border ms-1"><?= $meta['count'] ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <span class="small text-muted d-none d-lg-inline">Items added here immediately appear in Intake dropdowns.</span>
    </div>
</div>

<?php if ($activeTab === 'types'): ?>
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><i class="bi bi-plus-circle me-2 text-primary"></i>Add Device Type</div>
                <div class="card-body">
                    <form method="POST" action="<?= Helpers::e(Helpers::url('/catalog/type/save')) ?>">
                        <?= Csrf::field() ?>
                        <div class="mb-3">
                            <label class="form-label">Type Name *</label>
                            <input type="text" name="name" class="form-control form-control-sm" required placeholder="e.g. iOS, Android, MacBook, Smartwatch">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">Add Device Type</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card">
                <div class="rt-table-wrap">
                    <table class="table table-hover align-middle" data-paginate="8">
                        <thead>
                            <tr>
                                <th style="width:58%;">Device Type</th>
                                <th style="width:20%;" class="text-center">Status</th>
                                <th style="width:22%;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($types as $t): ?>
                                <tr>
                                    <td class="fw-medium"><?= Helpers::e($t['name']) ?></td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill <?= (int) $t['is_active'] ? 'bg-success-subtle text-success' : 'bg-light text-secondary border' ?>">
                                            <?= (int) $t['is_active'] ? 'Active' : 'Hidden' ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <form method="POST" action="<?= Helpers::e(Helpers::url('/catalog/toggle')) ?>" class="d-inline">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="table" value="device_types">
                                            <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                            <input type="hidden" name="tab" value="types">
                                            <button type="submit" class="btn-rt-open"><?= (int) $t['is_active'] ? 'Hide' : 'Enable' ?></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($activeTab === 'brands'): ?>
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><i class="bi bi-plus-circle me-2 text-primary"></i>Add Device Brand</div>
                <div class="card-body">
                    <form method="POST" action="<?= Helpers::e(Helpers::url('/catalog/brand/save')) ?>">
                        <?= Csrf::field() ?>
                        <div class="mb-2">
                            <label class="form-label">Device Type *</label>
                            <select name="device_type_id" class="form-select form-select-sm" required>
                                <option value="">Select type…</option>
                                <?php foreach ($types as $t): ?>
                                    <option value="<?= (int) $t['id'] ?>"><?= Helpers::e($t['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Brand Name *</label>
                            <input type="text" name="name" class="form-control form-control-sm" required placeholder="e.g. Apple, Samsung, Lenovo">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">Add Brand</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card">
                <div class="rt-table-wrap">
                    <table class="table table-hover align-middle" data-paginate="8">
                        <thead>
                            <tr>
                                <th style="width:32%;">Device Type</th>
                                <th style="width:34%;">Brand</th>
                                <th style="width:16%;" class="text-center">Status</th>
                                <th style="width:18%;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($brands as $b): ?>
                                <tr>
                                    <td class="small text-muted"><?= Helpers::e($b['type_name']) ?></td>
                                    <td class="fw-medium"><?= Helpers::e($b['name']) ?></td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill <?= (int) $b['is_active'] ? 'bg-success-subtle text-success' : 'bg-light text-secondary border' ?>">
                                            <?= (int) $b['is_active'] ? 'Active' : 'Hidden' ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <form method="POST" action="<?= Helpers::e(Helpers::url('/catalog/toggle')) ?>" class="d-inline">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="table" value="device_brands">
                                            <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                                            <input type="hidden" name="tab" value="brands">
                                            <button type="submit" class="btn-rt-open"><?= (int) $b['is_active'] ? 'Hide' : 'Enable' ?></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($activeTab === 'models'): ?>
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><i class="bi bi-plus-circle me-2 text-primary"></i>Add Device Model</div>
                <div class="card-body">
                    <form method="POST" action="<?= Helpers::e(Helpers::url('/catalog/model/save')) ?>">
                        <?= Csrf::field() ?>
                        <div class="mb-2">
                            <label class="form-label">Brand (Type) *</label>
                            <select name="brand_id" class="form-select form-select-sm" required>
                                <option value="">Select brand…</option>
                                <?php foreach ($brands as $b): ?>
                                    <option value="<?= (int) $b['id'] ?>"><?= Helpers::e($b['name'] . ' — ' . $b['type_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Model Name *</label>
                            <input type="text" name="name" class="form-control form-control-sm" required placeholder="e.g. iPhone 16 Pro, Galaxy S24 Ultra">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">Add Model</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card">
                <div class="rt-table-wrap">
                    <table class="table table-hover align-middle" data-paginate="8">
                        <thead>
                            <tr>
                                <th style="width:24%;" class="d-none d-md-table-cell">Type</th>
                                <th style="width:20%;">Brand</th>
                                <th style="width:30%;">Model</th>
                                <th style="width:12%;" class="text-center">Status</th>
                                <th style="width:14%;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($models as $m): ?>
                                <tr>
                                    <td class="small text-muted d-none d-md-table-cell text-truncate"><?= Helpers::e($m['type_name']) ?></td>
                                    <td class="small fw-medium"><?= Helpers::e($m['brand_name']) ?></td>
                                    <td class="fw-medium text-truncate"><?= Helpers::e($m['name']) ?></td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill <?= (int) $m['is_active'] ? 'bg-success-subtle text-success' : 'bg-light text-secondary border' ?>">
                                            <?= (int) $m['is_active'] ? 'Active' : 'Hidden' ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <form method="POST" action="<?= Helpers::e(Helpers::url('/catalog/toggle')) ?>" class="d-inline">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="table" value="device_models">
                                            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                            <input type="hidden" name="tab" value="models">
                                            <button type="submit" class="btn-rt-open"><?= (int) $m['is_active'] ? 'Hide' : 'Enable' ?></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><i class="bi bi-plus-circle me-2 text-primary"></i>Add Common Damage / Issue</div>
                <div class="card-body">
                    <form method="POST" action="<?= Helpers::e(Helpers::url('/catalog/issue/save')) ?>">
                        <?= Csrf::field() ?>
                        <div class="mb-2">
                            <label class="form-label">Applies To Device Type</label>
                            <select name="device_type_id" class="form-select form-select-sm">
                                <option value="">All Device Types (Universal)</option>
                                <?php foreach ($types as $t): ?>
                                    <option value="<?= (int) $t['id'] ?>"><?= Helpers::e($t['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Category</label>
                            <select name="category" class="form-select form-select-sm">
                                <option value="Display">Display</option>
                                <option value="Power">Power / Battery</option>
                                <option value="Motherboard">Motherboard / Liquid</option>
                                <option value="Thermal">Thermal / Fan</option>
                                <option value="Audio">Audio / Mic</option>
                                <option value="Camera">Camera</option>
                                <option value="Input">Keyboard / Input</option>
                                <option value="Chassis">Chassis / Hinge</option>
                                <option value="Software">Software / OS</option>
                                <option value="Hardware">Other Hardware</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Damage / Issue Title *</label>
                            <input type="text" name="title" class="form-control form-control-sm" required placeholder="e.g. Cracked OLED Screen, Swollen Battery">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">Add Issue</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card">
                <div class="rt-table-wrap">
                    <table class="table table-hover align-middle" data-paginate="8">
                        <thead>
                            <tr>
                                <th style="width:16%;">Category</th>
                                <th style="width:38%;">Damage / Issue</th>
                                <th style="width:20%;" class="d-none d-md-table-cell">Scope</th>
                                <th style="width:12%;" class="text-center">Status</th>
                                <th style="width:14%;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($issues as $i): ?>
                                <tr>
                                    <td><span class="badge bg-light text-secondary border"><?= Helpers::e($i['category']) ?></span></td>
                                    <td class="fw-medium"><?= Helpers::e($i['title']) ?></td>
                                    <td class="small text-muted d-none d-md-table-cell"><?= Helpers::e($i['type_name'] ?? 'All Types') ?></td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill <?= (int) $i['is_active'] ? 'bg-success-subtle text-success' : 'bg-light text-secondary border' ?>">
                                            <?= (int) $i['is_active'] ? 'Active' : 'Hidden' ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <form method="POST" action="<?= Helpers::e(Helpers::url('/catalog/toggle')) ?>" class="d-inline">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="table" value="common_issues">
                                            <input type="hidden" name="id" value="<?= (int) $i['id'] ?>">
                                            <input type="hidden" name="tab" value="issues">
                                            <button type="submit" class="btn-rt-open"><?= (int) $i['is_active'] ? 'Hide' : 'Enable' ?></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
