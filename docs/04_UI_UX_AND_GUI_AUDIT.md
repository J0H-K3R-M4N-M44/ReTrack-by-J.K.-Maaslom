# UI/UX, Design System & Consolidated GUI Audit

> Consolidated documentation for **UI/UX, Design System & Consolidated GUI Audit**. Individual legacy/phase-out files were merged here to eliminate clutter.

---

## Section: design-system.md

# RepairTrack shared design system

The shared visual source of truth is the **Untitled (Workspace) Design System** supplied for this project. The implementation is framework-agnostic and uses the existing PHP/CSS structure; it does not replace page content, routes, workflows, or data logic.

## Tokens

| Token | Value | Use |
|---|---|---|
| Primary | `#a16207` | Main actions and selected controls |
| Strong primary | `#451a03` | High-emphasis text and borders |
| Soft primary | `#fde68a` | Selected and muted surfaces |
| Surface | `#fef3c7` | Cards, panels, sidebars |
| Surface muted | `#fde68a` | Secondary surface |
| Text | `#1c0d02` | Main foreground |
| Border | `#78350f` | Control and panel boundaries |
| Success | `#16a34a` | Positive states |
| Warning | `#d97706` | Warning states |
| Danger | `#dc2626` | Errors and destructive states |

Typography uses Georgia for UI and display text. Monospaced values use the system monospace stack. The spacing scale is 4, 8, 12, 16, 24, 32 and 48px. Radius values are 4px, 8px and 12px. Standard transitions stay between 120ms and 260ms.

## Application rules

- Preserve existing content, labels, routes, actions, data fetching and interaction behavior.
- Restyle in place; do not replace real screens with placeholders or remove features to simplify the layout.
- Use operational dashboard composition for admin, technician, manager and cashier workspaces: visible metrics, focused data panels, contextual filters/actions and responsive navigation.
- Keep the public landing page editorial and customer-focused; keep customer tracking task-focused. Shared tokens apply, but their information architecture is not converted into an admin dashboard.
- Keep tables, search, pagination, status labels, legends and drill-down actions available.
- Status colors are semantic and always paired with readable labels: received (blue), diagnosing (amber), awaiting parts (orange), in repair (purple), ready for pickup (green), out for delivery (teal), and completed/delivered (gray).
- Design mobile-first. Preserve fixed mobile navigation, reachable actions, table reading order and horizontal table scrolling/card conversion where needed.
- Provide visible keyboard focus, clear field labels and actionable errors. Meet WCAG 2.2 AA contrast; do not rely on color alone.
- Honor reduced-motion and reduced-transparency preferences.

## Implementation map

- `css/base.css`: shared semantic tokens, font stack, selection and focus baseline.
- `css/dashboard.css`: legacy admin shell, dashboard cards and intake form surfaces.
- `css/workspace-design.css`: shared staff shell, responsive navigation, theme tokens and form surfaces.
- `css/workspace.css`: queue tables, status board, status chips and reporting components.
- `css/public.css` and `css/landing.css`: customer tracking and public landing presentation.
- `css/login.css`: staff sign-in surface while retaining the existing background media.
- `js/workspace-design.js`: appearance preference behavior; the system default now resolves to the warm amber theme. The optional Tide theme remains available.

## Verification gate

After each visual pass, verify that all original sections and actions remain present; test 1440px, 768px, 390px and 320px layouts; check keyboard focus, text overflow, form errors, loading/empty states, reduced motion, and contrast. Do not describe a screen as verified until browser evidence confirms it.

---

## Section: interface-wireframe.md

# RepairTrack wireframes

Read [the workflow blueprint](workflow-blueprint.md) first. Open `docs/wireframes/index.html` in a browser for a clickable, responsive preview; no server or database is required.

The page selector previews landing, shared staff login, customer tracking, intake, technician queue, branch overview and pickup request. Use tracking code `DEMO-123`. All content is fictional and every action is a demonstration. No values are sent or persisted.

The initial intake is Customer → Device and problem → Review. Back retains entries. Review displays the captured information before draft confirmation. This prototype does not bypass the existing database issuance requirements.

## Review checklist
- At 375px, 768px and 1440px: no horizontal page overflow; readable labels and controls.
- Track the demo code and check Overview / Location / Messages / Requests / Costs.
- Complete intake, go Back, change the problem, and confirm the review updates.
- Try continuing without required fields; the browser should focus the missing input.
- Use keyboard Tab, Enter and the mobile navigation disclosure.
- Verify that pickup requests are pending confirmation and that sample actions never claim a real save.

## Replaceable boundaries
The blueprint owns workflow decisions. `wireframe.css` owns preview layout and design tokens. `wireframe.js` owns sample screens and interactions. Production PHP stays separate: copying a demo role selector or customer token into authentication is never appropriate.

---

## Section: home-content.md

# Public home content

The home page now explains the visit from check-in through assessment and collection, lists what customers should prepare, describes team responsibilities, and answers common questions using native expandable FAQ elements.

The page describes the implemented private repair portal, itemized customer estimate approval/decline, per-device customer conversations, upgrade/customization/cancellation request threads, intake, staff workspaces and counter-cash pickup. COD delivery is implemented in the development branch, including courier assignment, delivery attempts, cash collection, cashier remittance and customer-safe delivery progress; it must be described as available only if this branch is the one being demonstrated. Printed QR links are implemented, but a dedicated in-app camera scanner is not. Automatic customer alerts are not implemented. The page does not invent operating hours, shop contact details or repair turnaround promises.

The dark and amber visual style remains. Cards stack on mobile; navigation and FAQs remain usable without JavaScript. The video source loads only when JavaScript runs and neither reduced motion nor data saving is requested. Otherwise the poster remains visible. This avoids an unnecessary large background download in those cases; no broad performance benchmark is claimed.

The content follows the same clear labels and progressive disclosure principles recorded in [staff management research](staff-management.md). Validate it against the actual branch's policies before presenting it as public business information.

The independent `tests/home-browser.mjs` checks mobile width, no-JavaScript navigation and FAQ interaction, plus no MP4 request under reduced motion.

---

## Section: ui-ux-consistency-refinement.md

# RepairTrack — UI/UX consistency and workflow refinement

**Phase:** UI/UX Consistency and Workflow Refinement  
**Working branch:** `MVP-UX-Polish-2026-11-25`  
**Review basis:** current branch source, existing mobile browser screenshots, shared staff/public styles, and the current Playwright regression suites  
**Scope:** staff workspace and public customer tracking. This is a focused refinement, not a redesign.

## Design direction

Keep the existing RepairTrack visual identity, PHP views, CSS architecture, role permissions and repair workflow. Improve the consistency of existing screens before adding new visual patterns. The interface should remain understandable and maintainable as a student project.

Use existing semantic colors and theme tokens consistently. Prefer predictable spacing, visible labels, clear status wording, readable data density and responsive layouts. Do not add features that the system does not support.

## Screen audit observations

| Area | Evidence and assessment | Priority |
| --- | --- | --- |
| Staff queue — theme consistency | The November 25 mobile preview showed a dark search control against the light Linen workspace. The legacy `.staff-page input:not(...)` selector was more specific than the original queue-only theme override. This made the control look unrelated to the selected theme. | High |
| Staff workspace — keyboard focus | The shared shell had focus styling in some components, but the focus color was inherited from the legacy amber palette rather than the selected workspace theme. A shared theme-aware focus indicator is more consistent across Ember, Tide and Linen. | High |
| Customer tracking — narrow navigation | The 320px preview showed the final navigation label clipped at the right edge. Horizontal scrolling technically preserved access, but hid part of a link label in the initial view. | High |
| Customer tracking — status language | The current stage and next-step message now distinguish a customer decision from a parts wait. This is good customer-centered wording. Preserve the separation between current stage, custody, estimate and next step. | Keep |
| Customer tracking — estimate and capability boundaries | The portal clearly says the estimate is not a bill or payment, staff record customer decisions, and updates are not live GPS. Keep these explanations; do not imply self-approval, online payment, chat, supplier tracking or an ETA. | Keep |
| Staff queue — mobile records | Stacked labelled cards are appropriate for reading individual repair records on narrow screens. Keep the desktop table for comparing consistent fields. | Keep |
| Staff queue — ordering | Oldest-last-update-first is useful as an attention aid, not a priority score or SLA. Keep the explanatory note. | Keep |
| Mobile fixed dock | The page reserves bottom space for the fixed dock. Automated screenshots do not establish that the dock is comfortable during real one-handed use or that it never obscures content during scrolling. | Human check |
| Multi-device tracking | Each device currently has its own stage and next-step heading. This keeps information tied to the correct device, although repeated headings may feel long on multi-device tickets. Do not combine devices unless the resulting grouping remains unambiguous. | Medium |

## Implemented refinement batch 1

1. Staff text inputs, selects and textareas inside the themed workspace now use `--rt-text`, `--rt-panel`, `--rt-line` and `--rt-muted`. The new selector deliberately outranks the legacy dark form defaults; it does not alter older staff pages outside the themed workspace.
2. Staff keyboard focus now uses the selected theme's accent token.
3. Customer navigation uses a smaller secondary-navigation label size and tighter gaps on phones. The horizontally scrollable fallback remains, but all three current links should fit at 320px and 390px.
4. Browser regression coverage checks the customer navigation for clipping and checks the real staff queue search/filter computed colors in the Linen theme.
5. The shared workspace design stylesheet is included in the existing workflow's path trigger so future changes continue to run the established regression gate.

## Next small implementation groups

### Batch 2 — shared staff controls

Audit actual intake, device, estimate, cashier and staff-management forms for consistent labels, helper text, required-field indication, validation placement, button hierarchy, disabled-state explanation and confirmation behavior. Change only components with demonstrated inconsistencies. Preserve server-side validation and existing post/redirect behavior.

### Batch 3 — public tracking hierarchy

**Implemented; automated verification pending.** Group each device's information under a numbered device heading, improve estimate and long-message readability, and clarify the global newest-first timeline with a device identifier and machine-readable Philippine-time timestamp. Keep branch phone contact tap-to-call, with a clear fallback when no number is configured.

### Batch 4 — responsive operational views

Review queue, status board, history, cash desk and activity views at phone, tablet and desktop widths. Check fixed-dock obstruction, table/card reading order, filters, pagination, empty/error states and keyboard operation.

### Batch 5 — accessibility and consistency acceptance

Run keyboard-only checks across the real staff forms and public portal; verify visible focus in each theme, 200% zoom/reflow, contrast, screen-reader labels/announcements and dialog focus behavior. Human UAT and screen-reader review remain separate from CI.

## Acceptance rules

- Work only on the existing UX branch and draft PR #61.
- Keep `main` untouched; do not merge or mark the PR ready based on automated checks alone.
- Make one small, reviewable group at a time.
- Add a regression assertion for each repeatable UI behavior changed.
- Run the existing workflow and inspect screenshots after each visual group.
- Do not change database schema, permissions, customer decision rules, financial/custody behavior or public capabilities as part of a visual refinement.
- Keep manual UAT, Windows/XAMPP recovery, screen-reader review and hosted verification as explicit gates.

**Current limitation:** this is a source and screenshot audit of the reviewed staff queue and public tracking screens, not a complete visual inspection of every page in every role. Items marked for later review are not certified as passing. Automated browser checks are not human usability acceptance or WCAG conformance certification.


## Batch 2 — shared staff form consistency

**Audit finding:** the inspected forms already use visible labels, grouped fieldsets, review-before-save steps and explicit confirmation for important cash/access actions. The inconsistency was at the control level: legacy staff pages, estimate/cash pages and the custom intake wizard did not share one minimum field size, text-area rhythm or consistent invalid/disabled feedback.

**Implemented:**
- Standardized staff text inputs, selects and textareas to a minimum 44px control height; textareas retain a larger readable minimum. Checkbox/radio controls keep their separate native sizing.
- Standardized visible focus, invalid-field borders and disabled-control feedback for staff forms.
- Applied the same field sizing and invalid/disabled states to the standalone intake wizard.
- Increased intake helper text slightly for comfortable reading without changing the help content.
- Added browser checks for intake customer/device steps, quote-editor fields, technician progress fields and cashier amount entry at phone widths.
- Enabled the existing payment/pickup and staff-activity workflows on the active UX branch so the form changes are exercised in their existing isolated environments.

**Behavior preserved:** no controller, PHP validation, POST intent, CSRF token, review token, database query, quote approval, technician assignment, payment, inventory or custody code was changed. Native and server-side validation remain authoritative.

**Batch 2 verification:** PASS on isolated CI. The MVP dashboard/quote/public/full-lifecycle workflow passed at code commit `8834636` ([run #45629176424](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/45629176424)); the payment/pickup workflow passed at the same code commit ([run #45629176391](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/45629176391)); staff-activity, mobile navigation/accessibility, seeded reports/migrations, intake search and issuance browser checks passed after updating two stale assertions in `tests/activity-browser.mjs` to match the current category-count header design ([run #45629643938](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/45629643938)). The two commits after `8834636` changed only that test file; the production CSS and forms were unchanged. This is automated verification, not human usability or screen-reader acceptance.


## Batch 3 — customer portal hierarchy

**Audit basis:** the current public tracking view, public tracking repository function, customer CSS, and existing PHP/Playwright suites. The controller's customer data query already limits returned device columns and filters the timeline to customer-visible events. The UI refinement therefore keeps the public data contract unchanged.

**Implemented:**
- Added a clearly named **Devices on this ticket** section. Each device now has a distinct numbered heading and keeps its own current stage, recorded location/handover state, current shared estimate, next step and approved public summary together.
- Kept the repair timeline globally newest-first across the ticket. Each event now has a stronger heading, an explicit device item code and a machine-readable `datetime` value carrying the Philippine `+08:00` offset. The visible time remains in Philippine local time.
- Improved estimate hierarchy without changing its meaning: current response state/revision and estimated total are easier to scan, while the page still states that an estimate is not a bill, receipt or balance due and cannot be approved or paid here.
- Improved wrapping and line spacing for long customer-visible messages while retaining line breaks and HTML escaping.
- Kept branch phone contact tap-to-call and gave the link a branch-specific accessible name. The existing explanatory fallback remains when a phone number is absent.
- Extended the isolated PHP fixture with a second synthetic device and long public update. Browser assertions cover multi-device grouping, timeline/device association, timestamp validity and offset, no private-note leakage, read-only device details, branch contact fallback/link behavior, and no horizontal overflow at 320, 390, 768 and 1440 pixels.

**Behavior deliberately unchanged:** no public repository/query permission changes, no customer self-approval, chat, SMS/email, GPS, ETA/SLA, supplier tracking, COD or online payments. Device details remain read-only. The timeline remains a saved staff-update feed, not live tracking. No schema, controller, estimate-decision, payment or custody code was changed.

**Batch 3 verification:** the code and regression assertions are committed. The branch push workflow result and screenshot artifact still need inspection; automated verification must not be marked passed until those results are available. Human UAT and screen-reader acceptance remain separate gates.


## Batch 4 — responsive operational views: status-board theme slice

**Implemented on the UX branch:**
- Replaced the status board's fixed dark lane/card surfaces with the existing workspace theme tokens. Lane surfaces use the panel token; cards use the soft-surface token; borders, primary text and secondary lane counts use the corresponding line/text/muted tokens. This fixes the contrast mismatch when Linen is selected without introducing a new visual system.
- Extended the existing isolated manager browser journey to inspect the actual board in Linen at 320, 390, 768 and 1440 CSS pixels, verify the computed lane/card colors and text, and capture `mvp-board-mobile.png` for visual review.
- Added the board screenshot to the existing MVP workflow artifact upload. No new workflow or CI service was introduced.

**Scope and remaining review:** this is the first focused Batch 4 slice, not completion of the full responsive audit. Queue, activity and cashier flows already have focused mobile checks in their existing suites; status-board rendering now has a targeted theme/overflow regression. Still to inspect manually are fixed-dock obstruction, board reading order with assistive technology, and the complete history/cash-list experience across roles. UAT-26 covers the status-board theme and viewport checks. Human screen-reader and Windows/XAMPP acceptance remain separate release gates.


## Batch 4 — remaining responsive operational views

**Fixed mobile navigation**
- Replaced the implicit column-auto-flow override with four explicit, equal-width dock columns. Dock labels can wrap inside their own target instead of widening the page or being clipped.
- Capped the mobile More panel using the viewport height minus space for the dock and safe-area inset. This keeps the page menu above the fixed dock on short phone screens.
- Added browser assertions at 360×900 and 320×568 for fixed positioning, viewport-bottom placement, four target sizes, label fit, final-content clearance, menu/dock separation, and Escape focus return. Role-specific menu destinations are still checked for Admin, Intake, Technician, Courier and Viewer.

**Repair history and cashier search**
- Added a cancelled synthetic device to the disposable public-browser fixture so the real Repair history route has a deterministic row. The fixture contains no real customer data and does not alter product schema or permissions.
- The public browser test checks history at 320, 390, 768 and 1440px: row/card transformation, matching visible field labels, table/row/cell/header roles and no page overflow. It captures `mvp-history-mobile.png`.
- The payment browser test checks the actual cashier bill search result at 360 and 320px, verifies every card label maps to its table column, preserves semantic roles, captures a cashier cash-list screenshot and then continues through the unchanged payment and pickup flow.
- The PHP staff-workspace regression now uses two synthetic closed records with different update times and asserts that History remains newest-first.

**Status-board reading order**
- Each status lane is a named group whose accessible name comes from its visible status heading.
- Each repair article is named by a real `h4` heading containing the device link. The heading is the first item in each card's DOM reading order; details follow it.
- Browser assertions check heading/name relationships and source order; mobile layout checks check that lane order remains visually consistent. This is structural regression coverage, not a substitute for an NVDA/VoiceOver walkthrough.

**Release boundary:** the changes affect only presentation, semantic labels and synthetic test fixtures. They do not change roles, branch scope, repair decisions, cash, custody, database schema or deployment. UAT-27 through UAT-29 remain unexecuted by human testers.

---

## Section: role-overviews-and-tooltip-interactions.md

# RepairTrack — Role Overviews and Icon Help

**Working branch:** `MVP-Role-Overviews-2026-11-26`  
**Visual reference:** the inspected staff-workspace screenshot batch from the 25–26 November UX pass  
**Scope:** role-specific staff landing content and contextual icon help. The shared workspace shell and its themes remain the visual baseline.

## Design guardrails

- Keep the current workspace shell, navigation dock, typography, spacing rhythm and Ember/Tide/Linen theme tokens.
- Admin continues to use the existing operations dashboard. Other staff roles start at a tailored overview inside the existing staff workspace.
- Reuse existing role- and branch-scoped repository functions. Overview counts and previews are not authorization checks; page controllers and write handlers remain authoritative.
- Do not introduce new schema, payment modes, customer permissions, repair states, automatic priority/ETA logic or new operational workflows.
- Use concise labels and explanatory help only where a count or icon could be misunderstood.

## Role landing pages

| Role | Overview focus | Useful destinations |
| --- | --- | --- |
| Super Admin | Platform configuration, cross-branch oversight, staff governance and consolidated audit/report access | Branch configuration, staff oversight, platform audit and consolidated reports |
| Branch Manager | Assigned-branch repairs, technician oversight, independent QA, estimates, billing issuance, stock control, branch transfers and independent financial exception approval | Intake, repair queue, QA review, billing issuance, reports, inventory, branch transfers and same-branch maker/checker approvals |
| Front Desk | Customer intake, customer communication, counter payments, pickup and branch cash reporting | New intake, customer requests, cash desk, ticket/bill lookup and pickup |
| Technician | Assigned workload, repair diagnosis/progress, parts requests and assigned-work reporting | My repair queue, status board, repair history and parts requests |
| Courier | Assigned customer delivery runs, delivery attempts/COD and incoming branch-device receipt only | Assigned deliveries, delivery attempts, remittance and incoming device handovers |
| Viewer | Read-only assigned-branch repair totals and current stages | Repair queue, status board and history |

Branch Manager and Viewer repair summaries use branch-scoped `consoleDevices()` queries; Technician results remain restricted to devices assigned to that technician. Front Desk cash counts and lookup use `consoleCashDesk()`, which counts non-draft bills attached to issued tickets. Courier summaries use the assigned-run and branch-scoped `consoleTransfers()` queries; Couriers may confirm incoming branch-device receipt but cannot dispatch devices or accept repair responsibility. Super Admin reporting is platform-scoped and does not grant branch repair operations. All summaries remain informational; controllers and service-layer capability checks are authoritative. No customer contact details or private repair notes are added to Viewer overviews.

## Icon and help behavior

- Navigation icons now use distinct symbols for queue, history, activity, handovers, locations, inventory, parts transfers, stocktaking, costs and learning.
- Visible link text and explicit accessible names remain in the markup. The native `title` text remains a fallback.
- When the desktop sidebar is collapsed, hover or keyboard focus displays a small floating label beside the icon. It is decorative; the link's accessible name does not depend on the tooltip.
- Overview metric help uses native `details` disclosures. The explanation opens on touch/click, mouse hover or keyboard focus and closes on pointer leave, focus leave or Escape.
- The existing seven-day trend tooltip keeps its hover, focus, tap and Escape behavior.

## Verification

The phase extends the existing disposable-database and browser regression suites:

1. `php tests/staff-consoles.php`
2. `php tests/staff-workspace.php`
3. `node tests/workspace-browser.mjs` with `REPAIRTRACK_TEST_URL`, `REPAIRTRACK_TEST_SITE` and `CHROME_PATH` set to a local test server.

The browser suite covers each non-admin role, role-specific overview content, authorized destinations, manager queue/board/history, cashier bill lookup and denial of direct device access, help-tip pointer/keyboard/touch interaction, collapsed-nav labels and narrow layouts. Screenshots are captured using fictional fixture data.

## Acceptance boundaries

Automated CI and screenshot review do not replace human use. Still required before release are Windows/XAMPP operator testing, hands-on phone/touch use, a real screen-reader walkthrough, and hosted-environment verification. No WCAG conformance claim is made from automated browser checks alone.

---

## Section: mvp-accessibility-review.md

# RepairTrack MVP — accessibility and usability checkpoint

**Updated:** 25 November 2026. **Status:** FOCUSED AUTOMATED CHECKS PASSED; human accessibility review is pending. No WCAG conformance claim.

## Changes in this checkpoint

| Area | Verified change |
| --- | --- |
| Customer tracking keyboard entry | The Skip to content link now focuses the main landmark (with `tabindex="-1"`) rather than simply changing the URL fragment |
| Customer form | Explicit `type="submit"` for View repair; code and PIN labels and their help descriptions are associated |
| Touch interactions | Public header/nav links, customer actions, details disclosure and timeline links have minimum 44px target heights |
| Motion | The unnecessary slide-in tracking form animation was removed; reduced-motion browsing stays stationary |
| Responsive | Tracking page verified at 320, 390, 768 and 1440 CSS pixels without page-level horizontal overflow |
| Existing admin overview | Previously fixed narrow-phone/tablet grid overflow, dashboard failure indicator, and misleading construction banner |
| Staff repair-status badges in Linen theme | Added dark, status-specific label colors on light surfaces; all nine status variants pass a Chrome-computed foreground/background contrast check at 4.5:1 or higher |

## Test method and evidence

`tests/mvp-accessibility-browser.mjs` runs in the isolated **public** browser matrix job before the existing customer tracking security and UI suite. Chrome performs keyboard-only Tab/Enter navigation to the skip link, verifies destination focus, field labels and help IDs, minimum input/interactive dimensions, reduced-motion state, empty required-field blocking, no-JavaScript rendering and viewport fit.

**PASS:** [GitHub Actions 44996725360](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996725360), `quote-and-tracking-browser (public)` on code `2821057e`. Its log includes the accessibility PASS and the existing customer privacy/tracking browser PASS.

The same code checkpoint also passed [staff activity & intake](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996725335) and [payment/pickup](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996725374) suites. Screenshots use fictional accounts only.

## Light-theme status contrast — 25 November 2026

A screenshot review of the local fictional-data preview found that pale repair-status labels remained in place when the workspace switched to the light Linen theme. The labels were difficult to distinguish from the near-white panels. The stylesheet now supplies dark, status-specific foreground colors and matching light backgrounds for the nine repair-state badges (including diagnosis, parts wait, active repair, testing, ready, completed and cancelled).

The Chrome regression creates each status badge using the real workspace stylesheet, reads its computed foreground/background colors, and checks the WCAG text contrast formula. **PASS:** all nine badge combinations exceed the 4.5:1 normal-text threshold in the dashboard job of [MVP dashboard usability regression run 45590938947](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/45590938947). This is a focused automated check only; it is not a site-wide contrast audit or WCAG certification.

## Staff workspace keyboard/no-JavaScript checkpoint

A focused automated check now covers the **cashier staff workspace** as well as public tracking. On narrow screens, the ordinary More shortcut uses JavaScript, so a native link list is now rendered **only when JavaScript is disabled**, with the same role-authorized destinations and at least 44px tall links. The separate browser check verifies the keyboard-first skip link, menu search/filtered destinations, Escape dismissal with focus restored, and the no-JavaScript fallback at 320, 390 and 700px. It does not change server permissions or authorize new navigation destinations.

The staff-activity regression passed on [run 44997694205](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44997694205) at implementation SHA `475c89c8`, including this new check.

## Not yet reviewed by people

These checks are **not** a full site-wide audit. Still required:

- A real screen-reader walk-through (e.g., NVDA on Windows, VoiceOver on mobile) of login, intake, staff repair, quoting, cash and public tracking; announcements, error summaries and dynamic content.
- Keyboard-only interactions with every staff modal, collapsible sidebar, dropdown, search filter, date picker and table; focus restoration after closing dialogs, no keyboard traps.
- Color contrast against WCAG AA, text zoom to 200% and reflow at 400%, color-independent status meaning and operating-system high-contrast preferences.
- Touch/one-handed device testing, including very small screens and long localized strings, plus comprehension of error and pickup instructions.
- Manual user acceptance scenarios and independent permission review, recorded in [UAT checklist](mvp-uat-checklist.md).

**Release implication:** Do not mark accessibility, UAT or production readiness as fully approved on this test alone. Defects affecting keyboard access, sensitive information, cash, or pickup are release blockers.

[Recovery rehearsal](mvp-recovery-rehearsal.md) · [Full regression report](mvp-test-report.md).


## Customer and staff queue usability — 25 November 2026

This focused follow-up addresses issues found in the preview screenshot review:

- Public tracking now labels **Waiting for parts** and **Waiting for customer decision** as distinct states. The next-step text explains that parts are being arranged or that the customer should contact the branch about the estimate. It does not present either wait as ordinary assessment or invent an ETA.
- Branch phone details, when configured, are a direct phone link. When no branch phone is configured, the page says so and points the customer back to the service receipt or branch rather than showing an empty contact area.
- The open repair queue is ordered by the **oldest last update first** and displays a Philippine-time last-update timestamp beside the repair-start time. Repair history remains newest-first. This is an attention aid, not an SLA, overdue calculation or automatic priority score.
- On phone widths, staff queue rows become stacked record cards with visible field labels. The underlying table headers remain available to assistive technology; the mobile layout no longer requires horizontal table scrolling. The compact customer header also keeps its navigation links on one horizontally scrollable row. Explicit table, row, cell and column-header roles are retained when the CSS layout changes; a real screen-reader walk-through is still required.
- Technician options now explain active workload, remaining slots and when a technician is at capacity. A technician already assigned to the device remains selectable for a no-op reassignment; other full technicians stay disabled. The server-side capacity check remains authoritative. The oversized combined unread number was removed from the workspace header; category-specific unread counts remain in the Staff activity filter where they can guide the next action.

Automated coverage was added to **tests/public-tracking.php**, **tests/staff-workspace.php** and **tests/public-browser.mjs**. The browser suite captures **mvp-queue-mobile.png** for inspection. These are focused automated checks, not a human usability sign-off, screen-reader certification or full contrast audit.

Still not implemented in this pass: customer self-approval, chat, SMS/email notifications, live tracking, repair ETA/SLA, COD, or procurement. The portal remains read-only for customer decisions, and staff must continue to record the customer's response.

---

## Section: gui-audit-and-redesign-plan.md

# Repository-wide GUI audit and redesign plan

**Working branch:** `integrity-review-2026-12-04`  
**Baseline checkpoint:** `26de1545bbdc248cca2a33b999be463b3c309d3d`  
**Status:** Audit plan and route-level screen map, with a narrow non-visual drawer failure-fallback correction and browser-test additions. No GUI redesign has been implemented.  
**Project constraint:** Student EDP project; preserve the existing PHP/MySQL architecture and avoid feature creep.

## 1. Objective

Conduct a repository-wide GUI audit before changing any interface code. Inventory every navigable screen and shared presentation component, assess it against modern GUI techniques, record evidence and defects, and produce a prioritized redesign backlog.

The intended direction is a server-rendered PHP interface with reusable semantic HTML/CSS components, responsive layouts, and selective progressive enhancement. Bootstrap 5.3 may be used if the current styling baseline supports it; HTMX and Alpine.js are optional candidates, not pre-approved dependencies.

The audit is not authorization to implement a new frontend framework, rewrite the application as an SPA, change business workflows, or add features outside the approved EDP scope. The only application behavior correction made during Phase 3 was to send failed/non-2xx workspace-drawer fetches to the existing full-page target; no layout, template, stylesheet, dependency or business workflow redesign was made.

## 2. Branch and source baseline

The selected branch is `integrity-review-2026-12-04`. It contains the current security, payment, reporting, database, and documentation work and is the authoritative working baseline for this audit.

Older GUI-labelled branches were inspected at route-file level. The available comparison showed unrelated histories, and sampled dashboard/ticket files on the older visual branch did not include later working-branch improvements. Do not force-overwrite those independent histories merely to rename or clean up branches. Continue on the selected existing branch; do not create a new branch.

The recursive tree inventory at the Phase 1 checkpoint confirms 32 admin page candidates, 3 public page candidates, 5 API endpoints, 20 included presentation templates, 42 application PHP modules, 17 CSS files, 52 JavaScript files, 5 visual assets, 10 PHP CLI tools, and 74 test files. See `docs/gui-audit-phase-1-inventory-2026-12-05.md` for the complete path lists. CLI tools are not GUI screens; API endpoints are interaction surfaces, not navigable pages.

## 3. Audit principles and technique checklist

For every screen and shared template, assess:

1. **Responsive layout:** mobile/tablet/desktop behavior; CSS Grid/Flexbox; no unintended horizontal overflow; usable touch targets.
2. **Navigation and information hierarchy:** clear page title, current location, role-appropriate navigation, breadcrumbs/back links where useful, consistent action placement.
3. **Reusable visual system:** typography scale, spacing, color tokens, surfaces, borders, shadows, icon style, status colors, button hierarchy, form controls.
4. **Data presentation:** readable tables, clear column labels, sorting/filtering/search only where useful, pagination, empty states, descriptive metrics and chart labels.
5. **Forms and validation:** semantic labels, required-field explanation, inline and server-side validation, safe preservation of non-sensitive input, clear recovery paths.
6. **Interaction feedback:** pending/success/failure states, duplicate-submit prevention, confirmation for consequential actions, accessible notifications, no false success.
7. **Progressive enhancement:** ordinary GET links and POST forms remain functional; JavaScript enhances rather than becomes the sole authorization or workflow path. Consider HTMX only for a proven partial-update need and Alpine.js only for local UI state.
8. **Accessibility:** semantic landmarks/headings, keyboard operation, visible focus, labels and descriptions, contrast, status announcements, dialog focus management, reduced-motion support. Automated checks do not establish human WCAG conformance.
9. **Print and document output:** receipt/report readability, print styles, correct page breaks, no sensitive data leakage, clear document identity.
10. **Performance and resilience:** avoid redundant data requests, oversized assets, unnecessary third-party dependencies, layout shifts, and JS-only critical paths.
11. **Security and authorization invariants:** UI visibility is never authorization. Every direct route/API request must retain server-side role, branch, resource, CSRF, and workflow-state checks.
12. **Maintainability:** shared components over copy/paste, predictable CSS naming, minimal page-level globals, no cosmetic refactor that obscures business rules.

Each finding must include screen/path, observed behavior, evidence (source line, browser test, screenshot or reproducible viewport), user impact, severity, recommended technique, dependencies, and regression tests. Mark uninspected items as **not yet assessed**, not as defects.

## 4. Screen inventory and preliminary technique map

This is a route-level audit map based on the existing entry-point inventory and workflow descriptions. It is a list of what must be inspected, not a claim that each screen's visual implementation has already been reviewed. Final findings and priorities must be confirmed by source/template inspection and browser evidence.

### Public screens

| Screen | Primary purpose | Techniques to assess | Initial audit priority |
|---|---|---|---|
| `index.php` | Public landing page | Responsive hero/content hierarchy, accessible navigation, clear calls to action, image/performance budget | P3 |
| `learn.php` | Public learning/help page | Readable long-form content, heading hierarchy, responsive examples, accessible navigation | P3 |
| `track.php` | Customer tracking and customer decisions | Mobile-first status presentation, code/PIN form usability, progress timeline, accessible state feedback, privacy-conscious content hierarchy | P1 |

### Staff/admin screens

| Screen | Primary purpose | Techniques to assess | Initial audit priority |
|---|---|---|---|
| `admin/acquisition_costs.php` | Acquisition cost register/review | Searchable data table, currency formatting, approval/review states, reason capture and detail view | P2 |
| `admin/activate.php` | Account activation | Focused accessible form, password guidance, token-expired/used states, safe feedback | P2 |
| `admin/activity.php` | Staff activity inbox/read state | Inbox/list hierarchy, unread state, filters/pagination if justified, keyboard-accessible mark-read action | P2 |
| `admin/audit-history.php` | Audit history | Dense but readable event table, date/actor/entity filters, event detail disclosure, read-only cues | P1 |
| `admin/branches.php` | Branch governance | Consistent management table, explicit create/edit forms, destructive-action confirmation, scope warnings | P2 |
| `admin/cash-exceptions.php` | Financial exception maker/checker | Review queue, clear requested/approved/rejected states, reason and before/after detail, independent approval confirmation | P1 |
| `admin/cash.php` | Cashier payment and bill workflow | High-clarity bill summary, outstanding balance, stale-version recovery, pending/success/failure states, duplicate-submit prevention | P1 |
| `admin/customer-interactions.php` | Customer conversation/request handling | Conversation timeline, clear customer-vs-staff authorship, request state, safe reply form and empty states | P1 |
| `admin/dashboard.php` | Dashboard, workbench and customer tabs | KPI hierarchy and definitions, tab navigation, responsive queue/table, empty states, role-appropriate actions | P1 |
| `admin/deliveries.php` | Delivery runs, attempts and remittance | Dispatch/route grouping, run-state indicators, mobile action layout, COD and custody distinctions | P1 |
| `admin/device.php` | Repair device/workbench actions | Repair timeline, assignment and stage hierarchy, private-note separation, parts/QA actions, confirmation and feedback | P1 |
| `admin/forgot_password.php` | Password recovery request | Accessible form, generic privacy-preserving response, rate-limit feedback | P2 |
| `admin/intake_create.php` | Intake draft and device details | Logical form grouping, device-entry repeatability, validation summary, evidence capture affordances, mobile camera usability | P1 |
| `admin/intake_evidence.php` | Private intake evidence view | Clear evidence identity/availability, responsive image/document presentation, authorized access and download cues | P1 |
| `admin/intake_issue.php` | Intake review and ticket issuance | Review-before-commit hierarchy, missing-evidence warnings, explicit issue action and recoverable validation | P1 |
| `admin/inventory.php` | Stock overview and operations | Searchable/filterable stock table, on-hand/reserved/available distinction, movement status and safe action hierarchy | P1 |
| `admin/learning.php` | Staff learning/help | Consistent help layout, readable content, role-specific navigation, responsive media | P3 |
| `admin/locations.php` | Storage-location management | Branch context, searchable table, clear capacity/status, accessible forms | P2 |
| `admin/login.php` | Staff authentication | Focused form, accessible labels/errors, password visibility if justified, loading and throttling states | P1 |
| `admin/logout.php` | Session termination POST action | Not a standalone visual page unless an explicit confirmation/error state is rendered; verify safe form/button semantics and CSRF | P2 |
| `admin/mail_outbox.php` | Operational mail/outbox view | Sensitive-data minimization, clear delivery states, readable message detail, role/access cues | P2 |
| `admin/part_requests.php` | Technician requests and manager review | Request queue, clear pending/approved/declined states, reviewer reason, device context | P1 |
| `admin/parts_transfers.php` | Parts transfer workflow | Source/destination context, transfer state, receipt confirmation, quantity hierarchy and exception feedback | P1 |
| `admin/quote.php` | Estimate preparation and revision | Line-item editing, totals, revision identity, customer decision state, explicit submit/review flow | P1 |
| `admin/reports.php` | Operational and financial reporting | Filter layout, period/branch disclosure, accessible charts, table alternatives, pagination and export affordances only if in scope | P1 |
| `admin/reset_password.php` | Password reset | Focused accessible form, expiry/invalid-token state, password policy and success feedback | P2 |
| `admin/staff.php` | Staff accounts and branch assignments | Role-aware account table, assignment visibility, clear active/inactive state, guarded high-impact actions | P1 |
| `admin/staff_home.php` | Role-specific workspace | Role-specific information hierarchy, primary-task shortcuts, responsive queues, no unauthorized action affordances | P1 |
| `admin/stock_evidence.php` | Private stock evidence | Responsive evidence/document view, availability/error states, attachment-only behavior and authorization | P2 |
| `admin/stocktaking.php` | Stock count and reconciliation | Count-vs-system quantity comparison, discrepancy highlighting, reason capture, review/approval state | P1 |
| `admin/ticket.php` | Print-oriented intake receipt/tracking setup | Print CSS, ticket/customer/device identity, readable status labels, evidence availability, QR/manual fallback, private token/PIN handling | P1 |
| `admin/transfers.php` | Device custody transfers | Origin/destination and custody timeline, dispatch/receipt states, clear handoff confirmation | P1 |

### API interaction surfaces (not separate GUI pages)

| Endpoint | User-facing interaction to audit | Techniques / safeguards |
|---|---|---|
| `api/all_courier_locations.php` | Staff courier map data | Loading/empty/error states in map consumer; branch-scoped data; do not leak locations through client cache |
| `api/cache_viewport_tiles.php` | Map tile cache mutation | Pending/error feedback, CSRF, quota and authorization; avoid duplicate requests |
| `api/courier_location.php` | Courier location update | Clear location permission/denial/error feedback, CSRF, assigned-run authorization, privacy-conscious precision |
| `api/get_location.php` | Public tracking or staff location lookup | Clear unavailable state, public tracking session boundary, branch/resource authorization |
| `api/tiles.php` | Public read-only map tile delivery | Map loading/fallback/attribution and offline/error states; endpoint remains read-only |

### Shared presentation layer

Inspect all 20 `views/**/*.php` templates plus shared navigation, form, table, badge, alert, modal, chart, receipt, map and empty-state fragments discovered during the recursive tree scan. Also inventory every stylesheet, local script, icon source, font, image, and third-party asset referenced by the screens. Do not assume a shared component exists solely because multiple pages look similar.

## 5. Phased audit walkthrough

The audit is divided into phases with explicit inputs, actions, evidence, outputs, exit criteria, and safeguards. Complete each phase before treating the next phase as accepted. This is an audit plan, not authorization to change interface code.

### Phase 0 — Establish the baseline and audit controls

**Purpose:** Ensure everyone is reviewing the same source and that no visual change is mixed into the audit.

**Walkthrough**
1. Confirm the working branch is `integrity-review-2026-12-04`; do not create a branch.
2. Record the exact HEAD commit, working tree/source checkpoint, and relevant CI run URLs.
3. Confirm the GUI audit document, route inventory, role/capability matrix, security route inventory, and existing browser suites are available.
4. Record the no-deployment/no-production-data constraint and use synthetic fixtures only.
5. Create an audit evidence register. Each entry gets a stable finding ID, route/path, audit date, reviewer, evidence link or reproduction steps, and status.
6. Explicitly label existing assumptions and unverified states; do not turn a planned test into a passed result.

**Evidence to capture**
- Branch and commit SHA.
- CI run IDs and conclusions for the baseline.
- List of source documents and existing browser test commands.
- Audit evidence register with status values: Not assessed, In review, Confirmed, Not a defect, Blocked, Accepted.

**Deliverable:** Baseline record and empty evidence register.

**Exit gate:** Source baseline and test environment are reproducible; no GUI implementation edits have been made.

### Phase 1 — Build the complete screen, component, and asset inventory

**Purpose:** Prove the audit has not missed a page, shared template, or user-visible interaction.

**Walkthrough**
1. Read the recursive repository tree and compare it with `docs/security-route-inventory.md`.
2. Enumerate every navigable public and admin PHP page, including authentication and error/confirmation states.
3. Enumerate included PHP templates and identify where each is included.
4. Enumerate stylesheets, JavaScript files, local fonts, icon libraries, SVGs, images, and third-party assets.
5. Map each API endpoint to the page, script, map, form, or other UI consumer that calls it.
6. Separate navigable screens from API-only endpoints, CLI-only scripts, background jobs, and reusable templates.
7. Record role/capability access and branch/resource context for each protected page.
8. Identify screens that have multiple tabs, modes, or conditional panels; count them as states of the same screen unless they have distinct navigable routes.
9. Reconcile totals with the current inventory: 35 navigable PHP pages, 20 included templates, 5 API interaction surfaces, and 10 CLI-only scripts. If the recursive scan shows drift, update the inventory and explain the difference.

**Evidence to capture**
- Route-to-template-to-asset relationship table.
- API endpoint-to-UI-consumer table.
- Role/branch access notes for each protected route.
- Missing, orphaned, duplicate, or uncertain inventory entries.

**Deliverable:** Complete screen and dependency inventory.

**Exit gate:** Every discovered route, template, asset family, and API consumer is either mapped or explicitly marked not applicable/unknown with a reason.

### Phase 2 — Static source and interaction-path inspection

**Purpose:** Understand what each screen actually renders and what each visible control does before judging its design.

**Walkthrough**
1. Inspect each page's PHP markup and its included templates.
2. Inspect the CSS selectors and responsive rules that affect the page.
3. Inspect JavaScript event handlers, initialization/failure paths, and DOM updates.
4. Catalogue each link, button, form, table action, dialog, tab, dropdown, and disclosure control.
5. For every form, record method, action, field names, validation, CSRF behavior, success response, error response, and retry behavior.
6. Trace each mutation to its server-side handler and identify the authorization, branch, resource, workflow-state, and audit checks that must remain authoritative.
7. Identify duplicated markup, inconsistent tokens, inline styles/scripts, page-level globals, unnecessary dependencies, dead assets, and expensive/repeated requests.
8. Inspect output contexts and ensure visual changes will not weaken escaping, private evidence handling, or sensitive-data minimization.
9. Do not recommend AJAX/HTMX for an interaction until its current request/response and failure behavior are understood.

**Evidence to capture**
- File and line references.
- Control-to-endpoint map.
- Existing server-side validation and authorization references.
- Repeated component patterns and concrete examples.
- Suspected issues separated from confirmed defects.

**Deliverable:** Static screen inspection sheets and interaction-path map.

**Exit gate:** Every screen has an initial source inspection; every state-changing control has a known server-side destination or a documented investigation item.

### Phase 3 — Browser walkthrough and responsive evidence

**Purpose:** Observe real rendered behavior, rather than infer appearance from PHP source.

**Walkthrough**
1. Prepare a disposable test environment using existing setup and browser-test conventions. Use synthetic records only.
2. Confirm the environment matches the Phase 0 baseline and does not connect to production services or data.
3. Sign in using available synthetic accounts for Super Admin, Branch Manager, Front Desk, Technician, Courier, and Viewer where supported.
4. Open every navigable screen directly and through its normal navigation path.
5. Inspect each screen at 320, 390, 768, 1024, and 1440 CSS-pixel widths.
6. At each relevant viewport, check horizontal overflow, clipped content, table usability, sticky/fixed elements, navigation collapse, touch target spacing, and readable line lengths.
7. Exercise screen states: normal, empty, populated, validation error, permission denied, pending, success, failure, stale data, unavailable evidence, and rate-limited responses where applicable.
8. Exercise keyboard-only navigation: logical tab order, visible focus, activation, escape/close behavior, focus return, and no keyboard traps.
9. Test representative end-to-end journeys: login, intake, issue ticket, technician update, part request/approval, quotation decision, payment, pickup, delivery/remittance, stock movement, report filtering, and customer tracking.
10. Check ticket receipt and report print layouts.
11. Capture screenshots or reproducible notes with route, role, viewport, state, and test data identifier. Avoid screenshots containing real personal or financial information.

**Evidence to capture**
- Screenshot or reproducible browser steps for each confirmed issue.
- Viewport and role metadata.
- Browser console/network errors relevant to the screen.
- Failed and passed interaction notes.
- Print-preview evidence for applicable pages.

**Deliverable:** Browser evidence pack and per-screen walkthrough results.

**Exit gate:** All 35 routes have been opened or have a documented blocker; all applicable major states and role journeys are exercised or explicitly marked unverified.

### Phase 4 — Accessibility, usability, and visual-system assessment

**Purpose:** Evaluate the interface consistently against modern GUI techniques.

**Walkthrough**
1. Check semantic landmarks, one clear page heading, heading order, form labels, table headers/captions, and accessible names.
2. Check keyboard operation, focus visibility, dialog focus management, status announcements, and error identification.
3. Assess text and control contrast, zoom/reflow, touch target size, reduced motion, and non-color status communication.
4. Check visual hierarchy: page title, primary action, secondary actions, critical warnings, and supporting information.
5. Compare typography, spacing, border radius, surfaces, shadows, button hierarchy, status colors, icon families, and form control styles across screens.
6. Check data density, table scanning, pagination, chart alternatives, empty states, and explanation of metrics.
7. Check forms for grouped fields, clear required/optional labels, helpful errors, safe input retention, and clear success/failure recovery.
8. Check loading/pending feedback and ensure no interaction reports success before server confirmation.
9. Check mobile layout and print styles for relevant documents.
10. Use automated accessibility scanners as a screening aid only. Record screen-reader, manual contrast, and assistive-technology checks as unverified unless actually performed.

**Evidence to capture**
- Accessibility findings with affected element and criterion.
- Cross-screen visual inconsistency examples.
- Screenshots showing hierarchy or responsive problems.
- Automated tool output and separate manual-review status.

**Deliverable:** Accessibility and design-system assessment.

**Exit gate:** Each screen is assessed against the same checklist; unperformed manual checks are clearly disclosed.

### Phase 5 — Consolidate, validate, and score findings

**Purpose:** Turn observations into a trustworthy defect register and avoid unnecessary redesign work.

**Walkthrough**
1. Merge duplicate observations that share the same root cause.
2. Classify each item as Confirmed defect, Improvement opportunity, Not a defect, Out of scope, or Blocked.
3. Link every confirmed defect to source or browser evidence.
4. Score each finding from 1–5 for user/workflow impact, frequency/criticality, accessibility/privacy/security risk, implementation effort, and regression risk.
5. Prioritize security, privacy, financial correctness, authorization, and accessibility blockers above cosmetic changes.
6. Identify shared-component fixes that address multiple screens without changing business rules.
7. Estimate dependencies and regression coverage for each proposed change.
8. Separate defects from feature requests. Do not add CRM, offline transactions, external notifications, warranty, new reports, or other unapproved scope as GUI redesign.
9. Review each proposed partial-update interaction and justify whether ordinary PHP navigation/forms, HTMX, or small local JavaScript is the least complex suitable approach.
10. Do not adopt Bootstrap, HTMX, Alpine.js, icon packages, or other dependencies until their current use, compatibility, accessibility, maintenance cost, and bundle impact have been checked.

**Suggested scoring guide**
- Impact: 1 = cosmetic/minor; 5 = blocks or materially risks a core workflow.
- Frequency: 1 = rare; 5 = encountered in a common workflow.
- Risk: 1 = negligible; 5 = security, privacy, financial, or accessibility blocker.
- Effort: 1 = small; 5 = substantial.
- Regression risk: 1 = isolated; 5 = touches shared or sensitive behavior.

Use a documented weighted score or explicit rationale; do not present a numeric ranking as objective if evidence is incomplete.

**Deliverable:** Deduplicated, evidence-backed and scored findings register.

**Exit gate:** Every finding has a classification, evidence, impact, risk, effort, dependencies, and proposed verification.

### Phase 6 — Produce the screen-by-screen redesign plan

**Purpose:** Translate the verified findings into an implementation-ready sequence without yet changing interface code.

**Walkthrough**
1. Create one row for every screen and shared component.
2. Record current pattern, confirmed problem, evidence ID, target technique, proposed visual behavior, affected files, shared component opportunity, priority, effort, dependencies, and regression tests.
3. Group changes into coherent batches: design tokens/shell, forms and feedback, tables/data display, operational workspaces, finance/inventory, customer/public pages, governance, and polish.
4. Identify which changes are visual-only and which alter interaction behavior.
5. For interaction changes, specify request/response contract, pending/error behavior, progressive-enhancement fallback, and authorization/CSRF invariants.
6. Define before/after acceptance checks and screenshot comparisons for each batch.
7. List items that should not be redesigned because current behavior is correct or because the change would expand EDP scope.
8. Rank the backlog by risk reduction and user value relative to implementation effort.

**Required redesign matrix columns**
- Finding ID and screen/component.
- Current behavior and evidence.
- Classification and user impact.
- Recommended GUI technique.
- Proposed target behavior.
- Affected source paths.
- Priority, effort, and regression risk.
- Dependencies and test coverage.
- Acceptance criteria.
- Explicit scope/security guardrails.

**Deliverable:** Prioritized redesign plan and implementation backlog.

**Exit gate:** Every proposed change is traceable to evidence and has acceptance criteria and regression tests.

### Phase 7 — Owner review and approval gate

**Purpose:** Ensure the proposed redesign matches the EDP scope and project constraints before implementation.

**Walkthrough**
1. Present the screen inventory, findings register, visual evidence, and prioritized redesign matrix.
2. Explain high-risk changes and any proposed dependency additions.
3. Mark uncertain findings and unresolved accessibility checks.
4. Identify work that is explicitly excluded or deferred.
5. Obtain approval for the specific redesign batches, not blanket approval for a frontend rewrite.
6. Record accepted, rejected, deferred, and clarification-required decisions.
7. Freeze the approved backlog and baseline screenshots.

**Deliverable:** Owner-reviewed and approved redesign backlog.

**Exit gate:** No GUI implementation begins until approval is recorded. If approval is withheld, retain the audit findings and make no interface changes.

### Phase 8 — Post-approval implementation and verification (future work only)

**Purpose:** Implement only the approved redesign, in small steps, while preserving existing system integrity.

**Walkthrough**
1. Work only on the selected existing branch; do not create a new branch.
2. Implement shared tokens/components before applying them broadly.
3. Keep each change set small and focused on one approved batch.
4. Preserve server-rendered PHP as the source of truth. Add HTMX or Alpine.js only where the approved plan identifies a concrete need.
5. Keep all role, branch, resource, CSRF, workflow-state, and audit checks on the server.
6. Preserve payment idempotency, optimistic locking, maker-checker approval, and audit atomicity.
7. Keep normal links/forms usable when JavaScript is unavailable wherever practical.
8. Run focused PHP, service, security, and browser regressions after each batch.
9. Compare screenshots at the agreed viewport sizes and review keyboard/accessibility behavior.
10. Run the complete Integrity CI against the exact final commit and record results.
11. Stop and correct regressions before starting the next batch.
12. Do not merge, deploy, or modify production configuration/data without separate explicit authorization.

**Deliverable:** Approved GUI improvements with regression evidence and an updated audit trail.

**Exit gate:** All acceptance criteria and relevant tests pass on the exact candidate commit; any unverified operational or manual accessibility work remains explicitly outstanding.

## 6. Phase dependency and completion overview

| Phase | Name | Depends on | Completion evidence |
|---|---|---|---|
| 0 | Baseline and controls | None | Commit/CI baseline and evidence register |
| 1 | Inventory | Phase 0 | Complete route/template/asset/API map |
| 2 | Static inspection | Phase 1 | Source and interaction-path sheets |
| 3 | Browser walkthrough | Phases 0–2 | Per-screen screenshots and state tests |
| 4 | Accessibility and visual assessment | Phases 1–3 | Consistent assessment and accessibility register |
| 5 | Findings consolidation and scoring | Phases 2–4 | Deduplicated, evidence-backed findings |
| 6 | Redesign plan | Phase 5 | Prioritized screen-by-screen redesign matrix |
| 7 | Owner approval | Phase 6 | Recorded accept/reject/defer decisions |
| 8 | Implementation and verification | Phase 7 | Approved changes and passing regression evidence |

Phases 0–7 constitute the audit and planning work. Phase 8 is a separate future implementation stage and must not begin early.

## 6. Provisional redesign priorities

These are provisional workstream priorities, not confirmed defects. Final ordering depends on evidence from the audit.

| Priority | Workstream | Screens | Intended outcome | Guardrail |
|---|---|---|---|---|
| P0 | Preserve security and financial workflow clarity | `admin/cash.php`, `admin/cash-exceptions.php`, `admin/ticket.php`, `admin/intake_issue.php`, `track.php` | Make irreversible/sensitive states and next actions unambiguous | No change to payment idempotency, version locks, maker-checker, CSRF, token/PIN boundary or audit atomicity |
| P1 | Shared application shell and design tokens | All protected staff pages and shared templates | Consistent navigation, spacing, typography, buttons, forms, alerts and status colors | No authorization changes; do not hide direct-access routes |
| P1 | Daily operations workspaces | `admin/dashboard.php`, `admin/staff_home.php`, `admin/device.php`, `admin/intake_create.php`, `admin/deliveries.php` | Improve task visibility, responsive queues, timeline and status comprehension | Preserve role/branch/resource scope and existing workflow gates |
| P1 | Finance, inventory and reports | `admin/cash.php`, `admin/inventory.php`, `admin/stocktaking.php`, `admin/parts_transfers.php`, `admin/transfers.php`, `admin/reports.php` | Improve dense data tables, quantity/balance semantics, filters and review states | No new ledger, cash-close, partial-return or accounting feature without scope approval |
| P2 | Customer and communication screens | `track.php`, `admin/customer-interactions.php`, `admin/quote.php`, `admin/activity.php` | Clear timelines, authorship, revision and request states | Minimize customer data; no CRM or external notification expansion |
| P2 | Governance and evidence screens | `admin/staff.php`, `admin/branches.php`, `admin/audit-history.php`, `admin/intake_evidence.php`, `admin/stock_evidence.php`, `admin/mail_outbox.php` | Better filtering, detail disclosure and evidence readability | Keep sensitive records private and scope-limited |
| P2 | Authentication and utility forms | Login, recovery, activation, reset, locations, acquisition costs and part requests | Consistent accessible form validation and feedback | Preserve generic reset responses, throttling and CSRF |
| P3 | Public/help and cosmetic polish | `index.php`, `learn.php`, `admin/learning.php` | Readability, consistency, responsive layout and reduced asset weight | No marketing/feature expansion |

## 7. Explicit non-goals

- No React/Vue SPA rewrite.
- No Laravel/Symfony migration just to obtain reactive UI components.
- No mandatory HTMX/Alpine.js dependency before the audit demonstrates value.
- No AJAX conversion of full-page GET tab navigation solely for animation or perceived speed.
- No redesign-driven changes to database schema, permissions, financial semantics, audit records, customer data collection, or repair lifecycle.
- No new CRM, SMS/email delivery, offline transaction mode, warranty platform, or other optional EDP feature.
- No production deployment or real-user data testing.

## 8. Definition of audit completion

The GUI audit is complete only when:
- every one of the 35 navigable PHP pages has a recorded assessment or an explicit not-applicable reason;
- all 20 included templates and referenced visual assets have been inventoried and assessed;
- all 5 API interaction surfaces have a mapped UI consumer and state/error behavior;
- each finding has reproducible evidence and a severity/effort score;
- the prioritized redesign matrix identifies affected files, shared components, regression tests and dependencies;
- the project owner has approved the redesign backlog before interface code changes begin.

**Current status (2026-12-05):** Phase 0, Phase 1 and Phase 2 are complete. Phase 3 browser/responsive evidence is substantially collected and documented in `docs/gui-audit-phase-3-browser-responsive-assessment-2026-12-05.md`, but its exit gate remains open for remaining route/state coverage, populated-table checks and human assistive-technology review. Phase 4 accessibility/visual assessment is documented in `docs/gui-audit-phase-4-accessibility-visual-assessment-2026-12-05.md` and remains open pending human screen-reader review, formal contrast measurements, keyboard review, populated-table checks, and print/error-state review. Phase 5 findings and provisional scoring are documented in `docs/gui-audit-phase-5-findings-and-prioritization-2026-12-05.md` and remain open because some evidence gaps and provisional frequency assumptions remain. Phase 6's provisional screen-by-screen redesign matrix is documented in `docs/gui-audit-phase-6-redesign-matrix-2026-12-05.md` and remains open pending closure or explicit owner acceptance of the evidence gaps. Phase 7 owner approval has **not** been granted. No GUI implementation has begun; the Phase 7 approval gate remains mandatory.


### Phase 3/4 execution update — 2026-12-05

The latest expanded Phase 3 diagnostic commit `2e9bff5b5e1050e3dda04eb12d71ecbe6a3fed10` passed the MVP browser workflow (6/6 jobs), Required Integrity CI (5/5), PHP shop (1/1), demand analytics (1/1), and staff activity (4/4). The public browser job confirmed that the workspace drawer has no initial focus and permits both Tab and Shift+Tab to escape; Escape and close-button focus restoration work. It also confirmed that HTTP 401/403/404/429/500 drawer responses are rendered as content rather than handled as failed responses. The map-cache HTTP error false-success finding remains open. The Phase 3 report records these exact results.

Phase 4 has started. Its evidence-backed assessment is recorded in `docs/gui-audit-phase-4-accessibility-visual-assessment-2026-12-05.md`. Confirmed candidates include drawer focus management, drawer/map-cache HTTP error feedback, low-contrast part-request table headings, 320px overflow in stocktaking and acquisition costs, and inconsistent visual families. The report maps every inventoried route and shared surface to current evidence and explicitly identifies remaining manual review. Phase 4 remains OPEN pending human screen-reader assessment, formal contrast measurements, keyboard review of remaining consequential controls, populated-table checks, and print/error-state review.

**Current gate status:** Phase 0–2 complete; Phase 3 evidence substantially complete but exit gate open; Phase 4 assessment started but exit gate open; Phases 5–7 not started. Phase 8 GUI implementation remains prohibited until specific Phase 7 owner approval. No interface code, styles, scripts, dependencies, business behavior, merge, or deployment was changed.


### Phase 5 execution update — 2026-12-05

Created `docs/gui-audit-phase-5-findings-and-prioritization-2026-12-05.md`. Seven evidence-backed findings have been deduplicated and provisionally scored using a documented weighted model (impact 25%, frequency 15%, risk 30%, effort 15%, regression risk 15%). Confirmed P1 findings are drawer focus containment/initial focus, drawer HTTP error handling, map-cache false success, and part-request heading contrast. P2 findings are the 320px stocktaking and acquisition-cost overflows and cross-screen visual inconsistency. Unconfirmed table geometry, long-page, other-dialog, site-wide contrast, print, private-evidence and API-state observations remain separate and are not misrepresented as defects.

**Phase 5 remains OPEN** pending outstanding Phase 4 human accessibility evidence, populated storage/part-request fixtures, confirmation of map-cache response wording/contract, and remaining dialog/print checks. Phase 6 may proceed as a provisional, traceable redesign matrix while preserving all uncertainty labels; Phase 7 owner approval remains mandatory. No interface code, styles, scripts, dependencies, workflows, business behavior, merge or deployment changed.


### Phase 6 execution update — 2026-12-05

Created `docs/gui-audit-phase-6-redesign-matrix-2026-12-05.md`. The provisional matrix covers all 35 navigable PHP page candidates, shared presentation surfaces and five API consumers. It maps current evidence/classification, target technique, affected route/component source area, priority/effort, acceptance criteria and security/EDP guardrails. It sequences candidate work into accessible drawer behavior, HTTP response correctness, measured contrast/narrow-screen corrections, conditional data-heavy fixes, and shared visual foundations.

Phase 6 remains OPEN: Phase 3–5 evidence gaps remain, several routes are deliberately audit-only, frequency scores are provisional, and exact selectors/call sites must be confirmed before any approved implementation. Phase 7 owner review must record decisions for each batch. No GUI implementation, application behavior, dependency, merge or deployment has been authorized or performed.


## 8. Current audit checkpoint — 2026-12-05

The route inventory and current evidence have been reconciled in:
- `docs/gui-audit-phase-3-route-role-state-matrix-2026-12-05.md` — all 35 route candidates mapped to roles, browser suites, states and remaining gaps.
- `docs/gui-audit-phase-3-browser-responsive-assessment-2026-12-05.md` — latest responsive/browser and valid-resource detail evidence.
- `docs/gui-audit-phase-4-accessibility-visual-assessment-2026-12-05.md` — current contrast, keyboard, screenshot and print findings, including superseded earlier findings.
- `docs/gui-audit-phase-5-findings-and-prioritization-2026-12-05.md` — current provisional scoring.
- `docs/gui-audit-phase-6-redesign-matrix-2026-12-05.md` — current provisional work packages.

Current source/test checkpoint for the browser walkthroughs is `0052b3d40b2243ae8421c3f0a3f3ce7b95821113`. The five workflow groups passed on that checkpoint: MVP `47509217486`, Staff Activity `47509217549`, PHP Shop `47509217566`, Demand Analytics `47509217572`, and Required Integrity CI `47509217590`.

**Phase 3–6 remain audit/planning only and are not closed.** Human screen-reader/assistive-technology review, formal whole-site contrast measurement, and several role-specific resource/state walkthroughs remain open. The report-print defect, mobile labels and contrast findings are documented for owner prioritization. No GUI redesign, dependency/framework migration, merge or deployment is authorized. Phase 7 owner approval remains mandatory.


Follow-up route-state evidence after the `0052` baseline:
- Staff Activity run `47510474174` on `646d55471ed535ed57237377e9c96737d3b5fad4` passed all four jobs, including invalid reset-token response, Super Admin empty/populated outbox, synthetic email disclosure keyboard focus, mobile outbox widths and staff-governance regression.
- The route/state matrix and Phase 3/4/5/6 addenda were updated afterward as documentation-only changes. Human assistive-technology review remains unperformed and is a Phase 3/4 blocker.

---

## Section: gui-audit-phase-0-baseline-2026-12-05.md

# GUI audit Phase 0 — baseline and audit controls

**Audit date:** 5 December 2026  
**Repository:** `J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom`  
**Selected existing branch:** `integrity-review-2026-12-04`  
**Verified branch HEAD:** `7e3c184386cef3b38933733b9a8a57e3e2acd859`  
**Scope:** Baseline and audit controls only. No GUI implementation changes, merge, deployment, or production-data access.

## 1. Source checkpoint

The selected branch was compared against commit `7e3c184386cef3b38933733b9a8a57e3e2acd859`; GitHub reported the refs as identical (0 ahead, 0 behind). The commit updates `docs/gui-audit-and-redesign-plan.md` with the phased walkthrough.

- GUI audit plan: [docs/gui-audit-and-redesign-plan.md](gui-audit-and-redesign-plan.md)
- Route/security inventory: [docs/security-route-inventory.md](security-route-inventory.md)
- Role/capability matrix: [docs/authorization-capability-matrix-2026-12-04.md](authorization-capability-matrix-2026-12-04.md)
- Observed authorization matrix: [docs/authorization-matrix-observed-2026-12-04.md](authorization-matrix-observed-2026-12-04.md)
- Role workflows: [docs/role-permissions-and-workflows.md](role-permissions-and-workflows.md)
- Test coverage and CI guide: [docs/test-coverage-and-ci.md](test-coverage-and-ci.md)
- Route inventory contract: `tests/route-security-inventory.mjs`
- Workflow contract: `tests/ci-workflow-contract.mjs`
- Required workflow: `.github/workflows/integrity-ci.yml`

The role matrix is not named `docs/role-capability-matrix.md`; that path does not exist at this checkpoint. The dated authorization matrix above is the actual capability matrix.

## 2. Inventory baseline (source-derived)

The current route inventory records:

| Surface | Count | Classification |
|---|---:|---|
| `admin/*.php` | 32 | Staff and administration pages |
| Root PHP pages | 3 | Public landing, learning, customer tracking |
| `api/*.php` | 5 | API endpoints, not standalone navigable screens |
| `views/**/*.php` | 20 | Included presentation templates |
| `tools/*.php` | 10 | CLI setup, migration, maintenance and simulation |
| `app/**/*.php` | 41 | Application libraries/services |
| `tests/**/*.php` | 37 | Test fixtures/suites |

The GUI plan's 35 navigable-page count is the sum of 32 admin pages and 3 root PHP pages. The five API endpoints, twenty templates, and ten CLI tools are separate inventory categories. These counts have not yet been independently re-derived from a fresh recursive tree scan in this Phase 0 record.

## 3. CI baseline evidence

### Required integrity workflow — push event

- Workflow: RepairTrack required CI integrity gate
- Run: [#172](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47460527531)
- Associated commit: `7e3c184386cef3b38933733b9a8a57e3e2acd859`
- Status/conclusion: completed / success

### Pull-request workflow set — PR #66 merge ref

- Workflow: RepairTrack required CI integrity gate
- Run: [#173](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47460533312)
- Status/conclusion: completed / success

Other focused workflows associated with the same pull-request event include failures and must not be hidden by the green required gate:

1. [MVP dashboard usability regression #1221](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47460533203) — dashboard job failed in `tests/mvp-overview-browser.mjs:225`; observed assertion was actual 1 vs expected 2. The quote browser job also failed earlier during its fixture/service step: `quoteCanPrepare()` received null where an array was required, called from `tests/quotes.php:44` and defined in `app/quotes/repository.php:8`. The public tracking job and single-ticket journey job passed.
2. [Staff activity isolation #1180](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47460533189) — unread-counts job failed in `tests/ticket-issuance-browser.mjs:134` because the page body did not contain `RECEIVED`. The password-reset throttle, staff-governance, and repair-QA jobs passed.

These are recorded as baseline failures requiring triage, not automatically classified as GUI defects. Their causes must be reproduced and tied to current source before any change is proposed. Do not weaken or skip the failing assertions to obtain a green result.

## 4. Environment and safety controls

- Use synthetic fixtures and disposable test databases only.
- Do not access production services, production/customer data, or live credentials.
- Do not perform Windows/XAMPP UAT as part of this automated audit baseline.
- Do not merge or deploy.
- Do not change GUI implementation during Phases 0–7.
- Preserve server-side authorization, branch/resource scoping, CSRF, workflow-state validation, private-evidence controls, payment idempotency, optimistic locking, maker-checker separation, and audit atomicity.
- The GitHub connector exposes remote repository state; it does not expose a local checkout's uncommitted working-tree status. Local working-tree cleanliness is therefore **not verified** by this record.

## 5. Audit evidence register

Status values: Not assessed, In review, Confirmed, Not a defect, Blocked, Accepted.

| Finding ID | Route/path or scope | Date | Reviewer | Evidence / reproduction | Status |
|---|---|---|---|---|---|
| GUI-P0-001 | Selected branch and source checkpoint | 2026-12-05 | RepairTrack audit | Branch-vs-commit comparison; identical at `7e3c184386cef3b38933733b9a8a57e3e2acd859` | Accepted |
| GUI-P0-002 | Required integrity CI, push | 2026-12-05 | RepairTrack audit | Run #172, completed success | Accepted |
| GUI-P0-003 | Focused dashboard and quote browser tests | 2026-12-05 | RepairTrack audit | Run #1221; assertion and fixture TypeError documented above | In review |
| GUI-P0-004 | Staff activity and ticket-issuance browser test | 2026-12-05 | RepairTrack audit | Run #1180; `RECEIVED` assertion documented above | In review |
| GUI-P0-005 | Route, role, template, and asset inventory completeness | 2026-12-05 | RepairTrack audit | Existing route and role documents inspected; fresh recursive tree reconciliation remains for Phase 1 | Not assessed |
| GUI-P0-006 | Local working-tree cleanliness | 2026-12-05 | RepairTrack audit | Not observable through remote GitHub file/commit interface | Blocked |

## 6. Phase 0 exit assessment

**Partially complete.** The branch/commit baseline, relevant documents, synthetic-data constraints, and initial CI evidence are recorded. The required integrity gate passed on push, but two focused workflow runs contain failing jobs. The working-tree state is not remotely observable, and inventory completeness belongs to Phase 1.

Phase 0 must not be described as fully closed until the CI failures have been triaged or explicitly accepted as known baseline failures, and the remaining reproducibility limitations are recorded. No GUI implementation work is authorized by this baseline.


## 7. Follow-up verification of the Phase 0 CI baseline

The selected branch now points to `5955034c7dca4772aa1bf067f76cd6567d124dc3`. This is a documentation-only commit adding this Phase 0 record; its parent is the audited source checkpoint `7e3c184386cef3b38933733b9a8a57e3e2acd859`. The CI run below therefore validates the parent application source, not the documentation commit itself.

### Required integrity gate

- Push run [#172](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47460527531): all five blocking jobs completed successfully.
- PR #66 required-gate run [#173](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47460533312): all five jobs completed successfully.
- The PR run exercised fresh schema constraints/rollback/audit triggers, disposable authentication/session/throttle tests, migration/idempotency/recovery, synthetic full-database/private-evidence restore, and static/security/workflow contracts.

### Focused browser workflow failures — reproduced from job logs

These are separate workflows; a green required Integrity CI gate does not make these failures disappear.

1. [MVP dashboard usability regression #1221](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47460533203)
   - The public quote/tracking browser job passed.
   - The quote-specific job stopped before browser execution: `tests/quotes.php:44` reads missing `$users['ADMIN']`, passes null to `quoteCanPrepare(array $user)`, and raises a TypeError. This is a test-fixture/role-key mismatch at the failing point; no UI conclusion can be drawn from that job.
   - The single-ticket journey, role-policy contract, and branch-management browser jobs passed.
   - The dashboard browser job reached Chrome and failed at `tests/mvp-overview-browser.mjs:225`: actual value 1, expected 2. This is a real assertion mismatch but is not yet classified as an application defect or stale expectation. Reconcile the fixture, query, rendered metric and assertion before changing either.
2. [Staff activity isolation #1180](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47460533189)
   - Password-reset throttle, staff-governance and repair-QA jobs passed.
   - The unread-counts job passed its earlier inbox, report and schema checks, then failed during ticket issuance at `tests/ticket-issuance-browser.mjs:134`: the page body did not contain `RECEIVED`. Determine the actual rendered state and whether the expected label is stale before changing UI or test behavior.

No assertion was weakened, skipped, or silently reclassified. These three failing points remain open for source/fixture reconciliation in the appropriate later audit phases.

### Repository controls and observability

- GitHub branch metadata reports `protected: false` for the selected branch. The detailed branch-protection endpoint returned HTTP 403 to the connected repository integration, so the exact protection/ruleset configuration could not be independently read. Treat required-check enforcement as **not verified**; do not assume that a passing workflow is enforced by branch protection.
- The GitHub repository interface used here exposes committed remote files and commits, not a local checkout's uncommitted working tree. Local working-tree cleanliness remains unobservable.
- The branch metadata indicates this commit is unsigned (`verification.verified: false`, reason `unsigned`). No signed-commit policy has been established by this audit.

## 8. Updated Phase 0 exit assessment

**Partially complete; Phase 0 is not closed.**

Completed: selected branch and source checkpoint recorded; project and data-safety controls recorded; required Integrity CI push and PR gate evidence inspected; focused workflow failures traced to exact failing jobs, test paths and assertions; repository observability limitations recorded.

Carry-forward items:
- Reconcile the quote fixture's legacy `ADMIN` key against the canonical role fixture.
- Reconcile the dashboard's expected count of 2 against the actual rendered/query/fixture value of 1.
- Inspect the ticket-issuance browser state and determine why `RECEIVED` is absent.
- Obtain an authorized read of branch protection/rulesets if the owner needs enforcement status confirmed; the current integration cannot read the detailed endpoint.
- Do not claim local working-tree cleanliness.

Phase 0 may be closed after the three focused failures have a source-backed disposition (fixed with regression evidence, demonstrated stale expectation, or explicitly accepted as a known limitation) and repository-control limitations are accepted. Phase 1 inventory can proceed in parallel, but GUI implementation remains prohibited through Phases 0–7.


## 9. Final Phase 0 resolution — 5 December 2026

This section supersedes the earlier interim "partially complete" assessments above. The three initial test failures and two follow-up focused browser failures have now been reconciled on the selected branch. No assertion was removed or weakened.

**Verified branch HEAD:** `04beac7b052fdd6c6d57b1f7b4d874e953c12e48`

### Resolved failures

| Failure | Source-backed disposition | Verification |
|---|---|---|
| Quote fixture missing legacy `ADMIN` key | Added the expected ADMIN fixture alias to the staff-console fixture without changing production role policy | MVP quote browser job passed |
| Dashboard injected-failure anchor stale | Updated the test's unique injection anchor to match the current metrics array initializer; production dashboard behavior unchanged | Dashboard browser job passed |
| Ticket status expected internal `RECEIVED` | Updated browser expectation to the customer-facing `Received` label already rendered by the application | Staff activity workflow passed |
| Quote controls below 44px on mobile | Added a scoped minimum 44px height and full-width sizing to quote editor controls, excluding checkbox/radio/hidden inputs | Quote browser job passed at 390px |
| Intake evidence warning assertion stale | Updated the regression to assert the actual privacy-safe warning shown when the recorded private evidence file is unavailable | Intake receipt browser job passed |

### Final CI evidence on the verified HEAD

All five workflows below completed successfully on `04beac7b052fdd6c6d57b1f7b4d874e953c12e48`:

- [Required integrity gate #193](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47462364132) — all five jobs passed: fresh schema/constraints/audit triggers; disposable authentication/session/throttle; migration/idempotency/recovery; synthetic database/private-evidence restore; static/security/workflow contracts.
- [MVP dashboard usability regression #1237](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47462364167) — all six jobs passed, including quote/tracking (public and quote-specific), single-ticket journey, role-policy contract, dashboard, and branch-management browser.
- [Staff activity isolation](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47462364143) — all four jobs passed, including unread counts, intake receipt, governance, and repair QA.
- [PHP shop workflow checks](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47462364218) — payment/pickup passed.
- [Demand analytics browser acceptance](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47462364319) — disposable report browser passed.

### Accepted limitations and carry-forward

- GitHub branch metadata reports `protected: false` and protection disabled for this branch. Required checks are passing, but they are **not enforced by branch protection** on this branch. Enabling repository rules is an owner-level governance decision and remains outstanding.
- The latest commit is unsigned; no signed-commit requirement has been established.
- The GitHub integration cannot inspect a local developer checkout's uncommitted working tree. Local cleanliness remains unverified; CI independently checks out the exact committed SHA.
- The screen inventory counts in Section 2 are source-derived from existing records and still require recursive reconciliation during Phase 1. This is intentionally carried into the next phase rather than represented as complete.

### Phase 0 exit decision

**Phase 0: COMPLETE, with the limitations above explicitly accepted and carried forward.** The selected branch and exact source checkpoint are recorded; baseline controls and scope boundaries are documented; the identified test failures have source-backed dispositions; and the focused workflows plus required CI gate are green on the same verified HEAD.

This completion authorizes proceeding to **Phase 1 — complete screen, component, and asset inventory** only. It does not authorize redesign implementation, merging, deployment, or production access. GUI implementation remains gated until the audit and redesign plan (Phases 0–7) is completed and approved.

---

## Section: gui-audit-phase-1-inventory-2026-12-05.md

# GUI Audit Phase 1 — Repository Inventory

**Audit branch:** `integrity-review-2026-12-04`  
**Audited commit:** `7aa72d282f5eeee3a8b18bc5c97ef2f37e245576`  
**Repository tree:** complete recursive Git tree; `truncated=false`  
**Inventory date:** 2026-12-05  
**Scope:** source-path and component inventory only. This is not a claim that every screen has been rendered, functionally tested, or accessibility-audited.

## 1. Inventory totals

| Category | Count | Classification |
|---|---:|---|
| Repository tree entries | 380 | Files and directories |
| Tracked files | 337 | All blob entries |
| Navigable PHP page candidates | 35 | 3 public/root pages + 32 admin pages |
| Included PHP view templates | 20 | `views/**`; not standalone routes |
| PHP API endpoints | 5 | Interaction/data endpoints; not screens |
| Application PHP modules | 42 | Services, repositories, policy and presentation helpers |
| CSS files | 17 | Styling assets |
| JavaScript files | 52 | Browser behavior and scripts |
| Visual/font assets | 5 | Raster/vector images and font files |
| PHP CLI/tool scripts | 10 | Operational scripts; not GUI screens |
| Test files (PHP/JS/MJS/Shell) | 74 | Automated verification; not product UI |

The earlier 35-page estimate is confirmed as **35 navigable PHP page candidates** at this commit. The repository has 152 PHP files across routes, templates, application modules, tests, configuration and tools.

## 2. Navigable page inventory

| Page | Audience / access class | Primary purpose (name/source-level classification) | Inspection status |
|---|---|---|---|
| `admin/acquisition_costs.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Supplier acquisition cost records | Source enumerated; rendered behavior not yet inspected |
| `admin/activate.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Staff account activation | Source enumerated; rendered behavior not yet inspected |
| `admin/activity.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Staff activity feed | Source enumerated; rendered behavior not yet inspected |
| `admin/audit-history.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Audit history review | Source enumerated; rendered behavior not yet inspected |
| `admin/branches.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Branch management | Source enumerated; rendered behavior not yet inspected |
| `admin/cash-exceptions.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Exceptional cash/payment approvals and review | Source enumerated; rendered behavior not yet inspected |
| `admin/cash.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Counter payment and pickup desk | Source enumerated; rendered behavior not yet inspected |
| `admin/customer-interactions.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Customer communication/history | Source enumerated; rendered behavior not yet inspected |
| `admin/dashboard.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Staff operational dashboard | Source enumerated; rendered behavior not yet inspected |
| `admin/deliveries.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Courier/delivery operations and handover | Source enumerated; rendered behavior not yet inspected |
| `admin/device.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Device/repair record workspace | Source enumerated; rendered behavior not yet inspected |
| `admin/forgot_password.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Password recovery request | Source enumerated; rendered behavior not yet inspected |
| `admin/intake_create.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Create intake draft and capture device/customer details | Source enumerated; rendered behavior not yet inspected |
| `admin/intake_evidence.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Review intake condition evidence | Source enumerated; rendered behavior not yet inspected |
| `admin/intake_issue.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Issue/confirm repair intake ticket | Source enumerated; rendered behavior not yet inspected |
| `admin/inventory.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Inventory overview and stock operations | Source enumerated; rendered behavior not yet inspected |
| `admin/learning.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Staff learning/help center | Source enumerated; rendered behavior not yet inspected |
| `admin/locations.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Storage/location management | Source enumerated; rendered behavior not yet inspected |
| `admin/login.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Staff authentication | Source enumerated; rendered behavior not yet inspected |
| `admin/logout.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | End staff session | Source enumerated; rendered behavior not yet inspected |
| `admin/mail_outbox.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Outbound mail queue and delivery review | Source enumerated; rendered behavior not yet inspected |
| `admin/part_requests.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Repair-part request workflow | Source enumerated; rendered behavior not yet inspected |
| `admin/parts_transfers.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Inter-branch parts transfer workflow | Source enumerated; rendered behavior not yet inspected |
| `admin/quote.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Prepare and manage repair quotation | Source enumerated; rendered behavior not yet inspected |
| `admin/reports.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Operational reports and analytics | Source enumerated; rendered behavior not yet inspected |
| `admin/reset_password.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Password reset | Source enumerated; rendered behavior not yet inspected |
| `admin/staff.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Staff account/role management | Source enumerated; rendered behavior not yet inspected |
| `admin/staff_home.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Staff workspace/home | Source enumerated; rendered behavior not yet inspected |
| `admin/stock_evidence.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Inventory evidence review | Source enumerated; rendered behavior not yet inspected |
| `admin/stocktaking.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Stock count/reconciliation workflow | Source enumerated; rendered behavior not yet inspected |
| `admin/ticket.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Repair ticket detail and lifecycle actions | Source enumerated; rendered behavior not yet inspected |
| `admin/transfers.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Transfer review/management | Source enumerated; rendered behavior not yet inspected |
| `index.php` | Public/customer | Public landing page and service entry point | Source enumerated; rendered behavior not yet inspected |
| `learn.php` | Public/customer | Public learning/help content | Source enumerated; rendered behavior not yet inspected |
| `track.php` | Public/customer | Customer repair-status tracking | Source enumerated; rendered behavior not yet inspected |

**Role caution:** “Authenticated staff” is a coarse inventory label, not a permission grant. Exact role/capability and branch restrictions must be verified against route guards and the canonical policy in Phase 2. Customer tracking and public pages remain separate from staff consoles.

## 3. Included view templates

These are PHP view fragments and must be assessed in the context of their calling routes, not counted as separate pages.

- `views/console/activity.php`
- `views/console/audit-history.php`
- `views/console/customer-interactions.php`
- `views/console/device.php`
- `views/console/home.php`
- `views/console/overview.php`
- `views/console/reports.php`
- `views/intake/create.php`
- `views/intake/device-fields.php`
- `views/intake/issue.php`
- `views/learning/center.php`
- `views/parts/requests.php`
- `views/payments/desk.php`
- `views/payments/exceptions.php`
- `views/public/tracking.php`
- `views/quotes/editor.php`
- `views/staff/branches.php`
- `views/staff/locations.php`
- `views/staff/manage.php`
- `views/workspace/navigation.php`

## 4. API interaction surfaces

These endpoints are data/action surfaces, not navigable screens:

- `api/all_courier_locations.php`
- `api/cache_viewport_tiles.php`
- `api/courier_location.php`
- `api/get_location.php`
- `api/tiles.php`

Initial functional grouping from endpoint names:
- Courier location retrieval and map display: `all_courier_locations.php`, `courier_location.php`, `get_location.php`.
- Map tile retrieval/cache: `tiles.php`, `cache_viewport_tiles.php`.

The exact page-to-endpoint consumer mapping, request methods, authorization, CSRF behavior, response/error states, and no-JavaScript fallback are Phase 2 source-inspection items. No endpoint is assumed safe merely because it is called by a UI.

## 5. Styling, scripts, and visual assets

### CSS (17)
- `assets/css/leaflet.css`
- `css/alerts.css`
- `css/base.css`
- `css/console.css`
- `css/dashboard.css`
- `css/intake-wizard.css`
- `css/issuance.css`
- `css/landing.css`
- `css/learning.css`
- `css/login.css`
- `css/payments.css`
- `css/public.css`
- `css/reports.css`
- `css/staff.css`
- `css/workspace-design.css`
- `css/workspace.css`
- `docs/wireframes/wireframe.css`

### JavaScript (52)
- `assets/js/jsqr.min.js`
- `assets/js/leaflet.js`
- `docs/wireframes/wireframe.js`
- `js/intake-wizard.js`
- `js/landing.js`
- `js/leaflet-offline-map.js`
- `js/learning.js`
- `js/login.js`
- `js/public-location-map.js`
- `js/public-tracking.js`
- `js/qr-scanner.js`
- `js/staff.js`
- `js/tracking-qr.js`
- `js/trans.js`
- `js/vendor/qrcode.js`
- `js/workspace-design.js`
- `js/workspace-drawer.js`
- `js/workspace.js`
- `tests/activity-browser.mjs`
- `tests/admin-audit-history-browser.mjs`
- `tests/admin-browser.mjs`
- `tests/branch-management-browser.mjs`
- `tests/ci-workflow-contract.mjs`
- `tests/cod-delivery-browser.mjs`
- `tests/consoles-browser.mjs`
- `tests/customer-interactions-browser.mjs`
- `tests/demand-report-browser.mjs`
- `tests/demo-regression.mjs`
- `tests/device-handovers-browser.mjs`
- `tests/home-browser.mjs`
- `tests/intake-cross-role-browser.mjs`
- `tests/intake-issued-public-browser.mjs`
- `tests/intake-receipt-browser.mjs`
- `tests/intake-search-browser.mjs`
- `tests/login-regression.cjs`
- `tests/mvp-accessibility-browser.mjs`
- `tests/mvp-overview-browser.mjs`
- `tests/mvp-staff-accessibility.mjs`
- `tests/password-reset-throttle-browser.mjs`
- `tests/payment-browser.mjs`
- `tests/public-browser.mjs`
- `tests/public-location-map-xss.mjs`
- `tests/quotes-browser.mjs`
- `tests/repair-part-requests-browser.mjs`
- `tests/reports-browser.mjs`
- `tests/route-security-inventory.mjs`
- `tests/security-output-sinks.mjs`
- `tests/staff-browser.mjs`
- `tests/storage-locations-browser.mjs`
- `tests/ticket-issuance-browser.mjs`
- `tests/tracking-qr-browser.mjs`
- `tests/workspace-browser.mjs`

### Images, vectors, and fonts (5)
- `assets/admin-repair-illustration.jpg`
- `assets/demo/acknowledgment.svg`
- `assets/demo/device-evidence.svg`
- `assets/hero-workshop.jpg`
- `assets/services-repair.jpg`

Asset-to-screen dependency mapping is not inferred from filenames alone. It will be confirmed by source references during Phase 2. The tree contains no tracked font file among the recognized extensions above.

## 6. PHP application modules (non-route)

- `app/auth.php`
- `app/authorization/policy.php`
- `app/console/activity.php`
- `app/console/audit_history.php`
- `app/console/reports.php`
- `app/console/repository.php`
- `app/console/transfers.php`
- `app/console/workspace.php`
- `app/customer/interactions.php`
- `app/dashboard_data.php`
- `app/db.php`
- `app/delivery/repository.php`
- `app/intake/drafts.php`
- `app/intake/evidence.php`
- `app/intake/issuance.php`
- `app/intake/repository.php`
- `app/intake/rules.php`
- `app/inventory/acquisition_costs.php`
- `app/inventory/evidence.php`
- `app/inventory/losses.php`
- `app/inventory/recoveries.php`
- `app/inventory/reservations.php`
- `app/inventory/stock_ops.php`
- `app/inventory/stocktaking.php`
- `app/inventory/transfers.php`
- `app/inventory/valuation.php`
- `app/learning/guides.php`
- `app/learning/simulations.php`
- `app/login_throttle.php`
- `app/mailer.php`
- `app/notify.php`
- `app/parts/requests.php`
- `app/password_reset.php`
- `app/payments/repository.php`
- `app/public/tracking.php`
- `app/quotes/repository.php`
- `app/sms.php`
- `app/staff/branches.php`
- `app/staff/locations.php`
- `app/staff/repository.php`
- `app/status_labels.php`
- `app/web.php`

These modules are implementation dependencies, not independent screens. They include authentication/authorization, console repositories, intake, delivery, inventory, payment, customer, quote, staff, reporting and shared web behavior.

## 7. CLI and operational PHP scripts

- `tools/cache_offline_tiles.php`
- `tools/cleanup_intake_uploads.php`
- `tools/cleanup_stock_evidence.php`
- `tools/create_admin.php`
- `tools/migrate.php`
- `tools/migration_support.php`
- `tools/reset_sim_password.php`
- `tools/seed.php`
- `tools/setup_db.php`
- `tools/simulation_data.php`

These scripts are excluded from the GUI screen count. Their operational safety and documentation belong to the separate security/release audit.

## 8. Test inventory

- `tests/activity-browser.mjs`
- `tests/admin-audit-history-browser.mjs`
- `tests/admin-audit-history.php`
- `tests/admin-browser.mjs`
- `tests/admin-intake.php`
- `tests/auth-role-compatibility.php`
- `tests/authorization-policy.php`
- `tests/branch-management-browser.mjs`
- `tests/branch-management.php`
- `tests/checkout-concurrency.php`
- `tests/ci-workflow-contract.mjs`
- `tests/cod-delivery-browser.mjs`
- `tests/cod-delivery.php`
- `tests/consoles-browser.mjs`
- `tests/customer-interactions-browser.mjs`
- `tests/customer-interactions.php`
- `tests/database-integrity.php`
- `tests/demand-report-browser.mjs`
- `tests/demo-regression.mjs`
- `tests/device-handovers-browser.mjs`
- `tests/device-handovers.php`
- `tests/financial-exception-migration-contract.php`
- `tests/home-browser.mjs`
- `tests/intake-cross-role-browser.mjs`
- `tests/intake-cross-role-fixture.php`
- `tests/intake-issued-public-browser.mjs`
- `tests/intake-receipt-browser.mjs`
- `tests/intake-search-browser.mjs`
- `tests/login-throttle-storage.php`
- `tests/migrations.php`
- `tests/mvp-accessibility-browser.mjs`
- `tests/mvp-backup-restore.sh`
- `tests/mvp-overview-browser.mjs`
- `tests/mvp-single-ticket-journey.php`
- `tests/mvp-staff-accessibility.mjs`
- `tests/part-acquisition-costs.php`
- `tests/parts-loss.php`
- `tests/parts-recovery.php`
- `tests/parts-transfer.php`
- `tests/password-reset-throttle-browser.mjs`
- `tests/payment-browser.mjs`
- `tests/payment-pickup.php`
- `tests/public-browser.mjs`
- `tests/public-location-map-xss.mjs`
- `tests/public-tracking.php`
- `tests/quotes-browser.mjs`
- `tests/quotes.php`
- `tests/repair-part-requests-browser.mjs`
- `tests/repair-part-requests.php`
- `tests/reports-browser.mjs`
- `tests/role-migration-contract.php`
- `tests/route-security-inventory.mjs`
- `tests/security-output-sinks.mjs`
- `tests/seeded-workflow.php`
- `tests/session-cookie-security.php`
- `tests/staff-activity.php`
- `tests/staff-browser.mjs`
- `tests/staff-consoles.php`
- `tests/staff-management.php`
- `tests/staff-reports.php`
- `tests/staff-workspace.php`
- `tests/stock-evidence.php`
- `tests/stock-pilot.php`
- `tests/stock-quarantine.php`
- `tests/stock-valuation.php`
- `tests/stocktaking.php`
- `tests/storage-locations-browser.mjs`
- `tests/storage-locations.php`
- `tests/ticket-issuance-browser.mjs`
- `tests/ticket-issuance.php`
- `tests/ticket-receipt-presentation.php`
- `tests/tracking-qr-browser.mjs`
- `tests/webroot-guardrail.sh`
- `tests/workspace-browser.mjs`

Test files are not UI screens. Browser test coverage and the screen/state each test exercises will be cross-referenced during Phase 2 and Phase 3.


## 9. Verified route-to-template and shared-shell map

The route wrappers and view includes were inspected directly. The following is the source-level composition map at the audited checkpoint. “Inline” means the route emits its page markup directly; it does not mean the screen is a single component.

| Route | Rendered view / shell | Source-level access boundary (summary) |
|---|---|---|
| `index.php` | Public landing page, inline | Public |
| `learn.php` | `views/learning/center.php` | Authenticated account |
| `track.php` | `views/public/tracking.php` | Public tracking token/session flow |
| `admin/acquisition_costs.php` | Inline + `views/workspace/navigation.php` | Account; `inventory.view` |
| `admin/activate.php` | Inline activation form | One-time activation token; no authenticated workspace |
| `admin/activity.php` | `views/console/activity.php` | Account; activity groups scoped by role |
| `admin/audit-history.php` | `views/console/audit-history.php` | Account; platform or branch audit-view capability |
| `admin/branches.php` | `views/staff/branches.php` | Admin account |
| `admin/cash-exceptions.php` | `views/payments/exceptions.php` | Account; exceptional payment review policy |
| `admin/cash.php` | `views/payments/desk.php` | Account; `cashCanOpen()` |
| `admin/customer-interactions.php` | `views/console/customer-interactions.php` | Account; queue-management or assigned-repair view capability |
| `admin/dashboard.php` | Inline + `views/workspace/navigation.php` | Admin account; reports tab redirects to role-scoped report route |
| `admin/deliveries.php` | Inline + `views/workspace/navigation.php` | Account; delivery-management, assigned-view or remittance capability |
| `admin/device.php` | `views/console/device.php` | Account; repair queue, assigned repair or own-report capability |
| `admin/forgot_password.php` | Inline recovery request | Public; CSRF and request throttling |
| `admin/intake_create.php` | `views/intake/create.php` | Account; `intake.register` |
| `admin/intake_evidence.php` | Private evidence response; no ordinary view | Account; `intake.issue`; scoped form/ticket evidence |
| `admin/intake_issue.php` | `views/intake/issue.php` | Account; `intake.issue` |
| `admin/inventory.php` | Inline + `views/workspace/navigation.php` | Account; `inventory.view` |
| `admin/learning.php` | `views/learning/center.php` | Account |
| `admin/locations.php` | `views/staff/locations.php` | Account; `locations.manage` |
| `admin/login.php` | Inline login form | Public; CSRF and login throttling |
| `admin/logout.php` | State-changing POST endpoint; no page render | Session + CSRF; POST only |
| `admin/mail_outbox.php` | Inline + `views/workspace/navigation.php` | Account; `platform.audit.view` |
| `admin/part_requests.php` | `views/parts/requests.php` | Account; repair-parts-request or repair-queue capability |
| `admin/parts_transfers.php` | Inline + `views/workspace/navigation.php` | Account; `inventory.transfer.manage` |
| `admin/quote.php` | `views/quotes/editor.php` | Account; quote prepare or quote record capability |
| `admin/reports.php` | `views/console/reports.php` | Account; `consoleCanViewReports()` |
| `admin/reset_password.php` | Inline password reset form | Public one-time reset token; CSRF and throttling |
| `admin/staff.php` | `views/staff/manage.php` | Account; platform staff oversight or branch staff management |
| `admin/staff_home.php` | `views/console/home.php` (includes overview and navigation) | Account; canonical approved workspace role |
| `admin/stock_evidence.php` | Private attachment download; no ordinary view | Account; `inventory.view`; attachment is forced download |
| `admin/stocktaking.php` | Inline + `views/workspace/navigation.php` | Account; `inventory.view`; separate approval capability |
| `admin/ticket.php` | Inline ticket/receipt view | Account or public tracking authorization; ticket-scoped data |
| `admin/transfers.php` | Inline + `views/workspace/navigation.php` | Account; inventory transfer management or device-transfer receive capability |

This table records the observed first-level guard and render target, not a final authorization certification. The canonical role matrix, all branch predicates, POST action-level checks and negative cross-branch tests are Phase 2 work. In particular, broad labels such as “Account” are not permission grants.

## 10. Confirmed API-to-screen dependency map

| API | Confirmed consumer | Interaction and classification |
|---|---|---|
| `api/all_courier_locations.php` | `admin/deliveries.php` | GET courier/active delivery map data; JSON interaction |
| `api/courier_location.php` | `admin/deliveries.php` | POST courier location update; JSON state-changing interaction |
| `api/cache_viewport_tiles.php` | `admin/deliveries.php` | POST viewport tile-cache request; JSON state-changing interaction |
| `api/get_location.php` | `admin/deliveries.php`, `js/public-location-map.js` used by public tracking | GET ticket location lookup; scoped staff/public tracking interaction |
| `api/tiles.php` | `admin/deliveries.php`, `js/leaflet-offline-map.js`, public map views | GET map tile image; map asset delivery, not a business-data screen |

The API endpoints are not counted as pages. Each has its own HTTP-method and authorization behavior; their full request/response validation, CSRF, privacy, cache and failure-path audit remains Phase 2.

## 11. Shared view and asset dependency groups

### Shared authenticated workspace shell
- `views/workspace/navigation.php` is included by the console activity, audit-history, customer-interactions, device, home, reports, intake create/issue, learning, staff branch/location/manage, quote, and relevant inline admin screens.
- The navigation template itself depends on `app/console/workspace.php`, `app/authorization/policy.php`, `app/console/activity.php`, and `js/workspace-drawer.js`.
- The common authenticated visual stack is `css/base.css`, `css/dashboard.css`, `css/staff.css`, `css/console.css`, `css/workspace.css`, and `css/workspace-design.css`, with selective page-specific styles.
- `js/workspace-design.js` is the shared presentation interaction layer on the majority of the authenticated screens; `js/workspace.js`, `js/workspace-drawer.js`, and `js/trans.js` are selectively loaded.

### Screen-specific groups
- Public landing: `css/base.css`, `css/landing.css`, `js/landing.js`.
- Public tracking: `css/base.css`, `css/public.css`, Leaflet CSS/JS, `js/leaflet-offline-map.js`, `js/public-location-map.js`, `js/qr-scanner.js`, and `js/public-tracking.js`.
- Staff workspace home: common workspace styles, Leaflet/offline map, QR scanner, `js/workspace.js`, and `js/qr-scanner.js`.
- Intake wizard: `css/intake-wizard.css`, `js/intake-wizard.js`, `js/trans.js`, plus shared workspace styling.
- Intake issuance/ticket receipt: `css/issuance.css`, QR generation/scanning helpers where applicable.
- Cash/payment desk and exceptions: `css/payments.css` plus shared console/workspace styles.
- Reports/activity/audit: `css/reports.css` plus shared workspace styles.
- Learning center: `css/learning.css`, `js/learning.js`.
- Branch and delivery maps: Leaflet CSS/JS and `js/leaflet-offline-map.js`.
- Login and account recovery: `css/login.css`; login additionally uses `css/alerts.css`, `js/login.js`, and shared translation helper where included.

External Font Awesome CDN usage was observed on the landing/login/intake pages. This is recorded as a dependency; offline behavior, integrity pinning and failure fallback are not certified here.

## 12. Phase 1 closeout and remaining audit boundaries

**Phase 1 status: COMPLETE — repository inventory and source-level dependency map committed.**

Completed in this continuation:
- Inspected all 35 route candidates at source level and identified their first-level render target or non-page response behavior.
- Confirmed the 20 view templates are fragments, not additional routes.
- Mapped the five API endpoints to their confirmed screen/JavaScript consumers.
- Identified the shared navigation shell, major view include relationships and page-specific asset groups.
- Captured first-level route guards/capabilities without treating them as a completed permission audit.
- Rechecked the branch's required Integrity CI run: it completed successfully on the Phase 1 inventory commit.

Carry forward to Phase 2:
- Rewrite rules, aliases, dynamic links and actual runtime reachability.
- Full route-by-route capability matrix and branch scoping, including action-level POST checks.
- Every form action, validation state, table behavior, modal/dialog, chart, empty/loading/error state and JS fallback.
- Exhaustive per-screen asset edge reconciliation and dead/unused asset detection.
- API negative tests, cache behavior, privacy boundaries and failure handling.

No GUI code, dependency, framework or business workflow was changed. Phases 0–7 remain audit/planning; implementation remains gated until Phase 7 approval.

---

## Section: gui-audit-phase-2-route-action-matrix-2026-12-05.md

# GUI Audit Phase 2 — Consolidated Route and Mutation Evidence Matrix

**Branch:** `integrity-review-2026-12-04`  
**Audit date:** 2026-12-05  
**Source baseline:** `6f471dafe79c3269e13e46701e6f30fb9ccecd3a`  
**Purpose:** Consolidate the Phase 1 route inventory, Phase 2 service-boundary review, dynamic negative tests, and real HTTP/browser CSRF evidence. This is an audit artifact; it does not authorize GUI redesign or alter business workflows.

## Evidence interpretation

- **Dynamic service test** means the named test invokes the service/repository boundary against a disposable database and checks rejection or unchanged state.
- **HTTP/browser test** means a real request is sent to the local test server with a real session and the stated CSRF/resource variation.
- **Static contract** means source inventory/drift protection only; it is not represented as runtime authorization proof.
- Tests are not exhaustive for every possible permutation. The evidence below is the verified coverage boundary, not a blanket claim that every handler has an independent test.

## Consolidated route/action matrix

| Route / action family | Handler → service/repository boundary | Mutation authorization / invariant checked | Dynamic and HTTP evidence |
|---|---|---|---|
| Login, logout, activation, password reset | `admin/login.php`, `logout.php`, `activate.php`, `forgot_password.php`, `reset_password.php` → auth/session/password-reset services | CSRF, throttling, one-time token, active account, session lifecycle; logout POST-only | `admin-browser.mjs` invalid login CSRF (403), invalid logout CSRF (403), GET logout (405), reset flow and expiry; `session-cookie-security.php`, `login-throttle-storage.php`, `admin-intake.php`; Required Integrity security job |
| Staff create/update/deactivate/invite | `admin/staff.php` → `app/staff/repository.php` | Active actor, capability, manager branch scope, target record scope, role/assignment constraints, version and transactional audit | `staff-management.php` foreign-branch direct-ID load/update and audit rollback; `staff-browser.mjs` invalid authenticated POST CSRF (403), wrong-role and unauthenticated route requests |
| Branch governance | `admin/branches.php` → `app/staff/branches.php` | Super Admin governance capability, locked record, version hash, active-ticket/staff deactivation guards, audit transaction | `branch-management.php`, `branch-management-browser.mjs`; Required Integrity role/static contracts |
| Storage locations | `admin/locations.php` → `app/staff/locations.php` | Location-management capability, assigned active branch, normalized code, duplicate check, transactional audit | `storage-locations.php`: unassigned branch denied, invalid/duplicate values rejected, injected audit failure rolls back row; `storage-locations-browser.mjs` |
| Staff activity / mark-read | `admin/activity.php` → `app/console/activity.php` | Category capability and user/branch/assignment-scoped source event; read receipt is per actor | `staff-activity.php`: repeated read idempotency, another staff member's unread count unchanged, unassigned technician event creates no receipt, branch-excluded event omitted; Staff activity workflow unread-count job |
| Intake draft create/edit | `admin/intake_create.php` → `app/intake/repository.php`, `drafts.php` | Intake capability, active assigned branch, actor and draft lock, immutable branch, derived version, field validation | `admin-intake.php`: validation, rollback, stale edit; `admin-browser.mjs`: real session draft submission, tamper rejection, replay (409), mobile and no-JS |
| Intake issue and evidence upload | `admin/intake_issue.php`, `admin/intake_evidence.php` → `app/intake/issuance.php`, `evidence.php` | Issue capability, branch/location match, one-time review key, evidence verification, private file path/hash, atomic ticket/device/evidence/audit transaction | `ticket-issuance.php`: injected late failure rollback and evidence validation; `ticket-issuance-browser.mjs`: invalid CSRF upload submission (403), invalid/partial upload cleanup, expired review key (409), anonymous and foreign-branch private evidence denial; `payment-browser.mjs` foreign private intake evidence denial |
| Repair device, assignment, status, QA, handover | `admin/device.php`, `ticket.php` → `app/console/repository.php`, `transfers.php` | Accountable-branch scope, actor/technician assignment, expected version, legal state transition, quote/QA prerequisites, no self-QA, physical custody receipt | `device-handovers.php`, repair QA regression, `payment-browser.mjs` foreign ticket/device and wrong-branch POST cases; relevant browser workflows |
| Quote draft/share/decision | `admin/quote.php` → `app/quotes/repository.php` | Device branch scope, role/action capability, quote revision, repair state, expiry, immutable decision history | `quotes.php`: foreign device lookup denied, invalid role/action, stale revision, expiry, replay and immutable decisions; `quotes-browser.mjs` |
| Parts requests | `admin/part_requests.php` → `app/parts/requests.php` | Device/request branch scope, open repair state, role, request version and transactional audit | `repair-part-requests.php`: foreign-branch device denial, stale/replay denial, audit rollback; `repair-part-requests-browser.mjs` |
| Counter bill, payment, pickup and financial exceptions | `admin/cash.php`, `cash-exceptions.php` → `app/payments/repository.php` | Branch-scoped bill/ticket/quote/device locks, payment idempotency, version/balance, maker-checker separation, independent decision and stale-state closure | `payment-pickup.php`: financial exception foreign branch, role, same-actor and stale decisions, audit rollback and concurrency; `payment-browser.mjs`: authenticated cross-branch POST matrix with valid CSRF, foreign report/filter scope, direct resource denial; PHP shop workflow |
| Delivery runs, assignment, dispatch, attempt, return and cancellation | `admin/deliveries.php` → `app/delivery/repository.php` | Manager/courier branch assignment, courier ownership, ticket/run/bill/device relationship, custody and state transition | `cod-delivery.php`: foreign manager direct-ID run detail/reassignment, foreign courier denial, rollback on audit failure; `cod-delivery-browser.mjs` real manager/courier sessions and ownership; PHP shop workflow |
| Courier GPS and tile-cache writes | `api/courier_location.php`, `api/cache_viewport_tiles.php` | POST-only, active account/capability, CSRF, assigned run/branch, coordinate/zoom bounds, rate and tile limits | `cod-delivery-browser.mjs`: missing CSRF rejected and valid assigned courier write accepted; `public-browser.mjs`: map cache CSRF and coordinate validation; `staff-browser.mjs`: unauthenticated API writes denied |
| Delivery location reads | `api/get_location.php`, `api/all_courier_locations.php` | Private/no-store, tracking token/PIN or assigned manager branch / courier-owned run | `staff-browser.mjs`: unauthenticated API reads denied; `payment-browser.mjs`: branch-scoped map/report assertions; public tracking browser workflow |
| COD remittance receive/review/resolve | Delivery UI actions → `app/delivery/repository.php` | Front Desk receiver, completed run/branch tie, courier cannot self-receive, independent manager reviewer, reason and physical repayment checks | `cod-delivery.php`: foreign cashier receive and foreign manager resolve denied; same-user separation and delivery audit rollback |
| Inventory reserve/install/return/quarantine/release and adjustments | `admin/inventory.php` → `app/inventory/reservations.php`, `stock_ops.php` | Device accountable branch, active assigned actor, stock snapshot, reserved quantity, allowed movement and audit transaction | `stock-pilot.php`, `stock-quarantine.php`, `stock-valuation.php`; `payment-browser.mjs` valid-CSRF cross-branch mutation attempts rejected |
| Stocktake count/submit/approve/cancel | `admin/stocktaking.php` → `app/inventory/stocktaking.php` | Branch scope, opener/counter/reviewer independence, complete SKU set, locked stock snapshot and audit transaction | `stocktaking.php`: foreign-branch direct-ID count/submit/review/cancel, state unchanged, audit-failure rollback; PHP shop workflow |
| Parts transfer dispatch/receive | `admin/parts_transfers.php` → `app/inventory/transfers.php` | Origin/destination assignment, item/manifest lock, dispatcher/receiver separation, expected receipt and loss controls | `parts-transfer.php`: origin/destination/role/stock cases; `payment-pickup.php` transfer workflow; relevant browser workflow |
| Loss and recovery report/decision | Parts transfer route → `app/inventory/losses.php`, `recoveries.php` | Case/item branch, independent reviewer, quantity snapshot, approval/recovery state and immutable movements | `parts-loss.php`, `parts-recovery.php`: unauthorized actor, stale quantity, independent decision, partial/full recovery and ledger reconciliation |
| Private stock evidence upload/list/download | `admin/stock_evidence.php` → `app/inventory/evidence.php` | Branch capability on involved resource, private path, content/MIME/hash validation, file-count cap, audit read | `stock-evidence.php`: foreign branch and wrong role upload/list/read denied; authorized download audited; tamper detection; PDF scanner fail-closed behavior |
| Device custody transfer | `admin/transfers.php` → `app/console/transfers.php` | Origin/destination assignments, physical source custody, independent receipt, full-device-set and repair responsibility conditions | `device-handovers.php`: destination/origin role and custody denials; browser handover workflow |
| Customer portal and staff conversation actions | `track.php`, `admin/customer-interactions.php` → `app/customer/interactions.php` | Tracking token/PIN/session, ticket-device-thread relationship, write throttle, active staff and branch scope | `public-browser.mjs`: invalid CSRF share attempt, token revocation and public access controls; `customer-interactions.php`: foreign device/thread direct-ID mutation denied; MVP dashboard workflow |
| Reports, audit history and downloads | `admin/reports.php`, `audit-history.php` → `app/console/reports.php`, `audit_history.php` | Role/capability, branch/date scope, audit immutability and private record access | `staff-reports.php`, `admin-audit-history.php`, `reports-browser.mjs`, `admin-audit-history-browser.mjs`; `payment-browser.mjs` foreign branch report query and POST checks |

## Real HTTP CSRF evidence

The test suite goes beyond source-presence checks:

- **Public/authentication:** `admin-browser.mjs` posts a forged token to login and logout and expects HTTP 403; logout GET expects 405. `public-browser.mjs` posts invalid CSRF for a customer action and exercises the map-cache token path.
- **Authenticated staff:** `staff-browser.mjs` submits an authenticated staff mutation with a forged token and expects HTTP 403.
- **Upload/intake issuance:** `ticket-issuance-browser.mjs` submits the real issuance endpoint with a forged token and an upload review key and expects HTTP 403; it also tests invalid upload content and expired review state.
- **Authenticated API:** `cod-delivery-browser.mjs` rejects courier GPS POST without CSRF and accepts a valid token only for the assigned courier; `public-browser.mjs` exercises the tile-cache CSRF token and coordinate validation. `staff-browser.mjs` verifies unauthenticated API writes are denied.
- **Cross-branch with valid CSRF:** `payment-browser.mjs` deliberately submits foreign branch IDs using a valid authenticated session token and expects denial/no successful mutation. This demonstrates authorization is independent of CSRF.

The unit-level `session-cookie-security.php` test additionally rejects empty, forged and superseded session tokens. The static `post-form-csrf-contract.mjs` inventories explicit rendered POST forms and verifies token fields or the specifically reviewed quote helper. It is a drift guard, not the sole evidence for CSRF.

## Verified workflow checkpoints

| Workflow | Run | Result | Relevant coverage |
|---|---:|---|---|
| PHP shop / payment-pickup | `47467520213` | **success** | Payment, pickup, stocktake, COD/remittance PHP regression and browser walkthrough |
| MVP dashboard usability | `47467506226` | **success** | Public/tracking/customer interaction, quote/browser, dashboard and accessibility-related suites |
| Staff activity isolation | `47467579324` | **success** | Repair QA, password-reset throttle, staff governance/direct-ID tests and unread-counts |
| Required Integrity CI | `47467984825` | **success — all 5 jobs** | Fresh schema, disposable auth/session/throttle, migrations/recovery, backup/restore and static/security contracts |

These run IDs were queried after completion; every listed job was completed with conclusion `success`. The Required Integrity CI run is for the report/source checkpoint `6f471dafe79c3269e13e46701e6f30fb9ccecd3a`.

## Phase 2 decision and explicit boundaries

**Phase 2 source, route/action mapping, representative real-HTTP CSRF, cross-branch direct-ID regression, mutation rollback, and owning-workflow verification are complete to the evidence boundary above.** No confirmed cross-branch authorization bypass was found in the inspected implementation or exercised negative cases.

The following are deliberately not claimed and remain separate operational or Phase 3 work:

1. Browser network-failure coverage for every JavaScript fetch (offline, timeout, malformed JSON, 401/403/404/429/500) is not exhaustive. Phase 3 must assess each screen's loading/error/empty states and no-JavaScript fallback.
2. Human screen-reader testing and a formal WCAG 2.2 AA conformance claim have not been performed.
3. Production HTTPS/reverse-proxy behavior, database grants, private-storage ACLs, malware scanning deployment, backup scheduling/retention and restore operations are not proven by disposable CI.
4. The static POST-form contract is a drift detector; runtime HTTP checks cover representative public, staff, upload, and API mutation boundaries, not every individual form permutation.
5. No GUI redesign, dependency/framework migration, new business feature, merge, or deployment is authorized by this phase.

**Handoff:** Phase 3 may begin with browser walkthroughs and responsive/accessibility assessment only. GUI implementation remains prohibited until the Phase 7 approval gate.

---

## Section: gui-audit-phase-2-source-interaction-audit-2026-12-05.md

# GUI Audit Phase 2 — Source and Interaction-Path Audit

**Audit branch:** `integrity-review-2026-12-04`  
**Source checkpoint:** `b9928164a0e9f9ff464ed0e20629016d2a6b13af`  
**Audit date:** 2026-12-05  
**Status:** Source inspection pass recorded; dynamic negative-case and full rendered-screen verification remain open.  
**Scope:** Route guards, mutation entry points, service/repository enforcement, branch/resource scope, form contracts, client-side behavior, and existing test evidence. No application behavior was changed by this audit.

## 1. Executive result

The inspected implementation consistently uses a layered security model: route-level account/capability checks, CSRF checks on state-changing routes, and service/repository checks that reload the active actor and/or lock the target resource while verifying branch assignment, ownership, state, or expected version.

The strongest controls observed are:
- Fresh active-account and role checks at sensitive mutation boundaries.
- Resource-scoped SQL predicates for repair tickets, bills, delivery runs, transfers, inventory records, and private evidence.
- Explicit branch assignment checks rather than trusting a submitted branch ID.
- Transactions and locking reads around high-impact mutations.
- Optimistic version/snapshot checks on repair drafts, quotes, staff records, branch records, stock counts, and payment records.
- Maker-checker restrictions for financial exceptions, inventory exceptions, remittance review, and stocktake sign-off.
- A static route inventory contract and a JavaScript/template output-sink contract.

**No confirmed cross-branch authorization bypass was established in this source inspection.** This is not equivalent to proving that every route/action is safe: the current automated route contract is mostly structural, and complete negative tests for every direct-ID mutation and every individual form are not present as a single exhaustive suite.

## 2. Route and mutation boundary

The Phase 1 inventory identified 32 admin routes, five API endpoints, and three root/public entry points. The existing `tests/route-security-inventory.mjs` independently enumerates the same route sets and asserts that the route inventory has not silently drifted.

The static route contract also:
- Requires an explicit server-side account/session gate on protected admin routes.
- Requires CSRF validation to be present in every inventoried state-changing admin route.
- Requires authenticated account validation and CSRF on the two mutating delivery APIs.
- Requires staff account reloads on courier-location read APIs.
- Detects POST/upload handlers and compares them to an explicit mutation inventory.
- Requires CSRF on public tracking POST actions and keeps map tiles read-only.
- Checks intake evidence and stock evidence route/service boundaries.

**Limitation:** these are source-presence assertions. They do not parse every HTML form and prove that each submit button reaches the expected handler, nor do they execute every route with missing/invalid CSRF, wrong role, inactive account, stale version, or foreign-branch resource IDs. The route contract is a useful drift detector, not a complete dynamic authorization test.

## 3. State-changing action trace

### 3.1 Authentication, staff, branch and location administration

| Action family | Service boundary and observed control | Remaining verification |
|---|---|---|
| Staff create/update/deactivate/invite | `app/staff/repository.php`: actor is reloaded and locked; role/capability and active branch set are checked; Branch Manager scope is constrained; target user is loaded through scoped query; update uses version check; assignment changes are validated; audit event is written in transaction. | Negative tests should attempt cross-branch target IDs, role escalation, changing a user's branch set beyond the manager's own branch, and stale update replay for each action. |
| Branch create/update/activate/deactivate | `app/staff/branches.php`: active Super Admin governance capability is checked at mutation; record is locked; version hash prevents stale save; deactivation is blocked by open tickets or active staff assignments; audit event is transactional. | Dynamic tests should prove a non-Super-Admin cannot call service methods directly and stale branch forms fail without mutation. |
| Storage location create | `app/staff/locations.php`: actor is reloaded/locked, `locations.manage` is required, selected branch must be active and assigned, duplicate location code is checked under lock, audit event is transactional. | Add direct service tests for a forged branch ID, inactive branch and duplicate-code race. |
| Activity mark-read | `app/console/activity.php`: route requires an account and CSRF; activity source is selected by allowed group and user context. | Verify direct activity IDs cannot mark another user's activity read; add negative actor/foreign-ID tests if not already covered. |

### 3.2 Intake, repair lifecycle, quotes and customer interactions

| Action family | Service boundary and observed control | Remaining verification |
|---|---|---|
| Intake draft create | `app/intake/repository.php`: active actor and `intake.register` capability are rechecked; selected branch must be among active assigned branches; draft and audit are transactional. | Confirm cross-branch customer/device identifiers cannot be attached to an unauthorized draft. |
| Intake draft edit | `app/intake/drafts.php`: draft lookup joins active branch and actor assignment; mutation locks draft, checks a derived version, prevents changing original branch, validates entries, and writes audit in transaction. | Test stale version, changed branch assignment during edit, and direct ticket ID from another branch. |
| Intake issue | `app/intake/issuance.php`: active actor and `intake.issue` are checked in transaction; draft version and validation are repeated; selected location is locked and must belong to the draft branch; duplicate fingerprint is checked; evidence is re-verified; ticket, device, acknowledgment, gate, status and audit records are committed together. | Add failure-injection tests for audit insert/evidence race and direct issue against a foreign branch draft. |
| Repair device update / assignment / status / QA | `app/console/repository.php`: device lookup is branch-scoped; actor is reloaded/locked; expected version is checked; technician must be active and assigned to accountable branch; state transitions and quote/QA prerequisites are checked; self-QA is rejected; audit/status events are part of the transaction. | Expand negative tests for forged device IDs, foreign technician IDs, self-QA and stale transition replay across every action. |
| Quote save/review/communication | `app/quotes/repository.php`: device is loaded through active branch assignment; actor is locked/rechecked; quote version is checked; quote changes are restricted by role and repair state; stock parts are resolved against the device's accountable branch; audit event is transactional. | Ensure each quote action has negative direct-ID and stale-version coverage, including branch reassignment between display and submit. |
| Internal part request create/review/resolve | `app/parts/requests.php`: device lookup is role/branch scoped; actor is reloaded/locked; open repair state is required; request branch must match device accountable branch; request version and workflow state are checked; audit is transactional. | Verify request IDs and device IDs cannot be mixed across branches/tickets, including foreign request IDs on review. |
| Customer portal conversations/requests | `app/customer/interactions.php`: private tracking token/PIN is validated against ticket; device must belong to the ticket; create/reply/withdraw actions lock conversation/thread and enforce open/pending state; staff response reloads active actor and checks role and resource scope. | Execute wrong-ticket thread IDs, wrong device IDs, expired portal session, replayed withdraw and staff foreign-branch response tests. |

### 3.3 Payments, delivery and remittance

| Action family | Service boundary and observed control | Remaining verification |
|---|---|---|
| Final bill issuance | `app/payments/repository.php`: ticket is reloaded through assigned active branch; actor is locked and capability rechecked; ticket/bill/quote/device records are locked; device location must match accountable branch; bill revision and repair prerequisites are validated. | Exercise all foreign ticket IDs and concurrent bill issuance in disposable DB tests. |
| Counter payment | Same service: bill is reloaded and branch-scoped; actor is locked; request key is bound to bill/amount/actor context; exact retries are idempotent and mismatched reuse is rejected; bill version/balance/active delivery state are checked. | Verify simultaneous exact retries and audit-failure rollback on latest commit; static source alone cannot prove concurrency behavior. |
| Counter handover | Same service: bill and ticket are reloaded/locked and branch-scoped; paid/open state and handover blockers are checked; active delivery blocks counter pickup. | Add direct foreign bill/ticket and stale handover negative cases. |
| Financial exception request/decision | Same service: request nonce and bill state are checked; request branch must match accountable branch; pending duplicate is blocked; decision requires assigned Branch Manager, different requester, locked request/bill, current eligibility and audit. | Negative tests needed for foreign request ID, same-user approval, changed bill branch/state and stale concurrent decisions. |
| Delivery assign/reassign/dispatch/attempt/return/cancel | `app/delivery/repository.php`: ticket/run/bill/device data is locked; manager and courier branch assignments are checked; courier must be active and assigned to ticket branch; only assigned courier can dispatch/record attempts; run/bill/ticket relationships and device completeness/location are rechecked; cancel/return enforce physical custody and state. | Add a table-driven direct-ID matrix for every delivery mutation, wrong-branch manager, wrong courier, inactive branch, stale run state, and ticket/run mismatch. |
| Courier coordinates | `api/courier_location.php` plus `deliveryLocationAccess()`: POST-only; active staff account; courier capabilities; CSRF; valid coordinates; ticket/run/courier/branch match; run must be dispatched/in progress; response is private/no-store. | Browser/API tests should exercise foreign ticket, foreign run, reassigned courier, inactive branch, malformed JSON and invalid CSRF. |
| Delivery location reads | `api/get_location.php` and `api/all_courier_locations.php`: GET-only, private/no-store; public lookup requires unexpired tracking session token+PIN; staff lookup requires manager assigned branch or courier's own assigned run; query limits courier view to the authorized run. | Confirm all-courier endpoint cannot be accessed by a courier and cannot leak unassigned branch pins under direct query manipulation. |
| COD remittance receive/review/resolve | `app/delivery/repository.php`: receiving staff must be assigned Front Desk; remittance is tied to completed run and branch; courier cannot receive own remittance; manager reviewer must be separately assigned and independent; discrepancy reason and physical repayment conditions are enforced. | Add negative tests for wrong branch, courier self-receipt, same cashier/manager review, foreign remittance ID and duplicate resolution. |

### 3.4 Inventory and physical custody

| Action family | Service boundary and observed control | Remaining verification |
|---|---|---|
| Stock reserve/install/return/quarantine/release | `app/inventory/reservations.php`: actor active/role checked; stock actions constrained by capability; device accountable branch determines stock branch; manager must have exactly one active assigned branch; technician action is restricted to installation; quote item, bill state, holds, installation and original movement are locked/validated; audit and inventory movements are transactional. | The technician branch/assignment path deserves explicit negative tests for a technician assigned to another branch or not assigned to the device. Confirm direct service invocation cannot bypass device assignment constraints. |
| Shelf adjustment/quarantine/count decision | `app/inventory/stock_ops.php`: active assigned manager and branch capability checked; expected on-hand and movement snapshot compared; reserved quantities cannot be consumed; count adjustments require independent approval; pending requests and duplicate adjustments are blocked; audit/movement changes are transactional. | Test foreign branch/part IDs, stale movement snapshots, same-user approval, concurrent count/adjustment and audit rollback. |
| Physical stocktake | `app/inventory/stocktaking.php`: branch scope is checked; open session locks inventory; count uses expected on-hand/reserved/movement snapshot; submission requires opener; approval requires separate assigned manager who did not count; full SKU set and balances are revalidated; cancellation is limited to opener/open session. | Table-driven tests needed for foreign stocktake IDs, branch switching, opener/reviewer/counter conflicts, missing SKU and stale counts. |
| Parts transfer dispatch/receive | `app/inventory/transfers.php`: origin branch capability and source stock are checked; destination must be active; inventory balances/movements and audit are transactional; receive reloads manifest/item under lock, rejects dispatcher self-receipt, checks expected receipt and outstanding quantity, and blocks unresolved formal loss. | Add direct foreign transfer/item IDs, wrong receiving branch, same-user receipt and concurrent partial receipt cases. |
| Loss/recovery report and decision | `app/inventory/losses.php`, `recoveries.php`: manifest and line are locked; manager branch and independence are checked; missing/recovery quantities are reconciled; only approved loss can be recovered; stale physical receipt and duplicate pending cases are rejected; stock and audit updates are transactional. | Test cross-branch case IDs, dispatcher self-approval, stale quantities, duplicate recovery, and audit failure rollback. |
| Parts transfer investigation evidence | `app/inventory/evidence.php`: evidence case is resolved from transfer/exception resource; actor must hold capability at one of the involved branches; case and item state are locked; file is privately staged and verified; evidence count limit enforced; reads re-check authorization, private path and integrity hash. | Add explicit foreign case/file ID and branch-only-one-side tests for every evidence action. |
| Device custody transfer | `app/console/transfers.php`: actor assignment at origin/destination is checked and locked; dispatch requires source device physically at origin; transfer item and custody event are transactional; receiving staff must be assigned to destination; expected item status/custody/location are rechecked; repair responsibility changes only after all ticket devices are received, no bill is issued, source parts/holds are reconciled, and destination manager is authorized. | Add negative tests for foreign manifest/item IDs, wrong receiving branch, incomplete ticket device set, stale origin and responsibility acceptance without complete physical receipt. |

### 3.5 Public tracking, authentication lifecycle and map cache

| Action family | Service boundary and observed control | Remaining verification |
|---|---|---|
| Public tracking login/session | `track.php`: POST requires CSRF; code format is constrained; token lookup is throttled; the session stores token/PIN context with expiry; every subsequent request revalidates the token/PIN so code replacement revokes existing sessions. | Exercise expiry, revoked token, wrong PIN, rate-limit, session fixation/regeneration and cross-ticket device/thread ID cases. |
| Public customer approval, message, reply and withdrawal | `track.php` delegates to tracking/interaction services; write actions require a valid portal session, CSRF and per-token write throttle; thread/device ownership and open/pending state are rechecked in transactional services. Withdrawal explicitly does not cancel the repair ticket. | Add direct request replay and wrong-ticket/thread/device ID tests for every portal action; verify generic errors do not disclose ticket existence. |
| Login/logout | Login requires CSRF and login throttling; logout is POST-only and CSRF-protected; logout clears session state and destroys the session. | Confirm session ID regeneration after successful login and test GET logout, invalid CSRF, inactive account, stale role and session reuse after logout. |
| Activation/password reset | Activation and reset forms require CSRF, token shape/expiry checks and throttling; activation consumes a one-time token and enables only eligible staff accounts; reset is delegated to the password-reset service. Forgot-password response should remain generic. | Verify one-time token replay, expired token, account enumeration resistance, concurrent token consumption and no session/role bypass. |
| Offline map tile cache | `api/cache_viewport_tiles.php`: POST-only; delivery manager authorization; CSRF; shared global rate limiter; coordinate/zoom bounds; finite per-request tile cap and total cache cap; fixed OpenStreetMap tile host. | Review redirect handling: the HTTP context currently enables `follow_location`; constrain redirects or explicitly validate final destination if the endpoint's fetch policy is hardened. Also test disk-write failure, cache quota race and rate-limit behavior. |

## 4. POST forms, CSRF, validation and stale-state handling

The route contract confirms CSRF checks are present in the inventoried mutation routes, and inspected view fragments show hidden CSRF fields on payment actions, workspace logout, and delivery forms. Public tracking and API mutations also check CSRF at their entry points.

Observed server-side validation patterns include:
- Explicit request method checks and 303 post/redirect/get on many admin actions.
- Request parsing through shared text helpers or typed validation before service calls.
- Domain-level validation repeated inside service/repository functions rather than trusting HTML constraints.
- Optimistic version checks for drafts, quotes, staff, branches, bills, stock snapshots and workflow records.
- Transaction rollback on domain/database errors.
- User-facing notices/errors rendered through escaped text and status/alert roles on key payment and interaction views.

**Gap:** the current static route test only checks that a route source contains `csrfIsValid`; it does not prove every POST form contains a token, that each form's action maps to the intended handler, or that every action has a useful field-level error state. The form audit should be upgraded to enumerate rendered forms and submit each one with missing/invalid CSRF, invalid input, stale version and foreign resource IDs. Do not rely on `required`, input types, or client validation as security controls.

## 5. Branch filters and direct-ID access

Observed positive source controls:
- Operational repair device queries use a shared scope predicate based on accountable branch and active assignment.
- Cash ticket/bill lookups bind the ticket/bill to accountable branch and active assignment.
- Quote and part-request lookups use the device's accountable branch.
- Inventory desks validate selected branch against active assignments; mutation services independently recheck branch access.
- Delivery manager/courier reads and writes use assigned branch and/or courier ownership.
- Transfer services distinguish physical custody branch from accountable repair branch; receiving custody alone does not grant repair access.
- Private evidence reads use service-level case/resource authorization and integrity checks.
- Branch report filters are checked against the user's branch list; reports use role-scoped SQL predicates.

**Direct-ID negative-case gap:** the audit did not execute the complete matrix of Branch A user + Branch B IDs against every GET detail, POST mutation, evidence download, report filter, delivery run, stocktake, transfer, quote, payment and customer conversation endpoint. Existing service tests cover many business workflows, but the static route inventory does not prove this matrix. This is a required pre-close test activity, not a claim of a known vulnerability.

## 6. Tables, charts, dialogs, navigation and page states

Source-level UI evidence observed:
- Reports use labeled filter forms, summary sections, semantic table markup, a horizontally scrollable daily table region, and pagination navigation.
- Report charts are server-rendered HTML/CSS bars with text/summary descriptions, not dependent on a charting JavaScript runtime.
- Payment desk renders explicit status/alert feedback and multiple separate action forms with CSRF fields.
- Workspace navigation uses semantic navigation landmarks, current-page state, labeled icon links, logout POST forms, and a no-JavaScript page-navigation list.
- Workspace drawer creates a dialog-like side panel with `aria-modal`, title association, close controls, loading text, toast live region, and fallback to full-page navigation on fetch failure.
- Delivery map and courier controls are loaded only on the delivery screen and use the local Leaflet asset plus local map integration.

**Remaining UI-state work:** source inspection does not establish that all tables have correct captions/sort semantics, all dialogs trap/restore focus correctly, all empty/error/loading states are reachable and understandable, all pagination retains filters, or that every screen is usable at narrow widths and with assistive technology. Those are reserved for the Phase 3 browser/responsive walkthrough and accessibility evidence.

## 7. JavaScript dependencies and failure behavior

Observed local dependency posture:
- The map uses locally tracked Leaflet JS/CSS; no runtime dependency on a remote CDN was observed for that map.
- The delivery map integration handles missing Leaflet/container by not initializing the map, and map requests use a POST endpoint with CSRF for tile caching.
- The workspace drawer restricts navigation to same-origin URLs, provides a full-page link, and falls back to full-page navigation when fetch/fragment processing fails.
- Drawer inline script execution is restricted to the delivery page; fetched markup is not treated as a general-purpose arbitrary script execution source.
- The public tracking page has a separate script path and the output-sink contract checks unsafe JavaScript interpolation and known HTML parsing/dynamic-code sinks.
- The security output-sink test scans production JavaScript and PHP templates for selected unsafe sinks, and checks contextual escaping in selected templates.

**Known limitations:**
- The sink test is marker-based and cannot prove the absence of all DOM XSS or unsafe URL construction.
- Failure handling for every fetch call has not been exercised under offline, timeout, malformed JSON, 401/403/404/429/500, or partial response conditions.
- No-JavaScript behavior is explicitly supported by workspace navigation; no equivalent proof has yet been collected for every interactive workflow.
- Leaflet is local but its version/update provenance and third-party license/asset review should remain part of dependency maintenance.
- The source audit did not establish a complete inventory of all runtime script imports and dead/unused assets.

## 8. Existing automated test reconciliation

The repository has targeted PHP/service and browser tests aligned to several of the audited domains:

| Domain | Existing tests observed | Coverage interpretation |
|---|---|---|
| Authorization/session | `authorization-policy.php`, `auth-role-compatibility.php`, `session-cookie-security.php`, `route-security-inventory.mjs` | Policy and route drift contracts; not a complete endpoint/action negative matrix. |
| Intake/evidence | `admin-intake.php`, `ticket-issuance.php`, `intake-cross-role-fixture.php`, `intake-receipt-browser.mjs`, `intake-issued-public-browser.mjs`, `intake-cross-role-browser.mjs` | Meaningful workflow and role coverage; add direct foreign-ticket/evidence and failure-injection cases. |
| Repair/quote/parts | `quotes.php`, `repair-part-requests.php`, `device-handovers.php`, corresponding browser tests | Core workflow coverage; not every route action or cross-branch ID permutation. |
| Payments/delivery | `payment-pickup.php`, `checkout-concurrency.php`, `cod-delivery.php`, payment/COD browser tests | Covers payment and delivery scenarios; re-run and verify concurrency/idempotency and maker-checker failure rollback against this source checkpoint. |
| Inventory/custody | `parts-transfer.php`, `parts-loss.php`, `parts-recovery.php`, `stocktaking.php`, `stock-pilot.php`, `stock-quarantine.php`, `stock-valuation.php`, `storage-locations.php`, `device-handovers.php` and browser tests | Stronger domain-level coverage exists; expand negative direct-ID/branch assignment cases and audit-failure rollback. |
| Reporting/audit | `staff-reports.php`, `admin-audit-history.php`, reports/audit browser tests | Report role/branch behavior and UI landmarks are covered in part; complete date/filter/branch direct-request negatives and pagination error states. |
| Output/UI safety | `security-output-sinks.mjs`, `public-location-map-xss.mjs`, MVP accessibility/browser tests, workspace browser test | Selected sinks and accessible landmarks are guarded; no claim of human WCAG conformance or exhaustive screen reader testing. |

The route and sink tests are contracts that run in CI, but a green static contract is not a substitute for executing the domain tests and browser suites. CI evidence for this audit report's new commit must be checked after the documentation commit.

## 9. Prioritized follow-up work before Phase 2 closure

| Priority | Work item | Required evidence |
|---|---|---|
| P0 | Add a reusable direct-ID cross-branch negative test matrix for all sensitive detail/download/mutation routes. | Branch A actor receives denied/not-found result for Branch B resource; no row, audit event, file, or balance mutation occurs. |
| P0 | Upgrade form contract from route-level CSRF presence to rendered form/action coverage. | Every POST form has CSRF; missing/invalid CSRF is rejected; each action has server-side validation and deterministic error response. |
| P0 | Re-run payment idempotency, maker-checker, audit-failure rollback and COD/remittance reconciliation tests. | CI results and database assertions at the audited commit. |
| P1 | Add direct-ID negative cases for delivery runs, stocktakes, inventory transfers/loss/recovery/evidence and staff administration. | Wrong branch, wrong actor, inactive account, stale state and same-actor approval all fail closed. |
| P1 | Exercise JavaScript network failures and no-JS fallbacks for drawer, delivery map, tracking, intake and report filters. | Browser tests for timeout/offline/malformed/error responses and keyboard/full-page fallback. |
| P1 | Complete UI behavior review of tables, dialogs, charts, filters and pagination. | Phase 3 per-screen evidence including 320–1440px responsive coverage and keyboard/focus states. |
| P2 | Finish runtime dependency and asset-use inventory. | Script/CSS references mapped to routes; unused assets identified only with repository-wide reference evidence. |

## 10. Audit boundaries and decision

This report records source evidence and concrete test gaps. It does not claim:
- Every POST form was dynamically submitted.
- Every route was tested with foreign branch IDs.
- Every UI state was browser-rendered or human-reviewed.
- Production DB grants, storage ACLs, HTTPS/proxy behavior, PDF malware scanning, or deployment configuration were verified.
- The application is production-ready or WCAG 2.2 AA compliant.

**Phase 2 remains in progress.** The next closure gate is automated negative-case coverage and execution evidence for the gaps above. No GUI redesign, framework migration, dependency addition, feature expansion, merge, or deployment is authorized by this audit.


## 9. Rendered POST form CSRF inventory — added 2026-12-05

A new static contract, `tests/post-form-csrf-contract.mjs`, inventories explicit `method="post"` forms across all PHP files under `admin/` and `views/`, plus the three public root entry points. It requires each form to include a `csrf_token` field directly or to call a specifically verified helper. The existing quote editor helper `quoteFormFields()` is checked at its definition to ensure it emits both the token field and `csrfToken()`; this avoids treating an arbitrary helper invocation as proof.

The new contract is wired into the required Integrity CI static/security job after the route inventory contract. It is intended as a source-drift guard, not a runtime CSRF proof: it does not execute every form with missing, malformed, expired, or replayed tokens, nor does it prove that a dynamically generated form is covered. Those runtime cases remain open for the negative-test matrix.

The existing domain tests were also sampled against the Phase 2 gaps:
- `tests/repair-part-requests.php` includes a technician foreign-branch device denial, role-denial cases, stale request-version rejection, replay rejection, and an injected audit-write failure that verifies rollback.
- `tests/parts-transfer.php` exercises unauthorized dispatch roles and invalid origin/destination or stock-reservation cases.
- `tests/stocktaking.php` includes an outsider branch denial and stocktake state/sign-off controls.
- `tests/device-handovers.php` covers destination/origin role and custody-transfer denials.
- `tests/payment-pickup.php` and `tests/cod-delivery.php` cover financial role separation and financial/delivery workflow invariants.

These are meaningful targeted tests, but they do not constitute the complete cross-branch direct-ID matrix across every route family. Test-by-test coverage mapping, route-level invalid-CSRF execution, and browser/network failure-state coverage remain outstanding.

**CI checkpoint:** Required Integrity CI run `47465994434` for commit `4a27624be563dee524f96ef28820fe88d705ffe7` was superseded/cancelled when the report update triggered a newer push. The first complete attempt on that sequence exposed a defect in the new test's quoted-method regex; this was corrected in commit `8edafdc9580f9fd61bf9e6066227f03c6cc49339`. Required Integrity CI run `47466159583` for that exact corrected commit completed successfully: all five jobs passed, including the static/security contract job that executes `tests/post-form-csrf-contract.mjs`, fresh schema/rollback, disposable auth/session/throttle, migration/idempotency/recovery, and synthetic backup/restore. This is a green CI result for the exact test/source checkpoint, not proof that the remaining dynamic Phase 2 gaps are closed.


## 10. Dynamic authorization and mutation regression expansion — 2026-12-05

The following focused negative tests were added to existing disposable-database suites. They exercise service boundaries with known foreign-branch IDs rather than relying only on route-source text.

| Mutation family | Added dynamic case | Verification checkpoint |
|---|---|---|
| Stocktaking | A manager assigned only to another branch attempts direct-ID count, submit, review and cancel. Tests assert stocktake status and line attribution remain unchanged. | PHP shop workflow #1140, PHP regression step passed on commit `5d011e45a269b317a5012d866caeea04bdbf2ae6`. |
| Stocktaking audit | Injected failure on `STOCKTAKE_SUBMITTED` audit insert; assert submission state and event both roll back before retrying normally. | Same PHP regression step passed. |
| Delivery run | Foreign-branch manager attempts direct-ID run detail and reassignment. | Same PHP regression step passed. |
| COD remittance | Foreign-branch Front Desk attempts receipt; foreign-branch manager attempts discrepancy resolution. | Same PHP regression step passed. |
| COD delivery audit | Injected failure on `COD_DELIVERED` audit insert; assert run state, device custody, payment and successful attempt all roll back. | Same PHP regression step passed. |
| Customer interactions | Branch Manager attempts staff mutation using a device ID from another branch while supplying a known thread ID. | MVP dashboard usability #1256 completed successfully; public/tracking regression path passed on commit `322e4af43c07870785b2eb1f5a6735db17a4066c`. |
| Staff management | Foreign-branch Branch Manager attempts direct-ID read and update of another branch's staff member. | Staff activity isolation #1220 queued at time of update; this new test is not yet verified. |
| Session CSRF | Empty, forged, and superseded session CSRF tokens are rejected; active token validates. | Required Integrity CI #234 completed successfully on current source commit `b9928164a0e9f9ff464ed0e20629016d2a6b13af`; authentication/session/throttle job passed. |

The Required Integrity CI run #236 completed successfully on the report commit `e0f35c924766349e39548ac38568bbb19685af7f`. The PHP shop workflow #1140 completed successfully on source commit `5d011e45a269b317a5012d866caeea04bdbf2ae6`, including its PHP payment/pickup/stocktaking/COD regression step and Chrome billing/COD walkthrough. The MVP dashboard usability workflow #1256 completed successfully on commit `322e4af43c07870785b2eb1f5a6735db17a4066c`, including public/tracking/customer-interaction tests. In Staff activity isolation workflow #1220 on source commit `b9928164a0e9f9ff464ed0e20629016d2a6b13af`, the repair QA, password-reset throttle and staff-governance jobs all completed successfully; the unread-counts job was still running at report time. The staff-governance job executed the new foreign-branch staff direct-ID read/update tests successfully.

### Phase 2 closure blockers retained

Phase 2 is **not closed**. The remaining evidence gaps are:
1. Complete one consolidated route/action matrix linking every state-changing form and API action to its handler, service, authorization predicate and dynamic negative test.
2. Execute route-level HTTP submissions for missing, invalid and stale CSRF tokens across representative public, staff, upload and API mutations. The current CSRF unit tests and static form inventory do not substitute for this.
3. Complete direct-ID foreign-branch negative cases for remaining sensitive resource families not yet explicitly exercised in tests (including private evidence/downloads, activity mark-read, storage locations, intake issue/evidence, quote actions, payment exception decisions and remaining delivery API payload combinations).
4. Add audit-failure rollback or concurrency evidence where a mutation family currently has only source-level transaction evidence.
5. Verify every newly added dynamic test on its owning workflow and capture final workflow results before closure.

Phase 3 remains a separate upcoming stage for browser walkthroughs, responsive behavior, keyboard/focus and accessibility review. No redesign implementation, dependency change, or business workflow change is authorized before the Phase 7 approval gate.


## 11. Latest verification snapshot

- Current report commit: `e0f35c924766349e39548ac38568bbb19685af7f`.
- Required Integrity CI #236: **success** on the exact report commit.
- PHP shop workflow #1140: **success**, including the new stocktaking and COD direct-ID/audit-rollback tests and existing browser walkthrough.
- MVP dashboard usability #1256: **success**, including customer interaction service/browser regression.
- Staff activity isolation #1220: repair QA, password-reset throttle and staff-governance jobs **success**; unread-counts job remained in progress when checked. The staff-governance test containing the new foreign-branch staff direct-ID read/update assertions passed.
- No production deployment, merge, new branch, GUI redesign, framework/dependency change or business workflow change was made.

**Decision:** Phase 2 remains open. The newly added tests are green in their owning PHP/MVP/staff-governance job checkpoints, but the complete direct-ID route/action matrix, per-route HTTP CSRF negative submissions, and remaining private-evidence/download, activity, location, intake, quote, payment-exception and delivery API payload negatives still need explicit test evidence. Do not start Phase 3 or implement GUI changes until Phase 2 is closed and the Phase 7 approval gate is reached.


## 12. Phase 2 closure addendum — 2026-12-05

This addendum supersedes the earlier open-blocker and verification-snapshot statements in Sections 10–11. Those sections accurately recorded the state at their original update time but are no longer the latest audit decision.

### Consolidated route/action matrix

The full route-to-handler-to-service authorization and test mapping is now recorded in:

[`docs/gui-audit-phase-2-route-action-matrix-2026-12-05.md`](gui-audit-phase-2-route-action-matrix-2026-12-05.md)

It maps the public/authentication, staff/branch/location, activity, intake/issuance/evidence, repair/device, quote, parts request, payment/financial exception, delivery/COD, inventory/stocktake/transfer/loss/recovery, private evidence, customer portal, report/audit, and API route families. Each row records the service boundary, authorization invariant, and actual test evidence. Static contracts are explicitly distinguished from dynamic service and HTTP evidence.

### Reconciliation of the former blockers

1. **Route/action matrix — complete.** The consolidated matrix is committed as a separate audit artifact.
2. **Representative route-level HTTP CSRF — complete.** Real browser requests exercise forged tokens on authentication/login and logout, authenticated staff mutation, intake evidence issuance/upload, public tracking actions, and authenticated API writes. Missing-token courier GPS writes are rejected; valid-token writes succeed only for the assigned courier. Cross-branch mutation requests are also tested with a valid CSRF token, demonstrating that CSRF does not replace resource authorization. The unit test rejects empty, forged and superseded session tokens. The static POST-form contract remains a drift detector and is not misrepresented as runtime proof for every form.
3. **Direct-ID branch/resource negatives — reconciled against existing suites.** The test map identifies exercised coverage for private intake and stock evidence, activity read receipts, storage-location creation, intake issue, quotes, payment exceptions, stocktakes, staff records, delivery runs/remittances, customer interaction threads, inventory transfers/loss/recovery, and device custody. Not every possible ID permutation has an independent test; the exact verified boundary is stated in each matrix row.
4. **Rollback/concurrency — evidence present across critical mutation families.** Existing tests inject audit failures for intake issuance, staff governance, storage locations, stocktake submission, COD delivery, financial exceptions and related inventory/repair workflows; payment/exception and checkout suites also exercise concurrency and stale state.
5. **Owning workflows — verified.** The PHP shop/payment-pickup run, MVP dashboard run, and Staff activity isolation run have all been polled after completion. Every job in each run concluded successfully. Required Integrity CI run `47467984825` also completed with all five jobs successful.

### Verified workflow results

| Workflow | Run ID | Final result |
|---|---:|---|
| PHP shop / payment-pickup | `47467520213` | All job(s) successful |
| MVP dashboard usability | `47467506226` | All 6 jobs successful |
| Staff activity isolation | `47467579324` | All 4 jobs successful |
| Required Integrity CI | `47467984825` | All 5 jobs successful |

Required Integrity CI covered fresh schema/constraints/rollback, disposable authentication/session/throttle security, migrations/idempotency/recovery, synthetic full-database/private-evidence restore, and static/security/workflow contracts.

### Phase 2 decision

**Phase 2 is complete at the documented audit and test-evidence boundary.** The source/interaction review, route/action mapping, representative HTTP CSRF checks, key cross-branch/direct-ID negative tests, mutation rollback/concurrency evidence, and owning CI verification are recorded. No confirmed cross-branch authorization bypass was found in the reviewed source or exercised negative cases.

This is not a claim of exhaustive penetration testing or production readiness. The following remain explicit carryovers:
- Phase 3: per-screen browser walkthroughs, responsive review, keyboard/focus and accessibility assessment, and deeper UI loading/empty/error-state review.
- Phase 3: exhaustive JavaScript offline/timeout/malformed-response and HTTP error-state testing across every fetch consumer.
- Operational verification: production HTTPS/reverse-proxy behavior, database grants, storage ACLs, scheduled backup/retention and restore operations.
- PDF malware scanning remains dependent on deployment configuration; the code path's fail-closed behavior is covered, but production scanner installation/configuration is not.
- Formal human WCAG 2.2 AA conformance has not been established.

No GUI redesign, framework/dependency migration, business feature expansion, merge, or deployment was performed. Phase 3 may proceed as an assessment only. GUI implementation remains prohibited until the Phase 7 approval gate.

---

## Section: gui-audit-phase-3-browser-responsive-assessment-2026-12-05.md

# GUI Audit Phase 3 — Browser Walkthrough and Responsive Assessment

**Branch:** `integrity-review-2026-12-04`  
**Audit date:** 2026-12-05  
**Source checkpoint:** `1e826379a80c81b9236344ef78091014e6eb6481`  
**Status:** Targeted screenshot review, responsive walkthroughs, focus diagnostics and network-failure diagnostics completed; Phase 3 exit gate remains open for the remaining route inventory and human assistive-technology review.  
**Authorization boundary:** Assessment only. No GUI redesign, CSS/JS behavior change, dependency change, or business workflow change is included.

## 1. Scope and method

Phase 3 follows the Phase 2 closure recorded in `docs/gui-audit-phase-2-source-interaction-audit-2026-12-05.md` and the consolidated route/action matrix. This pass reviewed the Phase 1 screen inventory, the current browser-test sources, and completed GitHub Actions browser workflow results for the exact source checkpoint.

The audit distinguishes:
- **Automated walkthrough evidence:** a Playwright workflow exercised a route or journey and completed successfully.
- **Responsive assertion evidence:** the test set a viewport and asserted document/element bounds or visibility.
- **Keyboard/accessibility assertion evidence:** the test exercised keyboard actions or checked accessible names, labels, landmarks, targets, or reduced motion.
- **Screenshot artifact evidence:** the workflow uploaded screenshots. Artifact existence does not mean the screenshots were manually inspected in this audit.
- **Not assessed:** no sufficient browser evidence was identified in the reviewed tests. This is not automatically a defect.

No production site was accessed. The tests use local disposable fixtures and restrict browser requests to the test site.

## 2. Exact-checkpoint CI evidence

The branch head at the start of this audit was `1e826379a80c81b9236344ef78091014e6eb6481`. The following workflows were queried for that exact commit and all listed jobs concluded successfully:

| Workflow | Run | Job result | Browser coverage indicated by jobs/artifacts |
|---|---:|---|---|
| MVP dashboard usability | `47469192951` | 6/6 success | Branch management, role policy, quotes, public tracking, dashboard and single-ticket journey; dashboard/public/quote/branch screenshots |
| PHP shop workflow | `47469192967` | 1/1 success | Payment/pickup workflow; staff workspace, bill correction and COD dialogue screenshots |
| Staff activity isolation | `47469193084` | 4/4 success | Repair QA, unread counts, password-reset throttle and staff governance; audit-history, intake, staff-governance and part-request screenshots |
| Demand analytics browser acceptance | `47469193014` | 1/1 success | Demand report desktop/mobile browser checks and screenshot artifact |
| Required Integrity CI | `47469193011` | success | Required integrity gate on the same source checkpoint |

The Required Integrity CI run `47469189825` also completed successfully on the same commit. The duplicate successful integrity run is not treated as additional GUI coverage.

Artifacts were confirmed present and unexpired in the workflow responses. The available repository connector exposed artifact metadata, not image contents; consequently, screenshots have **not** been manually reviewed pixel-by-pixel in this pass. Do not treat artifact presence as a visual sign-off.

## 3. Walkthrough and responsive evidence map

| Screen / journey | Browser evidence inspected | Responsive / interaction evidence | Assessment boundary |
|---|---|---|---|
| Public landing and navigation | `home-browser.mjs` | 390px, no-JS path, menu expanded state, Escape close, reduced-motion context | Automated narrow-screen/no-JS and menu behavior covered; human visual review outstanding |
| Public tracking and customer flow | `public-browser.mjs`, `tracking-qr-browser.mjs`, `customer-interactions-browser.mjs`, `intake-issued-public-browser.mjs` | Public actions, token/session behavior, 320px tracking widths, 390px customer conversation, screenshots | Main public journey covered; exhaustive network failure and assistive-technology review outstanding |
| Staff workspace / dashboard | `mvp-overview-browser.mjs`, `workspace-browser.mjs`, `consoles-browser.mjs` | Mobile width 390px, responsive overflow checks, navigation drawer, quick actions, no-JS navigation, keyboard tooltip/Escape behavior | Core workspace behavior covered; not every role/page/viewport combination independently exercised |
| Staff account governance | `staff-browser.mjs`, `branch-management-browser.mjs` | 1440px and 390px, no-JS staff form path, mobile overflow, review/cancel dialogs, branch map screenshots | Create/update/deactivate and branch governance journeys covered; detailed focus trapping/restoration not established |
| Intake creation and issuance | `admin-browser.mjs`, `intake-search-browser.mjs`, `ticket-issuance-browser.mjs`, `intake-cross-role-browser.mjs`, `intake-receipt-browser.mjs` | 390px, 1440px, 320px public tracking; JavaScript and no-JS intake; issue/review screens and private evidence states | Meaningful intake workflow coverage; evidence/file error rendering partly covered; all upload/network failure permutations not covered |
| Repair ticket, QA and custody | `device-handovers-browser.mjs`, `intake-cross-role-browser.mjs`, single-ticket journey | Ticket status, QA and handover workflow, 390px/1440px evidence in selected journeys | Workflow covered in selected roles; not every device state/action has its own screen walkthrough |
| Quotes | `quotes-browser.mjs`, MVP quote workflow | Quote creation/decision and screenshot artifacts | Main quote journey automated; full visual inspection and all stale/error states remain open |
| Cashier / payment / bill correction | `payment-browser.mjs` | Viewports include 320px; role-specific workspace/dock; keyboard Escape; focus moved to search; payment, void/reissue, exception and dialogue screenshots | Strong transactional walkthrough; screenshots not manually inspected; complete 320–1440 visual matrix not established for every cashier state |
| Delivery / COD / remittance | `cod-delivery-browser.mjs` | Manager desktop 1440px; courier and cashier mobile 360px; assignment, manifest, GPS, COD attempt and remittance fields; horizontal overflow checks | Strong manager/courier/cashier workflow coverage; offline GPS/map failure and all remittance review states remain open |
| Reports and analytics | `reports-browser.mjs`, `demand-report-browser.mjs` | Reporting filters, branch/date/page URL preservation, pagination, empty period, 1440px/390px responsive checks, keyboard Escape | Selected reports covered; report-family parity and all error/loading states not established |
| Activity and audit history | `activity-browser.mjs`, `admin-audit-history-browser.mjs` | Activity filters; audit search, branch, inventory, billing and request filters; 390px mobile screenshot | Filter and mobile paths covered; dense-table readability and keyboard traversal require human review |
| Storage locations, inventory, stocktake, parts transfer/loss/recovery | Domain tests and selected transfer/inventory browser paths | Selected filtering, empty state and custody/transfer workflows | Service-level evidence is stronger than screen-level evidence; dedicated visual walkthroughs for every screen/state remain open |
| Learning, acquisition costs, mail outbox, password recovery, activation, forgot/reset | Route/security tests and selected account journeys | Some direct-route and password-reset browser coverage | Full user-facing visual walkthrough not established for every route |
| API-only endpoints | Phase 2 route/action matrix and browser request assertions | HTTP authorization/CSRF checks, not GUI pages | Not a screen; assess the consuming map/tracking interface instead |

## 4. Responsive and accessibility checks found in test source

### Positive automated evidence

- `mvp-accessibility-browser.mjs` checks the keyboard-first skip link, input naming/help references, 44px target sizing, reduced-motion behavior, no-JavaScript behavior and viewport widths from 320px through 1440px.
- `mvp-overview-browser.mjs` checks overflow, navigation visibility, mobile tab behavior and a no-JavaScript navigation path.
- `workspace-browser.mjs` exercises keyboard focus for help content, Escape dismissal, status-board accessible naming and responsive widths.
- `reports-browser.mjs` checks labelled report controls, named report regions, keyboard behavior, filter URL preservation, pagination and an empty-period state.
- `payment-browser.mjs` checks narrow viewport overflow, keyboard Escape behavior and focus transfer into page search.
- `cod-delivery-browser.mjs` checks 360px delivery/remittance layouts and visibility of mobile table labels.
- `ticket-issuance-browser.mjs` and `intake-search-browser.mjs` include no-JavaScript and mobile/desktop intake walkthroughs.

### Limits

These are automated assertions against selected pages and states. They do not prove:
- Formal WCAG 2.2 AA conformance.
- Human screen-reader usability or meaningful announcement order.
- Complete keyboard operation of every table, menu, popover and dialogue.
- Focus containment and restoration for every dialog/drawer.
- Contrast compliance across every state/theme.
- Every screen behaving correctly at every width between 320px and 1440px.
- A full visual inspection of screenshots or browser rendering on real mobile devices.

## 5. Findings and follow-up priorities

The findings below are evidence gaps or review priorities unless explicitly stated as a reproducible defect. No confirmed new authorization defect or reproducible visual regression was established by this source/test review.

| Priority | Area | Finding / risk | Required evidence before closure |
|---|---|---|---|
| P1 | Visual review | Screenshot artifacts exist for several major workflows, but their image contents were not available for manual inspection through the current repository connector. | Human review of the uploaded screenshot sets at desktop and mobile sizes; record specific screen, viewport and outcome |
| P1 | Dialogs and drawers | Tests exercise selected Escape-close and dialogue flows, but do not consistently prove focus is trapped, initial focus is appropriate, and focus returns to the invoking control. | Keyboard walkthrough for workspace drawer, quote review, bill correction, branch/staff review, intake issuance and delivery confirmation |
| P1 | Network/error states | The Phase 2 audit already records incomplete offline/timeout/malformed response coverage for drawer, map, tracking, intake and report fetch consumers. Phase 3 test review confirms this remains a gap. | Controlled offline, delayed, malformed, 401, 403, 404, 429 and 500 responses with visible recovery and no false-success checks |
| P1 | Mobile data-heavy screens | Delivery and selected report/audit screens have narrow-width checks, but inventory, stocktaking, parts transfers, acquisition-costs and mail-outbox screen walkthroughs are not equally evidenced. | Capture 320/360/390/768/1024/1440 widths for the remaining data-heavy screens; verify table labels, controls and no hidden critical data |
| P1 | Tables and pagination | Reports and audit-history include selected filter/pagination evidence; parity across all large tables is not established. | Exercise sort/filter/search, empty result, long values, pagination boundary and server error for each data-heavy screen |
| P2 | No-JavaScript fallback | Positive no-JS evidence exists for navigation, intake, staff and selected public flows; not every interactive page is covered. | Verify ordinary form/link fallback for each workflow whose enhancement depends on JavaScript |
| P2 | Empty/loading/error states | Some empty states are explicitly asserted (activity/transfer/report examples), but coverage is uneven. | Per-screen state inventory for initial loading, no data, validation error, stale state, server error and success |
| P2 | Keyboard/semantics | Selected landmarks, accessible names, input descriptions, skip link and target sizes are tested. | Complete keyboard-only walkthrough of all primary navigation and critical workflows; human screen-reader spot check |
| P2 | Visual consistency | No design-system changes are authorized in this phase; inconsistent spacing, hierarchy or components must be recorded, not repaired. | Human visual comparison across dashboard, intake, ticket, cash, inventory and reports |

No CSS/JS/HTML change is proposed in this report. A recommendation is not implementation authorization.

## 6. Phase 3 completion decision

**Phase 3 is in progress, not closed.** Automated browser workflow results are green at the recorded source checkpoint and the test suite contains substantial responsive and keyboard/no-JS assertions. The evidence does not yet support a complete per-screen visual review, exhaustive JavaScript failure-state assessment, or human accessibility sign-off.

### Remaining Phase 3 closure work

1. Obtain and manually inspect the screenshot artifacts for the major journeys, recording actual visual defects with viewport and reproduction steps.
2. Walk through every remaining Phase 1 page candidate not covered by a meaningful browser journey, prioritizing cash, inventory, stocktaking, parts transfers, acquisition costs, mail outbox, learning and authentication screens.
3. Complete keyboard focus containment/restoration checks for all consequential dialogs and drawers.
4. Add controlled browser network-failure tests for the remaining fetch consumers and assert recovery/error messaging.
5. Complete responsive checks for the remaining data-heavy screens at 320, 360, 390, 768, 1024 and 1440 CSS pixels.
6. Consolidate findings into a prioritized screen-by-screen redesign backlog without modifying interface code.

## 7. Explicit non-actions and approval gate

- No GUI redesign or interface implementation.
- No Bootstrap/HTMX/Alpine or other dependency addition.
- No frontend framework migration.
- No new business workflow or EDP scope expansion.
- No merge or deployment.
- No new branch.

Phase 3 produces assessment evidence and a prioritized redesign proposal only. Any implementation remains prohibited until the Phase 7 owner approval gate is explicitly reached and approved.


## 8. Follow-up execution — manual screenshots, expanded walkthroughs and failure-state diagnostics

**Execution checkpoint:** `600cdfdf469cd3466a109e667d49430d91febce4`  
**MVP browser workflow:** [run 47472974362](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47472974362) — success, all six jobs  
**Required Integrity CI:** [run 47472974403](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47472974403) — success, all five jobs  
**Screenshot artifact:** `mvp-public-browser-screens`, artifact ID `15912467584`; includes the 22 new data-heavy screen screenshots (11 routes × 390px and 1440px), in addition to the public/workspace evidence.

### 8.1 Manual screenshot inspection

Downloaded and inspected the actual GitHub Actions screenshot ZIPs, including desktop and mobile evidence from public tracking, intake, workspace roles, cashier/payment, COD/delivery, audit history, branch management, quotes, and demand reports. The expanded screen-audit artifact was also inspected at 390px and 1440px for inventory, stocktaking, parts transfers, acquisition costs, storage locations, part requests, learning, reports, activity, cash and deliveries.

Visual observations:
- The inventory and parts-transfer pages use stacked mobile cards and retain the key stock/quantity information without document-level horizontal overflow in the measured widths.
- Cashier bill records retain labelled fields and an actionable link in the 360px screenshot; the last record action is positioned above the fixed dock in the existing browser assertion.
- Public tracking and estimate pages use long vertical layouts; the approved-estimate screenshot is especially long. This is a usability/scroll-length review item, not a proven functional defect.
- Audit history and reports render as long mobile sections with fixed bottom navigation. A human scroll walkthrough is still needed to ensure the dock never obscures the control or content currently being used.
- Parts-request page has a distinct legacy warm/serif visual treatment compared with the blue workspace shell and modern operational pages. Its table headings are very pale against the yellow table surface. A screenshot-pixel sample of the header text/background is approximately 1.12:1 contrast; this is a screening estimate, not a formal WCAG contrast measurement, but it is plainly below a suitable text contrast target and is a high-priority accessibility finding.
- The broader repository still mixes warm legacy screens, blue/white workspace screens and dark reporting screens. Record as a visual-system consistency issue for Phase 6; do not normalize styles during this audit.

### 8.2 Expanded browser walkthrough and no-JavaScript checks

Added:
- `tests/phase3-screen-audit-browser.mjs`
- `tests/phase3-interaction-audit-browser.mjs`

The public browser workflow runs both scripts after the existing workspace/public journey tests. The screen audit opened 11 additional data-heavy routes using a synthetic Branch Manager account and measured widths 320, 360, 390, 768, 1024 and 1440 CSS pixels. It also reopened all 11 routes with JavaScript disabled and recorded HTTP status, main-content presence, form count and control count.

All 11 routes returned HTTP 200 in the JavaScript-enabled pass and HTTP 200 with visible main content in the no-JavaScript pass:
- Branch inventory
- Monthly branch stocktaking
- Physical parts transfers
- Verified supplier acquisition costs
- Storage locations
- Repair part requests
- Learning center
- Branch operations reports
- Staff activity
- Cash and handover
- Customer deliveries

Responsive measurements:
| Screen | 320 | 360 | 390 | 768 | 1024 | 1440 |
|---|---|---|---|---|---|---|
| Inventory | Fits | Fits | Fits | Fits | Fits | Fits |
| Stocktaking | **338px document width** | Fits | Fits | Fits | Fits | Fits |
| Parts transfers | Fits | Fits | Fits | Fits | Fits | Fits |
| Acquisition costs | **331px document width** | Fits | Fits | Fits | Fits | Fits |
| Storage locations | Document fits; table row extends to 443px | Document fits; table row extends to 443px | Document fits; table row extends to 443px | Fits | Fits | Fits |
| Part requests | Document fits; table is 452px wide | Document fits; table is 452px wide | Document fits; table is 452px wide | Fits | Fits | Fits |
| Learning | Fits | Fits | Fits | Fits | Fits | Fits |
| Reports | Fits | Fits | Fits | Fits | Fits | Fits |
| Activity | Fits | Fits | Fits | Fits | Fits | Fits |
| Cash | Fits | Fits | Fits | Fits | Fits | Fits |
| Deliveries | Fits | Fits | Fits | Fits | Fits | Fits |

Interpretation:
- Stocktaking and acquisition-costs have a measured top-navigation overflow at 320px (18px and 11px respectively), with the menu control extending beyond the viewport.
- Storage locations and part requests do not increase document scroll width, but their table/row geometry extends beyond the viewport. The storage-location screenshot presents stacked location cards; confirm whether the measured table is visually hidden or can become exposed in another state. The part-request fixture is empty, so populate requests before deciding whether the rightmost action/data columns are clipped in a real populated list.
- The delivery map has tile canvases outside its internal map viewport by design; the map container clips them and document width remains within the viewport. This is not counted as page-level overflow.
- No-JavaScript route checks confirm the pages render their server-side main content and controls; they do not prove every optional interaction is fully operable without JavaScript.

### 8.3 Drawer focus verification

The diagnostic exercised the workspace device drawer using the actual staff workspace fixture:
- `initialFocusInside: false`
- `focusEscaped: true` after repeated Tab navigation
- `escapeRestoredFocus: true`

This confirms a focus-management defect: opening the drawer does not move focus into the dialog, and keyboard focus can leave the `aria-modal=true` drawer. Closing with Escape correctly returns focus to the invoking link. Source review found the same implementation gap: no initial focus assignment and no Tab/Shift+Tab focus loop. The drawer does implement Escape/backdrop/button close and attempts to restore focus to the last trigger.

The reviewed operational templates use in-flow review panels rather than native `<dialog>` elements; the workspace drawer is the audited `role="dialog"` component. A full inventory-level search and manual screen-reader review remain part of the accessibility phase.

### 8.4 Controlled network-failure results

The browser diagnostic controlled the actual drawer fetch and delivery-map tile/cache requests.

| Consumer | Scenario | Observed behavior | Result |
|---|---|---|---|
| Workspace drawer | Offline abort | Falls back to full-page device route | Recovery path works |
| Workspace drawer | Delayed request then timeout/abort | Falls back to full-page device route | Recovery path works |
| Workspace drawer | Malformed 200 body without a main element | Falls back to full-page device route | Recovery path works |
| Workspace drawer | HTTP 401, 403, 404, 429, 500 | Injected error-page content is treated as normal drawer content | **Defect: response status is not checked before rendering** |
| Delivery map cache | Offline abort | Shows “Could not download new tiles right now.”; offline grid remains visible | Recovery path works |
| Delivery map cache | Delayed request then timeout/abort | Shows the same failure message; offline grid remains visible | Recovery path works |
| Delivery map cache | Malformed 200 JSON | Shows the failure message; offline grid remains visible | Recovery path works |
| Delivery map cache | HTTP 401, 403, 404, 429, 500 with JSON error bodies | Shows “Offline cache ready: 0 tiles (0 new).” | **Defect: non-success HTTP responses are falsely reported as successful cache operations** |

These are reproducible behavior findings from run 47472974362. The test scripts deliberately report observations rather than changing UI behavior or forcing the existing workflow to fail.

### 8.5 Prioritized Phase 3 findings

| Priority | Finding | Evidence | Required follow-up |
|---|---|---|---|
| P1 | Workspace drawer lacks initial focus and focus containment | `drawer-focus`: false / true; Escape restoration true | Add focus-management acceptance criteria to Phase 6 backlog; implementation remains gated |
| P1 | Drawer renders HTTP error response bodies as ordinary drawer content | Controlled 401/403/404/429/500 cases | Require explicit non-2xx handling and safe recovery state in future approved implementation |
| P1 | Delivery map cache reports success for HTTP error JSON | Controlled 401/403/404/429/500 cases | Require `response.ok` and server-success validation before success notification |
| P1 | Parts-request table heading contrast is extremely low | Desktop and mobile screenshots; approximate screenshot sample 1.12:1 | Confirm exact CSS colors and record a formal contrast result in Phase 4 |
| P2 | Stocktaking and acquisition-costs top menu overflow at 320px | 338px and 331px measured document widths | Reassess header layout at 320px |
| P2 | Storage-location and part-request tables have wider-than-viewport geometry | 403px and 452px table/row widths | Repeat with populated data and confirm clipping/scroll access |
| P2 | Mobile audit history, inventory and public estimate pages are long | Full-page screenshots | Evaluate task segmentation, content density and scroll/fixed-dock interaction |
| P2 | Inconsistent visual language across legacy/public, workspace and reports | Screenshot comparison | Consolidate design tokens and component plan in Phase 6; no Phase 3 styling changes |

### 8.6 Phase 3 completion status

The five requested activities are now executed:
1. Screenshot artifacts manually downloaded and inspected at desktop and mobile sizes.
2. Additional browser walkthroughs completed for 11 previously under-covered data-heavy routes, including server-rendered/no-JavaScript checks.
3. Workspace drawer focus entry, containment and restoration tested.
4. Offline, timeout, malformed-response and HTTP error scenarios exercised for the drawer and delivery-map cache; offline tile-grid fallback verified.
5. Responsive measurements completed for the 11 additional routes at six widths, with concrete overflow/table-geometry findings recorded.

**Phase 3 audit evidence collection is substantially complete, but the formal Phase 3 exit gate remains open** until:
- remaining Phase 1 routes without an actual rendered walkthrough (including admin-only/utility and private-evidence views) are opened or explicitly marked not applicable/blocked;
- populated storage-location and parts-request lists are rechecked for clipping at 320–390px;
- manual keyboard/screen-reader and exact contrast assessment are performed in Phase 4;
- findings are consolidated and scored in Phase 5.

No UI code, styles, scripts, dependencies or business behavior were changed. No redesign implementation, merge, deployment or new branch was started. Phase 7 owner approval remains mandatory before any GUI implementation.


## 9. Latest expanded interaction diagnostic — exact commit verification

**Source commit:** `2e9bff5b5e1050e3dda04eb12d71ecbe6a3fed10`

The expanded MVP browser workflow `47473466880` completed successfully (6/6 jobs). The public quote/tracking browser job log emitted the following interaction evidence:

- Drawer focus: `initialFocusInside=false`, `focusEscaped=true`, `shiftTabEscaped=true`.
- Focus restoration: Escape close and close-button close both restored focus to the invoking control.
- Drawer offline abort, timeout abort and malformed-200 response each fell back to the full-page device route.
- Drawer HTTP 401, 403, 404, 429 and 500 responses were surfaced as ordinary drawer content rather than being rejected as failed responses.
- Map-cache offline, timeout and malformed-200 paths retained the offline grid and showed a failure message. (The previously recorded HTTP error JSON false-success behavior remains a confirmed finding.)

The same exact commit passed:
- Required Integrity CI `47473466860` (5/5 jobs).
- PHP shop workflow `47473466863` (1/1 job).
- Demand analytics workflow `47473466941` (1/1 job).
- Staff activity workflow `47473466972` (4/4 jobs).

This verifies the new keyboard diagnostics; it does not close the Phase 3 exit gate. The focus trap and initial-focus behavior are confirmed defects, not test failures. The two HTTP error-handling defects remain application findings. Remaining route coverage, populated-table checks, and human assistive-technology/contrast review are still outstanding.


## 10. Route, role and state reconciliation addendum — 2026-12-05

A separate 35-route matrix now maps each Phase 1 route candidate to its intended/tested role, owning browser suite, state evidence and remaining visual gap:

`docs/gui-audit-phase-3-route-role-state-matrix-2026-12-05.md`

The matrix distinguishes complete selected journeys from route-load/authorization-only evidence. It does not treat a 403/404/400 boundary as a rendered-screen walkthrough.

### Valid-resource detail re-runs

On the exact checkpoint `0052b3d40b2243ae8421c3f0a3f3ce7b95821113`:
- Intake issue and ticket receipt ran with real synthetic draft/ticket IDs. Real HTTP uploads, invalid-image cleanup, no-JS review/issue, mobile, receipt, replay rejection and issued-draft protection passed.
- Quote detail ran with a valid synthetic device ID and covered review/edit/save, CSRF/replay, responsive/no-JS, recorded approval and technician start.
- Ticket print audit generated a valid A4 PDF. Print media retained the ticket heading and receipt cards, hid `.no-print` controls, used a white background and did not expose a tracking code that had not been issued.
- Populated part requests were rechecked at 320px and 390px. The 567px table is horizontally scrollable; keyboard focus brings the rightmost action into the wrapper viewport.

### Exact-checkpoint CI

All five workflow groups passed on `0052b3d40b2243ae8421c3f0a3f3ce7b95821113`:
- MVP run `47509217486`: all 6 jobs passed.
- Staff Activity run `47509217549`: all 4 jobs passed.
- PHP Shop run `47509217566`: passed.
- Demand Analytics run `47509217572`: passed.
- Required Integrity CI run `47509217590`: all 5 jobs passed.

### Screenshot and print review

The latest screenshots were downloaded and visually reviewed for the public learning page, public tracking/estimate, customer interactions, role workspaces, quote review, storage locations, part-request creation/decision/list and ticket receipt/issue review.

The public learning no-JS test was added to `tests/home-browser.mjs`; it asserts the manual remains visible with JavaScript disabled and checks 320/390/1440 widths.

Two actual A4 PDFs were downloaded and visually inspected:
- **Report:** three pages, workspace sidebar/topbar and filters still printed, status/table content split, third page mostly blank. Confirmed print usability defect; report CSS has no print rules.
- **Ticket receipt:** two pages, clean white print surface and controls hidden; accessories/signed terms are alone at the top of page two, leaving most of that page blank. Improvement opportunity; no unissued private tracking code was printed.

The complete findings and exact evidence are in the route/state matrix and the Phase 4 reconciliation addendum. No UI/print implementation was made.

## 11. Updated Phase 3 decision

**Phase 3 remains OPEN.** All 35 routes are now reconciled to role-specific evidence, and the valid-ID intake/quote/ticket details plus current screenshot/PDF artifacts have been reviewed. Remaining closure requirements are:
1. Dedicated rendered journeys for acquisition-cost decisions, inventory actions, stocktake count/reconciliation, parts-transfer dispatch/receipt/loss, valid stock-evidence download and valid/expired reset-password token states.
2. Full state matrix for tracking/intake/reports JavaScript network failures beyond the drawer/map consumer tests.
3. Human-operated keyboard-only and assistive-technology sessions, especially NVDA and VoiceOver. Automated keyboard assertions are not a substitute.
4. Formal contrast measurements across all relevant screens and themes.

No GUI redesign, framework/dependency migration, merge or deployment was performed. Phase 7 approval remains mandatory.


## 12. Additional route-state checks — 2026-12-05

- `admin/reset_password.php`: the malformed/expired-token error path was added to `tests/password-reset-throttle-browser.mjs`. It submits the synthetic invalid token and verifies the visible alert (“This reset link is invalid or has expired”) while retaining both password fields. The admin-password-reset-throttle job passed in Staff Activity run `47510474174` on commit `646d55471ed535ed57237377e9c96737d3b5fad4`. Valid-token success remains open.
- `admin/mail_outbox.php`: the Super Admin empty state was rendered and screenshot-captured at 320/390/1440px in Staff Activity run `47509900257`; log recorded `count=0`. The role boundary for non-oversight staff remains covered. A populated outbox path using a synthetic password-reset email has been added to `tests/staff-browser.mjs`; its rerun is pending.
- No email body or one-time reset token is expanded or included in screenshots. Only the synthetic recipient/subject summary is intended to be visible.


## 13. Super Admin outbox populated-state completion — 2026-12-05

The populated mail-outbox walkthrough is now green on the Staff Activity run for commit `646d55471ed535ed57237377e9c96737d3b5fad4` (run `47510474174`). Required Integrity CI on the same commit (run `47510474187`) also passed all five jobs. The outbox evidence:
- Empty outbox rendered first: `count=0`.
- A synthetic reset email was then generated for the seeded administrator; the populated outbox rendered one record with the expected recipient.
- The email-content `summary` received keyboard focus, but the details were not expanded. No one-time token or email body was exposed in screenshots/logs.
- 320/390/1440px widths passed document-overflow checks.
- The mobile bottom dock was measured at the bottom scroll position: content bottom 796px, dock top 832px, `overlap=false`.
- The mobile and desktop screenshots are included in artifact `15928119946`.

The initial outbox test attempt revealed the staff-governance test configuration lacked `mail_from`; the isolated workflow fixture now supplies a synthetic sender. This is test-environment configuration only, not a production mail setting or application feature change.

---

## Section: gui-audit-phase-3-browser-walkthrough-2026-12-05.md

# GUI Audit Phase 3 — Browser Walkthrough and Responsive Evidence

**Branch:** `integrity-review-2026-12-04`  
**Audit date:** 2026-12-05  
**Source checkpoint for current rerun:** `c5c8eeeb2bd95d3108fffb9773cc6d8cf37207c1`  
**Phase status:** In progress — browser diagnostics expanded; latest rerun queued at report creation.  
**Scope:** Disposable synthetic fixtures only. This is a rendered UI assessment, not GUI redesign approval.

## 1. Guardrails

- Continue on the existing `integrity-review-2026-12-04` branch.
- Do not connect to production data or services.
- Do not merge, deploy, introduce dependencies, change business workflows, or redesign screens.
- Preserve server-side authorization, branch/resource scope, CSRF, and workflow invariants.
- Findings are separated from verified defects; unexecuted checks remain open.
- Phase 7 remains the only GUI redesign approval gate.

## 2. Browser evidence harness

The repository's Phase 3 Playwright diagnostics use the existing disposable PHP/MySQL fixtures and local-only browser request routing.

### Screen walkthrough and responsive diagnostics

`tests/phase3-screen-audit-browser.mjs` currently opens these 20 routes under a synthetic Branch Manager session:

- Inventory, stocktaking, parts transfers, acquisition costs, storage locations, part requests, learning, reports, activity, cashier, deliveries.
- Cash exceptions, intake create, intake issue, quote, ticket, device transfers.
- Intake evidence without an ID, stock evidence without an ID, and mail outbox role boundary.

For each route returning HTTP 200, the script records a main heading, overflow offenders, table scroll regions, visible headings/controls, and viewport measurements at **320, 360, 390, 768, 1024 and 1440 CSS px**. It captures full-page screenshots at 390 and 1440 px. It then revisits the same route list with JavaScript disabled and records response status, main landmark, form count and control count.

Non-200 responses are recorded as access/route-boundary evidence and are not misreported as successful rendered-screen walkthroughs.

### Interaction, focus and network diagnostics

`tests/phase3-interaction-audit-browser.mjs` checks:
- Drawer initial focus, Tab/Shift+Tab containment, Escape close, close-button behavior and focus restoration.
- Drawer fallback for offline abort, delayed timeout, malformed HTML and HTTP 401/403/404/429/500 responses.
- Delivery map tile/cache behavior for offline, delayed, malformed JSON and HTTP 401/403/404/429/500 responses.
- Whether map fallback messaging incorrectly reports a successful offline cache.

Existing browser suites add role overview, public tracking, customer interactions, login, responsive navigation, reduced-motion, keyboard and accessibility-oriented checks. Relevant suites include `workspace-browser.mjs`, `mvp-overview-browser.mjs`, `mvp-accessibility-browser.mjs`, `public-browser.mjs`, `customer-interactions-browser.mjs`, `home-browser.mjs`, and workflow-specific quote, payment, delivery, intake, report, branch and inventory tests.

## 3. Evidence observed so far

### Completed on the preceding source checkpoint

MVP dashboard usability run **47481859913** on commit `6d101591347f7623b16669a1d50c86caa404164d`:
- Role policy contract: success.
- Single-ticket lifecycle and backup/restore rehearsal: success.
- Branch-management browser walkthrough: success.
- Quote browser walkthrough: success.
- Dashboard browser walkthrough: success.
- Public browser job: failure in `phase3-interaction-audit-browser.mjs`, before the Phase 3 screen audit script ran.

Within that public job, the logs show these completed checks before the failure:
- Public tracking workflow and privacy boundaries: passed.
- Customer interaction workflows and role/device scope: passed.
- Customer accessibility, keyboard skip, target size, reduced motion, no-JS and 320–1440 px checks: passed.
- Public browser journey and customer interaction browser checks: passed.
- Home page FAQ, no-JS mobile navigation and reduced-motion video: passed.

### Confirmed drawer fallback defect and limited correction

The failed run exposed a real fallback defect in `js/workspace-drawer.js`: the network-error `catch` block referenced a block-scoped `url` variable declared inside the `try`, so an aborted fetch could throw before navigating to the full-page target. Non-success HTTP responses were also parsed as ordinary HTML instead of consistently invoking the full-page fallback.

A narrowly scoped behavior correction was committed:
- Treat non-2xx drawer fetch responses as failures.
- In the catch fallback, navigate using the already available `targetUrl.href`.
- Add `js/workspace-drawer.js` to the MVP browser workflow path filters so future changes to this behavior trigger the browser regression suite.

This is a reliability bug fix to existing navigation behavior, not a visual redesign, framework change, dependency addition, or workflow change.

## 4. Current rerun

The correction and workflow trigger update are on the same branch. The MVP workflow rerun associated with commit `c5c8eeeb2bd95d3108fffb9773cc6d8cf37207c1` was queued as run **47502142389** when this report was written. Its browser and responsive evidence must be polled and appended before treating the corresponding diagnostics as passed.

Required Integrity CI run **47481859889** on the preceding checkpoint completed successfully. It does not replace the Phase 3 browser run.

## 5. Coverage limits and open work

Phase 3 is not complete. The following evidence is still required:

1. Poll run `47502142389`; capture the public interaction-audit and Phase 3 screen-audit results, screenshots artifact, and all job conclusions.
2. Reconcile all 35 Phase 1 navigable page candidates. The current dedicated Phase 3 screen script opens 20 routes in a Branch Manager context; the remaining routes must be mapped to existing role-specific browser tests or explicitly marked blocked/not applicable.
3. Expand role-specific walkthrough coverage for Super Admin, Front Desk, Technician, Courier and Viewer where the route supports those roles. A Branch Manager-only screen sweep does not establish all-role coverage.
4. Inspect the six-viewport measurements for overflow, clipped controls, table usability, sticky/fixed content and readable line lengths. A diagnostic script emitting measurements is not itself proof that every result is acceptable.
5. Review screenshots and logs for each confirmed issue, including report, cashier, inventory, delivery, intake, quote and ticket screens.
6. Verify keyboard operation and focus return on all applicable dialogs/disclosures, not only the workspace drawer.
7. Complete representative empty, populated, validation, permission-denied, pending, success, failure, stale, unavailable-evidence and rate-limited states. Existing tests cover selected cases only.
8. Check print layouts for ticket receipts and reports.
9. Review the Phase 3 browser diagnostics' network scenarios and verify no false-success states. The map cases must finish before this audit can close.
10. Record manual screen-reader and assistive-technology checks as unverified unless actually performed. Automated checks do not establish WCAG 2.2 AA conformance.

## 6. Current decision

**Phase 3 remains open.** The current checkpoint has a reproducible browser-test failure that prompted a narrow reliability correction, and the rerun is pending. No visual redesign or dependency/framework migration has been performed. Phase 7 approval remains mandatory before any GUI redesign implementation.


## 7. Completed browser rerun — 2026-12-05

The corrected Phase 3 browser run completed successfully on the exact report checkpoint `204893ca769e99ce5dd8f52be378dc399747fb15`.

| Workflow | Run ID | Result |
|---|---:|---|
| MVP dashboard usability, including Phase 3 interaction and screen audit | `47502247972` | **Success — all six jobs** |
| Required Integrity CI | `47502244173` | **Success — all five jobs** |
| PHP shop workflow checks | `47502247961` | **Success** |
| Demand analytics browser acceptance | `47502247944` | **Success** |

The MVP public browser job ran both Phase 3 scripts after the existing public tracking, customer interaction, accessibility and homepage browser checks. The screen evidence artifact is available at:
https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47502247972/artifacts/15925650470

### Drawer and map interaction results

- Drawer focus started inside the dialog; neither Tab nor Shift+Tab escaped the dialog.
- Escape and the close button both restored focus to the original trigger.
- All eight drawer scenarios fell back to the full-page device view: offline abort, delayed timeout, malformed 200 response, and HTTP 401/403/404/429/500.
- All eight map-cache scenarios preserved the offline grid and displayed the expected failure message. None reported a false cache success.

This verifies the narrowly corrected drawer fallback against the tested failure cases. It does not establish every possible network failure or every JavaScript consumer.

### Responsive screen sweep results

The dedicated sweep opened 20 route candidates under a Branch Manager session:

| Response | Count | Interpretation |
|---|---:|---|
| HTTP 200 and measured at all six widths | 14 | Rendered and measured |
| HTTP 400 | 3 | Intake issue, quote and ticket direct entries lacked required resource IDs; these need their workflow-specific fixtures for a full detail-screen walkthrough |
| HTTP 404 | 2 | Private evidence routes without an evidence ID; expected not-found boundary |
| HTTP 403 | 1 | Mail outbox under a Branch Manager; expected role boundary |

For all 14 HTTP 200 screens, the document-level scroll width stayed within the viewport at 320, 360, 390, 768, 1024 and 1440 px. All 14 returned HTTP 200 with JavaScript disabled and retained the main landmark. The no-JS pass also recorded their form/control counts; it does not prove every interaction is operable without JavaScript.

### Confirmed responsive/usability findings

**F3-RWD-001 — Storage-location mobile cards omit visible field labels.**
- **Classification:** Confirmed usability/accessibility defect; medium priority.
- **Evidence:** `views/staff/locations.php` renders the five table cells without `data-label` attributes. At max-width 600 px, `css/staff.css` hides the table header and uses `td::before { content: attr(data-label) }`. The rendered cells therefore have no visible replacement labels while the header is hidden.
- **Impact:** A mobile user sees card-like values without their column labels, making branch/code/location/type/state harder to distinguish.
- **Recommendation:** In a future approved UI batch, provide explicit per-cell labels or retain a responsive header association; preserve semantic table headers and test with keyboard and assistive technology.
- **Affected paths:** `views/staff/locations.php`, `css/staff.css`.
- **Regression:** Add a browser assertion that each mobile location value has a visible label at 320/390 px and that desktop table semantics remain intact.
- **No implementation made in Phase 3.**

**F3-RWD-002 — Repair-part request table requires horizontal scrolling on narrow screens.**
- **Classification:** Improvement opportunity; medium priority.
- **Evidence:** `views/parts/requests.php` renders a six-column `.staff-table`; at 320/360/390 px the table's measured content width is 452 px while the document itself remains within the viewport. The surrounding `.staff-table-wrap` is horizontally scrollable.
- **Impact:** No page-level horizontal overflow was observed, but users must discover and operate a sideways-scrolling table to inspect all columns.
- **Recommendation:** In a future approved UI batch, evaluate a labelled stacked-row presentation or a clearly discoverable scroll region. Do not hide critical columns or change the workflow.
- **Affected paths:** `views/parts/requests.php`, `css/staff.css`.
- **Regression:** Verify all six fields remain accessible by keyboard and screen reader at 320/390 px, and desktop table order is preserved.
- **No implementation made in Phase 3.**

**Map measurement caution:** Leaflet tile canvases and its zero-size proxy element appeared in the raw off-viewport element list at some viewport widths, while the document scroll width remained equal to the viewport. Those elements are part of Leaflet's tile positioning and are not, by themselves, proof of a visible map overflow defect. The current screen diagnostic does not record the map container's own bounding box or visually verify map usability after each resize; mark that portion **needs targeted manual/screenshot review**, not confirmed defect.

### Screen and role coverage remaining

The 20-route sweep is not the complete 35-route inventory. Existing role-specific browser suites provide separate journey evidence for the landing page, login, staff workspace, quotes, ticket issuance/receipt, customer tracking/interactions, payment/COD, branch governance, storage locations, repair part requests, reports, audit history, activity, device handovers and other workflows. However, those suites are not a substitute for one complete role-by-route visual matrix.

Still open:
1. Add a consolidated 35-route to browser-suite coverage matrix, with exact role and test name per route.
2. Run missing routes (activation, forgot/reset password, audit history, branches, staff management, customer interactions, login/logout, public learn/tracking) through their existing dedicated browser suites and record final evidence at the current checkpoint.
3. Re-run intake issue, quote and ticket detail views using valid synthetic IDs, rather than treating their no-ID HTTP 400 responses as screen coverage.
4. Expand the responsive diagnostic to explicitly record `.staff-table-wrap` scroll width and the delivery map container's bounding box; visually review the captured screenshots.
5. Exercise representative empty, populated, validation, denied, pending, success, stale, unavailable-evidence and rate-limited states across remaining screen families.
6. Complete print-preview review for ticket receipts and reports.
7. Record manual screen-reader/assistive-technology review as not performed unless actually completed.

## 8. Decision after rerun

**Phase 3 remains in progress, with the first dedicated responsive/interaction browser checkpoint green.** Two actionable responsive findings are recorded above. The remaining 35-route/role reconciliation, fixture-backed detail views, visual screenshot review, print review and manual accessibility work remain open. No GUI redesign or dependency/framework migration was performed; Phase 7 approval remains mandatory.


## 9. Enhanced responsive diagnostics rerun — 2026-12-05

The responsive diagnostic was improved to record the actual `.staff-table-wrap` scroll viewport, generated mobile cell labels, and the delivery map container dimensions. This remained test-only work; no interface styling or markup was changed.

The enhanced diagnostic checkpoint `d62aaa0e9ed4b0f48c4b5a44339dbec8f3c8773a` completed successfully:

| Workflow | Run ID | Final result |
|---|---:|---|
| MVP dashboard usability, including enhanced Phase 3 diagnostics | `47502618817` | All 6 jobs successful |
| Required Integrity CI | `47502618828` | All 5 jobs successful |
| PHP shop workflow | `47502623418` | Successful |
| Staff activity isolation | `47502623414` | All 4 jobs successful |
| Demand analytics browser acceptance | `47502623386` | Successful |

The 20-route responsive sweep produced 14 HTTP 200 rendered screens, 3 HTTP 400 resource-dependent direct entries, 2 HTTP 404 private-evidence no-ID boundaries, and 1 HTTP 403 role boundary. Every one of the 14 rendered screens had zero document-level horizontal overflow at all six tested widths. All 14 retained a visible main landmark with JavaScript disabled.

The enhanced measurements confirm:
- **Storage locations:** at 320, 360 and 390 px, each mobile table cell has no `data-label` and its generated `::before` content is an empty string. This confirms F3-RWD-001 rather than merely inferring it from source.
- **Part requests:** the `.staff-table-wrap` is genuinely horizontally scrollable; measured content width is 452 px, with client widths 258, 298 and 328 px at 320, 360 and 390 px respectively. This supports classifying F3-RWD-002 as a discoverability/usability improvement, not page overflow.
- **Deliveries map:** the map container itself measures 258×320, 298×320 and 328×320 px at 320, 360 and 390 px, with proportional widths at tablet/desktop. Its Leaflet internal pane has zero layout width and tile-layer scroll extents larger than the viewport; the document remains within the viewport. This is consistent with Leaflet's absolutely positioned tile layers and is not, by itself, a visible overflow defect. Visual inspection of the map screenshots remains required.

The previous c5/204893 checkpoint results remain useful historical evidence; the d62 checkpoint supersedes them for the enhanced screen diagnostics and has green required, MVP, PHP shop, staff and demand workflows.

**Decision remains unchanged:** Phase 3 is not closed. The enhanced measurements confirm two actionable responsive findings, but the complete 35-route/role matrix, fixture-backed intake/quote/ticket detail views, print-preview review, and manual assistive-technology checks remain open.


## 10. Route reconciliation and resource-backed detail screens

The full Phase 1 inventory of 35 navigable PHP page candidates is now reconciled against the existing role-specific browser suites and route/service checks:

- [Phase 3 35-route role coverage matrix](gui-audit-phase-3-route-role-coverage-2026-12-05.md)

The matrix distinguishes full browser journey evidence, Phase 3 responsive screen-sweep evidence, partial coverage, denial-only boundary checks, and routes with service/source tests but no rendered browser walkthrough. It does not inflate a PHP unit test into a visual screen pass. The activation route has a positive token-driven browser flow in tests/staff-browser.mjs; its expired/replayed-token error states remain partial. The stock-evidence route is a binary download endpoint (not an HTML screen) and has a positive authorized-download plus foreign-branch denial test. The mail outbox has a positive Super Admin screen pass. Additional routes have a screen sweep but still need interaction/dialog journeys.

To eliminate the prior missing-resource-ID gap, `tests/staff-consoles.php` now exports the disposable fixture's actual ticket ID and saved intake draft ID alongside its ticket-device ID. New `tests/phase3-resource-screen-audit-browser.mjs` opens the intake issue form, quote detail and ticket receipt with valid synthetic IDs, checks blank required-field validation and no-JavaScript form rendering, measures responsive widths, creates a ticket print PDF, and verifies missing/unknown resource boundaries. The test is wired into the public browser job and its artifact upload.

New `tests/phase3-keyboard-semantics-browser.mjs` adds keyboard-only tab traversal, quote/report disclosure keyboard operation, and accessible-name checks for visible controls on intake, quote and reports screens. This is automated keyboard simulation and DOM semantics inspection; it is not a manual screen-reader test.

## 11. Screenshot and print review limits

The CI suites generate PNG screenshots and print PDFs for ticket receipts and reports. Automated checks inspect layout measurements, page overflow, key print-media visibility, retained receipt/report sections, and non-empty PDF output. The report browser test also records the report shell/filter/pager computed styles under print media.

The GitHub Actions artifact download is available as a file reference, but this session does not expose the ZIP's binary image/PDF contents for visual rendering. Therefore I have **not** claimed a human visual inspection of the PNG/PDF artifacts. A human reviewer must open the linked artifacts and confirm typography, clipping, image rendering, pagination, page breaks, contrast and print legibility. Automated print checks are not equivalent to visually reviewing the PDF.

## 12. Keyboard and assistive-technology status

- Automated keyboard checks already cover the public skip link, workspace navigation, drawer focus containment/restoration, report disclosures, quote disclosure, and the new resource-screen tab traversal.
- The new keyboard semantics audit additionally checks that visible form controls and links have programmatic names on the audited intake, quote and reports screens.
- **Manual screen-reader/assistive-technology checks have not been performed.** This environment has no interactive NVDA, JAWS, VoiceOver or TalkBack session available. No WCAG 2.2 AA conformance claim is made.

A proper manual review remains required with at least one desktop screen reader/browser combination and one mobile screen-reader/browser combination, checking landmark navigation, headings, labels/help/error announcements, table header associations, dialog/drawer announcements, focus return, status/live-region updates, and zoom/reflow. Record AT name/version, browser/OS, route, steps, observed speech/output and defects.

## 13. Current Phase 3 decision

**Phase 3 remains open.** The 35-route coverage reconciliation is complete as an inventory, and valid-ID resource/keyboard browser diagnostics are implemented. Their latest CI rerun must pass before the new checks can be counted as verified. Positive authorized-role interaction/dialog walkthroughs remain open for acquisition costs, cash exceptions, inventory, parts transfers and stocktaking; activation-token success is covered; expired/replayed-token error rendering remains open. Stock evidence is covered as a private download endpoint, not a rendered page. Human visual review of screenshots/PDFs and manual assistive-technology testing also remain outstanding.

No visual redesign, framework/dependency migration, business workflow change, merge or deployment was performed. Phase 7 approval remains mandatory before GUI redesign implementation.


## 14. Human screenshot and report-print review — 2026-12-05

I downloaded and visually inspected the PNG artifact from MVP browser run `47502618817`, including the 390 px and 1440 px route sweep images, and the report screenshot/print artifact from Demand analytics run `47512909000`.

### Screenshot review

- Storage locations at 390 px confirms the mobile card values appear without visible field labels after the table header is hidden. This visually confirms F3-RWD-001.
- Part requests at 390 px displays a readable empty state and pagination summary. The populated six-column variant is separately covered by `tests/repair-part-requests-browser.mjs`, which asserts the labelled scroll region and keyboard access to the rightmost action.
- Deliveries at 390 and 1440 px shows the map container rendered with its offline grid and readable “No active deliveries” state. No document-level horizontal overflow was measured. The 390 px full-page screenshot shows the fixed mobile dock overlaying the viewport content at the dock's fixed position; treat this as a scroll/focus usability check, not a confirmed data-loss or clipping defect until focus-scroll behavior is manually verified.
- Inventory and reports at 390 px retain their filters, status/summary cards, demand details and list/table content without page-level horizontal overflow. The fixed mobile dock also overlays the current viewport at its fixed position in full-page captures; keyboard focus scrolling and actual device behavior should be confirmed.
- Reports and deliveries at 1440 px have coherent primary hierarchy, controls and content width. The map renders at desktop width.
- The Phase 3 route sweep's no-JavaScript screenshots were not all separately rendered into images; its status/main/form/control assertions are retained as automated evidence.

### Confirmed print finding

**F3-PRT-001 — Reports print output includes application chrome and breaks across three pages inefficiently.**
- **Classification:** Confirmed print usability defect; medium priority.
- **Evidence:** The report browser generated and I inspected `staff-report-print.pdf` from run `47512909000`. It is a three-page A4 PDF for a seven-day report. The fixed left navigation and workspace header are printed; the skip link is visible in the output; the report content is squeezed to the right of the printed sidebar; the status section continues across a page boundary; and page three contains only the remaining daily table rows followed by a large blank area.
- **Additional computed-style evidence:** no print stylesheet was detected; `.rt-side` remained `display:flex; position:fixed`, `.rt-top` remained sticky, and report filters/pagination remained visible in print media.
- **Recommendation:** In a future approved GUI batch, add deliberate print rules to hide workspace navigation, skip link, filter controls and pagination; reset fixed/sticky positioning and print colors; keep headings with their content; and avoid splitting the daily table across pages where possible.
- **No implementation made in Phase 3.**

### Print evidence boundary

The report PDF was visually inspected. Ticket receipt print generation and structural assertions are now included in the new valid-ID Phase 3 resource test, but its updated artifact is still awaiting the current CI rerun. Do not treat ticket print as visually reviewed until that artifact is available and inspected.


## 15. Valid-ID detail, keyboard and ticket-print checkpoint

The resource-backed and keyboard suites passed on code checkpoint `e9755d84f2600f3982458c088f8de71881f2c9f2`:

| Workflow | Run ID | Result |
|---|---:|---|
| MVP dashboard usability | `47513743498` | All 6 jobs successful, including public Phase 3 resource and keyboard audits |
| Required Integrity CI | `47513743512` | All 5 jobs successful |

The public job recorded:
- Intake issue: HTTP 200 using a valid saved draft; empty form correctly fails native validation for required location, identifiers, accessory confirmation, photo, signed form, terms version and confirmations; JavaScript-disabled form remains visible.
- Quote: HTTP 200 using a valid ticket-device ID under Front Desk quote-record capability.
- Ticket: HTTP 200 using a single-device ticket fixture `DEMO-RT-0006`.
- All three resource pages measured at 320, 390, 768, 1024 and 1440 px with no document-level horizontal overflow.
- Missing intake and quote IDs return HTTP 400; unknown ticket ID returns HTTP 404.
- Ticket print PDF generated at 27,869 bytes; receipt sections remain, and `.no-print` controls are hidden in print media.

### Ticket print visual review

I downloaded and visually inspected the ticket receipt PDF from the Phase 3 artifact. The fixture now uses a single-device ticket, avoiding the earlier 16-device workspace test ticket. The corrected ticket PDF is two A4 pages:
- Page 1 contains the ticket reference, customer tracking information and single-device condition/status details.
- Page 2 contains only the accessory-at-intake note and signed terms version, followed by substantial blank space.

**F3-PRT-002 — Ticket receipt print splits a short accessory/terms section onto a mostly blank second page.**
- **Classification:** Confirmed print usability defect; medium priority.
- **Recommendation:** In a future approved GUI batch, keep the accessory/terms section with the device details when it fits; avoid forced page breaks for short accessory lists while retaining a deliberate break for genuinely long multi-device receipts.
- **No implementation made in Phase 3.**

### Keyboard audit results

The automated keyboard-only browser audit passed:
- Intake issue: 14 visible controls, no unnamed visible controls, and a complete Tab traversal through the saved-draft link, storage selector, identifiers, accessories, required evidence/terms fields and review button.
- Quote detail: 1 visible control, no unnamed visible controls; keyboard navigation reached the quote history table.
- Reports: 4 visible controls, no unnamed visible controls; filter, apply, daily figures and cash desk links were keyboard-reachable.
- Quote and report disclosure keyboard interactions passed.
- This is browser-driven keyboard simulation, not a claim of manual human keyboard testing or screen-reader conformance. Manual assistive-technology testing remains open.

Artifact:
https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47513743498/artifacts/15930545739

The current branch subsequently adds a positive Super Admin mail-outbox responsive walkthrough and shares the synthetic Front Desk session state between the resource and keyboard scripts to avoid redundant login throttling. Those latest diagnostic changes are pending their own CI rerun.


## 16. Positive Super Admin mail-outbox walkthrough

The additional authorized-role screen sweep passed on commit `13088e33daa0b83be3f0ff888667de7ed53a440f`:

- MVP dashboard usability run `47513959713`: all 6 jobs successful.
- Required Integrity CI run `47513964138`: all 5 jobs successful.
- The Branch Manager mail-outbox route continues to return the expected HTTP 403 boundary.
- The Super Admin mail-outbox route returns HTTP 200 and was measured at 320, 390, 768 and 1440 px with no document-level horizontal overflow. Screenshots were captured at 390 and 1440 px.

The 35-route matrix now records positive mail-outbox coverage. The remaining clear positive-render gaps are the activation-token page and stock-evidence detail route; the latter requires a valid private evidence ID and an authorized branch-scoped fixture. Other inventory screens have responsive screen-sweep coverage but still need interaction/dialog walkthroughs.


## 17. Latest Phase 3 browser and workflow checkpoint

The positive Super Admin mail-outbox screen sweep and the session-reuse diagnostics passed on code checkpoint `13088e33daa0b83be3f0ff888667de7ed53a440f`:

| Workflow | Run ID | Result |
|---|---:|---|
| MVP dashboard usability | `47513959713` | All 6 jobs successful |
| Required Integrity CI | `47513964138` | All 5 jobs successful |
| PHP shop workflow | `47513964156` | Successful |
| Staff activity isolation | `47513964175` | All 4 jobs successful |
| Demand analytics browser acceptance | `47513964168` | Successful |

The Super Admin mail outbox rendered HTTP 200 at 320, 390, 768 and 1440 px with no document overflow. I visually reviewed its 390 px screenshot: the outbox heading, message summary, recipient, UTC timestamp and expandable content control are legible. The Branch Manager denial remains HTTP 403.

The 35-route matrix now has positive authorized-role coverage for mail outbox. The only routes without a positive rendered detail walkthrough are activation-token setup and stock-evidence detail (which still needs a valid private evidence fixture). The matrix separately identifies screens with responsive sweep coverage but incomplete primary mutation/dialog walkthroughs.

The latest test-code checkpoint has green required, MVP, PHP shop, staff and demand workflows. Documentation-only follow-up commits do not change application or test code. Manual assistive-technology testing remains the outstanding human verification item.


## 18. Stock evidence download route — positive and cross-branch checks

The Phase 3 browser screen job now seeds a private stock-evidence file in the disposable database and exercises `admin/stock_evidence.php` using an authorized Branch Manager session. On the successful browser checkpoint `47515196179`:
- Authorized download returned HTTP 200.
- Response content type was `image/png`.
- Response disposition was `attachment`.
- Download body was 79 bytes and matched the PNG file signature.
- The same known evidence ID requested through the existing Branch Manager session assigned to another branch returned HTTP 404.
- The route without an evidence ID continues to return HTTP 404.

The fixture stores only its evidence ID and temporary authorized test credentials under the runner's temporary directory; it is not uploaded as an artifact. The browser test uses existing authenticated sessions for the foreign-branch denial and does not expose production evidence.

The 35-route matrix now marks stock evidence as a covered private-download route (not an HTML page) and activation as covered by the existing positive token-driven browser flow. Expired/replayed activation-token states remain a state-coverage gap.


## 19. Latest full Phase 3 diagnostic checkpoint — 2026-12-05

The session-sharing refinement and positive private-evidence download test passed on code checkpoint 26e0c2cf604d04e3eb475cae6ebe79eda374dec5:

| Workflow | Run ID | Result |
|---|---:|---|
| MVP dashboard usability | 47515337694 | All 6 jobs successful, including Phase 3 public screen, resource and keyboard diagnostics |
| Required Integrity CI | 47515337710 | All 5 jobs successful |
| PHP shop workflow | 47515341143 | Successful |
| Staff activity isolation | 47515341155 | All 4 jobs successful |
| Demand analytics browser acceptance | 47515341198 | Successful |

The latest public browser job confirms:
- The 20-route Branch Manager sweep and positive Super Admin mail-outbox sweep completed. The stock-evidence download returned HTTP 200 with image/png, attachment disposition and valid PNG bytes; the same known evidence ID from a different-branch manager returned HTTP 404.
- Valid-ID intake issue, quote and ticket detail screens returned HTTP 200 at 320, 390, 768, 1024 and 1440 px. The empty intake form failed required-field validation as expected; its form remained visible without JavaScript. Missing intake/quote IDs returned HTTP 400 and an unknown ticket ID returned HTTP 404.
- Ticket receipt print generation completed; .no-print controls were hidden and the generated PDF was non-empty. The two-page sparse second-page finding remains recorded as F3-PRT-002.
- Keyboard traversal, quote/report disclosure operation and accessible-name checks passed for the tested screens.
- Manual screen-reader/assistive-technology checks were not performed; the automated report explicitly preserves that limitation.

Latest screenshot/print artifact:
https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47515337694/artifacts/15930941020

The latest code checkpoint is green across required integrity, MVP, PHP shop, staff and demand workflows. Documentation follow-up commits do not change the tested code. Phase 3 remains open for expired/replayed activation-token states, remaining interaction/dialog and state walkthroughs, and manual assistive-technology review.


## 20. 2026-12-06 continuation — inventory state journeys and reset-token states

Two further browser walkthroughs were added on the existing branch.

### Inventory and stock workflows

`tests/phase3-inventory-state-browser.mjs` is now part of the PHP shop workflow. It uses the disposable `PICKUP_FIXTURE` and performs:
- Branch Manager inventory populated state and receiving-branch empty state.
- Supplier acquisition-cost proposal, pending review and independent approval by another assigned Branch Manager.
- Forged-CSRF rejection on the acquisition-cost form.
- Stocktaking open, count of all seeded SKUs, deliberate one-unit inventory movement after the count, stale submission rejection, recount against the latest snapshot, and independent sign-off.
- Parts-transfer empty queue, dispatch to a second branch, IN_TRANSIT display, receiving Branch Manager physical receipt and RECEIVED display.
- Invalid-CSRF rejection for parts-transfer mutation.
- 320/390/768/1440px document-overflow checks and screenshots at mobile/desktop widths.
- JavaScript-disabled checks for all four routes, requiring the main heading and server-submitted forms to remain available.

The new browser test is **pending its owning workflow result** at report time. It must not be treated as passed until the PHP shop workflow finishes successfully and the logs contain `PHASE3_INVENTORY_STATE_AUDIT` plus its final PASS line.

### Password reset states

A disposable fixture now creates one valid and one expired reset token for the synthetic administrator. The password-reset browser workflow now checks successful reset, consumed-token replay and expired-token error rendering, in addition to the existing malformed-token and rate-limit checks. The Staff Activity workflow publishes the success/expired screenshots. Its latest rerun is also pending.

### Updated 35-route interpretation

The 35-route role matrix remains the canonical reconciliation. The newly added state tests target the previous partial routes:
- Acquisition costs: populated proposal → independent review/approval, empty branch, invalid CSRF.
- Inventory: populated and empty branch states, verified count mutation, stale stocktake snapshot trigger.
- Stocktaking: empty history, open, full count, stale refusal, recount, pending and independent sign-off.
- Parts transfers: empty queue, dispatch, in-transit, physical receipt and invalid CSRF.
- Password reset: valid success, expired error, consumed-token replay and malformed token.

These workflows close several high-value state gaps if their CI runs pass. They do not cover every action/state in inventory quarantine, stock-loss/recovery valuation, or every possible cash-exception decision.

### Manual QA and evidence boundary

A human keyboard/assistive-technology checklist has been committed:
`docs/gui-audit-phase-3-human-keyboard-at-checklist-2026-12-06.md`.

**Manual keyboard-only and screen-reader checks remain NOT PERFORMED.** This environment provides Playwright keyboard simulation but no interactive NVDA, JAWS, VoiceOver or TalkBack session. The checklist is a handoff, not evidence of completion.

The 2026-12-05 screenshot/PDF artifact was downloaded and visually inspected during the 2026-12-06 continuation. The fresh inventory/reset artifact generated later is not included in that visual review and must be inspected separately before its findings are marked reviewed.

## 21. Phase 3 status at 2026-12-06

**Phase 3 remains OPEN.** Route reconciliation is documented; valid-ID intake/quote/ticket and stock-evidence paths have earlier green evidence; the new inventory-state and reset-token walkthroughs are awaiting their owning CI runs. Manual keyboard/assistive-technology review remains a hard human QA blocker. The 35-route matrix still identifies residual partial interaction/dialog journeys, especially inventory quarantine, cash-exception rejection/stale states, and parts-transfer loss/recovery states.

No visual redesign, dependency/framework migration, business workflow change, merge or deployment was performed. Phase 7 approval remains mandatory.


## 22. Financial exception rejection and stale form — 2026-12-06

The PHP shop browser suite now includes a second synthetic void request against the replacement bill. The first exception request still exercises the successful maker/checker approval path. The additional path exercises:
- Pending queue and detail view.
- A forged/expired decision form key, which must return HTTP 409 with the user-facing expired/already-used message while preserving the real form key.
- Independent rejection with a required reason.
- Rejected status and empty pending queue.
- Original replacement bill remains ISSUED and unchanged.

This supplements the acquisition-cost and stocktake state tests. The new payment-browser change is not considered verified until its owning workflow completes successfully.

## 23. Independent screenshot and print review — 2026-12-06

The archived Phase 3 screenshot/PDF artifact was downloaded and inspected, including 390px resource screens and the generated A4 ticket receipt PDF. This is a visual audit only; no UI source was changed.

### Confirmed findings

1. **Mobile fixed dock intersects the captured viewport.** The 390px intake-issue and quote-detail full-page screenshots show the fixed bottom navigation dock over content at the captured scroll position. This may be normal fixed-navigation behavior, but the screenshots alone cannot establish whether the content is actually inaccessible. Add a real scroll/overlap check at 320px and 390px to prove that users can reach and operate every control behind or below the dock.
2. **Quote detail has a generic device summary for Front Desk.** The valid synthetic quote detail screenshot displays the device line as Device · with no device description. Source review shows this role's quote lookup intentionally omits device internals (brand/model/serial) to avoid exposing technician-only data; the empty label is therefore a presentation gap, not evidence of a failed device relationship. A safe generic label or item-code-only summary can be considered at the approval-gated redesign stage.
3. **Ticket receipt shows deliberate evidence-unavailable state.** The valid synthetic receipt renders the ticket and device details, but both private evidence records are unavailable and correctly display explicit warnings. This is a valid failure-state walkthrough, not a successful evidence-file preview.
4. **Print output wastes a page.** The ticket receipt PDF is two A4 pages. Page 1 contains the main intake details; page 2 contains only the accessories section near the top with most of the page blank. The print output does not include the fixed staff navigation, but the page break is poor. A print-specific layout adjustment and regression are needed.
5. **Mobile content density is uneven.** Acquisition-cost, inventory, stocktaking, storage-location and delivery screens are long vertical card stacks. They remain readable at the inspected width but require more scrolling than necessary. This is a redesign candidate, not a Phase 3 implementation task.

### Visual evidence boundaries

- The 390px resource screenshots inspected here are intake-issue-390.png, quote-detail-390.png, and ticket-receipt-390.png; corresponding 1440px images are present in the same artifact.
- ticket-receipt-print.pdf was rendered and inspected page-by-page; it contains two pages with the page-2 whitespace issue above.
- The earlier 20-route screen sweep contains desktop/mobile captures for acquisition costs, activity, cash, cash exceptions, deliveries, device transfers, intake create, inventory, learning, part requests, parts transfers, reports, stocktaking and storage locations.
- These screenshots do not establish complete coverage of every role, every state, or every route in all viewport/browser combinations.

### Follow-up verification

- Add a browser assertion for fixed-dock/content overlap at 320px and 390px, not only document scrollWidth.
- Inspect the quote-detail device association and assert a non-empty device label for the synthetic valid-ID fixture.
- Add a print-PDF page-count/content-distribution assertion so a one-item accessories section cannot silently spill onto a nearly blank second page.
- Re-run the owning PHP shop workflow after the stocktaking cycle heading locator correction. The required integrity gate is green on commit bcb8a7a418121ab4db2a83b521159580f59b9496; the PHP shop workflow on that commit failed at the stocktaking cycle heading assertion. A correction is queued on commit 1fd51fddc10470f1c4f2c50a9e6cf23150f32be1 and its owning run is pending.
- Manual keyboard-only and assistive-technology checks remain not performed. The Playwright keyboard suite is a useful automated check but is not a substitute for NVDA/JAWS/VoiceOver/TalkBack and human testing.

**Phase 3 remains OPEN.** No GUI redesign or print CSS correction is authorized before the Phase 7 approval gate.
## 24. Latest browser-test corrections — 2026-12-06

Two browser-test locator assumptions were corrected without changing application behavior:

- Stocktaking cycle visibility now targets the rendered cycle h2 instead of relying on a broad role/name match.
- Parts-transfer ledger checks now filter to the synthetic SKU, and match IN_TRANSIT/RECEIVED within the rendered status summary paragraph rather than expecting a standalone exact text node.
- The dispatch test now asserts the success notice and absence of an error before checking the ledger, and emits a diagnostic snapshot of the status/error/ledger if dispatch does not commit.

Owning PHP shop workflow reruns were triggered for these corrections. The run on commit 1fd51fddc10470f1c4f2c50a9e6cf23150f32be1 still failed at the parts-transfer status text assertion; the diagnostic and locator fixes are included in later commits 2cd75057a0480ade0b21a94b284643b1bd470b4b and 38cee8d3713e5aff9f4c88d4ee052b25e8c3c3ef. Their owning workflow runs are pending at the time of this report update. Do not count the expanded inventory/parts-transfer browser journey as passed until the final owning run is green.

Required integrity CI on commit f1eeed97775e9658c479988dd56498aecdb0f4d2 passed. A newer required integrity run is still running against the subsequent report update; its result must be checked separately.

## 23. Green browser-state checkpoint — 2026-12-06

The owning PHP shop workflow **47604278737** completed successfully on commit `38cee8d3713e5aff9f4c88d4ee052b25e8c3c3ef`. Its logs include the final Phase 3 state summary and PASS line:

- Acquisition cost: pending proposal, independent approval, empty register, forged CSRF rejected with HTTP 403.
- Inventory: populated and empty branch states; verified count mutation used to create a stale stocktake snapshot.
- Stocktaking: two complete SKU counts, stale submission rejected, recount accepted, independent sign-off completed.
- Parts transfers: empty queue, dispatch to IN_TRANSIT, receiving Branch Manager physical receipt to RECEIVED, invalid CSRF rejected with HTTP 403.
- The same workflow completed the expanded payment browser suite, including cash-exception independent rejection, stale/unknown decision key HTTP 409, empty pending queue and unchanged issued bill.

The generated screenshots are published:
- [Inventory, acquisition-cost, stocktaking and parts-transfer states](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47604278737/artifacts/15968318647)
- [Bill void/reissue and cash-exception states](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47604278737/artifacts/15968338849)

The Staff Activity run **47602730042** also passed all four jobs, including the valid/expired/replayed reset-token browser tests and invalid activation-token visual error state:
- [Password reset success and expired-state captures](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47602730042/artifacts/15967916350)
- [Activation and staff-governance captures](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47602730042/artifacts/15967423442)

The current branch head adds one further no-JavaScript stocktaking check on a fresh empty branch. Its PHP shop rerun **47604392758** was still in progress when this report update was written. Required Integrity CI for the current head, **47604392517**, was pending. The previous completed Required Integrity CI checkpoint **47604129224** passed.

### Remaining distinction

The new browser-state suite is now green for the core acquisition-cost, inventory, stocktaking, transfer and cash-exception journeys on checkpoint 38cee8. The latest no-JavaScript stocktaking add-on remains pending CI. The newly generated screenshots have been uploaded, but this audit environment has not independently opened the binary artifacts for a fresh visual inspection. Human visual review and manual keyboard/assistive-technology checks remain open.


## 24. Final no-JavaScript stocktaking rerun — 2026-12-06

PHP shop workflow **47604392758** completed successfully on commit `aae8845a6e7deeffcb1938edc39ae319d7753b77`. The Phase 3 state summary again passed, and the additional no-JavaScript checks passed for:
- Populated inventory
- Acquisition-cost register
- Parts-transfer dispatch/ledger
- Fresh empty-branch stocktaking open-cycle form

The empty stocktaking form was checked with JavaScript disabled under its assigned synthetic Branch Manager session. The workflow also uploaded the final screenshot set:
- [Inventory, stocktaking, transfer and no-JS screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47604392758/artifacts/15968114127)
- [Cash exception and bill screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47604392758/artifacts/15968234254)
- [COD delivery screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47604392758/artifacts/15968815667)
- [Staff workspace screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47604392758/artifacts/15968209386)

The new images have been generated and published, but a fresh human visual inspection of these exact artifacts has not been performed in this environment. Earlier screenshots and the report/ticket print PDFs remain visually reviewed as documented in the route matrix.

Required Integrity CI run **47604610763** for the documentation checkpoint was still running at the time of this report. Manual keyboard-only and assistive-technology checks remain NOT PERFORMED and require a human tester; the committed NVDA/VoiceOver checklist is the handoff.

---

## Section: gui-audit-phase-3-human-keyboard-at-checklist-2026-12-06.md

# Phase 3 — Human keyboard and assistive-technology verification checklist

**Branch:** `integrity-review-2026-12-04`  
**Status:** NOT PERFORMED — requires a human tester with interactive assistive technology.  
**Purpose:** Capture repeatable evidence; this document is not a WCAG conformance statement.

## Why this remains open

The repository CI environment can launch Chromium and simulate keyboard input, inspect accessible names/roles, and measure rendered geometry. It cannot substitute for a human listening to screen-reader output, operating a real keyboard across the full application, or testing mobile assistive-technology gestures. No NVDA, JAWS, VoiceOver or TalkBack session has been performed by this audit.

Do not mark this checklist complete based only on Playwright assertions, axe-like DOM checks, automated snapshots, or a source review.

## Required test environments

At minimum, record one desktop and one mobile combination:

| Environment | Minimum | Record |
|---|---|---|
| Desktop | NVDA with Firefox or Chrome on Windows | NVDA version, browser version, Windows version |
| Mobile | VoiceOver with Safari on iOS | iOS version, Safari version, device model |
| Optional additional | JAWS with Chrome/Edge; TalkBack with Chrome on Android | Exact versions and device details |

Use a synthetic test database and synthetic customer/staff records only. Do not expose real customer evidence, reset links, email bodies or personal information in recordings or screenshots.

## Manual keyboard-only route set

Disable the mouse/trackpad after loading each page. Test at 320px/390px and desktop width where applicable.

| Screen/workflow | Required manual checks |
|---|---|
| Login and password recovery | Logical Tab/Shift+Tab order; visible focus; password manager operation; required/error message discovery; no focus loss after invalid submission |
| Staff home and navigation | Skip link; landmarks; current-page indication; More/menu open/close; no keyboard trap; fixed mobile dock does not obscure focused content |
| Device drawer | Initial focus inside; Tab and Shift+Tab containment; Escape and close control; focus restored to invoking control; no focus behind dialog while open |
| Intake create/issue | All fields and helper text; upload controls; required confirmation; validation summary and first-invalid focus; review and issue confirmation; error/retry path |
| Quote | Disclosure open/close; line item navigation; validation; approval/rejection state; stale/replay error discovery |
| Cash and cash exceptions | Payment controls; correction/void request; maker/checker separation; pending, approved, rejected and stale decision messages |
| Inventory and stocktaking | Quarantine/count disclosures; count forms; pending independent approval; stale snapshot alert; pagination; status updates |
| Parts transfers | Dispatch form; receiving details; partial receipt and shortage; loss/recovery decisions; focus and status feedback |
| Reports and audit history | Filter/search; pagination; table navigation; expandable details; print controls; no keyboard-only loss of table context |
| Customer tracking/interactions | Token/PIN form; timeline; conversation/reply controls; status/live-region updates; no disclosure of private staff-only data |

For each route:
1. Start with browser chrome unfocused and press Tab.
2. Follow the full sequence forward, then reverse with Shift+Tab.
3. Confirm the focus indicator is visible and never obscured by fixed/sticky UI.
4. Operate every disclosure, dialog, menu, form control, pagination link and consequential action without a pointer.
5. Trigger one invalid form state and one server-side error state; identify where focus lands and how the error is announced.
6. Confirm focus returns to the invoking control after closing a dialog/drawer.
7. Record any keyboard trap, skipped control, unexpected focus jump, obscured target or control that requires a pointer.

## Screen-reader route set

### Desktop NVDA

For each route in the keyboard table:
- Navigate by landmarks and confirm one useful main landmark and meaningful navigation landmarks.
- Navigate by headings; verify heading levels describe the actual page hierarchy and do not skip levels for styling.
- Navigate form controls by label; confirm labels, required state, instructions, current value and error association are announced.
- Submit an invalid form; verify the relevant error is announced and associated with its control, not only shown by color or visual placement.
- Navigate tables by row/column; confirm header associations and that row actions retain context.
- Open/close disclosures and dialogs; confirm expanded/collapsed state, dialog name, focus containment and focus return.
- Trigger success, warning, pending and failure feedback; verify role=status/alert/live-region announcements are useful and not repeated excessively.
- Check links and buttons have meaningful names independent of surrounding visual context.

### Mobile VoiceOver

At minimum test login, public tracking, intake issue, cashier, stocktaking, part requests, reports and the device drawer:
- Navigate by headings, landmarks, links and form controls using VoiceOver gestures.
- Confirm swipe order follows visual and task order.
- Confirm labels, hints, required state, selected state, errors and status changes are announced.
- Confirm dialogs/drawers announce their title and modal context and restore focus on close.
- Confirm fixed bottom navigation does not cover content or trap swipe navigation.
- Verify touch targets are reachable and controls remain usable at text enlargement/zoom.
- Verify horizontal data tables can be explored and their column context is retained.

## Evidence record template

Copy one record per route and environment:

| Field | Value |
|---|---|
| Tester | |
| Date/time and timezone | |
| OS/device | |
| Browser/version | |
| Assistive technology/version | |
| Route and role | |
| Synthetic fixture/state | |
| Keyboard sequence / screen-reader navigation | |
| Expected result | |
| Actual spoken/output behavior | |
| Pass/fail | |
| Defect ID and reproduction steps | |
| Evidence reference (redacted) | |

## Exit criteria

- Every route with an interactive form/dialog has a manual keyboard pass or a recorded defect.
- Desktop and mobile screen-reader passes cover the critical customer/staff journeys.
- All errors, status updates, tables and dialogs are announced with useful context.
- Any failure is entered into the Phase 5 findings list with route, role, exact environment and reproducible steps.
- The owner explicitly accepts any residual accessibility limitations.

**Current disposition:** Not performed. Phase 3 and Phase 4 accessibility evidence remain open until the human records are completed. No WCAG 2.2 AA conformance claim is made.

---

## Section: gui-audit-phase-3-response-contract-follow-up-2026-12-05.md

# Phase 3 follow-up — map-cache and drawer response-contract source review

**Branch:** `integrity-review-2026-12-04`  
**Review date:** 2026-12-05  
**Source ref reviewed:** `integrity-review-2026-12-04`  
**Authorization boundary:** Source audit and test-design documentation only. No application, test, CSS, JavaScript, API, dependency, or workflow behavior was changed.

## 1. Scope

Reviewed the exact source for:

- `js/leaflet-offline-map.js`
- `admin/deliveries.php`
- `api/cache_viewport_tiles.php`
- `js/workspace-drawer.js`
- `tests/phase3-interaction-audit-browser.mjs`

This follow-up narrows the already reported Phase 3 network findings to their response contracts and records the acceptance conditions needed before a future owner-approved fix.

## 2. UX-ERR-02 — map-cache HTTP and application-level failure handling

### Confirmed source path

1. `RepairTrackMap.cacheArea()` calls `fetch()` and immediately returns `res.json()`. It does not inspect `res.ok` or the HTTP status.
2. `admin/deliveries.php` treats every resolved JSON object as success and renders `Offline cache ready: ...`.
3. The API explicitly returns non-2xx responses with JSON `ok: false` for method, authorization/CSRF, rate-limit, coordinate, storage and cache-capacity failures.
4. Therefore a valid JSON error response resolves the client promise and enters the success branch. The existing controlled HTTP 401/403/404/429/500 browser diagnostics reproduce this false-success path.

### Additional contract nuance

The API's normal completion response uses `ok: true` and includes `failed`, `downloaded`, and `total_available`. This represents a completed cache attempt that may have partial tile-download failures, not necessarily a fully populated requested area. The future UI contract should distinguish:
- request-level failure (non-2xx or `ok !== true`);
- completed attempt with zero or more downloaded/cached tiles and `failed > 0`;
- completed attempt with no failed downloads.

Do not convert a partial result into a blanket failure or claim all requested tiles are available. Preserve the API's counts and communicate partial completion accurately.

### Required future acceptance tests

- HTTP 400/403/429/507 and 5xx JSON bodies must not render the success message.
- HTTP 200 with `ok: false`, missing required fields, wrong field types, or malformed JSON must not render success.
- HTTP 200 with `ok: true` and valid counts must render a completed result.
- HTTP 200 with `ok: true` and `failed > 0` must render a partial-result state with accurate counts, not a full-success claim.
- The action button must be re-enabled after every outcome.
- Existing offline grid and map controls must remain usable after failures.
- Server-side role/capability, CSRF, rate limiting, coordinate bounds and tile-cap behavior must remain unchanged.

## 3. UX-ERR-01 — workspace drawer HTTP response handling

### Confirmed source path

`js/workspace-drawer.js` fetches a same-origin route, reads the response body as text, parses it as HTML, and renders the first `main` element without first checking `res.ok`. The Phase 3 controlled 401/403/404/429/500 fixtures include a `main` element, so the injected error response is treated as ordinary drawer content.

Network abort, timeout and malformed response cases fall back to the full-page route in the existing test. Preserve that fallback behavior unless a replacement is explicitly tested.

### Required future acceptance tests

- Non-2xx responses must not be treated as successful drawer content, even when their body contains a plausible `main` and `h1`.
- Authentication/authorization, not-found, throttling and server errors should have safe, user-appropriate recovery behavior; do not expose raw server diagnostics.
- Preserve same-origin URL allowlisting, credential mode, form method/CSRF semantics, and full-page fallback for unavailable or unusable drawer responses.
- POST validation/stale-record responses must remain understandable and must not be misclassified as success.
- Any approved focus remediation must set initial focus inside the dialog, contain both Tab and Shift+Tab, and preserve Escape/close-button restoration.

## 4. Evidence boundary

The source review confirms the client/server contract mismatch; it does not establish production exploitability or prove that every endpoint error is mishandled. The browser fixtures establish the behavior in the disposable test environment only. No production environment was accessed.

## 5. Status

- UX-ERR-01 and UX-ERR-02 remain confirmed P1 findings.
- No implementation is authorized by this addendum.
- Phase 3 remains open for remaining route/state coverage and human assistive-technology review.
- Phase 4 remains open for human screen-reader review, formal contrast measurement, keyboard traversal, populated-table checks, print review and remaining user-facing states.
- Phase 5 scores remain provisional.
- Phase 6 remains a provisional redesign matrix.
- Phase 7 owner approval remains a prerequisite for all GUI implementation.

---

## Section: gui-audit-phase-3-route-role-coverage-2026-12-05.md

# Phase 3 — 35-route role coverage reconciliation

**Branch:** `integrity-review-2026-12-04`  
**Audit date:** 2026-12-05  
**Status:** Reconciled against existing browser suites; resource-screen audit added and awaiting CI.  
**Scope:** This matrix distinguishes browser-rendered walkthroughs from route/security or service tests. A PHP unit test or HTTP status assertion is not counted as a visual walkthrough.

## Role key

- **SA:** Super Admin / legacy `ADMIN`
- **BM:** Branch Manager / legacy `MANAGER`
- **FD:** Front Desk / legacy `INTAKE_AGENT`
- **TECH:** Technician
- **COU:** Courier
- **CASH:** Cashier
- **VIEW:** Viewer
- **PUBLIC:** unauthenticated customer
- **TOKEN:** unauthenticated activation/reset flow with a valid one-time token

## Route matrix

| # | Phase 1 route | Intended role(s) / boundary | Browser walkthrough evidence | Other evidence / status |
|---:|---|---|---|---|
| 1 | `admin/acquisition_costs.php` | BM; SA governance as policy permits | Phase 3 20-route screen sweep (BM): populated screen, screenshots at 390/1440 and six-width measurement | `tests/part-acquisition-costs.php` covers service/data rules. **Rendered screen covered; interaction/role-specific journey partial** |
| 2 | `admin/activate.php` | TOKEN | `tests/staff-browser.mjs` creates a synthetic staff account, activates it, logs in, then resubmits the consumed token through the rendered form and captures the invalid/expired/already-used alert | **Success and replay-error browser states covered** |
| 3 | `admin/activity.php` | Staff activity inbox; CASH specifically exercised | `tests/activity-browser.mjs` at desktop and 360 px | `tests/staff-activity.php`; **CASH browser coverage** |
| 4 | `admin/audit-history.php` | SA; VIEW denied | `tests/admin-audit-history-browser.mjs` | Search/filter/mobile and Viewer denial; **browser covered** |
| 5 | `admin/branches.php` | SA; BM denied/limited | `tests/branch-management-browser.mjs` | Invalid coordinates, create/review/map marker and role boundaries; **browser covered** |
| 6 | `admin/cash-exceptions.php` | BM/CASH according to exception action | Phase 3 20-route screen sweep (BM): empty/pending screen rendered at six widths | `tests/payment-browser.mjs`, `tests/cod-delivery-browser.mjs` cover related decisions; **screen covered, populated decision-state walkthrough partial** |
| 7 | `admin/cash.php` | CASH; BM billing where permitted | `tests/payment-browser.mjs`; `tests/activity-browser.mjs` navigation/inbox | Payment, pickup, responsive cashier flow; **browser covered** |
| 8 | `admin/customer-interactions.php` | BM/FD; other branches denied | `tests/customer-interactions-browser.mjs` | `tests/customer-interactions.php`; **browser covered** |
| 9 | `admin/dashboard.php` | SA dashboard alias / reports compatibility | `tests/reports-browser.mjs`; `tests/admin-browser.mjs` | Alias redirects/preserves report query; **browser covered as alias** |
| 10 | `admin/deliveries.php` | BM and assigned COU; CASH remittance actions | `tests/cod-delivery-browser.mjs`; Phase 3 map-network diagnostic | COD, courier assignment, delivery, remittance and customer tracking; **browser covered** |
| 11 | `admin/device.php` | BM/TECH; VIEW read-limited; COU denied | `tests/consoles-browser.mjs`; `tests/workspace-browser.mjs`; Phase 3 drawer audit | Assignment, private notes, stale replay, no-JS and cross-role boundaries; **browser covered** |
| 12 | `admin/forgot_password.php` | PUBLIC | `tests/admin-browser.mjs` recovery mail handoff | Password reset throttle/security tests; **browser flow covered** |
| 13 | `admin/intake_create.php` | FD; other roles denied | `tests/consoles-browser.mjs`; `tests/intake-search-browser.mjs`; `tests/admin-browser.mjs` | Quick intake, customer search, multiple devices and no-JS; **browser covered** |
| 14 | `admin/intake_evidence.php` | FD/BM with scoped private evidence; anonymous/foreign branch denied | `tests/ticket-issuance-browser.mjs`; `tests/intake-receipt-browser.mjs`; `tests/intake-issued-public-browser.mjs` | Missing/restored private files and branch denial; **browser covered through receipt/evidence link** |
| 15 | `admin/intake_issue.php` | FD; others denied | `tests/ticket-issuance-browser.mjs`; new `tests/phase3-resource-screen-audit-browser.mjs` | Valid draft ID, blank required fields, no-JS and responsive screen; **new Phase 3 rerun pending** |
| 16 | `admin/inventory.php` | BM; branch-scoped | Phase 3 20-route screen sweep (BM): populated inventory and pending-review sections rendered at six widths | Stock pilot, quarantine, valuation, loss/recovery and evidence PHP tests; **screen covered, mutation/dialog journey partial** |
| 17 | `admin/learning.php` | Authenticated staff | `tests/reports-browser.mjs` visits staff learning; `tests/home-browser.mjs` covers public manual | Staff learning is only partially visually asserted; **partial browser coverage** |
| 18 | `admin/locations.php` | BM; branch-scoped | `tests/storage-locations-browser.mjs` | Populated create/review, mobile cell-label defect and CSRF; **browser covered** |
| 19 | `admin/login.php` | All staff roles | `tests/admin-browser.mjs`, `tests/workspace-browser.mjs`, `tests/login-regression.cjs` | Real login, error/recovery, no-JS, idle expiry; **browser covered** |
| 20 | `admin/logout.php` | Authenticated staff; POST + CSRF | `tests/admin-browser.mjs`, `tests/workspace-browser.mjs` | Logout and session destruction; **browser covered** |
| 21 | `admin/mail_outbox.php` | SA/authorized mail operator; BM denied | Phase 3 screen sweep records BM 403; Super Admin positive walkthrough returned HTTP 200 at 320/390/768/1440 px with no page overflow | **Positive-role screen covered** |
| 22 | `admin/part_requests.php` | TECH create; BM decide; VIEW denied | `tests/repair-part-requests-browser.mjs` | Populated six-column list, decision and narrow scroll region; **browser covered** |
| 23 | `admin/parts_transfers.php` | BM/authorized inventory roles | Phase 3 20-route screen sweep (BM): transfer screen rendered at six widths | `tests/parts-transfer.php` and stock transfer service tests; **screen covered, transfer dialogue/decision journey partial** |
| 24 | `admin/quote.php` | TECH prepare; BM/FD communicate or decide as allowed | `tests/quotes-browser.mjs`; new Phase 3 resource-screen audit | Review/save/share/decision/stale replay/no-JS; **browser covered; new valid-ID viewport rerun pending** |
| 25 | `admin/reports.php` | SA/BM/TECH/FD role-specific report | `tests/reports-browser.mjs`; `tests/demand-report-browser.mjs` | Empty/populated, branch denied, pagination, keyboard details and print PDF; **browser covered** |
| 26 | `admin/reset_password.php` | TOKEN | `tests/admin-browser.mjs` reset handoff; `tests/password-reset-throttle-browser.mjs` | Token/expiry/throttle and password reset; **browser flow covered** |
| 27 | `admin/staff.php` | SA; BM scoped staff governance | `tests/staff-browser.mjs` | Role restrictions, branch scope, direct-ID and mobile; **browser covered** |
| 28 | `admin/staff_home.php` | All staff roles with role-specific workspace | `tests/workspace-browser.mjs`, `tests/consoles-browser.mjs`, `tests/payment-browser.mjs`, `tests/mvp-overview-browser.mjs` | SA/BM/FD/TECH/COU/CASH/VIEW overview/navigation; **browser covered** |
| 29 | `admin/stock_evidence.php` | BM/authorized stock evidence download; branch-scoped | Phase 3 valid-ID download check: HTTP 200, `image/png`, attachment header, valid PNG bytes; same known ID from foreign-branch BM returns 404 | `tests/stock-evidence.php` and no-ID 404 boundary; **download route covered; not an HTML screen** |
| 30 | `admin/stocktaking.php` | BM/authorized counter and approver roles | Phase 3 20-route screen sweep (BM): stocktaking screen rendered at six widths | `tests/stocktaking.php` exercises count, submit, decide, cancel, rollback and cross-branch denial; **screen covered, mutation/dialog journey partial** |
| 31 | `admin/ticket.php` | FD/BM with ticket branch scope | `tests/ticket-issuance-browser.mjs`, `tests/intake-receipt-browser.mjs`; new Phase 3 resource-screen audit | Valid ticket ID, receipt/evidence, print media and branch denial; **new Phase 3 rerun pending** |
| 32 | `admin/transfers.php` | BM sender/receiver; courier custody where applicable | `tests/device-handovers-browser.mjs` | Dispatch, receive, missing/found and history; **browser covered** |
| 33 | `index.php` | PUBLIC | `tests/home-browser.mjs` | FAQ, no-JS navigation, reduced motion, mobile/desktop; **browser covered** |
| 34 | `learn.php` | PUBLIC | `tests/home-browser.mjs` | No-JS manual, practice fallback and responsive checks; **browser covered** |
| 35 | `track.php` | PUBLIC with ticket code + PIN | `tests/public-browser.mjs`, `tests/mvp-accessibility-browser.mjs`, `tests/cod-delivery-browser.mjs` | Customer journey, PIN, decisions, status, location, privacy, keyboard skip and responsive; **browser covered** |

## Coverage interpretation

- **Browser covered** means an existing browser suite exercises a meaningful journey or rendered state for that route. It does not mean every role, state, viewport, browser engine or assistive technology is covered.
- **Partial browser coverage** means a related workflow opens the route or navigation but does not comprehensively inspect that page.
- **Role-boundary only** means only an expected denial has been asserted; the authorized-role screen still needs a walkthrough.
- **Rendered screen gap** means current evidence is service/source/HTTP-level and is not a visual browser walkthrough.
- The dedicated Phase 3 20-route sweep is one Branch Manager-oriented sweep. It is not a substitute for the role-specific suites listed above.

## Newly added resource-backed detail walkthrough

`tests/staff-consoles.php` now exports the synthetic `ticket` and `intake_draft` IDs alongside its existing ticket-device ID. The IDs are derived from the disposable fixture database; they are not hard-coded production IDs.

`tests/phase3-resource-screen-audit-browser.mjs` uses these IDs to open:
- Front Desk intake issue form with a valid saved draft.
- Front Desk issued ticket receipt with a valid ticket ID.
- Branch Manager quote detail with a valid ticket-device ID.

The script checks blank-form required-field state, no-JavaScript rendering of the intake form, six/narrow viewport layout, ticket print media and a generated non-empty ticket PDF, plus missing-ID/unknown-ID error boundaries. It is wired into the public browser matrix and screenshot artifact upload. The test result must be verified in CI before these new rows are considered passed.

## Remaining route-level walkthrough gaps

1. Positive authorized-role screen walkthrough for acquisition costs, activation token flow, cash exceptions, inventory, mail outbox, parts transfers, stock evidence and stocktaking.
2. Staff learning center needs a direct dedicated screen test rather than incidental navigation through reports.
3. Revisit all 35 routes with a role/access matrix as a later phase deliverable; avoid treating a single-role route sweep as proof of every role's access.
4. Confirm screenshot and print PDF artifact review. Artifact generation is automated; human visual inspection must be explicitly recorded as such and not inferred from a green test.
5. Manual keyboard/assistive-technology testing remains outstanding. Automated Playwright keyboard assertions do not establish WCAG 2.2 AA conformance.

## Decision

The 35-route reconciliation is complete as a coverage inventory, not as 35 fully passed visual walkthroughs. New valid-resource detail diagnostics are implemented and awaiting the owning CI result. Phase 3 remains open.


## State walkthrough reconciliation

| State class | Existing browser evidence | Current assessment |
|---|---|---|
| Empty | Reports zero-activity branch; empty part-request list; no delivery runs/remittances; cash-exception pending-empty state; empty activity/search results | Covered across representative screens; not every page has a dedicated empty fixture |
| Populated | Inventory stock cards, report KPIs/daily rows, populated storage locations, part requests, delivery/COD, cashier bills, activity, staff/branch records, public ticket and quote | Covered across workflow suites; no evidence that every page has both empty and populated fixtures |
| Validation/error | Invalid branch coordinates, invalid quote values, invalid intake details/evidence, invalid CSRF, wrong tracking PIN, invalid delivery and payment inputs | Covered in workflow suites; newly added valid-ID intake blank-form test extends the Phase 3 screen sweep |
| Permission denied | Viewer/foreign-branch device, staff, report and part-request access; mail outbox BM denial; private evidence denial; customer/private-data isolation | Covered for named boundaries; mail outbox still lacks a positive authorized-role screen walkthrough |
| Pending/review | Quote review/share, intake review, part request manager decision, cash exception and COD remittance review, device transfer receipt | Covered by dedicated browser suites |
| Success/complete | Ticket issuance/receipt, quote approval, repair start, payment/pickup, delivery completion, branch/location create, part request acknowledgement, customer tracking | Covered by dedicated browser suites |
| Failure/network | Drawer abort/timeout/malformed/401/403/404/429/500; map cache equivalent failure cases; unavailable private evidence | Covered for those specific injected scenarios; not every API consumer or all browser engines |
| Stale/replay | Quote form replay/expired quote; device optimistic version; intake issuance review expiry; payment idempotency/replay; COD/stocktake rollback and stale states | Covered across service/browser suites; not every mutation form has a visual stale-state presentation walkthrough |

### Remaining state-specific gaps

1. Acquisition costs, inventory, parts transfers and stocktaking have responsive screen-sweep evidence but still need interaction/dialog walkthroughs for their primary mutations.
2. Activation-token flow and account activation expiry/error rendering need a dedicated browser fixture; password reset flow is covered separately.
3. Cash-exception page needs a positive pending and resolved browser walkthrough rather than relying only on the related payment/COD journeys.
4. Empty/populated states are representative, not exhaustive for all 35 routes.
5. The resource-backed Phase 3 intake/quote/ticket screen script is awaiting its corrected CI run; do not count it as green until that job passes.
6. Manual keyboard and assistive-technology testing remains outstanding; only automated keyboard simulation and accessible-name checks are available in CI.

---

## Section: gui-audit-phase-3-route-role-state-matrix-2026-12-05.md

# GUI Audit Phase 3 — 35-Route Role, State and Evidence Matrix

**Branch:** `integrity-review-2026-12-04`  
**Audit checkpoint:** `0052b3d40b2243ae8421c3f0a3f3ce7b95821113`  
**Date:** 2026-12-05  
**Status:** Route reconciliation completed; route-level visual/state gaps remain.  
**Scope:** Disposable fixtures and browser evidence only. No GUI redesign implementation is authorized.

## 1. Current checkpoint and workflow evidence

All five workflow groups passed on the exact checkpoint above:

| Workflow | Run ID | Result |
|---|---:|---|
| MVP dashboard usability regression | `47509217486` | 6/6 jobs successful |
| Staff activity isolation | `47509217549` | 4/4 jobs successful |
| PHP shop workflow checks | `47509217566` | Successful |
| Demand analytics browser acceptance | `47509217572` | Successful |
| Required Integrity CI | `47509217590` | 5/5 jobs successful |

The dedicated Phase 3 browser audit still treats its no-ID intake issue, quote and ticket entries as HTTP 400 setup boundaries. Their actual detail journeys are separately tested with valid synthetic resources:
- Intake issue: `tests/ticket-issuance-browser.mjs` consumes the valid draft created by `tests/ticket-issuance.php`.
- Quote: `tests/quotes-browser.mjs` uses the synthetic issued-device ID from the console fixture.
- Ticket detail/receipt: `tests/ticket-issuance-browser.mjs` uses the issued ticket ID returned by the real intake-issue flow.

The ticket print test recorded receipt `RT-A79B08AF4451`, three receipt cards, hidden `.no-print` controls, white print background and no unissued private tracking code. The part-request browser test recorded a populated 567px table content width inside 258px and 328px mobile scroll viewports, and keyboard focus moved the rightmost action into view.

Follow-up checkpoint for the reset-token and Super Admin outbox states: Staff Activity run `47510474174` and Required Integrity CI run `47510474187` both passed on commit `646d55471ed535ed57237377e9c96737d3b5fad4`.

## 2. Route-by-route reconciliation

“Full selected journey” means an owning browser test exercises the route and at least one meaningful state. It does not mean every possible role/state has been exhaustively reviewed. “Partial” identifies a route that is rendered or authorization-tested but still lacks a full role-specific visual/state walkthrough.

| # | Route | Intended audience / tested actor | Browser evidence | Coverage decision and remaining gap |
|---:|---|---|---|---|
| 1 | `index.php` | Public / unauthenticated | `tests/home-browser.mjs` | **Full selected journey.** FAQ, mobile navigation, no-JS and reduced-motion checks. |
| 2 | `learn.php` | Public / customer | `tests/home-browser.mjs` | **Full selected route check.** Manual remains visible without JavaScript; 320/390/1440 widths. The manual's full assistive-technology review remains open. |
| 3 | `track.php` | Customer / public portal | `tests/public-browser.mjs`, `tests/tracking-qr-browser.mjs`, `tests/intake-issued-public-browser.mjs`, `tests/customer-interactions-browser.mjs` | **Full selected journey.** Token/PIN, revocation, updates, estimate decisions, pagination and mobile paths. |
| 4 | `admin/acquisition_costs.php` | Origin and independent Branch Managers | `tests/phase3-inventory-state-browser.mjs`, `tests/payment-browser.mjs` | **Full selected journey.** Empty register, documented cost proposal, pending state, independent approval, CSRF rejection and valuation context; owning PHP shop browser run 47604278737 passed. |
| 5 | `admin/activate.php` | Newly invited staff; Super Admin creates invitation | `tests/staff-browser.mjs` | **Full selected journey.** Valid activation, sign-in, replay, CSRF and invalid/expired-token error form; Staff Activity run 47602730042 passed. |
| 6 | `admin/activity.php` | Assigned staff / Branch Manager | `tests/activity-browser.mjs`, `tests/mvp-staff-accessibility.mjs`, Phase 3 screen sweep | **Partial-to-full selected.** Role-scoped activity and mobile/no-JS route evidence; long-history scrolling and human AT remain open. |
| 7 | `admin/audit-history.php` | Super Admin and assigned Branch Manager; Viewer denied | `tests/admin-audit-history-browser.mjs` | **Full selected journey.** Search/filter, branch scope, private-data omission, mobile and Viewer denial. |
| 8 | `admin/branches.php` | Super Admin; Branch Manager scope limits | `tests/branch-management-browser.mjs`, `tests/staff-browser.mjs` | **Full selected journey.** Create/update, validation, stale writes, deactivate/reactivate and role boundaries. |
| 9 | `admin/cash-exceptions.php` | Front Desk / authorized manager | `tests/payment-browser.mjs` | **Full selected journey.** Pending request, independent approval and rejection, stale/unknown decision-key HTTP 409, empty queue and unchanged issued bill; PHP shop browser run 47604278737 passed. |
| 10 | `admin/cash.php` | Front Desk / Cashier; manager oversight | `tests/payment-browser.mjs`, `tests/cod-delivery-browser.mjs`, `tests/reports-browser.mjs` | **Full selected journey.** Payment, cash, pickup/COD and mobile report context; remaining exceptional financial states are separately listed below. |
| 11 | `admin/customer-interactions.php` | Branch Manager, Technician; customer side at `track.php` | `tests/customer-interactions-browser.mjs`, `tests/public-browser.mjs` | **Full selected journey.** Requests/replies, manager decisions, technician replies, withdrawal, safe rendering and responsive states. |
| 12 | `admin/dashboard.php` | Super Admin / authorized staff landing | `tests/mvp-overview-browser.mjs`, `tests/consoles-browser.mjs` | **Full selected journey.** Role-specific overview and console paths, mobile layout and scoped actions. |
| 13 | `admin/deliveries.php` | Branch Manager, Courier, Front Desk/Cashier | `tests/cod-delivery-browser.mjs`, `tests/phase3-interaction-audit-browser.mjs` | **Full selected workflow; visual review partial.** COD, remittance, custody and map-cache failures. Map canvas/tile positioning still needs a visual map-specific review. |
| 14 | `admin/device.php` | Branch Manager and Technician | `tests/quotes-browser.mjs`, `tests/device-handovers-browser.mjs`, workspace drawer audit | **Full selected journey.** Repair/quote/device context and handover; drawer focus/network behavior is separately verified. |
| 15 | `admin/forgot_password.php` | Unauthenticated staff account holder | `tests/password-reset-throttle-browser.mjs` | **Full selected security journey.** Generic response and rate-limit behavior; manual form/AT review remains open. |
| 16 | `admin/intake_create.php` | Front Desk / intake staff | `tests/ticket-issuance-browser.mjs`, `tests/consoles-browser.mjs` | **Full selected journey.** No-JS intake, customer/device steps, responsive forms and review. |
| 17 | `admin/intake_evidence.php` | Authorized assigned-branch staff | `tests/intake-receipt-browser.mjs`, `tests/ticket-issuance-browser.mjs` | **Full selected evidence states.** Authorized private preview, missing/unavailable file, wrong scope and receipt paths. |
| 18 | `admin/intake_issue.php` | Front Desk / intake issuer | `tests/ticket-issuance-browser.mjs` | **Full selected journey with valid draft ID.** Real uploads, invalid-image cleanup, no-JS review/issue, mobile, stale/replay rejection and issued draft protection. |
| 19 | `admin/inventory.php` | Assigned Branch Manager | `tests/phase3-inventory-state-browser.mjs`, `tests/payment-browser.mjs` | **Full selected journey.** Populated and empty branch, verified shelf-count adjustment, quarantine disposition, stale stocktake trigger, no-JS forms and responsive measurements; PHP shop browser run 47604278737 passed. |
| 20 | `admin/learning.php` | Staff roles | `tests/phase3-screen-audit-browser.mjs`, `tests/reports-browser.mjs` | **Partial.** Six-width/no-JS route and staff navigation. Full learning-step keyboard/screen-reader walkthrough remains open. |
| 21 | `admin/locations.php` | Branch Manager | `tests/storage-locations-browser.mjs` | **Full selected journey; confirmed visual defect.** Create/list, invalid CSRF and mobile screenshots. Mobile cards lack visible field labels; see F3-RWD-001. |
| 22 | `admin/login.php` | All staff roles | `tests/login-regression.cjs` and all role-specific browser suites | **Full selected security journey.** Authentication, throttle, role landing and session boundaries. Dedicated manual keyboard/AT review remains open. |
| 23 | `admin/logout.php` | All authenticated staff | `tests/staff-browser.mjs`, `tests/workspace-browser.mjs` | **Full selected boundary.** GET rejected, POST requires valid CSRF and workspace logout is POST-based. Rendered failure-response visual review remains open. |
| 24 | `admin/mail_outbox.php` | Super Admin / platform oversight only | `tests/staff-browser.mjs` | **Full selected state walkthrough.** Empty and populated states, 320/390/1440 widths, keyboard focus on collapsed email disclosure, Branch Manager denial; one synthetic reset email is shown without expanding its private body. Staff run `47510474174` passed the Super Admin journey. |
| 25 | `admin/part_requests.php` | Technician creates; Branch Manager reviews; Viewer denied | `tests/repair-part-requests-browser.mjs` | **Full selected journey.** Create/review/acknowledge, CSRF, Viewer denial and populated table. 320/390 focus-scroll evidence; horizontal table discovery remains an improvement opportunity. |
| 26 | `admin/parts_transfers.php` | Origin and receiving Branch Managers | `tests/phase3-inventory-state-browser.mjs`, `tests/payment-browser.mjs` | **Full selected journey.** Empty queue, dispatch, in-transit, physical receipt, partial receipt/shortage, loss/recovery/valuation, CSRF and no-JS form; PHP shop browser run 47604278737 passed. |
| 27 | `admin/quote.php` | Technician prepares; Branch Manager records customer response | `tests/quotes-browser.mjs` | **Full selected journey with valid device ID.** Draft/revision, review/save, CSRF/replay, stale state, approval and technician start. |
| 28 | `admin/reports.php` | Super Admin, Branch Manager, Technician and Front Desk; Viewer/Courier denied | `tests/reports-browser.mjs`, `tests/demand-report-browser.mjs` | **Full selected journey.** Populated and empty periods, branch denial, paging, no-JS, mobile, role metrics and print PDF. Print layout defect is confirmed. |
| 29 | `admin/reset_password.php` | Unauthenticated staff account holder with one-time token | `tests/password-reset-throttle-browser.mjs`, `tests/password-reset-browser-fixture.php` | **Full selected security journey.** Valid success, expired token, consumed-token replay, malformed token and rate limiting; Staff Activity run 47602730042 passed. |
| 30 | `admin/staff.php` | Super Admin; constrained Branch Manager | `tests/staff-browser.mjs` | **Full selected journey.** Create, activate, edit, deactivate, stale/replay, CSRF and branch/role constraints. |
| 31 | `admin/staff_home.php` | All operational roles | `tests/workspace-browser.mjs`, `tests/consoles-browser.mjs`, `tests/mvp-staff-accessibility.mjs` | **Full selected journey.** Role dashboards, navigation, mobile, no-JS and selected accessibility checks. |
| 32 | `admin/stock_evidence.php` | Assigned Branch Manager only | `tests/phase3-screen-audit-browser.mjs`, `tests/staff-browser.mjs` | **Partial.** Missing-ID 404 and wrong-role boundary. A valid authorized evidence-download fixture and visual/download review remain open. |
| 33 | `admin/stocktaking.php` | Stocktake Branch Manager and independent Branch Manager | `tests/phase3-inventory-state-browser.mjs`, `tests/stocktaking.php` | **Full selected journey.** Empty history, open cycle, count all seeded SKUs, stale snapshot refusal, recount, pending and independent sign-off; PHP shop browser run 47604278737 passed. |
| 34 | `admin/ticket.php` | Front Desk / authorized assigned-branch staff | `tests/ticket-issuance-browser.mjs`, `tests/intake-receipt-browser.mjs` | **Full selected journey with valid issued ticket ID.** Receipt, evidence availability, tracking access and PDF print output tested. |
| 35 | `admin/transfers.php` | Branch Manager / assigned repair staff | `tests/device-handovers-browser.mjs`, Phase 3 screen sweep | **Full selected handover workflow; visual states partial.** Device custody handover and route rendering; all exception states still need screenshot reconciliation. |

## 3. State coverage reconciliation

| State class | Evidence now present | Remaining route-specific gaps |
|---|---|---|
| Empty | Reports with no recorded activity; no active branch; no assigned technician workload; empty/zero report metrics; empty Super Admin mail outbox; empty acquisition-cost register, inventory and parts-transfer queue; empty stocktake history. | No additional route-family empty state identified in the current selected matrix; remaining role/state combinations are not exhaustively enumerated. |
| Populated | Ticket receipt; quote revisions; payments; reports; audit history; locations; part requests; customer conversations; delivery workflows; populated Super Admin mail outbox; acquisition-cost proposals; inventory; stocktake lines; parts-transfer manifests. | New state screenshots were generated in PHP shop artifact 15968318647; a human visual review of these newest images remains to be recorded. |
| Validation/error | Invalid uploads, malformed intake data, CSRF rejection, quote validation, location duplicate/validation, staff forms, acquisition-cost and transfer CSRF, stale stocktake submission, cash-exception stale decision key and reset-token expiry. | Other rare server/database failure states remain route-specific follow-up work. |
| Stale/replay | Intake review expiry/replay; quote replay/stale version; branch/staff stale updates; stocktake snapshot refusal and recount; cash-exception expired/unknown form key; consumed password-reset token. | Stale monetary valuation and some exceptional transfer decision variants still need additional visual evidence. |
| Pending | Quote awaiting customer, part request OPEN/ACKNOWLEDGED, delivery/COD/remittance, acquisition-cost review, stocktake independent sign-off and transfer IN_TRANSIT. | Human visual review of the newly captured pending-state screenshots remains open. |
| Permission denied | Cross-role and direct-ID denials, Viewer restrictions, branch-scope negatives, private evidence 404 and outbox 403. | Valid Super Admin mail-outbox view and authorized stock-evidence download. |
| Unavailable evidence | Intake receipt with missing private file and restored evidence fixture. | Valid inventory evidence unavailable/download failure screenshot. |
| Offline/network | Drawer offline, timeout, malformed body and HTTP 401/403/404/429/500; map-cache same eight scenarios. | Other JS consumers (tracking, intake, reports) still need explicit offline/timeout/malformed/API error scenarios. |
| Rate limited | Password reset valid/expired/replay and authentication/session throttle browser suites. | No additional rate-limit UI state identified in the current selected route matrix. |
| No JavaScript | Public learning manual, public navigation, intake create/issue, staff route sweep, reports, storage locations and the inventory/acquisition-cost/stocktake/parts-transfer server-rendered forms. | Latest isolated empty-stocktake no-JS screenshot rerun is pending in PHP shop run 47604392758. |

## 4. Screenshot and print review

The current Phase 3 screenshot set was downloaded and visually inspected, including:
- Public home/tracking/estimate and customer-interaction states.
- Workspace role overviews and mobile navigation.
- Quote review at 390px.
- Populated storage-location cards at 320px.
- Part-request create/review/manager decision and populated list at 320px/390px.
- Intake issue review at mobile width and the issued-ticket receipt.

Visual findings confirmed by the review:
- Storage-location mobile cards render values without visible replacement field labels.
- The populated part-request table is 567px wide inside a 258px/328px scroll viewport. The keyboard-focused rightmost action is visible after automatic scrolling, but the initial viewport does not communicate the full table without horizontal movement.
- The Super Admin mail outbox was visually inspected in empty and populated mobile/desktop states. Its collapsed message summary remains visible after scrolling; the bottom dock does not overlap the content at the bottom scroll position (796px content bottom vs 832px dock top).
- Part-request action links use the gold text token on the light surface; see contrast measurement in the Phase 4 addendum.
- The success notice uses dark inherited text on a dark green background; see contrast measurement in the Phase 4 addendum.

### Print output

**Staff report PDF:** generated from a populated seven-row report, A4, three pages. Manual visual inspection confirmed the fixed sidebar and sticky header print on each page; the skip link, report filters and pager remain visible; status content and daily table rows split across pages; the third page is mostly blank apart from navigation and trailing report content. `css/reports.css` has no print media rules. **Confirmed print usability defect, P2.**

**Ticket receipt PDF:** generated from a valid issued synthetic ticket, A4, two pages. The receipt content is legible on a white background, no-print controls are hidden, and no private tracking code is printed when one has not been issued. Accessories and signed-terms metadata move to page two, leaving most of that page blank. **Improvement opportunity, P2; no privacy defect observed in this fixture.**

No print CSS or layout changes were made; they remain behind the Phase 7 approval gate.

### Artifact references from the exact browser checkpoint

- [Public, tracking, customer and responsive screen captures](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47509217486/artifacts/15928395525)
- [Quote, storage-location and role-workspace screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47509217486/artifacts/15927878441)
- [Populated part-request mobile and decision screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47509217549/artifacts/15927858588)
- [Intake issue, receipt and ticket print PDF](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47509217549/artifacts/15927779156)
- [Report screenshots and staff report print PDF](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47509217572/artifacts/15927319624)
- [Super Admin empty/populated outbox and staff-governance screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47510474174/artifacts/15928119946)

## 5. Keyboard and assistive-technology evidence

Automated keyboard/browser checks passed on the current checkpoint:
- Workspace drawer initial focus is inside; Tab and Shift+Tab do not escape; Escape and close-button actions restore focus.
- Report chart disclosure controls open/close with keyboard; report filters show focus indication.
- Public customer path checks skip link, input names/help, 44px targets, reduced motion and responsive widths.
- Part-request rightmost action receives keyboard focus and is scrolled into its horizontal viewport at 320px and 390px.
- No-JavaScript fallbacks remain visible on the tested public learning, intake, reports and workspace screens.

These are automated Playwright keyboard checks, not a human-operated keyboard-only certification. **No human screen-reader/assistive-technology session has been performed.** NVDA/Firefox or NVDA/Chrome and VoiceOver/Safari review remains an explicit owner/QA task. No WCAG 2.2 AA conformance claim is made.

## 6. Phase 3 decision

The 35-route inventory is now reconciled to browser suites, role evidence and gaps. The valid-ID intake/quote/ticket detail paths are rerun; screenshots and both print PDFs have been visually inspected; major empty/populated/error/stale categories are mapped.

**Phase 3 remains OPEN** because several role-specific visual journeys remain partial, human keyboard-only and assistive-technology review is outstanding, and the report-print defect plus mobile-label/contrast findings require owner prioritization.

No GUI redesign, dependency, framework, business workflow, merge or deployment change is authorized. Phase 7 approval remains mandatory.


## 7. 2026-12-06 follow-up — expanded inventory and stock UI state walkthroughs

A dedicated Playwright suite, `tests/phase3-inventory-state-browser.mjs`, has been added to the existing PHP shop workflow. It uses only the workflow's disposable synthetic fixture and exercises the following positive role journeys:

| Route | Actor | Added rendered states and interactions |
|---|---|---|
| `admin/inventory.php` | Origin Branch Manager and receiving Branch Manager | Populated origin stock; empty destination branch; verified one-unit count adjustment used to invalidate a previously captured stocktake baseline |
| `admin/acquisition_costs.php` | Origin Branch Manager and a different assigned Branch Manager | Empty destination register; propose a documented supplier cost; pending review; independent approval; forged CSRF rejection |
| `admin/stocktaking.php` | Origin Branch Manager and independent Branch Manager | Empty history; open cycle; count every seeded SKU; force a subsequent inventory movement; visible stale-count warning and refused submission; recount against current baseline; pending state; independent sign-off |
| `admin/parts_transfers.php` | Origin and receiving Branch Managers | Empty destination manifest queue; dispatch manifest; IN_TRANSIT state; receiving manager records physical receipt; RECEIVED state; invalid CSRF rejection |

The suite captures 320, 390 and 1440 px screenshots, asserts no document-level overflow at 320/390/768/1440 px, and revisits all four server-rendered workflows with JavaScript disabled to confirm the main heading and POST forms remain available.

**CI status at time of this addendum:** the new PHP shop workflow run is in progress. The added walkthrough is not counted as passed until its owning workflow completes successfully and its logs show the final `PHASE3_INVENTORY_STATE_AUDIT` record.

### Revised route-matrix disposition, conditional on green CI

- Acquisition costs: advances from screen-only/partial to a populated propose → independent pending review → approval journey, plus empty and CSRF-error states.
- Inventory: advances from screen-only/partial to a populated read and verified count mutation used to exercise stale stocktake detection, plus an empty receiving-branch state.
- Stocktaking: advances from screen-only/partial to open → full count → stale rejection → recount → independent sign-off, plus empty history.
- Parts transfers: advances from screen-only/partial to empty queue → dispatch → in-transit → physical receipt, plus invalid-CSRF rejection.

This does not complete every conceivable state. Inventory quarantine disposition and pending count-approval dialogs, parts-transfer loss/recovery and stale monetary valuation states, and cash-exception rejection/stale states still need their own rendered assertions if not already exercised by their owning browser suites. Existing service/PHP tests are not substituted for a rendered walkthrough.

## 8. Human keyboard and assistive-technology gate

The test environment can simulate keyboard input and inspect DOM accessibility metadata, but it does not provide a human-operated screen-reader session. A dedicated handoff checklist is now committed at:

`docs/gui-audit-phase-3-human-keyboard-at-checklist-2026-12-06.md`

It specifies desktop NVDA and mobile VoiceOver route sets, manual keyboard sequences, landmarks/headings/form/error/table/dialog/live-region checks, environment recording and exit criteria.

**Manual keyboard-only and assistive-technology checks remain NOT PERFORMED.** Do not claim completion or WCAG 2.2 AA conformance until a human tester records the required environment-specific evidence. This remains a Phase 3/Phase 4 owner QA blocker.


## 9. Password reset state coverage expansion — 2026-12-06

Added `tests/password-reset-browser-fixture.php` and expanded `tests/password-reset-throttle-browser.mjs` to seed and render the following synthetic one-time-token states:

- Valid token: successful password update; form disappears and a status message is announced.
- Consumed token replay: safe invalid/expired response; no second password update.
- Expired token: visible alert and recoverable form; password fields remain available.
- Existing malformed token case remains covered.
- The owning Staff Activity workflow now publishes success/expired screenshots as a short-lived CI artifact.

The browser job must pass on the latest code checkpoint before these new states are marked verified. This test changes only disposable synthetic credentials in the isolated CI database. It does not use production accounts or tokens.


## 10. Financial exception rendered rejection and stale-key states — 2026-12-06

Extended `tests/payment-browser.mjs` to submit a second synthetic unpaid-bill void request against the replacement bill and then exercise the independent checker rejection path:

- Request is shown in the pending exception queue.
- An unknown/expired decision form key with a valid session CSRF token returns HTTP 409 and the explicit recovery message; no financial decision is executed.
- The independent Branch Manager rejects the request with a reason.
- The rendered status confirms rejection and no financial change.
- The pending queue returns to its empty state.
- The replacement bill remains ISSUED after rejection.

This is a new browser-test change. Its owning PHP shop workflow must pass before marking the rejection/stale-state journey verified.


## 11. Verified Phase 3 state checkpoint — 2026-12-06

The PHP shop workflow **47604278737** completed successfully on commit `38cee8d3713e5aff9f4c88d4ee052b25e8c3c3ef`. Its logs contain:

```text
PHASE3_INVENTORY_STATE_AUDIT {
  acquisitionCost: { proposal: "PENDING", independentDecision: "APPROVED", emptyBranch: true, invalidCsrf: 403 },
  inventory: { populated: true, emptyReceivingBranch: true, staleSnapshotDetected: true },
  stocktaking: { completeCounts: 2, staleRejected: true, independentlySigned: true },
  partsTransfer: { emptyReceivingBranch: true, dispatched: "IN_TRANSIT", received: "RECEIVED", invalidCsrf: 403 }
}
PASS: Phase 3 acquisition-cost, inventory, stocktaking and parts-transfer empty/populated/stale/error workflows.
```

The same PHP shop browser run completed the expanded payment browser suite, including the new cash-exception rejection/stale-key journey, before the Phase 3 state audit passed.

Additional evidence:
- [Phase 3 inventory, acquisition-cost, stocktaking and transfer screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47604278737/artifacts/15968318647)
- [Bill void/reissue and cash-exception screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47604278737/artifacts/15968338849)
- [Password reset success/expired-state screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47602730042/artifacts/15967916350)
- [Activation and staff-governance screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47602730042/artifacts/15967423442)

The follow-up PHP shop run `47604392758` completed successfully on commit `aae8845a6e7deeffcb1938edc39ae319d7753b77`. It adds the isolated empty-branch stocktaking no-JavaScript check and screenshot; the full four-route no-JS assertions passed. Its state summary again records the acquisition-cost, inventory, stocktaking and parts-transfer PASS result. Required Integrity CI run `47604610763` for the documentation checkpoint was in progress when this update was prepared; the previous completed Required Integrity CI run `47604129224` passed on commit `f1eeed97775e9658c479988dd56498aecdb0f4d2`.

**Screenshot boundary:** the existing public/workspace/quote/intake/report screenshots and the two print PDFs were visually inspected as recorded in Section 4. The newly generated 2026-12-06 state artifacts are available above, but a fresh human visual review of those new images remains outstanding; generation and automated assertions are not a substitute for opening each image.

**Human accessibility boundary:** the desktop/mobile keyboard and assistive-technology checklist remains unperformed by a human. See `docs/gui-audit-phase-3-human-keyboard-at-checklist-2026-12-06.md`.


Additional latest no-JavaScript and responsive artifacts:
- [Latest inventory/stocktaking/transfer state captures, including empty stocktake without JavaScript](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47604392758/artifacts/15968114127)
- [Latest bill and cash-exception screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47604392758/artifacts/15968234254)
- [Latest COD delivery screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47604392758/artifacts/15968815667)
- [Latest staff workspace screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47604392758/artifacts/15968209386)

---

## Section: gui-audit-phase-4-accessibility-visual-assessment-2026-12-05.md

# GUI Audit Phase 4 — Accessibility and Visual-System Assessment

**Branch:** `integrity-review-2026-12-04`  
**Assessment date:** 2026-12-05  
**Source checkpoint:** `2e9bff5b5e1050e3dda04eb12d71ecbe6a3fed10`  
**Status:** Evidence-backed assessment started; Phase 4 exit gate remains OPEN.  
**Authorization boundary:** Assessment and documentation only. No HTML, CSS, JavaScript, dependency, route, or business-workflow implementation changes are authorized.

## 1. Assessment method and limits

This phase applies the same checklist to the Phase 1 route inventory and shared UI surfaces:

1. Semantic landmarks, heading hierarchy, accessible names, labels and descriptions.
2. Keyboard reachability, visible focus, focus order, dialog/drawer initial focus, containment and restoration.
3. Text/non-text contrast, status-color meaning, focus visibility and non-color cues.
4. Responsive reflow, touch target size, data-table/card behavior, fixed navigation overlap and zoom/reflow.
5. Form grouping, required/optional cues, error association, validation summary and recovery.
6. Pending, success, empty, stale, offline, malformed-response and HTTP error feedback.
7. Consistent typography, spacing, color, surface, borders, buttons, badges, icons and component patterns.
8. Charts and maps with textual alternatives and understandable unavailable states.
9. Print/document hierarchy and privacy-conscious presentation.
10. Progressive enhancement and preservation of server-side authorization/security invariants.

Evidence sources are the Phase 1 inventory, Phase 2 source/interactions audit, Phase 3 browser tests and screenshots, and latest exact-commit CI logs. A browser assertion or screenshot does not establish WCAG conformance. No screen-reader conformance or formal whole-site contrast audit is claimed. The connector workflow provides automated evidence and downloaded screenshot review recorded in Phase 3; the project still needs a documented human assistive-technology review across the remaining screen set.

## 2. Confirmed findings

| ID | Screen/component | Classification | Evidence | Impact | Priority |
|---|---|---|---|---|
| A11Y-01 | Shared workspace drawer | Confirmed accessibility defect | Latest browser diagnostic: no initial focus inside; Tab and Shift+Tab both escape. Escape and close-button restoration succeed. | Modal dialog semantics are not matched by keyboard focus behavior; keyboard users can move into background content. | P1 |
| UX-ERR-01 | Shared workspace drawer fetch | Confirmed interaction defect | Controlled HTTP 401/403/404/429/500 responses rendered as ordinary drawer content; offline/timeout/malformed body fall back to full page. | Authentication, authorization, missing-resource, throttling and server failures are not distinguished from successful content. | P1 |
| UX-ERR-02 | Delivery map tile-cache action | Confirmed interaction defect | Controlled HTTP error JSON responses previously displayed a successful “0 tiles” result; offline/timeout/malformed JSON correctly displayed failure and retained offline grid. | A failed cache operation can be represented as success, misleading staff. | P1 |
| A11Y-02 | `admin/part_requests.php` table header | Confirmed visual accessibility defect; contrast measurement is screening estimate | Manually reviewed screenshot sample was approximately 1.12:1 foreground/background contrast. This is not a formal contrast-tool measurement. | Header text is difficult to read and fails ordinary text-contrast expectations by a wide margin. | P1 |
| RWD-01 | `admin/stocktaking.php` | Confirmed narrow viewport overflow | Phase 3 measured document width 338px at a 320px viewport (18px excess); other tested widths fit. | Small-screen navigation/content can require unintended horizontal movement. | P2 |
| RWD-02 | `admin/acquisition_costs.php` | Confirmed narrow viewport overflow | Phase 3 measured document width 331px at a 320px viewport (11px excess); other tested widths fit. | Small-screen navigation/content can require unintended horizontal movement. | P2 |
| VIS-01 | Cross-screen visual system | Improvement opportunity / confirmed inconsistency | Screenshots show legacy warm/serif, blue/white workspace and dark reporting visual languages. | Inconsistent hierarchy and interaction styling increase relearning and reduce coherence. | P2 |

The drawer and map-cache findings are interaction/error-state defects as well as GUI findings. Their eventual remediation must preserve existing server-side authorization, CSRF, resource scope, fallback behavior and audit semantics.

## 3. Responsive and data-presentation observations

The Phase 3 screen audit opened 11 additional data-heavy routes at 320, 360, 390, 768, 1024 and 1440 CSS pixels. All returned HTTP 200 with JavaScript enabled and visible main content in the no-JavaScript pass.

| Screen | Evidence-backed observation | Status |
|---|---|---|
| `admin/inventory.php` | Stacked mobile cards preserve stock and quantity context; no document overflow in tested widths. | No defect confirmed in measured states |
| `admin/stocktaking.php` | 320px overflow as recorded in RWD-01. | Confirmed defect |
| `admin/parts_transfers.php` | Stacked mobile cards retain key transfer/quantity information; no document overflow in tested widths. | No defect confirmed in measured states |
| `admin/acquisition_costs.php` | 320px overflow as recorded in RWD-02. | Confirmed defect |
| `admin/locations.php` | Table row geometry measured wider than viewport in some narrow states; storage-location screenshot used stacked cards. Need populated-state confirmation. | In review |
| `admin/part_requests.php` | Table geometry extends beyond narrow viewport; current fixture was empty, so populated-row clipping and action visibility are not established. | In review |
| `admin/learning.php` | No document overflow across tested widths. | No defect confirmed in measured states |
| `admin/reports.php` | No document overflow across tested widths; long mobile report layout still needs task-based scroll review. | Improvement opportunity |
| `admin/activity.php` | No document overflow across tested widths; long history and fixed bottom navigation need scroll/overlap review. | Improvement opportunity |
| `admin/cash.php` | No document overflow across tested widths; no-JS content remained visible. | No defect confirmed in measured states |
| `admin/deliveries.php` | No document overflow; Leaflet map tile canvases/panes extend outside their clipped map viewport by design. | Not a document-level overflow defect |

The public tracking and estimate views and audit history can be very long on mobile. This is a usability review item, not proof of lost data or broken operation. The fixed bottom navigation should be checked while scrolling and interacting, not judged solely from full-page screenshots.

## 4. Screen-by-screen assessment coverage register

This register distinguishes a source/test/screenshot review from a completed accessibility assessment. “Partial” means evidence exists but one or more checklist dimensions remain unverified. It must not be read as a pass.

| Route / surface | Current assessment | Remaining checks |
|---|---|---|
| `index.php` | Partial — mobile navigation, no-JS and reduced-motion paths tested | Human keyboard/screen-reader review; contrast and full visual hierarchy |
| `learn.php` | Partial — public learning/navigation browser coverage | Long-form readability, heading/landmark and screen-reader review |
| `track.php` | Partial — public tracking and customer flows; narrow viewport coverage | Full visual states, assistive technology, long-page/fixed-dock behavior |
| `admin/acquisition_costs.php` | Partial — responsive/no-JS walkthrough; 320px overflow confirmed | Populated table, labels, contrast, validation/error states |
| `admin/activate.php` | Not fully assessed visually | Token invalid/expired/used, labels, errors, keyboard and contrast |
| `admin/activity.php` | Partial — responsive/no-JS and activity browser tests | Dense history readability, fixed dock, keyboard/screen reader |
| `admin/audit-history.php` | Partial — filters/mobile screenshot and browser tests | Long populated rows, keyboard table traversal, dock overlap, contrast |
| `admin/branches.php` | Partial — branch-management browser journey and screenshots | Dialog focus, form error association, mobile populated table |
| `admin/cash-exceptions.php` | Not fully assessed visually | Maker-checker detail hierarchy, reason/error states, keyboard review |
| `admin/cash.php` | Partial — cashier workflow and responsive/no-JS checks | All correction/exception states, contrast, human keyboard review |
| `admin/customer-interactions.php` | Partial — conversation flow and responsive browser assertions | Screen-reader announcement order, long-thread behavior, error states |
| `admin/dashboard.php` | Partial — role/dashboard browser tests and screenshots | Per-role visual consistency, data-density and assistive-technology review |
| `admin/deliveries.php` | Partial — six-width screen audit, COD/delivery browser coverage | Map accessibility, populated table actions, focus and HTTP error recovery |
| `admin/device.php` | Partial — repair lifecycle and drawer diagnostics | Drawer defects A11Y-01/UX-ERR-01; full action-state accessibility |
| `admin/forgot_password.php` | Partial — security/route coverage | Visual form review, generic response clarity, keyboard and contrast |
| `admin/intake_create.php` | Partial — intake browser/no-JS and responsive paths | Full evidence upload error states, field grouping, assistive technology |
| `admin/intake_evidence.php` | Not fully assessed visually | Private evidence unavailable/error states, document/image accessibility |
| `admin/intake_issue.php` | Partial — issuance workflow screenshots/tests | Confirmation/error focus, warning hierarchy, keyboard review |
| `admin/inventory.php` | Partial — six-width/no-JS screen audit | Populated table/card content and action completeness; contrast |
| `admin/learning.php` | Partial — six-width/no-JS screen audit | Long-form accessibility and visual consistency |
| `admin/locations.php` | Partial — responsive screen audit | Populated row geometry, forms, keyboard and contrast |
| `admin/login.php` | Partial — authentication/security tests | Visual hierarchy, error association, focus, password manager and screen-reader review |
| `admin/logout.php` | Not a standalone visual screen unless an error/confirmation state renders | Verify POST/CSRF semantics and any rendered response |
| `admin/mail_outbox.php` | Not fully assessed visually | Sensitive-data minimization, long message detail, state labels and keyboard review |
| `admin/part_requests.php` | Partial — screenshot and responsive audit; low contrast confirmed | Populated row clipping, accessible table/card semantics, form/review states |
| `admin/parts_transfers.php` | Partial — six-width/no-JS screen audit | Populated table, review/receipt states, focus and contrast |
| `admin/quote.php` | Partial — quote browser journeys and screenshots | Review/dialog focus, stale/error states, full mobile visual assessment |
| `admin/reports.php` | Partial — six-width/no-JS and report browser tests | Report-family parity, chart alternatives, print and assistive technology |
| `admin/reset_password.php` | Partial — reset/throttle browser/security coverage | Invalid/expired state visuals, labels, focus and contrast |
| `admin/staff.php` | Partial — governance browser journeys/screenshots | All dialog focus paths, populated mobile table, labels and error recovery |
| `admin/staff_home.php` | Partial — role-based workspace screenshots and browser tests | Role-by-role hierarchy, task density, screen-reader review |
| `admin/stock_evidence.php` | Not fully assessed visually | Private evidence access/unavailable states, document/image accessibility |
| `admin/stocktaking.php` | Partial — six-width/no-JS screen audit; 320px overflow confirmed | Populated discrepancy rows, form errors, contrast and keyboard review |
| `admin/ticket.php` | Partial — receipt/ticket workflow and screenshots | Print output, QR/manual fallback, sensitive token/PIN presentation |
| `admin/transfers.php` | Partial — service/browser lifecycle evidence | Full visual handoff timeline, mobile table/action and focus review |
| Shared navigation/dock | Partial — mobile/no-JS navigation tests and screenshot evidence | Focus order, active-control obstruction, all roles and screen-reader names |
| Shared workspace drawer | Confirmed defects — initial focus and containment fail | HTTP error response treatment; after any approved fix, repeat keyboard/error tests |
| Shared templates (20) | Source inventory completed; visual assessment partial | Assess each fragment in its actual consuming route and state |
| API consumers (5) | Phase 2 source and selected consumer network tests | Complete user-visible state matrix for every consumer |

## 5. Shared visual-system assessment

Observed visual families:
- Blue/white staff workspace and operational pages.
- Dark reporting surfaces.
- Legacy warm/serif pages, including part requests.
- Public/customer pages with their own long-form and tracking presentation.

The evidence supports a consistency workstream, not a wholesale framework migration. The audit has not established that every difference is harmful: public, print, reporting and operational contexts may legitimately use distinct presentation patterns. Phase 6 should define shared semantic tokens and component rules while retaining context-specific layout where it improves task clarity.

No framework or dependency decision is made here. Existing PHP server rendering remains the baseline. Bootstrap 5.3, HTMX and Alpine.js remain unapproved candidates and require a concrete compatibility/maintenance justification before any proposal.

## 6. Manual review still required

The following work is explicitly not complete:
1. Human screen-reader review of representative public, intake, cashier, repair, inventory, delivery and reporting journeys.
2. Formal contrast measurement for all text, controls, focus indicators, status colors and relevant themes. The part-request sample is a screening estimate only.
3. Keyboard-only traversal of every consequential dialog, drawer, menu, table action and disclosure.
4. Populated storage-location and part-request tables at narrow widths, including last-column/action visibility.
5. Scroll/task review of long public tracking/estimate, audit-history, report and activity pages with fixed navigation visible.
6. Print review of ticket/receipt and report output.
7. Full state review for activation, password recovery, mail outbox and private evidence screens.
8. Assessment of all 20 templates in their real route contexts and all five API consumers' user-visible error states.

## 7. Phase 4 completion decision

**Phase 4 remains OPEN.** The confirmed findings above are sufficiently evidenced to carry into Phase 5 as provisional scored candidates, but the required uniform per-screen accessibility and visual checklist is not complete. In particular, automated tests cannot replace screen-reader review and formal contrast measurements.

No application interface source, styles, scripts, dependencies or business behavior were changed. The Phase 7 owner approval gate remains mandatory before any GUI implementation.


## 8. Checkpoint reconciliation addendum — 2026-12-05

This addendum supersedes earlier provisional statuses where later exact-checkpoint evidence contradicts them. It does not authorize UI implementation.

**Current checkpoint:** `0052b3d40b2243ae8421c3f0a3f3ce7b95821113`  
**Relevant passing evidence:** MVP run `47509217486`, Staff Activity run `47509217549`, PHP Shop run `47509217566`, Demand Analytics run `47509217572`, Required Integrity CI run `47509217590`.

### 8.1 Earlier findings retested

| Earlier finding | Current evidence | Updated status |
|---|---|---|
| A11Y-01 — drawer initial focus/focus containment failed | Current interaction audit reports `initialFocusInside=true`, `focusEscaped=false`, `shiftTabEscaped=false`, and both Escape/close restore focus. | **Not reproduced at current checkpoint.** Remove from active defect list; preserve as regression coverage. |
| UX-ERR-01 — drawer HTTP error responses rendered as normal content | Offline, timeout, malformed body and HTTP 401/403/404/429/500 all fell back to the full-page target. | **Not reproduced at current checkpoint.** The existing drawer fallback correction is covered by the current test. |
| UX-ERR-02 — map tile-cache error could show false success | All eight offline/timeout/malformed/HTTP error cases retained the offline grid and showed the failure message; `falseSuccess=false`. | **Not reproduced at current checkpoint.** Preserve regression coverage. |
| A11Y-02 — part-request table header contrast estimated at 1.12:1 | Current source has an explicit `#1c0d02` foreground on `#fef3c7` header background; calculated ratio is approximately **17.02:1**. Latest screenshot shows dark header text. | **Superseded; no longer an active header-contrast finding.** This does not clear link/notice contrast findings below. |
| RWD-01 — stocktaking 320px document overflow | Current 320/360/390/768/1024/1440 sweep reports document width equal to viewport at all six widths. | **Not reproduced at current checkpoint.** Do not claim a code fix in this phase. |
| RWD-02 — acquisition-cost 320px document overflow | Current six-width sweep reports document width equal to viewport at all six widths. | **Not reproduced at current checkpoint.** Do not claim a code fix in this phase. |

### 8.2 New confirmed visual/accessibility findings

**A11Y-05 — Staff-page links use insufficient text contrast**
- **Affected surfaces:** storage locations, part requests and other `.staff-page` links using the shared default warm palette.
- **Source tokens:** `.staff-page a` uses `var(--gold-300)` (`#fde68a`); the light dashboard surface is `#fffbeb`.
- **Calculated contrast:** approximately **1.20:1**, well below the 4.5:1 ordinary-text target.
- **Visual evidence:** downloaded 320px storage-location and 390px part-request screenshots show pale yellow links such as “Back to staff workspace” and “Return to repair” on a pale cream background.
- **Impact:** important navigation/action links are difficult to distinguish and read.
- **Priority:** P1.
- **No CSS change made.**

**A11Y-06 — Part-request success notice uses insufficient foreground/background contrast**
- **Affected surface:** `.staff-notice` after a manager records a part-request decision.
- **Source tokens:** notice background `#25493e`; inherited dashboard text foreground `#1c0d02` because the notice defines no explicit foreground.
- **Calculated contrast:** approximately **1.90:1**, below the 4.5:1 ordinary-text target.
- **Visual evidence:** populated manager part-request screenshot at 320px shows the dark text in the dark green success notice.
- **Priority:** P1.
- **No CSS change made.**

**F3-RWD-001 — Storage-location mobile cards omit visible field labels**
- **Current exact evidence:** at 320px and 390px, all five cells on the created location row have no `data-label`; generated `::before` content is an empty string. The five table headers remain in the accessibility tree but are visually clipped at the mobile breakpoint.
- **Impact:** card values are shown without visible “Branch”, “Code”, “Location”, “Type” and “State” labels.
- **Priority:** P2.
- **No markup/CSS change made.**

**F3-RWD-002 — Part-request table requires horizontal scrolling**
- **Current exact evidence:** populated table scroll width **567px**; scroll viewport width **258px at 320px** and **328px at 390px**. The wrapper is `overflow-x:auto`; the document itself does not overflow.
- **Keyboard evidence:** focusing the rightmost “Open request” action scrolls it into the visible wrapper at both widths.
- **Impact:** action is keyboard reachable, but users must discover horizontal scrolling to see all six columns.
- **Priority:** P2 improvement opportunity, not a page-overflow defect.
- **No markup/CSS change made.**

**PRINT-01 — Staff report print layout retains workspace navigation and splits content**
- **Evidence:** actual populated A4 PDF manually rendered and inspected; three pages. The fixed sidebar and sticky top header repeat; skip link and report filters/pager print; status content and daily table rows split across pages; third page is mostly blank except navigation and trailing report content. `css/reports.css` contains no print media rules.
- **Priority:** P2.
- **No print CSS change made.**

**PRINT-02 — Ticket receipt uses a clean print palette but leaves a mostly blank second page**
- **Evidence:** actual A4 ticket PDF manually rendered and inspected; two pages. White background, receipt content retained, `.no-print` controls hidden, and no unissued private tracking code printed. Accessories and signed-terms content occupy only the top of page two.
- **Classification:** improvement opportunity, P2. No privacy defect observed in the synthetic fixture.
- **No print CSS change made.**

### 8.3 Updated automated keyboard evidence

Current Playwright evidence verifies:
- Drawer initial focus, Tab/Shift+Tab containment, Escape and close-button focus restoration.
- Report chart disclosure keyboard operation and visible focus on filters.
- Public customer skip link, named/helpful inputs, target size, reduced motion and responsive behavior.
- Part-request rightmost action focus and horizontal auto-scroll at 320px/390px.
- Selected no-JavaScript paths.

These are automated keyboard/browser checks. They are **not** a manual human-operated keyboard-only certification and do not replace a screen-reader session.

### 8.4 Human assistive-technology status

**Not performed.** No NVDA, JAWS, VoiceOver, TalkBack or other human-operated screen-reader session is represented by the current CI evidence. The audit environment cannot truthfully certify those interactions. The owner/QA team must complete at least:
1. NVDA with Firefox or Chrome: public tracking, intake, part request, report and drawer journeys.
2. VoiceOver with Safari on a mobile-width device: public tracking, intake form, workspace navigation and report table.
3. Keyboard-only task completion for staff login, intake review/issue, quote response, part request decision and cash handover.
4. Manual confirmation of focus order, announcement order, headings/landmarks, form errors, status announcements and scroll-region discoverability.

Do not claim WCAG 2.2 AA conformance until formal contrast measurement and human assistive-technology review are completed.

## 9. Updated Phase 4 decision

The earlier drawer/map and stocktaking/acquisition overflow findings are no longer reproduced in the current checkpoint and are removed from the active defect list pending future regression. New contrast, mobile-label and print-layout findings are now evidence-backed.

**Phase 4 remains OPEN.** Human assistive-technology review, formal whole-screen contrast audit and remaining role/state visual checks are still outstanding. No application UI, CSS, JavaScript, dependencies or workflows were redesigned or changed for these findings. Phase 7 approval remains mandatory.

---

## Section: gui-audit-phase-5-findings-and-prioritization-2026-12-05.md

# GUI Audit Phase 5 — Findings Consolidation and Scoring

**Branch:** `integrity-review-2026-12-04`  
**Assessment date:** 2026-12-05  
**Evidence baseline:** Phase 3 browser checkpoint `2e9bff5b5e1050e3dda04eb12d71ecbe6a3fed10`; Phase 4 assessment documented in the current branch.  
**Status:** Provisional evidence-backed scoring complete for confirmed findings; Phase 5 exit gate remains OPEN because Phase 4 manual assessment and several Phase 3 checks remain incomplete.  
**Authorization boundary:** Documentation/planning only. No application interface or business behavior changes.

## 1. Scoring model

Each finding is scored from 1–5 on:

- **Impact (I):** 1 cosmetic; 5 blocks or materially misleads a core workflow.
- **Frequency (F):** 1 rare/limited state; 5 common across daily work. Where telemetry is unavailable, frequency is a reasoned estimate and explicitly marked provisional.
- **Risk (R):** 1 negligible; 5 accessibility, privacy, security or financial-integrity blocker.
- **Effort (E):** 1 small/local; 5 substantial/shared refactor.
- **Regression risk (G):** 1 isolated; 5 touches shared or sensitive interaction paths.

Priority score (0–100) is calculated as:

`(I×25 + F×15 + R×30 + (6−E)×15 + (6−G)×15) ÷ 5`

Risk receives the greatest weight. Lower effort and lower regression risk increase the score. This is a planning aid, not an objective measure of user harm. The score does not override P1/P2 classification where accessibility, security, or financial correctness is involved.

## 2. Deduplicated confirmed findings

| ID | Finding / scope | Class | I | F* | R | E | G | Score | Priority |
|---|---|---:|---:|---:|---:|---:|---:|---:|---|
| A11Y-01 | Workspace drawer has no initial focus and allows Tab/Shift+Tab to escape its modal boundary | Confirmed defect | 4 | 3 | 5 | 2 | 3 | 80 | P1 |
| UX-ERR-01 | Workspace drawer treats HTTP 401/403/404/429/500 responses as ordinary content | Confirmed defect | 4 | 3 | 4 | 2 | 3 | 74 | P1 |
| UX-ERR-02 | Delivery map-cache action can show success for HTTP error JSON | Confirmed defect | 4 | 2 | 5 | 2 | 3 | 77 | P1 |
| A11Y-02 | Part-request table headings have very poor contrast (about 1.12:1 screenshot screening estimate) | Confirmed defect | 4 | 3 | 4 | 1 | 2 | 80 | P1 |
| RWD-01 | Stocktaking page overflows by 18px at 320px viewport | Confirmed defect | 2 | 2 | 2 | 1 | 2 | 55 | P2 |
| RWD-02 | Acquisition-cost page overflows by 11px at 320px viewport | Confirmed defect | 2 | 2 | 2 | 1 | 2 | 55 | P2 |
| VIS-01 | Inconsistent visual language across legacy, workspace and reporting screen families | Improvement opportunity | 2 | 4 | 2 | 4 | 3 | 49 | P2 |

*Frequency estimates are provisional because production analytics/telemetry were not used. Scores are reproducible from the displayed dimensions and formula, subject to those estimates.

### Score interpretation and priority rationale

- **A11Y-02 ranks highest numerically** because the contrast defect is visually obvious, local in scope and comparatively low effort. Its screenshot ratio is only an estimate; formal measurement is still required before acceptance criteria are finalized.
- **A11Y-01 remains P1** despite a slightly lower score because modal semantics without focus containment create a direct keyboard accessibility failure in a shared component.
- **UX-ERR-02 remains P1** because false success in a cache operation misleads staff about an operational action; verify the actual user-facing wording and response contract before implementation.
- **UX-ERR-01 remains P1** because auth, permission, missing-resource, rate-limit and server failures must not be presented as successful drawer content.
- **RWD-01/RWD-02 are P2** because overflow is narrow-width specific and small, with no evidence yet that core actions are inaccessible at larger widths.
- **VIS-01 is P2 improvement work**, not a mandate to make public, print, operational and reporting screens visually identical.

## 3. Unconfirmed observations and evidence gaps — not scored as defects

| ID | Area | Current classification | Evidence needed |
|---|---|---|---|
| RWD-03 | Storage-location table geometry exceeds narrow viewport in a measured state | In review; stacked cards may be the visible presentation | Populate realistic records; verify every field and action at 320/360/390px |
| RWD-04 | Part-request table geometry extends beyond narrow viewport | In review; screenshot fixture was empty | Populate requests and verify rightmost data/action visibility and keyboard access |
| UX-READ-01 | Long public tracking/estimate, audit-history, reports and activity pages | Improvement opportunity | Task-based mobile scroll review with fixed dock and real content density |
| A11Y-03 | Other dialogs/review panels may have focus-order or restoration gaps | Not assessed comprehensively | Keyboard-only walkthrough of quote, bill correction, branch/staff, intake and delivery confirmation |
| A11Y-04 | Site-wide contrast, focus indicators, status colors and screen-reader announcement order | Blocked on human review | Formal contrast tool plus screen-reader review and recorded assistive technology/browser |
| PRINT-01 | Ticket/receipt and report print hierarchy | Not assessed | Browser print preview/PDF inspection; ensure private tokens and sensitive data remain appropriately protected |
| STATE-01 | Activation, password recovery, mail outbox and private evidence error/empty states | Partial/not assessed | Walkthrough invalid/expired/unavailable, unauthorized and server-error states |
| API-STATE-01 | All five API consumers' user-visible failure states | Partial | Complete offline, timeout, malformed, 401/403/404/429/500 matrix and recovery assertion |

No speculative defect has been promoted into the confirmed backlog. In particular, storage and part-request clipping remain unconfirmed until populated data is exercised.

## 4. Shared root causes and proposed work packages

| Work package | Findings | Root cause / change boundary | Candidate affected areas |
|---|---|---|---|
| WP-01 Accessible modal interaction contract | A11Y-01 | Shared drawer lifecycle lacks initial focus and focus containment. Keep dialog semantics; implement and test a complete keyboard focus lifecycle only after approval. | Workspace drawer markup and its owning JavaScript; drawer browser test |
| WP-02 HTTP response contract and failure feedback | UX-ERR-01, UX-ERR-02 | Fetch consumers do not consistently reject non-success HTTP responses before interpreting response bodies. Preserve full-page fallback, authorization behavior and offline map state. | Workspace drawer fetch script; delivery map/cache consumer; interaction tests |
| WP-03 Contrast and table header tokens | A11Y-02 | Legacy part-request table heading foreground/background pairing is insufficiently contrasted. Measure exact rendered colors before selecting tokens. | Part-request page/table styles and any genuinely shared table token |
| WP-04 Narrow viewport shell sizing | RWD-01, RWD-02 | Shared or page-specific navigation/content sizing causes small horizontal overflow at 320px. Determine common selector/root cause before choosing a shared fix. | Stocktaking and acquisition-cost page styles; shared shell only if source confirms |
| WP-05 Visual system foundation | VIS-01 | Multiple visual families lack a documented shared hierarchy/token contract. Establish semantics and permitted context variants; avoid indiscriminate restyling. | Shared shell, tokens, forms, buttons, tables, alerts, badges; public/print/report contexts retain justified variants |

## 5. Security, financial and EDP scope guardrails

Any future approved work must preserve:
- Server-side authentication, role/capability, branch and resource authorization; hiding a UI control is never a security boundary.
- CSRF validation, method checks, server-side validation, stale-record/version checks and transactional audit behavior.
- Payment idempotency, bill correction/void controls, maker-checker independence and ledger semantics.
- Inventory movement, transfer, stocktake, custody and repair lifecycle invariants.
- Private evidence access and customer privacy boundaries.
- Existing ordinary PHP GET/POST fallback wherever practical; no JS-only critical path.
- No new cash drawer close, partial repair-part returns, CRM, notifications, offline transaction capability, new report family or other scope expansion without separate approval.
- No framework migration or Bootstrap/HTMX/Alpine dependency adoption without a documented need and compatibility review.

## 6. Phase 5 exit decision

**Phase 5 remains OPEN.** The seven confirmed findings are deduplicated and provisionally scored. The following prerequisites remain:
1. Phase 4 human screen-reader and formal contrast checks must either be completed or explicitly accepted as outstanding by the owner.
2. Populate storage-location and part-request fixtures to resolve RWD-03/RWD-04.
3. Confirm the exact map-cache HTTP error message and request/response contract from current source before acceptance criteria are frozen.
4. Complete keyboard review of remaining consequential dialogs and print/private-evidence state review.
5. Re-score if new evidence changes frequency, impact, effort or regression risk.

The present ranking is a defensible working backlog, not final implementation authorization. Phase 6 may prepare a traceable redesign matrix using these provisional findings, but must preserve uncertainty labels and carry all unresolved evidence gaps forward. Phase 7 owner approval remains mandatory. No GUI implementation has begun.


## 7. Evidence-baseline reconciliation — 2026-12-05

The original scoring table used an earlier Phase 3 checkpoint and must not be treated as the current active defect list. Phase 3/4 addenda and the 35-route matrix provide newer evidence. The following supersedes the earlier active status:

### 7.1 Earlier findings removed from active confirmed backlog

| Earlier ID | Earlier finding | Current checkpoint evidence | Updated disposition |
|---|---|---|---|
| A11Y-01 | Drawer initial focus/focus trap failure | Current test confirms initial focus inside, Tab/Shift+Tab contained, Escape/close restore focus. | Not reproduced; keep as regression test only. |
| UX-ERR-01 | Drawer non-2xx responses shown as ordinary content | Offline, timeout, malformed and HTTP 401/403/404/429/500 all fall back to full page. | Not reproduced; keep as regression test only. |
| UX-ERR-02 | Map cache HTTP error could show false success | Eight network/error scenarios show expected failure and `falseSuccess=false`. | Not reproduced; keep as regression test only. |
| A11Y-02 | Part-request table heading contrast around 1.12:1 | Current explicit header pairing is approximately 17.02:1. | Superseded; no longer active. |
| RWD-01 | Stocktaking page overflow at 320px | Current six-width sweep reports no document overflow. | Not reproduced at current checkpoint. |
| RWD-02 | Acquisition-cost page overflow at 320px | Current six-width sweep reports no document overflow. | Not reproduced at current checkpoint. |

No implementation fix is claimed for these six items by this Phase 3/4 audit work. The current source and browser tests simply no longer reproduce the old observations.

### 7.2 Updated active findings and provisional scores

The same scoring formula in section 1 is retained. Frequency and effort remain provisional estimates pending production telemetry and approved implementation discovery.

| ID | Finding / scope | Class | I | F* | R | E | G | Score | Priority |
|---|---|---:|---:|---:|---:|---:|---:|---:|---|
| A11Y-05 | Staff-page links use `#fde68a` on `#fffbeb` (about 1.20:1) | Confirmed contrast defect | 4 | 4 | 4 | 2 | 2 | 80 | P1 |
| A11Y-06 | Part-request success notice inherits `#1c0d02` on `#25493e` (about 1.90:1) | Confirmed contrast defect | 3 | 3 | 4 | 1 | 2 | 75 | P1 |
| F3-RWD-001 | Storage-location mobile cards have no visible replacement field labels | Confirmed usability/accessibility defect | 3 | 3 | 3 | 2 | 2 | 66 | P2 |
| PRINT-01 | Staff report print output retains navigation and splits report/table content across three pages | Confirmed print defect | 3 | 3 | 3 | 2 | 3 | 63 | P2 |
| F3-RWD-002 | Part-request list needs horizontal scroll at 320/390px; focused action is reachable after auto-scroll | Improvement opportunity | 2 | 3 | 2 | 2 | 2 | 55 | P2 |
| PRINT-02 | Ticket receipt puts accessories/signed terms alone on a mostly blank second page | Improvement opportunity | 2 | 2 | 2 | 2 | 2 | 52 | P2 |
| VIS-01 | Multiple visual languages across legacy, workspace and reporting screen families | Improvement opportunity | 2 | 4 | 2 | 4 | 3 | 49 | P2 |

*Frequency estimates are provisional. Contrast calculations use current CSS token values and WCAG relative luminance; a formal whole-site contrast audit is still required. The two print findings are based on actual generated PDFs manually rendered and inspected.

### 7.3 Remaining unscored evidence gaps

The following remain open and must not be promoted to confirmed defects without evidence:
- Human-operated keyboard-only and screen-reader review (NVDA/Firefox or Chrome; VoiceOver/Safari).
- Formal contrast measurement across all screen families, themes, focus indicators and status colors.
- Full valid-resource browser journeys for acquisition-cost decisions, inventory actions, stocktaking decisions, parts-transfer dispatch/receipt/loss, valid stock-evidence download and reset-password valid/expired tokens.
- Additional offline/timeout/malformed/API-error handling for tracking, intake and report consumers beyond the tested drawer and map consumers.
- Empty/populated/error/stale screenshots for the remaining route families identified in the Phase 3 matrix.

### 7.4 Updated Phase 5 decision

**Phase 5 remains OPEN.** The earlier seven-row scoring table is superseded by the active list above. Phase 4 human assistive-technology and formal contrast checks, plus the remaining Phase 3 role/state walkthroughs, must be completed or explicitly accepted as outstanding by the owner before this backlog is frozen. No GUI implementation is authorized; Phase 7 approval remains mandatory.

---

## Section: gui-audit-phase-6-redesign-matrix-2026-12-05.md

# GUI Audit Phase 6 — Provisional Screen-by-Screen Redesign Plan

**Branch:** `integrity-review-2026-12-04`  
**Planning date:** 2026-12-05  
**Evidence baseline:** Phase 3 browser checkpoint `2e9bff5b5e1050e3dda04eb12d71ecbe6a3fed10`; Phase 4 assessment and Phase 5 provisional scoring documents.  
**Status:** Provisional planning draft; Phase 6 exit gate OPEN pending closure/owner disposition of Phase 3–5 evidence gaps.  
**Authorization boundary:** This is not implementation approval. No GUI source, CSS, JavaScript, dependencies, workflows, or business behavior are changed.

## 1. Planning rules

- Preserve PHP server-rendered pages and ordinary GET/POST behavior as the default.
- Change only evidence-backed problems. Unconfirmed items remain investigation tasks, not commitments to redesign.
- Preserve server-side authentication, role/capability, branch/resource authorization, CSRF, validation, stale-record checks, transactions and audit behavior.
- No React/Vue SPA migration. Bootstrap 5.3, HTMX and Alpine.js remain unapproved; no dependency is assumed in this plan.
- Do not add new business capabilities, reports, cash-close workflow, partial repair-part returns, CRM, external notifications or offline transactions.
- Every implementation batch must have focused PHP/service/security/browser regression tests, keyboard checks and before/after screenshots.
- Phase 7 owner approval must name the specific approved batches. No implementation before that approval.

## 2. Prioritized implementation work packages

| Order | Package | Finding IDs | Proposed scope | Priority | Effort | Dependencies / regression risk |
|---|---|---|---|---|---|---|
| 1 | WP-01 Drawer accessibility contract | A11Y-01 | Set sensible initial focus; contain forward/reverse keyboard traversal while modal; preserve Escape/close restoration; handle no-focusable-content and dynamically loaded content. | P1 | M | Shared component; high regression risk. Test keyboard, screen reader, focus restoration, fallback and every drawer entry point. |
| 2 | WP-02 Fetch response/error contract | UX-ERR-01, UX-ERR-02 | Reject non-2xx responses before parsing/rendering success payloads; distinguish auth/permission/not-found/rate-limit/server failures; retain offline fallback and map offline grid. | P1 | M | Shared async consumers; high regression risk. Verify 401/403/404/429/500, malformed, timeout, offline, valid empty and valid success. |
| 3 | WP-03 Accessible part-request table contrast | A11Y-02 | Measure exact computed foreground/background pairs and update only the necessary semantic table-header tokens/styles; ensure status is not color-only. | P1 | S | Low-to-medium risk; validate all states, themes, hover/focus and text sizes with contrast tooling. |
| 4 | WP-04 320px layout correction | RWD-01, RWD-02 | Identify common root cause before editing; constrain shell/menu sizing and allow appropriate wrapping without hiding controls or data. | P2 | S–M | Could be shared navigation CSS; test 320/360/390/768/1024/1440, zoom and keyboard access. |
| 5 | WP-05 Visual-system foundations | VIS-01 | Define semantic typography, spacing, surface, border, button, form, table, alert and status tokens; preserve justified public, print and reporting variants. | P2 | L | Broad shared CSS impact; do only after WP-01–04 and owner approves a scoped batch. |
| 6 | WP-06 Data-heavy screen follow-up | RWD-03, RWD-04, UX-READ-01 | Only if populated fixture/manual review confirms clipping, hidden actions or task-flow friction; prefer responsive cards/labels or contained table scrolling with clear affordance. | Conditional P2 | M | Evidence dependency: populated storage/part-request data and fixed-dock scroll review. |
| 7 | WP-07 Remaining accessibility and state parity | A11Y-03/04, STATE-01, API-STATE-01, PRINT-01 | Remediate only confirmed gaps after human screen-reader, contrast, print and error-state reviews. | Conditional P1/P2 | M–L | Human assessment and exact route-state inventory required. |

Effort is relative (S small, M medium, L large). Regression risk is not a separate ranking here; it is stated in package dependencies and must be assessed per change set before implementation.

## 3. Screen-by-screen redesign matrix

“Target” describes the desired behavior only where supported. “Audit only” means there is not enough evidence to prescribe a change yet.

### Public screens

| Screen | Current evidence / issue | Classification | Target technique / behavior | Affected source area | Priority / effort | Acceptance and regression tests |
|---|---|---|---|---|---|---|
| `index.php` | Mobile navigation, no-JS and reduced-motion paths have automated coverage; no confirmed defect | Audit only | Retain server-rendered page; assess heading hierarchy, accessible navigation and media weight before proposing changes | `index.php`, consuming CSS/JS/assets | P3 / TBD | Keyboard and screen-reader walkthrough; 320–1440 screenshots; no-JS and reduced-motion regression |
| `learn.php` | Public learning route; full human long-form review incomplete | Audit only | Readable semantic long-form hierarchy and responsive examples only if evidence supports | `learn.php`, learning styles/assets | P3 / TBD | Heading/landmark review, zoom/reflow and keyboard checks |
| `track.php` | Main customer tracking flows tested; long mobile estimate/tracking layouts observed | Improvement opportunity | Preserve customer privacy and existing workflow; consider clearer progress hierarchy and manageable long-page sections only after task review | `track.php`, relevant public templates/styles/scripts | P1/P2 / TBD | Customer journey, token/PIN privacy, 320/390/768/1440, no-JS fallback and screen-reader announcement tests |

### Staff/admin screens

| Screen | Current evidence / issue | Classification | Target technique / behavior | Affected source area | Priority / effort | Acceptance and regression tests |
|---|---|---|---|---|---|---|
| `admin/acquisition_costs.php` | Confirmed 11px document overflow at 320px | Confirmed defect RWD-02 | Correct narrow shell/menu sizing; preserve currency, review state and all actions | Route markup and associated page/shared shell CSS | P2 / S–M | No unintended overflow at 320/360/390/768/1024/1440; populated table, keyboard and form regression |
| `admin/activate.php` | Visual states not fully assessed | Audit only | No redesign until invalid/expired/used token states and form semantics reviewed | Route/template/styles | P2 / TBD | Valid/invalid/expired token, labels, focus, errors and no sensitive token leakage |
| `admin/activity.php` | Responsive/no-JS tests; long history/fixed dock review outstanding | Improvement opportunity | Preserve read-state action; improve scan hierarchy only if scroll/task review supports | Route, activity template, shared dock styles | P2 / TBD | Pagination/filter, mark-read authorization, keyboard, fixed dock and long-list tests |
| `admin/audit-history.php` | Filters/mobile screenshots; long dense history needs human review | Improvement opportunity | Keep audit detail read-only and traceable; improve table scanning/detail disclosure only if measured | Route, audit templates, report/table styles | P1/P2 / TBD | Branch filters, event detail, pagination, keyboard and private-data regression |
| `admin/branches.php` | Branch governance journey tested; dialog focus coverage incomplete | Audit only | Preserve explicit governance warnings and existing mutation flow; review dialogs under WP-01 pattern if shared | Route, branch templates, shared dialog scripts | P2 / TBD | Role/capability, stale version, branch assignment, focus and CSRF regression |
| `admin/cash-exceptions.php` | Financial maker-checker visual states not fully assessed | Audit only | Clear requested/approved/rejected and reason hierarchy; no change to approval semantics | Route, cash-exception templates/styles | P1 / TBD | Maker-checker separation, audit atomicity, reason attribution and keyboard tests |
| `admin/cash.php` | Cashier workflow and narrow responsive paths tested; full exception-state review incomplete | Improvement opportunity | Keep balance/payment/correction states unambiguous; no new financial workflow | Route, cashier/payment templates and shared forms | P1 / TBD | Payment idempotency, stale version, void/reissue, COD and maker-checker regression |
| `admin/customer-interactions.php` | Conversation flow and responsive tests; screen-reader order incomplete | Audit only | Distinguish customer/staff authorship and request state without adding CRM scope | Route, conversation templates/styles | P1/P2 / TBD | Customer privacy, reply authorization, safe text rendering, 320–1440 and screen-reader test |
| `admin/dashboard.php` | Role dashboard browser journeys and screenshots; no confirmed defect from this pass | Improvement opportunity | Define task-first KPI/queue hierarchy with metric definitions; do not invent KPIs or actions | Route, dashboard templates, workspace CSS | P1 / M | Per-role content authorization, KPI source reconciliation, mobile navigation and screenshot tests |
| `admin/deliveries.php` | Responsive and COD journeys tested; map-cache HTTP false-success defect | Confirmed defect UX-ERR-02 | WP-02 error contract; keep offline map/grid available and distinguish zero new tiles from failed request | Route, delivery map/cache JS, API consumer UI | P1 / M | Offline/timeout/malformed/401/403/404/429/500 and valid zero/success assertions; COD regression |
| `admin/device.php` | Drawer focus and HTTP error defects confirmed | Confirmed defects A11Y-01, UX-ERR-01 | WP-01 focus lifecycle and WP-02 response handling; keep full-page fallback and server authorization | Route, drawer template, drawer JavaScript and styles | P1 / M | Tab/Shift+Tab containment, initial focus, Escape/close restoration, every HTTP/network scenario and resource authorization |
| `admin/forgot_password.php` | Security/route coverage exists; visual states incomplete | Audit only | Maintain generic privacy-preserving response and clear form semantics | Route, authentication templates/styles | P2 / TBD | Response equivalence, rate limit, CSRF, labels and screen-reader checks |
| `admin/intake_create.php` | Intake and no-JS flows tested; all upload error states not covered | Improvement opportunity | Preserve server form path; group device/customer/evidence fields and explain validation only where usability review supports | Route, intake templates, evidence controls/styles | P1 / TBD | CSRF, branch scope, validation, upload errors, duplicate submit and no-JS regression |
| `admin/intake_evidence.php` | Private evidence visual/error states incomplete | Audit only | Clear unavailable/private evidence states without exposing URLs or metadata | Route and evidence view templates/styles | P1 / TBD | Cross-branch/private evidence denial, file unavailable, safe download and screen-reader review |
| `admin/intake_issue.php` | Issue workflow tested; focus/warning hierarchy needs review | Improvement opportunity | Clear review-before-issue hierarchy; no change to issuance requirements | Route, issuance/review templates | P1 / TBD | Stale draft, branch/location scope, evidence warnings, audit rollback and keyboard tests |
| `admin/inventory.php` | Six-width audit; stacked mobile cards retain key quantities | No defect confirmed in tested states | Retain existing card pattern; improve only if populated-record task review reveals ambiguity | Route, inventory templates/styles | P1 / TBD | On-hand/reserved/available semantics, branch filters, movements and 320–1440 regression |
| `admin/learning.php` | Six-width/no-JS route check; no overflow confirmed | Audit only | Keep simple server-rendered help layout; no new content scope | Route and learning styles | P3 / TBD | No-JS, heading hierarchy, zoom/reflow and role navigation |
| `admin/locations.php` | Narrow table geometry extends beyond viewport in measured state; stacked-card screenshot; fixture needs population | Unconfirmed RWD-03 | No change until populated rows prove clipping; if confirmed, preserve every field/action in card or clearly labelled scroll region | Route, location table templates/styles | Conditional P2 / TBD | Populated long values, actions, keyboard, branch scope and 320–390px checks |
| `admin/login.php` | Authentication tests exist; human visual/form review incomplete | Audit only | Focused accessible authentication form; preserve throttling and generic error boundaries | Route and authentication styles | P1 / TBD | Keyboard, password manager, labels, throttle, CSRF and generic failure tests |
| `admin/logout.php` | POST action, not ordinarily a standalone screen | Not applicable as screen | Keep as state-changing action with CSRF; assess rendered error only if present | Route handler/form consumer | P2 / no GUI work | POST-only, CSRF and session invalidation tests |
| `admin/mail_outbox.php` | Visual and responsive walkthrough not established | Audit only | Minimize sensitive message content; use clear delivery state and controlled detail disclosure if needed | Route, mail templates/styles | P2 / TBD | Role access, privacy, long body, empty/error and keyboard checks |
| `admin/part_requests.php` | Confirmed poor header contrast; populated row clipping unverified | Confirmed A11Y-02; RWD-04 unconfirmed | WP-03 exact contrast correction; assess populated responsive table before any layout change | Route, part-request table markup/styles | P1 / S for contrast; conditional P2 / TBD for layout | Formal contrast measurements, all states, populated 320–390px table/action visibility and request authorization |
| `admin/parts_transfers.php` | Six-width audit; stacked mobile cards retain key information | No defect confirmed in tested states | Retain responsive cards; improve only on demonstrated content/action ambiguity | Route, transfer templates/styles | P1 / TBD | Branch scope, source/destination, partial receipt rules, audit and mobile regression |
| `admin/quote.php` | Quote journey and screenshots; all focus/stale/error states incomplete | Audit only | Preserve revision identity, totals and customer decision states; apply shared accessible dialog pattern only where actually used | Route, quote templates/scripts/styles | P1 / TBD | Stale revision, calculation, customer decision, branch scope, keyboard and mobile tests |
| `admin/reports.php` | Six-width/no-JS checks; long mobile pages and report-family parity remain | Improvement opportunity | Clear period/branch disclosure, table alternative for charts, manageable filter hierarchy; no new reports | Route, report templates/styles/scripts | P1 / M | Source-ledger reconciliation, filter URL, pagination, empty/error states, print and accessibility |
| `admin/reset_password.php` | Reset/throttle security tests; visual states incomplete | Audit only | Accessible password form and explicit invalid/expired recovery while preserving generic/security behavior | Route, authentication templates/styles | P2 / TBD | Expired/used token, password policy, throttle, CSRF and focus tests |
| `admin/staff.php` | Staff governance journeys tested; full dialog focus/populated table review incomplete | Audit only | Preserve role/branch assignment visibility and high-impact confirmation; apply shared focus contract only after approval | Route, staff templates and shared dialog | P1 / TBD | No role escalation, branch-scope negative tests, stale version, focus and mobile regression |
| `admin/staff_home.php` | Role-based workspace screenshots and tests; per-role hierarchy review incomplete | Improvement opportunity | Task-first role-specific layout without introducing new permissions or shortcuts | Route, staff-home templates, workspace CSS | P1 / M | Role/capability matrix, direct-route authorization, mobile and no-JS regression |
| `admin/stock_evidence.php` | Private evidence visual/error states incomplete | Audit only | Clear authorized/unavailable states; no public exposure or sensitive URL disclosure | Route and evidence templates/styles | P2 / TBD | Cross-branch denial, unavailable file, safe rendering/download and keyboard review |
| `admin/stocktaking.php` | Confirmed 18px overflow at 320px | Confirmed defect RWD-01 | WP-04 correct narrow sizing; preserve count/reconciliation data and reason entry | Route, stocktake templates and shell/page CSS | P2 / S–M | Six viewport widths, populated discrepancy rows, submit/review/cancel and branch-scope regression |
| `admin/ticket.php` | Receipt/ticket workflow and screenshots; print review incomplete | Audit only | Improve print hierarchy only after PDF/print review; protect customer/private token/PIN information | Route, receipt templates and print CSS | P1 / TBD | Print preview, QR/manual fallback, token/PIN exposure, branch and ticket state |
| `admin/transfers.php` | Lifecycle/service evidence; full visual handoff walkthrough incomplete | Audit only | Clear origin/destination/custody timeline only if screen review identifies ambiguity | Route, custody transfer templates/styles | P1 / TBD | Dispatch/receipt authorization, custody audit, stale state and mobile tests |

### Shared templates, shell and API consumers

| Surface | Current evidence / issue | Target / decision | Affected source area | Priority / acceptance |
|---|---|---|---|---|
| Shared workspace drawer | A11Y-01 and UX-ERR-01 confirmed | WP-01/WP-02; maintain dialog role, fallback and authorization | Drawer markup, JS, CSS, tests | P1; focus and HTTP/network matrix |
| Shared navigation / fixed dock | Mobile navigation tests; dock overlap needs human scroll review | Audit first; only correct proven focus/obstruction issues | Shared navigation templates/styles/scripts | P1/P2 conditional; role/viewport/scroll test |
| 20 included PHP templates | Inventory complete; visual assessment in consuming contexts partial | Reuse semantic components only where repeated patterns are demonstrated | `views/**/*.php` and consumers | Conditional; test each real consuming route |
| Five API interaction surfaces | Phase 2 source map; selected network failure diagnostics | Ensure each consumer exposes pending/error/empty/success states; API authorization remains server-side | `api/*.php` plus consuming scripts | P1/P2 conditional; full response matrix |
| Charts and map surfaces | Reports/delivery covered selectively; assistive alternatives incomplete | Text/table alternative and clear unavailable state where missing | Report and map templates/scripts | Conditional; keyboard, screen-reader and network tests |
| Print/receipt surfaces | Existing receipt/report outputs; no full visual print sign-off | Preserve print-specific hierarchy; no global styling bleed | Receipt/report templates and print styles | Conditional; PDF/print screenshots and privacy tests |

## 4. Sequenced implementation proposal (after approval only)

1. **Batch A — Accessible drawer behavior (WP-01).** Isolate shared drawer lifecycle; add keyboard containment and initial focus; preserve restoration and full-page fallback. Run drawer browser tests plus role/resource authorization tests.
2. **Batch B — HTTP response correctness (WP-02).** Correct non-2xx handling in drawer and map-cache consumer; distinguish failure from valid zero-result success. Run full network matrix and delivery/COD regressions.
3. **Batch C — Contrast and narrow-screen defects (WP-03/WP-04).** Measure colors, correct the part-request header, resolve the actual shared/page-specific 320px overflow source. Run visual comparisons and all six viewport widths.
4. **Batch D — Conditional data-heavy fixes (WP-06).** Only after populated fixtures and manual task review prove defects. Do not redesign working mobile card layouts.
5. **Batch E — Shared visual foundations (WP-05).** Token/component consolidation only with explicit approval; migrate a small representative slice first, then expand after screenshot/accessibility regression.
6. **Batch F — Remaining confirmed accessibility/state issues.** Only after human review supplies reproducible evidence and owner approves the specific scope.

Do not combine multiple high-regression shared changes in one commit. Each batch must pass its own focused tests before the next begins.

## 5. Cross-cutting acceptance contract

Every approved batch must meet all applicable criteria:
- No change to authorization, branch/resource scope, CSRF, workflow-state checks, audit records, financial/inventory semantics or database schema.
- No regression in PHP unit/integration suites and required Integrity CI.
- Keyboard operation and visible focus verified; dialogs have correct initial focus, containment and restoration.
- Contrast measured from actual rendered colors; text/control/focus states meet the project's adopted accessibility target.
- 320, 360, 390, 768, 1024 and 1440 CSS-pixel screenshots reviewed; no unintended horizontal overflow or obscured action.
- JavaScript-enabled and no-JavaScript paths retain expected behavior.
- Offline, timeout, malformed response, HTTP 401/403/404/429/500, empty and success paths show truthful state and recovery.
- Before/after screenshot and exact commit/CI evidence recorded.
- Any unverified manual or deployment requirement remains explicitly outstanding.

## 6. Deferred and rejected scope

- No SPA rewrite or PHP framework migration.
- No dependency addition by default; Bootstrap/HTMX/Alpine require separate compatibility and maintenance justification.
- No new CRM, external messaging, warranty, offline transaction, new report, cash drawer close or partial repair-part return capability.
- No new KPI or workflow action without source-of-truth and EDP-scope approval.
- No changes to production configuration/data, merge or deployment under this audit authorization.

## 7. Phase 6 exit decision

**Phase 6 remains OPEN.** This matrix covers all 35 navigable page candidates, shared presentation surfaces and five API consumers, and ties proposed work to known evidence. However, the plan is provisional because:
1. Phase 3 and Phase 4 still have open route, human accessibility, contrast, populated-table and print evidence.
2. Phase 5 scores use estimated frequency and must be revisited if new evidence changes dimensions.
3. Some routes are marked audit-only and must not receive redesign work without a confirmed problem.
4. Affected source paths are identified at route/component level; exact selectors/template call sites must be confirmed during approved implementation planning.

Phase 7 must present this matrix and its uncertainties to the project owner and record approve/reject/defer decisions per batch. Until then, all GUI implementation remains prohibited.


## 6. Current-evidence reconciliation addendum — 2026-12-05

This section supersedes the earlier Phase 6 package ordering where its source evidence is stale. It remains a planning document only; no interface changes are authorized.

### 6.1 Packages no longer active as confirmed work

- **Earlier WP-01 drawer accessibility:** current browser test passes initial focus, Tab/Shift+Tab containment and Escape/close focus restoration. Retain as regression criteria; do not schedule a fix unless future evidence regresses.
- **Earlier WP-02 drawer/map HTTP handling:** current controlled network matrix passes for offline, timeout, malformed body and HTTP 401/403/404/429/500. Retain regression coverage; no active fix package.
- **Earlier WP-03 part-request header contrast:** current header token pairing is approximately 17.02:1. The earlier 1.12:1 observation is superseded.
- **Earlier WP-04 stocktaking/acquisition page overflow:** current six-width browser sweep does not reproduce either document overflow. Do not schedule a CSS fix without new reproduction.

### 6.2 Updated provisional implementation order (only after Phase 7 approval)

| Order | Work package | Evidence/finding | Proposed scope | Priority | Gate |
|---|---|---|---|---|---|
| 1 | Accessible staff link and status tokens | A11Y-05, A11Y-06 | Correct insufficient text contrast for shared staff links and success notices; use measured semantic token pairs and preserve status meaning. | P1 | Formal contrast review and approved CSS-only scope |
| 2 | Storage-location mobile labels | F3-RWD-001 | Provide explicit visible field labels for Branch, Code, Location, Type and State while retaining semantic table headers. | P2 | Approve markup/CSS change and verify desktop/mobile semantics |
| 3 | Staff report print stylesheet | PRINT-01 | Hide workspace navigation/skip link/filter controls as appropriate; set print-safe colors, page margins and table/section break behavior; preserve report identity and data. | P2 | Approve print-only CSS scope; inspect actual A4 PDFs after change |
| 4 | Part-request responsive table discoverability | F3-RWD-002 | Decide between labelled stacked rows and a clearly signposted horizontal scroll region; do not drop columns or hide actions. | P2 | Human mobile task test and keyboard/screen-reader review |
| 5 | Ticket receipt page-break refinement | PRINT-02 | Keep accessories and signed-terms section with relevant device/receipt content where feasible; avoid mostly blank trailing page. | P2 | Approve print-only CSS/layout scope and inspect PDFs |
| 6 | Visual-system foundations | VIS-01 | Define common semantic tokens and components while retaining justified public, workspace, reporting and print variants. | P2 | Only after scoped owner approval; no framework migration |

No new framework or dependency is proposed. PHP server-rendered routes, ordinary forms, current authorization, CSRF, stale-record and audit behavior remain mandatory invariants.

### 6.3 Open discovery before Phase 7

The following are not yet approved implementation tasks:
- Browser walkthroughs for acquisition-cost decisions, inventory actions, stocktake decisions, parts-transfer dispatch/receipt/loss, valid stock-evidence download and valid/expired reset-password tokens.
- Remaining empty/populated/error/stale states for those route families.
- Human keyboard-only and assistive-technology review with NVDA and VoiceOver.
- Formal whole-site contrast audit.
- Tracking/intake/report network failure tests beyond the drawer and map consumer matrices.

### 6.4 Updated Phase 6 decision

**Phase 6 remains OPEN and provisional.** The current evidence changes the package order substantially: the drawer/map and old overflow/header-contrast work should not be implemented as fixes without a new reproduction. The new link/notice contrast, mobile-label and print findings are candidates for owner approval only. Phase 7 remains the mandatory approval gate.

---

## Section: phase-6-usability-accessibility-review-2026-12-05.md

# Phase 6 — usability, accessibility and responsive workflow review

**Review date:** 5 December 2026 (Philippine time)  
**Branch:** `integrity-review-2026-12-04`  
**Status:** In progress — baseline inventoried; exact-head workflow coverage and remaining staff-screen checks are not yet complete.  
**Scope:** Existing EDP workflows only. No feature expansion, role redesign, deployment, merge or manual UAT.

## Objective

Verify that the existing repair-shop workflows remain understandable and operable across desktop and mobile, including keyboard-only and assistive-technology considerations. Prefer repeatable browser assertions against synthetic fixtures. A passing browser test is not a substitute for human screen-reader or usability review.

## Existing evidence located

| Surface | Existing automated coverage | Evidence boundary |
|---|---|---|
| Public customer tracking | `tests/mvp-accessibility-browser.mjs`, `tests/public-browser.mjs` | Historical focused run 44996725360 passed on code checkpoint 2821057e. Covers skip-link focus, labels/help, touch dimensions, reduced motion, required-field blocking, no-JavaScript behavior and 320/390/768/1440px viewport fit. Not an exact-head run for the current branch. |
| Staff workspace / Front Desk | `tests/mvp-staff-accessibility.mjs` | Present in the staff activity workflow. Checks first-tab skip link, main-landmark focus, mobile More/search/Escape focus restoration, no-JavaScript navigation and 320/390/700px overflow/touch targets. Current exact-head pass has not yet been confirmed. |
| Staff queue and governance | `tests/staff-browser.mjs`, `tests/staff-workspace.php` | Browser coverage includes staff account review flows, validation alert, preservation of form values when backing out, mobile layout and direct-role denial. It is not a full accessibility audit of every staff console. |
| Reports | `tests/reports-browser.mjs` | Tests semantic landmarks/headings, labels, table caption/headers, chart accessible names and keyboard interaction, visible focus, no-JavaScript pagination and 320–1280px widths. Latest recorded exact candidate report-browser run 47366923023 failed on a report fixture expectation (PHP 90.00 expected vs PHP 120.00 rendered); this is a report reconciliation failure, not a demonstrated accessibility defect. |
| Map popup safety | `tests/public-location-map-xss.mjs` | Tests untrusted map labels/timestamps render as text/DOM rather than HTML. This is output-safety evidence, not offline tile failure/recovery evidence. |

The focused accessibility document `mvp-accessibility-review.md` records historical public and staff keyboard/mobile checks, plus a focused contrast check for nine repair-status badges. It explicitly does not claim site-wide WCAG conformance.

The always-on Integrity CI run [47379371261](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47379371261) passed its five integrity jobs on commit `1a1de5c08bc329f71fedec90470f8c8d9a8b87a1`. That workflow is not the full Phase 6 browser/accessibility suite and must not be used as proof that these UI checks passed.

## Phase 6 work plan

1. **Exact-head CI evidence:** run the applicable staff, intake, report, dashboard, public-tracking and responsive browser workflows against the same current candidate SHA. Record each run and job result; do not combine results from unrelated commits.
2. **Staff workflow matrix:** inventory intake, Front Desk/cashier, technician, inventory, courier, Branch Manager and Super Admin critical screens. For each, record route, synthetic role, desktop/mobile viewport, keyboard path, expected focus/labels, validation/error state and no-JavaScript behavior where applicable.
3. **Responsive checks:** assert no unintended horizontal overflow at 320, 360, 390, 430, 768, 1024 and 1440 CSS pixels for the critical screens. Preserve usable table semantics where mobile layouts visually stack rows.
4. **Keyboard and focus:** test skip links, menus, dialogs, dropdowns, search/filter controls, pagination and focus restoration after dismissing dialogs. Detect keyboard traps and controls that cannot be activated without a pointer.
5. **Forms and transaction states:** verify labels and help text, validation messages, preservation of entered values after recoverable errors, duplicate-submit protection, and clear pending/blocked/failed/success/exception feedback. Do not change business rules to make a test pass.
6. **Contrast and zoom:** extend automated contrast assertions only where computed colors are deterministic; inspect 200% text zoom and 400% reflow behavior. Status must not rely on color alone.
7. **Offline map behavior:** verify that map/tile request failure leaves repair, custody and courier workflows usable and presents a clear unavailable state. Do not treat the existing XSS test as evidence for this.
8. **Documentation:** update the accessibility review with exact commit/run references and list human-only checks as unverified.

## Known limitations / not claimed

- No human NVDA, VoiceOver or other screen-reader walk-through is evidenced for the current branch head.
- No site-wide WCAG 2.2 AA or conformance claim is made.
- Human contrast review, 200% zoom/400% reflow review, small-device one-handed use and comprehension testing remain outstanding.
- Existing tests do not yet demonstrate full accessibility coverage for every inventory, courier, intake, technician and management screen.
- Manual UAT remains deferred under the project's manpower constraint; automated coverage is the available engineering evidence, not user acceptance sign-off.
- Offline map/tile degradation still needs a dedicated failure-path check.
- The failed report-browser run must be reconciled separately under Phase 5 / issue #73; do not relabel it as an accessibility pass or failure without inspecting the specific assertion.

## Acceptance gate

Phase 6 remains **open** until applicable browser workflows pass on one exact candidate SHA, the critical staff-screen matrix is covered or explicitly scoped out, and the remaining human-only limitations are documented. No production release or deployment conclusion follows from this milestone.

## Owner authorization and WP-05 implementation reconciliation — 8 December 2026

The 7 December owner decision in docs/owner-decisions-and-gui-overhaul-2026-12-07.md supersedes older statements in this historical audit that Phase 7 approval is still required before any implementation. WP-01 through WP-05 are authorized; WP-06 and WP-07 remain deferred. This authorization does not authorize merge, release or deployment.

### New WP-05 work on the review branch

- Legacy staff links now use a dark, high-contrast foreground on the light dashboard surface; ordinary text links are underlined and button-style links remain button-like.
- Legacy staff controls now share the warm dashboard form surface, dark text, 44px minimum height, consistent radius and visible focus outline.
- Success and validation notices use explicit high-contrast foreground/background pairs.
- The browser audit now compares link colors with the rendered legacy page backgrounds when workspace tokens are absent. This avoids treating a standalone legacy staff page as though it used the themed workspace shell.

Implementation code checkpoint: 38d4f8526035834eb9addd0a8a623d33289d5da5. Documentation update: f49250798a31afc0f3c632a6488de46fef276285.

Exact-head verification is pending for the Chrome MVP dashboard, required integrity, PHP shop workflow and staff activity workflows. Do not close WP-05 until those runs finish successfully and the resulting screenshots/metrics are reconciled. Automated tests are not human usability or WCAG conformance evidence.

### Explicitly outside the current authorization

Storage-location mobile field-label redesign, report/ticket print page-break refinements and further data-heavy screen restructuring remain deferred with WP-06/WP-07. The prior findings remain documented and are not claimed fixed. Human UAT/accessibility sessions remain owner-waived/deferred, not passed. Online deployment remains postponed indefinitely.

### WP-01–WP-05 automated implementation closeout — 8 December 2026

Approved WP-01 through WP-05 implementation is complete for the localhost demo scope on code checkpoint 38d4f8526035834eb9addd0a8a623d33289d5da5.

Verification evidence:
- Chrome MVP dashboard usability regression run 47978625825: all six jobs passed.
- Required integrity gate run 47978625957: all five jobs passed, including the rerun migration/idempotency/recovery regression.
- Staff activity isolation run 47978626005: all four jobs passed.
- PHP shop workflow run 47978625943: payment/pickup PHP and Chrome walkthrough plus screenshot-capture steps passed.

WP-01 drawer focus and WP-02 network/error behavior were preserved and passed their controlled browser regression matrix; no unnecessary rewrite was made. WP-03 contrast, WP-04 narrow-screen and WP-05 staff visual-consistency changes passed the exact-code Chrome suite. The 8 December follow-up fixed the low-contrast standalone part-request links and standardized legacy staff form controls, focus indicators, success notices and validation feedback.

**Closeout boundary:** WP-01–WP-05 implementation and automated regression are closed. This does not close the entire GUI audit or imply human acceptance. Human UAT/accessibility review remains owner-waived/deferred, not passed; automated tests do not establish WCAG conformance. WP-06/WP-07 findings—including storage-location mobile labels, report/ticket print refinements and further data-heavy-screen work—remain deferred. Online deployment remains postponed indefinitely. PR #66 remains draft/unmerged.


## WP-06/WP-07 owner approval and implementation update — 8 December 2026

The owner approved both deferred packages on 8 December 2026; the decision is recorded in PR #66 comment 7504800439. This supersedes the earlier statement that WP-06/WP-07 remain deferred. Approval does not authorize merge, release or deployment.

### WP-06 — Storage-location mobile labels

`views/staff/locations.php` now supplies explicit Branch, Code, Location, Type and State data labels on the table cells. `css/staff.css` exposes those labels on narrow screens while retaining the actual table header semantics and desktop presentation. `tests/phase3-screen-audit-browser.mjs` now checks all five labels at mobile widths. The storage-location form and server-side behavior are unchanged.

### WP-07 — Report and ticket/receipt printing

`css/reports.css` now provides A4 print margins, hides workspace navigation/filter/pagination controls, preserves report content and repeats daily table headers. `css/issuance.css` now provides print-safe ticket/receipt surfaces, device-detail layout, page-break handling and QR retention while excluding screen-only actions. Report browser tests assert print-only visibility and repeated headers; ticket QR browser tests generate a PDF and assert the output is non-empty while preserving the separate PIN invariant.

**Status:** implementation edits and regression-test changes are committed; exact-head CI, screenshot/PDF artifact inspection and final closeout remain pending. A non-empty PDF is not proof of optimal visual pagination. Human print review/accessibility review remains waived/deferred, not passed; no WCAG conformance claim is made. Online deployment remains postponed indefinitely and PR #66 remains draft/unmerged.


## WP-06/WP-07 automated verification closeout — 8 December 2026

Latest implementation checkpoint: `3cbda8711c9130d800307247048eb444c5060439`.

- [Required Integrity CI run 47981688017](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47981688017): all five jobs passed on the WP-06/WP-07 implementation checkpoint.
- [Staff activity isolation run 47981688021](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47981688021): all four jobs passed on the exact latest SHA above. This includes the receipt-print browser test after correcting its assertion to cover every screen-only evidence link.
- Report browser acceptance run [47979910863](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47979910863) passed after the report test syntax correction.
- The staff-activity run published six non-expired screenshot/evidence artifacts, including intake, cross-role, staff-governance and password-reset browser evidence. Artifacts are temporary and expire 15 December 2026.

**WP-06 and WP-07 implementation and automated verification are closed.** PDF generation assertions establish that a non-empty PDF was produced; they do not establish that every page break or print layout is visually optimal. Human print preview, human UAT and manual accessibility review remain owner-waived/deferred, not passed. No WCAG conformance claim is made.

PR #66 remains draft, open and unmerged. Localhost remains the only intended demo target. No release, merge or deployment was performed or authorized.
