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
      menuButton.querySelector('.sr-only').textContent = isOpen ? 'Close navigation' : 'Open navigation';
      menuButton.querySelector('[aria-hidden]').textContent = isOpen ? '×' : '☰';
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && menu.classList.contains('is-open')) {
        menu.classList.remove('is-open');
        menuButton.setAttribute('aria-expanded', 'false');
        menuButton.querySelector('.sr-only').textContent = 'Open navigation';
        menuButton.querySelector('[aria-hidden]').textContent = '☰';
        menuButton.focus();
      }
    });
    menu.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => {
        menu.classList.remove('is-open');
        menuButton.setAttribute('aria-expanded', 'false');
        menuButton.querySelector('.sr-only').textContent = 'Open navigation';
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
      intro.textContent = 'Enter your private tracking code and phone PIN to view the latest updates recorded by your branch.';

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