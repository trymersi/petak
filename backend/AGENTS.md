# Backend Petak (Laravel 13 + PostGIS)

- Semua perintah jalan lewat Docker dari root repo: `docker compose run --rm app php artisan ...`. Jangan pasang PHP di host.
- Tes: `docker compose run --rm app php artisan test` (database `petak_test`, PostGIS sungguhan).
- Geometri disimpan dan dihitung di PostGIS (SRID 4326, luas via `::geography`). Jangan hitung luas di PHP.
- Cek Kebun membaca gambar `export` ArcGIS Kemenhut, bukan query vektor (diblokir server). Lihat `docs/05-metodologi-cek-kebun.md`.
- Ambang label dan daftar layer ada di `config/petak.php`; ubah `rules.version` setiap kali aturan berubah.
- Format error API: `{"error": {"code", "message", "fields", "request_id"}}` (lihat `bootstrap/app.php`).
