<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Petak · Pasar kebun berbasis petak dengan Cek Kebun</title>
<meta name="description" content="Petak menampilkan setiap iklan kebun sebagai petak bergaris batas di peta, lengkap dengan cek risiko kawasan hutan, moratorium, deforestasi, dan titik api.">
<meta property="og:title" content="Petak · Cari kebun dengan batas yang jelas">
<meta property="og:description" content="Pasar kebun & lahan berbasis petak, dengan cek risiko otomatis dari data resmi Kemenhut dan NASA FIRMS.">
<meta property="og:image" content="{{ url('img/w01-beranda.webp') }}">
<meta name="theme-color" content="#1F6B4A">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root{
    --primary:#1F6B4A; --primary-dark:#17543A; --primary-soft:#E7F1EC;
    --text:#111827; --muted:#6B7280; --line:#E5E7EB; --bg:#F3F4F6; --white:#fff;
    --green:#16A34A; --green-bg:#DCFCE7; --green-tx:#15803D;
    --yellow:#CA8A04; --yellow-bg:#FEF9C3; --yellow-tx:#854D0E;
    --red:#DC2626; --red-bg:#FEE2E2; --red-tx:#B91C1C;
    --gray-bg:#F3F4F6; --gray-tx:#4B5563;
    --r:8px; --wrap:1120px;
  }
  *{box-sizing:border-box;margin:0;padding:0}
  html{scroll-behavior:smooth;scroll-padding-top:72px}
  body{font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--text);background:var(--white);line-height:1.6;font-size:16px;-webkit-font-smoothing:antialiased}
  a{color:var(--primary)}
  img{max-width:100%;display:block}
  .wrap{max-width:var(--wrap);margin:0 auto;padding:0 24px}
  .num{font-variant-numeric:tabular-nums}
  code,.mono{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:.88em}
  :focus-visible{outline:3px solid #86EFAC;outline-offset:2px;border-radius:4px}

  /* Navigasi */
  .nav{position:sticky;top:0;z-index:20;background:rgba(255,255,255,.92);backdrop-filter:saturate(1.4) blur(8px);border-bottom:1px solid var(--line)}
  .nav .wrap{display:flex;align-items:center;gap:28px;height:60px}
  .brand{display:flex;align-items:center;gap:10px;font-weight:700;font-size:18px;color:var(--text);text-decoration:none}
  .brand svg{flex:none}
  .nav-links{display:flex;gap:22px;font-size:14px}
  .nav-links a{color:var(--muted);text-decoration:none}
  .nav-links a:hover{color:var(--text)}
  .nav .spacer{flex:1}
  .btn{display:inline-flex;align-items:center;gap:8px;min-height:44px;padding:0 18px;border-radius:var(--r);font-weight:600;font-size:15px;text-decoration:none;border:1px solid transparent;transition:background .15s,border-color .15s}
  .btn-primary{background:var(--primary);color:#fff}
  .btn-primary:hover{background:var(--primary-dark)}
  .btn-secondary{background:#fff;color:var(--text);border-color:#D1D5DB}
  .btn-secondary:hover{border-color:var(--text)}
  .btn-sm{min-height:38px;padding:0 14px;font-size:14px}

  /* Hero */
  .hero{background:var(--bg);padding:72px 0 80px}
  .hero .wrap{display:grid;grid-template-columns:1.05fr 1fr;gap:56px;align-items:center}
  .eyebrow{font-size:13px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:var(--primary)}
  h1{font-size:46px;line-height:1.12;letter-spacing:-.02em;font-weight:800;margin:14px 0 18px}
  .lead{font-size:18px;color:#374151;max-width:34em}
  .hero-cta{display:flex;flex-wrap:wrap;gap:12px;margin-top:28px}
  .status{display:inline-flex;align-items:center;gap:8px;margin-top:26px;font-size:14px;color:var(--muted)}
  .pulse{width:9px;height:9px;border-radius:50%;background:var(--green);box-shadow:0 0 0 0 rgba(22,163,74,.5);animation:pulse 2s infinite}
  @keyframes pulse{70%{box-shadow:0 0 0 9px rgba(22,163,74,0)}100%{box-shadow:0 0 0 0 rgba(22,163,74,0)}}
  @media (prefers-reduced-motion:reduce){.pulse{animation:none}html{scroll-behavior:auto}}
  .map{position:relative;border-radius:14px;overflow:hidden;box-shadow:0 20px 50px -20px rgba(17,24,39,.45);aspect-ratio:5/4;background:#3F5F3A}
  .map svg{width:100%;height:100%;display:block}
  .map-tag{position:absolute;left:14px;bottom:14px;background:#fff;border-radius:999px;padding:6px 12px;font-size:13px;font-weight:600;box-shadow:0 2px 8px rgba(0,0,0,.15)}
  .map-legend{position:absolute;right:14px;top:14px;display:flex;flex-direction:column;gap:6px}

  /* Chip */
  .chip{display:inline-flex;align-items:center;gap:6px;border-radius:999px;padding:4px 12px;font-size:13px;font-weight:600;white-space:nowrap}
  .chip svg{width:14px;height:14px;flex:none}
  .chip-green{background:var(--green-bg);color:var(--green-tx)}
  .chip-yellow{background:var(--yellow-bg);color:var(--yellow-tx)}
  .chip-red{background:var(--red-bg);color:var(--red-tx)}
  .chip-gray{background:var(--gray-bg);color:var(--gray-tx)}
  .chip-line{background:#fff;color:var(--primary);border:1px solid var(--primary)}
  .chip-solid{background:var(--primary);color:#fff}

  /* Bagian */
  section{padding:88px 0}
  section.alt{background:var(--bg)}
  h2{font-size:32px;line-height:1.2;letter-spacing:-.015em;font-weight:700;margin:10px 0 14px}
  h3{font-size:20px;line-height:1.3;font-weight:600}
  .section-lead{font-size:17px;color:var(--muted);max-width:42em}
  .head{margin-bottom:40px}
  .grid{display:grid;gap:20px}
  .g2{grid-template-columns:repeat(2,1fr)} .g3{grid-template-columns:repeat(3,1fr)} .g4{grid-template-columns:repeat(4,1fr)}
  .card{background:#fff;border:1px solid var(--line);border-radius:var(--r);padding:24px}
  .card p{color:var(--muted);font-size:15px;margin-top:8px}

  /* Strip angka */
  .stats{border-top:1px solid var(--line);border-bottom:1px solid var(--line);background:#fff}
  .stats .wrap{display:grid;grid-template-columns:repeat(4,1fr)}
  .stat{padding:26px 24px;border-left:1px solid var(--line)}
  .stat:first-child{border-left:0;padding-left:0}
  .stat b{display:block;font-size:28px;font-weight:700;letter-spacing:-.01em}
  .stat span{font-size:14px;color:var(--muted)}

  /* Masalah */
  .big{font-size:34px;font-weight:800;color:var(--primary);letter-spacing:-.02em;line-height:1.1}

  /* Modul */
  .module{padding:32px;border-radius:12px;border:1px solid var(--line);background:#fff;position:relative;overflow:hidden}
  .module .icon{width:44px;height:44px;border-radius:10px;background:var(--primary-soft);display:grid;place-items:center;margin-bottom:18px}
  .module ul{list-style:none;margin-top:16px;display:grid;gap:8px;font-size:15px;color:#374151}
  .module li{display:flex;gap:10px}
  .module li::before{content:"";flex:none;width:6px;height:6px;border-radius:50%;background:var(--primary);margin-top:9px}

  /* Langkah */
  .steps{counter-reset:s;display:grid;grid-template-columns:repeat(4,1fr);gap:20px}
  .step{position:relative}
  .step::before{counter-increment:s;content:counter(s);display:grid;place-items:center;width:30px;height:30px;border-radius:50%;background:var(--primary-soft);color:var(--primary);font-weight:700;font-size:14px;margin-bottom:14px}
  .labels{margin-top:40px;border:1px solid var(--line);border-radius:var(--r);overflow:hidden;background:#fff}
  .labels .row{display:grid;grid-template-columns:170px 1fr;gap:20px;padding:18px 24px;border-top:1px solid var(--line);align-items:start}
  .labels .row:first-child{border-top:0}
  .labels p{font-size:15px;color:#374151}

  /* Tabel data */
  table{width:100%;border-collapse:collapse;font-size:15px;background:#fff}
  th,td{text-align:left;padding:14px 16px;border-bottom:1px solid var(--line);vertical-align:top}
  th{font-size:13px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.04em;background:#FAFAFA}
  .table-box{border:1px solid var(--line);border-radius:var(--r);overflow:hidden;overflow-x:auto}
  .table-box tr:last-child td{border-bottom:0}
  td small{display:block;color:var(--muted);font-size:13px}

  /* Kotak info */
  .note{display:flex;gap:12px;align-items:flex-start;background:var(--bg);border-radius:var(--r);padding:16px 18px;font-size:15px;color:#374151;margin-top:20px}
  .note svg{flex:none;margin-top:2px}
  .note.warn{background:var(--yellow-bg);color:var(--yellow-tx)}

  /* Galeri */
  .shot{border-radius:12px;overflow:hidden;border:1px solid var(--line);background:#fff;box-shadow:0 12px 32px -18px rgba(17,24,39,.35)}
  .shot .bar{display:flex;gap:6px;padding:10px 12px;border-bottom:1px solid var(--line);background:#FAFAFA}
  .shot .bar i{width:10px;height:10px;border-radius:50%;background:#E5E7EB}
  .shot img{width:100%;aspect-ratio:16/10;object-fit:cover;object-position:top}
  .shot figcaption,.phone figcaption{font-size:14px;color:var(--muted);padding:12px 14px}
  .phones{display:grid;grid-template-columns:repeat(3,1fr);gap:24px;margin-top:28px}
  .phone{text-align:center}
  .phone .frame{border:8px solid #111827;border-radius:30px;overflow:hidden;max-width:250px;margin:0 auto;box-shadow:0 16px 36px -18px rgba(17,24,39,.5)}
  .phone img{aspect-ratio:9/19.5;object-fit:cover;object-position:top}

  /* Roadmap */
  .road{display:grid;gap:12px}
  .road-item{display:grid;grid-template-columns:140px 1fr auto;gap:20px;align-items:center;background:#fff;border:1px solid var(--line);border-radius:var(--r);padding:18px 22px}
  .road-item b{font-size:15px}
  .road-item p{font-size:14px;color:var(--muted)}
  .road-item .when{font-size:13px;font-weight:600;color:var(--muted)}
  .bar-progress{height:8px;border-radius:999px;background:var(--line);overflow:hidden;margin:6px 0 28px}
  .bar-progress span{display:block;height:100%;background:var(--primary);border-radius:999px}

  /* Developer */
  pre{background:#0F172A;color:#E2E8F0;border-radius:var(--r);padding:20px 22px;overflow-x:auto;font-size:13.5px;line-height:1.7}
  pre .c{color:#94A3B8}
  .method{display:inline-block;min-width:58px;font-weight:700;font-size:12px;padding:2px 8px;border-radius:4px;text-align:center}
  .m-get{background:#DBEAFE;color:#1E40AF} .m-post{background:var(--green-bg);color:var(--green-tx)} .m-del{background:var(--red-bg);color:var(--red-tx)}

  /* FAQ */
  details{border-bottom:1px solid var(--line);padding:18px 0}
  summary{cursor:pointer;font-weight:600;list-style:none;display:flex;justify-content:space-between;gap:16px}
  summary::-webkit-details-marker{display:none}
  summary::after{content:"+";font-size:22px;line-height:1;color:var(--muted);transition:transform .2s}
  details[open] summary::after{transform:rotate(45deg)}
  details p{color:var(--muted);margin-top:10px;font-size:15px;max-width:46em}

  /* Footer */
  footer{background:#111827;color:#D1D5DB;padding:56px 0 40px;font-size:14px}
  footer .wrap{display:grid;grid-template-columns:1.4fr 1fr 1fr;gap:40px}
  footer b{color:#fff}
  footer a{color:#D1D5DB;text-decoration:none}
  footer a:hover{color:#fff}
  footer ul{list-style:none;display:grid;gap:8px;margin-top:12px}
  .copy{grid-column:1/-1;border-top:1px solid #374151;padding-top:24px;margin-top:8px;color:#9CA3AF;font-size:13px}

  @media (max-width:960px){
    .hero .wrap,.g2{grid-template-columns:1fr}
    .g3,.g4,.steps{grid-template-columns:repeat(2,1fr)}
    .nav-links{display:none}
    h1{font-size:38px}
  }
  @media (max-width:640px){
    section{padding:64px 0}
    .hero{padding:48px 0 56px}
    h1{font-size:32px} h2{font-size:26px}
    .g3,.g4,.steps,.phones{grid-template-columns:1fr}
    .stats .wrap{grid-template-columns:repeat(2,1fr)}
    .stat{padding:20px 0;border-left:0}
    .labels .row,.road-item{grid-template-columns:1fr;gap:8px}
    footer .wrap{grid-template-columns:1fr}
    .nav .btn-secondary{display:none}
  }
</style>
</head>
<body>

@php
  $chipIcon = [
    'green' => '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="8" cy="8" r="6.2"/><path d="m5.3 8.2 1.8 1.8 3.6-3.8"/></svg>',
    'yellow' => '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M8 2.2 14.3 13H1.7z"/><path d="M8 6.5v3M8 11.3v.1"/></svg>',
    'red' => '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="8" cy="8" r="6.2"/><path d="m5.8 5.8 4.4 4.4m0-4.4-4.4 4.4"/></svg>',
    'gray' => '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-dasharray="2 2" aria-hidden="true"><circle cx="8" cy="8" r="6.2"/></svg>',
  ];
  $check = '<svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m3.5 8.5 3 3 6-7"/></svg>';
@endphp

<nav class="nav" aria-label="Navigasi utama">
  <div class="wrap">
    <a class="brand" href="#top" aria-label="Petak, ke atas">
      <svg width="28" height="28" viewBox="0 0 28 28" aria-hidden="true"><rect width="28" height="28" rx="7" fill="#1F6B4A"/><path d="M7.5 9.5 18 6.8l3 9.6-9.8 4.8z" fill="none" stroke="#fff" stroke-width="2" stroke-linejoin="round"/></svg>
      Petak
    </a>
    <div class="nav-links">
      <a href="#masalah">Masalah</a>
      <a href="#cek-kebun">Cek Kebun</a>
      <a href="#data">Sumber data</a>
      <a href="#desain">Desain</a>
      <a href="#roadmap">Roadmap</a>
      <a href="#developer">Developer</a>
    </div>
    <span class="spacer"></span>
    <a class="btn btn-secondary btn-sm" href="/cari">Cari lahan</a>
    <a class="btn btn-secondary btn-sm" href="/cek">Coba Cek Kebun</a>
    <a class="btn btn-primary btn-sm" href="https://github.com/trymersi/petak">
      <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M8 0a8 8 0 0 0-2.53 15.59c.4.07.55-.17.55-.38v-1.34c-2.23.48-2.7-1.07-2.7-1.07-.36-.92-.89-1.17-.89-1.17-.73-.5.05-.49.05-.49.8.06 1.23.83 1.23.83.72 1.22 1.87.87 2.33.66.07-.52.28-.87.5-1.07-1.78-.2-3.65-.89-3.65-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.22 2.2.82a7.6 7.6 0 0 1 4 0c1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.28.82 2.15 0 3.07-1.87 3.75-3.66 3.95.29.25.54.73.54 1.48v2.2c0 .21.15.46.55.38A8 8 0 0 0 8 0"/></svg>
      GitHub
    </a>
  </div>
</nav>

<header class="hero" id="top">
  <div class="wrap">
    <div>
      <div class="eyebrow">Pasar kebun &amp; lahan berbasis petak · Riau</div>
      <h1>Cari kebun dengan batas yang jelas. Cek risikonya sebelum membeli.</h1>
      <p class="lead">Setiap iklan tampil sebagai petak bergaris batas di peta satelit, lengkap dengan cek otomatis: apakah beririsan dengan kawasan hutan, moratorium, deforestasi setelah 2020, atau bekas titik api.</p>
      <div class="hero-cta">
        <a class="btn btn-primary" href="/cek">Coba Cek Kebun</a>
        <a class="btn btn-secondary" href="/cari">Cari lahan di peta</a>
      </div>
      <div class="status"><span class="pulse" aria-hidden="true"></span> MVP · Cek Kebun, iklan, peta pencarian, dan PDF laporan sudah bisa dicoba</div>
    </div>

    <div class="map" role="img" aria-label="Ilustrasi peta satelit dengan petak kebun berlabel hijau, kuning, dan merah">
      <svg viewBox="0 0 500 400" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <defs>
          <pattern id="rows" width="14" height="14" patternUnits="userSpaceOnUse" patternTransform="rotate(28)"><path d="M0 7h14" stroke="#ffffff" stroke-opacity=".06" stroke-width="5"/></pattern>
          <radialGradient id="crown"><stop offset="0" stop-color="#7A9A5E" stop-opacity=".5"/><stop offset="1" stop-color="#7A9A5E" stop-opacity="0"/></radialGradient>
          <filter id="sh"><feDropShadow dx="0" dy="3" stdDeviation="4" flood-opacity=".45"/></filter>
        </defs>
        <rect width="500" height="400" fill="#47663E"/>
        <rect width="500" height="400" fill="url(#rows)"/>
        <circle cx="80" cy="70" r="90" fill="url(#crown)"/><circle cx="430" cy="90" r="80" fill="url(#crown)"/>
        <circle cx="390" cy="330" r="110" fill="#2E4A2B" opacity=".55"/><circle cx="120" cy="320" r="70" fill="url(#crown)"/>
        <path d="M285 -10 160 410" stroke="#D6CFA6" stroke-opacity=".7" stroke-width="4"/>
        <path d="M-10 250C80 230 140 290 240 270S410 210 510 240" fill="none" stroke="#9FB7C2" stroke-opacity=".7" stroke-width="7"/>
        <!-- petak hijau -->
        <path d="M55 70 140 55 152 140 68 155z" fill="#16A34A" fill-opacity=".22" stroke="#22C55E" stroke-width="2.5"/>
        <path d="M300 60 395 48 408 130 312 145z" fill="#16A34A" fill-opacity=".22" stroke="#22C55E" stroke-width="2.5"/>
        <!-- petak terpilih -->
        <path d="M175 140 270 120 290 215 190 232z" fill="#16A34A" fill-opacity=".28" stroke="#4ADE80" stroke-width="3.5" filter="url(#sh)"/>
        <!-- kuning -->
        <path d="M395 165 470 158 478 228 400 236z" fill="#CA8A04" fill-opacity=".22" stroke="#EAB308" stroke-width="2.5"/>
        <!-- merah -->
        <path d="M330 290 430 280 440 370 338 385z" fill="#DC2626" fill-opacity=".2" stroke="#EF4444" stroke-width="2.5"/>
        <!-- belum dicek -->
        <path d="M60 280 150 270 160 345 70 360z" fill="#fff" fill-opacity=".12" stroke="#F9FAFB" stroke-width="2.5"/>
      </svg>
      <div class="map-legend">
        <span class="chip chip-green">{!! $chipIcon['green'] !!} Risiko rendah</span>
        <span class="chip chip-yellow">{!! $chipIcon['yellow'] !!} Perlu dicek</span>
        <span class="chip chip-red">{!! $chipIcon['red'] !!} Risiko tinggi</span>
      </div>
      <div class="map-tag">Petak 4,2 ha · Kebun sawit · Kampar</div>
    </div>
  </div>
</header>

<div class="stats">
  <div class="wrap">
    <div class="stat"><b class="num">4</b><span>lapisan risiko dicek per petak</span></div>
    <div class="stat"><b class="num">{{ number_format($stats['hotspots'], 0, ',', '.') }}</b><span>titik api Riau di database{{ $stats['hotspots_until'] ? ' (s.d. '.$stats['hotspots_until'].')' : '' }}</span></div>
    <div class="stat"><b class="num">±10 m</b><span>ketelitian hitung per piksel</span></div>
    <div class="stat"><b class="num">{{ $stats['rules_version'] }}</b><span>versi aturan label</span></div>
  </div>
</div>

<section id="masalah">
  <div class="wrap">
    <div class="head">
      <div class="eyebrow">Kenapa Petak</div>
      <h2>Pembeli kebun sering membeli tanpa tahu risikonya</h2>
      <p class="section-lead">Apakah lahannya masuk kawasan hutan? Tumpang tindih dengan klaim lain? Terdeforestasi setelah 2020? Iklan yang ada tidak menjawab satu pun.</p>
    </div>
    <div class="grid g3">
      <div class="card"><div class="big num">4,09 jt ha</div><h3 style="margin-top:12px">kebun sawit dikuasai kembali</h3><p>Satgas PKH menguasai kembali kebun di dalam kawasan hutan, termasuk kebun masyarakat yang dibeli dengan itikad baik.</p></div>
      <div class="card"><div class="big">1 titik</div><h3 style="margin-top:12px">itu saja yang ada di iklan</h3><p>OLX, Rumah123, dan grup Facebook hanya memuat titik lokasi, teks, dan foto. Batas lahan tidak pernah terlihat.</p></div>
      <div class="card"><div class="big">0</div><h3 style="margin-top:12px">data bidang tanah terbuka</h3><p>Karena itu kumpulan poligon dari pengguna menjadi aset data yang sulit ditiru: satu-satunya pasar lahan berbasis petak di Indonesia.</p></div>
    </div>
  </div>
</section>

<section class="alt">
  <div class="wrap">
    <div class="head">
      <div class="eyebrow">Produk</div>
      <h2>Dua modul, satu data poligon</h2>
    </div>
    <div class="grid g2">
      <div class="module">
        <div class="icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#1F6B4A" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M3 6.5 9 4l6 2.5L21 4v13.5L15 20l-6-2.5L3 20z"/><path d="M9 4v13.5M15 6.5V20"/></svg></div>
        <h3>Pasar Petak</h3>
        <p style="color:var(--muted);margin-top:8px">Iklan kebun berbentuk petak di peta satelit.</p>
        <ul>
          <li>Gambar batas di peta, rekam GPS keliling kebun, atau impor KML</li>
          <li>Filter kabupaten, luas, harga per ha, umur tanam, dan label risiko</li>
          <li>Link petak siap dibagikan ke WhatsApp, Facebook, dan Threads</li>
          <li>Hubungi penjual lewat WhatsApp: platform tidak ikut transaksi</li>
        </ul>
      </div>
      <div class="module">
        <div class="icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#1F6B4A" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.2 7.5 9.5 4.3-1.3 7.5-4.9 7.5-9.5V6z"/><path d="m8.8 12 2.3 2.3 4.3-4.6"/></svg></div>
        <h3>Cek Kebun</h3>
        <p style="color:var(--muted);margin-top:8px">Laporan risiko per petak, selesai dalam hitungan detik.</p>
        <ul>
          <li>Kawasan hutan per fungsi: konservasi, lindung, produksi</li>
          <li>Moratorium PIPPIB: hutan primer dan gambut</li>
          <li>Deforestasi resmi 2020–2025 dan titik api 5 tahun</li>
          <li>Label hijau, kuning, atau merah dengan alasan yang jelas</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<section id="cek-kebun">
  <div class="wrap">
    <div class="head">
      <div class="eyebrow">Cara kerja</div>
      <h2>Dari garis batas ke label risiko</h2>
      <p class="section-lead">Semua dihitung otomatis dari data resmi. Kalau satu sumber gagal diperiksa, petak tidak pernah diberi label hijau.</p>
    </div>
    <div class="steps">
      <div class="step"><h3>Gambar petak</h3><p style="color:var(--muted);font-size:15px;margin-top:6px">Poligon divalidasi di PostGIS: tidak boleh memotong diri sendiri, luas 60 m²–1.000 ha (kapling perumahan sampai kebun), di wilayah Riau.</p></div>
      <div class="step"><h3>Ambil peta resmi</h3><p style="color:var(--muted);font-size:15px;margin-top:6px">Peta Kemenhut di sekitar petak (plus buffer 600 m) diunduh pada resolusi ±10 m per piksel.</p></div>
      <div class="step"><h3>Hitung irisan</h3><p style="color:var(--muted);font-size:15px;margin-top:6px">Persentase petak di tiap fungsi kawasan, jarak ke batas terdekat, dan titik api dalam radius 1 km.</p></div>
      <div class="step"><h3>Beri label</h3><p style="color:var(--muted);font-size:15px;margin-top:6px">Aturan transparan menghasilkan satu label dan kalimat penjelasan, plus versi data yang dipakai.</p></div>
    </div>

    <div class="labels" role="table" aria-label="Aturan label risiko">
      <div class="row" role="row"><span role="cell"><span class="chip chip-red">{!! $chipIcon['red'] !!} Risiko tinggi</span></span><p role="cell">Lebih dari 5% petak masuk kawasan hutan, <b>atau</b> ≥ 1% masuk peta moratorium PIPPIB, <b>atau</b> lebih dari 5% terdeforestasi setelah 2020.</p></div>
      <div class="row" role="row"><span role="cell"><span class="chip chip-yellow">{!! $chipIcon['yellow'] !!} Perlu dicek</span></span><p role="cell">Irisan kawasan 0–5%, <b>atau</b> batas kawasan kurang dari 500 m, <b>atau</b> ada deforestasi kecil, <b>atau</b> ada titik api di dalam petak, <b>atau</b> ada sumber data yang gagal diperiksa.</p></div>
      <div class="row" role="row"><span role="cell"><span class="chip chip-green">{!! $chipIcon['green'] !!} Risiko rendah</span></span><p role="cell">Tidak memenuhi satu pun syarat di atas.</p></div>
      <div class="row" role="row"><span role="cell"><span class="chip chip-gray">{!! $chipIcon['gray'] !!} Belum dicek</span></span><p role="cell">Cek Kebun belum dijalankan untuk petak ini.</p></div>
    </div>

    <div class="note warn">
      <svg width="18" height="18" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M8 2.2 14.3 13H1.7z"/><path d="M8 6.5v3M8 11.3v.1"/></svg>
      <span><b>Hasil indikatif, bukan dokumen hukum.</b> Peta sumber berskala 1:250.000, sehingga batas bisa meleset ratusan meter. Pembeli tetap wajib mengecek ke BPN dan dinas kehutanan.</span>
    </div>
  </div>
</section>

<section class="alt" id="data">
  <div class="wrap">
    <div class="head">
      <div class="eyebrow">Sumber data</div>
      <h2>Data resmi terkini, versinya dicatat setiap cek</h2>
      <p class="section-lead">Layanan peta Kemenhut kini ada di Geoportal Planologi Kementerian Kehutanan. Karena server hanya membuka gambar peta, irisan dihitung per piksel dari warna resmi tiap fungsi kawasan.</p>
    </div>
    <div class="table-box">
      <table>
        <thead><tr><th>Lapisan</th><th>Sumber</th><th>Versi</th><th>Status</th></tr></thead>
        <tbody>
          @foreach ($sources as $s)
            <tr>
              <td><b>{{ $s['name'] }}</b><small>{{ $s['note'] }}</small></td>
              <td>{{ $s['source'] }}</td>
              <td class="mono">{{ $s['version'] }}</td>
              <td><span class="chip {{ $s['ok'] ? 'chip-green' : 'chip-gray' }}">{!! $s['ok'] ? $chipIcon['green'] : $chipIcon['gray'] !!} {{ $s['ok'] ? 'Aktif' : 'Belum' }}</span></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div class="note">
      <svg width="18" height="18" viewBox="0 0 16 16" fill="none" stroke="#6B7280" stroke-width="1.6" aria-hidden="true"><circle cx="8" cy="8" r="6.2"/><path d="M8 7.2v4M8 4.9v.1"/></svg>
      <span>Data deforestasi resmi Kemenhut sudah tersedia, jadi MVP tidak membutuhkan Whisp atau Google Earth Engine. Rincian metode: <a href="https://github.com/trymersi/petak/blob/main/docs/05-metodologi-cek-kebun.md">Metodologi Cek Kebun</a>.</span>
    </div>
  </div>
</section>

<section id="desain">
  <div class="wrap">
    <div class="head">
      <div class="eyebrow">Desain</div>
      <h2>Tenang dan tepercaya, seperti aplikasi peta</h2>
      <p class="section-lead">Satu sistem desain untuk web dan app: petak, label, dan kartu iklan terlihat sama di semua perangkat.</p>
    </div>
    <div class="grid g2">
      <figure class="shot"><div class="bar"><i></i><i></i><i></i></div><img src="/img/w01-beranda.webp" alt="Rancangan beranda web Petak" loading="lazy" width="1200" height="750"><figcaption>Beranda web</figcaption></figure>
      <figure class="shot"><div class="bar"><i></i><i></i><i></i></div><img src="/img/w10-hasil-cek-kebun.webp" alt="Rancangan halaman hasil Cek Kebun" loading="lazy" width="1200" height="750"><figcaption>Hasil Cek Kebun</figcaption></figure>
      <figure class="shot"><div class="bar"><i></i><i></i><i></i></div><img src="/img/w03-detail-petak.webp" alt="Rancangan halaman detail petak" loading="lazy" width="1200" height="750"><figcaption>Detail petak</figcaption></figure>
      <figure class="shot"><div class="bar"><i></i><i></i><i></i></div><img src="/img/w09-gambar-petak.webp" alt="Rancangan langkah menggambar petak di peta" loading="lazy" width="1200" height="750"><figcaption>Gambar petak di peta</figcaption></figure>
    </div>
    <div class="phones">
      <figure class="phone"><div class="frame"><img src="/img/m04-cari.webp" alt="Rancangan layar cari di app" loading="lazy" width="520" height="1125"></div><figcaption>App · Cari di peta</figcaption></figure>
      <figure class="phone"><div class="frame"><img src="/img/m08-rekam-berjalan.webp" alt="Rancangan layar rekam GPS keliling kebun" loading="lazy" width="520" height="1125"></div><figcaption>App · Rekam GPS keliling kebun</figcaption></figure>
      <figure class="phone"><div class="frame"><img src="/img/m06-detail-petak.webp" alt="Rancangan layar detail petak di app" loading="lazy" width="520" height="1125"></div><figcaption>App · Detail petak</figcaption></figure>
    </div>
  </div>
</section>

<section class="alt" id="roadmap">
  <div class="wrap">
    <div class="head">
      <div class="eyebrow">Roadmap</div>
      <h2>Progres pembangunan</h2>
      <p class="section-lead">Target pertama: 100 iklan petak di Riau dan 30 laporan berbayar dalam 3 bulan setelah rilis MVP.</p>
    </div>
    @php $done = collect($roadmap)->where('state', 'done')->count(); $pct = round($done / count($roadmap) * 100); @endphp
    <div style="display:flex;justify-content:space-between;font-size:14px;color:var(--muted)"><span>{{ $done }} dari {{ count($roadmap) }} tahap selesai</span><span class="num">{{ $pct }}%</span></div>
    <div class="bar-progress" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"><span style="width:{{ $pct }}%"></span></div>
    <div class="road">
      @foreach ($roadmap as $r)
        <div class="road-item">
          <span class="when">{{ $r['when'] }}</span>
          <div><b>{{ $r['title'] }}</b><p>{{ $r['desc'] }}</p></div>
          @if ($r['state'] === 'done')
            <span class="chip chip-green">{!! $check !!} Selesai</span>
          @elseif ($r['state'] === 'doing')
            <span class="chip chip-yellow">Dikerjakan</span>
          @else
            <span class="chip chip-gray">Berikutnya</span>
          @endif
        </div>
      @endforeach
    </div>
  </div>
</section>

<section id="developer">
  <div class="wrap">
    <div class="head">
      <div class="eyebrow">Untuk developer</div>
      <h2>API yang sudah bisa dipakai</h2>
      <p class="section-lead">REST JSON di bawah <code>{{ url('/api/v1') }}</code>, autentikasi token Sanctum, geometri dalam GeoJSON.</p>
    </div>
    <div class="grid g2" style="align-items:start">
      <div class="table-box">
        <table>
          <thead><tr><th>Endpoint</th><th>Fungsi</th></tr></thead>
          <tbody>
            <tr><td><span class="method m-post">POST</span> <code>/auth/otp</code></td><td>Kirim kode OTP ke nomor HP</td></tr>
            <tr><td><span class="method m-post">POST</span> <code>/auth/verify</code></td><td>Verifikasi kode, dapat token</td></tr>
            <tr><td><span class="method m-get">GET</span> <code>/me</code></td><td>Profil pengguna</td></tr>
            <tr><td><span class="method m-post">POST</span> <code>/parcels</code></td><td>Simpan petak, hitung luas &amp; keliling</td></tr>
            <tr><td><span class="method m-get">GET</span> <code>/parcels</code></td><td>Daftar petak saya</td></tr>
            <tr><td><span class="method m-del">DELETE</span> <code>/parcels/{id}</code></td><td>Hapus petak</td></tr>
            <tr><td><span class="method m-post">POST</span> <code>/parcels/{id}/checks</code></td><td>Antrekan Cek Kebun</td></tr>
            <tr><td><span class="method m-get">GET</span> <code>/checks/{id}</code></td><td>Label, temuan per lapisan, versi data</td></tr>
          </tbody>
        </table>
      </div>
<pre><span class="c"># Contoh hasil GET /checks/{id}</span>
{
  "status": "done",
  "label": "red",
  "headline": "100% petak masuk kawasan hutan.",
  "findings": [
    { "layer": "kawasan_hutan", "result": "overlap",
      "overlap_pct": 100,
      "detail": { "classes_pct": { "konservasi": 100 } } },
    { "layer": "pippib", "result": "overlap", "overlap_pct": 100 },
    { "layer": "deforestasi", "result": "clear" },
    { "layer": "titik_api", "result": "near",
      "detail": { "inside": 0, "within_radius": 8 } }
  ],
  "rules_version": "{{ $stats['rules_version'] }}"
}
<span class="c"># Petak uji: 123 ha di Taman Nasional Tesso Nilo</span></pre>
    </div>
  </div>
</section>

<section class="alt">
  <div class="wrap" style="display:grid;grid-template-columns:1fr 2fr;gap:48px" id="faq">
    <div><div class="eyebrow">FAQ</div><h2>Pertanyaan yang sering ditanyakan</h2></div>
    <div>
      <details open><summary>Apakah label hijau berarti lahan aman dibeli?</summary><p>Belum tentu. Label adalah hasil indikatif dari peta publik berskala 1:250.000, bukan dokumen hukum. Tetap cek surat tanah, bidang di BPN, dan kunjungi lokasinya.</p></details>
      <details><summary>Dari mana datanya?</summary><p>Kawasan hutan, PIPPIB, dan deforestasi dari Geoportal Planologi Kementerian Kehutanan. Titik api dari arsip NASA FIRMS (satelit VIIRS). Versi setiap lapisan dicatat di setiap hasil cek.</p></details>
      <details><summary>Apakah Petak ikut menjadi perantara transaksi?</summary><p>Tidak. Petak hanya menampilkan informasi dan menghubungkan pembeli dengan penjual lewat WhatsApp. Tidak ada escrow, komisi, atau chat internal.</p></details>
      <details><summary>Bisakah mengecek lahan yang belum diiklankan?</summary><p>Bisa. Pembeli atau notaris dapat menggambar petak yang ditawarkan kepadanya di luar platform, lalu menjalankan Cek Kebun untuk petak itu.</p></details>
      <details><summary>Kapan bisa dipakai umum?</summary><p>MVP direncanakan untuk wilayah Riau lebih dulu. Cek Kebun, pemasangan iklan, dan <a href="/cari">peta pencarian</a> sudah bisa dicoba. Login WhatsApp sungguhan dan pembayaran menyusul.</p></details>
    </div>
  </div>
</section>

<footer>
  <div class="wrap">
    <div>
      <b style="font-size:16px">Petak</b>
      <p style="margin-top:10px;max-width:28em">Pasar kebun dan lahan berbasis petak, dengan cek risiko otomatis. Bukan perantara transaksi.</p>
    </div>
    <div><b>Dokumen</b>
      <ul>
        <li><a href="https://github.com/trymersi/petak/blob/main/docs/01-ringkasan-arsitektur.md">Ringkasan &amp; arsitektur</a></li>
        <li><a href="https://github.com/trymersi/petak/blob/main/docs/05-metodologi-cek-kebun.md">Metodologi Cek Kebun</a></li>
        <li><a href="https://github.com/trymersi/petak/blob/main/docs/04-spesifikasi-produksi.md">Spesifikasi produksi</a></li>
      </ul>
    </div>
    <div><b>Proyek</b>
      <ul>
        <li><a href="https://github.com/trymersi/petak">Kode di GitHub</a></li>
        <li><a href="#roadmap">Roadmap</a></li>
        <li><a href="#developer">API</a></li>
      </ul>
    </div>
    <div class="copy">Petak (nama kerja) · Dirancang Desember 2026 oleh Try Mersianto · Semua label risiko bersifat indikatif dan bukan dokumen hukum.</div>
  </div>
</footer>

</body>
</html>
