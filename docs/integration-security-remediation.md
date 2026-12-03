# Integration security remediation — source snapshot blockers

**Status:** Static integration guardrails implemented on `integrate-main-features`. This is a deliberate safe-exclusion strategy, not a claim that the orphan source snapshot or a deployed host has been remediated.

The Visual-based integration candidate does not import the unsafe source-only features below. The six blockers are therefore prevented from crossing the integration boundary. The source snapshot `main` is preserved unchanged for review; no production or hosted environment was modified.

| # | Blocker | Integration disposition | Regression coverage |
|---:|---|---|---|
| 1 | Password-reset email outbox exposes reset bearer links | Keep `app/mailer.php`, `admin/mail_outbox.php`, and `app/notify.php` excluded. Preserve Visual's direct-send password reset implementation, which does not archive message bodies. | Assert mailer/outbox/dispatcher and storage directory remain absent; assert reset code does not depend on mailer/outbox; assert staff navigation has no outbox link. |
| 2 | Customer-facing live courier GPS | Reject live courier GPS for customer tracking. Keep location write/read/list endpoints and courier_locations migration/schema excluded. Preserve saved branch custody, delivery status and attempt history. | Assert GPS endpoints/table/migration and live-courier public markup/client calls remain absent. |
| 3 | Unprotected tile endpoint | Keep tile and viewport-cache endpoints, offline map client and cache tool excluded. The Visual branch's existing recorded-branch map implementation remains the baseline. A future tile implementation must split public branch tile delivery from staff-only cache operations. | Assert unsafe tile/cache endpoints and offline map client/tool remain absent. |
| 4 | Missing CSRF on JSON POST | Do not import the affected courier-location and tile-cache JSON POST endpoints. Add a generic static guard: any future PHP route under admin/app/api that reads `php://input` must call the shared `csrfIsValid()` validator. | Scan all PHP route files under admin/app/api and fail when JSON-body readers lack an explicit CSRF check. |
| 5 | SMS API key sent in GET query | Keep the unreviewed SMS adapter and notification dispatcher excluded. A future adapter must use provider POST body credentials, bounded timeouts, response validation and redacted logs. | Assert SMS adapter remains absent; if introduced, require explicit POST and reject API-key query URLs. |
| 6 | Research DOCX at repository root | Do not import the source-only root DOCX. If the team later accepts the research, place it under `docs/research/` and update references. | Assert no DOCX exists at repository root. |

## Run locally

```bash
php -l tests/integration-security-guardrails.php
php tests/integration-security-guardrails.php
```

## Important limitations

- Passing this test proves only that the reviewed unsafe source-only paths have not been imported into this integration tree and that future request-body readers are statically checked for a CSRF call.
- It does not prove that a hosted deployment has the same source tree, web root, server configuration, secrets, session/TLS settings or private storage boundaries.
- It does not prove the correctness of any future mail/SMS/map provider integration.
- It does not replace runtime negative tests, host-admin verification, privacy review, Windows/XAMPP UAT or production sign-off.
- The six source snapshot blockers remain recorded against the source snapshot. The safe integration decision is to exclude the affected feature set rather than import and patch a broad unapproved feature bundle.

No role policy or global Admin visibility decision is inferred by this remediation.

## CI evidence

- Workflow: [Integration security guardrails](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/workflows/integration-security-guardrails.yml)
- Run: [47036207688](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47036207688) — **PASS**
- Tested commit: `d459b9c5747387155ca2479e02339703b3376ddc`
- `php -l tests/integration-security-guardrails.php` — PASS
- `php tests/integration-security-guardrails.php` — PASS, **24 guardrails**

This is automated static evidence for the integration branch only. The six source-snapshot features remain excluded, not repaired in the orphan `main` branch or on any hosted deployment.
