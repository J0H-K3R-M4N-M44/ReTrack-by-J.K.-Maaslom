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
