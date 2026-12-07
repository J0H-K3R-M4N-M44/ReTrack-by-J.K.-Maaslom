# PHP output-context and customer-tracking review

**Reviewed source baseline:** `f06dc64e4da531bf80eb616c55b85fac55560c55`  
**Tracking policy:** retain the approved five-character hexadecimal portal code and four-digit phone-suffix PIN for the EDP demonstration. This is a low-assurance convenience mechanism, not strong identity verification.

## Output-context scanner: what it verifies

`tests/security-output-sinks.mjs`:
- Recursively scans first-party production JavaScript under `js/` and `assets/js/`, excluding vendored/minified files and Leaflet.
- Rejects selected HTML parsing and dynamic-code markers (`innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, `eval(`, `new Function`).
- Checks selected drawer URL constraints and QR generation behavior.
- Checks selected PHP templates for known HTML-escaped names, attribute URLs, encoded map coordinates, external-link `rel` attributes, escaped archived email text and evidence filenames.
- Scans inline script blocks in admin/views/public entry points for the selected sink markers and rejects PHP interpolation that is not wrapped in `json_encode(...)`.

These are useful regression contracts. They are not a full PHP parser or a proof of safe output in every context.

## Remaining output-context review

The scanner does not comprehensively classify every PHP output sink across the repository. Remaining manual review must include:
- HTML text nodes versus quoted/unquoted attributes.
- URL-valued attributes and redirects (scheme allow-lists, encoding and open-redirect boundaries).
- JavaScript strings/data serialization and JSON response content types.
- CSS values, SVG attributes and generated markup.
- PDF/print templates, downloadable filenames and generated documents.
- Error messages, flash messages, database-backed labels and user-supplied notes.
- Any use of `echo`, short echo tags, concatenated HTML, template partials and dynamically assembled attributes not covered by the current explicit assertions.

Do not treat a clean scanner run as a repository-wide XSS certification. For new or changed output, prefer context-specific escaping: `h()` for HTML text/quoted attributes, URL validation plus attribute escaping for links, and `json_encode` with the appropriate JSON_HEX flags for data embedded in scripts. Do not place untrusted values into CSS, SVG or executable code.

## Customer tracking implementation reviewed

The current service and route implement the approved convenience workflow:
- The five-character hexadecimal code is looked up as a portal code; the four-digit PIN is checked against a password hash.
- Legacy full random tracking tokens remain accepted for compatibility.
- Public tracking reads require an issued ticket and an active accountable branch.
- The portal session is short-lived and the route revalidates the current credential on subsequent requests, so replacing a code invalidates existing sessions.
- The tracking page sends `Cache-Control: no-store, private`, `Referrer-Policy: no-referrer` and `X-Robots-Tag: noindex, nofollow`.
- Public output selects safe device/status/location/quote fields and omits serials, contact details, private notes and internal inventory metadata.
- Quote decisions lock the ticket, device and latest quote, then require an open ticket, active branch, current issued credential, matching latest revision, awaiting-customer status and a non-expired response window. The transaction rolls back on failure.
- Quote expiry is enforced at the mutation boundary, not only hidden in the UI.
- The public tracking rate limiter is file-backed and single-host; it is not a distributed multi-node limiter.

## Existing regression evidence in source

`tests/public-tracking.php` exercises:
- Code issuance/replacement and old-code revocation.
- Rejection of replacement by Viewer and Technician actors and denial for an out-of-scope ticket.
- Public data minimization, private-note/timeline exclusion, and no serial-number disclosure.
- Physical-custody map visibility and suppression of locations while in transit/with customer or without coordinates.
- Draft quote privacy, latest-revision visibility, superseded revision hiding and expired quote rejection.
- Customer approval/decline behavior, decision source and customer-visible timeline events.
- Duplicate/stale quote response rejection.

This source review confirms that these cases are represented in the test file. It does not claim the test was executed during this review session.

## Remaining tracking verification

Before closing this gate, execute the disposable-database test on the final candidate SHA and add/confirm direct service assertions for:
1. **Passed on the final tested source SHA `c7a1bf6f5a4795e634357451fa1aaea9ff927ed8`:** inactive accountable branch denies portal reads and quote decisions; the test asserts quote status, decision count and quote-audit count remain unchanged. `tests/public-tracking.php` completed successfully in [Staff activity isolation run 47848344062](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47848344062). The required integrity gate [47848344000](https://github.com/J0H-K3R-M4N-Maaslom/actions/runs/47848344000) and MVP dashboard/browser suite [47848344067](https://github.com/J0H-K3R-M4N-Maaslom/actions/runs/47848344067) also completed successfully on this SHA.
2. Ticket not in ISSUED stage denies portal reads and quote decisions.
3. Replaced credential denies a previously established portal session on its next request.
4. Expired quote response leaves quote, decision, ticket-device status, timeline and audit row counts unchanged.
5. Invalid PIN, unknown code, revoked code and throttled attempts produce indistinguishable customer-facing verification failures without credential disclosure.
6. Rate-limit behavior is documented as single-host and verified on the actual target topology before any multi-node deployment.

Do not add PIN entropy or bearer-link changes as part of this work without renewed owner approval. Preserve the current QR and customer experience.

## Status

**Partially reviewed; not closed.** The existing scanner and tracking regression have meaningful focused checks, and the service contains explicit quote-expiry and active-branch controls. The inactive-branch direct regression passed on the SHA above. Full PHP output-context coverage, remaining direct tracking edge cases, and actual-host limiter verification remain open.
