# RepairTrack Fusion — Source audit and architecture

## Baseline

Audited the packaged 24-table RepairTrack Local release. The application uses PHP templates, PDO and MariaDB, Bootstrap, standalone JavaScript, and offline browser assets. The PHP front controller registers 40 GET routes and 51 POST routes. A clean installation and a migrated installation each reported 24 base tables and six views. The packaged baseline passed 36 core checks, seven event-storage checks on each installation, 11 optimization checks and seven board-feed checks. A seeded HTTP workflow exercised customer quote approval and technician repair start and completion.

## Findings

| Priority | Evidence in the baseline | Architecture decision |
|---|---|---|
| High | The main layout reads a browser-wide appearance key. Board filters use a role-based key. TopBar loads staff preferences independently. | Use one staff-account preference snapshot for the shell and board. Keep transient filters local to the account and device. |
| High | The quick settings modal updates local state and reports success before the save request completes. The preference controller reads and rewrites the JSON document and assigns the unchecked flag even when the field is omitted. | Keep the existing endpoint and JSON column. Apply validated partial updates atomically, preserve omitted and unknown keys, and confirm success after the server acknowledges the save. |
| High | Intake, quote approval, payment, release, board transitions and inventory each depend on existing handlers and submitted fields. | Keep controller and model contracts as the source of truth. Test real form submissions, conditional fields, status changes and receipt totals before replacing operational screens. |
| Medium | Themes, application styles and the board use separate CSS variables. Customer landing and staff login have independent layouts. | Share branding and typography tokens. Migrate selectors incrementally so print, compact density, and existing themes still work. |
| Medium | The existing search shortcut points to the board. An arbitrary record index would introduce a new data path. | Add a palette using permitted role actions and existing search routes. Keep ticket and inventory results within their current server-side filters. |

## Foundation implemented

The shared PHP layout now renders a desktop sidebar and mobile quick links using the current role-filtered, user-ordered menu. A mobile More control opens the existing drawer. Tablet layouts retain top navigation. The customer ticket page has mobile shortcuts for its summary, timeline and messages. The logo family includes SVG and PNG marks, a wordmark, a favicon and monochrome variants. Existing project typography and color tokens feed the workspace stylesheet.

## Staff workspace preferences

The shell and board use the same staff-account preferences. The account stores the theme, accent, typography, density, sidebar state, and default board view, sort, page size, and Mine filter. Open **Quick Theme & Display** from the staff menu or **Account & Tab Settings** to edit the defaults. The desktop sidebar control saves its state immediately. Board filters such as Needs action and Overdue stay on the current device under the staff account.

The existing `POST /settings/preferences` handler locks the user row while it applies submitted fields and records the audit entry. Omitted fields and unknown JSON properties survive updates. Navigation and workspace defaults have separate forms on the settings page. The quick settings dialog sends changed fields and confirms the save after receiving the server response. Existing stored staff preferences carry forward. Browser-wide settings and previous device-only sidebar settings are not imported. Installations using the Foundation database need no new migration for this milestone.

## Customer ticket portal

The ticket page shows the current repair status, a newest-first timeline of status changes and customer-visible notes, and direct links to quotes and messages. Internal status remarks, unpublished quotes, and administrative quote notes stay in the staff workspace. The existing customer ticket session scopes the page and chat.

Customers choose optional quote items, then review the total or diagnostic fee before confirming. Review and confirmation use the existing quotation endpoint and work without JavaScript. Confirmation uses the reviewed server-side selection and checks the latest version, status, deadline, and reviewed amounts before recording the decision. The existing approval, inventory reservation, decline, billing, and release handlers continue to apply. This milestone requires no database migration.

## Admin dashboard widgets

Administrators can show or hide the eight existing dashboard widgets, change their permitted widths, and reorder them with drag handles, keyboard shortcuts, or move buttons. Changes preview locally until **Save layout** succeeds. Cancel restores the last confirmed layout; resetting defaults also requires a save. At least one widget must remain visible. The editor, widgets, and charts follow the account's theme, accent, typography, and density, with stacked mobile layouts and printable chart data tables.

The existing `POST /settings/preferences` endpoint stores the ordered `dashboard_layout` list in `users.preferences_json`. A shared widget catalog defines permitted IDs and sizes. The handler rejects non-admin submissions and malformed layouts before beginning the existing row-locking transaction. Other workspace settings, navigation preferences, and unknown JSON properties survive a dashboard save. Each dashboard request reads the current account layout independently of the statistics cache, so another browser receives it on reload. Open dashboards do not live-sync with one another.

The existing statistics remain branch-filtered. The technician chart now scopes joined tickets to their branch and retains historical assignments after a technician moves, while showing current branch technicians with no tickets. Chart details expose exact values without JavaScript, and pipeline stages are no longer limited to the first twelve. The quote-expiry action remains independent of widget visibility and identifies its existing all-branch scope. This milestone requires no database migration. See [dashboard handoff and verification](FUSION_DASHBOARD.md).

## Cashier and technician workflows

Guided intake uses four progressively enhanced sections and one final POST to the existing intake route. The server validates required identity, device, serial/IMEI, issue, acknowledgment, branch technician, and Mail-in courier/tracking fields. Rejected submissions restore bounded drafts and field errors in the session. Returning-customer identity is rechecked while locked and reused without overwriting earlier records. A completed form token opens its original slip before optional notification or catalog work can repeat.

The cash desk and bench retain existing server pagination and role/branch scope while adding current-stage guidance and consistent ticket sections. Quotes keep aligned optional-item indexes. A final receipt retains the numeric reference and agreed price of a fully reserved part even when it no longer appears in available stock. Billing shows server-derived receipt/diagnostic charges, existing balances, and stage-gated validation, payment, dispatch, and release actions. History, customer messages, progress notes, and print routes remain available.

First invoices derive charges from a validated repair receipt or the diagnostic fee already on a return ticket; submitted display totals do not set the bill. Integer-cent checks keep a one-cent balance due. Ticket locks serialize quote creation and invoice initialization; the payment transaction includes the resulting Ready for Pickup transition and audit. Same-form payment replay is recognized in the current session. This adds no tables, migrations, or third-party dependencies. See [staff workflow handoff and verification](FUSION_STAFF_WORKFLOWS.md) for test evidence and session limits.

## Board and supplies

The board exposes search, branch/device/filter controls, current-page view/sort/page size, refresh, pause and browser fullscreen. Incremental feeds validate complete block snapshots, always apply metadata, retain the last valid view on error, and reject stale responses after local writes. Hidden tabs stop polling; drawer and palette interactions preserve keyboard focus. Board status changes lock the ticket and require the expected stage. Undo requires a short-lived session token bound to the exact board move and unchanged ticket/workflow/event state.

The supplies workspace separates role-specific pricing, Available/On hand/Reserved stock, scoped summary totals, catalog filters, requests, invoices and movement history. Receiving choices are independent of page filters. Catalog/request/receiving inputs are validated strictly; branch/part/request relationships are checked under locks; related stock, request, note and audit writes share their transaction. Same-form invoice/adjustment replay is recognized within the current session. Reservation and final-receipt consumption routines are unchanged.

This milestone adds no tables or dependencies. Local browser and PHP checks are complete, including actual controller/model execution through serial SQLite fixtures. Native MySQL SQL, foreign keys, isolation and concurrency remain unverified in this environment. See [Board and Supplies handoff](FUSION_BOARD_SUPPLIES.md) and its current-run verification record.

## Guided walkthroughs and defense materials

The guide at `/guide` now uses the shared workspace shell and ordinary GET links for the four educational role guides. Executable tour links follow the actual staff or customer session. A server catalog binds each of 11 tours, with 62 configured steps, to the actual PHP template; changing the guide role never grants a workspace permission. Contextual ticket tours use controller-authorized pages and do not invent ticket IDs. The shared layout and standalone customer tracker render the same launcher component.

The browser explains visible controls without performing business actions. It traps and restores keyboard focus, blocks background actions, explains unavailable required sections, preserves the intake step, restores temporary details disclosures, tracks replaced targets, and yields to application dialogs. Explicit completion enables replay; Skip, Close and Escape preserve incomplete progress. Staff progress uses browser-local keys containing version/account/role/tour; customer progress uses session storage. Stored values contain only version, tour ID, step index and completion. The written guide remains available without JavaScript.

The defense guide, timed demonstration runbook and separate editable slides cite the actual source and seed records. The primary demonstration follows C4D8A through validation, an ₱8,300 customer-approved quote without its optional line, repair, payment and verified release. Its expected outcomes remain separate from a native rehearsal, which has not run in this environment. No schema, dependency, business handler or route registration changes are required. See [walkthrough and defense handoff](FUSION_WALKTHROUGHS_DEFENSE.md) and the [current checks](verification/FUSION_WALKTHROUGHS_DEFENSE_CHECKS.txt).

## Roadmap status

| Feature milestone | Implementation status |
|---|---|
| Shared workspace foundation and branding | Implemented |
| Staff workspace preferences | Implemented |
| Customer ticket portal | Implemented |
| Customizable administrator dashboard | Implemented |
| Cashier and technician workflows | Implemented |
| Board and Supplies | Implemented |
| Guided walkthroughs and defense materials | Implemented; current local checks documented in the handoff |

The documented Fusion feature roadmap is implemented. Native MySQL acceptance, a seeded live demonstration rehearsal, and deployment preparation remain explicit follow-up work. Local SQLite/browser checks do not establish native SQL, foreign keys, isolation, concurrency, real provider delivery or production readiness. The existing dashboard, staff and inventory disposable-database gates remain available for that acceptance work.
