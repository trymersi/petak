@extends('layouts.app')
@section('title', 'Moderasi')

@section('style')
  .wrap{max-width:1100px;margin:0 auto;padding:28px 24px 72px}
  h1{font-size:26px}
  h2{font-size:18px;margin:28px 0 10px}
  .stats{display:flex;gap:12px;margin-top:14px;flex-wrap:wrap}
  .stats div{border:1px solid var(--line);border-radius:12px;padding:12px 18px;min-width:150px}
  .stats b{font-size:22px;display:block}
  .item{display:flex;gap:16px;align-items:flex-start;padding:14px 16px;border-bottom:1px solid var(--line)}
  .item:last-child{border-bottom:0}
  .item .grow{flex:1;min-width:0}
  .item .btns{display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end}
  .empty{padding:20px;color:var(--muted);text-align:center}
@endsection

@section('body')
<main class="wrap">
  <h1>Moderasi</h1>
  <div id="gate" class="err" hidden style="margin-top:16px"></div>
  <div id="content" hidden>
    <div class="stats" id="stats"></div>
    <h2>Iklan menunggu tinjauan</h2><div class="card" id="review"></div>
    <h2>Laporan pengguna</h2><div class="card" id="reports"></div>
    <h2>Petak tumpang tindih &gt; 20%</h2><div class="card" id="overlaps"></div>
  </div>
</main>
@endsection

@push('scripts')
<script>
(async () => {
  const { $, api, esc, rupiah, fmt, chip, login, meReady } = Petak;
  await meReady;
  if (!Petak.me() && !(await login('Masuk dengan akun moderator.'))) return;

  async function load() {
    let q;
    try { q = await api('GET', '/admin/queue'); } catch (e) { $('#gate').textContent = e.message; $('#gate').hidden = false; return; }
    $('#content').hidden = false;
    $('#stats').innerHTML = `<div><b>${q.counts.live}</b>iklan tayang</div><div><b>${q.counts.users}</b>pengguna</div><div><b>${q.counts.checks_today}</b>Cek Lokasi hari ini</div><div><b>${q.in_review.length + q.reports.length + q.overlaps.length}</b>antrean</div>`;
    $('#review').innerHTML = q.in_review.map((l) => `<div class="item"><div class="grow">
        <a href="${esc(l.url)}" target="_blank"><b>${esc(l.title)}</b></a> ${chip(l.check?.label ?? null)}
        <div class="muted" style="font-size:13.5px">${rupiah(l.price_idr)} · ${fmtArea(l.parcel.area_ha * 10000)} · ${esc(l.location_text)}</div>
        <div style="font-size:13.5px">Penjual: ${esc(l.seller.name || '—')} · ${esc(l.seller.phone)} · sejak ${esc(l.seller.since)}</div></div>
        <div class="btns"><button class="btn btn-primary btn-sm" data-act="approve" data-id="${l.id}">Setujui</button><button class="btn btn-danger btn-sm" data-act="remove" data-id="${l.id}">Tolak</button><button class="btn btn-ghost btn-sm" data-act="ban" data-id="${l.seller.id}" style="color:var(--red-tx)">Blokir penjual</button></div></div>`).join('') || '<div class="empty">Tidak ada antrean.</div>';
    $('#reports').innerHTML = q.reports.map((r) => `<div class="item"><div class="grow">
        <b>${esc(r.reason_text)}</b> · <a href="/petak/${esc(r.listing.slug)}" target="_blank">${esc(r.listing.title)}</a> <span class="muted">(${esc(r.listing.status)})</span>
        ${r.note ? `<div style="font-size:13.5px">“${esc(r.note)}”</div>` : ''}<div class="muted" style="font-size:13px">${new Date(r.created_at).toLocaleString('id-ID')}</div></div>
        <div class="btns"><button class="btn btn-danger btn-sm" data-act="remove" data-id="${r.listing.id}" data-report="${r.id}">Turunkan iklan</button><button class="btn btn-secondary btn-sm" data-act="report" data-id="${r.id}" data-status="rejected">Abaikan</button></div></div>`).join('') || '<div class="empty">Tidak ada laporan.</div>';
    $('#overlaps').innerHTML = q.overlaps.map((o) => `<div class="item"><div class="grow">
        <b>${fmt(o.overlap_pct, 1)}%</b> tumpang tindih · ${o.listing_a ? `<a href="/petak/${esc(o.listing_a)}" target="_blank">iklan A</a>` : 'petak A tanpa iklan'} · ${o.listing_b ? `<a href="/petak/${esc(o.listing_b)}" target="_blank">iklan B</a>` : 'petak B tanpa iklan'}
        <div class="muted" style="font-size:13px">${esc(o.parcel_a)} ↔ ${esc(o.parcel_b)}</div></div>
        <div class="btns"><button class="btn btn-secondary btn-sm" data-act="overlap" data-a="${o.parcel_a}" data-b="${o.parcel_b}" data-status="benign">Wajar</button><button class="btn btn-secondary btn-sm" data-act="overlap" data-a="${o.parcel_a}" data-b="${o.parcel_b}" data-status="actioned">Sudah ditindak</button></div></div>`).join('') || '<div class="empty">Tidak ada.</div>';
  }

  document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-act]');
    if (!b) return;
    const d = b.dataset;
    try {
      if (d.act === 'approve') await api('POST', `/admin/listings/${d.id}/approve`);
      if (d.act === 'remove') {
        const reason = prompt('Alasan menurunkan iklan (ditampilkan ke penjual):');
        if (!reason) return;
        await api('POST', `/admin/listings/${d.id}/remove`, { reason });
        if (d.report) await api('POST', `/admin/reports/${d.report}`, { status: 'resolved' });
      }
      if (d.act === 'report') await api('POST', `/admin/reports/${d.id}`, { status: d.status });
      if (d.act === 'overlap') await api('POST', '/admin/overlaps', { parcel_a: d.a, parcel_b: d.b, status: d.status });
      if (d.act === 'ban') {
        if (!confirm('Blokir penjual ini? Semua iklannya diturunkan.')) return;
        await api('POST', `/admin/users/${d.id}/status`, { status: 'banned' });
      }
      await load();
    } catch (err) { alert(err.message); }
  });

  load();
})();
</script>
@endpush
