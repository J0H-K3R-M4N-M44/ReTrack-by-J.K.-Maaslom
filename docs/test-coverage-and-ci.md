# RepairTrack automated test coverage and CI evidence

## Always-on integrity gate

Workflow: [integrity-ci.yml](../.github/workflows/integrity-ci.yml)  
It runs on branch pushes, pull requests and manual dispatch without path filters. The gate has five blocking jobs:

1. Static/security/workflow contracts: PHP/JS/shell syntax, selected output-sink scan, route inventory, workflow failure propagation, synthetic fixture and role/auth contracts.
2. Fresh schema/constraints/rollback/audit: fresh disposable schema, InnoDB, FK/unique constraints, duplicate rejection, injected rollback and audit UPDATE/DELETE trigger checks.
3. Authentication/session/throttle security: disposable synthetic fixture, admin intake, limiter storage and session-cookie regressions.
4. Migration/idempotency/recovery: two representative legacy profiles, cancellation/locking, successful upgrade, rerun idempotency, interrupted unique-index recovery and preservation checks.
5. Synthetic backup/restore: full synthetic lifecycle, separate disposable restore database and private evidence directory, row/table/key-fact and SHA-256 comparisons.

Focused workflows add browser/service coverage for payment, staff activity/isolation, dashboard, quotes, reports, Apache webroot and other lifecycle surfaces. They are supplementary to the always-on gate and must be checked when relevant to changed files.

## Coverage map

| Area | Principal regression suites / evidence |
|---|---|
| Database schema, constraints, rollback, audit triggers | tests/database-integrity.php, tests/migrations.php, integrity-ci.yml |
| Backup and private evidence restore | tests/mvp-backup-restore.sh, integrity-ci.yml |
| Authentication, session, limiter | tests/admin-intake.php, limiter/session tests, security jobs |
| Role and branch boundaries | Role policy/service/browser tests; tests/staff-consoles.php; focused staff workflow |
| Repair lifecycle, quote, QA, handover | tests/quotes.php, lifecycle/service/browser suites and MVP workflow |
| Payments, pickup, corrections/refunds | tests/payment-pickup.php, tests/checkout-concurrency.php, payment browser workflow |
| COD and courier remittance | tests/cod-delivery.php and delivery browser/service workflow |
| Parts, stock, transfer and valuation | tests/stock-pilot.php, tests/stocktaking.php, tests/parts-transfer.php, tests/stock-valuation.php |
| Reports | tests/staff-reports.php, tests/reports-browser.mjs |
| Output sink regression | tests/security-output-sinks.mjs |
| Workflow safety contracts | tests/ci-workflow-contract.mjs |

This is a coverage map, not a claim that every possible role/method/resource combination is tested. Read the individual test source and workflow logs for exact assertions.

## Recorded exact-head CI evidence

- Source checkpoint: a915d3d94845c0c463b199cd360ce38e84363f0d
- [Integrity CI run 47351438402](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47351438402): all five jobs passed, including fresh schema, migration, auth/session/throttle and synthetic backup/restore.
- [Staff activity isolation run 47346217046](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47346217046): staff report reconciliation test passed in the unread-counts job.
- [MVP stabilization run 47337565785](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47337565785) and [staff activity isolation run 47337565835](https://github.com/J0H-K3R-M4N-Maaslom/actions/runs/47337565835): selected output-sink and browser/service regression jobs passed on the then-current source checkpoint 33260635de289cca352fc7904c9bd559f7d669db.

### Latest review checkpoint — 5 December 2026

- Working branch: `integrity-review-2026-12-04`.
- Report-browser test correction checkpoint: `e7d657f1bc0af182bd6d210449f0789a95274e89`; subsequent commits in this pass update documentation only. The GitHub connector did not return a push-triggered workflow run for this checkpoint; exact-head CI is therefore **not verified**.
- Integrity CI run [47379371261](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47379371261) passed all five jobs on parent checkpoint `1a1de5c08bc329f71fedec90470f8c8d9a8b87a1`.
- Report browser run [47366923023](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47366923023) failed on `6fe2ffc` at a stale expectation: rendered aggregate outstanding balance PHP 120.00 versus test expected PHP 90.00. The PHP fixture independently asserts aggregate PHP 120.00 and the corrected bill-specific balance PHP 30.00. The browser assertion was corrected to PHP 120.00 in commit `e7d657f1bc0af182bd6d210449f0789a95274e89`; a passing rerun on that correction has not been observed.

Evidence is commit-specific. Do not describe an earlier green run as validation of later changes unless the workflow ran on that exact SHA.

## CI limitations

- GitHub branch protection and required status checks are not enabled. CI executes but is not enforced as a merge blocker.
- No claim is made that every focused workflow has passed on every later commit. Recheck the exact candidate SHA before handover.
- Browser automation and synthetic fixtures do not replace human UAT, production testing or host/provider verification.
- CI uses synthetic addresses, credentials and evidence; never use real customer records or production backups.
- Screenshots/artifacts are diagnostic evidence and do not override failed test steps.
