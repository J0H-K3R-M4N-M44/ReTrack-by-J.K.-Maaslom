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

  // In-page modals on the landing page to reduce full-page reloads
  const pubModal = document.createElement('dialog');
  pubModal.className = 'rt-pub-modal';
  pubModal.innerHTML = '<div class="rt-pub-modal-head"><h3 id="rt-pub-modal-title"></h3><button type="button" class="rt-pub-modal-close" aria-label="Close">&times;</button></div><div class="rt-pub-modal-body" id="rt-pub-modal-body"></div>';
  document.body.appendChild(pubModal);
  const pubTitle = pubModal.querySelector('#rt-pub-modal-title');
  const pubBody = pubModal.querySelector('#rt-pub-modal-body');
  let pubTrigger = null;

  pubModal.querySelector('.rt-pub-modal-close').addEventListener('click', () => pubModal.close());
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
      pubBody.innerHTML =
        '<p>Enter your tracking code and phone PIN to view your live repair stage without leaving this page.</p>' +
        '<form action="track.php" method="GET">' +
        '<label for="rt-modal-code"><strong>Tracking code</strong></label>' +
        '<input id="rt-modal-code" name="code" type="text" placeholder="e.g. RT-2026-0001" required>' +
        '<button class="button button-primary" type="submit">Check status</button>' +
        '<a class="text-link" href="track.php">Open full tracking page →</a>' +
        '</form>';
      pubModal.showModal();
      pubBody.querySelector('#rt-modal-code')?.focus();
    });
  });

  document.querySelectorAll('.hero-actions a[href="#prepare"]').forEach((link) => {
    link.addEventListener('click', (event) => {
      const section = document.querySelector('#prepare');
      if (!section) return;
      event.preventDefault();
      pubTrigger = link;
      pubTitle.textContent = 'Before your visit';
      pubBody.innerHTML = section.innerHTML + '<p style="margin-top:14px"><a class="button button-primary" href="#prepare" id="rt-jump-prepare">Jump to section</a></p>';
      pubModal.showModal();
      pubBody.querySelector('#rt-jump-prepare')?.addEventListener('click', () => pubModal.close());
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
        previewStage.innerHTML =
          `<strong class="preview-stage-title">${item.title}</strong>` +
          `<p class="preview-stage-copy">${item.copy}</p>` +
          `<div class="preview-fields"><span>${item.pills[0]}</span><span>${item.pills[1]}</span></div>`;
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
