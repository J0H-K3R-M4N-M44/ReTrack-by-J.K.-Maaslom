# RepairTrack Deployment Guide (Offline XAMPP vs Cloud / Container)

> Applies to branch `integrate-main-features` (v2 56-table schema).  
> RepairTrack separates local XAMPP configuration (`config/config.php`, Git-ignored) from cloud/container configuration (`REPAIRTRACK_*` environment variables) with zero code changes between environments.

---

## 1. Configuration Resolution Order (`app/db.php`)

Every runtime route and CLI tool reads configuration exclusively through `databaseConfig()`:

1. If `config/config.php` exists, its array is loaded as the base layer (ideal for local XAMPP/WAMP development).
2. Any defined `REPAIRTRACK_*` environment variables cleanly override matching keys (ideal for Render, Railway, Fly.io, Cloud Run, Docker, or Linux VPS deployments without mounting `config/config.php`).
3. If neither `config/config.php` nor any `REPAIRTRACK_*` variable is set, the application fails closed with an explicit configuration error.

See [.env.example](../.env.example) for the complete list of supported environment variables.

---

## 2. Offline / Local XAMPP Setup

1. Keep `config/config.php` local and Git-ignored (copied from `config/config.example.php`).
2. Create private local evidence folders **outside `htdocs`** (for example `C:/repairtrack-private/intake` and `C:/repairtrack-private/inventory-evidence`) and grant PHP write access.
3. Generate a stable 64-hex-character HMAC key:
   ```bash
   php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
   ```
4. For a fresh operational database, import `database/schema.sql` (`56` InnoDB tables) using a dedicated setup account. For an isolated local demo walkthrough, seed only `repairtrack_demo` via `php tools/seed.php`.

---

## 3. Cloud / Container Deployment (`Dockerfile`)

The root `Dockerfile` packages RepairTrack on `php:8.3-apache` with:
- `pdo_mysql`, `gd`, `ca-certificates`, `mod_rewrite`, and `mod_headers`
- Hardened production PHP defaults (`display_errors=Off`, `expose_php=Off`, `session.cookie_httponly=1`, UTC timezone)
- `.htaccess` defense-in-depth denying HTTP access to `app/`, `config/`, `database/`, `docs/`, `tests/`, `tools/`, `views/`, `storage/`, `Dockerfile`, and dotfiles
- Private evidence folders pre-created outside `/var/www/html` at `/var/lib/repairtrack/intake` and `/var/lib/repairtrack/inventory-evidence`
- Dynamic `$PORT` binding for PaaS hosts (Render, Railway, Cloud Run, Fly.io)

### Step-by-step cloud launch

1. **Provision MySQL 8.0.16+ (or MariaDB 10.4+)** on your managed database host (e.g., TiDB Cloud, Aiven, Railway MySQL, or AWS RDS).
   - Enable TLS and configure `REPAIRTRACK_DB_SSL_CA=/etc/ssl/certs/ca-certificates.crt` and `REPAIRTRACK_DB_SSL_VERIFY=1`.
   - Provision separate runtime (`repairtrack_app` — table-level DML, `audit_events` `SELECT`/`INSERT` only) and CLI migration (`repairtrack_migrator`) accounts per [02_DATABASE_AND_MIGRATIONS.md](02_DATABASE_AND_MIGRATIONS.md).
2. **Initialize the v2 56-table schema** once using `database/schema.sql`, then verify:
   ```bash
   php tools/migrate.php --status
   ```
   Expected output: `Database is up to date. No changes needed.`
3. **Mount persistent storage** at `/var/lib/repairtrack` (with writable `intake/` and `inventory-evidence/` subdirectories owned by `www-data`, mode `0700`) so customer photos, signatures, and stock evidence survive container restarts and redeploys.
4. **Set required environment variables** in your host dashboard (see `.env.example`):
   - `REPAIRTRACK_DB_HOST`, `REPAIRTRACK_DB_PORT`, `REPAIRTRACK_DB_NAME`, `REPAIRTRACK_DB_USER`, `REPAIRTRACK_DB_PASSWORD`, `REPAIRTRACK_DB_SSL_CA`
   - `REPAIRTRACK_APP_URL=https://your-domain.example.com`
   - `REPAIRTRACK_FORCE_SECURE_COOKIES=1` *(mandatory behind HTTPS load balancers / reverse proxies)*
   - `REPAIRTRACK_INTAKE_HMAC_KEY=<64-hex-char secret>`
   - `REPAIRTRACK_MAIL_FROM`, `REPAIRTRACK_MAIL_HOST`, `REPAIRTRACK_MAIL_PORT`, `REPAIRTRACK_MAIL_USERNAME`, `REPAIRTRACK_MAIL_PASSWORD`, `REPAIRTRACK_MAIL_ENCRYPTION=tls`
5. **Create your first Super Admin account** via your database bootstrap procedure or CLI setup tool, then log in at `https://your-domain.example.com/admin/login.php` and configure **Shop settings** (`admin/settings.php`) for your shop name, branding, intake terms, and device catalog.
6. **Schedule the transactional email queue worker** (every 1–5 minutes via host cron or background worker):
   ```bash
   php tools/process_mail_queue.php
   ```
7. **PDF Evidence Scanning (Optional / Recommended):** Install ClamAV (`clamscan`) in your deployment image/sidecar if staff upload PDF stock-transfer evidence; otherwise RepairTrack fails closed on PDF uploads while still accepting JPEG/PNG evidence.

---

## 4. Pre-Launch Verification Checklist

- [ ] `https://<domain>/admin/login.php` loads over HTTPS with `Secure`, `HttpOnly`, `SameSite=Lax` session cookie.
- [ ] Direct HTTP requests to `/app/db.php`, `/config/config.php`, `/database/schema.sql`, `/.env`, and `/Dockerfile` all return `403`.
- [ ] `php tools/migrate.php --status` confirms zero pending migrations on the target database.
- [ ] Persistent volume at `/var/lib/repairtrack` preserves uploaded test intake photos across a container restart.
- [ ] Shop name, support contact, active intake terms, and estimate validity days are configured in **Shop settings** (`admin/settings.php`).
- [ ] Automated encrypted daily database + `/var/lib/repairtrack` backups are scheduled and test-restored to an isolated target.
