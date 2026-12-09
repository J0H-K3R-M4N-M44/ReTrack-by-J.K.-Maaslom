(() => {
    const tokenField = document.getElementById('reset-token');
    const form = tokenField && tokenField.form;
    if (!tokenField || !form) return;

    // New links carry the credential in the URL fragment. Fragments are not
    // sent in HTTP requests or access-log query strings.
    const fragment = window.location.hash.startsWith('#')
        ? window.location.hash.slice(1)
        : '';
    const fragmentToken = new URLSearchParams(fragment).get('token') || '';
    if (/^[a-f0-9]{64}$/.test(fragmentToken)) {
        tokenField.value = fragmentToken;
    }

    // Copy legacy query tokens into the POST field, then clean browser history.
    if (window.location.search || window.location.hash) {
        window.history.replaceState(null, document.title, window.location.pathname);
    }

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
