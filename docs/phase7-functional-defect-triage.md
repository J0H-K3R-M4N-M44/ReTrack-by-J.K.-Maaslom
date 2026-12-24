# Step 7 — Functional defect and workflow consistency triage

**Branch:** `integrity-review-2026-12-04`  
**Reviewed source head:** `68ca26717b4933507a6b2243c89e4b4ca78ac1c2` (current branch head at this review)  
**Status:** FD-07-001 SOURCE FIX AND TARGETED REGRESSION PRESENT; BROADER GUI ACCEPTANCE OPEN

## Scope

This checkpoint focuses on broken page calls, drawer behavior, API failure handling, inert or misleading controls, form behavior, responsive overflow and role-sensitive workflows. It does not authorize a framework migration, broad business-logic rewrite, merge or deployment.

The existing Phase 3 browser scripts are useful evidence collectors, but their output must be distinguished from enforced acceptance tests. In particular, `tests/phase3-interaction-audit-browser.mjs` logs drawer focus and map-cache outcomes and ends with a diagnostic PASS even when a measured finding is present. A green process exit alone is not proof that every measured property passed.

## Previously confirmed defect — FD-07-001

**File:** `js/workspace-drawer.js`, `refreshBackgroundList()`.

The earlier review recorded an undefined `url` reference in the background refresh failure branch. The current source no longer navigates using that out-of-scope identifier. It checks the HTTP response, validates that the refreshed list exists, replaces the old list only on a valid response, and catches refresh failures by showing a non-destructive warning:

> The change was saved, but the work list could not be refreshed. Reload the page to see the latest updates.

This preserves the distinction between a committed primary mutation and a failed secondary refresh. It does not replay the POST or navigate away.

**Regression present:** `tests/phase3-interaction-audit-browser.mjs` stubs the background list refresh with HTTP 500 after the device assignment review/save flow. It asserts two intentional POSTs (review and save), exactly one background refresh, the warning, no navigation, and that the drawer remains visible. This is the expected two-step workflow, not duplicate mutation replay.

**Status:** source correction and targeted browser assertion are present. The browser suite ran successfully in the MVP dashboard usability workflow on checkpoint `c7a1bf6f5a4795e634357451fa1aaea9ff927ed8` (run [47848344067](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47848344067)). This is not a claim that every GUI finding or every route has been accepted.

## Findings reviewed and disposition

| Area | Source observation | Disposition |
|---|---|---|
| Drawer focus | Current `workspace-drawer.js` focuses the close control on open, traps Tab/Shift+Tab, handles Escape, and restores focus to the trigger | Earlier focus-trap finding is not confirmed against this source revision; keep browser verification open |
| Drawer network errors | Non-2xx fetch responses throw and fall back to the requested full page | Good failure path by source; browser tests must verify it for 401/403/404/429/500 and offline/timeout |
| Drawer POST feedback | Successful response notices are moved to a toast; background list refresh failure shows a separate warning and does not replay the POST | Targeted HTTP 500 regression is present and passed in run 47848344067; broader drawer states remain open |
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

- [x] Correct FD-07-001 and add a targeted Playwright regression for secondary HTTP 500 refresh failure; passed in run 47848344067.
- [ ] Convert Phase 3 interaction diagnostics into explicit assertions for focus containment/restoration, HTTP failure fallback, map-cache false-success prevention and offline/timeout outcomes.
- [ ] Run the route screen audit against every route in the current 35-route inventory with role-appropriate synthetic resources; record expected 200/302/400/403/404/409 outcomes rather than treating every non-200 as a bug.
- [ ] Reconcile all visible buttons, links and form submitters to actual actions. Identify inert controls, duplicate mutation paths, incorrect button types and controls whose labels promise an action the handler does not perform.
- [ ] Test loading, empty, populated, validation, stale, permission-denied, offline, timeout, server-error and successful states for each high-priority workflow.
- [ ] Re-run responsive measurements and screenshots on populated data; include fixed navigation, drawer boundaries, print output and 320 px width.
- [ ] Complete keyboard checks and manual assistive-technology review with a named human tester when available. Do not claim WCAG conformance from automated checks alone.
- [ ] Run the full relevant CI and browser workflows on one exact code SHA after any source change.

## Gate decision

The current source and focused browser suite close the previously reported FD-07-001 HTTP 500 refresh-failure case. The broader GUI gate remains open: route-wide button/form reconciliation, populated-data responsive screenshots, complete error-state assertions and named human assistive-technology review have not been evidenced as complete.

**Keep Step 7 open.** FD-07-001 is closed for the tested HTTP 500 path only. Do not claim the 35-route GUI audit or human accessibility review is complete. No merge or deployment was performed.
