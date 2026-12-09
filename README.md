# RepairTrack

RepairTrack is a PHP/MySQL student EDP project for managing computer repairs across assigned store branches. This repository branch is a development/integrity-review candidate, not a production release declaration.

**Current working branch:** integrity-review-2026-12-04  
**Status date:** 5 December 2026  
**Deployment:** Not authorized or verified. The older hosted pilot's deployed commit and host configuration are unknown.

## Start here

- [Recovery control plan](docs/REPAIRTRACK_RECOVERY_CONTROL_PLAN.md) — **read this first before any recovery work**; consolidated flaw register, non-negotiable invariants, phased plan, verification gates and memory-reset handoff.
- [Current system status](docs/current-system-status.md) — implemented, partial, planned and out-of-scope features.
- [Role permissions and workflows](docs/role-permissions-and-workflows.md) — canonical role boundaries and operational workflows.
- [Security controls and limitations](docs/security-limitations.md) — source controls, residual risks and environment evidence still required.
- [Database and migration requirements](docs/database-and-migrations.md) — fresh install, credential separation, safe upgrades and recovery.
- [Automated test coverage and CI evidence](docs/test-coverage-and-ci.md) — test map and exact CI evidence.
- [Local XAMPP test runner](docs/local-xampp-test-runner.md) — safe CLI-only first-pass checks and report sharing.
- [CI integrity and release acceptance](docs/ci-integrity-and-release-acceptance.md) — workflow gate and release criteria.
- [Database privileges, backups and retention](docs/database-privileges-and-retention.md) — least-privilege account baseline and unapproved retention proposal.
- [Project milestone roadmap](docs/project-milestone-roadmap.md) — outstanding work and sequencing.
- [EDP scope reconciliation](docs/edp-scope-reconciliation.md) — disposition of optional feature proposals; no feature expansion without an approved requirement.
- [GUI audit and redesign plan](docs/gui-audit-and-redesign-plan.md) — complete screen inventory, audit method, safeguards and provisional redesign priorities; no interface changes until audit approval.

## Requirements

- PHP 8.1 or newer.
- MySQL 8.0.16 or newer; InnoDB required.
- PHP extensions: pdo_mysql, mbstring, ctype and fileinfo.
- Apache or another PHP-capable web server configured with equivalent private-path and deny rules.
- Node/Playwright/Chromium only for browser regression tests.

The CI environment is disposable and synthetic. It does not establish compatibility with an uninspected host.

## Local setup and database safety

1. Provision a dedicated empty database and separate runtime, migration and one-time setup accounts.
2. Copy config/config.example.php to the ignored config/config.php and configure credentials and private evidence paths. Never commit secrets.
3. For a fresh local schema, use the repository setup tooling. Seed only the synthetic demo fixture when needed.
4. For an existing database, read [database and migration requirements](docs/database-and-migrations.md) and [migration runner instructions](docs/migration-runner.md). Back up both SQL data and private evidence before an authorized migration.
5. Never import the fresh schema over an existing operational database. Never run fixture tests against real customer data.

## Approved role model

The canonical roles are SUPER_ADMIN, BRANCH_MANAGER, FRONT_DESK, TECHNICIAN, COURIER and VIEWER. Legacy ADMIN, MANAGER, INTAKE_AGENT and CASHIER values are compatibility aliases only. Role capability does not replace active branch/resource authorization. See [role permissions and workflows](docs/role-permissions-and-workflows.md).

## Project and release boundaries

This is a student EDP project, not a hardened public service. Manual UAT is deferred under the current manpower constraint; automated tests are the available verification path, not proof of production safety. Do not expose real customer data or deploy based only on green CI.

No merge to the default branch, production migration, deployment, live grant change or production/customer-data operation is authorized by the current integrity review. Host/provider controls must remain explicitly unverified until an operator supplies evidence.


## Synthetic demo database

Prepare the complete fictional workflow dataset in the isolated `repairtrack_demo` database with `php tools/seed.php`. Configure the separate `setup_username` and `setup_password` credentials first. The seeder refuses populated databases and never drops or truncates data. See [Automated demo seeder](docs/demo-seeder.md) for setup and safety details.
