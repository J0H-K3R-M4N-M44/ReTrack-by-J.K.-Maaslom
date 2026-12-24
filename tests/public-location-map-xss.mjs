import assert from 'node:assert/strict';
import { chromium } from 'playwright-core';

const site = process.env.REPAIRTRACK_TEST_SITE || process.cwd();
const browser = await chromium.launch({
  executablePath: process.env.CHROME_PATH || process.cwd() + '/qa/chromium',
  args: ['--no-sandbox'],
  env: { ...process.env, LD_LIBRARY_PATH: process.cwd() + '/qa' },
});

try {
  const page = await browser.newPage();
  const locationPayload = '<img src=x onerror="window.__xss=1">Injected branch';
  const branchPayload = '<svg onload="window.__xss=2">Injected branch</svg>';
  const timePayload = '<img src=x onerror="window.__xss=3">Injected timestamp';
  await page.setContent(`
    <div class="public-location-section">
      <div class="public-location-map"
        data-map-latitude="10" data-map-longitude="124"
        data-map-name="${locationPayload.replaceAll('&', '&amp;').replaceAll('"', '&quot;').replaceAll('<', '&lt;').replaceAll('>', '&gt;')}"></div>
    </div>
    <section class="public-live-courier-section">
      <button type="button" data-map-mode-toggle></button>
      <div class="rt-courier-live-map" data-ticket-id="7"
        data-branch-lat="10" data-branch-lng="124"
        data-branch-name="${branchPayload.replaceAll('&', '&amp;').replaceAll('"', '&quot;').replaceAll('<', '&lt;').replaceAll('>', '&gt;')}"></div>
      <p data-courier-status></p>
    </section>
  `);

  await page.evaluate((timeText) => {
    window.__popups = [];
    window.__xss = 0;
    window.setInterval = () => 1;
    window.fetch = async () => ({
      ok: true,
      json: async () => ({
        has_location: true,
        latitude: 10.1,
        longitude: 124.1,
        recorded_at_ph: timeText,
      }),
    });
    window.L = {
      divIcon: (options) => options,
      marker: () => ({
        addTo() { return this; },
        bindPopup(content) {
          if (typeof content === 'string') {
            const popup = document.createElement('div');
            popup.innerHTML = content; // Simulate Leaflet's string-popup HTML parsing.
            window.__popups.push(popup);
          } else {
            window.__popups.push(content);
          }
          return this;
        },
        setLatLng() { return this; },
      }),
      latLngBounds: () => ({}),
      polyline: () => ({ addTo() { return this; } }),
    };
  }, timePayload);

  await page.addScriptTag({ path: site + '/js/leaflet-offline-map.js' });
  await page.evaluate(({ locationText, branchText, courierTime }) => {
    window.RepairTrackMap.createMap = () => ({
      map: { fitBounds() {}, removeLayer() {} },
      getMode: () => 'offline',
      setMode() {},
    });
    window.RepairTrackMap.haversineKm = () => 1;
    window.__sharedPopup = window.RepairTrackMap.createPopup(locationText, [branchText, courierTime]);
    window.__sharedPin = window.RepairTrackMap.createPin('branch', locationText);
  }, { locationText: locationPayload, branchText: branchPayload, courierTime: timePayload });

  await page.addScriptTag({ path: site + '/js/public-location-map.js' });
  await page.waitForFunction(() => window.__popups.length === 3);
  await page.waitForTimeout(100);

  const result = await page.evaluate(() => ({
    popups: window.__popups.map((popup) => ({
      isDomNode: popup instanceof Node,
      text: popup.textContent,
      unsafeElements: popup.querySelectorAll('img, svg, script, iframe').length,
    })),
    sharedPopup: {
      isDomNode: window.__sharedPopup instanceof Node,
      text: window.__sharedPopup.textContent,
      unsafeElements: window.__sharedPopup.querySelectorAll('img, svg, script, iframe').length,
    },
    sharedPin: {
      isDomNode: window.__sharedPin.html instanceof Node,
      text: window.__sharedPin.html.textContent,
      unsafeElements: window.__sharedPin.html.querySelectorAll('img, svg, script, iframe').length,
    },
    executed: window.__xss,
  }));

  assert.equal(result.popups.length, 3, 'Recorded branch, live branch and courier popups should render');
  assert(result.popups.every((popup) => popup.isDomNode),
    'Map popup content must be supplied as DOM nodes, not HTML strings');
  assert.equal(result.popups[0].text, locationPayload + '10.00000, 124.00000');
  assert.equal(result.popups[1].text, branchPayload);
  assert.equal(result.popups[2].text, 'CourierUpdated: ' + timePayload);
  assert(result.popups.every((popup) => popup.unsafeElements === 0),
    'Untrusted popup text must not create executable or embedded elements');
  assert.equal(result.sharedPopup.isDomNode, true, 'Shared map popup helper must return a DOM node');
  assert.equal(result.sharedPopup.text, locationPayload + branchPayload + timePayload);
  assert.equal(result.sharedPopup.unsafeElements, 0);
  assert.equal(result.sharedPin.isDomNode, true, 'Map pin labels must be DOM text, not HTML');
  assert.equal(result.sharedPin.text, locationPayload.slice(0, 2).toUpperCase());
  assert.equal(result.sharedPin.unsafeElements, 0);
  assert.equal(result.executed, 0, 'Popup or pin data executed an HTML event handler');

  console.log('PASS: customer map popups render hostile branch and courier text without HTML interpretation.');
} finally {
  await browser.close();
}
