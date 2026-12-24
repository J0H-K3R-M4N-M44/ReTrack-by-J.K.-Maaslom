import assert from 'node:assert/strict';
import fs from 'node:fs';
import { mkdirSync } from 'node:fs';
import { chromium } from 'playwright-core';

const base = process.env.REPAIRTRACK_TEST_URL || 'http://127.0.0.1:8742';
const fixturePath = process.env.PICKUP_FIXTURE;
assert(base && ['localhost', '127.0.0.1'].includes(new URL(base).hostname));
assert(fixturePath, 'PICKUP_FIXTURE is required');
const fixture = JSON.parse(fs.readFileSync(fixturePath, 'utf8'));
for (const key of ['manager', 'loss_reviewer', 'receiving_manager', 'empty_manager', 'password', 'branch', 'transfer_branch', 'empty_branch', 'phase3_sku', 'phase3_stock_part', 'stocktake_manager', 'stocktake_reviewer', 'stocktake_branch', 'stocktake_stock_part']) {
  assert(fixture[key] !== undefined && fixture[key] !== '', 'Missing browser fixture field: ' + key);
}
const output = process.env.RUNNER_TEMP + '/phase3-inventory-state-screens';
mkdirSync(output, { recursive: true });
const browser = await chromium.launch({
  executablePath: process.env.CHROME_PATH,
  channel: process.env.CHROME_PATH ? undefined : 'chrome',
  args: ['--no-sandbox'],
});

async function login(email, width = 390) {
  const context = await browser.newContext({ viewport: { width, height: 844 } });
  await context.route('**/*', route => route.request().url().startsWith(base)
    ? route.continue() : route.abort());
  const page = await context.newPage();
  page.setDefaultTimeout(12000);
  await page.goto(base + '/admin/login.php');
  await page.locator('[name=email]').fill(email);
  await page.locator('[name=password]').fill(fixture.password);
  await page.getByRole('button', { name: 'Login', exact: true }).click();
  await page.waitForURL('**/staff_home.php');
  return { context, page };
}

async function noOverflow(page, routeName) {
  for (const width of [320, 390, 768, 1440]) {
    await page.setViewportSize({ width, height: 900 });
    const size = await page.evaluate(() => ({
      viewport: innerWidth,
      document: document.documentElement.scrollWidth,
    }));
    assert(size.document <= size.viewport + 1,
      routeName + ' overflow at ' + width + ': ' + JSON.stringify(size));
    if (width === 320 || width === 390 || width === 1440) {
      await page.screenshot({
        path: output + '/' + routeName + '-' + width + '.png',
        fullPage: true,
      });
    }
  }
}

try {
  const manager = await login(fixture.manager);
  const managerPage = manager.page;
  const branch = String(fixture.branch);
  const receivingBranch = String(fixture.transfer_branch);
  const emptyBranch = String(fixture.empty_branch);
  const stocktakeBranch = String(fixture.stocktake_branch);

  // Inventory: populated branch, empty receiving branch, and a real small
  // adjustment used to make the open stocktake snapshot stale.
  const inventoryUrl = base + '/admin/inventory.php?branch=' + branch;
  const inventoryResponse = await managerPage.goto(inventoryUrl);
  assert.equal(inventoryResponse?.status(), 200);
  await managerPage.getByRole('heading', { name: 'Branch inventory' }).waitFor();
  assert(await managerPage.getByText(fixture.phase3_sku, { exact: true }).isVisible(),
    'Seeded branch stock should be visible in inventory.');
  await noOverflow(managerPage, 'inventory-populated');

  // Acquisition-cost register: propose a real synthetic supplier record, verify
  // the pending state, then let a different assigned manager approve it.
  const costUrl = base + '/admin/acquisition_costs.php?branch=' + branch;
  const costResponse = await managerPage.goto(costUrl);
  assert.equal(costResponse?.status(), 200);
  await managerPage.getByRole('heading', { name: 'Verified supplier acquisition costs' }).waitFor();
  await managerPage.locator('details').filter({ hasText: 'Propose documented cost' }).locator('summary').click();
  const proposal = managerPage.locator('form').filter({
    has: managerPage.locator('button[name=action][value=propose-cost]'),
  });
  await proposal.locator('[name=sku]').fill(fixture.phase3_sku);
  await proposal.locator('[name=unit_cost]').fill('1250.25');
  await proposal.locator('[name=source_type]').selectOption('SUPPLIER_INVOICE');
  await proposal.locator('[name=supplier_name]').fill('Phase Three Synthetic Supplier');
  await proposal.locator('[name=document_reference]').fill('PHASE3-' + fixture.ticket + '-INVOICE');
  await proposal.locator('[name=document_date]').fill(new Date().toISOString().slice(0, 10));
  await proposal.locator('[name=reason]').fill(
    'Synthetic browser audit invoice for the exact catalog SKU and documented unit purchase cost.',
  );
  await proposal.locator('[name=confirm]').check();
  await proposal.locator('button[name=action][value=propose-cost]').click();
  await managerPage.getByRole('status').getByText(
    'Supplier cost submitted for independent Branch Manager review.',
    { exact: false },
  ).waitFor();
  await managerPage.getByText('PENDING', { exact: true }).waitFor();
  await noOverflow(managerPage, 'acquisition-cost-pending');

  const badCostCsrf = await managerPage.request.post(costUrl, {
    form: {
      csrf_token: 'forged-phase3-token',
      branch,
      action: 'propose-cost',
      sku: fixture.phase3_sku,
      unit_cost: '1250.25',
    },
  });
  assert.equal(badCostCsrf.status(), 403, 'Acquisition-cost form must reject forged CSRF.');

  const reviewer = await login(fixture.loss_reviewer);
  const reviewerPage = reviewer.page;
  const reviewerResponse = await reviewerPage.goto(costUrl);
  assert.equal(reviewerResponse?.status(), 200);
  const pendingRecord = reviewerPage.locator('article.dashboard-card').filter({
    hasText: 'PHASE3-' + fixture.ticket + '-INVOICE',
  });
  await pendingRecord.getByText('PENDING', { exact: true }).waitFor();
  await pendingRecord.locator('summary').filter({
    hasText: 'Independently approve or reject supplier cost',
  }).click();
  const decision = pendingRecord.locator('form').filter({
    has: reviewerPage.locator('button[name=action][value=decide-cost]'),
  });
  await decision.locator('[name=decision]').selectOption('approve');
  await decision.locator('[name=reason]').fill(
    'Independent browser reviewer checked the synthetic supplier identity, invoice reference and unit cost.',
  );
  await decision.locator('[name=confirm]').check();
  await decision.locator('button[name=action][value=decide-cost]').click();
  await reviewerPage.getByRole('status').getByText(
    'Independent supplier-cost decision recorded without financial posting.',
    { exact: true },
  ).waitFor();
  await pendingRecord.getByText('APPROVED', { exact: true }).waitFor();
  await noOverflow(reviewerPage, 'acquisition-cost-approved');

  // Empty register and inventory state under the isolated empty-branch manager.
  const emptyManager = await login(fixture.empty_manager);
  const emptyManagerPage = emptyManager.page;
  const emptyInventory = await emptyManagerPage.goto(
    base + '/admin/inventory.php?branch=' + emptyBranch,
  );
  assert.equal(emptyInventory?.status(), 200);
  await emptyManagerPage.getByText('No stock records for this branch or search.').waitFor();
  await noOverflow(emptyManagerPage, 'inventory-empty');

  const emptyCosts = await emptyManagerPage.goto(
    base + '/admin/acquisition_costs.php?branch=' + emptyBranch,
  );
  assert.equal(emptyCosts?.status(), 200);
  await emptyManagerPage.getByText('No supplier-cost records match this search.').waitFor();
  await noOverflow(emptyManagerPage, 'acquisition-cost-empty');

  // Stocktaking: create a monthly snapshot, count all SKUs, force a real stock
  // movement after the count, observe stale rejection, recount and independently
  // sign off. This exercises both the stale/error and clean pending/signed states.
  const stocktakeManager = await login(fixture.stocktake_manager);
  const stocktakePage = stocktakeManager.page;
  const stocktakeUrl = base + '/admin/stocktaking.php?branch=' + stocktakeBranch;
  const stocktakeInventoryUrl = base + '/admin/inventory.php?branch=' + stocktakeBranch;
  await stocktakePage.goto(stocktakeUrl);
  await stocktakePage.getByRole('heading', { name: 'Monthly branch stocktaking' }).waitFor();
  await stocktakePage.getByText('No previous stocktaking cycles at this branch.').waitFor();
  const openForm = stocktakePage.locator('form').filter({
    has: stocktakePage.locator('button[name=action][value=open]'),
  });
  await openForm.locator('[name=reason]').fill(
    'Phase Three synthetic monthly count covering every stocked SKU in the branch.',
  );
  await openForm.locator('[name=confirm]').check();
  await openForm.locator('button[name=action][value=open]').click();
  await stocktakePage.locator('h2').filter({ hasText: /Cycle #\d+/ }).waitFor();

  const countPartIds = await stocktakePage.locator('form').filter({
    has: stocktakePage.locator('button[name=action][value=count]'),
  }).locator('[name=part]').evaluateAll(elements => elements.map(element => element.value));
  assert(countPartIds.length >= 2, 'Stocktake fixture should expose all seeded stocked SKUs.');
  for (const partId of countPartIds) {
    const countDetails = stocktakePage.locator('details').filter({
      has: stocktakePage.locator('input[name=part][value="' + partId + '"]'),
    }).filter({ has: stocktakePage.locator('button[name=action][value=count]') });
    await countDetails.locator('summary').click();
    const countForm = countDetails.locator('form');
    const expected = await countForm.locator('[name=expected_on_hand]').inputValue();
    await countForm.locator('[name=counted_quantity]').fill(expected);
    await countForm.locator('[name=reason]').fill(
      'Physically counted the synthetic shelf and verified the usable quantity against the snapshot.',
    );
    await countForm.locator('[name=confirm]').check();
    await countForm.locator('button[name=action][value=count]').click();
    await stocktakePage.getByRole('status').waitFor();
  }

  // A small immediate adjustment changes the movement snapshot after counting.
  await stocktakePage.goto(stocktakeInventoryUrl);
  const stockDetails = stocktakePage.locator('details').filter({
    has: stocktakePage.locator('input[name=part][value="' + fixture.stocktake_stock_part + '"]'),
  }).filter({ has: stocktakePage.locator('button[name=action][value=count]') });
  await stockDetails.locator('summary').click();
  const stockForm = stockDetails.locator('form');
  const oldQuantity = Number(await stockForm.locator('[name=expected_on_hand]').inputValue());
  const changedQuantity = oldQuantity > 0 ? oldQuantity - 1 : oldQuantity + 1;
  await stockForm.locator('[name=quantity]').fill(String(changedQuantity));
  await stockForm.locator('[name=reason]').fill(
    'Synthetic one-unit verified shelf adjustment to exercise stale stocktake detection.',
  );
  await stockForm.locator('[name=confirm]').check();
  await stockForm.locator('button[name=action][value=count]').click();
  await stocktakePage.getByRole('status').waitFor();

  await stocktakePage.goto(stocktakeUrl);
  await stocktakePage.getByText(/Shelf or reservations changed after this count/).waitFor();
  const submitDetails = stocktakePage.locator('details').filter({
    hasText: 'Submit all physical counts for independent review',
  });
  await submitDetails.locator('summary').click();
  const submitForm = submitDetails.locator('form');
  await submitForm.locator('[name=reason]').fill(
    'Submit complete physical counts for independent review after the stock snapshot changed.',
  );
  await submitForm.locator('[name=confirm]').check();
  await submitForm.locator('button[name=action][value=submit]').click();
  await stocktakePage.getByRole('alert').getByText(/Stock or reservations changed/).waitFor();
  await stocktakePage.setViewportSize({ width: 390, height: 844 });
  await stocktakePage.screenshot({
    path: output + '/stocktaking-stale-error-390.png',
    fullPage: true,
  });

  const stalePartDetails = stocktakePage.locator('details').filter({
    has: stocktakePage.locator('input[name=part][value="' + fixture.stocktake_stock_part + '"]'),
  }).filter({ has: stocktakePage.locator('button[name=action][value=count]') });
  await stalePartDetails.locator('summary').click();
  const stalePartForm = stalePartDetails.locator('form');
  const latestExpected = await stalePartForm.locator('[name=expected_on_hand]').inputValue();
  await stalePartForm.locator('[name=counted_quantity]').fill(latestExpected);
  await stalePartForm.locator('[name=reason]').fill(
    'Recounted the affected shelf after the verified inventory movement and matched current reservations.',
  );
  await stalePartForm.locator('[name=confirm]').check();
  await stalePartForm.locator('button[name=action][value=count]').click();
  await stocktakePage.getByRole('status').waitFor();

  await stocktakePage.goto(stocktakeUrl);
  await submitDetails.locator('summary').click();
  await stocktakePage.locator('details').filter({
    hasText: 'Submit all physical counts for independent review',
  }).locator('form [name=reason]').fill(
    'All SKU counts were refreshed against the latest shelf movement and reservation snapshots.',
  );
  await stocktakePage.locator('details').filter({
    hasText: 'Submit all physical counts for independent review',
  }).locator('form [name=confirm]').check();
  await stocktakePage.locator('details').filter({
    hasText: 'Submit all physical counts for independent review',
  }).locator('form button[name=action][value=submit]').click();
  await stocktakePage.getByText('PENDING', { exact: true }).waitFor();
  await stocktakePage.setViewportSize({ width: 390, height: 844 });
  await stocktakePage.screenshot({
    path: output + '/stocktaking-pending-390.png',
    fullPage: true,
  });

  const stocktakeReviewer = await login(fixture.stocktake_reviewer);
  const stocktakeReviewerPage = stocktakeReviewer.page;
  await stocktakeReviewerPage.goto(stocktakeUrl);
  await stocktakeReviewerPage.getByText('PENDING', { exact: true }).waitFor();
  const signoff = stocktakeReviewerPage.locator('details').filter({
    hasText: 'Independent sign-off or return for recount',
  });
  await signoff.locator('summary').click();
  const signoffForm = signoff.locator('form');
  await signoffForm.locator('[name=decision]').selectOption('signoff');
  await signoffForm.locator('[name=reason]').fill(
    'Independent synthetic reviewer verified all current shelf counts and reservation snapshots.',
  );
  await signoffForm.locator('[name=confirm]').check();
  await signoffForm.locator('button[name=action][value=decide]').click();
  await stocktakeReviewerPage.getByRole('status').waitFor();
  await stocktakeReviewerPage.getByText('SIGNED_OFF', { exact: true }).waitFor();
  await noOverflow(stocktakeReviewerPage, 'stocktaking-signed');
  await stocktakeManager.context.close();
  await stocktakeReviewer.context.close();

  // Parts transfers: the dedicated empty branch has no prior manifest, then the origin
  // manager dispatches the untouched Phase 3 SKU and the receiving manager confirms it.
  const emptyTransfers = await emptyManagerPage.goto(
    base + '/admin/parts_transfers.php?branch=' + emptyBranch,
  );
  assert.equal(emptyTransfers?.status(), 200);
  await emptyManagerPage.getByText('No parts manifests match this branch and search.').waitFor();
  await noOverflow(emptyManagerPage, 'parts-transfer-empty');

  await managerPage.goto(base + '/admin/parts_transfers.php?branch=' + branch);
  await managerPage.getByRole('heading', { name: 'Physical parts transfers' }).waitFor();
  await managerPage.locator('details').filter({ hasText: 'New parts manifest' }).locator('summary').click();
  const dispatch = managerPage.locator('form').filter({
    has: managerPage.locator('button[name=action][value=dispatch]'),
  });
  await dispatch.locator('[name=destination]').selectOption(receivingBranch);
  await dispatch.locator('[name=sku_lines]').fill(fixture.phase3_sku + ',1');
  await dispatch.locator('[name=note]').fill(
    'Phase Three synthetic sealed manifest dispatched for receiving branch browser review.',
  );
  await dispatch.locator('[name=confirm]').check();
  await dispatch.locator('button[name=action][value=dispatch]').click();
  await managerPage.getByRole('status').waitFor();
  const dispatchNotice = await managerPage.getByRole('status').allInnerTexts();
  const dispatchErrors = await managerPage.getByRole('alert').allInnerTexts();
  console.log('PHASE3_PARTS_DISPATCH_RESULT ' + JSON.stringify({
    sku: fixture.phase3_sku,
    origin: branch,
    destination: receivingBranch,
    notice: dispatchNotice,
    errors: dispatchErrors,
    ledgerCards: await managerPage.locator('article.dashboard-card').allInnerTexts(),
  }));
  assert(dispatchNotice.some(text => text.includes('Parts dispatched under manifest')),
    'Parts transfer dispatch must show a committed manifest notice.');
  assert.equal(dispatchErrors.length, 0, 'Parts transfer dispatch must not render an error.');
  await managerPage.goto(
    base + '/admin/parts_transfers.php?branch=' + branch + '&q=' + encodeURIComponent(fixture.phase3_sku),
  );
  const dispatchedItem = managerPage.locator('article.dashboard-card').filter({
    hasText: fixture.phase3_sku,
  }).first();
  await dispatchedItem.getByText(/Status IN_TRANSIT/).waitFor();
  await noOverflow(managerPage, 'parts-transfer-in-transit');

  const receiving = await login(fixture.receiving_manager);
  const receivingPage = receiving.page;
  await receivingPage.goto(
    base + '/admin/parts_transfers.php?branch=' + receivingBranch + '&q=' + encodeURIComponent(fixture.phase3_sku),
  );
  const transferItem = receivingPage.locator('article.dashboard-card').filter({
    hasText: fixture.phase3_sku,
  }).first();
  await transferItem.getByText(/Status IN_TRANSIT/).waitFor();
  const receiveDetails = transferItem.locator('details').filter({
    hasText: 'Confirm receipt or report shortage',
  });
  await receiveDetails.locator('summary').click();
  const receiveForm = receiveDetails.locator('form');
  await receiveForm.locator('[name=amount]').fill('1');
  await receiveForm.locator('[name=note]').fill(
    'Receiving manager physically counted one sealed unit and verified its condition.',
  );
  await receiveForm.locator('[name=confirm]').check();
  await receiveForm.locator('button[name=action][value=receive]').click();
  await receivingPage.getByRole('status').waitFor();
  await transferItem.getByText(/Status RECEIVED/).waitFor();
  await noOverflow(receivingPage, 'parts-transfer-received');

  // An expired/forged decision key is a rendered HTTP 409 error, not a blank page.
  const expiredTransferKey = await managerPage.request.post(
    base + '/admin/parts_transfers.php?branch=' + branch,
    { form: { csrf_token: 'invalid', action: 'dispatch', branch, sku_lines: 'bad' } },
  );
  assert.equal(expiredTransferKey.status(), 403, 'Transfer form must reject invalid CSRF.');

  // Server-rendered workflows must remain navigable and retain ordinary
  // POST forms when JavaScript is disabled.
  const managerState = await manager.context.storageState();
  const emptyManagerState = await emptyManager.context.storageState();
  const noJsContext = await browser.newContext({
    javaScriptEnabled: false,
    storageState: managerState,
    viewport: { width: 390, height: 844 },
  });
  await noJsContext.route('**/*', route => route.request().url().startsWith(base)
    ? route.continue() : route.abort());
  const noJsPage = await noJsContext.newPage();
  for (const [name, path] of [
    ['inventory', '/admin/inventory.php?branch=' + branch],
    ['acquisition-costs', '/admin/acquisition_costs.php?branch=' + branch],
    ['parts-transfers', '/admin/parts_transfers.php?branch=' + branch],
  ]) {
    const response = await noJsPage.goto(base + path);
    assert.equal(response?.status(), 200, name + ' must render without JavaScript.');
    assert(await noJsPage.locator('main h1').count() === 1,
      name + ' must retain its main heading without JavaScript.');
    assert(await noJsPage.locator('main form').count() > 0,
      name + ' must retain server-submitted forms without JavaScript.');
    await noJsPage.screenshot({
      path: output + '/' + name + '-no-js-390.png',
      fullPage: true,
    });
  }
  await noJsContext.close();

  // Use the untouched branch for a no-JavaScript stocktaking screen with an
  // available open-cycle form; the primary branch already has a signed cycle.
  const emptyStocktakeNoJs = await browser.newContext({
    javaScriptEnabled: false,
    storageState: emptyManagerState,
    viewport: { width: 390, height: 844 },
  });
  await emptyStocktakeNoJs.route('**/*', route => route.request().url().startsWith(base)
    ? route.continue() : route.abort());
  const emptyStocktakePage = await emptyStocktakeNoJs.newPage();
  const emptyStocktakeResponse = await emptyStocktakePage.goto(
    base + '/admin/stocktaking.php?branch=' + emptyBranch,
  );
  assert.equal(emptyStocktakeResponse?.status(), 200);
  assert.equal(await emptyStocktakePage.locator('main h1').count(), 1);
  assert(await emptyStocktakePage.locator('main form').count() > 0,
    'Empty-branch stocktaking must retain its open-cycle POST form without JavaScript.');
  await emptyStocktakePage.screenshot({
    path: output + '/stocktaking-empty-no-js-390.png',
    fullPage: true,
  });
  await emptyStocktakeNoJs.close();

  console.log('PHASE3_INVENTORY_STATE_AUDIT ' + JSON.stringify({
    acquisitionCost: { proposal: 'PENDING', independentDecision: 'APPROVED', emptyBranch: true, invalidCsrf: badCostCsrf.status() },
    inventory: { populated: true, emptyReceivingBranch: true, staleSnapshotDetected: true, responsive: [320, 390, 768, 1440] },
    stocktaking: { completeCounts: countPartIds.length, staleRejected: true, independentlySigned: true },
    partsTransfer: { emptyReceivingBranch: true, dispatched: 'IN_TRANSIT', received: 'RECEIVED', invalidCsrf: expiredTransferKey.status() },
  }));
  await manager.context.close();
  await reviewer.context.close();
  await emptyManager.context.close();
  await receiving.context.close();
  console.log('PASS: Phase 3 acquisition-cost, inventory, stocktaking and parts-transfer empty/populated/stale/error workflows.');
} finally {
  await browser.close();
}
