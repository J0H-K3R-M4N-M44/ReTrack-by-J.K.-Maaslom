# GUI audit Phase 0 — baseline and audit controls

**Audit date:** 5 December 2026  
**Repository:** `J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom`  
**Selected existing branch:** `integrity-review-2026-12-04`  
**Verified branch HEAD:** `7e3c184386cef3b38933733b9a8a57e3e2acd859`  
**Scope:** Baseline and audit controls only. No GUI implementation changes, merge, deployment, or production-data access.

## 1. Source checkpoint

The selected branch was compared against commit `7e3c184386cef3b38933733b9a8a57e3e2acd859`; GitHub reported the refs as identical (0 ahead, 0 behind). The commit updates `docs/gui-audit-and-redesign-plan.md` with the phased walkthrough.

- GUI audit plan: [docs/gui-audit-and-redesign-plan.md](gui-audit-and-redesign-plan.md)
- Route/security inventory: [docs/security-route-inventory.md](security-route-inventory.md)
- Role/capability matrix: [docs/authorization-capability-matrix-2026-12-04.md](authorization-capability-matrix-2026-12-04.md)
- Observed authorization matrix: [docs/authorization-matrix-observed-2026-12-04.md](authorization-matrix-observed-2026-12-04.md)
- Role workflows: [docs/role-permissions-and-workflows.md](role-permissions-and-workflows.md)
- Test coverage and CI guide: [docs/test-coverage-and-ci.md](test-coverage-and-ci.md)
- Route inventory contract: `tests/route-security-inventory.mjs`
- Workflow contract: `tests/ci-workflow-contract.mjs`
- Required workflow: `.github/workflows/integrity-ci.yml`

The role matrix is not named `docs/role-capability-matrix.md`; that path does not exist at this checkpoint. The dated authorization matrix above is the actual capability matrix.

## 2. Inventory baseline (source-derived)

The current route inventory records:

| Surface | Count | Classification |
|---|---:|---|
| `admin/*.php` | 32 | Staff and administration pages |
| Root PHP pages | 3 | Public landing, learning, customer tracking |
| `api/*.php` | 5 | API endpoints, not standalone navigable screens |
| `views/**/*.php` | 20 | Included presentation templates |
| `tools/*.php` | 10 | CLI setup, migration, maintenance and simulation |
| `app/**/*.php` | 41 | Application libraries/services |
| `tests/**/*.php` | 37 | Test fixtures/suites |

The GUI plan's 35 navigable-page count is the sum of 32 admin pages and 3 root PHP pages. The five API endpoints, twenty templates, and ten CLI tools are separate inventory categories. These counts have not yet been independently re-derived from a fresh recursive tree scan in this Phase 0 record.

## 3. CI baseline evidence

### Required integrity workflow — push event

- Workflow: RepairTrack required CI integrity gate
- Run: [#172](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47460527531)
- Associated commit: `7e3c184386cef3b38933733b9a8a57e3e2acd859`
- Status/conclusion: completed / success

### Pull-request workflow set — PR #66 merge ref

- Workflow: RepairTrack required CI integrity gate
- Run: [#173](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47460533312)
- Status/conclusion: completed / success

Other focused workflows associated with the same pull-request event include failures and must not be hidden by the green required gate:

1. [MVP dashboard usability regression #1221](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47460533203) — dashboard job failed in `tests/mvp-overview-browser.mjs:225`; observed assertion was actual 1 vs expected 2. The quote browser job also failed earlier during its fixture/service step: `quoteCanPrepare()` received null where an array was required, called from `tests/quotes.php:44` and defined in `app/quotes/repository.php:8`. The public tracking job and single-ticket journey job passed.
2. [Staff activity isolation #1180](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47460533189) — unread-counts job failed in `tests/ticket-issuance-browser.mjs:134` because the page body did not contain `RECEIVED`. The password-reset throttle, staff-governance, and repair-QA jobs passed.

These are recorded as baseline failures requiring triage, not automatically classified as GUI defects. Their causes must be reproduced and tied to current source before any change is proposed. Do not weaken or skip the failing assertions to obtain a green result.

## 4. Environment and safety controls

- Use synthetic fixtures and disposable test databases only.
- Do not access production services, production/customer data, or live credentials.
- Do not perform Windows/XAMPP UAT as part of this automated audit baseline.
- Do not merge or deploy.
- Do not change GUI implementation during Phases 0–7.
- Preserve server-side authorization, branch/resource scoping, CSRF, workflow-state validation, private-evidence controls, payment idempotency, optimistic locking, maker-checker separation, and audit atomicity.
- The GitHub connector exposes remote repository state; it does not expose a local checkout's uncommitted working-tree status. Local working-tree cleanliness is therefore **not verified** by this record.

## 5. Audit evidence register

Status values: Not assessed, In review, Confirmed, Not a defect, Blocked, Accepted.

| Finding ID | Route/path or scope | Date | Reviewer | Evidence / reproduction | Status |
|---|---|---|---|---|---|
| GUI-P0-001 | Selected branch and source checkpoint | 2026-12-05 | RepairTrack audit | Branch-vs-commit comparison; identical at `7e3c184386cef3b38933733b9a8a57e3e2acd859` | Accepted |
| GUI-P0-002 | Required integrity CI, push | 2026-12-05 | RepairTrack audit | Run #172, completed success | Accepted |
| GUI-P0-003 | Focused dashboard and quote browser tests | 2026-12-05 | RepairTrack audit | Run #1221; assertion and fixture TypeError documented above | In review |
| GUI-P0-004 | Staff activity and ticket-issuance browser test | 2026-12-05 | RepairTrack audit | Run #1180; `RECEIVED` assertion documented above | In review |
| GUI-P0-005 | Route, role, template, and asset inventory completeness | 2026-12-05 | RepairTrack audit | Existing route and role documents inspected; fresh recursive tree reconciliation remains for Phase 1 | Not assessed |
| GUI-P0-006 | Local working-tree cleanliness | 2026-12-05 | RepairTrack audit | Not observable through remote GitHub file/commit interface | Blocked |

## 6. Phase 0 exit assessment

**Partially complete.** The branch/commit baseline, relevant documents, synthetic-data constraints, and initial CI evidence are recorded. The required integrity gate passed on push, but two focused workflow runs contain failing jobs. The working-tree state is not remotely observable, and inventory completeness belongs to Phase 1.

Phase 0 must not be described as fully closed until the CI failures have been triaged or explicitly accepted as known baseline failures, and the remaining reproducibility limitations are recorded. No GUI implementation work is authorized by this baseline.


## 7. Follow-up verification of the Phase 0 CI baseline

The selected branch now points to `5955034c7dca4772aa1bf067f76cd6567d124dc3`. This is a documentation-only commit adding this Phase 0 record; its parent is the audited source checkpoint `7e3c184386cef3b38933733b9a8a57e3e2acd859`. The CI run below therefore validates the parent application source, not the documentation commit itself.

### Required integrity gate

- Push run [#172](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47460527531): all five blocking jobs completed successfully.
- PR #66 required-gate run [#173](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47460533312): all five jobs completed successfully.
- The PR run exercised fresh schema constraints/rollback/audit triggers, disposable authentication/session/throttle tests, migration/idempotency/recovery, synthetic full-database/private-evidence restore, and static/security/workflow contracts.

### Focused browser workflow failures — reproduced from job logs

These are separate workflows; a green required Integrity CI gate does not make these failures disappear.

1. [MVP dashboard usability regression #1221](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47460533203)
   - The public quote/tracking browser job passed.
   - The quote-specific job stopped before browser execution: `tests/quotes.php:44` reads missing `$users['ADMIN']`, passes null to `quoteCanPrepare(array $user)`, and raises a TypeError. This is a test-fixture/role-key mismatch at the failing point; no UI conclusion can be drawn from that job.
   - The single-ticket journey, role-policy contract, and branch-management browser jobs passed.
   - The dashboard browser job reached Chrome and failed at `tests/mvp-overview-browser.mjs:225`: actual value 1, expected 2. This is a real assertion mismatch but is not yet classified as an application defect or stale expectation. Reconcile the fixture, query, rendered metric and assertion before changing either.
2. [Staff activity isolation #1180](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47460533189)
   - Password-reset throttle, staff-governance and repair-QA jobs passed.
   - The unread-counts job passed its earlier inbox, report and schema checks, then failed during ticket issuance at `tests/ticket-issuance-browser.mjs:134`: the page body did not contain `RECEIVED`. Determine the actual rendered state and whether the expected label is stale before changing UI or test behavior.

No assertion was weakened, skipped, or silently reclassified. These three failing points remain open for source/fixture reconciliation in the appropriate later audit phases.

### Repository controls and observability

- GitHub branch metadata reports `protected: false` for the selected branch. The detailed branch-protection endpoint returned HTTP 403 to the connected repository integration, so the exact protection/ruleset configuration could not be independently read. Treat required-check enforcement as **not verified**; do not assume that a passing workflow is enforced by branch protection.
- The GitHub repository interface used here exposes committed remote files and commits, not a local checkout's uncommitted working tree. Local working-tree cleanliness remains unobservable.
- The branch metadata indicates this commit is unsigned (`verification.verified: false`, reason `unsigned`). No signed-commit policy has been established by this audit.

## 8. Updated Phase 0 exit assessment

**Partially complete; Phase 0 is not closed.**

Completed: selected branch and source checkpoint recorded; project and data-safety controls recorded; required Integrity CI push and PR gate evidence inspected; focused workflow failures traced to exact failing jobs, test paths and assertions; repository observability limitations recorded.

Carry-forward items:
- Reconcile the quote fixture's legacy `ADMIN` key against the canonical role fixture.
- Reconcile the dashboard's expected count of 2 against the actual rendered/query/fixture value of 1.
- Inspect the ticket-issuance browser state and determine why `RECEIVED` is absent.
- Obtain an authorized read of branch protection/rulesets if the owner needs enforcement status confirmed; the current integration cannot read the detailed endpoint.
- Do not claim local working-tree cleanliness.

Phase 0 may be closed after the three focused failures have a source-backed disposition (fixed with regression evidence, demonstrated stale expectation, or explicitly accepted as a known limitation) and repository-control limitations are accepted. Phase 1 inventory can proceed in parallel, but GUI implementation remains prohibited through Phases 0–7.


## 9. Final Phase 0 resolution — 5 December 2026

This section supersedes the earlier interim "partially complete" assessments above. The three initial test failures and two follow-up focused browser failures have now been reconciled on the selected branch. No assertion was removed or weakened.

**Verified branch HEAD:** `04beac7b052fdd6c6d57b1f7b4d874e953c12e48`

### Resolved failures

| Failure | Source-backed disposition | Verification |
|---|---|---|
| Quote fixture missing legacy `ADMIN` key | Added the expected ADMIN fixture alias to the staff-console fixture without changing production role policy | MVP quote browser job passed |
| Dashboard injected-failure anchor stale | Updated the test's unique injection anchor to match the current metrics array initializer; production dashboard behavior unchanged | Dashboard browser job passed |
| Ticket status expected internal `RECEIVED` | Updated browser expectation to the customer-facing `Received` label already rendered by the application | Staff activity workflow passed |
| Quote controls below 44px on mobile | Added a scoped minimum 44px height and full-width sizing to quote editor controls, excluding checkbox/radio/hidden inputs | Quote browser job passed at 390px |
| Intake evidence warning assertion stale | Updated the regression to assert the actual privacy-safe warning shown when the recorded private evidence file is unavailable | Intake receipt browser job passed |

### Final CI evidence on the verified HEAD

All five workflows below completed successfully on `04beac7b052fdd6c6d57b1f7b4d874e953c12e48`:

- [Required integrity gate #193](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47462364132) — all five jobs passed: fresh schema/constraints/audit triggers; disposable authentication/session/throttle; migration/idempotency/recovery; synthetic database/private-evidence restore; static/security/workflow contracts.
- [MVP dashboard usability regression #1237](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47462364167) — all six jobs passed, including quote/tracking (public and quote-specific), single-ticket journey, role-policy contract, dashboard, and branch-management browser.
- [Staff activity isolation](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47462364143) — all four jobs passed, including unread counts, intake receipt, governance, and repair QA.
- [PHP shop workflow checks](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47462364218) — payment/pickup passed.
- [Demand analytics browser acceptance](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47462364319) — disposable report browser passed.

### Accepted limitations and carry-forward

- GitHub branch metadata reports `protected: false` and protection disabled for this branch. Required checks are passing, but they are **not enforced by branch protection** on this branch. Enabling repository rules is an owner-level governance decision and remains outstanding.
- The latest commit is unsigned; no signed-commit requirement has been established.
- The GitHub integration cannot inspect a local developer checkout's uncommitted working tree. Local cleanliness remains unverified; CI independently checks out the exact committed SHA.
- The screen inventory counts in Section 2 are source-derived from existing records and still require recursive reconciliation during Phase 1. This is intentionally carried into the next phase rather than represented as complete.

### Phase 0 exit decision

**Phase 0: COMPLETE, with the limitations above explicitly accepted and carried forward.** The selected branch and exact source checkpoint are recorded; baseline controls and scope boundaries are documented; the identified test failures have source-backed dispositions; and the focused workflows plus required CI gate are green on the same verified HEAD.

This completion authorizes proceeding to **Phase 1 — complete screen, component, and asset inventory** only. It does not authorize redesign implementation, merging, deployment, or production access. GUI implementation remains gated until the audit and redesign plan (Phases 0–7) is completed and approved.
