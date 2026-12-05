import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright-core';

const base = 'http://127.0.0.1:8742';
const password = readFileSync(process.env.ACTIVITY_FIXTURE, 'utf8').trim();
const browser = await chromium.launch({ channel: 'chrome' });

async function checkInbox(width, paymentsBefore) {
  const page = await browser.newPage({ viewport: { width, height: 900 } });
  page.setDefaultTimeout(12000);
  await page.route('**/*', route =>
    route.request().url().startsWith(base + '/') ? route.continue() : route.abort()
  );
  await page.goto(base + '/admin/login.php');
  await page.getByLabel('Email', { exact: true }).fill('cashier@sim.example.test');
  await page.locator('#password').fill(password);
  await page.getByRole('button', { name: 'Login', exact: true }).click();
  await page.waitForURL('**/staff_home.php');
  assert.equal(await page.getByRole('link', { name: 'Repair queue', exact: true }).count(), 0,
    'Front Desk must not be offered a repair queue action.');
  assert.equal(await page.getByText('Open repairs', { exact: true }).count(), 0,
    'Front Desk overview must not expose repair queue counts.');
  const activityLink = page.locator('header .rt-unread');
  assert.equal((await activityLink.innerText()).trim(), 'Staff activity');
  await activityLink.click();
  // Cashiers default to their first permitted category; the header link stays uncluttered.
  assert.equal(await page.locator('select[name="group"]').inputValue(), 'payments');
  const payments = page.locator('option[value="payments"]');
  assert.equal(await payments.textContent(), 'Payments · ' + paymentsBefore + ' unread');
  const first = page.locator('.activity-list li').first();
  const reference = await first.locator('strong').innerText();
  await first.getByRole('button', { name: 'Mark read' }).click();
  await page.waitForURL('**/*view=inbox*');
  assert.equal((await page.locator('header .rt-unread').innerText()).trim(), 'Staff activity');
  assert.equal(await payments.textContent(), 'Payments · ' + (paymentsBefore - 1) + ' unread');
  assert.equal(await page.locator('option[value="pickups"]').textContent(), 'Pickups · 19 unread');
  assert.equal(await page.getByText(reference, { exact: true }).count(), 0);
  assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
  await page.getByRole('combobox', { name: 'Activity view', exact: true }).selectOption('history');
  await page.getByRole('button', { name: 'Apply filters' }).click();
  const row = page.locator('.activity-list li').filter({ hasText: reference });
  assert.equal(await row.getByText('Read', { exact: true }).count(), 1);
  await page.close();
  console.log('Passed cashier inbox, category unread counts and read history at ' + width + 'px');
}

try {
  await checkInbox(1440, 20);
  await checkInbox(360, 19);
} finally {
  await browser.close();
}
