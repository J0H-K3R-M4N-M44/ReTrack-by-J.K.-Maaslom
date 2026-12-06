// Apply per-user appearance preferences before paint. Storage is optional in private browsing.
(() => {
  const root = document.documentElement;
  const system = matchMedia('(prefers-color-scheme: dark)');
  const defaults = { theme: 'system', surface: 'glass', density: 'comfortable', rail: 'auto', accent: '' };
  const settings = { ...defaults };

  function storageKey() {
    const uid = document.querySelector('[data-rt-user-id]')?.dataset?.rtUserId || 'guest';
    return `repairtrack.appearance.${uid}`;
  }

  function load() {
    Object.assign(settings, defaults);
    try {
      const raw = localStorage.getItem(storageKey()) || localStorage.getItem('repairtrack.appearance') || '{}';
      Object.assign(settings, JSON.parse(raw));
    } catch {}
  }

  function detectRole() {
    const roleText = (document.querySelector('.rt-side-user small')?.textContent || '').trim().toLowerCase();
    if (roleText.includes('admin')) return 'admin';
    if (roleText.includes('manager')) return 'manager';
    if (roleText.includes('cashier') || roleText.includes('front desk')) return 'cashier';
    if (roleText.includes('courier')) return 'courier';
    if (roleText.includes('tech')) return 'technician';
    if (roleText.includes('viewer')) return 'viewer';
    return '';
  }

  function apply() {
    const resolvedTheme = settings.theme === 'system' ? (system.matches ? 'tide' : 'slate') : settings.theme;
    root.dataset.theme = resolvedTheme;
    root.dataset.surface = settings.surface;
    root.dataset.density = settings.density;
    root.dataset.rail = settings.rail;
    const role = detectRole();
    if (role) root.dataset.role = role;
    if (settings.accent && /^#[0-9a-f]{6}$/i.test(settings.accent)) {
      root.style.setProperty('--rt-accent', settings.accent);
    } else {
      root.style.removeProperty('--rt-accent');
    }
  }

  function save() {
    apply();
    try {
      localStorage.setItem(storageKey(), JSON.stringify(settings));
    } catch {}
  }

  load();
  apply();
  system.addEventListener('change', apply);

  function initWorkspace() {
    load();
    apply();

    const menu = document.querySelector('#rt-menu');
    const search = document.querySelector('#rt-search');
    const links = menu ? [...menu.querySelectorAll('nav a')] : [];

    document.querySelectorAll('[data-rt-setting]').forEach((control) => {
      const key = control.dataset.rtSetting;
      if (control.type === 'color') {
        control.value = settings.accent || '#2563eb';
      } else {
        control.value = settings[key] ?? defaults[key];
      }
      control.addEventListener('input', () => {
        settings[key] = control.value;
        document.querySelectorAll(`[data-rt-setting="${key}"]`).forEach((other) => {
          if (other !== control) other.value = control.value;
        });
        save();
      });
      control.addEventListener('change', () => {
        settings[key] = control.value;
        save();
      });
    });

    document.querySelectorAll('[data-rt-reset-theme]').forEach((btn) => {
      btn.addEventListener('click', () => {
        Object.assign(settings, defaults);
        save();
        document.querySelectorAll('[data-rt-setting]').forEach((control) => {
          const key = control.dataset.rtSetting;
          control.value = control.type === 'color' ? '#2563eb' : defaults[key];
        });
      });
    });

    const railBtn = document.querySelector('#rt-rail');
    if (railBtn) {
      railBtn.onclick = () => {
        const side = document.querySelector('.rt-side');
        const narrow = side ? side.offsetWidth < 100 : false;
        settings.rail = narrow ? 'wide' : 'narrow';
        save();
      };
    }

    if (search && menu) {
      search.oninput = () => {
        const query = search.value.trim().toLowerCase();
        links.forEach((link) => {
          link.hidden = !link.textContent.toLowerCase().includes(query);
        });
        const noRes = document.querySelector('#rt-no-results');
        if (noRes) noRes.hidden = links.some((link) => !link.hidden);
      };
    }

    let menuTrigger = null;
    function openMenu(trigger) {
      if (!menu) return;
      menuTrigger = trigger;
      menu.open = true;
      if (search) search.focus();
    }

    const more = document.querySelector('#rt-more');
    if (more) {
      more.onclick = (event) => {
        event.preventDefault();
        openMenu(more);
      };
    }

    if (menu) {
      menu.addEventListener('toggle', () => {
        if (!menu.open) menuTrigger = null;
      });
      document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
          event.preventDefault();
          openMenu(menu.querySelector('summary'));
        } else if (event.key === 'Escape' && menu.open) {
          const trigger = menuTrigger || menu.querySelector('summary');
          menu.open = false;
          menuTrigger = null;
          if (trigger) trigger.focus();
        }
      });
      document.addEventListener('click', (event) => {
        if (menu.open && !menu.contains(event.target) && !event.target.closest('#rt-more')) {
          menu.open = false;
        }
      });
    }

    // Zero-reload soft navigation for workspace links & GET filter forms + modal helper
    const bar = document.createElement('div');
    bar.className = 'rt-progress-bar';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);

    const modal = document.createElement('dialog');
    modal.className = 'rt-modal';
    modal.innerHTML = '<div class="rt-modal-head"><h3 id="rt-modal-title">Details</h3><button type="button" class="rt-modal-close" aria-label="Close modal">&times;</button></div><div class="rt-modal-body" id="rt-modal-body"></div>';
    document.body.appendChild(modal);
    const modalTitle = modal.querySelector('#rt-modal-title');
    const modalBody = modal.querySelector('#rt-modal-body');
    let modalTrigger = null;

    modal.querySelector('.rt-modal-close').addEventListener('click', () => modal.close());
    modal.addEventListener('close', () => {
      if (modalTrigger && typeof modalTrigger.focus === 'function') {
        modalTrigger.focus();
      }
      modalTrigger = null;
    });
    modal.addEventListener('click', (e) => {
      if (e.target === modal) modal.close();
    });

    window.rtOpenModal = async ({ title = 'Details', url = '', html = '', trigger = null } = {}) => {
      modalTrigger = trigger || document.activeElement;
      modalTitle.textContent = title;
      modalBody.innerHTML = html || '<p>Loading…</p>';
      if (!modal.open) modal.showModal();
      if (url) {
        try {
          const res = await fetch(url, { headers: { 'X-Requested-With': 'fetch' } });
          if (!res.ok) throw new Error('HTTP ' + res.status);
          const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
          const content = doc.querySelector('.rt-main') || doc.querySelector('main') || doc.body;
          modalBody.innerHTML = content ? content.innerHTML : '<p>No content available.</p>';
        } catch {
          window.location.href = url;
        }
      }
    };

    let navAbort = null;
    async function softNavigate(url, push = true) {
      const main = document.querySelector('#rt-main, .rt-main, .rt-content');
      if (!main) {
        window.location.href = url;
        return;
      }
      if (navAbort) navAbort.abort();
      navAbort = new AbortController();
      bar.style.width = '38%';
      bar.classList.add('is-active');
      main.classList.add('is-leaving');

      try {
        const res = await fetch(url, { signal: navAbort.signal, headers: { 'X-Requested-With': 'fetch' } });
        if (!res.ok || (res.redirected && res.url.includes('login.php'))) {
          window.location.href = res.url || url;
          return;
        }
        const text = await res.text();
        bar.style.width = '82%';
        const doc = new DOMParser().parseFromString(text, 'text/html');
        const nextMain = doc.querySelector('#rt-main, .rt-main, .rt-content');
        if (!nextMain) {
          window.location.href = url;
          return;
        }
        document.title = doc.title || document.title;
        const curTop = document.querySelector('.rt-top');
        const nextTop = doc.querySelector('.rt-top');
        if (curTop && nextTop) curTop.replaceWith(nextTop);
        main.replaceWith(nextMain);
        if (push) history.pushState({ rtSpa: true }, '', res.url || url);

        // Update active nav indicators in both sidebar and mobile dock
        const currentPath = new URL(res.url || url, location.href).pathname;
        document.querySelectorAll('.rt-side nav a, .rt-dock a, .rt-menu-body nav a').forEach((a) => {
          const linkPath = new URL(a.href, location.href).pathname;
          const isMatch = linkPath === currentPath;
          a.classList.toggle('active', isMatch);
          if (isMatch) a.setAttribute('aria-current', 'page');
          else a.removeAttribute('aria-current');
        });
        window.scrollTo({ top: 0, behavior: 'auto' });
      } catch (err) {
        if (err.name !== 'AbortError') window.location.href = url;
      } finally {
        bar.style.width = '100%';
        setTimeout(() => {
          bar.classList.remove('is-active');
          bar.style.width = '0';
        }, 220);
      }
    }

    document.addEventListener('click', (event) => {
      if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      const modalEl = event.target.closest('[data-rt-modal]');
      if (modalEl) {
        event.preventDefault();
        window.rtOpenModal({
          title: modalEl.dataset.rtModalTitle || modalEl.textContent.trim() || 'Details',
          url: modalEl.getAttribute('href') || modalEl.dataset.rtModalUrl || '',
          trigger: modalEl,
        });
        return;
      }
      const link = event.target.closest('.rt-side a, .rt-dock a, .rt-menu-body nav a, .rt-crumb a, .rt-pager a');
      if (!link) return;
      if (link.target === '_blank' || link.hasAttribute('download') || link.hasAttribute('data-no-spa')) return;
      const href = link.getAttribute('href') || '';
      if (!href || href.startsWith('#') || href.includes('logout.php')) return;
      const targetUrl = new URL(link.href, location.href);
      if (targetUrl.origin !== location.origin) return;
      event.preventDefault();
      softNavigate(targetUrl.href, true);
    });

    document.addEventListener('submit', (event) => {
      const form = event.target.closest('.rt-main form[method="get" i]');
      if (!form || form.hasAttribute('data-no-spa')) return;
      event.preventDefault();
      const action = form.getAttribute('action') || location.pathname;
      const url = new URL(action, location.href);
      const params = new URLSearchParams(new FormData(form));
      url.search = params.toString();
      softNavigate(url.href, true);
    });

    window.addEventListener('popstate', () => {
      softNavigate(location.href, false);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initWorkspace);
  } else {
    initWorkspace();
  }
})();
