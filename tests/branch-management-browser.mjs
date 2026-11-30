import assert from 'node:assert/strict';
import fs from 'node:fs';
import { chromium } from 'playwright-core';

const origin = process.env.REPAIRTRACK_TEST_URL;
assert(origin && ['localhost', '127.0.0.1'].includes(new URL(origin).hostname));
const browser = await chromium.launch({
  executablePath: process.env.CHROME_PATH || process.cwd() + '/qa/chromium',
  args: ['--no-sandbox'],
  env: { ...process.env, LD_LIBRARY_PATH: process.cwd() + '/qa' },
});
try {
  const context = await browser.newContext({ viewport: { width: 1440, height: 960 } });
  await context.route('**/*', async (route) => {
    const url = route.request().url();
    if (url.startsWith(origin)) return route.continue();
    if (url.startsWith('https://maps.googleapis.com/maps/api/js')) {
      return route.fulfill({
        contentType: 'application/javascript',
        body: `
          window.__branchMapState = { markers: [], infoWindows: [], fitBounds: 0, zoom: 0 };
          window.google = { maps: {
            Map: class {
              constructor(element, options) { window.__branchMapState.mapOptions = options; }
              setCenter(position) { window.__branchMapState.center = position; }
              setZoom(zoom) { window.__branchMapState.zoom = zoom; }
              fitBounds() { window.__branchMapState.fitBounds += 1; }
            },
            LatLngBounds: class { extend(position) { window.__branchMapState.bounds = (window.__branchMapState.bounds || 0) + 1; } },
            InfoWindow: class {
              setContent(content) { this.content = content; window.__branchMapState.lastPopup = content.textContent; }
              open() {}
            },
            Marker: class {
              constructor(options) { this.options = options; window.__branchMapState.markers.push(this); }
              addListener(event, callback) { this.callback = callback; }
              getPosition() { return this.options.position; }
            }
          }};
          window.initRepairTrackBranchMap();
        `,
      });
    }
    return route.abort();
  });
  const page = await context.newPage();
  const errors = [];
  page.on('pageerror', (error) => errors.push(error.message));
  await page.goto(origin + '/admin/login.php');
  await page.locator('[name=email]').fill('admin@example.test');
  const demoGuide = fs.readFileSync(new URL('../docs/database-demo.md', import.meta.url), 'utf8');
  const demoPassword = demoGuide.match(/- Password: `([^`]+)`/)?.[1];
  assert(demoPassword, 'Documented demo administrator password is missing');
  await page.locator('[name=password]').fill(demoPassword);
  await page.getByRole('button', { name: 'Login', exact: true }).click();
  await page.waitForURL('**/dashboard.php', { timeout: 10000 }).catch(async () => {
    const message = await page.locator('[role=alert]').textContent().catch(() => 'No login message displayed');
    throw new Error('Seeded admin login did not reach the dashboard: ' + message.trim());
  });
  const branchesLink = page.getByRole('link', { name: 'Branches' }).first();
  assert.equal(await branchesLink.getAttribute('href'), 'branches.php');
  const branchResponse = await page.goto(origin + '/admin/branches.php');
  assert.equal(branchResponse?.status(), 200, 'Branch management route should return HTTP 200. Response: ' + (await branchResponse?.text() || 'no response body').slice(0, 1800));
  await page.getByRole('heading', { name: 'Branch management' }).waitFor({ timeout: 10000 });
  const initialMappedCount = Number(await page.locator('#branch-shared-map').getAttribute('data-branch-count') || 0);
  await page.waitForFunction(() => {
    const expected = Number(document.querySelector('#branch-shared-map')?.dataset.branchCount || 0);
    return expected === 0 || window.__branchMapState?.markers?.length === expected;
  });
  const suffix = Date.now().toString(36).toUpperCase();
  const code = 'QA-' + suffix.slice(-8);
  const name = 'Browser Branch ' + suffix;
  await page.locator('[name=branch_code]').fill(code);
  await page.locator('[name=branch_name]').fill(name);
  await page.locator('[name=address]').fill('Sogod, Southern Leyte');
  await page.locator('[name=phone]').fill('+63 900 000 0000');
  await page.locator('[name=email]').fill('qa.branch@example.test');
  await page.locator('[name=latitude]').fill('10.0000000');
  await page.locator('[name=longitude]').fill('124.0000000');
  // Bypass browser-only number constraints to exercise the server-side range validator.
  await page.locator('form.staff-form').evaluate((form) => { form.noValidate = true; });
  await page.locator('[name=latitude]').fill('91');
  await page.locator('[name=longitude]').fill('124');
  await page.getByRole('button', { name: 'Review branch' }).click();
  await page.getByRole('alert').getByText('Latitude must be -90 to 90 and longitude -180 to 180.').waitFor();
  await page.screenshot({ path: 'branch-invalid-coordinates-1440.png', fullPage: true });
  await page.locator('[name=latitude]').fill('10.0000000');
  await page.locator('[name=longitude]').fill('124.0000000');
  await page.screenshot({ path: 'branch-create-dialogue-1440.png', fullPage: true });
  await page.getByRole('button', { name: 'Review branch' }).click();
  await page.getByRole('heading', { name: 'Review branch profile' }).waitFor();
  await page.screenshot({ path: 'branch-review-dialogue-1440.png', fullPage: true });
  await page.getByRole('button', { name: 'Save branch profile' }).click();
  await page.getByRole('status').getByText('Branch created.').waitFor();
  await page.locator('tr').filter({ hasText: code }).waitFor();
  await page.getByRole('heading', { name: 'Branch map' }).waitFor();
  const sharedMap = page.locator('#branch-shared-map');
  await sharedMap.waitFor();
  assert.equal(await sharedMap.getAttribute('data-branch-count'), String(initialMappedCount + 1));
  assert.equal(await page.locator('.branch-map-list li').count(), initialMappedCount + 1);
  await page.waitForFunction((expected) =>
    window.__branchMapState?.markers?.length === expected, initialMappedCount + 1);
  assert.equal(await page.evaluate(() => window.__branchMapState.markers.length), initialMappedCount + 1, 'Google map should initialize every verified branch marker');
  if (initialMappedCount === 0) {
    assert.equal(await page.evaluate(() => window.__branchMapState.zoom), 14,
      'A single mapped branch should use a readable zoom level');
  } else {
    assert.equal(await page.evaluate(() => window.__branchMapState.fitBounds), 1,
      'Existing and newly created branches should share one fitted map view');
  }
  await page.evaluate((branchName) => {
    const marker = window.__branchMapState.markers.find(item =>
      item.options.title.includes(branchName)
    );
    if (!marker) throw new Error('Newly created branch marker was not found');
    marker.callback();
  }, name);
  assert((await page.evaluate(() => window.__branchMapState.lastPopup)).includes(name),
    'Google Maps marker popup should show the newly created branch name');
  assert.equal(await page.locator('.branch-shared-map .branch-map-fallback').count(), 0,
    'Successful map initialization should remove the fallback message');
  assert((await page.locator('.branch-map-list').textContent()).includes(name));
  await page.screenshot({ path: 'branch-shared-map-single-1440.png', fullPage: true });
  // Branches without verified coordinates remain listed but are excluded from map pins.
  const missingCode = 'QA-' + (Date.now() + 1).toString(36).slice(-8).toUpperCase();
  await page.locator('[name=branch_code]').fill(missingCode);
  await page.locator('[name=branch_name]').fill('Unmapped Branch');
  await page.locator('[name=address]').fill('Sogod, Southern Leyte');
  await page.locator('[name=latitude]').fill('');
  await page.locator('[name=longitude]').fill('');
  await page.getByRole('button', { name: 'Review branch' }).click();
  await page.getByRole('button', { name: 'Save branch profile' }).click();
  await page.getByRole('status').getByText('Branch created.').waitFor();
  await page.locator('tr').filter({ hasText: missingCode }).getByText('Map location not set').waitFor();
  assert.equal(await sharedMap.getAttribute('data-branch-count'), String(initialMappedCount + 1), 'Unmapped branch must not add a marker');
  await page.screenshot({ path: 'branch-missing-coordinates-1440.png', fullPage: true });
  // A second verified branch must add a second marker/list entry to the same map.
  const secondCode = 'QA-' + (Date.now() + 2).toString(36).slice(-8).toUpperCase();
  await page.locator('[name=branch_code]').fill(secondCode);
  await page.locator('[name=branch_name]').fill('Second Mapped Branch');
  await page.locator('[name=address]').fill('Southern Leyte');
  await page.locator('[name=latitude]').fill('10.0100000');
  await page.locator('[name=longitude]').fill('124.0100000');
  await page.getByRole('button', { name: 'Review branch' }).click();
  await page.getByRole('button', { name: 'Save branch profile' }).click();
  await page.getByRole('status').getByText('Branch created.').waitFor();
  assert.equal(await sharedMap.getAttribute('data-branch-count'), String(initialMappedCount + 2));
  assert.equal(await page.locator('.branch-map-list li').count(), initialMappedCount + 2);
  await page.waitForFunction((expected) =>
    window.__branchMapState?.markers?.length === expected, initialMappedCount + 2);
  assert.equal(await page.evaluate(() => window.__branchMapState.markers.length), initialMappedCount + 2, 'Google map should initialize all branch markers');
  assert.equal(await page.evaluate(() => window.__branchMapState.fitBounds), 1, 'Multiple branches should fit within one map view');
  await page.screenshot({ path: 'branch-shared-map-multiple-1440.png', fullPage: true });
  const row = page.locator('tr').filter({ hasText: code });
  await row.getByRole('link', { name: 'Edit' }).click();
  await page.locator('[name=branch_name]').fill(name + ' Updated');
  await page.getByRole('button', { name: 'Review branch' }).click();
  await page.getByRole('button', { name: 'Save branch profile' }).click();
  await page.getByRole('status').getByText('Branch profile updated.').waitFor();
  const updatedRow = page.locator('tr').filter({ hasText: code });
  await updatedRow.getByRole('button', { name: 'Deactivate' }).click();
  await page.getByRole('status').getByText('Branch status updated.').waitFor();
  await page.getByText('Inactive', { exact: true }).waitFor();
  const inactiveRow = page.locator('tr').filter({ hasText: code });
  await inactiveRow.getByRole('button', { name: 'Reactivate' }).click();
  await page.getByRole('status').getByText('Branch status updated.').waitFor();
  await page.setViewportSize({ width: 390, height: 844 });
  const mobileOverflow = await page.evaluate(() => {
    const viewport = document.documentElement.clientWidth;
    return {
      viewport,
      documentWidth: document.documentElement.scrollWidth,
      offenders: [...document.querySelectorAll('body *')]
        .map((element) => {
          const rect = element.getBoundingClientRect();
          const style = getComputedStyle(element);
          return {
            tag: element.tagName.toLowerCase(),
            id: element.id,
            className: typeof element.className === 'string' ? element.className : '',
            text: (element.innerText || '').trim().slice(0, 70),
            left: Math.round(rect.left),
            right: Math.round(rect.right),
            width: Math.round(rect.width),
            scrollWidth: element.scrollWidth,
            overflowX: style.overflowX,
            position: style.position,
          };
        })
        .filter((item) => item.right > viewport + 1 || item.left < -1 || item.scrollWidth > item.width + 2)
        .slice(0, 25),
    };
  });
  assert(mobileOverflow.documentWidth <= mobileOverflow.viewport,
    'Branch directory overflows at 390px: ' + JSON.stringify(mobileOverflow));
  assert(await sharedMap.isVisible(), 'Shared map is hidden on mobile');
  await page.screenshot({ path: 'branch-directory-mobile-390.png' });
  await page.locator('.staff-directory').scrollIntoViewIfNeeded();
  await page.screenshot({ path: 'branch-directory-mobile-list-390.png' });
  await page.setViewportSize({ width: 320, height: 780 });
  const narrowOverflow = await page.evaluate(() => ({
    viewport: innerWidth,
    documentWidth: document.documentElement.scrollWidth,
    offenders: [...document.body.querySelectorAll('*')].map((element) => {
      const rect = element.getBoundingClientRect();
      return { tag: element.tagName, id: element.id, className: typeof element.className === 'string' ? element.className : '', left: Math.round(rect.left), right: Math.round(rect.right), width: Math.round(rect.width), scrollWidth: element.scrollWidth };
    }).filter((item) => item.right > innerWidth + 1 || item.left < -1 || item.scrollWidth > item.width + 2).slice(0, 20),
  }));
  await page.screenshot({ path: 'branch-directory-mobile-320-overflow.png' });
  assert(narrowOverflow.documentWidth <= narrowOverflow.viewport,
    'Branch directory overflows at 320px: ' + JSON.stringify(narrowOverflow));
  assert.deepEqual(errors, []);
  const invalid = await page.request.post(origin + '/admin/branches.php', {
    form: { csrf_token: 'invalid', intent: 'review' },
  });
  assert.equal(invalid.status(), 403);
  console.log('PASS: admin branch create/review/update/deactivate/reactivate, coordinate validation, shared multi-branch map, CSRF and mobile layout.');
} finally {
  await browser.close();
}
