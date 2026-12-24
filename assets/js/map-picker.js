(() => {
  // Nominatim usage policy: at most one request per second, no search-as-you-type.
  const GAP_MS = 1100;
  const lastSearch = () => Number(sessionStorage.getItem('hs-last-search') || 0);

  document.querySelectorAll('[data-map-picker]').forEach(root => {
    const find = selector => root.querySelector(selector);
    const address = find('[name="address"]');
    const latInput = find('[name="latitude"]');
    const lngInput = find('[name="longitude"]');
    const button = find('[data-search]');
    const centre = find('[data-centre]');
    const status = find('[data-status]');
    const results = find('[data-results]');
    const say = message => { status.textContent = message; };
    let map = null;
    let marker = null;
    let busy = false;

    function setPin(lat, lng, zoom) {
      const point = L.latLng(lat, lng).wrap();
      latInput.value = point.lat.toFixed(7);
      lngInput.value = point.lng.toFixed(7);
      if (!marker) {
        marker = L.marker(point, { draggable: true }).addTo(map);
        marker.on('dragend', () => { const p = marker.getLatLng(); setPin(p.lat, p.lng); });
      } else {
        marker.setLatLng(point);
      }
      if (zoom) map.setView(point, zoom);
      latInput.dispatchEvent(new Event('input', { bubbles: true })); // clears the error
    }

    if (window.L) {
      const saved = latInput.value !== '' && lngInput.value !== '';
      map = L.map(find('[data-canvas]')).setView(saved ? [latInput.value, lngInput.value] : [22.9, 79], saved ? 15 : 4);
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors'
      }).addTo(map);
      if (saved) setPin(Number(latInput.value), Number(lngInput.value));
      map.on('click', event => setPin(event.latlng.lat, event.latlng.lng));
      centre.addEventListener('click', () => { const c = map.getCenter(); setPin(c.lat, c.lng); });
    } else {
      say(root.dataset.msgMap);
      centre.disabled = true;
    }

    function choose(place) {
      address.value = place.display_name.slice(0, address.maxLength);
      address.dispatchEvent(new Event('input', { bubbles: true }));
      if (map) setPin(Number(place.lat), Number(place.lon), 16);
      results.replaceChildren();
      say('');
    }

    async function search() {
      if (busy) return;
      const query = address.value.trim();
      results.replaceChildren();
      if (!query) { say(root.dataset.msgEmpty); return; }

      busy = true;
      button.disabled = true;
      say('Searching…');
      try {
        const wait = lastSearch() + GAP_MS - Date.now();
        if (wait > 0) await new Promise(done => setTimeout(done, wait));
        sessionStorage.setItem('hs-last-search', String(Date.now()));

        const params = new URLSearchParams({ format: 'jsonv2', limit: '5', q: query });
        const response = await fetch(`https://nominatim.openstreetmap.org/search?${params}`, {
          signal: AbortSignal.timeout(8000)
        });
        if (!response.ok) throw new Error(String(response.status));
        const places = await response.json();

        if (!places.length) say(root.dataset.msgNone);
        else if (places.length === 1) choose(places[0]);
        else {
          say('Choose the right address:');
          places.forEach(place => {
            const item = document.createElement('li');
            const pick = document.createElement('button');
            pick.type = 'button';
            pick.textContent = place.display_name;
            pick.addEventListener('click', () => choose(place));
            item.append(pick);
            results.append(item);
          });
        }
      } catch (error) {
        say(root.dataset.msgFailed);
      } finally {
        busy = false;
        button.disabled = false;
      }
    }

    button.addEventListener('click', search);
    // Enter in the address box searches. It does not move to the next step.
    address.addEventListener('keydown', event => {
      if (event.key === 'Enter') { event.preventDefault(); search(); }
    });
  });
})();
