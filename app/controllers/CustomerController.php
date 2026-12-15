<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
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
        $rawCode = $_GET['code'] ?? '';
        $prefillCode = is_string($rawCode) ? strtoupper(trim($rawCode)) : '';
        if (!preg_match('/^[A-F0-9]{5}$/D', $prefillCode)) {
            $prefillCode = '';
        }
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
        $rawCode = $_POST['ticket_code'] ?? '';
        $rawPin = $_POST['portal_pin'] ?? '';
        $code = is_string($rawCode) ? strtoupper(trim($rawCode)) : '';
        $pin = is_string($rawPin) ? trim($rawPin) : '';
        $ip = Helpers::clientIp();

        if (!preg_match('/^[A-F0-9]{5}$/D', $code)) {
            Helpers::flash('danger', 'Enter a five-character hexadecimal Ticket Code (0-9, A-F).');
            Helpers::redirect('/track');
        }
        if (!preg_match('/^[0-9]{4}$/D', $pin)) {
            Helpers::flash('danger', 'Enter the four-digit Portal PIN from your intake details.');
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

        header('Cache-Control: private, no-store');
        $timeline = $this->buildTimeline($ticket);
        $latest = $this->quotes->getLatestForTicket($ticketId);
        $quote = $latest && QuoteModel::isCustomerVisible($latest) ? $latest : null;
        $quoteHistory = array_values(array_filter(
            $this->quotes->listCustomerVersionsForTicket($ticketId),
            static fn(array $version): bool => !$quote || (int) $version['id'] !== (int) $quote['id']
        ));
        $canRespond = $quote && self::canRespondToQuote($ticket['status'], $quote);
        $review = $canRespond ? $this->getQuoteReview($_GET['review'] ?? null, (int) $quote['id']) : null;
        $editingReview = $review && ($_GET['edit'] ?? '') === '1';
        $messages = $this->tickets->getMessages($ticketId);
        $invoice = $this->invoices->findByTicketId($ticketId);

        View::render('customer/ticket', [
            'title' => 'Ticket ' . $ticket['ticket_code'],
            'ticket' => $ticket,
            'timeline' => $timeline,
            'quote' => $quote,
            'quoteHistory' => $quoteHistory,
            'canRespond' => $canRespond,
            'review' => $editingReview ? null : $review,
            'selectedOptionalIds' => $editingReview ? $review['optional_ids'] : null,
            'quoteInReview' => $latest && !$quote,
            'messages' => $messages,
            'invoice' => $invoice,
        ]);
    }

    private function buildTimeline(array $ticket): array
    {
        $ticketId = (int) $ticket['id'];
        $history = $this->tickets->getStatusHistory($ticketId);
        $events = [];
        foreach ($history as $entry) {
            $events[] = [
                'id' => (int) $entry['id'],
                'title' => $entry['new_status'],
                'status' => $entry['new_status'],
                'time' => $entry['created_at'],
            ];
        }
        foreach ($this->tickets->getProgressNotes($ticketId, true) as $note) {
            $events[] = [
                'id' => (int) $note['id'],
                'title' => 'Repair update',
                'body' => $note['note'],
                'time' => $note['created_at'],
            ];
        }
        if (!in_array('Received', array_column($history, 'new_status'), true)) {
            $events[] = ['id' => 0, 'title' => 'Received', 'status' => 'Received', 'time' => $ticket['created_at']];
        }
        usort($events, static fn(array $a, array $b): int => [$b['time'], $b['id']] <=> [$a['time'], $a['id']]);
        return $events;
    }

    private static function canRespondToQuote(string $ticketStatus, array $quote): bool
    {
        return $ticketStatus === 'Awaiting Customer Approval'
            && $quote['status'] === 'Awaiting Customer Approval'
            && empty($quote['is_overdue']);
    }

    private function getQuoteReview(mixed $token, int $quoteId): ?array
    {
        $review = $_SESSION['portal_quote_review'] ?? null;
        if (!is_string($token) || !$review || !hash_equals($review['token'], $token)
            || $review['ticket_id'] !== Auth::customerTicketId() || $review['quote_id'] !== $quoteId) {
            return null;
        }
        return $review;
    }

    public function respondQuote(): void
    {
        $ticketId = Auth::customerTicketId();
        if (!$ticketId) {
            Helpers::redirect('/');
        }
        $ticket = $this->tickets->findFullById($ticketId);
        $quote = $this->quotes->getLatestForTicket($ticketId);
        $postedQuoteId = filter_var($_POST['quote_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$ticket || !$quote || $postedQuoteId !== (int) $quote['id']
            || !self::canRespondToQuote($ticket['status'], $quote)) {
            Helpers::flash('warning', 'This quote changed or is no longer available. Check the latest quote before responding.');
            Helpers::redirect('/portal/ticket#rtTicketQuote');
        }

        $decision = $_POST['decision'] ?? '';
        if (in_array($decision, ['review_approve', 'review_deny'], true)) {
            $options = $_POST['optional_items'] ?? [];
            $options = is_array($options) ? array_filter($options, 'is_string') : [];
            $selection = QuoteModel::customerSelection($quote['items'], array_map('intval', $options));
            $optionalItems = array_filter($selection['items'], static fn(array $item): bool => (int) $item['is_optional'] === 1);
            $token = bin2hex(random_bytes(16));
            $_SESSION['portal_quote_review'] = [
                'token' => $token,
                'ticket_id' => $ticketId,
                'quote_id' => (int) $quote['id'],
                'decision' => $decision === 'review_approve' ? 'approve' : 'deny',
                'optional_ids' => array_map('intval', array_column($optionalItems, 'id')),
                'items' => $selection['items'],
                'total_cents' => $decision === 'review_approve'
                    ? $selection['total_cents'] : (int) round((float) $quote['diagnostic_fee'] * 100),
            ];
            Helpers::redirect('/portal/ticket?review=' . $token . '#rtTicketQuote');
        }

        $quoteId = (int) $quote['id'];
        $review = $this->getQuoteReview($_POST['review_token'] ?? null, $quoteId);
        if (!$review || $decision !== $review['decision']) {
            Helpers::flash('warning', 'Review the quote before confirming your decision.');
            Helpers::redirect('/portal/ticket#rtTicketQuote');
        }

        $acceptedOptionalIds = $review['optional_ids'];
        $pdo = Database::getConnection();
        $supplies = new \App\Services\SupplyService();
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT status FROM tickets WHERE id=? FOR UPDATE');
            $lock->execute([$ticketId]);
            $status = $lock->fetchColumn();
            $latest = $pdo->prepare('SELECT id FROM quotes WHERE ticket_id=? ORDER BY version DESC, id DESC LIMIT 1 FOR UPDATE');
            $latest->execute([$ticketId]);
            if ((int) $latest->fetchColumn() !== $quoteId) {
                throw new \RuntimeException('This quote is no longer available.');
            }
            $current = $this->quotes->getLatestForTicket($ticketId);
            if (!$status || !$current || (int) $current['id'] !== $quoteId || !self::canRespondToQuote($status, $current)) {
                throw new \RuntimeException('This quote is no longer available.');
            }
            $selection = QuoteModel::customerSelection($current['items'], $acceptedOptionalIds);
            $totalCents = $decision === 'approve'
                ? $selection['total_cents'] : (int) round((float) $current['diagnostic_fee'] * 100);
            if ($totalCents !== $review['total_cents']
                || ($decision === 'approve' && $selection['items'] !== $review['items'])) {
                throw new \RuntimeException('This quote changed after review.');
            }
            $amount = $this->quotes->customerRespond($quoteId, $decision, $acceptedOptionalIds);
            if ($decision === 'approve') {
                $shortage = $supplies->reserveForTicketQuote($ticketId, $quoteId);
                AuditLogger::log('QUOTE_CUSTOMER_APPROVED', 'quote', $quoteId, $ticketId, 'Customer approved quote total ' . Helpers::formatPeso($amount));
                $this->tickets->addProgressNote($ticketId, (int)$ticket['technician_id'] ?: (int)$ticket['cashier_id'],
                    'Customer approved quote #' . $quote['version'] . ' for ' . Helpers::formatPeso($amount) . '.', true);
            } else {
                $diagFee = $amount;
                $supplies->releaseTicketReservations($ticketId, null, 'Customer denied quote');
                $pdo->prepare('UPDATE tickets SET diagnostic_fee=? WHERE id=?')->execute([$diagFee, $ticketId]);
                $remarks = 'Customer denied quote. Diagnostic fee applied: ' . Helpers::formatPeso($diagFee);
                $this->tickets->changeStatus($ticketId, 'Denied - Ready for Return', $remarks, null, false);
            }
            $pdo->commit();
            unset($_SESSION['portal_quote_review']);
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($error->getMessage());
            Helpers::flash('warning', 'Could not record the decision. Refresh the ticket and check the latest quote.');
            Helpers::redirect('/portal/ticket#rtTicketQuote');
        }
        if ($decision === 'approve') {
            if ($shortage) {
                $supplies->notifyShortage($shortage);
            }
            Helpers::flash('success', 'You approved the quote (' . Helpers::formatPeso($amount) . ').');
            // Notify assigned technician to start repair
            if (!empty($ticket['technician_id'])) {
                $tech = (new \App\Models\UserModel())->find((int) $ticket['technician_id']);
                if ($tech) {
                    (new \App\Services\NotificationService())->notifyStaff(
                        $tech,
                        'Quote Approved — Start Repair: ' . $ticket['ticket_code'],
                        sprintf('%s approved the quote (%s) for %s %s. You may now start repair.', $ticket['customer_name'], Helpers::formatPeso($amount), $ticket['brand'], $ticket['model']),
                        'staff_quote_approved',
                        $ticketId,
                        '/technician/ticket/' . $ticketId
                    );
                }
            }
        } else {
            $updated = $this->tickets->findFullById($ticketId);
            (new \App\Services\NotificationService())->notifyStatusChange($updated, 'Denied - Ready for Return', $remarks);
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
                && !$hasUnpaidDiagFee
                && (!$invoice || $invoice['payment_status'] === 'Paid');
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
