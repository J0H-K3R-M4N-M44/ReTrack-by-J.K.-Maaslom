/* Modular, accessible, offline-ready 36-route Interactive Coaching Tour (zero CDN dependencies) */
(() => {
  const style = document.createElement('style');
  style.textContent = `
    .rt-tour-highlight {
      position: relative;
      z-index: 9001 !important;
      outline: 3px solid #2563eb !important;
      outline-offset: 6px;
      border-radius: 12px;
      box-shadow: 0 0 0 9999px rgb(15 23 42 / .48);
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
      width: min(410px, calc(100vw - 32px));
      max-height: min(72vh, 620px);
      overflow-y: auto;
      border: 1px solid #dbe5f2;
      border-radius: 16px;
      padding: 18px 20px;
      background: #ffffff;
      color: #17243a;
      box-shadow: 0 24px 56px rgb(15 23 42 / .24);
      font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
    }
    .rt-tour-step { font-size: .78rem; font-weight: 700; color: #285fce; text-transform: uppercase; letter-spacing: .04em; }
    .rt-tour-title { margin: 4px 0 6px; font-size: 1.1rem; color: #17243a; }
    .rt-tour-copy { margin: 0 0 16px; font-size: .92rem; color: #62728a; line-height: 1.5; }
    .rt-tour-actions { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; }
    .rt-tour-btn {
      min-height: 44px; padding: 8px 14px; border-radius: 8px; font: inherit; font-weight: 600; cursor: pointer;
      border: 1px solid #dbe5f2; background: #fff; color: #17243a;
    }
    .rt-tour-btn.is-primary { background: #285fce; color: #fff; border-color: #285fce; }
    .rt-tour-trigger {
      position: fixed; bottom: 20px; right: 20px; z-index: 8999;
      min-height: 46px; padding: 10px 16px; border-radius: 999px;
      border: 1px solid #dbe5f2; background: #17243a; color: #ffffff;
      font: inherit; font-weight: 600; cursor: pointer;
      box-shadow: 0 12px 28px rgb(15 23 42 / .22);
    }
    @media (max-width: 767px) {
      .rt-tour-trigger { bottom: 78px; right: 14px; }
      dialog.rt-tour-card { bottom: 78px; right: 14px; }
    }
  `;
  document.head.appendChild(style);

  const ROUTE_TOURS = {
    'index.php': [
      { selector: '#hero-title', title: 'Welcome to RepairTrack', text: 'Track repairs from counter check-in to pickup with live custody and quote updates.' },
      { selector: '#rt-teardown-stage', title: 'Interactive hardware teardown', text: 'Scroll through this section to inspect each diagnostic layer from display to logic board.' },
      { selector: 'a[href="track.php"]', title: 'Check your repair', text: 'Click Track your repair anytime to enter your 5-character code and 4-digit phone PIN.' },
    ],
    'learn.php': [
      { selector: 'main h1, .page-head h1', title: 'Customer learning center', text: 'This interactive guide walks you through checking repair status, approving quotes, and preparing for pickup.' },
      { selector: 'main section, .learning-card, article', title: 'Step-by-step guidance', text: 'Each section explains what happens at the branch and what you can review from your private tracking code.' },
      { selector: 'a[href*="track.php"]', title: 'Ready to track?', text: 'Use your 5-character tracking code and 4-digit phone PIN anytime to view live updates.' },
    ],
    'track.php': [
      { selector: 'main h1', title: 'Private repair tracking', text: 'Enter your 5-character tracking code and 4-digit phone PIN to view your device status.' },
      { selector: 'form', title: 'Lookup & QR scan', text: 'You can also scan the printed intake QR code on your receipt.' },
    ],
    'admin/login.php': [
      { selector: '#login-view', title: 'Staff sign in', text: 'Sign in with your assigned work email. Your role determines your workspace and permissions.' },
    ],
    'admin/dashboard.php': [
      { selector: '.rt-command-bar', title: 'Super Admin command bar', text: 'Jump straight to Staff accounts, Branches, Audit history, or Platform reports.' },
      { selector: '.analytics-grid', title: 'Live KPI summary', text: 'Monitor active repairs, technicians, pending intake, and platform totals at a glance.' },
      { selector: '.rt-side', title: 'Role-scoped navigation', text: 'Use the sidebar to switch between governance, reports, and system oversight.' },
    ],
    'admin/staff_home.php': [
      { selector: '.rt-side', title: 'Your role workspace', text: 'Navigation is tailored to your assigned role and branch.' },
      { selector: '.analytics-grid, .dashboard-card', title: 'At a glance', text: 'Review your active queue, pending actions, and branch updates here.' },
    ],
    'admin/intake_create.php': [
      { selector: 'main h1', title: 'New repair intake', text: 'Record customer details, device identifiers, visible condition, and reported fault.' },
      { selector: 'form', title: 'Save draft first', text: 'Saving a draft prepares the record for evidence and formal ticket issuance.' },
    ],
    'admin/intake_issue.php': [
      { selector: 'main h1', title: 'Issue intake ticket', text: 'Verify condition evidence, accessories, and signed paperwork before issuing the tracking code.' },
    ],
    'admin/intake_evidence.php': [
      { selector: 'main h1', title: 'Intake evidence', text: 'Upload and review condition photos stored securely outside the public web root.' },
    ],
    'admin/ticket.php': [
      { selector: 'main h1', title: 'Repair ticket', text: 'View ticket custody, assigned branch, linked devices, and printable receipt.' },
    ],
    'admin/device.php': [
      { selector: 'main h1', title: 'Device workspace', text: 'Update diagnosis, repair stage, customer-safe notes, QA checks, and estimates.' },
    ],
    'admin/quote.php': [
      { selector: 'main h1', title: 'Itemized quotation', text: 'Prepare itemized labor and parts estimates for customer review and approval.' },
    ],
    'admin/customer-inbox.php': [
      { selector: 'main h1', title: 'Customer communication inbox', text: 'Search conversations within your authorized branch and assignment scope, then open the repair thread to reply.' },
    ],
    'admin/customer-interactions.php': [
      { selector: 'main h1', title: 'Customer conversations', text: 'Respond to customer messages and review upgrade, customization, or cancellation requests.' },
    ],
    'admin/cash.php': [
      { selector: 'main h1', title: 'Counter cash & billing', text: 'Record in-person payments, view balances, and settle issued repair bills.' },
    ],
    'admin/cash-exceptions.php': [
      { selector: 'main h1', title: 'Financial exception queue', text: 'Review and approve or reject void, correction, and refund requests.' },
    ],
    'admin/inventory.php': [
      { selector: 'main h1', title: 'Branch inventory', text: 'Track on-hand parts, stock levels, and reservations for your assigned branch.' },
    ],
    'admin/locations.php': [
      { selector: 'main h1', title: 'Storage locations', text: 'Manage physical shelf/bin locations for devices and parts.' },
    ],
    'admin/stocktaking.php': [
      { selector: 'main h1', title: 'Inventory stocktaking', text: 'Conduct physical counts and submit variance snapshots for independent approval.' },
    ],
    'admin/acquisition_costs.php': [
      { selector: 'main h1', title: 'Acquisition costs', text: 'Record and review unit acquisition costs for branch parts.' },
    ],
    'admin/stock_evidence.php': [
      { selector: 'main h1', title: 'Stock & transfer evidence', text: 'Inspect uploaded evidence for stock adjustments and transfer exceptions.' },
    ],
    'admin/part_requests.php': [
      { selector: 'main h1', title: 'Part requests', text: 'Request repair parts from branch stock or review pending technician requests.' },
    ],
    'admin/parts_transfers.php': [
      { selector: 'main h1', title: 'Parts transfers', text: 'Coordinate inter-branch parts transfers between origin and receiving managers.' },
    ],
    'admin/deliveries.php': [
      { selector: 'main h1', title: 'Deliveries & courier map', text: 'Track active delivery runs, courier locations, and offline map tiles.' },
    ],
    'admin/transfers.php': [
      { selector: 'main h1', title: 'Device transfers', text: 'Manage whole-ticket device handovers and receipts between branches.' },
    ],
    'admin/reports.php': [
      { selector: 'main h1', title: 'Branch & platform reports', text: 'Filter operational metrics, repair counts, and financial summaries by date.' },
    ],
    'admin/branches.php': [
      { selector: 'main h1', title: 'Branch directory', text: 'Create a branch with its initial Branch Manager, review the branch profile, and share the one-time manager activation link privately.' },
    ],
    'admin/settings.php': [
      { selector: 'main h1', title: 'Shop settings', text: 'Configure shop branding, default estimate validity, immutable intake terms versions, and the device autocomplete catalog.' },
      { selector: '.settings-tabs', title: 'Commercial sections', text: 'Switch between Branding & defaults, Intake terms, and Device catalog without leaving the settings console.' },
    ],
    'admin/staff.php': [
      { selector: 'main h1', title: 'Staff accounts', text: 'Create staff accounts, assign branch roles, and issue one-use activation links.' },
    ],
    'admin/activity.php': [
      { selector: 'main h1', title: 'Staff activity', text: 'Review recent operational actions scoped to your branch.' },
    ],
    'admin/audit-history.php': [
      { selector: 'main h1', title: 'Audit history', text: 'Inspect append-only audit events with actor, timestamp, and before/after context.' },
    ],
    'admin/mail_outbox.php': [
      { selector: 'main h1', title: 'Mail outbox', text: 'Inspect locally archived email notifications and delivery status.' },
    ],
    'admin/learning.php': [
      { selector: 'main h1', title: 'Staff guide', text: 'Reference role-specific workflows and operating procedures.' },
    ],
    'admin/activate.php': [
      { selector: 'main h1', title: 'Activate account', text: 'Set your password using your one-use staff activation link.' },
    ],
    'admin/forgot_password.php': [
      { selector: 'main h1', title: 'Password recovery', text: 'Request a password reset link for your staff email.' },
    ],
    'admin/reset_password.php': [
      { selector: 'main h1', title: 'Reset password', text: 'Choose a new password using your valid reset token.' },
    ],
    'admin/logout.php': [
      { selector: 'main', title: 'Sign out', text: 'Sessions are terminated via POST with CSRF protection.' },
    ],
  };

  function resolveRouteKey() {
    const p = location.pathname.replace(/^\/+|\/+$/g, '');
    const parts = p.split('/');
    if (parts.length >= 2 && parts[parts.length - 2] === 'admin') {
      return 'admin/' + parts[parts.length - 1];
    }
    return parts[parts.length - 1] || 'index.php';
  }

  window.RTTour = {
    routes: ROUTE_TOURS,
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
      stepBadge.setAttribute('role', 'status');
      stepBadge.setAttribute('aria-live', 'polite');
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
        let target = null;
        if (step.selector) {
          try {
            target = [...document.querySelectorAll(step.selector)].find((element) =>
              element.getClientRects().length > 0 &&
              !element.closest('[hidden], [aria-hidden="true"]')
            ) || null;
          } catch {
            target = null;
          }
        }
        activeEl = target || document.querySelector('main') || document.body;
        if (activeEl) {
          activeEl.classList.add('rt-tour-highlight');
          const behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
          activeEl.scrollIntoView({ behavior, block: 'center' });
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

  function initTour() {
    const routeKey = resolveRouteKey();
    let steps = ROUTE_TOURS[routeKey] ? [...ROUTE_TOURS[routeKey]] : null;
    if (!steps || !steps.length) return;
    const storageKey = `rt.tour.${routeKey}.completed`;
    const role = document.querySelector('[data-rt-role]')?.dataset.rtRole || '';
    if (routeKey === 'admin/staff.php' && role === 'SUPER_ADMIN') {
      steps = [
        { selector: 'main h1', title: 'Global staff oversight', text: 'Review staff identities and branch assignments across the platform. Super Admin cannot create, edit, deactivate or reassign ordinary staff.' },
        { selector: 'main', title: 'Delegate branch staffing', text: 'Ask the relevant Branch Manager to create or update ordinary staff within their own branch.' },
      ];
    } else if (routeKey === 'admin/staff.php' && role === 'BRANCH_MANAGER') {
      steps = [
        { selector: 'main h1', title: 'Manage your branch team', text: 'Create and manage Front Desk, Technician, Courier and Viewer accounts for your assigned branch.' },
        { selector: 'main', title: 'Keep access scoped', text: 'Check each role and branch assignment. You cannot appoint another Branch Manager or grant Super Admin access.' },
      ];
    }

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'rt-tour-trigger';
    btn.textContent = 'Interactive Tour';
    btn.setAttribute('aria-haspopup', 'dialog');
    btn.setAttribute('aria-label', 'Start the interactive tour for this page');
    btn.addEventListener('click', () => window.RTTour.start(steps, storageKey));
    document.body.appendChild(btn);

    if (routeKey === 'learn.php') {
      try {
        if (!localStorage.getItem(storageKey)) {
          window.RTTour.start(steps, storageKey);
        }
      } catch {}
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initTour);
  } else {
    initTour();
  }
})();
