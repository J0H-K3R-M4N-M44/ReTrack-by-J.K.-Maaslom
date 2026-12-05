import assert from 'node:assert/strict';
import fs from 'node:fs';
import { chromium } from 'playwright-core';

const origin = process.env.REPAIRTRACK_TEST_URL;
const site = process.env.REPAIRTRACK_TEST_SITE;
assert(origin && ['localhost', '127.0.0.1'].includes(new URL(origin).hostname));
const fixture = JSON.parse(fs.readFileSync(site + '/tests/console-fixture.json', 'utf8'));
const screenshotDir = process.env.RUNNER_TEMP + '/repair-part-request-dialogues';
fs.mkdirSync(screenshotDir, { recursive: true });
const browser = await chromium.launch({
  executablePath: process.env.CHROME_PATH || process.cwd() + '/qa/chromium',
  args: ['--no-sandbox'],
  env: { ...process.env, LD_LIBRARY_PATH: process.cwd() + '/qa' },
});
try {
  const startRole = async (email) => {
    const context = await browser.newContext({ viewport: { width: 390, height: 844 } });
    await context.route('**/*', (route) =>
      route.request().url().startsWith(origin) ? route.continue() : route.abort()
    );
    const page = await context.newPage();
    await page.goto(origin + '/admin/login.php');
    await page.locator('#email').fill(email);
    await page.locator('#password').fill('ConsoleDemo2026!');
    await page.getByRole('button', { name: 'Login', exact: true }).click();
    await page.waitForURL('**/staff_home.php');
    return { page, context };
  };
  const tech = await startRole('technician.console@example.test');
  const label = 'Browser fan ' + Math.random().toString(16).slice(2, 10);
  await tech.page.goto(origin + '/admin/part_requests.php?device_id=' + fixture.device);
  await tech.page.getByRole('heading', { name: 'Request a part for this repair' }).waitFor();
  await tech.page.getByText('No requests in this view.').waitFor();
  await tech.page.screenshot({ path: screenshotDir + '/01-technician-request-empty-390.png' });
  await tech.page.screenshot({ path: screenshotDir + '/01-technician-request-form-390.png' });
  const bad = await tech.page.request.post(origin + '/admin/part_requests.php', {
    form: { csrf_token: 'invalid', intent: 'review' },
  });
  assert.equal(bad.status(), 403);
  await tech.page.locator('[name=part_description]').fill(label);
  await tech.page.locator('[name=quantity]').fill('1');
  await tech.page.locator('[name=reason]').fill('Required to replace a failed cooling component.');
  await tech.page.getByRole('button', { name: 'Review request' }).click();
  await tech.page.getByRole('heading', { name: 'Review part request' }).waitFor();
  await tech.page.screenshot({ path: screenshotDir + '/02-technician-request-review-390.png' });
  await tech.page.getByRole('button', { name: 'Submit internal request' }).click();
  await tech.page.getByRole('status').waitFor();
  await tech.page.getByRole('row').filter({ hasText: label }).waitFor();
  await tech.page.screenshot({ path: screenshotDir + '/03-technician-request-submitted-390.png' });
  for (const width of [1440, 768, 390, 320]) {
    await tech.page.setViewportSize({ width, height: 844 });
    assert(await tech.page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
      'Parts request page overflow at ' + width);
  }
  const manager = await startRole('manager.console@example.test');
  await manager.page.goto(origin + '/admin/part_requests.php');
  await manager.page.getByRole('row').filter({ hasText: label })
    .getByRole('link', { name: /Open request/ }).click();
  await manager.page.getByRole('heading', { name: /Request #/ }).waitFor();
  await manager.page.screenshot({ path: screenshotDir + '/04-manager-request-details-390.png' });
  await manager.page.getByRole('button', { name: 'Review decision' }).click();
  await manager.page.screenshot({ path: screenshotDir + '/05-manager-decision-review-390.png' });
  await manager.page.getByRole('button', { name: 'Record decision' }).click();
  await manager.page.getByRole('status').waitFor();
  await manager.page.screenshot({ path: screenshotDir + '/06-manager-decision-recorded-390.png' });
  await manager.page.getByRole('row').filter({ hasText: label })
    .getByText('ACKNOWLEDGED').waitFor();

  // Re-check the populated six-column table at phone widths, including its
  // rightmost action. The table may scroll inside its labelled wrapper; the
  // page itself must not overflow and the action must remain keyboard reachable.
  const managerTable = manager.page.locator('.staff-table-wrap').filter({
    has: manager.page.locator('.staff-table tr').filter({ hasText: label })
  });
  const populatedRow = managerTable.locator('tbody tr').filter({ hasText: label });
  assert.equal(await populatedRow.locator('td').count(), 6);
  for (const width of [320, 390]) {
    await manager.page.setViewportSize({ width, height: 844 });
    assert(await manager.page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
      'Populated part-request page overflow at ' + width);
    const geometry = await managerTable.evaluate(element => ({
      clientWidth: element.clientWidth,
      scrollWidth: element.scrollWidth,
      overflowX: getComputedStyle(element).overflowX,
    }));
    assert.equal(geometry.overflowX, 'auto',
      'Part-request narrow table must keep an explicit scrollable region.');
    assert(geometry.scrollWidth > geometry.clientWidth,
      'Populated six-column table should expose its horizontal scroll requirement.');
    const action = populatedRow.getByRole('link', { name: /Open request/ });
    await action.focus();
    const actionBounds = await action.evaluate(element => {
      const rect = element.getBoundingClientRect();
      const parent = element.closest('.staff-table-wrap').getBoundingClientRect();
      return { left: Math.round(rect.left), right: Math.round(rect.right),
        parentLeft: Math.round(parent.left), parentRight: Math.round(parent.right),
        focused: document.activeElement === element };
    });
    assert(actionBounds.focused && actionBounds.left >= actionBounds.parentLeft - 1 &&
      actionBounds.right <= actionBounds.parentRight + 1,
      'Keyboard-focused rightmost action must be brought into the scroll viewport.');
    await manager.page.screenshot({ path: screenshotDir + '/07-manager-populated-list-' + width + '.png', fullPage: true });
    console.log('PHASE3_PART_REQUEST_POPULATED ' + JSON.stringify({ width, geometry, actionBounds }));
  }
  const viewer = await startRole('viewer.console@example.test');
  const unauthorized = await viewer.page.goto(origin + '/admin/part_requests.php');
  assert.equal(unauthorized.status(), 403);
  await viewer.context.close();
  await manager.context.close();
  await tech.context.close();
  console.log('PASS: technician creates internal part request, manager acknowledges, viewer denied, CSRF/mobile.');
} finally {
  await browser.close();
}
