import assert from 'node:assert/strict';
import fs from 'node:fs';
import { chromium } from 'playwright-core';

const base = process.env.REPAIRTRACK_TEST_URL;
const fixture = JSON.parse(fs.readFileSync(process.env.REPORT_FIXTURE, 'utf8'));
const output = process.env.REPORT_SCREENSHOT_DIR;
fs.mkdirSync(output, { recursive: true });
const browser = await chromium.launch({ channel: 'chrome' });

async function assertText(locator, text) {
  assert((await locator.innerText()).includes(text), 'Missing report content: ' + text);
}
async function capture(width, height, name) {
  const page = await browser.newPage({ viewport: { width, height }, deviceScaleFactor: 1 });
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  await page.route('**/*', route =>
    route.request().url().startsWith(base + '/') ? route.continue() : route.abort()
  );
  await page.goto(base + '/admin/login.php');
  await page.getByLabel('Email', { exact: true }).fill(fixture.emails.admin);
  await page.locator('#password').fill(fixture.password);
  await page.getByRole('button', { name: 'Login', exact: true }).click();
  await page.waitForURL('**/dashboard.php');
  await page.goto(base + '/admin/reports.php?days=7&branch=' + fixture.branches.market);
  await page.getByRole('heading', { name: 'Reported problems and service demand' }).waitFor();
  const demand = page.locator('[aria-labelledby="demand-heading"]');
  for (const label of ['Reported problems', 'Will not charge', 'Overheating',
    'Visible damage', 'Cracked screen', 'Damaged port', 'Customer upgrade demand',
    'Upgrade requests', 'Customization requests', 'Requested areas', 'Storage / SSD']) {
    await assertText(demand, label);
  }
  assert.equal(await demand.getByText('Larger SSD', { exact: true }).count(), 0,
    'Free-text request subjects are not presented as controlled category totals');
  assert.equal(errors.length, 0, 'No browser runtime errors: ' + errors.join('; '));
  assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
    'Report layout must not overflow horizontally');
  await page.screenshot({ path: output + '/' + name, fullPage: true });
  await page.close();
}
try {
  await capture(1440, 1000, 'demand-report-admin-1440.png');
  await capture(390, 844, 'demand-report-admin-mobile-390.png');
  console.log('Passed demand report desktop/mobile browser checks and screenshots.');
} finally {
  await browser.close();
}
