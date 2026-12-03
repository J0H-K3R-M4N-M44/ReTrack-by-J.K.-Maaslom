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

## 3. Security and privacy blockers found in the source snapshot

### 3.1 Password-reset email outbox

`app/mailer.php` archives complete email bodies under `storage/mail_outbox/`; `admin/mail_outbox.php` renders archived content. Password-reset email bodies contain the one-time reset URL/token. The page is available to Admin and Manager roles. This exposes a credential-reset bearer link to staff who can read the outbox.

**Required before integration:** do not archive reset messages or their raw links; keep any diagnostic outbox disabled by default and restricted to an explicit non-production environment. Do not display reset message bodies in the staff console. Add regression tests proving reset tokens never appear in archived files or the UI.

### 3.2 Customer live courier location

The main snapshot adds a live-courier section to `views/public/tracking.php` and supporting location data/API code. This is a privacy-sensitive expansion beyond the Visual branch's recorded branch-custody location and saved status updates.

**Required before integration:** exclude customer access to live courier coordinates and remove the customer-facing live-location section/data path. Retain branch location, delivery status and attempt history only. If the team wants live GPS as a deliberate product change, obtain explicit approval, document purpose/consent/retention/access controls, and threat-model it before implementation.

### 3.3 Tile endpoint

`api/tiles.php` serves cached/MBTiles or remote OSM tile data without requiring a staff session. It also has no request-rate limit.

**Required before integration:** require an authenticated staff session and authorized role/branch context, apply a server-side rate limit, cap response work, and add tests for anonymous access, unauthorized roles and throttling. Do not rely on client-side limits.

### 3.4 JSON POST CSRF

The courier-location and viewport-tile-cache endpoints accept JSON POST bodies but do not validate the session CSRF token.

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

- Complete a systematic path/blob comparison of the source snapshot and Visual branch; classify each path as Visual already has it, genuinely new, safe adaptation, duplicate, or reject.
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
