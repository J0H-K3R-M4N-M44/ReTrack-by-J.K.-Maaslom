(() => {
  const panel = document.querySelector('[data-tracking-qr]');
  if (!panel) return;

  const output = panel.querySelector('.tracking-qr-output');
  const trackingUrl = panel.dataset.trackingUrl;
  if (!output || !trackingUrl) return;
  if (typeof window.qrcode !== 'function') {
    output.textContent = 'QR code unavailable. Use the tracking code and PIN printed above.';
    return;
  }

  try {
    const qr = window.qrcode(0, 'M');
    qr.addData(trackingUrl);
    qr.make();
    output.innerHTML = qr.createImgTag(6, 8, 'Scan to open private RepairTrack tracking');
    const image = output.querySelector('img');
    if (image) {
      image.width = 180;
      image.height = 180;
      image.loading = 'eager';
    }
  } catch (error) {
    output.textContent = 'QR code could not be prepared. Use the tracking code and PIN printed above.';
  }
})();
