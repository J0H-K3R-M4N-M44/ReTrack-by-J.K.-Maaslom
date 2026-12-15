# RepairTrack Fusion — Cashier and Technician Workflows

Date: 15 December 2026 (Asia/Manila)  
Baseline: Fusion Admin Dashboard milestone  
Next roadmap milestone: Board and Supplies refinements

## Delivery status

The guided intake, cashier queues and ticket workspace, technician queues and ticket workspace, and their targeted backend safeguards are implemented. The package contains the complete application, including the earlier Fusion foundation, workspace preferences, customer portal, and admin dashboard work.

Local verification uses real PHP 8.2 execution through WebAssembly and a Chromium browser. Successful production MySQL transactions and concurrent locking have **not** been certified in this environment. A dedicated disposable-database integration runner is included. Read the verification section before treating this build as production-validated.

## What changed for staff

### Guided intake

The existing `/cashier/intake` route now presents four steps:

1. **Customer:** find a returning customer or enter a name, phone number, and email.
2. **Device and issues:** choose catalog values or custom details, enter the serial/IMEI, record accessories and issues, and optionally select an active branch technician.
3. **Arrival:** choose Walk-in or Mail-in; Mail-in requires a courier and tracking/booking number. Condition notes and a photo remain optional.
4. **Review and create:** review the entered details and acknowledge the device condition, accessories, and existing 30-day storage policy before creating the ticket.

Back navigation keeps the entered values. Enter advances a valid early step. The final Create ticket action is the only step that submits. The form remains usable with all four sections visible when JavaScript is disabled.

Server rejection restores entered text, selected issues, catalog choices, technician selection, and field errors. Error links open and focus the relevant step. A file cannot be repopulated by the browser; an arrival photo must be selected again after an error. Optional arrival images remain JPG, PNG, or WebP up to 2 MB, with server upload validation.

The serial/IMEI and named acknowledgment are now validated on the server. Field lengths follow the existing schema, free-text issue/arrival notes are bounded, and malformed array/scalar submissions are rejected. Mail-in courier and tracking values are required on the server as well as in the enhanced form.

Returning-customer lookup renders returned strings as text, supports keyboard selection, and cancels stale requests. Editing a selected customer's name, phone, or email clears the selection and creates a new record for the entered details. The backend rechecks the selected record while locked and reuses it without silently changing identity details on older tickets.

### Cash desk and My bench

Both queues retain the existing server pagination and branch/account scope. Cash desk queue totals continue to come from the server; the screen distinguishes the total from the number shown on the current page. Search operates across cashier queues and retains the query in pagination. Each ticket includes guidance for its next action and its existing age/status information.

The ticket header shows the current phase, a specific next action, and summary facts. It is a workflow overview, not a claim that every earlier phase was completed. Section links open the relevant details or history disclosure and move keyboard focus.

| Workspace | Main sections | Behavior |
|---|---|---|
| Cashier | Device/assignment, quote and receipt comparison, payment, courier dispatch, release, history, customer messages | Shows actions that match the current ticket, invoice, receipt, and handler state. |
| Technician | Bench actions, device details, quote, final receipt, progress notes, history, messages | Guides diagnosis, quote submission, approval waiting, repair, parts waiting, and final receipt. |
| Administrator reviewing a technician ticket | Quote, receipt, activity, notes, messages, part requests | Keeps permitted review/update actions and withholds technician-only workflow forms. |

The styles follow the five existing workspace themes and compact density. Mobile inputs and action controls use touch-sized targets. The enhanced section navigation uses immediate scrolling and works with reduced motion. Printing expands collapsed staff records and restores the prior disclosure choices afterward. Existing intake-slip and official-receipt print routes are preserved.

### Quote and final receipt builders

The existing form routes and parallel arrays remain in use: item type, stock ID, description, quantity, unit price, and optional choice. Adding or removing a quote row retains the optional-choice index that the backend expects. Labels are reassigned unique IDs after row changes.

A reserved part can have zero stock available for new work. It must still retain its numeric inventory reference on the ticket that reserved it. The final receipt picker now keeps that approved reference and agreed price even when the part is absent from the available-stock list. Customer-declined optional quote items are excluded from the seeded receipt.

The final receipt displays the actual item total and its difference from the accepted quote. A matching total still requires the cashier's item and price review. Existing server stock compatibility, reservation, consumption, receipt, and repair completion checks remain authoritative.

## Backend corrections

### Intake completion and retry handling

Intake forms receive random tokens scoped to staff and branch. A rejected form keeps its own draft instead of overwriting another open tab's form. A completed token records the created ticket before optional catalog updates, contact-verification markers, and notifications. Repeating that completed POST opens the original slip.

The intake audit now runs before the transaction commits, and rollback is guarded. The selected returning customer is locked and checked within that transaction. Optional post-commit failures report that the ticket was saved and give the staff a useful follow-up message.

### Authoritative billing

New invoice charges now come from application records:

| Situation | Source of charges |
|---|---|
| Repaired device | Positive, validated final receipt; no additional diagnostic fee |
| Denied, expired, or unrepairable return | Diagnostic fee already recorded on the ticket, including an explicit zero |
| Existing unpaid/partial invoice | The stored invoice total and paid amount |

The displayed subtotal and diagnostic fields are readonly. The server ignores them as a source of charges even if a request changes them.

Payment validation uses integer cents, rejects negative/non-finite/oversized/fractional-cent amounts, and rejects amounts greater than the remaining balance. A one-cent shortfall remains payable. Partial payments leave the invoice Partial; the next form shows the remaining balance.

The model locks and reloads the ticket before reading or initializing its invoice, then reads the relevant invoice or receipt under the transaction. Payment, invoice status, audit, and any resulting Ready for Pickup transition commit together. Failure rolls back the transaction. Optional notifications run afterward.

Payment forms also receive scoped tokens. A repeated successful form returns to the existing invoice instead of recording the same submitted payment again. A token from another staff member, ticket, or branch is rejected.

### Quote submission

Quote creation locks the ticket before reading the latest quote version. It requires the ticket still to be Diagnosing and permits a new quote only when no quote exists or the latest quote was returned for revision. Quote, status, and audit are committed together. This closes the old concurrent-submit window in which separate requests could both begin from stale quote information.

The existing customer review/approval flow and inventory reservation logic remain in place.

### Release behavior

The cashier workspace retains the existing release requirements: an eligible status, any required invoice paid in full, the permitted release handler, and either matching ticket code plus portal PIN or a documented government-ID check. The browser presentation follows these rules; the existing handlers still enforce them.

## Replay limits and operational notes

Intake and payment replay protection is **per form within the current PHP session**. It depends on the normal locking session handler. Intake retains up to 20 forms and payment up to 30, with two-hour lifetimes. Multiple open forms are independent. Expired, evicted, or old pre-update forms must be refreshed/reviewed before submitting.

These tokens are not a durable transaction key across browsers, devices, session loss, or process failure between a database commit and the session being saved. If a connection drops at that boundary, check the ticket and invoice before re-entering a payment. Database ticket/invoice locks protect balances; they do not identify two separate forms as the same real-world payment.

Existing invoice numbering uses a year-based count. Concurrent first invoices for different tickets can collide on that unique number; one operation rolls back and requires a fresh retry. This inherited numbering behavior is unchanged.

QR generation remains before the intake transaction and uses the existing ticket-code filename. A failed creation can leave an unused QR asset. Cleanup was not broadened because indiscriminate deletion could remove another intake's asset in a code collision.

## Verification

The exact current-run results are in [verification log](verification/FUSION_STAFF_WORKFLOW_CHECKS.txt). Prior milestone verification files remain historical evidence for those earlier packages.

| Check group | Result | Scope |
|---|---|---|
| PHP syntax | 105 files passed | Project PHP outside vendor; final changed files rechecked |
| New JavaScript syntax | 2 files passed | Intake and shared staff enhancements |
| Intake validation and tokens | 14 checks passed | Pure PHP |
| Billing amounts and payment tokens | 16 checks passed | Pure PHP |
| Staff workflow presentation | 20 checks passed | Pure PHP |
| Dashboard layout and board feed regressions | 7 + 7 checks passed | Pure PHP, no database |
| Intake controller rejection/replay | 16 checks passed | Actual controller; SQLite lookup fixtures; no writes |
| Invoice/quote serial operations | 15 checks passed | Actual models; SQLite adapter; no MySQL locks |
| Payment/dispatch controller operations | 7 checks passed | Actual controller; SQLite adapter and injected failures |
| Guided intake browser | 13 checks passed | Real PHP views and fixture HTTP server in Chromium |
| Staff workspace browser | 14 checks passed | Real PHP views and fixture HTTP server in Chromium |
| MySQL transaction/concurrency integration | Not executed | Requires the disposable configured database described below |

### Automated checks in this environment

- All application/configuration/test PHP files outside `vendor` were syntax-checked with PHP 8.2.36.
- The new intake and staff JavaScript files passed Node syntax checks.
- `tests/intake_workflow.php`: validation, normalization, hostile input, draft isolation, account/branch scoping, expiry, bounded session storage, and completed-form replay.
- `tests/payment_workflow.php`: authoritative charge sources, exact cents, malformed amounts, existing balances, token scoping, expiry, and replay.
- `tests/staff_workflow.php`: receipt/payment/handler state, technician versus administrator actions, quote eligibility, and terminal/unknown phase behavior.
- Existing `tests/dashboard_layout.php` and `tests/board_feed.php` were rerun as database-independent regression checks.
- Actual intake controller rejection/replay paths ran against SQLite lookup fixtures and verified zero fixture writes.
- Actual InvoiceModel and QuoteModel serial operations ran against a scratch SQLite adapter that removes trailing `FOR UPDATE` and supplies `NOW`/`YEAR`. These checks exercise calculations and transaction rollback, **not MySQL locks, concurrency, stock SQL, or schema compatibility**.
- The actual payment controller also exercised partial and full payment, the Ready for Pickup transition, injected status/payment audit failures, post-commit notification failure, a zero-fee return, and direct dispatch of a completed repair with a missing invoice. The injected failures verified the intended commit or rollback behavior within the SQLite adapter's limits.
- Chromium exercised real PHP-rendered views with fixture data and HTTP endpoints: intake navigation and restored errors, lookup escaping and keyboard controls, Mail-in validation, duplicate final submission, JavaScript-disabled fallbacks, queues and pagination, state/role gates, canonical billing fields, reserved stock IDs, optional quote indexes, receipt totals, disclosures, and printing. Responsive checks covered 320, 390, 768, 1024, and 1440 pixels.

The fixture HTTP server captures submissions for browser verification. It does not represent successful operational database writes. No live email/SMS delivery, camera/QR scan, or production database change was exercised.

### Commands on the target PHP installation

Run these from the `RepairTrack` project directory:

```bash
php tests/intake_workflow.php
php tests/payment_workflow.php
php tests/staff_workflow.php
php tests/dashboard_layout.php
php tests/board_feed.php
```

For full integration, point the application at a **disposable, fully migrated offline copy** and run:

```bash
php tests/workflow_integration.php --offline-copy
```

The runner requires native PHP CLI with PDO MySQL and `proc_open`, the 24-table schema and existing staff/supplies/event migrations, and offline demo mode. It creates isolated staff/customer/branch/ticket/stock fixtures and attempts cleanup in `finally`. It redirects email/SMS drivers to log/mock within its processes.

The integration suite covers independent concurrent quote requests, customer approval and stock reservation, reserved-only receipt stock references, receipt/stock rollback and repeated finish, payment sources and partial payment replay, exact balances, branch and CSRF guards, and release verification. Its MySQL preflight stopped in this environment because a configured database was unavailable; its assertions are not recorded as passing.

The earlier `tests/dashboard_integration.php` remains a separate gate for account persistence and dashboard branch-scoped SQL. Existing `tests/run_all.php` billing probes now derive the real balance and roll back trial payments instead of relying on fixed posted charges.

## Updating an existing installation

1. Keep the existing database and a copy of the current application.
2. Replace the application source and assets with this package while retaining the installation's `config/config.php`, runtime credentials, uploaded images, and `storage` contents.
3. No new SQL migration or Composer dependency is introduced by this milestone. Do not run the fresh-install schema imports over an existing database.
4. Refresh open cashier and technician pages to receive the new form tokens and assets.
5. Run the database-independent checks, then the disposable-database integration suite before using the new workflow on live records.

Fresh installations should follow the existing README setup steps. This milestone does not certify previously pending migrations or earlier live-integration gates.

## Roadmap

Completed in the Fusion sequence: shared foundation, account workspace preferences, customer ticket portal, customizable admin dashboard, and cashier/technician workflow implementation.

Next: **Board and Supplies refinements**, using the existing feed and mutation routes. Its acceptance checks include changed/removed/reordered tickets, empty queues, fullscreen exit, hidden-tab polling, and inventory interface consistency. Guided walkthroughs and defense materials follow after the operational screens stabilize.

