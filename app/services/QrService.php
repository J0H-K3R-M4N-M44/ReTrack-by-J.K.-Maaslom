<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Helpers;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * QR Code API Service
 * - Generates opaque, URL-safe, revocable tokens (16+ random bytes) per ticket.
 * - Renders SVG or PNG (when GD is loaded) on demand, plus base64 data URIs.
 * - Parses both modern token URLs (/q/{token}) and legacy URLs (/track?code=XXXXX).
 * - Never encodes the customer Portal PIN in any QR payload.
 */
class QrService
{
    public const MIN_SCALE = 3;
    public const MAX_SCALE = 14;

    /**
     * Generate a cryptographically secure 22-char base64url opaque token (16 random bytes).
     */
    public static function generateToken(): string
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT 1 FROM tickets WHERE qr_token = :tok LIMIT 1');

        for ($i = 0; $i < 20; $i++) {
            $token = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
            $stmt->execute(['tok' => $token]);
            if (!$stmt->fetchColumn()) {
                return $token;
            }
        }

        throw new \RuntimeException('Unable to generate a unique QR token.');
    }

    /**
     * Ensure a ticket has an opaque qr_token (backfills lazily if missing).
     */
    public static function ensureTokenForTicket(int $ticketId, ?string $existingToken = null): string
    {
        if (!empty($existingToken)) {
            return $existingToken;
        }
        $token = self::generateToken();
        Database::getConnection()
            ->prepare('UPDATE tickets SET qr_token = :tok WHERE id = :id AND qr_token IS NULL')
            ->execute(['tok' => $token, 'id' => $ticketId]);

        $stmt = Database::getConnection()->prepare('SELECT qr_token FROM tickets WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $ticketId]);
        return (string) ($stmt->fetchColumn() ?: $token);
    }

    /**
     * Rotate a ticket's QR token, immediately revoking all previously printed/shared QR codes.
     */
    public static function rotateToken(int $ticketId): string
    {
        $newToken = self::generateToken();
        Database::getConnection()
            ->prepare('UPDATE tickets SET qr_token = :tok, qr_rotated_at = NOW(), updated_at = NOW() WHERE id = :id')
            ->execute(['tok' => $newToken, 'id' => $ticketId]);

        return $newToken;
    }

    /**
     * Canonical public URL encoded inside the QR code (opaque token, NO PIN).
     */
    public static function payloadForToken(string $token): string
    {
        return Helpers::fullUrl('/q/' . urlencode($token));
    }

    /**
     * Map requested pixel size (128..1024) to chillerlan module scale (3..14).
     */
    private static function scaleFromSize(int $size): int
    {
        $clamped = max(128, min(1024, $size));
        $scale = (int) round($clamped / 45);
        return max(self::MIN_SCALE, min(self::MAX_SCALE, $scale));
    }

    /**
     * Render a QR image string (raw SVG markup or raw PNG binary) on demand.
     * Falls back to SVG automatically if PNG is requested without PHP GD.
     *
     * @return array{mime: string, format: string, body: string}
     */
    public static function render(string $payload, string $format = 'svg', int $size = 280): array
    {
        $wantPng = strtolower($format) === 'png' && extension_loaded('gd');
        $actualFormat = $wantPng ? 'png' : 'svg';
        $scale = self::scaleFromSize($size);

        $options = new QROptions([
            'outputInterface' => $wantPng ? QRGdImagePNG::class : QRMarkupSVG::class,
            'outputBase64' => false,
            'scale' => $scale,
            'quietzoneSize' => 2,
        ]);

        $body = (new QRCode($options))->render($payload);

        return [
            'mime' => $wantPng ? 'image/png' : 'image/svg+xml',
            'format' => $actualFormat,
            'body' => (string) $body,
        ];
    }

    public static function renderDataUri(string $payload, string $format = 'svg', int $size = 280): array
    {
        $rendered = self::render($payload, $format, $size);
        return [
            'format' => $rendered['format'],
            'mime' => $rendered['mime'],
            'data_uri' => 'data:' . $rendered['mime'] . ';base64,' . base64_encode($rendered['body']),
        ];
    }

    /**
     * Attachment file generator kept for email attachment compatibility.
     * Writes into private storage/qrcodes/ (outside public web root) and encodes the opaque token URL.
     */
    public static function generateForTicket(string $ticketCode, ?string $token = null): string
    {
        $payload = $token
            ? self::payloadForToken($token)
            : Helpers::fullUrl('/track?code=' . urlencode($ticketCode));

        $dir = dirname(__DIR__, 2) . '/storage/qrcodes';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $rendered = self::render($payload, extension_loaded('gd') ? 'png' : 'svg', 280);
        $filename = 'qr_' . $ticketCode . '.' . $rendered['format'];
        file_put_contents($dir . '/' . $filename, $rendered['body']);

        return 'storage/qrcodes/' . $filename;
    }

    /**
     * Parse any scanned QR string into a normalized lookup target:
     * - Modern token URL: https://.../q/{token} or .../api/v1/public/qr/{token}
     * - Legacy code URL:  https://.../track?code=A3F9C
     * - Bare ticket code: A3F9C or RT0000033
     * - Bare opaque token: 20-64 char base64url string
     *
     * @return array{kind: 'token'|'code'|'invalid', value: string}
     */
    public static function parsePayload(string $raw): array
    {
        $input = trim($raw);
        if ($input === '' || strlen($input) > 512) {
            return ['kind' => 'invalid', 'value' => ''];
        }

        // 1. URL forms
        if (preg_match('~/(?:q|api/v1/public/qr)/([A-Za-z0-9_-]{16,64})(?:[/?#]|$)~', $input, $m)) {
            return ['kind' => 'token', 'value' => $m[1]];
        }
        if (preg_match('~[?&]code=([A-Fa-f0-9]{5}|RT[0-9]{7})(?:[&#]|$)~i', $input, $m)) {
            return ['kind' => 'code', 'value' => strtoupper($m[1])];
        }

        // 2. Bare original or imported demo ticket code
        if (preg_match('/^(?:[A-Fa-f0-9]{5}|RT[0-9]{7})$/iD', $input)) {
            return ['kind' => 'code', 'value' => strtoupper($input)];
        }

        // 3. Bare opaque token (16-64 base64url chars)
        if (preg_match('/^[A-Za-z0-9_-]{16,64}$/', $input)) {
            return ['kind' => 'token', 'value' => $input];
        }

        return ['kind' => 'invalid', 'value' => ''];
    }

    /**
     * Record QR activity in operational_logs.
     */
    public static function logEvent(?int $ticketId, ?int $actorUserId, string $actorType, string $action, string $result): void
    {
        try {
            $stmt = Database::getConnection()->prepare(
                "INSERT INTO operational_logs (channel, ticket_id, actor_user_id, event_type, status, details, created_at)
                 VALUES ('qr', :tid, :uid, :act, :res, JSON_OBJECT('actor_type', :atype, 'ip_address', :ip), NOW())"
            );
            $stmt->execute([
                'tid' => $ticketId,
                'uid' => $actorUserId,
                'atype' => $actorType,
                'ip' => Helpers::clientIp(),
                'act' => $action,
                'res' => substr($result, 0, 60),
            ]);
        } catch (\Throwable $e) {
            // Non-blocking audit write
        }
    }
}
