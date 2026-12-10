/**
 * RepairTrack Interactive Dashboard Engine
 * Reusable Components: StatusDot, Avatar, EmptyState, TicketCard,
 * StageColumn, FilterBar, TicketDrawer, CommandPalette.
 */
(function () {
    const root = document.getElementById('rtBoardApp');
    if (!root) return;

    const BOOT = window.__RT_BOARD_BOOT__;
    const CSRF = root.dataset.csrf;
    const API_BASE = root.dataset.apiBase; // e.g. /RepairTrack/public/api/board
    const STORAGE_KEY = 'rt_board_prefs_v2_' + BOOT.role;

    const STATUS_COLORS = {
        'Received': 'var(--st-received)',
        'Diagnosing': 'var(--st-diagnosing)',
        'Awaiting Admin Validation': 'var(--st-admin)',
        'Awaiting Customer Approval': 'var(--st-customer)',
        'In Repair': 'var(--st-repair)',
        'Waiting for Parts': 'var(--st-parts)',
        'Repaired - For Validation': 'var(--st-validate)',
        'Unrepairable - Ready for Return': 'var(--st-unrepairable)',
        'Denied - Ready for Return': 'var(--st-denied)',
        'Quote Expired': 'var(--st-expired)',
        'Ready for Pickup': 'var(--st-pickup)',
        'Out for Delivery': 'var(--st-delivery)',
        'Released': 'var(--st-released)',
    };

    const STAGE_SHORT = {
        'Received': 'Received',
        'Diagnosing': 'Diagnosing',
        'Awaiting Admin Validation': 'Admin Review',
        'Awaiting Customer Approval': 'Customer Approval',
        'In Repair': 'In Repair',
        'Waiting for Parts': 'Waiting Parts',
        'Repaired - For Validation': 'Final Check',
        'Unrepairable - Ready for Return': 'Unrepairable',
        'Denied - Ready for Return': 'Denied',
        'Quote Expired': 'Expired',
        'Ready for Pickup': 'Ready Pickup',
        'Out for Delivery': 'Out for Delivery',
    };

    const EMPTY_COPY = {
        'Received': 'No newly received devices waiting.',
        'Diagnosing': 'No devices currently in diagnosis.',
        'Awaiting Admin Validation': 'Nothing waiting for validation.',
        'Awaiting Customer Approval': 'No quotes awaiting customer reply.',
        'In Repair': 'No active repairs on the bench.',
        'Waiting for Parts': 'No tickets blocked on parts.',
        'Repaired - For Validation': 'Nothing awaiting final receipt check.',
        'Ready for Pickup': 'No devices waiting for pickup.',
        'Out for Delivery': 'No shipments currently in transit.',
    };

    const STARTED_STAGES = new Set(['In Repair', 'Repaired - For Validation']);

    // Load persisted user preferences (synced with User Menu -> Settings)
    function loadPrefs() {
        const global = window.RTSettings ? window.RTSettings.get() : {};
        const defaults = {
            view: global.view || 'kanban',
            mine: global.mine !== undefined ? Boolean(global.mine) : (BOOT.role === 'technician'),
            needsAction: false,
            overdue: false,
            deviceType: '',
            sort: global.sort || 'urgency',
            kanbanMode: 'multi',
            tablePage: 1,
            pageSize: global.pageSize || 8,
        };
        try {
            const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
            return { ...defaults, ...saved, view: global.view || saved.view || defaults.view, sort: global.sort || saved.sort || defaults.sort, pageSize: global.pageSize || saved.pageSize || defaults.pageSize, tablePage: 1 };
        } catch {
            return defaults;
        }
    }

    const state = {
        ...loadPrefs(),
        payload: BOOT,
        focusedStage: null,
        stageIndex: null,
        windowStart: 0,
        draggingId: null,
        justUpdatedId: null,
        lastSyncAt: Date.now(),
        drawerTicketId: null,
        completedOpen: false,
    };

    function savePrefs() {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify({
                view: state.view,
                mine: state.mine,
                needsAction: state.needsAction,
                overdue: state.overdue,
                deviceType: state.deviceType,
                sort: state.sort,
                kanbanMode: state.kanbanMode,
                pageSize: state.pageSize,
            }));
        } catch {}
    }

    function getActiveStages() {
        return state.payload.stages.filter(s => s !== 'Released');
    }

    function getColsPerView() {
        if (state.kanbanMode === 'single' || window.innerWidth < 768) return 1;
        if (window.innerWidth < 1100) return 2;
        return 3;
    }

    function syncWindowToStage(totalStages, cols) {
        if (cols <= 1) {
            state.windowStart = state.stageIndex;
            return;
        }
        const maxStart = Math.max(0, totalStages - cols);
        if (state.stageIndex < state.windowStart) {
            state.windowStart = state.stageIndex;
        } else if (state.stageIndex >= state.windowStart + cols) {
            state.windowStart = state.stageIndex - cols + 1;
        }
        state.windowStart = Math.max(0, Math.min(state.windowStart, maxStart));
    }

    function selectStageByIndex(idx, forceSingle = false) {
        const stages = getActiveStages();
        if (!stages.length) return;
        state.stageIndex = Math.max(0, Math.min(idx, stages.length - 1));
        if (forceSingle) {
            state.kanbanMode = 'single';
            savePrefs();
        }
        syncWindowToStage(stages.length, getColsPerView());
        renderMain();
    }

    function stepStage(delta) {
        const stages = getActiveStages();
        if (!stages.length) return;
        const cols = getColsPerView();
        if (cols === 1) {
            const next = Math.max(0, Math.min((state.stageIndex ?? 0) + delta, stages.length - 1));
            if (next !== state.stageIndex) {
                state.stageIndex = next;
                state.windowStart = next;
                renderMain();
            }
            return;
        }
        // In multi-column mode, step smoothly by 1 category while keeping active highlight in sync
        const nextIdx = Math.max(0, Math.min((state.stageIndex ?? 0) + delta, stages.length - 1));
        if (nextIdx !== state.stageIndex) {
            state.stageIndex = nextIdx;
            syncWindowToStage(stages.length, cols);
            renderMain();
        }
    }

    // ---- Utilities ----
    function esc(str) {
        const d = document.createElement('div');
        d.textContent = str == null ? '' : String(str);
        return d.innerHTML;
    }

    function formatRelative(dateStr) {
        if (!dateStr) return '—';
        const dt = new Date(dateStr.replace(' ', 'T'));
        if (isNaN(dt.getTime())) return dateStr;
        const diffSec = Math.max(0, Math.floor((Date.now() - dt.getTime()) / 1000));
        if (diffSec < 60) return 'just now';
        const mins = Math.floor(diffSec / 60);
        if (mins < 60) return mins + 'm ago';
        const hrs = Math.floor(mins / 60);
        if (hrs < 24) return hrs + 'h ago';
        const days = Math.floor(hrs / 24);
        if (days < 30) return days + 'd ago';
        return dt.toLocaleDateString('en-PH', { month: 'short', day: 'numeric' });
    }

    function formatFullDate(dateStr) {
        if (!dateStr) return '—';
        const dt = new Date(dateStr.replace(' ', 'T'));
        if (isNaN(dt.getTime())) return dateStr;
        return dt.toLocaleString('en-PH', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' });
    }

    function formatPeso(v) {
        return '₱' + Number(v || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function animateCount(el, target) {
        if (!el) return;
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduce) { el.textContent = target; return; }
        const start = parseInt(el.textContent || '0', 10) || 0;
        if (start === target) { el.textContent = target; return; }
        const t0 = performance.now();
        const dur = 220;
        function step(now) {
            const p = Math.min(1, (now - t0) / dur);
            el.textContent = Math.round(start + (target - start) * p);
            if (p < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    }

    // ---- Reusable Components ----
    function StatusDot(status) {
        const color = STATUS_COLORS[status] || '#64748b';
        return `<span class="bd-status-dot"><span class="bd-dot" style="background:${color}"></span><span>${esc(status)}</span></span>`;
    }

    function Avatar(initials, fullName, hide) {
        if (hide) return '';
        return `<span class="bd-avatar" title="${esc(fullName)}" aria-label="Assigned to ${esc(fullName)}">${esc(initials)}</span>`;
    }

    function EmptyState(stage) {
        const msg = EMPTY_COPY[stage] || 'No tickets in this stage.';
        return `<div class="bd-empty">${esc(msg)}</div>`;
    }

    function TicketCard(t) {
        const showBranch = state.payload.can_view_multi_branch;
        const hideAvatar = state.mine && state.payload.role === 'technician';
        const urgencyClass = t.is_overdue ? 'is-overdue' : (t.needs_action ? 'is-needs-action' : '');
        const pulseClass = state.justUpdatedId === t.id ? 'is-just-updated' : '';

        let urgencyBadge = '';
        if (t.is_overdue) {
            urgencyBadge = `<span class="bd-urgency-tag bd-urgency-overdue" title="Stuck in stage for ${t.age_hours}h">Overdue</span>`;
        } else if (t.needs_action) {
            urgencyBadge = `<span class="bd-urgency-tag bd-urgency-action">Action</span>`;
        } else if (showBranch) {
            urgencyBadge = `<span class="bd-code">${esc(t.branch_code)}</span>`;
        }

        const timeText = (STARTED_STAGES.has(t.status) && t.repair_started_at)
            ? `Started ${formatRelative(t.repair_started_at)}`
            : formatRelative(t.updated_at);
        const timeTooltip = (STARTED_STAGES.has(t.status) && t.repair_started_at)
            ? `Repair started: ${formatFullDate(t.repair_started_at)} · Updated: ${formatFullDate(t.updated_at)}`
            : `Updated: ${formatFullDate(t.updated_at)}`;

        const nextStatus = t.allowed_next_statuses && t.allowed_next_statuses.length > 0 ? t.allowed_next_statuses[0] : null;
        const draggableAttr = nextStatus ? 'draggable="true"' : 'draggable="false"';

        return `
            <article class="bd-card ${urgencyClass} ${pulseClass}"
                     tabindex="0"
                     role="button"
                     aria-label="Ticket ${esc(t.ticket_code)}, ${esc(t.customer_name)}, ${esc(t.device_label)}, ${esc(t.status)}"
                     data-ticket-id="${t.id}"
                     ${draggableAttr}>
                <div class="bd-card-actions" aria-label="Quick actions">
                    ${nextStatus ? `<button type="button" class="bd-icon-btn" data-quick-advance="${t.id}" data-target-status="${esc(nextStatus)}" title="Move to ${esc(nextStatus)}" aria-label="Move ticket ${esc(t.ticket_code)} to ${esc(nextStatus)}"><i class="bi bi-arrow-right-circle"></i></button>` : ''}
                    <button type="button" class="bd-icon-btn" data-quick-note="${t.id}" title="Add progress note" aria-label="Add note to ${esc(t.ticket_code)}"><i class="bi bi-chat-left-text"></i></button>
                    <a href="${esc(t.open_url)}" class="bd-icon-btn" title="Open full workspace" aria-label="Open full workspace for ${esc(t.ticket_code)}" onclick="event.stopPropagation()"><i class="bi bi-box-arrow-up-right"></i></a>
                </div>
                <div class="bd-card-top">
                    <span class="bd-code">${esc(t.ticket_code)}</span>
                    ${urgencyBadge}
                </div>
                <div class="bd-card-primary">${esc(t.customer_name)}</div>
                <div class="bd-card-device">${esc(t.device_label)}</div>
                <div class="bd-card-footer">
                    <span title="${esc(timeTooltip)}">${esc(timeText)}</span>
                    ${Avatar(t.technician_initials, t.technician_name, hideAvatar)}
                </div>
            </article>
        `;
    }

    // ---- Filtering & Sorting ----
    function getFilteredTickets(includeTerminal = false) {
        let list = state.payload.tickets.filter(t => includeTerminal ? t.status === 'Released' : t.status !== 'Released');

        if (!includeTerminal) {
            if (state.mine) list = list.filter(t => t.is_mine);
            if (state.needsAction) list = list.filter(t => t.needs_action);
            if (state.overdue) list = list.filter(t => t.is_overdue);
            if (state.deviceType) list = list.filter(t => t.device_type === state.deviceType);
            if (state.focusedStage) list = list.filter(t => t.status === state.focusedStage);
        }

        // Sort: urgency (overdue -> needs_action -> oldest) OR manual override
        list.sort((a, b) => {
            if (state.sort === 'newest') return a.age_hours - b.age_hours;
            if (state.sort === 'oldest') return b.age_hours - a.age_hours;
            const score = x => (x.is_overdue ? 200 : 0) + (x.needs_action ? 100 : 0);
            const diff = score(b) - score(a);
            return diff !== 0 ? diff : (b.age_hours - a.age_hours);
        });

        return list;
    }

    // ---- Render Header Summary & FilterBar ----
    function renderSummary() {
        const activeTickets = state.payload.tickets.filter(t => t.status !== 'Released');
        const completedCount = state.payload.tickets.filter(t => t.status === 'Released').length;
        const needActionCount = activeTickets.filter(t => t.needs_action).length;
        const overdueCount = activeTickets.filter(t => t.is_overdue).length;

        animateCount(document.getElementById('bdNeedActionNum'), needActionCount);
        const overdueEl = document.getElementById('bdOverdueMeta');
        if (overdueEl) {
            overdueEl.innerHTML = overdueCount > 0
                ? `· <span style="color:var(--bd-danger);font-weight:600;">${overdueCount} overdue</span>`
                : '';
        }

        const compBtn = document.getElementById('bdCompletedCount');
        if (compBtn) compBtn.textContent = completedCount;

        // Focus stage banner
        const focusEl = document.getElementById('bdFocusedStageSlot');
        if (focusEl) {
            focusEl.innerHTML = state.focusedStage
                ? `<span class="bd-focused-banner">Stage: ${esc(state.focusedStage)} <button type="button" class="bd-icon-btn" id="bdClearStage" aria-label="Clear stage filter" style="width:18px;height:18px;"><i class="bi bi-x"></i></button></span>`
                : '';
            const clr = document.getElementById('bdClearStage');
            if (clr) clr.addEventListener('click', () => { state.focusedStage = null; render(); });
        }

        // Sync chip active states
        document.querySelectorAll('[data-chip]').forEach(btn => {
            const k = btn.dataset.chip;
            btn.classList.toggle('active', Boolean(state[k]));
            btn.setAttribute('aria-pressed', Boolean(state[k]) ? 'true' : 'false');
        });
        document.querySelectorAll('[data-view-mode]').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.viewMode === state.view);
        });
    }

    // ---- Render Kanban / Table / List ----
    function renderMain() {
        const host = document.getElementById('bdMainView');
        const stageNavEl = document.getElementById('bdStageNav');
        const activeStages = getActiveStages();

        if (state.view === 'kanban') {
            // Compute per-stage buckets across all active filtered tickets (ignoring focusedStage so counts stay accurate)
            const prevFocus = state.focusedStage;
            state.focusedStage = null;
            const filtered = getFilteredTickets(false);
            state.focusedStage = prevFocus;

            const byStage = {};
            activeStages.forEach(s => { byStage[s] = []; });
            filtered.forEach(t => { if (byStage[t.status]) byStage[t.status].push(t); });

            // Initialize active stage to first non-empty stage on first load
            if (state.stageIndex === null || state.stageIndex >= activeStages.length) {
                const firstPopulated = activeStages.findIndex(s => byStage[s].length > 0);
                state.stageIndex = firstPopulated >= 0 ? firstPopulated : 0;
            }
            if (state.focusedStage) {
                const fIdx = activeStages.indexOf(state.focusedStage);
                if (fIdx >= 0) {
                    state.stageIndex = fIdx;
                    state.kanbanMode = 'single';
                }
                state.focusedStage = null;
            }

            const cols = getColsPerView();
            syncWindowToStage(activeStages.length, cols);

            const winStart = state.windowStart;
            const winEnd = Math.min(activeStages.length, winStart + cols);
            const visibleStages = activeStages.slice(winStart, winEnd);
            const activeStageName = activeStages[state.stageIndex] || activeStages[0];
            const atStart = state.stageIndex <= 0;
            const atEnd = state.stageIndex >= activeStages.length - 1;

            const posLabel = cols === 1
                ? `${state.stageIndex + 1} / ${activeStages.length} · ${esc(activeStageName)}`
                : `Stages ${winStart + 1}–${winEnd} of ${activeStages.length}`;

            // Render Clickable & Arrow-Assisted Category Navigator
            if (stageNavEl) {
                stageNavEl.innerHTML = `
                    <div class="bd-stage-nav-top">
                        <div class="bd-stage-arrows">
                            <button type="button" class="bd-stage-arrow" id="bdStagePrev" ${atStart ? 'disabled' : ''} title="Previous category (←)" aria-label="Previous category">
                                <i class="bi bi-chevron-left"></i>
                            </button>
                            <span class="bd-stage-position">
                                ${posLabel}
                                <span class="bd-stage-position-hint" title="Use Left/Right arrow keys to switch categories">← →</span>
                            </span>
                            <button type="button" class="bd-stage-arrow" id="bdStageNext" ${atEnd ? 'disabled' : ''} title="Next category (→)" aria-label="Next category">
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </div>

                        <div class="bd-segment d-none d-md-inline-flex" role="group" aria-label="Kanban layout density">
                            <button type="button" class="bd-segment-btn ${state.kanbanMode === 'multi' ? 'active' : ''}" data-kanban-mode="multi" title="View multiple categories side by side">
                                <i class="bi bi-layout-three-columns"></i> Columns
                            </button>
                            <button type="button" class="bd-segment-btn ${state.kanbanMode === 'single' ? 'active' : ''}" data-kanban-mode="single" title="Focus on one category at a time">
                                <i class="bi bi-square"></i> Focus
                            </button>
                        </div>
                    </div>

                    <div class="bd-stage-rail" role="tablist" aria-label="Click a category to jump to it">
                        ${activeStages.map((st, idx) => {
                            const count = byStage[st].length;
                            const isActive = idx === state.stageIndex;
                            const isInWindow = cols > 1 && idx >= winStart && idx < winEnd;
                            const classes = [
                                'bd-stage-tab',
                                count === 0 ? 'is-empty' : 'has-items',
                                isInWindow && !isActive ? 'is-in-window' : '',
                                isActive ? 'is-active' : '',
                            ].filter(Boolean).join(' ');
                            return `
                                <button type="button"
                                        role="tab"
                                        aria-selected="${isActive ? 'true' : 'false'}"
                                        class="${classes}"
                                        data-stage-tab="${idx}"
                                        data-stage-col="${esc(st)}"
                                        title="${esc(st)} (${count} ticket${count === 1 ? '' : 's'})">
                                    <span class="bd-dot" style="background:${STATUS_COLORS[st] || '#64748b'}"></span>
                                    <span>${esc(STAGE_SHORT[st] || st)}</span>
                                    <span class="bd-stage-tab-count">${count}</span>
                                </button>
                            `;
                        }).join('')}
                    </div>
                `;
            }

            // Render Zero-Horizontal-Scroll Grid Pipeline
            const isSingleFocus = cols === 1;
            host.innerHTML = `
                <div class="bd-pipeline-wrap">
                    <div class="bd-pipeline" style="--bd-grid-cols:${cols};">
                        ${visibleStages.map(stage => {
                            const items = byStage[stage];
                            const isEmpty = items.length === 0;
                            const isActive = stage === activeStageName;
                            const accentColor = STATUS_COLORS[stage] || 'var(--bd-accent)';
                            return `
                                <section class="bd-column ${isActive ? 'is-active-stage' : ''} ${isSingleFocus ? 'is-focused' : ''}"
                                         style="border-top-color:${isActive ? accentColor : 'transparent'};"
                                         data-stage-col="${esc(stage)}"
                                         aria-label="${esc(stage)} category">
                                    <button type="button"
                                            class="bd-col-header"
                                            data-focus-stage="${esc(stage)}"
                                            title="${isSingleFocus ? 'Return to multi-column view' : 'Focus this category'}">
                                        ${StatusDot(stage)}
                                        <span class="bd-col-header-meta">
                                            <span class="bd-col-count">${items.length}</span>
                                            <i class="bi ${isSingleFocus ? 'bi-arrows-angle-contract' : 'bi-arrows-angle-expand'} d-none d-md-inline" style="font-size:0.72rem;color:var(--bd-ink-muted);"></i>
                                        </span>
                                    </button>
                                    <div class="bd-col-body ${isSingleFocus && !isEmpty ? 'is-focus-grid' : ''}">
                                        ${isEmpty ? EmptyState(stage) : items.map(TicketCard).join('')}
                                    </div>
                                </section>
                            `;
                        }).join('')}
                    </div>
                </div>
            `;

            bindKanbanEvents(host, stageNavEl);
        } else {
            // Table or Compact List View (Zero horizontal scrollbar + Pagination)
            if (stageNavEl) stageNavEl.innerHTML = '';
            const filtered = getFilteredTickets(false);
            const isCompact = state.view === 'list';
            const total = filtered.length;
            const totalPages = Math.max(1, Math.ceil(total / state.pageSize));
            if (state.tablePage > totalPages) state.tablePage = totalPages;
            const start = (state.tablePage - 1) * state.pageSize;
            const slice = filtered.slice(start, start + state.pageSize);
            const hideAvatar = state.mine && state.payload.role === 'technician';

            host.innerHTML = `
                <div class="bd-table-card">
                    <table class="bd-table ${isCompact ? 'is-compact' : ''}">
                        <thead>
                            <tr>
                                <th style="width:10%;">Code</th>
                                <th style="width:24%;">Customer & Device</th>
                                <th style="width:24%;">Stage</th>
                                ${!hideAvatar ? '<th style="width:14%;" class="d-none d-lg-table-cell">Owner</th>' : ''}
                                <th style="width:14%;text-align:right;" class="d-none d-md-table-cell">Activity</th>
                                <th style="width:14%;text-align:right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${slice.length === 0 ? `<tr><td colspan="6">${EmptyState('')}</td></tr>` : slice.map(t => {
                                const timeText = (STARTED_STAGES.has(t.status) && t.repair_started_at)
                                    ? `Started ${formatRelative(t.repair_started_at)}`
                                    : formatRelative(t.updated_at);
                                return `
                                    <tr data-ticket-id="${t.id}" tabindex="0">
                                        <td><span class="bd-code">${esc(t.ticket_code)}</span></td>
                                        <td>
                                            <div class="fw-semibold text-truncate">${esc(t.customer_name)}</div>
                                            <div class="small text-truncate" style="color:var(--bd-ink-muted);">${esc(t.device_label)}</div>
                                        </td>
                                        <td>
                                            ${StatusDot(t.status)}
                                            ${t.is_overdue ? '<span class="bd-urgency-tag bd-urgency-overdue ms-1">Overdue</span>' : (t.needs_action ? '<span class="bd-urgency-tag bd-urgency-action ms-1">Action</span>' : '')}
                                        </td>
                                        ${!hideAvatar ? `<td class="d-none d-lg-table-cell">${Avatar(t.technician_initials, t.technician_name, false)} <span class="small ms-1" style="color:var(--bd-ink-secondary);">${esc(t.technician_name)}</span></td>` : ''}
                                        <td style="text-align:right;color:var(--bd-ink-muted);" class="small d-none d-md-table-cell" title="${esc(formatFullDate(t.updated_at))}">${esc(timeText)}</td>
                                        <td style="text-align:right;">
                                            <button type="button" class="bd-chip" style="padding:3px 10px;font-size:0.76rem;" data-open-drawer="${t.id}">Inspect</button>
                                        </td>
                                    </tr>
                                `;
                            }).join('')}
                        </tbody>
                    </table>
                    ${total > 0 ? renderTablePagination(total, start, slice.length, totalPages) : ''}
                </div>
            `;

            host.querySelectorAll('tbody tr[data-ticket-id]').forEach(tr => {
                tr.addEventListener('click', () => openDrawer(parseInt(tr.dataset.ticketId, 10)));
                tr.addEventListener('keydown', e => {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openDrawer(parseInt(tr.dataset.ticketId, 10)); }
                });
            });
            host.querySelectorAll('[data-bd-page]').forEach(btn => {
                btn.addEventListener('click', () => {
                    state.tablePage = parseInt(btn.dataset.bdPage, 10);
                    renderMain();
                });
            });
        }
    }

    function renderTablePagination(total, start, sliceLen, totalPages) {
        let btns = `<button type="button" class="rt-page-btn" data-bd-page="${state.tablePage - 1}" ${state.tablePage <= 1 ? 'disabled' : ''}>Prev</button>`;
        for (let p = 1; p <= totalPages; p++) {
            btns += `<button type="button" class="rt-page-btn ${p === state.tablePage ? 'active' : ''}" data-bd-page="${p}">${p}</button>`;
        }
        btns += `<button type="button" class="rt-page-btn" data-bd-page="${state.tablePage + 1}" ${state.tablePage >= totalPages ? 'disabled' : ''}>Next</button>`;
        return `
            <div class="rt-pagination-bar" style="background:var(--bd-surface);border-color:var(--bd-border);color:var(--bd-ink-muted);">
                <span>Showing <strong>${start + 1}–${start + sliceLen}</strong> of <strong>${total}</strong></span>
                <div class="rt-page-controls">${btns}</div>
            </div>
        `;
    }

    // ---- Kanban Interactions (Click, Arrow Nav, Keyboard, Drag & Drop) ----
    function bindKanbanEvents(host, stageNavEl) {
        // Stage Navigator: Prev / Next arrows, Layout toggle, Clickable categories
        if (stageNavEl) {
            stageNavEl.querySelector('#bdStagePrev')?.addEventListener('click', () => stepStage(-1));
            stageNavEl.querySelector('#bdStageNext')?.addEventListener('click', () => stepStage(1));

            stageNavEl.querySelectorAll('[data-kanban-mode]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const mode = btn.dataset.kanbanMode;
                    if (state.kanbanMode !== mode) {
                        state.kanbanMode = mode;
                        savePrefs();
                        renderMain();
                    }
                });
            });

            stageNavEl.querySelectorAll('[data-stage-tab]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const idx = parseInt(btn.dataset.stageTab, 10);
                    selectStageByIndex(idx, false);
                });
            });
        }

        // Column header click -> toggle Single Focus / Multi-column on that category
        host.querySelectorAll('[data-focus-stage]').forEach(btn => {
            btn.addEventListener('click', () => {
                const st = btn.dataset.focusStage;
                const idx = getActiveStages().indexOf(st);
                if (idx >= 0) state.stageIndex = idx;
                if (window.innerWidth >= 768) {
                    state.kanbanMode = state.kanbanMode === 'single' ? 'multi' : 'single';
                    savePrefs();
                }
                renderMain();
            });
        });

        const dropTargets = [
            ...host.querySelectorAll('.bd-column'),
            ...(stageNavEl ? stageNavEl.querySelectorAll('.bd-stage-tab') : []),
        ];

        // Card click, keyboard open, quick actions, drag start
        host.querySelectorAll('.bd-card').forEach(card => {
            const id = parseInt(card.dataset.ticketId, 10);
            card.addEventListener('click', () => openDrawer(id));
            card.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openDrawer(id); }
            });

            card.addEventListener('dragstart', e => {
                const t = state.payload.tickets.find(x => x.id === id);
                if (!t || !t.allowed_next_statuses.length) { e.preventDefault(); return; }
                state.draggingId = id;
                card.classList.add('is-dragging');
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', String(id));
                // Highlight valid target columns AND category tabs in the Stage Navigator
                dropTargets.forEach(el => {
                    if (t.allowed_next_statuses.includes(el.dataset.stageCol)) {
                        el.classList.add('drop-valid');
                    }
                });
            });

            card.addEventListener('dragend', () => {
                state.draggingId = null;
                card.classList.remove('is-dragging');
                dropTargets.forEach(el => el.classList.remove('drop-valid', 'drop-over'));
            });
        });

        // Quick advance button on hover
        host.querySelectorAll('[data-quick-advance]').forEach(btn => {
            btn.addEventListener('click', e => {
                e.stopPropagation();
                transitionTicket(parseInt(btn.dataset.quickAdvance, 10), btn.dataset.targetStatus);
            });
        });

        // Quick note button on hover -> opens drawer & focuses note box
        host.querySelectorAll('[data-quick-note]').forEach(btn => {
            btn.addEventListener('click', e => {
                e.stopPropagation();
                openDrawer(parseInt(btn.dataset.quickNote, 10), true);
            });
        });

        // Drop targets (both visible Kanban columns and Stage Navigator category tabs)
        dropTargets.forEach(el => {
            el.addEventListener('dragover', e => {
                if (!state.draggingId) return;
                const t = state.payload.tickets.find(x => x.id === state.draggingId);
                if (t && t.allowed_next_statuses.includes(el.dataset.stageCol)) {
                    e.preventDefault();
                    el.classList.add('drop-over');
                }
            });
            el.addEventListener('dragleave', () => el.classList.remove('drop-over'));
            el.addEventListener('drop', e => {
                e.preventDefault();
                el.classList.remove('drop-over', 'drop-valid');
                const id = parseInt(e.dataTransfer.getData('text/plain') || state.draggingId, 10);
                if (id) transitionTicket(id, el.dataset.stageCol);
            });
        });
    }

    // ---- Optimistic Status Transition + Confirm Toast with Undo ----
    async function transitionTicket(ticketId, targetStatus, isUndo = false) {
        const ticket = state.payload.tickets.find(t => t.id === ticketId);
        if (!ticket || ticket.status === targetStatus) return;

        const prevStatus = ticket.status;
        // Optimistic update
        ticket.status = targetStatus;
        ticket.updated_at = new Date().toISOString();
        state.justUpdatedId = ticketId;
        render();

        try {
            const body = new URLSearchParams({ _csrf: CSRF, status: targetStatus });
            if (isUndo) body.append('undo', '1');
            const res = await fetch(`${API_BASE}/ticket/${ticketId}/status`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF },
                body: body.toString(),
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.error || 'Status update failed.');

            // Sync authoritative server ticket
            const idx = state.payload.tickets.findIndex(t => t.id === ticketId);
            if (idx >= 0 && data.ticket) state.payload.tickets[idx] = data.ticket;
            render();
            if (state.drawerTicketId === ticketId) openDrawer(ticketId);

            if (!isUndo) {
                RTAlerts.toastUndo(`Moved ${ticket.ticket_code} to ${targetStatus}`, () => transitionTicket(ticketId, prevStatus, true));
            } else {
                RTAlerts.toastSuccess(`Reverted ${ticket.ticket_code} back to ${targetStatus}`);
            }
        } catch (err) {
            // Rollback optimistic change
            ticket.status = prevStatus;
            render();
            RTAlerts.error('Could not update ticket status', err.message || 'Please try again.');
        }
    }

    // ---- TicketDrawer (Slide-Over Desktop / Bottom Sheet Mobile) ----
    async function openDrawer(ticketId, focusNote = false) {
        state.drawerTicketId = ticketId;
        const drawer = document.getElementById('bdDrawer');
        const backdrop = document.getElementById('bdBackdrop');
        const body = document.getElementById('bdDrawerBody');
        const foot = document.getElementById('bdDrawerFoot');
        const title = document.getElementById('bdDrawerTitle');
        const sub = document.getElementById('bdDrawerSub');

        drawer.classList.add('open');
        backdrop.classList.add('open');
        title.textContent = 'Loading ticket…';
        sub.textContent = '';
        foot.innerHTML = '';
        body.innerHTML = `
            <div class="d-flex flex-column gap-3">
                <div class="bd-skeleton" style="width:60%;height:18px;"></div>
                <div class="bd-skeleton" style="width:100%;height:64px;"></div>
                <div class="bd-skeleton" style="width:85%;height:14px;"></div>
                <div class="bd-skeleton" style="width:70%;height:14px;"></div>
            </div>
        `;

        try {
            const res = await fetch(`${API_BASE}/ticket/${ticketId}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json();
            if (!res.ok) throw new Error(data.error || 'Failed to load ticket.');

            const t = data.ticket;
            const raw = data.raw;
            title.innerHTML = `${esc(t.customer_name)} <span class="bd-code ms-1">${esc(t.ticket_code)}</span>`;
            sub.innerHTML = `${StatusDot(t.status)} · <span style="color:var(--bd-ink-muted);">${esc(t.device_label)}</span>`;

            const canAssign = state.payload.role === 'admin' || state.payload.role === 'cashier';
            const assignHtml = canAssign ? `
                <div class="mb-3">
                    <label class="small fw-semibold d-block mb-1" style="color:var(--bd-ink-muted);">Assigned Technician</label>
                    <div class="d-flex gap-2">
                        <select id="bdDrawerTech" class="bd-select flex-grow-1">
                            <option value="">Unassigned</option>
                            ${(data.technicians || []).map(u => `<option value="${u.id}" ${t.technician_id === Number(u.id) ? 'selected' : ''}>${esc(u.full_name)}</option>`).join('')}
                        </select>
                        <button type="button" class="bd-chip" id="bdDrawerAssignBtn">Save</button>
                    </div>
                </div>
            ` : '';

            const moveOptions = t.allowed_next_statuses && t.allowed_next_statuses.length > 0 ? `
                <div class="mb-3">
                    <label class="small fw-semibold d-block mb-1" style="color:var(--bd-ink-muted);">Move Stage (Keyboard Friendly)</label>
                    <div class="d-flex flex-wrap gap-2">
                        ${t.allowed_next_statuses.map(st => `
                            <button type="button" class="bd-chip" data-drawer-move="${esc(st)}">
                                <i class="bi bi-arrow-right"></i> ${esc(st)}
                            </button>
                        `).join('')}
                    </div>
                </div>
            ` : '';

            body.innerHTML = `
                <div class="p-3 rounded-3 mb-3" style="background:var(--bd-surface-subtle);border:1px solid var(--bd-border);">
                    <div class="small fw-semibold mb-1" style="color:var(--bd-ink-muted);">Reported Issue</div>
                    <div class="small">${esc(raw.reported_issue)}</div>
                    <div class="small mt-2" style="color:var(--bd-ink-muted);">
                        Serial/IMEI: <span class="bd-code">${esc(raw.serial_imei)}</span> · ${esc(raw.intake_type)}
                    </div>
                </div>

                ${moveOptions}
                ${assignHtml}

                ${data.quote ? `
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom mb-3 small">
                        <span>Quote v${data.quote.version} (${esc(data.quote.status)})</span>
                        <strong>${formatPeso(data.quote.approved_total || data.quote.subtotal)}</strong>
                    </div>
                ` : ''}

                ${data.invoice ? `
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom mb-3 small">
                        <span>Invoice ${esc(data.invoice.invoice_number)} (${esc(data.invoice.payment_status)})</span>
                        <strong>${formatPeso(data.invoice.total_amount)}</strong>
                    </div>
                ` : ''}

                <div class="mb-4">
                    <div class="small fw-semibold mb-2" style="color:var(--bd-ink-muted);">Progress Notes</div>
                    <form id="bdDrawerNoteForm" class="d-flex gap-2 mb-2">
                        <input type="text" id="bdDrawerNoteInput" class="bd-select flex-grow-1" placeholder="Add a quick note visible to customer…" required>
                        <button type="submit" class="bd-chip active">Post</button>
                    </form>
                    <div id="bdDrawerNotesList" class="d-flex flex-column gap-2">
                        ${data.notes.length === 0 ? '<div class="small" style="color:var(--bd-ink-muted);">No progress notes yet.</div>' : data.notes.map(n => `
                            <div class="p-2 rounded-2 small" style="background:var(--bd-surface-subtle);border:1px solid var(--bd-border);">
                                <div class="d-flex justify-content-between" style="color:var(--bd-ink-muted);font-size:0.74rem;">
                                    <strong>${esc(n.author_name)}</strong>
                                    <span title="${esc(formatFullDate(n.created_at))}">${formatRelative(n.created_at)}</span>
                                </div>
                                <div class="mt-1">${esc(n.note)}</div>
                            </div>
                        `).join('')}
                    </div>
                </div>

                <div>
                    <div class="small fw-semibold mb-2" style="color:var(--bd-ink-muted);">Timeline</div>
                    <div class="d-flex flex-column gap-2">
                        ${data.history.slice().reverse().map(h => `
                            <div class="d-flex justify-content-between align-items-start gap-2 small">
                                <div>
                                    ${StatusDot(h.new_status)}
                                    ${h.remarks ? `<div style="color:var(--bd-ink-muted);font-size:0.76rem;padding-left:15px;">${esc(h.remarks)}</div>` : ''}
                                </div>
                                <span style="color:var(--bd-ink-muted);font-size:0.74rem;white-space:nowrap;" title="${esc(formatFullDate(h.created_at))}">${formatRelative(h.created_at)}</span>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;

            const primaryNext = t.allowed_next_statuses && t.allowed_next_statuses[0];
            foot.innerHTML = `
                <a href="${esc(t.open_url)}" class="bd-chip" style="text-decoration:none;">
                    <i class="bi bi-box-arrow-up-right"></i> Full Workspace
                </a>
                ${primaryNext ? `<button type="button" class="bd-chip active" id="bdDrawerPrimaryNext">Advance to ${esc(primaryNext)} <i class="bi bi-arrow-right"></i></button>` : ''}
            `;

            // Bind Drawer Events
            body.querySelectorAll('[data-drawer-move]').forEach(btn => {
                btn.addEventListener('click', () => transitionTicket(ticketId, btn.dataset.drawerMove));
            });
            const pBtn = document.getElementById('bdDrawerPrimaryNext');
            if (pBtn) pBtn.addEventListener('click', () => transitionTicket(ticketId, primaryNext));

            const assignBtn = document.getElementById('bdDrawerAssignBtn');
            if (assignBtn) {
                assignBtn.addEventListener('click', async () => {
                    const techId = document.getElementById('bdDrawerTech').value;
                    if (!techId) return;
                    const resA = await fetch(`${API_BASE}/ticket/${ticketId}/assign`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF },
                        body: new URLSearchParams({ _csrf: CSRF, technician_id: techId }).toString(),
                    });
                    const dA = await resA.json();
                    if (resA.ok && dA.ticket) {
                        const i = state.payload.tickets.findIndex(x => x.id === ticketId);
                        if (i >= 0) state.payload.tickets[i] = dA.ticket;
                        render();
                        RTAlerts.toastSuccess(`Assigned ${dA.ticket.technician_name} to ${dA.ticket.ticket_code}`);
                    } else {
                        RTAlerts.error('Assignment failed', dA.error || 'Could not assign technician.');
                    }
                });
            }

            const noteForm = document.getElementById('bdDrawerNoteForm');
            const noteInput = document.getElementById('bdDrawerNoteInput');
            if (focusNote && noteInput) setTimeout(() => noteInput.focus(), 180);
            if (noteForm) {
                noteForm.addEventListener('submit', async e => {
                    e.preventDefault();
                    const text = noteInput.value.trim();
                    if (!text) return;
                    noteInput.disabled = true;
                    const resN = await fetch(`${API_BASE}/ticket/${ticketId}/note`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF },
                        body: new URLSearchParams({ _csrf: CSRF, note: text }).toString(),
                    });
                    const dN = await resN.json();
                    noteInput.disabled = false;
                    if (resN.ok && dN.note) {
                        noteInput.value = '';
                        const list = document.getElementById('bdDrawerNotesList');
                        list.insertAdjacentHTML('afterbegin', `
                            <div class="p-2 rounded-2 small" style="background:var(--bd-surface-subtle);border:1px solid var(--bd-border);">
                                <div class="d-flex justify-content-between" style="color:var(--bd-ink-muted);font-size:0.74rem;">
                                    <strong>${esc(dN.note.author_name)}</strong><span>just now</span>
                                </div>
                                <div class="mt-1">${esc(dN.note.note)}</div>
                            </div>
                        `);
                        RTAlerts.toastSuccess('Progress note posted.');
                    } else {
                        RTAlerts.error('Could not post note', dN.error || 'Please try again.');
                    }
                });
            }
        } catch (err) {
            body.innerHTML = `<div class="bd-empty">${esc(err.message)}</div>`;
            RTAlerts.error('Could not load ticket', err.message || 'Please try again.');
        }
    }

    function closeDrawer() {
        state.drawerTicketId = null;
        document.getElementById('bdDrawer').classList.remove('open');
        document.getElementById('bdBackdrop').classList.remove('open');
    }

    // ---- Completed (Released) Quiet Drawer ----
    function openCompletedDrawer() {
        const released = getFilteredTickets(true);
        const drawer = document.getElementById('bdDrawer');
        const backdrop = document.getElementById('bdBackdrop');
        document.getElementById('bdDrawerTitle').textContent = `Completed (${released.length})`;
        document.getElementById('bdDrawerSub').textContent = 'Released devices archived out of the active pipeline';
        document.getElementById('bdDrawerFoot').innerHTML = '';
        document.getElementById('bdDrawerBody').innerHTML = released.length === 0
            ? EmptyState('Released')
            : `<div class="d-flex flex-column gap-2">${released.map(TicketCard).join('')}</div>`;
        drawer.classList.add('open');
        backdrop.classList.add('open');
        document.getElementById('bdDrawerBody').querySelectorAll('.bd-card').forEach(c => {
            c.addEventListener('click', () => openDrawer(parseInt(c.dataset.ticketId, 10)));
        });
    }

    // ---- Command Palette (Cmd/Ctrl + K) ----
    function openPalette() {
        const wrap = document.getElementById('bdPaletteWrap');
        const inp = document.getElementById('bdPaletteInput');
        wrap.classList.add('open');
        inp.value = '';
        renderPalette('');
        setTimeout(() => inp.focus(), 30);
    }

    function closePalette() {
        document.getElementById('bdPaletteWrap').classList.remove('open');
    }

    function renderPalette(query) {
        const q = query.trim().toLowerCase();
        const list = document.getElementById('bdPaletteList');
        const items = [];

        // Match tickets
        state.payload.tickets.forEach(t => {
            const hay = `${t.ticket_code} ${t.customer_name} ${t.device_label} ${t.status}`.toLowerCase();
            if (!q || hay.includes(q)) {
                items.push({
                    label: `<span class="bd-code me-2">${esc(t.ticket_code)}</span> <strong>${esc(t.customer_name)}</strong> · ${esc(t.device_label)}`,
                    meta: StatusDot(t.status),
                    run: () => { closePalette(); openDrawer(t.id); },
                });
            }
        });

        // Jump to stages
        state.payload.stages.filter(s => s !== 'Released').forEach(st => {
            if (!q || st.toLowerCase().includes(q)) {
                items.push({
                    label: `<i class="bi bi-funnel me-2"></i>Jump to stage: <strong>${esc(st)}</strong>`,
                    meta: '<span class="small" style="color:var(--bd-ink-muted);">Stage</span>',
                    run: () => { closePalette(); state.focusedStage = st; render(); },
                });
            }
        });

        // Quick Actions
        const actions = [
            { text: 'Scan Ticket QR Code', run: () => window.dispatchEvent(new CustomEvent('rt:open-qr-scanner')) },
            { text: 'Toggle "Mine" filter', run: () => { state.mine = !state.mine; savePrefs(); render(); } },
            { text: 'Toggle "Needs action" filter', run: () => { state.needsAction = !state.needsAction; savePrefs(); render(); } },
            { text: 'Toggle "Overdue" filter', run: () => { state.overdue = !state.overdue; savePrefs(); render(); } },
            { text: 'Switch to Kanban view', run: () => { state.view = 'kanban'; savePrefs(); render(); } },
            { text: 'Switch to Table view', run: () => { state.view = 'table'; savePrefs(); render(); } },
            { text: 'Switch to Compact List view', run: () => { state.view = 'list'; savePrefs(); render(); } },
            { text: 'Toggle Dark / Light theme', run: toggleTheme },
        ];
        actions.forEach(a => {
            if (!q || a.text.toLowerCase().includes(q)) {
                items.push({ label: `<i class="bi bi-lightning me-2"></i>${esc(a.text)}`, meta: '<span class="small" style="color:var(--bd-ink-muted);">Action</span>', run: () => { closePalette(); a.run(); } });
            }
        });

        const top = items.slice(0, 12);
        list.innerHTML = top.length === 0
            ? '<div class="bd-empty">No matching tickets or commands.</div>'
            : top.map((it, idx) => `<button type="button" class="bd-palette-item ${idx === 0 ? 'active' : ''}" data-pal-idx="${idx}"><span>${it.label}</span><span>${it.meta}</span></button>`).join('');

        list.querySelectorAll('[data-pal-idx]').forEach(btn => {
            btn.addEventListener('click', () => top[parseInt(btn.dataset.palIdx, 10)].run());
        });
    }

    // ---- Theme Toggle ----
    function toggleTheme() {
        const html = document.documentElement;
        const isDark = html.dataset.theme === 'dark' || (!html.dataset.theme && window.matchMedia('(prefers-color-scheme: dark)').matches);
        html.dataset.theme = isDark ? 'light' : 'dark';
        try { localStorage.setItem('rt_theme', html.dataset.theme); } catch {}
    }
    try {
        const savedTheme = localStorage.getItem('rt_theme');
        if (savedTheme) document.documentElement.dataset.theme = savedTheme;
    } catch {}

    // ---- Auto-Refresh every 30s ----
    async function refreshBoard() {
        try {
            const branchParam = state.payload.selected_branch ? `?branch_id=${state.payload.selected_branch}` : '';
            const res = await fetch(`${API_BASE}/tickets${branchParam}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!res.ok) return;
            state.payload = await res.json();
            state.lastSyncAt = Date.now();
            render();
            updateSyncLabel();
        } catch {}
    }

    function updateSyncLabel() {
        const el = document.getElementById('bdSyncText');
        if (!el) return;
        const sec = Math.floor((Date.now() - state.lastSyncAt) / 1000);
        el.textContent = sec < 15 ? 'Updated just now' : `Updated ${sec < 60 ? sec + 's' : Math.floor(sec / 60) + 'm'} ago`;
    }

    function render() {
        renderSummary();
        renderMain();
    }

    // ---- Bind Global Controls ----
    document.querySelectorAll('[data-chip]').forEach(btn => {
        btn.addEventListener('click', () => {
            const k = btn.dataset.chip;
            state[k] = !state[k];
            state.tablePage = 1;
            savePrefs();
            render();
        });
    });

    document.querySelectorAll('[data-view-mode]').forEach(btn => {
        btn.addEventListener('click', () => {
            state.view = btn.dataset.viewMode;
            state.tablePage = 1;
            savePrefs();
            render();
        });
    });

    const devSel = document.getElementById('bdDeviceFilter');
    if (devSel) {
        devSel.value = state.deviceType;
        devSel.addEventListener('change', () => { state.deviceType = devSel.value; state.tablePage = 1; savePrefs(); render(); });
    }

    const sortSel = document.getElementById('bdSortSelect');
    if (sortSel) {
        sortSel.value = state.sort;
        sortSel.addEventListener('change', () => { state.sort = sortSel.value; savePrefs(); render(); });
    }

    document.getElementById('bdCompletedBtn')?.addEventListener('click', openCompletedDrawer);
    document.getElementById('bdDrawerClose')?.addEventListener('click', closeDrawer);
    document.getElementById('bdBackdrop')?.addEventListener('click', closeDrawer);
    document.getElementById('bdPaletteOpen')?.addEventListener('click', openPalette);
    window.addEventListener('rt:open-palette', openPalette);
    document.getElementById('bdThemeToggle')?.addEventListener('click', toggleTheme);
    document.getElementById('bdPaletteWrap')?.addEventListener('click', e => { if (e.target.id === 'bdPaletteWrap') closePalette(); });
    document.getElementById('bdPaletteInput')?.addEventListener('input', e => renderPalette(e.target.value));

    document.addEventListener('keydown', e => {
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            openPalette();
            return;
        }
        if (e.key === 'Escape') {
            closePalette();
            closeDrawer();
            return;
        }
        // Arrow-assisted category switching in Kanban mode
        if (state.view === 'kanban' && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) {
            const tag = (document.activeElement?.tagName || '').toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select' || document.activeElement?.isContentEditable) return;
            if (document.getElementById('bdDrawer')?.classList.contains('open')) return;
            if (document.getElementById('bdPaletteWrap')?.classList.contains('open')) return;
            if (document.querySelector('.swal2-container')) return;
            e.preventDefault();
            stepStage(e.key === 'ArrowRight' ? 1 : -1);
        }
    });

    // Recompute visible Kanban grid columns cleanly on viewport resize
    let resizeTimer = null;
    window.addEventListener('resize', () => {
        if (state.view !== 'kanban') return;
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => renderMain(), 120);
    });

    // Sync live when user saves preferences in User Menu -> Settings
    window.addEventListener('rt:settings-changed', e => {
        const s = e.detail || {};
        if (s.view) state.view = s.view;
        if (s.sort) state.sort = s.sort;
        if (s.pageSize) state.pageSize = parseInt(s.pageSize, 10) || 8;
        if (s.mine !== undefined) state.mine = Boolean(s.mine);
        state.tablePage = 1;
        savePrefs();
        render();
    });

    // Initial render & background refresh
    render();
    setInterval(refreshBoard, 30000);
    setInterval(updateSyncLabel, 10000);
})();
