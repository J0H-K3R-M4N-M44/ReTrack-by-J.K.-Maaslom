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
const pixel = Buffer.from(
  'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a5FoAAAAASUVORK5CYII=',
  'base64'
);
async function fill(page) {
  const location = await page.locator('[name=location_id] option').nth(1).getAttribute('value');
  await page.locator('[name=location_id]').selectOption(location);
  await page.locator('[name=terms_version]').fill('TEST-ONLY-v1');
  await page.locator('[name=signer_name]').fill('Browser Test Customer');
  for (const name of ['checklist_confirmed', 'signature_confirmed', 'duplicate_confirmed'])
    await page.locator('[name=' + name + ']').check();
  await page.locator('[name=photo]').setInputFiles({ name: 'photo.png', mimeType: 'image/png', buffer: pixel });
  await page.locator('[name=signed_form]').setInputFiles({ name: 'signed-form.png', mimeType: 'image/png', buffer: pixel });
}
try {
  const context = await browser.newContext({ javaScriptEnabled: true, reducedMotion: 'reduce' });
  await context.route('**/*', (route) =>
    route.request().url().startsWith(url) ? route.continue() : route.abort()
  );
  const page = await context.newPage();
  const pageErrors = [];
  const consoleErrors = [];
  page.on('pageerror', error => pageErrors.push(error.message));
  page.on('console', message => {
    if (message.type() === 'error') consoleErrors.push(message.text());
  });
  await page.goto(url + '/admin/login.php');
  await page.locator('[name=email]').fill('canonical.issuer@example.test');
  await page.locator('[name=password]').fill('CanonicalIssuer2026!');
  await page.getByRole('button', { name: 'Login', exact: true }).click();
  await page.waitForURL('**/staff_home.php');
  await page.goto(url + '/admin/intake_create.php?id=' + id);
  await page.getByRole('link', { name: 'Complete checks and issue ticket' }).click();
  assert(await page.getByRole('heading', { name: 'Complete intake checks' }).isVisible());
  assert(await page.locator('[data-signature-canvas]').isVisible(), 'Customer signature pad is available');
  assert(await page.locator('[name=signer_name]').isVisible(), 'Signer identity is captured');
  await page.setViewportSize({ width: 1440, height: 1000 });
  assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
  await page.screenshot({ path: screenshots + '/issue-entry-desktop.png', fullPage: true });
  const formKey = await page.locator('[name=form_key]').inputValue();
  assert.equal(
    (
      await page.request.post(url + '/admin/intake_issue.php', {
        form: { intent: 'issue', csrf_token: 'wrong', form_key: formKey },
      })
    ).status(),
    403
  );
  // A file renamed to PNG must fail, and a partially stored pair must be removed.
  const privatePath = process.env.REPAIRTRACK_PRIVATE_DIR;
  const before = fs.readdirSync(privatePath).length;
  await fill(page);
  await page.locator('[name=signed_form]').setInputFiles({
    name: 'bad.png',
    mimeType: 'image/png',
    buffer: Buffer.from('<?php echo 1;'),
  });
  await page.getByRole('button', { name: 'Review issuance' }).click();
  assert((await page.locator('body').textContent()).includes('JPEG or PNG'));
  assert.equal(fs.readdirSync(privatePath).length, before, 'Failed upload pair cleaned');
  // Expired review keys remove their temporary files and cannot issue a ticket.
  await page.goto(url + '/admin/intake_issue.php?id=' + id);
  await fill(page);
  await page.getByRole('button', { name: 'Review issuance' }).click();
  const expiredBody = await page
    .locator('form').filter({ has: page.locator('[name=confirm_issue]') })
    .evaluate((form) => Object.fromEntries(new FormData(form)));
  const sessionCookie = (await context.cookies()).find(
    (cookie) => cookie.name === 'repairtrack_admin'
  );
  const sessionPath = process.env.REPAIRTRACK_SESSION_DIR + '/sess_' + sessionCookie.value;
  fs.writeFileSync(
    sessionPath,
    fs.readFileSync(sessionPath, 'utf8').replace(/s:7:"expires";i:\d+;/g, 's:7:"expires";i:1;')
  );
  const expired = await page.request.post(url + '/admin/intake_issue.php', {
    form: { ...expiredBody, intent: 'issue', confirm_issue: '1' },
  });
  assert.equal(expired.status(), 409);
  assert.equal(fs.readdirSync(privatePath).length, before, 'Expired review files cleaned');

  await page.goto(url + '/admin/intake_issue.php?id=' + id);
  await fill(page);
  // Clear the paper upload: the drawing pad must produce the evidence file itself.
  await page.locator('[name=signed_form]').setInputFiles([]);
  const pad = page.locator('[data-signature-canvas]');
  const padBounds = await pad.boundingBox();
  assert(padBounds, 'Signature pad has a visible drawing surface');
  await page.mouse.move(padBounds.x + padBounds.width * 0.2, padBounds.y + padBounds.height * 0.55);
  await page.mouse.down();
  await page.mouse.move(padBounds.x + padBounds.width * 0.45, padBounds.y + padBounds.height * 0.35);
  await page.mouse.move(padBounds.x + padBounds.width * 0.7, padBounds.y + padBounds.height * 0.65);
  await page.mouse.move(padBounds.x + padBounds.width * 0.85, padBounds.y + padBounds.height * 0.4);
  await page.mouse.up();
  assert.equal(await page.locator('[data-signature-status]').textContent(), 'Signature captured.');
  await page.getByRole('button', { name: 'Review issuance' }).click();
  try {
    await page.getByRole('heading', { name: 'Confirm ticket issuance' }).waitFor({ state: 'visible', timeout: 10000 });
  } catch (error) {
    throw new Error('Signature review did not open. URL=' + page.url() +
      ' body=' + (await page.locator('body').innerText()).slice(0, 1800) +
      ' pageErrors=' + JSON.stringify(pageErrors) +
      ' consoleErrors=' + JSON.stringify(consoleErrors) +
      ' cause=' + error.message);
  }
  const imageUrl = await page.locator('.evidence-previews img').first().getAttribute('src');
  const image = await page.request.get(url + '/admin/' + imageUrl);
  assert.equal(image.status(), 200);
  assert.equal(image.headers()['content-type'], 'image/png');
  const anonymous = await browser.newContext();
  const denied = await anonymous.request.get(url + '/admin/' + imageUrl, { maxRedirects: 0 });
  assert.equal(denied.status(), 302);
  await anonymous.close();
  const reviewForm = page.locator('form').filter({ has: page.locator('[name=confirm_issue]') });
  await page.setViewportSize({ width: 1440, height: 1000 });
  await page.locator('.issuance-page').screenshot({ path: screenshots + '/issue-review-desktop-dialog.png' });
  await page.setViewportSize({ width: 390, height: 844 });
  assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
  // Keep the fixed mobile dock from being composited over the tall element
  // screenshot; it is not part of the issuance dialogue itself.
  await page.evaluate(() => {
    for (const element of document.querySelectorAll('body *')) {
      const style = getComputedStyle(element);
      const rect = element.getBoundingClientRect();
      if (style.position === 'fixed' && rect.top > innerHeight * 0.65) {
        element.style.visibility = 'hidden';
      }
    }
  });
  await page.locator('.issuance-page').screenshot({ path: screenshots + '/issue-review-mobile-dialog.png' });
  const body = await page
    .locator('form').filter({ has: page.locator('[name=confirm_issue]') })
    .evaluate((form) => Object.fromEntries(new FormData(form)));
  await page.locator('[name=confirm_issue]').check();
  // Complete the final action at desktop width; the fixed mobile dock can cover
  // the bottom of a tall review form even though the form itself is readable.
  await page.setViewportSize({ width: 1440, height: 1000 });
  await page.getByRole('button', { name: 'Issue ticket', exact: true }).click();
  await page.waitForURL('**/ticket.php?id=' + id);
  assert.match(await page.locator('h1').textContent(), /^RT-[A-F0-9]{12}$/);
  assert((await page.locator('body').textContent()).includes('Received'));

  const replay = await page.request.post(url + '/admin/intake_issue.php', {
    form: { ...body, intent: 'issue', confirm_issue: '1' },
  });
  assert.equal(replay.status(), 409);
  const evidenceLink = await page
    .getByRole('link', { name: 'View signed intake form' })
    .getAttribute('href');
  assert.equal((await page.request.get(url + '/admin/' + evidenceLink)).status(), 200);
  assert.equal(
    (
      await page.request.get(url + '/admin/intake_evidence.php?ticket=' + id + '&kind=../../config')
    ).status(),
    404
  );
  assert.equal((await page.request.get(url + '/admin/intake_create.php?id=' + id)).status(), 409);
  // Front Desk must revisit the issued receipt through its own permitted route;
  // it must not be sent into the Branch Manager repair workbench.
  await page.goto(url + '/admin/ticket.php?id=' + id);
  assert.match(await page.locator('h1').textContent(), /^RT-[A-F0-9]{12}$/);

  // Print-media/PDF inspection of the real synthetic ticket receipt. The
  // receipt intentionally retains its record content while hiding controls.
  await page.emulateMedia({ media: 'print' });
  const printState = await page.evaluate(() => ({
    title: document.querySelector('h1')?.innerText.trim() || '',
    receiptCards: document.querySelectorAll('.ticket-receipt').length,
    hiddenControls: [...document.querySelectorAll('.no-print')].every(element =>
      getComputedStyle(element).display === 'none'),
    visiblePrivateCode: [...document.querySelectorAll('#private-code')].some(element =>
      getComputedStyle(element).display !== 'none' && element.value.trim() !== ''),
    background: getComputedStyle(document.body).backgroundColor,
  }));
  assert.match(printState.title, /^RT-[A-F0-9]{12}$/);
  assert(printState.receiptCards >= 2, 'Print view must retain the ticket/device receipt sections.');
  assert(printState.hiddenControls, 'Print view must suppress controls marked no-print.');
  assert.equal(printState.visiblePrivateCode, false,
    'This fixture must not print a private tracking code that was never issued.');
  const printPath = screenshots + '/ticket-receipt-print.pdf';
  await page.pdf({ path: printPath, format: 'A4', printBackground: true });
  assert(fs.statSync(printPath).size > 1000, 'Ticket print PDF is unexpectedly empty.');
  console.log('PHASE3_TICKET_PRINT_AUDIT ' + JSON.stringify(printState));
  await page.emulateMedia({ media: 'screen' });

  const otherContext = await browser.newContext();
  const other = await otherContext.newPage();
  await other.goto(url + '/admin/login.php');
  await other.locator('[name=email]').fill('other-branch-admin@example.test');
  await other.locator('[name=password]').fill('DemoRepair2026!');
  await other.getByRole('button', { name: 'Login', exact: true }).click();
  await other.waitForURL('**/dashboard.php');
  assert.equal((await other.request.get(url + '/admin/ticket.php?id=' + id)).status(), 403);
  assert.equal((await other.request.get(url + '/admin/' + evidenceLink)).status(), 403);
  await otherContext.close();
  console.log(
    'PASS: HTTP evidence uploads, customer signature-pad capture, named acknowledgement, invalid-image cleanup, private previews, mobile, receipt, replay rejection and issued draft protection.'
  );
} finally {
  await browser.close();
}
