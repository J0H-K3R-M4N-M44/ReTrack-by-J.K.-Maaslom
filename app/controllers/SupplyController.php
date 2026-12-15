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
use App\Services\SupplyInput;
use App\Services\SupplyService;
use App\Services\SupplySubmission;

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

        $selectedBranchId = $this->selectedBranch($user);

        $tab = $this->queryText('tab', 'catalog', 20);
        $allowedTabs = $isAdmin ? ['catalog', 'requests', 'invoices', 'ledger'] : ['catalog', 'requests'];
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'catalog';
        }

        $filters = [
            'q'           => $this->queryText('q', '', 200),
            'category'    => $this->queryText('category', '', 60),
            'stock_state' => $this->queryText('stock_state', '', 20),
        ];
        $reqStatus = $this->queryText('req_status', '', 20);

        $model = new SupplyModel();
        $supplies = SupplyModel::sanitizeForRole($model->listSupplies($selectedBranchId, $filters, $isAdmin), $role);
        $requests = $model->listRequests($selectedBranchId, $reqStatus !== '' ? $reqStatus : null);
        $kpis = $model->getKpis($selectedBranchId, $role);

        $invoices = $isAdmin ? $model->listInvoices($selectedBranchId) : [];
        $movements = $isAdmin ? $model->listMovements($selectedBranchId, 120) : [];

        // Approved / Ordered requests ready to be fulfilled in Admin Stock-In Invoice modal
        $fulfillableRequests = $isAdmin
            ? array_values(array_filter($model->listRequests(null), static fn(array $r): bool => in_array($r['status'], ['Approved', 'Ordered'], true)))
            : [];

        // All active supplies (unfiltered) for Admin Stock-In dropdown
        $allBranchSupplies = $isAdmin ? $model->listSupplies(null, [], false) : [];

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
            'submissionToken'    => SupplySubmission::issue((int) $user['id']),
        ]);
    }

    /**
     * JSON API: Active branch supplies for combobox pickers & price lookup.
     */
    public function apiList(): void
    {
        $user = Auth::requireRole(['admin', 'cashier', 'technician']);
        $branchId = $this->selectedBranch($user);

        $model = new SupplyModel();
        $rows = SupplyModel::sanitizeForRole(
            $model->listSupplies($branchId, ['q' => $this->queryText('q', '', 200)], false),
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
        try {
            $id = SupplyInput::optionalId($_POST['id'] ?? null, 'Supply item') ?? 0;
            $token = $this->submission($user, 'catalog:' . $id, 'catalog', false);
            $savedId = (new SupplyModel())->saveSupply([
                'id' => $id, 'branch_id' => $_POST['branch_id'] ?? null,
                'sku' => $_POST['sku'] ?? '', 'name' => $_POST['name'] ?? '',
                'category' => $_POST['category'] ?? 'Other', 'compatible_device' => $_POST['compatible_device'] ?? '',
                'supplier_name' => $_POST['supplier_name'] ?? '', 'cost_price' => $_POST['cost_price'] ?? 0,
                'selling_price' => $_POST['selling_price'] ?? 0, 'stock_qty' => $_POST['stock_qty'] ?? 0,
                'reorder_level' => $_POST['reorder_level'] ?? 3, 'is_active' => isset($_POST['is_active']) ? 1 : 0,
            ]);
            if ($token !== null) SupplySubmission::complete($token, (int) $user['id'], 'catalog:' . $id, ['id' => $savedId]);
            Helpers::flash('success', $id > 0 ? 'Supply item updated.' : 'New supply item added to branch stock.');
        } catch (\Throwable $error) {
            $this->flashFailure($error, 'The supply item could not be saved. Review the catalog and try again.');
        }
        Helpers::redirect($this->returnPath('catalog'));
    }

    /** Admin: audited stock adjustment, with same-form replay protection. */
    public function adjustStock(array $params): void
    {
        $user = Auth::requireRole(['admin']);
        Csrf::verifyOrFail();
        try {
            $supplyId = SupplyInput::integer($params['id'] ?? 0, 'Supply item', 1, SupplyInput::MAX_STOCK);
            $token = $this->submission($user, 'adjust:' . $supplyId, 'catalog');
            $delta = SupplyInput::integer($_POST['delta'] ?? 0, 'Adjustment quantity', -SupplyInput::MAX_QUANTITY);
            $reason = SupplyInput::text($_POST['reason'] ?? '', 'Adjustment reason', 250, true);
            $result = (new SupplyService())->adjustStock($supplyId, $delta, $reason, (int) $user['id']);
            SupplySubmission::complete($token, (int) $user['id'], 'adjust:' . $supplyId, $result);
            Helpers::flash('success', "Adjusted {$result['sku']} stock: {$result['before']} → {$result['after']}.");
        } catch (\Throwable $error) {
            $this->flashFailure($error, 'Stock could not be adjusted. Review the item and try again.');
        }
        Helpers::redirect($this->returnPath('catalog'));
    }

    /** Technician / Admin: create the request and optional parts hold atomically. */
    public function createRequest(): void
    {
        $user = Auth::requireRole(['technician', 'admin']);
        Csrf::verifyOrFail();
        try {
            // The technician ticket form predates this workspace token. Its branch and
            // ticket are still checked by the model; workspace forms also reject replays.
            $token = $this->submission($user, 'request', 'requests', false);
            $branchId = $user['role'] === 'admin'
                ? SupplyInput::optionalId($_POST['branch_id'] ?? null, 'Branch')
                : SupplyInput::optionalId($user['branch_id'] ?? null, 'Assigned branch');
            $ticketId = SupplyInput::optionalId($_POST['ticket_id'] ?? null, 'Ticket');
            if ($ticketId !== null) {
                $ticket = (new TicketModel())->findFullById($ticketId);
                if (!$ticket || ($user['role'] !== 'admin' && (int) $ticket['branch_id'] !== $branchId)) {
                    throw new \DomainException('Invalid ticket reference for part request.');
                }
                $branchId = (int) $ticket['branch_id'];
            }
            if (!$branchId) throw new \DomainException('Please select a branch for the part request.');
            $requestType = $_POST['request_type'] ?? 'single';
            if (!in_array($requestType, ['single', 'bulk'], true)) {
                throw new \InvalidArgumentException('Select a valid request type.');
            }
            $partName = SupplyInput::text($_POST['part_name'] ?? '', 'Part name', 150, true);
            $qty = SupplyInput::integer($_POST['qty'] ?? 1, 'Requested quantity', 1);
            $rawNotes = SupplyInput::text($_POST['notes'] ?? '', 'Request notes', 4980);
            $notes = $requestType === 'bulk'
                ? '[BULK RESTOCK] ' . ($rawNotes !== '' ? $rawNotes : 'Branch stock depleted; requesting bulk replenishment.')
                : $rawNotes;
            $waiting = in_array($_POST['set_waiting_parts'] ?? null, ['1', 1, true], true);
            $requestId = (new SupplyModel())->createRequest([
                'branch_id' => $branchId, 'ticket_id' => $ticketId, 'supply_id' => $_POST['supply_id'] ?? null,
                'requested_by' => (int) $user['id'], 'part_name' => $partName, 'category' => $_POST['category'] ?? 'Other',
                'compatible_device' => $_POST['compatible_device'] ?? '', 'qty' => $qty,
                'estimated_unit_cost' => $_POST['estimated_unit_cost'] ?? 0, 'supplier_hint' => $_POST['supplier_hint'] ?? '',
                'urgency' => $_POST['urgency'] ?? 'Normal', 'notes' => $notes, 'set_waiting_parts' => $waiting,
            ]);
            if ($token !== null) SupplySubmission::complete($token, (int) $user['id'], 'request', ['id' => $requestId]);
            // Notification delivery runs after the request, hold, and audit have committed.
            try {
                $notifier = new \App\Services\NotificationService();
                if ($waiting && $ticketId !== null) {
                    $notifier->notifyStatusChange((new TicketModel())->findFullById($ticketId), 'Waiting for Parts', 'Requested part order: ' . $partName);
                }
                $notifier->notifyRole('admin', null,
                    ($requestType === 'bulk' ? 'Bulk Restock Needed: ' : 'Part Order Request: ') . $partName,
                    sprintf('%s requested %d unit(s) of "%s". %s', $user['full_name'], $qty, $partName, $rawNotes),
                    'staff_supply_request', $ticketId, '/supplies?tab=requests');
            } catch (\Throwable $error) {
                error_log('Saved supply request notification failed: ' . get_class($error));
                Helpers::flash('warning', 'The part request is saved, but notification delivery could not be confirmed.');
            }
            Helpers::flash('success', $requestType === 'bulk'
                ? "Bulk restock request for {$partName} (×{$qty}) submitted."
                : 'Part order request submitted.');
        } catch (\Throwable $error) {
            $this->flashFailure($error, 'The part request could not be saved. Refresh the workspace and try again.');
        }
        $returnTo = $_POST['return_to'] ?? '';
        if (is_string($returnTo) && preg_match('~^/technician/ticket/[1-9][0-9]*$~D', $returnTo)) {
            Helpers::redirect($returnTo);
        }
        Helpers::redirect($this->returnPath('requests'));
    }

    /** Admin approval/order/rejection, or the same-branch requester's pending cancellation. */
    public function transitionRequest(array $params): void
    {
        $user = Auth::requireRole(['admin', 'technician']);
        Csrf::verifyOrFail();
        try {
            $requestId = SupplyInput::integer($params['id'] ?? 0, 'Part request', 1, SupplyInput::MAX_STOCK);
            $target = SupplyInput::text($_POST['target_status'] ?? '', 'Request status', 20, true);
            $remarks = SupplyInput::text($_POST['remarks'] ?? '', 'Request remarks', 5000);
            $poRef = SupplyInput::text($_POST['po_reference'] ?? '', 'Purchase order reference', 80);
            (new SupplyService())->transitionRequest($requestId, $target, (int) $user['id'], $user['role'],
                $remarks !== '' ? $remarks : null, $poRef !== '' ? $poRef : null);
            Helpers::flash('success', "Part request #{$requestId} marked as {$target}.");
        } catch (\Throwable $error) {
            $this->flashFailure($error, 'The request could not be updated. Refresh its latest status and try again.');
        }
        Helpers::redirect($this->returnPath('requests'));
    }

    /** Admin: one stock-in invoice, stock movements, request fulfillment, and audit transaction. */
    public function receiveInvoice(): void
    {
        $user = Auth::requireRole(['admin']);
        Csrf::verifyOrFail();
        try {
            $token = $this->submission($user, 'invoice', 'invoices');
            $lines = SupplyInput::invoiceLines($_POST);
            $result = (new SupplyService())->receiveSupplierInvoice([
                'branch_id' => $_POST['branch_id'] ?? 0, 'supplier_name' => $_POST['supplier_name'] ?? '',
                'supplier_reference' => $_POST['supplier_reference'] ?? '',
                'invoice_date' => $_POST['invoice_date'] ?? date('Y-m-d'), 'notes' => $_POST['notes'] ?? '',
            ], $lines, (int) $user['id']);
            SupplySubmission::complete($token, (int) $user['id'], 'invoice', $result);
            Helpers::flash('success', "Supplier Invoice {$result['invoice_number']} recorded ("
                . Helpers::formatPeso($result['total_cost']) . ') and branch stock updated.');
        } catch (\Throwable $error) {
            $this->flashFailure($error, 'The supplier invoice could not be saved. Review the invoice list and try again.');
        }
        Helpers::redirect($this->returnPath('invoices'));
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
        $branchId = $this->selectedBranch(Auth::user());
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

    private function queryText(string $name, string $default, int $limit): string
    {
        try {
            return SupplyInput::text($_GET[$name] ?? $default, 'Filter ' . $name, $limit);
        } catch (\InvalidArgumentException $error) {
            ApiResponse::error('INVALID_FILTER', $error->getMessage(), 422);
        }
    }

    private function selectedBranch(array $user): ?int
    {
        try {
            $branch = $user['role'] === 'admin'
                ? SupplyInput::optionalId($_GET['branch_id'] ?? null, 'Branch')
                : SupplyInput::optionalId($user['branch_id'] ?? null, 'Assigned branch');
            if ($branch === null && $user['role'] === 'admin') return null;
            if ($branch === null || !(new BranchModel())->find($branch)) {
                throw new \InvalidArgumentException('Your account needs a valid assigned branch.');
            }
            return $branch;
        } catch (\InvalidArgumentException $error) {
            ApiResponse::error('INVALID_BRANCH', $error->getMessage(), $user['role'] === 'admin' ? 422 : 403);
        }
    }

    /** A completed same-session form can be retried without writing stock twice. */
    private function submission(array $user, string $action, string $tab, bool $required = true): ?string
    {
        $token = $_POST['submission_token'] ?? null;
        if (!$required && ($token === null || $token === '')) return null;
        $entry = SupplySubmission::lookup($token, (int) $user['id'], $action);
        if ($entry === null) {
            throw new \DomainException('This stock form expired or was already used. Reload the workspace before submitting it.');
        }
        if ($entry['result'] !== null) {
            Helpers::flash('info', 'This submission was already saved. Stock and requests have not been recorded twice.');
            Helpers::redirect($this->returnPath($tab));
        }
        return $token;
    }

    private function returnPath(string $tab): string
    {
        try {
            $branch = SupplyInput::optionalId($_POST['return_branch'] ?? ($_POST['branch_id'] ?? null), 'Branch');
        } catch (\InvalidArgumentException) {
            $branch = null;
        }
        return '/supplies?tab=' . $tab . ($branch !== null ? '&branch_id=' . $branch : '');
    }

    private function flashFailure(\Throwable $error, string $fallback): void
    {
        if ($error instanceof \InvalidArgumentException || $error instanceof \DomainException) {
            Helpers::flash('danger', $error->getMessage());
            return;
        }
        error_log('Supply operation failed: ' . get_class($error));
        Helpers::flash('danger', $fallback);
    }

}
