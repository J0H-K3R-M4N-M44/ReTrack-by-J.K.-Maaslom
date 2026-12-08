import assert from 'node:assert/strict';
import { mkdirSync, readFileSync } from 'node:fs';
import { chromium } from 'playwright-core';

const base = process.env.REPAIRTRACK_TEST_URL;
const fixturePath = process.env.INTAKE_PUBLIC_FIXTURE;
const fixture = JSON.parse(readFileSync(fixturePath, 'utf8'));
const temp = process.env.RUNNER_TEMP || process.cwd();
const screenshots = temp + '/repairtrack-intake-screens';

assert(base && ['localhost', '127.0.0.1'].includes(new URL(base).hostname));
assert(fixture.managerEmail && fixture.technicianEmail && fixture.cashierEmail);
assert(fixture.ticketCode && fixture.privateCode && fixture.deviceId);
mkdirSync(screenshots, { recursive: true });

const browser = await chromium.launch(process.env.CHROME_PATH
  ? { executablePath: process.env.CHROME_PATH, args: ['--no-sandbox'] }
  : { channel: 'chrome' });

const shot = name => screenshots + '/' + name;
async function press(page, name) {
  await page.getByRole('button', { name, exact: true }).click();
}
async function captureReview(page, fileName) {
  const confirm = page.locator('form button[name="intent"][value="save"]');
  const reviewCount = await confirm.count();
  if (reviewCount !== 1) {
    await page.screenshot({ path: shot('debug-' + fileName), fullPage: true });
  }
  assert.equal(reviewCount, 1,
    'Expected one active review dialogue: ' + fileName + ' — ' +
    (await page.locator('body').innerText()).slice(-1800));
  const dialogue = confirm.locator('xpath=ancestor::*[contains(concat(" ",normalize-space(@class)," ")," payments-review ") or contains(concat(" ",normalize-space(@class)," ")," dashboard-card ")][1]');
  assert.equal(await dialogue.count(), 1,
    'Review confirmation must be inside exactly one review card: ' + fileName);
  await dialogue.scrollIntoViewIfNeeded();
  await dialogue.screenshot({ path: shot(fileName) });
}
async function checkWidth(page) {
  const width = await page.evaluate(() => ({
    viewport: innerWidth,
    document: document.documentElement.scrollWidth,
  }));
  assert(width.document <= width.viewport,
    'Horizontal overflow at ' + width.viewport + 'px on ' + page.url());
}
async function login(role, width) {
  const page = await browser.newPage({ viewport: { width, height: 900 } });
  page.setDefaultTimeout(12000);
  await page.route('**/*', route =>
    route.request().url().startsWith(base + '/') ? route.continue() : route.abort()
  );
  await page.goto(base + '/admin/login.php');
  await page.locator('[name=email]').fill(fixture[role + 'Email']);
  await page.locator('[name=password]').fill(fixture.password);
  await press(page, 'Login');
  await page.waitForURL('**/staff_home.php');
  return page;
}

const deviceUrl = base + '/admin/device.php?id=' + fixture.deviceId;
const quoteUrl = base + '/admin/quote.php?id=' + fixture.deviceId;

try {
  // Manager takes custody of the same device through the branch repair queue.
  const manager = await login('manager', 1440);
  await manager.goto(deviceUrl);
  await manager.locator('#technician').selectOption(String(fixture.technicianId));
  await press(manager, 'Review assignment');
  await manager.getByRole('button', { name: 'Confirm change', exact: true }).waitFor();
  await captureReview(manager, 'cross-role-manager-assignment-review.png');
  await press(manager, 'Confirm change');

  // Technician diagnosis is recorded before the manager prepares the estimate.
  const technician = await login('technician', 390);
  async function changeStage(status, publicMessage, fileName) {
    await technician.goto(deviceUrl);
    await technician.locator('#repair-status').selectOption(status);
    await technician.locator('#repair-note').fill('CROSS_ROLE_PRIVATE_NOTE ' + status);
    await technician.locator('#public-message').fill(publicMessage);
    await press(technician, 'Review progress');
    await technician.getByRole('button', { name: 'Confirm change', exact: true }).waitFor();
    await checkWidth(technician);
    await captureReview(technician, fileName);
    await press(technician, 'Confirm change');
    await technician.locator('#repair-status').waitFor();
  }

  await changeStage(
    'DIAGNOSING',
    'Diagnosis started. We are checking the charging fault.',
    'cross-role-technician-diagnosis-review-390.png',
  );

  // Manager prepares and shares the estimate. The customer approves it in the private portal.
  await manager.goto(quoteUrl);
  const quoteEditor = manager.locator('details.quote-editor');
  if (!(await quoteEditor.evaluate(element => element.open))) {
    await quoteEditor.locator('summary').click();
  }
  await manager.locator('[name=labor_description]').fill('Diagnosis and charging-circuit repair');
  await manager.locator('[name=labor_amount]').fill('375.00');
  await manager.locator('[name=parts_description]').fill('');
  await manager.locator('[name=parts_amount]').fill('0.00');
  await manager.locator('[name=other_description]').fill('');
  await manager.locator('[name=other_amount]').fill('0.00');
  await press(manager, 'Review draft');
  await captureReview(manager, 'cross-role-manager-estimate-draft-review.png');
  await press(manager, 'Confirm and save');

  await manager.locator('[name=confirm]').check();
  await press(manager, 'Review sharing');
  await captureReview(manager, 'cross-role-manager-estimate-sharing-review.png');
  await press(manager, 'Confirm and save');

  const customerBefore = await browser.newPage({ viewport: { width: 390, height: 900 } });
  await customerBefore.route('**/*', route =>
    route.request().url().startsWith(base + '/') ? route.continue() : route.abort()
  );
  await customerBefore.goto(base + '/track.php');
  await customerBefore.locator('#tracking-code').fill(fixture.privateCode);
  await customerBefore.locator('#portal-pin').fill(fixture.pin);
  await press(customerBefore, 'View repair');
  await customerBefore.getByRole('heading', { name: 'Your repair, clearly recorded.' }).waitFor();
  assert.equal(
    (await customerBefore.locator('.public-toolbar strong').innerText()).trim(),
    fixture.ticketCode,
    'Customer tracking opened a different ticket.',
  );
  assert((await customerBefore.locator('.public-estimate-status').innerText()).includes('Awaiting your response'));
  assert((await customerBefore.locator('.public-estimate-total').innerText()).includes('375.00'));
  assert((await customerBefore.locator('.public-estimate-items').innerText()).includes(
    'Diagnosis and charging-circuit repair',
  ), 'Customer cannot see the estimate description before approving.');
  const estimateActions = customerBefore.locator('.public-estimate-actions');
  assert.equal(await estimateActions.count(), 1, 'The customer could not respond to the current shared estimate.');
  await customerBefore.locator('.public-estimate').screenshot({
    path: shot('cross-role-customer-estimate-decision-review-390.png'),
  });
  await press(customerBefore, 'Approve estimate');
  assert((await customerBefore.locator('.public-estimate-status').innerText()).includes('Approved by you'));
  assert((await customerBefore.locator('.public-status').innerText()).includes('Diagnosing'));
  assert((await customerBefore.locator('.public-timeline').innerText()).includes('You approved the estimate.'));
  assert(!(await customerBefore.locator('body').innerText()).includes('CROSS_ROLE_PRIVATE_NOTE'));

  await manager.goto(quoteUrl);
  assert((await manager.locator('body').innerText()).includes('Approved'),
    'Manager did not see the customer portal approval.');

  // The assigned technician now advances the same device through repair and QA.
  await changeStage(
    'IN_PROGRESS',
    'Repair is in progress. We will update you after testing.',
    'cross-role-technician-repair-review-390.png',
  );
  await changeStage(
    'TESTING',
    'Repair work is complete and the device is undergoing testing.',
    'cross-role-technician-testing-review-390.png',
  );
  // Only a separate manager can approve the completed repair for pickup.
  await manager.goto(deviceUrl);
  await manager.locator('#qa-result').selectOption('PASS');
  await manager.locator('#qa-note').fill('Final quality check passed after the repair and testing stages.');
  const qaForm = manager.locator('section.dashboard-card').filter({ has: manager.locator('#qa-result') });
  await qaForm.scrollIntoViewIfNeeded();
  await qaForm.screenshot({ path: shot('cross-role-manager-qa-form-1440.png') });
  await manager.setViewportSize({ width: 390, height: 900 });
  await qaForm.scrollIntoViewIfNeeded();
  await qaForm.screenshot({ path: shot('cross-role-manager-qa-form-390.png') });
  await manager.setViewportSize({ width: 1440, height: 1000 });
  await press(manager, 'Review QA decision');
  await captureReview(manager, 'cross-role-manager-qa-review-1440.png');
  await press(manager, 'Confirm change');

  // Reuse the same authenticated customer session after technician QA.
  await customerBefore.goto(base + '/track.php');
  await customerBefore.getByRole('heading', { name: 'Your repair, clearly recorded.' }).waitFor();
  assert.equal(
    (await customerBefore.locator('.public-toolbar strong').innerText()).trim(),
    fixture.ticketCode,
    'Customer tracking opened a different ticket.',
  );
  assert((await customerBefore.locator('.public-status').innerText()).includes('Ready for pickup'));
  assert((await customerBefore.locator('.public-timeline').innerText()).includes(
    'The repair passed its final quality check and is ready for pickup.',
  ));
  assert(!(await customerBefore.locator('body').innerText()).includes('CROSS_ROLE_PRIVATE_NOTE'));
  await customerBefore.screenshot({ path: shot('cross-role-customer-ready-for-pickup-390.png'), fullPage: true });

  // Manager issues the final bill only after the same device passes QA.
  await manager.goto(deviceUrl);
  const billingLink = manager.getByRole('link', { name: 'Open billing and handover' });
  const billingTarget = new URL(await billingLink.getAttribute('href'), manager.url());
  console.log('Cross-role billing route:', billingTarget.pathname + billingTarget.search);
  await manager.goto(billingTarget.toString());
  console.log('Cross-role billing page:', manager.url(),
    'heading:', await manager.locator('h1').first().innerText().catch(() => '(missing)'),
    'alert:', await manager.locator('[role=alert]').allInnerTexts().catch(() => []));
  await manager.getByRole('heading', { name: 'Issue final bill' }).waitFor();
  await manager.locator('[name=confirm]').check();
  await press(manager, 'Review bill issuance');
  await captureReview(manager, 'cross-role-manager-final-bill-review.png');
  await press(manager, 'Issue final bill');
  await manager.getByRole('heading', { name: 'Counter action restricted' }).waitFor();
  assert((await manager.locator('.dashboard-card').filter({hasText:'Counter action restricted'}).innerText())
    .includes('Only Front Desk staff can record counter payments'),
    'Branch Manager must not collect counter cash or complete customer pickup.');

  // Cashier searches by the issued ticket code, records physical cash and closes pickup.
  const cashier = await login('cashier', 360);
  await cashier.goto(base + '/admin/staff_home.php?view=cash');
  await cashier.locator('#rt-more').click();
  await cashier.locator('#rt-search').fill('cash');
  await cashier.locator('#rt-menu nav').getByRole('link', { name: 'Cash desk' }).click();
  await cashier.locator('#queue-search').fill(fixture.ticketCode);
  await press(cashier, 'Search');
  await cashier.getByRole('heading', { name: 'Cash desk bill lookup' }).waitFor();
  await cashier.getByRole('link', { name: 'Open cash record' }).waitFor();
  await checkWidth(cashier);
  await cashier.screenshot({ path: shot('cross-role-cashier-ticket-search-360.png') });
  const openCashLink = cashier.getByRole('link', { name: 'Open cash record' });
  const cashRecordTarget = new URL(await openCashLink.getAttribute('href'), cashier.url());
  await cashier.goto(cashRecordTarget.toString());
  console.log('Cross-role cashier cash record:', cashier.url(),
    'heading:', await cashier.locator('h1').first().innerText().catch(() => '(missing)'),
    'alert:', await cashier.locator('[role=alert]').allInnerTexts().catch(() => []));
  await cashier.getByRole('heading', { name: 'Record counter cash' }).waitFor();
  assert.equal(await cashier.locator('#cash-amount').inputValue(), '375.00');
  await cashier.locator('[name=confirm]').check();
  await press(cashier, 'Review payment');
  await captureReview(cashier, 'cross-role-cashier-payment-review-360.png');
  await press(cashier, 'Confirm cash received');

  await cashier.locator('#recipient').fill('Browser Journey Customer');
  await cashier.locator('[name=condition_confirmed]').check();
  await press(cashier, 'Review handover');
  await captureReview(cashier, 'cross-role-cashier-handover-review-360.png');
  await press(cashier, 'Confirm handover and close ticket');
  await cashier.getByRole('heading', { name: 'Ticket closed' }).waitFor();

  // Re-open tracking after the handover and verify the same ticket is closed out.
  const customerAfter = await browser.newPage({ viewport: { width: 390, height: 900 } });
  await customerAfter.route('**/*', route =>
    route.request().url().startsWith(base + '/') ? route.continue() : route.abort()
  );
  await customerAfter.goto(base + '/track.php');
  await customerAfter.locator('#tracking-code').fill(fixture.privateCode);
  await customerAfter.locator('#portal-pin').fill(fixture.pin);
  await press(customerAfter, 'View repair');
  await customerAfter.getByRole('heading', { name: 'Your repair, clearly recorded.' }).waitFor();
  assert.equal(
    (await customerAfter.locator('.public-toolbar strong').innerText()).trim(),
    fixture.ticketCode,
  );
  assert((await customerAfter.locator('.public-status').innerText()).includes('Returned to customer'));
  assert((await customerAfter.locator('.public-device-card').innerText()).includes('Returned to the customer'));
  assert(!(await customerAfter.locator('body').innerText()).includes('CROSS_ROLE_PRIVATE_NOTE'));
  await customerAfter.screenshot({ path: shot('cross-role-customer-after-handover-390.png'), fullPage: true });

  await customerBefore.context().close();
  await manager.context().close();
  await technician.context().close();
  await cashier.context().close();
  await customerAfter.context().close();
  console.log('PASS: ONE browser ticket across admin intake, customer tracking, manager, technician, cashier and final customer handover.');
} finally {
  await browser.close();
}
