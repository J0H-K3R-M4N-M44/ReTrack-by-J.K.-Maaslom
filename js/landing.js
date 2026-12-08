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
  pubModal.setAttribute('aria-labelledby', 'rt-pub-modal-title');
  pubModal.setAttribute('aria-describedby', 'rt-pub-modal-body');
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

  // Full customer tracking workflow in this dialog; the server remains authoritative.
  let trackingBusy = false;
  let bodyOverflowBeforeModal = '';
  const trackingCss = document.createElement('link');
  trackingCss.rel = 'stylesheet'; trackingCss.href = 'css/public.css'; document.head.appendChild(trackingCss);
  const trackingPageCss = document.createElement('link');
  trackingPageCss.rel = 'stylesheet'; trackingPageCss.href = 'css/tracking-page.css'; document.head.appendChild(trackingPageCss);
  const trackingPageCss = document.createElement('link');
  trackingPageCss.rel = 'stylesheet'; trackingPageCss.href = 'css/tracking-page.css'; document.head.appendChild(trackingPageCss);
  function trackingUrl(value = 'track.php?modal=1') {
    const url = new URL(value, new URL('track.php', location.href));
    url.searchParams.set('modal', '1');
    return url.href;
  }
  async function loadTrackingContent(url = 'track.php?modal=1', options = {}) {
    if (trackingBusy) return;
    trackingBusy = true;
    window.RepairTrackPublicMaps?.destroy?.();
    pubBody.setAttribute('aria-busy', 'true');
    if (!options.keepContent) {
      const loading = document.createElement('p'); loading.className = 'rt-tracking-loading';
      loading.setAttribute('role', 'status'); loading.textContent = 'Loading your private repair information…';
      pubBody.replaceChildren(loading);
    }
    try {
      const response = await fetch(trackingUrl(url), {
        credentials: 'same-origin', cache: 'no-store', ...options.fetchOptions,
        headers: { 'X-Requested-With': 'XMLHttpRequest', ...(options.fetchOptions?.headers || {}) },
      });
      const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
      const page = parsed.querySelector('#main.public-page');
      if (!page) throw new Error('The tracking service returned an unexpected response.');
      const content = page.cloneNode(true);
      content.id = 'rt-tracking-main';
      content.querySelectorAll('a[href="index.php"], a[href="../index.php"]').forEach((el) => el.remove());
      content.querySelectorAll('form').forEach((form) => {
        form.action = trackingUrl(form.getAttribute('action') || 'track.php');
        form.addEventListener('submit', (event) => {
          event.preventDefault();
          if (trackingBusy || !form.reportValidity()) return;
          const data = new FormData(form), submitter = event.submitter;
          if (submitter?.name) data.set(submitter.name, submitter.value);
          loadTrackingContent(form.action, { fetchOptions: { method: (form.method || 'POST').toUpperCase(), body: data } });
        });
      });
      const trackingBase = new URL('track.php', location.href);
      content.querySelectorAll('a[href]').forEach((link) => {
        const raw = link.getAttribute('href') || '';
        const target = new URL(raw, trackingBase);
        if (/^track\.php(?:$|\?)/.test(raw) || target.searchParams.has('history_page')) {
          link.href = trackingUrl(target.searchParams.has('history_page') ? 'track.php' + target.search : target.href);
          link.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault(); loadTrackingContent(link.href);
          });
        }
      });
      pubBody.replaceChildren(content);
      pubBody.classList.add('rt-tracking-modal-body', 'public-body');
      pubTitle.textContent = content.querySelector('h1')?.textContent.trim() || 'Track your repair';
      pubModal.classList.add('rt-tracking-dialog'); pubBody.scrollTop = 0;
      const focusTarget = content.querySelector('[aria-invalid="true"]') ||
        content.querySelector('#tracking-code, #portal-pin') ||
        content.querySelector('[role="alert"]') || content.querySelector('h1') || pubClose;
      if (!focusTarget.matches('input,button,a,select,textarea,[tabindex]')) focusTarget.tabIndex = -1;
      focusTarget.focus({preventScroll:true});
      try { await loadScriptOnce('js/public-tracking.js', 'public-tracking'); } catch { /* Server validation remains authoritative. */ }
      try {
        await loadScriptOnce('assets/js/jsqr.min.js', 'jsqr');
        await loadScriptOnce('js/qr-scanner.js', 'qr-scanner');
      } catch {
        content.querySelectorAll('[data-qr-scan-target]').forEach((button) => { button.hidden = true; });
      }
      window.dispatchEvent(new Event('repairtrack:modal-content'));
      if (content.querySelector('.public-location-map, .rt-courier-live-map')) {
        try { await loadTrackingMaps(); }
        catch {
          content.querySelectorAll('.public-location-map, .rt-courier-live-map').forEach((map) => {
            map.replaceChildren();
            const fallback = document.createElement('p');
            fallback.className = 'public-location-fallback';
            fallback.textContent = 'Map unavailable. Use the branch directions or contact the service team for an update.';
            map.appendChild(fallback);
          });
        }
      }
    } catch (error) {
      pubBody.replaceChildren();
      const msg = document.createElement('p'); msg.className = 'public-notice'; msg.setAttribute('role','alert');
      msg.textContent = error?.message || 'Tracking is temporarily unavailable. Please try again.';
      const retry = document.createElement('button'); retry.type='button'; retry.className='public-button'; retry.textContent='Try again';
      retry.addEventListener('click', () => loadTrackingContent()); pubBody.append(msg,retry);
    } finally { trackingBusy = false; pubBody.removeAttribute('aria-busy'); }
  }
  let trackingMapsPromise = null;
  function loadScriptOnce(src, marker) {
    if (document.querySelector('script[data-rt-loaded="' + marker + '"]')) return Promise.resolve();
    return new Promise((resolve,reject) => {
      const script=document.createElement('script'); script.src=src; script.dataset.rtLoaded=marker;
      script.onload=resolve; script.onerror=()=>reject(new Error('A tracking component could not be loaded.'));
      document.body.appendChild(script);
    });
  }
  function loadTrackingMaps() {
    if (!trackingMapsPromise) trackingMapsPromise=(async()=>{
      await loadScriptOnce('assets/js/leaflet.js','leaflet');
      await loadScriptOnce('js/leaflet-offline-map.js','offline-map');
      await loadScriptOnce('js/public-location-map.js','public-map');
    })().catch(error=>{trackingMapsPromise=null;throw error;});
    return trackingMapsPromise.then(()=>window.RepairTrackPublicMaps?.init(pubBody));
  }
  document.querySelectorAll('a[href="track.php"], a[href="./track.php"]').forEach((link) => {
    link.addEventListener('click', (event) => {
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      event.preventDefault(); pubTrigger=link; pubTitle.textContent='Track your repair';
      pubBody.replaceChildren(); pubBody.classList.remove('rt-tracking-modal-body','public-body');
      pubModal.classList.add('rt-tracking-dialog'); bodyOverflowBeforeModal=document.body.style.overflow;
      document.body.style.overflow='hidden'; pubModal.showModal(); loadTrackingContent();
    });
  });
  pubModal.addEventListener('close', () => {
    document.body.style.overflow=bodyOverflowBeforeModal;
    window.dispatchEvent(new Event('repairtrack:modal-close'));
    window.RepairTrackPublicMaps?.destroy?.();
    pubModal.classList.remove('rt-tracking-dialog');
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