# Branch management

## Scope

The administrator branch directory provides the first real branch-profile workflow. It is separate from storage-location setup: a branch is an organization/workshop location; a bin or workbench is a physical custody point inside a branch.

The current implementation supports:

- Create a branch with a unique code, name, address, phone and email.
- Review details before writing.
- Edit an existing branch profile.
- Activate or deactivate a branch without deleting its history.
- Audit create, update, deactivate and reactivate actions.
- Reject stale profile submissions using a fingerprint of the stored branch values.
- Keep the page administrator-only and reject invalid CSRF or expired/replayed forms.
- Block deactivation while the branch has open repair tickets or active staff assignments.

## Safety boundaries

- Branch records are never physically deleted.
- Existing repair, custody, payment and audit records are retained.
- Deactivation does not automatically move tickets, staff, inventory or storage locations.
- Staff must be reassigned/deactivated and open repairs completed/transferred before deactivation.
- This does not yet provide a branch transfer wizard, branch-specific operating hours, service coverage, map coordinates or Google Maps display.

## Acceptance

The disposable-database regression checks profile validation, create/update, stale-write rejection, active-staff deactivation denial, deactivate/reactivate and audit history. The Playwright scenario exercises the administrator page, review/save flow, edit, deactivation/reactivation, CSRF rejection and 390px/320px overflow checks. CI evidence is required before marking the milestone accepted.

## Next map milestone

Add optional latitude/longitude fields with validation and a reversible schema migration. The branch directory can then display a local, non-secret location map and offer a Google Maps directions/search link. Do not embed a live Google Maps API key in source control. Until the coordinates and map UI are implemented and tested, the assigned Google Maps branch-simulation requirement remains incomplete.
