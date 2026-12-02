import assert from 'node:assert/strict';
import { chromium } from 'playwright-core';

const origin = process.env.REPAIRTRACK_TEST_URL;
const site = process.env.REPAIRTRACK_TEST_SITE;
assert(origin && ['localhost', '127.0.0.1'].includes(new URL(origin).hostname));
assert(site, 'REPAIRTRACK_TEST_SITE is required');

const browser = await chromium.launch({
  executablePath: process.env.CHROME_PATH || process.cwd() + '/qa/chromium',
  args: ['--no-sandbox'],
  env: { ...process.env, LD_LIBRARY_PATH: process.cwd() + '/qa' },
});

// Use the viewer fixture account so this extra visual test does not exhaust the
// manager account's five-attempt login throttle before later workflow tests.
async function login(context) {
  await context.route('**/*', route =>
    route.request().url().startsWith(origin) ? route.continue() : route.abort()
  );
  const page = await context.newPage();
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  await page.goto(origin + '/admin/login.php');
  await page.locator('[name=email]').fill('viewer.console@example.test');
  await page.locator('[name=password]').fill('ConsoleDemo2026!');
  await page.getByRole('button', { name: 'Login', exact: true }).click();
  await page.waitForURL('**/staff_home.php');
  await page.goto(origin + '/admin/staff_home.php?view=queue');
  return { page, errors };
}

try {
  const normalContext = await browser.newContext({
    viewport: { width: 1440, height: 960 },
    reducedMotion: 'no-preference',
  });
  const normal = await login(normalContext);
  const page = normal.page;

  const initialRail = await page.locator('.rt-side').evaluate(side => ({
    width: getComputedStyle(side).width,
    transitionDuration: getComputedStyle(side).transitionDuration,
    contentOffset: getComputedStyle(document.body).paddingInlineStart,
  }));
  assert.equal(initialRail.width, '264px');
  assert(initialRail.transitionDuration.split(',').every(value => Number.parseFloat(value) === 0),
    'Sidebar rail must not animate its width');

  await page.locator('#rt-rail').click();
  await page.waitForFunction(() => document.documentElement.dataset.rail === 'narrow');
  const narrow = await page.locator('.rt-side').evaluate(side => ({
    width: getComputedStyle(side).width,
    contentOffset: getComputedStyle(document.body).paddingInlineStart,
    transitionDuration: getComputedStyle(side).transitionDuration,
  }));
  assert.equal(narrow.width, '76px');
  assert.equal(narrow.contentOffset, '76px');
  assert(narrow.transitionDuration.split(',').every(value => Number.parseFloat(value) === 0));

  await page.locator('#rt-rail').click();
  await page.waitForFunction(() => document.documentElement.dataset.rail === 'wide');
  const wide = await page.locator('.rt-side').evaluate(side => ({
    width: getComputedStyle(side).width,
    contentOffset: getComputedStyle(document.body).paddingInlineStart,
  }));
  assert.equal(wide.width, '264px');
  assert.equal(wide.contentOffset, '264px');

  // Phase 5: verify the staff shell at every target viewport, not just desktop/mobile.
  for (const width of [1440, 1024, 768, 390, 320]) {
    await page.setViewportSize({ width, height: 900 });
    const layout = await page.evaluate(() => ({
      documentWidth: document.documentElement.scrollWidth,
      viewportWidth: innerWidth,
      sideDisplay: getComputedStyle(document.querySelector('.rt-side')).display,
      dockDisplay: getComputedStyle(document.querySelector('.rt-dock')).display,
    }));
    assert(layout.documentWidth <= layout.viewportWidth,
      'Staff shell overflows at ' + width + 'px');
    if (width <= 767) {
      assert.equal(layout.sideDisplay, 'none', 'Mobile sidebar should be hidden at ' + width + 'px');
      assert.notEqual(layout.dockDisplay, 'none', 'Mobile dock should be visible at ' + width + 'px');
    } else {
      assert.notEqual(layout.sideDisplay, 'none', 'Desktop/tablet sidebar should remain visible at ' + width + 'px');
      assert.equal(layout.dockDisplay, 'none', 'Mobile dock should be hidden at ' + width + 'px');
    }
  }
  await page.setViewportSize({ width: 1440, height: 960 });

  const firstLink = page.locator('.rt-side nav a').first();
  await firstLink.hover();
  await page.waitForFunction(() => {
    const link = document.querySelector('.rt-side nav a');
    if (!link) return false;
    const transform = new DOMMatrix(getComputedStyle(link).transform);
    return Math.abs(transform.m41 - 2) < 0.1;
  });
  const hover = await firstLink.evaluate(link => ({
    transform: getComputedStyle(link).transform,
    duration: getComputedStyle(link).transitionDuration,
  }));
  assert(hover.duration.includes('0.12s'), 'Navigation hover should use the shared fast duration');
  assert.notEqual(hover.transform, 'none');

  // A fresh document resets the browser's sequential-focus starting point after the rail-button clicks.
  await page.goto(origin + '/admin/staff_home.php?view=queue');
  await page.keyboard.press('Tab');
  assert.equal(await page.evaluate(() => document.activeElement.className), 'rt-skip',
    'First keyboard stop should be the skip link');
  await page.keyboard.press('Tab');
  const focusedNavigation = await page.evaluate(() => {
    const active = document.activeElement;
    const style = getComputedStyle(active);
    return {
      isNavigationLink: !!active.closest('.rt-side nav'),
      outlineStyle: style.outlineStyle,
      outlineWidth: style.outlineWidth,
    };
  });
  assert.equal(focusedNavigation.isNavigationLink, true);
  assert.notEqual(focusedNavigation.outlineStyle, 'none');
  assert.equal(focusedNavigation.outlineWidth, '3px');

  const operationalCard = page.locator('.dashboard-card').first();
  const searchButton = page.locator('.console-search .secondary-btn');
  assert(await operationalCard.count() > 0, 'Operational dashboard card fixture is missing');
  assert(await searchButton.count() === 1, 'Search action fixture is missing');
  const p2CardStyles = await operationalCard.evaluate(element => {
    const style = getComputedStyle(element);
    return { properties: style.transitionProperty, durations: style.transitionDuration };
  });
  assert.equal(p2CardStyles.properties, 'border-color, background-color, box-shadow');
  assert(p2CardStyles.durations.split(',').every(value => value.trim() === '0.16s'));
  const p2ButtonStyles = await searchButton.evaluate(element => {
    const style = getComputedStyle(element);
    return { properties: style.transitionProperty, durations: style.transitionDuration };
  });
  assert(p2ButtonStyles.properties.includes('filter'));
  assert(p2ButtonStyles.durations.split(',').every(value => ['0.16s', '0.12s'].includes(value.trim())));
  await searchButton.hover();
  assert.equal(await searchButton.evaluate(element => getComputedStyle(element).transform), 'none',
    'Operational search action must not jump on hover');

  await page.screenshot({ path: site + '/staff-motion-shell-desktop.png', fullPage: true });
  await page.setViewportSize({ width: 390, height: 844 });
  assert(await page.locator('.rt-dock').isVisible());
  assert.equal(await page.locator('.rt-side').isVisible(), false);
  await page.screenshot({ path: site + '/staff-motion-shell-mobile.png', fullPage: true });
  assert.deepEqual(normal.errors, []);
  await normalContext.close();

  const reducedContext = await browser.newContext({
    viewport: { width: 1440, height: 960 },
    reducedMotion: 'reduce',
  });
  const reduced = await login(reducedContext);
  const reducedLink = reduced.page.locator('.rt-side nav a').first();
  await reducedLink.hover();
  const reducedStyles = await reducedLink.evaluate(link => ({
    duration: getComputedStyle(link).transitionDuration,
    transform: getComputedStyle(link).transform,
    railDuration: getComputedStyle(document.querySelector('.rt-side')).transitionDuration,
  }));
  assert(reducedStyles.duration.split(',').every(value => Number.parseFloat(value) === 0));
  assert.equal(reducedStyles.transform, 'none');
  assert(reducedStyles.railDuration.split(',').every(value => Number.parseFloat(value) === 0));
  const reducedMotionStyles = await reduced.page.evaluate(() => ({
    card: getComputedStyle(document.querySelector('.dashboard-card')).transitionDuration,
    button: getComputedStyle(document.querySelector('.console-search .secondary-btn')).transitionDuration,
    buttonTransform: getComputedStyle(document.querySelector('.console-search .secondary-btn')).transform,
  }));
  assert(reducedMotionStyles.card.split(',').every(value => Number.parseFloat(value) === 0));
  assert(reducedMotionStyles.button.split(',').every(value => Number.parseFloat(value) === 0));
  assert.equal(reducedMotionStyles.buttonTransform, 'none');

  await reduced.page.setViewportSize({ width: 390, height: 844 });
  const dockDuration = await reduced.page.locator('.rt-dock a').first()
    .evaluate(link => getComputedStyle(link).transitionDuration);
  assert(dockDuration.split(',').every(value => Number.parseFloat(value) === 0));
  await reduced.page.screenshot({ path: site + '/staff-motion-reduced-mobile.png', fullPage: true });
  assert.deepEqual(reduced.errors, []);
  await reducedContext.close();

  console.log('PASS: rail width snaps with aligned content offset; pointer hover uses shared timing; keyboard focus remains visible; reduced motion removes movement and transitions; desktop/mobile screenshots captured.');
} finally {
  await browser.close();
}
