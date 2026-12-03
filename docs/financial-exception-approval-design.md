# Financial exception approval design

**Status:** implemented on the isolated branch; disposable-MySQL, concurrency, rollback, and browser regression passed in run 47098725308  
**Branch:** `role-model-approved-2026-12-03`  
**Scope:** unpaid bill voids, paid-bill total corrections, and refunds  
**Out of scope for this increment:** ordinary counter payments, paid pickup, bill issuance, live database migration, deployment, and production data changes

## Current implementation status — 2026-12-03

The original sections below document the approved target design and its implementation sequence. They are retained as the design rationale; where they describe controller/service work as pending, the later **Cash desk and approval workflow integration** section supersedes that historical wording.

The current branch implements the target flow:

- Cash desk VOID, CORRECTION and REFUND actions create persisted exception requests. They do not mutate the bill at request time.
- An assigned, active, independent Branch Manager approves or rejects. Approval revalidates the locked bill and executes the financial mutation atomically with request state and audit writes.
- Rejection requires a reason. Stale requests close without financial mutation. Direct legacy void/correction/refund service entry points fail closed.
- The review queue is branch-scoped and maker-excluded; the controller applies CSRF and one-use form protection.
- Exceptional discounts are deliberately not implemented. No Super Admin operational approval fallback exists.
- Counter payment and paid pickup remain Front Desk operations; bill issue and exception review remain Branch Manager operations.

The complete disposable-MySQL service regression, including void, correction, partial refund, rejection, stale-state, idempotency, concurrency and injected rollback cases, plus Chrome billing/pickup, COD and staff-workspace checks, passed in [run 47098725308](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47098725308). Static approved-role contracts passed in [run 47099039764](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47099039764).

This verifies the financial exception workflow slice only. It is not a certification of all role-controlled services, inventory, transfer, report/audit, evidence-download, or staff-governance paths. No live database, merge, or deployment operation occurred.

## 1. Finding

The current payment repository performs the financial mutations directly:

- `cashVoidUnpaidBill()` changes an issued bill to `VOIDED` after checking that it is unpaid, the ticket is open, no previous bill changes exist, and no delivery is active.
- `cashRecordBillChange()` inserts a `CORRECTION` or `REFUND` row after validating the bill state and amount.
- The cash controller calls these methods directly after a single-user review/confirmation form.
- Existing role checks are legacy `ADMIN`, `MANAGER`, and `CASHIER` checks. They do not implement the approved canonical role model.
- Neither path requires a separate approver. The actor who requests the change also executes it.

The existing `repair_bill_changes` and `audit_events` tables provide a financial change record, but they do not model a request, independent decision, or the relationship between maker and checker.

## 2. Approved authorization contract

| Operation | Requester | Approver / executor |
| --- | --- | --- |
| Void an unpaid issued bill | `FRONT_DESK` or `BRANCH_MANAGER` | A different active `BRANCH_MANAGER` assigned to the bill's accountable branch |
| Correct a paid bill total | `BRANCH_MANAGER` | A different active `BRANCH_MANAGER` assigned to the bill's accountable branch |
| Refund an eligible paid bill | `FRONT_DESK` or `BRANCH_MANAGER` | A different active `BRANCH_MANAGER` assigned to the bill's accountable branch |

Rules:

- The requester's and approver's user IDs must differ.
- Both accounts must be active when acting. The approver must have an explicit assignment to the bill's active accountable branch at decision time.
- A Super Admin is not an operational approver and receives no fallback path.
- No implicit branch membership, role inheritance, or cross-branch approval is permitted.
- A request remains pending when no eligible independent Branch Manager is available.
- The requester cannot approve, execute, or alter a submitted request.
- The service layer enforces every rule; hiding a button is not authorization.
- Historical actor IDs and existing `repair_bill_changes` rows remain unchanged.

The role-to-requester mapping above is intentionally narrow. It does not grant Front Desk technical bill correction, bill issuance, or financial approval authority.

## 3. Request lifecycle

```text
FRONT_DESK / BRANCH_MANAGER
          |
          | submit request + reason + current bill version
          v
       PENDING
          |
          +---- independent same-branch BRANCH_MANAGER ----+
          |                                                |
          v                                                v
       REJECTED                                         revalidate
                                                           |
                                      +--------------------+------------------+
                                      |                    |                  |
                                      v                    v                  v
                                   STALE                APPROVED           no action
                                (terminal)       + execute atomically     (still pending)
```

The approval and financial execution are one database transaction. There is no separately approved-but-not-executed state that could later be replayed by an unrelated actor.

Terminal states are `APPROVED`, `REJECTED`, `STALE`, and (only if an explicit cancellation policy is later approved) `CANCELLED`. Terminal requests cannot be resubmitted or re-decided. A fresh request must be created against the latest bill version.

## 4. Proposed persistence

Add an additive migration, provisionally `financial_exception_approvals.sql`, and a matching fresh-schema definition for `repair_bill_exception_requests`.

Proposed fields:

| Field | Purpose |
| --- | --- |
| `request_id` | Primary key |
| `bill_id` | Target bill, foreign key |
| `branch_id` | Accountable-branch snapshot, foreign key |
| `action_type` | `VOID`, `CORRECTION`, or `REFUND` |
| `requested_amount` | Target corrected total or refund amount; null for void |
| `reason` | Required maker explanation |
| `bill_version_hash` | Exact bill/payment/change version reviewed by maker |
| `request_key` | Unique opaque idempotency key hash |
| `status` | `PENDING`, `APPROVED`, `REJECTED`, `STALE` |
| `requested_by_user_id` | Maker identity |
| `decided_by_user_id` | Independent checker identity; null while pending |
| `decision_reason` | Required rejection reason; optional approval note |
| `requested_at`, `decided_at`, `executed_at` | UTC lifecycle timestamps |
| `bill_change_id` | Resulting correction/refund ledger row; null for void |

Indexes and constraints should cover pending-request lookup by bill, requester/approver history, request-key uniqueness, valid amount semantics, and foreign keys to bill, branch, users, and the resulting bill-change row. MySQL has no general partial unique index for a single pending request, so the service must lock the bill row before checking for an existing pending request and inserting another. The unique request key handles retries; the bill lock serializes competing makers.

The request row stores the maker and checker identities. Existing `repair_bill_changes.actor_user_id` should identify the checker who executed the approved financial ledger adjustment, while the linked request preserves who proposed it. Existing audit rows must identify both lifecycle events.

## 5. Submission contract

A request service must:

1. Start a transaction and lock the active requester account.
2. Lock the bill and load its ticket, accountable branch, payment totals, change history, and active-delivery state.
3. Validate the requester's canonical role and explicit active assignment to that branch.
4. Recompute and compare the bill version supplied at review time.
5. Validate the action-specific rules:
   - **Void:** bill is issued; ticket is open; no payment exists; no bill changes exist; no active delivery exists.
   - **Correction:** bill is issued; payment has been collected; proposed total differs from current corrected total; active delivery is absent. Preserve the current balance/refund-due semantics and reject values that cannot be represented safely.
   - **Refund:** bill is issued; active delivery is absent; amount is positive and no greater than the currently calculated refund due.
6. Reject a second pending exception for the same bill.
7. Insert one pending request and append a `BILL_EXCEPTION_REQUESTED` audit event in the same transaction.
8. Commit. No bill status, total, payment, or refund ledger mutation occurs at submission.

The request key must be generated by the server from a cryptographically random form nonce and stored as a one-way hash. Reuse with different request data must be rejected; reuse with identical data must return the existing request rather than create a duplicate.

## 6. Approval and execution contract

A single approval service must:

1. Start a transaction and lock the active approver account.
2. Require canonical `BRANCH_MANAGER`; verify explicit assignment to the active branch recorded on the request.
3. Lock the bill, then lock the pending request. Confirm that the request belongs to that bill and that the bill's current accountable branch still matches the request snapshot.
4. Reject self-approval and revalidate all current bill, payment, change, ticket, delivery, and amount conditions. A request's old maker-side validation is not sufficient.
5. Recompute the bill version. If it differs, mark the request `STALE`, record the checker and reason, append an audit event, and commit without a financial mutation.
6. If rejected, require a meaningful decision reason, mark `REJECTED`, append the audit event, and commit without a financial mutation.
7. If approved:
   - For `VOID`, update only the eligible issued bill to `VOIDED`, set the existing void timestamp/reason, and retain bill lines and history.
   - For `CORRECTION` or `REFUND`, insert exactly one `repair_bill_changes` row with the checker as `actor_user_id`, linked to the request.
   - Mark the request `APPROVED`, record checker and timestamps, and link any resulting bill-change row.
   - Append request-decision and execution audit events.
8. Commit only after every mutation and audit insert succeeds. Any exception rolls back the request decision and financial mutation together.

No service may approve a request and leave execution for a later HTTP request. A retry after a committed approval must return the terminal request result and must not execute the mutation again.

## 7. Audit and immutability

Append audit events for request, approval, rejection, stale-version closure, and execution. Each event must include request ID, bill ID, branch ID, action type, amount where applicable, maker ID, checker ID where applicable, and a concise reason/reference. Avoid copying customer contact details or unnecessary ticket/device data into the audit payload.

The request is a lifecycle aggregate and its status/decision fields necessarily transition once. Its identity, action, amount, maker, reason, branch snapshot, request key, and submitted version must never be edited after creation. Terminal states cannot transition again. The existing audit log is append-only by application convention; no claim is made that current database permissions/triggers enforce tamper-proof storage.

## 8. Controller and UI changes

The current cash controller's single-person `void`, `correction`, and `refund` save branches must be replaced with request submission. The cash UI should clearly say **Request submitted — awaiting an independent Branch Manager**, not imply the bill was changed.

Add a branch-scoped pending-exceptions review surface for Branch Managers. It must show only the minimum information needed to decide: bill number, ticket reference, exception type, amount, maker, submitted time, reason, and current bill state. The decision POST must use CSRF protection, a short-lived one-use form nonce, a required rejection reason, and service-side authorization/version checks.

The requester must be able to see the request status for their own branch-scoped record, but not other branches. Super Admin receives governance/audit visibility only, not an approve action. Existing payment and pickup controls remain separate.

## 9. Exceptional discounts: deliberately not silently added

The current bill-issuance path explicitly creates bills without a discount workflow; there is no supported exceptional-discount request or application path to protect. Do not add a discount request type that appears approved but cannot be safely applied to the bill calculation.

A later increment may add a `DISCOUNT` request only alongside a fully specified bill-pricing contract: whether the requested amount is a discount value or target total, caps/rounding, interaction with taxes and existing discounts, quote snapshots, payment state, and how the resulting discount is represented in immutable bill history. It must use the same independent same-branch checker and atomic execution model. Until then, exceptional discounts remain unavailable rather than being implemented as an undocumented correction shortcut.

## 10. Regression and acceptance matrix

Disposable-MySQL tests must cover:

- Authorized Front Desk and Branch Manager request paths; unauthorized Technician, Courier, Viewer, and Super Admin denial.
- Independent same-branch active Branch Manager approval; self-approval, inactive approver, wrong role, revoked assignment, inactive branch, and cross-branch approval denial.
- No eligible checker leaves the request pending; no Super Admin fallback.
- Rejection requires a reason and produces no bill mutation.
- Void eligibility and preservation of original bill lines/history.
- Correction and refund limits, including partial payments, prior corrections/refunds, over-refund, zero amount, and active-delivery blocks.
- Stale bill version becomes terminal `STALE` without mutation.
- Two simultaneous submissions create at most one pending request.
- Two simultaneous approvals execute at most once.
- Duplicate request-key retries are idempotent; key reuse with different payload is refused.
- Failure injected after ledger mutation but before audit/terminal update rolls back the entire transaction.
- Direct service calls cannot bypass controller restrictions.
- Branch-scoped review list and request-status reads cannot disclose another branch's data.
- Historical legacy bill-change rows and actor IDs remain intact.

PHP syntax, static migration contract, and policy tests should run in CI. Database-backed regression must run only against a disposable database whose name begins `repairtrack_test_`. No production/live database, manual UAT, merge, or deployment is part of this milestone.

## 11. Implementation sequence

1. Add migration and fresh-schema definition; extend migration status detection and static migration contract.
2. Implement request submission and approval services with transaction/locking semantics.
3. Add service-level database regression tests and failure-injection coverage.
4. Update the cash controller and branch-scoped manager review/status UI.
5. Remove or make unreachable the legacy direct mutation paths; ensure all direct callers/tests use request/approval APIs.
6. Run PHP lint, static policy/migration checks, and disposable-DB regression where an available isolated MySQL service exists.
7. Inspect all changed call sites and diffs; document what was and was not executed.

No live database migration, production operation, merge, or deployment is authorized.


## Schema implementation checkpoint — 2026-12-03

The first implementation slice is now present:

- `database/migrations/financial_exception_approvals.sql` creates the additive request table.
- `database/schema.sql` includes the same table for fresh installations.
- `tools/migration_support.php` detects and reports the migration after the existing bill-change migration.
- `tests/financial-exception-migration-contract.php` checks the schema/migration contract and migration discovery.
- `.github/workflows/approved-role-policy.yml` runs the new static contract check.

GitHub Actions run [47088817060](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47088817060) passed the PHP syntax and static policy/migration contract job on commit `e3f09e71f35bb3a28013c39ba799b0935917497f`.

This is not proof that MySQL accepted the DDL or that request/approval services work. No database migration or database-backed test was run. Runtime financial behavior is unchanged; the old direct mutation methods remain in place until the service and regression layers are implemented together.

## Transactional service API checkpoint — 2026-12-03

Added \`cashRequestBillException()\` and \`cashDecideBillException()\` to the payment repository.

The request service validates the canonical requester role, locks the actor and bill, checks the bill version and current payment/change/delivery state, prevents a second pending request, hashes a one-use nonce for idempotency, persists the maker request, and appends its audit event. Identical nonce retries return the existing request ID even after a successful decision; reusing the nonce with different request data is refused.

The decision service requires an active \`BRANCH_MANAGER\`, uses the bill's assigned active branch scope, prevents maker self-approval, locks the bill and pending request, and revalidates the current bill state. Rejection is terminal and audited. A stale bill becomes terminal \`STALE\` without financial mutation. Approval executes the void or inserts the correction/refund ledger row, updates the request terminal state, and records audit events in the same transaction. The checker is recorded as the actor on the resulting bill-change row.

Added static service-contract assertions to \`tests/financial-exception-migration-contract.php\` and included payment repository changes in the approved-role CI workflow.

**Important limits:** static contract assertions are not database-backed regression tests. No MySQL transaction, concurrent request/approval, rollback injection, branch isolation, or end-to-end UI test has been run. The existing cash controller still calls the legacy direct void/refund/correction functions; those paths remain a security gap until the controller is switched and the direct mutators are disabled. The new service functions are not yet wired into the UI. Do not treat this checkpoint as complete or release-ready.

**Next:** add disposable-MySQL tests for the new service APIs (including self-approval, cross-branch denial, stale requests, duplicate nonce and atomic rollback), then replace the cash controller flow and disable the direct mutation entry points in the same tested increment.

## Disposable-MySQL regression checkpoint — 2026-12-03

Added the \`--financial-exceptions\` mode to \`tests/payment-pickup.php\`. It creates isolated canonical-role fixtures and exercises:

- Branch Manager maker cannot approve their own request.
- A Branch Manager assigned to another branch cannot approve the request.
- Super Admin cannot act as an operational checker or submit a financial exception.
- A different active same-branch Branch Manager approves and executes an unpaid-bill void.
- Repeating the same request nonce after successful execution returns the original request ID.
- Front Desk can submit an unpaid-bill void request.
- A second pending request for the same bill is refused.
- A payment made after submission causes the old request to become terminal \`STALE\`; the bill remains issued and is not voided.

Added this test mode to the disposable-MySQL GitHub Actions workflow on the implementation branch. The first run exposed a pre-existing migration defect: \`staff_workspace.sql\` reset the users role ENUM to legacy-only values after \`role_model_compatibility.sql\` had added canonical values. Removed that conflicting role rewrite; canonical role labels are now managed by the dedicated role migration.

GitHub Actions run [47090948063](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47090948063) **passed in full** against disposable MySQL 8.0.46, including the migration regressions and automated Chrome billing/pickup, COD and staff-workspace checks. After expanding the financial tests, run [47091357323](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47091357323) also passed its complete PHP payment/pickup regression step, including the new correction, refund, rejection and rollback-injection cases; its overall browser workflow was still in progress at this checkpoint.

Added a two-process MySQL race test using independent PHP workers. Concurrent makers on the same bill produce exactly one pending request; concurrent same-branch Branch Manager checkers produce exactly one successful execution and one terminal-state refusal. The payment/pickup regression step in run [47091688659](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47091688659) passed, including both concurrency races, against disposable MySQL. Its overall browser workflow was still running at this checkpoint.

**Remaining gaps:** the cash controller still uses the legacy direct mutators; the service is not yet end-to-end active. Controller/UI migration and direct-mutator removal remain blocked until the complete service boundary and all call sites are reviewed.

## Cash desk and approval workflow integration — 2026-12-03

The persisted workflow is now connected to the user-facing cash desk:

- \`admin/cash.php\` submits VOID, CORRECTION and REFUND requests; it no longer calls direct bill mutators.
- \`admin/cash-exceptions.php\` provides a Branch Manager pending queue and approve/reject flow. The queue excludes the requester, enforces active explicit branch assignment, and the POST uses CSRF plus a short-lived one-use form key.
- Bill detail history shows the request, maker, checker, status and decision reason.
- \`cashVoidUnpaidBill()\` and \`cashRecordBillChange()\` remain as fail-closed compatibility stubs. Direct mutation is disabled.
- Canonical BRANCH_MANAGER and FRONT_DESK roles are supported alongside the approved legacy aliases MANAGER, INTAKE_AGENT and CASHIER. ADMIN/SUPER_ADMIN are excluded from operational cash. Only Front Desk can collect counter payments and complete paid pickups; Branch Managers issue bills and review exceptions.
- Workspace navigation and cash search gates were updated for the split roles.
- Bill locking now uses a consistent ticket → branch → assignment → bill order. Financial exception transactions retry transient MySQL deadlocks/lock timeouts up to three attempts; race tests verify one maker request and one checker execution.

**Verification:** GitHub Actions run [47098725308](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47098725308) passed the disposable-MySQL PHP suite and Chrome billing, void/reissue, cashier payment/pickup, COD and staff-workspace checks. The service suite includes correction/refund/rejection, stale-state, audit rollback injection and concurrent maker/checker races. No manual UAT was performed.

**Post-cleanup verification:** [PHP shop workflow run 47098976908](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47098976908) passed the disposable-MySQL service suite, maker/checker race tests, Chrome billing/void/reissue/cashier pickup journey, COD screens and staff-workspace screenshots. [Approved-role policy run 47099039764](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47099039764) passed the static role/workflow contracts.

**Remaining:** continue with adjacent authorization services (inventory, transfers, audit/evidence and staff governance). This does not certify every RepairTrack route or the entire role model. No production database, merge or deployment operation occurred.

