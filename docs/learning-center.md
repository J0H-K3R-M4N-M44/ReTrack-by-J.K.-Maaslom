# RepairTrack learning center and interactive tours

## Role-specific learning paths

The learning center uses `app/learning/guides.php` for procedural lessons and `app/learning/simulations.php` for fictional browser-only exercises.

Current canonical paths include:

- Customer
- Super Admin
- Branch Manager
- Front Desk
- Technician
- Cashier
- Courier
- Viewer

Legacy role aliases remain supported where the application still returns them. The legacy administrator guide describes read-only platform oversight; it does not teach Super Admin to create ordinary staff.

## Practice behavior

- Practice records and values are fictional.
- Practice forms do not submit to application endpoints or write to the database.
- A correct response unlocks the next lesson.
- Learners can move back, resume completed steps, restart, and review progress.
- The manual remains available without JavaScript.
- The progress indicator counts successfully completed scenarios, not merely viewed screens.

## Interactive route tours

`js/rt-tour.js` provides route-specific tours for all current root PHP pages and admin PHP pages. Staff pages load the tour engine through shared workspace navigation. Public pages and account-access pages load it directly.

Tours:
- Can be started again from the floating Interactive Tour control.
- Use visible page targets and fall back to the main content when a selector is unavailable or hidden.
- Use role-aware staff-account guidance for Super Admin and Branch Manager.
- Do not submit forms, change records, or invoke operational actions.
- Auto-start once on the customer and staff learning centers; other routes remain user-initiated.

## Contract checks

Run:

```bash
php tests/learning-center-contract.php
node --check js/learning.js
node --check js/rt-tour.js
```

The contract test checks canonical role coverage, lesson and simulation structure, and route-tour coverage for every admin page and the three public PHP pages.
