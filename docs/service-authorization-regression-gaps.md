# Service authorization regression gaps

Date: 2026-12-03
Branch: `role-model-approved-2026-12-03`
Status: inspection baseline; no runtime behavior changed

## Purpose

Record the actual legacy role gates found in high-risk financial and inventory services before capability migration. The approved operation-level contract in `docs/approved-role-model-permission-matrix.md` is authoritative. This file records implementation mismatches; it does not relax that contract.

## Financial service findings

Inspected `app/payments/repository.php` and `tests/payment-pickup.php`.

| Service entry point | Current observed gate | Approved target | Gap / risk |
|---|---|---|---|
| `cashCanOpen()` | ADMIN, MANAGER, CASHIER | FRONT_DESK for counter cash and pickup; BRANCH_MANAGER only for explicitly authorized bill issue/review | SUPER_ADMIN inherits routine cash desk access through ADMIN alias; canonical roles are not recognized |
| `cashPageTicket()` and locked bill issue path | ADMIN or MANAGER | BRANCH_MANAGER, assigned to ticket branch | Legacy-only; SUPER_ADMIN currently inherits bill-issue permission |
| `cashRecordPayment()` | `cashCanOpen()` | FRONT_DESK assigned to bill branch | Canonical FRONT_DESK is not recognized; legacy MANAGER and ADMIN can record payments |
| `cashCompleteHandover()` | `cashCanOpen()` | FRONT_DESK assigned to bill branch, subject to paid balance/custody blockers | Same privilege mismatch as payment |
| `cashVoidUnpaidBill()` | ADMIN or MANAGER directly voids | Must become a persisted exception request with a distinct same-branch BRANCH_MANAGER approval, unless policy explicitly authorizes a narrowly safe cancellation path | Existing direct mutation bypasses maker-checker request/approval model; do not map this to canonical roles yet |
| `cashRecordBillChange()` | Correction: ADMIN/MANAGER; refund: ADMIN/CASHIER | Persisted exception request and independent same-branch BRANCH_MANAGER approval | Direct refund/correction mutation has no independent approval step; role mapping alone would preserve a control weakness |

Existing payment tests create legacy MANAGER/CASHIER actors. Their passing result cannot prove canonical BRANCH_MANAGER/FRONT_DESK behavior. Browser fixture also creates legacy ADMIN and INTAKE_AGENT identities. Extend test fixtures with canonical identities while preserving separate legacy accounts and historical actor IDs.

## Inventory service findings

Inspected `app/inventory/stock_ops.php`, `app/inventory/stocktaking.php`, `app/inventory/valuation.php`, `tests/stocktaking.php`, `tests/part-acquisition-costs.php`, and `tests/stock-valuation.php`.

| Service entry point / helper | Current observed gate | Approved target | Gap / risk |
|---|---|---|---|
| `stockAuthorizeManager()` | Active ADMIN or MANAGER plus active explicit branch assignment | BRANCH_MANAGER only for stock management operations | SUPER_ADMIN inherits operational inventory powers; canonical BRANCH_MANAGER is not recognized |
| `stocktakeAccess()` | Active ADMIN or MANAGER plus explicit branch assignment | BRANCH_MANAGER only for opening, counting, submitting and desk/history | Same role mismatch |
| `stocktakeDecide()` | Calls manager helper, then requires literal ADMIN for signoff/return | Different active BRANCH_MANAGER assigned to same branch, with opener/counter exclusions | Current reviewer is SUPER_ADMIN under the legacy ADMIN identity, contrary to approved separation |
| `partsValuationPropose()` | Calls `stockAuthorizeManager()` at receiving branch | BRANCH_MANAGER assigned to receiving branch | SUPER_ADMIN inherits proposal ability; canonical role absent |
| `partsValuationDecide()` | Calls helper at source branch, then requires literal ADMIN | Different active BRANCH_MANAGER assigned to source branch, excluding dispatcher/reporter/reviewer/proposer | Current approval requires SUPER_ADMIN-equivalent ADMIN; approved role model deliberately forbids that fallback |
| Acquisition-cost proposal/decision | Tests and service patterns use MANAGER/ADMIN | BRANCH_MANAGER proposal and different same-branch BRANCH_MANAGER approval | Legacy role fixtures do not validate canonical roles; inspect exact service before changing each gate |
| Other stock exception / transfer / loss / recovery services | Shared helper and per-operation ADMIN/MANAGER checks | Branch Manager only at the relevant endpoint, with distinct actors and endpoint-specific assignment | Do not blanket-replace shared helper without classifying every caller and test |

## Required regression coverage before service changes

### Financial
- Canonical BRANCH_MANAGER can issue a bill only at an explicitly assigned active branch.
- FRONT_DESK can record payment and complete paid pickup only at the bill branch.
- SUPER_ADMIN cannot issue bills, record counter payments, or complete counter pickup.
- TECHNICIAN, COURIER and VIEWER cannot perform counter payment or pickup.
- BRANCH_MANAGER cannot perform ordinary counter cashiering unless a separately approved business rule is adopted.
- A refund, void, correction, discount or write-off cannot mutate balances through a direct legacy call without an approved exception record.
- Requester cannot approve their own request; approval requires a different active same-branch BRANCH_MANAGER.
- Revoked assignment, inactive branch/account, stale bill version, duplicate request key and concurrent approval are denied safely.
- Every request, approval, rejection and execution preserves actor IDs, reason, before/after values and immutable audit attribution.

### Inventory
- Only BRANCH_MANAGER can manage stock, open/count/submit stocktake, propose acquisition cost or propose/approve transfer valuation, within explicit branch endpoint scope.
- SUPER_ADMIN cannot use any branch inventory service by virtue of governance role.
- FRONT_DESK, TECHNICIAN (except narrowly assigned repair part operations), COURIER and VIEWER are denied direct stock-management calls.
- Stocktake signoff requires a different same-branch BRANCH_MANAGER who neither opened nor ever counted the batch.
- Transfer/loss/recovery/valuation proposal and approval validate origin and destination assignment independently.
- Stale movement snapshots, duplicate requests, recovery/valuation reconciliation and concurrent decisions preserve ledger integrity.
- All denied direct service calls leave stock, valuation, cash and audit state unchanged except a permitted security-denial event policy.

## Safe execution boundary

- The matrices and gap statements above are target contracts and code-inspection findings; they are not proof that every service or route currently enforces the full contract.
- Subsequent implementation checkpoints and their exact test evidence are recorded in `docs/role-model-authorization-inventory.md`. Financial exception and stocktaking suites have passed disposable-MySQL and browser regression. Branch shelf operations have passed their disposable-MySQL service regression; the full browser suite still has a separate transfer/evidence failure.
- Existing DB-backed scripts require a disposable database whose name starts with `repairtrack_test_`.
- Do not run against a shared, staging, hosted or production database. No live database operation, merge or deployment is authorized.
- Do not wire the pure policy globally or make a blanket ADMIN-to-SUPER_ADMIN replacement.
- The financial exception request/approval workflow is now implemented for bill void, correction and refund. Exceptional discounts and write-offs remain outside the implemented cash exception slice.
- Keep legacy role aliases and historical actor IDs intact; migrate one service family at a time after positive, negative, branch-isolation, maker-checker and concurrency tests pass.
