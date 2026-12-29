import assert from 'node:assert/strict';
import { mkdirSync, readFileSync } from 'node:fs';
import { chromium } from 'playwright-core';

const base = process.env.COD_BASE || 'http://127.0.0.1:8742';
const fixture = JSON.parse(readFileSync(process.env.COD_FIXTURE, 'utf8'));
const screenshots = process.env.RUNNER_TEMP + '/cod-screens';
mkdirSync(screenshots, { recursive: true });
const browser = await chromium.launch({
  executablePath: process.env.CHROME_PATH,
  channel: process.env.CHROME_PATH ? undefined : 'chrome',
});
const errors = [];

async function login(role, width = 1440) {
  // Each staff role must have an isolated cookie jar. Reusing one browser
  // context lets a prior role's authenticated session leak into the next login.
  const roleContext = await browser.newContext({ reducedMotion: 'reduce' });
  const page = await roleContext.newPage();
  await page.setViewportSize({ width, height: 900 });
  page.setDefaultTimeout(12000);
  page.on('pageerror', error => errors.push(role + ': ' + error.message));
  await page.route('**/*', route => route.request().url().startsWith(base + '/')
    ? route.continue() : route.abort());
  await page.goto(base + '/admin/login.php');
  await page.locator('#email').fill(fixture[role]);
  await page.locator('#password').fill(fixture.password);
  await page.getByRole('button', { name: 'Login', exact: true }).click();
  await page.waitForURL(role === 'manager' ? '**/staff_home.php' : '**/staff_home.php');
  return page;
}

async function checkWidth(page) {
  const overflow = await page.evaluate(() => {
    if (document.documentElement.scrollWidth <= innerWidth) return null;
    return [...document.querySelectorAll('body *')].map(element => {
      const rect = element.getBoundingClientRect();
      return { tag: element.tagName, className: String(element.className || ''),
        text: (element.innerText || '').slice(0, 70), right: Math.round(rect.right),
        width: Math.round(rect.width) };
    }).filter(item => item.right > innerWidth + 1).slice(0, 12);
  });
  assert.equal(overflow, null, 'Horizontal overflow at ' + page.url() + ': ' + JSON.stringify(overflow));
}

async function screenshot(page, name) {
  await checkWidth(page);
  await page.screenshot({ path: screenshots + '/' + name, fullPage: false });
}

try {
  const manager = await login('manager');
  await manager.goto(base + '/admin/deliveries.php');
  await manager.getByRole('heading', { name: 'Assign a customer delivery' }).waitFor();
  await manager.locator('[name=ticket_id]').fill(String(fixture.ticket_id));
  await manager.locator('[name=courier_id]').selectOption(String(fixture.courier_id));
  await manager.locator('[name=address]').fill('12 Test Road, Sogod');
  await manager.locator('[name=recipient]').fill('Browser Test Recipient');
  await manager.locator('[name=phone]').fill('09171234567');
  await manager.locator('[name=delivery_note]').fill('Call on arrival. Keep device upright.');
  await manager.locator('input[type=checkbox]').first().check();
  await screenshot(manager, '01-manager-assignment-review-1440.png');
  await manager.getByRole('button', { name: 'Assign delivery run' }).click();
  await manager.getByRole('status').getByText('Delivery run assigned', { exact: false }).waitFor();
  await manager.locator('#rt-drawer-body').waitFor({ state: 'attached' });
  const openLink = manager.getByRole('link', { name: 'Open manifest' }).first();
  const href = await openLink.getAttribute('href');
  const runId = Number(new URL(href, base).searchParams.get('run_id'));
  assert(runId > 0, 'Manager assignment did not create a delivery run.');
  await openLink.click();
  const destination = manager.locator('dd').filter({ hasText: '12 Test Road, Sogod' });
  await destination.waitFor();
  await destination.scrollIntoViewIfNeeded();
  await screenshot(manager, '02-manager-private-manifest-1440.png');
  const managerCsrf = await manager.locator('#run-delivery-map').getAttribute('data-csrf-token');
  assert(managerCsrf, 'Manager delivery page must render a CSRF token for the map session.');
  assert.equal((await manager.request.get(base + '/api/all_courier_locations.php')).status(), 200,
    'Branch Manager should see active courier locations in assigned branches.');
  assert.equal((await manager.request.get(base + '/api/get_location.php?ticket_id=' + fixture.ticket_id)).status(), 200,
    'Branch Manager should view a location for an assigned-branch ticket.');
  assert.equal((await manager.request.post(base + '/api/courier_location.php', { data: {
    csrf_token: managerCsrf, ticket_id: fixture.ticket_id, run_id: runId, lat: 10.3869, lng: 124.9830,
  }})).status(), 403, 'Branch Manager must not spoof a Courier GPS pin.');
  const reassign = manager.locator('form').filter({
    has: manager.locator('input[name=action][value=reassign]')
  });
  await reassign.scrollIntoViewIfNeeded();
  await screenshot(manager, '12-manager-courier-reassignment-1440.png');
  // The reassignment form is a child of a native <details> disclosure;
  // the summary is its sibling, not a child of the form.
  const reassignDisclosure = manager.locator('details').filter({ has: reassign });
  await reassignDisclosure.locator('summary').click();
  await reassign.locator('[name=courier_id]').waitFor({ state: 'visible' });
  await reassign.locator('[name=courier_id]').selectOption(String(fixture.other_courier_id));
  await reassign.getByRole('button', { name: 'Reassign before dispatch' }).click();
  await manager.getByRole('status').getByText('Courier assignment updated', { exact: false }).waitFor();
  await manager.locator('#rt-drawer-body dd').filter({ hasText: 'Other Courier' }).waitFor();

  const previousCourier = await login('courier', 360);
  await previousCourier.goto(base + '/admin/deliveries.php');
  await previousCourier.getByText('No customer delivery runs are assigned yet.').waitFor();
  await previousCourier.context().close();

  const courier = await login('other_courier', 360);
  await courier.goto(base + '/admin/deliveries.php');
  await courier.getByRole('heading', { name: 'My assigned delivery runs' }).waitFor();
  await courier.locator('#rt-drawer-body').waitFor({ state: 'attached' });
  await courier.getByRole('link', { name: 'Open manifest' }).click();
  const courierDestination = courier.locator('dd').filter({ hasText: '12 Test Road, Sogod' });
  await courierDestination.waitFor();
  await courierDestination.scrollIntoViewIfNeeded();
  await screenshot(courier, '03-courier-manifest-360.png');
  await courier.getByRole('button', { name: 'Dispatch run' }).click();
  await courier.getByRole('status').getByText('Delivery run dispatched', { exact: false }).waitFor();
  await courier.locator('#rt-drawer-close').click();
  await courier.locator('#rt-main').getByRole('link', { name: 'Open manifest' }).click();
  const courierCsrf = await courier.locator('#run-delivery-map').getAttribute('data-csrf-token');
  assert(courierCsrf, 'Courier delivery page must render its CSRF token.');
  const locationPayload = { ticket_id: fixture.ticket_id, run_id: runId, lat: 10.3869, lng: 124.9830, accuracy: 5 };
  assert.equal((await courier.request.get(base + '/api/all_courier_locations.php')).status(), 403,
    'Courier must not enumerate branch-wide courier locations.');
  assert.equal((await courier.request.get(base + '/api/get_location.php?ticket_id=' + fixture.ticket_id)).status(), 200,
    'Assigned Courier should view their own delivery location.');
  assert.equal((await courier.request.post(base + '/api/courier_location.php', { data: locationPayload })).status(), 403,
    'Courier GPS updates must reject missing CSRF tokens.');
  assert.equal((await courier.request.post(base + '/api/courier_location.php', { data: { ...locationPayload, csrf_token: courierCsrf } })).status(), 200,
    'Assigned Courier with a valid CSRF token should be able to post a location pin.');
  const attempt = courier.locator('form').filter({ has: courier.locator('input[name=action][value=attempt]') });
  await attempt.locator('[name=outcome]').selectOption('DELIVERED');
  await attempt.locator('[name=recipient]').fill('Browser Test Recipient');
  await attempt.locator('[name=relationship]').selectOption('CUSTOMER');
  await attempt.locator('[name=condition_confirmed]').check();
  await attempt.locator('[name=cash_received]').fill(fixture.amount);
  const validAttemptPayload = await attempt.evaluate(form => Object.fromEntries(new FormData(form).entries()));
  const mismatchResponse = await courier.context().request.post(
    base + '/admin/deliveries.php?run_id=' + runId,
    { form: { ...validAttemptPayload, recipient: 'Different Browser Recipient' } },
  );
  const mismatchBody = await mismatchResponse.text();
  assert.equal(mismatchResponse.status(), 200, 'Recipient mismatch must be handled by the protected HTTP route.');
  assert.match(mismatchBody, /does not match the named delivery recipient/i,
    'HTTP delivery endpoint must reject a customer name that differs from the dispatch recipient.');
  await screenshot(courier, '04-courier-cod-confirmation-360.png');
  await attempt.getByRole('button', { name: 'Save delivery attempt' }).click();
  await courier.getByRole('status').getByText('COD collected', { exact: false }).waitFor();
  const replayResponse = await courier.context().request.post(
    base + '/admin/deliveries.php?run_id=' + runId,
    { form: validAttemptPayload },
  );
  const replayBody = await replayResponse.text();
  assert.equal(replayResponse.status(), 200, 'Replayed handover must be safely refused by the HTTP route.');
  assert.match(replayBody, /not currently assigned to your active delivery queue/i,
    'Completed delivery must reject a replayed COD handover request.');
  await screenshot(courier, '05-courier-delivered-360.png');
  await courier.context().close();

  const cashier = await login('cashier', 360);
  await cashier.goto(base + '/admin/deliveries.php');
  await cashier.getByRole('heading', { name: 'Courier cash remittances' }).waitFor();
  assert.equal((await cashier.request.get(base + '/api/get_location.php?ticket_id=' + fixture.ticket_id)).status(), 403,
    'Front Desk must not read private courier GPS locations.');
  const receive = cashier.locator('form').filter({ has: cashier.locator('input[name=action][value=remit]') });
  await receive.locator('[name=counted_amount]').fill('124.00');
  await receive.locator('[name=variance_reason]').fill('PHP 1.00 shortage identified during physical cash count.');
  for (const label of ['Run / ticket', 'Courier', 'Expected', 'Counted', 'Status', 'Action']) {
    const field = cashier.locator('.delivery-remittance-table td[data-label="' + label + '"]');
    await field.waitFor();
    assert.equal(await field.isVisible(), true, 'Mobile remittance field is not visible: ' + label);
    assert.ok((await field.innerText()).trim().length > 0, 'Mobile remittance field is empty: ' + label);
  }
  await screenshot(cashier, '06-cashier-remittance-count-360.png');
  const receiveButton = receive.getByRole('button', { name: 'Receive cash' });
  // Force an immediate scroll so the assertion measures the final mobile position,
  // not an intermediate frame of the workspace's smooth-scroll animation.
  await receiveButton.evaluate(button => button.scrollIntoView({ block: 'center', behavior: 'instant' }));
  await cashier.waitForFunction(() => {
    const button = [...document.querySelectorAll('button')].find(item => item.textContent.trim() === 'Receive cash');
    const dock = document.querySelector('.rt-dock');
    return button && dock && button.getBoundingClientRect().bottom <= dock.getBoundingClientRect().top;
  });
  const actionPosition = await receiveButton.evaluate(button => {
    const rect = button.getBoundingClientRect();
    const dock = document.querySelector('.rt-dock');
    const dockTop = dock ? dock.getBoundingClientRect().top : innerHeight;
    return { bottom: Math.round(rect.bottom), dockTop: Math.round(dockTop), visible: rect.bottom <= dockTop };
  });
  assert.equal(actionPosition.visible, true,
    'Cashier remittance action is hidden behind the mobile dock: ' + JSON.stringify(actionPosition));
  await screenshot(cashier, '06b-cashier-remittance-action-360.png');
  await receiveButton.click();
  await cashier.getByRole('status').getByText('Courier cash counted', { exact: false }).waitFor();
  await screenshot(cashier, '07-cashier-remittance-received-360.png');
  await cashier.context().close();

  await manager.goto(base + '/admin/deliveries.php');
  const review = manager.locator('form').filter({
    has: manager.locator('input[name=action][value=review-remittance]')
  });
  await review.locator('[name=review_note]').fill('Counted cash matches the courier collection and receipt.');
  await screenshot(manager, '08-manager-remittance-review-1440.png');
  await review.getByRole('button', { name: 'Review remittance' }).click();
  await manager.getByRole('status').getByText('remittance review recorded', { exact: false }).waitFor();
  await screenshot(manager, '09-manager-remittance-reviewed-1440.png');
  const resolve = manager.locator('form').filter({
    has: manager.locator('input[name=action][value=resolve-remittance]')
  });
  await resolve.locator('[name=decision]').selectOption('REPAYMENT_CONFIRMED');
  await resolve.locator('[name=decision_note]').fill(
    'Courier returned the missing PHP 1.00; manager physically verified the cash.'
  );
  await screenshot(manager, '09b-manager-shortage-decision-1440.png');
  await resolve.getByRole('button', { name: 'Record decision' }).click();
  await manager.getByRole('status').getByText('discrepancy decision recorded', { exact: false }).waitFor();
  await screenshot(manager, '09c-manager-shortage-resolved-1440.png');

  await manager.setViewportSize({ width: 360, height: 780 });
  await manager.goto(base + '/admin/deliveries.php');
  await checkWidth(manager);
  await manager.screenshot({ path: screenshots + '/10-manager-mobile-360.png', fullPage: false });

  const customerContext = await browser.newContext({ reducedMotion: 'reduce' });
  const customer = await customerContext.newPage();
  await customer.setViewportSize({ width: 390, height: 844 });
  customer.setDefaultTimeout(12000);
  customer.on('pageerror', error => errors.push('customer: ' + error.message));
  await customer.route('**/*', route => route.request().url().startsWith(base + '/')
    ? route.continue() : route.abort());
  await customer.goto(base + '/track.php');
  await customer.locator('#tracking-code').fill(fixture.ticket_code);
  await customer.locator('#portal-pin').fill(fixture.portal_pin);
  await customer.getByRole('button', { name: 'View repair' }).click();
  await customer.getByRole('heading', { name: 'Your repair, clearly recorded.' }).waitFor();
  await customer.getByRole('heading', { name: 'Delivery progress' }).waitFor();
  await customer.getByText('Delivered', { exact: true }).waitFor();
  const customerText = await customer.locator('main').innerText();
  assert.equal(customerText.includes('Private delivery address'), false, 'Customer portal exposed delivery address.');
  assert.equal(customerText.includes('09170000000'), false, 'Customer portal exposed recipient phone.');
  await checkWidth(customer);
  await customer.locator('.public-delivery-progress').screenshot({
    path: screenshots + '/11-customer-delivery-tracking-390.png'
  });

  assert.deepEqual(errors, [], 'Browser JavaScript errors: ' + errors.join('; '));
  console.log('PASS: manager assignment/reassignment, courier access revocation, dispatch/COD, cashier receipt, manager review and customer tracking.');
} finally {
  await browser.close();
}
