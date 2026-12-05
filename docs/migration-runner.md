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
