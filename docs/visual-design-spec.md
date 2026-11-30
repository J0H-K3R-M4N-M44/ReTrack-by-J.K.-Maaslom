# RepairTrack reusable visual design specification

**Working branch:** `MVP-Visual-System-2026-11-30`  
**Base:** `cc62415b6528d9c2e0b27e0bd2b9465e58b8a254`  
**Purpose:** Reusable UI rules for later, small visual implementation batches.  
**Status:** Proposed design specification; pending review and approval before application CSS changes.

## 1. Product character

RepairTrack should feel like a dependable repair-workshop operations tool: clear, modern, calm under pressure, and recognizable through its warm amber identity. The interface must prioritize the next useful action and the facts needed to complete it.

Design priorities, in order:

1. Correct information and actions remain visible.
2. Role-specific tasks are easy to find.
3. Status, ownership, location, estimate and payment meaning are unambiguous.
4. The layout is responsive and accessible.
5. Motion and visual polish reinforce—not compete with—the work.

## 2. Visual foundation

### 2.1 Theme tokens

Use CSS custom properties rather than hard-coded per-component colors. The current theme values below are copied from the current shared workspace stylesheet and form the baseline.

| Token | Ember / current default | Tide | Linen |
|---|---|---|---|
| `--rt-bg` | `#fffbeb` | `#0b0f1a` | `#f4f2ed` |
| `--rt-panel` | `#fef3c7` | `#121828` | `#fffefa` |
| `--rt-glass` | `rgb(254 243 199 / .96)` | `rgb(18 24 40 / .8)` | `rgb(255 254 250 / .96)` |
| `--rt-text` | `#1c0d02` | `#eaf0ff` | `#242b33` |
| `--rt-muted` | `#5b3215` | `#b9c5dd` | `#59636e` |
| `--rt-accent` | `#a16207` | `#7fa6ff` | `#49677f` |
| `--rt-line` | `#b7791f` | `#52627c` | `#c8cdd1` |
| `--rt-soft` | `#fde68a` | `#202c41` | `#e9edf0` |

Ember remains the warm amber default, Tide the dark blue theme, and Linen is now a restrained neutral light theme. Shared staff-workspace overrides use these tokens for shell, form, table, queue, board, intake, cashier and summary surfaces. The current appearance defaults are system theme, glass surface, comfortable density, and automatic rail width; the JavaScript maps system to Ember for light OS preference and Tide for dark OS preference.

### 2.2 Semantic status colors

Preserve the established meanings:

| Repair state | Semantic hue |
|---|---|
| Received | Blue |
| Diagnosing | Amber |
| Awaiting parts | Orange |
| In repair | Purple |
| Ready for pickup | Green |
| Out for delivery | Teal |
| Completed / Delivered | Gray |

A status must always include its text label. Never use color alone to communicate a repair state. Do not change underlying status names or workflow transitions as part of visual work.

### 2.3 Typography

**Current staff-workspace implementation:** `.rt-layout` uses a system sans-serif stack (Inter when already installed, otherwise platform UI fonts) and a system monospace stack for code-like values. This is scoped to staff views; public pages and legacy views outside `.rt-layout` retain their existing global stack.

No external font is downloaded. The global typography has not been replaced.

Typography rules:
- Use clear hierarchy rather than excessive font sizes or weights.
- Use tabular numerals for totals, counts and timestamps.
- Keep labels concise and explicit.
- Do not use all-caps for long labels or customer instructions.
- Maintain readable line length for paragraphs and notes.

## 3. Layout and spacing

### 3.1 Existing shared workspace geometry

- Desktop sidebar: 264px; collapsed rail: 76px.
- Sticky top bar: approximately 64px.
- Main content maximum width: 1500px.
- Mobile breakpoint: 767px; desktop rail starts at 768px.
- Mobile dock: four equal navigation slots, with safe-area padding.
- Standard interactive target minimum: 44px where applicable.

Keep the fixed mobile navigation and ensure content reserves enough bottom space so the dock never covers the final action or record.

### 3.2 Spacing and shape

Use the existing 4px-based scale: 4, 8, 12, 16, 24, 32 and 48px.

Use the existing radius family as the starting point: 4px for compact controls, 8px for standard controls and 12px for larger panels. Larger 16–18px radii should be limited to major containers where already established; do not round every element.

### 3.3 Page composition

- Every operational page has one clear page title and one primary task.
- Keep one primary list per view. A board may be an alternate view of the same records, not a duplicate competing list.
- Use overview cards for a small number of high-value counts and summaries.
- Use bento layouts only when the summaries are independent and scannable.
- Keep filters near the list they control.
- Keep actions adjacent to the record or workflow stage they affect.
- Preserve table headers, search, pagination, empty states, status legends and drill-down actions.
- At narrow widths, use labelled record cards where they improve reading; do not hide essential columns without an equivalent accessible presentation.

## 4. Surface and depth

The existing appearance setting supports glass and solid surfaces.

- **Solid:** default choice for data tables, work queues, forms, cards containing financial data and dense operational content.
- **Glass:** use selectively for sticky navigation, popovers and overlays where layering is useful.
- Avoid blur behind large blocks of text or data.
- Do not put glass effects on every card.
- Use subtle borders before shadows to establish grouping.
- Keep shadow direction and softness consistent.
- Respect `prefers-reduced-transparency`; provide a solid fallback.

## 5. Motion and transitions

Motion must communicate hierarchy, state change or interaction feedback. It must not delay routine work.

| Interaction | Proposed treatment | Target duration |
|---|---|---:|
| Button hover / press | Small color, border or 1–2px elevation response | 120–180ms |
| Card hover | Subtle border/shadow change; no large lift | 150–200ms |
| Dropdown / popover | Opacity + small translate/scale | 150–200ms |
| Modal entrance | Backdrop fade + restrained scale | 160–220ms |
| Sidebar collapse | Width and label opacity transition | 180–240ms |
| Status update | Brief highlight/fade; never obscure new status | 180–240ms |
| Chart reveal | Short, non-blocking reveal; preserve tooltip access | 200–260ms |

Rules:
- Prefer opacity and transform over animating layout dimensions.
- Avoid long page-transition curtains, scroll-jacking, parallax, looping decorative motion, and bouncing controls.
- Never make an action depend on an animation finishing.
- Keep loading indicators subtle and provide a useful textual loading state.
- Honor `prefers-reduced-motion: reduce` by removing non-essential motion and smooth scrolling.
- Motion timing is a proposal; existing behavior should not be changed until the relevant screen is approved and tested.

## 6. Screen-specific direction

### 6.1 Public landing page
- Editorial, confident, and customer-facing.
- Use a strong headline, concise explanation, clear tracking call-to-action and credible repair-service imagery.
- Keep the existing MP4 hero asset if it remains appropriate and performant.
- A fixed video background while the page scrolls is a proposed behavior, not an assumption about the current implementation. Check mobile performance, reduced-motion, bandwidth and content contrast before considering it.
- Do not make the landing page resemble the staff dashboard.

### 6.2 Customer tracking
- Calm and reassuring, with the Ticket Code lookup as the primary entry task.
- Keep each device's status, location/custody, estimate, next step and public history clearly associated with that device.
- Distinguish estimate from bill, payment and amount due.
- Explain that status updates are recorded updates, not live GPS.
- Do not imply digital payment, live ETA or unsupported customer capabilities.
- Use clear, low-friction forms and visible privacy guidance.

### 6.3 Admin
- Operational overview first: branch context, repair counts, financial summaries and meaningful trends.
- Keep chart labels, date ranges, tooltips and exact values available.
- Separate high-level metrics from the detailed records and history used to investigate them.
- Avoid decorative dashboards with many low-value cards.

### 6.4 Manager and intake
- Emphasize intake, drafts, queue, customer decisions, parts waits and ready-for-pickup work.
- Keep customer/device details and next actions together.
- Preserve review-before-issue and confirmation steps for consequential actions.

### 6.5 Technician
- Emphasize assigned workload, current repair stage, repair-start time, parts/customer waits and action reporting.
- Make the next permitted action obvious without suggesting permissions the role does not have.
- Keep device history and technical details readable.

### 6.6 Cashier
- Transaction-focused and calm.
- Make Ticket Code / bill lookup, amount, payment method, receipt, void/reissue and handover state easy to distinguish.
- Do not add digital payment visuals or unsupported payment methods.
- Use clear confirmation dialogs for money and custody changes.

### 6.7 Courier
- Emphasize assigned handovers, destination, device identity, custody state and transfer history.
- Keep action confirmation and location details explicit.

## 7. Interaction patterns

- Buttons: one visually dominant primary action per decision area; secondary actions are quieter; destructive actions are clearly identified and confirmed.
- Forms: visible labels, short helper text, required/optional distinction, field-level errors and preserved server-side validation.
- Dialogs: descriptive title, consequence summary, clear cancel and confirm actions, keyboard focus entry and restoration.
- Tables: aligned headers/cells, numeric values right-aligned, tabular numerals, clear empty/loading/error states, and pagination when needed.
- Search: keep query and result count visible; do not silently discard filters.
- Tooltips: supplementary only; never the sole source of an action label or required information.
- Toasts: concise confirmation or failure; persistent history remains available for important operations.
- Status board: clear lane heading, count, status label and readable card ordering; no color-only meaning.

## 8. Accessibility and responsive acceptance

Visual work must preserve the existing accessibility baseline and be checked at:

- 1440px desktop
- 1024px small desktop
- 768px tablet boundary
- 390px typical phone
- 320px narrow phone

For each affected screen, verify:
- no page-level horizontal overflow;
- all actions reachable by keyboard;
- visible focus and logical focus order;
- dialogs return focus to their trigger;
- touch targets remain comfortably reachable;
- text wraps without clipping or overlap;
- 200% text zoom and reflow are usable;
- status meaning is not color-only;
- reduced motion and reduced transparency are respected;
- contrast is checked for each theme and state;
- mobile dock does not cover content or actions.

Automated browser screenshots and contrast calculations are evidence, not a substitute for human screen-reader and usability review. Do not claim full WCAG conformance from automated checks alone.

## 9. Implementation sequence

Implement only after the direction is approved. Keep each batch small and independently testable.

1. **Foundation audit:** compare actual components against this spec; resolve the Ember/Linen token ambiguity and typography decision before changing global styles.
2. **Shared shell:** header, sidebar, mobile dock, page title and spacing consistency.
3. **Shared controls:** buttons, forms, badges, cards, tables, pagination and empty states.
4. **Dialogs and motion:** apply transition patterns to existing interactions without changing actions or permissions.
5. **Role-specific pages:** admin, manager/intake, technician, cashier and courier.
6. **Public pages:** landing and tracking portal, with performance and reduced-motion checks.
7. **Regression and screenshot review:** run affected PHP and browser suites and inspect each screenshot at target widths.

## 10. Non-negotiable boundaries

- Do not edit the pinned UAT source or UAT branch.
- Do not merge or deploy without explicit approval.
- Do not change database schema, business rules, role permissions, financial records, inventory, device custody or customer privacy as part of visual work.
- Do not introduce a new framework, component library runtime or build pipeline for styling convenience.
- Do not replace real views with static mockups or floating demo islands.
- Do not remove existing controls, filters, history, tables or role-specific functions to make screenshots look cleaner.
- Keep the implementation student-readable and maintainable in the existing PHP/CSS structure.

## 11. Baseline implementation audit

The following observations were checked against the current stylesheet and appearance script on this branch. They are implementation risks to address in small batches, not permission to change the design yet.

| Area | Current source observation | Design implication |
|---|---|---|
| Global typography | `css/base.css` sets Georgia / Times New Roman globally. | The sans-serif direction remains a proposal. Compare representative screens before changing the global stack. |
| Staff shell | `css/workspace-design.css` already supplies theme tokens, fixed desktop sidebar, sticky top bar, responsive mobile dock, solid/glass surface settings and reduced-motion/transparency fallbacks. | Refine this shared shell rather than introducing a second navigation or token layer. |
| Theme differentiation | `css/workspace-design.css` declares the same light palette for Ember and Linen; `js/workspace-design.js` maps system preference to Ember. | Do not advertise Ember and Linen as distinct palettes until Linen receives a separately approved, contrast-tested palette. |
| Status chips | `css/workspace.css` contains hard-coded pale status text and borders originally suited to dark surfaces. | Check cascade and contrast in Ember, Tide and Linen before changing chip colors. Preserve the semantic status mapping and visible labels. |
| Public forms | `css/public.css` uses dark input surfaces and light-theme public page/card surfaces. | Review input, placeholder, focus and error states together; do not assume the staff theme tokens cover the public portal. |
| Legacy dashboard | `css/dashboard.css` retains its own dark shell and hover treatments while some content is restyled through the staff workspace layer. | Treat admin dashboard integration as a separate screen-level pass; verify for conflicting legacy selectors. |
| Motion | The shared workspace layer has reduced-motion and reduced-transparency fallbacks; base styles also suppress motion under reduced-motion preference. | Add transitions selectively and verify no duplicate or conflicting animation rules. |

The visual reference board's dashboard counts and ticket rows are explicitly illustrative. They must never be copied into live views or tests as real business data.

## 12. Related references

- [Visual reference board](visual-reference-board.md)
- [Shared design system baseline](design-system.md)
- [UI/UX consistency refinement history](ui-ux-consistency-refinement.md)
- [Accessibility checkpoint](mvp-accessibility-review.md)
- [Role overview and tooltip patterns](role-overviews-and-tooltip-interactions.md)

## 13. Implemented visual refinement batches

### Batch 01 — Staff-shell micro-interactions
- Added restrained hover, press and focus-scroll feedback to shared staff navigation, overview actions and form controls.
- Added explicit reduced-motion overrides for the new transitions.
- CSS-only; no routes, actions, permissions or data behavior changed.

### Batch 02 — Scoped staff-workspace typography
- Added a local system sans-serif stack to `.rt-layout` only, with Inter used when already available and no external font download.
- Added a monospace stack for semantic code elements and common code-value hooks.
- Kept public pages and legacy views outside the staff workspace on their existing typography.
- No global font replacement or external asset dependency.

Both batches are on `MVP-Visual-Implementation-2026-11-30`. They are implementation candidates pending browser screenshot, responsive and human visual review; they are not yet UAT-accepted.

### Batch 03 — System appearance preference correction
- Corrected the shared workspace appearance script so the `system` option resolves to Ember when the operating system prefers light mode and Tide when it prefers dark mode.
- Retained explicit Ember, Tide and Linen selections; the operating-system change listener reapplies the system choice.
- This changes only appearance selection. It does not alter routes, permissions, business logic or stored user settings.
- Browser verification across light/dark OS preferences remains pending.

### Theme differentiation and token audit
- Linen now has a distinct neutral palette; Ember remains amber and Tide remains dark blue.
- Replaced the final warm hard-coded theme override block in `workspace-design.css` with token-based declarations for the staff shell, operational surfaces, forms, cashier summaries, queue controls and remittance records.
- `workspace.css` retains explicit semantic status-chip colors. These are intentionally not recolored by the general theme tokens, so status meaning remains stable across themes.
- `staff.css` still contains legacy defaults, but the shared `.rt-layout` layer overrides the primary staff form/table surfaces with theme tokens. Branch map tiles and success/error feedback retain purpose-specific colors.
- Legacy admin dashboard and public pages remain separate review areas; this batch does not claim to complete their theme integration.
- Browser screenshots, computed-style checks, contrast calculations and XAMPP tests remain pending.

### Batch 04 — Theme-tokenized operational surfaces
- Replaced the final warm-theme hard-coded surface and text declarations in the shared workspace stylesheet with the existing `--rt-text`, `--rt-muted`, `--rt-panel`, `--rt-soft`, `--rt-line` and `--rt-accent` tokens.
- Applied the token layer only beneath `.rt-layout` for tables, board lanes/cards, trend summaries/tooltips, empty states and estimate breakdown details.
- Kept repair-status chips on their explicit semantic color palette (including delivery/transit states); labels remain visible and color is not the only status cue.
- This is groundwork for theme differentiation, not the completed Linen palette. Other legacy selectors and role-specific screens still require review.
- No business logic, permissions, routes or public-page styles were changed.
- Browser screenshots, computed-style checks and per-theme contrast verification remain pending.


### Batch 05 — Distinct Linen palette and remaining shared token overrides
- Introduced a restrained neutral Linen palette (ivory surfaces, slate text and blue-gray accent) distinct from Ember's amber palette and Tide's dark palette.
- Set Tide's on-accent foreground to a dark navy (`#101827`) so white-on-blue is not used for primary controls; a static WCAG contrast calculation for this foreground against Tide's `#7fa6ff` accent is approximately 7.45:1. This is a focused token-pair check, not a complete theme contrast audit.
- Replaced the remaining hard-coded warm-theme override block in `workspace-design.css` with shared tokens for navigation, shell surfaces, page panels, forms, intake/issuance, cashier summaries, staff directory, queue controls and COD remittance cards.
- Preserved purpose-specific success/error colors and the semantic repair-status palette; theme tokens do not flatten status meaning.
- Changes remain scoped to the staff workspace. Public portal styling and legacy screens outside `.rt-layout` are not intentionally changed.
- No business logic, route, permission, schema or data behavior changed.
- Static source review only. Browser screenshots, computed-style checks, contrast calculations across all themes, mobile review and XAMPP verification are still pending.


### Batch 06 — Three-theme visual regression coverage
- Added a static Node check for the Ember, Tide and Linen token declarations, shared staff form/board token use, and semantic repair-status selectors.
- Added a Playwright browser check for queue form and status-board computed colors in all three themes, text-on-panel, muted-on-panel, text-on-soft-surface and primary accent foreground contrast, plus horizontal overflow at 1440, 1024, 768, 390 and 320px.
- The browser check captures desktop and mobile status-board screenshots for each theme as workflow artifacts.
- Updated the existing public browser test's expected Linen form and board colors to the new neutral palette; no existing customer-flow assertions were intentionally removed.
- Added both checks to the existing MVP stabilization workflow for this branch.
- The checks are committed but have not yet been observed running successfully in GitHub Actions. They do not replace manual visual review, screen-reader review or Windows/XAMPP acceptance.


### Batch 06 — 320px responsive corrections and three-theme browser regression
- Added narrow-viewport diagnostics to the status-board and branch-directory browser checks. The first regression run exposed a 3px staff-header overflow and an intrinsically wide branch-directory table row at 320px.
- Constrained the staff header breadcrumb/menu flex items, reduced header spacing at widths up to 360px, and constrained mobile staff-directory table rows to a single minmax(0, 1fr) grid column.
- Captured and reviewed 320px status-board and branch-directory screenshots after the fixes. Both views now remain within the viewport; the branch directory preserves labelled record-card content.
- Added static theme-token checks and a Playwright theme visual regression for Ember, Tide and Linen. The browser suite checks queue form controls, status-board lane/card surfaces, secondary text, primary accent contrast, and responsive widths of 1440, 1024, 768, 390 and 320px.
- The three-theme browser test passed. It checks text-on-panel, muted-on-panel, text-on-soft and primary-button contrast against a 4.5:1 threshold. Screenshots are captured at 1440px and 390px for each theme.
- The full MVP stabilization workflow passed on the visual implementation branch: dashboard, branch-management browser, quote/customer tracking browser (including the three-theme regression) and single-ticket lifecycle/restore rehearsal.
- Run evidence: [MVP visual regression run 46415920772](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46415920772); [theme and browser screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46415920772/artifacts/15376746103); [branch-directory screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46415920772/artifacts/15376426527).
- This is automated CI evidence on disposable Ubuntu/MySQL/Chrome fixtures. It does not replace manual keyboard/screen-reader review, Windows/XAMPP testing or human visual acceptance. No merge or deployment was performed.
