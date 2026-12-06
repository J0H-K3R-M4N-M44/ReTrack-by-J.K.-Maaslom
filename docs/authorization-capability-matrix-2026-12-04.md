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
