# GUI Audit Phase 2 — Consolidated Route and Mutation Evidence Matrix

**Branch:** `integrity-review-2026-12-04`  
**Audit date:** 2026-12-05  
**Source baseline:** `6f471dafe79c3269e13e46701e6f30fb9ccecd3a`  
**Purpose:** Consolidate the Phase 1 route inventory, Phase 2 service-boundary review, dynamic negative tests, and real HTTP/browser CSRF evidence. This is an audit artifact; it does not authorize GUI redesign or alter business workflows.

## Evidence interpretation

- **Dynamic service test** means the named test invokes the service/repository boundary against a disposable database and checks rejection or unchanged state.
- **HTTP/browser test** means a real request is sent to the local test server with a real session and the stated CSRF/resource variation.
- **Static contract** means source inventory/drift protection only; it is not represented as runtime authorization proof.
- Tests are not exhaustive for every possible permutation. The evidence below is the verified coverage boundary, not a blanket claim that every handler has an independent test.

## Consolidated route/action matrix

| Route / action family | Handler → service/repository boundary | Mutation authorization / invariant checked | Dynamic and HTTP evidence |
|---|---|---|---|
| Login, logout, activation, password reset | `admin/login.php`, `logout.php`, `activate.php`, `forgot_password.php`, `reset_password.php` → auth/session/password-reset services | CSRF, throttling, one-time token, active account, session lifecycle; logout POST-only | `admin-browser.mjs` invalid login CSRF (403), invalid logout CSRF (403), GET logout (405), reset flow and expiry; `session-cookie-security.php`, `login-throttle-storage.php`, `admin-intake.php`; Required Integrity security job |
| Staff create/update/deactivate/invite | `admin/staff.php` → `app/staff/repository.php` | Active actor, capability, manager branch scope, target record scope, role/assignment constraints, version and transactional audit | `staff-management.php` foreign-branch direct-ID load/update and audit rollback; `staff-browser.mjs` invalid authenticated POST CSRF (403), wrong-role and unauthenticated route requests |
| Branch governance | `admin/branches.php` → `app/staff/branches.php` | Super Admin governance capability, locked record, version hash, active-ticket/staff deactivation guards, audit transaction | `branch-management.php`, `branch-management-browser.mjs`; Required Integrity role/static contracts |
| Storage locations | `admin/locations.php` → `app/staff/locations.php` | Location-management capability, assigned active branch, normalized code, duplicate check, transactional audit | `storage-locations.php`: unassigned branch denied, invalid/duplicate values rejected, injected audit failure rolls back row; `storage-locations-browser.mjs` |
| Staff activity / mark-read | `admin/activity.php` → `app/console/activity.php` | Category capability and user/branch/assignment-scoped source event; read receipt is per actor | `staff-activity.php`: repeated read idempotency, another staff member's unread count unchanged, unassigned technician event creates no receipt, branch-excluded event omitted; Staff activity workflow unread-count job |
| Intake draft create/edit | `admin/intake_create.php` → `app/intake/repository.php`, `drafts.php` | Intake capability, active assigned branch, actor and draft lock, immutable branch, derived version, field validation | `admin-intake.php`: validation, rollback, stale edit; `admin-browser.mjs`: real session draft submission, tamper rejection, replay (409), mobile and no-JS |
| Intake issue and evidence upload | `admin/intake_issue.php`, `admin/intake_evidence.php` → `app/intake/issuance.php`, `evidence.php` | Issue capability, branch/location match, one-time review key, evidence verification, private file path/hash, atomic ticket/device/evidence/audit transaction | `ticket-issuance.php`: injected late failure rollback and evidence validation; `ticket-issuance-browser.mjs`: invalid CSRF upload submission (403), invalid/partial upload cleanup, expired review key (409), anonymous and foreign-branch private evidence denial; `payment-browser.mjs` foreign private intake evidence denial |
| Repair device, assignment, status, QA, handover | `admin/device.php`, `ticket.php` → `app/console/repository.php`, `transfers.php` | Accountable-branch scope, actor/technician assignment, expected version, legal state transition, quote/QA prerequisites, no self-QA, physical custody receipt | `device-handovers.php`, repair QA regression, `payment-browser.mjs` foreign ticket/device and wrong-branch POST cases; relevant browser workflows |
| Quote draft/share/decision | `admin/quote.php` → `app/quotes/repository.php` | Device branch scope, role/action capability, quote revision, repair state, expiry, immutable decision history | `quotes.php`: foreign device lookup denied, invalid role/action, stale revision, expiry, replay and immutable decisions; `quotes-browser.mjs` |
| Parts requests | `admin/part_requests.php` → `app/parts/requests.php` | Device/request branch scope, open repair state, role, request version and transactional audit | `repair-part-requests.php`: foreign-branch device denial, stale/replay denial, audit rollback; `repair-part-requests-browser.mjs` |
| Counter bill, payment, pickup and financial exceptions | `admin/cash.php`, `cash-exceptions.php` → `app/payments/repository.php` | Branch-scoped bill/ticket/quote/device locks, payment idempotency, version/balance, maker-checker separation, independent decision and stale-state closure | `payment-pickup.php`: financial exception foreign branch, role, same-actor and stale decisions, audit rollback and concurrency; `payment-browser.mjs`: authenticated cross-branch POST matrix with valid CSRF, foreign report/filter scope, direct resource denial; PHP shop workflow |
| Delivery runs, assignment, dispatch, attempt, return and cancellation | `admin/deliveries.php` → `app/delivery/repository.php` | Manager/courier branch assignment, courier ownership, ticket/run/bill/device relationship, custody and state transition | `cod-delivery.php`: foreign manager direct-ID run detail/reassignment, foreign courier denial, rollback on audit failure; `cod-delivery-browser.mjs` real manager/courier sessions and ownership; PHP shop workflow |
| Courier GPS and tile-cache writes | `api/courier_location.php`, `api/cache_viewport_tiles.php` | POST-only, active account/capability, CSRF, assigned run/branch, coordinate/zoom bounds, rate and tile limits | `cod-delivery-browser.mjs`: missing CSRF rejected and valid assigned courier write accepted; `public-browser.mjs`: map cache CSRF and coordinate validation; `staff-browser.mjs`: unauthenticated API writes denied |
| Delivery location reads | `api/get_location.php`, `api/all_courier_locations.php` | Private/no-store, tracking token/PIN or assigned manager branch / courier-owned run | `staff-browser.mjs`: unauthenticated API reads denied; `payment-browser.mjs`: branch-scoped map/report assertions; public tracking browser workflow |
| COD remittance receive/review/resolve | Delivery UI actions → `app/delivery/repository.php` | Front Desk receiver, completed run/branch tie, courier cannot self-receive, independent manager reviewer, reason and physical repayment checks | `cod-delivery.php`: foreign cashier receive and foreign manager resolve denied; same-user separation and delivery audit rollback |
| Inventory reserve/install/return/quarantine/release and adjustments | `admin/inventory.php` → `app/inventory/reservations.php`, `stock_ops.php` | Device accountable branch, active assigned actor, stock snapshot, reserved quantity, allowed movement and audit transaction | `stock-pilot.php`, `stock-quarantine.php`, `stock-valuation.php`; `payment-browser.mjs` valid-CSRF cross-branch mutation attempts rejected |
| Stocktake count/submit/approve/cancel | `admin/stocktaking.php` → `app/inventory/stocktaking.php` | Branch scope, opener/counter/reviewer independence, complete SKU set, locked stock snapshot and audit transaction | `stocktaking.php`: foreign-branch direct-ID count/submit/review/cancel, state unchanged, audit-failure rollback; PHP shop workflow |
| Parts transfer dispatch/receive | `admin/parts_transfers.php` → `app/inventory/transfers.php` | Origin/destination assignment, item/manifest lock, dispatcher/receiver separation, expected receipt and loss controls | `parts-transfer.php`: origin/destination/role/stock cases; `payment-pickup.php` transfer workflow; relevant browser workflow |
| Loss and recovery report/decision | Parts transfer route → `app/inventory/losses.php`, `recoveries.php` | Case/item branch, independent reviewer, quantity snapshot, approval/recovery state and immutable movements | `parts-loss.php`, `parts-recovery.php`: unauthorized actor, stale quantity, independent decision, partial/full recovery and ledger reconciliation |
| Private stock evidence upload/list/download | `admin/stock_evidence.php` → `app/inventory/evidence.php` | Branch capability on involved resource, private path, content/MIME/hash validation, file-count cap, audit read | `stock-evidence.php`: foreign branch and wrong role upload/list/read denied; authorized download audited; tamper detection; PDF scanner fail-closed behavior |
| Device custody transfer | `admin/transfers.php` → `app/console/transfers.php` | Origin/destination assignments, physical source custody, independent receipt, full-device-set and repair responsibility conditions | `device-handovers.php`: destination/origin role and custody denials; browser handover workflow |
| Customer portal and staff conversation actions | `track.php`, `admin/customer-interactions.php` → `app/customer/interactions.php` | Tracking token/PIN/session, ticket-device-thread relationship, write throttle, active staff and branch scope | `public-browser.mjs`: invalid CSRF share attempt, token revocation and public access controls; `customer-interactions.php`: foreign device/thread direct-ID mutation denied; MVP dashboard workflow |
| Reports, audit history and downloads | `admin/reports.php`, `audit-history.php` → `app/console/reports.php`, `audit_history.php` | Role/capability, branch/date scope, audit immutability and private record access | `staff-reports.php`, `admin-audit-history.php`, `reports-browser.mjs`, `admin-audit-history-browser.mjs`; `payment-browser.mjs` foreign branch report query and POST checks |

## Real HTTP CSRF evidence

The test suite goes beyond source-presence checks:

- **Public/authentication:** `admin-browser.mjs` posts a forged token to login and logout and expects HTTP 403; logout GET expects 405. `public-browser.mjs` posts invalid CSRF for a customer action and exercises the map-cache token path.
- **Authenticated staff:** `staff-browser.mjs` submits an authenticated staff mutation with a forged token and expects HTTP 403.
- **Upload/intake issuance:** `ticket-issuance-browser.mjs` submits the real issuance endpoint with a forged token and an upload review key and expects HTTP 403; it also tests invalid upload content and expired review state.
- **Authenticated API:** `cod-delivery-browser.mjs` rejects courier GPS POST without CSRF and accepts a valid token only for the assigned courier; `public-browser.mjs` exercises the tile-cache CSRF token and coordinate validation. `staff-browser.mjs` verifies unauthenticated API writes are denied.
- **Cross-branch with valid CSRF:** `payment-browser.mjs` deliberately submits foreign branch IDs using a valid authenticated session token and expects denial/no successful mutation. This demonstrates authorization is independent of CSRF.

The unit-level `session-cookie-security.php` test additionally rejects empty, forged and superseded session tokens. The static `post-form-csrf-contract.mjs` inventories explicit rendered POST forms and verifies token fields or the specifically reviewed quote helper. It is a drift guard, not the sole evidence for CSRF.

## Verified workflow checkpoints

| Workflow | Run | Result | Relevant coverage |
|---|---:|---|---|
| PHP shop / payment-pickup | `47467520213` | **success** | Payment, pickup, stocktake, COD/remittance PHP regression and browser walkthrough |
| MVP dashboard usability | `47467506226` | **success** | Public/tracking/customer interaction, quote/browser, dashboard and accessibility-related suites |
| Staff activity isolation | `47467579324` | **success** | Repair QA, password-reset throttle, staff governance/direct-ID tests and unread-counts |
| Required Integrity CI | `47467984825` | **success — all 5 jobs** | Fresh schema, disposable auth/session/throttle, migrations/recovery, backup/restore and static/security contracts |

These run IDs were queried after completion; every listed job was completed with conclusion `success`. The Required Integrity CI run is for the report/source checkpoint `6f471dafe79c3269e13e46701e6f30fb9ccecd3a`.

## Phase 2 decision and explicit boundaries

**Phase 2 source, route/action mapping, representative real-HTTP CSRF, cross-branch direct-ID regression, mutation rollback, and owning-workflow verification are complete to the evidence boundary above.** No confirmed cross-branch authorization bypass was found in the inspected implementation or exercised negative cases.

The following are deliberately not claimed and remain separate operational or Phase 3 work:

1. Browser network-failure coverage for every JavaScript fetch (offline, timeout, malformed JSON, 401/403/404/429/500) is not exhaustive. Phase 3 must assess each screen's loading/error/empty states and no-JavaScript fallback.
2. Human screen-reader testing and a formal WCAG 2.2 AA conformance claim have not been performed.
3. Production HTTPS/reverse-proxy behavior, database grants, private-storage ACLs, malware scanning deployment, backup scheduling/retention and restore operations are not proven by disposable CI.
4. The static POST-form contract is a drift detector; runtime HTTP checks cover representative public, staff, upload, and API mutation boundaries, not every individual form permutation.
5. No GUI redesign, dependency/framework migration, new business feature, merge, or deployment is authorized by this phase.

**Handoff:** Phase 3 may begin with browser walkthroughs and responsive/accessibility assessment only. GUI implementation remains prohibited until the Phase 7 approval gate.
