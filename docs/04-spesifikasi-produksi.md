# Spesifikasi Produksi

Detail teknis supaya sistem dibangun langsung untuk rilis produksi, bukan prototipe.

## Peran dan hak akses

Otorisasi memakai Laravel Policies + paket `spatie/laravel-permission`. Setiap endpoint dicek di policy, bukan di controller.

| Aksi | Tamu | Pembeli | Penjual | Agen | Moderator | Admin |
| --- | --- | --- | --- | --- | --- | --- |
| Lihat peta dan iklan publik | Ya | Ya | Ya | Ya | Ya | Ya |
| Lihat nomor WA penjual | Tidak | Ya | Ya | Ya | Ya | Ya |
| Simpan favorit, pencarian, alert | Tidak | Ya | Ya | Ya | — | — |
| Buat petak dan cek tumpang tindih | Tidak | Ya | Ya | Ya | — | Ya |
| Beli laporan Cek Kebun | Tidak | Ya | Ya | Ya | — | Ya |
| Pasang iklan | Tidak | Tidak | Ya, maks 3 aktif | Ya, sesuai paket | — | Ya |
| Ubah/hapus iklan sendiri | Tidak | Tidak | Ya | Ya | — | Ya |
| Moderasi iklan, tumpang tindih, laporan | Tidak | Tidak | Tidak | Tidak | Ya | Ya |
| Lihat jejak GPS mentah | Tidak | Tidak | Milik sendiri | Milik sendiri | Ya | Ya |
| Blokir pengguna | Tidak | Tidak | Tidak | Tidak | Batasi saja | Ya |
| Ubah harga, ambang label, pengaturan | Tidak | Tidak | Tidak | Tidak | Tidak | Ya |
| Refund | Tidak | Tidak | Tidak | Tidak | Tidak | Ya |

Pembeli otomatis bisa menjadi penjual saat memasang iklan pertama; peran disimpan sebagai daftar, bukan satu nilai. Status akun: `active`, `limited` (tidak bisa pasang iklan), `banned`.

## Status dan transisi

Setiap perubahan status dijalankan oleh satu service class (bukan diubah langsung di controller), dicatat di audit log, dan memicu notifikasi.

&#91;embedded content: status iklan, Cek Kebun, pesanan\]

- **Iklan:** akun tepercaya (umur > 30 hari, tanpa laporan, petak tanpa tumpang tindih) langsung dari Draf ke Tayang. Moderator bisa menurunkan iklan dari status apa pun. Terjual dan Diturunkan adalah status akhir; Kedaluwarsa bisa diperpanjang.
- **Cek Kebun:** Selesai mencakup hasil "sebagian" (ada lapisan yang tidak tersedia, label minimal kuning). Gagal setelah 3 percobaan memberi kuota cek ulang gratis ke pengguna.
- **Pesanan:** status hanya berubah dari webhook gateway yang sudah diverifikasi. Lunas memicu job yang terkait (cek, unggulan, paket). Refund hanya lewat admin.

## Skema database

PostgreSQL 16 + PostGIS 3.4. Semua ID memakai ULID (urut waktu, aman dipakai di URL). Uang disimpan dalam rupiah bulat (`bigint`). Waktu dalam `timestamptz` UTC. Dikelola lewat migrasi Laravel; DDL di bawah adalah acuan bentuk akhirnya.

```sql
CREATE EXTENSION IF NOT EXISTS postgis;

CREATE TABLE users (
  id            char(26) PRIMARY KEY,
  phone_e164    varchar(16) NOT NULL UNIQUE,
  name          varchar(120) NOT NULL,
  username      varchar(40) UNIQUE,
  roles         text[] NOT NULL DEFAULT '{buyer}',
  status        varchar(10) NOT NULL DEFAULT 'active', -- active|limited|banned
  avatar_url    text,
  work_area     text,
  ktp_verified_at timestamptz,
  last_login_at timestamptz,
  deleted_at    timestamptz,               -- soft delete, purge setelah 14 hari
  created_at    timestamptz NOT NULL DEFAULT now(),
  updated_at    timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE regions (                     -- provinsi/kabupaten/kecamatan/desa (kode Kemendagri)
  code       varchar(13) PRIMARY KEY,
  level      smallint NOT NULL,             -- 1 prov, 2 kab, 3 kec, 4 desa
  name       varchar(120) NOT NULL,
  parent     varchar(13) REFERENCES regions(code),
  geom       geometry(MultiPolygon, 4326)
);
CREATE INDEX regions_geom_gix ON regions USING gist (geom);

CREATE TABLE parcels (
  id                 char(26) PRIMARY KEY,
  owner_id           char(26) NOT NULL REFERENCES users(id),
  name               varchar(120),
  geom               geometry(MultiPolygon, 4326) NOT NULL,
  centroid           geometry(Point, 4326) GENERATED ALWAYS AS (ST_PointOnSurface(geom)) STORED,
  area_m2            numeric(14,2) NOT NULL,
  perimeter_m        numeric(12,2) NOT NULL,
  source             varchar(10) NOT NULL,   -- drawn|gps|kml|import
  verification_level smallint NOT NULL DEFAULT 0, -- 0 digambar, 1 GPS, 2 cocok dokumen
  village_code       varchar(13) REFERENCES regions(code),
  geom_hash          char(64) NOT NULL,     -- deteksi duplikat persis
  deleted_at         timestamptz,
  created_at         timestamptz NOT NULL DEFAULT now(),
  updated_at         timestamptz NOT NULL DEFAULT now(),
  CONSTRAINT parcels_valid CHECK (ST_IsValid(geom))
);
CREATE INDEX parcels_geom_gix ON parcels USING gist (geom);
CREATE INDEX parcels_owner_idx ON parcels (owner_id);

CREATE TABLE gps_tracks (
  id              char(26) PRIMARY KEY,
  parcel_id       char(26) REFERENCES parcels(id),
  user_id         char(26) NOT NULL REFERENCES users(id),
  geom            geometry(LineStringZM, 4326) NOT NULL, -- Z = akurasi m, M = epoch detik
  points_count    integer NOT NULL,
  accuracy_avg_m  numeric(6,2),
  mock_detected   boolean NOT NULL DEFAULT false,
  device_info     jsonb,
  recorded_from   timestamptz, recorded_to timestamptz,
  created_at      timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE listings (
  id              char(26) PRIMARY KEY,
  parcel_id       char(26) NOT NULL REFERENCES parcels(id),
  seller_id       char(26) NOT NULL REFERENCES users(id),
  slug            varchar(160) NOT NULL UNIQUE,
  share_code      varchar(10) NOT NULL UNIQUE,
  status          varchar(12) NOT NULL DEFAULT 'draft', -- draft|in_review|live|sold|expired|removed
  title           varchar(160) NOT NULL,
  description     text,
  price_idr       bigint NOT NULL CHECK (price_idr > 0),
  price_per_ha    bigint NOT NULL,
  negotiable      boolean NOT NULL DEFAULT true,
  land_use        varchar(20) NOT NULL,      -- sawit|karet|kosong|campuran|lain
  plant_year      smallint, trees_count integer, yield_kg_month integer,
  doc_type        varchar(10) NOT NULL,      -- SHM|SKGR|SKT|AJB|lain
  doc_in_seller_name boolean,
  road_access     varchar(20),
  featured_until  timestamptz,
  published_at    timestamptz, expires_at timestamptz, sold_at timestamptz,
  removed_reason  text,
  views_count     integer NOT NULL DEFAULT 0,
  wa_clicks_count integer NOT NULL DEFAULT 0,
  created_at      timestamptz NOT NULL DEFAULT now(),
  updated_at      timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX listings_status_idx ON listings (status, published_at DESC);
CREATE INDEX listings_price_ha_idx ON listings (price_per_ha) WHERE status = 'live';

CREATE TABLE listing_photos (
  id            char(26) PRIMARY KEY,
  listing_id    char(26) NOT NULL REFERENCES listings(id) ON DELETE CASCADE,
  path          text NOT NULL,             -- object storage key
  position      smallint NOT NULL,
  geom          geometry(Point, 4326),
  inside_parcel boolean,
  captured_in_app boolean NOT NULL DEFAULT false,
  taken_at      timestamptz,
  created_at    timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE listing_documents (           -- foto surat, tidak pernah publik
  id          char(26) PRIMARY KEY,
  listing_id  char(26) NOT NULL REFERENCES listings(id) ON DELETE CASCADE,
  path_private text NOT NULL, path_blurred text,
  kind        varchar(20) NOT NULL,        -- sertifikat|skgr|nota_panen|lain
  created_at  timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE risk_checks (
  id            char(26) PRIMARY KEY,
  parcel_id     char(26) NOT NULL REFERENCES parcels(id),
  requested_by  char(26) NOT NULL REFERENCES users(id),
  order_id      char(26),
  status        varchar(10) NOT NULL DEFAULT 'queued', -- queued|running|done|partial|failed
  label         varchar(10),               -- green|yellow|red
  summary       jsonb,
  data_versions jsonb NOT NULL DEFAULT '{}',
  rules_version varchar(10) NOT NULL,
  geom_snapshot geometry(MultiPolygon, 4326) NOT NULL, -- petak saat dicek
  pdf_path      text,
  started_at timestamptz, finished_at timestamptz,
  created_at    timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX risk_checks_parcel_idx ON risk_checks (parcel_id, created_at DESC);

CREATE TABLE risk_findings (
  id            char(26) PRIMARY KEY,
  risk_check_id char(26) NOT NULL REFERENCES risk_checks(id) ON DELETE CASCADE,
  layer         varchar(20) NOT NULL,      -- kawasan_hutan|pippib|firms|whisp
  status        varchar(12) NOT NULL,      -- ok|unavailable|error
  result        varchar(20),               -- clear|near|overlap|high
  overlap_m2    numeric(14,2), overlap_pct numeric(5,2), distance_m numeric(10,2),
  detail        jsonb,
  source_url    text, fetched_at timestamptz
);

CREATE TABLE layer_cache (
  id          bigserial PRIMARY KEY,
  layer       varchar(20) NOT NULL,
  geom        geometry(MultiPolygon, 4326) NOT NULL,
  attrs       jsonb NOT NULL,
  query_bbox  geometry(Polygon, 4326) NOT NULL,
  fetched_at  timestamptz NOT NULL DEFAULT now(),
  expires_at  timestamptz NOT NULL
);
CREATE INDEX layer_cache_gix ON layer_cache USING gist (geom);

CREATE TABLE parcel_overlaps (
  parcel_a    char(26) NOT NULL REFERENCES parcels(id),
  parcel_b    char(26) NOT NULL REFERENCES parcels(id),
  overlap_m2  numeric(14,2) NOT NULL,
  overlap_pct numeric(5,2) NOT NULL,
  status      varchar(12) NOT NULL DEFAULT 'open', -- open|benign|actioned
  detected_at timestamptz NOT NULL DEFAULT now(),
  PRIMARY KEY (parcel_a, parcel_b),
  CHECK (parcel_a < parcel_b)
);

CREATE TABLE orders (
  id            char(26) PRIMARY KEY,
  user_id       char(26) NOT NULL REFERENCES users(id),
  item_type     varchar(20) NOT NULL,      -- report|featured|agent_plan
  item_ref      char(26),
  amount_idr    bigint NOT NULL,
  status        varchar(10) NOT NULL DEFAULT 'pending', -- pending|paid|expired|failed|refunded
  gateway       varchar(10) NOT NULL,
  gateway_ref   varchar(80) UNIQUE,
  paid_at timestamptz, expires_at timestamptz,
  created_at    timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE subscriptions (
  id char(26) PRIMARY KEY, user_id char(26) NOT NULL REFERENCES users(id),
  plan varchar(20) NOT NULL, quota_reports integer NOT NULL, quota_listings integer NOT NULL,
  starts_at timestamptz NOT NULL, ends_at timestamptz NOT NULL
);

CREATE TABLE saved_searches (
  id char(26) PRIMARY KEY, user_id char(26) NOT NULL REFERENCES users(id),
  name varchar(80), filters jsonb NOT NULL, area geometry(Polygon, 4326),
  alert_channel varchar(10), last_alert_at timestamptz, created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE favorites (
  user_id char(26) REFERENCES users(id), listing_id char(26) REFERENCES listings(id),
  created_at timestamptz NOT NULL DEFAULT now(), PRIMARY KEY (user_id, listing_id)
);

CREATE TABLE abuse_reports (
  id char(26) PRIMARY KEY, listing_id char(26) NOT NULL REFERENCES listings(id),
  reporter_id char(26) REFERENCES users(id), reason varchar(30) NOT NULL, note text,
  status varchar(12) NOT NULL DEFAULT 'open', handled_by char(26), created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE audit_logs (                   -- hanya insert
  id bigserial PRIMARY KEY, actor_id char(26), action varchar(60) NOT NULL,
  subject_type varchar(40), subject_id char(26), changes jsonb, ip inet,
  created_at timestamptz NOT NULL DEFAULT now()
);
```

Tabel bawaan Laravel (`sessions`, `jobs`, `failed_jobs`, `personal_access_tokens`, `notifications`) tidak ditulis ulang di sini.

## Kontrak API

Satu API dipakai web (lewat sesi cookie Sanctum) dan app (lewat token Sanctum). Spesifikasi lengkap ditulis sebagai OpenAPI 3.1 di repo (`docs/openapi.yaml`) dan menjadi sumber kode klien Flutter.

**Aturan umum:**

| Aspek | Aturan |
| --- | --- |
| Versi | Prefiks `/api/v1`; perubahan yang merusak = `/api/v2`, v1 tetap hidup 6 bulan |
| Format | JSON, `snake_case`, waktu ISO 8601 UTC, uang dalam rupiah bulat, geometri GeoJSON (RFC 7946) |
| Paginasi | Kursor: `?cursor=..&limit=20` (maks 100), respons berisi `next_cursor` |
| Idempotensi | Header `Idempotency-Key` wajib untuk `POST /orders` dan `POST /parcels/{id}/checks` |
| Rate limit | Tamu 60/menit/IP; pengguna 120/menit; OTP 5/jam/nomor dan 20/jam/IP; header `X-RateLimit-*` |
| Versi app | Header `X-App-Version`; di bawah versi minimum dibalas `426` |
| Bahasa | `Accept-Language: id` (default) |

**Format error (semua endpoint):**

```json
{
  "error": {
    "code": "parcel_self_intersection",
    "message": "Garis batas petak saling memotong. Periksa titik nomor 7.",
    "fields": { "geometry": ["self_intersection"] },
    "request_id": "01JD6X3Q8V9K2M4N5P7R8S0T1W"
  }
}
```

Kode HTTP: 400 input salah, 401 belum masuk, 403 tidak berhak, 404 tidak ada, 409 konflik (misalnya iklan sudah terjual), 422 validasi, 426 app usang, 429 terlalu sering, 503 sumber data mati.

**Contoh: buat petak**

```http
POST /api/v1/parcels
Authorization: Bearer <token>
Content-Type: application/json

{
  "name": "Kebun Pak Rahman blok 2",
  "source": "gps",
  "geometry": { "type": "Polygon", "coordinates": [[[101.4471,0.4812],[101.4502,0.4810],[101.4505,0.4779],[101.4469,0.4781],[101.4471,0.4812]]] },
  "gps_track_id": "01JD6X0B2C3D4E5F6G7H8J9K0L"
}
```

```json
201 Created
{
  "data": {
    "id": "01JD6X1M2N3P4Q5R6S7T8U9V0W",
    "area_ha": 11.52,
    "perimeter_m": 1364.8,
    "verification_level": 1,
    "village": { "code": "1401012003", "name": "..." },
    "overlaps": [ { "parcel_id": "01JC...", "overlap_pct": 3.4 } ],
    "latest_check": null
  }
}
```

**Contoh: hasil Cek Kebun**

```json
GET /api/v1/checks/01JD6X5A...
{
  "data": {
    "status": "done",
    "label": "yellow",
    "headline": "Tidak beririsan dengan kawasan hutan, tetapi batas kawasan berjarak 320 m.",
    "findings": [
      { "layer": "kawasan_hutan", "status": "ok", "result": "near", "distance_m": 320, "source": "Kemenhut SIGAP", "fetched_at": "2027-02-10T03:12:00Z" },
      { "layer": "pippib", "status": "ok", "result": "clear" },
      { "layer": "firms", "status": "ok", "result": "clear", "detail": { "hotspots_1km_5y": 0 } },
      { "layer": "whisp", "status": "unavailable" }
    ],
    "rules_version": "2027.1",
    "pdf_url": "https://.../signed?exp=..."
  }
}
```

URL file (foto, PDF, dokumen) selalu berupa URL bertanda tangan yang kedaluwarsa dalam 15 menit.

## Infrastruktur dan deployment

Produksi berjalan di VPS cloud berlokasi Indonesia, bukan home server: produksi butuh uptime, IP tetap, dan backup terpisah. Home server dipakai untuk staging dan worker cadangan.

| Lingkungan | Tempat | Tujuan |
| --- | --- | --- |
| `local` | Laptop/PC, Docker Compose | Pengembangan |
| `staging` | Home server (Docker) atau VPS kecil | Uji sebelum rilis, data contoh, akun reviewer toko |
| `production` | VPS Indonesia 4 vCPU / 8 GB (app + worker) + database terkelola atau VPS terpisah 2 vCPU / 4 GB | Pengguna nyata |

**Susunan kontainer produksi (Docker Compose, naik ke beberapa server bila perlu):**

- `nginx`: TLS (Let's Encrypt), gzip/brotli, cache statis, batas ukuran unggah 25 MB.
- `app`: PHP 8.3-FPM + Laravel (Octane opsional setelah ada beban).
- `worker`: Horizon dengan antrean terpisah: `checks` (Cek Kebun, timeout 300 dtk), `media` (gambar, blur dokumen, preview), `notify` (WA/push/email), `default`.
- `scheduler`: cron Laravel (kedaluwarsa iklan, alert pencarian, purge akun terhapus, segarkan cache lapisan).
- `redis`: antrean, cache, rate limit, sesi.
- `postgres` + PostGIS (atau layanan terkelola).
- `renderer`: Chromium headless untuk PDF dan gambar preview.

**Layanan pihak ketiga:** object storage S3-compatible (misalnya penyedia lokal atau Cloudflare R2) untuk foto, PDF, dan dokumen; CDN Cloudflare di depan domain; Midtrans/Xendit; penyedia OTP WhatsApp resmi; FCM; Sentry; layanan email transaksional.

**CI/CD (GitHub Actions):**

1. Setiap pull request: lint (Pint, PHPStan level 8), test (Pest + PostGIS di kontainer), build aset web, `flutter analyze` + `flutter test`.
2. Merge ke `main`: build image Docker, push ke registry, deploy otomatis ke staging, jalankan smoke test.
3. Tag `vX.Y.Z`: deploy ke produksi dengan migrasi, tanpa downtime (deploy berputar + `php artisan migrate --force` yang aman). Rollback = deploy tag sebelumnya.
4. App: Fastlane membangun AAB (Play Console, jalur internal → tertutup → produksi) dan IPA (TestFlight → App Store).

**Backup dan pemulihan:**

| Data | Cara | Retensi | Target pulih |
| --- | --- | --- | --- |
| Database | Dump harian terenkripsi + WAL archiving (pgBackRest) ke storage di lokasi lain | 30 hari harian, 12 bulanan | RPO 15 menit, RTO 4 jam |
| Object storage | Versioning + replikasi ke bucket kedua | 90 hari | 4 jam |
| Konfigurasi | Infrastruktur sebagai kode di repo, secret di vault | — | 2 jam |

Uji pemulihan dari backup dilakukan setiap bulan, bukan hanya backup-nya.

**Skala:** target awal 10.000 petak dan 50 cek per jam. Hambatan pertama yang diperkirakan adalah query layanan Kemenhut (diatasi cache dan antrean dengan batas konkurensi 3), lalu render peta dengan banyak petak (diatasi vector tile `ST_AsMVT` dan cache CDN).

## Keamanan dan privasi teknis

Acuan: OWASP ASVS level 2 untuk web/API dan OWASP MASVS untuk app.

| Area | Kontrol |
| --- | --- |
| Autentikasi | OTP 6 digit, berlaku 5 menit, maks 5 percobaan lalu kunci 30 menit; token app di Keychain (iOS) / EncryptedSharedPreferences (Android); sesi web cookie `HttpOnly`, `Secure`, `SameSite=Lax`; admin wajib 2FA TOTP |
| Otorisasi | Policy per model; tes otomatis bahwa pengguna A tidak bisa membaca/mengubah petak, iklan, pesanan, atau dokumen pengguna B (IDOR) |
| Input | Validasi Form Request di setiap endpoint; geometri divalidasi `ST_IsValid`, jumlah titik maks 5.000, luas maks 1.000 ha; HTML deskripsi disanitasi |
| Unggahan | Hanya JPEG/PNG/HEIC/PDF/KML/GPX/GeoJSON, cek tipe dari isi file (bukan ekstensi), maks 25 MB, gambar di-encode ulang (membuang metadata kecuali koordinat yang dibaca server), simpan di bucket privat |
| Dokumen legal | Bucket terpisah, terenkripsi, hanya pemilik dan admin; versi publik selalu versi buram; akses tercatat di audit log |
| Transport | TLS 1.2+, HSTS, certificate pinning di app untuk domain API |
| Header | CSP ketat, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin` |
| Pembayaran | Tidak menyimpan data kartu; webhook diverifikasi tanda tangan gateway + dicek ulang ke API gateway sebelum status diubah |
| Secret | Variabel lingkungan dari vault/secret manager, tidak pernah di repo; rotasi kunci API tiap 6 bulan |
| Anti-bot dan spam | Rate limit, Cloudflare Turnstile di form publik, batas iklan per akun baru, deteksi nomor sekali pakai |
| Dependensi | Dependabot + `composer audit` + `flutter pub outdated` di CI |
| Uji keamanan | Pemindaian otomatis (OWASP ZAP) di staging tiap rilis; uji penetrasi pihak ketiga sebelum peluncuran publik |

**Privasi (UU PDP No. 27/2022):** catatan pemrosesan data, persetujuan eksplisit saat daftar, tujuan pemrosesan tertulis, hak akses/koreksi/hapus lewat W16 dan M19, pemberitahuan kebocoran dalam 3×24 jam, data disimpan di Indonesia bila memungkinkan, retensi: jejak GPS mentah 2 tahun, log akses 1 tahun, data transaksi sesuai kewajiban pajak.

## Observability, operasional, dan pengujian

**Target layanan (SLO):** ketersediaan web dan API 99,5% per bulan; p95 waktu respons API baca < 400 ms; 95% Cek Kebun selesai < 3 menit; 0 pembayaran lunas yang tidak tercatat.

| Kebutuhan | Alat | Yang dipantau |
| --- | --- | --- |
| Error aplikasi | Sentry (Laravel + Flutter + JS) | Error baru, crash app, error per rilis |
| Log | Log JSON terstruktur dengan `request_id`, dikirim ke Grafana Loki atau Better Stack | Request, job, webhook |
| Metrik | Prometheus + Grafana (atau Better Stack) | CPU/RAM/disk, panjang antrean Horizon, durasi job, latensi per endpoint |
| Uptime | Pemantau eksternal tiap 1 menit | Beranda, `/api/v1/health`, layanan Kemenhut, FIRMS |
| Analitik produk | PostHog (bisa self-host) | Corong: kunjungan → gambar petak → cek → bayar; klik WA; retensi |

**Peringatan ke WhatsApp/Telegram:** API down > 2 menit, antrean `checks` > 50 atau job tertunda > 10 menit, tingkat gagal Cek Kebun > 20% per jam, sumber data mati > 30 menit, pembayaran lunas tanpa job laporan, disk > 80%, backup gagal.

**Runbook singkat (ditulis di repo):** layanan Kemenhut mati, gateway pembayaran error, antrean macet, kebocoran data, pemulihan database.

**Pengujian:**

| Lapisan | Alat | Cakupan minimal |
| --- | --- | --- |
| Unit backend | Pest | Aturan label, hitung luas, validasi geometri, harga per ha: 90% |
| Fitur/API | Pest + PostGIS nyata di Docker | Semua endpoint, termasuk tes IDOR dan rate limit |
| Spasial | Kumpulan petak uji dengan jawaban diketahui (di dalam kawasan, di tepi, jauh, memotong diri sendiri, multipolygon) | Setiap perubahan aturan label |
| Integrasi luar | Kontrak dengan respons rekaman (fixture) untuk Kemenhut, FIRMS, Whisp, gateway | Setiap rilis + uji langsung harian di staging |
| Web E2E | Playwright | Daftar, gambar petak, beli cek, pasang iklan, cari |
| App | `flutter test` + integration test + rekaman GPS simulasi (file GPX) | Rekam, offline lalu unggah, kamera berlokasi |
| Perangkat | Android 8/11/14 (HP murah RAM 2–3 GB), iPhone SE dan iPhone terbaru | Setiap rilis app |
| Beban | k6 | 200 pengguna serentak di `/map/listings` |
| Uji lapangan | Rekam 10 kebun nyata dengan HP murah | Sebelum rilis publik: bandingkan luas dengan surat |

## Checklist rilis produksi

Rilis publik hanya kalau semua butir di bawah tercentang.

**Legal dan bisnis**

- [ ] Badan usaha (PT Pratama Abadi Santama atau PT baru) dan NIB dengan KBLI yang sesuai portal/platform digital
- [ ] Pendaftaran PSE lingkup privat di Komdigi
- [ ] Syarat dan ketentuan + kebijakan privasi ditinjau konsultan hukum
- [ ] Konfirmasi tertulis bahwa model iklan tanpa komisi tidak butuh izin perantara properti
- [ ] Akun merchant Midtrans/Xendit aktif, NPWP badan, faktur dan pajak diatur

**Data**

- [ ] Akses layanan Kemenhut stabil dari server produksi (atau izin data resmi)
- [ ] Lisensi dan biaya Google Earth Engine untuk Whisp dipastikan (kalau dipakai)
- [ ] Aturan label dikalibrasi dengan minimal 30 petak uji, hasil terdokumentasi di `/metodologi`

**Teknis**

- [ ] Semua tes hijau, cakupan unit aturan label ≥ 90%
- [ ] Uji beban lulus, uji penetrasi selesai dan temuan kritis ditutup
- [ ] Backup otomatis berjalan dan uji pemulihan berhasil
- [ ] Pemantauan, peringatan, dan runbook aktif
- [ ] Halaman status dan mode pemeliharaan siap

**Web**

- [ ] Domain, TLS, CDN, sitemap terdaftar di Google Search Console
- [ ] Open Graph dan gambar preview tampil benar di WhatsApp, Facebook, Threads
- [ ] Lighthouse mobile: performa ≥ 80, aksesibilitas ≥ 90

**Google Play**

- [ ] AAB bertanda tangan Play App Signing, target API level terbaru yang diwajibkan
- [ ] Data Safety lengkap, deklarasi lokasi latar + video demo
- [ ] Uji tertutup minimal 12 penguji selama 14 hari (wajib untuk akun developer pribadi baru)
- [ ] Listing: ikon, grafis fitur, tangkapan layar, deskripsi dengan kata kunci

**App Store**

- [ ] Akun Apple Developer (organisasi, butuh D-U-N-S)
- [ ] Privacy Nutrition Label, teks izin lokasi/kamera/foto yang jelas
- [ ] Akun demo reviewer dan catatan review (jelaskan rekam GPS dan pembayaran di luar IAP)
- [ ] TestFlight dengan minimal 10 penguji eksternal

**Peluncuran**

- [ ] 50 petak awal di Riau sudah tayang (diisi bersama penjual pertama)
- [ ] CS WhatsApp dan template jawaban siap
- [ ] Rencana konten dan grup komunitas untuk minggu pertama
