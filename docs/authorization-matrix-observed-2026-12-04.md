# Authorization matrix and endpoint inventory — observed source review (4 December 2026)

> **Status: policy decision recorded; implementation remains subject to exact-head verification.** On 4 December 2026, the project owner recorded A2 (merged `FRONT_DESK`) and split platform governance (`SUPER_ADMIN`) from assigned-branch operations (`BRANCH_MANAGER`) in [Issue #65 decision comment](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/issues/65#issuecomment-7406997122). Issue #65 is closed as a decision record. This matrix documents the observed implementation; it is not production certification. No live-account migration or deployment is authorized.

## Role/capability matrix as currently declared

The role-only grants below come from `app/authorization/policy.php`. Every branch operation still requires a fresh account and explicit active branch/resource authorization; a capability alone is insufficient.

| Canonical role | Declared capabilities | Scope / important exclusions |
|---|---|---|
| Super Admin | `platform.settings.manage`, `platform.branches.manage`, `platform.branch_managers.manage`, `platform.audit.view`, `platform.reports.view`, `platform.staff.oversee` | Platform governance and aggregate reporting. No wildcard branch-operation grant. |
| Branch Manager | `branch.staff.manage`, `branch.operations.view`, `branch.reports.view`, `branch.audit.view`, `intake.register`, `intake.issue`, `customer.tracking.manage`, `quote.customer_communicate`, `quote.review`, `repair.queue.manage`, `repair.assign`, `repair.qa.review`, `billing.issue`, `finance.exception.request`, `finance.exception.approve`, `inventory.view`, `inventory.manage`, `inventory.exception.approve`, `inventory.transfer.manage`, `delivery.manage`, `delivery.remittance.review`, `locations.manage` | Explicitly assigned active branch(es); not counter payment/pickup or courier COD collection. |
| Front Desk | `branch.operations.view`, `intake.register`, `intake.issue`, `customer.tracking.manage`, `quote.customer_communicate`, `billing.payment.record`, `billing.pickup.complete`, `finance.exception.request`, `delivery.remittance.receive`, `cash.report.view` | Explicitly assigned active branch(es). **This is the recorded A2 operating model.** Legacy Intake Agent and Cashier rows remain compatible aliases; stored identities and audit attribution must not be silently merged. |
| Technician | `branch.operations.view`, `repair.assigned.view`, `repair.diagnose`, `repair.progress.update`, `repair.parts.request`, `repair.parts.install`, `repair.test`, `quote.technical.prepare`, `repair.own_reports.view` | Assigned active branch and assigned device/technician relationship; no cash, branch inventory administration, or QA approval. |
| Courier | `delivery.assigned.view`, `delivery.run.execute`, `delivery.cod.collect`, `device.transfer.receive` | Assigned active delivery run / destination receipt; no general repair-record or counter-cash access. |
| Viewer | `branch.readonly.view` | Read-only, assigned active branch scope. |

Legacy aliases currently normalize as follows: `ADMIN → SUPER_ADMIN`, `MANAGER → BRANCH_MANAGER`, and both `INTAKE_AGENT` and `CASHIER → FRONT_DESK`. Unknown roles fail closed.

## Sensitive endpoint inventory reviewed

| Endpoint / area | Current gate observed | Required resource scope / notes |
|---|---|---|
| `admin/reports.php` | `consoleCanViewReports()` | Branch selection must match `intakeBranches()`; invalid/revoked branch IDs return 403. Super Admin report is aggregate/read-only across active branches. GET only. |
| `admin/audit-history.php` | Platform or branch audit capability | Platform audit is distinct from branch audit; branch history is scoped. |
| `admin/intake_evidence.php` | `intake.issue` | Rechecks ticket's accountable branch against the actor's active assignment before streaming. |
| `admin/stock_evidence.php` | `inventory.view` | Service reauthorizes evidence against both transfer branches; only an assigned Branch Manager can read it. Private storage, verified content, attachment response and no-store headers. |
| `admin/inventory.php`, `admin/stocktaking.php`, `admin/acquisition_costs.php`, `admin/parts_transfers.php` | Inventory/transfer capabilities | Branch parameter is not authority; service layer must validate actor assignment and branch/resource state. |
| `admin/cash.php` | Bill issue vs payment/pickup capability by action | Branch Manager issues final bills; Front Desk records counter payment and completes paid pickup. Service checks repeat authorization and bill state. |
| `admin/cash-exceptions.php` | Finance exception approval | Branch-scoped; maker/checker separation is required. |
| `admin/mail_outbox.php` | Platform audit/governance gate | Platform-wide operational metadata; not a branch staff tool. |
| `admin/staff.php` / staff management | Platform staff oversight or branch staff management | **This implements the recorded split:** Super Admin has platform staff oversight; Branch Manager is constrained to assigned branch scope. Branch Manager scope is constrained to assigned branch. |
| Delivery and transfer actions | Delivery/transfer capabilities | Courier actions are assigned-run/destination scoped; manager dispatch/reassignment and receiving-branch custody checks are separate. |
| Device, quote, intake, customer interaction and parts-request actions | Domain-specific capability plus service checks | Device/ticket accountable branch, technician assignment, quote state and resource ownership are rechecked in service functions. |

### Public entry points and supporting API routes

| Endpoint | Access classification | Required boundary |
|---|---|---|
| `index.php` | Public landing page | Static marketing content; no customer or staff records. |
| `learn.php` | Public customer guide | Public learning content only; no staff-only operational records. |
| `track.php` | Public customer tracking | Short-lived session bound to tracking token and PIN; quote decisions and customer interactions revalidate that session and requested device. |
| `api/get_location.php` | Protected location read | Assigned active delivery scope for staff, or live public tracking session bound to the requested ticket. |
| `api/courier_location.php` | Protected location write | POST only; active courier/manager capability, valid CSRF token, and exact assigned delivery-run/ticket scope. |
| `api/all_courier_locations.php` | Protected map feed | GET only; delivery-manager capability and branch-assignment join limit results to assigned active branches. |
| `api/cache_viewport_tiles.php` | Authenticated operational cache write | POST only; active staff account and valid CSRF token. Fixed OpenStreetMap upstream only; bounded coordinates and zoom levels. |
| `api/tiles.php` | Public map-tile read | Validated tile coordinates only; serves public map imagery, not RepairTrack operational records. |

The root Apache rules deny direct HTTP access to `app/`, `config/`, `database/`, `docs/`, `tests/`, `tools/`, `views/`, `storage/` and repository metadata. CLI-only `tools/*.php` scripts are not application routes and must remain outside the public document root or blocked by web-server rules.

No separate CSV/PDF report-export endpoint was identified in the reviewed PHP route inventory. The protected downloads found in this pass are private intake evidence and private inventory-transfer evidence.

## Existing negative-test evidence

- `tests/payment-browser.mjs`: direct URL authorization checks for seeded roles, anonymous direct requests, cross-branch private GETs, valid-CSRF cross-branch POSTs to inventory handlers, and authenticated API POST rejection when CSRF is absent.
- `tests/stock-evidence.php`: service-level denials for cashier and unrelated branch, with authorized transfer-branch reviewer access.
- `tests/staff-reports.php`: invalid branch selection, assigned-branch filtering and aggregate report scope.
- `tests/payment-pickup.php`: cross-branch financial-exception denial and maker/checker separation.
- `tests/cod-delivery.php`: courier assigned-run, location and remittance boundaries.
- `tests/mvp-single-ticket-journey.php`: synthetic service journey through intake, customer portal, technician, quote, QA, bill, partial/full payment and pickup.

The direct browser suite creates an authenticated Branch Manager on a third, unrelated branch and directly requests private intake evidence, private transfer evidence, branch reports, inventory, stocktaking, acquisition costs and parts transfers. It asserts the assigned source manager can read real intake evidence, while the unrelated actor receives the uniform 404 for private evidence and 403 when selecting a foreign report branch. Operational workspace pages fail closed by falling back to the actor's own assigned branch; the browser test asserts the returned page identifies only that assigned branch. Existing service-level cross-branch tests remain complementary.

The payment browser regression now also reuses the unrelated manager's valid authenticated session and CSRF token to POST a foreign branch ID directly to the inventory, stocktaking, acquisition-cost and parts-transfer handlers. Each handler must reject the branch before dispatching an action to a mutation service. These are HTTP-level negative tests, not merely hidden-navigation assertions. Exact-head CI is required before treating them as passed.

## Session and request invariants

- Session is regenerated at login; strict cookie mode, HttpOnly, SameSite=Lax, idle expiry and CSRF helpers are enabled.
- Each authenticated request reloads the active account and compares role, credential fingerprint and live branch-assignment fingerprint. Deactivation, credential/role changes and branch assignment/default-branch changes invalidate the session.
- Page navigation is not an authorization boundary. Direct routes and service/repository functions must independently enforce capability, branch/resource scope, state/version and CSRF for writes.
- Runtime database grants, production storage permissions, mail/SMS provider configuration and deployed environment controls are not verified by source tests.

## Exact-head verification

The authorization and endpoint regression changes were exercised on the current branch lineage:

- Commit `37d97482e1c8d2daa2d781006d8228ef8cbffbe4`: all three workflow groups passed, including the new cross-branch POST and missing-CSRF API negative tests.
- Commit `04104085caee61c39c8a6bce1066511a54d7cb42`: MVP dashboard and staff-activity isolation passed. The PHP shop workflow's PHP checks and payment browser suite (including the new authorization tests) passed. Its first COD-delivery browser attempt reported a mobile horizontal-overflow assertion in the remittance table on `admin/deliveries.php?run_id=5`; rerun attempt 2 passed all jobs without a source change. Treat the first failure as an unreproduced/flaky layout assertion to monitor, not as a confirmed authorization defect.
- Current source commit `04104085caee61c39c8a6bce1066511a54d7cb42` plus test commit `d94e88307ab32e4dc74aef925284b9fbdc4594c6`: MVP dashboard and staff-activity isolation passed, including the new assertion that customer-originated status events are excluded from the staff activity feed.

All three workflow groups have successful runs on the authorization source changes; the PHP shop workflow passed on rerun attempt 2. Automated regression evidence is not production-host certification.

## Completion gates

1. Resolve issue #65 explicitly before treating the Front Desk and Super Admin staff scopes as approved.
2. Maintain direct HTTP cross-branch negative tests for evidence, reports and operational routes with a third, unrelated branch actor; the current inventory, stocktaking, acquisition-cost and parts-transfer POST cases now run in CI.
3. Complete a source-wide inventory of every PHP route and every legacy role comparison; classify each as capability-gated, intentionally public, CLI-only or obsolete.
4. Run all three CI workflow groups on the exact resulting branch head before claiming #68 complete.
