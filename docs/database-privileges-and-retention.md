# Database privileges, backups and retention requirements

## Status and scope

This document establishes the minimum database-access and data-retention baseline for RepairTrack. It is a repository requirement, not proof that any live MySQL account has been provisioned correctly. No production credentials, grants, migrations, backups or retention jobs are changed by this document.

The application now separates its PDO credentials by purpose:

- `username` / `password`: web-request runtime account used by `getPDO()`
- `migration_username` / `migration_password`: CLI-only schema migration account used by `tools/migrate.php`
- `setup_username` / `setup_password`: one-time database bootstrap account used by `tools/setup_db.php`

All three values belong in the ignored `config/config.php`. Never commit that file or expose its contents in logs, support screenshots or issue comments.

## Account requirements

### Web runtime account

- Use a dedicated, non-root MySQL account restricted to the RepairTrack database and application host.
- Grant `SELECT` on the tables the application reads.
- Grant `INSERT`, `UPDATE` and `DELETE` only on operational tables whose application workflows require them. Keep the table allowlist under review as code changes.
- On `audit_events`, grant **SELECT and INSERT only**. Do not grant UPDATE or DELETE.
- Do not grant CREATE, ALTER, DROP, INDEX, REFERENCES, TRIGGER, CREATE USER, GRANT OPTION, FILE, PROCESS, SUPER, EVENT or global privileges.
- Do not use the runtime account for schema setup, migrations, backups or interactive administration.

A database-wide DML grant such as `GRANT INSERT, UPDATE, DELETE ON repairtrack.*` is not acceptable because it would also grant mutation rights on `audit_events`. Use explicit table-level grants or a reviewed role containing the equivalent allowlist.

### Migration account

- Used only by an authorized operator from a trusted CLI/maintenance environment.
- Scope schema and data migration privileges to the RepairTrack database: SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES and TRIGGER, limited to what the migration set needs.
- Do not grant global SUPER, FILE, PROCESS, CREATE USER or GRANT OPTION.
- Back up first, pause application writes, review `php tools/migrate.php --status`, and use `--dry-run` where supported before applying. Confirm the database name and inspect the migration output.
- Keep the account identity available while installed triggers use it as their MySQL DEFINER. Disable interactive use between maintenance windows if operationally supported; do not drop the definer account without first changing and validating trigger definers.
- The migration account is not a web credential.

### One-time setup account

- Used only for initial database creation and fresh schema bootstrap.
- Requires database-creation rights plus the DDL/DML rights needed to load the initial schema.
- Remove or lock this account after setup; never configure it as the web runtime account.
- Existing databases should use the migration account and migration runner, not a fresh schema import.

### Backup/restore account

- Use a separate backup identity and protected backup destination.
- Grant only the read/locking/metadata privileges required by the selected backup tool; do not reuse the web or migration credentials.
- Restore operations should use a separately controlled restore credential and an isolated target database.
- Encrypt backups in transit and at rest, restrict access, and record backup/restore activity.

## Provisioning pattern

The following is an illustrative MySQL pattern for a DBA to adapt to the actual host and deployment. It is not a complete application table grant list and must not be pasted unchanged into production.

```sql
CREATE DATABASE repairtrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER 'repairtrack_app'@'localhost' IDENTIFIED BY '<unique-runtime-secret>';
CREATE USER 'repairtrack_migrator'@'localhost' IDENTIFIED BY '<unique-migration-secret>';
CREATE USER 'repairtrack_setup'@'localhost' IDENTIFIED BY '<unique-setup-secret>';

GRANT SELECT ON repairtrack.* TO 'repairtrack_app'@'localhost';
GRANT SELECT, INSERT ON repairtrack.audit_events TO 'repairtrack_app'@'localhost';

-- Add reviewed table-level INSERT/UPDATE/DELETE grants for operational tables
-- only. Never add those grants to audit_events or use repairtrack.* for DML.

GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES, TRIGGER
ON repairtrack.* TO 'repairtrack_migrator'@'localhost';

GRANT CREATE ON *.* TO 'repairtrack_setup'@'localhost';
GRANT ALL PRIVILEGES ON repairtrack.* TO 'repairtrack_setup'@'localhost';
```

The setup account's global CREATE grant exists only because MySQL database creation is a server-level operation. Lock or remove that account after the initial schema is installed. Do not grant any account GRANT OPTION. Replace `localhost` with the narrowest required host identity; do not use `%` unless the database network design requires it and compensating network controls are documented.

## Audit integrity

The fresh schema and migration install triggers that reject UPDATE and DELETE on `audit_events`. These triggers are defense in depth, not protection against a database owner or privileged administrator who can alter schema objects. The runtime account must not be able to alter or drop the triggers or table.

Audit events are currently retained in the active database indefinitely. There is no application purge job, configurable retention period, external append-only sink or cryptographic hash chain. Indefinite retention is current behavior, not a legally approved retention schedule. Never add an automated purge until the project owner has approved a documented retention and archival policy and the implementation has been reviewed.

## Retention and recovery baseline

Before any real deployment, the project owner must approve retention periods for each data class, considering applicable privacy, consumer, tax/accounting and records obligations. This repository does not determine a legally required period.

| Data class | Current behavior | Required control before deployment |
|---|---|---|
| Audit events | Retained indefinitely in the active DB | Owner-approved retention and archive schedule; no silent deletion |
| Bills, payments, refunds and remittances | Retained in the active DB | Retention aligned with applicable accounting/consumer obligations; preserve original receipt and correction history |
| Repair tickets and customer/contact data | Retained in the active DB | Define purpose-based retention, access restrictions and deletion/anonymization process |
| Intake and stock evidence files | Stored outside the web root when configured | Define retention and secure disposal; preserve evidence subject to an approved hold |
| Database backups | No repository-enforced backup schedule | Encrypted backups, restricted access, documented rotation and restore tests |
| CI screenshots/artifacts | Workflow artifacts currently use short retention (7 days in reviewed workflows) | Keep only as long as needed for regression evidence |

Provisional operational baseline for a future live environment, subject to owner approval:

- Take an encrypted daily database backup and retain the rolling daily set for 30 days.
- Retain one encrypted month-end backup for 12 months where storage and applicable requirements permit.
- Take a backup before every schema migration or major maintenance operation.
- Perform and record a restore test at least quarterly and before a material release.
- Define and test recovery point and recovery time objectives before deployment; do not imply that backups alone establish recoverability.
- Keep backup credentials, encryption keys and storage permissions separate from application credentials.
- Apply retention consistently to replicas, exports and copied backups; deletion from the primary database does not remove copies.

The 30-day/12-month proposal is an operational starting point, not a legal conclusion. The project owner must approve or replace it before production use.

## Verification checklist

- [ ] Runtime PDO uses only the dedicated application account.
- [ ] Runtime grants are table-level; `audit_events` is SELECT/INSERT only.
- [ ] Runtime account cannot create, alter or drop tables, triggers or users.
- [ ] CLI migrations use the dedicated migration account and never fall back to runtime credentials.
- [ ] Setup account is not used after initial bootstrap.
- [ ] Audit triggers exist and ordinary runtime UPDATE/DELETE attempts are denied.
- [ ] Actual MySQL grants and trigger DEFINER identities have been inspected in the target environment.
- [ ] Backup encryption, access, rotation and restore have been verified.
- [ ] Data-class retention periods, legal holds, archival and secure disposal have been approved.
- [ ] No production migration or deployment is performed without explicit authorization.

Actual grants, backup retention, trigger definers and restore capability cannot be verified from repository source alone. They remain environment verification items.


## Current source verification — 4 December 2026

The current candidate is `integrity-review-2026-12-04`. Its automated disposable recovery test restores the SQL database and the separate private intake/inventory evidence directories into a new schema and new paths, then compares table inventories, row counts, the completed repair/custody/payment fixture and SHA-256 file manifests.

The latest completed full recovery checkpoint is `dc3bfd65b1b2f400aff94043fee11013b16c586c`; its restore job verified 56 base tables and matching private evidence hashes. The full workflow results are recorded in [mvp-recovery-rehearsal.md](mvp-recovery-rehearsal.md).

### Project scope clarification

A Windows/XAMPP-specific restore rehearsal is **not** a project completion requirement. Runtime portability is addressed through PHP's platform-neutral filesystem APIs and PDO MySQL. On Windows, NTFS ACLs—not Unix `chmod(0600)`/`mkdir(0700)` mode bits—must protect the configured private evidence directories. The Bash/GNU-based CI restore harness is Linux-only test tooling, not application runtime code.

### Verification boundaries

- The automated tests verify the repository's migration and recovery behavior in a disposable CI environment; they do not verify grants or trigger definers on a separately hosted database.
- The runtime/migration/setup credential split is implemented in source and documented. Actual account provisioning is not performed by this student-project integrity pass.
- Backup encryption, rotation, offsite copies, retention periods and RPO/RTO remain owner decisions if a live deployment is later proposed. The provisional 30-day daily / 12-month month-end rotation above is not approved policy.
- No production credentials, grants, migrations, backups, restores or live data were accessed or changed.

The checklist items referring to actual grants, trigger definers and backup operations are target-environment controls for a future deployment, not blockers to code-level project completion.
