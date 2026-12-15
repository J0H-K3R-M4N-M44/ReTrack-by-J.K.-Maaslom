<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Helpers;
use PDO;

/**
 * PasswordResetService
 * Handles both:
 *  1) Staff self-service email password reset (anti-enumeration + 60s cooldown + 30-min SHA-256 token)
 *  2) Admin-run password reset (sends reset email AND returns a one-time link if Admin needs manual handoff)
 */
class PasswordResetService
{
    public const TOKEN_TTL_SECONDS = 1800; // 30 minutes
    public const MIN_PASSWORD_LEN = 8;

    private PDO $db;
    private NotificationService $notifier;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->notifier = new NotificationService();
    }

    /**
     * Staff self-service forgot password request.
     * Silently skips missing/inactive/cooldown accounts to prevent user enumeration.
     */
    public function requestSelfReset(string $email): void
    {
        $cleanEmail = strtolower(trim($email));
        if (!filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare(
                'SELECT id, full_name, email FROM users WHERE email = :email AND is_active = 1 LIMIT 1 FOR UPDATE'
            );
            $st->execute(['email' => $cleanEmail]);
            $user = $st->fetch();

            if (!$user) {
                $this->db->commit();
                return;
            }

            $uid = (int) $user['id'];

            // 60-second cooldown per user
            $cool = $this->db->prepare(
                'SELECT id FROM password_reset_tokens
                 WHERE user_id = :uid AND created_at > DATE_SUB(NOW(), INTERVAL 60 SECOND)
                 LIMIT 1'
            );
            $cool->execute(['uid' => $uid]);
            if ($cool->fetch()) {
                $this->db->commit();
                return;
            }

            // Revoke earlier unused tokens for this user
            $this->db->prepare('DELETE FROM password_reset_tokens WHERE user_id = :uid AND used_at IS NULL')
                ->execute(['uid' => $uid]);

            $token = bin2hex(random_bytes(32));
            $hash = hash('sha256', $token);
            $expiresAt = date('Y-m-d H:i:s', time() + self::TOKEN_TTL_SECONDS);

            $this->db->prepare(
                'INSERT INTO password_reset_tokens (user_id, token_hash, issued_by_admin_id, expires_at, created_at)
                 VALUES (:uid, :hash, NULL, :exp, NOW())'
            )->execute([
                'uid'  => $uid,
                'hash' => $hash,
                'exp'  => $expiresAt,
            ]);

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        $resetUrl = Helpers::fullUrl('/staff/reset-password?token=' . rawurlencode($token));
        $emailSent = $this->dispatchResetEmail($user, $resetUrl, null);

        AuditLogger::log(
            'STAFF_PASSWORD_RESET_REQUESTED',
            'user',
            (int) $user['id'],
            null,
            'Self-service password reset requested (' . ($emailSent ? 'email sent' : 'email logged') . ')'
        );
    }

    /**
     * Admin-triggered reset for any staff user (sends email + returns one-time URL for fallback/audit).
     */
    public function adminIssueReset(int $targetUserId, int $adminId, bool $sendEmail = true): array
    {
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare(
                'SELECT id, full_name, email, role, is_active FROM users WHERE id = :id LIMIT 1 FOR UPDATE'
            );
            $st->execute(['id' => $targetUserId]);
            $user = $st->fetch();
            if (!$user) {
                throw new \RuntimeException('Staff account not found.');
            }
            if (!(int) $user['is_active']) {
                throw new \RuntimeException('Cannot issue a password reset for a disabled account. Re-enable the account first.');
            }

            $this->db->prepare('DELETE FROM password_reset_tokens WHERE user_id = :uid AND used_at IS NULL')
                ->execute(['uid' => $targetUserId]);

            $token = bin2hex(random_bytes(32));
            $hash = hash('sha256', $token);
            $expiresAt = date('Y-m-d H:i:s', time() + self::TOKEN_TTL_SECONDS);

            $this->db->prepare(
                'INSERT INTO password_reset_tokens (user_id, token_hash, issued_by_admin_id, expires_at, created_at)
                 VALUES (:uid, :hash, :aid, :exp, NOW())'
            )->execute([
                'uid'  => $targetUserId,
                'hash' => $hash,
                'aid'  => $adminId,
                'exp'  => $expiresAt,
            ]);

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        $resetUrl = Helpers::fullUrl('/staff/reset-password?token=' . rawurlencode($token));
        $emailSent = false;
        if ($sendEmail) {
            $emailSent = $this->dispatchResetEmail($user, $resetUrl, $adminId);
        }

        AuditLogger::log(
            'ADMIN_PASSWORD_RESET_ISSUED',
            'user',
            $targetUserId,
            null,
            sprintf('Admin issued password reset link for %s (%s)', $user['email'], $emailSent ? 'email sent' : 'link generated')
        );

        return [
            'user'       => $user,
            'reset_url'  => $resetUrl,
            'email_sent' => $emailSent,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Check whether a raw 64-hex token corresponds to an active, unused, unexpired reset record.
     */
    public function validateToken(string $token): ?array
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return null;
        }
        $hash = hash('sha256', $token);
        $st = $this->db->prepare(
            'SELECT prt.id, prt.user_id, prt.expires_at, u.full_name, u.email
             FROM password_reset_tokens prt
             INNER JOIN users u ON u.id = prt.user_id
             WHERE prt.token_hash = :hash
               AND prt.used_at IS NULL
               AND prt.expires_at > NOW()
               AND u.is_active = 1
             LIMIT 1'
        );
        $st->execute(['hash' => $hash]);
        $row = $st->fetch();
        return $row ?: null;
    }

    /**
     * Complete password reset atomically (single-use token + password_hash + revoke all open tokens).
     */
    public function completeReset(string $token, string $newPassword): array
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return ['ok' => false, 'error' => 'This reset link is invalid or malformed.'];
        }
        if (strlen($newPassword) < self::MIN_PASSWORD_LEN || strlen($newPassword) > 72) {
            return ['ok' => false, 'error' => 'Password must be between 8 and 72 characters.'];
        }

        $hash = hash('sha256', $token);
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare(
                'SELECT prt.id, prt.user_id, u.email, u.full_name
                 FROM password_reset_tokens prt
                 INNER JOIN users u ON u.id = prt.user_id
                 WHERE prt.token_hash = :hash
                   AND prt.used_at IS NULL
                   AND prt.expires_at > NOW()
                   AND u.is_active = 1
                 LIMIT 1
                 FOR UPDATE'
            );
            $st->execute(['hash' => $hash]);
            $row = $st->fetch();

            if (!$row) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'This reset link has expired or has already been used. Request a new one.'];
            }

            $uid = (int) $row['user_id'];
            $pwHash = password_hash($newPassword, PASSWORD_DEFAULT);

            $this->db->prepare('UPDATE users SET password_hash = :h WHERE id = :id')
                ->execute(['h' => $pwHash, 'id' => $uid]);

            $this->db->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE user_id = :uid AND used_at IS NULL')
                ->execute(['uid' => $uid]);

            // Clear any active staff sign-in lockouts so the user can log in immediately with their new password
            $throttleKey = 'S:' . strtoupper(substr(hash('sha256', strtolower(trim((string) $row['email']))), 0, 8));
            $this->db->prepare('DELETE FROM login_attempts WHERE ticket_code = :code')
                ->execute(['code' => $throttleKey]);

            $this->db->commit();

            AuditLogger::log(
                'STAFF_PASSWORD_RESET_COMPLETED',
                'user',
                $uid,
                null,
                'Staff password updated via one-time reset token (' . $row['email'] . ')',
                ['id' => $uid, 'role' => 'staff', 'name' => $row['full_name']]
            );

            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function dispatchResetEmail(array $user, string $resetUrl, ?int $adminId): bool
    {
        $intro = $adminId !== null
            ? 'An administrator issued a password reset for your RepairTrack staff account.'
            : 'A password reset was requested for your RepairTrack staff account.';

        $body = '<p>Hi <strong>' . Helpers::e($user['full_name']) . '</strong>,</p>'
            . '<p>' . Helpers::e($intro) . '</p>'
            . '<p style="margin:20px 0;">'
            . '<a href="' . Helpers::e($resetUrl) . '" style="display:inline-block;padding:12px 20px;background:#2563eb;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:700;">Choose a New Password</a>'
            . '</p>'
            . '<p style="font-size:13px;color:#475569;">Or copy this one-time link (expires in 30 minutes):<br>'
            . '<span style="word-break:break-all;font-family:monospace;">' . Helpers::e($resetUrl) . '</span></p>'
            . '<p style="font-size:12px;color:#64748b;">If you did not request this, you can safely ignore this email.</p>';

        $html = $this->notifier->renderTemplate('Reset Your RepairTrack Password', $body);
        try {
            return $this->notifier->sendEmail(
                (string) $user['email'],
                (string) $user['full_name'],
                '[RepairTrack] Staff Password Reset Link',
                $html,
                $adminId !== null ? 'admin_password_reset' : 'staff_password_reset'
            );
        } catch (\Throwable $e) {
            return false;
        }
    }
}
