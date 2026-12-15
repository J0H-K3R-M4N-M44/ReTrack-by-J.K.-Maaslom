(() => {
    'use strict';

    const root = document.getElementById('adminDashboard');
    const configElement = document.getElementById('adminDashboardConfig');
    if (!root || !configElement) return;

    let config;
    try { config = JSON.parse(configElement.textContent); } catch { return; }

    const grid = document.getElementById('dashboardWidgets');
    const panel = document.getElementById('dashboardCustomizer');
    const form = document.getElementById('dashboardLayoutForm');
    const list = document.getElementById('dashboardLayoutList');
    const toggle = document.getElementById('dashboardCustomize');
    const saveButton = document.getElementById('dashboardLayoutSave');
    const cancelButton = document.getElementById('dashboardLayoutCancel');
    const closeButton = document.getElementById('dashboardLayoutClose');
    const resetButton = document.getElementById('dashboardLayoutReset');
    const status = document.getElementById('dashboardLayoutStatus');
    const input = document.getElementById('dashboardLayoutInput');
    const empty = document.getElementById('dashboardEmpty');
    if (![grid, panel, form, list, toggle, saveButton, cancelButton, closeButton,
        resetButton, status, input, empty].every(Boolean)) return;

    const catalog = config.catalog;
    const ids = Object.keys(catalog);
    const widgets = new Map([...grid.querySelectorAll('[data-dashboard-widget]')]
        .map(element => [element.dataset.dashboardWidget, element]));
    const items = new Map([...list.querySelectorAll('[data-layout-id]')]
        .map(element => [element.dataset.layoutId, element]));
    const clone = rows => rows.map(row => ({ id: row.id, size: row.size, visible: row.visible }));
    function isLayout(rows) {
        return Array.isArray(rows) && rows.length === ids.length
            && new Set(rows.map(row => row?.id)).size === ids.length
            && rows.every(row => row && Object.hasOwn(catalog, row.id)
                && catalog[row.id].sizes.includes(row.size) && typeof row.visible === 'boolean');
    }
    if (!isLayout(config.layout) || !isLayout(config.defaults)
        || ids.some(id => !widgets.has(id) || !items.has(id))) return;

    let saved = clone(config.layout);
    let draft = clone(saved);
    let editing = false;
    let saving = false;
    let draggedId = null;
    let chartFrame = null;
    const charts = new Map();
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const originalSaveLabel = saveButton.innerHTML;
    const changed = () => JSON.stringify(draft) !== JSON.stringify(saved);
    const hasVisible = () => draft.some(row => row.visible);

    function announce(message, state = 'info') {
        status.textContent = message;
        status.dataset.state = state;
    }

    function chartAppearance() {
        const style = getComputedStyle(document.documentElement);
        return {
            ink: style.getPropertyValue('--rt-ink-secondary').trim() || '#475569',
            muted: style.getPropertyValue('--rt-ink-muted').trim() || '#64748b',
            border: style.getPropertyValue('--rt-border').trim() || '#cbd5e1',
            accent: style.getPropertyValue('--rt-primary').trim() || '#2563eb',
            surface: style.getPropertyValue('--rt-surface').trim() || '#ffffff',
            font: getComputedStyle(root).fontFamily,
        };
    }

    function refreshCharts() {
        if (chartFrame !== null) cancelAnimationFrame(chartFrame);
        chartFrame = requestAnimationFrame(() => {
            chartFrame = null;
            const theme = chartAppearance();
            for (const [id, chart] of charts) {
                chart.options.color = theme.ink;
                chart.options.font.family = theme.font;
                chart.options.animation = reducedMotion.matches ? false : { duration: 180 };
                chart.options.plugins.tooltip.backgroundColor = theme.surface;
                chart.options.plugins.tooltip.titleColor = theme.ink;
                chart.options.plugins.tooltip.bodyColor = theme.ink;
                chart.options.plugins.tooltip.borderColor = theme.border;
                for (const scale of Object.values(chart.options.scales)) {
                    scale.ticks.color = theme.muted;
                    scale.ticks.font = { family: theme.font, size: 11 };
                    scale.grid.color = theme.border;
                }
                chart.data.datasets[0].borderColor = theme.accent;
                chart.data.datasets[0].backgroundColor = theme.accent;
                if (!widgets.get(id).hidden) chart.resize();
                // Normal update refreshes Chart.js's shared bar/point colors too.
                // animation:false above keeps reduced-motion updates immediate.
                chart.update();
            }
        });
    }

    function preview(rows) {
        for (const row of rows) {
            const widget = widgets.get(row.id);
            widget.hidden = !row.visible;
            widget.dataset.size = row.size;
            grid.append(widget);
        }
        empty.hidden = rows.some(row => row.visible);
        refreshCharts();
    }

    function updateControls() {
        draft.forEach((row, index) => {
            const item = items.get(row.id);
            item.querySelector('[data-layout-position]').textContent = String(index + 1);
            item.querySelector('[data-layout-visible]').disabled = saving;
            item.querySelector('[data-layout-size]').disabled = saving;
            item.querySelector('[data-layout-handle]').disabled = saving;
            item.querySelector('[data-layout-move="up"]').disabled = saving || index === 0;
            item.querySelector('[data-layout-move="down"]').disabled = saving || index === draft.length - 1;
        });
        saveButton.disabled = saving || !changed() || !hasVisible();
        resetButton.disabled = saving;
        cancelButton.disabled = saving;
        closeButton.disabled = saving;
        toggle.disabled = saving;
        saveButton.innerHTML = saving ? 'Saving…' : originalSaveLabel;
        form.setAttribute('aria-busy', String(saving));
        root.classList.toggle('has-unsaved-changes', editing && changed());
        input.value = JSON.stringify(draft);
    }

    function renderEditor() {
        const focused = document.activeElement;
        for (const row of draft) {
            const item = items.get(row.id);
            item.querySelector('[data-layout-visible]').checked = row.visible;
            item.querySelector('[data-layout-size]').value = row.size;
            list.append(item);
        }
        updateControls();
        if (focused && list.contains(focused)) {
            const target = focused.disabled
                ? focused.closest('[data-layout-id]').querySelector('[data-layout-handle]')
                : focused;
            target.focus({ preventScroll: true });
        }
        preview(draft);
    }

    function markChanged(message) {
        renderEditor();
        if (!hasVisible()) {
            announce('Choose at least one widget to show before saving.', 'error');
        } else if (changed()) {
            announce(message || 'Unsaved changes. Save layout to update your account.', 'pending');
        } else {
            announce('Your layout matches the saved version.');
        }
    }

    function closeEditor() {
        if (saving) return;
        editing = false;
        draft = clone(saved);
        renderEditor();
        panel.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus({ preventScroll: true });
    }

    function openEditor() {
        editing = true;
        draft = clone(saved);
        panel.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        renderEditor();
        announce('Changes preview below. Save your layout to use it wherever you sign in.');
        panel.focus({ preventScroll: true });
        // Put the editor below the fixed header before another control takes focus.
        // A smooth scroll can compete with native keyboard/focus scrolling on phones.
        panel.scrollIntoView({ behavior: 'instant', block: 'start' });
    }

    function move(id, destination) {
        const source = draft.findIndex(row => row.id === id);
        if (source < 0 || destination < 0 || destination >= draft.length || source === destination || saving) return;
        const [row] = draft.splice(source, 1);
        draft.splice(destination, 0, row);
        markChanged(`${catalog[id].label} moved to position ${destination + 1} of ${draft.length}. Save layout to keep this order.`);
    }

    toggle.hidden = false;
    toggle.addEventListener('click', () => editing ? closeEditor() : openEditor());
    cancelButton.addEventListener('click', closeEditor);
    closeButton.addEventListener('click', closeEditor);
    panel.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !event.defaultPrevented && event.target.tagName !== 'SELECT') {
            event.preventDefault();
            closeEditor();
        }
    });
    resetButton.addEventListener('click', () => {
        draft = clone(config.defaults);
        markChanged('Default layout preview. Save layout to apply it to your account.');
    });
    list.addEventListener('change', event => {
        if (saving) return;
        const item = event.target.closest('[data-layout-id]');
        if (!item) return;
        const row = draft.find(entry => entry.id === item.dataset.layoutId);
        if (event.target.matches('[data-layout-visible]')) row.visible = event.target.checked;
        if (event.target.matches('[data-layout-size]') && catalog[row.id].sizes.includes(event.target.value)) {
            row.size = event.target.value;
        }
        markChanged();
    });
    list.addEventListener('click', event => {
        const button = event.target.closest('[data-layout-move]');
        if (!button || button.disabled) return;
        const id = button.closest('[data-layout-id]').dataset.layoutId;
        const index = draft.findIndex(row => row.id === id);
        move(id, index + (button.dataset.layoutMove === 'up' ? -1 : 1));
    });
    list.addEventListener('keydown', event => {
        if (!event.target.matches('[data-layout-handle]') || saving) return;
        const id = event.target.closest('[data-layout-id]').dataset.layoutId;
        const index = draft.findIndex(row => row.id === id);
        const destinations = { ArrowUp: index - 1, ArrowDown: index + 1, Home: 0, End: draft.length - 1 };
        if (!Object.hasOwn(destinations, event.key)) return;
        event.preventDefault();
        move(id, destinations[event.key]);
    });

    // Only the handle starts a native drag; selects and checkboxes remain usable.
    for (const [id, item] of items) {
        item.draggable = false;
        const handle = item.querySelector('[data-layout-handle]');
        handle.draggable = true;
        handle.setAttribute('aria-label', `Reorder ${catalog[id].label}. Drag or use Up, Down, Home, and End keys.`);
        handle.title = 'Drag to reorder, or use the Up, Down, Home, and End keys';
    }
    function clearDrag() {
        draggedId = null;
        list.querySelectorAll('.is-dragging, .is-drop-target').forEach(item => {
            item.classList.remove('is-dragging', 'is-drop-target');
        });
    }
    list.addEventListener('dragstart', event => {
        const handle = event.target.closest('[data-layout-handle]');
        if (!handle || saving) { event.preventDefault(); return; }
        const item = handle.closest('[data-layout-id]');
        draggedId = item.dataset.layoutId;
        item.classList.add('is-dragging');
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', draggedId);
    });
    list.addEventListener('dragover', event => {
        const target = event.target.closest('[data-layout-id]');
        if (!draggedId || !target || target.dataset.layoutId === draggedId) return;
        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';
        list.querySelectorAll('.is-drop-target').forEach(item => item.classList.remove('is-drop-target'));
        target.classList.add('is-drop-target');
    });
    list.addEventListener('drop', event => {
        const target = event.target.closest('[data-layout-id]');
        if (!draggedId || !target || saving) return;
        event.preventDefault();
        const id = draggedId;
        const source = draft.findIndex(row => row.id === id);
        const targetIndex = draft.findIndex(row => row.id === target.dataset.layoutId);
        const box = target.getBoundingClientRect();
        const after = event.clientY >= box.top + box.height / 2;
        let destination = targetIndex + (after ? 1 : 0);
        if (source < destination) destination -= 1;
        clearDrag();
        move(id, Math.min(draft.length - 1, destination));
        items.get(id).querySelector('[data-layout-handle]').focus({ preventScroll: true });
    });
    list.addEventListener('dragend', clearDrag);

    async function saveLayout(rows) {
        if (window.RTSettings) {
            await window.RTSettings.save({ dashboard_layout: JSON.stringify(rows) });
            return window.RTSettings.get();
        }
        const body = new URLSearchParams({ _csrf: config.csrf, dashboard_layout: JSON.stringify(rows) });
        const response = await fetch(config.endpoint, {
            method: 'POST', headers: { Accept: 'application/json' }, body,
            signal: AbortSignal.timeout(15000),
        });
        const result = await response.json();
        if (!response.ok || !result.ok) {
            throw new Error(result.message || result.error || 'Your layout could not be saved. Please try again.');
        }
        return result.preferences;
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (saving || !changed()) return;
        if (!hasVisible()) { announce('Choose at least one widget to show before saving.', 'error'); return; }
        saving = true;
        updateControls();
        announce('Saving your dashboard layout…', 'pending');
        try {
            const preferences = await saveLayout(clone(draft));
            if (!isLayout(preferences?.dashboard_layout) || !preferences.dashboard_layout.some(row => row.visible)) {
                throw new Error('The server did not confirm the layout. Your changes are still here; try saving again.');
            }
            saved = clone(preferences.dashboard_layout);
            draft = clone(saved);
            renderEditor();
            announce('Layout saved. It will load wherever you sign in to this account.', 'success');
        } catch (error) {
            const message = error.name === 'TimeoutError' || error.name === 'AbortError'
                ? 'The save timed out. Your changes are still here; try again.'
                : error instanceof TypeError
                    ? 'Could not reach the server. Your changes are still here; check your connection and try again.'
                    : error.message || 'Your layout could not be saved. Your changes are still here; try again.';
            announce(message, 'error');
        } finally {
            saving = false;
            updateControls();
        }
    });

    window.addEventListener('beforeunload', event => {
        if (saving || (editing && changed())) { event.preventDefault(); event.returnValue = ''; }
    });
    window.addEventListener('rt:settings-changed', event => {
        const incoming = event.detail?.preferences?.dashboard_layout;
        if (!saving && isLayout(incoming)) {
            const keepDraft = editing && changed();
            saved = clone(incoming);
            if (!keepDraft) { draft = clone(saved); renderEditor(); }
            else updateControls();
        }
        refreshCharts();
    });

    const peso = value => new Intl.NumberFormat('en-PH', {
        style: 'currency', currency: 'PHP', maximumFractionDigits: 2,
    }).format(Number(value) || 0);
    function createChart(id, canvasId, rows, revenue = false) {
        const canvas = document.getElementById(canvasId);
        const wrapper = root.querySelector(`[data-chart-wrapper="${id}"]`);
        const details = root.querySelector(`[data-chart-details="${id}"]`);
        if (!window.Chart || !canvas || !wrapper || !details || !Array.isArray(rows) || !rows.length) return;
        const theme = chartAppearance();
        wrapper.hidden = false;
        if (!revenue) wrapper.style.height = `${Math.max(240, rows.length * 34 + 48)}px`;
        try {
            const chart = new window.Chart(canvas, {
                type: revenue ? 'line' : 'bar',
                data: {
                    labels: rows.map(row => revenue ? row.pay_date : row.label),
                    datasets: [{
                        label: revenue ? 'Collected payments' : 'Tickets',
                        data: rows.map(row => Number(revenue ? row.daily_total : row.cnt)),
                        borderColor: theme.accent, backgroundColor: theme.accent,
                        borderWidth: revenue ? 2 : 0, borderRadius: revenue ? 0 : 4,
                        pointRadius: revenue && rows.length <= 40 ? 3 : 0,
                        pointHitRadius: 10, tension: 0.2, maxBarThickness: 24,
                    }],
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    indexAxis: revenue ? 'x' : 'y',
                    animation: reducedMotion.matches ? false : { duration: 180 },
                    color: theme.ink, font: { family: theme.font },
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: theme.surface, titleColor: theme.ink, bodyColor: theme.ink,
                            borderColor: theme.border, borderWidth: 1, padding: 12, displayColors: false,
                            callbacks: { label: context => revenue
                                ? peso(context.parsed.y)
                                : `${Number(context.parsed.x).toLocaleString('en-PH')} tickets` },
                        },
                    },
                    scales: {
                        x: {
                            beginAtZero: true, border: { display: false },
                            grid: { color: theme.border, display: !revenue },
                            ticks: { color: theme.muted, maxTicksLimit: revenue ? 6 : 8,
                                precision: 0, font: { family: theme.font, size: 11 },
                                maxRotation: 0 },
                        },
                        y: {
                            beginAtZero: true, border: { display: false },
                            grid: { color: theme.border, display: revenue },
                            ticks: { color: theme.muted, autoSkip: false,
                                font: { family: theme.font, size: 11 },
                                callback: revenue
                                    ? value => new Intl.NumberFormat('en-PH', {
                                        style: 'currency', currency: 'PHP', notation: 'compact', maximumFractionDigits: 1,
                                    }).format(value)
                                    : function(value) {
                                        const label = String(this.getLabelForValue(value));
                                        return label.length > 24 ? `${label.slice(0, 22)}…` : label;
                                    } },
                        },
                    },
                },
            });
            charts.set(id, chart);
            details.open = false;
        } catch {
            window.Chart.getChart(canvas)?.destroy();
            wrapper.hidden = true;
            details.open = true;
        }
    }
    createChart('revenue', 'revenueChart', config.charts.revenue, true);
    createChart('branch', 'branchChart', config.charts.branch);
    createChart('technician', 'techChart', config.charts.technician);
    updateControls();
    refreshCharts();

    new MutationObserver(refreshCharts).observe(document.documentElement, {
        attributes: true, attributeFilter: ['data-theme', 'data-typography', 'data-density', 'data-sidebar', 'style'],
    });
    reducedMotion.addEventListener('change', refreshCharts);
    const printState = new Map();
    window.addEventListener('beforeprint', () => {
        root.querySelectorAll('[data-chart-details]').forEach(details => {
            printState.set(details, details.open);
            details.open = true;
        });
    });
    window.addEventListener('afterprint', () => {
        for (const [details, open] of printState) details.open = open;
        printState.clear();
        refreshCharts();
    });
})();
