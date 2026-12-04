# RepairTrack — P0 deployment and security issue register

**As of:** 4 December 2026. This is a **source-level triage register**, not an intrusion finding, penetration test, or statement that the hosted pilot exposes data. No live negative testing was performed and no credentials are included. Owner/host administrator must authorize validation.

| ID | Priority | Source observation / risk hypothesis | Severity basis | Evidence needed and safe mitigation | Status |
| --- | --- | --- | --- | --- | --- |
| SEC-01 | P0 | Old hosted pilot revision is unknown and may differ from `main`/`MVP-Stabilization` | Cannot assign mitigations to the actual deployed build | Identify deployed revision from host dashboard, deployment manifest or read-only files; record hash and configuration without secrets. Freeze changes to pilot | Unverified |
| SEC-02 | P1 | Root `.htaccess` now denies direct access to support/config/database folders, dotfiles and common source/backup extensions | Protection depends on Apache 2.4, mod_rewrite and `AllowOverride`; it does not protect Nginx or an incorrectly configured document root | Prefer a public-only document root; verify equivalent deny rules on any non-Apache host before exposing the app | Source control present; host routing unverified |
| SEC-03 | P0 | Config file is ignored in Git, but actual hosted credential hygiene/secret history is unknown | Real secrets in served locations, copies, logs or stale previews could compromise data | Audit authorized hosting file manager, VCS history, old exports and incident logs offline; rotate implicated credentials only through an approved outage/recovery plan; use least-privileged DB account | Unverified |
| SEC-04 | P0 | Private intake/signature and stock evidence require storage outside the website root | Files include private customer and shop material | Verify actual absolute paths, PHP permissions, direct-URL denial, backup and restore. Never copy genuine files into CI or public docs | Host unverified |
| SEC-05 | P1 | Customer tracking and staff/activation throttling use file-backed single-host storage; public tracking credential lifecycle remains policy-limited | A multi-node deployment would not share counters; tracking codes remain reusable until replaced | Keep single-host assumption explicit; use a shared atomic limiter before multi-node hosting and define tracking-code expiry/revocation policy | Source-level limitation documented |
| SEC-06 | P1 | Session cookie Secure depends on PHP HTTPS signal; reverse-proxy TLS termination is not inferred from arbitrary forwarded headers | Incorrect proxy configuration could cause a cookie without Secure | Configure the trusted proxy/web server so PHP receives the correct HTTPS state; enforce HTTPS and security headers at the edge | Source condition known; host config unverified |
| SEC-07 | P1 | Password recovery relies on PHP `mail()` and configured `app_url`; provider delivery is external | Delivery can fail or send wrong-site links | Keep generic responses, hashed single-use 30-minute tokens and CSRF; configure HTTPS `app_url` and verify mail transport only if a provider is later connected | Source flow covered by local mail-sink tests; provider delivery unverified |
| SEC-08 | P2 | Runtime portability depends on host PHP extensions, MySQL/MariaDB compatibility and private-directory ACLs | Platform configuration can prevent uploads or expose private files if ACLs are wrong | Keep PHP filesystem paths platform-neutral; configure NTFS ACLs on Windows or restrictive ownership/modes on Linux; CI recovery verifies application SQL/evidence logic | Code-level guidance documented; host ACLs are operator configuration, not an EDP gate |
| SEC-09 | P1 | Manual cross-role, accessibility and customer privacy UAT incomplete | Automated tests cannot establish practical usability or host operational safety | Execute UAT-01 to UAT-20 and sign-off real observations; prioritize CSRF, direct-link denials and money/stock concurrency | Not executed |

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
- Attempt-counter files are reset on reuse but are not automatically garbage-collected. A distributed source of unique identities could grow the temporary directory over time; add a bounded maintenance cleanup/retention routine before any public multi-user deployment.
- The Secure session-cookie flag depends on PHP's `$_SERVER['HTTPS']`. A reverse proxy must correctly communicate trusted HTTPS state to PHP; the application must not blindly trust arbitrary client-supplied forwarded headers.
- The example `app_url` is HTTP localhost for development. A future HTTPS deployment must set the real HTTPS origin and enforce HTTPS/HSTS at the web server or trusted proxy. No universal global CSP was established by this source review.
- Stock PDFs are signature/MIME checked and downloaded, but no malware scanner, content disarm/reconstruction or PDF sanitization is implemented.
- Recovery email depends on PHP `mail()`; a local CI mail sink verifies link construction, not delivery, SPF/DKIM/DMARC or provider retries.
- No production monitoring/alerting configuration was found. Connected repository tools did not expose a complete Dependabot/secret-scanning/code-scanning alert inventory.
- This is a source review plus automated regression evidence, not a penetration test. All PHP endpoints and every output sink have not been exhaustively manually audited in this pass.

### Cross-platform scope

The former Windows/XAMPP rehearsal gate has been removed. The runtime uses generic PHP filesystem APIs and PDO MySQL; Windows private storage must be protected by NTFS ACLs. The Linux Bash recovery script is CI test tooling and is not claimed to be a Windows-native backup utility. See [cross-platform setup notes](mvp-windows-acceptance-handoff.md) and [recovery evidence](mvp-recovery-rehearsal.md).

No production credentials, live customer data, production host settings or external mail accounts were accessed or changed. No merge or deployment is authorized by this register.
