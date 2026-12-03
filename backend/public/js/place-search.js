/* Kotak cari di atas peta: koordinat ("0.4812, 101.4471") langsung terbang, selain itu cari nama tempat
   (perumahan, desa, jalan) lewat /api/v1/geocode lalu tampilkan pilihan. */
window.placeSearch = ({ form, input, map, onError = alert }) => {
  const list = document.createElement('ul');
  list.className = 'place-results';
  list.hidden = true;
  list.setAttribute('role', 'listbox');
  form.appendChild(list);
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

  function go(r) {
    list.hidden = true;
    // extent Photon: [minLon, maxLat, maxLon, minLat]; perumahan/desa punya extent, titik jalan tidak
    if (r.extent) map.fitBounds([[r.extent[0], r.extent[3]], [r.extent[2], r.extent[1]]], { padding: 40, maxZoom: 18 });
    else map.flyTo({ center: [r.lon, r.lat], zoom: 17 });
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const q = input.value.trim();
    const m = q.match(/^\s*(-?\d+(?:[.,]\d+)?)\s*[, ;]\s*(-?\d+(?:[.,]\d+)?)\s*$/);
    if (m) {
      let [a, b] = [parseFloat(m[1].replace(',', '.')), parseFloat(m[2].replace(',', '.'))];
      if (Math.abs(a) > 90) [a, b] = [b, a]; // bujur ditulis duluan
      list.hidden = true;
      return map.flyTo({ center: [b, a], zoom: 17 });
    }
    if (q.length < 3) return onError('Tulis nama tempat (mis. "Perumahan Villa Melati Panam") atau koordinat "lintang, bujur".');

    list.innerHTML = '<li class="muted">Mencari…</li>';
    list.hidden = false;
    try {
      const res = await fetch('/api/v1/geocode?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
      const json = await res.json();
      if (!res.ok) throw new Error(json.error?.message || 'Pencarian gagal.');
      const rows = json.data;
      if (!rows.length) {
        list.innerHTML = '<li class="muted">Tidak ketemu di Riau. Coba nama desa/kecamatan, atau tempel koordinat dari Google Maps.</li>';
        return;
      }
      if (rows.length === 1) return go(rows[0]);
      list.innerHTML = rows.map((r, i) => `<li role="option" tabindex="0" data-i="${i}"><b>${esc(r.name)}</b><span>${esc(r.area)}</span></li>`).join('');
      list.querySelectorAll('[data-i]').forEach((li) => {
        const pick = () => go(rows[li.dataset.i]);
        li.addEventListener('click', pick);
        li.addEventListener('keydown', (ev) => ev.key === 'Enter' && pick());
      });
    } catch (err) {
      list.hidden = true;
      onError(err.message);
    }
  });
  input.addEventListener('input', () => (list.hidden = true));
  document.addEventListener('click', (e) => !form.contains(e.target) && (list.hidden = true));
};

/** Citra satelit Esri. "clarity" lebih tajam di perkotaan/perumahan, tapi di kebun hanya sampai z17. */
const SAT_TILES = {
  standar: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
  clarity: 'https://clarity.maptiles.arcgis.com/arcgis/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
};
/** Di layar HP/retina pakai tile satu level lebih detail supaya tidak buram. */
window.satSource = () => ({
  type: 'raster',
  tileSize: window.devicePixelRatio > 1.3 ? 128 : 256,
  maxzoom: 19, // data asli Esri di Riau ±50 cm; lebih dari itu hanya diperbesar
  tiles: [SAT_TILES.standar],
  attribution: 'Citra © Esri, Maxar, Earthstar Geographics',
});
/** Kotak centang "Citra lebih tajam" → ganti tile sumber 'sat'. */
window.bindSharpToggle = (checkbox, map) => checkbox.addEventListener('change', () => map.getSource('sat')?.setTiles([checkbox.checked ? SAT_TILES.clarity : SAT_TILES.standar]));
window.satPaint = { 'raster-contrast': 0.08, 'raster-saturation': 0.12, 'raster-fade-duration': 150 };

/** 450 m² · 1,25 ha */
window.fmtArea = (m2) => (m2 < 10000 ? Math.round(m2).toLocaleString('id-ID') + ' m²' : (m2 / 10000).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ha');
