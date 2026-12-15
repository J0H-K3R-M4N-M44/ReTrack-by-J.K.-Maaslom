/**
 * RepairTrack Shared Alerts Helper (SweetAlert2)
 * Single entry point for all toasts, errors, confirmations, and loading modals.
 * Never call Swal.fire() directly outside this module.
 */
(function () {
    const BRAND_BLUE = '#2563eb';
    const DANGER_RED = '#dc2626';

    const ToastMixin = () => Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 2800,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer);
            toast.addEventListener('mouseleave', Swal.resumeTimer);
        },
    });

    const RTAlerts = {
        toastSuccess(title, text = '') {
            return ToastMixin().fire({
                icon: 'success',
                title,
                ...(text ? { text } : {}),
            });
        },

        toastInfo(title, text = '') {
            return ToastMixin().fire({
                icon: 'info',
                title,
                ...(text ? { text } : {}),
            });
        },

        toastWarning(title, text = '') {
            return ToastMixin().fire({
                icon: 'warning',
                title,
                ...(text ? { text } : {}),
            });
        },

        toastUndo(title, onUndo) {
            return Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title,
                showConfirmButton: true,
                confirmButtonText: 'Undo',
                confirmButtonColor: BRAND_BLUE,
                timer: 5000,
                timerProgressBar: true,
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer);
                    toast.addEventListener('mouseleave', Swal.resumeTimer);
                },
            }).then((result) => {
                if (result.isConfirmed && typeof onUndo === 'function') {
                    onUndo();
                }
            });
        },

        error(title, message = 'Something went wrong. Please try again.') {
            return Swal.fire({
                icon: 'error',
                title: title || 'Action failed',
                text: message || 'Something went wrong. Please try again.',
                confirmButtonText: 'OK',
                confirmButtonColor: BRAND_BLUE,
            });
        },

        async confirm({ title, text = '', confirmText = 'Yes, continue', cancelText = 'Cancel', destructive = false }) {
            const isDanger = destructive || /log out|deny|delete|unrepairable|revoke/i.test(title + ' ' + confirmText);
            const result = await Swal.fire({
                icon: 'warning',
                title,
                text,
                showCancelButton: true,
                confirmButtonText: confirmText,
                cancelButtonText: cancelText,
                confirmButtonColor: isDanger ? DANGER_RED : BRAND_BLUE,
                focusCancel: true,
            });
            return Boolean(result.isConfirmed);
        },

        loading(title = 'Processing…') {
            return Swal.fire({
                title,
                allowOutsideClick: false,
                allowEscapeKey: false,
                didOpen: () => {
                    Swal.showLoading();
                },
            });
        },

        async promptCode({ title, text = '', placeholder = 'Enter 6-digit code', confirmText = 'Verify' }) {
            const result = await Swal.fire({
                icon: 'info',
                title,
                text,
                input: 'text',
                inputPlaceholder: placeholder,
                inputAttributes: { maxlength: 6, inputmode: 'numeric', autocomplete: 'one-time-code' },
                showCancelButton: true,
                confirmButtonText: confirmText,
                cancelButtonText: 'Cancel',
                confirmButtonColor: BRAND_BLUE,
                focusCancel: false,
            });
            return result.isConfirmed ? String(result.value || '').trim() : null;
        },

        async promptText({ title, text = '', placeholder = '', confirmText = 'Confirm', required = false, destructive = false, icon = 'question' }) {
            const result = await Swal.fire({
                icon,
                title,
                text,
                input: 'text',
                inputPlaceholder: placeholder,
                showCancelButton: true,
                confirmButtonText: confirmText,
                cancelButtonText: 'Cancel',
                confirmButtonColor: destructive ? DANGER_RED : BRAND_BLUE,
                focusCancel: destructive,
                inputValidator: required ? (v => (!v || !v.trim()) ? 'This field is required.' : null) : undefined,
            });
            return result.isConfirmed ? String(result.value || '').trim() : null;
        },

        async promptStockAdjust({ label, currentStock, reserved }) {
            const escHtml = (s) => {
                const d = document.createElement('div');
                d.textContent = s == null ? '' : String(s);
                return d.innerHTML;
            };
            const result = await Swal.fire({
                title: 'Adjust Stock',
                html: `<div class="small text-muted mb-2">${escHtml(label)}<br>On hand: <strong>${Number(currentStock)}</strong> · Reserved: <strong>${Number(reserved)}</strong></div>`
                    + `<input id="swalAdjDelta" type="number" class="swal2-input" placeholder="Delta (e.g. +5 or -2)">`
                    + `<input id="swalAdjReason" type="text" class="swal2-input" placeholder="Mandatory reason (e.g. Physical count / damaged)">`,
                focusConfirm: false,
                showCancelButton: true,
                confirmButtonColor: BRAND_BLUE,
                confirmButtonText: 'Apply Adjustment',
                preConfirm: () => {
                    const delta = parseInt(document.getElementById('swalAdjDelta').value, 10);
                    const reason = document.getElementById('swalAdjReason').value.trim();
                    if (!delta || isNaN(delta)) { Swal.showValidationMessage('Enter a non-zero quantity change.'); return false; }
                    if (!reason) { Swal.showValidationMessage('Reason is required for audit trail.'); return false; }
                    return { delta, reason };
                },
            });
            return result.isConfirmed ? result.value : null;
        },

        close() {
            Swal.close();
        },
    };

    window.RTAlerts = RTAlerts;

    // ---- Automatic Bindings on DOM Ready ----
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof Swal === 'undefined') return;

        // 1. Render server-side PHP flash messages via SweetAlert2 (no inline banners)
        const flashes = Array.isArray(window.__RT_FLASHES__) ? window.__RT_FLASHES__ : [];
        flashes.forEach((f) => {
            const type = f.type || 'info';
            const msg = f.message || '';
            if (!msg) return;
            if (type === 'danger' || type === 'error') {
                RTAlerts.error('Something went wrong', msg);
            } else if (type === 'success') {
                RTAlerts.toastSuccess(msg);
            } else if (type === 'warning') {
                RTAlerts.toastWarning(msg);
            } else {
                RTAlerts.toastInfo(msg);
            }
        });

        // 2. Branch switch toast (set before navigating to new branch URL)
        try {
            const switched = sessionStorage.getItem('rt_branch_switched');
            if (switched) {
                sessionStorage.removeItem('rt_branch_switched');
                RTAlerts.toastSuccess('Switched to ' + switched);
            }
        } catch {}

        document.querySelectorAll('[data-branch-switch]').forEach((link) => {
            link.addEventListener('click', () => {
                try {
                    sessionStorage.setItem('rt_branch_switched', link.dataset.branchSwitch || 'selected branch');
                } catch {}
            });
        });

        // 3. Declarative SweetAlert2 confirmations on destructive/irreversible forms
        document.querySelectorAll('form[data-confirm-title]').forEach((form) => {
            form.addEventListener('submit', async (e) => {
                if (form.dataset.confirmed === '1') return;
                e.preventDefault();

                const ok = await RTAlerts.confirm({
                    title: form.dataset.confirmTitle,
                    text: form.dataset.confirmText || '',
                    confirmText: form.dataset.confirmBtn || 'Yes, proceed',
                });
                if (!ok) return;

                form.dataset.confirmed = '1';
                RTAlerts.loading(form.dataset.loadingText || 'Processing…');
                if (RTBeginSubmit(form)) form.submit();
            });
        });

        // 4. Declarative SweetAlert2 confirmations on specific submit buttons inside multi-action forms
        document.querySelectorAll('button[data-confirm-title]').forEach((btn) => {
            btn.addEventListener('click', async (e) => {
                if (btn.dataset.confirmed === '1') return;
                e.preventDefault();

                const ok = await RTAlerts.confirm({
                    title: btn.dataset.confirmTitle,
                    text: btn.dataset.confirmText || '',
                    confirmText: btn.dataset.confirmBtn || 'Yes, continue',
                });
                if (!ok) return;

                btn.dataset.confirmed = '1';
                RTAlerts.loading(btn.dataset.loadingText || 'Processing…');
                const form = btn.closest('form');
                if (form) {
                    if (btn.name) {
                        const hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = btn.name;
                        hidden.value = btn.value;
                        form.appendChild(hidden);
                    }
                    if (RTBeginSubmit(form)) form.submit();
                }
            });
        });
    });
})();

// Keep named submitters enabled so the server receives the selected action.
function RTBeginSubmit(form) {
    if (form.hasAttribute('data-submitting')) return false;
    form.dataset.submitting = '1';
    form.setAttribute('aria-busy', 'true');
    return true;
}
window.addEventListener('submit', event => {
    const form = event.target;
    if (event.defaultPrevented || form.method !== 'post' || form.target === '_blank') return;
    if (!RTBeginSubmit(form)) event.preventDefault();
});
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitting]').forEach(form => {
        delete form.dataset.submitting;
        form.removeAttribute('aria-busy');
        form.querySelectorAll('[data-confirmed]').forEach(button => delete button.dataset.confirmed);
        delete form.dataset.confirmed;
    });
});

// Keep the browser's native validation message and highlight the invalid field.
document.addEventListener('invalid', event => {
    event.target.classList.add('is-invalid');
}, true);
document.addEventListener('input', event => {
    if (event.target.validity?.valid) event.target.classList.remove('is-invalid');
});
