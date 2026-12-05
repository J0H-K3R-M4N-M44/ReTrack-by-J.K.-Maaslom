# Phase 3 follow-up — map-cache and drawer response-contract source review

**Branch:** `integrity-review-2026-12-04`  
**Review date:** 2026-12-05  
**Source ref reviewed:** `integrity-review-2026-12-04`  
**Authorization boundary:** Source audit and test-design documentation only. No application, test, CSS, JavaScript, API, dependency, or workflow behavior was changed.

## 1. Scope

Reviewed the exact source for:

- `js/leaflet-offline-map.js`
- `admin/deliveries.php`
- `api/cache_viewport_tiles.php`
- `js/workspace-drawer.js`
- `tests/phase3-interaction-audit-browser.mjs`

This follow-up narrows the already reported Phase 3 network findings to their response contracts and records the acceptance conditions needed before a future owner-approved fix.

## 2. UX-ERR-02 — map-cache HTTP and application-level failure handling

### Confirmed source path

1. `RepairTrackMap.cacheArea()` calls `fetch()` and immediately returns `res.json()`. It does not inspect `res.ok` or the HTTP status.
2. `admin/deliveries.php` treats every resolved JSON object as success and renders `Offline cache ready: ...`.
3. The API explicitly returns non-2xx responses with JSON `ok: false` for method, authorization/CSRF, rate-limit, coordinate, storage and cache-capacity failures.
4. Therefore a valid JSON error response resolves the client promise and enters the success branch. The existing controlled HTTP 401/403/404/429/500 browser diagnostics reproduce this false-success path.

### Additional contract nuance

The API's normal completion response uses `ok: true` and includes `failed`, `downloaded`, and `total_available`. This represents a completed cache attempt that may have partial tile-download failures, not necessarily a fully populated requested area. The future UI contract should distinguish:
- request-level failure (non-2xx or `ok !== true`);
- completed attempt with zero or more downloaded/cached tiles and `failed > 0`;
- completed attempt with no failed downloads.

Do not convert a partial result into a blanket failure or claim all requested tiles are available. Preserve the API's counts and communicate partial completion accurately.

### Required future acceptance tests

- HTTP 400/403/429/507 and 5xx JSON bodies must not render the success message.
- HTTP 200 with `ok: false`, missing required fields, wrong field types, or malformed JSON must not render success.
- HTTP 200 with `ok: true` and valid counts must render a completed result.
- HTTP 200 with `ok: true` and `failed > 0` must render a partial-result state with accurate counts, not a full-success claim.
- The action button must be re-enabled after every outcome.
- Existing offline grid and map controls must remain usable after failures.
- Server-side role/capability, CSRF, rate limiting, coordinate bounds and tile-cap behavior must remain unchanged.

## 3. UX-ERR-01 — workspace drawer HTTP response handling

### Confirmed source path

`js/workspace-drawer.js` fetches a same-origin route, reads the response body as text, parses it as HTML, and renders the first `main` element without first checking `res.ok`. The Phase 3 controlled 401/403/404/429/500 fixtures include a `main` element, so the injected error response is treated as ordinary drawer content.

Network abort, timeout and malformed response cases fall back to the full-page route in the existing test. Preserve that fallback behavior unless a replacement is explicitly tested.

### Required future acceptance tests

- Non-2xx responses must not be treated as successful drawer content, even when their body contains a plausible `main` and `h1`.
- Authentication/authorization, not-found, throttling and server errors should have safe, user-appropriate recovery behavior; do not expose raw server diagnostics.
- Preserve same-origin URL allowlisting, credential mode, form method/CSRF semantics, and full-page fallback for unavailable or unusable drawer responses.
- POST validation/stale-record responses must remain understandable and must not be misclassified as success.
- Any approved focus remediation must set initial focus inside the dialog, contain both Tab and Shift+Tab, and preserve Escape/close-button restoration.

## 4. Evidence boundary

The source review confirms the client/server contract mismatch; it does not establish production exploitability or prove that every endpoint error is mishandled. The browser fixtures establish the behavior in the disposable test environment only. No production environment was accessed.

## 5. Status

- UX-ERR-01 and UX-ERR-02 remain confirmed P1 findings.
- No implementation is authorized by this addendum.
- Phase 3 remains open for remaining route/state coverage and human assistive-technology review.
- Phase 4 remains open for human screen-reader review, formal contrast measurement, keyboard traversal, populated-table checks, print review and remaining user-facing states.
- Phase 5 scores remain provisional.
- Phase 6 remains a provisional redesign matrix.
- Phase 7 owner approval remains a prerequisite for all GUI implementation.
