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
- The next stage is to provision a separate `repairtrack_test_xampp` schema and test-only account, verify the fixture and storage paths, then add an explicitly gated database/browser suite. That stage must not be inferred from a successful static run.
- The runner is CLI-only. Do not move it into a public web route, expose it through a tunnel, or add an HTTP endpoint.
- Remove generated reports when they are no longer needed. They are local output and should not be committed.

## Stop

No background service is installed. Close the terminal after the command finishes. There is no daemon, listener, scheduled task, or remote access to disable.
