# RepairTrack UI/UX Deep Research — Findings and Adoption Matrix

**Status:** Research reviewed; decisions recorded  
**Review date:** 30 November 2026  
**Primary source:** User-uploaded *Deep Research Findings for RepairTrack UI/UX.docx* (7 pages)  
**Implementation branch:** `MVP-Visual-Implementation-2026-11-30`  
**Frozen UAT branch:** `MVP-Cross-Role-Browser-Evidence-2026-11-29` — do not modify

## 1. Evidence handling

This matrix separates three things:

1. **Report findings** — faithfully summarized from the uploaded seven-page report. Page numbers refer to that export.
2. **Decision** — how the recommendation applies to RepairTrack, not a claim that it has already been implemented.
3. **Independent technical checks** — primary documentation used to verify selected accessibility and browser-platform claims.

The uploaded export contains numbered citation markers (for example, `【15†L282-L290】`) but does not include the bibliography or source URLs that map those markers to the original research. Those original sources therefore cannot be individually quality-assessed from this export. The report remains the source for the design recommendations; the external references below independently verify selected technical requirements.

## 2. Adoption matrix

| Report area / finding | Decision | RepairTrack application and rationale | Implementation target | Validation |
|---|---|---|---|---|
| Sidebar + top bar; collapsible icon rail; active navigation; summary KPI strip; responsive grid (p.1) | **Adopt / Adapt** | Keep the current role-specific staff shell. Improve consistency and responsive behavior rather than rebuilding the navigation or forcing every role into the same dashboard. Use KPI strips only where metrics help the role's task. | `css/workspace-design.css`, staff shell templates, role overview pages | Desktop/tablet/mobile screenshots; keyboard navigation; active-page state; no horizontal overflow |
| Twelve-column dashboard grid and skeleton placeholders (p.1) | **Adapt / Investigate** | CSS Grid/Flex is appropriate, but do not force a fixed 12-column layout where existing content needs simpler grids. Add skeletons only for genuinely asynchronous content with measurable loading delay; do not show fake loading for server-rendered pages. | Existing dashboard and overview grid rules | Responsive layout checks; verify skeleton does not replace meaningful server-rendered content |
| Cashier single-screen POS-style dialogue, large tap targets and quick-add drawer (p.1) | **Adapt** | Keep essential payment/pickup information visible in a concise flow. Do not add steps or alter cashier, payment, COD, receipt, or custody behavior as a visual task. A drawer is optional and must not hide totals or confirmation details. | Cashier screen/dialog CSS and templates, only after source audit | Cashier browser flow; keyboard operation; tap-target review; verify no duplicate submission or premature success |
| Kanban columns with state, counts/WIP limits; concise cards; urgency cues (pp.1–2) | **Adopt / Adapt** | Retain the repair status board and its established workflow states. Make column labels/counts and WIP information easy to scan; keep card faces concise and leave detailed history in the ticket view. Color must not be the only status signal. | Existing queue/status-board templates and `css/workspace.css` | Existing queue/board browser tests; theme contrast; screen-width and status-label checks |
| Drag-and-drop status movement with clear drop targets (p.2) | **Investigate / Defer** | Do not add drag-and-drop in the first motion batches. Moving a repair between stages can have business consequences. It requires authorization parity, server confirmation, failure rollback, keyboard/touch alternatives and audit integrity. A decorative drag interaction is not worth that risk. | Separate future functional proposal only, not visual polish | If separately approved: role/branch permission tests, keyboard alternative, pointer alternative, server-confirmed state and audit tests |
| Swimlanes by technician or priority (p.2) | **Reject for current scope** | The report itself presents swimlanes as optional for complex teams. They add density and are not justified by the current student-scale workflow. | None | Reconsider only if real workload evidence shows the board cannot be scanned without them |
| Mobile: prioritize KPIs, collapse navigation, stacked cards or scrollable tables, hide secondary actions, tap tooltips (p.2) | **Adopt / Adapt** | Do not shrink desktop layouts. Preserve key actions, use the existing mobile dock, convert suitable staff data tables to labelled record cards, and keep genuinely tabular data scrollable where card conversion harms comparison. Replace hover-only information with a keyboard- and touch-accessible disclosure. | Responsive workspace CSS, affected table templates and chart/tooltip components | 1440, 1024, 768, 390 and 320px; keyboard and touch; no overflow; verify table labels remain available to assistive technology |
| Touch targets of at least 48px (p.2) | **Adopt as project target** | Use 48px as the preferred target for primary mobile actions and navigation. This is a stronger design target than WCAG 2.2 AA's 24 CSS-pixel minimum criterion and must not be misrepresented as the WCAG minimum. | Mobile buttons, dock, menus and critical actions | Measure actual rendered target dimensions and spacing; inspect at 320/390px |
| Purposeful micro-interactions; short hover/press/loading/row feedback; avoid decorative or long animations (pp.2–3) | **Adopt** | Use motion only when it explains focus, activation, expansion, pending work, or a confirmed state change. Keep important operations immediately responsive. Never make an animation look like a server-confirmed success before the response arrives. | Shared motion tokens and role-specific components | Browser interaction tests; failure/pending/success states; reduced-motion checks |
| CSS transitions on transform/opacity; avoid `transition: all`; use short natural easing (p.3) | **Adopt with technical nuance** | Explicitly list properties; never use blanket `transition: all`. Prefer transform/opacity for movement and entrances. Color, border and shadow transitions may remain for small feedback where appropriate, but avoid animating layout-affecting properties such as width/height when they cause repeated layout. The report's “transform/opacity only” is a useful performance default, not an absolute ban on color feedback. | Existing transitions in `css/workspace-design.css` and `css/dashboard.css`; future shared tokens | Inspect computed transitions; profile/observe layout changes; test rapid interaction and reduced motion |
| View Transitions API for page changes (p.3, p.5) | **Investigate / Defer** | The report describes this as Chrome-only/nascent. Current MDN documentation describes same-document and multi-page transitions and broader modern-browser availability; however, older browser support and app navigation architecture still require checking. It is not needed for a server-rendered PHP application's first polish batch. Any future use must have a no-transition fallback and honor reduced motion. | Optional isolated prototype, not a global navigation dependency | Target-browser compatibility matrix; MPA navigation test; reduced-motion test; no dependency on the API |
| Reduced-motion preference (pp.3–4) | **Adopt** | Preserve and verify `prefers-reduced-motion: reduce`. Non-essential transitions and movement should be removed or minimized without hiding state or focus feedback. Test both the staff shell and legacy/public pages; do not assume one scoped rule covers the whole application. | Shared CSS and legacy/public styles after audit | Emulated reduced-motion browser tests; verify no non-essential movement and controls remain understandable |
| Semantic HTML, labelled controls, visible focus, dialog focus management, Escape/close behavior (p.3) | **Adopt / Adapt** | Audit current forms and overlays before replacing them. Prefer native `<dialog>` when it fits the existing markup and browser target; otherwise ensure the custom overlay traps/restores focus and supports Escape where safe. Do not change confirmation semantics for financial or custody actions. | Modal/dialog templates and shared form CSS/JS | Keyboard-only tests; initial focus; tab containment; close button; Escape; focus restoration |
| Dynamic announcements with `aria-live="polite"` (p.3) | **Adopt selectively** | Announce meaningful queue, request and operation feedback without moving focus or flooding assistive technology. Prefer a persistent live-region container present in initial markup; use polite announcements for routine updates and assertive alerts only for urgent errors. | Notification/status components and relevant AJAX/JS updates | Screen-reader/manual test where available; verify announcement and no focus stealing |
| Persistent, dismissible toasts (p.3–4) | **Adapt** | Important actionable messages should remain available until dismissed or acted on. Routine low-priority confirmations may be brief only when the same information is also available in durable page state/history. All toasts need a close mechanism and an accessible announcement; do not create a toast that blocks cashier work. | Shared notification component, after current notification audit | Keyboard close, screen-reader announcement, persistence behavior and no focus theft |
| Text contrast at least 4.5:1 (p.4) | **Adopt** | Apply WCAG 2.2 AA normal-text contrast as a release criterion. Test all three themes, status badges, muted text, form controls, focus indicators and disabled states; the current theme test's four token pairs are not a full-page accessibility audit. | Theme tokens and all affected staff/public components | Automated contrast checks plus manual review; test semantic status colors and non-text contrast |
| Lightweight PHP/CSS/JS; vanilla JS or small libraries; avoid heavy frameworks (p.4–6) | **Adopt** | Keep server-rendered PHP, CSS and existing JavaScript. Do not introduce React, Angular, Vue, Bootstrap, GSAP, Lottie or a UI framework for micro-interactions. Use a library only after a concrete need, compatibility check and maintenance justification. | Architecture-wide guardrail | Review dependencies and bundle/runtime impact for any proposed addition |
| Chart.js/LiteChart, Alpine.js, Headless UI, IntersectionObserver, animation libraries (pp.4–5) | **Investigate only when needed** | Existing charts and controls should be audited before introducing another library. Headless UI is not a drop-in fit without its expected stack. IntersectionObserver is appropriate for lazy loading when there is actual deferred content, not decorative scroll reveals. | Specific chart or deferred-content prototype only | Demonstrate clear value, browser support, accessibility, bundle cost and fallback |
| Performance: defer non-critical JS, lazy-load large media, reduce reflows and DOM churn (p.4) | **Adopt** | Prioritize real bottlenecks; avoid adding animation code or loading dependencies globally. Lazy-load only below-the-fold media that benefits from it. | Page scripts, media and high-density lists | Baseline performance profile; check layout shifts, long tasks and image loading |
| Lighthouse score target 90+ (p.6) | **Investigate** | Do not promise a score without a reproducible baseline, consistent test environment and selected page set. Use Lighthouse as a diagnostic, not the sole acceptance criterion. | Performance audit phase | Record baseline and post-change runs for representative public and staff pages |
| Mobile refactor, accessibility audit, performance check and stakeholder UAT (pp.6–7) | **Adopt** | These remain explicit validation gates. Automated checks supplement—not replace—manual role-based acceptance. The Windows/XAMPP UAT branch remains separate and frozen. | Phase 5 regression and Phase 6 handoff | Viewport, keyboard, reduced-motion, contrast, screen-reader and user acceptance evidence |

## 3. Current implementation baseline — source inspection

Reviewed at implementation branch `bcd976a4fd4ecceba16e5fbd72b2ed164afa7eec` (latest application-code commit in this branch is `c35f2935865d116cf857fd682fb126b12fe15b43`; later commits at review time are documentation-only).

### Existing behavior observed

- `css/workspace-design.css` already defines the three theme palettes and responsive staff shell.
- The staff shell already has short explicit transitions for sidebar width, top-bar colors, navigation, overview panels, overview actions and form controls.
- The staff shell has a `prefers-reduced-motion: reduce` override. The broad rule and a later component-scoped rule are both present; their overlap should be reviewed for clarity and coverage.
- The staff sidebar animates its width (180ms). Since the shell reserves space using the sidebar width token, this is a candidate for removal or replacement with a less layout-intensive treatment.
- The menu/dropdown is built with native `details/summary`; the current script supports Ctrl/Cmd+K, Escape, and focus restoration. Its open/close presentation is not currently a defined motion pattern.
- The staff shell transitions color/background/border/shadow as well as transform. These are explicit transitions, not `transition: all`.
- `css/dashboard.css` has legacy transitions around 200–220ms for navigation, metric cards, dashboard cards, buttons and intake controls. The inspected file did not show an equivalent reduced-motion block; verify whether the relevant legacy pages are still active and covered before changing them.
- `js/workspace-design.js` applies theme/density/rail preferences and menu behavior; it does not currently implement View Transitions or motion orchestration.
- The theme visual browser test checks Ember/Tide/Linen palette values, four text contrast pairs, board rendering and overflow at 1440/1024/768/390/320px. It does not by itself prove full WCAG conformance or reduced-motion/keyboard/screen-reader behavior.

### Immediate gaps to resolve in Phase 2

1. Define one coherent motion token/easing vocabulary rather than accumulating per-selector durations.
2. Decide whether sidebar width should snap while labels/icons use a subtle opacity/transform treatment.
3. Define dropdown/dialog/toast behavior before implementing any new entrance/exit motion.
4. Verify reduced-motion coverage on legacy dashboard and public/customer pages.
5. Add browser checks for reduced motion and keyboard/focus; retain contrast and responsive checks.
6. Inspect customer portal and cashier/technician flows before mapping motion selectors; do not infer their behavior from the staff shell.

## 4. Independently checked technical references

These sources verify selected technical statements; they do not replace the uploaded report's original source bibliography.

- MDN, [Using CSS transitions](https://developer.mozilla.org/en-US/docs/Web/CSS/Guides/Transitions/Using): explicit transition-property control and transition behavior.
- MDN, [Using media queries for accessibility](https://developer.mozilla.org/en-US/docs/Web/CSS/Guides/Media_queries/Using_for_accessibility): `prefers-reduced-motion` and reducing non-essential movement.
- W3C, [WCAG 2.2 Success Criterion 1.4.3 — Contrast (Minimum)](https://www.w3.org/TR/WCAG22/#contrast-minimum): 4.5:1 for normal text; 3:1 for large text, subject to stated exceptions.
- MDN, [HTML `<dialog>` element](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/dialog): focus handling and modal inertness provided by `showModal()`.
- MDN, [ARIA live regions](https://developer.mozilla.org/en-US/docs/Web/Accessibility/ARIA/Guides/Live_regions): polite/ assertive announcements and the importance of establishing live regions before updating them.
- MDN, [View Transition API](https://developer.mozilla.org/en-US/docs/Web/API/View_Transition_API): same-document and multi-page transitions; compatibility must still be checked against RepairTrack's target browsers.
- W3C, [WCAG 2.2 Success Criterion 2.5.7 — Dragging Movements](https://www.w3.org/TR/WCAG22/#dragging-movements): dragging functionality needs a single-pointer alternative that does not require dragging, unless an exception applies.

## 5. Decision summary

### Adopt
- Existing sidebar/top-bar shell and responsive CSS Grid/Flex patterns.
- Concise repair-board cards with clear stage, counts and urgency.
- Short, purposeful interactions with explicit properties.
- Reduced-motion support, visible focus, semantic controls and accessible status announcements.
- WCAG AA normal-text contrast and a preferred 48px target for primary mobile controls.
- Lightweight PHP/CSS/vanilla-JS architecture.

### Adapt
- Mobile table-to-card conversion based on data semantics.
- POS-like cashier layout without changing transaction workflow.
- Persistent notifications for important/actionable messages, with durable page state for routine messages.
- Color/border feedback alongside transform/opacity where the feedback remains brief and low-cost.

### Investigate / defer
- Drag-and-drop status movement and swimlanes.
- View Transitions API.
- New chart/reactivity/animation libraries.
- IntersectionObserver where actual lazy loading is needed.
- Lighthouse 90+ target after a measured baseline.

### Reject for current scope
- Heavy front-end frameworks and generic UI-kit replacement.
- Decorative full-page transitions, parallax, endless motion, GSAP/Lottie for routine micro-interactions.
- Automatic complex notification dismissal that hides important information.
- Any visual change that alters server-side outcomes, permissions, financial records, custody or audit semantics.

## 6. Next gate

**Phase 1 / Gate R0: Complete.** The uploaded report has been reviewed, selected technical claims independently checked, and its findings mapped to RepairTrack with explicit decisions.

**Next:** Phase 2 — finalize the motion specification and map it to actual PHP/CSS/JS components. No new animation implementation batch begins until this specification and the target-page audit are complete.
