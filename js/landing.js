(() => {
  const menuButton = document.querySelector('.menu-toggle');
  const menu = document.querySelector('#site-nav');
  const progress = document.querySelector('.scroll-progress span');
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  document.documentElement.classList.add('landing-enhanced');
  if (menuButton && menu) {
    menuButton.addEventListener('click', () => {
      const isOpen = menu.classList.toggle('is-open');
      menuButton.setAttribute('aria-expanded', String(isOpen));
      menuButton.querySelector('[aria-hidden]').textContent = isOpen ? '×' : '☰';
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && menu.classList.contains('is-open')) {
        menu.classList.remove('is-open');
        menuButton.setAttribute('aria-expanded', 'false');
        menuButton.querySelector('[aria-hidden]').textContent = '☰';
        menuButton.focus();
      }
    });
    menu.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => {
        menu.classList.remove('is-open');
        menuButton.setAttribute('aria-expanded', 'false');
        menuButton.querySelector('[aria-hidden]').textContent = '☰';
      });
    });
  }

  const revealItems = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && !reduceMotion) {
    const observer = new IntersectionObserver(
      (entries, currentObserver) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            currentObserver.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.14 }
    );
    revealItems.forEach((item) => observer.observe(item));
  } else {
    revealItems.forEach((item) => item.classList.add('is-visible'));
  }

  const updateProgress = () => {
    if (!progress) return;
    const scrollable = document.documentElement.scrollHeight - window.innerHeight;
    const amount = scrollable > 0 ? (window.scrollY / scrollable) * 100 : 0;
    progress.style.width = Math.min(100, Math.max(0, amount)) + '%';
  };
  window.addEventListener('scroll', updateProgress, { passive: true });
  updateProgress();

  // In-page modals on the landing page (safe DOM construction with explicit nodes)
  const pubModal = document.createElement('dialog');
  pubModal.className = 'rt-pub-modal';
  const pubHead = document.createElement('div');
  pubHead.className = 'rt-pub-modal-head';
  const pubTitle = document.createElement('h3');
  pubTitle.id = 'rt-pub-modal-title';
  const pubClose = document.createElement('button');
  pubClose.type = 'button';
  pubClose.className = 'rt-pub-modal-close';
  pubClose.setAttribute('aria-label', 'Close');
  pubClose.textContent = '×';
  pubHead.append(pubTitle, pubClose);
  const pubBody = document.createElement('div');
  pubBody.className = 'rt-pub-modal-body';
  pubBody.id = 'rt-pub-modal-body';
  pubModal.append(pubHead, pubBody);
  document.body.appendChild(pubModal);
  let pubTrigger = null;

  pubClose.addEventListener('click', () => pubModal.close());
  pubModal.addEventListener('click', (e) => { if (e.target === pubModal) pubModal.close(); });
  pubModal.addEventListener('close', () => {
    if (pubTrigger && typeof pubTrigger.focus === 'function') pubTrigger.focus();
    pubTrigger = null;
  });

  document.querySelectorAll('a[href="track.php"]').forEach((link) => {
    link.addEventListener('click', (event) => {
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      pubTrigger = link;
      pubTitle.textContent = 'Track your repair';
      pubBody.replaceChildren();

      const intro = document.createElement('p');
      intro.textContent = 'Enter your tracking code to view your live repair stage.';

      const form = document.createElement('form');
      form.action = 'track.php';
      form.method = 'GET';

      const label = document.createElement('label');
      label.htmlFor = 'rt-modal-code';
      const strong = document.createElement('strong');
      strong.textContent = 'Tracking code';
      label.appendChild(strong);

      const input = document.createElement('input');
      input.id = 'rt-modal-code';
      input.name = 'code';
      input.type = 'text';
      input.placeholder = 'e.g. RT-2026-0001';
      input.required = true;

      const submitBtn = document.createElement('button');
      submitBtn.className = 'button button-primary';
      submitBtn.type = 'submit';
      submitBtn.textContent = 'Check status';

      const fullLink = document.createElement('a');
      fullLink.className = 'text-link';
      fullLink.href = 'track.php';
      fullLink.textContent = 'Open full tracking page →';

      form.append(label, input, submitBtn, fullLink);
      pubBody.append(intro, form);
      pubModal.showModal();
      input.focus();
    });
  });

  document.querySelectorAll('.hero-actions a[href="#prepare"]').forEach((link) => {
    link.addEventListener('click', (event) => {
      const section = document.querySelector('#prepare');
      if (!section) return;
      event.preventDefault();
      pubTrigger = link;
      pubTitle.textContent = 'Before your visit';
      pubBody.replaceChildren();

      section.querySelectorAll('.preparation-card').forEach((card) => {
        const clone = card.cloneNode(true);
        clone.classList.remove('rt-choreo', 'is-out-top', 'is-out-bottom');
        clone.classList.add('is-in');
        pubBody.appendChild(clone);
      });

      const jumpWrap = document.createElement('p');
      jumpWrap.style.marginTop = '14px';
      const jumpLink = document.createElement('a');
      jumpLink.className = 'button button-primary';
      jumpLink.href = '#prepare';
      jumpLink.textContent = 'Jump to section';
      jumpLink.addEventListener('click', () => pubModal.close());
      jumpWrap.appendChild(jumpLink);
      pubBody.appendChild(jumpWrap);
      pubModal.showModal();
    });
  });


  // Staff sign-in is fetched into the overlay; the landing page remains scrollable.
  const staffDialog = document.querySelector('#staff-login-dialog');
  const staffContent = document.querySelector('#staff-login-content');
  const staffLoading = document.querySelector('#staff-login-loading');
  const staffError = document.querySelector('#staff-login-error');
  const staffClose = document.querySelector('[data-close-staff-login]');
  const staffRetry = document.querySelector('[data-retry-staff-login]');
  let staffLoadTimer = 0;
  let staffOpener = null;
  let staffRequest = null;
  const showStaffError = () => {
    window.clearTimeout(staffLoadTimer);
    if (staffLoading) staffLoading.hidden = true;
    if (staffError) staffError.hidden = false;
  };
  const wireStaffForm = (form) => {
    const password = form.querySelector('#password');
    const reveal = form.querySelector('#show-password');
    const caps = form.querySelector('#caps-lock');
    const message = form.querySelector('#message-area');
    if (reveal && password) {
      reveal.hidden = false;
      reveal.addEventListener('click', () => {
        const visible = password.type === 'password';
        password.type = visible ? 'text' : 'password';
        reveal.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
        reveal.setAttribute('aria-pressed', String(visible));
        const icon = reveal.querySelector('i');
        if (icon) { icon.classList.toggle('fa-eye', !visible); icon.classList.toggle('fa-eye-slash', visible); }
      });
      password.addEventListener('keyup', (event) => { if (caps) caps.hidden = !event.getModifierState('CapsLock'); });
      password.addEventListener('blur', () => { if (caps) caps.hidden = true; });
    }
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const submit = form.querySelector('[type="submit"]');
      if (!submit || submit.disabled) return;
      submit.disabled = true;
      submit.textContent = 'Signing in…';
      if (message) { message.hidden = true; message.textContent = ''; }
      try {
        const response = await fetch(form.action, {
          method: 'POST', body: new FormData(form), credentials: 'same-origin', cache: 'no-store',
          headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        const result = await response.json();
        if (result && result.ok && typeof result.redirect === 'string') { window.location.assign(result.redirect); return; }
        if (message) { message.textContent = result && result.message ? result.message : 'Sign-in could not be completed. Please try again.'; message.hidden = false; }
      } catch (error) {
        if (message) { message.textContent = 'The sign-in service could not be reached. Check the connection and try again.'; message.hidden = false; }
      } finally {
        if (submit.isConnected) { submit.disabled = false; submit.textContent = 'Sign in'; }
      }
    });
  };
  const loadStaffForm = async () => {
    if (!staffContent) return;
    window.clearTimeout(staffLoadTimer);
    if (staffRequest) staffRequest.abort();
    staffRequest = new AbortController();
    if (staffError) staffError.hidden = true;
    if (staffLoading) staffLoading.hidden = false;
    staffContent.replaceChildren();
    staffLoadTimer = window.setTimeout(() => { if (staffRequest) staffRequest.abort(); showStaffError(); }, 18000);
    try {
      const response = await fetch('admin/login.php?fragment=1', {
        credentials: 'same-origin', cache: 'no-store', signal: staffRequest.signal,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      });
      if (!response.ok) throw new Error('Sign-in form request failed.');
      const html = await response.text();
      const parsed = new DOMParser().parseFromString(html, 'text/html');
      const panel = parsed.querySelector('#login-view');
      if (!panel) throw new Error('Sign-in form markup was not returned.');
      if (panel.dataset.redirect) {
        window.location.assign(panel.dataset.redirect);
        return;
      }
      const imported = document.importNode(panel, true);
      staffContent.replaceChildren(imported);
      const form = imported.querySelector('#admin-login-form');
      if (!form) throw new Error('Sign-in form is incomplete.');
      wireStaffForm(form);
      window.clearTimeout(staffLoadTimer);
      if (staffLoading) staffLoading.hidden = true;
      if (staffError) staffError.hidden = true;
      const email = imported.querySelector('#email');
      if (email) email.focus({ preventScroll: true });
    } catch (error) { if (error.name !== 'AbortError') showStaffError(); }
  };
  const openStaffDialog = (link) => {
    if (!staffDialog || !staffContent) { window.location.href = 'admin/login.php'; return; }
    staffOpener = link;
    if (!staffDialog.open) staffDialog.show(); // non-modal by design: page scrolling stays enabled
    loadStaffForm();
  };
  const closeStaffDialog = () => {
    if (!staffDialog || !staffDialog.open) return;
    staffDialog.close();
    window.clearTimeout(staffLoadTimer);
    if (staffRequest) staffRequest.abort();
    if (staffOpener && staffOpener.isConnected) staffOpener.focus({ preventScroll: true });
  };
  document.querySelectorAll('a[data-staff-login]').forEach((link) => {
    link.addEventListener('click', (event) => {
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      event.preventDefault(); openStaffDialog(link);
    });
  });
  if (staffClose) staffClose.addEventListener('click', closeStaffDialog);
  if (staffRetry) staffRetry.addEventListener('click', loadStaffForm);
  if (staffDialog) {
    staffDialog.addEventListener('click', (event) => { if (event.target === staffDialog) closeStaffDialog(); });
    staffDialog.addEventListener('close', () => {
      window.clearTimeout(staffLoadTimer);
      if (staffRequest) staffRequest.abort();
      if (staffOpener && staffOpener.isConnected) staffOpener.focus({ preventScroll: true });
    });
  }
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && staffDialog && staffDialog.open) closeStaffDialog(); });
  if (new URLSearchParams(window.location.search).get('staff-login') === '1') {
    const signInLink = document.querySelector('[data-staff-login]');
    if (signInLink) signInLink.click();
  }

  // Interactive 3-step intake preview on landing page
  const previewSteps = document.querySelectorAll('[data-preview-step]');
  const previewStage = document.querySelector('#rt-preview-stage');
  if (previewSteps.length && previewStage) {
    const stepData = [
      {
        title: 'Customer & contact',
        copy: 'Match an existing customer record or capture a verified name and phone number.',
        pills: ['Phone PIN', 'Branch: Main'],
      },
      {
        title: 'Device & symptoms',
        copy: 'Record model, serial/identifiers, visible condition, and the customer-reported fault.',
        pills: ['Serial checked', 'Accessories logged'],
      },
      {
        title: 'Evidence & issuance',
        copy: 'Review condition photos, signed intake terms, and issue the unique tracking code.',
        pills: ['Photo attached', 'Code issued'],
      },
    ];
    previewSteps.forEach((btn) => {
      btn.addEventListener('click', () => {
        const idx = Number(btn.dataset.previewStep);
        const item = stepData[idx];
        if (!item) return;
        previewSteps.forEach((b, i) => {
          b.classList.toggle('is-done', i <= idx);
          b.setAttribute('aria-selected', String(i === idx));
        });
        const titleEl = previewStage.querySelector('.preview-stage-title');
        const copyEl = previewStage.querySelector('.preview-stage-copy');
        const pillEls = previewStage.querySelectorAll('.preview-fields span');
        if (titleEl) titleEl.textContent = item.title;
        if (copyEl) copyEl.textContent = item.copy;
        if (pillEls[0]) pillEls[0].textContent = item.pills[0];
        if (pillEls[1]) pillEls[1].textContent = item.pills[1];
      });
    });
  }

  // Scroll-driven exploded laptop teardown + bidirectional per-section choreography
  const stage = document.querySelector('#rt-teardown-stage');
  const teardownCards = document.querySelectorAll('[data-teardown-step]');
  const choreoItems = document.querySelectorAll(
    '.section-heading, .rt-choreo, .process-grid, .audience-card, .service-copy, .service-preview, .preparation-card, .capability-card, .faq-list, .closing-cta'
  );

  if (!reduceMotion && 'IntersectionObserver' in window) {
    choreoItems.forEach((el) => {
      el.classList.add('rt-choreo');
      const r = el.getBoundingClientRect();
      if (r.top < window.innerHeight && r.bottom > 0) {
        el.classList.add('is-in');
      }
    });
    const choreoObserver = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          const el = entry.target;
          if (entry.isIntersecting) {
            el.classList.add('is-in');
            el.classList.remove('is-out-top', 'is-out-bottom');
          } else {
            el.classList.remove('is-in');
            if (entry.boundingClientRect.top < 0) {
              el.classList.add('is-out-top');
              el.classList.remove('is-out-bottom');
            } else {
              el.classList.add('is-out-bottom');
              el.classList.remove('is-out-top');
            }
          }
        });
      },
      { threshold: 0.01 }
    );
    choreoItems.forEach((el) => choreoObserver.observe(el));
  }

  if (stage) {
    let ticking = false;
    const updateTeardown = () => {
      ticking = false;
      if (reduceMotion) {
        stage.style.setProperty('--scroll-p', '0.75');
        return;
      }
      const rect = stage.getBoundingClientRect();
      const vh = window.innerHeight || 800;
      const total = Math.max(1, rect.height + vh * 0.45);
      const raw = (vh * 0.85 - rect.top) / total;
      const progress = Math.min(1, Math.max(0, raw));
      stage.style.setProperty('--scroll-p', progress.toFixed(4));

      if (teardownCards.length) {
        const activeIdx = Math.min(teardownCards.length - 1, Math.floor(progress * teardownCards.length));
        teardownCards.forEach((card, i) => card.classList.toggle('is-active', i === activeIdx));
      }
    };
    window.addEventListener(
      'scroll',
      () => {
        if (!ticking) {
          ticking = true;
          requestAnimationFrame(updateTeardown);
        }
      },
      { passive: true }
    );
    updateTeardown();
  }
})();
