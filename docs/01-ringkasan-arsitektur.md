# Rancangan Sistem Cek Kebun dan Pasar Petak

Dec 3, 2026 · @Try Mersianto

Detail per halaman dan teknis: [Halaman Web](02-halaman-web.md) · [Layar Android & iOS](03-layar-android-ios.md) · [Spesifikasi Produksi](04-spesifikasi-produksi.md)

## Ringkasan

**Petak** (nama kerja) adalah platform jual beli kebun dan lahan yang menampilkan setiap iklan sebagai petak bergaris batas, lengkap dengan cek risiko otomatis. MVP mencakup Riau saja. Semuanya bisa dijalankan online tanpa tim lapangan.

**Masalah:** pembeli kebun membeli tanpa tahu apakah lahannya masuk kawasan hutan, tumpang tindih dengan klaim lain, atau terdeforestasi setelah 2020. Satgas PKH telah menguasai kembali 4,09 juta ha kebun sawit dalam kawasan hutan, termasuk kebun masyarakat. Iklan di OLX, Rumah123, dan grup Facebook hanya berupa titik lokasi, teks, dan foto.

**Produk, dua modul di atas satu data poligon:**

- **Pasar Petak:** iklan lahan berbentuk petak di peta, dengan filter khusus kebun.
- **Cek Kebun:** laporan risiko per petak (kawasan hutan, moratorium, deforestasi setelah 2020, titik api) berlabel merah, kuning, atau hijau.

**Posisi:** satu-satunya pasar lahan di Indonesia yang berbasis poligon dan cek risiko. Karena data bidang tanah tidak terbuka di Indonesia, kumpulan poligon dari pengguna menjadi aset data yang sulit ditiru. Tahap lanjut: Nota Sawit (transparansi timbangan TBS) dan data ketertelusuran EUDR di atas poligon yang sama.

## Pengguna dan alur utama

Ada empat peran. Semuanya memakai satu akun yang bisa berganti peran, kecuali admin.

| Peran | Kebutuhan utama | Yang dibayar |
| --- | --- | --- |
| Penjual (pemilik kebun) | Iklan cepat laku, terlihat terpercaya | Laporan Cek Kebun, iklan unggulan |
| Agen/calo | Banyak iklan, gampang dibagikan ke WA/FB | Paket agen bulanan |
| Pembeli | Cari lahan aman, bandingkan harga | Laporan Cek Kebun untuk petak di luar iklan |
| Admin | Moderasi, tangani laporan penipuan | — |

**Alur penjual (pasang iklan):**

1. Daftar dengan nomor WhatsApp (OTP).
2. Gambar petak: ketuk sudut di peta satelit, rekam jejak GPS keliling batas (app), atau impor KML/koordinat.
3. Sistem menghitung luas dan menjalankan Cek Kebun di belakang layar (1–3 menit).
4. Isi data kebun, harga, jenis surat, dan foto berlokasi.
5. Tinjau label risiko, lalu terbitkan. Iklan dengan label merah tetap boleh tayang, tapi labelnya wajib terlihat.
6. Bagikan link petak ke WhatsApp, Facebook, atau Threads.

**Alur pembeli (cari lahan):**

1. Buka peta, saring berdasarkan kabupaten, luas, harga per ha, umur tanam, dan label.
2. Klik petak untuk lihat detail, lapisan peta, dan ringkasan risiko.
3. Unduh laporan PDF lengkap (gratis untuk iklan yang laporannya sudah dibeli penjual).
4. Hubungi penjual lewat tombol WhatsApp. Transaksi terjadi di luar platform.

**Alur cek mandiri (tanpa iklan):** pembeli atau notaris menggambar petak yang ditawarkan kepadanya di luar platform, lalu membayar laporan Cek Kebun.

## Arsitektur sistem

Sistem dibangun sebagai satu monolit Laravel dengan PostGIS, karena dikerjakan satu orang dan sesuai keahlian yang sudah ada. Pemisahan layanan baru dipertimbangkan setelah ada traksi.

&#91;embedded content: arsitektur sistem · 6 komponen\]

Pengguna hanya berbicara dengan API. Pemeriksaan risiko yang lambat (query ke Kemenhut, FIRMS, dan Whisp) berjalan di antrean supaya halaman tidak menunggu.

| Lapisan | Pilihan | Alasan |
| --- | --- | --- |
| Backend | Laravel 11, Horizon, Sanctum | Sudah dikuasai, antrean bawaan |
| Database | PostgreSQL 16 + PostGIS 3 | Standar untuk data spasial, gratis |
| Peta web | MapLibre GL + plugin gambar poligon (Terra Draw) | Open-source, mendukung vector tile |
| App | Flutter + geolocator | Satu kode untuk Android dan iOS |
| Pengolahan GIS | PostGIS; GDAL/Python untuk tile raster (tahap 2) | Cukup untuk irisan dan buffer |
| PDF | Browsershot/Chromium | Laporan berisi peta dan tabel |
| Hosting | VPS Indonesia atau home server untuk tahap awal | Biaya rendah, latensi dekat |

## Modul dan fitur per tahap

MVP sengaja kecil: cukup untuk menguji apakah penjual mau memasang iklan petak dan pembeli mau membayar laporan.

| Modul | MVP (bulan 1–3) | Tahap 2 (bulan 4–6) | Tahap 3 (bulan 7–12) |
| --- | --- | --- | --- |
| Petak | Gambar di peta (web), hitung luas, impor KML | Rekam GPS keliling (app Flutter), indikator akurasi | Cocokkan dengan bidang Bhumi (manual oleh admin) |
| Cek Kebun | Kawasan hutan, PIPPIB, titik api, label 3 warna, PDF | Deforestasi setelah 2020 (Whisp/JRC), riwayat petak | Pemantauan berkala petak tersimpan, notifikasi perubahan |
| Pasar Petak | Iklan, peta pencarian, filter dasar, link berbagi dengan gambar petak | Filter umur tanam dan jarak ke pabrik, simpan pencarian | Alert WhatsApp, kalkulator balik modal |
| Kepercayaan | Label "digambar penjual", laporkan iklan | Foto terkunci lokasi, deteksi petak tumpang tindih, tingkat verifikasi | Verifikasi KTP penjual, profil agen terverifikasi |
| Akun | Login OTP WhatsApp, profil | Paket agen | Akses B2B (bank, notaris) lewat API |
| Pembayaran | Midtrans/Xendit untuk laporan | Paket langganan | Faktur B2B |
| Admin | Moderasi iklan, antrean laporan | Dasbor metrik | Alat pencocokan bidang |

**Sengaja tidak dibuat:** escrow, perantara transaksi, dan chat internal. Kontak lewat tombol WhatsApp supaya platform tetap berstatus pengiklan, bukan broker.

## Model data inti

Semua geometri disimpan di PostGIS dengan SRID 4326 (WGS84). Luas dihitung dengan `ST_Area(geom::geography)` supaya hasilnya dalam meter persegi.

| Tabel | Kolom penting | Catatan |
| --- | --- | --- |
| `users` | id, phone, name, role (seller/agent/buyer/admin), ktp\_verified\_at | Login OTP WhatsApp |
| `parcels` | id, owner\_id, geom (MultiPolygon), area\_m2, source (drawn/gps/kml/bhumi), gps\_track\_id, verification\_level, created\_at | Inti sistem; satu petak bisa punya banyak iklan dan laporan |
| `gps_tracks` | id, parcel\_id, geom (LineStringZM), accuracy\_avg\_m, device\_info, recorded\_at | Bukti rekaman di lokasi |
| `listings` | id, parcel\_id, seller\_id, price\_idr, price\_per\_ha, land\_doc\_type (SHM/SKGR/SKT/lainnya), crop, plant\_year, trees\_count, yield\_kg\_month, status, published\_at | Status: draft, live, sold, removed |
| `listing_photos` | id, listing\_id, url, lat, lng, inside\_parcel (bool), taken\_at | Foto ditolak kalau GPS di luar petak (tahap 2) |
| `risk_checks` | id, parcel\_id, status (queued/running/done/failed), label (red/yellow/green), summary\_json, data\_versions\_json, pdf\_url, created\_at | Satu baris per pemeriksaan; versi data dicatat |
| `risk_findings` | id, risk\_check\_id, layer (kawasan\_hutan/pippib/firms/whisp), result, overlap\_m2, distance\_m, detail\_json | Rincian per lapisan |
| `parcel_overlaps` | parcel\_a, parcel\_b, overlap\_m2, detected\_at | Deteksi iklan ganda atau sengketa |
| `layers_cache` | id, layer, geom, attrs\_json, fetched\_at, source\_url | Salinan sementara hasil query, bukan salinan penuh data pemerintah |
| `orders` | id, user\_id, item (report/featured/plan), amount\_idr, status, gateway\_ref | Pembayaran |
| `reports_abuse` | id, listing\_id, reporter\_id, reason, status | Laporan penipuan |

Indeks spasial GiST wajib di `parcels.geom` dan `layers_cache.geom`.

## Pipeline cek risiko

Setiap petak diperiksa terhadap empat lapisan data, lalu diberi satu label. Label bersifat indikatif dan bukan pendapat hukum.

| Lapisan | Sumber | Cara akses | Tahap |
| --- | --- | --- | --- |
| Kawasan hutan (skala 1:250.000) | Geoportal Kemenhut, layanan SIGAP Kawasan\_Hutan | Query ArcGIS REST per poligon, hasil di-cache | MVP |
| PIPPIB (hutan primer dan gambut) | Geoportal Kemenhut | Query ArcGIS REST, diperbarui tiap 6 bulan | MVP |
| Titik api | NASA FIRMS | API terbuka, 5 tahun terakhir | MVP |
| Deforestasi setelah 2020 | FAO Whisp (memakai JRC GFC2020, Hansen, dll.) | API/paket Python, butuh akun Google Earth Engine | Tahap 2 |
| Bidang tanah | Bhumi ATR/BPN | Link untuk dicek manual, tidak di-scrape | MVP |

**Alur pemeriksaan (antrean Laravel, satu job per petak):**

1. Validasi poligon: harus tertutup, tidak memotong dirinya sendiri, luas 60 m²–1.000 ha, berada di Riau (MVP).
2. Buat buffer 500 m di sekitar petak untuk mendeteksi kedekatan dengan batas.
3. Query kawasan hutan dan PIPPIB dengan bounding box buffer. Simpan hasil ke `layers_cache` selama 30 hari.
4. Hitung di PostGIS: luas irisan petak dengan tiap fungsi kawasan dan jarak terdekat ke batas.
5. Ambil titik api FIRMS dalam radius 1 km, 5 tahun terakhir.
6. Tahap 2: kirim poligon ke Whisp, simpan kolom risiko kelapa sawit.
7. Tentukan label, simpan `risk_checks` beserta versi data, buat PDF.
8. Kalau satu sumber gagal: tandai lapisan itu "tidak tersedia", jangan beri label hijau.

**Aturan label:**

- **Merah:** irisan dengan kawasan hutan konservasi, lindung, atau produksi lebih dari 5% luas petak, atau masuk PIPPIB, atau Whisp memberi risiko tinggi.
- **Kuning:** irisan 0–5%, atau jarak ke batas kawasan kurang dari 500 m, atau ada titik api di dalam petak, atau ada lapisan yang gagal diperiksa.
- **Hijau:** tidak ada satu pun syarat di atas.

Ambang 5% dan 500 m adalah titik awal. Keduanya perlu dikalibrasi dengan kasus nyata, karena skala 1:250.000 berarti batas bisa meleset ratusan meter.

## Endpoint API utama

REST JSON di bawah `/api/v1`, autentikasi Laravel Sanctum. Geometri dikirim dan diterima sebagai GeoJSON.

| Method | Endpoint | Fungsi |
| --- | --- | --- |
| POST | `/auth/otp` , `/auth/verify` | Kirim dan verifikasi OTP WhatsApp |
| POST | `/parcels` | Buat petak dari GeoJSON, KML, atau jejak GPS; balas luas dan validasi |
| GET | `/parcels/{id}` | Detail petak, tingkat verifikasi, riwayat |
| POST | `/parcels/{id}/checks` | Antrekan Cek Kebun (butuh order lunas atau kuota) |
| GET | `/checks/{id}` | Status dan hasil pemeriksaan, link PDF |
| POST | `/listings` | Buat iklan untuk petak milik pengguna |
| PATCH | `/listings/{id}` | Ubah harga, data kebun, status |
| POST | `/listings/{id}/photos` | Unggah foto, server membaca EXIF dan mengecek posisi |
| GET | `/map/listings?bbox=&filters=` | Petak iklan dalam area peta (GeoJSON, disederhanakan per zoom) |
| GET | `/map/tiles/{layer}/{z}/{x}/{y}.mvt` | Vector tile petak untuk peta skala besar (tahap 2) |
| GET | `/share/{slug}` | Halaman publik petak + gambar preview Open Graph |
| POST | `/orders` | Buat pembayaran laporan atau paket |
| POST | `/webhooks/payment` | Callback gateway pembayaran |
| POST | `/listings/{id}/report` | Laporkan iklan bermasalah |

Gambar preview untuk link berbagi dibuat server-side (petak di atas citra satelit) dan di-cache, karena inilah yang muncul di WhatsApp dan Facebook.

## Keamanan, privasi, dan hukum

Prinsipnya: platform hanya menampilkan informasi dan menghubungkan, tidak ikut transaksi, dan tidak pernah menyatakan lahan "legal" atau "aman".

**Anti-penipuan:**

- Tingkat verifikasi petak: digambar penjual → direkam GPS di lokasi → dicocokkan dengan bidang Bhumi atau surat ukur.
- Deteksi tumpang tindih: setiap petak baru dibandingkan dengan petak aktif (`ST_Intersects`). Irisan di atas 20% ditandai dan masuk antrean admin.
- Foto ditolak kalau koordinat EXIF berada di luar petak, atau tidak punya koordinat (tahap 2).
- Riwayat harga dan iklan per petak terlihat publik.
- Batas iklan per akun baru, dan tombol laporkan di setiap iklan.

**Privasi (mengacu UU Pelindungan Data Pribadi):**

- Nomor HP penjual tersembunyi sampai pembeli login.
- Nomor sertifikat dan NIK di foto dokumen diburamkan sebelum tayang. Dokumen asli tidak dipublikasikan.
- Jejak GPS mentah hanya terlihat oleh admin; publik hanya melihat poligon.

**Hukum dan data:**

- Setiap laporan memuat disclaimer: indikatif, berbasis data skala 1:250.000, wajib dicek ke BPN dan dinas kehutanan.
- Data Kemenhut dipakai lewat query layanan peta, dengan sumber dicantumkan. Izin unduh atau kerja sama resmi diajukan pada tahap 2.
- Bhumi hanya ditautkan, tidak di-scrape.
- Status izin perantara properti perlu dicek ke konsultan hukum sebelum ada fitur komisi.

## Model bisnis

Iklan gratis untuk mengisi peta; uang datang dari laporan risiko dan visibilitas. Semua harga di bawah adalah hipotesis awal yang harus diuji ke 20–30 penjual dan pembeli pertama.

| Produk | Pembayar | Harga awal (hipotesis) |
| --- | --- | --- |
| Iklan dasar | Penjual | Gratis, maksimal 3 iklan aktif |
| Laporan Cek Kebun per petak | Penjual atau pembeli | Rp149.000 (petak ≤ 25 ha), Rp299.000 (> 25 ha) |
| Iklan unggulan 30 hari | Penjual/agen | Rp99.000 |
| Paket agen bulanan | Agen | Rp299.000: 20 iklan aktif, 5 laporan, profil terverifikasi |
| Akses B2B/API | Bank, notaris, pabrik, koperasi | Per laporan atau kontrak tahunan, dinegosiasi (tahap 3) |

**Kenapa penjual mau bayar laporan:** iklan berlabel hijau dengan laporan terbuka memberi alasan bagi pembeli untuk percaya dan menawar lebih tinggi.

## Roadmap, biaya, dan metrik

Target pertama: 100 iklan petak di Riau dan 30 laporan berbayar dalam 3 bulan setelah rilis MVP. Angka itulah yang dibawa ke program inkubasi 2027.

**Urutan kerja MVP (sekitar 10–12 minggu, satu developer):**

1. Minggu 1–2: tes akses layanan Kemenhut dan FIRMS dari server, skema PostGIS, auth OTP.
2. Minggu 3–5: gambar petak di web, validasi, hitung luas, job Cek Kebun dan aturan label.
3. Minggu 6–8: iklan, peta pencarian, halaman berbagi dengan gambar preview, PDF laporan.
4. Minggu 9–10: pembayaran, panel admin, moderasi.
5. Minggu 11–12: uji ke penjual kebun di Threads dan grup Facebook Riau, perbaiki.

**Perkiraan biaya bulanan MVP (kasar, belum dicek ke penyedia):**

| Item | Perkiraan |
| --- | --- |
| VPS 4 vCPU / 8 GB untuk Laravel + PostGIS (atau home server untuk tahap awal) | Rp300.000–600.000 |
| Tile citra satelit (MapTiler/Mapbox, tier gratis dulu) | Rp0–500.000 |
| OTP WhatsApp | Rp100.000–300.000, tergantung volume |
| Domain, penyimpanan foto (S3-compatible) | Rp100.000–200.000 |
| Google Earth Engine untuk Whisp (tahap 2) | Perlu dicek: gratis untuk riset, berbayar untuk komersial |

**Metrik yang dipantau:**

- Iklan petak baru per minggu, dan persentase yang direkam GPS.
- Persentase iklan yang membeli laporan.
- Laporan berbayar per bulan dan pendapatan per bulan.
- Klik tombol WhatsApp per iklan (proksi minat pembeli).
- Link berbagi yang dibuka dari luar platform (proksi penyebaran).

## Risiko dan pertanyaan terbuka

Risiko terbesar adalah akses data Kemenhut: layanan petanya tidak merespons saat diuji pada 3 Desember 2026.

| Risiko | Dampak | Mitigasi |
| --- | --- | --- |
| Layanan peta Kemenhut sering mati atau dibatasi | Cek Kebun tidak jalan | Cache hasil query; label kuning "lapisan tidak tersedia"; ajukan izin data resmi |
| Skala 1:250.000 terlalu kasar | Label salah, pengguna kecewa atau menuntut | Zona kuning di dekat batas; disclaimer tegas; kalibrasi dengan kasus nyata |
| Penjual tidak mau repot menggambar petak | Peta sepi | Menggambar di peta harus selesai di bawah 2 menit; tawarkan bantuan gambar lewat chat |
| Penipu memakai platform untuk terlihat sah | Reputasi rusak | Tingkat verifikasi terlihat jelas, deteksi tumpang tindih, moderasi |
| Biaya komersial Google Earth Engine | Margin laporan tergerus | Hitung biaya per laporan sebelum tahap 2; alternatif: proses tile JRC/Hansen sendiri |
| Butuh orang lapangan untuk verifikasi | Bertentangan dengan model online | Mitra surveyor lokal berbayar per kunjungan, dipesan lewat platform (tahap 3) |

**Pertanyaan yang harus dijawab sebelum membangun:**

- [ ] Apakah layanan Kemenhut bisa di-query dari server di Indonesia (tes dari home server)?
- [ ] Berapa biaya Google Earth Engine untuk pemakaian komersial skala kecil?
- [ ] Apakah 10 penjual kebun di Threads/FB mau menggambar petaknya kalau dibantu?
- [ ] Berapa harga laporan yang mau dibayar pembeli (uji Rp99.000 vs Rp149.000 vs Rp299.000)?
- [ ] Apakah sudah ada pesaing lokal yang memakai poligon? (belum dicek tuntas)
- [ ] Apakah model iklan tanpa komisi bebas dari kewajiban izin perantara properti?
