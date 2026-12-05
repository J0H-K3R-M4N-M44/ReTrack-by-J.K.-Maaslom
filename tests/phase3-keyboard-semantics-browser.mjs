import assert from 'node:assert/strict';
import fs from 'node:fs';
import { chromium } from 'playwright-core';

const base = process.env.REPAIRTRACK_TEST_URL;
const site = process.env.REPAIRTRACK_TEST_SITE;
assert(base && site && ['localhost', '127.0.0.1'].includes(new URL(base).hostname));
const fixture = JSON.parse(fs.readFileSync(site + '/tests/console-fixture.json', 'utf8'));
const browser = await chromium.launch({
  executablePath: process.env.CHROME_PATH || process.cwd() + '/qa/chromium',
  args: ['--no-sandbox'],
  env: { ...process.env, LD_LIBRARY_PATH: process.cwd() + '/qa' },
});

async function login(email) {
  const context = await browser.newContext({ viewport: { width: 390, height: 844 } });
  await context.route('**/*', route => route.request().url().startsWith(base)
    ? route.continue() : route.abort());
  const page = await context.newPage();
  await page.goto(base + '/admin/login.php');
  await page.locator('#email').fill(email);
  await page.locator('#password').fill('ConsoleDemo2026!');
  await page.getByRole('button', { name: 'Login', exact: true }).click();
  await page.waitForURL('**/staff_home.php');
  return { context, page };
}

async function auditNames(page, label) {
  const unnamed = await page.locator('main input:not([type=hidden]), main select, main textarea, main button, main a')
    .evaluateAll(elements => elements.filter(element => {
      if (!element.getClientRects().length) return false;
      const explicit = element.getAttribute('aria-label') ||
        element.getAttribute('aria-labelledby') ||
        element.getAttribute('title');
      const text = (element.innerText || element.value || '').trim();
      const labels = element.labels?.length || 0;
      const alt = element.getAttribute('alt');
      return !explicit && !text && !labels && !alt;
    }).map(element => ({
      tag: element.tagName.toLowerCase(),
      type: element.getAttribute('type'),
      name: element.getAttribute('name'),
      id: element.id,
      className: typeof element.className === 'string' ? element.className : '',
    })));
  assert.deepEqual(unnamed, [], label + ' has visible controls without an accessible name');
  return { visibleControls: await page.locator('main input:not([type=hidden]), main select, main textarea, main button, main a').count(), unnamed };
}

async function keyboardWalk(page, label, maxTabs = 45) {
  await page.locator('body').click({ position: { x: 2, y: 2 } }).catch(() => {});
  const visited = [];
  let previous = '';
  for (let i = 0; i < maxTabs; i++) {
    await page.keyboard.press('Tab');
    const active = await page.evaluate(() => {
      const element = document.activeElement;
      if (!element || element === document.body) return '';
      return [
        element.tagName.toLowerCase(),
        element.id ? '#' + element.id : '',
        element.getAttribute('name') ? '[name=' + element.getAttribute('name') + ']' : '',
        (element.innerText || element.getAttribute('aria-label') || '').trim().slice(0, 35),
      ].join('');
    });
    if (!active || active === previous) break;
    visited.push(active);
    previous = active;
  }
  assert(visited.length > 0, label + ' did not expose keyboard-focusable controls');
  return visited;
}

try {
  const fd = await login('intake_agent.console@example.test');
  await fd.page.goto(base + '/admin/intake_issue.php?id=' + fixture.intake_draft);
  await fd.page.getByRole('heading', { name: 'Complete intake checks' }).waitFor();
  const intakeNames = await auditNames(fd.page, 'Intake issue form');
  const intakeTabOrder = await keyboardWalk(fd.page, 'Intake issue form');
  const select = fd.page.locator('[name=location_id]');
  await select.focus();
  assert.equal(await select.evaluate(element => document.activeElement === element), true);
  await fd.page.keyboard.press('Tab');
  const afterSelect = await fd.page.evaluate(() => document.activeElement?.tagName.toLowerCase());
  assert(afterSelect && afterSelect !== 'body', 'Keyboard focus stalled after storage selector');
  await fd.context.close();

  const manager = await login('manager.console@example.test');
  await manager.page.goto(base + '/admin/quote.php?id=' + fixture.device);
  await manager.page.locator('main h1').first().waitFor();
  const quoteNames = await auditNames(manager.page, 'Quote detail');
  const summary = manager.page.locator('.quote-editor summary').first();
  if (await summary.count()) {
    await summary.focus();
    await manager.page.keyboard.press('Enter');
    assert(await summary.locator('..').evaluate(element => element.open),
      'Quote editor disclosure did not open using Enter');
    await manager.page.keyboard.press('Space');
    assert(!(await summary.locator('..').evaluate(element => element.open)),
      'Quote editor disclosure did not close using Space');
  }
  const quoteTabOrder = await keyboardWalk(manager.page, 'Quote detail');

  await manager.page.goto(base + '/admin/reports.php');
  await manager.page.getByRole('heading', { level: 1 }).waitFor();
  const reportNames = await auditNames(manager.page, 'Reports');
  const reportDisclosure = manager.page.locator('.report-status summary').first();
  if (await reportDisclosure.count()) {
    await reportDisclosure.focus();
    await manager.page.keyboard.press('Enter');
    assert(await reportDisclosure.locator('..').evaluate(element => element.open),
      'Report status disclosure did not open from keyboard');
    await manager.page.keyboard.press('Escape');
    assert(!(await reportDisclosure.locator('..').evaluate(element => element.open)),
      'Report status disclosure did not close on Escape');
  }
  const reportTabOrder = await keyboardWalk(manager.page, 'Reports');
  await manager.page.setViewportSize({ width: 320, height: 844 });
  assert(await manager.page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
    'Keyboard-tested report route overflows at 320px');
  await manager.context.close();

  console.log('PHASE3_KEYBOARD_AUDIT ' + JSON.stringify({
    intake: { ...intakeNames, tabOrder: intakeTabOrder },
    quote: { ...quoteNames, tabOrder: quoteTabOrder },
    reports: { ...reportNames, tabOrder: reportTabOrder },
    assistiveTechnology: 'Not executed in this automated browser environment; manual screen-reader review remains open.',
  }));
  console.log('PASS: keyboard traversal, disclosure operation and accessible-name checks completed; no screen-reader conformance claim.');
} finally {
  await browser.close();
}
