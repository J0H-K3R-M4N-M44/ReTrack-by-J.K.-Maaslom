# GUI Audit Phase 3 — 35-Route Role, State and Evidence Matrix

**Branch:** `integrity-review-2026-12-04`  
**Audit checkpoint:** `0052b3d40b2243ae8421c3f0a3f3ce7b95821113`  
**Date:** 2026-12-05  
**Status:** Route reconciliation completed; route-level visual/state gaps remain.  
**Scope:** Disposable fixtures and browser evidence only. No GUI redesign implementation is authorized.

## 1. Current checkpoint and workflow evidence

All five workflow groups passed on the exact checkpoint above:

| Workflow | Run ID | Result |
|---|---:|---|
| MVP dashboard usability regression | `47509217486` | 6/6 jobs successful |
| Staff activity isolation | `47509217549` | 4/4 jobs successful |
| PHP shop workflow checks | `47509217566` | Successful |
| Demand analytics browser acceptance | `47509217572` | Successful |
| Required Integrity CI | `47509217590` | 5/5 jobs successful |

The dedicated Phase 3 browser audit still treats its no-ID intake issue, quote and ticket entries as HTTP 400 setup boundaries. Their actual detail journeys are separately tested with valid synthetic resources:
- Intake issue: `tests/ticket-issuance-browser.mjs` consumes the valid draft created by `tests/ticket-issuance.php`.
- Quote: `tests/quotes-browser.mjs` uses the synthetic issued-device ID from the console fixture.
- Ticket detail/receipt: `tests/ticket-issuance-browser.mjs` uses the issued ticket ID returned by the real intake-issue flow.

The ticket print test recorded receipt `RT-A79B08AF4451`, three receipt cards, hidden `.no-print` controls, white print background and no unissued private tracking code. The part-request browser test recorded a populated 567px table content width inside 258px and 328px mobile scroll viewports, and keyboard focus moved the rightmost action into view.

Follow-up checkpoint for the reset-token and Super Admin outbox states: Staff Activity run `47510474174` and Required Integrity CI run `47510474187` both passed on commit `646d55471ed535ed57237377e9c96737d3b5fad4`.

## 2. Route-by-route reconciliation

“Full selected journey” means an owning browser test exercises the route and at least one meaningful state. It does not mean every possible role/state has been exhaustively reviewed. “Partial” identifies a route that is rendered or authorization-tested but still lacks a full role-specific visual/state walkthrough.

| # | Route | Intended audience / tested actor | Browser evidence | Coverage decision and remaining gap |
|---:|---|---|---|---|
| 1 | `index.php` | Public / unauthenticated | `tests/home-browser.mjs` | **Full selected journey.** FAQ, mobile navigation, no-JS and reduced-motion checks. |
| 2 | `learn.php` | Public / customer | `tests/home-browser.mjs` | **Full selected route check.** Manual remains visible without JavaScript; 320/390/1440 widths. The manual's full assistive-technology review remains open. |
| 3 | `track.php` | Customer / public portal | `tests/public-browser.mjs`, `tests/tracking-qr-browser.mjs`, `tests/intake-issued-public-browser.mjs`, `tests/customer-interactions-browser.mjs` | **Full selected journey.** Token/PIN, revocation, updates, estimate decisions, pagination and mobile paths. |
| 4 | `admin/acquisition_costs.php` | Origin and independent Branch Managers | `tests/phase3-inventory-state-browser.mjs`, `tests/payment-browser.mjs` | **Full selected journey.** Empty register, documented cost proposal, pending state, independent approval, CSRF rejection and valuation context; owning PHP shop browser run 47604278737 passed. |
| 5 | `admin/activate.php` | Newly invited staff; Super Admin creates invitation | `tests/staff-browser.mjs` | **Full selected journey.** Valid activation, sign-in, replay, CSRF and invalid/expired-token error form; Staff Activity run 47602730042 passed. |
| 6 | `admin/activity.php` | Assigned staff / Branch Manager | `tests/activity-browser.mjs`, `tests/mvp-staff-accessibility.mjs`, Phase 3 screen sweep | **Partial-to-full selected.** Role-scoped activity and mobile/no-JS route evidence; long-history scrolling and human AT remain open. |
| 7 | `admin/audit-history.php` | Super Admin and assigned Branch Manager; Viewer denied | `tests/admin-audit-history-browser.mjs` | **Full selected journey.** Search/filter, branch scope, private-data omission, mobile and Viewer denial. |
| 8 | `admin/branches.php` | Super Admin; Branch Manager scope limits | `tests/branch-management-browser.mjs`, `tests/staff-browser.mjs` | **Full selected journey.** Create/update, validation, stale writes, deactivate/reactivate and role boundaries. |
| 9 | `admin/cash-exceptions.php` | Front Desk / authorized manager | `tests/payment-browser.mjs` | **Full selected journey.** Pending request, independent approval and rejection, stale/unknown decision-key HTTP 409, empty queue and unchanged issued bill; PHP shop browser run 47604278737 passed. |
| 10 | `admin/cash.php` | Front Desk / Cashier; manager oversight | `tests/payment-browser.mjs`, `tests/cod-delivery-browser.mjs`, `tests/reports-browser.mjs` | **Full selected journey.** Payment, cash, pickup/COD and mobile report context; remaining exceptional financial states are separately listed below. |
| 11 | `admin/customer-interactions.php` | Branch Manager, Technician; customer side at `track.php` | `tests/customer-interactions-browser.mjs`, `tests/public-browser.mjs` | **Full selected journey.** Requests/replies, manager decisions, technician replies, withdrawal, safe rendering and responsive states. |
| 12 | `admin/dashboard.php` | Super Admin / authorized staff landing | `tests/mvp-overview-browser.mjs`, `tests/consoles-browser.mjs` | **Full selected journey.** Role-specific overview and console paths, mobile layout and scoped actions. |
| 13 | `admin/deliveries.php` | Branch Manager, Courier, Front Desk/Cashier | `tests/cod-delivery-browser.mjs`, `tests/phase3-interaction-audit-browser.mjs` | **Full selected workflow; visual review partial.** COD, remittance, custody and map-cache failures. Map canvas/tile positioning still needs a visual map-specific review. |
| 14 | `admin/device.php` | Branch Manager and Technician | `tests/quotes-browser.mjs`, `tests/device-handovers-browser.mjs`, workspace drawer audit | **Full selected journey.** Repair/quote/device context and handover; drawer focus/network behavior is separately verified. |
| 15 | `admin/forgot_password.php` | Unauthenticated staff account holder | `tests/password-reset-throttle-browser.mjs` | **Full selected security journey.** Generic response and rate-limit behavior; manual form/AT review remains open. |
| 16 | `admin/intake_create.php` | Front Desk / intake staff | `tests/ticket-issuance-browser.mjs`, `tests/consoles-browser.mjs` | **Full selected journey.** No-JS intake, customer/device steps, responsive forms and review. |
| 17 | `admin/intake_evidence.php` | Authorized assigned-branch staff | `tests/intake-receipt-browser.mjs`, `tests/ticket-issuance-browser.mjs` | **Full selected evidence states.** Authorized private preview, missing/unavailable file, wrong scope and receipt paths. |
| 18 | `admin/intake_issue.php` | Front Desk / intake issuer | `tests/ticket-issuance-browser.mjs` | **Full selected journey with valid draft ID.** Real uploads, invalid-image cleanup, no-JS review/issue, mobile, stale/replay rejection and issued draft protection. |
| 19 | `admin/inventory.php` | Assigned Branch Manager | `tests/phase3-inventory-state-browser.mjs`, `tests/payment-browser.mjs` | **Full selected journey.** Populated and empty branch, verified shelf-count adjustment, quarantine disposition, stale stocktake trigger, no-JS forms and responsive measurements; PHP shop browser run 47604278737 passed. |
| 20 | `admin/learning.php` | Staff roles | `tests/phase3-screen-audit-browser.mjs`, `tests/reports-browser.mjs` | **Partial.** Six-width/no-JS route and staff navigation. Full learning-step keyboard/screen-reader walkthrough remains open. |
| 21 | `admin/locations.php` | Branch Manager | `tests/storage-locations-browser.mjs` | **Full selected journey; confirmed visual defect.** Create/list, invalid CSRF and mobile screenshots. Mobile cards lack visible field labels; see F3-RWD-001. |
| 22 | `admin/login.php` | All staff roles | `tests/login-regression.cjs` and all role-specific browser suites | **Full selected security journey.** Authentication, throttle, role landing and session boundaries. Dedicated manual keyboard/AT review remains open. |
| 23 | `admin/logout.php` | All authenticated staff | `tests/staff-browser.mjs`, `tests/workspace-browser.mjs` | **Full selected boundary.** GET rejected, POST requires valid CSRF and workspace logout is POST-based. Rendered failure-response visual review remains open. |
| 24 | `admin/mail_outbox.php` | Super Admin / platform oversight only | `tests/staff-browser.mjs` | **Full selected state walkthrough.** Empty and populated states, 320/390/1440 widths, keyboard focus on collapsed email disclosure, Branch Manager denial; one synthetic reset email is shown without expanding its private body. Staff run `47510474174` passed the Super Admin journey. |
| 25 | `admin/part_requests.php` | Technician creates; Branch Manager reviews; Viewer denied | `tests/repair-part-requests-browser.mjs` | **Full selected journey.** Create/review/acknowledge, CSRF, Viewer denial and populated table. 320/390 focus-scroll evidence; horizontal table discovery remains an improvement opportunity. |
| 26 | `admin/parts_transfers.php` | Origin and receiving Branch Managers | `tests/phase3-inventory-state-browser.mjs`, `tests/payment-browser.mjs` | **Full selected journey.** Empty queue, dispatch, in-transit, physical receipt, partial receipt/shortage, loss/recovery/valuation, CSRF and no-JS form; PHP shop browser run 47604278737 passed. |
| 27 | `admin/quote.php` | Technician prepares; Branch Manager records customer response | `tests/quotes-browser.mjs` | **Full selected journey with valid device ID.** Draft/revision, review/save, CSRF/replay, stale state, approval and technician start. |
| 28 | `admin/reports.php` | Super Admin, Branch Manager, Technician and Front Desk; Viewer/Courier denied | `tests/reports-browser.mjs`, `tests/demand-report-browser.mjs` | **Full selected journey.** Populated and empty periods, branch denial, paging, no-JS, mobile, role metrics and print PDF. Print layout defect is confirmed. |
| 29 | `admin/reset_password.php` | Unauthenticated staff account holder with one-time token | `tests/password-reset-throttle-browser.mjs`, `tests/password-reset-browser-fixture.php` | **Full selected security journey.** Valid success, expired token, consumed-token replay, malformed token and rate limiting; Staff Activity run 47602730042 passed. |
| 30 | `admin/staff.php` | Super Admin; constrained Branch Manager | `tests/staff-browser.mjs` | **Full selected journey.** Create, activate, edit, deactivate, stale/replay, CSRF and branch/role constraints. |
| 31 | `admin/staff_home.php` | All operational roles | `tests/workspace-browser.mjs`, `tests/consoles-browser.mjs`, `tests/mvp-staff-accessibility.mjs` | **Full selected journey.** Role dashboards, navigation, mobile, no-JS and selected accessibility checks. |
| 32 | `admin/stock_evidence.php` | Assigned Branch Manager only | `tests/phase3-screen-audit-browser.mjs`, `tests/staff-browser.mjs` | **Partial.** Missing-ID 404 and wrong-role boundary. A valid authorized evidence-download fixture and visual/download review remain open. |
| 33 | `admin/stocktaking.php` | Stocktake Branch Manager and independent Branch Manager | `tests/phase3-inventory-state-browser.mjs`, `tests/stocktaking.php` | **Full selected journey.** Empty history, open cycle, count all seeded SKUs, stale snapshot refusal, recount, pending and independent sign-off; PHP shop browser run 47604278737 passed. |
| 34 | `admin/ticket.php` | Front Desk / authorized assigned-branch staff | `tests/ticket-issuance-browser.mjs`, `tests/intake-receipt-browser.mjs` | **Full selected journey with valid issued ticket ID.** Receipt, evidence availability, tracking access and PDF print output tested. |
| 35 | `admin/transfers.php` | Branch Manager / assigned repair staff | `tests/device-handovers-browser.mjs`, Phase 3 screen sweep | **Full selected handover workflow; visual states partial.** Device custody handover and route rendering; all exception states still need screenshot reconciliation. |

## 3. State coverage reconciliation

| State class | Evidence now present | Remaining route-specific gaps |
|---|---|---|
| Empty | Reports with no recorded activity; no active branch; no assigned technician workload; empty/zero report metrics; empty Super Admin mail outbox; empty acquisition-cost register, inventory and parts-transfer queue; empty stocktake history. | No additional route-family empty state identified in the current selected matrix; remaining role/state combinations are not exhaustively enumerated. |
| Populated | Ticket receipt; quote revisions; payments; reports; audit history; locations; part requests; customer conversations; delivery workflows; populated Super Admin mail outbox; acquisition-cost proposals; inventory; stocktake lines; parts-transfer manifests. | New state screenshots were generated in PHP shop artifact 15968318647; a human visual review of these newest images remains to be recorded. |
| Validation/error | Invalid uploads, malformed intake data, CSRF rejection, quote validation, location duplicate/validation, staff forms, acquisition-cost and transfer CSRF, stale stocktake submission, cash-exception stale decision key and reset-token expiry. | Other rare server/database failure states remain route-specific follow-up work. |
| Stale/replay | Intake review expiry/replay; quote replay/stale version; branch/staff stale updates; stocktake snapshot refusal and recount; cash-exception expired/unknown form key; consumed password-reset token. | Stale monetary valuation and some exceptional transfer decision variants still need additional visual evidence. |
| Pending | Quote awaiting customer, part request OPEN/ACKNOWLEDGED, delivery/COD/remittance, acquisition-cost review, stocktake independent sign-off and transfer IN_TRANSIT. | Human visual review of the newly captured pending-state screenshots remains open. |
| Permission denied | Cross-role and direct-ID denials, Viewer restrictions, branch-scope negatives, private evidence 404 and outbox 403. | Valid Super Admin mail-outbox view and authorized stock-evidence download. |
| Unavailable evidence | Intake receipt with missing private file and restored evidence fixture. | Valid inventory evidence unavailable/download failure screenshot. |
| Offline/network | Drawer offline, timeout, malformed body and HTTP 401/403/404/429/500; map-cache same eight scenarios. | Other JS consumers (tracking, intake, reports) still need explicit offline/timeout/malformed/API error scenarios. |
| Rate limited | Password reset valid/expired/replay and authentication/session throttle browser suites. | No additional rate-limit UI state identified in the current selected route matrix. |
| No JavaScript | Public learning manual, public navigation, intake create/issue, staff route sweep, reports, storage locations and the inventory/acquisition-cost/stocktake/parts-transfer server-rendered forms. | Latest isolated empty-stocktake no-JS screenshot rerun is pending in PHP shop run 47604392758. |

## 4. Screenshot and print review

The current Phase 3 screenshot set was downloaded and visually inspected, including:
- Public home/tracking/estimate and customer-interaction states.
- Workspace role overviews and mobile navigation.
- Quote review at 390px.
- Populated storage-location cards at 320px.
- Part-request create/review/manager decision and populated list at 320px/390px.
- Intake issue review at mobile width and the issued-ticket receipt.

Visual findings confirmed by the review:
- Storage-location mobile cards render values without visible replacement field labels.
- The populated part-request table is 567px wide inside a 258px/328px scroll viewport. The keyboard-focused rightmost action is visible after automatic scrolling, but the initial viewport does not communicate the full table without horizontal movement.
- The Super Admin mail outbox was visually inspected in empty and populated mobile/desktop states. Its collapsed message summary remains visible after scrolling; the bottom dock does not overlap the content at the bottom scroll position (796px content bottom vs 832px dock top).
- Part-request action links use the gold text token on the light surface; see contrast measurement in the Phase 4 addendum.
- The success notice uses dark inherited text on a dark green background; see contrast measurement in the Phase 4 addendum.

### Print output

**Staff report PDF:** generated from a populated seven-row report, A4, three pages. Manual visual inspection confirmed the fixed sidebar and sticky header print on each page; the skip link, report filters and pager remain visible; status content and daily table rows split across pages; the third page is mostly blank apart from navigation and trailing report content. `css/reports.css` has no print media rules. **Confirmed print usability defect, P2.**

**Ticket receipt PDF:** generated from a valid issued synthetic ticket, A4, two pages. The receipt content is legible on a white background, no-print controls are hidden, and no private tracking code is printed when one has not been issued. Accessories and signed-terms metadata move to page two, leaving most of that page blank. **Improvement opportunity, P2; no privacy defect observed in this fixture.**

No print CSS or layout changes were made; they remain behind the Phase 7 approval gate.

### Artifact references from the exact browser checkpoint

- [Public, tracking, customer and responsive screen captures](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47509217486/artifacts/15928395525)
- [Quote, storage-location and role-workspace screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47509217486/artifacts/15927878441)
- [Populated part-request mobile and decision screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47509217549/artifacts/15927858588)
- [Intake issue, receipt and ticket print PDF](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47509217549/artifacts/15927779156)
- [Report screenshots and staff report print PDF](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47509217572/artifacts/15927319624)
- [Super Admin empty/populated outbox and staff-governance screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47510474174/artifacts/15928119946)

## 5. Keyboard and assistive-technology evidence

Automated keyboard/browser checks passed on the current checkpoint:
- Workspace drawer initial focus is inside; Tab and Shift+Tab do not escape; Escape and close-button actions restore focus.
- Report chart disclosure controls open/close with keyboard; report filters show focus indication.
- Public customer path checks skip link, input names/help, 44px targets, reduced motion and responsive widths.
- Part-request rightmost action receives keyboard focus and is scrolled into its horizontal viewport at 320px and 390px.
- No-JavaScript fallbacks remain visible on the tested public learning, intake, reports and workspace screens.

These are automated Playwright keyboard checks, not a human-operated keyboard-only certification. **No human screen-reader/assistive-technology session has been performed.** NVDA/Firefox or NVDA/Chrome and VoiceOver/Safari review remains an explicit owner/QA task. No WCAG 2.2 AA conformance claim is made.

## 6. Phase 3 decision

The 35-route inventory is now reconciled to browser suites, role evidence and gaps. The valid-ID intake/quote/ticket detail paths are rerun; screenshots and both print PDFs have been visually inspected; major empty/populated/error/stale categories are mapped.

**Phase 3 remains OPEN** because several role-specific visual journeys remain partial, human keyboard-only and assistive-technology review is outstanding, and the report-print defect plus mobile-label/contrast findings require owner prioritization.

No GUI redesign, dependency, framework, business workflow, merge or deployment change is authorized. Phase 7 approval remains mandatory.


## 7. 2026-12-06 follow-up — expanded inventory and stock UI state walkthroughs

A dedicated Playwright suite, `tests/phase3-inventory-state-browser.mjs`, has been added to the existing PHP shop workflow. It uses only the workflow's disposable synthetic fixture and exercises the following positive role journeys:

| Route | Actor | Added rendered states and interactions |
|---|---|---|
| `admin/inventory.php` | Origin Branch Manager and receiving Branch Manager | Populated origin stock; empty destination branch; verified one-unit count adjustment used to invalidate a previously captured stocktake baseline |
| `admin/acquisition_costs.php` | Origin Branch Manager and a different assigned Branch Manager | Empty destination register; propose a documented supplier cost; pending review; independent approval; forged CSRF rejection |
| `admin/stocktaking.php` | Origin Branch Manager and independent Branch Manager | Empty history; open cycle; count every seeded SKU; force a subsequent inventory movement; visible stale-count warning and refused submission; recount against current baseline; pending state; independent sign-off |
| `admin/parts_transfers.php` | Origin and receiving Branch Managers | Empty destination manifest queue; dispatch manifest; IN_TRANSIT state; receiving manager records physical receipt; RECEIVED state; invalid CSRF rejection |

The suite captures 320, 390 and 1440 px screenshots, asserts no document-level overflow at 320/390/768/1440 px, and revisits all four server-rendered workflows with JavaScript disabled to confirm the main heading and POST forms remain available.

**CI status at time of this addendum:** the new PHP shop workflow run is in progress. The added walkthrough is not counted as passed until its owning workflow completes successfully and its logs show the final `PHASE3_INVENTORY_STATE_AUDIT` record.

### Revised route-matrix disposition, conditional on green CI

- Acquisition costs: advances from screen-only/partial to a populated propose → independent pending review → approval journey, plus empty and CSRF-error states.
- Inventory: advances from screen-only/partial to a populated read and verified count mutation used to exercise stale stocktake detection, plus an empty receiving-branch state.
- Stocktaking: advances from screen-only/partial to open → full count → stale rejection → recount → independent sign-off, plus empty history.
- Parts transfers: advances from screen-only/partial to empty queue → dispatch → in-transit → physical receipt, plus invalid-CSRF rejection.

This does not complete every conceivable state. Inventory quarantine disposition and pending count-approval dialogs, parts-transfer loss/recovery and stale monetary valuation states, and cash-exception rejection/stale states still need their own rendered assertions if not already exercised by their owning browser suites. Existing service/PHP tests are not substituted for a rendered walkthrough.

## 8. Human keyboard and assistive-technology gate

The test environment can simulate keyboard input and inspect DOM accessibility metadata, but it does not provide a human-operated screen-reader session. A dedicated handoff checklist is now committed at:

`docs/gui-audit-phase-3-human-keyboard-at-checklist-2026-12-06.md`

It specifies desktop NVDA and mobile VoiceOver route sets, manual keyboard sequences, landmarks/headings/form/error/table/dialog/live-region checks, environment recording and exit criteria.

**Manual keyboard-only and assistive-technology checks remain NOT PERFORMED.** Do not claim completion or WCAG 2.2 AA conformance until a human tester records the required environment-specific evidence. This remains a Phase 3/Phase 4 owner QA blocker.


## 9. Password reset state coverage expansion — 2026-12-06

Added `tests/password-reset-browser-fixture.php` and expanded `tests/password-reset-throttle-browser.mjs` to seed and render the following synthetic one-time-token states:

- Valid token: successful password update; form disappears and a status message is announced.
- Consumed token replay: safe invalid/expired response; no second password update.
- Expired token: visible alert and recoverable form; password fields remain available.
- Existing malformed token case remains covered.
- The owning Staff Activity workflow now publishes success/expired screenshots as a short-lived CI artifact.

The browser job must pass on the latest code checkpoint before these new states are marked verified. This test changes only disposable synthetic credentials in the isolated CI database. It does not use production accounts or tokens.


## 10. Financial exception rendered rejection and stale-key states — 2026-12-06

Extended `tests/payment-browser.mjs` to submit a second synthetic unpaid-bill void request against the replacement bill and then exercise the independent checker rejection path:

- Request is shown in the pending exception queue.
- An unknown/expired decision form key with a valid session CSRF token returns HTTP 409 and the explicit recovery message; no financial decision is executed.
- The independent Branch Manager rejects the request with a reason.
- The rendered status confirms rejection and no financial change.
- The pending queue returns to its empty state.
- The replacement bill remains ISSUED after rejection.

This is a new browser-test change. Its owning PHP shop workflow must pass before marking the rejection/stale-state journey verified.


## 11. Verified Phase 3 state checkpoint — 2026-12-06

The PHP shop workflow **47604278737** completed successfully on commit `38cee8d3713e5aff9f4c88d4ee052b25e8c3c3ef`. Its logs contain:

```text
PHASE3_INVENTORY_STATE_AUDIT {
  acquisitionCost: { proposal: "PENDING", independentDecision: "APPROVED", emptyBranch: true, invalidCsrf: 403 },
  inventory: { populated: true, emptyReceivingBranch: true, staleSnapshotDetected: true },
  stocktaking: { completeCounts: 2, staleRejected: true, independentlySigned: true },
  partsTransfer: { emptyReceivingBranch: true, dispatched: "IN_TRANSIT", received: "RECEIVED", invalidCsrf: 403 }
}
PASS: Phase 3 acquisition-cost, inventory, stocktaking and parts-transfer empty/populated/stale/error workflows.
```

The same PHP shop browser run completed the expanded payment browser suite, including the new cash-exception rejection/stale-key journey, before the Phase 3 state audit passed.

Additional evidence:
- [Phase 3 inventory, acquisition-cost, stocktaking and transfer screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47604278737/artifacts/15968318647)
- [Bill void/reissue and cash-exception screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47604278737/artifacts/15968338849)
- [Password reset success/expired-state screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47602730042/artifacts/15967916350)
- [Activation and staff-governance screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47602730042/artifacts/15967423442)

The follow-up PHP shop run `47604392758` completed successfully on commit `aae8845a6e7deeffcb1938edc39ae319d7753b77`. It adds the isolated empty-branch stocktaking no-JavaScript check and screenshot; the full four-route no-JS assertions passed. Its state summary again records the acquisition-cost, inventory, stocktaking and parts-transfer PASS result. Required Integrity CI run `47604610763` for the documentation checkpoint was in progress when this update was prepared; the previous completed Required Integrity CI run `47604129224` passed on commit `f1eeed97775e9658c479988dd56498aecdb0f4d2`.

**Screenshot boundary:** the existing public/workspace/quote/intake/report screenshots and the two print PDFs were visually inspected as recorded in Section 4. The newly generated 2026-12-06 state artifacts are available above, but a fresh human visual review of those new images remains outstanding; generation and automated assertions are not a substitute for opening each image.

**Human accessibility boundary:** the desktop/mobile keyboard and assistive-technology checklist remains unperformed by a human. See `docs/gui-audit-phase-3-human-keyboard-at-checklist-2026-12-06.md`.


Additional latest no-JavaScript and responsive artifacts:
- [Latest inventory/stocktaking/transfer state captures, including empty stocktake without JavaScript](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47604392758/artifacts/15968114127)
- [Latest bill and cash-exception screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47604392758/artifacts/15968234254)
- [Latest COD delivery screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47604392758/artifacts/15968815667)
- [Latest staff workspace screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47604392758/artifacts/15968209386)
