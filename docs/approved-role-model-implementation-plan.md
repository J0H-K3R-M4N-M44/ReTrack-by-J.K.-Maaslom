# Approved role-model implementation plan

**Decision:** Approved by the project owner on 2026-12-03; recorded on GitHub Issue #65.  
**Implementation branch:** `role-model-approved-2026-12-03`  
**Status:** Planning and authorization inventory in progress. No application authorization or database behavior has been changed by this document.

## 1. Approved target model

| Target role | Scope | Allowed responsibilities | Explicit exclusions |
|---|---|---|---|
| `SUPER_ADMIN` | Platform-wide | Branch lifecycle; create/deactivate/recover Branch Manager accounts; assign/revoke branch scope; global configuration; cross-branch summaries and audit review | No routine intake, cashiering, stock movement or technician work; no audit deletion or payment-control bypass |
| `BRANCH_MANAGER` | One or more explicitly assigned active branches | Branch staff membership/role assignment; branch queue and technician allocation; stock oversight; branch reports; review/approval of defined financial exceptions | No unassigned-branch access; no platform-wide settings or global role creation |
| `FRONT_DESK` | Explicitly assigned active branches | Intake, customer/device registration, condition/evidence, ticket issuance, quote communication, approved payment recording and paid pickup | No technician diagnostics/repair/parts permissions; cannot approve own exception |
| `TECHNICIAN` | Assigned branch and assigned repair work | Diagnosis, repair, parts consumption, test/completion records | No cashiering or staff administration |
| `COURIER` | Explicitly assigned branches and assigned transfers | Existing transfer/delivery tasks only | No intake, cashiering or staff administration |
| `VIEWER` | Explicitly assigned branches | Existing read-only views only | No mutations or private data beyond existing viewer policy |

All authorization must be enforced on the server in page controllers and write services. Navigation visibility is not authorization.

## 2. Safe legacy-account compatibility

The role change is a permission migration, not a user-account merge.

- Existing `INTAKE_AGENT` and `CASHIER` user rows remain separate accounts and retain their user IDs, email addresses, password hashes, active state, branch assignments and historical audit attribution. Each is migrated to `FRONT_DESK`; neither account is deleted or combined with another.
- Existing `MANAGER` accounts become `BRANCH_MANAGER` and retain only their current explicit branch assignments.
- Existing `ADMIN` accounts become `SUPER_ADMIN`. Before migration, inventory and review all active Admin accounts and their current branch assignments. No new Super Admin is created implicitly.
- Historical records keep their original actor user IDs. Audit history is not rewritten to a new synthetic identity.
- New branches do not auto-assign any Branch Manager.
- Transitional enum/schema support must accept both old and new role strings during the rollout. Remove legacy enum values only in a later, separately verified cleanup migration.
- Migration must be transactional where supported, idempotent, backed up, and tested against a disposable copy of representative data. No live data migration is authorized by this approval.

## 3. Authorization architecture changes required

1. Introduce explicit role constants/helpers for Super Admin, Branch Manager, Front Desk, Technician, Courier and Viewer. Avoid scattered string-based role interpretation.
2. Replace ambiguous `requireAdmin()` use with purpose-specific checks:
   - platform governance: Super Admin only;
   - branch operations: Branch Manager within explicit assignment;
   - Front Desk intake and payment actions: Front Desk within explicit assignment;
   - technician actions: Technician with assignment checks.
3. Separate global Super Admin operations from branch-scoped management. A Super Admin may inspect/manage global branch and manager assignments, but must not inherit every operational permission merely because it is global.
4. Enforce branch scope in reads, exports, mutations, and service-layer transactions. Reject posted branch IDs that are not assigned.
5. Define and enforce maker-checker controls for refunds, voids, reversals, exceptional discounts and write-offs. Front Desk must never approve its own request. Approval requires a separate active Branch Manager assigned to the affected branch, a reason, and an immutable audit event.
6. Keep payment state derived from validated payment/change records. Never trust a posted status or client-calculated balance.
7. Update staff management so Super Admin can create/manage Branch Managers and explicit branch assignments, while Branch Managers can manage only non-elevated staff whose complete branch assignment set is within their own scope.
8. Update login destinations, navigation, staff workspace, simulations, seed/reset tools, documentation and reports consistently.

## 4. Required test coverage

- Role/action matrix tests for every sensitive route and service, including direct URL and direct POST/API denial.
- Branch isolation tests for list, view, create, update, assignment, export and mutation paths.
- Super Admin global governance tests and negative tests proving it does not gain routine counter/workshop permissions.
- Branch Manager tests proving unassigned branch access is denied, including multi-branch staff records and new-branch non-inheritance.
- Front Desk browser journey: intake → evidence → ticket → quote/customer approval → payment → paid pickup.
- Front Desk negative tests: technician-only pages denied; unapproved quote cannot proceed; insufficient/duplicate payment rejected; unpaid pickup denied; invalid branch denied; self-approved financial exception denied.
- Maker-checker tests: approver is active, distinct from requester, Branch Manager of affected branch, and approval/rejection is reasoned and audited.
- Migration tests: old roles map correctly; IDs, credentials, branch assignments and historical actor IDs remain unchanged; rerun is safe; rollback procedure is documented.
- Full regression: tickets, inventory, payment/billing, COD, concurrency, customer tracking, security guardrails and existing browser tests.
- CI must run all relevant suites and block merge on failure.

## 5. Implementation sequence

### Stage 0 — Authorization inventory (current)
Map every role check, staff-management path, branch-scope query, database enum, seed/demo account, test and documentation reference. Classify each as global governance, branch operation, front-desk, technician, courier or viewer.

### Stage 1 — Permission model and tests
Add a central role/permission definition and automated tests that describe the approved target matrix. No production behavior change until tests and call-site inventory are reviewed.

### Stage 2 — Compatibility schema and migration
Add new enum values without removing old ones. Prepare an idempotent migration and rollback notes. Test with disposable database snapshots.

### Stage 3 — Server-side authorization
Implement Super Admin global governance and Branch Manager branch-scoped controls. Apply Front Desk permissions to intake and cashier workflows. Update write services and direct routes, not just UI/navigation.

### Stage 4 — Financial exception controls
Implement separate requester/approver identity, branch-bound approval, reason, amount/context and append-only audit evidence. Do not infer thresholds; until approved, all listed exceptions require Branch Manager approval.

### Stage 5 — Legacy role migration and UX/docs
Run migration only in test fixtures first. Update workspaces, staff forms, seed data, reset utilities, help content and role documentation.

### Stage 6 — Automated acceptance and release evidence
Run PHP lint, unit/integration suites, browser journeys, negative authorization tests, migration tests and security guardrails. Record results and residual risks. No merge/deploy/live migration without separate release authorization.

## 6. Unresolved policy defaults

These defaults are safe and apply unless the project owner changes them:

- A Branch Manager may manage more than one branch only when each branch is explicitly assigned.
- Every listed financial exception requires a different authorized Branch Manager approver; no amount threshold is assumed.
- Super Admin emergency operational access is not enabled by default. Any later break-glass mechanism must be time-limited, reason-recorded and audited.
- Existing separate Intake Agent and Cashier accounts are not combined or deleted. Both become Front Desk accounts while retaining their distinct identities and audit histories.
- Full manual UAT is not a release gate due to the stated manpower constraint. Automated evidence is mandatory, but the residual risk of omitting human UAT must be accepted by the accountable project owner before production release.

## 7. Safety boundary

This branch is the only authorized implementation target. Do not modify the default branch, Visual baseline, frozen UAT evidence branch, deployed host, production database or customer data. Do not merge or deploy under this approval alone.


## Student EDP scope clarification — 2026-12-03

The project owner clarified that RepairTrack is a student EDP project and may never be deployed. The implementation plan is therefore to deliver a coherent, demonstrable academic system with repeatable local automated evidence. Do not treat production deployment, hosted pilot, live migration, full manual UAT campaign or release certification as assumed deliverables. Preserve the existing no-merge/no-deploy/no-live-database boundary; any later deployment is optional and would require separate scope and authorization.

This clarification does not justify weakening the design. Role separation, branch isolation, payment integrity, privacy and reliable workflows remain important because they determine whether the academic system is internally coherent and safe to demonstrate. Replace production-only release ceremony with a documented local/demo acceptance checklist and automated regression evidence. Use disposable test databases and synthetic demo records only.
