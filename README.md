# RepairTrack — Multi-Branch Device Repair Tracking System

RepairTrack is a plain-PHP 8.2+ MVC-style web application for managing multi-branch device repairs from check-in to verified release—complete with a public QR/PIN tracking portal, role-tuned dashboards, interactive Status Board, branch-scoped Parts & Supplies inventory, email/SMS alerts, and analytics.

## 24-table edition

For an **existing installation**, read [Migration and rollback](docs/MIGRATION.md) before changing anything. The fresh setup below resets data. Run it only on a blank demo database. Select the repairtrack database when importing event_tables.sql. This edition uses 24 InnoDB tables and six filtered views. Run `php tests/event_storage.php` on the seeded offline demo to check the new storage.

## Local interface

The browser loads its styles, icons, fonts, charts, alerts and QR reader from the local server. Use PHP 8.2+ with PDO MySQL and mbstring. A running application server and database are required. Real email and SMS still require their providers. For the same 24-table edition, no SQL changes are needed. Keep your current configuration, database, uploads and storage directories.

Phones and reduced-motion browsers use a static background. The Status Board checks every 30 seconds while visible. It sends hashes for groups of 20 tickets and receives changed groups. Beyond 2,560 tickets it uses full responses. The server still reads the branch list. Admin summary results last up to 15 seconds per session and branch. Add refresh=1 to the dashboard query to bypass reuse.

On PHP-FPM, configured remote ticket notifications run after the response in the same worker. On Apache module PHP and local CLI they run synchronously. A failed API connection or DNS lookup gets one retry. Timeouts and SMTP sends are never replayed automatically. There is no persistent queue. Interrupted work can be lost.

Run `php tests/board_feed.php` without a database to check incremental responses. See docs/VERIFICATION.md for other tests.

## Fusion workspace: guided walkthroughs and defense materials

This package continues the completed Board and Supplies edition. **Help & Guide** opens a role-aware reference hub. On supported pages, **Start page tour** explains the controls already available to the signed-in role. Tours support keyboard navigation, pause/resume, restart, completion and replay. They leave business actions to the user: no ticket decisions, payments, stock changes, form submissions or account-preference saves occur during a tour.

Staff progress stays in this browser under the staff account and role; customer progress lasts for the browser session. Tour progress contains only guide/step identifiers and completion state. The guide remains readable without JavaScript. Choosing a role in the public guide changes the educational content; it does not grant access to that role's workspace.

The package includes a [defense guide](docs/FUSION_DEFENSE_GUIDE.md) and a [demonstration runbook](docs/FUSION_DEMO_RUNBOOK.md) with a seeded main path, timing, role handoffs, fallback presentation and source references. Read the [walkthrough milestone handoff](docs/FUSION_WALKTHROUGHS_DEFENSE.md) for page coverage and current verification evidence.

Existing Fusion/24-table installations need **no new SQL migration or dependency** for this milestone. Preserve configuration, database, uploads and storage when applying the updated files, then refresh the browser. All documented Fusion feature milestones are now implemented. Native MySQL acceptance, a rehearsal using a disposable demo database and deployment preparation remain follow-up work; the local browser checks do not establish database concurrency or production readiness.

## Fusion workspace: Board and Supplies

This package continues the completed Cashier and Technician Workflows edition. The **Status board** now exposes search, branch/device filters, Board/Table/Compact views, sort and page size, manual refresh, pause, and browser fullscreen. Incremental updates retain the last valid view on failure, ignore stale responses, and preserve keyboard focus. Board Undo is tied to the exact successful board move and rejects later workflow changes.

**Supplies & parts** now has a role-aware summary, explicit Available / On hand / Reserved stock, branch-aware filters, responsive records, and clearer catalog, adjustment, request, and receiving dialogs. Receiving retains correct part/request references and validates whole quantities, dates, costs, and complete request fulfillment. Stock writes and audits commit together; repeated submissions of the same stock form do not write twice.

Existing Fusion/24-table installations need **no new SQL migration** for this milestone. Preserve configuration, database, uploads, and storage, then refresh open staff pages. See [Board and Supplies handoff](docs/FUSION_BOARD_SUPPLIES.md) for behavior, verification and the required native MySQL integration gate. Guided walkthroughs and defense materials are included in the current package.

## Fusion workspace: cashier and technician workflows

This package continues the Fusion Admin Dashboard edition. **New intake** now uses four steps: customer, device and issues, arrival, and review. Back navigation retains entries, server validation restores the draft, and only the final action creates a ticket. Returning-customer selection reuses the matching record without changing its existing identity details. A serial/IMEI and the customer acknowledgment are required; Mail-in also requires a courier and tracking number.

The **Cash desk** and **My bench** queues retain server pagination and show each ticket's next action. Ticket workspaces group device details, quotes, receipts, progress, history, messages, billing, and release around the current stage. Payment amounts come from the validated final receipt or recorded diagnostic fee; existing invoices retain their charges. Repeated submissions of the same active intake or payment form are recognized within the session. Technician quotes are serialized per ticket, and reserved stock references survive in the final receipt picker.

Existing Fusion or 24-table installations require **no new database migration for this milestone**. Keep the existing configuration, database, uploads, and storage when updating the project files, then refresh open staff pages. See [the staff workflow handoff](docs/FUSION_STAFF_WORKFLOWS.md) for changes, commands, verification scope, and the required disposable-MySQL integration check. The [Fusion architecture](docs/FUSION_ARCHITECTURE.md) records completed milestones and the current roadmap.

## Fusion workspace: customizable admin dashboard

This package continues the Fusion Customer Portal edition with account-saved admin dashboard widgets. On **Overview**, select **Customize** to reorder, resize, or hide widgets, then choose **Save layout**. Drag handles, keyboard controls, and move buttons are available. Changes preview before saving; Cancel restores the saved layout, and Reset to default also requires a save. The dashboard follows the existing account theme, accent, typography, and density.

The dashboard milestone also required no database migration. Follow the fresh installation instructions below only when creating a new installation. See [the dashboard handoff](docs/FUSION_DASHBOARD.md) for its behavior, verification results, and remaining MySQL integration checks.

## Tech Stack
- **Backend:** PHP 8.2+ (plain PHP, lightweight front-controller MVC)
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
| **Landing & Tracker** | `/`, `/track`, `/portal/ticket` | Customer (no account) | Darkened `login-bg.mp4` stage, hover FAQs, 5-char HEX Code + 4-digit PIN (5-attempt lockout), quote upgrade toggles, revision history, adaptive chat polling |
| **Help, Walkthroughs & Errors** | `/guide`, supported workspace pages, `404` | Public / Staff | Role-specific reference guide, replayable page tours, and standalone 404 route recovery |
| **Staff Auth & Recovery** | `/staff/login`, `/staff/forgot-password`, `/staff/reset-password` | All Staff | Rate-limited sign-in (`S:<hash>` key), Show/Hide password, Caps Lock detection, 30-min SHA-256 single-use email reset links |
| **Cash Desk** | `/cashier`, `/cashier/intake`, `/cashier/slip/{id}`, `/cashier/ticket/{id}` | Cashier (+ Admin oversight) | Returning-customer lookup, catalog + *"Save 'Other' to catalog"*, receipt vs quote + catalog variance, payment, courier dispatch, PIN release, aging badges (`14d` / `30d+`) |
| **Technician Bench** | `/technician`, `/technician/ticket/{id}` | Technician (+ Admin oversight) | Diagnosis start, model-matched branch parts picker, missing-part requests, `repair_started_at` stamp, quote history, final receipt consumption |
| **Interactive Board** | `/board` | Admin, Cashier, Technician | Clickable stage rail, `←`/`→` keyboard switch, search, refresh/pause/fullscreen, drag-and-drop with board-issued single-use Undo, slide-over drawer, `Ctrl+K` palette (`Scan QR`) |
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
│   ├── assets/img/    (hero-workshop.webp, services-repair.webp, admin-repair-illustration.webp)
│   ├── assets/media/  (login-bg.mp4)
│   ├── uploads/       (Intake photos, max 2MB, JPG/PNG/WEBP)
│   └── qrcodes/       (Legacy fallback directory)
├── storage/
│   ├── logs/          (Production error log: app.log)
│   └── qrcodes/       (Private email-attachment QR cache outside public web root)
├── database/
│   ├── schema.sql
│   ├── event_tables.sql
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
Place the project folder at `C:\xampp\htdocs\RepairTrack`. The ZIP includes Composer dependencies. Only run this command to rebuild a missing vendor directory.
```bash
cd C:\xampp\htdocs\RepairTrack
composer install
```
> **Tip for PNG QR Codes:** In `C:\xampp\php\php.ini`, uncomment `extension=gd` and restart Apache. If GD is disabled locally, `QrService` automatically renders clean SVG QR codes instead (and `Dockerfile` enables `gd` automatically in cloud deployments).

### 2. Import Database Schema & Migrations
Start **Apache** and **MySQL** in the XAMPP Control Panel, then import the **10 SQL files** in order:
```bash
C:\xampp\mysql\bin\mysql.exe -u root < database/schema.sql
C:\xampp\mysql\bin\mysql.exe -u root repairtrack < database/event_tables.sql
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
- **Local Demo (XAMPP):** Copy `config/config.offline.example.php` to `config/config.php`. Sets `app.env = 'offline'`, enables the offline demo guidance on `/` and staff demo shortcuts on `/staff/login`, and uses local MySQL `repairtrack`.
- **Online Hosting:** See [docs/DEPLOY_FREE.md](docs/DEPLOY_FREE.md). Copy `config/config.online.example.php` (or set env vars with `APP_ENV=online`), disabling demo shortcuts and exposing `/health`.
- **Email & SMS Transports:** Configure Gmail SMTP App Password for real PHPMailer HTML emails (`rt_notifications_log`) and **TextBee** (`textbee.dev` API key + device ID) for real Android-gateway SMS (`rt_sms_logs`). *(When disabled, notifications log cleanly in the database without blocking workflows. Note: TextBee replaced the earlier Semaphore draft; external third-party Bearer API keys remain an optional future extension.)*

### 4. Finalize the 24-table setup

The ten imports create an intermediate schema. Configure the target connection and run this required command from the project directory before opening the application.

```bash
php database/optimize.php --offline-copy
```

The command consolidates the four seeded catalog tables, validates the records and installs the indexes. Existing installations follow [Migration and rollback](docs/MIGRATION.md). The [verification notes](docs/VERIFICATION.md) cover test scope and local timings.

### 4b. Optional: Whole-Dataset Deterministic Seeder (90-Day Demo Data)
For richer multi-branch analytics, 90-day Chart.js revenue curves, low-stock/out-of-stock supply alerts, multi-version quotes, and tickets across all 13 statuses (while preserving default `password123` staff logins and flagship ticket codes):
```bash
composer seed
# Or customize scale (demo | medium | large) and deterministic PRNG seed:
php database/seed_dataset.php --fresh --scale=medium --seed=20261212 --days=90
```
The seeder automatically detects both the 24-table edition (`ticket_events` / `operational_logs`) and the legacy 31-table schema, and refuses `--fresh` in online mode unless `--force` is passed.

### 5. Schedule Quote Expiry Cron (Windows Task Scheduler)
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

The dashboard's layout validation can also be checked without a database. Its controller persistence and branch-scope integration suite requires a disposable, fully migrated offline database:

```bash
php tests/dashboard_layout.php
php tests/dashboard_integration.php --offline-copy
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
These examples are for the original `database/seed.sql` dataset. For other demo datasets, read the current intake slip. Every customer ticket uses a unique five-character uppercase hexadecimal code and a four-digit PIN derived from the last four digits of the registered mobile number.

- **Awaiting Customer Approval (with Optional Upgrade):** Code `D9A1F` · PIN `4504`
- **In Repair (with Progress Notes & Chat):** Code `E2B6C` · PIN `4505`
- **Ready for Pickup:** Code `5E4C1` · PIN `4511`
- **QR Pre-fill Demo:** `http://localhost/RepairTrack/public/track?code=D9A1F`

---

## Correct imported RT-format demo credentials

If an existing offline demo database contains `RT0000001`-style codes, do not reset or reseed it. Back up the configured database, stop Apache and background jobs (leave MySQL running), and verify that the selected database contains fictional demo records only.

```bash
export APP_ENV=offline
php tests/demo_credentials.php
php database/normalize_demo_credentials.php --dry-run
php database/normalize_demo_credentials.php --apply --offline-copy
```

The dry run does not write records. The apply flag does not create or select a backup copy; it confirms that the operator has already prepared one. The converter changes only `RT` plus seven digits, preserves IDs, valid existing credentials, workflow records and opaque QR tokens, and derives the PIN from the associated customer's stored phone number. The update, migrated login-attempt counters and audit entries are transactional. Old code-based links and slips must be replaced; open the current intake slip to obtain the new credentials and QR. Do not publish customer codes/PINs or database exports. Sign out of old customer sessions before retesting.

## End-to-End Demo Walkthrough (Intake → Release)

1. **Phase 1 — Intake (Cashier):** Log in as `cashier.mnl@repairtrack.local`, open **New Intake**, search returning customers or fill details, pick Device Type → Brand → Model & Issue, assign **Juan Dela Cruz**, and save to print the QR intake slip (`/cashier/slip/{id}`).
2. **Phase 2 — Diagnosis & Quote (Technician):** Log in as `tech1.mnl@repairtrack.local`, click **Start Diagnosis** (`Diagnosing`), pick compatible branch parts, add an **Optional** `Upgrade`, and submit for Admin validation (`Awaiting Admin Validation`).
3. **Phase 3 — Validation & Customer Approval:** As Admin (`/admin/quotes`), approve (or return with remarks to demo **Previous Quote Versions** history). Open `/` as customer with Ticket Code + PIN, toggle optional upgrades, click **Approve Quote**, and test the 5-second live chat.
4. **Phase 4 — Repair & Final Receipt (Technician):** Click **Start Repair** (`repair_started_at` stamped), post progress notes, submit final receipt (`Repaired - For Validation` — reserves convert to consumed stock).
5. **Phase 5 — Reconciliation, Billing, Release & Analytics:** As Cashier, inspect Quote vs Receipt + Catalog Price comparison, validate receipt, record payment (`Ready for Pickup`), verify Code + PIN at **Release Device** (`Released` + email e-receipt), then showcase `/board`, `/supplies`, and `/admin` (branch switcher, charts, CSV export, and audit logs).
