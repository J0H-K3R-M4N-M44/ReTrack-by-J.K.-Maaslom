<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\View;
use App\Models\InvoiceModel;
use App\Models\QuoteModel;
use App\Models\TicketModel;
use App\Services\AuditLogger;

class CustomerController
{
    private TicketModel $tickets;
    private QuoteModel $quotes;
    private InvoiceModel $invoices;

    public function __construct()
    {
        $this->tickets = new TicketModel();
        $this->quotes = new QuoteModel();
        $this->invoices = new InvoiceModel();
    }

    /**
     * Public homepage & QR landing (/ or /track?code=XXXXX).
     * QR pre-fills Ticket Code; Portal PIN is still required.
     */
    public function home(): void
    {
        $prefillCode = strtoupper(preg_replace('/[^A-Fa-f0-9]/', '', $_GET['code'] ?? ''));
        View::render('customer/home', [
            'title' => 'RepairTrack — Precision Device Repair Tracking',
            'prefillCode' => $prefillCode,
        ], null);
    }

    /**
     * Authenticate Customer using Ticket Code + Portal PIN with 15-min lockout after 5 failures.
     */
    public function verifyPortal(): void
    {
        $code = strtoupper(trim($_POST['ticket_code'] ?? ''));
        $pin = trim($_POST['portal_pin'] ?? '');
        $ip = Helpers::clientIp();

        if ($code === '' || $pin === '') {
            Helpers::flash('danger', 'Please enter both your Ticket Code and 4-digit Portal PIN.');
            Helpers::redirect('/track?code=' . urlencode($code));
        }

        $lockSeconds = Auth::checkPortalLockout($code, $ip);
        if ($lockSeconds > 0) {
            $mins = (int) ceil($lockSeconds / 60);
            Helpers::flash('danger', "Too many failed attempts for ticket {$code}. Portal locked for {$mins} more minute(s).");
            Helpers::redirect('/track?code=' . urlencode($code));
        }

        $ticket = $this->tickets->findFullByCode($code);
        if (!$ticket || !hash_equals((string) $ticket['portal_pin'], $pin)) {
            $res = Auth::recordPortalFailure($code, $ip);
            if ($res['locked']) {
                Helpers::flash('danger', '5 failed attempts reached. This ticket portal is locked for 15 minutes.');
            } else {
                $left = Auth::MAX_PORTAL_ATTEMPTS - $res['attempts'];
                Helpers::flash('danger', "Invalid Ticket Code or Portal PIN. ({$left} attempt(s) remaining before 15-minute lockout.)");
            }
            Helpers::redirect('/track?code=' . urlencode($code));
        }

        Auth::clearPortalFailures($code, $ip);
        Auth::loginCustomerTicket($ticket);
        AuditLogger::log('CUSTOMER_PORTAL_LOGIN', 'ticket', (int) $ticket['id'], (int) $ticket['id'], 'Customer verified ticket ' . $code);
        Helpers::redirect('/portal/ticket');
    }

    public function logoutPortal(): void
    {
        Auth::logoutCustomer();
        Helpers::flash('info', 'You have exited the ticket portal.');
        Helpers::redirect('/');
    }

    /**
     * Customer Ticket View — strictly scoped to Auth::customerTicketId().
     */
    public function showTicket(): void
    {
        $ticketId = Auth::customerTicketId();
        if (!$ticketId) {
            Helpers::flash('warning', 'Please enter your Ticket Code and Portal PIN to view your repair.');
            Helpers::redirect('/');
        }

        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Auth::logoutCustomer();
            Helpers::redirect('/');
        }

        $history = $this->tickets->getStatusHistory($ticketId);
        $quote = $this->quotes->getLatestForTicket($ticketId);
        $allCustomerVisible = $this->quotes->listVersionsForTicket(
            $ticketId,
            false,
            ['Awaiting Customer Approval', 'Approved by Customer', 'Denied by Customer', 'Expired']
        );
        $quoteHistory = $quote
            ? array_values(array_filter($allCustomerVisible, static fn(array $q): bool => (int) $q['id'] !== (int) $quote['id']))
            : $allCustomerVisible;
        $notes = $this->tickets->getProgressNotes($ticketId, true);
        $messages = $this->tickets->getMessages($ticketId);
        $invoice = $this->invoices->findByTicketId($ticketId);

        View::render('customer/ticket', [
            'title' => 'Ticket ' . $ticket['ticket_code'],
            'ticket' => $ticket,
            'history' => $history,
            'quote' => $quote,
            'quoteHistory' => $quoteHistory,
            'notes' => $notes,
            'messages' => $messages,
            'invoice' => $invoice,
        ]);
    }

    /**
     * Customer approves or denies quote (with individual optional upgrade toggles).
     */
    public function respondQuote(): void
    {
        $ticketId = Auth::customerTicketId();
        if (!$ticketId) {
            Helpers::redirect('/');
        }

        $ticket = $this->tickets->findFullById($ticketId);
        $quote = $this->quotes->getLatestForTicket($ticketId);

        if (!$ticket || !$quote || $ticket['status'] !== 'Awaiting Customer Approval' || $quote['status'] !== 'Awaiting Customer Approval') {
            Helpers::flash('warning', 'This quote is no longer awaiting approval.');
            Helpers::redirect('/portal/ticket');
        }

        $decision = ($_POST['decision'] ?? '') === 'approve' ? 'approve' : 'deny';
        $acceptedOptionalIds = $_POST['optional_items'] ?? [];
        if (!is_array($acceptedOptionalIds)) {
            $acceptedOptionalIds = [];
        }

        if ($decision === 'approve') {
            $approvedTotal = $this->quotes->customerRespond((int) $quote['id'], 'approve', $acceptedOptionalIds);
            (new \App\Services\SupplyService())->reserveForTicketQuote($ticketId, (int) $quote['id'], null);
            AuditLogger::log('QUOTE_CUSTOMER_APPROVED', 'quote', (int) $quote['id'], $ticketId, 'Customer approved quote total ' . Helpers::formatPeso($approvedTotal));
            Helpers::flash('success', 'Thank you! You approved the quote (' . Helpers::formatPeso($approvedTotal) . '). Your technician has been notified to start repair.');
            $this->tickets->addProgressNote($ticketId, (int) $ticket['technician_id'] ?: (int) $ticket['cashier_id'], 'Customer approved quote #' . $quote['version'] . ' for ' . Helpers::formatPeso($approvedTotal) . '.', true);

            // Notify assigned technician to start repair
            if (!empty($ticket['technician_id'])) {
                $tech = (new \App\Models\UserModel())->find((int) $ticket['technician_id']);
                if ($tech) {
                    (new \App\Services\NotificationService())->notifyStaff(
                        $tech,
                        'Quote Approved — Start Repair: ' . $ticket['ticket_code'],
                        sprintf('%s approved the quote (%s) for %s %s. You may now start repair.', $ticket['customer_name'], Helpers::formatPeso($approvedTotal), $ticket['brand'], $ticket['model']),
                        'staff_quote_approved',
                        $ticketId,
                        '/technician/ticket/' . $ticketId
                    );
                }
            }
        } else {
            $diagFee = $this->quotes->customerRespond((int) $quote['id'], 'deny', []);
            (new \App\Services\SupplyService())->releaseTicketReservations($ticketId, null, 'Customer denied quote');
            $pdo = \App\Core\Database::getConnection();
            $pdo->prepare('UPDATE tickets SET diagnostic_fee = :fee WHERE id = :id')
                ->execute(['fee' => $diagFee, 'id' => $ticketId]);
            $this->tickets->changeStatus(
                $ticketId,
                'Denied - Ready for Return',
                'Customer denied quote. Diagnostic fee applied: ' . Helpers::formatPeso($diagFee)
            );
            (new \App\Services\NotificationService())->notifyRole(
                'cashier',
                (int) $ticket['branch_id'],
                'Quote Denied — Prepare Return: ' . $ticket['ticket_code'],
                sprintf('%s declined the repair quote. Diagnostic fee: %s.', $ticket['customer_name'], Helpers::formatPeso($diagFee)),
                'staff_quote_denied',
                $ticketId,
                '/cashier/ticket/' . $ticketId
            );
            Helpers::flash('info', 'Quote declined. Your device is marked Denied - Ready for Return (Diagnostic fee: ' . Helpers::formatPeso($diagFee) . ').');
        }

        Helpers::redirect('/portal/ticket');
    }

    /**
     * Customer chooses release method (Pickup or Delivery).
     */
    public function selectReleaseMethod(): void
    {
        $ticketId = Auth::customerTicketId();
        if (!$ticketId) {
            Helpers::redirect('/');
        }

        $ticket = $this->tickets->findFullById($ticketId);
        $invoice = $this->invoices->findByTicketId($ticketId);
        $method = ($_POST['release_method'] ?? '') === 'Delivery' ? 'Delivery' : 'Pickup';

        $eligibleStatuses = [
            'Repaired - For Validation',
            'Unrepairable - Ready for Return',
            'Denied - Ready for Return',
            'Quote Expired',
            'Ready for Pickup',
        ];
        if (!$ticket || !in_array($ticket['status'], $eligibleStatuses, true)) {
            Helpers::flash('warning', 'Release method cannot be changed at this stage.');
            Helpers::redirect('/portal/ticket');
        }

        $this->tickets->setReleaseMethod($ticketId, $method);
        AuditLogger::log('RELEASE_METHOD_SELECTED', 'ticket', $ticketId, $ticketId, 'Customer selected release method: ' . $method);

        if ($method === 'Pickup') {
            $isPaid = ($invoice && $invoice['payment_status'] === 'Paid');
            $hasUnpaidDiagFee = (float) ($ticket['diagnostic_fee'] ?? 0) > 0.009 && !$isPaid;
            $isReturnReady = in_array($ticket['status'], ['Unrepairable - Ready for Return', 'Denied - Ready for Return', 'Quote Expired'], true)
                && (!$invoice || $invoice['payment_status'] === 'Paid')
                && !$hasUnpaidDiagFee;
            if ($ticket['status'] !== 'Ready for Pickup' && ($isPaid || $isReturnReady)) {
                $this->tickets->changeStatus($ticketId, 'Ready for Pickup', 'Customer selected branch Pickup.');
            }
            Helpers::flash('success', 'Release method set to Branch Pickup. Please bring your Ticket Code and Portal PIN.');
        } else {
            Helpers::flash('success', 'Release method set to Delivery. Our cashier will book the courier and update your tracking number shortly.');
        }

        Helpers::redirect('/portal/ticket');
    }
}
