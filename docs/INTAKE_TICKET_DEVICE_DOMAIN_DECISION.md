# RepairTrack intake ticket/device domain decision

**Review branch:** `integrate-main-features` (originally reviewed on `integrity-review-2026-12-04`)  
**Source checkpoint:** `7c73fe84cb3cc764c1b7841fd47935947d523442` (reconciled onto `integrate-main-features` at `a5d8ab7`)  
**Status:** **APPROVED — Option A adopted by Product Owner (24 Dec 2026).** Multi-device ticket bundles are retained with explicit bundle billing/handover wording across intake creation, review, issuance, and public tracking. No schema cardinality rewrite will be performed.

## Decision question

Should a newly issued repair ticket represent exactly one physical device, or may one ticket represent an intake bundle containing multiple independently tracked devices?

## What the current implementation actually models

The current schema and service layer explicitly support multiple devices under one repair ticket:

- `repair_tickets` is the customer-facing intake/repair case. It owns customer, intake/accountable branch, ticket code, tracking credentials, case state, terms acceptance and closure outcome.
- `ticket_devices` contains one row per physical device, keyed by `ticket_device_id`, with a unique `(ticket_id, child_sequence)`, item code, device snapshots, repair status, custody, assigned technician, location and device-level evidence.
- Intake drafts load, validate, update and issue every child device in sequence. Issuance creates a separate item code and device evidence/status history for each child.
- Quotes and customer quote decisions are per device (`repair_quotes.ticket_device_id` and `repair_quote_decisions` through the quote). Customer tracking renders a device list and each device's estimate separately.
- A repair bill is ticket-level (`repair_bills.ticket_id`) and its line items may identify a device (`repair_bill_items.ticket_device_id`). Bill issuance iterates every device on the ticket and requires each device to be ready, physically at the accountable branch, and to have an approved quote.
- Counter handover is ticket-level: it checks every device on the ticket, returns every device in one transaction, then closes the ticket with an aggregate outcome (`ALL_COMPLETED`, `ALL_CANCELLED`, or `MIXED_OUTCOME`).
- Public tracking authenticates at ticket level and shows all devices associated with that ticket.

These are not incidental UI details; they are domain assumptions across intake, repair, customer approval, billing, tracking and handover.

## Operational consequences of the current multi-device bundle

**Advantages**
- One customer intake, signer acknowledgement and tracking credential can cover several devices accepted together.
- Each physical device still has its own item code, repair status, quote, evidence, technician assignment and custody history.
- Existing multi-device tickets remain representable without splitting historical records or rewriting foreign keys.

**Constraints / risks**
- Billing is an all-device gate. One device that is not ready, lacks an approved quote, or is not at the accountable branch blocks the final bill for every device on that ticket.
- Counter handover is also all-device. A customer cannot collect one completed device while another device on the same ticket remains in progress.
- Ticket closure is aggregate, so independent device completion does not close the ticket until the whole bundle is handed over.
- Customer tracking and ticket-level conversations/credentials group all devices together. Splitting later would require a clear policy for customer access, communications and evidence.
- A shared signer and terms acknowledgement is captured at ticket level with per-device acknowledgements/evidence. If the customer disputes one device only, the record must still identify the exact child device and associated evidence.

## Options considered

### Option A — Keep multi-device tickets as intake bundles

Keep the current schema and semantics. Clarify in the intake UI and customer-facing wording that all devices added to one ticket are processed and returned as one bundle. Staff should create separate tickets when devices may need independent billing, pickup, delivery or closure.

- **Migration:** none.
- **Compatibility:** preserves current records and service assumptions.
- **Main unresolved policy:** whether all-device billing and handover gates are acceptable operationally.

### Option B — Enforce one device on new tickets, preserve historical multi-device tickets

Limit new intake to one child device per ticket, while leaving existing multi-device records readable and operational.

- **Migration:** likely none for the initial UI rule, but server-side validation and all creation/import paths must enforce the limit.
- **Compatibility:** historical tickets remain multi-device; every read, bill, tracking and handover path must continue to handle them.
- **Risk:** creates a permanent dual rule (old tickets may contain multiple devices, new ones may not) without removing ticket-level all-device logic. This reduces new bundling but does not solve independent handling of existing bundles.

### Option C — Make every device an independent repair case

Promote the device-level record to the primary case boundary, with separate ticket/customer portal/bill/closure identity per device. A group/intake envelope could optionally link devices accepted in the same visit.

- **Migration:** substantial. Requires a data-preserving mapping for ticket codes, tracking credentials, signatures, conversations, quote/bill references, delivery, transfers, audit history and ticket-level metadata.
- **Compatibility:** high risk until all foreign keys, reports, public URLs and workflows are mapped.
- **Risk:** splitting an existing ticket can duplicate or ambiguously allocate payment, customer acknowledgement, communications and historical audit context. No split should be attempted without a deterministic migration design and rollback rehearsal.

## Approved Decision (24 December 2026)

**Option A is formally approved and closed.** Multi-device tickets remain supported as customer intake bundles (`repair_tickets` 1:N `ticket_devices`) with per-device repair stages, quotes, and item codes, and ticket-level final billing and counter handover.

Implemented UI wording clarifications:
- `views/intake/create.php`: Displays explicit bundle policy guidance alongside *Add another device* and on multi-device review screens advising staff to open separate tickets when independent billing or pickup is required.
- `views/intake/issue.php`: Displays a multi-device bundle summary note when issuing drafts with `> 1` device.
- `views/public/tracking.php`: Clarifies on multi-device public tracking pages that final billing and counter handover cover all devices on the ticket together as one bundle.

## Required safeguards before any cardinality change

1. Inventory every insert path (web intake, import, admin tools, tests, seeder) and enforce the rule server-side, not only in JavaScript.
2. Preserve child-device identity and history. Never renumber item codes or reassign evidence to a different device.
3. Preserve ticket-level signed acknowledgement and its per-device references. Do not infer that a shared signature means every device has identical condition.
4. Trace quotes, quote decisions, parts, inventory transactions, bills, payments, refunds, delivery runs, transfers, customer interactions, tracking tokens and audit events.
5. Define partial billing, partial pickup and delivery policy before implementation if devices must be independent.
6. Produce a migration mapping and rollback plan; rehearse on a disposable copy; compare row counts, foreign keys, balances, audit history and private evidence hashes.
7. Keep historical ticket and public tracking references resolvable through any transition.

## Evidence inspected

- `database/schema.sql`: `repair_tickets`, `ticket_devices`, `repair_bills`, and `repair_bill_items`.
- `app/intake/drafts.php` and `app/intake/issuance.php`: multi-device draft loading, editing and per-device issuance.
- `app/quotes/repository.php`: quotes are selected and written by `ticket_device_id`.
- `app/payments/repository.php`: ticket-level bill construction iterates every child device; handover checks and returns every device before closing the ticket.
- `app/public/tracking.php` and `views/public/tracking.php`: ticket-level access with per-device status and quote presentation.
- `admin/ticket.php`: printable intake receipt lists child devices and per-device acknowledgements.

## Scope and limitations

This is a source-level domain review of the named branch checkpoint. It does not prove local database contents, production row shape, business policy, or actual operator behavior. No migration or runtime data change was performed. The recommendation is provisional until the product owner answers the bundle billing/handover question.
