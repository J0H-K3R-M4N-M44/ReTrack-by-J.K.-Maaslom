# Selective feature import register

**Branch:** `integrate-main-features`  
**Baseline:** `MVP-Visual-Implementation-2026-11-30` at `86013596ce5dbe33e8909221e06734ee6ea250de`  
**Source:** orphan `main` snapshot at `685c55885f9271cf5f19312f5b43561405b953dc`  
**Status:** Review and disposition recorded; no source-snapshot feature files imported.

The source snapshot contains useful additions, but a candidate is not automatically an accepted feature. The integration branch retains the Visual implementation wherever a comparable implementation already exists. This register makes explicit which additions are safe, deferred, policy-dependent or rejected.

| Feature / change | Source paths | Existing Visual implementation | Disposition | Reason / next gate |
|---|---|---|---|---|
| Core delivery workflow and repository | `app/delivery/repository.php`, COD delivery browser/test files | Same blob for the delivery repository and sampled COD tests | **Already present — no import** | Keep Visual implementation and its current COD/collection/remittance coverage. |
| Customer live courier GPS | `api/get_location.php`, `views/public/tracking.php`, `js/public-location-map.js`, `database/schema.sql`, courier-location migration | Visual shows saved delivery updates and recorded branch custody; no courier GPS table or public live feed | **Reject from customer tracking** | Sensitive location data is not needed to fulfil repair tracking. Keep coordinates and live polling out of customer portal. Reconsider only after explicit product/privacy approval, purpose limitation, consent, retention and access-control threat model. |
| Staff live courier GPS map | `api/courier_location.php`, `api/all_courier_locations.php`, `admin/deliveries.php` | Visual delivery workspace exists without this live map | **Defer** | Requires explicit staff purpose, courier consent/notice, retention, branch scoping, CSRF, abuse controls and human UAT. |
| Offline map tiles and tile caching | `api/tiles.php`, `api/cache_viewport_tiles.php`, `js/leaflet-offline-map.js`, `tools/cache_offline_tiles.php`, Leaflet assets | Visual recorded-branch map uses a different implementation with explicit fallback | **Defer / redesign** | Current tile endpoint is unauthenticated and unthrottled; cache POST lacks CSRF. Design distinct public branch tile delivery and staff-only cache operations, with rate limits and response/work caps. |
| QR scanning | `js/qr-scanner.js`, `assets/js/jsqr.min.js`, controls in public/staff views | Visual has QR generation/tracking support but no equivalent camera scanner | **Defer pending acceptance** | Require explicit camera permission on user action, stop tracks on every exit, keyboard-accessible dialog/focus handling, error recovery, manual-entry fallback, supported-browser tests and privacy notice. |
| Email notifications | `app/mailer.php`, `app/notify.php`, notification call sites in intake/QA/quotes | Visual password reset sends directly; no unified customer notification dispatcher | **Defer; safe email-only adapter may be designed separately** | Current source mailer archives full email bodies, including password-reset bearer links, and staff outbox renders them. No body/token archive, no staff outbox, generic failure logging and controlled mailbox tests are prerequisites. |
| SMS notifications | `app/sms.php`, calls through `app/notify.php` | No SMS provider adapter in Visual | **Defer / exclude** | Source puts Semaphore API key in GET query string and archives message/phone. Any future adapter must POST credentials in body, validate HTTP/provider status, bound timeout, redact logs and avoid message-body archives. |
| Combined Front Desk role | `app/staff/repository.php`, role checks across admin/app/views/tests | Visual has separate Intake Agent and Cashier roles | **Policy-dependent — blocked** | Group decision requested in Issue #65. Source role catalogue combines roles while route checks/tests still retain INTAKE_AGENT. Requires full permission matrix, compatibility and account migration plan, direct-route negative tests. |
| Global Admin staff visibility | `app/staff/repository.php`, `app/intake/repository.php`, `app/staff/branches.php`, staff views | Visual enforces branch-ownership scope | **Policy-dependent — blocked** | Group decision requested in Issue #65. Global visibility changes authorization scope and new-branch assignment behavior; requires Admin-only server checks, audit, branch-isolation tests and explicit decision on Super Admin vs branch Admin. |
| Drag-and-drop status board | Added inline interaction in `views/console/home.php` | Visual has a status board and keyboard-oriented workspace shell | **Defer pending workflow/accessibility tests** | No import until keyboard/touch alternative, server-side authorization/transition validation, stale-update handling and browser UAT are defined. |
| Workspace drawer | `js/workspace-drawer.js` | Visual has existing workspace navigation and record views | **Defer** | Inspect exact trigger/close/focus behavior and whether it duplicates existing workspace interactions; no demonstrated functional gap justifies import yet. |
| Static landing images | `assets/hero-workshop.jpg`, `assets/services-repair.jpg`, `index.php` changes | Visual has a poster-backed lazy video and existing visual system | **Do not import** | Visual branch has reduced-motion and data-saver handling; preserve its newer landing behavior unless design owner approves a change. |
| Learning guides | `app/learning/guides.php`, `learn.php` | Byte-identical | **Already present — no import** | No code difference to import. |
| Demo regression and COD browser coverage | `tests/demo-regression.mjs`, `tests/cod-delivery-browser.mjs` | Byte-identical | **Already present — no import** | Preserve existing coverage. |
| Visual design, theme and motion | Source CSS/JS and landing changes | Visual has newer theme/motion tokens, responsive diagnostics and reduced-motion tests | **Preserve Visual** | Do not replace Visual styles, theme settings, mobile overflow tests or motion behavior with source snapshot files. |
| UAT, test report, recovery and traceability docs | Shared docs differ | Visual has later run evidence and technician assignment race test | **Preserve Visual; append accepted deltas** | Six security UAT cases and integration blocker traceability were appended without replacing newer Visual evidence. |
| Research DOCX | Root-level `Deep Research Findings for RepairTrack UI_UX.docx` | Absent from Visual | **Do not import at root** | If needed, relocate to `docs/research/`, update references and keep it outside the public document root. |

## Import decision

At this checkpoint, the safe accepted additions are either already present byte-identically or are documentation/test guardrails created directly on the integration branch. No source-snapshot application feature is yet approved for import. This is deliberate: the remaining unique feature candidates require privacy, security, usability or group-policy decisions before code is brought across.

## Required follow-up

1. Obtain the two group decisions in [Issue #65](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/issues/65).
2. If QR scanning, email notifications, drag-and-drop or workspace drawer are desired, record explicit feature acceptance and acceptance criteria before implementation.
3. For any accepted candidate, import only the minimal files/logic, adapt it to Visual architecture and retain existing Visual tests and styles.
4. Re-run static security guardrails, the complete MVP and payment/COD workflows, and all newly added negative tests after each accepted import.
5. Do not merge or deploy until CI, human UAT, Windows/XAMPP restore rehearsal, privacy review and owner sign-off are complete.
