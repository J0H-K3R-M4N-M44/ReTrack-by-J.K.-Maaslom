import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright-core';

const url = process.env.REPAIRTRACK_TEST_URL;
const site = process.env.REPAIRTRACK_TEST_SITE;
assert(url && ['localhost', '127.0.0.1'].includes(new URL(url).hostname));
assert(site);

const id = fs.readFileSync(site + '/tests/browser-issue-id.txt', 'utf8').trim();
const screenshots = path.join(process.env.RUNNER_TEMP || site, 'repairtrack-intake-screens');
fs.mkdirSync(screenshots, { recursive: true });

const browser = await chromium.launch(process.env.CHROME_PATH
  ? { executablePath: process.env.CHROME_PATH, args: ['--no-sandbox'] }
  : { channel: 'chrome' });

try {
  const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
  await context.route('**/*', route =>
    route.request().url().startsWith(url) ? route.continue() : route.abort()
  );
  const page = await context.newPage();
  const pageErrors = [];
  page.on('pageerror', error => pageErrors.push(error.message));

  await page.goto(url + '/admin/login.php');
  await page.locator('#email').fill('demo.user2@example.test');
  await page.locator('#password').fill('DemoRepair2026!');
  await page.getByRole('button', { name: 'Login', exact: true }).click();
  await page.waitForURL('**/staff_home.php');

  await page.goto(url + '/admin/ticket.php?id=' + id);
  await page.locator('[name=confirm_share]').check();
  await page.getByRole('button', { name: 'Create tracking code and PIN' }).click();

  const qrPanel = page.locator('[data-tracking-qr]');
  await qrPanel.waitFor();
  const issuedCode = await page.locator('#private-code').inputValue();
  assert.match(issuedCode, /^[A-F0-9]{5}$/);

  const trackingUrl = await qrPanel.getAttribute('data-tracking-url');
  assert(trackingUrl.endsWith('/track.php#code=' + issuedCode));
  assert(!trackingUrl.toLowerCase().includes('pin='),
    'The QR URL must never include the separate customer PIN.');

  const qrScriptResponse = await page.request.get(url + '/js/vendor/qrcode.js');
  assert.equal(qrScriptResponse.status(), 200, 'Local QR generator script must be served.');
  assert.match(qrScriptResponse.headers()['content-type'] || '', /javascript/i);
  assert((await qrScriptResponse.text()).includes('var qrcode = function'));

  assert.equal(
    await page.evaluate(() => typeof window.qrcode),
    'function',
    'The local QR generator must be available to the receipt script.'
  );

  const qrImage = qrPanel.locator('img');
  await qrImage.waitFor();
  assert((await qrImage.getAttribute('src')).startsWith('data:image/gif;base64,'));
  assert.match(await qrImage.getAttribute('alt'), /private RepairTrack tracking/i);

  await page.emulateMedia({ media: 'print' });
  assert(await qrPanel.isVisible(), 'The QR panel must remain visible in print mode.');
  for (const selector of ['.issuance-heading .no-print', '.issuance-actions.no-print']) {
    const displays = await page.locator(selector).evaluateAll(elements =>
      elements.map(el => getComputedStyle(el).display));
    assert(displays.length > 0 && displays.every(display => display === 'none'),
      'Ticket print must hide every screen-only control matching ' + selector);
  }
  const receiptPdf = screenshots + '/ticket-receipt-print.pdf';
  await page.pdf({ path: receiptPdf, format: 'A4', printBackground: true });
  assert(fs.statSync(receiptPdf).size > 1000, 'Ticket print PDF must contain rendered receipt content.');
  await page.emulateMedia({ media: 'screen' });

  await page.setViewportSize({ width: 1440, height: 1000 });
  await page.locator('.issuance-page').screenshot({
    path: screenshots + '/tracking-qr-receipt-desktop.png'
  });

  await page.setViewportSize({ width: 390, height: 844 });
  await qrPanel.scrollIntoViewIfNeeded();
  await page.locator('.issuance-page').screenshot({
    path: screenshots + '/tracking-qr-receipt-mobile.png'
  });

  assert.deepEqual(pageErrors, [], 'QR receipt must not produce browser errors.');
  console.log('PASS: private tracking QR generation, separate PIN, local asset, print visibility and responsive receipt.');
  await context.close();
} finally {
  await browser.close();
}
