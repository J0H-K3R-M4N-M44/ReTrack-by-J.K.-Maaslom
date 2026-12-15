# RepairTrack Fusion — Guided walkthroughs and defense materials

Prepared 15 December 2026, Asia/Manila.

## Delivery status

This package continues the completed **Board and Supplies** release. It implements the last feature milestone in the documented Fusion roadmap: a role-aware written guide, replayable page tours, and a source-backed defense kit. The earlier foundation, workspace preferences, customer portal, administrator dashboard, cashier/technician workflows, and board/supplies work are retained.

The current checks cover the actual PHP views and browser assets, the walkthrough engine, the server catalog, and existing database-free rules. **Native MySQL acceptance and a seeded live demonstration rehearsal have not been executed in this environment.** The defense runbook records expected outcomes, not an invented rehearsal pass. See the [current verification record](verification/FUSION_WALKTHROUGHS_DEFENSE_CHECKS.txt).

## 1. What a user sees

Open **Help & Guide** from the staff menu, or visit `/guide`. Four ordinary links select Customer, Cashier, Technician, or Administrator guidance. Each guide explains that role's scope, responsibilities, workflow, handoffs, and available page tours. The written guide and role navigation work without JavaScript.

On a supported page, **Start page tour** appears near the top after the client is ready. A tour explains one area at a time and provides Back, Next, Finish walkthrough, Restart, Skip for now, Close, and Open full guide. Escape closes the tour. Closing, skipping, or leaving the page preserves an incomplete position; only Finish marks it complete. The launcher then offers **Resume page tour** or **Replay page tour** as appropriate.

A normal page visit does not automatically start a tour. A permitted **Start guided tour** link from the guide can request a specific tour through `?tour=<id>`. The server accepts that request only when the tour belongs to the actual rendered page and the authenticated audience. Unknown IDs, malformed query values, and unrelated tours are ignored.

### Coverage: 11 page tours, 62 configured steps

| Page tour | Page / entry | Permitted audience | Steps |
|---|---|---|---:|
| Operations overview | `/admin` | Administrator | 6 |
| Cash desk queues | `/cashier` | Cashier; administrator review | 6 |
| New device intake | `/cashier/intake` | Cashier | 5 |
| Cashier ticket workspace | Open an accessible `/cashier/ticket/{id}` | Cashier; administrator review | 6 |
| My bench | `/technician` | Technician | 5 |
| Technician ticket workspace / Bench record review | Open an accessible `/technician/ticket/{id}` | Technician; administrator review | 6 |
| Status board | `/board` | Staff, within existing branch scope | 7 |
| Supplies & stock receiving / Parts for your repairs / Price & stock lookup | `/supplies` | Staff, with role-specific explanations | 6 |
| Your account & workspace | `/settings` | Staff | 5 |
| Find your repair | `/track` or the public home | Public customer tracker | 5 |
| Your repair portal | `/portal/ticket` after code/PIN authentication | Authenticated customer ticket session | 5 |

The guide does not invent a ticket ID to start a contextual tour. It directs staff to an allowed queue or review page, and customers to the tracker when authentication is needed. Tour controls never replace server permission checks. Selecting another role's educational guide does not change session access.

Sources: [WalkthroughCatalog.php](../app/services/WalkthroughCatalog.php), [GuideController.php](../app/controllers/GuideController.php), [shared guide](../app/views/shared/guide.php), [Walkthrough component](../app/views/components/Walkthrough.php).

## 2. Interaction and state protection

The overlay keeps keyboard focus inside its dialog and restores it when closed. The background is inactive while the tour is open; mouse, touch, keyboard shortcuts, and form submissions cannot operate it. The tour has no business API calls and never clicks application controls. It does not create a ticket, approve a quote, record payment, receive stock, send a message, or save account preferences.

A required section that is absent or hidden receives an explanatory fallback. The intake tour leaves the current wizard step unchanged. A hidden dashboard widget remains hidden. Optional unavailable targets can be skipped. The engine can temporarily open a native details disclosure to explain its contents and restores the previous disclosure state on close, including named groups.

The engine resolves targets again when the page changes. It handles a replaced or removed target without retaining a highlight around a detached element. The panel follows viewport changes and keeps navigation available on narrow screens; its text can scroll independently of the controls. Highlighting and scrolling use no smooth animation, and reduced-motion preferences are respected.

An already-open application dialog defers tour startup. An application dialog opened during a tour pauses the tour so the user can complete or dismiss that dialog. Toast notifications do not interrupt the explanation. Tour progress is retained for a later resume.

### Progress storage

| Audience | Location | Key scope | Stored values |
|---|---|---|---|
| Staff | Browser `localStorage` | Version + numeric staff ID + role + tour ID | `version`, `tourId`, `step`, `completed` |
| Customer | Browser `sessionStorage` | Version + customer audience + tour ID | The same four fields |

The key format is `rt_walkthrough:v1:<audience>:<tour-id>`, where a staff audience is `staff:<id>:<role>`. Customer progress is common to customer tours in that browser session; it is not tied to or populated from a particular ticket. Names, contact details, ticket codes, Portal PINs, payment data, and form values are not stored by the tour.

Progress is local to the browser. It does not synchronize through the account preference endpoint or between devices. Clearing browser storage removes it. If storage is blocked, full, or corrupt, the tour remains usable and retains progress in memory for the current page. A future catalog version has a separate key; unsupported client payload versions do not enable the launcher.

Tour text is inserted as text rather than HTML. Client help links must be same-origin HTTP(S); PHP launch paths come from the fixed catalog. The customer templates always use the customer audience even if a staff session also exists.

Sources: [walkthroughs.js](../public/assets/js/walkthroughs.js), [walkthroughs.css](../public/assets/css/walkthroughs.css), [catalog tests](../tests/walkthrough_catalog.php).

## 3. Defense materials

The project contains two editable Markdown documents:

- [Defense guide](FUSION_DEFENSE_GUIDE.md): problem framing, role boundaries, acceptance cases, workflow reasoning, architecture, database structure, transaction boundaries, security controls, limitations, and 18 likely panel questions with source references.
- [Demonstration runbook](FUSION_DEMO_RUNBOOK.md): a timed 14-minute main demonstration, a five-minute fallback, exact seeded records and amounts, role handoffs, expected outcomes, optional exceptions, recovery guidance, and a blank native rehearsal record.

The delivery also includes a printable PDF combining both documents and a separate editable **14-slide PowerPoint** with speaker notes and code references. The slides use the existing RepairTrack branding. Source documents and the presentation identify recorded evidence separately from work that still needs native execution.

### Main demonstration path

Use seeded **ticket 3, C4D8A, PIN 4503**, with Manila technician **Paolo Reyes**. The quote totals **₱9,800** with optional deep cleaning, or **₱8,300** when that optional line is declined. The runbook follows administrator quote validation, customer review/confirmation, technician Start Repair and final receipt, then cashier validation, payment, and verified release.

Customer approval updates the quote. The ticket remains **Awaiting Customer Approval** until the technician records **Start Repair**. That distinction is explicit in the guide and presentation.

The main seed quote has no linked supply IDs, so it does not demonstrate real catalog reservations or consumption. The runbook provides a separate stock-linked extension using **A3F9C** and Manila's **SCR-IP13P-OLED** item. It also includes the seeded **₱6,500 quote / ₱6,800 final receipt** example for ticket **1A8E4** to explain variance review. Those figures come from the seed and workflow code, not from new operational records created during this milestone.

Sources: [seed.sql](../database/seed.sql), [supplies.sql](../database/supplies.sql), [TechnicianController.php](../app/controllers/TechnicianController.php), [CustomerController.php](../app/controllers/CustomerController.php), and the detailed runbook citations.

## 4. Implementation changes

| Area | Change |
|---|---|
| `app/services/WalkthroughCatalog.php` | Fixed, versioned tour definitions; actual-template/role selection; safe launch paths; strict autostart handling; guide cards. |
| `app/views/components/Walkthrough.php` | Server-emitted page payload, hidden-until-ready launcher, written-guide fallback. |
| `app/views/layouts/main.php` | Shared component and local tour assets. |
| `app/views/customer/home.php` | The same component and assets for the standalone tracker; an accessible main target. |
| `app/controllers/GuideController.php`, `app/views/shared/guide.php`, `public/assets/css/guide.css` | Role-aware guide in the shared shell, responsive role/workflow/tour cards, no-JavaScript navigation. |
| `public/assets/js/walkthroughs.js`, `public/assets/css/walkthroughs.css` | Accessible explanatory overlay, state preservation, local progress, dynamic targets, dialog coexistence, responsive presentation. |
| `app/views/shared/settings.php` | Stable section anchors; the existing GET navigation is identified as ordinary navigation rather than a JavaScript tablist. |
| `tests/walkthrough_catalog.php`, `tests/run_all.php` | New database-free contract/permission checks; the legacy guide-render assertion now expects the shared-shell guide hub. |
| `README.md`, architecture and verification documents | Current milestone status, use instructions, source-backed defense material, and explicit remaining acceptance work. |

No business controller, database schema, route registration, Composer dependency, vendor library, upload, or existing application configuration is changed by this milestone. The existing transactional and authorization handlers remain the authority for operational work.

## 5. Verification and limits

The current verification record reports the exact checks and their scope. The real-view harness renders production PHP templates with synthetic authorized fixture data. A small in-memory SQLite database supplies shared-shell lookup data. It does not turn the browser run into a native MySQL end-to-end test.

| Verification area | Current result / scope |
|---|---|
| PHP syntax | 113 project PHP files, excluding vendor: zero syntax errors under PHP 8.2.36 WASM. |
| Database-free suites | 262 assertions across catalog, intake, payment, staff workflow, dashboard layout, board feed, and supply rules: all passed. The new catalog contributes 144 assertions. |
| Actual page tours | All 11 tours / 62 configured steps completed and replayed; Back, Escape, resume after reload, restart, Skip, focus trapping/restoration and form preservation checked. No business POSTs were made by the tours. |
| Engine edge cases | 41 focused checks: dynamic and hidden targets, optional steps, disclosure state, blocked interactions, storage isolation/failure, safe text/links, modal coexistence and navigation cleanup. |
| Responsive tours | Every step on intake, board, tracker and customer portal checked at 320, 390, 768 and 1440 pixels. Controls remained within the viewport. Settings tours checked in all five themes. |
| Guide | 76 checks passed across four widths and five themes: responsive layouts, permission-aware links, sampled normal/action text contrast, no-JavaScript role navigation and FAQ. |
| Application dialogs | Actual Bootstrap settings, board drawer and SweetAlert modal/toast checks passed. A visibility race in board-drawer focus transfer was fixed and passed five repeated checks. |
| Deployment paths | Tour and guide links tested under `/demo/public`; unrelated autostart requests rejected. |
| Native MySQL and live demonstration | Not executed. Existing disposable-database gates and the runbook rehearsal record remain required follow-up. |

The checks are focused functional and accessibility-behavior checks in headless Chromium. They are not a formal WCAG audit, an assistive-technology certification, a cross-browser/device certification, a load benchmark, or proof of production readiness. No real email/SMS delivery was tested or claimed. Earlier database-backed reports remain historical evidence with their original scope.

### Commands available in the project

These seven suites do not require a database:

```bash
php tests/walkthrough_catalog.php
php tests/intake_workflow.php
php tests/payment_workflow.php
php tests/staff_workflow.php
php tests/dashboard_layout.php
php tests/board_feed.php
php tests/supply_workflow.php
```

Run database-writing checks only against a disposable, fully migrated offline MySQL/MariaDB copy. The earlier milestone handoffs describe the prerequisites and boundaries:

```bash
php tests/run_all.php
php tests/event_storage.php
php tests/optimization.php
php tests/dashboard_integration.php --offline-copy
php tests/workflow_integration.php --offline-copy
php tests/inventory_integration.php --offline-copy
```

The inventory gate needs native PHP with PDO MySQL and `proc_open`, offline demo mode, and permission to create/drop its temporary audit-failure trigger. Follow [Board and Supplies verification](FUSION_BOARD_SUPPLIES.md) and the earlier handoffs before running these commands. Do not point fixture-writing checks at operational data.

## 6. Apply and continue

1. Back up the current application files and the normal database/upload state before updating an existing installation.
2. Apply the updated project files while retaining the installation's existing configuration, database, uploads, and storage. **No migration or fresh seed import is required for an existing Fusion/24-table installation.** Fresh setup instructions reset data and belong only on an empty demo copy.
3. Refresh open pages so the new local CSS and JavaScript are loaded. Check Help & Guide, one staff page tour, and the customer tracker tour. If JavaScript is unavailable, use the written guide.
4. On a disposable native database copy, run the pending integration gates and rehearse the documented seeded path. Record actual results in the runbook before presenting them as verified.
5. Prepare deployment and provider configuration according to the project's existing installation documentation. Production use remains subject to that acceptance work.

All documented Fusion feature milestones are now implemented. The next work is **native database acceptance, seeded demonstration rehearsal, and deployment preparation**, rather than an invented additional feature phase. To roll back this interface milestone, restore the preceding Board and Supplies application files; there is no new database state to reverse. Optional browser tour-progress keys can be cleared separately.
