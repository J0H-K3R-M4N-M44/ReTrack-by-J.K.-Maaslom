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
  const managerState = JSON.parse(fs.readFileSync(
    process.env.RUNNER_TEMP + '/phase3-manager-storage-state.json', 'utf8'));
  const context = await browser.newContext({
    viewport: { width: 1440, height: 900 },
    storageState: managerState,
  });
  await context.route('**/*', route => route.request().url().startsWith(base)
    ? route.continue() : route.abort());
  const page = await context.newPage();
  page.setDefaultTimeout(12000);
  await page.goto(base + '/admin/staff_home.php');
  await page.locator('main').waitFor();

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
          staffLinkContrast: (() => {
            const links = [...document.querySelectorAll('.staff-page a')];
            if (!links.length) return null;
            // Button-like navigation links intentionally have no underline;
            // test the non-color cue only when the screen has a text link.
            const textLink = links.find(link =>
              !link.matches('.secondary-btn, .logout-btn, .primary-btn, [role="button"]'));
            const link = textLink || links[0];
            const style = getComputedStyle(link);
            const channels = value => (value.match(/[0-9.]+/g) || []).slice(0, 3).map(Number);
            const luminance = value => {
              const values = channels(value).map(channel => {
                const normalized = channel / 255;
                return normalized <= 0.04045 ? normalized / 12.92 : ((normalized + 0.055) / 1.055) ** 2.4;
              });
              return 0.2126 * values[0] + 0.7152 * values[1] + 0.0722 * values[2];
            };
            const foreground = style.color;
            const rootStyle = getComputedStyle(document.documentElement);
            const bodyStyle = getComputedStyle(document.body);
            const mainStyle = getComputedStyle(document.querySelector('.staff-page'));
            const card = document.querySelector('.staff-page .dashboard-card, .staff-page .staff-directory, .staff-page .staff-editor');
            const cardStyle = card ? getComputedStyle(card) : mainStyle;
            const panel = rootStyle.getPropertyValue('--rt-panel').trim() || bodyStyle.backgroundColor;
            const soft = rootStyle.getPropertyValue('--rt-soft').trim() || cardStyle.backgroundColor;
            const rgb = value => {
              const match = value.match(/#[0-9a-f]{6}/i);
              if (match) return 'rgb(' + match[0].slice(1).match(/../g).map(part => parseInt(part, 16)).join(', ') + ')';
              return value;
            };
            const contrast = background => {
              const a = luminance(foreground), b = luminance(rgb(background));
              return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
            };
            return {
              color: foreground,
              panelBackground: panel,
              softBackground: soft,
              panelRatio: contrast(panel),
              softRatio: contrast(soft),
              hasTextLink: Boolean(textLink),
              decoration: textLink ? getComputedStyle(textLink).textDecorationLine : 'not-applicable',
            };
          })(),
          staffControlMetrics: (() => {
            const controls = [...document.querySelectorAll(
              '.staff-page input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]), .staff-page select, .staff-page textarea, .staff-page button, .staff-page .secondary-btn, .staff-page .logout-btn'
            )].filter(element => element.getClientRects().length);
            return controls.map(element => ({
              tag: element.tagName.toLowerCase(),
              className: typeof element.className === 'string' ? element.className : '',
              minHeight: Math.round(element.getBoundingClientRect().height),
            }));
          })(),
          staffNoticeContrast: (() => {
            let notice = document.querySelector('.staff-page .staff-notice');
            const created = !notice;
            if (!notice) {
              notice = document.createElement('p');
              notice.className = 'staff-notice';
              notice.textContent = 'Synthetic contrast check';
              document.querySelector('main')?.append(notice);
            }
            const style = getComputedStyle(notice);
            const rgb = value => {
              const match = value.match(/[0-9.]+/g) || [];
              return match.slice(0, 3).map(Number);
            };
            const luminance = value => {
              const channels = rgb(value).map(channel => {
                const normalized = channel / 255;
                return normalized <= 0.04045 ? normalized / 12.92 : ((normalized + 0.055) / 1.055) ** 2.4;
              });
              return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
            };
            const foreground = luminance(style.color), background = luminance(style.backgroundColor);
            const result = {
              ratio: (Math.max(foreground, background) + 0.05) / (Math.min(foreground, background) + 0.05),
              color: style.color,
              backgroundColor: style.backgroundColor,
            };
            if (created) notice.remove();
            return result;
          })(),
          tableHeaderContrast: (() => {
            const header = document.querySelector('.staff-table thead th');
            if (!header) return null;
            const rgb = value => (value.match(/[0-9.]+/g) || []).slice(0, 3).map(Number);
            const luminance = value => {
              const channels = rgb(value).map(channel => {
                const normalized = channel / 255;
                return normalized <= 0.04045 ? normalized / 12.92 : ((normalized + 0.055) / 1.055) ** 2.4;
              });
              return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
            };
            const style = getComputedStyle(header);
            const foreground = luminance(style.color);
            const background = luminance(style.backgroundColor);
            return {
              ratio: (Math.max(foreground, background) + 0.05) /
                (Math.min(foreground, background) + 0.05),
              color: style.color,
              backgroundColor: style.backgroundColor,
            };
          })(),
        };
      });
      if (['stocktaking', 'acquisition-costs'].includes(name) && [320, 360].includes(width)) {
        assert.equal(measurement.pageOverflow, false,
          name + ' must not overflow the viewport at ' + width + 'px: ' + JSON.stringify(measurement.offenders));
      }
      if (['storage-locations', 'part-requests'].includes(name)) {
        const undersized = measurement.staffControlMetrics.filter(control => control.minHeight < 44);
        assert.equal(undersized.length, 0,
          name + ' visible staff controls must meet the 44px minimum: ' + JSON.stringify(undersized));
      }
      if (['storage-locations', 'part-requests'].includes(name) && measurement.staffLinkContrast) {
        assert(measurement.staffLinkContrast.panelRatio >= 4.5 &&
          measurement.staffLinkContrast.softRatio >= 4.5,
          name + ' staff links must meet 4.5:1 against workspace panel/soft surfaces: ' +
          JSON.stringify(measurement.staffLinkContrast));
        if (measurement.staffLinkContrast.hasTextLink) {
          assert.match(measurement.staffLinkContrast.decoration, /underline/,
            name + ' text links must retain a non-color visual cue.');
        }
      }
      if (name === 'part-requests' && measurement.staffNoticeContrast) {
        assert(measurement.staffNoticeContrast.ratio >= 4.5,
          'Part-request success notice must meet 4.5:1: ' + JSON.stringify(measurement.staffNoticeContrast));
      }
      if (name === 'part-requests' && measurement.tableHeaderContrast) {
        assert(measurement.tableHeaderContrast.ratio >= 4.5,
          'Part-request table header contrast must meet 4.5:1 for normal text: ' +
          JSON.stringify(measurement.tableHeaderContrast));
      }
      if (name === 'storage-locations' && width <= 767 && measurement.mobileTableLabels.length) {
        const expectedLabels = ['Branch', 'Code', 'Location', 'Type', 'State'];
        for (const label of expectedLabels) {
          const cell = measurement.mobileTableLabels.find(item => item.dataLabel === label);
          assert(cell, 'Storage location mobile table must expose the ' + label + ' field label.');
          assert.match(cell.generatedLabel, new RegExp(label),
            'Storage location ' + label + ' label must be visibly generated on mobile.');
        }
      }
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
  // Keep this aligned with the disposable demo seed fixture; the docs-only branch is optional.
  const adminPassword = 'DemoRepair2026!';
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
  // Use its authorized Branch Manager fixture; the existing manager session
  // belongs to another branch and supplies the cross-branch negative case.
  const evidenceFixture = JSON.parse(fs.readFileSync(
    process.env.RUNNER_TEMP + '/stock-evidence-fixture.json', 'utf8'));
  const evidenceContext = await browser.newContext();
  await evidenceContext.route('**/*', route => route.request().url().startsWith(base)
    ? route.continue() : route.abort());
  const evidencePage = await evidenceContext.newPage();
  await evidencePage.goto(base + '/admin/login.php');
  await evidencePage.locator('#email').fill(evidenceFixture.approver_email);
  await evidencePage.locator('#password').fill(evidenceFixture.password);
  await evidencePage.getByRole('button', { name: 'Login', exact: true }).click();
  await evidencePage.waitForURL('**/staff_home.php');
  const evidenceUrl = base + '/admin/stock_evidence.php?id=' + evidenceFixture.evidence_id;
  const evidenceResponse = await evidencePage.request.get(evidenceUrl);
  const evidenceHeaders = evidenceResponse.headers();
  assert.equal(evidenceResponse.status(), 200);
  assert.match(evidenceHeaders['content-type'] || '', /^image\/png/);
  assert.match(evidenceHeaders['content-disposition'] || '', /^attachment;/);
  const evidenceBytes = await evidenceResponse.body();
  assert.deepEqual([...evidenceBytes.subarray(0, 8)], [137,80,78,71,13,10,26,10],
    'Authorized evidence download must be the verified PNG.');
  await evidenceContext.close();

  const foreignEvidence = await page.request.get(evidenceUrl);
  assert.equal(foreignEvidence.status(), 404,
    'Foreign-branch direct-ID evidence access must be indistinguishable from not found.');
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
  await adminContext.close();
  await context.close();
} finally {
  await browser.close();
}
