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

**A11Y-03 — Staff-page links use insufficient text contrast**
- **Affected surfaces:** storage locations, part requests and other `.staff-page` links using the shared default warm palette.
- **Source tokens:** `.staff-page a` uses `var(--gold-300)` (`#fde68a`); the light dashboard surface is `#fffbeb`.
- **Calculated contrast:** approximately **1.20:1**, well below the 4.5:1 ordinary-text target.
- **Visual evidence:** downloaded 320px storage-location and 390px part-request screenshots show pale yellow links such as “Back to staff workspace” and “Return to repair” on a pale cream background.
- **Impact:** important navigation/action links are difficult to distinguish and read.
- **Priority:** P1.
- **No CSS change made.**

**A11Y-04 — Part-request success notice uses insufficient foreground/background contrast**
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
