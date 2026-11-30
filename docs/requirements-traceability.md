# Requirements traceability — working audit

Audit branch: `MVP-Cross-Role-Browser-Evidence-2026-11-29`

This is a source/documentation-backed working audit, not a production acceptance certificate. “Implemented” means the workflow is represented in the current branch's application and supporting tests/docs; it does not imply production readiness. Browser/DB verification is called out separately where evidence is known.

## Status key

- **Implemented / evidence recorded** — implementation and a named automated test or browser evidence are documented.
- **Implemented / verification pending** — implementation is documented or visible in source, but current-branch test evidence has not yet been re-run/confirmed.
- **Partial** — a usable foundation exists, with a defined workflow gap.
- **Missing** — not implemented in the PHP application.
- **Deferred** — intentionally outside the current student-project MVP.

## Functional requirements

| Requirement | Status | Evidence / source | Remaining acceptance work |
|---|---|---|---|
| Staff login and role/branch access | Implemented / verification pending | `app/auth.php`, `users`, `user_branch_assignments`; `docs/staff-consoles.md` | Re-run cross-role and cross-branch denial tests on this branch. |
| Admin creates and manages staff | Implemented / evidence recorded | `docs/staff-management.md`; `tests/staff-management.php`, `tests/staff-browser.mjs` | Reconcile docs: staff-management currently omits Cashier although schema enum includes it. Confirm cashier onboarding UI and permissions. |
| Intake drafts, device details, damage/problem selections, evidence, signed-form acknowledgement | Implemented / evidence recorded | `docs/ticket-issuance.md`; `tests/ticket-issuance.php`, `tests/ticket-issuance-browser.mjs` | Confirm current acceptance checklist against the original Sogod prototype workflow. |
| Ticket issue, 5-character public code and PIN-based portal access | Implemented / verification pending | `docs/ticket-issuance.md`, `docs/customer-tracking.md`, schema `portal_code` / `portal_pin_hash` | Re-run collision, rate-limit, replacement/revocation and PIN verification tests. |
| Customer tracking: status, branch custody and customer-safe updates | Implemented / evidence recorded | `docs/customer-tracking.md`; customer tracking browser tests | Verify no private notes, contact data, serials, signatures or internal storage details leak. |
| Manager assignment and technician queue/workload limits | Implemented / evidence recorded | `app/console/repository.php`, `app/console/workspace.php`; `tests/staff-workspace.php` | Test verifies configurable active-device limit, assignment rejection at capacity, and capacity freed by cancelled work. Concurrent assignment serialization is implemented by locking the technician row; a dedicated parallel race test remains desirable. |
| Technician diagnosis, repair start time, progress and private notes | Implemented / evidence recorded | `app/console/repository.php`, `views/console/device.php`; `tests/staff-workspace.php`, `tests/consoles-browser.mjs` | Backend test verifies first repair-start timestamp persists across pause/resume. Browser suite verifies private-note visibility and replay/CSRF rejection. |
| Estimates, revisions, expiry, customer approve/decline | Implemented / evidence recorded | `docs/quote-and-approval.md`; `tests/quotes-browser.mjs` | Consent proof attachments and change orders after repair starts remain partial/missing. |
| Customer conversations and upgrade/customization/cancellation requests | Implemented / evidence recorded | `app/customer/interactions.php`; `tests/customer-interactions.php`, `tests/customer-interactions-browser.mjs`; successful public-browser workflow run `46238928552` | Browser coverage includes customer submission/reply, staff reply and review, cancellation request boundary, safe text rendering and 320/390/768/1440px layouts. Approval intentionally does not itself change repair work, cancel a ticket, reverse a bill or issue a refund; a separate authorized workflow is required. Attachments and notification delivery remain missing. |
| Repair completion, independent QA, ready-for-pickup and history/archive | Implemented/evidence recorded | `app/console/repository.php`, `admin/device.php`, `views/console/device.php`, `database/migrations/repair_qa.sql`; `tests/staff-workspace.php`, `tests/mvp-single-ticket-journey.php`, `tests/payment-browser.mjs`, `tests/intake-cross-role-browser.mjs` | Completed/cancelled records remain in paginated history. Admin/Manager QA records reviewer, timestamp, result and note; pass releases Testing to Ready for pickup, fail returns it to In repair with a required reason. Technician QA and self-approval are denied. Scope is a simple final sign-off with a free-text note, not a configurable device-specific checklist or QA evidence-attachment workflow. Positive cross-role browser flow and customer-visible outcome passed in CI runs [46241803820](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46241803820) and [46242112100](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46242112100). Dedicated disposable-database regression for pass/fail, required failure reason, technician denial and self-approval denial passed in job `repair-qa-regression` of [46245027715](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46245027715). |
| Final bill, cashier ticket-code lookup, counter cash and pickup handover | Implemented / evidence recorded | `app/console/workspace.php` (`consoleCashDesk` searches ticket code, portal code and bill number); `app/payments/repository.php`; `tests/staff-workspace.php` | Backend test verifies a cashier can find an issued bill using the tracking code and cannot open repair details or records outside assigned branches. Payment/pickup browser suite also passed on application commit `7094aa6`. |
| Bill corrections, refunds and whole-ticket cancellation checkout | Implemented / evidence recorded | `docs/system-gaps.md`; cash and cancellation tests | Expand void/reissue and refund edge-case coverage; do not treat correction/refund as ordinary payment. |
| COD dispatch, courier assignment, delivery attempts, collection and remittance | Implemented / evidence recorded | `docs/cod-delivery-design.md`, `docs/system-gaps.md`; `tests/cod-delivery.php`, COD browser suite | Core delivery and financial regression passed in [CI run 46326200055](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46326200055). Shortage repayment is confirmed only after a manager physically verifies returned cash; overage variance is accepted only after manager verification. No automatic ledger adjustment or generic follow-up disposition. Per-device split return and other post-dispatch exceptions remain outside the pilot. |
| Parts reservation, installation, returns, quarantine, stocktake and transfer | Partial (controlled pilot) | `docs/system-gaps.md` | Price-aware approval thresholds, lot-level provenance and full purchasing/accounting are deferred. |
| Branch/location administration and shared map | Implemented / automated acceptance passed | `admin/branches.php`, `app/staff/branches.php`, `views/staff/branches.php`, `database/migrations/branch_coordinates.sql`, `docs/branch-management.md`; `admin/locations.php` remains storage-bin/workbench setup | Admin branch profile create/edit/activate/deactivate is audited and protected against deactivation while open tickets or active staff assignments remain. Optional coordinates are validated and saved. Verified branches appear together on a Leaflet/OpenStreetMap map, with Google Maps navigation links per branch. Missing coordinates remain unmapped. Branch backend and browser acceptance, marker initialization, CSRF and 390px/320px layout checks passed in [CI run 46329256322](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46329256322). Live external tile delivery was not tested in CI. Operating hours, coverage and transfer wizard remain out of scope. |
| Admin analytics: repair trends, damage causes, upgrades and workload | Partial / structured request categories implemented; CI acceptance pending | `app/console/reports.php`, `views/console/reports.php`, `tests/staff-reports.php`, `docs/system-gaps.md` | Existing intake problem and visible-damage selections are aggregated by branch and period. Upgrade/customization requests now require an explicit category (memory, storage, battery, display, cooling, network, software or other); optional details remain in the subject field. The report groups only explicit categories, while older NULL-category requests and free-text subjects remain unclassified. The additive migration and backend/browser regression are pending. Reassignment-aware historical workload remains incomplete. |
| Searchable notification inbox and automatic customer alerts | Missing | `docs/system-gaps.md`, `docs/customer-tracking.md` | Add only after defining delivery channel, consent, retry and failure handling. SMS/email alerts are not implemented. |
| Printed QR link for tracking | Implemented / verification pending | `README.md`, `docs/system-gaps.md` | Dedicated in-app camera scanner is not implemented; QR must not bypass separate PIN. |
| Responsive role views and mobile navigation | Implemented / verification pending | Role browser suites and responsive UI docs | Complete full viewport/browser regression for every operational dialogue; preserve one screenshot per dialogue as requested. |
| Account/device/parts image upload and hover previews | Partial | `app/intake/evidence.php`, `admin/intake_evidence.php`, `app/inventory/evidence.php`, `admin/stock_evidence.php`; `tests/stock-evidence.php` | Intake condition photos and signed forms are validated JPEG/PNG stored outside the web root and served only after branch authorization. Inventory loss/recovery evidence accepts validated private JPEG/PNG/PDF, with checksums, audit and cross-branch manager authorization; PDFs download rather than render inline. Separate staff-account, customer/device profile and inventory-part catalog images plus hover previews are not implemented/evidenced. |

## Non-functional and release requirements

| Requirement | Status | Notes |
|---|---|---|
| Prepared statements, CSRF, role/branch checks, stale-write guards | Implemented / verification pending | Re-run security and authorization suites; this is not a public-deployment certification. |
| Customer portal privacy and no-cache/referrer protections | Implemented / verification pending | Re-test portal headers, rate limiting, session expiry and data disclosure. |
| MySQL target-version migration rehearsal | Missing / release blocker | Run against a disposable database matching the target MySQL version; do not apply to production. |
| Backup and restore rehearsal | Missing / release blocker | Demonstrate recoverable backup and restore, not just backup creation. |
| Production HTTPS, mail delivery, monitoring and retention policy | Missing / release blocker | Local mail sink or local test success does not prove production delivery. |
| Production deployment | Deferred | Current hosted deployment is not an acceptance target; do not expose real customer data. |

## Source verification completed in this pass

- Technician capacity, first repair-start timestamp persistence, queue/history separation, pagination and cashier lookup by five-character tracking code are backed by `tests/staff-workspace.php`.
- `admin/locations.php` is a real scoped storage-location management screen, but not a branch-management screen.
- Dashboard KPI tooltips include date and count; the seven-day console trend counts first repair starts. A new Admin/Manager report section aggregates existing structured intake problem and damage choices and counts upgrade/customization requests by type. It intentionally excludes legacy free text. Historical reassignment-aware workload remains missing; acceptance depends on the pending disposable MySQL and browser CI runs.

## Documentation contradictions found

1. `docs/staff-management.md` says there is no Cashier role in the schema. The current `database/schema.sql` role enum explicitly includes `CASHIER`. Update the staff guide after verifying the actual staff-management form and role gate.
2. `docs/home-content.md` describes COD delivery as planned, while `docs/system-gaps.md` documents a completed COD workflow on this development branch. The public home copy must be reconciled with the actual branch capabilities.
3. The current `README.md` still describes COD, refunds and the camera scanner as future work and says the payments-inventory scope excludes COD/refunds. That text is stale relative to the development-branch COD and financial work. Do not update the README until the release boundary and branch target are confirmed.
4. `docs/system-gaps.md` is more current about COD, but its “main” and development-branch wording must not be conflated. This audit is for the named development branch only.

## Coverage calculation

No defensible single percentage is assigned in this working audit. A percentage requires a frozen, weighted acceptance checklist and repeatable evidence per requirement. Counting every feature equally would distort the result (for example, a QR convenience feature should not weigh the same as ticket custody, payment integrity or customer privacy). The earlier 68% functional / 55% verified figures are provisional estimates, not measured coverage.

## Immediate next work

1. Reconcile the remaining stale staff-management and public-home/README wording after checking current role forms and the intended release boundary.
2. Verify the partially evidenced requirements against their implementation and named tests.
3. Run the relevant CI/browser suites and capture dialogue-level screenshots.
4. Freeze weighted acceptance criteria and calculate implementation and verification coverage separately.
