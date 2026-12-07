# Audit history coverage and retention decision

**Reviewed baseline:** `f06dc64e4da531bf80eb616c55b85fac55560c55`  
**Scope:** application audit event production, the administrator's supported history view, retention and tamper-resistance boundaries.

## Current audit-history coverage

The read-only administrator history is a curated view over selected `audit_events` sources. It is not a raw forensic export of every audit row.

The supported view currently includes these broad categories:

- Repair ticket and device lifecycle/assignment events.
- Quote preparation and customer decisions.
- Bill issuance, counter cash, voids, corrections and refunds.
- Customer conversation and service-request lifecycle events.
- Technician part-request creation, acknowledgement, decline and resolution.
- Branch and staff-account changes where the record can be resolved to a branch.
- Inventory adjustments and count-review decisions.
- Quarantine/disposition, part reservations, installation and returns.
- Supplier-cost proposal/review events.
- Physical stocktake open, count, submit, sign-off, return and cancellation events.
- Inventory transfers, transfer loss/recovery and private evidence-download access.

The supported view intentionally avoids displaying customer message bodies, request reasons, review/resolution notes and raw audit before/after payloads. It resolves records through the relevant issued ticket/device, recorded branch IDs or transfer endpoints, and applies active-branch visibility constraints.

## Known coverage exclusions and caveats

- Events without a reliable branch relationship are omitted from the scoped history view.
- Inventory event types outside the explicit supported source queries are omitted.
- Transfer rows are visible only where at least one active endpoint is assigned to the viewing administrator.
- Staff-account history relies on the target staff member's current active branch assignments; historical branch attribution can therefore be incomplete after assignments change.
- The UI's curated event list is not proof that every business mutation emits an audit event. Audit emission must be checked at each service mutation and tested for both successful and rejected operations.
- The UI does not expose private before/after values, message bodies or detailed reasons. That is a privacy boundary, not evidence that those fields are absent from the underlying audit records.

## Retention status

No owner-approved retention and disposal schedule has been established in the reviewed source baseline. Audit events are retained in the active database; no automated age-based purge or disposal workflow was identified. Do not invent a retention period or add an automated purge until the project owner approves a documented schedule and legal/operational requirements.

Until a schedule is approved:
- Do not delete audit rows as routine maintenance.
- Include audit data in controlled database backups and restore reconciliation.
- Restrict database and backup access to authorized operators.
- Record any manual retention/disposal decision outside the application with the approver, scope, date and reason.
- Reassess storage growth and privacy exposure; indefinite retention is a current behavior, not a claim that indefinite retention is the ideal policy.

## Integrity and tamper-resistance boundary

The schema's ordinary UPDATE/DELETE protections and append-oriented application behavior reduce accidental alteration. They do not make the database cryptographically immutable. A privileged database owner or operator able to change schema, triggers, privileges or backups can alter or remove records. No external immutable audit sink or independently verifiable hash chain was established in this review.

Describe this accurately in the EDP: the system has application audit logging and database-level protections against ordinary row mutation, but not independently tamper-proof forensic storage.

## Verification evidence and remaining work

Existing disposable-database regression: `tests/admin-audit-history.php` exercises supported event categories, branch visibility and privacy exclusions. It passed in [Staff activity isolation run 47848344062](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47848344062) on source SHA `c7a1bf6f5a4795e634357451fa1aaea9ff927ed8`. The same run completed the customer tracking and staff QA regression. The required integrity gate [47848344000](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47848344000) and MVP browser suite [47848344067](https://github.com/J0H-K3R-M4N-Maaslom/actions/runs/47848344067) also passed on that source SHA. These tests do not establish complete event-emission coverage across every mutation service or a production retention policy.

Required follow-up:
1. Build an emitted-event catalog from every mutation service and compare it with the supported history queries.
2. For each sensitive action, assert an audit row is emitted with actor, action, entity and before/after state where appropriate.
3. For rejected direct POSTs, assert no business or audit side effect.
4. Obtain an owner-approved retention schedule before implementing purge/disposal.
5. Re-run the audit-history regression on the exact final candidate SHA and retain its CI run/artifacts.

## Status

**Partially documented; not closed.** The supported history scope and its privacy limitations are described. Complete mutation-to-audit coverage, owner-approved retention, production backup controls and external tamper resistance remain unverified or not implemented.
