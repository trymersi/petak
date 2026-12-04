<?php

return [
    // Wilayah layanan MVP: Riau. [minLon, minLat, maxLon, maxLat]
    // ponytail: kotak batas kasar, ganti dengan poligon provinsi (tabel regions) saat wilayah bertambah.
    'coverage_bbox' => [100.0, -1.2, 103.9, 2.95],

    'parcel' => [
        'min_m2' => 60,             // kapling perumahan terkecil ±6×10 m
        'max_m2' => 10_000_000,     // 1.000 ha
        'max_points' => 5_000,
    ],

    'listing' => [
        'max_active_seller' => 3,   // iklan dasar gratis (docs/01)
        'trusted_days' => 30,       // akun lebih muda dari ini → iklan ditinjau moderator dulu
        'expire_days' => 90,
        'max_photos' => 10,
    ],

    'otp' => [
        'driver' => env('OTP_DRIVER', 'log'), // log | fonnte
        'fonnte_token' => env('FONNTE_TOKEN'),
        'ttl_minutes' => 5,
        'max_attempts' => 5,
        'lock_minutes' => 30,
    ],

    // Aturan label. Ambang awal, wajib dikalibrasi dengan petak nyata (lihat docs/01).
    'rules' => [
        'version' => '2026.2',
        'kawasan_red_pct' => 5,
        'near_m' => 500,
        'pippib_red_pct' => 1,
        'deforestasi_red_pct' => 5,
        'hotspot_radius_m' => 1_000,
        'hotspot_years' => 5,
        'konsesi_dicabut_red_pct' => 5,   // > ini → merah; > 0 → kuning
        'banjir_tinggi_pct' => 50,        // ≥ ini % petak di zona bahaya tinggi → kuning (tidak pernah merah)
    ],

    // Konsesi (PBPH) yang izinnya dicabut negara. 'match' dicocokkan ke nama PBPH di peta Kemenhut.
    'konsesi_dicabut' => [
        ['match' => 'RIAU ANDALAN', 'note' => 'Izin PBPH dicabut lewat SK Menteri Kehutanan No. 971 Tahun 2026 (19 November 2026); areal kembali dikuasai negara.'],
    ],

    // Indeks bahaya banjir InaRISK BNPB (raster 100 m, nilai 0–1; kelas BNPB: < 0,333 rendah, < 0,667 sedang, sisanya tinggi).
    'banjir' => [
        'url' => env('INARISK_BANJIR_URL', 'https://gis.bnpb.go.id/server/rest/services/inarisk/INDEKS_BAHAYA_BANJIR/ImageServer'),
        'cache_days' => 30,
    ],

    // Layanan peta Kemenhut (ArcGIS Server). Query vektor diblokir server, jadi Cek Kebun
    // membaca gambar ekspor (PNG transparan) dan menghitung piksel di dalam petak.
    'kemenhut' => [
        'base_url' => env('KEMENHUT_BASE_URL_ROOT', 'https://geoportal.planologi.kehutanan.go.id/server/rest/services'),
        'cache_days' => 30,
        'max_image_px' => 1_500,

        'layers' => [
            'kawasan_hutan' => [
                'services' => ['Peta_Interaktif_2026/KWSHUTAN_AR_250K'],
                // Warna isian dari renderer layanan (FUNGSIKWS). Kelas yang dihitung sebagai kawasan hutan
                // ada di 'forest_classes'.
                'palette' => [
                    'konservasi' => [173, 63, 255],
                    'lindung' => [2, 173, 0],
                    'produksi_tetap' => [255, 255, 0],
                    'produksi_terbatas' => [138, 242, 0],
                    'produksi_konversi' => [255, 94, 255],
                    'apl' => [255, 255, 255],
                    'tubuh_air' => [0, 197, 255],
                    'tidak_terdefinisi' => [255, 0, 0],
                ],
                'forest_classes' => ['konservasi', 'lindung', 'produksi_tetap', 'produksi_terbatas', 'produksi_konversi'],
            ],
            'pippib' => [
                'services' => ['Peta_Interaktif_2026/PIPPIB_AR_250K'],
                'palette' => [
                    'gambut' => [255, 127, 127],
                    'hutan_primer' => [0, 168, 132],
                ],
            ],
            // Setiap piksel tak transparan = deforestasi pada periode itu.
            'konsesi' => [
                // Batas areal izin pemanfaatan hutan (HTI/HPH), 1:50.000. Diisi warna lewat dynamicLayers.
                'services' => ['Peta_Interaktif_2026/PBPH_AR_50K'],
            ],
            'deforestasi' => [
                'services' => [
                    '2020-2021' => 'Deforestasi/DEFORESTASI_2020_2021_AR_250K',
                    '2021-2022' => 'DEFORESTASI_2021_2022_AR_250K',
                    '2022-2023' => 'Deforestasi/DEFORESTASI_2022_2023_AR_250K',
                    '2023-2024' => 'Peta_Interaktif_2026/DEFORESTASI_2023_2024_AR_250K',
                    '2024-2025' => 'Peta_Interaktif_2026/DEFORESTASI_2024_2025_AR_50K',
                ],
            ],
        ],
    ],

    'firms' => [
        // Arsip tahunan per negara, publik tanpa MAP_KEY.
        'country_url' => 'https://firms.modaps.eosdis.nasa.gov/data/country/viirs-snpp/{year}/viirs-snpp_{year}_Indonesia.csv',
    ],
];
