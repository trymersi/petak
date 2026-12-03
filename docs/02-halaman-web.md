# Halaman Web

Spesifikasi per halaman untuk web (desktop dan mobile browser), siap dijadikan rancangan desain.

## Sistem desain

Satu sistem desain dipakai bersama oleh web dan app, supaya petak, label, dan kartu iklan terlihat sama di semua perangkat. Arah visual: tenang dan tepercaya seperti aplikasi peta, bukan ramai seperti marketplace.

| Token | Nilai awal | Dipakai untuk |
| --- | --- | --- |
| Primer | Hijau daun tua #1F6B4A | Tombol utama, garis petak milik sendiri |
| Netral | Abu #111827 (teks), #6B7280 (teks sekunder), #F3F4F6 (latar) | Teks dan permukaan |
| Label hijau | #16A34A + latar #DCFCE7 | Risiko rendah |
| Label kuning | #CA8A04 + latar #FEF9C3 | Perlu dicek |
| Label merah | #DC2626 + latar #FEE2E2 | Risiko tinggi |
| Abu label | #6B7280 + latar #F3F4F6 | Belum dicek |
| Font | Inter (web), font sistem di app | Semua teks; angka tabular untuk harga dan luas |
| Skala teks | 12 / 14 / 16 / 20 / 24 / 32 px | Keterangan, isi, judul |
| Spasi | Kelipatan 4 px | Semua jarak |
| Sudut | 8 px kartu, 999 px chip | Kartu dan label |

**Komponen inti (wajib ada di Figma dan kode):**

- **Chip label risiko:** ikon + teks ("Risiko rendah", "Perlu dicek", "Risiko tinggi", "Belum dicek"). Warna tidak boleh jadi satu-satunya penanda, demi aksesibilitas.
- **Chip verifikasi:** "Digambar penjual", "Direkam GPS", "Cocok dengan bidang BPN".
- **Kartu iklan:** gambar mini petak di atas satelit, harga total, harga per ha, luas, lokasi kecamatan, chip label, chip verifikasi.
- **Petak di peta:** garis 2 px warna label, isian 20% opasitas; saat dipilih garis 3 px + bayangan.
- **Panel lapisan peta:** daftar sakelar lapisan dengan legenda warna.
- **Kotak disclaimer:** teks tetap "Hasil indikatif, bukan dokumen hukum" + tautan penjelasan.
- **Tombol WhatsApp:** hijau WhatsApp, selalu membuka chat dengan pesan berisi link petak.

**Aksesibilitas:** kontras teks minimal 4,5:1, target sentuh minimal 44 px, semua ikon punya label, peta punya daftar alternatif berbentuk teks.

## Peta situs dan navigasi

Web punya 23 halaman pengguna (W1–W23) dan 12 halaman admin (A1–A12). Kode halaman ini dipakai juga di Figma dan di tiket kerja.

&#91;embedded content: peta situs web · 23 halaman pengguna, 12 halaman admin\]

Di mobile browser, menu header menjadi menu hamburger, dan W2 memakai pola peta + lembar bawah seperti app. Footer berisi tautan halaman statis.

## Halaman publik

Semua halaman publik bisa dibuka tanpa login, dirender di server (SEO), dan tampil baik di layar 360 px.

### W1. Beranda `/`

**Tujuan:** dalam 5 detik pengunjung paham "cari kebun dengan batas jelas dan cek risiko", lalu masuk ke peta atau cek mandiri.

1. Header: logo, menu (Cari Lahan, Cek Kebun, Harga, Masuk), tombol "Pasang Iklan".
2. Hero: judul, subjudul, kolom cari lokasi (kabupaten/kecamatan) + tombol "Lihat di peta"; tombol kedua "Cek lahan yang ditawarkan ke saya".
3. Peta mini Riau dengan petak iklan terbaru (statis, klik membuka W2).
4. Tiga langkah: gambar petak, cek risiko, hubungi penjual.
5. Contoh laporan Cek Kebun (gambar + tombol unduh contoh PDF).
6. Iklan terbaru: 8 kartu iklan.
7. Statistik platform (jumlah petak, luas total, laporan dibuat) — tampil setelah angkanya layak.
8. FAQ singkat (5 pertanyaan) + footer (Tentang, Syarat, Privasi, Kontak, sosial media).

### W2. Peta pencarian `/cari`

**Tujuan:** halaman utama produk. Desktop: daftar kiri 400 px + peta kanan. Mobile: peta penuh + lembar bawah (bottom sheet) berisi daftar.

- **Bar filter:** lokasi, harga total (rentang), harga per ha, luas (ha), jenis lahan (sawit, karet, kosong, lainnya), umur tanam, jenis surat, label risiko, tingkat verifikasi, urutkan (terbaru, termurah per ha, terluas).
- **Peta:** citra satelit default, petak berwarna sesuai label, cluster angka saat zoom jauh, tombol lapisan (kawasan hutan, PIPPIB, titik api, batas desa), tombol "lokasi saya", tombol "cari di area ini" setelah peta digeser.
- **Daftar:** kartu iklan; hover kartu menyorot petak, klik petak menggulir ke kartunya.
- **Simpan pencarian** (butuh login) untuk alert.
- **URL menyimpan state** (`/cari?bbox=..&harga_max=..`) supaya bisa dibagikan.
- **Keadaan:** memuat (skeleton kartu), kosong ("Belum ada petak di area ini" + perluas area), error koneksi.

### W3. Detail petak `/petak/{slug}`

**Tujuan:** pembeli cukup informasi untuk memutuskan menghubungi penjual.

1. Galeri foto (badge "foto di dalam petak" untuk foto berlokasi).
2. Judul, lokasi (desa, kecamatan, kabupaten), harga total, harga per ha.
3. Peta petak: garis batas, ukuran luas dan keliling, tombol lapisan, tombol buka di Google Maps (titik tengah).
4. Kartu Cek Kebun: label, tanggal cek, 4 baris ringkas per lapisan, tombol "Lihat laporan lengkap" (gratis kalau penjual sudah membeli, berbayar kalau belum).
5. Data kebun: jenis tanaman, tahun tanam, jumlah pokok, hasil panen per bulan (+ "ada bukti nota" bila diunggah), akses jalan, jarak ke pabrik terdekat (tahap 2).
6. Legalitas: jenis surat, nama di surat sesuai penjual (ya/tidak, diisi penjual), tautan cek bidang di Bhumi, checklist due diligence sesuai jenis surat.
7. Penjual: nama, foto, sejak kapan, jumlah iklan, badge terverifikasi.
8. Tombol tetap di bawah (mobile) / di samping (desktop): WhatsApp, Bagikan, Simpan, Laporkan.
9. Riwayat petak: kapan pernah diiklankan dan harga sebelumnya.
10. Petak serupa di sekitar (4 kartu).

### W4. Halaman berbagi `/p/{kode}`

Versi ringan W3 untuk dibuka dari WhatsApp/Facebook: gambar petak besar, harga, luas, label, tombol "Lihat detail" dan "Chat penjual". Meta Open Graph berisi gambar petak 1200×630 yang dibuat server.

### W5. Profil penjual/agen `/u/{username}`

Foto, nama, wilayah kerja, badge verifikasi, statistik (iklan aktif, terjual), peta semua petaknya, daftar kartu iklan, tombol WhatsApp.

## Halaman akun dan penjual

Semua halaman ini butuh login dan tidak diindeks mesin pencari.

### W6. Masuk/daftar `/masuk`

1. Input nomor WhatsApp (format +62, validasi).
2. Kode OTP 6 digit dikirim lewat WhatsApp; fallback SMS setelah 60 detik.
3. Input OTP, hitung mundur kirim ulang, maksimal 5 kali per jam.
4. Pengguna baru: isi nama, pilih peran awal (Saya mau jual / Saya mau beli / Saya agen), centang setuju Syarat dan Privasi.

### W7. Dasbor `/akun`

Ringkasan: iklan aktif, total dilihat, klik WhatsApp minggu ini, laporan tersisa, peringatan (iklan akan kedaluwarsa, petak ditandai tumpang tindih). Tombol besar "Gambar petak baru".

### W8. Petak saya `/akun/petak`

Tabel/kartu semua petak milik pengguna: gambar mini, luas, label terakhir, tingkat verifikasi, punya iklan atau tidak, aksi (lihat, cek ulang, buat iklan, hapus).

### W9. Gambar petak `/akun/petak/baru` (wizard 3 langkah)

1. **Cari lokasi:** kolom cari desa/kecamatan atau tempel koordinat; peta satelit zoom ke lokasi.
2. **Gambar batas:** pilih cara: ketuk titik sudut (Terra Draw, bisa geser dan hapus titik), unggah KML/GeoJSON/GPX, atau "rekam di lapangan pakai app" (QR untuk unduh app). Panel samping menampilkan luas (ha) dan keliling (m) secara langsung. Validasi: poligon tertutup, tidak memotong diri sendiri, 60 m²–1.000 ha (kapling perumahan sampai kebun), di Riau (MVP).
3. **Konfirmasi:** beri nama petak, lihat ringkasan, tombol "Simpan dan cek risiko".

Setelah simpan, sistem langsung menjalankan pengecekan tumpang tindih (gratis) dan menawarkan Cek Kebun lengkap.

### W10. Hasil Cek Kebun `/akun/cek/{id}`

- **Saat berjalan:** progres per lapisan (kawasan hutan, PIPPIB, titik api, deforestasi), perkiraan 1–3 menit, boleh ditinggal (notifikasi saat selesai).
- **Selesai:** label besar, kalimat ringkas ("Petak tidak beririsan dengan kawasan hutan; batas terdekat 1,2 km"), peta dengan lapisan yang relevan dinyalakan, tabel per lapisan (hasil, luas irisan, jarak, sumber + tanggal data), disclaimer, tombol unduh PDF dan bagikan.
- **Sebagian gagal:** lapisan bertanda "tidak tersedia", label minimal kuning, tombol "cek ulang gratis".

### W11. Buat/ubah iklan `/akun/iklan/baru?petak={id}`

Form satu halaman, dibagi kartu: (1) harga total atau per ha, nego/tidak; (2) data lahan: jenis, tahun tanam, jumlah pokok, hasil panen per bulan, unggah nota panen; (3) legalitas: jenis surat, atas nama penjual atau tidak, unggah foto surat (otomatis diburamkan); (4) foto 3–20 buah, drag untuk urutan, peringatan untuk foto tanpa lokasi atau di luar petak; (5) deskripsi bebas 2.000 karakter; (6) pratinjau kartu dan halaman detail; (7) tombol Terbitkan. Iklan aktif 60 hari, bisa diperpanjang.

### W12. Iklan saya `/akun/iklan`

Daftar iklan per status (Draf, Tayang, Ditinjau, Terjual, Kedaluwarsa, Diturunkan) dengan statistik (dilihat, klik WA, disimpan) dan aksi (ubah, tandai terjual, perpanjang, jadikan unggulan).

### W13. Checkout `/bayar/{order}`

Ringkasan item (laporan, unggulan, paket), harga, pilihan metode (QRIS, virtual account, e-wallet, kartu) lewat Midtrans/Xendit, halaman status (menunggu, berhasil, gagal, kedaluwarsa) dengan polling dan webhook.

### W14. Pesanan dan tagihan `/akun/pesanan`

Riwayat pembayaran, unduh kuitansi PDF, sisa kuota laporan, status paket agen dan tanggal perpanjangan.

### W15. Pencarian tersimpan dan favorit `/akun/simpanan`

Daftar petak favorit dan pencarian tersimpan dengan sakelar alert WhatsApp/email.

### W16. Pengaturan `/akun/pengaturan`

Profil, foto, username, wilayah kerja (agen), nomor WhatsApp (ganti dengan OTP), notifikasi, verifikasi KTP (tahap 3), unduh data saya, hapus akun.

## Panel admin `/admin`

Dibangun dengan Filament (Laravel) supaya cepat. Hanya peran admin dan moderator, wajib 2FA, setiap aksi tercatat di log audit.

| Halaman | Isi dan aksi |
| --- | --- |
| A1. Ringkasan | Pengguna baru, petak baru, iklan baru, laporan berbayar, pendapatan hari/minggu/bulan, antrean moderasi, status job Cek Kebun (gagal, tertunda), status sumber data (Kemenhut, FIRMS, Whisp: hidup/mati, waktu respons) |
| A2. Antrean moderasi | Iklan baru dari akun < 30 hari, iklan dengan petak tumpang tindih > 20%, iklan dilaporkan. Aksi: setujui, minta revisi (dengan alasan), turunkan, blokir pengguna |
| A3. Tumpang tindih | Pasangan petak beririsan, peta keduanya berdampingan, persen irisan, pemilik. Aksi: tandai wajar (petak sama milik orang sama), hubungi, turunkan |
| A4. Iklan | Cari dan saring semua iklan, ubah status, lihat riwayat perubahan |
| A5. Petak | Cari petak, lihat geometri dan jejak GPS mentah, naikkan tingkat verifikasi (setelah cocok dengan dokumen), cek ulang |
| A6. Cek Kebun | Daftar job, ulangi job gagal, lihat respons mentah per lapisan, versi data |
| A7. Pengguna | Profil, peran, status (aktif/dibatasi/diblokir), riwayat login, pesanan, verifikasi KTP (tahap 3) |
| A8. Laporan penyalahgunaan | Laporan dari pengguna, status, tindak lanjut |
| A9. Pesanan dan pembayaran | Transaksi, status gateway, refund manual, ekspor CSV untuk pajak |
| A10. Konten | FAQ, halaman statis, teks disclaimer, template pesan WhatsApp |
| A11. Pengaturan sistem | Ambang label (persen irisan, jarak buffer), harga produk, batas iklan gratis, wilayah aktif, sakelar fitur |
| A12. Log audit | Siapa mengubah apa dan kapan, tidak bisa dihapus |

## Halaman statis, SEO, dan keadaan khusus

### W17–W23. Halaman statis

| Halaman | URL | Isi |
| --- | --- | --- |
| W17. Cek Kebun (produk) | `/cek-kebun` | Apa yang dicek, contoh laporan, batasan data, harga, tombol "Cek sekarang" (ke W9 dalam mode cek mandiri) |
| W18. Harga | `/harga` | Tabel produk dan paket agen |
| W19. Cara kerja label | `/metodologi` | Sumber data, skala, aturan merah/kuning/hijau, tanggal pembaruan data |
| W20. Tentang | `/tentang` | Misi, tim, kontak |
| W21. Syarat dan ketentuan | `/syarat` | Status platform sebagai pengiklan, larangan, disclaimer |
| W22. Kebijakan privasi | `/privasi` | Data yang dikumpulkan, dasar pemrosesan (UU PDP), hak pengguna, cara hapus akun |
| W23. Halaman wilayah | `/kebun-sawit-dijual/{kabupaten}` | Halaman SEO per kabupaten: jumlah petak, harga rata-rata per ha, peta, kartu iklan |

**SEO:** render server untuk halaman publik, judul dan deskripsi unik per petak ("Kebun sawit 4,2 ha di Kampar, Rp620 jt"), data terstruktur schema.org `RealEstateListing`, sitemap.xml otomatis per kabupaten dan per petak, kanonik untuk W3/W4, halaman wilayah W23 sebagai pintu masuk organik.

**Keadaan khusus (wajib dirancang untuk setiap halaman berdata):**

| Keadaan | Perlakuan |
| --- | --- |
| Memuat | Skeleton sesuai bentuk konten; peta tampil dulu, petak menyusul |
| Kosong | Ilustrasi kecil + kalimat apa yang bisa dilakukan + satu tombol aksi |
| Error jaringan | Pesan singkat + tombol coba lagi; data terakhir tetap tampil kalau ada |
| Tidak ditemukan (404) | Iklan dihapus/terjual: tampilkan "Petak ini sudah tidak tersedia" + petak serupa |
| Tidak berhak (403) | Ajak masuk atau kembali |
| Pemeliharaan | Halaman status dengan perkiraan waktu |
| Sumber data mati | Banner kuning di W10/W17: "Data kawasan hutan sementara tidak bisa diakses" |
