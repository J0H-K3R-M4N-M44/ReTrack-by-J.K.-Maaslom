# RepairTrack database and migration requirements

## Supported database baseline

- MySQL **8.0.16 or newer** is the documented schema baseline; InnoDB is required for transactional workflows, row locks and foreign keys.
- The schema uses utf8mb4, UTC database/session handling and Asia/Manila calendar semantics in reporting.
- PHP 8.1+ and pdo_mysql, mbstring, ctype, fileinfo are documented application requirements. Browser tests additionally use Node/Playwright and Chromium in CI.
- The automated CI environment uses disposable databases. A green CI result does not prove compatibility with an independently hosted MySQL installation or its grants.

## Credential separation

Configure credentials only in ignored config/config.php:

| Credential | Use | Boundary |
|---|---|---|
| Runtime | Web requests | Dedicated least-privilege account; no DDL, no trigger administration; audit_events SELECT/INSERT only. |
| Migration | CLI migration runner | Used only in controlled maintenance; schema/data privileges limited to the RepairTrack database and migration needs. |
| Setup | Initial schema/bootstrap | One-time setup only; lock/remove after bootstrap where operationally possible. |
| Backup/restore | Backup and isolated restore | Separate identity and protected destination; do not reuse runtime or migration credentials. |

See [database privileges, backups and retention](database-privileges-and-retention.md) for the grant baseline. Never commit or paste secrets into issues, logs or screenshots.

## Fresh installation

1. Provision an empty database and separate accounts with the required privileges.
2. Configure the ignored local configuration file.
3. Use the repository setup tooling to install database/schema.sql; seed only the synthetic demo fixture when explicitly needed.
4. Create the first platform administrator through the documented CLI setup path.
5. Verify the schema, audit triggers, runtime grants, private evidence directory and application configuration before allowing use.

Do not import a fresh schema over an existing operational database.

## Existing database upgrade

1. Take a verified database backup and matching private-evidence backup.
2. Pause application writes for the maintenance window.
3. Run php tools/migrate.php --status (or read-only runner mode) and inspect the exact target database and pending migration list.
4. Review --dry-run where supported. Confirm that the CLI is using the dedicated migration credential, not runtime credentials.
5. Apply only with explicit operator authorization using php tools/migrate.php --apply; confirm the exact database name.
6. Review output, rerun status and run relevant smoke/regression tests before resuming writes.

The runner is CLI-only and does not create/switch Git branches, seed demo data or automatically restore backups.

## Migration semantics and recovery

- Migrations are forward-only additive/compatibility upgrades. There is no general destructive down migration command.
- The runner detects already-applied schema state and skips completed steps; reruns are intended to be idempotent.
- Do not reverse SQL manually against a database containing operational history.
- For release rollback, restore a verified pre-release database backup and its matching private evidence backup into an isolated target, validate it, then plan any cutover separately.
- Take a backup before each migration/maintenance operation. Destructive schema changes require a separately reviewed recovery plan.
- Preserve ticket IDs, bill/payment history, audit events, actor attribution, branch assignments and private evidence. Never use production/customer data in CI.

## Automated database evidence

The integrity workflow verifies in disposable CI databases:
- Fresh schema installation and InnoDB/FK/unique constraints.
- Duplicate account/branch identity rejection.
- Transaction rollback after injected constraint failure.
- Audit UPDATE/DELETE trigger rejection.
- Two representative legacy schema profiles, migration locking/cancellation, idempotent reruns and interrupted unique-index recovery.
- Preservation of synthetic account, ticket, branch assignment and audit records.
- Synthetic full-database plus private-evidence restore into a separate target, with table/row/key-fact and SHA-256 evidence comparisons.

Latest exact-head evidence recorded for source checkpoint a915d3d94845c0c463b199cd360ce38e84363f0d: [CI run 47351438402](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47351438402), five jobs passed. This is a CI rehearsal, not production backup verification.

## Environment requirements still outstanding

Actual MySQL grants, trigger DEFINER identities, database host/version, backup encryption, backup rotation, offsite copies, restore permissions, RPO/RTO, private-storage ACLs and owner-approved retention are not verified by repository tests. Keep them outstanding until the host/operator supplies evidence. The provisional rotation proposal in the privilege document is not approved policy.
