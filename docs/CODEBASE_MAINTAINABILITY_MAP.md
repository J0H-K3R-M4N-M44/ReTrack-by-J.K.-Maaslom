# RepairTrack Codebase Maintainability Map (WP-10)

**Branch:** `integrate-main-features`  
**Audit Date:** 2026-12-29  
**Control Plan:** [docs/REPAIRTRACK_RECOVERY_CONTROL_PLAN.md](REPAIRTRACK_RECOVERY_CONTROL_PLAN.md)

This document fulfills **WP-10 (Codebase maintainability)** with a factual dependency map, duplication and complexity inventory, incremental extraction plan, and naming/organization standard. Every extraction is strictly **behavior-preserving**, **independently reviewable**, and **covered by automated security, database, and browser gates** — with zero mass moves or route renames.

---

## 1. Codebase Footprint & Layering

Audited across 143 source files (excluding `vendor/`, `tests/`, `tools/`, and `database/`):

| Root Directory | Files | Total Lines | Architectural Role |
|---|---:|---:|---|
| `app/` | 44 | 12,916 | Domain repositories, authorization policy, auth/session, mailer, pure helpers |
| `admin/` | 34 | 5,468 | Authenticated staff HTTP controllers (entry points pinned by `tests/route-security-inventory.mjs`) |
| `views/` | 21 | 4,641 | Server-rendered HTML templates shared by `admin/` and public pages |
| `api/` | 5 | 578 | JSON / binary endpoints (`tiles.php`, `cache_viewport_tiles.php`, `get_location.php`, `courier_location.php`, `all_courier_locations.php`) |
| `js/` | 22 | 5,375 | Progressive-enhancement client scripts (2,303 lines are vendored `js/vendor/qrcode.js`) |
| `css/` | 17 | 10,601 | Design tokens, staff workspace shell, landing, public tracking, print receipts |

- **Orphan PHP modules under `app/`:** `0` — every file under `app/` has at least one active non-test caller.
- **Route & security contracts:**
  - `tests/route-security-inventory.mjs` pins exact entry-point counts: **34 admin**, **5 API**, and **3 public** PHP entry points (`index.php`, `learn.php`, `track.php`).
  - `tests/post-form-csrf-contract.mjs` verifies all **83 explicit POST forms** include a `csrf_token` field or verified helper.
  - `tests/security-output-sinks.mjs` enforces zero HTML parsing or dynamic-code execution sinks across `js/` and inline `<script>` blocks.
  - `tests/financial-exception-migration-contract.php` statically inspects `app/payments/repository.php` for maker/checker financial exception tokens (see Section 3).

---

## 2. Dependency Map

### Layer Flow

```mermaid
flowchart TD
    Public["Public Entry Points<br/>(index.php, learn.php, track.php)"]
    Admin["Staff Controllers<br/>(admin/*.php — 34 routes)"]
    API["JSON / Tile Endpoints<br/>(api/*.php — 5 routes)"]
    Views["Templates & Shell<br/>(views/**/*.php — 21 templates)"]
    Domain["Domain Repositories<br/>(app/{console,intake,quotes,payments,delivery,inventory,parts,customer,staff,public}/)"]
    Policy["Authorization & Core<br/>(app/auth.php, app/authorization/policy.php, app/db.php, app/web.php)"]
    Pure["Pure Primitives<br/>(app/format.php)"]

    Public --> Domain
    Public --> Views
    Admin --> Policy
    Admin --> Domain
    Admin --> Views
    API --> Policy
    API --> Domain
    Views --> Policy
    Views --> Domain
    Domain --> Policy
    Domain --> Pure
    Policy --> Pure
```

### Highest Fan-In Core Modules (`app/`)

| Non-Test Callers | Direct Deps | Module | Responsibility |
|---:|---:|---|---|
| 40 | 4 | `app/auth.php` | Session lifecycle, fresh DB account verification, CSRF, login throttling |
| 23 | 0 | `app/authorization/policy.php` | Canonical 6-role RBAC capability matrix, legacy alias normalization, branch scope |
| 16 | 0 | `app/db.php` | PDO MySQL/MariaDB connection factory (`ERRMODE_EXCEPTION`, `EMULATE_PREPARES=false`) |
| 13 | 0 | `app/web.php` | Output escaping `h()`, safe `requestText()`, `unavailablePage()` error renderer |
| 11 | 2 | `app/intake/repository.php` | Branch lookup, customer search, sargable make/model autocomplete |
| 8 | 6 | `app/console/repository.php` | Staff queue/board/history queries, device detail transitions, technician capacity lock |
| 5 | 2 | `app/dashboard_data.php` | Super Admin dashboard aggregates, `dashboardPage()` pagination, `likePattern()` |
| 5 | 3 | `app/delivery/repository.php` | COD delivery assignment, dispatch, GPS location access, handover |
| 5 | 1 | `app/intake/evidence.php` | Private intake storage path validation, image inspection, SHA-256 verification |
| 5 | 3 | `app/mailer.php` | SMTP / transactional mail queue delivery and redaction |
| 5 | 3 | `app/staff/repository.php` | Staff governance, branch assignments, activation/invite workflow |
| 4 | 2 | `app/console/workspace.php` | Role-allowed console views, `workspaceDate()`, return query sanitizer, cash desk lookup |
| 4 | 2 | `app/inventory/evidence.php` | Private stock-loss/recovery PDF/image storage and ClamAV scan gate |
| 4 | 1 | `app/inventory/reservations.php` | Quote-linked part reservation and serialized stock mutation ledger |
| 3 | 4 | `app/customer/interactions.php` | Customer portal conversations, upgrade/cancellation requests, staff replies |

---

## 3. Complexity & Duplication Inventory

### Largest Monolithic Source Files (Non-Vendor)

| Lines | Functions | File | Primary Maintainability Risk |
|---:|---:|---|---|
| 1,215 | 31 | `app/payments/repository.php` | Mixes counter billing/handover, bill changes, and dual-control financial exceptions (pinned by static contract `tests/financial-exception-migration-contract.php`) |
| 1,109 | 19 | `app/delivery/repository.php` | Bundles delivery run execution with the 225-line courier cash remittance reconciliation workflow |
| 726 | 14 | `app/customer/interactions.php` | Combines customer-side thread submission, staff replies, and branch email notification fan-out |
| 631 | 4 | `admin/deliveries.php` | Interleaves POST action dispatch, HTML rendering, and 2 large inline Leaflet `<script>` blocks |
| 576 | 0 | `admin/parts_transfers.php` | Interleaves multi-action transfer/loss/recovery/valuation POST dispatch with full HTML rendering |
| 541 | 8 | `app/public/tracking.php` | Combines token/PIN lookup, rate limiting, public projection, and customer quote approval/decline |
| 488 | 18 | `app/staff/repository.php` | Governance validation, invite issuance, branch syncing, and password/role audits |
| 470 | 2 | `views/console/overview.php` | Role metric aggregation + HTML + 110-line inline Leaflet `<script>` duplicating `admin/deliveries.php` |

### Top 10 Longest PHP Functions (Pre-WP-10 Baseline)

| Lines | Location | Function |
|---:|---|---|
| 320 | `app/console/audit_history.php:11-330` | `auditHistoryPage()` |
| 223 | `app/console/evidence.php:59-281` | `consoleEvidenceRegistry()` |
| 218 | `app/delivery/repository.php:521-738` | `deliveryRecordAttempt()` |
| 194 | `app/intake/issuance.php:168-361` | `intakeIssueTicket()` |
| 192 | `app/console/repository.php:152-343` | `consoleSave()` |
| 186 | `app/inventory/reservations.php:65-250` | `stockChange()` |
| 182 | `app/mailer.php:230-411` | `sendRepairTrackMail()` |
| 175 | `app/payments/repository.php:967-1141` | `cashDecideBillException()` |
| 166 | `app/payments/repository.php:254-419` | `cashIssueFinalBill()` |
| 165 | `app/quotes/repository.php:120-284` | `quoteSave()` |

### Verified Cross-Module Duplication Hotspots

1. **Money / Centavo Parsing & Formatting (5 modules):**
   - `cashAmountCents()` & `cashAmountText()` (`app/payments/repository.php`), `deliveryMoneyCents()` (`app/delivery/repository.php`), `quoteCents()` & `quoteDecimal()` (`app/quotes/repository.php`), `lossValuationUnitCents()` & `lossValuationMoney()` (`app/inventory/valuation.php`).
   - **Latent Defect Found:** `cashAmountText(int $cents)` computed `intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT)`. For negative sub-peso variances (such as `$counted - $expected = -50` in `deliveryReceiveRemittance()`), `intdiv(-50, 100)` is `0` and `-50 % 100` is `-50`, formatting as `"0.-50"` instead of `"-0.50"`.
2. **UTC → Philippine Time (`Asia/Manila`) Conversion (11 files):**
   - `workspaceDate()` (`app/console/workspace.php`) and identical inline `DateTimeImmutable(..., new DateTimeZone('UTC'))->setTimezone(new DateTimeZone('Asia/Manila'))` blocks in `api/all_courier_locations.php`, `api/get_location.php`, and views.
3. **Repeated SQL Expressions in `app/console/audit_history.php`:**
   - The 4-line `COALESCE(actor.full_name, CASE e.actor_type ... END) AS actor_name` expression was copy-pasted **14 times** across 14 `UNION ALL` branches inside one 320-line function; the JSON `branch_id` extraction expression was repeated **3 times**.
4. **Monolithic Query & Enrichment Function in `app/console/evidence.php`:**
   - One 223-line function built all 3 category SQL branches (condition photos, signed forms, stock evidence), executed pagination, and performed per-row filesystem/integrity enrichment inline.
5. **Coupled Courier Remittance Reconciliation inside `app/delivery/repository.php`:**
   - 225 lines of courier cash remittance receipt, independent review, queue listing, and discrepancy resolution lived inline alongside delivery dispatch/GPS/handover logic.
6. **Duplicated Live Branch Deliveries Map Inline `<script>` (~220 lines across 2 files):**
   - `admin/deliveries.php` (lines 257–368) and `views/console/overview.php` (lines 357–467) duplicated the exact same Leaflet map bootstrap, Offline toggle, `all_courier_locations.php` 10s polling, branch/courier marker reconciliation, and bounds fitting. Only `overview.php` had `IntersectionObserver` lazy-mount and `document.hidden` poll-pausing.

---

## 4. Targeted Incremental Extraction Plan

### Executed in WP-10 (Immediate, Zero-Contract-Risk Slices)

| Slice | Target Files | Change Summary | Preserved Invariants |
|---|---|---|---|
| **10.1** | `app/format.php`, `app/payments/repository.php`, `app/quotes/repository.php`, `app/inventory/valuation.php`, `app/console/workspace.php`, `api/all_courier_locations.php`, `api/get_location.php` | Extract shared pure money (`rtParseMoneyCents`, `rtFormatCents`) and Manila timezone (`rtFormatManilaDateTime`) primitives; fix negative sub-peso formatting (`-50` → `"-0.50"`). | Exact existing function names, signatures, regex digit bounds, and domain exception messages unchanged. |
| **10.2** | `app/delivery/remittances.php`, `app/delivery/repository.php` | Extract the 4 courier cash remittance functions (`deliveryReceiveRemittance`, `deliveryReviewRemittance`, `deliveryRemittanceQueue`, `deliveryResolveRemittance`) into `app/delivery/remittances.php`, required automatically by `app/delivery/repository.php`. | Exact transaction boundaries, `FOR UPDATE` lock order, maker/checker checks, and caller imports unchanged. |
| **10.3** | `app/console/audit_history.php` | Decompose 320-line `auditHistoryPage()` into cohesive helpers (`auditHistoryResolveScope`, `auditHistoryActorSql`, `auditHistoryJsonBranchSql`, `auditHistorySourceSql`) removing 14 duplicated actor SQL blocks and 3 duplicated JSON branch blocks. | Byte-for-byte identical SQL semantics, parameter order, and branch scoping. |
| **10.4** | `app/console/evidence.php` | Decompose 223-line `consoleEvidenceRegistry()` into per-category query builders (`consoleEvidenceConditionPhotosSql`, `consoleEvidenceSignedFormsSql`, `consoleEvidenceStockFilesSql`) and `consoleEvidenceEnrichRow()`. | Identical capability filtering, pagination, and SHA-256/MIME inspection behavior. |
| **10.5** | `js/leaflet-offline-map.js`, `admin/deliveries.php`, `views/console/overview.php` | Extract `window.RepairTrackMap.mountBranchDeliveriesMap(options)` into `js/leaflet-offline-map.js`; replace ~220 lines of duplicated inline JS in `admin/deliveries.php` and `views/console/overview.php` with compact declarative calls while sharing `IntersectionObserver` lazy-mount and `document.hidden` poll pausing. | Zero HTML sinks (`tests/security-output-sinks.mjs`), exact cache error message `'Could not download new tiles right now.'` (`tests/phase3-interaction-audit-browser.mjs`), and drawer compatibility (`js/workspace-drawer.js`). |
| **10.6** | `tests/maintainability-format-contract.php` | Add focused unit + structural contract tests covering `app/format.php`, negative centavo edge cases, Manila time conversion, `app/delivery/remittances.php` facade wiring, and `audit_history.php` / `evidence.php` helper decomposition. | Runs standalone in CLI with zero database dependency. |

### Explicitly Deferred Follow-Up Slices (Post-WP-10 / Future Schema Rework)

- **Splitting `app/payments/repository.php` (1,215 lines):** `tests/financial-exception-migration-contract.php` performs static substring assertions directly against `app/payments/repository.php`. Keep billing and financial exceptions co-located until an explicitly approved contract update splits `app/payments/exceptions.php` alongside updating that static check.
- **Splitting `admin/deliveries.php` & `admin/parts_transfers.php` view markup into `views/`:** Safe to do in a future UI-focused pass; preserve route paths in `admin/` to maintain `tests/route-security-inventory.mjs` and `tests/post-form-csrf-contract.mjs`.
- **60-table database schema normalization:** Deferred by product owner to a dedicated post-stabilization phase.

---

## 5. Naming Conventions & File Organization Standard

1. **Directory Roles (No Mass Moves):**
   - `admin/<feature>.php` — Thin HTTP controller (auth check, CSRF validation, POST/Redirect/GET dispatch, template include). Never put reusable business logic or SQL queries inside `admin/` when a domain module under `app/` exists.
   - `app/<domain>/<concern>.php` — Pure domain logic and parameterized PDO queries. Split files when a domain exceeds ~600 lines or owns two distinct operational workflows (e.g., `app/delivery/repository.php` + `app/delivery/remittances.php`), re-exporting via `require_once` in the domain entry file when backward compatibility is needed.
   - `app/format.php`, `app/web.php`, `app/db.php` — Leaf-level zero-domain-dependency utilities. Must never import domain repositories.
   - `views/<domain>/<screen>.php` — Escaped HTML templates (`h(...)`) only; no direct SQL or POST mutations.
   - `js/<component>.js` — Reusable client behaviors exposed cleanly (e.g. `window.RepairTrackMap.*`) with DOM text-node construction only (never `innerHTML` / `insertAdjacentHTML`).
2. **Function & Identifier Naming:**
   - Shared cross-domain primitives: `rt<VerbNoun>()` (e.g. `rtParseMoneyCents`, `rtFormatCents`, `rtFormatManilaDateTime`, `rtRoleHasCapability`, `rtCanonicalRole`).
   - Domain functions: `<domain><VerbNoun>()` in camelCase (e.g. `cashAmountCents`, `deliveryReceiveRemittance`, `consoleEvidenceRegistry`, `auditHistoryResolveScope`).
   - CSS classes for new shared components: `.rt-<component>-<part>` added strictly **after** `/* Scoped typography marker preserved for motion contract checks. */` in `css/workspace-design.css`.
3. **Verification Gate Requirement:**
   - Every refactoring slice must pass **Gate A** (`php -l`, `node --check`, `security-output-sinks.mjs`, `route-security-inventory.mjs`, `post-form-csrf-contract.mjs`, `ci-workflow-contract.mjs`, `staff-motion-static.mjs`, `authorization-policy.php`, `integration-security-guardrails.php`, `financial-exception-migration-contract.php`, `maintainability-format-contract.php`), **Gate B** (relevant PHP DB tests against a disposable database), and **Gate C** (affected Playwright Chrome suites).
