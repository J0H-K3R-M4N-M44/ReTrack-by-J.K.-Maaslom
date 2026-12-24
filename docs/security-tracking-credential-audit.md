# Customer tracking credential and privacy audit

**Branch:** `integrity-review-2026-12-04`  
**Latest reviewed PR head:** `f7c38419fced345f8637fc4495f58a989b847e89` (2026-12-07)  
**Status:** SOURCE REVIEW + TRACKING DB REGRESSION CI VERIFIED ON EXACT HEAD; HTTP/session and host verification remain open.

## Owner-approved design constraint

Retain the five-character hexadecimal portal code and four-digit PIN derived from the last four digits of the recorded customer phone number. This is a low-assurance convenience mechanism for the student EDP workflow, not strong identity verification. Do not replace it with a more complex customer authentication flow as part of this audit.

## Confirmed source behavior

- The short code is generated from cryptographically secure random bytes and contains five hexadecimal characters (20 bits of code space).
- The PIN is the last four digits of the normalized phone contact, hashed with bcrypt and stored as a snapshot. It is not an independent secret and may be guessable by someone who knows the phone number.
- Replacing access updates the portal code, PIN hash and legacy tracking-token hash in one transaction. The prior code and prior legacy token therefore stop matching. Legacy replacement clears the short-code fields.
- The tracking receipt is stored in the staff session for up to five minutes and consumed when displayed. The staff page sets no-store and no-referrer headers.
- The customer tracking session is limited to 30 minutes. Each subsequent GET re-runs credential lookup, so a replaced code or now-ineligible ticket/branch invalidates an existing session.
- Public lookup requires an issued ticket and an active accountable branch. It selects a limited set of public ticket/device fields and removes the PIN hash before returning data.
- Public tracking POST requests check CSRF before action dispatch. Quote decisions additionally lock and revalidate the ticket, active branch, device ownership/state, current quote revision, sent status and expiry in a transaction.
- Portal verification attempts are limited by a hashed code identity (5 attempts) and source IP (20 attempts) per 15-minute window. Customer interaction writes have a separate hashed tracking-token identity and IP limit. The file-backed limiter is explicitly single-host.
- The QR URL places the short code in the URL fragment; the PIN is not embedded in the QR. The public page sends no-store and no-referrer headers. Audit events record the access-replacement action, not the usable code. Public tracking exception logs record the exception class rather than submitted credentials.

## Important qualifications

- The five-character code has only 20 bits of entropy. The phone-suffix PIN is predictable when the phone number is known. The limiter reduces casual guessing but is not a substitute for strong authentication, and a file-backed limiter is not suitable for multi-node deployments.
- Public read access checks `record_stage = 'ISSUED'` and active branch, but does not require `case_state = 'OPEN'`. Closed issued tickets may remain readable as historical tracking. Quote decisions explicitly require an open ticket; customer interaction services still need action-by-action runtime verification for closed-ticket behavior.
- Source inspection does not prove that reverse proxies, web-server access logs, analytics, browser extensions, session storage configuration or host monitoring never capture credentials. The QR fragment reduces ordinary HTTP request/referrer exposure, but does not prove universal absence from client-side history or screenshots.
- No automatic expiry of the issued credential itself was established in this review. Access is revoked by replacement or by the ticket/branch no longer meeting the lookup conditions.
- The exact-head CI run now executes `tests/tracking-security.php` against an isolated disposable database. It verifies old-code rejection/new-code acceptance, inactive-branch lookup denial, closed-ticket interaction denial with before/after thread/message counts, quote-expiry and stale-revision rollback, limiter thresholds, and a valid quote decision. The suite's CSRF assertion is a source-order contract, not an HTTP request test. It does not simulate an already-authenticated browser session after replacement.

## Required runtime verification

Use synthetic customer/ticket records only. For each case, capture response status and before/after rows for quote decisions, interaction threads/messages, ticket/device state, notification outbox and audit events:

1. Valid short code + correct PIN; wrong PIN; unknown code; malformed code; and exhausted code/IP limiter.
2. Old code and old session after code replacement; verify the new code works and the old one fails.
3. Issued ticket at inactive branch; non-issued/draft ticket; closed issued ticket read behavior; closed ticket quote/interaction write behavior.
4. Valid, expired, superseded and already-decided quote revisions; assert no decision or ticket mutation on rejection.
5. Missing/invalid CSRF for every public tracking POST action; assert no customer interaction, quote, notification or ticket mutation.
6. Verify request, application, proxy and analytics logs do not contain the short code, PIN or legacy token; verify QR content contains no PIN.

For denied requests, assert no prohibited business side effects. Record any intentional security-denial audit event separately.

## CI evidence

Required Integrity CI run `47793158509` completed successfully on the exact latest PR head `f7c38419fced345f8637fc4495f58a989b847e89` (push event). Its five jobs passed: static/security contracts, disposable authentication/session/throttle tests, migration regression, fresh schema/constraints and synthetic backup/restore. The security job log explicitly shows `php tests/tracking-security.php` and the PASS line for public tracking privacy, issued/active scope, quote expiry/staleness, rollback, credential replacement, limiter bounds and CSRF controller ordering. Earlier CI run `47788679192` remains historical evidence only. This is useful regression evidence, but the workflow's security job runs the existing authentication, limiter-storage and session-cookie tests; it does not establish the tracking-specific runtime cases listed above.

## Gate status

- [x] Source review of short-code generation, PIN derivation/storage, replacement transaction, session revalidation, active-branch lookup, quote expiry checks, CSRF ordering, limiter configuration and credential handling in audit events/log messages.
- [x] Exact reviewed commit's required CI run completed successfully.
- [x] Disposable-DB tracking regressions on exact head for old-code rejection/new-code acceptance, inactive-branch lookup denial, closed-ticket interaction denial, quote expiry/staleness rollback, valid quote mutation and limiter thresholds.
- [ ] Browser-session invalidation after credential replacement; the current test verifies old-code rejection but does not preserve and replay a pre-existing session.
- [ ] HTTP-level invalid-CSRF tests for each public POST action and before/after mutation assertions; current coverage checks controller source ordering only.
- [ ] Log/referrer/QR leakage verification on the target host and browser.
- [ ] Multi-node limiter architecture decision before any multi-node deployment.

**Do not close this gate based on source inspection or general CI alone.**


## Exact-head CI update — 2026-12-07

The current draft PR head is `f7c38419fced345f8637fc4495f58a989b847e89` (PR #66 remains open and draft). Required Integrity CI run [47793158509](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47793158509) completed successfully on that exact SHA. The disposable security job ran `tests/tracking-security.php`; its log includes the explicit PASS result for tracking privacy, issued/active scope, quote expiry/staleness, mutation rollback, credential replacement, limiter bounds and CSRF source-order contract. This does not prove browser-session revocation, HTTP-level CSRF rejection, reverse-proxy logging behavior or production-host configuration.
