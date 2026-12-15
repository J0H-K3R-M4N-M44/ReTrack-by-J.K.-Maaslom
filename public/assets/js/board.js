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
    const STORAGE_KEY = 'rt_board_filters_' + document.body.dataset.staffId;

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

    function loadPrefs() {
        const settings = window.RTSettings.get();
        let filters = {};
        try {
            filters = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '{}') ?? {};
        } catch {}
        return {
            view: settings.board_view,
            mine: filters.mineDefault === settings.mine_default && typeof filters.mine === 'boolean'
                ? filters.mine
                : settings.mine_default,
            needsAction: filters.needsAction === true,
            overdue: filters.overdue === true,
            deviceType: typeof filters.deviceType === 'string' ? filters.deviceType : '',
            sort: settings.board_sort,
            kanbanMode: filters.kanbanMode === 'single' ? 'single' : 'multi',
            tablePage: 1,
            pageSize: settings.page_size,
        };
    }

    const state = {
        ...loadPrefs(),
        payload: BOOT,
        search: '',
        focusedStage: null,
        stageIndex: null,
        windowStart: 0,
        draggingId: null,
        justUpdatedId: null,
        lastSyncAt: Date.now(),
        drawerTicketId: null,
        completedOpen: false,
        syncPaused: false,
        syncError: '',
    };

    const BLOCK_SIZE = 20;
    const DIGEST_LENGTH = 24;
    const MAX_BLOCKS = 128;
    const pendingTickets = new Set();
    let blocks = [], digest = '', snapshotReady = false, revision = 0;
    let refreshJob = null, drawerRequest = null;
    let drawerReturnFocus = null, paletteReturnFocus = null;
    let paletteItems = [], paletteIndex = -1, boardStatusKind = '';
    let pulseTimer = null, fullscreenPending = false;
    const countFrames = new WeakMap();

    function savePrefs() {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify({
                mine: state.mine,
                mineDefault: window.RTSettings.get().mine_default,
                needsAction: state.needsAction,
                overdue: state.overdue,
                deviceType: state.deviceType,
                kanbanMode: state.kanbanMode,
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
        return d.innerHTML.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function rememberFocus() {
        const element = document.activeElement;
        let selector = element?.id ? '#' + CSS.escape(element.id) : null;
        for (const attribute of ['data-quick-advance', 'data-quick-note', 'data-open-drawer', 'data-stage-tab', 'data-kanban-mode', 'data-focus-stage', 'data-bd-page', 'data-ticket-id']) {
            if (!selector && element?.hasAttribute(attribute)) {
                selector = `[${attribute}="${CSS.escape(element.getAttribute(attribute))}"]`;
            }
        }
        return { element, selector };
    }

    function restoreFocus(saved, fallback) {
        let target = saved?.element?.isConnected ? saved.element : (saved?.selector ? document.querySelector(saved.selector) : null);
        if (!target || target.disabled || target.closest('[inert]')) target = fallback;
        target?.focus({ preventScroll: true });
    }

    function setOverlayOpen(element, open) {
        element.inert = !open;
        element.setAttribute('aria-hidden', String(!open));
        element.classList.toggle('open', open);
    }

    function activeOverlay() {
        const palette = document.getElementById('bdPaletteWrap');
        const drawer = document.getElementById('bdDrawer');
        return palette?.classList.contains('open') ? palette : (drawer?.classList.contains('open') ? drawer : null);
    }

    function trapOverlayFocus(event, overlay) {
        const toast = document.querySelector('.swal2-toast');
        const selector = 'a[href], button, input, select, textarea, [tabindex]';
        const candidates = [...overlay.querySelectorAll(selector), ...(toast ? toast.querySelectorAll(selector) : [])]
            .filter(el => !el.disabled && el.tabIndex >= 0 && !el.closest('[inert]') && el.getClientRects().length);
        if (!candidates.length) { event.preventDefault(); return; }
        const first = candidates[0], last = candidates[candidates.length - 1];
        const inside = overlay.contains(document.activeElement) || toast?.contains(document.activeElement);
        if (event.shiftKey && (document.activeElement === first || !inside)) {
            event.preventDefault(); last.focus();
        } else if (!event.shiftKey && (document.activeElement === last || !inside)) {
            event.preventDefault(); first.focus();
        }
    }

    function setBoardStatus(message, kind = 'notice') {
        const status = document.getElementById('bdBoardStatus');
        boardStatusKind = message ? kind : '';
        if (status) {
            status.textContent = message;
            status.hidden = !message;
        }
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
        const previousFrame = countFrames.get(el);
        if (previousFrame) cancelAnimationFrame(previousFrame);
        countFrames.delete(el);
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduce) { el.textContent = target; return; }
        const start = parseInt(el.textContent || '0', 10) || 0;
        if (start === target) { el.textContent = target; return; }
        const t0 = performance.now();
        const dur = 220;
        function step(now) {
            const p = Math.min(1, (now - t0) / dur);
            el.textContent = Math.round(start + (target - start) * p);
            if (p < 1) countFrames.set(el, requestAnimationFrame(step));
            else countFrames.delete(el);
        }
        countFrames.set(el, requestAnimationFrame(step));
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
        const busy = pendingTickets.has(t.id);
        const draggableAttr = nextStatus && !busy ? 'draggable="true"' : 'draggable="false"';

        return `
            <article class="bd-card ${urgencyClass} ${pulseClass}"
                     tabindex="0"
                     role="button"
                     aria-label="Ticket ${esc(t.ticket_code)}, ${esc(t.customer_name)}, ${esc(t.device_label)}, ${esc(t.status)}"
                     data-ticket-id="${t.id}"
                     aria-busy="${busy}"
                     ${draggableAttr}>
                <div class="bd-card-actions" aria-label="Quick actions">
                    ${nextStatus ? `<button type="button" class="bd-icon-btn" data-quick-advance="${t.id}" data-target-status="${esc(nextStatus)}" title="Move to ${esc(nextStatus)}" aria-label="Move ticket ${esc(t.ticket_code)} to ${esc(nextStatus)}" ${busy ? 'disabled' : ''}><i class="bi bi-arrow-right-circle"></i></button>` : ''}
                    <button type="button" class="bd-icon-btn" data-quick-note="${t.id}" title="Add progress note" aria-label="Add note to ${esc(t.ticket_code)}" ${busy ? 'disabled' : ''}><i class="bi bi-chat-left-text"></i></button>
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
    function getFilteredTickets(includeTerminal = false, ignoreStage = false) {
        let list = state.payload.tickets.filter(t => includeTerminal ? t.status === 'Released' : t.status !== 'Released');

        if (!includeTerminal) {
            if (state.mine) list = list.filter(t => t.is_mine);
            if (state.needsAction) list = list.filter(t => t.needs_action);
            if (state.overdue) list = list.filter(t => t.is_overdue);
            if (state.deviceType) list = list.filter(t => t.device_type === state.deviceType);
            if (state.focusedStage && !ignoreStage) list = list.filter(t => t.status === state.focusedStage);
            const query = state.search.trim().toLocaleLowerCase();
            if (query) list = list.filter(t => `${t.ticket_code} ${t.customer_name} ${t.device_label} ${t.device_type} ${t.status} ${t.technician_name} ${t.branch_code}`.toLocaleLowerCase().includes(query));
        }

        // Sort: urgency (overdue -> needs_action -> oldest) OR manual override
        list.sort((a, b) => {
            const aTime = Date.parse(String(a.updated_at || '').replace(' ', 'T'));
            const bTime = Date.parse(String(b.updated_at || '').replace(' ', 'T'));
            const oldestFirst = Number.isFinite(aTime) && Number.isFinite(bTime) ? aTime - bTime : b.age_hours - a.age_hours;
            if (state.sort === 'newest') return -oldestFirst;
            if (state.sort === 'oldest') return oldestFirst;
            const score = x => (x.is_overdue ? 200 : 0) + (x.needs_action ? 100 : 0);
            const diff = score(b) - score(a);
            return diff !== 0 ? diff : oldestFirst;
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
        const resultSummary = document.getElementById('bdResultSummary');
        if (resultSummary) {
            const matches = getFilteredTickets(false, state.view === 'kanban').length;
            resultSummary.textContent = matches === activeTickets.length
                ? `${matches} active ticket${matches === 1 ? '' : 's'}`
                : `${matches} of ${activeTickets.length} active tickets match`;
        }

        // Focus stage banner
        const focusEl = document.getElementById('bdFocusedStageSlot');
        if (focusEl) {
            focusEl.innerHTML = state.focusedStage
                ? `<span class="bd-focused-banner">Stage: ${esc(state.focusedStage)} <button type="button" class="bd-icon-btn" id="bdClearStage" aria-label="Clear stage filter" style="width:18px;height:18px;"><i class="bi bi-x"></i></button></span>`
                : '';
            const clr = document.getElementById('bdClearStage');
            if (clr) clr.addEventListener('click', () => { state.focusedStage = null; state.tablePage = 1; render(); });
        }

        // Sync chip active states
        document.querySelectorAll('[data-chip]').forEach(btn => {
            const k = btn.dataset.chip;
            btn.classList.toggle('active', Boolean(state[k]));
            btn.setAttribute('aria-pressed', Boolean(state[k]) ? 'true' : 'false');
        });
        document.querySelectorAll('[data-view-mode]').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.viewMode === state.view);
            btn.setAttribute('aria-pressed', String(btn.dataset.viewMode === state.view));
        });
        const clear = document.getElementById('bdClearFilters');
        if (clear) clear.disabled = !(state.search || state.mine || state.needsAction || state.overdue || state.deviceType || state.focusedStage);
    }

    function syncControls() {
        const devices = [...new Set(state.payload.device_types.filter(type => typeof type === 'string' && type))];
        if (state.deviceType && !devices.includes(state.deviceType)) {
            state.deviceType = '';
            state.tablePage = 1;
            savePrefs();
            setBoardStatus('The selected device type is no longer in this board. Showing all devices.', 'filter');
        }
        const deviceSelect = document.getElementById('bdDeviceFilter');
        if (deviceSelect) {
            const expected = ['', ...devices];
            if (JSON.stringify([...deviceSelect.options].map(option => option.value)) !== JSON.stringify(expected)) {
                deviceSelect.replaceChildren(new Option('All devices', ''), ...devices.map(type => new Option(type, type)));
            }
            deviceSelect.value = state.deviceType;
        }
        const sortSelect = document.getElementById('bdSortSelect');
        if (sortSelect) sortSelect.value = state.sort;
        const pageSizeSelect = document.getElementById('bdPageSizeSelect');
        if (pageSizeSelect) {
            pageSizeSelect.value = String(state.pageSize);
            pageSizeSelect.disabled = state.view === 'kanban';
        }
        const pageSizeControl = document.getElementById('bdPageSizeControl');
        if (pageSizeControl) pageSizeControl.hidden = state.view === 'kanban';
        const searchInput = document.getElementById('bdSearchInput');
        if (searchInput && searchInput.value !== state.search) searchInput.value = state.search;
        const branchSelect = document.getElementById('bdBranchSelect');
        if (branchSelect) {
            branchSelect.disabled = state.payload.role !== 'admin' || pendingTickets.size > 0;
            branchSelect.closest('.bd-field')?.toggleAttribute('hidden', state.payload.role !== 'admin');
            branchSelect.value = state.payload.selected_branch == null ? '' : String(state.payload.selected_branch);
        }
        const scope = document.getElementById('bdScopeLabel');
        if (scope) {
            if (state.payload.can_view_multi_branch) scope.textContent = 'All branches';
            else if (state.payload.role === 'admin' && branchSelect?.selectedOptions[0]) scope.textContent = branchSelect.selectedOptions[0].textContent;
            else if (state.payload.tickets[0]?.branch_name) scope.textContent = state.payload.tickets[0].branch_name;
        }
    }

    function emptyActiveCopy() {
        return state.payload.tickets.some(ticket => ticket.status !== 'Released')
            ? 'No active tickets match these filters. Clear the filters to see the full queue.'
            : 'This branch has no active tickets.';
    }

    // ---- Render Kanban / Table / List ----
    function renderMain() {
        const host = document.getElementById('bdMainView');
        const stageNavEl = document.getElementById('bdStageNav');
        const activeStages = getActiveStages();
        const savedFocus = host.contains(document.activeElement) || stageNavEl?.contains(document.activeElement) ? rememberFocus() : null;

        if (state.view === 'kanban') {
            // Compute per-stage buckets across all active filtered tickets (ignoring focusedStage so counts stay accurate)
            const filtered = getFilteredTickets(false, true);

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
                            <button type="button" class="bd-segment-btn ${state.kanbanMode === 'multi' ? 'active' : ''}" data-kanban-mode="multi" aria-pressed="${state.kanbanMode === 'multi'}" title="View multiple categories side by side">
                                <i class="bi bi-layout-three-columns"></i> Columns
                            </button>
                            <button type="button" class="bd-segment-btn ${state.kanbanMode === 'single' ? 'active' : ''}" data-kanban-mode="single" aria-pressed="${state.kanbanMode === 'single'}" title="Focus on one category at a time">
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
                                        tabindex="${isActive ? '0' : '-1'}"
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
                ${filtered.length === 0 ? `<div class="bd-empty bd-filter-empty">${esc(emptyActiveCopy())}</div>` : ''}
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
                            ${slice.length === 0 ? `<tr><td colspan="${hideAvatar ? 5 : 6}"><div class="bd-empty">${esc(emptyActiveCopy())}</div></td></tr>` : slice.map(t => {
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
                    if (e.target === tr && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); openDrawer(parseInt(tr.dataset.ticketId, 10)); }
                });
            });
            host.querySelectorAll('[data-bd-page]').forEach(btn => {
                btn.addEventListener('click', () => {
                    state.tablePage = parseInt(btn.dataset.bdPage, 10);
                    renderMain();
                });
            });
        }
        if (savedFocus) restoreFocus(savedFocus, stageNavEl?.querySelector('[aria-selected="true"]') || host.querySelector('[aria-current="page"]'));
    }

    function renderTablePagination(total, start, sliceLen, totalPages) {
        let btns = `<button type="button" class="rt-page-btn" data-bd-page="${state.tablePage - 1}" ${state.tablePage <= 1 ? 'disabled' : ''}>Prev</button>`;
        const pages = totalPages <= 7 ? Array.from({ length: totalPages }, (_, index) => index + 1)
            : [...new Set([1, state.tablePage - 1, state.tablePage, state.tablePage + 1, totalPages])].filter(page => page > 0 && page <= totalPages).sort((a, b) => a - b);
        let previous = 0;
        for (const p of pages) {
            if (previous && p > previous + 1) btns += '<span class="rt-page-gap" aria-hidden="true">…</span>';
            btns += `<button type="button" class="rt-page-btn ${p === state.tablePage ? 'active' : ''}" data-bd-page="${p}" aria-label="Page ${p}" ${p === state.tablePage ? 'aria-current="page"' : ''}>${p}</button>`;
            previous = p;
        }
        btns += `<button type="button" class="rt-page-btn" data-bd-page="${state.tablePage + 1}" ${state.tablePage >= totalPages ? 'disabled' : ''}>Next</button>`;
        return `
            <div class="rt-pagination-bar" style="background:var(--bd-surface);border-color:var(--bd-border);color:var(--bd-ink-muted);">
                <span>Showing <strong>${start + 1}–${start + sliceLen}</strong> of <strong>${total}</strong></span>
                <nav class="rt-page-controls" aria-label="Board ticket pages">${btns}</nav>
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
                if (e.target === card && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); openDrawer(id); }
            });

            card.addEventListener('dragstart', e => {
                const t = state.payload.tickets.find(x => x.id === id);
                if (!t || pendingTickets.has(id) || !t.allowed_next_statuses.length) { e.preventDefault(); return; }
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
                const ticket = state.payload.tickets.find(item => item.id === id);
                if (id === state.draggingId && ticket?.allowed_next_statuses.includes(el.dataset.stageCol)) transitionTicket(id, el.dataset.stageCol);
            });
        });
    }

    function resetFeedSnapshot() {
        blocks = [];
        digest = '';
        snapshotReady = false;
    }

    function cancelRefresh() {
        if (!refreshJob) return;
        const job = refreshJob;
        refreshJob = null;
        job.controller.abort();
    }

    function setDrawerBusy(ticketId, busy) {
        if (state.drawerTicketId !== ticketId) return;
        document.querySelectorAll('#bdDrawerBody button, #bdDrawerBody input, #bdDrawerBody select, #bdDrawerFoot button').forEach(element => {
            if (busy) {
                if (!element.hasAttribute('data-board-was-disabled')) element.dataset.boardWasDisabled = String(element.disabled);
                element.disabled = true;
            } else if (element.hasAttribute('data-board-was-disabled')) {
                element.disabled = element.dataset.boardWasDisabled === 'true';
                delete element.dataset.boardWasDisabled;
            }
        });
    }

    function beginTicketMutation(ticketId) {
        if (pendingTickets.has(ticketId)) return false;
        pendingTickets.add(ticketId);
        revision++;
        resetFeedSnapshot();
        cancelRefresh();
        setDrawerBusy(ticketId, true);
        updateSyncLabel();
        return true;
    }

    function finishTicketMutation(ticketId, refreshDetails = false) {
        pendingTickets.delete(ticketId);
        revision++;
        resetFeedSnapshot();
        setDrawerBusy(ticketId, false);
        render();
        if (state.drawerTicketId === ticketId && (refreshDetails || drawerRequest?.readDuringMutation)) openDrawer(ticketId);
        // Reconcile explicit writes even when automatic polling is paused.
        refreshBoard({ manual: true });
    }

    function pulseTicket(ticketId) {
        clearTimeout(pulseTimer);
        state.justUpdatedId = ticketId;
        pulseTimer = setTimeout(() => {
            state.justUpdatedId = null;
            document.querySelectorAll('.is-just-updated').forEach(card => card.classList.remove('is-just-updated'));
        }, 900);
    }

    // ---- Optimistic Status Transition + Server-Issued Undo ----
    async function transitionTicket(ticketId, targetStatus, isUndo = false, undoToken = '') {
        const ticket = state.payload.tickets.find(t => t.id === ticketId);
        if (!ticket || ticket.status === targetStatus) return;
        if (!isUndo && !ticket.allowed_next_statuses.includes(targetStatus)) return;
        if (isUndo && !undoToken) return;
        if (!beginTicketMutation(ticketId)) return;

        const prevStatus = ticket.status;
        const previousTicket = { ...ticket };
        // Optimistic update
        ticket.status = targetStatus;
        ticket.updated_at = new Date().toISOString();
        pulseTicket(ticketId);
        render();

        try {
            const body = new URLSearchParams({ _csrf: CSRF, status: targetStatus, expected_status: prevStatus });
            if (isUndo) { body.append('undo', '1'); body.append('undo_token', undoToken); }
            const res = await fetch(`${API_BASE}/ticket/${ticketId}/status`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF },
                body: body.toString(),
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.error || 'Status update failed.');
            if (!data.ticket || data.ticket.id !== ticketId) throw new Error('The server did not confirm the updated ticket. Refresh to check its current status.');

            // Sync authoritative server ticket
            const idx = state.payload.tickets.findIndex(t => t.id === ticketId);
            if (idx >= 0) state.payload.tickets[idx] = data.ticket;
            if (data.warning) setBoardStatus(data.warning, 'action');
            else if (boardStatusKind === 'action') setBoardStatus('');

            if (!isUndo && typeof data.undo_token === 'string' && data.undo_token) {
                window.RTAlerts?.toastUndo(`Moved ${ticket.ticket_code} to ${targetStatus}`, () => transitionTicket(ticketId, prevStatus, true, data.undo_token));
            } else {
                window.RTAlerts?.toastSuccess(`${isUndo ? 'Reverted' : 'Moved'} ${ticket.ticket_code} to ${targetStatus}`);
            }
        } catch (err) {
            // Restore all optimistic fields, including activity time, before reconciliation.
            const index = state.payload.tickets.findIndex(item => item.id === ticketId);
            if (index >= 0) state.payload.tickets[index] = previousTicket;
            state.justUpdatedId = null;
            window.RTAlerts?.error('Could not update ticket status', err.message || 'Please try again.');
        } finally {
            finishTicketMutation(ticketId, true);
        }
    }

    // ---- TicketDrawer (Slide-Over Desktop / Bottom Sheet Mobile) ----
    async function openDrawer(ticketId, focusNote = false) {
        const drawer = document.getElementById('bdDrawer');
        const backdrop = document.getElementById('bdBackdrop');
        const body = document.getElementById('bdDrawerBody');
        const foot = document.getElementById('bdDrawerFoot');
        const title = document.getElementById('bdDrawerTitle');
        const sub = document.getElementById('bdDrawerSub');
        const previousInput = document.getElementById('bdDrawerNoteInput');
        const noteDraft = state.drawerTicketId === ticketId ? previousInput?.value || '' : '';
        const restoreNote = state.drawerTicketId === ticketId && previousInput === document.activeElement;
        if (!drawer.classList.contains('open')) drawerReturnFocus = rememberFocus();
        cancelDrawerRequest();
        const request = { ticketId, controller: new AbortController(), readDuringMutation: pendingTickets.has(ticketId) };
        drawerRequest = request;
        state.drawerTicketId = ticketId;
        state.completedOpen = false;
        let timedOut = false;
        const timeout = setTimeout(() => { timedOut = true; request.controller.abort(); }, 15000);
        const isCurrent = () => drawerRequest === request && state.drawerTicketId === ticketId;

        setOverlayOpen(drawer, true);
        backdrop.classList.add('open');
        if (!document.querySelector('.swal2-popup:not(.swal2-toast)')) document.getElementById('bdDrawerClose').focus({ preventScroll: true });
        body.setAttribute('aria-busy', 'true');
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
            const res = await fetch(`${API_BASE}/ticket/${ticketId}`, { signal: request.controller.signal, cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json();
            if (!isCurrent()) return;
            if (!res.ok) throw new Error(data.error || 'Failed to load ticket.');
            if (!data.ticket || data.ticket.id !== ticketId) throw new Error('The server returned an unexpected ticket. Please refresh the details.');

            const t = data.ticket;
            const raw = data.raw;
            title.innerHTML = `${esc(t.customer_name)} <span class="bd-code ms-1">${esc(t.ticket_code)}</span>`;
            sub.innerHTML = `${StatusDot(t.status)} · <span style="color:var(--bd-ink-muted);">${esc(t.device_label)}</span>`;

            const canAssign = state.payload.role === 'admin' || state.payload.role === 'cashier';
            const assignHtml = canAssign ? `
                <div class="mb-3">
                    <label for="bdDrawerTech" class="small fw-semibold d-block mb-1" style="color:var(--bd-ink-muted);">Assigned Technician</label>
                    <div class="d-flex gap-2">
                        <select id="bdDrawerTech" class="bd-select flex-grow-1">
                            <option value="" disabled>Choose a technician</option>
                            ${(data.technicians || []).map(u => `<option value="${u.id}" ${t.technician_id === Number(u.id) ? 'selected' : ''}>${esc(u.full_name)}</option>`).join('')}
                        </select>
                        <button type="button" class="bd-chip" id="bdDrawerAssignBtn" disabled>Save</button>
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
                        <input type="text" id="bdDrawerNoteInput" class="bd-select flex-grow-1" aria-label="Customer-visible progress note" placeholder="Add a quick note visible to customer…" maxlength="5000" required>
                        <button type="submit" class="bd-chip active">Post</button>
                    </form>
                    <div id="bdDrawerNotesList" class="d-flex flex-column gap-2">
                        ${data.notes.length === 0 ? '<div class="small bd-notes-empty" style="color:var(--bd-ink-muted);">No progress notes yet.</div>' : data.notes.map(n => `
                            <div class="p-2 rounded-2 small" style="background:var(--bd-surface-subtle);border:1px solid var(--bd-border);">
                                <div class="d-flex justify-content-between" style="color:var(--bd-ink-muted);font-size:0.74rem;">
                                    <strong>${esc(n.author_name)}</strong>
                                    <span title="${esc(formatFullDate(n.created_at))}">${esc(formatRelative(n.created_at))}</span>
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
                                <span style="color:var(--bd-ink-muted);font-size:0.74rem;white-space:nowrap;" title="${esc(formatFullDate(h.created_at))}">${esc(formatRelative(h.created_at))}</span>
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
                const techSelect = document.getElementById('bdDrawerTech');
                if (!t.technician_id) techSelect.value = '';
                techSelect.addEventListener('change', () => {
                    assignBtn.disabled = !techSelect.value || Number(techSelect.value) === t.technician_id || pendingTickets.has(ticketId);
                });
                assignBtn.addEventListener('click', async () => {
                    const techId = techSelect.value;
                    if (!techId || !isCurrent() || !beginTicketMutation(ticketId)) return;
                    render();
                    try {
                        const resA = await fetch(`${API_BASE}/ticket/${ticketId}/assign`, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF },
                            body: new URLSearchParams({ _csrf: CSRF, technician_id: techId }).toString(),
                        });
                        const dA = await resA.json();
                        if (!resA.ok || !dA.ticket || dA.ticket.id !== ticketId) throw new Error(dA.error || 'Could not assign technician.');
                        const i = state.payload.tickets.findIndex(x => x.id === ticketId);
                        if (i >= 0) state.payload.tickets[i] = dA.ticket;
                        if (dA.warning) setBoardStatus(dA.warning, 'action');
                        else if (boardStatusKind === 'action') setBoardStatus('');
                        t.technician_id = dA.ticket.technician_id;
                        if (isCurrent()) assignBtn.dataset.boardWasDisabled = 'true';
                        window.RTAlerts?.toastSuccess(`Assigned ${dA.ticket.technician_name} to ${dA.ticket.ticket_code}`);
                    } catch (error) {
                        window.RTAlerts?.error('Assignment failed', error.message || 'Please try again.');
                    } finally {
                        finishTicketMutation(ticketId);
                    }
                });
            }

            const noteForm = document.getElementById('bdDrawerNoteForm');
            const noteInput = document.getElementById('bdDrawerNoteInput');
            const notesList = document.getElementById('bdDrawerNotesList');
            noteInput.value = noteDraft;
            if ((focusNote || restoreNote) && !pendingTickets.has(ticketId) && !document.querySelector('.swal2-popup:not(.swal2-toast)')) noteInput.focus({ preventScroll: true });
            if (noteForm) {
                noteForm.addEventListener('submit', async e => {
                    e.preventDefault();
                    const text = noteInput.value.trim();
                    if (!text || !isCurrent() || !beginTicketMutation(ticketId)) return;
                    render();
                    try {
                        const resN = await fetch(`${API_BASE}/ticket/${ticketId}/note`, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF },
                            body: new URLSearchParams({ _csrf: CSRF, note: text }).toString(),
                        });
                        const dN = await resN.json();
                        if (!resN.ok || !dN.note) throw new Error(dN.error || 'Please try again.');
                        if (isCurrent()) {
                            noteInput.value = '';
                            notesList.querySelector('.bd-notes-empty')?.remove();
                            notesList.insertAdjacentHTML('afterbegin', `
                            <div class="p-2 rounded-2 small" style="background:var(--bd-surface-subtle);border:1px solid var(--bd-border);">
                                <div class="d-flex justify-content-between" style="color:var(--bd-ink-muted);font-size:0.74rem;">
                                    <strong>${esc(dN.note.author_name)}</strong><span>just now</span>
                                </div>
                                <div class="mt-1">${esc(dN.note.note)}</div>
                            </div>
                        `);
                        }
                        window.RTAlerts?.toastSuccess('Progress note posted.');
                    } catch (error) {
                        window.RTAlerts?.error('Could not post note', error.message || 'Please try again.');
                    } finally {
                        finishTicketMutation(ticketId);
                        if (isCurrent() && !document.querySelector('.swal2-popup:not(.swal2-toast)')) noteInput.focus({ preventScroll: true });
                    }
                });
            }
            if (pendingTickets.has(ticketId)) setDrawerBusy(ticketId, true);
        } catch (err) {
            if (!isCurrent()) return;
            const message = timedOut ? 'Loading this ticket timed out. Please try again.' : (err.message || 'Could not load this ticket.');
            body.innerHTML = `<div class="bd-empty">${esc(message)}</div>`;
            foot.innerHTML = '<button type="button" class="bd-chip" id="bdDrawerRetry">Retry details</button>';
            document.getElementById('bdDrawerRetry').addEventListener('click', () => openDrawer(ticketId, focusNote));
        } finally {
            clearTimeout(timeout);
            if (isCurrent()) body.setAttribute('aria-busy', 'false');
        }
    }

    function cancelDrawerRequest() {
        drawerRequest?.controller.abort();
        drawerRequest = null;
    }

    function closeDrawer(restore = true) {
        const drawer = document.getElementById('bdDrawer');
        if (!drawer.classList.contains('open')) return;
        cancelDrawerRequest();
        state.drawerTicketId = null;
        state.completedOpen = false;
        setOverlayOpen(drawer, false);
        document.getElementById('bdBackdrop').classList.remove('open');
        if (restore) restoreFocus(drawerReturnFocus, document.getElementById('bdCompletedBtn'));
        drawerReturnFocus = null;
    }

    // ---- Completed (Released) Quiet Drawer ----
    function openCompletedDrawer() {
        const drawer = document.getElementById('bdDrawer');
        if (!drawer.classList.contains('open')) drawerReturnFocus = rememberFocus();
        cancelDrawerRequest();
        state.drawerTicketId = null;
        state.completedOpen = true;
        renderCompletedDrawer();
        setOverlayOpen(drawer, true);
        document.getElementById('bdBackdrop').classList.add('open');
        document.getElementById('bdDrawerClose').focus({ preventScroll: true });
    }

    function renderCompletedDrawer() {
        const released = getFilteredTickets(true);
        const body = document.getElementById('bdDrawerBody');
        const savedFocus = body.contains(document.activeElement) ? rememberFocus() : null;
        document.getElementById('bdDrawerTitle').textContent = `Completed (${released.length})`;
        document.getElementById('bdDrawerSub').textContent = 'Released devices archived out of the active pipeline';
        document.getElementById('bdDrawerFoot').innerHTML = '';
        body.setAttribute('aria-busy', 'false');
        body.innerHTML = released.length === 0
            ? '<div class="bd-empty">No released tickets in this branch yet.</div>'
            : `<div class="d-flex flex-column gap-2">${released.map(TicketCard).join('')}</div>`;
        body.querySelectorAll('.bd-card').forEach(c => {
            c.addEventListener('click', () => openDrawer(parseInt(c.dataset.ticketId, 10)));
            c.addEventListener('keydown', event => {
                if (event.target === c && (event.key === 'Enter' || event.key === ' ')) {
                    event.preventDefault(); openDrawer(parseInt(c.dataset.ticketId, 10));
                }
            });
        });
        body.querySelectorAll('[data-quick-note]').forEach(button => {
            button.addEventListener('click', event => {
                event.stopPropagation(); openDrawer(Number(button.dataset.quickNote), true);
            });
        });
        if (savedFocus) restoreFocus(savedFocus, document.getElementById('bdDrawerClose'));
    }

    // ---- Command Palette (Cmd/Ctrl + K) ----
    function openPalette() {
        const wrap = document.getElementById('bdPaletteWrap');
        const inp = document.getElementById('bdPaletteInput');
        if (!wrap.classList.contains('open')) paletteReturnFocus = rememberFocus();
        setOverlayOpen(wrap, true);
        const drawer = document.getElementById('bdDrawer');
        if (drawer.classList.contains('open')) { drawer.inert = true; drawer.setAttribute('aria-hidden', 'true'); }
        inp.value = '';
        renderPalette('');
        inp.focus({ preventScroll: true });
    }

    function closePalette(restore = true) {
        const wrap = document.getElementById('bdPaletteWrap');
        if (!wrap.classList.contains('open')) return;
        setOverlayOpen(wrap, false);
        const drawer = document.getElementById('bdDrawer');
        if (drawer.classList.contains('open')) { drawer.inert = false; drawer.setAttribute('aria-hidden', 'false'); }
        if (restore) restoreFocus(paletteReturnFocus, document.getElementById('bdPaletteOpen'));
        paletteReturnFocus = null;
    }

    function setPaletteIndex(index, focus = false) {
        const buttons = [...document.querySelectorAll('#bdPaletteList [data-pal-idx]')];
        paletteIndex = buttons.length ? Math.max(0, Math.min(index, buttons.length - 1)) : -1;
        buttons.forEach((button, position) => button.classList.toggle('active', position === paletteIndex));
        if (focus && paletteIndex >= 0) buttons[paletteIndex].focus({ preventScroll: true });
        buttons[paletteIndex]?.scrollIntoView({ block: 'nearest' });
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
                    run: () => { closePalette(); state.focusedStage = st; state.tablePage = 1; render(); },
                });
            }
        });

        // Quick Actions
        const actions = [
            { text: 'Scan Ticket QR Code', run: () => window.dispatchEvent(new CustomEvent('rt:open-qr-scanner')) },
            { text: 'Toggle "Mine" filter', run: () => { state.mine = !state.mine; state.tablePage = 1; savePrefs(); render(); } },
            { text: 'Toggle "Needs action" filter', run: () => { state.needsAction = !state.needsAction; state.tablePage = 1; savePrefs(); render(); } },
            { text: 'Toggle "Overdue" filter', run: () => { state.overdue = !state.overdue; state.tablePage = 1; savePrefs(); render(); } },
            { text: 'Switch to Kanban view', run: () => { state.view = 'kanban'; state.tablePage = 1; render(); } },
            { text: 'Switch to Table view', run: () => { state.view = 'table'; state.tablePage = 1; render(); } },
            { text: 'Switch to Compact List view', run: () => { state.view = 'list'; state.tablePage = 1; render(); } },
            { text: 'Toggle Dark / Light theme', run: toggleTheme },
            { text: 'Refresh board now', run: () => refreshBoard({ manual: true }) },
            { text: 'Toggle fullscreen monitoring', run: toggleFullscreen },
        ];
        actions.forEach(a => {
            if (!q || a.text.toLowerCase().includes(q)) {
                items.push({ label: `<i class="bi bi-lightning me-2"></i>${esc(a.text)}`, meta: '<span class="small" style="color:var(--bd-ink-muted);">Action</span>', run: () => { closePalette(); a.run(); } });
            }
        });

        paletteItems = items.slice(0, 12);
        paletteIndex = paletteItems.length ? 0 : -1;
        list.innerHTML = paletteItems.length === 0
            ? '<div class="bd-empty">No matching tickets or commands.</div>'
            : paletteItems.map((it, idx) => `<button type="button" class="bd-palette-item ${idx === 0 ? 'active' : ''}" data-pal-idx="${idx}"><span>${it.label}</span><span>${it.meta}</span></button>`).join('');

        list.querySelectorAll('[data-pal-idx]').forEach(btn => {
            btn.addEventListener('click', () => paletteItems[parseInt(btn.dataset.palIdx, 10)]?.run());
            btn.addEventListener('focus', () => setPaletteIndex(Number(btn.dataset.palIdx)));
        });
    }

    // ---- Theme Toggle ----
    async function toggleTheme() {
        const isDark = ['tide', 'ember', 'forest'].includes(document.documentElement.dataset.theme);
        try {
            await window.RTSettings.save({ theme: isDark ? 'slate' : 'tide' });
        } catch {
            window.RTAlerts?.toastWarning('Could not confirm the theme setting');
        }
    }

    // ---- Incremental feed: validate before committing any cache or visible rows ----
    function decodeFeed(next) {
        if (!next || typeof next !== 'object' || !Array.isArray(next.stages) || !next.stages.some(stage => stage !== 'Released')
            || next.stages.some(stage => typeof stage !== 'string') || !Array.isArray(next.device_types) || next.device_types.some(type => typeof type !== 'string')
            || !['admin', 'cashier', 'technician'].includes(next.role) || !Number.isInteger(next.user_id) || next.user_id < 1) {
            throw new Error('The server returned an invalid board response.');
        }
        let nextBlocks = [], nextDigest = '', nextReady = false;
        let tickets;
        if (Object.prototype.hasOwnProperty.call(next, 'blocks')) {
            if (!Array.isArray(next.blocks) || typeof next.digest !== 'string' || next.digest.length > DIGEST_LENGTH * MAX_BLOCKS
                || next.digest.length % DIGEST_LENGTH !== 0 || !/^[a-f0-9]*$/.test(next.digest)) {
                throw new Error('The board update was incomplete. A full refresh will be requested.');
            }
            nextDigest = next.digest;
            const count = nextDigest.length / DIGEST_LENGTH;
            nextBlocks = Array.from({ length: count }, (_, index) => snapshotReady
                && digest.slice(index * DIGEST_LENGTH, (index + 1) * DIGEST_LENGTH) === nextDigest.slice(index * DIGEST_LENGTH, (index + 1) * DIGEST_LENGTH)
                ? blocks[index] : undefined);
            const received = new Set();
            for (const block of next.blocks) {
                if (!Array.isArray(block) || block.length !== 2) throw new Error('Invalid board block.');
                const [index, rows] = block;
                if (!Number.isInteger(index) || index < 0 || index >= count || received.has(index) || !Array.isArray(rows)) throw new Error('Invalid board block.');
                received.add(index);
                nextBlocks[index] = rows;
            }
            if (nextBlocks.some((rows, index) => !Array.isArray(rows) || !rows.length || rows.length > BLOCK_SIZE || (index < count - 1 && rows.length !== BLOCK_SIZE))) {
                throw new Error('The board update is missing tickets. A full refresh will be requested.');
            }
            tickets = nextBlocks.flat();
            nextReady = true;
        } else if (Array.isArray(next.tickets)) {
            tickets = next.tickets;
        } else {
            throw new Error('The server did not return board tickets.');
        }
        const seen = new Set();
        for (const ticket of tickets) {
            if (!ticket || !Number.isInteger(ticket.id) || ticket.id < 1 || seen.has(ticket.id)
                || typeof ticket.status !== 'string' || !Array.isArray(ticket.allowed_next_statuses)) {
                throw new Error('The server returned invalid board tickets.');
            }
            seen.add(ticket.id);
        }
        const payload = { ...next, tickets: tickets.map(ticket => ({ ...ticket, allowed_next_statuses: [...ticket.allowed_next_statuses] })) };
        delete payload.blocks;
        delete payload.digest;
        return { payload, blocks: nextBlocks, digest: nextDigest, ready: nextReady };
    }

    function metadataSignature(payload) {
        const { tickets, server_time, ...metadata } = payload;
        return JSON.stringify(metadata);
    }

    // Only one feed request runs at a time; local writes invalidate earlier responses.
    function refreshBoard({ manual = false } = {}) {
        if (document.hidden || (!manual && state.syncPaused) || pendingTickets.size) return Promise.resolve();
        if (refreshJob) {
            if (manual) refreshJob.manual = true;
            return refreshJob.promise;
        }
        const job = { controller: new AbortController(), revision, manual, timedOut: false };
        refreshJob = job;
        const timeout = setTimeout(() => { job.timedOut = true; job.controller.abort(); }, 15000);
        updateSyncLabel();
        job.promise = (async () => {
            try {
                const branch = state.payload.selected_branch;
                const url = API_BASE + '/tickets' + (branch ? '?branch_id=' + encodeURIComponent(branch) : '');
                const response = await fetch(url, {
                    signal: job.controller.signal, cache: 'no-store',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-Board-Blocks': digest || 'initial' },
                });
                if (!response.ok) throw new Error(response.status === 401 || response.status === 403
                    ? 'Your session or board access changed. Reload the page to continue.'
                    : `Refresh failed (HTTP ${response.status}).`);
                const raw = await response.json();
                if (refreshJob !== job || job.revision !== revision || document.hidden || (state.syncPaused && !job.manual)) return;
                const next = decodeFeed(raw);
                const previous = state.payload;
                const changed = metadataSignature(previous) !== metadataSignature(next.payload)
                    || (snapshotReady && next.ready ? next.digest !== digest : JSON.stringify(previous.tickets) !== JSON.stringify(next.payload.tickets));
                const scopeChanged = previous.user_id !== next.payload.user_id || previous.role !== next.payload.role || previous.selected_branch !== next.payload.selected_branch;
                const selectedStage = getActiveStages()[state.stageIndex];
                blocks = next.blocks;
                digest = next.digest;
                snapshotReady = next.ready;
                state.payload = next.payload; // Metadata is authoritative even when every row block is unchanged.
                if (selectedStage) {
                    const index = getActiveStages().indexOf(selectedStage);
                    state.stageIndex = index >= 0 ? index : null;
                }
                if (state.focusedStage && !getActiveStages().includes(state.focusedStage)) state.focusedStage = null;
                if (scopeChanged) {
                    closePalette(false);
                    closeDrawer(false);
                    setBoardStatus('Board scope or account permissions changed. The current authorized tickets are shown.', 'scope');
                } else if (state.drawerTicketId && !state.payload.tickets.some(ticket => ticket.id === state.drawerTicketId)) {
                    closeDrawer();
                    setBoardStatus('That ticket is no longer available in this board.', 'scope');
                }
                if (changed) {
                    render();
                    if (state.completedOpen) renderCompletedDrawer();
                    if (document.getElementById('bdPaletteWrap').classList.contains('open')) {
                        const focusResult = document.activeElement?.hasAttribute('data-pal-idx');
                        const index = paletteIndex;
                        renderPalette(document.getElementById('bdPaletteInput').value);
                        setPaletteIndex(index, focusResult);
                    }
                }
                state.lastSyncAt = Date.now();
                state.syncError = '';
                if (boardStatusKind === 'sync') setBoardStatus('');
            } catch (error) {
                if (refreshJob !== job || job.revision !== revision || document.hidden) return;
                resetFeedSnapshot();
                state.syncError = job.timedOut ? 'The board refresh timed out.' : (error.message || 'The board could not refresh.');
                setBoardStatus(`${state.syncError} Showing the last successful update. Use Refresh now to retry.`, 'sync');
            } finally {
                clearTimeout(timeout);
                if (refreshJob === job) refreshJob = null;
                updateSyncLabel();
            }
        })();
        return job.promise;
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) cancelRefresh();
        else refreshBoard();
        updateSyncLabel();
    });

    function updateSyncLabel() {
        const sec = Math.max(0, Math.floor((Date.now() - state.lastSyncAt) / 1000));
        const lastUpdate = sec < 15 ? 'Updated just now' : `Updated ${sec < 60 ? sec + 's' : Math.floor(sec / 60) + 'm'} ago`;
        root.dataset.syncState = refreshJob || pendingTickets.size ? 'loading' : (state.syncError ? 'stale' : (state.syncPaused || document.hidden ? 'paused' : 'live'));
        const el = document.getElementById('bdSyncText');
        if (el) el.textContent = pendingTickets.size ? 'Saving ticket changes…' : (refreshJob ? 'Refreshing…'
            : state.syncError ? `Update unavailable · ${lastUpdate}`
            : state.syncPaused ? `Auto-refresh paused · ${lastUpdate}`
            : document.hidden ? `Tab hidden · ${lastUpdate}` : lastUpdate);
        const refresh = document.getElementById('bdRefreshBtn');
        if (refresh) {
            refresh.disabled = Boolean(refreshJob) || pendingTickets.size > 0;
            refresh.setAttribute('aria-busy', String(Boolean(refreshJob)));
        }
        const pause = document.getElementById('bdPauseBtn');
        if (pause) {
            pause.setAttribute('aria-pressed', String(state.syncPaused));
            pause.innerHTML = state.syncPaused ? '<i class="bi bi-play-circle" aria-hidden="true"></i> Resume updates' : '<i class="bi bi-pause-circle" aria-hidden="true"></i> Pause updates';
        }
    }

    function syncFullscreen() {
        const fullscreen = document.fullscreenElement === document.documentElement;
        document.body.classList.toggle('bd-monitoring', fullscreen);
        const button = document.getElementById('bdFullscreenBtn');
        if (button) {
            button.setAttribute('aria-pressed', String(fullscreen));
            button.disabled = fullscreenPending;
            button.innerHTML = fullscreen ? '<i class="bi bi-fullscreen-exit" aria-hidden="true"></i> Exit fullscreen' : '<i class="bi bi-fullscreen" aria-hidden="true"></i> Fullscreen';
        }
    }

    async function toggleFullscreen() {
        if (fullscreenPending) return;
        fullscreenPending = true;
        syncFullscreen();
        try {
            if (document.fullscreenElement === document.documentElement) await document.exitFullscreen();
            else {
                if (!document.documentElement.requestFullscreen) throw new Error('Fullscreen is not supported in this browser.');
                await document.documentElement.requestFullscreen();
            }
            if (boardStatusKind === 'fullscreen') setBoardStatus('');
        } catch (error) {
            setBoardStatus(error.message === 'Fullscreen is not supported in this browser.' ? error.message
                : 'The browser could not change fullscreen mode. You can continue using the board here.', 'fullscreen');
        } finally {
            fullscreenPending = false;
            syncFullscreen();
        }
    }
    document.addEventListener('fullscreenchange', syncFullscreen);

    function render() {
        syncControls();
        renderMain();
        renderSummary();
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
        sortSel.addEventListener('change', () => { state.sort = sortSel.value; state.tablePage = 1; render(); });
    }

    document.getElementById('bdSearchInput')?.addEventListener('input', event => {
        state.search = event.target.value;
        state.tablePage = 1;
        render();
    });
    document.getElementById('bdPageSizeSelect')?.addEventListener('change', event => {
        const size = Number(event.target.value);
        if (![8, 10, 25, 50].includes(size)) return;
        state.pageSize = size;
        state.tablePage = 1;
        render();
    });
    document.getElementById('bdClearFilters')?.addEventListener('click', () => {
        state.search = '';
        state.mine = false;
        state.needsAction = false;
        state.overdue = false;
        state.deviceType = '';
        state.focusedStage = null;
        state.tablePage = 1;
        savePrefs();
        if (boardStatusKind === 'filter') setBoardStatus('');
        render();
        document.getElementById('bdSearchInput')?.focus();
    });
    document.getElementById('bdBranchSelect')?.addEventListener('change', event => {
        if (state.payload.role !== 'admin') return;
        const url = new URL(window.location.href);
        if (event.target.value) url.searchParams.set('branch_id', event.target.value);
        else url.searchParams.delete('branch_id');
        window.location.assign(url.href);
    });
    document.getElementById('bdRefreshBtn')?.addEventListener('click', () => refreshBoard({ manual: true }));
    document.getElementById('bdPauseBtn')?.addEventListener('click', () => {
        state.syncPaused = !state.syncPaused;
        if (state.syncPaused) cancelRefresh();
        else refreshBoard();
        updateSyncLabel();
    });
    document.getElementById('bdFullscreenBtn')?.addEventListener('click', toggleFullscreen);

    document.getElementById('bdCompletedBtn')?.addEventListener('click', openCompletedDrawer);
    document.getElementById('bdDrawerClose')?.addEventListener('click', closeDrawer);
    document.getElementById('bdBackdrop')?.addEventListener('click', closeDrawer);
    document.getElementById('bdPaletteOpen')?.addEventListener('click', openPalette);
    document.getElementById('bdPaletteClose')?.addEventListener('click', closePalette);
    window.addEventListener('rt:open-palette', openPalette);
    document.getElementById('bdThemeToggle')?.addEventListener('click', toggleTheme);
    document.getElementById('bdPaletteWrap')?.addEventListener('click', e => { if (e.target.id === 'bdPaletteWrap') closePalette(); });
    document.getElementById('bdPaletteInput')?.addEventListener('input', e => renderPalette(e.target.value));

    document.addEventListener('keydown', e => {
        if (document.querySelector('.swal2-popup:not(.swal2-toast)')) return;
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            openPalette();
            return;
        }
        const overlay = activeOverlay();
        if (e.key === 'Escape') {
            if (overlay?.id === 'bdPaletteWrap') { e.preventDefault(); closePalette(); }
            else if (overlay?.id === 'bdDrawer') { e.preventDefault(); closeDrawer(); }
            return;
        }
        if (overlay) {
            if (e.key === 'Tab') trapOverlayFocus(e, overlay);
            if (overlay.id === 'bdPaletteWrap') {
                const inSearch = document.activeElement?.id === 'bdPaletteInput';
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    const index = inSearch ? (e.key === 'ArrowDown' ? 0 : paletteItems.length - 1) : paletteIndex + (e.key === 'ArrowDown' ? 1 : -1);
                    setPaletteIndex(index, true);
                } else if (inSearch && e.key === 'Enter') {
                    e.preventDefault(); paletteItems[paletteIndex]?.run();
                } else if (!inSearch && (e.key === 'Home' || e.key === 'End')) {
                    e.preventDefault(); setPaletteIndex(e.key === 'Home' ? 0 : paletteItems.length - 1, true);
                }
            }
            return;
        }
        // Arrow-assisted category switching in Kanban mode
        if (state.view === 'kanban' && !e.altKey && !e.ctrlKey && !e.metaKey && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) {
            const tag = (document.activeElement?.tagName || '').toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select' || document.activeElement?.isContentEditable) return;
            const focusedTab = document.activeElement?.hasAttribute('data-stage-tab');
            e.preventDefault();
            stepStage(e.key === 'ArrowRight' ? 1 : -1);
            if (focusedTab) document.querySelector(`#bdStageNav [data-stage-tab="${state.stageIndex}"]`)?.focus({ preventScroll: true });
        } else if (state.view === 'kanban' && document.activeElement?.hasAttribute('data-stage-tab') && (e.key === 'Home' || e.key === 'End')) {
            e.preventDefault();
            selectStageByIndex(e.key === 'Home' ? 0 : getActiveStages().length - 1);
            document.querySelector(`#bdStageNav [data-stage-tab="${state.stageIndex}"]`)?.focus({ preventScroll: true });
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
    window.addEventListener('rt:settings-changed', ({ detail: { previous, preferences } }) => {
        const boardFields = {
            board_view: 'view',
            board_sort: 'sort',
            page_size: 'pageSize',
            mine_default: 'mine',
        };
        let changed = false;
        for (const [preference, field] of Object.entries(boardFields)) {
            if (previous[preference] === preferences[preference]) continue;
            state[field] = preferences[preference];
            changed = true;
        }
        if (!changed) return;
        if (previous.mine_default !== preferences.mine_default) savePrefs();
        if (sortSel) sortSel.value = state.sort;
        state.tablePage = 1;
        render();
    });

    // Initial render & background refresh
    setOverlayOpen(document.getElementById('bdDrawer'), false);
    setOverlayOpen(document.getElementById('bdPaletteWrap'), false);
    render();
    updateSyncLabel();
    syncFullscreen();
    setInterval(refreshBoard, 30000);
    setInterval(updateSyncLabel, 10000);
})();
