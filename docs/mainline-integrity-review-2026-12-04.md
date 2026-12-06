# Mainline integrity review — 4 December 2026

**Reviewed main SHA:** `685c55885f9271cf5f19312f5b43561405b953dc`  
**Review branch:** `integrity-review-2026-12-04`  
**Reference role branch:** `role-model-approved-2026-12-03` at `206c3e7f06d06eabed4d8b770c66628e8350ad9f`  
**Scope:** source, schema, migration, workflow and existing CI evidence inspection. No live database, deployment, or production operation was performed.

## Executive result

**Mainline is not yet verified against the approved role and financial-control model.** The latest main commit message describes a Front Desk consolidation and Super Admin / Branch Manager separation, but the inspected PHP and schema still implement the legacy role model. The working integration branch has selectively ported the canonical capability policy, compatibility migration and financial exception controls from the separate role-model history. The histories remain separate; do not bulk-merge or merge this draft PR into main until exact-head verification is complete.

Do not treat this review as a production acceptance certificate. The review branch now contains a non-enforcing canonical role/capability policy, additive compatibility schema, regression contracts, and a migration dependency sequencing repair. No existing controller or domain service has been switched to the new policy; the mainline runtime authorization behavior remains unchanged.

## Confirmed findings

### 1. Role-model implementation mismatch — critical

At reviewed main SHA:

- `database/schema.sql` defines only legacy role values: `ADMIN`, `MANAGER`, `INTAKE_AGENT`, `CASHIER`, `TECHNICIAN`, `COURIER`, and `VIEWER`.
- `app/auth.php` and service/controller checks still use literal legacy role names.
- `app/staff/repository.php` offers `MANAGER`, `CASHIER`, `TECHNICIAN`, `COURIER`, and `VIEWER`; it does not create canonical `BRANCH_MANAGER` or `FRONT_DESK` identities.
- `admin/staff_home.php` still has separate Intake Agent and Cashier role descriptions.
- `app/console/repository.php` still allows the old `INTAKE_AGENT` and `CASHIER` names in operational role checks.

The commit message's role consolidation is therefore not fully represented in the inspected schema, staff management, and service authorization.

### 2. Financial maker-checker workflow absent from main — critical

At reviewed main SHA, `app/payments/repository.php` still exposes direct legacy bill void and bill-change/refund functions. The repository does not contain the `repair_bill_exception_requests` migration/table or the corresponding persisted request/approval service found on the role-model branch.

This means a role rename alone would preserve direct privileged mutation paths. Refund, void, correction, discount and write-off must not be granted to a new role until an independent, same-branch approval workflow is the active controller-to-service path.

### 3. Role-model branch is useful but not merge-ready

The separate branch `role-model-approved-2026-12-03` contains:

- `app/authorization/policy.php` with canonical roles, legacy aliases and explicit capabilities.
- `database/migrations/role_model_compatibility.sql` and role-aware fresh schema.
- A documented role/capability matrix.
- Persisted financial exception request/approval implementation and disposable-MySQL regression coverage.
- Branch-specific stock shelf and stocktake authorization work.

However, the policy file itself documents that it is not a universal authorization layer. The branch's own authorization inventory explicitly leaves several service families incomplete, including transfer, loss, recovery, valuation, acquisition-cost, evidence, reporting/audit and staff governance paths. The branch is not an integrated replacement for main.

### 4. Existing role-branch browser CI failure — confirmed

GitHub Actions run [47104978657](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47104978657) on role-branch SHA `206c3e7f06d06eabed4d8b770c66628e8350ad9f`:

- Disposable MySQL preparation succeeded.
- PHP payment/pickup and migration regression step succeeded.
- Chrome workflow failed during the cross-branch transfer/evidence journey.
- The earlier server-log failure came from a browser fixture using the legacy Admin/Super Admin identity for an operational transfer/valuation view. The fixture was corrected to use explicitly assigned Branch Managers; unauthorized financial-loss history now returns a generic unavailable response.
- Related transfer route/service gates still contain legacy `ADMIN` / `MANAGER` checks. This is an authorization integration/test-fixture mismatch, not evidence that Super Admin should be granted the operation.

This is now corrected in the service and disposable regression fixtures without weakening the authorization boundary.

### 5. Mainline CI evidence gap

No GitHub Actions run was returned for reviewed main SHA `685c55885f9271cf5f19312f5b43561405b953dc` in the inspected run lookup. Earlier passing CI runs documented in requirements files belong to other commits and do not prove this main SHA.

### 6. Positive source observations

- `app/auth.php` uses strict-mode, cookie-only sessions; HttpOnly and SameSite=Lax cookies; session ID regeneration on successful login; inactivity expiry; active-account revalidation; and a credential fingerprint to invalidate sessions after password/email changes.
- `.htaccess` disables directory listings and denies direct access to internal source, configuration, database, docs, tests, tools, storage and common secret/backup file types.
- `config/config.example.php` documents private evidence storage outside the web root and a private HMAC key.
- Public tracking uses an explicit customer-safe column list and requires PIN verification for short-code access.

These are positive source observations only; they do not replace host-level verification of HTTPS, Apache configuration, filesystem permissions, MySQL settings, rate limits, backup/restore and actual deployment configuration.

### 7. Session lifetime documentation mismatch — medium

`app/auth.php` currently expires staff sessions after 30 minutes and refreshes `last_activity` on every request. The workflow blueprint describes a 60-minute meaningful-inactivity timeout and explicitly excludes background polling from extending a session. This discrepancy needs a focused session-policy change and tests; do not change the timeout or polling behavior as part of the role/schema foundation.

### 8. Migration dependency sequencing defect — confirmed by CI

The first exact-branch run exposed an existing migration-runner defect: it snapshots the pending migration list once. When `customer_interactions.sql` creates the interaction tables, the dependent `customer_request_categories.sql` becomes pending only afterward, so the same run stops with an incomplete-upgrade error. The role foundation itself was reported ready and the policy contract passed. The runner is being changed to re-evaluate pending migrations after each file and stop if a selected migration fails to resolve its own condition. The existing disposable migration suite asserts the category column after upgrade, so this repair is covered by the same test.

### 9. Stale legacy Front Desk test expectation — confirmed and aligned

The existing workspace service and navigation already allow both `INTAKE_AGENT` and `CASHIER` to open intake and cash workflows, consistent with the approved Front Desk permission merge. `tests/staff-workspace.php` still asserted that Intake Agent must be denied the cash desk. That stale assertion caused a separate CI failure after the migration runner was repaired. The regression now asserts the approved combined Front Desk capability while keeping the two user identities separate. This does not merge accounts or change historical actor IDs.

### 10. Front Desk repair-queue overreach and fail-open role fallback — corrected on the integration branch

The existing `consoleView()` used a broad default view list, so a Cashier identity could open repair queue/board/history views. The approved Front Desk role must not inherit repair-queue management. The integration branch now limits legacy Intake Agent and Cashier identities to overview, drafts and cash views, keeps their shared intake/cash permissions, and sends unknown or not-yet-integrated canonical roles to the overview only. Regression checks cover Cashier and Intake Agent queue denial plus Super Admin/unknown-role fail-closed behavior. This is a narrow workspace boundary; other controllers and direct service methods still require the full capability migration.

### 11. Billing service capability integration — first domain slice

`app/payments/repository.php` now loads the canonical role policy and checks explicit capabilities for billing access, final-bill issuance, counter payment recording and counter pickup completion. Legacy aliases are normalized by the policy, so `MANAGER` maps to Branch Manager and `INTAKE_AGENT`/`CASHIER` map to Front Desk without rewriting account rows. This closes an important role-only gap: Super Admin (`ADMIN`) no longer inherits branch cash-desk access or bill-issuance capability, while Branch Manager can issue a bill but cannot collect counter payment or complete pickup; Front Desk can collect payment and complete pickup but cannot issue final bills.

Existing branch-assignment SQL remains mandatory for every bill/ticket read and write; the new capability checks do not grant cross-branch access. Disposable payment/pickup regression now includes explicit capability assertions for legacy and canonical role behavior.

**Deliberately not migrated in this slice:** bill voids, corrections, refunds and financial exception approval. Those paths need the complete maker-checker design and must not be casually mapped to a role-only permission. The policy matrix currently needs explicit approved capabilities for these actions before they can be migrated safely. The same applies to quote review/customer decision flows and the inventory valuation approver path.

### 12. Quote service capability integration and Front Desk data minimization

`app/quotes/repository.php` now uses the canonical policy for quote preparation/review and customer communication. Technician and Branch Manager retain the capabilities assigned in the approved matrix; Front Desk identities can record customer quote decisions but cannot prepare or share technician estimates; Super Admin receives neither branch quote capability by default.

To avoid reopening the repair-detail boundary fixed earlier, Front Desk quote decisions use a dedicated branch-scoped query that returns only the ticket/device fields needed to validate the current quote state and record the customer's decision. It does not call the technician repair-detail loader or return internal custody/assignment/repair-note fields. The existing quote regression now asserts the role capabilities and exercises the Front Desk decision path.

Remaining service coverage is still incomplete: inventory beyond loss valuation, direct repair actions not covered by the console repository, and financial exception/correction/refund paths require separate capability integrations and service-level regression. Branch-scoped staff governance is now implemented on the integration branch (see section 16). This milestone is not complete until those are audited.

### 13. Inventory loss valuation approval moved to the approved Branch Manager capability

`partsValuationDecide()` now requires the explicit `inventory.exception.approve` capability and an active assignment to the source branch. The existing separation-of-duties checks remain intact: the approver cannot be the transfer initiator, loss reporter, operational loss reviewer or valuation preparer. `partsValuationHistory()` now requires `inventory.view` plus assignment to an active source or destination branch. Super Admin no longer receives branch inventory valuation/history access merely from the legacy `ADMIN` alias.

The disposable stock-valuation regression seeds a separate Branch Manager as financial reviewer and denies the operational reviewer, dispatcher/receiver, Front Desk, unrelated branch manager, supplier-cost approver and repeated decisions. The linked acquisition-cost reviewer is now explicitly excluded from approving the downstream loss valuation; both supplier-cost approval and loss-valuation approval use the assigned Branch Manager capability, never Super Admin.

### 14. Delivery and courier-remittance service capability integration

`app/delivery/repository.php` now uses the canonical policy for Branch Manager delivery management, Courier assigned-run visibility/dispatch/attempt/COD collection, Front Desk remittance receipt, and Branch Manager remittance review/queue/discrepancy resolution. Existing active-account, active-branch, branch-assignment, assigned-courier and separation-of-duties predicates remain in place. Super Admin no longer inherits delivery management or remittance access from the legacy `ADMIN` alias.

The COD delivery regression now asserts capability separation and exercises the existing manager/courier/front-desk workflow. Courier identity remains the existing `COURIER` role; legacy `CASHIER` is treated as Front Desk only for its approved remittance-receiving capability.

Remaining authorization work includes direct repair actions not covered by the console repository, inventory operations beyond loss valuation, verified acquisition-cost approval, and financial bill void/correction/refund controls. Branch-scoped staff governance has been implemented separately (section 16). The PR remains draft pending exact-head test completion and review.

### 15. Super Admin branch-workspace leakage — corrected in console services and navigation

A follow-up audit found the legacy `ADMIN` alias still inherited Branch Manager repair queue, board, cash-desk and repair-detail access in the console despite the canonical policy mapping `ADMIN` to `SUPER_ADMIN`. This was an actual role-separation defect, not merely a navigation inconsistency.

The console now derives report, queue, board, cash, repair-detail, assignment, progress and QA access from explicit capabilities. Super Admin is limited to its platform workspace and no longer inherits branch repair/cash operations. Front Desk navigation and its default overview expose intake/drafts/cash only, not repair queues, boards, history, repair counts or repair-detail links. The shared workspace navigation is now capability-driven for those areas. The payment browser journey now uses a Branch Manager for unpaid-bill void/reissue and asserts that Super Admin cannot open branch repair or cash destinations. Staff activity groups are also capability-driven: Super Admin receives no branch staff activity feed, Front Desk receives counter-payment/pickup activity, and Branch Manager retains repair/payment/pickup oversight. Courier workspace lists are limited to tickets with a delivery run currently assigned to that courier.

Some remaining branch inventory routes and the verified acquisition-cost register still have legacy ADMIN guards; those are explicitly not considered migrated. This correction does not imply complete Super Admin isolation across the entire application.

### 16. Branch-scoped staff governance integrated; exact-head regression pending

`admin/staff.php` now admits only actors with `platform.staff.oversee` or `branch.staff.manage`. Super Admin can manage non-platform staff across active branches and can create/manage Branch Managers, but cannot create another Super Admin. Branch Managers receive only their one active assigned branch in the staff form; they can create, update and deactivate non-manager staff exclusively assigned to that branch. The SQL scope requires the target's complete branch-assignment set to be inside the manager's branch and excludes Super Admin and peer Branch Manager accounts. Branch Managers cannot create/promote another Branch Manager or grant platform-level roles. Their staff-management link is capability-driven in the workspace navigation.

Legacy account rows and roles remain unchanged. Existing `MANAGER` and `CASHIER` accounts are interpreted through the policy; no account is merged or remapped. `staff-management.php` now covers Super Admin manager creation, Branch Manager creation/update/deactivation, single-branch restrictions, cross-branch/shared-account denial, peer-manager denial, Super Admin denial, token lifecycle and pagination. A separate disposable CI job now runs the PHP governance regression and the Super Admin/Branch Manager browser journey to avoid mutating the shared repair-operations fixture.

The isolated staff-governance PHP and browser job passed on commit `7678f1b0`; exact-head CI is being rerun after subsequent Front Desk overview corrections. Do not call the entire authorization milestone fully verified until the latest head passes all required jobs.

### 17. Front Desk overview no longer queries or exposes repair queue data

Capability enforcement exposed a secondary UI dependency: the Front Desk default overview still called the repair-device repository and rendered repair counts/actions, even though Front Desk had been removed from repair queue/detail capabilities. `admin/staff_home.php` now loads only the Front Desk user's own intake drafts and authorized counter-bill summary; `views/console/overview.php` no longer offers repair queue actions or repair-status counts to Front Desk. The role view is keyed by canonical role, and the staff workspace header uses the canonical role label. The activity browser regression now explicitly asserts that Front Desk sees no repair queue action/count while retaining payment and pickup unread activity.

An initial exact-branch browser run exposed the issue as a missing activity header (the workspace failed while trying to query repair devices). The server-side overview path and browser assertions have been corrected; the latest exact-head workflow is queued/running.

### 11. Canonical authentication compatibility — implemented on the integration branch

`app/auth.php` now loads the canonical policy and recognizes `SUPER_ADMIN` alongside the legacy `ADMIN` alias for the admin-only login helper, admin session compatibility keys, dashboard landing page, `currentAdmin()` and `requireAdmin()`. `requireRoles()` compares canonical role identities, so existing callers listing legacy aliases continue to accept the corresponding canonical account without broadening to unrelated roles. Unknown roles fail closed. The existing session role equality and credential fingerprint checks remain intact, so changing a stored role or credentials invalidates the current session.

A new CLI regression covers Super Admin/Admin dashboard routing, Branch Manager/Manager, Front Desk/Intake Agent/Cashier and operational-role workspace routing, including unknown-role fallback. It is wired into the existing role-policy CI job. The exact-branch role-policy job has passed; full browser and PHP workflow regressions remain in progress.

**Boundary:** this compatibility migration preserves account identity and branch assignments; it does not grant Branch Managers access to global Admin controllers or merge Front Desk accounts. Subsequent service-level capability gates are documented in the later billing, inventory, delivery, reporting and staff-governance sections.

### 12. Canonical staff-role creation and branch-scoped governance — implemented, CI pending

`staffRoles()` now offers canonical `BRANCH_MANAGER` and `FRONT_DESK` values for new accounts. Branch Managers cannot create/promote another Branch Manager; they can only manage non-manager staff whose full assignment set remains inside their one active branch. Staff roster role filters normalize legacy aliases so existing `MANAGER`, `INTAKE_AGENT` and `CASHIER` accounts remain discoverable. The edit form normalizes legacy role values for display and saving, and the roster uses canonical labels without merging identities. Regression fixtures now cover canonical and legacy Branch Manager actors and canonical Front Desk creation.

### 13. Global branch governance and operational location setup — tightened

Branch create/update/activation and direct `branchList()` / `branchLoad()` reads now require the `platform.branches.manage` capability, including a fresh active-account check. Branch Managers are denied these global operations at both controller and service layers. Creating a branch no longer auto-assigns Super Admin accounts to it; global governance is not operational branch membership. Branch tests cover canonical and legacy Super Admin governance, no implicit Super Admin assignments, and Branch Manager direct-service denial.

Storage-location setup now requires the `locations.manage` capability at both the page and write service. This deliberately excludes Super Admin from branch operations while allowing a Branch Manager to create locations only in explicitly assigned active branches. Tests add a Super Admin denial case; existing Front Desk/Technician/cross-branch denials remain.

Exact-SHA CI for these latest staff, branch and location changes is queued. The role-policy/authentication contract passed on its tested commit, and the disposable full-ticket journey passed; the branch/staff/location test batch must still pass before this slice is considered verified. No deployment or live database migration was performed.

## Implementation checkpoint — 4 December 2026

On `integrity-review-2026-12-04`, the first safe foundation slice has been added:

- Canonical roles and explicit role-only capabilities, with legacy aliases (`ADMIN` → `SUPER_ADMIN`, `MANAGER` → `BRANCH_MANAGER`, `INTAKE_AGENT` and `CASHIER` → `FRONT_DESK`).
- Explicit branch-membership helper that rejects inactive accounts/branches and never grants operational scope to Super Admin.
- Additive MySQL ENUM migration retaining all legacy and canonical values; no user rows, credentials, assignments or audit actors are rewritten.
- Fresh-install schema updated to accept canonical values.
- Pure policy and migration-contract regression tests; disposable migration test now downgrades only its test fixture enum and verifies user-role rows and branch assignments survive the compatibility migration. Workspace view guards now restrict Front Desk queue access and fail closed for unknown/unintegrated roles.
- Workflow commands added for policy/migration regression. Exact-SHA CI remains pending; no migration has been run against a non-disposable database.

This is **schema and policy preparation only**, not activation of the approved roles. Do not create new canonical accounts or change existing users until controller, service, staff-governance and financial exception gates are complete.

## Required next implementation sequence

1. **Establish one integration base.** Keep main unchanged while selectively porting reviewed work from the role-model branch. The histories are unrelated; do not merge the entire branch.
2. **Port additive compatibility schema and migration tests.** Preserve user IDs, credentials, active state, branch assignments, defaults and historical audit attribution. Do not rewrite user rows or merge Intake Agent/Cashier accounts in this step.
3. **Complete authorization mapping.** Inventory every page, API, service, transaction, export, evidence download, CLI tool, seed/reset path and report. Use canonical capability checks plus fresh active-account and explicit resource-branch checks.
4. **Verify financial exception maker-checker integration.** Confirm the additive migration on existing and fresh schemas, service concurrency/rollback, stale-version handling, branch isolation, self-approval denial, COD compatibility, and browser request/review flow on one exact SHA.
5. **Complete inventory and transfer authorization.** Separate Branch Manager stock management from Technician assigned-part actions. Validate origin and destination membership independently. Preserve distinct-actor controls for count, quarantine, stocktake, loss, recovery, acquisition cost and valuation.
6. **Complete staff-governance verification.** The service and route now enforce platform-wide Super Admin scope and single-branch Branch Manager scope; verify the isolated PHP and browser regression on the exact PR head. Keep Front Desk as one permission role while legacy Intake Agent and Cashier accounts remain separate identities.
7. **Run exact-SHA CI.** PHP lint, disposable MySQL migrations (fresh, existing and interrupted/re-run), service authorization tests, branch-isolation tests, financial/inventory concurrency and rollback tests, browser journeys, and web-root guardrails. Record the exact tested SHA.
8. **Reconcile documentation and limitations.** Mark implemented only where the current mainline source and exact-SHA test evidence agree.

## Release boundary

- No deployment, hosted-site change, live migration, or live customer-data operation is authorized or performed.
- No formal human UAT is required for this student-project milestone; use focused automated regression and source-backed review.
- Do not delete legacy roles, branches, users, data or historical actor records as part of the compatibility phase.
- Do not grant Super Admin operational privileges to make legacy workflows pass.
- Keep this branch as a review artifact until the integration work is tested and separately reviewed.


---

## Latest integration recheck — 4 December 2026

**Integration branch code checkpoint:** `dab7cd48b630edcb380fd8d8db1dd9f4f9ac698e` (latest source/test checkpoint at this addendum)  
**Main remains unchanged:** `685c55885f9271cf5f19312f5b43561405b953dc`  
**CI:** exact-head PHP shop, staff activity, and MVP dashboard runs are queued/in progress for the current checkpoint. Earlier intermediate runs exposed and helped correct defects; no all-green claim is made here.

This addendum supersedes earlier statements in this document that the integration branch had only a non-enforcing policy foundation. The branch now has several additional controller/service capability integrations, but authorization is still incomplete.

### Defects found and corrected during the recheck

1. **Inventory include-order fatal:** `app/inventory/reservations.php` loaded the authorization policy before `declare(strict_types=1)`. This caused PHP fatal errors across dashboard, branch, customer and payment workflows. The declaration now precedes the include.
2. **Transfer role mismatch:** `app/console/transfers.php` and `admin/transfers.php` used legacy `ADMIN`/`MANAGER` gates, blocking canonical Branch Managers and conflicting with the single-branch receiving-manager model. Transfer service authorization now requires explicit active branch assignment plus `inventory.transfer.manage` for Branch Managers or `delivery.run.execute` for Couriers. Whole-ticket repair-responsibility acceptance is restricted to an assigned Branch Manager. The browser/service test fixture now uses a separate receiving Branch Manager rather than assigning one manager to two branches.
3. **Staff-governance fixture ordering:** `tests/staff-management.php` validated a variable before creating its values. The fixture now initializes the values first; the isolated governance regression passed on a subsequent CI run.
4. **Platform report draft leakage:** the Super Admin operations report scope did not require `record_stage = 'ISSUED'`, so a draft intake fixture could inflate repair-start totals. The platform scope now includes only issued tickets.
5. **Report service authorization:** `loadStaffReport()` did not enforce the same report capability check as the controller. Direct service calls now fail closed. Narrow `cash.report.view` and `repair.own_reports.view` capabilities preserve the existing branch-scoped Front Desk cash report and assigned-technician report without granting either role Branch Manager or platform reporting. The exact role contract and report regressions are included in the active CI batch.
6. **Navigation landmark mismatch:** the shared workspace navigation was labelled “Workspace pages” while the browser/accessibility contract expected “Primary navigation”. The landmark label now matches the primary navigation role.
7. **Inventory regression fixture wording:** stock denial assertions were case-sensitive and did not match the existing service messages. The messages and assertions have been normalized without weakening authorization.
8. **Customer delivery / internal device-transfer coupling:** customer COD delivery had reused the internal device-transfer authorization helper. Separating the helpers restores the assigned Courier's customer-delivery execution while keeping branch-to-branch dispatch and whole-ticket responsibility with Branch Managers.
9. **Courier transfer scope:** the approved device-handover workflow includes physical receipt at an explicitly assigned destination branch. A narrow `inventory.transfer.receive` capability now permits Courier receipt only; dispatch and repair-responsibility acceptance remain Branch Manager-only. The workspace hides dispatch and acceptance controls from Couriers, and stock-parts transfers remain unavailable to Couriers.
10. **Cash workspace role boundary:** canonical Branch Managers can open final-bill issuance; counter payment and pickup controls are limited to Front Desk capabilities. Direct void/correction/refund mutation now fails closed and the persisted maker/checker request/review workflow is integrated; exact-head service and browser verification remains pending.
11. **Private inventory evidence denial:** upload, list and download authorization failures now return a generic unavailable response, avoiding disclosure of private investigation existence to unauthorized roles or branches. The underlying branch and capability checks remain enforced.

### Financial exception maker-checker — ported; exact-head verification pending

The persisted financial exception workflow has now been selectively ported from `role-model-approved-2026-12-03` and reconciled with the current integration branch's canonical cash permissions and COD paths.

- Added the additive `repair_bill_exception_requests` migration and matching fresh-install schema; migration discovery and legacy-upgrade regression now include the table.
- Added transactional request/decision services for unpaid voids, paid-bill corrections and eligible refunds. The bill version, current payment/change state, active delivery state, branch assignment and actor status are revalidated under lock.
- Branch Manager and Front Desk request rights, plus Branch Manager approval rights, use the canonical `finance.exception.request` and `finance.exception.approve` capabilities. A correction additionally requires the Branch Manager's bill-issuance capability.
- Approval requires a different active Branch Manager explicitly assigned to the bill's active accountable branch. Super Admin has no operational fallback. Stale requests close without financial mutation; rejection requires a reason; approval and ledger/audit writes share one transaction.
- Added the separate Branch Manager review route, request-history display, CSRF and one-use form handling. `cash.php` now submits requests. Both legacy direct mutation functions fail closed.
- Updated COD and payment regressions to use the exception workflow rather than calling the disabled mutators directly. Added a dedicated `--financial-exceptions` disposable-MySQL test mode for maker/checker separation, branch isolation, idempotency, stale state, correction/refund, rejection and rollback.

**Verification is not complete yet.** The first exact-head CI runs exposed stale tests still calling the legacy mutators; those callers have been converted. The current exact-head PHP shop workflow is running. Do not mark this control complete until the migration upgrade, static contract, full payment/COD service tests, browser journey, concurrency and rollback checks pass on the same SHA. No live migration, merge or deployment has occurred.

### Other remaining authorization and acceptance gates

- Audit every controller and direct service entry point for canonical role capability plus fresh active-account and resource-branch checks; do not infer completion from navigation visibility.
- Reconcile the single-branch Branch Manager implementation with the separate role-matrix document, which describes explicitly assigned multi-branch managers. Keep the stricter current behavior until the approved rule is reconciled.
- Complete financial exception maker-checker integration and its concurrency, stale-version, self-approval, branch-revocation and rollback tests.
- Reconcile and verify inventory acquisition-cost, stocktake, loss/recovery, valuation, evidence-download and transfer review paths against the approved distinct-actor rules.
- Confirm the latest exact-head CI is all green. Earlier failures on intermediate commits are diagnostic history, not current pass evidence.
- Production host configuration, Windows/XAMPP restore, external mail delivery and human accessibility/UAT remain unverified and are not being performed in this milestone.

No merge, deployment, production migration, or live customer-data operation has been performed.


## Financial exception integration checkpoint — 4 December 2026

**Code checkpoint:** `9be84ca29325b778a6996a643012799f42146968` (maker-checker service/concurrency coverage, COD and valuation controls, stocktake privacy fix, browser request/review journey, workspace-history navigation and branch-map test corrections)  
**Branch:** `integrity-review-2026-12-04` · **PR #66 remains draft** · **main remains unchanged**

The reference implementation was not merged wholesale. Its service suffix and dedicated review UI were selectively ported; current-branch cash authorization, COD and payment code were preserved. Direct bill void/correction/refund functions now fail closed. The separate request/approval service uses the existing canonical financial exception capabilities and checks the active assigned branch independently of the UI. Independent loss-valuation review now also excludes the linked supplier-cost approver, closing a separate conflict-of-interest gap.

The payment regression covers maker/checker separation, branch isolation, idempotency, stale bill versions, rejection, rollback and concurrent requests/approvals. The migration regression drops and reapplies the new table against disposable legacy schema. The browser journey now covers request, independent approval, original bill history, replacement bill issuance, and Front Desk/Super Admin denial. Automated browser tests also now follow the history preview's explicit full-page link and count the map's actual custom pin elements.

The latest completed PHP run on an earlier checkpoint (`91ce9326...`) passed the maker-checker service/concurrency, COD, stock, evidence, valuation and supplier-cost regressions, then failed only on the stocktake workspace's overly specific unauthorized-denial assertion. That denial is now generic and the test expects the generic response, but it has not yet been rerun on this head. Earlier browser runs exposed stale test assumptions about the history preview and custom map pin DOM; those selectors/flows are corrected, as is the final-bill review panel selector, but the latest browser runs have not yet confirmed them.

**Not yet verified:** final exact-head PHP, payment-browser, workspace-history, branch-map and staff-activity outcomes; any live database upgrade. No human UAT, deployment, merge or production migration was performed.


## Follow-up checkpoint — 4 December 2026

**Code checkpoint:** `ce0e524851666df2c5563190ff986264ab988ccf`  
**Branch:** `integrity-review-2026-12-04` · **PR #66 remains draft** · **main remains unchanged**

### Browser defects corrected after the previous checkpoint

1. **History preview full-page navigation:** the drawer's delegated click handler also intercepted its own `Open full page` link because the target URL matched the drawer's eligible device route. The link therefore reopened the same drawer instead of navigating to the full page. `js/workspace-drawer.js` now excludes the dedicated full-page action from drawer interception, allowing the expected device page and its return-to-console link to load.
2. **Branch map browser regression:** the branch management page renders an interactive Leaflet map using the shared `RepairTrackMap` helper and custom `.rt-map-pin-wrap` markers. The browser test still mocked the retired Google Maps API and waited for obsolete test globals, so it timed out despite the actual page using Leaflet. The regression now verifies the real custom marker DOM, popup content, and marker count against the mapped-branch list. Branch map explanatory text and its accessible region name now describe the actual interactive map; Google Maps remains only the external directions destination.
3. **No operational permission expansion:** these changes correct browser navigation, test alignment and user-facing map descriptions. They do not broaden staff capabilities or change branch assignment policy.

### Financial exception control status

The persisted maker-checker implementation is present on this integration branch. Direct legacy bill void/correction/refund mutators fail closed. Requests are persisted and idempotent; approval/rejection requires a different active Branch Manager assigned to the bill's active accountable branch. Bill-version and payment/change state are rechecked under lock, stale requests do not mutate the bill, and decision/audit writes share the transaction. Disposable service, migration and browser coverage has been added. The remaining gate is successful execution of those tests on the latest exact branch head; do not mark the control fully verified solely from source inspection or earlier checkpoint results.

### Exact-head verification status

The latest completed browser batch available for the earlier checkpoint failed in two places:
- Workspace history navigation timed out because the drawer intercepted its own full-page link; corrected as described above.
- Branch management map timed out waiting for the retired Google Maps mock state; corrected to assert the actual Leaflet implementation.

The same earlier run passed the single-ticket journey, role-policy contract and dashboard job. These results are diagnostic only and do not establish the status of the newer code. No workflow run or check result has yet been returned for checkpoint `ce0e524851666df2c5563190ff986264ab988ccf`; exact-head CI remains unverified.

### Remaining gates

- Complete the controller and direct-service authorization audit, especially inventory routes beyond the already-integrated controls and repair actions outside the console repository.
- Confirm acquisition-cost, stocktake, loss/recovery, valuation, evidence-download and transfer review controls retain their required distinct-actor and assigned-branch boundaries.
- Run the complete PHP, migration, financial exception, COD/payment, browser, staff-governance and dashboard regression suite on one exact head and resolve any genuine failures.
- Keep Branch Manager staff governance restricted to exactly one active assigned branch unless the approved policy is explicitly changed; the current staff-management documentation and service enforce this rule.
- Production host configuration, Windows/XAMPP restore, external mail delivery and human accessibility/UAT remain unverified and are outside this milestone.

No merge, deployment, production migration, or live customer-data operation has been performed.


## Follow-up security verification — canonical audit-history scope

The controller audit found that the audit-history route still checked the legacy `ADMIN` role string, while the canonical policy defines separate `platform.audit.view` and `branch.audit.view` capabilities. This caused a canonical Super Admin with no operational branch assignment to be denied global audit access, and left Branch Manager audit access inconsistent with the policy.

The existing route/service now use the canonical capabilities. The service reloads the actor's active account and stored role rather than trusting the caller-supplied role. Super Admin receives platform-wide audit visibility without a branch assignment; Branch Manager visibility is limited to active assigned branches (including relevant transfer-related branch scope). Unauthorized roles are denied. Navigation uses the same capability policy.

The dedicated PHP regression passed in staff workflow run [47251346462](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47251346462): it verified global Super Admin visibility, Branch Manager branch isolation, denial of unassigned-branch searches, unauthorized-role denial, and continued exclusion of private customer message bodies from searchable audit content. The workflow now runs this PHP regression directly and schedules the audit-history browser regression before unrelated browser suites so a separate failure cannot skip it.

**Verification status remains incomplete.** The broader exact-head CI still reports browser failures outside this audit-history PHP regression, including the cross-role device-review browser check, public staff-navigation check, collapsed-navigation tooltip check, and the bill void/replacement browser journey. The latter currently redirects to the same bill ID after the replacement flow; its cause has not yet been established, so it must not be dismissed as a test-only issue. Keep PR #66 in draft. No merge, production migration, or deployment is authorized.


## Follow-up verification — replacement billing, drawer boundaries and role journeys

This section supersedes the earlier statement above that replacement billing still appeared to return the original bill ID.

### Verified browser findings

- **Replacement billing:** the browser journey voided bill `16` and issued replacement bill `17`. The issuance POST returned HTTP 303 and redirected to `cash.php?bill_id=17`. The earlier same-ID symptom was caused by the test resolving a relative link against the origin root rather than the current `/admin/` route; it was not a confirmed service defect.
- **Independent financial review:** the supplier-cost approver is now separate from the financial-loss valuation approver. The existing service correctly rejected the same actor attempting both reviews; the disposable browser fixture now supplies a fourth, distinct Branch Manager for the second approval.
- **Cashier touch target:** the 25px amount input was a real drawer defect. The preview drawer fetched cash-page markup but did not load `payments.css`. Cash transaction routes now bypass the preview drawer and load as full pages. The browser then measured the amount field at 45px with the 44px minimum-height rule active.
- **Role boundary:** the Branch Manager can issue a final bill but is denied counter-cash collection and customer pickup completion; Front Desk performs those actions.
- **Branch map:** the Leaflet popup test now uses a unique synthetic branch coordinate. The previous test coordinates overlapped an existing marker, so the popup belonged to the other branch.
- **Drawer notices:** a drawer POST previously left the inline success notice in place while also showing the same message as a toast. The drawer now removes the inline notice after transferring its text to the accessible live toast.

### Regression evidence

On code checkpoint `b4cc6f09c86c2bf46e3cb3f20f72b06f168c559d`:
- MVP dashboard usability regression: passed (run `47258044134`), including branch map, public quote/tracking, role policy and single-ticket journey.
- Staff activity isolation: passed (run `47258037727`), including staff governance, unread counts, intake/ticket issuance and repair/QA browser coverage. The audit-history browser evidence was also uploaded in this job.
- Payment workflow: PHP checks passed and the browser journey passed replacement issuance, independent valuation, cashier payment/pickup, and desktop/mobile role navigation. It then exposed the duplicate drawer success notice in the COD delivery browser step (run `47258037816`).

The duplicate-notice correction is now committed on the same existing branch at `cd28f268647df37ec4da0fb3fbb4447a7bfba904`. Its CI run is queued/in progress; therefore **the full payment workflow is not yet green on the latest head**.

### Current boundary

PR #66 remains draft. No merge, deployment, production migration, or live customer-data operation has occurred. Do not mark the system fully verified until the latest-head payment/COD run and all other required checks complete successfully. Human UAT, production-host configuration, external mail delivery and Windows/XAMPP restore remain unverified.


## Authorization and endpoint integrity milestone — 4 December 2026

**Code checkpoint:** `87bd2352526615a9d866cc6270c57de6591147f6`  
**Branch:** `integrity-review-2026-12-04` · **PR #66 remains draft** · **main remains unchanged**

### Confirmed defects corrected

- Canonical Branch Manager and Front Desk accounts were rejected by legacy role-name checks in part requests, intake draft registration/issuance, tracking-code management, and customer conversations/service requests. Those service checks and their page gates now use the canonical capability policy. Regression fixtures exercise canonical `BRANCH_MANAGER` and `FRONT_DESK` identities.
- Operational pages for device details, quotes, cash, deliveries, customer interactions, intake, part requests and tracking now use their actual service capabilities rather than broad legacy role aliases. Global email outbox access is restricted to platform audit oversight; Branch Managers no longer receive an unfiltered global view of outbound email/reset messages.
- Courier GPS endpoints previously allowed branch membership or a manager role to substitute for courier ownership. Location writes now require an assigned Courier, the Courier execution capability, an explicit run ID, an active dispatched/in-progress run, active branch assignment and matching `courier_user_id`. GPS writes also require a session CSRF token. Branch Managers may view locations only in assigned branches; Couriers may view only their own run; Front Desk cannot read courier GPS.

### Regression evidence on this exact code checkpoint

- MVP dashboard usability regression passed (run [47272563522](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47272563522)): dashboard, branch management, role-policy contract, public quote/tracking, and isolated single-ticket/restore journey.
- PHP shop workflow passed (run [47272558433](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47272558433)): PHP service regressions and browser billing/pickup/COD delivery journey, including courier ownership, CSRF and role-boundary assertions.
- Staff activity isolation passed (run [47272558140](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47272558140)): staff governance, intake/ticket issuance, customer interaction and repair/QA browser coverage.

These are automated source-branch checks, not production verification or a full authorization certification.

### Remaining authorization work

- Continue endpoint-by-endpoint review of report/export/download and customer/device evidence routes, including negative cross-branch tests for every sensitive read and mutation.
- Verify account deactivation, role change, branch reassignment/removal and password reset consistently invalidate sessions and active assignments.
- Reconcile the legacy role migration and canonical capability matrix with the pending Front Desk operating-model decision in issue #65; do not silently split or further merge Intake Agent/Cashier permissions.
- Continue audit-event immutability and transaction-boundary review under issue #70.

**Boundary:** no merge, deployment, production migration, production-data operation, or host configuration change occurred. The deployed revision, HTTPS/session proxy configuration, private evidence filesystem, Windows/XAMPP restore and external mail delivery remain unverified. Manual UAT remains deferred as previously agreed.
