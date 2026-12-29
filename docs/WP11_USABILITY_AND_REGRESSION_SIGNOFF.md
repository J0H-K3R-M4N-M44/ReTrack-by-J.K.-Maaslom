# RepairTrack WP-11 Final Usability & Regression Sign-Off

**Work package:** WP-11 — Final usability and regression review  
**Branch:** `integrate-main-features` (repository `J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom`)  
**Baseline before WP-11 slice:** `74d3cd0` (WP-10 closed, 5/5 triggered CI workflows `success`)  
**Review date:** 29 December 2026  
**Status:** **CLOSED — 0 open P0/P1 blockers** (Gate E independent human UAT and accepted deferred items documented below; no merge, production migration, or deployment implied)

> **Scope & safety boundaries respected throughout WP-0 through WP-11:**
> - Submission-only branches (`main`, `Final-Modification`) were **never modified**.
> - The local 30-table submission database (`repairtrack`) was **never altered**; all integration and browser suites ran against isolated disposable databases (`repairtrack_test_*`) that were dropped after each run.
> - Local untracked files (`config/config.php`, `config/config.offline.php`, `public/`, `vendor/`) were preserved untouched.

---

## 1. Executive Verdict

All 12 recovery work packages (**WP-0 through WP-11**) on `integrate-main-features` have completed their automated, service/database, live headless-Chrome, and local XAMPP environment checks with **zero open P0 or P1 blockers**:

- **Public & Customer Portal (`index.php`, `track.php`, `learn.php`)**: Private code + PIN tracking, QR handoff, estimate summary & decision flow, customer messaging, and responsive layout (`320 / 390 / 768 / 1440px`) pass with zero JS errors, zero HTTP errors, and zero horizontal overflow.
- **All 6 Staff Roles (`SUPER_ADMIN`, `BRANCH_MANAGER`, `FRONT_DESK`, `TECHNICIAN`, `COURIER`, `VIEWER`)**: Role capability parity, branch-scope isolation, intake wizard + signature pad + evidence verification, Glance-Quote summary, one-record-at-a-time card deck (`?mode=cards`), branch transfers (dispatch -> destination receipt), COD delivery & remittances, branch management + shared Leaflet map, and Evidence Files registry all pass automated and live Chrome verification.
- **Accessibility & Responsive Polish**: A 47-route × 4-viewport (`1440 / 768 / 390 / 320px`) Chrome sweep (`188` checks) caught **zero** JS errors, **zero** broken HTTP assets, **zero** horizontal overflows, and **one** missing `<main>` landmark (`admin/login.php`), which was fixed and re-verified across all 4 unauthenticated auth pages (`16/16` checks passed).
- **Evidence Honesty (Invariant #14)**: Automated CI, local Chrome browser tests, and local XAMPP stack checks are verified below. **Gate E (independent first-time human UAT)** and formal WCAG certification remain distinct human activities and are explicitly listed in Section 6 rather than claimed as complete.

---

## 2. WP-11 Fixes Landed in This Sign-Off Slice

| ID / Area | Files Changed | Fix Summary | Verification |
|---|---|---|---|
| **INT-03** Conditional `Other device name` field | `views/intake/device-fields.php`, `js/intake-wizard.js` | Added `data-device-other-wrap` on the label wrapper and `updateDeviceOther(device)` in `js/intake-wizard.js`. When JS is enabled, the `Other device name` field is hidden, `disabled`, and not `required` unless `device_type === 'Other'` (preventing stale values). When JS is disabled, the field remains visible and validated authoritatively on the server. | Live Chrome JS check (`Laptop` -> hidden/disabled, `Other` -> visible/enabled, back to `Laptop` -> hidden/disabled) + `tests/consoles-browser.mjs` (both no-JS `Other` and JS `Laptop` paths passed). |
| **WRK-09** Theme script load order | `views/console/home.php`, `admin/deliveries.php`, `views/staff/branches.php` | Moved `<script src="../js/workspace-design.js" defer></script>` ahead of the 150 KB `js/vendor/leaflet.js` and `js/leaflet-offline-map.js` scripts so saved user themes apply immediately without waiting on map library parsing. | Live Chrome check confirmed `ember` theme persisted across reload for `BRANCH_MANAGER` and remained isolated from `VIEWER` (`slate`) in the same browser context + `tests/branch-management-browser.mjs` passed. |
| **QA-04** Auth landmark parity | `admin/login.php` | Replaced `<div class="login-scene">` with `<main class="login-scene">` (matching `forgot_password.php`, `reset_password.php`, and `activate.php`) and added `aria-hidden="true"` to decorative `.video-overlay` and `.fa-user` icon. | Chrome 4-route × 4-viewport auth sweep (`16/16` checks): `mains === 1`, `h1s === 1`, `0` overflow, `0` JS/HTTP errors. |
| **Browser test determinism** | `tests/consoles-browser.mjs` | Added explicit `waitForURL('**/intake_issue.php*')` and `waitForLoadState('domcontentloaded')` before the non-retrying `input[type=file]` `.count()` assertion to eliminate a single-threaded `php -S` streaming race. | `node tests/consoles-browser.mjs` passed cleanly (`0` flakes). |

---

## 3. Consolidated Flaw Register Disposition

Status definitions follow Section 5 Step 6 of `docs/REPAIRTRACK_RECOVERY_CONTROL_PLAN.md`, separating **Automated / Browser Verification** from **Human UAT (Gate E)** and **Accepted Deferred** items.

### 3.1 Customer Journey & Access (`CUS-01` – `CUS-04`)

| ID | Status | Evidence & Notes |
|---|---|---|
| `CUS-01` | **Verified (Automated + Chrome); Gate E human UAT pending** | `index.php` hero primary CTA (`Track your repair` -> `track.php`) + top nav link verified at `1440/768/390/320px`; `tests/public-browser.mjs` and `tests/home-browser.mjs` passed in CI (`1aefe77`). |
| `CUS-02` | **Verified (Automated + Chrome)** | `track.php`, `admin/ticket.php` QR/deep link (`?code=` prefill with mandatory PIN verification), rate-limiting, and private-token handling verified by `tests/public-tracking.php`, `tests/tracking-qr-browser.mjs`, and `tests/public-browser.mjs`. |
| `CUS-03` | **Automated checks passed; Gate E human UAT pending** | Plain-language status copy, `learn.php` Customer Guide, and explicit multi-device bundle policy rendered in `views/public/tracking.php`; real first-time customer usability observation remains Gate E. |
| `CUS-04` | **Verified (Automated + Chrome)** | Customer messaging (`app/customer/interactions.php`, `admin/customer-inbox.php`, `admin/customer-interactions.php`) and mail delivery queue (`app/mailer.php`, `admin/mail_outbox.php`, `tools/process_mail_queue.php`) verified by `tests/customer-interactions.php`, `tests/customer-interactions-browser.mjs`, and `tests/mail-security-contract.php`. Production SMTP credentials remain environment-specific. |

### 3.2 Intake, Customer Identity & Device Registration (`INT-01` – `INT-10`)

| ID | Status | Evidence & Notes |
|---|---|---|
| `INT-01` | **Verified (Automated + Chrome)** | Branch-scoped active-repair lookup for selected existing customers plus returning/new customer intake paths verified in `tests/admin-intake.php` and `tests/intake-search-browser.mjs`. |
| `INT-02` | **Verified (Source + Automated)** | Confirmed single authoritative `customer_id` selector with explicit search/lookup helper in `views/intake/create.php`; no duplicate customer-record dropdown exists. |
| `INT-03` | **Verified (Automated + Chrome)** | Fixed in WP-11 (`views/intake/device-fields.php`, `js/intake-wizard.js`): `Other device name` hidden/disabled unless `device_type === 'Other'`; server validation remains authoritative for no-JS (`tests/consoles-browser.mjs` passed). |
| `INT-04` | **Verified (Automated + Chrome)** | Device type selector, brand/model catalog suggestions, and free-text unlisted device preservation verified in `tests/admin-intake.php` and `tests/consoles-browser.mjs`. |
| `INT-05` | **Verified (Automated + MariaDB `EXPLAIN`)** | Closed in WP-3 (`c5c05ee`): covering prefix index `idx_ticket_device_make_model` (`database/migrations/intake_device_suggestion_index.sql`), sargable prefix queries in `app/intake/repository.php`, verified via MariaDB `EXPLAIN` (`type: range`, `Using index`). |
| `INT-06` | **Verified (Automated + Chrome)** | Progressive 3-step intake wizard (`js/intake-wizard.js`, `views/intake/create.php`) with Back/validation value retention and zero horizontal overflow at `320/390/768/1440px`. |
| `INT-07` | **Verified (Automated + Chrome)** | Paginated A4 printable acknowledgment (`admin/ticket.php`) with per-device details, signer attribution, terms version, verified evidence metadata, and `.no-print` inline preview toggles verified in WP-5 & WP-9 Chrome walkthroughs (`1440px`/`390px`). |
| `INT-08` | **Verified — Option A Closed (WP-4)** | Product Owner approved Option A in `docs/INTAKE_TICKET_DEVICE_DOMAIN_DECISION.md` (`c5c05ee`): multi-device bundles preserved without destructive migration, with explicit bundle billing/handover policy copy across intake, issuance, receipt, and public tracking. |
| `INT-09` | **Verified (Automated + Chrome)** | Canvas touch/mouse signature pad (`js/intake-signature.js` with white export backdrop, paper-upload fallback, and double-submit guard), named signer, terms version, and private evidence SHA-256 verification verified in WP-5 (`9bbcf01`/`1aefe77`) and `tests/ticket-issuance-browser.mjs`. |
| `INT-10` | **Verified (Automated + Chrome)** | Branch-scoped active-repair duplicate guard and explicit duplicate-check confirmation enforced server-side (`app/intake/issuance.php`); no weak auto-merging. |

### 3.3 Ticket & Staff Workflow (`WRK-01` – `WRK-09`)

| ID | Status | Evidence & Notes |
|---|---|---|
| `WRK-01` | **Verified (Automated + Chrome)** | Role overview screens (`views/console/overview.php`) surface attention items and task metrics without repeating the full sidebar link tree; verified across all 6 staff roles in Chrome sweep. |
| `WRK-02` | **Verified (Automated + Chrome)** | Role-scoped navigation (`views/workspace/navigation.php`) restricts each role to its authorized destinations (e.g., Branch Manager 7 oversight links, Courier transfer/delivery focus, Viewer read-only). |
| `WRK-03` | **Verified (Automated + Chrome)** | Compact `.rt-page-head` page headers with single `<h1>` and `<main id="rt-main">` landmarks verified across all 47 audited role routes + 4 auth routes (`0` heading/landmark defects). |
| `WRK-04` | **Verified (Automated + Chrome)** | Closed in WP-8 (`4a5c1cf` / `1aefe77`): progressive-enhancement one-record-at-a-time card deck (`js/ticket-card-deck.js`, `views/console/home.php`) on `view=queue` and `view=board` with Previous/Next buttons, `aria-live="polite"` position indicator, keyboard arrows (`ArrowLeft`/`ArrowRight`/`Home`/`End`), horizontal swipe, `?mode=cards` URL persistence, and `prefers-reduced-motion` fallback. |
| `WRK-05` | **Verified (Automated + Chrome); Gate E human UAT pending** | Canonical role capability parity fixed in WP-7 (`c5c05ee`); all 6 roles verified live in Chrome across `188` viewport checks (`0` errors). First-time operator learnability observation remains Gate E. |
| `WRK-06` | **Verified (Automated + Chrome)** | Branch Manager navigation in `views/workspace/navigation.php` focuses on overview, staff & permissions, reports, branch transfers, customer inbox, evidence files, and audit history; server-side capability policy enforced (`tests/authorization-policy.php`, `tests/staff-consoles.php`). |
| `WRK-07` | **Verified (Automated + Chrome)** | Branch transfers end-to-end (source dispatch -> courier/transit -> destination receipt, branch-scope guards, CSRF, audit events) verified locally in WP-11 via `php tests/staff-activity.php` (12/12), `php tests/device-handovers.php` (11/11), and live Chrome `node tests/device-handovers-browser.mjs` at `1440px` and `360px`. |
| `WRK-08` | **Verified (Automated + Chrome)** | Interactive controls verified with double-submit/in-flight guards (`js/intake-signature.js`, `js/workspace-drawer.js` 15s `AbortController` timeout + error banner), zero broken links across `admin/` and `views/`, and live Chrome sweeps (`consoles`, `quotes`, `branch-management`, `device-handovers`, `cod-delivery`, `staff-motion`, `mvp-accessibility`). |
| `WRK-09` | **Verified (Automated + Chrome)** | Fixed in WP-11: `js/workspace-design.js` now loads before `js/vendor/leaflet.js` in `views/console/home.php`, `admin/deliveries.php`, and `views/staff/branches.php`. Verified theme persistence (`ember`) on reload and strict per-user isolation against `VIEWER` (`slate`) in the same Chrome context. |

### 3.4 Quotes, Glance-Quote & Customer Decisions (`QTE-01` – `QTE-04`)

| ID | Status | Evidence & Notes |
|---|---|---|
| `QTE-01` | **Verified (Automated + Chrome)** | Closed in WP-6 (`c5c05ee` / `1aefe77`): inline **Estimate summary** (`dl.rt-estimate-summary` — revision, PHP total, labor/parts breakdown, validity timestamp) rendered inside `views/console/device.php`. |
| `QTE-02` | **Verified (Automated + Chrome)** | Quote draft/revision, expiry, rejection, approval/start, immutable decision records, and installed-part stock controls verified by `php tests/quotes.php` and `node tests/quotes-browser.mjs`. |
| `QTE-03` | **Verified (Automated + Chrome)** | Public tracking view surfaces current estimate summary and customer decision state directly within the verified ticket view (`views/public/tracking.php`, `tests/public-browser.mjs`). |
| `QTE-04` | **Verified (Automated + Chrome)** | Safety invariant upheld: immutable accepted quote versions, server-side decision recording, and explicit staff/customer decision boundaries verified in `tests/quotes.php` and `tests/quotes-browser.mjs`. |

### 3.5 Documents, Evidence & File Management (`DOC-01` – `DOC-05`)

| ID | Status | Evidence & Notes |
|---|---|---|
| `DOC-01` | **Verified (Automated + Chrome)** | Closed in WP-9 (`154572c` / `1aefe77`): taxonomy & retention runbook published at `docs/EVIDENCE_AND_FILE_MANAGEMENT.md`, searchable branch/capability-scoped Evidence Files registry added at `staff_home.php?view=evidence`. |
| `DOC-02` | **Verified (Automated + Chrome)** | Private storage outside web root preserved; `admin/intake_evidence.php` enforces auth, active branch assignment, `intake.issue` capability, SHA-256/byte-size/MIME verification, `nosniff`, `X-Frame-Options: DENY`, and CSP `sandbox`. |
| `DOC-03` | **Verified (Automated + Chrome)** | Integrated canvas signature capture (`js/intake-signature.js`) plus scanned paper-form fallback record signer name, terms version, timestamp, and private evidence hash/path per device. |
| `DOC-04` | **Verified (Automated + Chrome)** | Added CLI-only dry-run-by-default orphan & missing-file audit tool (`tools/cleanup_intake_evidence.php`) and multi-device `photo_2+` pre-issuance verification (`app/intake/evidence.php`). |
| `DOC-05` | **Verified (Automated + Chrome)** | Printable receipt (`admin/ticket.php`) with verified evidence metadata, `?download=1` attachment links, and non-plaintext token/PIN handoff verified in Chrome walkthrough. |

### 3.6 Code Structure & Maintainability (`COD-01` – `COD-05`)

| ID | Status | Evidence & Notes |
|---|---|---|
| `COD-01` | **Verified (WP-10 Closed)** | Published `docs/CODEBASE_MAINTAINABILITY_MAP.md` (`74d3cd0`): complete 143-file footprint, route-to-controller-to-service dependency map, 0 orphan PHP modules, duplication/complexity inventory, and contract-aware incremental extraction plan. |
| `COD-02` | **Verified (WP-10 / WP-11)** | `docs/REPAIRTRACK_RECOVERY_CONTROL_PLAN.md` updated as the canonical recovery entry point linking `INTAKE_TICKET_DEVICE_DOMAIN_DECISION.md`, `EVIDENCE_AND_FILE_MANAGEMENT.md`, `CODEBASE_MAINTAINABILITY_MAP.md`, and this sign-off report. |
| `COD-03` | **Verified (Automated + Chrome)** | State transitions, concurrency/stale-write checks (`409`), CSRF (`403`), and shared formatting primitives (`app/format.php` fixing `cashAmountText(-50)` -> `"-0.50"`) verified across Gate A/B/C suites (`tests/maintainability-format-contract.php`, `tests/staff-consoles.php`, `tests/quotes.php`, `tests/device-handovers.php`, `tests/cod-delivery.php`). |
| `COD-04` | **Verified — Incremental Plan Adopted (WP-10)** | Audited without risky bulk moves; executed 6 safe behavior-preserving extractions (`app/format.php`, `app/delivery/remittances.php`, `auditHistoryPage()` decomposition, `consoleEvidenceRegistry()` decomposition, `window.RepairTrackMap.mountBranchDeliveriesMap()`). Remaining P3 extractions documented in `docs/CODEBASE_MAINTAINABILITY_MAP.md`. |
| `COD-05` | **Verified (Automated + Chrome)** | Script/style loading audited across workspace views; `js/workspace-design.js` ordering fixed before `leaflet.js` (`WRK-09`); `js/workspace-drawer.js` `readyState` race fixed (`74d3cd0`); `js/rt-tour.js` restricted to `learn.php` (`1aefe77`). |

### 3.7 Quality & Verification (`QA-01` – `QA-04`)

| ID | Status | Evidence & Notes |
|---|---|---|
| `QA-01` | **Human UAT Pending (Gate E)** | Automated flows and UI simplification completed; live first-time-user task timing and backtracking study requires real human participants (Gate E). |
| `QA-02` | **Observed & Enforced** | This report strictly separates Gate A (static/contract), Gate B (DB/service), Gate C (headless Chrome), Gate D (local XAMPP stack), and Gate E (human UAT). |
| `QA-03` | **Observed & Enforced** | Exact commit SHAs, commands, CI workflow run IDs, and limitations are logged in Sections 4–6. |
| `QA-04` | **Verified (Automated + Chrome); Formal WCAG Audit Pending (Gate E)** | `tests/mvp-staff-accessibility.mjs`, `tests/mvp-accessibility-browser.mjs`, `tests/staff-motion-browser.mjs`, 47-route × 4-viewport sweep (`188` checks), and 4-auth-route × 4-viewport sweep (`16` checks) all passed with `0` horizontal overflows, `0` landmark/heading defects, and `prefers-reduced-motion` parity. |

---

## 4. Verification Matrix & Exact Evidence

### 4.1 Gate A — Static, Syntax & Security Contracts (Local PHP 8.2.12 + Node 24.19.0)

All checks passed (`GATE_A_FAILED=0`) on the WP-11 working tree:
- `php -l`: `admin/login.php`, `admin/deliveries.php`, `views/console/home.php`, `views/intake/device-fields.php`, `views/staff/branches.php` — **0 syntax errors**
- `node --check`: `js/intake-wizard.js`, `tests/consoles-browser.mjs` — **0 syntax errors**
- `node tests/security-output-sinks.mjs` — **PASS** (20 JS files, 58 PHP templates, 79 inline scripts; 0 unsafe sinks)
- `node tests/route-security-inventory.mjs` — **PASS** (34 admin, 5 API, 3 public routes)
- `node tests/post-form-csrf-contract.mjs` — **PASS** (83 explicit POST forms verified)
- `node tests/ci-workflow-contract.mjs` — **PASS**
- `node tests/staff-motion-static.mjs` — **PASS**
- `php tests/authorization-policy.php` — **PASS**
- `php tests/integration-security-guardrails.php` — **PASS** (37/37 guardrails)
- `php tests/financial-exception-migration-contract.php` — **PASS**
- `php tests/maintainability-format-contract.php` — **PASS**

### 4.2 Gate B — Service & Database Suites (Local MariaDB 10.4.32, Disposable DBs)

- `php tests/staff-activity.php` (`repairtrack_test_activity`) — **PASS (12/12)**
- `php tests/device-handovers.php` (`repairtrack_test_activity`) — **PASS (11/11)**
- `php tests/staff-consoles.php` (`repairtrack_test_portal`) — **PASS**
- `php tests/branch-management.php` (`repairtrack_test_portal`) — **PASS**
- `php tests/quotes.php` (`repairtrack_test_portal`) — **PASS**
- *(From WP-10 commit `74d3cd0`, unchanged business logic)*: `tools/migrate.php --apply --yes`, `tests/cod-delivery.php`, `tests/admin-audit-history.php`, `tests/payment-pickup.php`, `tests/customer-interactions.php`, `tests/public-tracking.php`, `tests/storage-locations.php`, `tests/repair-part-requests.php` — **ALL PASS**

### 4.3 Gate C — Live Headless Chrome Suites (Local Chrome + Playwright 1.56.1)

| Suite / Sweep | Coverage | Result |
|---|---|---|
| **6-Role + Public Route Sweep** | 47 routes across Public + `SUPER_ADMIN`, `BRANCH_MANAGER`, `FRONT_DESK`, `TECHNICIAN`, `COURIER`, `VIEWER` × 4 viewports (`1440`, `768`, `390`, `320px`) = **188 checks** + `INT-03` toggle + `WRK-09` theme persistence/isolation | **PASS** (`0` pageerror, `0` HTTP `>=400`, `0` horizontal overflow; 1 landmark defect on `admin/login.php` found & fixed below) |
| **Auth Entry Accessibility Sweep** | `admin/login.php`, `admin/forgot_password.php`, `admin/reset_password.php`, `admin/activate.php` × 4 viewports (`1440`, `768`, `390`, `320px`) = **16 checks** | **PASS** (`mains=1`, `h1s=1`, `0` overflow, `0` JS/HTTP errors) |
| `tests/device-handovers-browser.mjs` | Live branch transfer dispatch -> destination receipt at `1440px` & `360px` (`WRK-07`) | **PASS** |
| `tests/mvp-staff-accessibility.mjs` | Staff accessibility landmarks, focus, ARIA contracts | **PASS** |
| `tests/mvp-accessibility-browser.mjs` | Public & staff accessibility browser checks | **PASS** |
| `tests/staff-motion-browser.mjs` | Staff motion, snapped rail, `prefers-reduced-motion` | **PASS** |
| `tests/consoles-browser.mjs` | 5 staff consoles, RBAC/branch rejection, assignment, private notes, CSRF/replay, mobile, no-JS `Other` + JS `Laptop` intake (`INT-03`) | **PASS** |
| `tests/branch-management-browser.mjs` | Branch CRUD, coordinate validation, shared multi-branch Leaflet map (`WRK-09` script order), CSRF, mobile | **PASS** |
| `tests/quotes-browser.mjs` | Quote review/edit/save, CSRF/replay, XSS escaping, no-JS/mobile, approval & technician start | **PASS** |

### 4.4 Gate D — Local XAMPP Environment Evidence

- **PHP:** `PHP 8.2.12 (cli) (ZTS Visual C++ 2019 x64)` (`C:\xampp\php\php.exe`)
- **Required extensions verified loaded:** `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`
- **Database engine:** `MariaDB 10.4.32-MariaDB` running on `127.0.0.1:3306`
- **Web server:** Apache `httpd` running locally; verified HTTP `200` on `http://localhost/RepairTrack/index.php` (`31,412` B), `learn.php` (`7,317` B), `admin/login.php` (`3,451` B), and `admin/forgot_password.php` (`2,024` B)
- **Live DB safety verified:** `repairtrack` remains intact at exactly `30` tables; `config/config.php` remains intact at `2,061` bytes UTF-8.

---

## 5. Exact-Head GitHub Actions CI History

- **WP-5/6/8/9 stabilization (`1aefe77` / `9bbcf01`):** 7/7 GitHub Actions workflows green (`51649109989`, `51649109946`, `51649110037`, `51647891640`, `51647891661`, `51647891642`).
- **WP-10 maintainability (`74d3cd0`):** 5/5 triggered GitHub Actions workflows green (`52477658907`, `52477658856`, `52477659019`, `52477658812`, `52477659002`).
- **WP-11 sign-off commit:** Exact-head GitHub Actions status is checked immediately after pushing this commit to `origin/integrate-main-features` (see conversation sign-off report for exact SHA and run IDs).

---

## 6. Documented Unresolved & Deferred Limitations (Accepted)

1. **Gate E — Independent First-Time Human UAT (`QA-01`, `QA-02`, `CUS-03`, `WRK-05`):** Automated Chrome and CI suites confirm functional correctness, security contracts, and responsive/landmark baselines, but do not replace observation of real first-time staff and customers or a formal manual WCAG 2.1 AA audit.
2. **Database Schema Rework (60-table normalization):** Explicitly deferred by the project owner to a future milestone. The current `integrate-main-features` branch operates reliably on the existing schema plus 29 idempotent migrations without touching the separate 30-table `repairtrack` submission database.
3. **Online / Portfolio Deployment:** Explicitly deferred until live hosting credentials are provisioned. No production deployment, branch merge into `main`/`Final-Modification`, or live migration has been executed.
4. **Local XAMPP `gd` Extension:** Disabled by default in local XAMPP PHP CLI (`php -m`). Current image validation uses `fileinfo` + binary magic-byte inspection and passes cleanly; enable `extension=gd` in `php.ini` only if future server-side image resizing is introduced.
5. **ClamAV Antivirus Binary on Windows Hosts (`app/inventory/evidence.php`):** PDF stock-transfer evidence uploads intentionally fail closed when `clamscan`/`clamdscan` is unavailable on a local Windows workstation; JPEG/PNG image evidence remains supported natively.
6. **External SMTP / SMS Gateway Provisioning:** Mail delivery queue and outbox administration (`admin/mail_outbox.php`, `tools/process_mail_queue.php`) are verified with the local SMTP stub (`tests/mail-security-contract.php`); real SMTP credentials must be configured per environment in gitignored `config/config.php`.
7. **Remaining P3 Codebase Extractions:** Incremental follow-ups documented in `docs/CODEBASE_MAINTAINABILITY_MAP.md` (including splitting financial exception helpers out of `app/payments/repository.php` once `tests/financial-exception-migration-contract.php` is co-updated) remain low-priority maintainability improvements with no functional or security impact.
