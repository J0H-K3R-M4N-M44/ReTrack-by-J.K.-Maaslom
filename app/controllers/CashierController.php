<?php

namespace App\Controllers;

use App\Core\ApiResponse;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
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
use App\Services\IntakeWorkflow;
use App\Services\InvoiceAmounts;
use App\Services\NotificationService;
use App\Services\PaymentSubmission;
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
        $activeTab = is_string($_GET['tab'] ?? null) ? $_GET['tab'] : 'intake';

        $counts = $search === '' ? $this->tickets->queueCounts($branchId) : [];
        $filters = ['branch_id'=>$branchId, 'code'=>$search];
        if ($search === '') {
            $activeTab = is_string($activeTab) && isset($counts[$activeTab]) ? $activeTab : 'intake';
            $filters['queue'] = $activeTab;
        }
        $pagination = $this->tickets->ticketPage($filters, (int)($_GET['page'] ?? 1), $counts[$activeTab] ?? null);

        View::render('cashier/dashboard', [
            'title' => 'Cashier Cash Desk',
            'search' => $search,
            'activeTab' => $activeTab,
            'pagination' => $pagination,
            'counts' => $counts,
        ]);
    }

    public function showIntake(): void
    {
        $user = Auth::requireRole(['cashier']);
        $form = IntakeWorkflow::open($user, $_GET['draft'] ?? null);
        if ($form['ticket_id'] !== null) {
            Helpers::redirect('/cashier/slip/' . $form['ticket_id']);
        }
        $technicians = $this->users->techniciansByBranch((int) $user['branch_id']);
        $catalog = (new CatalogModel())->getIntakeCatalogPayload();

        View::render('cashier/intake', [
            'title' => 'New Device Intake',
            'technicians' => $technicians,
            'catalog' => $catalog,
            'intakeDraft' => $form['draft'],
            'intakeErrors' => $form['errors'],
            'intakeSubmissionToken' => $form['token'],
            'intakePhotoNotice' => $form['photo_notice'],
        ]);
    }

    public function storeIntake(): void
    {
        $user = Auth::requireRole(['cashier']);
        Csrf::verifyOrFail();
        $branchId = (int) $user['branch_id'];
        $form = IntakeWorkflow::get($user, $_POST['intake_submission_token'] ?? null);
        if ($form !== null && $form['ticket_id'] !== null) {
            // The normal PHP session lock serializes repeated submissions from
            // this browser. Do not recreate uploads, tickets, or notifications.
            Helpers::flash('info', 'This intake was already created. Opening its original slip.');
            Helpers::redirect('/cashier/slip/' . $form['ticket_id']);
        }

        $validated = IntakeWorkflow::validate($_POST);
        $draft = $validated['draft'];
        $values = $validated['values'];
        $errors = $validated['errors'];
        $photo = $_FILES['intake_photo'] ?? null;
        $photoSupplied = $photo !== null && (!is_array($photo) || ($photo['error'] ?? null) !== UPLOAD_ERR_NO_FILE);
        $photoNotice = $photoSupplied
            ? 'Files cannot be restored after a failed submission. Select the arrival photo again if you want to attach it.'
            : '';

        if ($form === null) {
            $form = IntakeWorkflow::open($user);
            $errors['_form'] = 'This intake form expired or has already left this session. Review the restored details and submit again; no ticket was created by this request.';
            $this->returnToIntake($user, $form['token'], $draft, $errors, $photoNotice);
        }
        $token = $form['token'];

        if ($photoSupplied) {
            if (!is_array($photo) || !is_int($photo['error'] ?? null)) {
                $errors['intake_photo'] = 'Choose one JPG, PNG, or WEBP image.';
            } elseif ($photo['error'] !== UPLOAD_ERR_OK) {
                $errors['intake_photo'] = in_array($photo['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                    ? 'The arrival photo exceeds the upload limit. Choose an image no larger than 2 MB.'
                    : 'The arrival photo did not upload completely. Select it again.';
            } elseif (!is_string($photo['tmp_name'] ?? null) || !is_int($photo['size'] ?? null)
                || $photo['size'] < 0 || !is_uploaded_file($photo['tmp_name'])) {
                $errors['intake_photo'] = 'The arrival photo could not be read. Select one image again.';
            }
        }
        if ($errors) {
            $this->returnToIntake($user, $token, $draft, $errors, $photoNotice);
        }

        $technicianId = $values['technician_id'];
        $customerData = [
            'full_name' => $values['customer_name'],
            'contact_number' => $values['contact_number'],
            'email' => $values['email'],
        ];
        $existingCustomerId = $values['existing_customer_id'];
        try {
            if ($technicianId !== null) {
                $tech = $this->users->find($technicianId);
                if (!$tech || $tech['role'] !== 'technician' || empty($tech['is_active'])
                    || (int) $tech['branch_id'] !== $branchId) {
                    $errors['technician_id'] = 'Choose an active technician in your branch, or assign the device later.';
                }
            }
            if ($existingCustomerId !== null) {
                $query = Database::getConnection()->prepare('SELECT id, full_name, contact_number, email FROM customers WHERE id = :id LIMIT 1');
                $query->execute(['id' => $existingCustomerId]);
                $existingCustomer = $query->fetch();
                if (!$existingCustomer || !IntakeWorkflow::customerMatches($existingCustomer, $customerData)) {
                    $errors['existing_customer_id'] = 'The selected customer details changed. Search for the customer again, or clear the selection to create a new customer record.';
                }
            }
        } catch (\Throwable $error) {
            error_log('RepairTrack intake validation lookup failed: ' . get_class($error));
            $errors['_form'] = 'Current customer or technician details could not be checked. Your entries are restored; try again when the connection is available.';
        }
        if ($errors) {
            $this->returnToIntake($user, $token, $draft, $errors, $photoNotice);
        }

        // Retain the reviewed values through recoverable upload/creation errors.
        IntakeWorkflow::preserve($user, $token, $draft, []);
        $photoPath = null;
        try {
            if ($photoSupplied) {
                $photoPath = Helpers::handleImageUpload($photo, 'intake');
            }
        } catch (\Throwable $error) {
            $message = $error instanceof \RuntimeException ? $error->getMessage() : 'The arrival photo could not be saved. Choose a JPG, PNG, or WEBP image no larger than 2 MB.';
            $this->returnToIntake($user, $token, $draft, ['intake_photo' => $message], $photoNotice);
        }

        try {
            $ticketCode = CodeGenerator::generateTicketCode();
            $portalPin = CodeGenerator::extractPortalPin($values['contact_number']);
            $qrToken = QrService::generateToken();
            $qrPath = QrService::generateForTicket($ticketCode, $qrToken);
            $ticketId = $this->tickets->createIntake($customerData, [
                'ticket_code' => $ticketCode,
                'portal_pin' => $portalPin,
                'branch_id' => $branchId,
                'cashier_id' => (int) $user['id'],
                'technician_id' => $technicianId,
                'device_type' => $values['device_type'],
                'brand' => $values['brand'],
                'model' => $values['model'],
                'serial_imei' => $values['serial_imei'],
                'accessories' => $values['accessories'] ?: 'None',
                'reported_issue' => $values['reported_issue'],
                'intake_type' => $values['intake_type'],
                'courier_name' => $values['courier_name'],
                'courier_tracking_no' => $values['courier_tracking_no'],
                'arrival_condition_notes' => $values['arrival_condition_notes'],
                'intake_photo_path' => $photoPath,
                'qr_code_path' => $qrPath,
                'qr_token' => $qrToken,
            ], $existingCustomerId);
        } catch (\DomainException $error) {
            $this->removeFailedIntakePhoto($photoPath);
            $this->returnToIntake($user, $token, $draft, ['existing_customer_id' => $error->getMessage()], $photoNotice);
        } catch (\Throwable $error) {
            $this->removeFailedIntakePhoto($photoPath);
            error_log('RepairTrack intake creation failed: ' . get_class($error));
            $this->returnToIntake($user, $token, $draft, [
                '_form' => 'The intake could not be completed. Your entered details are restored. Check the cash desk before retrying if the connection was interrupted.',
            ], $photoNotice);
        }

        // Mark the committed ticket before any optional work. A notification or
        // catalog failure must never turn a retry into another intake.
        IntakeWorkflow::complete($user, $token, $ticketId);
        $warnings = [];
        if ($values['save_to_catalog'] && in_array('__other__', [$draft['device_type'], $draft['brand'], $draft['model']], true)) {
            try {
                $catalogModel = new CatalogModel();
                $pdo = Database::getConnection();
                $typeQuery = $pdo->prepare("SELECT id FROM catalog_entries WHERE kind = 'type' AND name = :name LIMIT 1");
                $typeQuery->execute(['name' => $values['device_type']]);
                $typeId = (int) ($typeQuery->fetchColumn() ?: $catalogModel->addType($values['device_type']));
                $brandQuery = $pdo->prepare("SELECT id FROM catalog_entries WHERE kind = 'brand' AND parent_id = :type_id AND name = :name LIMIT 1");
                $brandQuery->execute(['type_id' => $typeId, 'name' => $values['brand']]);
                $brandId = (int) ($brandQuery->fetchColumn() ?: $catalogModel->addBrand($typeId, $values['brand']));
                $modelQuery = $pdo->prepare("SELECT id FROM catalog_entries WHERE kind = 'model' AND parent_id = :brand_id AND name = :name LIMIT 1");
                $modelQuery->execute(['brand_id' => $brandId, 'name' => $values['model']]);
                if (!$modelQuery->fetchColumn()) {
                    $catalogModel->addModel($brandId, $values['model']);
                }
            } catch (\Throwable $error) {
                error_log('RepairTrack intake catalog update failed: ' . get_class($error));
                $warnings[] = 'Custom device values could not be added to the catalog.';
            }
        }

        try {
            $ticket = $this->tickets->findFullById($ticketId);
        } catch (\Throwable $error) {
            $ticket = null;
            error_log('RepairTrack intake follow-up lookup failed: ' . get_class($error));
        }
        if ($ticket) {
            try {
                $verification = new ContactVerificationService();
                $pdo = Database::getConnection();
                if ($verification->isRecentlyVerified('email', $values['email'])) {
                    $pdo->prepare('UPDATE customers SET email_verified_at = NOW() WHERE id = :id')->execute(['id' => $ticket['customer_id']]);
                }
                if ($verification->isRecentlyVerified('phone', $values['contact_number'])) {
                    $pdo->prepare('UPDATE customers SET phone_verified_at = NOW() WHERE id = :id')->execute(['id' => $ticket['customer_id']]);
                }
            } catch (\Throwable $error) {
                error_log('RepairTrack intake contact verification update failed: ' . get_class($error));
                $warnings[] = 'Contact verification markers could not be refreshed.';
            }
            try {
                (new NotificationService())->notifyIntake($ticket);
            } catch (\Throwable $error) {
                error_log('RepairTrack intake notification failed: ' . get_class($error));
                $warnings[] = 'The intake notification could not be completed. Give the customer the printed tracking details.';
            }
        } else {
            $warnings[] = 'The saved ticket could not be loaded for follow-up notifications. Open its slip again when the connection is restored.';
        }

        Helpers::flash('success', "Ticket {$ticketCode} created! Portal PIN: {$portalPin}.");
        if ($warnings) {
            Helpers::flash('warning', 'The ticket is saved. ' . implode(' ', $warnings));
        }
        Helpers::redirect('/cashier/slip/' . $ticketId);
    }

    private function returnToIntake(array $user, string $token, array $draft, array $errors, string $photoNotice = ''): never
    {
        IntakeWorkflow::preserve($user, $token, $draft, $errors, $photoNotice);
        Helpers::redirect('/cashier/intake?draft=' . rawurlencode($token));
    }

    private function removeFailedIntakePhoto(?string $photoPath): void
    {
        if ($photoPath !== null && preg_match('~^uploads/intake_[a-f0-9]{16}\.(jpg|png|webp)$~D', $photoPath)) {
            @unlink(dirname(__DIR__, 2) . '/public/' . $photoPath);
        }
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
        $billing = InvoiceAmounts::forTicket($ticket, $receipt, $invoice);
        $paymentSubmissionToken = $billing['ready']
            ? PaymentSubmission::issue((int) $user['id'], $ticketId, (int) $ticket['branch_id'])
            : '';

        View::render('cashier/ticket', [
            'title' => 'Cash Desk — ' . $ticket['ticket_code'],
            'ticket' => $ticket,
            'technicians' => $technicians,
            'quote' => $quote,
            'receipt' => $receipt,
            'comparison' => $comparison,
            'invoice' => $invoice,
            'paymentSubmissionToken' => $paymentSubmissionToken,
            'history' => $history,
            'messages' => $this->tickets->getMessages($ticketId),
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
        Csrf::verifyOrFail();
        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::redirect('/cashier');
        }
        Auth::assertBranchAccess((int) $ticket['branch_id']);
        $userId = (int) $user['id'];
        $branchId = (int) $ticket['branch_id'];
        $submissionToken = $_POST['payment_submission_token'] ?? null;
        $submission = PaymentSubmission::lookup($submissionToken, $userId, $ticketId, $branchId);
        if ($submission === null) {
            Helpers::flash('warning', 'This payment form expired or is no longer available in this session. Refresh the ticket and review its remaining balance before submitting again.');
            Helpers::redirect('/cashier/ticket/' . $ticketId);
        }
        if ($submission['invoice_id'] !== null) {
            Helpers::flash('info', 'This form already recorded its payment. The original invoice is shown below.');
            Helpers::redirect('/cashier/ticket/' . $ticketId);
        }

        try {
            $amount = InvoiceAmounts::cents($_POST['amount'] ?? '0', 'Payment amount') / 100;
            $method = $_POST['payment_method'] ?? 'Cash';
            if (!is_string($method) || !in_array($method, ['Cash', 'GCash', 'Maya', 'Bank Transfer', 'Card'], true)) {
                throw new \InvalidArgumentException('Choose a supported payment method.');
            }
            $refNo = $_POST['reference_no'] ?? '';
            if (!is_string($refNo) || mb_strlen(trim($refNo)) > 100) {
                throw new \InvalidArgumentException('Payment reference must not exceed 100 characters.');
            }
            $refNo = trim($refNo);
        } catch (\InvalidArgumentException $error) {
            Helpers::flash('danger', $error->getMessage());
            Helpers::redirect('/cashier/ticket/' . $ticketId);
        }

        $pdo = Database::getConnection();
        $readyForPickup = false;
        try {
            $pdo->beginTransaction();
            // The model locks and reloads this ticket, its existing invoice, and
            // the validated receipt. Display-only subtotal/fee inputs are ignored.
            $invoiceId = $this->invoices->createAndPay($ticket, $userId, 0, 0, $method, $amount, $refNo);
            $currentTicket = $this->tickets->findFullById($ticketId);
            $invoice = $this->invoices->findByTicketId($ticketId);
            if ($invoice && $invoice['payment_status'] === 'Paid'
                && $currentTicket['status'] === 'Repaired - For Validation'
                && ($currentTicket['release_method'] ?? 'Pickup') === 'Pickup') {
                $this->tickets->changeStatus($ticketId, 'Ready for Pickup', 'Invoice paid in full; ready for customer pickup.', null, false);
                $readyForPickup = true;
            }
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('RepairTrack payment failed: ' . get_class($error));
            $message = $error instanceof \RuntimeException && !$error instanceof \PDOException
                ? $error->getMessage()
                : 'The payment could not be confirmed. Review the invoice before trying again.';
            Helpers::flash('danger', $message);
            Helpers::redirect('/cashier/ticket/' . $ticketId);
        }

        // Complete before optional delivery work. The PHP session lock makes a
        // repeated submission of this form return the same successful invoice.
        PaymentSubmission::complete($submissionToken, $userId, $ticketId, $branchId, $invoiceId);
        if ($readyForPickup) {
            try {
                (new NotificationService())->notifyStatusChange($currentTicket, 'Ready for Pickup', 'Invoice paid in full; ready for customer pickup.');
            } catch (\Throwable $error) {
                error_log('RepairTrack paid-ticket notification failed: ' . get_class($error));
                Helpers::flash('warning', 'The payment is saved and the device is ready for pickup. Customer notification could not be confirmed.');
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
            || (!empty($ticket['repair_completed_at']) && (!$invDispatch || $invDispatch['payment_status'] !== 'Paid'))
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
