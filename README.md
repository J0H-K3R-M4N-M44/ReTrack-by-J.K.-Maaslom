# RepairTrack — Multi-Branch Device Repair Tracking System

RepairTrack is a plain-PHP 8.1+ MVC-style web application for managing multi-branch device repairs from intake to release, featuring a customer tracking portal, live status board, parts & supplies inventory, staff customization settings, and dual email/SMS notifications.

## Tech Stack
- **Backend:** PHP 8.1+ (plain PHP, lightweight MVC front-controller)
- **Database:** MySQL 8 / MariaDB via PDO prepared statements only
- **Composer Packages:** `phpmailer/phpmailer` (SMTP HTML emails), `chillerlan/php-qrcode` (QR codes)
- **Frontend:** HTML5, Bootstrap 5, Bootstrap Icons, SweetAlert2, Vanilla JavaScript (`fetch`/AJAX + client pagination), Chart.js

## Folder Structure
```text
RepairTrack/
├── composer.json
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
│   ├── assets/css/    (app.css, topbar.css, themes.css, swal-theme.css, guide.css)
│   ├── assets/js/     (alerts.js, board.js, chat.js, intake-catalog.js, paginate.js,
│   │                   qr-scanner.js, topbar.js, verify-contact.js)
│   ├── assets/img/    (hero-workshop.jpg, services-repair.jpg)
│   ├── assets/media/  (login-bg.mp4)
│   ├── uploads/       (Intake photos, max 2MB, JPG/PNG/WEBP)
│   └── qrcodes/       (Generated QR code images)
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
│   └── check_quote_expiry.php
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
> **Tip for PNG QR Codes:** In `C:\xampp\php\php.ini`, uncomment `extension=gd` and restart Apache. (If GD is disabled, RepairTrack automatically falls back to SVG QR codes.)

### 2. Import Database Schema & Migrations
Start **Apache** and **MySQL** in the XAMPP Control Panel, then import the SQL files in order:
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
- **Local Demo (XAMPP):** Copy `config/config.offline.example.php` to `config/config.php`. Sets `app.env = 'offline'`, `app.url = 'http://localhost/RepairTrack/public'`, enables one-click demo credential chips on `/` and `/staff/login`, and uses local MySQL `repairtrack`.
- **Online Hosting:** Copy `config/config.online.example.php` to `config/config.php` (or set environment variables). Sets `app.env = 'online'`, disables demo autofill chips, suppresses browser PHP error display (logging to `storage/logs/app.log`), and enables the `/health` JSON check endpoint.
- **SMTP & SMS (Free Tiers):** Enable `smtp` with Gmail SMTP App Password for real HTML emails (`notifications_log`), and optionally configure TextBee API settings for SMS delivery (`sms_logs`). When disabled, notifications still record safely in the database logs.

### 4. Open in Browser
Visit:
- **Customer Portal (Public Homepage):** `http://localhost/RepairTrack/public/`
- **Portal Guide:** `http://localhost/RepairTrack/public/guide`
- **Staff Login:** `http://localhost/RepairTrack/public/staff/login`
- **Staff Self-Service Password Reset:** `http://localhost/RepairTrack/public/staff/forgot-password`

### 5. Optional: Schedule Quote Expiry Cron (Windows Task Scheduler)
Run every hour using:
```text
Program:   C:\xampp\php\php.exe
Arguments: C:\xampp\htdocs\RepairTrack\cron\check_quote_expiry.php
```
For live demos, Admin can also click **Run Expiry Check** directly on the Admin Dashboard.

---

## Key Features & Operational Workflows

- **Customer Tracking Portal (`/` & `/portal/ticket`):** Standalone glassmorphic landing page with Ticket Code + 4-digit PIN authentication, 5-attempt/15-minute lockout, QR pre-fill (`/track?code=XXXXX` & `/q/{token}`), itemized quote upgrade toggles, live 5-second technician chat polling, progress notes, and release method selector (`Pickup` vs `Delivery`).
- **Intake Catalog & Supplies Inventory (`/catalog`, `/supplies`):** Staff-managed Device Types, Brands, Models, and Common Issues with "Others" fallback; branch-scoped spare parts inventory filtered by device model compatibility on technician quotes/receipts, plus part-request and supplier restock invoicing (`Admin` / `Technician` / `Cashier`).
- **Interactive Status Board (`/board`):** Role-filtered Kanban pipeline (clickable horizontal stage rail + keyboard `←`/`→` switching) and paginated Table/List modes with drag-and-drop stage transitions and 120-second same-user Undo protection.
- **Staff Settings & Personalization (`/settings`):** Rename display name, verify contact details, change password (8–72 chars), choose UI themes (`Slate`, `Linen`, `Tide`, `Ember`, `Forest`), accent colors, density, pagination size, and customize/hide/reorder TopBar tabs.
- **Password Recovery (`/staff/forgot-password` & `/admin/staff`):** Self-service email reset links (30-min SHA-256 single-use tokens, 60s cooldown, anti-enumeration) and Admin-issued one-time reset links with optional manual fallback modal when SMTP is in log mode.

## Security & Integrity Architecture

- **Prepared Statements & XSS Escaping:** Every query uses PDO prepared statements; all HTML outputs use `Helpers::e()` and dynamic JS invoice rows escape values cleanly (`escHtml()`).
- **CSRF & Safe Redirects:** Global `POST` verification via `Csrf::requireValid()` / `Csrf::verifyOrFail()` with same-origin `HTTP_REFERER` sanitization (`Csrf::safeRedirectTarget()`).
- **Brute-Force Rate Limiting:** Both Customer Portal (`ticket_code`) and Staff Login (`S:<hash>` prefix) share the `login_attempts` 5-attempt / 15-minute per-IP lockout.
- **Role, Branch & Workflow Preconditions:** Server-side checks enforce current ticket/quote/invoice state on diagnosis, quote submission/validation, repair start/finish, receipt validation, payment recording, courier dispatch, release (`Paid` gate + `verify_code`/`portal_pin` or ID note), release handler branch scoping, and cross-branch notification isolation.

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

Follow this 5-minute script to present the full lifecycle of a single repair ticket:

1. **Phase 1 — Intake (Cashier)**
   - Log in as `cashier.mnl@repairtrack.local` / `password123`.
   - Click **New Intake**, fill in customer details (e.g., contact `09179998877` → Portal PIN will be `8877`), device details via the Brand/Model catalog, select **Walk-in** (or **Mail-in** to show courier fields & photo upload), and assign **Juan Dela Cruz**.
   - Click **Create Ticket & Generate Slip**. Note the generated 5-char HEX **Ticket Code**, **PIN (`8877`)**, and **QR Code** on the printable slip.

2. **Phase 2 — Diagnosis & Quote (Technician)**
   - Log in as `tech1.mnl@repairtrack.local` / `password123`.
   - Open the newly assigned ticket from **My Bench**, click **Start Diagnosis** (`Diagnosing`).
   - Build a quote using compatible in-stock branch parts (plus Labor and at least one **Optional** `Upgrade`), or request a missing part if stock is out. Click **Submit Quote for Admin Validation** (`Awaiting Admin Validation`).

3. **Phase 3 — Admin Validation & Customer Approval**
   - Log in as `admin@repairtrack.local` / `password123` → go to **Quotes** → click **Approve & Notify Customer** (`Awaiting Customer Approval`).
   - Open an incognito window (or log out) and visit `/public/` (or scan the QR URL `/track?code=XXXXX`).
   - Enter the **Ticket Code + PIN (`8877`)**. (Optionally demo the 5-attempt lockout on a fake PIN!)
   - Toggle the **Optional Upgrade** checkbox to see the live total update, then click **Approve Quote**.
   - Send a message in the **Chat with Technician** box (polls every 5 seconds).

4. **Phase 4 — Repair & Final Receipt (Technician)**
   - Back as `tech1.mnl@repairtrack.local`, open the ticket, reply in the live chat, and click **Start Repair** (records `repair_started_at` timestamp, status = `In Repair`).
   - Post a customer-visible **Progress Note**, optionally toggle **Waiting for Parts ↔ In Repair**.
   - Under **Finish Repair & Submit Final Receipt**, confirm/adjust actual items used (consumes reserved branch stock cleanly) and click **Mark Repaired & Submit Receipt** (`Repaired - For Validation`).

5. **Phase 5 — Validation, Billing, Release & Analytics**
   - Log in as `cashier.mnl@repairtrack.local`, search the Ticket Code on the **Cash Desk**, and open it.
   - Review the **Receipt vs Approved Quote Comparison** (any mismatch is highlighted) and click **Validate Technician Receipt**.
   - Record **Invoice & Payment** (e.g., GCash + reference no.) → status moves to `Ready for Pickup`.
   - (Optional) As Admin under **Releases**, assign a same-branch release handler or release personally.
   - Under **Release Device**, enter the **Ticket Code + Portal PIN** and click **Confirm Release & Send E-Receipt** (`Released`).
   - Finally, open **Status Board**, **Supplies**, and **Admin Dashboard** to showcase KPI cards, Chart.js hover tooltips (₱ currency & dates), **Finances CSV export**, and **Audit / Email / SMS Logs**.
