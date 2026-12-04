# RepairTrack — cross-platform setup and storage notes

**Updated:** 4 December 2026  
**Purpose:** Implementation guidance only. This file retains its historical filename so existing links do not break. It is not a Windows/XAMPP acceptance plan, UAT requirement or release gate.

## Current source baseline

The current integrity candidate is maintained on `integrity-review-2026-12-04`. Use the current branch head when reviewing source; do not check out the historical November branch or SHA referenced by older versions of this document.

The latest completed full recovery checkpoint is `dc3bfd65b1b2f400aff94043fee11013b16c586c`, with a 56-table SQL/private-evidence restore and matching evidence hashes in disposable Linux CI. See [automated recovery evidence](mvp-recovery-rehearsal.md).

## Runtime portability

The PHP application uses PHP filesystem and PDO APIs for normal runtime work. Private evidence storage is configured through:

- `intake_storage_path`
- `inventory_evidence_path`

The sample configuration includes Windows paths such as `C:/repairtrack-private/intake` and `C:/repairtrack-private/inventory-evidence`. PHP accepts forward slashes in Windows paths; the application joins filenames using `DIRECTORY_SEPARATOR` after resolving the configured directory with `realpath()`.

The runtime checks that evidence directories exist, are writable, and resolve outside both the project and the document root. Upload handling verifies that the source is a genuine PHP upload, inspects actual MIME/content, limits file size and image dimensions, generates random stored names, and verifies hashes before authorized reads.

## Windows-specific permission semantics

Unix permission modes passed to `chmod()` and `mkdir()` are not equivalent to Windows NTFS ACLs. On Windows, configure the private directories so that:

- The Apache/PHP service identity can read/write only the directories needed by the application.
- Ordinary local users and unrelated services cannot browse or modify private evidence.
- Backup operators have only the access required for controlled backups.
- Neither private directory is under `htdocs` or any other document root.

The application cannot provision or verify NTFS ACLs from repository code. This is an operating-system configuration responsibility, not a reason to block the student project on a separate XAMPP rehearsal.

## PHP and database prerequisites

Use a supported PHP runtime with the extensions required by the source:

- `pdo_mysql` for MySQL/MariaDB connections.
- `fileinfo` for evidence MIME inspection.
- `mbstring` for Unicode validation and string handling.
- A writable PHP temporary directory for the single-host file-backed attempt limiter.

Use MySQL/MariaDB compatible with the schema and migration SQL. The migration runner requires its separate CLI credential; normal web requests use only the runtime credential. The one-time setup credential is separate again. Never put setup or migration credentials in web-facing configuration served as a static file; keep `config/config.php` ignored and outside public access.

## Single-host throttle boundary

`app/login_throttle.php` stores hashed attempt identities in `sys_get_temp_dir()` and uses `flock()` to serialize updates. This is a single-host limiter. It is not suitable as a distributed rate limiter across multiple web nodes. The code now applies the same limiter to login, staff activation, customer tracking and public password-reset requests. Multi-node hosting would require a shared atomic limiter.

## Not part of this document

- No manual UAT cases are being assigned here.
- No Windows/XAMPP restore rehearsal is required for project completion.
- No production host, real customer data, production database or external mail provider was accessed.
- The Linux CI backup/restore script is a disposable test harness, not a native Windows backup tool.
- Actual host ACLs, HTTPS termination, mail transport and monitoring are not certified by source review.

For the current verification status, see [automated recovery evidence](mvp-recovery-rehearsal.md) and [application security register](mvp-deployment-security-register.md).
