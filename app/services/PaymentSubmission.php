<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Same-form/session payment replay protection. PHP's session lock serializes
 * requests using the same token; database row locks protect balance writes.
 */
final class PaymentSubmission
{
    private const SESSION_KEY = 'payment_submissions';
    private const LIFETIME = 7200;
    private const LIMIT = 30;

    public static function issue(int $userId, int $ticketId, int $branchId): string
    {
        self::prune();
        while (count($_SESSION[self::SESSION_KEY]) >= self::LIMIT) {
            array_shift($_SESSION[self::SESSION_KEY]);
        }
        $token = bin2hex(random_bytes(32));
        $_SESSION[self::SESSION_KEY][$token] = [
            'user_id' => $userId, 'ticket_id' => $ticketId, 'branch_id' => $branchId,
            'created_at' => time(), 'invoice_id' => null,
        ];
        return $token;
    }

    public static function lookup(mixed $token, int $userId, int $ticketId, int $branchId): ?array
    {
        self::prune();
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return null;
        }
        $entry = $_SESSION[self::SESSION_KEY][$token] ?? null;
        return self::matches($entry, $userId, $ticketId, $branchId) ? $entry : null;
    }

    /** Call immediately after the database transaction commits, before notifications. */
    public static function complete(string $token, int $userId, int $ticketId, int $branchId, int $invoiceId): void
    {
        $entry = $_SESSION[self::SESSION_KEY][$token] ?? null;
        if ($invoiceId <= 0 || !self::matches($entry, $userId, $ticketId, $branchId)) {
            throw new \LogicException('Payment submission no longer belongs to this form.');
        }
        if ($entry['invoice_id'] !== null && $entry['invoice_id'] !== $invoiceId) {
            throw new \LogicException('Payment submission already completed for another invoice.');
        }
        $_SESSION[self::SESSION_KEY][$token]['invoice_id'] = $invoiceId;
    }

    private static function matches(mixed $entry, int $userId, int $ticketId, int $branchId): bool
    {
        return is_array($entry)
            && ($entry['user_id'] ?? null) === $userId
            && ($entry['ticket_id'] ?? null) === $ticketId
            && ($entry['branch_id'] ?? null) === $branchId
            && array_key_exists('invoice_id', $entry)
            && ($entry['invoice_id'] === null || (is_int($entry['invoice_id']) && $entry['invoice_id'] > 0));
    }

    private static function prune(): void
    {
        $entries = $_SESSION[self::SESSION_KEY] ?? [];
        $now = time();
        if (!is_array($entries)) {
            $entries = [];
        }
        $_SESSION[self::SESSION_KEY] = array_filter($entries, static function ($entry, $token) use ($now): bool {
            return is_string($token) && preg_match('/^[a-f0-9]{64}$/D', $token)
                && is_array($entry) && is_int($entry['created_at'] ?? null)
                && $entry['created_at'] <= $now && $entry['created_at'] > $now - self::LIFETIME;
        }, ARRAY_FILTER_USE_BOTH);
    }
}
