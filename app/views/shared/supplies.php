<?php
use App\Core\Csrf;
use App\Core\Helpers;

$role = $currentUser['role'];
$isTech = ($role === 'technician');
$isCashier = ($role === 'cashier');
$branchQuery = $selectedBranchId ? '&branch_id=' . (int) $selectedBranchId : '';
$defaultBranchId = $selectedBranchId ?: (int) ($currentUser['branch_id'] ?: ($branches[0]['id'] ?? 1));
?>

<!-- 4-Card KPI Strip (Flat, Elevated, Zero Gradients) -->
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <a href="<?= Helpers::e(Helpers::url('/supplies?tab=catalog' . $branchQuery)) ?>" class="text-decoration-none">
            <div class="card h-100">
                <div class="card-body py-3 px-3 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase" style="font-size:0.7rem;letter-spacing:0.04em;">Active Parts</div>
                        <div class="fs-4 fw-bold mt-1"><?= (int) $kpis['active_parts'] ?></div>
                    </div>
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:40px;height:40px;background:var(--rt-primary-soft);color:var(--rt-primary);">
                        <i class="bi bi-box2-seam fs-5"></i>
                    </span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="<?= Helpers::e(Helpers::url('/supplies?tab=catalog&stock_state=low' . $branchQuery)) ?>" class="text-decoration-none">
            <div class="card h-100">
                <div class="card-body py-3 px-3 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase" style="font-size:0.7rem;letter-spacing:0.04em;">Low / Out of Stock</div>
                        <div class="fs-4 fw-bold mt-1 <?= $kpis['low_stock_count'] > 0 ? 'text-danger' : '' ?>"><?= (int) $kpis['low_stock_count'] ?></div>
                    </div>
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:40px;height:40px;background:rgba(220,38,38,0.1);color:#dc2626;">
                        <i class="bi bi-exclamation-triangle fs-5"></i>
                    </span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="<?= Helpers::e(Helpers::url('/supplies?tab=requests' . $branchQuery)) ?>" class="text-decoration-none">
            <div class="card h-100">
                <div class="card-body py-3 px-3 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase" style="font-size:0.7rem;letter-spacing:0.04em;">Part Requests</div>
                        <div class="fs-4 fw-bold mt-1">
                            <?= (int) $kpis['open_requests'] ?>
                            <?php if ($kpis['pending_requests'] > 0): ?>
                                <span class="badge bg-warning text-dark ms-1" style="font-size:0.68rem;vertical-align:middle;"><?= (int) $kpis['pending_requests'] ?> pending</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:40px;height:40px;background:rgba(217,119,6,0.12);color:#d97706;">
                        <i class="bi bi-cart-plus fs-5"></i>
                    </span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body py-3 px-3 d-flex justify-content-between align-items-center">
                <div>
                    <?php if ($isAdmin): ?>
                        <div class="text-muted small fw-semibold text-uppercase" style="font-size:0.7rem;letter-spacing:0.04em;">Stock Value (Cost)</div>
                        <div class="fs-5 fw-bold mt-1"><?= Helpers::e(Helpers::formatPeso($kpis['total_cost_value'])) ?></div>
                    <?php else: ?>
                        <div class="text-muted small fw-semibold text-uppercase" style="font-size:0.7rem;letter-spacing:0.04em;">Available Units</div>
                        <div class="fs-4 fw-bold mt-1"><?= (int) $kpis['total_available_units'] ?></div>
                    <?php endif; ?>
                </div>
                <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:40px;height:40px;background:rgba(22,163,74,0.12);color:#16a34a;">
                    <i class="bi <?= $isAdmin ? 'bi-cash-stack' : 'bi-check2-all' ?> fs-5"></i>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Role-Adaptive Tab Navigation + Branch Filter + Primary Action -->
<div class="card mb-3">
    <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <ul class="nav nav-pills gap-1">
            <li class="nav-item">
                <a class="nav-link py-1 px-3 <?= $tab === 'catalog' ? 'active' : '' ?>" href="<?= Helpers::e(Helpers::url('/supplies?tab=catalog' . $branchQuery)) ?>">
                    <i class="bi bi-boxes me-1"></i><?= $isCashier ? 'Price Lookup' : 'Stock Catalog' ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link py-1 px-3 <?= $tab === 'requests' ? 'active' : '' ?>" href="<?= Helpers::e(Helpers::url('/supplies?tab=requests' . $branchQuery)) ?>">
                    <i class="bi bi-cart-check me-1"></i>Part Requests
                    <?php if ($kpis['pending_requests'] > 0): ?>
                        <span class="badge bg-warning text-dark ms-1"><?= (int) $kpis['pending_requests'] ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php if ($isAdmin): ?>
                <li class="nav-item">
                    <a class="nav-link py-1 px-3 <?= $tab === 'invoices' ? 'active' : '' ?>" href="<?= Helpers::e(Helpers::url('/supplies?tab=invoices' . $branchQuery)) ?>">
                        <i class="bi bi-receipt-cutoff me-1"></i>Supplier Invoices
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link py-1 px-3 <?= $tab === 'ledger' ? 'active' : '' ?>" href="<?= Helpers::e(Helpers::url('/supplies?tab=ledger' . $branchQuery)) ?>">
                        <i class="bi bi-journal-text me-1"></i>Stock Ledger
                    </a>
                </li>
            <?php endif; ?>
        </ul>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <?php if ($isAdmin): ?>
                <form method="GET" action="<?= Helpers::e(Helpers::url('/supplies')) ?>" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="tab" value="<?= Helpers::e($tab) ?>">
                    <select name="branch_id" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()" aria-label="Filter by branch">
                        <option value="">All Branches</option>
                        <?php foreach ($branches as $b): ?>
                            <option value="<?= (int) $b['id'] ?>" <?= (int) $selectedBranchId === (int) $b['id'] ? 'selected' : '' ?>>
                                <?= Helpers::e($b['code'] . ' — ' . $b['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#receiveInvoiceModal">
                    <i class="bi bi-box-arrow-in-down me-1"></i>Receive / Invoice Stock
                </button>
                <button type="button" class="btn btn-sm btn-primary" onclick="openSupplyModal()">
                    <i class="bi bi-plus-lg me-1"></i>Add Part
                </button>
            <?php elseif ($isTech): ?>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#partRequestModal">
                    <i class="bi bi-cart-plus me-1"></i>Request Missing Part
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ===================================================================== -->
<!-- TAB 1: STOCK CATALOG / CASHIER PRICE LOOKUP                           -->
<!-- ===================================================================== -->
<?php if ($tab === 'catalog'): ?>
    <div class="card">
        <div class="card-header bg-white py-2 px-3">
            <form method="GET" action="<?= Helpers::e(Helpers::url('/supplies')) ?>" class="row g-2 align-items-center">
                <input type="hidden" name="tab" value="catalog">
                <?php if ($selectedBranchId): ?>
                    <input type="hidden" name="branch_id" value="<?= (int) $selectedBranchId ?>">
                <?php endif; ?>
                <div class="col-sm-5 col-md-4">
                    <input type="text" name="q" value="<?= Helpers::e($filters['q']) ?>" class="form-control form-control-sm" placeholder="Search SKU, part name, or compatible device…">
                </div>
                <div class="col-6 col-sm-3 col-md-3">
                    <select name="category" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= Helpers::e($cat) ?>" <?= $filters['category'] === $cat ? 'selected' : '' ?>><?= Helpers::e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-sm-2 col-md-2">
                    <select name="stock_state" class="form-select form-select-sm">
                        <option value="">All Stock</option>
                        <option value="in" <?= $filters['stock_state'] === 'in' ? 'selected' : '' ?>>In Stock</option>
                        <option value="low" <?= $filters['stock_state'] === 'low' ? 'selected' : '' ?>>Low Stock</option>
                        <option value="out" <?= $filters['stock_state'] === 'out' ? 'selected' : '' ?>>Out of Stock</option>
                    </select>
                </div>
                <div class="col-12 col-sm-2 col-md-3 d-flex gap-2 justify-content-sm-end">
                    <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                    <?php if ($filters['q'] !== '' || $filters['category'] !== '' || $filters['stock_state'] !== ''): ?>
                        <a href="<?= Helpers::e(Helpers::url('/supplies?tab=catalog' . $branchQuery)) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        <div class="rt-table-wrap">
            <table class="table table-hover align-middle mb-0" data-paginate="10">
                <thead class="table-light">
                    <tr>
                        <th style="width:14%;">SKU</th>
                        <th style="width:<?= $isAdmin ? '25%' : '34%' ?>;">Part & Compatibility</th>
                        <th class="d-none d-lg-table-cell" style="width:12%;">Category</th>
                        <?php if ($isAdmin && !$selectedBranchId): ?>
                            <th class="d-none d-xl-table-cell" style="width:9%;">Branch</th>
                        <?php endif; ?>
                        <?php if ($isAdmin): ?>
                            <th class="text-end d-none d-md-table-cell" style="width:11%;">Cost</th>
                        <?php endif; ?>
                        <th class="text-end" style="width:13%;">Selling Price</th>
                        <th class="text-center" style="width:13%;">Availability</th>
                        <?php if ($isAdmin || $isTech): ?>
                            <th class="text-end" style="width:13%;">Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($supplies)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No supplies match your filter criteria.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($supplies as $s): ?>
                            <?php
                            $avail = (int) $s['available_qty'];
                            $stock = (int) $s['stock_qty'];
                            $res = (int) $s['reserved_qty'];
                            $reorder = (int) $s['reorder_level'];
                            $badgeClass = $avail <= 0 ? 'bg-danger' : ($avail <= $reorder ? 'bg-warning text-dark' : 'bg-success');
                            $badgeText = $avail <= 0 ? 'Out of Stock' : ($avail <= $reorder ? "Low ({$avail})" : "{$avail} Avail");
                            ?>
                            <tr class="<?= empty($s['is_active']) ? 'opacity-50' : '' ?>">
                                <td>
                                    <span class="font-monospace small fw-semibold"><?= Helpers::e($s['sku']) ?></span>
                                    <?php if (empty($s['is_active'])): ?>
                                        <span class="badge bg-secondary ms-1">Off</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold text-truncate" title="<?= Helpers::e($s['name']) ?>"><?= Helpers::e($s['name']) ?></div>
                                    <?php if (!empty($s['compatible_device'])): ?>
                                        <div class="small text-muted text-truncate"><?= Helpers::e($s['compatible_device']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="d-none d-lg-table-cell"><span class="badge bg-light text-dark border"><?= Helpers::e($s['category']) ?></span></td>
                                <?php if ($isAdmin && !$selectedBranchId): ?>
                                    <td class="d-none d-xl-table-cell"><span class="badge bg-light text-dark border"><?= Helpers::e($s['branch_code']) ?></span></td>
                                <?php endif; ?>
                                <?php if ($isAdmin): ?>
                                    <td class="text-end d-none d-md-table-cell text-muted small"><?= Helpers::e(Helpers::formatPeso($s['cost_price'])) ?></td>
                                <?php endif; ?>
                                <td class="text-end fw-semibold"><?= Helpers::e(Helpers::formatPeso($s['selling_price'])) ?></td>
                                <td class="text-center">
                                    <span class="badge <?= $badgeClass ?>" title="On Hand: <?= $stock ?> · Reserved: <?= $res ?> · Reorder at: <?= $reorder ?>">
                                        <?= Helpers::e($badgeText) ?>
                                    </span>
                                    <?php if ($res > 0): ?>
                                        <div class="text-muted" style="font-size:0.7rem;"><?= $res ?> reserved</div>
                                    <?php endif; ?>
                                </td>
                                <?php if ($isAdmin): ?>
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2"
                                                title="Edit supply"
                                                onclick='openSupplyModal(<?= json_encode($s, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2"
                                                title="Adjust stock"
                                                onclick='openAdjustModal(<?= (int) $s['id'] ?>, <?= json_encode($s['sku'] . ' — ' . $s['name']) ?>, <?= $stock ?>, <?= $res ?>)'>
                                            <i class="bi bi-sliders"></i>
                                        </button>
                                    </td>
                                <?php elseif ($isTech): ?>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2"
                                                onclick='openRestockRequest(<?= (int) $s['id'] ?>, <?= json_encode($s['name']) ?>, <?= json_encode($s['category']) ?>, <?= json_encode($s['compatible_device']) ?>)'>
                                            <i class="bi bi-cart-plus me-1"></i>Order
                                        </button>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- ===================================================================== -->
<!-- TAB 2: TECHNICIAN PART ORDER REQUESTS                                 -->
<!-- ===================================================================== -->
<?php if ($tab === 'requests'): ?>
    <div class="card">
        <div class="card-header bg-white py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex flex-wrap gap-1">
                <?php foreach (['' => 'All', 'Pending' => 'Pending', 'Approved' => 'Approved', 'Ordered' => 'Ordered', 'Received' => 'Received', 'Rejected' => 'Rejected'] as $stVal => $stLbl): ?>
                    <a href="<?= Helpers::e(Helpers::url('/supplies?tab=requests' . ($stVal !== '' ? '&req_status=' . urlencode($stVal) : '') . $branchQuery)) ?>"
                       class="btn btn-sm <?= $reqStatus === $stVal ? 'btn-dark' : 'btn-outline-secondary' ?>">
                        <?= Helpers::e($stLbl) ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if ($isTech || $isAdmin): ?>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#partRequestModal">
                    <i class="bi bi-plus-lg me-1"></i>New Part Request
                </button>
            <?php endif; ?>
        </div>
        <div class="rt-table-wrap">
            <table class="table table-hover align-middle mb-0" data-paginate="10">
                <thead class="table-light">
                    <tr>
                        <th style="width:26%;">Requested Part</th>
                        <th class="d-none d-md-table-cell" style="width:12%;">Ticket / Branch</th>
                        <th class="text-center" style="width:8%;">Qty</th>
                        <th class="d-none d-lg-table-cell" style="width:14%;">Requested By</th>
                        <th class="text-center" style="width:14%;">Status</th>
                        <th class="text-end" style="width:26%;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No part requests found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($requests as $r): ?>
                            <?php
                            $stBadge = match ($r['status']) {
                                'Pending'   => 'bg-warning text-dark',
                                'Approved'  => 'bg-primary',
                                'Ordered'   => 'bg-info text-dark',
                                'Received'  => 'bg-success',
                                'Rejected'  => 'bg-danger',
                                default     => 'bg-secondary',
                            };
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold">
                                        <?= Helpers::e($r['part_name']) ?>
                                        <?php if ($r['urgency'] === 'Urgent'): ?>
                                            <span class="badge bg-danger ms-1" style="font-size:0.65rem;">Urgent</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="small text-muted">
                                        <?= Helpers::e($r['category']) ?>
                                        <?php if (!empty($r['compatible_device'])): ?> · <?= Helpers::e($r['compatible_device']) ?><?php endif; ?>
                                        <?php if (!empty($r['po_reference'])): ?> · PO: <span class="font-monospace"><?= Helpers::e($r['po_reference']) ?></span><?php endif; ?>
                                    </div>
                                    <?php if (!empty($r['admin_remarks'])): ?>
                                        <div class="small text-muted fst-italic">Admin: <?= Helpers::e($r['admin_remarks']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="d-none d-md-table-cell small">
                                    <?php if (!empty($r['ticket_code'])): ?>
                                        <span class="font-monospace fw-semibold text-primary"><?= Helpers::e($r['ticket_code']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">Branch Stock</span>
                                    <?php endif; ?>
                                    <div class="text-muted"><?= Helpers::e($r['branch_code']) ?></div>
                                </td>
                                <td class="text-center fw-bold"><?= (int) $r['qty'] ?></td>
                                <td class="d-none d-lg-table-cell small">
                                    <div><?= Helpers::e($r['requester_name']) ?></div>
                                    <div class="text-muted"><?= Helpers::e(Helpers::formatDateTime($r['created_at'])) ?></div>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= $stBadge ?>"><?= Helpers::e($r['status']) ?></span>
                                    <?php if (!empty($r['fulfilled_invoice_number'])): ?>
                                        <div class="small font-monospace text-muted mt-1"><?= Helpers::e($r['fulfilled_invoice_number']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <?php if ($isAdmin): ?>
                                        <?php if ($r['status'] === 'Pending'): ?>
                                            <form method="POST" action="<?= Helpers::e(Helpers::url('/supplies/requests/' . $r['id'] . '/transition')) ?>" class="d-inline">
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="target_status" value="Approved">
                                                <button type="submit" class="btn btn-sm btn-success py-0 px-2">Approve</button>
                                            </form>
                                            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2"
                                                    onclick="rejectRequestPrompt(<?= (int) $r['id'] ?>, <?= json_encode($r['part_name']) ?>)">
                                                Reject
                                            </button>
                                        <?php elseif ($r['status'] === 'Approved'): ?>
                                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2"
                                                    onclick="markOrderedPrompt(<?= (int) $r['id'] ?>, <?= json_encode($r['part_name']) ?>)">
                                                Mark Ordered
                                            </button>
                                            <button type="button" class="btn btn-sm btn-primary py-0 px-2"
                                                    onclick='openReceiveForRequest(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                Receive &amp; Invoice
                                            </button>
                                        <?php elseif ($r['status'] === 'Ordered'): ?>
                                            <button type="button" class="btn btn-sm btn-primary py-0 px-2"
                                                    onclick='openReceiveForRequest(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                Receive &amp; Invoice
                                            </button>
                                        <?php elseif ($r['status'] === 'Received' && !empty($r['fulfilled_invoice_id'])): ?>
                                            <a href="<?= Helpers::e(Helpers::url('/supplies/invoices/' . $r['fulfilled_invoice_id'] . '/print')) ?>" class="btn btn-sm btn-outline-secondary py-0 px-2">
                                                <i class="bi bi-printer"></i> Invoice
                                            </a>
                                        <?php endif; ?>
                                    <?php elseif ($isTech && $r['status'] === 'Pending' && (int) $r['requested_by'] === (int) $currentUser['id']): ?>
                                        <form method="POST" action="<?= Helpers::e(Helpers::url('/supplies/requests/' . $r['id'] . '/transition')) ?>" class="d-inline" data-confirm-title="Cancel Part Request?" data-confirm-text="This pending part request will be cancelled." data-confirm-btn="Yes, cancel request">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="target_status" value="Cancelled">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2">Cancel</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- ===================================================================== -->
<!-- TAB 3: ADMIN SUPPLIER STOCK-IN INVOICES                               -->
<!-- ===================================================================== -->
<?php if ($tab === 'invoices' && $isAdmin): ?>
    <div class="card">
        <div class="card-header bg-white py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-semibold small">Supplier Stock-In Invoices</span>
            <div class="d-flex gap-2">
                <a href="<?= Helpers::e(Helpers::url('/supplies/invoices/csv' . ($selectedBranchId ? '?branch_id=' . (int) $selectedBranchId : ''))) ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-download me-1"></i>Export CSV
                </a>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#receiveInvoiceModal">
                    <i class="bi bi-plus-lg me-1"></i>Record Stock-In Invoice
                </button>
            </div>
        </div>
        <div class="rt-table-wrap">
            <table class="table table-hover align-middle mb-0" data-paginate="10">
                <thead class="table-light">
                    <tr>
                        <th style="width:17%;">Invoice #</th>
                        <th style="width:22%;">Supplier</th>
                        <th class="d-none d-md-table-cell" style="width:12%;">Branch</th>
                        <th class="d-none d-lg-table-cell" style="width:13%;">Date</th>
                        <th class="text-center" style="width:10%;">Units</th>
                        <th class="text-end" style="width:14%;">Total Cost</th>
                        <th class="text-end" style="width:12%;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($invoices)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No supplier stock-in invoices recorded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($invoices as $inv): ?>
                            <tr>
                                <td>
                                    <span class="font-monospace fw-semibold text-primary"><?= Helpers::e($inv['invoice_number']) ?></span>
                                    <?php if (!empty($inv['supplier_reference'])): ?>
                                        <div class="small text-muted">Ref: <?= Helpers::e($inv['supplier_reference']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= Helpers::e($inv['supplier_name']) ?></div>
                                    <div class="small text-muted">By <?= Helpers::e($inv['received_by_name']) ?></div>
                                </td>
                                <td class="d-none d-md-table-cell"><span class="badge bg-light text-dark border"><?= Helpers::e($inv['branch_code']) ?></span></td>
                                <td class="d-none d-lg-table-cell small text-muted"><?= Helpers::e($inv['invoice_date']) ?></td>
                                <td class="text-center fw-semibold"><?= (int) $inv['total_units'] ?> <span class="text-muted small">(<?= (int) $inv['item_count'] ?>)</span></td>
                                <td class="text-end fw-bold"><?= Helpers::e(Helpers::formatPeso($inv['total_cost'])) ?></td>
                                <td class="text-end">
                                    <a href="<?= Helpers::e(Helpers::url('/supplies/invoices/' . $inv['id'] . '/print')) ?>" class="btn btn-sm btn-outline-secondary py-0 px-2">
                                        <i class="bi bi-printer me-1"></i>Print
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- ===================================================================== -->
<!-- TAB 4: ADMIN STOCK MOVEMENT LEDGER                                    -->
<!-- ===================================================================== -->
<?php if ($tab === 'ledger' && $isAdmin): ?>
    <div class="card">
        <div class="card-header bg-white py-2 px-3 fw-semibold small">Immutable Stock Movement Ledger (Latest 120 Events)</div>
        <div class="rt-table-wrap">
            <table class="table table-sm table-hover align-middle mb-0" data-paginate="12">
                <thead class="table-light">
                    <tr>
                        <th style="width:15%;">Timestamp</th>
                        <th style="width:22%;">Part</th>
                        <th class="text-center" style="width:14%;">Type</th>
                        <th class="text-end" style="width:10%;">Change</th>
                        <th class="text-center d-none d-md-table-cell" style="width:12%;">Stock</th>
                        <th style="width:27%;">Remarks / Actor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($movements)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No stock movements logged yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($movements as $m): ?>
                            <?php
                            $mBadge = match ($m['movement_type']) {
                                'IN_PURCHASE', 'ADJUST_IN', 'RELEASE_RESERVATION' => 'bg-success',
                                'OUT_REPAIR', 'ADJUST_OUT'                        => 'bg-danger',
                                'RESERVE'                                         => 'bg-warning text-dark',
                                default                                           => 'bg-secondary',
                            };
                            $chg = (int) $m['qty_change'];
                            ?>
                            <tr>
                                <td class="small text-muted"><?= Helpers::e(Helpers::formatDateTime($m['created_at'])) ?></td>
                                <td>
                                    <span class="font-monospace small"><?= Helpers::e($m['sku']) ?></span>
                                    <div class="small fw-semibold text-truncate"><?= Helpers::e($m['supply_name']) ?></div>
                                </td>
                                <td class="text-center"><span class="badge <?= $mBadge ?>"><?= Helpers::e($m['movement_type']) ?></span></td>
                                <td class="text-end fw-bold <?= $chg > 0 ? 'text-success' : 'text-danger' ?>"><?= $chg > 0 ? '+' . $chg : $chg ?></td>
                                <td class="text-center d-none d-md-table-cell small font-monospace"><?= (int) $m['stock_before'] ?> → <?= (int) $m['stock_after'] ?></td>
                                <td class="small">
                                    <div><?= Helpers::e($m['remarks'] ?? '—') ?></div>
                                    <div class="text-muted"><?= Helpers::e($m['branch_code']) ?> · <?= Helpers::e($m['actor_name'] ?? 'System') ?></div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- ===================================================================== -->
<!-- MODAL: TECHNICIAN / ADMIN PART ORDER REQUEST                          -->
<!-- ===================================================================== -->
<?php if ($isTech || $isAdmin): ?>
<div class="modal fade" id="partRequestModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="<?= Helpers::e(Helpers::url('/supplies/requests/create')) ?>" class="modal-content">
            <?= Csrf::field() ?>
            <input type="hidden" name="supply_id" id="reqSupplyId" value="">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-cart-plus me-2 text-primary"></i>Request Part Order</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <?php if ($isAdmin): ?>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Branch *</label>
                        <select name="branch_id" class="form-select form-select-sm" required>
                            <?php foreach ($branches as $b): ?>
                                <option value="<?= (int) $b['id'] ?>" <?= $defaultBranchId === (int) $b['id'] ? 'selected' : '' ?>>
                                    <?= Helpers::e($b['code'] . ' — ' . $b['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Part Name / Description *</label>
                    <input type="text" name="part_name" id="reqPartName" class="form-control form-control-sm" required placeholder="e.g. MacBook Pro 14 M3 Liquid Retina Screen">
                </div>
                <div class="col-sm-6">
                    <label class="form-label small fw-semibold">Category</label>
                    <select name="category" id="reqCategory" class="form-select form-select-sm">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= Helpers::e($cat) ?>"><?= Helpers::e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="form-label small fw-semibold">Compatible Device</label>
                    <input type="text" name="compatible_device" id="reqCompat" class="form-control form-control-sm" placeholder="e.g. Apple MacBook Pro 14 M3">
                </div>
                <div class="col-sm-4">
                    <label class="form-label small fw-semibold">Quantity *</label>
                    <input type="number" name="qty" min="1" value="1" class="form-control form-control-sm" required>
                </div>
                <div class="col-sm-4">
                    <label class="form-label small fw-semibold">Est. Unit Cost (₱)</label>
                    <input type="number" name="estimated_unit_cost" step="0.01" min="0" value="0.00" class="form-control form-control-sm">
                </div>
                <div class="col-sm-4">
                    <label class="form-label small fw-semibold">Urgency</label>
                    <select name="urgency" class="form-select form-select-sm">
                        <option value="Normal">Normal</option>
                        <option value="Urgent">Urgent</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Suggested Supplier / Source (Optional)</label>
                    <input type="text" name="supplier_hint" class="form-control form-control-sm" placeholder="e.g. MacSource PH or Lazada/Shopee link">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Notes</label>
                    <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Why is this part needed?"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary fw-semibold">Submit Request to Admin</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($isAdmin): ?>
<!-- ===================================================================== -->
<!-- MODAL: ADMIN ADD / EDIT SUPPLY ITEM                                   -->
<!-- ===================================================================== -->
<div class="modal fade" id="supplyFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="<?= Helpers::e(Helpers::url('/supplies/save')) ?>" class="modal-content">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" id="supId" value="0">
            <input type="hidden" name="return_branch" value="<?= (int) $selectedBranchId ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="supModalTitle">Add Supply Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-sm-6">
                    <label class="form-label small fw-semibold">Branch *</label>
                    <select name="branch_id" id="supBranch" class="form-select form-select-sm" required>
                        <?php foreach ($branches as $b): ?>
                            <option value="<?= (int) $b['id'] ?>" <?= $defaultBranchId === (int) $b['id'] ? 'selected' : '' ?>>
                                <?= Helpers::e($b['code'] . ' — ' . $b['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="form-label small fw-semibold">SKU *</label>
                    <input type="text" name="sku" id="supSku" class="form-control form-control-sm text-uppercase font-monospace" required placeholder="e.g. SCR-IP15-OLED">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Part Name *</label>
                    <input type="text" name="name" id="supName" class="form-control form-control-sm" required placeholder="e.g. iPhone 15 OLED Screen Assembly">
                </div>
                <div class="col-sm-6">
                    <label class="form-label small fw-semibold">Category</label>
                    <select name="category" id="supCategory" class="form-select form-select-sm">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= Helpers::e($cat) ?>"><?= Helpers::e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="form-label small fw-semibold">Compatible Device</label>
                    <input type="text" name="compatible_device" id="supCompat" class="form-control form-control-sm" placeholder="e.g. Apple iPhone 15">
                </div>
                <div class="col-sm-4">
                    <label class="form-label small fw-semibold">Cost Price (₱) *</label>
                    <input type="number" step="0.01" min="0" name="cost_price" id="supCost" class="form-control form-control-sm" value="0.00" required>
                </div>
                <div class="col-sm-4">
                    <label class="form-label small fw-semibold">Selling Price (₱) *</label>
                    <input type="number" step="0.01" min="0" name="selling_price" id="supSell" class="form-control form-control-sm" value="0.00" required>
                </div>
                <div class="col-sm-4">
                    <label class="form-label small fw-semibold">Reorder Level</label>
                    <input type="number" min="0" name="reorder_level" id="supReorder" class="form-control form-control-sm" value="3">
                </div>
                <div class="col-sm-6" id="supInitQtyWrap">
                    <label class="form-label small fw-semibold">Initial Stock Qty</label>
                    <input type="number" min="0" name="stock_qty" id="supInitQty" class="form-control form-control-sm" value="0">
                </div>
                <div class="col-sm-6">
                    <label class="form-label small fw-semibold">Default Supplier</label>
                    <input type="text" name="supplier_name" id="supSupplier" class="form-control form-control-sm" placeholder="e.g. MetroParts PH">
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" id="supActive" value="1" checked>
                        <label class="form-check-label small" for="supActive">Active in branch stock catalog</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary fw-semibold">Save Part</button>
            </div>
        </form>
    </div>
</div>

<!-- ===================================================================== -->
<!-- MODAL: ADMIN RECEIVE STOCK & RECORD SUPPLIER INVOICE                  -->
<!-- ===================================================================== -->
<div class="modal fade" id="receiveInvoiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="<?= Helpers::e(Helpers::url('/supplies/invoices/receive')) ?>" class="modal-content" id="receiveInvoiceForm">
            <?= Csrf::field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-box-arrow-in-down me-2 text-primary"></i>Receive Stock &amp; Record Supplier Invoice</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-sm-4">
                        <label class="form-label small fw-semibold">Receiving Branch *</label>
                        <select name="branch_id" id="invBranchId" class="form-select form-select-sm" required>
                            <?php foreach ($branches as $b): ?>
                                <option value="<?= (int) $b['id'] ?>" <?= $defaultBranchId === (int) $b['id'] ? 'selected' : '' ?>>
                                    <?= Helpers::e($b['code'] . ' — ' . $b['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-semibold">Supplier Name *</label>
                        <input type="text" name="supplier_name" id="invSupplier" class="form-control form-control-sm" required placeholder="e.g. MetroParts PH">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-semibold">Supplier Invoice / DR Ref</label>
                        <input type="text" name="supplier_reference" id="invRef" class="form-control form-control-sm" placeholder="e.g. SI-88412">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-semibold">Invoice Date</label>
                        <input type="date" name="invoice_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-sm-8">
                        <label class="form-label small fw-semibold">Notes (Optional)</label>
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Delivery notes or warranty terms">
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-semibold">Received Part Line Items</span>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="addInvLineBtn"><i class="bi bi-plus-lg me-1"></i>Add Row</button>
                </div>

                <div id="invLinesHost" class="d-flex flex-column gap-2"></div>

                <div class="d-flex justify-content-end align-items-center mt-3 pt-2 border-top">
                    <span class="small text-muted me-2">Invoice Total Cost:</span>
                    <strong class="fs-5 text-primary" id="invTotalDisplay">₱0.00</strong>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary fw-semibold">Confirm Stock-In &amp; Save Invoice</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
const RT_SUPPLIES_CSRF = <?= json_encode(Csrf::token()) ?>;
const RT_SUPPLIES_BASE = <?= json_encode(Helpers::url('/supplies')) ?>;
const RT_ALL_SUPPLIES = <?= json_encode($allBranchSupplies ?? []) ?>;
const RT_FULFILLABLE_REQS = <?= json_encode($fulfillableRequests ?? []) ?>;
const RT_CATEGORIES = <?= json_encode($categories) ?>;

function openRestockRequest(supplyId, name, category, compat) {
    document.getElementById('reqSupplyId').value = supplyId || '';
    document.getElementById('reqPartName').value = name || '';
    document.getElementById('reqCategory').value = category || 'Other';
    document.getElementById('reqCompat').value = compat || '';
    new bootstrap.Modal(document.getElementById('partRequestModal')).show();
}

function submitHiddenPost(url, fields) {
    const f = document.createElement('form');
    f.method = 'POST';
    f.action = url;
    const all = { _csrf: RT_SUPPLIES_CSRF, ...fields };
    Object.entries(all).forEach(([k, v]) => {
        const inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = k;
        inp.value = v ?? '';
        f.appendChild(inp);
    });
    document.body.appendChild(f);
    f.submit();
}

<?php if ($isAdmin): ?>
function openSupplyModal(item = null) {
    document.getElementById('supModalTitle').textContent = item ? 'Edit Supply Item' : 'Add Supply Item';
    document.getElementById('supId').value = item ? item.id : 0;
    document.getElementById('supBranch').value = item ? item.branch_id : <?= (int) $defaultBranchId ?>;
    document.getElementById('supBranch').disabled = Boolean(item);
    document.getElementById('supSku').value = item ? item.sku : '';
    document.getElementById('supName').value = item ? item.name : '';
    document.getElementById('supCategory').value = item ? item.category : 'Other';
    document.getElementById('supCompat').value = item ? (item.compatible_device || '') : '';
    document.getElementById('supCost').value = item ? Number(item.cost_price).toFixed(2) : '0.00';
    document.getElementById('supSell').value = item ? Number(item.selling_price).toFixed(2) : '0.00';
    document.getElementById('supReorder').value = item ? item.reorder_level : 3;
    document.getElementById('supSupplier').value = item ? (item.supplier_name || '') : '';
    document.getElementById('supActive').checked = item ? Boolean(Number(item.is_active)) : true;
    document.getElementById('supInitQtyWrap').style.display = item ? 'none' : '';
    if (!item) document.getElementById('supInitQty').value = 0;
    new bootstrap.Modal(document.getElementById('supplyFormModal')).show();
}

async function openAdjustModal(supplyId, label, currentStock, reserved) {
    const val = await RTAlerts.promptStockAdjust({ label, currentStock, reserved });
    if (val) {
        submitHiddenPost(`${RT_SUPPLIES_BASE}/${supplyId}/adjust`, val);
    }
}

async function rejectRequestPrompt(reqId, partName) {
    const remarks = await RTAlerts.promptText({
        title: 'Reject Part Request?',
        text: partName,
        placeholder: 'Reason for rejection (shown to technician)',
        confirmText: 'Reject Request',
        required: true,
        destructive: true,
        icon: 'warning',
    });
    if (remarks !== null) {
        submitHiddenPost(`${RT_SUPPLIES_BASE}/requests/${reqId}/transition`, { target_status: 'Rejected', remarks });
    }
}

async function markOrderedPrompt(reqId, partName) {
    const po = await RTAlerts.promptText({
        title: 'Mark Part as Ordered',
        text: partName,
        placeholder: 'Purchase Order / Tracking Ref (optional)',
        confirmText: 'Mark Ordered',
        required: false,
        destructive: false,
        icon: 'info',
    });
    if (po !== null) {
        submitHiddenPost(`${RT_SUPPLIES_BASE}/requests/${reqId}/transition`, { target_status: 'Ordered', po_reference: po });
    }
}

function addInvoiceLine(preset = null) {
    const escHtml = (v) => {
        const d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    };
    const host = document.getElementById('invLinesHost');
    const branchId = parseInt(document.getElementById('invBranchId').value, 10);
    const branchSupplies = RT_ALL_SUPPLIES.filter(s => Number(s.branch_id) === branchId);
    const branchReqs = RT_FULFILLABLE_REQS.filter(r => Number(r.branch_id) === branchId);

    const row = document.createElement('div');
    row.className = 'p-2 rounded-3 border bg-light inv-line-row';
    row.innerHTML = `
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1">Existing Stock or New Part</label>
                <select name="line_supply_id[]" class="form-select form-select-sm inv-sup-sel">
                    <option value="">+ New Part (Auto-create in branch)</option>
                    ${branchSupplies.map(s => `<option value="${Number(s.id)}" data-cost="${Number(s.cost_price)}" data-sell="${Number(s.selling_price)}" ${preset && Number(preset.supply_id) === Number(s.id) ? 'selected' : ''}>${escHtml(s.sku)} — ${escHtml(s.name)}</option>`).join('')}
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Fulfill Approved Request</label>
                <select name="line_request_id[]" class="form-select form-select-sm inv-req-sel">
                    <option value="">None (Regular Restock)</option>
                    ${branchReqs.map(r => `<option value="${Number(r.id)}" ${preset && Number(preset.id) === Number(r.id) ? 'selected' : ''}>#${Number(r.id)} ${escHtml(r.part_name)} (×${Number(r.qty)})</option>`).join('')}
                </select>
            </div>
            <div class="col-4 col-md-1">
                <label class="form-label small mb-1">Qty</label>
                <input type="number" name="line_qty[]" min="1" value="${preset ? Number(preset.qty) : 1}" class="form-control form-control-sm inv-qty" required>
            </div>
            <div class="col-4 col-md-2">
                <label class="form-label small mb-1">Unit Cost (₱)</label>
                <input type="number" step="0.01" min="0" name="line_unit_cost[]" value="${preset ? Number(preset.estimated_unit_cost || 0).toFixed(2) : '0.00'}" class="form-control form-control-sm inv-cost" required>
            </div>
            <div class="col-4 col-md-2 d-flex gap-1 align-items-end">
                <div class="flex-grow-1">
                    <label class="form-label small mb-1">Sell Price (₱)</label>
                    <input type="number" step="0.01" min="0" name="line_selling_price[]" value="" class="form-control form-control-sm inv-sell" placeholder="Auto">
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger inv-rm-btn" title="Remove row">&times;</button>
            </div>
        </div>
        <div class="row g-2 mt-1 inv-new-fields" style="${preset && preset.supply_id ? 'display:none;' : ''}">
            <div class="col-md-5">
                <input type="text" name="line_part_name[]" class="form-control form-control-sm" value="${preset ? escHtml(preset.part_name || '') : ''}" placeholder="New part name (if creating new stock)">
            </div>
            <div class="col-md-3">
                <input type="text" name="line_sku[]" class="form-control form-control-sm text-uppercase font-monospace" placeholder="SKU (auto if blank)">
            </div>
            <div class="col-md-2">
                <select name="line_category[]" class="form-select form-select-sm">
                    ${RT_CATEGORIES.map(c => `<option value="${escHtml(c)}" ${preset && preset.category === c ? 'selected' : ''}>${escHtml(c)}</option>`).join('')}
                </select>
            </div>
            <div class="col-md-2">
                <input type="text" name="line_compat[]" class="form-control form-control-sm" value="${preset ? escHtml(preset.compatible_device || '') : ''}" placeholder="Device">
            </div>
        </div>
    `;

    const supSel = row.querySelector('.inv-sup-sel');
    const newFields = row.querySelector('.inv-new-fields');
    supSel.addEventListener('change', () => {
        const opt = supSel.options[supSel.selectedIndex];
        newFields.style.display = supSel.value ? 'none' : '';
        if (supSel.value && opt.dataset.cost) {
            row.querySelector('.inv-cost').value = Number(opt.dataset.cost).toFixed(2);
            row.querySelector('.inv-sell').value = Number(opt.dataset.sell).toFixed(2);
            recalcInvTotal();
        }
    });
    row.querySelectorAll('.inv-qty, .inv-cost').forEach(el => el.addEventListener('input', recalcInvTotal));
    row.querySelector('.inv-rm-btn').addEventListener('click', () => {
        if (host.querySelectorAll('.inv-line-row').length > 1) { row.remove(); recalcInvTotal(); }
    });
    host.appendChild(row);
    recalcInvTotal();
}

function recalcInvTotal() {
    let total = 0;
    document.querySelectorAll('#invLinesHost .inv-line-row').forEach(r => {
        const q = parseFloat(r.querySelector('.inv-qty')?.value || 0);
        const c = parseFloat(r.querySelector('.inv-cost')?.value || 0);
        total += q * c;
    });
    document.getElementById('invTotalDisplay').textContent = '₱' + total.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function openReceiveForRequest(req) {
    document.getElementById('invBranchId').value = req.branch_id;
    document.getElementById('invSupplier').value = req.supplier_hint || '';
    document.getElementById('invRef').value = req.po_reference || '';
    const host = document.getElementById('invLinesHost');
    host.innerHTML = '';
    addInvoiceLine(req);
    new bootstrap.Modal(document.getElementById('receiveInvoiceModal')).show();
}

document.getElementById('addInvLineBtn')?.addEventListener('click', () => addInvoiceLine());
document.getElementById('invBranchId')?.addEventListener('change', () => {
    const host = document.getElementById('invLinesHost');
    host.innerHTML = '';
    addInvoiceLine();
});
document.getElementById('receiveInvoiceModal')?.addEventListener('show.bs.modal', () => {
    const host = document.getElementById('invLinesHost');
    if (host && host.children.length === 0) addInvoiceLine();
});
<?php endif; ?>
</script>
