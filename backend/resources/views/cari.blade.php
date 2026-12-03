@extends('layouts.app', ['map' => true])
@section('title', 'Cari kebun & lahan di peta')
@push('meta')
<meta name="description" content="Cari kebun sawit, karet, dan lahan di Riau dengan batas petak yang jelas dan label risiko kawasan hutan.">
@endpush

@section('style')
  .search{display:grid;grid-template-columns:440px 1fr;height:calc(100% - 60px)}
  .panel{border-right:1px solid var(--line);display:flex;flex-direction:column;min-height:0}
  .filters{padding:16px 18px;border-bottom:1px solid var(--line);display:grid;grid-template-columns:1fr 1fr;gap:10px}
  .filters select,.filters input{min-height:40px;font-size:14px}
  .filters .full{grid-column:1/-1;display:flex;justify-content:space-between;align-items:center;font-size:14px}
  .list{overflow:auto;padding:16px 18px;display:grid;grid-auto-rows:max-content;gap:14px;align-content:start}
  .empty{text-align:center;padding:40px 10px;color:var(--muted)}
  .empty b{display:block;color:var(--text);font-size:16px;margin-bottom:6px}
  .mapwrap{position:relative}
  #map{position:absolute;inset:0}
  .maptools{position:absolute;top:14px;right:14px;z-index:2;background:#fff;border-radius:var(--r);padding:10px 12px;box-shadow:0 2px 10px rgba(0,0,0,.18);font-size:14px}
  .msearch{position:absolute;top:14px;left:14px;z-index:4;display:flex;gap:6px;width:min(380px,calc(100% - 260px))}
  .msearch input{min-height:40px;border:0;box-shadow:0 2px 10px rgba(0,0,0,.18)}
  .msearch .btn{min-height:40px;box-shadow:0 2px 10px rgba(0,0,0,.18)}
  .place-results{position:absolute;top:46px;left:0;right:0;background:#fff;border-radius:var(--r);box-shadow:0 6px 20px rgba(0,0,0,.22);list-style:none;padding:4px 0;max-height:300px;overflow:auto}
  .place-results li{padding:9px 12px;cursor:pointer;font-size:14px;display:grid}
  .place-results li span{color:var(--muted);font-size:12.5px}
  .place-results li:hover,.place-results li:focus{background:var(--primary-soft);outline:none}
  .place-results li.muted{cursor:default;color:var(--muted)}
  .maptools label{display:flex;gap:8px;align-items:center;cursor:pointer}
  .count{position:absolute;bottom:28px;left:50%;transform:translateX(-50%);background:#111827;color:#fff;border-radius:999px;padding:7px 16px;font-size:13.5px;font-weight:500;z-index:2;white-space:nowrap}
  .maplibregl-popup-content{padding:0;border-radius:12px;overflow:hidden;width:260px}
  .maplibregl-popup-content .lcard{border:0;border-radius:0}
  .toggle-view{display:none}
  @media (max-width:900px){
    .search{grid-template-columns:1fr;grid-template-rows:auto 1fr;height:auto;min-height:calc(100% - 60px)}
    .mapwrap{height:55vh;order:-1}
    .panel{border-right:0}
    .count{display:none!important}
    .msearch{width:auto;right:14px;top:62px}
  }
@endsection

@section('body')
<main class="search">
  <aside class="panel">
    <form class="filters" id="filters" aria-label="Saring iklan">
      <select name="land_use" aria-label="Jenis lahan">
        <option value="">Semua jenis lahan</option>
        @foreach (\App\Models\Listing::LAND_USES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
      </select>
      <select name="label" aria-label="Label risiko">
        <option value="">Semua label</option>
        <option value="green">Risiko rendah</option>
        <option value="yellow">Perlu dicek</option>
        <option value="red">Risiko tinggi</option>
        <option value="none">Belum dicek</option>
      </select>
      <input type="number" name="min_ha" min="0" step="0.1" placeholder="Luas min (ha)" aria-label="Luas minimal hektar">
      <input type="number" name="max_ha" min="0" step="0.1" placeholder="Luas maks (ha)" aria-label="Luas maksimal hektar">
      <select name="max_price_ha" aria-label="Harga maksimal per hektar">
        <option value="">Harga/ha berapa saja</option>
        <option value="50000000">≤ Rp50 jt/ha</option>
        <option value="100000000">≤ Rp100 jt/ha</option>
        <option value="150000000">≤ Rp150 jt/ha</option>
        <option value="250000000">≤ Rp250 jt/ha</option>
      </select>
      <select name="doc_type" aria-label="Jenis surat">
        <option value="">Semua jenis surat</option>
        @foreach (\App\Models\Listing::DOC_TYPES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
      </select>
      <div class="full"><span class="muted" id="summary">Memuat…</span><button type="reset" class="btn btn-ghost btn-sm">Hapus filter</button></div>
    </form>
    <div class="list" id="list" aria-live="polite"></div>
  </aside>
  <div class="mapwrap">
    <div id="map" role="application" aria-label="Peta iklan petak. Daftar iklan yang sama ada di panel kiri."></div>
    <div class="count" id="count" hidden></div>
    <form class="msearch" id="msearch" role="search"><input type="text" id="mq" placeholder="Cari perumahan, desa, atau koordinat" aria-label="Cari nama tempat atau koordinat"><button class="btn btn-primary btn-sm">Cari</button></form>
    <div class="maptools"><label><input type="checkbox" id="kawasan"> Tampilkan kawasan hutan</label><label style="margin-top:6px"><input type="checkbox" id="sharp"> Citra lebih tajam (kota)</label></div>
  </div>
</main>
@endsection

@push('scripts')
<script>
(() => {
  const { $, api, card, mapStyle, labelColorExpr, fmt } = Petak;
  const params = new URLSearchParams(location.search);
  const form = $('#filters');
  for (const [k, v] of params) if (form.elements[k]) form.elements[k].value = v;

  const start = params.get('at')?.split(',').map(Number);
  const map = new maplibregl.Map({
    container: 'map', style: mapStyle(), maxZoom: 20, attributionControl: { compact: true },
    center: start?.length === 3 ? [start[1], start[0]] : [101.6, 0.6], zoom: start?.length === 3 ? start[2] : 7.4,
  });
  map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'bottom-right');
  $('#kawasan').onchange = (e) => map.setLayoutProperty('kawasan', 'visibility', e.target.checked ? 'visible' : 'none');

  let data = { type: 'FeatureCollection', features: [] };
  let hoverId = null;

  function query() {
    const b = map.getBounds();
    const q = new URLSearchParams({ bbox: [b.getWest(), b.getSouth(), b.getEast(), b.getNorth()].map((v) => v.toFixed(5)).join(','), zoom: map.getZoom().toFixed(1) });
    for (const el of form.elements) if (el.name && el.value) q.set(el.name, el.value);
    return q;
  }

  let timer, seq = 0;
  function load() {
    clearTimeout(timer);
    timer = setTimeout(async () => {
      const my = ++seq;
      const q = query();
      // Simpan posisi & filter di URL supaya bisa dibagikan
      const keep = new URLSearchParams([...q].filter(([k]) => !['bbox', 'zoom'].includes(k)));
      const c = map.getCenter();
      keep.set('at', `${c.lat.toFixed(4)},${c.lng.toFixed(4)},${map.getZoom().toFixed(1)}`);
      history.replaceState(null, '', '/cari?' + keep);
      try {
        const fc = await api('GET', '/map/listings?' + q);
        if (my !== seq) return;
        data = fc;
        map.getSource('listings')?.setData(fc);
        render();
      } catch (e) {
        $('#list').innerHTML = `<div class="err">${Petak.esc(e.message)}</div>`;
      }
    }, 250);
  }

  function render() {
    const n = data.features.length;
    $('#summary').textContent = n ? `${n} petak di area peta` : 'Tidak ada petak di area ini';
    $('#count').hidden = !n;
    $('#count').textContent = `${n} petak dijual di area ini`;
    $('#list').innerHTML = n
      ? data.features.map((f) => card(f.properties, f.geometry)).join('')
      : `<div class="empty"><b>Belum ada petak di area ini</b>Geser atau perkecil peta, atau hapus sebagian filter.<br><br><a class="btn btn-secondary btn-sm" href="/cek">Pasang iklan petak Anda</a></div>`;
    for (const el of document.querySelectorAll('#list .lcard')) {
      el.addEventListener('mouseenter', () => highlight(el.dataset.id));
      el.addEventListener('mouseleave', () => highlight(null));
    }
  }

  function highlight(id) {
    hoverId = id;
    if (map.getLayer('listings-hl')) map.setFilter('listings-hl', ['==', ['get', 'id'], id ?? '']);
    document.querySelectorAll('#list .lcard').forEach((el) => el.classList.toggle('hl', el.dataset.id === id));
  }

  // style.load: tidak menunggu tile citra selesai (penting di sinyal lemah)
  map.once('style.load', () => {
    map.addSource('listings', { type: 'geojson', data, promoteId: 'id' });
    map.addLayer({ id: 'listings-fill', type: 'fill', source: 'listings', paint: { 'fill-color': labelColorExpr, 'fill-opacity': 0.25 } });
    map.addLayer({ id: 'listings-line', type: 'line', source: 'listings', paint: { 'line-color': labelColorExpr, 'line-width': 2 } });
    map.addLayer({ id: 'listings-hl', type: 'line', source: 'listings', filter: ['==', ['get', 'id'], ''], paint: { 'line-color': '#fff', 'line-width': 4 } });
    // Petak kecil tak terlihat saat zoom jauh: tampilkan juga sebagai titik
    map.addLayer({ id: 'listings-dot', type: 'circle', source: 'listings', maxzoom: 11, paint: { 'circle-radius': 6, 'circle-color': labelColorExpr, 'circle-stroke-color': '#fff', 'circle-stroke-width': 2 } });

    const popup = new maplibregl.Popup({ closeButton: true, maxWidth: '280px', offset: 8 });
    for (const layer of ['listings-fill', 'listings-dot']) {
      map.on('click', layer, (e) => {
        const f = data.features.find((x) => x.properties.id === e.features[0].properties.id);
        if (f) popup.setLngLat(e.lngLat).setHTML(card(f.properties, f.geometry)).addTo(map);
      });
      map.on('mouseenter', layer, (e) => ((map.getCanvas().style.cursor = 'pointer'), highlight(e.features[0].properties.id)));
      map.on('mouseleave', layer, () => ((map.getCanvas().style.cursor = ''), highlight(null)));
    }
  });
  map.on('moveend', load);
  load();

  placeSearch({ form: $('#msearch'), input: $('#mq'), map });
  bindSharpToggle($('#sharp'), map);
  form.addEventListener('change', load);
  form.addEventListener('reset', () => setTimeout(load));
})();
</script>
@endpush
