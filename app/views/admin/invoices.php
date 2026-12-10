<?php
use App\Core\Helpers;

$csvQuery = http_build_query($filters);
$sumTotal = array_reduce($invoices, fn($c, $r) => $c + (float) $r['total_amount'], 0.0);
$sumPaid = array_reduce($invoices, fn($c, $r) => $c + (float) $r['amount_paid'], 0.0);
?>
<div class="card mb-3">
    <div class="card-body py-2 px-3">
        <form method="GET" action="<?= Helpers::e(Helpers::url('/admin/invoices')) ?>" class="row g-2 align-items-center">
            <div class="col-md-3">
                <select name="branch_id" class="form-select form-select-sm" aria-label="Filter by branch">
                    <option value="">All Branches</option>
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= (int) $b['id'] ?>" <?= (string) $filters['branch_id'] === (string) $b['id'] ? 'selected' : '' ?>>
                            <?= Helpers::e($b['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="from_date" class="form-control form-control-sm" value="<?= Helpers::e($filters['from_date']) ?>" aria-label="From date">
            </div>
            <div class="col-md-2">
                <input type="date" name="to_date" class="form-control form-control-sm" value="<?= Helpers::e($filters['to_date']) ?>" aria-label="To date">
            </div>
            <div class="col-md-5 d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <a href="<?= Helpers::e(Helpers::url('/admin/invoices')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
                <a href="<?= Helpers::e(Helpers::url('/admin/invoices/csv?' . $csvQuery)) ?>" class="btn btn-success btn-sm fw-semibold">
                    <i class="bi bi-file-earmark-spreadsheet"></i>Export CSV
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="rt-table-wrap">
        <table class="table table-hover align-middle" data-paginate="10">
            <thead>
                <tr>
                    <th style="width:13%;">Invoice No.</th>
                    <th style="width:8%;">Ticket</th>
                    <th style="width:13%;" class="d-none d-lg-table-cell">Branch</th>
                    <th style="width:14%;">Customer</th>
                    <th style="width:15%;" class="d-none d-md-table-cell">Device</th>
                    <th style="width:10%;" class="text-end">Total</th>
                    <th style="width:10%;" class="text-end d-none d-sm-table-cell">Paid</th>
                    <th style="width:7%;" class="text-center">Status</th>
                    <th style="width:10%;" class="text-end d-none d-xl-table-cell">Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($invoices)): ?>
                    <tr class="rt-empty-row"><td colspan="9" class="text-center text-muted py-4">No invoice records match the selected filters.</td></tr>
                <?php else: ?>
                    <?php foreach ($invoices as $inv): ?>
                        <tr>
                            <td class="font-monospace fw-semibold small"><?= Helpers::e($inv['invoice_number']) ?></td>
                            <td class="font-monospace text-primary small"><?= Helpers::e($inv['ticket_code']) ?></td>
                            <td class="small text-truncate d-none d-lg-table-cell"><?= Helpers::e($inv['branch_name']) ?></td>
                            <td class="text-truncate"><?= Helpers::e($inv['customer_name']) ?></td>
                            <td class="small text-truncate d-none d-md-table-cell"><?= Helpers::e($inv['brand'] . ' ' . $inv['model']) ?></td>
                            <td class="text-end fw-semibold small"><?= Helpers::e(Helpers::formatPeso($inv['total_amount'])) ?></td>
                            <td class="text-end text-success fw-semibold small d-none d-sm-table-cell"><?= Helpers::e(Helpers::formatPeso($inv['amount_paid'])) ?></td>
                            <td class="text-center">
                                <span class="badge rounded-pill <?= $inv['payment_status'] === 'Paid' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' ?>">
                                    <?= Helpers::e($inv['payment_status']) ?>
                                </span>
                            </td>
                            <td class="text-end small text-muted d-none d-xl-table-cell"><?= Helpers::e(Helpers::formatDate($inv['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="table-light fw-bold">
                    <td colspan="5" class="text-end">Totals (<?= count($invoices) ?> invoices):</td>
                    <td class="text-end"><?= Helpers::e(Helpers::formatPeso($sumTotal)) ?></td>
                    <td class="text-end text-success d-none d-sm-table-cell"><?= Helpers::e(Helpers::formatPeso($sumPaid)) ?></td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
