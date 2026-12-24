# Release, Branching, Operations & Code Style

> Consolidated documentation for **Release, Branching, Operations & Code Style**. Individual legacy/phase-out files were merged here to eliminate clutter.

---

## Section: current-system-status.md

# RepairTrack current system status

**Status date:** 5 December 2026  
**Working branch:** integrity-review-2026-12-04  
**Project:** Student EDP repair-shop management system  
**This is not a production release statement.** The older hosted pilot's deployed commit and host configuration are unknown. This document describes repository source on the working branch only.

## Implemented on the working branch

- PHP/MySQL application with shared staff authentication, session renewal/expiry, password recovery flow and role-specific workspaces.
- Branch-scoped staff accounts and canonical role/capability policy, with legacy role aliases for compatibility.
- Customer/device records, intake drafts, reviewed ticket issuance, condition/accessory details, signed-form acknowledgement and private evidence handling.
- Private customer tracking with code/PIN authentication, estimate decisions, customer-visible progress and per-device conversations/service requests.
- Quote revisions, customer approval/decline, repair-stage gates and technician assignment.
- Technician repair queues, private work notes, parts requests/installation and independent QA review.
- Final bill issuance, counter-cash receipts, paid pickup, eligible bill void/replacement, maker/checker financial exceptions, approved corrections/refunds.
- COD assignment, courier delivery attempts/collection, remittance receipt and independent manager review.
- Branch operations, device custody transfers, parts inventory/stock ledger workflows, reservations, returns, stocktaking, quarantine, transfer loss/recovery and evidence-backed loss valuation pilots.
- Staff activity inbox/read receipts and administrator audit-history views for supported event sources.
- Staff, finance, operational and demand reports with documented date, branch and metric semantics.
- Automated database migration runner, append-only audit triggers, backup/restore tooling and synthetic CI recovery rehearsal.
- Automated PHP/service/browser regressions and the always-on CI integrity workflow.

These are source-level implementation statements. Individual workflows have different test depth; consult the linked workflow docs and CI evidence rather than assuming every edge case is covered.

## Partially implemented or constrained

| Area | Current state |
|---|---|
| Authorization | Canonical policy exists and many routes/services use capabilities; exhaustive endpoint/mutation-role/direct-access inventory is still open. |
| Output safety | Automated scan covers production JS, PHP templates and inline scripts for selected dangerous sinks. Full contextual review of every HTML attribute, URL, document/PDF rendering context remains open. |
| PDF handling | Upload is gated on successful malware scan; scanner failure is fail-closed. Sanitization/content-disarm-and-reconstruction (CDR) is not implemented. Actual host scanner installation, signature freshness and configuration are unverified. |
| Rate limiting | File-backed, locked, bounded and opportunistically cleans expired counter files. It is single-host, not a distributed limiter. |
| Audit integrity | DB triggers reject ordinary UPDATE/DELETE; runtime grant baseline is SELECT/INSERT. A privileged DB owner can still alter schema/triggers; no cryptographic hash chain or external immutable sink. |
| Reports | Gross counter receipts and current outstanding balance are available; no net counter-cash report, consolidated filterable inventory movement report, complete on-hand asset valuation or repair-start-to-completion duration metric. |
| Customer communications | Staff activity inbox/history exists. Automatic customer SMS/email delivery, subscription management, delivery queue/retry and alert monitoring are not implemented. |
| Customer portal credentials | Tracking uses a private code plus a PIN derived from the recorded phone suffix; this is a convenience credential, not strong identity verification. No automatic long-term code expiry; replacement revokes it. |
| Stock and logistics | Controlled pilots exist, but full purchasing, lot-level provenance, general ledger/tax/insurance accounting and all partial-run/device exception paths are not implemented. |
| Accessibility and usability | Responsive and selected keyboard/browser checks exist. Automated tests do not replace human usability/accessibility evaluation; manual UAT is deferred by project constraint. |

## Planned, unverified or not approved

- Complete endpoint authorization and contextual output-sink audit (#72).
- Remaining automated negative tests for all mutation routes, inactive accounts and deactivated branch access.
- PDF sanitization/CDR decision; no commitment to add a heavyweight tool without a justified EDP need.
- Repository branch protection / required status checks. The CI workflow runs, but repository enforcement is not enabled.
- Actual production HTTPS/TLS/proxy and secure-cookie behavior, document root/server rules, filesystem ACLs and private evidence path.
- Actual database account grants and trigger DEFINER identities on any host.
- Actual mail delivery, monitoring/alerting, malware scanner health and backup encryption/rotation/offsite controls.
- Owner-approved data retention, legal holds and disposal schedule.
- Exact hosted/deployed revision and equivalence to this branch.
- Owner-approved cash drawer close/count/sign-off policy.

## Explicitly out of approved EDP scope unless separately approved

Do not add feature proposals merely because they are common in commercial repair platforms. The following are not current deliverables: full purchasing/procurement and supplier payable accounting, ERP/general-ledger/tax/insurance integration, customer loyalty/rewards, marketing/CRM campaigns, native mobile apps, biometric/e-signature platform, AI diagnostics, predictive analytics, advanced warranty/claims platform, and multi-tenant SaaS billing. Revisit only if the project owner maps a specific feature to an approved EDP requirement and accepts its cost and data implications.

## Reports: do not overstate metrics

- “Gross counter receipts” is not net cash and does not subtract every refund.
- Outstanding balance is a current snapshot after bill corrections, receipts and refunds, not period revenue.
- “Average intake to return” is not repair-start-to-completion time.
- Inventory movement history exists in ledgers and is tested, but no consolidated filterable movement report is presented.
- Existing inventory valuation is limited to supported approved transfer-loss exposure; it is not total on-hand inventory asset value.

## Release and deployment boundary

A green CI run verifies selected code paths in disposable CI environments. It does not certify a hosted deployment. No merge, production migration, deployment, live grant change or production/customer-data operation is authorized by this document. Keep all host/provider controls marked outstanding until the responsible operator supplies redacted evidence.

---

## Section: project-milestone-roadmap.md

# RepairTrack project milestones

**Working branch:** `integrity-review-2026-12-04`  
**Planning date:** 5 December 2026  
**Project boundary:** Student EDP project. Prefer deterministic automated checks with disposable databases and synthetic records. Manual UAT is not a gate. No merge, production migration or deployment is authorized by this roadmap.

> GitHub milestone objects could not be created through the connected repository controls in this session. This file is the authoritative interim milestone plan on the existing working branch; create matching GitHub milestones and associate the listed issues when milestone-management access is available.

## Milestone 1 — Application security and customer privacy
**Issue:** [#72](../issues/72)  
**Priority:** P1  
**Status:** In progress

- Finish endpoint-by-endpoint authorization and state-changing method inventory.
- Add direct-access negative tests for every remaining mutation route, inactive accounts and deactivated branch assignments.
- Complete PHP template, inline JavaScript, URL and document-output sink review; retain automated sink scans.
- Keep PDF uploads fail-closed behind malware scanning; decide whether a supported sanitization/CDR tool is justified. Do not describe scanning as sanitization.
- Review dependencies, security headers/CSP, public tracking privacy, reset/session controls and log minimization.
- Record findings with source evidence, severity and regression tests.

**Exit:** No unresolved source-level P0/P1 finding without a documented accepted limitation; all in-scope routes and output contexts are inventoried; relevant CI passes on one exact branch head. Host-specific controls remain separately identified.

## Milestone 2 — Canonical roles and branch authorization
**Issue:** [#68](../issues/68) (closed; preserve as completed baseline), follow-up regressions tracked under [#72](../issues/72)  
**Priority:** P1  
**Status:** Baseline audit closed; regression maintenance continues

- Preserve FRONT_DESK as the merged intake/cashier role and preserve historical account/actor attribution.
- Preserve BRANCH_MANAGER assigned-branch scope and SUPER_ADMIN platform governance separation.
- Maintain maker/checker separation for refunds, reversals, exceptional discounts and write-offs.
- Add regression coverage when routes or capabilities change; test direct URL/POST access rather than relying on hidden navigation.

**Exit:** The approved capability matrix remains enforced by service and route checks; cross-branch, inactive-account and role-escalation negative tests remain green.

## Milestone 3 — Audit, payments and inventory integrity
**Issue:** [#70](../issues/70)  
**Priority:** P1  
**Status:** In progress

- Preserve append-only audit triggers and runtime SELECT/INSERT-only audit expectations.
- Reconcile counter receipts, corrections, refunds, COD collections and courier remittances against source rows.
- Reconcile reservations, issues, installations, returns, transfers, losses and recoveries against stock ledgers.
- Keep daily cash drawer close/count/sign-off as a policy decision; do not invent cashier/manager responsibilities or variance rules.
- Record actual database grants, trigger definers, backup and restore limitations as environment evidence, not source-code claims.
- Obtain owner approval for audit/data retention before implementing any purge.

**Exit:** Critical ledger/concurrency regressions pass; source records reconcile; remaining operational policy and host-only evidence are explicitly recorded.

## Milestone 4 — End-to-end repair lifecycle
**Issue:** [#69](../issues/69)  
**Priority:** P1  
**Status:** Closed for the currently approved and implemented EDP workflow scope

- Preserve the integrated synthetic ticket journey and its intake, customer portal, quote, technician, parts, QA, billing, payment, handover and custody checks.
- Treat external notification delivery/retry, warranty policy, abandoned-property disposition and daily cash close as explicit limitations unless separately approved.
- Reopen only for a reproducible regression or a newly approved requirement, not merely to expand feature count.

**Exit:** Completed by the documented exact-head service/browser regression. Deferred capabilities remain visible and are not represented as implemented.

## Milestone 5 — Reporting and operational correctness
**Issue:** [#73](../issues/73)  
**Priority:** P2  
**Status:** Open

- Reconcile dashboard, operational, financial, inventory and staff summaries to source transactions.
- Verify role and branch scoping, date boundaries, pagination, filtering and empty/error states.
- Keep counter cash and courier remittance totals distinct; avoid double-counting COD.
- Document known report limitations and synthetic reconciliation fixtures.

**Exit:** Report fixtures reconcile to source ledgers and access boundaries; CI covers critical report paths.

## Milestone 6 — Usability, accessibility and responsive workflows
**Issue:** [#73](../issues/73)  
**Priority:** P2  
**Status:** Open

- Check intake, Front Desk, technician, inventory, courier and management flows at mobile and desktop widths.
- Verify keyboard access, labels, focus visibility, contrast, error messages and screen-reader semantics.
- Verify duplicate-submit protection and visible pending, blocked, failed, complete and exception states.
- Verify offline map/tile failures degrade safely without breaking core repair workflows.

**Exit:** Critical screens have repeatable browser/accessibility checks and documented limitations. Manual UAT remains deferred under the project manpower constraint.

## Milestone 7 — Repository integrity and CI controls
**Issue:** [#74](../issues/74)  
**Priority:** P2  
**Status:** Open

- Run critical workflow groups on the exact latest candidate SHA.
- Ensure sensitive file changes trigger authorization, security, migration and lifecycle regressions.
- Review historical branches for useful work before any retirement; do not create additional branches.
- Document runtime/test dependencies, disposable fixtures, schema/config identity and release commit.
- Assess branch protection and commit signing without blocking the student workflow or claiming unsigned commits are verified.

**Exit:** Reproducible test setup, exact-head CI evidence and a documented release-control decision.

## Milestone 8 — Deployment readiness and handover
**Issues:** [#67](../issues/67), [#70](../issues/70), [#73](../issues/73)  
**Priority:** P0 / P2  
**Status:** Source-level documentation consolidated; environment verification pending

- Identify the exact deployed revision if a hosted instance remains in use.
- Obtain redacted evidence for document root/server rules, HTTPS/TLS/proxy, secure cookies, private-storage ACLs, DB grants and secrets handling.
- Verify mail-provider delivery, monitoring/alerting and repository security-alert inventory only if those services are actually configured.
- Document backup scope, encryption, retention approval, restore evidence, incident ownership and recovery procedure.
- Produce concise setup, workflow, architecture, test and known-limitations handover notes.

**Exit:** Every environment-dependent item is verified by its owner, marked not applicable, or explicitly left unverified. No release/deployment is implied by completing source-level work.

## Separate scope gate — optional enhancements
**Issue:** [#75](../issues/75)  
See [EDP scope reconciliation](edp-scope-reconciliation.md) for the candidate-by-candidate disposition. This is an assessment gate, not a feature-delivery milestone. Do not implement excluded proposals without a new, traceable EDP requirement.

## Execution order

1. Milestone 1 — security/privacy.
2. Milestone 2 — maintain authorization regression baseline.
3. Milestone 3 — financial and inventory integrity.
4. Milestone 4 — lifecycle is already closed; maintain its regression.
5. Milestones 5 and 6 — reports, usability and accessibility.
6. Milestone 7 — repository and CI.
7. Milestone 8 — environment verification and handover.
8. Scope gate — assess optional features only after required work is complete.

## Global constraints

- Continue on `integrity-review-2026-12-04`; do not create another branch.
- Do not merge, deploy, migrate production, change live grants or touch production/customer data without separate explicit authorization.
- Use disposable databases, synthetic data and automated service/browser tests.
- Keep the distinction between code-level verification and host/provider verification explicit.

---

## Section: admin-milestone.md

# Administrator intake milestone

This document records the original draft-intake milestone; its old Admin-only wording is superseded by the canonical role policy. Intake registration is a FRONT_DESK capability (including legacy Intake Agent/Cashier aliases). SUPER_ADMIN is platform governance, not ordinary branch intake; BRANCH_MANAGER remains scoped to assigned branches. This milestone does not complete the whole repair-management system.

## Workflow

1. An active FRONT_DESK user signs in. The server checks the password immediately. The browser only displays “Signing in…” during the request.
2. Open the Front Desk workspace and use its intake/saved-draft workflow. Customer lists display totals and use 10-row pagination. Repair, cash and report access follows the user's capabilities and assigned-branch scope.
3. Start intake. Search for an existing customer first, or enter a name and one phone/email contact. Search displays up to 10 matches. Searching again preserves the current selection and device entries. Only the reviewed save action writes the draft.
4. Enter device type, brand/model, reported problem and visible condition. Serial number is optional. Only active branches assigned to the signed-in Front Desk user can accept a draft.
5. Select Review details. PHP validates the fields and renders the review. Confirm the review, then save. Enter on the first JavaScript step advances to device details; it cannot save. Without JavaScript, both entry sections are visible and the same server review is required.
6. Open the draft link from the workbench to edit it. Existing customer contact details are not overwritten. Saved drafts stay at their original branch. Drafts can contain up to five devices. You can remove a device added on the current form before saving. Previously saved devices can be edited in place. Issued records are closed to draft edits.

Customer creation, contact creation, ticket/device changes and the audit entry share a transaction. A failed write rolls everything back. Each form has a session-bound, one-use key that expires after 30 minutes; up to 20 open forms are retained. Repeated submission is rejected. Editing locks the draft and compares its saved version with the database so an older form cannot overwrite a newer change. This protects repeated submissions of a form, not two independently created new-intake forms.

## File responsibilities

| Area | Files |
| --- | --- |
| Session, admin access and CSRF | `app/auth.php` |
| Local login attempt limits | `app/login_throttle.php` |
| Escaping, safe request text, search patterns, password rule | `app/web.php` |
| Login/recovery/logout HTTP handling | `admin/login.php`, `admin/forgot_password.php`, `admin/reset_password.php`, `admin/logout.php` |
| Intake field validation | `app/intake/rules.php` |
| Customer lookup and draft creation | `app/intake/repository.php` |
| Draft loading and transactional edits | `app/intake/drafts.php` |
| Review and save coordination | `admin/intake_create.php` |
| Intake HTML and optional step navigation | `views/intake/create.php`, `js/intake-wizard.js` |
| Dashboard queries, totals and pagination | `app/dashboard_data.php` |
| Dashboard links and rendering | `admin/dashboard.php` |

The HTML works without JavaScript. CSS `[hidden]` applies to every component, and page content is visible by default. The video is decorative, hidden for reduced motion, and paused when JavaScript is available. The obsolete notification event bus, fake login transitions and JavaScript dashboard router were removed.

## Account behavior

Logout is a CSRF-protected POST. GET logout links no longer end sessions. Login limits are five attempts per normalized email and 20 per client IP in 15 minutes, including successful attempts. Files are locked and stored in the PHP temporary directory outside the public site, with hashed identities. Storage failures reject login rather than bypass the limiter. This is a single-server limiter; a distributed deployment needs shared storage and a trusted proxy/IP policy. Expired counters reset on their next use; administrators can prune old files during maintenance.

Unknown accounts still perform a password-hash check to reduce timing differences. This is not a claim of perfectly equal response times. PHP counts password length in Unicode code points: at least 12 characters, no null bytes, and at most 72 UTF-8 bytes for bcrypt. Browser `minlength` was removed to avoid a different counting rule. The same PHP rule applies to reset and administrator creation.

Recovery requires `app_url`, `mail_from`, and a working PHP mail relay in the ignored `config/config.php`. Missing configuration displays an error. The generic public response says an email was requested and does not promise delivery or disclose account existence. A successful `mail()` call only confirms local handoff, not inbox delivery. No real credentials are added to the repository.

## Validation

Executed on an isolated PHP 8.3.6 / MariaDB 10.11.14 runtime with a disposable database and Chromium:

- PHP syntax checks for every PHP source and test.
- Active-admin authentication; wrong password, unknown, disabled and non-admin account rejection.
- Customer paging and literal `%`/`_` searches; formatted phone matching and phone validation.
- New draft, existing-customer reuse, draft edits, stale-version rejection, issued/unassigned draft rejection.
- Injected device-write failure rolls back the customer and ticket transaction.
- Unicode password limits, password reset and token reuse rejection.
- Account attempt limit and administrator creation CLI.
- Public password-reset throttling by client IP and normalized email; the sixth same-address request and twenty-first same-IP request are rejected with HTTP 429 and a 15-minute Retry-After.
- Concurrent reset issuance is serialized on the staff user row so simultaneous requests cannot invalidate the link just sent by another request.
- Real browser login without an artificial delay; tab links and reload state; pagination.
- Enter navigation, server review, tampered review rejection, duplicate submission rejection, editing and mobile width.
- POST logout, CSRF failures, idle-session expiry, JavaScript-disabled login/intake/navigation.
- Injected dashboard query failure, missing recovery configuration, recovery email captured by a local sink, and reset through the browser.

Mail tests use a local sink and never contact an external provider. A focused password-reset throttle browser regression is integrated into `.github/workflows/staff-activity.yml` under `admin-password-reset-throttle`; it verifies the per-address and per-IP 429 limits against a disposable database. The older `tests/admin-browser.mjs` is a legacy UI script and is not part of the current CI contract; its Admin-only intake assumptions were superseded by the canonical role model. Current intake and cross-role browser checks run in their dedicated suites. CI verifies the code on its Linux PHP/MariaDB runner. MySQL 8 is not separately certified by this milestone. A Windows/XAMPP-specific rehearsal is not a project requirement.

### Repeating tests

Use a disposable copy of the site and a fresh database named `repairtrack_test_admin`. In copies of `tests/fixtures/demo/create_demo_database.sql` and `tests/fixtures/demo/seed_demo.sql`, replace every `repairtrack_demo` with `repairtrack_test_admin`, then import them in that order. Point only the disposable site's ignored `config/config.php` at that database. Do not use live data.

Run `php tests/admin-intake.php` once against the fresh fixture. It deliberately inserts and edits records. Run `node tests/login-regression.cjs` from the site root for the small JavaScript regression check.

For a focused password-reset browser repeat, run `node tests/password-reset-throttle-browser.mjs` against a disposable local PHP/MySQL installation after preparing `config/config.php`, a disposable schema and a local URL. The CI workflow prepares this fixture automatically. Do not point it at live data.

## Remaining work

The follow-up [ticket issuance milestone](ticket-issuance.md) adds consent/signature uploads, accessory and evidence checks, and linked ticket receipts. Issued records and customer summaries remain read-only. Multi-device draft editing, branch transfers, technician/cashier access, assignments, repair-status changes, quotes, payments, inventory operations, notifications/history UI, and richer analytics remain outside this milestone. The prototype's screens do not imply that these PHP workflows are implemented.

The Access-Accounts, Intake-Tracking and Dashboards-Reports changes are grouped into separate commits, then synchronized to the tested integrated result on Simplified-System. Main is not changed. Other category branches retain their existing heads until their work needs the shared updates.

---

## Section: main-release.md

# Main release — 15 November 2026

Main incorporates the application history through Database-Migrations (`aea76fe80042e85434c36c7dc64dfde885f8f7a1`). Its source includes Simplified-System, Customer-Portal-and-Consoles, Staff-Workspace, Quote-and-Approval and the older application-category branches. No main-only changes are discarded. Demo-System and Google-Maps-Tracking remain separate; their prototype behavior is not advertised as working PHP functionality.

## Included

- Shared staff login/recovery, branch-scoped accounts and activation.
- Reviewed intake, draft editing, evidence and ticket issuance.
- Staff queues, status board, history, ten-row pagination and search.
- Technician capacity, first repair start timestamps and repair-start trends.
- Private customer tracking with replaceable short code/PIN access and legacy-code support.
- Quote drafts, revisions, staff-recorded customer decisions and approval-to-repair handoff.
- Read-only cashier bill lookup and command-line database upgrades.
- Shared interface, accessibility and mobile-layout fixes.

## Update your local copy

Save or commit local changes first, then run:

```bash
git fetch origin
git switch main
git pull --ff-only origin main
```

Keep your ignored `config/config.php`. Back up the configured database and pause application writes. In Git Bash with XAMPP:

```bash
/c/xampp/php/php.exe tools/migrate.php
/c/xampp/php/php.exe tools/migrate.php --apply
```

Confirm the database name. No demo seed import is required. If your local main has its own commits and the pull refuses to fast-forward, inspect them instead of resetting or force-pulling. See [migration instructions](migration-runner.md).

This GitHub update does not change your local or hosted database automatically. A fresh installation still follows the README schema/config/admin setup.

## Verification and remaining scope

The release check uses a disposable database and covers PHP syntax, migration status/apply/rerun/recovery, staff permission boundaries, intake, assignment, repair stages, public tracking, quote approval, and desktop/mobile/no-JavaScript flows. Testing uses PHP 8.4 and MariaDB 11.8; confirm deployment on your target XAMPP/MySQL version.

Payment recording, stock operations, final handover/closure, customer self-approval, automated repair alerts and live mapping are not completed production workflows. See [system gaps](system-gaps.md). Branch names such as Payments-Inventory do not imply those workflows are complete. No branches are deleted by this integration.

---

## Section: release-webroot-guardrail.md

# Release webroot guardrail — Apache review candidate

**Branch:** `Release-Webroot-Guardrails`, independently cut from tested `MVP-Stabilization` commit `3e905ff`. **Status:** proposed defense in depth for review, not merged and not applied to a host. The current `MVP-Stabilization` branch is independently changing; resolve any merge conflicts after current work stabilizes.

## What is actually protected

The root `.htaccess` blocks HTTP requests for code-support directories (`app`, `config`, `database`, `docs`, `tests`, `tools`, `views`, `storage`, `.git`, `.github`), dotfiles except `.well-known`, and common source, secret, backup and log extensions. It disables directory listing. Public entry points (`index.php`, `track.php`, `admin/*.php`) and static UI assets are not blocked. PHP `require`/filesystem access is unaffected. It adds no user-facing features, data modifications, DB changes or secrets.

**Preferred architecture:** deploy a distinct public document root with private code, configuration and customer evidence outside it; use server/vhost-level deny rules. The included `.htaccess` is a compatibility guard for older all-in-one Apache layouts, not a substitute.

## Local verification

Run `bash tests/webroot-guardrail.sh` on an isolated **Linux machine with Apache 2.4, mod_rewrite, curl, and permission to start a temporary localhost listener**. The script creates an ephemeral web root containing only synthetic marker files, starts Apache on localhost, asserts allowed and denied status codes and stops it. It does not contact the pilot, require MySQL, read actual configuration or modify production content. A corresponding branch-scoped GitHub Actions job runs the same test on Ubuntu.

The test does **not** execute PHP or demonstrate correct PHP handler configuration, TLS, cookies, session protection, filesystem permissions outside the public root, authentication, rate limiting or production server rules. It tests Apache `AllowOverride All`; shared hosts may disable or override relevant directives. No successful result proves production security.

## Mandatory authorized host review

1. Obtain deployment owner authorization and redacted host control panel settings: deployed revision, document root, Apache compatibility, rewrite module availability, `AllowOverride` support and whether per-directory `Options` directives are allowed.
2. Back up the existing redacted server configuration before attempting any change; check for existing host-managed `.htaccess` entries. **Do not overwrite an operational host file or activate the candidate blindly.**
3. Use a separate authorized **staging copy with fictional accounts only**. Confirm actual PHP executes rather than being served as source, normal public/admin resources load, error pages work, and synthetic forbidden marker files cannot be downloaded. Never use real customer evidence for a negative test.
4. Confirm actual private intake/signature/stock files and secrets are physically outside the served root; this rule does not move or back them up.
5. Have the host owner approve or reject integration, record a reversible deployment and rollback, then repeat validation against the exact deployed revision. A denial from a different environment is not a production verification.

## Failure and rollback criteria

If the rule produces a 500 error on the host, disables critical login, receipt, tracking, ACME verification or necessary public assets, revert the staging change immediately and fix the server compatibility issue offline. If actual code, credentials or private files are discoverable by HTTP, treat as a security incident under the owner's policy; preserve redacted evidence and do not disclose the files in chat or issues.

### Release boundary

No merge to `main` or `MVP-Stabilization`, no webserver changes and no production deployment are authorized by this documentation. Human UAT, Windows/XAMPP restore, and real host security evaluation remain separate release gates; see `docs/mvp-windows-acceptance-handoff.md` and `docs/mvp-deployment-security-register.md`.

---

## Section: mvp-recovery-rehearsal.md

# RepairTrack — automated backup and recovery evidence

**Updated:** 4 December 2026  
**Status:** Disposable CI recovery verified. Windows/XAMPP-specific rehearsal is not a project requirement. No production disaster-recovery capability is claimed.

## Verified recovery implementation

The CI workflow creates a fictional repair lifecycle in a disposable MySQL schema, then exercises `tests/mvp-backup-restore.sh`. The script is deliberately CI-only and refuses to run unless the GitHub Actions disposable-runner guard is present.

The automated recovery check:

1. Requires the exact disposable source schema and a destination schema that does not already exist. It refuses to overwrite a destination.
2. Dumps schema, data, triggers, routines and events using a consistent transaction snapshot.
3. Copies the intake and inventory evidence directories separately into a temporary private backup.
4. Restores SQL into a newly created isolated schema and restores both evidence directories into new locations.
5. Compares base-table names and row counts, closed-ticket state, customer custody, settled counter-payment totals and database-referenced intake evidence.
6. Compares SHA-256 manifests for private evidence files.
7. Removes only the disposable restore schema and temporary CI artifacts. It does not upload database dumps or private evidence as workflow artifacts.

## Latest completed source checkpoint

The full synthetic single-ticket journey, SQL/private-evidence restore and exact-head workflow group passed on:

`22dea07e8ae3512766b27f400cf623a8381d798d`

- [MVP dashboard usability regression — 47320186680](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47320186680)
- [Staff activity isolation — 47320178521](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47320178521)
- [PHP shop workflow checks — 47320186582](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47320186582)

The restore job compared **56 base tables**, matching names and row counts, the closed ticket, returned custody, the PHP 3,025 payment ledger, database-linked intake evidence and exact private-file SHA-256 hashes.

This is repeatable automated evidence for the repository's code and migration path. It is not a test of a live customer database or of backup infrastructure that is not part of this student project.

## Cross-platform implementation notes

The application runtime uses PHP filesystem APIs (`realpath`, `is_file`, `is_readable`, `is_writable`, `move_uploaded_file`, `DIRECTORY_SEPARATOR`) and PDO MySQL rather than hard-coded Linux-only paths for private evidence. Configuration examples include Windows-style private storage paths.

Important platform semantics are documented rather than treated as a separate acceptance gate:

- Windows does not enforce Unix `chmod(0600)` or `mkdir(0700)` modes in the same way. On Windows, NTFS ACLs must restrict the private evidence directories to the PHP/Apache service identity and authorized backup operators.
- The login/tracking attempt limiter uses `sys_get_temp_dir()` and `flock()`; it is a single-host limiter. It is not a distributed limiter for multiple web nodes or shared hosting.
- The CI restore harness is Bash/GNU-tool based and runs in Linux CI. That test harness is not the application runtime and is not represented as a native Windows backup utility.
- MySQL/MariaDB version, PHP extensions and database privileges must match the requirements of the selected installation. The runtime requires PDO MySQL, Fileinfo for evidence MIME inspection, and the configured PHP extensions used by the application.
- Paths must resolve outside both the application directory and the configured document root. A Windows private path such as `C:/repairtrack-private/intake` is supported by the configuration model; its actual ACL is controlled by the host operator.

These are configuration and operating-system differences, not a requirement to conduct a separate XAMPP rehearsal for this EDP project.

## What automated recovery does not prove

- Backup encryption, offsite copies, access logging, rotation, legal retention, RPO/RTO or recovery from a damaged live host.
- Consistency of a live database and separately changing evidence folders without a coordinated snapshot/quiet-window strategy.
- Actual permissions on any external Windows or Linux host.
- Availability of the original server-held configuration and `intake_hmac_key`; real secrets must never be included in CI artifacts.
- Human usability, accessibility or manual UAT sign-off.

## Safe recovery invariants

For any future operator-run recovery, keep these invariants:

- Never restore over the source database or source evidence directory.
- Restore into a new isolated schema and new private directories.
- Preserve the original HMAC key as protected secret material; do not put it in Git or issue comments.
- Keep private evidence and backups outside the document root.
- Reconcile table/row counts, financial totals, custody, repair history and evidence hashes before switching an installation to a restored copy.
- Do not use the CI-only script against a real installation; it intentionally refuses to run outside the disposable GitHub Actions environment.

## Scope decisions

- **Windows/XAMPP rehearsal:** removed as a project requirement. Source portability and automated CI are the acceptance basis for this student project.
- **Manual UAT:** remains deferred under the project's manpower constraint; automated tests do not claim human usability sign-off.
- **Production deployment:** not planned or authorized by this recovery evidence. If deployment is later proposed, the owner must separately define actual host backup, permissions, retention and recovery objectives.

Related: [Database privileges and retention](database-privileges-and-retention.md) · [Security register](mvp-deployment-security-register.md) · [MVP test report](mvp-test-report.md).

---

## Section: mvp-windows-acceptance-handoff.md

# RepairTrack — cross-platform setup and storage notes

**Updated:** 4 December 2026  
**Purpose:** Implementation guidance only. This file retains its historical filename so existing links do not break. It is not a Windows/XAMPP acceptance plan, UAT requirement or release gate.

## Current source baseline

The current integrity candidate is maintained on `integrity-review-2026-12-04`. Use the current branch head when reviewing source; do not check out the historical November branch or SHA referenced by older versions of this document.

The latest completed full recovery checkpoint is `22dea07e8ae3512766b27f400cf623a8381d798d`, with a 56-table SQL/private-evidence restore and matching evidence hashes in disposable Linux CI. See [automated recovery evidence](mvp-recovery-rehearsal.md).

## Runtime portability

The PHP application uses PHP filesystem and PDO APIs for normal runtime work. Private evidence storage is configured through:

- `intake_storage_path`
- `inventory_evidence_path`

The sample configuration includes Windows paths such as `C:/repairtrack-private/intake` and `C:/repairtrack-private/inventory-evidence`. PHP accepts forward slashes in Windows paths; the application joins filenames using `DIRECTORY_SEPARATOR` after resolving the configured directory with `realpath()`.

The runtime checks that evidence directories exist, are writable, and resolve outside both the project and the document root. Upload handling verifies that the source is a genuine PHP upload, inspects actual MIME/content, limits file size and image dimensions, generates random stored names, and verifies hashes before authorized reads.

## Windows-specific permission semantics

Unix permission modes passed to `chmod()` and `mkdir()` are not equivalent to Windows NTFS ACLs. On Windows, configure the private directories so that:

- The Apache/PHP service identity can read/write only the directories needed by the application.
- Ordinary local users and unrelated services cannot browse or modify private evidence.
- Backup operators have only the access required for controlled backups.
- Neither private directory is under `htdocs` or any other document root.

The application cannot provision or verify NTFS ACLs from repository code. This is an operating-system configuration responsibility, not a reason to block the student project on a separate XAMPP rehearsal.

## PHP and database prerequisites

Use a supported PHP runtime with the extensions required by the source:

- `pdo_mysql` for MySQL/MariaDB connections.
- `fileinfo` for evidence MIME inspection.
- `mbstring` for Unicode validation and string handling.
- A writable PHP temporary directory for the single-host file-backed attempt limiter.

Use MySQL/MariaDB compatible with the schema and migration SQL. The migration runner requires its separate CLI credential; normal web requests use only the runtime credential. The one-time setup credential is separate again. Never put setup or migration credentials in web-facing configuration served as a static file; keep `config/config.php` ignored and outside public access.

## Single-host throttle boundary

`app/login_throttle.php` stores hashed attempt identities in `sys_get_temp_dir()` and uses `flock()` to serialize updates. This is a single-host limiter. It is not suitable as a distributed rate limiter across multiple web nodes. The code now applies the same limiter to login, staff activation, customer tracking and public password-reset requests. Multi-node hosting would require a shared atomic limiter.

## Not part of this document

- No manual UAT cases are being assigned here.
- No Windows/XAMPP restore rehearsal is required for project completion.
- No production host, real customer data, production database or external mail provider was accessed.
- The Linux CI backup/restore script is a disposable test harness, not a native Windows backup tool.
- Actual host ACLs, HTTPS termination, mail transport and monitoring are not certified by source review.

For the current verification status, see [automated recovery evidence](mvp-recovery-rehearsal.md) and [application security register](mvp-deployment-security-register.md).

---

## Section: branch-map.md

# RepairTrack branch history (historical)

This file records the earlier feature-branch consolidation plan. It is **not** the current development workflow or a statement that the listed branches are active release targets.

## Current source of truth

The current integrity-review work is on the existing branch:

- Branch: integrity-review-2026-12-04
- Project status: [current system status](current-system-status.md)
- Approved roles: [role permissions and workflows](role-permissions-and-workflows.md)
- Security limitations: [security controls and limitations](security-limitations.md)
- CI/release controls: [CI integrity and release acceptance](ci-integrity-and-release-acceptance.md)

Do not use the historical category-branch instructions below to create or switch branches for current work. Continue on the existing authorized working branch unless the project owner explicitly changes that instruction.

## Historical consolidation context

Earlier project work used category names such as Access-Accounts, Intake-Tracking, Repair-Operations, Branches-Logistics, Payments-Inventory, Notifications-History and Dashboards-Reports. Those names describe the former planning layout, not independent production applications or guaranteed feature-complete backends.

The standalone Demo-System and prototype material were separated from the PHP application during earlier consolidation. Old references to main being unchanged, Simplified-System being the integration branch, or feature branches being the required next work area are historical and must not be interpreted as current branch guidance.

Legacy branches and prototype history may remain in GitHub. This document does not authorize deleting, renaming, merging or rewriting any branch. Branch cleanup requires explicit repository authorization and a verified preservation review.

## Current rule

Make changes only on the existing integrity-review-2026-12-04 branch for this work. Do not create additional branches. Do not merge or deploy.

---

## Section: branch-management.md

# Branch management

## Scope

The Super Admin global branch directory provides the branch-profile governance workflow. Branch Managers cannot create, edit, activate, deactivate or globally list branches. It is separate from storage-location setup: a branch is an organization/workshop location; a bin or workbench is a physical custody point inside a branch.

The current implementation supports:

- Create a branch with a unique code, name, address, phone and email.
- Review details before writing.
- Edit an existing branch profile.
- Activate or deactivate a branch without deleting its history.
- Store optional verified latitude/longitude values and show all geocoded branches together on a Google Maps JavaScript API map, with a Google Maps directions link for each branch.
- Audit create, update, deactivate and reactivate actions.
- Reject stale profile submissions using a fingerprint of the stored branch values.
- Keep both the page and direct branch service reads/writes Super-Admin-only, and reject invalid CSRF or expired/replayed forms.
- Do not automatically assign Super Admin accounts to branches. Global governance does not imply operational branch membership; operational access requires an explicit, separately managed assignment.
- Block deactivation while the branch has open repair tickets or active staff assignments.

## Coordinate migration rollback

The coordinate migration adds two nullable columns and does not rewrite existing branch records. The preferred rollback is an **application rollback only**: restore the prior application revision while leaving `latitude` and `longitude` in the database. Older application code can ignore these nullable columns, and this preserves any coordinates entered after the migration.

Do not drop either column as part of routine rollback. Dropping them destroys saved coordinates. If a schema-level rollback is specifically required, first take and verify a database backup, export the complete branch coordinate set keyed by `branch_id`, and verify the export row count and checksum. Only then, during a write-paused maintenance window, may an operator remove the columns. Retain the export with the backup and restore the columns plus values before deploying any revision that expects them. This is a manual recovery procedure, not an automatic down-migration.

Example preservation query (run against the selected RepairTrack database and store the output securely):

```sql
SELECT branch_id, branch_code, latitude, longitude
FROM branches
ORDER BY branch_id;
```

After an application-only rollback, verify that the previous application can load the branch directory and that branch records, tickets, staff assignments and audit history remain intact. Do not use test coordinates as real branch data.

## Safety boundaries

- Branch records are never physically deleted.
- Existing repair, custody, payment and audit records are retained.
- Deactivation does not automatically move tickets, staff, inventory or storage locations.
- Staff must be reassigned/deactivated and open repairs completed/transferred before deactivation.
- Coordinates are optional and must be confirmed from the actual shop location; the project does not guess a location from the town/address.
- This does not yet provide a branch transfer wizard, branch-specific operating hours or service coverage.

## Acceptance

The disposable-database regression checks profile and coordinate validation, create/update, coordinate persistence, stale-write rejection, active-staff deactivation denial, deactivate/reactivate and audit history. The migration runner adds nullable coordinate columns to existing databases. The Playwright scenario exercises the Super Admin page, review/save flow, edit, deactivation/reactivation, invalid and missing coordinates, multiple markers on one shared map, CSRF rejection and 390px/320px overflow checks. The browser suite uses a controlled Google Maps API stub because external requests are blocked in CI; this verifies map initialization, marker count, popup content and fallback behavior, not live Google map delivery. CI evidence is required before marking the milestone accepted.

## Remaining branch work

Add real verified coordinates for the actual Sogod service locations once those locations are confirmed. Do not invent or reuse test coordinates as production branch data. Do not embed a Google Maps API key in source control. The shared map uses the Google Maps JavaScript API. Set `google_maps_api_key` in the ignored `config/config.php` file (copy the updated `config/config.example.php`) to enable the embedded map. In Google Cloud, enable Maps JavaScript API, attach a billing account, and restrict the key to the exact HTTP referrers used by the local or hosted application. The browser key is necessarily visible to visitors; referrer restrictions and API restrictions are the protection, not secrecy. Never commit the key. If it is absent or Google Maps fails to load, the branch directory and Google Maps directions links remain available. The project does not geocode branch addresses automatically: administrators must enter verified coordinates.

---

## Section: branch-cleanup.md

# Legacy branch cleanup

All listed heads were verified as ancestors of Simplified-System at 39011d5382a740887369bffa43fe6d5bad69ed7e on 2026-11-13. Demo-System preserves that history.

Deletion is pending: the connector has no branch-delete operation, command-line Git has no write credentials in this session, and the browser is signed out.

Run this in Git Bash inside your authenticated local repository. It deletes only the named remote references, atomically. Each lease rejects deletion if that branch has changed since inspection. Main, Simplified-System, Demo-System and the category branches are not targeted.

```bash
git push --atomic \
  --force-with-lease=refs/heads/System-Consolidation:5158907479f9bf8af461fd2b29ed796f5cda6f7c \
  --force-with-lease=refs/heads/feature/beginner-readable-code:2349cceb1e16cb1d23efa69f6434f4bee42b20d2 \
  --force-with-lease=refs/heads/feature/code-readability-cleanup:a1c344c7379af968aa82af7937ad3d99aaf479a4 \
  --force-with-lease=refs/heads/feature/repair-alert-delivery:4fc90390a1396576b4e8d10db3e05aa9c5452c52 \
  --force-with-lease=refs/heads/feature/simple-access-activity:5158907479f9bf8af461fd2b29ed796f5cda6f7c \
  --force-with-lease=refs/heads/feature/simple-foundation:25ba69f2924f832cb90db95942c9aca7a6b4788b \
  --force-with-lease=refs/heads/feature/simple-intake-tracking:5158907479f9bf8af461fd2b29ed796f5cda6f7c \
  --force-with-lease=refs/heads/feature/simple-quotes-cash:5158907479f9bf8af461fd2b29ed796f5cda6f7c \
  --force-with-lease=refs/heads/feature/simple-repair-custody:5158907479f9bf8af461fd2b29ed796f5cda6f7c \
  --force-with-lease=refs/heads/feature/simple-reports:5158907479f9bf8af461fd2b29ed796f5cda6f7c \
  --force-with-lease=refs/heads/feature/sogod-branch-maps:10a5f7a7178aae603c8de5d04f91e92aacc52b9f \
  origin \
  :refs/heads/System-Consolidation \
  :refs/heads/feature/beginner-readable-code \
  :refs/heads/feature/code-readability-cleanup \
  :refs/heads/feature/repair-alert-delivery \
  :refs/heads/feature/simple-access-activity \
  :refs/heads/feature/simple-foundation \
  :refs/heads/feature/simple-intake-tracking \
  :refs/heads/feature/simple-quotes-cash \
  :refs/heads/feature/simple-repair-custody \
  :refs/heads/feature/simple-reports \
  :refs/heads/feature/sogod-branch-maps
```

After success, run `git fetch --prune` to remove stale remote-tracking names. This does not delete local branches. If a lease fails, inspect new work before retrying; do not remove the checks.

---

## Section: code-style.md

# Reading and formatting the code

Use two spaces for JavaScript, CSS and HTML, and four spaces for PHP. Functions use separate lines for their bodies. Keep related statements together and add a blank line between distinct steps. Comments explain the purpose or a non-obvious rule; they should not repeat each statement.

## Where to look

- `admin/`: PHP page entry points for login, password reset, dashboard and intake.
- `app/`: server-side authentication, database access and business rules.
- `app/intake/rules.php`: intake defaults and validation.
- `app/intake/repository.php`: intake SQL and the transaction that saves related records together.
- `views/`: page markup; `css/` and `js/`: page appearance and browser behavior.
- `demo-prototype/`: a separate demonstration. Its sample records are saved in browser storage, not the PHP database.
- `database/`: database setup scripts. This readability cleanup does not change tables or columns.

## Repeat the formatting

From the repository folder, install the formatting tools locally:

```sh
npm install --no-save --package-lock=false prettier@3.9.10 @prettier/plugin-php@0.26.0
npx prettier --write "**/*.{php,js,css,html}"
npx prettier --check "**/*.{php,js,css,html}"
```

The editor settings are in `.editorconfig`; formatter settings are in `.prettierrc.json`. Third-party QR code source is excluded to keep the supplied library unchanged. SQL scripts retain their existing readable layout. Long HTML strings inside JavaScript are kept intact because changing their whitespace can change the rendered page.

When changing a function, read its callers first, keep its inputs and return values clear, and update any comment that no longer matches its behavior.


