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
    await page.getByRole('heading', { name: 'A little preparation makes check-in smoother.' }).isVisible()
  );
  await page.getByText('Can I track a repair online yet?', { exact: true }).click();
  assert(
    await page.getByText('Ask your branch for a private tracking code', { exact: false }).isVisible()
  );
  assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
  assert(await page.locator('#site-nav').isVisible());
  await page.screenshot({ path: site + '/home-mobile.png', fullPage: true });

  // Standalone customer tracking shares the landing-page visual system and
  // keeps its server-rendered credential form usable without JavaScript.
  await page.goto(url + '/track.php');
  assert(await page.locator('.tracking-site-header').isVisible());
  assert(await page.locator('.tracking-intro').isVisible());
  assert(await page.locator('#tracking-form').isVisible());
  assert.equal(await page.locator('body').getAttribute('class'),
    'landing-body public-body tracking-page-body');
  for (const width of [320, 390, 768, 1440]) {
    await page.setViewportSize({ width, height: 900 });
    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
      'Standalone tracking horizontal overflow at ' + width);
  }
  await page.setViewportSize({ width: 390, height: 844 });
  await page.screenshot({ path: site + '/tracking-mobile.png', fullPage: true });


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

  // Exercise the JavaScript-enhanced customer lessons and route tour. These
  // fictional practice actions must not navigate or submit to the live app.
  const learning = await pageFor({ viewport: { width: 390, height: 844 } });
  await learning.goto(url + '/learn.php');
  const tour = learning.locator('dialog.rt-tour-card');
  await tour.waitFor({ state: 'visible' });
  await tour.getByRole('button', { name: 'Next' }).click();
  await tour.getByRole('button', { name: 'Next' }).click();
  await tour.getByRole('button', { name: 'Finish' }).click();
  await tour.waitFor({ state: 'detached' });
  assert(await learning.getByRole('button', { name: 'Interactive Tour' }).isVisible());

  const learningUrl = learning.url();
  await learning.getByRole('button', { name: 'Start practice' }).click();
  await learning.getByLabel('Tracking code').fill('A3F90');
  await learning.getByLabel('Portal PIN').fill('2468');
  await learning.locator('.practice-form button[type="submit"]').click();
  await learning.locator('.practice-result').waitFor({ state: 'visible' });
  await learning.locator('.practice-step:not([hidden]) .practice-next').click();
  await learning.locator('.practice-step:not([hidden]) [data-answer="correct"]').click();
  await learning.locator('.practice-step:not([hidden]) .practice-next').click();
  await learning.locator('.practice-step:not([hidden]) .practice-back').click();
  assert(await learning.locator('.practice-step:not([hidden]) h3').getByText('Read each device separately').isVisible());
  await learning.locator('.practice-step:not([hidden]) .practice-next').click();
  await learning.locator('.practice-step:not([hidden]) [data-answer="correct"]').click();
  await learning.locator('.practice-step:not([hidden]) .practice-next').click();
  await learning.locator('#practice-complete').waitFor({ state: 'visible' });
  assert.equal(await learning.locator('#practice-progress-label').textContent(), 'All steps complete');
  assert.equal(learning.url(), learningUrl, 'Fictional learning practice must not navigate or submit live data.');
  await learning.close();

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

  // Staff sign-in links leave the landing page and use the canonical login route.
  assert.equal(await motion.locator('#staff-login-dialog').count(), 0,
    'The landing page must not render a staff login modal.');
  const staffOpener = motion.locator('a[href="admin/login.php"]').first();
  await staffOpener.click();
  await motion.locator('#admin-login-form').waitFor({ state: 'visible' });
  assert.equal(new URL(motion.url()).pathname, '/admin/login.php',
    'Staff sign-in must navigate to the standalone login page.');

  // Keep direct login available as a no-JS/auth-redirect fallback.
  await motion.goto(url + '/admin/login.php');
  await motion.locator('#admin-login-form').waitFor({ state: 'visible' });
  assert.equal(new URL(motion.url()).pathname, '/admin/login.php');
  for (const width of [320, 390, 768, 1440]) {
    await motion.setViewportSize({ width, height: 900 });
    assert(await motion.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
      'Staff sign-in horizontal overflow at ' + width);
    assert(await motion.locator('#login-view').evaluate(el => el.getBoundingClientRect().width <= innerWidth),
      'Staff sign-in panel exceeds viewport at ' + width);
  }
  const reveal = motion.locator('#show-password');
  await reveal.waitFor({ state: 'visible' });
  assert.equal(await motion.locator('#password').getAttribute('type'), 'password');
  await reveal.click();
  assert.equal(await motion.locator('#password').getAttribute('type'), 'text');
  assert.equal(await reveal.getAttribute('aria-pressed'), 'true');
  await reveal.click();
  assert.equal(await motion.locator('#password').getAttribute('type'), 'password');
  await motion.goto(url + '/index.php');
  for (const width of [320, 360, 390, 414, 600, 760, 768, 900, 1024, 1280, 1440]) {
    await motion.setViewportSize({ width, height: 900 });
    const pageOverflow = await motion.evaluate(() => ({
      scrollWidth: document.documentElement.scrollWidth,
      viewportWidth: innerWidth,
      offenders: [...document.querySelectorAll('body *')].filter(el => {
        const r = el.getBoundingClientRect(), style = getComputedStyle(el);
        return !el.closest('[aria-hidden="true"]') && r.width > 0 && style.position !== 'fixed' &&
          (r.left < -1 || r.right > innerWidth + 1);
      }).slice(0, 10).map(el => ({
        tag: el.tagName, className: typeof el.className === 'string' ? el.className : '',
        left: Math.round(el.getBoundingClientRect().left), right: Math.round(el.getBoundingClientRect().right),
        width: Math.round(el.getBoundingClientRect().width), position: getComputedStyle(el).position,
      })),
    }));
    assert(pageOverflow.scrollWidth <= pageOverflow.viewportWidth,
      'Landing page horizontal overflow at ' + width + ': ' + JSON.stringify(pageOverflow));
    const overflowing = await motion.evaluate(() => [...document.querySelectorAll('body *')]
      .filter(el => {
        const r = el.getBoundingClientRect();
        const s = getComputedStyle(el);
        const decorative = el.closest('[aria-hidden="true"]');
        return !decorative && r.width > 0 && s.position !== 'fixed' &&
          (r.left < -1 || r.right > innerWidth + 1);
      }).map(el => el.className?.baseVal || el.className || el.tagName).slice(0, 8));
    assert.equal(overflowing.length, 0,
      'Landing page elements extend beyond viewport at ' + width + ': ' + overflowing.join(', '));
  }
  // The repair journey and record presentation must retain their intended
  // card structure and responsive column changes at desktop, tablet and phone widths.
  assert.equal(await motion.locator('#repair-journey .journey-card').count(), 4);
  assert.equal(await motion.locator('#repair-record .record-list li').count(), 4);
  assert.equal(await motion.locator('#repair-record .record-panel-row').count(), 3);
  for (const [width, journeyColumns, recordColumns] of [
    [1440, 4, 2],
    [768, 2, 1],
    [390, 1, 1],
  ]) {
    await motion.setViewportSize({ width, height: 900 });
    const journeyCount = await motion.locator('#repair-journey .journey-grid')
      .evaluate(el => getComputedStyle(el).gridTemplateColumns.split(' ').length);
    const recordCount = await motion.locator('#repair-record')
      .evaluate(el => getComputedStyle(el).gridTemplateColumns.split(' ').length);
    assert.equal(journeyCount, journeyColumns, 'Repair journey layout at ' + width);
    assert.equal(recordCount, recordColumns, 'Repair record layout at ' + width);
    assert(await motion.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
      'Journey/record sections overflow at ' + width);
  }

  await motion.setViewportSize({ width: 1440, height: 900 });
  assert.equal(await motion.locator('.site-header').evaluate(el => getComputedStyle(el).position), 'sticky');
  assert.equal(await motion.locator('#services .process-card').first().evaluate(el => getComputedStyle(el).backgroundColor), 'rgb(255, 255, 255)');
  await motion.screenshot({ path: site + '/home-desktop.png', fullPage: true });
  await motion.setViewportSize({ width: 390, height: 844 });
  await motion.locator('.menu-toggle').click();
  assert.equal(await motion.locator('.menu-toggle').getAttribute('aria-expanded'), 'true');
  assert.equal(await motion.locator('.menu-toggle .sr-only').textContent(), 'Close navigation');
  await motion.keyboard.press('Escape');
  assert.equal(await motion.locator('.menu-toggle').getAttribute('aria-expanded'), 'false');
  assert.equal(await motion.locator('.menu-toggle .sr-only').textContent(), 'Open navigation');
  const landingPathBeforeTracking = new URL(motion.url()).pathname;
  const landingScrollBeforeTracking = await motion.evaluate(() => window.scrollY);
  const landingOverflowBeforeTracking = await motion.evaluate(() => document.body.style.overflow);
  await motion.locator('.hero-actions a[href="track.php"]').click();
  const trackingDialog = motion.locator('dialog.rt-pub-modal[open]');
  await trackingDialog.waitFor({ state: 'visible' });
  assert.equal(await trackingDialog.getAttribute('aria-labelledby'), 'rt-pub-modal-title',
    'The tracking dialog must expose its accessible title.');
  await trackingDialog.locator('#tracking-form').waitFor({ state: 'visible' });
  assert.equal(await motion.locator('#main').count(), 1,
    'The modal content must not duplicate the landing page main landmark ID.');
  assert.equal(await trackingDialog.locator('#tracking-code').count(), 1,
    'The full tracking credential form must render inside the landing-page modal.');
  assert.equal(await trackingDialog.locator('#portal-pin').count(), 1,
    'The modal must request the portal PIN for short tracking codes.');
  await trackingDialog.locator('#tracking-code').fill('ABCDE');
  await trackingDialog.locator('#portal-pin').fill('0000');
  await trackingDialog.getByRole('button', { name: 'View repair' }).click();
  await trackingDialog.locator('[role="alert"]').waitFor({ state: 'visible' });
  assert.equal(new URL(motion.url()).pathname, landingPathBeforeTracking,
    'A rejected lookup must remain inside the modal without navigating.');
  assert.equal(await trackingDialog.getByRole('link', { name: /open full tracking page/i }).count(), 0,
    'The modal must not offer a separate full-page tracking route.');
  assert.equal(new URL(motion.url()).pathname, landingPathBeforeTracking,
    'Opening tracking must not navigate away from the landing page.');
  assert(await trackingDialog.evaluate(el => el.getBoundingClientRect().width <= innerWidth),
    'Tracking dialog must fit the viewport.');
  assert.equal(await motion.evaluate(() => document.body.style.overflow), 'hidden',
    'Opening tracking must lock background scrolling.');
  await motion.setViewportSize({ width: 390, height: 844 });
  const mobileDialog = await trackingDialog.evaluate(el => {
    const rect = el.getBoundingClientRect();
    return { width: rect.width, height: rect.height, scrollable: getComputedStyle(el.querySelector('.rt-pub-modal-body')).overflowY };
  });
  assert(mobileDialog.width <= 390 && mobileDialog.height <= 844,
    'The tracking dialog must fit a mobile viewport.');
  assert.equal(mobileDialog.scrollable, 'auto',
    'The modal body must own scrolling on mobile.');
  await motion.keyboard.press('Tab');
  assert(await trackingDialog.evaluate(el => el.contains(document.activeElement)),
    'Keyboard focus must remain inside the open tracking dialog.');
  await motion.keyboard.press('Escape');
  await motion.waitForFunction(() => !document.querySelector('dialog.rt-pub-modal[open]'));
  await motion.waitForFunction((expected) => document.body.style.overflow === expected, landingOverflowBeforeTracking);
  assert.equal(new URL(motion.url()).pathname, landingPathBeforeTracking);
  assert.equal(await motion.evaluate(() => document.body.style.overflow), landingOverflowBeforeTracking,
    'Closing tracking must restore the original page scroll lock.');
  assert.equal(await motion.locator('dialog.rt-pub-modal').count(), 1);
  console.log('PASS: homepage FAQ, no-JS mobile navigation and reduced-motion video.');
} finally {
  await browser.close();
}
