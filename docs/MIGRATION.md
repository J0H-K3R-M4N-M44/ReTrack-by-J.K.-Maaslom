# RepairTrack 24-table upgrade

Work on a restored copy. Pause writers, workers, and scheduled tasks before taking the final consistent backup. Keep the original database, application release, uploads, and configuration for rollback. The SQL fresh setup resets records. Use it only on an empty demo database.

## Choose the starting point

Install dependencies with `composer install`. Configure the PHP CLI to use the isolated copy. Verify host and database name, including overrides in environment-specific config files. Run the following commands from the project root with the copy offline. The account needs DDL, view and data permissions.

| Starting point | Commands in order |
|---|---|
| Original 31-table release, all migrations applied | `php database/migrate.php --offline-copy` then `php database/optimize.php --offline-copy` |
| 27-table release or fresh install after the ten README imports | `php database/optimize.php --offline-copy` |
| Completed 24-table edition | No schema action required |

The first command consolidates six tables into ticket_events and operational_logs. It reconciles the source rows against six SQL views before dropping the old tables on the copy. Chat IDs are preserved. Map other old IDs using legacy_id plus kind or channel.

The second command checks for multiple invoices on any ticket before adding a unique index. Resolve conflicting invoices against payment records before retrying. The command copies and verifies catalog rows before removing the four original catalog tables. Use (kind, legacy_id) to translate old catalog IDs, including external integrations. Reload open forms after switching. The hierarchical foreign key enforces parent types. Deactivate entries through the catalog editor.

DDL can commit independently. Stop on any error. A retry checks previously copied records. Restore a fresh copy if the source tables are incomplete, matching fails, or manual schema changes interfere.

## Cutover and rollback

Confirm 24 base tables and six views. Verify catalog counts by kind, staff visibility, chat cursor behavior, ticket timelines, payments, branch stock and audit filters. Run automated tests only on disposable seeded copies. Switch the application, database connection, and scheduled tasks together. Reload workers and clear the generated storage/catalog-*.json cache. Check the application before reopening writes.

To roll back before reopening, switch back to the saved release and database. Once new writes have begun, stop writers and reconcile those changes into the recovery database first. Include SQL views and any archived records in backups.

## Cache and archival

Intake uses a disposable JSON catalog cache under storage, with a 60-second lifetime and local invalidation after edits. Separate instances may take up to a minute to refresh. Keep the web root at public and give PHP write access to storage.

Run `php cron/archive_logs.php 90` to export operational logs older than 90 days to private JSONL files in storage/archives. Each run exports all qualifying rows in batches of up to 500. The command leaves database rows in place by default. Repeated exports can contain repeated IDs. Use durable private storage, particularly on container hosts, and verify backups before considering removal.

The optional `--prune` argument deletes each batch from operational_logs after writing and verifying its file. This removes those entries from live log screens. No pruning job is scheduled. A crash after publication can leave a duplicate archive batch, so use log IDs for reconciliation. Audit logs stay in audit_logs.
