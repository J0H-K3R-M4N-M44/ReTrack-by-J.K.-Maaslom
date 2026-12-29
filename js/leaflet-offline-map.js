(() => {
  const MODE_KEY = 'repairtrack.mapMode';

  function getMapMode() {
    try {
      return localStorage.getItem(MODE_KEY) === 'offline' ? 'offline' : 'auto';
    } catch {
      return 'auto';
    }
  }

  function setMapMode(mode) {
    try {
      localStorage.setItem(MODE_KEY, mode === 'offline' ? 'offline' : 'auto');
    } catch {}
  }

  function haversineKm(a, b) {
    const toRad = (d) => (d * Math.PI) / 180;
    const R = 6371;
    const dLat = toRad(b.lat - a.lat);
    const dLng = toRad(b.lng - a.lng);
    const s =
      Math.sin(dLat / 2) ** 2 +
      Math.cos(toRad(a.lat)) * Math.cos(toRad(b.lat)) * Math.sin(dLng / 2) ** 2;
    return 2 * R * Math.atan2(Math.sqrt(s), Math.sqrt(1 - s));
  }

  function createPin(type, label) {
    const colors = {
      branch: { bg: '#a16207', border: '#fef3c7', text: '#ffffff' },
      courier: { bg: '#0f766e', border: '#ccfbf1', text: '#ffffff' },
      inactive: { bg: '#64748b', border: '#f1f5f9', text: '#ffffff' },
    };
    const c = colors[type] || colors.branch;
    const short = (label || (type === 'courier' ? 'C' : 'B')).slice(0, 2).toUpperCase();
    const pin = document.createElement('span');
    pin.className = 'rt-map-pin';
    pin.style.backgroundColor = c.bg;
    pin.style.borderColor = c.border;
    pin.style.color = c.text;
    pin.textContent = short;
    return L.divIcon({
      className: 'rt-map-pin-wrap',
      html: pin,
      iconSize: [30, 30],
      iconAnchor: [15, 15],
      popupAnchor: [0, -14],
    });
  }

  // Build Leaflet popup content with text nodes, never HTML interpolation.
  function createPopup(title, details = []) {
    const content = document.createElement('div');
    const heading = document.createElement('strong');
    heading.textContent = String(title ?? '');
    content.appendChild(heading);
    for (const detail of details) {
      content.appendChild(document.createElement('br'));
      content.appendChild(document.createTextNode(String(detail ?? '')));
    }
    return content;
  }

  function createOfflineGridLayer() {
    const Grid = L.GridLayer.extend({
      createTile(coords) {
        const tile = document.createElement('canvas');
        const size = this.getTileSize();
        tile.width = size.x;
        tile.height = size.y;
        const ctx = tile.getContext('2d');
        ctx.fillStyle = '#f5efe0';
        ctx.fillRect(0, 0, size.x, size.y);

        ctx.strokeStyle = 'rgba(120, 53, 15, 0.14)';
        ctx.lineWidth = 1;
        for (let i = 0; i <= size.x; i += 64) {
          ctx.beginPath();
          ctx.moveTo(i, 0);
          ctx.lineTo(i, size.y);
          ctx.stroke();
          ctx.beginPath();
          ctx.moveTo(0, i);
          ctx.lineTo(size.x, i);
          ctx.stroke();
        }

        ctx.strokeStyle = 'rgba(120, 53, 15, 0.28)';
        ctx.strokeRect(0.5, 0.5, size.x - 1, size.y - 1);

        ctx.fillStyle = 'rgba(91, 50, 21, 0.55)';
        ctx.font = '11px system-ui, sans-serif';
        ctx.fillText(`Offline grid · z${coords.z} (${coords.x}, ${coords.y})`, 10, 20);
        return tile;
      },
    });
    return new Grid({ zIndex: 1 });
  }

  function createTileLayer(tilesEndpoint, mode) {
    const TransparentFallback =
      'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
    return L.tileLayer(`${tilesEndpoint}?z={z}&x={x}&y={y}&mode=${encodeURIComponent(mode)}`, {
      maxZoom: 19,
      minZoom: 3,
      zIndex: 2,
      attribution: '&copy; OpenStreetMap contributors (Local Cache)',
      errorTileUrl: TransparentFallback,
    });
  }

  function createMap(container, options = {}) {
    if (!window.L || !container) return null;
    // A page may mount the same workspace map more than once during navigation.
    // Leaflet rejects a second L.map() call on the same DOM element.
    if (container._leaflet_id) return null;
    const center = options.center || [10.3869, 124.983];
    const zoom = options.zoom || 14;
    const tilesEndpoint = options.tilesEndpoint || 'api/tiles.php';

    container.replaceChildren();
    const map = L.map(container, {
      center,
      zoom,
      zoomControl: true,
    });

    const gridLayer = createOfflineGridLayer().addTo(map);
    let mode = options.mode || getMapMode();
    let tileLayer = createTileLayer(tilesEndpoint, mode).addTo(map);

    function setMode(nextMode) {
      mode = nextMode === 'offline' ? 'offline' : 'auto';
      setMapMode(mode);
      if (tileLayer) {
        map.removeLayer(tileLayer);
      }
      tileLayer = createTileLayer(tilesEndpoint, mode).addTo(map);
      return mode;
    }

    return {
      map,
      gridLayer,
      getMode: () => mode,
      setMode,
    };
  }

  async function cacheArea(endpoint, lat, lng, csrfToken) {
    if (typeof csrfToken !== 'string' || csrfToken.length < 32) {
      throw new Error('A valid session token is required to cache map tiles.');
    }
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 15000);
    let res;
    try {
      res = await fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ lat, lng, min_zoom: 13, max_zoom: 15, csrf_token: csrfToken }),
        signal: controller.signal,
      });
    } finally {
      clearTimeout(timeoutId);
    }
    if (!res.ok) {
      throw new Error('Map tile cache request failed with HTTP ' + res.status + '.');
    }
    const payload = await res.json();
    if (!payload || typeof payload !== 'object' || Array.isArray(payload) || payload.ok !== true ||
        !Number.isFinite(Number(payload.total_available)) || !Number.isFinite(Number(payload.downloaded))) {
      throw new Error('Map tile cache response was invalid.');
    }
    return payload;
  }

  function mountBranchDeliveriesMap(options = {}) {
    const container = typeof options.container === 'string'
      ? document.getElementById(options.container)
      : options.container;
    const statusEl = typeof options.status === 'string'
      ? document.getElementById(options.status)
      : options.status;
    const modeBtn = typeof options.modeButton === 'string'
      ? document.getElementById(options.modeButton)
      : options.modeButton;
    const cacheBtn = typeof options.cacheButton === 'string'
      ? document.getElementById(options.cacheButton)
      : options.cacheButton;
    if (!container || !window.L) return null;

    const tilesEndpoint = options.tilesEndpoint || '../api/tiles.php';
    const locationsEndpoint = options.locationsEndpoint || '../api/all_courier_locations.php';
    const cacheEndpoint = options.cacheEndpoint || '../api/cache_viewport_tiles.php';
    const center = options.center || [10.3869, 124.983];
    const zoom = options.zoom || 13;
    const fitPadding = options.fitPadding || [40, 40];
    const includeStatusInPopup = options.includeStatusInPopup !== false;
    const errorStatusText = options.errorStatusText || '';
    const lazy = options.lazy === true;
    const pollMs = Number(options.pollMs) > 0 ? Number(options.pollMs) : 10000;

    let started = false;
    function boot() {
      if (started) return;
      started = true;
      const inst = createMap(container, { center, zoom, tilesEndpoint });
      if (!inst) return;

      if (modeBtn) {
        const syncMode = () => {
          modeBtn.textContent = inst.getMode() === 'offline' ? 'Offline mode: On' : 'Offline mode: Off';
        };
        syncMode();
        modeBtn.addEventListener('click', () => {
          inst.setMode(inst.getMode() === 'offline' ? 'auto' : 'offline');
          syncMode();
        });
      }

      if (cacheBtn) {
        cacheBtn.addEventListener('click', async () => {
          cacheBtn.disabled = true;
          const c = inst.map.getCenter();
          try {
            const res = await cacheArea(cacheEndpoint, c.lat, c.lng, container.dataset.csrfToken || '');
            const available = Number(res.total_available) || 0;
            const downloaded = Number(res.downloaded) || 0;
            const failed = Number(res.failed) || 0;
            if (statusEl) {
              statusEl.textContent = failed > 0
                ? `Offline cache partially ready: ${available} tiles available (${downloaded} new); ${failed} could not be cached.`
                : `Offline cache ready: ${available} tiles (${downloaded} new).`;
            }
          } catch {
            if (statusEl) {
              statusEl.textContent = 'Could not download new tiles right now.';
            }
          }
          cacheBtn.disabled = false;
        });
      }

      const markers = new Map();
      const branchMarkers = new Map();
      let fitted = false;

      async function refresh() {
        try {
          const res = await fetch(locationsEndpoint, { cache: 'no-store' });
          if (!res.ok) return;
          const data = await res.json();
          const bounds = L.latLngBounds();

          (data.branches || []).forEach((b) => {
            const key = `b-${b.branch_id}`;
            const pos = [Number(b.latitude), Number(b.longitude)];
            bounds.extend(pos);
            if (!branchMarkers.has(key)) {
              const m = L.marker(pos, { icon: createPin('branch', 'B') })
                .addTo(inst.map)
                .bindPopup(createPopup(b.branch_name, [b.branch_code]));
              branchMarkers.set(key, m);
            }
          });

          const activeKeys = new Set();
          let liveCount = 0;
          (data.deliveries || []).forEach((d) => {
            if (!d.has_location) return;
            liveCount++;
            const key = `d-${d.ticket_id}`;
            activeKeys.add(key);
            const pos = [Number(d.latitude), Number(d.longitude)];
            bounds.extend(pos);
            const lines = [`Courier: ${d.courier_name}`];
            if (includeStatusInPopup) lines.push(`Status: ${d.run_status}`);
            lines.push(`Updated: ${d.recorded_at_ph || d.recorded_at}`);
            const popupContent = createPopup(`${d.ticket_code} (${d.run_code})`, lines);
            if (markers.has(key)) {
              markers.get(key).setLatLng(pos).setPopupContent(popupContent);
            } else {
              const m = L.marker(pos, { icon: createPin('courier', 'C') })
                .addTo(inst.map)
                .bindPopup(popupContent);
              markers.set(key, m);
            }
          });

          for (const [key, m] of markers.entries()) {
            if (!activeKeys.has(key)) {
              inst.map.removeLayer(m);
              markers.delete(key);
            }
          }

          if (!fitted && bounds.isValid()) {
            inst.map.fitBounds(bounds, { padding: fitPadding, maxZoom: 15 });
            fitted = true;
          }

          const totalRuns = (data.deliveries || []).length;
          if (statusEl) {
            statusEl.textContent = totalRuns === 0
              ? 'No active deliveries.'
              : `${liveCount} of ${totalRuns} active delivery run(s) sharing live GPS.`;
          }
        } catch {
          if (statusEl && errorStatusText) {
            statusEl.textContent = errorStatusText;
          }
        }
      }

      refresh();
      setInterval(() => {
        if (!document.hidden) refresh();
      }, pollMs);
    }

    if (lazy && typeof IntersectionObserver === 'function') {
      const observer = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
          observer.disconnect();
          boot();
        }
      }, { rootMargin: '120px' });
      observer.observe(container);
    } else {
      boot();
    }
    return { boot };
  }

  window.RepairTrackMap = {
    getMapMode,
    setMapMode,
    haversineKm,
    createPin,
    createPopup,
    createMap,
    cacheArea,
    mountBranchDeliveriesMap,
  };
})();
