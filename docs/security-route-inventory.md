# Security route inventory and authorization review

Branch checkpoint: `integrity-review-2026-12-04`
Inventory source: recursive Git tree and PHP entry-point review, 4 December 2026.

This is a source-derived inventory, not a claim that every request/role combination has already been dynamically exercised. The companion `tests/route-security-inventory.mjs` makes route additions and selected guardrail regressions visible to CI.

## Entry-point inventory

| Surface | Count | Exposure / purpose |
|---|---:|---|
| `admin/*.php` | 32 | Staff and administration pages, account lifecycle, operations, private evidence |
| `api/*.php` | 5 | Courier location APIs, viewport tile cache, public map tile delivery |
| Root PHP pages | 3 | Public landing, learning, customer tracking |
| `tools/*.php` | 10 | CLI setup, migration, maintenance and simulation; not intended as web endpoints |
| `app/**/*.php` | 41 | Libraries/services; not direct HTTP entry points |
| `views/**/*.php` | 20 | Included presentation templates; not direct HTTP entry points |
| `tests/**/*.php` | 37 | CLI/browser test fixtures; not application routes |

### Admin entry points

| Route | Request / effect | Server-side access boundary observed |
|---|---|---|
| `admin/acquisition_costs.php` | GET + POST; acquisition cost records/reviews | Fresh account; domain service role and branch scope |
| `admin/activate.php` | Public token GET; POST activates account | Single-use/expiring activation token, password validation, CSRF |
| `admin/activity.php` | GET + POST mark-read | Fresh account; allowed activity groups; CSRF |
| `admin/audit-history.php` | GET | Fresh account; audit service applies role/branch scope |
| `admin/branches.php` | GET + POST | Admin account; branch governance service |
| `admin/cash-exceptions.php` | GET + POST | Branch Manager role; exception service checks branch and maker/checker |
| `admin/cash.php` | GET + POST | Fresh account; cash capability and bill/branch service checks |
| `admin/customer-interactions.php` | GET + POST | Fresh account; customer-interaction role/resource checks |
| `admin/dashboard.php` | GET only | Super Admin via `requireAdmin()` |
| `admin/deliveries.php` | GET + POST | Fresh account; delivery capability and run/branch service checks |
| `admin/device.php` | GET + POST | Fresh account; repair capability and scoped `consoleDevice()` |
| `admin/forgot_password.php` | Public GET + POST | CSRF, generic response and throttled reset request |
| `admin/intake_create.php` | GET + POST | Fresh account; intake capability and branch-scoped draft service |
| `admin/intake_evidence.php` | GET private file | Fresh account, intake capability, issued ticket branch assignment, active branch, private storage path |
| `admin/intake_issue.php` | GET + POST | Fresh account; intake capability, CSRF and issuance service |
| `admin/inventory.php` | GET + POST | Fresh account; inventory role/branch services |
| `admin/learning.php` | GET | Fresh account |
| `admin/locations.php` | GET + POST | Fresh account; location management service and branch scope |
| `admin/login.php` | Public GET + POST | CSRF, active-account lookup, password verification and throttling |
| `admin/logout.php` | POST only | Session-bound CSRF; destroys the current session |
| `admin/mail_outbox.php` | GET private operational data | Fresh account; role restriction requires explicit deeper verification |
| `admin/part_requests.php` | GET + POST | Fresh account; request/review capability and device/branch scope |
| `admin/parts_transfers.php` | GET + POST | Fresh account; inventory transfer service and branch scope |
| `admin/quote.php` | GET + POST | Fresh account; quote capabilities and scoped device/stock services |
| `admin/reports.php` | GET only | Fresh account; report capability and assigned-branch filter |
| `admin/reset_password.php` | Public token GET + POST | CSRF, token format/expiry and password policy |
| `admin/staff.php` | GET + POST | Fresh account; platform oversight or branch staff capability; repository scopes manager to permitted staff/branches |
| `admin/staff_home.php` | GET | Fresh account; canonical role-specific workspace |
| `admin/stock_evidence.php` | GET private file | Fresh account, inventory capability and scoped evidence service; attachment-only response |
| `admin/stocktaking.php` | GET + POST | Fresh account; stocktake service checks branch, role and approval separation |
| `admin/ticket.php` | GET + POST | Fresh account, tracking-management capability, assigned active branch and issued ticket |
| `admin/transfers.php` | GET + POST | Fresh account; transfer capability and source/destination resource checks |

### API entry points

| Route | Method | Server-side boundary observed |
|---|---|---|
| `api/all_courier_locations.php` | GET | Fresh account, delivery-management capability, active branches and explicit branch assignment in query |
| `api/cache_viewport_tiles.php` | POST | Fresh account, delivery-management capability, CSRF, global quota |
| `api/courier_location.php` | POST | Fresh account, courier capability pair, CSRF and assigned active run/resource check |
| `api/get_location.php` | GET | Staff path reloads active account and checks delivery role/resource; public path requires live public tracking session |
| `api/tiles.php` | GET | Intentionally public, read-only map tile content; validates tile coordinates and only serves PNG data |

### Public root pages

- `index.php` — public landing page.
- `learn.php` — public learning entry point.
- `track.php` — public customer tracking entry point; GET displays the access form and POST creates/closes tracking sessions or records customer decisions/interactions. CSRF, private tracking token/PIN session and write throttling protect state changes.

### CLI-only scripts

- `tools/cache_offline_tiles.php`
- `tools/cleanup_intake_uploads.php`
- `tools/cleanup_stock_evidence.php`
- `tools/create_admin.php`
- `tools/migrate.php`
- `tools/reset_sim_password.php`
- `tools/seed.php`
- `tools/setup_db.php`
- `tools/simulation_data.php`
- `tools/setup-db.sh` (shell entry point)

These scripts must remain outside the public document root or be blocked by deployment routing. Source inventory alone cannot verify the live server document root or deny rules.

## State-changing HTTP routes

The following 24 admin handlers accept state-changing POST operations and are required by the companion static guardrail test to include CSRF validation:

- Account lifecycle: `activate.php`, `forgot_password.php`, `login.php`, `logout.php`, `reset_password.php`
- Staff and branch governance: `branches.php`, `staff.php`
- Repair intake and tracking: `intake_create.php`, `intake_issue.php`, `ticket.php`
- Repair operations and customer communication: `activity.php`, `customer-interactions.php`, `device.php`, `quote.php`
- Finance and delivery: `cash.php`, `cash-exceptions.php`, `deliveries.php`
- Inventory and logistics: `acquisition_costs.php`, `inventory.php`, `locations.php`, `part_requests.php`, `parts_transfers.php`, `stocktaking.php`, `transfers.php`

The two mutating API routes are `api/cache_viewport_tiles.php` and `api/courier_location.php`; both validate a fresh account and CSRF token. The public `track.php` route also accepts POST for the customer tracking session and customer decisions/interactions; it validates CSRF and requires a live token/PIN-backed tracking session for private writes.

## Security review findings and remaining verification

### Confirmed source-level controls

1. `currentAccount()` reloads the user with `is_active = 1`; changed role, credentials or branch assignment invalidates the session.
2. Role/capability checks are explicit and fail closed for unknown roles/capabilities.
3. Branch access is not implied by a global role. Relevant services and evidence handlers must check assigned branch/resource scope.
4. The inspected state-changing page handlers validate CSRF before processing POST actions.
5. Private intake and stock evidence are delivered by dedicated handlers, not public upload URLs. Intake evidence checks active branch assignment; stock evidence uses its scoped read service and attachment-only disposition.
6. Courier location writes validate the current account, capabilities, CSRF and assigned active delivery run.

### Automated coverage added at this checkpoint

1. `tests/staff-browser.mjs` exercises unauthenticated direct GET requests against all 27 protected admin routes, unauthenticated POST requests against all 19 protected mutation routes, logout method/CSRF behavior, and unauthenticated access to the two private courier-location APIs plus both mutating APIs. This is the unauthenticated baseline; it is not a complete role-by-route/action matrix.
2. The same browser regression tests a Technician's direct GET access against 18 restricted admin routes; denial is asserted even when navigation links are not used.
3. Existing automated fixtures cover cross-branch resource denial in repair, inventory, evidence and delivery services; staff deactivation and reassignment invalidate existing sessions.
4. `accountScopeFingerprint()` now includes the live active status of each assigned branch. The staff-management regression simulates deactivation while a session exists and verifies that the session is invalidated; a fresh login after reactivation succeeds.
5. `tests/route-security-inventory.mjs` enforces the 32/5/3 entry-point inventory and selected account/CSRF guardrails.

### Contextual output-sink review

The current source review covered all 32 admin entry points and 20 included PHP templates in `views/`. The automated output-sink scanner additionally checks 14 first-party production JavaScript files and inline script blocks in all 52 `admin/` + `views/` PHP files and the 3 public root pages (`index.php`, `learn.php`, `track.php`). On code commit `da8ae778562bbf75999dbffe57d585dfadb04323`, CI scanned 55 PHP templates/public entry points and 60 inline script blocks with no configured HTML-parsing or dynamic-code sinks. This is a targeted static guard, not a general PHP taint analysis or proof every output context is safe.

- HTML text and attribute output from database/user-controlled values is escaped with `h()` in the reviewed templates. Raw output expressions were checked for constrained numeric values, fixed enumerations, boolean attributes or static lookup values.
- Dynamic redirect targets are internal route names with numeric identifiers or allowlisted query construction. No user-controlled external redirect was identified in the reviewed entry points.
- External map-direction URLs use URL-encoded coordinates and `noopener noreferrer`.
- Private inventory evidence filenames are reduced to a basename, length/control-character checked, extension-checked against detected MIME, stored under a random opaque name, and HTML-escaped when displayed. Intake evidence uses generated opaque names.
- Private evidence download responses use generated filenames and restrictive headers. PDF evidence is attachment-only; the application does not expose a PDF inline preview or a server-side PDF rendering pipeline in the reviewed PHP entry points.
- Context-specific regression assertions were added for map URLs, tracking URLs, email outbox text, uploaded original filenames, evidence disposition and selected dynamic HTML output.

### Not yet proven complete

1. The direct-request browser matrix is broad but does not yet exercise every mutation action against every role, branch and resource combination. A route-level denial is not proof that all actions within that route are protected.
2. Domain services must continue to recheck active branch/resource scope for every read and mutation. Session invalidation is an additional control, not a substitute.
3. The role matrix for every sensitive read and write still needs route/action-specific reconciliation, including all Branch Manager, Front Desk, Technician, Courier, Viewer and Super Admin combinations.
4. Upload metadata and HTML output were source-reviewed, but there is no general-purpose PHP taint-analysis engine. Keep the targeted regression assertions and review new sinks whenever templates or output paths change.
5. PDF malware scanning is implemented at the upload boundary, but actual scanner installation/current signatures are not source-verifiable here. PDF sanitization/CDR remains absent.
6. Live proxy, HTTPS, filesystem ACL, mail delivery and production database grants remain outside repository-only verification.

## Required automated regression matrix

For every protected route, add or reuse synthetic-fixture tests for:

- No session: direct GET and direct mutation POST must be denied (or redirected to login for HTML pages).
- Wrong role: direct URL and direct POST must be denied even when the navigation link is hidden.
- Same role, wrong branch: foreign branch/resource identifiers must not expose or mutate data.
- Inactive account: existing session must no longer authorize the route.
- Deactivated branch: existing session and previously issued form tokens must not authorize new branch operations or expose private evidence.
- CSRF: missing, malformed and cross-session tokens must fail before mutation.
- Replay/stale forms: consumed form keys, stale versions and duplicate requests must not create duplicate state changes.

A route can be marked complete only when its direct-request regression is linked to the exact route/action and demonstrates both denial and unchanged database state.

## CI guardrail

Run `node tests/route-security-inventory.mjs` in the security/stabilization workflow. It verifies the checked-in route inventory, flags newly added PHP entry points, and checks selected server-side account/CSRF guardrails. Runtime matrix coverage remains a separate acceptance requirement.
