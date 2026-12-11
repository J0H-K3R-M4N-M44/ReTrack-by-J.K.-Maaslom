<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Helpers;

/**
 * 6-digit OTP Contact Verification Service for Email & Phone (Customers & Staff).
 */
class ContactVerificationService
{
    public const OTP_TTL_SECONDS = 600; // 10 minutes
    public const MAX_ATTEMPTS = 5;

    public function sendCode(string $channel, string $rawValue, ?int $userId = null): array
    {
        if (!in_array($channel, ['email', 'phone'], true)) {
            throw new \InvalidArgumentException('Channel must be email or phone.');
        }

        $check = $channel === 'email'
            ? ContactValidator::validateEmail($rawValue)
            : ContactValidator::validatePhone($rawValue);

        if (!$check['valid']) {
            throw new \RuntimeException($check['error'] ?? 'Invalid contact value.');
        }

        $normalized = $check['normalized'];
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $hash = password_hash($otp, PASSWORD_BCRYPT);

        $pdo = Database::getConnection();
        $pdo->prepare(
            'INSERT INTO contact_verifications (channel, target_value, code_hash, user_id, attempts, expires_at, ip_address, created_at)
             VALUES (:ch, :val, :hash, :uid, 0, DATE_ADD(NOW(), INTERVAL :ttl SECOND), :ip, NOW())'
        )->execute([
            'ch' => $channel,
            'val' => $normalized,
            'hash' => $hash,
            'uid' => $userId,
            'ttl' => self::OTP_TTL_SECONDS,
            'ip' => Helpers::clientIp(),
        ]);

        $notifier = new NotificationService();
        $isDemoMode = false;

        if ($channel === 'email') {
            $body = sprintf(
                '<p>Your RepairTrack email verification code is:</p>
                 <p style="font-size:26px;font-weight:bold;letter-spacing:6px;color:#2563eb;background:#f8fafc;padding:14px;text-align:center;border:1px solid #e2e8f0;border-radius:8px;">%s</p>
                 <p>This code expires in 10 minutes. If you did not request this, you can safely ignore this email.</p>',
                Helpers::e($otp)
            );
            $html = $notifier->renderTemplate('Verify Your Email Address', $body);
            $notifier->sendEmail($normalized, $normalized, '[RepairTrack] Your Verification Code: ' . $otp, $html, 'contact_verification');
            $isDemoMode = !Helpers::isOnline()
                && Helpers::config('email.driver', 'log') === 'log'
                && !Helpers::config('smtp.enabled', false);
        } else {
            $notifier->sendSms($normalized, "RepairTrack verification code: {$otp}. Expires in 10 minutes.", 'contact_verification');
            $isDemoMode = !Helpers::isOnline()
                && Helpers::config('sms.provider', 'mock') === 'mock';
        }

        AuditLogger::log('CONTACT_OTP_SENT', 'contact_verification', null, null, "Sent {$channel} verification code to {$normalized}");

        return [
            'channel' => $channel,
            'normalized' => $normalized,
            'expires_in' => self::OTP_TTL_SECONDS,
            // Exposed ONLY in offline/demo mode; never leaked in online production JSON responses
            'demo_code' => $isDemoMode ? $otp : null,
        ];
    }

    public function verifyCode(string $channel, string $rawValue, string $code): array
    {
        if (!in_array($channel, ['email', 'phone'], true)) {
            return ['ok' => false, 'error' => 'Invalid channel.'];
        }

        $check = $channel === 'email'
            ? ContactValidator::validateEmail($rawValue)
            : ContactValidator::validatePhone($rawValue);
        if (!$check['valid']) {
            return ['ok' => false, 'error' => $check['error']];
        }

        $normalized = $check['normalized'];
        $cleanCode = preg_replace('/\D+/', '', trim($code));
        if (strlen($cleanCode) !== 6) {
            return ['ok' => false, 'error' => 'Enter the 6-digit verification code.'];
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT * FROM contact_verifications
             WHERE channel = :ch AND target_value = :val AND verified_at IS NULL
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute(['ch' => $channel, 'val' => $normalized]);
        $row = $stmt->fetch();

        if (!$row) {
            return ['ok' => false, 'error' => 'No active verification code found. Please request a new code.'];
        }
        if (strtotime($row['expires_at']) < time()) {
            return ['ok' => false, 'error' => 'Verification code has expired. Please request a new one.'];
        }
        if ((int) $row['attempts'] >= self::MAX_ATTEMPTS) {
            return ['ok' => false, 'error' => 'Too many failed attempts. Please request a new verification code.'];
        }

        if (!password_verify($cleanCode, $row['code_hash'])) {
            $pdo->prepare('UPDATE contact_verifications SET attempts = attempts + 1 WHERE id = :id')
                ->execute(['id' => $row['id']]);
            return ['ok' => false, 'error' => 'Incorrect verification code.'];
        }

        // Mark verification record confirmed
        $pdo->prepare('UPDATE contact_verifications SET verified_at = NOW() WHERE id = :id')
            ->execute(['id' => $row['id']]);

        // Stamp verified_at on matching staff users and customers
        if ($channel === 'email') {
            $pdo->prepare('UPDATE users SET email_verified_at = NOW() WHERE email = :val')->execute(['val' => $normalized]);
            $pdo->prepare('UPDATE customers SET email_verified_at = NOW() WHERE email = :val')->execute(['val' => $normalized]);
        } else {
            $pdo->prepare('UPDATE users SET phone_verified_at = NOW() WHERE contact_number = :val')->execute(['val' => $normalized]);
            $pdo->prepare('UPDATE customers SET phone_verified_at = NOW() WHERE contact_number = :val')->execute(['val' => $normalized]);
        }

        AuditLogger::log('CONTACT_VERIFIED', 'contact_verification', (int) $row['id'], null, "Verified {$channel}: {$normalized}");

        return ['ok' => true, 'normalized' => $normalized];
    }

    public function isRecentlyVerified(string $channel, string $normalizedValue): bool
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT 1 FROM contact_verifications
             WHERE channel = :ch AND target_value = :val
               AND verified_at IS NOT NULL
               AND verified_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
             LIMIT 1'
        );
        $stmt->execute(['ch' => $channel, 'val' => $normalizedValue]);
        return (bool) $stmt->fetchColumn();
    }
}
