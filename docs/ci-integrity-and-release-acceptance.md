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
