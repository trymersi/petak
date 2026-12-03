<?php

namespace App\Services;

use App\Services\CekKebun\KemenhutClient;
use GdImage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Gambar peta statis petak di atas citra satelit (untuk pratinjau link dan PDF), dibuat di server dengan GD.
 * Kalau citra atau lapisan gagal diambil, gambar tetap jadi dengan latar polos.
 */
class StaticMap
{
    public const COLORS = ['green' => [34, 197, 94], 'yellow' => [245, 158, 11], 'red' => [239, 68, 68], null => [255, 255, 255]];

    public function __construct(private KemenhutClient $kemenhut) {}

    /**
     * @param  array  $multipolygon  koordinat GeoJSON MultiPolygon
     * @param  array{0:float,1:float}[]  $points  titik api [[lon, lat], ...]
     */
    public function render(array $multipolygon, ?string $label, int $w, int $h, bool $withKawasan = false, array $points = [], int $bottomPad = 0): GdImage
    {
        // $bottomPad: piksel di bawah yang akan ditutup teks; petak dipaskan di area atasnya.
        $bbox = $this->bbox($multipolygon, $w, $h - $bottomPad);
        $bbox[1] -= ($bbox[3] - $bbox[1]) * $bottomPad / ($h - $bottomPad);
        $img = imagecreatetruecolor($w, $h);
        imagealphablending($img, true);
        imagefill($img, 0, 0, imagecolorallocate($img, 71, 102, 62));

        if ($sat = $this->satellite($bbox, $w, $h)) {
            imagecopy($img, $sat, 0, 0, 0, 0, $w, $h);
        }

        if ($withKawasan) {
            try {
                $over = $this->kemenhut->image('Peta_Interaktif_2026/KWSHUTAN_AR_250K', $bbox, $w, $h, [
                    'layerDefs' => '{"0":"FUNGSIKWS NOT IN (100700,500100,500300)"}',
                ]);
                // Tempel ±45% transparan; piksel kosong dilewati (imagefilter alpha tidak bisa diandalkan).
                for ($y = 0; $y < $h; $y++) {
                    for ($x = 0; $x < $w; $x++) {
                        $c = imagecolorat($over, $x, $y);
                        if ((($c >> 24) & 0x7F) < 100) {
                            imagesetpixel($img, $x, $y, ($c & 0xFFFFFF) | (70 << 24));
                        }
                    }
                }
            } catch (Throwable) {
                // lapisan tidak tersedia: peta tetap dibuat tanpa kawasan
            }
        }

        [$r, $g, $b] = self::COLORS[$label] ?? self::COLORS[null];
        $fill = imagecolorallocatealpha($img, $r, $g, $b, 95);
        $line = imagecolorallocate($img, $r, $g, $b);
        $px = fn ($c) => [
            (int) round(($c[0] - $bbox[0]) / ($bbox[2] - $bbox[0]) * $w),
            (int) round(($bbox[3] - $c[1]) / ($bbox[3] - $bbox[1]) * $h),
        ];

        imagesetthickness($img, max(3, (int) round($w / 300)));
        foreach ($multipolygon as $polygon) {
            $pts = [];
            foreach (array_slice($polygon[0], 0, -1) as $c) {
                array_push($pts, ...$px($c));
            }
            if (count($pts) >= 6) {
                imagefilledpolygon($img, $pts, $fill);
                imagepolygon($img, $pts, $line);
            }
        }

        imagesetthickness($img, 2);
        $dot = imagecolorallocate($img, 234, 88, 12);
        $white = imagecolorallocate($img, 255, 255, 255);
        foreach ($points as $p) {
            [$x, $y] = $px($p);
            imagefilledellipse($img, $x, $y, 16, 16, $white);
            imagefilledellipse($img, $x, $y, 11, 11, $dot);
        }

        return $img;
    }

    /** Kotak petak + jarak tepi 40%, disesuaikan dengan rasio gambar (meter, bukan derajat). */
    private function bbox(array $multipolygon, int $w, int $h): array
    {
        $xs = $ys = [];
        foreach ($multipolygon as $polygon) {
            foreach ($polygon[0] as [$x, $y]) {
                $xs[] = $x;
                $ys[] = $y;
            }
        }
        $cx = (min($xs) + max($xs)) / 2;
        $cy = (min($ys) + max($ys)) / 2;
        $k = cos(deg2rad($cy));
        $halfW = max((max($xs) - min($xs)) * $k, 0.002) * 0.7;   // dalam "derajat lintang"
        $halfH = max(max($ys) - min($ys), 0.002) * 0.7;
        if ($halfW / $halfH > $w / $h) {
            $halfH = $halfW * $h / $w;
        } else {
            $halfW = $halfH * $w / $h;
        }

        return [$cx - $halfW / $k, $cy - $halfH, $cx + $halfW / $k, $cy + $halfH];
    }

    private function satellite(array $bbox, int $w, int $h): ?GdImage
    {
        $params = [
            'bbox' => implode(',', array_map(fn ($v) => round($v, 6), $bbox)),
            'bboxSR' => 4326, 'imageSR' => 4326, 'size' => "$w,$h", 'format' => 'jpg', 'f' => 'image',
        ];
        $key = 'sat:'.sha1(json_encode($params));
        try {
            $jpg = Cache::remember($key, now()->addDays(30), function () use ($params) {
                $res = Http::timeout(30)->get('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/export', $params);
                if (! $res->successful() || ! str_starts_with((string) $res->header('Content-Type'), 'image/')) {
                    throw new \RuntimeException('citra gagal');
                }

                return $res->body();
            });

            return imagecreatefromstring($jpg) ?: null;
        } catch (Throwable) {
            return null;
        }
    }
}
