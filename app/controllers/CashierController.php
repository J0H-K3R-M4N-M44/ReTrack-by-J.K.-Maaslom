<?php

namespace App\Controllers;

use App\Core\ApiResponse;
use App\Core\Auth;
use App\Core\Helpers;
use App\Core\View;
use App\Models\CatalogModel;
use App\Models\InvoiceModel;
use App\Models\QuoteModel;
use App\Models\ReceiptModel;
use App\Models\TicketModel;
use App\Models\UserModel;
use App\Services\AuditLogger;
use App\Services\CodeGenerator;
use App\Services\ContactValidator;
use App\Services\ContactVerificationService;
use App\Services\NotificationService;
use App\Services\QrService;

class CashierController
{
    private TicketModel $tickets;
    private QuoteModel $quotes;
    private ReceiptModel $receipts;
    private InvoiceModel $invoices;
    private UserModel $users;

    public function __construct()
    {
        $this->tickets = new TicketModel();
        $this->quotes = new QuoteModel();
        $this->receipts = new ReceiptModel();
        $this->invoices = new InvoiceModel();
        $this->users = new UserModel();
    }

    /**
     * Cashier Cash Desk: search bar + 4 workflow tabs (For Intake, For Validation, For Payment, For Release).
     */
    public function dashboard(): void
    {
        $user = Auth::requireRole(['cashier', 'admin']);
        $branchId = $user['role'] === 'admin' ? null : (int) $user['branch_id'];
        $search = trim($_GET['q'] ?? '');
        $activeTab = $_GET['tab'] ?? 'intake';

        $allBranchTickets = $this->tickets->listTickets([
            'branch_id' => $branchId,
            'code' => $search,
        ]);

        $tabs = [
            'intake' => [],
            'validation' => [],
            'payment' => [],
            'release' => [],
        ];

        foreach ($allBranchTickets as $t) {
            if (in_array($t['status'], ['Received', 'Diagnosing'], true)) {
                $tabs['intake'][] = $t;
            }
            if ($t['status'] === 'Repaired - For Validation') {
                $tabs['validation'][] = $t;
            }
            // For Payment: tickets that need payment (Repaired - For Validation, Denied, Unrepairable, Quote Expired, Ready for Pickup) and not yet Paid
            $billable = in_array($t['status'], [
                'Repaired - For Validation',
                'Unrepairable - Ready for Return',
                'Denied - Ready for Return',
                'Quote Expired',
                'Ready for Pickup',
            ], true);
            if ($billable && ($t['payment_status'] ?? 'Unpaid') !== 'Paid') {
                $tabs['payment'][] = $t;
            }
            // For Release: Ready for Pickup, Out for Delivery, or Ready for Return / Repaired once Paid
            if (in_array($t['status'], ['Ready for Pickup', 'Out for Delivery'], true) ||
                (in_array($t['status'], ['Repaired - For Validation', 'Unrepairable - Ready for Return', 'Denied - Ready for Return', 'Quote Expired'], true) && ($t['payment_status'] ?? '') === 'Paid')) {
                $tabs['release'][] = $t;
            }
        }

        View::render('cashier/dashboard', [
            'title' => 'Cashier Cash Desk',
            'search' => $search,
            'activeTab' => $activeTab,
            'allTickets' => $allBranchTickets,
            'tabs' => $tabs,
        ]);
    }

    public function showIntake(): void
    {
        $user = Auth::requireRole(['cashier']);
        $technicians = $this->users->techniciansByBranch((int) $user['branch_id']);
        $catalog = (new CatalogModel())->getIntakeCatalogPayload();

        View::render('cashier/intake', [
            'title' => 'New Device Intake',
            'technicians' => $technicians,
            'catalog' => $catalog,
        ]);
    }

    public function storeIntake(): void
    {
        $user = Auth::requireRole(['cashier']);
        $branchId = (int) $user['branch_id'];

        $customerName = trim($_POST['customer_name'] ?? '');
        $contactNumber = trim($_POST['contact_number'] ?? '');
        $email = trim($_POST['email'] ?? '');

        // Resolve cascading comboboxes (only use manual *_other input when "__other__" is chosen)
        $deviceType = trim($_POST['device_type'] ?? '');
        if ($deviceType === '__other__') {
            $deviceType = trim($_POST['device_type_other'] ?? '');
        }
        $brand = trim($_POST['brand'] ?? '');
        if ($brand === '__other__') {
            $brand = trim($_POST['brand_other'] ?? '');
        }
        $model = trim($_POST['model'] ?? '');
        if ($model === '__other__') {
            $model = trim($_POST['model_other'] ?? '');
        }

        // Resolve selected damages/issues + optional custom "Other" note
        $selectedIssues = $_POST['selected_issues'] ?? [];
        if (!is_array($selectedIssues)) {
            $selectedIssues = [];
        }
        $cleanIssues = array_values(array_filter(array_map('trim', $selectedIssues), fn($v) => $v !== '' && $v !== '__other__'));
        $customIssue = trim($_POST['reported_issue_other'] ?? '');
        if ($customIssue !== '') {
            $cleanIssues[] = $customIssue;
        }
        $reportedIssue = !empty($cleanIssues)
            ? implode('; ', $cleanIssues)
            : trim($_POST['reported_issue'] ?? '');

        $serialImei = trim($_POST['serial_imei'] ?? '');
        $accessories = trim($_POST['accessories'] ?? '');
        $intakeType = ($_POST['intake_type'] ?? 'Walk-in') === 'Mail-in' ? 'Mail-in' : 'Walk-in';
        $technicianId = !empty($_POST['technician_id']) ? (int) $_POST['technician_id'] : null;

        if ($customerName === '' || $contactNumber === '' || $email === '' || $deviceType === '' || $brand === '' || $model === '' || $reportedIssue === '') {
            Helpers::flash('danger', 'Please complete all required intake fields.');
            Helpers::redirect('/cashier/intake');
        }

        // Strict Email & Phone validation + normalization
        $emailCheck = ContactValidator::validateEmail($email);
        if (!$emailCheck['valid']) {
            Helpers::flash('danger', $emailCheck['error']);
            Helpers::redirect('/cashier/intake');
        }
        $phoneCheck = ContactValidator::validatePhone($contactNumber);
        if (!$phoneCheck['valid']) {
            Helpers::flash('danger', $phoneCheck['error']);
            Helpers::redirect('/cashier/intake');
        }
        $email = $emailCheck['normalized'];
        $contactNumber = $phoneCheck['normalized'];

        // Verify technician belongs to same branch if selected
        if ($technicianId !== null) {
            $tech = $this->users->find($technicianId);
            if (!$tech || $tech['role'] !== 'technician' || (int) $tech['branch_id'] !== $branchId) {
                Helpers::flash('danger', 'Selected technician does not belong to your branch.');
                Helpers::redirect('/cashier/intake');
            }
        }

        $photoPath = null;
        if (!empty($_FILES['intake_photo']) && ($_FILES['intake_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $photoPath = Helpers::handleImageUpload($_FILES['intake_photo'], 'intake');
            } catch (\RuntimeException $e) {
                Helpers::flash('danger', $e->getMessage());
                Helpers::redirect('/cashier/intake');
            }
        }

        $ticketCode = CodeGenerator::generateTicketCode();
        $portalPin = CodeGenerator::extractPortalPin($contactNumber);
        $qrToken = QrService::generateToken();
        $qrPath = QrService::generateForTicket($ticketCode, $qrToken);

        // Optional: save custom "Other" Type/Brand/Model into the Catalog
        if (!empty($_POST['save_to_catalog'])) {
            try {
                $catModel = new CatalogModel();
                $pdo = \App\Core\Database::getConnection();
                $tStmt = $pdo->prepare('SELECT id FROM device_types WHERE name = :n LIMIT 1');
                $tStmt->execute(['n' => $deviceType]);
                $typeId = (int) ($tStmt->fetchColumn() ?: $catModel->addType($deviceType));

                $bStmt = $pdo->prepare('SELECT id FROM device_brands WHERE device_type_id = :tid AND name = :n LIMIT 1');
                $bStmt->execute(['tid' => $typeId, 'n' => $brand]);
                $brandId = (int) ($bStmt->fetchColumn() ?: $catModel->addBrand($typeId, $brand));

                $mStmt = $pdo->prepare('SELECT id FROM device_models WHERE brand_id = :bid AND name = :n LIMIT 1');
                $mStmt->execute(['bid' => $brandId, 'n' => $model]);
                if (!$mStmt->fetchColumn()) {
                    $catModel->addModel($brandId, $model);
                }
            } catch (\Throwable $e) {
                // Non-blocking catalog addition
            }
        }

        $existingCustomerId = !empty($_POST['existing_customer_id']) ? (int) $_POST['existing_customer_id'] : null;

        $ticketId = $this->tickets->createIntake(
            [
                'full_name' => $customerName,
                'contact_number' => $contactNumber,
                'email' => $email,
            ],
            [
                'ticket_code' => $ticketCode,
                'portal_pin' => $portalPin,
                'branch_id' => $branchId,
                'cashier_id' => (int) $user['id'],
                'technician_id' => $technicianId,
                'device_type' => $deviceType,
                'brand' => $brand,
                'model' => $model,
                'serial_imei' => $serialImei ?: 'N/A',
                'accessories' => $accessories ?: 'None',
                'reported_issue' => $reportedIssue,
                'intake_type' => $intakeType,
                'courier_name' => $intakeType === 'Mail-in' ? trim($_POST['courier_name'] ?? '') : null,
                'courier_tracking_no' => $intakeType === 'Mail-in' ? trim($_POST['courier_tracking_no'] ?? '') : null,
                'arrival_condition_notes' => $intakeType === 'Mail-in' ? trim($_POST['arrival_condition_notes'] ?? '') : null,
                'intake_photo_path' => $photoPath,
                'qr_code_path' => $qrPath,
                'qr_token' => $qrToken,
            ],
            $existingCustomerId
        );

        $ticket = $this->tickets->findFullById($ticketId);

        // Stamp verification timestamps on customer if verified via OTP during intake
        $verSvc = new ContactVerificationService();
        $pdo = \App\Core\Database::getConnection();
        if ($verSvc->isRecentlyVerified('email', $email)) {
            $pdo->prepare('UPDATE customers SET email_verified_at = NOW() WHERE id = :cid')->execute(['cid' => $ticket['customer_id']]);
        }
        if ($verSvc->isRecentlyVerified('phone', $contactNumber)) {
            $pdo->prepare('UPDATE customers SET phone_verified_at = NOW() WHERE id = :cid')->execute(['cid' => $ticket['customer_id']]);
        }

        (new NotificationService())->notifyIntake($ticket);

        Helpers::flash('success', "Ticket {$ticketCode} created! Portal PIN: {$portalPin}. Email & SMS notifications queued.");
        Helpers::redirect('/cashier/slip/' . $ticketId);
    }

    /**
     * GET /api/v1/customers/lookup?q=...
     * Strict JSON auth contract (401/403). Helps staff reuse returning customer records without duplicates.
     */
    public function apiCustomerLookup(): void
    {
        $user = Auth::user();
        if (!$user) {
            ApiResponse::error('UNAUTHENTICATED', 'Staff authentication required.', 401);
        }
        if (!in_array($user['role'], ['admin', 'cashier'], true)) {
            ApiResponse::error('FORBIDDEN_ROLE', 'Cashier or Admin access required.', 403);
        }

        $q = trim((string) ($_GET['q'] ?? ''));
        if (strlen($q) < 2) {
            ApiResponse::ok(['items' => []]);
        }

        $like = '%' . $q . '%';
        $stmt = \App\Core\Database::getConnection()->prepare(
            'SELECT id, full_name, contact_number, email, email_verified_at, phone_verified_at
             FROM customers
             WHERE full_name LIKE :q1 OR contact_number LIKE :q2 OR email LIKE :q3
             ORDER BY id DESC LIMIT 8'
        );
        $stmt->execute(['q1' => $like, 'q2' => $like, 'q3' => $like]);
        ApiResponse::ok(['items' => $stmt->fetchAll()]);
    }

    /**
     * Printable Official A4 Invoice / E-Receipt (/cashier/invoice/{id}/print)
     */
    public function showInvoicePrint(array $params): void
    {
        Auth::requireRole(['cashier', 'admin']);
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::flash('danger', 'Ticket not found.');
            Helpers::redirect('/cashier');
        }
        Auth::assertBranchAccess((int) $ticket['branch_id']);

        $invoice = $this->invoices->findByTicketId($ticketId);
        if (!$invoice) {
            Helpers::flash('warning', 'No invoice has been recorded for this ticket yet.');
            Helpers::redirect('/cashier/ticket/' . $ticketId);
        }

        $receipt = $this->receipts->getLatestForTicket($ticketId);
        $quote = $this->quotes->getLatestForTicket($ticketId);

        View::render('cashier/invoice_print', [
            'title' => 'Official Receipt ' . $invoice['invoice_number'],
            'ticket' => $ticket,
            'invoice' => $invoice,
            'receipt' => $receipt,
            'quote' => $quote,
        ]);
    }

    /**
     * Printable Intake Slip with QR Code, Ticket Code, and Portal PIN.
     */
    public function showSlip(array $params): void
    {
        Auth::requireRole(['cashier', 'admin']);
        $ticket = $this->tickets->findFullById((int) ($params['id'] ?? 0));
        if (!$ticket) {
            Helpers::flash('danger', 'Ticket not found.');
            Helpers::redirect('/cashier');
        }
        Auth::assertBranchAccess((int) $ticket['branch_id']);

        // Ensure opaque QR token exists (streamed dynamically via /api/v1/tickets/{code}/qr)
        $ticket['qr_token'] = QrService::ensureTokenForTicket((int) $ticket['id'], $ticket['qr_token'] ?? null);

        View::render('cashier/slip', [
            'title' => 'Intake Slip ' . $ticket['ticket_code'],
            'ticket' => $ticket,
        ]);
    }

    /**
     * Cashier Ticket Detail: Assign Tech, Validate Receipt vs Quote, Invoice/Payment, Delivery Dispatch, Release.
     */
    public function showTicket(array $params): void
    {
        $user = Auth::requireRole(['cashier', 'admin']);
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::flash('danger', 'Ticket not found.');
            Helpers::redirect('/cashier');
        }
        Auth::assertBranchAccess((int) $ticket['branch_id']);

        $technicians = $this->users->techniciansByBranch((int) $ticket['branch_id']);
        $quote = $this->quotes->getLatestForTicket($ticketId);
        $receipt = $this->receipts->getLatestForTicket($ticketId);
        $comparison = $this->receipts->compareWithQuote($receipt, $quote);
        $invoice = $this->invoices->findByTicketId($ticketId);
        $history = $this->tickets->getStatusHistory($ticketId);

        View::render('cashier/ticket', [
            'title' => 'Cash Desk — ' . $ticket['ticket_code'],
            'ticket' => $ticket,
            'technicians' => $technicians,
            'quote' => $quote,
            'receipt' => $receipt,
            'comparison' => $comparison,
            'invoice' => $invoice,
            'history' => $history,
            'currentUser' => $user,
        ]);
    }

    public function assignTechnician(array $params): void
    {
        Auth::requireRole(['cashier', 'admin']);
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::redirect('/cashier');
        }
        Auth::assertBranchAccess((int) $ticket['branch_id']);

        $techId = (int) ($_POST['technician_id'] ?? 0);
        $tech = $this->users->find($techId);
        if (!$tech || $tech['role'] !== 'technician' || (int) $tech['branch_id'] !== (int) $ticket['branch_id']) {
            Helpers::flash('danger', 'Please select a valid technician from the same branch.');
            Helpers::redirect('/cashier/ticket/' . $ticketId);
        }

        $this->tickets->assignTechnician($ticketId, $techId);
        Helpers::flash('success', 'Assigned technician: ' . $tech['full_name']);
        Helpers::redirect('/cashier/ticket/' . $ticketId);
    }

    public function validateReceipt(array $params): void
    {
        $user = Auth::requireRole(['cashier', 'admin']);
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::redirect('/cashier');
        }
        Auth::assertBranchAccess((int) $ticket['branch_id']);
        if ($ticket['status'] !== 'Repaired - For Validation') {
            Helpers::flash('warning', "Receipt validation is only allowed when status is 'Repaired - For Validation' (current: {$ticket['status']}).");
            Helpers::redirect('/cashier/ticket/' . $ticketId);
        }

        $receipt = $this->receipts->getLatestForTicket($ticketId);
        if (!$receipt) {
            Helpers::flash('danger', 'No technician receipt found to validate.');
            Helpers::redirect('/cashier/ticket/' . $ticketId);
        }

        $this->receipts->markValidated((int) $receipt['id'], (int) $user['id']);
        AuditLogger::log('RECEIPT_VALIDATED', 'receipt', (int) $receipt['id'], $ticketId, 'Cashier validated final receipt #' . $receipt['id']);
        Helpers::flash('success', 'Technician receipt validated. You can now record invoice & payment.');
        Helpers::redirect('/cashier/ticket/' . $ticketId);
    }

    public function recordPayment(array $params): void
    {
        $user = Auth::requireRole(['cashier', 'admin']);
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::redirect('/cashier');
        }
        Auth::assertBranchAccess((int) $ticket['branch_id']);
        $billableStatuses = [
            'Repaired - For Validation',
            'Unrepairable - Ready for Return',
            'Denied - Ready for Return',
            'Quote Expired',
            'Ready for Pickup',
            'Out for Delivery',
        ];
        if (!in_array($ticket['status'], $billableStatuses, true)) {
            Helpers::flash('warning', "Payment cannot be recorded while ticket is in '{$ticket['status']}' stage.");
            Helpers::redirect('/cashier/ticket/' . $ticketId);
        }

        if ($ticket['status'] === 'Repaired - For Validation') {
            $receipt = $this->receipts->getLatestForTicket($ticketId);
            if (!$receipt || empty($receipt['validated_at'])) {
                Helpers::flash('warning', 'Please validate the technician\'s final receipt before recording invoice & payment.');
                Helpers::redirect('/cashier/ticket/' . $ticketId);
            }
        }

        $subtotal = max(0, (float) ($_POST['subtotal'] ?? 0));
        $diagnosticFee = max(0, (float) ($_POST['diagnostic_fee'] ?? 0));
        $method = $_POST['payment_method'] ?? 'Cash';
        $amount = max(0, (float) ($_POST['amount'] ?? 0));
        $refNo = trim($_POST['reference_no'] ?? '');

        $allowedMethods = ['Cash', 'GCash', 'Maya', 'Bank Transfer', 'Card'];
        if (!in_array($method, $allowedMethods, true)) {
            $method = 'Cash';
        }

        try {
            $this->invoices->createAndPay($ticket, (int) $user['id'], $subtotal, $diagnosticFee, $method, $amount, $refNo);
        } catch (\RuntimeException $e) {
            Helpers::flash('danger', $e->getMessage());
            Helpers::redirect('/cashier/ticket/' . $ticketId);
        }

        // If paid and customer already selected Pickup, automatically move to Ready for Pickup
        $inv = $this->invoices->findByTicketId($ticketId);
        if ($inv && $inv['payment_status'] === 'Paid' && $ticket['status'] === 'Repaired - For Validation') {
            if (($ticket['release_method'] ?? 'Pickup') === 'Pickup') {
                $this->tickets->changeStatus($ticketId, 'Ready for Pickup', 'Invoice paid in full; ready for customer pickup.');
            }
        }

        Helpers::flash('success', 'Invoice and payment recorded (' . Helpers::formatPeso($amount) . ' via ' . $method . ').');
        Helpers::redirect('/cashier/ticket/' . $ticketId);
    }

    public function dispatchDelivery(array $params): void
    {
        Auth::requireRole(['cashier', 'admin']);
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::redirect('/cashier');
        }
        Auth::assertBranchAccess((int) $ticket['branch_id']);
        $dispatchEligible = [
            'Repaired - For Validation',
            'Unrepairable - Ready for Return',
            'Denied - Ready for Return',
            'Quote Expired',
            'Ready for Pickup',
        ];
        if (!in_array($ticket['status'], $dispatchEligible, true)) {
            Helpers::flash('warning', "Delivery dispatch is not available from status '{$ticket['status']}'.");
            Helpers::redirect('/cashier/ticket/' . $ticketId);
        }
        $invDispatch = $this->invoices->findByTicketId($ticketId);
        $diagFeeDispatch = (float) ($ticket['diagnostic_fee'] ?? 0) > 0.009;
        if (
            ($ticket['status'] === 'Repaired - For Validation' && (!$invDispatch || $invDispatch['payment_status'] !== 'Paid'))
            || ($diagFeeDispatch && (!$invDispatch || $invDispatch['payment_status'] !== 'Paid'))
            || ($invDispatch && $invDispatch['payment_status'] !== 'Paid')
        ) {
            Helpers::flash('danger', 'Invoice must be Paid before dispatching a device for delivery.');
            Helpers::redirect('/cashier/ticket/' . $ticketId);
        }

        $courier = trim($_POST['delivery_courier'] ?? '');
        $tracking = trim($_POST['delivery_tracking_no'] ?? '');
        if ($courier === '' || $tracking === '') {
            Helpers::flash('danger', 'Please provide both courier name and tracking number.');
            Helpers::redirect('/cashier/ticket/' . $ticketId);
        }

        $this->tickets->setReleaseMethod($ticketId, 'Delivery');
        $this->tickets->setDeliveryTracking($ticketId, $courier, $tracking);
        $this->tickets->changeStatus($ticketId, 'Out for Delivery', "Dispatched via {$courier} (Tracking: {$tracking})");
        Helpers::flash('success', 'Ticket marked Out for Delivery.');
        Helpers::redirect('/cashier/ticket/' . $ticketId);
    }

    public function releaseDevice(array $params): void
    {
        $user = Auth::requireRole(['cashier', 'admin']);
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::redirect('/cashier');
        }
        Auth::assertBranchAccess((int) $ticket['branch_id']);

        $releasable = [
            'Ready for Pickup',
            'Out for Delivery',
            'Repaired - For Validation',
            'Unrepairable - Ready for Return',
            'Denied - Ready for Return',
            'Quote Expired',
        ];
        if (!in_array($ticket['status'], $releasable, true)) {
            Helpers::flash('danger', "Ticket {$ticket['ticket_code']} is currently '{$ticket['status']}' and cannot be released yet.");
            Helpers::redirect('/cashier/ticket/' . $ticketId);
        }

        $invCheck = $this->invoices->findByTicketId($ticketId);
        $diagFeeDue = (float) ($ticket['diagnostic_fee'] ?? 0) > 0.009;
        $requiresPaid = ($ticket['status'] === 'Repaired - For Validation')
            || !empty($ticket['repair_completed_at'])
            || $diagFeeDue
            || ($invCheck !== null);
        if ($requiresPaid && (!$invCheck || $invCheck['payment_status'] !== 'Paid')) {
            Helpers::flash('danger', 'Invoice payment must be recorded in full (Paid) before releasing this device.');
            Helpers::redirect('/cashier/ticket/' . $ticketId);
        }

        // If Admin assigned a specific release handler, verify the current user matches (Admins can always release personally)
        if (!empty($ticket['release_handler_id']) && $user['role'] !== 'admin' && (int) $ticket['release_handler_id'] !== (int) $user['id']) {
            Helpers::flash('danger', 'Only the assigned release handler (' . $ticket['release_handler_name'] . ') or an Admin can release this device.');
            Helpers::redirect('/cashier/ticket/' . $ticketId);
        }

        $verifyCode = strtoupper(trim($_POST['verify_code'] ?? ''));
        $verifyPin = trim($_POST['verify_pin'] ?? '');
        $idNote = trim($_POST['id_note'] ?? '');

        $pinMatched = ($verifyCode === $ticket['ticket_code'] && hash_equals($ticket['portal_pin'], $verifyPin));
        if (!$pinMatched && $idNote === '') {
            Helpers::flash('danger', 'Release verification failed: provide matching Ticket Code + Portal PIN, or enter an ID verification note.');
            Helpers::redirect('/cashier/ticket/' . $ticketId);
        }

        $note = $pinMatched
            ? 'Verified Ticket Code + Portal PIN' . ($idNote !== '' ? ' | ' . $idNote : '')
            : 'Verified via ID Note: ' . $idNote;

        $this->tickets->markReleased($ticketId, $note);
        // Change status without generic email, then send rich E-Receipt email + SMS
        $this->tickets->changeStatus($ticketId, 'Released', $note, null, false);

        $updatedTicket = $this->tickets->findFullById($ticketId);
        $invoice = $this->invoices->findByTicketId($ticketId);
        (new NotificationService())->notifyReleasedWithReceipt($updatedTicket, $invoice);

        Helpers::flash('success', "Device for Ticket {$ticket['ticket_code']} has been Released and E-Receipt sent to customer!");
        Helpers::redirect('/cashier/ticket/' . $ticketId);
    }
}
