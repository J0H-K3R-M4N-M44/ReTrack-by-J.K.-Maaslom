# Branch management

## Scope

The Super Admin global branch directory provides the branch-profile governance workflow. Branch Managers cannot create, edit, activate, deactivate or globally list branches. It is separate from storage-location setup: a branch is an organization/workshop location; a bin or workbench is a physical custody point inside a branch.

The current implementation supports:

- Create a branch with a unique code, name, address, phone and email.
- Review details before writing.
- Edit an existing branch profile.
- Activate or deactivate a branch without deleting its history.
- Store optional verified latitude/longitude values and show all geocoded branches together on a Google Maps JavaScript API map, with a Google Maps directions link for each branch.
- Audit create, update, deactivate and reactivate actions.
- Reject stale profile submissions using a fingerprint of the stored branch values.
- Keep both the page and direct branch service reads/writes Super-Admin-only, and reject invalid CSRF or expired/replayed forms.
- Do not automatically assign Super Admin accounts to branches. Global governance does not imply operational branch membership; operational access requires an explicit, separately managed assignment.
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

The disposable-database regression checks profile and coordinate validation, create/update, coordinate persistence, stale-write rejection, active-staff deactivation denial, deactivate/reactivate and audit history. The migration runner adds nullable coordinate columns to existing databases. The Playwright scenario exercises the Super Admin page, review/save flow, edit, deactivation/reactivation, invalid and missing coordinates, multiple markers on one shared map, CSRF rejection and 390px/320px overflow checks. The browser suite uses a controlled Google Maps API stub because external requests are blocked in CI; this verifies map initialization, marker count, popup content and fallback behavior, not live Google map delivery. CI evidence is required before marking the milestone accepted.

## Remaining branch work

Add real verified coordinates for the actual Sogod service locations once those locations are confirmed. Do not invent or reuse test coordinates as production branch data. Do not embed a Google Maps API key in source control. The shared map uses the Google Maps JavaScript API. Set `google_maps_api_key` in the ignored `config/config.php` file (copy the updated `config/config.example.php`) to enable the embedded map. In Google Cloud, enable Maps JavaScript API, attach a billing account, and restrict the key to the exact HTTP referrers used by the local or hosted application. The browser key is necessarily visible to visitors; referrer restrictions and API restrictions are the protection, not secrecy. Never commit the key. If it is absent or Google Maps fails to load, the branch directory and Google Maps directions links remain available. The project does not geocode branch addresses automatically: administrators must enter verified coordinates.
