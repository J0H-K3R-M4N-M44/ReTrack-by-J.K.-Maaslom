<?php

namespace App\Controllers;

use App\Core\ApiResponse;
use App\Core\Auth;
use App\Core\Database;
use App\Models\TicketModel;
use App\Models\UserModel;
use App\Services\ContactValidator;
use App\Services\ContactVerificationService;
use App\Services\NotificationService;

/**
 * Versioned Notifications & Contact Verification API (/api/v1/*)
 * Supports both Customers and Staff.
 */
class NotificationApiController
{
    /**
     * POST /api/v1/validate/contact
     * Live format validation & normalization for email and/or phone.
     */
    public function validateContact(): void
    {
        if (!Auth::user() && !Auth::customerTicket()) {
            ApiResponse::error('UNAUTHENTICATED', 'Authentication required.', 401);
        }

        $email = $_POST['email'] ?? null;
        $phone = $_POST['phone'] ?? null;
        if ($email === null && $phone === null) {
            $json = json_decode((string) file_get_contents('php://input'), true);
            if (is_array($json)) {
                $email = $json['email'] ?? null;
                $phone = $json['phone'] ?? null;
            }
        }

        $out = [];
        if ($email !== null) {
            $out['email'] = ContactValidator::validateEmail((string) $email);
        }
        if ($phone !== null) {
            $out['phone'] = ContactValidator::validatePhone((string) $phone);
        }

        ApiResponse::ok($out);
    }

    /**
     * POST /api/v1/verify/send
     * Sends a 6-digit OTP to an email or phone number (Customer or Staff).
     */
    public function sendVerification(): void
    {
        $staff = Auth::user();
        if (!$staff && !Auth::customerTicket()) {
            ApiResponse::error('UNAUTHENTICATED', 'Authentication required.', 401);
        }

        $channel = strtolower(trim((string) ($_POST['channel'] ?? '')));
        $value = trim((string) ($_POST['value'] ?? ''));

        if ($channel === '' || $value === '') {
            ApiResponse::error('INVALID_INPUT', 'Channel (email or phone) and value are required.', 422);
        }

        try {
            $svc = new ContactVerificationService();
            $result = $svc->sendCode($channel, $value, $staff ? (int) $staff['id'] : null);
            ApiResponse::ok($result);
        } catch (\Throwable $e) {
            ApiResponse::error('VALIDATION_FAILED', $e->getMessage(), 422);
        }
    }

    /**
     * POST /api/v1/verify/confirm
     * Verifies a 6-digit OTP code for an email or phone number.
     */
    public function confirmVerification(): void
    {
        if (!Auth::user() && !Auth::customerTicket()) {
            ApiResponse::error('UNAUTHENTICATED', 'Authentication required.', 401);
        }

        $channel = strtolower(trim((string) ($_POST['channel'] ?? '')));
        $value = trim((string) ($_POST['value'] ?? ''));
        $code = trim((string) ($_POST['code'] ?? ''));

        $svc = new ContactVerificationService();
        $res = $svc->verifyCode($channel, $value, $code);

        if (!$res['ok']) {
            ApiResponse::error('VERIFICATION_FAILED', $res['error'] ?? 'Verification failed.', 422);
        }

        ApiResponse::ok([
            'verified' => true,
            'channel' => $channel,
            'normalized' => $res['normalized'],
        ]);
    }

    /**
     * POST /api/v1/notifications/send
     * Staff API endpoint to send an email/SMS notification to a Customer (by ticket_id) or Staff (by staff_user_id).
     */
    public function sendNotification(): void
    {
        $user = Auth::user();
        if (!$user) {
            ApiResponse::error('UNAUTHENTICATED', 'Staff authentication required.', 401);
        }

        $subject = trim((string) ($_POST['subject'] ?? 'RepairTrack Update'));
        $message = trim((string) ($_POST['message'] ?? ''));
        $ticketId = !empty($_POST['ticket_id']) ? (int) $_POST['ticket_id'] : null;
        $staffUserId = !empty($_POST['staff_user_id']) ? (int) $_POST['staff_user_id'] : null;

        if ($message === '') {
            ApiResponse::error('INVALID_INPUT', 'Notification message is required.', 422);
        }

        $notifier = new NotificationService();

        if ($staffUserId !== null) {
            $targetStaff = (new UserModel())->find($staffUserId);
            if (!$targetStaff || empty($targetStaff['is_active'])) {
                ApiResponse::error('NOT_FOUND', 'Active staff user not found.', 404);
            }
            if ($user['role'] !== 'admin' && $targetStaff['role'] !== 'admin' && (int) $targetStaff['branch_id'] !== (int) $user['branch_id']) {
                ApiResponse::error('FORBIDDEN_BRANCH', 'Cannot notify staff in another branch.', 403);
            }
            if ($ticketId !== null) {
                $tRow = (new TicketModel())->findFullById($ticketId);
                if (!$tRow) {
                    ApiResponse::error('NOT_FOUND', 'Ticket not found.', 404);
                }
                if ($user['role'] !== 'admin' && (int) $tRow['branch_id'] !== (int) $user['branch_id']) {
                    ApiResponse::error('FORBIDDEN_BRANCH', 'Ticket belongs to another branch.', 403);
                }
            }
            $notifier->notifyStaff($targetStaff, $subject, $message, 'api_staff_notice', $ticketId);
            ApiResponse::ok(['dispatched_to' => 'staff', 'recipient' => $targetStaff['email']]);
        }

        if ($ticketId !== null) {
            $ticket = (new TicketModel())->findFullById($ticketId);
            if (!$ticket) {
                ApiResponse::error('NOT_FOUND', 'Ticket not found.', 404);
            }
            if ($user['role'] !== 'admin' && (int) $ticket['branch_id'] !== (int) $user['branch_id']) {
                ApiResponse::error('FORBIDDEN_BRANCH', 'Ticket belongs to another branch.', 403);
            }
            $html = $notifier->renderTemplate($subject, '<p>' . nl2br(\App\Core\Helpers::e($message)) . '</p>');
            $notifier->sendEmail($ticket['customer_email'], $ticket['customer_name'], '[RepairTrack] ' . $subject, $html, 'api_customer_notice', $ticketId);
            $notifier->sendSms($ticket['customer_contact'], "RepairTrack ({$ticket['ticket_code']}): {$message}", 'api_customer_notice', $ticketId);
            ApiResponse::ok(['dispatched_to' => 'customer', 'ticket_code' => $ticket['ticket_code']]);
        }

        ApiResponse::error('INVALID_TARGET', 'Provide either ticket_id or staff_user_id.', 422);
    }

    /**
     * GET /api/v1/notifications/logs
     * Admin-only paginated JSON view of email & SMS notification logs.
     */
    public function logs(): void
    {
        $user = Auth::user();
        if (!$user) {
            ApiResponse::error('UNAUTHENTICATED', 'Authentication required.', 401);
        }
        if ($user['role'] !== 'admin') {
            ApiResponse::error('FORBIDDEN_ROLE', 'Admin access required.', 403);
        }

        $limit = max(1, min(100, (int) ($_GET['limit'] ?? 25)));
        $pdo = Database::getConnection();

        $emails = $pdo->query("SELECT * FROM rt_notifications_log ORDER BY id DESC LIMIT {$limit}")->fetchAll();
        $sms = $pdo->query("SELECT * FROM rt_sms_logs ORDER BY id DESC LIMIT {$limit}")->fetchAll();

        ApiResponse::ok([
            'emails' => $emails,
            'sms' => $sms,
        ]);
    }
}
