# Step 7 — Functional defect and workflow consistency triage

**Branch:** `integrity-review-2026-12-04`  
**Reviewed source head:** `af01dc885ec020fcad14a91290aac863aa415bc6`  
**Status:** SOURCE TRIAGE COMPLETE; FIX AND BROWSER RE-VERIFICATION OPEN

## Scope

This checkpoint focuses on broken page calls, drawer behavior, API failure handling, inert or misleading controls, form behavior, responsive overflow and role-sensitive workflows. It does not authorize a framework migration, broad business-logic rewrite, merge or deployment.

The existing Phase 3 browser scripts are useful evidence collectors, but their output must be distinguished from enforced acceptance tests. In particular, `tests/phase3-interaction-audit-browser.mjs` logs drawer focus and map-cache outcomes and ends with a diagnostic PASS even when a measured finding is present. A green process exit alone is not proof that every measured property passed.

## Confirmed source defect

### FD-07-001 — Undefined variable on drawer background refresh failure

**File:** `js/workspace-drawer.js`, `refreshBackgroundList()`, lines 92–106 (reviewed source).

The function fetches the current page to refresh the background work list. If the HTTP response is not successful, it assigns `window.location.href = url`. The identifier `url` is local to `loadIntoDrawer()` and is not defined in `refreshBackgroundList()`. The resulting ReferenceError is swallowed by the empty catch block.

**Impact:** after a successful drawer POST, a failed background refresh can leave stale list data without a visible refresh error. This does not prove that the preceding business mutation failed.

**Required correction:** remove the invalid cross-scope navigation and give the refresh a deliberate failure outcome. Prefer retaining the current page and showing a non-destructive refresh warning, or explicitly reload the current page if that is the intended UX. Do not replay the mutation.

**Required regression:** stub the background refresh to return HTTP 500 and to abort at network level after a successful drawer POST. Assert that the mutation is submitted exactly once, the drawer remains usable, stale data is not presented as freshly updated, and a clear refresh failure is shown. Also test a successful refresh replaces the target list. Run the test on a local disposable fixture.

**Implementation status:** not changed in this checkpoint. No local runtime or browser test environment was available through the connected repository inspection, so a speculative source edit was not made.

## Findings reviewed and disposition

| Area | Source observation | Disposition |
|---|---|---|
| Drawer focus | Current `workspace-drawer.js` focuses the close control on open, traps Tab/Shift+Tab, handles Escape, and restores focus to the trigger | Earlier focus-trap finding is not confirmed against this source revision; keep browser verification open |
| Drawer network errors | Non-2xx fetch responses throw and fall back to the requested full page | Good failure path by source; browser tests must verify it for 401/403/404/429/500 and offline/timeout |
| Drawer POST feedback | Successful response notices are moved to a toast and background list refresh is attempted | FD-07-001 applies to refresh failure; mutation success and refresh success must remain separate states |
| Map-cache client | `RepairTrackMap.cacheArea()` rejects non-2xx responses, malformed JSON and payloads without `ok: true` | Good response validation by source; browser failure cases remain to be confirmed |
| Map-cache API | Requires authenticated delivery-management capability, POST, CSRF and shared limiter; caps cache file count at 5,000 and each request at at most 80 tiles | Source controls observed; concurrent cap behavior and real upstream behavior are not certified here |
| Responsive screens | Phase 3 screen audit measures 320, 360, 390, 768, 1024 and 1440 px on selected routes | Not exhaustive route coverage; capture and disposition each overflow candidate |
| Keyboard semantics | Phase 3 script checks accessible names, Tab traversal and native disclosure keyboard operation on intake, quote and reports | Does not establish screen-reader or WCAG conformance |
| Modal/drawer accessibility | Source implements basic focus behavior; automated test measures initial focus, tab containment, Escape and focus restoration | Must use the browser artifact, not source presence alone, to close |
| Forms and controls | Existing browser tests inspect selected intake/quote forms, validation and no-JavaScript fallback | Remaining routes and mutation buttons still require action-to-service mapping and success/failure testing |

## Workflow consistency requirements

Every state-changing UI action must have an identifiable server-side handler and an observable outcome:

1. The control must be visible only where the role/capability permits it; server-side authorization remains authoritative.
2. Submission must include the required CSRF and resource/version context.
3. Pending state must prevent accidental duplicate submissions without blocking legitimate retry after a confirmed failure.
4. Success must be displayed only after the server confirms the mutation.
5. A failed refresh, notification, map request or other secondary operation must not be represented as mutation failure if the primary mutation already committed.
6. A failed primary mutation must not display a success toast or optimistically leave the page in a committed state.
7. Validation, stale-record, permission, network, timeout and server errors need distinct recoverable outcomes.
8. Full-page routes, deep links, report and print views remain available when drawer loading is unavailable or unsuitable.

## Required next actions

- [ ] Fix FD-07-001 and add the targeted Playwright regression described above.
- [ ] Convert Phase 3 interaction diagnostics into explicit assertions for focus containment/restoration, HTTP failure fallback, map-cache false-success prevention and offline/timeout outcomes.
- [ ] Run the route screen audit against every route in the current 35-route inventory with role-appropriate synthetic resources; record expected 200/302/400/403/404/409 outcomes rather than treating every non-200 as a bug.
- [ ] Reconcile all visible buttons, links and form submitters to actual actions. Identify inert controls, duplicate mutation paths, incorrect button types and controls whose labels promise an action the handler does not perform.
- [ ] Test loading, empty, populated, validation, stale, permission-denied, offline, timeout, server-error and successful states for each high-priority workflow.
- [ ] Re-run responsive measurements and screenshots on populated data; include fixed navigation, drawer boundaries, print output and 320 px width.
- [ ] Complete keyboard checks and manual assistive-technology review with a named human tester when available. Do not claim WCAG conformance from automated checks alone.
- [ ] Run the full relevant CI and browser workflows on one exact code SHA after any source change.

## Gate decision

The source review found one concrete drawer refresh defect and several verification gaps. It did not establish that all previous GUI findings remain present: the current drawer source already contains focus management and explicit network fallback, and the map-cache client checks HTTP and response payload validity.

**Keep Step 7 open.** Fix FD-07-001 with a regression test before treating drawer refresh behavior as reliable. Do not claim the 35-route GUI audit or human accessibility review is complete. No source code was changed in this checkpoint; no merge or deployment was performed.
