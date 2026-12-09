# WP-0 destination security review

**Destination:** `integrate-main-features`  
**Review date:** 9 December 2026  
**Status:** In progress — CI routing corrected; source/destination security comparison underway  
**Current destination head at review:** `c901c0c1d1c8e913bdf4fcf08435cfc512c4653c`

## 1. Changes made on the destination

The security workflow previously ran on pull requests targeting `MVP-Visual-Implementation-2026-11-30`, not the selected integration branch. This was corrected to `integrate-main-features`.

The integration branch was also added to the push and pull-request coverage for the following existing workflows:

- `integration-security-guardrails.yml`
- `mvp-stabilization.yml`
- `payment-pickup.yml`
- `staff-activity.yml`
- `demand-analytics-browser.yml`
- `webroot-guardrail.yml`

The staff-activity, demand-analytics and webroot workflows previously did not include the integration branch in their push branch filters. The relevant workflows now run on pushes to this branch and pull requests targeting it. Existing triggers for their previous branches were retained.

### CI evidence for the workflow changes

| Workflow | Run | Result | Tested workflow-change commit |
|---|---:|---|---|
| Integration security guardrails | [48258467419](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48258467419) | PASS | `4957bbecbd9ac3de59cb9e39699bef2999b64982` |
| Staff activity isolation | [48258948582](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48258948582) | PASS (2/2 jobs) | `0e875bce5af6603d0681425f5101ffd38c63328c` |
| Demand analytics browser acceptance | [48258955826](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48258955826) | PASS | `d6964543b650439e0c4d1fdae7db84e070914a6a` |
| MVP dashboard usability regression | [48258964512](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48258964512) | PASS | `c8244bfec1ce7b115d181332b9656be63613011c` |
| PHP shop workflow checks | [48258971019](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48258971019) | PASS | `80d2c2fd95a9eb2161e0f4d0b6ffa8155265c8d4` |
| Release webroot guardrail | [48258976201](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48258976201) | PASS | `c901c0c1d1c8e913bdf4fcf08435cfc512c4653c` |

These workflow edits did not change application source, schema, migrations, seed data or configuration. The workflow runs were created on successive commits; do not describe all of them as running on one identical exact SHA. All six workflows have now completed successfully on their respective workflow-change commits. The staff-activity run completed both jobs, including intake/ticket issuance, staff authorization, repair QA and customer-interaction browser checks.

## 2. Destination baseline observations

### Authentication/session implementation

Destination `app/auth.php` currently:
- enables strict mode and cookie-only sessions;
- sets HttpOnly and SameSite=Lax;
- sets Secure based on `$_SERVER['HTTPS']`;
- rotates the session ID after successful login;
- invalidates a session when the account is disabled or its role, email or password hash changes;
- does not include the source branch's branch-assignment fingerprint check;
- does not centrally set the additional response headers found in the source version.

Potential selective hardening from the source branch:
- optional forced Secure cookies for TLS-terminating reverse proxies;
- consistent `X-Content-Type-Options`, frame, referrer and no-store response headers;
- a live branch-assignment fingerprint that invalidates sessions after branch reassignment/removal or default-branch changes.

These changes require route/frame compatibility review and session regression tests before porting.

### Database credential separation

Destination `tools/migrate.php` calls `getPDO()`, so schema upgrades use the same database account configured for normal application requests. The source branch adds separate `getMigrationPDO()` and `getSetupPDO()` connections and corresponding configuration keys. Its migration runner also re-evaluates pending migrations after each file instead of relying on a single initial pending list.

This is a promising least-privilege improvement, but it changes local setup requirements. Before porting:
1. inspect the exact current config example and setup scripts on both branches;
2. document the required runtime, migration and setup grants separately;
3. preserve the current runtime account's restricted DML permissions;
4. verify no web route can call the setup/migration connection helpers;
5. add isolated tests for wrong database selection, missing privileged credentials, partial migration and migration ordering.

No database grants or local configuration were changed during this review.

### Password recovery and email

Destination password recovery uses direct PHP `mail()`, with hashed, single-use, expiring tokens. Its request path does not currently include the source branch's per-address/per-IP throttle, and its reset link carries the token in the query string.

The source branch adds throttling and moves the token into the URL fragment, with JavaScript transferring it to the form. The source mailer accepts a sensitive-content flag. Its mail-security contract explicitly asserts that the raw reset token is not written to the outbox, that sensitive HTML is null, and that the text body is replaced with a redaction marker.

Therefore, the older statement that the current source mailer necessarily archives raw reset bearer links is not supported by the current source implementation/test. However, the outbox still stores email metadata, and the entire mailer/outbox feature remains excluded from the destination by the existing security guardrails. It must not be imported as a bundle without reviewing transport behavior, archive metadata, private storage/retention, queue worker, recipient privacy, access gates and failure/retry behavior.

## 3. Authorization policy decision and source implementation

Repository issue #65 contains explicit project-owner approval dated 4 December 2026:
- A2: consolidate legacy Intake Agent and Cashier into Front Desk while preserving legacy aliases and audit attribution;
- split Super Admin platform governance from explicitly assigned Branch Manager operations;
- no routine operational intake, cashier, stock-movement or technician capabilities for Super Admin;
- refunds, voids, reversals, exceptional discounts and write-offs require an independent authorized Branch Manager; no self-approval;
- no implicit access to new branches.

The source branch's canonical policy test asserts that Super Admin does not have `finance.exception.approve`, while Branch Manager does. The source cash decision service rechecks that capability, rejects maker/checker self-approval, verifies the bill's branch and version, and revalidates active delivery state before execution. The page gate also restricts the decision route to Branch Manager/legacy Manager roles.

This is consistent with the recorded rule that Super Admin must not approve financial exceptions. It is source-branch evidence, not yet destination-branch implementation.

The source maps legacy role labels to canonical roles:
- `ADMIN` → `SUPER_ADMIN`
- `MANAGER` → `BRANCH_MANAGER`
- `INTAKE_AGENT` and `CASHIER` → `FRONT_DESK`

The compatibility migration expands the role ENUM without rewriting user rows. Still, mapping legacy `ADMIN` to global Super Admin must be reconciled with the explicit instruction not to silently promote accounts. Before importing the role model, document which existing ADMIN accounts are intended platform governors, preserve every account ID and branch assignment, and test that a legacy ADMIN alias cannot reach branch-operational or financial-approval capabilities.

## 4. Source audit completion record is not a substitute for review

Issue #68 is currently closed in GitHub, but its checklist remains unchecked and its final comment (4 December 2026, 12:11 UTC) says the exhaustive mutation-route/role-pairing, inactive-account/deactivated-branch and service-method reviews remain outstanding. This is a record inconsistency. Treat the detailed test evidence and remaining-gate comments as the actual audit boundary; do not infer complete coverage from the closed issue state alone.

The source branch's authorization work is extensive and has targeted regression evidence. It is not approved for wholesale import. The 167 differing shared files and destination-only CI/tests still require behavior-level reconciliation.

## 5. Decisions for the next WP-0 slice

1. Finish the pending staff-activity workflow result.
2. Compare the complete authentication/session, staff management, intake, tracking and branch-scope services between source and destination, including direct-route negative tests.
3. Decide the minimal safe subset of session hardening to port.
4. Prepare a least-privilege database-account transition note before changing migration tooling.
5. Build a role compatibility mapping table for all existing role values, including legacy ADMIN account handling, before importing the role migration.
6. Review email queue/outbox as a separate feature package; do not remove the existing destination security exclusions until the new design has its own tests.
7. Run all relevant workflows on the final reconciled tree before considering WP-0 complete.

## 6. Safety boundary

No application feature files were imported from `integrity-review-2026-12-04`. No schema or migration was executed. No user/role rows, grants, credentials, production data, branches or deployments were changed. PR #66 remains open, draft and unmerged, targeting `main`.
