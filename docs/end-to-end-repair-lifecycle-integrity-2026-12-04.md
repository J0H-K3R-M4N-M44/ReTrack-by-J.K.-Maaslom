# End-to-end repair lifecycle integrity — 4 December 2026

**Issue:** [#69](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/issues/69)  
**Review branch:** `integrity-review-2026-12-04`  
**Scope:** deterministic service and browser regression using disposable databases and synthetic records. No production data or deployment was used.

## Lifecycle integrity map

| Stage | Current implementation / automated evidence | Integrity boundary and remaining work |
| --- | --- | --- |
| Intake and ticket issuance | `tests/mvp-single-ticket-journey.php`, `tests/ticket-issuance.php`, intake browser suites | Draft version, branch assignment, required checklist/terms/signature, private photo and signed-form evidence, unique ticket/device references, transactional issue and audit gates are exercised. Expand direct POST cross-branch and inactive-account negatives. |
| Customer tracking | Single-ticket journey, public tracking tests and browser suites | Receipt reference alone does not grant access; private tracking code plus PIN required; invalid PIN and private technician-note leakage tested. Predictable phone-suffix PIN and retention policy remain known product/security limitations. |
| Customer request and communication | Single-ticket journey and customer-interaction service/browser tests | Customer upgrade request, staff response, manager approval, status history and public/private separation exercised. External SMS/email delivery, retries, duplicate suppression and failure recovery are not implemented. |
| Technician assignment and diagnosis | Single-ticket journey, console and device browser tests | Assigned technician can diagnose and update progress; viewer cannot mutate; quote approval gates repair start. Expand technician absence/reassignment continuity and stale-assignment negative coverage. |
| Quote and customer approval | `tests/quotes.php`, single-ticket journey and quote browser tests | Exact money parsing, revisions, expiry, stale writes, rejection, approval and audit history tested. The journey exercises a manager-issued revised estimate following the customer-approved upgrade. |
| Parts request | `tests/repair-part-requests.php`, single-ticket journey | Technician request is explicitly a needs record, not a stock movement. Manager acknowledgement/resolution/decline, invalid quantities, wrong branch, stale revision and audit-failure rollback tested. Full reservation-to-issue-to-install-to-return linkage is separately tested and still requires lifecycle-level stitching. |
| Repair execution and QA | `tests/mvp-single-ticket-journey.php`, console and QA browser suites | Journey now exercises technician self-QA denial, independent QA failure, return to active repair, customer-visible rework status, repeat testing, independent QA pass, and retention of both QA decisions. |
| Billing and payments | Single-ticket journey, `tests/payment-pickup.php`, `tests/checkout-concurrency.php` | Manager bill issuance, partial payment, outstanding balance, prevention of unpaid/part-paid release, full settlement and payment concurrency/idempotency are tested. Extend the journey with refund/reversal and post-refund balance reconciliation. |
| Pickup and device release | Single-ticket journey, payment browser and handover tests | Payment clearance is required before handover; customer/authorized recipient, custody transition and ticket closure are recorded. Add more negative tests for mismatched authorized recipient and repeated handover submission at the HTTP boundary. |
| Device transfers | `tests/device-handovers.php`, transfer browser suites | Origin dispatch, destination-only courier visibility, receipt/missing discrepancy, resolution, customer custody visibility and independent whole-ticket repair-responsibility acceptance are covered. Branch closure and unavailable staff continuity are not covered. |
| COD delivery/remittance | `tests/cod-delivery.php`, COD browser suites | Delivery attempt, COD collection, bill payment, remittance custody, manager review, variance and duplicate linkage are separately tested. Daily cash-close/count procedure remains unresolved and is not invented by this review. |
| Cancellation / abandonment | Payment cancellation suites | Controlled cancellation and fee/refund rules have separate tests. Full device return evidence, parts reversal and long-term unclaimed property/abandonment disposition need a documented business policy and end-to-end fixture. |
| Warranty / repeat service | No complete warranty workflow identified in the reviewed endpoint inventory | Warranty claims, eligibility, covered parts/labor, repeat diagnosis, original repair accountability and audit chain remain a scope gap. Do not add a speculative warranty policy without approval. |
| Branch closure / staff absence | Branch management and session invalidation suites | Branch deactivation is guarded against active assignments/open tickets, and changed staff branch assignments invalidate sessions. Continuity/reassignment procedure for a temporarily absent technician or a closed branch still needs explicit workflow tests. |

## Current single-ticket journey

The deterministic service journey uses one fictional ticket and disposable database. It now verifies:

1. Intake draft, required confirmations, private evidence, ticket issuance and unique device record.
2. Private customer tracking code and PIN; receipt reference and wrong PIN are rejected.
3. Technician assignment, customer upgrade request, staff response and manager approval.
4. Viewer read-only boundary and technician diagnosis; repair cannot start before quote approval.
5. Technician parts request and manager acknowledgement/resolution without silently changing repair status.
6. Revised quote, customer-facing share, and explicit approval.
7. Technician testing, denial of technician self-approval, independent QA rejection, rework, repeat test and independent QA pass. Both QA outcomes must remain in history.
8. Manager bill issuance, partial payment, unpaid/part-paid pickup denial, final settlement, handover and closed-ticket/customer-custody state.
9. Private diagnostic notes remain absent from the public tracking response.

The test is CLI-only and refuses any database other than `repairtrack_test_journey`. It uses synthetic customer, ticket and evidence data.

## Remaining #69 acceptance work

- [ ] Add refund/reversal into the same single-ticket journey and assert the corrected outstanding balance, immutable payment history and customer handover restriction.
- [ ] Stitch parts reservation, stock issue, installation, return/reversal and final QA into one device lifecycle fixture, including exact inventory movement linkage.
- [ ] Add an HTTP-level duplicate handover replay and authorized-recipient mismatch test.
- [ ] Add an exception path for technician unavailability/reassignment and verify historical responsibility remains attributable.
- [ ] Add branch closure continuity tests for open tickets and in-transit devices; do not bypass the current deactivation safeguards.
- [ ] Define policy before implementing warranty, abandonment/unclaimed property, customer notification delivery/retry, or daily cash close.
- [ ] Run all relevant CI suites on the exact final commit and keep unresolved scope gaps visible in issue #69.

## Scope guard

This work is integrity verification for the student EDP project. It does not certify a production deployment, external mail/SMS delivery, live database grants, backup restoration in the hosting environment, or human UAT. No additional feature should be introduced solely to increase feature count.
