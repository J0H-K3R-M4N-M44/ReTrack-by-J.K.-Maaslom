<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\View;
use App\Models\BranchModel;
use App\Models\InvoiceModel;
use App\Models\QuoteModel;
use App\Models\TicketModel;
use App\Models\UserModel;

class BoardController
{
    private TicketModel $tickets;
    private BranchModel $branches;
    private UserModel $users;
    private QuoteModel $quotes;
    private InvoiceModel $invoices;

    public function __construct()
    {
        $this->tickets = new TicketModel();
        $this->branches = new BranchModel();
        $this->users = new UserModel();
        $this->quotes = new QuoteModel();
        $this->invoices = new InvoiceModel();
    }

    /**
     * Render the interactive multi-role dashboard (/board).
     */
    public function index(): void
    {
        $user = Auth::requireRole(['admin', 'cashier', 'technician']);
        $selectedBranch = $user['role'] === 'admin'
            ? (!empty($_GET['branch_id']) ? (int) $_GET['branch_id'] : null)
            : (int) $user['branch_id'];

        $branches = $user['role'] === 'admin' ? $this->branches->all() : [];
        $payload = $this->buildBoardPayload($user, $selectedBranch);

        View::render('shared/board', [
            'title' => 'Status Board',
            'currentUser' => $user,
            'branches' => $branches,
            'selectedBranch' => $selectedBranch,
            'initialPayload' => $payload,
        ]);
    }

    /**
     * GET /api/board/tickets — live JSON feed for auto-refresh & optimistic sync.
     */
    public function apiTickets(): void
    {
        $user = Auth::requireRole(['admin', 'cashier', 'technician']);
        $selectedBranch = $user['role'] === 'admin'
            ? (!empty($_GET['branch_id']) ? (int) $_GET['branch_id'] : null)
            : (int) $user['branch_id'];

        Helpers::json($this->buildBoardPayload($user, $selectedBranch));
    }

    /**
     * GET /api/board/ticket/{id} — details, timeline, notes, quote/invoice for the slide-over Drawer.
     */
    public function apiTicketDetail(array $params): void
    {
        $user = Auth::requireRole(['admin', 'cashier', 'technician']);
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::json(['error' => 'Ticket not found'], 404);
        }
        if ($user['role'] !== 'admin' && (int) $ticket['branch_id'] !== (int) $user['branch_id']) {
            Helpers::json(['error' => 'Forbidden'], 403);
        }

        $quote = $this->quotes->getLatestForTicket($ticketId);
        $invoice = $this->invoices->findByTicketId($ticketId);
        $history = $this->tickets->getStatusHistory($ticketId);
        $notes = $this->tickets->getProgressNotes($ticketId, false);
        $branchTechs = $this->users->techniciansByBranch((int) $ticket['branch_id']);

        Helpers::json([
            'ticket' => $this->shapeTicket($ticket, $user),
            'raw' => [
                'serial_imei' => $ticket['serial_imei'],
                'accessories' => $ticket['accessories'],
                'reported_issue' => $ticket['reported_issue'],
                'intake_type' => $ticket['intake_type'],
                'customer_contact' => $ticket['customer_contact'],
                'customer_email' => $ticket['customer_email'],
                'unrepairable_reason' => $ticket['unrepairable_reason'],
                'release_method' => $ticket['release_method'],
                'delivery_courier' => $ticket['delivery_courier'],
                'delivery_tracking_no' => $ticket['delivery_tracking_no'],
                'created_at' => $ticket['created_at'],
            ],
            'quote' => $quote ? [
                'id' => (int) $quote['id'],
                'version' => (int) $quote['version'],
                'status' => $quote['status'],
                'subtotal' => (float) $quote['subtotal'],
                'approved_total' => (float) $quote['approved_total'],
            ] : null,
            'invoice' => $invoice ? [
                'invoice_number' => $invoice['invoice_number'],
                'total_amount' => (float) $invoice['total_amount'],
                'amount_paid' => (float) $invoice['amount_paid'],
                'payment_status' => $invoice['payment_status'],
            ] : null,
            'history' => $history,
            'notes' => $notes,
            'technicians' => $branchTechs,
        ]);
    }

    /**
     * POST /api/board/ticket/{id}/status — role-validated transition (also supports Undo revert).
     */
    public function apiTransitionStatus(array $params): void
    {
        $user = Auth::requireRole(['admin', 'cashier', 'technician']);
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::json(['error' => 'Ticket not found'], 404);
        }
        if ($user['role'] !== 'admin' && (int) $ticket['branch_id'] !== (int) $user['branch_id']) {
            Helpers::json(['error' => 'Forbidden: ticket belongs to another branch.'], 403);
        }

        $targetStatus = trim((string) ($_POST['status'] ?? ''));
        $isUndo = !empty($_POST['undo']);
        $allStatuses = Helpers::allStatuses();

        if (!in_array($targetStatus, $allStatuses, true)) {
            Helpers::json(['error' => 'Invalid status.'], 422);
        }

        $allowed = $this->allowedTransitionsFor($ticket, $user);
        $validUndo = false;
        $pdo = \App\Core\Database::getConnection();
        if ($isUndo) {
            $hSt = $pdo->prepare(
                'SELECT old_status, new_status, changed_by_user_id, created_at
                 FROM ticket_status_history
                 WHERE ticket_id = :tid
                 ORDER BY id DESC LIMIT 1'
            );
            $hSt->execute(['tid' => $ticketId]);
            $lastH = $hSt->fetch();
            $noDownstreamChanges = true;
            if ($lastH) {
                $chk = $pdo->prepare(
                    'SELECT (SELECT COUNT(*) FROM receipts WHERE ticket_id = :t1 AND created_at > :d1)
                          + (SELECT COUNT(*) FROM invoices WHERE ticket_id = :t2 AND created_at > :d2)
                          + (SELECT COUNT(*) FROM quotes WHERE ticket_id = :t3 AND created_at > :d3)'
                );
                $chk->execute([
                    't1' => $ticketId, 'd1' => $lastH['created_at'],
                    't2' => $ticketId, 'd2' => $lastH['created_at'],
                    't3' => $ticketId, 'd3' => $lastH['created_at'],
                ]);
                $noDownstreamChanges = ((int) $chk->fetchColumn()) === 0;
            }
            $validUndo = $lastH
                && $noDownstreamChanges
                && $lastH['new_status'] === $ticket['status']
                && $lastH['old_status'] === $targetStatus
                && (int) ($lastH['changed_by_user_id'] ?? 0) === (int) $user['id']
                && (time() - strtotime((string) $lastH['created_at'])) <= 120;
        }
        if (!$validUndo && !in_array($targetStatus, $allowed, true)) {
            [$reason, $httpCode] = $this->explainBlockedTransition($ticket, $targetStatus, $user);
            Helpers::json(['error' => $reason], $httpCode);
        }

        if ($targetStatus === 'In Repair') {
            $this->tickets->markRepairStarted($ticketId);
        }

        $remarks = $isUndo
            ? 'Reverted status change from board.'
            : trim((string) ($_POST['remarks'] ?? 'Updated from Status Board.'));

        $this->tickets->changeStatus($ticketId, $targetStatus, $remarks);
        $updated = $this->tickets->findFullById($ticketId);

        Helpers::json([
            'ok' => true,
            'ticket' => $this->shapeTicket($updated, $user),
        ]);
    }

    /**
     * POST /api/board/ticket/{id}/note — quick progress note from card or drawer.
     */
    public function apiAddNote(array $params): void
    {
        $user = Auth::requireRole(['admin', 'cashier', 'technician']);
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::json(['error' => 'Ticket not found'], 404);
        }
        if ($user['role'] !== 'admin' && (int) $ticket['branch_id'] !== (int) $user['branch_id']) {
            Helpers::json(['error' => 'Forbidden'], 403);
        }

        $note = trim((string) ($_POST['note'] ?? ''));
        if ($note === '') {
            Helpers::json(['error' => 'Note cannot be empty.'], 422);
        }

        $this->tickets->addProgressNote($ticketId, (int) $user['id'], $note, true);
        Helpers::json([
            'ok' => true,
            'note' => [
                'author_name' => $user['full_name'],
                'note' => $note,
                'created_at' => date('Y-m-d H:i:s'),
            ],
        ]);
    }

    /**
     * POST /api/board/ticket/{id}/assign — quick technician assignment (Cashier / Admin).
     */
    public function apiAssignTech(array $params): void
    {
        $user = Auth::requireRole(['admin', 'cashier']);
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::json(['error' => 'Ticket not found'], 404);
        }
        if ($user['role'] !== 'admin' && (int) $ticket['branch_id'] !== (int) $user['branch_id']) {
            Helpers::json(['error' => 'Forbidden'], 403);
        }

        $techId = (int) ($_POST['technician_id'] ?? 0);
        $tech = $this->users->find($techId);
        if (!$tech || $tech['role'] !== 'technician' || (int) $tech['branch_id'] !== (int) $ticket['branch_id']) {
            Helpers::json(['error' => 'Selected technician must belong to the ticket branch.'], 422);
        }

        $this->tickets->assignTechnician($ticketId, $techId);
        $updated = $this->tickets->findFullById($ticketId);

        Helpers::json([
            'ok' => true,
            'ticket' => $this->shapeTicket($updated, $user),
        ]);
    }

    private function buildBoardPayload(array $user, ?int $selectedBranch): array
    {
        $rawTickets = $this->tickets->listTickets(['branch_id' => $selectedBranch]);
        $shaped = [];
        $deviceTypes = [];

        foreach ($rawTickets as $t) {
            $item = $this->shapeTicket($t, $user);
            $shaped[] = $item;
            if (!empty($t['device_type'])) {
                $deviceTypes[$t['device_type']] = true;
            }
        }

        ksort($deviceTypes);

        return [
            'server_time' => date('c'),
            'role' => $user['role'],
            'user_id' => (int) $user['id'],
            'can_view_multi_branch' => $user['role'] === 'admin' && $selectedBranch === null,
            'selected_branch' => $selectedBranch,
            'stages' => Helpers::allStatuses(),
            'device_types' => array_keys($deviceTypes),
            'tickets' => $shaped,
        ];
    }

    /**
     * Shape a ticket record with role-aware urgency, ownership, and allowed workflow transitions.
     */
    private function shapeTicket(array $t, array $user): array
    {
        $role = $user['role'];
        $uid = (int) $user['id'];
        $status = $t['status'];
        $isTerminal = $status === 'Released';

        $updatedTs = strtotime((string) ($t['updated_at'] ?? $t['created_at'])) ?: time();
        $ageHours = max(0, (int) floor((time() - $updatedTs) / 3600));
        // Flag overdue/stuck if sitting > 48h in an active stage (or > 72h in Waiting for Parts)
        $stuckThreshold = $status === 'Waiting for Parts' ? 72 : 48;
        $isOverdue = !$isTerminal && $ageHours >= $stuckThreshold;

        $isMine = false;
        if ($role === 'technician') {
            $isMine = (int) ($t['technician_id'] ?? 0) === $uid;
        } elseif ($role === 'cashier') {
            $isMine = (int) ($t['cashier_id'] ?? 0) === $uid || (int) ($t['release_handler_id'] ?? 0) === $uid;
        } elseif ($role === 'admin') {
            $isMine = (int) ($t['release_handler_id'] ?? 0) === $uid;
        }

        // Role-tuned "Needs my action" signal
        $needsAction = false;
        if ($role === 'technician') {
            $needsAction = $isMine && in_array($status, ['Received', 'Diagnosing', 'In Repair', 'Waiting for Parts'], true);
        } elseif ($role === 'admin') {
            $needsAction = in_array($status, ['Awaiting Admin Validation', 'Repaired - For Validation'], true);
        } elseif ($role === 'cashier') {
            $needsAction = in_array($status, [
                'Received',
                'Repaired - For Validation',
                'Ready for Pickup',
                'Denied - Ready for Return',
                'Unrepairable - Ready for Return',
                'Quote Expired',
            ], true) && empty($t['technician_id']) || in_array($status, [
                'Repaired - For Validation',
                'Ready for Pickup',
                'Denied - Ready for Return',
                'Unrepairable - Ready for Return',
                'Quote Expired',
            ], true);
        }

        $techName = $t['technician_name'] ?? '';
        $initials = '—';
        if ($techName !== '') {
            $parts = preg_split('/\s+/', trim($techName));
            $initials = strtoupper(substr($parts[0] ?? '', 0, 1) . substr($parts[1] ?? '', 0, 1));
        }

        $openUrl = $role === 'technician'
            ? Helpers::url('/technician/ticket/' . $t['id'])
            : Helpers::url('/cashier/ticket/' . $t['id']);

        return [
            'id' => (int) $t['id'],
            'ticket_code' => $t['ticket_code'],
            'customer_name' => $t['customer_name'],
            'device_type' => $t['device_type'],
            'device_label' => trim($t['brand'] . ' ' . $t['model']),
            'status' => $status,
            'branch_id' => (int) $t['branch_id'],
            'branch_code' => $t['branch_code'],
            'branch_name' => $t['branch_name'],
            'technician_id' => $t['technician_id'] ? (int) $t['technician_id'] : null,
            'technician_name' => $techName ?: 'Unassigned',
            'technician_initials' => $initials,
            'payment_status' => $t['payment_status'] ?? 'Unpaid',
            'repair_started_at' => $t['repair_started_at'],
            'updated_at' => $t['updated_at'],
            'age_hours' => $ageHours,
            'is_overdue' => $isOverdue,
            'is_mine' => $isMine,
            'needs_action' => $needsAction,
            'allowed_next_statuses' => $this->allowedTransitionsFor($t, $user),
            'open_url' => $openUrl,
        ];
    }

    /**
     * Workflow transition rules per role for drag-and-drop & quick-advance actions.
     * Excludes transitions requiring structured forms (quote review, final receipt + stock consumption, courier tracking).
     */
    private function allowedTransitionsFor(array $ticket, array $user): array
    {
        $role = $user['role'];
        $status = $ticket['status'];
        $quoteStatus = $ticket['quote_status'] ?? ($this->quotes->getLatestForTicket((int) $ticket['id'])['status'] ?? null);

        $invRow = array_key_exists('payment_status', $ticket)
            ? ['payment_status' => $ticket['payment_status'], 'id' => $ticket['invoice_id'] ?? null]
            : $this->invoices->findByTicketId((int) $ticket['id']);
        $isPaid = $invRow && ($invRow['payment_status'] ?? '') === 'Paid';
        $hasUnpaidInv = $invRow && !empty($invRow['id'] ?? true) && ($invRow['payment_status'] ?? 'Unpaid') !== 'Paid';
        $hasUnpaidDiagFee = (float) ($ticket['diagnostic_fee'] ?? 0) > 0.009 && !$isPaid;

        if ($role === 'technician') {
            return match ($status) {
                'Received' => ['Diagnosing'],
                'Awaiting Customer Approval' => ($quoteStatus === 'Approved by Customer') ? ['In Repair'] : [],
                'In Repair' => ['Waiting for Parts'],
                'Waiting for Parts' => ['In Repair'],
                default => [],
            };
        }

        if ($role === 'cashier') {
            return match ($status) {
                'Repaired - For Validation' => $isPaid ? ['Ready for Pickup'] : [],
                'Unrepairable - Ready for Return', 'Denied - Ready for Return', 'Quote Expired' => (!$hasUnpaidInv && !$hasUnpaidDiagFee) ? ['Ready for Pickup'] : [],
                default => [],
            };
        }

        if ($role === 'admin') {
            return match ($status) {
                'Repaired - For Validation' => $isPaid ? ['Ready for Pickup'] : [],
                'Unrepairable - Ready for Return', 'Denied - Ready for Return', 'Quote Expired' => (!$hasUnpaidInv && !$hasUnpaidDiagFee) ? ['Ready for Pickup'] : [],
                default => [],
            };
        }

        return [];
    }

    /**
     * @return array{0: string, 1: int} [message, httpStatus] (409 for workflow precondition conflicts, 403 for role restrictions)
     */
    private function explainBlockedTransition(array $ticket, string $targetStatus, array $user): array
    {
        $status = $ticket['status'];
        if ($status === 'Awaiting Customer Approval' && $targetStatus === 'In Repair') {
            return ['Cannot start repair until the customer approves the validated quote.', 409];
        }
        if ($targetStatus === 'Repaired - For Validation') {
            return ['Open the Technician ticket workspace to submit the final receipt and consume parts before finishing repair.', 409];
        }
        if ($status === 'Awaiting Admin Validation') {
            return ['Quote approval or return must be performed from Admin -> Quotes so quote history and expiry timers stay synchronized.', 409];
        }
        if ($targetStatus === 'Ready for Pickup') {
            return ['Record full payment (Paid) in Cashier Cash Desk before moving this ticket to Ready for Pickup.', 409];
        }
        if ($targetStatus === 'Out for Delivery' || $targetStatus === 'Unrepairable - Ready for Return') {
            return ["Open the ticket workspace to enter required details before moving to '{$targetStatus}'.", 409];
        }
        return ["Your role ({$user['role']}) cannot move this ticket directly from '{$status}' to '{$targetStatus}'.", 403];
    }
}
