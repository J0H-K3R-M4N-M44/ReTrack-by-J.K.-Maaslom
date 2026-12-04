# RepairTrack project milestones

**Working branch:** `integrity-review-2026-12-04`  
**Planning date:** 5 December 2026  
**Project boundary:** Student EDP project. Prefer deterministic automated checks with disposable databases and synthetic records. Manual UAT is not a gate. No merge, production migration or deployment is authorized by this roadmap.

> GitHub milestone objects could not be created through the connected repository controls in this session. This file is the authoritative interim milestone plan on the existing working branch; create matching GitHub milestones and associate the listed issues when milestone-management access is available.

## Milestone 1 — Application security and customer privacy
**Issue:** [#72](../issues/72)  
**Priority:** P1  
**Status:** In progress

- Finish endpoint-by-endpoint authorization and state-changing method inventory.
- Add direct-access negative tests for every remaining mutation route, inactive accounts and deactivated branch assignments.
- Complete PHP template, inline JavaScript, URL and document-output sink review; retain automated sink scans.
- Keep PDF uploads fail-closed behind malware scanning; decide whether a supported sanitization/CDR tool is justified. Do not describe scanning as sanitization.
- Review dependencies, security headers/CSP, public tracking privacy, reset/session controls and log minimization.
- Record findings with source evidence, severity and regression tests.

**Exit:** No unresolved source-level P0/P1 finding without a documented accepted limitation; all in-scope routes and output contexts are inventoried; relevant CI passes on one exact branch head. Host-specific controls remain separately identified.

## Milestone 2 — Canonical roles and branch authorization
**Issue:** [#68](../issues/68) (closed; preserve as completed baseline), follow-up regressions tracked under [#72](../issues/72)  
**Priority:** P1  
**Status:** Baseline audit closed; regression maintenance continues

- Preserve FRONT_DESK as the merged intake/cashier role and preserve historical account/actor attribution.
- Preserve BRANCH_MANAGER assigned-branch scope and SUPER_ADMIN platform governance separation.
- Maintain maker/checker separation for refunds, reversals, exceptional discounts and write-offs.
- Add regression coverage when routes or capabilities change; test direct URL/POST access rather than relying on hidden navigation.

**Exit:** The approved capability matrix remains enforced by service and route checks; cross-branch, inactive-account and role-escalation negative tests remain green.

## Milestone 3 — Audit, payments and inventory integrity
**Issue:** [#70](../issues/70)  
**Priority:** P1  
**Status:** In progress

- Preserve append-only audit triggers and runtime SELECT/INSERT-only audit expectations.
- Reconcile counter receipts, corrections, refunds, COD collections and courier remittances against source rows.
- Reconcile reservations, issues, installations, returns, transfers, losses and recoveries against stock ledgers.
- Keep daily cash drawer close/count/sign-off as a policy decision; do not invent cashier/manager responsibilities or variance rules.
- Record actual database grants, trigger definers, backup and restore limitations as environment evidence, not source-code claims.
- Obtain owner approval for audit/data retention before implementing any purge.

**Exit:** Critical ledger/concurrency regressions pass; source records reconcile; remaining operational policy and host-only evidence are explicitly recorded.

## Milestone 4 — End-to-end repair lifecycle
**Issue:** [#69](../issues/69)  
**Priority:** P1  
**Status:** Closed for the currently approved and implemented EDP workflow scope

- Preserve the integrated synthetic ticket journey and its intake, customer portal, quote, technician, parts, QA, billing, payment, handover and custody checks.
- Treat external notification delivery/retry, warranty policy, abandoned-property disposition and daily cash close as explicit limitations unless separately approved.
- Reopen only for a reproducible regression or a newly approved requirement, not merely to expand feature count.

**Exit:** Completed by the documented exact-head service/browser regression. Deferred capabilities remain visible and are not represented as implemented.

## Milestone 5 — Reporting and operational correctness
**Issue:** [#73](../issues/73)  
**Priority:** P2  
**Status:** Open

- Reconcile dashboard, operational, financial, inventory and staff summaries to source transactions.
- Verify role and branch scoping, date boundaries, pagination, filtering and empty/error states.
- Keep counter cash and courier remittance totals distinct; avoid double-counting COD.
- Document known report limitations and synthetic reconciliation fixtures.

**Exit:** Report fixtures reconcile to source ledgers and access boundaries; CI covers critical report paths.

## Milestone 6 — Usability, accessibility and responsive workflows
**Issue:** [#73](../issues/73)  
**Priority:** P2  
**Status:** Open

- Check intake, Front Desk, technician, inventory, courier and management flows at mobile and desktop widths.
- Verify keyboard access, labels, focus visibility, contrast, error messages and screen-reader semantics.
- Verify duplicate-submit protection and visible pending, blocked, failed, complete and exception states.
- Verify offline map/tile failures degrade safely without breaking core repair workflows.

**Exit:** Critical screens have repeatable browser/accessibility checks and documented limitations. Manual UAT remains deferred under the project manpower constraint.

## Milestone 7 — Repository integrity and CI controls
**Issue:** [#74](../issues/74)  
**Priority:** P2  
**Status:** Open

- Run critical workflow groups on the exact latest candidate SHA.
- Ensure sensitive file changes trigger authorization, security, migration and lifecycle regressions.
- Review historical branches for useful work before any retirement; do not create additional branches.
- Document runtime/test dependencies, disposable fixtures, schema/config identity and release commit.
- Assess branch protection and commit signing without blocking the student workflow or claiming unsigned commits are verified.

**Exit:** Reproducible test setup, exact-head CI evidence and a documented release-control decision.

## Milestone 8 — Deployment readiness and handover
**Issues:** [#67](../issues/67), [#70](../issues/70), [#73](../issues/73)  
**Priority:** P0 / P2  
**Status:** Source-level documentation consolidated; environment verification pending

- Identify the exact deployed revision if a hosted instance remains in use.
- Obtain redacted evidence for document root/server rules, HTTPS/TLS/proxy, secure cookies, private-storage ACLs, DB grants and secrets handling.
- Verify mail-provider delivery, monitoring/alerting and repository security-alert inventory only if those services are actually configured.
- Document backup scope, encryption, retention approval, restore evidence, incident ownership and recovery procedure.
- Produce concise setup, workflow, architecture, test and known-limitations handover notes.

**Exit:** Every environment-dependent item is verified by its owner, marked not applicable, or explicitly left unverified. No release/deployment is implied by completing source-level work.

## Separate scope gate — optional enhancements
**Issue:** [#75](../issues/75)  
See [EDP scope reconciliation](edp-scope-reconciliation.md) for the candidate-by-candidate disposition. This is an assessment gate, not a feature-delivery milestone. Do not implement excluded proposals without a new, traceable EDP requirement.

## Execution order

1. Milestone 1 — security/privacy.
2. Milestone 2 — maintain authorization regression baseline.
3. Milestone 3 — financial and inventory integrity.
4. Milestone 4 — lifecycle is already closed; maintain its regression.
5. Milestones 5 and 6 — reports, usability and accessibility.
6. Milestone 7 — repository and CI.
7. Milestone 8 — environment verification and handover.
8. Scope gate — assess optional features only after required work is complete.

## Global constraints

- Continue on `integrity-review-2026-12-04`; do not create another branch.
- Do not merge, deploy, migrate production, change live grants or touch production/customer data without separate explicit authorization.
- Use disposable databases, synthetic data and automated service/browser tests.
- Keep the distinction between code-level verification and host/provider verification explicit.
