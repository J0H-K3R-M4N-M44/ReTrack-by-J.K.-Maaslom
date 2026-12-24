(() => {
  'use strict';
  const intervalMs = 15000;
  let stopped = false;
  let inFlight = false;
  let failures = 0;
  const scrollKey = 'repairtrack:conversation-scroll:' + window.location.pathname + window.location.search;
  try {
    const savedScroll = Number(window.sessionStorage.getItem(scrollKey));
    if (window.sessionStorage.getItem(scrollKey) !== null && Number.isFinite(savedScroll)) {
      window.addEventListener('load', () => window.scrollTo(0, savedScroll), { once: true });
      window.sessionStorage.removeItem(scrollKey);
    }
  } catch (_) {}
  const announcement = document.createElement('p');
  announcement.setAttribute('role', 'status');
  announcement.setAttribute('aria-live', 'polite');
  announcement.style.cssText = 'position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;';
  announcement.textContent = 'Conversation updates refresh automatically.';
  document.addEventListener('DOMContentLoaded', () => document.body.append(announcement), { once: true });

  function hasUnsavedInput(root) {
    if (root.querySelector(':focus')) return true;
    return [...root.querySelectorAll('input, textarea, select')].some((field) => {
      if (field.type === 'checkbox' || field.type === 'radio') return field.checked !== field.defaultChecked;
      if (field.tagName === 'SELECT') {
        if (field.multiple) {
          const selected = [...field.selectedOptions].map((option) => option.value).sort().join('\\u0000');
          const defaults = [...field.options].filter((option) => option.defaultSelected)
            .map((option) => option.value).sort().join('\\u0000');
          return selected !== defaults;
        }
        // A single-select implicitly defaults to its first option when no option
        // carries a selected attribute; compare values rather than selected flags.
        const defaultOption = [...field.options].find((option) => option.defaultSelected)
          || field.options[0];
        return field.value !== (defaultOption ? defaultOption.value : '');
      }
      return field.value !== field.defaultValue;
    });
  }

  async function refresh() {
    if (stopped || inFlight || document.visibilityState !== 'visible') return;
    const roots = [...document.querySelectorAll('[data-live-refresh][data-refresh-revision]')];
    if (!roots.length || roots.some(hasUnsavedInput)) return;
    inFlight = true;
    try {
      const response = await fetch(window.location.href, {
        method: 'GET', credentials: 'same-origin', cache: 'no-store',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      });
      if (!response.ok) throw new Error('Refresh unavailable');
      const html = await response.text();
      if (roots.some(hasUnsavedInput)) return;
      const nextRevisions = [...html.matchAll(/data-refresh-revision="([a-f0-9]{64})"/g)]
        .map((match) => match[1]);
      const currentRevisions = roots.map((root) => root.getAttribute('data-refresh-revision'));
      if (nextRevisions.length !== currentRevisions.length) throw new Error('View changed');
      if (nextRevisions.some((revision, index) => revision !== currentRevisions[index])) {
        announcement.textContent = 'A conversation update is available. Refreshing this view.';
        try { window.sessionStorage.setItem(scrollKey, String(window.scrollY)); } catch (_) {}
        window.setTimeout(() => window.location.reload(), 150);
        stopped = true;
        return;
      }
      failures = 0;
    } catch (_) {
      failures = Math.min(failures + 1, 4);
    } finally {
      inFlight = false;
    }
  }

  function schedule() {
    if (stopped) return;
    window.setTimeout(async () => {
      await refresh();
      schedule();
    }, intervalMs * (failures ? Math.min(2 ** failures, 8) : 1));
  }
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') refresh();
  });
  window.addEventListener('pagehide', () => { stopped = true; });
  window.addEventListener('pageshow', () => {
    if (stopped) {
      stopped = false;
      refresh();
      schedule();
    }
  });
  schedule();
})();
