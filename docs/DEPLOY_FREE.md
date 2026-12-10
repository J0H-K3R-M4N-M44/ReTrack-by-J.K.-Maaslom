# Free Online Deployment Guide — RepairTrack

RepairTrack separates **Offline (XAMPP)** and **Online (Production)** configuration automatically:
- **Offline (XAMPP / localhost):** Uses `config/config.offline.php` (or `config/config.php`). Quick demo login chips and demo ticket chips are enabled (`demo_mode = true`).
- **Online (Live Domain / Container):** Uses `config/config.online.php` + environment variables (`APP_ENV=online`). Demo shortcuts are **strictly disabled**, HTTPS reverse-proxy cookies are enabled, and PHP errors log to `storage/logs/app.log`.

---

## Why Docker Container Hosting (Render / Koyeb) > InfinityFree
Free shared PHP hosts like **InfinityFree** enforce a 10 MB per-file limit (which blocks `public/assets/media/login-bg.mp4` at ~17.9 MB) and restrict outbound SMTP/API calls.
Instead, deploy RepairTrack free using:
1. **App Host (Free Tier):** **Render** (`render.yaml` + `Dockerfile` included) or **Koyeb** — serves Apache + PHP 8.2 + Composer + `login-bg.mp4` + `https://` cleanly with zero file-size caps.
2. **MySQL Database (Free Tier):** **TiDB Cloud Serverless** (MySQL 8 compatible, generous free tier) or **Aiven Free MySQL** (both free, SSL-enabled, zero credit card for TiDB Serverless).

---

## Step-by-Step Deployment (Render Free + TiDB Cloud / Aiven MySQL)

### 1. Create Your Free Cloud MySQL Database
1. Create a free cluster in **TiDB Cloud** (Starter/Serverless) or **Aiven** (Free MySQL).
2. Create a database named `repairtrack`.
3. Import the SQL files **in this exact order** (via MySQL Workbench, DBeaver, or `mysql` CLI):
   1. `database/schema.sql`
   2. `database/seed.sql`
   3. `database/catalog.sql`
   4. `database/qr_api.sql`
   5. `database/notifications_verify.sql`
   6. `database/supplies.sql`
   7. `database/supplies_seed_models.sql`
   8. `database/staff_settings.sql`

### 2. Deploy the Web App on Render (Free)
1. Push your branch (`System-Overhaul`) to GitHub.
2. On [render.com](https://render.com), click **New + → Blueprint** (or **New Web Service → Connect Repo** using `Dockerfile`).
3. Set these Environment Variables in Render:
   - `APP_ENV=online`
   - `APP_URL=https://<your-service>.onrender.com`
   - `DB_HOST`, `DB_PORT`, `DB_NAME=repairtrack`, `DB_USER`, `DB_PASS`, `DB_SSL=true`
   - `SMTP_ENABLED=true`, `SMTP_USER`, `SMTP_PASS` (Gmail App Password)
   - `TEXTBEE_API_KEY`, `TEXTBEE_DEVICE_ID` (optional for live SMS)
4. Render automatically checks `GET /health` until it returns `{"status":"ok","env":"online","demo_mode":false,"db":"ok"}`.

### 3. First Login Security Checklist
- Sign in at `/staff/login` (note: demo buttons are hidden online).
- Immediately open **User Menu → Account & Tab Settings (`/settings`)** to change all default `password123` passwords!
