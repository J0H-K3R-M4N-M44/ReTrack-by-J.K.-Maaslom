import assert from 'node:assert/strict';
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { chromium } from 'playwright-core';

const base = process.env.REPAIRTRACK_TEST_URL;
const fixturePath = process.env.INTAKE_PUBLIC_FIXTURE;
const screenshots = process.env.RUNNER_TEMP + '/repairtrack-intake-screens';
assert(base && ['localhost', '127.0.0.1'].includes(new URL(base).hostname));
assert(fixturePath);
const fixture = JSON.parse(readFileSync(fixturePath, 'utf8'));
mkdirSync(screenshots, { recursive: true });

const browser = await chromium.launch(process.env.CHROME_PATH
  ? { executablePath: process.env.CHROME_PATH, args: ['--no-sandbox'] }
  : { channel: 'chrome' });

try {
  const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
  await context.route('**/*', route =>
    route.request().url().startsWith(base + '/') ? route.continue() : route.abort()
  );
  const page = await context.newPage();
  page.setDefaultTimeout(12000);

  // Continue from the ticket created by the real intake and issuance browser test.
  await page.goto(base + '/admin/login.php');
  await page.locator('[name=email]').fill('canonical.issuer@example.test');
  await page.locator('[name=password]').fill('CanonicalIssuer2026!');
  await page.getByRole('button', { name: 'Login', exact: true }).click();
  await page.waitForURL('**/staff_home.php');

  await page.goto(base + '/admin/ticket.php?id=' + fixture.id);
  assert(await page.getByRole('heading', { name: /^RT-[A-F0-9]{12}$/ }).isVisible());
  const receiptCode = (await page.locator('h1').innerText()).trim();
  await page.screenshot({
    path: screenshots + '/issued-ticket-receipt-desktop.png',
    fullPage: true,
  });

  await page.locator('[name=confirm_share]').check();
  await page.getByRole('button', { name: 'Create tracking code and PIN' }).click();
  await page.locator('#private-code').waitFor();
  const privateCode = await page.locator('#private-code').inputValue();
  assert.match(privateCode, /^[A-F0-9]{5}$/i, 'Receipt should reveal the five-character customer code');
  await page.screenshot({
    path: screenshots + '/issued-ticket-private-code-desktop.png',
    fullPage: true,
  });

  fixture.ticketCode = receiptCode;
  fixture.privateCode = privateCode;
  writeFileSync(fixturePath, JSON.stringify(fixture), { mode: 0o600 });

  // Use the code and phone-derived PIN on the public page for this same ticket.
  await page.goto(base + '/track.php');
  await page.locator('#tracking-code').fill(privateCode);
  await page.locator('#portal-pin').fill(fixture.pin);
  await page.getByRole('button', { name: 'View repair', exact: true }).click();
  await page.getByRole('heading', { name: 'Your repair, clearly recorded.' }).waitFor();
  assert((await page.locator('body').innerText()).toUpperCase().includes('RECEIVED'),
    'Customer tracking did not show the newly issued ticket');
  assert.equal((await page.locator('.public-toolbar strong').innerText()).trim(), receiptCode,
    'Public tracking opened a different ticket than the intake receipt');
  assert((await page.locator('.public-status').innerText()).includes('Received'),
    'Newly issued device status is not visible to the customer');
  assert(!(await page.content()).includes('Browser Journey private note'),
    'Private staff-only content leaked into customer tracking');

  for (const width of [1440, 390, 320]) {
    await page.setViewportSize({ width, height: width === 320 ? 700 : 900 });
    assert(
      await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
      'Public tracking overflows at ' + width + 'px',
    );
    await page.screenshot({
      path: screenshots + '/issued-ticket-public-tracking-' + width + '.png',
      fullPage: true,
    });
  }

  console.log('PASS: same issued intake ticket -> one-time private code -> public tracking with phone PIN.');
  await context.close();
} finally {
  await browser.close();
}
