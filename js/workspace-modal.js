(() => {
  'use strict';

  const dialog = document.querySelector('#rt-page-modal');
  if (!dialog || !window.fetch || !window.DOMParser) return;

  const title = dialog.querySelector('#rt-page-modal-title');
  const content = dialog.querySelector('[data-rt-modal-content]');
  const status = dialog.querySelector('[data-rt-modal-status]');
  const closeButton = dialog.querySelector('[data-rt-modal-close]');
  const modalPaths = new Set(['activity.php', 'audit-history.php', 'mail_outbox.php', 'customer-interactions.php', 'intake_create.php']);
  let opener = null;
  let currentUrl = null;
  let controller = null;
  let requestSequence = 0;

  const isSupported = (value) => {
    try {
      const url = new URL(value, window.location.href);
      return url.origin === window.location.origin &&
        /\/admin\/[^/]+$/.test(url.pathname) &&
        modalPaths.has(url.pathname.split('/').pop());
    } catch {
      return false;
    }
  };

  const showStatus = (message, busy = false) => {
    status.hidden = !message;
    status.textContent = message;
    status.setAttribute('aria-busy', String(busy));
  };

  const ensureStyles = (documentNode) => {
    documentNode.querySelectorAll('head link[rel="stylesheet"]').forEach((source) => {
      const href = source.href;
      if (!href || document.querySelector('link[rel="stylesheet"][href="' + CSS.escape(href) + '"]')) return;
      const link = document.createElement('link');
      link.rel = 'stylesheet';
      link.href = href;
      link.dataset.rtModalStyle = 'true';
      document.head.append(link);
    });
  };

  const renderResponse = async (response, requestedUrl, sequence) => {
    if (!response.ok) throw new Error('This page could not be loaded (' + response.status + ').');
    const html = await response.text();
    if (sequence !== requestSequence) return;
    const parsed = new DOMParser().parseFromString(html, 'text/html');
    const main = parsed.querySelector('#rt-main');
    if (!main) throw new Error('The page did not return a supported workspace view.');
    ensureStyles(parsed);

    // Imported fragments otherwise resolve relative links/forms against the
    // current dashboard URL instead of the page that supplied the fragment.
    // This breaks modal POST/GET transitions such as Mark read and Apply filters.
    const responseBase = response.url || requestedUrl;
    main.querySelectorAll('a[href]').forEach((link) => {
      const raw = link.getAttribute('href') || '';
      try {
        const resolved = new URL(raw, responseBase);
        if (resolved.origin === window.location.origin) link.setAttribute('href', resolved.href);
      } catch { /* Keep malformed or non-web links inert as authored. */ }
    });
    main.querySelectorAll('form').forEach((form) => {
      const raw = form.getAttribute('action') || responseBase;
      try {
        const resolved = new URL(raw, responseBase);
        if (resolved.origin === window.location.origin) form.setAttribute('action', resolved.href);
      } catch { /* The browser will retain the authored action. */ }
    });

    const pageTitle = parsed.querySelector('title')?.textContent?.trim() ||
      main.querySelector('h1')?.textContent?.trim() || 'Workspace details';
    title.textContent = pageTitle.replace(/\s*\|\s*RepairTrack\s*$/i, '');
    content.replaceChildren(document.importNode(main, true));
    if (window.initIntakeWizard) window.initIntakeWizard(content);
    currentUrl = responseBase;
    showStatus('');
    content.scrollTop = 0;
  };

  const load = async (url, options = {}) => {
    const sequence = ++requestSequence;
    if (controller) controller.abort();
    controller = new AbortController();
    showStatus('Loading workspace details…', true);
    content.replaceChildren();
    try {
      const response = await fetch(url, {
        method: options.method || 'GET',
        body: options.body,
        credentials: 'same-origin',
        cache: 'no-store',
        redirect: 'follow',
        headers: { 'X-Requested-With': 'XMLHttpRequest', ...(options.headers || {}) },
        signal: controller.signal
      });
      if (!isSupported(response.url || url)) {
        window.location.assign(response.url || url);
        return;
      }
      await renderResponse(response, url, sequence);
    } catch (error) {
      if (error.name === 'AbortError') return;
      showStatus('');
      const panel = document.createElement('section');
      panel.dataset.rtModalError = '';
      const heading = document.createElement('h3');
      heading.textContent = 'Unable to open this panel';
      const message = document.createElement('p');
      message.textContent = error.message || 'A network error occurred.';
      const retry = document.createElement('button');
      retry.type = 'button';
      retry.className = 'secondary-btn';
      retry.textContent = 'Try again';
      retry.addEventListener('click', () => load(currentUrl || url));
      panel.append(heading, message, retry);
      content.replaceChildren(panel);
    }
  };

  const open = (url, trigger) => {
    if (!isSupported(url)) return;
    opener = trigger || document.activeElement;
    if (!dialog.open) {
      dialog.showModal();
      document.body.classList.add('rt-modal-open');
    }
    load(url);
    closeButton.focus();
  };

  const close = () => {
    if (!dialog.open) return;
    if (controller) controller.abort();
    dialog.close();
  };

  document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 ||
        event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ||
        link.target === '_blank' || link.hasAttribute('download')) return;
    if (!isSupported(link.href)) return;
    event.preventDefault();
    open(link.href, link);
  });

  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) close();
    const closeLink = event.target.closest('a[data-rt-modal-close]');
    if (closeLink && content.contains(closeLink)) {
      event.preventDefault();
      close();
      return;
    }
    const link = event.target.closest('a[href]');
    if (link && content.contains(link) && isSupported(link.href)) {
      event.preventDefault();
      load(link.href);
    }
  });

  dialog.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !content.contains(form)) return;
    const action = form.action || currentUrl;
    if (!isSupported(action)) return;
    event.preventDefault();
    const method = (form.method || 'GET').toUpperCase();
    const data = new FormData(form, event.submitter || undefined);
    if (method === 'GET') {
      const url = new URL(action, window.location.href);
      for (const [key, value] of data.entries()) {
        if (typeof value === 'string') url.searchParams.append(key, value);
      }
      load(url.href);
    } else {
      load(action, { method, body: data });
    }
  });

  closeButton.addEventListener('click', close);
  dialog.addEventListener('close', () => {
    document.body.classList.remove('rt-modal-open');
    content.replaceChildren();
    showStatus('');
    currentUrl = null;
    if (opener && opener.isConnected) opener.focus();
    opener = null;
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && dialog.open) close();
  });
})();