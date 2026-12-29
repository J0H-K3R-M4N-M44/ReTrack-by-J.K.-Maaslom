(() => {
  const DRAWER_ROUTE_SUFFIXES = [
    '/admin/device.php',
    '/admin/quote.php',
    '/admin/ticket.php',
    '/admin/deliveries.php',
    '/admin/customer-interactions.php',
    '/admin/part_requests.php',
  ];

  function resolveDrawerUrl(rawUrl, baseUrl = window.location.href) {
    try {
      const url = new URL(rawUrl, baseUrl);
      if (url.origin !== window.location.origin) return null;
      const path = url.pathname.toLowerCase();
      return DRAWER_ROUTE_SUFFIXES.some((suffix) => path.endsWith(suffix)) ? url : null;
    } catch {
      return null;
    }
  }

  function shouldOpenInDrawer(anchor) {
    if (!anchor || anchor.id === 'rt-drawer-full' || anchor.hasAttribute('data-rt-full-page') || anchor.target === '_blank' || anchor.hasAttribute('download')) return false;
    if (anchor.closest('#rt-drawer-body') || anchor.closest('.rt-side') || anchor.closest('.rt-dock')) {
      return false;
    }
    const href = anchor.getAttribute('href') || '';
    if (!href || href.startsWith('#')) return false;
    return resolveDrawerUrl(href) !== null;
  }

  function initWorkspaceDrawer() {
    if (!document.body || !document.body.classList.contains('rt-layout')) return;
    if (document.getElementById('rt-drawer-body')) return;

    const backdrop = document.createElement('div');
    backdrop.className = 'rt-drawer-backdrop';
    backdrop.hidden = true;

    const drawer = document.createElement('aside');
    drawer.className = 'rt-drawer';
    drawer.setAttribute('role', 'dialog');
    drawer.setAttribute('aria-modal', 'true');
    drawer.setAttribute('aria-labelledby', 'rt-drawer-title');

    const drawerHeader = document.createElement('header');
    drawerHeader.className = 'rt-drawer-head';
    const drawerTitle = document.createElement('strong');
    drawerTitle.id = 'rt-drawer-title';
    drawerTitle.textContent = 'Loading...';

    const headerActions = document.createElement('div');
    headerActions.className = 'rt-drawer-head-actions';
    const fullPageLink = document.createElement('a');
    fullPageLink.className = 'secondary-btn';
    fullPageLink.id = 'rt-drawer-full';
    fullPageLink.href = '#';
    fullPageLink.textContent = 'Open full page';

    const drawerClose = document.createElement('button');
    drawerClose.type = 'button';
    drawerClose.className = 'secondary-btn';
    drawerClose.id = 'rt-drawer-close';
    drawerClose.setAttribute('aria-label', 'Close panel');
    drawerClose.textContent = 'Close';

    const drawerBody = document.createElement('div');
    drawerBody.className = 'rt-drawer-body';
    drawerBody.id = 'rt-drawer-body';

    headerActions.append(fullPageLink, drawerClose);
    drawerHeader.append(drawerTitle, headerActions);
    drawer.append(drawerHeader, drawerBody);
    backdrop.appendChild(drawer);
    document.body.appendChild(backdrop);

    const titleEl = document.getElementById('rt-drawer-title');
    const bodyEl = document.getElementById('rt-drawer-body');
    const fullLink = document.getElementById('rt-drawer-full');
    const closeBtn = document.getElementById('rt-drawer-close');
    let lastTrigger = null;
    let inFlightPost = false;

    function showDrawerError(message, reloadHref) {
      const existing = bodyEl.querySelector('.rt-drawer-error');
      if (existing) existing.remove();
      const alertBox = document.createElement('div');
      alertBox.className = 'field-error rt-drawer-error';
      alertBox.setAttribute('role', 'alert');
      const text = document.createElement('p');
      text.textContent = message;
      alertBox.appendChild(text);
      if (reloadHref) {
        const link = document.createElement('a');
        link.className = 'secondary-btn';
        link.href = reloadHref;
        link.setAttribute('data-rt-full-page', '1');
        link.textContent = 'Open full page';
        alertBox.appendChild(link);
      }
      bodyEl.prepend(alertBox);
    }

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
        if (!res.ok) {
          throw new Error('Background list refresh failed with HTTP ' + res.status);
        }
        const html = await res.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const fresh = doc.querySelector('#work-list, .rt-bento-grid');
        if (!fresh) {
          throw new Error('Background list was not present in the refresh response');
        }
        target.replaceWith(fresh);
      } catch {
        showToast('The change was saved, but the work list could not be refreshed. Reload the page to see the latest updates.');
      }
    }

    function getDrawerFocusable() {
      return [...drawer.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')]
        .filter((element) => element.getClientRects().length && getComputedStyle(element).visibility !== 'hidden');
    }

    function closeDrawer() {
      backdrop.hidden = true;
      document.body.classList.remove('rt-drawer-open');
      bodyEl.replaceChildren();
      if (lastTrigger && typeof lastTrigger.focus === 'function') {
        lastTrigger.focus();
      }
      lastTrigger = null;
    }

    async function loadIntoDrawer(rawUrl, method = 'GET', body = null, submitter = null) {
      const targetUrl = resolveDrawerUrl(rawUrl);
      if (!targetUrl) {
        showToast('This page cannot be opened in the workspace panel.');
        return;
      }
      if (method === 'POST') {
        if (inFlightPost) return;
        inFlightPost = true;
        if (submitter) submitter.disabled = true;
      }
      const url = targetUrl.href;
      if (method !== 'POST') {
        titleEl.textContent = 'Loading...';
        fullLink.href = url;
        const loading = document.createElement('p');
        loading.className = 'rt-drawer-loading';
        loading.textContent = 'Loading view...';
        bodyEl.replaceChildren(loading);
        backdrop.hidden = false;
        document.body.classList.add('rt-drawer-open');
        closeBtn.focus();
      }

      const controller = new AbortController();
      const timeoutId = setTimeout(() => controller.abort(), 15000);
      try {
        const res = await fetch(url, {
          method,
          body,
          credentials: 'same-origin',
          signal: controller.signal,
        });
        clearTimeout(timeoutId);
        if (!res.ok) {
          if (method === 'POST') {
            const errHtml = await res.text().catch(() => '');
            const errDoc = errHtml ? new DOMParser().parseFromString(errHtml, 'text/html') : null;
            const errMsg = errDoc?.querySelector('[role="alert"], .field-error, main p')?.textContent?.trim();
            showDrawerError(
              errMsg || ('Request failed (HTTP ' + res.status + '). Your change was not saved; review and try again.'),
              fullLink.href,
            );
            return;
          }
          throw new Error('Workspace view request failed: ' + res.status);
        }
        const html = await res.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const main = doc.querySelector('main');
        const h1 = doc.querySelector('h1');
        titleEl.textContent = h1 ? h1.textContent.trim() : doc.title || 'Details';
        if (main) {
          bodyEl.replaceChildren();
          const inlineScripts = [];
          const allowInlineScripts = targetUrl.pathname.toLowerCase().endsWith('/admin/deliveries.php');
          while (main.firstChild) {
            const node = main.firstChild;
            if (node.tagName === 'SCRIPT') {
              if (!node.src && allowInlineScripts) inlineScripts.push(node.textContent);
              main.removeChild(node);
            } else {
              bodyEl.appendChild(node);
            }
          }
          bodyEl.querySelectorAll('script').forEach((script) => {
            if (!script.src && allowInlineScripts) inlineScripts.push(script.textContent);
            script.remove();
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
        } else if (method === 'POST') {
          showDrawerError('The server returned an unexpected response. Reload the full page to verify the record.', fullLink.href);
        } else {
          window.location.href = url;
        }
      } catch (err) {
        clearTimeout(timeoutId);
        if (method === 'POST') {
          const msg = err && err.name === 'AbortError'
            ? 'The request timed out. Check the record before retrying.'
            : 'Connection failed before confirmation. Check your connection or open the full page.';
          showDrawerError(msg, fullLink.href);
          return;
        }
        // Keep the original target outside the try scope so GET network failures
        // reliably fall back to the requested full page.
        window.location.href = targetUrl.href;
      } finally {
        if (method === 'POST') {
          inFlightPost = false;
          if (submitter && submitter.isConnected) submitter.disabled = false;
        }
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
      const actionUrl = resolveDrawerUrl(action, fullLink.href);
      if (!actionUrl) {
        showToast('This form cannot be submitted from the workspace panel.');
        return;
      }
      const formData = new FormData(form);
      if (event.submitter && event.submitter.name) {
        formData.append(event.submitter.name, event.submitter.value);
      }
      const method = (form.getAttribute('method') || 'POST').toUpperCase();
      if (method === 'GET') {
        const qs = new URLSearchParams(formData).toString();
        const target = new URL(actionUrl.href);
        new URLSearchParams(qs).forEach((value, key) => target.searchParams.append(key, value));
        loadIntoDrawer(target.href, 'GET');
      } else {
        loadIntoDrawer(actionUrl.href, 'POST', formData, event.submitter || null);
      }
    });

    closeBtn.addEventListener('click', closeDrawer);
    backdrop.addEventListener('click', (event) => {
      if (event.target === backdrop) closeDrawer();
    });
    document.addEventListener('keydown', (event) => {
      if (backdrop.hidden) return;
      if (event.key === 'Escape') {
        event.preventDefault();
        closeDrawer();
        return;
      }
      if (event.key === 'Tab') {
        const focusable = getDrawerFocusable();
        if (!focusable.length) {
          event.preventDefault();
          closeBtn.focus();
          return;
        }
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && (document.activeElement === first || !drawer.contains(document.activeElement))) {
          event.preventDefault();
          last.focus();
        } else if (!event.shiftKey && (document.activeElement === last || !drawer.contains(document.activeElement))) {
          event.preventDefault();
          first.focus();
        }
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initWorkspaceDrawer);
  } else {
    initWorkspaceDrawer();
  }
})();
