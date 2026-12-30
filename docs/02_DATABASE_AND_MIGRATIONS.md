# Database, Migrations & Reconciliation

> Consolidated documentation for **Database, Migrations & Reconciliation**. Individual legacy/phase-out files were merged here to eliminate clutter.  
> For the complete **v2 56-table normalized schema reference**, consolidation map (Slices 1–5), and ER diagram, see [SCHEMA_ARCHITECTURE_V2.md](SCHEMA_ARCHITECTURE_V2.md).

---

## Section: database-and-migrations.md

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

---

## Section: database-demo.md

# Database demo and integrity checks

This fixture inserts **957 fictional rows across the 56 tables in the current v2 `database/schema.sql`** (53 populated tables plus 3 intentionally empty ledger/queue/read tables tracked in `docs/seed-counts.json`). It creates and uses **`repairtrack_demo`**, leaving the existing `repairtrack` database and its accounts untouched. See [SCHEMA_ARCHITECTURE_V2.md](SCHEMA_ARCHITECTURE_V2.md) for the v1 → v2 consolidation map.

## Files and import order

| File | Purpose |
| --- | --- |
| `tests/fixtures/demo/create_demo_database.sql` | Creates the empty, separate demo database using table definitions synchronized to the authoritative current schema. |
| `tests/fixtures/demo/seed_demo.sql` | Inserts connected sample records in one transaction. Refuses to seed any nonempty table. |
| `tests/fixtures/demo/check_demo_integrity.sql` | Read-only table counts and original relationship/business-consistency checks. |
| `tests/fixtures/demo/check_demo_extended.sql` | Read-only expected counts for all 25 newly populated/current-coverage tables plus 17 cross-module relationship/state checks. |
| `tests/fixtures/demo/test_demo_constraints.sql` | Twenty intentionally invalid writes that must be rejected; all row changes are rolled back. |
| `docs/seed-counts.json` | Expected row counts immediately after a successful seed. |
| `assets/demo/` | Two clearly marked SVG placeholders referenced by photo and acknowledgment records. |

The schema snapshot excludes the source schema's minimal demo-branch inserts so the seed can check for empty tables. The extended snapshot is synchronized to the current `database/schema.sql`, including QA, part requests, bill corrections, staff activity reads, stock reservations/quarantine/counting/loss valuation, customer conversations, delivery/remittance, courier locations and bill exception approvals. Refresh it whenever `database/schema.sql` changes. The seed refuses non-empty core tables and inserts synthetic rows in a transaction.

## Run with XAMPP and Git Bash

1. Start MySQL in XAMPP.
2. Update the local repository, then open the MySQL client:

```bash
cd /c/xampp/htdocs/RepairTrack-UAT
git switch integrity-review-2026-12-04
git pull --ff-only
/c/xampp/mysql/bin/mysql.exe -u root -p
```

Enter your local MySQL password. If your local root account has no password, press Enter at the password prompt.

3. At the `MariaDB>` or `mysql>` prompt, run these files in order:

```sql
SOURCE C:/xampp/htdocs/RepairTrack-UAT/tests/fixtures/demo/create_demo_database.sql;
SOURCE C:/xampp/htdocs/RepairTrack-UAT/tests/fixtures/demo/seed_demo.sql;
SOURCE C:/xampp/htdocs/RepairTrack-UAT/tests/fixtures/demo/check_demo_integrity.sql;
SOURCE C:/xampp/htdocs/RepairTrack-UAT/tests/fixtures/demo/check_demo_extended.sql;
SOURCE C:/xampp/htdocs/RepairTrack-UAT/tests/fixtures/demo/test_demo_constraints.sql;
```

Run each command separately. Stop if a file reports an error. Do not use a client's `--force` option to ignore errors. The client account needs permission to create the demo database, tables and stored procedures. MySQL Workbench can also open and execute these SQL files in the same order.

Both read-only reports should show the expected initial row counts and zero relationship violations immediately after seeding. The extended report verifies every newly added operational table and cross-module links. Each constraint test should report PASS and the expected error number; the intentional errors are handled inside the test procedure.

## View the data in the PHP application

In your local, Git-ignored `config/config.php`, set:

```php
'database' => 'repairtrack_demo',
'app_url' => 'http://localhost/RepairTrack-UAT',
```

Keep your existing database host, port, username and password. Start Apache and open `http://localhost/RepairTrack-UAT/admin/login.php`.

**Local demo login only:**

- Email: `admin@example.test`
- Password: `DemoRepair2026!`

The password is stored as a PHP-compatible bcrypt hash. All eight fictional users share this documented test password; user 8 is inactive. The existing real login accepts only active ADMIN accounts, so other seeded roles do not imply completed staff authentication. The active demo administrator has access to all three demo branches. Do not use these public demo credentials for real accounts or a publicly hosted database.

Restore `'database' => 'repairtrack'` to return the application to your original data. This setting does not move or copy any records.

## Scenarios included

- Three fictional Sogod branches, eight users covering all six schema roles, and branch assignments.
- Thirty customers, thirty tickets, and thirty-one devices, including one multi-device ticket and one device identified without a serial number.
- Every repair status, three drafts, completed and cancelled cases, and histories matching the current status and custody location.
- Accessories, labeled evidence placeholders, simulated acknowledgments, issuance gates, and a correction note.
- Pending, approved, declined, expired and superseded quote scenarios; six issued bills with matching lines, three counter/COD payments, bill-change history and a pending maker-checker exception request.
- Six parts, eighteen branch stock balances, twelve part-use records, reservations, quarantine and scrap disposition, pending stock-count review, a stocktake and line, transfer-loss/recovery evidence, acquisition-cost review and loss valuation.
- One in-transit device transfer and one received device transfer with custody history; QA fail/retest pass and an open repair-part request.
- Customer upgrade conversation with customer/staff messages, staff activity read receipts, delivery run with failed and successful attempts, COD collection, pending courier remittance, manager follow-up and synthetic courier location.
- Simulated notifications, audit records, and expired/used password-reset tokens. No messages are sent and no usable reset link is seeded.

The SVG evidence is labeled simulated, and the acknowledgment is explicitly not a real signature. Every contact uses `example.test`; there are no real customer details or SMS recipients.

## What integrity means here

Foreign keys check that referenced rows exist. UNIQUE constraints reject duplicate identifiers. CHECK constraints reject specific invalid values, such as negative inventory or incomplete issued tickets.

Some cross-table rules are **not enforced by the schema itself**. For example, a quote header can be changed without updating its line totals. The read-only report detects this mismatch, but the application must prevent it using validation and transactions. Other checks compare stock ledgers, bill totals, customer/device ownership, status chains, custody locations, transfer routes and simulated notification settings.

The 20 negative tests cover duplicate branch/payment keys, orphan contacts, negative stock, zero quote/reservation/payment quantities, incomplete issued tickets, same-branch transfers, unsigned acknowledgments, invalid roles, missing required names, invalid part requests, stocktake states, quarantine release, failed-delivery cash, bill-exception amounts and zero acquisition costs. They verify these rejection cases; they do not prove that every possible invalid database state is blocked.

## Repeat imports and rollback

The seed refuses a nonempty table rather than deleting records, resetting IDs or silently modifying your test work. On a seed error, its handler rolls back all row inserts and reports the error. A failed invocation may leave the helper procedure; the next run recreates it safely. The scripts never disable foreign key checks.

To start fresh, deliberately recreate **only the disposable `repairtrack_demo` database** after saving any test work you want to keep, then rerun setup and seed. This package does not automatically drop a database. Rollbacks can leave gaps in AUTO_INCREMENT sequences; that does not indicate missing committed data.

## Validation performed

**Historical baseline:** the earlier 33-table fixture was recorded as tested on MariaDB 10.11.14 and PHP 8.3.6. Those results do not validate the extended current-schema fixture.

**Current v2 schema status:** the repository defines **56 InnoDB tables** (154 named FKs, 58 CHECK constraints, 0 `TIMESTAMP` columns, 0 implicit-only FK indexes, and the `schema_migrations` checksum ledger) and **957 expected synthetic demo rows** across 53 populated tables (`docs/seed-counts.json`). Both read-only integrity reports (`check_demo_integrity.sql`, `check_demo_extended.sql`), the 20-case negative constraint suite (`test_demo_constraints.sql`), `tests/database-integrity.php`, and the disposable migration suite (`tests/migrations.php`) run automatically in `.github/workflows/integrity-ci.yml`.

Full PHP page flows and dashboard integration are not proven by SQL fixture checks. MySQL 8.0.16+ is the intended baseline; older MySQL/MariaDB versions that ignore CHECK constraints are not suitable for this integrity test. This is a workflow/data fixture, not a performance/load test.

---

## Section: database-migration-recovery-regression.md

# Database schema, migration and recovery regression

## Automated database test environments

The always-on `.github/workflows/integrity-ci.yml` runs the following database suites on every push and pull request. Every database is created from scratch on an ephemeral GitHub-hosted runner and uses the `repairtrack_test_*` namespace.

### 1. Fresh schema installation

The `fresh-schema-regression` job pipes the complete `database/schema.sql` into a newly created `repairtrack_test_ci_fresh` database. It does not run the migration runner first, so it tests the actual first-install path independently.

`tests/database-integrity.php` verifies:
- A complete application table inventory exists.
- Every application table uses InnoDB.
- Expected foreign-key and primary/unique constraints are present.
- Duplicate branch codes are rejected.
- Invalid user/branch references are rejected by foreign keys.
- A simulated FK failure after inserting parent rows rolls the entire transaction back.
- Fresh-schema audit UPDATE and DELETE triggers reject mutation and preserve the original audit row.

### 2. Representative legacy-schema upgrade

`tests/migrations.php` starts from the fresh schema and deliberately reconstructs a representative older application schema: legacy role enum, missing workspace/QA/reset/financial-exception objects, absent branch coordinates, older portal fields and missing repair-start field, payment table and audit triggers. The migration runner is tested for status-only behavior, confirmation cancellation, advisory-lock contention, successful additive upgrade, data/branch-assignment preservation, audit trigger installation, and interrupted-index recovery.

This is a controlled representative legacy fixture, not a claim that every historical production schema variant has been reproduced. If a real schema export from a known supported version becomes available, add it as another synthetic, scrubbed fixture rather than using customer data.

### 3. Idempotency and interruption recovery

The migration suite applies the upgrade, verifies no pending migrations, reruns it and expects `No changes needed`. It then simulates an interrupted index operation by removing the index while preserving its column and rows, reruns the migration runner and verifies the schema is reconciled without data loss.

### 4. Constraint and transaction-failure behavior

The fresh-schema suite executes real invalid writes and expects MySQL integrity SQLSTATE `23000`. It also injects a failure after two parent inserts in one InnoDB transaction, rolls back, and confirms neither parent row remains. This checks application transaction rollback semantics, not transactional DDL: MySQL schema DDL can implicitly commit and must not be represented as generally rollback-safe.

### 5. Audit immutability

Both the fresh-install and legacy-upgrade paths verify the append-only triggers exist. They attempt UPDATE and DELETE against a synthetic audit row, expect trigger SQLSTATE `45000`, and verify the original event remains unchanged. These triggers protect against ordinary application SQL; a privileged database administrator can still alter schema objects, so production DB grants remain a separate deployment check.

### 6. Backup and restore

The separate backup/restore job builds a synthetic closed-ticket lifecycle, dumps the complete database, copies private evidence directories, restores into a different disposable schema and directory, and verifies table inventories, row counts, key custody/financial facts, database-linked evidence references and SHA-256 file manifests. The restore script refuses to run unless GitHub Actions and the explicit disposable-CI sentinel are present, and refuses to overwrite an existing destination.

### Boundaries

- No production database, production backup, real customer data, real credentials or live evidence is used.
- MySQL DDL rollback is not promised; the release recovery path remains verified pre-release database and matching private-evidence backup restoration.
- CI proves the scripted synthetic environment works; it does not prove production backup freshness, host ACLs, off-host backup availability or production restore readiness.
- No production migration, restore, deployment or default-branch merge is authorized by these tests.

---

## Section: database-privileges-and-retention.md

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

The latest completed full recovery checkpoint is `22dea07e8ae3512766b27f400cf623a8381d798d`; its restore job verified 56 base tables and matching private evidence hashes. The full workflow results are recorded in [mvp-recovery-rehearsal.md](mvp-recovery-rehearsal.md).

### Project scope clarification

A Windows/XAMPP-specific restore rehearsal is **not** a project completion requirement. Runtime portability is addressed through PHP's platform-neutral filesystem APIs and PDO MySQL. On Windows, NTFS ACLs—not Unix `chmod(0600)`/`mkdir(0700)` mode bits—must protect the configured private evidence directories. The Bash/GNU-based CI restore harness is Linux-only test tooling, not application runtime code.

### Verification boundaries

- The automated tests verify the repository's migration and recovery behavior in a disposable CI environment; they do not verify grants or trigger definers on a separately hosted database.
- The runtime/migration/setup credential split is implemented in source and documented. Actual account provisioning is not performed by this student-project integrity pass.
- Backup encryption, rotation, offsite copies, retention periods and RPO/RTO remain owner decisions if a live deployment is later proposed. The provisional 30-day daily / 12-month month-end rotation above is not approved policy.
- No production credentials, grants, migrations, backups, restores or live data were accessed or changed.

The checklist items referring to actual grants, trigger definers and backup operations are target-environment controls for a future deployment, not blockers to code-level project completion.

---

## Section: migration-runner.md

# Run database upgrades with PHP

The migration runner upgrades an existing RepairTrack database using the local ignored config/config.php. It is CLI-only; browser access returns 404. It does not import demo seeds, recreate the database, create accounts, or pull/switch Git branches.

## Before applying

1. Back up the database and matching private evidence directories.
2. Pause application writes.
3. Confirm the configured database name and that the CLI uses the dedicated migration account.
4. Review pending migration status and dry-run output where supported.
5. Apply only with explicit operator authorization.

## Commands

Run from the repository root:

```bash
php tools/migrate.php --status
php tools/migrate.php --dry-run
php tools/migrate.php --apply
```

The apply command confirms the target database name. Do not proceed if the configured host/database is ambiguous or the backup has not been verified.

## Migration behavior

- The runner discovers supported migrations from database/migrations and checks schema state before applying them.
- Applied schema changes are skipped on rerun; idempotency is covered by disposable migration tests.
- Migrations are forward-only additive/compatibility changes. There is no general-purpose destructive down command.
- Do not manually reverse SQL against a database containing operational history.
- Fresh installations use database/schema.sql and setup tooling; do not import a fresh schema over an existing database.
- The runner does not perform production backup/restore, change database grants or deploy application code.

The migration directory is the source of truth for the current migration set. Do not rely on a copied static migration list in older release notes; migration files evolve with the working branch.

## Recovery

For a failed or incompatible release, use a verified pre-release database backup and the matching private evidence backup. Restore both into an isolated target, validate schema and application behavior, and plan any production cutover separately. Do not attempt an improvised destructive rollback.

## Automated verification

The integrity CI workflow tests two representative legacy schema profiles, runner cancellation/locking, successful upgrade, idempotent reruns, interrupted unique-index recovery and preservation of synthetic account/ticket/branch/audit data. It also restores synthetic database and private evidence into a separate disposable target. See [database and migration requirements](database-and-migrations.md) and [test coverage and CI evidence](test-coverage-and-ci.md).

These CI checks do not verify a production database, host-specific grants, trigger DEFINER identities, backup encryption, offsite retention or real restore permissions.

---

## Section: reporting-reconciliation-review.md

# Reporting reconciliation review

Date: 4 December 2026  
Branch: `integrity-review-2026-12-04`  
Scope: automated report/source reconciliation only. No Windows, XAMPP, manual UAT, production access, or human sign-off dependency.

## Verified report behavior

### Staff operations and finance

- Staff reports use a single repeatable-read database snapshot for branch grants and report rows.
- Report periods are calendar days in `Asia/Manila`; SQL bounds are converted to UTC and use an inclusive start / exclusive next-midnight end.
- Branch filters are checked against active branch assignments; invalid, inactive, or unassigned selections fail closed rather than widening to all branches.
- Device operations counts are based on issued tickets and accountable branch. Multi-device tickets count devices, not parent tickets.
- Technician milestone counts use status transition events, excluding same-stage notes; current assigned workload is separate from historical milestone totals.
- Front-desk collections are explicitly **gross counter receipts**. They count payment rows once, in PHP, without joining device rows and multiplying multi-device bills.
- Current outstanding balances use the latest bill correction, subtract all receipts, and add recorded refunds. They are a current balance snapshot, not period revenue.
- The turnaround figure is explicitly labelled **average intake to return**. It uses issued-ticket time to customer handover time per device, includes intake before the selected report window, and excludes invalid negative timestamp pairs. It is not a repair-start-to-completion duration.

### Existing automated fixtures

`tests/staff-reports.php` covers multi-device bills, multiple partial payments, approved corrections and refunds, voided and draft bills, non-PHP bills, multiple branches, inactive/unassigned branches, technician reassignment, repeated testing, invalid date pairs, Philippine midnight/year boundaries, charts and pagination.

`tests/stock-valuation.php` covers evidence-backed PHP acquisition-cost valuations for approved transfer losses, quantity recovery revisions, independent approvals, immutable history, rounding, and zero inventory/payment side effects.

`tests/stocktaking.php`, `tests/stock-pilot.php`, and `tests/parts-transfer.php` cover physical stock counts, stock movement and reservation constraints, repair-part use/return, transfer receipts, and loss/recovery integrity. These are operational ledger tests, not a consolidated inventory movement report.

## Added regression

The staff-report fixture now independently sums the underlying branch-scoped PHP counter-payment rows and compares both amount and payment count with the report. It also independently recomputes a corrected bill's outstanding balance from its latest correction, original payment rows, and refund rows, and compares it with the report balance.

The fixture expects the corrected bill (PHP 80.00 latest corrected total, PHP 60.00 received, PHP 10.00 refunded) to have PHP 30.00 outstanding. The aggregate market-branch outstanding balance remains PHP 120.00. Gross counter receipts remain gross receipts; corrections and refunds do not masquerade as new counter payments.

## Confirmed reporting scope & remaining limitations (not silently filled with estimates)

1. **Consolidated inventory movement report — Implemented (`admin/reports.php`, `app/console/reports.php`).** Super Admin and Branch Manager reports include a paginated, branch-scoped inventory movement ledger reconciling `opening + stock_in - stock_out = closing` directly from `inventory_transactions` and `branch_inventory`, plus a formula-safe CSV export (`?export=inventory`, 403-denied for non-manager operational roles).
2. **Repair-start-to-ready duration & formula-safe CSV exports — Implemented (`admin/reports.php`, `app/console/reports.php`).** Alongside the existing intake-to-return average, completed repairs with `repair_started_at` report average duration from `repair_started_at` to the earliest `READY_FOR_PICKUP`/`COMPLETED` transition (falling back to `return_handover_at`), and every report-authorized role can download UTF-8 BOM formula-safe daily CSV exports (`?export=daily`).
3. **No complete on-hand inventory asset valuation (still open).** The parts catalog does not guarantee verified acquisition cost for every SKU. The existing valuation register is deliberately limited to approved transfer-loss exposure supported by supplier evidence. Quote selling price is not a purchase-cost substitute.
4. **No net counter-cash report (still open).** Front-desk report labels collections as gross counter receipts and separately shows current outstanding balances. Refund rows do not identify a payment method that would safely support subtracting all refunds from counter cash. Do not call gross receipts net cash.

These are report-scope gaps, not proof of incorrect source ledgers. Any new metrics should be added only with a defined business meaning and a source-of-truth reconciliation fixture.

## Automated acceptance remaining

- Keep the staff-report reconciliation regression in CI and confirm the run passes on this commit.
- Add an explicit inventory movement report only if the project scope requires staff-facing movement history; derive it directly from `inventory_transactions`, retain branch isolation, and reconcile opening + movements = closing quantity per SKU.
- Add a complete on-hand valuation only after every included SKU has a current verified acquisition-cost basis and an explicit valuation method. Show unknown-cost quantity separately; never substitute quote prices.
- Keep the intake-to-return label and add repair-start duration only when its lifecycle semantics are approved and testable from recorded events.

No production changes, deployment, merge, or manual UAT was performed.

## Phase 3 report UI, role and accessibility verification — 4 December 2026

### Clarified financial label

The Front Desk KPI label is now **Gross counter receipts** rather than the ambiguous “Cash collected”. Its hint states that it counts recorded counter-cash payments on PHP bills, excludes refunds from the historical receipt total, and is not a signed drawer close. The underlying calculation is unchanged.

### Browser acceptance now enforced for the complete report matrix

The existing comprehensive `tests/reports-browser.mjs` suite was previously present but was not invoked by the demand-report workflow. It is now wired into `.github/workflows/demand-analytics-browser.yml` alongside the demand-category browser checks. The workflow creates only a disposable MySQL schema and synthetic users/transactions.

The expanded report browser suite verifies:

- Guest redirection; administrator/manager and technician/front-desk report navigation; Viewer, Courier and Intake Agent denial; no-branch state.
- Branch and period filters, all-assigned-branch behavior, invalid/inactive/unassigned branch denial, and preservation of filters through pagination.
- Report totals, current status/workload summaries, daily figures, empty states, 7/30/90-day selection, chart buckets and no-JavaScript pagination.
- Touch interaction with chart details, keyboard operation of chart details, visible keyboard focus, main landmark, single primary heading, labelled period filter, named daily-table region, table caption and scoped column headers.
- Responsive overflow at 1280, 1024, 768, 430, 390, 360 and 320 CSS pixels; mobile Front Desk and technician views; browser runtime errors.
- The Front Desk financial label must say “Gross counter receipts” and must not imply “Cash collected” or a signed cash-up.

This is automated browser evidence, not a human screen-reader or contrast audit. It does not establish WCAG conformance. The CSS defines a visible focus outline, and the browser suite exercises keyboard focus; manual assistive-technology review remains unverified and is not represented as passed.

### Inventory report boundary

No consolidated inventory movement report or complete on-hand asset valuation has been added. Current tests reconcile operational inventory source records and specific movement workflows, but the UI does not expose an opening-balance + movement = closing-balance report per branch/SKU. No approved EDP criterion currently authorizes adding that reporting feature. Record this as a known scope gap, not as completed reporting, and do not substitute an estimated value for unknown acquisition cost.

### Phase 3 disposition

Report calculation, access scope, navigation, filter/pagination behavior, empty states, responsive layout and report-page keyboard/semantic checks now have automated acceptance coverage in the branch CI workflow. Remaining limitations are the absent consolidated inventory report, no complete asset valuation, no net counter-cash report, no repair-start-to-completion metric, and no manual screen-reader/contrast assessment. Do not close #73 until the latest browser workflow passes and the broader operational-screen accessibility/responsive evidence is reconciled with the approved EDP requirements.

### Dashboard source reconciliation

The report regression now also loads the administrator dashboard from the same synthetic fixture and independently compares dashboard metrics and paged-list totals to source SQL:

- Active repairs against issued device rows in active assigned branches, excluding draft/completed/cancelled states.
- Active technician accounts against technicians sharing at least one active branch assignment.
- Pending intake KPI and draft-list total against branch-scoped draft tickets.
- Tickets issued today against UTC bounds derived from the current Asia/Manila calendar day.
- Workbench queue total against issued device rows in assigned active branches.
- Customer roster total against distinct customers with tickets in assigned active branches.
- Search pagination clamps oversized requested page numbers to the final page.

These assertions passed in the `unread-counts` job of Staff activity run [47365300656](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47365300656). The job also passed the existing staff-report calculations and migration checks. This is synthetic fixture evidence; it does not imply production dashboard data was accessed.

The report browser suite exposed and corrected several stale test assumptions: the legacy report redirect is the administrator-only `dashboard.php?tab=reports` route (tested with a Super Admin account); the administrator dashboard quick action is labelled “Platform reports”; Front Desk reaches Reports through the mobile More menu; and the Super Admin report intentionally includes all active branches, including an active branch not assigned to the Branch Manager fixture. The final fixture expectation now reflects that all-active-branch scope. The Front Desk browser expectation was also aligned to the existing PHP fixture's independently reconciled PHP 1,060.20 gross counter receipts across four payments (rather than an outdated PHP 1,000.20 / three-payment assertion).

The failed browser run [47366923023](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47366923023) then exposed one further stale test expectation: the page rendered the aggregate current outstanding balance as PHP 120.00, while `tests/reports-browser.mjs` expected PHP 90.00. The PHP fixture independently asserts the aggregate is PHP 120.00 and separately checks that the corrected bill itself has PHP 30.00 outstanding (PHP 80.00 corrected total − PHP 60.00 receipts + PHP 10.00 refund). The browser assertion was aligned to the aggregate PHP 120.00 in commit `e7d657f1bc0af182bd6d210449f0789a95274e89`. This is a test expectation correction supported by the source fixture, not a change to report calculations. The corrected browser run must pass before #73 can be closed.


