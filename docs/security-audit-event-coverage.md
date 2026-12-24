# Audit-event coverage, privacy and retention review

**Branch:** `integrity-review-2026-12-04`  
**Reviewed PR head before this document:** `3a02df2b788be3784cec082c255ab5638a582d78`  
**Status:** SOURCE INVENTORY PARTIAL; RETENTION POLICY AND EVENT-CATALOG RECONCILIATION OPEN

## Executive finding

RepairTrack writes a broad set of operational events to `audit_events`. The administrator history screen is intentionally a **curated, branch-resolved activity view**, not a complete forensic export. It displays a subset of entity/action combinations and omits raw `before_data`, `after_data`, and `reason` fields. This is a sensible privacy boundary, but the current UI must not be described as a complete audit trail.

The schema defines append-only UPDATE and DELETE triggers. Fresh-schema regression verifies both triggers reject ordinary row updates/deletes. This is database-level protection against ordinary application credentials, not tamper-proof storage against a database owner or a privileged operator who can alter/drop triggers or replace the database.

Audit rows currently have **no approved retention period or automated disposal process**. The project records indefinite retention in the active database as a known gap. Do not invent a retention period or add an automatic purge without an owner-approved policy and legal/privacy review.

## Source inventory reviewed

The source search found audit writers in these production modules:

- Intake: `app/intake/drafts.php`, `app/intake/repository.php`, `app/intake/issuance.php`
- Staff and branch governance: `app/staff/branches.php`, `app/staff/locations.php`, `app/staff/repository.php`
- Repair workflow: `app/console/repository.php`, `app/console/transfers.php`, `app/quotes/repository.php`, `app/public/tracking.php`
- Customer and parts requests: `app/customer/interactions.php`, `app/parts/requests.php`
- Payments: `app/payments/repository.php`
- Inventory and custody: `app/inventory/losses.php`, `stock_ops.php`, `reservations.php`, `evidence.php`, `acquisition_costs.php`, `recoveries.php`, `transfers.php`, `valuation.php`, `stocktaking.php`

This is a source-search inventory, not yet a generated, mechanically exhaustive event catalog. It does not prove every mutation is audited, every event is emitted exactly once, or every audit payload is appropriately minimized.

## Event families and displayed coverage

The current administrator history query in `app/console/audit_history.php` maps supported records to seven named filters:

1. **Repairs** — `repair_ticket` and `ticket_device` events associated with issued tickets and active accountable branches.
2. **Estimates** — `repair_quote` events.
3. **Billing** — `repair_bill` events limited to `BILL_ISSUED`, `COUNTER_CASH_RECEIVED`, `BILL_VOIDED`, `CORRECTION_RECORDED`, and `REFUND_RECORDED`.
4. **Requests** — `customer_interaction` events limited to `CUSTOMER_THREAD_CREATED` and `STAFF_THREAD_UPDATED`; and `repair_part_request` events limited to create, acknowledge, decline and resolve.
5. **Inventory** — branch inventory, part/acquisition-cost, quote-item/stock, inventory transfer/item, stock-transfer evidence access and selected stocktake events.
6. **Staff** — `user` events resolved through the target user's current active branch assignments.
7. **Branches** — `branch` events other than the explicitly separated stocktake actions.

The page does not return raw before/after JSON or free-text reason. Existing `tests/admin-audit-history.php` asserts that the history output omits private customer message bodies, part-request reasons, review/resolution notes, and raw before/after data for sampled rows. It also verifies role/branch scoping and that the Technician role cannot access the page.

### Known coverage/visibility gaps

- `storage_location` / `STORAGE_LOCATION_CREATED` is written by `app/staff/locations.php` but has no corresponding source branch in the current history query.
- `CUSTOMER_REQUEST_WITHDRAWN` is written for `customer_interaction` but the request-history query only includes creation and staff-update actions.
- Bill history is an explicit five-action allowlist. Any future bill action will be invisible until deliberately added and tested.
- Branch history joins only active branches. Events for a subsequently deactivated branch are not visible through this page.
- Staff history resolves a target through current active branch assignments. A staff account whose assignments are later removed or whose branches become inactive may no longer resolve in this view.
- Repair/ticket/device history is constrained to issued tickets; pre-issuance draft events are not represented in this history screen.
- Unknown entity types or events with no safely resolvable branch are intentionally omitted. This avoids guessing branch ownership, but means absence from the UI does not mean no audit row exists.
- The current test suite uses representative synthetic event rows and expected totals. It does not reconcile every production INSERT call/action tuple against a version-controlled supported/unsupported disposition catalog.

These are **history-view coverage limitations**, not evidence that the underlying audit rows are deleted or that a particular unauthorized disclosure occurred.

## Data minimization and privacy

The table stores nullable `before_data`, `after_data`, and free-text `reason` fields. Payloads observed in source include workflow states, branch IDs, ticket/device references, quote/bill and stock quantities, financial cost references, document references, evidence hashes, and intake draft snapshots. Some draft/customer/request fields and free-text reasons may contain personal or operationally sensitive information.

Current safe practices evidenced by source/tests:

- The history query selects only event metadata, entity labels/references, branch and actor labels; it does not select raw before/after JSON or reason.
- Sampled tests verify private customer message text and internal request/review/resolution notes are not returned or searchable in the history listing.
- Tracking credential replacement records the action without recording the usable new credential.
- Audit inserts generally occur in the same transaction as the related business mutation; multiple regression tests inject audit-write failure and assert the business operation rolls back.

Remaining data-minimization work:

- Inventory every `before_data`, `after_data` and `reason` payload field for secrets, direct identifiers, contact details, free-text notes, document references and personal data.
- Prefer stable internal IDs and state deltas over copied customer/device snapshots.
- Never store passwords, PINs, session IDs, raw reset/activation/tracking tokens, full payment credentials or uploaded document contents in audit JSON.
- Define a documented redaction/masking policy for any unavoidable sensitive field.
- Confirm exception/diagnostic logs do not serialize audit payloads or submitted secrets.
- Decide whether evidence hashes and document references are necessary in the general audit row or belong in a separately permissioned evidence ledger.

## Retention and integrity

- `database/schema.sql` installs `trg_audit_events_no_update` and `trg_audit_events_no_delete`.
- `tests/database-integrity.php` verifies a fresh-schema event cannot be updated or deleted through the ordinary test connection.
- Existing CI also runs the fresh-schema/trigger regression.
- No retention duration, legal hold model, archive schedule, purge process, or approved deletion authority was found in the reviewed project documentation.
- No external immutable audit sink, hash chain, signed export, or independent replication guarantee is implemented or claimed.
- Database administrators with privileges to alter schema/triggers or restore/replace the database remain inside the trust boundary.

Do not add an arbitrary 1-, 3-, 5- or 7-year policy. The correct duration depends on the institution's requirements, data-protection obligations, financial/consumer dispute needs and the project's actual deployment context.

## Verification evidence and limitations

Existing `tests/admin-audit-history.php` covers sampled supported event categories, private-field omission, branch visibility, cross-branch transfer endpoints and unauthorized role rejection. Existing `tests/database-integrity.php` covers append-only triggers. Other transaction tests inject late audit failures to verify rollback for selected workflows.

Not established by this source review:

- A generated list of every `INSERT INTO audit_events` writer and every distinct action string.
- A full matrix of every emitted action against displayed, deliberately hidden, or unsupported status.
- That all state-changing operations create exactly one appropriate audit event.
- That every payload is free of unnecessary personal data/secrets.
- Retention compliance, archive restoration, privileged DBA tamper resistance, or external audit replication.
- A successful test run of `tests/admin-audit-history.php` and `tests/database-integrity.php` on the exact commit created by this review.

## Required closure work

- [ ] Generate a deterministic source inventory of each audit INSERT location, entity type, action expression and payload fields.
- [ ] Reconcile the generated inventory with a version-controlled event catalog: visible in history, stored but intentionally hidden, or not applicable; include a reason and owner for each.
- [ ] Add explicit tests/dispositions for `STORAGE_LOCATION_CREATED`, `CUSTOMER_REQUEST_WITHDRAWN`, deactivated-branch history and staff assignment removal/history.
- [ ] Test representative emitted events from each workflow against both the audit table and the administrator view; verify no duplicates and no missing critical events.
- [ ] Review and minimize every audit payload; add tests proving sensitive values are not recorded.
- [ ] Obtain owner/institution approval for retention, legal holds, archive access, disposal authority and any purge process before implementing retention automation.
- [ ] Decide whether a separately controlled external archive/sink is required by the EDP scope; do not claim immutability beyond current DB triggers.
- [ ] Run audit-history, database-integrity and affected workflow suites on one exact SHA; preserve CI artifacts and logs.

## Gate decision

**Audit storage integrity has useful append-only protections and sampled tests. The audit-history UI has intentional privacy filtering and branch scoping. Coverage is not complete, and retention is unresolved.**

Keep this gate **OPEN**. Do not call the UI a complete forensic audit export, do not purge audit records, and do not weaken append-only triggers to simulate retention. No merge or deployment is authorized by this review.
