# Phase 3 — 35-route role coverage reconciliation

**Branch:** `integrity-review-2026-12-04`  
**Audit date:** 2026-12-05  
**Status:** Reconciled against existing browser suites; resource-screen audit added and awaiting CI.  
**Scope:** This matrix distinguishes browser-rendered walkthroughs from route/security or service tests. A PHP unit test or HTTP status assertion is not counted as a visual walkthrough.

## Role key

- **SA:** Super Admin / legacy `ADMIN`
- **BM:** Branch Manager / legacy `MANAGER`
- **FD:** Front Desk / legacy `INTAKE_AGENT`
- **TECH:** Technician
- **COU:** Courier
- **CASH:** Cashier
- **VIEW:** Viewer
- **PUBLIC:** unauthenticated customer
- **TOKEN:** unauthenticated activation/reset flow with a valid one-time token

## Route matrix

| # | Phase 1 route | Intended role(s) / boundary | Browser walkthrough evidence | Other evidence / status |
|---:|---|---|---|---|
| 1 | `admin/acquisition_costs.php` | BM; SA governance as policy permits | Phase 3 20-route screen sweep (BM): populated screen, screenshots at 390/1440 and six-width measurement | `tests/part-acquisition-costs.php` covers service/data rules. **Rendered screen covered; interaction/role-specific journey partial** |
| 2 | `admin/activate.php` | TOKEN | `tests/staff-browser.mjs` creates a synthetic staff account, opens its one-time activation URL, submits password confirmation, verifies activation status and logs in as the new account | **Positive token-driven browser flow covered; expired/replayed-token screen states partial** |
| 3 | `admin/activity.php` | Staff activity inbox; CASH specifically exercised | `tests/activity-browser.mjs` at desktop and 360 px | `tests/staff-activity.php`; **CASH browser coverage** |
| 4 | `admin/audit-history.php` | SA; VIEW denied | `tests/admin-audit-history-browser.mjs` | Search/filter/mobile and Viewer denial; **browser covered** |
| 5 | `admin/branches.php` | SA; BM denied/limited | `tests/branch-management-browser.mjs` | Invalid coordinates, create/review/map marker and role boundaries; **browser covered** |
| 6 | `admin/cash-exceptions.php` | BM/CASH according to exception action | Phase 3 20-route screen sweep (BM): empty/pending screen rendered at six widths | `tests/payment-browser.mjs`, `tests/cod-delivery-browser.mjs` cover related decisions; **screen covered, populated decision-state walkthrough partial** |
| 7 | `admin/cash.php` | CASH; BM billing where permitted | `tests/payment-browser.mjs`; `tests/activity-browser.mjs` navigation/inbox | Payment, pickup, responsive cashier flow; **browser covered** |
| 8 | `admin/customer-interactions.php` | BM/FD; other branches denied | `tests/customer-interactions-browser.mjs` | `tests/customer-interactions.php`; **browser covered** |
| 9 | `admin/dashboard.php` | SA dashboard alias / reports compatibility | `tests/reports-browser.mjs`; `tests/admin-browser.mjs` | Alias redirects/preserves report query; **browser covered as alias** |
| 10 | `admin/deliveries.php` | BM and assigned COU; CASH remittance actions | `tests/cod-delivery-browser.mjs`; Phase 3 map-network diagnostic | COD, courier assignment, delivery, remittance and customer tracking; **browser covered** |
| 11 | `admin/device.php` | BM/TECH; VIEW read-limited; COU denied | `tests/consoles-browser.mjs`; `tests/workspace-browser.mjs`; Phase 3 drawer audit | Assignment, private notes, stale replay, no-JS and cross-role boundaries; **browser covered** |
| 12 | `admin/forgot_password.php` | PUBLIC | `tests/admin-browser.mjs` recovery mail handoff | Password reset throttle/security tests; **browser flow covered** |
| 13 | `admin/intake_create.php` | FD; other roles denied | `tests/consoles-browser.mjs`; `tests/intake-search-browser.mjs`; `tests/admin-browser.mjs` | Quick intake, customer search, multiple devices and no-JS; **browser covered** |
| 14 | `admin/intake_evidence.php` | FD/BM with scoped private evidence; anonymous/foreign branch denied | `tests/ticket-issuance-browser.mjs`; `tests/intake-receipt-browser.mjs`; `tests/intake-issued-public-browser.mjs` | Missing/restored private files and branch denial; **browser covered through receipt/evidence link** |
| 15 | `admin/intake_issue.php` | FD; others denied | `tests/ticket-issuance-browser.mjs`; new `tests/phase3-resource-screen-audit-browser.mjs` | Valid draft ID, blank required fields, no-JS and responsive screen; **new Phase 3 rerun pending** |
| 16 | `admin/inventory.php` | BM; branch-scoped | Phase 3 20-route screen sweep (BM): populated inventory and pending-review sections rendered at six widths | Stock pilot, quarantine, valuation, loss/recovery and evidence PHP tests; **screen covered, mutation/dialog journey partial** |
| 17 | `admin/learning.php` | Authenticated staff | `tests/reports-browser.mjs` visits staff learning; `tests/home-browser.mjs` covers public manual | Staff learning is only partially visually asserted; **partial browser coverage** |
| 18 | `admin/locations.php` | BM; branch-scoped | `tests/storage-locations-browser.mjs` | Populated create/review, mobile cell-label defect and CSRF; **browser covered** |
| 19 | `admin/login.php` | All staff roles | `tests/admin-browser.mjs`, `tests/workspace-browser.mjs`, `tests/login-regression.cjs` | Real login, error/recovery, no-JS, idle expiry; **browser covered** |
| 20 | `admin/logout.php` | Authenticated staff; POST + CSRF | `tests/admin-browser.mjs`, `tests/workspace-browser.mjs` | Logout and session destruction; **browser covered** |
| 21 | `admin/mail_outbox.php` | SA/authorized mail operator; BM denied | Phase 3 screen sweep records BM 403; Super Admin positive walkthrough returned HTTP 200 at 320/390/768/1440 px with no page overflow | **Positive-role screen covered** |
| 22 | `admin/part_requests.php` | TECH create; BM decide; VIEW denied | `tests/repair-part-requests-browser.mjs` | Populated six-column list, decision and narrow scroll region; **browser covered** |
| 23 | `admin/parts_transfers.php` | BM/authorized inventory roles | Phase 3 20-route screen sweep (BM): transfer screen rendered at six widths | `tests/parts-transfer.php` and stock transfer service tests; **screen covered, transfer dialogue/decision journey partial** |
| 24 | `admin/quote.php` | TECH prepare; BM/FD communicate or decide as allowed | `tests/quotes-browser.mjs`; new Phase 3 resource-screen audit | Review/save/share/decision/stale replay/no-JS; **browser covered; new valid-ID viewport rerun pending** |
| 25 | `admin/reports.php` | SA/BM/TECH/FD role-specific report | `tests/reports-browser.mjs`; `tests/demand-report-browser.mjs` | Empty/populated, branch denied, pagination, keyboard details and print PDF; **browser covered** |
| 26 | `admin/reset_password.php` | TOKEN | `tests/admin-browser.mjs` reset handoff; `tests/password-reset-throttle-browser.mjs` | Token/expiry/throttle and password reset; **browser flow covered** |
| 27 | `admin/staff.php` | SA; BM scoped staff governance | `tests/staff-browser.mjs` | Role restrictions, branch scope, direct-ID and mobile; **browser covered** |
| 28 | `admin/staff_home.php` | All staff roles with role-specific workspace | `tests/workspace-browser.mjs`, `tests/consoles-browser.mjs`, `tests/payment-browser.mjs`, `tests/mvp-overview-browser.mjs` | SA/BM/FD/TECH/COU/CASH/VIEW overview/navigation; **browser covered** |
| 29 | `admin/stock_evidence.php` | BM/authorized stock evidence download; branch-scoped | Phase 3 valid-ID download check: HTTP 200, `image/png`, attachment header, valid PNG bytes; same known ID from foreign-branch BM returns 404 | `tests/stock-evidence.php` and no-ID 404 boundary; **download route covered; not an HTML screen** |
| 30 | `admin/stocktaking.php` | BM/authorized counter and approver roles | Phase 3 20-route screen sweep (BM): stocktaking screen rendered at six widths | `tests/stocktaking.php` exercises count, submit, decide, cancel, rollback and cross-branch denial; **screen covered, mutation/dialog journey partial** |
| 31 | `admin/ticket.php` | FD/BM with ticket branch scope | `tests/ticket-issuance-browser.mjs`, `tests/intake-receipt-browser.mjs`; new Phase 3 resource-screen audit | Valid ticket ID, receipt/evidence, print media and branch denial; **new Phase 3 rerun pending** |
| 32 | `admin/transfers.php` | BM sender/receiver; courier custody where applicable | `tests/device-handovers-browser.mjs` | Dispatch, receive, missing/found and history; **browser covered** |
| 33 | `index.php` | PUBLIC | `tests/home-browser.mjs` | FAQ, no-JS navigation, reduced motion, mobile/desktop; **browser covered** |
| 34 | `learn.php` | PUBLIC | `tests/home-browser.mjs` | No-JS manual, practice fallback and responsive checks; **browser covered** |
| 35 | `track.php` | PUBLIC with ticket code + PIN | `tests/public-browser.mjs`, `tests/mvp-accessibility-browser.mjs`, `tests/cod-delivery-browser.mjs` | Customer journey, PIN, decisions, status, location, privacy, keyboard skip and responsive; **browser covered** |

## Coverage interpretation

- **Browser covered** means an existing browser suite exercises a meaningful journey or rendered state for that route. It does not mean every role, state, viewport, browser engine or assistive technology is covered.
- **Partial browser coverage** means a related workflow opens the route or navigation but does not comprehensively inspect that page.
- **Role-boundary only** means only an expected denial has been asserted; the authorized-role screen still needs a walkthrough.
- **Rendered screen gap** means current evidence is service/source/HTTP-level and is not a visual browser walkthrough.
- The dedicated Phase 3 20-route sweep is one Branch Manager-oriented sweep. It is not a substitute for the role-specific suites listed above.

## Newly added resource-backed detail walkthrough

`tests/staff-consoles.php` now exports the synthetic `ticket` and `intake_draft` IDs alongside its existing ticket-device ID. The IDs are derived from the disposable fixture database; they are not hard-coded production IDs.

`tests/phase3-resource-screen-audit-browser.mjs` uses these IDs to open:
- Front Desk intake issue form with a valid saved draft.
- Front Desk issued ticket receipt with a valid ticket ID.
- Branch Manager quote detail with a valid ticket-device ID.

The script checks blank-form required-field state, no-JavaScript rendering of the intake form, six/narrow viewport layout, ticket print media and a generated non-empty ticket PDF, plus missing-ID/unknown-ID error boundaries. It is wired into the public browser matrix and screenshot artifact upload. The test result must be verified in CI before these new rows are considered passed.

## Remaining route-level walkthrough gaps

1. Positive authorized-role screen walkthrough for acquisition costs, activation token flow, cash exceptions, inventory, mail outbox, parts transfers, stock evidence and stocktaking.
2. Staff learning center needs a direct dedicated screen test rather than incidental navigation through reports.
3. Revisit all 35 routes with a role/access matrix as a later phase deliverable; avoid treating a single-role route sweep as proof of every role's access.
4. Confirm screenshot and print PDF artifact review. Artifact generation is automated; human visual inspection must be explicitly recorded as such and not inferred from a green test.
5. Manual keyboard/assistive-technology testing remains outstanding. Automated Playwright keyboard assertions do not establish WCAG 2.2 AA conformance.

## Decision

The 35-route reconciliation is complete as a coverage inventory, not as 35 fully passed visual walkthroughs. New valid-resource detail diagnostics are implemented and awaiting the owning CI result. Phase 3 remains open.


## State walkthrough reconciliation

| State class | Existing browser evidence | Current assessment |
|---|---|---|
| Empty | Reports zero-activity branch; empty part-request list; no delivery runs/remittances; cash-exception pending-empty state; empty activity/search results | Covered across representative screens; not every page has a dedicated empty fixture |
| Populated | Inventory stock cards, report KPIs/daily rows, populated storage locations, part requests, delivery/COD, cashier bills, activity, staff/branch records, public ticket and quote | Covered across workflow suites; no evidence that every page has both empty and populated fixtures |
| Validation/error | Invalid branch coordinates, invalid quote values, invalid intake details/evidence, invalid CSRF, wrong tracking PIN, invalid delivery and payment inputs | Covered in workflow suites; newly added valid-ID intake blank-form test extends the Phase 3 screen sweep |
| Permission denied | Viewer/foreign-branch device, staff, report and part-request access; mail outbox BM denial; private evidence denial; customer/private-data isolation | Covered for named boundaries; mail outbox still lacks a positive authorized-role screen walkthrough |
| Pending/review | Quote review/share, intake review, part request manager decision, cash exception and COD remittance review, device transfer receipt | Covered by dedicated browser suites |
| Success/complete | Ticket issuance/receipt, quote approval, repair start, payment/pickup, delivery completion, branch/location create, part request acknowledgement, customer tracking | Covered by dedicated browser suites |
| Failure/network | Drawer abort/timeout/malformed/401/403/404/429/500; map cache equivalent failure cases; unavailable private evidence | Covered for those specific injected scenarios; not every API consumer or all browser engines |
| Stale/replay | Quote form replay/expired quote; device optimistic version; intake issuance review expiry; payment idempotency/replay; COD/stocktake rollback and stale states | Covered across service/browser suites; not every mutation form has a visual stale-state presentation walkthrough |

### Remaining state-specific gaps

1. Activation has a positive one-time-token browser flow, but expired/replayed-token error rendering still needs a dedicated state walkthrough. Acquisition costs, inventory, parts transfers and stocktaking have responsive screen-sweep evidence but still need interaction/dialog walkthroughs for their primary mutations.
2. Activation-token flow and account activation expiry/error rendering need a dedicated browser fixture; password reset flow is covered separately.
3. Cash-exception page needs a positive pending and resolved browser walkthrough rather than relying only on the related payment/COD journeys.
4. Empty/populated states are representative, not exhaustive for all 35 routes.
5. The resource-backed Phase 3 intake/quote/ticket screen script is awaiting its corrected CI run; do not count it as green until that job passes.
6. Manual keyboard and assistive-technology testing remains outstanding; only automated keyboard simulation and accessible-name checks are available in CI.
