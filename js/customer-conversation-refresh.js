(() => {
  'use strict';
  const intervalMs = 15000;
  let stopped = false;
  let failures = 0;

  function hasUnsavedInput(root) {
    if (root.querySelector(':focus')) return true;
    return [...root.querySelectorAll('input, textarea, select')].some((field) => {
      if (field.type === 'checkbox' || field.type === 'radio') return field.checked !== field.defaultChecked;
      if (field.tagName === 'SELECT') return [...field.options].some((option) => option.selected !== option.defaultSelected);
      return field.value !== field.defaultValue;
    });
  }

  async function refresh() {
    if (stopped || document.visibilityState !== 'visible') return;
    const current = [...document.querySelectorAll('[data-live-refresh]')];
    if (!current.length || current.some(hasUnsavedInput)) return;
    try {
      const response = await fetch(window.location.href, {
        method: 'GET', credentials: 'same-origin', cache: 'no-store',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      });
      if (!response.ok) throw new Error('Refresh unavailable');
      const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
      const incoming = [...parsed.querySelectorAll('[data-live-refresh]')];
      if (incoming.length !== current.length) throw new Error('View changed');
      let changed = false;
      current.forEach((root, index) => {
        if (root.innerHTML !== incoming[index].innerHTML) {
          root.innerHTML = incoming[index].innerHTML;
          changed = true;
        }
      });
      failures = 0;
      if (changed) document.dispatchEvent(new CustomEvent('repairtrack:conversation-refreshed'));
    } catch (_) {
      failures = Math.min(failures + 1, 4);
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
  window.addEventListener('pagehide', () => { stopped = true; }, { once: true });
  schedule();
})();
