import assert from 'node:assert/strict';
import fs from 'node:fs';
import { chromium } from 'playwright-core';

const origin = process.env.REPAIRTRACK_TEST_URL;
const screenshotDir = process.env.RUNNER_TEMP + '/repairtrack-admin-audit-history';
fs.mkdirSync(screenshotDir, { recursive: true });
const browser = await chromium.launch({
  executablePath: process.env.CHROME_PATH || process.cwd() + '/qa/chromium',
  args: ['--no-sandbox'],
  env: { ...process.env, LD_LIBRARY_PATH: process.cwd() + '/qa' },
});

try {
  const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
  await context.route('**/*', route =>
    route.request().url().startsWith(origin) ? route.continue() : route.abort()
  );
  const page = await context.newPage();
  await page.goto(origin + '/admin/login.php');
  await page.locator('#email').fill('admin@example.test');
  await page.locator('#password').fill('DemoRepair2026!');
  await page.getByRole('button', { name: 'Login', exact: true }).click();
  await page.waitForURL('**/admin/dashboard.php');

  await page.goto(origin + '/admin/audit-history.php');
  await page.getByRole('heading', { name: 'Audit history' }).waitFor();
  const rows = page.locator('.activity-list li');
  assert((await rows.count()) > 0, 'Assigned admin should see supported audit entries.');
  assert.equal(await page.getByText('Synthetic scenario, not a real service record.', { exact: true }).count(), 0,
    'Private audit reason text must not be exposed.');
  await page.screenshot({ path: screenshotDir + '/01-audit-history-desktop-1440.png', fullPage: true });

  await page.getByLabel('Search', { exact: true }).fill('DEMO_SEEDED');
  await page.getByRole('button', { name: 'Apply filters' }).click();
  await page.getByText('Demo seeded', { exact: false }).first().waitFor();
  await page.screenshot({ path: screenshotDir + '/02-audit-history-search-1440.png', fullPage: true });

  await page.goto(origin + '/admin/audit-history.php?category=branches');
  await page.getByRole('combobox', { name: 'Event area' }).waitFor();
  await page.screenshot({ path: screenshotDir + '/03-audit-history-branch-filter-1440.png', fullPage: true });

  await page.goto(origin + '/admin/audit-history.php?category=inventory');
  await page.getByRole('combobox', { name: 'Event area' }).waitFor();
  assert.equal(await page.locator('select[name="category"]').inputValue(), 'inventory');
  await page.screenshot({ path: screenshotDir + '/04-audit-history-inventory-filter-1440.png', fullPage: true });

  await page.goto(origin + '/admin/audit-history.php?category=billing');
  await page.getByRole('combobox', { name: 'Event area' }).waitFor();
  assert.equal(await page.locator('select[name="category"]').inputValue(), 'billing');
  await page.getByText('Bill · DEMO-BILL-0001', { exact: true }).waitFor();
  await page.screenshot({ path: screenshotDir + '/05-audit-history-billing-filter-1440.png', fullPage: true });

  await page.goto(origin + '/admin/audit-history.php?category=requests');
  await page.getByRole('combobox', { name: 'Event area' }).waitFor();
  assert.equal(await page.locator('select[name="category"]').inputValue(), 'requests');
  const customerRequestRow = page.locator('.activity-list li').filter({ hasText: 'Customer service request' }).first();
  await page.getByLabel('Search', { exact: true }).fill('CUSTOMER_THREAD_CREATED');
  await page.getByRole('button', { name: 'Apply filters' }).click();
  await customerRequestRow.waitFor();

  // Search the action code explicitly so the assertion does not depend on
  // page ordering when the seeded database contains many request events.
  await page.getByLabel('Search', { exact: true }).fill('PART_REQUEST_CREATED');
  await page.getByRole('button', { name: 'Apply filters' }).click();
  const technicianRequestRow = page.locator('.activity-list li')
    .filter({ hasText: 'Technician part request' }).first();
  await technicianRequestRow.waitFor();
  await page.screenshot({ path: screenshotDir + '/06-audit-history-requests-filter-1440.png', fullPage: true });

  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto(origin + '/admin/audit-history.php');
  await page.getByRole('heading', { name: 'Audit history' }).waitFor();
  const overflow = await page.evaluate(() => ({
    viewport: innerWidth,
    document: document.documentElement.scrollWidth,
    offenders: [...document.querySelectorAll('body *')]
      .map(element => {
        const rect = element.getBoundingClientRect();
        return { tag: element.tagName, id: element.id, className: String(element.className || ''),
          left: Math.round(rect.left), right: Math.round(rect.right),
          width: Math.round(rect.width), scrollWidth: element.scrollWidth,
          text: (element.innerText || '').slice(0, 70) };
      })
      .filter(item => item.right > innerWidth + 1 || item.left < -1)
      .slice(0, 12)
  }));
  await page.screenshot({ path: screenshotDir + '/07-audit-history-mobile-390.png', fullPage: true });
  assert(overflow.document <= overflow.viewport,
    'Audit history mobile overflow: ' + JSON.stringify(overflow));

  await context.close();
  const viewerContext = await browser.newContext({ viewport: { width: 390, height: 844 } });
  await viewerContext.route('**/*', route =>
    route.request().url().startsWith(origin) ? route.continue() : route.abort()
  );
  const viewer = await viewerContext.newPage();
  await viewer.goto(origin + '/admin/login.php');
  await viewer.locator('#email').fill('demo.user6@example.test');
  await viewer.locator('#password').fill('DemoRepair2026!');
  await viewer.getByRole('button', { name: 'Login', exact: true }).click();
  await viewer.waitForURL('**/staff_home.php');
  const denied = await viewer.goto(origin + '/admin/audit-history.php');
  assert.equal(denied.status(), 403, 'Viewer must not access administrator audit history.');
  await viewerContext.close();
  console.log('PASS: admin audit history search, branch, billing, requests and inventory filters, private-data omission, mobile layout and viewer denial.');
} finally {
  await browser.close();
}
