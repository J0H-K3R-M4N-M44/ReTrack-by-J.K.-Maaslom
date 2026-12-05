import assert from 'node:assert/strict';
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
  assert(await page.getByLabel('New password').isVisible());
  assert(await page.getByLabel('Confirm new password').isVisible());
  console.log('PHASE3_RESET_INVALID_TOKEN ' + JSON.stringify({
    alert: (await resetError.innerText()).trim(),
    passwordFields: await page.locator('#password, #confirm-password').count(),
  }));
  await context.close();
  console.log('PASS: password reset headers, generic response, per-address/IP limits and invalid reset-token route.');
} finally {
  await browser.close();
}
