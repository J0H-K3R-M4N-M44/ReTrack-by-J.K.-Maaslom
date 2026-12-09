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


## 7. Session-hardening reconciliation — implemented, CI pending

The portable session protections have now been applied to the destination `app/auth.php` without importing the source branch's canonical-role policy:

- Default response headers: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, and `Cache-Control: no-store, private`.
- An explicit `startAppSession(true)` opt-in permits same-origin framing and adds `Content-Security-Policy: frame-ancestors 'self'`. No existing destination call site was changed to opt into framing.
- `REPAIRTRACK_FORCE_SECURE_COOKIES=1` allows an operator to enforce Secure cookies behind a TLS-terminating proxy even when PHP does not receive the HTTPS server variable.
- Existing HttpOnly, SameSite=Lax, strict-mode, cookie-only transport, session name, idle timeout, CSRF behavior and destination role checks are retained.

A new `tests/session-hardening-contract.php` verifies the security-header contract, trusted TLS override, plain-HTTP local development behavior, and preservation of HttpOnly/SameSite/strict session settings. The integration security workflow now lints and executes this test.

Branch-scope invalidation was also selectively added:
- `accountScopeFingerprint()` includes assigned branch IDs, default assignment flags and branch active state.
- Successful login stores a scope fingerprint in the session.
- `currentAccount()` invalidates sessions when that live scope changes.
- `tests/branch-management.php` now tests invalidation after default-branch assignment changes and branch deactivation.

This scope check is additional session invalidation, not a replacement for per-request branch authorization in services. Existing sessions without the new fingerprint will be required to sign in again.

### CI runs for this slice

- [Integration security guardrails](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48260134020) — PASS, including syntax checks, the new session-hardening contract and existing integration guardrails; exact SHA `e8403c80d7a27817d9c87bd86e3314710ee1826d`.
- [Integration security guardrails after scope invalidation](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48260466649) — PASS; exact SHA `42747fa73b302ee1ca4b30615079c6310540ab70`.
- [Staff activity isolation](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48260501766) — running at report time; exact SHA `c56c1d438e5938c9e6b89206186d58b25dd44978`.
- [MVP dashboard usability regression](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48260502022) — running at report time; exact SHA `c56c1d438e5938c9e6b89206186d58b25dd44978`.

The scope-invalidation test is executed through the existing branch-management regression path. Do not mark that behavior fully verified until that workflow completes successfully.

## 8. Database least-privilege transition — review only

The source branch's database split is sound in principle but cannot be imported as an isolated `app/db.php` replacement. It changes the local configuration contract and affects CLI bootstrap, migrations, demo seeding and CI fixtures.

Destination currently:
- uses the configured runtime username/password for `getPDO()`;
- has `tools/migrate.php` call `getPDO()`;
- has `tools/setup_db.php` connect using the ordinary runtime username/password before the database exists;
- has a config example that documents only one MySQL account.

Source proposes:
- `getPDO()` for restricted runtime DML;
- `getMigrationPDO()` for schema upgrades, with no silent runtime-account fallback;
- `getSetupPDO()` for initial database creation/bootstrap;
- `migration_username/password` and `setup_username/password` in local configuration.

Do not change this until the complete call graph and every CI-generated `config/config.php` fixture are reconciled. In particular, several existing CI jobs create root-backed test configuration differently; a migration password omitted from one fixture would cause an unexpected failure under strict credential separation. The next database slice must update config examples, setup/migration/seed tools, docs, tests and workflow fixtures together. No credentials or grants have been changed.


## 9. Database credential separation — implemented, full CI rerun pending

The destination now separates connection roles:

- `getPDO()` remains the runtime application connection and uses only `username/password`.
- `getMigrationPDO()` requires explicit `migration_username/password`; no silent runtime fallback is allowed.
- `getSetupPDO()` requires explicit `setup_username/password` and connects before the application database exists.
- `tools/migrate.php` now uses the migration account.
- `tools/setup_db.php` now uses the setup account.
- `config/config.example.php` now defaults the runtime account name to `repairtrack_app` and documents the separate CLI credentials.
- `docs/migration-runner.md` documents account purpose, setup requirements and example grants.
- All CI-generated database config fixtures in the integration workflows now explicitly define migration credentials. The payment workflow's migration step also explicitly receives its isolated `MYSQL_PWD` environment.

A static `tests/db-connection-contract.php` now verifies the three connection helpers, fail-closed credential requirements, CLI tool routing, config example fields, and migration credentials in every CI workflow that generates `config/config.php`.

### CI correction history

The first CI attempts after changing the migration runner exposed missing migrator credentials in existing generated fixtures. These were configuration/test-fixture failures, not database data loss. The affected workflow fixtures were updated and the payment step now receives its environment variable. The corrected reruns completed successfully: [integration security guardrails](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48261460621) passed the database connection contract on SHA `530e66a5757cc448687f95674560015fa7df8298`; [staff activity isolation](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48261460805) passed migration, seeded-workflow, intake and QA checks on the same SHA; [PHP shop workflow checks](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48261390524) passed after the payment step received its explicit test credential environment on SHA `1800c6d873c12e18ca915ae20b792e55954cecf9`; [MVP regression](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48261004237) passed on SHA `c7be5317e6fbc75cb29a9ee1e11c5f58bcd4c8e1`; and [demand analytics browser acceptance](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48260995961) passed on SHA `ffc2e79fb9550d372c7b5b11efadf5b3e520da60`. Initial fixture failures were corrected and rerun successfully.

No real MySQL user, grant, local config, database or schema was changed. Operators must update their own ignored `config/config.php` with the three account settings before using the new setup/migration commands. The example runtime account name is `repairtrack_app`; the actual local account and password must be provisioned by the database administrator.


## 10. Canonical role policy foundation — added; service adoption remains open

The destination now contains the approved canonical role/capability policy and its unit/compatibility contracts:

- `app/authorization/policy.php` defines Super Admin, Branch Manager, Front Desk, Technician, Courier and Viewer capability sets.
- Super Admin receives platform governance capabilities only; no branch-operational, intake, billing, repair, inventory, delivery or financial-exception approval capability is granted.
- Branch/resource authorization is explicitly separate; global governance capabilities cannot pass the branch-scope helper.
- Legacy role aliases normalize without rewriting account rows or merging identities.
- Fresh schema and the additive `role_model_compatibility.sql` migration include canonical role values.
- The older `staff_workspace.sql` migration was corrected to preserve canonical role enum values rather than remove them during upgrades.
- Migration discovery/status output includes the role migration and customer request category migration.
- `tests/migrations.php` now downgrades only its disposable fixture enum, runs the migration, and verifies role rows and branch assignments remain unchanged.
- `tests/authorization-policy.php` freezes the capability matrix and sensitive deny pairs; `tests/role-migration-contract.php` guards the migration and legacy enum preservation.

### Important boundary

This is a policy/schema foundation only. Destination login, route gates, staff-management, console, payments, inventory and delivery services have not yet all adopted the capability API. Do not claim Super Admin is fully restricted throughout the application until those consumers and direct-route tests are reconciled. The legacy `ADMIN` alias maps to `SUPER_ADMIN` inside the new policy helper, but no account rows were changed and the current destination auth flow has not yet been switched to canonical role enforcement.

### CI evidence and discovered migration defect

- [Canonical policy and migration static contracts](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48263280316) — PASS on SHA `a69dd8c49b57aea39b3660a254e2cd0fcc18a348`.
- [Staff activity/migration regression](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48263133882) — PASS on SHA `9eb19a84d800e94723b61a955ba82e09f13bde1f`.

The first full migration runs found that `staff_workspace.sql` removed the canonical enum values added by the new role migration. The older migration now retains all canonical values, and the role contract test checks that it cannot regress. The corrected full reruns passed: [payment/pickup checks](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48263326353) on SHA `aaddff4decaaa46823e04c2551e38107282c126b`, [MVP browser/regression checks](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48263337066) on SHA `7213c52baa1b2b4e9b44806185c318cb2590060e`, and [staff activity/migration checks](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/48263340916) on SHA `d1bb8f1779256d3881c885de4db04d2ebca50c5e`. The earlier failures are retained as evidence of the regression the corrected migration now prevents.
