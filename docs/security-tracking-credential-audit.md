# Customer tracking credential and privacy audit

**Branch:** `integrity-review-2026-12-04`  
**Reviewed commit:** `aa23bf6ef17a103717e88be042e0a032916848a1`  
**Status:** PARTIAL SOURCE REVIEW — runtime authorization and privacy verification remain open.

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
- No end-to-end disposable-database/browser test was run in this review for old-code rejection, active-session revocation, inactive branch/ticket behavior, CSRF denial, or quote-expiry denial.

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

Required Integrity CI run `47788679192` completed successfully on the reviewed commit. Its five jobs passed, including the existing disposable authentication/session/throttle suite, static route/CSRF contracts, migration regression, fresh schema and synthetic backup/restore rehearsal. This is useful regression evidence, but the workflow's security job runs the existing authentication, limiter-storage and session-cookie tests; it does not establish the tracking-specific runtime cases listed above.

## Gate status

- [x] Source review of short-code generation, PIN derivation/storage, replacement transaction, session revalidation, active-branch lookup, quote expiry checks, CSRF ordering, limiter configuration and credential handling in audit events/log messages.
- [x] Exact reviewed commit's required CI run completed successfully.
- [ ] Tracking-specific dynamic tests for replacement revocation, old-session invalidation, inactive branch/ticket behavior, every public POST action and quote expiry.
- [ ] Log/referrer/QR leakage verification on the target host and browser.
- [ ] Multi-node limiter architecture decision before any multi-node deployment.

**Do not close this gate based on source inspection or general CI alone.**
