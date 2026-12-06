/* Modular, accessible, offline-ready Interactive Coaching Tour (zero CDN, zero innerHTML) */
(() => {
  const style = document.createElement('style');
  style.textContent = `
    .rt-tour-highlight {
      position: relative;
      z-index: 9001 !important;
      outline: 3px solid #f59e0b !important;
      outline-offset: 6px;
      border-radius: 12px;
      box-shadow: 0 0 0 9999px rgb(28 13 2 / .56);
      transition: outline-color 0.25s ease;
    }
    dialog.rt-tour-card {
      position: fixed;
      bottom: 24px;
      right: 24px;
      left: auto;
      top: auto;
      margin: 0;
      z-index: 9002;
      width: min(380px, calc(100vw - 32px));
      border: 1px solid #b7791f;
      border-radius: 16px;
      padding: 18px 20px;
      background: #fffbeb;
      color: #1c0d02;
      box-shadow: 0 24px 56px rgb(28 13 2 / .36);
      font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
    }
    .rt-tour-step { font-size: .78rem; font-weight: 700; color: #a16207; text-transform: uppercase; letter-spacing: .04em; }
    .rt-tour-title { margin: 4px 0 6px; font-size: 1.1rem; color: #1c0d02; }
    .rt-tour-copy { margin: 0 0 16px; font-size: .92rem; color: #5b3215; line-height: 1.5; }
    .rt-tour-actions { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; }
    .rt-tour-btn {
      min-height: 40px; padding: 8px 14px; border-radius: 8px; font: inherit; font-weight: 600; cursor: pointer;
      border: 1px solid #b7791f; background: #fff; color: #451a03;
    }
    .rt-tour-btn.is-primary { background: #a16207; color: #fff; border-color: #a16207; }
    .rt-tour-trigger {
      position: fixed; bottom: 20px; right: 20px; z-index: 8999;
      min-height: 44px; padding: 10px 16px; border-radius: 999px;
      border: 1px solid #b7791f; background: #451a03; color: #fef3c7;
      font: inherit; font-weight: 600; cursor: pointer;
      box-shadow: 0 12px 28px rgb(28 13 2 / .28);
    }
  `;
  document.head.appendChild(style);

  window.RTTour = {
    start(steps = [], storageKey = 'rt.tour.completed') {
      if (!steps.length) return;
      let idx = 0;
      let activeEl = null;
      const opener = document.activeElement;

      const dlg = document.createElement('dialog');
      dlg.className = 'rt-tour-card';
      dlg.setAttribute('aria-modal', 'true');

      const stepBadge = document.createElement('div');
      stepBadge.className = 'rt-tour-step';
      const titleEl = document.createElement('h3');
      titleEl.className = 'rt-tour-title';
      titleEl.id = 'rt-tour-title';
      const copyEl = document.createElement('p');
      copyEl.className = 'rt-tour-copy';
      copyEl.id = 'rt-tour-copy';
      dlg.setAttribute('aria-labelledby', 'rt-tour-title');
      dlg.setAttribute('aria-describedby', 'rt-tour-copy');

      const actions = document.createElement('div');
      actions.className = 'rt-tour-actions';
      const skipBtn = document.createElement('button');
      skipBtn.type = 'button';
      skipBtn.className = 'rt-tour-btn';
      skipBtn.textContent = 'Skip';
      const prevBtn = document.createElement('button');
      prevBtn.type = 'button';
      prevBtn.className = 'rt-tour-btn';
      prevBtn.textContent = 'Back';
      const nextBtn = document.createElement('button');
      nextBtn.type = 'button';
      nextBtn.className = 'rt-tour-btn is-primary';

      actions.append(skipBtn, prevBtn, nextBtn);
      dlg.append(stepBadge, titleEl, copyEl, actions);
      document.body.appendChild(dlg);

      const cleanup = () => {
        if (activeEl) activeEl.classList.remove('rt-tour-highlight');
        if (dlg.open) dlg.close();
        dlg.remove();
        try { localStorage.setItem(storageKey, '1'); } catch {}
        if (opener && typeof opener.focus === 'function') opener.focus();
      };

      const render = () => {
        if (activeEl) activeEl.classList.remove('rt-tour-highlight');
        const step = steps[idx];
        activeEl = step.selector ? document.querySelector(step.selector) : null;
        if (activeEl) {
          activeEl.classList.add('rt-tour-highlight');
          activeEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        stepBadge.textContent = `Step ${idx + 1} of ${steps.length}`;
        titleEl.textContent = step.title;
        copyEl.textContent = step.text;
        prevBtn.hidden = idx === 0;
        nextBtn.textContent = idx === steps.length - 1 ? 'Finish' : 'Next';
      };

      skipBtn.addEventListener('click', cleanup);
      prevBtn.addEventListener('click', () => { if (idx > 0) { idx--; render(); } });
      nextBtn.addEventListener('click', () => {
        if (idx < steps.length - 1) { idx++; render(); }
        else cleanup();
      });
      dlg.addEventListener('cancel', (e) => { e.preventDefault(); cleanup(); });

      dlg.showModal();
      render();
      nextBtn.focus();
    },
  };

  // Auto-attach modular Interactive Tour launcher on learn.php
  document.addEventListener('DOMContentLoaded', () => {
    if (!location.pathname.endsWith('/learn.php') && !location.pathname.endsWith('learn.php')) return;
    const steps = [
      { selector: 'main h1, .page-head h1', title: 'Welcome to RepairTrack', text: 'This interactive guide walks you through checking repair status, approving quotes, and preparing for pickup.' },
      { selector: 'main section, .learning-card, article', title: 'Step-by-step guidance', text: 'Each section explains what happens at the branch and what you can review from your private tracking code.' },
      { selector: 'a[href*="track.php"]', title: 'Ready to track?', text: 'Use your 5-character tracking code and 4-digit phone PIN anytime to view live updates.' },
    ];
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'rt-tour-trigger';
    btn.textContent = 'Interactive Tour';
    btn.addEventListener('click', () => window.RTTour.start(steps, 'rt.tour.learn.completed'));
    document.body.appendChild(btn);

    try {
      if (!localStorage.getItem('rt.tour.learn.completed')) {
        window.RTTour.start(steps, 'rt.tour.learn.completed');
      }
    } catch {}
  });
})();
