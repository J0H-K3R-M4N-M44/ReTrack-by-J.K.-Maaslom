<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Helpers;
use App\Core\View;
use App\Models\BranchModel;
use App\Models\InvoiceModel;
use App\Models\QuoteModel;
use App\Models\TicketModel;
use App\Models\UserModel;
use App\Services\AuditLogger;
use App\Services\BoardUndo;
use App\Services\NotificationService;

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
        $selectedBranch = $this->selectedBranch($user);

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
        $selectedBranch = $this->selectedBranch($user);

        $payload = $this->buildBoardPayload($user, $selectedBranch);
        if (isset($_SERVER['HTTP_X_BOARD_BLOCKS'])) {
            $payload = \App\Services\BoardFeed::encode($payload, $_SERVER['HTTP_X_BOARD_BLOCKS']);
        }
        Helpers::json($payload);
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
        Csrf::verifyOrFail();
        $ticketId = (int) ($params['id'] ?? 0);
        $targetStatus = is_string($_POST['status'] ?? null) ? trim($_POST['status']) : '';
        $isUndo = !empty($_POST['undo']);
        if (!in_array($targetStatus, Helpers::allStatuses(), true)) {
            Helpers::json(['error' => 'Invalid status.'], 422);
        }
        $remarks = $isUndo ? 'Reverted status change from board.' : ($_POST['remarks'] ?? 'Updated from Status Board.');
        if (!is_string($remarks) || mb_strlen(trim($remarks)) > 2000) {
            Helpers::json(['error' => 'Remarks must be at most 2000 characters.'], 422);
        }
        $remarks = trim($remarks);
        $pdo = Database::getConnection();
        $undoToken = null;
        $pdo->beginTransaction();
        try {
            // Use the same parent-row lock as quote approval, receipt consumption, and payment.
            $ticket = $this->lockAccessibleTicket($ticketId, $user);
            if ($isUndo) {
                $undo = BoardUndo::lookup($_POST['undo_token'] ?? null, $user, $ticket, $targetStatus, $this->boardFingerprint($ticketId));
                if ($undo === null) {
                    throw new \DomainException('This board change can no longer be undone. Refresh the ticket to review its latest state.', 409);
                }
                $pdo->prepare('UPDATE tickets SET repair_started_at = :started WHERE id = :id')
                    ->execute(['started' => $undo['repair_started_at'], 'id' => $ticketId]);
            } else {
                if (!in_array($targetStatus, $this->allowedTransitionsFor($ticket, $user), true)) {
                    [$reason, $httpCode] = $this->explainBlockedTransition($ticket, $targetStatus, $user);
                    throw new \DomainException($reason, $httpCode);
                }
                if (($_POST['expected_status'] ?? null) !== $ticket['status']) {
                    throw new \DomainException('The ticket changed since this board was loaded. Refresh it before moving it again.', 409);
                }
                if ($targetStatus === 'In Repair') {
                    $this->tickets->markRepairStarted($ticketId);
                }
            }
            $this->tickets->changeStatus($ticketId, $targetStatus, $remarks, null, false);
            $updated = $this->tickets->findFullById($ticketId);
            $fingerprint = $isUndo ? null : $this->boardFingerprint($ticketId);
            $pdo->commit();
            if ($isUndo) {
                BoardUndo::consume($_POST['undo_token']);
            } else {
                $undoToken = BoardUndo::issue($user, $ticket, $targetStatus, $fingerprint);
            }
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($error instanceof \DomainException) {
                Helpers::json(['error' => $error->getMessage()], (int) $error->getCode());
            }
            error_log('Board status update failed: ' . get_class($error));
            Helpers::json(['error' => 'The status change could not be saved. Refresh the board and try again.'], 500);
        }
        // A notification failure must never turn a committed move into a retryable failure.
        $warning = null;
        try {
            (new NotificationService())->notifyStatusChange($updated, $targetStatus, $remarks);
        } catch (\Throwable $error) {
            error_log('Board status notification failed: ' . get_class($error));
            $warning = 'Status saved; notification delivery could not be confirmed.';
        }
        Helpers::json([
            'ok' => true,
            'ticket' => $this->shapeTicket($updated, $user),
            'undo_token' => $undoToken,
            'warning' => $warning,
        ]);
    }

    /**
     * POST /api/board/ticket/{id}/note — quick progress note from card or drawer.
     */
    public function apiAddNote(array $params): void
    {
        $user = Auth::requireRole(['admin', 'cashier', 'technician']);
        Csrf::verifyOrFail();
        $ticketId = (int) ($params['id'] ?? 0);
        $note = is_string($_POST['note'] ?? null) ? trim($_POST['note']) : '';
        if ($note === '' || mb_strlen($note) > 5000) {
            Helpers::json(['error' => 'Enter a note of 1 to 5000 characters.'], 422);
        }
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $this->lockAccessibleTicket($ticketId, $user);
            $this->tickets->addProgressNote($ticketId, (int) $user['id'], $note, true);
            $pdo->commit();
        } catch (\Throwable $error) {
            $this->writeFailure($error, 'The progress note could not be saved.');
        }
        Helpers::json(['ok' => true, 'note' => [
            'author_name' => $user['full_name'], 'note' => $note, 'created_at' => date('Y-m-d H:i:s'),
        ]]);
    }

    /** POST /api/board/ticket/{id}/assign — active same-branch technician assignment. */
    public function apiAssignTech(array $params): void
    {
        $user = Auth::requireRole(['admin', 'cashier']);
        Csrf::verifyOrFail();
        $ticketId = (int) ($params['id'] ?? 0);
        $techId = filter_var($_POST['technician_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($techId === false) Helpers::json(['error' => 'Select a valid technician.'], 422);
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $ticket = $this->lockAccessibleTicket($ticketId, $user);
            $techQuery = $pdo->prepare('SELECT * FROM users WHERE id = :id FOR UPDATE');
            $techQuery->execute(['id' => $techId]);
            $tech = $techQuery->fetch();
            if (!$tech || !(int) $tech['is_active'] || $tech['role'] !== 'technician'
                || (int) $tech['branch_id'] !== (int) $ticket['branch_id']) {
                throw new \DomainException('Select an active technician from the ticket branch.', 422);
            }
            $changed = (int) ($ticket['technician_id'] ?? 0) !== $techId;
            if ($changed) {
                $pdo->prepare('UPDATE tickets SET technician_id = :tech, updated_at = NOW() WHERE id = :id')
                    ->execute(['tech' => $techId, 'id' => $ticketId]);
                AuditLogger::log('TECHNICIAN_ASSIGNED', 'ticket', $ticketId, $ticketId, 'Assigned technician user #' . $techId);
            }
            $updated = $this->tickets->findFullById($ticketId);
            $pdo->commit();
        } catch (\Throwable $error) {
            $this->writeFailure($error, 'The technician assignment could not be saved.');
        }
        $warning = null;
        if ($changed) {
            try {
                (new NotificationService())->notifyStaff($tech, 'New Ticket Assigned: ' . $updated['ticket_code'],
                    sprintf('You have been assigned ticket %s (%s %s) for %s.', $updated['ticket_code'], $updated['brand'], $updated['model'], $updated['customer_name']),
                    'staff_ticket_assigned', $ticketId, '/technician/ticket/' . $ticketId);
            } catch (\Throwable $error) {
                error_log('Board assignment notification failed: ' . get_class($error));
                $warning = 'Assignment saved; notification delivery could not be confirmed.';
            }
        }
        Helpers::json(['ok' => true, 'ticket' => $this->shapeTicket($updated, $user), 'warning' => $warning]);
    }

    private function lockAccessibleTicket(int $ticketId, array $user): array
    {
        $lock = Database::getConnection()->prepare('SELECT * FROM tickets WHERE id = :id FOR UPDATE');
        $lock->execute(['id' => $ticketId]);
        $ticket = $lock->fetch();
        if (!$ticket) throw new \DomainException('Ticket not found.', 404);
        if ($user['role'] !== 'admin' && ((int) ($user['branch_id'] ?? 0) <= 0
            || (int) $ticket['branch_id'] !== (int) $user['branch_id'])) {
            throw new \DomainException('Forbidden: ticket belongs to another branch.', 403);
        }
        return $ticket;
    }

    private function writeFailure(\Throwable $error, string $message): never
    {
        $pdo = Database::getConnection();
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($error instanceof \DomainException) {
            Helpers::json(['error' => $error->getMessage()], (int) $error->getCode());
        }
        error_log('Board write failed: ' . get_class($error));
        Helpers::json(['error' => $message], 500);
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

    private function selectedBranch(array $user): ?int
    {
        $value = $user['role'] === 'admin' ? ($_GET['branch_id'] ?? null) : ($user['branch_id'] ?? null);
        if ($user['role'] === 'admin' && ($value === null || $value === '')) {
            return null;
        }
        $branchId = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($branchId === false || !$this->branches->find($branchId)) {
            Helpers::json(['error' => $user['role'] === 'admin' ? 'Select a valid branch.' : 'Your account needs an assigned branch.'], $user['role'] === 'admin' ? 422 : 403);
        }
        return $branchId;
    }

    /** Exact row/event identity catches downstream writes even within the same second. */
    private function boardFingerprint(int $ticketId): string
    {
        $pdo = Database::getConnection();
        $snapshot = [];
        foreach (['tickets', 'quotes', 'receipts', 'invoices', 'payments', 'ticket_part_allocations'] as $table) {
            $key = $table === 'tickets' ? 'id' : 'ticket_id';
            $query = $pdo->prepare("SELECT * FROM {$table} WHERE {$key} = :id ORDER BY id");
            $query->execute(['id' => $ticketId]);
            $snapshot[$table] = $query->fetchAll();
        }
        foreach (['ticket_events', 'audit_logs'] as $table) {
            $query = $pdo->prepare("SELECT COALESCE(MAX(id), 0) FROM {$table} WHERE ticket_id = :id");
            $query->execute(['id' => $ticketId]);
            $snapshot[$table] = (int) $query->fetchColumn();
        }
        return hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR));
    }

    /**
     * Shape a ticket record with role-aware urgency, ownership, and allowed workflow transitions.
     */
    private function shapeTicket(array $t, array $user): array
    {
        if (!array_key_exists('payment_status', $t)) {
            $invoice = $this->invoices->findByTicketId((int) $t['id']);
            $t['payment_status'] = $invoice['payment_status'] ?? null;
            $t['invoice_id'] = $invoice['id'] ?? null;
        }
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
        $quoteStatus = array_key_exists('quote_status', $ticket)
            ? $ticket['quote_status']
            : ($this->quotes->getLatestForTicket((int) $ticket['id'])['status'] ?? null);

        $invRow = array_key_exists('payment_status', $ticket)
            ? ['payment_status' => $ticket['payment_status'], 'id' => $ticket['invoice_id'] ?? null]
            : $this->invoices->findByTicketId((int) $ticket['id']);
        $isPaid = $invRow && ($invRow['payment_status'] ?? '') === 'Paid';
        $hasUnpaidInv = $invRow && !empty($invRow['id']) && !$isPaid;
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
