<?php
declare(strict_types=1);

namespace App\Services;

/** Same-page stock invoice / adjustment replay guard; independent of CSRF. */
final class SupplySubmission
{
    private const KEY = 'supply_submissions';

    public static function issue(int $userId): string
    {
        self::prune();
        while (count($_SESSION[self::KEY]) >= 40) {
            array_shift($_SESSION[self::KEY]);
        }
        $token = bin2hex(random_bytes(32));
        $_SESSION[self::KEY][$token] = ['user_id' => $userId, 'created_at' => time(), 'action' => null, 'result' => null];
        return $token;
    }

    public static function lookup(mixed $token, int $userId, string $action): ?array
    {
        self::prune();
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return null;
        }
        $entry = $_SESSION[self::KEY][$token] ?? null;
        if (!is_array($entry) || ($entry['user_id'] ?? null) !== $userId
            || ($entry['action'] !== null && $entry['action'] !== $action)) {
            return null;
        }
        return $entry;
    }

    /** Call immediately after a committed stock transaction, while the PHP session is locked. */
    public static function complete(string $token, int $userId, string $action, array $result): void
    {
        // Do not expire an already-validated form between its database commit and
        // completion marker, even when the transaction crossed the expiry boundary.
        $entry = $_SESSION[self::KEY][$token] ?? null;
        if (!is_array($entry) || $entry['user_id'] !== $userId || $entry['result'] !== null
            || ($entry['action'] !== null && $entry['action'] !== $action)) {
            throw new \LogicException('This stock form has already been processed or expired.');
        }
        $_SESSION[self::KEY][$token]['action'] = $action;
        $_SESSION[self::KEY][$token]['result'] = $result;
    }

    private static function prune(): void
    {
        $entries = $_SESSION[self::KEY] ?? [];
        $now = time();
        $_SESSION[self::KEY] = array_filter(is_array($entries) ? $entries : [], static fn($entry): bool =>
            is_array($entry) && is_int($entry['created_at'] ?? null)
            && $entry['created_at'] <= $now && $entry['created_at'] > $now - 7200);
    }
}
