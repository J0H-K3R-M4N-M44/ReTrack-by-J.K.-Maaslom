(() => {
  'use strict';
  const form = document.querySelector('[data-signature-capture]')?.closest('form');
  const canvas = form?.querySelector('[data-signature-canvas]');
  const fileInput = form?.querySelector('[name="signed_form"]');
  const clearButton = form?.querySelector('[data-signature-clear]');
  const status = form?.querySelector('[data-signature-status]');
  if (!form || !canvas || !fileInput || !clearButton || !status) return;
  const context = canvas.getContext('2d');
  if (!context) return;

  context.strokeStyle = '#142b38';
  context.lineWidth = 5;
  context.lineCap = 'round';
  context.lineJoin = 'round';
  let drawing = false;
  let hasSignature = false;
  let submitting = false;

  const point = event => {
    const rect = canvas.getBoundingClientRect();
    return {
      x: (event.clientX - rect.left) * canvas.width / rect.width,
      y: (event.clientY - rect.top) * canvas.height / rect.height
    };
  };

  canvas.addEventListener('pointerdown', event => {
    event.preventDefault();
    drawing = true;
    canvas.setPointerCapture(event.pointerId);
    const p = point(event);
    context.beginPath();
    context.moveTo(p.x, p.y);
    context.lineTo(p.x + 0.1, p.y + 0.1);
    context.stroke();
    hasSignature = true;
    fileInput.required = false;
    status.textContent = 'Signature captured.';
  });

  canvas.addEventListener('pointermove', event => {
    if (!drawing) return;
    event.preventDefault();
    const p = point(event);
    context.lineTo(p.x, p.y);
    context.stroke();
  });

  const finish = () => { drawing = false; };
  canvas.addEventListener('pointerup', finish);
  canvas.addEventListener('pointercancel', finish);

  // If staff chooses a scanned paper form file, respect that choice instead of
  // overwriting it with an earlier canvas stroke on submit.
  fileInput.addEventListener('change', () => {
    if (fileInput.files && fileInput.files.length > 0) {
      context.clearRect(0, 0, canvas.width, canvas.height);
      hasSignature = false;
      fileInput.required = true;
      status.textContent = 'Signed paper form file selected.';
    }
  });

  clearButton.addEventListener('click', () => {
    context.clearRect(0, 0, canvas.width, canvas.height);
    hasSignature = false;
    fileInput.value = '';
    fileInput.required = true;
    status.textContent = 'Signature cleared. Sign again or upload the signed paper form.';
  });

  form.addEventListener('submit', event => {
    if (!hasSignature) return;
    event.preventDefault();
    if (submitting) return;
    submitting = true;
    const submitBtn = event.submitter || form.querySelector('button[type="submit"], button[name="intent"]');
    if (submitBtn) submitBtn.disabled = true;

    // Export onto a solid white backdrop so dark-ink strokes remain legible on
    // dark UI themes, PDF viewers, and printed receipts.
    const exportCanvas = document.createElement('canvas');
    exportCanvas.width = canvas.width;
    exportCanvas.height = canvas.height;
    const exportCtx = exportCanvas.getContext('2d');
    if (exportCtx) {
      exportCtx.fillStyle = '#ffffff';
      exportCtx.fillRect(0, 0, exportCanvas.width, exportCanvas.height);
      exportCtx.drawImage(canvas, 0, 0);
    }

    (exportCtx ? exportCanvas : canvas).toBlob(blob => {
      if (!blob) {
        submitting = false;
        if (submitBtn) submitBtn.disabled = false;
        status.textContent = 'Could not prepare the signature. Please sign again or upload the paper form.';
        return;
      }
      const transfer = new DataTransfer();
      transfer.items.add(new File([blob], 'customer-signature.png', { type: 'image/png' }));
      fileInput.files = transfer.files;
      // HTMLFormElement.submit() does not include the clicked submit button's
      // name/value. Preserve the review intent for the server-side workflow.
      let intent = form.querySelector('input[type="hidden"][name="intent"]');
      if (!intent) {
        intent = document.createElement('input');
        intent.type = 'hidden';
        intent.name = 'intent';
        form.appendChild(intent);
      }
      intent.value = 'review';
      form.submit();
    }, 'image/png');
  });
})();
