import assert from 'node:assert/strict';
import fs from 'node:fs';
import { chromium } from 'playwright-core';
const url = process.env.REPAIRTRACK_TEST_URL;
const site = process.env.REPAIRTRACK_TEST_SITE;
assert(url && ['localhost', '127.0.0.1'].includes(new URL(url).hostname));
const fixture = JSON.parse(fs.readFileSync(site + '/tests/public-fixture.json'));
const browser = await chromium.launch({
  executablePath: process.env.CHROME_PATH || process.cwd() + '/qa/chromium',
  args: ['--no-sandbox'],
  env: { ...process.env, LD_LIBRARY_PATH: process.cwd() + '/qa' },
});
try {
  const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
  await context.route('**/*', (r) =>
    r.request().url().startsWith(url) ? r.continue() : r.abort()
  );
  const page = await context.newPage();
  const errors = [];
  page.on('pageerror', (error) => errors.push(error.message));
  await page.goto(url + '/track.php#code=' + fixture.code);
  assert.equal(await page.locator('#tracking-code').inputValue(), fixture.code);
  assert.equal(new URL(page.url()).hash, '');
  await page.locator('input[name="portal_pin"]').fill(fixture.pin);
  await page.getByRole('button', { name: 'View repair' }).click();
  await page.getByRole('heading', { name: 'Your repair update' }).waitFor();
  await page.getByRole('link', { name: 'Refresh updates' }).click();
  await page.getByRole('heading', { name: 'Your repair update' }).waitFor();
  const firstEstimate = page.locator('.public-estimate').first();
  assert(await firstEstimate.getByRole('heading', { name: 'Current shared estimate' }).isVisible());
  assert((await firstEstimate.innerText()).includes('99.00'));
  assert(!(await firstEstimate.innerText()).includes('325.35'));
  assert(await page.getByRole('heading', { name: 'Next step' }).first().isVisible());
  assert.equal(await page.locator('.public-device-card').count(), fixture.device_count,
    'Customer portal must keep each device in its own card');
  assert(await page.getByRole('heading', { name: 'Devices on this ticket' }).isVisible());
  const recordedLocation = page.locator('.public-location-section');
  assert.equal(await recordedLocation.count(), 1,
    'Customer portal must show the recorded branch map for the synthetic at-location device');
  const recordedMap = recordedLocation.locator('.public-location-map');
  assert.equal(await recordedMap.getAttribute('data-map-latitude'), '10');
  assert.equal(await recordedMap.getAttribute('data-map-longitude'), '124');
  assert(await recordedMap.getByRole('status').innerText().then(text => text.includes('Interactive map is unavailable')),
    'Map fallback must remain readable when no Google Maps key is configured');
  assert(await recordedLocation.getByRole('link', { name: 'Get directions to this branch' }).getAttribute('href')
    .then(href => href.includes('google.com/maps/dir/?api=1&destination=')),
    'Recorded branch directions link is missing');
  assert((await page.locator('.public-device-card').first().locator('.public-device-label').innerText())
    .includes('Device 1 of ' + fixture.device_count));
  const secondDeviceCard = page.locator(
    '.public-device-card[data-item-code="' + fixture.second_item_code + '"]'
  );
  assert.equal(await secondDeviceCard.count(), 1,
    'Additional device is not shown as its own card');
  assert((await secondDeviceCard.locator('.public-device-label').innerText())
    .includes('Device ' + fixture.second_device_number + ' of ' + fixture.device_count));
  const longMessage = secondDeviceCard.locator('.public-message');
  assert((await longMessage.innerText()).length > 500,
    'Long customer-visible update was truncated');
  const decisionCard = page.locator(
    '.public-device-card[data-item-code="' + fixture.decision_item_code + '"]'
  );
  assert.equal(await decisionCard.count(), 1,
    'Dedicated estimate decision device is missing from the customer portal');
  const decisionEstimate = decisionCard.locator('.public-estimate');
  assert((await decisionEstimate.innerText()).includes('375.00'),
    'Customer cannot review the current estimate total');
  assert((await decisionEstimate.innerText()).includes('Awaiting your response'),
    'Current estimate is not presented as awaiting the customer');
  const approvalButton = decisionEstimate.getByRole('button', { name: 'Approve estimate' });
  const declineButton = decisionEstimate.getByRole('button', { name: 'Decline estimate' });
  assert(await approvalButton.isVisible() && await declineButton.isVisible(),
    'Customer estimate decision controls are not visible');

  // P4: feedback is limited to actionable controls; the customer timeline stays static.
  const buttonMotion = await approvalButton.evaluate(button => {
    const style = getComputedStyle(button);
    return {
      properties: style.transitionProperty.split(',').map(value => value.trim()),
      durations: style.transitionDuration.split(',').map(value => value.trim()),
      timelineDuration: getComputedStyle(document.querySelector('.public-timeline')).transitionDuration,
    };
  });
  assert(buttonMotion.properties.includes('background-color') &&
    buttonMotion.properties.includes('filter'),
    'Customer action buttons are missing explicit, scoped feedback transitions');
  const durationMs = value => {
    const number = Number.parseFloat(value);
    return value.trim().endsWith('ms') ? number : number * 1000;
  };
  assert(buttonMotion.durations.every(value => Math.abs(durationMs(value) - 160) < 0.01),
    'Customer action button feedback timing is inconsistent: ' + buttonMotion.durations.join(', '));
  assert.equal(buttonMotion.timelineDuration, '0s',
    'Customer repair timeline must remain static');

  const publicCss = fs.readFileSync(site + '/css/public.css', 'utf8');
  assert.match(publicCss,
    /@media\s*\(hover:\s*hover\)\s*and\s*\(pointer:\s*fine\)[\s\S]*?\.public-body\s+\.public-button:hover\s*\{[\s\S]*?filter:\s*brightness\(1\.06\)/,
    'Fine-pointer hover feedback rule is missing from the customer stylesheet');

  // Read the declared press treatment from the stylesheet. Headless CI may not
  // expose a physical pointer, so do not make pointer-device behavior a flaky gate.
  assert.match(publicCss,
    /\.public-body\s+\.public-button:active\s*\{\s*filter:\s*brightness\(0\.96\)/,
    'Customer action press feedback rule is missing');

  await page.emulateMedia({ reducedMotion: 'reduce' });
  const reducedMotion = await approvalButton.evaluate(button => ({
    transition: getComputedStyle(button).transitionDuration,
    filter: getComputedStyle(button).filter,
  }));
  assert(reducedMotion.transition.split(',').every(value => value.trim() === '0s'),
    'Customer action button transitions must be disabled for reduced motion');
  assert.equal(reducedMotion.filter, 'none',
    'Customer hover/press effects must be disabled for reduced motion');
  await page.emulateMedia({ reducedMotion: 'no-preference' });

  // Phase 5: check the actual estimate controls at the full target viewport set.
  for (const width of [1440, 1024, 768, 390, 320]) {
    await page.setViewportSize({ width, height: 900 });
    const layout = await page.evaluate(() => ({
      documentWidth: document.documentElement.scrollWidth,
      viewportWidth: innerWidth,
      buttons: [...document.querySelectorAll('.public-estimate-buttons button')].map(button => {
        const rect = button.getBoundingClientRect();
        return { left: rect.left, right: rect.right, width: rect.width, height: rect.height };
      }),
    }));
    assert(layout.documentWidth <= layout.viewportWidth,
      'Estimate decision page overflows at ' + width + 'px');
    assert(layout.buttons.length === 2 && layout.buttons.every(button =>
      button.width > 0 && button.height >= 44 &&
      button.left >= -1 && button.right <= width + 1),
      'Estimate decision controls are clipped or too small at ' + width + 'px: ' +
      JSON.stringify(layout.buttons));
  }

  await decisionEstimate.locator('textarea[name=comment]')
    .fill('I reviewed this estimate and approve the listed work.');
  await page.setViewportSize({ width: 390, height: 900 });
  await decisionEstimate.screenshot({ path: site + '/public-estimate-decision-mobile.png' });
  await approvalButton.click();
  await page.getByRole('status').filter({
    hasText: 'Your approval was saved for this estimate'
  }).waitFor();
  await decisionEstimate.getByText(/Approved by you/).waitFor();
  assert.equal(await decisionEstimate.getByRole('button', { name: 'Approve estimate' }).count(), 0,
    'A second approval action remained available after the decision');
  assert.equal(await decisionEstimate.getByRole('button', { name: 'Decline estimate' }).count(), 0,
    'A decline action remained available after the decision');
  assert(await decisionCard.getByText(
    'You approved the estimate. The branch can arrange the repair.',
    { exact: true }
  ).isVisible(), 'Customer approval is not reflected in the repair next step');
  await page.screenshot({ path: site + '/public-estimate-approved-mobile.png', fullPage: true });
  const timelineEntry = page.locator('.public-timeline-entry').first();
  assert(await timelineEntry.locator('.public-timeline-device').innerText().then(label => label.startsWith('Item ')),
    'Timeline update is missing its associated device label');
  const timestamp = timelineEntry.locator('time');
  assert(await timestamp.getAttribute('datetime'),
    'Timeline timestamp is missing machine-readable datetime');
  assert(!Number.isNaN(Date.parse(await timestamp.getAttribute('datetime'))),
    'Timeline datetime value is invalid');
  assert((await timestamp.getAttribute('datetime')).endsWith('+08:00'),
    'Timeline timestamp must retain the Philippine time offset');
  const customerControls = await page.locator(
    '.public-device-card button, .public-device-card form, .public-device-card input, ' +
    '.public-device-card select, .public-device-card textarea'
  ).evaluateAll(elements => elements.filter(element =>
    !element.closest('.public-interactions') && !element.closest('.public-estimate-actions')
  ).length);
  assert.equal(customerControls, 0,
    'Customer device details remain read-only outside estimate and interaction actions');
  assert(await page.getByRole('heading', { name: 'Need help with this repair?' }).isVisible());
  const branchContact = page.locator('.public-contact-card');
  const branchPhone = branchContact.locator('a[href^="tel:"]');
  if (await branchPhone.count()) {
    assert.match(await branchPhone.getAttribute('href'), /^tel:\+?[0-9]+$/,
      'Branch phone link is not a safe tap-to-call number');
    assert((await branchPhone.boundingBox()).height >= 44,
      'Branch phone link is too small for touch');
  } else {
    assert((await branchContact.innerText()).includes('phone number is not listed'),
      'Missing branch phone must have a clear contact fallback');
  }
  assert(!(await page.content()).includes('PRIVATE_SENTINEL'));
  assert.equal(
    await page.locator('script:not([src])').count(),
    0,
    'Customer message became executable'
  );
  for (const width of [1440, 1024, 768, 390, 320]) {
    await page.setViewportSize({ width, height: 900 });
    assert(
      await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
      `Tracking overflow at ${width}`
    );
    assert(
      await secondDeviceCard.locator('.public-message')
        .evaluate(element => element.scrollWidth <= element.clientWidth + 1),
      `Long customer update overflows at ${width}`
    );
    assert(
      await page.locator('.public-timeline time').first().isVisible(),
      `Timeline timestamp is hidden at ${width}`
    );
  }
  await page.setViewportSize({ width: 390, height: 900 });
  const deviceSection = page.locator('.public-device-card').first();
  await deviceSection.evaluate(element => {
    window.scrollBy(0, element.getBoundingClientRect().top - 128);
  });
  await page.screenshot({ path: site + '/public-tracking-mobile.png', fullPage: false });
  const timelineSection = page.locator('section.public-card').filter({ has: page.locator('.public-timeline') }).first();
  await timelineSection.evaluate(element => {
    window.scrollBy(0, element.getBoundingClientRect().top - 128);
  });
  await page.screenshot({ path: site + '/public-tracking-timeline-mobile.png', fullPage: false });
  await page.getByRole('button', { name: 'Close tracking' }).click();
  assert(await page.locator('#tracking-code').isVisible());
  const nojs = await browser.newContext({
    javaScriptEnabled: false,
    viewport: { width: 390, height: 844 },
  });
  const visitor = await nojs.newPage();
  await visitor.goto(url + '/track.php');
  await visitor.locator('#tracking-code').fill(fixture.code);
  await visitor.locator('#portal-pin').fill(fixture.pin);
  await visitor.getByRole('button', { name: 'View repair' }).click();
  assert(await visitor.getByRole('heading', { name: 'Your repair update' }).isVisible());
  assert((await visitor.locator('.public-estimate').first().innerText()).includes('99.00'));
  await page.goto(url + '/admin/login.php');
  await page.locator('[name=email]').fill('manager.console@example.test');
  await page.locator('[name=password]').fill(['ConsoleDemo', '2026!'].join(''));
  await page.getByRole('button', { name: 'Login', exact: true }).click();
  await page.waitForURL('**/staff_home.php');
  await page.getByRole('link', { name: 'Repair queue', exact: true }).click();
  await page.locator('#queue-status').selectOption('DIAGNOSING');
  await page.getByRole('button', { name: 'Search', exact: true }).click();
  assert.equal(new URL(page.url()).searchParams.get('status'), 'DIAGNOSING');
  for (const width of [1440, 390, 320]) {
    await page.setViewportSize({ width, height: 900 });
    const overflow = await page.evaluate(() => {
      const viewport = document.documentElement.clientWidth;
      return {
        viewport,
        documentWidth: document.documentElement.scrollWidth,
        offenders: [...document.querySelectorAll('body *')]
          .map((element) => {
            const rect = element.getBoundingClientRect();
            const style = getComputedStyle(element);
            return {
              tag: element.tagName.toLowerCase(),
              id: element.id,
              className: typeof element.className === 'string' ? element.className : '',
              text: (element.innerText || '').trim().slice(0, 70),
              left: Math.round(rect.left),
              right: Math.round(rect.right),
              width: Math.round(rect.width),
              scrollWidth: element.scrollWidth,
              overflowX: style.overflowX,
              position: style.position,
            };
          })
          .filter((item) => item.right > viewport + 1 || item.left < -1 || item.scrollWidth > item.width + 2)
          .slice(0, 25),
      };
    });
    assert(overflow.documentWidth <= overflow.viewport,
      `Console overflow at ${width}: ` + JSON.stringify(overflow));
  }
  await page.locator('#queue-status').selectOption('');
  await page.getByRole('button', { name: 'Search', exact: true }).click();
  await page.waitForURL(currentUrl => new URL(currentUrl).searchParams.get('status') !== 'DIAGNOSING');
  await page.setViewportSize({ width: 390, height: 900 });
  const mobileQueue = await page.locator('.workspace-table').evaluate(table => ({
    rowDisplay: getComputedStyle(table.tBodies[0].rows[0]).display,
    tableMinWidth: getComputedStyle(table).minWidth,
    tableRole: table.getAttribute('role'),
    rowRoles: [...table.tBodies[0].rows].every(row => row.getAttribute('role') === 'row'),
    cellRoles: [...table.tBodies[0].rows].every(row =>
      [...row.cells].every(cell => cell.getAttribute('role') === 'cell')),
    headerRoles: [...table.tHead.rows].every(row =>
      [...row.cells].every(cell => cell.getAttribute('role') === 'columnheader')),
    allCellsHaveLabels: [...table.tBodies[0].rows].every(row =>
      [...row.cells].every(cell => Boolean(cell.dataset.label))),
    wrapperFits: table.parentElement.scrollWidth <= table.parentElement.clientWidth + 1,
  }));
  assert.equal(mobileQueue.rowDisplay, 'grid', 'Mobile queue row did not become a record card');
  assert.equal(mobileQueue.tableMinWidth, '0px', 'Mobile queue retained a wide table minimum');
  assert.equal(mobileQueue.tableRole, 'table', 'Mobile queue must retain table semantics');
  assert(mobileQueue.rowRoles && mobileQueue.cellRoles && mobileQueue.headerRoles,
    'Mobile queue must retain row, cell and column-header roles');
  assert(mobileQueue.allCellsHaveLabels, 'Mobile queue cards are missing visible field labels');
  assert(mobileQueue.wrapperFits, 'Mobile queue still requires horizontal scrolling');

  // Verify that actual staff form controls follow the selected theme, not legacy defaults.
  await page.locator('#rt-menu summary').click();
  await page.locator('[data-rt-setting="theme"]').selectOption('linen');
  await page.waitForFunction(() => document.documentElement.dataset.theme === 'linen');
  // Theme changes animate form colors; wait for the final computed palette before asserting.
  await page.waitForFunction(() => {
    const field = document.querySelector('#queue-search');
    if (!field) return false;
    const style = getComputedStyle(field);
    return style.backgroundColor === 'rgb(255, 254, 250)' &&
      style.color === 'rgb(36, 43, 51)' &&
      style.borderTopColor === 'rgb(200, 205, 209)';
  });
  await page.locator('#rt-menu summary').click();
  const themedSearch = await page.locator('#queue-search').evaluate(element => ({
    background: getComputedStyle(element).backgroundColor,
    color: getComputedStyle(element).color,
    border: getComputedStyle(element).borderTopColor,
  }));
  assert.deepEqual(themedSearch, {
    background: 'rgb(255, 254, 250)',
    color: 'rgb(36, 43, 51)',
    border: 'rgb(200, 205, 209)',
  }, `Staff queue search field does not follow Linen tokens (theme=${await page.locator('html').getAttribute('data-theme')}, panel=${await page.locator('html').evaluate(element => getComputedStyle(element).getPropertyValue('--rt-panel').trim())})`);
  const themedFilter = await page.locator('#queue-status').evaluate(element => ({
    background: getComputedStyle(element).backgroundColor,
    color: getComputedStyle(element).color,
  }));
  assert.deepEqual(themedFilter, {
    background: 'rgb(255, 254, 250)',
    color: 'rgb(36, 43, 51)',
  }, 'Staff queue filter does not follow Linen theme tokens');

  // The status board must use the same active theme tokens as the queue.
  await page.goto(url + '/admin/staff_home.php?view=board');
  for (const width of [1440, 768, 390, 320]) {
    await page.setViewportSize({ width, height: 900 });
    assert(
      await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
      'Status board overflows at ' + width + 'px'
    );
  }
  const boardPalette = await page.locator('.board-lane').first().evaluate(lane => {
    const card = lane.querySelector('.board-card');
    const small = lane.querySelector('h3 small');
    if (!card || !small) return null;
    const laneStyle = getComputedStyle(lane);
    const cardStyle = getComputedStyle(card);
    return {
      laneBackground: laneStyle.backgroundColor,
      laneText: laneStyle.color,
      laneBorder: laneStyle.borderTopColor,
      laneSecondaryText: getComputedStyle(small).color,
      cardBackground: cardStyle.backgroundColor,
      cardText: cardStyle.color,
      cardBorder: cardStyle.borderTopColor,
    };
  });
  assert.deepEqual(boardPalette, {
    laneBackground: 'rgb(255, 254, 250)',
    laneText: 'rgb(36, 43, 51)',
    laneBorder: 'rgb(200, 205, 209)',
    laneSecondaryText: 'rgb(89, 99, 110)',
    cardBackground: 'rgb(233, 237, 240)',
    cardText: 'rgb(36, 43, 51)',
    cardBorder: 'rgb(200, 205, 209)',
  }, 'Status-board lane and card surfaces must follow Linen theme tokens');

  const boardReadingOrder = await page.locator('.status-board').evaluate(board => {
    const lanes = [...board.querySelectorAll(':scope > .board-lane')];
    return {
      label: board.getAttribute('aria-label'),
      lanes: lanes.map(lane => {
        const heading = lane.querySelector(':scope > h3');
        const cards = [...lane.querySelectorAll(':scope > .board-card')];
        return {
          role: lane.getAttribute('role'),
          labelledBy: lane.getAttribute('aria-labelledby'),
          headingId: heading?.id || '',
          cards: cards.map(card => {
            const cardHeading = card.querySelector(':scope > h4');
            return {
              labelledBy: card.getAttribute('aria-labelledby'),
              headingId: cardHeading?.id || '',
              headingTag: cardHeading?.tagName || '',
              linkCount: cardHeading?.querySelectorAll(':scope > a').length || 0,
              firstChildTag: card.firstElementChild?.tagName || '',
            };
          }),
        };
      }),
    };
  });
  assert.equal(boardReadingOrder.label, 'Repair devices grouped by status');
  assert(boardReadingOrder.lanes.length > 0, 'Status board has no labelled status groups');
  for (const lane of boardReadingOrder.lanes) {
    assert.equal(lane.role, 'group');
    assert(lane.headingId && lane.labelledBy === lane.headingId,
      'Status lane is not labelled by its heading');
    assert(lane.cards.length > 0, 'Status lane has no repair cards');
    for (const card of lane.cards) {
      assert(card.headingId && card.labelledBy === card.headingId,
        'Repair card is not labelled by its device heading');
      assert.equal(card.headingTag, 'H4');
      assert.equal(card.linkCount, 1);
      assert.equal(card.firstChildTag, 'H4',
        'Repair card reading order must start with its named device link');
    }
  }

  await page.setViewportSize({ width: 320, height: 900 });
  const mobileLanePositions = await page.locator('.board-lane').evaluateAll(lanes =>
    lanes.map(lane => lane.getBoundingClientRect().top)
  );
  assert(mobileLanePositions.every((top, index) =>
    index === 0 || top >= mobileLanePositions[index - 1]),
    'Mobile status lanes do not follow their document reading order');

  await page.setViewportSize({ width: 390, height: 900 });
  await page.locator('.status-board').evaluate(element => {
    window.scrollBy(0, element.getBoundingClientRect().top - 72);
  });
  await page.screenshot({ path: site + '/mvp-board-mobile.png', fullPage: false });

  await page.goto(url + '/admin/staff_home.php?view=history&q=' + encodeURIComponent(fixture.history_item_code));
  await page.getByRole('heading', { name: 'Repair history' }).waitFor();
  const historyTable = page.locator('#work-list .workspace-table');
  assert.equal(await historyTable.count(), 1);
  for (const width of [1440, 768, 390, 320]) {
    await page.setViewportSize({ width, height: 900 });
    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
      'History page overflows at ' + width + 'px');
    const historyLayout = await historyTable.evaluate(table => {
      const row = table.tBodies[0].rows[0];
      const headers = [...table.tHead.rows[0].cells].map(cell => cell.textContent.trim());
      const labels = [...row.cells].map(cell => cell.dataset.label || '');
      return {
        rowDisplay: getComputedStyle(row).display,
        minWidth: getComputedStyle(table).minWidth,
        role: table.getAttribute('role'),
        headerRoles: [...table.tHead.rows[0].cells].every(cell => cell.getAttribute('role') === 'columnheader'),
        rowRole: row.getAttribute('role'),
        cellRoles: [...row.cells].every(cell => cell.getAttribute('role') === 'cell'),
        labelsMatch: headers.length === labels.length && headers.every((header, index) => header === labels[index]),
        wrapperFits: table.parentElement.scrollWidth <= table.parentElement.clientWidth + 1,
      };
    });
    assert.equal(historyLayout.role, 'table');
    assert.equal(historyLayout.rowRole, 'row');
    assert(historyLayout.headerRoles && historyLayout.cellRoles && historyLayout.labelsMatch,
      'Repair history cards do not preserve matching table labels and roles');
    if (width <= 767) {
      assert.equal(historyLayout.rowDisplay, 'grid');
      assert.equal(historyLayout.minWidth, '0px');
      assert(historyLayout.wrapperFits, 'Mobile repair history requires horizontal scrolling');
    }
  }
  await page.setViewportSize({ width: 390, height: 900 });
  const historyRow = historyTable.locator('tbody tr').first();
  await historyRow.evaluate(row => {
    window.scrollBy(0, row.getBoundingClientRect().top - 56);
  });
  await page.screenshot({ path: site + '/mvp-history-mobile.png', fullPage: false });

  await page.goto(url + '/admin/staff_home.php?view=queue');
  await page.setViewportSize({ width: 390, height: 900 });
  const queueTable = page.locator('#work-list .workspace-table');
  const queueRow = queueTable.locator('tbody tr').first();
  await queueRow.evaluate(row => {
    window.scrollBy(0, row.getBoundingClientRect().top - 56);
  });
  await page.screenshot({ path: site + '/mvp-queue-mobile.png', fullPage: false });
  await page.goto(url + '/admin/ticket.php?id=' + fixture.ticket);
  assert.equal(
    (
      await page.request.post(url + '/admin/ticket.php?id=' + fixture.ticket, {
        form: { csrf_token: 'invalid', confirm_share: '1' },
      })
    ).status(),
    403
  );
  await page.locator('[name=confirm_share]').check();
  await page.getByRole('button', { name: 'Create tracking code and PIN' }).click();
  assert.equal(
    await page.locator('#private-code').count(),
    1,
    await page.locator('main').innerText()
  );
  assert.match(await page.locator('#private-code').inputValue(), /^[A-F0-9]{5}$/);
  await visitor.reload();
  assert(
    await visitor.locator('#tracking-code').isVisible(),
    'Existing session survived replacement'
  );
  await page.reload();
  assert.equal(
    await page.locator('#private-code').count(),
    0,
    'Private code was not one-time display'
  );
  assert.deepEqual(errors, []);
  console.log(
    'PASS: customer flow, multi-device cards, long updates, Philippine timestamps, read-only device details, escaped updates, access revocation, CSRF, filters and mobile layout.'
  );
} finally {
  await browser.close();
}
