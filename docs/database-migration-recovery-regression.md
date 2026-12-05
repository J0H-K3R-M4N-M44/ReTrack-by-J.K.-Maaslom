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
