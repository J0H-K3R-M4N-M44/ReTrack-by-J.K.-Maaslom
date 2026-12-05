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
