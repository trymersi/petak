<?php

use App\Http\Controllers\PageController;
use App\Models\RiskCheck;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Halaman keterangan proyek. Angka diambil dari database (cache 10 menit); kalau database mati, halaman tetap tampil.
Route::get('/', function () {
    $live = Cache::remember('home:live', 600, function () {
        try {
            $h = DB::selectOne('SELECT count(*) AS n, max(acquired_on) AS until FROM hotspots');
            $versions = RiskCheck::whereIn('status', ['done', 'partial'])->latest('finished_at')->value('data_versions') ?? [];

            return ['hotspots' => (int) $h->n, 'until' => $h->until, 'versions' => $versions];
        } catch (Throwable) {
            return ['hotspots' => 0, 'until' => null, 'versions' => []];
        }
    });

    $v = $live['versions'];
    $defor = is_array($v['deforestasi'] ?? null) ? implode(' … ', [array_key_first($v['deforestasi']), array_key_last($v['deforestasi'])]) : '2020-2021 … 2024-2025';

    return view('home', [
        'stats' => [
            'hotspots' => $live['hotspots'],
            'hotspots_until' => $live['until'] ? date('M Y', strtotime($live['until'])) : null,
            'rules_version' => config('petak.rules.version'),
        ],
        'sources' => [
            ['name' => 'Kawasan hutan', 'note' => 'Skala 1:250.000, per fungsi kawasan', 'source' => 'Kemenhut · Geoportal Planologi', 'version' => $v['kawasan_hutan'] ?? 'KWSHUTAN_AR_250K', 'ok' => true],
            ['name' => 'Moratorium (PIPPIB)', 'note' => 'Hutan primer dan gambut', 'source' => 'Kemenhut · Geoportal Planologi', 'version' => $v['pippib'] ?? 'PIPPIB_AR_250K', 'ok' => true],
            ['name' => 'Deforestasi', 'note' => 'Lima periode tahunan sejak 2020', 'source' => 'Kemenhut · Geoportal Planologi', 'version' => $defor, 'ok' => true],
            ['name' => 'Titik api', 'note' => 'Radius 1 km, 5 tahun terakhir', 'source' => 'NASA FIRMS · VIIRS S-NPP', 'version' => $v['titik_api'] ?? ($live['until'] ? 'sampai '.$live['until'] : '-'), 'ok' => $live['hotspots'] > 0],
            ['name' => 'Bidang tanah', 'note' => 'Hanya ditautkan, tidak diambil', 'source' => 'Bhumi ATR/BPN', 'version' => '-', 'ok' => false],
        ],
        'roadmap' => [
            ['when' => 'Minggu 1–2', 'title' => 'Akses data & fondasi', 'desc' => 'Uji layanan Kemenhut dan FIRMS, skema PostGIS, login OTP, Docker.', 'state' => 'done'],
            ['when' => 'Minggu 3–5', 'title' => 'Petak & Cek Lokasi', 'desc' => 'Validasi poligon, hitung luas, job Cek Lokasi, aturan label, tes otomatis.', 'state' => 'done'],
            ['when' => 'Minggu 3–5', 'title' => 'Web: gambar petak di peta', 'desc' => 'Peta satelit, gambar batas atau unggah KML, login OTP, hasil Cek Lokasi di browser.', 'state' => 'done'],
            ['when' => 'Minggu 6–8', 'title' => 'Iklan & peta pencarian', 'desc' => 'Pasang iklan dengan foto, cari di peta, halaman berbagi dengan pratinjau WhatsApp, PDF laporan.', 'state' => 'done'],
            ['when' => 'Minggu 9–10', 'title' => 'Moderasi & pembayaran', 'desc' => 'Antrean moderasi, laporan, petak tumpang tindih (selesai). Midtrans/Xendit menunggu akun merchant.', 'state' => 'doing'],
            ['when' => 'Minggu 11–12', 'title' => 'Uji ke penjual kebun', 'desc' => 'Uji langsung di Threads dan grup Facebook Riau.', 'state' => 'next'],
            ['when' => 'Bulan 4–6', 'title' => 'App Android & iOS', 'desc' => 'Rekam GPS keliling kebun dan kamera berlokasi (Flutter).', 'state' => 'next'],
        ],
    ]);
});

Route::view('/cek', 'cek');

Route::view('/cari', 'cari');
Route::get('/petak/{slug}', [PageController::class, 'listing']);
Route::get('/petak/{slug}/laporan.pdf', [PageController::class, 'publicPdf'])->middleware('throttle:20,1');
Route::get('/p/{code}', [PageController::class, 'share']);
Route::get('/og/{code}.jpg', [PageController::class, 'og'])->middleware('throttle:60,1');
Route::view('/akun', 'akun');
Route::get('/akun/iklan/baru', fn () => view('iklan-form', ['id' => null]));
Route::get('/akun/iklan/{id}', fn (string $id) => view('iklan-form', ['id' => $id]))->where('id', '[0-9a-z]{26}');
Route::view('/admin', 'admin');

// Sitemap: halaman tetap + semua iklan tayang (cache 1 jam).
Route::get('/sitemap.xml', function () {
    $xml = Cache::remember('sitemap', 3600, function () {
        $urls = collect(['/', '/cari', '/cek'])->map(fn ($p) => ['loc' => url($p), 'lastmod' => null]);
        App\Models\Listing::where('status', 'live')->latest('updated_at')->limit(5000)->get(['slug', 'updated_at'])
            ->each(fn ($l) => $urls->push(['loc' => url('/petak/'.$l->slug), 'lastmod' => $l->updated_at->toDateString()]));

        return '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
            .$urls->map(fn ($u) => '<url><loc>'.e($u['loc']).'</loc>'.($u['lastmod'] ? '<lastmod>'.$u['lastmod'].'</lastmod>' : '').'</url>')->implode('')
            .'</urlset>';
    });

    return response($xml, 200, ['Content-Type' => 'application/xml']);
});
