(() => {
    const workspace = window.__RT_WORKSPACE__;
    const scheme = window.matchMedia('(prefers-color-scheme: dark)');
    const root = document.documentElement;
    const visitorKey = 'rt_guest_appearance_v1';
    let committed = workspace?.preferences ?? { theme: 'system', accent: '', density: 'comfortable' };
    if (!workspace) {
        try {
            const visitor = JSON.parse(localStorage.getItem(visitorKey) ?? '{}');
            committed = { ...committed, ...visitor };
        } catch {}
    }
    let pending = Promise.resolve();

    function apply(preferences = committed) {
        const theme = preferences.theme === 'system' ? (scheme.matches ? 'tide' : 'slate') : preferences.theme;
        root.dataset.theme = theme;
        root.dataset.density = preferences.density;
        root.dataset.typography = preferences.typography ?? 'default';
        root.dataset.sidebar = preferences.sidebar ?? 'expanded';

        if (/^#[0-9a-f]{6}$/i.test(preferences.accent)) {
            root.style.setProperty('--rt-primary', preferences.accent);
            root.style.setProperty('--bd-accent', preferences.accent);
        } else {
            root.style.removeProperty('--rt-primary');
            root.style.removeProperty('--bd-accent');
        }
    }

    function commit(preferences) {
        const previous = committed;
        committed = preferences;
        apply();
        window.dispatchEvent(new CustomEvent('rt:settings-changed', {
            detail: { previous, preferences },
        }));
    }

    function save(patch) {
        if (Object.keys(patch).length === 0) return Promise.resolve();
        const request = pending.then(async () => {
            if (!workspace) {
                const preferences = { ...committed, ...patch };
                localStorage.setItem(visitorKey, JSON.stringify(preferences));
                commit(preferences);
                return;
            }

            const body = new URLSearchParams();
            for (const [key, value] of Object.entries(patch)) {
                body.set(key, typeof value === 'boolean' ? Number(value) : value);
            }
            const response = await fetch(workspace.url, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': workspace.csrf },
                body,
                signal: AbortSignal.timeout(15000),
            });
            if (!response.headers.get('content-type')?.includes('application/json')) {
                throw new Error('Your session may have expired. Refresh the page, sign in, and try again.');
            }
            const result = await response.json();
            if (!response.ok) {
                throw new Error(result.message || result.error || 'Workspace settings request failed. Please try again.');
            }
            if (!result.ok || !result.preferences) throw new Error('Workspace settings were not confirmed.');
            commit(result.preferences);
        });
        pending = request.catch(() => {});
        return request;
    }

    window.RTSettings = { get: () => ({ ...committed }), apply, save };
    apply();
    scheme.addEventListener('change', () => apply());
})();
