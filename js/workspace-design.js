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

    // Accessible workspace modal helper (safe DOM construction; native navigation preserved)
    const modal = document.createElement('dialog');
    modal.className = 'rt-modal';
    const modalHead = document.createElement('div');
    modalHead.className = 'rt-modal-head';
    const modalTitle = document.createElement('h3');
    modalTitle.id = 'rt-modal-title';
    modalTitle.textContent = 'Details';
    const modalClose = document.createElement('button');
    modalClose.type = 'button';
    modalClose.className = 'rt-modal-close';
    modalClose.setAttribute('aria-label', 'Close modal');
    modalClose.textContent = '×';
    modalHead.append(modalTitle, modalClose);

    const modalBody = document.createElement('div');
    modalBody.className = 'rt-modal-body';
    modalBody.id = 'rt-modal-body';
    modal.append(modalHead, modalBody);
    document.body.appendChild(modal);
    let modalTrigger = null;

    modalClose.addEventListener('click', () => modal.close());
    modal.addEventListener('close', () => {
      if (modalTrigger && typeof modalTrigger.focus === 'function') {
        modalTrigger.focus();
      }
      modalTrigger = null;
    });
    modal.addEventListener('click', (e) => {
      if (e.target === modal) modal.close();
    });

    window.rtOpenModal = ({ title = 'Details', text = '', node = null, trigger = null } = {}) => {
      modalTrigger = trigger || document.activeElement;
      modalTitle.textContent = title;
      modalBody.replaceChildren();
      if (node instanceof Node) {
        modalBody.appendChild(node);
      } else {
        const p = document.createElement('p');
        p.textContent = text || 'No details available.';
        modalBody.appendChild(p);
      }
      if (!modal.open) modal.showModal();
    };
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initWorkspace);
  } else {
    initWorkspace();
  }
})();
