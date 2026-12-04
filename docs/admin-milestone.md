# Administrator intake milestone

This document records the original draft-intake milestone; its old Admin-only wording is superseded by the canonical role policy. Intake registration is a FRONT_DESK capability (including legacy Intake Agent/Cashier aliases). SUPER_ADMIN is platform governance, not ordinary branch intake; BRANCH_MANAGER remains scoped to assigned branches. This milestone does not complete the whole repair-management system.

## Workflow

1. An active FRONT_DESK user signs in. The server checks the password immediately. The browser only displays “Signing in…” during the request.
2. Open the Front Desk workspace and use its intake/saved-draft workflow. Customer lists display totals and use 10-row pagination. Repair, cash and report access follows the user's capabilities and assigned-branch scope.
3. Start intake. Search for an existing customer first, or enter a name and one phone/email contact. Search displays up to 10 matches. Searching again preserves the current selection and device entries. Only the reviewed save action writes the draft.
4. Enter device type, brand/model, reported problem and visible condition. Serial number is optional. Only active branches assigned to the signed-in Front Desk user can accept a draft.
5. Select Review details. PHP validates the fields and renders the review. Confirm the review, then save. Enter on the first JavaScript step advances to device details; it cannot save. Without JavaScript, both entry sections are visible and the same server review is required.
6. Open the draft link from the workbench to edit it. Existing customer contact details are not overwritten. Saved drafts stay at their original branch. Drafts can contain up to five devices. You can remove a device added on the current form before saving. Previously saved devices can be edited in place. Issued records are closed to draft edits.

Customer creation, contact creation, ticket/device changes and the audit entry share a transaction. A failed write rolls everything back. Each form has a session-bound, one-use key that expires after 30 minutes; up to 20 open forms are retained. Repeated submission is rejected. Editing locks the draft and compares its saved version with the database so an older form cannot overwrite a newer change. This protects repeated submissions of a form, not two independently created new-intake forms.

## File responsibilities

| Area | Files |
| --- | --- |
| Session, admin access and CSRF | `app/auth.php` |
| Local login attempt limits | `app/login_throttle.php` |
| Escaping, safe request text, search patterns, password rule | `app/web.php` |
| Login/recovery/logout HTTP handling | `admin/login.php`, `admin/forgot_password.php`, `admin/reset_password.php`, `admin/logout.php` |
| Intake field validation | `app/intake/rules.php` |
| Customer lookup and draft creation | `app/intake/repository.php` |
| Draft loading and transactional edits | `app/intake/drafts.php` |
| Review and save coordination | `admin/intake_create.php` |
| Intake HTML and optional step navigation | `views/intake/create.php`, `js/intake-wizard.js` |
| Dashboard queries, totals and pagination | `app/dashboard_data.php` |
| Dashboard links and rendering | `admin/dashboard.php` |

The HTML works without JavaScript. CSS `[hidden]` applies to every component, and page content is visible by default. The video is decorative, hidden for reduced motion, and paused when JavaScript is available. The obsolete notification event bus, fake login transitions and JavaScript dashboard router were removed.

## Account behavior

Logout is a CSRF-protected POST. GET logout links no longer end sessions. Login limits are five attempts per normalized email and 20 per client IP in 15 minutes, including successful attempts. Files are locked and stored in the PHP temporary directory outside the public site, with hashed identities. Storage failures reject login rather than bypass the limiter. This is a single-server limiter; a distributed deployment needs shared storage and a trusted proxy/IP policy. Expired counters reset on their next use; administrators can prune old files during maintenance.

Unknown accounts still perform a password-hash check to reduce timing differences. This is not a claim of perfectly equal response times. PHP counts password length in Unicode code points: at least 12 characters, no null bytes, and at most 72 UTF-8 bytes for bcrypt. Browser `minlength` was removed to avoid a different counting rule. The same PHP rule applies to reset and administrator creation.

Recovery requires `app_url`, `mail_from`, and a working PHP mail relay in the ignored `config/config.php`. Missing configuration displays an error. The generic public response says an email was requested and does not promise delivery or disclose account existence. A successful `mail()` call only confirms local handoff, not inbox delivery. No real credentials are added to the repository.

## Validation

Executed on an isolated PHP 8.3.6 / MariaDB 10.11.14 runtime with a disposable database and Chromium:

- PHP syntax checks for every PHP source and test.
- Active-admin authentication; wrong password, unknown, disabled and non-admin account rejection.
- Customer paging and literal `%`/`_` searches; formatted phone matching and phone validation.
- New draft, existing-customer reuse, draft edits, stale-version rejection, issued/unassigned draft rejection.
- Injected device-write failure rolls back the customer and ticket transaction.
- Unicode password limits, password reset and token reuse rejection.
- Account attempt limit and administrator creation CLI.
- Public password-reset throttling by client IP and normalized email; the sixth same-address request and twenty-first same-IP request are rejected with HTTP 429 and a 15-minute Retry-After.
- Concurrent reset issuance is serialized on the staff user row so simultaneous requests cannot invalidate the link just sent by another request.
- Real browser login without an artificial delay; tab links and reload state; pagination.
- Enter navigation, server review, tampered review rejection, duplicate submission rejection, editing and mobile width.
- POST logout, CSRF failures, idle-session expiry, JavaScript-disabled login/intake/navigation.
- Injected dashboard query failure, missing recovery configuration, recovery email captured by a local sink, and reset through the browser.

Mail tests use a local sink and never contact an external provider. A focused password-reset throttle browser regression is integrated into `.github/workflows/staff-activity.yml` under `admin-password-reset-throttle`; it verifies the per-address and per-IP 429 limits against a disposable database. The older `tests/admin-browser.mjs` is a legacy UI script and is not part of the current CI contract; its Admin-only intake assumptions were superseded by the canonical role model. Current intake and cross-role browser checks run in their dedicated suites. CI verifies the code on its Linux PHP/MariaDB runner. MySQL 8 is not separately certified by this milestone. A Windows/XAMPP-specific rehearsal is not a project requirement.

### Repeating tests

Use a disposable copy of the site and a fresh database named `repairtrack_test_admin`. In copies of `tests/fixtures/demo/create_demo_database.sql` and `tests/fixtures/demo/seed_demo.sql`, replace every `repairtrack_demo` with `repairtrack_test_admin`, then import them in that order. Point only the disposable site's ignored `config/config.php` at that database. Do not use live data.

Run `php tests/admin-intake.php` once against the fresh fixture. It deliberately inserts and edits records. Run `node tests/login-regression.cjs` from the site root for the small JavaScript regression check.

For a focused password-reset browser repeat, run `node tests/password-reset-throttle-browser.mjs` against a disposable local PHP/MySQL installation after preparing `config/config.php`, a disposable schema and a local URL. The CI workflow prepares this fixture automatically. Do not point it at live data.

## Remaining work

The follow-up [ticket issuance milestone](ticket-issuance.md) adds consent/signature uploads, accessory and evidence checks, and linked ticket receipts. Issued records and customer summaries remain read-only. Multi-device draft editing, branch transfers, technician/cashier access, assignments, repair-status changes, quotes, payments, inventory operations, notifications/history UI, and richer analytics remain outside this milestone. The prototype's screens do not imply that these PHP workflows are implemented.

The Access-Accounts, Intake-Tracking and Dashboards-Reports changes are grouped into separate commits, then synchronized to the tested integrated result on Simplified-System. Main is not changed. Other category branches retain their existing heads until their work needs the shared updates.

