# Free Online Deployment Guide — RepairTrack

RepairTrack separates **Offline (XAMPP)** and **Online (Production)** configuration cleanly:
- **Offline (XAMPP / localhost):** Uses `config/config.offline.php` (or `config/config.php`). Quick demo login chips and demo ticket chips are enabled (`demo_mode = true`).
- **Online (Live Domain / Container):** Uses `config/config.online.php` + environment variables (`APP_ENV=online`). Demo shortcuts are **strictly disabled**, reverse-proxy HTTPS cookies (`X-Forwarded-Proto`) are honored, `storage/qrcodes/` & `storage/logs/` are kept outside the web root, and PHP errors log to `storage/logs/app.log`.

---

## Why Docker Container Hosting (Render / Koyeb) > InfinityFree
Free shared PHP hosts like **InfinityFree** enforce a 10 MB per-file limit (blocking `public/assets/media/login-bg.mp4` at ~17.9 MB) and restrict outbound SMTP/TextBee calls.
Instead, deploy RepairTrack free using:
1. **App Host (Free Tier):** **Render** (`render.yaml` + `Dockerfile` included) or **Koyeb** — serves Apache + PHP 8.2 (with `pdo_mysql`, `gd` PNG QR support, `mbstring`, `mod_rewrite`) + `login-bg.mp4` + `https://` cleanly with zero file-size caps.
2. **MySQL Database (Free Tier):** **TiDB Cloud Serverless** (MySQL 8 compatible) or **Aiven Free MySQL** (both support SSL connections).

---

## Step-by-Step Deployment (Render Free + TiDB Cloud / Aiven MySQL)

### 1. Create Your Free Cloud MySQL Database
1. Create a free cluster in **TiDB Cloud** (Starter/Serverless) or **Aiven** (Free MySQL).
2. Create a database named `repairtrack`.
3. Import all **9 SQL files in this exact order** (via MySQL Workbench, DBeaver, or `mysql` CLI):
   1. `database/schema.sql`
   2. `database/seed.sql`
   3. `database/catalog.sql`
   4. `database/qr_api.sql`
   5. `database/notifications_verify.sql`
   6. `database/supplies.sql`
   7. `database/supplies_seed_models.sql`
   8. `database/staff_settings.sql`
   9. `database/password_reset.sql`

### 2. Deploy the Web App on Render (Free)
1. Push your branch (`System-Overhaul`) to GitHub.
2. On [render.com](https://render.com), click **New + → Blueprint** (or **New Web Service → Connect Repo** using `Dockerfile`).
3. Set these Environment Variables in Render (`APP_ENV=online` ensures `Helpers::config()` loads `config/config.online.php` / `config.online.example.php` and **never** reads local offline `config.php`):
   - `APP_ENV=online`
   - `APP_URL=https://<your-service>.onrender.com` *(used for QR links, e-receipt buttons, and `/staff/reset-password` email links)*
   - `FORCE_HTTPS=true`, `APP_DEBUG=false`, `ASSETS_SOURCE=cdn` *(set `local` to serve vendored assets without CDNs)*
   - `DB_HOST`, `DB_PORT`, `DB_NAME=repairtrack`, `DB_USER`, `DB_PASS`, `DB_SSL=true`, optional `DB_SSL_CA`
   - `SMTP_ENABLED=true`, `SMTP_USER`, `SMTP_PASS` (Gmail App Password for live emails & password resets)
   - `TEXTBEE_API_KEY`, `TEXTBEE_DEVICE_ID` (optional free TextBee Android gateway for live SMS)
4. Render automatically checks `GET /health` until it returns `{"status":"ok","env":"online","demo_mode":false,"assets_mode":"cdn","db":"ok"}`.

### 3. First Login & Security Checklist
- Sign in at `/staff/login` (note: offline quick-demo buttons are hidden online).
- Immediately open **User Menu → Account & Tab Settings (`/settings?tab=security`)**—or have an Admin trigger resets from **Staff (`/admin/staff`)**—to replace all default `password123` passwords with strong 8–72 character credentials!
