# Cash-on-delivery and delivery handover design

## Purpose

Add a controlled delivery option after a repair has passed testing and the customer has received an issued final bill. COD means the courier collects the remaining bill balance in physical cash at the customer's address, then records the handover. It is not an online payment method and does not bypass the existing cashier/bill workflow.

Implementation checkpoint: approval was received for the additive COD schema. The migration and schema regression checks are being staged on the development branch only. No live database has been migrated, and COD is not enabled in the application until the role-scoped service and browser workflows pass.

## Current baseline

- Final bills are issued by ADMIN/MANAGER from approved estimates.
- CASHIER, MANAGER and ADMIN can inspect bills and record counter-cash payments.
- Partial payments are supported; overpayment is rejected.
- Pickup closes a ticket only when the bill is fully paid and all devices are ready and physically present at the accountable branch.
- Courier currently handles branch-transfer manifests. The courier workspace is not a customer-delivery route or COD collection screen.
- The development migration extends `repair_bill_payments.payment_method` with `CASH_ON_DELIVERY` and links each COD payment to one successful delivery attempt. It does not change any existing counter-cash rows.
- `ticket_operational_events` already records delivery-related event types, but it is not a complete delivery assignment, custody or COD reconciliation workflow.

## Proposed user journey

1. Customer requests delivery; staff confirms the destination and delivery contact through an authorized staff interaction. Do not expose the customer's address in public tracking.
2. Manager verifies every device is `READY_FOR_PICKUP`, at the accountable branch, and has a current issued bill. Manager assigns a courier and creates a delivery run.
3. Courier receives a manifest with only the assigned delivery details and the outstanding amount. Courier cannot change the bill, quote or customer contact record.
4. Courier records each attempt with timestamp and a controlled outcome: delivered, customer unavailable, address issue, customer declined, or other exception. Notes are length-limited; public visibility is explicit.
5. For a successful COD handover, courier records the exact cash received. Server rechecks the live bill balance under lock, rejects zero/overpayment/duplicate collection, and records the payment against the assigned delivery attempt.
6. Only after the payment is recorded and the recipient/condition confirmation is complete does the server mark devices `COMPLETED`, move custody to `WITH_CUSTOMER`, close the ticket when all its devices are closed, and append custody/status/audit history.
7. Courier returns collected cash to the cashier/manager. A separate cash remittance record reconciles courier collections against cash received by the branch. A COD payment is not considered reconciled merely because the courier marked a delivery complete.
8. Failed delivery keeps the bill unpaid and the device under accountable custody. Staff schedules another attempt or records a customer-approved return-to-branch. It must never silently mark the device completed or paid.

## Minimal data changes proposed

The implementation should reuse the existing bill, payment, custody, status and operational-event history. Avoid a second bill ledger.

The additive migration `database/migrations/cod_delivery.sql` now stages:
- Extend `repair_bill_payments.payment_method` with `CASH_ON_DELIVERY`.
- Add a nullable link from a COD payment to its successful delivery-attempt record, with a foreign key and uniqueness rule so one attempt cannot collect twice.
- Add a delivery-run/manifest record with branch, assigned courier, private destination/contact snapshot, delivery status and assignment/dispatch/return timestamps.
- Add delivery-run items linking the run to each ticket device and bill, plus append-only per-attempt outcome, recipient confirmation and cash-collected snapshots.
- Add a cash-remittance record linking courier, delivery run and independent cashier/manager receipt, including expected amount, counted amount, variance reason and reviewer.
- Keep customer addresses and phone numbers out of QR codes, public URLs, public timeline payloads and logs.

The migration uses a dedicated attempt table because the COD payment needs a stable, unique foreign-key target; existing status, custody and audit histories remain the source of truth for repair state and handover. Failed attempts remain attempt records on the same open run item, not a terminal item state.

## Permission rules

- ADMIN/MANAGER: assign and reassign delivery runs, resolve exceptions, review reconciliation variances.
- COURIER: view only assigned runs; record attempts, recipient confirmation and cash physically received. Cannot edit bills, alter payment totals, refund, or reconcile their own remittance.
- CASHIER: independently acknowledge cash returned by courier and record the counted amount; cannot rewrite the courier's original collection.
- VIEWER/INTAKE_AGENT/TECHNICIAN: no COD collection or delivery assignment rights.
- All reads and writes must re-check active account, branch assignment, current assignment, CSRF, state/version and ticket/device scope server-side.

## Required safeguards

- Lock bill, delivery run and affected devices in a consistent order inside one transaction.
- Recalculate remaining balance from append-only payments and bill corrections/refunds; never trust a posted balance.
- Require exact cash amount equal to the current remaining balance for final COD handover in the first release. Do not allow partial COD handover or overpayment.
- Use an idempotency key and unique constraints for payment and handover. Replays must not double-collect or close twice.
- A successful delivery is impossible while any device is not ready, is in transit/unknown custody, or is not included in the assigned run.
- Failed attempts do not change payment or completion state.
- Reassignment revokes the prior courier's ability to update the run.
- Cash remittance is a separate, independently acknowledged action; variance requires a reason and manager review.
- Customer-facing updates contain only a safe summary, not destination address, phone, cash-handling notes or staff-only details.

## Acceptance tests

1. Manager can assign a ready, fully billed ticket to a courier in the correct branch.
2. Unauthorized courier cannot view or update another courier's run or another branch's ticket.
3. Courier can record each permitted failure outcome; none changes the bill balance, repair status or custody to customer.
4. Courier cannot record COD for an unpaid/voided/overpaid/stale bill, an unready device, or an incomplete ticket run.
5. Successful COD records exactly one payment equal to the current balance and links it to one delivery attempt.
6. Duplicate submit, stale version, concurrent collection and reassignment races cannot double-record cash or hand over twice.
7. Successful recipient confirmation completes the devices and ticket only after payment and custody checks pass.
8. Cashier can independently reconcile the courier's cash; mismatch is retained with reason and manager review, not silently adjusted.
9. Customer tracking shows a safe delivery milestone but never the address or private cash notes.
10. Desktop/mobile browser tests cover manager assignment, courier attempt, failed delivery, successful COD, cashier remittance and exception review, with individual screenshots per dialogue.

## Out of scope for the first COD release

- Online payment, card processing, wallets or payment-provider integrations.
- GPS/live courier tracking, route optimization, proof-of-delivery photos, signature capture and SMS automation.
- Partial COD, multiple cash collectors on one delivery, split tender, tips or overpayment.
- Accounting general ledger, tax invoicing, insurance claims and automatic bank deposits.

## Approval boundary

Approval received for the additive migration and safeguards. The migration is development-branch code only. Until the service layer, role checks, cashier remittance flow and browser regression suite are complete, counter-cash and in-person pickup remain the only supported live application payment/handover path.
