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
- Browser walkthroughs for acquisition-cost decisions, inventory actions, stocktake decisions, parts-transfer dispatch/receipt/loss, Super Admin mail outbox, valid stock-evidence download and valid/expired reset-password tokens.
- Remaining empty/populated/error/stale states for those route families.
- Human keyboard-only and assistive-technology review with NVDA and VoiceOver.
- Formal whole-site contrast audit.
- Tracking/intake/report network failure tests beyond the drawer and map consumer matrices.

### 6.4 Updated Phase 6 decision

**Phase 6 remains OPEN and provisional.** The current evidence changes the package order substantially: the drawer/map and old overflow/header-contrast work should not be implemented as fixes without a new reproduction. The new link/notice contrast, mobile-label and print findings are candidates for owner approval only. Phase 7 remains the mandatory approval gate.
