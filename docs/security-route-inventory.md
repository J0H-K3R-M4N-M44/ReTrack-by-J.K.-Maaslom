# Security Route-to-Service Authorization Matrix

**Review branch:** `integrity-review-2026-12-04`  
**Source checkpoint inspected:** PR #66 head `24f10263a8ce683254a4d4371a0405130b92c1a8`  
**Status:** Initial source-level inventory; not a completed authorization verification.

## Verification rules

A route is not considered verified merely because it calls `requireAccount()`, checks a role, renders a CSRF field, or appears in a static inventory. Each mutation must be traced through:

1. HTTP method and action/intent dispatch.
2. CSRF validation before mutation.
3. Fresh account-active and branch-active checks.
4. Role/capability authorization.
5. Resource ownership and branch scope at the service/repository mutation boundary.
6. Database transaction/locking and stale-version behavior where applicable.
7. A direct request test using a valid CSRF token for denied role, inactive account, revoked branch assignment, inactive branch, and cross-branch resource.
8. Before/after database and audit-event assertions proving denial has no side effects.

The route handlers below were inspected for their direct service calls and visible route-level guards. Service internals and all negative direct-POST cases have **not** yet been fully reconciled. A blank or pending test status is not evidence of a pass.

## State-changing admin routes

| Route | POST actions / mutation family observed | Route-level gate observed | Service/repository boundary | Direct-POST denial status |
|---|---|---|---|---|
| `admin/acquisition_costs.php` | Record acquisition cost; review/decide cost record | `requireAccount()`; CSRF | `app/inventory/acquisition_costs.php` | Pending action-level matrix and no-side-effect tests |
| `admin/activate.php` | Activate invited staff account / set password | Public activation token; CSRF | `app/staff/repository.php::staffActivate` | Pending token, replay, expiry and denial assertions |
| `admin/activity.php` | Mark staff activity event read/handled | `requireAccount()`; CSRF; GET-only read guard | `app/console/activity.php` | Pending ownership/role denial test |
| `admin/branches.php` | Create/update branch; activate/deactivate branch | `requireAdmin()`; CSRF; form key/version | `app/staff/branches.php::branchSave/branchSetActive` | Pending direct POST and dependency/no-side-effect tests |
| `admin/cash-exceptions.php` | Approve/reject financial exception | Branch Manager role gate; CSRF; form key | `app/payments/repository.php` | Pending maker/checker, branch and stale-request denial tests |
| `admin/cash.php` | Issue/cancel bill; record payment; correction/refund request or execution according to action | `requireAccount()`; cash capability gate; CSRF; form key/version | `app/payments/repository.php` and cash workflow helpers | Pending per-action role/resource denial tests |
| `admin/customer-interactions.php` | Staff reply/status update on customer conversation/request | `requireAccount()`; role gate; CSRF | `app/customer/interactions.php::customerInteractionStaffSave` | Pending assigned-branch/device scope and no-side-effect tests |
| `admin/deliveries.php` | Create/reassign/cancel/dispatch/return run; receive/review/resolve remittance; record delivery outcome | `requireAccount()`; delivery capability gate; CSRF | `app/delivery/repository.php` | Pending per-action courier/manager, run ownership and branch tests |
| `admin/device.php` | Save repair/device workflow state | `requireAccount()`; form key/version; CSRF | `app/console/repository.php::consoleSave` | Pending assigned-technician and branch/resource direct POST tests |
| `admin/forgot_password.php` | Request password-reset email/token | Public route; CSRF; request throttling | `app/password_reset.php::requestAdminPasswordReset` | Pending privacy-equivalent responses, throttle and no-token-leak tests |
| `admin/intake_create.php` | Save/update intake draft and related intake data | `requireAccount()`; intake capability gate; CSRF; form key | `app/intake/drafts.php`, `app/intake/repository.php` | Pending role, branch assignment and no-side-effect tests |
| `admin/intake_issue.php` | Issue repair intake/ticket and persist evidence | `requireAccount()`; intake issue capability; CSRF; form key | `app/intake/issuance.php` | Pending valid-CSRF unauthorized-role and inactive-branch direct POST tests |
| `admin/inventory.php` | Stock movement; quarantine decision; count/review decision | `requireAccount()`; CSRF | `app/inventory/stock_ops.php` | Pending per-action capability, branch and no-side-effect tests |
| `admin/locations.php` | Create/update storage location | `requireAccount()`; CSRF; form key | `app/staff/locations.php` | Pending branch ownership and role denial tests |
| `admin/login.php` | Authenticate account and create session | Public route; CSRF; login throttling | `app/auth.php::loginAccount` | Existing auth/throttle regression candidates; exact route-level coverage to reconcile |
| `admin/logout.php` | Destroy current session | POST-only; CSRF | `app/auth.php` session lifecycle | Pending direct non-POST/invalid-CSRF assertions |
| `admin/mail_outbox.php` | Requeue a failed mail-delivery job | `requireAccount()`; platform audit capability; CSRF; row lock and FAILED-only transition | `app/mailer.php` queue worker contract | Pending direct-POST role, replay and no-side-effect assertions |
| `admin/part_requests.php` | Create part request; review/resolve request | `requireAccount()`; role/capability check; CSRF; form key | `app/parts/requests.php` | Pending requester/reviewer, branch and no-side-effect tests |
| `admin/parts_transfers.php` | Dispatch/receive parts; report/decide loss and recovery; evidence upload; propose/approve valuation | `requireAccount()`; CSRF | `app/inventory/evidence.php`, `app/inventory/valuation.php`, inventory services | Pending action-level origin/recipient/capability and evidence tests |
| `admin/quote.php` | Save quote; stock hold/release/consume/return actions | `requireAccount()`; quote capability gate; CSRF; form key | `app/quotes/repository.php`, stock workflow | Pending per-action role, quote version, device and branch denial tests |
| `admin/reset_password.php` | Complete password reset | Public reset token; CSRF | `app/password_reset.php::completeAdminPasswordReset` | Pending invalid/expired/replayed token and session invalidation tests |
| `admin/settings.php` | Update shop branding/defaults; publish/activate intake terms; add/toggle device catalog entries | `requireAdmin()`; `platform.settings.manage`; CSRF | `app/settings/repository.php` | Covered by `tests/commercial-settings.php` and `tests/staff-browser.mjs` |
| `admin/staff.php` | Create/update staff; issue activation link; account/assignment lifecycle actions | `requireAccount()`; platform/branch staff capability selection; CSRF; form key | `app/staff/repository.php` | Pending cross-branch/shared-account, role escalation and revoked-assignment tests |
| `admin/stocktaking.php` | Start/count/submit/review/cancel stocktake | `requireAccount()`; CSRF | `app/inventory/stocktaking.php` | Pending per-action branch, maker/checker, stale-cycle and no-side-effect tests |
| `admin/ticket.php` | Issue/replace/revoke customer tracking credentials | `requireAccount()`; tracking capability gate; CSRF; confirmation/version | `app/public/tracking.php` | Pending direct POST role, assignment, inactive branch and replacement-revocation tests |
| `admin/transfers.php` | Dispatch devices; accept transferred repair; confirm transfer item | `requireAccount()`; transfer capability gate; CSRF | `app/console/transfers.php` and `app/console/repository.php` | Pending origin/destination, assigned courier/manager and replay tests |

## Mutating API and public routes

| Route | Mutation family observed | Route-level gate observed | Service boundary | Direct-request denial status |
|---|---|---|---|---|
| `api/cache_viewport_tiles.php` | Persist/cache map viewport tiles | Fresh `currentAccount()`; capability and CSRF checks are required by route contract | Tile-cache implementation | Pending unauthorized role, invalid CSRF, quota and no-file-write tests |
| `api/courier_location.php` | Update courier location | Fresh `currentAccount()`; CSRF | Courier location implementation | Pending non-courier, inactive account, assignment, CSRF and no-write tests |
| `track.php` | Customer tracking login/close; quote approve/decline; customer interaction create/reply/withdraw | Public tracking session/token/PIN; CSRF; throttling; expiry/revalidation | `app/public/tracking.php`, `app/customer/interactions.php` | Existing `tests/tracking-security.php` is a regression candidate; exact action and no-side-effect coverage still to reconcile |

## Read-only admin routes

`admin/intake_suggestions.php` is a read-only authenticated JSON endpoint. It requires an active account with `intake.register`, derives accessible active branches through `intakeBranches()`, and returns at most ten historical make/model values from issued devices in those branches. Model values are scoped to the entered make. Requests are limited to 30 per session per minute; the endpoint accepts GET only and does not write catalog or ticket data. Service query: `app/intake/repository.php::intakeDeviceSuggestions()`.

`admin/customer-inbox.php` is a read-only, authenticated communication listing. It requires `repair.queue.manage` or `repair.assigned.view` and applies the same active-branch and assigned-technician scope as the repair console through `consoleScope()`. It exposes thread summaries and the latest message, including clearly labelled internal staff notes, only to authorized staff; customer tracking separately filters to `visibility = CUSTOMER`. The inbox has no mutation handler. The individual reply/status mutation remains in `admin/customer-interactions.php` and is separately CSRF-protected.

## Read-only API routes

The route inventory also contains `api/all_courier_locations.php`, `api/get_location.php`, and `api/tiles.php`. These are not classified as mutation routes in the current static contract. Their read authorization, cache/privacy behavior, method restrictions, and inactive-account handling still require separate read-surface verification.

## Evidence status and next actions

- The static route inventory currently expects 35 admin PHP files, 5 API PHP files, and 3 root PHP entry points. It identifies 26 state-changing admin routes, 2 mutating API routes, and the public tracking POST route.
- The static POST-form check establishes token presence in rendered forms or recognized helpers; it does not prove every handler rejects invalid CSRF before side effects.
- The role-policy unit test establishes the declared role/capability table and branch helper behavior; it does not prove route or service adoption.
- CI on PR head `24f10263a8ce683254a4d4371a0405130b92c1a8` currently has two successful push-triggered workflows visible: required integrity CI and MVP dashboard usability regression. The PHP shop workflow result listed in the PR description belongs to an earlier checkpoint until an exact-head run is confirmed.
- No route in this document is marked fully verified until its service boundary and valid-CSRF negative direct-request cases are tied to reproducible tests with before/after state assertions.

### Completion record

For each action, record: exact route/action, actor role, account active state, assignment state, branch active state, resource branch, CSRF state, expected HTTP/result, before/after row counts or values, audit-event delta, test command, artifact link, and exact commit SHA.


## Existing direct-request regression coverage found during follow-up

The following test sources were inspected on this checkpoint. These are coverage observations, not a claim that every listed test ran on this commit:

- `tests/payment-browser.mjs` contains valid-session-CSRF direct POST denials for unauthorized roles against `admin/inventory.php` and `admin/cash-exceptions.php`.
- The same browser test contains valid-session-CSRF cross-branch POST attempts for `admin/inventory.php`, `admin/stocktaking.php`, `admin/acquisition_costs.php`, and `admin/parts_transfers.php`. It checks that the response does not redirect as a successful mutation and does not contain the success message. It does not yet snapshot all affected database rows and audit events before and after each denial.
- `tests/admin-browser.mjs` checks GET logout rejection, invalid-CSRF logout rejection, and invalid-CSRF login rejection. It also checks an intake-draft replay conflict. These are not valid-CSRF unauthorized-role tests for all routes.
- `tests/branch-management-browser.mjs` checks an invalid-CSRF branch POST. It does not prove role/resource denial for every branch mutation.
- `tests/public-browser.mjs` checks anonymous tile-cache POST denial, missing-CSRF tracking POST denial, tile-cache throttling, and invalid-CSRF tracking-code administration.
- `tests/quotes-browser.mjs` checks invalid-CSRF quote POST and replay/stale form rejection.
- `tests/repair-part-requests-browser.mjs` checks invalid-CSRF and an unauthorized part-request action; its exact actor/resource and no-side-effect assertions still need review.
- `tests/payment-pickup.php`, `tests/staff-consoles.php`, and `tests/authorization-policy.php` cover important service/policy boundaries, but they are not substitutes for HTTP request tests.

### Missing assertions to add

For each denied valid-CSRF POST, capture and compare the relevant business rows and `audit_events` before and after the request. Also assert the precise denial status/result (not merely absence of a success string), and cover inactive-account, revoked-assignment, inactive-branch, wrong-role, wrong-resource-branch, and stale-resource cases at the route/service boundary.

### Exact-head workflow caveat

On documentation checkpoint `e32323092e604c76be627b95aa3778ddf9773476`, the required integrity CI and MVP dashboard usability regression both completed successfully. The PHP shop workflow was not present in the push-run list for this documentation-only commit. The presence of a test in the repository is not evidence that it ran on this SHA.
