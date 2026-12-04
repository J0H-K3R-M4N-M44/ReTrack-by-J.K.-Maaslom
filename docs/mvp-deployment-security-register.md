# RepairTrack — P0 deployment and security issue register

**As of:** 4 December 2026. This is a **source-level triage register**, not an intrusion finding, penetration test, or statement that the hosted pilot exposes data. No live negative testing was performed and no credentials are included. Owner/host administrator must authorize validation.

| ID | Priority | Source observation / risk hypothesis | Severity basis | Evidence needed and safe mitigation | Status |
| --- | --- | --- | --- | --- | --- |
| SEC-01 | P0 | Old hosted pilot revision is unknown and may differ from `main`/`MVP-Stabilization` | Cannot assign mitigations to the actual deployed build | Identify deployed revision from host dashboard, deployment manifest or read-only files; record hash and configuration without secrets. Freeze changes to pilot | Unverified |
| SEC-02 | P1 | Root `.htaccess` now denies direct access to support/config/database folders, dotfiles and common source/backup extensions | Protection depends on Apache 2.4, mod_rewrite and `AllowOverride`; it does not protect Nginx or an incorrectly configured document root | Prefer a public-only document root; verify equivalent deny rules on any non-Apache host before exposing the app | Source control present; host routing unverified |
| SEC-03 | P0 | Config file is ignored in Git, but actual hosted credential hygiene/secret history is unknown | Real secrets in served locations, copies, logs or stale previews could compromise data | Audit authorized hosting file manager, VCS history, old exports and incident logs offline; rotate implicated credentials only through an approved outage/recovery plan; use least-privileged DB account | Unverified |
| SEC-04 | P0 | Private intake/signature and stock evidence require storage outside the website root | Files include private customer and shop material | Verify actual absolute paths, PHP permissions, direct-URL denial, backup and restore. Never copy genuine files into CI or public docs | Host unverified |
| SEC-05 | P1 | File-backed limiter remains single-host; opportunistic expired-counter cleanup and a 2,048-file fail-closed cap are now implemented | Multi-node deployments do not share counters; active counter identities can exhaust the cap and temporarily deny new requests | Keep single-host assumption explicit; use a shared atomic limiter before multi-node hosting and define tracking-code expiry/revocation policy | Cleanup regression passed in CI; multi-node limitation remains |
| SEC-06 | P1 | Session cookie Secure follows PHP HTTPS signal or explicit trusted-proxy override; host configuration remains unverified | Incorrect proxy configuration could cause a cookie without Secure | Set `REPAIRTRACK_FORCE_SECURE_COOKIES=1` when TLS terminates before PHP; enforce HTTPS at the trusted edge | Source override verified; host config unverified |
| SEC-07 | P1 | Password recovery relies on PHP `mail()` and configured `app_url`; provider delivery is external | Delivery can fail or send wrong-site links | Keep generic responses, hashed single-use 30-minute tokens and CSRF; configure HTTPS `app_url` and verify mail transport only if a provider is later connected | Source flow covered by local mail-sink tests; provider delivery unverified |
| SEC-08 | P2 | Runtime portability depends on host PHP extensions, MySQL/MariaDB compatibility and private-directory ACLs | Platform configuration can prevent uploads or expose private files if ACLs are wrong | Keep PHP filesystem paths platform-neutral; configure NTFS ACLs on Windows or restrictive ownership/modes on Linux; CI recovery verifies application SQL/evidence logic | Code-level guidance documented; host ACLs are operator configuration, not an EDP gate |
| SEC-09 | P2 | Human cross-role/accessibility UAT has not been performed | Automated tests do not establish practical usability or host operational safety; this is not a source-level vulnerability | Continue automated authorization, CSRF, direct-link denial and money/stock concurrency regressions. Human UAT is deferred by the project's manpower constraint and is not a gate for this source-level integrity review | Deferred; not a source-level finding or project gate |

## Hard stop conditions

Do **not** deploy or merge a release candidate if an authorized audit identifies publicly served credential/config/backup/private files, cross-customer quote leakage, bypassable role gates, invalid cash/stock writes, or an unrepeatable backup/restore. Disable public access under the host owner's incident-response process if real exposure is discovered; preserve evidence without copying private data into reports.

## Authorized inspection procedure

1. Ask the host administrator for exact deployment revision, vhost/document root, PHP/MySQL versions, server topology and *redacted* configuration mapping. Do not retrieve passwords into ChatGPT or repository issues.
2. Review server routing and static-source exposure with an approved test plan and **synthetic** markers only; do not fuzz, brute-force or scan the live pilot. Separate “at risk” from actually reproducible exposure.
3. Check ignored `config/config.php`, private storage and old export directories using host-side read-only review; do not commit secrets. Record redacted evidence reference and named owner.
4. Reproduce concerns against a disposable isolated copy; add automated negative tests before changing session, auth, inventory, money or schema logic.
5. Close each register row only after remediation, repeatable verification and owner sign-off. Revalidate on the **deployed commit** rather than inferring safety from a development branch.

**Current boundary:** this register authorizes documentation and safe local testing only. It does not authorize changes to production files, customer data, migrations, account permissions or live traffic.


## Source-branch follow-up — 4 December 2026

The following observations apply only to `integrity-review-2026-12-04`; they do not establish the state of the older hosted pilot:

- **SEC-02:** A root `.htaccess` deny-list is now tracked. It blocks direct HTTP access to application/configuration/database/support folders, dotfiles (except ACME challenges), and common source/backup/operational extensions. The synthetic Apache 2.4 regression passed on this branch. This is Apache-specific: Nginx or other hosting must receive equivalent server-level rules, and the actual document root, `AllowOverride`, and host routing remain unverified.
- **SEC-04:** The source now requires inventory evidence storage outside both the project and document root; it validates actual file content and size, stores a SHA-256 digest, rechecks integrity on download, enforces branch-scoped access, and audits downloads. Automated evidence/migration checks passed on the application-code checkpoint; actual host paths, filesystem permissions, backup and restore remain unverified.
- **Role and custody regression:** The canonical policy separates Courier device-custody receipt from parts-inventory receipt. Couriers may confirm assigned device handovers but cannot post destination stock. Transfer-list visibility is destination-scoped for Couriers; origin-only Couriers cannot view outgoing manifests, while Branch Managers retain their source/destination operational visibility. The service regression covers origin-only denial, destination receipt, discrepancy resolution, full-ticket acceptance, technician-assignment clearing, and audit records. The latest staff-activity workflow passed on `fad9e60` (including the handover service and browser regression step); the dashboard usability workflow and its role-policy, single-ticket lifecycle, and restore-rehearsal jobs also passed on that same head.
- **SEC-09:** Manual UAT remains intentionally deferred due to the project's manpower constraint. Automated browser and service regressions are being used as the available verification path, but they do not prove host security or replace owner approval where real deployment is considered.

**No deployment, merge, production configuration inspection, or production-data operation was performed.** The deployed revision and host security posture remain unverified; do not treat this source-branch work as release clearance.


- **SEC-10 — Canonical role enforcement (source branch):** Legacy role-name checks that rejected canonical Branch Manager/Front Desk users or admitted Super Admin to operational pages have been replaced with explicit capabilities in the reviewed intake, part-request, customer-interaction, quote, cash, device, delivery and tracking routes/services. Global email outbox access now requires platform audit capability. Canonical-role service and browser regressions passed on source checkpoint `87bd235`. Remaining endpoint audit is still open.
- **SEC-11 — Courier location ownership and CSRF (source branch):** Courier GPS writes require a dispatched/in-progress run assigned to the authenticated Courier, active branch assignment, execution capability, explicit run ID and valid CSRF token. Branch Managers have assigned-branch read access only; Front Desk and unrelated staff cannot read courier GPS. PHP and browser COD delivery regressions passed on source checkpoint `87bd235`. Host deployment remains unverified.
- **SEC-12 — Global email outbox scope (source branch):** The global outbox now requires platform audit oversight; Branch Managers cannot browse outbound email/reset content across branches without a branch-specific filter. This is a source change only; no mail delivery or production mailbox was inspected.

These source-branch controls do not change the status of SEC-01 through SEC-09. The deployed revision, host routing, secrets, HTTPS/session settings, actual private evidence storage and external mail delivery remain unverified. Windows/XAMPP rehearsal is no longer a project gate. Manual UAT remains deferred; automated checks do not certify production readiness.


## Application-wide source audit continuation — 4 December 2026

Reviewed current source on `integrity-review-2026-12-04` across authentication/session handling, password recovery, staff activation, HTML output helpers, database access, intake/stock evidence, delivery ownership, Apache routing and recovery scripts.

### Controls observed

- Staff login uses `password_verify()`, a dummy hash for unknown users, CSRF validation, session ID regeneration, idle expiry, strict-mode/cookie-only sessions and fresh account/role/branch-scope checks.
- Login and staff activation use a file-backed limiter. Customer tracking also uses the same single-host design.
- Password reset tokens are 256-bit random values; only SHA-256 hashes are stored. They expire after 30 minutes, are single-use, invalidate earlier sessions through the credential fingerprint, and the response does not disclose whether an email exists.
- **New fix on this branch:** public password-reset requests now use the same per-IP and per-address attempt limiter before account lookup or mail delivery. A focused browser regression checks the sixth request for one address and twenty-first request from one IP are rejected with HTTP 429 and `Retry-After: 900`. Reset issuance now locks the active staff row and checks the one-minute cooldown in the same transaction, preventing concurrent requests from invalidating the link just emailed. The focused browser regression passed in [Staff activity isolation run 47320178521](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47320178521), on source checkpoint `22dea07e8ae3512766b27f400cf623a8381d798d`. Other workflow groups remain separate checks.
- Output helper `h()` applies UTF-8 `htmlspecialchars` with quotes and substitution. Reviewed repository paths use prepared statements for variable data; dynamic table/column identifiers in the stock evidence service are selected from fixed internal allowlists.
- Intake and stock evidence use random stored filenames, private paths outside project/document root, content/MIME/size checks, checksums and per-download authorization. Stock PDF evidence is served as an attachment with restrictive response headers and CSP sandbox.
- Delivery run reads/writes are tied to active branch assignment and assigned Courier ownership; COD recipient mismatch and completed-run replay are denied by browser/service regression.
- Root Apache rules deny direct access to support/config/database folders, dotfiles and common source/backup extensions. This applies only when the host uses Apache 2.4 with the expected rewrite/override configuration.

### Remaining source/security findings

- The file-backed attempt limiter is single-host. It is acceptable only under that documented topology; multiple web nodes require a shared atomic limiter. Windows directory mode bits are not equivalent to NTFS ACLs.
- The original no-cleanup finding is being remediated by threshold-triggered, lock-protected deletion of expired counters and a hard file cap. The latest cleanup regression is pending CI; the limiter remains single-host.
- The Secure session-cookie flag depends on PHP's `$_SERVER['HTTPS']`. A reverse proxy must correctly communicate trusted HTTPS state to PHP; the application must not blindly trust arbitrary client-supplied forwarded headers.
- The example `app_url` is HTTP localhost for development. A future HTTPS deployment must set the real HTTPS origin and enforce HTTPS/HSTS at the web server or trusted proxy. No universal global CSP was established by this source review.
- Stock PDFs are signature/MIME checked and downloaded as attachments. Uploaded PDFs now require a ClamAV scan before persistence; the scanner regression is pending CI. Content disarm/reconstruction and PDF sanitization remain unimplemented.
- Recovery email depends on PHP `mail()`; a local CI mail sink verifies link construction, not delivery, SPF/DKIM/DMARC or provider retries.
- No production monitoring/alerting configuration was found. Connected repository tools did not expose a complete Dependabot/secret-scanning/code-scanning alert inventory.
- This is a source review plus automated regression evidence, not a penetration test. All PHP endpoints and every output sink have not been exhaustively manually audited in this pass.

### Cross-platform scope

The former Windows/XAMPP rehearsal gate has been removed. The runtime uses generic PHP filesystem APIs and PDO MySQL; Windows private storage must be protected by NTFS ACLs. The Linux Bash recovery script is CI test tooling and is not claimed to be a Windows-native backup utility. See [cross-platform setup notes](mvp-windows-acceptance-handoff.md) and [recovery evidence](mvp-recovery-rehearsal.md).

No production credentials, live customer data, production host settings or external mail accounts were accessed or changed. No merge or deployment is authorized by this register.


## Application-wide security audit — second pass

**Scope:** source review of the current `integrity-review-2026-12-04` branch only. This is not a production-host inspection or penetration test.

### Additional controls verified

- **Shared response headers (verified):** `startAppSession()` applies `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, and `Cache-Control: no-store, private` to session-backed routes. Password recovery and customer tracking explicitly tighten the referrer policy to `no-referrer`. The password-reset browser regression, including the no-store assertion, passed in [Staff activity isolation run 47327263411](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47327263411).
- **Intake upload:** `admin/intake_issue.php` requires the intake capability, session-bound form state, CSRF and a current draft version. `intakeStoreUpload()` requires `is_uploaded_file()`, checks actual image bytes/MIME, a 5 MB per-file limit and image dimensions/pixel count, then uses a random 192-bit filename in private storage.
- **Inventory evidence upload:** `admin/parts_transfers.php` requires CSRF and delegates to the evidence service. The service verifies actual MIME/content, limits each file to 5 MB, validates image dimensions or the PDF signature, stores random names outside public folders, records SHA-256 and caps a case at six files.
- **Evidence downloads:** intake evidence requires the intake capability and an active assigned-branch relationship (or the session-owned issuance review); stored filenames are format-checked, symlinks are rejected, and image bytes are re-inspected. Inventory evidence rechecks branch authorization on every download, verifies the stored size/MIME/SHA-256, records a download audit event and forces attachment disposition. Both routes use no-store, MIME-sniffing protection and a restrictive sandbox CSP; stock downloads additionally deny framing.
- **CSRF and public actions:** reviewed login, password-reset, activation, logout, customer tracking, customer quote decisions, customer interaction create/reply/withdraw, intake, inventory, parts transfer, cash, delivery, staff, branch, location, device, quote and transfer write handlers validate the session CSRF token before processing POST actions. Logout is POST-only.
- **Output and redirects:** the shared `h()` helper uses UTF-8 `htmlspecialchars` with quote escaping and substitution. Reviewed ticket and inventory views encode customer/staff-supplied values at HTML output. Reviewed redirects target fixed local routes; query parameters are built from explicit allowlists or validated numeric identifiers. This is a sampled review, not proof that every repository output sink has been exhausted.
- **Stored XSS correction (verified):** source review found branch/location names, branch codes, courier timestamps and delivery labels interpolated into Leaflet popup HTML in the customer tracking map, staff branch map, delivery map and role overview. Those popup paths now build DOM elements and text nodes through safe helpers; the shared map-pin renderer assigns untrusted branch-code labels through `textContent`. The dedicated browser regression supplies hostile branch/time values and simulates Leaflet's string-popup HTML parsing. It passed in the `repair-qa-regression` job of [Staff activity isolation run 47324674471](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47324674471).
- **Password recovery:** reset tokens remain 256-bit random, SHA-256 hashed, single-use and 30-minute expiry; issuance is throttled before account lookup and serialized per active user row to prevent concurrent link invalidation.

### Remaining source-level or deployment-dependent risks

- **SEC-05 — limiter retention:** threshold-triggered cleanup now deletes expired one-off counter files under a directory-wide lock and caps counter storage at 2,048 files, failing closed at capacity. The cleanup regression is pending CI. The limiter remains single-host and is not suitable for multi-node hosting.
- **SEC-06 — TLS/session cookie:** the Secure cookie bit follows PHP's HTTPS signal or the explicit `REPAIRTRACK_FORCE_SECURE_COOKIES=1` environment override for a trusted TLS-terminating proxy. The application does not trust arbitrary client-supplied forwarded headers. The override CLI regression passed in [Staff activity isolation run 47326925062](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47326925062). No live proxy was inspected.
- **SEC-02/03/04 — host boundary:** the Apache deny rules, actual document root, config/secret history, private storage paths and filesystem ACLs are not verified on the deployed host. Non-Apache hosts need equivalent deny rules. NTFS ACLs or restrictive Linux ownership/modes remain operator configuration.
- **PDF handling:** PDF inventory evidence is MIME/signature checked and served as an attachment. Uploaded PDFs now require ClamAV scanning before persistence; CI verification is pending. Content disarm/reconstruction and PDF sanitization remain absent.
- **Mail delivery:** password recovery still relies on PHP `mail()`; CI mail-sink tests verify local link construction only, not provider delivery, retries or SPF/DKIM/DMARC.
- **Operations:** no production monitoring/alerting setup or complete GitHub security-alert inventory has been verified.
- **Coverage boundary:** no claim is made that every PHP endpoint and every HTML/JavaScript/URL/document output sink has been exhaustively audited. Continue endpoint inventory and targeted negative tests before closing issue #72.

### Project scope boundary

The separate Windows/XAMPP rehearsal remains removed as a project requirement. Runtime portability is assessed from PHP filesystem APIs and PDO/MySQL source; Windows private storage must use NTFS ACLs. The Linux Bash recovery harness is CI-only. Human UAT is deferred under the manpower constraint and is not a gate for this source-level audit. No merge, deployment, production host change or production-data operation is authorized.

- **Persistent tile-cache exhaustion correction (verified):** the public tile proxy no longer writes arbitrary cache-miss requests to disk. Persistent caching now requires delivery-management capability and CSRF, is globally limited to five requests per 15 minutes, and has a hard 5,000-PNG storage cap. The manager map now supplies its session token. Browser regression passed for anonymous denial, the manager cache token and the sixth request's HTTP 429 response in the `repair-qa-regression` job of [Staff activity isolation run 47324674471](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47324674471).

### Further public-endpoint and limiter hardening — verification pending

- **Customer tracking write abuse (verified):** authenticated customer tracking sessions are now limited to five state-changing messages/requests per tracking token and twenty requests per source IP per 15-minute window, with HTTP 429 and `Retry-After: 900`. Session and CSRF checks remain ahead of the limiter. The customer-interaction browser regression verified five accepted writes and a sixth throttled write in [Staff activity isolation run 47326787655](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47326787655).
- **Limiter storage path hardening (verified):** the shared limiter now resolves its directory under the canonical system temp root, rejects directory/counter symlinks, requires a real private directory, applies Unix 0700 directory and 0600 counter permissions where supported, and rejects non-regular counter files. Windows ACLs remain the operator's responsibility. The focused storage-permissions regression passed in [Staff activity isolation run 47326925062](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47326925062).
- **Trusted TLS cookie override (verified):** the `REPAIRTRACK_FORCE_SECURE_COOKIES=1` override is covered by a CLI regression asserting Secure, HttpOnly and SameSite=Lax in [Staff activity isolation run 47326925062](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47326925062).
- **Still unresolved at this checkpoint:** the new threshold-triggered cleanup has not yet completed its latest CI run; the limiter is not distributed across multiple app nodes.


### Trusted proxy and public-write controls

- `REPAIRTRACK_FORCE_SECURE_COOKIES=1` now provides an explicit operator-controlled way to set the Secure session-cookie flag when TLS terminates before PHP. It is intentionally not inferred from `X-Forwarded-Proto` or other client-supplied headers.
- Customer tracking writes are limited to five state-changing messages/requests per tracking token and twenty per source IP in a 15-minute window. The route returns HTTP 429 with `Retry-After: 900`; session and CSRF validation occur before the limiter.
- The limiter storage now rejects symlinked directories/counters and non-regular files, enforces a private directory and private counter modes on Unix, and retains Windows NTFS ACL responsibility with the host operator.
- Customer write throttling passed in [Staff activity isolation run 47326787655](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47326787655); limiter storage permissions and the trusted TLS cookie override passed in [Staff activity isolation run 47326925062](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47326925062).
- Expired one-off limiter files are now cleaned opportunistically once the threshold is crossed; cleanup and the 2,048-file fail-closed cap await the latest CI verification.


## Application-wide security audit — third pass

**Code scope:** existing `integrity-review-2026-12-04` branch. No live host, production account, customer data, external mail provider or production database was accessed.

### SEC-05 — limiter retention hardening (source change; verified)

- Added a directory-wide cleanup lock so normal limiter writes and expired-file cleanup serialize on a single host.
- The limiter counts only files matching its 64-hex `.json` counter naming convention. Once the counter count plus new identities exceeds 512, it scans and deletes only expired JSON counters with a valid numeric `until` timestamp.
- Cleanup rejects symlinked paths and ignores unrelated names, malformed JSON, fresh counters and non-regular files. The cleanup lock itself must be a regular file.
- The counter directory has a hard 2,048-file limit. If cleanup cannot make enough room for new identities, the limiter fails closed instead of growing storage without bound.
- Added regressions for expired/fresh/malformed/unrelated/symlinked files and automatic threshold cleanup. This is opportunistic cleanup on subsequent requests, not a background scheduler. The limiter remains single-host; multi-node deployments still require a shared atomic limiter.
- The focused cleanup/storage regression passed in [Staff activity isolation run 47331354463](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47331354463).

### Endpoint and direct-POST audit

- Reconciled the top-level HTTP route inventory: 32 `admin/*.php` routes, 5 `api/*.php` routes, public `index.php`, `track.php`, `learn.php`, and 10 CLI-only `tools/*.php` scripts. The tools scripts reject non-CLI requests.
- Reviewed admin route entry gates, HTTP methods, CSRF checks, private evidence download routes, branch/report scope and the protected location/tile APIs. `api/tiles.php` is intentionally public and serves only validated public map tiles.
- Added valid-session-CSRF direct POST denial tests for unauthorized inventory mutations and financial-exception approval across unauthorized seeded roles. Existing cross-branch POST tests continue to verify foreign-branch mutations do not redirect or complete.
- This does not yet cover every mutation route or every role/capability pairing. Inactive-account and branch-deactivation direct-route coverage is still incomplete. The full service-method authorization pass remains open.

### First-party JavaScript output-sink reduction

- Replaced first-party production JS HTML parsing sinks with DOM APIs: QR scanner modal construction, tracking QR image rendering, offline map clearing, and workspace drawer shell construction.
- Workspace drawer route loading and form submission now require same-origin URLs and an explicit admin-route suffix allowlist.
- Added a static CI scan over first-party `js/` and `assets/js/` source files (excluding vendored/minified libraries) for `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, `eval`, and `new Function`.
- The prototype-only wireframe remains in `docs/wireframes/`, outside production. PHP templates, inline scripts, URLs and document output still require a complete sink-by-sink review; no exhaustive clean claim is made.

### PDF evidence — malware scan integration (source change; wrapper verified)

- Uploaded PDF evidence now requires a successful ClamAV `clamscan` result before persistence. The binary is configured through `REPAIRTRACK_CLAMSCAN_BINARY` or `clamav_binary` in the ignored runtime config; `config/config.example.php` documents the default `clamscan` command.
- The scanner is invoked with an argument array rather than a shell command. Missing scanner/process support, infected files and scanner errors fail closed; temporary staged files are removed when the upload is rejected.
- Added regression coverage for a clean scanner result, an infected result and an unavailable scanner. The regression passed in [PHP shop workflow run 47331354290](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47331354290). It uses `/bin/true` and `/bin/false` as controlled scanner stubs to test command handling; it does **not** prove ClamAV is installed or signatures are current on any host.
- **PDF sanitization/content disarm is still not implemented.** Malware scanning is detection, not sanitization. Until a supported CDR/sanitization tool is selected and verified, treat PDFs as untrusted attachments; do not inline-render them. The existing download response forces attachment disposition and restrictive headers.

### Operational verification — unchanged / environment owner required

- Production HTTPS redirects/HSTS, reverse-proxy TLS termination and `REPAIRTRACK_FORCE_SECURE_COOKIES=1` configuration remain unverified.
- Production private-evidence directory ACLs (including NTFS ACLs if Windows is ever chosen), service-account access, backup protection and actual document-root/web-server rules remain unverified.
- PHP `mail()` provider delivery, retry behavior and SPF/DKIM/DMARC remain unverified.
- Production monitoring/alerting and the complete GitHub Dependabot/secret-scanning/code-scanning alert inventory remain unverified.
- These are not source-only closure items. They require redacted host/provider evidence from the deployment owner; no secrets should be placed in repository issues or ChatGPT.


## Fourth-pass output-sink regression — 4 December 2026

The first-party JavaScript sink regression now also inspects inline script blocks embedded in PHP templates under `admin/` and `views/`. It rejects HTML parsing/dynamic-code sinks and rejects PHP short-echo interpolation into executable inline JavaScript unless serialized through `json_encode()`.

Verified on code checkpoint `33260635de289cca352fc7904c9bd559f7d669db`:
- [Staff activity isolation — run 47337565835](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47337565835) — all four jobs passed.
- The output-sink step reported 14 production JavaScript files, 52 PHP templates and 59 inline script blocks scanned.
- [MVP dashboard usability — run 47337565785](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47337565785) — passed.
- [PHP shop workflow — run 47337565945](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47337565945) — passed.

This is a static guard for inline script sinks, not proof that every HTML attribute, URL, document-rendering context or every endpoint/role combination has been manually audited. Those remain open. The branch head may advance with documentation-only commits after this tested code checkpoint; re-run all relevant workflows after any subsequent source/test change.


## Public-root output-sink scan extension — 4 December 2026

The targeted static output-sink scanner now includes inline scripts in the three public root PHP entry points (`index.php`, `learn.php`, `track.php`), in addition to the 32 admin entry points and 20 included view templates. Exact code commit `da8ae778562bbf75999dbffe57d585dfadb04323` passed all five jobs in [integrity CI run 47356409324](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47356409324). The static job reported 14 first-party production JavaScript files, 55 PHP templates/public entry points and 60 inline script blocks scanned, with no configured HTML parsing/dynamic-code sinks.

This scanner is a targeted guardrail, not general PHP taint analysis. It does not establish that every dynamic HTML attribute, URL, generated document or browser rendering context is safe. The full role × route/action × branch/resource direct-request matrix remains incomplete; issue #72 remains open. No deployment or production data was involved.
