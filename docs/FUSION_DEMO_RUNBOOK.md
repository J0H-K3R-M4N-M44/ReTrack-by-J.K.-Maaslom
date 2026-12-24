# RepairTrack Fusion — Demonstration runbook

**Purpose:** a 14-minute defense demonstration, a five-minute fallback, and repeatable practice paths for the completed workspaces. Use this with the [defense guide](FUSION_DEFENSE_GUIDE.md).

**Evidence status:** the record map and expected behavior below were audited against the packaged SQL, PHP controllers, models, and views. This document does **not** record a completed native MySQL rehearsal. A native database service was unavailable during preparation. Complete the rehearsal record at the end on a disposable offline installation before presenting live database writes. Earlier local checks are described in the [Board and Supplies handoff](FUSION_BOARD_SUPPLIES.md); they are not a substitute for that rehearsal.

## 1. Prepare the demonstration

### Readiness checklist

- [ ] Use a disposable offline database. A fresh copy follows the [README setup](../README.md), including the final catalog optimization step. The schema and seed imports reset data; they belong on a blank demo database. Existing installations follow [Migration and rollback](MIGRATION.md).
- [ ] Confirm PHP 8.2+, PDO MySQL, mbstring, dependencies, the application server, and the database connection. Confirm the configured base URL opens the application and its local assets.
- [ ] Use the [offline configuration example](../config/config.offline.example.php): email logging and mock SMS. A success message about notification work does not establish delivery to a real inbox or phone.
- [ ] Confirm the primary fixture is ticket **3 / C4D8A**, still **Awaiting Admin Validation**, with quote **1**, version **1**, and no receipt or invoice. It must belong to Manila and technician Paolo Reyes. The admin approval action sets a fresh expiry deadline.
- [ ] Confirm backup **D9A1F** is still awaiting the customer's decision and its quote is not overdue. Its seeded expiry is five days after import; old copies may need a fresh disposable seed. Do not change the computer clock or bypass expiry guards.
- [ ] Prepare separate browser profiles for Admin, Manila Cashier, Manila Technician Paolo, and Customer. Ordinary tabs share the staff session; separate private windows in one browser may also share it. Check the visible staff name before every role handoff.
- [ ] Open the four primary pages listed below. Refresh each workspace when taking over from the previous role so its state and forms are current.
- [ ] Rehearse the relevant walkthroughs using the keyboard and reduced motion. During the timed talk, show only one or two steps, then close the tour before performing a business action.
- [ ] Check the projector viewport and browser zoom. Keep the important total, status, and next action visible. Have a saved copy of the defense slides available if the application cannot connect.
- [ ] Check whether the selected build includes Leaflet. Complete the [map review](#g-leaflet-map-review--separate-xampp-rehearsal) and record the outcome for this revision.
- [ ] Record the actual rehearsal outcome, errors, and database/runtime versions at the end. Screenshots from fixture browser tests must be labeled as fixture previews; they are not proof of native writes.

All paths in this runbook are relative to the configured application base. For the default local installation, prefix them with **http://localhost/RepairTrack/public**. The route registry is [public/index.php](../public/index.php).

### Staff profiles and role handoffs

These are fictional seed accounts, not operational credentials. Use the offline demo login chips where available, or the fixture password documented under **Default Login Credentials** in the [README](../README.md). Do not put an installation's real password in the slides or rehearsal record.

| Profile | Seed user | Account | Branch and initial page |
|---|---:|---|---|
| Admin | 1 — Alex Rivera (Admin) | admin@repairtrack.local | All branches; /admin/quotes?branch_id=1 |
| Manila Cashier | 2 — Maria Santos | cashier.mnl@repairtrack.local | MNL-01; /cashier/intake |
| Manila Technician — primary | 5 — Paolo Reyes | tech2.mnl@repairtrack.local | MNL-01; /technician/ticket/3 |
| Manila Technician — extensions | 4 — Juan Dela Cruz | tech1.mnl@repairtrack.local | MNL-01; /technician/ticket/1 |
| Cebu Cashier — delivery/return | 3 — Carlo Mendoza | cashier.ceb@repairtrack.local | CEB-02; /cashier/ticket/12 |
| Cebu Technician — parts example | 6 — Liza Bautista | tech1.ceb@repairtrack.local | CEB-02; /technician/ticket/6 |
| Customer — primary | Ticket session, no staff account | Code C4D8A, PIN 4503 | /track?code=C4D8A, then /portal/ticket |

The primary presentation uses the first three staff profiles and the customer profile. It does not require the other technicians to impersonate Paolo. Source: [database/seed.sql](../database/seed.sql); access and session behavior: [Auth.php](../app/core/Auth.php).

### Exact walkthrough entry points

Open **Help & Guide** in the existing navigation, or **/guide**. A permitted guide card offers **Start guided tour**. On the destination page, the control reads **Start page tour**, **Resume page tour**, or **Replay page tour**, according to browser progress. Contextual ticket cards first take the user to a queue; open an accessible ticket before starting its tour.

| Tour ID | Page / explicit launch path | Permitted audience |
|---|---|---|
| admin-overview | /admin?tour=admin-overview | Admin |
| cashier-queue | /cashier?tour=cashier-queue | Cashier or Admin |
| cashier-intake | /cashier/intake?tour=cashier-intake | Cashier |
| cashier-ticket | /cashier/ticket/{accessible ID}?tour=cashier-ticket | Cashier or Admin, after normal ticket access checks |
| technician-queue | /technician?tour=technician-queue | Technician |
| technician-ticket | /technician/ticket/{accessible ID}?tour=technician-ticket | Technician or Admin, after normal ticket access checks |
| status-board | /board?tour=status-board | Signed-in staff |
| supplies | /supplies?tab=catalog&tour=supplies | Signed-in staff, with role-specific steps |
| settings | /settings?tab=tabs&tour=settings | Signed-in staff |
| customer-tracker | /track?tour=customer-tracker | Public |
| customer-portal | /portal/ticket?tour=customer-portal | Authenticated customer ticket session |

The catalog contains **11 tours and 62 configured steps**. A tour query starts only a tour permitted on the page actually rendered. Reading a different role's guide changes the explanation, not the account's permissions. Staff tour progress is stored locally for the account, role, catalog version, and tour; customer progress uses browser session storage. It contains progress metadata, not a ticket, PIN, or form draft. These browser records are separate from account-saved appearance preferences.

Practice Tab/Shift+Tab, Back, Next, close/Escape, resume, completion, and replay with reduced motion enabled. Use **Read guide** when JavaScript is unavailable. A tour still works when browser storage is blocked, but its progress may not survive a reload. Tours explain controls without submitting forms or modifying tickets, stock, payments, or quotes. Sources: [WalkthroughCatalog.php](../app/services/WalkthroughCatalog.php), [Walkthrough.php](../app/views/components/Walkthrough.php), [walkthroughs.js](../public/assets/js/walkthroughs.js), [guide view](../app/views/shared/guide.php). Runtime results belong in the [current walkthrough handoff](FUSION_WALKTHROUGHS_DEFENSE.md); the native rehearsal record below remains separate.

## 2. Exact fixture map

The following IDs and values apply to an untouched seeded database. The dates are relative to SQL import time. After any successful demo write, inspect the current state instead of assuming the seed still applies.

### Tickets and useful checkpoints

| ID; code / PIN | Customer and device | Branch; technician | Seeded status / use |
|---|---|---|---|
| 1; A3F9C / 4501 | Miguel Tan — Apple iPhone 13 Pro | Manila; Juan | Received. Intake slip and stock-linked quote extension. |
| 2; B7E2D / 4502 | Sofia Lim — Lenovo ThinkPad X1 Carbon | Manila; Juan | Diagnosing. Empty quote builder. |
| 3; C4D8A / 4503 | Rafael Ong — Apple MacBook Air M2 | Manila; Paolo | Awaiting Admin Validation. **Primary live path.** |
| 4; D9A1F / 4504 | Camille Garcia — Samsung Galaxy S23 Ultra | Manila; Juan | Awaiting Customer Approval. Optional upgrade and denial alternatives. |
| 5; E2B6C / 4505 | Gabriel Villanueva — ASUS ROG Zephyrus G14 | Manila; Paolo | In Repair. Seeded customer-visible notes and chat. |
| 6; F5C3E / 4506 | Hannah Aquino — Apple iPad Air 5th Gen | Cebu; Liza | Waiting for Parts. Illustrates a parts delay; no seeded quote or linked request. |
| 7; 1A8E4 / 4507 | Daniel Ramos — Xiaomi 13T Pro | Manila; Juan | Repaired - For Validation. Accepted quote ₱6,500; final receipt ₱6,800. |
| 8; 2B7F9 / 4508 | Patricia Cruz — OnePlus 11 5G | Cebu; Liza | Unrepairable - Ready for Return. Reason recorded; ₱300 diagnostic fee, no invoice. |
| 9; 3C6A2 / 4509 | Kevin Navarro — Dell XPS 13 9310 | Manila; Paolo | Denied - Ready for Return. ₱300 diagnostic invoice already Paid. |
| 10; 4D5B8 / 4510 | Bianca Flores — Custom Mini-ITX Gaming PC | Cebu; Liza | Quote Expired. ₱300 diagnostic fee, no invoice. |
| 11; 5E4C1 / 4511 | Joshua Soriano — Apple iPhone 14 | Manila; Juan | Ready for Pickup. Invoice ₱3,800 Paid; release handler Maria. |
| 12; 6F3D7 / 4512 | Angela Mercado — HP Pavilion 15 | Cebu; Liza | Out for Delivery. Invoice ₱5,600 Paid; handler Carlo; LBC Express, LBC-OUT-99201. |
| 13; 7A2E6 / 4513 | Mark Castaneda — Apple MacBook Pro 14 M1 | Manila; Juan | Released. Invoice ₱11,500 Paid; historical release by Maria. |
| 14; 8B1F5 / 4514 | Nicole Morales — Samsung Galaxy Z Flip 4 | Cebu; Liza | Released. Invoice ₱6,200 Paid; historical release by Carlo. |
| 15; 9C0A4 / 4515 | Christian Dizon — Sony PlayStation 5 | Manila; Paolo | Released. Invoice ₱4,500 Paid; historical release by Admin. |

Source for every row: [database/seed.sql](../database/seed.sql). Open staff records at **/cashier/ticket/{ticket ID}** or **/technician/ticket/{ticket ID}**, using a permitted role and branch. Customer access always goes through the code/PIN form; adding a ticket ID to the portal URL does not authenticate that ticket.

### Amounts worth memorizing

| Fixture | Composition | Exact expected amount |
|---|---|---:|
| C4D8A, quote 1 | Battery ₱5,800 + battery/keyboard labor ₱2,500 + optional deep clean ₱1,500 | ₱9,800 with optional item; **₱8,300 without it** |
| D9A1F, quote 2 | OLED ₱9,500 + USB-C sub-board ₱1,200 + labor ₱1,500 + optional protector ₱600 | ₱12,800 with optional item; **₱12,200 without it** |
| 1A8E4, quote 4 / receipt 1 | Screen ₱4,500 + battery ₱1,000 + labor ₱1,000; receipt adds adhesive ₱300 | **₱6,500 → ₱6,800**, difference ₱300 |
| A paid return, 3C6A2 | No repair subtotal; diagnostic fee only | ₱300 Paid |

The primary repaired-device invoice uses its validated final receipt. The ticket's seeded ₱300 diagnostic fee is **not added** to that repaired-device bill. Existing invoices retain their recorded amounts. Sources: [InvoiceAmounts.php](../app/services/InvoiceAmounts.php), [InvoiceModel.php](../app/models/InvoiceModel.php).

### Inventory anchors

Use branch plus SKU to locate an item; auto-generated supply IDs are not part of the rehearsal contract.

| Branch / SKU | Item | Seeded on hand / reserved / available | Relevant amount |
|---|---|---|---:|
| Manila / SCR-IP13P-OLED | iPhone 13 Pro OLED Display Assembly | 6 / 0 / 6 | Selling ₱6,800 |
| Manila / BAT-MBA-M2 | MacBook Air M2 A2681 Battery Pack | 4 / 0 / 4 | Selling ₱4,800 |
| Manila / FAN-MBA-M1 | MacBook Cooling Fan & Thermal Paste Kit | 0 / 0 / 0 | Cost ₱750; selling ₱1,500 |
| Cebu / SCR-S23U-AMOL | Samsung Galaxy S23 Ultra AMOLED Screen | 1 / 0 / 1 | Selling ₱10,500 |

The seed also creates a **Pending**, unlinked Manila request for one MacBook Pro 14 M3 display, and an **Approved** Manila request for **four FAN-MBA-M1** units with PO reference **PO-2026-0142**. Both are requested by Juan; neither is linked to ticket F5C3E. Sources: [supplies.sql](../database/supplies.sql), [supplies_seed_models.sql](../database/supplies_seed_models.sql).

**Seed boundary:** the existing seeded quote and receipt lines have no supply reference. Text that resembles a catalog part does not create an allocation. The primary C4D8A path therefore demonstrates pricing, approval, receipt, payment, and release; it should produce **no inventory reservation or consumption**. Use the stock-linked extension in section 5 to demonstrate those writes. The relevant relationship is added in [supplies.sql](../database/supplies.sql) and used by [SupplyService.php](../app/services/SupplyService.php).

## 3. Primary demonstration — 14 minutes

The intake is a seeded checkpoint. From the pending quote onward, keep **C4D8A** on screen across all role handoffs. Say this once so the audience knows which actions are happening live.

### 0:00–0:45 — Frame the workflow

Open **/guide** and the role guidance. Say: “RepairTrack connects the front desk, technician, administrator, and customer through one ticket. I will show a seeded intake, then take C4D8A from quote validation through verified release.” Briefly start the relevant page tour and close it before moving on.

**Evidence to show:** the current role, the role guide, and the difference between customer tracking access and staff sign-in. The guide explains the workspace; it does not approve, pay, or release a record.

### 0:45–2:00 — Cashier: establish what arrived

In **Maria's** profile, show **/cashier/intake** and its four sections: Customer, Device and issues, Arrival, and Review and create. Explain the required serial/IMEI and acknowledgment. Point out that Mail-in requires courier and tracking details. Leave this preview without selecting **Create ticket**.

Open **/cashier/slip/3**. The existing record is Rafael Ong's MacBook Air M2, serial **C02YM492Q6L4**, with MagSafe cable and sleeve. It arrived by **LBC Express**, tracking **LBC-8829103**. The seed records “Box intact, minor scratches on bottom lid.” Use the tracking code/PIN only as fictional demo data.

Say: “The intake establishes the customer, device, branch, accessories, and arrival record before diagnosis.” The slip is a seeded record, not the result of the unsaved preview. Sources: [intake view](../app/views/cashier/intake.php), [IntakeWorkflow.php](../app/services/IntakeWorkflow.php), [seed.sql](../database/seed.sql).

### 2:00–3:15 — Admin: validate the proposed work

Switch to **Alex's** profile and **/admin/quotes?branch_id=1**. Find **C4D8A**, quote **v1**, submitted by **Paolo Reyes**. Show the required ₱8,300 and optional ₱1,500 lines. Enter a short fixture note such as “Demo: pricing reviewed” and select **Approve & Notify Customer**.

**Expected change:** the quote becomes **Awaiting Customer Approval**, and the ticket moves from **Awaiting Admin Validation** to **Awaiting Customer Approval**. This is the administrator's pricing review, not the customer's consent. With the offline transports, notification work is logged/mock. Sources: [AdminController::approveQuote](../app/controllers/AdminController.php), [admin quote view](../app/views/admin/quotes.php).

### 3:15–5:15 — Customer: make an informed choice

In the separate customer profile, open **/track?code=C4D8A**, enter PIN **4503**, and open the ticket. Uncheck **Thermal pad & internal dust deep clean**. Show the total changing from **₱9,800 to ₱8,300**. Select **Review approval**, read the review total, then **Confirm approval**.

**Expected change:** quote 1 becomes **Approved by Customer**, with an approved total of **₱8,300** and the optional line declined. The **ticket still says Awaiting Customer Approval** until the technician starts repair. A customer-visible approval update is added. Explain that the review step binds the selected quote and items; an altered or superseded quote must be reviewed again. Sources: [CustomerController::respondQuote](../app/controllers/CustomerController.php), [customer quote view](../app/views/customer/quote.php), [QuoteModel.php](../app/models/QuoteModel.php).

### 5:15–7:30 — Technician: record start and actual work

Switch to **Paolo's** profile, refresh **/technician/ticket/3**, and select **Start Repair**. Show **In Repair** and the repair-start timestamp. In Progress notes, enter **“Demonstration: accepted battery and keyboard work is being recorded.”** Select **Post Note**. Keep the wording explicitly fictional; this presentation does not establish physical repair quality.

Open **Final receipt**. The builder should contain the two accepted lines: battery **₱5,800** and labor **₱2,500**. The declined ₱1,500 upgrade should be absent. Retain quantity one and both agreed prices. Enter **“Demonstration: completion record for accepted battery replacement and keyboard cleaning.”** Select **Mark Repaired & Submit Receipt**.

**Expected change:** a final receipt of **₱8,300**, a completion timestamp, and status **Repaired - For Validation**. Explain that a final receipt records actual work; the cashier still has to validate it. No stock change is expected for these unlinked seed lines. Sources: [TechnicianController.php](../app/controllers/TechnicianController.php), [technician ticket view](../app/views/technician/ticket.php), [ReceiptModel.php](../app/models/ReceiptModel.php).

### 7:30–10:00 — Cashier: validate and settle the invoice

Return to **Maria**, refresh **/cashier/ticket/3**, and compare quote and receipt. Show the accepted **₱8,300** and the actual **₱8,300**, including the line items. Select **Validate Technician Receipt**.

In Payment, confirm the bill is **₱8,300**, diagnostic fee **₱0** for this repaired device. Choose **Cash**, amount **8300.00**, and reference **DEMO-C4D8A-PICKUP**. Select **Record invoice & payment** once. This records a fictional collection in the demo ledger; it does not charge a card, wallet, or bank account.

**Expected change:** a new invoice and payment, payment status **Paid**, zero remaining balance, and ticket **Ready for Pickup**. With no earlier release choice, this handler treats the repaired ticket as pickup. Show **/cashier/invoice/3/print** if time permits: that route uses the **ticket ID**, not the new invoice ID. Do not predict the generated invoice number. Sources: [CashierController::recordPayment](../app/controllers/CashierController.php), [InvoiceAmounts.php](../app/services/InvoiceAmounts.php), [InvoiceModel.php](../app/models/InvoiceModel.php).

### 10:00–11:00 — Cashier: verify the handoff

In Release Device, enter ticket code **C4D8A** and PIN **4503**. Select **Confirm Release & Send E-Receipt** and confirm the application dialog. Do not enter a real government-ID number for this fixture.

**Expected change:** **Released**, a release timestamp, and the recorded code/PIN verification note. Explain that payment and identity verification serve different purposes. Read the notification log if delivery status is challenged; the offline demonstration uses logging/mock transports. Sources: [CashierController::releaseDevice](../app/controllers/CashierController.php), [cashier ticket view](../app/views/cashier/ticket.php).

### 11:00–12:15 — Admin: inspect the evidence and branch context

Open **/admin/audit**, then **/board**. Show the latest ticket actions and find **C4D8A** in **Completed**. A released record leaves the active queue. Show **Refresh now**, the branch filter, and one alternate view. Explain that structured operations remain in their workspaces.

Open **/supplies?branch_id=1**. Find **BAT-MBA-M2** and show **On hand 4 / Reserved 0 / Available 4** if the seed is otherwise untouched. Explain why the text-only seeded quote did not change this stock. The catalog's ₱4,800 selling price is distinct from the seeded quote's agreed ₱5,800 part line; a catalog similarity is not an inventory link.

For dashboard figures, use **/admin?branch_id=1&refresh=1** to bypass the short summary cache. Date-based figures depend on the date of seed import; present the live result, not a memorized monthly total. Sources: [BoardController.php](../app/controllers/BoardController.php), [SupplyModel.php](../app/models/SupplyModel.php), [AdminController::dashboard](../app/controllers/AdminController.php).

### 12:15–13:15 — Cashier: show a real exception in the fixtures

Open **/cashier/ticket/7** as Maria. The accepted quote is **₱6,500**; the final receipt is **₱6,800** because of **Waterproof Frame Adhesive Seal, ₱300**. Read the technician's explanation. Leave this separate example unvalidated during the main presentation.

Say: “Matching totals are useful, but the cashier also compares actual items and explanations. This fixture shows a difference that needs review before billing.” Do not claim that the application has collected a second customer approval for this receipt variance; the implemented gate is cashier validation. Sources: [seed.sql](../database/seed.sql), [cashier ticket view](../app/views/cashier/ticket.php), [ReceiptModel.php](../app/models/ReceiptModel.php).

### 13:15–14:00 — State what the demonstration establishes

Show the evidence/limitations slide. Say: “This flow records customer choice, actual repair items, the payment, and verified release across roles. The packaged local checks exercise interfaces and guarded controller/model paths. Native MySQL locking, concurrent writes, and real provider delivery need their own recorded validation.” Leave the live status or final receipt visible for questions.

### Expected end state of this exact run

| Record | Expected result |
|---|---|
| Ticket 3 | Released; same customer, branch, and assigned technician |
| Quote 1 | Approved by Customer; approved total ₱8,300; optional deep clean declined |
| Ticket 3 final receipt | One new receipt totaling ₱8,300, validated by Maria |
| Ticket 3 invoice / payment | One new invoice, one Cash payment of ₱8,300, Paid, balance ₱0 |
| Ticket 3 history | Admin approval, start, completion, pickup, release; customer approval/progress notes |
| Catalog stock | Unchanged by the unlinked seed quote/receipt |
| Ticket 7 | Still Repaired - For Validation; seeded mismatch remains available |
| Intake preview | No ticket or customer created by the preview |

These are **expected outcomes**, to be checked during native rehearsal. This runbook has not executed them. Repeating the whole sequence requires another untouched disposable copy; Board Undo is not a way to reset payments, receipts, or release.

## 4. Five-minute fallback

Use this if time is shortened or live workflow writes cannot be demonstrated. When the application is unavailable, use the same sequence in the slides and explicitly call it a source walkthrough. Do not describe it as a live database run.

| Time | Page or slide | Show and say |
|---|---|---|
| 0:00–0:40 | /guide; role/workflow slide | Explain the three staff roles and ticket-scoped customer access. Show the guided walkthrough entry. |
| 0:40–1:20 | Maria: /cashier/slip/3 | Show the seeded device, branch, arrival, and tracking handoff. |
| 1:20–2:15 | Customer: D9A1F / 4504 | Show required and optional quote items; toggle the ₱600 protector to demonstrate ₱12,800 versus ₱12,200. Do not confirm a decision. If this backup quote expired, show its recorded quote and explain the expiry gate. |
| 2:15–3:20 | Maria: /cashier/ticket/7 | Explain ₱6,500 quote versus ₱6,800 receipt and the validation-before-billing gate. |
| 3:20–4:10 | Maria: /cashier/ticket/11; Admin: /supplies?branch_id=1 | Show already-paid pickup eligibility and the code/PIN release form without submitting; show the three stock quantities. |
| 4:10–5:00 | Evidence/limitations slide | Distinguish implemented features, recorded local checks, and outstanding native integration. |

This fallback submits no approval, repair completion, stock receipt, payment, or release. Login, normal page loads, and QR retrieval may still create session or operational log activity.

## 5. Alternate paths for practice or panel questions

Choose one extension in a separate rehearsal. These are not extra steps required for the 14-minute presentation.

### A. Declined quote and diagnostic return — replace the primary approval path

Use **D9A1F / 4504** in a fresh customer session. Select **Review decline** and read the **₱300** diagnostic fee before **Confirm decline**. Expect **Denied - Ready for Return**, with the fee recorded on ticket 4. As Maria, open **/cashier/ticket/4**, record **₱300** Cash, then verify D9A1F / 4504 for release. Do not charge the ₱12,800 proposed repair. If only the paid return needs to be shown, seeded **3C6A2 / 4509** already has a Paid ₱300 invoice and Maria as handler. Sources: [CustomerController.php](../app/controllers/CustomerController.php), [InvoiceAmounts.php](../app/services/InvoiceAmounts.php), [seed.sql](../database/seed.sql).

### B. Quote revision — replace primary admin approval

On pending **C4D8A**, Alex selects **Return for Revision** with a meaningful fixture remark. Expect quote 1 **Returned for Revision** and ticket **Diagnosing**. Paolo can submit a new version from **/technician/ticket/3**; the earlier version remains in the history. Recheck all prices and optional choices rather than assuming the builder restores the old quote. This changes the version and cannot be combined with the exact primary quote-1 expectations. Sources: [AdminController::returnQuote](../app/controllers/AdminController.php), [TechnicianController::submitQuote](../app/controllers/TechnicianController.php), [QuoteModel.php](../app/models/QuoteModel.php).

### C. Genuine stock reservation and consumption — allow 6–8 extra minutes

Start with **A3F9C**, assigned to **Juan**, and Manila SKU **SCR-IP13P-OLED**, initially **6 / 0 / 6**. Juan opens **/technician/ticket/1**, starts diagnosis, and submits two required quote lines: choose item type **Part**, then the actual stock picker entry for that SKU, quantity **1**, unit price **₱6,800**; add a second line with type **Labor**, **“Demo screen replacement labor”**, quantity **1**, **₱1,000**. Total: **₱7,800**. Retain the stock picker reference; a typed description alone is insufficient.

Alex approves the new quote. The customer logs in with **A3F9C / 4501** and reviews/confirms **₱7,800**. Inspect Manila stock: expected **On hand 6 / Reserved 1 / Available 5**, with an allocation on ticket 1. Juan starts repair and submits a matching final receipt retaining the stock reference. Expected stock becomes **5 / 0 / 5**, with consumption in the ledger. This extension is the appropriate place to demonstrate stock, and it still needs native rehearsal. Sources: [TechnicianController.php](../app/controllers/TechnicianController.php), [SupplyService::reserveForTicketQuote / consumeForTicketReceipt](../app/services/SupplyService.php), [supplies.sql](../database/supplies.sql).

### D. Parts delay and supplier receiving — allow 3–4 extra minutes

First inspect **F5C3E** as **Liza**, **/technician/ticket/6**. Its seeded status is Waiting for Parts, and its customer-visible note describes an ordered charging IC. The seed does not contain the associated quote/request; present this as a status checkpoint.

For an independently reproducible receipt, use **Alex → /supplies?branch_id=1&tab=requests**. Locate the **Approved** request for **four MacBook Cooling Fan & Thermal Paste Kit units**, **FAN-MBA-M1**, PO **PO-2026-0142**. Receive that request into Manila using supplier **MacSource PH**, today's valid invoice date, quantity **4**, unit cost **₱750**, and a fictional reference **DEMO-FAN-RECEIPT**. Leave selling price blank to retain its existing value. Review total **₱3,000** before saving once.

Expected: request **Received**, a supplier invoice/line and matching ledger movement, stock **4 / 0 / 4**. The request is not linked to F5C3E; this receipt must not be described as resuming that Cebu ticket. The implementation requires full request quantity in its linked receiving line; it does not track partial request fulfillment. Sources: [SupplyController.php](../app/controllers/SupplyController.php), [SupplyService::receiveSupplierInvoice](../app/services/SupplyService.php), [supplies.sql](../database/supplies.sql).

### E. Delivery instead of pickup

In a fresh primary run, after technician completion but before payment, the customer selects **Delivery** in the portal. Maria validates the receipt and records the full **₱8,300** payment. Then enter courier **Demo Courier** and tracking **DEMO-C4D8A-DELIVERY** in the cashier workspace and select **Mark Out for Delivery**. Expect **Out for Delivery**, with both courier fields recorded. A later confirmed delivery handoff can be recorded with the same eligible release verification flow.

For a seeded delivery checkpoint without new dispatch, use **Carlo → /cashier/ticket/12** and **6F3D7 / 4512**. The existing courier is LBC Express, tracking LBC-OUT-99201, invoice ₱5,600 Paid. Manila's cashier cannot use this Cebu record. Sources: [CustomerController::selectReleaseMethod](../app/controllers/CustomerController.php), [CashierController::dispatchDelivery / releaseDevice](../app/controllers/CashierController.php), [seed.sql](../database/seed.sql).

### F. Unrepairable or expired return

Use Carlo with **ticket 8**, unrepairable with a recorded corrosion reason, or **ticket 10**, expired quote. Both begin with a **₱300 diagnostic fee and no invoice**. Review the reason/expiry, record only the diagnostic fee if demonstrating payment, then verify the corresponding code/PIN for release. Do not present seed expiry as a cron job just executed. A live expiry check changes eligible records and belongs in a separate rehearsal. Sources: [seed.sql](../database/seed.sql), [QuoteExpiryService.php](../app/services/QuoteExpiryService.php), [CashierController.php](../app/controllers/CashierController.php).

### G. Leaflet map review — separate XAMPP rehearsal

Record the application revision and base URL before opening the map. In the Fusion revision merged into `main` by PR #78 (`33aae58`), the Leaflet assets and location/tile endpoints were removed. The seeded **6F3D7** delivery checkpoint still shows the courier and tracking number. On that build, verify those details in Carlo's ticket and in the customer portal and record **Unavailable in this build** for the map checks. On a revision that includes Leaflet, use the map screens, staff roles, and active delivery fixture provided by that revision.

| Check | XAMPP procedure | Expected result |
|---|---|---|
| Branch markers | With internet access, open the branch map and compare each demo branch marker with its configured latitude and longitude. Open each marker popup. | Each configured branch in scope has one marker at the expected position with the correct branch name. |
| Courier location update | Open an active demo delivery with the authorized tracking view. In a separate profile, use the assigned demo courier's location-sharing control. Use browser geolocation overrides to send two distinct fictional positions. Keep the tracking view open and record when each update appears. | The first position produces a courier marker. The second moves that marker to the new position on the same delivery. The location timestamp advances where shown. Record the observed refresh time. |
| No location yet | Open an active demo delivery that has never received a location update. | The view indicates that the location is unavailable, or leaves the courier marker absent while keeping ticket and courier details readable. |
| Offline with cached tiles | While online, open the map at the planned zoom and load the demo viewport. Note the extent and zoom. Disconnect internet access while keeping Apache, MySQL, and `localhost` available. Reload the same viewport with the browser cache disabled so the server-side tile cache can be tested. | The map renders the prepared tiles if the build has a local tile cache or offline tile pack. Record which tiles loaded and confirm that configured branch markers and the last saved courier location can still be displayed. |
| Offline outside cached coverage | While still disconnected, pan to an area or zoom level outside the prepared coverage. Reopen the local ticket page, then restore internet access and retry the map. | Record how missing tiles appear. Ticket status, courier name, and tracking number remain readable, and the map can retrieve tiles again after connectivity returns. |

Keep both profiles on the XAMPP machine so disconnecting internet access leaves the local app reachable. If the courier view offers browser geolocation, use `localhost` or an HTTPS origin and allow location access. Use only fictional coordinates and a disposable demo database. Capture the before and after marker positions and the offline result during rehearsal. For a live defense on a map-enabled build, show one branch popup and one courier update. Keep the offline result available as recorded evidence.

## 6. Recover cleanly during a demonstration

| Observation | Presenter response |
|---|---|
| Wrong role or branch shown | Switch to the prepared profile; refresh the ticket. Do not change assignments to make a demonstration URL work. |
| Quote is already processed or overdue | Explain the visible gate. Use a still-valid backup or the five-minute source walkthrough. Do not change SQL or clock settings mid-demo. |
| Start Repair is missing after approval | Refresh Paolo's ticket and inspect both ticket and quote status. The expected pair is Awaiting Customer Approval / Approved by Customer. |
| Form says it expired or CSRF failed | Refresh and review the current record. Use the newly rendered form after confirming what was already saved. |
| Connection drops after payment/receiving | Inspect invoice, payment, request, and ledger state before entering a new form. Session tokens do not provide durable cross-session deduplication. |
| Board appears stale | Use Refresh now and check the visible stale-data notice. Hidden or paused pages do not follow the ordinary polling cadence. |
| Notification success wording appears offline | Explain log/mock mode and inspect the operational result. Do not claim a delivered email/SMS from a toast. |
| Map tiles are blank or partial | Verify that the local ticket still loads. Return to the prepared viewport and zoom, or show the recorded offline map result. |
| Native database is unavailable | Stop business submissions, use the fallback/slides, and state that native execution remains unverified. |

Sources: [staff workflow replay limits](FUSION_STAFF_WORKFLOWS.md), [Board and Supplies boundaries](FUSION_BOARD_SUPPLIES.md), [PaymentSubmission.php](../app/services/PaymentSubmission.php), [SupplySubmission.php](../app/services/SupplySubmission.php).

## 7. Native rehearsal record — complete on the target installation

**Current status: NOT EXECUTED for this document.** Source audit and prior fixture checks must not be entered as a native rehearsal pass.

| Field | Record during rehearsal |
|---|---|
| Date, presenter, application revision/package | ____________________ |
| PHP / PDO MySQL / database versions | ____________________ |
| Disposable database name and fresh seed date | ____________________ |
| Email/SMS transport mode | ____________________ |
| Browser/profile labels; viewport/reduced motion | ____________________ |
| Main C4D8A path: expected versus observed | ____________________ |
| Resulting receipt/invoice identifiers | ____________________ |
| Role and branch guard observation | ____________________ |
| Optional stock path: before / reserved / consumed | ____________________ |
| Leaflet branch markers: branches checked, coordinates and popup results | ____________________ |
| Courier location: delivery fixture, before/after positions and observed refresh time | ____________________ |
| Offline tiles: prepared viewport/zoom, cached and uncached results, ticket details | ____________________ |
| Failures, corrective action, rerun outcome | ____________________ |
| Evidence filenames or recording location | ____________________ |

The native integration gates are separate from a timed presentation. On a disposable, fully migrated offline copy, follow the prerequisites in the corresponding handoffs and run:

    php tests/dashboard_integration.php --offline-copy
    php tests/workflow_integration.php --offline-copy
    php tests/inventory_integration.php --offline-copy

The workflow and inventory gates require native PHP/PDO MySQL and process support; the inventory gate also creates a temporary audit-failure trigger. Record successful exits and their output before claiming those checks passed. The earlier database suites and the database-free commands are listed in [VERIFICATION.md](VERIFICATION.md), [FUSION_STAFF_WORKFLOWS.md](FUSION_STAFF_WORKFLOWS.md), and [FUSION_BOARD_SUPPLIES.md](FUSION_BOARD_SUPPLIES.md).
