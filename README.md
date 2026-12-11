# RepairTrack — Multi-Branch Device Repair Tracking System

RepairTrack is a plain-PHP 8.1+ MVC-style web application for managing multi-branch device repairs from check-in to verified release—complete with a public QR/PIN tracking portal, role-tuned dashboards, interactive Status Board, branch-scoped Parts & Supplies inventory, email/SMS alerts, and analytics.

## Tech Stack
- **Backend:** PHP 8.1+ (plain PHP, lightweight front-controller MVC)
- **Database:** MySQL 8 / MariaDB via PDO prepared statements only
- **Composer Packages:** `phpmailer/phpmailer` (SMTP HTML emails), `chillerlan/php-qrcode` (SVG/PNG QR codes)
- **Frontend:** HTML5, Bootstrap 5, Bootstrap Icons, SweetAlert2, Vanilla JavaScript (`fetch`/AJAX + client pagination + `jsQR`), Chart.js
- **Container & Deployment:** `Dockerfile` (`php:8.2-apache` + `gd`/`pdo_mysql`/`mbstring`) + `render.yaml`

---

## System Architecture & Workflow Picture

```mermaid
flowchart LR
    A["Intake (Cashier)<br/><b>Received</b>"] --> B["Diagnosis (Tech)<br/><b>Diagnosing</b>"]
    B --> C["Quote Submit<br/><b>Awaiting Admin Validation</b>"]
    C -->|Returned| B
    C -->|Approved| D["Portal Decision<br/><b>Awaiting Customer Approval</b>"]
    D -->|Denied / Expired| X1["<b>Denied - Ready for Return</b> / <b>Quote Expired</b>"]
    D -->|Approved| E["Bench Work (Tech)<br/><b>In Repair</b> &harr; <b>Waiting for Parts</b>"]
    E -->|Unrepairable| X2["<b>Unrepairable - Ready for Return</b>"]
    E -->|Finish Receipt| F["Cashier Check &amp; Billing<br/><b>Repaired - For Validation</b>"]
    F -->|Pickup Paid| G["<b>Ready for Pickup</b>"]
    F -->|Delivery Paid| H["<b>Out for Delivery</b>"]
    G --> Z["PIN/ID Verify<br/><b>Released</b>"]
    H --> Z
    X1 --> Z
    X2 --> Z
```

### Role & Module Map
| Area | Route(s) | Who Uses It | Key Capabilities |
|---|---|---|---|
| **Landing & Tracker** | `/`, `/track`, `/portal/ticket` | Customer (no account) | Darkened `login-bg.mp4` stage, hover FAQs, 5-char HEX Code + 4-digit PIN (5-attempt lockout), quote upgrade toggles, revision history, 5s chat |
| **Role Playbook & Errors** | `/guide`, `404` | Public / Staff | Zero-scroll split-screen playbook matching the login aesthetic; standalone 404 route recovery card |
| **Staff Auth & Recovery** | `/staff/login`, `/staff/forgot-password`, `/staff/reset-password` | All Staff | Rate-limited sign-in (`S:<hash>` key), Show/Hide password, Caps Lock detection, 30-min SHA-256 single-use email reset links |
| **Cash Desk** | `/cashier`, `/cashier/intake`, `/cashier/slip/{id}`, `/cashier/ticket/{id}` | Cashier (+ Admin oversight) | Returning-customer lookup, catalog + *"Save 'Other' to catalog"*, receipt vs quote + catalog variance, payment, courier dispatch, PIN release, aging badges (`14d` / `30d+`) |
| **Technician Bench** | `/technician`, `/technician/ticket/{id}` | Technician (+ Admin oversight) | Diagnosis start, model-matched branch parts picker, missing-part requests, `repair_started_at` stamp, quote history, final receipt consumption |
| **Interactive Board** | `/board` | Admin, Cashier, Technician | Clickable stage rail, `←`/`→` keyboard switch, drag-and-drop with 120s same-user Undo guard, slide-over drawer, `Ctrl+K` palette (`Scan QR`) |
| **Supplies & Procurement** | `/supplies` | Admin, Cashier, Technician | Branch stock catalog, part reservations/consumption, Tech part requests, Admin restock invoicing & stock ledger |
| **Catalog Management** | `/catalog` | Admin, Cashier, Technician | Device Types, Brands, Models, and Common Issues combobox data |
| **Admin Suite** | `/admin`, `/admin/quotes`, `/admin/releases`, `/admin/invoices`, `/admin/branches`, `/admin/staff`, `/admin/audit` | Admin | Multi-branch KPIs/charts (`BranchSwitcher` preserves current page), quote approval + revision history, handler assignment, CSV export, staff password resets, audit/email/SMS/QR logs |
| **Account & Tab Settings** | `/settings` (+ TopBar Quick Modal) | All Staff | Rename profile, verify contacts, 8–72 char password update, 5 UI themes (`Slate`, `Linen`, `Tide`, `Ember`, `Forest`), customize/hide/reorder TopBar tabs |

---

## Folder Structure
```text
RepairTrack/
├── composer.json
├── Dockerfile & render.yaml        (Container deployment presets)
├── docs/
│   └── DEPLOY_FREE.md              (Render + TiDB/Aiven free cloud guide)
├── config/
│   ├── config.offline.example.php  (Local XAMPP preset + offline demo mode)
│   ├── config.online.example.php   (Production deployment preset + env vars)
│   ├── config.example.php
│   └── config.php                  (Untracked runtime config)
├── app/
│   ├── core/          (ApiResponse, Auth, Csrf, Database, Helpers, Router, View)
│   ├── controllers/   (Admin, Auth, Board, Cashier, Catalog, Chat, Customer,
│   │                   Guide, NotificationApi, QrApi, Settings, Supply, Technician)
│   ├── models/        (Branch, Catalog, Invoice, Quote, Receipt, Supply, Ticket, User)
│   ├── services/      (AuditLogger, CodeGenerator, ContactValidator,
│   │                   ContactVerificationService, NotificationService,
│   │                   PasswordResetService, QrService, QuoteExpiryService, SupplyService)
│   └── views/         (auth, cashier, technician, admin, customer, shared, components, layouts, emails)
├── public/
│   ├── index.php      (Front controller & route table)
│   ├── .htaccess
│   ├── assets/css/    (app, auth-stage, board, guide, swal-theme, themes, topbar)
│   ├── assets/js/     (alerts, board, chat, intake-catalog, paginate, qr-scanner, topbar, verify-contact)
│   ├── assets/img/    (hero-workshop.jpg, services-repair.jpg, admin-repair-illustration.jpg)
│   ├── assets/media/  (login-bg.mp4)
│   ├── uploads/       (Intake photos, max 2MB, JPG/PNG/WEBP)
│   └── qrcodes/       (Legacy fallback directory)
├── storage/
│   ├── logs/          (Production error log: app.log)
│   └── qrcodes/       (Private email-attachment QR cache outside public web root)
├── database/
│   ├── schema.sql
│   ├── seed.sql
│   ├── catalog.sql
│   ├── qr_api.sql
│   ├── notifications_verify.sql
│   ├── supplies.sql
│   ├── supplies_seed_models.sql
│   ├── staff_settings.sql
│   └── password_reset.sql
├── cron/
│   ├── check_quote_expiry.php
│   └── test_notifications.php
└── README.md
```

---

## Setup Instructions (XAMPP / Laragon)

### 1. Place Project & Install Dependencies
Place the project folder at `C:\xampp\htdocs\RepairTrack` and run:
```bash
cd C:\xampp\htdocs\RepairTrack
composer install
```
> **Tip for PNG QR Codes:** In `C:\xampp\php\php.ini`, uncomment `extension=gd` and restart Apache. If GD is disabled locally, `QrService` automatically renders clean SVG QR codes instead (and `Dockerfile` enables `gd` automatically in cloud deployments).

### 2. Import Database Schema & Migrations
Start **Apache** and **MySQL** in the XAMPP Control Panel, then import the **9 SQL files** in order:
```bash
C:\xampp\mysql\bin\mysql.exe -u root < database/schema.sql
C:\xampp\mysql\bin\mysql.exe -u root < database/seed.sql
C:\xampp\mysql\bin\mysql.exe -u root < database/catalog.sql
C:\xampp\mysql\bin\mysql.exe -u root < database/qr_api.sql
C:\xampp\mysql\bin\mysql.exe -u root < database/notifications_verify.sql
C:\xampp\mysql\bin\mysql.exe -u root < database/supplies.sql
C:\xampp\mysql\bin\mysql.exe -u root < database/supplies_seed_models.sql
C:\xampp\mysql\bin\mysql.exe -u root < database/staff_settings.sql
C:\xampp\mysql\bin\mysql.exe -u root < database/password_reset.sql
```

### 3. Configure `config/config.php` (Offline vs. Online)
- **Local Demo (XAMPP):** Copy `config/config.offline.example.php` to `config/config.php`. Sets `app.env = 'offline'`, enables one-click demo chips on `/` and `/staff/login`, and uses local MySQL `repairtrack`.
- **Online Hosting:** See [docs/DEPLOY_FREE.md](docs/DEPLOY_FREE.md). Copy `config/config.online.example.php` (or set env vars with `APP_ENV=online`), disabling demo shortcuts and exposing `/health`.
- **Email & SMS Transports:** Configure Gmail SMTP App Password for real PHPMailer HTML emails (`notifications_log`) and **TextBee** (`textbee.dev` API key + device ID) for real Android-gateway SMS (`sms_logs`). *(When disabled, notifications log cleanly in the database without blocking workflows. Note: TextBee replaced the earlier Semaphore draft; external third-party Bearer API keys remain an optional future extension.)*

### 4. Schedule Quote Expiry Cron (Windows Task Scheduler)
Run every hour using:
```text
Program:   C:\xampp\php\php.exe
Arguments: C:\xampp\htdocs\RepairTrack\cron\check_quote_expiry.php
```
Admins can also click **Run Expiry Check** on `/admin` (also reporting devices exceeding the 30-day unclaimed threshold without auto-modifying statuses).

---

## Security & Integrity Architecture

- **Prepared Statements & XSS / CSV Formula Escaping:** Every DB query uses PDO prepared statements; PHP HTML views escape output via `Helpers::e()`, dynamic Supplies invoice JS escapes DOM strings via `escHtml()`, and CSV exports sanitize formula prefixes via `Helpers::csvCell()`.
- **CSRF & Safe Redirects:** All `POST` requests pass through `Csrf::requireValid()` / `Csrf::verifyOrFail()`, with `Csrf::safeRedirectTarget()` validating same-origin `HTTP_REFERER`.
- **Rate Limiting & Hygiene:** Both Customer Portal logins (`5-char` ticket code) and Staff Sign-Ins (`S:<hash>` prefix) lock out for **15 minutes after 5 failed attempts** per IP. `cron/check_quote_expiry.php` uses an exclusive non-blocking `flock` lock and prunes expired rate/reset rows.
- **Workflow, Board & Release Guards:** Server-side preconditions block out-of-order diagnosis, quote approvals, repair start/finish, receipt validation, payment recording, courier dispatch, and unpaid/non-returnable releases—both on direct forms and `/board` drag-and-drop transitions (`BoardController::allowedTransitionsFor()`). Staff notifications, release handlers, QR APIs, and `undo=1` board reverts (120s same-user window with downstream artifact checks) enforce strict role + branch scoping.
- **Private QR Cache & Upload Hardening:** Newly generated email attachment QR files write to `storage/qrcodes/` outside `public/` while UI slips stream via authenticated `/api/v1/tickets/{code}/qr`; `public/uploads/.htaccess` disables directory indexes and script execution.

## Automated Regression Tests
Run syntax lint + the self-restoring regression test suite against your configured MySQL database:
```bash
composer test
# or directly:
C:\xampp\php\php.exe tests/run_all.php
```

---

## Default Login Credentials

All seeded staff accounts use password: **`password123`**

| Role | Name | Email | Branch |
|---|---|---|---|
| **Admin** | Alex Rivera | `admin@repairtrack.local` | All Branches |
| **Cashier** | Maria Santos | `cashier.mnl@repairtrack.local` | Manila Main Branch (`MNL-01`) |
| **Cashier** | Carlo Mendoza | `cashier.ceb@repairtrack.local` | Cebu City Branch (`CEB-02`) |
| **Technician** | Juan Dela Cruz | `tech1.mnl@repairtrack.local` | Manila Main Branch (`MNL-01`) |
| **Technician** | Paolo Reyes | `tech2.mnl@repairtrack.local` | Manila Main Branch (`MNL-01`) |
| **Technician** | Liza Bautista | `tech1.ceb@repairtrack.local` | Cebu City Branch (`CEB-02`) |

### Sample Customer Portal Tickets (No Account Required)
- **Awaiting Customer Approval (with Optional Upgrade):** Code `D9A1F` · PIN `4504`
- **In Repair (with Progress Notes & Chat):** Code `E2B6C` · PIN `4505`
- **Ready for Pickup:** Code `5E4C1` · PIN `4511`
- **QR Pre-fill Demo:** `http://localhost/RepairTrack/public/track?code=D9A1F`

---

## End-to-End Demo Walkthrough (Intake → Release)

1. **Phase 1 — Intake (Cashier):** Log in as `cashier.mnl@repairtrack.local`, open **New Intake**, search returning customers or fill details, pick Device Type → Brand → Model & Issue, assign **Juan Dela Cruz**, and save to print the QR intake slip (`/cashier/slip/{id}`).
2. **Phase 2 — Diagnosis & Quote (Technician):** Log in as `tech1.mnl@repairtrack.local`, click **Start Diagnosis** (`Diagnosing`), pick compatible branch parts, add an **Optional** `Upgrade`, and submit for Admin validation (`Awaiting Admin Validation`).
3. **Phase 3 — Validation & Customer Approval:** As Admin (`/admin/quotes`), approve (or return with remarks to demo **Previous Quote Versions** history). Open `/` as customer with Ticket Code + PIN, toggle optional upgrades, click **Approve Quote**, and test the 5-second live chat.
4. **Phase 4 — Repair & Final Receipt (Technician):** Click **Start Repair** (`repair_started_at` stamped), post progress notes, submit final receipt (`Repaired - For Validation` — reserves convert to consumed stock).
5. **Phase 5 — Reconciliation, Billing, Release & Analytics:** As Cashier, inspect Quote vs Receipt + Catalog Price comparison, validate receipt, record payment (`Ready for Pickup`), verify Code + PIN at **Release Device** (`Released` + email e-receipt), then showcase `/board`, `/supplies`, and `/admin` (branch switcher, charts, CSV export, and audit logs).
