# EDP scope reconciliation

**As of:** 4 December 2026  
**Applies to:** `integrity-review-2026-12-04`  
**Purpose:** Prevent feature-count expansion. This is a student EDP repair-shop workflow, not a commercial ERP or SaaS roadmap. The repository/user-approved baseline is the existing branch-scoped repair lifecycle, staff roles, customer tracking, controlled stock, payments/COD, audit and reporting. A candidate is not approved merely because it appears in a previous gap list.

## Candidate disposition

| Candidate from issue #75 | Current implementation / disposition | Scope decision |
|---|---|---|
| Warranty management and expiry tracking | No dedicated warranty/claims workflow or expiry policy is evidenced. | **Out of scope** unless a written EDP requirement specifically requires warranty administration. |
| Repeat-repair history and customer communication history | Repair/ticket history and per-device customer conversations are implemented. A separate repeat-repair analytics or CRM module is not. | **Existing history is in scope and implemented; additional CRM/repeat-repair module is out of scope** absent a specific requirement. |
| Supplier and purchasing records, receiving and invoice reconciliation | A narrow, independently reviewed supplier acquisition-cost evidence register exists for stock valuation. It is not purchasing, PO, receiving, payable or invoice accounting. | **Full procurement/accounting is out of scope.** Do not expand the cost register into a purchasing system without approval. |
| Shop equipment/asset maintenance | No maintenance work-order, service schedule or asset register workflow is evidenced. | **Out of scope** for the repair-ticket EDP baseline. |
| Technician workload and performance reporting | Current workload/assignment summaries and repair milestone reporting exist, with known historical reassignment limitations. | **Basic operational workload is implemented/partial.** Performance scoring, productivity ranking and reassignment-aware historical analytics are not approved. |
| Branch-level operational comparisons | Branch-scoped operational reporting exists. A comparative management dashboard is not evidenced. | **Out of scope** unless a required assessment criterion calls for comparative branch KPIs. |
| Customer feedback/service satisfaction | No customer rating, survey or feedback workflow is evidenced. | **Out of scope** absent an explicit customer-feedback requirement. |
| Notification delivery monitoring | Automatic customer SMS/email delivery, delivery queues and retry monitoring are not implemented. The staff activity inbox is not an external notification service. | **Out of scope for current EDP.** Do not build monitoring for a delivery channel that is not implemented. |
| Management data export | No general export suite is evidenced. | **Out of scope** unless a specific required report/export format is documented. |
| Offline operating/business-continuity procedures | The application is online PHP/MySQL. Deployment recovery and backup notes are documented; offline transaction processing is not implemented. | **Offline application mode is out of scope.** Host backup/recovery controls remain deployment-specific documentation, not a feature backlog. |

## Approved delivery focus

The remaining work is verification and documentation, not feature expansion:

1. Close the application security endpoint/output-context review (#72).
2. Close financial/inventory reconciliation gaps and preserve policy boundaries (#70).
3. Complete report definitions, reconciliation and automated accessibility/responsive checks (#73).
4. Complete exact-head CI/repository review and record the branch-protection decision (#74).
5. Keep database/migration/recovery code verification closed under #71 unless a reproducible code defect appears.
6. Keep deployment-specific evidence under #67 explicitly outstanding until an actual deployment is proposed and its owner supplies evidence.

## Change-control rule

A candidate above may be reconsidered only when the project owner provides a traceable EDP requirement or assessment criterion. Record the requirement, acceptance condition, security/data implications and test before implementation. Do not add it solely because a commercial repair platform commonly has it.

No candidate in the out-of-scope rows is authorized for implementation by this document. No deployment, production migration or customer-data operation is authorized.

## Financial control scope decision

A signed daily cash drawer close/count/sign-off is **not established as an approved EDP requirement** in the current traceable scope. The approved baseline includes final billing, counter payment collection, refunds/corrections with independent approval, paid pickup, and the separate COD courier-remittance reconciliation. It does not define a daily drawer custodian, opening float, cutoff, denomination count, variance thresholds, manager sign-off, or cash-over/short disposition.

Therefore, a signed daily cash-close workflow is **not required for the current EDP baseline and is not authorized for implementation in this integrity pass**. Do not describe the existing gross counter-receipts report or COD remittance review as a daily drawer close. If a written assessment criterion later explicitly requires cash-up, first approve the operating policy and acceptance rules, then design and test it as a separately scoped change.
