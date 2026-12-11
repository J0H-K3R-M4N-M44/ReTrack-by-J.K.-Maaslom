<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\View;
use App\Models\QuoteModel;
use App\Models\ReceiptModel;
use App\Models\SupplyModel;
use App\Models\TicketModel;
use App\Services\AuditLogger;
use App\Services\SupplyService;

class TechnicianController
{
    private TicketModel $tickets;
    private QuoteModel $quotes;
    private ReceiptModel $receipts;

    public function __construct()
    {
        $this->tickets = new TicketModel();
        $this->quotes = new QuoteModel();
        $this->receipts = new ReceiptModel();
    }

    public function dashboard(): void
    {
        $user = Auth::requireRole(['technician']);
        $assigned = $this->tickets->listTickets([
            'branch_id' => (int) $user['branch_id'],
            'technician_id' => (int) $user['id'],
        ]);

        View::render('technician/dashboard', [
            'title' => 'Technician Bench',
            'tickets' => $assigned,
        ]);
    }

    public function showTicket(array $params): void
    {
        $user = Auth::requireRole(['technician', 'admin']);
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::flash('danger', 'Ticket not found.');
            Helpers::redirect('/technician');
        }
        Auth::assertBranchAccess((int) $ticket['branch_id']);

        $quote = $this->quotes->getLatestForTicket($ticketId);
        $quoteHistory = $this->quotes->listVersionsForTicket($ticketId, true);
        $receipt = $this->receipts->getLatestForTicket($ticketId);
        $notes = $this->tickets->getProgressNotes($ticketId, false);
        $messages = $this->tickets->getMessages($ticketId);
        $history = $this->tickets->getStatusHistory($ticketId);

        $supplyModel = new SupplyModel();
        $compatSupplies = $supplyModel->compatibleForBranchTicket((int) $ticket['branch_id'], $ticket);
        $ticketAllocations = $supplyModel->getTicketAllocations($ticketId);
        $ticketRequests = $supplyModel->listRequests((int) $ticket['branch_id'], null, $ticketId);

        View::render('technician/ticket', [
            'title' => 'Bench — ' . $ticket['ticket_code'],
            'ticket' => $ticket,
            'quote' => $quote,
            'quoteHistory' => $quoteHistory,
            'receipt' => $receipt,
            'notes' => $notes,
            'messages' => $messages,
            'history' => $history,
            'currentUser' => $user,
            'branchSupplies' => $compatSupplies['in_stock'],
            'outOfStockSupplies' => $compatSupplies['out_of_stock'],
            'ticketAllocations' => $ticketAllocations,
            'ticketRequests' => $ticketRequests,
            'supplyCategories' => SupplyModel::CATEGORIES,
        ]);
    }

    public function startDiagnosis(array $params): void
    {
        $user = Auth::requireRole(['technician']);
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::redirect('/technician');
        }
        Auth::assertBranchAccess((int) $ticket['branch_id']);
        if ($ticket['status'] !== 'Received') {
            Helpers::flash('warning', "Diagnosis can only start when status is 'Received' (current: {$ticket['status']}).");
            Helpers::redirect('/technician/ticket/' . $ticketId);
        }

        $this->tickets->changeStatus($ticketId, 'Diagnosing', 'Technician ' . $user['full_name'] . ' started diagnosis.');
        Helpers::flash('success', 'Status updated to Diagnosing.');
        Helpers::redirect('/technician/ticket/' . $ticketId);
    }

    public function submitQuote(array $params): void
    {
        $user = Auth::requireRole(['technician']);
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::redirect('/technician');
        }
        Auth::assertBranchAccess((int) $ticket['branch_id']);
        $latestQuote = $this->quotes->getLatestForTicket($ticketId);
        $canSubmitQuote = ($ticket['status'] === 'Diagnosing')
            || ($latestQuote && $latestQuote['status'] === 'Returned for Revision');
        if (!$canSubmitQuote) {
            Helpers::flash('warning', "Cannot submit a quote while ticket status is '{$ticket['status']}'.");
            Helpers::redirect('/technician/ticket/' . $ticketId);
        }

        $types = $_POST['item_type'] ?? [];
        $descs = $_POST['description'] ?? [];
        $qtys = $_POST['qty'] ?? [];
        $prices = $_POST['unit_price'] ?? [];
        $optionals = $_POST['is_optional'] ?? [];
        $supplyIds = $_POST['supply_id'] ?? [];
        $diagFee = max(0, (float) ($_POST['diagnostic_fee'] ?? Helpers::config('app.default_diagnostic_fee', 300)));

        $supplyModel = new SupplyModel();
        $items = [];
        $allowedTypes = ['Service', 'Part', 'Upgrade', 'Labor'];
        for ($i = 0; $i < count($descs); $i++) {
            $desc = trim((string) ($descs[$i] ?? ''));
            if ($desc === '') {
                continue;
            }
            $type = in_array($types[$i] ?? '', $allowedTypes, true) ? $types[$i] : 'Service';
            $rawSid = (string) ($supplyIds[$i] ?? '');
            $sid = (ctype_digit($rawSid) && (int) $rawSid > 0) ? (int) $rawSid : null;
            if ($sid !== null) {
                $sRow = $supplyModel->find($sid);
                if (!$sRow || empty($sRow['is_active']) || (int) $sRow['branch_id'] !== (int) $ticket['branch_id']) {
                    Helpers::flash('danger', 'Selected stock part is unavailable in your branch.');
                    Helpers::redirect('/technician/ticket/' . $ticketId);
                }
                if (!SupplyModel::isCompatibleWithTicket($sRow, $ticket)) {
                    Helpers::flash('danger', "Part '{$sRow['name']}' is not compatible with {$ticket['brand']} {$ticket['model']}.");
                    Helpers::redirect('/technician/ticket/' . $ticketId);
                }
            }
            $items[] = [
                'supply_id' => $sid,
                'item_type' => $type,
                'description' => $desc,
                'qty' => max(1, (int) ($qtys[$i] ?? 1)),
                'unit_price' => max(0, (float) ($prices[$i] ?? 0)),
                'is_optional' => !empty($optionals[$i]) ? 1 : 0,
            ];
        }

        if (empty($items)) {
            Helpers::flash('danger', 'Please add at least one quote line item.');
            Helpers::redirect('/technician/ticket/' . $ticketId);
        }

        $quoteId = $this->quotes->createQuote($ticketId, (int) $user['id'], $items, $diagFee);
        AuditLogger::log('QUOTE_SUBMITTED', 'quote', $quoteId, $ticketId, 'Technician submitted quote #' . $quoteId . ' for admin validation');
        $this->tickets->changeStatus($ticketId, 'Awaiting Admin Validation', 'Repair quote submitted for admin validation.');
        (new \App\Services\NotificationService())->notifyRole(
            'admin',
            null,
            'Quote Awaiting Validation: ' . $ticket['ticket_code'],
            sprintf('%s submitted a repair quote for %s %s (%s).', $user['full_name'], $ticket['brand'], $ticket['model'], $ticket['customer_name']),
            'staff_quote_submitted',
            $ticketId,
            '/admin/quotes'
        );

        Helpers::flash('success', 'Quote submitted for Admin Validation.');
        Helpers::redirect('/technician/ticket/' . $ticketId);
    }

    public function startRepair(array $params): void
    {
        $user = Auth::requireRole(['technician']);
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::redirect('/technician');
        }
        Auth::assertBranchAccess((int) $ticket['branch_id']);
        $latestQuote = $this->quotes->getLatestForTicket($ticketId);
        if (
            $ticket['status'] !== 'Awaiting Customer Approval'
            || !$latestQuote
            || $latestQuote['status'] !== 'Approved by Customer'
        ) {
            Helpers::flash('warning', 'Repair can only start after the customer approves the validated quote.');
            Helpers::redirect('/technician/ticket/' . $ticketId);
        }

        $this->tickets->markRepairStarted($ticketId);
        $this->tickets->changeStatus($ticketId, 'In Repair', 'Technician ' . $user['full_name'] . ' started repair.');
        Helpers::flash('success', 'Repair started! Start timestamp recorded.');
        Helpers::redirect('/technician/ticket/' . $ticketId);
    }

    public function toggleParts(array $params): void
    {
        Auth::requireRole(['technician']);
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::redirect('/technician');
        }
        Auth::assertBranchAccess((int) $ticket['branch_id']);

        $remarks = trim($_POST['remarks'] ?? '');
        if ($ticket['status'] === 'In Repair') {
            $this->tickets->changeStatus($ticketId, 'Waiting for Parts', $remarks ?: 'Waiting for replacement parts.');
            Helpers::flash('info', 'Ticket moved to Waiting for Parts.');
        } elseif ($ticket['status'] === 'Waiting for Parts') {
            $this->tickets->changeStatus($ticketId, 'In Repair', $remarks ?: 'Parts arrived; resumed repair.');
            Helpers::flash('success', 'Ticket resumed In Repair.');
        } else {
            Helpers::flash('warning', "Parts status toggle is only available during 'In Repair' or 'Waiting for Parts' (current: {$ticket['status']}).");
        }
        Helpers::redirect('/technician/ticket/' . $ticketId);
    }

    public function addProgressNote(array $params): void
    {
        $user = Auth::requireRole(['technician', 'admin']);
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::redirect('/technician');
        }
        Auth::assertBranchAccess((int) $ticket['branch_id']);

        $note = trim($_POST['note'] ?? '');
        if ($note === '') {
            Helpers::flash('danger', 'Progress note cannot be empty.');
            Helpers::redirect('/technician/ticket/' . $ticketId);
        }

        $this->tickets->addProgressNote($ticketId, (int) $user['id'], $note, true);
        Helpers::flash('success', 'Progress note posted (visible to customer).');
        Helpers::redirect('/technician/ticket/' . $ticketId);
    }

    public function finishRepaired(array $params): void
    {
        $user = Auth::requireRole(['technician']);
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::redirect('/technician');
        }
        Auth::assertBranchAccess((int) $ticket['branch_id']);
        if (!in_array($ticket['status'], ['In Repair', 'Waiting for Parts'], true)) {
            Helpers::flash('warning', "Final receipt can only be submitted while status is 'In Repair' or 'Waiting for Parts' (current: {$ticket['status']}).");
            Helpers::redirect('/technician/ticket/' . $ticketId);
        }

        $types = $_POST['item_type'] ?? [];
        $descs = $_POST['description'] ?? [];
        $qtys = $_POST['qty'] ?? [];
        $prices = $_POST['unit_price'] ?? [];
        $supplyIds = $_POST['supply_id'] ?? [];
        $notes = trim($_POST['receipt_notes'] ?? '');

        $supplyModel = new SupplyModel();
        $items = [];
        $allowedTypes = ['Service', 'Part', 'Upgrade', 'Labor'];
        for ($i = 0; $i < count($descs); $i++) {
            $desc = trim((string) ($descs[$i] ?? ''));
            if ($desc === '') {
                continue;
            }
            $type = in_array($types[$i] ?? '', $allowedTypes, true) ? $types[$i] : 'Service';
            $rawSid = (string) ($supplyIds[$i] ?? '');
            $sid = (ctype_digit($rawSid) && (int) $rawSid > 0) ? (int) $rawSid : null;
            if ($sid !== null) {
                $sRow = $supplyModel->find($sid);
                if (!$sRow || empty($sRow['is_active']) || (int) $sRow['branch_id'] !== (int) $ticket['branch_id']) {
                    Helpers::flash('danger', 'Selected stock part is unavailable in your branch.');
                    Helpers::redirect('/technician/ticket/' . $ticketId);
                }
                if (!SupplyModel::isCompatibleWithTicket($sRow, $ticket)) {
                    Helpers::flash('danger', "Part '{$sRow['name']}' is not compatible with {$ticket['brand']} {$ticket['model']}.");
                    Helpers::redirect('/technician/ticket/' . $ticketId);
                }
            }
            $items[] = [
                'supply_id' => $sid,
                'item_type' => $type,
                'description' => $desc,
                'qty' => max(1, (int) ($qtys[$i] ?? 1)),
                'unit_price' => max(0, (float) ($prices[$i] ?? 0)),
            ];
        }

        if (empty($items)) {
            Helpers::flash('danger', 'Please include actual items/labor used in the final receipt.');
            Helpers::redirect('/technician/ticket/' . $ticketId);
        }

        $quote = $this->quotes->getLatestForTicket($ticketId);
        $quoteId = $quote ? (int) $quote['id'] : null;
        $approvedTotal = $quote ? (float) $quote['approved_total'] : 0.0;

        $receiptId = $this->receipts->createReceipt($ticketId, $quoteId, (int) $user['id'], $items, $notes, $approvedTotal);
        try {
            (new SupplyService())->consumeForTicketReceipt($ticketId, $receiptId, (int) $user['id']);
        } catch (\Throwable $e) {
            // Roll back the receipt record if branch stock is insufficient
            \App\Core\Database::getConnection()->prepare('DELETE FROM receipts WHERE id = :id')->execute(['id' => $receiptId]);
            Helpers::flash('danger', $e->getMessage());
            Helpers::redirect('/technician/ticket/' . $ticketId);
        }
        $this->tickets->markRepairCompleted($ticketId);
        AuditLogger::log('RECEIPT_SUBMITTED', 'receipt', $receiptId, $ticketId, 'Technician submitted final receipt #' . $receiptId);
        $this->tickets->changeStatus($ticketId, 'Repaired - For Validation', 'Repair completed; final receipt submitted for cashier validation.');
        (new \App\Services\NotificationService())->notifyRole(
            'cashier',
            (int) $ticket['branch_id'],
            'Ready for Receipt Validation: ' . $ticket['ticket_code'],
            sprintf('%s completed repair on %s %s. Please validate the final receipt and invoice the customer.', $user['full_name'], $ticket['brand'], $ticket['model']),
            'staff_repaired_validation',
            $ticketId,
            '/cashier/ticket/' . $ticketId
        );

        Helpers::flash('success', 'Repair marked completed! Final receipt sent to Cashier for validation.');
        Helpers::redirect('/technician/ticket/' . $ticketId);
    }

    public function markUnrepairable(array $params): void
    {
        Auth::requireRole(['technician']);
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::redirect('/technician');
        }
        Auth::assertBranchAccess((int) $ticket['branch_id']);
        if (!in_array($ticket['status'], ['Diagnosing', 'Awaiting Admin Validation', 'Awaiting Customer Approval', 'In Repair', 'Waiting for Parts'], true)) {
            Helpers::flash('warning', "Cannot mark ticket unrepairable from status '{$ticket['status']}'.");
            Helpers::redirect('/technician/ticket/' . $ticketId);
        }

        $reason = trim($_POST['unrepairable_reason'] ?? '');
        if ($reason === '') {
            Helpers::flash('danger', 'Please enter the technical reason why the device is unrepairable.');
            Helpers::redirect('/technician/ticket/' . $ticketId);
        }

        $diagFee = (float) Helpers::config('app.default_diagnostic_fee', 300);
        $this->tickets->markUnrepairable($ticketId, $reason, $diagFee);
        (new SupplyService())->releaseTicketReservations($ticketId, null, 'Device marked unrepairable');
        $this->tickets->changeStatus($ticketId, 'Unrepairable - Ready for Return', 'Unrepairable: ' . $reason);

        Helpers::flash('warning', 'Ticket marked Unrepairable - Ready for Return.');
        Helpers::redirect('/technician/ticket/' . $ticketId);
    }
}
