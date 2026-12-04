# RepairTrack current system status

**Status date:** 4 December 2026  
**Working branch:** integrity-review-2026-12-04  
**Project:** Student EDP repair-shop management system  
**This is not a production release statement.** The older hosted pilot's deployed commit and host configuration are unknown. This document describes repository source on the working branch only.

## Implemented on the working branch

- PHP/MySQL application with shared staff authentication, session renewal/expiry, password recovery flow and role-specific workspaces.
- Branch-scoped staff accounts and canonical role/capability policy, with legacy role aliases for compatibility.
- Customer/device records, intake drafts, reviewed ticket issuance, condition/accessory details, signed-form acknowledgement and private evidence handling.
- Private customer tracking with code/PIN authentication, estimate decisions, customer-visible progress and per-device conversations/service requests.
- Quote revisions, customer approval/decline, repair-stage gates and technician assignment.
- Technician repair queues, private work notes, parts requests/installation and independent QA review.
- Final bill issuance, counter-cash receipts, paid pickup, eligible bill void/replacement, maker/checker financial exceptions, approved corrections/refunds.
- COD assignment, courier delivery attempts/collection, remittance receipt and independent manager review.
- Branch operations, device custody transfers, parts inventory/stock ledger workflows, reservations, returns, stocktaking, quarantine, transfer loss/recovery and evidence-backed loss valuation pilots.
- Staff activity inbox/read receipts and administrator audit-history views for supported event sources.
- Staff, finance, operational and demand reports with documented date, branch and metric semantics.
- Automated database migration runner, append-only audit triggers, backup/restore tooling and synthetic CI recovery rehearsal.
- Automated PHP/service/browser regressions and the always-on CI integrity workflow.

These are source-level implementation statements. Individual workflows have different test depth; consult the linked workflow docs and CI evidence rather than assuming every edge case is covered.

## Partially implemented or constrained

| Area | Current state |
|---|---|
| Authorization | Canonical policy exists and many routes/services use capabilities; exhaustive endpoint/mutation-role/direct-access inventory is still open. |
| Output safety | Automated scan covers production JS, PHP templates and inline scripts for selected dangerous sinks. Full contextual review of every HTML attribute, URL, document/PDF rendering context remains open. |
| PDF handling | Upload is gated on successful malware scan; scanner failure is fail-closed. Sanitization/content-disarm-and-reconstruction (CDR) is not implemented. Actual host scanner installation, signature freshness and configuration are unverified. |
| Rate limiting | File-backed, locked, bounded and opportunistically cleans expired counter files. It is single-host, not a distributed limiter. |
| Audit integrity | DB triggers reject ordinary UPDATE/DELETE; runtime grant baseline is SELECT/INSERT. A privileged DB owner can still alter schema/triggers; no cryptographic hash chain or external immutable sink. |
| Reports | Gross counter receipts and current outstanding balance are available; no net counter-cash report, consolidated filterable inventory movement report, complete on-hand asset valuation or repair-start-to-completion duration metric. |
| Customer communications | Staff activity inbox/history exists. Automatic customer SMS/email delivery, subscription management, delivery queue/retry and alert monitoring are not implemented. |
| Customer portal credentials | Tracking uses a private code plus a PIN derived from the recorded phone suffix; this is a convenience credential, not strong identity verification. No automatic long-term code expiry; replacement revokes it. |
| Stock and logistics | Controlled pilots exist, but full purchasing, lot-level provenance, general ledger/tax/insurance accounting and all partial-run/device exception paths are not implemented. |
| Accessibility and usability | Responsive and selected keyboard/browser checks exist. Automated tests do not replace human usability/accessibility evaluation; manual UAT is deferred by project constraint. |

## Planned, unverified or not approved

- Complete endpoint authorization and contextual output-sink audit (#72).
- Remaining automated negative tests for all mutation routes, inactive accounts and deactivated branch access.
- PDF sanitization/CDR decision; no commitment to add a heavyweight tool without a justified EDP need.
- Repository branch protection / required status checks. The CI workflow runs, but repository enforcement is not enabled.
- Actual production HTTPS/TLS/proxy and secure-cookie behavior, document root/server rules, filesystem ACLs and private evidence path.
- Actual database account grants and trigger DEFINER identities on any host.
- Actual mail delivery, monitoring/alerting, malware scanner health and backup encryption/rotation/offsite controls.
- Owner-approved data retention, legal holds and disposal schedule.
- Exact hosted/deployed revision and equivalence to this branch.
- Owner-approved cash drawer close/count/sign-off policy.

## Explicitly out of approved EDP scope unless separately approved

Do not add feature proposals merely because they are common in commercial repair platforms. The following are not current deliverables: full purchasing/procurement and supplier payable accounting, ERP/general-ledger/tax/insurance integration, customer loyalty/rewards, marketing/CRM campaigns, native mobile apps, biometric/e-signature platform, AI diagnostics, predictive analytics, advanced warranty/claims platform, and multi-tenant SaaS billing. Revisit only if the project owner maps a specific feature to an approved EDP requirement and accepts its cost and data implications.

## Reports: do not overstate metrics

- “Gross counter receipts” is not net cash and does not subtract every refund.
- Outstanding balance is a current snapshot after bill corrections, receipts and refunds, not period revenue.
- “Average intake to return” is not repair-start-to-completion time.
- Inventory movement history exists in ledgers and is tested, but no consolidated filterable movement report is presented.
- Existing inventory valuation is limited to supported approved transfer-loss exposure; it is not total on-hand inventory asset value.

## Release and deployment boundary

A green CI run verifies selected code paths in disposable CI environments. It does not certify a hosted deployment. No merge, production migration, deployment, live grant change or production/customer-data operation is authorized by this document. Keep all host/provider controls marked outstanding until the responsible operator supplies redacted evidence.
