# RepairTrack — Multi-Branch Device Repair Tracking System

RepairTrack is a clean, secure, plain-PHP 8.1+ MVC-style web application for managing multi-branch device repairs from intake to release.

## Tech Stack
- **Backend:** PHP 8.1+ (plain PHP, lightweight MVC front-controller)
- **Database:** MySQL 8 / MariaDB via PDO prepared statements only
- **Composer Packages:** `phpmailer/phpmailer` (SMTP HTML emails), `chillerlan/php-qrcode` (QR codes)
- **Frontend:** HTML5, Bootstrap 5, Vanilla JavaScript (`fetch`/AJAX), Chart.js

## Folder Structure
```
RepairTrack/
├── composer.json
├── config/
│   └── config.php
├── app/
│   ├── core/          (Database, Router, Auth, Csrf, Helpers, View)
│   ├── controllers/   (Auth, Customer, Chat, Cashier, Technician, Board, Admin)
│   ├── models/        (Ticket, Quote, Receipt, Invoice, Branch, User)
│   ├── services/      (CodeGenerator, QrService, NotificationService, AuditLogger, QuoteExpiryService)
│   └── views/         (layouts, auth, customer, cashier, technician, admin, shared, emails)
├── public/
│   ├── index.php      (Front controller)
│   ├── .htaccess
│   ├── assets/css/app.css
│   ├── assets/js/chat.js
│   ├── uploads/       (Intake photos, max 2MB, JPG/PNG/WEBP)
│   └── qrcodes/       (Generated QR code images)
├── database/
│   ├── schema.sql
│   └── seed.sql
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
```

### 3. Configure `config/config.php`
Copy `config/config.example.php` to `config/config.php` and verify:
- **`app.url`**: `http://localhost/RepairTrack/public` (used for QR links & email buttons)
- **`db`**: `host => 127.0.0.1`, `name => repairtrack`, `user => root`, `pass => ''`
- **`smtp`**: Set `'enabled' => true` and enter your SMTP host/port/username/password (e.g., Mailtrap, Gmail App Password, or Brevo). When `'enabled' => false`, emails are safely logged in `notifications_log` without errors.

### 4. Open in Browser
Visit:
- **Customer Portal (Public Homepage):** `http://localhost/RepairTrack/public/`
- **Staff Login:** `http://localhost/RepairTrack/public/staff/login`

### 5. Optional: Schedule Quote Expiry Cron (Windows Task Scheduler)
Run every hour using:
```text
Program:   C:\xampp\php\php.exe
Arguments: C:\xampp\htdocs\RepairTrack\cron\check_quote_expiry.php
```
For live demos, Admin can also click **Run Expiry Check** directly on the Admin Dashboard.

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
   - Click **New Intake**, fill in customer details (e.g., contact `09179998877` → Portal PIN will be `8877`), device details, select **Walk-in** (or **Mail-in** to show courier fields & photo upload), and assign **Juan Dela Cruz**.
   - Click **Create Ticket & Generate Slip**. Note the generated 5-char HEX **Ticket Code**, **PIN (`8877`)**, and **QR Code** on the printable slip.

2. **Phase 2 — Diagnosis & Quote (Technician)**
   - Log in as `tech1.mnl@repairtrack.local` / `password123`.
   - Open the newly assigned ticket from **My Bench**, click **Start Diagnosis** (`Diagnosing`).
   - Build a quote with at least one Required item (e.g., `Part`, `Labor`) and one **Optional** item (`Upgrade`). Click **Submit Quote for Admin Validation** (`Awaiting Admin Validation`).

3. **Phase 3 — Admin Validation & Customer Approval**
   - Log in as `admin@repairtrack.local` / `password123` → go to **Quotes** → click **Approve & Notify Customer** (`Awaiting Customer Approval`).
   - Open an incognito window (or log out) and visit `/public/` (or scan the QR URL `/track?code=XXXXX`).
   - Enter the **Ticket Code + PIN (`8877`)**. (Optionally demo the 5-attempt lockout on a fake PIN!)
   - Toggle the **Optional Upgrade** checkbox to see the live total update, then click **Approve Quote**.
   - Send a message in the **Chat with Technician** box (polls every 5 seconds).

4. **Phase 4 — Repair & Final Receipt (Technician)**
   - Back as `tech1.mnl@repairtrack.local`, open the ticket, reply in the live chat, and click **Start Repair** (records `repair_started_at` timestamp, status = `In Repair`).
   - Post a customer-visible **Progress Note**, optionally toggle **Waiting for Parts ↔ In Repair**.
   - Under **Finish Repair & Submit Final Receipt**, adjust or add an item (e.g., add a ₱200 seal to demonstrate Cashier mismatch highlighting), and click **Mark Repaired & Submit Receipt** (`Repaired - For Validation`).

5. **Phase 5 — Validation, Billing, Release & Analytics**
   - Log in as `cashier.mnl@repairtrack.local`, search the Ticket Code on the **Cash Desk**, and open it.
   - Review the **Receipt vs Approved Quote Comparison** (mismatch highlighted in yellow/red) and click **Validate Technician Receipt**.
   - Record **Invoice & Payment** (e.g., GCash + reference no.) → status moves to `Ready for Pickup`.
   - (Optional) As Admin under **Releases**, assign a release handler or release personally.
   - Under **Release Device**, enter the **Ticket Code + Portal PIN** and click **Confirm Release & Send E-Receipt** (`Released`).
   - Finally, open **Status Board** and **Admin Dashboard** to showcase KPI cards, Chart.js hover tooltips (₱ currency & dates), **Finances CSV export**, and **Audit / Email / SMS Logs**.
