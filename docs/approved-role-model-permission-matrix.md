# Approved role capability matrix

**Status:** Stage 1 design artifact; pending full route/service mapping and automated enforcement.  
**Authority:** Project owner approval recorded on Issue #65.  
**Branch:** `role-model-approved-2026-12-03`

This matrix expresses the approved role model as capabilities constrained by explicit branch assignments. It is not yet an authorization implementation. Existing legacy code must not be assumed to enforce it.

## Role boundaries

| Capability | SUPER_ADMIN | BRANCH_MANAGER | FRONT_DESK | TECHNICIAN | COURIER | VIEWER |
|---|---:|---:|---:|---:|---:|---:|
| Global platform settings and governance | Yes | No | No | No | No | No |
| Create/deactivate branches | Yes | No | No | No | No | No |
| Create/manage Super Admin accounts | Controlled bootstrap/governance | No | No | No | No | No |
| Create/manage Branch Manager accounts and branch scopes | Yes | No | No | No | No | No |
| Manage non-elevated staff in assigned branch(es) | Oversight only; not routine | Yes | No | No | No | No |
| View cross-branch operational summaries/audit | Yes | No | No | No | No | No |
| View assigned-branch operations | Only through separately approved break-glass, not by default | Yes | Operational views needed | Assigned work | Assigned deliveries | Read-only assigned views |
| Register customer/device and create intake drafts | No | Yes | Yes | No | No | No |
| Capture intake condition/evidence and issue ticket | No | Yes | Yes | No | No | No |
| Communicate estimate and customer response | No | Yes | Yes | As required for technical quote preparation | No | Read-only where permitted |
| Prepare technical diagnosis/repair estimate | No | Oversight/review | No | Yes | No | No |
| Assign technicians and oversee queue | No | Yes | No | No | No | No |
| Perform diagnosis, repair, parts use and technical testing | No | No | No | Yes, assigned work | No | No |
| QA review of technician work | No | Yes, with self-review prohibition | No | No | No | No |
| Issue final bill from fully approved estimates | No | Yes, assigned branch and current workflow checks | No | No | No | No |
| Record validated counter-cash payment | No | No by default | Yes | No | COD collection only under delivery flow | No |
| Paid customer pickup/handover | No | Oversight; no default cashier role | Yes, only after server-verified settlement and handover checks | No | No | No |
| Request financial exception | No | Yes, if distinct approver is available | Yes | No | No | No |
| Approve refund, void, reversal/correction, exceptional discount or write-off | No | Yes, assigned branch and different active approver | No | No | No | No |
| Stock operations and branch inventory oversight | No | Yes, assigned branch | No | Only approved part-use/requests | No | Read-only where permitted |
| Approve quarantine/count/stocktake exceptions | No | Yes, assigned branch, distinct actor | No | No | No | No |
| Initiate/receive branch stock transfer | No | Yes, at respective assigned origin/destination | No | No | No | No |
| Manage delivery assignment/reassignment and branch review | No | Yes, assigned branch | No | No | No | No |
| Dispatch and execute assigned delivery/COD attempt | No | No | No | No | Yes, own assigned run only | No |
| Delete or alter audit history | Never | Never | Never | Never | Never | Never |

### Clarifications

- Branch Manager may have multiple branches only through explicit assignment rows. Every requested branch must be checked independently. Assignment to one branch does not authorize access to another.
- A newly created branch has no Branch Manager until Super Admin explicitly assigns one. No implicit default, inherited or global assignment is allowed.
- Front Desk is the consolidation of the old Intake Agent and Cashier *permissions*, not a merge of accounts. Existing users remain separate identities and retain their own audit histories.
- Front Desk can intake and collect payments, but does not inherit technician, inventory, staff-management or exception-approval powers.
- Super Admin is a governance role, not an omnipotent operational role. Global governance does not imply permission to intake, cashier, repair, approve its own exceptions, or bypass branch-scoped controls.
- A Branch Manager cannot approve an exception they requested or an action they performed. Where multiple Branch Managers exist, a different active manager explicitly assigned to the affected branch must approve. If none exists, the action remains pending; do not fall back to Super Admin or self-approval.
- Courier authority is limited to the assigned courier identity and assigned run. A courier cannot browse all branch tickets, reassign runs, or use the counter cash desk.
- Viewer is read-only and branch-scoped. No mutations, exports beyond specifically approved views, or access to another branch.
- All permissions are checked server-side at the controller and service/transaction boundary. Hiding navigation items is not authorization.

## Capability design requirements

1. Use named capabilities (for example `platform.branches.manage`, `branch.staff.manage`, `intake.issue`, `cash.payment.record`, `finance.exception.approve`, `repair.progress.update`, `inventory.count.adjust`, `delivery.run.execute`) rather than scattered literal role arrays.
2. Capability evaluation must include fresh active-account state and resource branch ID. A role-only check is insufficient for branch operations.
3. Super Admin global capabilities must be separate from operational capabilities. No implicit `all` capability.
4. A branch manager must prove explicit assignment to the resource branch on every list, read, export, create, update and delete/mutation path. Multi-branch staff management must prove the acting manager controls every branch assigned to the target account.
5. Financial exception approval must be a separate workflow with immutable request/approval actors, branch ID, action type, reason, before/after values, status, timestamps and idempotent transactional execution. Maker and approver must differ.
6. Existing stock quarantine, count-review, stocktake and transfer maker-checker controls must be retained and mapped to Branch Manager; do not replace distinct-actor checks with role-only authorization.
7. Direct service invocation, direct URL/API requests, stale sessions, inactive users, branch reassignment races and concurrent approvals must be tested.

## Implementation sequencing

- Complete Stage 0 inventory and route/service-to-capability mapping.
- Add canonical role identifiers and a pure capability policy with unit tests.
- Add compatibility schema and a restartable migration that maps roles without merging identities.
- Migrate server-side checks by domain; do not enable a role until all related controllers and services enforce the same capability.
- Implement financial exception maker-checker controls before granting the new Front Desk role any legacy refund/void powers.
- Update UI, navigation, seeds, simulations, docs and browser tests only after backend enforcement.
- Keep the default branch, deployed host and live database untouched until separately authorized release work.


## Operation-level authorization baseline (regression contract)

The following rules refine the role summary above. They are the intended authorization contract for controller **and direct service** calls. A UI guard is never sufficient. Every branch-scoped operation must use a freshly loaded active actor, active resource branch, and explicit assignment to the resource branch; target records must be revalidated inside the transaction.

| Workflow / operation | Permitted actor and scope | Required independent controls | Explicit denials |
|---|---|---|---|
| Intake draft, customer/device registration, condition/evidence capture, ticket issuance | FRONT_DESK or BRANCH_MANAGER at the intake/accountable branch | Ticket/device branch consistency; validated evidence bytes and private storage; fresh assignment on read/write/download | SUPER_ADMIN, TECHNICIAN, COURIER, VIEWER; unassigned branch |
| Customer estimate communication and response capture | FRONT_DESK or BRANCH_MANAGER at ticket branch | Customer/ticket ownership and permitted customer-facing fields; no diagnostic/repair mutation | FRONT_DESK cannot prepare technical diagnosis, parts, or repair estimate |
| Technical diagnosis, quote preparation, repair progress, parts request/use, testing | TECHNICIAN for assigned repair/device and branch; BRANCH_MANAGER only for queue assignment and explicitly defined QA/review | Assigned technician identity, current repair state, stock reservation/issue controls, immutable actor attribution, self-QA prohibition | FRONT_DESK, COURIER, VIEWER, SUPER_ADMIN; unassigned technician or branch |
| Technician assignment, queue and QA oversight | BRANCH_MANAGER at the device's accountable branch | Active technician; same-branch assignment; stale-state/concurrency checks; reviewer cannot QA own work | SUPER_ADMIN has no default operational access; technician cannot assign or QA own work |
| Final bill issuance | BRANCH_MANAGER at assigned branch | Approved estimate snapshots, bill idempotency, ticket/device state and transaction locks | SUPER_ADMIN, FRONT_DESK, TECHNICIAN, COURIER, VIEWER |
| Ordinary counter payment and paid pickup | FRONT_DESK at the bill/ticket branch | Exact balance, payment idempotency, immutable receipt, current bill version, all-device pickup blockers and custody checks | BRANCH_MANAGER by default, SUPER_ADMIN, TECHNICIAN, COURIER, VIEWER |
| Refund, unpaid-bill void, paid-bill correction/reversal, exceptional discount, write-off | Requester may be FRONT_DESK or BRANCH_MANAGER only where the workflow exposes a request action; approver must be a different active BRANCH_MANAGER explicitly assigned to the same branch | Persisted request, reason, before/after values, action type, status, maker/approver IDs, immutable audit, row locks, idempotent execution; pending if no independent approver exists | Self-approval; same actor under another session; another branch's manager; SUPER_ADMIN fallback; direct legacy mutation without approved request |
| Inventory stock movement, count, quarantine, reservations and disposition | BRANCH_MANAGER at the affected branch; TECHNICIAN only for approved part request/install actions on assigned repair | Current stock/shelf state, movement ledger, source/destination branch checks, maker-checker where disposition/count approval is required | FRONT_DESK, COURIER, VIEWER, SUPER_ADMIN; technician cannot adjust/manage stock |
| Stocktake and inventory exception approval | Different active BRANCH_MANAGER assigned to the same affected branch | Opener/counter/proposer/reporter exclusions as applicable; fresh count and zero-variance/recount requirements; transactional ledger reconciliation | Opener or any counter approving own count; cross-branch reviewer; SUPER_ADMIN |
| Inter-branch stock transfer, loss, recovery and valuation | BRANCH_MANAGER at the relevant origin or destination endpoint, according to the operation | Explicit assignment to each endpoint separately; origin/destination actor separation; evidence and cost snapshots; reconciliation; no inferred cross-branch access | A manager assigned to only one endpoint cannot act for the other; SUPER_ADMIN cannot substitute as operational approver |
| Delivery run assignment/reassignment and remittance discrepancy review | BRANCH_MANAGER at the run/remittance branch | Assigned courier identity, run/ticket branch consistency, cash reconciliation, distinct receipt/review actors | FRONT_DESK cannot assign/reassign or approve discrepancy; SUPER_ADMIN has no operational fallback |
| Delivery execution, attempt and COD collection | COURIER for their own assigned active run | Run ownership, delivery state transitions, customer proof/attempt rules, COD amount and immutable collection attribution | Other couriers, FRONT_DESK counter-cash workflow, TECHNICIAN, VIEWER, SUPER_ADMIN |
| Branch remittance receipt | FRONT_DESK at receiving branch, distinct from courier who collected COD | Run ownership and amount reconciliation; receipt actor and courier collector must differ; immutable remittance event | Courier cannot receive their own remittance; FRONT_DESK cannot review/approve discrepancy |
| Branch staff roster management | BRANCH_MANAGER only for non-elevated staff whose every assigned branch is within manager's explicit scope | Target account lock; prohibit role elevation; preserve separate identities; assignment set cannot extend outside actor's scope | Manage/create/deactivate SUPER_ADMIN or peer BRANCH_MANAGER; edit shared/out-of-scope target; self-elevation |
| Super Admin and Branch Manager account governance; branch lifecycle | SUPER_ADMIN only | Controlled bootstrap/recovery; explicit branch-scope assignment/revocation; audit every governance action; new branches have no implicit manager | BRANCH_MANAGER cannot create/manage elevated accounts or global branches; Super Admin cannot use this capability to perform branch operations |
| Operational audit, reports, activity and exports | BRANCH_MANAGER only for assigned-branch projection; TECHNICIAN/FRONT_DESK/COURIER/VIEWER only for narrowly approved own-work or operational views | Reapply scope to every query, UNION arm, export and download; minimize personal/customer fields; do not expose other branch metadata | No global audit/report to Branch Manager; no broad staff/email or cross-endpoint transfer disclosure |
| Global governance audit and cross-branch summaries | SUPER_ADMIN | Governance-focused projection; preserve immutable audit; exclude operational mutation capabilities | No default branch ticket, customer, cash, stock, repair or courier access |
| Evidence and report downloads | Same role/capability and branch scope as the underlying record/view at download time | Revalidate active account, assignment, branch, record relationship and private file path on every request | Download URL possession alone never authorizes access; revoked assignment/inactive branch denies |

### Enforcement status and test boundary

- This table is a target regression contract, **not evidence that the current services enforce it**. The existing authorization policy is a pure role/capability map and is not wired into authentication, controllers or repositories.
- The current policy-unit test freezes the role-to-capability list and verifies selected branch/role denials. It does not execute payment, inventory, delivery, staff, evidence, audit or report services.
- Database-backed service tests remain separate and require a disposable database whose name begins with repairtrack_test_. No live database is permitted.
- In particular, existing direct legacy refund/void/correction service methods are not approved merely because the policy lists finance.exception.request and finance.exception.approve. The request/approval workflow must exist and be tested before those mutations can be granted under the canonical model.
- Any discrepancy between this operation baseline and the current service implementation is a tracked implementation gap, not a reason to weaken this contract.
