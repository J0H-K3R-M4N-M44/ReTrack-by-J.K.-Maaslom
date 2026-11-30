# RepairTrack MVP — customer-to-pickup test report

**Updated:** 30 November 2026. **Scope:** `MVP-Cross-Role-Browser-Evidence-2026-11-29` application and focused UI/browser regression. **Environment:** independent GitHub-hosted Ubuntu/Chrome runners, disposable `repairtrack_test_*` MySQL databases, fictional users/records and temporary private evidence. No customer or production data.

## Result and CI evidence

**All targeted CI workflows passed on application source checkpoint** `01e0068c36a89a935ba8a4a9573f9f9a42221984`. The latest full dashboard/public/branch/full-journey workflow and payment/pickup/COD workflow both passed on workflow checkpoint `b77f0e0764f4aaabb3f4dcc148a71b55419e2010`; these commits differ from the application source only in workflow/documentation files.

| Area | Verification | Outcome |
| --- | --- | --- |
| Dashboard, public tracking, quote and responsive workspace browser checks | [MVP dashboard/full-journey run 46350089072](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089072), checkpoint `b77f0e0` | PASS |
| Full single-ticket journey and disposable SQL/private-evidence restore | Same run, `single-ticket-journey` | PASS |
| Payment, billing, pickup, stock and checkout concurrency regressions | [PHP shop workflow run 46350089086](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089086), checkpoint `05af443` | PASS |
| Staff navigation, activity inbox, unread counts, intake/issuance, migrations and reports | [Staff activity run 46348825204](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46348825204), current branch before the final traceability-only commits | PASS |

## Single-ticket end-to-end acceptance (service layer)

`tests/mvp-single-ticket-journey.php` exercises **one fictional ticket** across module boundaries:

1. Manager creates a draft and cannot issue without the signed acknowledgment. Issuance persists condition evidence and checklist records.
2. Staff shares a private short tracking code secured by the customer contact PIN. The receipt number and an incorrect PIN cannot open the portal.
3. Manager assigns a technician. A branch viewer can read, but cannot modify, device progress. Repair start without an approved quote is rejected.
4. Manager prepares and shares a revised estimate; the customer approves or declines through the public portal using the short Ticket Code and Portal PIN. Approval releases the estimate gate but does not start repair; technician progresses only after explicitly starting work. The expanded journey includes a customer SSD upgrade request, technician parts request, manager approval/resolution and updated estimate.
5. Customer tracking reflects the update without private technician notes.
6. Manager issues a final bill. Cashier cannot hand over before full settlement: PHP 150.00 partial payment leaves PHP 225.00 due, then final counter cash clears the balance.
7. Permitted handover closes the ticket, and the same private customer portal displays custody WITH_CUSTOMER. Intake gate records remain present.

The script is CLI-only and refuses any database except `repairtrack_test_journey`. CI initializes the disposable schema and synthetic image evidence. This test simulates a service-layer customer estimate decision; browser approval is independently exercised in the public tracking suite. It does **not** simulate card payment.

## Browser and regression boundaries

Existing regression suites also exercise escaped customer/quote content, stale/replayed submissions, CSRF and unauthorized operations, invalid intake evidence, no-JavaScript fallback, role/branch isolation, multi-device pickup readiness, paid-bill correction/refund controls, parts ledger and migration rehearsal. The overview browser checks 320/390/768/1440px and an injected, temporary dashboard query error.

The first newly scheduled public browser check timed out when a no-JavaScript user attempted to activate the animated **View repair** button. Removing the unnecessary 240ms entry animation from `css/public.css` made the tracking form stationary; the unchanged browser test passed in [run 44996054209](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996054209). Public tracking credentials and authorization were not changed.

## Latest branch browser evidence

- [Dashboard/public/branch/full-journey run 46350089072](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089072) passed all four jobs. Screenshots: [public browser dialogues](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089072/artifacts/15345533831), [branch management](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089072/artifacts/15345114579), [dashboard mobile](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089072/artifacts/15345951285).
- [Payment/pickup/COD run 46350089086](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089086) passed. Screenshots: [COD dialogues](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089086/artifacts/15345074699), [bill correction dialogues](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089086/artifacts/15345189528), [staff workspace](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350089086/artifacts/15345039857).

## Additional accessibility and recovery verification

- **PASS:** [Run 44996725360](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996725360) with all four jobs green at `2821057e`. The public browser job now checks keyboard skip focus, correctly labelled tracking inputs, 44px interaction height, reduced motion, no-JavaScript support and 320–1440px overflow.
- **PASS:** [Staff/intake run 44996725335](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996725335) and [payment/pickup run 44996725374](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996725374), same application checkpoint.
- **PASS — first rehearsal:** [Run 44996590305](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/44996590305) restored 47 base tables with matching counts, PHP 375.00 cash ledger, closed ticket, customer custody, database-linked intake files and matching private-directory hashes.
- **PASS — latest current branch:** [Run 46349738402](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46349738402) passed all four MVP jobs at `05af44346f16a7b20b7429874e5841f4bec77013`; its restore rehearsal verified 56 tables with matching names/counts, a closed ticket, returned custody, PHP 3,025 payment ledger, DB-linked intake evidence and exact private-file hashes. This is a disposable CI rehearsal, not a Windows/XAMPP or production backup/restore.
- **PREPARED, NOT EXECUTED BY PEOPLE:** [Manual UAT checklist](mvp-uat-checklist.md) includes 34 role-specific acceptance cases with actual-result and approval fields.
- Scope and gaps: [Accessibility review](mvp-accessibility-review.md) · [Recovery rehearsal](mvp-recovery-rehearsal.md).

## Limitations and next safety gates

- A complete **one-ticket PHP service-layer journey** passed. The browser flows were independently tested, not as one continuous browser session switching between every staff/customer role.
- Not certified: production deployment or restore of an actual persistent installation, manual stakeholder acceptance, load testing, full accessibility audit, external integration or security penetration testing.
- Still excluded: persistent customer/technician chat beyond the existing request/comment workflow, payment gateways, SMS/email, GPS and partial-device repair ownership. COD delivery, collection and remittance are implemented and have their own current-branch PHP/Chrome regression.

**Next practical work:** run exact application source commit `01e0068c36a89a935ba8a4a9573f9f9a42221984` in the isolated Windows/XAMPP environment described in [the corrected handoff](mvp-windows-acceptance-handoff.md), execute UAT-01..34, complete screen-reader/keyboard/contrast review, and rehearse an authorized restore into a new schema and new private folders. No need to expand roles or partial branch transfers.

[Stabilization scope](mvp-stabilization.md) · [Test workflow](../.github/workflows/mvp-stabilization.yml) · [Single-ticket script](../tests/mvp-single-ticket-journey.php) · [Deferred optional PR #55](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/pull/55).
