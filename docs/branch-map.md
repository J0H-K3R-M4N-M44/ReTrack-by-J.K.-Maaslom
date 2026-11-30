# RepairTrack branch map — historical consolidation record

> **Historical snapshot, not the current branch map.** The table and notes below preserve the earlier November 2026 consolidation structure. They do not describe the present PHP workflow completeness, current branch heads, or current integration target. Do not use the legacy statements that features are “planned” or that `main` is unchanged to assess the current system.
>
> Current UAT candidate: `MVP-Cross-Role-Browser-Evidence-2026-11-29`, pinned application source `01e0068c36a89a935ba8a4a9573f9f9a42221984`. Current working audit and feature status: [Requirements traceability — working audit](requirements-traceability.md). The parallel development branch is separate and is not a UAT or release branch.

The historical branch names below document where earlier feature work originated. The integrated PHP application now contains the tested workflows described in the current requirements audit; a category name or historical branch description must not be treated as a separate active implementation.

| Branch | Feature ownership | Existing sources consolidated | Main files |
| --- | --- | --- | --- |
| `Code-Readability-Cleanup` | Shared formatting, comments and code guide | `feature/code-readability-cleanup`, `feature/beginner-readable-code` | `.editorconfig`, `.prettierrc.json`, `docs/code-style.md` |
| `Access-Accounts` | Login, logout, password recovery, staff access | Access portion of `feature/simple-access-activity` | `app/auth.php`, `app/password_reset.php`, auth pages in `admin/`, `js/login.js`, `js/trans.js` |
| `Home-Content` | Public homepage content, preparation guidance and FAQs | Current public landing page | `index.php`, `css/landing.css`, `js/landing.js` |
| `Intake-Tracking` | Customers, intake drafts, device tracking | `feature/simple-intake-tracking` | `app/intake/`, `admin/intake_create.php`, `views/intake/`, `js/intake-wizard.js` |
| `Repair-Operations` | Diagnostics, assignments, repair stages, parts requests, testing | Repair portion of `feature/simple-repair-custody` | Workflow functions in `Demo-System: demo-prototype/app.js`; PHP implementation remains planned |
| `Branches-Logistics` | Branch locations, transfers, pickup, delivery and custody | `feature/sogod-branch-maps`; custody portion of `feature/simple-repair-custody` | `Demo-System: demo-prototype/branch-maps.js`, logistics and transfer functions in `Demo-System: demo-prototype/app.js` |
| `Payments-Inventory` | Quotes, bills, cash, refunds, COD and stock | `feature/simple-quotes-cash` | Finance, quote and stock functions in `Demo-System: demo-prototype/app.js` |
| `Notifications-History` | Alerts, conversation visibility and activity history | `feature/repair-alert-delivery`; activity portion of `feature/simple-access-activity` | `Demo-System: demo-prototype/ticket-alerts.js`, `Demo-System: demo-prototype/demo-email.php`, history and message functions in `Demo-System: demo-prototype/app.js` |
| `Dashboards-Reports` | Staff overview, summaries and reporting | `feature/simple-reports` | `app/dashboard_data.php`, `admin/dashboard.php`, demo report functions |
| `Simplified-System` | Integrates tested category work and shared foundation | All above plus `feature/simple-foundation` and the prior `System-Consolidation` baseline | Whole application; `docs/current-vs-simplified.md` |

## What the audit found

The five `feature/simple-*` branches other than foundation had the same commit as `Simplified-System` and `System-Consolidation`. They contained no separate feature implementation to extract. The maps commit was already an ancestor of alerts, and alerts was already an ancestor of the latest readability cleanup. Re-merging those ancestors would not add any code.

The earlier readability branch diverged by one formatting commit. Its 24 changed PHP/JavaScript files were checked against their common ancestor and had equivalent parsed logic. Where its formatting conflicts with the newer cleanup, the newer cleanup wins. The separate foundation branch contributes the current-versus-planned-system document. The consolidation commit preserves both divergent branches in its parent history.

The original `feature/` branches are legacy references, retained until they can be removed using an authenticated branch-management interface. Use the names in the table for new work. `System-Consolidation` remains a historical baseline. `main` remains unchanged.

## Working rules

1. Choose the category for the behavior being changed. Shared files may serve more than one category.
2. Use the settings from `Code-Readability-Cleanup`: four spaces in PHP; two in JavaScript, CSS and HTML; expanded function bodies and useful comments.
3. Test the changed workflow and format the affected files before merging into `Simplified-System`.
4. Bring tested shared changes back into category branches as needed. Avoid maintaining different copies of authentication or the schema.
5. Review database changes separately. This consolidation does not change tables, columns or stored data.

The current PHP backend supports shared staff authentication, branch-scoped administrator staff management, dashboard queries, one-device draft intake and ticket issuance. The fuller repair, cash and logistics workflows remain demonstrations. A category name does not mean its production backend is finished.



## Staff consoles and quick intake update

The shared tested update belongs to Dashboards-Reports (staff consoles/admin summaries), Repair-Operations (assignments/progress) and Intake-Tracking (menu-driven intake and intake-role permissions). These category branches share this integration point because the permissions and console links depend on the same code. Main remains unchanged. See [staff consoles](staff-consoles.md).

## Demo separation and legacy cleanup

Demo-System preserves the standalone prototype and expanded console seeder. The demo-prototype directory has been removed from Simplified-System; existing small SQL fixtures remain for regression tests. Main is unchanged. The requested System-Consolidation and feature/* reference deletion remains pending authenticated GitHub write access. Their heads are already ancestors of Simplified-System. See [cleanup commands](branch-cleanup.md).
