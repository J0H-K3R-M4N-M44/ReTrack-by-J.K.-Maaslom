/**
 * RepairTrack TopBar Controller
 * - ResizeObserver Priority+ overflow manager (moves excess links into MoreMenu)
 * - Accessible dropdown menus (UserMenu, BranchSwitcher, MoreMenu)
 * - MobileDrawer with focus trap, Esc, backdrop & route close
 * - Global Cmd/Ctrl+K search trigger
 */
(function () {
    const header = document.getElementById('rtTopBar');
    if (!header) return;

    // ---- 1. Accessible Dropdown Menus ----
    const dropdowns = Array.from(header.querySelectorAll('[data-tb-dropdown]'));

    function closeAllDropdowns(except = null) {
        dropdowns.forEach(dd => {
            if (dd === except) return;
            const btn = dd.querySelector('[data-tb-trigger]');
            const menu = dd.querySelector('[data-tb-menu]');
            if (btn) btn.setAttribute('aria-expanded', 'false');
            if (menu) menu.classList.remove('open');
        });
    }

    dropdowns.forEach(dd => {
        const btn = dd.querySelector('[data-tb-trigger]');
        const menu = dd.querySelector('[data-tb-menu]');
        if (!btn || !menu) return;

        btn.addEventListener('click', e => {
            e.stopPropagation();
            const willOpen = !menu.classList.contains('open');
            closeAllDropdowns(dd);
            btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            menu.classList.toggle('open', willOpen);
            if (willOpen) {
                const firstItem = menu.querySelector('a, button');
                if (firstItem) firstItem.focus();
            }
        });
    });

    document.addEventListener('click', () => closeAllDropdowns());
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            closeAllDropdowns();
            closeDrawer();
        }
    });

    // ---- 2. Priority+ Overflow Manager (ResizeObserver) ----
    const navWrap = document.getElementById('rtTbNav');
    const navList = document.getElementById('rtTbNavList');
    const moreWrap = document.getElementById('rtTbMoreWrap');
    const moreMenu = document.getElementById('rtTbMoreMenu');

    function updatePriorityPlus() {
        if (!navWrap || !navList || !moreWrap || !moreMenu) return;

        // Skip on mobile (<768px) where nav is inside drawer
        if (window.innerWidth < 768) return;

        const items = Array.from(navList.querySelectorAll('.rt-tb-nav-item'));
        if (items.length === 0) return;

        // Reset all items to visible first so we can measure natural widths
        items.forEach(li => li.classList.remove('is-overflowed'));
        moreWrap.style.display = 'none';
        moreMenu.innerHTML = '';

        // Laptop cap (1024-1279px): cap primary visible links at 5 max for clean breathing room
        const maxVisibleCap = (window.innerWidth >= 1024 && window.innerWidth < 1280) ? 5 : items.length;
        const availableWidth = navWrap.clientWidth - 12;
        const moreReserve = 86;

        let usedWidth = 0;
        const overflowed = [];

        items.forEach((li, idx) => {
            const w = li.getBoundingClientRect().width + 4;
            const exceedsCap = idx >= maxVisibleCap;
            const remainingItems = items.length - idx - 1;
            const reserve = (overflowed.length > 0 || exceedsCap || remainingItems > 0) ? moreReserve : 0;

            if (exceedsCap || (usedWidth + w > availableWidth - reserve && idx > 0)) {
                overflowed.push(li);
            } else {
                usedWidth += w;
            }
        });

        if (overflowed.length > 0) {
            overflowed.forEach(li => {
                li.classList.add('is-overflowed');
                const a = li.querySelector('a');
                if (a) {
                    const clone = document.createElement('a');
                    clone.href = a.href;
                    clone.className = 'rt-tb-menu-item';
                    clone.setAttribute('role', 'menuitem');
                    if (a.getAttribute('aria-current') === 'page') {
                        clone.setAttribute('aria-current', 'page');
                    }
                    const iconHtml = a.querySelector('i') ? a.querySelector('i').outerHTML : '';
                    const label = a.dataset.label || a.textContent.trim();
                    clone.innerHTML = `${iconHtml}<span>${label}</span>`;
                    moreMenu.appendChild(clone);
                }
            });
            moreWrap.style.display = '';
        }
    }

    if (navWrap && typeof ResizeObserver !== 'undefined') {
        const ro = new ResizeObserver(() => requestAnimationFrame(updatePriorityPlus));
        ro.observe(header);
        ro.observe(navWrap);
    }
    window.addEventListener('resize', () => requestAnimationFrame(updatePriorityPlus));
    requestAnimationFrame(updatePriorityPlus);

    // ---- 3. Mobile Drawer with Focus Trap ----
    const hamburger = document.getElementById('rtTbHamburger');
    const mobileMenu = document.querySelector('[data-mobile-menu]');
    const drawer = document.getElementById('rtMobileDrawer');
    const backdrop = document.getElementById('rtDrawerBackdrop');
    const drawerClose = document.getElementById('rtMobileDrawerClose');
    let previousFocus = null;

    function openDrawer() {
        if (!drawer || !backdrop) return;
        previousFocus = document.activeElement;
        drawer.classList.add('open');
        backdrop.classList.add('open');
        drawer.setAttribute('aria-hidden', 'false');
        for (const trigger of [hamburger, mobileMenu]) trigger?.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
        const firstFocusable = drawer.querySelector('button, a, select');
        if (firstFocusable) firstFocusable.focus();
    }

    function closeDrawer() {
        if (!drawer || !backdrop || !drawer.classList.contains('open')) return;
        drawer.classList.remove('open');
        backdrop.classList.remove('open');
        drawer.setAttribute('aria-hidden', 'true');
        for (const trigger of [hamburger, mobileMenu]) trigger?.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
        if (previousFocus && typeof previousFocus.focus === 'function') {
            previousFocus.focus();
        }
    }

    hamburger?.addEventListener('click', openDrawer);
    mobileMenu?.addEventListener('click', openDrawer);
    if (drawerClose) drawerClose.addEventListener('click', closeDrawer);
    if (backdrop) backdrop.addEventListener('click', closeDrawer);

    if (drawer) {
        // Close on nav link click
        drawer.querySelectorAll('a').forEach(a => a.addEventListener('click', closeDrawer));

        // Trap focus inside open drawer
        drawer.addEventListener('keydown', e => {
            if (e.key !== 'Tab') return;
            const focusables = Array.from(drawer.querySelectorAll('a[href], button:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])'));
            if (focusables.length === 0) return;
            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        });
    }

    // ---- 4. Global Search Trigger (Cmd/Ctrl + K) ----
    const searchBtn = document.getElementById('rtTbSearchBtn');
    function triggerGlobalSearch() {
        if (document.getElementById('rtBoardApp')) {
            window.dispatchEvent(new CustomEvent('rt:open-palette'));
            return;
        }
        const fallbackUrl = searchBtn?.dataset.searchUrl;
        if (fallbackUrl) {
            window.location.href = fallbackUrl;
        }
    }
    if (searchBtn) {
        searchBtn.addEventListener('click', triggerGlobalSearch);
    }

    // ---- 5. Global Workspace Settings (UserMenu -> Settings) ----
    const settingsModal = document.getElementById('rtSettingsModal');
    const settingsForm = document.getElementById('rtSettingsForm');
    if (settingsForm) {
        const settings = window.RTSettings;
        const fields = settingsForm.elements;
        const modalBody = settingsForm.querySelector('.modal-body');
        const error = document.getElementById('rtSettingsError');
        const submit = settingsForm.querySelector('[type="submit"]');
        const options = settingsForm.querySelectorAll('[data-theme-pick], [data-accent-pick]');
        let initial;

        const read = () => ({
            theme: fields.theme.value,
            accent: fields.accent.value,
            density: fields.density.value,
            typography: fields.typography.value,
            board_view: fields.board_view.value,
            board_sort: fields.board_sort.value,
            page_size: Number(fields.page_size.value),
            mine_default: fields.mine_default.checked,
        });

        function updateButtons() {
            options.forEach(button => {
                const { themePick, accentPick } = button.dataset;
                const active = themePick !== undefined
                    ? themePick === fields.theme.value
                    : accentPick === fields.accent.value;
                button.classList.toggle('active', active);
                button.setAttribute('aria-pressed', String(active));
            });
        }

        function preview() {
            updateButtons();
            settings.apply({ ...settings.get(), ...read() });
        }

        options.forEach(button => {
            button.addEventListener('click', () => {
                const { themePick, accentPick } = button.dataset;
                if (themePick !== undefined) fields.theme.value = themePick;
                else fields.accent.value = accentPick;
                preview();
            });
        });
        fields.density.addEventListener('change', preview);
        fields.typography.addEventListener('change', preview);

        document.querySelectorAll('[data-open-settings]').forEach(button => {
            button.addEventListener('click', () => {
                closeAllDropdowns();
                closeDrawer();
                initial = settings.get();
                for (const name of Object.keys(read())) {
                    if (name === 'mine_default') fields[name].checked = initial[name];
                    else fields[name].value = initial[name];
                }
                error.hidden = true;
                updateButtons();
                bootstrap.Modal.getOrCreateInstance(settingsModal).show();
            });
        });

        settingsModal.addEventListener('hide.bs.modal', event => {
            if (submit.disabled) event.preventDefault();
            else settings.apply();
        });
        settingsForm.addEventListener('submit', async event => {
            event.preventDefault();
            if (submit.disabled) return;
            const patch = Object.fromEntries(Object.entries(read()).filter(([name, value]) => value !== initial[name]));
            error.hidden = true;
            submit.disabled = true;
            modalBody.inert = true;
            settingsForm.setAttribute('aria-busy', 'true');
            try {
                await settings.save(patch);
            } catch {
                settings.apply();
                error.hidden = false;
                return;
            } finally {
                modalBody.inert = false;
                if (!error.hidden) error.focus();
                submit.disabled = false;
                settingsForm.removeAttribute('aria-busy');
            }
            bootstrap.Modal.getOrCreateInstance(settingsModal).hide();
            if (Object.keys(patch).length) window.RTAlerts?.toastSuccess('Settings saved');
        });
    }

    // ---- 6. Smooth Navigation Progress Bar & Global Keyboard Shortcuts (g+b / g+d / g+c / g+i) ----
    const navBar = document.getElementById('rtNavProgress');
    function showNavProgress() {
        if (navBar) navBar.classList.add('is-active');
    }
    document.querySelectorAll('a[href]').forEach(a => {
        a.addEventListener('click', e => {
            if (e.metaKey || e.ctrlKey || e.shiftKey || a.target === '_blank') return;
            const href = a.getAttribute('href') || '';
            if (href && !href.startsWith('#') && !href.startsWith('javascript:')) {
                showNavProgress();
            }
        });
    });

    let gPressedAt = 0;
    document.addEventListener('keydown', e => {
        const tag = (e.target?.tagName || '').toLowerCase();
        if (tag === 'input' || tag === 'textarea' || tag === 'select' || e.target?.isContentEditable) return;
        if (e.metaKey || e.ctrlKey || e.altKey) return;

        const key = e.key.toLowerCase();
        if (key === 'g') {
            gPressedAt = Date.now();
            return;
        }
        if (Date.now() - gPressedAt < 900) {
            gPressedAt = 0;
            const map = {
                b: header.querySelector('a[href$="/board"]'),
                c: header.querySelector('a[href$="/catalog"]'),
                i: header.querySelector('a[href$="/cashier/intake"]'),
                d: header.querySelector('.rt-tb-brand'),
            };
            if (map[key]) {
                e.preventDefault();
                showNavProgress();
                window.location.href = map[key].href;
            }
        }
    });
})();
