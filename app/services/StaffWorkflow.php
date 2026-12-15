<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Read-only guidance for staff workspaces. Controllers remain authoritative for
 * permissions, transitions, payment amounts, reservations, and release checks.
 */
final class StaffWorkflow
{
    public static function stages(): array
    {
        return [
            'intake' => ['label' => 'Intake', 'icon' => 'bi-inbox'],
            'diagnosis' => ['label' => 'Diagnosis', 'icon' => 'bi-search'],
            'approval' => ['label' => 'Approval', 'icon' => 'bi-check2-square'],
            'repair' => ['label' => 'Repair', 'icon' => 'bi-tools'],
            'checkout' => ['label' => 'Checkout / return', 'icon' => 'bi-receipt'],
            'released' => ['label' => 'Released', 'icon' => 'bi-box-arrow-up-right'],
        ];
    }

    public static function stage(string $status): ?string
    {
        return match ($status) {
            'Received' => 'intake',
            'Diagnosing' => 'diagnosis',
            'Awaiting Admin Validation', 'Awaiting Customer Approval' => 'approval',
            'In Repair', 'Waiting for Parts' => 'repair',
            'Repaired - For Validation', 'Ready for Pickup', 'Out for Delivery',
            'Denied - Ready for Return', 'Unrepairable - Ready for Return', 'Quote Expired' => 'checkout',
            'Released' => 'released',
            default => null,
        };
    }

    private static function next(string $title, string $description, string $label, string $target, string $tone = 'action'): array
    {
        return compact('title', 'description', 'label', 'target', 'tone');
    }

    public static function cashier(array $ticket, ?array $receipt, ?array $invoice, array $user, array $billing): array
    {
        $status = (string) ($ticket['status'] ?? '');
        $isStaff = in_array($user['role'] ?? '', ['cashier', 'admin'], true);
        $paid = $invoice && ($invoice['payment_status'] ?? '') === 'Paid';
        $returnStatus = in_array($status, ['Denied - Ready for Return', 'Unrepairable - Ready for Return', 'Quote Expired'], true);
        $releaseStatuses = ['Repaired - For Validation', 'Ready for Pickup', 'Out for Delivery',
            'Denied - Ready for Return', 'Unrepairable - Ready for Return', 'Quote Expired'];
        $requiresPaid = $status === 'Repaired - For Validation' || !empty($ticket['repair_completed_at'])
            || (float) ($ticket['diagnostic_fee'] ?? 0) > 0.009 || $invoice !== null;
        $financiallyClear = !$requiresPaid || $paid;
        $handlerAllowed = empty($ticket['release_handler_id']) || ($user['role'] ?? '') === 'admin'
            || (int) $ticket['release_handler_id'] === (int) ($user['id'] ?? 0);
        $canValidate = $isStaff && $status === 'Repaired - For Validation' && $receipt && empty($receipt['validated_at']);
        $canPay = $isStaff && !empty($billing['ready']);
        $canRelease = $isStaff && in_array($status, $releaseStatuses, true) && $financiallyClear && $handlerAllowed;
        $canDispatch = $isStaff && in_array($status, array_diff($releaseStatuses, ['Out for Delivery']), true) && $financiallyClear;
        $canAssign = $isStaff && $status !== 'Released';

        $next = self::next('Follow the repair progress', 'The technician or customer is handling the current stage. Review the device details and recorded updates.', 'View history', '#staffHistory', 'waiting');
        if ($status === 'Released') {
            $next = self::next('Device released', 'The handoff is complete. The recorded verification and invoice remain available below.', 'View release record', '#staffRelease', 'complete');
        } elseif ($status === 'Received' && empty($ticket['technician_id'])) {
            $next = self::next('Assign a branch technician', 'Choose who will inspect this device and prepare the repair quote.', 'Assign technician', '#staffAssignment');
        } elseif ($status === 'Repaired - For Validation' && !$receipt) {
            $next = self::next('The final receipt is missing', 'The technician must submit the actual parts and labor before the cashier can validate the charges.', 'Review receipt status', '#staffReceipt', 'waiting');
        } elseif ($status === 'Repaired - For Validation' && empty($receipt['validated_at'])) {
            $next = self::next('Review the final receipt', 'Compare the actual items with the accepted quote, then validate the receipt before recording payment.', 'Review receipt', '#staffReceipt', 'attention');
        } elseif ($canPay && (!$returnStatus || $requiresPaid)) {
            $next = self::next('Settle the invoice', 'The bill uses the recorded repair receipt or diagnostic fee. Record the payment collected from the customer.', 'Record payment', '#staffPayment');
        } elseif ($canDispatch && ($ticket['release_method'] ?? '') === 'Delivery') {
            $next = self::next('Prepare courier dispatch', 'Confirm the courier and tracking number before marking this device out for delivery.', 'Arrange delivery', '#staffDispatch');
        } elseif ($canRelease) {
            $next = self::next($status === 'Out for Delivery' ? 'Confirm the delivery handoff' : 'Verify the customer and release', 'Use the matching ticket code and portal PIN, or record the government-ID verification performed.', 'Verify release', '#staffRelease');
        } elseif (!$handlerAllowed && $financiallyClear && in_array($status, $releaseStatuses, true)) {
            $next = self::next('Release is assigned to another handler', 'The assigned release handler or an administrator must complete the customer verification.', 'View release details', '#staffRelease', 'waiting');
        } elseif (in_array($status, $releaseStatuses, true) && !$financiallyClear) {
            $next = self::next('Complete billing before handoff', 'The invoice must be paid before this device can be dispatched or released.', 'Review billing', '#staffPayment', 'attention');
        }
        return $next + [
            'stage' => self::stage($status), 'can_assign' => $canAssign, 'can_validate' => (bool) $canValidate,
            'can_pay' => $canPay, 'can_dispatch' => $canDispatch, 'can_release' => $canRelease,
            'handler_allowed' => $handlerAllowed, 'financially_clear' => $financiallyClear,
        ];
    }

    public static function technician(array $ticket, ?array $quote, array $user): array
    {
        $status = (string) ($ticket['status'] ?? '');
        $canWork = ($user['role'] ?? '') === 'technician';
        $inRepair = in_array($status, ['In Repair', 'Waiting for Parts'], true);
        $canQuote = $canWork && $status === 'Diagnosing'
            && (!$quote || ($quote['status'] ?? '') === 'Returned for Revision');
        $canStart = $canWork && $status === 'Awaiting Customer Approval' && ($quote['status'] ?? '') === 'Approved by Customer';
        $next = self::stage($status) === 'checkout'
            ? self::next('The ticket is with the front desk', 'The cashier handles receipt validation, payment, and the final handoff. You can review the submitted work or add a customer update.', 'Review receipt', '#staffReceipt', 'waiting')
            : self::next('Review the ticket record', 'Review the device details and recorded history for the current repair stage.', 'Review activity', '#staffHistory', 'waiting');
        if (!$canWork) {
            $next = self::next('Administrator view', 'Review the quote, repair record, and conversation. Technicians perform bench actions; you can add customer updates and request parts.', 'Review activity', '#staffHistory', 'waiting');
        } elseif ($status === 'Received') {
            $next = self::next('Begin device diagnosis', 'Inspect the reported issue before preparing a repair quote.', 'Start diagnosis', '#staffActions');
        } elseif ($canQuote) {
            $next = self::next(($quote['status'] ?? '') === 'Returned for Revision' ? 'Revise the repair quote' : 'Prepare the repair quote', 'Itemize parts and labor, identify optional items, and submit the quote for administrator validation.', 'Build quote', '#staffQuote');
        } elseif ($status === 'Diagnosing' && $quote) {
            $next = self::next('Review the current quote', 'A quote already exists for this diagnosis. Review its decision and recorded history before taking another bench action.', 'Review quote', '#staffQuote', 'waiting');
        } elseif ($status === 'Awaiting Admin Validation') {
            $next = self::next('Waiting for quote validation', 'An administrator must validate the quote before the customer can make a decision.', 'Review submitted quote', '#staffQuote', 'waiting');
        } elseif ($canStart) {
            $next = self::next('The customer approved the quote', 'Start the repair to record its start time, then use the accepted items when preparing the final receipt.', 'Start repair', '#staffActions');
        } elseif ($status === 'Awaiting Customer Approval') {
            $next = self::next('Waiting for the customer decision', 'The customer can review the validated quote in the portal. Repair starts after approval.', 'Review quote', '#staffQuote', 'waiting');
        } elseif ($status === 'Waiting for Parts') {
            $next = self::next('Resume when parts are ready', 'Check the part requests and reserved stock, then resume the repair when the required items arrive.', 'Review bench actions', '#staffActions', 'attention');
        } elseif ($status === 'In Repair') {
            $next = self::next('Complete the repair and quality checks', 'Record the actual parts and labor used. Submitting the final receipt hands this ticket to the cashier for validation.', 'Prepare final receipt', '#staffReceipt');
        } elseif ($status === 'Released') {
            $next = self::next('This repair record is complete', 'Review the recorded work, customer updates, and release history.', 'View history', '#staffHistory', 'complete');
        }
        return $next + [
            'stage' => self::stage($status), 'can_work' => $canWork,
            'can_diagnose' => $canWork && $status === 'Received',
            'can_quote' => $canQuote, 'can_start' => $canStart,
            'in_repair' => $inRepair, 'can_finish' => $canWork && $inRepair,
            'can_unrepairable' => $canWork && ($inRepair || $status === 'Diagnosing'),
        ];
    }

    /** Guidance from the existing paginated queue row, without inventing totals. */
    public static function queueAction(array $ticket, string $role): array
    {
        $status = (string) ($ticket['status'] ?? '');
        if ($role === 'technician') {
            return match (true) {
                $status === 'Received' => ['label' => 'Begin diagnosis', 'target' => '#staffActions'],
                $status === 'Diagnosing' && !empty($ticket['quote_status']) && $ticket['quote_status'] !== 'Returned for Revision'
                    => ['label' => 'Review the latest quote and ticket stage', 'target' => '#staffQuote'],
                $status === 'Diagnosing' => ['label' => 'Prepare or revise the quote', 'target' => '#staffQuote'],
                $status === 'Awaiting Admin Validation' => ['label' => 'Waiting for administrator validation', 'target' => '#staffQuote'],
                $status === 'Awaiting Customer Approval' && ($ticket['quote_status'] ?? '') === 'Approved by Customer' => ['label' => 'Customer approved — start repair', 'target' => '#staffActions'],
                $status === 'Awaiting Customer Approval' => ['label' => 'Waiting for the customer decision', 'target' => '#staffQuote'],
                $status === 'In Repair' => ['label' => 'Update progress or prepare the final receipt', 'target' => '#staffReceipt'],
                $status === 'Waiting for Parts' => ['label' => 'Check parts and resume the repair', 'target' => '#staffActions'],
                $status === 'Released' => ['label' => 'Completed handoff — view the record', 'target' => '#staffHistory'],
                self::stage($status) === 'checkout' => ['label' => 'With the front desk for checkout or return', 'target' => '#staffReceipt'],
                default => ['label' => 'Review the ticket record', 'target' => '#staffDetails'],
            };
        }
        return match (true) {
            $status === 'Received' && empty($ticket['technician_id']) => ['label' => 'Assign a branch technician', 'target' => '#staffAssignment'],
            $status === 'Received', $status === 'Diagnosing' => ['label' => 'Follow diagnosis and assignment', 'target' => '#staffDetails'],
            $status === 'Repaired - For Validation' => ['label' => 'Review the final receipt and billing', 'target' => '#staffReceipt'],
            $status === 'Released' => ['label' => 'Completed handoff — view the record', 'target' => '#staffRelease'],
            $status === 'Out for Delivery' => ['label' => 'Confirm delivery and customer verification', 'target' => '#staffRelease'],
            in_array($status, ['Ready for Pickup', 'Denied - Ready for Return', 'Unrepairable - Ready for Return', 'Quote Expired'], true)
                && (($ticket['payment_status'] ?? '') === 'Paid' || (empty($ticket['invoice_id']) && (float) ($ticket['diagnostic_fee'] ?? 0) <= 0.009 && empty($ticket['repair_completed_at'])))
                => ['label' => 'Verify the customer before handoff', 'target' => '#staffRelease'],
            in_array($status, ['Ready for Pickup', 'Denied - Ready for Return', 'Unrepairable - Ready for Return', 'Quote Expired'], true)
                => ['label' => 'Review outstanding billing', 'target' => '#staffPayment'],
            default => ['label' => 'Review the current stage and updates', 'target' => '#staffDetails'],
        };
    }
}
