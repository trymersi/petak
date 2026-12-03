# Layar Android dan iOS

Satu kode Flutter untuk Android dan iOS. Spesifikasi per layar, siap dijadikan rancangan desain.

## Peran app, platform, dan navigasi

App ada karena dua hal yang tidak bisa dilakukan web dengan baik: **merekam batas petak dengan GPS sambil berjalan** dan **memotret dengan lokasi terkunci**. Fitur lain mengikuti web supaya pengguna tidak perlu pindah perangkat.

| Aspek | Keputusan |
| --- | --- |
| Framework | Flutter 3.x, satu kode Android + iOS, state Riverpod, peta `maplibre_gl` |
| Minimum OS | Android 8.0 (API 26), iOS 15 |
| Login | OTP WhatsApp saja (tanpa login sosial, sehingga Sign in with Apple tidak wajib) |
| Penyimpanan lokal | SQLite (drift) untuk jejak GPS dan draf iklan yang belum terkirim |
| Push | Firebase Cloud Messaging (Android) + APNs lewat FCM (iOS) |
| Tautan | App Links (Android) dan Universal Links (iOS) untuk `/petak/*` dan `/p/*`, jadi link dari WhatsApp membuka app kalau terpasang |

**Perbedaan Android dan iOS yang harus dirancang:**

- **Izin lokasi:** Android meminta "saat aplikasi dipakai" + izin layanan latar depan (foreground service) dengan notifikasi tetap selama merekam. iOS meminta "Saat Menggunakan App" dan memakai indikator lokasi biru; rekam tetap jalan saat layar terkunci dengan mode background location.
- **Kamera dan galeri:** iOS meminta izin "foto terbatas"; app harus tetap jalan kalau pengguna hanya memberi akses sebagian.
- **Tombol kembali:** Android punya tombol/gestur kembali sistem; di layar rekam GPS, kembali harus memunculkan konfirmasi "Hentikan rekaman?".
- **Pembayaran:** laporan dan iklan unggulan adalah layanan untuk transaksi properti di dunia nyata, jadi dibayar lewat gateway (Midtrans/Xendit) di webview, bukan in-app purchase. Ini perlu dikonfirmasi ke pedoman Apple dan Google sebelum rilis.
- **Tampilan:** ikuti pola platform untuk lembar bawah, dialog, dan pemilih tanggal (Material 3 di Android, gaya Cupertino di iOS untuk dialog sistem).

**Navigasi tab bawah (5 tab):**

1. **Cari:** peta + daftar (M4).
2. **Simpanan:** favorit dan pencarian tersimpan.
3. **+ (tombol tengah):** gambar/rekam petak baru (M7).
4. **Petak Saya:** petak, iklan, hasil cek.
5. **Akun:** profil, pesanan, pengaturan.

## Layar masuk, peta, dan detail

### M1. Splash dan pengecekan versi

Logo di atas warna primer. Di belakang layar: cek versi minimum ke API (`/app/config`); versi usang menampilkan layar "Perbarui aplikasi" dengan tombol ke toko.

### M2. Onboarding (3 layar, bisa dilewati)

1. "Lihat batas lahan, bukan cuma titik": ilustrasi petak di peta.
2. "Cek risiko kawasan hutan sebelum membeli": ilustrasi label.
3. "Rekam batas kebunmu sambil berjalan": ilustrasi GPS.

Tombol "Mulai" ke M4 tanpa login. Login baru diminta saat aksi yang butuh akun (simpan, pasang iklan, beli laporan).

### M3. Masuk/daftar

Sama dengan W6: nomor WhatsApp → OTP 6 digit (isi otomatis dari SMS di Android lewat SMS Retriever; iOS memakai saran kode dari keyboard) → nama + peran untuk pengguna baru. Lembar bawah modal, sehingga pengguna kembali ke layar asal setelah masuk.

### M4. Cari (peta)

- Peta layar penuh, kolom cari lokasi di atas, chip filter yang bisa digeser (Harga, Luas, Label, Jenis, Surat, Lainnya).
- Lembar bawah tiga posisi: tertutup (jumlah hasil), setengah (3 kartu), penuh (daftar).
- Tombol mengambang: lapisan peta, lokasi saya.
- Ketuk petak: kartu ringkas melayang di bawah; ketuk kartu ke M6.
- Filter lengkap (M5) terbuka sebagai layar penuh.

### M5. Filter

Semua filter dari W2, dengan slider rentang untuk harga dan luas, tombol "Terapkan (n hasil)" dan "Atur ulang". Opsi "Simpan pencarian ini" dengan sakelar alert.

### M6. Detail petak

Urutan konten sama dengan W3, disesuaikan untuk satu kolom: galeri geser penuh lebar, harga, peta petak (ketuk untuk layar peta penuh dengan lapisan), kartu Cek Kebun, data kebun, legalitas, penjual, riwayat, petak serupa. Bar aksi tetap di bawah: WhatsApp (utama), Simpan, Bagikan (lembar berbagi sistem), menu titik tiga (Laporkan).

### M6a. Laporan Cek Kebun

Versi app dari W10: label, ringkasan, peta, tabel lapisan, disclaimer, tombol "Simpan PDF" (ke Files/Download) dan "Bagikan".

## Layar membuat petak dan iklan

### M7. Pilih cara membuat petak

Tiga kartu: **Rekam sambil berjalan** (disarankan, dapat badge "Direkam GPS"), **Gambar di peta**, **Impor file** (KML/GPX/GeoJSON dari Files). Di bawahnya daftar draf yang belum selesai.

### M8. Rekam GPS keliling (layar paling penting)

**Sebelum mulai:** layar persiapan dengan tiga cek otomatis: izin lokasi diberikan, GPS akurasi ≤ 10 m (indikator merah/kuning/hijau), baterai > 20%. Tips singkat: "Berdiri di salah satu sudut kebun, lalu jalan menyusuri batas."

**Saat merekam:**

- Peta satelit mengikuti posisi; jejak tergambar sebagai garis tebal; titik awal bertanda bendera.
- Panel bawah: jarak ditempuh (m), luas sementara (ha, kalau garis ditutup ke titik awal), akurasi sekarang, durasi.
- Tombol: **Tandai sudut** (menambah titik sudut eksplisit), **Jeda/Lanjut**, **Selesai**.
- Rekaman tetap berjalan saat layar terkunci; Android menampilkan notifikasi tetap "Merekam batas petak".
- Saat posisi kembali dalam 15 m dari titik awal, app menawarkan "Tutup petak di sini?".

**Aturan teknis rekaman:**

| Parameter | Nilai awal |
| --- | --- |
| Interval titik | Setiap 1 detik atau setiap 2 m bergerak |
| Titik ditolak | Akurasi > 15 m, atau lompatan > 30 m dalam 1 detik |
| Peringatan kecepatan | > 15 km/jam (kemungkinan naik kendaraan) |
| Deteksi lokasi palsu | Android: flag mock location; keduanya: lompatan tidak wajar. Rekaman tetap disimpan tapi tidak dapat badge "Direkam GPS" |
| Penyederhanaan | Douglas–Peucker toleransi 1 m, titik sudut yang ditandai tidak boleh hilang |
| Penyimpanan | Setiap titik langsung ke SQLite lokal; aman kalau app tertutup atau HP mati |
| Unggah | Saat ada sinyal; jejak mentah + poligon hasil + metadata perangkat |

**Setelah selesai (M8a, tinjau):** peta poligon hasil, luas dan keliling, akurasi rata-rata, opsi rapikan (geser/hapus titik), tombol "Simpan petak". Kalau tidak ada sinyal: "Tersimpan di HP, akan dikirim otomatis".

### M9. Gambar di peta

Ketuk untuk menambah titik sudut, seret untuk memindah, ketuk lama untuk menghapus, tombol batal/ulang. Kaca pembesar muncul di atas jari saat menyeret supaya titik presisi.

### M10. Pasang iklan (langkah demi langkah)

Isi sama dengan W11, dipecah jadi 6 langkah dengan indikator progres: (1) harga, (2) data lahan, (3) legalitas, (4) foto, (5) deskripsi, (6) pratinjau dan terbitkan. Draf tersimpan otomatis di setiap langkah.

### M11. Kamera berlokasi

Kamera di dalam app (bukan kamera sistem) supaya koordinat dan waktu terkunci saat foto diambil. Overlay kecil: koordinat, akurasi, dan status "di dalam petak" (hijau) atau "di luar petak" (merah). Foto dari galeri tetap boleh, tapi tanpa badge berlokasi.

## Layar akun dan pengelolaan

| Layar | Isi | Padanan web |
| --- | --- | --- |
| M12. Petak Saya | Tab: Petak, Iklan, Hasil Cek. Kartu dengan status, label, dan aksi cepat (buat iklan, cek ulang, bagikan). Draf rekaman yang belum terkirim tampil paling atas dengan status unggah | W8, W12 |
| M13. Detail iklan saya | Statistik (dilihat, klik WA, disimpan per hari), ubah, tandai terjual, perpanjang, jadikan unggulan | W12 |
| M14. Simpanan | Favorit dan pencarian tersimpan dengan sakelar alert | W15 |
| M15. Notifikasi | Daftar notifikasi dalam app: cek selesai, iklan disetujui/ditolak, petak baru sesuai pencarian, iklan hampir kedaluwarsa, pembayaran berhasil | — |
| M16. Akun | Foto, nama, peran, badge; menu: Pesanan, Paket, Pengaturan, Bantuan (WhatsApp CS), Syarat, Privasi, Keluar | W7 |
| M17. Pesanan dan pembayaran | Riwayat, kuitansi, sisa kuota; pembayaran membuka webview gateway lalu kembali lewat deep link | W13, W14 |
| M18. Pengaturan | Profil, nomor WA, preferensi notifikasi per jenis, bahasa (Indonesia dulu), mode data hemat (citra satelit resolusi rendah) | W16 |
| M19. Hapus akun | Wajib ada di dalam app (syarat App Store dan Google Play). Konfirmasi dengan OTP, penjelasan data yang dihapus dan yang disimpan karena kewajiban hukum (transaksi), masa tenggang 14 hari | W16 |

## Izin, offline, push, dan syarat toko

**Izin diminta tepat saat dibutuhkan, selalu didahului layar penjelasan:**

| Izin | Kapan diminta | Android | iOS |
| --- | --- | --- | --- |
| Lokasi saat dipakai | Tombol "lokasi saya" atau mulai rekam | `ACCESS_FINE_LOCATION` | `NSLocationWhenInUseUsageDescription` |
| Lokasi latar | Mulai rekam GPS | Foreground service tipe `location` + `FOREGROUND_SERVICE_LOCATION` | Background Modes: Location updates; teks izin menjelaskan rekam batas |
| Kamera | Buka kamera berlokasi | `CAMERA` | `NSCameraUsageDescription` |
| Foto | Pilih dari galeri | Photo Picker (tanpa izin luas) | `NSPhotoLibraryUsageDescription`, dukung akses terbatas |
| Notifikasi | Setelah aksi pertama yang butuh notifikasi (misalnya beli cek) | `POST_NOTIFICATIONS` (Android 13+) | Izin push standar |

**Offline:** rekaman GPS, draf petak, dan draf iklan berfungsi penuh tanpa sinyal dan dikirim otomatis lewat antrean unggah (WorkManager di Android, background task di iOS). Peta dan pencarian butuh koneksi; tile yang pernah dibuka di-cache untuk dibuka ulang.

**Push notification:** cek selesai, iklan disetujui/ditolak, alert pencarian, pembayaran berhasil, iklan hampir kedaluwarsa (H-7). Setiap notifikasi membuka layar terkait lewat deep link.

**Syarat toko yang berdampak pada desain:**

- Hapus akun di dalam app (M19).
- Halaman kebijakan privasi bisa diakses dari app dan dari listing toko.
- Formulir Data Safety (Google Play) dan Privacy Nutrition Label (App Store): lokasi presisi, foto, nomor telepon, data pembayaran lewat pihak ketiga.
- Akses lokasi latar di Google Play wajib dijelaskan dengan video demo saat review; fitur rekam GPS harus jelas di listing.
- Akun demo untuk reviewer Apple dan Google (nomor dan OTP tetap khusus reviewer).
- Konten buatan pengguna (iklan) wajib punya tombol laporkan dan blokir, serta moderasi.
