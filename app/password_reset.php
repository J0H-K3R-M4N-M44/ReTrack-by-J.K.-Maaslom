<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/mailer.php';

/**
 * Send a generic recovery email when an active staff email is found.
 * The raw token only appears in the email; the database stores its SHA-256 hash.
 */
function requestAdminPasswordReset(string $email): void
{
    $email = strtolower(trim($email));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return;
    }

    $configFile = __DIR__ . '/../config/config.php';
    if (!is_file($configFile)) {
        throw new RuntimeException('Recovery configuration is missing.');
    }

    $config = require $configFile;
    $appUrl = rtrim((string) ($config['app_url'] ?? ''), '/');
    $mailFrom = (string) ($config['mail_from'] ?? '');

    if (
        !filter_var($appUrl, FILTER_VALIDATE_URL) ||
        !in_array(parse_url($appUrl, PHP_URL_SCHEME), ['http', 'https'], true) ||
        !filter_var($mailFrom, FILTER_VALIDATE_EMAIL)
    ) {
        throw new RuntimeException('Recovery needs a valid app_url and mail_from.');
    }

    $pdo = getPDO();
    $pdo->beginTransaction();
    try {
        // Serialize requests for one account so concurrent requests cannot invalidate
        // the link that was just emailed by another request.
        $findUser = $pdo->prepare(
            "SELECT user_id FROM users
             WHERE email = ? AND is_active = 1
             LIMIT 1 FOR UPDATE",
        );
        $findUser->execute([$email]);
        $user = $findUser->fetch();

        if (!$user) {
            $pdo->commit();
            return;
        }

        $userId = (int) $user['user_id'];
        $recentRequest = $pdo->prepare(
            'SELECT reset_token_id
             FROM password_reset_tokens
             WHERE user_id = ? AND created_at > UTC_TIMESTAMP() - INTERVAL 1 MINUTE
             LIMIT 1',
        );
        $recentRequest->execute([$userId]);

        if ($recentRequest->fetch()) {
            $pdo->commit();
            return;
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $now = gmdate('Y-m-d H:i:s');
        $expiresAt = gmdate('Y-m-d H:i:s', time() + 1800);

        $deleteOldTokens = $pdo->prepare(
            'DELETE FROM password_reset_tokens WHERE user_id = ? AND used_at IS NULL',
        );
        $deleteOldTokens->execute([$userId]);

        $insertToken = $pdo->prepare(
            'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at, created_at)
             VALUES (?, ?, ?, ?)',
        );
        $insertToken->execute([$userId, $tokenHash, $expiresAt, $now]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }

    $resetUrl = $appUrl . '/admin/reset_password.php?token=' . rawurlencode($token);
    $subject = 'RepairTrack account password reset';
    $message =
        "A password reset was requested for your RepairTrack staff account.\n\n" .
        "Use this one-time link within 30 minutes:\n{$resetUrl}\n\n" .
        'If you did not request this, you can ignore this email.';
    $htmlMessage =
        '<div style="font-family:Georgia,serif;max-width:560px;margin:0 auto;padding:20px;background:#fffbeb;border:1px solid #b7791f;border-radius:8px;color:#1c0d02;">' .
        '<h2 style="margin:0 0 12px;color:#451a03;">RepairTrack password reset</h2>' .
        '<p>A password reset was requested for your RepairTrack staff account.</p>' .
        '<p><a href="' . h($resetUrl) . '" style="display:inline-block;padding:10px 16px;background:#a16207;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;">Reset password</a></p>' .
        '<p style="font-size:12px;color:#5b3215;word-break:break-all;">One-time link (expires in 30 minutes): ' . h($resetUrl) . '</p>' .
        '</div>';

    $providerAccepted = false;
    try {
        $delivery = sendRepairTrackMail($email, 'RepairTrack Staff', $subject, $htmlMessage, $message, true);
        $providerAccepted = !empty($delivery['provider_accepted']);
    } catch (Throwable $error) {
        error_log('RepairTrack recovery email dispatch failed: ' . get_class($error));
    }

    // A local archive is not a delivery channel for recovery credentials. If no
    // provider accepted the message, revoke the token and require a fresh request.
    if (!$providerAccepted) {
        $revoke = $pdo->prepare(
            'DELETE FROM password_reset_tokens WHERE user_id = ? AND token_hash = ? AND used_at IS NULL',
        );
        $revoke->execute([$userId, $tokenHash]);
    }
}

/** Change the password only when an unused, unexpired token is submitted. */
function completeAdminPasswordReset(string $token, string $newPassword): bool
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token) || !passwordIsAcceptable($newPassword)) {
        return false;
    }

    $pdo = getPDO();
    $tokenHash = hash('sha256', $token);

    $pdo->beginTransaction();
    try {
        $findToken = $pdo->prepare(
            "SELECT prt.reset_token_id, prt.user_id
             FROM password_reset_tokens prt
             INNER JOIN users u ON u.user_id = prt.user_id
             WHERE prt.token_hash = ?
               AND prt.used_at IS NULL
               AND prt.expires_at > UTC_TIMESTAMP()
               AND u.is_active = 1
             LIMIT 1
             FOR UPDATE",
        );
        $findToken->execute([$tokenHash]);
        $reset = $findToken->fetch();

        if (!$reset) {
            $pdo->rollBack();
            return false;
        }

        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $updatePassword = $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
        $updatePassword->execute([$passwordHash, (int) $reset['user_id']]);

        $useTokens = $pdo->prepare(
            'UPDATE password_reset_tokens
             SET used_at = UTC_TIMESTAMP()
             WHERE user_id = ? AND used_at IS NULL',
        );
        $useTokens->execute([(int) $reset['user_id']]);

        $pdo->commit();
        return true;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
