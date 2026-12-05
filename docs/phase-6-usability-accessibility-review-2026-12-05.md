# Phase 6 — usability, accessibility and responsive workflow review

**Review date:** 5 December 2026 (Philippine time)  
**Branch:** `integrity-review-2026-12-04`  
**Status:** In progress — baseline inventoried; exact-head workflow coverage and remaining staff-screen checks are not yet complete.  
**Scope:** Existing EDP workflows only. No feature expansion, role redesign, deployment, merge or manual UAT.

## Objective

Verify that the existing repair-shop workflows remain understandable and operable across desktop and mobile, including keyboard-only and assistive-technology considerations. Prefer repeatable browser assertions against synthetic fixtures. A passing browser test is not a substitute for human screen-reader or usability review.

## Existing evidence located

| Surface | Existing automated coverage | Evidence boundary |
|---|---|---|
| Public customer tracking | `tests/mvp-accessibility-browser.mjs`, `tests/public-browser.mjs` | Historical focused run 44996725360 passed on code checkpoint 2821057e. Covers skip-link focus, labels/help, touch dimensions, reduced motion, required-field blocking, no-JavaScript behavior and 320/390/768/1440px viewport fit. Not an exact-head run for the current branch. |
| Staff workspace / Front Desk | `tests/mvp-staff-accessibility.mjs` | Present in the staff activity workflow. Checks first-tab skip link, main-landmark focus, mobile More/search/Escape focus restoration, no-JavaScript navigation and 320/390/700px overflow/touch targets. Current exact-head pass has not yet been confirmed. |
| Staff queue and governance | `tests/staff-browser.mjs`, `tests/staff-workspace.php` | Browser coverage includes staff account review flows, validation alert, preservation of form values when backing out, mobile layout and direct-role denial. It is not a full accessibility audit of every staff console. |
| Reports | `tests/reports-browser.mjs` | Tests semantic landmarks/headings, labels, table caption/headers, chart accessible names and keyboard interaction, visible focus, no-JavaScript pagination and 320–1280px widths. Latest recorded exact candidate report-browser run 47366923023 failed on a report fixture expectation (PHP 90.00 expected vs PHP 120.00 rendered); this is a report reconciliation failure, not a demonstrated accessibility defect. |
| Map popup safety | `tests/public-location-map-xss.mjs` | Tests untrusted map labels/timestamps render as text/DOM rather than HTML. This is output-safety evidence, not offline tile failure/recovery evidence. |

The focused accessibility document `mvp-accessibility-review.md` records historical public and staff keyboard/mobile checks, plus a focused contrast check for nine repair-status badges. It explicitly does not claim site-wide WCAG conformance.

The always-on Integrity CI run [47379371261](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47379371261) passed its five integrity jobs on commit `1a1de5c08bc329f71fedec90470f8c8d9a8b87a1`. That workflow is not the full Phase 6 browser/accessibility suite and must not be used as proof that these UI checks passed.

## Phase 6 work plan

1. **Exact-head CI evidence:** run the applicable staff, intake, report, dashboard, public-tracking and responsive browser workflows against the same current candidate SHA. Record each run and job result; do not combine results from unrelated commits.
2. **Staff workflow matrix:** inventory intake, Front Desk/cashier, technician, inventory, courier, Branch Manager and Super Admin critical screens. For each, record route, synthetic role, desktop/mobile viewport, keyboard path, expected focus/labels, validation/error state and no-JavaScript behavior where applicable.
3. **Responsive checks:** assert no unintended horizontal overflow at 320, 360, 390, 430, 768, 1024 and 1440 CSS pixels for the critical screens. Preserve usable table semantics where mobile layouts visually stack rows.
4. **Keyboard and focus:** test skip links, menus, dialogs, dropdowns, search/filter controls, pagination and focus restoration after dismissing dialogs. Detect keyboard traps and controls that cannot be activated without a pointer.
5. **Forms and transaction states:** verify labels and help text, validation messages, preservation of entered values after recoverable errors, duplicate-submit protection, and clear pending/blocked/failed/success/exception feedback. Do not change business rules to make a test pass.
6. **Contrast and zoom:** extend automated contrast assertions only where computed colors are deterministic; inspect 200% text zoom and 400% reflow behavior. Status must not rely on color alone.
7. **Offline map behavior:** verify that map/tile request failure leaves repair, custody and courier workflows usable and presents a clear unavailable state. Do not treat the existing XSS test as evidence for this.
8. **Documentation:** update the accessibility review with exact commit/run references and list human-only checks as unverified.

## Known limitations / not claimed

- No human NVDA, VoiceOver or other screen-reader walk-through is evidenced for the current branch head.
- No site-wide WCAG 2.2 AA or conformance claim is made.
- Human contrast review, 200% zoom/400% reflow review, small-device one-handed use and comprehension testing remain outstanding.
- Existing tests do not yet demonstrate full accessibility coverage for every inventory, courier, intake, technician and management screen.
- Manual UAT remains deferred under the project's manpower constraint; automated coverage is the available engineering evidence, not user acceptance sign-off.
- Offline map/tile degradation still needs a dedicated failure-path check.
- The failed report-browser run must be reconciled separately under Phase 5 / issue #73; do not relabel it as an accessibility pass or failure without inspecting the specific assertion.

## Acceptance gate

Phase 6 remains **open** until applicable browser workflows pass on one exact candidate SHA, the critical staff-screen matrix is covered or explicitly scoped out, and the remaining human-only limitations are documented. No production release or deployment conclusion follows from this milestone.
