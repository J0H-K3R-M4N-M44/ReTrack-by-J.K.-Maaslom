import assert from 'node:assert/strict';
import fs from 'node:fs';
import { chromium } from 'playwright-core';
const url = process.env.REPAIRTRACK_TEST_URL;
const site = process.env.REPAIRTRACK_TEST_SITE;
assert(url && ['localhost', '127.0.0.1'].includes(new URL(url).hostname));
const browser = await chromium.launch({
  executablePath: process.env.CHROME_PATH || process.cwd() + '/qa/chromium',
  args: ['--no-sandbox'],
  env: { ...process.env, LD_LIBRARY_PATH: process.cwd() + '/qa' },
});
async function pageFor(options = {}) {
  const context = await browser.newContext(options);
  await context.route('**/*', (r) =>
    r.request().url().startsWith(url) ? r.continue() : r.abort()
  );
  return context.newPage();
}
try {
  const page = await pageFor({ javaScriptEnabled: false, viewport: { width: 390, height: 844 } });
  await page.goto(url + '/index.php');
  assert(
    await page.getByRole('heading', { name: 'A few details make check-in easier.' }).isVisible()
  );
  await page.getByText('Can I track a repair online yet?', { exact: true }).click();
  assert(
    await page.getByText('Ask your branch for a private tracking code', { exact: false }).isVisible()
  );
  assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
  assert(await page.locator('#site-nav').isVisible());
  await page.screenshot({ path: site + '/home-mobile.png', fullPage: true });

  // Public learning route: server-rendered manual must remain available with
  // JavaScript disabled even though the interactive practice is enhanced.
  await page.goto(url + '/learn.php');
  await page.getByRole('heading', { name: 'Learn RepairTrack' }).waitFor();
  assert(await page.locator('#manual').isVisible(), 'Public manual is missing without JavaScript.');
  assert(await page.locator('#practice-start').isHidden(),
    'Interactive practice start control must not appear as an inert no-JS button.');
  assert(await page.locator('noscript').isVisible(),
    'No-JS practice explanation must be present.');
  for (const width of [390, 320, 1440]) {
    await page.setViewportSize({ width, height: 844 });
    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
      'Public learning route overflow at ' + width);
  }
  await page.setViewportSize({ width: 390, height: 844 });
  await page.screenshot({ path: site + '/learn-public-mobile.png', fullPage: true });

  const motion = await pageFor({
    reducedMotion: 'reduce',
    viewport: { width: 1440, height: 1000 },
  });
  let videos = 0;
  motion.on('request', (r) => {
    if (r.url().endsWith('.mp4')) videos++;
  });
  await motion.goto(url + '/index.php');
  assert.equal(videos, 0);

  // Staff sign-in is an embedded overlay; the hero remains scrollable beneath it.
  const staffOpener = motion.locator('[data-staff-login]').first();
  await staffOpener.click();
  const staffDialog = motion.locator('#staff-login-dialog');
  assert.equal(await staffDialog.evaluate(el => el.open), true);
  const loginFrame = motion.frameLocator('#staff-login-frame');
  await loginFrame.locator('#admin-login-form').waitFor({ state: 'visible' });
  assert.equal(await loginFrame.locator('body.login-embedded').count(), 1,
    'Sign-in must render in embedded mode, not as a second full login page.');
  assert.equal(await loginFrame.locator('.bg-video').count(), 0,
    'The standalone login background must not replace the hero backdrop.');
  const loginResponse = await motion.locator('#staff-login-frame').evaluate(frame =>
    new Promise(resolve => {
      if (frame.contentDocument?.readyState === 'complete') {
        resolve(frame.contentDocument.location.href);
        return;
      }
      frame.addEventListener('load', () => resolve(frame.contentDocument.location.href), { once: true });
    })
  );
  assert(loginResponse.includes('embed=1'), 'The iframe must use the embedded login endpoint.');
  await motion.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));
  await motion.waitForTimeout(100);
  assert((await motion.evaluate(() => window.scrollY)) > 0,
    'The landing page must remain scrollable while the login overlay is open.');
  assert.equal(await staffDialog.evaluate(el => el.open), true,
    'Scrolling the hero must not dismiss the login overlay.');
  await motion.locator('[data-close-staff-login]').click();
  assert.equal(await staffDialog.evaluate(el => el.open), false);
  assert.equal(await staffOpener.evaluate(el => el === document.activeElement), true,
    'Closing the login overlay must restore focus to its opener.');

  // The old direct login URL now returns to the hero and opens the same overlay.
  await motion.goto(url + '/admin/login.php');
  await motion.waitForURL('**/index.php?staff-login=1');
  assert.equal(await motion.locator('#staff-login-dialog').evaluate(el => el.open), true);
  await motion.frameLocator('#staff-login-frame').locator('#admin-login-form').waitFor({ state: 'visible' });
  await motion.locator('[data-close-staff-login]').click();
  assert.equal(await motion.locator('.site-header').evaluate(el => getComputedStyle(el).position), 'fixed');
  assert.equal(await motion.locator('#services .process-card').first().evaluate(el => getComputedStyle(el).backgroundColor), 'rgb(254, 243, 199)');
  await motion.screenshot({ path: site + '/home-desktop.png', fullPage: true });
  await motion.setViewportSize({ width: 390, height: 844 });
  await motion.locator('.menu-toggle').click();
  assert.equal(await motion.locator('.menu-toggle').getAttribute('aria-expanded'), 'true');
  await motion.keyboard.press('Escape');
  assert.equal(await motion.locator('.menu-toggle').getAttribute('aria-expanded'), 'false');
  console.log('PASS: homepage FAQ, no-JS mobile navigation and reduced-motion video.');
} finally {
  await browser.close();
}
