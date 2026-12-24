import assert from 'node:assert/strict';
import fs from 'node:fs';
import { chromium } from 'playwright-core';

const base = process.env.REPAIRTRACK_TEST_URL;
const site = process.env.REPAIRTRACK_TEST_SITE;
assert(base && site && ['localhost', '127.0.0.1'].includes(new URL(base).hostname));
const fixture = JSON.parse(fs.readFileSync(site + '/tests/workspace-fixture.json', 'utf8'));
const browser = await chromium.launch({
  executablePath: process.env.CHROME_PATH || process.cwd() + '/qa/chromium',
  args: ['--no-sandbox'],
  env: { ...process.env, LD_LIBRARY_PATH: process.cwd() + '/qa' },
});
const results = [];
async function localOnly(context) {
  await context.route('**/*', route => route.request().url().startsWith(base)
    ? route.continue() : route.abort());
}
async function managerContext(storageState) {
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, ...(storageState ? { storageState } : {}) });
  await localOnly(context);
  const page = await context.newPage();
  page.setDefaultTimeout(15000);
  if (!storageState) {
    await page.goto(base + '/admin/login.php');
    await page.locator('#email').fill('manager.console@example.test');
    await page.locator('#password').fill('ConsoleDemo2026!');
    await page.getByRole('button', { name: 'Login', exact: true }).click();
    await page.waitForURL('**/staff_home.php');
  }
  return { context, page };
}
async function openDevice(page) {
  await page.goto(base + '/admin/staff_home.php?view=queue&q=WORK-5');
  const link = page.getByRole('link', { name: 'Open device', exact: true }).first();
  await link.waitFor();
  await link.click();
  return link;
}
try {
  const { context, page } = await managerContext();
  const state = await context.storageState();
  fs.writeFileSync(process.env.RUNNER_TEMP + '/phase3-manager-storage-state.json', JSON.stringify(state), { mode: 0o600 });
  const trigger = await openDevice(page);
  await page.locator('.rt-drawer[role="dialog"]').waitFor({ state: 'visible' });
  const initialFocusInside = await page.evaluate(() => {
    const dialog = document.querySelector('.rt-drawer[role="dialog"]');
    return !!dialog && dialog.contains(document.activeElement);
  });
  let focusEscaped = !initialFocusInside;
  for (let i = 0; i < 12; i++) {
    await page.keyboard.press('Tab');
    const inside = await page.evaluate(() => {
      const dialog = document.querySelector('.rt-drawer[role="dialog"]');
      return !!dialog && dialog.contains(document.activeElement);
    });
    if (!inside) focusEscaped = true;
  }
  let shiftTabEscaped = false;
  for (let i = 0; i < 8; i++) {
    await page.keyboard.press('Shift+Tab');
    const inside = await page.evaluate(() => {
      const dialog = document.querySelector('.rt-drawer[role="dialog"]');
      return !!dialog && dialog.contains(document.activeElement);
    });
    if (!inside) shiftTabEscaped = true;
  }
  await page.keyboard.press('Escape');
  const escapeRestoredFocus = await trigger.evaluate(el => document.activeElement === el);
  await openDevice(page);
  await page.locator('#rt-drawer[role="dialog"], .rt-drawer[role="dialog"]').waitFor({ state: 'visible' });
  await page.locator('#rt-drawer-close').click();
  const closeButtonRestoredFocus = await trigger.evaluate(el => document.activeElement === el);
  assert.equal(initialFocusInside, true, 'Drawer must move focus inside when opened');
  assert.equal(focusEscaped, false, 'Tab must remain inside the drawer');
  assert.equal(shiftTabEscaped, false, 'Shift+Tab must remain inside the drawer');
  assert.equal(escapeRestoredFocus, true, 'Escape must close the drawer and restore focus');
  assert.equal(closeButtonRestoredFocus, true, 'Close button must restore focus to its trigger');
  results.push({ area: 'drawer-focus', initialFocusInside, focusEscaped, shiftTabEscaped, escapeRestoredFocus, closeButtonRestoredFocus });
  await context.close();

  // A successful drawer mutation must not be replayed or hidden when only the
  // background list refresh fails.
  {
    const { context: refreshContext, page: refreshPage } = await managerContext(state);
    let backgroundRefreshRequests = 0;
    let devicePostRequests = 0;
    refreshPage.on('request', request => {
      if (new URL(request.url()).pathname.endsWith('/admin/device.php') && request.method() === 'POST') {
        devicePostRequests++;
      }
    });
    await refreshPage.route('**/admin/staff_home.php*', async route => {
      if (route.request().resourceType() === 'fetch') {
        backgroundRefreshRequests++;
        return route.fulfill({ status: 500, contentType: 'text/plain', body: 'controlled refresh failure' });
      }
      return route.continue();
    });
    await openDevice(refreshPage);
    const assignmentForm = refreshPage.locator('#rt-drawer-body form').filter({
      has: refreshPage.locator('button[name="intent"][value="review"]'),
    }).first();
    const technicianSelect = assignmentForm.locator('#technician');
    const technicianValue = await technicianSelect.locator('option:not([disabled]):not([value=""])').first().getAttribute('value');
    assert(technicianValue, 'Manager fixture must provide an available technician for drawer mutation regression');
    await technicianSelect.selectOption(technicianValue);
    await assignmentForm.locator('button[name="intent"][value="review"]').click();
    await refreshPage.getByText('Review device change', { exact: true }).waitFor();
    await refreshPage.locator('#rt-drawer-body button[name="intent"][value="save"]').click();
    await refreshPage.getByText('The change was saved, but the work list could not be refreshed. Reload the page to see the latest updates.', { exact: true }).waitFor();
    assert.equal(devicePostRequests, 2, 'Drawer assignment review/save must be submitted exactly once each');
    assert.equal(backgroundRefreshRequests, 1, 'Only one background refresh should be attempted');
    assert.match(refreshPage.url(), /staff_home\.php/, 'A secondary refresh failure must not navigate away or replay the mutation');
    assert.equal(await refreshPage.locator('.rt-drawer[role="dialog"]').isVisible(), true, 'Drawer should remain usable after secondary refresh failure');
    results.push({ area: 'drawer-background-refresh', devicePostRequests, backgroundRefreshRequests, warningShown: true, mutationReplayed: false });
    await refreshContext.close();
  }

  const scenarios = [
    { name: 'offline-abort', action: route => route.abort() },
    { name: 'timeout-abort', action: async route => { await new Promise(resolve => setTimeout(resolve, 2500)); await route.abort(); } },
    { name: 'malformed-200', action: route => route.fulfill({ status: 200, contentType: 'text/plain', body: 'not a document' }) },
    ...[401, 403, 404, 429, 500].map(status => ({
      name: 'http-' + status,
      action: route => route.fulfill({
        status,
        contentType: 'text/html',
        body: '<!doctype html><html><head><title>Injected HTTP ' + status + '</title></head><body><main><h1>Injected HTTP ' + status + '</h1><p>Controlled error fixture</p></main></body></html>',
      }),
    })),
  ];
  for (const scenario of scenarios) {
    const { context: testContext, page: testPage } = await managerContext(state);
    await testPage.route('**/admin/device.php*', async route => {
      if (route.request().resourceType() !== 'fetch') return route.continue();
      await scenario.action(route);
    });
    await openDevice(testPage);
    if (scenario.name.startsWith('http-')) {
      await testPage.waitForURL('**/admin/device.php*', { timeout: 15000 });
      results.push({ area: 'drawer-network', scenario: scenario.name, fellBackToFullPage: true,
        finalUrl: testPage.url() });
    } else {
      await testPage.waitForURL('**/admin/device.php*', { timeout: 15000 });
      results.push({ area: 'drawer-network', scenario: scenario.name, fellBackToFullPage: true,
        finalUrl: testPage.url() });
    }
    await testContext.close();
  }
  const mapCases = [
    { name: 'offline-abort', action: route => route.abort(), expected: 'Could not download new tiles right now.' },
    { name: 'timeout-abort', action: async route => { await new Promise(resolve => setTimeout(resolve, 2500)); await route.abort(); }, expected: 'Could not download new tiles right now.' },
    { name: 'malformed-200', action: route => route.fulfill({ status: 200, contentType: 'text/plain', body: 'not-json' }), expected: 'Could not download new tiles right now.' },
    ...[401, 403, 404, 429, 500].map(status => ({
      name: 'http-' + status,
      action: route => route.fulfill({ status, contentType: 'application/json', body: JSON.stringify({ error: 'controlled HTTP ' + status }) }),
      expected: 'Could not download new tiles right now.',
    })),
  ];
  for (const scenario of mapCases) {
    const { context: mapContext, page: mapPage } = await managerContext(state);
    await mapPage.route('**/api/tiles.php*', route => route.abort());
    await mapPage.goto(base + '/admin/deliveries.php');
    await mapPage.locator('#manager-deliveries-map.leaflet-container').waitFor({ state: 'visible' });
    await mapPage.waitForTimeout(500);
    const offlineGridPresent = await mapPage.locator('#manager-deliveries-map .leaflet-tile').count() > 0;
    await mapPage.route('**/api/cache_viewport_tiles.php*', async route => {
      if (route.request().resourceType() !== 'fetch') return route.continue();
      await scenario.action(route);
    });
    await mapPage.getByRole('button', { name: 'Cache area offline' }).click();
    await mapPage.waitForFunction(() => {
      const el = document.querySelector('#manager-deliveries-status');
      const message = el?.textContent.trim() || '';
      return message === 'Could not download new tiles right now.' || message.startsWith('Offline cache ready:');
    });
    const message = (await mapPage.locator('#manager-deliveries-status').innerText()).trim();
    const falseSuccess = message.startsWith('Offline cache ready:');
    assert.equal(message, scenario.expected, 'Map-cache failure must be reported for ' + scenario.name);
    assert.equal(falseSuccess, false, 'Map-cache failure must never be shown as success for ' + scenario.name);
    results.push({
      area: 'map-cache-network',
      scenario: scenario.name,
      offlineGridPresent,
      message,
      expectedFailureMessage: scenario.expected,
      falseSuccess,
    });
    await mapContext.close();
  }

  console.log('PHASE3_INTERACTION_AUDIT ' + JSON.stringify(results));
  console.log('PASS: Phase 3 interaction diagnostics completed; findings are reported rather than silently treated as conformance.');
} finally {
  await browser.close();
}
