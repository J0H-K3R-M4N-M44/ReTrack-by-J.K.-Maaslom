import assert from 'node:assert/strict';
import fs from 'node:fs';
import { chromium } from 'playwright-core';
const url = process.env.REPAIRTRACK_TEST_URL;
const site = process.env.REPAIRTRACK_TEST_SITE;
const governanceFixturePath = process.env.STAFF_GOVERNANCE_FIXTURE;
assert(governanceFixturePath, 'STAFF_GOVERNANCE_FIXTURE is required');
const governanceFixture = JSON.parse(fs.readFileSync(governanceFixturePath, 'utf8'));
assert(url && ['localhost', '127.0.0.1'].includes(new URL(url).hostname));
const browser = await chromium.launch({
  executablePath: process.env.CHROME_PATH || process.cwd() + '/qa/chromium',
  args: ['--no-sandbox'],
  env: { ...process.env, LD_LIBRARY_PATH: process.cwd() + '/qa' },
});
async function pageFor(options = {}) {
  const context = await browser.newContext({ reducedMotion: 'reduce', ...options });
  await context.route('**/*', (r) =>
    r.request().url().startsWith(url) ? r.continue() : r.abort()
  );
  return context.newPage();
}
async function login(page, email, password) {
  await page.goto(url + '/admin/login.php');
  await page.locator('[name=email]').fill(email);
  await page.locator('[name=password]').fill(password);
  await page.getByRole('button', { name: 'Login', exact: true }).click();
}
try {
  // Exercise direct unauthenticated access rather than relying on hidden navigation.
  const anonymous = await pageFor();
  const protectedAdminRoutes = [
    'acquisition_costs.php','activity.php','audit-history.php','branches.php',
    'cash-exceptions.php','cash.php','customer-interactions.php','dashboard.php',
    'deliveries.php','device.php','intake_create.php','intake_evidence.php?ticket=1&kind=photo',
    'intake_issue.php','inventory.php','learning.php','locations.php','mail_outbox.php',
    'part_requests.php','parts_transfers.php','quote.php','reports.php','staff.php',
    'staff_home.php','stock_evidence.php?id=1','stocktaking.php','ticket.php?id=1','transfers.php',
  ];
  for (const route of protectedAdminRoutes) {
    const response = await anonymous.request.get(url + '/admin/' + route, { maxRedirects: 0 });
    assert.equal(response.status(), 302,
      'Unauthenticated direct GET must redirect to sign-in: ' + route + ' (got ' + response.status() + ')');
  }
  assert.equal((await anonymous.request.get(url + '/admin/logout.php', { maxRedirects: 0 })).status(), 405,
    'Logout must reject GET.');
  const protectedMutationRoutes = [
    'acquisition_costs.php','activity.php','branches.php','cash-exceptions.php','cash.php',
    'customer-interactions.php','deliveries.php','device.php','intake_create.php','intake_issue.php',
    'inventory.php','locations.php','part_requests.php','parts_transfers.php','quote.php',
    'staff.php','stocktaking.php','ticket.php','transfers.php',
  ];
  for (const route of protectedMutationRoutes) {
    const response = await anonymous.request.post(url + '/admin/' + route, { form: {}, maxRedirects: 0 });
    assert.equal(response.status(), 302,
      'Unauthenticated direct POST must redirect to sign-in before processing: ' + route +
      ' (got ' + response.status() + ')');
  }
  assert.equal((await anonymous.request.post(url + '/admin/logout.php', { form: {} })).status(), 403,
    'Logout POST must require a valid session CSRF token.');
  assert.equal((await anonymous.request.get(url + '/api/all_courier_locations.php')).status(), 403,
    'Unauthenticated API reads must be denied.');
  assert.equal((await anonymous.request.get(url + '/api/get_location.php?ticket_id=1')).status(), 403,
    'Unauthenticated delivery location reads must be denied.');
  assert.equal((await anonymous.request.post(url + '/api/courier_location.php', { data: {} })).status(), 403,
    'Unauthenticated courier location writes must be denied.');
  assert.equal((await anonymous.request.post(url + '/api/cache_viewport_tiles.php', { data: {} })).status(), 403,
    'Unauthenticated tile-cache writes must be denied.');
  await anonymous.close();

  const page = await pageFor({ javaScriptEnabled: false });
  await login(page, 'admin@example.test', 'DemoRepair2026!');
  await page.waitForURL('**/dashboard.php');

  // Super Admin's actual outbox view: exercise whichever disposable state the
  // fixture produced (empty or populated) without expanding private email bodies.
  await page.goto(url + '/admin/mail_outbox.php');
  await page.getByRole('heading', { name: 'Email outbox' }).waitFor();
  const outboxMessages = page.locator('article.console-event');
  const outboxCount = await outboxMessages.count();
  const emptyOutbox = page.getByText('No emails have been queued or sent yet.');
  assert(outboxCount > 0 || await emptyOutbox.isVisible(),
    'Outbox must show either its empty state or populated messages.');
  if (outboxCount > 0) {
    assert(await outboxMessages.first().locator('summary').isVisible(),
      'Populated outbox message must expose a keyboard-reachable content disclosure.');
    await outboxMessages.first().locator('summary').focus();
    assert.equal(await outboxMessages.first().locator('summary').evaluate(el =>
      document.activeElement === el), true);
  }
  for (const width of [320, 390, 1440]) {
    await page.setViewportSize({ width, height: 900 });
    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
      'Mail outbox overflow at ' + width);
    if (width === 320) {
      await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));
      const dockAudit = await page.evaluate(() => {
        const content = document.querySelector('.dashboard-card:last-child');
        const dock = document.querySelector('.rt-dock');
        if (!content || !dock) return null;
        const contentRect = content.getBoundingClientRect();
        const dockRect = dock.getBoundingClientRect();
        return {
          contentBottom: Math.round(contentRect.bottom),
          dockTop: Math.round(dockRect.top),
          overlap: contentRect.bottom > dockRect.top,
        };
      });
      console.log('PHASE3_MAIL_OUTBOX_DOCK ' + JSON.stringify(dockAudit));
      await page.evaluate(() => window.scrollTo(0, 0));
      await page.screenshot({ path: site + '/staff-mail-outbox-mobile.png', fullPage: true });
    }
  }
  console.log('PHASE3_MAIL_OUTBOX ' + JSON.stringify({
    count: outboxCount, empty: outboxCount === 0, disclosureFocused: outboxCount > 0,
  }));
  await page.setViewportSize({ width: 1440, height: 1000 });
  await page.screenshot({ path: site + '/staff-mail-outbox-desktop.png', fullPage: true });

  // The staff assignment interaction needs JavaScript enabled; keep it separate
  // from the no-JS mail-outbox rendering check above.
  const assignmentPage = await pageFor();
  await login(assignmentPage, 'admin@example.test', 'DemoRepair2026!');
  await assignmentPage.waitForURL('**/dashboard.php');
  await assignmentPage.goto(url + '/admin/staff.php');
  const assignmentBoxes = assignmentPage.locator('[name="branches[]"]');
  if (await assignmentBoxes.count() > 1) {
    await assignmentPage.locator('#role').selectOption('BRANCH_MANAGER');
    await assignmentBoxes.nth(0).check();
    await assignmentBoxes.nth(1).check();
    assert.equal(await assignmentBoxes.nth(0).isChecked(), false,
      'Branch Manager role must remove the previously selected branch.');
    assert.equal(await assignmentBoxes.nth(1).isChecked(), true,
      'Branch Manager role must retain only the newly selected branch.');
    assert((await assignmentPage.locator('#branch-assignment-hint').textContent()).includes('one active branch'),
      'Branch Manager assignment guidance must explain its single-branch limit.');
  }
  await assignmentPage.context().close();

  await page.goto(url + '/admin/dashboard.php');
  await page.getByRole('link', { name: 'Staff accounts', exact: true }).first().click();
  await page.getByRole('button', { name: 'Review staff details' }).click();
  assert(await page.locator('[role=alert]').isVisible());
  await page.locator('#full_name').fill('Browser Staff');
  await page.locator('#email').fill('browser.staff@example.test');
  await page.locator('#role').selectOption('TECHNICIAN');
  await page.locator('[name="branches[]"]').first().check();
  await page.locator('[name=default_branch]').first().check();
  await page.setViewportSize({ width: 1440, height: 1000 });
  await page.screenshot({ path: site + '/staff-desktop.png', fullPage: true });
  await page.getByRole('button', { name: 'Review staff details' }).click();
  assert(await page.getByRole('heading', { name: 'Review staff details' }).isVisible());
  const review = await page
    .locator('form')
    .filter({ has: page.getByRole('button', { name: 'Create staff account' }) })
    .evaluate((f) => Object.fromEntries(new FormData(f)));
  await page.getByRole('button', { name: 'Create staff account' }).click();
  await page.waitForURL('**/staff.php');
  const activation = await page.locator('#activation-link').inputValue();
  const activationURL = new URL(activation, url + '/admin/staff.php').href;
  const replay = await page.request.post(url + '/admin/staff.php', {
    form: { ...review, intent: 'confirm' },
  });
  assert.equal(replay.status(), 409);
  assert.equal(
    (
      await page.request.post(url + '/admin/staff.php', { form: { csrf_token: 'invalid' } })
    ).status(),
    403
  );
  const staff = await pageFor();
  await staff.goto(activationURL);
  await staff.locator('[name=password]').fill('BrowserStaff2026!');
  await staff.locator('[name=confirm_password]').fill('BrowserStaff2026!');
  await staff.getByRole('button', { name: 'Activate account' }).click();
  assert((await staff.locator('[role=status]').textContent()).includes('account is active'));
  await login(staff, 'browser.staff@example.test', 'BrowserStaff2026!');
  await staff.waitForURL('**/staff_home.php');

  // A consumed activation token must not activate the same account twice.
  // Revisit the public token form and submit the same valid-shaped token.
  const activationReplayPage = await pageFor();
  await activationReplayPage.goto(activationURL);
  const activationToken = new URL(activationURL).searchParams.get('token');
  assert(activationToken, 'Created activation URL must contain its one-time token.');
  const replayResponsePromise = activationReplayPage.waitForResponse(response =>
    response.url().includes('/admin/activate.php') && response.request().method() === 'POST');
  await activationReplayPage.locator('[name=password]').fill('BrowserStaff2026!');
  await activationReplayPage.locator('[name=confirm_password]').fill('BrowserStaff2026!');
  await activationReplayPage.getByRole('button', { name: 'Activate account' }).click();
  const activationReplay = await replayResponsePromise;
  assert.equal(activationReplay.status(), 200);
  assert((await activationReplayPage.getByRole('alert').textContent()).includes(
    'This link is invalid, expired, or already used.'
  ), 'A replayed activation token must display its expired/used error state.');
  await activationReplayPage.setViewportSize({ width: 390, height: 844 });
  await activationReplayPage.screenshot({
    path: site + '/staff-activation-replay-390.png',
    fullPage: true,
  });
  await activationReplayPage.close();

  // A malformed/expired-looking activation link must retain a recoverable
  // error state and must never activate an account.
  const invalidActivationPage = await pageFor();
  await invalidActivationPage.goto(url + '/admin/activate.php?token=expired-phase3-token');
  await invalidActivationPage.locator('[name=password]').fill('InvalidActivation2026!');
  await invalidActivationPage.locator('[name=confirm_password]').fill('InvalidActivation2026!');
  await invalidActivationPage.getByRole('button', { name: 'Activate account' }).click();
  const invalidActivationAlert = invalidActivationPage.getByRole('alert');
  await invalidActivationAlert.waitFor();
  assert((await invalidActivationAlert.innerText()).includes(
    'This link is invalid, expired, or already used.',
  ), 'Invalid/expired activation link must display a recoverable error.');
  assert.equal(await invalidActivationPage.locator('[name=password], [name=confirm_password]').count(), 2,
    'Invalid activation must preserve the recovery form.');
  await invalidActivationPage.setViewportSize({ width: 390, height: 844 });
  await invalidActivationPage.screenshot({
    path: site + '/staff-activation-invalid-390.png',
    fullPage: true,
  });
  await invalidActivationPage.close();

  // Trigger one synthetic password-reset email after confirming the empty
  // outbox state above. Keep the email body collapsed so its one-time token is
  // never exposed in screenshots or logs.
  const resetPage = await page.context().newPage();
  await resetPage.goto(url + '/admin/forgot_password.php');
  const resetCsrf = await resetPage.locator('[name=csrf_token]').inputValue();
  const resetResponse = await resetPage.request.post(url + '/admin/forgot_password.php', {
    form: { csrf_token: resetCsrf, email: 'admin@example.test' },
  });
  assert.equal(resetResponse.status(), 200);
  assert((await resetResponse.text()).includes('has been requested'));
  await resetPage.close();

  await page.goto(url + '/admin/mail_outbox.php');
  await page.getByRole('heading', { name: 'Email outbox' }).waitFor();
  const populatedOutbox = page.locator('article.console-event');
  assert(await populatedOutbox.count() >= 1,
    'A synthetic password reset must populate the Super Admin outbox.');
  assert((await populatedOutbox.first().innerText()).includes('admin@example.test'),
    'Populated outbox must show the seeded administrator recipient.');
  const populatedDisclosure = populatedOutbox.first().locator('summary');
  await populatedDisclosure.focus();
  assert.equal(await populatedDisclosure.evaluate(el => document.activeElement === el), true);
  for (const width of [320, 390, 1440]) {
    await page.setViewportSize({ width, height: 900 });
    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
      'Populated mail outbox overflow at ' + width);
    if (width === 320) {
      await page.screenshot({ path: site + '/staff-mail-outbox-populated-mobile.png', fullPage: true });
    }
  }
  await page.setViewportSize({ width: 1440, height: 1000 });
  await page.screenshot({ path: site + '/staff-mail-outbox-populated-desktop.png', fullPage: true });
  console.log('PHASE3_MAIL_OUTBOX_POPULATED ' + JSON.stringify({
    count: await populatedOutbox.count(), recipientVisible: true, disclosureFocused: true,
  }));

  const technicianDeniedRoutes = [
    'acquisition_costs.php','audit-history.php','branches.php','cash-exceptions.php','cash.php',
    'dashboard.php','deliveries.php','intake_create.php',
    'intake_evidence.php?ticket=1&kind=photo','intake_issue.php','inventory.php','locations.php',
    'mail_outbox.php','parts_transfers.php','stock_evidence.php?id=1','stocktaking.php',
    'staff.php','ticket.php?id=1','transfers.php',
  ];
  for (const route of technicianDeniedRoutes) {
    const response = await staff.request.get(url + '/admin/' + route);
    assert([403, 404].includes(response.status()),
      'Technician direct access must be denied server-side: ' + route + ' (got ' + response.status() + ')');
  }
  // Exercise direct route authorization as each remaining operational role using
  // the isolated synthetic demo identities, not navigation visibility.
  const roleDeniedRoutes = {
    'demo.user2@example.test': [
      'dashboard.php', 'branches.php', 'mail_outbox.php',
    ],
    'demo.user3@example.test': [
      'dashboard.php', 'branches.php', 'mail_outbox.php', 'cash-exceptions.php',
      'inventory.php', 'stocktaking.php', 'parts_transfers.php',
      'acquisition_costs.php', 'staff.php',
    ],
    'demo.user5@example.test': [
      'dashboard.php', 'branches.php', 'mail_outbox.php', 'cash-exceptions.php',
      'cash.php', 'inventory.php', 'stocktaking.php', 'parts_transfers.php',
      'acquisition_costs.php', 'staff.php', 'quote.php', 'intake_create.php',
    ],
    'demo.user6@example.test': [
      'dashboard.php', 'branches.php', 'mail_outbox.php', 'cash-exceptions.php',
      'cash.php', 'inventory.php', 'stocktaking.php', 'parts_transfers.php',
      'acquisition_costs.php', 'staff.php', 'quote.php', 'intake_create.php',
      'device.php?id=1', 'ticket.php?id=1', 'reports.php',
    ],
  };
  for (const [email, routes] of Object.entries(roleDeniedRoutes)) {
    const rolePage = await pageFor();
    await login(rolePage, email, 'DemoRepair2026!');
    await rolePage.waitForURL('**/staff_home.php');
    for (const route of routes) {
      const response = await rolePage.request.get(url + '/admin/' + route);
      assert([403, 404].includes(response.status()),
        'Wrong-role direct GET must be denied for ' + email + ': ' + route +
        ' (got ' + response.status() + ')');
    }
    await rolePage.context().close();
  }

  await page.goto(url + '/admin/staff.php');
  await page.locator('#staff-search').fill('browser.staff@example.test');
  await page.getByRole('button', { name: 'Filter staff' }).click();
  await page.getByRole('link', { name: 'Manage Browser Staff' }).click();
  await page.locator('#full_name').fill('Browser Staff Updated');
  await page.getByRole('button', { name: 'Review staff details' }).click();
  await page.getByRole('button', { name: 'Save staff changes' }).click();
  await page.locator('#staff-search').fill('browser.staff@example.test');
  await page.getByRole('button', { name: 'Filter staff' }).click();
  await page.getByRole('link', { name: 'Manage Browser Staff Updated' }).click();
  await page.setViewportSize({ width: 390, height: 844 });
  await page.screenshot({ path: site + '/staff-mobile.png', fullPage: true });
  assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
  await page.screenshot({ path: site + '/staff-mobile.png', fullPage: true });
  await page.getByRole('button', { name: 'Review deactivation' }).click();
  await page.getByRole('button', { name: 'Go back', exact: true }).click();
  assert.equal(await page.locator('#full_name').inputValue(), 'Browser Staff Updated');
  await page.getByRole('button', { name: 'Review deactivation' }).click();
  await page.getByRole('button', { name: 'Deactivate account', exact: true }).click();
  await staff.goto(url + '/admin/staff_home.php');
  assert(staff.url().endsWith('/admin/login.php'));

  const manager = await pageFor();
  await login(manager, governanceFixture.manager_email, governanceFixture.manager_password);
  await manager.waitForURL('**/staff_home.php');
  await manager.getByRole('link', { name: 'Staff accounts', exact: true }).click();
  await manager.waitForURL('**/staff.php');
  assert.equal(await manager.locator('#role option[value="MANAGER"]').count(), 0,
    'Branch Manager must not be able to promote or create another Branch Manager.');
  assert.equal(await manager.locator('#role option[value="ADMIN"]').count(), 0,
    'Branch Manager must not grant Super Admin access.');
  assert.equal(await manager.locator('[name="branches[]"]').count(), 1,
    'Branch Manager may select only their assigned branch.');
  const superAdminRecord = await manager.request.get(url + '/admin/staff.php?id=1');
  assert.equal(superAdminRecord.status(), 409,
    'Branch Manager must not load or edit the Super Admin account.');
  console.log('PASS: unauthenticated direct route/API access, staff lifecycle, branch-scoped governance, role restrictions, CSRF, replay and mobile layout.');
} finally {
  await browser.close();
}
