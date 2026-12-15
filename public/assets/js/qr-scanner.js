/**
 * Staff Browser QR Scanner (Native BarcodeDetector + Manual/USB Scanner Fallback)
 * Posts scanned payload to POST /api/v1/qr/resolve and routes by role.
 */
(function () {
    const modalEl = document.getElementById('rtQrScannerModal');
    if (!modalEl) return;

    const resolveUrl = modalEl.dataset.resolveUrl;
    const csrf = modalEl.dataset.csrf;
    const cameraBox = document.getElementById('rtQrCameraBox');
    const videoEl = document.getElementById('rtQrVideo');
    const statusEl = document.getElementById('rtQrCameraStatus');
    const manualForm = document.getElementById('rtQrManualForm');
    const manualInput = document.getElementById('rtQrManualInput');

    let stream = null;
    let rafId = null;
    let resolving = false;

    function stopCamera() {
        if (rafId) {
            cancelAnimationFrame(rafId);
            rafId = null;
        }
        if (stream) {
            stream.getTracks().forEach(t => t.stop());
            stream = null;
        }
        if (videoEl) videoEl.srcObject = null;
        cameraBox.classList.add('d-none');
    }

    async function resolvePayload(payload) {
        if (resolving || !payload) return;
        resolving = true;
        stopCamera();

        const modalInst = bootstrap.Modal.getInstance(modalEl);
        if (modalInst) modalInst.hide();

        if (window.RTAlerts) RTAlerts.loading('Resolving QR code…');

        try {
            const res = await fetch(resolveUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new URLSearchParams({ _csrf: csrf, payload: payload.trim() }).toString(),
            });
            const json = await res.json();
            if (window.RTAlerts) RTAlerts.close();

            if (!res.ok || !json.ok || !json.data) {
                const msg = json.error?.message || 'Could not resolve QR code.';
                if (window.RTAlerts) RTAlerts.error('QR Scan Failed', msg);
                return;
            }

            const d = json.data;
            if (window.RTAlerts) {
                RTAlerts.toastSuccess(`Opening ${d.ticket_code} (${d.customer_name})`);
            }
            window.location.href = d.open_url;
        } catch (err) {
            if (window.RTAlerts) {
                RTAlerts.close();
                RTAlerts.error('Network Error', 'Could not reach the QR resolver endpoint.');
            }
        } finally {
            resolving = false;
        }
    }

    async function startCamera() {
        statusEl.textContent = '';
        const hasNative = 'BarcodeDetector' in window;
        const hasJsQr = typeof window.jsQR === 'function';

        if ((!hasNative && !hasJsQr) || !navigator.mediaDevices?.getUserMedia) {
            statusEl.textContent = 'Live camera QR detection is unavailable in this browser. Paste the QR link or scan with a USB scanner below.';
            manualInput.focus();
            return;
        }

        try {
            const detector = hasNative ? new BarcodeDetector({ formats: ['qr_code'] }) : null;
            const canvas = !detector ? document.createElement('canvas') : null;
            const ctx = canvas ? canvas.getContext('2d', { willReadFrequently: true }) : null;

            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false,
            });
            videoEl.srcObject = stream;
            await videoEl.play();
            cameraBox.classList.remove('d-none');
            statusEl.textContent = detector
                ? 'Camera active — scanning for QR code…'
                : 'Camera active (jsQR fallback) — scanning for QR code…';

            const scanLoop = async () => {
                if (!stream || resolving) return;
                try {
                    if (detector) {
                        const codes = await detector.detect(videoEl);
                        if (codes && codes.length > 0 && codes[0].rawValue) {
                            resolvePayload(codes[0].rawValue);
                            return;
                        }
                    } else if (ctx && videoEl.readyState >= 2 && videoEl.videoWidth > 0) {
                        canvas.width = videoEl.videoWidth;
                        canvas.height = videoEl.videoHeight;
                        ctx.drawImage(videoEl, 0, 0, canvas.width, canvas.height);
                        const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                        const decoded = window.jsQR(imgData.data, imgData.width, imgData.height, { inversionAttempts: 'dontInvert' });
                        if (decoded && decoded.data) {
                            resolvePayload(decoded.data);
                            return;
                        }
                    }
                } catch {}
                rafId = requestAnimationFrame(scanLoop);
            };
            rafId = requestAnimationFrame(scanLoop);
        } catch (err) {
            statusEl.textContent = 'Camera permission denied or unavailable. Use the manual input below.';
            manualInput.focus();
        }
    }

    function openScanner() {
        manualInput.value = '';
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    modalEl.addEventListener('shown.bs.modal', startCamera);
    modalEl.addEventListener('hidden.bs.modal', stopCamera);

    manualForm.addEventListener('submit', e => {
        e.preventDefault();
        resolvePayload(manualInput.value);
    });

    document.querySelectorAll('[data-open-qr-scanner]').forEach(btn => {
        btn.addEventListener('click', openScanner);
    });
    window.addEventListener('rt:open-qr-scanner', openScanner);
})();
