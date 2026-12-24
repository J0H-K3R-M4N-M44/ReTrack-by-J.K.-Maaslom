# Security, Authorization & Audit Integrity

> Consolidated documentation for **Security, Authorization & Audit Integrity**. Individual legacy/phase-out files were merged here to eliminate clutter.

---

## Section: authorization-capability-matrix-2026-12-04.md

# Authorization capability matrix and endpoint inventory — 4 December 2026

**Review branch:** `integrity-review-2026-12-04`  
**Reviewed code baseline:** `04104085caee61c39c8a6bce1066511a54d7cb42` (includes authorization negative tests, API CSRF enforcement, public/API route inventory and removal of a stale legacy Admin activity-feed exception; the current branch additionally adds its activity regression assertion)  
**Status:** working authorization inventory; not a production security certification.

## Authorization rules

1. Authentication and active-account validation are required before protected workspace access.
2. A role capability is necessary but not sufficient for branch-owned data. Services must re-read current branch assignments and authorize the exact ticket, device, report, evidence case, transfer side, or operational record.
3. Super Admin is platform governance, not an implicit all-branches Branch Manager. Platform capabilities do not grant branch operational capabilities.
4. Legacy role aliases are normalized for compatibility; stored rows are not silently rewritten by the policy helper.
5. UI navigation and hidden buttons are usability only. Direct GET and POST handlers must enforce the same server-side authorization.
6. Private evidence responses use no-store headers and conceal missing/unauthorized resource records where appropriate.
7. Issue #65 decision comment 7406997122 records A2 Front Desk consolidation and the split between platform-wide Super Admin governance and assigned-branch Branch Manager operations. This matrix records the implementation contract and does not certify production deployment.

## Canonical role / capability matrix

| Role (legacy aliases) | Explicit role capabilities | Required scope / limits |
| --- | --- | --- |
| **Super Admin** (`ADMIN`) | Platform settings, branch administration, branch-manager governance, platform audit, platform reports, staff oversight | Platform-wide governance only. No implicit cash desk, intake, repair queue, inventory, transfer, or branch-manager operations. |
| **Branch Manager** (`MANAGER`) | Branch staff, operations/reports/audit, intake registration/issuance, customer tracking, quote communication/review, repair queue/assignment/QA, bill issuance, financial-exception request/approval, inventory/stocktaking/costs, inventory exception approval, parts transfers, delivery/remittance review, locations | Only explicitly assigned active branches; resource branch and independent-review constraints still apply. |
| **Front Desk** (`FRONT_DESK`, `INTAKE_AGENT`, `CASHIER`) | Branch operations, intake registration/issuance, customer tracking, quote communication, payment recording, pickup completion, financial-exception request, remittance receipt, cash report | Only explicitly assigned active branches. Payment and pickup capabilities do not imply bill issuance, inventory management, financial-exception approval, or platform administration. |
| **Technician** (`TECHNICIAN`) | Assigned repair view, diagnosis, progress updates, parts requests/installation, testing, technical quote preparation, own reports | Assigned devices and branch/resource scope; cannot independently approve own QA. |
| **Courier** (`COURIER`) | Assigned delivery view/execution, COD collection, device-transfer receipt | Assigned delivery/manifest and destination-side receipt only; no source dispatch or general branch inventory. |
| **Viewer** (`VIEWER`) | Read-only branch view | Explicitly assigned branch and read-only resources only. |

The source of truth for role-only capabilities is `app/authorization/policy.php`. Branch membership and resource ownership are enforced separately in the relevant repositories/services.

## Sensitive endpoint inventory

The following inventory covers the current top-level PHP routes found under `admin/` and `api/`. Route access must be rechecked whenever a new route is added or an existing route changes purpose.

| Endpoint | Function / expected authority | Scope / verification notes |
| --- | --- | --- |
| `admin/login.php`, `admin/logout.php` | Authentication lifecycle | Public login; logout requires session handling. |
| `admin/forgot_password.php`, `admin/reset_password.php`, `admin/activate.php` | Account recovery / activation | Token- and account-bound; must not disclose account existence or accept reused/expired tokens. |
| `admin/dashboard.php`, `admin/staff_home.php` | Workspace entry | Active account; navigation is not authorization. |
| `admin/activity.php` | Staff activity inbox | Authenticated user; own/authorized activity scope. |
| `admin/audit-history.php` | Audit history | Super Admin platform audit or Branch Manager branch audit; branch filters must be assignment-bound. |
| `admin/mail_outbox.php` | Global mail diagnostics | Super Admin/platform audit only. |
| `admin/reports.php` | Operational, cash, or technician reports | Role-specific report definition; selected branch must be assigned; invalid/revoked branch selection returns 403, never widens scope. |
| `admin/staff.php` | Staff governance | Branch Manager assigned branch; Super Admin platform staff oversight. Role/branch policy remains subject to issue #65 where disputed. |
| `admin/branches.php` | Branch master data | Super Admin platform governance. |
| `admin/locations.php` | Storage locations | Branch Manager assigned branch. |
| `admin/intake_create.php`, `admin/intake_issue.php` | Draft intake and ticket issuance | Front Desk or Branch Manager; active assigned branch; issuance and evidence validation enforced server-side. |
| `admin/intake_evidence.php` | Private customer intake images/signature | Intake issuance capability plus ticket-branch membership or a valid short-lived issue-form session. Missing/foreign ticket is concealed as 404. |
| `admin/ticket.php` | Ticket receipt and tracking access controls | Customer-tracking capability plus assigned accountable branch; foreign ticket concealed as 404. |
| `admin/device.php` | Repair device record and workflow actions | Repair queue manager, assigned technician, or permitted viewer; device repository rechecks branch and assignment. |
| `admin/quote.php` | Diagnosis/quotation/customer approval | Role-specific quote capabilities and ticket/device scope. |
| `admin/part_requests.php` | Technician part requests / manager decisions | Technician request authority; Branch Manager approval and branch-bound request. |
| `admin/cash.php` | Bill issuance, payment and pickup | Bill issue reserved to Branch Manager; payment/pickup to permitted Front Desk and manager roles; ticket, balance, custody and exception checks remain mandatory. |
| `admin/cash-exceptions.php` | Void/refund/financial exception approval | Independent authorized Branch Manager review; maker/checker separation and branch ownership. |
| `admin/inventory.php` | Branch stock operations | Branch Manager inventory capability and explicit assigned branch. |
| `admin/stocktaking.php` | Physical stock count and independent sign-off | Branch Manager assigned branch; count and decision actions are server-checked. |
| `admin/acquisition_costs.php` | Supplier acquisition-cost proposals/review | Branch Manager assigned branch; independent reviewer constraints. |
| `admin/parts_transfers.php` | Cross-branch parts dispatch/receipt/loss/recovery | Branch Manager; origin/destination side, independent approvals and evidence case scope. |
| `admin/stock_evidence.php` | Private stock loss/recovery evidence download | Inventory-view capability plus membership in the source or destination branch of the exact case; foreign/missing evidence concealed as 404. |
| `admin/transfers.php` | Device dispatch, receipt, discrepancy and repair-responsibility acceptance | Branch Manager dispatch; Courier destination receipt; receiving-side and whole-ticket acceptance rules. |
| `admin/deliveries.php` | Courier dispatch, delivery, COD and remittance | Branch Manager dispatch/review; assigned Courier execution/collection; Front Desk remittance receipt. |
| `admin/customer-interactions.php` | Customer communications / upgrade requests | Ticket- and branch-scoped customer interaction capability. |
| `admin/learning.php` | Learning/help content | Non-operational entry point; verify authentication behavior if it gains private data. |
| `admin/forgot_password.php` / `admin/reset_password.php` | Credential recovery | Rate-limited and token-bound; no branch data. |
| `api/courier_location.php`, `api/all_courier_locations.php` | Courier location updates / authorized map feed | Authenticated courier update and privileged/branch-scoped location read; precise location is sensitive. |
| `api/get_location.php` | Location lookup | Must disclose only the location data required by the authorized workflow. |
| `api/cache_viewport_tiles.php`, `api/tiles.php` | Map tile/cache support | No ticket/customer/staff secrets; constrain upstream and cache behavior. |

## Public entry points and supporting API routes

| Endpoint | Classification | Authorization boundary |
|---|---|---|
| `index.php` | Public landing page | Static content only. |
| `learn.php` | Public customer guide | Public learning content only; no operational records. |
| `track.php` | Public customer portal | Token/PIN session, expiry, ticket/device binding, CSRF on state-changing requests. |
| `api/get_location.php` | Protected read | Assigned delivery scope or active public tracking session bound to the ticket. |
| `api/courier_location.php` | Protected write | Courier/manager capability, assigned delivery-run/ticket, POST and CSRF. |
| `api/all_courier_locations.php` | Protected read | Delivery manager and explicit active branch assignments. |
| `api/cache_viewport_tiles.php` | Authenticated cache write | Active staff account, POST, CSRF, bounded coordinates/zoom and fixed OSM upstream. |
| `api/tiles.php` | Public map asset | Validated tile coordinates; no RepairTrack customer, staff or repair data. |

The root `.htaccess` denies direct HTTP access to application internals and operational folders (`app/`, `config/`, `database/`, `docs/`, `tests/`, `tools/`, `views/`, `storage/`, and repository metadata). CLI maintenance scripts under `tools/` are not application endpoints and must remain blocked from HTTP access.

## Direct-access regression coverage

The current payment browser suite checks direct URLs for seven seeded roles (Super Admin, Branch Manager, Intake Agent, Technician, Courier, Cashier, Viewer) across inventory, stocktaking, acquisition costs, parts transfers, private stock evidence, audit history, mail outbox, intake evidence and cash exceptions. It separately verifies anonymous direct access redirects to login.

The latest extension adds a receiving-branch-only Branch Manager and checks that a foreign source-branch ticket, device record, intake evidence, and report are denied. Inventory, stocktaking, acquisition-cost and parts-transfer pages must remain pinned to the receiving manager's assigned branch when a foreign branch ID is supplied.

**Cross-branch evidence coverage:** the browser fixture creates real private loss evidence, confirms source/destination-side access, and verifies an unrelated third-branch manager receives 404 for both private intake and stock evidence. The Super Admin platform account is separately denied branch-private stock evidence.

## Remaining #68 work

- [x] Add valid-CSRF direct POST denial regressions for inventory mutation and financial-exception approval across every unauthorized seeded role; existing cross-branch tests also POST foreign branch IDs and assert no mutation/redirect.
- [ ] Expand valid-CSRF direct POST denial coverage to every mutation endpoint and every role/capability combination; the current negative suite is not exhaustive.
- [x] Inventory all top-level HTTP PHP entry points on the current branch: 32 `admin/` routes, 5 `api/` routes, and the public `index.php`, `track.php`, and `learn.php` entry points. All 10 `tools/*.php` maintenance/setup scripts are CLI-guarded.
- [ ] Complete the service-level authorization pass for every nested domain method and legacy alias; top-level route inventory does not by itself prove every internal call path.
- [ ] Verify inactive-account and branch-deactivation behavior on each sensitive direct endpoint, beyond session invalidation coverage.
- [ ] Verify all direct reports and exports; no dedicated CSV/PDF export route was found in the reviewed route inventory.
- [ ] Issue #65 is closed as a policy decision; preserve its A2 / split-governance constraints in implementation and migration.
- [ ] Re-run all three CI workflow groups on the final exact branch head.

## Related issue

Track completion under [Issue #68](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/issues/68). End-to-end lifecycle work is tracked under [Issue #69](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/issues/69).


## Source endpoint audit continuation — current branch

**Reviewed route set:** 32 top-level `admin/*.php` endpoints, 5 `api/*.php` endpoints, public `index.php`, `track.php`, and `learn.php`, plus 10 `tools/*.php` CLI scripts.

### Direct-route controls observed

- Staff workspace routes load the shared auth/session layer and enforce either `requireAdmin()`, `requireAccount()`, or a role/capability gate before sensitive reads and writes.
- State-changing admin POST handlers reviewed validate the session CSRF token before dispatching actions. Logout is POST-only and CSRF-protected.
- `admin/intake_evidence.php` and `admin/stock_evidence.php` are private download routes; they re-authorize the exact ticket or transfer case and stream attachment content rather than exposing a storage URL.
- `admin/reports.php` is GET-only and delegates report access to role-aware branch scope.
- Four protected APIs enforce method, active account, capability/resource scope and CSRF where they mutate state: `all_courier_locations.php`, `courier_location.php`, `get_location.php`, and `cache_viewport_tiles.php`. `api/tiles.php` is intentionally public and accepts only validated numeric tile coordinates; it carries no RepairTrack operational record data.
- The 10 PHP maintenance/setup scripts under `tools/` reject non-CLI requests. They are not application routes and must remain outside the public document root or blocked by server rules.
- Existing payment browser tests verify role-specific direct GET denial and branch scope. The expanded regression now submits valid-CSRF direct POST attempts against inventory mutation and financial-exception approval for roles without those capabilities; cross-branch POST mutation attempts remain covered separately.

### Output-sink pass

- First-party production JavaScript now avoids `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, `eval`, and `new Function`. The QR scanner builds DOM nodes, the tracking QR uses an image `src` from the QR library's data URL, the offline map clears nodes with `replaceChildren()`, and the workspace drawer constructs its shell with DOM APIs.
- Workspace drawer navigation and form submissions are constrained to same-origin URLs whose path matches an explicit admin-route suffix allowlist.
- A static CI regression scans first-party production JS under `js/` and `assets/js/`, excluding vendored/minified libraries. Prototype-only `docs/wireframes/wireframe.js` remains outside production.
- PHP templates and inline scripts remain a distinct review surface. This pass found no new unescaped server-controlled HTML or JavaScript interpolation in the reviewed route/view paths, but the entire PHP/template/URL/document output surface has not yet been exhaustively proven clean.

### Still open

- Full valid-CSRF direct POST negative coverage for every mutation route and every role.
- Inactive-account and branch-deactivation direct-access checks for every sensitive endpoint.
- Exhaustive service-method authorization review and every PHP/inline-script/URL/document output sink.
- Host-dependent access controls and production verification remain outside source-only CI.

---

## Section: authorization-matrix-observed-2026-12-04.md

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

---

## Section: role-permissions-and-workflows.md

# RepairTrack role permissions and workflows

**Applies to:** integrity-review-2026-12-04  
**Policy source:** app/authorization/policy.php plus route/service authorization and branch/resource checks.  
**Status:** Source-level description; not proof that every endpoint has completed its authorization audit.

## Canonical roles

| Canonical role | Intended scope | Explicit capabilities and workflow boundaries |
|---|---|---|
| **SUPER_ADMIN** | Platform governance; no automatic operational branch access | Platform settings and branch governance, branch-manager administration, platform audit/reports and staff oversight. Does not receive routine intake, cashier, technician, stock or courier duties. Platform authority does not bypass branch-operational checks. |
| **BRANCH_MANAGER** | Explicitly assigned active branches only | Branch staff management, operations/reports/audit, intake and ticket issuance, customer tracking, quote review/communication, repair queue and technician assignment, independent QA, billing, financial exception request/approval, inventory and transfer management, delivery management/remittance review, locations. Sensitive approval still requires maker/checker separation. |
| **FRONT_DESK** | Explicitly assigned active branches only | Intake and ticket issuance, customer tracking and quote communication, counter payment recording, paid pickup completion, financial exception requests, COD remittance receipt, cash report view. Cannot approve their own financial exceptions or perform technician/stock-management work. |
| **TECHNICIAN** | Devices assigned to the technician in an explicitly assigned active branch | Assigned-device viewing, diagnosis/progress updates, parts requests and installation, testing, technical quote preparation and own reports. Cannot independently approve their own QA release or access another technician's private notes. |
| **COURIER** | Explicitly assigned delivery runs and branch/resource scope | Assigned delivery viewing/execution, COD collection and device-transfer receipt. Device custody receipt is not inventory receipt; courier permissions do not grant stock posting or general branch access. |
| **VIEWER** | Explicitly assigned active branches | Read-only branch status/location view. No intake, customer contact, signatures, private notes or state-changing operations. |

## Legacy role compatibility

The database enum and older accounts may still contain legacy values. The policy normalizes these without silently rewriting stored account rows:

- ADMIN → SUPER_ADMIN
- MANAGER → BRANCH_MANAGER
- INTAKE_AGENT and CASHIER → FRONT_DESK

These aliases are a compatibility mechanism, not separate approved roles. Preserve existing user IDs, branch assignments and historical actor attribution during any future account migration.

## Authorization rules applying to every role

1. A role capability is necessary but not sufficient. The application must also check the active account, explicit active branch assignment, resource ownership/assignment and current workflow state.
2. Posted role names, branch IDs, hidden navigation links and client-side controls never grant access.
3. Read and write routes must authorize direct URL/API access. Domain services repeat authorization on state-changing operations.
4. Inactive accounts and deactivated/reassigned branches must lose access; session scope fingerprints are rechecked.
5. Cross-branch access is denied by default. SUPER_ADMIN platform governance is not a wildcard branch-operations capability.
6. Refunds, voids, reversals, exceptional discounts and write-offs use separate maker/checker authorization. The requester cannot approve their own request; approval is by a different authorized Branch Manager within the applicable branch. SUPER_ADMIN is not an operational approval fallback.
7. Audit attribution records the actual acting account. Do not rewrite historic actor identity when normalizing legacy roles.

## Core workflows

### Intake and ticket issuance
FRONT_DESK or BRANCH_MANAGER registers/matches a customer, records device/problem/condition details, captures required evidence and signed-form acknowledgement, reviews and issues the ticket in an assigned branch. Intake drafts are not issued repair tickets. SUPER_ADMIN has no routine intake role.

### Estimate and customer response
A Branch Manager or assigned Technician may prepare an estimate within the permitted workflow. The manager/Front Desk communicates the revision to the customer. The customer may approve/decline the latest unexpired shared revision through private tracking; authorized staff may record a response received at the counter. A declined or expired estimate does not authorize repair. A revised estimate is a new revision and requires a fresh decision. Quote approval is not a bill or payment.

### Repair, parts and QA
Technicians work only on assigned devices. They diagnose, update allowed repair stages, request parts, install approved parts and submit work for testing. A separate authorized Branch Manager records QA Pass/Fail; the assigned technician cannot approve their own device. A failed QA result returns the device to rework with a reason. A pass releases the device to Ready for pickup only after relevant parts checks.

### Billing, counter payment and pickup
A Branch Manager issues the final bill only when all devices on the ticket meet the approved estimate/ready conditions. FRONT_DESK records counter payments and completes pickup only after full settlement and handover checks. Payment retries are idempotent for an exact same request key/actor/payload; reusing a key for different data is rejected. Online payment is not implemented.

### COD and courier custody
A Branch Manager manages delivery assignment/reassignment and dispatch. An assigned Courier executes delivery attempts and may collect exact COD due. FRONT_DESK receives and records the courier remittance; a Branch Manager independently reviews it. Failed attempts do not silently collect cash or release custody. Device-transfer receipt is a custody event, not stock receipt.

### Financial exceptions
Eligible void/refund/correction requests are persisted with reasons and audit history. The maker cannot approve their own request. A different active Branch Manager with authority in the accountable branch reviews the request. Stale or ineligible requests fail closed. Paid bills use correction/refund ledgers, not unpaid-bill voiding.

### Inventory and stock
Branch Managers oversee inventory, stock adjustments, reservations, transfer and exception review. Technicians request and install parts within assigned repair work. Couriers can receive device transfers but do not post destination stock. Inventory exceptions and sensitive dispositions require independent review where the workflow defines it.

### Customer requests and conversations
Customers can use private tracking for per-device conversations and upgrade/customization/cancellation requests. Staff responses are branch/resource scoped. Approval of a request does not itself change repair work, cancel a ticket, alter a bill or issue a refund; the corresponding authorized workflow is still required.

## Known policy/implementation boundary

This document describes the canonical policy and implemented workflows evidenced on this branch. The complete endpoint-by-endpoint authorization inventory and all direct-access negative combinations remain part of the open security review (#72). Do not treat this matrix as proof that every legacy route has already been converted or tested.

---

## Section: audit-event-integrity.md

# Audit event integrity and retention

## Purpose

RepairTrack records sensitive staff, repair, payment, inventory, transfer, and custody actions in `audit_events`. The application writes these records in the same database transaction as the mutation they describe. A failed business mutation therefore must not leave a committed success event, and a failed audit insert must roll back the business mutation.

## Append-only enforcement

Fresh schema installs create two database triggers:

- `trg_audit_events_no_update` rejects updates to existing audit rows.
- `trg_audit_events_no_delete` rejects deletion of existing audit rows.

Existing installations receive the same guards through `database/migrations/audit_events_append_only.sql`. The migration runner detects either missing trigger and safely recreates both. The disposable migration regression attempts both an UPDATE and DELETE and verifies that the original row remains unchanged.

Ordinary application credentials should not have permission to drop or alter triggers, alter the audit table, or modify schema objects. Use a separate, controlled migration/DB-administration credential for schema changes. A database owner, superuser, or attacker with schema-level privileges can still disable/drop triggers or alter the database; these controls do not make the log cryptographically tamper-proof.

## Viewing and access

- Platform-wide audit history is gated by the platform audit capability and is intended for Super Admin governance.
- Branch audit history is gated by branch audit capability and limited to records whose owning branch is currently assigned to the actor.
- The mail outbox uses the platform audit capability.
- Private intake and inventory evidence downloads are separately authorized against the relevant ticket or transfer branches.
- No dedicated audit export route was found in the current PHP endpoint inventory.

## Retention and backups

The repository currently defines no audit-event purge job or configurable retention period. The application therefore retains audit rows in the active database indefinitely unless an authorized database operator changes the database outside the application. This is current behavior, not a formally approved legal or business retention schedule.

Before any real deployment, the project owner must set a retention period and backup schedule appropriate to applicable privacy and records requirements. Backups should be access-restricted, protected in transit and at rest, and periodically restore-tested. Do not delete audit rows to reduce database size; use an approved archival process if long-term storage needs to change.

## Limitations and remaining controls

- Triggers protect against ordinary row-level UPDATE/DELETE through the application database account, not privileged schema operators.
- No external append-only log sink, signed hash chain, or cryptographic verification is currently implemented.
- Database grants and backup retention cannot be verified from repository source alone; they must be checked in the actual environment before deployment.
- This documentation does not authorize production migration or deployment.

## Transactional financial and inventory regression evidence

The disposable PHP shop workflow exercises the following application-level invariants:

- Counter receipt insertion and its `COUNTER_CASH_RECEIVED` audit event share one transaction. A regression injects an audit-insert failure and verifies that the payment row, audit count, and bill update timestamp all remain unchanged.
- Exact payment retries with the same bill, amount, actor, and request key resolve without a second receipt or audit event. Reuse of the key with different payment data is rejected.
- Concurrent exact retries from the same cashier identity produce one receipt and one payment audit event.
- Bill exception requests use independent maker/checker approval, branch scope, version revalidation, immutable correction/refund rows, and transactional audit writes. The refund approval regression injects an audit failure and verifies the request remains pending and no refund row is committed.
- Repair-part installation and return tests reconcile each movement to its usage row, source device, branch, part and exact quantity; duplicate operations are refused and actor-attributed audit events are checked.
- COD tests reconcile the successful delivery attempt, COD payment and courier remittance; they also inject a remittance mismatch and verify it is detected.

At verified code head `e30a04c7151fc6f695b191fa1a12cc8179b8d583`, the PHP shop workflow passed on push run [47358916348](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47358916348) and pull-request run [47358927266](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47358927266). These are disposable automated tests, not production database verification.

## Explicit ledger and operating boundaries

- Repair-part returns are all-or-nothing against the exact installed quantity. Partial returns are not a supported business operation; tests prove malformed under-quantity and over-quantity reversals are detectable, not that a valid partial-return workflow exists.
- Counter cash receipts and COD courier remittances are separate reconciliations. There is no signed end-of-day cash drawer close/count/sign-off workflow, and the daily operational report must not be described as one.
- Audit rows currently have indefinite active-database retention; no approved legal retention period or automated purge is configured.
- The ordinary application credential's actual target-environment grants, trigger DEFINER identities, backup rotation and restore permissions remain unverified by repository CI.

## Sensitive-action audit coverage review — 4 December 2026

The code review distinguishes event attribution from complete state-diff coverage. The audit table supports nullable `before_data`, `after_data`, and `reason`; those fields are not populated uniformly across every event type. A timestamp, actor, entity and action are present on the reviewed application audit inserts, but this alone does not mean every event carries a full before/after snapshot.

| Mutation family | Observed audit payload pattern | Review result |
| --- | --- | --- |
| Counter payments and bill changes | Shared `cashAudit()` writes actor, entity, action and `after_data`. Payment events capture payment amount/method/request context; correction, void and refund events include the submitted reason in `after_data`. | Attributed and transactionally coupled in tested flows. A general prior-balance/before-state snapshot is not consistently recorded in the audit event; the immutable bill/payment/change ledgers remain the detailed source records. |
| COD delivery and remittance | Uses the same financial audit helper for assignment, reassignment, attempts, collection and remittance decisions. | Actor/action/time and resulting state are recorded; not every transition has a complete prior-state snapshot. Remittance variance reason is retained in its operational record and relevant audit payload. |
| Inventory movements and stock adjustments | Movement creation, reservation, quarantine, installation/return, transfers and evidence events commonly record resulting identifiers/quantities and a reason where the operation requires one. Some create/access events intentionally have no before-state; several event inserts use `after_data` only. | Source movement tables and existing regression suites provide the detailed quantity ledger. Audit before/after/reason completeness is not uniform and must not be represented as a complete state-diff log. |
| Inventory approvals, loss/recovery and valuation decisions | Reviewed approval/decision paths commonly write `before_data`, `after_data`, and a reviewer reason. | Stronger state-transition evidence on these paths; still requires event-by-event assertions before claiming universal coverage. |
| Draft intake updates | Records both the loaded prior draft and resulting draft in `before_data`/`after_data`. | Explicit state-diff pattern on this path. |
| Branch, storage-location, staff, customer-interaction and part-request events | Several creation and action helpers write `after_data` only; some operational events rely on their dedicated history tables and do not repeat all fields in audit JSON. | Actor and action attribution exists, but reason and before-state are event-dependent. Dedicated source/history tables must be consulted for full detail. |

### Remaining audit coverage work

- Do not claim every sensitive audit event contains both before and after state or a non-empty reason. Creation events have no prior state; access events may legitimately have no reason; other mutations currently use after-only payloads.
- The next code-level completion step is a machine-readable event inventory that maps each mutation action to its source transaction/history row, expected actor, entity, branch, timestamp, reason policy, and required before/after fields, followed by assertions for each high-risk event family.
- Until that inventory and its assertions exist, the audit review is **partially verified**, not complete. Existing atomicity and attribution tests remain valid for the specific paths they exercise.
- This review does not authorize adding sensitive free-text reasons to administrator-facing audit listings. Private reasons and notes must remain access-controlled.

## Source-ledger to report reconciliation status

| Source ledger / operational record | Corresponding report or view | Reconciliation evidence | Remaining boundary |
| --- | --- | --- | --- |
| PHP counter payment rows (`repair_bill_payments`) | Staff gross counter-cash report and daily chart | `tests/staff-reports.php` independently sums PHP `COUNTER_CASH` payment rows for the same branch and Manila-local period, then compares exact cents and payment count. It separately checks chart buckets sum to the displayed total and checks a corrected bill's outstanding balance from the latest correction, receipts and refunds. | Gross receipts are historical collections, not net cash after refunds and not a drawer count. |
| Bill corrections, refunds and balances (`repair_bill_changes`, `repair_bill_payments`) | Current outstanding-balance summary | Synthetic fixtures independently calculate the corrected total less receipts plus refunds, and compare both per-bill and aggregate balances. | The balance is a current snapshot, not period revenue. Refunds are not safely allocated to counter cash by payment method for a net-cash report. |
| COD delivery attempts, COD payment and courier remittance | Courier/remittance operational register | `tests/cod-delivery.php` reconciles the attempt, COD payment and remittance expected amount; deliberate remittance corruption is detected. | This is courier-to-branch remittance, not a branch drawer close or a consolidated cash report. |
| Repair-part installation/return movement rows and usage rows | Repair-part operational history / stock state | `tests/stock-pilot.php` reconciles movement-to-usage entity, branch, part and exact quantity; deliberate under/over return and usage corruption is detected. | Partial returns are unsupported. No consolidated, user-facing inventory movement reconciliation report currently exists. |
| Branch stock movements, transfer receipts/loss/recovery and stocktake adjustments | Inventory operational views and narrow loss-valuation register | Existing stock, transfer, stocktake, loss/recovery and valuation tests assert movement totals, source links, approvals, physical quantity and audit attribution. `tests/stock-valuation.php` independently verifies monetary valuation does not mutate stock or payment ledgers. | There is no single cross-workflow report reconciling opening stock + all movements = closing stock by branch/SKU. Full on-hand asset valuation is also unavailable because verified acquisition cost is not recorded for every SKU. |

### Reconciliation conclusion

Financial report reconciliation is automated for gross PHP counter receipts, chart aggregation, current bill balances, and COD courier remittance. Inventory workflow-level source integrity is tested, but **the requirement to reconcile all inventory movements into a corresponding consolidated report is not met**, because that report does not exist. Do not claim complete inventory-report reconciliation. This is a remaining Phase 2/Phase 3 gap; it should be implemented only if the approved EDP scope requires a consolidated movement report. The current scope decision does not authorize feature expansion merely to create a commercial-style report.

---

## Section: security-route-inventory.md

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

---

## Section: security-limitations.md

# RepairTrack security controls and known limitations

**As of:** 4 December 2026  
**Scope:** source branch integrity-review-2026-12-04 and disposable automated tests. This is not a penetration-test report, security certification or proof of the hosted pilot's configuration.

## Implemented source-level controls

- Staff sessions use strict/HTTP-only cookies, SameSite=Lax, session ID renewal, idle expiry and credential/branch-scope fingerprint revalidation. Secure-cookie behavior depends on HTTPS detection or the explicit trusted deployment override.
- CSRF tokens protect reviewed state-changing forms and APIs; authorization is checked on direct requests and repeated in sensitive domain services.
- Canonical role capabilities are separate from explicit active branch and resource assignment checks. Inactive accounts and deactivated branch scope invalidate sessions.
- Database queries use PDO prepared statements in reviewed application paths; money, stock, quote and lifecycle changes use transactions/row locks and version/replay checks where applicable.
- Public tracking uses private credentials, attempt limiting, session expiry, no-store/no-referrer/noindex controls and a restricted customer-safe data view.
- Evidence files are stored outside the project/document root when configured, validated, hashed and access-controlled by branch; download access is audited.
- Password-reset tokens are hashed, expiring and single-use; responses avoid revealing whether an account exists.
- Audit events are append-only for ordinary application runtime operations through database triggers; runtime privilege baseline excludes UPDATE/DELETE.
- PDF uploads require successful malware scan before persistence; scanner absence/error fails closed.
- Root Apache rules have a synthetic Apache 2.4 regression. Equivalent rules and routing must be configured for other web servers.
- The file-backed rate limiter uses locking, bounded storage and opportunistic expired-counter cleanup.

## Known limitations and residual risk

1. **Hosted revision unknown.** The deployed pilot may not match this branch. No live inspection or negative testing was performed.
2. **Host configuration unverified.** HTTPS/TLS, reverse-proxy trust, Secure cookie behavior, Apache/Nginx routing, document root, AllowOverride, private storage ACLs and secret management need operator evidence.
3. **Endpoint inventory incomplete.** A top-level route inventory and selected direct-access POST tests exist, but exhaustive route × role × HTTP method coverage, inactive-account and deactivated-branch negatives remain open.
4. **Output context audit incomplete.** Automated scans catch selected dangerous JS/inline-script sinks; they do not prove every HTML attribute, URL scheme/redirect, CSS, PDF/document renderer or other output context is safe.
5. **PDF sanitization absent.** Malware scanning is not PDF sanitization/CDR. No claim is made that uploaded PDFs are rewritten to remove active content.
6. **Scanner environment unknown.** CI stubs verify fail-closed application behavior, not that ClamAV or another scanner is installed, current, correctly configured or monitored on a host.
7. **Rate limiter is single-host.** Local file locks do not coordinate multiple application nodes or shared deployments. It is not a distributed limiter.
8. **Tracking PIN is weak by design.** A phone-number suffix is predictable and is not proof of customer identity. Tracking codes do not have automatic long-term expiry; staff replacement revokes access. Keep exposed portal information minimal.
9. **Audit is not tamper-proof against DB owner.** A privileged database operator can alter/drop triggers or rewrite the database. There is no cryptographic hash chain or external immutable audit sink.
10. **Retention policy not approved.** Audit history is retained indefinitely by current behavior. No automatic purge is implemented. Indefinite retention is not a legal retention determination.
11. **Mail delivery not verified.** Password-reset and other mail behavior depends on external PHP mail/relay configuration. CI/local mail sinks do not prove delivery, SPF/DKIM/DMARC, bounce handling or retry.
12. **Backups not operationally verified.** CI restores synthetic SQL and private evidence into disposable targets. It does not prove production backup encryption, offsite copies, rotation, restore permissions, RPO/RTO or recovery ownership.
13. **Branch protection not enforced.** CI runs on pushes/PRs, but required status checks/branch protection have not been enabled in repository settings.
14. **Manual UAT not performed.** Browser automation covers selected workflows and viewports; it does not replace human operational validation or accessibility evaluation.

## Required environment evidence before any deployment

- Exact deployed commit and release artifact identity.
- TLS certificate, HTTPS redirect, trusted proxy configuration and Secure cookie verification.
- Web-server document root, rewrite/deny rules and static-file exposure checks using synthetic markers.
- Private evidence directory location, OS ACLs, backup inclusion and restore access.
- Actual runtime/migration/setup/backup DB accounts, table-level grants and trigger DEFINER identities.
- Malware scanner version/signature freshness, fail-closed integration and operational monitoring.
- Mail relay/provider delivery evidence and alert handling.
- Encrypted backup schedule, access controls, retention approval, restore drill, RPO/RTO and incident owner.
- Owner-approved privacy/retention schedule and incident response procedure.
- Repository branch protection/required checks if merges are planned.

Do not close an item because a source test passes. Record owner, date and redacted evidence reference for each environment-specific check. Do not put credentials, customer data, reset links or private evidence into issues or reports.

---

## Section: mvp-deployment-security-register.md

# RepairTrack — P0 deployment and security issue register

**As of:** 4 December 2026. This is a **source-level triage register**, not an intrusion finding, penetration test, or statement that the hosted pilot exposes data. No live negative testing was performed and no credentials are included. Owner/host administrator must authorize validation.

| ID | Priority | Source observation / risk hypothesis | Severity basis | Evidence needed and safe mitigation | Status |
| --- | --- | --- | --- | --- | --- |
| SEC-01 | P0 | Old hosted pilot revision is unknown and may differ from `main`/`MVP-Stabilization` | Cannot assign mitigations to the actual deployed build | Identify deployed revision from host dashboard, deployment manifest or read-only files; record hash and configuration without secrets. Freeze changes to pilot | Unverified |
| SEC-02 | P1 | Root `.htaccess` now denies direct access to support/config/database folders, dotfiles and common source/backup extensions | Protection depends on Apache 2.4, mod_rewrite and `AllowOverride`; it does not protect Nginx or an incorrectly configured document root | Prefer a public-only document root; verify equivalent deny rules on any non-Apache host before exposing the app | Source control present; host routing unverified |
| SEC-03 | P0 | Config file is ignored in Git, but actual hosted credential hygiene/secret history is unknown | Real secrets in served locations, copies, logs or stale previews could compromise data | Audit authorized hosting file manager, VCS history, old exports and incident logs offline; rotate implicated credentials only through an approved outage/recovery plan; use least-privileged DB account | Unverified |
| SEC-04 | P0 | Private intake/signature and stock evidence require storage outside the website root | Files include private customer and shop material | Verify actual absolute paths, PHP permissions, direct-URL denial, backup and restore. Never copy genuine files into CI or public docs | Host unverified |
| SEC-05 | P1 | File-backed limiter remains single-host; opportunistic expired-counter cleanup and a 2,048-file fail-closed cap are now implemented | Multi-node deployments do not share counters; active counter identities can exhaust the cap and temporarily deny new requests | Keep single-host assumption explicit; use a shared atomic limiter before multi-node hosting and define tracking-code expiry/revocation policy | Cleanup regression passed in CI; multi-node limitation remains |
| SEC-06 | P1 | Session cookie Secure follows PHP HTTPS signal or explicit trusted-proxy override; host configuration remains unverified | Incorrect proxy configuration could cause a cookie without Secure | Set `REPAIRTRACK_FORCE_SECURE_COOKIES=1` when TLS terminates before PHP; enforce HTTPS at the trusted edge | Source override verified; host config unverified |
| SEC-07 | P1 | Password recovery relies on PHP `mail()` and configured `app_url`; provider delivery is external | Delivery can fail or send wrong-site links | Keep generic responses, hashed single-use 30-minute tokens and CSRF; configure HTTPS `app_url` and verify mail transport only if a provider is later connected | Source flow covered by local mail-sink tests; provider delivery unverified |
| SEC-08 | P2 | Runtime portability depends on host PHP extensions, MySQL/MariaDB compatibility and private-directory ACLs | Platform configuration can prevent uploads or expose private files if ACLs are wrong | Keep PHP filesystem paths platform-neutral; configure NTFS ACLs on Windows or restrictive ownership/modes on Linux; CI recovery verifies application SQL/evidence logic | Code-level guidance documented; host ACLs are operator configuration, not an EDP gate |
| SEC-09 | P2 | Human cross-role/accessibility UAT has not been performed | Automated tests do not establish practical usability or host operational safety; this is not a source-level vulnerability | Continue automated authorization, CSRF, direct-link denial and money/stock concurrency regressions. Human UAT is deferred by the project's manpower constraint and is not a gate for this source-level integrity review | Deferred; not a source-level finding or project gate |

## Hard stop conditions

Do **not** deploy or merge a release candidate if an authorized audit identifies publicly served credential/config/backup/private files, cross-customer quote leakage, bypassable role gates, invalid cash/stock writes, or an unrepeatable backup/restore. Disable public access under the host owner's incident-response process if real exposure is discovered; preserve evidence without copying private data into reports.

## Authorized inspection procedure

1. Ask the host administrator for exact deployment revision, vhost/document root, PHP/MySQL versions, server topology and *redacted* configuration mapping. Do not retrieve passwords into ChatGPT or repository issues.
2. Review server routing and static-source exposure with an approved test plan and **synthetic** markers only; do not fuzz, brute-force or scan the live pilot. Separate “at risk” from actually reproducible exposure.
3. Check ignored `config/config.php`, private storage and old export directories using host-side read-only review; do not commit secrets. Record redacted evidence reference and named owner.
4. Reproduce concerns against a disposable isolated copy; add automated negative tests before changing session, auth, inventory, money or schema logic.
5. Close each register row only after remediation, repeatable verification and owner sign-off. Revalidate on the **deployed commit** rather than inferring safety from a development branch.

**Current boundary:** this register authorizes documentation and safe local testing only. It does not authorize changes to production files, customer data, migrations, account permissions or live traffic.


## Source-branch follow-up — 4 December 2026

The following observations apply only to `integrity-review-2026-12-04`; they do not establish the state of the older hosted pilot:

- **SEC-02:** A root `.htaccess` deny-list is now tracked. It blocks direct HTTP access to application/configuration/database/support folders, dotfiles (except ACME challenges), and common source/backup/operational extensions. The synthetic Apache 2.4 regression passed on this branch. This is Apache-specific: Nginx or other hosting must receive equivalent server-level rules, and the actual document root, `AllowOverride`, and host routing remain unverified.
- **SEC-04:** The source now requires inventory evidence storage outside both the project and document root; it validates actual file content and size, stores a SHA-256 digest, rechecks integrity on download, enforces branch-scoped access, and audits downloads. Automated evidence/migration checks passed on the application-code checkpoint; actual host paths, filesystem permissions, backup and restore remain unverified.
- **Role and custody regression:** The canonical policy separates Courier device-custody receipt from parts-inventory receipt. Couriers may confirm assigned device handovers but cannot post destination stock. Transfer-list visibility is destination-scoped for Couriers; origin-only Couriers cannot view outgoing manifests, while Branch Managers retain their source/destination operational visibility. The service regression covers origin-only denial, destination receipt, discrepancy resolution, full-ticket acceptance, technician-assignment clearing, and audit records. The latest staff-activity workflow passed on `fad9e60` (including the handover service and browser regression step); the dashboard usability workflow and its role-policy, single-ticket lifecycle, and restore-rehearsal jobs also passed on that same head.
- **SEC-09:** Manual UAT remains intentionally deferred due to the project's manpower constraint. Automated browser and service regressions are being used as the available verification path, but they do not prove host security or replace owner approval where real deployment is considered.

**No deployment, merge, production configuration inspection, or production-data operation was performed.** The deployed revision and host security posture remain unverified; do not treat this source-branch work as release clearance.


- **SEC-10 — Canonical role enforcement (source branch):** Legacy role-name checks that rejected canonical Branch Manager/Front Desk users or admitted Super Admin to operational pages have been replaced with explicit capabilities in the reviewed intake, part-request, customer-interaction, quote, cash, device, delivery and tracking routes/services. Global email outbox access now requires platform audit capability. Canonical-role service and browser regressions passed on source checkpoint `87bd235`. Remaining endpoint audit is still open.
- **SEC-11 — Courier location ownership and CSRF (source branch):** Courier GPS writes require a dispatched/in-progress run assigned to the authenticated Courier, active branch assignment, execution capability, explicit run ID and valid CSRF token. Branch Managers have assigned-branch read access only; Front Desk and unrelated staff cannot read courier GPS. PHP and browser COD delivery regressions passed on source checkpoint `87bd235`. Host deployment remains unverified.
- **SEC-12 — Global email outbox scope (source branch):** The global outbox now requires platform audit oversight; Branch Managers cannot browse outbound email/reset content across branches without a branch-specific filter. This is a source change only; no mail delivery or production mailbox was inspected.

These source-branch controls do not change the status of SEC-01 through SEC-09. The deployed revision, host routing, secrets, HTTPS/session settings, actual private evidence storage and external mail delivery remain unverified. Windows/XAMPP rehearsal is no longer a project gate. Manual UAT remains deferred; automated checks do not certify production readiness.


## Application-wide source audit continuation — 4 December 2026

Reviewed current source on `integrity-review-2026-12-04` across authentication/session handling, password recovery, staff activation, HTML output helpers, database access, intake/stock evidence, delivery ownership, Apache routing and recovery scripts.

### Controls observed

- Staff login uses `password_verify()`, a dummy hash for unknown users, CSRF validation, session ID regeneration, idle expiry, strict-mode/cookie-only sessions and fresh account/role/branch-scope checks.
- Login and staff activation use a file-backed limiter. Customer tracking also uses the same single-host design.
- Password reset tokens are 256-bit random values; only SHA-256 hashes are stored. They expire after 30 minutes, are single-use, invalidate earlier sessions through the credential fingerprint, and the response does not disclose whether an email exists.
- **New fix on this branch:** public password-reset requests now use the same per-IP and per-address attempt limiter before account lookup or mail delivery. A focused browser regression checks the sixth request for one address and twenty-first request from one IP are rejected with HTTP 429 and `Retry-After: 900`. Reset issuance now locks the active staff row and checks the one-minute cooldown in the same transaction, preventing concurrent requests from invalidating the link just emailed. The focused browser regression passed in [Staff activity isolation run 47320178521](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47320178521), on source checkpoint `22dea07e8ae3512766b27f400cf623a8381d798d`. Other workflow groups remain separate checks.
- Output helper `h()` applies UTF-8 `htmlspecialchars` with quotes and substitution. Reviewed repository paths use prepared statements for variable data; dynamic table/column identifiers in the stock evidence service are selected from fixed internal allowlists.
- Intake and stock evidence use random stored filenames, private paths outside project/document root, content/MIME/size checks, checksums and per-download authorization. Stock PDF evidence is served as an attachment with restrictive response headers and CSP sandbox.
- Delivery run reads/writes are tied to active branch assignment and assigned Courier ownership; COD recipient mismatch and completed-run replay are denied by browser/service regression.
- Root Apache rules deny direct access to support/config/database folders, dotfiles and common source/backup extensions. This applies only when the host uses Apache 2.4 with the expected rewrite/override configuration.

### Remaining source/security findings

- The file-backed attempt limiter is single-host. It is acceptable only under that documented topology; multiple web nodes require a shared atomic limiter. Windows directory mode bits are not equivalent to NTFS ACLs.
- The original no-cleanup finding is being remediated by threshold-triggered, lock-protected deletion of expired counters and a hard file cap. The latest cleanup regression is pending CI; the limiter remains single-host.
- The Secure session-cookie flag depends on PHP's `$_SERVER['HTTPS']`. A reverse proxy must correctly communicate trusted HTTPS state to PHP; the application must not blindly trust arbitrary client-supplied forwarded headers.
- The example `app_url` is HTTP localhost for development. A future HTTPS deployment must set the real HTTPS origin and enforce HTTPS/HSTS at the web server or trusted proxy. No universal global CSP was established by this source review.
- Stock PDFs are signature/MIME checked and downloaded as attachments. Uploaded PDFs now require a ClamAV scan before persistence; the scanner regression is pending CI. Content disarm/reconstruction and PDF sanitization remain unimplemented.
- Recovery email depends on PHP `mail()`; a local CI mail sink verifies link construction, not delivery, SPF/DKIM/DMARC or provider retries.
- No production monitoring/alerting configuration was found. Connected repository tools did not expose a complete Dependabot/secret-scanning/code-scanning alert inventory.
- This is a source review plus automated regression evidence, not a penetration test. All PHP endpoints and every output sink have not been exhaustively manually audited in this pass.

### Cross-platform scope

The former Windows/XAMPP rehearsal gate has been removed. The runtime uses generic PHP filesystem APIs and PDO MySQL; Windows private storage must be protected by NTFS ACLs. The Linux Bash recovery script is CI test tooling and is not claimed to be a Windows-native backup utility. See [cross-platform setup notes](mvp-windows-acceptance-handoff.md) and [recovery evidence](mvp-recovery-rehearsal.md).

No production credentials, live customer data, production host settings or external mail accounts were accessed or changed. No merge or deployment is authorized by this register.


## Application-wide security audit — second pass

**Scope:** source review of the current `integrity-review-2026-12-04` branch only. This is not a production-host inspection or penetration test.

### Additional controls verified

- **Shared response headers (verified):** `startAppSession()` applies `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, and `Cache-Control: no-store, private` to session-backed routes. Password recovery and customer tracking explicitly tighten the referrer policy to `no-referrer`. The password-reset browser regression, including the no-store assertion, passed in [Staff activity isolation run 47327263411](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47327263411).
- **Intake upload:** `admin/intake_issue.php` requires the intake capability, session-bound form state, CSRF and a current draft version. `intakeStoreUpload()` requires `is_uploaded_file()`, checks actual image bytes/MIME, a 5 MB per-file limit and image dimensions/pixel count, then uses a random 192-bit filename in private storage.
- **Inventory evidence upload:** `admin/parts_transfers.php` requires CSRF and delegates to the evidence service. The service verifies actual MIME/content, limits each file to 5 MB, validates image dimensions or the PDF signature, stores random names outside public folders, records SHA-256 and caps a case at six files.
- **Evidence downloads:** intake evidence requires the intake capability and an active assigned-branch relationship (or the session-owned issuance review); stored filenames are format-checked, symlinks are rejected, and image bytes are re-inspected. Inventory evidence rechecks branch authorization on every download, verifies the stored size/MIME/SHA-256, records a download audit event and forces attachment disposition. Both routes use no-store, MIME-sniffing protection and a restrictive sandbox CSP; stock downloads additionally deny framing.
- **CSRF and public actions:** reviewed login, password-reset, activation, logout, customer tracking, customer quote decisions, customer interaction create/reply/withdraw, intake, inventory, parts transfer, cash, delivery, staff, branch, location, device, quote and transfer write handlers validate the session CSRF token before processing POST actions. Logout is POST-only.
- **Output and redirects:** the shared `h()` helper uses UTF-8 `htmlspecialchars` with quote escaping and substitution. Reviewed ticket and inventory views encode customer/staff-supplied values at HTML output. Reviewed redirects target fixed local routes; query parameters are built from explicit allowlists or validated numeric identifiers. This is a sampled review, not proof that every repository output sink has been exhausted.
- **Stored XSS correction (verified):** source review found branch/location names, branch codes, courier timestamps and delivery labels interpolated into Leaflet popup HTML in the customer tracking map, staff branch map, delivery map and role overview. Those popup paths now build DOM elements and text nodes through safe helpers; the shared map-pin renderer assigns untrusted branch-code labels through `textContent`. The dedicated browser regression supplies hostile branch/time values and simulates Leaflet's string-popup HTML parsing. It passed in the `repair-qa-regression` job of [Staff activity isolation run 47324674471](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47324674471).
- **Password recovery:** reset tokens remain 256-bit random, SHA-256 hashed, single-use and 30-minute expiry; issuance is throttled before account lookup and serialized per active user row to prevent concurrent link invalidation.

### Remaining source-level or deployment-dependent risks

- **SEC-05 — limiter retention:** threshold-triggered cleanup now deletes expired one-off counter files under a directory-wide lock and caps counter storage at 2,048 files, failing closed at capacity. The cleanup regression is pending CI. The limiter remains single-host and is not suitable for multi-node hosting.
- **SEC-06 — TLS/session cookie:** the Secure cookie bit follows PHP's HTTPS signal or the explicit `REPAIRTRACK_FORCE_SECURE_COOKIES=1` environment override for a trusted TLS-terminating proxy. The application does not trust arbitrary client-supplied forwarded headers. The override CLI regression passed in [Staff activity isolation run 47326925062](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47326925062). No live proxy was inspected.
- **SEC-02/03/04 — host boundary:** the Apache deny rules, actual document root, config/secret history, private storage paths and filesystem ACLs are not verified on the deployed host. Non-Apache hosts need equivalent deny rules. NTFS ACLs or restrictive Linux ownership/modes remain operator configuration.
- **PDF handling:** PDF inventory evidence is MIME/signature checked and served as an attachment. Uploaded PDFs now require ClamAV scanning before persistence; CI verification is pending. Content disarm/reconstruction and PDF sanitization remain absent.
- **Mail delivery:** password recovery still relies on PHP `mail()`; CI mail-sink tests verify local link construction only, not provider delivery, retries or SPF/DKIM/DMARC.
- **Operations:** no production monitoring/alerting setup or complete GitHub security-alert inventory has been verified.
- **Coverage boundary:** no claim is made that every PHP endpoint and every HTML/JavaScript/URL/document output sink has been exhaustively audited. Continue endpoint inventory and targeted negative tests before closing issue #72.

### Project scope boundary

The separate Windows/XAMPP rehearsal remains removed as a project requirement. Runtime portability is assessed from PHP filesystem APIs and PDO/MySQL source; Windows private storage must use NTFS ACLs. The Linux Bash recovery harness is CI-only. Human UAT is deferred under the manpower constraint and is not a gate for this source-level audit. No merge, deployment, production host change or production-data operation is authorized.

- **Persistent tile-cache exhaustion correction (verified):** the public tile proxy no longer writes arbitrary cache-miss requests to disk. Persistent caching now requires delivery-management capability and CSRF, is globally limited to five requests per 15 minutes, and has a hard 5,000-PNG storage cap. The manager map now supplies its session token. Browser regression passed for anonymous denial, the manager cache token and the sixth request's HTTP 429 response in the `repair-qa-regression` job of [Staff activity isolation run 47324674471](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47324674471).

### Further public-endpoint and limiter hardening — verification pending

- **Customer tracking write abuse (verified):** authenticated customer tracking sessions are now limited to five state-changing messages/requests per tracking token and twenty requests per source IP per 15-minute window, with HTTP 429 and `Retry-After: 900`. Session and CSRF checks remain ahead of the limiter. The customer-interaction browser regression verified five accepted writes and a sixth throttled write in [Staff activity isolation run 47326787655](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47326787655).
- **Limiter storage path hardening (verified):** the shared limiter now resolves its directory under the canonical system temp root, rejects directory/counter symlinks, requires a real private directory, applies Unix 0700 directory and 0600 counter permissions where supported, and rejects non-regular counter files. Windows ACLs remain the operator's responsibility. The focused storage-permissions regression passed in [Staff activity isolation run 47326925062](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47326925062).
- **Trusted TLS cookie override (verified):** the `REPAIRTRACK_FORCE_SECURE_COOKIES=1` override is covered by a CLI regression asserting Secure, HttpOnly and SameSite=Lax in [Staff activity isolation run 47326925062](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47326925062).
- **Still unresolved at this checkpoint:** the new threshold-triggered cleanup has not yet completed its latest CI run; the limiter is not distributed across multiple app nodes.


### Trusted proxy and public-write controls

- `REPAIRTRACK_FORCE_SECURE_COOKIES=1` now provides an explicit operator-controlled way to set the Secure session-cookie flag when TLS terminates before PHP. It is intentionally not inferred from `X-Forwarded-Proto` or other client-supplied headers.
- Customer tracking writes are limited to five state-changing messages/requests per tracking token and twenty per source IP in a 15-minute window. The route returns HTTP 429 with `Retry-After: 900`; session and CSRF validation occur before the limiter.
- The limiter storage now rejects symlinked directories/counters and non-regular files, enforces a private directory and private counter modes on Unix, and retains Windows NTFS ACL responsibility with the host operator.
- Customer write throttling passed in [Staff activity isolation run 47326787655](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47326787655); limiter storage permissions and the trusted TLS cookie override passed in [Staff activity isolation run 47326925062](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47326925062).
- Expired one-off limiter files are now cleaned opportunistically once the threshold is crossed; cleanup and the 2,048-file fail-closed cap await the latest CI verification.


## Application-wide security audit — third pass

**Code scope:** existing `integrity-review-2026-12-04` branch. No live host, production account, customer data, external mail provider or production database was accessed.

### SEC-05 — limiter retention hardening (source change; verified)

- Added a directory-wide cleanup lock so normal limiter writes and expired-file cleanup serialize on a single host.
- The limiter counts only files matching its 64-hex `.json` counter naming convention. Once the counter count plus new identities exceeds 512, it scans and deletes only expired JSON counters with a valid numeric `until` timestamp.
- Cleanup rejects symlinked paths and ignores unrelated names, malformed JSON, fresh counters and non-regular files. The cleanup lock itself must be a regular file.
- The counter directory has a hard 2,048-file limit. If cleanup cannot make enough room for new identities, the limiter fails closed instead of growing storage without bound.
- Added regressions for expired/fresh/malformed/unrelated/symlinked files and automatic threshold cleanup. This is opportunistic cleanup on subsequent requests, not a background scheduler. The limiter remains single-host; multi-node deployments still require a shared atomic limiter.
- The focused cleanup/storage regression passed in [Staff activity isolation run 47331354463](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47331354463).

### Endpoint and direct-POST audit

- Reconciled the top-level HTTP route inventory: 32 `admin/*.php` routes, 5 `api/*.php` routes, public `index.php`, `track.php`, `learn.php`, and 10 CLI-only `tools/*.php` scripts. The tools scripts reject non-CLI requests.
- Reviewed admin route entry gates, HTTP methods, CSRF checks, private evidence download routes, branch/report scope and the protected location/tile APIs. `api/tiles.php` is intentionally public and serves only validated public map tiles.
- Added valid-session-CSRF direct POST denial tests for unauthorized inventory mutations and financial-exception approval across unauthorized seeded roles. Existing cross-branch POST tests continue to verify foreign-branch mutations do not redirect or complete.
- This does not yet cover every mutation route or every role/capability pairing. Inactive-account and branch-deactivation direct-route coverage is still incomplete. The full service-method authorization pass remains open.

### First-party JavaScript output-sink reduction

- Replaced first-party production JS HTML parsing sinks with DOM APIs: QR scanner modal construction, tracking QR image rendering, offline map clearing, and workspace drawer shell construction.
- Workspace drawer route loading and form submission now require same-origin URLs and an explicit admin-route suffix allowlist.
- Added a static CI scan over first-party `js/` and `assets/js/` source files (excluding vendored/minified libraries) for `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, `eval`, and `new Function`.
- The prototype-only wireframe remains in `docs/wireframes/`, outside production. PHP templates, inline scripts, URLs and document output still require a complete sink-by-sink review; no exhaustive clean claim is made.

### PDF evidence — malware scan integration (source change; wrapper verified)

- Uploaded PDF evidence now requires a successful ClamAV `clamscan` result before persistence. The binary is configured through `REPAIRTRACK_CLAMSCAN_BINARY` or `clamav_binary` in the ignored runtime config; `config/config.example.php` documents the default `clamscan` command.
- The scanner is invoked with an argument array rather than a shell command. Missing scanner/process support, infected files and scanner errors fail closed; temporary staged files are removed when the upload is rejected.
- Added regression coverage for a clean scanner result, an infected result and an unavailable scanner. The regression passed in [PHP shop workflow run 47331354290](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47331354290). It uses `/bin/true` and `/bin/false` as controlled scanner stubs to test command handling; it does **not** prove ClamAV is installed or signatures are current on any host.
- **PDF sanitization/content disarm is still not implemented.** Malware scanning is detection, not sanitization. Until a supported CDR/sanitization tool is selected and verified, treat PDFs as untrusted attachments; do not inline-render them. The existing download response forces attachment disposition and restrictive headers.

### Operational verification — unchanged / environment owner required

- Production HTTPS redirects/HSTS, reverse-proxy TLS termination and `REPAIRTRACK_FORCE_SECURE_COOKIES=1` configuration remain unverified.
- Production private-evidence directory ACLs (including NTFS ACLs if Windows is ever chosen), service-account access, backup protection and actual document-root/web-server rules remain unverified.
- PHP `mail()` provider delivery, retry behavior and SPF/DKIM/DMARC remain unverified.
- Production monitoring/alerting and the complete GitHub Dependabot/secret-scanning/code-scanning alert inventory remain unverified.
- These are not source-only closure items. They require redacted host/provider evidence from the deployment owner; no secrets should be placed in repository issues or ChatGPT.


## Fourth-pass output-sink regression — 4 December 2026

The first-party JavaScript sink regression now also inspects inline script blocks embedded in PHP templates under `admin/` and `views/`. It rejects HTML parsing/dynamic-code sinks and rejects PHP short-echo interpolation into executable inline JavaScript unless serialized through `json_encode()`.

Verified on code checkpoint `33260635de289cca352fc7904c9bd559f7d669db`:
- [Staff activity isolation — run 47337565835](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47337565835) — all four jobs passed.
- The output-sink step reported 14 production JavaScript files, 52 PHP templates and 59 inline script blocks scanned.
- [MVP dashboard usability — run 47337565785](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47337565785) — passed.
- [PHP shop workflow — run 47337565945](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47337565945) — passed.

This is a static guard for inline script sinks, not proof that every HTML attribute, URL, document-rendering context or every endpoint/role combination has been manually audited. Those remain open. The branch head may advance with documentation-only commits after this tested code checkpoint; re-run all relevant workflows after any subsequent source/test change.


## Public-root output-sink scan extension — 4 December 2026

The targeted static output-sink scanner now includes inline scripts in the three public root PHP entry points (`index.php`, `learn.php`, `track.php`), in addition to the 32 admin entry points and 20 included view templates. Exact code commit `da8ae778562bbf75999dbffe57d585dfadb04323` passed all five jobs in [integrity CI run 47356409324](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47356409324). The static job reported 14 first-party production JavaScript files, 55 PHP templates/public entry points and 60 inline script blocks scanned, with no configured HTML parsing/dynamic-code sinks.

This scanner is a targeted guardrail, not general PHP taint analysis. It does not establish that every dynamic HTML attribute, URL, generated document or browser rendering context is safe. The full role × route/action × branch/resource direct-request matrix remains incomplete; issue #72 remains open. No deployment or production data was involved.

---

## Section: financial-exception-approval-design.md

# Financial exception approval workflow

**Integration status:** implemented on `integrity-review-2026-12-04`; exact-head database and browser verification is pending.

## Scope

Sensitive bill exceptions—unpaid bill voids, paid-bill total corrections, and eligible refunds—must use a persisted maker/checker workflow. Ordinary bill issuance, counter payments, pickup, and COD collection remain separate operations.

## Authorization

- Front Desk may request eligible unpaid-bill voids and refunds.
- Branch Manager may request eligible voids, corrections, and refunds.
- A different active Branch Manager explicitly assigned to the bill's active accountable branch must approve or reject.
- The requester cannot approve their own request.
- Super Admin has no operational approval fallback.
- Branch scope is rechecked by the service at decision time; UI visibility is not authorization.

## Lifecycle and integrity

A request stores the bill version hash, branch snapshot, requester, action, amount, reason, idempotency-key hash, status, decision actor, timestamps, and resulting bill-change reference.

Submission validates the bill and creates a pending request without changing the bill or payment ledger. Approval locks and revalidates the current bill and delivery state, then performs the bill mutation, request transition, and audit writes in one transaction. A changed bill becomes terminal `STALE` without financial mutation. Rejection requires a reason and also performs no financial mutation.

The direct legacy mutation entry points remain as fail-closed compatibility stubs. The cash controller now creates persisted requests; the separate Branch Manager review route performs decisions. COD payment and handover paths are preserved.

## Verification boundary

The schema, additive migration, migration discovery, request/decision services, and user-facing routes have been ported from the previously tested reference implementation and reconciled with the current branch's role-capability cash access. The integration branch now includes disposable-MySQL coverage for concurrency, rollback, stale-version and branch isolation, plus a browser regression for the request/review/replacement journey and explicit Front Desk/Super Admin denial. These checks still require a passing run on the latest exact SHA. No live database migration, merge, deployment, or manual UAT is authorized or performed.


