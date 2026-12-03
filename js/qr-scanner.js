(() => {
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-qr-scan-target]').forEach((btn) => {
      const targetId = btn.dataset.qrScanTarget;
      const input = document.getElementById(targetId);
      if (!input || !navigator.mediaDevices?.getUserMedia || typeof window.jsQR !== 'function') {
        btn.hidden = true;
        return;
      }

      btn.addEventListener('click', async () => {
        const modal = document.createElement('div');
        modal.className = 'rt-qr-modal';
        modal.innerHTML = `
          <div class="rt-qr-box" role="dialog" aria-modal="true" aria-label="Scan QR code">
            <div class="rt-qr-head">
              <strong>Scan tracking QR code</strong>
              <button type="button" class="secondary-btn" data-qr-close>Close</button>
            </div>
            <video playsinline muted autoplay class="rt-qr-video"></video>
            <p class="rt-qr-status">Point your camera at the RepairTrack QR code...</p>
          </div>
        `;
        document.body.appendChild(modal);

        const video = modal.querySelector('video');
        const statusEl = modal.querySelector('.rt-qr-status');
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        let stream = null;
        let rafId = null;

        function stop() {
          if (rafId) cancelAnimationFrame(rafId);
          if (stream) stream.getTracks().forEach((t) => t.stop());
          modal.remove();
        }

        modal.querySelector('[data-qr-close]').addEventListener('click', stop);
        modal.addEventListener('click', (e) => {
          if (e.target === modal) stop();
        });

        try {
          stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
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
  });
})();
