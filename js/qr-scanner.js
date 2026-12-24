(() => {
  const activeScanners = new Set();
  window.addEventListener('repairtrack:modal-close', () => [...activeScanners].forEach((stop) => stop()));
  function init(root = document) {
    root.querySelectorAll('[data-qr-scan-target]').forEach((btn) => {
      if (btn.dataset.qrReady === '1') return;
      btn.dataset.qrReady = '1';
      const targetId = btn.dataset.qrScanTarget;
      const input = document.getElementById(targetId);
      if (!input || !navigator.mediaDevices?.getUserMedia || typeof window.jsQR !== 'function') {
        btn.hidden = true;
        return;
      }

      btn.addEventListener('click', async () => {
        const modal = document.createElement('div');
        modal.className = 'rt-qr-modal';
        const box = document.createElement('div');
        box.className = 'rt-qr-box';
        box.setAttribute('role', 'dialog');
        box.setAttribute('aria-modal', 'true');
        box.setAttribute('aria-label', 'Scan QR code');

        const header = document.createElement('div');
        header.className = 'rt-qr-head';
        const heading = document.createElement('strong');
        heading.textContent = 'Scan tracking QR code';
        const closeButton = document.createElement('button');
        closeButton.type = 'button';
        closeButton.className = 'secondary-btn';
        closeButton.dataset.qrClose = '';
        closeButton.textContent = 'Close';
        header.append(heading, closeButton);

        const videoElement = document.createElement('video');
        videoElement.playsInline = true;
        videoElement.muted = true;
        videoElement.autoplay = true;
        videoElement.className = 'rt-qr-video';

        const status = document.createElement('p');
        status.className = 'rt-qr-status';
        status.textContent = 'Point your camera at the RepairTrack QR code...';
        box.append(header, videoElement, status);
        modal.appendChild(box);
        const modalHost = btn.closest('dialog[open]') || document.body;
        modalHost.appendChild(modal);

        const video = modal.querySelector('video');
        const statusEl = modal.querySelector('.rt-qr-status');
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        let stream = null;
        let rafId = null;
        let stopped = false;

        function stop() {
          stopped = true;
          activeScanners.delete(stop);
          if (rafId) cancelAnimationFrame(rafId);
          if (stream) stream.getTracks().forEach((t) => t.stop());
          modal.remove();
        }
        activeScanners.add(stop);

        modal.querySelector('[data-qr-close]').addEventListener('click', stop);
        modal.addEventListener('click', (e) => {
          if (e.target === modal) stop();
        });

        try {
          stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
          if (stopped) { stream.getTracks().forEach((t) => t.stop()); return; }
          video.srcObject = stream;
          await video.play();

          const tick = () => {
            if (video.readyState === video.HAVE_ENOUGH_DATA) {
              canvas.width = video.videoWidth;
              canvas.height = video.videoHeight;
              ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
              const img = ctx.getImageData(0, 0, canvas.width, canvas.height);
              const code = window.jsQR(img.data, img.width, img.height, { inversionAttempts: 'dontInvert' });
              if (code && code.data) {
                let value = code.data.trim();
                try {
                  const u = new URL(value);
                  value = u.searchParams.get('code') || u.searchParams.get('q') || value;
                } catch {}
                input.value = value;
                input.dispatchEvent(new Event('input', { bubbles: true }));
                stop();
                return;
              }
            }
            rafId = requestAnimationFrame(tick);
          };
          rafId = requestAnimationFrame(tick);
        } catch (err) {
          statusEl.textContent = 'Camera unavailable: ' + (err?.message || 'permission denied');
        }
      });
    });
  }
  document.addEventListener('DOMContentLoaded', () => init());
  window.addEventListener('repairtrack:modal-content', () => init(document));
})();
