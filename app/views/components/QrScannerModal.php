<?php
/**
 * Staff QR Scanner Modal (Camera BarcodeDetector + Manual/USB Scanner Input Fallback)
 * Calls POST /api/v1/qr/resolve and routes staff directly to the ticket.
 */
use App\Core\Csrf;
use App\Core\Helpers;
?>
<div class="modal fade"
     id="rtQrScannerModal"
     tabindex="-1"
     aria-labelledby="rtQrScannerTitle"
     aria-hidden="true"
     data-resolve-url="<?= Helpers::e(Helpers::url('/api/v1/qr/resolve')) ?>"
     data-csrf="<?= Helpers::e(Csrf::token()) ?>">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="rtQrScannerTitle">
                    <i class="bi bi-qr-code-scan me-2 text-primary"></i>Scan Ticket QR
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close scanner"></button>
            </div>
            <div class="modal-body">
                <!-- Camera Preview Zone -->
                <div id="rtQrCameraBox" class="rounded-3 overflow-hidden bg-dark position-relative mb-3 d-none" style="aspect-ratio:4/3;">
                    <video id="rtQrVideo" class="w-100 h-100 object-fit-cover" playsinline muted></video>
                    <div class="position-absolute bottom-0 start-0 end-0 text-center py-2 small text-white" style="background:rgba(15,23,42,0.65);">
                        Point camera at a RepairTrack ticket QR code
                    </div>
                </div>

                <div id="rtQrCameraStatus" class="small text-muted mb-3"></div>

                <!-- Manual / USB Barcode Scanner Fallback -->
                <form id="rtQrManualForm">
                    <label class="form-label" for="rtQrManualInput">Or paste QR link / ticket code</label>
                    <div class="input-group input-group-sm">
                        <input type="text"
                               id="rtQrManualInput"
                               class="form-control font-monospace"
                               placeholder="https://.../q/token or A3F9C"
                               autocomplete="off"
                               required>
                        <button type="submit" class="btn btn-primary fw-semibold">Resolve</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
