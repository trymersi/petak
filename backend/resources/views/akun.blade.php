@extends('layouts.app')
@section('title', 'Petak saya')

@section('style')
  .wrap{max-width:1040px;margin:0 auto;padding:28px 24px 72px}
  h1{font-size:26px;margin-bottom:4px}
  h2{font-size:18px;margin:30px 0 12px;display:flex;justify-content:space-between;align-items:center}
  table{width:100%;border-collapse:collapse;font-size:14.5px}
  th{text-align:left;font-size:12.5px;color:var(--muted);font-weight:600;padding:10px 12px;border-bottom:1px solid var(--line)}
  td{padding:12px;border-bottom:1px solid var(--line);vertical-align:middle}
  td .btn{margin-right:4px}
  .st{font-size:12.5px;font-weight:600;border-radius:999px;padding:3px 10px;background:var(--bg);color:var(--gray-tx)}
  .st-live{background:var(--green-bg);color:var(--green-tx)}.st-in_review{background:var(--yellow-bg);color:var(--yellow-tx)}
  .st-removed{background:var(--red-bg);color:var(--red-tx)}
  .empty{padding:28px;text-align:center;color:var(--muted)}
  .card{overflow-x:auto}
@endsection

@section('body')
<main class="wrap">
  <h1>Petak saya</h1>
  <p class="muted">Petak yang Anda gambar, hasil Cek Lokasi, dan iklan Anda.</p>
  <div id="gate" hidden class="card empty" style="margin-top:24px"><p>Masuk dulu untuk melihat petak Anda.</p><br><button class="btn btn-primary" id="gate-login">Masuk dengan nomor HP</button></div>

  <div id="content" hidden>
    <h2>Iklan <span class="muted" style="font-size:13.5px;font-weight:400">Gratis maksimal 3 iklan aktif</span></h2>
    <div class="card"><table><thead><tr><th>Iklan</th><th>Status</th><th>Harga</th><th>Dilihat · WA</th><th></th></tr></thead><tbody id="listings"></tbody></table></div>

    <h2>Petak <a class="btn btn-primary btn-sm" href="/cek">+ Gambar petak baru</a></h2>
    <div class="card"><table><thead><tr><th>Petak</th><th>Luas</th><th>Cek Lokasi</th><th>Iklan</th><th></th></tr></thead><tbody id="parcels"></tbody></table></div>
  </div>
</main>
@endsection

@push('scripts')
<script>
(async () => {
  const { $, api, esc, fmt, rupiah, chip, login, meReady } = Petak;
  const STATUS = { draft: 'Draf', in_review: 'Ditinjau', live: 'Tayang', sold: 'Terjual', expired: 'Kedaluwarsa', removed: 'Diturunkan' };
  await meReady;
  if (!Petak.me()) {
    $('#gate').hidden = false;
    $('#gate-login').onclick = () => login().then((ok) => ok && location.reload());
    return;
  }
  $('#content').hidden = false;

  async function load() {
    const [listings, parcels] = await Promise.all([api('GET', '/me/listings'), api('GET', '/parcels?limit=100')]);
    $('#listings').innerHTML = listings.length ? listings.map((l) => `<tr>
        <td><a href="${esc(l.url)}"><b>${esc(l.title)}</b></a><div class="muted" style="font-size:13px">${esc(l.location_text)} · ${fmtArea(l.parcel.area_ha * 10000)}</div>${l.removed_reason ? `<div style="font-size:13px;color:var(--red-tx)">${esc(l.removed_reason)}</div>` : ''}</td>
        <td><span class="st st-${l.status}">${STATUS[l.status]}</span></td>
        <td class="num">${rupiah(l.price_idr)}</td>
        <td class="num">${l.stats.views} · ${l.stats.wa_clicks}</td>
        <td style="white-space:nowrap">
          ${['draft', 'in_review', 'live'].includes(l.status) ? `<a class="btn btn-secondary btn-sm" href="/akun/iklan/${l.id}">Ubah</a>` : ''}
          ${['draft', 'expired'].includes(l.status) ? `<button class="btn btn-primary btn-sm" data-act="publish" data-id="${l.id}">${l.status === 'draft' ? 'Terbitkan' : 'Tayangkan ulang'}</button>` : ''}
          ${l.status === 'live' ? `<button class="btn btn-secondary btn-sm" data-act="sold" data-id="${l.id}">Terjual</button>` : ''}
        </td></tr>`).join('') : '<tr><td colspan="5" class="empty">Belum ada iklan. Pilih petak di bawah lalu klik “Buat iklan”.</td></tr>';

    const rows = parcels.data ?? parcels;
    $('#parcels').innerHTML = rows.length ? rows.map((p) => `<tr>
        <td><b>${esc(p.name || 'Petak tanpa nama')}</b><div class="muted" style="font-size:13px">${new Date(p.created_at).toLocaleDateString('id-ID', { dateStyle: 'medium' })}</div></td>
        <td class="num">${fmtArea(p.area_ha * 10000)}</td>
        <td>${p.latest_check ? `<a href="/cek#/hasil/${p.latest_check.id}" style="text-decoration:none">${chip(p.latest_check.label)}</a>` : chip(null)}</td>
        <td>${p.listing ? `<span class="st st-${p.listing.status}">${STATUS[p.listing.status]}</span>` : '<span class="muted">—</span>'}</td>
        <td style="white-space:nowrap">${p.listing ? `<a class="btn btn-secondary btn-sm" href="/akun/iklan/${p.listing.id}">Kelola iklan</a>` : `<a class="btn btn-primary btn-sm" href="/akun/iklan/baru?parcel=${p.id}">Buat iklan</a> <button class="btn btn-ghost btn-sm" data-act="del-parcel" data-id="${p.id}" style="color:var(--red-tx)">Hapus</button>`}</td>
      </tr>`).join('') : '<tr><td colspan="5" class="empty">Belum ada petak. <a href="/cek">Gambar petak pertama Anda</a>.</td></tr>';
  }

  document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-act]');
    if (!b) return;
    const { act, id } = b.dataset;
    if (act === 'sold' && !confirm('Tandai iklan ini sudah terjual? Iklan tidak bisa diubah lagi.')) return;
    if (act === 'del-parcel' && !confirm('Hapus petak ini?')) return;
    b.disabled = true;
    try {
      if (act === 'publish') {
        const l = await api('POST', `/listings/${id}/publish`);
        if (l.status === 'in_review') alert('Iklan dikirim ke moderator. Akun baru ditinjau dulu sebelum tayang, biasanya kurang dari 1 hari.');
      } else if (act === 'sold') await api('POST', `/listings/${id}/sold`);
      else if (act === 'del-parcel') await api('DELETE', `/parcels/${id}`);
      await load();
    } catch (err) { alert(err.message); b.disabled = false; }
  });

  load().catch((e) => ($('#content').innerHTML = `<div class="err">${esc(e.message)}</div>`));
})();
</script>
@endpush
