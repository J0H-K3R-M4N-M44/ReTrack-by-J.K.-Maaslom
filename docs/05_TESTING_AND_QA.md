# Testing, QA, UAT & Verification

> Consolidated documentation for **Testing, QA, UAT & Verification**. Individual legacy/phase-out files were merged here to eliminate clutter.

---

## Section: test-coverage-and-ci.md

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

---

## Section: ci-integrity-and-release-acceptance.md

# CI integrity and release acceptance

## Required automated checks

The `.github/workflows/integrity-ci.yml` workflow is the always-on gate. It runs on every branch push, every pull request, and manual dispatch; it deliberately has no path filter so a security or migration check cannot be skipped by changing a file outside a watched list.

The gate contains five blocking jobs:

1. **Static, security and workflow contracts**
   - PHP, JavaScript and shell syntax checks.
   - Production JavaScript/PHP-template output-sink scan and public/staff route inventory.
   - CI failure-propagation and synthetic-fixture contracts.
   - Canonical authorization and role compatibility checks.
2. **Fresh-schema, constraints, rollback and audit-trigger regression**
   - Installs `database/schema.sql` into a new disposable database.
   - Verifies InnoDB engines, foreign-key and unique constraints, duplicate rejection, rollback after an injected foreign-key failure, and audit UPDATE/DELETE trigger enforcement.
3. **Disposable authentication, session and throttle security regressions**
   - Seeds a runner-local synthetic demo fixture in a dedicated disposable database.
   - Runs admin-intake, limiter-storage and session-cookie security tests.
4. **Disposable migration regression**
   - Creates a disposable schema and tests two representative legacy profiles: a pre-workspace/pre-payment schema and a partially rolled-out schema missing QA, financial-exception and audit-trigger additions.
   - Verifies cancellation, runner locking, successful upgrade, idempotent reruns, recovery from an interrupted unique-index operation, and preservation of existing account, ticket, branch-assignment and audit data.
5. **Synthetic backup/restore regression**
   - Runs the full single-ticket lifecycle with generated fixture data and runner-local private evidence.
   - Restores SQL and evidence into a separate disposable schema/directory.
   - Compares table inventories, row counts, key financial/custody facts and private evidence hashes.

The existing focused workflows remain useful for their detailed browser and service regressions. They are supplementary, not substitutes for the always-on gate. Browser screenshots are diagnostic artifacts; artifact upload uses `if: always()` only so failed runs retain evidence. No test step is permitted to use `continue-on-error: true`.

## Workflow review decisions

- Keep the focused payment, staff, dashboard, report-browser and Apache webroot suites; they cover distinct application surfaces.
- Remove duplicate PHP syntax-only invocations where the same file is already linted in the same job.
- Enable both `quotes` and `public` entries in the dashboard workflow's existing matrix; the quotes branch previously existed in the script but was not selected by its one-item matrix.
- Add the active integrity-review branch to the report-browser workflow trigger; it previously listened only to a retired branch.
- Retain cleanup commands that ignore a process-kill error only inside EXIT traps. These are cleanup safeguards, not test assertions.
- A workflow's successful artifact-upload step does not override a failed test step. Test commands execute with fail-fast shell behavior.

## Synthetic fixture policy

CI databases are explicitly named `repairtrack_test_*`, `repairtrack_demo`, or another clearly isolated test schema. The demo seed refuses a different database and refuses non-empty core tables. Contact addresses use the reserved `example.test` domain. Browser fixtures, passwords, HMAC keys, screenshots and private evidence are generated in the ephemeral GitHub runner. CI must never import customer records, production backups, real credentials, or live evidence.

## Migration and rollback policy

RepairTrack migrations are forward-only additive/compatibility migrations; there is no general-purpose destructive `down` migration command. Do not improvise reverse SQL against a database containing operational history. The automated migration suite checks two distinct legacy profiles: an older pre-workspace/pre-payment schema and a partially rolled-out schema missing QA, financial-exception and audit-trigger additions. It verifies safe cancellation, runner locking, successful upgrade, idempotent reruns, recovery from a simulated interrupted unique-index operation, and preservation of existing account, ticket, branch-assignment and audit data.

For a release rollback, the accepted recovery path is restoration of a verified pre-release database backup and matching private evidence backup into an isolated recovery target, followed by validation before any production cutover. The CI restore rehearsal validates the backup/restore mechanism with synthetic data; it does not prove a real deployment's backup quality or authorize a production rollback. Any destructive schema change requires a separately reviewed recovery plan and a tested backup before release.

## Release acceptance criteria

A candidate release is acceptable for technical handover only when all of the following are true:

- The always-on integrity gate is green for the exact candidate commit, including static/security contracts, authentication/session/throttle regressions, disposable migration checks and backup/restore rehearsal.
- Every applicable focused workflow is green; no required job is skipped, cancelled, or marked non-blocking.
- PHP, JavaScript and shell syntax checks pass.
- Security output-sink and endpoint inventory checks pass.
- Authorization/role regression tests pass.
- Fresh schema installation passes with InnoDB, foreign-key and unique-key checks; injected FK failure leaves no partial parent rows.
- Migration status is clean after upgrade from each representative legacy profile; reruns are idempotent and preserve existing identities, branch grants, tickets and audit history.
- Audit UPDATE and DELETE attempts are rejected by database triggers, and the original event remains unchanged.
- Synthetic backup/restore succeeds, including exact private-evidence hashes.
- Payment, inventory, repair lifecycle, customer tracking, staff and reporting regressions relevant to the changed code pass.
- No test uses production/customer data or production credentials.
- The exact commit, workflow run URLs, known limitations and recovery plan are recorded.

A green CI run is not proof of production HTTPS/proxy configuration, host ACLs, installed malware scanner freshness, mail delivery, monitoring, production database grants, real backup integrity, or deployment readiness. Those remain environment-specific acceptance checks. No merge to the default branch, production migration, deployment, or production data access is authorized by this document.

## Repository administration still required

The current working branch has branch protection disabled and no required status checks configured. Repository settings must be configured manually to require the **RepairTrack required CI integrity gate** status checks before any future protected-branch merge. The GitHub connection available to this workflow can inspect branch protection but cannot enable it. Until that administrative setting is applied, the workflow runs automatically but GitHub does not enforce it as a merge blocker.

## Candidate checkpoint and remaining repository controls

Checkpoint reviewed on 2026-12-05 (Philippine time):

- Candidate branch: `integrity-review-2026-12-04`
- Candidate commit: `6fe2ffc00e9e9a0852c9dff0ae0677833dad4fa1`
- The always-on integrity gate passed all five jobs in [run 47366923067](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47366923067).
- The report-browser workflow on the same SHA failed in [run 47366923023](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47366923023): the browser assertion expected PHP 90.00 while the rendered report showed PHP 120.00. The demand-report desktop/mobile checks preceding it passed. This is an unresolved report-test discrepancy; it must be reconciled against the fixture and source ledger before the candidate can be described as having all focused checks green. It is not evidence by itself that the report calculation is wrong.
- These two runs are the runs currently verified for this exact candidate SHA. Do not infer that every focused workflow has passed on this SHA from earlier commits.

Repository controls not yet established:

- **Branch protection / required checks:** not enabled or enforced. The workflow runs, but a merge is not technically blocked by a failing check. Configure repository rules manually before any future merge.
- **Commit signing:** no verified signed-commit policy or enforcement is established. Do not claim commits are signed or signature-verified.
- **Action pinning:** workflow references currently use major-version action tags such as `actions/checkout@v4`, `actions/setup-node@v4` and `actions/upload-artifact@v4`, not immutable full commit SHAs. This is a supply-chain hardening item; upgrading or pinning must be reviewed against upstream action releases.
- **Historical branch review:** only the approved working branch was confirmed present in the branch search during this checkpoint. That does not establish that historical branches were reviewed for useful unmerged work or safely retired.
- **Dependency reproducibility:** the browser workflow installs `playwright-core@1.56.1` explicitly, while the workflow runtime is Node 22. A repository-wide lockfile/dependency inventory and complete supported-runtime policy have not yet been verified.

Phase 4 remains open. The five-job Integrity CI run [47379371261](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47379371261) passed on parent checkpoint `1a1de5c08bc329f71fedec90470f8c8d9a8b87a1`. The report-browser failure on `6fe2ffc` was traced to a stale expected aggregate balance (PHP 90.00) versus the fixture/rendered value (PHP 120.00); the assertion was corrected in `e7d657f1bc0af182bd6d210449f0789a95274e89`. No passing report-browser rerun or exact-head CI run has been observed for the later documentation/test commits. Branch protection, required checks, commit-signing enforcement, historical branch review and immutable action pinning remain outstanding. No merge or deployment is authorized. No merge or deployment is authorized by this checkpoint.

---

## Section: mvp-test-report.md

# RepairTrack MVP — customer-to-pickup test report

**Updated:** 30 November 2026. **Scope:** `MVP-Cross-Role-Browser-Evidence-2026-11-29` application and focused UI/browser regression. **Environment:** independent GitHub-hosted Ubuntu/Chrome runners, disposable `repairtrack_test_*` MySQL databases, fictional users/records and temporary private evidence. No customer or production data.

## Result and CI evidence

**All targeted CI workflows passed on application source checkpoint** `01e0068c36a89a935ba8a4a9573f9f9a42221984`. The latest full dashboard/public/branch/full-journey workflow and payment/pickup/COD workflow both passed on workflow checkpoint `b77f0e0764f4aaabb3f4dcc148a71b55419e2010`; these commits differ from the application source only in workflow/documentation files.

| Area | Verification | Outcome |
| --- | --- | --- |
| Dashboard, public tracking, quote and responsive workspace browser checks | [MVP dashboard/full-journey run 46350089072](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089072), checkpoint `b77f0e0` | PASS |
| Full single-ticket journey and disposable SQL/private-evidence restore | Same run, `single-ticket-journey` | PASS |
| Payment, billing, pickup, stock and checkout concurrency regressions | [PHP shop workflow run 46350089086](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089086), checkpoint `05af443` | PASS |
| Staff navigation, activity inbox, unread counts, intake/issuance, migrations and reports | [Staff activity run 46348825204](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46348825204), current branch before the final traceability-only commits | PASS |

## Single-ticket end-to-end acceptance (service layer)

`tests/mvp-single-ticket-journey.php` exercises **one fictional ticket** across module boundaries:

1. Manager creates a draft and cannot issue without the signed acknowledgment. Issuance persists condition evidence and checklist records.
2. Staff shares a private short tracking code secured by the customer contact PIN. The receipt number and an incorrect PIN cannot open the portal.
3. Manager assigns a technician. A branch viewer can read, but cannot modify, device progress. Repair start without an approved quote is rejected.
4. Manager prepares and shares a revised estimate; the customer approves or declines through the public portal using the short Ticket Code and Portal PIN. Approval releases the estimate gate but does not start repair; technician progresses only after explicitly starting work. The expanded journey includes a customer SSD upgrade request, technician parts request, manager approval/resolution and updated estimate.
5. Customer tracking reflects the update without private technician notes.
6. Manager issues a final bill. Cashier cannot hand over before full settlement: PHP 150.00 partial payment leaves PHP 225.00 due, then final counter cash clears the balance.
7. Permitted handover closes the ticket, and the same private customer portal displays custody WITH_CUSTOMER. Intake gate records remain present.

The script is CLI-only and refuses any database except `repairtrack_test_journey`. CI initializes the disposable schema and synthetic image evidence. This test simulates a service-layer customer estimate decision; browser approval is independently exercised in the public tracking suite. It does **not** simulate card payment.

## Browser and regression boundaries

Existing regression suites also exercise escaped customer/quote content, stale/replayed submissions, CSRF and unauthorized operations, invalid intake evidence, no-JavaScript fallback, role/branch isolation, multi-device pickup readiness, paid-bill correction/refund controls, parts ledger and migration rehearsal. The overview browser checks 320/390/768/1440px and an injected, temporary dashboard query error.

The first newly scheduled public browser check timed out when a no-JavaScript user attempted to activate the animated **View repair** button. Removing the unnecessary 240ms entry animation from `css/public.css` made the tracking form stationary; the unchanged browser test passed in [run 44996054209](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996054209). Public tracking credentials and authorization were not changed.

## Latest branch browser evidence

- [Dashboard/public/branch/full-journey run 46350089072](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089072) passed all four jobs. Screenshots: [public browser dialogues](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089072/artifacts/15345533831), [branch management](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089072/artifacts/15345114579), [dashboard mobile](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089072/artifacts/15345951285).
- [Payment/pickup/COD run 46350089086](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089086) passed. Screenshots: [COD dialogues](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089086/artifacts/15345074699), [bill correction dialogues](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089086/artifacts/15345189528), [staff workspace](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089086/artifacts/15345039857).

## Additional accessibility and recovery verification

- **PASS:** [Run 44996725360](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996725360) with all four jobs green at `2821057e`. The public browser job now checks keyboard skip focus, correctly labelled tracking inputs, 44px interaction height, reduced motion, no-JavaScript support and 320–1440px overflow.
- **PASS:** [Staff/intake run 44996725335](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996725335) and [payment/pickup run 44996725374](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996725374), same application checkpoint.
- **PASS — first rehearsal:** [Run 44996590305](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996590305) restored 47 base tables with matching counts, PHP 375.00 cash ledger, closed ticket, customer custody, database-linked intake files and matching private-directory hashes.
- **PASS — latest current branch:** [Run 46349738402](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46349738402) passed all four MVP jobs at `05af44346f16a7b20b7429874e5841f4bec77013`; its restore rehearsal verified 56 tables with matching names/counts, a closed ticket, returned custody, PHP 3,025 payment ledger, DB-linked intake evidence and exact private-file hashes. This is a disposable CI rehearsal, not a Windows/XAMPP or production backup/restore.
- **PREPARED, NOT EXECUTED BY PEOPLE:** [Manual UAT checklist](mvp-uat-checklist.md) includes 34 role-specific acceptance cases with actual-result and approval fields.
- Scope and gaps: [Accessibility review](mvp-accessibility-review.md) · [Recovery rehearsal](mvp-recovery-rehearsal.md).

## Limitations and next safety gates

- A complete **one-ticket PHP service-layer journey** passed. The browser flows were independently tested, not as one continuous browser session switching between every staff/customer role.
- Not certified: production deployment or restore of an actual persistent installation, manual stakeholder acceptance, load testing, full accessibility audit, external integration or security penetration testing.
- Still excluded: persistent customer/technician chat beyond the existing request/comment workflow, payment gateways, SMS/email, GPS and partial-device repair ownership. COD delivery, collection and remittance are implemented and have their own current-branch PHP/Chrome regression.

**Next practical work:** run exact application source commit `01e0068c36a89a935ba8a4a9573f9f9a42221984` in the isolated Windows/XAMPP environment described in [the corrected handoff](mvp-windows-acceptance-handoff.md), execute UAT-01..34, complete screen-reader/keyboard/contrast review, and rehearse an authorized restore into a new schema and new private folders. No need to expand roles or partial branch transfers.

[Stabilization scope](mvp-stabilization.md) · [Test workflow](../.github/workflows/mvp-stabilization.yml) · [Single-ticket script](../tests/mvp-single-ticket-journey.php) · [Deferred optional PR #55](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/pull/55).

---

## Section: mvp-uat-checklist.md

# RepairTrack MVP — optional manual walkthrough checklist

**Prepared:** 22 November 2026. **Updated:** 4 December 2026. **Status:** Optional supplementary human review; no manual UAT gate is imposed for this student EDP project.

**Applies to:** the current source branch `integrity-review-2026-12-04`. This checklist is a reference for a future human walkthrough using fictional accounts in an isolated environment if people/time become available. It is not a release approval, deployment prerequisite or claim that real customers/staff have accepted the product. Automated CI remains the current verification path for code-level invariants; it does not prove production safety or human usability.

## Environment and evidence

If this optional walkthrough is ever performed, use the then-current reviewed source SHA in a new disposable PHP/MySQL environment with synthetic-only records. Do not assume a specific XAMPP version or use a production/hosted database. Keep private evidence folders outside the web document root and create fictional test accounts. Never enter real customer contacts, passwords, signatures or payment details. Record the exact SHA, PHP/MySQL versions, device/browser, date and tester role in the run log. The automated CI database/recovery workflow is separately documented in `docs/test-coverage-and-ci.md` and `docs/mvp-recovery-rehearsal.md`.

**Mark each scenario:** Not run / Pass / Fail / Blocked / Not applicable. Capture observed result, any error, screenshot *without secrets*, bug link, and retest date. "Pass" requires observing the actual result, not merely reading a CI result.

## Staff and customer acceptance cases

| ID | Role | Task and tester action | Expected outcome |
| --- | --- | --- | --- |
| UAT-01 | Administrator | Log in, open overview, use New intake, Review repairs and Cash desk | Correct destinations, live metrics or explicit unavailable state; no unrelated tab content |
| UAT-02 | Intake staff | Search an existing customer; attempt empty name/invalid contact; correct and save draft | Errors are specific and recoverable; customer is not silently duplicated |
| UAT-03 | Intake staff | Create a device draft; attempt issuance without signed terms, photo or checks; then provide fictional evidence | Bad issue rejected without partial ticket; complete issue shows receipt and a stored device |
| UAT-04 | Manager | Assign technician; attempt assignment outside branch or above configured active limit | Eligible assignment succeeds, ineligible assignment denied with an explanation |
| UAT-05 | Technician | Diagnose device and enter customer update plus separate internal note | Manager sees appropriate details; customer sees only customer-facing status and message |
| UAT-06 | Technician | Attempt IN_PROGRESS before quote approval | System rejects start and preserves previous status |
| UAT-07 | Manager / Customer | Prepare and share a fictional estimate. In a separate anonymous browser session, open the portal with its short Ticket Code and matching four-digit PIN; approve the current revision with a comment. Repeat with a second fictional ticket and decline the estimate. | Correct peso amount and revision are shown; approval/decline is recorded against the exact current revision with optional comment; wrong PIN, stale/expired revision and cross-ticket attempt are rejected; decision controls disappear after a final decision. Approval releases the estimate gate but does not start repair; decline does not cancel the ticket.
| UAT-08 | Technician | After approved quote, move through IN_PROGRESS, TESTING, READY_FOR_PICKUP | Allowed order and timestamp; customer timeline reflects visible stages |
| UAT-09 | Customer | Try receipt code as tracking secret, wrong PIN, then correct shared short code plus four-digit PIN | Invalid access rejected without leaking ticket details; valid code opens only that customer's repair |
| UAT-10 | Customer | Use tracking page, timeline, Close tracking, refresh and Back to public home | Readable device custody; no private notes, serial/contact or financial data leaks |
| UAT-11 | Cashier | Search by ticket code, open bill, record partial counter cash, attempt handover | Correct balance and receipt; handover blocked until fully paid |
| UAT-12 | Cashier | Collect remaining counter cash, confirm recipient and handover | Ticket closes, custody changes to customer, and portal shows returned device |
| UAT-13 | Manager / Cashier | Attempt a repeated receipt, stale form, second handover, and refund beyond amount due | No duplicate money or handover entries; understandable stale/denial message |
| UAT-14 | Courier / Manager | Use existing **whole-ticket** custody dispatch and receiving workflow on a fictional manifest | Custody and repair ownership are not confused; receiving staff cannot silently acquire billing rights |
| UAT-15 | Viewer / unrelated branch | Try direct deep links to customers, private evidence, quotes, bills and another branch's repair | Only authorized, scoped data visible; forbidden changes and direct links rejected |
| UAT-16 | Staff | Sign out and use browser Back to access a private view | Session is invalid and protected content is not reopened |
| UAT-17 | Customer / Staff | Re-run essential scenarios at 320, 390, 768 and 1440 CSS pixels, with and without JavaScript where supported | No page-level horizontal scrolling or hidden primary controls; key actions remain available |
| UAT-18 | Keyboard tester | Tab/Shift-Tab through tracking, login, quote and staff queue; activate buttons with Enter/Space | Visible focus, logical order, proper labels, no keyboard trap; skip link reaches main content |
| UAT-19 | Screen-reader tester | Navigate each page by landmarks/headings/labels; deliberately trigger validation errors | Status/error changes have meaningful announcements; descriptions and inputs are connected |
| UAT-20 | Staff | Disconnect database in an isolated test; revisit dashboard | Shows an unavailable state rather than misleading zero or a green connection indicator |
| UAT-21 | Manager / Intake staff | Prepare fictional open repairs with different last-update times; inspect Queue and then History | Queue places the oldest last update first and shows its Philippine-time timestamp; History remains newest-first; the order is an attention aid, not an ETA, SLA or automatic priority |
| UAT-22 | Staff | Open the repair queue at 320px and 390px; inspect several records and use an available row action | Each record becomes a readable labelled card; device, branch, technician, status, repair start, last update and action remain identifiable; no page-level or queue-level horizontal scrolling hides content |
| UAT-23 | Manager | Open technician assignment options with fictional technicians below capacity, at capacity and already assigned to the current device; include active repairs waiting for a customer, parts or pickup | Options show active workload and remaining slots; full technicians are unavailable for new assignments, the current technician remains selectable for a no-op, and server-side capacity validation still rejects an over-capacity assignment |
| UAT-24 | Customer / Staff | Open fictional public tracking records in AWAITING_CUSTOMER_APPROVAL and AWAITING_PARTS; test customer approval/decline through the short-code/PIN portal, a configured branch phone and a branch without a phone | The two stages and next steps are clearly different; customer may approve/decline only the current shared estimate through the authenticated portal; approval does not start repair and decline does not cancel it; the customer is told to contact the branch for parts questions; no supplier tracking or ETA is implied; phone is tap-to-call when configured and fallback is explicit otherwise |
| UAT-25 | Customer | Use public tracking navigation at 320px and 390px with touch and keyboard | Navigation stays in one horizontally scrollable row; every destination remains reachable, targets are at least 44px high, and the page itself does not overflow horizontally |
| UAT-26 | Manager | Select the Linen theme and open the status board at 320px, 390px, 768px and 1440px | Lane and card surfaces use the selected theme's panel/soft colors with readable primary, secondary and border contrast; all status cards remain visible without page-level horizontal overflow |
| UAT-27 | Staff | At 320×568 and 360×900, use the fixed dock and open More; scroll to the bottom of a long workspace page | Four dock targets remain visible and at least 44px high; page content ends above the dock; the More panel stays above it; Escape closes More and returns keyboard focus to the menu trigger |
| UAT-28 | Cashier / Manager | Search a fictional bill and inspect Repair history and Cash desk results at 320px, 390px, 768px and desktop | At phone widths, each record becomes a labelled card with matching field names and actions; at wider widths, table columns remain readable; history remains newest-first and no page-level horizontal overflow occurs |
| UAT-29 | Staff / Screen-reader tester | Navigate the Status board by headings and article names, then compare visual order at 320px and desktop | Board is announced as grouped by status; each lane is named by its status heading; every repair card is named by its device link; the spoken and visual order match |


| UAT-30 | All staff roles | Sign in separately as BRANCH_MANAGER, FRONT_DESK, TECHNICIAN, COURIER and VIEWER; open the default landing page. Also sign in as SUPER_ADMIN. | Each non-admin role opens its expected task-focused overview (Branch overview, Intake overview, My repair bench, Transfer overview, Cash desk overview, Branch snapshot). Admin retains the existing Operations overview. Role shell and theme remain consistent; no role sees another role's overview by using browser Back or a stale link. |
| UAT-31 | BRANCH_MANAGER / FRONT_DESK / TECHNICIAN / COURIER / VIEWER | Compare the overview counts and preview records to the same role's authorized queue, drafts, transfer or cash-desk page. Use synthetic records across two branches and at least two technicians. | Manager and Viewer figures stay within assigned branch scope; Technician counts only devices assigned to that account; FRONT_DESK draft total is personal to the signed-in account; Courier totals use assigned-branch transfers; FRONT_DESK cash-desk count is non-draft bills attached to issued repair tickets, not cash collected or total due. Viewer remains read-only and shows no private notes or customer contacts. |
| UAT-32 | Staff / Keyboard tester | Collapse the desktop side rail; move the pointer over icons, then Tab to each icon link. Inspect the accessible name with a screen reader. Press Escape while a label is open. Expand the rail and repeat. | Icon labels appear without changing link destinations or role access. Keyboard focus can reach every link and its accessible name remains meaningful. Escape dismisses the floating label. The native title fallback returns after dismissal, and no duplicate tooltip bubbles obstruct the page. On touch screens, no destination depends on hover. |
| UAT-33 | Staff / Keyboard and touch tester | On each overview, open at least two metric help tips using mouse, keyboard focus, click/tap and Escape; move focus/pointer away. Repeat at 320px and 390px and with one non-default theme. | Explanations match the metric's meaning and limitations. The tip opens through the input method used, stays within the viewport, closes on Escape or leaving its interaction area, and does not cover the metric value or primary action. Touch does not require hover. |
| UAT-34 | Staff | Switch between Ember, Tide and Linen themes and the available spacing preference while visiting all six role overviews; reload and navigate to queue, cash desk or transfer pages. | New overview cards, metric help, action links and icons follow the selected workspace tokens and spacing. Text, borders and focus indicators remain distinguishable. Existing shell layout and navigation remain the baseline; no independent redesign or horizontal page overflow appears. |

## Run log (copy per scenario)

| Field | Tester entry |
| --- | --- |
| Scenario ID / test date | |
| Role / browser / viewport / assistive technology | |
| Build SHA and disposable database revision | |
| Expected and actual outcome | |
| Result (Not run / Pass / Fail / Blocked) | |
| Evidence screenshot / issue ID (redacted) | |
| Retest result and approver | |

## Decision gate

This optional checklist may be used to collect human observations. It does not establish a release gate or override the automated security, financial, inventory and database acceptance criteria. Record results honestly; do not mark scenarios passed without execution.

**Setup reference:** [cross-platform setup and recovery notes](mvp-windows-acceptance-handoff.md) (legacy filename). The result cells are intentionally blank. This checklist contains 34 optional scenarios; do not mark any as passed until a human tester executes them. Estimate-decision cases reflect the customer-controlled portal workflow.

**Automated evidence:** [test coverage and CI](test-coverage-and-ci.md); [recovery rehearsal](mvp-recovery-rehearsal.md). CI results are evidence for the tests they actually execute, not human UAT sign-off or production certification. Defer optional partial-device branch transfers unless explicitly added to the approved EDP scope.

---

## Section: mvp-stabilization.md

# RepairTrack — MVP stabilization decision and first fix

**Date:** 22 November 2026. **Branch:** MVP-Stabilization, based directly on main.
This is an academic project stabilization checkpoint, not a production release.

## Decision: stop expanding partial-device transfers for the MVP

**One repair ticket has one accountable repair branch.** A whole-ticket repair
transfer may be accepted by an authorized manager when all devices are physically
received and the existing repair/stock/bill guards permit reassignment. Actual
physical custody is recorded independently and does not grant repair rights.

Partial-device branch ownership, independent sibling billing and cross-branch
quote/stock authorization are **optional and deferred**. Draft PR #55 is preserved
as test-backed future research, not merged or deployed. Keep its custom
repair_scope_mode feature flag and additive schema out of this MVP branch.

## First deliverable: operational dashboard UX

The previous administrator overview displayed a prominent "Under construction"
marker despite functional PHP queues and metrics. This milestone replaces that
misleading warning with functional New intake, Review repairs and Cash desk
shortcuts, improves keyboard focus and touch-target sizing, and labels a device
queue accurately rather than claiming it is a complete audit-event feed.

A genuinely failed dashboard query now uses an amber/unavailable indicator in
both the header and sidebar, with metric counts displayed as unavailable rather
than falsely reporting zero. The original server-side authorization and query
logic remain intact.

The disposable-MySQL Chrome test validates the dashboard, real links, error
state, no-JavaScript fallback, tab isolation and 320/390/768/1440px layouts.
Workflow: .github/workflows/mvp-stabilization.yml.

## Verified customer-to-pickup regression round

[Full test report](mvp-test-report.md) documents a complete single-ticket PHP lifecycle and
independent, real-browser tests for quote decisions, private customer tracking and dashboard
navigation. All four targeted jobs passed in [run 44996054209](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996054209).
The broader [payment/checkout](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996050302)
and [intake/staff](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996050309)
regressions also passed against the tested application commit.

A mobile tracking animation was removed after the original public browser suite could not
reliably activate **View repair** with JavaScript disabled. The rerun passed without changing
the tracking code/PIN rules. A one-ticket *browser* journey across every role remains separate
from the verified single-ticket *service-layer* test.

## Second checkpoint: accessibility, UAT planning and isolated recovery

- [Verified accessibility smoke test](mvp-accessibility-review.md): keyboard skip focus, input names/help, 44px customer targets, reduced motion, no-JavaScript interaction and small screens passed in [CI 44996725360](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996725360). A full staff screen-reader/contrast audit is **not done**.
- [Twenty-scenario manual user-acceptance checklist](mvp-uat-checklist.md) prepared for real testers; **no human sign-off claimed**.
- [Disposable SQL + evidence recovery rehearsal](mvp-recovery-rehearsal.md) passed in [CI 44996590305](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996590305), including 47 database tables and hashed private files in the first rehearsal. The latest branch-head CI run 45591077274 verified 48 base tables and matching counts. **No production restore performed.** **No production restore performed.**
- Broader [intake/staff](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996725335) and [payment/pickup](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996725374) suites also passed at the latest tested application checkpoint.

## Staff navigation refinement and local acceptance handoff

The current dashboard/public/quote browser suite passed in [run 46137314701](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46137314701). Payment/pickup and staff activity/inbox/issuance/migration workflows passed in [run 46137737915](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46137737915) and [run 46137737970](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46137737970), at application/test commit `eb6c3e88539786ea0bad5d80c5acf4c6515a7aa7`. These include mobile More-menu keyboard focus restoration and cashier/history/status-board browser coverage. See the [test report](mvp-test-report.md) and [corrected Windows/XAMPP handoff](mvp-windows-acceptance-handoff.md). Neither human UAT nor a local Windows restore has occurred.

## Practical MVP completion checklist

1. Verify mainline login, intake/issuance, technician workflow, public tracking,
   customer privacy, cashier/pickup and whole-ticket transfers in disposable tests.
2. Fix confirmed UX defects, including error feedback, mobile overflow, empty
   states, accessibility labels and keyboard interaction. Avoid large redesigns.
3. Prepare staff/customer user acceptance test cases with fictional data and
   explicit expected results.
4. Run backup **and restore** rehearsals (database and private evidence files).
5. Audit permission boundaries, existing schema migration readiness and test
   coverage, but do not invent more roles, payment rails, or approvals.
6. Update the final academic documentation with screenshots, diagrams and
   limitations. Promote only focused, green commits after review.

## Deliberately not in this stabilization milestone

No changes to PHP authorization, SQL schema, payments, customer PIN, inventory
ledger, physical custody, external mail, live location, or production deployment.
This branch does not contain PR #55's optional migration or restrict-only feature.

**Source of truth:** current mainline code and verified CI results. Never rely
on historical demo pages as evidence that an integration exists.

---

## Section: end-to-end-repair-lifecycle-integrity-2026-12-04.md

# End-to-end repair lifecycle integrity — 4 December 2026

**Issue:** [#69](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/issues/69)  
**Review branch:** `integrity-review-2026-12-04`  
**Scope:** deterministic service and browser regression using disposable databases and synthetic records. No production data or deployment was used.

## Lifecycle integrity map

| Stage | Current implementation / automated evidence | Integrity boundary and remaining work |
| --- | --- | --- |
| Intake and ticket issuance | `tests/mvp-single-ticket-journey.php`, `tests/ticket-issuance.php`, intake browser suites | Draft version, branch assignment, required checklist/terms/signature, private photo and signed-form evidence, unique ticket/device references, transactional issue and audit gates are exercised. Expand direct POST cross-branch and inactive-account negatives. |
| Customer tracking | Single-ticket journey, public tracking tests and browser suites | Receipt reference alone does not grant access; private tracking code plus PIN required; invalid PIN and private technician-note leakage tested. Predictable phone-suffix PIN and retention policy remain known product/security limitations. |
| Customer request and communication | Single-ticket journey and customer-interaction service/browser tests | Customer upgrade request, staff response, manager approval, status history and public/private separation exercised. External SMS/email delivery, retries, duplicate suppression and failure recovery are not implemented. |
| Technician assignment and diagnosis | Single-ticket journey, console and device browser tests | Assigned technician can diagnose and update progress; viewer cannot mutate; quote approval gates repair start. Expand technician absence/reassignment continuity and stale-assignment negative coverage. |
| Quote and customer approval | `tests/quotes.php`, single-ticket journey and quote browser tests | Exact money parsing, revisions, expiry, stale writes, rejection, approval and audit history tested. The journey exercises a manager-issued revised estimate following the customer-approved upgrade. |
| Parts request | `tests/repair-part-requests.php`, single-ticket journey | Technician request is explicitly a needs record, not a stock movement. Manager acknowledgement/resolution/decline, invalid quantities, wrong branch, stale revision and audit-failure rollback tested. Full reservation-to-issue-to-install-to-return linkage is separately tested and still requires lifecycle-level stitching. |
| Repair execution and QA | `tests/mvp-single-ticket-journey.php`, console and QA browser suites | Journey now exercises technician self-QA denial, independent QA failure, return to active repair, customer-visible rework status, repeat testing, independent QA pass, and retention of both QA decisions. |
| Billing and payments | Single-ticket journey, `tests/payment-pickup.php`, `tests/checkout-concurrency.php` | Manager bill issuance, partial payment, outstanding balance, prevention of unpaid/part-paid release, full settlement and payment concurrency/idempotency are tested. Extend the journey with refund/reversal and post-refund balance reconciliation. |
| Pickup and device release | Single-ticket journey, payment browser and handover tests | Payment clearance is required before handover; customer/authorized recipient, custody transition and ticket closure are recorded. Add more negative tests for mismatched authorized recipient and repeated handover submission at the HTTP boundary. |
| Device transfers | `tests/device-handovers.php`, transfer browser suites | Origin dispatch, destination-only courier visibility, receipt/missing discrepancy, resolution, customer custody visibility and independent whole-ticket repair-responsibility acceptance are covered. Branch closure and unavailable staff continuity are not covered. |
| COD delivery/remittance | `tests/cod-delivery.php`, COD browser suites | Delivery attempt, COD collection, bill payment, remittance custody, manager review, variance and duplicate linkage are separately tested. Daily cash-close/count procedure remains unresolved and is not invented by this review. |
| Cancellation / abandonment | Payment cancellation suites | Controlled cancellation and fee/refund rules have separate tests. Full device return evidence, parts reversal and long-term unclaimed property/abandonment disposition need a documented business policy and end-to-end fixture. |
| Warranty / repeat service | No complete warranty workflow identified in the reviewed endpoint inventory | Warranty claims, eligibility, covered parts/labor, repeat diagnosis, original repair accountability and audit chain remain a scope gap. Do not add a speculative warranty policy without approval. |
| Branch closure / staff absence | Branch management and session invalidation suites | Branch deactivation is guarded against active assignments/open tickets, and changed staff branch assignments invalidate sessions. Continuity/reassignment procedure for a temporarily absent technician or a closed branch still needs explicit workflow tests. |

## Current single-ticket journey

The deterministic service journey uses one fictional ticket and disposable database. It now verifies:

1. Intake draft, required confirmations, private evidence, ticket issuance and unique device record.
2. Private customer tracking code and PIN; receipt reference and wrong PIN are rejected.
3. Technician assignment, customer upgrade request, staff response and manager approval.
4. Viewer read-only boundary and technician diagnosis; repair cannot start before quote approval.
5. Technician parts request and manager acknowledgement/resolution without silently changing repair status.
6. Revised quote, customer-facing share, and explicit approval.
7. Technician testing, denial of technician self-approval, independent QA rejection, rework, repeat test and independent QA pass. Both QA outcomes must remain in history.
8. Manager bill issuance, partial payment, unpaid/part-paid pickup denial, final settlement, handover and closed-ticket/customer-custody state.
9. Private diagnostic notes remain absent from the public tracking response.

The test is CLI-only and refuses any database other than `repairtrack_test_journey`. It uses synthetic customer, ticket and evidence data.

## Remaining #69 acceptance work

- [ ] Add refund/reversal into the same single-ticket journey and assert the corrected outstanding balance, immutable payment history and customer handover restriction.
- [ ] Stitch parts reservation, stock issue, installation, return/reversal and final QA into one device lifecycle fixture, including exact inventory movement linkage.
- [ ] Add an HTTP-level duplicate handover replay and authorized-recipient mismatch test.
- [ ] Add an exception path for technician unavailability/reassignment and verify historical responsibility remains attributable.
- [ ] Add branch closure continuity tests for open tickets and in-transit devices; do not bypass the current deactivation safeguards.
- [ ] Define policy before implementing warranty, abandonment/unclaimed property, customer notification delivery/retry, or daily cash close.
- [ ] Run all relevant CI suites on the exact final commit and keep unresolved scope gaps visible in issue #69.

## Scope guard

This work is integrity verification for the student EDP project. It does not certify a production deployment, external mail/SMS delivery, live database grants, backup restoration in the hosting environment, or human UAT. No additional feature should be introduced solely to increase feature count.

---

## Section: mainline-integrity-review-2026-12-04.md

# Mainline integrity review — 4 December 2026

**Reviewed main SHA:** `685c55885f9271cf5f19312f5b43561405b953dc`  
**Review branch:** `integrity-review-2026-12-04`  
**Reference role branch:** `role-model-approved-2026-12-03` at `206c3e7f06d06eabed4d8b770c66628e8350ad9f`  
**Scope:** source, schema, migration, workflow and existing CI evidence inspection. No live database, deployment, or production operation was performed.

## Executive result

**Mainline is not yet verified against the approved role and financial-control model.** The latest main commit message describes a Front Desk consolidation and Super Admin / Branch Manager separation, but the inspected PHP and schema still implement the legacy role model. The working integration branch has selectively ported the canonical capability policy, compatibility migration and financial exception controls from the separate role-model history. The histories remain separate; do not bulk-merge or merge this draft PR into main until exact-head verification is complete.

Do not treat this review as a production acceptance certificate. The review branch now contains a non-enforcing canonical role/capability policy, additive compatibility schema, regression contracts, and a migration dependency sequencing repair. No existing controller or domain service has been switched to the new policy; the mainline runtime authorization behavior remains unchanged.

## Confirmed findings

### 1. Role-model implementation mismatch — critical

At reviewed main SHA:

- `database/schema.sql` defines only legacy role values: `ADMIN`, `MANAGER`, `INTAKE_AGENT`, `CASHIER`, `TECHNICIAN`, `COURIER`, and `VIEWER`.
- `app/auth.php` and service/controller checks still use literal legacy role names.
- `app/staff/repository.php` offers `MANAGER`, `CASHIER`, `TECHNICIAN`, `COURIER`, and `VIEWER`; it does not create canonical `BRANCH_MANAGER` or `FRONT_DESK` identities.
- `admin/staff_home.php` still has separate Intake Agent and Cashier role descriptions.
- `app/console/repository.php` still allows the old `INTAKE_AGENT` and `CASHIER` names in operational role checks.

The commit message's role consolidation is therefore not fully represented in the inspected schema, staff management, and service authorization.

### 2. Financial maker-checker workflow absent from main — critical

At reviewed main SHA, `app/payments/repository.php` still exposes direct legacy bill void and bill-change/refund functions. The repository does not contain the `repair_bill_exception_requests` migration/table or the corresponding persisted request/approval service found on the role-model branch.

This means a role rename alone would preserve direct privileged mutation paths. Refund, void, correction, discount and write-off must not be granted to a new role until an independent, same-branch approval workflow is the active controller-to-service path.

### 3. Role-model branch is useful but not merge-ready

The separate branch `role-model-approved-2026-12-03` contains:

- `app/authorization/policy.php` with canonical roles, legacy aliases and explicit capabilities.
- `database/migrations/role_model_compatibility.sql` and role-aware fresh schema.
- A documented role/capability matrix.
- Persisted financial exception request/approval implementation and disposable-MySQL regression coverage.
- Branch-specific stock shelf and stocktake authorization work.

However, the policy file itself documents that it is not a universal authorization layer. The branch's own authorization inventory explicitly leaves several service families incomplete, including transfer, loss, recovery, valuation, acquisition-cost, evidence, reporting/audit and staff governance paths. The branch is not an integrated replacement for main.

### 4. Existing role-branch browser CI failure — confirmed

GitHub Actions run [47104978657](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47104978657) on role-branch SHA `206c3e7f06d06eabed4d8b770c66628e8350ad9f`:

- Disposable MySQL preparation succeeded.
- PHP payment/pickup and migration regression step succeeded.
- Chrome workflow failed during the cross-branch transfer/evidence journey.
- The earlier server-log failure came from a browser fixture using the legacy Admin/Super Admin identity for an operational transfer/valuation view. The fixture was corrected to use explicitly assigned Branch Managers; unauthorized financial-loss history now returns a generic unavailable response.
- Related transfer route/service gates still contain legacy `ADMIN` / `MANAGER` checks. This is an authorization integration/test-fixture mismatch, not evidence that Super Admin should be granted the operation.

This is now corrected in the service and disposable regression fixtures without weakening the authorization boundary.

### 5. Mainline CI evidence gap

No GitHub Actions run was returned for reviewed main SHA `685c55885f9271cf5f19312f5b43561405b953dc` in the inspected run lookup. Earlier passing CI runs documented in requirements files belong to other commits and do not prove this main SHA.

### 6. Positive source observations

- `app/auth.php` uses strict-mode, cookie-only sessions; HttpOnly and SameSite=Lax cookies; session ID regeneration on successful login; inactivity expiry; active-account revalidation; and a credential fingerprint to invalidate sessions after password/email changes.
- `.htaccess` disables directory listings and denies direct access to internal source, configuration, database, docs, tests, tools, storage and common secret/backup file types.
- `config/config.example.php` documents private evidence storage outside the web root and a private HMAC key.
- Public tracking uses an explicit customer-safe column list and requires PIN verification for short-code access.

These are positive source observations only; they do not replace host-level verification of HTTPS, Apache configuration, filesystem permissions, MySQL settings, rate limits, backup/restore and actual deployment configuration.

### 7. Session lifetime documentation mismatch — medium

`app/auth.php` currently expires staff sessions after 30 minutes and refreshes `last_activity` on every request. The workflow blueprint describes a 60-minute meaningful-inactivity timeout and explicitly excludes background polling from extending a session. This discrepancy needs a focused session-policy change and tests; do not change the timeout or polling behavior as part of the role/schema foundation.

### 8. Migration dependency sequencing defect — confirmed by CI

The first exact-branch run exposed an existing migration-runner defect: it snapshots the pending migration list once. When `customer_interactions.sql` creates the interaction tables, the dependent `customer_request_categories.sql` becomes pending only afterward, so the same run stops with an incomplete-upgrade error. The role foundation itself was reported ready and the policy contract passed. The runner is being changed to re-evaluate pending migrations after each file and stop if a selected migration fails to resolve its own condition. The existing disposable migration suite asserts the category column after upgrade, so this repair is covered by the same test.

### 9. Stale legacy Front Desk test expectation — confirmed and aligned

The existing workspace service and navigation already allow both `INTAKE_AGENT` and `CASHIER` to open intake and cash workflows, consistent with the approved Front Desk permission merge. `tests/staff-workspace.php` still asserted that Intake Agent must be denied the cash desk. That stale assertion caused a separate CI failure after the migration runner was repaired. The regression now asserts the approved combined Front Desk capability while keeping the two user identities separate. This does not merge accounts or change historical actor IDs.

### 10. Front Desk repair-queue overreach and fail-open role fallback — corrected on the integration branch

The existing `consoleView()` used a broad default view list, so a Cashier identity could open repair queue/board/history views. The approved Front Desk role must not inherit repair-queue management. The integration branch now limits legacy Intake Agent and Cashier identities to overview, drafts and cash views, keeps their shared intake/cash permissions, and sends unknown or not-yet-integrated canonical roles to the overview only. Regression checks cover Cashier and Intake Agent queue denial plus Super Admin/unknown-role fail-closed behavior. This is a narrow workspace boundary; other controllers and direct service methods still require the full capability migration.

### 11. Billing service capability integration — first domain slice

`app/payments/repository.php` now loads the canonical role policy and checks explicit capabilities for billing access, final-bill issuance, counter payment recording and counter pickup completion. Legacy aliases are normalized by the policy, so `MANAGER` maps to Branch Manager and `INTAKE_AGENT`/`CASHIER` map to Front Desk without rewriting account rows. This closes an important role-only gap: Super Admin (`ADMIN`) no longer inherits branch cash-desk access or bill-issuance capability, while Branch Manager can issue a bill but cannot collect counter payment or complete pickup; Front Desk can collect payment and complete pickup but cannot issue final bills.

Existing branch-assignment SQL remains mandatory for every bill/ticket read and write; the new capability checks do not grant cross-branch access. Disposable payment/pickup regression now includes explicit capability assertions for legacy and canonical role behavior.

**Deliberately not migrated in this slice:** bill voids, corrections, refunds and financial exception approval. Those paths need the complete maker-checker design and must not be casually mapped to a role-only permission. The policy matrix currently needs explicit approved capabilities for these actions before they can be migrated safely. The same applies to quote review/customer decision flows and the inventory valuation approver path.

### 12. Quote service capability integration and Front Desk data minimization

`app/quotes/repository.php` now uses the canonical policy for quote preparation/review and customer communication. Technician and Branch Manager retain the capabilities assigned in the approved matrix; Front Desk identities can record customer quote decisions but cannot prepare or share technician estimates; Super Admin receives neither branch quote capability by default.

To avoid reopening the repair-detail boundary fixed earlier, Front Desk quote decisions use a dedicated branch-scoped query that returns only the ticket/device fields needed to validate the current quote state and record the customer's decision. It does not call the technician repair-detail loader or return internal custody/assignment/repair-note fields. The existing quote regression now asserts the role capabilities and exercises the Front Desk decision path.

Remaining service coverage is still incomplete: inventory beyond loss valuation, direct repair actions not covered by the console repository, and financial exception/correction/refund paths require separate capability integrations and service-level regression. Branch-scoped staff governance is now implemented on the integration branch (see section 16). This milestone is not complete until those are audited.

### 13. Inventory loss valuation approval moved to the approved Branch Manager capability

`partsValuationDecide()` now requires the explicit `inventory.exception.approve` capability and an active assignment to the source branch. The existing separation-of-duties checks remain intact: the approver cannot be the transfer initiator, loss reporter, operational loss reviewer or valuation preparer. `partsValuationHistory()` now requires `inventory.view` plus assignment to an active source or destination branch. Super Admin no longer receives branch inventory valuation/history access merely from the legacy `ADMIN` alias.

The disposable stock-valuation regression seeds a separate Branch Manager as financial reviewer and denies the operational reviewer, dispatcher/receiver, Front Desk, unrelated branch manager, supplier-cost approver and repeated decisions. The linked acquisition-cost reviewer is now explicitly excluded from approving the downstream loss valuation; both supplier-cost approval and loss-valuation approval use the assigned Branch Manager capability, never Super Admin.

### 14. Delivery and courier-remittance service capability integration

`app/delivery/repository.php` now uses the canonical policy for Branch Manager delivery management, Courier assigned-run visibility/dispatch/attempt/COD collection, Front Desk remittance receipt, and Branch Manager remittance review/queue/discrepancy resolution. Existing active-account, active-branch, branch-assignment, assigned-courier and separation-of-duties predicates remain in place. Super Admin no longer inherits delivery management or remittance access from the legacy `ADMIN` alias.

The COD delivery regression now asserts capability separation and exercises the existing manager/courier/front-desk workflow. Courier identity remains the existing `COURIER` role; legacy `CASHIER` is treated as Front Desk only for its approved remittance-receiving capability.

Remaining authorization work includes direct repair actions not covered by the console repository, inventory operations beyond loss valuation, verified acquisition-cost approval, and financial bill void/correction/refund controls. Branch-scoped staff governance has been implemented separately (section 16). The PR remains draft pending exact-head test completion and review.

### 15. Super Admin branch-workspace leakage — corrected in console services and navigation

A follow-up audit found the legacy `ADMIN` alias still inherited Branch Manager repair queue, board, cash-desk and repair-detail access in the console despite the canonical policy mapping `ADMIN` to `SUPER_ADMIN`. This was an actual role-separation defect, not merely a navigation inconsistency.

The console now derives report, queue, board, cash, repair-detail, assignment, progress and QA access from explicit capabilities. Super Admin is limited to its platform workspace and no longer inherits branch repair/cash operations. Front Desk navigation and its default overview expose intake/drafts/cash only, not repair queues, boards, history, repair counts or repair-detail links. The shared workspace navigation is now capability-driven for those areas. The payment browser journey now uses a Branch Manager for unpaid-bill void/reissue and asserts that Super Admin cannot open branch repair or cash destinations. Staff activity groups are also capability-driven: Super Admin receives no branch staff activity feed, Front Desk receives counter-payment/pickup activity, and Branch Manager retains repair/payment/pickup oversight. Courier workspace lists are limited to tickets with a delivery run currently assigned to that courier.

Some remaining branch inventory routes and the verified acquisition-cost register still have legacy ADMIN guards; those are explicitly not considered migrated. This correction does not imply complete Super Admin isolation across the entire application.

### 16. Branch-scoped staff governance integrated; exact-head regression pending

`admin/staff.php` now admits only actors with `platform.staff.oversee` or `branch.staff.manage`. Super Admin can manage non-platform staff across active branches and can create/manage Branch Managers, but cannot create another Super Admin. Branch Managers receive only their one active assigned branch in the staff form; they can create, update and deactivate non-manager staff exclusively assigned to that branch. The SQL scope requires the target's complete branch-assignment set to be inside the manager's branch and excludes Super Admin and peer Branch Manager accounts. Branch Managers cannot create/promote another Branch Manager or grant platform-level roles. Their staff-management link is capability-driven in the workspace navigation.

Legacy account rows and roles remain unchanged. Existing `MANAGER` and `CASHIER` accounts are interpreted through the policy; no account is merged or remapped. `staff-management.php` now covers Super Admin manager creation, Branch Manager creation/update/deactivation, single-branch restrictions, cross-branch/shared-account denial, peer-manager denial, Super Admin denial, token lifecycle and pagination. A separate disposable CI job now runs the PHP governance regression and the Super Admin/Branch Manager browser journey to avoid mutating the shared repair-operations fixture.

The isolated staff-governance PHP and browser job passed on commit `7678f1b0`; exact-head CI is being rerun after subsequent Front Desk overview corrections. Do not call the entire authorization milestone fully verified until the latest head passes all required jobs.

### 17. Front Desk overview no longer queries or exposes repair queue data

Capability enforcement exposed a secondary UI dependency: the Front Desk default overview still called the repair-device repository and rendered repair counts/actions, even though Front Desk had been removed from repair queue/detail capabilities. `admin/staff_home.php` now loads only the Front Desk user's own intake drafts and authorized counter-bill summary; `views/console/overview.php` no longer offers repair queue actions or repair-status counts to Front Desk. The role view is keyed by canonical role, and the staff workspace header uses the canonical role label. The activity browser regression now explicitly asserts that Front Desk sees no repair queue action/count while retaining payment and pickup unread activity.

An initial exact-branch browser run exposed the issue as a missing activity header (the workspace failed while trying to query repair devices). The server-side overview path and browser assertions have been corrected; the latest exact-head workflow is queued/running.

### 11. Canonical authentication compatibility — implemented on the integration branch

`app/auth.php` now loads the canonical policy and recognizes `SUPER_ADMIN` alongside the legacy `ADMIN` alias for the admin-only login helper, admin session compatibility keys, dashboard landing page, `currentAdmin()` and `requireAdmin()`. `requireRoles()` compares canonical role identities, so existing callers listing legacy aliases continue to accept the corresponding canonical account without broadening to unrelated roles. Unknown roles fail closed. The existing session role equality and credential fingerprint checks remain intact, so changing a stored role or credentials invalidates the current session.

A new CLI regression covers Super Admin/Admin dashboard routing, Branch Manager/Manager, Front Desk/Intake Agent/Cashier and operational-role workspace routing, including unknown-role fallback. It is wired into the existing role-policy CI job. The exact-branch role-policy job has passed; full browser and PHP workflow regressions remain in progress.

**Boundary:** this compatibility migration preserves account identity and branch assignments; it does not grant Branch Managers access to global Admin controllers or merge Front Desk accounts. Subsequent service-level capability gates are documented in the later billing, inventory, delivery, reporting and staff-governance sections.

### 12. Canonical staff-role creation and branch-scoped governance — implemented, CI pending

`staffRoles()` now offers canonical `BRANCH_MANAGER` and `FRONT_DESK` values for new accounts. Branch Managers cannot create/promote another Branch Manager; they can only manage non-manager staff whose full assignment set remains inside their one active branch. Staff roster role filters normalize legacy aliases so existing `MANAGER`, `INTAKE_AGENT` and `CASHIER` accounts remain discoverable. The edit form normalizes legacy role values for display and saving, and the roster uses canonical labels without merging identities. Regression fixtures now cover canonical and legacy Branch Manager actors and canonical Front Desk creation.

### 13. Global branch governance and operational location setup — tightened

Branch create/update/activation and direct `branchList()` / `branchLoad()` reads now require the `platform.branches.manage` capability, including a fresh active-account check. Branch Managers are denied these global operations at both controller and service layers. Creating a branch no longer auto-assigns Super Admin accounts to it; global governance is not operational branch membership. Branch tests cover canonical and legacy Super Admin governance, no implicit Super Admin assignments, and Branch Manager direct-service denial.

Storage-location setup now requires the `locations.manage` capability at both the page and write service. This deliberately excludes Super Admin from branch operations while allowing a Branch Manager to create locations only in explicitly assigned active branches. Tests add a Super Admin denial case; existing Front Desk/Technician/cross-branch denials remain.

Exact-SHA CI for these latest staff, branch and location changes is queued. The role-policy/authentication contract passed on its tested commit, and the disposable full-ticket journey passed; the branch/staff/location test batch must still pass before this slice is considered verified. No deployment or live database migration was performed.

## Implementation checkpoint — 4 December 2026

On `integrity-review-2026-12-04`, the first safe foundation slice has been added:

- Canonical roles and explicit role-only capabilities, with legacy aliases (`ADMIN` → `SUPER_ADMIN`, `MANAGER` → `BRANCH_MANAGER`, `INTAKE_AGENT` and `CASHIER` → `FRONT_DESK`).
- Explicit branch-membership helper that rejects inactive accounts/branches and never grants operational scope to Super Admin.
- Additive MySQL ENUM migration retaining all legacy and canonical values; no user rows, credentials, assignments or audit actors are rewritten.
- Fresh-install schema updated to accept canonical values.
- Pure policy and migration-contract regression tests; disposable migration test now downgrades only its test fixture enum and verifies user-role rows and branch assignments survive the compatibility migration. Workspace view guards now restrict Front Desk queue access and fail closed for unknown/unintegrated roles.
- Workflow commands added for policy/migration regression. Exact-SHA CI remains pending; no migration has been run against a non-disposable database.

This is **schema and policy preparation only**, not activation of the approved roles. Do not create new canonical accounts or change existing users until controller, service, staff-governance and financial exception gates are complete.

## Required next implementation sequence

1. **Establish one integration base.** Keep main unchanged while selectively porting reviewed work from the role-model branch. The histories are unrelated; do not merge the entire branch.
2. **Port additive compatibility schema and migration tests.** Preserve user IDs, credentials, active state, branch assignments, defaults and historical audit attribution. Do not rewrite user rows or merge Intake Agent/Cashier accounts in this step.
3. **Complete authorization mapping.** Inventory every page, API, service, transaction, export, evidence download, CLI tool, seed/reset path and report. Use canonical capability checks plus fresh active-account and explicit resource-branch checks.
4. **Verify financial exception maker-checker integration.** Confirm the additive migration on existing and fresh schemas, service concurrency/rollback, stale-version handling, branch isolation, self-approval denial, COD compatibility, and browser request/review flow on one exact SHA.
5. **Complete inventory and transfer authorization.** Separate Branch Manager stock management from Technician assigned-part actions. Validate origin and destination membership independently. Preserve distinct-actor controls for count, quarantine, stocktake, loss, recovery, acquisition cost and valuation.
6. **Complete staff-governance verification.** The service and route now enforce platform-wide Super Admin scope and single-branch Branch Manager scope; verify the isolated PHP and browser regression on the exact PR head. Keep Front Desk as one permission role while legacy Intake Agent and Cashier accounts remain separate identities.
7. **Run exact-SHA CI.** PHP lint, disposable MySQL migrations (fresh, existing and interrupted/re-run), service authorization tests, branch-isolation tests, financial/inventory concurrency and rollback tests, browser journeys, and web-root guardrails. Record the exact tested SHA.
8. **Reconcile documentation and limitations.** Mark implemented only where the current mainline source and exact-SHA test evidence agree.

## Release boundary

- No deployment, hosted-site change, live migration, or live customer-data operation is authorized or performed.
- No formal human UAT is required for this student-project milestone; use focused automated regression and source-backed review.
- Do not delete legacy roles, branches, users, data or historical actor records as part of the compatibility phase.
- Do not grant Super Admin operational privileges to make legacy workflows pass.
- Keep this branch as a review artifact until the integration work is tested and separately reviewed.


---

## Latest integration recheck — 4 December 2026

**Integration branch code checkpoint:** `dab7cd48b630edcb380fd8d8db1dd9f4f9ac698e` (latest source/test checkpoint at this addendum)  
**Main remains unchanged:** `685c55885f9271cf5f19312f5b43561405b953dc`  
**CI:** exact-head PHP shop, staff activity, and MVP dashboard runs are queued/in progress for the current checkpoint. Earlier intermediate runs exposed and helped correct defects; no all-green claim is made here.

This addendum supersedes earlier statements in this document that the integration branch had only a non-enforcing policy foundation. The branch now has several additional controller/service capability integrations, but authorization is still incomplete.

### Defects found and corrected during the recheck

1. **Inventory include-order fatal:** `app/inventory/reservations.php` loaded the authorization policy before `declare(strict_types=1)`. This caused PHP fatal errors across dashboard, branch, customer and payment workflows. The declaration now precedes the include.
2. **Transfer role mismatch:** `app/console/transfers.php` and `admin/transfers.php` used legacy `ADMIN`/`MANAGER` gates, blocking canonical Branch Managers and conflicting with the single-branch receiving-manager model. Transfer service authorization now requires explicit active branch assignment plus `inventory.transfer.manage` for Branch Managers or `delivery.run.execute` for Couriers. Whole-ticket repair-responsibility acceptance is restricted to an assigned Branch Manager. The browser/service test fixture now uses a separate receiving Branch Manager rather than assigning one manager to two branches.
3. **Staff-governance fixture ordering:** `tests/staff-management.php` validated a variable before creating its values. The fixture now initializes the values first; the isolated governance regression passed on a subsequent CI run.
4. **Platform report draft leakage:** the Super Admin operations report scope did not require `record_stage = 'ISSUED'`, so a draft intake fixture could inflate repair-start totals. The platform scope now includes only issued tickets.
5. **Report service authorization:** `loadStaffReport()` did not enforce the same report capability check as the controller. Direct service calls now fail closed. Narrow `cash.report.view` and `repair.own_reports.view` capabilities preserve the existing branch-scoped Front Desk cash report and assigned-technician report without granting either role Branch Manager or platform reporting. The exact role contract and report regressions are included in the active CI batch.
6. **Navigation landmark mismatch:** the shared workspace navigation was labelled “Workspace pages” while the browser/accessibility contract expected “Primary navigation”. The landmark label now matches the primary navigation role.
7. **Inventory regression fixture wording:** stock denial assertions were case-sensitive and did not match the existing service messages. The messages and assertions have been normalized without weakening authorization.
8. **Customer delivery / internal device-transfer coupling:** customer COD delivery had reused the internal device-transfer authorization helper. Separating the helpers restores the assigned Courier's customer-delivery execution while keeping branch-to-branch dispatch and whole-ticket responsibility with Branch Managers.
9. **Courier transfer scope:** the approved device-handover workflow includes physical receipt at an explicitly assigned destination branch. A narrow `inventory.transfer.receive` capability now permits Courier receipt only; dispatch and repair-responsibility acceptance remain Branch Manager-only. The workspace hides dispatch and acceptance controls from Couriers, and stock-parts transfers remain unavailable to Couriers.
10. **Cash workspace role boundary:** canonical Branch Managers can open final-bill issuance; counter payment and pickup controls are limited to Front Desk capabilities. Direct void/correction/refund mutation now fails closed and the persisted maker/checker request/review workflow is integrated; exact-head service and browser verification remains pending.
11. **Private inventory evidence denial:** upload, list and download authorization failures now return a generic unavailable response, avoiding disclosure of private investigation existence to unauthorized roles or branches. The underlying branch and capability checks remain enforced.

### Financial exception maker-checker — ported; exact-head verification pending

The persisted financial exception workflow has now been selectively ported from `role-model-approved-2026-12-03` and reconciled with the current integration branch's canonical cash permissions and COD paths.

- Added the additive `repair_bill_exception_requests` migration and matching fresh-install schema; migration discovery and legacy-upgrade regression now include the table.
- Added transactional request/decision services for unpaid voids, paid-bill corrections and eligible refunds. The bill version, current payment/change state, active delivery state, branch assignment and actor status are revalidated under lock.
- Branch Manager and Front Desk request rights, plus Branch Manager approval rights, use the canonical `finance.exception.request` and `finance.exception.approve` capabilities. A correction additionally requires the Branch Manager's bill-issuance capability.
- Approval requires a different active Branch Manager explicitly assigned to the bill's active accountable branch. Super Admin has no operational fallback. Stale requests close without financial mutation; rejection requires a reason; approval and ledger/audit writes share one transaction.
- Added the separate Branch Manager review route, request-history display, CSRF and one-use form handling. `cash.php` now submits requests. Both legacy direct mutation functions fail closed.
- Updated COD and payment regressions to use the exception workflow rather than calling the disabled mutators directly. Added a dedicated `--financial-exceptions` disposable-MySQL test mode for maker/checker separation, branch isolation, idempotency, stale state, correction/refund, rejection and rollback.

**Verification is not complete yet.** The first exact-head CI runs exposed stale tests still calling the legacy mutators; those callers have been converted. The current exact-head PHP shop workflow is running. Do not mark this control complete until the migration upgrade, static contract, full payment/COD service tests, browser journey, concurrency and rollback checks pass on the same SHA. No live migration, merge or deployment has occurred.

### Other remaining authorization and acceptance gates

- Audit every controller and direct service entry point for canonical role capability plus fresh active-account and resource-branch checks; do not infer completion from navigation visibility.
- Reconcile the single-branch Branch Manager implementation with the separate role-matrix document, which describes explicitly assigned multi-branch managers. Keep the stricter current behavior until the approved rule is reconciled.
- Complete financial exception maker-checker integration and its concurrency, stale-version, self-approval, branch-revocation and rollback tests.
- Reconcile and verify inventory acquisition-cost, stocktake, loss/recovery, valuation, evidence-download and transfer review paths against the approved distinct-actor rules.
- Confirm the latest exact-head CI is all green. Earlier failures on intermediate commits are diagnostic history, not current pass evidence.
- Production host configuration, Windows/XAMPP restore, external mail delivery and human accessibility/UAT remain unverified and are not being performed in this milestone.

No merge, deployment, production migration, or live customer-data operation has been performed.


## Financial exception integration checkpoint — 4 December 2026

**Code checkpoint:** `9be84ca29325b778a6996a643012799f42146968` (maker-checker service/concurrency coverage, COD and valuation controls, stocktake privacy fix, browser request/review journey, workspace-history navigation and branch-map test corrections)  
**Branch:** `integrity-review-2026-12-04` · **PR #66 remains draft** · **main remains unchanged**

The reference implementation was not merged wholesale. Its service suffix and dedicated review UI were selectively ported; current-branch cash authorization, COD and payment code were preserved. Direct bill void/correction/refund functions now fail closed. The separate request/approval service uses the existing canonical financial exception capabilities and checks the active assigned branch independently of the UI. Independent loss-valuation review now also excludes the linked supplier-cost approver, closing a separate conflict-of-interest gap.

The payment regression covers maker/checker separation, branch isolation, idempotency, stale bill versions, rejection, rollback and concurrent requests/approvals. The migration regression drops and reapplies the new table against disposable legacy schema. The browser journey now covers request, independent approval, original bill history, replacement bill issuance, and Front Desk/Super Admin denial. Automated browser tests also now follow the history preview's explicit full-page link and count the map's actual custom pin elements.

The latest completed PHP run on an earlier checkpoint (`91ce9326...`) passed the maker-checker service/concurrency, COD, stock, evidence, valuation and supplier-cost regressions, then failed only on the stocktake workspace's overly specific unauthorized-denial assertion. That denial is now generic and the test expects the generic response, but it has not yet been rerun on this head. Earlier browser runs exposed stale test assumptions about the history preview and custom map pin DOM; those selectors/flows are corrected, as is the final-bill review panel selector, but the latest browser runs have not yet confirmed them.

**Not yet verified:** final exact-head PHP, payment-browser, workspace-history, branch-map and staff-activity outcomes; any live database upgrade. No human UAT, deployment, merge or production migration was performed.


## Follow-up checkpoint — 4 December 2026

**Code checkpoint:** `ce0e524851666df2c5563190ff986264ab988ccf`  
**Branch:** `integrity-review-2026-12-04` · **PR #66 remains draft** · **main remains unchanged**

### Browser defects corrected after the previous checkpoint

1. **History preview full-page navigation:** the drawer's delegated click handler also intercepted its own `Open full page` link because the target URL matched the drawer's eligible device route. The link therefore reopened the same drawer instead of navigating to the full page. `js/workspace-drawer.js` now excludes the dedicated full-page action from drawer interception, allowing the expected device page and its return-to-console link to load.
2. **Branch map browser regression:** the branch management page renders an interactive Leaflet map using the shared `RepairTrackMap` helper and custom `.rt-map-pin-wrap` markers. The browser test still mocked the retired Google Maps API and waited for obsolete test globals, so it timed out despite the actual page using Leaflet. The regression now verifies the real custom marker DOM, popup content, and marker count against the mapped-branch list. Branch map explanatory text and its accessible region name now describe the actual interactive map; Google Maps remains only the external directions destination.
3. **No operational permission expansion:** these changes correct browser navigation, test alignment and user-facing map descriptions. They do not broaden staff capabilities or change branch assignment policy.

### Financial exception control status

The persisted maker-checker implementation is present on this integration branch. Direct legacy bill void/correction/refund mutators fail closed. Requests are persisted and idempotent; approval/rejection requires a different active Branch Manager assigned to the bill's active accountable branch. Bill-version and payment/change state are rechecked under lock, stale requests do not mutate the bill, and decision/audit writes share the transaction. Disposable service, migration and browser coverage has been added. The remaining gate is successful execution of those tests on the latest exact branch head; do not mark the control fully verified solely from source inspection or earlier checkpoint results.

### Exact-head verification status

The latest completed browser batch available for the earlier checkpoint failed in two places:
- Workspace history navigation timed out because the drawer intercepted its own full-page link; corrected as described above.
- Branch management map timed out waiting for the retired Google Maps mock state; corrected to assert the actual Leaflet implementation.

The same earlier run passed the single-ticket journey, role-policy contract and dashboard job. These results are diagnostic only and do not establish the status of the newer code. No workflow run or check result has yet been returned for checkpoint `ce0e524851666df2c5563190ff986264ab988ccf`; exact-head CI remains unverified.

### Remaining gates

- Complete the controller and direct-service authorization audit, especially inventory routes beyond the already-integrated controls and repair actions outside the console repository.
- Confirm acquisition-cost, stocktake, loss/recovery, valuation, evidence-download and transfer review controls retain their required distinct-actor and assigned-branch boundaries.
- Run the complete PHP, migration, financial exception, COD/payment, browser, staff-governance and dashboard regression suite on one exact head and resolve any genuine failures.
- Keep Branch Manager staff governance restricted to exactly one active assigned branch unless the approved policy is explicitly changed; the current staff-management documentation and service enforce this rule.
- Production host configuration, Windows/XAMPP restore, external mail delivery and human accessibility/UAT remain unverified and are outside this milestone.

No merge, deployment, production migration, or live customer-data operation has been performed.


## Follow-up security verification — canonical audit-history scope

The controller audit found that the audit-history route still checked the legacy `ADMIN` role string, while the canonical policy defines separate `platform.audit.view` and `branch.audit.view` capabilities. This caused a canonical Super Admin with no operational branch assignment to be denied global audit access, and left Branch Manager audit access inconsistent with the policy.

The existing route/service now use the canonical capabilities. The service reloads the actor's active account and stored role rather than trusting the caller-supplied role. Super Admin receives platform-wide audit visibility without a branch assignment; Branch Manager visibility is limited to active assigned branches (including relevant transfer-related branch scope). Unauthorized roles are denied. Navigation uses the same capability policy.

The dedicated PHP regression passed in staff workflow run [47251346462](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47251346462): it verified global Super Admin visibility, Branch Manager branch isolation, denial of unassigned-branch searches, unauthorized-role denial, and continued exclusion of private customer message bodies from searchable audit content. The workflow now runs this PHP regression directly and schedules the audit-history browser regression before unrelated browser suites so a separate failure cannot skip it.

**Verification status remains incomplete.** The broader exact-head CI still reports browser failures outside this audit-history PHP regression, including the cross-role device-review browser check, public staff-navigation check, collapsed-navigation tooltip check, and the bill void/replacement browser journey. The latter currently redirects to the same bill ID after the replacement flow; its cause has not yet been established, so it must not be dismissed as a test-only issue. Keep PR #66 in draft. No merge, production migration, or deployment is authorized.


## Follow-up verification — replacement billing, drawer boundaries and role journeys

This section supersedes the earlier statement above that replacement billing still appeared to return the original bill ID.

### Verified browser findings

- **Replacement billing:** the browser journey voided bill `16` and issued replacement bill `17`. The issuance POST returned HTTP 303 and redirected to `cash.php?bill_id=17`. The earlier same-ID symptom was caused by the test resolving a relative link against the origin root rather than the current `/admin/` route; it was not a confirmed service defect.
- **Independent financial review:** the supplier-cost approver is now separate from the financial-loss valuation approver. The existing service correctly rejected the same actor attempting both reviews; the disposable browser fixture now supplies a fourth, distinct Branch Manager for the second approval.
- **Cashier touch target:** the 25px amount input was a real drawer defect. The preview drawer fetched cash-page markup but did not load `payments.css`. Cash transaction routes now bypass the preview drawer and load as full pages. The browser then measured the amount field at 45px with the 44px minimum-height rule active.
- **Role boundary:** the Branch Manager can issue a final bill but is denied counter-cash collection and customer pickup completion; Front Desk performs those actions.
- **Branch map:** the Leaflet popup test now uses a unique synthetic branch coordinate. The previous test coordinates overlapped an existing marker, so the popup belonged to the other branch.
- **Drawer notices:** a drawer POST previously left the inline success notice in place while also showing the same message as a toast. The drawer now removes the inline notice after transferring its text to the accessible live toast.

### Regression evidence

On code checkpoint `b4cc6f09c86c2bf46e3cb3f20f72b06f168c559d`:
- MVP dashboard usability regression: passed (run `47258044134`), including branch map, public quote/tracking, role policy and single-ticket journey.
- Staff activity isolation: passed (run `47258037727`), including staff governance, unread counts, intake/ticket issuance and repair/QA browser coverage. The audit-history browser evidence was also uploaded in this job.
- Payment workflow: PHP checks passed and the browser journey passed replacement issuance, independent valuation, cashier payment/pickup, and desktop/mobile role navigation. It then exposed the duplicate drawer success notice in the COD delivery browser step (run `47258037816`).

The duplicate-notice correction is now committed on the same existing branch at `cd28f268647df37ec4da0fb3fbb4447a7bfba904`. Its CI run is queued/in progress; therefore **the full payment workflow is not yet green on the latest head**.

### Current boundary

PR #66 remains draft. No merge, deployment, production migration, or live customer-data operation has occurred. Do not mark the system fully verified until the latest-head payment/COD run and all other required checks complete successfully. Human UAT, production-host configuration, external mail delivery and Windows/XAMPP restore remain unverified.


## Authorization and endpoint integrity milestone — 4 December 2026

**Code checkpoint:** `87bd2352526615a9d866cc6270c57de6591147f6`  
**Branch:** `integrity-review-2026-12-04` · **PR #66 remains draft** · **main remains unchanged**

### Confirmed defects corrected

- Canonical Branch Manager and Front Desk accounts were rejected by legacy role-name checks in part requests, intake draft registration/issuance, tracking-code management, and customer conversations/service requests. Those service checks and their page gates now use the canonical capability policy. Regression fixtures exercise canonical `BRANCH_MANAGER` and `FRONT_DESK` identities.
- Operational pages for device details, quotes, cash, deliveries, customer interactions, intake, part requests and tracking now use their actual service capabilities rather than broad legacy role aliases. Global email outbox access is restricted to platform audit oversight; Branch Managers no longer receive an unfiltered global view of outbound email/reset messages.
- Courier GPS endpoints previously allowed branch membership or a manager role to substitute for courier ownership. Location writes now require an assigned Courier, the Courier execution capability, an explicit run ID, an active dispatched/in-progress run, active branch assignment and matching `courier_user_id`. GPS writes also require a session CSRF token. Branch Managers may view locations only in assigned branches; Couriers may view only their own run; Front Desk cannot read courier GPS.

### Regression evidence on this exact code checkpoint

- MVP dashboard usability regression passed (run [47272563522](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47272563522)): dashboard, branch management, role-policy contract, public quote/tracking, and isolated single-ticket/restore journey.
- PHP shop workflow passed (run [47272558433](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47272558433)): PHP service regressions and browser billing/pickup/COD delivery journey, including courier ownership, CSRF and role-boundary assertions.
- Staff activity isolation passed (run [47272558140](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47272558140)): staff governance, intake/ticket issuance, customer interaction and repair/QA browser coverage.

These are automated source-branch checks, not production verification or a full authorization certification.

### Remaining authorization work

- Continue endpoint-by-endpoint review of report/export/download and customer/device evidence routes, including negative cross-branch tests for every sensitive read and mutation.
- Verify account deactivation, role change, branch reassignment/removal and password reset consistently invalidate sessions and active assignments.
- Reconcile the legacy role migration and canonical capability matrix with the pending Front Desk operating-model decision in issue #65; do not silently split or further merge Intake Agent/Cashier permissions.
- Continue audit-event immutability and transaction-boundary review under issue #70.

**Boundary:** no merge, deployment, production migration, production-data operation, or host configuration change occurred. The deployed revision, HTTPS/session proxy configuration, private evidence filesystem, Windows/XAMPP restore and external mail delivery remain unverified. Manual UAT remains deferred as previously agreed.

---

## Section: hosted-pilot-verification-2026-11-22.md

# Hosted pilot verification — read-only evidence and handoff

**Check date:** 22 November 2026. **Target:** `https://repairtrackpilot.infinityfree.me/admin/login.php?i=1`. **Scope:** nonintrusive public-page retrieval only. **Authorization boundary:** no credentials, login attempts, URL guessing, direct private-file requests, destructive requests, scans, production changes or exposure tests.

## What was actually observed

- A request to the public login page through the available web reader returned an inaccessible-resource error, with no usable HTTP status, headers or HTML for analysis.
- A separate public HTTPS request from the working container failed at DNS name resolution for `repairtrackpilot.infinityfree.me`. This may reflect tool networking restrictions and **does not establish that the real website is offline**.
- No host control panel, deployment manifest, server configuration, DNS panel, redacted access logs, production Git SHA or credentials were supplied to this session.
- The GitHub draft PR #56, `MVP-Stabilization`, is source under development; neither its latest tests nor the repository source can establish what the pilot actually serves.
- Root `.htaccess` was not tracked in the inspected source tree. This is a hosting configuration **risk hypothesis**, not evidence that support files are exposed.

**Conclusion:** SEC-01/02/03/04/05/06 remain **blocked or unverified**. Do not label deployment security as passed, infer exploitability or publish a production vulnerability claim. Do not merge/deploy based on this note.

## Host-owner evidence packet (all outputs redacted)

| Step | Authorized operator action on hosting dashboard / nonpublic admin channel | Evidence to record | Gate |
| --- | --- | --- | --- |
| HOST-01 | Identify the active document root, hosting account, deploy method, uploaded release and revision/SHA | Deployment source and exact version; no secret values | Required |
| HOST-02 | Inspect routing and directory listing protection from host configuration, not by exploratory web probing | Document root, public entry-point allowlist, deny rules and backups outside public root | Required |
| HOST-03 | Confirm `config/config.php`, any archives/SQL dumps, test scripts, private intake and stock evidence are not in publicly served storage | Redacted path mapping and filesystem access permissions, evidence folder location only | Required |
| HOST-04 | Review canonical HTTPS, HTTPS forwarding, session cookie flags, relevant headers and whether site uses a reverse proxy | Safe redacted headers, server/proxy flags, PHP version | Required |
| HOST-05 | Review whether rate-limit files are isolated, writable and effective on the actual host topology; review access logging, revocation and lockout recovery | Single vs multi-worker/multi-node topology, synthetic successful/denied test results without code/PIN | Required |
| HOST-06 | Verify MySQL server/version, configured least-privileged database account, server-side backups and separate private-file backup/restore readiness | Version and privilege summary only; no DSN/password | Required |
| HOST-07 | Confirm password recovery mail path, staff activation base URL and customer notification delivery policy on a fictional account only | Result timestamp, mail relay/provider, anonymized outcome | Pre-release |
| HOST-08 | Arrange isolated Windows/XAMPP acceptance and private-file SQL restoration with synthetic data | 20 UAT statuses, restore checksums, operator and sign-off | Pre-release |

### Evidence handling

Do not paste passwords, customer PINs, activation links, cookies, private filenames, full stack traces or production SQL dumps into chat, issues, documents or screenshots. Store any sensitive evidence in the owner's protected incident/operations records. Use only a sanitized summary to update `docs/mvp-deployment-security-register.md`.

The next live step requires actual control-panel or deployment-owner input. A web query alone cannot verify vhost/document root, HMAC key custody, filesystem exposure, or database recovery.

---

## Section: consolidation-checks.md

# Consolidation checks

## Bugs fixed before consolidation

- Opening a staff demo URL no longer silently changes a public or customer role to Admin; it opens the demo login instead.
- A malformed percent-encoded tracking link now returns home with a message instead of throwing a URI error.
- Opening another ticket through a code or tracking URL resets the selected device and customer verification.
- PHP login can submit when the optional SweetAlert CDN is unavailable. Missing-input errors still use the inline message and focus the appropriate field.
- Login audit handlers now read the email field actually supplied by the form, instead of an undefined username field.
- Browser-side password validation no longer trims meaningful spaces from passwords.

## Verification

`tests/demo-regression.mjs` reproduced the unwanted Admin switch before the fix. After the fix it passed direct-route and malformed-link checks, 128 staff screen renders (16 screens, four roles, two viewport sizes), overpayment rejection, full-balance payment and tracking verification/device reset. Screen rendering tests check that pages load without JavaScript exceptions; they are not proof of production authorization or complete visual correctness.

`tests/login-regression.cjs` passed login submission without SweetAlert, duplicate-submit prevention, back-navigation recovery and missing-email handling.

Formatting and JavaScript/PHP parsing were checked. Both database SQL scripts and the third-party QR library remain unchanged from the latest readability branch. PHP execution, MySQL integration, live mail delivery, Maps API access and camera scanning were not tested in this environment. The browser prototype is not production authentication.

## Repeat locally

From the repository root:

```sh
npm install --no-save --package-lock=false prettier@3.9.10 @prettier/plugin-php@0.26.0 playwright-core@1.65.0
npx prettier --check "**/*.{php,js,mjs,cjs,css,html}"
node tests/login-regression.cjs
node tests/demo-regression.mjs
```

The browser test uses installed Chrome. To use a different Chromium executable, set the `CHROME_PATH` environment variable to its path before running the test. No real email or payment is sent by these tests.


