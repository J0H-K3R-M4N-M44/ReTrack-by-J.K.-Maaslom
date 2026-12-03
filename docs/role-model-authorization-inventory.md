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


## Stage 0 route, service and operational inventory — follow-up batch

This batch was inspected from the exact implementation branch, not the repository default branch. It expands the prior service/controller notes into concrete call-site groups and records the remaining implementation implications.

### Intake, repair, parts and customer interactions

| Entry point / service | Current enforcement found | Target treatment / test requirement |
|---|---|---|
| `admin/intake_create.php`, `admin/intake_issue.php`, `admin/ticket.php` | Controller role lists still use ADMIN/MANAGER/INTAKE_AGENT; ticket read path uses assigned branch | Front Desk and Branch Manager intake/ticket capabilities; explicitly test Front Desk cannot perform manager-only or technical actions |
| `app/intake/repository.php` | Actor is locked and checked against ADMIN/MANAGER/INTAKE_AGENT inside write path | Replace with canonical Front Desk/Branch Manager capability plus active explicit branch assignment, not controller-only checks |
| `app/intake/drafts.php`, `app/intake/rules.php` | Draft reads and edits join active branch assignments; branch IDs are checked against available assignments | Preserve exact branch predicate; test forged branch IDs and cross-branch draft IDs |
| `admin/device.php`, `app/console/repository.php` | Device view has broad legacy role list; assignment and QA are separately restricted; Technician progress is technician-only and assigned-device scoped | Front Desk gets only intake/device visibility and condition/evidence actions; Branch Manager assigns; Technician changes repair progress; independent QA actor. Direct service and POST tests required |
| `admin/quote.php`, `app/quotes/repository.php` | Quote controller allows legacy Admin/Manager/Technician/Intake Agent; service distinguishes technical quote edits from intake/customer communication | Split quote capabilities. Front Desk may communicate and process customer decisions; Technician/authorized manager retain technical estimate preparation; do not broaden all quote mutations |
| `admin/part_requests.php`, `app/parts/requests.php` | Technician-only assigned repair request creation; Admin/Manager review; branch/device consistency checks | Preserve Technician-only request creation and move review to assigned Branch Manager. Test unassigned Technician, Front Desk, Super Admin and wrong-branch reviewer denial |
| `admin/customer-interactions.php`, `app/customer/interactions.php` | Staff actions permit Admin/Manager/Technician; decision/close actions permit Admin/Manager; customer actions use private tracking credentials | Front Desk needs customer communication but not internal diagnostics; Technician sees repair-relevant interactions; Branch Manager decides/ closes operational requests. Verify ticket/branch scoping and customer-token authorization separately |
| `track.php`, `app/public/tracking.php` | Public tracking uses private token or short code plus PIN; exposes explicitly selected safe columns and customer-visible events; quote decisions and interaction actions require unexpired session and CSRF | Not a staff-role route. Preserve public privacy boundary; add regression for token/PIN, CSRF, session expiry, no private notes/contacts/serials/evidence leakage, quote revision binding and interaction ownership |

### Workshop, custody, stock and financial inventory

| Entry point / service | Current enforcement found | Target treatment / test requirement |
|---|---|---|
| `app/console/repository.php`, `app/console/workspace.php` | Technician list is assigned-device scoped; technician assignment and QA are separate; role-to-view logic is legacy string based | Map each operation to explicit capability; deny Front Desk technical assignment/progress and deny Technician cashiering/staff administration |
| `app/console/transfers.php`, `admin/transfers.php` | Transfer execution permits Admin/Manager/Courier with branch assignment; responsibility acceptance separately checks Admin/Manager at destination | Courier may execute assigned transfer only; Branch Manager accepts responsibility only at explicitly assigned destination. Test source/destination separation and cross-branch scope |
| `app/inventory/stock_ops.php` | Shared `stockAuthorizeManager()` requires active Admin/Manager and assigned active branch; adjustments, quarantine and count review have separate maker/checker logic | Convert helper to Branch Manager-only branch capability; retain independent reviewer and immutable evidence. Super Admin must not be treated as an operational manager |
| `app/inventory/stocktaking.php`, `admin/stocktaking.php` | Operations use branch manager helper; final sign-off still explicitly requires ADMIN and a different actor | Final sign-off must be a different active Branch Manager assigned to same branch; reject opener/counter, unassigned manager and Super Admin |
| `app/inventory/acquisition_costs.php`, `admin/acquisition_costs.php` | Proposal uses branch manager helper; approval explicitly requires ADMIN plus different actor | Independent assigned Branch Manager at same branch; test proposal/approval separation and no Super Admin substitution |
| `app/inventory/transfers.php`, `app/inventory/losses.php`, `app/inventory/recoveries.php`, `app/inventory/valuation.php`, `admin/parts_transfers.php` | Origin/destination manager checks, maker/receiver separation and source-branch financial review; valuation approval still literal ADMIN | Preserve branch-direction semantics. Each stage requires the correct assigned Branch Manager and independent actor. Test wrong branch, initiator approval, reporter approval and Super Admin denial |
| `app/inventory/reservations.php` | Admin/Manager/Technician accepted; Technician is install-only | Branch Manager manages reserve/release/return/quarantine; assigned Technician may install only for assigned repair; Front Desk/Courier/Viewer denied |
| `app/inventory/evidence.php`, `admin/stock_evidence.php` | Evidence access is branch-scoped; service comments explicitly exclude cashiers/technicians/other branches | Branch Manager-only evidence review/download; direct URL denial and cross-branch file access tests |
| `app/payments/repository.php`, `admin/cash.php` | Receipt recording includes Admin/Manager/Cashier; final bill issue and unpaid void allow Admin/Manager; correction allows Admin/Manager; refund allows Admin/Cashier | Front Desk records validated ordinary payments; bill issue responsibility needs explicit Branch Manager policy confirmation; void/correction/refund must be disabled until separate request/approval maker-checker exists. Keep cash receipt and COD remittance distinct |
| `app/delivery/repository.php`, `admin/deliveries.php` | Manager/Admin assign and reassign; Courier executes; remittance receipt includes Admin/Manager/Cashier; discrepancy review is manager/admin | Branch Manager assigns/reviews, Courier executes assigned run and records COD, Front Desk receives branch remittance, different Branch Manager resolves discrepancy. Test courier cannot assign/review and Front Desk cannot claim COD |
| `app/console/audit_history.php`, `admin/audit-history.php` | Service and page are literal ADMIN-only; query combines branch operational events, staff/branch events and cross-branch transfers | Split global platform audit (Super Admin) from assigned-branch operational audit (Branch Manager); carefully scope every UNION arm, related branch and export. Do not expose global staff/branch history to Branch Manager |

### Staff governance, reporting, activity, tools and fixtures

| Entry point / service | Current enforcement found | Target treatment / test requirement |
|---|---|---|
| `app/staff/repository.php`, `admin/staff.php` | Staff role choices are legacy; actor lock requires literal ADMIN; target scope is administrator-owned and excludes Admin targets | Super Admin creates/manages Branch Managers and assignments; Branch Manager manages non-elevated staff only within all assigned branches; prevent role elevation and shared-account scope escape |
| `app/staff/branches.php`, `admin/branches.php` | Branch write services lock literal ADMIN; list/load are global | Super Admin only; branch creation must not auto-assign managers |
| `app/staff/locations.php`, `admin/locations.php` | Admin/Manager allowed; service handles operational storage locations | Branch Manager within explicit branch assignment; not global platform governance |
| `app/console/reports.php`, `admin/reports.php`, `views/console/reports.php` | Report definitions vary by legacy role; SQL applies assigned branch predicates and Technician assigned-device filters; demand report is Admin/Manager-only | Rebuild each report from capabilities; audit every query, filter, pagination and export path. Super Admin global summaries must not silently become operational reports; Front Desk only approved counter/payment views |
| `app/console/activity.php`, `admin/activity.php` | Activity groups keyed by legacy role; a separate literal Admin check controls a wider view | Map groups to capabilities; Branch Manager sees assigned-branch activity only; Super Admin may see global audit but not operational work by default |
| `app/dashboard_data.php`, `admin/dashboard.php` | Dashboard query uses branch assignments associated with a legacy Admin actor; controller calls `requireAdmin()` | Replace with separate platform governance overview and branch operational workspace. Test global metrics are not leaked to Branch Manager |
| `views/workspace/navigation.php` | Navigation branches on ADMIN/MANAGER/INTAKE_AGENT/CASHIER/TECHNICIAN/COURIER/VIEWER | Update only after route/service permissions; navigation must never be treated as enforcement |
| `tools/create_admin.php` | CLI-only bootstrap inserts literal ADMIN | Rename/rework as explicit Super Admin bootstrap with safe duplicate/preflight rules; no branch operational assignment implied |
| `tools/simulation_data.php`, `tools/seed.php` | Separate Manager, Technician, Intake Agent and Cashier demo users; workflow actor references use identity keys | Preserve distinct Front Desk demo identities; fixture references remain identity-based, never collapse Cashier and Intake Agent into one user |
| `app/learning/simulations.php` | Learning scenarios keyed to old roles and old permissions | Rewrite scenarios to approved role responsibilities after service adoption |
| Existing tests | Branch/staff/payment/stocktake/acquisition tests assert legacy Admin/Manager/Cashier behavior; browser suites assert navigation and reports | Extend rather than mechanically replace: positive and negative role matrix, direct URL/POST/service invocation, multi-branch, maker-checker, public tracking and report-export isolation |

### Endpoint and exposure observations

- The exact branch tree has no top-level `api/` directory and no `api/courier_location.php` or `customer/track.php` path. The public customer tracking entry point is root `track.php`; the customer tracking service is `app/public/tracking.php`.
- This batch did not locate a dedicated courier live-location endpoint in the exact branch tree. Do not reintroduce GPS features or infer that the previously excluded live-courier tracking surface is safe. Recheck route aliases, rewrite rules and deployment webroot before any future exposure.
- Public tracking is a distinct token/PIN-based customer surface, not an authenticated staff API. It still needs its own abuse, privacy, CSRF and information-disclosure regression tests.
- Sensitive downloads include intake evidence, inventory/stock evidence and any generated reports. Each download must revalidate current user, active branch assignment and record ownership at request time; hidden links are insufficient.
- No code changes to runtime authorization were made during this inventory pass.

## Corrections to earlier inventory wording

The current exact-branch `database/schema.sql` already includes the three canonical enum values alongside all legacy values, and `database/migrations/role_model_compatibility.sql` plus migration-runner detection are present. Earlier introductory wording that described the fresh schema as legacy-only is historical and superseded by the Stage 1 compatibility checkpoint below. The schema migration still does not convert existing user rows.

## Stage 0 disposition

The inventory is materially expanded but **Stage 0 remains open**. The following are still required before closure:

1. Exhaustive scan of every PHP request handler and included service for direct role comparisons, authorization helpers and mutating actions; capture any routes not listed above.
2. Exhaustive report/export/download SQL review, including all query branches and UNION arms.
3. Route/rewrite/webroot review to establish all externally reachable PHP endpoints, especially whether any legacy courier-location handler is routed indirectly.
4. A final role/action/branch-scope matrix that maps each service function and each direct controller action to its canonical capability and negative tests.
5. Add direct-call denial tests for high-risk services before policy adoption; no broad central-policy wiring yet.

This is a student EDP project. The working objective is a defensible, demonstrable academic system with coherent role boundaries and repeatable local automated evidence. A production deployment, live migration, hosted pilot, full manual UAT campaign or release certification is not assumed or required unless the project owner separately chooses that scope. The no-merge/no-deploy boundary remains in force, but it is a safety constraint rather than a presumption that deployment will occur.


## Report, audit and private-download deep review — 2026-12-03

Exact-ref inspection of `admin/reports.php`, `app/console/reports.php`, `app/console/workspace.php`, `app/console/repository.php`, `app/console/audit_history.php`, `admin/audit-history.php`, `admin/intake_evidence.php`, `app/intake/evidence.php`, `track.php` and `app/public/tracking.php` adds the following findings.

### Reports and branch scoping

- Report page access is guarded by `consoleCanViewReports()`, whose allow-list is still the four legacy roles ADMIN, MANAGER, TECHNICIAN and CASHIER. Report definitions and calculations also branch on legacy strings. FRONT_DESK has no report definition; SUPER_ADMIN and BRANCH_MANAGER are not recognized.
- Cashier reports aggregate counter cash payments and outstanding bill balances. The payment query joins payments to tickets/bills and applies `consoleScope()`; the service also has a role-specific branch. Do not grant this report to all Front Desk users without deciding whether it exposes payment history and balances beyond their counter responsibilities.
- Technician report scope adds `d.assigned_technician_id = current user` to the explicit branch-assignment predicate. Preserve both conditions; branch assignment alone is not sufficient for technician-only performance data.
- Manager/admin demand analysis reads symptom and condition selections plus customer upgrade/customization request categories. It is branch-filtered through `consoleScope()`; classify it as branch-management reporting, not a global report.
- The report controller starts a repeatable-read transaction, obtains assigned branches via `intakeBranches()`, rejects a requested branch not in that list, and passes the selected branch to report queries. The shared scope still uses explicit assignment and active-branch checks. No report CSV/export endpoint was found in this targeted route batch; the exhaustive route/export inventory remains open.
- `consoleScope()` itself only checks assignment and active branch, not the account's active status. Current page entry points call `requireAccount()`, which freshly checks active status, but direct service callers/tests must supply a freshly authenticated actor. Keep that precondition explicit in service tests.

### Audit history: material scoping hazard

- Both `admin/audit-history.php` and `auditHistoryPage()` reject every role except literal ADMIN. This must become two explicit views: Super Admin platform audit and Branch Manager assigned-branch operational audit.
- The audit query is a large `UNION ALL` with separate entity ownership joins for repairs, devices, estimates, bills, inventory, transfers, evidence, stocktakes, customer requests, part requests, staff and branches. Unknown entity types are omitted, which is a good fail-closed property.
- The final query filters by explicit branch assignments, including either endpoint of a transfer. However, this is not sufficient to safely reuse the current query for Branch Managers:
  - The staff-event UNION aggregates all active branch names for a target account after joining any branch assignment shared with the acting administrator. A manager could therefore see a target user's email and names of other branches outside their own scope.
  - The transfer UNION exposes both origin and destination branch names when the actor is assigned to either endpoint. That may disclose the other branch's identity and transfer metadata to a one-branch manager.
  - The branch-event UNION is not intrinsically branch-operational; it includes global branch lifecycle events, then relies on the final assignment filter. Global governance events must remain Super Admin-only.
  - The staff UNION's `MIN(branch_id)` representative branch can also cause inconsistent inclusion: a target assigned to multiple branches may be omitted if the minimum branch is not assigned to the viewer, or included with aggregate metadata spanning other branches if it is.
- Therefore, do not merely replace the ADMIN string check with BRANCH_MANAGER. Build a separate branch-audit query/projection that scopes every UNION arm and every displayed field to the manager's assigned branches, avoids cross-branch aggregation, and excludes platform governance events. Add tests for multi-branch staff targets and transfers where only one endpoint is assigned.
- Super Admin global audit must not inherit the branch-assignment predicate as its only scope mechanism; it needs a distinct global query and must still exclude routine operational powers.

### Evidence and public tracking

- `admin/intake_evidence.php` is authenticated with `requireRoles(['ADMIN','MANAGER','INTAKE_AGENT'])`. The issued-ticket path joins the ticket's accountable branch to the requesting user's assignment and an active branch. It validates evidence kind, private storage path, symlink status and actual image bytes, and sends no-store/nosniff/CSP headers. The temporary issue-form path calls `intakeIssueDraft()` before serving form-held evidence.
- `app/intake/evidence.php` requires configured storage outside both the project and document root, rejects unsafe names/symlinks and validates image bytes. These are useful storage controls; role conversion must preserve them. Direct URL tests must cover wrong role, revoked assignment, inactive branch, invalid ticket, temporary form expiry and symlink/path tampering.
- Public `track.php` is a separate token/PIN customer portal. `publicRepair()` explicitly selects customer-safe columns, hides PIN hashes, contacts, serials, evidence and private notes, and revalidates the access token on each request. The short code path verifies a PIN and uses a dummy hash for unknown codes. Login attempts are rate-limited in the route; customer mutation paths use the portal session and CSRF checks in the controller flow. Keep this route outside staff role authorization and retain dedicated privacy/abuse tests.
- Public tracking currently returns branch name/phone and, only while custody is recorded at a location, the location branch's address and coordinates. This is branch-location data, not live courier GPS. It must not be confused with or used to re-enable the previously excluded customer-facing live courier GPS feature. Confirm the product's intended location disclosure in privacy tests.
- `.htaccess` denies direct HTTP access to app/config/database/docs/tests/tools/views/storage and common source/secret/archive file extensions, and disables directory indexes. It contains no rewrite rules in the inspected file. This is defense in depth only; deployment document-root configuration and any server-level aliases remain outside this repository-file check.

### Current disposition

This pass found no basis to close Stage 0. The role migration must not start replacing route guards until the complete externally reachable route list, export/download list, audit projection design and direct-service denial tests are recorded. No runtime permission code was changed in this pass.


## High-risk direct-service authorization review — stocktake, staff and financial valuation

Exact service and test inspection confirms the current legacy-role controls are not equivalent to the approved role policy. Existing regression tests are valuable for business invariants, but their ADMIN/MANAGER fixtures must be deliberately translated rather than mechanically renamed.

### Stocktaking

- `stocktakeAccess()` permits active assigned ADMIN or MANAGER. `stocktakeOpen()`, `stocktakeCount()`, `stocktakeSubmit()`, `stocktakeCancel()` and desk/history access rely on `stockAuthorizeManager()` and/or this access predicate. Under the approved model, only BRANCH_MANAGER should perform branch stocktaking; SUPER_ADMIN must not gain operational stock access merely because it previously mapped to ADMIN.
- `stocktakeDecide()` separately requires literal ADMIN after branch-manager scope authorization. This maps to a different active BRANCH_MANAGER assigned to the same branch, not SUPER_ADMIN. Existing independent-review constraints remain: opener, any counter (including historical counters), and other maker actors cannot sign off; zero variance and fresh shelf state are required for sign-off.
- Current `tests/stocktaking.php` already covers wrong branch, cashier denial, stale shelf snapshots, maker-checker, historical counter exclusion, recount and no inventory movement. Add canonical-role fixtures and explicit denial for SUPER_ADMIN, FRONT_DESK, TECHNICIAN, COURIER and VIEWER; add cross-branch reviewer denial and a same-branch independent BRANCH_MANAGER approval case. Preserve the operational integrity assertions.
- A likely subtle gap to investigate before conversion: the generic `stockAuthorizeManager()` helper is shared across multiple inventory services. Its current ADMIN allowance is an operational privilege leak relative to the approved split. Do not globally remove ADMIN until every caller is classified; replace with narrowly named role/capability checks and per-service tests.

### Staff governance

- `staffRoles()` offers MANAGER, INTAKE_AGENT, TECHNICIAN, COURIER, CASHIER and VIEWER. It does not offer the approved canonical roles. The create/edit service and UI treat the acting actor as an administrator, and `staffLockAdmin()` insists on literal ADMIN.
- The current staff roster scope excludes ADMIN targets and requires ownership of every assigned branch. That all-assignments rule is a sound isolation constraint for Branch Manager staff management, but it needs a separate governance service for Super Admin to create/deactivate/recover Branch Manager accounts and assign/revoke explicit branch scopes.
- Branch Managers must not create or modify Super Admin or other Branch Manager identities, elevate staff, or edit an account with any assignment outside their own explicit branch set. Super Admin must not be handed the routine branch staff roster mutation path.
- Existing `tests/staff-management.php` tests staff creation, rollback, activation, token separation/expiry, account deactivation, stale edits and multi-branch scope. Rework fixtures to distinguish Super Admin governance from Branch Manager roster actions. Add explicit denials for cross-branch assignment tampering, role elevation to BRANCH_MANAGER/SUPER_ADMIN, and management of peer Branch Managers.

### Loss valuation and acquisition cost approval

- `partsValuationPropose()` uses `stockAuthorizeManager()` at the receiving branch and blocks the dispatcher from proposing their own loss valuation. This should become BRANCH_MANAGER-only at the receiving branch.
- `partsValuationDecide()` uses the same helper at the sending branch, then separately requires literal ADMIN and excludes dispatcher, reporter, loss reviewer and proposer. Replace literal ADMIN with a different active BRANCH_MANAGER assigned to the source branch; preserve all actor-separation and physical-ledger reconciliation checks. SUPER_ADMIN must not approve operational valuations.
- `partsValuationHistory()` permits ADMIN/MANAGER with assignment to either endpoint. This is too broad for a one-branch manager if the returned projection includes both branch identities or sensitive source-cost data. Review the selected fields and scope the manager projection to the assigned side; Super Admin can receive the governance-wide view.
- Acquisition-cost proposal/decision and other loss/recovery/transfer approvals use similar legacy ADMIN/MANAGER patterns. They need a per-operation policy table and tests for branch endpoint, role, actor separation and stale physical state. Avoid blanket conversion of the shared helper.

### Existing test harness limitation

- `tests/payment-pickup.php`, `tests/stocktaking.php`, `tests/staff-management.php` are database-backed integration tests and require a disposable `repairtrack_test_*` MySQL database. Their existence or source inspection is not evidence they have executed in this session.
- No test execution is claimed by this documentation commit. Runtime authorization remains unchanged.


## Authorization regression baseline milestone — 2026-12-03

The operation-level target contract has now been added to `docs/approved-role-model-permission-matrix.md`. It records the intended actor, branch scope, maker-checker requirements and explicit denials for intake, repair, billing, financial exceptions, inventory, inter-branch movement, delivery/COD/remittance, staff governance, audit/reporting and evidence downloads.

The pure policy regression test now also freezes a deny baseline for sensitive role/capability pairs, verifies that governance capabilities cannot pass through the branch-operation helper, and verifies that the legacy Intake Agent and Cashier aliases do not gain approval or inventory-management powers.

**Verification:** GitHub Actions run [47056610152](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47056610152) passed PHP syntax checks, the policy regression test and the additive role-migration contract test on commit `3cbfa3b60a94c6b6764c1d06015aa1f4a90dd183`.

**Limits:** This is a policy-unit/static contract pass only. It does not execute payment, stocktaking, staff, inventory, delivery, evidence, report or audit service tests; it does not run MySQL migration tests; and it does not establish that controllers or services enforce the matrix. No runtime authorization behavior was changed.

### Next required milestone

Build the service-level regression baseline domain by domain, beginning with the highest-risk financial and inventory approval paths. Add canonical-role fixtures and direct-service negative tests using only a disposable `repairtrack_test_*` database. If the required MySQL test environment is unavailable, do not claim those tests passed and do not wire the policy into runtime authorization. After each service family has passing positive, negative, branch-isolation, maker-checker and concurrency tests, migrate that family to capability checks with fresh actor and resource validation.

## Service-level regression inspection — financial and inventory

Added `docs/service-authorization-regression-gaps.md` after inspecting the actual payment, stock-management, stocktaking and valuation service gates. The inspection confirms that canonical roles are not yet recognized in these services. Legacy ADMIN also retains cash-desk and inventory powers, while existing direct refund/void/correction paths lack the independent request/approval control required by the approved model. The inventory approval paths still require literal ADMIN. These are documented implementation gaps, not accepted behavior.

No service code or runtime permissions changed. No database-backed tests or MySQL migration were run. Next work is to design and test the persisted financial exception request/approval lifecycle, then migrate ordinary bill/payment/pickup gates and inventory service gates in isolated increments using disposable test databases only.

## Financial exception approval design milestone — 2026-12-03

Added `docs/financial-exception-approval-design.md` after inspecting the current payment repository, cash controller, bill-change migration, fresh schema, migration runner, and payment/pickup regression fixture.

The design specifies persisted requests for unpaid-bill voids, paid-bill total corrections and refunds; a separate active Branch Manager explicitly assigned to the bill's accountable branch must approve and execute the request. Self-approval, Super Admin fallback, cross-branch approval, stale bill versions and duplicate execution are denied. Approval and financial execution are one transaction, with maker/checker identity and lifecycle audit events retained.

The current bill-issuance path has no supported exceptional-discount workflow. The design deliberately defers discount requests until pricing, rounding, tax, payment and bill-history semantics can be specified; it does not disguise a discount as a correction.

**Current state:** design/documentation only. No schema, service, controller, UI, or runtime authorization behavior changed. No database migration or database-backed test was run. The design includes an implementation sequence and disposable-database regression matrix. Next is to implement the additive request schema and service APIs, then tests, before exposing approval controls in the UI.

## Financial exception schema checkpoint — 2026-12-03

The financial exception design has advanced into its first additive schema slice. Added `database/migrations/financial_exception_approvals.sql` and the matching fresh-schema table `repair_bill_exception_requests`. The table records the bill and branch snapshot, action and amount, maker, checker, version hash, idempotency key, lifecycle timestamps/status, and resulting bill-change reference. The migration runner detects and lists this migration after the existing bill-change migration.

Added `tests/financial-exception-migration-contract.php` and wired it into the approved-role policy workflow. GitHub Actions run [47088817060](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47088817060) passed PHP syntax and static policy/migration contract checks on commit `e3f09e71f35bb3a28013c39ba799b0935917497f`.

**Limits:** this is a schema and static-contract checkpoint only. No MySQL DDL was executed; no database-backed behavior, transaction, concurrency, or rollback test was run. No runtime financial authorization changed, and existing direct void/refund/correction services remain temporarily active until replaced in a tested service/controller slice.

**Next:** implement request creation, independent same-branch Branch Manager decision, and atomic execution in the payment repository; add disposable-MySQL regression coverage before wiring the new workflow into the cash UI.

## Financial exception service API checkpoint — 2026-12-03

Added payment-repository service entry points for persisted financial exception submission and independent Branch Manager decision/execution. Submission supports unpaid bill void requests, paid bill total corrections, and refunds. The service locks and revalidates the bill, checks canonical requester roles and branch scope, rejects duplicate pending requests, stores a hash of the one-use nonce, and audits the request. Identical nonce retries return the existing request ID; nonce reuse with different payload is refused.

The decision service requires an active assigned \`BRANCH_MANAGER\`, rejects self-approval, locks the bill and request, and revalidates the current bill version and delivery/payment/change state. It commits rejection or stale outcomes without financial mutation. Approval executes the bill void or inserts the bill-change ledger row and marks the request approved in the same transaction. The independent checker is the actor on a correction/refund ledger row.

Added static service-contract assertions and included payment repository syntax lint and the contract test in the approved-role workflow.

**Not complete:** the cash controller/UI still uses the legacy direct void/refund/correction mutators, which remain callable and bypass the new maker/checker workflow. The new API is not yet exposed in the UI. The static test does not exercise MySQL behavior. No disposable-MySQL service tests, concurrency tests, rollback injection, or UI regression have been run; no CI result for this latest service commit has been confirmed. Do not treat the new functions as an active end-to-end control until regression tests pass and legacy paths are removed.

**Next:** implement disposable-MySQL service tests for authorized and denied roles, same-branch independent approval, self/cross-branch/inactive-account denial, duplicate nonce and pending-request behavior, stale requests, and transaction rollback. Only after those tests pass should the cash controller be migrated and the direct mutators disabled.

## Financial exception database regression checkpoint — 2026-12-03

Added disposable-MySQL regression coverage for maker self-approval denial, cross-branch checker denial, Super Admin operational denial, independent same-branch Branch Manager execution, Front Desk request submission, duplicate pending-request prevention, idempotent nonce retry after execution, and stale-request closure after an intervening payment.

The first full workflow attempt exposed a migration-order defect: \`staff_workspace.sql\` rewrote the users role ENUM to legacy-only labels after the canonical role migration. Removed that conflicting statement so the dedicated role migration remains authoritative.

GitHub Actions run [47090948063](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47090948063) passed in full on disposable MySQL 8.0.46. The PHP payment/pickup and financial-exception regression step, migration regressions, and automated Chrome billing/pickup, COD and staff-workspace checks all succeeded.

Correction/refund, rejection, duplicate approval, concurrency and rollback-injection tests remain outstanding. Legacy direct mutation methods and the existing cash controller remain unchanged and still bypass the new service workflow. No live database, merge, or deployment operation occurred.

### Expanded financial exception regression — 2026-12-03

Extended \`tests/payment-pickup.php --financial-exceptions\` to cover correction and partial refund execution, checker attribution on the bill-change ledger, over-refund denial, duplicate decision denial, reason-required rejection without a ledger mutation, and rollback after an injected failure at the final approval audit insert.

The expanded PHP payment/pickup regression step passed in GitHub Actions run [47091357323](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47091357323) against disposable MySQL 8.0.46. Its overall browser workflow was still running when this note was added. The previous complete workflow run [47090948063](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47090948063) passed all migration, payment/pickup, and automated browser checks.

Remaining service-test gap: simultaneous maker submissions and simultaneous checker approvals. The cash controller still uses the old direct mutation methods, so the new request/approval services are not yet the active end-to-end workflow.

### Financial exception concurrency checkpoint — 2026-12-03

Added two-process tests using independent PHP workers and database connections. Competing makers submitting against the same bill produce exactly one pending request; competing Branch Manager approvals produce exactly one execution and one refusal after the request becomes terminal. The PHP payment/pickup regression step in run [47091688659](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47091688659) passed, including these races, against disposable MySQL.

The full workflow browser checks were still in progress at the time of this note. The remaining major implementation gap is integration: the cash controller still uses legacy direct mutation functions, and the new request/approval services are not yet the active end-to-end path.

### Financial exception workflow implementation checkpoint — 2026-12-03

The cash desk and Branch Manager approval workflow is integrated on this branch. See \`docs/financial-exception-approval-design.md\` for the state machine and operational detail.

- Cash desk VOID/CORRECTION/REFUND now create persisted requests; legacy direct mutator functions fail closed.
- Branch Manager review is explicitly assigned-branch scoped, maker-excluded, CSRF-protected and one-use-form protected.
- Request history records maker/checker/status/reason. Approval executes atomically against a locked, current bill.
- BRANCH_MANAGER / FRONT_DESK and legacy MANAGER / INTAKE_AGENT / CASHIER aliases are supported; Super Admin is excluded from routine cash operations. Front Desk alone records payments and paid pickups.
- Cash desk lock ordering and bounded deadlock retry are covered by concurrent regression tests.
- PHP service, disposable MySQL integration, and browser regression suite passed in post-cleanup run 47098976908; approved-role static contracts passed in run 47099039764.
- This closes the financial-exception workflow implementation slice only. It does not establish authorization completeness for inventory, transfers, reports/audit, evidence downloads, staff governance or all route/service entry points.

### Branch inventory operations authorization checkpoint — 2026-12-03

- Shelf count, quarantine creation, quarantine disposition and independent count-review decisions now use a dedicated `stockAuthorizeBranchManager()` gate: active `BRANCH_MANAGER` or legacy `MANAGER`, with an explicit active assignment to the target branch.
- The broad `stockAuthorizeManager()` helper was deliberately left unchanged because transfer, loss, recovery, acquisition-cost and valuation services have distinct endpoint and approval rules. No blanket shared-helper conversion was made.
- `admin/inventory.php` and the workspace navigation now expose branch inventory to Branch Managers (and the legacy Manager alias); Super Admin is denied the operational inventory route.
- Regression coverage includes canonical Branch Manager stock writes and independent quarantine/count approvals, legacy Manager compatibility, Super Admin denials at direct service entry points, branch assignment denial, stale shelf snapshots, reservations, duplicate disposition and maker-checker enforcement.
- Disposable-MySQL PHP regression passed in [run 47104493689](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47104493689). The Chrome run completed the branch-inventory quarantine and count flows, then failed later in the separate cross-branch transfer/evidence journey when financial-loss history was unavailable for the current actor/branch. This is not a pass for the full browser suite.
- This closes only branch shelf operations and their inventory page boundary. Transfer/evidence, loss/recovery, acquisition-cost and valuation services still need independent role and branch-scope completion.

### Stocktaking authorization implementation checkpoint — 2026-12-03

- All stocktake service entry points now use a stocktaking-specific gate: active BRANCH_MANAGER or legacy MANAGER, plus an explicit active assignment to the stocktake branch. The broad shared inventory-manager helper is not used here.
- SUPER_ADMIN / legacy ADMIN cannot open, count, submit, cancel, sign off or return stocktakes.
- Final sign-off and recount return require a different assigned Branch Manager. The opener and any historical counter remain excluded by the service's maker-checker checks.
- The controller and navigation now expose the stocktake workspace to Branch Managers, not Super Admins. The service remains the enforcement boundary.
- Regression coverage includes canonical BRANCH_MANAGER reviewer, legacy MANAGER maker/counter, Super Admin denial, cross-branch denial, opener/counter exclusion, recount and stale shelf snapshots.
- Disposable-MySQL stocktaking suite and browser workspace journey passed in [run 47102063070](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47102063070). Static service/controller role contract passed in [run 47100499103](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47100499103).
- This closes stocktaking only; stock operations, acquisition-cost approval, transfers, losses/recoveries and valuation still require their own operation-specific authorization work.

