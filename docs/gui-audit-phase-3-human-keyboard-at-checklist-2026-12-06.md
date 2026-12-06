# Phase 3 — Human keyboard and assistive-technology verification checklist

**Branch:** `integrity-review-2026-12-04`  
**Status:** NOT PERFORMED — requires a human tester with interactive assistive technology.  
**Purpose:** Capture repeatable evidence; this document is not a WCAG conformance statement.

## Why this remains open

The repository CI environment can launch Chromium and simulate keyboard input, inspect accessible names/roles, and measure rendered geometry. It cannot substitute for a human listening to screen-reader output, operating a real keyboard across the full application, or testing mobile assistive-technology gestures. No NVDA, JAWS, VoiceOver or TalkBack session has been performed by this audit.

Do not mark this checklist complete based only on Playwright assertions, axe-like DOM checks, automated snapshots, or a source review.

## Required test environments

At minimum, record one desktop and one mobile combination:

| Environment | Minimum | Record |
|---|---|---|
| Desktop | NVDA with Firefox or Chrome on Windows | NVDA version, browser version, Windows version |
| Mobile | VoiceOver with Safari on iOS | iOS version, Safari version, device model |
| Optional additional | JAWS with Chrome/Edge; TalkBack with Chrome on Android | Exact versions and device details |

Use a synthetic test database and synthetic customer/staff records only. Do not expose real customer evidence, reset links, email bodies or personal information in recordings or screenshots.

## Manual keyboard-only route set

Disable the mouse/trackpad after loading each page. Test at 320px/390px and desktop width where applicable.

| Screen/workflow | Required manual checks |
|---|---|
| Login and password recovery | Logical Tab/Shift+Tab order; visible focus; password manager operation; required/error message discovery; no focus loss after invalid submission |
| Staff home and navigation | Skip link; landmarks; current-page indication; More/menu open/close; no keyboard trap; fixed mobile dock does not obscure focused content |
| Device drawer | Initial focus inside; Tab and Shift+Tab containment; Escape and close control; focus restored to invoking control; no focus behind dialog while open |
| Intake create/issue | All fields and helper text; upload controls; required confirmation; validation summary and first-invalid focus; review and issue confirmation; error/retry path |
| Quote | Disclosure open/close; line item navigation; validation; approval/rejection state; stale/replay error discovery |
| Cash and cash exceptions | Payment controls; correction/void request; maker/checker separation; pending, approved, rejected and stale decision messages |
| Inventory and stocktaking | Quarantine/count disclosures; count forms; pending independent approval; stale snapshot alert; pagination; status updates |
| Parts transfers | Dispatch form; receiving details; partial receipt and shortage; loss/recovery decisions; focus and status feedback |
| Reports and audit history | Filter/search; pagination; table navigation; expandable details; print controls; no keyboard-only loss of table context |
| Customer tracking/interactions | Token/PIN form; timeline; conversation/reply controls; status/live-region updates; no disclosure of private staff-only data |

For each route:
1. Start with browser chrome unfocused and press Tab.
2. Follow the full sequence forward, then reverse with Shift+Tab.
3. Confirm the focus indicator is visible and never obscured by fixed/sticky UI.
4. Operate every disclosure, dialog, menu, form control, pagination link and consequential action without a pointer.
5. Trigger one invalid form state and one server-side error state; identify where focus lands and how the error is announced.
6. Confirm focus returns to the invoking control after closing a dialog/drawer.
7. Record any keyboard trap, skipped control, unexpected focus jump, obscured target or control that requires a pointer.

## Screen-reader route set

### Desktop NVDA

For each route in the keyboard table:
- Navigate by landmarks and confirm one useful main landmark and meaningful navigation landmarks.
- Navigate by headings; verify heading levels describe the actual page hierarchy and do not skip levels for styling.
- Navigate form controls by label; confirm labels, required state, instructions, current value and error association are announced.
- Submit an invalid form; verify the relevant error is announced and associated with its control, not only shown by color or visual placement.
- Navigate tables by row/column; confirm header associations and that row actions retain context.
- Open/close disclosures and dialogs; confirm expanded/collapsed state, dialog name, focus containment and focus return.
- Trigger success, warning, pending and failure feedback; verify role=status/alert/live-region announcements are useful and not repeated excessively.
- Check links and buttons have meaningful names independent of surrounding visual context.

### Mobile VoiceOver

At minimum test login, public tracking, intake issue, cashier, stocktaking, part requests, reports and the device drawer:
- Navigate by headings, landmarks, links and form controls using VoiceOver gestures.
- Confirm swipe order follows visual and task order.
- Confirm labels, hints, required state, selected state, errors and status changes are announced.
- Confirm dialogs/drawers announce their title and modal context and restore focus on close.
- Confirm fixed bottom navigation does not cover content or trap swipe navigation.
- Verify touch targets are reachable and controls remain usable at text enlargement/zoom.
- Verify horizontal data tables can be explored and their column context is retained.

## Evidence record template

Copy one record per route and environment:

| Field | Value |
|---|---|
| Tester | |
| Date/time and timezone | |
| OS/device | |
| Browser/version | |
| Assistive technology/version | |
| Route and role | |
| Synthetic fixture/state | |
| Keyboard sequence / screen-reader navigation | |
| Expected result | |
| Actual spoken/output behavior | |
| Pass/fail | |
| Defect ID and reproduction steps | |
| Evidence reference (redacted) | |

## Exit criteria

- Every route with an interactive form/dialog has a manual keyboard pass or a recorded defect.
- Desktop and mobile screen-reader passes cover the critical customer/staff journeys.
- All errors, status updates, tables and dialogs are announced with useful context.
- Any failure is entered into the Phase 5 findings list with route, role, exact environment and reproducible steps.
- The owner explicitly accepts any residual accessibility limitations.

**Current disposition:** Not performed. Phase 3 and Phase 4 accessibility evidence remain open until the human records are completed. No WCAG 2.2 AA conformance claim is made.
