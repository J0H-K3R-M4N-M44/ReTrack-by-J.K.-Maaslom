# Audit-trail coverage and retention review

**Review date:** 2026-12-07  
**Reviewed branch:** `integrity-review-2026-12-04`  
**Source baseline:** `79784cc5af16eb50e14f3ce4d9c34380b68ef6f8`  
**Status:** PARTIAL SOURCE REVIEW — no retention policy or forensic-completeness certification.

## Scope inspected

- `database/schema.sql`: `audit_events` structure and append-only triggers.
- `admin/audit-history.php`: role capability gate and read-only route behavior.
- `app/console/audit_history.php`: event-to-entity mapping, branch scoping, category filtering and pagination.
- `views/console/audit-history.php`: customer-facing description and supported category labels.
- `docs/security-route-mutation-matrix.md`: outstanding mutation/service trace and denial-side-effect requirements.

## Confirmed controls

- `audit_events` stores actor type/user, entity type/ID, action, before/after JSON, reason and timestamp.
- The schema installs BEFORE UPDATE and BEFORE DELETE triggers that reject ordinary changes to audit rows.
- The audit-history route is GET-only and requires either `platform.audit.view` or `branch.audit.view`.
- The query re-reads the current user's active state and role before returning history.
- Branch viewers are limited to records whose resolved branch is currently assigned and active; platform audit viewers use platform scope.
- The UI deliberately describes itself as a read-only record of supported actions, not a complete forensic export.

## Material limitations and findings

### 1. Audit-history UI is a curated projection, not the full audit ledger

The query explicitly unions supported entity/action families. It does not expose every row in `audit_events`. Unknown entity types and actions without a matching mapping are omitted by design. This is safer than guessing ownership, but means the UI must not be described as a complete audit log.

### 2. Deactivated branches and historical entities can disappear from the projection

Several query branches require `branches.is_active = 1`; ticket/device/quote/billing projections also require an issued ticket. Staff history joins current active branch assignments. As a result, a retained audit row may no longer appear after a branch is deactivated, a ticket/entity no longer meets the current filter, or assignments change.

This is a visibility/retention distinction: the underlying append-only row may remain in the database while the current audit-history UI no longer returns it. A future change should preserve historical ownership scope without granting current branch users access to historical records they are no longer authorized to see. Do not simply remove active-branch checks.

### 3. Append-only triggers are not external immutability

The triggers protect against ordinary UPDATE/DELETE using application database credentials. A privileged database owner, migration account or operator able to alter triggers/schema can still change the audit system. There is no confirmed external immutable sink, signed hash chain, or independently retained audit export.

### 4. No approved retention/disposal policy is present in the reviewed scope

The table has no retention classification, purge workflow, archival policy or automated disposal process. Append-only triggers intentionally prevent ordinary deletion, but retaining personal and operational data forever is not automatically appropriate. No retention period should be invented by this code review; the project owner/data controller must approve one based on EDP needs, privacy obligations and institutional policy.

### 5. Before/after JSON requires data-minimization review

The schema allows JSON snapshots and free-text reasons. The current review did not establish that every writer consistently excludes credentials, PINs, tokens, session identifiers, private evidence paths, unnecessary contact details or other sensitive data. A schema column alone does not prove its contents are safe.

## Required next work

- [ ] Build an emitted-event catalog from every audit writer/service, including entity type, action, actor, reason and before/after fields.
- [ ] Reconcile that catalog against the audit-history query and UI categories; classify each event as displayed, intentionally hidden, security-only, or unmapped.
- [ ] Trace every sensitive mutation (financial, inventory, custody, account/role/branch, quote, customer interaction, tracking credential) to its audit write and verify atomicity with the business transaction.
- [ ] Add tests proving denied mutations do not produce prohibited business audit events; separately assert any intended security-denial event.
- [ ] Test visibility after branch deactivation, branch reassignment, staff deactivation, ticket closure and entity lifecycle changes. Preserve authorization boundaries while making the historic visibility policy explicit.
- [ ] Inspect representative before/after JSON and reason fields for secrets and excessive personal data; add safe-field allowlists/redaction at write time where required.
- [ ] Obtain an approved retention period, archival/access policy and disposal procedure. Do not remove append-only triggers or add a purge job before that approval.
- [ ] Decide whether an external immutable export/hash-chain is required by the EDP scope. If not, document database-owner trust assumptions and backup controls.
- [ ] Run the expanded audit tests on one exact SHA and retain CI evidence.

## Gate decision

**PARTIAL / OPEN.** The schema-level append-only triggers and role-gated, branch-scoped history projection are confirmed by source inspection. Audit completeness, historical visibility semantics, snapshot data minimization, external immutability and retention policy remain unresolved. Do not describe the audit UI as a complete forensic log and do not claim a compliance retention policy exists.
