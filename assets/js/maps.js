// ============================================================
//  Swift-Way Delivery — Interactive Route & Global Hub Maps
//  Powered by Leaflet.js + CartoDB / OpenStreetMap
// ============================================================

(function () {
  if (typeof L === 'undefined') return;

  // Instant lookup table for major global cities, airports, and logistics hubs
  const HUB_COORDS = {
    'dallas': [32.7767, -96.7970],
    'dfw': [32.8998, -97.0403],
    'new york': [40.7128, -74.0060],
    'hudson yards': [40.7536, -74.0020],
    'jfk': [40.6413, -73.7781],
    'memphis': [35.1495, -90.0490],
    'atlanta': [33.7490, -84.3880],
    'hartsfield': [33.6407, -84.4277],
    'los angeles': [34.0522, -118.2437],
    'lax': [33.9416, -118.4085],
    'miami': [25.7617, -80.1918],
    'brickell': [25.7617, -80.1918],
    'houston': [29.7604, -95.3698],
    'chicago': [41.8781, -87.6298],
    'seattle': [47.6062, -122.3321],
    'san francisco': [37.7749, -122.4194],
    'boston': [42.3601, -71.0589],
    'washington': [38.9072, -77.0369],
    'toronto': [43.6532, -79.3832],
    'vancouver': [49.2827, -123.1207],
    'mexico city': [19.4326, -99.1332],
    'london': [51.5074, -0.1278],
    'heathrow': [51.4700, -0.4543],
    'manchester': [53.4808, -2.2426],
    'paris': [48.8566, 2.3522],
    'frankfurt': [50.1109, 8.6821],
    'amsterdam': [52.3676, 4.9041],
    'rotterdam': [51.9244, 4.4777],
    'madrid': [40.4168, -3.7038],
    'rome': [41.9028, 12.4964],
    'zurich': [47.3769, 8.5417],
    'dubai': [25.2048, 55.2708],
    'abu dhabi': [24.4539, 54.3773],
    'doha': [25.2854, 51.5310],
    'riyadh': [24.7136, 46.6753],
    'lagos': [6.5244, 3.3792],
    'abuja': [9.0765, 7.3986],
    'accra': [5.6037, -0.1870],
    'nairobi': [-1.2921, 36.8219],
    'johannesburg': [-26.2041, 28.0473],
    'cairo': [30.0444, 31.2357],
    'singapore': [1.3521, 103.8198],
    'hong kong': [22.3193, 114.1694],
    'shanghai': [31.2304, 121.4737],
    'shenzhen': [22.5431, 114.0579],
    'beijing': [39.9042, 116.4074],
    'tokyo': [35.6762, 139.6503],
    'seoul': [37.5665, 126.9780],
    'mumbai': [19.0760, 72.8777],
    'delhi': [28.7041, 77.1025],
    'sydney': [-33.8688, 151.2093],
    'melbourne': [-37.8136, 144.9631],
    'sao paulo': [-23.5505, -46.6333],
    'uk': [51.5074, -0.1278],
    'usa': [39.8283, -98.5795],
    'tx': [32.7767, -96.7970],
    'ny': [40.7128, -74.0060],
    'ca': [34.0522, -118.2437],
    'fl': [25.7617, -80.1918],
    'ga': [33.7490, -84.3880],
    'tn': [35.1495, -90.0490]
  };

  function matchKnownCoords(text) {
    if (!text) return null;
    const lower = text.toLowerCase();
    for (const key of Object.keys(HUB_COORDS)) {
      if (key.length > 2 && lower.includes(key)) {
        return HUB_COORDS[key];
      }
    }
    const tokens = lower.split(/[,\s]+/);
    for (const t of tokens) {
      if (HUB_COORDS[t]) return HUB_COORDS[t];
    }
    return null;
  }

  async function resolveLocation(text, fallback) {
    const instant = matchKnownCoords(text);
    if (instant) return instant;
    if (!text) return fallback;
    try {
      const q = encodeURIComponent(text);
      const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${q}`);
      if (res.ok) {
        const data = await res.json();
        if (data && data[0]) {
          return [parseFloat(data[0].lat), parseFloat(data[0].lon)];
        }
      }
    } catch (_) { /* silent fallback */ }
    return fallback;
  }

  function makePinIcon(color, pulse) {
    const ring = pulse
      ? `<span class="map-pin-pulse" style="background:${color};"></span>`
      : '';
    return L.divIcon({
      className: 'sw-map-pin',
      html: `<div class="map-pin-wrap">${ring}<span class="map-pin-core" style="background:${color};"></span></div>`,
      iconSize: [22, 22],
      iconAnchor: [11, 11],
      popupAnchor: [0, -12]
    });
  }

  // ── 1. Shipment Live Route Map ──────────────────────────────────────
  const routeEl = document.getElementById('shipmentRouteMap');
  if (routeEl) {
    const originText  = routeEl.dataset.origin || '';
    const currentText = routeEl.dataset.current || '';
    const destText    = routeEl.dataset.dest || '';
    const accent      = routeEl.dataset.accent || '#F59E0B';
    const statusColor = routeEl.dataset.statusColor || '#F59E0B';
    const statusLabel = routeEl.dataset.statusLabel || 'In Transit';
    const carrierName = routeEl.dataset.carrier || 'Swift-Way Express';
    const tn          = routeEl.dataset.tn || '';

    const map = L.map(routeEl, {
      scrollWheelZoom: false,
      zoomControl: true
    }).setView([36, -45], 3);

    const lightTiles = L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
      attribution: '&copy; OpenStreetMap &copy; CARTO',
      maxZoom: 18
    });
    const darkTiles = L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
      attribution: '&copy; OpenStreetMap &copy; CARTO',
      maxZoom: 18
    });
    lightTiles.addTo(map);

    let isDark = false;
    const toggleBtn = document.getElementById('mapThemeToggle');
    if (toggleBtn) {
      toggleBtn.addEventListener('click', () => {
        if (isDark) {
          map.removeLayer(darkTiles);
          lightTiles.addTo(map);
          toggleBtn.textContent = '🌙 Dark Map';
        } else {
          map.removeLayer(lightTiles);
          darkTiles.addTo(map);
          toggleBtn.textContent = '☀️ Light Map';
        }
        isDark = !isDark;
      });
    }

    (async () => {
      const originPt  = await resolveLocation(originText, [32.7767, -96.7970]);
      const destPt    = await resolveLocation(destText, [40.7128, -74.0060]);
      const midFallback = [(originPt[0] + destPt[0]) / 2, (originPt[1] + destPt[1]) / 2];
      const currPt    = currentText ? await resolveLocation(currentText, midFallback) : midFallback;

      // Traveled leg (solid carrier accent)
      L.polyline([originPt, currPt], {
        color: accent,
        weight: 4,
        opacity: 0.92
      }).addTo(map);

      // Remaining leg (dashed)
      L.polyline([currPt, destPt], {
        color: '#64748B',
        weight: 3,
        dashArray: '8, 8',
        opacity: 0.75
      }).addTo(map);

      L.marker(originPt, { icon: makePinIcon('#10B981', false) })
        .addTo(map)
        .bindPopup(`<strong>Origin</strong><br>${originText}`);

      const currMarker = L.marker(currPt, { icon: makePinIcon(statusColor, true) })
        .addTo(map)
        .bindPopup(`<strong>${carrierName} · ${tn}</strong><br>${statusLabel}<br><small>${currentText || 'In Transit'}</small>`);
      currMarker.openPopup();

      L.marker(destPt, { icon: makePinIcon('#0F172A', false) })
        .addTo(map)
        .bindPopup(`<strong>Destination</strong><br>${destText}`);

      const bounds = L.latLngBounds([originPt, currPt, destPt]);
      map.fitBounds(bounds, { padding: [46, 46], maxZoom: 7 });

      const recenterBtn = document.getElementById('mapRecenterBtn');
      if (recenterBtn) {
        recenterBtn.addEventListener('click', () => {
          map.fitBounds(bounds, { padding: [46, 46], maxZoom: 7 });
        });
      }
    })();
  }

  // ── 2. Global Dispatch Hub Network Map (Homepage) ───────────────────
  const netEl = document.getElementById('globalNetworkMap');
  if (netEl) {
    const netMap = L.map(netEl, {
      scrollWheelZoom: false,
      zoomControl: true
    }).setView([26, 8], 2);

    L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
      attribution: '&copy; OpenStreetMap &copy; CARTO',
      maxZoom: 12,
      minZoom: 2
    }).addTo(netMap);

    const hubs = [
      { name: 'Dallas SuperHub (HQ)', coords: [32.7767, -96.7970], code: 'DFW' },
      { name: 'New York Gateway', coords: [40.7128, -74.0060], code: 'JFK' },
      { name: 'Memphis Air Cargo Hub', coords: [35.1495, -90.0490], code: 'MEM' },
      { name: 'Miami Americas Hub', coords: [25.7617, -80.1918], code: 'MIA' },
      { name: 'London Heathrow Gateway', coords: [51.4700, -0.4543], code: 'LHR' },
      { name: 'Frankfurt Euro Hub', coords: [50.1109, 8.6821], code: 'FRA' },
      { name: 'Dubai MEA SuperHub', coords: [25.2048, 55.2708], code: 'DXB' },
      { name: 'Lagos West Africa Hub', coords: [6.5244, 3.3792], code: 'LOS' },
      { name: 'Singapore APAC Hub', coords: [1.3521, 103.8198], code: 'SIN' },
      { name: 'Hong Kong Express Hub', coords: [22.3193, 114.1694], code: 'HKG' },
      { name: 'Tokyo Narita Cargo', coords: [35.6762, 139.6503], code: 'NRT' }
    ];

    const corridors = [
      [[32.7767, -96.7970], [40.7128, -74.0060]],
      [[40.7128, -74.0060], [51.4700, -0.4543]],
      [[51.4700, -0.4543], [50.1109, 8.6821]],
      [[50.1109, 8.6821], [25.2048, 55.2708]],
      [[51.4700, -0.4543], [6.5244, 3.3792]],
      [[25.2048, 55.2708], [1.3521, 103.8198]],
      [[1.3521, 103.8198], [22.3193, 114.1694]],
      [[22.3193, 114.1694], [35.6762, 139.6503]],
      [[32.7767, -96.7970], [35.1495, -90.0490]],
      [[35.1495, -90.0490], [25.7617, -80.1918]]
    ];

    corridors.forEach(line => {
      L.polyline(line, {
        color: '#F59E0B',
        weight: 1.8,
        opacity: 0.55,
        dashArray: '5, 6'
      }).addTo(netMap);
    });

    hubs.forEach(h => {
      L.marker(h.coords, { icon: makePinIcon('#F59E0B', true) })
        .addTo(netMap)
        .bindPopup(`<strong>${h.name}</strong><br><span style="font-family:monospace;">${h.code} · Active 24/7</span>`);
    });
  }
})();
