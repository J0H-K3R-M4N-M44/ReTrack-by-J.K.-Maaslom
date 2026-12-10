/**
 * RepairTrack Role-Aware Interactive Guided Tour Engine
 * Zero external dependencies. Supports spotlight highlighting, keyboard nav (Esc/Left/Right),
 * role-specific step scripts (customer, cashier, technician, admin), and persistence.
 */
(function () {
    const boot = window.__RT_TOUR_BOOT__ || {};
    const role = boot.role || 'customer';

    const TOURS = {
        customer: [
            {
                selector: '#rtTopBar .rt-tb-brand',
                title: 'Welcome to RepairTrack',
                body: 'Track your device repair from counter check-in to pickup or courier delivery without creating an account.',
            },
            {
                selector: '#tracker-card',
                title: 'Private Code + 4-Digit PIN',
                body: 'Enter the 5-character Ticket Code printed on your intake slip and the last 4 digits of your contact number (or scan your slip QR code). After 5 wrong tries, access locks for 15 minutes.',
            },
            {
                selector: '#how-it-works',
                title: '4 Transparent Repair Stages',
                body: '1) Check-In & QR Slip → 2) Itemized Quote & Optional Upgrade Toggles → 3) Timestamped Bench Repair & Live Chat → 4) Verified Payment & Official A4 E-Receipt.',
            },
            {
                selector: '#prepare',
                title: 'Before Your Branch Visit',
                body: 'Back up your data, note your PIN or disable Find My/FRP locks if safe, and bring chargers for laptop power issues.',
            },
            {
                selector: '#faq',
                title: 'Interactive Role Guide & FAQs',
                body: 'Check answers on quote expiration, diagnostic fees, and warranty — or open the Customer & Staff Guide anytime.',
            },
        ],
        cashier: [
            {
                selector: '#rtTopBar .rt-tb-brand',
                title: 'Cashier Workspace Overview',
                body: 'Your TopBar stays pinned at the top. Even if you hide your primary tab in Settings, clicking the RepairTrack logo always returns you to Cash Desk.',
            },
            {
                selector: '#rtTbNavList',
                title: 'Your Role Navigation',
                body: 'Switch quickly between Cash Desk, New Intake, the Status Board, Supplies (Price Lookup), and Catalog. You can hide or reorder any of these in Account & Tab Settings.',
            },
            {
                selector: '[data-open-qr-scanner]',
                title: 'Instant Ticket QR Scanner',
                body: 'Scan any customer slip QR code with your camera (native BarcodeDetector + offline jsQR fallback) to jump straight to that ticket.',
            },
            {
                selector: '#rtTbNavList a[href*="/supplies"]',
                title: 'Supplies Price Lookup',
                body: 'Look up exact selling prices and live branch availability for walk-in inquiries, and compare technician final receipt prices against catalog prices during billing.',
            },
            {
                selector: '.rt-tb-user-btn',
                title: 'Account, Password & Tab Settings',
                body: 'Open your User Menu anytime to rename your display name, change your password, customize navigation tabs, or switch themes.',
            },
        ],
        technician: [
            {
                selector: '#rtTopBar .rt-tb-brand',
                title: 'Technician Bench Tour',
                body: 'Manage assigned device repairs from diagnosis to final receipt. Click the RepairTrack logo anytime to jump back to My Bench.',
            },
            {
                selector: '#rtTbNavList a[href*="/board"]',
                title: 'Clickable & Arrow-Assisted Kanban Board',
                body: 'Browse all repair stages without horizontal scrolling — click any category tab or press Left/Right arrow keys to switch stages, or drag cards to advance tickets.',
            },
            {
                selector: '#rtTbNavList a[href*="/supplies"]',
                title: 'Model-Matched Supplies & Bulk Requests',
                body: 'When building quotes or final receipts, only parts compatible with that ticket’s exact model appear. Choose "Other" or click any out-of-stock item to request a single or bulk restock directly from Admin.',
            },
            {
                selector: '[data-open-qr-scanner]',
                title: 'Bench QR Scanner & Live Customer Chat',
                body: 'Scan device tags to open tickets fast, record repair start timestamps, post visible progress notes, and message customers with 5-second live sync.',
            },
            {
                selector: '.rt-tb-user-btn',
                title: 'Personalize Your Workspace',
                body: 'Visit Account & Tab Settings from the User Menu to change your password, update contact info, or hide/reorder TopBar tabs.',
            },
        ],
        admin: [
            {
                selector: '#rtTopBar .rt-tb-brand',
                title: 'Admin Operations Tour',
                body: 'You have full cross-branch oversight across KPI analytics, quote validation, supply procurement, branches, staff accounts, and the audit log.',
            },
            {
                selector: '#rtTbBranchWrap, .rt-tb-branch-badge',
                title: 'Multi-Branch Switcher',
                body: 'Switch between All Branches (HQ), Manila Main, or Cebu City instantly when viewing the Status Board or Supplies.',
            },
            {
                selector: '#rtTbNavList a[href*="/supplies"]',
                title: 'Supplies, Approvals & Stock-In Invoicing',
                body: 'Approve technician special-order or bulk restock requests, record Supplier Stock-In Invoices (which auto-create missing SKUs), and review the immutable stock movement ledger.',
            },
            {
                selector: '#rtTbNavList a[href*="/admin/quotes"]',
                title: 'Quote Validation & Release Control',
                body: 'Approve technician quotes before customers see them (or return with remarks), assign release handlers, export invoice CSVs, and audit QR & stock events.',
            },
            {
                selector: '.rt-tb-user-btn',
                title: 'Staff Account & Tab Settings',
                body: 'Click your User Menu → Account & Tab Settings to change your password, rename your profile, or hide/reorder any TopBar tabs.',
            },
        ],
    };

    let backdrop, spotlight, popover;
    let steps = [];
    let index = 0;
    let active = false;

    function ensureDom() {
        if (backdrop) return;
        backdrop = document.createElement('div');
        backdrop.className = 'rt-tour-backdrop';

        spotlight = document.createElement('div');
        spotlight.className = 'rt-tour-spotlight';

        popover = document.createElement('div');
        popover.className = 'rt-tour-popover';
        popover.setAttribute('role', 'dialog');
        popover.setAttribute('aria-modal', 'true');
        popover.setAttribute('aria-label', 'Interactive Guided Tour');

        document.body.appendChild(backdrop);
        document.body.appendChild(spotlight);
        document.body.appendChild(popover);
    }

    function positionStep(step) {
        let target = null;
        if (step.selector) {
            const el = document.querySelector(step.selector);
            if (el && el.offsetParent !== null) {
                target = el;
            }
        }

        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' });
            const rect = target.getBoundingClientRect();
            const pad = 6;
            spotlight.style.top = Math.max(4, rect.top - pad) + 'px';
            spotlight.style.left = Math.max(4, rect.left - pad) + 'px';
            spotlight.style.width = (rect.width + pad * 2) + 'px';
            spotlight.style.height = (rect.height + pad * 2) + 'px';
            spotlight.classList.add('open');
            backdrop.classList.remove('open');

            // Position popover cleanly near target without overflowing viewport
            popover.classList.add('open');
            const pRect = popover.getBoundingClientRect();
            const vw = window.innerWidth;
            const vh = window.innerHeight;

            let top = rect.bottom + 14;
            if (top + pRect.height > vh - 12) {
                top = Math.max(12, rect.top - pRect.height - 14);
            }
            let left = Math.min(Math.max(12, rect.left), vw - pRect.width - 12);

            popover.style.transform = '';
            popover.style.top = top + 'px';
            popover.style.left = left + 'px';
        } else {
            spotlight.classList.remove('open');
            backdrop.classList.add('open');
            popover.classList.add('open');
            popover.style.top = '50%';
            popover.style.left = '50%';
            popover.style.transform = 'translate(-50%, -50%)';
        }
    }

    function esc(str) {
        const d = document.createElement('div');
        d.textContent = str == null ? '' : String(str);
        return d.innerHTML;
    }

    function renderStep() {
        const step = steps[index];
        if (!step) return closeTour(true);

        const isLast = index === steps.length - 1;
        popover.innerHTML = `
            <div class="d-flex justify-content-between align-items-center">
                <span class="rt-tour-step">Step ${index + 1} of ${steps.length} · ${esc(role)}</span>
                <button type="button" class="btn-close btn-sm" id="rtTourCloseBtn" aria-label="Skip tour"></button>
            </div>
            <div class="rt-tour-title">${esc(step.title)}</div>
            <div class="rt-tour-body">${esc(step.body)}</div>
            <div class="rt-tour-foot">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="rtTourSkipBtn">Skip</button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="rtTourPrevBtn" ${index === 0 ? 'disabled' : ''}>Back</button>
                    <button type="button" class="btn btn-sm btn-primary fw-semibold" id="rtTourNextBtn">${isLast ? 'Finish Tour' : 'Next'}</button>
                </div>
            </div>
        `;

        positionStep(step);
        setTimeout(() => positionStep(step), 220);

        document.getElementById('rtTourCloseBtn')?.addEventListener('click', () => closeTour(false));
        document.getElementById('rtTourSkipBtn')?.addEventListener('click', () => closeTour(false));
        document.getElementById('rtTourPrevBtn')?.addEventListener('click', () => {
            if (index > 0) { index--; renderStep(); }
        });
        document.getElementById('rtTourNextBtn')?.addEventListener('click', () => {
            if (isLast) closeTour(true);
            else { index++; renderStep(); }
        });
    }

    function startTour(customRole = null) {
        const targetRole = customRole && TOURS[customRole] ? customRole : (TOURS[role] ? role : 'customer');
        steps = TOURS[targetRole];
        index = 0;
        active = true;
        ensureDom();
        renderStep();
    }

    async function closeTour(completed) {
        active = false;
        if (backdrop) backdrop.classList.remove('open');
        if (spotlight) spotlight.classList.remove('open');
        if (popover) popover.classList.remove('open');

        try {
            localStorage.setItem('rt_tour_seen_' + role, '1');
        } catch {}

        if (completed && boot.completeUrl && boot.csrf && role !== 'customer') {
            try {
                await fetch(boot.completeUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': boot.csrf },
                    body: new URLSearchParams({ _csrf: boot.csrf }).toString(),
                });
            } catch {}
        }
        if (completed && window.RTAlerts) {
            RTAlerts.toastSuccess('Interactive tour completed! Replay anytime from User Menu → Start Guided Tour.');
        }
    }

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-start-tour]');
        if (trigger) {
            e.preventDefault();
            const overrideRole = trigger.getAttribute('data-tour-role') || null;
            startTour(overrideRole);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (!active) return;
        if (e.key === 'Escape') closeTour(false);
        else if (e.key === 'ArrowRight') {
            if (index < steps.length - 1) { index++; renderStep(); }
            else closeTour(true);
        } else if (e.key === 'ArrowLeft') {
            if (index > 0) { index--; renderStep(); }
        }
    });

    window.addEventListener('resize', () => {
        if (active && steps[index]) positionStep(steps[index]);
    });

    window.RTTour = { start: startTour, close: () => closeTour(false) };
})();
