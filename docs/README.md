# RepairTrack documentation index

**Recovery work starts here:** [RepairTrack recovery control plan](REPAIRTRACK_RECOVERY_CONTROL_PLAN.md). Read it before changing the integration branch. The [MVP scope and stabilization](mvp-stabilization.md) document remains the product/test baseline; this branch is a reviewable integration candidate, **not a production release**.

## Recovery workstream

- [RepairTrack recovery control plan](REPAIRTRACK_RECOVERY_CONTROL_PLAN.md): adopted on `integrate-main-features`; contains the flaw register, branch-reconciliation boundary, safety invariants, work packages, verification gates and session handoff. Source-branch findings must be re-verified against this destination branch.
- [Integration reconciliation register](INTEGRATION_RECONCILIATION_REGISTER.md): exact source/destination tree inventory, destination-only preservation list, source-only runtime inventory and safe reconciliation sequence.
- [WP-0 destination security review](WP0_DESTINATION_SECURITY_REVIEW.md): current CI-routing corrections, security/session/database/role comparison, source evidence and remaining gates.

## Current verification and handover

- [Current MVP requirements traceability](requirements-traceability-current.md): source/test/status/acceptance mapping and scope boundaries
- [Deployment security issue register](mvp-deployment-security-register.md): P0 hypotheses, host-verification gates and safe handling
- [Hosted-pilot verification record](hosted-pilot-verification-2026-11-22.md): read-only observation, network limitation and redacted host-owner evidence checklist
- [Storage location staff workflow](staff-storage-locations.md): assigned-branch bin/workbench setup, scope and acceptance checks

- [Full end-to-end regression report](mvp-test-report.md): one actual service-layer ticket plus independent browser journeys and broad CI evidence
- [Manual user acceptance checklist](mvp-uat-checklist.md): 34 executable staff/customer scenarios, including role overviews and icon/help interactions, **awaiting human sign-off**
- [Windows/XAMPP acceptance and recovery handoff](mvp-windows-acceptance-handoff.md): safe, operator-led next steps; **not yet executed**
- [Focused accessibility review](mvp-accessibility-review.md): verified public keyboard/mobile checks, with remaining screen-reader/contrast work
- [Database and private evidence recovery rehearsal](mvp-recovery-rehearsal.md): verified isolated restore and operational stop conditions

## Visual design work (separate from UAT)

- [Visual reference board](visual-reference-board.md): proposed Modern Industrial SaaS direction, theme comparison and inspiration sources
- [Reusable visual design specification](visual-design-spec.md): tokens, layouts, motion, role-specific rules and acceptance gates
- [SVG reference board](visual-reference-board.svg): visual palette and component composition board

## Functional modules and existing guides

- [Staff consoles](staff-consoles.md), [staff workspace](staff-workspace.md), [ticket issuance](ticket-issuance.md)
- [Customer tracking](customer-tracking.md), [quoting](quote-and-approval.md), [billing and handover](payment-and-handover.md)
- [Schema demo](database-demo.md), [migration runner](migration-runner.md), [current system gaps](system-gaps.md)
- [Workflow blueprint](workflow-blueprint.md), [interface wireframes](wireframes/index.html)

These older documents describe features and intermediate milestones and may not reflect the very latest stabilized branch. Use the current CI report for tested claims. Optional partial-device repair ownership remains deferred in [draft PR #55](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/pull/55).
