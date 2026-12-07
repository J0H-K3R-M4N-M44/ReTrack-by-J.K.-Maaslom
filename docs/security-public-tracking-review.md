# Public tracking credential and privacy review

**Review branch:** `integrity-review-2026-12-04`  
**Source review:** 2026-12-07  
**Status:** PARTIAL — source-level review and regression contract added; runtime portal-specific verification remains open.

## Approved credential model

The five-character hexadecimal portal code and four-digit phone-suffix PIN are retained by project-owner decision. They are a low-assurance convenience mechanism for the student EDP workflow, not strong identity verification. The PIN is derived from the last four digits of the recorded phone number and is therefore not an independent secret. Do not represent this mechanism as production-grade customer authentication.

## Source findings

- `replaceTrackingCode()` generates a five-character uppercase hexadecimal code from cryptographic random bytes, snapshots the last four phone digits into a bcrypt hash, and updates the current code/PIN hash and legacy token hash in one transaction.
- A replacement writes a fresh legacy token hash, clears legacy token ciphertext, and changes the portal code/PIN hash. This invalidates the previous code and sessions that revalidate against the current credential.
- The tracking-management route requires the tracking-management capability, an active assigned branch, an issued ticket, a matching tracking-version hash, CSRF, and explicit replacement confirmation.
- The one-time code is carried through a short-lived server session receipt; the audit event records the replacement action, not the usable code.
- The QR URL places the code in the URL fragment, not the query string; the separate PIN is not embedded. The tracking route sets `Cache-Control: no-store, private`, `Referrer-Policy: no-referrer`, and `X-Robots-Tag: noindex, nofollow`.
- Public tracking login reserves attempts against a hash of the submitted code and the remote address. The shared file-backed limiter uses five attempts per code identity and twenty per IP in a fifteen-minute window. It stores hashed counter filenames under a private temporary directory and is explicitly single-server, not distributed.
- Customer interaction writes use a separate token-derived identity and IP limiter. Public tracking catches unexpected failures and logs only the exception class, not the submitted credential.
- Quote decisions validate the current issued ticket, active branch, open case, device ownership/state, latest quote revision, sent status and expiry while holding database locks; the decision and related status/audit events are committed together.
- Public tracking responses use explicit safe columns and omit private customer contacts, serials, evidence paths and staff notes.

## Defect found and correction

The read path in `publicRepair()` originally joined the accountable branch without requiring it to be active. Quote decisions already required an active branch, but ordinary tracking page reads and session revalidation could still disclose the public tracking view after branch deactivation.

Corrected by adding `b.is_active = 1` to the branch join in `publicRepair()`. Added a route/security contract assertion so this read path cannot silently lose the active-branch predicate. This is a source correction; the CI run on the resulting exact SHA must pass before treating the correction as regression-verified.

## Remaining verification — do not close this gate yet

- [ ] Disposable-database runtime test: valid code/PIN succeeds; wrong PIN, unknown code, replaced code and expired session fail.
- [ ] Assert rate limits at the exact boundary (five per code, twenty per IP, fifteen-minute reset), including concurrent requests and storage failure behavior.
- [ ] Verify previous code and already-open session fail immediately after replacement.
- [ ] Verify issued ticket on an inactive branch is denied for both fresh login and an existing session.
- [ ] Confirm the approved ticket lifecycle semantics for closed/cancelled tickets; current read path requires `record_stage = 'ISSUED'`, while quote decisions additionally require `case_state = 'OPEN'`.
- [ ] Verify expired quote decisions leave quote, ticket-device, decision, notification-outbox and audit business state unchanged (apart from any intentionally separate security-denial record).
- [ ] Verify CSRF failure and unauthorized portal mutations do not write customer interactions, quote decisions or ticket state.
- [ ] Inspect actual web-server access logs, reverse-proxy logs, analytics and error reporting configuration to ensure fragments, POST bodies, session values and one-time receipt values are not captured. Source headers alone do not prove host logging configuration.
- [ ] Run the full workflow on the exact updated SHA and retain its artifact/log evidence.
- [ ] Human-check the customer flow on localhost and the intended online host.

## Deployment limitations

The file-backed limiter is appropriate only for a single application host with private local storage. Multiple app servers or ephemeral/distributed hosting require a shared atomic limiter. Real proxy, web-server, analytics, log retention, TLS and deployed-host behavior have not been verified here.

**Gate decision:** PARTIAL. Keep the credential design as approved, keep the inactive-branch read correction, and do not claim the public tracking security gate complete until the unchecked runtime and host checks have evidence.
