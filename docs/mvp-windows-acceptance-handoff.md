# RepairTrack — Windows/XAMPP acceptance and recovery handoff

**Prepared:** 22 November 2026. **Updated:** 30 November 2026. **Status:** INSTRUCTIONS ONLY — no Windows/XAMPP test or human UAT sign-off has been performed. This document complements the disposable Linux SQL/evidence restore and the [34-case manual UAT checklist](mvp-uat-checklist.md).

**Exact application build to test:** branch `MVP-Cross-Role-Browser-Evidence-2026-11-29`, application source commit `01e0068c36a89a935ba8a4a9573f9f9a42221984`. Latest full dashboard/public/branch/full-journey CI passed in [run 46350268506](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350268506), and payment/pickup/COD CI passed in [run 46350268509](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350268509), both at branch checkpoint `f486fe5e64238d9cdd0a011509f76bcc91dac859`. These commits after application source `01e0068c36a89a935ba8a4a9573f9f9a42221984` modify workflow/documentation files only; no PHP, SQL, CSS, JS or browser-test source changed. Test the exact application source commit below. If application code changes, stop and record/review the new SHA before testing.

**Scope for this manual pass:** execute all 34 cases in the UAT checklist across customer intake/portal, technician repair and QA, estimate decisions, cashier/pickup, COD delivery/remittance, role and branch isolation, history/status board, mobile navigation and accessibility. Include role-specific overviews for Manager, Intake Agent, Technician, Courier, Cashier and Viewer; confirm Admin remains on its operations overview. Keep the shell as the reviewed screenshot baseline. Do not add layout redesign requests unless an actual defect blocks a task.

## 1. Prepare an isolated fictional installation

Use only a specifically authorized, disposable XAMPP setup. Use fictional device, contact, staff and receipt records only. Record PHP and MySQL versions, Windows version, browser, operator and test start time.

1. Create a **new** folder under `C:\xampp\htdocs\RepairTrack-UAT`, separate from every working project. In Git Bash:
   ```bash
   git clone --branch MVP-Cross-Role-Browser-Evidence-2026-11-29 https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom.git /c/xampp/htdocs/RepairTrack-UAT
   cd /c/xampp/htdocs/RepairTrack-UAT
   git checkout --detach 01e0068c36a89a935ba8a4a9573f9f9a42221984
   git rev-parse HEAD
   ```
   The last command **must** print `01e0068c36a89a935ba8a4a9573f9f9a42221984`. This is the tested application-source checkpoint; later CI-only/documentation commits are deliberately not included in the local application checkout. Do not test a moving branch head or reuse a real shop database.
2. Create private folders outside `htdocs`, for example `C:\repairtrack-private-test\intake` and `C:\repairtrack-private-test\inventory`. Give the PHP/Apache account write access. Do not put uploads or backups inside the project or web root.
3. In MySQL Workbench, create a new empty schema named `repairtrack_test_xampp` and a test-only database user with privileges limited to that schema. Never point this process at an existing `repairtrack` or `repairtrack_test_operator` database.
4. Open a **temporary copy** of `database/schema.sql` in Workbench. In that copy only, change the initial `CREATE DATABASE IF NOT EXISTS repairtrack` and `USE repairtrack` statements to `repairtrack_test_xampp`; execute the edited copy against the new schema. Do not commit the edited schema. Do not use `tools/setup-db.php` or `tools/setup-db.sh` here: they intentionally require the database name `repairtrack`. Do not run `tools/seed.php`: it also refuses any database other than `repairtrack`.
5. Copy `config/config.example.php` to ignored `config/config.php`. Set `database` to `repairtrack_test_xampp`, the test-only username/password, `app_url` to `http://localhost/RepairTrack-UAT`, and both private storage paths. Generate a fresh private key:
   ```bash
   /c/xampp/php/php.exe -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
   ```
   Put the 64-character result in `intake_hmac_key`. Keep it private and stable. Never commit, paste or screenshot it.
6. In Workbench, add one fictional active branch and three storage locations:
   ```sql
   INSERT INTO branches (branch_code, branch_name, address, phone)
   VALUES ('UAT-SOGOD', 'Sogod UAT Workshop', 'Fictional test address', '09000000000');
   SET @uat_branch = LAST_INSERT_ID();
   INSERT INTO storage_locations
     (branch_id, location_code, location_name, location_type)
   VALUES
     (@uat_branch, 'INTAKE', 'Receiving', 'BRANCH_BIN'),
     (@uat_branch, 'BENCH', 'Repair bench', 'WORKBENCH'),
     (@uat_branch, 'PICKUP', 'Pickup counter', 'BRANCH_BIN');
   ```
   Run this only once on the new empty schema.
7. In Git Bash, create the first administrator interactively:
   ```bash
   cd /c/xampp/htdocs/RepairTrack-UAT
   /c/xampp/php/php.exe tools/create_admin.php
   ```
   Use a fictional email and a unique password of at least 12 characters. The administrator is assigned to active branches already in the schema, which is why the branch is created first.
8. Start Apache and MySQL in XAMPP. Open `http://localhost/RepairTrack-UAT/admin/login.php`. Sign in, create fictional staff accounts through Staff management, then create fictional intake records through the application. Use the private folders for test uploads. Record errors without passwords, portal PINs, tokens or private images.

## 2. Human acceptance and accessibility

Execute [UAT-01 through UAT-34](mvp-uat-checklist.md). All 34 cases are in scope. UAT-27 through UAT-34 cover the fixed mobile dock, responsive cashier/history records, status-board reading order, role landings, role/branch metric semantics, collapsed icon labels, metric help and theme consistency. Use appropriate role-based accounts and a separate anonymous customer session. For each scenario, record role, test machine/browser, actual result, status (Not run / Pass / Fail / Blocked), redacted screenshot/issue ID, tester and retest result. A CI green check does not count as a human sign-off.

Test touch screens at 320/360/390/768/1440 CSS pixels, keyboard-only Tab/Shift-Tab/Enter/Escape, no-JavaScript where supported, and at least one real screen reader (NVDA on Windows or VoiceOver on mobile). For this phase, verify that collapsed navigation labels do not become the only way to identify a link: the accessible name must remain available to the screen reader even when the visual label is hidden. Include staff mobile More menu, no-JavaScript fallback, customer code/PIN, signed issuance, protected quote/cash forms, and sign-out/back-button behavior.

**Block acceptance** if identity/branch checks can be bypassed, customer notes leak, issuance bypasses signed evidence, money/stock ledgers disagree, unpaid pickup succeeds, private evidence becomes public, or keyboard access prevents a critical task.

## 3. Recovery rehearsal — only with a new destination

Before backing up, stop fictional shop activity for a maintenance window: a MySQL consistent snapshot alone does **not** synchronize uploads to independent private evidence folders while uploads continue.

- Create a new access-controlled backup folder outside the web root. Use a reviewed, version-appropriate `mysqldump` command with `--single-transaction --quick --routines --triggers --events --hex-blob` and an interactive test-only account. Avoid putting database passwords on command lines or in scripts. Validate nonempty output and encoding.
- Copy both private evidence folders separately; record SHA-256 hashes of each file with a PowerShell command such as `Get-FileHash -Algorithm SHA256 <file>`. Preserve filenames. Keep backups private and encrypted. Back up the original secret HMAC key separately under authorized secret-handling procedures.
- Confirm that the proposed restore database **does not exist** before attempting anything destructive. Create a uniquely named *new* restore schema, inspect the dump for embedded `CREATE DATABASE` or `USE` statements and rewrite them to that schema before import. **Never restore on top of the source**.
- Restore the private files to **new** directories outside `htdocs`, and configure a separate copy of the application to use the restored database and folders. Protect the copy of the HMAC key rather than publishing it.
- Compare source and restored table names/counts, issued and closed tickets, paid bill totals, ticket status events and custody, referenced signature/condition-photo paths, inventory evidence references and SHA-256 hashes. Test HTTP denial of direct private file access.
- Re-run a customer tracking code/PIN check and role-isolated staff access against only the restored environment, then record the actual elapsed time, errors and approved recovery objectives.

The latest current-branch disposable CI rehearsal [run 46350268506](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350268506), at checkpoint `f486fe5e64238d9cdd0a011509f76bcc91dac859`, restored **56 tables** with matching names/counts, the closed ticket, PHP 3,025 ledger, returned custody, database-linked intake evidence and exact private-file hashes. This is a disposable Linux CI result; it does not prove that an arbitrary Windows machine or an actively used production database can be restored.

## 4. Human decision register

| Gate | Evidence to collect | Current status |
| --- | --- | --- |
| UAT sign-off | Actual UAT-01..34 results, named testers and retested blockers | **Not run** |
| Staff/screen-reader accessibility | Keyboard and screen-reader test notes and screenshots | **Not run** |
| Windows/XAMPP recovery | Operator log without secrets, SHA-256 comparison, SQL/finance/custody reconciliation, restore duration | **Not run** |
| Integrate a release candidate | Independent review, all 34 UAT cases dispositioned, Windows/XAMPP smoke + restore sign-off, real screen-reader review, current CI and explicit owner approval | **Pending — do not merge** |
| Production deployment | Privacy/security, restore policy and maintenance approval | **Not approved** |

See [MVP test report](mvp-test-report.md), [accessibility review](mvp-accessibility-review.md), [recovery evidence](mvp-recovery-rehearsal.md), [role-overview and tooltip phase](role-overviews-and-tooltip-interactions.md), and [draft PR #62](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/pull/62). The optional partial-device transfer [PR #55](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/pull/55) remains deferred.


## Integration security addendum — UAT-35 through UAT-40

The integration branch adds six security-boundary scenarios to the existing 34-case checklist. On an authorized disposable Windows/XAMPP copy, execute [UAT-35 through UAT-40](mvp-uat-checklist.md) in addition to UAT-01 through UAT-34. They cover reset-email token handling, customer live-GPS exclusion, map/tile boundary, JSON POST CSRF, SMS credential transport and release-root research-file exposure.

The static integration guardrail suite passed 24 checks in [CI run 47036207688](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47036207688). This does not replace the Windows/XAMPP run: verify the actual checkout SHA, web root, private storage paths, mail transport and server routing on the disposable host. Keep all scenarios marked Not run until a human operator executes them and records evidence. No live host inspection, customer-data access, production deployment or real SMS/email blast is authorized by this addendum.
