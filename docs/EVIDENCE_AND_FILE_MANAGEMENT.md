# RepairTrack Private Evidence & File Management (WP-9)

**Branch:** `integrate-main-features`  
**Last updated:** 24 December 2026

## 1. File Taxonomy & Private Storage Boundaries

RepairTrack never stores customer or internal investigation evidence inside the web root or repository directory. Both directories must be configured outside the repository and `DOCUMENT_ROOT` in `config/config.php`.

| Category | Storage Setting | Accepted Formats & Limits | Filename Pattern | Database Linkage | Access Route |
|---|---|---|---|---|---|
| **Device condition photo** (`CONDITION_PHOTO`) | `intake_storage_path` | JPEG / PNG, ≤ 5 MB, ≤ 6000×6000 px, ≤ 20 MP | `/^[a-f0-9]{48}\.(jpg|png)$/D` | `ticket_device_photos` (`stored_path`, `mime_type`, `byte_size`, `sha256_hash`) → `ticket_devices` → `repair_tickets` | `admin/intake_evidence.php?ticket=<id>&kind=photo_<seq>` (`&download=1` for attachment) |
| **Signed intake form / signature capture** (`SIGNED_FORM`) | `intake_storage_path` | JPEG / PNG (canvas exported on `#ffffff` or scanned upload), ≤ 5 MB | `/^[a-f0-9]{48}\.(jpg|png)$/D` | `repair_tickets.terms_signature_path` + `ticket_device_acknowledgments.signature_path` + `audit_events` (`TICKET_ISSUED`) | `admin/intake_evidence.php?ticket=<id>&kind=signed_form` (`&download=1` for attachment) |
| **Stock transfer loss / recovery evidence** (`STOCK_EVIDENCE`) | `inventory_evidence_path` | JPEG / PNG / ClamAV-scanned PDF, ≤ 5 MB, max 6 per case | `/^[a-f0-9]{48}\.(jpg|png|pdf)$/D` | `stock_transfer_evidence` (`stored_name`, `mime_type`, `file_bytes`, `sha256`) → `stock_transfer_loss_cases` / `stock_transfer_recoveries` → `inventory_transfers` | `admin/stock_evidence.php?id=<evidence_id>` (attachment-only; never inline) |

## 2. Authorization & Response Security Invariants

1. **Capability + active branch assignment:**
   - **Intake evidence (`admin/intake_evidence.php`):** requires `intake.issue` (`BRANCH_MANAGER` or `FRONT_DESK`) AND an active assignment in `user_branch_assignments` for the ticket's active `accountable_branch_id`. Technician, Courier, Viewer, and Super Admin receive HTTP `403`. Cross-branch requests receive HTTP `404`.
   - **Stock investigation evidence (`admin/stock_evidence.php`):** requires `inventory.view` (`BRANCH_MANAGER`) AND an active assignment to either `from_branch_id` or `to_branch_id` of the transfer. Every other role receives HTTP `403`; unrelated branches receive HTTP `404`.
2. **Integrity & header hardening:**
   - Every read validates filename syntax (`/D` anchor), rejects symlinks (`is_link`), re-inspects actual bytes/MIME via `finfo` + `getimagesize` (or `%PDF-`), and verifies persisted `sha256`, `byte_size`, and `mime_type` before streaming bytes.
   - Both endpoints send `Cache-Control: no-store, private`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, and `Content-Security-Policy: default-src 'none'; sandbox`.
   - Stock evidence (which may include PDFs) is strictly `Content-Disposition: attachment` and logs `STOCK_EVIDENCE_DOWNLOADED` in `audit_events`.
   - Intake evidence supports inline preview (`View`) and safe `Content-Disposition: attachment` download (`?download=1`).

## 3. Discoverability (Searchable Registry & Ticket Receipt)

- **Searchable Evidence Files view (`admin/staff_home.php?view=evidence`):** available in the workspace sidebar to authorized Branch Manager and Front Desk accounts (`app/console/evidence.php`).
  - Branch Managers can search and filter across Condition photos, Signed intake forms, and Stock loss/recovery evidence in their assigned active branches.
  - Front Desk accounts see only Condition photos and Signed intake forms in their assigned active branches (never stock investigation records).
  - Each row displays real-time storage verification status (`Verified` vs `File missing or checksum mismatch`), parent record link (`Open receipt` / `Open transfer`), and safe `View` / `Download` actions.
- **Ticket Receipt (`admin/ticket.php`):** displays per-device condition photos and the ticket signed form with verified type/size/checksum metadata, a collapsible `<details>` inline preview, and explicit `View` + `Download` buttons (all hidden automatically in print/PDF mode via `.no-print`).

## 4. Retention, Orphan Cleanup & Backup/Restore Parity

- **No silent deletion:** database-referenced evidence files are retained indefinitely, including on closed/cancelled tickets and resolved loss/recovery cases.
- **Staged orphan cleanup (CLI-only, dry-run by default):**
  - Intake temporary review uploads older than 24 hours without DB references:
    ```bash
    php tools/cleanup_intake_evidence.php          # dry-run + missing-file integrity check
    php tools/cleanup_intake_evidence.php --apply  # removes only unreferenced files > 24h old
    ```
  - Inventory staged uploads older than 24 hours without DB references:
    ```bash
    php tools/cleanup_stock_evidence.php           # dry-run
    php tools/cleanup_stock_evidence.php --apply   # removes only unreferenced files > 24h old
    ```
- **Backup & restore parity:** always back up the SQL database together with both `intake_storage_path` and `inventory_evidence_path` (excluding symlinks). Automated restore parity is verified by `tests/mvp-backup-restore.sh`.
