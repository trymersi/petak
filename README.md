<div align="center">

# 🌴 Petak

**Pasar lahan berbasis petak, dengan cek risiko otomatis.**

Setiap iklan tampil sebagai petak bergaris batas di peta satelit, lengkap dengan
label risiko 🟢 🟡 🔴: kawasan hutan, moratorium, deforestasi, dan titik api.

![Status](https://img.shields.io/badge/status-MVP-yellow)
[![Demo](https://img.shields.io/badge/coba-trymersianto.id%2Fcek-1F6B4A)](https://trymersianto.id/cek)
![Wilayah](https://img.shields.io/badge/MVP-Riau-1F6B4A)
![Backend](https://img.shields.io/badge/Laravel_11-PostGIS-FF2D20?logo=laravel&logoColor=white)
![App](https://img.shields.io/badge/Flutter-Android_%7C_iOS-02569B?logo=flutter&logoColor=white)

<img src="desain/web/w01-beranda.png" alt="Beranda Petak" width="820">

</div>

---

## 📑 Daftar isi

- [Kenapa Petak?](#-kenapa-petak)
- [Dua modul, satu data poligon](#-dua-modul-satu-data-poligon)
- [Cara kerja](#-cara-kerja)
- [Aturan label risiko](#-aturan-label-risiko)
- [Arsitektur & teknologi](#️-arsitektur--teknologi)
- [Galeri desain](#-galeri-desain)
- [Roadmap](#️-roadmap)
- [Model bisnis](#-model-bisnis)
- [Menjalankan backend](#-menjalankan-backend)
- [Struktur repo](#-struktur-repo)
- [Dokumen lengkap](#-dokumen-lengkap)
- [Pertanyaan terbuka](#-pertanyaan-terbuka)

---

## 🤔 Kenapa Petak?

> Pembeli lahan sering membeli tanpa tahu apakah lahannya masuk **kawasan hutan**,
> **tumpang tindih** dengan klaim lain, atau **terdeforestasi** setelah 2020.

- Satgas PKH telah menguasai kembali **4,09 juta ha** kebun sawit di kawasan hutan, termasuk kebun masyarakat.
- Iklan di OLX, Rumah123, dan grup Facebook hanya berisi **titik lokasi, teks, dan foto**, tanpa batas lahan.
- Data bidang tanah di Indonesia tidak terbuka, jadi **kumpulan poligon dari pengguna** menjadi aset data yang sulit ditiru.

**Posisi:** satu-satunya pasar lahan di Indonesia yang berbasis poligon dan cek risiko. Semuanya berjalan online tanpa tim lapangan.

---

## 🧩 Dua modul, satu data poligon

<table>
<tr>
<td width="50%" valign="top">

### 🗺️ Pasar Petak
Iklan lahan berbentuk **petak di peta**, dengan filter khusus kebun:
kabupaten, luas, harga per ha, umur tanam, dan label risiko.
Kontak penjual lewat tombol **WhatsApp**.

</td>
<td width="50%" valign="top">

### 🔍 Cek Lokasi
**Laporan risiko per petak** dalam PDF: kawasan hutan, PIPPIB,
deforestasi setelah 2020, dan titik api. Hasilnya diberi label
**merah / kuning / hijau**.

</td>
</tr>
</table>

**Tahap lanjut:** *Nota Sawit* (transparansi timbangan TBS) dan data ketertelusuran **EUDR** di atas poligon yang sama.

---

## ⚙️ Cara kerja

### Peran pengguna

| Peran | Kebutuhan utama | Yang dibayar |
| --- | --- | --- |
| 🧑‍🌾 **Penjual** (pemilik kebun) | Iklan cepat laku, terlihat tepercaya | Laporan Cek Lokasi, iklan unggulan |
| 🤝 **Agen/calo** | Banyak iklan, gampang dibagikan ke WA/FB | Paket agen bulanan |
| 🔎 **Pembeli** | Cari lahan aman, bandingkan harga | Laporan untuk petak di luar iklan |
| 🛡️ **Admin** | Moderasi, tangani laporan penipuan | — |

### Alur penjual

```mermaid
flowchart LR
    A[📱 Daftar<br/>OTP WhatsApp] --> B[✏️ Gambar petak<br/>peta · GPS · KML]
    B --> C[⏳ Cek Lokasi<br/>otomatis 1–3 menit]
    C --> D[📝 Isi data kebun,<br/>harga, surat, foto]
    D --> E[🏷️ Tinjau label<br/>& terbitkan]
    E --> F[🔗 Bagikan ke<br/>WA · FB · Threads]
```

### Alur pembeli

```mermaid
flowchart LR
    A[🗺️ Buka peta<br/>& saring] --> B[👆 Klik petak<br/>lihat detail & risiko]
    B --> C[📄 Unduh laporan<br/>PDF]
    C --> D[💬 Hubungi penjual<br/>via WhatsApp]
```

> **Cek mandiri:** pembeli atau notaris juga bisa menggambar petak yang ditawarkan di luar platform, lalu membeli laporan Cek Lokasi-nya.

> [!NOTE]
> **Sengaja tidak dibuat:** escrow, perantara transaksi, dan chat internal.
> Platform tetap berstatus **pengiklan, bukan broker**.

---

## 🚦 Aturan label risiko

Setiap petak diperiksa terhadap empat lapisan data, lalu diberi satu label.

| Label | Arti | Syarat |
| --- | --- | --- |
| 🔴 **Risiko tinggi** | Hampir pasti bermasalah | Irisan dengan kawasan hutan > 5% luas petak, **atau** masuk PIPPIB (≥ 1%), **atau** deforestasi setelah 2020 > 5% |
| 🟡 **Perlu dicek** | Ada indikasi, cek lebih lanjut | Irisan 0–5%, **atau** jarak ke batas kawasan < 500 m, **atau** deforestasi 0–5%, **atau** ada titik api di dalam petak, **atau** ada lapisan yang gagal diperiksa |
| 🟢 **Risiko rendah** | Tidak ada temuan | Tidak memenuhi satu pun syarat di atas |
| ⚪ **Belum dicek** | — | Cek Lokasi belum dijalankan |

**Sumber data:**

| Lapisan | Sumber | Status |
| --- | --- | --- |
| Kawasan hutan (1:250.000, Juni 2026) | Geoportal Planologi Kemenhut | ✅ jalan |
| PIPPIB (hutan primer & gambut, 2026 II) | Geoportal Planologi Kemenhut | ✅ jalan |
| Deforestasi 2020–2025 | Geoportal Planologi Kemenhut (data resmi) | ✅ jalan, menggantikan Whisp |
| Titik api, 5 tahun terakhir | Arsip NASA FIRMS VIIRS | ✅ jalan (impor ke PostGIS) |
| Bidang tanah | Bhumi ATR/BPN (hanya ditautkan) | belum |

Cara kerjanya (layanan Kemenhut hanya membuka gambar peta, jadi irisan dihitung per piksel) ada di
[Metodologi Cek Lokasi](docs/05-metodologi-cek-kebun.md).

> [!WARNING]
> Label bersifat **indikatif, bukan pendapat hukum**. Data berskala 1:250.000, jadi
> batas bisa meleset ratusan meter. Pembeli tetap wajib mengecek ke BPN dan dinas kehutanan.
> Ambang 5% dan 500 m masih perlu dikalibrasi dengan kasus nyata.

---

## 🏗️ Arsitektur & teknologi

Satu **monolit Laravel + PostGIS**, karena dikerjakan satu orang. Pemeriksaan risiko yang lambat berjalan di **antrean**, jadi halaman tidak perlu menunggu.

```mermaid
flowchart LR
    W[🌐 Web<br/>MapLibre GL] --> API
    M[📱 App Flutter<br/>Android · iOS] --> API
    API[⚙️ Laravel API<br/>Sanctum] --> DB[(🐘 PostgreSQL<br/>+ PostGIS)]
    API --> Q[📬 Horizon<br/>antrean]
    Q --> EXT[🛰️ Kemenhut · FIRMS<br/>· Whisp]
    Q --> PDF[📄 Chromium<br/>PDF & preview]
    Q --> DB
```

| Lapisan | Pilihan |
| --- | --- |
| Backend | Laravel 11, Horizon, Sanctum, PHP 8.3 |
| Database | PostgreSQL 16 + PostGIS 3.4 (SRID 4326, ID ULID) |
| Peta web | MapLibre GL + Terra Draw |
| App | Flutter 3.x, Riverpod, `maplibre_gl`, drift (SQLite) |
| PDF & preview | Browsershot / Chromium headless |
| Infrastruktur | Docker Compose: nginx, app, worker, scheduler, redis, postgres, renderer |
| Pihak ketiga | Midtrans/Xendit, OTP WhatsApp, FCM, Sentry, S3-compatible, Cloudflare |
| CI/CD | GitHub Actions → staging otomatis; tag `vX.Y.Z` → produksi; Fastlane untuk app |

Rincian skema database, kontrak API, keamanan, dan observability ada di [Spesifikasi Produksi](docs/04-spesifikasi-produksi.md).

---

## 🎨 Galeri desain

Arah visual: **tenang dan tepercaya seperti aplikasi peta**, bukan ramai seperti marketplace.

| Token | Nilai |
| --- | --- |
| Primer | ![#1F6B4A](https://img.shields.io/badge/-%231F6B4A-1F6B4A) hijau daun tua |
| Label | ![](https://img.shields.io/badge/-Risiko_rendah-16A34A) ![](https://img.shields.io/badge/-Perlu_dicek-CA8A04) ![](https://img.shields.io/badge/-Risiko_tinggi-DC2626) ![](https://img.shields.io/badge/-Belum_dicek-6B7280) |
| Font | Inter (web), font sistem (app); angka tabular untuk harga & luas |
| Spasi & sudut | Kelipatan 4 px · kartu 8 px · chip 999 px |

<details open>
<summary><b>🧱 Sistem desain & komponen inti</b></summary>
<br>
<img src="desain/web/sistem-desain.png" alt="Sistem desain" width="100%">
</details>

<details>
<summary><b>🌐 Web: peta pencarian, detail petak, gambar petak, hasil Cek Lokasi</b></summary>
<br>

**W2 · Peta pencarian (desktop)**
<img src="desain/web/w02-cari-desktop.png" alt="Peta pencarian desktop" width="100%">

**W3 · Detail petak**
<img src="desain/web/w03-detail-petak.png" alt="Detail petak" width="100%">

**W9 · Gambar petak (langkah 2)**
<img src="desain/web/w09-gambar-petak.png" alt="Gambar petak" width="100%">

**W10 · Hasil Cek Lokasi**
<img src="desain/web/w10-hasil-cek-kebun.png" alt="Hasil Cek Lokasi" width="100%">

**W2 · Peta pencarian (mobile browser)**
<br>
<img src="desain/web/w02-cari-mobile.png" alt="Peta pencarian mobile" width="320">

</details>

<details>
<summary><b>📱 Android & iOS</b></summary>
<br>

| Onboarding | Cari | Detail petak |
| :---: | :---: | :---: |
| <img src="desain/mobile/m02-onboarding.png" width="230"> | <img src="desain/mobile/m04-cari.png" width="230"> | <img src="desain/mobile/m06-detail-petak.png" width="230"> |
| **Pilih cara membuat petak** | **Rekam GPS: persiapan** | **Rekam GPS: berjalan** |
| <img src="desain/mobile/m07-pilih-cara.png" width="230"> | <img src="desain/mobile/m08-rekam-persiapan.png" width="230"> | <img src="desain/mobile/m08-rekam-berjalan.png" width="230"> |
| **Tinjau hasil rekaman** | **Kamera berlokasi** | **Petak Saya** |
| <img src="desain/mobile/m08a-tinjau-rekaman.png" width="230"> | <img src="desain/mobile/m11-kamera.png" width="230"> | <img src="desain/mobile/m12-petak-saya.png" width="230"> |

</details>

Desain interaktif versi lengkap: [`desain/desain-web.html`](desain/desain-web.html) dan [`desain/desain-mobile.html`](desain/desain-mobile.html). Unduh, lalu buka di browser.

---

## 🛣️ Roadmap

| Modul | 🚀 MVP (bulan 1–3) | 📈 Tahap 2 (bulan 4–6) | 🏢 Tahap 3 (bulan 7–12) |
| --- | --- | --- | --- |
| **Petak** | Gambar di peta, hitung luas, impor KML | Rekam GPS keliling (app), indikator akurasi | Cocokkan dengan bidang Bhumi |
| **Cek Lokasi** | Kawasan hutan, PIPPIB, titik api, label, PDF | Deforestasi setelah 2020 (Whisp) | Pemantauan berkala, notifikasi perubahan |
| **Pasar Petak** | Iklan, peta pencarian, link berbagi | Filter umur tanam & jarak pabrik | Alert WhatsApp, kalkulator balik modal |
| **Kepercayaan** | Label "digambar penjual", laporkan iklan | Foto terkunci lokasi, deteksi tumpang tindih | Verifikasi KTP, agen terverifikasi |
| **Pembayaran** | Midtrans/Xendit untuk laporan | Paket langganan | Faktur & API B2B |

**Urutan kerja MVP (±12 minggu, satu developer):**

- [x] **Minggu 1–2:** tes akses Kemenhut & FIRMS, skema PostGIS, auth OTP *(OTP baru ke log)*
- [x] **Minggu 3–5:** gambar petak di web ([/cek](https://trymersianto.id/cek)), validasi, hitung luas, job Cek Lokasi & aturan label
- [x] **Minggu 6–8:** iklan + foto ([/akun](https://trymersianto.id/akun)), peta pencarian ([/cari](https://trymersianto.id/cari)), halaman berbagi dengan pratinjau WhatsApp, PDF laporan
- [x] **Minggu 9–10 (sebagian):** panel moderasi (`/admin`), laporan iklan, deteksi petak tumpang tindih, blokir akun
- [ ] **Minggu 9–10 (sisa):** pembayaran Midtrans/Xendit *(menunggu akun merchant)*, OTP WhatsApp sungguhan *(menunggu pilihan penyedia)*
- [ ] **Minggu 11–12:** uji ke penjual kebun di Threads & grup FB Riau

🎯 **Target:** 100 iklan petak di Riau dan 30 laporan berbayar dalam 3 bulan setelah rilis MVP.

---

## 💰 Model bisnis

Iklan **gratis** supaya peta cepat terisi. Pendapatan datang dari laporan risiko dan visibilitas iklan.

| Produk | Pembayar | Harga awal *(hipotesis)* |
| --- | --- | --- |
| Iklan dasar | Penjual | **Gratis**, maks 3 iklan aktif |
| Laporan Cek Lokasi | Penjual / pembeli | **Rp149.000** (≤ 25 ha) · **Rp299.000** (> 25 ha) |
| Iklan unggulan 30 hari | Penjual / agen | **Rp99.000** |
| Paket agen bulanan | Agen | **Rp299.000**: 20 iklan, 5 laporan, profil terverifikasi |
| Akses B2B / API | Bank, notaris, pabrik, koperasi | Negosiasi (tahap 3) |

> 💡 **Kenapa penjual mau bayar laporan?** Iklan berlabel hijau dengan laporan terbuka memberi pembeli alasan untuk percaya, dan untuk menawar lebih tinggi.

---

## 🧑‍💻 Menjalankan backend

Butuh Docker saja (PHP, PostgreSQL + PostGIS, dan Redis berjalan di container).

```bash
cp backend/.env.example backend/.env
docker compose up -d --build
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate
docker compose run --rm app php artisan migrate
docker compose run --rm app php artisan storage:link     # foto iklan & gambar pratinjau
docker compose run --rm app php artisan firms:import     # titik api 5 tahun terakhir (±1 menit)
docker compose run --rm app php artisan petak:role 0812xxxx admin   # beri akses /admin
docker compose run --rm app php artisan test             # 42 tes, memakai database petak_test
```

Web berjalan di `http://localhost:8210`: keterangan `/`, Cek Lokasi `/cek`, cari lahan `/cari`, iklan `/petak/{slug}` (link pendek `/p/{kode}`), petak & iklan saya `/akun`, moderasi `/admin`. API di `http://localhost:8210/api/v1`.
Service `scheduler` menjalankan `listings:expire` (harian) dan `firms:import` (bulanan).
Web login lewat sesi cookie Sanctum; app memakai token Bearer. Di lingkungan lokal, kode OTP ikut dibalas sebagai `debug_code`.

```bash
A=http://localhost:8210/api/v1; H='Accept: application/json'
curl -s -H "$H" -X POST $A/auth/otp -d phone=081234567890            # → debug_code
curl -s -H "$H" -X POST $A/auth/verify -d phone=081234567890 -d code=XXXXXX   # → token
curl -s -H "$H" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -X POST $A/parcels -d '{"source":"drawn","geometry":{"type":"Polygon","coordinates":[[[101.44,0.48],[101.448,0.48],[101.448,0.474],[101.44,0.474],[101.44,0.48]]]}}'
curl -s -H "$H" -H "Authorization: Bearer $TOKEN" -X POST $A/parcels/$PARCEL_ID/checks   # antrekan Cek Lokasi
curl -s -H "$H" -H "Authorization: Bearer $TOKEN" $A/checks/$CHECK_ID                     # label + temuan
```

| Endpoint | Fungsi |
| --- | --- |
| `POST /auth/otp`, `POST /auth/verify`, `GET /me`, `POST /auth/logout` | Login nomor HP + OTP |
| `GET/POST /parcels`, `GET/DELETE /parcels/{id}` | Petak: validasi geometri, luas, keliling (PostGIS) |
| `POST /parcels/{id}/checks` | Antrekan Cek Lokasi (worker `checks`) |
| `GET /checks/{id}` | Status, label, kalimat utama, temuan per lapisan, versi data |
| `GET /checks/{id}/pdf` | PDF laporan (peta satelit + kawasan hutan + titik api, tabel temuan, versi data) |
| `GET /geocode?q=` | **Publik.** Cari perumahan, desa, jalan di wilayah cakupan (Photon/OpenStreetMap, cache 7 hari) |
| `GET /map/listings?bbox=&zoom=&land_use=&label=&min_ha=&max_ha=&max_price_ha=&doc_type=` | **Publik.** GeoJSON iklan tayang, geometri disederhanakan per zoom |
| `GET /listings/{slug}` | **Publik** untuk iklan tayang/terjual; draf hanya untuk pemilik |
| `GET /me/listings`, `POST /listings`, `PATCH/DELETE /listings/{id}` | Iklan dari petak sendiri; harga/ha dihitung server |
| `POST /listings/{id}/publish`, `POST /listings/{id}/sold` | Terbitkan (akun < 30 hari atau tumpang tindih > 20% → ditinjau), tandai terjual |
| `POST/DELETE /listings/{id}/photos[/{photo}]` | Foto JPG/PNG maks 10, di-encode ulang, GPS EXIF dicek di dalam petak |
| `POST /listings/{id}/contact`, `POST /listings/{id}/report` | Nomor WA penjual (wajib masuk, dihitung), laporkan iklan |
| `GET /admin/queue`, `POST /admin/...` | Moderator: setujui/turunkan iklan, tutup laporan, tumpang tindih; admin: blokir akun |

Aturan iklan: gratis maks 3 aktif per penjual (agen tidak dibatasi), satu iklan aktif per petak, tayang 90 hari lalu kedaluwarsa (bisa ditayangkan ulang).

OTP lewat WhatsApp: isi `OTP_DRIVER=fonnte` dan `FONNTE_TOKEN` di `backend/.env` (tanpa itu kode hanya ditulis ke log).

**Belum dikerjakan:** pembayaran (laporan berbayar, iklan unggulan), verifikasi KTP, dan app Flutter.

---

## 📁 Struktur repo

```
petak/
├── README.md                          ← kamu di sini
├── compose.yaml                       ← app, worker, PostGIS, Redis
├── backend/                           ← Laravel 13 API (Cek Lokasi, petak, login OTP)
│   ├── app/Services/CekKebun/         ← pembaca piksel, aturan label, klien Kemenhut
│   ├── config/petak.php               ← ambang label, layer, wilayah layanan
│   └── tests/                         ← unit + feature (PostGIS sungguhan)
├── docs/
│   ├── 01-ringkasan-arsitektur.md     ← produk, alur, arsitektur, model data, bisnis
│   ├── 02-halaman-web.md              ← sistem desain + spesifikasi W1–W23 & admin A1–A12
│   ├── 03-layar-android-ios.md        ← spesifikasi layar M1–M19, izin, offline, syarat toko
│   ├── 04-spesifikasi-produksi.md     ← hak akses, skema SQL, API, infra, keamanan, checklist
│   └── 05-metodologi-cek-kebun.md     ← sumber data terkini & cara label dihitung
└── desain/
    ├── desain-web.html                ← mockup web interaktif
    ├── desain-mobile.html             ← mockup Android/iOS interaktif
    ├── web/                           ← screenshot desain web (PNG)
    └── mobile/                        ← screenshot desain app (PNG)
```

---

## 📚 Dokumen lengkap

| # | Dokumen | Isi |
| :---: | --- | --- |
| 1 | [**Ringkasan & Arsitektur**](docs/01-ringkasan-arsitektur.md) | Masalah, produk, peran, alur, arsitektur, model data, pipeline cek risiko, endpoint API, hukum, bisnis, roadmap, risiko |
| 2 | [**Halaman Web**](docs/02-halaman-web.md) | Token desain, komponen inti, peta situs, spesifikasi tiap halaman publik/akun/admin, SEO |
| 3 | [**Layar Android & iOS**](docs/03-layar-android-ios.md) | Navigasi, perbedaan platform, rekam GPS keliling, kamera berlokasi, izin, offline, push |
| 4 | [**Spesifikasi Produksi**](docs/04-spesifikasi-produksi.md) | RBAC, status & transisi, DDL PostgreSQL, kontrak API, deployment, backup, keamanan (OWASP), SLO, pengujian, checklist rilis |
| 5 | [**Metodologi Cek Lokasi**](docs/05-metodologi-cek-kebun.md) | Alamat layanan Kemenhut terbaru, cara irisan dihitung dari gambar peta, aturan label 2026.1, hasil uji |

---

## ❓ Pertanyaan terbuka

Harus terjawab sebelum mulai membangun:

- [x] Apakah layanan Kemenhut bisa diakses? **Bisa**, lewat alamat baru `geoportal.planologi.kehutanan.go.id`, tetapi hanya sebagai gambar peta ([detail](docs/05-metodologi-cek-kebun.md))
- [x] ~~Berapa biaya Google Earth Engine?~~ Tidak perlu untuk MVP: deforestasi diambil dari data resmi Kemenhut
- [ ] Apakah 10 penjual kebun di Threads/FB mau menggambar petaknya kalau dibantu?
- [ ] Berapa harga laporan yang mau dibayar pembeli? (uji Rp99rb vs Rp149rb vs Rp299rb)
- [ ] Apakah sudah ada pesaing lokal yang memakai poligon?
- [ ] Apakah model iklan tanpa komisi bebas dari kewajiban izin perantara properti?

---

<div align="center">

**Petak** adalah nama kerja · Dirancang Desember 2026 oleh **Try Mersianto**

<sub>Semua label risiko bersifat indikatif dan bukan dokumen hukum.</sub>

</div>
