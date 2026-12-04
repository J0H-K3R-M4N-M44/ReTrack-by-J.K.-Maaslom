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
- `track.php` — public customer tracking entry point; private repair data is gated by the tracking token/PIN flow and session.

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

The two mutating API routes are `api/cache_viewport_tiles.php` and `api/courier_location.php`; both validate a fresh account and CSRF token. All other listed application routes are intended to be read-only or token/session-gated.

## Security review findings and remaining verification

### Confirmed source-level controls

1. `currentAccount()` reloads the user with `is_active = 1`; changed role, credentials or branch assignment invalidates the session.
2. Role/capability checks are explicit and fail closed for unknown roles/capabilities.
3. Branch access is not implied by a global role. Relevant services and evidence handlers must check assigned branch/resource scope.
4. The inspected state-changing page handlers validate CSRF before processing POST actions.
5. Private intake and stock evidence are delivered by dedicated handlers, not public upload URLs. Intake evidence checks active branch assignment; stock evidence uses its scoped read service and attachment-only disposition.
6. Courier location writes validate the current account, capabilities, CSRF and assigned active delivery run.

### Not yet proven complete

1. Every individual mutation action and every role/resource combination has not yet been exercised through direct HTTP requests. Static presence of a guard is not proof of correct enforcement.
2. Branch deactivation is not part of the session scope fingerprint. This is acceptable only if every branch-scoped read and mutation rechecks current branch activity at the service/query boundary. That must be tested route-by-route, including existing sessions.
3. Inactive-account invalidation is implemented in `currentAccount()`, but direct request tests must cover every protected route and both page and API paths.
4. `admin/mail_outbox.php`, audit history, staff management and other sensitive read-only endpoints need explicit role/resource matrix confirmation, not just `requireAccount()`.
5. Redirect destinations, all dynamic HTML attributes/text, generated document output and upload metadata have not yet received a complete contextual review.
6. PDF malware scanning is implemented at the upload boundary, but actual scanner installation/current signatures and PDF content disarm/reconstruction are not source-verifiable here. PDF sanitization/CDR remains absent.
7. The static test is a guardrail for inventory drift and common missing checks. It is not a substitute for runtime direct-request regression tests.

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
