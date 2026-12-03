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
