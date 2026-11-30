# Quote and approval workflow

This branch builds on Staff-Workspace. Apply `database/migrations/staff_workspace.sql` if you have not already done so. This increment adds no tables or columns. Main and Simplified-System are unchanged.

## Daily use

1. Open a device and choose **Open estimate**. The device must have started diagnosis and must not have started repair.
2. A manager, administrator or assigned technician enters a short diagnosis/work description, labor amount, and optional combined parts/other charges in PHP. Review the calculated total, then save the draft.
3. Explain the exact revision and total to the customer using the branch's normal communication process. Check the confirmation, review, and mark it shared. This opens a seven-day response period; it sends no SMS or email.
4. A customer can approve or decline the latest unexpired shared revision directly through private tracking. An administrator, manager or intake agent can also record a response received at the counter, with the customer/representative name and private conversation reference. Technicians cannot record a staff-entered customer decision.
5. Recording a response returns the device to Diagnosing. Approval permits the assigned technician to select In progress when the device is at the branch. Rejection keeps that action blocked; it never cancels the ticket or releases the device. The customer timeline receives a short update without the private conversation reference.

## Revisions and limits

A revised estimate is a new draft, not an edit to the old record. The previous quote is superseded; its decision remains in history. Fresh approval is required. Expired pending estimates need a new revision. A quote cannot be changed after repair starts, including while repair is paused. Change orders are a later workflow.

Amounts use integer centavos for calculations, then database decimal values. New estimates contain at most three summary lines, quantity one: labor, optional combined parts, and optional other charges. This is a simple estimate, not item-level procurement. Zero-cost work is allowed when described. Parts estimates do not reserve stock. Quotes are not bills, cash collection records or receipts.

The latest estimate is shown with ten revisions per history page. Historical statuses and decisions remain visible. The customer portal can approve or decline the latest unexpired shared revision. The system does not yet provide attachments as proof of consent, quote export, or a detailed historical-revision viewer. A portal response is an audited action by the person holding the tracking credentials, not a drawn or verified electronic signature; a staff-recorded response remains the staff member's record of a conversation.

## Interface changes

The device page shows quote status and a direct next action. Estimate forms span desktop width and stack on phones. A four-step guide, review screen, clear totals and success/error messages explain progress. Optional revisions are collapsed until needed. Shared staff screens have consistent card borders, spacing, 44-pixel action targets and aligned search controls. Dashboard data cards stay still on hover; opaque card surfaces avoid costly blur layers on mobile. The public tracking flow now displays the current itemized estimate and accepts one approval or decline for that unexpired revision.

Form design references: [W3C form notifications](https://www.w3.org/WAI/tutorials/forms/notifications/) and [review/correction guidance](https://www.w3.org/WAI/WCAG21/Understanding/error-prevention-all.html).

## Safety and tests

Role/branch/technician assignments are checked again on writes. Device and quote rows are locked, stale versions rejected, and quote/items/status/audit changes committed together. CSRF and session review state protect form submissions; repeated confirmation cannot create a duplicate decision. Return navigation accepts known local list parameters only.

On a disposable `repairtrack_test_*` database, run `tests/staff-consoles.php` and `tests/public-tracking.php` first, then `tests/quotes.php`. The quote fixture deliberately resets its test device for browser testing; never run it against real data. Run `tests/quotes-browser.mjs` with Playwright and the same local environment variables documented in `staff-workspace.md`.

Tests cover exact totals, invalid amounts, role/branch boundaries, stale edits, expiry, declined/approved repair gates, immutable decisions, review/edit/save, replay and CSRF rejection, escaped text, no-JavaScript access and widths from 320 to 1440 pixels. The public tracking browser suite also signs in with a five-character code and phone-suffix PIN, submits an estimate approval with a customer comment, verifies the saved customer-facing status and confirms the decision controls cannot be replayed. Invalid PIN and cross-ticket decision attempts are rejected in the disposable PHP test. The approval dialogue and resulting state are retained as separate mobile screenshots in the MVP stabilization artifact. Local tests do not replace deployment checks on your XAMPP/MySQL version.

## Next work

A customer can approve or decline the current unexpired itemized estimate from private tracking; staff-recorded responses remain available when the customer responds at the counter. The customer's optional response comment is attached to that estimate decision; it is not a persistent chat or general-purpose conversation. A manager can issue the final bill after every device is ready with an approved estimate, and cashiers record counter cash and confirm paid pickup. Proof attachments for consent, changes after repair starts, COD and refunds remain separate work.
