// CI trigger: exercise custom Leaflet pin DOM assertions.
// Branch map regression validates the custom RepairTrack Leaflet pin DOM, not debug globals.
import assert from 'node:assert/strict';
import { chromium } from 'playwright-core';

const origin = process.env.REPAIRTRACK_TEST_URL;
assert(origin && ['localhost', '127.0.0.1'].includes(new URL(origin).hostname));
const browser = await chromium.launch({
  executablePath: process.env.CHROME_PATH || process.cwd() + '/qa/chromium',
  args: ['--no-sandbox'],
  env: { ...process.env, LD_LIBRARY_PATH: process.cwd() + '/qa' },
});
try {
  const context = await browser.newContext({ viewport: { width: 1440, height: 960 }, reducedMotion: 'reduce' });
  await context.route('**/*', async (route) => {
    const url = route.request().url();
    if (url.startsWith(origin)) return route.continue();
    return route.abort();
  });
  const page = await context.newPage();
  const errors = [];
  page.on('pageerror', (error) => errors.push(error.message));
  await page.goto(origin + '/admin/login.php');
  await page.locator('[name=email]').fill('admin@example.test');
  // Keep this aligned with the disposable demo seed fixture.
  await page.locator('[name=password]').fill('DemoRepair2026!');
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
    const rendered = document.querySelectorAll('#branch-shared-map .rt-map-pin-wrap').length;
    return expected === 0 || rendered === expected;
  });
  const suffix = Date.now().toString(36).toUpperCase();
  const code = 'QZ-' + suffix.slice(-8);
  const name = 'Browser Branch ' + suffix;
  await page.locator('[name=branch_code]').fill(code);
  await page.locator('[name=branch_name]').fill(name);
  await page.locator('[name=address]').fill('Sogod, Southern Leyte');
  await page.locator('[name=phone]').fill('+63 900 000 0000');
  await page.locator('[name=email]').fill('qa.branch@example.test');
  await page.locator('[name=manager_full_name]').fill('Browser Initial Manager');
  await page.locator('[name=manager_email]').fill('browser.initial.manager@example.test');
  await page.locator('[name=latitude]').fill('10.0100000');
  await page.locator('[name=longitude]').fill('124.0100000');
  // Bypass browser-only number constraints to exercise the server-side range validator.
  await page.locator('form.staff-form').evaluate((form) => { form.noValidate = true; });
  await page.locator('[name=latitude]').fill('91');
  await page.locator('[name=longitude]').fill('124');
  await page.getByRole('button', { name: 'Review branch' }).click();
  await page.getByRole('alert').getByText('Latitude must be -90 to 90 and longitude -180 to 180.').waitFor();
  await page.screenshot({ path: 'branch-invalid-coordinates-1440.png', fullPage: true });
  await page.locator('[name=latitude]').fill('10.0100000');
  await page.locator('[name=longitude]').fill('124.0100000');
  await page.screenshot({ path: 'branch-create-dialogue-1440.png', fullPage: true });
  await page.getByRole('button', { name: 'Review branch' }).click();
  await page.getByRole('heading', { name: 'Review branch setup' }).waitFor();
  await page.screenshot({ path: 'branch-review-dialogue-1440.png', fullPage: true });
  await page.getByRole('button', { name: 'Create branch and appoint manager' }).click();
  await page.getByRole('status').getByText('Branch created and initial Branch Manager appointed.').waitFor();
  assert(await page.locator('#branch-manager-activation-link').inputValue(), 'Initial manager activation link must be shown once.');
  await page.locator('tr').filter({ hasText: code }).waitFor();
  await page.getByRole('heading', { name: 'Branch map' }).waitFor();
  const sharedMap = page.locator('#branch-shared-map');
  await sharedMap.waitFor();
  assert.equal(await sharedMap.getAttribute('data-branch-count'), String(initialMappedCount + 1));
  assert.equal(await page.locator('.branch-map-list li').count(), initialMappedCount + 1);
  await page.waitForFunction((expected) =>
    document.querySelectorAll('#branch-shared-map .rt-map-pin-wrap').length === expected,
    initialMappedCount + 1);
  assert.equal(await page.locator('#branch-shared-map .rt-map-pin-wrap').count(),
    initialMappedCount + 1, 'Interactive map should render every verified branch marker');
  const branchIndex = await page.locator('.branch-map-list li').evaluateAll((items, target) =>
    items.findIndex((item) => item.innerText.includes(target)), name);
  assert(branchIndex >= 0, 'New branch is missing from the mapped-branch list');
  const createdBranchPin = page.locator('#branch-shared-map .rt-map-pin-wrap')
    .filter({ has: page.locator('.rt-map-pin').filter({ hasText: code.slice(0, 2) }) });
  assert.equal(await createdBranchPin.count(), 1,
    'The new branch must have one identifiable map marker');
  // Click the visible marker surface; Leaflet handles the bubbled click on its icon.
  const markerSurface = createdBranchPin.locator('.rt-map-pin');
  await markerSurface.click({ force: true });
  await page.locator('#branch-shared-map .leaflet-popup-content').getByText(name).waitFor();
  assert((await page.locator('#branch-shared-map .leaflet-popup-content').textContent()).includes(name),
    'Map marker popup should show the newly created branch name');
  assert.equal(await page.locator('.branch-shared-map .branch-map-fallback').count(), 0,
    'Successful map initialization should remove the fallback message');
  assert((await page.locator('.branch-map-list').textContent()).includes(name));
  await page.screenshot({ path: 'branch-shared-map-single-1440.png', fullPage: true });
  // Branches without verified coordinates remain listed but are excluded from map pins.
  const missingCode = 'QA-' + (Date.now() + 1).toString(36).slice(-8).toUpperCase();
  await page.locator('[name=branch_code]').fill(missingCode);
  await page.locator('[name=branch_name]').fill('Unmapped Branch');
  await page.locator('[name=address]').fill('Sogod, Southern Leyte');
  await page.locator('[name=manager_full_name]').fill('Unmapped Branch Manager');
  await page.locator('[name=manager_email]').fill('unmapped.manager@example.test');
  await page.locator('[name=latitude]').fill('');
  await page.locator('[name=longitude]').fill('');
  await page.getByRole('button', { name: 'Review branch' }).click();
  await page.getByRole('button', { name: 'Create branch and appoint manager' }).click();
  await page.getByRole('status').getByText('Branch created and initial Branch Manager appointed.').waitFor();
  await page.locator('tr').filter({ hasText: missingCode }).getByText('Map location not set').waitFor();
  assert.equal(await sharedMap.getAttribute('data-branch-count'), String(initialMappedCount + 1), 'Unmapped branch must not add a marker');
  await page.screenshot({ path: 'branch-missing-coordinates-1440.png', fullPage: true });
  // A second verified branch must add a second marker/list entry to the same map.
  const secondCode = 'QA-' + (Date.now() + 2).toString(36).slice(-8).toUpperCase();
  await page.locator('[name=branch_code]').fill(secondCode);
  await page.locator('[name=branch_name]').fill('Second Mapped Branch');
  await page.locator('[name=address]').fill('Southern Leyte');
  await page.locator('[name=manager_full_name]').fill('Second Mapped Manager');
  await page.locator('[name=manager_email]').fill('second.mapped.manager@example.test');
  await page.locator('[name=latitude]').fill('10.0100000');
  await page.locator('[name=longitude]').fill('124.0100000');
  await page.getByRole('button', { name: 'Review branch' }).click();
  await page.getByRole('button', { name: 'Create branch and appoint manager' }).click();
  await page.getByRole('status').getByText('Branch created and initial Branch Manager appointed.').waitFor();
  assert.equal(await sharedMap.getAttribute('data-branch-count'), String(initialMappedCount + 2));
  assert.equal(await page.locator('.branch-map-list li').count(), initialMappedCount + 2);
  await page.waitForFunction((expected) =>
    document.querySelectorAll('#branch-shared-map .rt-map-pin-wrap').length === expected,
    initialMappedCount + 2);
  assert.equal(await page.locator('#branch-shared-map .rt-map-pin-wrap').count(),
    initialMappedCount + 2, 'One shared map should render all verified branch markers');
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
  assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
    'Branch directory overflows at 320px');
  assert.deepEqual(errors, []);
  const invalid = await page.request.post(origin + '/admin/branches.php', {
    form: { csrf_token: 'invalid', intent: 'review' },
  });
  assert.equal(invalid.status(), 403);
  console.log('PASS: admin branch create/review/update/deactivate/reactivate, coordinate validation, shared multi-branch map, CSRF and mobile layout.');
} finally {
  await browser.close();
}
