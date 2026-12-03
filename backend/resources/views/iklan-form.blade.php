@extends('layouts.app')
@section('title', $id ? 'Ubah iklan' : 'Buat iklan')
@php use App\Models\Listing; @endphp

@section('style')
  .wrap{max-width:760px;margin:0 auto;padding:28px 24px 72px}
  h1{font-size:26px;margin-bottom:4px}
  form{display:grid;gap:18px;margin-top:22px}
  .row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
  .sec{font-size:16px;font-weight:700;margin-top:10px;padding-top:18px;border-top:1px solid var(--line)}
  .photos{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:10px}
  .ph{position:relative;border-radius:8px;overflow:hidden;aspect-ratio:4/3;background:var(--bg)}
  .ph img{width:100%;height:100%;object-fit:cover}
  .ph button{position:absolute;top:6px;right:6px;background:rgba(17,24,39,.75);color:#fff;border:0;border-radius:6px;padding:3px 8px;font-size:12px}
  .ph span{position:absolute;left:6px;bottom:6px;font-size:11.5px;background:rgba(255,255,255,.92);border-radius:6px;padding:2px 6px}
  .add{display:grid;place-items:center;border:2px dashed #D1D5DB;border-radius:8px;aspect-ratio:4/3;cursor:pointer;color:var(--muted);font-size:14px;text-align:center}
  .add input{display:none}
  .actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:6px}
  .ppha{font-size:13.5px;color:var(--muted)}
  @media (max-width:640px){.row{grid-template-columns:1fr}}
@endsection

@section('body')
<main class="wrap">
  <a href="/akun" class="muted" style="font-size:14px">← Petak saya</a>
  <h1 style="margin-top:8px">{{ $id ? 'Ubah iklan' : 'Buat iklan' }}</h1>
  <p class="muted" id="sub">Batas petak dan hasil Cek Lokasi ikut tampil di iklan.</p>

  <form id="f" hidden>
    <div class="field"><label for="title">Judul iklan</label><input type="text" id="title" name="title" required minlength="10" maxlength="160" placeholder="mis. Tanah kapling 10×15 m dekat jalan utama"></div>
    <div class="row">
      <div class="field"><label for="land_use">Jenis lahan</label><select id="land_use" name="land_use" required>@foreach (Listing::LAND_USES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
      <div class="field"><label for="location_text">Lokasi</label><input type="text" id="location_text" name="location_text" required maxlength="120" placeholder="Desa, Kecamatan, Kabupaten"></div>
    </div>
    <div class="row">
      <div class="field"><label for="price_idr">Harga total (Rp)</label><input type="number" id="price_idr" name="price_idr" required min="1000000" step="1000000" inputmode="numeric"><small class="ppha" id="ppha"></small></div>
      <div class="field"><label for="doc_type">Surat tanah</label><select id="doc_type" name="doc_type" required>@foreach (Listing::DOC_TYPES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
    </div>
    <label style="display:flex;gap:8px;align-items:center;font-size:14.5px"><input type="checkbox" name="negotiable" checked> Harga bisa nego</label>

    <div class="sec">Detail lokasi <span class="muted" style="font-weight:400;font-size:13.5px">(opsional, tapi pembeli suka)</span></div>
    <div class="row">
      <div class="field"><label for="plant_year">Tahun tanam</label><input type="number" id="plant_year" name="plant_year" min="1950" max="{{ now()->year }}"></div>
      <div class="field"><label for="trees_count">Jumlah pohon</label><input type="number" id="trees_count" name="trees_count" min="0"></div>
    </div>
    <div class="row">
      <div class="field"><label for="yield_kg_month">Hasil per bulan (kg)</label><input type="number" id="yield_kg_month" name="yield_kg_month" min="0"></div>
      <div class="field"><label for="road_access">Akses jalan</label><select id="road_access" name="road_access"><option value="">—</option>@foreach (Listing::ROADS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
    </div>
    <div class="field"><label for="description">Deskripsi</label><textarea id="description" name="description" maxlength="5000" placeholder="Kondisi lokasi, alasan jual, fasilitas (pondok, parit), jarak ke PKS…"></textarea></div>

    <div class="sec" id="photos-sec" hidden>Foto <span class="muted" style="font-weight:400;font-size:13.5px">maks. 10 · foto dengan lokasi GPS di dalam petak diberi tanda</span></div>
    <div class="photos" id="photos" hidden></div>

    <div class="err" id="err" hidden></div>
    <div class="ok" id="ok" hidden></div>
    <div class="actions">
      <button class="btn btn-primary" id="save">{{ $id ? 'Simpan perubahan' : 'Simpan draf & tambah foto' }}</button>
      <button class="btn btn-secondary" type="button" id="publish" hidden>Terbitkan iklan</button>
      <a class="btn btn-ghost" id="view" hidden>Lihat iklan</a>
      <span class="spacer"></span>
      <button class="btn btn-danger" type="button" id="remove" hidden>Turunkan iklan</button>
    </div>
  </form>
</main>
@endsection

@push('scripts')
<script>
(async () => {
  const { $, api, esc, rupiah, login, meReady } = Petak;
  let id = @json($id);
  const parcelId = new URLSearchParams(location.search).get('parcel');
  const f = $('#f');
  let areaHa = null, listing = null;

  await meReady;
  if (!Petak.me() && !(await login('Masuk untuk membuat iklan.'))) return (location.href = '/akun');

  const msg = (el, t) => { $('#err').hidden = $('#ok').hidden = true; if (t) { $(el).textContent = t; $(el).hidden = false; } };
  const updPpha = () => ($('#ppha').textContent = areaHa && f.price_idr.value ? `≈ ${Petak.unitPrice(f.price_idr.value, areaHa * 10000)} untuk ${fmtArea(areaHa * 10000)}` : '');
  f.price_idr.addEventListener('input', updPpha);

  function fill(l) {
    listing = l;
    areaHa = l.parcel.area_ha;
    for (const k of ['title', 'land_use', 'location_text', 'price_idr', 'doc_type', 'plant_year', 'trees_count', 'yield_kg_month', 'road_access', 'description']) f[k].value = l[k] ?? '';
    f.negotiable.checked = !!l.negotiable;
    $('#sub').innerHTML = `Status: <b>${({ draft: 'Draf', in_review: 'Ditinjau moderator', live: 'Tayang', expired: 'Kedaluwarsa' })[l.status] || l.status}</b> · ${fmtArea(l.parcel.area_ha * 10000)}`;
    $('#publish').hidden = !['draft', 'expired'].includes(l.status);
    $('#remove').hidden = !['draft', 'in_review', 'live'].includes(l.status);
    $('#view').hidden = false;
    $('#view').href = l.url;
    $('#photos-sec').hidden = $('#photos').hidden = false;
    renderPhotos();
    updPpha();
  }

  function renderPhotos() {
    const ps = listing.photos;
    $('#photos').innerHTML = ps.map((p) => `<div class="ph"><img src="${esc(p.url)}" alt=""><button type="button" data-del="${p.id}" aria-label="Hapus foto">Hapus</button>${p.inside_parcel ? '<span>📍 Di dalam petak</span>' : p.inside_parcel === false ? '<span>Di luar petak</span>' : ''}</div>`).join('')
      + (ps.length < 10 ? `<label class="add">+ Tambah foto<br><small>JPG/PNG</small><input type="file" accept="image/jpeg,image/png" multiple id="file"></label>` : '');
    $('#file')?.addEventListener('change', upload);
  }

  async function upload(e) {
    const files = [...e.target.files].slice(0, 10 - listing.photos.length);
    for (const file of files) {
      const fd = new FormData();
      fd.append('photo', file);
      $('.add').textContent = `Mengunggah ${file.name}…`;
      try { listing.photos.push(await api('POST', `/listings/${id}/photos`, fd)); } catch (err) { msg('#err', err.message); }
    }
    renderPhotos();
  }

  $('#photos').addEventListener('click', async (e) => {
    const pid = e.target.dataset?.del;
    if (!pid || !confirm('Hapus foto ini?')) return;
    await api('DELETE', `/listings/${id}/photos/${pid}`).catch((err) => msg('#err', err.message));
    listing.photos = listing.photos.filter((p) => p.id !== pid);
    renderPhotos();
  });

  f.onsubmit = async (e) => {
    e.preventDefault();
    const body = Object.fromEntries(new FormData(f));
    for (const k of ['price_idr', 'plant_year', 'trees_count', 'yield_kg_month']) body[k] = body[k] ? Number(body[k]) : null;
    body.negotiable = f.negotiable.checked;
    body.road_access ||= null;
    $('#save').disabled = true;
    try {
      if (id) fill(await api('PATCH', `/listings/${id}`, body));
      else {
        const l = await api('POST', '/listings', { ...body, parcel_id: parcelId });
        id = l.id;
        history.replaceState(null, '', `/akun/iklan/${id}`);
        $('#save').textContent = 'Simpan perubahan';
        fill(l);
      }
      msg('#ok', 'Tersimpan.' + (listing.status === 'draft' ? ' Tambahkan foto lalu klik “Terbitkan iklan”.' : ''));
    } catch (err) { msg('#err', err.message); }
    $('#save').disabled = false;
  };

  $('#publish').onclick = async () => {
    try {
      const l = await api('POST', `/listings/${id}/publish`);
      fill(l);
      msg('#ok', l.status === 'live' ? 'Iklan sudah tayang. Bagikan link-nya: ' + l.share_url : 'Iklan dikirim ke moderator. Akun baru atau petak yang tumpang tindih ditinjau dulu, biasanya kurang dari 1 hari.');
    } catch (err) { msg('#err', err.message); }
  };

  $('#remove').onclick = async () => {
    if (!confirm('Turunkan iklan ini? Iklan tidak tampil lagi di pencarian.')) return;
    try { await api('DELETE', `/listings/${id}`); location.href = '/akun'; } catch (err) { msg('#err', err.message); }
  };

  if (id) {
    try { fill(await api('GET', `/listings/${id}`)); } catch (err) { return msg('#err', err.message), ($('#f').hidden = false); }
  } else {
    if (!parcelId) return (location.href = '/akun');
    const p = await api('GET', `/parcels/${parcelId}`).catch(() => null);
    if (!p) return (location.href = '/akun');
    if (p.listing) return (location.href = `/akun/iklan/${p.listing.id}`);
    areaHa = p.area_ha;
    f.title.value = `${p.name ? p.name + ', ' : ''}${p.area_ha < 1 ? 'tanah kapling' : 'lahan'} ${fmtArea(p.area_ha * 10000)}`;
    if (p.area_ha < 1) f.land_use.value = 'kapling';
    $('#sub').textContent = `Petak ${fmtArea(p.area_ha * 10000)}${p.latest_check ? ' · Cek Lokasi: ' + ({ green: 'risiko rendah', yellow: 'perlu dicek', red: 'risiko tinggi' })[p.latest_check.label] : ' · belum dicek'}`;
  }
  f.hidden = false;
})();
</script>
@endpush
