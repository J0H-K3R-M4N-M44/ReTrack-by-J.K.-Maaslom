# Architecture, Workflows & Requirements

> Consolidated documentation for **Architecture, Workflows & Requirements**. Individual legacy/phase-out files were merged here to eliminate clutter.

---

## Section: workflow-blueprint.md

# RepairTrack: initial workflow

## Purpose and scope
Customers should quickly learn what is happening, where their device was last confirmed, and what they need to do next. Staff should see a short queue and one clear next action.

This blueprint is the implementation target. The current application supports staff login, dashboard data, multi-device intake drafts, evidence-backed issuance, customer tracking, role-based workspaces and cashier handover. Remaining wireframe interactions are demonstrations until their PHP workflow is connected.

## First working journey
1. Staff signs in and works within an assigned branch.
2. Customer: search before creating a record; collect a name and one contact method.
3. Device and problem: add up to five devices, each with type, brand/model, optional serial, selected symptoms and observed condition.
4. Review: show all entered customer and device details; Back retains values; Save draft records every device atomically.
5. Issue review: confirm each device’s accessories, physical location and condition photo, plus the signed intake form and approved acknowledgment rules. Incomplete records stay drafts.
6. Issue: generate a separate public reference and random secret tracking credential, with a QR link. Store access credentials safely and support revocation.
7. Customer enters the code or opens the QR link to see a customer-safe status and custody timeline.
8. Staff records diagnosis, approved work, testing and handover. Cash collection and physical return are separate recorded actions.

## Screens and primary actions
| Screen | Main question | Primary action |
|---|---|---|
| Landing | Where is my repair? | Track device |
| Staff login | How do I access my workspace? | Sign in |
| Customer overview | What is happening and what is next? | Read latest update |
| Intake | What essentials must I capture? | Continue / Save draft |
| Technician queue | Which assigned device needs me? | Open repair |
| Branch overview | What needs attention in my branch? | Open queue item |
| Pickup request | Can the branch collect my device? | Send request for review |

## Roles and boundaries
- Customer: public tracking shows limited progress. Separately verified access is required for messages, quotations and requests. A QR code is a link, not identity proof.
- Intake/cashier: check-in, issue checks, cash collection and release, when authorized.
- Technician: assigned diagnosis, catalog-based quotes, parts requests, customer updates and testing. No recording cash as received.
- Branch admin: assigned-branch queues, technician assignment, exceptions, catalog/stock approvals and financial review.
- Owner: branch setup and explicitly authorized cross-branch reporting.

Roles beyond the existing ADMIN login require server permission checks before deployment. Hiding buttons is not authorization.

## Independent state tracks
| Track | Example states | Owner |
|---|---|---|
| Intake | Draft, Issued | Intake staff |
| Repair | Received, Diagnosing, Awaiting approval, Awaiting parts, Repairing, Testing, Ready, Returned | Assigned technician; authorized staff for release |
| Custody | At branch, In transit, With collector, Returned | Staff completing physical handoff |
| Payment | Unpaid, Part-paid, Paid, Refunded | Authorized cashier |
| Pickup | Requested, Confirmed, Collected, Failed, Cancelled | Dispatcher/collector |

These are user-facing terms, not instructions to replace existing database enums. Map labels to the schema in one workflow module. Returning after failed testing is allowed with a reason. Declining a quote does not automatically cancel or return a device.

## Later journeys
- Pickup: contact → device/problem → address and preferred time → review → staff confirms coverage/fee → collection evidence → branch receipt. A map pin alone never confirms coverage. An uncollected device is not Received.
- Repair: diagnose → catalog quote → customer approval → parts/work → tests → ready. New work requires a new quote version; accepted prices remain unchanged.
- Customer changes: request upgrade/customization/cancellation → staff reviews compatibility, completed work and disclosed charges → customer approves any revised quote → staff acts. Cancellation requests do not immediately change custody or erase charges.
- Cash: approved quote → itemized bill → physical cash received at counter or delivery → receipt → COD remittance if applicable. No online payment. Payment timing/deposit policy remains configurable and must be agreed before implementation.
- Chat: ticket conversation with assigned repair team; internal notes use a separate field. Begin with ordinary refresh/polling; background polling must not extend authenticated sessions.

## Responsive interaction contract
- Five public links: Home, About, FAQ, Contacts, Services; staff login is separate.
- Desktop: bounded reading width, two columns only when useful; sidebar and main can scroll independently.
- Tablet: collapse the sidebar before compressing forms. Mobile: one column and a navigation disclosure, with one main scrolling surface.
- Use visible labels, 44px minimum controls, text status labels, keyboard focus and reduced-motion support.
- Preserve values on Back and validation failures. Errors explain how to recover. Do not announce success before saving succeeds.
- A review page contains a summary, not new mandatory questions. Show condition, arrival method and serial as well as customer and device.
- Confirm destructive actions. Preserve saved drafts. Authenticated sessions expire after 60 minutes of meaningful inactivity; polling is excluded. Implement warning/activity rules as a dedicated feature.

## Feature branches and completion gates
| Branch | Scope | Gate |
|---|---|---|
| Database | Existing PDO login and draft foundation | Local database smoke test |
| Workflow-Wireframes | This blueprint and clickable responsive screens | Review phone, tablet and desktop journeys |
| Intake-Modules | Small commented functions and separate intake template | Same draft behavior; validation and transaction checks |
| Staff-Access | Roles, branch access, 60-minute session | Unauthorized access and expiry tests |
| Customer-Tracking | Issue checks, code/QR and safe timeline | No cross-ticket data exposure |
| Repair-Collaboration | Catalog quotes, parts, messages, requests | No unapproved work or price changes |
| Pickup-Cash | Logistics, cash receipts and reconciliation | Custody and cash totals reconcile |
| Reports | Recorded diagnosis/upgrade trends | Date ranges and sample counts |

One coherent commit per small feature when practical; one reviewable PR per branch. Do not merge automatically. Use brief summaries: Changed / Tested / Limitations.

## Keep the code teachable
Use plain PHP, PDO prepared statements, named functions and explicit arrays. Separate request handling, validation, database writes and HTML. Comments explain business rules and where to change them. Avoid frameworks, generic repository factories and clever abstractions. Keep secrets in ignored local configuration. Never remove authorization, escaping, CSRF or transactions for simplicity.

---

## Section: current-vs-simplified.md

# RepairTrack: Current System and Simplified Plan

**Status date:** 2026-10-28  
**Original branch:** `feature/simple-foundation`

**Consolidation note (2026-11-08):** See [branch-map.md](branch-map.md) for the current branch names. The historical branch plan below is superseded by that map. The simpler database remains planned; this consolidation does not implement or migrate it. The demo now also includes optional local email delivery, disabled by default.

This document separates what currently works in the consolidated PHP app, what the browser prototype demonstrates, and what is only proposed for the simpler rebuild. The new simplified database and application have not been implemented yet.

## 1. Current PHP system

The PHP app is a local learning build using PHP 8.1+, MySQL, and PDO. Its working path is a staff member signing in as an administrator, opening the dashboard, and saving a repair intake as a draft.

```mermaid
flowchart TD
    A["Admin login"] --> B["Dashboard"]
    B --> C["New intake"]
    C --> D["Find or add customer"]
    D --> E["Enter one device and problem"]
    E --> F["Review details"]
    F --> G["Save draft"]
    G --> H["Workbench"]
```

When the draft is saved, the app writes a new customer and contact if needed, then a draft ticket, one device row, and an audit event in one database transaction. It does not issue a customer tracking code or begin repair work.

### Current PHP features

- Administrator login with hashed-password verification, CSRF checks, session renewal, and idle-session expiry.
- One-use password reset links that expire after 30 minutes. The password reset table is installed separately with `database/migrations/password_reset.sql`.
- Dashboard counts, a short workbench queue, customer totals, and repair-status counts.
- Three-step intake: customer matching, one device and reported problem, then a review before saving a draft.
- Public landing page and responsive UI.
- A wireframe that describes future customer and staff screens.

### Current source layout

| Path | Responsibility |
|---|---|
| `app/db.php` | Makes the PDO connection from the ignored local configuration file. |
| `app/auth.php` | Admin session, login, CSRF, and access checks. |
| `app/dashboard_data.php` | Dashboard queries and labels. |
| `admin/` | Request handlers and screens for login, recovery, dashboard, and intake. |
| `app/intake/rules.php` | Intake defaults, input handling, and server-side validation. |
| `app/intake/repository.php` | Intake queries and the transaction that saves a draft. |
| `views/intake/create.php` | Intake HTML template. |
| `database/schema.sql` | Current 32-table starter schema. |
| `database/migrations/password_reset.sql` | Optional password reset table for an existing database. |
| `demo-prototype/` | Separate browser-only simulation; it does not call the PHP app. |

### Current database

The starter schema creates 32 tables. Several describe future workflows and are not used by current PHP screens. Password recovery adds one more table when its separate SQL file is applied.

| Area | Tables in the current starter schema |
|---|---|
| Branches, staff, customers, tickets | `branches`, `users`, `user_branch_assignments`, `customers`, `customer_contacts`, `customer_devices`, `storage_locations`, `repair_tickets`, `ticket_devices` |
| Intake evidence and corrections | `ticket_accessory_items`, `ticket_device_photos`, `ticket_device_acknowledgments`, `ticket_intake_gate_events`, `ticket_correction_notes` |
| Status and custody | `ticket_status_events`, `device_transfers`, `device_transfer_items`, `device_custody_events`, `ticket_operational_events` |
| Parts and inventory | `parts`, `branch_inventory`, `inventory_transfers`, `inventory_transfer_items`, `inventory_transactions`, `ticket_parts_used` |
| Quotes and bills | `repair_quotes`, `repair_quote_items`, `repair_quote_decisions`, `repair_bills`, `repair_bill_items` |
| System history | `mock_notification_log`, `audit_events` |

The current schema uses MySQL `ENUM` values for roles, repair statuses, custody, transfer states, and event types. That makes adding a new state a schema change. The schema is broad compared with the current PHP behavior: for example, it includes quote, bill, inventory, and custody tables, but those workflows are not yet connected to real PHP operations.

## 2. Browser prototype

The prototype under `demo-prototype/` illustrates a longer workflow: customer tracking, technician diagnosis and quotes, customer approval, repair and testing, cash billing, handover, inventory, transfers, and reports.

All prototype data is fictional and saved in browser-local storage. Role switching is a demonstration control, not authentication or authorization. The prototype does not write to MySQL, send notifications, take digital payments, or run real staff permissions.

## 3. Comparison

| Concern | Current PHP app | Browser prototype | Simplified system (planned) |
|---|---|---|---|
| Purpose | Working admin login, dashboard, and intake draft | Demonstrates the full intended journey | Real PHP/MySQL workflows, implemented in phases |
| Data storage | MySQL through PDO | Browser-local sample data | New clean database, `repairtrack_simple`; leave the old database untouched |
| Login and roles | Admin authentication only | Switchable sample roles | Server-checked staff roles and branch access |
| Intake | One device per saved draft | Multi-device example flows | Intake and tracking built first; decide each table only when its workflow is implemented |
| Repair status | Values exist in schema; limited current PHP use | Simulated technician status changes | Status choices stored as data, with a history row for each change |
| Customer tracking | No issued public code or live status page yet | Simulated tracking and customer actions | Add real customer-safe tracking as a feature |
| Quotes and bills | Tables exist, no complete PHP workflow | Simulated approval and cash billing | Implement after the repair flow; keep cash/COD separate from repair status |
| Inventory and transfers | Many tables exist, no complete PHP workflow | Simulated stock and custody | Defer until the core workflow works |
| Notifications and activity | Mock notification table and audit event table | Simulated messages and notices | Keep internal activity separate from customer-visible updates and scope recipients |
| Reports | Limited dashboard counts and a status summary | Sample reports | Derive reports from real recorded data; add after the workflows they depend on |

## 4. Planned simpler structure

The simplified version will use a new empty database because the chosen approach is to start fresh. The existing `repairtrack` database and current schema remain as reference; the new setup must not drop or rewrite them.

The first foundation should support only the shared records needed to start a repair: branches, staff and branch assignments, customers and contacts, tickets, devices, configurable repair statuses, and status history. Later branches can add custody, quotes and cash, scoped notifications/activity, and reports. Inventory and other optional areas are added when their workflow is ready.

The design rules are:

- Keep tables for meaningful relationships, such as a ticket having multiple devices.
- Store changeable repair status choices in a small lookup table instead of a hard-coded enum.
- Record each status change with its actor, time, and customer-visibility choice.
- Keep request handling, validation, database writes, and page templates in separate, plainly named files.
- Use ordinary PHP functions and PDO statements. Comments should explain business rules and the file to edit when a rule changes.
- Do not build generic factories, a large framework layer, or flexible JSON blobs for ordinary ticket fields.
- Treat prototype role switching, sample PINs, and sample data as presentation aids only.

## 5. Branch plan

All new work stays off `main`. `System-Consolidation` keeps the merged prior work. `Simplified-System` is the proposed parent for the rebuild. The feature branches are starting points and should be worked through one at a time, with reviewable PRs back to `Simplified-System`.

1. `feature/simple-foundation`: fresh database, PDO setup, core tables, and starter data.
2. `feature/simple-intake-tracking`: customer search, intake, ticket/device creation, and customer tracking.
3. `feature/simple-repair-custody`: repair progression and confirmed device location/custody.
4. `feature/simple-quotes-cash`: quote approval, bills, cash, and COD records.
5. `feature/simple-access-activity`: server-side staff/branch access, internal activity, and scoped notifications.
6. `feature/simple-reports`: reports based on the workflows above.

The feature branches currently start from the same `Simplified-System` baseline. They are not merged or sequenced yet; open and review their PRs in dependency order so the same files and schema are not changed in parallel.

## 6. What remains undecided

The user has chosen a fresh database and a phased implementation of the full prototype scope. Exact staff permissions, which repair-status choices should be editable by admins, and what customer updates are safe to show should be decided when those features are implemented. Until then, the comparisons above describe the current code and mark the new system as a plan.

---

## Section: edp-scope-reconciliation.md

# EDP scope reconciliation

**As of:** 5 December 2026  
**Applies to:** `integrity-review-2026-12-04`  
**Purpose:** Prevent feature-count expansion. This is a student EDP repair-shop workflow, not a commercial ERP or SaaS roadmap. The repository/user-approved baseline is the existing branch-scoped repair lifecycle, staff roles, customer tracking, controlled stock, payments/COD, audit and reporting. A candidate is not approved merely because it appears in a previous gap list.

## Candidate disposition

| Candidate from issue #75 | Current implementation / disposition | Scope decision |
|---|---|---|
| Warranty management and expiry tracking | No dedicated warranty/claims workflow or expiry policy is evidenced. | **Out of scope** unless a written EDP requirement specifically requires warranty administration. |
| Repeat-repair history and customer communication history | Repair/ticket history and per-device customer conversations are implemented. A separate repeat-repair analytics or CRM module is not. | **Existing history is in scope and implemented; additional CRM/repeat-repair module is out of scope** absent a specific requirement. |
| Supplier and purchasing records, receiving and invoice reconciliation | A narrow, independently reviewed supplier acquisition-cost evidence register exists for stock valuation. It is not purchasing, PO, receiving, payable or invoice accounting. | **Full procurement/accounting is out of scope.** Do not expand the cost register into a purchasing system without approval. |
| Shop equipment/asset maintenance | No maintenance work-order, service schedule or asset register workflow is evidenced. | **Out of scope** for the repair-ticket EDP baseline. |
| Technician workload and performance reporting | Current workload/assignment summaries and repair milestone reporting exist, with known historical reassignment limitations. | **Basic operational workload is implemented/partial.** Performance scoring, productivity ranking and reassignment-aware historical analytics are not approved. |
| Branch-level operational comparisons | Branch-scoped operational reporting exists. A comparative management dashboard is not evidenced. | **Out of scope** unless a required assessment criterion calls for comparative branch KPIs. |
| Customer feedback/service satisfaction | No customer rating, survey or feedback workflow is evidenced. | **Out of scope** absent an explicit customer-feedback requirement. |
| Notification delivery monitoring | Automatic customer SMS/email delivery, delivery queues and retry monitoring are not implemented. The staff activity inbox is not an external notification service. | **Out of scope for current EDP.** Do not build monitoring for a delivery channel that is not implemented. |
| Management data export | No general export suite is evidenced. | **Out of scope** unless a specific required report/export format is documented. |
| Offline operating/business-continuity procedures | The application is online PHP/MySQL. Deployment recovery and backup notes are documented; offline transaction processing is not implemented. | **Offline application mode is out of scope.** Host backup/recovery controls remain deployment-specific documentation, not a feature backlog. |

## Approved delivery focus

The remaining work is verification and documentation, not feature expansion:

1. Close the application security endpoint/output-context review (#72).
2. Close financial/inventory reconciliation gaps and preserve policy boundaries (#70).
3. Complete report definitions, reconciliation and automated accessibility/responsive checks (#73).
4. Complete exact-head CI/repository review and record the branch-protection decision (#74).
5. Keep database/migration/recovery code verification closed under #71 unless a reproducible code defect appears.
6. Keep deployment-specific evidence under #67 explicitly outstanding until an actual deployment is proposed and its owner supplies evidence.

## Change-control rule

A candidate above may be reconsidered only when the project owner provides a traceable EDP requirement or assessment criterion. Record the requirement, acceptance condition, security/data implications and test before implementation. Do not add it solely because a commercial repair platform commonly has it.

No candidate in the out-of-scope rows is authorized for implementation by this document. No deployment, production migration or customer-data operation is authorized.

## Financial control scope decision

A signed daily cash drawer close/count/sign-off is **not established as an approved EDP requirement** in the current traceable scope. The approved baseline includes final billing, counter payment collection, refunds/corrections with independent approval, paid pickup, and the separate COD courier-remittance reconciliation. It does not define a daily drawer custodian, opening float, cutoff, denomination count, variance thresholds, manager sign-off, or cash-over/short disposition.

Therefore, a signed daily cash-close workflow is **not required for the current EDP baseline and is not authorized for implementation in this integrity pass**. Do not describe the existing gross counter-receipts report or COD remittance review as a daily drawer close. If a written assessment criterion later explicitly requires cash-up, first approve the operating policy and acceptance rules, then design and test it as a separately scoped change.

---

## Section: requirements-traceability.md

# Requirements traceability — working audit

Audit branch: `integrity-review-2026-12-04`  
Status date: 5 December 2026 · latest documentation checkpoint: `31634ac7a1b09a86ebfb2d03a70b3ba83983ce5f`. Integrity CI run [47379371261](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47379371261) passed all five jobs on parent checkpoint `1a1de5c08bc329f71fedec90470f8c8d9a8b87a1`. The report browser workflow failed on `6fe2ffc` because its balance assertion expected PHP 90.00 while the fixture and rendered aggregate are PHP 120.00; the stale assertion was corrected in `e7d657f`, and the corrected browser run is pending. Do not treat earlier workflow evidence as a pass on this latest checkpoint.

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
| Staff login and role/branch access | Implemented / evidence recorded | `app/auth.php`, `users`, `user_branch_assignments`; `tests/staff-consoles.php`, `tests/staff-activity.php`, `tests/mvp-single-ticket-journey.php` | Disposable role/branch denial and cross-role workflow tests passed in staff activity run [46348825204](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46348825204). Production session/cookie and host configuration remain unverified. |
| Admin creates and manages staff | Implemented / evidence recorded | `docs/staff-management.md`; `tests/staff-management.php`, `tests/staff-browser.mjs` | Cashier is available in the staff-management role selector and documented onboarding flow; cashier backend/browser authorization remains covered by the role-specific regression suites. |
| Intake drafts, device details, damage/problem selections, evidence, signed-form acknowledgement | Implemented / evidence recorded | `docs/ticket-issuance.md`; `tests/ticket-issuance.php`, `tests/ticket-issuance-browser.mjs` | Confirm current acceptance checklist against the original Sogod prototype workflow. |
| Ticket issue, short public code and PIN-based portal access | Implemented / evidence recorded | `docs/ticket-issuance.md`, `docs/customer-tracking.md`, schema `portal_code` / `portal_pin_hash`; `tests/public-tracking.php`, `tests/public-browser.mjs` | Short-code/PIN customer estimate decision browser flow and public portal regression passed in the latest dashboard run [46348825246](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46348825246). Production rate limiting and hosting configuration still require deployment-specific verification. |
| Customer tracking: status, branch custody and customer-safe updates | Implemented / evidence recorded | `docs/customer-tracking.md`; customer tracking browser tests | Verify no private notes, contact data, serials, signatures or internal storage details leak. |
| Manager assignment and technician queue/workload limits | Implemented / evidence recorded | `app/console/repository.php`, `app/console/workspace.php`; `tests/staff-workspace.php` | Test verifies configurable active-device limit, assignment rejection at capacity, and capacity freed by cancelled work. Concurrent assignment serialization is implemented by locking the technician row; a dedicated parallel race test remains desirable. |
| Technician diagnosis, repair start time, progress and private notes | Implemented / evidence recorded | `app/console/repository.php`, `views/console/device.php`; `tests/staff-workspace.php`, `tests/consoles-browser.mjs` | Backend test verifies first repair-start timestamp persists across pause/resume. Browser suite verifies private-note visibility and replay/CSRF rejection. |
| Estimates, revisions, expiry, customer approve/decline | Implemented / evidence recorded | `docs/quote-and-approval.md`, `app/public/tracking.php`; `tests/public-tracking.php`, `tests/public-browser.mjs` | Customer decisions are PIN-authenticated and tied to the exact current revision; expired, superseded, wrong-PIN and cross-ticket attempts are rejected. Staff-recorded decisions remain supported. This is credential-based consent evidence, not an electronic signature; attachments and post-start change orders remain out of scope. Browser acceptance passed in [run 46348825246](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46348825246). |
| Customer conversations and upgrade/customization/cancellation requests | Implemented / evidence recorded | `app/customer/interactions.php`; `tests/customer-interactions.php`, `tests/customer-interactions-browser.mjs`, `tests/mvp-single-ticket-journey.php`; [integrated cross-role CI run 46347004647](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46347004647) | Browser coverage includes customer submission/reply, staff reply and review, cancellation request boundary, safe text rendering and 320/390/768/1440px layouts. The integrated one-ticket test now carries a customer storage-upgrade request through technician review, manager approval and a revised estimate. Approval intentionally does not itself change repair work, cancel a ticket, reverse a bill or issue a refund; a separate authorized workflow is required. Attachments and notification delivery remain missing. |
| Technician parts requests and manager review | Implemented / evidence recorded | `app/parts/requests.php`; `tests/repair-part-requests.php`, `tests/repair-part-requests-browser.mjs`, `tests/mvp-single-ticket-journey.php`; [integrated cross-role CI run 46347004647](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46347004647) | The same fictional ticket now includes a technician SSD request, manager acknowledgement/resolution and a revised estimate. Requests are needs records only: they do not reserve, purchase, receive or move stock. Inventory/purchasing remains a separate controlled workflow. |
| Repair completion, independent QA, ready-for-pickup and history/archive | Implemented/evidence recorded | `app/console/repository.php`, `admin/device.php`, `views/console/device.php`, `database/migrations/repair_qa.sql`; `tests/staff-workspace.php`, `tests/mvp-single-ticket-journey.php`, `tests/payment-browser.mjs`, `tests/intake-cross-role-browser.mjs`; integrated full workflow passed in [CI run 46347004647](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46347004647) | Completed/cancelled records remain in paginated history. Admin/Manager QA records reviewer, timestamp, result and note; pass releases Testing to Ready for pickup, fail returns it to In repair with a required reason. Technician QA and self-approval are denied. Scope is a simple final sign-off with a free-text note, not a configurable device-specific checklist or QA evidence-attachment workflow. Positive cross-role browser flow and customer-visible outcome passed in CI runs [46241803820](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46241803820) and [46242112100](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46242112100). Dedicated disposable-database regression for pass/fail, required failure reason, technician denial and self-approval denial passed in job `repair-qa-regression` of [46245027715](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46245027715). |
| Final bill, cashier ticket-code lookup, counter cash and pickup handover | Implemented / evidence recorded | `app/console/workspace.php` (`consoleCashDesk` searches ticket code, portal code and bill number); `app/payments/repository.php`; `tests/staff-workspace.php`, `tests/payment-pickup.php`, `tests/payment-browser.mjs` | Cashier search, partial settlement, overpayment refusal, unpaid-handover refusal, multi-device readiness and paid pickup are covered. The payment/pickup and COD suite has dedicated disposable MySQL and Chrome workflows; current-branch full dashboard/public/branch/single-ticket journey and restore passed in [run 46350089072](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089072); payment/pickup browser regression passed in [run 46350089086](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089086). |
| Bill corrections, refunds, unpaid void/reissue and whole-ticket cancellation checkout | Implemented / evidence recorded | `app/payments/repository.php` (`cashVoidUnpaidBill`, `cashIssueFinalBill`, `cashRecordBillChange`); `views/payments/desk.php`; `tests/payment-pickup.php`; `tests/payment-browser.mjs`; `docs/system-gaps.md` | Admin/Manager may void only an unpaid issued bill on an open ticket with no prior bill changes or active delivery. Original lines and audit history remain; replacement is a new bill version using current approved estimate snapshots. Paid bills require the correction/refund workflow. PHP and browser void/reissue acceptance and individual dialogue screenshots passed in [PHP shop workflow run 46345361090](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46345361090). |
| Administrator audit history for cross-role events | Implemented / evidence recorded | `app/console/audit_history.php`; `admin/audit-history.php`; `tests/admin-audit-history.php`, `tests/admin-audit-history-browser.mjs`; [Staff activity CI run 46347004647](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46347004647) | Read-only, branch-scoped history now includes customer conversations/service requests and technician part-request creation, acknowledgement, decline and resolution. It omits message bodies, request reasons, review notes, resolution notes and raw audit before/after data. Disposable-DB privacy/branch-scope assertions and the desktop/mobile Requests-filter browser dialogue passed in [Staff activity CI run 46347860721](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46347860721); individual audit-history screenshots are retained in artifact `repairtrack-admin-audit-history-dialogues`. |
| COD dispatch, courier assignment, delivery attempts, collection and remittance | Implemented / evidence recorded | `docs/cod-delivery-design.md`, `docs/system-gaps.md`; `tests/cod-delivery.php`, COD browser suite | Current-branch COD PHP and Chrome regression passed in [run 46350089086](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089086); individual courier, cashier-remittance, manager-review and customer-tracking screenshots are retained in the `cod-delivery-dialogue-screens` artifact. Shortage repayment is confirmed only after a manager physically verifies returned cash; overage variance is accepted only after manager verification. No automatic ledger adjustment or generic follow-up disposition. Per-device split return and other post-dispatch exceptions remain outside the pilot. |
| Parts reservation, installation, returns, quarantine, stocktake and transfer | Partial (controlled pilot) | `docs/system-gaps.md` | Price-aware approval thresholds, lot-level provenance and full purchasing/accounting are deferred. |
| Branch/location administration and shared map | Implemented / automated acceptance passed | `admin/branches.php`, `app/staff/branches.php`, `views/staff/branches.php`, `database/migrations/branch_coordinates.sql`, `docs/branch-management.md`; `admin/locations.php` remains storage-bin/workbench setup | Admin branch profile create/edit/activate/deactivate is audited and protected against deactivation while open tickets or active staff assignments remain. Optional coordinates are validated and saved. Verified branches appear together on a Leaflet/OpenStreetMap map, with Google Maps navigation links per branch. Missing coordinates remain unmapped. Branch backend and browser acceptance, marker initialization, CSRF and 390px/320px layout checks passed in [CI run 46329256322](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46329256322). Live external tile delivery was not tested in CI. Operating hours, coverage and transfer wizard remain out of scope. |
| Admin analytics: repair trends, damage causes, upgrades and workload | Partial / structured request categories implemented; disposable-CI acceptance passed | `app/console/reports.php`, `views/console/reports.php`, `tests/staff-reports.php`, `docs/system-gaps.md` | Existing intake problem and visible-damage selections are aggregated by branch and period. Upgrade/customization requests require an explicit category (memory, storage, battery, display, cooling, network, software or other); optional details remain in the subject field. The report groups only explicit categories, while older NULL-category requests and free-text subjects remain unclassified. Additive migration, backend regression and customer/staff browser dialogues passed in [run 46334267633](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46334267633); Admin demand-report desktop/mobile acceptance previously passed in [run 46333749442](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46333749442). The full role/branch, pagination, empty-state, no-JavaScript, 320–1440px responsive and report-page accessibility browser suite is now wired into `.github/workflows/demand-analytics-browser.yml` via `tests/reports-browser.mjs`; latest run pending. This is disposable-CI evidence, not production migration certification. Reassignment-aware historical workload remains incomplete. |
| Staff activity inbox and automatic customer alerts | Staff inbox implemented / evidence recorded; customer alerts missing | `app/console/activity.php`, `app/console/audit_history.php`, `tests/staff-activity.php`, `tests/admin-audit-history.php` | Staff activity inbox, unread counts, read receipts and administrator audit history are implemented and regression-tested. Customer SMS/email/push delivery, subscriptions, retries and failure handling are not implemented. |
| Printed QR link for tracking | Implemented / evidence recorded | `js/tracking-qr.js`, `tests/tracking-qr-browser.mjs`, `docs/system-gaps.md` | Printed QR opens the private tracking-code flow; the separate PIN remains required. A dedicated in-app camera scanner is not implemented. |
| Responsive role views and mobile navigation | Implemented / automated evidence recorded; human accessibility acceptance pending | `tests/payment-browser.mjs`, `tests/cod-delivery-browser.mjs`, `tests/public-browser.mjs`, `tests/admin-audit-history-browser.mjs`, `tests/mvp-overview-browser.mjs` | Current-branch dashboard, public tracking and branch-map browser jobs passed in [run 46350089072](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089072); payment/COD and mobile workspace browser checks passed in [run 46350089086](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089086). Staff activity regression passed in [run 46348825204](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46348825204). These do not replace manual screen-reader, keyboard-only and contrast review. |
| Account/device/parts image upload and hover previews | Partial | `app/intake/evidence.php`, `admin/intake_evidence.php`, `app/inventory/evidence.php`, `admin/stock_evidence.php`; `tests/stock-evidence.php` | Intake condition photos and signed forms are validated JPEG/PNG stored outside the web root and served only after branch authorization. Inventory loss/recovery evidence accepts validated private JPEG/PNG/PDF, with checksums, audit and cross-branch manager authorization; PDFs download rather than render inline. Separate staff-account, customer/device profile and inventory-part catalog images plus hover previews are not implemented/evidenced. |

## Non-functional and release requirements

| Requirement | Status | Notes |
|---|---|---|
| Prepared statements, CSRF, role/branch checks, stale-write guards | Implemented / verification pending | Re-run security and authorization suites; this is not a public-deployment certification. |
| Customer portal privacy and no-cache/referrer protections | Implemented / verification pending | Re-test portal headers, rate limiting, session expiry and data disclosure. |
| MySQL migration rehearsal | Implemented / disposable CI evidence; target-host version unverified | `tools/migrate.php`, `tests/migrations.php`, `.github/workflows/integrity-ci.yml` | Fresh schema, two representative legacy profiles, migration idempotency, locking/cancellation and interrupted-index recovery passed in disposable CI. Host-specific version/grants remain deployment evidence, not an EDP UAT gate. |
| Backup and restore rehearsal | Implemented / disposable CI evidence; production operations unverified | `tests/mvp-backup-restore.sh`, `docs/mvp-recovery-rehearsal.md` | Synthetic SQL and private evidence were restored into a separate disposable database and directories. Exact-head integrity CI run [47354653019](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47354653019) passed. This does not verify production encryption, offsite retention, host ACLs, RPO/RTO or real restore permissions. |
| Production HTTPS, mail delivery, monitoring and retention policy | Missing / release blocker | Local mail sink or local test success does not prove production delivery. |
| Production deployment | Deferred | Current hosted deployment is not an acceptance target; do not expose real customer data. |

## Source verification completed in this pass

- Technician capacity, first repair-start timestamp persistence, queue/history separation, pagination and cashier lookup by five-character tracking code are backed by `tests/staff-workspace.php`.
- `admin/locations.php` is a real scoped storage-location management screen, but not a branch-management screen.
- Dashboard KPI tooltips include date and count; the seven-day console trend counts first repair starts. Admin/Manager reports aggregate existing structured intake problem and damage choices and count upgrade/customization requests by explicit category. Legacy free text remains unclassified. The request-category migration/backend/customer-browser regression passed in [run 46334267633](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46334267633); demand-report desktop/mobile browser acceptance passed in [run 46333749442](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46333749442). Historical reassignment-aware workload remains missing.

## Documentation consistency review

Canonical roles are SUPER_ADMIN, BRANCH_MANAGER, FRONT_DESK, TECHNICIAN, COURIER and VIEWER. Older staff guides and acceptance scenarios may still use ADMIN, MANAGER, INTAKE_AGENT or CASHIER terminology; treat these only as legacy labels/aliases and use `docs/role-permissions-and-workflows.md` as the policy source. This audit and the linked current-branch status/security/database documents supersede older milestone snapshots. The hosted pilot remains outside source-branch acceptance.

## Coverage calculation

No defensible single percentage is assigned in this working audit. A percentage requires a frozen, weighted acceptance checklist and repeatable evidence per requirement. Counting every feature equally would distort the result (for example, a QR convenience feature should not weigh the same as ticket custody, payment integrity or customer privacy). The earlier 68% functional / 55% verified figures are provisional estimates, not measured coverage.

## Remaining work and release gates

1. Finish the open #72 endpoint × role × method negative-test matrix, including inactive-account and deactivated-branch cases; complete the contextual output review.
2. Finish #70 financial/inventory exception reconciliation and document policy-dependent cash-close limitations without inventing operational rules.
3. Finish #73 operational-screen responsive/accessibility and report-scope review; preserve explicit definitions for gross counter receipts, outstanding balances and intake-to-return time.
4. Finish #74 exact-head checks for relevant supplementary workflows, dependency/action review and a repository enforcement decision. Branch protection is currently disabled, so CI is not an enforced merge blocker.
5. The candidate-by-candidate #75 scope disposition is documented in `edp-scope-reconciliation.md`; the issue remains open for final review/closure. Do not implement excluded proposals without a new traceable requirement.

The 34-case [manual UAT checklist](mvp-uat-checklist.md) is retained as an optional human walkthrough/reference, not a project completion gate. Windows/XAMPP-specific rehearsal is not required. Human accessibility review remains a documented limitation, not a reason to misstate automated evidence. Production HTTPS, mail relay, monitoring, host/source/config exposure, actual grants, retention and production recovery remain deployment-only requirements until deployment is proposed and an owner supplies evidence. No production migration, merge or deployment is authorized.

---

## Section: requirements-traceability-current.md

# Legacy requirements traceability pointer

This file previously described the 22 November 2026 `MVP-Stabilization` checkpoint and draft PR #56. Its status table is historical and must not be used to assess the current development branch.

For the current source-backed audit, implementation status, automated evidence and remaining acceptance gates, use [Requirements traceability — working audit](requirements-traceability.md).

Current audit branch: `MVP-Cross-Role-Browser-Evidence-2026-11-29`  
Checkpoint: 30 November 2026  
Application source checkpoint: `01e0068c36a89a935ba8a4a9573f9f9a42221984`  
Current-branch regression: dashboard/public/branch/full-journey [run 46349529496](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46349529496); payment/pickup/COD [run 46349557296](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46349557296).

This is a development/academic test build, not a production release certificate. Production deployment, host-specific migration and recovery, real mail delivery, manual stakeholder UAT and accessibility sign-off remain separate gates.

---

## Section: system-gaps.md

# RepairTrack remaining gaps and scope boundaries

**As of:** 4 December 2026  
**Applies to:** integrity-review-2026-12-04  
This replaces older gap inventories that described previous main/prototype milestones. Feature status is branch-specific; do not infer the state of the older hosted pilot.

## Implemented workflows

The current branch contains the integrated PHP workflows for staff authentication and branch scope, intake and ticket issuance, private customer tracking, estimate revision/approval, technician assignment and repair progress, independent QA, parts requests/installation/returns, final billing, counter cash and paid pickup, eligible bill void/correction/refund approvals, COD delivery/remittance, device custody transfer, controlled inventory operations, staff activity/audit views and operational/financial reports.

See [current system status](current-system-status.md) and [role permissions and workflows](role-permissions-and-workflows.md) for the current feature and role baseline.

## Remaining required integrity work

| Area | Remaining work |
|---|---|
| Application security (#72) | Complete endpoint-by-endpoint role/method/direct-access review, remaining inactive-account/deactivated-branch negative tests, full contextual HTML/URL/document output review, and decide whether PDF sanitization/CDR is justified. |
| Financial and inventory integrity (#70) | Continue source-ledger reconciliation and edge-case regressions. Define cash drawer close/count/sign-off only if the owner approves a policy; do not invent variance rules or responsibilities. |
| Reporting and usability (#73) | Keep metric semantics explicit. A consolidated inventory movement report and full inventory asset valuation are not current implemented reports. Human UAT/accessibility evaluation remains deferred by project constraint. |
| Repository/CI (#74) | Recheck relevant workflows on exact candidate SHA. Configure required status checks/branch protection manually if a protected merge is later intended. |
| Deployment readiness (#67) | Identify deployed revision and obtain redacted evidence for HTTPS/proxy, server rules, private storage ACLs, database grants/trigger definers, mail, scanner health, monitoring and real backup/restore controls. No deployment verification has occurred. |

## Known incomplete capabilities

- No automatic customer SMS/email notification delivery, subscription management or delivery retry/monitoring.
- No PDF content-disarm/reconstruction sanitization.
- No distributed multi-node rate limiter; current file-backed limiter is single-host.
- No cryptographic audit hash chain or external immutable audit sink.
- No approved audit/data retention schedule or automated purge.
- No end-of-day cash drawer close/count/sign-off workflow.
- No net counter-cash report, consolidated filterable inventory movement report, complete on-hand asset valuation or repair-start-to-completion duration metric.
- Some partial-run/device transfer exception paths and complete purchasing/lot-level provenance/accounting are not implemented.
- No online payment integration or in-app digital signature capture.
- Tracking PIN uses a predictable phone suffix and is not strong identity verification.

## Excluded proposals

Do not add warranty/claims platform, full procurement/ERP/GL/tax integration, loyalty/rewards, marketing CRM, native mobile apps, biometric signing, AI diagnostics, predictive analytics or SaaS tenancy unless a specific approved EDP requirement is documented. Issue #75 is a scope-assessment gate, not permission to implement a feature backlog.

## Deployment boundary

All host/provider requirements remain outstanding until independently verified. CI evidence uses disposable databases and synthetic records. No production migration, deployment, merge, live configuration change or customer-data operation is authorized by this document.

---

## Section: ticket-issuance.md

# Ticket issuance

## Workflow and wireframe

Draft → intake checks → confirmation → issued ticket receipt.

The draft editor links to an issuance page. On desktop, two columns place the saved customer/device summary beside the remaining intake checks. On mobile they stack. Required checks are a physical storage location, accessory checklist, an overall-condition photo, and an image of the customer-signed intake form covering condition and the shop's terms. If the draft has no serial number, record identifying details instead. The final confirmation shows the values and uploaded images before an Issue ticket button appears.

This first version accepts JPEG/PNG uploads of existing signed paperwork. It does not supply legal terms or draw signatures. Administrators must identify the actual terms version on that paperwork. A new draft accepts up to five devices. Each device has its own condition photo, accessory checklist and storage location. One signed form must cover every device. The accountable branch stays the same as the intake branch.

## Local setup (no schema migration)

Keep your existing database settings. Add these two entries from `config/config.example.php` to your ignored `config/config.php`:

- `intake_storage_path`: create an absolute private folder such as `C:/repairtrack-private/intake`, outside both `htdocs` and the project directory. PHP needs read/write access. Uploads never go in the public assets folder.
- `intake_hmac_key`: generate 32 random bytes once using `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`, then paste the 64 hexadecimal characters into this setting. Keep it private and stable; changing it changes duplicate fingerprints.

Enable PHP `fileinfo` alongside the existing extensions. Set `upload_max_filesize = 5M` and `post_max_size = 32M` or greater in the PHP configuration used by Apache, then restart Apache. Each JPEG/PNG image must be at most 5 MB, 20 megapixels and 6000 pixels on either side. File bytes and image metadata are checked; SVG, PDF and executable uploads are rejected. The system records an administrator's attestation that the actual signed form is legible and covers condition and terms. It does not recognize or legally verify a signature in an image.

Choose an active BRANCH_BIN or WORKBENCH location in the intake branch. The seed database provides example locations; no location-management UI is added here. Existing drafts with prior photos, accessories or acknowledgments are blocked for manual review rather than overwriting previous evidence.

## What changes when issued

A transaction locks the administrator, draft/customer and storage location, verifies the reviewed version, and then:

1. Assigns a random ticket code and device item code; sets ISSUED / OPEN and the Manila intake date.
2. Sets the accountable branch to the intake branch, device status to RECEIVED and custody to AT_LOCATION.
3. Records received/not-received accessories, overall-condition image metadata, signed condition acknowledgment and terms version.
4. Writes the nine intake gate results, the initial status event and an audit record.

Any failed database write rolls back all those records. Uploaded images are held privately during review; handled validation/write failures remove them. Only successful issuance keeps the referenced images. One-use, session-bound review keys expire in 30 minutes, and at most five open issuance forms are retained. The final POST uses server-stored reviewed values, so new POST fields cannot change the ticket silently. Draft/customer changes invalidate review; repeat issuance is rejected. Saving a draft separately before opening issuance avoids losing unsaved edits.

The duplicate fingerprint uses the normalized customer name, normalized serial (or device description/identifying marks), Manila intake date and the private HMAC key. A unique database index enforces that identity even if requests race. This is a same-day duplicate guard for records issued through this flow; it does not establish that differently described or older records refer to different physical devices. The administrator also checks existing workbench records.

The receipt is an authenticated, printable intake reference, not a bill. Public tracking is available after an authorized staff member issues or replaces the five-character private code and four-digit phone-suffix PIN from the ticket's tracking-access screen. Older 64-character tracking codes remain supported until replaced. Tracking access is separate from the receipt number; the code and PIN are shown only through the authorized one-time display flow. No plaintext tracking code or key is committed.

## Evidence access and cleanup

Private previews and saved evidence require an active administrator assigned to the ticket branch. Random stored filenames are never accepted directly from request parameters. Evidence responses are uncached and use fixed image content types, `nosniff`, and a restrictive content-security policy. Normal draft editing cannot modify issued evidence.

Expired reviews are cleaned on the next issuance request in that session. Closing the browser, losing a session, or a process crash can leave unreferenced uploads. Run `php tools/cleanup_intake_uploads.php` to preview images older than 24 hours that have no database references. Add `--apply` only to delete those orphaned images. The command preserves referenced evidence and recent review uploads. Back up the private folder together with the database and the local configuration key.

## File responsibilities

| File | Purpose |
| --- | --- |
| `app/intake/issuance.php` | Issue validation, duplicate fingerprint and database transaction |
| `app/intake/evidence.php` | Private paths, upload validation and temporary file cleanup |
| `admin/intake_issue.php` | Review state, CSRF checks and HTTP flow |
| `views/intake/issue.php` | Entry and confirmation screens, usable without JavaScript |
| `admin/ticket.php` | Read-only printable ticket receipt |
| `admin/intake_evidence.php` | Authorized image delivery |
| `tools/cleanup_intake_uploads.php` | Preview/delete abandoned, unreferenced images |

## Tests

`tests/ticket-issuance.php` runs only from CLI against a disposable `repairtrack_test_` database. It creates fictional drafts and test image evidence. `tests/ticket-issuance-browser.mjs` exercises real upload, review, issue, receipt and access flows with JavaScript disabled. Reuse the isolated setup documented in [admin milestone tests](admin-milestone.md), add the private folder/key settings, and set `REPAIRTRACK_PRIVATE_DIR` for the browser checks. Run the existing admin PHP tests, then the issuance PHP tests, then the browser suites. Test images are deliberately tiny fixtures, not customer signatures.

Electronic signature drawing and corrections to issued evidence remain outside this intake flow.

### Verified result

Passed on PHP 8.3.6, MariaDB 10.11.14 and Chromium using an isolated seeded test database:

- PHP syntax checks and the existing admin backend/browser regression suites.
- Required checks, invalid location, missing evidence, non-admin access and stale draft rejection.
- Full rollback after an injected late audit failure; successful ticket/device issuance and all nine gate records.
- Normalized same-day duplicate detection and repeat-issuance rejection.
- Real HTTP image uploads, rejection of executable text renamed as PNG, and cleanup of a partially uploaded pair.
- Expired-review cleanup, private preview access, denial of receipt/evidence access to an administrator from another branch.
- JavaScript-disabled review and issuance, printable receipt links, desktop/mobile layout and issued-draft edit protection.
- Cleanup dry-run followed by apply: abandoned old images removed; recent and database-referenced images preserved.

Windows/XAMPP and MySQL 8 have not been run here. Sample uploads in tests are fixtures; no real customer evidence or messages were used. Existing seed evidence paths are demonstrations and are not migrated into private storage by this feature.

---

## Section: intake-maintenance.md

# Changing the intake without rewriting the page

Read `workflow-blueprint.md` and open `wireframes/index.html` first.

| Change requested | Edit |
|---|---|
| Form arrangement, labels, help text | `views/intake/create.php` |
| Spacing, colors and responsive layout | `css/intake-wizard.css` |
| Step movement and review text | `js/intake-wizard.js` |
| Required fields, limits and choices | `app/intake/rules.php` |
| Table/column mapping and transactional writes | `app/intake/repository.php` |
| Request flow, redirects and error display | `admin/intake_create.php` |

The controller checks login and CSRF, reads known fields, validates them, saves a transaction, then loads the template. The repository uses ordinary PDO prepare/execute statements. There is no framework or dependency injection container.

Keep browser validation and server rules consistent. Changing an enum label does not change its stored value. A schema change needs a separate additive migration. Never put SQL, authorization decisions or secrets in a view or JavaScript. Do not use the wireframe role selector for real login.

This feature still saves one-device drafts. It does not issue tickets or implement customer access, new roles, pickup, chat or billing.

## Local checks before merging
1. Run PHP lint on the controller, both `app/intake/*.php` files and the view.
2. With the existing database, create a draft for a new customer and then an existing customer.
3. Submit invalid data after selecting an existing customer; its selection and all other values must remain.
4. Try a duplicate name; confirm a different person only after reviewing matches.
5. Tamper with branch ID and CSRF token; neither request may save.
6. Submit oversized fields directly; they must be rejected server-side.
7. Force a write failure in an isolated test database; no partial customer/ticket/device/audit rows may remain.
8. At phone/tablet/desktop widths, use Back, review condition/serial/arrival, and confirm the save redirects to the workbench.

---

## Section: quote-and-approval.md

# Quote and approval workflow

This branch builds on Staff-Workspace. Apply `database/migrations/staff_workspace.sql` if you have not already done so. This increment adds no tables or columns. Main and Simplified-System are unchanged.

## Daily use

1. Open a device and choose **Open estimate**. The device must have started diagnosis and must not have started repair.
2. A manager, administrator or assigned technician enters a short diagnosis/work description, labor amount, and optional combined parts/other charges in PHP. Review the calculated total, then save the draft.
3. Explain the exact revision and total to the customer using the branch's normal communication process. Check the confirmation, review, and mark it shared. This opens a seven-day response period; it sends no SMS or email.
4. A customer can approve or decline the latest unexpired shared revision directly through private tracking. An administrator, manager or intake agent can also record a response received at the counter, with the customer/representative name and private conversation reference. Technicians cannot record a staff-entered customer decision.
5. Recording a response returns the device to Diagnosing. Approval permits the assigned technician to select In progress when the device is at the branch. Rejection keeps that action blocked; it never cancels the ticket or releases the device. The customer timeline receives a short update without the private conversation reference.

## Revisions and limits

A revised estimate is a new draft, not an edit to the old record. The previous quote is superseded; its decision remains in history. Fresh approval is required. Expired pending estimates need a new revision. A quote cannot be changed after repair starts, including while repair is paused. Change orders are a later workflow.

Amounts use integer centavos for calculations, then database decimal values. New estimates contain at most three summary lines, quantity one: labor, optional combined parts, and optional other charges. This is a simple estimate, not item-level procurement. Zero-cost work is allowed when described. Parts estimates do not reserve stock. Quotes are not bills, cash collection records or receipts.

The latest estimate is shown with ten revisions per history page. Historical statuses and decisions remain visible. The customer portal can approve or decline the latest unexpired shared revision. The system does not yet provide attachments as proof of consent, quote export, or a detailed historical-revision viewer. A portal response is an audited action by the person holding the tracking credentials, not a drawn or verified electronic signature; a staff-recorded response remains the staff member's record of a conversation.

## Interface changes

The device page shows quote status and a direct next action. Estimate forms span desktop width and stack on phones. A four-step guide, review screen, clear totals and success/error messages explain progress. Optional revisions are collapsed until needed. Shared staff screens have consistent card borders, spacing, 44-pixel action targets and aligned search controls. Dashboard data cards stay still on hover; opaque card surfaces avoid costly blur layers on mobile. The public tracking flow now displays the current itemized estimate and accepts one approval or decline for that unexpired revision.

Form design references: [W3C form notifications](https://www.w3.org/WAI/tutorials/forms/notifications/) and [review/correction guidance](https://www.w3.org/WAI/WCAG21/Understanding/error-prevention-all.html).

## Safety and tests

Role/branch/technician assignments are checked again on writes. Device and quote rows are locked, stale versions rejected, and quote/items/status/audit changes committed together. CSRF and session review state protect form submissions; repeated confirmation cannot create a duplicate decision. Return navigation accepts known local list parameters only.

On a disposable `repairtrack_test_*` database, run `tests/staff-consoles.php` and `tests/public-tracking.php` first, then `tests/quotes.php`. The quote fixture deliberately resets its test device for browser testing; never run it against real data. Run `tests/quotes-browser.mjs` with Playwright and the same local environment variables documented in `staff-workspace.md`.

Tests cover exact totals, invalid amounts, role/branch boundaries, stale edits, expiry, declined/approved repair gates, immutable decisions, review/edit/save, replay and CSRF rejection, escaped text, no-JavaScript access and widths from 320 to 1440 pixels. The public tracking browser suite also signs in with a five-character code and phone-suffix PIN, submits an estimate approval with a customer comment, verifies the saved customer-facing status and confirms the decision controls cannot be replayed. Invalid PIN and cross-ticket decision attempts are rejected in the disposable PHP test. The approval dialogue and resulting state are retained as separate mobile screenshots in the MVP stabilization artifact. Local tests do not replace deployment checks on your XAMPP/MySQL version.

## Next work

A customer can approve or decline the current unexpired itemized estimate from private tracking; staff-recorded responses remain available when the customer responds at the counter. The customer's optional response comment is attached to that estimate decision; it is not a persistent chat or general-purpose conversation. A manager can issue the final bill after every device is ready with an approved estimate, and cashiers record counter cash and confirm paid pickup. Proof attachments for consent, changes after repair starts, COD and refunds remain separate work.

---

## Section: repair-parts-request-workflow.md

# RepairTrack — internal repair parts request workflow

**Development:** `Repair-Parts-Request-Workflow`, based on `MVP-Stabilization` commit `23261715`. This draft integration is not approved for deployment. The corresponding `repair_part_requests` table and migration originated on the stabilization branch; the workflow adds server-side actions, role-specific pages, tests, and navigation.

## Purpose and boundaries

Assigned technicians may document a real repair's needed part, quantity, and reason. Managers or administrators with an assignment to the repair's accountable branch may acknowledge, decline, or resolve that request. This is an **internal needs register** only. **Acknowledged does not mean purchased**, **resolved does not mean installed**, and neither action represents customer authorization, a quote, a hold, a purchase order, an inventory movement, cash handling, or an automatic repair stage change.

Only issued tickets with an open case and device state `DIAGNOSING`, `AWAITING_PARTS`, or `IN_PROGRESS` allow creation. Technician ownership of the device is rechecked under a lock at submission. Managers can only review requests whose original `branch_id` still matches the accountable repair branch they are authorized to manage. Changes to whole-ticket ownership do not silently move historic requests to a different branch.

## Workflow and code

1. Technician opens an assigned repair, then **Open part requests**, enters a part description (3–160 characters), positive quantity (up to 9,999.999), and reason (10–500 characters), then reviews and confirms.
2. Manager or administrator sees the assigned-branch request register, opens a request, and records **Acknowledge** (optionally with a note) or **Decline** (10–500 character note required).
3. An acknowledged request may be **Resolved** with a substantive note. Declined and resolved requests remain recorded, and cannot be silently reopened or overwritten.
4. Status writes require an expiring one-use form, session-bound CSRF token, current active role and branch, a row lock, request version check and atomic audit entry. A repeated or stale decision is rejected.
5. Staff can search no customer records from this feature. The tracking endpoint, payment and inventory code are unchanged.

**Files:** `app/parts/requests.php` (state transitions, scoping, transactions), `admin/part_requests.php` (review forms and CSRF), `views/parts/requests.php` (responsive UI), `views/console/device.php` and `views/workspace/navigation.php` (links), `tests/repair-part-requests.php`, `tests/repair-part-requests-browser.mjs` (disposable MySQL and Chrome regression). `database/repair_part_requests.sql` is pre-existing on the base branch; no new migration file has been invented.

## Regression and human acceptance

The branch-specific `.github/workflows/mvp-stabilization.yml` quote matrix executes PHP lint, role/branch denials, invalid amounts, optimistic concurrency, audit rollback, successful review/resolve and Chrome technician/manager interactions. The existing public tracking, quote and single-ticket billing/restore journeys must still pass. Record **exact run and commit SHA**, and correct any failure before review.

Human UAT is still required: use fictional technician and manager accounts; submit a request, verify only authorized roles see it, decline one, acknowledge and resolve another, repeat a stale form, and check no stock/quote/transfer/payments change. Reassign the technician and move a **whole** ticket in a disposable test to confirm the original branch does not leak its historic request to a new, unrelated branch. Complete Windows/XAMPP and hosted security checks separately.

## Known limitation

This first implementation intentionally does not contain procurement vendor details, purchase approvals, physical delivery evidence, stock transfers/reservations, customer alerts or per-part QR. It does not automatically unblock a repair in `AWAITING_PARTS`; a technician must follow the existing quote, stock and repair-stage workflow. Do not substitute the request status for inventory evidence.

**No approval to merge or deploy** is implied by passing CI.

---

## Section: payment-and-handover.md

# Counter payment and pickup

This workflow completes the staff process after a repair is approved and tested. It uses the existing quote, bill, ticket, status-event, custody-event, and audit tables, plus one append-only `repair_bill_payments` table.

## Staff flow

1. A manager or administrator opens a ticket from a device that is ready for pickup.
2. The system checks that every device on the ticket is ready, stored at its assigned branch, and has a current approved estimate.
3. The manager reviews and issues one final bill for the ticket. Reopening the action returns the existing issued bill instead of creating a duplicate.
4. A cashier searches by ticket code, tracking code, or bill number and records the physical cash received. Partial payments are allowed; overpayments are rejected.
5. Once the remaining balance is zero, staff records who collected the device and confirms that the customer checked the device and accessories.
6. The system marks every device completed and in the customer's custody, records status and custody history, closes the ticket, and writes an audit event.

Every action is branch-scoped, requires an active staff account and CSRF token, and is checked again on the server. Review forms carry a one-use session token and record version. If the bill changes during review, staff sees current totals and must review again.

## Database upgrade

Fresh installations already include `repair_bill_payments` in `database/schema.sql` and `tests/fixtures/demo/create_demo_database.sql`. Existing installations should be backed up, then upgraded with `php tools/migrate.php --apply`. The migration runner reports and applies `payment_handover.sql` along with any earlier pending staff migrations. It does not create a new database.

## Scope

Counter cash and COD are recorded through their separate workflows; online payments, tax, discounts and digital signatures are not implemented. Paid bills are corrected through the append-only correction/refund ledger. An administrator or manager may void an issued bill only when it has no payments or prior corrections/refunds, the ticket remains open, and no delivery is active. The void reason, timestamp and actor audit are retained; the original bill and line snapshots remain untouched. A replacement is a new bill version built from the current approved estimates, not an overwrite of the voided record. Paid bills cannot be voided; they must use the correction/refund workflow. The disposable payment regression covers role denial, void history preservation and replacement version creation; live deployment and production data were not used.

---

## Section: cod-delivery-design.md

# Cash-on-delivery and delivery handover design

## Purpose

Add a controlled delivery option after a repair has passed testing and the customer has received an issued final bill. COD means the courier collects the remaining bill balance in physical cash at the customer's address, then records the handover. It is not an online payment method and does not bypass the existing cashier/bill workflow.

Implementation checkpoint: approval was received. The additive migration is included in both fresh-install schema and existing-database upgrade paths; CI migration and service regressions pass. Manager assignment, courier delivery, physical return, cashier remittance and independent manager review are implemented on the development branch. Cross-role browser regression now passes for manager assignment, courier dispatch/COD, cashier remittance receipt, manager review, customer portal delivery status and 360/390px mobile layouts. Eleven dialogue screenshots are retained in the `cod-delivery-dialogue-screens` CI artifact (run `46238259670`). No live database has been migrated.

## Current baseline

- Final bills are issued by ADMIN/MANAGER from approved estimates.
- CASHIER, MANAGER and ADMIN can inspect bills and record counter-cash payments.
- Partial payments are supported; overpayment is rejected.
- Pickup closes a ticket only when the bill is fully paid and all devices are ready and physically present at the accountable branch.
- Courier branch-transfer manifests remain separate. A new customer-delivery workspace now assigns ticket delivery runs to branch couriers and records delivery attempts and COD collection.
- Fresh installs and the development migration extend `repair_bill_payments.payment_method` with `CASH_ON_DELIVERY` and link each COD payment to one successful delivery attempt. Existing counter-cash rows remain unchanged.
- `ticket_operational_events` already records delivery-related event types, but it is not a complete delivery assignment, custody or COD reconciliation workflow.

## Proposed user journey

1. Customer requests delivery; staff confirms the destination and delivery contact through an authorized staff interaction. Do not expose the customer's address in public tracking.
2. Manager verifies every device is `READY_FOR_PICKUP`, at the accountable branch, and has a current issued bill. Manager assigns a courier and creates a delivery run.
3. Courier receives a manifest with only the assigned delivery details and the outstanding amount. Courier cannot change the bill, quote or customer contact record.
4. Courier records each attempt with timestamp and a controlled outcome: delivered, customer unavailable, address issue, customer declined, or other exception. Notes are length-limited; public visibility is explicit.
5. For a successful COD handover, courier records the exact cash received. Server rechecks the live bill balance under lock, rejects zero/overpayment/duplicate collection, and records the payment against the assigned delivery attempt.
6. Dispatch moves every included device into the branch's transit custody location. Failed attempts leave it in transit and unpaid. A successful exact-balance COD attempt, recipient confirmation and condition check atomically mark devices `COMPLETED`, move custody to `WITH_CUSTOMER`, close the ticket and append custody/status/operational/audit history.
7. Courier returns collected cash to the cashier/manager. A separate cash remittance record reconciles courier collections against cash received by the branch. A COD payment is not considered reconciled merely because the courier marked a delivery complete.
8. Failed delivery keeps the bill unpaid and the device in courier transit custody. A manager must physically confirm the return to a branch bin/workbench before the run can be closed and a new run or counter pickup can proceed.

## Minimal data changes proposed

The implementation should reuse the existing bill, payment, custody, status and operational-event history. Avoid a second bill ledger.

The additive migration `database/migrations/cod_delivery.sql` and fresh-install `database/schema.sql` now define:
- Extend `repair_bill_payments.payment_method` with `CASH_ON_DELIVERY`.
- Add a nullable link from a COD payment to its successful delivery-attempt record, with a foreign key and uniqueness rule so one attempt cannot collect twice.
- Add a one-ticket delivery-run/manifest record with branch, assigned courier, private destination/contact snapshot, delivery status and assignment/dispatch/return timestamps.
- Add delivery-run items linking the run to each ticket device and bill, plus append-only per-attempt outcome, recipient confirmation and cash-collected snapshots.
- Add a cash-remittance record linking courier, delivery run and independent cashier/manager receipt, including expected amount, counted amount, variance reason and reviewer.
- Keep customer addresses and phone numbers out of QR codes, public URLs, public timeline payloads and logs.

The migration uses a dedicated attempt table because the COD payment needs a stable, unique foreign-key target; existing status, custody and audit histories remain the source of truth for repair state and handover. Failed attempts remain attempt records on the same open run item, not a terminal item state.

## Permission rules

- ADMIN/MANAGER: assign and reassign delivery runs, resolve exceptions, review reconciliation variances.
- COURIER: view only assigned runs; record attempts, recipient confirmation and cash physically received. Cannot edit bills, alter payment totals, refund, or reconcile their own remittance.
- CASHIER: independently acknowledge cash returned by courier and record the counted amount; cannot rewrite the courier's original collection.
- VIEWER/INTAKE_AGENT/TECHNICIAN: no COD collection or delivery assignment rights.
- All reads and writes must re-check active account, branch assignment, current assignment, CSRF, state/version and ticket/device scope server-side.

## Required safeguards

- Lock bill, delivery run and affected devices in a consistent order inside one transaction.
- Recalculate remaining balance from append-only payments and bill corrections/refunds; never trust a posted balance.
- Require exact cash amount equal to the current remaining balance for final COD handover in the first release. Do not allow partial COD handover or overpayment.
- Use an idempotency key and unique constraints for payment and handover. Replays must not double-collect or close twice.
- A successful delivery is impossible while any device is not ready, is in transit/unknown custody, or is not included in the assigned run.
- Failed attempts do not change payment or completion state.
- Reassignment revokes the prior courier's ability to update the run.
- Cash remittance is a separate, independently acknowledged action; variance requires a reason and manager review.
- Customer-facing updates contain only a safe summary, not destination address, phone, cash-handling notes or staff-only details.

## Acceptance tests

1. Manager can assign a ready, fully billed ticket to a courier in the correct branch.
2. Unauthorized courier cannot view or update another courier's run or another branch's ticket.
3. Courier can record each permitted failure outcome; none changes the bill balance, repair status or custody to customer.
4. Courier cannot record COD for an unpaid/voided/overpaid/stale bill, an unready device, or an incomplete ticket run.
5. Successful COD records exactly one payment equal to the current balance and links it to one delivery attempt.
6. Duplicate submit, stale version, concurrent collection and reassignment races cannot double-record cash or hand over twice.
7. Successful recipient confirmation completes the devices and ticket only after payment and custody checks pass.
8. Cashier can independently reconcile the courier's cash; mismatch is retained with reason and manager review, not silently adjusted.
9. Customer tracking shows a safe delivery milestone but never the address or private cash notes.
10. Desktop/mobile browser tests cover manager assignment, courier attempt, failed delivery, successful COD, cashier remittance and exception review, with individual screenshots per dialogue.

## Out of scope for the first COD release

- Online payment, card processing, wallets or payment-provider integrations.
- GPS/live courier tracking, route optimization, proof-of-delivery photos, signature capture and SMS automation.
- Partial COD, multiple cash collectors on one delivery, split tender, tips or overpayment.
- Accounting general ledger, tax invoicing, insurance claims and automatic bank deposits.

## Approval boundary

Approval received. The migration, role-scoped service, manager/courier/cashier workspace, custody handling and remittance review are implemented on the development branch. CI migration and PHP service regressions pass; browser evidence is still pending. No production database or hosted deployment has been changed.


## Remittance discrepancy decision

A cashier's counted amount and the courier's original collection remain immutable evidence. After the cashier receives the cash and a different manager reviews the remittance, a second manager-only decision may be recorded for a genuine mismatch:
- `VARIANCE_ACCEPTED`: available only when the counted amount is greater than the expected collection; it records a manager-verified overage without posting an accounting adjustment.
- `REPAYMENT_CONFIRMED`: available only for a shortage after the manager verifies the returned cash.
- A shortage that has not been repaid remains visibly unresolved. Staff must not close it with a generic follow-up decision; record the final decision only when evidence exists.

The decision is stored separately from the remittance and payment tables. It does not change the COD payment, expected amount, counted amount, bill balance, or cash ledger. A manager cannot decide a discrepancy if they were the courier or the cashier who received it. Every decision requires a note and audit event.

---

## Section: customer-tracking.md

# Customer tracking and console workflow

This increment is based on Simplified-System. It brings the prototype's customer entry point, service overview, repair status, custody and timeline into the PHP application. Data comes from MySQL, not browser demo storage. The staff workspace update requires `database/migrations/staff_workspace.sql`; see `staff-workspace.md`.

## Staff → customer → technician

1. An admin, manager or intake agent opens an issued receipt in an assigned branch. From a device screen, choose **Receipt and customer tracking access**.
2. Confirm replacement and create a private tracking code. Copy or print it for the customer. It is shown once; previous codes stop working. Stale sharing forms are rejected. Existing and seeded tickets use the same action.
3. The customer opens the public home page, chooses **Track your repair**, and enters the code and the last four digits of their recorded phone number as PIN (legacy long codes do not require a PIN). An RT receipt number alone does not grant access.
4. The customer sees model, current stage, branch-level custody, customer-visible history and branch phone when recorded. Contacts, serial numbers, shelf locations, private notes, signatures, photos and staff account details stay private.
5. The assigned technician adds a **Private work note**, a **Customer-visible update**, or a permitted stage change. When a customer delivery is arranged, the portal also shows its safe delivery stage and recorded attempt timestamps. It never displays the destination address, recipient phone, courier identity, or private delivery notes. The review screen separates the two messages. Customer messages and stage changes appear in tracking; private notes never do. When a current estimate is shared, the customer can approve or decline that exact revision from the portal. Approval releases the customer-decision stage for branch scheduling; declining keeps the device paused for branch follow-up and records a customer-visible timeline event without implying that diagnosis or repair work resumed.
6. Customers can start one continuing conversation per device and submit upgrade, customization or cancellation requests. Staff responses and request states appear in the same thread. Technicians can reply and move threads into review; administrators or managers decide or close service requests. Customers may withdraw a pending request. Approval records the request decision only; it does not silently change the repair status, bill or refund.
7. Customers refresh for new updates and choose **Close tracking** when finished. Tracking access lasts 30 minutes; replacing the code invalidates an existing customer session on its next request.

## Existing database upgrade

Fresh installations include these tables in `database/schema.sql`. For an existing RepairTrack database, the new conversation/request tables are added by `database/migrations/customer_interactions.sql` and detected by the CLI migration runner.

1. Review pending changes with `php tools/migrate.php` (or `php tools/migrate.php --status`).
2. Back up the selected database and pause application writes.
3. Confirm that `config/config.php` points to the intended RepairTrack database, then run `php tools/migrate.php --apply` and enter the exact database name when prompted.
4. Run the customer interaction tests against a disposable `repairtrack_test_*` database before relying on the workflow.

The migration is additive and creates only the thread and message tables. It does not migrate or change existing tickets, quotes, bills or customer records. Do not run it against a production database without a verified backup and an agreed maintenance window. This code change does not mean a user's existing database has already been upgraded.

## Access and limits

New codes contain five hexadecimal characters and require a hashed four-digit phone-suffix PIN. Legacy 64-character codes remain supported until replaced. A server session temporarily holds the raw code for one-time staff display or customer access. Audit events record replacement without recording the code. Anyone holding a code can view that repair, so give it only to the customer or an authorized representative.

Estimate responses are tied to the authenticated tracking session, the current device and the latest unexpired revision. Approval or decline is recorded as a customer-originated decision with a customer-visible timeline event; staff cannot silently overwrite it. The response does not start the repair by itself, create a bill, or collect payment. A later revision or a quote that has expired cannot be answered through the old form.

There is no automatic long-term code expiry yet: staff replacement revokes it. Production use needs HTTPS and an agreed retention/access policy. Preview links use fragments to keep codes out of HTTP URL logs. JavaScript clears the fragment and fills the form without submitting. Without JavaScript, paste the printed code. Tracking pages send no-store, no-referrer and noindex headers and load no third-party resources. POST forms use CSRF checks; an IP-based tracking attempt limit is separated from staff sign-in attempts. The existing file-based limiter is intended for one server.

Security design reference: [OWASP token and referrer guidance](https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html). Tracking codes are reusable access credentials, not single-use password reset tokens.

## Console changes

- Status filters retain role and branch scope.
- Status cards explicitly cover the whole assigned scope; queue filters apply to the list.
- Selected-view pagination preserves search and status.
- Keyboard focus, skip links, account-name wrapping and narrow-screen filters improve access.
- Courier manifests and viewer consoles remain read-only. Cashiers now have a separate read-only bill lookup.

## Code layout

| File | Responsibility |
| --- | --- |
| `index.php`, `css/landing.css`, `js/landing.js` | Customer entry, services, stationary header and mobile menu |
| `track.php` | Customer requests, session expiry and safe errors |
| `app/public/tracking.php` | Explicit safe queries, custody text and scoped code replacement |
| `app/customer/interactions.php` | Customer token/PIN checks, conversations, service requests and staff replies |
| `admin/customer-interactions.php`, `views/console/customer-interactions.php` | Branch/assignment-scoped staff response workspace |
| `views/public/tracking.php`, `css/public.css` | Responsive customer console |
| `js/public-tracking.js` | Optional private-link form filling |
| `admin/ticket.php` | Staff code creation and one-time display |
| `app/console/repository.php` | Filters, pagination and reviewed technician updates |

## Tests

Use a disposable database named `repairtrack_test_*` with the original demo schema/data and an untracked local config. Never run fixture tests against real customer data. Run `php tests/staff-consoles.php`, then `php tests/public-tracking.php` and `php tests/customer-interactions.php`. They modify sample rows, so recreate the disposable database before rerunning. CI also drops and recreates only the two new tables through the CLI migration runner in an isolated database.

For browser tests, install `playwright-core`, set `CHROME_PATH`, `REPAIRTRACK_TEST_URL` (localhost), and `REPAIRTRACK_TEST_SITE` (absolute project directory), then serve the project with PHP. Run `node tests/consoles-browser.mjs`, `node tests/public-browser.mjs`, `node tests/customer-interactions-browser.mjs`, and `node tests/home-browser.mjs` in that order; the interaction test uses the private tracking fixture created by the public browser test. Tests cover five staff roles, intake, private-note isolation, code replacement/revocation, customer conversations and request decisions, staff replies, branch and role checks, CSRF, escaped customer text, no-JavaScript forms, reduced motion and responsive layouts. The interaction browser test records separate customer and staff screenshots. Screenshots and generated JSON fixtures are local test output; do not commit or deploy them.

## Next work

Customer estimate approval/decline, parts operations, counter-cash pickup, transfer dispatch/receipt, persistent customer conversations, upgrade/customization/cancellation request threads with staff responses, and printable QR links that preserve the separate PIN requirement are implemented and tested. Customer-facing COD progress is now included when the additive delivery migration is installed. Automated alerts and (if needed later) a dedicated in-app camera scanner remain future work; phones can already scan the printed link with their built-in camera. More complete operational trends and branch setup also remain. Google Maps on the separate demo branch has not been copied into this PHP increment. Custody represents staff records, not live GPS. See `system-gaps.md`.

---

## Section: staff-consoles.md

# Staff consoles and operational boundaries

This guide summarizes the role-specific workspaces on the current integrity-review branch. For the complete capability matrix, legacy-role mapping and workflow detail, see [role permissions and workflows](role-permissions-and-workflows.md).

## Canonical roles

| Role | Console and responsibility |
|---|---|
| SUPER_ADMIN | Platform governance, branch governance, platform audit/report oversight and staff oversight. No routine branch intake, cashier, technician, inventory or courier duties. |
| BRANCH_MANAGER | Operational management within explicitly assigned active branches: intake, staff, repair assignment, independent QA, billing, financial exception review, inventory, transfers, delivery/remittance review and branch reports. |
| FRONT_DESK | Assigned-branch intake and ticket issuance, customer tracking/quote communication, counter payments, paid pickup, financial exception requests and COD remittance receipt. This combines the former intake-agent and cashier responsibilities. |
| TECHNICIAN | Assigned devices only: diagnosis, repair progress, parts requests/installation, testing and technical estimate preparation. Cannot approve own QA release. |
| COURIER | Assigned delivery runs, delivery execution, COD collection and device-transfer custody receipt. Device custody receipt is not stock receipt. |
| VIEWER | Read-only branch status/location view; no customer contact, private notes, intake or state-changing operations. |

Legacy stored roles normalize as ADMIN → SUPER_ADMIN, MANAGER → BRANCH_MANAGER, and INTAKE_AGENT/CASHIER → FRONT_DESK. They are compatibility aliases, not separate target roles. Existing user IDs, branch assignments and audit actor attribution must be preserved.

## Workflow summary

- **Intake:** FRONT_DESK or BRANCH_MANAGER matches the customer, records device and condition details, captures required evidence and signed-form acknowledgement, reviews and issues the ticket.
- **Estimate:** BRANCH_MANAGER or assigned TECHNICIAN prepares an estimate. The latest unexpired shared revision needs a customer decision before repair starts.
- **Repair and QA:** assigned TECHNICIAN diagnoses, progresses work and handles permitted parts actions. BRANCH_MANAGER independently records QA Pass/Fail; the assigned technician cannot approve their own device.
- **Billing and pickup:** BRANCH_MANAGER issues the final bill when all ticket devices meet readiness/estimate conditions. FRONT_DESK records counter cash and confirms fully paid pickup.
- **COD:** BRANCH_MANAGER assigns and dispatches; assigned COURIER attempts delivery and collects exact COD; FRONT_DESK receives remittance; BRANCH_MANAGER independently reviews it.
- **Financial exceptions:** eligible void/refund/correction actions use persisted maker/checker requests. A requester cannot approve their own request; a different authorized BRANCH_MANAGER in the accountable branch reviews it.
- **Inventory:** BRANCH_MANAGER manages branch stock, transfers and exception review. TECHNICIAN requests/installs parts. COURIER receives device custody but does not post stock.

## Universal access rules

Every request must enforce active account, explicit active branch assignment and resource/workflow scope on the server. Hidden navigation and posted role/branch values do not grant access. Sensitive domain services repeat authorization on writes. Platform governance does not grant SUPER_ADMIN automatic operational branch access.

The endpoint-by-endpoint direct-access audit is not complete. This guide describes approved policy; it is not a substitute for the open security verification tracked in issue #72.

## UI and test notes

The workspaces provide role-specific queues and actions, responsive layouts and selected browser regressions. Use only disposable repairtrack_test_* databases and synthetic fixtures for tests. Refer to [automated test coverage and CI evidence](test-coverage-and-ci.md) for the exact test map. Browser tests do not certify host configuration or replace human operational evaluation.

---

## Section: staff-workspace.md

# Staff workspace

This branch extends the PHP application. Main is unchanged. It uses the prototype's compact dark interface, with one selected work list instead of repeated tables.

## Upgrade an existing installation

Back up the database. For an existing installation, run `php tools/migrate.php` and then `php tools/migrate.php --apply`. The runner applies pending schema upgrades, including staff workspace, counter-cash and independent QA records. Fresh installations include these tables in `database/schema.sql`.

Set `technician_active_limit` in your local `config/config.php` if needed; the default is 5. Keep this file untracked. Existing ticket references and old tracking links are preserved.

## Daily workflow

- All staff use the same sign-in form. Their account role and branch assignments select the available console. Show password and Caps Lock feedback help with entry.
- Managers assign devices. Each technician may hold five active devices by default, across branches. Completed/cancelled devices and closed tickets no longer count. The server checks capacity while locking the technician record; disabling a full technician in the dropdown is only a convenience.
- Technicians work from their assigned queue. The first transition into In progress records the repair start time. Pausing and resuming does not overwrite it. Adding a note does not invent a start time. Quote approval rules still apply.
- After repair, a technician moves the device to Testing. An Admin or Manager must record the independent QA decision: Pass moves it to Ready for pickup; Fail returns it to In repair and requires a rework reason. The assigned technician cannot approve their own device. Reviewer, result, timestamp and note are retained in QA history and the audit trail. A QA pass also rechecks the quoted parts installation.
- The status board groups the current page of devices by repair stage. It is not a total of every matching device. Queue and board show the same filtered data in different layouts.
- History contains completed/cancelled devices and closed tickets. Records remain stored; this is not deletion. Couriers have separate active and historical manifest views.
- Intake agents and managers can open Saved drafts or start intake. Only the selected section loads its list.
- Cashiers can search issued/void bills by ticket reference, five-character tracking code or bill number. They can record counter cash and complete pickup after the full balance is paid. Administrators/managers can also access these actions; only they can issue the final bill.

## Dates, tables and analytics

Repair start timestamps are stored in UTC and displayed in Philippine time. The migration backfills only genuine first In progress status events. Missing dates say Not recorded.

Tables and history lists use ten rows per page, visible result counts, search and navigation. Numeric amounts align right. Search and selected view remain in pagination links. Mobile tables scroll within their container.

Open **Reports** from the workspace menu or **Reports and records** from the admin dashboard. Choose 7, 30 or 90 Philippine calendar days and, for a multi-branch account, a branch. Each report includes today. Chart bars show exact figures on hover, focus or tap. The daily table shows up to ten dates per page, newest first. Its links keep the selected period and branch.

| Account | During the selected period | Current snapshot |
| --- | --- | --- |
| Technician | First repair starts, entries into testing and transitions to ready for pickup on devices currently assigned to the technician. A second test run counts again. Adding a note at the same stage has no effect. | Active assigned devices by stage. |
| Cashier | Gross peso counter collections across the selected branches, the number of payment records and devices handed back to customers. Split payments count individually. A later bill void leaves its recorded receipts in gross cash. | Remaining peso balances on issued bills for open tickets, after all recorded payments. |
| Manager or administrator | Devices on newly issued tickets, first repair starts and recorded customer returns. Average intake-to-return time includes each returned device with a valid pair of timestamps, including intake before the selected period. | All issued devices by current status. |

Reports use the ticket's current accountable branch. Reassignment changes which branch or technician can see the device's history. An absent start or handover timestamp contributes no event. A database error displays a retry link. The existing schema and migrations supply all reporting data.

## Customer access

Staff issue an uppercase five-character hexadecimal code and a PIN derived from the last four digits of the customer's recorded phone number. The PIN is hashed; the code is indexed uniquely and collisions are retried. Existing receipt references are unchanged. Existing 64-character private codes continue working until replaced.

Replacement revokes both old access formats. The PIN is a snapshot when issued: changing a phone record does not silently change it; issue replacement access. Invalid/missing phone records must be corrected before issuance. Code and IP attempt limits use the existing single-server limiter. Customer sessions expire after thirty minutes and recheck access on each request.

A phone suffix is predictable, so this is a convenience credential with limited security. The portal exposes only repair progress and public updates, never phone numbers, private work notes, serial numbers or payment details. Use HTTPS in deployment; agree on retention and stronger credentials before widening the information shown.

## Verification

Use only a disposable `repairtrack_test_*` database. Import the original demo schema and seed, then apply the migration twice to check upgrades and repeatability. Configure the test database locally. Run these in order:

1. `php tests/staff-consoles.php`
2. `php tests/staff-workspace.php` (includes QA pass/fail, role and self-approval checks)
3. `php tests/migrations.php` (includes the independent QA table upgrade)
4. `php tests/public-tracking.php`
5. With a local PHP server, run `tests/workspace-browser.mjs`, `tests/payment-browser.mjs`, and `tests/intake-cross-role-browser.mjs` using Node to verify the manager QA interface and customer-visible outcome.

Browser scripts use Playwright, `CHROME_PATH`, `REPAIRTRACK_TEST_URL` and `REPAIRTRACK_TEST_SITE`. Fixture scripts change data; recreate the disposable database before repeating. Do not deploy generated fixture files or screenshots.

On a disposable schema, run `php tests/staff-reports.php` for report calculations and scope. For browser checks, save the output of `php tests/staff-reports.php --browser-fixture` outside the web root, set `REPAIRTRACK_REPORT_FIXTURE` to its path and `REPAIRTRACK_TEST_URL` to the local site, then run `node tests/reports-browser.mjs`.

Counter cash is recorded as append-only payment rows. COD, online payments, refunds, bill voiding, and digital signatures are not part of this milestone. See `system-gaps.md` for the remaining work. Validate the migration on the target MySQL installation before deploying.

## Debugging pass: navigation, mobile details and timezones

- Device links carry a small allowlisted list context. Back to console restores the selected view, search, status and page, including after review/save or history navigation. External return URLs are never accepted.
- Mobile analytics details anchor to the full date row, preventing the wrapped-row tooltips from extending outside the screen. Table views explain horizontal scrolling on small screens.
- Database connections and the migration explicitly use UTC. This keeps TIMESTAMP history consistent with UTC DATETIME repair-start values and Philippine-time display. Already populated start dates are not rewritten by the migration.
- A history entry with no internal note says No private note; it no longer falsely claims a stage change occurred.

Regression coverage includes returning from a searched history result, rejected return parameters, connection timezone, and bounds of every date tooltip at 320, 390 and 700 pixels.

---

## Section: staff-management.md

# Staff accounts

Super Admins open **Staff management** from the global dashboard; Branch Managers open it from their assigned-branch workspace. Search, canonical-role and access filters help locate accounts within the actor's permitted scope; the directory shows 10 records per page and the full matching count.

## Add a person

1. Enter their name and email.
2. Choose Branch Manager, Front Desk, Technician, Courier or Viewer. Super Admins may create Branch Managers; Branch Managers cannot create or promote another Branch Manager.
3. Select their assigned branches and one home branch.
4. Review the details, then create the account.
5. Privately share the activation link shown once. The staff member chooses their own password, activates the account and signs in through the normal login page.

Accounts remain inactive until activation. Links expire after 24 hours and work once. **No invitation email is sent automatically.** Set `app_url` in your ignored configuration to the reachable site URL, including any project folder. A localhost address only works on that same computer. If a link is lost, manage the inactive account and generate a replacement; the previous unused link stops working.

## Screen layout

Desktop: heading and dashboard link → three-column identity/role form → branch checkboxes and home-branch radio buttons → review → searchable staff directory.

Mobile: the form becomes one column. The directory scrolls horizontally inside its own container. Forms and confirmation steps work without JavaScript; JavaScript adds copy-link and error-focus conveniences.

## Manage access

Use **Manage** to edit identity, role or branch assignments. Review before saving. Deactivate accounts instead of deleting them so repair and audit history remain intact. Deactivation invalidates existing sessions and outstanding links. An inactive account can receive a new activation link.

Only active Super Admins and Branch Managers can manage staff. Super Admins can manage non-platform staff across active branches but cannot create another Super Admin through this screen. Branch Managers can manage only non-manager staff whose complete assignment set is within their one active assigned branch; partial overlap is insufficient. Branch Managers cannot grant Branch Manager or platform-level access. The screen never merges Front Desk identities.

## What staff can use today

Active staff sign in to their role-specific console. Branch Managers oversee their assigned branch; Front Desk handles approved intake/customer communication, counter payment and pickup workflows; technicians update assigned repairs and save private notes; couriers use assigned delivery/transfer workflows; viewers have read-only status access. Legacy Intake Agent and Cashier accounts remain separate user identities while normalizing to the same Front Desk capability set. The schema retains legacy role values during compatibility migration and also accepts canonical `BRANCH_MANAGER` and `FRONT_DESK` values. New accounts created through this screen use canonical role values. See [staff consoles](staff-consoles.md) for exact permissions and remaining features.

## Database and implementation

No tables, columns or migrations were added. The feature reuses:

| Existing table | Purpose |
| --- | --- |
| users | Identity, role, password hash and active state |
| user_branch_assignments | Allowed branches and home branch |
| password_reset_tokens | Hashed, expiring activation tokens |
| audit_events | Account changes and activation |

Activation links begin with `staff_`; recovery links accept only the original 64 hexadecimal characters. Both store hashes, never raw tokens, and the endpoints enforce their own token format. Activation checks an inactive non-admin account and an active branch assignment. Replacement and deactivation revoke unused tokens.

Writes use transactions, prepared statements, CSRF checks, expiring one-use review forms and stale-edit detection. Permissions are checked again at save time. Sessions compare current role, email and password fingerprint on each protected request. Older sessions without those checks must sign in again after this update.

Directory filtering performs a count and a page query instead of loading every staff record. This is a query-design improvement, not a measured production performance claim.

## Source guide

- `app/staff/repository.php`: validation, branch scope and transactional account operations.
- `admin/staff.php`: request handling and review state.
- `views/staff/manage.php`: form, review and directory markup.
- `admin/activate.php`: staff password setup.
- `app/auth.php`: shared authentication and role gates.
- `admin/staff_home.php`: honest staff entry page.
- `tests/staff-management.php` and `tests/staff-browser.mjs`: disposable database and browser regression tests.

## Research behind the choices

- [OWASP authorization guidance](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html): least privilege, deny by default and authorization on each request.
- [OWASP password recovery guidance](https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html): random, hashed, expiring single-use links; no automatic login after password setup.
- [GOV.UK check answers](https://design-system.service.gov.uk/patterns/check-answers/): review details before committing.
- [GOV.UK validation](https://design-system.service.gov.uk/patterns/validation/): retain entered values and show actionable errors.
- [W3C form labels](https://www.w3.org/WAI/tutorials/forms/labels/): explicit labels for inputs.
- [PHP password_hash](https://www.php.net/manual/en/function.password-hash.php): use the built-in password hashing API.

## Validation performed

Verified on PHP 8.4 and MariaDB 11.8 using a disposable seeded database, with real Chromium HTTP/browser tests. PHP syntax and all three database suites passed (existing admin intake, ticket issuance, and new staff accounts). All four browser suites passed, including existing recovery/upload workflows and new account activation, unauthorized-role rejection, form replay/CSRF rejection, edit/back review, deactivation ending a session, mobile width and no-JavaScript operation.

Token expiry/reuse, activation-versus-recovery separation, transactional rollback, stale edits, pagination and cross-branch denial were tested. This run did not test production mail delivery or a live MySQL server; the local mail sink was used for existing recovery regression tests.

---

## Section: staff-storage-locations.md

# Staff storage locations — safe intake unblocker

**Branch:** `MVP-Stabilization`. **Scope:** existing branch bins and workbenches. **Status:** implemented on draft branch; use passing CI evidence for the exact commit and perform a local human acceptance round before release.

## Why this exists

Intake issuance requires a physical storage location of type `BRANCH_BIN` or `WORKBENCH` in its existing branch, but the PHP project previously had no staff-facing way to create one. For branches without a suitable active location, `views/intake/issue.php` displayed an error with no completion route. The new `admin/locations.php` gives authorized Branch Managers a reviewed form for adding a location within **only** their active assigned branches. Super Admin global governance does not confer operational location-management authority.

This is *not* branch-creation, location transfer, reassigning ticket ownership, a parts ledger, or a substitute for physical inventory checks. There are no database migrations.

## Staff workflow

1. An assigned Branch Manager opens **Storage locations** from their staff workspace or the Staff page; a missing-location warning on intake issuance also links there when the role permits.
2. Choose an already active, assigned branch, enter a readable name, a unique uppercase code (2–40 letters/numbers/hyphens), and select Branch bin or Workbench.
3. Review the selected branch and details, then explicitly confirm. A successful insert is recorded in `storage_locations` and `audit_events` in one database transaction; the result is included in the paginated assigned-branch list.
4. Return to issuance. The existing issuance logic only offers active bins/workbenches at the intake branch. The original signed terms, evidence, item identity and private storage rules are unchanged.

A Branch Manager cannot create a new branch or add a location for an unassigned/inactive branch, even by crafting a request. Super Admin, Front Desk, technicians, couriers and viewers cannot access the setup page or create a location. Duplicate location codes per branch are refused; a failing audit insert rolls back the location.

## Automated tests and acceptance boundaries

- `tests/storage-locations.php` uses a disposable `repairtrack_test_*` database, after `tests/staff-consoles.php`, and tests validation, role/branch scope, duplicate denial, audit rollback and visibility to intake.
- `tests/storage-locations-browser.mjs` signs in as a fictional manager, reviews/creates a location, checks the roster, invalid CSRF and responsive widths. It runs in the quote/portal matrix of `.github/workflows/mvp-stabilization.yml`.
- Staff acceptance: simulate an *assigned branch with no active valid location* on a disposable database, observe the issuance warning, create a new bin with manager privileges, then successfully issue a fictional draft to that bin. Also test a branch-limited manager and an intake agent's restriction. No production data may be modified for this exercise.

## Explicitly not implemented

No edit/deactivate/rename of locations and no branch-creation action: each could strand existing device custody, invalidate physical handover records or affect stock accounting. Technician skill scheduling, procurement requests, financial reconciliation and COD settlement remain separate scoped work. Do not expand this narrow fix into those workflows until the current MVP security and human acceptance gates are satisfied.


