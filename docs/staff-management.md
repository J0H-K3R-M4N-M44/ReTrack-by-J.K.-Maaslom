# Staff account governance

## Responsibility split

- Super Admin has read-only visibility across the staff directory. Super Admin cannot create, edit, deactivate, reactivate, or reassign ordinary staff accounts.
- Super Admin creates branches and appoints the initial Branch Manager as part of branch setup.
- Branch Managers create and administer ordinary staff assigned exclusively to their one active branch.
- Ordinary staff cannot administer staff accounts or grant elevated roles.

Branch Managers may assign Front Desk, Technician, Courier, and Viewer roles. They cannot create or promote another Branch Manager, create a Super Admin, or assign a user to another branch.

## Branch Manager onboarding

1. Super Admin opens Branch Management and starts a new branch.
2. Super Admin supplies the branch profile and initial manager name and email.
3. The system validates both records.
4. The branch, inactive manager account, single-branch assignment, activation token, and audit records are committed in one database transaction.
5. The manager receives a one-time activation link that expires after 24 hours. The account remains inactive until the manager chooses a password and activates it.
6. If any database or audit write fails, the entire operation rolls back.

## Staff lifecycle

Branch Managers create ordinary staff, assign permitted roles, update identity and role details, deactivate accounts while preserving history, and issue replacement activation links for inactive accounts. Staff invitations remain inactive until activation. Only a hash of the one-time activation token is stored.

## Enforcement

- `admin/staff.php` rejects Super Admin POST requests.
- `app/staff/repository.php` rejects Super Admin staff mutations even when invoked outside the page.
- Branch Managers must have exactly one active branch assignment.
- Target staff must belong exclusively to the manager's branch. Shared, cross-branch, manager, and platform accounts are excluded.
- New branch creation must use `branchCreateWithManager()`. `branchSave()` rejects new-branch creation without an initial manager.

## Regression tests

- `tests/staff-management.php`: service permissions, branch scope, activation, stale edits, rollback, and Super Admin mutation denial.
- `tests/staff-browser.mjs`: read-only Super Admin oversight and Branch Manager staff lifecycle.
- `tests/branch-management.php`: atomic branch/manager creation, assignment, audit, validation, and rollback.
- `tests/branch-management-browser.mjs`: review flow, manager invitation, branch directory, map, and responsive layout.

These are automated disposable-database/browser checks, not local XAMPP UAT or production deployment sign-off.