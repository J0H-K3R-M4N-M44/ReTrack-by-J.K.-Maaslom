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
