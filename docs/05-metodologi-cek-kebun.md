# Metodologi Cek Kebun

Cara backend menentukan label risiko sebuah petak. Versi aturan: **2026.1** (`config/petak.php`).

## Sumber data (diuji 3 Desember 2026)

Domain lama `geoportal.menlhk.go.id` dan `sigap.menlhk.go.id` sudah tidak ada (NXDOMAIN) sejak kementerian berganti nama.
Layanan peta resmi sekarang ada di **Geoportal Planologi Kementerian Kehutanan**:

`https://geoportal.planologi.kehutanan.go.id/server/rest/services`

| Lapisan | Layanan | Versi saat diuji |
| --- | --- | --- |
| Kawasan hutan 1:250.000 | `Peta_Interaktif_2026/KWSHUTAN_AR_250K` | `KWSHUTAN_AR_250K_JUNI2026_REV1` |
| PIPPIB (moratorium) | `Peta_Interaktif_2026/PIPPIB_AR_250K` | `PIPPIB_2026_II_AR_250K` |
| Deforestasi 2020–2021 | `Deforestasi/DEFORESTASI_2020_2021_AR_250K` | `DEFORESTASI_20202021` |
| Deforestasi 2021–2022 | `DEFORESTASI_2021_2022_AR_250K` | `DEFORESTASI_2022_AR_250K` |
| Deforestasi 2022–2023 | `Deforestasi/DEFORESTASI_2022_2023_AR_250K` | `DEFORESTASI_AR_250K` |
| Deforestasi 2023–2024 | `Peta_Interaktif_2026/DEFORESTASI_2023_2024_AR_250K` | sama |
| Deforestasi 2024–2025 | `Peta_Interaktif_2026/DEFORESTASI_2024_2025_AR_50K` | sama (skala 1:50.000) |
| Titik api | Arsip tahunan NASA FIRMS VIIRS S-NPP per negara (tanpa API key), diimpor ke tabel `hotspots` | — |

Versi setiap lapisan dicatat di `risk_checks.data_versions` untuk tiap pemeriksaan.

> Karena data deforestasi resmi Kemenhut tersedia, **Whisp/Google Earth Engine tidak dibutuhkan untuk MVP**.
> Pertanyaan biaya GEE di dokumen 01 bisa ditunda.

## Kenapa membaca gambar, bukan query vektor

Server menolak operasi `query` dan `identify` ("Requested operation is not supported"), padahal metadatanya
mencantumkan `Query`. Yang terbuka hanya `export` (gambar peta). Salinan vektor di Global Forest Watch sudah usang
(kawasan hutan 2017, moratorium 2020).

Jadi Cek Kebun:

1. Membuat kotak petak + buffer 600 m, resolusi ≤ 10 m/piksel (petak kecil lebih rapat, maksimal 1.500 piksel per sisi).
2. Meminta `export` setiap lapisan sebagai PNG transparan dengan `imageSR=4326`, sehingga piksel ↔ koordinat linear.
3. Memberi kelas tiap piksel dari warna isian renderer layanan (warna solid, tanpa garis tepi dan label):

   | Fungsi kawasan | Warna |
   | --- | --- |
   | Konservasi | `173,63,255` |
   | Hutan Lindung | `2,173,0` |
   | Hutan Produksi Tetap | `255,255,0` |
   | Hutan Produksi Terbatas | `138,242,0` |
   | Hutan Produksi Konversi | `255,94,255` |
   | APL (bukan kawasan) | `255,255,255` |

4. Menghitung piksel di dalam poligon (scanline genap-ganjil, lubang ikut benar) → persentase irisan.
5. Menghitung jarak terdekat dari batas petak ke piksel kawasan di luar petak → "dekat batas".

Gambar di-cache 30 hari. Satu pemeriksaan butuh ±7 permintaan dan selesai dalam beberapa detik.

**Batas metode:** ketelitian = ukuran piksel (±10 m) ditambah ketelitian peta sumber (1:250.000, bisa meleset ratusan meter).
Kalau Kemenhut mengganti warna renderer, kelas bisa salah terbaca: tes `RasterSamplerTest` dan uji harian di staging harus menangkapnya.

## Aturan label (2026.1)

| Label | Syarat |
| --- | --- |
| 🔴 Merah | Irisan kawasan hutan > 5%, **atau** irisan PIPPIB ≥ 1%, **atau** deforestasi setelah 2020 > 5% luas petak |
| 🟡 Kuning | Irisan kawasan 0–5%, **atau** batas kawasan < 500 m, **atau** irisan PIPPIB < 1%, **atau** deforestasi 0–5%, **atau** ada titik api di dalam petak (5 tahun), **atau** ada lapisan yang gagal diperiksa |
| 🟢 Hijau | Tidak ada satu pun syarat di atas |

Ambang PIPPIB 1% (bukan 0) menghindari label merah palsu dari piksel tepi anti-alias. Semua ambang masih harus
dikalibrasi dengan minimal 30 petak nyata sebelum rilis.

## Hasil uji langsung

| Petak uji | Hasil |
| --- | --- |
| 123 ha di Taman Nasional Tesso Nilo | 🔴 100% Kawasan Konservasi, 100% PIPPIB hutan primer |
| 59 ha di Pekanbaru | 100% APL, tanpa PIPPIB/deforestasi (🟢 setelah data titik api diimpor) |

## Areal konsesi (PBPH) dan izin yang dicabut (aturan 2026.2)

- Sumber: `Peta_Interaktif_2026/PBPH_AR_50K` (Kemenhut, 1:50.000). Layanan aslinya hanya menggambar garis batas, jadi Petak meminta gambar ekspor berisi warna lewat `dynamicLayers`: sekali untuk semua izin, sekali lagi khusus izin yang dicabut (`NAMOBJ LIKE '%…%'`).
- Nama perusahaan dan nomor SK diambil lewat operasi `identify` (atribut saja, tanpa geometri).
- Daftar izin yang dicabut ada di `config/petak.php` → `konsesi_dicabut`. Saat ini isinya PT Riau Andalan Pulp & Paper, SK Menhut No. 971/2026 tanggal 19 November 2026 (sekitar 338.536 ha).
- Label: lebih dari 5% petak di areal yang izinnya dicabut → merah; lebih dari 0% → kuning; di areal izin lain (izinnya masih berlaku) → kuning.

## Bahaya banjir (InaRISK BNPB)

- Sumber: `gis.bnpb.go.id/server/rest/services/inarisk/INDEKS_BAHAYA_BANJIR/ImageServer`, raster 100 m, nilai 0–1. Kelas: di bawah 0,333 rendah, di bawah 0,667 sedang, sisanya tinggi.
- Nilai semua sel di dalam petak diambil lewat `getSamples`. Untuk petak yang lebih kecil dari satu sel, dipakai nilai di titik tengahnya (`identify`).
- Ini lapisan informasi: label kuning hanya jika 50% atau lebih petak berada di kelas tinggi. Lapisan ini tidak pernah membuat label merah, dan kegagalan mengambil datanya tidak mengubah label.
