# Integration Reconciliation Register

**Status:** Reconciled & Verified (Gate A + Gate B passed locally on disposable MariaDB 10.4 / PHP 8.2 / Node 24)  
**Destination:** `integrate-main-features`  
**Destination baseline:** `cb271ce`  
**Sources fused:** `integrity-review-2026-12-04` (`e3f7f28`) + `Legacy-Main` (`3f00c8b`)  
**Reconciliation date:** 24 December 2026

## 0. Completed Reconciliation Summary (24 Dec 2026)

1. **Three-Way Fusion on `integrate-main-features`:** Imported all hardened endpoints, migrations, mail queue, customer inbox, intake suggestions, offline Leaflet map/tiles, and regression suites from `integrity-review-2026-12-04` (`e3f7f28`) plus `docs/REPAIRTRACK.docx` and multi-format MBTiles support from `Legacy-Main` (`3f00c8b`), while preserving all destination-only docs, CI workflows, motion/theme contracts, and security guardrails. Removed obsolete `docs/wireframes/*`.
2. **Security-First Conflict Resolutions:**
   - **`api/tiles.php`:** Combined `Legacy-Main` PNG/JPEG/WebP magic-byte MIME detection (`$detectMime`) and dual TMS/XYZ MBTiles lookup (`tile_row IN (?, ?)`) with `integrity-review-2026-12-04`'s prohibition on unauthenticated disk writes (caching remains restricted to authenticated, CSRF-protected, rate-limited `api/cache_viewport_tiles.php`), plus `X-Content-Type-Options: nosniff` and MIME verification on live OSM fallback. Covered by new `tests/tiles-security-contract.php`.
   - **`app/sms.php`:** Fixed Semaphore PH transport from `GET` (which leaked `apikey` in query strings) to explicit `POST` with `application/x-www-form-urlencoded` body.
   - **`css/workspace-design.css` & `tests/theme-token-static.mjs`:** Preserved P1/P2 motion tokens and reduced-motion rules (`tests/staff-motion-static.mjs`) alongside the 5-theme (`ember`, `tide`, `linen`, `slate`, `forest`) drawer/modal workspace styles.
   - **`tests/integration-security-guardrails.php` & `.github/workflows/integration-security-guardrails.yml`:** Upgraded from pre-redesign file-exclusion placeholders to active security-contract checks across password-reset serialization/redaction, courier/tracking access control, tile MIME/no-disk-write/rate-limit bounds, `php://input` CSRF coverage, SMS POST transport, and clean webroot.
   - **CI Workflows & Test Determinism:** Standardized `'migration_password' => getenv('MYSQL_PWD') ?: 'root'` across all CI workflows (`tests/db-connection-contract.php` passing) and randomized the portal-code limiter probe key in `tests/tracking-security.php` to eliminate repeat-run lock flakes.
3. **Verification Results:**
   - **Gate A (Static, Syntax & Security Contracts):** 174 PHP files linted (0 errors), 64 JS/MJS files syntax-checked (0 errors), 19/19 Node & PHP static/security/contract suites passed (`security-output-sinks`, `route-security-inventory`, `post-form-csrf-contract`, `ci-workflow-contract`, `theme-token-static`, `staff-motion-static`, `integration-security-guardrails`, `tiles-security-contract`, `session-hardening-contract`, `db-connection-contract`, `authorization-policy`, `auth-role-compatibility`, `role-migration-contract`, `financial-exception-migration-contract`, `ticket-receipt-presentation`, `demo-seeder-contract`, `mail-security-contract`, `learning-center-contract`, `database-preflight-contract`).
   - **Gate B (Disposable MySQL / MariaDB Integration):** 38/38 suites passed across isolated disposable databases (fresh schema integrity, migrations, demo constraints, intake/concurrent reset, tracking security, payment/pickup, checkout concurrency, branch/staff governance, consoles, quotes, customer interactions, part requests, storage locations, COD delivery, all 9 inventory/stock suites, staff activity, device handovers, admin audit history, ticket issuance, notification delivery, full single-ticket lifecycle journey, and real loopback SMTP stub dialogue).

## 1. Purpose

This register controls the reconciliation of the selected source branch into `integrate-main-features`. The two branches have unrelated Git histories. A conventional pull/merge cannot be assumed safe. The register records what differs and the preservation rules before application code is combined.

## 2. Exact tree inventory

Counts below include Git blob files only. The raw recursive Git tree responses contained 375 and 330 entries respectively because they also include directory entries.

| Measure | Count |
|---|---:|
| Source files | 333 |
| Destination files | 291 |
| Shared paths with identical blob content | 68 |
| Shared paths with different blob content | 167 |
| Source-only paths | 98 |
| Destination-only paths | 56 |

The totals reconcile: 68 identical + 167 different + 98 source-only = 333 source files; 68 identical + 167 different + 56 destination-only = 291 destination files.

## 3. Preservation rules

1. Do not force-update either branch.
2. Preserve all 56 destination-only paths until each has an explicit disposition.
3. Review all 98 source-only paths for dependencies, runtime configuration, migration order, authorization and test coverage before import.
4. Review all 167 differing shared paths by behavior and contract, not merely by file size or modification date.
5. Do not overwrite destination-only documentation or tests simply because the source branch is newer.
6. Do not execute migrations, seeders, cleanup scripts or database setup commands as part of Git reconciliation.
7. Keep PR #66 separate: it is an open, draft, unmerged PR from the source branch to `main`, not a PR targeting this destination.
8. After any reconciliation commit, verify the exact new SHA and run destination CI. Source-branch CI is not evidence for the merged tree.

## 4. Destination-only inventory — preserve pending review

These paths exist only on `integrate-main-features` at the baseline.

### CI and tests

- `.github/workflows/integration-security-guardrails.yml`
- `tests/integration-security-guardrails.php`
- `tests/staff-motion-browser.mjs`
- `tests/staff-motion-static.mjs`
- `tests/theme-token-static.mjs`
- `tests/theme-visual-browser.mjs`

### Documentation and design artifacts

- `docs/admin-milestone.md`
- `docs/branch-cleanup.md`
- `docs/branch-map.md`
- `docs/cod-delivery-design.md`
- `docs/code-style.md`
- `docs/consolidation-checks.md`
- `docs/current-vs-simplified.md`
- `docs/customer-tracking.md`
- `docs/database-demo.md`
- `docs/design-system.md`
- `docs/home-content.md`
- `docs/hosted-pilot-verification-2026-11-22.md`
- `docs/intake-maintenance.md`
- `docs/integration-security-remediation.md`
- `docs/interface-wireframe.md`
- `docs/main-release.md`
- `docs/main-snapshot-integration-review.md`
- `docs/main-snapshot-path-inventory.md`
- `docs/migration-runner.md`
- `docs/motion-specification.md`
- `docs/mvp-accessibility-review.md`
- `docs/mvp-deployment-security-register.md`
- `docs/mvp-recovery-rehearsal.md`
- `docs/mvp-stabilization.md`
- `docs/mvp-test-report.md`
- `docs/mvp-uat-checklist.md`
- `docs/mvp-windows-acceptance-handoff.md`
- `docs/payment-and-handover.md`
- `docs/quote-and-approval.md`
- `docs/release-webroot-guardrail.md`
- `docs/repair-parts-request-workflow.md`
- `docs/requirements-traceability-current.md`
- `docs/requirements-traceability.md`
- `docs/role-overviews-and-tooltip-interactions.md`
- `docs/selective-feature-import-register.md`
- `docs/staff-consoles.md`
- `docs/staff-storage-locations.md`
- `docs/staff-workspace.md`
- `docs/system-gaps.md`
- `docs/ticket-issuance.md`
- `docs/ui-ux-consistency-refinement.md`
- `docs/ui-ux-research-traceability.md`
- `docs/visual-design-spec.md`
- `docs/visual-reference-board.md`
- `docs/visual-reference-board.svg`
- `docs/visual-research-transition-master-plan.md`
- `docs/wireframes/index.html`
- `docs/wireframes/wireframe.css`
- `docs/wireframes/wireframe.js`
- `docs/workflow-blueprint.md`

The destination-only test suite and CI workflow must be inspected for unique assertions and dependencies before deciding whether the source CI should replace, extend or run alongside them.

## 5. Source-only runtime and support inventory — inspect before import

The following 46 non-documentation/non-test paths exist only on the source branch:

### CI

- `.github/workflows/integrity-ci.yml`

### Authorization, communication and customer inbox

- `app/authorization/policy.php`
- `app/customer/inbox.php`
- `app/mailer.php`
- `app/notify.php`
- `app/sms.php`
- `app/status_labels.php`
- `admin/customer-inbox.php`
- `admin/mail_outbox.php`
- `admin/cash-exceptions.php`
- `views/console/customer-inbox.php`

### APIs and maps

- `api/all_courier_locations.php`
- `api/cache_viewport_tiles.php`
- `api/courier_location.php`
- `api/get_location.php`
- `api/tiles.php`
- `tools/cache_offline_tiles.php`
- `js/leaflet-offline-map.js`
- `assets/css/leaflet.css`
- `assets/js/leaflet.js`

### Migrations

- `database/migrations/audit_events_append_only.sql`
- `database/migrations/courier_locations.sql`
- `database/migrations/customer_interaction_message_visibility.sql`
- `database/migrations/customer_interaction_response_state.sql`
- `database/migrations/customer_interaction_waiting_internal_state.sql`
- `database/migrations/financial_exception_approvals.sql`
- `database/migrations/mail_delivery_queue.sql`
- `database/migrations/mail_delivery_queue_branch_staff_template.sql`
- `database/migrations/role_model_compatibility.sql`

### Operations and local test support

- `tools/database_preflight.php`
- `tools/local_test_runner.php`
- `tools/process_mail_queue.php`
- `tools/redact_mail_outbox.php`
- `tools/seed_demo.php`

### UI and static assets

- `assets/hero-workshop.jpg`
- `assets/services-repair.jpg`
- `assets/js/jsqr.min.js`
- `css/landing-refresh.css`
- `css/tracking-page.css`
- `js/password-reset.js`
- `js/qr-scanner.js`
- `js/rt-tour.js`
- `js/vendor/sweetalert2.all.min.js`
- `js/workspace-drawer.js`
- `js/workspace-modal.js`
- `views/payments/exceptions.php`

The remaining source-only paths are 24 documentation files and 28 test files. Their exact inventory is available in the source branch tree at the source baseline SHA above. Do not infer that an unlisted path is unused.

## 6. Shared-path differences by area

| Area | Differing shared files |
|---|---:|
| Admin routes | 26 |
| Application services | 33 |
| Database schema/migrations | 2 |
| Tests | 55 |
| Views | 13 |
| Tools | 4 |
| CSS (including asset CSS) | 12 |
| JavaScript (including vendor assets) | 9 |
| GitHub workflows | 5 |
| Root-level files | 3 |
| Other | 5 |
| **Total** | **167** |

High-risk shared paths include `app/auth.php`, `app/db.php`, `app/intake/repository.php`, `app/intake/issuance.php`, `app/public/tracking.php`, `app/payments/repository.php`, `app/quotes/repository.php`, `app/staff/branches.php`, `database/schema.sql`, `tools/migrate.php`, `tools/migration_support.php`, `admin/login.php`, `admin/transfers.php`, `views/intake/create.php`, `views/public/tracking.php` and `views/workspace/navigation.php`.

## 7. Verification baseline

- Source branch head `ff192012b94cde0354f6ec1c87f5380e6151f755`: the exact-head required integrity CI workflow run `48255356098` completed successfully. This validates that source SHA only.
- Source application-code checkpoint `f06dc64e4da531bf80eb616c55b85fac55560c55`: three reported exact-head workflows completed successfully, as recorded in draft PR #66. This is an earlier code checkpoint than the current source head.
- Destination baseline `7da4e64861cd79b55ccdbb9c00afe4190f0fbd8c`: no push workflow run or combined status was returned by the repository API during this inventory.
- The documentation-only destination commits that adopted this register and recovery plan do not establish application-code test results.
- No local XAMPP, browser, production host or customer-data verification was performed by this inventory.

## 8. Recommended reconciliation sequence

1. Inspect the destination-only CI workflow and five destination-only tests; identify what assertions they uniquely protect.
2. Compare source/destination authorization, authentication, DB connection and session code.
3. Compare schema and migration runner; build a migration dependency/compatibility matrix. Do not run migrations.
4. Compare intake, ticket/device relationships, customer tracking and acknowledgment evidence.
5. Compare quotes, payments, financial exceptions, transfers, inventory and custody workflows.
6. Compare email/SMS queue, customer inbox and notification privacy.
7. Compare role workspaces, navigation, learning center, tours, responsive styles and landing/tracking presentation.
8. Reconcile workflow files and test suites; run all relevant tests on the exact resulting commit.
9. Only then create a reviewed integration commit/PR. Keep `main` and PR #66 untouched.

## 9. Change log

| Date | Change |
|---|---|
| 2026-12-09 | Initial exact file-level tree inventory for the selected source and destination branches. Documentation only; no application code was copied or overwritten. |
