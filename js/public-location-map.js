(() => {
  if (!window.RepairTrackMap || !window.L) return;

  function popupText(title, detail = '') {
    const content = document.createElement('div');
    const heading = document.createElement('strong');
    heading.textContent = title;
    content.appendChild(heading);
    if (detail !== '') {
      content.appendChild(document.createElement('br'));
      content.appendChild(document.createTextNode(detail));
    }
    return content;
  }

  const intervals = [];
  const maps = [];
  function init(root = document) {
  // 1. Recorded branch location maps
  root.querySelectorAll('.public-location-map[data-map-latitude]').forEach((element) => {
    if (element.dataset.rtMapReady === '1') return;
    element.dataset.rtMapReady = '1';
    const lat = Number(element.dataset.mapLatitude);
    const lng = Number(element.dataset.mapLongitude);
    if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

    const instance = window.RepairTrackMap.createMap(element, {
      center: [lat, lng],
      zoom: 15,
      tilesEndpoint: 'api/tiles.php',
    });
    if (!instance) return;
    maps.push(instance.map);

    const name = element.dataset.mapName || 'Recorded service branch';
    L.marker([lat, lng], {
      icon: window.RepairTrackMap.createPin('branch', 'B'),
    })
      .addTo(instance.map)
      .bindPopup(popupText(name, `${lat.toFixed(5)}, ${lng.toFixed(5)}`));
  });

  // 2. Live courier tracking maps
  root.querySelectorAll('.rt-courier-live-map[data-ticket-id]').forEach((element) => {
    if (element.dataset.rtMapReady === '1') return;
    element.dataset.rtMapReady = '1';
    const ticketId = Number(element.dataset.ticketId);
    const branchLat = Number(element.dataset.branchLat || '10.3869');
    const branchLng = Number(element.dataset.branchLng || '124.9830');
    const branchName = element.dataset.branchName || 'Service branch';
    const section = element.closest('.public-live-courier-section');
    const statusEl = section ? section.querySelector('[data-courier-status]') : null;
    const modeBtn = section ? section.querySelector('[data-map-mode-toggle]') : null;

    const instance = window.RepairTrackMap.createMap(element, {
      center: [branchLat, branchLng],
      zoom: 14,
      tilesEndpoint: 'api/tiles.php',
    });
    if (!instance) return;
    maps.push(instance.map);

    const { map } = instance;
    if (modeBtn) {
      const syncBtn = () => {
        const offline = instance.getMode() === 'offline';
        modeBtn.textContent = offline ? 'Offline mode: On' : 'Offline mode: Off';
      };
      syncBtn();
      modeBtn.addEventListener('click', () => {
        instance.setMode(instance.getMode() === 'offline' ? 'auto' : 'offline');
        syncBtn();
      });
    }

    L.marker([branchLat, branchLng], {
      icon: window.RepairTrackMap.createPin('branch', 'B'),
    })
      .addTo(map)
      .bindPopup(popupText(branchName));

    let courierMarker = null;
    let routeLine = null;
    let fitted = false;

    async function drawOsrmRoute(fromLat, fromLng, toLat, toLng) {
      if (instance.getMode() === 'offline' || !navigator.onLine) return;
      try {
        const url = `https://router.project-osrm.org/route/v1/driving/${fromLng},${fromLat};${toLng},${toLat}?overview=full&geometries=geojson`;
        const res = await fetch(url);
        if (!res.ok) return;
        const data = await res.json();
        const coords = data?.routes?.[0]?.geometry?.coordinates;
        if (!Array.isArray(coords) || !coords.length) return;
        const latLngs = coords.map(([x, y]) => [y, x]);
        if (routeLine) map.removeLayer(routeLine);
        routeLine = L.polyline(latLngs, { color: '#0f766e', weight: 4, opacity: 0.8 }).addTo(map);
      } catch {
        // Fail silently when offline or OSRM is unreachable.
      }
    }

    async function poll() {
      try {
        const res = await fetch(`api/get_location.php?ticket_id=${encodeURIComponent(ticketId)}`, {
          cache: 'no-store',
        });
        if (!res.ok) return;
        const data = await res.json();
        if (!data.has_location) {
          if (statusEl) statusEl.textContent = 'Waiting for courier location...';
          return;
        }
        const lat = Number(data.latitude);
        const lng = Number(data.longitude);
        if (!courierMarker) {
          courierMarker = L.marker([lat, lng], {
            icon: window.RepairTrackMap.createPin('courier', 'C'),
          }).addTo(map);
        } else {
          courierMarker.setLatLng([lat, lng]);
        }
        courierMarker.bindPopup(popupText(
          'Courier',
          `Updated: ${data.recorded_at_ph || data.recorded_at || 'just now'}`,
        ));

        const distKm = window.RepairTrackMap.haversineKm(
          { lat, lng },
          { lat: branchLat, lng: branchLng },
        );
        if (statusEl) {
          statusEl.textContent = `Courier pin updated ${data.recorded_at_ph || ''} · ~${distKm.toFixed(2)} km from ${branchName}`;
        }

        if (!fitted) {
          map.fitBounds(
            L.latLngBounds([
              [branchLat, branchLng],
              [lat, lng],
            ]),
            { padding: [36, 36], maxZoom: 16 },
          );
          fitted = true;
        }
        drawOsrmRoute(lat, lng, branchLat, branchLng);
      } catch {
        // Keep last known pin on transient network error.
      }
    }

    poll();
    intervals.push(setInterval(poll, 5000));
  });
  }
  function destroy() {
    intervals.splice(0).forEach((timer) => clearInterval(timer));
    maps.splice(0).forEach((map) => { try { map.remove(); } catch {} });
  }
  window.RepairTrackPublicMaps = { init, destroy };
  init();
})();
