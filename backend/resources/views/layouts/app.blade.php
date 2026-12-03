<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Petak') · Petak</title>
<meta name="theme-color" content="#1F6B4A">
@stack('meta')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
@if (! empty($map))<link rel="stylesheet" href="/vendor/maplibre-gl.css">@endif
<style>
  :root{
    --primary:#1F6B4A;--primary-dark:#17543A;--primary-soft:#E7F1EC;
    --text:#111827;--muted:#6B7280;--line:#E5E7EB;--bg:#F3F4F6;--soft:#F9FAFB;
    --green-bg:#DCFCE7;--green-tx:#15803D;--yellow-bg:#FEF9C3;--yellow-tx:#854D0E;
    --red-bg:#FEE2E2;--red-tx:#B91C1C;--gray-tx:#4B5563;--r:8px;
  }
  *{box-sizing:border-box;margin:0;padding:0}
  html,body{height:100%}
  body{font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--text);background:#fff;font-size:15px;line-height:1.5;-webkit-font-smoothing:antialiased}
  a{color:var(--primary)}
  button{font:inherit;cursor:pointer}
  img{max-width:100%;display:block}
  [hidden]{display:none!important}
  .num{font-variant-numeric:tabular-nums}
  .muted{color:var(--muted)}
  :focus-visible{outline:3px solid #86EFAC;outline-offset:2px}

  .top{height:60px;border-bottom:1px solid var(--line);display:flex;align-items:center;gap:26px;padding:0 24px;background:#fff;position:sticky;top:0;z-index:20}
  .brand{display:flex;align-items:center;gap:9px;font-weight:700;font-size:17px;color:var(--text);text-decoration:none}
  .top nav{display:flex;gap:20px;font-size:14.5px}
  .top nav a{color:var(--muted);text-decoration:none}
  .top nav a.on,.top nav a:hover{color:var(--text)}
  .top nav a.on{font-weight:600}
  .spacer{flex:1}
  .show-sm{display:none}
  @media (max-width:760px){.hide-sm{display:none}.show-sm{display:inline}}
  .who{display:flex;align-items:center;gap:8px;font-size:14px;color:var(--muted)}

  .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:44px;padding:0 18px;border-radius:var(--r);font-weight:600;border:1px solid transparent;text-decoration:none;font-size:15px;white-space:nowrap}
  .btn-primary{background:var(--primary);color:#fff}.btn-primary:hover{background:var(--primary-dark)}
  .btn-primary:disabled{background:#9CA3AF;cursor:not-allowed}
  .btn-secondary{background:#fff;color:var(--text);border-color:#D1D5DB}.btn-secondary:hover{border-color:var(--text)}
  .btn-ghost{background:none;color:var(--primary);padding:0 8px;min-height:36px}
  .btn-danger{background:#fff;color:var(--red-tx);border-color:#D1D5DB}
  .btn-wa{background:#25D366;color:#0B3B1F}.btn-wa:hover{background:#1EBE5A}
  .btn-sm{min-height:36px;padding:0 12px;font-size:14px}
  .btn-block{width:100%}

  .chip{display:inline-flex;align-items:center;gap:5px;border-radius:999px;padding:3px 10px;font-size:12.5px;font-weight:600;white-space:nowrap}
  .chip svg{width:13px;height:13px;flex:none}
  .chip-green{background:var(--green-bg);color:var(--green-tx)}.chip-yellow{background:var(--yellow-bg);color:var(--yellow-tx)}
  .chip-red{background:var(--red-bg);color:var(--red-tx)}.chip-gray{background:var(--bg);color:var(--gray-tx)}
  .chip-line{background:#fff;color:var(--gray-tx);border:1px solid #D1D5DB}
  .chip-line.gps{color:var(--primary);border-color:var(--primary)}
  .chip-solid{background:var(--primary);color:#fff}

  .card{background:#fff;border:1px solid var(--line);border-radius:12px}
  .field{display:grid;gap:6px}
  .field label{font-size:14px;font-weight:500}
  .field small{color:var(--muted);font-size:12.5px}
  input[type=text],input[type=tel],input[type=number],select,textarea{min-height:44px;border:1px solid #D1D5DB;border-radius:var(--r);padding:0 12px;font:inherit;width:100%;background:#fff;color:var(--text)}
  textarea{padding:10px 12px;min-height:110px;resize:vertical}
  input:focus,select:focus,textarea:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px #D1FAE5}
  .err{background:var(--red-bg);color:var(--red-tx);border-radius:var(--r);padding:10px 14px;font-size:14px}
  .ok{background:var(--green-bg);color:var(--green-tx);border-radius:var(--r);padding:10px 14px;font-size:14px}
  .note{display:flex;gap:10px;align-items:flex-start;background:var(--bg);border-radius:var(--r);padding:12px 14px;font-size:13.5px;color:#374151}

  dialog{border:0;border-radius:14px;padding:0;width:min(420px,calc(100% - 32px));margin:auto;box-shadow:0 30px 80px -20px rgba(0,0,0,.45)}
  dialog::backdrop{background:rgba(17,24,39,.5)}
  .modal{padding:26px;display:grid;gap:14px}
  .modal h2{font-size:20px}
  .modal p{color:var(--muted);font-size:14.5px}

  /* Kartu iklan */
  .lcard{display:block;border:1px solid var(--line);border-radius:12px;overflow:hidden;background:#fff;color:var(--text);text-decoration:none;transition:border-color .15s,box-shadow .15s}
  .lcard:hover,.lcard.hl{border-color:var(--primary);box-shadow:0 0 0 1px var(--primary)}
  .lthumb{position:relative;aspect-ratio:16/9;background:#3F5F3A;overflow:hidden}
  .lthumb>img,.lthumb>svg{width:100%;height:100%;object-fit:cover}
  .lthumb .chip{position:absolute;left:10px;top:10px}
  .lbody{padding:12px 14px 14px;display:grid;gap:2px}
  .lprice{font-size:19px;font-weight:700}
  .lmeta{font-size:13.5px;color:var(--muted)}
  .ltags{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}

  @media (max-width:760px){
    .top{gap:14px;padding:0 12px}
    .brand .bt{display:none}
    .top nav{gap:14px;font-size:14px}
    .who>span{display:none}
  }
  @yield('style')
</style>
</head>
<body>
<header class="top">
  <a class="brand" href="/" aria-label="Petak, beranda">
    <svg width="26" height="26" viewBox="0 0 28 28" aria-hidden="true"><rect width="28" height="28" rx="7" fill="#1F6B4A"/><path d="M7.5 9.5 18 6.8l3 9.6-9.8 4.8z" fill="none" stroke="#fff" stroke-width="2" stroke-linejoin="round"/></svg>
    <span class="bt">Petak</span>
  </a>
  <nav aria-label="Navigasi utama">
    <a href="/cari" @class(['on' => request()->is('cari', 'petak/*')])>Cari<span class="hide-sm"> lahan</span></a>
    <a href="/cek" @class(['on' => request()->is('cek')])>Cek Lokasi</a>
    <a href="/akun" @class(['on' => request()->is('akun*')])><span class="hide-sm">Petak saya</span><span class="show-sm">Akun</span></a>
  </nav>
  <span class="spacer"></span>
  <span class="who" id="who"></span>
</header>

@yield('body')

<dialog id="login" aria-labelledby="login-title">
  <form class="modal" id="login-phone">
    <h2 id="login-title">Masuk ke Petak</h2>
    <p id="login-why">Kami kirim kode 6 digit ke WhatsApp Anda. Tanpa kata sandi.</p>
    <div class="field"><label for="phone">Nomor HP (WhatsApp)</label><input type="tel" id="phone" inputmode="tel" autocomplete="tel" placeholder="0812 3456 7890" required></div>
    <div class="err" id="login-err" hidden></div>
    <button class="btn btn-primary">Kirim kode</button>
    <button class="btn btn-ghost" type="button" data-close>Batal</button>
  </form>
  <form class="modal" id="login-code" hidden>
    <h2>Masukkan kode</h2>
    <p id="code-info">Kode dikirim ke nomor Anda, berlaku 5 menit.</p>
    <div class="field"><label for="code">Kode 6 digit</label><input type="text" id="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}" required></div>
    <div class="field"><label for="uname">Nama <span class="muted" style="font-weight:400">(opsional)</span></label><input type="text" id="uname" autocomplete="name" maxlength="120"></div>
    <div class="err" id="code-err" hidden></div>
    <button class="btn btn-primary">Masuk</button>
    <button class="btn btn-ghost" type="button" id="code-back">Ganti nomor</button>
  </form>
</dialog>

<script>window.PETAK = @json(['kemenhut' => rtrim(config('petak.kemenhut.base_url'), '/'), 'bbox' => config('petak.coverage_bbox')]);</script>
@if (! empty($map))
<script src="/vendor/maplibre-gl.js"></script>
@endif
<script src="/js/place-search.js?v={{ filemtime(public_path('js/place-search.js')) }}"></script>
<script src="/js/petak.js?v={{ filemtime(public_path('js/petak.js')) }}"></script>
@stack('scripts')
</body>
</html>
