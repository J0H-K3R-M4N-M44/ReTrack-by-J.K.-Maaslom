<?php
declare(strict_types=1);

namespace App\Services;

/** Only the current session's successful board move may issue a short-lived undo. */
final class BoardUndo
{
    private const KEY = 'board_undo';

    public static function issue(array $user, array $before, string $afterStatus, string $fingerprint): string
    {
        self::prune();
        while (count($_SESSION[self::KEY]) >= 30) {
            array_shift($_SESSION[self::KEY]);
        }
        $token = bin2hex(random_bytes(32));
        $_SESSION[self::KEY][$token] = [
            'user_id' => (int) $user['id'], 'role' => $user['role'],
            'ticket_id' => (int) $before['id'], 'branch_id' => (int) $before['branch_id'],
            'before_status' => $before['status'], 'after_status' => $afterStatus,
            'repair_started_at' => $before['repair_started_at'] ?? null,
            'fingerprint' => $fingerprint, 'created_at' => time(),
        ];
        return $token;
    }

    public static function lookup(mixed $token, array $user, array $ticket, string $target, string $fingerprint): ?array
    {
        self::prune();
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return null;
        }
        $entry = $_SESSION[self::KEY][$token] ?? null;
        if (!is_array($entry) || $entry['user_id'] !== (int) $user['id'] || $entry['role'] !== $user['role']
            || $entry['ticket_id'] !== (int) $ticket['id'] || $entry['branch_id'] !== (int) $ticket['branch_id']
            || $entry['before_status'] !== $target || $entry['after_status'] !== $ticket['status']
            || !hash_equals($entry['fingerprint'], $fingerprint)) {
            return null;
        }
        return $entry;
    }

    public static function consume(string $token): void
    {
        unset($_SESSION[self::KEY][$token]);
    }

    private static function prune(): void
    {
        $entries = $_SESSION[self::KEY] ?? [];
        $now = time();
        $_SESSION[self::KEY] = array_filter(is_array($entries) ? $entries : [], static fn($entry): bool =>
            is_array($entry) && is_int($entry['created_at'] ?? null)
            && $entry['created_at'] <= $now && $entry['created_at'] > $now - 120);
    }
}
