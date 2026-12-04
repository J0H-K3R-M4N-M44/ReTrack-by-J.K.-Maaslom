(() => {
  const DRAWER_PATTERNS = [
    /^device\.php\?/i,
    /^quote\.php\?/i,
    /^ticket\.php\?/i,
    /^deliveries\.php\?run_id=/i,
    /^customer-interactions\.php\?/i,
    /^part_requests\.php\?/i,
  ];

  function shouldOpenInDrawer(anchor) {
    if (!anchor || anchor.id === 'rt-drawer-full' || anchor.hasAttribute('data-rt-full-page') || anchor.target === '_blank' || anchor.hasAttribute('download')) return false;
    if (anchor.closest('#rt-drawer-body') || anchor.closest('.rt-side') || anchor.closest('.rt-dock')) {
      return false;
    }
    const href = anchor.getAttribute('href') || '';
    if (!href || href.startsWith('#') || href.startsWith('http')) return false;
    return DRAWER_PATTERNS.some((re) => re.test(href));
  }

  document.addEventListener('DOMContentLoaded', () => {
    if (!document.body.classList.contains('rt-layout')) return;

    const backdrop = document.createElement('div');
    backdrop.className = 'rt-drawer-backdrop';
    backdrop.hidden = true;
    backdrop.innerHTML = `
      <aside class="rt-drawer" role="dialog" aria-modal="true" aria-labelledby="rt-drawer-title">
        <header class="rt-drawer-head">
          <strong id="rt-drawer-title">Loading...</strong>
          <div class="rt-drawer-head-actions">
            <a class="secondary-btn" id="rt-drawer-full" href="#">Open full page</a>
            <button type="button" class="secondary-btn" id="rt-drawer-close" aria-label="Close panel">Close</button>
          </div>
        </header>
        <div class="rt-drawer-body" id="rt-drawer-body"></div>
      </aside>
    `;
    document.body.appendChild(backdrop);

    const titleEl = document.getElementById('rt-drawer-title');
    const bodyEl = document.getElementById('rt-drawer-body');
    const fullLink = document.getElementById('rt-drawer-full');
    const closeBtn = document.getElementById('rt-drawer-close');
    let lastTrigger = null;

    function showToast(message) {
      const toast = document.createElement('div');
      toast.className = 'rt-toast';
      toast.setAttribute('role', 'status');
      toast.setAttribute('aria-live', 'polite');
      toast.textContent = message;
      document.body.appendChild(toast);
      setTimeout(() => toast.remove(), 3500);
    }

    async function refreshBackgroundList() {
      const target = document.querySelector('#work-list, .rt-bento-grid');
      if (!target) return;
      try {
        const res = await fetch(window.location.href, { credentials: 'same-origin' });
        const html = await res.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const fresh = doc.querySelector('#work-list, .rt-bento-grid');
        if (fresh) target.replaceWith(fresh);
      } catch {}
    }

    function closeDrawer() {
      backdrop.hidden = true;
      document.body.classList.remove('rt-drawer-open');
      bodyEl.innerHTML = '';
      if (lastTrigger && typeof lastTrigger.focus === 'function') {
        lastTrigger.focus();
      }
      lastTrigger = null;
    }

    async function loadIntoDrawer(url, method = 'GET', body = null) {
      titleEl.textContent = 'Loading...';
      fullLink.href = url;
      bodyEl.innerHTML = '<p class="rt-drawer-loading">Loading view...</p>';
      backdrop.hidden = false;
      document.body.classList.add('rt-drawer-open');

      try {
        const res = await fetch(url, {
          method,
          body,
          credentials: 'same-origin',
        });
        const html = await res.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const main = doc.querySelector('main');
        const h1 = doc.querySelector('h1');
        titleEl.textContent = h1 ? h1.textContent.trim() : doc.title || 'Details';
        if (main) {
          bodyEl.innerHTML = '';
          const inlineScripts = [];
          while (main.firstChild) {
            const node = main.firstChild;
            if (node.tagName === 'SCRIPT' && !node.src) {
              inlineScripts.push(node.textContent);
              main.removeChild(node);
            } else {
              bodyEl.appendChild(node);
            }
          }
          bodyEl.querySelectorAll('script:not([src])').forEach((s) => {
            inlineScripts.push(s.textContent);
            s.remove();
          });
          inlineScripts.forEach((code) => {
            const s = document.createElement('script');
            s.textContent = code.replace(/document\.addEventListener\(\s*['"]DOMContentLoaded['"]\s*,\s*\(\)\s*=>\s*\{/, '(() => {').replace(/\}\s*\);\s*$/, '})();');
            bodyEl.appendChild(s);
          });
          const backLink = bodyEl.querySelector('.rt-page-head .secondary-btn');
          if (backLink) backLink.hidden = true;
          if (method === 'POST') {
            const notice = bodyEl.querySelector('.staff-notice, [role="status"]');
            if (notice && notice.textContent.trim()) {
              const message = notice.textContent.trim();
              notice.remove();
              showToast(message);
              refreshBackgroundList();
            }
          }
        } else {
          window.location.href = url;
        }
      } catch {
        window.location.href = url;
      }
    }

    document.addEventListener('click', (event) => {
      const anchor = event.target.closest('a');
      if (!anchor || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      if (!shouldOpenInDrawer(anchor)) return;
      event.preventDefault();
      lastTrigger = anchor;
      loadIntoDrawer(anchor.getAttribute('href'));
    });

    bodyEl.addEventListener('submit', (event) => {
      const form = event.target.closest('form');
      if (!form) return;
      event.preventDefault();
      const action = form.getAttribute('action') || fullLink.getAttribute('href') || window.location.href;
      const formData = new FormData(form);
      if (event.submitter && event.submitter.name) {
        formData.append(event.submitter.name, event.submitter.value);
      }
      const method = (form.getAttribute('method') || 'POST').toUpperCase();
      if (method === 'GET') {
        const qs = new URLSearchParams(formData).toString();
        const sep = action.includes('?') ? '&' : '?';
        loadIntoDrawer(action + (qs ? sep + qs : ''), 'GET');
      } else {
        loadIntoDrawer(action, 'POST', formData);
      }
    });

    closeBtn.addEventListener('click', closeDrawer);
    backdrop.addEventListener('click', (event) => {
      if (event.target === backdrop) closeDrawer();
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !backdrop.hidden) {
        closeDrawer();
      }
    });
  });
})();
