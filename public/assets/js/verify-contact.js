/**
 * Contact Email & Phone OTP Verification Helper (Customers & Staff)
 * Wires any button with [data-verify-channel="email|phone"] + [data-verify-input="#inputId"] or [data-verify-value="..."]
 * Uses /api/v1/verify/send and /api/v1/verify/confirm + RTAlerts (SweetAlert2).
 */
(function () {
    document.addEventListener('DOMContentLoaded', () => {
        const cfg = window.__RT_VERIFY_API__;
        if (!cfg) return;

        document.querySelectorAll('[data-verify-channel]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const channel = btn.dataset.verifyChannel;
                const inputSel = btn.dataset.verifyInput;
                const inputEl = inputSel ? document.querySelector(inputSel) : null;
                const value = (inputEl ? inputEl.value : (btn.dataset.verifyValue || '')).trim();

                if (!value) {
                    RTAlerts.error('Missing ' + channel, 'Please enter a valid ' + channel + ' first.');
                    if (inputEl) inputEl.focus();
                    return;
                }

                RTAlerts.loading('Sending verification code…');
                try {
                    const sendRes = await fetch(cfg.sendUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-CSRF-TOKEN': cfg.csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new URLSearchParams({ _csrf: cfg.csrf, channel, value }).toString(),
                    });
                    const sendJson = await sendRes.json();
                    RTAlerts.close();

                    if (!sendRes.ok || !sendJson.ok) {
                        RTAlerts.error('Invalid ' + channel, sendJson.error?.message || 'Could not send verification code.');
                        return;
                    }

                    const normalized = sendJson.data?.normalized || value;
                    if (inputEl) inputEl.value = normalized;

                    const demoNote = sendJson.data?.demo_code
                        ? ` (Demo code: ${sendJson.data.demo_code})`
                        : '';

                    const entered = await RTAlerts.promptCode({
                        title: `Verify ${channel === 'email' ? 'Email' : 'Contact Number'}`,
                        text: `Enter the 6-digit code sent to ${normalized}.${demoNote}`,
                        confirmText: 'Confirm Code',
                    });
                    if (!entered) return;

                    RTAlerts.loading('Verifying code…');
                    const confRes = await fetch(cfg.confirmUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-CSRF-TOKEN': cfg.csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new URLSearchParams({ _csrf: cfg.csrf, channel, value: normalized, code: entered }).toString(),
                    });
                    const confJson = await confRes.json();
                    RTAlerts.close();

                    if (!confRes.ok || !confJson.ok) {
                        RTAlerts.error('Verification failed', confJson.error?.message || 'Incorrect or expired code.');
                        return;
                    }

                    btn.className = 'btn btn-success btn-sm text-nowrap';
                    btn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>Verified';
                    btn.disabled = true;
                    RTAlerts.toastSuccess(`${channel === 'email' ? 'Email' : 'Contact number'} verified!`);
                } catch (err) {
                    RTAlerts.close();
                    RTAlerts.error('Network error', 'Could not reach the verification API.');
                }
            });
        });
    });
})();
