<?php
use App\Core\Csrf;
use App\Core\Helpers;
$qrApiUrl = Helpers::url('/api/v1/tickets/' . urlencode($ticket['ticket_code']) . '/qr?format=svg&size=280');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 no-print">
    <div class="d-flex gap-2">
        <a href="<?= Helpers::e(Helpers::url('/cashier/ticket/' . $ticket['id'])) ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Open Ticket
        </a>
        <a href="<?= Helpers::e(Helpers::url('/cashier/intake')) ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>New Intake
        </a>
    </div>
    <div class="d-flex gap-2">
        <button type="button" id="btnRegenerateQr" class="btn btn-outline-warning text-dark btn-sm">
            <i class="bi bi-arrow-repeat me-1"></i>Regenerate QR
        </button>
        <button onclick="window.print()" class="btn btn-primary btn-sm">
            <i class="bi bi-printer me-1"></i>Print Intake Slip
        </button>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card border shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
                    <div>
                        <h4 class="fw-bold mb-1">RepairTrack — Device Intake Slip</h4>
                        <div class="small text-muted">
                            <?= Helpers::e($ticket['branch_name']) ?> (<?= Helpers::e($ticket['branch_code']) ?>)<br>
                            <?= Helpers::e($ticket['branch_address']) ?> · <?= Helpers::e($ticket['branch_contact']) ?>
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="small text-muted">Ticket Code</div>
                        <div class="fs-3 fw-bold font-monospace text-primary"><?= Helpers::e($ticket['ticket_code']) ?></div>
                        <div class="small">Portal PIN: <strong class="font-monospace"><?= Helpers::e($ticket['portal_pin']) ?></strong></div>
                    </div>
                </div>

                <div class="row g-3 align-items-center mb-3">
                    <div class="col-sm-8">
                        <table class="table table-sm table-borderless mb-0">
                            <tr><td class="text-muted" style="width:140px;">Customer:</td><td class="fw-semibold"><?= Helpers::e($ticket['customer_name']) ?></td></tr>
                            <tr><td class="text-muted">Contact:</td><td><?= Helpers::e($ticket['customer_contact']) ?> / <?= Helpers::e($ticket['customer_email']) ?></td></tr>
                            <tr><td class="text-muted">Device:</td><td class="fw-semibold"><?= Helpers::e($ticket['brand'] . ' ' . $ticket['model']) ?> (<?= Helpers::e($ticket['device_type']) ?>)</td></tr>
                            <tr><td class="text-muted">Serial / IMEI:</td><td class="font-monospace"><?= Helpers::e($ticket['serial_imei']) ?></td></tr>
                            <tr><td class="text-muted">Accessories:</td><td><?= Helpers::e($ticket['accessories']) ?></td></tr>
                            <tr><td class="text-muted">Intake Type:</td><td><?= Helpers::e($ticket['intake_type']) ?></td></tr>
                            <tr><td class="text-muted">Technician:</td><td><?= Helpers::e($ticket['technician_name'] ?? 'Pending Assignment') ?></td></tr>
                            <tr><td class="text-muted">Date Checked In:</td><td><?= Helpers::e(Helpers::formatDateTime($ticket['created_at'])) ?></td></tr>
                        </table>
                    </div>
                    <div class="col-sm-4 text-center">
                        <img id="slipQrImg" src="<?= Helpers::e($qrApiUrl) ?>" alt="QR Code" class="img-fluid border p-2 bg-white" style="max-width:170px;">
                        <div class="small text-muted mt-1">Scan to track repair<br>(PIN required)</div>
                    </div>
                </div>

                <div class="bg-light rounded p-3 mb-3">
                    <div class="small text-muted fw-semibold">Reported Issue</div>
                    <div><?= nl2br(Helpers::e($ticket['reported_issue'])) ?></div>
                </div>

                <div class="small text-muted border-top pt-2">
                    <strong>Notice:</strong> Keep this slip for pickup verification. <?= Helpers::e($ticket['unclaimed_policy_note']) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const btn = document.getElementById('btnRegenerateQr');
    const img = document.getElementById('slipQrImg');
    if (!btn) return;

    btn.addEventListener('click', async () => {
        const ok = await RTAlerts.confirm({
            title: 'Regenerate QR code?',
            text: 'Previously printed QR slips for ticket <?= Helpers::e($ticket['ticket_code']) ?> will be revoked immediately.',
            confirmText: 'Yes, regenerate QR'
        });
        if (!ok) return;

        RTAlerts.loading('Rotating QR token…');
        try {
            const csrf = <?= json_encode(Csrf::token()) ?>;
            const res = await fetch(<?= json_encode(Helpers::url('/api/v1/tickets/' . $ticket['id'] . '/qr/regenerate')) ?>, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                body: new URLSearchParams({ _csrf: csrf }).toString()
            });
            const json = await res.json();
            RTAlerts.close();
            if (!res.ok || !json.ok) {
                RTAlerts.error('Regeneration failed', json.error?.message || 'Could not regenerate QR code.');
                return;
            }
            if (img && json.data?.qr_image_url) {
                img.src = json.data.qr_image_url;
            }
            RTAlerts.toastSuccess('QR code regenerated — old QR revoked');
        } catch (err) {
            RTAlerts.close();
            RTAlerts.error('Network error', 'Could not reach the QR API.');
        }
    });
})();
</script>
