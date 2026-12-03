# Main snapshot integration review

**Status:** In progress — review only; no feature files imported yet  
**Review date:** 3 December 2026  
**Integration branch:** `integrate-main-features`  
**History-bearing base:** `MVP-Visual-Implementation-2026-11-30` at `86013596ce5dbe33e8909221e06734ee6ea250de`  
**Source snapshot:** `main` at `685c55885f9271cf5f19312f5b43561405b953dc`

## 1. History and comparison method

The source snapshot and the Visual implementation branch have no common Git ancestor. GitHub's commit comparison endpoint returns 404 ("No common ancestor"). Therefore this review uses path-by-path content/blob comparison, not a merge-base diff. The source snapshot commit lists the complete repository tree as additions because it is an orphan snapshot; those additions must not be interpreted as 200 genuinely new features.

The integration branch was created from the Visual implementation branch. Neither `main` nor the frozen UAT branch was changed.

## 2. Initial file comparison

The following main-snapshot files are absent from the Visual branch and are therefore candidates for selective integration, subject to security review:

- `api/tiles.php`
- `api/cache_viewport_tiles.php`
- `api/all_courier_locations.php`
- `api/courier_location.php`
- `app/mailer.php`
- `app/sms.php`
- `app/notify.php`
- `admin/mail_outbox.php)

Shared files are not to be overwritten wholesale. Examples confirmed to exist on both branches with different blob contents include:

- `views/public/tracking.php`
- `app/password_reset.php`
- `database/schema.sql`
- `app/staff/repository.php`

The Visual branch's public tracking template describes saved staff updates and recorded branch custody. The main snapshot adds a customer-facing live-courier section. Preserve the Visual version unless the team explicitly approves a documented product/privacy change.


## 2.1 Expanded targeted blob comparison

A targeted content/blob comparison was performed for the high-risk and feature-bearing paths below. This is materially more informative than treating every file in the orphan snapshot as a new file, but it is **not yet a complete comparison of all 295 paths**. The remaining paths must still be enumerated and classified before feature import.

### Main-only paths confirmed absent from the Visual branch

- `api/tiles.php`
- `api/cache_viewport_tiles.php`
- `api/all_courier_locations.php`
- `api/courier_location.php`
- `api/get_location.php`
- `js/leaflet-offline-map.js`
- `js/qr-scanner.js`
- `database/migrations/courier_locations.sql`
- `tools/cache_offline_tiles.php`
- `app/mailer.php`
- `app/sms.php`
- `app/notify.php`
- `admin/mail_outbox.php`
- `Deep Research Findings for RepairTrack UI_UX.docx` (confirmed absent from Visual using base64 fetch)
- `assets/hero-workshop.jpg`
- `assets/js/jsqr.min.js`
- `assets/js/leaflet.js`
- `assets/services-repair.jpg`
- `assets/css/leaflet.css`
- `js/workspace-drawer.js`

These are candidates, not approved imports. In particular, the courier-location files and notification stack are blocked by the findings in section 3. The full main snapshot has 295 paths. A Visual-branch existence check was completed for all 295: 20 are confirmed absent and 275 are present. Binary assets and the root DOCX were checked with base64 fetches to distinguish true absence from UTF-8 decoding failures.

### Shared files with identical blob contents

The following sampled paths are already present with identical content; they should not be copied from main:

- `app/auth.php`
- `app/delivery/repository.php`
- `learn.php`
- `app/learning/guides.php`
- `tests/demo-regression.mjs`
- `tests/cod-delivery-browser.mjs`
- `README.md`
- `.github/workflows/demand-analytics-browser.yml`

This confirms that delivery-domain logic, the learning guide, demo regression and the demand-analytics workflow are not wholly new in the main snapshot. Two additional binary assets, `assets/admin-repair-illustration.jpg` and `assets/login-bg.mp4`, were compared by blob SHA and are identical.

### Shared files with different blob contents — preserve and review, do not overwrite

- `admin/deliveries.php`: main adds a live-deliveries GPS map, offline map controls and tile caching UI; Visual has the shorter existing delivery workspace. The delivery repository itself is identical.
- `views/public/tracking.php`: main adds QR scanning controls and a live-courier map section; Visual retains the recorded-branch and staff-update experience.
- `app/public/tracking.php`: main changes a staff-role authorization condition to include CASHIER.
- `app/password_reset.php`: main routes reset email through the new mailer and includes the reset URL in HTML and plain text; Visual sends directly with `mail()` and removes the reset token if delivery fails.
- `app/staff/repository.php`: main consolidates the role catalogue to CASHIER "Front Desk (Intake & Cashier)" and implements a global Admin staff scope; Visual keeps separate INTAKE_AGENT and CASHIER roles and branch-ownership scoping.
- `js/public-location-map.js`: main adds live-courier map behavior and polling; Visual contains the recorded branch map behavior.
- `docs/mvp-uat-checklist.md`, `docs/mvp-test-report.md`, `docs/mvp-windows-acceptance-handoff.md`, `docs/requirements-traceability.md`: both branches have these documents, but their blobs differ. Keep the Visual branch's newer UAT and visual-regression evidence as the baseline; selectively add accepted new scenarios rather than replacing the documents.
- `css/workspace-design.css`: blobs differ; keep the Visual branch's later theme and motion work.
- `.github/workflows/mvp-stabilization.yml` and `.github/workflows/payment-pickup.yml`: both exist but differ. Preserve the Visual branch's expanded viewport/theme/motion and payment regression workflow coverage; merge any genuinely new tests/path filters deliberately.


### Comparison coverage and limitations

- All 295 paths listed by the orphan `main` commit were checked for presence on the Visual branch: 275 present, 20 confirmed absent.
- The orphan commit supplies unified patches for 97 paths. Those 97 text patches were reconstructed and compared against the corresponding Visual-branch file contents.
- The remaining 198 paths have no patch in the commit API response (large text files, binary assets, or other omitted patches). They were checked for path presence, but their blob contents were not all compared. Critical shared files among them (schema, CSS/theme, UAT/evidence documents, public tracking, staff scope, delivery UI and workflows) were separately compared by blob SHA/content.
- Two binary assets were confirmed identical by SHA; other binary assets were checked for existence using base64 fetches. This review is therefore a complete path-presence inventory and a targeted content review, **not** a claim that every one of the 275 shared blobs has had a full content diff.
- Before importing broad documentation, migration, test or asset sets, perform SHA/content comparisons for the remaining patchless shared paths and classify their differences. Do not copy them merely because the orphan commit lists them as additions.

## 2.2 Feature classification from the targeted comparison

| Main snapshot item | Visual branch status | Initial disposition |
|---|---|---|
| Core delivery workflow/repository | Present, identical repository blob | Already exists; do not replace |
| Staff delivery live GPS map | Changed delivery page plus new location APIs/migration | New feature; privacy/security review required |
| Customer live courier map | New public template/JS/API path | Reject by default; do not expose live GPS to customers |
| Offline map/tile support | New tile APIs, cache tool and offline map JS; existing public map JS modified | Candidate after auth, rate-limit, CSRF and public-map architecture review |
| QR scanner | New scanner JS and public tracking control | Candidate; inspect permissions, browser support and camera consent before integration |
| Email/SMS notification transport | New mailer, SMS and dispatcher modules | Candidate only after outbox and credential-transport fixes |
| Learning guides | Existing identical learning guide file | Already exists |
| Demo regression / COD browser coverage | Sampled tests are identical | Already exists; keep Visual workflow integration |
| Staff role consolidation | Shared role repository differs | Policy decision and migration required; not a simple file copy |
| Global Admin staff scope | Shared staff repository differs | Policy decision and authorization review required |
| UAT/evidence/docs | Shared files differ | Preserve Visual evidence; add new traceability only after features pass tests |

## 2.3 Important endpoint authorization detail

The courier APIs do not all have the same exposure:

- `api/get_location.php` accepts either a branch-assigned staff session **or a valid public tracking session** for the ticket, then returns courier latitude/longitude when available. This is the direct customer live-GPS exposure.
- `api/courier_location.php` requires ADMIN, MANAGER or COURIER staff role, but its JSON POST path has no CSRF validation.
- `api/cache_viewport_tiles.php` requires a logged-in staff account, but its JSON POST path has no CSRF validation. It caps work per request, but no cross-request rate limiter was found in the inspected file.
- `api/all_courier_locations.php` requires ADMIN or MANAGER and constrains records by branch assignment.
- `api/tiles.php` does not start a staff session or check an account/role and has no application-level rate limiter in the inspected file. It is used by both public branch-map and staff map code, so simply requiring staff authentication would break public branch maps. The safe design needs a deliberately scoped public tile route or a protected split between public map tiles and staff-only cache operations.

## 2.4 Role-policy inconsistency to resolve before migration

The main snapshot's role catalogue omits `INTAKE_AGENT` and presents `CASHIER` as the combined Front Desk role. However, existing routes and tests in that same snapshot still contain `INTAKE_AGENT` checks/fixtures (including delivery and intake paths). This is not a completed role migration. Do not remove legacy authorization checks or migrate accounts until the group chooses the policy and a migration/compatibility plan is tested.

The main snapshot's staff repository explicitly describes a global Super Admin view of non-admin staff across all branches. The Visual branch uses branch-ownership scoping for staff visibility/management. This is an authorization-scope change, not merely a display change; preserve the Visual behavior pending explicit group approval.

## 3. Security and privacy blockers found in the source snapshot

### 3.1 Password-reset email outbox

`app/mailer.php` archives complete email bodies under `storage/mail_outbox/`; `admin/mail_outbox.php` renders archived content. Password-reset email bodies contain the one-time reset URL/token. The page is available to Admin and Manager roles. This exposes a credential-reset bearer link to staff who can read the outbox.

**Required before integration:** do not archive reset messages or their raw links; keep any diagnostic outbox disabled by default and restricted to an explicit non-production environment. Do not display reset message bodies in the staff console. Add regression tests proving reset tokens never appear in archived files or the UI.

### 3.2 Customer live courier location

The main snapshot adds a live-courier section to `views/public/tracking.php` and supporting location data/API code. This is a privacy-sensitive expansion beyond the Visual branch's recorded branch-custody location and saved status updates.

**Required before integration:** exclude customer access to live courier coordinates and remove the customer-facing live-location section/data path. Retain branch location, delivery status and attempt history only. If the team wants live GPS as a deliberate product change, obtain explicit approval, document purpose/consent/retention/access controls, and threat-model it before implementation.

### 3.3 Tile endpoint

`api/tiles.php` serves cached/MBTiles or remote OSM tile data without starting a staff session or checking an account/role. No application-level request-rate limiter was found in the inspected file. It is also used by public branch maps, so remediation must preserve the public map use case without granting access to staff-only cache operations.

**Required before integration:** require an authenticated staff session and authorized role/branch context, apply a server-side rate limit, cap response work, and add tests for anonymous access, unauthorized roles and throttling. Do not rely on client-side limits.

### 3.4 JSON POST CSRF

The courier-location and viewport-tile-cache endpoints accept JSON POST bodies but do not validate the session CSRF token. The courier-location endpoint is role-gated (Admin, Manager or Courier); the viewport-cache endpoint requires a logged-in staff account. Both still need CSRF protection.

**Required before integration:** add the shared CSRF validation to every session-authenticated JSON POST endpoint, including both JSON and form-encoded request paths. Inventory all endpoints that read `php://input`; test missing, invalid and valid tokens.

### 3.5 SMS credential transport

`app/sms.php` sends the Semaphore API key in a GET query string. Query strings can be retained in intermediary/server logs.

**Required before integration:** use the provider's POST API with the API key in the request body, validate the provider response/status, set a bounded timeout, and test that the key is never present in the request URL or logs.

### 3.6 Root-level research document

The source snapshot contains `Deep Research Findings for RepairTrack UI_UX.docx` at repository root.

**Required before integration:** relocate the report under `docs/research/` (preserving the source document) or otherwise block it from the application/release root. Keep the Markdown research traceability references aligned with its new location.

## 4. Team policy decisions — not assumed

The source snapshot implements these choices, but code is not evidence of group approval:

1. **Intake and Cashier role:** the snapshot labels `CASHIER` as "Front Desk (Intake & Cashier)" while several intake routes and tests still recognize `INTAKE_AGENT`. The group must decide whether these are one role. If yes, define the account migration, compatibility period, authorization changes, seed updates and tests before dropping legacy checks.
2. **Admin staff visibility:** the snapshot implements a global Admin view of non-admin staff across branches. The group must decide whether this is intended. If yes, retain server-side Admin-only authorization and audit access; if no, restore branch-scoped visibility and tests.

No role migration or policy-dependent authorization change is included in this review checkpoint.

## 5. Evidence and acceptance work still required

- Complete the remaining path/blob comparison for all 295 paths in the orphan snapshot. The targeted high-risk comparison above is not a claim that all 295 paths have been individually classified; classify each remaining path as Visual already has it, genuinely new, safe adaptation, duplicate, or reject.
- Remediate the blockers above before importing affected files.
- Add tests for each security boundary and all newly accepted workflows.
- Update requirements traceability, system gaps, test report, UAT checklist, Windows handoff and CI workflow path filters/commands.
- Run the full relevant CI suite on this integration branch and inspect artifacts.
- Keep the frozen UAT branch separate until the reviewed integration is accepted.

## 6. Protected refs and release controls

- No unrelated-history merge was performed.
- No force push, merge, deployment or production change was performed.
- Keep the existing orphan `main` snapshot available until the team agrees on the canonical branch and backup name.
- Replacing `main` is a history rewrite and must wait for explicit groupmate coordination/approval. After approval, create and verify a backup ref before changing the default branch pointer.
- The integration branch must pass CI and receive human review before it is merged into the Visual implementation line.


## 2.5 Exhaustive path/blob inventory completed — 3 December 2026

The full source-file inventory and Git blob identity comparison is recorded in [main snapshot path inventory](main-snapshot-path-inventory.md).

The independent tree comparison confirms **295 source files**, **285 Visual files**, **275 shared paths**, **221 byte-identical shared blobs**, **54 different shared blobs**, and **20 source-only paths**. Every one of the 295 source paths has an explicit row; all 54 changed shared paths have a semantic disposition note; all 20 source-only paths are listed. The 20 source-only files comprise 5 API endpoints, 4 notification/outbox files, 3 map/QR library assets, 2 image assets, 1 courier-location migration, 3 map/QR/workspace JavaScript files, 1 offline-tile cache tool and 1 root research DOCX (see exact register for the authoritative list).

**Phase 1 status:** path-by-path inventory and byte-level comparison are complete. No feature import is approved by this completion. The six blocker gates, group decisions, selective integration, documentation/UAT/CI updates and full test execution remain open.


## 7. Integration gate status — 3 December 2026

| Required gate | Status | Evidence / remaining work |
|---|---|---|
| 1. Full path-by-path comparison | **COMPLETE** | [Exhaustive path/blob inventory](main-snapshot-path-inventory.md): 295/295 source paths inventoried; 275 shared; 221 identical blobs; 54 changed blobs; 20 source-only paths; each changed path has a semantic disposition. |
| 2. Six security/privacy blockers and regression tests | **CONTAINED ON INTEGRATION BRANCH** | [Security remediation record](integration-security-remediation.md); 24 static guardrails passed in [run 47036207688](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47036207688). Unsafe source-only feature bundles are excluded rather than merged. This does not remediate the orphan source snapshot or deployed host. |
| 3. Front Desk and global Admin policy decisions | **PENDING GROUP** | [Issue #65](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/issues/65). Visual role separation and branch scope remain unchanged until explicit decisions are recorded. |
| 4. Selective feature imports | **REVIEW COMPLETE; NO NEW SOURCE FEATURE APPROVED FOR IMPORT YET** | [Selective feature import register](selective-feature-import-register.md). Features already present identically remain untouched; live GPS is rejected from customer tracking; maps, QR, notifications and drag/drop are deferred behind their stated gates; Visual UI and test implementations are preserved. |
| 5. Documentation, UAT, CI and full test suite | **AUTOMATED WORK COMPLETED; HUMAN UAT PENDING** | UAT-35..40 added; requirements traceability and Windows/XAMPP handoff updated; integration guardrail workflow added; full MVP [run 47036340780](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47036340780) passed 4/4 jobs; payment/pickup/COD [run 47036347579](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47036347579) passed 1/1 job. Human UAT-01..40 and Windows/XAMPP restore are not yet performed. |

### Work performed on the integration branch

- Added the complete source path/blob inventory and per-path dispositions.
- Added a static integration security guardrail suite and CI workflow; 24 checks passed.
- Added six security-specific UAT scenarios (UAT-35 through UAT-40).
- Updated requirements traceability, MVP test report and Windows/XAMPP handoff.
- Added a selective feature import register.
- Added Issue #65 for the two authorization policy decisions.
- Enabled the full MVP and payment/COD suites on the integration branch and observed both complete successfully.

### Explicitly not done

- No source-snapshot feature implementation was copied into the Visual-based integration branch.
- No role migration or global Admin scope change was made.
- No schema migration was applied.
- No changes were made to `main`, the frozen UAT branch or the Visual baseline.
- No merge, force-push, production deployment, live host scan or customer-data operation was performed.

**Release decision:** keep `integrate-main-features` isolated. The branch has passed its current automated integration/security checks, but it is not a release candidate until the group decisions are recorded, any accepted feature work is completed, human UAT-01..40 is dispositioned, Windows/XAMPP restore is signed off, and host-specific privacy/security checks are verified.
