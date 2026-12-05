# RepairTrack remaining gaps and scope boundaries

**As of:** 4 December 2026  
**Applies to:** integrity-review-2026-12-04  
This replaces older gap inventories that described previous main/prototype milestones. Feature status is branch-specific; do not infer the state of the older hosted pilot.

## Implemented workflows

The current branch contains the integrated PHP workflows for staff authentication and branch scope, intake and ticket issuance, private customer tracking, estimate revision/approval, technician assignment and repair progress, independent QA, parts requests/installation/returns, final billing, counter cash and paid pickup, eligible bill void/correction/refund approvals, COD delivery/remittance, device custody transfer, controlled inventory operations, staff activity/audit views and operational/financial reports.

See [current system status](current-system-status.md) and [role permissions and workflows](role-permissions-and-workflows.md) for the current feature and role baseline.

## Remaining required integrity work

| Area | Remaining work |
|---|---|
| Application security (#72) | Complete endpoint-by-endpoint role/method/direct-access review, remaining inactive-account/deactivated-branch negative tests, full contextual HTML/URL/document output review, and decide whether PDF sanitization/CDR is justified. |
| Financial and inventory integrity (#70) | Continue source-ledger reconciliation and edge-case regressions. Define cash drawer close/count/sign-off only if the owner approves a policy; do not invent variance rules or responsibilities. |
| Reporting and usability (#73) | Keep metric semantics explicit. A consolidated inventory movement report and full inventory asset valuation are not current implemented reports. Human UAT/accessibility evaluation remains deferred by project constraint. |
| Repository/CI (#74) | Recheck relevant workflows on exact candidate SHA. Configure required status checks/branch protection manually if a protected merge is later intended. |
| Deployment readiness (#67) | Identify deployed revision and obtain redacted evidence for HTTPS/proxy, server rules, private storage ACLs, database grants/trigger definers, mail, scanner health, monitoring and real backup/restore controls. No deployment verification has occurred. |

## Known incomplete capabilities

- No automatic customer SMS/email notification delivery, subscription management or delivery retry/monitoring.
- No PDF content-disarm/reconstruction sanitization.
- No distributed multi-node rate limiter; current file-backed limiter is single-host.
- No cryptographic audit hash chain or external immutable audit sink.
- No approved audit/data retention schedule or automated purge.
- No end-of-day cash drawer close/count/sign-off workflow.
- No net counter-cash report, consolidated filterable inventory movement report, complete on-hand asset valuation or repair-start-to-completion duration metric.
- Some partial-run/device transfer exception paths and complete purchasing/lot-level provenance/accounting are not implemented.
- No online payment integration or in-app digital signature capture.
- Tracking PIN uses a predictable phone suffix and is not strong identity verification.

## Excluded proposals

Do not add warranty/claims platform, full procurement/ERP/GL/tax integration, loyalty/rewards, marketing CRM, native mobile apps, biometric signing, AI diagnostics, predictive analytics or SaaS tenancy unless a specific approved EDP requirement is documented. Issue #75 is a scope-assessment gate, not permission to implement a feature backlog.

## Deployment boundary

All host/provider requirements remain outstanding until independently verified. CI evidence uses disposable databases and synthetic records. No production migration, deployment, merge, live configuration change or customer-data operation is authorized by this document.
