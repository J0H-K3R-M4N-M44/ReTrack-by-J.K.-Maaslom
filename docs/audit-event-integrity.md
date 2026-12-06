# Audit event integrity and retention

## Purpose

RepairTrack records sensitive staff, repair, payment, inventory, transfer, and custody actions in `audit_events`. The application writes these records in the same database transaction as the mutation they describe. A failed business mutation therefore must not leave a committed success event, and a failed audit insert must roll back the business mutation.

## Append-only enforcement

Fresh schema installs create two database triggers:

- `trg_audit_events_no_update` rejects updates to existing audit rows.
- `trg_audit_events_no_delete` rejects deletion of existing audit rows.

Existing installations receive the same guards through `database/migrations/audit_events_append_only.sql`. The migration runner detects either missing trigger and safely recreates both. The disposable migration regression attempts both an UPDATE and DELETE and verifies that the original row remains unchanged.

Ordinary application credentials should not have permission to drop or alter triggers, alter the audit table, or modify schema objects. Use a separate, controlled migration/DB-administration credential for schema changes. A database owner, superuser, or attacker with schema-level privileges can still disable/drop triggers or alter the database; these controls do not make the log cryptographically tamper-proof.

## Viewing and access

- Platform-wide audit history is gated by the platform audit capability and is intended for Super Admin governance.
- Branch audit history is gated by branch audit capability and limited to records whose owning branch is currently assigned to the actor.
- The mail outbox uses the platform audit capability.
- Private intake and inventory evidence downloads are separately authorized against the relevant ticket or transfer branches.
- No dedicated audit export route was found in the current PHP endpoint inventory.

## Retention and backups

The repository currently defines no audit-event purge job or configurable retention period. The application therefore retains audit rows in the active database indefinitely unless an authorized database operator changes the database outside the application. This is current behavior, not a formally approved legal or business retention schedule.

Before any real deployment, the project owner must set a retention period and backup schedule appropriate to applicable privacy and records requirements. Backups should be access-restricted, protected in transit and at rest, and periodically restore-tested. Do not delete audit rows to reduce database size; use an approved archival process if long-term storage needs to change.

## Limitations and remaining controls

- Triggers protect against ordinary row-level UPDATE/DELETE through the application database account, not privileged schema operators.
- No external append-only log sink, signed hash chain, or cryptographic verification is currently implemented.
- Database grants and backup retention cannot be verified from repository source alone; they must be checked in the actual environment before deployment.
- This documentation does not authorize production migration or deployment.

## Transactional financial and inventory regression evidence

The disposable PHP shop workflow exercises the following application-level invariants:

- Counter receipt insertion and its `COUNTER_CASH_RECEIVED` audit event share one transaction. A regression injects an audit-insert failure and verifies that the payment row, audit count, and bill update timestamp all remain unchanged.
- Exact payment retries with the same bill, amount, actor, and request key resolve without a second receipt or audit event. Reuse of the key with different payment data is rejected.
- Concurrent exact retries from the same cashier identity produce one receipt and one payment audit event.
- Bill exception requests use independent maker/checker approval, branch scope, version revalidation, immutable correction/refund rows, and transactional audit writes. The refund approval regression injects an audit failure and verifies the request remains pending and no refund row is committed.
- Repair-part installation and return tests reconcile each movement to its usage row, source device, branch, part and exact quantity; duplicate operations are refused and actor-attributed audit events are checked.
- COD tests reconcile the successful delivery attempt, COD payment and courier remittance; they also inject a remittance mismatch and verify it is detected.

At verified code head `e30a04c7151fc6f695b191fa1a12cc8179b8d583`, the PHP shop workflow passed on push run [47358916348](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47358916348) and pull-request run [47358927266](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47358927266). These are disposable automated tests, not production database verification.

## Explicit ledger and operating boundaries

- Repair-part returns are all-or-nothing against the exact installed quantity. Partial returns are not a supported business operation; tests prove malformed under-quantity and over-quantity reversals are detectable, not that a valid partial-return workflow exists.
- Counter cash receipts and COD courier remittances are separate reconciliations. There is no signed end-of-day cash drawer close/count/sign-off workflow, and the daily operational report must not be described as one.
- Audit rows currently have indefinite active-database retention; no approved legal retention period or automated purge is configured.
- The ordinary application credential's actual target-environment grants, trigger DEFINER identities, backup rotation and restore permissions remain unverified by repository CI.

## Sensitive-action audit coverage review — 4 December 2026

The code review distinguishes event attribution from complete state-diff coverage. The audit table supports nullable `before_data`, `after_data`, and `reason`; those fields are not populated uniformly across every event type. A timestamp, actor, entity and action are present on the reviewed application audit inserts, but this alone does not mean every event carries a full before/after snapshot.

| Mutation family | Observed audit payload pattern | Review result |
| --- | --- | --- |
| Counter payments and bill changes | Shared `cashAudit()` writes actor, entity, action and `after_data`. Payment events capture payment amount/method/request context; correction, void and refund events include the submitted reason in `after_data`. | Attributed and transactionally coupled in tested flows. A general prior-balance/before-state snapshot is not consistently recorded in the audit event; the immutable bill/payment/change ledgers remain the detailed source records. |
| COD delivery and remittance | Uses the same financial audit helper for assignment, reassignment, attempts, collection and remittance decisions. | Actor/action/time and resulting state are recorded; not every transition has a complete prior-state snapshot. Remittance variance reason is retained in its operational record and relevant audit payload. |
| Inventory movements and stock adjustments | Movement creation, reservation, quarantine, installation/return, transfers and evidence events commonly record resulting identifiers/quantities and a reason where the operation requires one. Some create/access events intentionally have no before-state; several event inserts use `after_data` only. | Source movement tables and existing regression suites provide the detailed quantity ledger. Audit before/after/reason completeness is not uniform and must not be represented as a complete state-diff log. |
| Inventory approvals, loss/recovery and valuation decisions | Reviewed approval/decision paths commonly write `before_data`, `after_data`, and a reviewer reason. | Stronger state-transition evidence on these paths; still requires event-by-event assertions before claiming universal coverage. |
| Draft intake updates | Records both the loaded prior draft and resulting draft in `before_data`/`after_data`. | Explicit state-diff pattern on this path. |
| Branch, storage-location, staff, customer-interaction and part-request events | Several creation and action helpers write `after_data` only; some operational events rely on their dedicated history tables and do not repeat all fields in audit JSON. | Actor and action attribution exists, but reason and before-state are event-dependent. Dedicated source/history tables must be consulted for full detail. |

### Remaining audit coverage work

- Do not claim every sensitive audit event contains both before and after state or a non-empty reason. Creation events have no prior state; access events may legitimately have no reason; other mutations currently use after-only payloads.
- The next code-level completion step is a machine-readable event inventory that maps each mutation action to its source transaction/history row, expected actor, entity, branch, timestamp, reason policy, and required before/after fields, followed by assertions for each high-risk event family.
- Until that inventory and its assertions exist, the audit review is **partially verified**, not complete. Existing atomicity and attribution tests remain valid for the specific paths they exercise.
- This review does not authorize adding sensitive free-text reasons to administrator-facing audit listings. Private reasons and notes must remain access-controlled.

## Source-ledger to report reconciliation status

| Source ledger / operational record | Corresponding report or view | Reconciliation evidence | Remaining boundary |
| --- | --- | --- | --- |
| PHP counter payment rows (`repair_bill_payments`) | Staff gross counter-cash report and daily chart | `tests/staff-reports.php` independently sums PHP `COUNTER_CASH` payment rows for the same branch and Manila-local period, then compares exact cents and payment count. It separately checks chart buckets sum to the displayed total and checks a corrected bill's outstanding balance from the latest correction, receipts and refunds. | Gross receipts are historical collections, not net cash after refunds and not a drawer count. |
| Bill corrections, refunds and balances (`repair_bill_changes`, `repair_bill_payments`) | Current outstanding-balance summary | Synthetic fixtures independently calculate the corrected total less receipts plus refunds, and compare both per-bill and aggregate balances. | The balance is a current snapshot, not period revenue. Refunds are not safely allocated to counter cash by payment method for a net-cash report. |
| COD delivery attempts, COD payment and courier remittance | Courier/remittance operational register | `tests/cod-delivery.php` reconciles the attempt, COD payment and remittance expected amount; deliberate remittance corruption is detected. | This is courier-to-branch remittance, not a branch drawer close or a consolidated cash report. |
| Repair-part installation/return movement rows and usage rows | Repair-part operational history / stock state | `tests/stock-pilot.php` reconciles movement-to-usage entity, branch, part and exact quantity; deliberate under/over return and usage corruption is detected. | Partial returns are unsupported. No consolidated, user-facing inventory movement reconciliation report currently exists. |
| Branch stock movements, transfer receipts/loss/recovery and stocktake adjustments | Inventory operational views and narrow loss-valuation register | Existing stock, transfer, stocktake, loss/recovery and valuation tests assert movement totals, source links, approvals, physical quantity and audit attribution. `tests/stock-valuation.php` independently verifies monetary valuation does not mutate stock or payment ledgers. | There is no single cross-workflow report reconciling opening stock + all movements = closing stock by branch/SKU. Full on-hand asset valuation is also unavailable because verified acquisition cost is not recorded for every SKU. |

### Reconciliation conclusion

Financial report reconciliation is automated for gross PHP counter receipts, chart aggregation, current bill balances, and COD courier remittance. Inventory workflow-level source integrity is tested, but **the requirement to reconcile all inventory movements into a corresponding consolidated report is not met**, because that report does not exist. Do not claim complete inventory-report reconciliation. This is a remaining Phase 2/Phase 3 gap; it should be implemented only if the approved EDP scope requires a consolidated movement report. The current scope decision does not authorize feature expansion merely to create a commercial-style report.
