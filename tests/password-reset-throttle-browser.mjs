import assert from 'node:assert/strict';
import fs from 'node:fs';
import { chromium } from 'playwright-core';

const url = process.env.REPAIRTRACK_TEST_URL;
assert(url && ['localhost', '127.0.0.1'].includes(new URL(url).hostname));
const browser = await chromium.launch({
  executablePath: process.env.CHROME_PATH || process.cwd() + '/qa/chromium',
  args: ['--no-sandbox'],
  env: { ...process.env, LD_LIBRARY_PATH: process.cwd() + '/qa' },
});

try {
  const context = await browser.newContext();
  await context.route('**/*', (route) =>
    route.request().url().startsWith(url) ? route.continue() : route.abort()
  );
  const page = await context.newPage();
  const pageErrors = [];
  page.on('pageerror', error => pageErrors.push(error.message));
  const landing = await page.goto(url + '/admin/forgot_password.php');
  const headers = landing.headers();
  assert.equal(headers['x-content-type-options'], 'nosniff', 'Session-backed routes disable MIME sniffing');
  assert.equal(headers['x-frame-options'], 'DENY', 'Session-backed routes cannot be framed');
  assert.equal(headers['referrer-policy'], 'no-referrer', 'Password recovery suppresses referrer data');
  assert.match(headers['cache-control'] || '', /no-store/, 'Session-backed pages must not be cached');
  const csrf = await page.locator('[name=csrf_token]').inputValue();
  const email = 'reset-throttle-' + Date.now() + '@example.test';

  for (let attempt = 0; attempt < 5; attempt++) {
    const response = await context.request.post(url + '/admin/forgot_password.php', {
      form: { csrf_token: csrf, email },
    });
    assert.equal(response.status(), 200, 'Five requests for one address are allowed');
    assert((await response.text()).includes('has been requested'));
  }

  const sixth = await context.request.post(url + '/admin/forgot_password.php', {
    form: { csrf_token: csrf, email },
  });
  assert.equal(sixth.status(), 429, 'Sixth request for one address is throttled');
  assert.equal(sixth.headers()['retry-after'], '900');

  // The sixth request also consumes an IP attempt. Fourteen distinct addresses
  // bring the same client to the 20-attempt limit without hitting per-address caps.
  for (let attempt = 0; attempt < 14; attempt++) {
    const response = await context.request.post(url + '/admin/forgot_password.php', {
      form: {
        csrf_token: csrf,
        email: 'reset-ip-' + Date.now() + '-' + attempt + '@example.test',
      },
    });
    assert.equal(response.status(), 200, 'Requests within the per-IP limit are accepted');
  }

  const twentyFirst = await context.request.post(url + '/admin/forgot_password.php', {
    form: { csrf_token: csrf, email: 'reset-ip-final-' + Date.now() + '@example.test' },
  });
  assert.equal(twentyFirst.status(), 429, 'Twenty-first request from one IP is throttled');
  assert.equal(twentyFirst.headers()['retry-after'], '900');

  // Exercise the reset-password route itself with a malformed/expired token.
  // The route must return an associated, user-visible error and must not
  // update an account when the token is invalid.
  await page.goto(url + '/admin/reset_password.php?token=invalid-token');
  assert(await page.getByRole('heading', { name: 'Choose a new password' }).isVisible());
  await page.locator('#password').fill('RepairTrackInvalid2026!');
  await page.locator('#confirm-password').fill('RepairTrackInvalid2026!');
  await page.getByRole('button', { name: 'Update password' }).click();
  const resetError = page.getByRole('alert');
  await resetError.waitFor();
  assert((await resetError.innerText()).includes('invalid or has expired'),
    'Invalid reset token must be reported without changing the password.');
  assert(await page.locator('#password').isVisible());
  assert(await page.locator('#confirm-password').isVisible());
  // Exercise one-time valid and expired tokens with synthetic database rows.
  const resetFixturePath = process.env.PHASE3_RESET_TOKEN_FIXTURE;
  assert(resetFixturePath && fs.existsSync(resetFixturePath),
    'PHASE3_RESET_TOKEN_FIXTURE is required for valid/expired token walkthroughs.');
  const resetFixture = JSON.parse(fs.readFileSync(resetFixturePath, 'utf8'));
  for (const key of ['valid_token', 'expired_token']) {
    assert.match(resetFixture[key] || '', /^[a-f0-9]{64}$/,
      'Missing valid-shaped synthetic reset token: ' + key);
  }
  const screens = process.env.RUNNER_TEMP + '/phase3-password-reset-screens';
  fs.mkdirSync(screens, { recursive: true });

  await page.goto(url + '/admin/reset_password.php#token=' + resetFixture.valid_token);
  await page.getByRole('heading', { name: 'Choose a new password' }).waitFor();
  await page.waitForFunction(() => !window.location.hash.includes('token='), { timeout: 5000 }).catch(async () => {
    const debug = await page.evaluate(() => ({
      hash: window.location.hash,
      tokenField: !!document.querySelector('#reset-token'),
      hasForm: !!document.querySelector('#reset-token')?.form,
      tokenValue: document.querySelector('#reset-token')?.value || '',
      scriptLoaded: [...document.scripts].some(script => script.src.includes('password-reset.js')),
      scriptType: document.querySelector('script[src*=password-reset]')?.type || '',
      scriptResponse: null,
    }));
    debug.scriptResponse = await page.evaluate(async () => {
      const response = await fetch('/js/password-reset.js');
      return { status: response.status, contentType: response.headers.get('content-type'), body: (await response.text()).slice(0, 500) };
    });
    throw new Error('Recovery fragment handler did not run: ' + JSON.stringify({ debug, pageErrors }));
  });
  assert.equal(await page.locator('[name=token]').inputValue(), resetFixture.valid_token,
    'Valid fragment token must be transferred into the POST form before browser history is cleaned.');
  const validCsrf = await page.locator('[name=csrf_token]').inputValue();
  await page.locator('#password').fill('Phase3ValidReset2026!');
  await page.locator('#confirm-password').fill('Phase3ValidReset2026!');
  await page.getByRole('button', { name: 'Update password' }).click();
  const resetSuccess = page.getByRole('status');
  await resetSuccess.waitFor();
  assert((await resetSuccess.innerText()).includes('password has been updated'));
  assert.equal(await page.locator('#password, #confirm-password').count(), 0,
    'Successful reset must not leave the consumed password form available.');
  await page.screenshot({ path: screens + '/reset-password-valid-success.png', fullPage: true });

  const replay = await context.request.post(url + '/admin/reset_password.php', {
    form: {
      csrf_token: validCsrf,
      token: resetFixture.valid_token,
      password: 'Phase3ReplayReset2026!',
      confirm_password: 'Phase3ReplayReset2026!',
    },
  });
  assert.equal(replay.status(), 200);
  assert((await replay.text()).includes('This reset link is invalid or has expired. Request a new one.'),
    'A consumed reset token must render the same safe invalid/expired response.');

  await page.goto(url + '/admin/reset_password.php#token=' + resetFixture.expired_token);
  await page.waitForFunction(() => !window.location.hash.includes('token='));
  assert.equal(await page.locator('[name=token]').inputValue(), resetFixture.expired_token,
    'Expired fragment token must be transferred before the server rejects it.');
  await page.locator('#password').fill('Phase3ExpiredReset2026!');
  await page.locator('#confirm-password').fill('Phase3ExpiredReset2026!');
  await page.getByRole('button', { name: 'Update password' }).click();
  const expiredAlert = page.getByRole('alert');
  await expiredAlert.waitFor();
  assert((await expiredAlert.innerText()).includes('invalid or has expired'));
  assert(await page.locator('#password, #confirm-password').count() === 2,
    'Expired token must preserve a visible recovery path without changing the password.');
  await page.screenshot({ path: screens + '/reset-password-expired-error.png', fullPage: true });

  console.log('PHASE3_RESET_INVALID_TOKEN ' + JSON.stringify({
    alert: (await resetError.innerText()).trim(),
    passwordFields: await page.locator('#password, #confirm-password').count(),
  }));
  await context.close();
  console.log('PASS: password reset headers, generic response, per-address/IP limits and invalid reset-token route.');
} finally {
  await browser.close();
}
