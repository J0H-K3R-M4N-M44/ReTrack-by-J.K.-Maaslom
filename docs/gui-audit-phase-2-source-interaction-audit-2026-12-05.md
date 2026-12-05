# GUI Audit Phase 2 — Source and Interaction-Path Audit

**Audit branch:** `integrity-review-2026-12-04`  
**Source checkpoint:** `b9928164a0e9f9ff464ed0e20629016d2a6b13af`  
**Audit date:** 2026-12-05  
**Status:** Source inspection pass recorded; dynamic negative-case and full rendered-screen verification remain open.  
**Scope:** Route guards, mutation entry points, service/repository enforcement, branch/resource scope, form contracts, client-side behavior, and existing test evidence. No application behavior was changed by this audit.

## 1. Executive result

The inspected implementation consistently uses a layered security model: route-level account/capability checks, CSRF checks on state-changing routes, and service/repository checks that reload the active actor and/or lock the target resource while verifying branch assignment, ownership, state, or expected version.

The strongest controls observed are:
- Fresh active-account and role checks at sensitive mutation boundaries.
- Resource-scoped SQL predicates for repair tickets, bills, delivery runs, transfers, inventory records, and private evidence.
- Explicit branch assignment checks rather than trusting a submitted branch ID.
- Transactions and locking reads around high-impact mutations.
- Optimistic version/snapshot checks on repair drafts, quotes, staff records, branch records, stock counts, and payment records.
- Maker-checker restrictions for financial exceptions, inventory exceptions, remittance review, and stocktake sign-off.
- A static route inventory contract and a JavaScript/template output-sink contract.

**No confirmed cross-branch authorization bypass was established in this source inspection.** This is not equivalent to proving that every route/action is safe: the current automated route contract is mostly structural, and complete negative tests for every direct-ID mutation and every individual form are not present as a single exhaustive suite.

## 2. Route and mutation boundary

The Phase 1 inventory identified 32 admin routes, five API endpoints, and three root/public entry points. The existing `tests/route-security-inventory.mjs` independently enumerates the same route sets and asserts that the route inventory has not silently drifted.

The static route contract also:
- Requires an explicit server-side account/session gate on protected admin routes.
- Requires CSRF validation to be present in every inventoried state-changing admin route.
- Requires authenticated account validation and CSRF on the two mutating delivery APIs.
- Requires staff account reloads on courier-location read APIs.
- Detects POST/upload handlers and compares them to an explicit mutation inventory.
- Requires CSRF on public tracking POST actions and keeps map tiles read-only.
- Checks intake evidence and stock evidence route/service boundaries.

**Limitation:** these are source-presence assertions. They do not parse every HTML form and prove that each submit button reaches the expected handler, nor do they execute every route with missing/invalid CSRF, wrong role, inactive account, stale version, or foreign-branch resource IDs. The route contract is a useful drift detector, not a complete dynamic authorization test.

## 3. State-changing action trace

### 3.1 Authentication, staff, branch and location administration

| Action family | Service boundary and observed control | Remaining verification |
|---|---|---|
| Staff create/update/deactivate/invite | `app/staff/repository.php`: actor is reloaded and locked; role/capability and active branch set are checked; Branch Manager scope is constrained; target user is loaded through scoped query; update uses version check; assignment changes are validated; audit event is written in transaction. | Negative tests should attempt cross-branch target IDs, role escalation, changing a user's branch set beyond the manager's own branch, and stale update replay for each action. |
| Branch create/update/activate/deactivate | `app/staff/branches.php`: active Super Admin governance capability is checked at mutation; record is locked; version hash prevents stale save; deactivation is blocked by open tickets or active staff assignments; audit event is transactional. | Dynamic tests should prove a non-Super-Admin cannot call service methods directly and stale branch forms fail without mutation. |
| Storage location create | `app/staff/locations.php`: actor is reloaded/locked, `locations.manage` is required, selected branch must be active and assigned, duplicate location code is checked under lock, audit event is transactional. | Add direct service tests for a forged branch ID, inactive branch and duplicate-code race. |
| Activity mark-read | `app/console/activity.php`: route requires an account and CSRF; activity source is selected by allowed group and user context. | Verify direct activity IDs cannot mark another user's activity read; add negative actor/foreign-ID tests if not already covered. |

### 3.2 Intake, repair lifecycle, quotes and customer interactions

| Action family | Service boundary and observed control | Remaining verification |
|---|---|---|
| Intake draft create | `app/intake/repository.php`: active actor and `intake.register` capability are rechecked; selected branch must be among active assigned branches; draft and audit are transactional. | Confirm cross-branch customer/device identifiers cannot be attached to an unauthorized draft. |
| Intake draft edit | `app/intake/drafts.php`: draft lookup joins active branch and actor assignment; mutation locks draft, checks a derived version, prevents changing original branch, validates entries, and writes audit in transaction. | Test stale version, changed branch assignment during edit, and direct ticket ID from another branch. |
| Intake issue | `app/intake/issuance.php`: active actor and `intake.issue` are checked in transaction; draft version and validation are repeated; selected location is locked and must belong to the draft branch; duplicate fingerprint is checked; evidence is re-verified; ticket, device, acknowledgment, gate, status and audit records are committed together. | Add failure-injection tests for audit insert/evidence race and direct issue against a foreign branch draft. |
| Repair device update / assignment / status / QA | `app/console/repository.php`: device lookup is branch-scoped; actor is reloaded/locked; expected version is checked; technician must be active and assigned to accountable branch; state transitions and quote/QA prerequisites are checked; self-QA is rejected; audit/status events are part of the transaction. | Expand negative tests for forged device IDs, foreign technician IDs, self-QA and stale transition replay across every action. |
| Quote save/review/communication | `app/quotes/repository.php`: device is loaded through active branch assignment; actor is locked/rechecked; quote version is checked; quote changes are restricted by role and repair state; stock parts are resolved against the device's accountable branch; audit event is transactional. | Ensure each quote action has negative direct-ID and stale-version coverage, including branch reassignment between display and submit. |
| Internal part request create/review/resolve | `app/parts/requests.php`: device lookup is role/branch scoped; actor is reloaded/locked; open repair state is required; request branch must match device accountable branch; request version and workflow state are checked; audit is transactional. | Verify request IDs and device IDs cannot be mixed across branches/tickets, including foreign request IDs on review. |
| Customer portal conversations/requests | `app/customer/interactions.php`: private tracking token/PIN is validated against ticket; device must belong to the ticket; create/reply/withdraw actions lock conversation/thread and enforce open/pending state; staff response reloads active actor and checks role and resource scope. | Execute wrong-ticket thread IDs, wrong device IDs, expired portal session, replayed withdraw and staff foreign-branch response tests. |

### 3.3 Payments, delivery and remittance

| Action family | Service boundary and observed control | Remaining verification |
|---|---|---|
| Final bill issuance | `app/payments/repository.php`: ticket is reloaded through assigned active branch; actor is locked and capability rechecked; ticket/bill/quote/device records are locked; device location must match accountable branch; bill revision and repair prerequisites are validated. | Exercise all foreign ticket IDs and concurrent bill issuance in disposable DB tests. |
| Counter payment | Same service: bill is reloaded and branch-scoped; actor is locked; request key is bound to bill/amount/actor context; exact retries are idempotent and mismatched reuse is rejected; bill version/balance/active delivery state are checked. | Verify simultaneous exact retries and audit-failure rollback on latest commit; static source alone cannot prove concurrency behavior. |
| Counter handover | Same service: bill and ticket are reloaded/locked and branch-scoped; paid/open state and handover blockers are checked; active delivery blocks counter pickup. | Add direct foreign bill/ticket and stale handover negative cases. |
| Financial exception request/decision | Same service: request nonce and bill state are checked; request branch must match accountable branch; pending duplicate is blocked; decision requires assigned Branch Manager, different requester, locked request/bill, current eligibility and audit. | Negative tests needed for foreign request ID, same-user approval, changed bill branch/state and stale concurrent decisions. |
| Delivery assign/reassign/dispatch/attempt/return/cancel | `app/delivery/repository.php`: ticket/run/bill/device data is locked; manager and courier branch assignments are checked; courier must be active and assigned to ticket branch; only assigned courier can dispatch/record attempts; run/bill/ticket relationships and device completeness/location are rechecked; cancel/return enforce physical custody and state. | Add a table-driven direct-ID matrix for every delivery mutation, wrong-branch manager, wrong courier, inactive branch, stale run state, and ticket/run mismatch. |
| Courier coordinates | `api/courier_location.php` plus `deliveryLocationAccess()`: POST-only; active staff account; courier capabilities; CSRF; valid coordinates; ticket/run/courier/branch match; run must be dispatched/in progress; response is private/no-store. | Browser/API tests should exercise foreign ticket, foreign run, reassigned courier, inactive branch, malformed JSON and invalid CSRF. |
| Delivery location reads | `api/get_location.php` and `api/all_courier_locations.php`: GET-only, private/no-store; public lookup requires unexpired tracking session token+PIN; staff lookup requires manager assigned branch or courier's own assigned run; query limits courier view to the authorized run. | Confirm all-courier endpoint cannot be accessed by a courier and cannot leak unassigned branch pins under direct query manipulation. |
| COD remittance receive/review/resolve | `app/delivery/repository.php`: receiving staff must be assigned Front Desk; remittance is tied to completed run and branch; courier cannot receive own remittance; manager reviewer must be separately assigned and independent; discrepancy reason and physical repayment conditions are enforced. | Add negative tests for wrong branch, courier self-receipt, same cashier/manager review, foreign remittance ID and duplicate resolution. |

### 3.4 Inventory and physical custody

| Action family | Service boundary and observed control | Remaining verification |
|---|---|---|
| Stock reserve/install/return/quarantine/release | `app/inventory/reservations.php`: actor active/role checked; stock actions constrained by capability; device accountable branch determines stock branch; manager must have exactly one active assigned branch; technician action is restricted to installation; quote item, bill state, holds, installation and original movement are locked/validated; audit and inventory movements are transactional. | The technician branch/assignment path deserves explicit negative tests for a technician assigned to another branch or not assigned to the device. Confirm direct service invocation cannot bypass device assignment constraints. |
| Shelf adjustment/quarantine/count decision | `app/inventory/stock_ops.php`: active assigned manager and branch capability checked; expected on-hand and movement snapshot compared; reserved quantities cannot be consumed; count adjustments require independent approval; pending requests and duplicate adjustments are blocked; audit/movement changes are transactional. | Test foreign branch/part IDs, stale movement snapshots, same-user approval, concurrent count/adjustment and audit rollback. |
| Physical stocktake | `app/inventory/stocktaking.php`: branch scope is checked; open session locks inventory; count uses expected on-hand/reserved/movement snapshot; submission requires opener; approval requires separate assigned manager who did not count; full SKU set and balances are revalidated; cancellation is limited to opener/open session. | Table-driven tests needed for foreign stocktake IDs, branch switching, opener/reviewer/counter conflicts, missing SKU and stale counts. |
| Parts transfer dispatch/receive | `app/inventory/transfers.php`: origin branch capability and source stock are checked; destination must be active; inventory balances/movements and audit are transactional; receive reloads manifest/item under lock, rejects dispatcher self-receipt, checks expected receipt and outstanding quantity, and blocks unresolved formal loss. | Add direct foreign transfer/item IDs, wrong receiving branch, same-user receipt and concurrent partial receipt cases. |
| Loss/recovery report and decision | `app/inventory/losses.php`, `recoveries.php`: manifest and line are locked; manager branch and independence are checked; missing/recovery quantities are reconciled; only approved loss can be recovered; stale physical receipt and duplicate pending cases are rejected; stock and audit updates are transactional. | Test cross-branch case IDs, dispatcher self-approval, stale quantities, duplicate recovery, and audit failure rollback. |
| Parts transfer investigation evidence | `app/inventory/evidence.php`: evidence case is resolved from transfer/exception resource; actor must hold capability at one of the involved branches; case and item state are locked; file is privately staged and verified; evidence count limit enforced; reads re-check authorization, private path and integrity hash. | Add explicit foreign case/file ID and branch-only-one-side tests for every evidence action. |
| Device custody transfer | `app/console/transfers.php`: actor assignment at origin/destination is checked and locked; dispatch requires source device physically at origin; transfer item and custody event are transactional; receiving staff must be assigned to destination; expected item status/custody/location are rechecked; repair responsibility changes only after all ticket devices are received, no bill is issued, source parts/holds are reconciled, and destination manager is authorized. | Add negative tests for foreign manifest/item IDs, wrong receiving branch, incomplete ticket device set, stale origin and responsibility acceptance without complete physical receipt. |

### 3.5 Public tracking, authentication lifecycle and map cache

| Action family | Service boundary and observed control | Remaining verification |
|---|---|---|
| Public tracking login/session | `track.php`: POST requires CSRF; code format is constrained; token lookup is throttled; the session stores token/PIN context with expiry; every subsequent request revalidates the token/PIN so code replacement revokes existing sessions. | Exercise expiry, revoked token, wrong PIN, rate-limit, session fixation/regeneration and cross-ticket device/thread ID cases. |
| Public customer approval, message, reply and withdrawal | `track.php` delegates to tracking/interaction services; write actions require a valid portal session, CSRF and per-token write throttle; thread/device ownership and open/pending state are rechecked in transactional services. Withdrawal explicitly does not cancel the repair ticket. | Add direct request replay and wrong-ticket/thread/device ID tests for every portal action; verify generic errors do not disclose ticket existence. |
| Login/logout | Login requires CSRF and login throttling; logout is POST-only and CSRF-protected; logout clears session state and destroys the session. | Confirm session ID regeneration after successful login and test GET logout, invalid CSRF, inactive account, stale role and session reuse after logout. |
| Activation/password reset | Activation and reset forms require CSRF, token shape/expiry checks and throttling; activation consumes a one-time token and enables only eligible staff accounts; reset is delegated to the password-reset service. Forgot-password response should remain generic. | Verify one-time token replay, expired token, account enumeration resistance, concurrent token consumption and no session/role bypass. |
| Offline map tile cache | `api/cache_viewport_tiles.php`: POST-only; delivery manager authorization; CSRF; shared global rate limiter; coordinate/zoom bounds; finite per-request tile cap and total cache cap; fixed OpenStreetMap tile host. | Review redirect handling: the HTTP context currently enables `follow_location`; constrain redirects or explicitly validate final destination if the endpoint's fetch policy is hardened. Also test disk-write failure, cache quota race and rate-limit behavior. |

## 4. POST forms, CSRF, validation and stale-state handling

The route contract confirms CSRF checks are present in the inventoried mutation routes, and inspected view fragments show hidden CSRF fields on payment actions, workspace logout, and delivery forms. Public tracking and API mutations also check CSRF at their entry points.

Observed server-side validation patterns include:
- Explicit request method checks and 303 post/redirect/get on many admin actions.
- Request parsing through shared text helpers or typed validation before service calls.
- Domain-level validation repeated inside service/repository functions rather than trusting HTML constraints.
- Optimistic version checks for drafts, quotes, staff, branches, bills, stock snapshots and workflow records.
- Transaction rollback on domain/database errors.
- User-facing notices/errors rendered through escaped text and status/alert roles on key payment and interaction views.

**Gap:** the current static route test only checks that a route source contains `csrfIsValid`; it does not prove every POST form contains a token, that each form's action maps to the intended handler, or that every action has a useful field-level error state. The form audit should be upgraded to enumerate rendered forms and submit each one with missing/invalid CSRF, invalid input, stale version and foreign resource IDs. Do not rely on `required`, input types, or client validation as security controls.

## 5. Branch filters and direct-ID access

Observed positive source controls:
- Operational repair device queries use a shared scope predicate based on accountable branch and active assignment.
- Cash ticket/bill lookups bind the ticket/bill to accountable branch and active assignment.
- Quote and part-request lookups use the device's accountable branch.
- Inventory desks validate selected branch against active assignments; mutation services independently recheck branch access.
- Delivery manager/courier reads and writes use assigned branch and/or courier ownership.
- Transfer services distinguish physical custody branch from accountable repair branch; receiving custody alone does not grant repair access.
- Private evidence reads use service-level case/resource authorization and integrity checks.
- Branch report filters are checked against the user's branch list; reports use role-scoped SQL predicates.

**Direct-ID negative-case gap:** the audit did not execute the complete matrix of Branch A user + Branch B IDs against every GET detail, POST mutation, evidence download, report filter, delivery run, stocktake, transfer, quote, payment and customer conversation endpoint. Existing service tests cover many business workflows, but the static route inventory does not prove this matrix. This is a required pre-close test activity, not a claim of a known vulnerability.

## 6. Tables, charts, dialogs, navigation and page states

Source-level UI evidence observed:
- Reports use labeled filter forms, summary sections, semantic table markup, a horizontally scrollable daily table region, and pagination navigation.
- Report charts are server-rendered HTML/CSS bars with text/summary descriptions, not dependent on a charting JavaScript runtime.
- Payment desk renders explicit status/alert feedback and multiple separate action forms with CSRF fields.
- Workspace navigation uses semantic navigation landmarks, current-page state, labeled icon links, logout POST forms, and a no-JavaScript page-navigation list.
- Workspace drawer creates a dialog-like side panel with `aria-modal`, title association, close controls, loading text, toast live region, and fallback to full-page navigation on fetch failure.
- Delivery map and courier controls are loaded only on the delivery screen and use the local Leaflet asset plus local map integration.

**Remaining UI-state work:** source inspection does not establish that all tables have correct captions/sort semantics, all dialogs trap/restore focus correctly, all empty/error/loading states are reachable and understandable, all pagination retains filters, or that every screen is usable at narrow widths and with assistive technology. Those are reserved for the Phase 3 browser/responsive walkthrough and accessibility evidence.

## 7. JavaScript dependencies and failure behavior

Observed local dependency posture:
- The map uses locally tracked Leaflet JS/CSS; no runtime dependency on a remote CDN was observed for that map.
- The delivery map integration handles missing Leaflet/container by not initializing the map, and map requests use a POST endpoint with CSRF for tile caching.
- The workspace drawer restricts navigation to same-origin URLs, provides a full-page link, and falls back to full-page navigation when fetch/fragment processing fails.
- Drawer inline script execution is restricted to the delivery page; fetched markup is not treated as a general-purpose arbitrary script execution source.
- The public tracking page has a separate script path and the output-sink contract checks unsafe JavaScript interpolation and known HTML parsing/dynamic-code sinks.
- The security output-sink test scans production JavaScript and PHP templates for selected unsafe sinks, and checks contextual escaping in selected templates.

**Known limitations:**
- The sink test is marker-based and cannot prove the absence of all DOM XSS or unsafe URL construction.
- Failure handling for every fetch call has not been exercised under offline, timeout, malformed JSON, 401/403/404/429/500, or partial response conditions.
- No-JavaScript behavior is explicitly supported by workspace navigation; no equivalent proof has yet been collected for every interactive workflow.
- Leaflet is local but its version/update provenance and third-party license/asset review should remain part of dependency maintenance.
- The source audit did not establish a complete inventory of all runtime script imports and dead/unused assets.

## 8. Existing automated test reconciliation

The repository has targeted PHP/service and browser tests aligned to several of the audited domains:

| Domain | Existing tests observed | Coverage interpretation |
|---|---|---|
| Authorization/session | `authorization-policy.php`, `auth-role-compatibility.php`, `session-cookie-security.php`, `route-security-inventory.mjs` | Policy and route drift contracts; not a complete endpoint/action negative matrix. |
| Intake/evidence | `admin-intake.php`, `ticket-issuance.php`, `intake-cross-role-fixture.php`, `intake-receipt-browser.mjs`, `intake-issued-public-browser.mjs`, `intake-cross-role-browser.mjs` | Meaningful workflow and role coverage; add direct foreign-ticket/evidence and failure-injection cases. |
| Repair/quote/parts | `quotes.php`, `repair-part-requests.php`, `device-handovers.php`, corresponding browser tests | Core workflow coverage; not every route action or cross-branch ID permutation. |
| Payments/delivery | `payment-pickup.php`, `checkout-concurrency.php`, `cod-delivery.php`, payment/COD browser tests | Covers payment and delivery scenarios; re-run and verify concurrency/idempotency and maker-checker failure rollback against this source checkpoint. |
| Inventory/custody | `parts-transfer.php`, `parts-loss.php`, `parts-recovery.php`, `stocktaking.php`, `stock-pilot.php`, `stock-quarantine.php`, `stock-valuation.php`, `storage-locations.php`, `device-handovers.php` and browser tests | Stronger domain-level coverage exists; expand negative direct-ID/branch assignment cases and audit-failure rollback. |
| Reporting/audit | `staff-reports.php`, `admin-audit-history.php`, reports/audit browser tests | Report role/branch behavior and UI landmarks are covered in part; complete date/filter/branch direct-request negatives and pagination error states. |
| Output/UI safety | `security-output-sinks.mjs`, `public-location-map-xss.mjs`, MVP accessibility/browser tests, workspace browser test | Selected sinks and accessible landmarks are guarded; no claim of human WCAG conformance or exhaustive screen reader testing. |

The route and sink tests are contracts that run in CI, but a green static contract is not a substitute for executing the domain tests and browser suites. CI evidence for this audit report's new commit must be checked after the documentation commit.

## 9. Prioritized follow-up work before Phase 2 closure

| Priority | Work item | Required evidence |
|---|---|---|
| P0 | Add a reusable direct-ID cross-branch negative test matrix for all sensitive detail/download/mutation routes. | Branch A actor receives denied/not-found result for Branch B resource; no row, audit event, file, or balance mutation occurs. |
| P0 | Upgrade form contract from route-level CSRF presence to rendered form/action coverage. | Every POST form has CSRF; missing/invalid CSRF is rejected; each action has server-side validation and deterministic error response. |
| P0 | Re-run payment idempotency, maker-checker, audit-failure rollback and COD/remittance reconciliation tests. | CI results and database assertions at the audited commit. |
| P1 | Add direct-ID negative cases for delivery runs, stocktakes, inventory transfers/loss/recovery/evidence and staff administration. | Wrong branch, wrong actor, inactive account, stale state and same-actor approval all fail closed. |
| P1 | Exercise JavaScript network failures and no-JS fallbacks for drawer, delivery map, tracking, intake and report filters. | Browser tests for timeout/offline/malformed/error responses and keyboard/full-page fallback. |
| P1 | Complete UI behavior review of tables, dialogs, charts, filters and pagination. | Phase 3 per-screen evidence including 320–1440px responsive coverage and keyboard/focus states. |
| P2 | Finish runtime dependency and asset-use inventory. | Script/CSS references mapped to routes; unused assets identified only with repository-wide reference evidence. |

## 10. Audit boundaries and decision

This report records source evidence and concrete test gaps. It does not claim:
- Every POST form was dynamically submitted.
- Every route was tested with foreign branch IDs.
- Every UI state was browser-rendered or human-reviewed.
- Production DB grants, storage ACLs, HTTPS/proxy behavior, PDF malware scanning, or deployment configuration were verified.
- The application is production-ready or WCAG 2.2 AA compliant.

**Phase 2 remains in progress.** The next closure gate is automated negative-case coverage and execution evidence for the gaps above. No GUI redesign, framework migration, dependency addition, feature expansion, merge, or deployment is authorized by this audit.


## 9. Rendered POST form CSRF inventory — added 2026-12-05

A new static contract, `tests/post-form-csrf-contract.mjs`, inventories explicit `method="post"` forms across all PHP files under `admin/` and `views/`, plus the three public root entry points. It requires each form to include a `csrf_token` field directly or to call a specifically verified helper. The existing quote editor helper `quoteFormFields()` is checked at its definition to ensure it emits both the token field and `csrfToken()`; this avoids treating an arbitrary helper invocation as proof.

The new contract is wired into the required Integrity CI static/security job after the route inventory contract. It is intended as a source-drift guard, not a runtime CSRF proof: it does not execute every form with missing, malformed, expired, or replayed tokens, nor does it prove that a dynamically generated form is covered. Those runtime cases remain open for the negative-test matrix.

The existing domain tests were also sampled against the Phase 2 gaps:
- `tests/repair-part-requests.php` includes a technician foreign-branch device denial, role-denial cases, stale request-version rejection, replay rejection, and an injected audit-write failure that verifies rollback.
- `tests/parts-transfer.php` exercises unauthorized dispatch roles and invalid origin/destination or stock-reservation cases.
- `tests/stocktaking.php` includes an outsider branch denial and stocktake state/sign-off controls.
- `tests/device-handovers.php` covers destination/origin role and custody-transfer denials.
- `tests/payment-pickup.php` and `tests/cod-delivery.php` cover financial role separation and financial/delivery workflow invariants.

These are meaningful targeted tests, but they do not constitute the complete cross-branch direct-ID matrix across every route family. Test-by-test coverage mapping, route-level invalid-CSRF execution, and browser/network failure-state coverage remain outstanding.

**CI checkpoint:** Required Integrity CI run `47465994434` for commit `4a27624be563dee524f96ef28820fe88d705ffe7` was superseded/cancelled when the report update triggered a newer push. The first complete attempt on that sequence exposed a defect in the new test's quoted-method regex; this was corrected in commit `8edafdc9580f9fd61bf9e6066227f03c6cc49339`. Required Integrity CI run `47466159583` for that exact corrected commit completed successfully: all five jobs passed, including the static/security contract job that executes `tests/post-form-csrf-contract.mjs`, fresh schema/rollback, disposable auth/session/throttle, migration/idempotency/recovery, and synthetic backup/restore. This is a green CI result for the exact test/source checkpoint, not proof that the remaining dynamic Phase 2 gaps are closed.


## 10. Dynamic authorization and mutation regression expansion — 2026-12-05

The following focused negative tests were added to existing disposable-database suites. They exercise service boundaries with known foreign-branch IDs rather than relying only on route-source text.

| Mutation family | Added dynamic case | Verification checkpoint |
|---|---|---|
| Stocktaking | A manager assigned only to another branch attempts direct-ID count, submit, review and cancel. Tests assert stocktake status and line attribution remain unchanged. | PHP shop workflow #1140, PHP regression step passed on commit `5d011e45a269b317a5012d866caeea04bdbf2ae6`. |
| Stocktaking audit | Injected failure on `STOCKTAKE_SUBMITTED` audit insert; assert submission state and event both roll back before retrying normally. | Same PHP regression step passed. |
| Delivery run | Foreign-branch manager attempts direct-ID run detail and reassignment. | Same PHP regression step passed. |
| COD remittance | Foreign-branch Front Desk attempts receipt; foreign-branch manager attempts discrepancy resolution. | Same PHP regression step passed. |
| COD delivery audit | Injected failure on `COD_DELIVERED` audit insert; assert run state, device custody, payment and successful attempt all roll back. | Same PHP regression step passed. |
| Customer interactions | Branch Manager attempts staff mutation using a device ID from another branch while supplying a known thread ID. | MVP dashboard usability #1256 completed successfully; public/tracking regression path passed on commit `322e4af43c07870785b2eb1f5a6735db17a4066c`. |
| Staff management | Foreign-branch Branch Manager attempts direct-ID read and update of another branch's staff member. | Staff activity isolation #1220 queued at time of update; this new test is not yet verified. |
| Session CSRF | Empty, forged, and superseded session CSRF tokens are rejected; active token validates. | Required Integrity CI #234 completed successfully on current source commit `b9928164a0e9f9ff464ed0e20629016d2a6b13af`; authentication/session/throttle job passed. |

The Required Integrity CI run #236 completed successfully on the report commit `e0f35c924766349e39548ac38568bbb19685af7f`. The PHP shop workflow #1140 completed successfully on source commit `5d011e45a269b317a5012d866caeea04bdbf2ae6`, including its PHP payment/pickup/stocktaking/COD regression step and Chrome billing/COD walkthrough. The MVP dashboard usability workflow #1256 completed successfully on commit `322e4af43c07870785b2eb1f5a6735db17a4066c`, including public/tracking/customer-interaction tests. In Staff activity isolation workflow #1220 on source commit `b9928164a0e9f9ff464ed0e20629016d2a6b13af`, the repair QA, password-reset throttle and staff-governance jobs all completed successfully; the unread-counts job was still running at report time. The staff-governance job executed the new foreign-branch staff direct-ID read/update tests successfully.

### Phase 2 closure blockers retained

Phase 2 is **not closed**. The remaining evidence gaps are:
1. Complete one consolidated route/action matrix linking every state-changing form and API action to its handler, service, authorization predicate and dynamic negative test.
2. Execute route-level HTTP submissions for missing, invalid and stale CSRF tokens across representative public, staff, upload and API mutations. The current CSRF unit tests and static form inventory do not substitute for this.
3. Complete direct-ID foreign-branch negative cases for remaining sensitive resource families not yet explicitly exercised in tests (including private evidence/downloads, activity mark-read, storage locations, intake issue/evidence, quote actions, payment exception decisions and remaining delivery API payload combinations).
4. Add audit-failure rollback or concurrency evidence where a mutation family currently has only source-level transaction evidence.
5. Verify every newly added dynamic test on its owning workflow and capture final workflow results before closure.

Phase 3 remains a separate upcoming stage for browser walkthroughs, responsive behavior, keyboard/focus and accessibility review. No redesign implementation, dependency change, or business workflow change is authorized before the Phase 7 approval gate.


## 11. Latest verification snapshot

- Current report commit: `e0f35c924766349e39548ac38568bbb19685af7f`.
- Required Integrity CI #236: **success** on the exact report commit.
- PHP shop workflow #1140: **success**, including the new stocktaking and COD direct-ID/audit-rollback tests and existing browser walkthrough.
- MVP dashboard usability #1256: **success**, including customer interaction service/browser regression.
- Staff activity isolation #1220: repair QA, password-reset throttle and staff-governance jobs **success**; unread-counts job remained in progress when checked. The staff-governance test containing the new foreign-branch staff direct-ID read/update assertions passed.
- No production deployment, merge, new branch, GUI redesign, framework/dependency change or business workflow change was made.

**Decision:** Phase 2 remains open. The newly added tests are green in their owning PHP/MVP/staff-governance job checkpoints, but the complete direct-ID route/action matrix, per-route HTTP CSRF negative submissions, and remaining private-evidence/download, activity, location, intake, quote, payment-exception and delivery API payload negatives still need explicit test evidence. Do not start Phase 3 or implement GUI changes until Phase 2 is closed and the Phase 7 approval gate is reached.


## 12. Phase 2 closure addendum — 2026-12-05

This addendum supersedes the earlier open-blocker and verification-snapshot statements in Sections 10–11. Those sections accurately recorded the state at their original update time but are no longer the latest audit decision.

### Consolidated route/action matrix

The full route-to-handler-to-service authorization and test mapping is now recorded in:

[`docs/gui-audit-phase-2-route-action-matrix-2026-12-05.md`](gui-audit-phase-2-route-action-matrix-2026-12-05.md)

It maps the public/authentication, staff/branch/location, activity, intake/issuance/evidence, repair/device, quote, parts request, payment/financial exception, delivery/COD, inventory/stocktake/transfer/loss/recovery, private evidence, customer portal, report/audit, and API route families. Each row records the service boundary, authorization invariant, and actual test evidence. Static contracts are explicitly distinguished from dynamic service and HTTP evidence.

### Reconciliation of the former blockers

1. **Route/action matrix — complete.** The consolidated matrix is committed as a separate audit artifact.
2. **Representative route-level HTTP CSRF — complete.** Real browser requests exercise forged tokens on authentication/login and logout, authenticated staff mutation, intake evidence issuance/upload, public tracking actions, and authenticated API writes. Missing-token courier GPS writes are rejected; valid-token writes succeed only for the assigned courier. Cross-branch mutation requests are also tested with a valid CSRF token, demonstrating that CSRF does not replace resource authorization. The unit test rejects empty, forged and superseded session tokens. The static POST-form contract remains a drift detector and is not misrepresented as runtime proof for every form.
3. **Direct-ID branch/resource negatives — reconciled against existing suites.** The test map identifies exercised coverage for private intake and stock evidence, activity read receipts, storage-location creation, intake issue, quotes, payment exceptions, stocktakes, staff records, delivery runs/remittances, customer interaction threads, inventory transfers/loss/recovery, and device custody. Not every possible ID permutation has an independent test; the exact verified boundary is stated in each matrix row.
4. **Rollback/concurrency — evidence present across critical mutation families.** Existing tests inject audit failures for intake issuance, staff governance, storage locations, stocktake submission, COD delivery, financial exceptions and related inventory/repair workflows; payment/exception and checkout suites also exercise concurrency and stale state.
5. **Owning workflows — verified.** The PHP shop/payment-pickup run, MVP dashboard run, and Staff activity isolation run have all been polled after completion. Every job in each run concluded successfully. Required Integrity CI run `47467984825` also completed with all five jobs successful.

### Verified workflow results

| Workflow | Run ID | Final result |
|---|---:|---|
| PHP shop / payment-pickup | `47467520213` | All job(s) successful |
| MVP dashboard usability | `47467506226` | All 6 jobs successful |
| Staff activity isolation | `47467579324` | All 4 jobs successful |
| Required Integrity CI | `47467984825` | All 5 jobs successful |

Required Integrity CI covered fresh schema/constraints/rollback, disposable authentication/session/throttle security, migrations/idempotency/recovery, synthetic full-database/private-evidence restore, and static/security/workflow contracts.

### Phase 2 decision

**Phase 2 is complete at the documented audit and test-evidence boundary.** The source/interaction review, route/action mapping, representative HTTP CSRF checks, key cross-branch/direct-ID negative tests, mutation rollback/concurrency evidence, and owning CI verification are recorded. No confirmed cross-branch authorization bypass was found in the reviewed source or exercised negative cases.

This is not a claim of exhaustive penetration testing or production readiness. The following remain explicit carryovers:
- Phase 3: per-screen browser walkthroughs, responsive review, keyboard/focus and accessibility assessment, and deeper UI loading/empty/error-state review.
- Phase 3: exhaustive JavaScript offline/timeout/malformed-response and HTTP error-state testing across every fetch consumer.
- Operational verification: production HTTPS/reverse-proxy behavior, database grants, storage ACLs, scheduled backup/retention and restore operations.
- PDF malware scanning remains dependent on deployment configuration; the code path's fail-closed behavior is covered, but production scanner installation/configuration is not.
- Formal human WCAG 2.2 AA conformance has not been established.

No GUI redesign, framework/dependency migration, business feature expansion, merge, or deployment was performed. Phase 3 may proceed as an assessment only. GUI implementation remains prohibited until the Phase 7 approval gate.
