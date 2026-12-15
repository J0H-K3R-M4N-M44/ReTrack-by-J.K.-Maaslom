/**
 * Read-only page walkthroughs. The server supplies the tours permitted on this
 * page; this client never discovers records, clicks application controls, or
 * submits a form. Stored progress contains only the catalog version, tour ID,
 * step index, and completion flag.
 */
(() => {
    'use strict';

    function initialize() {
        const source = document.getElementById('rtWalkthroughData');
        const launcher = document.getElementById('rtTourLauncher');
        if (!source || !launcher || source.dataset.rtWalkthroughReady === 'true') return;

        let data;
        try { data = JSON.parse(source.textContent); } catch { return; }
        if (!data || data.version !== 1 || !Array.isArray(data.tours)) return;
        if (typeof data.audience !== 'string' || !/^(?:customer|staff:[1-9]\d*:(?:admin|cashier|technician))$/.test(data.audience)) return;

        const validId = value => typeof value === 'string' && /^[a-z\d][a-z\d_.-]{0,79}$/i.test(value);
        const copy = (value, limit) => typeof value === 'string' ? value.slice(0, limit).trim() : '';
        const tours = [];
        for (const item of data.tours.slice(0, 24)) {
            if (!item || !validId(item.id) || tours.some(tour => tour.id === item.id) || !Array.isArray(item.steps)) continue;
            const steps = item.steps.slice(0, 80).filter(step => step && validId(step.id) && typeof step.target === 'string').map(step => ({
                id: step.id,
                title: copy(step.title, 240),
                body: copy(step.body, 6000),
                target: step.target.slice(0, 1200),
                optional: step.optional === true,
                fallback: copy(step.fallback, 2400),
            })).filter(step => step.title && step.body);
            const title = copy(item.title, 240);
            if (title && steps.length) tours.push({ id: item.id, title, description: copy(item.description, 1600), steps });
        }
        if (!tours.length) return;

        let guideUrl = '';
        try {
            const url = new URL(data.guideUrl, window.location.href);
            if (typeof data.guideUrl === 'string' && /^https?:$/.test(url.protocol) && url.origin === window.location.origin && !url.username && !url.password) guideUrl = url.href;
        } catch { /* An invalid guide URL must never become an executable link. */ }

        let storage = null;
        try { storage = data.audience === 'customer' ? window.sessionStorage : window.localStorage; } catch { /* Storage is optional. */ }
        const records = new Map();
        const keyFor = tour => 'rt_walkthrough:v' + data.version + ':' + data.audience + ':' + tour.id;
        let active = null;
        let pending = null;
        let pendingObserver = null;
        let pendingFrame = 0;
        let selectedTour = tours[0];

        function readProgress(tour) {
            if (records.has(tour.id)) return records.get(tour.id);
            let saved = null;
            try {
                const value = JSON.parse(storage?.getItem(keyFor(tour)) || 'null');
                if (value && value.version === data.version && value.tourId === tour.id && Number.isInteger(value.step) && value.step >= 0 && value.step < tour.steps.length && typeof value.completed === 'boolean') {
                    saved = { version: data.version, tourId: tour.id, step: value.step, completed: value.completed };
                }
            } catch { /* Corrupt or unavailable storage simply starts a new tour. */ }
            records.set(tour.id, saved);
            return saved;
        }

        function saveProgress() {
            if (!active) return;
            const value = { version: data.version, tourId: active.tour.id, step: active.index, completed: active.completed };
            records.set(active.tour.id, value);
            try { storage?.setItem(keyFor(active.tour), JSON.stringify(value)); } catch { /* Keep the in-memory progress usable. */ }
        }

        const make = (tag, className = '', text = '') => {
            const element = document.createElement(tag);
            if (className) element.className = className;
            if (text) element.textContent = text;
            return element;
        };
        const makeButton = (id, text, primary = false) => {
            const button = make('button', 'rt-tour-button' + (primary ? ' rt-tour-button--primary' : ''), text);
            button.type = 'button';
            button.id = id;
            return button;
        };
        const notice = make('p', 'rt-tour-launcher-status');
        notice.id = 'rtTourLauncherStatus';
        notice.setAttribute('role', 'status');
        notice.setAttribute('aria-live', 'polite');
        notice.setAttribute('aria-atomic', 'true');
        notice.hidden = true;
        launcher.insertAdjacentElement('afterend', notice);

        function announceNotice(message) {
            notice.textContent = message;
            notice.hidden = !message;
        }

        function updateLauncher() {
            const progress = readProgress(selectedTour);
            const label = progress?.completed ? 'Replay page tour' : (progress ? 'Resume page tour' : 'Start page tour');
            const labelElement = document.getElementById('rtTourLaunchLabel');
            if (labelElement) labelElement.textContent = label;
            else launcher.textContent = label;
            launcher.setAttribute('aria-label', label + ': ' + selectedTour.title);
            launcher.setAttribute('aria-expanded', String(Boolean(active)));
        }

        // Inspect the page's original accessibility state, ignoring only the
        // inert/aria-hidden attributes this walkthrough itself has applied.
        function originalAttribute(element, name) {
            const saved = active?.locked.get(element);
            const current = element.getAttribute(name);
            if (saved && ((name === 'inert' && current !== null) || (name === 'aria-hidden' && current === 'true'))) return saved[name];
            return current;
        }

        function inspectElement(element, allowClosedDetails = false, ignoreInert = false) {
            if (!(element instanceof Element) || !element.isConnected || active?.ui.overlay.contains(element)) return null;
            const closedDetails = [];
            for (let node = element; node; node = node.parentElement) {
                if (node.hidden || originalAttribute(node, 'aria-hidden') === 'true' || (!ignoreInert && originalAttribute(node, 'inert') !== null)) return null;
                const style = window.getComputedStyle(node);
                if (style.display === 'none' || style.visibility === 'hidden' || style.visibility === 'collapse' || style.contentVisibility === 'hidden' || Number(style.opacity) === 0) return null;
                if (node.tagName === 'DETAILS' && !node.open && node !== element) {
                    const summary = [...node.children].find(child => child.tagName === 'SUMMARY');
                    if (!summary?.contains(element)) closedDetails.push(node);
                }
            }
            if (closedDetails.length && !allowClosedDetails) return null;
            const rect = element.getBoundingClientRect();
            if (!closedDetails.length && (!element.getClientRects().length || rect.width <= 0 || rect.height <= 0)) return null;
            return closedDetails;
        }

        function rememberDisclosure(details) {
            if (!active.disclosures.has(details)) active.disclosures.set(details, details.open);
            // A named details group may close its open peer when another opens.
            // Remember those peers too, so the original group is restored.
            if (details.name) {
                for (const peer of document.querySelectorAll('details[name]')) {
                    if (peer.name === details.name && !active.disclosures.has(peer)) active.disclosures.set(peer, peer.open);
                }
            }
        }

        function resolveTarget(step, reveal = false) {
            let candidates;
            try { candidates = document.querySelectorAll(step.target); } catch { return null; }
            for (const candidate of candidates) {
                if (candidate === document.body || candidate === document.documentElement || candidate === active?.space) continue;
                const disclosures = inspectElement(candidate, true);
                if (!disclosures) continue;
                if (!reveal) return candidate;
                for (const details of disclosures.reverse()) {
                    rememberDisclosure(details);
                    details.open = true;
                }
                if (inspectElement(candidate)) return candidate;
            }
            return null;
        }

        function availableIndexes() {
            return active.tour.steps.reduce((indexes, step, index) => {
                if (!step.optional || resolveTarget(step)) indexes.push(index);
                return indexes;
            }, []);
        }

        function foreignDialog() {
            const candidates = document.querySelectorAll('dialog[open], .modal.show, .modal[aria-modal="true"], .offcanvas.show, .offcanvas.showing, .offcanvas[aria-modal="true"], .swal2-popup:not(.swal2-toast), #bdDrawer.open, #bdPaletteWrap.open, #rtMobileDrawer.open, [role="dialog"][aria-modal="true"]');
            for (const element of candidates) {
                if (active?.ui.overlay.contains(element)) continue;
                const explicitlyOpen = element.matches('dialog[open], .modal.show, .offcanvas.show, .offcanvas.showing, #bdDrawer.open, #bdPaletteWrap.open, #rtMobileDrawer.open, .swal2-popup:not(.swal2-toast)');
                if (!explicitlyOpen && originalAttribute(element, 'aria-hidden') === 'true') continue;
                // Application dialogs may be descendants of a container we have
                // locked. Their open state still takes precedence over the tour.
                let rendered = true;
                for (let node = element; node; node = node.parentElement) {
                    const style = window.getComputedStyle(node);
                    if (node.hidden || style.display === 'none' || style.visibility === 'hidden') { rendered = false; break; }
                }
                if (rendered && element.getClientRects().length) return element;
            }
            return null;
        }

        function createUi() {
            const overlay = make('div', 'rt-tour-overlay');
            overlay.id = 'rtTourOverlay';
            overlay.dataset.hasTarget = 'false';
            const spotlight = make('div', 'rt-tour-spotlight');
            spotlight.id = 'rtTourSpotlight';
            spotlight.setAttribute('aria-hidden', 'true');
            spotlight.hidden = true;
            const panel = make('section', 'rt-tour-panel');
            panel.id = 'rtTourPanel';
            panel.tabIndex = -1;
            panel.setAttribute('role', 'dialog');
            panel.setAttribute('aria-modal', 'true');
            panel.setAttribute('aria-labelledby', 'rtTourTitle');
            panel.setAttribute('aria-describedby', 'rtTourStepLabel rtTourBody rtTourSafety');

            const header = make('div', 'rt-tour-header');
            const eyebrow = make('span', 'rt-tour-eyebrow', 'Guided walkthrough');
            const close = makeButton('rtTourClose', 'Close');
            close.setAttribute('aria-label', 'Close walkthrough');
            header.append(eyebrow, close);
            const content = make('div', 'rt-tour-content');
            const tourName = make('p', 'rt-tour-name');
            const description = make('p', 'rt-tour-description');
            const selectorWrap = make('div', 'rt-tour-selector');
            const selectorLabel = make('label', '', 'Page walkthrough');
            selectorLabel.htmlFor = 'rtTourSelect';
            const selector = make('select');
            selector.id = 'rtTourSelect';
            for (const tour of tours) {
                const option = make('option', '', tour.title);
                option.value = tour.id;
                selector.append(option);
            }
            selectorWrap.append(selectorLabel, selector);
            selectorWrap.hidden = tours.length < 2;
            const stepLabel = make('p', 'rt-tour-step-label');
            stepLabel.id = 'rtTourStepLabel';
            const progress = make('progress', 'rt-tour-progress');
            progress.setAttribute('aria-label', 'Walkthrough progress');
            const heading = make('h2', 'rt-tour-title');
            heading.id = 'rtTourTitle';
            heading.tabIndex = -1;
            heading.setAttribute('aria-describedby', 'rtTourStepLabel');
            const body = make('p', 'rt-tour-body');
            body.id = 'rtTourBody';
            const fallback = make('p', 'rt-tour-fallback');
            fallback.id = 'rtTourFallback';
            fallback.hidden = true;
            const safety = make('p', 'rt-tour-safety', 'This tour explains the page. Page controls stay inactive until you close it.');
            safety.id = 'rtTourSafety';
            content.append(tourName, description, selectorWrap, stepLabel, progress, heading, body, fallback, safety);

            const footer = make('div', 'rt-tour-footer');
            const navigation = make('div', 'rt-tour-navigation');
            navigation.setAttribute('aria-label', 'Walkthrough steps');
            const back = makeButton('rtTourBack', 'Back');
            const next = makeButton('rtTourNext', 'Next', true);
            navigation.append(back, next);
            const utilities = make('div', 'rt-tour-utilities');
            const skip = makeButton('rtTourSkip', 'Skip for now');
            const restart = makeButton('rtTourRestart', 'Restart');
            restart.setAttribute('aria-label', 'Restart walkthrough from the beginning');
            const help = make('a', 'rt-tour-help', 'Open full guide');
            help.id = 'rtTourHelp';
            if (guideUrl) help.href = guideUrl;
            else help.hidden = true;
            utilities.append(skip, restart, help);
            footer.append(navigation, utilities);
            const announcer = make('div', 'rt-tour-sr-only');
            announcer.id = 'rtTourAnnouncer';
            announcer.setAttribute('role', 'status');
            announcer.setAttribute('aria-live', 'polite');
            announcer.setAttribute('aria-atomic', 'true');
            panel.append(header, content, footer, announcer);
            overlay.append(spotlight, panel);

            close.addEventListener('click', () => closeTour());
            skip.addEventListener('click', () => closeTour());
            back.addEventListener('click', previousStep);
            next.addEventListener('click', nextStep);
            restart.addEventListener('click', restartTour);
            selector.addEventListener('change', () => {
                const tour = tours.find(item => item.id === selector.value);
                if (!tour || !active) return;
                restoreDisclosures();
                active.tour = selectedTour = tour;
                active.completed = false;
                const saved = readProgress(tour);
                moveTo(saved && !saved.completed ? saved.step : 0, 1);
            });
            help.addEventListener('click', event => {
                if (event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey) closeTour({ restoreFocus: false, announce: false });
            });
            // Keep application-level delegated handlers out of tour controls.
            for (const eventName of ['click', 'dblclick', 'pointerdown', 'pointerup', 'contextmenu']) overlay.addEventListener(eventName, event => event.stopPropagation());
            return { overlay, spotlight, panel, content, tourName, description, selector, stepLabel, progress, heading, body, fallback, back, next, skip, restart, announcer };
        }

        function lockBackground() {
            for (const element of document.body.children) {
                if (element === active.ui.overlay || element === active.space || ['SCRIPT', 'STYLE', 'LINK'].includes(element.tagName)) continue;
                if (!active.locked.has(element)) active.locked.set(element, { inert: element.getAttribute('inert'), 'aria-hidden': element.getAttribute('aria-hidden') });
                if (!element.hasAttribute('inert')) element.setAttribute('inert', '');
                if (element.getAttribute('aria-hidden') !== 'true') element.setAttribute('aria-hidden', 'true');
            }
        }

        function restoreBackground(state) {
            for (const [element, values] of state.locked) {
                for (const name of ['inert', 'aria-hidden']) {
                    const current = element.getAttribute(name);
                    // If the application explicitly changed an attribute while
                    // opening a dialog, keep its newer state.
                    if ((name === 'inert' && current === null) || (name === 'aria-hidden' && current !== 'true')) continue;
                    if (values[name] === null) element.removeAttribute(name);
                    else element.setAttribute(name, values[name]);
                }
            }
        }

        function restoreDisclosures() {
            if (!active) return;
            for (const [details, wasOpen] of active.disclosures) if (!wasOpen && details.isConnected) details.open = false;
            for (const [details, wasOpen] of active.disclosures) if (wasOpen && details.isConnected) details.open = true;
            active.disclosures.clear();
        }

        function observeTarget(target) {
            if (active.target === target) return;
            if (active.target) active.resizeObserver?.unobserve(active.target);
            active.target = target;
            if (target) active.resizeObserver?.observe(target);
        }

        function showFallback(reason) {
            const { fallback, panel } = active.ui;
            let message = '';
            if (reason && !active.completed && !active.noSteps) {
                const step = active.tour.steps[active.index];
                message = reason === 'outside'
                    ? 'This area does not fit in the visible part of this screen. '
                    : 'This area is not currently visible in the page. ';
                message += step.fallback || 'You can read this explanation and continue, or close the tour to change the page view.';
            }
            fallback.textContent = message;
            fallback.hidden = !message;
            panel.setAttribute('aria-describedby', 'rtTourStepLabel rtTourBody' + (message ? ' rtTourFallback' : '') + ' rtTourSafety');
        }

        function renderContent(focus = true) {
            const state = active;
            const { ui, tour } = state;
            const indexes = availableIndexes();
            const position = indexes.indexOf(state.index);
            const step = tour.steps[state.index];
            ui.overlay.dataset.tourId = tour.id;
            ui.overlay.dataset.tourStep = String(state.index);
            ui.overlay.dataset.tourState = state.completed ? 'complete' : 'running';
            ui.selector.value = tour.id;
            ui.tourName.textContent = tour.title;
            ui.description.textContent = tour.description;
            ui.description.hidden = state.completed || position > 0 || !tour.description;
            ui.progress.max = Math.max(indexes.length, 1);
            ui.progress.value = state.completed ? ui.progress.max : Math.max(position + 1, 0);
            ui.stepLabel.textContent = state.completed ? 'Walkthrough finished' : (state.noSteps ? 'No visible steps in this view' : 'Step ' + (position + 1) + ' of ' + indexes.length);
            ui.heading.textContent = state.completed ? 'Walkthrough complete' : (state.noSteps ? 'This view has no available tour areas' : step.title);
            ui.body.textContent = state.completed
                ? 'You have finished the explanations for ' + tour.title + '. Close to return to the page, or replay the walkthrough.'
                : (state.noSteps ? 'The optional areas in this walkthrough are not visible in the current page state. The full guide has the complete instructions. You can close the tour or choose Finish walkthrough.' : step.body);
            ui.back.hidden = state.completed;
            ui.back.disabled = !indexes.some(index => index < state.index);
            ui.skip.hidden = state.completed;
            ui.restart.hidden = state.completed;
            ui.next.textContent = state.completed ? 'Replay walkthrough' : (indexes.some(index => index > state.index) ? 'Next' : 'Finish walkthrough');
            showFallback(!state.target ? 'missing' : '');
            const announcement = ui.stepLabel.textContent + '. ' + ui.heading.textContent;
            if (state.announcement !== announcement) {
                ui.announcer.textContent = announcement;
                state.announcement = announcement;
            }
            if (focus) {
                ui.content.scrollTop = 0;
                ui.heading.focus({ preventScroll: true });
            }
            saveProgress();
            updateLauncher();
        }

        function moveTo(desired, direction = 1, focus = true) {
            if (!active) return;
            active.completed = false;
            let indexes = availableIndexes();
            const choose = () => direction < 0
                ? ([...indexes].reverse().find(index => index <= desired) ?? indexes[0])
                : (indexes.find(index => index >= desired) ?? indexes[indexes.length - 1]);
            let index = choose();
            let target = null;
            // Opening a native details element can expose a second CSS condition.
            // Optional steps that remain hidden must still be skipped.
            while (index !== undefined) {
                target = resolveTarget(active.tour.steps[index], true);
                if (target || !active.tour.steps[index].optional) break;
                indexes = indexes.filter(value => value !== index);
                index = choose();
            }
            active.noSteps = index === undefined;
            active.index = index ?? Math.min(Math.max(desired, 0), active.tour.steps.length - 1);
            observeTarget(target);
            renderContent(focus);
            positionPanel(true);
        }

        function previousStep() {
            if (!active || active.completed) return;
            const previous = availableIndexes().filter(index => index < active.index).pop();
            if (previous !== undefined) moveTo(previous, -1);
        }

        function nextStep() {
            if (!active) return;
            if (active.completed) { restartTour(); return; }
            const next = availableIndexes().find(index => index > active.index);
            if (next !== undefined) { moveTo(next); return; }
            // Completion is recorded only following this explicit Finish action.
            active.completed = true;
            observeTarget(null);
            renderContent();
            positionPanel();
        }

        function restartTour() {
            if (!active) return;
            restoreDisclosures();
            moveTo(0);
        }

        function viewport() {
            const visual = window.visualViewport;
            return { x: visual?.offsetLeft || 0, y: visual?.offsetTop || 0, width: visual?.width || window.innerWidth, height: visual?.height || window.innerHeight };
        }

        const clamp = (value, minimum, maximum) => Math.max(minimum, Math.min(value, Math.max(minimum, maximum)));

        function scrollToTarget(target, panelHeight, view) {
            const narrow = view.width < 640;
            const topbar = document.getElementById('rtTopBar');
            const barRect = topbar?.getBoundingClientRect();
            const top = Math.max(view.y + 16, barRect && barRect.top <= view.y + 16 && barRect.bottom > view.y ? barRect.bottom + 12 : 0);
            const bottom = view.y + view.height - (narrow ? panelHeight + 24 : 20);
            const usable = Math.max(32, bottom - top);
            let rect = target.getBoundingClientRect();
            const outside = rect.top < top || rect.bottom > bottom || rect.left < view.x || rect.right > view.x + view.width;
            if (!outside) return;
            // Immediate scrolling is deliberate for every preference. No smooth
            // motion is introduced, including when reduced motion is requested.
            try { target.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'instant' }); }
            catch { target.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'auto' }); }
            rect = target.getBoundingClientRect();
            const desiredTop = top + (rect.height < usable ? (usable - rect.height) / 2 : 0);
            const delta = rect.top - desiredTop;
            if (Math.abs(delta) > 1) {
                try { window.scrollBy({ top: delta, left: 0, behavior: 'instant' }); }
                catch { window.scrollBy(0, delta); }
            }
        }

        function positionPanel(scroll = false) {
            if (!active) return;
            const { ui, target } = active;
            const view = viewport();
            const gap = view.width < 400 ? 8 : 12;
            const narrow = view.width < 640;
            const width = Math.max(0, Math.min(410, view.width - gap * 2));
            const maximumHeight = Math.max(0, Math.min(view.height - gap * 2, narrow ? Math.max(260, view.height * .64) : view.height - gap * 2));
            Object.assign(ui.overlay.style, { left: view.x + 'px', top: view.y + 'px', width: view.width + 'px', height: view.height + 'px' });
            Object.assign(ui.panel.style, { width: width + 'px', maxHeight: maximumHeight + 'px' });
            active.space.style.height = narrow && target ? (ui.panel.getBoundingClientRect().height + 32) + 'px' : '0px';
            if (scroll && target) scrollToTarget(target, ui.panel.getBoundingClientRect().height, view);

            const panelHeight = ui.panel.getBoundingClientRect().height;
            let rect = target?.isConnected ? target.getBoundingClientRect() : null;
            if (rect) rect = { left: rect.left - view.x, right: rect.right - view.x, top: rect.top - view.y, bottom: rect.bottom - view.y };
            let left = (view.width - width) / 2;
            let top = narrow ? view.height - panelHeight - gap : (view.height - panelHeight) / 2;
            if (rect && !narrow) {
                const options = [
                    [rect.right + 14, rect.top], [rect.left - width - 14, rect.top],
                    [rect.left, rect.bottom + 14], [rect.left, rect.top - panelHeight - 14],
                    [view.width - width - gap, view.height - panelHeight - gap], [gap, gap],
                ].map(([x, y]) => [clamp(x, gap, view.width - width - gap), clamp(y, gap, view.height - panelHeight - gap)]);
                const overlap = ([x, y]) => Math.max(0, Math.min(x + width, rect.right + 8) - Math.max(x, rect.left - 8)) * Math.max(0, Math.min(y + panelHeight, rect.bottom + 8) - Math.max(y, rect.top - 8));
                options.sort((a, b) => overlap(a) - overlap(b));
                [left, top] = options[0];
            }
            left = clamp(left, gap, view.width - width - gap);
            top = clamp(top, gap, view.height - panelHeight - gap);
            Object.assign(ui.panel.style, { left: left + 'px', top: top + 'px' });

            let bounded = null;
            if (rect) {
                const bottomLimit = narrow ? top - 8 : view.height - 4;
                const x1 = Math.max(4, rect.left - 5), x2 = Math.min(view.width - 4, rect.right + 5);
                const y1 = Math.max(4, rect.top - 5), y2 = Math.min(bottomLimit, rect.bottom + 5);
                if (x2 - x1 > 4 && y2 - y1 > 4) bounded = { left: x1, top: y1, width: x2 - x1, height: y2 - y1 };
            }
            ui.spotlight.hidden = !bounded;
            ui.overlay.dataset.hasTarget = String(Boolean(bounded));
            if (bounded) {
                for (const [property, value] of Object.entries(bounded)) ui.spotlight.style[property] = value + 'px';
                showFallback('');
            } else showFallback(target ? 'outside' : 'missing');
            ui.overlay.classList.add('is-ready');
        }

        function scheduleLayout() {
            if (!active || active.layoutFrame) return;
            active.layoutFrame = requestAnimationFrame(() => {
                if (!active) return;
                active.layoutFrame = 0;
                positionPanel();
            });
        }

        function refreshTarget() {
            if (!active) return;
            const dialog = foreignDialog();
            if (dialog) { yieldToDialog(dialog); return; }
            lockBackground();
            if (!active.completed) {
                const indexes = availableIndexes();
                if (active.noSteps || !indexes.includes(active.index)) { moveTo(active.index, 1); return; }
                const target = resolveTarget(active.tour.steps[active.index], true);
                const changed = target !== active.target;
                observeTarget(target);
                renderContent(false);
                if (changed && !target) active.ui.announcer.textContent = 'The highlighted area is no longer visible. The explanation is still available.';
            }
            positionPanel();
        }

        function scheduleRefresh() {
            if (!active || active.refreshFrame) return;
            active.refreshFrame = requestAnimationFrame(() => {
                if (!active) return;
                active.refreshFrame = 0;
                refreshTarget();
            });
        }

        function focusableElements(container) {
            return [...container.querySelectorAll('a[href], button, input, select, textarea, [tabindex]')].filter(element => !element.disabled && element.tabIndex >= 0 && !element.closest('[inert], [hidden]') && element.getClientRects().length && window.getComputedStyle(element).visibility !== 'hidden');
        }

        function onKey(event) {
            if (!active) return;
            const dialog = foreignDialog();
            if (dialog) { yieldToDialog(dialog); return; }
            // These listeners exist only during a tour. They stop the board's
            // Ctrl+K, stage arrows, and global navigation shortcuts from running.
            event.stopImmediatePropagation();
            if (event.type !== 'keydown') return;
            if (event.key === 'Escape') { event.preventDefault(); closeTour(); return; }
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); return; }
            if (event.key === 'Tab') {
                const candidates = focusableElements(active.ui.panel);
                const current = document.activeElement;
                const index = candidates.indexOf(current);
                if (!candidates.length) { event.preventDefault(); active.ui.panel.focus({ preventScroll: true }); }
                else if (event.shiftKey && index <= 0) { event.preventDefault(); candidates[candidates.length - 1].focus({ preventScroll: true }); }
                else if (!event.shiftKey && (index < 0 || index === candidates.length - 1)) { event.preventDefault(); candidates[0].focus({ preventScroll: true }); }
                return;
            }
            const textControl = event.target instanceof Element && (event.target.matches('input, select, textarea') || event.target.isContentEditable);
            if (!textControl && !event.ctrlKey && !event.metaKey && !event.altKey && !event.shiftKey && (event.key === 'ArrowLeft' || event.key === 'ArrowRight')) {
                event.preventDefault();
                if (event.key === 'ArrowLeft') previousStep();
                else if (!active.completed && availableIndexes().some(index => index > active.index)) nextStep();
            }
        }

        function onFocus(event) {
            if (!active || active.ui.panel.contains(event.target)) return;
            const dialog = foreignDialog();
            if (dialog) { yieldToDialog(dialog); return; }
            event.stopImmediatePropagation();
            active.ui.heading.focus({ preventScroll: true });
        }

        function blockBackground(event) {
            if (!active || active.ui.panel.contains(event.target)) return;
            const dialog = foreignDialog();
            if (dialog) { yieldToDialog(dialog); return; }
            event.preventDefault();
            event.stopImmediatePropagation();
        }

        function blockScroll(event) {
            if (active && !active.ui.panel.contains(event.target)) event.preventDefault();
        }

        function onResize() {
            scheduleRefresh();
        }

        function onDialogOpening(event) {
            if (active && !active.ui.overlay.contains(event.target)) yieldToDialog(event.target);
        }

        function activeListeners(add) {
            const method = add ? 'addEventListener' : 'removeEventListener';
            for (const type of ['keydown', 'keyup', 'keypress']) document[method](type, onKey, true);
            document[method]('focusin', onFocus, true);
            for (const type of ['click', 'pointerdown', 'dblclick', 'submit']) document[method](type, blockBackground, true);
            document[method]('wheel', blockScroll, { passive: false, capture: true });
            document[method]('touchmove', blockScroll, { passive: false, capture: true });
            document[method]('scroll', scheduleLayout, true);
            for (const type of ['show.bs.modal', 'show.bs.offcanvas']) document[method](type, onDialogOpening, true);
            window[method]('resize', onResize);
            window.visualViewport?.[method]('resize', onResize);
            window.visualViewport?.[method]('scroll', scheduleLayout);
        }

        function yieldToDialog(dialog) {
            closeTour({ restoreFocus: false, message: 'Walkthrough paused because another dialog opened. Resume the page tour after closing that dialog.' });
            let attempts = 0;
            const transferFocus = () => {
                if (active || !dialog?.isConnected || dialog.contains(document.activeElement) || foreignDialog() !== dialog) return;
                // A board drawer can open while its parent was inert, causing its
                // initial focus() call to be ignored. Its descendants can also
                // remain hidden for the first frame of the drawer transition.
                // Wait briefly for an actually visible control, then verify the
                // focus transfer. The dialog's own trap remains responsible.
                const preferred = dialog.querySelector('#bdPaletteInput, #bdDrawerClose, #rtMobileDrawerClose, [autofocus]');
                const candidates = focusableElements(dialog);
                const target = preferred && candidates.includes(preferred) && inspectElement(preferred)
                    ? preferred : candidates.find(element => inspectElement(element));
                target?.focus({ preventScroll: true });
                if (!dialog.contains(document.activeElement) && ++attempts < 60) requestAnimationFrame(transferFocus);
            };
            requestAnimationFrame(transferFocus);
        }

        function clearPending() {
            pending = null;
            pendingObserver?.disconnect();
            pendingObserver = null;
            cancelAnimationFrame(pendingFrame);
            pendingFrame = 0;
        }

        function checkPending() {
            if (!pending || pendingFrame) return;
            pendingFrame = requestAnimationFrame(() => {
                pendingFrame = 0;
                if (!pending || foreignDialog()) return;
                const tour = pending;
                clearPending();
                startTour(tour);
            });
        }

        function startTour(tour) {
            if (active) { active.ui.heading.focus({ preventScroll: true }); return; }
            selectedTour = tour;
            if (foreignDialog()) {
                pending = tour;
                announceNotice('Close the open dialog to begin this page tour. The walkthrough will then open automatically.');
                if (!pendingObserver) {
                    pendingObserver = new MutationObserver(checkPending);
                    pendingObserver.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'style', 'hidden', 'open', 'aria-modal', 'aria-hidden'] });
                }
                checkPending();
                return;
            }
            clearPending();
            announceNotice('');
            const ui = createUi();
            const space = make('div', 'rt-tour-page-space');
            space.setAttribute('aria-hidden', 'true');
            space.setAttribute('inert', '');
            const previousFocus = document.activeElement;
            active = {
                tour, index: 0, completed: false, noSteps: false, ui, space, target: null,
                locked: new Map(), disclosures: new Map(), announcement: '', layoutFrame: 0, refreshFrame: 0,
                previousFocus, previousFocusId: previousFocus?.id || '',
                hadOpenClass: document.documentElement.classList.contains('rt-tour-is-open'),
                observer: null, resizeObserver: null,
            };
            document.body.append(space, ui.overlay);
            document.documentElement.classList.add('rt-tour-is-open');
            if (typeof ResizeObserver !== 'undefined') {
                active.resizeObserver = new ResizeObserver(scheduleLayout);
                active.resizeObserver.observe(ui.panel);
            }
            const saved = readProgress(tour);
            moveTo(saved && !saved.completed ? saved.step : 0, 1, false);
            // Move focus before marking the previously focused page inert.
            ui.heading.focus({ preventScroll: true });
            lockBackground();
            activeListeners(true);
            active.observer = new MutationObserver(mutations => {
                if (!active) return;
                const external = mutations.some(mutation => {
                    if (active.ui.overlay.contains(mutation.target) || mutation.target === active.space) return false;
                    if (mutation.type === 'childList' && [...mutation.addedNodes, ...mutation.removedNodes].every(node => node === active.space || node === active.ui.overlay)) return false;
                    return true;
                });
                if (external) scheduleRefresh();
            });
            active.observer.observe(document.body, { subtree: true, childList: true, attributes: true, attributeFilter: ['class', 'style', 'hidden', 'open', 'inert', 'aria-hidden', 'aria-modal', 'id'] });
            scheduleLayout();
        }

        function closeTour(options = {}) {
            if (!active) return;
            saveProgress();
            const state = active;
            state.observer?.disconnect();
            state.resizeObserver?.disconnect();
            cancelAnimationFrame(state.layoutFrame);
            cancelAnimationFrame(state.refreshFrame);
            activeListeners(false);
            restoreDisclosures();
            if (!state.hadOpenClass) document.documentElement.classList.remove('rt-tour-is-open');
            restoreBackground(state);
            state.ui.overlay.remove();
            state.space.remove();
            active = null;
            updateLauncher();
            if (options.announce !== false) announceNotice(options.message || (state.completed
                ? 'Walkthrough complete. You can replay the page tour whenever you need a refresher.'
                : 'Walkthrough paused. Use Resume page tour to continue from this step.'));
            if (options.restoreFocus !== false && !foreignDialog()) {
                const former = state.previousFocus?.isConnected ? state.previousFocus : (state.previousFocusId ? document.getElementById(state.previousFocusId) : null);
                const target = former && former !== document.body && former !== document.documentElement && !former.disabled && inspectElement(former) ? former : document.getElementById('rtTourLauncher');
                if (target && inspectElement(target)) target.focus({ preventScroll: true });
            }
        }

        source.dataset.rtWalkthroughReady = 'true';
        launcher.type = 'button';
        launcher.classList.add('rt-tour-launcher');
        launcher.setAttribute('aria-haspopup', 'dialog');
        launcher.setAttribute('aria-controls', 'rtTourPanel');
        launcher.hidden = false;
        launcher.addEventListener('click', () => startTour(selectedTour));
        updateLauncher();
        window.addEventListener('storage', event => {
            if (active || event.storageArea !== storage) return;
            for (const tour of tours) if (event.key === null || event.key === keyFor(tour)) records.delete(tour.id);
            updateLauncher();
        });
        window.addEventListener('pagehide', () => {
            clearPending();
            closeTour({ restoreFocus: false, announce: false });
        });
        window.addEventListener('pageshow', updateLauncher);

        // No query-string inspection or first-visit autostart. Only an explicit,
        // server-validated guide link may supply this matching tour ID.
        const requested = typeof data.autoStart === 'string' ? tours.find(tour => tour.id === data.autoStart) : null;
        if (requested) requestAnimationFrame(() => startTour(requested));
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize, { once: true });
    else initialize();
})();
