@extends('layouts.app', ['map' => true])
@php
  use App\Http\Controllers\PageController;
  use App\Models\Listing;
  $labelInfo = ['green' => ['chip-green', 'Risiko rendah'], 'yellow' => ['chip-yellow', 'Perlu dicek'], 'red' => ['chip-red', 'Risiko tinggi']][$check?->label] ?? ['chip-gray', 'Belum dicek'];
  $verif = ['Digambar penjual', 'Direkam GPS', 'Cocok dengan bidang BPN'][$l->parcel->verification_level] ?? 'Digambar penjual';
  $desc = Listing::LAND_USES[$l->land_use].' '.PageController::area($l->parcel->area_m2).' di '.$l->location_text.', '.PageController::rupiah($l->price_idr).' ('.PageController::unitPrice($l).'). Label Cek Lokasi: '.$labelInfo[1].'.';
  $statusNote = ['sold' => 'Iklan ini sudah terjual.', 'draft' => 'Draf: belum terlihat publik.', 'in_review' => 'Sedang ditinjau moderator, belum terlihat publik.', 'expired' => 'Masa tayang habis. Tayangkan ulang dari Petak saya.', 'removed' => 'Iklan diturunkan'.($l->removed_reason ? ': '.$l->removed_reason : '.')][$l->status] ?? null;
@endphp
@section('title', $l->title)
@push('meta')
<meta name="description" content="{{ $desc }}">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $l->title }}">
<meta property="og:description" content="{{ $desc }}">
<meta property="og:url" content="{{ url('/p/'.$l->share_code) }}">
@if ($l->isPublic())
<meta property="og:image" content="{{ url('/og/'.$l->share_code.'.jpg') }}">
<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
@endif
<link rel="canonical" href="{{ url('/petak/'.$l->slug) }}">
@endpush

@section('style')
  .wrap{max-width:1120px;margin:0 auto;padding:24px 24px 72px}
  .crumb{font-size:14px;color:var(--muted);margin-bottom:14px}
  .crumb a{color:var(--muted)}
  .grid{display:grid;grid-template-columns:1fr 360px;gap:28px;align-items:start}
  .gallery{display:grid;grid-template-columns:2fr 1fr;grid-template-rows:1fr 1fr;gap:8px;height:400px;border-radius:12px;overflow:hidden}
  .gallery>*:first-child{grid-row:1/3}
  .gallery img{width:100%;height:100%;object-fit:cover;cursor:zoom-in}
  .gallery.one{grid-template-columns:1fr;grid-template-rows:1fr}
  #pmap{height:400px;border-radius:12px;overflow:hidden;position:relative}
  .gallery #pmap{height:100%;border-radius:0}
  h1{font-size:28px;line-height:1.2;letter-spacing:-.01em;margin:22px 0 8px}
  .chips{display:flex;gap:8px;flex-wrap:wrap}
  .facts{display:grid;grid-template-columns:repeat(3,1fr);gap:1px;background:var(--line);border:1px solid var(--line);border-radius:12px;overflow:hidden;margin-top:22px}
  .facts div{background:#fff;padding:14px 16px}
  .facts small{display:block;color:var(--muted);font-size:13px}
  .facts b{font-size:16px}
  h2{font-size:19px;margin:30px 0 10px}
  .desc{white-space:pre-line;color:#374151}
  .risk{border-radius:12px;padding:18px 20px;margin-top:8px;border:1px solid}
  .risk.chip-green{border-color:#BBF7D0}.risk.chip-yellow{border-color:#FDE68A}.risk.chip-red{border-color:#FECACA}.risk.chip-gray{border-color:var(--line)}
  .risk b{font-size:17px;display:block;margin-bottom:4px}
  .side{position:sticky;top:84px;display:grid;gap:14px}
  .price{font-size:32px;font-weight:700;letter-spacing:-.02em}
  .side .card{padding:20px;display:grid;gap:12px}
  .seller{display:flex;gap:12px;align-items:center}
  .avatar{width:42px;height:42px;border-radius:50%;background:var(--primary-soft);color:var(--primary);display:grid;place-items:center;font-weight:700}
  .banner{border-radius:var(--r);padding:12px 16px;margin-bottom:16px;background:var(--yellow-bg);color:var(--yellow-tx);font-weight:500}
  .layer-toggle{position:absolute;top:12px;left:12px;z-index:2;background:#fff;border-radius:var(--r);padding:8px 12px;font-size:13.5px;box-shadow:0 2px 8px rgba(0,0,0,.2)}
  @media (max-width:900px){
    .grid{grid-template-columns:1fr}
    .side{position:static}
    .gallery{height:280px}
    .facts{grid-template-columns:repeat(2,1fr)}
    .facts div:last-child:nth-child(odd){grid-column:1/-1}
  }
@endsection

@section('body')
<main class="wrap">
  <div class="crumb"><a href="/cari">Cari lahan</a> › {{ $l->location_text }}</div>
  @if ($statusNote)<div class="banner">{{ $statusNote }}</div>@endif

  <div class="grid">
    <div>
      <div class="gallery {{ $l->photos->isEmpty() ? 'one' : '' }}">
        <div id="pmap" role="img" aria-label="Peta batas petak di atas citra satelit">
          <div class="layer-toggle"><label><input type="checkbox" id="kawasan"> Kawasan hutan</label><br><label><input type="checkbox" id="sharp"> Citra lebih tajam</label></div>
        </div>
        @foreach ($l->photos->take(2) as $p)
          <img src="{{ $p->url() }}" alt="Foto lokasi {{ $loop->iteration }}" loading="lazy" data-full="{{ $p->url() }}">
        @endforeach
      </div>
      @if ($l->photos->count() > 2)
        <p class="muted" style="font-size:13.5px;margin-top:6px">+{{ $l->photos->count() - 2 }} foto lain: <a href="#foto">lihat semua</a></p>
      @endif

      <h1>{{ $l->title }}</h1>
      <div class="chips">
        <span class="chip {{ $labelInfo[0] }}">{{ $labelInfo[1] }}</span>
        <span class="chip {{ $l->parcel->verification_level >= 2 ? 'chip-solid' : 'chip-line'.($l->parcel->verification_level === 1 ? ' gps' : '') }}">{{ $verif }}</span>
        <span class="chip chip-line">{{ Listing::DOC_TYPES[$l->doc_type] ?? $l->doc_type }}</span>
      </div>

      <div class="facts">
        <div><small>Luas</small><b class="num">{{ PageController::area($l->parcel->area_m2) }}</b></div>
        <div><small>Harga satuan</small><b class="num">{{ PageController::unitPrice($l) }}</b></div>
        <div><small>Jenis lahan</small><b>{{ Listing::LAND_USES[$l->land_use] }}</b></div>
        <div><small>Tahun tanam</small><b class="num">{{ $l->plant_year ? $l->plant_year.' ('.(now()->year - $l->plant_year).' th)' : '—' }}</b></div>
        <div><small>Jumlah pohon</small><b class="num">{{ $l->trees_count ? number_format($l->trees_count, 0, ',', '.') : '—' }}</b></div>
        <div><small>Hasil per bulan</small><b class="num">{{ $l->yield_kg_month ? number_format($l->yield_kg_month, 0, ',', '.').' kg' : '—' }}</b></div>
        <div><small>Surat</small><b>{{ Listing::DOC_TYPES[$l->doc_type] ?? $l->doc_type }}</b></div>
        <div><small>Akses</small><b>{{ Listing::ROADS[$l->road_access] ?? '—' }}</b></div>
        <div><small>Keliling</small><b class="num">{{ number_format($l->parcel->perimeter_m, 0, ',', '.') }} m</b></div>
      </div>

      <h2>Cek Lokasi</h2>
      <div class="risk {{ $labelInfo[0] }}">
        <b>{{ $labelInfo[1] }}</b>
        @if ($check)
          {{ $check->headline }}
          <div style="margin-top:12px;display:flex;gap:10px;flex-wrap:wrap">
            <a class="btn btn-secondary btn-sm" href="/petak/{{ $l->slug }}/laporan.pdf">Unduh laporan PDF</a>
            <span class="muted" style="font-size:13px;align-self:center">Diperiksa {{ $check->finished_at?->timezone('Asia/Jakarta')->translatedFormat('j M Y') }} · aturan {{ $check->rules_version }}</span>
          </div>
        @else
          Penjual belum menjalankan Cek Lokasi untuk petak ini. Anda bisa memeriksanya sendiri dengan menggambar ulang batasnya di <a href="/cek">Cek Lokasi</a>.
        @endif
      </div>
      <div class="note" style="margin-top:12px">Hasil indikatif, bukan dokumen hukum. Cocokkan batas dengan sertifikat dan bidang di BPN, dan kunjungi lokasi sebelum bertransaksi.</div>

      @if ($l->description)
        <h2>Deskripsi dari penjual</h2>
        <p class="desc">{{ $l->description }}</p>
      @endif

      @if ($l->photos->isNotEmpty())
        <h2 id="foto">Foto</h2>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px">
          @foreach ($l->photos as $p)
            <figure>
              <img src="{{ $p->url() }}" alt="Foto lokasi {{ $loop->iteration }}" loading="lazy" style="border-radius:8px;aspect-ratio:4/3;object-fit:cover;width:100%">
              <figcaption style="font-size:12.5px;margin-top:4px" class="{{ $p->inside_parcel ? '' : 'muted' }}">
                {{ $p->inside_parcel === true ? '📍 Diambil di dalam petak' : ($p->inside_parcel === false ? 'Lokasi foto di luar petak' : 'Tanpa data lokasi') }}
                {{ $p->taken_at ? '· '.$p->taken_at->translatedFormat('j M Y') : '' }}
              </figcaption>
            </figure>
          @endforeach
        </div>
      @endif
    </div>

    <aside class="side">
      <div class="card">
        <div class="price num">{{ PageController::rupiah($l->price_idr) }}</div>
        <div class="muted num" style="margin-top:-8px">{{ number_format($l->price_idr, 0, ',', '.') }} · {{ $l->negotiable ? 'bisa nego' : 'harga pas' }}</div>
        @if ($isOwner)
          <a class="btn btn-primary btn-block" href="/akun/iklan/{{ $l->id }}">Kelola iklan</a>
          <div class="muted" style="font-size:13.5px">Dilihat {{ number_format($l->views_count, 0, ',', '.') }} kali · {{ $l->wa_clicks_count }} klik WhatsApp</div>
        @elseif ($l->status === 'live')
          <button class="btn btn-wa btn-block" id="wa">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.2 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.5-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2.1 1-2.4c.3-.3.6-.3.8-.3h.6c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .6l-.4.6-.4.5c-.1.1-.3.3-.1.6.2.3.8 1.4 1.8 2.2 1.2 1.1 2.2 1.4 2.5 1.6.3.1.5.1.7-.1l1-1.2c.2-.3.4-.2.7-.1l2 1c.3.1.5.2.6.3.1.2.1.6-.1 1.2Z"/></svg>
            Chat penjual di WhatsApp
          </button>
          <p class="muted" style="font-size:12.5px">Nomor penjual tampil setelah Anda masuk. Transaksi terjadi langsung dengan penjual, di luar Petak.</p>
        @endif
        <button class="btn btn-secondary btn-block" id="share" type="button">Bagikan link petak</button>
      </div>
      <div class="card">
        <div class="seller"><span class="avatar">{{ mb_strtoupper(mb_substr($l->seller->name ?: 'P', 0, 1)) }}</span><div><b>{{ $l->seller->name ?: 'Penjual' }}</b><div class="muted" style="font-size:13px">Bergabung {{ $l->seller->created_at?->translatedFormat('M Y') }}</div></div></div>
        @unless ($isOwner)<button class="btn btn-ghost" id="report" type="button" style="justify-self:start;padding:0;color:var(--red-tx)">Laporkan iklan ini</button>@endunless
      </div>
    </aside>
  </div>
</main>

<dialog id="report-dlg">
  <form class="modal" id="report-form">
    <h2>Laporkan iklan</h2>
    <p>Moderator akan meninjau laporan Anda. Identitas pelapor tidak ditampilkan ke penjual.</p>
    <div class="field"><label for="reason">Alasan</label>
      <select id="reason" required>@foreach (\App\Models\AbuseReport::REASONS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
    </div>
    <div class="field"><label for="rnote">Keterangan <span class="muted" style="font-weight:400">(opsional)</span></label><textarea id="rnote" maxlength="1000"></textarea></div>
    <div class="err" id="report-err" hidden></div>
    <button class="btn btn-primary">Kirim laporan</button>
    <button class="btn btn-ghost" type="button" onclick="this.closest('dialog').close()">Batal</button>
  </form>
</dialog>
@endsection

@push('scripts')
<script>
(() => {
  const { $, api, login, mapStyle, bounds, COLORS } = Petak;
  const geometry = @json($geometry);
  const color = COLORS[@json($check?->label)] || COLORS.null;
  const id = @json($l->id);

  const map = new maplibregl.Map({ container: 'pmap', style: mapStyle(), bounds: bounds(geometry), fitBoundsOptions: { padding: 60, maxZoom: 19 }, maxZoom: 20, attributionControl: { compact: true }, cooperativeGestures: true });
  map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'bottom-right');
  map.once('style.load', () => {
    map.addSource('p', { type: 'geojson', data: { type: 'Feature', geometry, properties: {} } });
    map.addLayer({ id: 'p-fill', type: 'fill', source: 'p', paint: { 'fill-color': color, 'fill-opacity': 0.22 } });
    map.addLayer({ id: 'p-line', type: 'line', source: 'p', paint: { 'line-color': color, 'line-width': 3 } });
  });
  bindSharpToggle($('#sharp'), map);
  $('#kawasan').onchange = (e) => map.setLayoutProperty('kawasan', 'visibility', e.target.checked ? 'visible' : 'none');

  $('#wa')?.addEventListener('click', async () => {
    if (!(await login('Masuk untuk melihat nomor WhatsApp penjual.'))) return;
    try {
      const d = await api('POST', `/listings/${id}/contact`);
      window.open(d.wa_url, '_blank', 'noopener');
    } catch (e) { alert(e.message); }
  });

  $('#share').addEventListener('click', async () => {
    const url = @json(url('/p/'.$l->share_code));
    if (navigator.share) return navigator.share({ title: @json($l->title), url }).catch(() => {});
    await navigator.clipboard?.writeText(url);
    $('#share').textContent = 'Link disalin';
    setTimeout(() => ($('#share').textContent = 'Bagikan link petak'), 2000);
  });

  $('#report')?.addEventListener('click', async () => {
    if (!(await login('Masuk untuk melaporkan iklan.'))) return;
    $('#report-dlg').showModal();
  });
  $('#report-form').onsubmit = async (e) => {
    e.preventDefault();
    try {
      await api('POST', `/listings/${id}/report`, { reason: $('#reason').value, note: $('#rnote').value || null });
      $('#report-form').innerHTML = '<h2>Terima kasih</h2><p>Laporan Anda sudah kami terima dan akan ditinjau moderator.</p><button class="btn btn-primary" type="button" onclick="this.closest(\'dialog\').close()">Tutup</button>';
    } catch (err) { $('#report-err').textContent = err.message; $('#report-err').hidden = false; }
  };
})();
</script>
@endpush
