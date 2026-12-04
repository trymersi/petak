@php
  $L = ['green' => ['Risiko rendah', '#15803D', '#DCFCE7'], 'yellow' => ['Perlu dicek', '#854D0E', '#FEF9C3'], 'red' => ['Risiko tinggi', '#B91C1C', '#FEE2E2']][$check->label] ?? ['Belum ada label', '#4B5563', '#F3F4F6'];
  $classNames = ['konservasi' => 'Konservasi', 'lindung' => 'Hutan lindung', 'produksi_tetap' => 'Hutan produksi tetap', 'produksi_terbatas' => 'Hutan produksi terbatas', 'produksi_konversi' => 'Hutan produksi konversi', 'apl' => 'APL', 'tubuh_air' => 'Tubuh air', 'tidak_terdefinisi' => 'Tidak terdefinisi', 'gambut' => 'Gambut', 'hutan_primer' => 'Hutan primer', 'rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi' => 'Tinggi'];
  $fmt = fn ($n, $d = 0) => number_format((float) $n, $d, ',', '.');
  $dist = fn ($m) => $m === null ? null : ($m >= 1000 ? $fmt($m / 1000, 1).' km' : $fmt($m).' m');
  $tz = 'Asia/Jakarta';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan Cek Lokasi {{ $check->id }}</title>
<style>
  @page { margin: 24px 34px 44px; }
  body { font-family: DejaVu Sans, sans-serif; color: #111827; font-size: 10.5px; line-height: 1.45; }
  h1 { font-size: 20px; margin: 0 0 2px; }
  .muted { color: #6B7280; }
  .brand { color: #1F6B4A; font-weight: bold; font-size: 13px; }
  .head td { vertical-align: bottom; }
  .banner { margin: 10px 0; padding: 10px 14px; border-radius: 6px; background: {{ $L[2] }}; color: {{ $L[1] }}; }
  .banner b { font-size: 15px; }
  .map { width: 100%; border-radius: 6px; margin-bottom: 4px; }
  table.t { width: 100%; border-collapse: collapse; margin-top: 6px; }
  table.t th { background: #F3F4F6; text-align: left; font-size: 9.5px; color: #4B5563; padding: 6px 7px; }
  table.t td { border-bottom: 1px solid #E5E7EB; padding: 5px 7px; vertical-align: top; }
  .chip { padding: 2px 7px; border-radius: 8px; font-size: 9.5px; font-weight: bold; }
  .c-green { background: #DCFCE7; color: #15803D; } .c-yellow { background: #FEF9C3; color: #854D0E; }
  .c-red { background: #FEE2E2; color: #B91C1C; } .c-gray { background: #F3F4F6; color: #4B5563; }
  h2 { font-size: 12.5px; margin: 9px 0 3px; }
  .box { background: #F3F4F6; border-radius: 6px; padding: 8px 12px; margin-top: 6px; font-size: 9px; }
  .foot { position: fixed; bottom: -32px; left: 0; right: 0; font-size: 8.5px; color: #9CA3AF; }
  .legend span { margin-right: 12px; }
</style>
</head>
<body>
<div class="foot">Petak · Laporan Cek Lokasi {{ $check->id }} · aturan {{ $check->rules_version }} · dibuat {{ now($tz)->format('d-m-Y H:i') }} WIB · Hasil indikatif, bukan dokumen hukum.</div>

<table class="head" width="100%"><tr>
  <td>
    <div class="brand">Petak · Laporan Cek Lokasi</div>
    <h1>{{ $parcel?->name ?: 'Petak '.$fmt(($parcel?->area_m2 ?? 0) / 10000, 2).' ha' }}</h1>
    <div class="muted">Luas {{ $fmt(($parcel?->area_m2 ?? 0) / 10000, 2) }} ha · keliling {{ $fmt($parcel?->perimeter_m ?? 0) }} m · diperiksa {{ $check->finished_at?->timezone($tz)->format('d-m-Y H:i') }} WIB</div>
  </td>
  <td align="right" class="muted">No. {{ strtoupper($check->id) }}</td>
</tr></table>

<div class="banner"><b>{{ $L[0] }}</b><br>{{ $check->headline }}</div>

<img class="map" src="{{ $map }}" alt="">
<div class="muted legend"><span>▭ Garis: petak yang diperiksa</span><span>■ Ungu/hijau/kuning: kawasan hutan (Kemenhut)</span><span>● Oranye: titik api 5 tahun, radius 1 km</span></div>

<h2>Hasil per lapisan</h2>
<table class="t">
  <tr><th width="24%">Lapisan</th><th width="20%">Hasil</th><th width="13%">Luas irisan</th><th width="13%">Jarak terdekat</th><th>Sumber dan versi data</th></tr>
  @foreach ($findings as $f)
    @php
      $d = $f->detail ?? [];
      if ($f->status !== 'ok') { [$c, $t] = ['gray', 'Tidak tersedia']; }
      elseif ($f->layer === 'konsesi' && $f->result === 'overlap') { $rp = $d['revoked_pct'] ?? 0; [$c, $t] = $rp > 0 ? [$rp > 5 ? 'red' : 'yellow', 'Izin dicabut '.$fmt($rp, 1).'%'] : ['yellow', 'Areal izin '.$fmt($f->overlap_pct, 1).'%']; }
      elseif ($f->layer === 'banjir') { $b = $d['classes_pct'] ?? []; [$c, $t] = empty($d['cells']) ? ['green', 'Di luar zona bahaya'] : (($b['tinggi'] ?? 0) >= 50 ? ['yellow', 'Tinggi '.$fmt($b['tinggi']).'%'] : (($b['tinggi'] ?? 0) > 0 ? ['gray', 'Sebagian tinggi'] : (($b['sedang'] ?? 0) > 0 ? ['gray', 'Sedang'] : ['green', 'Rendah']))); }
      elseif ($f->layer === 'titik_api') { [$c, $t] = ($d['inside'] ?? 0) > 0 ? ['yellow', $d['inside'].' titik di dalam petak'] : (($d['within_radius'] ?? 0) > 0 ? ['gray', $d['within_radius'].' titik dalam 1 km'] : ['green', 'Tidak ada']); }
      elseif ($f->result === 'overlap') { $red = ($f->layer === 'kawasan_hutan' && $f->overlap_pct > 5) || ($f->layer === 'pippib' && $f->overlap_pct >= 1) || ($f->layer === 'deforestasi' && $f->overlap_pct > 5); [$c, $t] = [$red ? 'red' : 'yellow', 'Beririsan '.$fmt($f->overlap_pct, 1).'%']; }
      elseif ($f->result === 'near' && $f->layer === 'kawasan_hutan') { [$c, $t] = ['yellow', 'Dekat batas']; }
      else { [$c, $t] = ['green', $f->layer === 'deforestasi' ? 'Tidak terdeteksi' : 'Tidak beririsan']; }
      $ver = $check->data_versions[$f->layer] ?? null;
      $ver = is_array($ver) ? implode(', ', array_keys($ver)) : $ver;
      $classes = collect($d['holders'] ?? [])->map(fn ($h) => $h['name'].($h['revoked'] ? ': izin dicabut' : ''))->implode(' · ') ?: collect($d['classes_pct'] ?? [])->filter(fn ($p) => $p > 0)->map(fn ($p, $k) => ($classNames[$k] ?? $k).' '.$fmt($p, 1).'%')->implode(' · ');
    @endphp
    <tr>
      <td><b>{{ ucfirst($names[$f->layer] ?? $f->layer) }}</b>@if ($classes)<br><span class="muted">{{ $classes }}</span>@endif</td>
      <td><span class="chip c-{{ $c }}">{{ $t }}</span></td>
      <td>{{ in_array($f->layer, ['titik_api', 'banjir']) || $f->status !== 'ok' ? '—' : $fmt(($f->overlap_m2 ?? 0) / 10000, 2).' ha' }}</td>
      <td>{{ $f->status !== 'ok' || $f->layer === 'banjir' ? '—' : ($dist($f->distance_m) ?? ($f->layer === 'titik_api' ? '> 1 km' : '> 500 m')) }}</td>
      <td>{{ ['titik_api' => 'NASA FIRMS (VIIRS S-NPP)', 'banjir' => 'BNPB InaRISK'][$f->layer] ?? 'Kemenhut, Geoportal Planologi' }}<br><span class="muted">{{ $ver }}</span></td>
    </tr>
  @endforeach
</table>

<h2>Cara membaca laporan ini</h2>
<table width="100%"><tr>
  <td width="33%" valign="top"><span class="chip c-red">Risiko tinggi</span><br>Lebih dari 5% petak di kawasan hutan, ≥ 1% di peta moratorium PIPPIB, > 5% terdeforestasi setelah 2020, atau > 5% di konsesi yang izinnya dicabut.</td>
  <td width="33%" valign="top"><span class="chip c-yellow">Perlu dicek</span><br>Irisan kecil, batas kawasan kurang dari 500 m, di areal izin PBPH, ≥ 50% di zona bahaya banjir tinggi, ada titik api di dalam petak, atau ada data yang gagal diperiksa.</td>
  <td width="33%" valign="top"><span class="chip c-green">Risiko rendah</span><br>Tidak ada satu pun syarat di atas pada data yang diperiksa.</td>
</tr></table>

<div class="box">
  <b>Penting:</b> laporan ini bersifat indikatif dan bukan dokumen hukum maupun pernyataan bahwa lahan "legal" atau "aman". Peta kawasan hutan dan PIPPIB berskala 1:250.000 sehingga batasnya bisa meleset ratusan meter. Sebelum bertransaksi, cocokkan batas dengan sertifikat dan bidang tanah di BPN, periksa status kawasan ke dinas kehutanan, dan kunjungi lokasi. Metodologi: github.com/trymersi/petak/blob/main/docs/05-metodologi-cek-kebun.md
</div>
</body>
</html>
