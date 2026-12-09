(() => {
  'use strict';
  const intervalMs = 15000;
  let stopped = false;
  let failures = 0;
  let inFlight = false;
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
      if (field.tagName === 'SELECT') return [...field.options].some((option) => option.selected !== option.defaultSelected);
      return field.value !== field.defaultValue;
    });
  }

  async function refresh() {
    if (stopped || inFlight || document.visibilityState !== 'visible') return;
    inFlight = true;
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
      if (incoming.length !== current.length || current.some(hasUnsavedInput)) throw new Error('View changed or user is editing');
      let changed = false;
      current.forEach((root, index) => {
        if (root.innerHTML !== incoming[index].innerHTML) {
          root.innerHTML = incoming[index].innerHTML;
          changed = true;
        }
      });
      failures = 0;
      if (changed) {
        announcement.textContent = 'Conversation updated.';
        document.dispatchEvent(new CustomEvent('repairtrack:conversation-refreshed'));
      }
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
  window.addEventListener('pagehide', () => { stopped = true; }, { once: true });
  window.addEventListener('pageshow', () => {
    if (stopped) {
      stopped = false;
      refresh();
      schedule();
    }
  });
  schedule();
})();
