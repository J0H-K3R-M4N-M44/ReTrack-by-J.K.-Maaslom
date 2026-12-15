# RepairTrack Fusion — Admin dashboard widgets

## Milestone and scope

This release continues the uploaded **Fusion Customer Portal** edition with the next milestone recorded in `FUSION_ARCHITECTURE.md`: customizable admin dashboard widgets. The earlier shared navigation, staff workspace preferences, and customer portal remain part of the package.

The dashboard uses the existing branch-filtered statistics and existing staff preference endpoint. It adds no production dependency, build step, database table, or migration. The cashier/technician workflow redesign is the next implementation milestone. Live MySQL integration verification of this dashboard release remains an explicit outstanding check.

## Using the dashboard

1. Sign in as an administrator and open **Overview**.
2. Select **Customize**. The editor opens within the page so its controls remain reachable on a phone or at browser zoom.
3. Choose which widgets to show and select an available width. Changes preview immediately below the editor.
4. Drag a widget's handle, use its Up/Down buttons, or focus the handle and press **Up**, **Down**, **Home**, or **End**.
5. Select **Save layout**. The success message appears after the server acknowledges the save.

**Cancel**, the close control, and Escape restore the last confirmed layout and close the editor. **Reset to default** previews the defaults; it does not save until Save layout is selected. At least one widget must remain visible. If a request fails, the draft remains available to retry. Leaving the page with unsaved edits uses the browser's standard unsaved-change prompt.

The layout belongs to the administrator's account and is shared across that account's branch views. A fresh dashboard request reads the layout from the account, including a reload in another browser. Already open dashboards do not receive live layout updates from other browsers. If two browsers edit the layout concurrently, the last completed layout save wins; unrelated preference fields are merged independently.

### Available widgets

| Widget | Content | Available widths |
| --- | --- | --- |
| Open tickets | Unreleased repairs and pending quote validation link | Compact, Wide |
| Repaired this month | Repairs completed during the current calendar month | Compact, Wide |
| Total revenue | Collected payments, all time | Compact, Wide |
| Average repair time | Hours between repair start and completion, all time | Compact, Wide |
| Revenue over time | Daily collected payments and exact-value table | Wide, Full width |
| Pipeline by stage | Every returned repair status with its exact ticket count | Wide, Full width |
| Tickets per branch | Counts by branch and exact-value table | Wide, Full width |
| Tickets per technician | Assigned ticket counts and exact-value table | Wide, Full width |

Widths adapt to the available screen space. Phone layouts stack the widgets while retaining the saved desktop sizes. Grid order follows the saved document order, including keyboard and screen-reader navigation.

Use the existing branch menu to change the statistics scope. Refresh, the pending quote link, the board link, and the invoice link retain a selected branch. Refresh bypasses the existing short statistics cache.

Quote maintenance stays available independently of hidden widgets. Its action checks all branches, matching the existing handler; the dashboard states this scope explicitly.

## Display and accessibility

Widgets use the account's existing theme, accent, typography, and density. Charts repaint when those preferences change. Native controls provide keyboard operation, visible focus, announced edit/save status, and touch-sized targets. The editor scrolls into position immediately, and reduced-motion preferences disable chart animation.

Exact chart data remains available in expandable tables. Without JavaScript, the server renders saved widget order, sizes, visibility, stage counts, and open data tables; interactive customization is unavailable. Empty datasets have explicit explanations. Printing exposes chart data tables and removes editor controls and navigation.

## Persistence and data correctness

`DashboardLayout` defines the widget catalog, defaults, defensive reading of stored preferences, and strict validation of new writes. The stored preference is an ordered `dashboard_layout` list containing each permitted widget exactly once:

```json
{"id":"revenue","size":"full","visible":true}
```

The full submission contains all eight entries. IDs, sizes, booleans, duplicates, missing entries, excessive payloads, and an all-hidden layout are validated. Corrupt stored layouts recover permitted values and append missing default widgets; an all-hidden stored layout recovers a visible first widget.

`SettingsController` accepts dashboard changes only for administrators. It rejects malformed submissions before writing any accompanying preference fields. Successful changes use the existing user-row lock, partial JSON merge, audit entry, and transaction. Omitted workspace/navigation settings and unknown stored JSON properties survive a dashboard update. CSRF validation applies to the request.

The administrator controller loads the current layout separately from the short-lived statistics cache. The technician chart now restricts joined tickets to the selected ticket branch. It includes current branch technicians with no assignments and technicians who moved away but retain historical assignments in the selected branch. This corrects the previous possibility of counting a technician's tickets from another branch.

## Updating an existing installation

For an existing Fusion or 24-table installation, update the application files while preserving your runtime configuration, database, `public/uploads`, and `storage`. No SQL import or optimizer run is required for this milestone. Existing account preferences receive the default dashboard until customized.

For a new installation, follow the README's complete fresh-database setup and existing 24-table optimization step. Those setup instructions have not been replaced by this milestone.

### Changed and added implementation files

| File | Purpose |
| --- | --- |
| `app/services/DashboardLayout.php` | Canonical catalog and validated layout values |
| `app/controllers/SettingsController.php` | Admin authorization and atomic layout preference updates |
| `app/controllers/AdminController.php` | Fresh account layout loading and corrected technician branch scope |
| `app/views/admin/dashboard.php` | Widget rendering, editor, accessible chart tables, and branch links |
| `public/assets/js/admin-dashboard.js` | Preview, reorder, save, failure/retry handling, and chart updates |
| `public/assets/css/admin-dashboard.css` | Responsive widgets, editor, themes, density, and print styles |
| `public/assets/js/preferences.js` | Clear server and expired-session errors from preference saves |
| `tests/dashboard_layout.php` | Database-independent layout behavior checks |
| `tests/dashboard_integration.php` | Disposable-MySQL persistence, authorization, and branch-scope checks |

## Verification for this release

Verification uses the current source files. The original application's historical verification notes are not presented as a new test run.

| Check | Result |
| --- | --- |
| PHP 8.2.36 syntax, application PHP excluding vendor dependencies | 96 of 96 passed using a temporary WebAssembly PHP runtime |
| New database-independent layout suite | 7 of 7 passed |
| Existing board-feed suite | 7 of 7 passed |
| Real preference-controller rejection and redirect paths | 10 of 10 passed; no database used |
| Browser interactions and responsive rendering | 25 of 25 passed in Chromium, using the real PHP views and a mocked account save endpoint |
| MySQL account persistence, transactions, independent-session reload, and technician branch totals | Not run here; requires a configured disposable MySQL/MariaDB instance |

The ten real-controller checks cover cashier/technician denial, malformed and incomplete layouts, duplicate widgets, all-hidden layouts, invalid CSRF, array injection, and valid/invalid branch redirect inputs. These prove rejection paths only; they do not establish a successful database write.

Browser checks covered keyboard and native drag reordering, preview/cancel/reset, acknowledged saves, server failure/retry, a separate browser context reading mocked saved state, all five themes, rendered chart colors, typography, six viewport widths from 320 to 1440 pixels, touch-sized controls, reduced motion, printing, JavaScript-disabled rendering, empty datasets, hostile labels, preserved branch links, and long values/large technician lists. No uncaught browser JavaScript errors occurred. A targeted follow-up also verified rendered chart colors while reduced motion was enabled.

For browser rendering, an in-memory SQLite fixture supplied only the shared shell's account and branch lookup data. Account-save responses were mocked. These checks validate the interface and PHP templates, not MySQL persistence or the operational statistics queries. Detailed executed-check records are in `verification/FUSION_DASHBOARD_CHECKS.txt`.

Run the layout checks with:

```bash
php tests/dashboard_layout.php
```

After configuring a **disposable, fully migrated offline database**, run:

```bash
php tests/dashboard_integration.php --offline-copy
```

The integration suite contains 15 checks, creates its own branch/user/customer/ticket fixtures, and removes only its recorded fixture IDs in `finally`. It verifies actual preference writes and preservation, audit entries, atomic rejection, separate-session rendering, and cross-branch technician cases. Do not count those 15 checks as passed until this command succeeds in the target environment.

The existing `tests/run_all.php`, `tests/event_storage.php`, and `tests/optimization.php` suites also require the configured database and were not rerun for this release. No real email/SMS transport or deployment was exercised.
