/* Bantuan bersama halaman web Petak: API (sesi cookie Sanctum), masuk OTP, format, gambar mini petak, gaya peta. */
window.Petak = (() => {
  const $ = (s, el = document) => el.querySelector(s);
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
  const fmt = (n, d = 0) => Number(n).toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });

  /** Rp620 jt · Rp1,15 M · Rp147,6 jt/ha */
  function rupiah(n) {
    if (n >= 1e9) return 'Rp' + fmt(n / 1e9, n >= 1e10 ? 1 : 2).replace(/,?0+$/, '') + ' M';
    if (n >= 1e6) return 'Rp' + fmt(n / 1e6, n >= 1e8 ? 0 : 1).replace(/,0$/, '') + ' jt';
    return 'Rp' + fmt(n);
  }

  let csrfReady = false;
  const cookie = (name) => decodeURIComponent((document.cookie.split('; ').find((c) => c.startsWith(name + '=')) || '').split('=')[1] || '');
  async function api(method, path, body) {
    if (!csrfReady && method !== 'GET') {
      await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' });
      csrfReady = true;
    }
    const isForm = body instanceof FormData;
    const headers = { Accept: 'application/json', 'X-XSRF-TOKEN': cookie('XSRF-TOKEN') };
    if (body && !isForm) headers['Content-Type'] = 'application/json';
    const res = await fetch('/api/v1' + path, { method, credentials: 'same-origin', headers, body: body ? (isForm ? body : JSON.stringify(body)) : undefined });
    const json = res.status === 204 ? {} : await res.json().catch(() => ({}));
    if (!res.ok) {
      const first = json.error?.fields ? Object.values(json.error.fields)[0]?.[0] : null;
      const err = new Error(json.error?.code === 'validation_failed' && first ? first : json.error?.message || 'Terjadi kesalahan. Coba lagi.');
      Object.assign(err, { status: res.status, code: json.error?.code, fields: json.error?.fields });
      throw err;
    }
    return json.data ?? json;
  }

  // ---------- Masuk ----------
  let me = null;
  const meReady = api('GET', '/me').then((u) => (me = u)).catch(() => null).finally(renderWho);

  function renderWho() {
    const el = $('#who');
    if (!el) return;
    el.innerHTML = me
      ? `<span>${esc(me.name || me.phone)}</span>${(me.roles || []).some((r) => r === 'admin' || r === 'moderator') ? '<a class="btn btn-ghost btn-sm" href="/admin">Moderasi</a>' : ''}<button class="btn btn-ghost btn-sm" id="logout">Keluar</button>`
      : `<button class="btn btn-secondary btn-sm" id="login-btn">Masuk</button>`;
    $('#logout')?.addEventListener('click', async () => {
      await api('POST', '/auth/logout').catch(() => {});
      location.href = '/';
    });
    $('#login-btn')?.addEventListener('click', () => login().then((ok) => ok && location.reload()));
  }

  let resolveLogin = null;
  function login(why) {
    if (me) return Promise.resolve(true);
    const dlg = $('#login');
    if (why) $('#login-why').textContent = why;
    $('#login-phone').hidden = false;
    $('#login-code').hidden = true;
    $('#login-err').hidden = $('#code-err').hidden = true;
    dlg.showModal();
    $('#phone').focus();
    return new Promise((res) => (resolveLogin = res));
  }
  function done(ok) {
    $('#login').close();
    resolveLogin?.(ok);
    resolveLogin = null;
  }
  document.addEventListener('DOMContentLoaded', () => {
    const dlg = $('#login');
    if (!dlg) return;
    dlg.addEventListener('cancel', () => done(false));
    $('[data-close]', dlg).onclick = () => done(false);
    $('#code-back').onclick = () => (($('#login-code').hidden = true), ($('#login-phone').hidden = false));
    $('#login-phone').onsubmit = async (e) => {
      e.preventDefault();
      e.submitter.disabled = true;
      try {
        const d = await api('POST', '/auth/otp', { phone: $('#phone').value });
        $('#code-info').textContent = `Kode dikirim ke ${d.phone}, berlaku 5 menit.`;
        if (d.debug_code) $('#code').value = d.debug_code;
        $('#login-phone').hidden = true;
        $('#login-code').hidden = false;
        $('#code').focus();
      } catch (err) {
        $('#login-err').textContent = err.message;
        $('#login-err').hidden = false;
      } finally {
        e.submitter.disabled = false;
      }
    };
    $('#login-code').onsubmit = async (e) => {
      e.preventDefault();
      e.submitter.disabled = true;
      try {
        const d = await api('POST', '/auth/verify', { phone: $('#phone').value, code: $('#code').value, name: $('#uname').value || null });
        me = d.user;
        renderWho();
        done(true);
      } catch (err) {
        $('#code-err').textContent = err.message;
        $('#code-err').hidden = false;
      } finally {
        e.submitter.disabled = false;
      }
    };
  });

  // ---------- Label, gambar mini, peta ----------
  const LABELS = {
    green: ['chip-green', 'Risiko rendah', '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="8" cy="8" r="6.2"/><path d="m5.3 8.2 1.8 1.8 3.6-3.8"/></svg>'],
    yellow: ['chip-yellow', 'Perlu dicek', '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M8 2.2 14.3 13H1.7z"/><path d="M8 6.5v3M8 11.3v.1"/></svg>'],
    red: ['chip-red', 'Risiko tinggi', '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="8" cy="8" r="6.2"/><path d="m5.8 5.8 4.4 4.4m0-4.4-4.4 4.4"/></svg>'],
    null: ['chip-gray', 'Belum dicek', '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.7" stroke-dasharray="2 2"><circle cx="8" cy="8" r="6.2"/></svg>'],
  };
  const chip = (label) => {
    const [c, t, i] = LABELS[label] || LABELS.null;
    return `<span class="chip ${c}">${i} ${t}</span>`;
  };
  const VERIF = ['Digambar penjual', 'Direkam GPS', 'Cocok dengan bidang BPN'];
  const verifChip = (lvl) => `<span class="chip ${lvl >= 2 ? 'chip-solid' : 'chip-line' + (lvl === 1 ? ' gps' : '')}">${VERIF[lvl] || VERIF[0]}</span>`;
  const COLORS = { green: '#22C55E', yellow: '#F59E0B', red: '#EF4444', null: '#F9FAFB' };
  const LAND = { sawit: 'Kebun sawit', karet: 'Kebun karet', kosong: 'Lahan kosong', campuran: 'Kebun campuran', kapling: 'Tanah kapling', lain: 'Lahan' };

  /** Gambar mini petak (SVG) di atas latar hijau gaya satelit: tanpa memanggil layanan peta. */
  function thumb(geometry, label) {
    const rings = geometry.type === 'Polygon' ? [geometry.coordinates] : geometry.coordinates;
    const pts = rings.flatMap((p) => p[0]);
    const xs = pts.map((p) => p[0]), ys = pts.map((p) => p[1]);
    const [x0, x1, y0, y1] = [Math.min(...xs), Math.max(...xs), Math.min(...ys), Math.max(...ys)];
    const k = Math.cos((((y0 + y1) / 2) * Math.PI) / 180);
    const s = Math.max((x1 - x0) * k, y1 - y0) || 1;
    const W = 320, H = 180, sc = (H - 52) / s, cx = (x0 + x1) / 2, cy = (y0 + y1) / 2;
    const P = ([x, y]) => `${(W / 2 + (x - cx) * k * sc).toFixed(1)},${(H / 2 - (y - cy) * sc).toFixed(1)}`;
    const path = rings.map((p) => 'M' + p[0].map(P).join('L') + 'Z').join('');
    const c = COLORS[label] || COLORS.null;
    return `<svg viewBox="0 0 ${W} ${H}" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><rect width="${W}" height="${H}" fill="#47663E"/><circle cx="40" cy="30" r="70" fill="#7A9A5E" opacity=".25"/><circle cx="280" cy="160" r="80" fill="#2E4A2B" opacity=".5"/><path d="M200 -10 120 200" stroke="#D6CFA6" stroke-opacity=".55" stroke-width="3"/><path d="${path}" fill="${c}" fill-opacity=".25" stroke="${c}" stroke-width="2.5" stroke-linejoin="round"/></svg>`;
  }

  /** per m² untuk kapling (< 1 ha), per ha untuk kebun */
  const unitPrice = (price, m2) => (m2 < 10000 ? rupiah(Math.round(price / Math.max(1, m2))) + '/m²' : rupiah(price / (m2 / 10000)) + '/ha');

  function card(p, geometry) {
    const img = p.photo ? `<img src="${esc(p.photo)}" alt="" loading="lazy">` : thumb(geometry, p.label);
    return `<a class="lcard" href="/petak/${esc(p.slug)}" data-id="${esc(p.id)}">
      <div class="lthumb">${img}${chip(p.label)}</div>
      <div class="lbody">
        <span class="lprice num">${rupiah(p.price_idr)}</span>
        <span class="lmeta num">${unitPrice(p.price_idr, p.area_ha * 10000)} · ${fmtArea(p.area_ha * 10000)}</span>
        <span style="font-size:14px">${esc(LAND[p.land_use] || 'Lahan')} · ${esc(p.location)}</span>
        <span class="ltags">${verifChip(p.verification_level)}<span class="chip chip-line">${esc(p.doc_type)}</span></span>
      </div></a>`;
  }

  const kemenhutTiles = (service, extra = '') =>
    `${PETAK.kemenhut}/${service}/MapServer/export?bbox={bbox-epsg-3857}&bboxSR=3857&imageSR=3857&size=256,256&format=png32&transparent=true&layers=show:0&f=image${extra}`;
  function mapStyle(showKawasan = false) {
    const NO_APL = '&layerDefs=' + encodeURIComponent(JSON.stringify({ 0: 'FUNGSIKWS NOT IN (100700,500100,500300)' }));
    return {
      version: 8,
      sources: {
        sat: satSource(),
        kawasan: { type: 'raster', tileSize: 256, tiles: [kemenhutTiles('Peta_Interaktif_2026/KWSHUTAN_AR_250K', NO_APL)], attribution: 'Kawasan hutan © Kemenhut' },
      },
      layers: [
        { id: 'sat', type: 'raster', source: 'sat', paint: satPaint },
        { id: 'kawasan', type: 'raster', source: 'kawasan', paint: { 'raster-opacity': 0.5 }, layout: { visibility: showKawasan ? 'visible' : 'none' } },
      ],
    };
  }
  const labelColorExpr = ['match', ['coalesce', ['get', 'label'], 'none'], 'green', COLORS.green, 'yellow', COLORS.yellow, 'red', COLORS.red, COLORS.null];

  const bounds = (geometry) => {
    const pts = (geometry.type === 'Polygon' ? [geometry.coordinates] : geometry.coordinates).flatMap((p) => p[0]);
    const xs = pts.map((p) => p[0]), ys = pts.map((p) => p[1]);
    return [[Math.min(...xs), Math.min(...ys)], [Math.max(...xs), Math.max(...ys)]];
  };

  return { $, esc, fmt, rupiah, unitPrice, api, login, meReady, me: () => me, chip, verifChip, thumb, card, mapStyle, labelColorExpr, bounds, LAND, COLORS };
})();
