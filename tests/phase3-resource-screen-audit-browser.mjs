import assert from 'node:assert/strict';
import fs from 'node:fs';
import { mkdirSync, statSync } from 'node:fs';
import { chromium } from 'playwright-core';

const base = process.env.REPAIRTRACK_TEST_URL;
const site = process.env.REPAIRTRACK_TEST_SITE;
assert(base && site && ['localhost', '127.0.0.1'].includes(new URL(base).hostname));
const fixture = JSON.parse(fs.readFileSync(site + '/tests/console-fixture.json', 'utf8'));
for (const key of ['device', 'ticket', 'intake_draft']) {
  assert(Number.isInteger(Number(fixture[key])) && Number(fixture[key]) > 0,
    'Synthetic ' + key + ' ID missing from console fixture');
}
const out = process.env.RUNNER_TEMP + '/repairtrack-phase3-resource-screens';
mkdirSync(out, { recursive: true });
const browser = await chromium.launch({
  executablePath: process.env.CHROME_PATH || process.cwd() + '/qa/chromium',
  args: ['--no-sandbox'],
  env: { ...process.env, LD_LIBRARY_PATH: process.cwd() + '/qa' },
});

async function session(email, password = 'ConsoleDemo2026!', options = {}) {
  const context = await browser.newContext({
    viewport: { width: 1440, height: 1000 },
    ...options,
  });
  await context.route('**/*', route => route.request().url().startsWith(base)
    ? route.continue() : route.abort());
  const page = await context.newPage();
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  await page.goto(base + '/admin/login.php');
  await page.locator('#email').fill(email);
  await page.locator('#password').fill(password);
  await page.getByRole('button', { name: 'Login', exact: true }).click();
  await page.waitForURL('**/staff_home.php');
  return { context, page, errors };
}

async function measure(page, label, widths = [1440, 1024, 768, 390, 320]) {
  const results = [];
  for (const width of widths) {
    await page.setViewportSize({ width, height: 900 });
    const state = await page.evaluate(() => ({
      width: innerWidth,
      documentWidth: document.documentElement.scrollWidth,
      mainWidth: Math.round(document.querySelector('main')?.getBoundingClientRect().width || 0),
      heading: document.querySelector('main h1')?.innerText.trim() || '',
      visibleControls: [...document.querySelectorAll('main input, main select, main textarea, main button, main a')]
        .filter(element => element.getClientRects().length).length,
    }));
    assert(state.documentWidth <= state.width + 1,
      label + ' document overflow at ' + width + ': ' + JSON.stringify(state));
    results.push(state);
    if (width === 1440 || width === 390) {
      await page.screenshot({ path: out + '/' + label + '-' + width + '.png', fullPage: true });
    }
  }
  return results;
}

try {
  // Front Desk: resource-backed intake issuance draft, validation and no-JS fallback.
  const frontDesk = await session('intake_agent.console@example.test');
  const issueUrl = base + '/admin/intake_issue.php?id=' + fixture.intake_draft;
  const issueResponse = await frontDesk.page.goto(issueUrl);
  assert.equal(issueResponse?.status(), 200);
  await frontDesk.page.getByRole('heading', { name: 'Complete intake checks' }).waitFor();
  const issueForm = frontDesk.page.locator('form.issuance-form');
  assert.equal(await issueForm.count(), 1);
  assert(await issueForm.getByLabel('Where is the device stored?').isVisible());
  assert(await issueForm.locator('[name=photo][required]').count() === 1);
  assert(await issueForm.locator('[name=signed_form][required]').count() === 1);
  const issueValidity = await issueForm.evaluate(form => ({
    valid: form.checkValidity(),
    requiredInvalid: [...form.querySelectorAll(':invalid')].map(element => element.name),
  }));
  assert.equal(issueValidity.valid, false, 'Empty intake issuance form should not be submittable.');
  assert(issueValidity.requiredInvalid.includes('location_id'));
  const issueMeasurements = await measure(frontDesk.page, 'intake-issue');
  const frontState = await frontDesk.context.storageState();
  const noJsContext = await browser.newContext({
    javaScriptEnabled: false,
    storageState: frontState,
    viewport: { width: 390, height: 844 },
  });
  await noJsContext.route('**/*', route => route.request().url().startsWith(base)
    ? route.continue() : route.abort());
  const noJs = await noJsContext.newPage();
  const noJsResponse = await noJs.goto(issueUrl);
  assert.equal(noJsResponse?.status(), 200);
  await noJs.getByRole('heading', { name: 'Complete intake checks' }).waitFor();
  assert(await noJs.locator('form.issuance-form').isVisible());
  assert(await noJs.locator('form.issuance-form button[name=intent][value=review]').isVisible());
  await noJsContext.close();

  const missingIssue = await frontDesk.page.goto(base + '/admin/intake_issue.php');
  assert.equal(missingIssue?.status(), 400, 'Issuance without a draft ID should fail closed.');
  await frontDesk.page.goto(issueUrl);
  await frontDesk.page.getByRole('heading', { name: 'Complete intake checks' }).waitFor();

  // Front Desk: real issued ticket receipt and print media.
  const ticketResponse = await frontDesk.page.goto(base + '/admin/ticket.php?id=' + fixture.ticket);
  assert.equal(ticketResponse?.status(), 200);
  const ticketHeading = frontDesk.page.locator('main h1').first();
  await ticketHeading.waitFor();
  const ticketCode = (await ticketHeading.innerText()).trim();
  assert.match(ticketCode, /^(?:RT-[A-F0-9]{12}|DEMO-RT-[0-9]{4})$/, 'Ticket screen should show a real issued or seeded demo reference.');
  const ticketMeasurements = await measure(frontDesk.page, 'ticket-receipt');
  await frontDesk.page.emulateMedia({ media: 'print' });
  const printState = await frontDesk.page.evaluate(() => ({
    title: document.querySelector('main h1')?.innerText.trim() || '',
    receiptSections: document.querySelectorAll('.ticket-receipt').length,
    noPrintHidden: [...document.querySelectorAll('.no-print')].every(element =>
      getComputedStyle(element).display === 'none'),
    bodyBackground: getComputedStyle(document.body).backgroundColor,
  }));
  assert.match(printState.title, /^(?:RT-[A-F0-9]{12}|DEMO-RT-[0-9]{4})$/, 'Print view must retain the actual ticket reference.');
  assert(printState.receiptSections >= 2);
  assert(printState.noPrintHidden);
  const ticketPdf = out + '/ticket-receipt-print.pdf';
  await frontDesk.page.pdf({ path: ticketPdf, format: 'A4', printBackground: true });
  assert(statSync(ticketPdf).size > 1000);
  await frontDesk.page.emulateMedia({ media: 'screen' });

  // Front Desk can record quote communication and is already authenticated in
  // this fixture; reuse the session rather than creating another login attempt.
  const quoteResponse = await frontDesk.page.goto(base + '/admin/quote.php?id=' + fixture.device);
  assert.equal(quoteResponse?.status(), 200);
  await frontDesk.page.locator('main h1').first().waitFor();
  const quoteMeasurements = await measure(frontDesk.page, 'quote-detail');
  assert.deepEqual(frontDesk.errors, [], 'Front Desk resource screens raised browser errors.');

  // Missing/stale resource boundaries are checked explicitly, not mistaken for blank screens.
  const missingQuote = await frontDesk.page.goto(base + '/admin/quote.php');
  assert.equal(missingQuote?.status(), 400, 'Quote without a resource ID should fail closed.');
  const missingTicket = await frontDesk.page.goto(base + '/admin/ticket.php?id=999999999');
  assert([403, 404, 409].includes(missingTicket?.status() || 0),
    'Unknown ticket ID should be denied/not found, not rendered as an empty ticket.');

  fs.writeFileSync(process.env.RUNNER_TEMP + '/phase3-frontdesk-storage-state.json',
    JSON.stringify(await frontDesk.context.storageState()), { mode: 0o600 });

  console.log('PHASE3_RESOURCE_SCREEN_AUDIT ' + JSON.stringify({
    intakeIssue: { status: issueResponse.status(), measurements: issueMeasurements, emptyForm: issueValidity, noJavaScript: true },
    ticket: { status: ticketResponse.status(), code: ticketCode, measurements: ticketMeasurements, print: printState, pdfBytes: statSync(ticketPdf).size },
    quote: { status: quoteResponse.status(), measurements: quoteMeasurements },
    missingResourceBoundaries: { intakeIssue: missingIssue.status(), quote: missingQuote.status(), ticket: missingTicket.status() },
  }));
  console.log('PASS: Phase 3 valid-ID intake, quote and ticket detail screens, empty validation, no-JS, responsive and ticket print audit.');
  await frontDesk.context.close();
} finally {
  await browser.close();
}
