import assert from 'node:assert/strict';
import { chromium } from 'playwright-core';
import { mkdirSync } from 'node:fs';

const base = 'http://127.0.0.1:8742';
const browser = await chromium.launch({ channel: 'chrome' });
const screenshots = process.env.RUNNER_TEMP + '/repairtrack-intake-screens';
mkdirSync(screenshots, { recursive: true });

async function checkIntakeFieldSizing(page, label) {
  const sizes = await page.locator(
    '#customer-search, #intake-entry input:not([type=hidden]):not([type=checkbox]):not([type=radio]), ' +
    '#intake-entry select, #intake-entry textarea'
  ).evaluateAll(elements => elements
    .filter(element => element.getClientRects().length > 0)
    .map(element => ({
      name: element.name || element.id,
      height: element.getBoundingClientRect().height,
    })));
  assert(sizes.length > 0, label + ': no visible form controls found');
  assert(sizes.every(item => item.height >= 44),
    label + ': form control below 44px: ' + JSON.stringify(sizes));
}

try {
  for (const javaScriptEnabled of [true, false]) {
    const page = await browser.newPage({ javaScriptEnabled, reducedMotion: 'reduce' });
    const unauthenticatedSuggestion = await page.request.get(base + '/admin/intake_suggestions.php?kind=make&q=Te');
  assert.equal(unauthenticatedSuggestion.status(), 401,
    'Expired or missing sessions receive a JSON 401 rather than a login redirect.');
  assert((unauthenticatedSuggestion.headers()['content-type'] || '').includes('application/json'),
    'Unauthenticated suggestion response must use JSON content type.');
  assert.equal(unauthenticatedSuggestion.headers()['location'], undefined,
    'Unauthenticated suggestion requests must not redirect to an HTML login page.');
  await page.route('**/*', route =>
      route.request().url().startsWith(base + '/') ? route.continue() : route.abort()
    );
    await page.goto(base + '/admin/login.php');
    const account = javaScriptEnabled
      ? { email: 'canonical.issuer@example.test', password: 'CanonicalIssuer2026!', home: '**/staff_home.php' }
      : { email: 'demo.user2@example.test', password: 'DemoRepair2026!', home: '**/staff_home.php' };
    await page.locator('#email').fill(account.email);
    await page.locator('#password').fill(account.password);
    await page.getByRole('button', { name: 'Login', exact: true }).click();
    await page.waitForURL(account.home, { waitUntil: 'domcontentloaded' });
    let intakeOpener = null;
    if (javaScriptEnabled) {
      await page.goto(base + '/admin/staff_home.php');
      intakeOpener = page.getByRole('link', { name: 'New intake', exact: true }).first();
      await intakeOpener.click();
      const dialog = page.locator('#rt-page-modal');
      await assert.doesNotReject(() => dialog.waitFor({ state: 'visible' }));
      assert.equal(await dialog.evaluate(element => element.open), true,
        'New intake must open in the workspace modal.');
      assert.equal(new URL(page.url()).pathname, '/admin/staff_home.php',
        'Opening intake must not navigate away from the workbench.');
    } else {
      await page.goto(base + '/admin/intake_create.php');
    }
    const search = page.locator('#customer-search');
    const customer = page.locator('#customer-id');
    const formKey = await page.locator('[name=form_key]').inputValue();
    await page.screenshot({ path: screenshots + '/intake-customer-search-' + (javaScriptEnabled ? 'js' : 'no-js') + '-1280.png', fullPage: true });
    for (const width of [390, 320]) {
      await page.setViewportSize({ width, height: 850 });
      await checkIntakeFieldSizing(page, 'Customer step at ' + width + 'px');
      await page.screenshot({ path: screenshots + '/intake-customer-step-' + width + '-' + (javaScriptEnabled ? 'js' : 'no-js') + '.png', fullPage: true });
    }
    await page.setViewportSize({ width: 1280, height: 850 });
    await search.fill('Demo Customer 01');
    await search.press('Enter');
    await customer.selectOption('1');
    await page.getByRole('button', { name: 'Check selected customer' }).click();
    const repairStatus = page.getByText(/No ongoing repair was found for this customer in your assigned active branches|This customer already has an ongoing repair/);
    await repairStatus.waitFor({ state: 'visible' }).catch(async () => {
      throw new Error('Customer check did not render an active-repair status. Page text: ' + (await page.locator('body').innerText()).slice(0, 2500));
    });
    assert.equal(await customer.inputValue(), '1', 'Selected customer persists after active-repair lookup.');
    if (javaScriptEnabled) {
      await page.locator('[data-step-next]').click();
      for (const width of [390, 320]) {
        await page.setViewportSize({ width, height: 850 });
        await checkIntakeFieldSizing(page, 'Device step at ' + width + 'px');
        await page.screenshot({ path: screenshots + '/intake-device-step-' + width + '-js.png', fullPage: true });
      }
      await page.setViewportSize({ width: 1280, height: 850 });
    }
    assert(await page.locator('[name=make]').getAttribute('list'), 'Make field exposes a native suggestion list.');
    assert(await page.locator('[name=model]').getAttribute('list'), 'Model field exposes a native suggestion list.');
    if (javaScriptEnabled) {
      const suggestionResponsePromise = page.waitForResponse(response =>
        response.url().includes('/admin/intake_suggestions.php') && response.status() === 200
      );
      await page.locator('[name=make]').fill('Te');
      const suggestionResponse = await suggestionResponsePromise;
      const suggestionPayload = await suggestionResponse.json();
      assert(Array.isArray(suggestionPayload.suggestions), 'Suggestion endpoint returns a bounded JSON list.');
    }
    await page.locator('[name=make]').fill('Unlisted Browser Test Manufacturer');
    await page.locator('[name=model]').fill('Prototype Model 9000');
    await page.screenshot({ path: screenshots + '/intake-device-details-' + (javaScriptEnabled ? 'js' : 'no-js') + '-1280.png', fullPage: true });
    await page.locator('[value=add-device]').click();
    await page.locator('[name="extra_devices[0][model]"]').fill('Second laptop');
    if (javaScriptEnabled) await page.locator('[data-step-back]').click();
    await search.fill('No matching person test');
    await page.getByRole('button', { name: 'Search', exact: true }).click();
    await page.getByText('No matching customers. Try a different name or contact.')
      .waitFor({ state: 'visible' });
    assert.equal(await customer.inputValue(), '1');
    assert.equal(await page.locator('[name=form_key]').inputValue(), formKey);
    assert.equal(await page.locator('[name=make]').inputValue(), 'Unlisted Browser Test Manufacturer');
    assert.equal(await page.locator('[name=model]').inputValue(), 'Prototype Model 9000');
    assert.equal(await page.locator('[name="extra_devices[0][model]"]').inputValue(), 'Second laptop');
    assert.equal(new URL(page.url()).search, '');
    if (javaScriptEnabled) {
      await page.locator('#rt-page-modal button[data-rt-modal-close]').click();
      assert.equal(await page.locator('#rt-page-modal').evaluate(element => element.open), false,
        'Intake modal close button must close the dialog.');
      assert.equal(await intakeOpener.evaluate(element => element === document.activeElement), true,
        'Closing intake must restore focus to the New intake opener.');
    }
    await page.close();
    console.log('Passed customer lookup with two unfinished devices, JS enabled: ' + javaScriptEnabled);
  }
} finally {
  await browser.close();
}
