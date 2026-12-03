# Role-model authorization inventory

**Branch:** `role-model-approved-2026-12-03`  
**Status:** Stage 0 — initial evidence captured; inventory remains open  
**Scope:** Static inspection of the integration branch only. No production database or deployed host was accessed.

## Confirmed architecture

- Authentication and session freshness are centralized in `app/auth.php`, but authorization is not. `requireAdmin()` grants only the literal legacy `ADMIN` role; `requireRoles()` accepts caller-supplied role lists. `loginAccount()`, `accountHome()`, `currentAdmin()`, and the admin session compatibility keys also contain legacy-role assumptions.
- `users.role` is a MySQL ENUM containing `ADMIN`, `MANAGER`, `INTAKE_AGENT`, `TECHNICIAN`, `COURIER`, `VIEWER`, and `CASHIER`. The fresh schema does not yet contain the approved role names.
- `user_branch_assignments` is already the branch-scope source of truth. It supports multiple explicit assignments and a default branch. Intake and cash services check active branch assignments at query/service level.
- Existing staff-management scope is **administrator-owned**, not manager-owned: `staffScopeSql()` permits management only when every branch assigned to the target account is also assigned to the acting administrator. It excludes `ADMIN` targets. `staffLockAdmin()` locks and validates a legacy `ADMIN` actor.
- Branch creation, editing, activation/deactivation and directory access are currently legacy-Admin-only. `branchList()` and `branchLoad()` are global operations.
- The migration runner is CLI-only and has a pending-migration registry in `tools/migration_support.php`. It applies SQL files sequentially, without a transaction around the complete migration sequence; the runner explicitly warns that MySQL DDL can partially apply. A role migration must therefore be restartable/idempotent and have explicit preflight/postflight checks. Do not assume a failed migration can be rolled back transactionally.

## Confirmed role-sensitive surfaces

| Surface | Current evidence | Required treatment |
|---|---|---|
| Sign-in and session | `app/auth.php` tests `ADMIN` for admin login/home/current-admin | Replace with canonical role policy; preserve session invalidation when role changes |
| Staff administration | `app/staff/repository.php`, `admin/staff.php` assume active Admin actor and exclude Admin targets | Split global Super Admin governance from assigned-branch Branch Manager staff administration; prevent privilege escalation |
| Branch administration | `app/staff/branches.php`, `admin/branches.php` require Admin; branch directory is global | Super Admin only for global branch lifecycle; no implicit Branch Manager assignment on new branch |
| Intake | `app/intake/repository.php` permits ADMIN/MANAGER/INTAKE_AGENT in actor lock; intake branches are assignment-scoped | Front Desk and Branch Manager intake authority as approved; retain assignment enforcement |
| Cash desk | `admin/cash.php`, `app/payments/repository.php` have separate bill issue, cash payment, void, correction, refund, handover role lists | Front Desk may perform approved payment/pickup; all exceptional financial actions require maker-checker; never allow self-approval |
| Reports/workspace | `app/console/workspace.php` contains role-based view/report gates; cash view includes Admin/Manager/Cashier | Rebuild around explicit capabilities and branch scope; Front Desk retains cash operations, not management approvals |
| Audit history | `admin/audit-history.php` directly checks `role === ADMIN` | Restrict global/cross-branch audit to Super Admin; define scoped branch audit for Branch Manager |
| Dashboard | `admin/dashboard.php` calls `requireAdmin()` and displays an operations overview | Separate global governance dashboard from branch operational workspace |
| Staff labels/forms | `staffRoles()` currently offers Manager, Intake Agent, Technician, Courier, Cashier, Viewer; admin cannot be granted through form | Replace old roles with approved roles while preserving legacy mapping in migration |
| Fresh schema | `database/schema.sql` role ENUM is legacy-only | Add compatibility enum values before any data mapping; do not remove legacy enum values in the same release |

## Financial-control findings

The payment repository has useful transaction and branch-scope controls, including row locking, balance revalidation, idempotency keys for cash receipts, immutable bill-change records and audit events. However, exceptional actions are currently direct role grants:
- unpaid bill void: ADMIN or MANAGER;
- paid-bill correction: ADMIN or MANAGER;
- refund: ADMIN or CASHIER;
- no separate approver identity or maker-checker record is enforced in the inspected path.

This is a material gap against the approved policy. The role refactor must not simply map CASHIER to FRONT_DESK and retain refund authority. Refund, void, reversal/correction, exceptional discount and write-off must be modeled as a request plus a distinct authorized Branch Manager approval, with branch match, reason, actor separation, transaction locking and immutable audit history. Existing legacy actions must fail closed until that workflow exists.

## Migration and compatibility constraints

1. Keep user rows separate. `INTAKE_AGENT` and `CASHIER` map independently to `FRONT_DESK`; no account merge or user-ID replacement.
2. Map `MANAGER` to `BRANCH_MANAGER` and `ADMIN` to `SUPER_ADMIN`, after a preflight inventory of active Admins and their assignments.
3. Preserve user IDs, emails, password hashes, active flags, branch assignment rows, default flags and historical actor IDs.
4. New role values must be added to the ENUM before mapping existing values. Legacy values remain accepted during the compatibility window; remove them only in a later separately verified cleanup.
5. A migration must detect unknown role values and unsafe Admin/Manager assignment states before writing. It must report counts and stop on ambiguity, rather than silently guessing.
6. Existing `tools/migrate.php` executes trusted SQL files sequentially. Add the role migration to `migrationPending()` and `migrationPrintStatus()`; verify it using disposable databases and rerun-after-interruption tests. Do not run it against live data as part of this development task.

## Required remaining Stage 0 inspection

The following areas are identified from the repository tree and still need file-by-file authorization review before the central policy is finalized:

- Ticket issue/draft/evidence and customer interaction controllers/services.
- Technician assignment, repair status transitions, QA and part requests.
- Inventory stock operations, acquisition costs, reservations, quarantine, stocktaking, transfers, losses, recoveries and valuation.
- Courier delivery runs, dispatch, delivery attempts and cash remittance.
- Location administration, reports, exports, activity feeds and audit queries.
- Seed/demo/reset/create-admin tools, learning simulations, role labels/navigation and all docs.
- API endpoints and any direct SQL role comparisons not behind controller guards.
- Existing PHP, browser, migration, concurrency and workflow tests plus CI workflows.

The full tree contains 292 files. GitHub code search is default-branch-only, so it is not authoritative for this branch. This inventory is based on exact-ref file reads; remaining surfaces must be fetched from this branch, not inferred from default-branch search excerpts.

## Stage 0 exit criteria

- Every route, API, service, query scope, CLI tool, seed, test and UI role label is classified by capability and branch scope.
- Each sensitive action has a documented allow/deny matrix, including direct-service invocation and cross-branch negative cases.
- No implementation changes to permission behavior until the inventory and tests cover the affected path.
- Stage 0 evidence and its remaining gaps are updated before Stage 1 implementation begins.

## Safety boundary

This is a development inventory only. It does not authorize live migration, account changes, production deployment, merge to the default branch, or weakening existing security controls.


## Additional service-level findings

The next inspection batch confirms that the authorization surface extends well beyond page controllers:

- **Ticket issuance:** `app/intake/issuance.php` repeats legacy ADMIN/MANAGER/INTAKE_AGENT checks inside the issuance transaction. Draft loading and editing use assigned-branch joins. Updating only the intake page guard would leave service-level checks inconsistent.
- **Estimates:** `app/quotes/repository.php` separately grants quote editing to ADMIN/MANAGER/TECHNICIAN and intake-related quote access to ADMIN/MANAGER/INTAKE_AGENT. These rules need capability-specific replacement; Front Desk should communicate estimates and customer decisions, not gain technician diagnostic/parts powers.
- **Delivery/COD:** `app/delivery/repository.php` has distinct manager and courier checks, with branch joins for runs and tickets. Preserve courier-only dispatch/attempt rules; Branch Manager owns branch-level assignment and review. The current COD collection path also has its own allowed-role check.
- **Internal parts requests:** `app/parts/requests.php` correctly limits creation to the assigned technician and review to Admin/Manager, with request-to-device branch consistency. Map review to Branch Manager; retain technician-only request creation.
- **Inventory counts/quarantine:** `app/inventory/stock_ops.php` checks active branch assignment and Admin/Manager role inside write transactions. Quarantine disposition already rejects the recorder as approver. Stock-count decisions likewise enforce actor separation.
- **Parts transfers:** `app/inventory/transfers.php` uses branch-specific manager authorization at origin and destination and rejects the initiating actor as receiver. Transfer authorization must map to Branch Manager without granting cross-branch access.
- **Stocktaking:** `app/inventory/stocktaking.php` requires Admin/Manager branch assignment for operations, but final sign-off is hard-coded to literal ADMIN and requires a different actor. Under the approved model, sign-off must be a distinct Branch Manager with explicit assignment to that same branch; Super Admin must not be assumed to have operational branch authority.
- **Physical custody transfers:** `app/console/transfers.php` permits Admin/Manager/Courier at assigned branches; accepting repair responsibility is separately restricted to Admin/Manager at the destination. Keep Courier transfer execution and Branch Manager responsibility acceptance distinct.
- **Repair workbench:** `app/console/repository.php` contains branch-scoped device lookup, Manager/Admin assignment and QA paths, Technician-only progress, and self-QA prevention. These capabilities should map to Branch Manager and Technician respectively; Front Desk must not inherit them.

These findings reinforce that the central policy must express **capabilities plus branch scope**, not a simple role-to-role alias. Several service functions already perform fresh actor locks and branch checks; preserve and strengthen those checks rather than relying on route middleware.

## Additional tests needed

- Quote creation/update/customer-response paths: Front Desk communication vs technician quote preparation vs manager review; direct repository invocation.
- COD: Branch Manager assignment/reassignment and review vs Courier dispatch/attempt/collection; cross-branch and wrong-courier denial.
- Inventory: branch manager-only count adjustment, quarantine disposition and stocktake approval; maker/approver separation; cross-branch denial.
- Transfer/custody: sender/receiver branch manager distinction, Courier limits, accepting responsibility only at assigned destination.
- Repair: Front Desk denied assignment/status/QA; Technician denied cashiering/staff management; Branch Manager denied global branch lifecycle.


## Identity, seeding and presentation findings

- `tools/create_admin.php` inserts a literal `ADMIN` account. It must become a deliberate Super Admin bootstrap path, remain CLI-only, refuse unsafe duplicate/ambiguous setup, and never create a branch-scoped operational identity by implication.
- `tools/simulation_data.php` currently seeds separate Manager, Technician, Intake Agent and Cashier users and uses those identities as historical actors in fictional workflow records. The two Front Desk demo identities must remain distinct users even though both receive `FRONT_DESK`; fixture keys must therefore be identity-based, not role-keyed, while audit attribution stays attached to each user.
- `app/learning/simulations.php` and `views/workspace/navigation.php` encode old role names and old workflow boundaries. Update them only after the permission matrix and service guards are established; the learning examples must not teach deprecated powers.
- `tools/seed.php` advertises the old demo account set. Seed/reset scripts, demo docs and credentials guidance must agree with the new roles without leaking or reusing live credentials.
- Existing branch-management tests seed a legacy MANAGER and validate legacy ADMIN branch lifecycle. They need new-role fixtures plus negative tests for Super Admin operational denial and Branch Manager global-governance denial. Existing test coverage should be extended rather than discarded.

## Test and rollout implications

- The repository has substantial CLI integration tests, concurrency tests, browser workflows and multiple GitHub Actions workflows. The role migration must add to the established migration test harness and CI rather than creating a disconnected one-off check.
- Because the current migration runner has no all-files transaction, migration recovery tests need to simulate a partially completed schema/data migration and prove a rerun completes safely without remapping or losing account identities.
- A role-based change touches many tests and seed fixtures; do not update expected strings mechanically. Tests must assert authority boundaries and deny paths, not merely that a new role label appears.


## High-value inventory approval paths found

Further inspection of inventory accounting identified additional literal Admin-only approvals that must be deliberately remapped, not left behind as dead legacy checks:

- **Purchase/acquisition cost:** `app/inventory/acquisition_costs.php` allows a Branch Manager/Admin to propose evidence, but only literal ADMIN to approve/reject it. Approval is distinct-actor and branch-specific. Replace the reviewer role with a different assigned Branch Manager at that same branch.
- **Transfer loss:** `app/inventory/losses.php` separates the receiving-branch report from the origin-branch decision and rejects the initiating manager as approver. Preserve the origin-branch reviewer requirement and require an assigned Branch Manager there.
- **Transfer recovery:** `app/inventory/recoveries.php` stages recovered quantity at the receiving branch and requires independent source-branch approval; the reporter and loss reporter are excluded from approval. Preserve all actor-separation and reconciliation checks.
- **Transfer loss valuation:** `app/inventory/valuation.php` requires source-branch Admin approval after receiving-branch proposal, with distinct actors and checks against approved source-branch cost evidence. Replace literal Admin with a different active Branch Manager explicitly assigned to the source branch.
- **Stock reservations/part use:** `app/inventory/reservations.php` permits Manager/Admin/Technician with technicians restricted to install-only. Retain Technician installation authority only for assigned repair work; reserve/release/return/quarantine controls remain Branch Manager-only and branch-scoped.
- **Inventory authorization helpers:** `stockAuthorizeManager()` is the central branch-scoped manager/admin gate reused by several inventory modules. It is a useful migration seam, but changing it alone is insufficient because individual services contain additional literal Admin-only sign-off rules.

These workflows are financially material. Their approval roles and origin/destination branch semantics must be explicit in the capability map and regression tests. Super Admin must not silently substitute as a branch approver.


## Controller and reporting review

Additional page-level checks confirm that route guards and underlying services overlap but are not identical:

- `admin/ticket.php` currently allows Admin, Manager and Intake Agent and scopes the ticket query by assigned active branch. Under the new model, Front Desk and Branch Manager need appropriate intake/ticket views, but ticket issuance and quote preparation must remain distinct capabilities.
- `admin/device.php` allows Admin, Manager, Technician and Viewer; its page conditionally exposes technician assignment and repair actions. Front Desk is currently absent from this controller despite being expected to view/handle intake tickets. A role redesign must explicitly define permitted device read-only/intake fields rather than broadly add Front Desk to every device action.
- `admin/part_requests.php` has a three-way split: Admin/Manager review, Technician request creation. Preserve the service-level split.
- `admin/transfers.php` allows Admin/Manager/Courier and conditionally permits Admin/Manager to accept repair responsibility at an assigned destination. The page also loads branch/location choices; confirm all choices remain scoped and do not leak unrelated branch data.
- `admin/reports.php` delegates to a role-based report definition and assigned-branch selector. Report definitions and export paths require a per-role/per-branch audit; page-level access alone is insufficient.
- `admin/audit-history.php` is directly Admin-only. The final design must distinguish platform-wide audit from assigned-branch operational audit, and prevent branch managers from seeing global staff/branch history outside their assignment.
- Delivery service checks include Admin/Manager run assignment and reassignment, Courier-only dispatch/attempt, Admin/Manager/Cashier remittance receipt, and Admin/Manager remittance review. The approved model maps run assignment/review to Branch Manager, dispatch/attempt to assigned Courier, and remittance receipt to Front Desk (distinct from the Courier); remittance discrepancy approval remains Branch Manager with maker/receiver separation.
- The existing delivery cash settlement path intentionally distinguishes Courier COD collection from branch counter cash. Do not collapse these into a general payment capability.

## Scope gaps still open before Stage 0 closure

- Enumerate every API endpoint and verify authentication, CSRF, rate limits, branch scoping, and role/capability checks.
- Enumerate every admin route and every service entry point, including reports and downloads.
- Review customer tracking endpoints and the courier location API against the previously recorded GPS privacy and endpoint security exclusions.
- Inspect all report SQL for branch predicates and every CSV/export/download route for cross-branch leakage.
- Complete role-string reference inventory across CLI scripts, fixtures, tests, views, docs and schema.
- Produce the final route/service capability mapping and negative-test checklist before introducing central authorization code.


## Extended admin-controller review

- `admin/acquisition_costs.php`: assigned-branch proposal/list access, but approval UI is literal ADMIN-only. Map proposal/review to Branch Manager with different-actor and same-branch checks.
- `admin/deliveries.php`: combines manager assignment, courier execution and cashier remittance functions in one controller. Its role-conditional rendering is not sufficient; service methods remain authoritative. Front Desk remittance receipt must remain distinct from Courier COD collection and from Branch Manager discrepancy review.
- `admin/inventory.php`, `admin/stocktaking.php`, `admin/stock_evidence.php`: branch-scoped manager surfaces. Stocktaking sign-off is literal ADMIN-only in both page and service and must become independent Branch Manager approval, preserving opener/counter separation. Evidence downloads must remain private and branch-authorized.
- `admin/locations.php`: branch-scoped location administration. Decide whether this is Branch Manager operational capability; it must not become a global Super Admin-only feature unless it changes branch lifecycle or platform-wide configuration.
- `admin/parts_transfers.php`: branch-scoped cross-branch transfer, loss/recovery/valuation workflow. It loads destination branch names globally to support transfer selection, but each actual origin/destination operation must prove assignment at the relevant branch. Valuation approval is literal ADMIN-only in UI and service; replace with a different source-branch Branch Manager.
- `admin/customer-interactions.php`: currently Admin/Manager/Technician only. Front Desk should have customer communication capability for intake/estimate/payment/pickup, but not technician-only diagnostic notes or internal repair controls. Split the current broad page actions by capability.
- `admin/activity.php`: relies on role-based `activityGroups()`; inspect the group definitions and query scoping before mapping to new roles.
- `admin/branches.php`: remains global branch lifecycle; Super Admin only.
- `admin/staff.php`: needs a distinct Super Admin governance path for Branch Manager account creation/assignment and a Branch Manager path for non-elevated staff within assigned branches. The existing staff repository assumes the actor is ADMIN and does not support Branch Manager ownership.
- `admin/dashboard.php`: global Admin dashboard must not be inherited by Branch Manager; branch work belongs in the branch workspace.

## API and test-tree observations

The branch tree currently contains no top-level `api/` directory, but there are still server endpoints in `admin/`, customer tracking routes, courier-location code and tools. Endpoint inventory must be based on the complete tree and request handlers, not directory names alone.

Existing automated test coverage is broad and domain-specific: branch management, staff management, ticket issuance, quotes, payments/pickup, COD delivery, inventory evidence/quarantine, stocktaking, acquisition costs, parts transfer/loss/recovery/valuation, device handovers, customer interactions, reports, activity and audit history. These are the primary regression suites to extend with new-role positive and negative authorization cases.


## Existing test-suite assumptions that must change

The inspected test suites confirm that many tests are intentionally asserting the legacy model and will need behavior-aware updates:

- `tests/branch-management.php` bootstraps an active ADMIN and asserts MANAGER cannot administer branches. It should assert SUPER_ADMIN can manage global branch lifecycle, BRANCH_MANAGER cannot, and newly created branches do not create implicit assignments.
- `tests/staff-management.php` currently exercises Admin-owned staff scope and blocks administrator targets. Split into Super Admin governance tests (Branch Manager creation/assignment) and Branch Manager assigned-branch non-elevated staff management tests, including multi-branch target ownership and no elevation.
- `tests/payment-pickup.php` uses Manager as bill issuer, separate Cashier accounts for receipts, and Admin for transfer-cost approvals. Update fixtures and assertions to approved role boundaries. Crucially, current void/correction/refund tests prove legacy Manager/Admin direct actions; they must be rewritten to prove request/approval maker-checker and self-approval denial.
- `tests/stocktaking.php` creates separate Admin accounts for count/sign-off and explicitly expects Manager sign-off to fail. Replace these with two distinct assigned Branch Managers and assert same-actor, unassigned manager and Super Admin sign-off are rejected.
- `tests/part-acquisition-costs.php` and related parts loss/recovery/valuation tests create Admin reviewers and assert different-Admin approval. Change reviewer fixtures to different Branch Managers assigned to the correct source branch; assert Super Admin cannot substitute as operational approver.
- `tests/migrations.php` already tests cancellation, migration locking, upgrade, rerun and partial-index recovery. Extend it with role migration preflight, identity/assignment/audit preservation, unknown-role rejection, interrupted migration rerun and idempotence.
- Browser tests for staff, workspace, reports, intake, cash, COD delivery, stocktaking, audit and branch management must validate both visible navigation and direct URL/POST denial. UI-only assertions are not sufficient.

Do not mechanically replace role strings in tests. A passing suite must demonstrate the new separation of governance, branch operations, Front Desk, Technician, Courier and Viewer, including negative tests.


## Stage 1 initial implementation checkpoint

A new isolated policy module has been added at `app/authorization/policy.php`, with a standalone test at `tests/authorization-policy.php` and a focused GitHub Actions workflow at `.github/workflows/approved-role-policy.yml`.

The module currently provides:
- Canonical role identifiers and explicit legacy normalization aliases.
- A closed capability map with no wildcard permissions.
- Separate Super Admin governance capabilities and Branch Manager operational capabilities.
- Explicit Front Desk, Technician, Courier and Viewer boundaries.
- A branch assignment predicate requiring an active account, active branch and exact explicit branch assignment.
- A branch-capability helper that deliberately refuses to treat platform governance as branch operational access.

**Important limitation:** the module is not yet included by `app/auth.php`, controllers or services. It does not change current application behavior. It is a policy foundation only; the route/service capability map, role schema compatibility, maker-checker finance workflow and domain-specific adoption are still pending.

A push-triggered CI workflow has been committed, but no workflow run was returned for its commit at the time of this inventory update. Therefore the policy tests are **not yet reported as CI-passing**. The next verification step is to obtain an actual Actions run or execute the test in the repository's supported PHP environment before wiring this module into authorization paths.


## Stage 1 compatibility checkpoint — 2026-12-03

The canonical role schema compatibility step is now implemented on the isolated branch:

- Fresh-install `users.role` ENUM includes `SUPER_ADMIN`, `BRANCH_MANAGER`, and `FRONT_DESK`, while retaining every legacy value.
- `database/migrations/role_model_compatibility.sql` performs one additive ENUM definition change. It does not update user rows, merge accounts, rewrite actor IDs, or touch branch assignments.
- `tools/migration_support.php` detects any missing canonical role values and lists the compatibility migration first. Re-running after a completed DDL statement is safe because the pending check sees all three values and skips it.
- `tests/migrations.php` now simulates a legacy ENUM in the disposable migration fixture and compares user IDs/role values and branch assignments before and after the migration.
- `tests/role-migration-contract.php` provides a database-independent static contract check against accidental data rewriting or drift between schema, migration runner and regression assertions.

**Verification:** GitHub Actions run [47040536604](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47040536604) completed successfully. It ran PHP syntax checks, the role-policy test and the static role-migration contract test. It did **not** execute `tests/migrations.php` against MySQL; the actual disposable-MySQL migration regression remains outstanding and must pass before any real database migration is considered.

**Current boundary:** The policy module is still not wired into authentication, routes or domain services. The compatibility migration adds allowed ENUM values only; it does not convert any existing account's role. No live database, deployed site, merge or production environment was changed.

**Next required work:** complete the route/API/service/report/export authorization inventory and direct-invocation denial tests; then add fresh database-backed migration execution in CI using a disposable MySQL service. Only after those gates should policy adoption proceed, beginning with authentication/session canonicalization and then domain service boundaries. Financial maker-checker implementation remains a prerequisite before any exceptional payment operation can be enabled under the new model.


## Follow-up verification — 2026-12-03

A fresh exact-branch inspection reconfirmed that the compatibility migration is additive: it expands the `users.role` ENUM with the three canonical labels and retains all legacy labels. The migration contains no user-row DML and does not alter branch assignments or historical actor IDs. The fresh-install schema carries the same transitional enum. The migration runner detects missing canonical labels and queues this migration before the other registered migrations.

The repository's inventory checkpoint records GitHub Actions run [47040536604](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47040536604) as successful for PHP lint, the policy test and the static migration-contract test. This run is not evidence of a MySQL migration execution. The database-backed `tests/migrations.php` remains unverified in this review; it requires a disposable database named with the `repairtrack_test_` prefix and exercises a legacy ENUM before running the full migration sequence.

### Exact remaining authentication and audit blockers

A fresh read of `app/auth.php` on this branch confirms these legacy assumptions remain active:

- `loginAccount()` optionally filters administrator login using literal `role = 'ADMIN'`.
- Successful sign-in stores the legacy Admin session compatibility keys only when the stored role is exactly `ADMIN`.
- `accountHome()` routes only literal `ADMIN` to the administrator dashboard.
- `currentAdmin()` returns an actor only for literal `ADMIN`.
- `requireAdmin()` denies every role except literal `ADMIN`.

`admin/audit-history.php` independently checks literal `ADMIN`. These are not cosmetic labels: they affect authentication eligibility, session identity, route selection and audit visibility. They must be migrated together with session freshness and direct-route regression tests. Do not solve them with a blind string replacement or by treating Super Admin as a branch operator.

The policy module remains intentionally unwired. The next safe work is to finish the complete route/API/service/report/export inventory and add direct-invocation negative tests, then implement authentication/session canonicalization in a separately testable slice. Do not start a broad authorization rollout until the inventory exit criteria are met.
