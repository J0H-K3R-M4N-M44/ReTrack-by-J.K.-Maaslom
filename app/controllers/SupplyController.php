<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\ApiResponse;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Helpers;
use App\Core\View;
use App\Models\BranchModel;
use App\Models\SupplyModel;
use App\Models\TicketModel;
use App\Services\AuditLogger;
use App\Services\SupplyService;

/**
 * SupplyController — Role-Adaptive Supplies, Parts Requests, Supplier Invoicing & Stock Ledger.
 */
class SupplyController
{
    public function index(): void
    {
        $user = Auth::requireRole(['admin', 'cashier', 'technician']);
        $role = $user['role'];
        $isAdmin = ($role === 'admin');

        $branchModel = new BranchModel();
        $branches = $branchModel->all(true);

        $selectedBranchId = $isAdmin
            ? (isset($_GET['branch_id']) && $_GET['branch_id'] !== '' ? (int) $_GET['branch_id'] : null)
            : (int) $user['branch_id'];

        $tab = trim((string) ($_GET['tab'] ?? 'catalog'));
        $allowedTabs = $isAdmin ? ['catalog', 'requests', 'invoices', 'ledger'] : ['catalog', 'requests'];
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'catalog';
        }

        $filters = [
            'q'           => trim((string) ($_GET['q'] ?? '')),
            'category'    => trim((string) ($_GET['category'] ?? '')),
            'stock_state' => trim((string) ($_GET['stock_state'] ?? '')),
        ];
        $reqStatus = trim((string) ($_GET['req_status'] ?? ''));

        $model = new SupplyModel();
        $supplies = SupplyModel::sanitizeForRole($model->listSupplies($selectedBranchId, $filters, $isAdmin), $role);
        $requests = $model->listRequests($selectedBranchId, $reqStatus !== '' ? $reqStatus : null);
        $kpis = $model->getKpis($selectedBranchId, $role);

        $invoices = $isAdmin ? $model->listInvoices($selectedBranchId) : [];
        $movements = $isAdmin ? $model->listMovements($selectedBranchId, 120) : [];

        // Approved / Ordered requests ready to be fulfilled in Admin Stock-In Invoice modal
        $fulfillableRequests = $isAdmin
            ? array_values(array_filter($requests, static fn(array $r): bool => in_array($r['status'], ['Approved', 'Ordered'], true)))
            : [];

        // All active supplies (unfiltered) for Admin Stock-In dropdown
        $allBranchSupplies = $isAdmin ? $model->listSupplies($selectedBranchId, [], false) : [];

        View::render('shared/supplies', [
            'pageTitle'           => 'Supplies & Parts Inventory',
            'currentUser'         => $user,
            'isAdmin'             => $isAdmin,
            'tab'                 => $tab,
            'branches'            => $branches,
            'selectedBranchId'    => $selectedBranchId,
            'categories'          => SupplyModel::CATEGORIES,
            'filters'             => $filters,
            'reqStatus'           => $reqStatus,
            'kpis'                => $kpis,
            'supplies'            => $supplies,
            'requests'            => $requests,
            'invoices'            => $invoices,
            'movements'           => $movements,
            'fulfillableRequests' => $fulfillableRequests,
            'allBranchSupplies'   => $allBranchSupplies,
        ]);
    }

    /**
     * JSON API: Active branch supplies for combobox pickers & price lookup.
     */
    public function apiList(): void
    {
        $user = Auth::requireRole(['admin', 'cashier', 'technician']);
        $branchId = $user['role'] === 'admin'
            ? (!empty($_GET['branch_id']) ? (int) $_GET['branch_id'] : null)
            : (int) $user['branch_id'];

        $model = new SupplyModel();
        $rows = SupplyModel::sanitizeForRole(
            $model->listSupplies($branchId, ['q' => trim((string) ($_GET['q'] ?? ''))], false),
            $user['role']
        );
        ApiResponse::ok(['supplies' => $rows]);
    }

    /**
     * Admin: Create or update a supply catalog item.
     */
    public function saveSupply(): void
    {
        $user = Auth::requireRole(['admin']);
        Csrf::verifyOrFail();

        $id = (int) ($_POST['id'] ?? 0);
        try {
            $model = new SupplyModel();
            $savedId = $model->saveSupply([
                'id'                => $id,
                'branch_id'         => (int) ($_POST['branch_id'] ?? 0),
                'sku'               => $_POST['sku'] ?? '',
                'name'              => $_POST['name'] ?? '',
                'category'          => $_POST['category'] ?? 'Other',
                'compatible_device' => $_POST['compatible_device'] ?? '',
                'supplier_name'     => $_POST['supplier_name'] ?? '',
                'cost_price'        => $_POST['cost_price'] ?? 0,
                'selling_price'     => $_POST['selling_price'] ?? 0,
                'stock_qty'         => $_POST['stock_qty'] ?? 0,
                'reorder_level'     => $_POST['reorder_level'] ?? 3,
                'is_active'         => isset($_POST['is_active']) ? 1 : ($id === 0 ? 1 : 0),
            ]);

            AuditLogger::log(
                $id > 0 ? 'SUPPLY_UPDATED' : 'SUPPLY_CREATED',
                'supply',
                $savedId,
                null,
                ($id > 0 ? 'Updated' : 'Created') . ' supply ' . strtoupper(trim((string) ($_POST['sku'] ?? ''))) . ' — ' . trim((string) ($_POST['name'] ?? ''))
            );

            Helpers::flash('success', $id > 0 ? 'Supply item updated.' : 'New supply item added to branch stock.');
        } catch (\Throwable $e) {
            Helpers::flash('danger', $e->getMessage());
        }

        $branchParam = !empty($_POST['return_branch']) ? '&branch_id=' . (int) $_POST['return_branch'] : '';
        Helpers::redirect('/supplies?tab=catalog' . $branchParam);
    }

    /**
     * Admin: Audited manual stock adjustment (+/- qty with mandatory reason).
     */
    public function adjustStock(array $params): void
    {
        $user = Auth::requireRole(['admin']);
        Csrf::verifyOrFail();

        $supplyId = (int) ($params['id'] ?? 0);
        $delta = (int) ($_POST['delta'] ?? 0);
        $reason = trim((string) ($_POST['reason'] ?? ''));

        try {
            $res = (new SupplyService())->adjustStock($supplyId, $delta, $reason, (int) $user['id']);
            Helpers::flash('success', "Adjusted {$res['sku']} stock: {$res['before']} → {$res['after']}.");
        } catch (\Throwable $e) {
            Helpers::flash('danger', $e->getMessage());
        }
        Helpers::redirect('/supplies?tab=catalog');
    }

    /**
     * Technician (or Admin): Submit a part order request for out-of-stock / missing parts.
     */
    public function createRequest(): void
    {
        $user = Auth::requireRole(['technician', 'admin']);
        Csrf::verifyOrFail();

        $branchId = $user['role'] === 'admin'
            ? (int) ($_POST['branch_id'] ?? 0)
            : (int) $user['branch_id'];
        $ticketId = !empty($_POST['ticket_id']) ? (int) $_POST['ticket_id'] : null;

        // If linked to a ticket, verify branch access and derive branch_id from ticket
        if ($ticketId !== null) {
            $ticket = (new TicketModel())->findFullById($ticketId);
            if (!$ticket || ($user['role'] !== 'admin' && (int) $ticket['branch_id'] !== (int) $user['branch_id'])) {
                Helpers::flash('danger', 'Invalid ticket reference for part request.');
                Helpers::redirect('/supplies?tab=requests');
            }
            $branchId = (int) $ticket['branch_id'];
        }

        if ($branchId <= 0) {
            Helpers::flash('danger', 'Please select a branch for the part request.');
            Helpers::redirect('/supplies?tab=requests');
        }

        try {
            $requestType = ($_POST['request_type'] ?? 'single') === 'bulk' ? 'bulk' : 'single';
            $partName = trim((string) ($_POST['part_name'] ?? ''));
            $qty = max(1, (int) ($_POST['qty'] ?? 1));
            $rawNotes = trim((string) ($_POST['notes'] ?? ''));
            $notesWithType = $requestType === 'bulk'
                ? '[BULK RESTOCK] ' . ($rawNotes !== '' ? $rawNotes : 'Branch stock depleted; requesting bulk replenishment.')
                : $rawNotes;

            $reqId = (new SupplyModel())->createRequest([
                'branch_id'           => $branchId,
                'ticket_id'           => $ticketId,
                'supply_id'           => !empty($_POST['supply_id']) ? (int) $_POST['supply_id'] : null,
                'requested_by'        => (int) $user['id'],
                'part_name'           => $partName,
                'category'            => $_POST['category'] ?? 'Other',
                'compatible_device'   => $_POST['compatible_device'] ?? '',
                'qty'                 => $qty,
                'estimated_unit_cost' => $_POST['estimated_unit_cost'] ?? 0,
                'supplier_hint'       => $_POST['supplier_hint'] ?? '',
                'urgency'             => $_POST['urgency'] ?? 'Normal',
                'notes'               => $notesWithType,
            ]);

            // Optional one-click status transition to Waiting for Parts when requested from an In Repair ticket
            if ($ticketId !== null && !empty($_POST['set_waiting_parts'])) {
                $tModel = new TicketModel();
                $t = $tModel->findFullById($ticketId);
                if ($t && $t['status'] === 'In Repair') {
                    $tModel->changeStatus(
                        $ticketId,
                        'Waiting for Parts',
                        'Requested part order: ' . $partName
                    );
                }
            }

            AuditLogger::log(
                'SUPPLY_REQUEST_CREATED',
                'supply_request',
                $reqId,
                $ticketId,
                ($requestType === 'bulk' ? 'Bulk restock request: ' : 'Part order request: ') . $partName . " (Qty: {$qty})"
            );

            // Notify Admins immediately so out-of-stock / bulk / special-order requests are never missed
            try {
                $notifTitle = ($requestType === 'bulk' ? 'Bulk Restock Needed: ' : 'Part Order Request: ') . $partName;
                $notifBody = sprintf(
                    '%s requested %d unit(s) of "%s" (%s). %s',
                    $user['full_name'],
                    $qty,
                    $partName,
                    $requestType === 'bulk' ? 'Bulk Branch Restock' : 'Repair Part Order',
                    $rawNotes !== '' ? 'Notes: ' . $rawNotes : ''
                );
                (new \App\Services\NotificationService())->notifyRole(
                    'admin',
                    null,
                    $notifTitle,
                    trim($notifBody),
                    'staff_supply_request',
                    $ticketId,
                    '/supplies?tab=requests'
                );
            } catch (\Throwable $ne) {
                // Non-blocking notification failure
            }

            Helpers::flash(
                'success',
                $requestType === 'bulk'
                    ? "Bulk restock request for {$partName} (×{$qty}) sent and Admin notified."
                    : 'Part order request submitted and Admin notified.'
            );
        } catch (\Throwable $e) {
            Helpers::flash('danger', $e->getMessage());
        }

        $returnTo = trim((string) ($_POST['return_to'] ?? ''));
        if ($returnTo !== '' && str_starts_with($returnTo, '/')) {
            Helpers::redirect($returnTo);
        }
        Helpers::redirect('/supplies?tab=requests');
    }

    /**
     * Admin (Approve / Reject / Ordered) or Requester (Cancel while Pending).
     */
    public function transitionRequest(array $params): void
    {
        $user = Auth::requireRole(['admin', 'technician']);
        Csrf::verifyOrFail();

        $requestId = (int) ($params['id'] ?? 0);
        $target = trim((string) ($_POST['target_status'] ?? ''));
        $remarks = trim((string) ($_POST['remarks'] ?? ''));
        $poRef = trim((string) ($_POST['po_reference'] ?? ''));

        try {
            (new SupplyService())->transitionRequest(
                $requestId,
                $target,
                (int) $user['id'],
                $user['role'],
                $remarks !== '' ? $remarks : null,
                $poRef !== '' ? $poRef : null
            );
            Helpers::flash('success', "Part request #{$requestId} marked as {$target}.");
        } catch (\Throwable $e) {
            Helpers::flash('danger', $e->getMessage());
        }

        Helpers::redirect('/supplies?tab=requests');
    }

    /**
     * Admin: Record Supplier Stock-In Invoice (restocks existing parts & fulfills Approved/Ordered requests).
     */
    public function receiveInvoice(): void
    {
        $user = Auth::requireRole(['admin']);
        Csrf::verifyOrFail();

        $supplyIds = $_POST['line_supply_id'] ?? [];
        $requestIds = $_POST['line_request_id'] ?? [];
        $partNames = $_POST['line_part_name'] ?? [];
        $skus = $_POST['line_sku'] ?? [];
        $categories = $_POST['line_category'] ?? [];
        $compats = $_POST['line_compat'] ?? [];
        $qtys = $_POST['line_qty'] ?? [];
        $costs = $_POST['line_unit_cost'] ?? [];
        $sellings = $_POST['line_selling_price'] ?? [];

        $lines = [];
        $count = max(count($qtys), count($supplyIds), count($partNames));
        for ($i = 0; $i < $count; $i++) {
            $qty = (int) ($qtys[$i] ?? 0);
            $sid = !empty($supplyIds[$i]) ? (int) $supplyIds[$i] : 0;
            $rid = !empty($requestIds[$i]) ? (int) $requestIds[$i] : 0;
            $pname = trim((string) ($partNames[$i] ?? ''));
            if ($qty < 1 && $sid === 0 && $rid === 0 && $pname === '') {
                continue;
            }
            $lines[] = [
                'supply_id'         => $sid,
                'supply_request_id' => $rid,
                'part_name'         => $pname,
                'sku'               => $skus[$i] ?? '',
                'category'          => $categories[$i] ?? 'Other',
                'compatible_device' => $compats[$i] ?? '',
                'qty'               => $qty,
                'unit_cost'         => $costs[$i] ?? 0,
                'selling_price'     => $sellings[$i] ?? '',
            ];
        }

        try {
            $res = (new SupplyService())->receiveSupplierInvoice([
                'branch_id'          => (int) ($_POST['branch_id'] ?? 0),
                'supplier_name'      => $_POST['supplier_name'] ?? '',
                'supplier_reference' => $_POST['supplier_reference'] ?? '',
                'invoice_date'       => $_POST['invoice_date'] ?? date('Y-m-d'),
                'notes'              => $_POST['notes'] ?? '',
            ], $lines, (int) $user['id']);

            Helpers::flash(
                'success',
                "Supplier Invoice {$res['invoice_number']} recorded (" . Helpers::formatPeso($res['total_cost']) . ") and branch stock updated."
            );
            Helpers::redirect('/supplies?tab=invoices');
        } catch (\Throwable $e) {
            Helpers::flash('danger', $e->getMessage());
            Helpers::redirect('/supplies?tab=invoices');
        }
    }

    /**
     * Admin: Printable A4 Supplier Stock-In Invoice.
     */
    public function printInvoice(array $params): void
    {
        $user = Auth::requireRole(['admin']);
        $invoice = (new SupplyModel())->findInvoiceWithItems((int) ($params['id'] ?? 0));
        if (!$invoice) {
            Helpers::flash('danger', 'Supplier invoice not found.');
            Helpers::redirect('/supplies?tab=invoices');
        }

        View::render('admin/supply_invoice_print', [
            'pageTitle'   => 'Supplier Invoice ' . $invoice['invoice_number'],
            'currentUser' => $user,
            'invoice'     => $invoice,
        ]);
    }

    /**
     * Admin: Export Supplier Stock-In Invoices as CSV.
     */
    public function exportInvoicesCsv(): void
    {
        Auth::requireRole(['admin']);
        $branchId = !empty($_GET['branch_id']) ? (int) $_GET['branch_id'] : null;
        $rows = (new SupplyModel())->listInvoices($branchId);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="repairtrack-supply-invoices-' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Invoice #', 'Date', 'Branch', 'Supplier', 'Supplier Ref', 'Items', 'Total Units', 'Total Cost (PHP)', 'Received By']);
        foreach ($rows as $r) {
            fputcsv($out, array_map([Helpers::class, 'csvCell'], [
                $r['invoice_number'],
                $r['invoice_date'],
                $r['branch_name'],
                $r['supplier_name'],
                $r['supplier_reference'] ?? '',
                $r['item_count'],
                $r['total_units'],
                number_format((float) $r['total_cost'], 2, '.', ''),
                $r['received_by_name'],
            ]));
        }
        fclose($out);
        exit;
    }
}
