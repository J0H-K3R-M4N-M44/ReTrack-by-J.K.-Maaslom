(() => {
    const toggle = document.getElementById('rtSidebarToggle');
    if (!toggle) return;

    function syncSidebar() {
        const compact = window.RTSettings.get().sidebar === 'compact';
        toggle.setAttribute('aria-expanded', String(!compact));
        toggle.setAttribute('aria-label', compact ? 'Expand sidebar' : 'Collapse sidebar');
    }

    syncSidebar();
    window.addEventListener('rt:settings-changed', syncSidebar);
    toggle.addEventListener('click', async () => {
        const sidebar = window.RTSettings.get().sidebar === 'compact' ? 'expanded' : 'compact';
        toggle.disabled = true;
        try {
            await window.RTSettings.save({ sidebar });
        } catch {
            window.RTAlerts?.toastWarning('Could not confirm the sidebar setting');
        } finally {
            toggle.disabled = false;
        }
    });
})();
