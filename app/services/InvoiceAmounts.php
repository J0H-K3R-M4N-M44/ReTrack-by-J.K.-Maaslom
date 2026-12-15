<?php
declare(strict_types=1);

namespace App\Services;

/** Canonical invoice amounts. Submitted subtotal/fee fields are display values only. */
final class InvoiceAmounts
{
    public const MAX_CENTS = 9999999999; // DECIMAL(10,2)

    private const BILLABLE_STATUSES = [
        'Repaired - For Validation', 'Unrepairable - Ready for Return',
        'Denied - Ready for Return', 'Quote Expired', 'Ready for Pickup', 'Out for Delivery',
    ];

    /** Read a finite, non-negative decimal amount without accepting fractional cents. */
    public static function cents(mixed $value, string $label = 'Amount'): int
    {
        if (is_string($value)) {
            $value = trim($value);
            if (strlen($value) > 12 || !preg_match('/^(?:\d{1,8}(?:\.\d{1,2})?|\.\d{1,2})$/D', $value)) {
                throw new \InvalidArgumentException($label . ' must be a non-negative amount with at most two decimal places.');
            }
            $value = (float) $value;
        }
        if ((!is_int($value) && !is_float($value)) || !is_finite((float) $value) || $value < 0) {
            throw new \InvalidArgumentException($label . ' must be a finite, non-negative amount.');
        }
        if ($value > self::MAX_CENTS / 100) {
            throw new \InvalidArgumentException($label . ' exceeds the supported amount.');
        }
        $cents = (int) round($value * 100);
        if (abs((float) $value - $cents / 100) > 0.0000001) {
            throw new \InvalidArgumentException($label . ' must use at most two decimal places.');
        }
        return $cents;
    }

    /**
     * Return a stable shape for both the payment screen and the locked write path.
     * Existing invoice totals win. Repairs use the validated final receipt; returns
     * use only the fee already recorded on the ticket, including an explicit zero.
     */
    public static function forTicket(array $ticket, ?array $receipt = null, ?array $invoice = null): array
    {
        $result = [
            'subtotal' => 0.0, 'diagnostic_fee' => 0.0, 'total_amount' => 0.0,
            'remaining_balance' => 0.0, 'total_cents' => 0, 'remaining_cents' => 0,
            'ready' => false, 'message' => 'Payment is not available at this repair stage.', 'source' => 'none',
        ];
        $status = (string) ($ticket['status'] ?? '');
        $billable = in_array($status, self::BILLABLE_STATUSES, true);
        try {
            if ($invoice !== null) {
                $subtotal = self::cents($invoice['subtotal'] ?? 0, 'Invoice subtotal');
                $diagnostic = self::cents($invoice['diagnostic_fee'] ?? 0, 'Invoice diagnostic fee');
                $total = self::cents($invoice['total_amount'] ?? 0, 'Invoice total');
                $paid = self::cents($invoice['amount_paid'] ?? 0, 'Paid amount');
                $result['source'] = 'invoice';
                $result['ready'] = $billable && ($invoice['payment_status'] ?? '') !== 'Paid';
                $result['message'] = ($invoice['payment_status'] ?? '') === 'Paid'
                    ? 'This invoice is already paid in full.'
                    : ($billable ? 'The existing invoice fixes the charges. Record only the remaining balance.' : $result['message']);
            } elseif (in_array($status, ['Unrepairable - Ready for Return', 'Denied - Ready for Return', 'Quote Expired'], true)) {
                $subtotal = 0;
                $diagnostic = self::cents($ticket['diagnostic_fee'] ?? 0, 'Ticket diagnostic fee');
                $total = $diagnostic;
                $paid = 0;
                $result['source'] = 'diagnostic';
                $result['ready'] = true;
                $result['message'] = $total > 0
                    ? 'Charges use the diagnostic fee recorded on this return ticket.'
                    : 'No diagnostic fee is recorded for this return. No payment is due.';
            } elseif ($billable && (
                $status === 'Repaired - For Validation' || !empty($ticket['repair_completed_at']) || $receipt !== null
            )) {
                $subtotal = $receipt !== null ? self::cents($receipt['total_amount'] ?? 0, 'Receipt total') : 0;
                $diagnostic = 0;
                $total = $subtotal;
                $paid = 0;
                $result['source'] = 'receipt';
                $result['ready'] = $receipt !== null && !empty($receipt['validated_at']) && $total > 0;
                $result['message'] = $receipt === null || empty($receipt['validated_at'])
                    ? 'Validate the final technician receipt before recording payment.'
                    : ($total <= 0
                        ? 'A repaired device requires a positive validated receipt total.'
                        : 'Charges use the validated final receipt. No diagnostic fee is added.');
            } elseif ($billable) {
                // A return may already be awaiting pickup or dispatched without a repair receipt.
                $subtotal = 0;
                $diagnostic = self::cents($ticket['diagnostic_fee'] ?? 0, 'Ticket diagnostic fee');
                $total = $diagnostic;
                $paid = 0;
                $result['source'] = 'diagnostic';
                $result['ready'] = true;
                $result['message'] = $total > 0
                    ? 'Charges use the diagnostic fee recorded on this return ticket.'
                    : 'No payment is due for this return.';
            } else {
                return $result;
            }
            if ($subtotal + $diagnostic > self::MAX_CENTS || $paid > $total) {
                throw new \InvalidArgumentException('The recorded invoice amounts need review.');
            }
            $remaining = max(0, $total - $paid);
            return array_replace($result, [
                'subtotal' => $subtotal / 100, 'diagnostic_fee' => $diagnostic / 100,
                'total_amount' => $total / 100, 'remaining_balance' => $remaining / 100,
                'total_cents' => $total, 'remaining_cents' => $remaining,
            ]);
        } catch (\InvalidArgumentException $error) {
            $result['ready'] = false;
            $result['message'] = $error->getMessage() . ' Review the billing record before recording a payment.';
            return $result;
        }
    }
}
