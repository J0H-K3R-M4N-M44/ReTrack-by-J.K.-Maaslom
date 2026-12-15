# RepairTrack Fusion — Defense guide

**Presentation purpose:** explain the system's contribution, show the decisions behind the workflow, and answer technical questions with evidence from the delivered application. The companion [demo runbook](FUSION_DEMO_RUNBOOK.md) contains the exact fictional accounts, ticket codes, amounts, timed script, and alternate paths.

**Evidence position:** the application implements the workflows described below. Earlier packages contain recorded local PHP, browser, and serial SQLite fixture checks. Native MySQL integration, locking, and concurrent writes remain **unverified for the current Fusion work** in the preparation environment. The runbook is a source-audited plan, not a completed native rehearsal. Keep that distinction in the presentation and in any written evaluation.

## 1. The argument to defend

### Opening statement — approximately 45 seconds

“RepairTrack Fusion organizes a multi-branch repair around one ticket. The cashier records what arrived, the technician proposes and records the work, the administrator validates the quote, and the customer reviews the proposed charges. The final receipt, payment, and verified release stay connected to that record. Each workspace shows the next appropriate action, while the server checks the role, branch, and workflow conditions. The demonstration follows one ticket from quote validation through release and shows how exceptions remain visible.”

The contribution is the connected workflow and its explicit handoffs. It brings device identity, customer consent, repair evidence, branch stock, charges, and release verification into a shared record. Present this as the system's design objective and implemented behavior. There is no user study in this package establishing a measured reduction in turnaround time, error rate, or staff workload. Sources: [public/index.php](../public/index.php), [StaffWorkflow.php](../app/services/StaffWorkflow.php), [TicketModel.php](../app/models/TicketModel.php).

### What the project covers

RepairTrack includes intake and printed tracking slips, quote versions and optional items, customer approval/decline, progress notes and messages, final repair receipts, invoice/payment recording, pickup/delivery release, branch inventory and procurement requests, the status board, administrative summaries, account preferences, and role guidance. It records payment methods and references; it does not process a bank, card, or wallet charge. Sources: [route registry](../public/index.php), [CashierController.php](../app/controllers/CashierController.php), [SupplyController.php](../app/controllers/SupplyController.php).

The locally served fonts, libraries, styles, and scripts support an offline installation **when its application server and database are running**. “Offline” is a deployment mode, not a browser-only database or synchronization engine. Real email and SMS depend on their configured providers. Sources: [README](../README.md), [offline configuration](../config/config.offline.example.php), [NotificationService.php](../app/services/NotificationService.php).

## 2. People, permissions, and acceptance cases

### Who owns each decision

| Actor | Primary responsibility | Boundary to explain |
|---|---|---|
| Cashier | Intake, assignment, receipt review, payment recording, dispatch and verified release | Branch-scoped; cannot perform technician-only repair actions or administrator quote validation. |
| Technician | Diagnosis, proposed work, bench progress, final receipt and part requests | The bench queue is filtered to assigned work. Ticket handlers enforce the technician role and branch; do not describe every handler as an assignment-only permission. |
| Administrator | Quote validation, cross-branch oversight, staff/branch administration, inventory receiving and release assignment | Can inspect technician records, add permitted updates, and oversee cashier work; bench start/finish forms remain technician-only. |
| Customer | View an authenticated ticket, choose optional items, approve/decline, message staff, select pickup/delivery | A ticket-scoped session, not a staff account or an all-customer database browser. |

Sources: [Auth.php](../app/core/Auth.php), [TechnicianController.php](../app/controllers/TechnicianController.php), [CashierController.php](../app/controllers/CashierController.php), [AdminController.php](../app/controllers/AdminController.php), [CustomerController.php](../app/controllers/CustomerController.php).

### Use cases and observable acceptance criteria

Use these as defense criteria. “Expected” describes what to observe in a rehearsal; it is not a claim that the native run already passed.

| Use case | Observable acceptance | Source of authority |
|---|---|---|
| Record a device accurately | Required identity/device/serial/issue/acknowledgment checked; Mail-in requires courier/tracking; invalid entries restore the bounded draft; a completed same-form retry opens the original slip. | [IntakeWorkflow.php](../app/services/IntakeWorkflow.php), [CashierController.php](../app/controllers/CashierController.php) |
| Review a quote before commitment | Admin validates the proposed work; customer can exclude optional items, review the exact total, and confirm; a stale quote is rejected. | [AdminController.php](../app/controllers/AdminController.php), [CustomerController.php](../app/controllers/CustomerController.php) |
| Separate consent from bench activity | Customer approval updates the quote; technician Start Repair records the repair timestamp and changes the ticket to In Repair. | [TechnicianController.php](../app/controllers/TechnicianController.php) |
| Reconcile actual work before billing | The final receipt retains accepted items and linked stock; cashier compares items/totals and validates before a repaired-device payment. | [ReceiptModel.php](../app/models/ReceiptModel.php), [InvoiceAmounts.php](../app/services/InvoiceAmounts.php) |
| Preserve branch stock | Available is on hand minus reserved; actual usage consumes the correct linked item; a receipt cannot take stock reserved for other tickets; receiving creates its invoice, movement and related changes together. | [SupplyModel.php](../app/models/SupplyModel.php), [SupplyService.php](../app/services/SupplyService.php) |
| Settle the recorded balance | First charges come from the validated receipt or recorded diagnostic fee; an existing invoice retains its charges; a one-cent balance remains due. | [InvoiceAmounts.php](../app/services/InvoiceAmounts.php), [InvoiceModel.php](../app/models/InvoiceModel.php) |
| Complete an accountable handoff | Eligible stage, any required Paid invoice, allowed release handler, and matching code/PIN or a recorded ID-check note are required. | [CashierController::releaseDevice](../app/controllers/CashierController.php) |
| Maintain usable monitoring and guidance | Board refresh handles changed/removed records and failure without replacing the last valid view; guidance points to the relevant workspace; keyboard/reduced-motion replay is checked separately. | [board.js](../public/assets/js/board.js), [BoardFeed.php](../app/services/BoardFeed.php), [guide](../app/views/shared/guide.php) |

## 3. Workflow reasoning

The database defines **13 ticket statuses**. The staff interface groups them into six phases so users can understand the next handoff without reading every possible branch. A phase label is guidance; controllers remain the authority for permissible writes. Sources: [schema.sql](../database/schema.sql), [StaffWorkflow.php](../app/services/StaffWorkflow.php).

| Phase | Ticket status or statuses | What the stage means |
|---|---|---|
| Intake | Received | Device and customer details have been recorded. |
| Diagnosis | Diagnosing | Technician is inspecting and preparing or revising a quote. |
| Approval | Awaiting Admin Validation; Awaiting Customer Approval | Shop review and customer choice are distinct decisions. After customer consent, the quote is approved while the ticket remains at this stage until bench work starts. |
| Repair | In Repair; Waiting for Parts | Work has started or is paused for parts. |
| Checkout / return | Repaired - For Validation; Unrepairable - Ready for Return; Denied - Ready for Return; Quote Expired; Ready for Pickup; Out for Delivery | Repair and return cases converge on the appropriate billing and handoff checks. |
| Released | Released | Final handoff recorded; history and invoice remain available. |

### Why the quote, receipt, invoice, and payment are separate

The **quote** describes proposed work and the customer's accepted options. The **final receipt** describes the actual parts and labor submitted by the technician. The **invoice** fixes the bill after the relevant validation; **payments** record the amounts collected against that bill. Keeping these records separate makes a change between proposed and actual work visible instead of silently replacing the earlier agreement. Sources: [QuoteModel.php](../app/models/QuoteModel.php), [ReceiptModel.php](../app/models/ReceiptModel.php), [InvoiceModel.php](../app/models/InvoiceModel.php).

The seeded **1A8E4** example makes this concrete: approved quote **₱6,500**, final receipt **₱6,800**, with a **₱300 adhesive seal** and an explanatory note. The implemented review gate is cashier validation. It does not automatically collect a second customer approval for a final-receipt difference, and the presentation should not imply otherwise. Source: [seed.sql](../database/seed.sql), [cashier ticket view](../app/views/cashier/ticket.php).

For a completed repair, new invoice charges use the **positive validated receipt** without adding another diagnostic fee. A denied, expired, or unrepairable return uses the **diagnostic fee already recorded on the ticket**, including zero. An existing invoice's charges take precedence. Payment validation calculates in integer cents, preserving an exact remaining balance and rejecting overpayment. Sources: [InvoiceAmounts.php](../app/services/InvoiceAmounts.php), [InvoiceModel.php](../app/models/InvoiceModel.php).

### Exceptions are part of the workflow

Returning a quote sends it back to Diagnosing and preserves its version. Declining a quote creates a return path; expiry and an unrepairable finding also reach a return stage. Pickup and delivery require financial clearance when charges exist, then an eligible release verification. These outcomes explain why the system cannot be represented as one unconditional “next status” button. Sources: [AdminController.php](../app/controllers/AdminController.php), [CustomerController.php](../app/controllers/CustomerController.php), [TechnicianController.php](../app/controllers/TechnicianController.php), [QuoteExpiryService.php](../app/services/QuoteExpiryService.php), [CashierController.php](../app/controllers/CashierController.php).

## 4. Technical explanation

### Request and data architecture

The application uses a plain-PHP front controller and MVC-style separation. The router selects the handler and checks CSRF for POST requests. Controllers enforce access and workflow conditions; models and services perform database work; PHP views render the record and available actions. JavaScript adds navigation, polling, dialogs, live totals, and guided interactions. The server remains authoritative when a browser submits different values or follows a direct URL. Sources: [index.php](../public/index.php), [Router.php](../app/core/Router.php), [app/controllers](../app/controllers), [app/models](../app/models), [app/services](../app/services).

The final schema's SQL definitions contain **24 base tables and six filtered views** after the documented consolidation. The historical baseline also recorded that shape on clean and migrated MariaDB installations. That historical result does not certify the current native Fusion transaction paths. Sources: [schema.sql](../database/schema.sql), [event_tables.sql](../database/event_tables.sql), [catalog_entries.sql](../database/catalog_entries.sql), [supplies.sql](../database/supplies.sql), [qr_api.sql](../database/qr_api.sql), [notifications_verify.sql](../database/notifications_verify.sql), [password_reset.sql](../database/password_reset.sql), [optimize.php](../database/optimize.php), [historical verification](VERIFICATION.md).

| Data responsibility | Base tables | Count |
|---|---|---:|
| Identity and location | branches, users, customers | 3 |
| Repair and agreed/actual work | tickets, quotes, quote_items, receipts, receipt_items | 5 |
| Billing | invoices, payments | 2 |
| Inventory and procurement | supplies, supply_requests, supply_invoices, supply_invoice_items, supply_movements, ticket_part_allocations | 6 |
| Device catalog | catalog_entries | 1 |
| Events and audit | ticket_events, operational_logs, audit_logs | 3 |
| Access and recovery | login_attempts, qr_rate_limits, contact_verifications, password_reset_tokens | 4 |
| **Total** | | **24** |

The six views expose messages, progress notes, status history, email logs, SMS logs, and QR logs from the consolidated event/log tables. They are filtered representations, not six additional independent storage tables. Source: [event_tables.sql](../database/event_tables.sql).

### Session, request, and access controls

Staff authentication uses a stored password hash with password verification and session-ID regeneration. Session cookies are HttpOnly, SameSite Lax, and Secure when HTTPS is detected. Role checks and branch checks run on the server. Staff and portal failures use the existing attempt records and a five-failure, 15-minute lockout keyed to the relevant identity and IP. Sources: [Auth.php](../app/core/Auth.php), [AuthController.php](../app/controllers/AuthController.php).

PDO is configured with emulated prepares disabled, and application data queries use bound parameters in the models/controllers. The router requires a valid session CSRF token on every POST; HTML templates escape output through Helpers. These are implemented safeguards, not evidence of a penetration test or a blanket security certification. Sources: [Database.php](../app/core/Database.php), [Router.php](../app/core/Router.php), [Csrf.php](../app/core/Csrf.php), [Helpers.php](../app/core/Helpers.php).

Customer tracking uses a code/PIN to create a session for one ticket. The public QR redirect prefills the tracking code and still requires portal authentication. The current PIN generator uses the last four digits of the customer's contact number; it is a limited shared ticket credential, not a high-entropy secret or multi-factor authentication. The portal hides unpublished quotes and internal status remarks. Sources: [CodeGenerator.php](../app/services/CodeGenerator.php), [Auth.php](../app/core/Auth.php), [QrApiController.php](../app/controllers/QrApiController.php), [CustomerController.php](../app/controllers/CustomerController.php).

### Transactions and distinct kinds of tokens

The application uses explicit transaction boundaries for critical operations. Examples include quote creation with ticket state, receipt creation with stock consumption/completion, payment with the resulting pickup transition, and supplier receiving with its movements, linked request changes and audit. Selected rows are reloaded under MySQL locks before the corresponding writes. Source inspection and serial SQLite fixtures show the intended boundaries; native isolation and concurrent locking still need the integration gates. Do not claim that every legacy handler participates in one universal transaction. Sources: [TechnicianController.php](../app/controllers/TechnicianController.php), [CashierController.php](../app/controllers/CashierController.php), [InvoiceModel.php](../app/models/InvoiceModel.php), [SupplyService.php](../app/services/SupplyService.php).

| Mechanism | Purpose | Practical limit |
|---|---|---|
| CSRF token | Connect a POST to the current application session | Does not identify a duplicate business payment or authorize an otherwise forbidden action. |
| Customer quote-review token | Bind the reviewed ticket, quote, decision, options and amount to confirmation | Current quote/status/expiry are rechecked; a changed quote requires another review. |
| Intake/payment/supply submission token | Recognize repeated successful submission of the same active form | Stored in the PHP session, bounded to two hours and 20/30/40 forms respectively; depends on the normal locking session handler. |
| Board Undo token | Reverse the exact successful board move while its state remains unchanged | Same session/user/role/branch/ticket, single use, two-minute server window; the UI toast lasts five seconds. |

Sources: [Csrf.php](../app/core/Csrf.php), [CustomerController.php](../app/controllers/CustomerController.php), [IntakeWorkflow.php](../app/services/IntakeWorkflow.php), [PaymentSubmission.php](../app/services/PaymentSubmission.php), [SupplySubmission.php](../app/services/SupplySubmission.php), [BoardUndo.php](../app/services/BoardUndo.php), [board.js](../public/assets/js/board.js).

Session submission tokens are **not durable cross-session idempotency keys**. Separate forms are separate operations, and a failure between database commit and saving the session can lose the completion marker. Inspect the existing ticket, invoice, or ledger before re-entering an uncertain operation. The current customer and supplier invoice numbers also use year/count generation; independent concurrent first invoices can collide on the unique number and require a refreshed retry. Sources: [staff replay boundaries](FUSION_STAFF_WORKFLOWS.md), [supply receiving boundaries](FUSION_BOARD_SUPPLIES.md), [CodeGenerator.php](../app/services/CodeGenerator.php), [SupplyService::generateInvoiceNumber](../app/services/SupplyService.php).

### Inventory semantics

**Available = max(0, on hand − reserved).** Reservation earmarks existing stock for accepted quote items linked by numeric supply reference. The service reserves up to the available quantity and reports a shortage; approval does not promise that all required parts are physically present. On final receipt, actual linked usage consumes stock and releases unused reservations. The receipt picker preserves the reference and agreed price of a fully reserved part even when it is unavailable for other work. Sources: [SupplyService.php](../app/services/SupplyService.php), [SupplyModel.php](../app/models/SupplyModel.php), [technician ticket view](../app/views/technician/ticket.php).

Stock receiving is administrator-only. Cashiers and technicians see availability and selling prices, while supplier costs are also removed from their catalog JSON. A linked request is fulfilled in full through receiving; partial request balances are not modeled. Typed quote descriptions without a supply reference do not affect stock, which matters for the historical seed quotes used in the main presentation. Sources: [SupplyController.php](../app/controllers/SupplyController.php), [SupplyModel::sanitizeForRole](../app/models/SupplyModel.php), [SupplyService.php](../app/services/SupplyService.php), [seed.sql](../database/seed.sql).

### Board, preferences, and guidance

The board polls every 30 seconds while visible and unpaused. Its incremental protocol hashes groups of 20 tickets, with a full-response fallback beyond 2,560 tickets; the server still reads the selected branch queue. Stale or malformed responses retain the last valid screen. State-changing board requests carry the status the user saw, and Undo is invalidated by later workflow activity. These controls improve consistency but do not establish a production load capacity. Sources: [BoardFeed.php](../app/services/BoardFeed.php), [BoardController.php](../app/controllers/BoardController.php), [BoardUndo.php](../app/services/BoardUndo.php), [board.js](../public/assets/js/board.js).

Workspace preferences and the admin dashboard layout use the existing account preference document. The dashboard distinguishes preview/cancel from a successful save, and account-level choices differ from temporary board filters. Role guidance and page tours explain controls around these existing workflows; their completion is a learning aid, not proof that a repair stage was completed. Sources: [SettingsController.php](../app/controllers/SettingsController.php), [DashboardLayout.php](../app/services/DashboardLayout.php), [admin-dashboard.js](../public/assets/js/admin-dashboard.js), [GuideController.php](../app/controllers/GuideController.php).

The walkthrough catalog defines **11 tours with 62 configured steps** across overview, queues, intake, ticket workspaces, board, supplies, settings, tracker and customer portal. **Help & Guide** opens the hub; supported pages offer **Start page tour**, then Resume or Replay. The server admits only a matching tour for the page and audience already authorized. Staff progress uses browser local storage keyed to account, role, version and tour; customer progress uses session storage. The stored values are progress metadata, not customer records. The written guide works without JavaScript, and the tours perform no business submissions. Sources: [WalkthroughCatalog.php](../app/services/WalkthroughCatalog.php), [Walkthrough.php](../app/views/components/Walkthrough.php), [walkthroughs.js](../public/assets/js/walkthroughs.js), [guide view](../app/views/shared/guide.php).

### Notifications and operational evidence

Email supports configured SMTP/API delivery or log mode; SMS supports TextBee or mock logging. On PHP-FPM, supported remote notification work can run after the response in the same worker; local CLI/Apache execution can be synchronous. There is no persistent background queue, so interrupted work can be lost. Provider configuration, live delivery, and recovery must be validated separately. Sources: [NotificationService.php](../app/services/NotificationService.php), [AfterResponse.php](../app/services/AfterResponse.php), [offline configuration](../config/config.offline.example.php).

Audit and event records help explain who performed a workflow action and what changed. They are application database records; the project does not implement a cryptographic, tamper-evident audit archive. Show them as traceability evidence within the application's access model. Sources: [AuditLogger.php](../app/services/AuditLogger.php), [event_tables.sql](../database/event_tables.sql), [schema.sql](../database/schema.sql).

## 5. Evidence: say exactly what was checked

### Recorded evidence from the prior Board and Supplies package

The following numbers belong to that package's recorded local verification. Do not add unlike units together into a single “test count,” or rename them as current native integration results. The exact log is [FUSION_BOARD_SUPPLIES_CHECKS.txt](verification/FUSION_BOARD_SUPPLIES_CHECKS.txt).

| Evidence | Recorded result | What it supports |
|---|---|---|
| PHP syntax | 110 project files passed using PHP 8.2.36 through WebAssembly | Parse/syntax compatibility for that package; excludes vendor. |
| Database-free rules | 118 checks: 29 feed, 32 supply/undo, 57 earlier regression checks | Input rules, session token behavior, state guidance and feed logic. |
| Board browser | 101 assertions | Real views/assets with controlled responses, including refresh/focus/race scenarios. |
| Supplies browser | 91 assertions | Form state, quantities/totals, role presentation and responsive behavior. |
| Board controller | 44 checks across 67 actual requests | Actual guarded methods and injected failures against serial SQLite fixtures. |
| Supply controller | 35 actual cases | Real handlers, roles/branches, CSRF, replay, validation and rollback paths under fixture conditions. |
| Inventory model/service | 26 scenarios | Actual methods, totals, stock invariants and injected rollback behavior under fixture conditions. |
| Native MySQL integration | Not run successfully; service unavailable | No current certification of MySQL dialect, foreign keys, row locks, isolation or concurrent receiving. |

The SQLite adapter removes FOR UPDATE. Browser endpoints use synthetic authorized data and captured or controlled responses. Those checks are useful evidence for their stated scope; they do not reproduce native MySQL locking or a deployed end-to-end environment. The [staff workflow evidence](FUSION_STAFF_WORKFLOWS.md) and [dashboard evidence](FUSION_DASHBOARD.md) are earlier package records. The [current walkthrough handoff](FUSION_WALKTHROUGHS_DEFENSE.md) records its own tour-specific checks.

### What remains to establish on the target installation

| Required observation | Where to obtain it |
|---|---|
| Native schema, account persistence and dashboard branch behavior | Disposable migrated installation and tests/dashboard_integration.php --offline-copy |
| Quote/receipt/payment/release transactions and competing workflow requests | tests/workflow_integration.php --offline-copy |
| Inventory receipt/rollback and competing receivers | tests/inventory_integration.php --offline-copy |
| Complete timed presentation with actual committed records | [Runbook native rehearsal record](FUSION_DEMO_RUNBOOK.md#7-native-rehearsal-record--complete-on-the-target-installation) |
| Real notifications and operational recovery | Configured providers, observed delivery/log outcomes, and the installation's deployment checks |

Use the gates' documented disposable-database prerequisites. They create fixtures, and the inventory gate requires temporary trigger permission. No user study, accessibility certification, penetration test, or production load test is supplied by this milestone. Historical technician-page timings in [VERIFICATION.md](VERIFICATION.md) describe one specific local benchmark; they should not be extrapolated to overall capacity.

## 6. Likely panel questions and defensible answers

### 1. What practical problem does the project address?

It addresses coordination and record consistency across repair handoffs: what arrived, what was proposed, what the customer accepted, what was actually used, what was paid, and who completed release. The application makes those relationships inspectable in one ticket and presents the next relevant action. That is an implemented capability; measured business improvement would need a field evaluation. Sources: [StaffWorkflow.php](../app/services/StaffWorkflow.php), [TicketModel.php](../app/models/TicketModel.php).

### 2. What is the strongest contribution of Fusion?

The work connects role-specific guidance with the existing operational rules. Intake preserves drafts; ticket screens explain current-stage actions; billing derives charges from records; the board retains valid state during refresh failures; supplies distinguish reserved from available stock; guidance helps users navigate those controls. Present the integration and consistency as the contribution, without claiming the underlying technologies are new. Sources: [architecture](FUSION_ARCHITECTURE.md), [staff handoff](FUSION_STAFF_WORKFLOWS.md), [Board and Supplies handoff](FUSION_BOARD_SUPPLIES.md).

### 3. Why use plain PHP and server-rendered views?

The delivered architecture keeps route handling, session checks, and database operations visible in a small application structure and fits its local PHP deployment. Server-rendered forms also provide usable records and selected fallback flows without JavaScript. The tradeoff is that the project owns its routing, validation, and front-end state conventions; there is no framework to supply those decisions automatically. Sources: [Router.php](../app/core/Router.php), [View.php](../app/core/View.php), [README](../README.md).

### 4. How is one branch kept from accessing another branch's tickets?

Staff authentication provides the role and branch. Controllers require an allowed role and check ticket branch access; supplies also derive the permitted branch on the server. Administrators intentionally have cross-branch oversight. The technician queue is assignment-filtered, while direct ticket handlers use role/branch checks; do not promise a stricter assignment-only rule than the code implements. Sources: [Auth.php](../app/core/Auth.php), [TechnicianController.php](../app/controllers/TechnicianController.php), [SupplyController.php](../app/controllers/SupplyController.php).

### 5. Is customer code/PIN access equivalent to strong account authentication?

No. It is a convenient ticket-specific access mechanism with attempt limits and session scoping. The PIN is currently derived from the contact number's last four digits, so it must not be represented as high-entropy authentication or MFA. The QR link prefills a code; it does not itself authenticate the customer. Sources: [CodeGenerator.php](../app/services/CodeGenerator.php), [Auth.php](../app/core/Auth.php), [QrApiController.php](../app/controllers/QrApiController.php).

### 6. Why does the ticket still say Awaiting Customer Approval after approval?

The quote records the customer's decision first. The technician's Start Repair action then records the beginning of physical work and changes the ticket to In Repair. This avoids using a customer's click as the bench start time. In the demonstration, show both quote status and ticket status, then refresh the technician workspace. Sources: [CustomerController::respondQuote](../app/controllers/CustomerController.php), [TechnicianController::startRepair](../app/controllers/TechnicianController.php).

### 7. Can a customer manipulate an optional total in the browser?

The displayed calculation is a convenience. The server selects required and accepted optional items from the current quote, records a review snapshot, and rechecks that quote, selection, amount, state and expiry at confirmation. It does not trust a browser-supplied total as the agreement. Sources: [QuoteModel::customerSelection](../app/models/QuoteModel.php), [CustomerController::respondQuote](../app/controllers/CustomerController.php).

### 8. What if the final receipt differs from the accepted quote?

The cashier sees the comparison and the technician's explanation before validating. New repair billing then uses the validated receipt. Seed ticket 7 demonstrates ₱6,500 versus ₱6,800. The current workflow does not automatically solicit a second customer consent for that variance, so this is a cashier review boundary rather than a complete change-order approval system. Sources: [ReceiptModel.php](../app/models/ReceiptModel.php), [cashier ticket view](../app/views/cashier/ticket.php), [InvoiceAmounts.php](../app/services/InvoiceAmounts.php).

### 9. What happens when a customer declines or a repair is impossible?

The ticket enters the corresponding return stage. The bill uses the recorded diagnostic fee rather than the rejected repair amount, and applicable reservations are released. The normal financial and identity checks still apply at handoff. Quote expiry is handled through the expiry service/cron or the administrator action, rather than assuming that a displayed date alone proves the cron ran. Sources: [CustomerController.php](../app/controllers/CustomerController.php), [TechnicianController.php](../app/controllers/TechnicianController.php), [QuoteExpiryService.php](../app/services/QuoteExpiryService.php), [InvoiceAmounts.php](../app/services/InvoiceAmounts.php).

### 10. How do you avoid using the same part twice?

Stock has separate on-hand and reserved quantities and ticket-specific allocations. Accepted linked quote items reserve available units; final linked receipt items consume the ticket's reserved units plus any allowable unreserved units. Invariants reject insufficient stock and protect other tickets' reservations. The service uses row locks in its native path, but concurrent MySQL behavior remains an integration gate, not a claim proved by SQLite. Source: [SupplyService.php](../app/services/SupplyService.php).

### 11. What prevents a double-click from recording payment twice?

The same active payment form has a scoped session submission token. After a successful commit, repeating that token returns the original invoice. Database locks also protect the ticket and balance calculation. A new form or lost session is not the same identifier, so the mechanism is not durable exactly-once payment processing. Sources: [PaymentSubmission.php](../app/services/PaymentSubmission.php), [CashierController::recordPayment](../app/controllers/CashierController.php), [InvoiceModel.php](../app/models/InvoiceModel.php).

### 12. Are all financial and stock operations atomic?

Critical write paths explicitly group their related records in transactions, including receipt/stock completion, payment/pickup transition, and supplier receiving. Failure-injection fixtures checked selected rollback paths. That supports the intended design; it does not establish every handler's concurrency behavior or certify the native database. The prepared MySQL suites are the next evidence gate for those specific claims. Sources: [staff verification](FUSION_STAFF_WORKFLOWS.md), [Board and Supplies verification](FUSION_BOARD_SUPPLIES.md), [integration runner](../tests/workflow_integration.php).

### 13. Can Board Undo reverse a payment or release?

No. It applies to the exact successful board move that issued its token, in the same authorized session, while the relevant state remains unchanged. Later events, receipts, invoices, or workflow changes invalidate it. It is a short correction opportunity, not a general rollback or database restore mechanism. Sources: [BoardUndo.php](../app/services/BoardUndo.php), [BoardController.php](../app/controllers/BoardController.php).

### 14. Does offline mode still send email and SMS?

The packaged offline configuration logs email and uses mock SMS. Real delivery needs the configured SMTP/API and TextBee settings. A success toast is not independent delivery evidence. Supported PHP-FPM notification work runs in the same worker after response, and there is no durable background queue. Sources: [config.offline.example.php](../config/config.offline.example.php), [NotificationService.php](../app/services/NotificationService.php), [AfterResponse.php](../app/services/AfterResponse.php).

### 15. Why are there 24 tables and six views?

The tables separate identity, repair, billing, inventory, access, and history responsibilities. Repeated event families were consolidated into ticket_events and operational_logs; six filtered views expose the familiar event categories. Device catalog categories share catalog_entries after the documented optimization. The count comes from the final schema definition and historical migration verification, not an assumed database connection in this session. Sources: [event_tables.sql](../database/event_tables.sql), [catalog_entries.sql](../database/catalog_entries.sql), [optimize.php](../database/optimize.php), [VERIFICATION.md](VERIFICATION.md).

### 16. What testing and performance claims can you make?

State the method with the result: PHP syntax and rules, Chromium behavior with controlled responses, and actual PHP controller/model execution through serial SQLite fixtures. The prior Board/Supplies evidence is itemized above. Native MySQL tests were not successful in this environment. Historical technician-page timings are narrow local measurements; there is no current full-system throughput, concurrent-user, or latency guarantee. Sources: [verification log](verification/FUSION_BOARD_SUPPLIES_CHECKS.txt), [VERIFICATION.md](VERIFICATION.md).

### 17. What do tours and accessibility checks prove?

They can show that the intended guidance is reachable, keyboard-operable, replayable, and compatible with reduced motion in the tested views. They do not prove that every user understands the workflow or that the application has an accessibility certification. Demonstrate Start page tour, focus behavior, Escape/close, Resume and Replay, then use the native workflow itself for business evidence. Sources: [walkthroughs.js](../public/assets/js/walkthroughs.js), [WalkthroughCatalog.php](../app/services/WalkthroughCatalog.php). Consult the [current walkthrough verification](FUSION_WALKTHROUGHS_DEFENSE.md) and the [runbook readiness checks](FUSION_DEMO_RUNBOOK.md#1-prepare-the-demonstration).

### 18. What are the most important remaining limits?

Native MySQL transactions/locking and timed rehearsal still require recorded execution. Replay tokens are session-bound, invoice numbering can collide under independent concurrency, partial request fulfillment is not tracked, notifications lack a durable queue, and short derived customer PINs are a limited credential. The package supplies explicit gates and operating boundaries for these points; it does not claim a measured field study or production certification. Sources: [staff boundaries](FUSION_STAFF_WORKFLOWS.md), [inventory boundaries](FUSION_BOARD_SUPPLIES.md), [CodeGenerator.php](../app/services/CodeGenerator.php), [AfterResponse.php](../app/services/AfterResponse.php).

## 7. Suggested 14-slide defense deck and speaker notes

Keep the live demonstration separate from a long slide lecture. Use slides 1–5 to frame the task, switch to the [14-minute runbook](FUSION_DEMO_RUNBOOK.md#3-primary-demonstration--14-minutes), and keep the remaining slides ready for technical questions. For a slide-only defense, allow roughly 30–45 seconds per slide and adapt to the panel's allotted time.

| Slide | Visible content | Speaker notes / evidence cue |
|---:|---|---|
| 1 | RepairTrack Fusion; “From intake to verified release” | Give the opening statement. Describe a working implementation with explicit validation boundaries. |
| 2 | The coordination problem: device, agreement, work, money, handoff | Explain the questions each record answers. Present benefits as objectives, not measured results. |
| 3 | Three staff roles + ticket-scoped customer | Explain cross-branch admin oversight and the cashier/technician branch boundary. Cite Auth and the controllers in notes. |
| 4 | Six phases; 13 statuses; approval and return branches | Explain why approval, bench start, final receipt and handoff are separate events. |
| 5 | Demo anchor C4D8A: ₱9,800 → ₱8,300; Paolo → customer → Maria | State that intake is a seeded checkpoint; the live chain starts at pending admin validation. Keep passwords out of the slide. |
| 6 | Quote → actual receipt → invoice → payment | Use ticket 7's ₱300 variance to explain the cashier validation boundary. |
| 7 | Stock: on hand / reserved / available | Show the separate linked-stock extension: 6/0/6 → 6/1/5 → 5/0/5. Label it expected rehearsal behavior. |
| 8 | Front controller, controllers/services, PDO, database, views | Explain one request's path and where the server checks are made. |
| 9 | 24 base tables; six filtered views; data groups | Cite the final schema and historical verification. Avoid a diagram of all columns. |
| 10 | Server guards, transactions, review/submission/Undo tokens | Distinguish authorization, CSRF, replay recognition and concurrency. |
| 11 | Board and personalized workspaces; role guidance | Show manual refresh, stage guidance and tour replay. Tour completion is not repair completion. |
| 12 | Evidence matrix: implemented / locally tested / needs native validation | Include the prior package's check groups with their method labels. State native MySQL remains unverified. |
| 13 | Known limits and operational boundaries | Cover session replay, count-based numbers, partial requests, provider delivery and short PINs without hiding the practical impact. |
| 14 | Delivered milestone scope; native acceptance gates; discussion | State the current documented milestone status after its tour verification is recorded. Do not invent a subsequent roadmap phase. |

The editable deck accompanying this guide uses this outline and includes project code paths in its speaker notes. The current architecture/handoff records the delivered milestone status; prior handoffs preserve their historical roadmap context.

## 8. Present the limits with confidence

Use precise sentences when the panel asks for assurance:

- **Implemented:** “The controller validates the current ticket and uses a transaction for these related writes.”
- **Locally checked:** “The actual PHP method passed the recorded serial fixture scenarios, including an injected audit failure.”
- **Still to validate:** “That fixture removes native row locks, so the disposable MySQL concurrency gate must pass before I claim that behavior on the target database.”
- **Observed in rehearsal:** “On this named runtime and disposable database, these records and totals were observed after the run.” Use this sentence only after completing the runbook's record.

That language gives the panel a clear way to assess the implementation without turning a source audit, a fixture preview, or a historical benchmark into evidence it does not provide.
