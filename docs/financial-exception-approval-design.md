# Financial exception approval workflow

**Integration status:** implemented on `integrity-review-2026-12-04`; exact-head database and browser verification is pending.

## Scope

Sensitive bill exceptions—unpaid bill voids, paid-bill total corrections, and eligible refunds—must use a persisted maker/checker workflow. Ordinary bill issuance, counter payments, pickup, and COD collection remain separate operations.

## Authorization

- Front Desk may request eligible unpaid-bill voids and refunds.
- Branch Manager may request eligible voids, corrections, and refunds.
- A different active Branch Manager explicitly assigned to the bill's active accountable branch must approve or reject.
- The requester cannot approve their own request.
- Super Admin has no operational approval fallback.
- Branch scope is rechecked by the service at decision time; UI visibility is not authorization.

## Lifecycle and integrity

A request stores the bill version hash, branch snapshot, requester, action, amount, reason, idempotency-key hash, status, decision actor, timestamps, and resulting bill-change reference.

Submission validates the bill and creates a pending request without changing the bill or payment ledger. Approval locks and revalidates the current bill and delivery state, then performs the bill mutation, request transition, and audit writes in one transaction. A changed bill becomes terminal `STALE` without financial mutation. Rejection requires a reason and also performs no financial mutation.

The direct legacy mutation entry points remain as fail-closed compatibility stubs. The cash controller now creates persisted requests; the separate Branch Manager review route performs decisions. COD payment and handover paths are preserved.

## Verification boundary

The schema, additive migration, migration discovery, request/decision services, and user-facing routes have been ported from the previously tested reference implementation and reconciled with the current branch's role-capability cash access. The integration branch now includes disposable-MySQL coverage for concurrency, rollback, stale-version and branch isolation, plus a browser regression for the request/review/replacement journey and explicit Front Desk/Super Admin denial. These checks still require a passing run on the latest exact SHA. No live database migration, merge, deployment, or manual UAT is authorized or performed.
