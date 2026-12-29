# RepairTrack Schema Architecture (v2 — Option B Consolidation)

> Authoritative schema reference for `database/schema.sql` on branch `integrate-main-features`.  
> Replaces the legacy v1 60-table organic layout with a hardened, commercially structured **56-table InnoDB schema** with zero feature loss and full data-preserving forward migrations.

---

## 1. Schema Snapshot & Hardening Baseline

| Metric | v1 Baseline (`e0458bc`) | v2 Reworked (`database/schema.sql`) |
| --- | ---: | ---: |
| InnoDB base tables | 60 | **56** |
| Named foreign key constraints | 158 | **154** |
| Implicit / unnamed FK indexes | 72 | **0** (all FKs backed by explicit `KEY idx_fk_*` or composite indexes) |
| Explicit `CHECK` invariants | 52 | **58** |
| `TIMESTAMP` columns (Year-2038 risk) | 37 | **0** (100% UTC `DATETIME`) |
| Append-only audit triggers | 2 | **2** (`trg_audit_events_no_update`, `trg_audit_events_no_delete`) |
| Schema migration audit ledger | None | **`schema_migrations`** (SHA-256 checksum + timestamp + actor) |
| Demo fixture coverage (`docs/seed-counts.json`) | 60 tables | **56 tables** (957 synthetic rows across 53 populated tables) |

**Accounting equation:** `60` v1 tables − `11` dead/micro/1:1 tables eliminated + `3` unified domain tables (`ticket_events`, `evidence_files`, `stock_transfer_incidents`) + `4` commercial & ledger foundations (`schema_migrations`, `shop_settings`, `intake_terms_versions`, `device_catalog`) = **`56` tables**.

---

## 2. v1 → v2 Consolidation Ledger (Slices 1–5)

| Slice | Commit | Migration Script | Change Summary | Net Tables |
| --- | --- | --- | --- | ---: |
| **Slice 1** | `d0fca16` | `database/migrations/schema_hardening_v2.sql` | Added `schema_migrations` ledger wired into `tools/migrate.php`; dropped 2 zero-runtime dead tables (`mock_notification_log`, `ticket_correction_notes`); converted all 37 `TIMESTAMP` columns to `DATETIME`; indexed/named all 72 previously implicit FKs. | `60 → 59` |
| **Slice 2** | `f9374ef` | `database/migrations/commercial_foundations_v2.sql` | Added `shop_settings`, `intake_terms_versions` (SHA-256 legal text + `repair_tickets.terms_version_id` FK), and `device_catalog`; wired `customer_devices` serial-safe reuse into `app/intake/issuance.php` and blended device suggestions into `app/intake/repository.php`. | `59 → 62` |
| **Slice 3** | `573a31e` | `database/migrations/consolidate_events_quarantine_remittance_v2.sql` | Unified `ticket_intake_gate_events` + `ticket_operational_events` → **`ticket_events`**; folded 1:1 `stock_quarantine_dispositions` → **`stock_quarantines`** (`chk_quarantine_disposition_state`); folded 1:1 `delivery_remittance_resolutions` → **`delivery_cash_remittances`** (`chk_remittance_resolution_state`). | `62 → 59` |
| **Slice 4** | `81fcf59` | `database/migrations/consolidate_evidence_files_v2.sql` | Unified `ticket_device_photos` + `stock_transfer_evidence` → **`evidence_files`** with single-owner XOR enforcement (`chk_evidence_files_one_owner`) and stock filename uniqueness (`uq_evidence_files_stock_stored`). | `59 → 58` |
| **Slice 5** | `040e41e` | `database/migrations/consolidate_quotes_incidents_v2.sql` | Folded 1:1 `repair_quote_decisions` → **`repair_quotes`** (`chk_quote_decision_state`); unified `stock_transfer_loss_cases` + `stock_transfer_recoveries` → **`stock_transfer_incidents`** (`chk_incident_type_fields`); simplified `evidence_files` to `ticket_device_id` XOR `transfer_incident_id`; repointed `stock_transfer_loss_valuations`. | `58 → 56` |

---

## 3. Domain Map (All 56 Tables)

### A. Identity, Access & Branch Topology (5 tables)
- `branches` — Storefronts with optional GPS coordinates (`latitude`, `longitude`).
- `users` — Staff accounts (`SUPER_ADMIN`, `BRANCH_MANAGER`, `FRONT_DESK`, `TECHNICIAN`, `COURIER`, `VIEWER`, plus backward-compatible legacy ENUM aliases normalized on write).
- `user_branch_assignments` — Branch scoping and default-branch marker per staff account.
- `password_reset_tokens` — Expiring one-time hashed reset tokens.
- `storage_locations` — Branch bins, workbenches, and transit holding slots.

### B. Commercial Foundations & Catalog (3 tables)
- `shop_settings` — Per-branch or global operational key/value settings (`branch_id` nullable for shop-wide defaults).
- `intake_terms_versions` — Versioned intake terms & conditions with SHA-256 content hashes referenced by `repair_tickets.terms_version_id`.
- `device_catalog` — Curated device types, makes, models, and common symptoms for intake autocomplete.

### C. Customers, Intake & Device Custody (11 tables)
- `customers` — Customer master records with normalized search keys.
- `customer_contacts` — Phone/email contact points with single-primary invariants.
- `customer_devices` — Reusable customer hardware registry (matched conservatively by customer + type + normalized serial number; serial-less devices are never auto-merged).
- `repair_tickets` — Draft and issued repair tickets, public portal code/PIN hash, tracking token hash, intake consent, and case closure state.
- `ticket_devices` — Individual devices under a ticket with intake snapshots, repair status, assigned technician, and current physical location.
- `ticket_accessory_items` — Per-device checked-in accessories.
- `ticket_device_acknowledgments` — Immutable policy/condition acknowledgments signed at intake.
- `evidence_files` — Unified private evidence registry for intake device photos (`ticket_device_id`) and stock transfer loss/recovery attachments (`transfer_incident_id`).
- `device_transfers` — Inter-branch device transfer headers.
- `device_transfer_items` — Individual transferred devices with origin, transit, and destination storage locations.
- `device_custody_events` — Append-only chain of physical storage location movements.

### D. Repair Lifecycle, Events & QA (4 tables)
- `ticket_events` — Unified ticket/device event timeline (`event_category` = `INTAKE_GATE` or `OPERATIONAL`).
- `ticket_status_events` — Continuous repair workflow state transition log with optional customer-visible summaries.
- `repair_qa_reviews` — Independent technician/reviewer quality assurance checks and retest history.
- `repair_part_requests` — Technician part procurement/branch-allocation requests tied to a device.

### E. Estimates & Customer Portal Interactions (5 tables)
- `repair_quotes` — Versioned repair estimates with folded 1:1 customer/staff decision fields (`decision`, `decision_source`, `decision_recorded_by_user_id`, `customer_name_at_decision`, `customer_comment`, `decided_at`) enforced by `chk_quote_decision_state`.
- `repair_quote_items` — Labor, part, and misc line items for each quote version.
- `customer_interaction_threads` — Customer portal inquiry/upgrade request threads with response-state tracking.
- `customer_interaction_messages` — Customer-visible and internal staff notes inside a thread.
- `customer_interaction_reads` — Per-staff unread-message watermarks.

### F. Billing, Payments, Exceptions & COD Delivery (10 tables)
- `repair_bills` — Finalized, voided, and versioned customer bills.
- `repair_bill_items` — Line items linked to approved quote items and/or installed part usage.
- `repair_bill_payments` — Idempotent (`request_key`) counter-cash and COD payment receipts.
- `repair_bill_changes` — Post-issuance bill adjustments, corrections, and refund ledger.
- `repair_bill_exception_requests` — Dual-control maker/checker approvals for voids, corrections, and refunds.
- `delivery_runs` — Outbound courier dispatch manifests.
- `delivery_run_items` — Devices/tickets scheduled on a delivery run.
- `delivery_attempts` — Delivery outcome records and COD cash collected per attempt.
- `delivery_cash_remittances` — Courier-to-cashier COD cash handovers with folded 1:1 shortage/discrepancy resolution fields (`chk_remittance_resolution_state`).
- `courier_locations` — High-frequency courier GPS breadcrumbs (kept isolated from custody/delivery headers).

### G. Parts Catalog & Branch Inventory Governance (14 tables)
- `parts` — Global SKU catalog.
- `branch_inventory` — Per-branch on-hand quantity snapshots (`quantity_on_hand >= 0`).
- `inventory_transactions` — Immutable stock movement ledger reconciling `branch_inventory`.
- `ticket_parts_used` — Parts installed on devices linked to `TICKET_USE` ledger movements.
- `stock_reservations` — Shelf locks tying approved quote items to branch stock.
- `stock_quarantines` — Defective/held stock lots with folded 1:1 scrap/release disposition fields (`chk_quarantine_disposition_state`).
- `stock_count_reviews` — Independent spot-count approvals and variance sign-off.
- `inventory_stocktakes` — Monthly branch-wide physical count headers with single-active-period uniqueness.
- `inventory_stocktake_lines` — Per-SKU opening, counted, and variance snapshots for a stocktake.
- `inventory_transfers` — Inter-branch parts transfer headers.
- `inventory_transfer_items` — Parts transfer line items with dispatched/received quantities.
- `stock_transfer_incidents` — Unified maker/checker transfer discrepancy register (`incident_type` = `LOSS` or `RECOVERY`, linked by `parent_incident_id`, with generated partial-unique keys for active losses and pending recoveries).
- `stock_transfer_loss_valuations` — Immutable 1:N PHP exposure revisions referencing an approved `LOSS` incident and an approved supplier acquisition-cost record.
- `part_acquisition_cost_records` — Maker/checker verified supplier unit costs per branch/SKU.

### H. Communications, Activity & System Audit (4 tables)
- `mail_delivery_queue` — Durable transactional email outbox queue.
- `staff_activity_reads` — Per-staff notification bell read watermarks.
- `audit_events` — Append-only security and operational audit log protected by `BEFORE UPDATE` and `BEFORE DELETE` triggers.
- `schema_migrations` — Checksummed forward-migration execution ledger.

*(Exact domain count check: `5 + 3 + 11 + 4 + 5 + 10 + 14 + 4 = 56` tables.)*

---

## 4. Core Relational Backbone

```mermaid
erDiagram
    branches ||--o{ user_branch_assignments : scopes
    users ||--o{ user_branch_assignments : assigned
    branches ||--o{ storage_locations : contains
    branches ||--o{ repair_tickets : intake_and_accountable
    intake_terms_versions ||--o{ repair_tickets : governs
    customers ||--o{ customer_contacts : has
    customers ||--o{ customer_devices : owns
    customers ||--o{ repair_tickets : opens

    repair_tickets ||--o{ ticket_devices : includes
    customer_devices ||--o{ ticket_devices : referenced_by
    ticket_devices ||--o{ ticket_events : logs
    ticket_devices ||--o{ ticket_status_events : transitions
    ticket_devices ||--o{ evidence_files : photos
    ticket_devices ||--o{ repair_quotes : estimated_by
    repair_quotes ||--o{ repair_quote_items : lines

    repair_tickets ||--o{ repair_bills : billed_by
    repair_bills ||--o{ repair_bill_items : charges
    repair_bills ||--o{ repair_bill_payments : settled_by
    repair_bills ||--o{ repair_bill_exception_requests : dual_control
    delivery_runs ||--o{ delivery_attempts : logs
    delivery_runs ||--o{ delivery_cash_remittances : remits

    parts ||--o{ branch_inventory : stocked_at
    parts ||--o{ inventory_transactions : ledger
    inventory_transfers ||--o{ inventory_transfer_items : ships
    inventory_transfer_items ||--o{ stock_transfer_incidents : loss_and_recovery
    stock_transfer_incidents ||--o{ evidence_files : attachments
    stock_transfer_incidents ||--o{ stock_transfer_loss_valuations : exposure
    part_acquisition_cost_records ||--o{ stock_transfer_loss_valuations : cost_basis
```

---

## 5. Intentional 3NF Boundaries (Tables Kept Separate)

To avoid wide nullable "god-tables" or hot-row lock contention, five specialized tables were deliberately kept standalone:

1. **`courier_locations`** — Receives frequent GPS telemetry writes; separating it prevents lock contention on `delivery_runs` and `delivery_attempts`.
2. **`stock_reservations`** — Transactional shelf locks tied 1:1 to active quote items; isolating locks keeps `branch_inventory` clean and fast to reconcile.
3. **`ticket_device_acknowledgments`** — Preserves multiple policy-version acknowledgments over a device's lifecycle.
4. **`stock_transfer_loss_valuations`** — Supports immutable 1:N valuation revisions as partial recoveries or updated supplier invoices occur.
5. **`repair_bill_exception_requests`** — Preserves multi-step maker/checker request history and concurrency contracts independently of `repair_bills`.

---

## 6. Upgrade, Verification & Rollback Protocol

- **Fresh installs:** Load `database/schema.sql` directly into an empty database (`56` tables, `php tools/migrate.php --status` reports `No changes needed`).
- **Existing v1 databases:** Back up the database and private evidence directories, pause application writes, inspect `php tools/migrate.php --status`, and run `php tools/migrate.php --apply`. All five v2 migrations copy 100% of historical rows before dropping superseded tables and record their SHA-256 checksums in `schema_migrations`.
- **Cross-engine compatibility:** Tested on both **MariaDB 10.4** (local XAMPP) and **MySQL 8.0** (GitHub Actions CI), including end-to-end v1 (`e0458bc`, 60 seeded tables) → v2 (`56` tables) upgrade verification with zero data loss.
- **Rollback boundary:** Forward migrations execute InnoDB DDL (which implicitly commits). Release rollback always uses a verified pre-upgrade database backup plus matching private evidence backup restored into an isolated target.
