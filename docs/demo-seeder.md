# Automated demo database seeder

The complete synthetic fixture can now be prepared with one CLI command:

```bash
php tools/seed.php
```

The explicit entry point is also available:

```bash
php tools/seed_demo.php
```

Both commands use the same implementation.

## What it does

1. Connects with the separately configured setup account using `getSetupPDO()`.
2. Executes `tests/fixtures/demo/create_demo_database.sql`.
3. Confirms that the selected database is exactly `repairtrack_demo`.
4. Checks every base table and refuses to seed if any table already contains a row.
5. Executes the complete synthetic seed fixture.
6. Runs the base row-count/integrity checks and extended workflow relationship checks.
7. Runs the constraint-rejection suite. Expected invalid writes are rolled back by the SQL fixture.

The seeder does not call an SMS, email, payment, map-tile or other external provider. The sample customers, devices, staff, transactions and evidence references are fictional.

## Local configuration

Add the setup credentials to your untracked `config/config.php`. Do not commit this file or place passwords in shell history.

For a local XAMPP-only installation using the local MariaDB root account, the configuration may use:

```php
'setup_username' => 'root',
'setup_password' => '',
```

If your local root account has a password, set that password locally. A dedicated setup account is preferable where available; it needs permission to create the isolated `repairtrack_demo` database, create/alter its tables and routines, and execute the fixture. Do not reuse the website runtime account for schema setup.

The seeder deliberately does not use `username` / `password` from the application connection and does not fall back to `repairtrack_app`. Missing setup credentials stop the command before connecting.

## Safety behavior

- Before executing any schema SQL, the seeder checks `information_schema.SCHEMATA` and refuses if `repairtrack_demo` already exists. It does not add missing tables to an existing demo database. Inspect an existing database separately; use a newly provisioned empty target for a fresh seed.

- The target is fixed in code as `repairtrack_demo`; there is no database-name override.
- The command is CLI-only. Web requests receive a 404 response.
- It does not drop or truncate databases, tables or rows.
- It refuses to seed if any base table already contains data.
- A failed insert inside the seed procedure is rolled back by the SQL procedure.
- If validation fails after the seed commits, the populated demo database is left intact for inspection. Do not rerun the seed against it. Preserve any evidence you need, then have an administrator remove/recreate only the dedicated demo database before a fresh run.
- Never point the fixture at `repairtrack`, `repairtrack_test_xampp`, or a database containing real customer information.

## Expected result

A successful run ends with a summary of base, extended and constraint checks. The row-count checks describe the fixture immediately after seeding; later application testing can legitimately change those counts.

To inspect the existing SQL fixture manually, see:

- `tests/fixtures/demo/create_demo_database.sql`
- `tests/fixtures/demo/seed_demo.sql`
- `tests/fixtures/demo/check_demo_integrity.sql`
- `tests/fixtures/demo/check_demo_extended.sql`
- `tests/fixtures/demo/test_demo_constraints.sql`
