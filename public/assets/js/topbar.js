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
        if (hamburger) hamburger.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
        const firstFocusable = drawer.querySelector('button, a, select');
        if (firstFocusable) firstFocusable.focus();
    }

    function closeDrawer() {
        if (!drawer || !backdrop || !drawer.classList.contains('open')) return;
        drawer.classList.remove('open');
        backdrop.classList.remove('open');
        drawer.setAttribute('aria-hidden', 'true');
        if (hamburger) hamburger.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
        if (previousFocus && typeof previousFocus.focus === 'function') {
            previousFocus.focus();
        }
    }

    if (hamburger) hamburger.addEventListener('click', openDrawer);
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
    const PREF_KEY = 'rt_user_settings_v1';
    const DEFAULT_SETTINGS = {
        theme: 'system',
        accent: '',
        density: 'comfortable',
        view: 'kanban',
        sort: 'urgency',
        pageSize: 8,
        mine: false,
    };

    function getGlobalSettings() {
        try {
            return Object.assign({}, DEFAULT_SETTINGS, JSON.parse(localStorage.getItem(PREF_KEY) || '{}'));
        } catch {
            return { ...DEFAULT_SETTINGS };
        }
    }

    function applyAppearance(s) {
        const theme = s.theme || 'system';
        const resolved = theme === 'system'
            ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'tide' : 'slate')
            : (theme === 'light' ? 'slate' : (theme === 'dark' ? 'tide' : theme));
        document.documentElement.dataset.theme = resolved;
        document.documentElement.dataset.density = s.density || 'comfortable';
        if (s.accent && /^#[0-9a-f]{6}$/i.test(s.accent)) {
            document.documentElement.style.setProperty('--rt-primary', s.accent);
            document.documentElement.style.setProperty('--bd-accent', s.accent);
        } else {
            document.documentElement.style.removeProperty('--rt-primary');
            document.documentElement.style.removeProperty('--bd-accent');
        }
    }

    window.RTSettings = {
        get: getGlobalSettings,
        applyTheme: (t) => applyAppearance({ ...getGlobalSettings(), theme: t }),
        applyAppearance,
    };

    applyAppearance(getGlobalSettings());
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => applyAppearance(getGlobalSettings()));

    const settingsModalEl = document.getElementById('rtSettingsModal');
    const settingsForm = document.getElementById('rtSettingsForm');

    function syncThemeButtons(val) {
        document.getElementById('pref_theme').value = val;
        document.querySelectorAll('[data-theme-pick]').forEach(b => b.classList.toggle('active', b.dataset.themePick === val));
    }
    function syncAccentButtons(val) {
        document.getElementById('pref_accent').value = val;
        document.querySelectorAll('[data-accent-pick]').forEach(b => b.classList.toggle('active', b.dataset.accentPick === val));
    }

    document.querySelectorAll('[data-theme-pick]').forEach(b => {
        b.addEventListener('click', () => {
            syncThemeButtons(b.dataset.themePick);
            applyAppearance({ ...getGlobalSettings(), theme: b.dataset.themePick, accent: document.getElementById('pref_accent').value, density: document.getElementById('pref_density').value });
        });
    });
    document.querySelectorAll('[data-accent-pick]').forEach(b => {
        b.addEventListener('click', () => {
            syncAccentButtons(b.dataset.accentPick);
            applyAppearance({ ...getGlobalSettings(), theme: document.getElementById('pref_theme').value, accent: b.dataset.accentPick, density: document.getElementById('pref_density').value });
        });
    });

    document.querySelectorAll('[data-open-settings]').forEach(btn => {
        btn.addEventListener('click', () => {
            closeAllDropdowns();
            closeDrawer();
            if (!settingsModalEl) return;
            const cur = getGlobalSettings();
            syncThemeButtons(cur.theme || 'system');
            syncAccentButtons(cur.accent || '');
            document.getElementById('pref_density').value = cur.density || 'comfortable';
            document.getElementById('pref_board_view').value = cur.view || 'kanban';
            document.getElementById('pref_board_sort').value = cur.sort || 'urgency';
            document.getElementById('pref_page_size').value = String(cur.pageSize || 8);
            document.getElementById('pref_mine_default').checked = Boolean(cur.mine);
            bootstrap.Modal.getOrCreateInstance(settingsModalEl).show();
        });
    });

    if (settingsForm) {
        settingsForm.addEventListener('submit', e => {
            e.preventDefault();
            const updated = {
                theme: document.getElementById('pref_theme').value,
                accent: document.getElementById('pref_accent').value,
                density: document.getElementById('pref_density').value,
                view: document.getElementById('pref_board_view').value,
                sort: document.getElementById('pref_board_sort').value,
                pageSize: parseInt(document.getElementById('pref_page_size').value, 10) || 8,
                mine: document.getElementById('pref_mine_default').checked,
            };
            try { localStorage.setItem(PREF_KEY, JSON.stringify(updated)); } catch {}
            applyAppearance(updated);

            // Sync appearance/board preferences to staff DB preferences_json cleanly when available
            const prefsUrl = settingsForm.dataset.prefsUrl || '';
            const csrfTok = (window.__RT_VERIFY_API__ && window.__RT_VERIFY_API__.csrf) ? window.__RT_VERIFY_API__.csrf : '';
            if (prefsUrl && csrfTok) {
                const body = new URLSearchParams({
                    theme: updated.theme,
                    accent: updated.accent,
                    density: updated.density,
                    board_view: updated.view,
                    board_sort: updated.sort,
                    page_size: String(updated.pageSize),
                });
                if (updated.mine) body.set('mine_default', '1');
                fetch(prefsUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-CSRF-TOKEN': csrfTok,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: body.toString(),
                }).catch(() => {});
            }

            bootstrap.Modal.getOrCreateInstance(settingsModalEl).hide();
            window.dispatchEvent(new CustomEvent('rt:settings-changed', { detail: updated }));
            if (window.RTAlerts) {
                window.RTAlerts.toastSuccess('Settings saved');
            }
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
