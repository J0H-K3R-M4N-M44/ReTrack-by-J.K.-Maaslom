# RepairTrack — automated backup and recovery evidence

**Updated:** 4 December 2026  
**Status:** Disposable CI recovery verified. Windows/XAMPP-specific rehearsal is not a project requirement. No production disaster-recovery capability is claimed.

## Verified recovery implementation

The CI workflow creates a fictional repair lifecycle in a disposable MySQL schema, then exercises `tests/mvp-backup-restore.sh`. The script is deliberately CI-only and refuses to run unless the GitHub Actions disposable-runner guard is present.

The automated recovery check:

1. Requires the exact disposable source schema and a destination schema that does not already exist. It refuses to overwrite a destination.
2. Dumps schema, data, triggers, routines and events using a consistent transaction snapshot.
3. Copies the intake and inventory evidence directories separately into a temporary private backup.
4. Restores SQL into a newly created isolated schema and restores both evidence directories into new locations.
5. Compares base-table names and row counts, closed-ticket state, customer custody, settled counter-payment totals and database-referenced intake evidence.
6. Compares SHA-256 manifests for private evidence files.
7. Removes only the disposable restore schema and temporary CI artifacts. It does not upload database dumps or private evidence as workflow artifacts.

## Latest completed source checkpoint

The full synthetic single-ticket journey, SQL/private-evidence restore and exact-head workflow group passed on:

`dc3bfd65b1b2f400aff94043fee11013b16c586c`

- [MVP dashboard usability regression — 47306426539](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47306426539)
- [Staff activity isolation — 47306426815](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47306426815)
- [PHP shop workflow checks — 47306426364](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47306426364)

The restore job compared **56 base tables**, matching names and row counts, the closed ticket, returned custody, the PHP 3,025 payment ledger, database-linked intake evidence and exact private-file SHA-256 hashes.

This is repeatable automated evidence for the repository's code and migration path. It is not a test of a live customer database or of backup infrastructure that is not part of this student project.

## Cross-platform implementation notes

The application runtime uses PHP filesystem APIs (`realpath`, `is_file`, `is_readable`, `is_writable`, `move_uploaded_file`, `DIRECTORY_SEPARATOR`) and PDO MySQL rather than hard-coded Linux-only paths for private evidence. Configuration examples include Windows-style private storage paths.

Important platform semantics are documented rather than treated as a separate acceptance gate:

- Windows does not enforce Unix `chmod(0600)` or `mkdir(0700)` modes in the same way. On Windows, NTFS ACLs must restrict the private evidence directories to the PHP/Apache service identity and authorized backup operators.
- The login/tracking attempt limiter uses `sys_get_temp_dir()` and `flock()`; it is a single-host limiter. It is not a distributed limiter for multiple web nodes or shared hosting.
- The CI restore harness is Bash/GNU-tool based and runs in Linux CI. That test harness is not the application runtime and is not represented as a native Windows backup utility.
- MySQL/MariaDB version, PHP extensions and database privileges must match the requirements of the selected installation. The runtime requires PDO MySQL, Fileinfo for evidence MIME inspection, and the configured PHP extensions used by the application.
- Paths must resolve outside both the application directory and the configured document root. A Windows private path such as `C:/repairtrack-private/intake` is supported by the configuration model; its actual ACL is controlled by the host operator.

These are configuration and operating-system differences, not a requirement to conduct a separate XAMPP rehearsal for this EDP project.

## What automated recovery does not prove

- Backup encryption, offsite copies, access logging, rotation, legal retention, RPO/RTO or recovery from a damaged live host.
- Consistency of a live database and separately changing evidence folders without a coordinated snapshot/quiet-window strategy.
- Actual permissions on any external Windows or Linux host.
- Availability of the original server-held configuration and `intake_hmac_key`; real secrets must never be included in CI artifacts.
- Human usability, accessibility or manual UAT sign-off.

## Safe recovery invariants

For any future operator-run recovery, keep these invariants:

- Never restore over the source database or source evidence directory.
- Restore into a new isolated schema and new private directories.
- Preserve the original HMAC key as protected secret material; do not put it in Git or issue comments.
- Keep private evidence and backups outside the document root.
- Reconcile table/row counts, financial totals, custody, repair history and evidence hashes before switching an installation to a restored copy.
- Do not use the CI-only script against a real installation; it intentionally refuses to run outside the disposable GitHub Actions environment.

## Scope decisions

- **Windows/XAMPP rehearsal:** removed as a project requirement. Source portability and automated CI are the acceptance basis for this student project.
- **Manual UAT:** remains deferred under the project's manpower constraint; automated tests do not claim human usability sign-off.
- **Production deployment:** not planned or authorized by this recovery evidence. If deployment is later proposed, the owner must separately define actual host backup, permissions, retention and recovery objectives.

Related: [Database privileges and retention](database-privileges-and-retention.md) · [Security register](mvp-deployment-security-register.md) · [MVP test report](mvp-test-report.md).
