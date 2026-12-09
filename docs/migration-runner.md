# Run database upgrades with PHP

The runner upgrades an existing RepairTrack database using your local `config/config.php`. It is command-line only; opening it in a browser returns 404. It never imports demo seeds, recreates the database, creates accounts, or pulls/switches Git branches.

## XAMPP / Git Bash

Start MySQL. Open Git Bash in the repository folder and check the database settings in `config/config.php`.

```bash
cd /c/xampp/htdocs/qwert
/c/xampp/php/php.exe tools/migrate.php
```

This shows the configured database, server version and pending steps without changing database contents. Back up through MySQL Workbench and pause application writes. Then run:

```bash
/c/xampp/php/php.exe tools/migrate.php --apply
```

Type the exact database name when prompted. If PHP is already in PATH, use `php` instead of `/c/xampp/php/php.exe`.

The runner applies supported pending migrations in dependency order from `database/migrations/`:

1. `password_reset.sql` — password recovery token storage.
2. `role_model_compatibility.sql` — adds canonical Super Admin, Branch Manager and Front Desk enum values without rewriting user rows or branch assignments.
3. `staff_workspace.sql` — repair start time/backfill, tracking code/PIN fields and CASHIER role while preserving canonical role values.
4. `payment_handover.sql` — counter-cash payment history.
5. `staff_activity.sql` — per-user activity read receipts.
6. `repair_qa.sql` — independent repair QA reviews.
7. `bill_corrections.sql` — bill correction records.
8. `financial_exception_approvals.sql` — persisted void/correction/refund requests with independent maker-checker approval.
9. `stock_reservations.sql` — quote-item stock reservations.
10. `stock_quarantine.sql` — damaged/isolated stock records.
11. `stock_approvals.sql` — quarantine disposition and stock-count reviews.
12. `stock_transfer_losses.sql` — transfer loss cases and loss status values.
13. `stock_transfer_recoveries.sql` — recovered transfer stock records.
14. `stock_transfer_evidence.sql` — private evidence metadata.
15. `stock_transfer_loss_valuations.sql` — historical loss valuation records.
16. `part_acquisition_cost_records.sql` — reviewed acquisition-cost evidence and valuation link.
17. `repair_part_requests.sql` — technician-to-manager parts requests.
18. `inventory_stocktaking.sql` — monthly physical stocktake records.
19. `customer_interactions.sql` — private customer conversations and upgrade/customization/cancellation request threads.
20. `customer_request_categories.sql` — customer conversation request categories.
21. `cod_delivery.sql` — courier dispatch, delivery attempts and COD remittance.
22. `branch_coordinates.sql` — optional latitude/longitude for branch map previews.

The runner checks the resulting schema and reports success. Already-applied steps are skipped; manual Workbench upgrades are recognized too. No migration-history table is required. Quote-and-Approval uses existing tables. Fresh installations still use `database/schema.sql`.

## Options

| Command | Behavior |
| --- | --- |
| `php tools/migrate.php` | Read-only status |
| `php tools/migrate.php --status` | Same status check |
| `php tools/migrate.php --dry-run` | Same status check; no SQL applied |
| `php tools/migrate.php --apply` | Confirm database name, then upgrade |
| `php tools/migrate.php --apply --yes` | Explicit unattended upgrade; back up first |
| `php tools/migrate.php --help` | Usage without connecting |

Status checks and successful/cancelled runs exit with code 0. Invalid options or failed upgrades exit with code 1. A status check returning 0 does not mean no migrations are pending; read its output.

## Failure recovery

MySQL DDL commits immediately. The runner does not promise all-or-nothing rollback and cannot create a backup itself. If an upgrade stops, read the error, correct the issue and rerun. Existing values are preserved; repair-start backfill fills only missing dates. The unique index can be repaired even when its column already exists. Duplicate tracking codes must be reviewed manually; the runner does not delete or overwrite conflicting data.

Only one runner can upgrade the same database at a time using a MySQL advisory lock. That lock does not pause normal application requests. The database account needs the privileges required by the supplied scripts, including CREATE/ALTER and CREATE ROUTINE/ALTER ROUTINE/EXECUTE for the workspace procedure. A missing core schema stops the runner.

The statement reader supports the 18 bundled migration files, including the DELIMITER commands used by the workspace migration. It is not a general SQL importer. Future migrations need an explicit pending-state check and an entry in the ordered list. Status checks verify supported schema markers, not every possible schema modification.

## Regression test

`tests/migrations.php` is destructive to its disposable fixture schema and refuses database names outside `repairtrack_test_*`. It checks status-only behavior, cancelled confirmation, concurrent-run protection, upgrade, repeated execution, missing-index recovery, invalid flags and preserved account/ticket counts. Never point test configuration at your real database.

## Database accounts and local configuration

The application now separates three database connections:

- **Runtime account** — `username` / `password` in `config/config.php`; used by web requests and ordinary application/test queries. Keep this account restricted to the required application DML.
- **Migration account** — `migration_username` / `migration_password`; used only by the CLI migration runner. The runner does not silently fall back to the runtime account.
- **Setup account** — `setup_username` / `setup_password`; used only by the CLI first-install bootstrap to create the database and load the initial schema.

Copy the updated `config/config.example.php` and configure the extra fields before running either CLI tool. Existing local `config/config.php` files are ignored by Git and are not automatically updated by pulling code. If the dedicated migration account is not configured, the migration runner stops before connecting; this is intentional.

A DBA can create dedicated accounts using commands similar to the following (replace the example passwords with unique secrets and confirm the host component for your MySQL setup):

```sql
CREATE USER 'repairtrack_migrator'@'localhost' IDENTIFIED BY 'REPLACE_WITH_MIGRATOR_SECRET';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES,
      CREATE ROUTINE, ALTER ROUTINE, EXECUTE, TRIGGER
ON repairtrack.* TO 'repairtrack_migrator'@'localhost';

CREATE USER 'repairtrack_setup'@'localhost' IDENTIFIED BY 'REPLACE_WITH_SETUP_SECRET';
GRANT CREATE ON *.* TO 'repairtrack_setup'@'localhost';
GRANT ALL PRIVILEGES ON repairtrack.* TO 'repairtrack_setup'@'localhost';
```

The setup account's global `CREATE` privilege is needed by the current first-install script to create the named database; keep its credentials offline and use it only for controlled CLI setup. The migration account is scoped to the RepairTrack database. Do not put either credential in a web-accessible config file, source control, screenshots or support messages. Never send `config.php` or passwords to support.

For a local XAMPP-only development installation, separate accounts can be provisioned in phpMyAdmin/MySQL as a one-time administrative task. Do not change an existing runtime account's grants just to make a migration pass. Test the new accounts on a disposable database first.

After setup, set `username` / `password` back to the restricted runtime account and retain the migration/setup credentials only for their respective CLI operations. If the same root account is temporarily used for all three in a disposable CI fixture, that is test infrastructure only and is not a recommended deployment configuration.
