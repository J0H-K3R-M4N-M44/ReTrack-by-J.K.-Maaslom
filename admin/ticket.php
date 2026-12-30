<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/public/tracking.php';
require_once __DIR__ . '/../app/intake/evidence.php';
require_once __DIR__ . '/../app/status_labels.php';
require_once __DIR__ . '/../app/settings/repository.php';
startAppSession();
$admin = requireAccount();
if (!rtRoleHasCapability((string) $admin['role'], 'customer.tracking.manage')) {
    unavailablePage('Your role cannot manage customer tracking access.', 403);
}
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
$trackingCode = '';
$trackingUrl = '';
$trackingError = '';
$id = requestText($_GET, 'id');
if (!ctype_digit($id)) {
    unavailablePage('Choose a ticket from the workbench.', 400);
}
try {
    $query = getPDO()
        ->prepare("SELECT t.ticket_id, t.ticket_code, t.tracking_token_hash, t.intake_date, t.terms_version, t.terms_signature_path, t.issued_at, c.full_name,
        b.branch_name, d.child_sequence, d.item_code, d.device_type_snapshot, d.make_snapshot, d.model_snapshot, d.serial_number_snapshot,
        d.alternative_identifiers, d.reported_symptoms, d.condition_notes, d.repair_status, l.location_name,
        (SELECT ack.customer_name_at_signing FROM ticket_device_acknowledgments ack WHERE ack.ticket_device_id = d.ticket_device_id AND ack.acknowledgment_type = 'CONDITION_ASSESSMENT' ORDER BY ack.signed_at DESC, ack.acknowledgment_id DESC LIMIT 1) AS customer_name_at_signing,
        (SELECT ack.policy_version FROM ticket_device_acknowledgments ack WHERE ack.ticket_device_id = d.ticket_device_id AND ack.acknowledgment_type = 'CONDITION_ASSESSMENT' ORDER BY ack.signed_at DESC, ack.acknowledgment_id DESC LIMIT 1) AS policy_version,
        (SELECT ack.accepted FROM ticket_device_acknowledgments ack WHERE ack.ticket_device_id = d.ticket_device_id AND ack.acknowledgment_type = 'CONDITION_ASSESSMENT' ORDER BY ack.signed_at DESC, ack.acknowledgment_id DESC LIMIT 1) AS acknowledgment_accepted,
        (SELECT ack.signed_at FROM ticket_device_acknowledgments ack WHERE ack.ticket_device_id = d.ticket_device_id AND ack.acknowledgment_type = 'CONDITION_ASSESSMENT' ORDER BY ack.signed_at DESC, ack.acknowledgment_id DESC LIMIT 1) AS acknowledgment_signed_at,
        (SELECT COUNT(*) FROM evidence_files p WHERE p.ticket_device_id = d.ticket_device_id
         AND p.category = 'OVERALL_CONDITION') AS condition_photo_records,
        (SELECT p.stored_name FROM evidence_files p WHERE p.ticket_device_id = d.ticket_device_id
         AND p.category = 'OVERALL_CONDITION' ORDER BY p.evidence_file_id LIMIT 1) AS condition_photo,
        (SELECT p.mime_type FROM evidence_files p WHERE p.ticket_device_id = d.ticket_device_id
         AND p.category = 'OVERALL_CONDITION' ORDER BY p.evidence_file_id LIMIT 1) AS condition_photo_mime,
        (SELECT p.file_bytes FROM evidence_files p WHERE p.ticket_device_id = d.ticket_device_id
         AND p.category = 'OVERALL_CONDITION' ORDER BY p.evidence_file_id LIMIT 1) AS condition_photo_bytes,
        (SELECT p.sha256 FROM evidence_files p WHERE p.ticket_device_id = d.ticket_device_id
         AND p.category = 'OVERALL_CONDITION' ORDER BY p.evidence_file_id LIMIT 1) AS condition_photo_sha256
        FROM repair_tickets t JOIN customers c ON c.customer_id = t.customer_id
        JOIN branches b ON b.branch_id = t.accountable_branch_id AND b.is_active = 1
        JOIN user_branch_assignments a ON a.branch_id = b.branch_id AND a.user_id = ?
        JOIN ticket_devices d ON d.ticket_id = t.ticket_id
        LEFT JOIN storage_locations l ON l.location_id = d.physical_location_id
        WHERE t.ticket_id = ? AND t.record_stage = 'ISSUED' ORDER BY d.child_sequence");
    $query->execute([(int) $admin['user_id'], (int) $id]);
    $devices = $query->fetchAll();
    if (!$devices) {
        unavailablePage('This ticket is unavailable or belongs to an unassigned branch.', 404);
    }
    $ticket = $devices[0];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfIsValid(requestText($_POST, 'csrf_token'))) {
            unavailablePage('The sharing form expired. Reopen the receipt.', 403);
        }
        if (requestText($_POST, 'confirm_share') !== '1') {
            $trackingError = 'Confirm that you are replacing the previous private code.';
        } else {
            try {
                $token = replaceTrackingCode(
                    getPDO(),
                    (int) $admin['user_id'],
                    (int) $id,
                    requestText($_POST, 'tracking_version'),
                    true,
                );
                $_SESSION['tracking_receipt'] = [
                    'id' => (int) $id,
                    'token' => $token,
                    'expires' => time() + 300,
                ];
                header('Location: ticket.php?id=' . (int) $id, true, 303);
                exit();
            } catch (DomainException $problem) {
                $trackingError = $problem->getMessage();
            }
        }
    }
    $shared = $_SESSION['tracking_receipt'] ?? null;
    if ($shared && $shared['id'] === (int) $id && $shared['expires'] > time()) {
        $trackingCode = $shared['token'];
        unset($_SESSION['tracking_receipt']);
    }
    if ($trackingCode !== '') {
        $configuredUrl = (string) (databaseConfig()['app_url'] ?? '');
        $urlScheme = strtolower((string) parse_url($configuredUrl, PHP_URL_SCHEME));
        if (
            filter_var($configuredUrl, FILTER_VALIDATE_URL) &&
            in_array($urlScheme, ['http', 'https'], true)
        ) {
            $trackingUrl = rtrim($configuredUrl, '/') . '/track.php#code=' . rawurlencode($trackingCode);
        }
    }

    $accessoryQuery = getPDO()->prepare(
        'SELECT a.accessory_name, a.received, a.notes, d.item_code FROM ticket_accessory_items a JOIN ticket_devices d ON d.ticket_device_id = a.ticket_device_id WHERE d.ticket_id = ? ORDER BY d.child_sequence, a.accessory_item_id',
    );
    $accessoryQuery->execute([(int) $id]);
    $accessories = $accessoryQuery->fetchAll();
    $shopSettings = shopSettingsLoad(getPDO());
} catch (Throwable $error) {
    error_log('RepairTrack ticket: ' . $error->getMessage());
    unavailablePage('The ticket could not be loaded. Please try again later.');
}
?>
<!doctype html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= h(
    $ticket['ticket_code'],
) ?> | RepairTrack</title><link rel="stylesheet" href="../css/base.css"><link rel="stylesheet" href="../css/dashboard.css"><link rel="stylesheet" href="../css/issuance.css"></head>
<body class="dashboard-body"><main class="issuance-page">
<header class="issuance-heading"><div><div class="eyebrow"><?= h(
    ($shopSettings['shop_name'] ?: 'RepairTrack') . ' · Issued repair intake',
) ?></div><h1><?= h(
    $ticket['ticket_code'],
) ?></h1><p><?= h($ticket['full_name']) ?> · <?= h($ticket['branch_name']) ?> · <?= h(
     $ticket['intake_date'],
 ) ?></p><?php
$shopMeta = array_filter([
    $shopSettings['shop_tagline'] ?? '',
    $shopSettings['support_phone'] ?? '',
    $shopSettings['support_email'] ?? '',
]);
if ($shopMeta !== []): ?><p class="receipt-shop-meta"><?= h(implode(' · ', $shopMeta)) ?></p><?php endif; ?></div><a class="secondary-btn no-print" href="<?= h(
    workbenchHome(),
) ?>">Back to workbench</a></header>
<p>This reference identifies the repair intake. It is not a payment receipt. Use your browser's Print command for a copy. Share a private tracking code below so the customer can view repair updates.<?php if (count($devices) > 1): ?> All <?= count($devices) ?> devices on this ticket share one final bill and are handed over together as one bundle.<?php endif; ?></p>
<section class="dashboard-card ticket-receipt">
    <h2>Customer tracking access</h2>
    <p>Only give this code to the customer or an authorized representative. It shows repair status and customer updates, never private work notes.</p>
    <?php if ($trackingError): ?><p role="alert"><?= h($trackingError) ?></p><?php endif; ?>
    <?php if ($trackingCode): ?>
        <p role="status">New five-character tracking code created. The previous code no longer works. Copy or print this code now; it is shown only once.</p>
        <label for="private-code">Tracking code</label>
        <textarea id="private-code" readonly rows="1" class="tracking-code"><?= h(
            $trackingCode,
        ) ?></textarea>
        <p>Enter this code under Track your repair. The Portal PIN is the last four digits of the phone number recorded when this code was created. Keep both private.</p>
        <?php if ($trackingUrl): ?>
            <div class="tracking-qr-panel" data-tracking-qr data-tracking-url="<?= h($trackingUrl) ?>">
                <h3>Scan to open private tracking</h3>
                <div class="tracking-qr-output" id="tracking-qr" aria-live="polite">
                    <p>Preparing QR code…</p>
                </div>
                <p>The QR code contains the tracking link only. The customer must still enter the separate four-digit PIN.</p>
            </div>
        <?php else: ?>
            <p role="status">QR code unavailable: set a valid full site URL in config/config.php. The tracking code and PIN still work manually.</p>
        <?php endif; ?>
        <a href="../track.php#code=<?= h(
            $trackingCode,
        ) ?>" class="secondary-btn no-print">Preview customer tracking</a>
    <?php else: ?>
        <form method="post" class="no-print">
            <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
            <input type="hidden" name="tracking_version" value="<?= h(
                $ticket['tracking_token_hash'],
            ) ?>">
            <label><input type="checkbox" name="confirm_share" value="1" required> Create a new private code and invalidate any previous code.</label>
            <p><button class="secondary-btn">Create tracking code and PIN</button></p>
        </form>
    <?php endif; ?>
</section>
<?php foreach ($devices as $device): ?><section class="dashboard-card ticket-receipt"><h2><?= h(
    $device['item_code'],
) ?></h2><dl class="receipt-details">
<?php foreach (
    [
        'device_type_snapshot' => 'Device type',
        'make_snapshot' => 'Brand',
        'model_snapshot' => 'Model',
        'serial_number_snapshot' => 'Serial number',
        'alternative_identifiers' => 'Other identifiers',
        'reported_symptoms' => 'Reported problem',
        'condition_notes' => 'Condition at intake',
        'repair_status' => 'Current status',
        'location_name' => 'Current storage location',
        'customer_name_at_signing' => 'Customer / authorized signer',
        'policy_version' => 'Acknowledged terms version',
    ]
    as $key => $label
): ?><div><dt><?= h($label) ?></dt><dd><?= h(
    $key === 'repair_status'
        ? repairStatusLabel((string) $device[$key])
        : ($device[$key] ?: 'Not recorded'),
) ?></dd></div><?php endforeach; ?>
</dl><div class="receipt-acknowledgment" aria-label="Customer intake acknowledgement">
<p><strong>Customer acknowledgement:</strong> <?= (int) ($device['acknowledgment_accepted'] ?? 0) === 1 ? 'Recorded' : 'Not recorded' ?></p>
<p><strong>Signed at:</strong> <?= h($device['acknowledgment_signed_at'] ? $device['acknowledgment_signed_at'] . ' UTC' : 'Not recorded') ?></p>
</div>
<div class="issuance-actions no-print">
<?php if ((int) $device['condition_photo_records'] === 0): ?>
<p>No condition photo was recorded for this device.</p>
<?php else:
    $photoMeta = intakeEvidenceInspectStored(
        $device['condition_photo'] ?? null,
        is_string($device['condition_photo_sha256'] ?? null) ? $device['condition_photo_sha256'] : null,
        isset($device['condition_photo_bytes']) ? (int) $device['condition_photo_bytes'] : null,
        is_string($device['condition_photo_mime'] ?? null) ? $device['condition_photo_mime'] : null,
    );
?>
<?php if ($photoMeta !== null):
    $photoKind = 'photo_' . (int) $device['child_sequence'];
?>
<div class="rt-evidence-block">
    <div class="rt-evidence-bar">
        <a class="secondary-btn" href="intake_evidence.php?ticket=<?= (int) $id ?>&amp;kind=<?= h($photoKind) ?>">View condition photo</a>
        <a class="secondary-btn" href="intake_evidence.php?ticket=<?= (int) $id ?>&amp;kind=<?= h($photoKind) ?>&amp;download=1">Download photo</a>
        <span class="rt-evidence-meta"><?= h($photoMeta['mime'] === 'image/png' ? 'PNG' : 'JPEG') ?> · <?= h(intakeFormatBytes((int) $photoMeta['bytes'])) ?> · <?= $photoMeta['checksum_verified'] ? 'SHA-256 verified' : 'Private file verified' ?></span>
    </div>
    <details class="rt-evidence-preview">
        <summary>Preview condition photo</summary>
        <img loading="lazy" src="intake_evidence.php?ticket=<?= (int) $id ?>&amp;kind=<?= h($photoKind) ?>" alt="Condition photo for <?= h($device['item_code']) ?>">
    </details>
</div>
<?php else: ?>
<p role="status">A condition photo record exists, but its private file is unavailable. Check the evidence storage and record before relying on the intake reference.</p>
<?php endif; ?>
<?php endif; ?>
</div></section><?php endforeach; ?>
<section class="dashboard-card ticket-receipt"><h2>Accessories at intake</h2><ul><?php foreach (
    $accessories
    as $accessory
): ?><li><?= h($accessory['item_code'] . ' · ' . $accessory['accessory_name']) ?> — <?= ($accessory[
     'received'
 ]
     ? 'Received'
     : 'Not received') .
     ($accessory['notes']
         ? ': ' . h($accessory['notes'])
         : '') ?></li><?php endforeach; ?></ul><p>Signed terms version: <?= h(
    $ticket['terms_version'],
) ?></p><div class="issuance-actions no-print">
<?php if (empty($ticket['terms_signature_path'])): ?>
<p>No signed intake form file is recorded for this ticket.</p>
<?php else:
    $signedMeta = intakeEvidenceInspectStored($ticket['terms_signature_path'] ?? null);
?>
<?php if ($signedMeta !== null): ?>
<div class="rt-evidence-block">
    <div class="rt-evidence-bar">
        <a class="secondary-btn" href="intake_evidence.php?ticket=<?= (int) $id ?>&amp;kind=signed_form">View signed intake form</a>
        <a class="secondary-btn" href="intake_evidence.php?ticket=<?= (int) $id ?>&amp;kind=signed_form&amp;download=1">Download signed form</a>
        <span class="rt-evidence-meta"><?= h($signedMeta['mime'] === 'image/png' ? 'PNG' : 'JPEG') ?> · <?= h(intakeFormatBytes((int) $signedMeta['bytes'])) ?> · Private file verified</span>
    </div>
    <details class="rt-evidence-preview">
        <summary>Preview signed intake form</summary>
        <img loading="lazy" src="intake_evidence.php?ticket=<?= (int) $id ?>&amp;kind=signed_form" alt="Signed intake form for <?= h($ticket['ticket_code']) ?>">
    </details>
</div>
<?php else: ?>
<p role="status">A signed intake form is recorded, but its private file is unavailable. Check the evidence storage and record before relying on the intake reference.</p>
<?php endif; ?>
<?php endif; ?>
</div><?php if (!empty($shopSettings['receipt_footer'])): ?><p class="receipt-footer-note"><?= h($shopSettings['receipt_footer']) ?></p><?php endif; ?></section>
</main>
<?php if ($trackingCode && $trackingUrl): ?>
<script src="../js/vendor/qrcode.js"></script>
<script src="../js/tracking-qr.js"></script>
<?php endif; ?>
</body></html>

