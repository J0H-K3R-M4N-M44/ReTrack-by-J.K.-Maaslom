# Local XAMPP test runner

The local runner is a **CLI-only, fixed-allowlist** entry point for first-pass checks on a Windows/XAMPP checkout. It is not a remote-control bridge and it does not expose an HTTP endpoint.

## What it runs

From the project root:

```powershell
C:\xampp\php\php.exe tools\local_test_runner.php --list
C:\xampp\php\php.exe tools\local_test_runner.php --suite static
```

If XAMPP is installed elsewhere, replace `C:\xampp\php\php.exe` with that installation's `php.exe`.

The `static` suite:
- requires PHP 8.1+ and the project's `pdo_mysql`, `mbstring`, `ctype`, and `fileinfo` extensions;
- runs `php -l` against PHP files in the application, admin, API, tools, tests, and views directories, plus root PHP entry points;
- runs the fixed authorization, authentication compatibility, role migration, learning-center, and mail-security contract checks when present;
- checks the route inventory and JavaScript browser-test syntax when Node.js is available.

It does **not** connect to MySQL, alter schema, seed data, send email, open a browser, or run fixture-mutating database/browser tests. It never accepts arbitrary shell commands or user-supplied script paths.

## Share the report

The runner prints a JSON report and saves a copy under:

```
storage/local-test-reports/
```

Open the newest `local-test-*.json` report and attach it to the RepairTrack project conversation. The report includes test names, outcomes, durations, runtime versions, and capped/redacted output. Review it before sharing; do not share `config/config.php`, database exports, private evidence, screenshots containing real customer data, or raw application logs.

## Important limits

- This first version intentionally runs only the static suite. The existing database and browser suites have fixture ordering and mutation requirements; running them against the ordinary local database would be unsafe.
- Do not run `tests/migrations.php`, database fixture tests, seeders, or browser workflows against your normal `repairtrack` database.
- `repairtrack_test_xampp` is an existing protected database and must not be repurposed as a disposable fixture. Future database tests must use a separately created, uniquely named disposable schema.
- The runner is CLI-only. Do not move it into a public web route, expose it through a tunnel, or add an HTTP endpoint.
- Remove generated reports when they are no longer needed. They are local output and should not be committed.

## Stop

No background service is installed. Close the terminal after the command finishes. There is no daemon, listener, scheduled task, or remote access to disable.

## Read-only database preflight

After configuring `setup_username` and `setup_password` in the ignored `config/config.php`, inspect the local database account and target availability without creating or changing databases:

```powershell
C:\xampp\php\php.exe tools\database_preflight.php
C:\xampp\php\php.exe tools\database_preflight.php --json
```

The preflight connects using the setup account without selecting a database. It checks that the host is local, inspects setup-account grants, and reports whether `repairtrack_demo` exists. It does not create databases, users, tables, grants, or configuration files. A `BLOCKED` result must be resolved before provisioning.

## Destructive migration regression test

`tests/migrations.php` deliberately drops and recreates selected schema objects to simulate legacy database states. It now refuses to run unless `REPAIRTRACK_MIGRATION_TEST_DATABASE` exactly matches the active database name.

Run it only against a newly created, disposable database dedicated to migration testing. Never use `repairtrack`, `repairtrack_test_xampp`, `repairtrack_demo`, or any database containing records that must be preserved.

Example after independently provisioning a disposable database named `repairtrack_test_migration_local` and configuring `config/config.php` to use that exact database:

```bash
REPAIRTRACK_MIGRATION_TEST_DATABASE=repairtrack_test_migration_local /c/xampp/php/php.exe tests/migrations.php
```

The environment variable is an explicit authorization check, not a backup or isolation mechanism. The test deliberately changes and drops schema objects inside the selected database.
