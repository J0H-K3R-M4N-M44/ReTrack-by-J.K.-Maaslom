<?php

namespace App\Controllers;

use App\Core\ApiResponse;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Helpers;
use App\Models\TicketModel;
use App\Services\AuditLogger;
use App\Services\QrService;

/**
 * Versioned QR Code API Controller (/api/v1/* and /q/{token})
 * Never exposes customer portal_pin in any response.
 */
class QrApiController
{
    private const PUBLIC_RATE_LIMIT = 30; // max requests per 60s per IP
    private TicketModel $tickets;

    public function __construct()
    {
        $this->tickets = new TicketModel();
    }

    /**
     * GET /api/v1/tickets/{code}/qr?format=svg|png|json&size=280
     * Staff-authenticated, branch-scoped.
     */
    public function show(array $params): void
    {
        $user = Auth::user();
        if (!$user) {
            ApiResponse::error('UNAUTHENTICATED', 'Staff authentication required.', 401);
        }

        $code = strtoupper(trim((string) ($params['code'] ?? '')));
        $ticket = $this->tickets->findFullByCode($code);
        if (!$ticket) {
            ApiResponse::error('TICKET_NOT_FOUND', 'Ticket not found.', 404);
        }
        if ($user['role'] !== 'admin' && (int) $ticket['branch_id'] !== (int) $user['branch_id']) {
            ApiResponse::error('FORBIDDEN_BRANCH', 'Ticket belongs to another branch.', 403);
        }

        $format = strtolower((string) ($_GET['format'] ?? 'svg'));
        if (!in_array($format, ['svg', 'png', 'json'], true)) {
            ApiResponse::error('INVALID_FORMAT', 'Allowed formats: svg, png, json.', 422);
        }

        $size = (int) ($_GET['size'] ?? 280);
        if ($size < 128 || $size > 1024) {
            ApiResponse::error('INVALID_SIZE', 'Size must be between 128 and 1024 pixels.', 422);
        }

        $token = QrService::ensureTokenForTicket((int) $ticket['id'], $ticket['qr_token'] ?? null);
        $payload = QrService::payloadForToken($token);

        QrService::logEvent((int) $ticket['id'], (int) $user['id'], 'staff', 'generate', 'ok:' . $format);

        if ($format === 'json') {
            $uri = QrService::renderDataUri($payload, 'svg', $size);
            ApiResponse::ok([
                'ticket_id' => (int) $ticket['id'],
                'ticket_code' => $ticket['ticket_code'],
                'payload' => $payload,
                'url' => $payload,
                'format' => $uri['format'],
                'data_uri' => $uri['data_uri'],
                'rotated_at' => $ticket['qr_rotated_at'] ?? null,
            ]);
        }

        $rendered = QrService::render($payload, $format, $size);
        header('Content-Type: ' . $rendered['mime']);
        header('Cache-Control: private, max-age=300');
        header('X-Content-Type-Options: nosniff');
        echo $rendered['body'];
        exit;
    }

    /**
     * POST /api/v1/tickets/{id}/qr/regenerate
     * Cashier or Admin + CSRF. Rotates opaque token, invalidating previous QR codes.
     */
    public function regenerate(array $params): void
    {
        $user = Auth::user();
        if (!$user) {
            ApiResponse::error('UNAUTHENTICATED', 'Staff authentication required.', 401);
        }
        if (!in_array($user['role'], ['admin', 'cashier'], true)) {
            ApiResponse::error('FORBIDDEN_ROLE', 'Only cashiers and admins can regenerate QR codes.', 403);
        }

        $ticketId = (int) ($params['id'] ?? 0);
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            ApiResponse::error('TICKET_NOT_FOUND', 'Ticket not found.', 404);
        }
        if ($user['role'] !== 'admin' && (int) $ticket['branch_id'] !== (int) $user['branch_id']) {
            ApiResponse::error('FORBIDDEN_BRANCH', 'Ticket belongs to another branch.', 403);
        }

        $newToken = QrService::rotateToken($ticketId);
        $payload = QrService::payloadForToken($newToken);
        // Refresh cached attachment file as well
        $qrPath = QrService::generateForTicket($ticket['ticket_code'], $newToken);
        Database::getConnection()
            ->prepare('UPDATE tickets SET qr_code_path = :p WHERE id = :id')
            ->execute(['p' => $qrPath, 'id' => $ticketId]);

        QrService::logEvent($ticketId, (int) $user['id'], 'staff', 'regenerate', 'rotated');
        AuditLogger::log('QR_REGENERATED', 'ticket', $ticketId, $ticketId, 'Rotated QR token for ticket ' . $ticket['ticket_code']);

        ApiResponse::ok([
            'ticket_id' => $ticketId,
            'ticket_code' => $ticket['ticket_code'],
            'payload' => $payload,
            'qr_image_url' => Helpers::url('/api/v1/tickets/' . urlencode($ticket['ticket_code']) . '/qr?format=svg&v=' . time()),
            'rotated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * POST /api/v1/qr/resolve
     * Staff-authenticated, branch-scoped. Resolves scanned QR payload (token URL, legacy ?code=, or bare code).
     */
    public function resolve(): void
    {
        $user = Auth::user();
        if (!$user) {
            ApiResponse::error('UNAUTHENTICATED', 'Staff authentication required.', 401);
        }

        $rawPayload = (string) ($_POST['payload'] ?? '');
        if ($rawPayload === '') {
            $json = json_decode((string) file_get_contents('php://input'), true);
            if (is_array($json) && isset($json['payload'])) {
                $rawPayload = (string) $json['payload'];
            }
        }

        $parsed = QrService::parsePayload($rawPayload);
        if ($parsed['kind'] === 'invalid') {
            QrService::logEvent(null, (int) $user['id'], 'staff', 'resolve', 'invalid_payload');
            ApiResponse::error('INVALID_PAYLOAD', 'Unrecognized QR code payload.', 422);
        }

        $ticket = $parsed['kind'] === 'token'
            ? $this->tickets->findFullByQrToken($parsed['value'])
            : $this->tickets->findFullByCode($parsed['value']);

        if (!$ticket) {
            $isToken = $parsed['kind'] === 'token';
            QrService::logEvent(null, (int) $user['id'], 'staff', 'resolve', $isToken ? 'revoked_or_unknown' : 'not_found');
            ApiResponse::error(
                $isToken ? 'QR_REVOKED' : 'TICKET_NOT_FOUND',
                $isToken ? 'This QR code has been revoked or does not exist.' : 'No ticket matches that code.',
                $isToken ? 410 : 404
            );
        }

        if ($user['role'] !== 'admin' && (int) $ticket['branch_id'] !== (int) $user['branch_id']) {
            QrService::logEvent((int) $ticket['id'], (int) $user['id'], 'staff', 'resolve', 'forbidden_branch');
            ApiResponse::error('FORBIDDEN_BRANCH', 'This ticket belongs to another branch (' . $ticket['branch_code'] . ').', 403);
        }

        $openUrl = $user['role'] === 'technician'
            ? Helpers::url('/technician/ticket/' . $ticket['id'])
            : Helpers::url('/cashier/ticket/' . $ticket['id']);

        QrService::logEvent((int) $ticket['id'], (int) $user['id'], 'staff', 'resolve', 'ok:' . $parsed['kind']);

        ApiResponse::ok([
            'ticket_id' => (int) $ticket['id'],
            'ticket_code' => $ticket['ticket_code'],
            'status' => $ticket['status'],
            'customer_name' => $ticket['customer_name'],
            'device_label' => trim($ticket['brand'] . ' ' . $ticket['model']),
            'branch_code' => $ticket['branch_code'],
            'payload_kind' => $parsed['kind'],
            'open_url' => $openUrl,
        ]);
    }

    /**
     * GET /q/{token} and GET /api/v1/public/qr/{token}
     * Public, per-IP rate limited. Redirects to /track?code=XXXXX (PIN still required).
     */
    public function publicRedirect(array $params): void
    {
        $wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
            || str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/v1/public/qr/');

        if (!$this->checkPublicRateLimit(Helpers::clientIp())) {
            QrService::logEvent(null, null, 'anonymous', 'public_redirect', 'rate_limited');
            if ($wantsJson) {
                ApiResponse::error('RATE_LIMITED', 'Too many QR requests. Please wait a minute and try again.', 429);
            }
            http_response_code(429);
            Helpers::flash('danger', 'Too many QR requests from your network. Please wait a minute.');
            Helpers::redirect('/');
        }

        $token = trim((string) ($params['token'] ?? ''));
        $ticket = $token !== '' ? $this->tickets->findFullByQrToken($token) : null;

        if (!$ticket) {
            QrService::logEvent(null, null, 'anonymous', 'public_redirect', 'revoked_or_invalid');
            if ($wantsJson) {
                ApiResponse::error('QR_REVOKED', 'This QR code has been revoked or is no longer valid.', 410);
            }
            http_response_code(410);
            Helpers::flash('warning', 'This QR code has been revoked or expired. Please enter your Ticket Code and PIN manually.');
            Helpers::redirect('/');
        }

        QrService::logEvent((int) $ticket['id'], null, 'customer', 'public_redirect', 'ok');
        $target = Helpers::url('/track?code=' . urlencode($ticket['ticket_code']));

        if ($wantsJson && !empty($_GET['mode']) && $_GET['mode'] === 'json') {
            ApiResponse::ok([
                'ticket_code' => $ticket['ticket_code'],
                'redirect_url' => $target,
            ]);
        }

        header('Location: ' . $target, true, 302);
        exit;
    }

    /**
     * GET /api/v1/qr/scan-log?page=1&limit=25
     * Admin-only paginated scan & regeneration audit log.
     */
    public function scanLog(): void
    {
        $user = Auth::user();
        if (!$user) {
            ApiResponse::error('UNAUTHENTICATED', 'Authentication required.', 401);
        }
        if ($user['role'] !== 'admin') {
            ApiResponse::error('FORBIDDEN_ROLE', 'Admin access required.', 403);
        }

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limit = max(1, min(100, (int) ($_GET['limit'] ?? 25)));
        $offset = ($page - 1) * $limit;

        $pdo = Database::getConnection();
        $total = (int) $pdo->query('SELECT COUNT(*) FROM rt_qr_scan_logs')->fetchColumn();
        $stmt = $pdo->prepare(
            'SELECT l.*, t.ticket_code, u.full_name AS actor_name
             FROM rt_qr_scan_logs l
             LEFT JOIN tickets t ON t.id = l.ticket_id
             LEFT JOIN users u ON u.id = l.actor_user_id
             ORDER BY l.id DESC
             LIMIT :lim OFFSET :off'
        );
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        ApiResponse::ok([
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'items' => $stmt->fetchAll(),
        ]);
    }

    /**
     * Per-IP 60-second sliding window rate limiter for public QR redirects.
     */
    private function checkPublicRateLimit(string $ip): bool
    {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare('SELECT window_start, request_count FROM qr_rate_limits WHERE ip_address = :ip LIMIT 1');
            $stmt->execute(['ip' => $ip]);
            $row = $stmt->fetch();

            if (!$row || (time() - strtotime($row['window_start'])) >= 60) {
                $pdo->prepare(
                    'INSERT INTO qr_rate_limits (ip_address, window_start, request_count)
                     VALUES (:ip, NOW(), 1)
                     ON DUPLICATE KEY UPDATE window_start = NOW(), request_count = 1'
                )->execute(['ip' => $ip]);
                return true;
            }

            if ((int) $row['request_count'] >= self::PUBLIC_RATE_LIMIT) {
                return false;
            }

            $pdo->prepare('UPDATE qr_rate_limits SET request_count = request_count + 1 WHERE ip_address = :ip')
                ->execute(['ip' => $ip]);
            return true;
        } catch (\Throwable $e) {
            return true;
        }
    }
}
