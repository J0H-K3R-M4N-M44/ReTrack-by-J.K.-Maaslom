<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/intake/issuance.php';
startAppSession();
$admin = requireAccount();
if (!rtRoleHasCapability((string) $admin['role'], 'intake.issue')) {
    unavailablePage('Your role cannot access intake evidence.', 403);
}
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'none'; sandbox");

try {
    $kind = requestText($_GET, 'kind');
    if (!in_array($kind, ['photo', 'signed_form'], true) && !preg_match('/^photo_[0-9]+$/D', $kind)) {
        throw new DomainException('Unknown image.');
    }
    $download = requestText($_GET, 'download') === '1';
    $expectedHash = null;
    $expectedBytes = null;
    $expectedMime = null;
    $filenamePrefix = 'intake';
    $formKey = requestText($_GET, 'form');
    if ($formKey !== '') {
        $state = $_SESSION['issue_forms'][$formKey] ?? null;
        if (!$state || $state['expires'] < time()) {
            throw new DomainException('This review expired.');
        }
        intakeIssueDraft(getPDO(), $state['ticket_id'], (int) $admin['user_id']);
        $staged = $state['evidence'][$kind] ?? [];
        $name = (string) ($staged['name'] ?? '');
        $expectedHash = is_string($staged['hash'] ?? null) ? $staged['hash'] : null;
        $expectedBytes = isset($staged['bytes']) ? (int) $staged['bytes'] : null;
        $expectedMime = is_string($staged['mime'] ?? null) ? $staged['mime'] : null;
        $filenamePrefix = 'draft-' . (int) $state['ticket_id'];
    } else {
        $id = requestText($_GET, 'ticket');
        if (!ctype_digit($id)) {
            throw new DomainException('Choose a ticket.');
        }
        $sequence = str_starts_with($kind, 'photo_') ? (int) substr($kind, 6) : 1;
        $query = getPDO()->prepare("SELECT t.ticket_code, t.terms_signature_path,
            (SELECT p.stored_path FROM ticket_device_photos p JOIN ticket_devices d ON d.ticket_device_id = p.ticket_device_id
             WHERE d.ticket_id = t.ticket_id AND d.child_sequence = ? AND p.photo_category = 'OVERALL_CONDITION' ORDER BY p.photo_id LIMIT 1) AS photo_path,
            (SELECT p.mime_type FROM ticket_device_photos p JOIN ticket_devices d ON d.ticket_device_id = p.ticket_device_id
             WHERE d.ticket_id = t.ticket_id AND d.child_sequence = ? AND p.photo_category = 'OVERALL_CONDITION' ORDER BY p.photo_id LIMIT 1) AS photo_mime,
            (SELECT p.byte_size FROM ticket_device_photos p JOIN ticket_devices d ON d.ticket_device_id = p.ticket_device_id
             WHERE d.ticket_id = t.ticket_id AND d.child_sequence = ? AND p.photo_category = 'OVERALL_CONDITION' ORDER BY p.photo_id LIMIT 1) AS photo_bytes,
            (SELECT p.sha256_hash FROM ticket_device_photos p JOIN ticket_devices d ON d.ticket_device_id = p.ticket_device_id
             WHERE d.ticket_id = t.ticket_id AND d.child_sequence = ? AND p.photo_category = 'OVERALL_CONDITION' ORDER BY p.photo_id LIMIT 1) AS photo_sha256
            FROM repair_tickets t JOIN user_branch_assignments a ON a.branch_id = t.accountable_branch_id AND a.user_id = ?
            JOIN branches b ON b.branch_id = a.branch_id AND b.is_active = 1
            WHERE t.ticket_id = ? AND t.record_stage = 'ISSUED'");
        $query->execute([$sequence, $sequence, $sequence, $sequence, (int) $admin['user_id'], (int) $id]);
        $ticket = $query->fetch();
        if (!$ticket) {
            throw new DomainException('This ticket is unavailable.');
        }
        $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($ticket['ticket_code'] ?? ''));
        $filenamePrefix = $safeCode !== '' ? strtolower($safeCode) : 'ticket-' . (int) $id;
        if ($kind === 'signed_form') {
            $name = (string) ($ticket['terms_signature_path'] ?? '');
        } else {
            $name = (string) ($ticket['photo_path'] ?? '');
            $expectedHash = is_string($ticket['photo_sha256'] ?? null) ? $ticket['photo_sha256'] : null;
            $expectedBytes = isset($ticket['photo_bytes']) ? (int) $ticket['photo_bytes'] : null;
            $expectedMime = is_string($ticket['photo_mime'] ?? null) ? $ticket['photo_mime'] : null;
        }
    }
    $path = intakeEvidencePath($name);
    if (!is_file($path) || is_link($path)) {
        throw new DomainException('This image is unavailable.');
    }
    $image = intakeInspectImage($path);
    if (
        ($expectedHash !== null && $expectedHash !== '' && !hash_equals($expectedHash, $image['hash'])) ||
        ($expectedBytes !== null && $expectedBytes > 0 && $image['bytes'] !== $expectedBytes) ||
        ($expectedMime !== null && $expectedMime !== '' && $image['mime'] !== $expectedMime)
    ) {
        throw new DomainException('This image did not pass its integrity check.');
    }
    $ext = $image['mime'] === 'image/png' ? 'png' : 'jpg';
    $disposition = $download ? 'attachment' : 'inline';
    $downloadName = $download ? 'repairtrack-' . $filenamePrefix . '-' . $kind . '.' . $ext : $kind . '.' . $ext;
    header('Content-Type: ' . $image['mime']);
    header('Content-Length: ' . $image['bytes']);
    header('Content-Disposition: ' . $disposition . '; filename="' . $downloadName . '"');
    session_write_close();
    readfile($path);
} catch (DomainException $error) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Image unavailable.';
} catch (Throwable $error) {
    error_log('RepairTrack evidence read: ' . $error->getMessage());
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Image temporarily unavailable.';
}
