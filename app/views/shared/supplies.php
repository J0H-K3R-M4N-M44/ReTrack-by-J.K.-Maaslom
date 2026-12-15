<?php
use App\Core\Csrf;
use App\Core\Helpers;

$role = $currentUser['role'];
$isTech = $role === 'technician';
$isCashier = $role === 'cashier';
$branchQuery = $selectedBranchId ? '&branch_id=' . (int) $selectedBranchId : '';
$defaultBranchId = (int) ($selectedBranchId ?: ($currentUser['branch_id'] ?? 0));
if ($defaultBranchId <= 0) {
    $defaultBranchId = (int) ($branches[0]['id'] ?? 0);
}
$scopeLabel = $isAdmin && !$selectedBranchId ? 'All branches' : 'Branch #' . (int) $selectedBranchId;
foreach ($branches as $branch) {
    if ((int) $branch['id'] === (int) $selectedBranchId) {
        $scopeLabel = $branch['code'] . ' · ' . $branch['name'];
        break;
    }
}
$hasCatalogFilters = $filters['q'] !== '' || $filters['category'] !== '' || $filters['stock_state'] !== '';
$catalogUrl = Helpers::url('/supplies?tab=catalog' . $branchQuery);
$requestUrl = Helpers::url('/supplies?tab=requests' . $branchQuery);
$attentionUrl = Helpers::url('/supplies?tab=catalog&stock_state=attention' . $branchQuery);
$tabs = [
    'catalog' => ['label' => $isCashier ? 'Price & stock lookup' : 'Parts catalog', 'icon' => 'bi-boxes'],
    'requests' => ['label' => 'Part requests', 'icon' => 'bi-cart-check'],
];
if ($isAdmin) {
    $tabs['invoices'] = ['label' => 'Supplier invoices', 'icon' => 'bi-receipt-cutoff'];
    $tabs['ledger'] = ['label' => 'Stock ledger', 'icon' => 'bi-journal-text'];
}
$requestStatusClasses = [
    'Pending' => 'warning', 'Approved' => 'info', 'Ordered' => 'info',
    'Received' => 'success', 'Rejected' => 'danger', 'Cancelled' => 'muted',
];
$requestGuidance = [
    'Pending' => $isAdmin ? 'Review this request for approval.' : 'Awaiting administrator review.',
    'Approved' => $isAdmin ? 'Record the order or receive a confirmed delivery.' : 'Approved; awaiting order or delivery.',
    'Ordered' => 'Awaiting delivery to this branch.',
    'Received' => 'Stock received and invoice recorded.',
    'Rejected' => 'Request closed. Review the administrator’s remarks.',
    'Cancelled' => 'Request cancelled by its requester.',
];
$movementLabels = [
    'IN_PURCHASE' => 'Supplier stock-in', 'OUT_REPAIR' => 'Used in repair',
    'RESERVE' => 'Stock reserved', 'RELEASE_RESERVATION' => 'Reservation released',
    'ADJUST_IN' => 'Adjustment in', 'ADJUST_OUT' => 'Adjustment out',
];
$catalogColumns = 3 + ($isAdmin ? 1 : 0) + (($isAdmin || $isTech) ? 1 : 0);
$catalogClientFields = array_fill_keys([
    'id', 'branch_id', 'sku', 'name', 'category', 'compatible_device', 'selling_price',
    'stock_qty', 'reserved_qty', 'available_qty', 'reorder_level', 'is_active', 'branch_code', 'branch_name',
], true);
if ($isAdmin) {
    $catalogClientFields['cost_price'] = true;
    $catalogClientFields['supplier_name'] = true;
}
?>
<link rel="stylesheet" href="<?= Helpers::e(Helpers::url('/assets/css/staff-workflows.css')) ?>">
<link rel="stylesheet" href="<?= Helpers::e(Helpers::url('/assets/css/supplies-workspace.css')) ?>">
<div class="rt-staff rt-supplies" data-supplies-workspace data-role="<?= Helpers::e($role) ?>">
    <header class="rt-staff-header rt-supply-header">
        <div>
            <p class="rt-staff-eyebrow">Inventory · <?= Helpers::e($scopeLabel) ?></p>
            <h1><?= $isCashier ? 'Price & stock lookup' : 'Supplies & parts' ?></h1>
            <p class="rt-staff-intro"><?= $isAdmin ? 'Keep branch stock ready for the next repair.' : ($isTech ? 'Check available parts and follow the orders your repairs need.' : 'Check current selling prices and the units available in your branch.') ?></p>
        </div>
        <div class="rt-supply-actions">
            <?php if ($isAdmin): ?>
                <button type="button" class="btn btn-outline-primary" data-supply-action="new-part" data-supply-js><i class="bi bi-plus-lg" aria-hidden="true"></i> Add part</button>
                <button type="button" class="btn btn-primary" data-supply-action="receive" data-supply-js><i class="bi bi-box-arrow-in-down" aria-hidden="true"></i> Receive stock</button>
            <?php elseif ($isTech): ?>
                <button type="button" class="btn btn-primary" data-supply-action="new-request" data-supply-js><i class="bi bi-cart-plus" aria-hidden="true"></i> Request a part</button>
            <?php else: ?>
                <a class="btn btn-outline-primary" href="<?= Helpers::e($requestUrl) ?>"><i class="bi bi-cart-check" aria-hidden="true"></i> Check requests</a>
            <?php endif; ?>
        </div>
    </header>

    <section class="rt-supply-summary" aria-label="Inventory summary for <?= Helpers::e($scopeLabel) ?>">
        <div class="rt-supply-stat">
            <span class="rt-supply-stat__icon"><i class="bi bi-box2-seam" aria-hidden="true"></i></span>
            <div><span class="rt-supply-stat__label">Active parts</span><strong><?= (int) $kpis['active_parts'] ?></strong><span class="rt-supply-stat__detail">Branch catalog entries</span></div>
        </div>
        <a class="rt-supply-stat <?= (int) $kpis['low_stock_count'] > 0 ? 'rt-supply-stat--attention' : '' ?>" href="<?= Helpers::e($attentionUrl) ?>">
            <span class="rt-supply-stat__icon"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i></span>
            <div><span class="rt-supply-stat__label">Needs replenishment</span><strong><?= (int) $kpis['low_stock_count'] ?></strong><span class="rt-supply-stat__detail">At or below reorder level <i class="bi bi-arrow-up-right" aria-hidden="true"></i></span></div>
        </a>
        <a class="rt-supply-stat" href="<?= Helpers::e($requestUrl) ?>">
            <span class="rt-supply-stat__icon"><i class="bi bi-cart-check" aria-hidden="true"></i></span>
            <div><span class="rt-supply-stat__label">Open requests</span><strong><?= (int) $kpis['open_requests'] ?></strong><span class="rt-supply-stat__detail"><?= (int) $kpis['pending_requests'] ?> awaiting approval <i class="bi bi-arrow-up-right" aria-hidden="true"></i></span></div>
        </a>
        <div class="rt-supply-stat">
            <span class="rt-supply-stat__icon"><i class="bi <?= $isAdmin ? 'bi-cash-stack' : 'bi-check2-all' ?>" aria-hidden="true"></i></span>
            <div>
                <span class="rt-supply-stat__label"><?= $isAdmin ? 'On-hand cost value' : 'Available units' ?></span>
                <strong class="<?= $isAdmin ? 'rt-supply-stat__money' : '' ?>"><?= $isAdmin ? Helpers::e(Helpers::formatPeso($kpis['total_cost_value'])) : (int) $kpis['total_available_units'] ?></strong>
                <span class="rt-supply-stat__detail"><?= $isAdmin ? 'Active stock, including reserved units' : 'Active stock after reservations' ?></span>
            </div>
        </div>
    </section>
    <p class="rt-supply-scope-note">Summary covers <?= Helpers::e($scopeLabel) ?>. Catalog filters do not change these totals. Open requests include Pending, Approved and Ordered.</p>

    <section class="rt-supply-tools" aria-label="Inventory navigation and branch scope">
        <nav class="rt-supply-tabs" aria-label="Supplies sections">
            <?php foreach ($tabs as $key => $meta): ?>
                <a href="<?= Helpers::e(Helpers::url('/supplies?tab=' . $key . $branchQuery)) ?>" class="<?= $tab === $key ? 'is-active' : '' ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>>
                    <i class="bi <?= Helpers::e($meta['icon']) ?>" aria-hidden="true"></i><span><?= Helpers::e($meta['label']) ?></span>
                    <?php if ($key === 'requests' && (int) $kpis['pending_requests'] > 0): ?><span class="rt-supply-count" aria-label="<?= (int) $kpis['pending_requests'] ?> pending requests"><?= (int) $kpis['pending_requests'] ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <?php if ($isAdmin): ?>
            <form method="GET" action="<?= Helpers::e(Helpers::url('/supplies')) ?>" class="rt-supply-branch-form">
                <input type="hidden" name="tab" value="<?= Helpers::e($tab) ?>">
                <?php if ($tab === 'catalog'): ?>
                    <input type="hidden" name="q" value="<?= Helpers::e($filters['q']) ?>">
                    <input type="hidden" name="category" value="<?= Helpers::e($filters['category']) ?>">
                    <input type="hidden" name="stock_state" value="<?= Helpers::e($filters['stock_state']) ?>">
                <?php elseif ($tab === 'requests'): ?>
                    <input type="hidden" name="req_status" value="<?= Helpers::e($reqStatus) ?>">
                <?php endif; ?>
                <div>
                    <label for="supplyBranchScope">Branch scope</label>
                    <select name="branch_id" id="supplyBranchScope" class="form-select">
                        <option value="">All branches</option>
                        <?php foreach ($branches as $b): ?>
                            <option value="<?= (int) $b['id'] ?>" <?= (int) $selectedBranchId === (int) $b['id'] ? 'selected' : '' ?>><?= Helpers::e($b['code'] . ' — ' . $b['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-outline-primary">Apply scope</button>
            </form>
        <?php else: ?>
            <p class="rt-supply-branch-context"><i class="bi bi-building" aria-hidden="true"></i> <?= Helpers::e($scopeLabel) ?></p>
        <?php endif; ?>
    </section>

    <noscript>
        <style>.rt-supplies [data-supply-js] { display: none !important; }</style>
        <p class="rt-staff-notice mb-3">Filters, request status and record links work without JavaScript. All loaded rows are shown.<?= ($isAdmin || $isTech) ? ' Enable JavaScript to use the part, request and stock-receiving dialogs.' : '' ?></p>
    </noscript>

    <?php if ($tab === 'catalog'): ?>
        <section aria-labelledby="supplyCatalogTitle">
            <div class="rt-supply-section-heading">
                <div>
                    <h2 id="supplyCatalogTitle"><?= $isCashier ? 'Find a part and its price' : 'Branch parts catalog' ?></h2>
                    <p><?= $isAdmin ? 'Receive supplier deliveries with an invoice. Use Adjust for a stock count correction.' : ($isTech ? 'Request a restock from an existing part, or request a part that is missing from the catalog.' : 'Use the selling price for customer pricing. Check the available quantity before promising a part.') ?></p>
                </div>
                <span class="rt-supply-result-count"><?= count($supplies) ?> <?= count($supplies) === 1 ? 'matching part' : 'matching parts' ?></span>
            </div>
            <form method="GET" action="<?= Helpers::e(Helpers::url('/supplies')) ?>" class="rt-supply-filters" role="search" aria-label="Search and filter branch parts">
                <input type="hidden" name="tab" value="catalog">
                <?php if ($selectedBranchId): ?><input type="hidden" name="branch_id" value="<?= (int) $selectedBranchId ?>"><?php endif; ?>
                <div class="rt-supply-search-field">
                    <label for="supplySearch">Find a part</label>
                    <input type="search" name="q" id="supplySearch" value="<?= Helpers::e($filters['q']) ?>" class="form-control" placeholder="SKU, part name or compatible device">
                </div>
                <div>
                    <label for="supplyCategoryFilter">Category</label>
                    <select name="category" id="supplyCategoryFilter" class="form-select">
                        <option value="">All categories</option>
                        <?php foreach ($categories as $cat): ?><option value="<?= Helpers::e($cat) ?>" <?= $filters['category'] === $cat ? 'selected' : '' ?>><?= Helpers::e($cat) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="supplyStockFilter">Available stock</label>
                    <select name="stock_state" id="supplyStockFilter" class="form-select">
                        <option value="">All stock levels</option>
                        <option value="attention" <?= $filters['stock_state'] === 'attention' ? 'selected' : '' ?>>At or below reorder level</option>
                        <option value="in" <?= $filters['stock_state'] === 'in' ? 'selected' : '' ?>>Available (1 or more)</option>
                        <option value="low" <?= $filters['stock_state'] === 'low' ? 'selected' : '' ?>>Low available stock</option>
                        <option value="out" <?= $filters['stock_state'] === 'out' ? 'selected' : '' ?>>None available</option>
                    </select>
                </div>
                <div class="rt-supply-filter-actions">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search" aria-hidden="true"></i> Apply filters</button>
                    <?php if ($hasCatalogFilters): ?><a href="<?= Helpers::e($catalogUrl) ?>" class="btn btn-outline-secondary">Clear filters</a><?php endif; ?>
                </div>
            </form>
            <p class="rt-supply-stock-guide"><i class="bi bi-info-circle" aria-hidden="true"></i><span><strong>Available</strong> is on hand minus reservations, with a minimum of zero. <strong>Reserved</strong> units are held for repairs.<?= $isAdmin ? ' Administrators can also see inactive catalog entries.' : '' ?></span></p>
            <div class="card rt-supply-records">
                <div class="rt-table-wrap">
                    <table class="table align-middle mb-0 rt-supply-table rt-supply-catalog-table" data-paginate="10">
                        <caption class="visually-hidden">Parts in <?= Helpers::e($scopeLabel) ?>, with selling prices and quantities. <?= count($supplies) ?> matching records.</caption>
                        <thead><tr><th scope="col">Part & compatibility</th><?php if ($isAdmin): ?><th scope="col" class="text-end">Unit cost</th><?php endif; ?><th scope="col" class="text-end">Selling price</th><th scope="col">Availability</th><?php if ($isAdmin || $isTech): ?><th scope="col" class="text-end">Actions</th><?php endif; ?></tr></thead>
                        <tbody>
                        <?php if (empty($supplies)): ?>
                            <tr class="rt-empty-row"><td colspan="<?= $catalogColumns ?>">
                                <div class="rt-supply-empty">
                                    <i class="bi <?= $hasCatalogFilters ? 'bi-search' : 'bi-box2-seam' ?>" aria-hidden="true"></i>
                                    <h3><?= $hasCatalogFilters ? 'No parts match these filters' : 'No parts in this catalog yet' ?></h3>
                                    <p><?= $hasCatalogFilters ? 'Try a different SKU, part name or device. You can clear the filters to see the rest of this branch scope.' : ($isAdmin ? 'Add a catalog part or receive a supplier delivery to start recording branch stock.' : 'Parts will appear here when an administrator adds stock for your branch.') ?></p>
                                    <div class="rt-supply-actions">
                                        <?php if ($hasCatalogFilters): ?><a class="btn btn-outline-primary" href="<?= Helpers::e($catalogUrl) ?>">Clear filters</a><?php endif; ?>
                                        <?php if ($isAdmin): ?><button type="button" class="btn btn-primary" data-supply-action="new-part" data-supply-js>Add part</button><?php elseif ($isTech): ?><button type="button" class="btn btn-primary" data-supply-action="new-request" data-supply-js>Request a missing part</button><?php endif; ?>
                                    </div>
                                </div>
                            </td></tr>
                        <?php else: foreach ($supplies as $s):
                            $available = (int) $s['available_qty'];
                            $onHand = (int) $s['stock_qty'];
                            $reserved = (int) $s['reserved_qty'];
                            $reorder = (int) $s['reorder_level'];
                            $stockState = $available <= 0 ? 'danger' : ($available <= $reorder ? 'warning' : 'success');
                            $stockLabel = $available <= 0 ? ($onHand > 0 ? 'Fully reserved' : 'Out of stock') : ($available <= $reorder ? 'Low stock' : 'In stock');
                        ?>
                            <tr data-supply-row="<?= (int) $s['id'] ?>" class="<?= empty($s['is_active']) ? 'rt-supply-inactive' : '' ?>">
                                <td class="rt-supply-identity">
                                    <div class="rt-supply-part-meta"><span class="font-monospace"><?= Helpers::e($s['sku']) ?></span><?php if (empty($s['is_active'])): ?><span class="rt-supply-status rt-supply-status--muted">Inactive</span><?php endif; ?></div>
                                    <h3><?= Helpers::e($s['name']) ?></h3>
                                    <p><?= !empty($s['compatible_device']) ? 'Compatible: ' . Helpers::e($s['compatible_device']) : 'Compatibility not specified' ?></p>
                                    <div class="rt-supply-part-meta"><span><?= Helpers::e($s['category']) ?></span><?php if ($isAdmin && !$selectedBranchId): ?><span class="rt-supply-part-branch"><i class="bi bi-building" aria-hidden="true"></i> <?= Helpers::e($s['branch_code']) ?></span><?php endif; ?></div>
                                </td>
                                <?php if ($isAdmin): ?><td data-label="Unit cost" class="rt-supply-price text-end"><span><?= Helpers::e(Helpers::formatPeso($s['cost_price'])) ?></span></td><?php endif; ?>
                                <td data-label="Selling price" class="rt-supply-price text-end"><strong><?= Helpers::e(Helpers::formatPeso($s['selling_price'])) ?></strong></td>
                                <td class="rt-supply-availability">
                                    <span class="rt-supply-status rt-supply-status--<?= $stockState ?>"><i class="bi <?= $available <= 0 ? 'bi-x-circle' : ($available <= $reorder ? 'bi-exclamation-triangle' : 'bi-check-circle') ?>" aria-hidden="true"></i><?= Helpers::e($stockLabel) ?></span>
                                    <dl class="rt-supply-quantities"><div class="rt-supply-quantity-main"><dt>Available</dt><dd><?= $available ?></dd></div><div><dt>On hand</dt><dd><?= $onHand ?></dd></div><div><dt>Reserved</dt><dd><?= $reserved ?></dd></div></dl>
                                    <p class="rt-supply-reorder">Reorder level: <?= $reorder ?><?= empty($s['is_active']) ? ' · Excluded from active stock' : '' ?></p>
                                </td>
                                <?php if ($isAdmin): ?>
                                    <td class="rt-supply-row-actions" data-label="Actions"><div class="rt-supply-actions">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-supply-action="edit" data-supply-id="<?= (int) $s['id'] ?>" aria-label="Edit <?= Helpers::e($s['name']) ?>" data-supply-js><i class="bi bi-pencil" aria-hidden="true"></i> Edit</button>
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-supply-action="adjust" data-supply-id="<?= (int) $s['id'] ?>" aria-label="Adjust stock for <?= Helpers::e($s['name']) ?>" data-supply-js><i class="bi bi-sliders" aria-hidden="true"></i> Adjust</button>
                                    </div></td>
                                <?php elseif ($isTech): ?>
                                    <td class="rt-supply-row-actions" data-label="Action"><button type="button" class="btn btn-sm btn-outline-primary" data-supply-action="restock-request" data-supply-id="<?= (int) $s['id'] ?>" aria-label="Request restock of <?= Helpers::e($s['name']) ?>" data-supply-js><i class="bi bi-cart-plus" aria-hidden="true"></i> Request restock</button></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($tab === 'requests'): ?>
        <section aria-labelledby="supplyRequestsTitle">
            <div class="rt-supply-section-heading">
                <div><h2 id="supplyRequestsTitle">Part requests</h2><p><?= $isAdmin ? 'Review pending requests, record orders and receive deliveries into the correct branch.' : ($isTech ? 'Follow each request from approval to delivery. You can cancel your own pending requests.' : 'Check whether a requested part is awaiting approval, on order or already received.') ?></p></div>
                <?php if ($isTech || $isAdmin): ?><button type="button" class="btn btn-primary" data-supply-action="new-request" data-supply-js><i class="bi bi-plus-lg" aria-hidden="true"></i> New request</button><?php endif; ?>
            </div>
            <nav class="rt-supply-status-filters" aria-label="Filter part requests by status">
                <?php foreach (['' => 'All requests', 'Pending' => 'Pending', 'Approved' => 'Approved', 'Ordered' => 'Ordered', 'Received' => 'Received', 'Rejected' => 'Rejected', 'Cancelled' => 'Cancelled'] as $value => $label): ?>
                    <a href="<?= Helpers::e(Helpers::url('/supplies?tab=requests' . ($value !== '' ? '&req_status=' . urlencode($value) : '') . $branchQuery)) ?>" class="<?= $reqStatus === $value ? 'is-active' : '' ?>" <?= $reqStatus === $value ? 'aria-current="page"' : '' ?>><?= Helpers::e($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="rt-supply-list-caption"><span><?= count($requests) ?> <?= count($requests) === 1 ? 'request' : 'requests' ?><?= $reqStatus !== '' ? ' · ' . Helpers::e($reqStatus) : '' ?></span><span>Receiving an invoice completes its linked request.</span></div>
            <div class="card rt-supply-records"><div class="rt-table-wrap">
                <table class="table align-middle mb-0 rt-supply-table rt-supply-request-table" data-paginate="10">
                    <caption class="visually-hidden">Part requests in <?= Helpers::e($scopeLabel) ?><?= $reqStatus !== '' ? ' with status ' . Helpers::e($reqStatus) : '' ?>.</caption>
                    <thead><tr><th scope="col">Requested part</th><th scope="col">Branch & requester</th><th scope="col">Quantity</th><th scope="col">Progress</th><th scope="col" class="text-end">Next action</th></tr></thead>
                    <tbody>
                    <?php if (empty($requests)): ?>
                        <tr class="rt-empty-row"><td colspan="5"><div class="rt-supply-empty"><i class="bi bi-cart-check" aria-hidden="true"></i><h3><?= $reqStatus !== '' ? 'No ' . Helpers::e(strtolower($reqStatus)) . ' requests' : 'No part requests yet' ?></h3><p><?= $reqStatus !== '' ? 'There are no requests with this status in the selected branch scope.' : 'Requests for missing parts and branch restocks will appear here.' ?></p><?php if ($reqStatus !== ''): ?><a class="btn btn-outline-primary" href="<?= Helpers::e($requestUrl) ?>">View all requests</a><?php endif; ?></div></td></tr>
                    <?php else: foreach ($requests as $r): ?>
                        <tr data-request-row="<?= (int) $r['id'] ?>">
                            <td class="rt-supply-identity">
                                <div class="rt-supply-part-meta"><span>Request #<?= (int) $r['id'] ?></span><?php if ($r['urgency'] === 'Urgent'): ?><span class="rt-supply-status rt-supply-status--danger"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> Urgent</span><?php endif; ?></div>
                                <h3><?= Helpers::e($r['part_name']) ?></h3>
                                <p><?= Helpers::e($r['category']) ?><?= !empty($r['compatible_device']) ? ' · ' . Helpers::e($r['compatible_device']) : '' ?></p>
                                <?php if (!empty($r['supply_sku'])): ?><p>Stock: <span class="font-monospace"><?= Helpers::e($r['supply_sku']) ?></span></p><?php endif; ?>
                                <?php if (!empty($r['notes']) || !empty($r['supplier_hint'])): ?><details class="rt-supply-details"><summary>Request details</summary><?php if (!empty($r['supplier_hint'])): ?><p>Suggested source: <?= Helpers::e($r['supplier_hint']) ?></p><?php endif; ?><?php if (!empty($r['notes'])): ?><p><?= nl2br(Helpers::e($r['notes'])) ?></p><?php endif; ?></details><?php endif; ?>
                            </td>
                            <td data-label="Branch & requester" class="rt-supply-request-context"><strong><?= Helpers::e($r['branch_code']) ?></strong><span><?= !empty($r['ticket_code']) ? Helpers::e($r['ticket_code']) : 'Branch restock' ?></span><span><?= Helpers::e($r['requester_name']) ?></span><time><?= Helpers::e(Helpers::formatDateTime($r['created_at'])) ?></time></td>
                            <td data-label="Requested quantity"><strong class="rt-supply-number"><?= (int) $r['qty'] ?></strong><span class="rt-supply-unit"> units</span></td>
                            <td data-label="Progress" class="rt-supply-request-progress">
                                <span class="rt-supply-status rt-supply-status--<?= $requestStatusClasses[$r['status']] ?? 'muted' ?>"><?= Helpers::e($r['status']) ?></span>
                                <p><?= Helpers::e($requestGuidance[$r['status']] ?? 'Review the recorded request status.') ?></p>
                                <?php if (!empty($r['po_reference'])): ?><p>PO / tracking: <span class="font-monospace"><?= Helpers::e($r['po_reference']) ?></span></p><?php endif; ?>
                                <?php if (!empty($r['admin_remarks'])): ?><p class="rt-supply-remark"><strong>Admin:</strong> <?= Helpers::e($r['admin_remarks']) ?></p><?php endif; ?>
                                <?php if (!empty($r['fulfilled_invoice_number'])): ?><p class="font-monospace"><?= Helpers::e($r['fulfilled_invoice_number']) ?></p><?php endif; ?>
                            </td>
                            <td class="rt-supply-row-actions" data-label="Next action"><div class="rt-supply-actions">
                                <?php if ($isAdmin && $r['status'] === 'Pending'): ?>
                                    <form method="POST" action="<?= Helpers::e(Helpers::url('/supplies/requests/' . (int) $r['id'] . '/transition')) ?>">
                                        <?= Csrf::field() ?><input type="hidden" name="submission_token" value="<?= Helpers::e($submissionToken ?? '') ?>"><input type="hidden" name="return_branch" value="<?= (int) $selectedBranchId ?>"><input type="hidden" name="target_status" value="Approved">
                                        <button type="submit" class="btn btn-sm btn-primary" aria-label="Approve request for <?= Helpers::e($r['part_name']) ?>">Approve</button>
                                    </form>
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-supply-action="reject" data-request-id="<?= (int) $r['id'] ?>" data-part-name="<?= Helpers::e($r['part_name']) ?>" data-supply-js>Reject</button>
                                <?php elseif ($isAdmin && in_array($r['status'], ['Approved', 'Ordered'], true)): ?>
                                    <?php if ($r['status'] === 'Approved'): ?><button type="button" class="btn btn-sm btn-outline-primary" data-supply-action="mark-ordered" data-request-id="<?= (int) $r['id'] ?>" data-part-name="<?= Helpers::e($r['part_name']) ?>" data-supply-js>Mark ordered</button><?php endif; ?>
                                    <button type="button" class="btn btn-sm btn-primary" data-supply-action="receive-request" data-request-id="<?= (int) $r['id'] ?>" data-supply-js>Receive & invoice</button>
                                <?php elseif ($isAdmin && $r['status'] === 'Received' && !empty($r['fulfilled_invoice_id'])): ?>
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= Helpers::e(Helpers::url('/supplies/invoices/' . (int) $r['fulfilled_invoice_id'] . '/print')) ?>"><i class="bi bi-printer" aria-hidden="true"></i> Print invoice</a>
                                <?php elseif ($isTech && $r['status'] === 'Pending' && (int) $r['requested_by'] === (int) $currentUser['id']): ?>
                                    <form method="POST" action="<?= Helpers::e(Helpers::url('/supplies/requests/' . (int) $r['id'] . '/transition')) ?>" data-confirm-title="Cancel part request?" data-confirm-text="This pending part request will be cancelled." data-confirm-btn="Cancel request">
                                        <?= Csrf::field() ?><input type="hidden" name="submission_token" value="<?= Helpers::e($submissionToken ?? '') ?>"><input type="hidden" name="return_branch" value="<?= (int) $selectedBranchId ?>"><input type="hidden" name="target_status" value="Cancelled">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">Cancel request</button>
                                    </form>
                                <?php else: ?><span class="rt-supply-action-note"><?= in_array($r['status'], ['Pending', 'Approved', 'Ordered'], true) ? 'Administrator action' : 'No action needed' ?></span><?php endif; ?>
                            </div></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div></div>
        </section>
    <?php endif; ?>

    <?php if ($tab === 'invoices' && $isAdmin): ?>
        <section aria-labelledby="supplyInvoicesTitle">
            <div class="rt-supply-section-heading">
                <div><h2 id="supplyInvoicesTitle">Supplier stock-in invoices</h2><p>Recorded deliveries, their receiving branch and the cost of the stock received.</p></div>
                <a href="<?= Helpers::e(Helpers::url('/supplies/invoices/csv' . ($selectedBranchId ? '?branch_id=' . (int) $selectedBranchId : ''))) ?>" class="btn btn-outline-secondary"><i class="bi bi-download" aria-hidden="true"></i> Export CSV</a>
            </div>
            <div class="rt-supply-list-caption"><span><?= count($invoices) ?> <?= count($invoices) === 1 ? 'invoice' : 'invoices' ?> in this branch scope</span><span>Print an invoice to review its individual received parts.</span></div>
            <div class="card rt-supply-records"><div class="rt-table-wrap">
                <table class="table align-middle mb-0 rt-supply-table rt-supply-invoice-table" data-paginate="10">
                    <caption class="visually-hidden">Supplier stock-in invoices in <?= Helpers::e($scopeLabel) ?>.</caption>
                    <thead><tr><th scope="col">Invoice & supplier</th><th scope="col">Branch & date</th><th scope="col">Received stock</th><th scope="col" class="text-end">Total cost</th><th scope="col" class="text-end">Record</th></tr></thead>
                    <tbody>
                    <?php if (empty($invoices)): ?>
                        <tr class="rt-empty-row"><td colspan="5"><div class="rt-supply-empty"><i class="bi bi-receipt-cutoff" aria-hidden="true"></i><h3>No supplier invoices yet</h3><p>When stock arrives, record the supplier, receiving branch and received quantities to add the delivery here.</p><button type="button" class="btn btn-primary" data-supply-action="receive" data-supply-js>Receive stock</button></div></td></tr>
                    <?php else: foreach ($invoices as $invoice): ?>
                        <tr>
                            <td class="rt-supply-identity"><div class="rt-supply-part-meta font-monospace"><?= Helpers::e($invoice['invoice_number']) ?></div><h3><?= Helpers::e($invoice['supplier_name']) ?></h3><?php if (!empty($invoice['supplier_reference'])): ?><p>Supplier reference: <?= Helpers::e($invoice['supplier_reference']) ?></p><?php endif; ?><p>Received by <?= Helpers::e($invoice['received_by_name']) ?></p></td>
                            <td data-label="Branch & date"><strong><?= Helpers::e($invoice['branch_code']) ?></strong><p class="rt-supply-cell-note"><?= Helpers::e($invoice['invoice_date']) ?></p></td>
                            <td data-label="Received stock"><strong><?= (int) $invoice['total_units'] ?> units</strong><p class="rt-supply-cell-note"><?= (int) $invoice['item_count'] ?> <?= (int) $invoice['item_count'] === 1 ? 'line item' : 'line items' ?></p></td>
                            <td data-label="Total cost" class="rt-supply-price text-end"><strong><?= Helpers::e(Helpers::formatPeso($invoice['total_cost'])) ?></strong></td>
                            <td data-label="Record" class="rt-supply-row-actions"><a href="<?= Helpers::e(Helpers::url('/supplies/invoices/' . (int) $invoice['id'] . '/print')) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer" aria-hidden="true"></i> Print invoice</a></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div></div>
        </section>
    <?php endif; ?>

    <?php if ($tab === 'ledger' && $isAdmin): ?>
        <section aria-labelledby="supplyLedgerTitle">
            <div class="rt-supply-section-heading"><div><h2 id="supplyLedgerTitle">Stock movement ledger</h2><p>Recorded stock and reservation changes, with the branch and person responsible.</p></div><span class="rt-supply-result-count">Latest <?= count($movements) ?> of up to 120 events</span></div>
            <p class="rt-supply-stock-guide"><i class="bi bi-info-circle" aria-hidden="true"></i><span>Reservations change availability. On-hand quantities stay the same until stock is received, used in a repair or adjusted.</span></p>
            <div class="card rt-supply-records"><div class="rt-table-wrap">
                <table class="table align-middle mb-0 rt-supply-table rt-supply-ledger-table" data-paginate="12">
                    <caption class="visually-hidden">Latest 120 stock movement events at most, in <?= Helpers::e($scopeLabel) ?>.</caption>
                    <thead><tr><th scope="col">Part & time</th><th scope="col">Movement</th><th scope="col">Recorded change</th><th scope="col">On hand</th><th scope="col">Reason & actor</th></tr></thead>
                    <tbody>
                    <?php if (empty($movements)): ?>
                        <tr class="rt-empty-row"><td colspan="5"><div class="rt-supply-empty"><i class="bi bi-journal-text" aria-hidden="true"></i><h3>No stock movements recorded</h3><p>Stock receipts, adjustments and repair allocations will appear here for this branch scope.</p></div></td></tr>
                    <?php else: foreach ($movements as $movement):
                        $change = (int) $movement['qty_change'];
                        $isReservation = in_array($movement['movement_type'], ['RESERVE', 'RELEASE_RESERVATION'], true);
                        $movementClass = $movement['movement_type'] === 'RESERVE' ? 'warning' : ($change > 0 ? 'success' : ($change < 0 ? 'danger' : 'muted'));
                    ?>
                        <tr>
                            <td class="rt-supply-identity"><div class="rt-supply-part-meta font-monospace"><?= Helpers::e($movement['sku']) ?></div><h3><?= Helpers::e($movement['supply_name']) ?></h3><p><?= Helpers::e(Helpers::formatDateTime($movement['created_at'])) ?></p></td>
                            <td data-label="Movement"><span class="rt-supply-status rt-supply-status--<?= $movementClass ?>"><?= Helpers::e($movementLabels[$movement['movement_type']] ?? $movement['movement_type']) ?></span></td>
                            <td data-label="Recorded change"><strong class="rt-supply-number"><?= $change > 0 ? '+' . $change : $change ?></strong><p class="rt-supply-cell-note"><?= $isReservation ? 'available units' : 'on-hand units' ?></p></td>
                            <td data-label="On hand"><span class="rt-supply-stock-change"><span class="visually-hidden">Before </span><?= (int) $movement['stock_before'] ?><i class="bi bi-arrow-right" aria-hidden="true"></i><span class="visually-hidden">, after </span><?= (int) $movement['stock_after'] ?></span><?php if ($isReservation): ?><p class="rt-supply-cell-note">On hand unchanged</p><?php endif; ?></td>
                            <td data-label="Reason & actor"><p class="rt-supply-reason"><?= Helpers::e(($movement['remarks'] ?? '') ?: 'No additional remarks') ?></p><p class="rt-supply-cell-note"><?= Helpers::e($movement['branch_code']) ?> · <?= Helpers::e($movement['actor_name'] ?? 'System') ?></p></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div></div>
        </section>
    <?php endif; ?>

    <?php if ($isTech || $isAdmin): ?>
        <div class="modal fade" id="partRequestModal" tabindex="-1" aria-labelledby="partRequestTitle" aria-describedby="partRequestHelp" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable">
                <form method="POST" action="<?= Helpers::e(Helpers::url('/supplies/requests/create')) ?>" class="modal-content" id="partRequestForm">
                    <?= Csrf::field() ?><input type="hidden" name="submission_token" value="<?= Helpers::e($submissionToken ?? '') ?>"><input type="hidden" name="return_branch" value="<?= (int) $selectedBranchId ?>"><input type="hidden" name="supply_id" id="reqSupplyId" value="">
                    <div class="modal-header"><h2 class="modal-title" id="partRequestTitle">Request a part</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close part request"></button></div>
                    <div class="modal-body">
                        <p class="rt-staff-help" id="partRequestHelp">Send a missing-part or restock request for administrator review. This request is for branch stock; create a ticket-linked request from the repair workspace.</p>
                        <p class="rt-staff-notice" id="reqLinkedSupply" hidden></p>
                        <div class="row g-3">
                            <?php if ($isAdmin): ?><input type="hidden" name="branch_id" id="reqBranchMirror" value="" disabled><div class="col-12"><label for="reqBranch" class="form-label">Requesting branch <span aria-hidden="true">*</span></label><select name="branch_id" id="reqBranch" class="form-select" required><?php foreach ($branches as $b): ?><option value="<?= (int) $b['id'] ?>" <?= $defaultBranchId === (int) $b['id'] ? 'selected' : '' ?>><?= Helpers::e($b['code'] . ' — ' . $b['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
                            <div class="col-12"><label for="reqPartName" class="form-label">Part name / description <span aria-hidden="true">*</span></label><input type="text" name="part_name" id="reqPartName" maxlength="150" class="form-control" required placeholder="e.g. iPhone 15 OLED screen assembly"></div>
                            <div class="col-sm-6"><label for="reqCategory" class="form-label">Category</label><select name="category" id="reqCategory" class="form-select"><?php foreach ($categories as $cat): ?><option value="<?= Helpers::e($cat) ?>" <?= $cat === 'Other' ? 'selected' : '' ?>><?= Helpers::e($cat) ?></option><?php endforeach; ?></select></div>
                            <div class="col-sm-6"><label for="reqCompat" class="form-label">Compatible device</label><input type="text" name="compatible_device" id="reqCompat" maxlength="150" class="form-control" placeholder="Brand and exact model"></div>
                            <div class="col-sm-4"><label for="reqQty" class="form-label">Quantity <span aria-hidden="true">*</span></label><input type="number" name="qty" id="reqQty" min="1" step="1" value="1" inputmode="numeric" class="form-control" required></div>
                            <div class="col-sm-4"><label for="reqEstimatedCost" class="form-label">Est. unit cost (₱; 0 if unknown)</label><input type="number" name="estimated_unit_cost" id="reqEstimatedCost" required step="0.01" min="0" max="99999999.99" value="0.00" inputmode="decimal" class="form-control"></div>
                            <div class="col-sm-4"><label for="reqUrgency" class="form-label">Urgency</label><select name="urgency" id="reqUrgency" class="form-select"><option value="Normal">Normal</option><option value="Urgent">Urgent</option></select></div>
                            <div class="col-12"><label for="reqSupplier" class="form-label">Suggested supplier / source <span class="rt-supply-optional">Optional</span></label><input type="text" name="supplier_hint" id="reqSupplier" maxlength="150" class="form-control" placeholder="Supplier name or product reference"></div>
                            <div class="col-12"><label for="reqNotes" class="form-label">Notes <span class="rt-supply-optional">Optional</span></label><textarea name="notes" id="reqNotes" rows="3" maxlength="4980" class="form-control" placeholder="Why is this part needed? Include details the administrator should check."></textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Submit request</button></div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($isAdmin): ?>
        <div class="modal fade" id="supplyFormModal" tabindex="-1" aria-labelledby="supModalTitle" aria-describedby="supModalHelp" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable">
                <form method="POST" action="<?= Helpers::e(Helpers::url('/supplies/save')) ?>" class="modal-content" id="supplyForm">
                    <?= Csrf::field() ?><input type="hidden" name="submission_token" value="<?= Helpers::e($submissionToken ?? '') ?>"><input type="hidden" name="return_branch" value="<?= (int) $selectedBranchId ?>"><input type="hidden" name="id" id="supId" value="0"><input type="hidden" name="branch_id" id="supBranchMirror" value="" disabled>
                    <div class="modal-header"><h2 class="modal-title" id="supModalTitle">Add part</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close part editor"></button></div>
                    <div class="modal-body">
                        <p class="rt-staff-help" id="supModalHelp">Create the part record for one branch. Record supplier deliveries with Receive stock to retain their invoice.</p>
                        <div class="row g-3">
                            <div class="col-sm-6"><label for="supBranch" class="form-label">Branch <span aria-hidden="true">*</span></label><select name="branch_id" id="supBranch" class="form-select" required><?php foreach ($branches as $b): ?><option value="<?= (int) $b['id'] ?>" <?= $defaultBranchId === (int) $b['id'] ? 'selected' : '' ?>><?= Helpers::e($b['code'] . ' — ' . $b['name']) ?></option><?php endforeach; ?></select><p class="rt-staff-help mt-2 mb-0" id="supBranchLocked" hidden>A catalog part stays in its original branch.</p></div>
                            <div class="col-sm-6"><label for="supSku" class="form-label">SKU <span aria-hidden="true">*</span></label><input type="text" name="sku" id="supSku" maxlength="40" class="form-control text-uppercase font-monospace" required placeholder="e.g. SCR-IP15-OLED"></div>
                            <div class="col-12"><label for="supName" class="form-label">Part name <span aria-hidden="true">*</span></label><input type="text" name="name" id="supName" maxlength="150" class="form-control" required placeholder="e.g. iPhone 15 OLED screen assembly"></div>
                            <div class="col-sm-6"><label for="supCategory" class="form-label">Category</label><select name="category" id="supCategory" class="form-select"><?php foreach ($categories as $cat): ?><option value="<?= Helpers::e($cat) ?>" <?= $cat === 'Other' ? 'selected' : '' ?>><?= Helpers::e($cat) ?></option><?php endforeach; ?></select></div>
                            <div class="col-sm-6"><label for="supCompat" class="form-label">Compatible device</label><input type="text" name="compatible_device" id="supCompat" maxlength="150" class="form-control" placeholder="Brand and exact model"></div>
                            <div class="col-sm-4"><label for="supCost" class="form-label">Unit cost (₱) <span aria-hidden="true">*</span></label><input type="number" step="0.01" min="0" max="99999999.99" name="cost_price" id="supCost" inputmode="decimal" class="form-control" value="0.00" required></div>
                            <div class="col-sm-4"><label for="supSell" class="form-label">Selling price (₱) <span aria-hidden="true">*</span></label><input type="number" step="0.01" min="0" max="99999999.99" name="selling_price" id="supSell" inputmode="decimal" class="form-control" value="0.00" required></div>
                            <div class="col-sm-4"><label for="supReorder" class="form-label">Reorder level</label><input type="number" min="0" step="1" name="reorder_level" id="supReorder" required inputmode="numeric" class="form-control" value="3"></div>
                            <div class="col-sm-6" id="supInitQtyWrap"><label for="supInitQty" class="form-label">Opening on-hand quantity</label><input type="number" min="0" step="1" name="stock_qty" id="supInitQty" required inputmode="numeric" class="form-control" value="0"></div>
                            <div class="col-sm-6"><label for="supSupplier" class="form-label">Default supplier</label><input type="text" name="supplier_name" id="supSupplier" maxlength="120" class="form-control" placeholder="Supplier name"></div>
                            <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" id="supActive" value="1" checked><label class="form-check-label" for="supActive">Active in branch stock catalog</label></div><p class="rt-staff-help mb-0">Inactive parts remain visible to administrators and are excluded from staff stock choices.</p></div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save part</button></div>
                </form>
            </div>
        </div>

        <div class="modal fade" id="receiveInvoiceModal" tabindex="-1" aria-labelledby="receiveInvoiceTitle" aria-describedby="receiveInvoiceHelp" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <form method="POST" action="<?= Helpers::e(Helpers::url('/supplies/invoices/receive')) ?>" class="modal-content" id="receiveInvoiceForm">
                    <?= Csrf::field() ?><input type="hidden" name="submission_token" value="<?= Helpers::e($submissionToken ?? '') ?>"><input type="hidden" name="return_branch" value="<?= (int) $selectedBranchId ?>">
                    <div class="modal-header"><h2 class="modal-title" id="receiveInvoiceTitle">Receive stock & record invoice</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close stock receiving"></button></div>
                    <div class="modal-body">
                        <p class="rt-staff-help" id="receiveInvoiceHelp">Record the delivery that has arrived. Saving adds every received quantity to the selected branch and completes any linked requests.</p>
                        <div class="row g-3 mb-3">
                            <div class="col-md-4"><label for="invBranchId" class="form-label">Receiving branch <span aria-hidden="true">*</span></label><select name="branch_id" id="invBranchId" class="form-select" required><?php foreach ($branches as $b): ?><option value="<?= (int) $b['id'] ?>" <?= $defaultBranchId === (int) $b['id'] ? 'selected' : '' ?>><?= Helpers::e($b['code'] . ' — ' . $b['name']) ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-4"><label for="invSupplier" class="form-label">Supplier name <span aria-hidden="true">*</span></label><input type="text" name="supplier_name" id="invSupplier" maxlength="120" class="form-control" required placeholder="Supplier on this delivery"></div>
                            <div class="col-md-4"><label for="invRef" class="form-label">Supplier invoice / DR reference</label><input type="text" name="supplier_reference" id="invRef" maxlength="100" class="form-control" placeholder="e.g. SI-88412"></div>
                            <div class="col-md-4"><label for="invDate" class="form-label">Invoice date <span aria-hidden="true">*</span></label><input type="date" name="invoice_date" id="invDate" min="1000-01-01" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                            <div class="col-md-8"><label for="invNotes" class="form-label">Delivery notes <span class="rt-supply-optional">Optional</span></label><input type="text" name="notes" id="invNotes" maxlength="5000" class="form-control" placeholder="Delivery details or warranty terms"></div>
                        </div>
                        <p class="rt-staff-notice" id="invBranchHelp"></p>
                        <div class="rt-supply-invoice-line-heading"><h3>Received parts</h3><button type="button" class="btn btn-outline-primary" id="addInvLineBtn"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add line</button></div>
                        <p class="rt-staff-help">Link a request only when its full requested quantity is in this delivery. Leave partial deliveries unlinked so the request stays open for follow-up.</p>
                        <div id="invLinesHost" class="rt-supply-invoice-lines"></div>
                        <p id="invLineAnnouncement" class="visually-hidden" role="status" aria-live="polite"></p>
                        <div class="rt-supply-invoice-total"><div><span>Draft invoice total</span><small id="invSummaryDisplay">No line items</small></div><output id="invTotalDisplay" aria-live="polite">₱0.00</output></div>
                        <p class="rt-staff-help mt-2 mb-0">Review the branch, quantities and actual unit costs before confirming. A blank selling price keeps an existing price or uses the stated default for a new part.</p>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary" id="confirmStockInBtn">Confirm stock-in & save invoice</button></div>
                </form>
            </div>
        </div>

        <div class="modal fade" id="adjustStockModal" tabindex="-1" aria-labelledby="adjustStockTitle" aria-describedby="adjustStockHelp" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable">
                <form method="POST" action="<?= Helpers::e(Helpers::url('/supplies')) ?>" class="modal-content" id="adjustStockForm">
                    <?= Csrf::field() ?><input type="hidden" name="submission_token" value="<?= Helpers::e($submissionToken ?? '') ?>"><input type="hidden" name="return_branch" value="<?= (int) $selectedBranchId ?>">
                    <div class="modal-header"><h2 class="modal-title" id="adjustStockTitle">Adjust stock count</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close stock adjustment"></button></div>
                    <div class="modal-body">
                        <p class="rt-supply-adjust-part" id="adjustPartLabel"></p>
                        <p class="rt-staff-help" id="adjustStockHelp">Record a physical-count correction, damage or another stock adjustment. Add units with a positive number; remove units with a negative number. Supplier deliveries belong in Receive stock.</p>
                        <dl class="rt-supply-adjust-quantities"><div><dt>On hand now</dt><dd id="adjustOnHand">0</dd></div><div><dt>Reserved</dt><dd id="adjustReserved">0</dd></div><div><dt>On hand after</dt><dd><output id="adjustAfter">—</output></dd></div></dl>
                        <div class="mb-3"><label for="adjustDelta" class="form-label">Quantity change <span aria-hidden="true">*</span></label><input type="number" name="delta" id="adjustDelta" step="1" class="form-control" placeholder="e.g. 5 or -2" aria-describedby="adjustQuantityHelp" required><p class="rt-staff-help mt-2" id="adjustQuantityHelp">Enter a non-zero whole number. On-hand stock must cover the reserved units.</p></div>
                        <div><label for="adjustReason" class="form-label">Reason <span aria-hidden="true">*</span></label><textarea name="reason" id="adjustReason" rows="3" maxlength="250" class="form-control" placeholder="Explain the physical count or stock correction." required></textarea></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Apply adjustment</button></div>
                </form>
            </div>
        </div>

        <div class="modal fade" id="requestTransitionModal" tabindex="-1" aria-labelledby="requestTransitionTitle" aria-describedby="requestTransitionPart" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable">
                <form method="POST" action="<?= Helpers::e(Helpers::url('/supplies')) ?>" class="modal-content" id="requestTransitionForm">
                    <?= Csrf::field() ?><input type="hidden" name="submission_token" value="<?= Helpers::e($submissionToken ?? '') ?>"><input type="hidden" name="return_branch" value="<?= (int) $selectedBranchId ?>"><input type="hidden" name="target_status" id="requestTransitionStatus" value="">
                    <div class="modal-header"><h2 class="modal-title" id="requestTransitionTitle">Update part request</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close request update"></button></div>
                    <div class="modal-body">
                        <p class="rt-supply-adjust-part" id="requestTransitionPart"></p>
                        <div id="requestRejectionFields"><label for="requestRejectionReason" class="form-label">Reason for rejection <span aria-hidden="true">*</span></label><textarea name="remarks" id="requestRejectionReason" rows="3" maxlength="5000" class="form-control" placeholder="Explain why this request cannot be approved."></textarea><p class="rt-staff-help mt-2 mb-0">The requester can read this reason in the request history.</p></div>
                        <div id="requestOrderFields"><label for="requestOrderReference" class="form-label">Purchase order / tracking reference <span class="rt-supply-optional">Optional</span></label><input type="text" name="po_reference" id="requestOrderReference" maxlength="80" class="form-control" placeholder="Reference for the order placed"><p class="rt-staff-help mt-2 mb-0">Mark this request Ordered after placing the order with the supplier. Receive the stock when the delivery arrives.</p></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary" id="requestTransitionSubmit">Save request status</button></div>
                </form>
            </div>
        </div>

        <template id="invoiceLineTemplate">
            <fieldset class="inv-line-row">
                <legend class="rt-supply-invoice-line-title">Received part</legend>
                <div class="rt-supply-invoice-line-tools"><span class="inv-line-number">Line 1</span><button type="button" class="btn btn-outline-danger inv-rm-btn"><i class="bi bi-trash" aria-hidden="true"></i> Remove line</button></div>
                <div class="rt-supply-invoice-line-grid">
                    <div class="rt-supply-line-stock"><label class="form-label" data-invoice-label="line_supply_id[]">Stock to receive</label><select name="line_supply_id[]" class="form-select inv-sup-sel"></select></div>
                    <div class="rt-supply-line-request"><label class="form-label" data-invoice-label="line_request_id[]">Complete a request <span class="rt-supply-optional">Optional</span></label><select name="line_request_id[]" class="form-select inv-req-sel"></select></div>
                    <div class="rt-supply-line-qty"><label class="form-label" data-invoice-label="line_qty[]">Received quantity <span aria-hidden="true">*</span></label><input type="number" name="line_qty[]" min="1" step="1" value="1" inputmode="numeric" class="form-control inv-qty" required></div>
                    <div class="rt-supply-line-cost"><label class="form-label" data-invoice-label="line_unit_cost[]">Unit cost (₱) <span aria-hidden="true">*</span></label><input type="number" name="line_unit_cost[]" step="0.01" min="0" max="99999999.99" value="0.00" inputmode="decimal" class="form-control inv-cost" required></div>
                    <div class="rt-supply-line-sell"><label class="form-label" data-invoice-label="line_selling_price[]">Selling price (₱)</label><input type="number" name="line_selling_price[]" step="0.01" min="0" max="99999999.99" value="" inputmode="decimal" class="form-control inv-sell" placeholder="Use default"></div>
                </div>
                <p class="inv-request-help rt-staff-help" hidden></p>
                <div class="inv-new-fields rt-supply-new-part-grid">
                    <div class="rt-supply-new-name"><label class="form-label" data-invoice-label="line_part_name[]">New part name <span aria-hidden="true">*</span></label><input type="text" name="line_part_name[]" maxlength="150" class="form-control" placeholder="Name to add to this branch" required></div>
                    <div><label class="form-label" data-invoice-label="line_sku[]">SKU <span class="rt-supply-optional">Optional</span></label><input type="text" name="line_sku[]" maxlength="40" class="form-control text-uppercase font-monospace" placeholder="Generate automatically"></div>
                    <div><label class="form-label" data-invoice-label="line_category[]">Category</label><select name="line_category[]" class="form-select"><?php foreach ($categories as $cat): ?><option value="<?= Helpers::e($cat) ?>" <?= $cat === 'Other' ? 'selected' : '' ?>><?= Helpers::e($cat) ?></option><?php endforeach; ?></select></div>
                    <div><label class="form-label" data-invoice-label="line_compat[]">Compatible device</label><input type="text" name="line_compat[]" maxlength="150" class="form-control" placeholder="Brand and exact model"></div>
                </div>
                <div class="rt-supply-line-footer"><p class="inv-selling-help rt-staff-help"></p><span>Line cost <output class="inv-line-total">₱0.00</output></span></div>
            </fieldset>
        </template>
    <?php endif; ?>
</div>
<script type="application/json" id="rtSupplyWorkspaceData"><?= json_encode([
    'csrf' => Csrf::token(),
    'submissionToken' => $submissionToken ?? '',
    'baseUrl' => Helpers::url('/supplies'),
    'role' => $role,
    'defaultBranchId' => $defaultBranchId,
    'catalog' => array_values(array_map(static fn(array $s): array => array_intersect_key($s, $catalogClientFields), $supplies)),
    'supplies' => $isAdmin ? array_values($allBranchSupplies ?? []) : [],
    'requests' => $isAdmin ? array_values($fulfillableRequests ?? []) : [],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<script src="<?= Helpers::e(Helpers::url('/assets/js/supplies-workspace.js')) ?>" defer></script>
