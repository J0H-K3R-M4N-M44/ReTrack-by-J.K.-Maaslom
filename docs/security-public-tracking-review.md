# Public tracking credential and privacy review

**Review branch:** `integrity-review-2026-12-04`  
**Reviewed source SHA:** `60bf0368fd4b1b04dadb56c5a78f3bbbeffbca8c`  
**Source review:** 2026-12-07  
**Status:** PARTIAL — source review and disposable-database regressions pass on the reviewed SHA; controller/session and deployed-host verification remain open.

## Approved credential model

The five-character hexadecimal portal code and four-digit phone-suffix PIN are retained by project-owner decision. They are a low-assurance convenience mechanism for the student EDP workflow, not strong identity verification. The PIN is derived from the last four digits of the recorded phone number and is therefore not an independent secret. Do not represent this mechanism as production-grade customer authentication.

## Source findings

- `replaceTrackingCode()` generates a five-character uppercase hexadecimal code from cryptographic random bytes, snapshots the last four phone digits into a bcrypt hash, and updates the current code/PIN hash and legacy token hash in one transaction.
- A replacement writes a fresh legacy token hash, clears legacy token ciphertext, and changes the portal code/PIN hash. The previous code no longer matches.
- The tracking-management route requires the tracking-management capability, an active assigned branch, an issued ticket, a matching tracking-version hash, CSRF, and explicit replacement confirmation.
- The one-time code is carried through a short-lived server session receipt; the audit event records the replacement action, not the usable code.
- The QR URL places the code in the URL fragment, not the query string; the separate PIN is not embedded. The tracking route sets `Cache-Control: no-store, private`, `Referrer-Policy: no-referrer`, and `X-Robots-Tag: noindex, nofollow`.
- Public tracking login reserves attempts against a hash of the submitted code and the remote address. The shared file-backed limiter uses five attempts per code identity and twenty per IP in a fifteen-minute window. It stores hashed counter filenames under a private temporary directory and is explicitly single-server, not distributed.
- Customer interaction writes use a separate token-derived identity and IP limiter. Public tracking catches unexpected failures and logs only the exception class, not the submitted credential.
- Quote decisions validate the current issued ticket, active branch, open case, device ownership/state, latest quote revision, sent status and expiry while holding database locks; the decision and related status/audit events are committed together.
- Public tracking responses use explicit safe columns and omit private customer contacts, serials, evidence paths and staff notes.
- Public reads require an issued ticket and active accountable branch. Closed issued tickets remain readable as historical tracking; quote decisions additionally require an open case.

## Defect found and correction

The read path in `publicRepair()` previously joined the accountable branch without requiring it to be active. Quote decisions already required an active branch, but ordinary tracking page reads and session revalidation could still disclose the public tracking view after branch deactivation.

Corrected by adding `b.is_active = 1` to the branch join in `publicRepair()`. The tracking-security regression includes an inactive-branch denial assertion.

## Disposable-database coverage verified on the reviewed SHA

The required CI workflow ran `tests/tracking-security.php` against an isolated `repairtrack_test_*` MySQL database. That test covers:

- Valid short code/PIN lookup, incorrect PIN, unknown code and malformed code.
- Safe public response shape, including omission of the PIN hash, customer internal ID and device serial.
- Draft-ticket denial and inactive-branch denial through the public lookup function.
- Closed issued-ticket historical read behavior and refusal of a closed-ticket customer interaction write, with thread/message counts unchanged.
- Expired quote and superseded quote revision rejection. For the expired quote, quote status, device status, decision count, status-event count and audit count are compared before and after.
- Successful customer quote approval and the expected quote/device state transition.
- Replacement code format and difference from the old code, rejection of the old code through `publicRepair()`, acceptance of the new code, exactly one replacement audit event, and absence of the usable new code from that audit record.
- Limiter boundary behavior: five attempts for one code identity are accepted and attempt six is rejected; twenty attempts for one IP identity are accepted and attempt twenty-one is rejected.
- A source-order contract that checks CSRF validation occurs before public POST action dispatch, and that expected action names and no-store/no-referrer headers are present.

These are real disposable-database function/service tests for the cases above, not merely source inspection. However, the CSRF assertion is static source ordering, not a forged HTTP request. The old-code check calls `publicRepair()` directly; it does not prove that an already-open browser session is invalidated through the full HTTP controller after replacement.

## Exact-SHA CI evidence

Both workflows below completed successfully on `60bf0368fd4b1b04dadb56c5a78f3bbbeffbca8c`:

- [RepairTrack required CI integrity gate — 47790948967](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47790948967): all five jobs passed, including disposable authentication/session/throttle security tests (which invoke `tests/tracking-security.php`), static security contracts, fresh schema, migration regression and backup/restore rehearsal.
- [Staff activity isolation — 47790948978](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47790948978): all five jobs passed, including public-tracking/customer-interaction database tests and browser workflows.

CI confirms these tests passed on the exact reviewed SHA. It does not establish actual production host logging, browser history behavior, deployed proxy configuration or online-host operation.

## Remaining verification — do not close this gate yet

- [ ] Exercise the complete HTTP controller: valid login, wrong PIN, unknown code, exhausted limiter, missing/invalid CSRF on each public POST action, and verify response codes and no side effects.
- [ ] Establish an authenticated browser session, replace the code, then prove that the already-open session is rejected on its next request.
- [ ] Test inactive-branch denial through fresh HTTP login and an already-open session, not only through the lookup function.
- [ ] Test limiter fifteen-minute reset, concurrent requests and storage-failure behavior. The current test proves the per-identity count boundary, not all timing/concurrency conditions.
- [ ] Verify quote rejection leaves notification-outbox state unchanged as well as the currently asserted quote, device, decision, event and audit state.
- [ ] Inspect actual web-server access logs, reverse-proxy logs, analytics and error-reporting configuration to ensure fragments, POST bodies, session values and one-time receipt values are not captured. Source headers alone do not prove host logging configuration.
- [ ] Human-check the customer flow on localhost and the intended online host.

## Deployment limitations

The file-backed limiter is appropriate only for a single application host with private local storage. Multiple app servers or ephemeral/distributed hosting require a shared atomic limiter. Real proxy, web-server, analytics, log retention, TLS and deployed-host behavior have not been verified here.

**Gate decision:** PARTIAL. Keep the credential design as approved and retain the inactive-branch read correction. Exact-SHA CI and disposable-database tests pass, but do not close the public tracking security gate until the unchecked HTTP/session and host checks have evidence.
