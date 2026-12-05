import assert from 'node:assert/strict';
import fs from 'node:fs';
import { mkdirSync } from 'node:fs';
import { chromium } from 'playwright-core';

const base = process.env.REPAIRTRACK_TEST_URL;
const site = process.env.REPAIRTRACK_TEST_SITE;
const outDir = process.env.RUNNER_TEMP + '/repairtrack-phase3-screen-audit';
mkdirSync(outDir, { recursive: true });
assert(base && site && ['localhost', '127.0.0.1'].includes(new URL(base).hostname));
const fixture = JSON.parse(fs.readFileSync(site + '/tests/console-fixture.json', 'utf8'));
const browser = await chromium.launch({
  executablePath: process.env.CHROME_PATH || process.cwd() + '/qa/chromium',
  args: ['--no-sandbox'],
  env: { ...process.env, LD_LIBRARY_PATH: process.cwd() + '/qa' },
});
const routes = [
  ['inventory', '/admin/inventory.php'],
  ['stocktaking', '/admin/stocktaking.php'],
  ['parts-transfers', '/admin/parts_transfers.php'],
  ['acquisition-costs', '/admin/acquisition_costs.php'],
  ['storage-locations', '/admin/locations.php'],
  ['part-requests', '/admin/part_requests.php'],
  ['learning', '/admin/learning.php'],
  ['reports', '/admin/reports.php'],
  ['activity', '/admin/activity.php'],
  ['cash', '/admin/cash.php'],
  ['deliveries', '/admin/deliveries.php'],
  // Additional Phase 1 routes: open each in the authenticated branch-manager
  // context and record its actual HTTP response; forbidden/private responses
  // are evidence, not silently treated as successful screen walkthroughs.
  ['cash-exceptions', '/admin/cash-exceptions.php'],
  ['intake-create', '/admin/intake_create.php'],
  ['intake-issue', '/admin/intake_issue.php'],
  ['quote', '/admin/quote.php'],
  ['ticket', '/admin/ticket.php'],
  ['device-transfers', '/admin/transfers.php'],
  ['intake-evidence-no-id', '/admin/intake_evidence.php'],
  ['stock-evidence-no-id', '/admin/stock_evidence.php'],
  ['mail-outbox-role-boundary', '/admin/mail_outbox.php'],
];
const results = [];
try {
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  await context.route('**/*', route => route.request().url().startsWith(base)
    ? route.continue() : route.abort());
  const page = await context.newPage();
  page.setDefaultTimeout(12000);
  await page.goto(base + '/admin/login.php');
  await page.locator('#email').fill('manager.console@example.test');
  await page.locator('#password').fill('ConsoleDemo2026!');
  await page.getByRole('button', { name: 'Login', exact: true }).click();
  await page.waitForURL('**/staff_home.php');

  for (const [name, path] of routes) {
    const response = await page.goto(base + path);
    const entry = { screen: name, path, status: response?.status() ?? null, widths: [] };
    if (!response || response.status() !== 200) {
      results.push(entry);
      continue;
    }
    await page.locator('main').waitFor();
    entry.heading = (await page.locator('main h1, main h2').first().textContent().catch(() => ''))?.trim() || '';
    for (const width of [320, 360, 390, 768, 1024, 1440]) {
      await page.setViewportSize({ width, height: 900 });
      const measurement = await page.evaluate(() => {
        const offenders = [...document.querySelectorAll('body *')].map(element => {
          const rect = element.getBoundingClientRect();
          const style = getComputedStyle(element);
          return {
            tag: element.tagName.toLowerCase(),
            id: element.id,
            className: typeof element.className === 'string' ? element.className : '',
            right: Math.round(rect.right),
            left: Math.round(rect.left),
            width: Math.round(rect.width),
            scrollWidth: element.scrollWidth,
            clientWidth: element.clientWidth,
            overflowX: style.overflowX,
          };
        }).filter(item => item.right > innerWidth + 1 || item.left < -1)
          .slice(0, 8);
        const scrollRegions = [...document.querySelectorAll('table, [role="table"], .table-responsive, .workspace-table, .staff-table-wrap')]
          .map(element => ({
            tag: element.tagName.toLowerCase(),
            className: typeof element.className === 'string' ? element.className : '',
            scrollWidth: element.scrollWidth,
            clientWidth: element.clientWidth,
            overflowX: getComputedStyle(element).overflowX,
          })).filter(item => item.scrollWidth > item.clientWidth + 2);
        return {
          viewport: innerWidth,
          documentWidth: document.documentElement.scrollWidth,
          pageOverflow: document.documentElement.scrollWidth > innerWidth,
          offenders,
          scrollRegions,
          visibleHeadings: [...document.querySelectorAll('main h1, main h2, main h3')]
            .filter(el => el.getClientRects().length).length,
          visibleControls: [...document.querySelectorAll('main input, main select, main textarea, main button, main a')]
            .filter(el => el.getClientRects().length).length,
          mobileTableLabels: [...document.querySelectorAll('.staff-directory .staff-table tbody td')]
            .map(cell => ({
              text: cell.innerText.trim().slice(0, 80),
              dataLabel: cell.getAttribute('data-label'),
              generatedLabel: getComputedStyle(cell, '::before').content,
            })),
          deliveryMap: (() => {
            const map = document.querySelector('#manager-deliveries-map');
            if (!map) return null;
            const rect = map.getBoundingClientRect();
            return {
              width: Math.round(rect.width), height: Math.round(rect.height),
              clientWidth: map.clientWidth, scrollWidth: map.scrollWidth,
              pane: (() => {
                const pane = map.querySelector('.leaflet-map-pane');
                if (!pane) return null;
                const bounds = pane.getBoundingClientRect();
                return { width: Math.round(bounds.width), left: Math.round(bounds.left), right: Math.round(bounds.right) };
              })(),
            };
          })(),
        };
      });
      entry.widths.push(measurement);
      if (width === 390 || width === 1440) {
        await page.screenshot({ path: outDir + '/' + name + '-' + width + '.png', fullPage: true });
      }
    }
    results.push(entry);
  }
  const authenticatedState = await context.storageState();
  const plainContext = await browser.newContext({
    viewport: { width: 390, height: 844 },
    javaScriptEnabled: false,
    storageState: authenticatedState,
  });
  await plainContext.route('**/*', route => route.request().url().startsWith(base)
    ? route.continue() : route.abort());
  const plainPage = await plainContext.newPage();
  for (const [name, path] of routes) {
    const response = await plainPage.goto(base + path);
    const entry = results.find(item => item.screen === name);
    if (entry) {
      entry.noJavaScript = {
        status: response?.status() ?? null,
        mainVisible: await plainPage.locator('main').count() > 0,
        forms: await plainPage.locator('main form').count(),
        controls: await plainPage.locator('main input, main select, main textarea, main button, main a').count(),
      };
    }
  }
  await plainContext.close();

  // Super Admin: positive authorized-role mail outbox walkthrough, in addition
  // to the Branch Manager 403 boundary recorded above.
  const demoGuide = fs.readFileSync(site + '/docs/database-demo.md', 'utf8');
  const adminPassword = demoGuide.match(/- Password: `([^`]+)`/)?.[1];
  assert(adminPassword, 'Documented demo administrator password is missing');
  const adminContext = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  await adminContext.route('**/*', route => route.request().url().startsWith(base)
    ? route.continue() : route.abort());
  const adminPage = await adminContext.newPage();
  await adminPage.goto(base + '/admin/login.php');
  await adminPage.locator('#email').fill('admin@example.test');
  await adminPage.locator('#password').fill(adminPassword);
  await adminPage.getByRole('button', { name: 'Login', exact: true }).click();
  await adminPage.waitForURL('**/dashboard.php', { timeout: 10000 });
  const mailResponse = await adminPage.goto(base + '/admin/mail_outbox.php');
  assert.equal(mailResponse?.status(), 200, 'Super Admin should open the mail outbox.');
  await adminPage.locator('main').waitFor();
  const mailOutbox = { status: mailResponse.status(), heading: (await adminPage.locator('main h1').first().textContent().catch(() => ''))?.trim() || '', widths: [] };
  for (const width of [320, 390, 768, 1440]) {
    await adminPage.setViewportSize({ width, height: 900 });
    const measurement = await adminPage.evaluate(() => ({
      viewport: innerWidth,
      documentWidth: document.documentElement.scrollWidth,
      pageOverflow: document.documentElement.scrollWidth > innerWidth,
      headings: [...document.querySelectorAll('main h1,main h2,main h3')].filter(el => el.getClientRects().length).length,
      controls: [...document.querySelectorAll('main input,main select,main textarea,main button,main a')].filter(el => el.getClientRects().length).length,
    }));
    assert.equal(measurement.pageOverflow, false, 'Mail outbox overflows at ' + width + 'px.');
    mailOutbox.widths.push(measurement);
    if (width === 390 || width === 1440) {
      await adminPage.screenshot({ path: outDir + '/mail-outbox-super-admin-' + width + '.png', fullPage: true });
    }
  }
  results.push({ screen: 'mail-outbox-super-admin', path: '/admin/mail_outbox.php', ...mailOutbox });
  await adminContext.close();

  // Private stock evidence is a download endpoint, not an HTML detail page.
  // Verify authorized bytes/headers and same-ID cross-branch not-found behavior.
  const evidenceFixture = JSON.parse(fs.readFileSync(
    process.env.RUNNER_TEMP + '/stock-evidence-fixture.json', 'utf8'));
  const evidenceContext = await browser.newContext({
    viewport: { width: 1024, height: 900 },
    acceptDownloads: true,
  });
  await evidenceContext.route('**/*', route => route.request().url().startsWith(base)
    ? route.continue() : route.abort());
  const evidencePage = await evidenceContext.newPage();
  await evidencePage.goto(base + '/admin/login.php');
  await evidencePage.locator('#email').fill(evidenceFixture.approver_email);
  await evidencePage.locator('#password').fill(evidenceFixture.password);
  await evidencePage.getByRole('button', { name: 'Login', exact: true }).click();
  await evidencePage.waitForURL('**/staff_home.php');
  const evidenceUrl = base + '/admin/stock_evidence.php?id=' + evidenceFixture.evidence_id;
  const evidenceResponsePromise = evidencePage.waitForResponse(response =>
    response.url().includes('/admin/stock_evidence.php'));
  const evidenceDownloadPromise = evidencePage.waitForEvent('download');
  await evidencePage.goto(evidenceUrl).catch(error => {
    if (!String(error.message).includes('Download is starting')) throw error;
  });
  const [evidenceResponse, evidenceDownload] = await Promise.all([
    evidenceResponsePromise, evidenceDownloadPromise,
  ]);
  const evidenceHeaders = await evidenceResponse.allHeaders();
  assert.equal(evidenceResponse.status(), 200);
  assert.match(evidenceHeaders['content-type'] || '', /^image\/png/);
  assert.match(evidenceHeaders['content-disposition'] || '', /^attachment;/);
  const evidencePath = await evidenceDownload.path();
  assert(evidencePath, 'Authorized private evidence download has no file path.');
  const evidenceBytes = fs.readFileSync(evidencePath);
  assert.deepEqual([...evidenceBytes.subarray(0, 8)], [137,80,78,71,13,10,26,10],
    'Authorized evidence download must be the verified PNG.');
  await evidenceContext.close();

  const outsiderContext = await browser.newContext();
  await outsiderContext.route('**/*', route => route.request().url().startsWith(base)
    ? route.continue() : route.abort());
  const outsiderPage = await outsiderContext.newPage();
  await outsiderPage.goto(base + '/admin/login.php');
  await outsiderPage.locator('#email').fill(evidenceFixture.outsider_email);
  await outsiderPage.locator('#password').fill(evidenceFixture.password);
  await outsiderPage.getByRole('button', { name: 'Login', exact: true }).click();
  await outsiderPage.waitForURL('**/staff_home.php');
  const foreignEvidence = await outsiderPage.goto(evidenceUrl);
  assert.equal(foreignEvidence?.status(), 404,
    'Foreign-branch direct-ID evidence access must be indistinguishable from not found.');
  await outsiderContext.close();
  results.push({
    screen: 'stock-evidence-download',
    path: '/admin/stock_evidence.php?id=[synthetic-id]',
    authorizedStatus: evidenceResponse.status(),
    mime: evidenceHeaders['content-type'],
    disposition: evidenceHeaders['content-disposition'],
    bytes: evidenceBytes.length,
    foreignBranchStatus: foreignEvidence?.status() ?? null,
  });

  console.log('PHASE3_RESPONSIVE_AUDIT ' + JSON.stringify(results));
  console.log('PASS: Phase 3 screen walkthrough diagnostics completed; responsive, no-JavaScript measurements and screenshots captured.');
  await context.close();
} finally {
  await browser.close();
}
