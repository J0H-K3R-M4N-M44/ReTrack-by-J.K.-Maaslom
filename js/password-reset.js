(() => {
    const tokenField = document.getElementById('reset-token');
    const form = tokenField && tokenField.form;
    if (!tokenField || !form) {
        // A second reset link may be opened while the same tab still shows the
        // previous success page. Reload so the server renders a fresh form.
        window.addEventListener('hashchange', () => {
            if (window.location.hash.includes('token=')) window.location.reload();
        });
        return;
    }

    const consumeTokenFragment = () => {
        // URL fragments are not sent in HTTP requests or access-log query strings.
        const fragment = window.location.hash.startsWith('#')
            ? window.location.hash.slice(1)
            : '';
        const fragmentToken = new URLSearchParams(fragment).get('token') || '';
        if (/^[a-f0-9]{64}$/.test(fragmentToken)) {
            tokenField.value = fragmentToken;
        }

        // Remove the credential from the current history entry after copying it
        // into the hidden POST field. This also handles same-document hash changes.
        if (window.location.search || window.location.hash) {
            window.history.replaceState(null, document.title, window.location.pathname);
        }
    };

    window.addEventListener('hashchange', consumeTokenFragment);
    consumeTokenFragment();

    // Keep the form available for expired/malformed links so the server can
    // explain the error. Only block submission when no token was supplied.
    const help = document.getElementById('reset-token-help');
    if (tokenField.value === '') {
        if (help) help.hidden = false;
        form.addEventListener('submit', event => {
            if (tokenField.value === '') {
                event.preventDefault();
                if (help) help.hidden = false;
            }
        });
    }
})();
