# RepairTrack Motion Specification

**Status:** Phase 2 complete; P1–P4 implemented and focused CI-verified; Phase 5 cross-role quality review pending  
**Date:** 2 December 2026  
**Branch:** `MVP-Visual-Implementation-2026-11-30`  
**Research traceability:** `docs/ui-ux-research-traceability.md`

## 1. Purpose and boundaries

This specification defines how motion should communicate navigation, interaction, disclosure and feedback across RepairTrack. It is deliberately conservative: operational confidence and fast task completion matter more than visual spectacle.

This is a visual/interaction specification only. It does not authorize changes to repair state, quote approval, payment, refunds, custody, COD, role permissions, branch scoping, audit records, database schema or server-side workflow.

The specification phase is complete. The implementation record below documents the subsequent CSS-only batches and their verification evidence.

## 2. Shared motion tokens

Use these as starting values for the first prototype. Adjust only with browser evidence and consistency review.

| Token | Duration | Intended use |
|---|---:|---|
| `--rt-motion-instant` | 0ms | Focus outline, immediate state/visibility, reduced-motion fallback |
| `--rt-motion-press` | 90ms | Tiny pointer press response |
| `--rt-motion-fast` | 120ms | Hover/focus color and small icon feedback |
| `--rt-motion-standard` | 160ms | Control border/background feedback, navigation selection |
| `--rt-motion-panel` | 220ms | Small panel/drawer entrance, only where an existing component supports it |
| `--rt-motion-emphasis` | 260ms | One-off chart/data emphasis, only if the data is already loaded |

Easing vocabulary:

- `--rt-ease-enter: cubic-bezier(0, 0, 0.2, 1)` — entering/appearing content.
- `--rt-ease-exit: cubic-bezier(0.4, 0, 1, 1)` — leaving/collapsing content.
- `--rt-ease-standard: cubic-bezier(0.2, 0, 0, 1)` — small state changes.

Rules:

- Explicitly list transitioned properties. Never use `transition: all`.
- Prefer `transform` and `opacity` for movement/appearance.
- Brief color, border-color and shadow feedback is allowed for controls and active states; it is not an instruction to animate every surface.
- Do not animate width, height, padding, margin, grid tracks or other layout-affecting properties in routine interactions.
- Keep focus indicators immediate and high-contrast; do not fade or move focus rings.
- No bounce, elastic easing, parallax, animated gradients, or long travel distances in operational views.
- If a control action is immediate, no transition is preferable to a gratuitous animation.

## 3. Component behavior catalogue

| Component / trigger | Standard behavior | Motion | Reduced-motion / alternative | Acceptance checks |
|---|---|---|---|---|
| Sidebar rail toggle | Sidebar and content geometry switch cleanly between wide/narrow | **Snap** width/layout; do not animate sidebar width | Same snap behavior | No mismatch between sidebar width and content offset; no layout-jank |
| Sidebar/dock navigation hover | Subtle feedback identifies hover target | 120–150ms color/background; at most 2px translate for desktop hover | Color/background only; no transform | Keyboard focus remains visible; touch does not depend on hover |
| Navigation active state | Active route is obvious after navigation | 140–160ms color/background only where state changes in-page | Immediate state | Full-page navigation remains predictable; current-page semantics retained |
| Button hover | Small visual affordance, not a jump | 120–160ms color/border/shadow; optional maximum 1–2px transform on marketing-only buttons | Color change only | No change to hit area; no hover-only information |
| Button press | Immediate tactile response | 90ms maximum, 1px translate/scale only if it does not alter layout | No movement; maintain pressed/active state | No double submit; no delayed action |
| Input/select/textarea | Focus ring appears immediately; border/background may respond | 140ms border/background/shadow; focus outline immediate | Immediate focus state | Contrast, keyboard focus, validation text and labels preserved |
| Native `details/summary` disclosure | Open/close immediately with native keyboard and touch behavior | No custom animation in initial batches | Native behavior | Enter/Space, Escape where supported by existing script, focus remains coherent |
| Search/filter submit | Submit normally; results render on server response | No speculative result animation | Same | URL/filter semantics unchanged; no loading state claiming results before response |
| Queue/status board | Existing columns/cards render from server data | No animated reordering or lane movement | Same | No drag-and-drop; status label remains textual and semantic |
| Technician device update | Existing review then save flow; success only after server save and redirect | No pre-confirmation success animation; durable server-rendered notice after save | Same | Review/edit/save, CSRF, version and authorization tests remain unchanged |
| Cashier review/payment/refund/handover | Existing review then confirm flow; success only after server confirms | No optimistic success, animated total, or automatic dismissal | Same | Totals, idempotency, audit, payment and custody behavior unchanged |
| Customer tracking / estimate decision | Static timeline and explicit server-posted decisions | No decorative timeline entrance; no optimistic approve/decline animation | Same | Private tracking, PIN, exact revision, error and confirmation behavior unchanged |
| Inline status/alert | Keep important status visible in document flow | No toast conversion; no auto-dismiss | Same | Existing `role=status` / `role=alert` semantics retained |
| Menu/dropdown | Native `details` menu opens/closes | No custom entrance/exit until a robust progressive enhancement is justified | Native open/close | Escape, focus restoration, outside click and no-JS behavior remain intact |
| Modal/drawer | No shared modal pattern was identified in audited role flows | 220ms only if a future approved component exists | Instant show/hide; focus behavior still required | Focus management, Escape, close control, keyboard/touch and server semantics |
| Analytics chart | Data remains readable without motion | Up to 260ms only for a meaningful, already-loaded data emphasis | Static chart and labels | No delayed rendering or misleading count animation |
| Landing-page reveal | Marketing content may reveal gently | Existing 550ms reveal is too slow for operational interaction; keep outside staff shell and review separately | Content visible immediately | No hidden content when observer unsupported or motion reduced |
| Landing scroll cue | Decorative cue only | Existing 1.6s infinite loop is not needed for task success; defer its removal/reduction to landing-page polish | No continuous movement | Scroll cue is not the only way to discover page content |

## 4. Server-confirmed state rules

The following workflows are deliberately server-rendered and multi-step. Motion must not obscure or shortcut their behavior.

### Technician

- `admin/device.php` handles a review/edit/save sequence.
- The final save calls `consoleSave()`, removes the one-use session form state, sets a saved notice, and redirects.
- A success indicator may appear only on the subsequent server-rendered response.
- Do not add client-side optimistic status changes, auto-advance, or drag-to-change-status.

### Cashier

- `admin/cash.php` handles bill issue/cancel, payment, void, correction/refund and handover through review and confirmation.
- Confirmed operations call the corresponding server repository action, set a session notice, and redirect.
- Never animate a payment as received, a refund as complete, a bill as issued, or custody as transferred before the server response.
- Preserve review/edit/confirm, one-use form state, version checks, CSRF and existing idempotency behavior.

### Customer

- `views/public/tracking.php` renders the tracking timeline, quote decisions and customer interaction forms.
- Approve/decline, reply, withdraw and request actions are server submissions.
- Keep the timeline calm and readable. Do not animate a decision into an approved/declined state before server confirmation.
- Existing `role=status` and `role=alert` notices remain in normal reading order.

## 5. Existing source audit

Reviewed against implementation branch HEAD `3cea3437841d58060939823b4836938be9a9dd76`. This is a source-level audit, not a claim of new browser verification.

### Shared staff workspace

- `css/workspace-design.css` has explicit 140–180ms transitions for navigation, top bar, forms, overview panels and actions.
- It already has a scoped `prefers-reduced-motion: reduce` override.
- The sidebar's `width 180ms` transition is the clearest layout-animation risk. The root `--rt-sidebar` variable also changes the staff content's desktop padding; that padding is not transitioned, so the sidebar can move out of sync with the content. **Decision: remove width animation and let rail geometry snap.**
- Sidebar/dock links use a 2px hover translate and 1px press translate. Keep the hover treatment only for pointer-capable desktop; touch and reduced-motion should not rely on movement.
- The native `details` menu is controlled by `js/workspace-design.js`; it supports Ctrl/Cmd+K, Escape and focus restoration. Keep native disclosure rather than adding a custom animated menu.
- `js/workspace.js` provides native details interactions for trend/help disclosures and floating labels for collapsed navigation. No motion orchestration is needed there for the first prototype.

### Legacy dashboard and role consoles

- `css/dashboard.css` has explicit 200–220ms transitions on navigation, metric cards, dashboard cards, buttons and intake controls.
- `css/base.css` supplies a global reduced-motion rule for all descendants, including legacy pages. A second reduced-motion rule repeats the same broad behavior later in the file. This duplication is a maintainability observation, not a demonstrated functional failure; do not consolidate it in the first prototype unless tests prove safe.
- `views/console/home.php` is shared across technician, manager, intake, courier, viewer and cashier roles. Technician queue and status board use server-rendered tables/cards and native details. No drag-and-drop or live status animation exists in the audited view.
- The same home view's cash lookup uses a normal GET filter and server-rendered records.

### Technician and cashier detail workflows

- `admin/device.php` uses a one-use session form and explicit review/edit/save POST intents; successful save redirects after `consoleSave()`.
- `views/payments/desk.php` renders cashier action forms and server-provided `role=status` / `role=alert` messages.
- `admin/cash.php` validates the review and then calls server-side issue/payment/refund/void/handover operations. Keep these states non-optimistic.

### Customer tracking

- `views/public/tracking.php` renders a static repair timeline and server-submitted estimate/customer-interaction actions.
- `css/public.css` currently has no transition or animation declarations. This restrained static presentation is intentional and should be preserved in the first implementation batches.
- `js/public-tracking.js` handles private-link form population and validation only; no animated status updates exist.
- `css/base.css` already provides global reduced-motion support; public pages should continue to inherit it.

### Landing page (separate, lower priority)

- `css/landing.css` includes a 1.6-second infinite scroll cue, 200ms button/process-card hover effects, and a 550ms reveal transition.
- `js/landing.js` skips reveal observation and video playback when reduced motion is requested. `css/landing.css` also includes a reduced-motion override.
- Keep landing-page motion separate from operational staff/customer interactions. Revisit the infinite scroll cue and reveal duration in a later marketing-page batch; do not mix it into the first operational prototype.

## 6. Accessibility and responsive requirements

- Reduced motion: verify `prefers-reduced-motion: reduce` on staff, legacy dashboard, cashier, technician detail, customer tracking and landing page. Remove nonessential movement; keep state/focus feedback understandable.
- Focus: visible focus must be immediate, never dependent on hover or transition completion. Do not add modal behavior without focus entry, containment where modal, Escape/close rules and focus restoration.
- Touch: 48px is the project's preferred target for primary mobile actions. It is a design target, not the WCAG 2.2 AA minimum target-size criterion. Existing 44px controls need a separate usability audit; do not indiscriminately inflate dense tables.
- Contrast: preserve theme contrast and status text; motion must not be the only signal.
- Screen readers: keep current status/alert semantics; do not replace server-rendered notices with visual-only animation.
- Responsive: no movement may cause clipping or horizontal overflow at 1440, 1024, 768, 390 and 320px.

## 7. Explicit deferrals and exclusions

- View Transitions API: defer. Current pages are primarily server-rendered PHP navigations; a global page-transition layer is not justified for the first batches. Any future prototype requires compatibility checks and a no-API fallback.
- Drag-and-drop: defer. A status change has workflow consequences and needs separately approved functional/accessibility design, permission parity, server confirmation, rollback and audit testing.
- New animation/UI frameworks: reject for current scope. Use existing CSS and vanilla JS.
- Toast framework: defer. Existing server-rendered status/alert messages are adequate; do not add a global toast system just to animate notifications.
- Animated loading/skeletons: defer unless a real asynchronous loading delay is measured.
- Automatic live status refresh: out of scope.
- Business logic, schema, permissions, financial and custody changes: prohibited within this visual phase.

## 8. Prototype sequence and acceptance gates

### Batch P1 — Shared staff shell

- Remove the sidebar width transition; rail changes snap without a width animation.
- Normalize the shared staff hover/focus/press durations to the shared tokens.
- Limit transforms to small pointer feedback; focus feedback remains immediate.
- Keep native details menu and existing keyboard/focus behavior.
- Add browser coverage for reduced motion, keyboard focus and wide/narrow rail state.

### Batch P2 — Controls and operational cards

- Harmonize explicit control/button/card transitions across staff shell and legacy dashboard.
- Avoid duplicate/contradictory transitions from `dashboard.css` and `workspace-design.css`.
- Do not animate layout or data values.
- Verify Ember/Tide/Linen and reduced-motion behavior.

### Batch P3 — Role workflow confirmation states

- Audit existing notices and error states only.
- No optimistic feedback or toast conversion.
- Verify technician review/save and cashier review/confirm flows remain unchanged.
- Capture browser evidence for successful and rejected submissions.

### Batch P4 — Customer tracking

- Preserve static timeline and server-rendered messages.
- Only add subtle, nonessential control feedback if a clear benefit is demonstrated.
- Verify PIN, quote decision, stale revision and customer-interaction behavior remain unchanged.

**Phase 3 entry gate:** complete. P1–P4 were implemented in separate, reviewable batches. Do not expand the motion scope without evidence from the Phase 5 regression review.

## 9. Test plan

For each prototype:

1. Static checks: CSS syntax, selector scope, no `transition: all`, no unintentional layout-property animation.
2. Browser test: default motion and emulated reduced motion.
3. Keyboard: Tab/Shift+Tab, Enter/Space on native disclosures, Escape on existing menu, visible focus, skip link.
4. Pointer/touch: hover is not required; touch targets remain usable; press feedback does not change hit area.
5. Themes: Ember, Tide, Linen.
6. Viewports: 1440, 1024, 768, 390, 320px.
7. Workflow regression: technician device review/save, cashier payment and handover review/confirm, public estimate decisions and tracking.
8. Console: no new page errors; no broken JS.
9. Evidence: desktop/mobile screenshots and reduced-motion result.
10. Diff review: no PHP business logic, permissions, schema, routes or financial/custody behavior changed.

## 10. Phase 2 and P1 completion record

**Phase 2 — Done:** research-aligned timing/easing vocabulary, component behavior, reduced-motion rules, server-confirmation constraints, source mapping and prototype sequence are documented.

**Phase 3 / Batch P1 — Implemented and verified 30 November 2026:**

- `css/workspace-design.css` now defines shared motion duration/easing tokens.
- Sidebar width animation was removed so the sidebar rail and content offset snap together without a layout transition.
- Navigation and controls use explicit shared transition timing.
- Small hover/press transforms are limited to devices that report hover and a fine pointer.
- Reduced-motion behavior remains explicit and disables movement/transitions.
- No PHP, database, route, permission, repair, payment, custody or customer-interaction logic changed.

**Verification:** GitHub Actions run [46423044033](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46423044033) completed successfully. All four jobs passed: branch management, dashboard, public quote/tracking browser suite, and single-ticket journey/backup-restore rehearsal. The public browser suite reported passing staff motion static checks, rail snap/alignment, shared hover timing, keyboard focus, reduced motion and desktop/mobile screenshots. Screenshots are included in [artifact 15380376076](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46423044033/artifacts/15380376076).

**Test-fixture correction:** the first full run showed that the extra staff-motion test logins could exhaust the fixture manager account's five-attempt login throttle before a later customer-interactions browser test. The motion browser test now uses the existing Viewer fixture account instead. The successful full regression confirms the downstream customer-interactions test also completes.

**Phase 3 / Batch P2 — Implemented and CI-verified 30 November 2026:**

- Added a scoped .rt-layout .dashboard-card transition using the shared 160ms standard timing for border, background and shadow feedback. This overrides the older 220ms legacy card transition only inside the staff/operational shell.
- Added shared 160ms control feedback and 120ms filter feedback for .secondary-btn and .logout-btn inside .rt-layout.
- Removed the 2px vertical hover lift from operational secondary/logout actions; hover feedback remains through existing color/filter changes, without moving the action target.
- Added a reduced-motion override for these card and action transitions.
- Extended tests/staff-motion-static.mjs and tests/staff-motion-browser.mjs to assert explicit transition properties/durations, no operational button lift, and zero motion under reduced-motion emulation.
- Scope remains CSS and tests only. No PHP, database, route, permission, repair, payment, custody or customer-interaction logic changed.

**Verification:** GitHub Actions run [46424755848](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46424755848) completed successfully. All four jobs passed: branch management, dashboard, public quote/tracking browser suite, and single-ticket journey/backup-restore rehearsal. The public browser job includes the extended staff-motion static/browser checks. Screenshots are included in [artifact 15380273165](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46424755848/artifacts/15380273165).

**Phase 3 / Batch P3 — Implemented and CI-verified 2 December 2026:**

- Updated existing `.rt-layout .staff-notice` and `.rt-layout .field-error` surfaces in `css/workspace-design.css` to blend their semantic green/red tints with the active `--rt-panel` and `--rt-line` tokens, while using `--rt-text` for foreground text. This preserves success/error meaning while adapting to Ember, Tide and Linen.
- Extended `tests/theme-visual-browser.mjs` to sample success and error notice computed colors in each theme and assert foreground contrast of at least 4.5:1.
- Extended `tests/payment-browser.mjs` to assert the technician's server-confirmed progress-save notice, cashier excessive-payment rejection, counter-cash confirmation and handover confirmation. Added screenshots for the technician saved state and cashier rejected/confirmed states.
- No optimistic success, toast framework, new dependency, PHP, database, route, permission, financial, custody or repair workflow changes were introduced.

**Verification:** both relevant GitHub Actions runs completed successfully:
- [MVP dashboard usability regression — run 46427788158](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46427788158): all four jobs passed. The public browser job ran the theme-token static check, staff-motion checks, accessibility browser, public browser, theme visual browser, customer-interactions browser and home browser tests.
- [PHP shop workflow checks — run 46427803062](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46427803062): payment/pickup PHP checks and the Chrome billing, pickup, bill void/reissue and COD delivery walkthrough all passed.

Evidence artifacts:
- [Payment workflow staff workspace screenshots — artifact 15382996399](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46427803062/artifacts/15382996399)
- [MVP public browser screenshots — artifact 15382916465](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46427788158/artifacts/15382916465)
- [MVP dashboard mobile screenshots — artifact 15383905122](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46427788158/artifacts/15383905122)

The notice contrast test is automated across all three themes; screenshots are available for workflow states. Human review of every artifact remains advisable before final visual handoff.

**Phase 3 / Batch P4 — Implemented and CI-verified 2 December 2026:**

- Added scoped `.public-body .public-button` feedback in `css/public.css`: explicit 160ms color, background-color, border-color and filter transitions; fine-pointer-only hover brightness; and a pressed-state brightness treatment.
- Added a `prefers-reduced-motion: reduce` override that removes transitions and hover/press filters.
- Extended `tests/public-browser.mjs` to verify the computed transition properties and 160ms timing, assert that the customer timeline remains static, check the declared hover/press rules, and emulate reduced motion to verify zero-duration transitions and no filter effect.
- The browser test reads the press/hover declarations from the stylesheet rather than requiring a physical pointer in headless CI; actual device-specific tactile feel remains a manual review item.
- No PHP, customer PIN, estimate approval/decline, stale-revision, customer-message, route, permission, database, payment, repair or custody logic changed.

**Verification:** GitHub Actions run [46814056540](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46814056540) completed successfully at commit `82a8097ee070e0930b81c2153ebf33395b0e1176`. All four jobs passed: single-ticket journey, dashboard, public quote/tracking browser, and branch-management browser. The public browser screenshot artifact is [15573020332](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46814056540/artifacts/15573020332). The run also verifies the corrected Chromium `color(srgb ...)` parsing in the three-theme contrast test.

**Phase 5 responsive regression — automated subset passed 2 December 2026:**

- Expanded `tests/public-browser.mjs` to check customer estimate action visibility, clipping, document overflow and minimum 44px height at 1440, 1024, 768, 390 and 320px. The public tracking page overflow sweep now includes 1024px.
- Expanded `tests/mvp-accessibility-browser.mjs` to include 1024px in the responsive, touch-target and navigation checks.
- Expanded `tests/staff-motion-browser.mjs` to verify shell overflow and sidebar/dock breakpoint behavior at all five target widths.
- Expanded `tests/theme-visual-browser.mjs` to keep the success/error notice fixtures in the real staff workspace while checking clipping across all five widths in Ember, Tide and Linen. Existing contrast assertions remain at 4.5:1 or better.
- The notice test fixtures are removed after each theme pass to avoid cross-theme test contamination.

**Verification:** GitHub Actions run [46817473077](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46817473077) passed all four jobs at implementation HEAD `792db021444bc0c8f134358fc6ba4cfc823680ac`: single-ticket journey, public quote/tracking browser, dashboard and branch-management browser. Screenshot evidence: [public browser artifact 15572844516](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46817473077/artifacts/15572844516), [dashboard mobile artifact 15574266178](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46817473077/artifacts/15574266178), and [branch-management artifact 15573952815](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46817473077/artifacts/15573952815).

**Remaining acceptance:** manual screenshot inspection, real-device touch review, assistive-technology/screen-reader review and final P1–P4 diff audit remain pending. The automated browser checks are not a substitute for these tasks.

Keep UAT frozen and do not merge/deploy.


**Final CSS cascade/scope audit — 3 December 2026:**

- Confirmed the operational console stylesheet order in both `views/console/home.php` and `admin/dashboard.php`: `dashboard.css` loads before `workspace.css` and `workspace-design.css`. The later, more-specific `.rt-layout .dashboard-card` rule therefore overrides the legacy 220ms card transition only inside the modern staff shell.
- Confirmed P1/P2 transitions use explicit properties and shared timing tokens; no `transition: all` was found in the audited motion blocks. The staff rail width snaps (no animated geometry), fine-pointer media queries gate hover transforms, and the global `css/base.css` reduced-motion rule plus staff-specific overrides disable transitions/animations.
- Confirmed visible focus outlines are defined separately from transition declarations and remain immediate; keyboard focus and reduced-motion browser assertions exist in `tests/staff-motion-browser.mjs`.
- Confirmed customer estimate button motion is scoped to `.public-body .public-button`; the customer repair timeline remains static and reduced-motion removes button transitions/filters.
- Legacy dashboard selectors in `css/dashboard.css` remain global for pages outside `.rt-layout`. This was not broadened or rewritten in this visual pass; any future cleanup must first inventory those legacy routes and test them separately.
- No PHP, JavaScript application behavior, routes, database, permission, financial, repair, payment or custody logic changed during this audit.

**Audit outcome:** no blocking cascade or selector-scope defect was identified in the reviewed P1–P4 motion rules. This is a source-level audit, not a substitute for a complete manual visual, physical-device touch or assistive-technology review. Those acceptance items remain open.
