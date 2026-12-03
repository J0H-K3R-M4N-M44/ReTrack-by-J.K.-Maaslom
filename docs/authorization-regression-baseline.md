# Authorization regression baseline

**Branch:** `role-model-approved-2026-12-03`  
**Status:** Policy-unit baseline established; service adoption and database-backed regression remain open  
**Authority:** Approved role model in Issue #65 and `docs/approved-role-model-permission-matrix.md`

## What this milestone establishes

- The canonical six-role policy now has an exact capability-set assertion in the policy regression test; execution of that updated test is still pending verification.
- Legacy role aliases are tested for equivalent policy behavior without merging user identities.
- Operational capability checks are tested against explicit branch assignment, inactive accounts, and cross-branch denial.
- The policy remains deliberately unwired to controllers and domain services.

Run locally with:

```sh
php -l app/authorization/policy.php
php -l tests/authorization-policy.php
php tests/authorization-policy.php
```

The existing `.github/workflows/approved-role-policy.yml` runs these checks on pushes to this implementation branch and also checks the additive migration contract.

## Operation-to-capability map and service adoption status

| Operation | Intended role/capability | Existing implementation seam | Regression status |
|---|---|---|---|
| Global branch lifecycle and platform settings | SUPER_ADMIN / `platform.branches.manage`, `platform.settings.manage` | `app/staff/branches.php`, `admin/branches.php`, `app/auth.php` | Policy-only; route/service migration open |
| Branch Manager identity and branch assignment governance | SUPER_ADMIN / `platform.branch_managers.manage` | `app/staff/repository.php` plus new governance service required | Policy-only; separate governance workflow open |
| Non-elevated branch staff administration | BRANCH_MANAGER / `branch.staff.manage` | `app/staff/repository.php`, `admin/staff.php` | Legacy Admin actor assumptions remain; service tests are legacy fixtures |
| Intake registration, condition, evidence and ticket issue | FRONT_DESK or BRANCH_MANAGER / `intake.register`, `intake.issue` | `app/intake/repository.php`, `app/intake/issuance.php`, `app/intake/evidence.php` | Policy-only; direct-service role and download tests open |
| Customer estimate communication | FRONT_DESK or BRANCH_MANAGER / `quote.customer_communicate` | `app/quotes/repository.php` | Policy-only; service tests open |
| Technical diagnosis and quote preparation | TECHNICIAN / `repair.diagnose`, `quote.technical.prepare` | `app/console/repository.php`, `app/quotes/repository.php` | Policy-only; assigned-work tests open |
| Technician allocation and QA | BRANCH_MANAGER / `repair.assign`, `repair.qa.review` | `app/console/repository.php` | Policy-only; service tests open |
| Final bill issue | BRANCH_MANAGER / `billing.issue` | `app/payments/repository.php` | Legacy service behavior; new-role integration open |
| Counter payment and paid pickup | FRONT_DESK / `billing.payment.record`, `billing.pickup.complete` | `app/payments/repository.php` | Existing payment/pickup tests use legacy identities; role migration open |
| Refund, void, reversal/correction, discount and write-off approval | Different active BRANCH_MANAGER / `finance.exception.approve` | `app/payments/repository.php` requires a request/approval workflow | Known blocker: current exception paths do not yet enforce approved maker-checker |
| Stock operations and inventory approvals | BRANCH_MANAGER / `inventory.manage`, `inventory.exception.approve` | `app/inventory/stock_ops.php`, `stocktaking.php`, `acquisition_costs.php`, `losses.php`, `recoveries.php`, `valuation.php` | Existing legacy checks and maker-checker; canonical role fixtures open |
| Branch stock transfers | BRANCH_MANAGER at the relevant endpoint / `inventory.transfer.manage` | `app/inventory/transfers.php` | Existing legacy checks; endpoint-specific canonical tests open |
| Delivery assignment and remittance review | BRANCH_MANAGER / `delivery.manage`, `delivery.remittance.review` | `app/delivery/repository.php` | Existing role-specific paths; canonical role tests open |
| Delivery execution and COD collection | Assigned COURIER / `delivery.run.execute`, `delivery.cod.collect` | `app/delivery/repository.php` | Existing courier paths; canonical role tests open |
| Remittance receipt | FRONT_DESK / `delivery.remittance.receive` | `app/delivery/repository.php` | Existing cashier path; canonical role tests open |
| Assigned-branch operational audit and global audit | BRANCH_MANAGER / `branch.audit.view`; SUPER_ADMIN / `platform.audit.view` | `app/console/audit_history.php`, `admin/audit-history.php` | Query projection and branch metadata leakage review still open |
| Reports and exports | BRANCH_MANAGER / `branch.reports.view`; SUPER_ADMIN / `platform.reports.view` | `app/console/reports.php`, `admin/reports.php` | Per-report/export field and branch-scope regression open |
| Read-only assigned views | VIEWER / `branch.readonly.view` | Multiple controllers and repositories | Policy-only; no broad route-level grant |
| Customer tracking portal | Token/PIN customer session, not staff role inheritance | `track.php`, `app/public/tracking.php` | Existing privacy controls must be preserved; separate public-route tests remain required |

## Required next regression layers

1. Add canonical-role fixtures to the disposable-MySQL suites for payment/pickup, stocktaking, staff management, transfers, delivery and repair.
2. Assert direct service invocation denials, not only page/controller visibility.
3. Assert branch assignment at the actual resource endpoint, including cross-branch transfers and revoked assignments.
4. Preserve maker-checker actor separation, immutable audit attribution, concurrency/version checks and stale-state rejection.
5. Add route/API/download/export checks for authentication, CSRF, branch scope, active account state and private evidence authorization.
6. Only after each domain's service tests pass, migrate that domain's service and controller checks to the central policy.

## Explicit non-claims

This baseline does **not** show that the new roles are active in the application, that any service has adopted the policy, that MySQL migration has run, or that the system is production-ready. The policy CI is a pure PHP/static contract check. Database-backed tests require an isolated database named with the `repairtrack_test_` prefix and have not been represented as run here.

No default-branch merge, deployment, live database operation, account mutation or production release action is included.
