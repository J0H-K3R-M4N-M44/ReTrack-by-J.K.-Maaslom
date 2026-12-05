# GUI Audit Phase 1 — Repository Inventory

**Audit branch:** `integrity-review-2026-12-04`  
**Audited commit:** `7aa72d282f5eeee3a8b18bc5c97ef2f37e245576`  
**Repository tree:** complete recursive Git tree; `truncated=false`  
**Inventory date:** 2026-12-05  
**Scope:** source-path and component inventory only. This is not a claim that every screen has been rendered, functionally tested, or accessibility-audited.

## 1. Inventory totals

| Category | Count | Classification |
|---|---:|---|
| Repository tree entries | 380 | Files and directories |
| Tracked files | 337 | All blob entries |
| Navigable PHP page candidates | 35 | 3 public/root pages + 32 admin pages |
| Included PHP view templates | 20 | `views/**`; not standalone routes |
| PHP API endpoints | 5 | Interaction/data endpoints; not screens |
| Application PHP modules | 42 | Services, repositories, policy and presentation helpers |
| CSS files | 17 | Styling assets |
| JavaScript files | 52 | Browser behavior and scripts |
| Visual/font assets | 5 | Raster/vector images and font files |
| PHP CLI/tool scripts | 10 | Operational scripts; not GUI screens |
| Test files (PHP/JS/MJS/Shell) | 74 | Automated verification; not product UI |

The earlier 35-page estimate is confirmed as **35 navigable PHP page candidates** at this commit. The repository has 152 PHP files across routes, templates, application modules, tests, configuration and tools.

## 2. Navigable page inventory

| Page | Audience / access class | Primary purpose (name/source-level classification) | Inspection status |
|---|---|---|---|
| `admin/acquisition_costs.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Supplier acquisition cost records | Source enumerated; rendered behavior not yet inspected |
| `admin/activate.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Staff account activation | Source enumerated; rendered behavior not yet inspected |
| `admin/activity.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Staff activity feed | Source enumerated; rendered behavior not yet inspected |
| `admin/audit-history.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Audit history review | Source enumerated; rendered behavior not yet inspected |
| `admin/branches.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Branch management | Source enumerated; rendered behavior not yet inspected |
| `admin/cash-exceptions.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Exceptional cash/payment approvals and review | Source enumerated; rendered behavior not yet inspected |
| `admin/cash.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Counter payment and pickup desk | Source enumerated; rendered behavior not yet inspected |
| `admin/customer-interactions.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Customer communication/history | Source enumerated; rendered behavior not yet inspected |
| `admin/dashboard.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Staff operational dashboard | Source enumerated; rendered behavior not yet inspected |
| `admin/deliveries.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Courier/delivery operations and handover | Source enumerated; rendered behavior not yet inspected |
| `admin/device.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Device/repair record workspace | Source enumerated; rendered behavior not yet inspected |
| `admin/forgot_password.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Password recovery request | Source enumerated; rendered behavior not yet inspected |
| `admin/intake_create.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Create intake draft and capture device/customer details | Source enumerated; rendered behavior not yet inspected |
| `admin/intake_evidence.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Review intake condition evidence | Source enumerated; rendered behavior not yet inspected |
| `admin/intake_issue.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Issue/confirm repair intake ticket | Source enumerated; rendered behavior not yet inspected |
| `admin/inventory.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Inventory overview and stock operations | Source enumerated; rendered behavior not yet inspected |
| `admin/learning.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Staff learning/help center | Source enumerated; rendered behavior not yet inspected |
| `admin/locations.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Storage/location management | Source enumerated; rendered behavior not yet inspected |
| `admin/login.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Staff authentication | Source enumerated; rendered behavior not yet inspected |
| `admin/logout.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | End staff session | Source enumerated; rendered behavior not yet inspected |
| `admin/mail_outbox.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Outbound mail queue and delivery review | Source enumerated; rendered behavior not yet inspected |
| `admin/part_requests.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Repair-part request workflow | Source enumerated; rendered behavior not yet inspected |
| `admin/parts_transfers.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Inter-branch parts transfer workflow | Source enumerated; rendered behavior not yet inspected |
| `admin/quote.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Prepare and manage repair quotation | Source enumerated; rendered behavior not yet inspected |
| `admin/reports.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Operational reports and analytics | Source enumerated; rendered behavior not yet inspected |
| `admin/reset_password.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Password reset | Source enumerated; rendered behavior not yet inspected |
| `admin/staff.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Staff account/role management | Source enumerated; rendered behavior not yet inspected |
| `admin/staff_home.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Staff workspace/home | Source enumerated; rendered behavior not yet inspected |
| `admin/stock_evidence.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Inventory evidence review | Source enumerated; rendered behavior not yet inspected |
| `admin/stocktaking.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Stock count/reconciliation workflow | Source enumerated; rendered behavior not yet inspected |
| `admin/ticket.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Repair ticket detail and lifecycle actions | Source enumerated; rendered behavior not yet inspected |
| `admin/transfers.php` | Authenticated staff; exact capability is enforced by route policy and will be verified in Phase 2 | Transfer review/management | Source enumerated; rendered behavior not yet inspected |
| `index.php` | Public/customer | Public landing page and service entry point | Source enumerated; rendered behavior not yet inspected |
| `learn.php` | Public/customer | Public learning/help content | Source enumerated; rendered behavior not yet inspected |
| `track.php` | Public/customer | Customer repair-status tracking | Source enumerated; rendered behavior not yet inspected |

**Role caution:** “Authenticated staff” is a coarse inventory label, not a permission grant. Exact role/capability and branch restrictions must be verified against route guards and the canonical policy in Phase 2. Customer tracking and public pages remain separate from staff consoles.

## 3. Included view templates

These are PHP view fragments and must be assessed in the context of their calling routes, not counted as separate pages.

- `views/console/activity.php`
- `views/console/audit-history.php`
- `views/console/customer-interactions.php`
- `views/console/device.php`
- `views/console/home.php`
- `views/console/overview.php`
- `views/console/reports.php`
- `views/intake/create.php`
- `views/intake/device-fields.php`
- `views/intake/issue.php`
- `views/learning/center.php`
- `views/parts/requests.php`
- `views/payments/desk.php`
- `views/payments/exceptions.php`
- `views/public/tracking.php`
- `views/quotes/editor.php`
- `views/staff/branches.php`
- `views/staff/locations.php`
- `views/staff/manage.php`
- `views/workspace/navigation.php`

## 4. API interaction surfaces

These endpoints are data/action surfaces, not navigable screens:

- `api/all_courier_locations.php`
- `api/cache_viewport_tiles.php`
- `api/courier_location.php`
- `api/get_location.php`
- `api/tiles.php`

Initial functional grouping from endpoint names:
- Courier location retrieval and map display: `all_courier_locations.php`, `courier_location.php`, `get_location.php`.
- Map tile retrieval/cache: `tiles.php`, `cache_viewport_tiles.php`.

The exact page-to-endpoint consumer mapping, request methods, authorization, CSRF behavior, response/error states, and no-JavaScript fallback are Phase 2 source-inspection items. No endpoint is assumed safe merely because it is called by a UI.

## 5. Styling, scripts, and visual assets

### CSS (17)
- `assets/css/leaflet.css`
- `css/alerts.css`
- `css/base.css`
- `css/console.css`
- `css/dashboard.css`
- `css/intake-wizard.css`
- `css/issuance.css`
- `css/landing.css`
- `css/learning.css`
- `css/login.css`
- `css/payments.css`
- `css/public.css`
- `css/reports.css`
- `css/staff.css`
- `css/workspace-design.css`
- `css/workspace.css`
- `docs/wireframes/wireframe.css`

### JavaScript (52)
- `assets/js/jsqr.min.js`
- `assets/js/leaflet.js`
- `docs/wireframes/wireframe.js`
- `js/intake-wizard.js`
- `js/landing.js`
- `js/leaflet-offline-map.js`
- `js/learning.js`
- `js/login.js`
- `js/public-location-map.js`
- `js/public-tracking.js`
- `js/qr-scanner.js`
- `js/staff.js`
- `js/tracking-qr.js`
- `js/trans.js`
- `js/vendor/qrcode.js`
- `js/workspace-design.js`
- `js/workspace-drawer.js`
- `js/workspace.js`
- `tests/activity-browser.mjs`
- `tests/admin-audit-history-browser.mjs`
- `tests/admin-browser.mjs`
- `tests/branch-management-browser.mjs`
- `tests/ci-workflow-contract.mjs`
- `tests/cod-delivery-browser.mjs`
- `tests/consoles-browser.mjs`
- `tests/customer-interactions-browser.mjs`
- `tests/demand-report-browser.mjs`
- `tests/demo-regression.mjs`
- `tests/device-handovers-browser.mjs`
- `tests/home-browser.mjs`
- `tests/intake-cross-role-browser.mjs`
- `tests/intake-issued-public-browser.mjs`
- `tests/intake-receipt-browser.mjs`
- `tests/intake-search-browser.mjs`
- `tests/login-regression.cjs`
- `tests/mvp-accessibility-browser.mjs`
- `tests/mvp-overview-browser.mjs`
- `tests/mvp-staff-accessibility.mjs`
- `tests/password-reset-throttle-browser.mjs`
- `tests/payment-browser.mjs`
- `tests/public-browser.mjs`
- `tests/public-location-map-xss.mjs`
- `tests/quotes-browser.mjs`
- `tests/repair-part-requests-browser.mjs`
- `tests/reports-browser.mjs`
- `tests/route-security-inventory.mjs`
- `tests/security-output-sinks.mjs`
- `tests/staff-browser.mjs`
- `tests/storage-locations-browser.mjs`
- `tests/ticket-issuance-browser.mjs`
- `tests/tracking-qr-browser.mjs`
- `tests/workspace-browser.mjs`

### Images, vectors, and fonts (5)
- `assets/admin-repair-illustration.jpg`
- `assets/demo/acknowledgment.svg`
- `assets/demo/device-evidence.svg`
- `assets/hero-workshop.jpg`
- `assets/services-repair.jpg`

Asset-to-screen dependency mapping is not inferred from filenames alone. It will be confirmed by source references during Phase 2. The tree contains no tracked font file among the recognized extensions above.

## 6. PHP application modules (non-route)

- `app/auth.php`
- `app/authorization/policy.php`
- `app/console/activity.php`
- `app/console/audit_history.php`
- `app/console/reports.php`
- `app/console/repository.php`
- `app/console/transfers.php`
- `app/console/workspace.php`
- `app/customer/interactions.php`
- `app/dashboard_data.php`
- `app/db.php`
- `app/delivery/repository.php`
- `app/intake/drafts.php`
- `app/intake/evidence.php`
- `app/intake/issuance.php`
- `app/intake/repository.php`
- `app/intake/rules.php`
- `app/inventory/acquisition_costs.php`
- `app/inventory/evidence.php`
- `app/inventory/losses.php`
- `app/inventory/recoveries.php`
- `app/inventory/reservations.php`
- `app/inventory/stock_ops.php`
- `app/inventory/stocktaking.php`
- `app/inventory/transfers.php`
- `app/inventory/valuation.php`
- `app/learning/guides.php`
- `app/learning/simulations.php`
- `app/login_throttle.php`
- `app/mailer.php`
- `app/notify.php`
- `app/parts/requests.php`
- `app/password_reset.php`
- `app/payments/repository.php`
- `app/public/tracking.php`
- `app/quotes/repository.php`
- `app/sms.php`
- `app/staff/branches.php`
- `app/staff/locations.php`
- `app/staff/repository.php`
- `app/status_labels.php`
- `app/web.php`

These modules are implementation dependencies, not independent screens. They include authentication/authorization, console repositories, intake, delivery, inventory, payment, customer, quote, staff, reporting and shared web behavior.

## 7. CLI and operational PHP scripts

- `tools/cache_offline_tiles.php`
- `tools/cleanup_intake_uploads.php`
- `tools/cleanup_stock_evidence.php`
- `tools/create_admin.php`
- `tools/migrate.php`
- `tools/migration_support.php`
- `tools/reset_sim_password.php`
- `tools/seed.php`
- `tools/setup_db.php`
- `tools/simulation_data.php`

These scripts are excluded from the GUI screen count. Their operational safety and documentation belong to the separate security/release audit.

## 8. Test inventory

- `tests/activity-browser.mjs`
- `tests/admin-audit-history-browser.mjs`
- `tests/admin-audit-history.php`
- `tests/admin-browser.mjs`
- `tests/admin-intake.php`
- `tests/auth-role-compatibility.php`
- `tests/authorization-policy.php`
- `tests/branch-management-browser.mjs`
- `tests/branch-management.php`
- `tests/checkout-concurrency.php`
- `tests/ci-workflow-contract.mjs`
- `tests/cod-delivery-browser.mjs`
- `tests/cod-delivery.php`
- `tests/consoles-browser.mjs`
- `tests/customer-interactions-browser.mjs`
- `tests/customer-interactions.php`
- `tests/database-integrity.php`
- `tests/demand-report-browser.mjs`
- `tests/demo-regression.mjs`
- `tests/device-handovers-browser.mjs`
- `tests/device-handovers.php`
- `tests/financial-exception-migration-contract.php`
- `tests/home-browser.mjs`
- `tests/intake-cross-role-browser.mjs`
- `tests/intake-cross-role-fixture.php`
- `tests/intake-issued-public-browser.mjs`
- `tests/intake-receipt-browser.mjs`
- `tests/intake-search-browser.mjs`
- `tests/login-throttle-storage.php`
- `tests/migrations.php`
- `tests/mvp-accessibility-browser.mjs`
- `tests/mvp-backup-restore.sh`
- `tests/mvp-overview-browser.mjs`
- `tests/mvp-single-ticket-journey.php`
- `tests/mvp-staff-accessibility.mjs`
- `tests/part-acquisition-costs.php`
- `tests/parts-loss.php`
- `tests/parts-recovery.php`
- `tests/parts-transfer.php`
- `tests/password-reset-throttle-browser.mjs`
- `tests/payment-browser.mjs`
- `tests/payment-pickup.php`
- `tests/public-browser.mjs`
- `tests/public-location-map-xss.mjs`
- `tests/public-tracking.php`
- `tests/quotes-browser.mjs`
- `tests/quotes.php`
- `tests/repair-part-requests-browser.mjs`
- `tests/repair-part-requests.php`
- `tests/reports-browser.mjs`
- `tests/role-migration-contract.php`
- `tests/route-security-inventory.mjs`
- `tests/security-output-sinks.mjs`
- `tests/seeded-workflow.php`
- `tests/session-cookie-security.php`
- `tests/staff-activity.php`
- `tests/staff-browser.mjs`
- `tests/staff-consoles.php`
- `tests/staff-management.php`
- `tests/staff-reports.php`
- `tests/staff-workspace.php`
- `tests/stock-evidence.php`
- `tests/stock-pilot.php`
- `tests/stock-quarantine.php`
- `tests/stock-valuation.php`
- `tests/stocktaking.php`
- `tests/storage-locations-browser.mjs`
- `tests/storage-locations.php`
- `tests/ticket-issuance-browser.mjs`
- `tests/ticket-issuance.php`
- `tests/ticket-receipt-presentation.php`
- `tests/tracking-qr-browser.mjs`
- `tests/webroot-guardrail.sh`
- `tests/workspace-browser.mjs`

Test files are not UI screens. Browser test coverage and the screen/state each test exercises will be cross-referenced during Phase 2 and Phase 3.


## 9. Verified route-to-template and shared-shell map

The route wrappers and view includes were inspected directly. The following is the source-level composition map at the audited checkpoint. “Inline” means the route emits its page markup directly; it does not mean the screen is a single component.

| Route | Rendered view / shell | Source-level access boundary (summary) |
|---|---|---|
| `index.php` | Public landing page, inline | Public |
| `learn.php` | `views/learning/center.php` | Authenticated account |
| `track.php` | `views/public/tracking.php` | Public tracking token/session flow |
| `admin/acquisition_costs.php` | Inline + `views/workspace/navigation.php` | Account; `inventory.view` |
| `admin/activate.php` | Inline activation form | One-time activation token; no authenticated workspace |
| `admin/activity.php` | `views/console/activity.php` | Account; activity groups scoped by role |
| `admin/audit-history.php` | `views/console/audit-history.php` | Account; platform or branch audit-view capability |
| `admin/branches.php` | `views/staff/branches.php` | Admin account |
| `admin/cash-exceptions.php` | `views/payments/exceptions.php` | Account; exceptional payment review policy |
| `admin/cash.php` | `views/payments/desk.php` | Account; `cashCanOpen()` |
| `admin/customer-interactions.php` | `views/console/customer-interactions.php` | Account; queue-management or assigned-repair view capability |
| `admin/dashboard.php` | Inline + `views/workspace/navigation.php` | Admin account; reports tab redirects to role-scoped report route |
| `admin/deliveries.php` | Inline + `views/workspace/navigation.php` | Account; delivery-management, assigned-view or remittance capability |
| `admin/device.php` | `views/console/device.php` | Account; repair queue, assigned repair or own-report capability |
| `admin/forgot_password.php` | Inline recovery request | Public; CSRF and request throttling |
| `admin/intake_create.php` | `views/intake/create.php` | Account; `intake.register` |
| `admin/intake_evidence.php` | Private evidence response; no ordinary view | Account; `intake.issue`; scoped form/ticket evidence |
| `admin/intake_issue.php` | `views/intake/issue.php` | Account; `intake.issue` |
| `admin/inventory.php` | Inline + `views/workspace/navigation.php` | Account; `inventory.view` |
| `admin/learning.php` | `views/learning/center.php` | Account |
| `admin/locations.php` | `views/staff/locations.php` | Account; `locations.manage` |
| `admin/login.php` | Inline login form | Public; CSRF and login throttling |
| `admin/logout.php` | State-changing POST endpoint; no page render | Session + CSRF; POST only |
| `admin/mail_outbox.php` | Inline + `views/workspace/navigation.php` | Account; `platform.audit.view` |
| `admin/part_requests.php` | `views/parts/requests.php` | Account; repair-parts-request or repair-queue capability |
| `admin/parts_transfers.php` | Inline + `views/workspace/navigation.php` | Account; `inventory.transfer.manage` |
| `admin/quote.php` | `views/quotes/editor.php` | Account; quote prepare or quote record capability |
| `admin/reports.php` | `views/console/reports.php` | Account; `consoleCanViewReports()` |
| `admin/reset_password.php` | Inline password reset form | Public one-time reset token; CSRF and throttling |
| `admin/staff.php` | `views/staff/manage.php` | Account; platform staff oversight or branch staff management |
| `admin/staff_home.php` | `views/console/home.php` (includes overview and navigation) | Account; canonical approved workspace role |
| `admin/stock_evidence.php` | Private attachment download; no ordinary view | Account; `inventory.view`; attachment is forced download |
| `admin/stocktaking.php` | Inline + `views/workspace/navigation.php` | Account; `inventory.view`; separate approval capability |
| `admin/ticket.php` | Inline ticket/receipt view | Account or public tracking authorization; ticket-scoped data |
| `admin/transfers.php` | Inline + `views/workspace/navigation.php` | Account; inventory transfer management or device-transfer receive capability |

This table records the observed first-level guard and render target, not a final authorization certification. The canonical role matrix, all branch predicates, POST action-level checks and negative cross-branch tests are Phase 2 work. In particular, broad labels such as “Account” are not permission grants.

## 10. Confirmed API-to-screen dependency map

| API | Confirmed consumer | Interaction and classification |
|---|---|---|
| `api/all_courier_locations.php` | `admin/deliveries.php` | GET courier/active delivery map data; JSON interaction |
| `api/courier_location.php` | `admin/deliveries.php` | POST courier location update; JSON state-changing interaction |
| `api/cache_viewport_tiles.php` | `admin/deliveries.php` | POST viewport tile-cache request; JSON state-changing interaction |
| `api/get_location.php` | `admin/deliveries.php`, `js/public-location-map.js` used by public tracking | GET ticket location lookup; scoped staff/public tracking interaction |
| `api/tiles.php` | `admin/deliveries.php`, `js/leaflet-offline-map.js`, public map views | GET map tile image; map asset delivery, not a business-data screen |

The API endpoints are not counted as pages. Each has its own HTTP-method and authorization behavior; their full request/response validation, CSRF, privacy, cache and failure-path audit remains Phase 2.

## 11. Shared view and asset dependency groups

### Shared authenticated workspace shell
- `views/workspace/navigation.php` is included by the console activity, audit-history, customer-interactions, device, home, reports, intake create/issue, learning, staff branch/location/manage, quote, and relevant inline admin screens.
- The navigation template itself depends on `app/console/workspace.php`, `app/authorization/policy.php`, `app/console/activity.php`, and `js/workspace-drawer.js`.
- The common authenticated visual stack is `css/base.css`, `css/dashboard.css`, `css/staff.css`, `css/console.css`, `css/workspace.css`, and `css/workspace-design.css`, with selective page-specific styles.
- `js/workspace-design.js` is the shared presentation interaction layer on the majority of the authenticated screens; `js/workspace.js`, `js/workspace-drawer.js`, and `js/trans.js` are selectively loaded.

### Screen-specific groups
- Public landing: `css/base.css`, `css/landing.css`, `js/landing.js`.
- Public tracking: `css/base.css`, `css/public.css`, Leaflet CSS/JS, `js/leaflet-offline-map.js`, `js/public-location-map.js`, `js/qr-scanner.js`, and `js/public-tracking.js`.
- Staff workspace home: common workspace styles, Leaflet/offline map, QR scanner, `js/workspace.js`, and `js/qr-scanner.js`.
- Intake wizard: `css/intake-wizard.css`, `js/intake-wizard.js`, `js/trans.js`, plus shared workspace styling.
- Intake issuance/ticket receipt: `css/issuance.css`, QR generation/scanning helpers where applicable.
- Cash/payment desk and exceptions: `css/payments.css` plus shared console/workspace styles.
- Reports/activity/audit: `css/reports.css` plus shared workspace styles.
- Learning center: `css/learning.css`, `js/learning.js`.
- Branch and delivery maps: Leaflet CSS/JS and `js/leaflet-offline-map.js`.
- Login and account recovery: `css/login.css`; login additionally uses `css/alerts.css`, `js/login.js`, and shared translation helper where included.

External Font Awesome CDN usage was observed on the landing/login/intake pages. This is recorded as a dependency; offline behavior, integrity pinning and failure fallback are not certified here.

## 12. Phase 1 closeout and remaining audit boundaries

**Phase 1 status: COMPLETE — repository inventory and source-level dependency map committed.**

Completed in this continuation:
- Inspected all 35 route candidates at source level and identified their first-level render target or non-page response behavior.
- Confirmed the 20 view templates are fragments, not additional routes.
- Mapped the five API endpoints to their confirmed screen/JavaScript consumers.
- Identified the shared navigation shell, major view include relationships and page-specific asset groups.
- Captured first-level route guards/capabilities without treating them as a completed permission audit.
- Rechecked the branch's required Integrity CI run: it completed successfully on the Phase 1 inventory commit.

Carry forward to Phase 2:
- Rewrite rules, aliases, dynamic links and actual runtime reachability.
- Full route-by-route capability matrix and branch scoping, including action-level POST checks.
- Every form action, validation state, table behavior, modal/dialog, chart, empty/loading/error state and JS fallback.
- Exhaustive per-screen asset edge reconciliation and dead/unused asset detection.
- API negative tests, cache behavior, privacy boundaries and failure handling.

No GUI code, dependency, framework or business workflow was changed. Phases 0–7 remain audit/planning; implementation remains gated until Phase 7 approval.
