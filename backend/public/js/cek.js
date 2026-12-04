/* Cek Lokasi web: gambar petak → masuk (OTP) → simpan → Cek Lokasi → hasil. Tanpa build step. */
(() => {
  const P = window.PETAK;
  const $ = (s) => document.querySelector(s);
  const fmt = (n, d = 0) => Number(n).toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

  // ---------- API (sesi cookie Sanctum) ----------
  let csrfReady = false;
  const cookie = (name) => decodeURIComponent((document.cookie.split('; ').find((c) => c.startsWith(name + '=')) || '').split('=')[1] || '');
  async function api(method, path, body) {
    if (!csrfReady && method !== 'GET') {
      await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' });
      csrfReady = true;
    }
    const res = await fetch('/api/v1' + path, {
      method,
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': cookie('XSRF-TOKEN') },
      body: body ? JSON.stringify(body) : undefined,
    });
    const json = res.status === 204 ? {} : await res.json().catch(() => ({}));
    if (!res.ok) {
      const err = new Error(json.error?.message || 'Terjadi kesalahan. Coba lagi.');
      err.status = res.status;
      err.code = json.error?.code;
      throw err;
    }
    return json.data;
  }

  // ---------- Geometri di browser (untuk tampilan; server tetap penentu) ----------
  const R = 6378137, rad = (d) => (d * Math.PI) / 180;
  function ringArea(c) {
    let a = 0;
    for (let i = 0; i < c.length - 1; i++) a += rad(c[i + 1][0] - c[i][0]) * (2 + Math.sin(rad(c[i][1])) + Math.sin(rad(c[i + 1][1])));
    return Math.abs((a * R * R) / 2);
  }
  const polyArea = (rings) => rings.reduce((s, r, i) => s + (i === 0 ? 1 : -1) * ringArea(r), 0);
  function dist(a, b) {
    const dLat = rad(b[1] - a[1]), dLon = rad(b[0] - a[0]);
    const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a[1])) * Math.cos(rad(b[1])) * Math.sin(dLon / 2) ** 2;
    return 2 * R * Math.asin(Math.sqrt(h));
  }
  const fmtDist = (m) => (m >= 1000 ? fmt(m / 1000, 1) + ' km' : m < 100 ? fmt(m, 1) + ' m' : fmt(m) + ' m');

  // ---------- Peta ----------
  const kemenhutTiles = (service, extra = '') =>
    `${P.kemenhut}/${service}/MapServer/export?bbox={bbox-epsg-3857}&bboxSR=3857&imageSR=3857&size=256,256&format=png32&transparent=true&layers=show:0&f=image${extra}`;
  const NO_APL = '&layerDefs=' + encodeURIComponent(JSON.stringify({ 0: 'FUNGSIKWS NOT IN (100700,500100,500300)' }));
  const baseStyle = {
    version: 8,
    sources: {
      sat: satSource(),
      kawasan: { type: 'raster', tileSize: 256, tiles: [kemenhutTiles('Peta_Interaktif_2026/KWSHUTAN_AR_250K', NO_APL)], attribution: 'Kawasan hutan & PIPPIB © Kemenhut' },
      pippib: { type: 'raster', tileSize: 256, tiles: [kemenhutTiles('Peta_Interaktif_2026/PIPPIB_AR_250K')] },
    },
    layers: [
      { id: 'sat', type: 'raster', source: 'sat', paint: satPaint },
      { id: 'kawasan', type: 'raster', source: 'kawasan', paint: { 'raster-opacity': 0.5 }, layout: { visibility: 'none' } },
      { id: 'pippib', type: 'raster', source: 'pippib', paint: { 'raster-opacity': 0.55 }, layout: { visibility: 'none' } },
    ],
  };
  const riauCenter = [(P.bbox[0] + P.bbox[2]) / 2, (P.bbox[1] + P.bbox[3]) / 2];

  // ---------- Langkah 1: gambar ----------
  let map, draw, geometry = null, fromFile = false, edgeMarkers = [];

  function initDraw() {
    map = new maplibregl.Map({ container: 'map', style: baseStyle, center: riauCenter, zoom: 8, maxZoom: 20, attributionControl: { compact: true } });
    map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'bottom-right');
    map.addControl(new maplibregl.GeolocateControl({ positionOptions: { enableHighAccuracy: true } }), 'bottom-right');

    map.once('style.load', () => {
      const { TerraDraw, TerraDrawPolygonMode, TerraDrawSelectMode, ValidateNotSelfIntersecting } = terraDraw;
      draw = new TerraDraw({
        adapter: new terraDrawMaplibreGlAdapter.TerraDrawMapLibreGLAdapter({ map }),
        modes: [
          new TerraDrawPolygonMode({
            validation: (f) => ValidateNotSelfIntersecting(f),
            styles: { fillColor: '#16A34A', fillOpacity: 0.25, outlineColor: '#FFFFFF', outlineWidth: 2.5, closingPointColor: '#FFFFFF', closingPointOutlineColor: '#1F6B4A', closingPointWidth: 7 },
          }),
          new TerraDrawSelectMode({
            flags: { polygon: { feature: { draggable: true, coordinates: { midpoints: true, draggable: true, deletable: true } } } },
            validation: (f) => ValidateNotSelfIntersecting(f),
            styles: { selectedPolygonColor: '#16A34A', selectedPolygonFillOpacity: 0.3, selectedPolygonOutlineColor: '#FFFFFF', selectedPolygonOutlineWidth: 3, selectionPointColor: '#FFFFFF', selectionPointOutlineColor: '#1F6B4A', selectionPointWidth: 7, midPointColor: '#E5E7EB', midPointOutlineColor: '#1F6B4A' },
          }),
        ],
      });
      draw.start();
      draw.setMode('polygon');
      draw.on('change', () => update());
      draw.on('finish', (id) => {
        draw.setMode('select');
        draw.selectFeature(id);
        update();
      });
    });

    document.querySelectorAll('[data-layer]').forEach((cb) =>
      cb.addEventListener('change', () => map.setLayoutProperty(cb.dataset.layer, 'visibility', cb.checked ? 'visible' : 'none')),
    );

    $('#clear').onclick = () => {
      draw.clear();
      draw.setMode('polygon');
      fromFile = false;
      update();
    };
    $('#m-tap').onclick = () => setMethod('tap');
    $('#m-file').onclick = () => $('#file').click();
    $('#file').onchange = (e) => e.target.files[0] && loadFile(e.target.files[0]);
    placeSearch({ form: $('#search'), input: $('#q'), map, onError: showDrawError });
    bindSharpToggle($('#sharp'), map);
    $('#go').onclick = submit;
  }

  function setMethod(m) {
    $('#m-tap').classList.toggle('active', m === 'tap');
    $('#m-file').classList.toggle('active', m === 'file');
  }

  function currentPolygon() {
    const f = draw?.getSnapshot().find((x) => x.geometry.type === 'Polygon');
    return f ? f.geometry : null;
  }

  function update() {
    geometry = currentPolygon();
    const closed = !!geometry && geometry.coordinates[0].length >= 4;
    const area = closed ? polyArea(geometry.coordinates) : 0;
    const ring = closed ? geometry.coordinates[0] : [];
    let perim = 0;
    for (let i = 0; i < ring.length - 1; i++) perim += dist(ring[i], ring[i + 1]);
    const inRiau = closed && ring.every(([x, y]) => x >= P.bbox[0] && x <= P.bbox[2] && y >= P.bbox[1] && y <= P.bbox[3]);
    const sizeOk = area >= P.minM2 && area <= P.maxM2;

    $('#area').innerHTML = area < 10000 ? `${fmt(area)}<em>m²</em>` : `${fmt(area / 10000, 2)}<em>ha</em>`;
    $('#perim').innerHTML = `${fmt(perim)}<em>m</em>`;
    setCheck('closed', closed ? 'ok' : null);
    setCheck('simple', closed ? 'ok' : null); // digambar: validasi Terra Draw menolak garis memotong; file: diperiksa server
    setCheck('size', closed ? (sizeOk ? 'ok' : 'bad') : null);
    setCheck('riau', closed ? (inRiau ? 'ok' : 'bad') : null);
    $('#go').disabled = !(closed && sizeOk && inRiau);
    $('#hint').textContent = closed ? 'Seret titik putih untuk merapikan batas' : 'Klik sudut-sudut lokasi di peta';
    $('#draw-err').hidden = true;

    edgeMarkers.forEach((m) => m.remove());
    edgeMarkers = [];
    if (closed && ring.length <= 60) {
      for (let i = 0; i < ring.length - 1; i++) {
        const el = document.createElement('div');
        el.className = 'edge-label';
        el.textContent = fmtDist(dist(ring[i], ring[i + 1]));
        edgeMarkers.push(new maplibregl.Marker({ element: el }).setLngLat([(ring[i][0] + ring[i + 1][0]) / 2, (ring[i][1] + ring[i + 1][1]) / 2]).addTo(map));
      }
    }
  }

  function setCheck(k, state) {
    const li = document.querySelector(`#checks [data-k="${k}"]`);
    li.className = state || '';
    li.querySelector('i').textContent = state === 'ok' ? '✓' : state === 'bad' ? '✕' : '';
  }

  function showDrawError(msg) {
    const e = $('#draw-err');
    e.textContent = msg;
    e.hidden = false;
  }

  async function loadFile(file) {
    setMethod('file');
    const text = await file.text();
    let poly = null;
    try {
      if (/<kml/i.test(text)) {
        const doc = new DOMParser().parseFromString(text, 'application/xml');
        const coords = doc.querySelector('Polygon outerBoundaryIs coordinates, Polygon coordinates');
        if (coords) {
          const ring = coords.textContent.trim().split(/\s+/).map((t) => t.split(',').slice(0, 2).map(Number));
          poly = { type: 'Polygon', coordinates: [ring] };
        }
      } else {
        const g = JSON.parse(text);
        const geoms = g.type === 'FeatureCollection' ? g.features.map((f) => f.geometry) : [g.type === 'Feature' ? g.geometry : g];
        const first = geoms.find((x) => x && (x.type === 'Polygon' || x.type === 'MultiPolygon'));
        if (first) poly = first.type === 'Polygon' ? first : { type: 'Polygon', coordinates: first.coordinates[0] };
      }
    } catch {
      /* ditangani di bawah */
    }
    if (!poly) return showDrawError('Tidak menemukan poligon di file ini. Pastikan file berisi batas lokasi (bukan titik atau garis).');

    const ring = poly.coordinates[0];
    if (ring[0][0] !== ring.at(-1)[0] || ring[0][1] !== ring.at(-1)[1]) ring.push(ring[0]);
    draw.clear();
    const [res] = draw.addFeatures([{ type: 'Feature', geometry: { type: 'Polygon', coordinates: [ring.map(([x, y]) => [+x.toFixed(7), +y.toFixed(7)])] }, properties: { mode: 'polygon' } }]);
    if (res && res.valid === false) return showDrawError('Poligon di file tidak valid: ' + (res.reason || 'periksa garis batasnya.'));
    draw.setMode('select');
    if (res?.id) draw.selectFeature(res.id);
    fromFile = true;
    const xs = ring.map((c) => c[0]), ys = ring.map((c) => c[1]);
    map.fitBounds([[Math.min(...xs), Math.min(...ys)], [Math.max(...xs), Math.max(...ys)]], { padding: 80, maxZoom: 19 });
    update();
  }

  async function submit() {
    if (!geometry) return;
    if (!(await ensureLogin())) return;
    const btn = $('#go');
    btn.disabled = true;
    btn.textContent = 'Menyimpan petak…';
    try {
      const parcel = await api('POST', '/parcels', { name: $('#pname').value || null, source: fromFile ? 'import' : 'drawn', geometry });
      const check = await api('POST', `/parcels/${parcel.id}/checks`);
      location.hash = `#/hasil/${check.id}`;
    } catch (e) {
      showDrawError(e.message);
      btn.disabled = false;
    } finally {
      btn.textContent = 'Cek risiko lokasi ini';
    }
  }

  // ---------- Masuk ----------
  let me = null;
  async function loadMe() {
    try {
      me = await api('GET', '/me');
    } catch {
      me = null;
    }
    renderWho();
  }
  function renderWho() {
    $('#who').innerHTML = me
      ? `<span>${esc(me.name || me.phone)}</span><button class="btn btn-ghost btn-sm" id="logout">Keluar</button>`
      : `<button class="btn btn-secondary btn-sm" id="login-btn">Masuk</button>`;
    $('#logout')?.addEventListener('click', async () => {
      await api('POST', '/auth/logout').catch(() => {});
      me = null;
      location.hash = '';
      renderWho();
    });
    $('#login-btn')?.addEventListener('click', () => ensureLogin());
  }

  let loginResolve = null;
  function ensureLogin() {
    if (me) return Promise.resolve(true);
    const dlg = $('#login');
    $('#login-phone').hidden = false;
    $('#login-code').hidden = true;
    $('#login-err').hidden = $('#code-err').hidden = true;
    dlg.showModal();
    $('#phone').focus();
    return new Promise((res) => (loginResolve = res));
  }
  function finishLogin(ok) {
    $('#login').close();
    loginResolve?.(ok);
    loginResolve = null;
  }
  function initLogin() {
    const dlg = $('#login');
    dlg.addEventListener('cancel', () => finishLogin(false));
    dlg.querySelector('[data-close]').onclick = () => finishLogin(false);
    $('#code-back').onclick = () => {
      $('#login-code').hidden = true;
      $('#login-phone').hidden = false;
    };
    $('#login-phone').onsubmit = async (e) => {
      e.preventDefault();
      const btn = e.submitter;
      btn.disabled = true;
      try {
        const d = await api('POST', '/auth/otp', { phone: $('#phone').value });
        $('#code-info').textContent = `Kode dikirim ke ${d.phone}, berlaku 5 menit.`;
        if (d.debug_code) $('#code').value = d.debug_code; // hanya di lingkungan lokal
        $('#login-phone').hidden = true;
        $('#login-code').hidden = false;
        $('#code').focus();
      } catch (err) {
        $('#login-err').textContent = err.message;
        $('#login-err').hidden = false;
      } finally {
        btn.disabled = false;
      }
    };
    $('#login-code').onsubmit = async (e) => {
      e.preventDefault();
      const btn = e.submitter;
      btn.disabled = true;
      try {
        const d = await api('POST', '/auth/verify', { phone: $('#phone').value, code: $('#code').value, name: $('#uname').value || null });
        me = d.user;
        renderWho();
        finishLogin(true);
      } catch (err) {
        $('#code-err').textContent = err.message;
        $('#code-err').hidden = false;
      } finally {
        btn.disabled = false;
      }
    };
  }

  // ---------- Langkah 2: hasil ----------
  const LABEL = {
    green: { cls: 'green', title: 'Risiko rendah' },
    yellow: { cls: 'yellow', title: 'Perlu dicek' },
    red: { cls: 'red', title: 'Risiko tinggi' },
  };
  const ICON = {
    green: '<svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12.3 2.8 2.8L16.5 9"/></svg>',
    yellow: '<svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3.5 21.5 20h-19z"/><path d="M12 10v4.5M12 17.2v.1"/></svg>',
    red: '<svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8.5 8.5 7 7m0-7-7 7"/></svg>',
  };
  const PERIOD_NAMES = { kawasan_hutan: 'Kawasan hutan', pippib: 'PIPPIB (moratorium)', deforestasi: 'Deforestasi setelah 2020', konsesi: 'Areal konsesi (PBPH)', titik_api: 'Titik api (5 tahun)', banjir: 'Bahaya banjir' };
  const CLASS_NAMES = { konservasi: 'Konservasi', lindung: 'Hutan lindung', produksi_tetap: 'Hutan produksi tetap', produksi_terbatas: 'Hutan produksi terbatas', produksi_konversi: 'Hutan produksi konversi', apl: 'APL', tubuh_air: 'Tubuh air', tidak_terdefinisi: 'Tidak terdefinisi', gambut: 'Gambut', hutan_primer: 'Hutan primer', rendah: 'Rendah', sedang: 'Sedang', tinggi: 'Tinggi' };

  function chip(f) {
    if (f.status !== 'ok') return ['gray', 'Tidak tersedia'];
    if (f.layer === 'titik_api') {
      const d = f.detail || {};
      if (d.inside > 0) return ['yellow', `${d.inside} titik di dalam petak`];
      if (d.within_radius > 0) return ['gray', `${d.within_radius} titik dalam 1 km`];
      return ['green', 'Tidak ada'];
    }
    if (f.layer === 'konsesi' && f.result === 'overlap') {
      const rp = f.detail?.revoked_pct || 0;
      if (rp > 0) return [rp > 5 ? 'red' : 'yellow', `Izin dicabut ${fmt(rp, rp < 10 ? 1 : 0)}%`];
      return ['yellow', `Areal izin ${fmt(f.overlap_pct, f.overlap_pct < 10 ? 1 : 0)}%`];
    }
    if (f.layer === 'banjir') {
      const c = f.detail?.classes_pct || {};
      if (!f.detail?.cells) return ['green', 'Di luar zona bahaya'];
      if (c.tinggi >= 50) return ['yellow', `Tinggi ${fmt(c.tinggi)}%`];
      if (c.tinggi > 0) return ['gray', `Sebagian tinggi (${fmt(c.tinggi)}%)`];
      return c.sedang > 0 ? ['gray', 'Sedang'] : ['green', 'Rendah'];
    }
    if (f.result === 'overlap') {
      const red = (f.layer === 'kawasan_hutan' && f.overlap_pct > 5) || (f.layer === 'pippib' && f.overlap_pct >= 1) || (f.layer === 'deforestasi' && f.overlap_pct > 5);
      return [red ? 'red' : 'yellow', `Beririsan ${fmt(f.overlap_pct, f.overlap_pct < 10 ? 1 : 0)}%`];
    }
    if (f.result === 'near' && f.layer === 'kawasan_hutan') return ['yellow', 'Dekat batas'];
    return ['green', f.layer === 'deforestasi' ? 'Tidak terdeteksi' : 'Tidak beririsan'];
  }

  function versionText(layer, versions) {
    const v = versions?.[layer];
    if (!v) return '';
    return typeof v === 'string' ? v : Object.keys(v).join(', ');
  }

  function rows(check) {
    return check.findings.map((f) => {
      const [c, t] = chip(f);
      const holders = (f.detail?.holders || []).map((h) => `${h.name}${h.sk ? ' (' + h.sk + ')' : ''}${h.revoked ? ': ' + h.revoked : ''}`).join(' · ');
      const classes = holders || (f.detail?.classes_pct ? Object.entries(f.detail.classes_pct).filter(([, p]) => p > 0).map(([k, p]) => `${CLASS_NAMES[k] || k} ${fmt(p, p < 10 ? 1 : 0)}%`).join(' · ') : '');
      const info = f.layer === 'titik_api' || f.layer === 'banjir';
      const irisan = info || f.status !== 'ok' ? '—' : `${fmt((f.overlap_m2 || 0) / 10000, 2)} ha`;
      const jarak = f.status !== 'ok' || f.layer === 'banjir' ? '—' : f.distance_m === null ? (f.layer === 'titik_api' ? '> 1 km' : '> 500 m') : fmtDist(f.distance_m);
      const src = { titik_api: 'NASA FIRMS', banjir: 'BNPB InaRISK' }[f.layer] || 'Kemenhut';
      return `<tr${c === 'yellow' || c === 'red' ? ` style="background:${c === 'red' ? '#FEF2F2' : '#FEFCE8'}"` : ''}>
        <td><b>${esc(PERIOD_NAMES[f.layer] || f.name)}</b>${classes ? `<small>${esc(classes)}</small>` : ''}</td>
        <td><span class="chip chip-${c}">${esc(t)}</span></td>
        <td class="num">${irisan}</td>
        <td class="num">${jarak}</td>
        <td>${src}<small class="mono">${esc(versionText(f.layer, check.data_versions))}</small></td>
      </tr>`;
    }).join('');
  }

  function todo(check) {
    const by = Object.fromEntries(check.findings.map((f) => [f.layer, f]));
    const items = [];
    const k = by.kawasan_hutan;
    if (k?.result === 'overlap') items.push('Minta penjual menunjukkan bukti pelepasan kawasan hutan atau persetujuan penggunaan kawasan dari Kemenhut.');
    else if (k?.result === 'near') items.push('Batas kawasan hutan dekat. Pastikan patok batas di lapangan dan minta peta bidang dari BPN.');
    if (by.pippib?.result === 'overlap') items.push('Petak masuk peta moratorium (hutan primer/gambut). Izin baru di area ini umumnya tidak diterbitkan.');
    if (by.deforestasi?.result === 'overlap') items.push('Ada pembukaan hutan setelah 2020. Ini penting kalau hasil panennya akan dijual ke pembeli yang mensyaratkan EUDR.');
    const ks = by.konsesi;
    if (ks?.detail?.revoked_pct > 0) items.push('Petak berada di areal konsesi yang izinnya dicabut dan kini dikuasai negara. Kumpulkan bukti hak Anda (SHM/SKT/surat desa, bukti garapan sebelum izin terbit), pantau pengumuman Satgas PKH dan Kemenhut soal penataan areal ini, dan konsultasikan ke BPN atau LBH sebelum menjual atau membeli.');
    else if (ks?.result === 'overlap') items.push('Petak berada di areal izin perusahaan (PBPH). Tanyakan status lahan ke pemegang izin dan dinas kehutanan provinsi.');
    if (by.banjir?.detail?.classes_pct?.tinggi >= 50) items.push('Lokasi rawan banjir menurut BNPB. Tanyakan riwayat banjir ke warga sekitar dan pertimbangkan peninggian lantai atau saluran air.');
    if (by.titik_api?.detail?.inside > 0) items.push('Tanyakan ke penjual atau warga sekitar soal kebakaran di petak ini, dan periksa kondisi tanaman saat kunjungan.');
    if (check.findings.some((f) => f.status !== 'ok' && f.layer !== 'banjir')) items.push('Sebagian data belum bisa diperiksa. Jalankan cek ulang beberapa saat lagi.');
    items.push('Cocokkan batas petak dengan sertifikat dan bidang tanah di BPN (Bhumi ATR/BPN).');
    items.push('Kunjungi lokasi dan pastikan batas yang digambar sesuai dengan lokasi yang ditawarkan.');
    return items.map((t) => `<li>${esc(t)}</li>`).join('');
  }

  let rmap;
  function drawResultMap(parcel, check) {
    const color = { green: '#22C55E', yellow: '#F59E0B', red: '#EF4444' }[check.label] || '#F59E0B';
    const coords = parcel.geometry.coordinates.flat(2);
    const xs = coords.map((c) => c[0]), ys = coords.map((c) => c[1]);
    const bounds = [[Math.min(...xs), Math.min(...ys)], [Math.max(...xs), Math.max(...ys)]];
    if (rmap) rmap.remove();
    const style = structuredClone(baseStyle);
    style.layers.forEach((l) => l.layout && (l.layout.visibility = 'visible'));
    rmap = new maplibregl.Map({ container: 'rmap', style, bounds, fitBoundsOptions: { padding: 70, maxZoom: 19 }, attributionControl: { compact: true } });
    rmap.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'bottom-right');
    rmap.once('style.load', () => {
      rmap.addSource('parcel', { type: 'geojson', data: { type: 'Feature', geometry: parcel.geometry, properties: {} } });
      rmap.addLayer({ id: 'parcel-fill', type: 'fill', source: 'parcel', paint: { 'fill-color': color, 'fill-opacity': 0.2 } });
      rmap.addLayer({ id: 'parcel-line', type: 'line', source: 'parcel', paint: { 'line-color': color, 'line-width': 3 } });
      rmap.addSource('hotspots', {
        type: 'geojson',
        data: { type: 'FeatureCollection', features: (check.hotspots || []).map(([x, y, d]) => ({ type: 'Feature', geometry: { type: 'Point', coordinates: [x, y] }, properties: { d } })) },
      });
      rmap.addLayer({ id: 'hotspots', type: 'circle', source: 'hotspots', paint: { 'circle-radius': 6, 'circle-color': '#EA580C', 'circle-stroke-color': '#fff', 'circle-stroke-width': 2 } });
      const popup = new maplibregl.Popup({ closeButton: false, closeOnClick: false });
      rmap.on('mouseenter', 'hotspots', (e) => popup.setLngLat(e.lngLat).setText('Titik api ' + e.features[0].properties.d).addTo(rmap));
      rmap.on('mouseleave', 'hotspots', () => popup.remove());
    });
  }

  let pollTimer;
  async function showResult(checkId) {
    $('#view-draw').hidden = true;
    $('#view-result').hidden = false;
    $('#st1').className = 's done';
    $('#st2').className = 's on';
    window.scrollTo(0, 0);
    if (!(await ensureLogin())) return (location.hash = '');

    clearTimeout(pollTimer);
    let check;
    try {
      check = await api('GET', `/checks/${checkId}`);
    } catch (e) {
      $('#banner').className = 'banner red';
      $('#banner').innerHTML = `${ICON.red}<div><h3>Hasil tidak ditemukan</h3><p>${esc(e.message)}</p></div>`;
      return;
    }
    const parcel = await api('GET', `/parcels/${check.parcel_id}`).catch(() => null);
    $('#r-title').textContent = parcel?.name || `Petak ${parcel ? fmtArea(parcel.area_ha * 10000) : ''}`;

    if (['queued', 'running'].includes(check.status)) {
      $('#r-meta').textContent = 'Hasil Cek Lokasi · sedang diperiksa';
      if (parcel && !rmap) drawResultMap(parcel, check);
      pollTimer = setTimeout(() => showResult(checkId), 2500);
      return;
    }

    if (check.status === 'failed') {
      $('#banner').className = 'banner wait';
      $('#banner').innerHTML = `${ICON.yellow}<div><h3>Pemeriksaan gagal</h3><p>Sumber data sedang tidak bisa dihubungi. Coba cek ulang beberapa saat lagi.</p></div>`;
      return;
    }

    const L = LABEL[check.label] || LABEL.yellow;
    const when = check.finished_at ? new Date(check.finished_at).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' }) : '';
    $('#r-meta').textContent = `Hasil Cek Lokasi · selesai ${when}${parcel ? ' · ' + fmtArea(parcel.area_ha * 10000) : ''}`;
    $('#banner').className = `banner ${L.cls}`;
    $('#banner').innerHTML = `${ICON[check.label] || ICON.yellow}<div><h3>${L.title}</h3><p>${esc(check.headline)}</p></div>`;
    $('#r-rows').innerHTML = rows(check);
    $('#r-todo').innerHTML = todo(check);
    $('#r-pdf').href = `/api/v1/checks/${check.id}/pdf`;
    $('#r-pdf').hidden = false;
    if (parcel?.listing) {
      $('#r-listing').textContent = 'Kelola iklan petak ini';
      $('#r-listing').href = `/akun/iklan/${parcel.listing.id}`;
    } else if (parcel) {
      $('#r-listing').href = `/akun/iklan/baru?parcel=${parcel.id}`;
    }
    if (parcel) drawResultMap(parcel, check);
  }

  $('#r-share').onclick = async () => {
    await navigator.clipboard?.writeText(location.href).catch(() => {});
    $('#r-share').lastChild.textContent = ' Link disalin';
    setTimeout(() => ($('#r-share').lastChild.textContent = ' Salin link'), 2000);
  };

  // ---------- Rute sederhana lewat hash ----------
  function route() {
    const m = location.hash.match(/^#\/hasil\/([0-9a-z]{26})$/i);
    if (m) return showResult(m[1]);
    clearTimeout(pollTimer);
    $('#view-result').hidden = true;
    $('#view-draw').hidden = false;
    $('#st1').className = 's on';
    $('#st2').className = 's';
    if (!map) initDraw();
    else map.resize();
  }

  initLogin();
  window.addEventListener('hashchange', route);
  loadMe().then(route);
})();
