# Reporting reconciliation review

Date: 4 December 2026  
Branch: `integrity-review-2026-12-04`  
Scope: automated report/source reconciliation only. No Windows, XAMPP, manual UAT, production access, or human sign-off dependency.

## Verified report behavior

### Staff operations and finance

- Staff reports use a single repeatable-read database snapshot for branch grants and report rows.
- Report periods are calendar days in `Asia/Manila`; SQL bounds are converted to UTC and use an inclusive start / exclusive next-midnight end.
- Branch filters are checked against active branch assignments; invalid, inactive, or unassigned selections fail closed rather than widening to all branches.
- Device operations counts are based on issued tickets and accountable branch. Multi-device tickets count devices, not parent tickets.
- Technician milestone counts use status transition events, excluding same-stage notes; current assigned workload is separate from historical milestone totals.
- Front-desk collections are explicitly **gross counter receipts**. They count payment rows once, in PHP, without joining device rows and multiplying multi-device bills.
- Current outstanding balances use the latest bill correction, subtract all receipts, and add recorded refunds. They are a current balance snapshot, not period revenue.
- The turnaround figure is explicitly labelled **average intake to return**. It uses issued-ticket time to customer handover time per device, includes intake before the selected report window, and excludes invalid negative timestamp pairs. It is not a repair-start-to-completion duration.

### Existing automated fixtures

`tests/staff-reports.php` covers multi-device bills, multiple partial payments, approved corrections and refunds, voided and draft bills, non-PHP bills, multiple branches, inactive/unassigned branches, technician reassignment, repeated testing, invalid date pairs, Philippine midnight/year boundaries, charts and pagination.

`tests/stock-valuation.php` covers evidence-backed PHP acquisition-cost valuations for approved transfer losses, quantity recovery revisions, independent approvals, immutable history, rounding, and zero inventory/payment side effects.

`tests/stocktaking.php`, `tests/stock-pilot.php`, and `tests/parts-transfer.php` cover physical stock counts, stock movement and reservation constraints, repair-part use/return, transfer receipts, and loss/recovery integrity. These are operational ledger tests, not a consolidated inventory movement report.

## Added regression

The staff-report fixture now independently sums the underlying branch-scoped PHP counter-payment rows and compares both amount and payment count with the report. It also independently recomputes a corrected bill's outstanding balance from its latest correction, original payment rows, and refund rows, and compares it with the report balance.

The fixture expects the corrected bill (PHP 80.00 latest corrected total, PHP 60.00 received, PHP 10.00 refunded) to have PHP 30.00 outstanding. The aggregate market-branch outstanding balance remains PHP 120.00. Gross counter receipts remain gross receipts; corrections and refunds do not masquerade as new counter payments.

## Confirmed reporting limitations (not silently filled with estimates)

1. **No consolidated inventory movement report.** The inventory desk shows current shelf state and latest movement ID; transaction history is maintained in the ledger and tested, but is not presented as a filterable movement report.
2. **No complete on-hand inventory asset valuation.** The parts catalog does not guarantee verified acquisition cost for every SKU. The existing valuation register is deliberately limited to approved transfer-loss exposure supported by supplier evidence. Quote selling price is not a purchase-cost substitute.
3. **No net counter-cash report.** Front-desk report labels collections as gross counter receipts and separately shows current outstanding balances. Refund rows do not identify a payment method that would safely support subtracting all refunds from counter cash. Do not call gross receipts net cash.
4. **No repair-start-to-completion duration metric.** The displayed elapsed-time metric is intake-to-handover, not active repair time. A future repair-duration metric needs explicit handling of pauses, customer approval waits, parts waits, reassignment, reopened work, and multiple repair sessions.

These are report-scope gaps, not proof of incorrect source ledgers. Any new metrics should be added only with a defined business meaning and a source-of-truth reconciliation fixture.

## Automated acceptance remaining

- Keep the staff-report reconciliation regression in CI and confirm the run passes on this commit.
- Add an explicit inventory movement report only if the project scope requires staff-facing movement history; derive it directly from `inventory_transactions`, retain branch isolation, and reconcile opening + movements = closing quantity per SKU.
- Add a complete on-hand valuation only after every included SKU has a current verified acquisition-cost basis and an explicit valuation method. Show unknown-cost quantity separately; never substitute quote prices.
- Keep the intake-to-return label and add repair-start duration only when its lifecycle semantics are approved and testable from recorded events.

No production changes, deployment, merge, or manual UAT was performed.

## Phase 3 report UI, role and accessibility verification — 4 December 2026

### Clarified financial label

The Front Desk KPI label is now **Gross counter receipts** rather than the ambiguous “Cash collected”. Its hint states that it counts recorded counter-cash payments on PHP bills, excludes refunds from the historical receipt total, and is not a signed drawer close. The underlying calculation is unchanged.

### Browser acceptance now enforced for the complete report matrix

The existing comprehensive `tests/reports-browser.mjs` suite was previously present but was not invoked by the demand-report workflow. It is now wired into `.github/workflows/demand-analytics-browser.yml` alongside the demand-category browser checks. The workflow creates only a disposable MySQL schema and synthetic users/transactions.

The expanded report browser suite verifies:

- Guest redirection; administrator/manager and technician/front-desk report navigation; Viewer, Courier and Intake Agent denial; no-branch state.
- Branch and period filters, all-assigned-branch behavior, invalid/inactive/unassigned branch denial, and preservation of filters through pagination.
- Report totals, current status/workload summaries, daily figures, empty states, 7/30/90-day selection, chart buckets and no-JavaScript pagination.
- Touch interaction with chart details, keyboard operation of chart details, visible keyboard focus, main landmark, single primary heading, labelled period filter, named daily-table region, table caption and scoped column headers.
- Responsive overflow at 1280, 1024, 768, 430, 390, 360 and 320 CSS pixels; mobile Front Desk and technician views; browser runtime errors.
- The Front Desk financial label must say “Gross counter receipts” and must not imply “Cash collected” or a signed cash-up.

This is automated browser evidence, not a human screen-reader or contrast audit. It does not establish WCAG conformance. The CSS defines a visible focus outline, and the browser suite exercises keyboard focus; manual assistive-technology review remains unverified and is not represented as passed.

### Inventory report boundary

No consolidated inventory movement report or complete on-hand asset valuation has been added. Current tests reconcile operational inventory source records and specific movement workflows, but the UI does not expose an opening-balance + movement = closing-balance report per branch/SKU. No approved EDP criterion currently authorizes adding that reporting feature. Record this as a known scope gap, not as completed reporting, and do not substitute an estimated value for unknown acquisition cost.

### Phase 3 disposition

Report calculation, access scope, navigation, filter/pagination behavior, empty states, responsive layout and report-page keyboard/semantic checks now have automated acceptance coverage in the branch CI workflow. Remaining limitations are the absent consolidated inventory report, no complete asset valuation, no net counter-cash report, no repair-start-to-completion metric, and no manual screen-reader/contrast assessment. Do not close #73 until the latest browser workflow passes and the broader operational-screen accessibility/responsive evidence is reconciled with the approved EDP requirements.

### Dashboard source reconciliation

The report regression now also loads the administrator dashboard from the same synthetic fixture and independently compares dashboard metrics and paged-list totals to source SQL:

- Active repairs against issued device rows in active assigned branches, excluding draft/completed/cancelled states.
- Active technician accounts against technicians sharing at least one active branch assignment.
- Pending intake KPI and draft-list total against branch-scoped draft tickets.
- Tickets issued today against UTC bounds derived from the current Asia/Manila calendar day.
- Workbench queue total against issued device rows in assigned active branches.
- Customer roster total against distinct customers with tickets in assigned active branches.
- Search pagination clamps oversized requested page numbers to the final page.

These assertions passed in the `unread-counts` job of Staff activity run [47365300656](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47365300656). The job also passed the existing staff-report calculations and migration checks. This is synthetic fixture evidence; it does not imply production dashboard data was accessed.

The report browser suite exposed and corrected several stale test assumptions: the legacy report redirect is the administrator-only `dashboard.php?tab=reports` route (tested with a Super Admin account); the administrator dashboard quick action is labelled “Platform reports”; Front Desk reaches Reports through the mobile More menu; and the Super Admin report intentionally includes all active branches, including an active branch not assigned to the Branch Manager fixture. The final fixture expectation now reflects that all-active-branch scope. The Front Desk browser expectation was also aligned to the existing PHP fixture's independently reconciled PHP 1,060.20 gross counter receipts across four payments (rather than an outdated PHP 1,000.20 / three-payment assertion).

The failed browser run [47366923023](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47366923023) then exposed one further stale test expectation: the page rendered the aggregate current outstanding balance as PHP 120.00, while `tests/reports-browser.mjs` expected PHP 90.00. The PHP fixture independently asserts the aggregate is PHP 120.00 and separately checks that the corrected bill itself has PHP 30.00 outstanding (PHP 80.00 corrected total − PHP 60.00 receipts + PHP 10.00 refund). The browser assertion was aligned to the aggregate PHP 120.00 in commit `e7d657f1bc0af182bd6d210449f0789a95274e89`. This is a test expectation correction supported by the source fixture, not a change to report calculations. The corrected browser run must pass before #73 can be closed.
