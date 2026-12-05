# Repository-wide GUI audit and redesign plan

**Working branch:** `integrity-review-2026-12-04`  
**Baseline checkpoint:** `26de1545bbdc248cca2a33b999be463b3c309d3d`  
**Status:** Audit plan and route-level screen map only. No interface code has been changed by this work.  
**Project constraint:** Student EDP project; preserve the existing PHP/MySQL architecture and avoid feature creep.

## 1. Objective

Conduct a repository-wide GUI audit before changing any interface code. Inventory every navigable screen and shared presentation component, assess it against modern GUI techniques, record evidence and defects, and produce a prioritized redesign backlog.

The intended direction is a server-rendered PHP interface with reusable semantic HTML/CSS components, responsive layouts, and selective progressive enhancement. Bootstrap 5.3 may be used if the current styling baseline supports it; HTMX and Alpine.js are optional candidates, not pre-approved dependencies.

The audit is not authorization to implement a new frontend framework, rewrite the application as an SPA, change business workflows, or add features outside the approved EDP scope.

## 2. Branch and source baseline

The selected branch is `integrity-review-2026-12-04`. It contains the current security, payment, reporting, database, and documentation work and is the authoritative working baseline for this audit.

Older GUI-labelled branches were inspected at route-file level. The available comparison showed unrelated histories, and sampled dashboard/ticket files on the older visual branch did not include later working-branch improvements. Do not force-overwrite those independent histories merely to rename or clean up branches. Continue on the selected existing branch; do not create a new branch.

The source-derived route inventory in `docs/security-route-inventory.md` identifies 32 admin pages, 3 public pages, 5 API endpoints, 20 included presentation templates, and 10 CLI-only scripts. The 10 CLI scripts are not GUI screens. API endpoints are audited as interaction surfaces, not counted as navigable pages.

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

## 5. Audit execution method

### Stage A — Freeze and inventory
1. Keep the selected working branch and record its exact HEAD SHA.
2. Read the recursive repository tree and enumerate every navigable PHP route, included template, stylesheet, script, icon/font/image asset, and API consumer.
3. Separate navigable pages, shared templates, API interaction surfaces, and CLI-only tools.
4. Record role/capability and branch/resource boundaries for each protected screen using the role and route inventories.

### Stage B — Static source inspection
1. Inspect each page's PHP structure, included templates, CSS classes, JavaScript, forms, tables, dialogs, and output contexts.
2. Identify duplicated markup, inconsistent visual tokens, inline styles/scripts, page-level helper globals, CDN dependencies, and dead assets.
3. Trace each form and interactive control to its server endpoint and confirm that existing CSRF, role, branch, resource, and workflow-state checks remain server-side.
4. Record exact file/line evidence; do not infer a visual defect from route names alone.

### Stage C — Browser evidence
1. Use synthetic fixtures and existing browser automation; no production/customer data.
2. Inspect each screen at 320, 390, 768, 1024 and 1440 CSS-pixel widths, plus keyboard-only navigation.
3. Capture screenshots or reproducible notes for normal, empty, validation-error, permission-denied, pending, success and failure states where applicable.
4. Exercise representative role journeys: Super Admin, Branch Manager, Front Desk, Technician, Courier and Viewer. Verify direct URL access separately from visible navigation.
5. Check print output for ticket receipts and relevant reports.
6. Use automated accessibility checks as screening only; document manual assistive-technology/contrast evaluation as unverified if not performed.

### Stage D — Score and prioritize
Score each finding on:
- user/workflow impact (1–5),
- frequency/criticality (1–5),
- accessibility/privacy/security risk (1–5),
- implementation effort (1–5, inverse score for prioritization),
- regression risk (1–5).

Security, privacy, financial correctness, authorization, and accessibility blockers outrank cosmetic consistency. Prefer shared-component fixes that improve several screens without changing business logic. Every proposal must identify a test that protects existing behavior.

### Stage E — Produce the redesign plan
Deliver a screen-by-screen matrix with: current pattern, evidence, defect, target technique, shared component opportunity, affected paths, risk, effort, priority, and regression suite. Group related changes into small batches and sequence them by dependency. Separate confirmed defects from optional polish and out-of-scope feature ideas.

### Stage F — Approval gate before implementation
1. Present the complete audit findings and ranked redesign backlog.
2. Confirm which visual changes are approved.
3. Establish baseline screenshots and relevant browser/service test results.
4. Only then begin implementation in small, reviewable commits on the selected existing branch.
5. Re-run focused browser tests and Integrity CI against the exact resulting HEAD. Do not merge or deploy without separate authorization.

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

**Current status:** Route-level screen inventory and audit method are documented. Detailed per-screen source/browser inspection, evidence capture, scoring and owner-approved redesign backlog remain outstanding.
