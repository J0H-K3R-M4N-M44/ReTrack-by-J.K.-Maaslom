# Branch management

## Scope

The administrator branch directory provides the first real branch-profile workflow. It is separate from storage-location setup: a branch is an organization/workshop location; a bin or workbench is a physical custody point inside a branch.

The current implementation supports:

- Create a branch with a unique code, name, address, phone and email.
- Review details before writing.
- Edit an existing branch profile.
- Activate or deactivate a branch without deleting its history.
- Store optional verified latitude/longitude values and show all geocoded branches together on one shared Leaflet/OpenStreetMap map, with a Google Maps navigation link for each branch.
- Audit create, update, deactivate and reactivate actions.
- Reject stale profile submissions using a fingerprint of the stored branch values.
- Keep the page administrator-only and reject invalid CSRF or expired/replayed forms.
- Block deactivation while the branch has open repair tickets or active staff assignments.

## Coordinate migration rollback

The coordinate migration adds two nullable columns and does not rewrite existing branch records. The preferred rollback is an **application rollback only**: restore the prior application revision while leaving `latitude` and `longitude` in the database. Older application code can ignore these nullable columns, and this preserves any coordinates entered after the migration.

Do not drop either column as part of routine rollback. Dropping them destroys saved coordinates. If a schema-level rollback is specifically required, first take and verify a database backup, export the complete branch coordinate set keyed by `branch_id`, and verify the export row count and checksum. Only then, during a write-paused maintenance window, may an operator remove the columns. Retain the export with the backup and restore the columns plus values before deploying any revision that expects them. This is a manual recovery procedure, not an automatic down-migration.

Example preservation query (run against the selected RepairTrack database and store the output securely):

```sql
SELECT branch_id, branch_code, latitude, longitude
FROM branches
ORDER BY branch_id;
```

After an application-only rollback, verify that the previous application can load the branch directory and that branch records, tickets, staff assignments and audit history remain intact. Do not use test coordinates as real branch data.

## Safety boundaries

- Branch records are never physically deleted.
- Existing repair, custody, payment and audit records are retained.
- Deactivation does not automatically move tickets, staff, inventory or storage locations.
- Staff must be reassigned/deactivated and open repairs completed/transferred before deactivation.
- Coordinates are optional and must be confirmed from the actual shop location; the project does not guess a location from the town/address.
- This does not yet provide a branch transfer wizard, branch-specific operating hours or service coverage.

## Acceptance

The disposable-database regression checks profile and coordinate validation, create/update, coordinate persistence, stale-write rejection, active-staff deactivation denial, deactivate/reactivate and audit history. The migration runner adds nullable coordinate columns to existing databases. The Playwright scenario exercises the administrator page, review/save flow, edit, deactivation/reactivation, invalid and missing coordinates, multiple markers on one shared map, CSRF rejection and 390px/320px overflow checks. The browser suite uses a controlled Leaflet stub because external requests are blocked in CI; this verifies map initialization and marker data, not live tile delivery. CI evidence is required before marking the milestone accepted.

## Remaining branch work

Add real verified coordinates for the actual Sogod service locations once those locations are confirmed. Do not invent or reuse test coordinates as production branch data. Do not embed a Google Maps API key in source control. The shared map uses Leaflet with OpenStreetMap tiles and requires external network access for the library and map tiles. The branch list and Google Maps links remain available if those requests are blocked. OpenStreetMap attribution is displayed on the interactive map. The Google Maps links open the selected branch coordinates; they do not embed a Google map.
