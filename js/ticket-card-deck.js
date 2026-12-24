// WP-8: Accessible one-record-at-a-time ticket card deck navigation.
// Preserves full-list/board rendering when inactive or without JavaScript,
// supports Previous/Next buttons, Left/Right/Home/End keyboard controls,
// horizontal touch swipes, position announcements, and prefers-reduced-motion.
(() => {
  'use strict';

  const reducedMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');

  function isReducedMotion() {
    return reducedMotionQuery.matches;
  }

  function syncModeLinks(workList, mode) {
    if (!workList) return;
    const hiddenInput = workList.querySelector('[data-deck-mode-input]');
    if (hiddenInput) {
      hiddenInput.disabled = mode !== 'cards';
    }
    workList.querySelectorAll('.workspace-pagination a[href]').forEach((link) => {
      try {
        const parsed = new URL(link.getAttribute('href'), window.location.href);
        if (mode === 'cards') {
          parsed.searchParams.set('mode', 'cards');
        } else {
          parsed.searchParams.delete('mode');
        }
        link.setAttribute('href', parsed.search + parsed.hash);
      } catch {}
    });
  }

  function syncBrowserUrl(mode) {
    try {
      const current = new URL(window.location.href);
      if (mode === 'cards') {
        current.searchParams.set('mode', 'cards');
      } else {
        current.searchParams.delete('mode');
      }
      window.history.replaceState(null, '', current.pathname + current.search + current.hash);
    } catch {}
  }

  function initDeckRoot(root) {
    if (!root || root.dataset.deckReady === '1') return;
    root.dataset.deckReady = '1';

    const workList = root.closest('#work-list');
    const defaultPanel = root.querySelector('[data-deck-default-panel]');
    const deck = root.querySelector('[data-card-deck]');
    const stage = root.querySelector('[data-deck-stage]');
    const prevBtn = root.querySelector('[data-deck-prev]');
    const nextBtn = root.querySelector('[data-deck-next]');
    const statusEl = root.querySelector('[data-deck-status]');
    const modeTabs = [...root.querySelectorAll('[data-deck-mode]')];
    const cards = [...root.querySelectorAll('[data-deck-card]')];
    const jumpButtons = [...root.querySelectorAll('[data-deck-jump]')];

    if (!deck || !cards.length) return;

    let activeIndex = 0;
    const total = cards.length;
    const pageNum = deck.dataset.deckPage || '1';
    const pageTotal = deck.dataset.deckPages || '1';

    function renderCard(nextIndex, direction = 0) {
      const bounded = Math.max(0, Math.min(total - 1, nextIndex));
      activeIndex = bounded;

      cards.forEach((card, idx) => {
        const isCurrent = idx === activeIndex;
        card.hidden = !isCurrent;
        card.classList.remove('is-entering-next', 'is-entering-prev');
        if (isCurrent && direction !== 0 && !isReducedMotion()) {
          // Force style recalc only when directional motion is allowed.
          void card.offsetWidth;
          card.classList.add(direction > 0 ? 'is-entering-next' : 'is-entering-prev');
        }
      });

      if (prevBtn) prevBtn.disabled = activeIndex <= 0;
      if (nextBtn) nextBtn.disabled = activeIndex >= total - 1;

      jumpButtons.forEach((btn, idx) => {
        if (idx === activeIndex) {
          btn.setAttribute('aria-current', 'true');
        } else {
          btn.removeAttribute('aria-current');
        }
      });

      const currentCard = cards[activeIndex];
      const code = currentCard?.dataset.deckCode || '';
      const statusLabel = currentCard?.dataset.deckStatusLabel || '';
      if (statusEl) {
        const suffix = code ? ` — ${code}${statusLabel ? ` (${statusLabel})` : ''}` : '';
        statusEl.textContent = `Card ${activeIndex + 1} of ${total} · Page ${pageNum} of ${pageTotal}${suffix}`;
      }
    }

    function setMode(nextMode, updateHistory = true) {
      const resolved = nextMode === 'cards' ? 'cards' : 'default';
      root.dataset.deckActiveMode = resolved;
      if (defaultPanel) defaultPanel.hidden = resolved === 'cards';
      deck.hidden = resolved !== 'cards';

      modeTabs.forEach((tab) => {
        if (tab.dataset.deckMode === resolved) {
          tab.setAttribute('aria-current', 'true');
        } else {
          tab.removeAttribute('aria-current');
        }
      });

      syncModeLinks(workList, resolved);
      if (updateHistory) syncBrowserUrl(resolved);
    }

    modeTabs.forEach((tab) => {
      tab.addEventListener('click', (event) => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        const targetMode = tab.dataset.deckMode === 'cards' ? 'cards' : 'default';
        setMode(targetMode, true);
        if (targetMode === 'cards' && stage) {
          stage.focus({ preventScroll: true });
        }
      });
    });

    if (prevBtn) {
      prevBtn.addEventListener('click', () => {
        if (activeIndex > 0) renderCard(activeIndex - 1, -1);
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', () => {
        if (activeIndex < total - 1) renderCard(activeIndex + 1, 1);
      });
    }

    jumpButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const idx = Number.parseInt(btn.dataset.deckJump || '0', 10);
        if (Number.isInteger(idx) && idx !== activeIndex) {
          renderCard(idx, idx > activeIndex ? 1 : -1);
        }
      });
    });

    deck.addEventListener('keydown', (event) => {
      const tag = event.target?.tagName?.toLowerCase();
      if (tag === 'input' || tag === 'select' || tag === 'textarea') return;

      if (event.key === 'ArrowLeft') {
        if (activeIndex > 0) {
          event.preventDefault();
          renderCard(activeIndex - 1, -1);
        }
      } else if (event.key === 'ArrowRight') {
        if (activeIndex < total - 1) {
          event.preventDefault();
          renderCard(activeIndex + 1, 1);
        }
      } else if (event.key === 'Home') {
        if (activeIndex !== 0) {
          event.preventDefault();
          renderCard(0, -1);
        }
      } else if (event.key === 'End') {
        if (activeIndex !== total - 1) {
          event.preventDefault();
          renderCard(total - 1, 1);
        }
      }
    });

    if (stage) {
      let touchStartX = null;
      let touchStartY = null;

      stage.addEventListener('touchstart', (event) => {
        if (event.touches.length !== 1) return;
        touchStartX = event.touches[0].clientX;
        touchStartY = event.touches[0].clientY;
      }, { passive: true });

      stage.addEventListener('touchend', (event) => {
        if (touchStartX === null || touchStartY === null || event.changedTouches.length !== 1) return;
        const dx = event.changedTouches[0].clientX - touchStartX;
        const dy = event.changedTouches[0].clientY - touchStartY;
        touchStartX = null;
        touchStartY = null;

        if (Math.abs(dx) < 48 || Math.abs(dx) <= Math.abs(dy) * 1.3) return;
        if (dx < 0 && activeIndex < total - 1) {
          renderCard(activeIndex + 1, 1);
        } else if (dx > 0 && activeIndex > 0) {
          renderCard(activeIndex - 1, -1);
        }
      }, { passive: true });
    }

    renderCard(0, 0);
    setMode(root.dataset.deckActiveMode || 'default', false);
  }

  function initAll(scope = document) {
    scope.querySelectorAll('[data-card-deck-root]').forEach(initDeckRoot);
  }

  document.addEventListener('DOMContentLoaded', () => {
    initAll(document);
    const main = document.getElementById('rt-main');
    if (main && typeof MutationObserver === 'function') {
      const observer = new MutationObserver(() => initAll(main));
      observer.observe(main, { childList: true, subtree: true });
    }
  });
})();
