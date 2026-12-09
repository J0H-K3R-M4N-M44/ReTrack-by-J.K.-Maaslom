import assert from 'node:assert/strict';
import fs from 'node:fs';
import { chromium } from 'playwright-core';

const base = process.env.REPAIRTRACK_TEST_URL;
const site = process.env.REPAIRTRACK_TEST_SITE;
assert(base && ['localhost', '127.0.0.1'].includes(new URL(base).hostname));
const fixture = JSON.parse(fs.readFileSync(site + '/tests/customer-interaction-fixture.json'));
const browser = await chromium.launch({
  executablePath: process.env.CHROME_PATH || process.cwd() + '/qa/chromium',
  args: ['--no-sandbox'],
  env: { ...process.env, LD_LIBRARY_PATH: process.cwd() + '/qa' },
});
const login = async (page, role = 'manager') => {
  await page.goto(base + '/admin/login.php');
  await page.locator('#email').fill(role + '.console@example.test');
  await page.locator('#password').fill('ConsoleDemo2026!');
  await page.getByRole('button', { name: 'Login', exact: true }).click();
  await page.waitForURL('**/staff_home.php');
};
try {
  const staffContext = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
  const staffPage = await staffContext.newPage();
  const browserErrors = [];
  staffPage.on('pageerror', error => browserErrors.push(error.message));
  await login(staffPage);

  // Create a fresh five-character portal code from the normal one-time staff screen.
  await staffPage.goto(base + '/admin/ticket.php?id=' + fixture.ticket_id);
  await staffPage.locator('[name=confirm_share]').check();
  await staffPage.getByRole('button', { name: 'Create tracking code and PIN' }).click();
  await staffPage.locator('#private-code').waitFor();
  const code = await staffPage.locator('#private-code').inputValue();
  assert.match(code, /^[A-F0-9]{5}$/);

  const customerContext = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
  const customerPage = await customerContext.newPage();
  customerPage.on('pageerror', error => browserErrors.push(error.message));
  await customerPage.goto(base + '/track.php#code=' + code);
  await customerPage.locator('#tracking-code').waitFor();
  assert.match(fixture.portal_pin, /^[0-9]{4}$/);
  await customerPage.locator('#portal-pin').fill(fixture.portal_pin);
  await customerPage.getByRole('button', { name: 'View repair' }).click();
  await customerPage.getByRole('heading', { name: 'Your repair, clearly recorded.' }).waitFor();

  const card = customerPage.locator(
    '.public-device-card[data-item-code="' + fixture.item_code + '"]'
  );
  assert.equal(await card.count(), 1, 'Customer tracking does not show the expected device.');
  const interactionHeading = card.getByRole('heading', { name: 'Messages and service requests' });
  assert(await interactionHeading.isVisible());

  // Add a customer message containing markup-like text; it must remain inert.
  const customerMessage = "Please let me know the next step. <script>window.pwned=true</script>";
  const createForm = card.locator('.public-thread-create');
  await createForm.locator('[name=interaction_type]').selectOption('CONVERSATION');
  await createForm.locator('[name=message]').fill(customerMessage);
  await createForm.getByRole('button', { name: 'Send to the service team' }).click();
  await card.getByText(customerMessage, { exact: true }).waitFor();
  const publicConversation = card.locator('.public-thread').filter({ hasText: customerMessage });
  const conversationThreadId = await publicConversation.getAttribute('data-thread-id');
  assert.match(conversationThreadId || '', /^\d+$/, 'Customer conversation must expose a stable thread reference.');
  assert.equal(await customerPage.locator('script:not([src])').count(), 0,
    'Customer message was interpreted as executable markup');
  await customerPage.setViewportSize({ width: 390, height: 900 });
  const conversationSection = card.locator('.public-interactions');
  await conversationSection.evaluate(element => element.scrollIntoView({ block: 'start' }));
  await customerPage.screenshot({
    path: site + '/customer-interaction-conversation-mobile.png',
    fullPage: false
  });

  // Staff can find the new message in the branch inbox and filter by response state.
  await staffPage.goto(base + '/admin/customer-inbox.php');
  await staffPage.getByRole('heading', { name: 'Customer communication' }).waitFor();
  await staffPage.locator('select[name=response_state]').selectOption('NEW');
  await staffPage.getByRole('button', { name: 'Apply filters' }).click();
  await staffPage.waitForURL(/response_state=NEW/);
  const inboxConversation = staffPage.locator('.workspace-table tbody tr').filter({ hasText: customerMessage });
  await inboxConversation.waitFor();
  assert((await inboxConversation.innerText()).includes('NEW'),
    'The shared inbox should display the new conversation response state.');

  // Return to a clean, unfiltered inbox baseline before the customer replies.
  // The reply may advance response state, but the thread must remain visible.
  await staffPage.goto(base + '/admin/customer-inbox.php');
  await staffPage.getByRole('heading', { name: 'Customer communication' }).waitFor();
  await staffPage.locator('.workspace-table tbody tr')
    .filter({ hasText: customerMessage }).waitFor();

  // Live refresh intentionally pauses while focus remains inside a form.
  // Blur the submitted filter control to model a staff member returning to the inbox.
  await staffPage.evaluate(() => document.activeElement?.blur());

  // A new customer reply should appear in the open staff inbox without a manual refresh.
  const liveReply = 'Please confirm whether the diagnostic update is ready.';
  const liveReplyForm = publicConversation.locator('.public-thread-reply');
  await liveReplyForm.locator('textarea[name=message]').fill(liveReply);
  await liveReplyForm.getByRole('button', { name: 'Send reply' }).click();
  await customerPage.getByText(liveReply, { exact: true }).waitFor();
  // Release focus from the submitted customer reply form so it is not mistaken
  // for an unsaved draft when the customer tab becomes active again.
  await customerPage.evaluate(() => document.activeElement?.blur());
  // The refresh loop pauses while its tab is hidden; bring the staff inbox back
  // to the foreground to exercise its visibilitychange-triggered refresh.
  await staffPage.bringToFront();
  const currentRevision = await staffPage.locator('[data-live-refresh="inbox"]')
    .getAttribute('data-refresh-revision');
  const refreshVisibility = await staffPage.evaluate(() => document.visibilityState);
  const refreshFocus = await staffPage.locator('[data-live-refresh="inbox"]')
    .evaluate(root => Boolean(root.querySelector(':focus')));
  assert.equal(refreshVisibility, 'visible', 'Staff inbox should be visible for live refresh.');
  assert.equal(refreshFocus, false, 'Staff inbox should not have a focused unsaved form control.');
  const refreshedInboxConversation = staffPage.locator('.workspace-table tbody tr').filter({ hasText: liveReply });
  // Allow two full 15-second polling windows; the first poll may occur
  // just before the customer submits the reply.
  await refreshedInboxConversation.waitFor({ timeout: 45000 });
  await refreshedInboxConversation.getByText(liveReply, { exact: true }).waitFor();
  const refreshedRevision = await staffPage.locator('[data-live-refresh="inbox"]')
    .getAttribute('data-refresh-revision');
  assert.notEqual(refreshedRevision, currentRevision,
    'Staff inbox should refresh after the customer message revision changes.');
  assert(await staffPage.locator('[data-live-refresh="inbox"]').count() === 1,
    'Staff inbox live refresh root is missing.');

  // Create a cancellation request. This is a request for review, not an automatic ticket cancellation.
  await createForm.locator('[name=interaction_type]').selectOption('CANCELLATION');
  await createForm.locator('[name=subject]').fill('Please explain the cancellation process');
  await createForm.locator('[name=message]').fill(
    'I may need to cancel this repair. Please explain the process and any agreed diagnostic charge.'
  );
  await createForm.getByRole('button', { name: 'Send to the service team' }).click();
  const cancellation = card.locator('.public-thread').filter({
    hasText: 'Please explain the cancellation process'
  });
  await cancellation.waitFor();
  assert((await cancellation.innerText()).includes('OPEN'));
  assert((await cancellation.innerText()).includes(
    'I may need to cancel this repair.'
  ));
  await cancellation.evaluate(element => window.scrollBy(0, element.getBoundingClientRect().top - 100));
  await customerPage.screenshot({
    path: site + '/customer-interaction-request-mobile.png',
    fullPage: false
  });

  // Upgrade requests use a controlled category; additional details may be left blank.
  await createForm.locator('[name=interaction_type]').selectOption('UPGRADE');
  await createForm.locator('[name=request_category]').selectOption('STORAGE');
  await createForm.locator('[name=subject]').fill('');
  await createForm.locator('[name=message]').fill(
    'Please show available storage upgrade options and their prices before I decide.'
  );
  await createForm.getByRole('button', { name: 'Send to the service team' }).click();
  const upgrade = card.locator('.public-thread').filter({ hasText: 'Please show available storage upgrade options' });
  await upgrade.waitFor();
  assert((await upgrade.innerText()).includes('Request area: Storage / SSD'));
  assert((await upgrade.innerText()).includes('Please show available storage upgrade options'));
  await upgrade.evaluate(element => element.scrollIntoView({ block: 'start' }));
  await customerPage.screenshot({
    path: site + '/customer-interaction-upgrade-category-mobile.png',
    fullPage: false
  });

  // The standard responsive portal remains usable at narrow widths.
  for (const width of [1440, 768, 390, 320]) {
    await customerPage.setViewportSize({ width, height: 900 });
    assert(await customerPage.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
      'Customer interaction portal overflows at ' + width + 'px');
  }
  await customerPage.setViewportSize({ width: 390, height: 900 });
  await card.evaluate(element => window.scrollBy(0, element.getBoundingClientRect().top - 100));
  await customerPage.screenshot({
    path: site + '/customer-interactions-mobile.png',
    fullPage: false
  });

  // Branch manager replies through the role-scoped staff workspace.
  await staffPage.goto(base + '/admin/device.php?id=' + fixture.device_id);
  const staffInteractionsLink = staffPage.getByRole('link', { name: 'Open customer interactions' });
  const staffInteractionsTarget = new URL(await staffInteractionsLink.getAttribute('href'), staffPage.url());
  await staffPage.goto(staffInteractionsTarget.toString());
  await staffPage.getByRole('heading', { name: 'Customer conversations and requests' }).waitFor();
  const staffCancellation = staffPage.locator('.customer-thread-card').filter({
    hasText: 'Please explain the cancellation process'
  });
  assert.equal(await staffCancellation.count(), 1);
  await staffCancellation.locator('textarea[name=message]').fill(
    'We can review the request with you. This message does not cancel the repair or reverse a bill.'
  );
  await staffCancellation.locator('select[name=status]').selectOption('IN_REVIEW');
  await staffCancellation.evaluate(element => element.scrollIntoView({ block: 'start' }));
  await staffCancellation.locator('textarea[name=message]').evaluate(element => element.blur());
  await staffCancellation.locator('select[name=status]').evaluate(element => element.blur());
  await staffPage.screenshot({
    path: site + '/customer-interaction-staff-review.png',
    fullPage: false
  });
  await staffCancellation.getByRole('button', { name: 'Save message and workflow' }).click();
  await staffPage.waitForTimeout(1000);
  assert.match(staffPage.url(), /saved=1/,
    'Staff reply did not save. URL: ' + staffPage.url() +
    ' Alert: ' + (await staffPage.locator('[role=alert]').allInnerTexts()).join(' | '));
  const savedCancellation = staffPage.locator('.customer-thread-card').filter({
    hasText: 'Please explain the cancellation process'
  });
  assert((await savedCancellation.innerText()).includes('IN REVIEW'));
  assert((await savedCancellation.innerText()).includes(
    'This message does not cancel the repair'
  ));
  await staffPage.screenshot({
    path: site + '/customer-interaction-staff-reply.png',
    fullPage: false
  });

  // The assigned technician can answer the ongoing conversation without approving a request.
  const technicianContext = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
  const technicianPage = await technicianContext.newPage();
  technicianPage.on('pageerror', error => browserErrors.push(error.message));
  await login(technicianPage, 'technician');
  await technicianPage.goto(base + '/admin/device.php?id=' + fixture.device_id);
  const technicianInteractionsLink = technicianPage.getByRole('link', { name: 'Open customer interactions' });
  const technicianInteractionsTarget = new URL(await technicianInteractionsLink.getAttribute('href'), technicianPage.url());
  await technicianPage.goto(technicianInteractionsTarget.toString());
  await technicianPage.getByRole('heading', { name: 'Customer conversations and requests' }).waitFor();
  const technicianConversation = technicianPage.locator('.customer-thread-card').filter({
    hasText: customerMessage
  });
  await technicianConversation.waitFor();
  const customerRevisionBeforeTechnicianReply = await card.locator('.public-interactions')
    .getAttribute('data-refresh-revision');
  const technicianReplyText = 'Technician update for ' + fixture.item_code
    + ': I have checked the device and will update you after the diagnostic test.';
  assert.equal(await customerPage.getByText(technicianReplyText, { exact: true }).count(), 0,
    'This run-specific technician reply should not be present before it is sent.');
  await technicianConversation.locator('textarea[name=message]').fill(technicianReplyText);
  await technicianConversation.locator('select[name=response_state]').selectOption('IN_REVIEW');
  const technicianFormState = await technicianConversation.locator('select[name=response_state]')
    .evaluate(select => ({
      value: select.value,
      disabled: select.disabled,
      submittedValue: new FormData(select.form).get('response_state'),
    }));
  console.log('Technician response-state form before submit:', JSON.stringify(technicianFormState));
  assert.equal(technicianFormState.value, 'IN_REVIEW');
  assert.equal(technicianFormState.submittedValue, 'IN_REVIEW');
  await Promise.all([
    technicianPage.waitForURL(/saved=1/),
    technicianConversation.getByRole('button', { name: 'Save message and workflow' }).click(),
  ]);
  const technicianReplyInStaffView = technicianConversation.getByText(
    technicianReplyText, { exact: true }
  );
  assert((await technicianReplyInStaffView.count()) >= 1,
    'The technician reply should be visible in the conversation.');
  assert((await technicianConversation.innerText()).includes('IN REVIEW'),
    'The technician should be able to move the conversation into review.');
  await technicianReplyInStaffView.first().waitFor();
  await technicianPage.screenshot({
    path: site + '/customer-interaction-technician-reply.png',
    fullPage: false
  });

  // Customer sees the assigned technician's reply in the same conversation without a manual refresh.
  // The customer portal pauses polling while its tab is hidden.
  await customerPage.bringToFront();
  const technicianReply = card.locator('.public-thread').filter({ hasText: customerMessage });
  const technicianReplyInCustomerView = technicianReply.getByText(
    technicianReplyText, { exact: true }
  );
  await technicianReplyInCustomerView.first().waitFor();
  assert((await technicianReplyInCustomerView.count()) >= 1,
    'The customer should see the technician reply.');
  const publicResponseState = await technicianReply.locator('.public-thread-state').innerText();
  const staffResponseState = await technicianConversation.locator('select[name=response_state]').inputValue();
  const customerCurrentRevision = await card.locator('.public-interactions')
    .getAttribute('data-refresh-revision');
  assert.notEqual(customerCurrentRevision, customerRevisionBeforeTechnicianReply,
    'Customer portal should refresh its conversation revision without a manual reload.');
  assert.equal(staffResponseState, 'IN_REVIEW',
    'The technician response-state choice should persist in the staff workflow.');
  assert(publicResponseState.includes('Under review'),
    'The customer should see the current conversation response state.');
  assert(await customerPage.locator('[data-live-refresh="conversation"]').count() >= 1,
    'Customer conversation live refresh root is missing.');

  // Branch Manager can add an internal coordination note; the customer must never receive it.
  const internalNote = 'Internal staff note: confirm parts availability before the next update.';
  await staffPage.goto(base + '/admin/customer-interactions.php?id=' + fixture.device_id);
  const internalNoteForm = staffPage.locator('.customer-thread-reply-form').filter({
    has: staffPage.locator('input[name="thread_id"][value="' + conversationThreadId + '"]')
  });
  await internalNoteForm.locator('[name=visibility]').selectOption('INTERNAL');
  await internalNoteForm.locator('[name=response_state]').selectOption('WAITING_INTERNAL');
  await internalNoteForm.locator('[name=message]').fill(internalNote);
  await internalNoteForm.getByRole('button', { name: 'Save message and workflow' }).click();
  await staffPage.getByText(internalNote, { exact: true }).waitFor();
  assert((await staffPage.locator('.internal-note').last().innerText()).includes('Internal staff note'),
    'Staff should see internal notes clearly labelled.');

  await staffPage.goto(base + '/admin/customer-inbox.php');
  await staffPage.locator('select[name=response_state]').selectOption('WAITING_INTERNAL');
  await staffPage.getByRole('button', { name: 'Apply filters' }).click();
  await staffPage.waitForURL(/response_state=WAITING_INTERNAL/);
  const internalInboxRow = staffPage.locator('.workspace-table tbody tr').filter({ hasText: internalNote });
  await internalInboxRow.waitFor();
  assert((await internalInboxRow.innerText()).includes('Internal staff note'),
    'Staff inbox should identify the latest internal note.');
  assert((await internalInboxRow.innerText()).includes('Unread activity'),
    'An internal note must not clear an unread customer reply.');

  await technicianPage.goto(base + '/admin/customer-inbox.php');
  await technicianPage.locator('select[name=response_state]').selectOption('WAITING_INTERNAL');
  await technicianPage.getByRole('button', { name: 'Apply filters' }).click();
  await technicianPage.waitForURL(/response_state=WAITING_INTERNAL/);
  const technicianInternalRow = technicianPage.locator('.workspace-table tbody tr').filter({
    hasText: internalNote
  });
  await technicianInternalRow.waitFor();
  assert((await technicianInternalRow.innerText()).includes('Unread activity'),
    'An internal note from the Branch Manager should be unread for the assigned technician.');

  // The customer portal session is already authenticated; refresh the same private view.
  await customerPage.reload();
  await customerPage.getByRole('heading', { name: 'Your repair, clearly recorded.' }).waitFor();
  const refreshedCard = customerPage.locator(
    '.public-device-card[data-item-code="' + fixture.item_code + '"]'
  );
  assert.equal(await refreshedCard.getByText(internalNote, { exact: true }).count(), 0,
    'Internal staff note leaked into the customer tracking page.');
  assert((await refreshedCard.innerText()).includes('The service team is coordinating your repair'),
    'Customer should see a safe, plain-language internal-coordination state.');

  await technicianReplyInCustomerView.first().waitFor();



  for (const width of [1440, 768, 390, 320]) {
    await staffPage.setViewportSize({ width, height: 900 });
    assert(await staffPage.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
      'Staff interaction view overflows at ' + width + 'px');
  }
  await staffPage.setViewportSize({ width: 1440, height: 1000 });
  await staffPage.screenshot({
    path: site + '/customer-interactions-staff.png',
    fullPage: true
  });

  // Customer sees the staff response and may reply. Move staff away from the
  // conversation first; an actively open thread should correctly mark new replies read.
  await staffPage.goto(base + '/admin/staff_home.php');
  await customerPage.reload();
  const updatedCustomerThread = customerPage.locator('.public-thread').filter({
    hasText: 'Please explain the cancellation process'
  });
  assert((await updatedCustomerThread.innerText()).includes(
    'This message does not cancel the repair'
  ));
  await updatedCustomerThread.locator('textarea[name=message]').fill(
    'Thank you. I understand this is a request only.'
  );
  await updatedCustomerThread.getByRole('button', { name: 'Send reply' }).click();
  await updatedCustomerThread.getByText(
    'Thank you. I understand this is a request only.',
    { exact: true }
  ).waitFor();
  await updatedCustomerThread.evaluate(element => window.scrollBy(0, element.getBoundingClientRect().top - 100));
  await customerPage.screenshot({
    path: site + '/customer-interaction-customer-reply.png',
    fullPage: false
  });

  // The customer's existing follow-up is shown as unread until the manager opens the inbox thread.
  await staffPage.goto(base + '/admin/customer-inbox.php?q=' + encodeURIComponent('Thank you. I understand this is a request only.'));
  const unreadRow = staffPage.locator('tbody tr').filter({
    hasText: 'Thank you. I understand this is a request only.'
  });
  await unreadRow.waitFor();
  console.log('Customer follow-up inbox row:', await unreadRow.innerText());
  assert((await unreadRow.innerText()).includes('Unread activity'),
    'The shared inbox should identify a new customer reply as unread.');
  await Promise.all([
    staffPage.waitForURL(/customer-interactions\.php\?id=.*read=1/),
    unreadRow.getByRole('button', { name: 'Open conversation' }).click(),
  ]);
  await staffPage.getByRole('status').filter({ hasText: 'Conversation marked as read' }).waitFor();
  await staffPage.goto(base + '/admin/customer-inbox.php?q=' + encodeURIComponent('Thank you. I understand this is a request only.'));
  const readRow = staffPage.locator('tbody tr').filter({
    hasText: 'Thank you. I understand this is a request only.'
  });
  await readRow.waitFor();
  assert(!(await readRow.innerText()).includes('Unread activity'),
    'Marking a conversation read should clear the current staff member unread badge.');
  for (const width of [1440, 768, 390, 320]) {
    await staffPage.setViewportSize({ width, height: 900 });
    assert(await staffPage.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
      'Customer inbox overflows at ' + width + 'px');
  }
  await staffPage.setViewportSize({ width: 1440, height: 1000 });

  // The same real code/PIN must authenticate successfully inside the landing modal.
  const modalContext = await browser.newContext({ viewport: { width: 1280, height: 900 } });
  await modalContext.route('**/*', (route) =>
    route.request().url().startsWith(base) ? route.continue() : route.abort()
  );
  const modalPage = await modalContext.newPage();
  modalPage.on('pageerror', error => browserErrors.push(error.message));
  await modalPage.goto(base + '/index.php');
  await modalPage.locator('.hero-actions a[href="track.php"]').click();
  const trackingDialog = modalPage.locator('dialog.rt-pub-modal[open]');
  await trackingDialog.locator('#tracking-form').waitFor({ state: 'visible' });
  await trackingDialog.locator('#tracking-code').fill(code);
  await trackingDialog.locator('#portal-pin').fill(fixture.portal_pin);
  await trackingDialog.getByRole('button', { name: 'View repair' }).click();
  await trackingDialog.locator('h1').filter({ hasText: 'Your repair, clearly recorded.' }).waitFor({ state: 'visible' });
  assert.equal(await trackingDialog.locator('.public-device-card').count(),
    await customerPage.locator('.public-device-card').count(),
    'The modal must render the complete multi-device record, not a truncated or duplicated device list.');
  assert.equal(await trackingDialog.locator(
    '.public-device-card[data-item-code="' + fixture.item_code + '"]'
  ).count(), 1, 'The expected private device must be present exactly once inside the modal.');
  const conversationHeadings = trackingDialog.getByRole('heading', { name: 'Messages and service requests' });
  assert.equal(await conversationHeadings.count(), await trackingDialog.locator('.public-device-card').count(),
    'Each device should retain its own customer conversation section inside the tracking modal.');
  assert(await conversationHeadings.first().isVisible(),
    'Customer conversations must remain available inside the tracking modal.');
  assert.equal(new URL(modalPage.url()).pathname, '/index.php',
    'Successful tracking authentication must not navigate away from the landing page.');
  await modalPage.keyboard.press('Escape');
  await modalPage.waitForFunction(() => !document.querySelector('dialog.rt-pub-modal[open]'));
  assert.equal(new URL(modalPage.url()).pathname, '/index.php');
  await modalContext.close();

  // Use a fresh, dedicated tracking token so earlier conversation workflow writes
  // cannot consume the independent five-write rate-limit allowance under test.
  await staffPage.goto(base + '/admin/ticket.php?id=' + fixture.ticket_id);
  await staffPage.locator('[name=confirm_share]').check();
  await staffPage.getByRole('button', { name: 'Create tracking code and PIN' }).click();
  await staffPage.locator('#private-code').waitFor();
  // Reissue access after the conversation workflow so earlier writes cannot consume
  // the independent rate-limit allowance being tested below.
  await staffPage.goto(base + '/admin/ticket.php?id=' + fixture.ticket_id);
  await staffPage.locator('[name=confirm_share]').check();
  await staffPage.getByRole('button', { name: 'Create tracking code and PIN' }).click();
  await staffPage.locator('#private-code').waitFor();
  const throttleCode = await staffPage.locator('#private-code').inputValue();
  assert.match(throttleCode, /^[A-F0-9]{5}$/);
  assert.notEqual(throttleCode, code, 'Rate-limit test must use a newly issued tracking code.');

  const throttleContext = await browser.newContext({ viewport: { width: 1280, height: 900 } });
  const throttlePage = await throttleContext.newPage();
  await throttlePage.goto(base + '/track.php#code=' + throttleCode);
  await throttlePage.locator('#tracking-code').waitFor();
  await throttlePage.locator('#portal-pin').fill(fixture.portal_pin);
  await throttlePage.getByRole('button', { name: 'View repair' }).click();
  await throttlePage.getByRole('heading', { name: 'Your repair, clearly recorded.' }).waitFor();

  // Use the authenticated page's own same-origin fetch so the browser session
  // cookie, CSRF token and tracking identity are exactly those used by the portal.
  const portalCsrf = await throttlePage.locator('input[name=csrf_token]').first().inputValue();
  const postPortalWrite = message => throttlePage.evaluate(async ({ csrf, deviceId, message }) => {
    const body = new URLSearchParams({
      csrf_token: csrf,
      action: 'create_interaction',
      device_id: String(deviceId),
      interaction_type: 'CONVERSATION',
      subject: '',
      message,
      request_category: '',
    });
    const response = await fetch('/track.php', {
      method: 'POST',
      credentials: 'same-origin',
      redirect: 'follow',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body,
    });
    return {
      status: response.status,
      redirected: response.redirected,
      retryAfter: response.headers.get('Retry-After'),
      body: await response.text(),
    };
  }, { csrf: portalCsrf, deviceId: fixture.device_id, message });

  // Exercise the full allowance: five successful writes, then a sixth denied
  // within the same authenticated session and tracking-token window.
  for (let writeNumber = 1; writeNumber <= 5; writeNumber++) {
    const allowedWrite = await postPortalWrite(
      'Customer rate-limit allowance write ' + writeNumber + '.'
    );
    assert.equal(
      allowedWrite.status,
      200,
      'Customer write ' + writeNumber + ' should still be allowed'
    );
    assert.equal(
      allowedWrite.redirected,
      true,
      'Customer write ' + writeNumber + ' should complete the normal post/redirect/get flow'
    );
  }
  const sixthWrite = await postPortalWrite('Sixth customer write should be throttled.');
  assert.equal(sixthWrite.status, 429, 'Sixth customer write must be throttled; got ' + JSON.stringify({ status: sixthWrite.status, redirected: sixthWrite.redirected, retryAfter: sixthWrite.retryAfter, body: sixthWrite.body.slice(0, 300) }));
  assert.equal(sixthWrite.retryAfter, '900');
  assert(sixthWrite.body.includes('Too many messages or service requests'));

  assert.deepEqual(browserErrors, []);
  console.log(
    'PASS: customer message/request submission, safe text rendering, five-character code + PIN access, manager and technician replies/status, customer reply and 320/390/768/1440 responsive layouts.'
  );
  await throttleContext.close();
  await customerContext.close();
  await technicianContext.close();
  await staffContext.close();
} finally {
  await browser.close();
}
