# Route-to-mutation authorization matrix (working review)

**Review branch:** `integrity-review-2026-12-04`  
**Baseline reviewed:** `f06dc64e4da531bf80eb616c55b85fac55560c55`  
**Status:** PARTIAL — source-level route observations only. This is not a completed authorization certification.

## Interpretation

Every mutating request must pass, in order, active-account/session validation, CSRF validation, role capability validation, current branch-assignment validation, exact resource ownership/state validation, and service/repository checks before side effects. A hidden button or a route-level role gate is not proof that the mutation service independently enforces resource scope.

The route inventory currently declares 24 mutating admin routes, two mutating APIs, and the public tracking POST route. The source-level CSRF/form contract tests are useful static checks, not direct-request proof.

## Source-traced mutation entry points

| Route | Observed route gate / CSRF | Mutation service or handler observed | Required authorization scope | Direct valid-CSRF negative test |
|---|---|---|---|---|
| `admin/branches.php` | `requireAdmin()`; CSRF | `branchSave`, `branchSetActive` | Super Admin platform branch governance; version/state validation | Super Admin-only; inactive/stale branch state; assert no writes on denial |
| `admin/staff.php` | `requireAccount()`; CSRF | `staffCreate`, `staffUpdate` | Platform staff oversight vs assigned-branch staff governance; prevent privilege/branch escalation | Every non-authorized role; removed branch assignment; assert no user/assignment/audit mutation |
| `admin/locations.php` | `requireAccount()`; CSRF | `locationCreate` (other actions require full handler trace) | Branch Manager capability and active assigned branch | Front Desk/Technician/Viewer/Courier; inactive/unassigned branch |
| `admin/intake_create.php` | `requireAccount()`; CSRF | `intakeSaveDraft`, `intakeUpdateDraft` | Front Desk or Branch Manager; assigned active intake branch; draft ownership/version | Unauthorized roles, revoked assignment, foreign draft; assert no customer/draft/audit side effects |
| `admin/intake_issue.php` | `requireAccount()`; CSRF | `intakeIssueTicket` | Intake issuance capability; assigned active branch; draft ownership; evidence validation | Unauthorized roles, inactive branch, foreign draft; assert no ticket/device issuance |
| `admin/device.php` | `requireAccount()`; CSRF | `consoleSave` | Repair capability, exact device/ticket branch and technician assignment, version | Front Desk/Courier/Viewer and foreign device; assert no device/audit changes |
| `admin/quote.php` | `requireAccount()`, quote capability precheck; CSRF | `quoteSave`, `stockChange` | Quote prepare/record capabilities; ticket scope; stock-hold ownership and state | Roles without quote/stock capability; foreign ticket/hold; expired/stale quote |
| `admin/part_requests.php` | `requireAccount()`; CSRF | `partRequestCreate` (decision paths need full trace) | Technician assigned device; manager decision on branch-owned request | Front Desk/Courier/Viewer; foreign device/request; assert no request or decision write |
| `admin/cash.php` | `requireAccount()`; CSRF | `cashIssueFinalBill`, `cashRecordPayment` | Bill issue: Branch Manager; payment/pickup: permitted Front Desk/Manager; ticket, balance, custody and idempotency | Technician/Courier/Viewer; foreign ticket; stale balance; duplicate request key |
| `admin/inventory.php` | `requireAccount()`; CSRF | quarantine/review/movement action handlers (service names require deeper trace) | Branch Manager inventory capability; active assigned branch; part/movement ownership and expected balance | All non-manager roles, revoked branch, foreign movement; assert ledger/audit unchanged |
| `admin/stocktaking.php` | `requireAccount()`; CSRF | `stocktakeSubmit`, `stocktakeCancel` (create/count/decision handlers require deeper trace) | Branch Manager assigned branch; active session, expected stock/movement versions, independent sign-off | Non-manager, inactive branch, foreign/stale stocktake; assert no count or ledger changes |
| `admin/acquisition_costs.php` | `requireAccount()`; CSRF | cost proposal and decision handlers (exact service names require deeper trace) | Branch Manager assigned branch; independent reviewer and source-record scope | Non-manager, maker approving own proposal, foreign branch |
| `admin/parts_transfers.php` | `requireAccount()`; CSRF | `partsTransferDispatch`, `partsTransferReceive`, evidence/loss/recovery/cost handlers | Branch Manager; source/destination branch membership; item/case state; independent approvals | Front Desk/Technician/Courier/Viewer; unrelated branch; assert transfer/stock/audit unchanged |
| `admin/transfers.php` | `requireAccount()`; CSRF | `dispatchDevices`, `acceptTransferredRepair`, `confirmTransferItem` | Branch Manager dispatch; assigned Courier destination receipt; whole-ticket/resource ownership and custody | Front Desk/Technician/Viewer; foreign origin/destination/ticket; assert custody unchanged |
| `admin/deliveries.php` | `requireAccount()`; CSRF | `deliveryAssignRun`, `deliveryReassignRun`, `deliveryCancelAssignedRun`, `deliveryDispatchRun`, `deliveryReturnRun`, `deliveryReceiveRemittance`, `deliveryReviewRemittance`, `deliveryResolveRemittance`, `deliveryRecordAttempt` | Manager dispatch/review; assigned Courier execution; Front Desk remittance receipt; run/ticket/branch scope and independent review | Wrong role, unassigned courier, foreign run, stale remittance; assert no run/payment/audit changes |
| `admin/customer-interactions.php` | `requireAccount()`; CSRF | `customerInteractionStaffSave` | Ticket and branch-scoped interaction capability | Unauthorized role and foreign ticket/thread; assert no message/thread state change |
| `api/courier_location.php` | Fresh `currentAccount()`; CSRF | POST payload mutation handler | Courier/manager capability and assigned active delivery run/ticket | Anonymous, inactive account, unassigned courier, foreign run; assert no location row |
| `api/cache_viewport_tiles.php` | Fresh `currentAccount()`; CSRF | Cache write handler | Active staff account, bounded coordinates/zoom and fixed upstream | Anonymous/inactive account and invalid CSRF; assert no cache write |
| `track.php` | Public tracking session; CSRF | Public tracking POST actions (action-specific service trace outstanding) | Valid short code/PIN session, ticket/device binding, quote expiry and active branch/ticket | Invalid/expired/replaced credential, inactive ticket/branch, CSRF failure; assert no customer decision or ticket mutation |

## Remaining route-level source trace

The following entries are inventoried as state-changing routes but their complete action-to-service branches have not yet been captured in this matrix: `admin/activate.php`, `admin/activity.php`, `admin/cash-exceptions.php`, `admin/forgot_password.php`, `admin/login.php`, `admin/logout.php`, `admin/reset_password.php`. They must not be treated as unimportant: account lifecycle, authentication, audit/activity and financial exception decisions are sensitive mutations.

The route inventory also includes `admin/ticket.php`; its tracking credential-management POST actions must be traced separately from public `track.php`.

## Required direct-request test contract

For each mutation action (not merely each route), tests must submit a syntactically valid request with a valid CSRF token under each relevant role and state combination:

1. Anonymous session; inactive account; deactivated branch; removed branch assignment.
2. Authenticated but capability-denied role.
3. Authorized role with a foreign branch, ticket, device, request, manifest, evidence case, or other resource ID.
4. Stale version, invalid transition, expired quote, duplicate idempotency key, or already-consumed one-time token where applicable.
5. Maker/checker self-approval attempt where an independent reviewer is required.

For every denial, capture the HTTP status/response and compare before/after database state and audit events. A denial must occur before any business, financial, inventory, custody, notification-outbox or audit side effect. Where the system intentionally records a security-denial event, assert that exact event separately from prohibited business mutations.

## Gate status

- [x] Existing route inventory identifies 32 admin routes, 5 API routes and 3 root entry points.
- [x] Existing static route inventory detects the declared mutation entry points and checks CSRF markers.
- [x] Source traced the handlers listed in the table above on the reviewed branch.
- [ ] Complete action-level service/repository tracing for every route and nested mutation method.
- [ ] Complete role × resource × state direct valid-CSRF POST tests for every action.
- [ ] Assert no business/audit side effects on every denied mutation.
- [ ] Run the complete affected test suite on one exact updated commit and record CI artifacts.
- [ ] Complete human browser verification on the target localhost and online deployment environments.

**Do not close the authorization gate until every unchecked item has reproducible evidence.**
