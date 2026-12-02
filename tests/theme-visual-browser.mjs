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

const themes = [
  { name: 'ember', panel: 'rgb(254, 243, 199)', text: 'rgb(28, 13, 2)', muted: 'rgb(91, 50, 21)', line: 'rgb(183, 121, 31)', soft: 'rgb(253, 230, 138)' },
  { name: 'tide', panel: 'rgb(18, 24, 40)', text: 'rgb(234, 240, 255)', muted: 'rgb(185, 197, 221)', line: 'rgb(82, 98, 124)', soft: 'rgb(32, 44, 65)' },
  { name: 'linen', panel: 'rgb(255, 254, 250)', text: 'rgb(36, 43, 51)', muted: 'rgb(89, 99, 110)', line: 'rgb(200, 205, 209)', soft: 'rgb(233, 237, 240)' },
];

try {
  const context = await browser.newContext({ viewport: { width: 1440, height: 960 } });
  await context.route('**/*', route =>
    route.request().url().startsWith(origin) ? route.continue() : route.abort()
  );
  const page = await context.newPage();
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));

  await page.goto(origin + '/admin/login.php');
  await page.locator('[name=email]').fill('manager.console@example.test');
  await page.locator('[name=password]').fill('ConsoleDemo2026!');
  await page.getByRole('button', { name: 'Login', exact: true }).click();
  await page.waitForURL('**/staff_home.php');

  for (const theme of themes) {
    await page.goto(origin + '/admin/staff_home.php?view=queue');
    await page.locator('#rt-menu summary').click();
    await page.locator('[data-rt-setting="theme"]').selectOption(theme.name);
    await page.waitForFunction(expected => {
      const field = document.querySelector('#queue-search');
      if (!field) return false;
      const style = getComputedStyle(field);
      return style.backgroundColor === expected.panel &&
        style.color === expected.text &&
        style.borderTopColor === expected.line;
    }, theme);
    await page.locator('#rt-menu summary').click();

    const form = await page.locator('#queue-search').evaluate(element => ({
      background: getComputedStyle(element).backgroundColor,
      color: getComputedStyle(element).color,
      border: getComputedStyle(element).borderTopColor,
    }));
    assert.deepEqual(form, {
      background: theme.panel,
      color: theme.text,
      border: theme.line,
    }, theme.name + ' queue search theme mismatch');

    await page.goto(origin + '/admin/staff_home.php?view=board');
    const board = await page.locator('.board-lane').first().evaluate(lane => {
      const card = lane.querySelector('.board-card');
      const secondary = lane.querySelector('h3 small');
      if (!card || !secondary) return null;
      return {
        laneBackground: getComputedStyle(lane).backgroundColor,
        laneText: getComputedStyle(lane).color,
        laneBorder: getComputedStyle(lane).borderTopColor,
        secondaryText: getComputedStyle(secondary).color,
        cardBackground: getComputedStyle(card).backgroundColor,
        cardText: getComputedStyle(card).color,
        cardBorder: getComputedStyle(card).borderTopColor,
      };
    });
    assert.deepEqual(board, {
      laneBackground: theme.panel,
      laneText: theme.text,
      laneBorder: theme.line,
      secondaryText: theme.muted,
      cardBackground: theme.soft,
      cardText: theme.text,
      cardBorder: theme.line,
    }, theme.name + ' status board theme mismatch');

    const contrast = await page.evaluate(() => {
      const rgb = value => value.match(/[0-9.]+/g).slice(0, 3).map(Number).map(channel => {
        const c = channel / 255;
        return c <= .04045 ? c / 12.92 : ((c + .055) / 1.055) ** 2.4;
      });
      const lum = value => {
        const [r, g, b] = rgb(value);
        return .2126 * r + .7152 * g + .0722 * b;
      };
      const ratio = (foreground, background) => {
        const sample = document.createElement('span');
        sample.style.color = 'var(' + foreground + ')';
        sample.style.backgroundColor = 'var(' + background + ')';
        document.body.append(sample);
        const colors = getComputedStyle(sample);
        const fg = lum(colors.color);
        const bg = lum(colors.backgroundColor);
        sample.remove();
        return (Math.max(fg, bg) + .05) / (Math.min(fg, bg) + .05);
      };
      return {
        textOnPanel: ratio('--rt-text', '--rt-panel'),
        mutedOnPanel: ratio('--rt-muted', '--rt-panel'),
        textOnSoft: ratio('--rt-text', '--rt-soft'),
        primaryButton: ratio('--rt-on-accent', '--rt-accent'),
      };
    });
    for (const [pair, value] of Object.entries(contrast)) {
      assert(value >= 4.5, theme.name + ' ' + pair + ' contrast is below 4.5:1 (' + value.toFixed(2) + ')');
    }

    const noticeStyles = await page.evaluate(() => {
      const notice = document.createElement('p');
      notice.className = 'staff-notice theme-test-notice';
      notice.setAttribute('role', 'status');
      notice.textContent = 'Verified operation notice';
      const error = document.createElement('p');
      error.className = 'field-error theme-test-error';
      error.setAttribute('role', 'alert');
      error.textContent = 'Rejected operation notice';
      const workspace = document.querySelector('.rt-layout');
      if (!workspace) throw new Error('Staff notice test requires the real workspace theme scope');
      workspace.append(notice, error);
      const sample = element => {
        const style = getComputedStyle(element);
        const channels = value => {
          const values = value.match(/[0-9.]+/g).slice(0, 3).map(Number);
          // Chromium may serialize color-mix() as color(srgb r g b), whose
          // channels are normalized 0–1 rather than legacy RGB 0–255.
          return value.trim().startsWith('color(srgb')
            ? values.map(channel => channel * 255)
            : values;
        };
        const foreground = channels(style.color);
        const background = channels(style.backgroundColor);
        const luminance = channels => channels.map(channel => {
          const value = channel / 255;
          return value <= .04045 ? value / 12.92 : ((value + .055) / 1.055) ** 2.4;
        }).reduce((sum, value, index) => sum + value * [.2126, .7152, .0722][index], 0);
        const fg = luminance(foreground);
        const bg = luminance(background);
        return {
          color: style.color,
          background: style.backgroundColor,
          contrast: (Math.max(fg, bg) + .05) / (Math.min(fg, bg) + .05),
        };
      };
      return { notice: sample(notice), error: sample(error) };
    });
    for (const [kind, styles] of Object.entries(noticeStyles)) {
      assert.equal(styles.color, theme.text, theme.name + ' ' + kind + ' notice text does not follow theme tokens');
      assert.notEqual(styles.background, theme.panel, theme.name + ' ' + kind + ' notice lost its semantic surface tint');
      assert(styles.contrast >= 4.5,
        theme.name + ' ' + kind + ' notice contrast below 4.5:1 (' + styles.contrast.toFixed(2) + ')');
    }

    for (const width of [1440, 1024, 768, 390, 320]) {
      await page.setViewportSize({ width, height: 900 });
      assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
        theme.name + ' board horizontal overflow at ' + width + 'px');
      const noticeBounds = await page.evaluate(() =>
        [...document.querySelectorAll('.theme-test-notice, .theme-test-error')].map(element => {
          const rect = element.getBoundingClientRect();
          return { left: rect.left, right: rect.right, width: rect.width };
        })
      );
      assert.equal(noticeBounds.length, 2, theme.name + ' notice fixtures disappeared');
      assert(noticeBounds.every(rect => rect.width > 0 && rect.left >= -1 && rect.right <= width + 1),
        theme.name + ' notice surfaces are clipped at ' + width + 'px: ' + JSON.stringify(noticeBounds));
      if (width === 1440 || width === 390) {
        await page.screenshot({
          path: site + '/theme-' + theme.name + '-' + width + '.png',
          fullPage: true,
        });
      }
    }
    await page.evaluate(() => {
      document.querySelectorAll('.theme-test-notice, .theme-test-error')
        .forEach(element => element.remove());
    });
  }

  await context.close();
  assert.deepEqual(errors, []);
  console.log('PASS: three staff themes, queue form and status board tokens, primary accent contrast, responsive widths, and screenshots.');
} finally {
  await browser.close();
}
