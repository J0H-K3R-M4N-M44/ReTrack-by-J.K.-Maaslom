# RepairTrack Fusion — Board and Supplies

Date: 15 December 2026 (Asia/Manila)  
Baseline: completed Fusion Cashier and Technician Workflows package  
Current milestone: Board and Supplies refinements  
Next roadmap milestone: Guided walkthroughs and defense materials

## Delivery status

The board and role-aware supplies workspace are implemented and locally verified. This is the complete application, including the earlier Fusion foundation, account preferences, customer portal, admin dashboard, and cashier/technician work.

The milestone adds no database migration or third-party dependency. Existing routes, the 24-table edition, and the current staff workflow remain the integration points. The verification below distinguishes browser checks, real PHP controller/model execution with serial SQLite fixtures, and the native MySQL integration gate that could not run in this environment.

## Status board

### Visible controls and scope

The toolbar now exposes search, administrator branch scope, device type, Mine / Needs action / Overdue filters, clear filters, Board / Table / Compact views, ordering, and table/list page size. The result summary distinguishes matching active tickets from the full active queue. Released tickets remain available in the separate Completed drawer regardless of active-ticket filters.

Search matches ticket code, customer, device, stage, technician, and branch code within the server-authorized board. Administrators can select a branch or all branches. Cashiers and technicians remain in their assigned branch; an account without a valid assigned branch cannot fall back to all branches.

View, order, and page-size changes apply to the current page. Account defaults still come from Settings. Mine, Needs action, Overdue, device type, and the board layout choice retain their existing local, staff-account-scoped storage. Search text and stage focus clear when the page reloads.

The board follows the existing theme, accent, typography, and density. It has responsive controls and layouts, touch-sized actions, keyboard stage navigation, accessible drawer/palette controls, and a readable ticket snapshot when JavaScript is unavailable.

### Refresh and monitoring

Automatic refresh runs every 30 seconds while the page is visible. Pause updates stops automatic polling; Refresh now remains available, and completed writes reconcile their current server data. Hidden tabs cancel an in-flight refresh and refresh when visible again, unless paused. Requests are single-flight, time out after 15 seconds, and cannot replace a newer local mutation with an older snapshot.

The existing incremental protocol still groups 20 tickets per block, with a full-response fallback above 2,560 tickets. Changed blocks, reordered blocks, removals, empty queues, and later repopulation are handled. Metadata is authoritative even if all row hashes remain unchanged. Malformed or incomplete responses retain the last valid board and clear the digest cache so the next request asks for a complete snapshot. A failed refresh produces a visible stale-data notice and a retry action.

Fullscreen uses the browser's fullscreen API. The shared navigation is hidden only after fullscreen actually starts. Native fullscreen exit restores the normal shell; a denied request leaves the board usable and displays a clear message.

### Ticket drawers and mutations

Opening another ticket cancels a previous detail request. Closing a drawer prevents a late response from reopening it. Focus returns to the originating control, and periodic refresh restores the focused ticket/stage control where it still exists. The command palette supports arrow keys, Enter, and Escape. Ticket labels, notes, and attribute text are escaped.

Forward board moves submit the stage the user saw as `expected_status`. The controller locks and reloads the ticket before checking role, branch, current stage, and allowed next stages. Repeated clicks are blocked while that ticket has a pending write. Structured operations such as quote approval, receipt completion, courier entry, billing, and release continue through their existing workspaces.

Undo now requires a random token issued by that successful board move. It is scoped to the same session, staff member, role, branch, ticket, and exact prior/resulting stages. A fingerprint includes current ticket/workflow rows and the latest ticket event/audit IDs, so another write within the same second invalidates the undo. It cannot reverse a change originating in a different workspace. A successful undo consumes the token and restores the original repair-start timestamp.

The existing Undo toast is visible for five seconds. Server authority expires after two minutes and retains at most 30 recent tokens. This is a short opportunity to reverse an unchanged board move, not a general history rollback facility.

Status, note, and assignment writes include their audit entries in the transaction. Assignment accepts only an active technician in the same branch. Reassigning to the current technician is a no-op. Optional status/assignment notifications run after commit; failure returns a saved-with-warning response instead of inviting a duplicate write.

## Supplies workspace

### Role-aware presentation

| Role | Available workspace |
|---|---|
| Administrator | Branch/all-branch summary, parts catalog and costs, add/edit part, stock adjustment, request review/order/reception, supplier invoices, print/CSV links, and stock ledger. |
| Technician | Assigned-branch availability and selling prices, missing-part/restock requests, request progress, and cancellation of their own pending requests. |
| Cashier | Read-only assigned-branch price and availability lookup plus request progress. |

The catalog distinguishes **Available**, **On hand**, and **Reserved**. Available is `max(0, on hand − reserved)`. A part with stock entirely reserved is labeled Fully reserved. The Needs replenishment KPI and its filter include active parts at or below their reorder threshold, including zero available units.

Summary totals describe the chosen branch scope; catalog search/category/stock filters do not change those totals. Administrators can still inspect inactive records. Internal cost and supplier fields are removed from the technician/cashier catalog JSON as well as the visible table. Supplier-invoice and ledger actions remain administrator-only.

Each tab has a descriptive empty state. Small screens render records as cards with field labels, and all four tabs fit the tested 320–1,440-pixel range. Without JavaScript, the loaded records, GET filters, status links, and record links remain available; dialog actions are hidden with an explanatory message.

### Catalog and adjustments

The catalog editor shows the exact item and its original branch. Editing does not overwrite stock. Creating a part with an opening quantity records a matching ledger movement and audit in the same transaction. Existing historical opening balances are not retrospectively backfilled.

Stock adjustments use an explicit dialog with on-hand/reserved figures, a non-zero signed integer change, a required reason, and the projected on-hand quantity. Client and server validation reject fractional adjustments and reductions below reserved stock. Supplier deliveries are recorded through Receive stock so their invoice and movement history are retained.

### Requests and receiving

A restock request retains its numeric catalog reference. A new missing-part request starts with an empty reference and a fresh quantity. Request creation checks the active requester, branch, ticket, and linked part. A ticket-linked request may put an In Repair ticket into Waiting for Parts; request, status change, event, and audit commit together. A stale form cannot create an extra request after that status has changed.

Request approval, ordering, and cancellation recheck the current state while locked. Directly marking a request Received is rejected: that state comes from a successful supplier invoice. Technician cancellation also checks that the requester is still assigned to the request's branch.

Receive stock uses all active parts and all Approved/Ordered requests for the receiving branch, independently of page filters. It supports existing stock and new parts in one invoice. Adding and removing rows preserves all nine parallel submitted arrays. Labels remain associated with fields, and totals are calculated in integer cents.

A linked request fixes the referenced part and requires at least its full requested quantity in that line. The same request cannot appear twice in one invoice. Cross-branch or inactive part references, wrong request/SKU combinations, invalid dates, negative costs, and malformed arrays fail validation. A blank selling price retains an existing value; for a new part it uses the existing default of 45% above unit cost. An explicit zero remains zero.

Changing the receiving branch asks before clearing edited lines. Cancelling preserves the previous branch and draft. Confirming clears incompatible lines, rebuilds the branch choices, and retains supplier details. Closing and reopening the ordinary receiving dialog preserves its unsaved invoice draft. Receiving a specific request asks before replacing an existing draft.

The stock-in invoice, line items, stock updates, movements, linked request completion, related customer note, and audit share one transaction. Existing reservations and final-receipt consumption routines are unchanged.

### Submission and receiving boundaries

Invoice and adjustment forms require a session submission token in addition to CSRF. Workspace catalog/request forms also use this token; the existing technician ticket request form remains compatible with its earlier contract. A repeated successful submission from the same form returns without writing stock or creating a request twice. Invalid forms retain an unused token for correction.

Supply tokens retain at most 40 forms for two hours and depend on the application's normal locking PHP session handler. A separate new form is a new operation. Tokens are not durable identifiers across browsers, lost sessions, or a process failure between database commit and session persistence. After an interrupted save at that boundary, inspect the invoice/ledger before recording the same delivery again.

Request completion remains full-quantity-only. Partial deliveries can be recorded without a linked request, but this milestone does not track a request's remaining received quantity or automatically reconcile those partial deliveries. Review such requests manually before later fulfillment to avoid receiving the same units again.

The inherited year/count supplier-invoice numbering remains unchanged. Concurrent independent invoices can collide on the unique number, causing one transaction to roll back; a refreshed retry is required. The new gate includes same-request concurrent receiving, but native concurrency and numbering behavior were not exercised here.

## Verification

The current-run evidence is included at `docs/verification/FUSION_BOARD_SUPPLIES_CHECKS.txt`. Prior verification files describe their earlier packages.

| Check group | Current result | What it establishes |
|---|---|---|
| Project PHP syntax | 110 application/config/test PHP files passed; vendor excluded | Syntax compatibility with PHP 8.2.36 execution through WebAssembly. |
| Changed JavaScript | Both board and supplies scripts passed `node --check` | Syntax only; interactive behavior was checked separately in Chromium. |
| Incremental feed | 29 checks passed | Changed/removed/reordered/empty/scope/metadata/malformed-digest and fallback boundaries. |
| Supply and undo rules | 32 checks passed | Strict inputs, session submission ownership/replay/expiry, and undo authority. |
| Previous milestone regression checks | 57 checks passed | Intake 14, payment rules 16, staff workflow 20, dashboard layout 7. These are targeted local checks, not the full database suite. |
| Board browser | 101 assertions passed (94 core + 7 write/race) | Real PHP view/assets with controlled feed/detail/mutation responses; refresh, focus, drawers, palette, fullscreen, role UI, widths and themes. |
| Supplies browser | 91 assertions passed | Real PHP view/assets; form state, row arrays, totals, request choices, role privacy, scope filters, empty states, mobile widths and themes. |
| Board controller | 44 checks across 67 actual requests passed | Real controller writes/guards, undo/stale state, same-second downstream changes, audit rollback and post-commit notification failure, using serial SQLite fixtures. |
| Supply controller | 35 actual cases passed | Real form handlers, role/branch/CSRF guards, scoped redirects, replay, strict input, atomic failure behavior, and API cost redaction, using serial SQLite fixtures. |
| Inventory model/service | 26 scenarios passed | Real catalog/request/receive/adjust methods, exact totals, stock rules, and injected failure rollbacks, using serial SQLite fixtures. |
| Native MySQL integration | Not run successfully; configured MySQL service unavailable | MySQL SQL dialect, foreign keys, locking/isolation and concurrent receiving still require the disposable integration gate. |

Browser requests used synthetic authorized data and captured write endpoints. They were not a live MySQL end-to-end deployment test. The PHP write fixtures exercised actual production methods, with an SQLite adapter that removes `FOR UPDATE`; these results cannot prove native MySQL concurrency or foreign-key behavior. No real customer notification was sent.

### Repeatable checks

Database-free checks, run from the application root with PHP 8.2+:

```bash
php tests/board_feed.php
php tests/supply_workflow.php
php tests/intake_workflow.php
php tests/payment_workflow.php
php tests/staff_workflow.php
php tests/dashboard_layout.php
```

Use a fully migrated disposable offline MySQL/MariaDB copy for the new inventory gate:

```bash
php tests/inventory_integration.php --offline-copy
```

It requires native PHP with PDO MySQL and `proc_open`, offline demo mode, and permission to create/drop its temporary audit-failure trigger. It creates its own fixtures and removes them in `finally`. It covers two independent receivers competing for the same linked request, in addition to transactional and rollback scenarios. Do not point this fixture-writing gate at an operational database.

The existing database-backed `php tests/run_all.php`, `php tests/workflow_integration.php --offline-copy`, and dashboard integration gate remain available for the earlier workflow/persistence coverage. This session did not certify those native gates.

## Updating an existing installation

1. Back up the current project and database.
2. Use the complete `RepairTrack` application inside this milestone ZIP. Preserve the installation's configuration, database, uploaded files, and runtime storage.
3. Existing Fusion/24-table installations need no additional SQL import or migration for this milestone. Fresh-install/reset instructions are only for a blank demo database.
4. Refresh open staff pages after deploying the code so they use the current board contract and supply submission tokens.
5. Run the native offline checks on a disposable copy and perform a branch-scoped staff smoke test before operational rollout.

## Roadmap handoff

Board and Supplies implementation and local verification are complete. The next milestone is **Guided walkthroughs and defense materials**: role-aware tours, keyboard/reduced-motion replay, a stable demonstration sequence, and defense documentation based on the finished interfaces. Native MySQL validation remains an explicit integration task alongside that next milestone.
