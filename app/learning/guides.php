<?php
declare(strict_types=1);

// Guides describe the live PHP workspace. Each practice step has a correct
// action and an alternative, with feedback for either choice.
return [
    'CUSTOMER' => ['Customer', [
        ['Open your repair', 'Open Track repair and enter the private tracking code from your branch. If you have the five-character code, enter the last four digits of the phone number recorded at intake. Older long private codes can be used without a PIN.',
            'The receipt says RT-1042 and the branch gave you a private code. Which opens your repair?',
            'Use the private tracking code and PIN', 'Enter RT-1042 as the private code', 'The RT number identifies the receipt. The private code opens tracking.'],
        ['Read each device separately', 'Check the status and last confirmed location of each device. Read customer-visible updates for changes. Contact the branch about quotes, price changes, and pickup arrangements.',
            'Your laptop is ready and your desktop is in testing. What should you do?',
            'Check both device updates and contact the branch about pickup', 'Assume both devices are ready', 'Devices on the same ticket can progress at different speeds.'],
        ['Recover access', 'If your code no longer works, check the receipt and PIN. Ask your branch for a replacement if access expired or the phone number changed. Use the close tracking action on a shared device.',
            'You changed your phone number and the branch-issued access no longer works.',
            'Ask the branch to reissue tracking access', 'Try the new number repeatedly', 'Reissuing access lets staff verify your details and replace the old credentials.'],
    ]],
    'ADMIN' => ['Administrator', [
        ['Oversee staff access', 'Open Staff accounts for global oversight. Super Admin can inspect staff and branch assignments but cannot create, edit, deactivate or reassign ordinary staff. Ask the relevant Branch Manager to handle branch staffing.',
            'A technician is needed at Central Branch.',
            'Ask the Central Branch Manager to create and assign the technician', 'Create the technician from the global staff directory', 'Branch Managers create ordinary staff within their own branch. Super Admin oversees rather than operating branch staffing.'],
        ['Review governance and audit history', 'Use Branches to inspect branch profiles, Staff accounts for global read-only oversight, Audit history for attributable changes and Reports for platform-level summaries. Verify the actor, scope and timestamp before drawing conclusions.',
            'A branch reports that its manager was replaced.',
            'Review the governance and audit records for the change', 'Assume the staff directory alone explains the change', 'Audit records provide attributable evidence of consequential administrative actions.'],
        ['Oversee branch lifecycle and access', 'Review branch status and open work before deactivation. The initial Branch Manager is appointed during branch creation; ordinary staff lifecycle remains with the Branch Manager. Share activation links privately and never reuse expired links.',
            'A new branch is being opened and ordinary staff are not yet assigned.',
            'Create the branch with its initial Branch Manager and delegate ordinary staffing to that manager', 'Create every branch employee from global staff oversight', 'The platform and branch responsibilities are intentionally separated.'],
    ]],
    'MANAGER' => ['Manager', [
        ['Assign repair work', 'Open Repair queue or Status board. Select a device in your assigned branch and review the technician’s workload. Review and save the assignment.',
            'A newly issued repair has no technician.',
            'Assign an available technician in the repair branch', 'Mark the repair started before assigning anyone', 'Assigning the device gives a technician ownership of the work.'],
        ['Handle estimates', 'Open the device and its estimate. Review the items and latest version. Record the customer’s decision through the authorized estimate workflow. Check the latest version again before issuing a final bill.',
            'You revise a quote after the customer agreed to an earlier price.',
            'Obtain and record a decision for the revised quote', 'Reuse the old approval', 'An approval belongs to the quote version the customer reviewed.'],
        ['Check handover readiness', 'Use Cash Desk to open the bill. Review device readiness, branch custody and the remaining amount before anyone returns the ticket’s devices.',
            'One device is still in transit.',
            'Wait until custody is confirmed at the branch', 'Hand over the ticket because the bill has been paid', 'A payment does not confirm physical custody.'],
    ]],
    'INTAKE_AGENT' => ['Intake staff', [
        ['Find or add the customer', 'Start device intake from the repair workspace. Search for the customer by name or contact. Confirm a match with the customer before reusing it. Choose a device type and record the reported problem and visible condition.',
            'Two customer records have similar names.',
            'Confirm the contact before selecting an existing record', 'Pick the first matching name', 'Checking the contact prevents attaching a repair to the wrong person.'],
        ['Save and resume a draft', 'Review the intake details and save the draft. Open Menu → Saved drafts to resume. Correct the draft before issuing it.',
            'A customer leaves before intake is verified.',
            'Save a draft and complete it when they return', 'Issue the ticket with guessed details', 'A draft keeps the work without issuing customer tracking access.'],
        ['Issue and share tracking access', 'Review the draft, accessories, storage location and acknowledgment. Upload the required condition photo and signed form, then issue the ticket. Share the private tracking details with the customer.',
            'The customer asks which number opens tracking.',
            'Share the private tracking details from the receipt', 'Tell them to use any printed reference number', 'The private tracking credentials provide access. A receipt identifier alone does not.'],
    ]],
    'TECHNICIAN' => ['Technician', [
        ['Open assigned work', 'Use Repair queue or Status board and open the assigned device. Match the item code against the device label. Check the reported problem and most recent updates.',
            'Two laptops of the same model appear on a ticket.',
            'Match the device using its item code', 'Choose by model name alone', 'The item code distinguishes devices with identical model names.'],
        ['Diagnose and prepare an estimate', 'Record diagnosis and repair progress on the device page. Use the estimate workflow when parts or labor require approval. Keep private notes in staff-only fields and use customer summaries for clear progress updates.',
            'A replacement part changes the repair price.',
            'Prepare the revised estimate and wait for the required approval', 'Continue using the earlier price agreement', 'The latest estimate describes the work and price the customer needs to approve.'],
        ['Update repair and testing', 'Record progress using the stages offered for the device. Check the repair before marking it ready for pickup. Leave payment and handover to authorized staff.',
            'The laptop powers on, but charging still fails during testing.',
            'Keep the device in the appropriate work stage and record the fault', 'Mark it ready for pickup', 'Pickup readiness should follow a completed test.'],
    ]],
    'CASHIER' => ['Cashier', [
        ['Find the bill', 'Open Cash Desk. Search by ticket code, tracking code or bill number. Confirm the ticket, branch, devices and total. If the final bill is missing, ask authorized staff to review and issue it.',
            'The customer has a receipt but no final bill appears.',
            'Confirm the ticket and ask authorized staff to issue the bill', 'Record a guessed payment against another bill', 'A payment belongs to the correct issued bill.'],
        ['Record counted cash', 'Enter the cash actually received, check it against the balance and review before confirming. If someone updated the bill while it was open, reload the record before collecting again.',
            'The balance is ₱800 and the customer has handed over ₱500 as a partial payment.',
            'Record ₱500 and explain the remaining ₱300', 'Mark the whole ₱800 bill as paid', 'The amount received and outstanding balance are separate.'],
        ['Return the devices', 'Verify the ticket is settled and every device is ready at the branch. Review the items and accessories with the recipient. Enter the recipient details and confirm handover to close the ticket.',
            'One device is ready and another is still in testing.',
            'Explain which device is delayed and leave handover pending', 'Confirm the whole ticket handover', 'Counter pickup covers the ticket’s devices together.'],
    ]],
    'COURIER' => ['Courier', [
        ['Read the transfer manifest', 'Open Menu → Transfers. Check the device reference, origin, destination and status for the relevant branch. Use the manifest to prepare your route.',
            'Two transfers have the same destination.',
            'Match the exact device and transfer references', 'Pick a transfer based on its destination alone', 'The device reference identifies the specific package.'],
        ['Report a custody exception', 'If a package is missing or the destination differs, stop the handoff and contact the responsible branch. The current courier workspace displays transfer information. Ask the branch to confirm or correct records through its process.',
            'The destination on the package differs from the manifest.',
            'Contact the responsible branch to verify the destination', 'Assume the manifest will update after delivery', 'Verify the destination before moving the device.'],
    ]],
    'VIEWER' => ['Viewer', [
        ['Find a repair', 'Open Repair queue in your assigned scope. Search by the available repair identifiers and filter by status. Select the matching device to read its details.',
            'Two devices appear under one ticket.',
            'Open the matching device by its item code', 'Read the first device as the status of both', 'The device record carries its own status.'],
        ['Review status and history', 'Use Status board for grouped work and History for prior records. Check the branch and custody before sharing an update with authorized colleagues. Request changes from the role responsible for the device.',
            'You find a status that appears outdated.',
            'Ask the assigned staff member to check the device', 'Assume a viewer account updates the repair', 'Viewers can inspect records. Authorized staff record the change.'],
    ]],

    'SUPER_ADMIN' => ['Super Admin', [
        ['Create a branch and appoint its first manager', 'Open Branches. Enter the branch profile and the initial Branch Manager details, review the summary, then create the branch. Share the one-time activation link privately; it expires after 24 hours. Branch creation and manager appointment are committed together.', 'A new repair location is opening. Who should create its first manager account?', 'Create the branch and appoint its initial Branch Manager in the same workflow', 'Create ordinary staff accounts from the global staff directory', 'Super Admin governs the platform and appoints the first manager. The Branch Manager handles ordinary staff for that branch.'],
        ['Review staff without changing branch staffing', 'Use Staff accounts for global oversight. You can inspect staff and branch assignments, but ordinary staff creation, edits, deactivation and reassignment belong to the Branch Manager.', 'A technician needs to be added to Central Branch.', 'Ask the Central Branch Manager to create and assign the technician', 'Create the technician from the Super Admin staff directory', 'This separation prevents platform oversight from bypassing branch-level accountability.'],
        ['Verify governance and audit history', 'Use Audit history to inspect consequential changes and Reports for platform-level summaries. Confirm the actor, branch scope and outcome rather than relying on a dashboard total alone.', 'A branch reports that its manager was replaced.', 'Review the corresponding governance and audit records', 'Assume the directory display proves who made the change', 'Audit records provide attributable evidence of administrative actions.'],
        ['Handle access and branch lifecycle carefully', 'Review branch status and open work before deactivation. Never share activation links publicly. If a manager cannot activate, arrange a controlled reissue rather than creating a duplicate account.', 'The initial manager activation link has expired.', 'Use the approved manager activation recovery process', 'Send the expired link again', 'Expired one-time links should not be reused.']
    ]],
    'BRANCH_MANAGER' => ['Branch Manager', [
        ['Create and assign ordinary staff', 'Open Staff accounts for your assigned branch. Add Front Desk, Technician, Courier or Viewer accounts only. Confirm the role and branch before saving, then share activation instructions privately.', 'Central Branch needs a technician and a front-desk colleague.', 'Create each account with the correct permitted role in Central Branch', 'Promote one of them to Branch Manager', 'Branch Managers administer ordinary staff in their own branch; manager and Super Admin roles cannot be delegated here.'],
        ['Organize repair work', 'Use Repair queue and Status board to find unassigned work. Check branch scope and technician workload before assigning. Track the device through diagnosis, estimate, repair and testing.', 'A new device is unassigned and one technician is already at capacity.', 'Choose an available technician in the same branch', 'Assign it to a technician from another branch', 'Assignments must respect branch scope and active workload limits.'],
        ['Review estimates and customer decisions', 'Open the device estimate, verify parts and labor, and check the latest version. A changed estimate needs a new customer decision; an older approval does not approve a revised amount.', 'A quote changes after the customer approved its previous version.', 'Request and record approval for the revised version', 'Reuse the earlier approval', 'Customer approval is tied to the exact quote version.'],
        ['Control QA and handover', 'Review technician submissions independently. A failed QA review returns work for correction; a passed review can release it to pickup. Confirm custody and readiness before handover.', 'The bill is paid but QA has not passed.', 'Keep the repair open until QA and custody checks pass', 'Close the ticket because payment is complete', 'Payment, quality approval and physical custody are separate controls.'],
        ['Monitor branch activity and stock', 'Use Staff activity, inventory, stocktaking and transfer screens available to your role. Review exceptions promptly and preserve evidence for discrepancies.', 'A transfer arrives with a quantity mismatch.', 'Record and investigate the discrepancy using the transfer workflow', 'Edit the received quantity to match the manifest without evidence', 'A discrepancy needs an attributable record and supporting evidence.']
    ]],
    'FRONT_DESK' => ['Front Desk', [
        ['Find or register the right customer', 'Start intake and search by customer name or contact. Confirm the contact details with the customer before reusing a match. Avoid creating duplicates based on name alone.', 'Two customer records have the same name.', 'Confirm the contact number before selecting a record', 'Select the first name match', 'Contact confirmation helps prevent attaching a repair to the wrong customer.'],
        ['Capture device condition and save a draft', 'Record each device separately, including make/model, identifiers, reported symptoms, visible condition and accessories. Save a draft if details or evidence are incomplete.', 'The customer must leave before the device inspection is finished.', 'Save a draft and resume it when the information is complete', 'Issue a ticket with guessed condition details', 'A draft preserves work without issuing tracking credentials.'],
        ['Issue the repair record safely', 'Review the customer, device list, branch, custody location, accessories and required evidence. Confirm the acknowledgement before issuing. Share the private tracking code and PIN from the receipt.', 'The customer asks which number they should use to track the repair.', 'Provide the private tracking credentials and explain the PIN', 'Tell them to use the receipt number as the access code', 'The receipt reference identifies the job; the private credentials authorize tracking access.'],
        ['Take payment and explain balances', 'Open Cash Desk, verify the correct issued bill and branch, then record only the amount actually received. Explain any remaining balance and provide the payment record.', 'The balance is ₱800 and the customer pays ₱500.', 'Record ₱500 and explain the remaining ₱300', 'Mark the full bill as paid', 'The recorded payment must match the cash actually received.'],
        ['Prepare pickup without skipping checks', 'Confirm all devices are ready, at the branch and included in the handover. Verify the recipient and accessories before confirming collection. If one device is delayed, keep handover pending.', 'One device is ready but another is still in testing.', 'Explain the delay and leave ticket handover pending', 'Hand over the whole ticket', 'Ticket-level pickup must account for every device.']
    ]],
];
