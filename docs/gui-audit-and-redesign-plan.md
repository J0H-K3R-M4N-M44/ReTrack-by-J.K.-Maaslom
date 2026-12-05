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
