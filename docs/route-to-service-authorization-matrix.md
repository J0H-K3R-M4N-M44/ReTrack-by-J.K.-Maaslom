# Route-to-service authorization matrix (integrity review)

**Baseline inspected:** `integrity-review-2026-12-04` at `f06dc64e4da531bf80eb616c55b85fac55560c55`  
**Purpose:** Explicit inventory of state-changing PHP entry points and the service boundary they call. This is a source-inspection artifact, not a claim that every denial path has been exercised at runtime.

## Interpretation

- **Page gate** records the visible account/role/capability checks in the entry point.
- **CSRF** means the handler contains a CSRF validation call; this does not prove that every invalid-token case was executed.
- **Service boundary** names the domain function invoked by the page. Each service must independently validate current actor, resource, branch and state immediately before mutation.
- **Direct-POST negative tests** with a valid CSRF token, stale/revoked assignment and before/after DB/audit assertions remain a required verification item unless a dedicated test is cited below.

## Admin mutation routes

| Entry point | Page-level gate / scope | Mutation service(s) | Verification status |
|---|---|---|---|
| `admin/acquisition_costs.php` | `requireAccount`; inventory capability; selected branch constrained to active assigned branches | `partCostPropose`, `partCostDecide` | CSRF present; service-level cross-branch and independent-review denial need direct-POST proof |
| `admin/activate.php` | One-time activation token; throttled; no authenticated staff session required | `staffActivate` | CSRF and throttling present; invalid/replayed/expired token behavior needs dedicated runtime evidence |
| `admin/activity.php` | `requireAccount`; activity group derived from role | `activityMarkRead` | CSRF present; event ownership/group isolation needs direct-POST proof |
| `admin/branches.php` | `requireAdmin`; one-time session form key/version | `branchSave`, `branchSetActive` | CSRF and stale-form controls present; service policy and no-side-effect denial need direct-POST proof |
| `admin/cash-exceptions.php` | `requireRoles(['BRANCH_MANAGER','MANAGER'])` | `cashDecideBillException` | CSRF present; same-actor and branch-scope rejection need direct-POST proof |
| `admin/cash.php` | `requireAccount`; role/capability-dependent action selection; versioned session form | `cashIssueFinalBill`, `cashRecordPayment`, cancellation workflow | CSRF and stale-version checks present; denied-role/no-ledger-side-effect proof required |
| `admin/customer-interactions.php` | `requireAccount`; repair queue or assigned-work capability; device/thread IDs passed to scoped service | `customerInteractionStaffSave` | CSRF present; cross-branch device/thread denial needs direct-POST proof |
| `admin/deliveries.php` | `requireAccount`; delivery management/assigned-view/remittance capabilities | `deliveryAssignRun`, `deliveryReassignRun`, `deliveryCancelAssignedRun`, `deliveryDispatchRun`, `deliveryReturnRun`, `deliveryReceiveRemittance`, `deliveryReviewRemittance`, `deliveryResolveRemittance`, `deliveryRecordAttempt` | CSRF present; courier reassignment, branch/resource authorization and financial no-side-effect denials need direct-POST proof |
| `admin/device.php` | `requireAccount`; repair queue/assigned-work/read-only capability gate | `consoleSave` | CSRF present; service must enforce assignment, branch and allowed state transitions |
| `admin/forgot_password.php` | Public account recovery flow; throttled request path | password-reset request service | CSRF present; enumeration resistance and no-account side effects need runtime evidence |
| `admin/intake_create.php` | `requireAccount`; `intake.register`; branch list from current assignments | `intakeSaveDraft`, `intakeUpdateDraft` | CSRF present; draft ownership and branch revalidation required at service boundary |
| `admin/intake_issue.php` | `requireAccount`; `intake.issue`; draft and intake branch loaded before issue | `intakeIssueDraft`, `intakeIssueTicket` | CSRF present; direct issue denial for revoked assignment/inactive branch and no partial records required |
| `admin/inventory.php` | `requireAccount`; inventory capability; POST branch must be in current assigned branch list | `stockDecideQuarantine`, `stockDecideCount` | CSRF and page branch filter present; service-level branch recheck and denied-write assertions required |
| `admin/locations.php` | `requireAccount`; `locations.manage`; selected branch constrained to assigned active branches | `locationCreate` | CSRF and page branch filter present; service-level branch recheck required |
| `admin/login.php` | Public authentication endpoint | authentication/session service | CSRF, rate-limit and session-regeneration tests tracked separately |
| `admin/logout.php` | Session-bound endpoint | session termination | CSRF required; verify no state-changing GET behavior |
| `admin/part_requests.php` | `requireAccount`; parts-request or repair-queue capability | `partRequestCreate` | CSRF present; assigned-ticket and branch scope need direct-POST proof |
| `admin/parts_transfers.php` | `requireAccount`; `inventory.transfer.manage`; POST branch constrained to current assigned branches | `partsTransferDispatch`, `partsTransferReceive`, `partsLossDecide`, `partsRecoveryDecide`, `partsValuationPropose`, `partsValuationDecide` | CSRF and page branch filter present; source/destination branch, independent approval and stale-state denials need direct-POST proof |
| `admin/quote.php` | `requireAccount`; device and accountable branch loaded; quote action selected through service rules | `quoteSave` | CSRF present; service-level device ownership/branch and quote state validation required |
| `admin/reset_password.php` | Public one-time password-reset token flow | password-reset completion service | CSRF present; token expiry/replay and session invalidation need runtime evidence |
| `admin/staff.php` | `requireAccount`; platform staff oversight or branch staff management; allowed roles/branches derived from actor | `staffCreate`, `staffUpdate` | CSRF present; branch-manager privilege escalation and assignment replacement denial need direct-POST proof |
| `admin/stocktaking.php` | `requireAccount`; inventory capability; selected branch constrained to current assignments; independent approver separation | `stocktakeOpen`, `stocktakeSubmit`, `stocktakeDecide`, `stocktakeCancel` | CSRF and page branch filter present; service-level concurrency, branch and self-approval denials require direct-POST evidence |
| `admin/ticket.php` | `requireAccount`; `customer.tracking.manage`; ticket joined to active branch and current actor assignment | `replaceTrackingCode` | CSRF and scoped ticket read present; replacement revocation and no disclosure on denied direct POST need runtime proof |
| `admin/transfers.php` | `requireAccount`; transfer-manage or device-transfer-receive capability; branch assignment list | `acceptTransferredRepair`, `confirmTransferItem` | CSRF present; destination assignment, custody, partial-transfer and stale-state denials need direct-POST proof |

## API and public mutation routes

| Entry point | Page/API gate | Mutation service(s) | Verification status |
|---|---|---|---|
| `api/cache_viewport_tiles.php` | `currentAccount()`; CSRF from request payload; throttled | cache write/update operation | Fresh-account and CSRF checks present; prove denied requests do not alter cache records |
| `api/courier_location.php` | `currentAccount()`; delivery assigned-view and run-execute capabilities; CSRF | courier location update | Fresh-account, role and CSRF checks present; prove run ownership/current assignment and no-write denial |
| `track.php` | Public tracking credential/session; CSRF on POST; throttled | `publicDecideQuote`, `customerInteractionCreate` | CSRF and public tracking service scope present; direct invalid/expired/replaced credential and quote-expiry tests must assert no mutation |

## Route inventory counts

The static inventory test at this baseline declares 32 admin PHP entry points, 5 API entry points and 3 root entry points. It identifies 24 state-changing admin routes, two mutating API routes and the public tracking POST route. This document focuses on those 27 mutation routes; public/read-only routes remain in `tests/route-security-inventory.mjs`.

## What is established versus not established

Established by source inspection and existing test contracts:
- Admin mutation routes in the inventory contain CSRF validation markers.
- The two mutating API routes reload the current account and validate CSRF.
- Public tracking POST validates CSRF.
- Several page handlers constrain selected branch IDs against the actor's current assigned branch list.
- Existing policy tests cover canonical roles, capability grants/denials, inactive-account denial, inactive-branch denial and branch membership at the policy-helper level.
- Existing route and CSRF tests are static contracts; they do not simulate an authenticated HTTP POST against a disposable database.

Not established by those facts:
- Every service/repository rechecks actor status, role capability, current branch assignment, resource ownership, resource state and independent-approval constraints at the exact mutation boundary.
- A valid-CSRF direct POST by a denied role, deactivated account, inactive branch or revoked assignment returns denial before any business-table or audit-table side effect.
- All 27 mutation routes have route × role × resource test coverage.

## Required next verification gate

For every route/action above, complete a direct-request matrix with:
1. Authorized actor + assigned active branch + valid resource: expected success and exact state/audit delta.
2. Unauthorized role + valid CSRF + same resource: expected 403/404 and zero business/audit delta.
3. Deactivated actor + valid CSRF: expected denial and zero delta.
4. Removed branch assignment + valid CSRF: expected denial and zero delta.
5. Inactive branch or closed/stale resource + valid CSRF: expected denial and zero delta.
6. Replayed/stale form or duplicate request: expected conflict/idempotent response and no duplicate posting.

Use synthetic disposable fixtures only. Record the exact test command, commit SHA, HTTP result and before/after row counts. Do not use production/customer data.

## Tracking credential policy

The project owner explicitly approved retaining the five-character hexadecimal portal code and four-digit phone-suffix PIN for this student EDP demonstration. This is a low-assurance convenience mechanism, not strong identity verification. Preserve the current customer QR experience; harden throttling, privacy/no-store behavior, replacement revocation, inactive ticket/branch denial and quote expiry. Do not replace the credential format without renewed owner approval.
