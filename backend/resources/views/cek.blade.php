<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Cek Kebun · Petak</title>
<meta name="theme-color" content="#1F6B4A">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/vendor/maplibre-gl.css">
<style>
  :root{
    --primary:#1F6B4A;--primary-dark:#17543A;--primary-soft:#E7F1EC;
    --text:#111827;--muted:#6B7280;--line:#E5E7EB;--bg:#F3F4F6;
    --green-bg:#DCFCE7;--green-tx:#15803D;--yellow-bg:#FEF9C3;--yellow-tx:#854D0E;--yellow:#CA8A04;
    --red-bg:#FEE2E2;--red-tx:#B91C1C;--gray-tx:#4B5563;--r:8px;
  }
  *{box-sizing:border-box;margin:0;padding:0}
  html,body{height:100%}
  body{font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--text);background:#fff;font-size:15px;line-height:1.5;-webkit-font-smoothing:antialiased}
  a{color:var(--primary)}
  button{font:inherit;cursor:pointer}
  .num{font-variant-numeric:tabular-nums}
  [hidden]{display:none!important}
  :focus-visible{outline:3px solid #86EFAC;outline-offset:2px}

  .top{height:60px;border-bottom:1px solid var(--line);display:flex;align-items:center;gap:18px;padding:0 24px;background:#fff;position:relative;z-index:5}
  .back{display:inline-flex;align-items:center;gap:6px;color:var(--text);text-decoration:none;font-weight:500}
  .top h1{font-size:18px;font-weight:600}
  .spacer{flex:1}
  .stepper{display:flex;align-items:center;gap:10px;font-size:14px;color:var(--muted)}
  .stepper .s{display:flex;align-items:center;gap:8px}
  .stepper .dot{width:24px;height:24px;border-radius:50%;border:1.5px solid #D1D5DB;display:grid;place-items:center;font-size:12px;font-weight:600}
  .stepper .s.on{color:var(--text);font-weight:600}
  .stepper .s.on .dot{background:var(--primary);border-color:var(--primary);color:#fff}
  .stepper .s.done{color:var(--primary);font-weight:600}
  .stepper .s.done .dot{background:var(--primary);border-color:var(--primary);color:#fff}
  .stepper .ln{width:36px;height:1.5px;background:#D1D5DB}
  .who{font-size:14px;color:var(--muted);display:flex;align-items:center;gap:10px}

  .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:44px;padding:0 18px;border-radius:var(--r);font-weight:600;border:1px solid transparent;text-decoration:none;font-size:15px}
  .btn-primary{background:var(--primary);color:#fff}.btn-primary:hover{background:var(--primary-dark)}
  .btn-primary:disabled{background:#9CA3AF;cursor:not-allowed}
  .btn-secondary{background:#fff;color:var(--text);border-color:#D1D5DB}.btn-secondary:hover{border-color:var(--text)}
  .btn-ghost{background:none;color:var(--primary);padding:0 8px;min-height:36px}
  .btn-danger{background:#fff;color:var(--red-tx);border-color:#D1D5DB}
  .btn-sm{min-height:36px;padding:0 12px;font-size:14px}

  /* Langkah gambar */
  .draw{display:grid;grid-template-columns:400px 1fr;height:calc(100% - 60px)}
  .side{border-right:1px solid var(--line);padding:24px;display:flex;flex-direction:column;gap:18px;overflow:auto}
  .side h2{font-size:17px;font-weight:600}
  .method{display:flex;gap:14px;text-align:left;width:100%;background:#fff;border:1px solid var(--line);border-radius:var(--r);padding:14px 16px;color:var(--text)}
  .method.active{border:2px solid var(--primary);background:#F6FAF8;padding:13px 15px}
  .method:disabled{opacity:.6;cursor:not-allowed}
  .method b{display:block;font-weight:600}
  .method span{font-size:13.5px;color:var(--muted)}
  .method svg{flex:none;margin-top:2px}
  .methods{display:grid;gap:10px}
  .metrics{display:grid;grid-template-columns:1fr 1fr;gap:10px}
  .metric{background:var(--bg);border-radius:var(--r);padding:12px 16px}
  .metric small{color:var(--muted);font-size:13px}
  .metric b{display:block;font-size:28px;font-weight:700;letter-spacing:-.01em}
  .metric b em{font-style:normal;font-size:15px;font-weight:500;margin-left:4px}
  .checks{list-style:none;display:grid;gap:8px;font-size:14.5px}
  .checks li{display:flex;gap:10px;align-items:center;color:var(--muted)}
  .checks li.ok{color:var(--text)}
  .checks li.bad{color:var(--red-tx)}
  .checks i{width:18px;height:18px;flex:none;display:grid;place-items:center;border-radius:50%;font-style:normal;font-size:12px;border:1.5px solid #D1D5DB}
  .checks li.ok i{border:0;color:var(--green-tx)}
  .checks li.bad i{border:0;color:var(--red-tx)}
  .side .grow{flex:1}
  .actions{display:grid;grid-template-columns:auto 1fr;gap:10px}
  .err{background:var(--red-bg);color:var(--red-tx);border-radius:var(--r);padding:10px 14px;font-size:14px}
  .field{display:grid;gap:6px}
  .field label{font-size:14px;font-weight:500}
  input[type=text],input[type=tel]{height:44px;border:1px solid #D1D5DB;border-radius:var(--r);padding:0 12px;font:inherit;width:100%}
  input:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px #D1FAE5}

  .mapbox{position:relative}
  #map{position:absolute;inset:0}
  .hint{position:absolute;bottom:24px;left:50%;transform:translateX(-50%);background:#111827;color:#fff;border-radius:999px;padding:8px 18px;font-size:14px;font-weight:500;white-space:nowrap;z-index:2;pointer-events:none}
  .map-actions{position:absolute;left:16px;bottom:24px;display:flex;gap:10px;z-index:2}
  .map-actions .btn{box-shadow:0 2px 8px rgba(0,0,0,.18)}
  .layers{position:absolute;top:16px;right:16px;background:#fff;border-radius:var(--r);padding:12px 14px;box-shadow:0 2px 10px rgba(0,0,0,.18);z-index:2;font-size:14px;display:grid;gap:8px;min-width:190px}
  .layers b{font-size:13px}
  .layers label{display:flex;align-items:center;gap:8px;cursor:pointer}
  .sw{width:14px;height:10px;border-radius:2px;display:inline-block}
  .edge-label{color:#fff;font-weight:600;font-size:12.5px;text-shadow:0 1px 3px rgba(0,0,0,.8);pointer-events:none}
  .search{position:absolute;top:16px;left:16px;z-index:4;display:flex;gap:6px}
  .search button{white-space:nowrap}
  .place-results{position:absolute;top:46px;left:0;right:0;background:#fff;border-radius:var(--r);box-shadow:0 6px 20px rgba(0,0,0,.22);list-style:none;margin:0;padding:4px 0;max-height:280px;overflow:auto;z-index:5}
  .place-results li{padding:9px 12px;cursor:pointer;font-size:14px;display:grid}
  .place-results li span{color:var(--muted);font-size:12.5px}
  .place-results li:hover,.place-results li:focus{background:var(--primary-soft,#E7F1EC);outline:none}
  .place-results li.muted{cursor:default;color:var(--muted)}
  .search input{width:300px;height:40px;box-shadow:0 2px 8px rgba(0,0,0,.18);border:0}

  /* Hasil */
  .result{background:#F9FAFB;min-height:calc(100% - 60px);padding:32px 24px 64px}
  .result .wrap{max-width:1040px;margin:0 auto;display:grid;gap:20px}
  .r-head{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap}
  .r-head small{color:var(--muted)}
  .r-head h2{font-size:28px;font-weight:700;letter-spacing:-.01em}
  .banner{display:flex;gap:18px;align-items:flex-start;border-radius:12px;padding:22px 26px;border:1px solid}
  .banner h3{font-size:22px;font-weight:700}
  .banner p{margin-top:4px;font-size:16px}
  .banner svg{flex:none}
  .banner.green{background:var(--green-bg);border-color:#BBF7D0;color:var(--green-tx)}
  .banner.yellow{background:var(--yellow-bg);border-color:#FDE68A;color:var(--yellow-tx)}
  .banner.red{background:var(--red-bg);border-color:#FECACA;color:var(--red-tx)}
  .banner.wait{background:#fff;border-color:var(--line);color:var(--text)}
  .spin{width:28px;height:28px;border:3px solid var(--line);border-top-color:var(--primary);border-radius:50%;animation:spin .9s linear infinite;flex:none}
  @keyframes spin{to{transform:rotate(360deg)}}
  @media (prefers-reduced-motion:reduce){.spin{animation-duration:3s}}
  .rmap{position:relative;height:420px;border-radius:12px;overflow:hidden;border:1px solid var(--line)}
  #rmap{position:absolute;inset:0}
  .legend{position:absolute;top:14px;right:14px;background:#fff;border-radius:var(--r);padding:10px 14px;font-size:13px;display:grid;gap:6px;box-shadow:0 2px 8px rgba(0,0,0,.15);z-index:2}
  .legend span{display:flex;align-items:center;gap:8px}
  .card{background:#fff;border:1px solid var(--line);border-radius:12px;overflow:hidden}
  .card h3{font-size:18px;font-weight:600;padding:20px 22px 12px}
  table{width:100%;border-collapse:collapse;font-size:14.5px}
  th,td{text-align:left;padding:13px 22px;border-top:1px solid var(--line);vertical-align:top}
  th{font-size:13px;color:var(--muted);font-weight:600;background:#FAFAFA}
  td small{display:block;color:var(--muted);font-size:12.5px}
  .chip{display:inline-flex;align-items:center;gap:6px;border-radius:999px;padding:3px 10px;font-size:13px;font-weight:600;white-space:nowrap}
  .chip-green{background:var(--green-bg);color:var(--green-tx)}.chip-yellow{background:var(--yellow-bg);color:var(--yellow-tx)}
  .chip-red{background:var(--red-bg);color:var(--red-tx)}.chip-gray{background:var(--bg);color:var(--gray-tx)}
  .two{display:grid;grid-template-columns:1.4fr 1fr;gap:20px}
  .pad{padding:20px 22px}
  .pad ul{margin:8px 0 0 18px;display:grid;gap:6px}
  .stack{display:grid;gap:10px;margin-top:12px}
  .note{display:flex;gap:10px;align-items:flex-start;background:var(--bg);border-radius:var(--r);padding:14px 16px;font-size:14px;color:#374151}

  /* Modal masuk */
  dialog{border:0;border-radius:14px;padding:0;width:min(420px,calc(100% - 32px));margin:auto;box-shadow:0 30px 80px -20px rgba(0,0,0,.45)}
  dialog::backdrop{background:rgba(17,24,39,.5)}
  .modal{padding:28px;display:grid;gap:16px}
  .modal h2{font-size:20px}
  .modal p{color:var(--muted);font-size:14.5px}

  @media (max-width:900px){
    .draw{grid-template-columns:1fr;grid-template-rows:55vh auto;height:auto}
    .mapbox{order:-1;height:55vh}
    .side{border-right:0}
    .stepper,.top h1{display:none}
    .two{grid-template-columns:1fr}
    .rmap{height:320px}
    .search{right:16px}
    .search input{width:100%}
    .layers{top:66px;min-width:0;padding:8px 10px;font-size:13px;gap:5px}
    .hint{top:auto;bottom:56px;white-space:normal;text-align:center;width:max-content;max-width:calc(100% - 32px)}
    th:nth-child(5),td:nth-child(5){display:none}
  }
</style>
</head>
<body>

<header class="top">
  <a class="back" href="/"><svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M10 3 5 8l5 5"/></svg> Beranda</a>
  <h1>Cek Kebun</h1>
  <span class="spacer"></span>
  <nav class="stepper" aria-label="Langkah">
    <span class="s on" id="st1"><span class="dot">1</span>Gambar batas</span><span class="ln"></span>
    <span class="s" id="st2"><span class="dot">2</span>Hasil Cek Kebun</span>
  </nav>
  <span class="who" id="who"></span>
</header>

<!-- Langkah 1: gambar petak -->
<main class="draw" id="view-draw">
  <aside class="side">
    <h2>Pilih cara menggambar</h2>
    <div class="methods">
      <button class="method active" type="button" id="m-tap">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#1F6B4A" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M5 7 16 4l4 10-9 6-6-5z"/><circle cx="5" cy="7" r="1.6" fill="#fff"/><circle cx="16" cy="4" r="1.6" fill="#fff"/><circle cx="20" cy="14" r="1.6" fill="#fff"/></svg>
        <div><b>Ketuk titik sudut di peta</b><span>Klik setiap sudut kebun atau kapling, klik titik pertama untuk menutup. Geser titik untuk merapikan.</span></div>
      </button>
      <button class="method" type="button" id="m-file">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 16V4m0 0-5 5m5-5 5 5M4 20h16"/></svg>
        <div><b>Unggah file</b><span>KML atau GeoJSON dari Google Earth, Avenza, atau aplikasi GPS.</span></div>
      </button>
      <input type="file" id="file" accept=".kml,.geojson,.json" hidden>
      <button class="method" type="button" disabled>
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="7" y="2.5" width="10" height="19" rx="2"/><path d="M11 18.5h2"/></svg>
        <div><b>Rekam di lapangan pakai app</b><span>Keliling batas sambil merekam GPS. Segera hadir.</span></div>
      </button>
    </div>

    <div class="metrics">
      <div class="metric"><small>Luas</small><b class="num" id="area">0<em>ha</em></b></div>
      <div class="metric"><small>Keliling</small><b class="num" id="perim">0<em>m</em></b></div>
    </div>

    <div>
      <h2 style="font-size:15px;margin-bottom:10px">Pemeriksaan otomatis</h2>
      <ul class="checks" id="checks">
        <li data-k="closed"><i></i>Poligon tertutup</li>
        <li data-k="simple"><i></i>Garis tidak saling memotong</li>
        <li data-k="size"><i></i>Luas dalam batas 60 m² – 1.000 ha</li>
        <li data-k="riau"><i></i>Berada di Provinsi Riau</li>
      </ul>
    </div>

    <div class="field">
      <label for="pname">Nama petak <span style="color:var(--muted);font-weight:400">(opsional)</span></label>
      <input type="text" id="pname" maxlength="120" placeholder="mis. Kebun Pak Rahman blok 2">
    </div>

    <div class="err" id="draw-err" hidden></div>
    <div class="grow"></div>
    <div class="actions">
      <a class="btn btn-secondary" href="/">Batal</a>
      <button class="btn btn-primary" id="go" disabled>Cek risiko kebun ini</button>
    </div>
  </aside>

  <div class="mapbox">
    <div id="map" role="application" aria-label="Peta satelit untuk menggambar batas petak"></div>
    <form class="search" id="search" role="search">
      <input type="text" id="q" placeholder="Nama perumahan, desa, atau koordinat" aria-label="Cari nama tempat atau koordinat">
      <button class="btn btn-secondary btn-sm" style="height:40px;border:0;box-shadow:0 2px 8px rgba(0,0,0,.18)">Ke sana</button>
    </form>
    <div class="hint" id="hint">Klik sudut-sudut kebun atau kapling di peta</div>
    <div class="layers" aria-label="Lapisan peta">
      <b>Lapisan peta</b>
      <label><input type="checkbox" data-layer="kawasan"> <span class="sw" style="background:#AD3FFF;opacity:.6"></span> Kawasan hutan</label>
      <label><input type="checkbox" data-layer="pippib"> <span class="sw" style="background:#FF7F7F"></span> PIPPIB</label>
      <label title="Lebih tajam untuk perumahan/kota. Di area kebun bisa kosong saat zoom sangat dekat."><input type="checkbox" id="sharp"> Citra lebih tajam (kota)</label>
    </div>
    <div class="map-actions">
      <button class="btn btn-danger btn-sm" id="clear" type="button">Hapus semua</button>
    </div>
  </div>
</main>

<!-- Langkah 2: hasil -->
<main class="result" id="view-result" hidden>
  <div class="wrap">
    <div class="r-head">
      <div><small id="r-meta">Hasil Cek Kebun</small><h2 id="r-title">Petak</h2></div>
      <div style="display:flex;gap:10px">
        <button class="btn btn-secondary" id="r-share" type="button">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="3.5" r="2"/><circle cx="4" cy="8" r="2"/><circle cx="12" cy="12.5" r="2"/><path d="m5.8 7 4.4-2.5M5.8 9l4.4 2.5"/></svg> Salin link
        </button>
      </div>
    </div>

    <div class="banner wait" id="banner" role="status" aria-live="polite">
      <div class="spin" aria-hidden="true"></div>
      <div><h3>Sedang memeriksa…</h3><p>Mengambil peta kawasan hutan, PIPPIB, deforestasi, dan titik api. Biasanya kurang dari setengah menit.</p></div>
    </div>

    <div class="rmap">
      <div id="rmap" role="img" aria-label="Peta petak dengan lapisan kawasan hutan dan titik api"></div>
      <div class="legend">
        <span><span class="sw" style="border:2px solid #F59E0B;width:16px;height:12px"></span> Petak Anda</span>
        <span><span class="sw" style="background:#AD3FFF;opacity:.6"></span> Kawasan hutan</span>
        <span><span class="sw" style="background:#FF7F7F"></span> PIPPIB</span>
        <span><span style="width:10px;height:10px;border-radius:50%;background:#EA580C;border:2px solid #fff;display:inline-block"></span> Titik api 5 tahun</span>
      </div>
    </div>

    <div class="card">
      <h3>Hasil per lapisan</h3>
      <div style="overflow-x:auto">
        <table>
          <thead><tr><th>Lapisan</th><th>Hasil</th><th>Luas irisan</th><th>Jarak terdekat</th><th>Sumber dan versi data</th></tr></thead>
          <tbody id="r-rows"><tr><td colspan="5" style="color:var(--muted)">Menunggu hasil…</td></tr></tbody>
        </table>
      </div>
    </div>

    <div class="two">
      <div class="card pad">
        <h3 style="padding:0;font-size:17px">Yang sebaiknya Anda lakukan</h3>
        <ul id="r-todo"></ul>
      </div>
      <div class="card pad">
        <h3 style="padding:0;font-size:17px">Langkah berikutnya</h3>
        <div class="stack">
          <a class="btn btn-primary" id="r-listing" href="/akun">Buat iklan dari petak ini</a>
          <a class="btn btn-secondary" id="r-pdf" href="#" hidden>Unduh laporan PDF</a>
          <a class="btn btn-ghost" href="/cek">Cek petak lain</a>
        </div>
      </div>
    </div>

    <div class="note">
      <svg width="18" height="18" viewBox="0 0 16 16" fill="none" stroke="#6B7280" stroke-width="1.6" aria-hidden="true"><circle cx="8" cy="8" r="6.2"/><path d="M8 7.2v4M8 4.9v.1"/></svg>
      <span>Hasil indikatif, bukan dokumen hukum. Peta sumber berskala 1:250.000 dan bisa berbeda dengan kondisi di lapangan. Wajib dicek ke BPN dan dinas kehutanan. <a href="https://github.com/trymersi/petak/blob/main/docs/05-metodologi-cek-kebun.md">Cara label ditentukan</a></span>
    </div>
  </div>
</main>

<!-- Masuk dengan nomor HP -->
<dialog id="login" aria-labelledby="login-title">
  <form class="modal" id="login-phone">
    <h2 id="login-title">Masuk untuk menyimpan petak</h2>
    <p>Kami kirim kode 6 digit ke WhatsApp Anda. Tanpa kata sandi.</p>
    <div class="field"><label for="phone">Nomor HP (WhatsApp)</label><input type="tel" id="phone" inputmode="tel" autocomplete="tel" placeholder="0812 3456 7890" required></div>
    <div class="err" id="login-err" hidden></div>
    <button class="btn btn-primary">Kirim kode</button>
    <button class="btn btn-ghost" type="button" data-close>Batal</button>
  </form>
  <form class="modal" id="login-code" hidden>
    <h2>Masukkan kode</h2>
    <p id="code-info">Kode dikirim ke nomor Anda, berlaku 5 menit.</p>
    <div class="field"><label for="code">Kode 6 digit</label><input type="text" id="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}" required></div>
    <div class="field"><label for="uname">Nama <span style="color:var(--muted);font-weight:400">(opsional)</span></label><input type="text" id="uname" autocomplete="name" maxlength="120"></div>
    <div class="err" id="code-err" hidden></div>
    <button class="btn btn-primary">Masuk</button>
    <button class="btn btn-ghost" type="button" id="code-back">Ganti nomor</button>
  </form>
</dialog>

<script>
  window.PETAK = {
    bbox: @json(config('petak.coverage_bbox')),
    kemenhut: @json(rtrim(config('petak.kemenhut.base_url'), '/')),
    minM2: {{ config('petak.parcel.min_m2') }},
    maxM2: {{ config('petak.parcel.max_m2') }},
  };
</script>
<script src="/vendor/maplibre-gl.js"></script>
<script src="/vendor/terra-draw.umd.js"></script>
<script src="/vendor/terra-draw-maplibre-gl-adapter.umd.js"></script>
<script src="/js/place-search.js?v={{ filemtime(public_path('js/place-search.js')) }}"></script>
<script src="/js/cek.js?v={{ filemtime(public_path('js/cek.js')) }}"></script>
</body>
</html>
