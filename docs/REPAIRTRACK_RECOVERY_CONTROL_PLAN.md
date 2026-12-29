# RepairTrack Usability and Maintainability Recovery
**Status:** WP-0 through WP-11 closed on `integrate-main-features` (0 open P0/P1 blockers; Gate E human UAT & accepted deferred items documented in `docs/WP11_USABILITY_AND_REGRESSION_SIGNOFF.md`)  
**Working branch:** `integrate-main-features` (fused from `integrity-review-2026-12-04` @ `e3f7f28` + `Legacy-Main` @ `3f00c8b`)  
**Baseline commit:** `a5d8ab7`  
**Last reviewed:** 29 December 2026  
**Document owner:** RepairTrack project / recovery workstream

> **This is the recovery control document. Read it before making any RepairTrack recovery change.** After a conversation or assistant-memory reset, reopen this exact file first, then verify the branch head and inspect the relevant source and tests. This document is a guide, not evidence that listed work has been implemented or tested.

## 1. Purpose and recovery objective

RepairTrack is intended to make repair intake, repair operations, customer communication, tracking and management easier. The recent review indicates that users instead encounter too many choices, duplicated navigation, unclear handoffs, hard-to-discover features and inconsistent document handling. The codebase is also difficult to reason about confidently without tracing the full workflow.

The recovery objective is to make the common tasks obvious and short while preserving the security, financial, audit, custody, branch-scope and data-integrity controls already present.

**Recovery principle:** simplify the user's path, not the underlying authorization or evidence requirements. Do not add features, redesign isolated screens, or reorganize files until the relevant end-to-end workflow and its data contracts are understood.

## 2. Evidence labels and confidence

Every issue in this document uses one of these labels:

- **[REPORTED]** — directly raised by the project owner in the 9 December 2026 review. It is a valid user-experience report, but may still need reproduction.
- **[SOURCE CONFIRMED]** — confirmed by inspection of the current branch source or schema. This confirms implementation structure, not necessarily a live-browser failure.
- **[PARTIAL / UNCLEAR]** — some supporting mechanism exists, but its end-to-end behavior, discoverability or correctness has not been verified.
- **[HYPOTHESIS]** — plausible cause or risk that must be tested before changing code.
- **[NOT VERIFIED]** — requires local XAMPP/browser, real workflow observation, or more complete source tracing.

Do not silently upgrade a reported issue or hypothesis into a confirmed defect. Record reproduction steps, source paths, test evidence and the commit that resolves each item.

## 3. Consolidated flaw register

### 3.1 Customer journey and access

| ID | Finding | Evidence | Required investigation / outcome |
|---|---|---|---|
| CUS-01 | Customers do not reach device tracking as immediately and clearly as they should. | [REPORTED] | Test the landing-page entry point on desktop and mobile; measure steps from landing page to a verified ticket view. Preserve private access checks. |
| CUS-02 | Tracking requires a private code and PIN, which can make the handoff feel cumbersome. | [SOURCE CONFIRMED] The public tracking service accepts a short portal code or token and verifies a PIN. The landing page already contains a Track your repair entry point. | Improve the handoff at issuance: customer-facing receipt, QR/deep link, clear code/PIN instructions and recovery guidance. Do not turn a QR or public ticket reference into authentication. |
| CUS-03 | The customer-facing journey is difficult to understand and requires too much learning. | [REPORTED] | Conduct task-based journey mapping for first-time and returning customers; reduce jargon, duplicate steps and unclear status explanations. |
| CUS-04 | Customer communication and tracking handoff may not feel connected. | [REPORTED / NOT VERIFIED] | Trace ticket issuance, portal credentials, messages, quote decisions and notification behavior end-to-end. Clearly distinguish available, manual and not-implemented notification channels. |

### 3.2 Intake, customer identity and device registration

| ID | Finding | Evidence | Required investigation / outcome |
|---|---|---|---|
| INT-01 | Intake asks users to choose between an existing customer with an ongoing device, a returning customer, or a new customer; the current flow is confusing. | [REPORTED; PARTIAL IMPLEMENTATION IN BRANCH] After selecting an existing customer, intake can now show their active repairs within the staff member's assigned active branches. | Continue refining the three-path experience. The active-repair panel is advisory: staff must open an existing repair for the same device; a different device may proceed as a new intake. Explicit path selection and local browser/role verification remain pending. |
| INT-02 | A redundant customer-record dropdown causes confusion. | [REPORTED; SOURCE INSPECTED] Current intake view contains one `customer_id` select plus a search input; the search input is not a second customer-record selector. | Keep one authoritative customer selector. The new explicit “Check selected customer” action refreshes branch-scoped active-repair context without creating a draft. Confirm whether the reported duplicate control occurs in another route/modal. |
| INT-03 | Optional input boxes remain visible when their checkbox/option is not selected. | [REPORTED] | Audit conditional fields; hidden fields must not validate or submit stale values. Server-side validation remains authoritative. |
| INT-04 | Adding a device feels manual and insufficiently automated. | [REPORTED] | Inventory current device catalog, make/model fields, duplicate checks and device lookup. Add useful defaults without silently inventing device data. |
| INT-05 | Brand/make and model controls lack useful predictive suggestions. | [REPORTED] | Prefer an internal, database-backed suggestion endpoint using existing normalized catalog values. Model suggestions must be scoped to the selected make. Rate-limit, validate and escape input; do not depend on a third-party API without a demonstrated need. |
| INT-06 | The intake modal is cluttered and requires excessive nested scrolling. | [REPORTED] | Separate customer identity/contact, device details, problem/condition and review into short progressive steps. Preserve values on Back and validation errors. Use one intentional scroll surface on small screens. |
| INT-07 | Review with the customer looks like a long form rather than a compact receipt. | [PARTIAL / IMPLEMENTED IN BRANCH; CI PENDING] The issued ticket reference is already a paginated A4 print view with per-device condition details, accessories and private evidence links. It now also displays the named customer/authorized signer, acknowledged terms version, consent state and recorded signing timestamp for each device. | Verify the drawn-signature submission and multi-device receipt in browser CI. Keep the document readable across page breaks; do not clip content to force a fixed height. It is an intake acknowledgment, not a payment receipt or legal certification. |
| INT-08 | The intake review language and current one-ticket/one-device goal may conflict. | [SOURCE CONFIRMED] Current intake presentation includes multi-device wording and the architecture blueprint describes adding up to five devices to one draft/ticket. | Decide the target domain model before changing UI. Determine whether one ticket per device requires a migration, ticket splitting, compatibility handling for historical multi-device tickets, and updates to billing, quote, tracking, audit and reports. Never merely hide extra-device controls while leaving ambiguous backend semantics. |
| INT-09 | A customer-signed intake form is missing as an integrated customer signing experience. | [PARTIAL / IMPLEMENTED IN BRANCH; CI PENDING] Intake issuance now provides a touch/mouse signature pad, named signer field, explicit customer acknowledgement, private evidence storage and per-device acknowledgment attribution; paper-form upload remains as a fallback. | Verify signature capture and paper fallback in browser CI, confirm the named signer and evidence hash/path are recorded for every device, and determine whether the actual terms text/version needs an immutable snapshot before treating the workflow as complete. A signature image alone does not establish legal validity. |
| INT-10 | Customer identity and ongoing-device selection can result in duplicate or mis-associated records if poorly guided. | [SOURCE CONFIRMED / PARTIAL MITIGATION IN BRANCH] Intake now queries active issued repairs for the selected customer, scoped to the user's active branch assignments; completed/cancelled and closed tickets are excluded. `customer_devices` association remains unused by intake. | Preserve branch scope and test active, closed, unrelated-customer and unassigned-branch cases. Decide whether the active-repair lookup is enough for the requested workflow or whether customer-device identity requires a separate migration. Never auto-merge records based on weak matches. |

### 3.3 Ticket and staff workflow

| ID | Finding | Evidence | Required investigation / outcome |
|---|---|---|---|
| WRK-01 | Staff dashboards repeat navigation buttons already present in the sidebar. | [REPORTED] | Inventory each role's dashboard actions and sidebar links. Keep task actions and attention items; remove only duplicate navigation. |
| WRK-02 | Sidebars are crowded and their purpose is unclear. | [REPORTED] | Define a small set of primary destinations per role; move infrequent links to grouped secondary/help navigation. Sidebar answers “where can I go?” Dashboard answers “what needs attention?” |
| WRK-03 | Pages have oversized repeated role/page introductions that waste space. | [REPORTED] | Replace generic hero-like headings with compact page titles and useful context. Keep page identity, breadcrumbs where useful, and accessible landmarks. |
| WRK-04 | Ticket/device lists should behave as one-device-at-a-time cards with previous/next arrows and a shuffle/slide transition rather than long stacked columns. | [REPORTED] | Prototype the interaction and test keyboard, touch, reduced-motion and small screens. Preserve search, pagination, status visibility and direct record links; do not hide a large queue behind an inaccessible carousel. |
| WRK-05 | Role-specific workspaces require extensive learning and have unclear next actions. | [REPORTED] | Map each role's top tasks and exceptions. Each screen should expose one primary action and only relevant secondary actions. |
| WRK-06 | Manager workload/navigation should focus on oversight, permissions, reports and exceptions rather than operational tasks. | [REPORTED; prior implementation partially changed] | Verify the latest manager nav against actual capabilities and routes. Do not grant capabilities through navigation changes. Test branch scope and denial paths. |
| WRK-07 | Branch transfers have been reported as nonfunctional. | [REPORTED; root cause NOT VERIFIED] | Trace route/controller/service, source and destination branch scope, sender/receiver permissions, transaction, status transitions, CSRF, validation and audit event. A navigation capability mismatch was adjusted in a prior commit but does not prove the transfer workflow works. |
| WRK-08 | Buttons may be unresponsive or transitions flawed in some workflows. | [REPORTED in earlier project review] | Inventory interactive controls and bind each to an explicit action, loading/disabled state, success/error feedback and server-side authorization. Test failure and retry paths. |
| WRK-09 | Theme flashes from Linen to the selected theme during page load. | [REPORTED; likely cause NOT VERIFIED] | Trace preference storage and page bootstrap. Test user switching and first paint. Fix without leaking one user's preference to another or creating a flash for logged-out pages. |

### 3.4 Quotes, Glance-Quote and customer decisions

| ID | Finding | Evidence | Required investigation / outcome |
|---|---|---|---|
| QTE-01 | Glance-Quote is not visibly appearing where users expect it. | [REPORTED] | Locate all quote entry points, role gates, states, templates and scripts. Determine whether this is a visibility, data, permission, rendering or workflow-state defect. |
| QTE-02 | Quote decisions and repair actions are hard to understand. | [REPORTED / NOT VERIFIED] | Trace quote creation, versioning, customer presentation, approval/decline, staff acknowledgement, bill generation and change requests. Explain estimate vs bill vs payment in plain language. |
| QTE-03 | The customer should not need to search through the application to find the quote or act on it. | [INFERRED FROM REPORTED USABILITY] | Place quote summary and next required customer action in the relevant ticket tracking view and customer message context, subject to authentication and quote state. |
| QTE-04 | No UI change may bypass the existing customer-decision rules. | [SAFETY INVARIANT] | Preserve immutable accepted quote versions, staff-recorded decisions where required, and explicit review of upgrade/customization/cancellation requests. |

### 3.5 Documents, evidence and file management

| ID | Finding | Evidence | Required investigation / outcome |
|---|---|---|---|
| DOC-01 | File management is confusing and difficult to navigate. | [REPORTED] | Inventory every upload, generated document, private storage directory, database path/reference, download/preview route, cleanup task and backup/restore path. |
| DOC-02 | Customer evidence is stored outside the project/web root. | [SOURCE CONFIRMED] An intake evidence helper is explicitly designed to use a private directory. | Preserve this security boundary. Improve indexing, naming, categorization, preview, retrieval, authorization and retention without exposing raw paths. |
| DOC-03 | The signed intake evidence flow is upload-centric rather than clearly customer-signed in-app. | [PARTIAL / UNCLEAR] | Decide between in-app signature capture and an approved external/manual signed document process. Record signer, timestamp, terms version, ticket/device linkage and integrity metadata. |
| DOC-04 | Evidence files may be hard to find or may have inconsistent relationships to tickets/devices. | [HYPOTHESIS] | Verify referential integrity, orphan detection, duplicate upload handling, file type/size validation, safe download headers, deletion/retention and restore parity. |
| DOC-05 | A customer-facing receipt/acknowledgment and tracking handoff should be easy to retrieve. | [REPORTED / TARGET] | Define a generated, printable artifact and its secure reprint path. Do not store private access credentials in plaintext or expose them through logs. |

### 3.6 Code structure and maintainability

| ID | Finding | Evidence | Required investigation / outcome |
|---|---|---|---|
| COD-01 | The codebase is difficult to understand and maintain. | [REPORTED] | Produce a route-to-controller-to-service-to-schema dependency map and identify duplicated business rules, oversized files, hidden coupling and inconsistent naming. |
| COD-02 | Documentation is extensive and consolidated, but recovery instructions can be difficult to find among historical material. | [SOURCE CONFIRMED] The repository has large consolidated architecture, UI/UX and QA documents. | Make this recovery document the entry point for recovery work. Link to existing canonical architecture/security/database/QA documents instead of duplicating them. |
| COD-03 | Some pages and workflows may have inconsistent validation, state transitions and error handling. | [HYPOTHESIS] | Build a workflow matrix and test every allowed/denied transition, including concurrency and retry behavior, before refactoring. |
| COD-04 | File/folder organization is perceived as messy. | [REPORTED] | Audit first. Do not perform a bulk rename/move. Identify actual dead files, duplicate assets, legacy wrappers and autoload/include dependencies. Propose safe, staged moves with compatibility shims and tests. |
| COD-05 | Shared UI scripts/styles may load inconsistently across pages. | [HYPOTHESIS] | Inventory page includes and dependencies; consolidate only after first-paint, CSP, cache and theme behavior is understood. |

### 3.7 Quality and verification

| ID | Finding | Evidence | Required investigation / outcome |
|---|---|---|---|
| QA-01 | Users require too much instruction to complete routine tasks. | [REPORTED] | Run task-based usability checks with first-time users; measure completion, errors, backtracking and assistance required. |
| QA-02 | Automated tests cannot prove local browser/XAMPP usability. | [SOURCE CONFIRMED by project QA policy] | Keep CI, local integration, browser tests and human task-based review as separate evidence categories. |
| QA-03 | Prior static/CI success is not proof that newly changed workflows work. | [SAFETY INVARIANT] | Every result must identify exact commit, test command/workflow, outcome and limitations. |
| QA-04 | Accessibility and responsive behavior may be inconsistent. | [REPORTED / NOT VERIFIED] | Verify keyboard navigation, focus, labels, dialog focus, zoom/reflow, contrast, reduced motion and 320/390/768/1440px layouts. |

## 4. Non-negotiable system invariants

These invariants take precedence over convenience or visual simplification:

1. **Authorization:** server-side role/capability and resource/branch-scope checks remain mandatory. Hiding a button is never authorization.
2. **Super Admin:** no Branch Manager or other staff workflow may grant, impersonate or escalate to Super Admin.
3. **Customer privacy:** public ticket references and QR codes are not authentication. Private tracking credentials remain protected, revocable and rate-limited as designed.
4. **Customer identity:** do not create duplicate customer records unnecessarily; do not auto-merge ambiguous identities.
5. **Ticket/device relationship:** one ticket per device is the desired target, but existing multi-device records must remain readable and historically correct. No schema or data migration until impact and rollback are documented.
6. **Consent:** issuance requires valid, reviewable customer acknowledgment and required evidence. Do not mark a ticket signed merely because an image path or boolean exists.
7. **Quote integrity:** customers must see the correct quote version and decision state. Accepted prices and historical decisions must not be silently rewritten.
8. **Financial integrity:** bills, cash receipts, refunds and COD remittances remain separate recorded events with their existing permission and reconciliation rules.
9. **Custody:** physical receipt, transfer, delivery, collection and return are distinct events. UI status must not imply an unrecorded physical handoff.
10. **Auditability:** sensitive actions remain attributable and auditable. Do not bypass audit events or database constraints.
11. **Evidence storage:** private files remain outside the public web root; every file operation enforces authorization and safe path handling.
12. **Data preservation:** no destructive database operation, bulk file deletion, force reset, or production/customer-data operation without an explicitly approved, tested recovery plan.
13. **Backward compatibility:** historical tickets, quotes, evidence and reports remain accessible after changes.
14. **No false completion claims:** distinguish source inspection, automated test, local integration, browser verification and human UAT.

## 5. Recovery execution protocol

### Step 0 — Establish the baseline (mandatory before every work session)

1. Read this document in full.
2. Confirm repository, branch and exact HEAD SHA. Expected branch is `integrity-review-2026-12-04`; never assume the SHA from memory.
3. Inspect `git status --short` when working locally. Preserve untracked files, backups and user data.
4. Read the relevant sections of:
   - `docs/01_ARCHITECTURE_AND_WORKFLOWS.md`
   - `docs/02_DATABASE_AND_MIGRATIONS.md`
   - `docs/03_SECURITY_AND_AUTHORIZATION.md`
   - `docs/04_UI_UX_AND_GUI_AUDIT.md`
   - `docs/05_TESTING_AND_QA.md`
   - `docs/06_RELEASE_AND_OPERATIONS.md`
5. Check PR #66 and exact-head CI state. Prior passing runs do not validate later commits.
6. Write a short session note: baseline SHA, issue IDs in scope, files inspected, tests available and unresolved questions.

**Stop if:** branch/head is unexpected, working tree contains changes not understood, a required source file cannot be inspected, or a proposed change could alter customer data without a verified recovery path.

### Step 1 — Build the current-state maps (no implementation)

Create and maintain these artifacts before feature work:

- **User journey map:** customer, Front Desk, Technician, Courier, Branch Manager, Super Admin.
- **Route map:** public/staff entry points, controllers, views, services, APIs and authorization gates.
- **State-transition map:** intake, ticket, device, quote, repair, custody, payment, delivery and customer request states.
- **Data relationship map:** customer ↔ ticket ↔ device ↔ quote ↔ evidence ↔ messages ↔ payments.
- **File inventory:** private/public storage, file categories, reference columns, routes, cleanup, backup/restore.
- **UI inventory:** each role's sidebar, dashboard actions, page headers, modal, tables/cards, responsive behavior.
- **Test map:** exact existing tests and gaps for each journey.

For every map entry, record source path and relevant function/table names. Do not rely on filenames alone.

### Step 2 — Prioritize by user impact and risk

Use this order unless new evidence shows a security or data-loss blocker:

1. Customer tracking entry and issuance handoff.
2. Intake identity selection, one-device target decision, device/problem steps and review.
3. Customer acknowledgment/signature and receipt.
4. Quote/Glance-Quote visibility and customer decision path.
5. Staff task workflows and role navigation.
6. Documents and evidence management.
7. Cross-cutting theme, responsive layout, accessibility and interaction reliability.
8. Codebase cleanup and directory refactoring.

Security, authorization, data loss, financial integrity or custody defects override this sequence and must be treated as blockers.

### Step 3 — Define each work package before coding

Every work package must have a written mini-spec containing:

- Problem statement and evidence label.
- Affected user role(s) and top task.
- Current route and observed behavior.
- Target user journey with start, success and failure states.
- Data/schema/API impact.
- Permission and branch-scope matrix.
- Accessibility/responsive behavior.
- Historical-data compatibility.
- Risks and rollback/recovery steps.
- Exact acceptance criteria and regression tests.
- Files expected to change; avoid unrelated edits.

If any of these are unknown and materially affect safety or design, investigate first rather than guess.

### Step 4 — Implement in small, reviewable slices

- One coherent workflow slice per commit where practical.
- Preserve existing route contracts unless a migration plan explicitly replaces them.
- Separate request handling, validation, domain rules, persistence and presentation.
- Prefer existing services and components over parallel implementations.
- No broad file renames, framework migration, database redesign or mass CSS rewrite during the first recovery pass.
- Add tests before or alongside each behavior change.
- Keep the change set focused; document why each changed file is necessary.
- Never weaken validation, CSRF, escaping, authorization, transaction boundaries or audit coverage to make a UI interaction easier.

### Step 5 — Verification gates for every slice

**Gate A — Static and contract checks**
- PHP/JS syntax and existing static/security contracts.
- Route inventory and output-sink checks.
- Role/capability and branch-scope contract tests.
- No unexpected files or secrets.

**Gate B — Service/database tests**
- Happy path and validation failures.
- Unauthorized and wrong-branch access.
- Duplicate submissions, concurrency and retry behavior.
- Transaction rollback and audit event checks.
- Historical records remain readable.
- Migration tests only against disposable databases.

**Gate C — Browser checks**
- Real route and role fixture; no mocked success where the server behavior is under test.
- Keyboard and touch operation, focus management, loading/error/empty states.
- Responsive widths 320, 390, 768 and 1440 pixels.
- Reduced-motion behavior and no horizontal overflow.
- Screenshots are evidence, not a substitute for assertions.

**Gate D — Local XAMPP integration**
- User/operator runs approved commands against the isolated local test database.
- Verify Apache/PHP/MySQL behavior and private file paths.
- Never ask for passwords, config.php or real customer data.
- Clearly record tests that could not be run by the assistant.

**Gate E — Human task review**
- A first-time user completes the target task using only visible prompts.
- Record time, misclicks, backtracking, confusion and assistance required.
- Accessibility review remains separate; automated checks do not establish WCAG conformance.

A slice is not complete until all applicable gates pass or a named limitation is explicitly accepted.

### Step 6 — Close each work package

Record:

- Changed files and behavior.
- Before/after user steps.
- Test names, exact commands, commit SHA and results.
- Security/data compatibility review.
- Known limitations and follow-up issue IDs.
- Whether local/browser/human verification was actually performed.

Update the flaw register status only when evidence supports it. Suggested states: **Open**, **Investigating**, **Specified**, **Implementing**, **Automated checks passed**, **Local verification pending**, **Human review pending**, **Verified**, **Blocked**, **Deferred**.

### Step 7 — Release and data safety

- Keep all recovery work on the existing review branch and PR #66 unless an explicit branch strategy change is approved.
- Do not merge, publish, deploy, migrate a real database, change live grants or operate on customer data without separate explicit approval.
- Before any schema/evidence migration, verify a recoverable SQL backup and matching private-evidence backup in an isolated restore rehearsal.
- Preserve local untracked files and backups. Never use destructive cleanup/reset commands as a shortcut.
- Exact-head CI and focused workflows must be checked after changes.
- A green CI result is not local XAMPP, production, security certification or human usability proof.

## 6. Planned work packages and exit criteria

### WP-0 — Discovery and baseline (first)
**Deliverables:** current-state maps, reproduced issue list, source/test traceability, prioritised backlog.  
**Exit:** every P0/P1 issue has an evidence label, owner, source path, user impact and proposed acceptance criteria. No code changes in this package.

### WP-1 — Customer tracking and ticket handoff
**Deliverables:** clear Track Repair entry, simple verified lookup, secure QR/deep link, customer receipt/handoff, useful failure/recovery guidance.  
**Exit:** a customer can reach the correct device's safe tracking view from the landing page and from the issued handoff without exposing another customer's record or weakening PIN/token checks.

### WP-2 — Intake redesign and customer identity
**Deliverables:** existing-active-device / returning-customer / new-customer paths; one customer selector; conditional inputs; retained values; clear duplicate handling.  
**Exit:** staff can complete each path without duplicate customer creation or accidental duplicate active repair; server-side validation matches the UI.

### WP-3 — Device catalog and problem capture
**Deliverables:** make/model autocomplete API, normalized catalog suggestions, brand-scoped models, explicit unknown/new entry, problem/condition steps.  
**Exit:** suggestions are fast, scoped, escaped, rate-limited and do not create duplicate catalog rows on every keystroke.
**Current status (24 Dec 2026): CLOSED (Automated checks + MariaDB `EXPLAIN` passed).** Added covering prefix index `idx_ticket_device_make_model (make_snapshot, model_snapshot, ticket_id)` in `database/schema.sql` and additive idempotent migration `database/migrations/intake_device_suggestion_index.sql` (registered in `tools/migration_support.php`). Rewrote `intakeDeviceSuggestions()` in `app/intake/repository.php` to use sargable `utf8mb4_unicode_ci` prefix predicates (`d.make_snapshot LIKE ? ESCAPE '!'` and `d.make_snapshot = ? AND d.model_snapshot LIKE ? ESCAPE '!'`). Verified via `EXPLAIN` on 500 synthetic issued `ticket_devices` rows in MariaDB 10.4 (`type: range`, `key: idx_ticket_device_make_model`, `Using index`, joined via `PRIMARY eq_ref`), migration drop-and-recover, and `tests/admin-intake.php`.

### WP-4 — One-device ticket domain decision and compatibility
**Deliverables:** written domain decision, historical-data treatment, schema/service impact analysis, migration and rollback plan if needed.  
**Status (24 Dec 2026): CLOSED — Option A approved by Product Owner.** See `docs/INTAKE_TICKET_DEVICE_DOMAIN_DECISION.md`. Multi-device ticket bundles remain supported without destructive schema changes, and explicit bundle billing/handover policy copy is rendered in `views/intake/create.php`, `views/intake/issue.php`, `admin/ticket.php`, and `views/public/tracking.php`.

### WP-5 — Customer acknowledgment, signature and receipt
**Deliverables:** customer-readable terms, signer capture, explicit consent, evidence linkage, timestamps/version, printable non-cluttered acknowledgment.  
**Status (24 Dec 2026): AUTOMATED + LIVE CHROME WALKTHROUGH VERIFIED.** Canvas signature capture (`js/intake-signature.js`), fallback scanned paper-form upload, terms version + signer capture, private `admin/intake_evidence.php` retrieval (`nosniff`, `X-Frame-Options: DENY`, CSP `sandbox`, branch assignment + `intake.issue` capability), and printable receipt (`admin/ticket.php` with multi-device bundle policy) verified end-to-end in local Chrome (1440px/390px, draw/clear/redraw, issuance, `?download=1` attachment + inline preview).

### WP-6 — Quote and Glance-Quote
**Deliverables:** visible quote summary at appropriate staff/customer decision points, clear states, actionable customer decision and staff follow-through.  
**Status (24 Dec 2026): AUTOMATED + LIVE CHROME WALKTHROUGH VERIFIED.** Added an inline **Estimate summary** (`dl.rt-estimate-summary` — revision, PHP total with labor/parts breakdown, validity timestamp) inside `views/console/device.php`, and fixed installed-part return/quarantine visibility in `views/quotes/editor.php` to use `rtRoleHasCapability(..., 'inventory.manage')` so canonical `BRANCH_MANAGER` accounts have full access. Verified in Chrome at 1440px/390px and against `tests/payment-browser.mjs`.

### WP-7 — Staff role workspaces
**Deliverables:** role task maps, sidebar reduction, dashboard de-duplication, compact page headers, working action buttons, guided exception states.  
**Status (29 Dec 2026): CLOSED — CAPABILITY PARITY + FULL 6-ROLE CHROME SWEEP VERIFIED.** Replaced all remaining legacy-only `in_array($user['role'], ['ADMIN', 'MANAGER', ...])` checks in `views/console/device.php`, `views/intake/issue.php`, and `views/quotes/editor.php` with `rtRoleHasCapability()` / `consoleCanAssignTechnicians()` / `rtCanonicalRole()` so canonical `BRANCH_MANAGER` and `FRONT_DESK` accounts receive full permitted controls (technician assignment, QA review, tracking receipt, billing, customer interactions, part requests, storage locations, and installed-part stock actions). Zero broken local `.php` links across `admin/` and `views/`. Verified live in Chrome across all 6 staff roles + public portal (`47 routes × 4 widths = 188 checks`, `0` errors, `0` horizontal overflows) plus `tests/device-handovers-browser.mjs` (`WRK-07`) and `tests/consoles-browser.mjs`.

### WP-8 — Ticket card navigation
**Deliverables:** accessible one-record card interaction with previous/next controls, position indicator and reduced-motion fallback.  
**Exit:** all records remain discoverable via search/pagination/direct links; keyboard and touch navigation work; no hidden critical action or data loss.  
**Status (24 Dec 2026): AUTOMATED + LIVE CHROME WALKTHROUGH VERIFIED.** Implemented progressive-enhancement one-record-at-a-time card deck (`js/ticket-card-deck.js`, `views/console/home.php`, `css/workspace-design.css`) on both `view=queue` and `view=board` with Previous/Next controls, `aria-live="polite"` position indicator, quick card jump strip, `ArrowLeft`/`ArrowRight`/`Home`/`End` keyboard navigation, horizontal-only touch swipe, `?mode=cards` URL/pagination/return-link preservation (`app/console/workspace.php`, `app/console/repository.php`), and strict `@media (prefers-reduced-motion: reduce)` fallback. Removed the misleading fake drag-and-drop board handler, isolated `Scan QR` to `.rt-qr-scan-btn` (`tests/staff-motion-browser.mjs`), and used `Open repair` as the card CTA so table `Open device` strict locators stay unambiguous. Verified live in Chrome at 1440px/390px.

### WP-9 — File/evidence management
**Deliverables:** file taxonomy, searchable authorized document list, safe preview/download, linkage to customer/ticket/device/quote, cleanup and retention rules.  
**Exit:** authorized users can find the right file; unauthorized users cannot; backup/restore includes every required evidence object; no orphan or deletion behavior is silently destructive.  
**Status (24 Dec 2026): AUTOMATED + LIVE CHROME WALKTHROUGH VERIFIED.** Added SHA-256/byte-size/MIME integrity verification, `X-Frame-Options: DENY`, plain-text error content types, and `?download=1` attachment mode to `admin/intake_evidence.php` and `app/intake/evidence.php`; upgraded `admin/ticket.php` with verified file metadata, download buttons, and collapsible `.no-print` inline image previews; added the branch- and capability-scoped searchable Evidence Files registry (`staff_home.php?view=evidence`, `app/console/evidence.php`, `views/workspace/navigation.php`, `views/console/home.php`); added the CLI-only dry-run-by-default intake orphan & missing-file audit tool (`tools/cleanup_intake_evidence.php`) and taxonomy/retention runbook (`docs/EVIDENCE_AND_FILE_MANAGEMENT.md`). Verified live in Chrome for Branch Manager, Front Desk, and Technician (403 RBAC refusal) at 1440px/390px.

### WP-10 — Codebase maintainability
**Deliverables:** dependency map, duplication/complexity inventory, targeted extraction plan, naming conventions and file organization proposal.  
**Exit:** refactoring is behavior-preserving, covered by tests, incremental and independently reviewable. No mass move/rename as a substitute for architectural understanding.  
**Status (29 Dec 2026): CLOSED — AUTOMATED, DB, AND CHROME REGRESSION CHECKS PASSED.** Published [docs/CODEBASE_MAINTAINABILITY_MAP.md](CODEBASE_MAINTAINABILITY_MAP.md) (full dependency map, complexity/duplication inventory, contract-aware extraction plan, and naming/organization standard) and executed 6 behavior-preserving refactoring slices: shared pure formatting primitives (`app/format.php`, fixing a latent sub-peso negative variance bug in `cashAmountText(-50)`), courier remittance extraction (`app/delivery/remittances.php`), decomposition of the 320-line `auditHistoryPage()` and 223-line `consoleEvidenceRegistry()` monoliths, shared `window.RepairTrackMap.mountBranchDeliveriesMap()` eliminating ~215 lines of duplicated inline Leaflet JS across `admin/deliveries.php` and `views/console/overview.php`, and standalone unit/contract tests (`tests/maintainability-format-contract.php`).

### WP-11 — Final usability and regression review
**Deliverables:** role-based task review, responsive/accessibility evidence, exact-head CI, local XAMPP evidence and unresolved limitations.  
**Exit:** no P0/P1 blocker remains open; deferred issues are documented and accepted; no deployment/merge implied.  
**Status (29 Dec 2026): CLOSED — AUTOMATED, CHROME, AND LOCAL XAMPP VERIFICATION PASSED (0 OPEN P0/P1 BLOCKERS).** Published [docs/WP11_USABILITY_AND_REGRESSION_SIGNOFF.md](WP11_USABILITY_AND_REGRESSION_SIGNOFF.md) with complete Section 3 flaw-register dispositions, 6-role + public Chrome verification matrix (`47 routes × 4 widths = 188 checks` + `4 auth routes × 4 widths = 16 checks`, `0` JS/HTTP errors, `0` horizontal overflows), local XAMPP stack evidence, and accepted deferred limitations (Gate E human UAT, 60-table schema rework, online portfolio deployment, Windows ClamAV binary for PDF stock evidence, and optional PHP `gd`). Closed remaining `INT-03` (`views/intake/device-fields.php`, `js/intake-wizard.js`), `WRK-09` (`js/workspace-design.js` before `leaflet.js`), `admin/login.php` `<main>` landmark parity, and `tests/consoles-browser.mjs` navigation wait race.

## 7. Priority definitions

- **P0 — Critical:** security/privacy breach, unauthorized role/branch access, data loss/corruption, false consent/signature, financial or custody misstatement.
- **P1 — Core journey blocker:** customer cannot track/understand a repair; intake cannot be completed safely; quote/decision is inaccessible or incorrect; essential role workflow is broken.
- **P2 — High friction:** repeated navigation, cluttered forms, poor discoverability, excessive scrolling, missing autocomplete, confusing file retrieval.
- **P3 — Maintainability/polish:** code organization, non-critical consistency, animation and cosmetic refinements.

Priority is provisional until reproduced and assessed. Do not delay a P0 fix for visual work.

## 8. Recovery session handoff template

Copy this block into the next work session and update it:

```text
Read first: docs/REPAIRTRACK_RECOVERY_CONTROL_PLAN.md
Repository: J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom
Expected branch: integrity-review-2026-12-04
Actual branch:
Actual HEAD SHA:
Working tree status:
Current work package:
Issue IDs in scope:
Source files inspected:
Tests run and exact results:
Local/browser/human verification:
Unresolved risks/questions:
Next safe action:
Do not merge/deploy/migrate real data without separate approval.
```

## 9. Current baseline notes (9 December 2026)

- The branch head at document creation is `6fcdc9f4b6e36db1382c119720cc196de3a2c4e1`. Re-check before relying on it.
- The latest prior change simplified Branch Manager navigation and changed one transfer-navigation capability check. It did not verify the full transfer workflow, analytics, staff permissions or theme first-paint behavior.
- Current intake source still presents multi-device language and the architecture blueprint documents up to five devices in one draft/ticket.
- The issuance page asks staff to provide signed-form image evidence. Schema/source also contain ticket-level signature fields and device acknowledgment records. A customer-facing integrated signing flow has not been established by the inspection recorded for this plan.
- The public landing page has a Track your repair entry point. Public tracking requires private credentials; the handoff and usability need improvement, not weakened access control.
- The repository has a private intake evidence storage helper. File management usability and end-to-end lifecycle still need audit.
- Glance-Quote visibility has been reported as defective. Its exact rendering/permission/state cause remains unverified.
- No code changes for the recovery work packages have been made by authoring this plan. The document and its navigation links are the only intended changes in the planning commit.
- No local XAMPP/browser/human UAT verification is claimed by this document.

## 10. Change log

| Date | Change |
|---|---|
| 2026-12-29 | WP-11 final usability and regression sign-off on `integrate-main-features`: closed `INT-03` conditional `Other device name` hiding/disabling (`views/intake/device-fields.php`, `js/intake-wizard.js`), `WRK-09` deferred theme script ordering ahead of 150 KB `leaflet.js` (`views/console/home.php`, `admin/deliveries.php`, `views/staff/branches.php`), `admin/login.php` `<main>` landmark & decorative `aria-hidden` parity, and `tests/consoles-browser.mjs` `intake_issue.php` navigation wait; verified `WRK-07` (`device-handovers.php` + `device-handovers-browser.mjs`), full 6-role + public 47-route × 4-viewport (`1440/768/390/320px`) Chrome sweep (`188` checks) + 4-auth-route sweep (`16` checks), Gate A/B/C/D checks, and published `docs/WP11_USABILITY_AND_REGRESSION_SIGNOFF.md`. |
| 2026-12-29 | WP-10 codebase maintainability on `integrate-main-features`: published `docs/CODEBASE_MAINTAINABILITY_MAP.md` (dependency map, duplication/complexity inventory, contract-aware incremental extraction plan, naming/organization standard); extracted pure leaf `app/format.php` (`rtParseMoneyCents`, `rtFormatCents`, `rtFormatManilaDateTime`) wired across payments, quotes, valuation, workspace, and GPS location APIs (fixing sub-peso negative centavo formatting `cashAmountText(-50)` → `"-0.50"`); extracted `app/delivery/remittances.php` out of `app/delivery/repository.php`; decomposed monolithic `auditHistoryPage()` (`app/console/audit_history.php`) and `consoleEvidenceRegistry()` (`app/console/evidence.php`); deduplicated ~215 lines of inline Leaflet live-map JS into `window.RepairTrackMap.mountBranchDeliveriesMap()` in `js/leaflet-offline-map.js`; added `tests/maintainability-format-contract.php`. |
| 2026-12-24 | CI & interactive UX stabilization on `integrate-main-features`: fixed deterministic `ORDER BY total DESC, MIN(th.thread_id) ASC` in `app/console/reports.php`; restored Branch Manager `Reports` nav label in `views/workspace/navigation.php`; restricted unsolicited tour auto-launch in `js/rt-tour.js` to public `learn.php` only; deferred `#overview-deliveries-map` via `window.load` + `IntersectionObserver` with hidden-tab poll pause in `views/console/overview.php` and tightened/guarded OSM fetches under `cli-server` in `api/tiles.php`; isolated Glance-Quote to `.rt-estimate-summary` (`views/console/device.php`, `css/workspace-design.css`) and WP-8 card CTA to `Open repair` (`views/console/home.php`); fixed missing `login-bg.jpg` 404 in `admin/login.php`; stabilized navigation waits in `tests/public-browser.mjs` and `tests/reports-browser.mjs`; completed live Chrome interactive walkthrough of WP-5, WP-6, WP-8, and WP-9 at 1440px and 390px. |
| 2026-12-24 | WP-9 private evidence & file management hardening on `integrate-main-features`: added SHA-256/byte-size/MIME integrity verification on read, `X-Frame-Options: DENY`, and `?download=1` attachment mode to `admin/intake_evidence.php` + `app/intake/evidence.php`; added safe collapsible inline previews, download links, and verified metadata to `admin/ticket.php`; built the searchable authorized Evidence Files registry (`staff_home.php?view=evidence`, `app/console/evidence.php`) scoped by role capability (`intake.issue` / `inventory.view`) and active branch assignments; added CLI-only dry-run-by-default `tools/cleanup_intake_evidence.php` and `docs/EVIDENCE_AND_FILE_MANAGEMENT.md`. |
| 2026-12-24 | WP-8 accessible ticket card navigation on `integrate-main-features`: added progressive-enhancement one-record-at-a-time card deck (`js/ticket-card-deck.js`, `views/console/home.php`, `css/workspace-design.css`) across `view=queue` and `view=board` with Previous/Next controls, `aria-live="polite"` position indicator, quick jump pills, `ArrowLeft`/`ArrowRight`/`Home`/`End` keyboard controls, horizontal touch swipe, `?mode=cards` persistence in `consolePageUrl()`/`workspaceReturnQuery()`, and strict `prefers-reduced-motion` fallback; removed misleading fake drag-and-drop script; fixed `Scan QR` button class (`.rt-qr-scan-btn`) for `tests/staff-motion-browser.mjs` parity; normalized `$canonicalRole === RT_ROLE_COURIER` in `views/console/overview.php`. |
| 2026-12-24 | Production hardening (slice 2) on `integrate-main-features`: hardened `app/intake/evidence.php` (`/D` filename anchor + multi-device `photo_2+` verification in `intakeVerifyEvidence()`, called up-front in `app/intake/issuance.php`); fixed `js/intake-signature.js` paper-upload override bug, white export backdrop for dark themes/printing, and async double-submit lock; hardened `js/workspace-drawer.js` with `inFlightPost` guard, 15s `AbortController` timeout, and accessible in-drawer POST error banner; added 15s `AbortController` timeout to `js/leaflet-offline-map.js` and removed hardcoded `RepairTrack-UAT` User-Agent headers from `api/tiles.php` and `api/cache_viewport_tiles.php`. |
| 2026-12-24 | Production hardening on `integrate-main-features`: enabled all 7 GitHub Actions workflows to trigger on `integrate-main-features`; closed WP-3 with covering index `idx_ticket_device_make_model` (`intake_device_suggestion_index.sql`), sargable prefix queries, and MariaDB `EXPLAIN` proof; closed WP-4 under Product Owner–approved Option A with explicit multi-device bundle policy copy across intake, issuance, receipt, and public tracking; added Glance-Quote summary on `views/console/device.php` (WP-6); replaced all legacy-only role checks in `views/console/device.php`, `views/intake/issue.php`, and `views/quotes/editor.php` with canonical capability helpers (WP-7). |
| 2026-12-10 | WP-3 browser coverage: intake browser regression now enters an unlisted manufacturer and prototype model, navigates away and back through the customer lookup flow, and asserts both free-text values remain intact rather than being overwritten by historical suggestions. Exact-head CI pending. |
| 2026-12-10 | WP-3 free-text compatibility: added service regression coverage proving previously unseen make/model strings, make-only values and model-only values remain valid without catalog membership. Exact-head CI pending. Schema review confirms supporting branch/stage and ticket/device join indexes but does not establish efficient normalized-prefix grouping; representative local `EXPLAIN`, data quality and volume latency remain unverified. |
| 2026-12-10 | WP-3 API contract correction: the authenticated make/model suggestion endpoint now returns JSON `401` for missing/expired sessions and `503` if fresh account verification fails, rather than redirecting AJAX requests to HTML. Added a Chrome browser regression for the unauthenticated response and a static route-contract assertion. Exact-head CI pending. |
| 2026-12-10 | WP-4 source-level domain review completed and documented in `docs/INTAKE_TICKET_DEVICE_DOMAIN_DECISION.md`. Recommendation is to retain multi-device tickets provisionally; product owner must confirm whether ticket-level all-device billing and handover are acceptable. No cardinality or schema change made. WP-3 exact-head CI passed on `7c73fe84cb3cc764c1b7841fd47935947d523442`; representative local database performance remains unmeasured. |
| 2026-12-10 | WP-3 partial implementation: added read-only, authenticated make/model suggestions sourced from issued devices in the actor's assigned active branches. Model suggestions are filtered by make; values are escaped, results capped at 10, requests require a two-character prefix and are capped at 30 per session per minute. Free-text entry remains available. Tests cover branch scoping, make/model matching and browser endpoint response. This is historical-data autocomplete, not a normalized/curated catalog; representative-data performance and data quality remain to be reviewed. |
| 2026-12-10 | Latest exact-head CI exposed an intake regression fixture bug: the active-repair test referenced `$before['customer_id']` before loading the draft customer, causing a foreign-key failure and cascading password-reset fixture setup failure. Fixed fixture ordering. Browser check now accepts either valid state (ongoing repair found or none found) and reports rendered page text if neither appears. Re-run exact-head CI before continuing. |
| 2026-12-10 | Added branch-scoped active-repair lookup to intake. Selecting an existing customer and using “Check selected customer” lists their ongoing issued devices in assigned active branches; closed/completed/cancelled repairs are excluded. Staff with repair-view capability can open the existing device record. Integration and browser regressions added; CI pending. This is a partial customer-path improvement, not a customer-device schema migration. |
| 2026-12-10 | Source trace for INT-01/02/10: current intake uses one customer-record selector plus a search input; there is no existing-active-device selection path. `customer_devices` and `ticket_devices.customer_device_id` exist in schema, but intake creation does not link them and draft edits clear the link. Do not implement the requested three-path UI as a cosmetic change; first specify device identity, active-repair matching, historical multi-device compatibility and downstream consumers. |
| 2026-12-09 | Initial consolidated flaw register, invariants, recovery protocol, work packages and session handoff created from the project owner's review and source inspection on the working branch. |
