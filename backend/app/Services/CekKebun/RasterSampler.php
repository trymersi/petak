<?php

namespace App\Services\CekKebun;

use GdImage;

/**
 * Hitung irisan petak dengan lapisan peta yang berbentuk gambar.
 *
 * Gambar harus berproyeksi EPSG:4326 (imageSR=4326), sehingga piksel ↔ koordinat linear.
 * Setiap piksel diberi kelas lewat $classify(r, g, b, alpha) → ?string (null = bukan apa-apa).
 * Poligon diisi per baris piksel dengan aturan genap-ganjil (lubang dan multipoligon ikut benar).
 */
class RasterSampler
{
    /**
     * @param  array  $multipolygon  koordinat GeoJSON MultiPolygon: [[[ [lon,lat], ... ]]]
     * @param  array  $bbox  [minLon, minLat, maxLon, maxLat] gambar
     * @param  callable(int,int,int,int):?string  $classify
     * @param  string[]|null  $countForDistance  kelas yang dihitung jaraknya (null = semua)
     * @return array{inside_px:int, classes:array<string,int>, nearest_m:?float}
     */
    public static function sample(array $multipolygon, GdImage $img, array $bbox, callable $classify, ?array $countForDistance = null): array
    {
        $w = imagesx($img);
        $h = imagesy($img);
        [$minX, $minY, $maxX, $maxY] = $bbox;
        $dx = ($maxX - $minX) / $w;
        $dy = ($maxY - $minY) / $h;

        // Meter per derajat di lintang tengah (cukup akurat untuk area beberapa km).
        $lat0 = deg2rad(($minY + $maxY) / 2);
        $mx = 111_320 * cos($lat0);
        $my = 110_574;

        $edges = [];
        foreach ($multipolygon as $polygon) {
            foreach ($polygon as $ring) {
                for ($i = 0, $n = count($ring) - 1; $i < $n; $i++) {
                    $edges[] = [$ring[$i][0], $ring[$i][1], $ring[$i + 1][0], $ring[$i + 1][1]];
                }
            }
        }

        // Klasifikasi semua piksel. Disimpan sebagai string 1 byte/piksel per baris supaya hemat memori:
        // $cls: chr(0) = tanpa kelas, chr(i+1) = kelas ke-i; $inside: '1' = di dalam petak.
        $names = [];
        $cls = [];
        $inside = [];
        $insidePx = 0;
        $classes = [];
        for ($y = 0; $y < $h; $y++) {
            $lat = $maxY - ($y + 0.5) * $dy;
            $spans = self::spans($edges, $lat, $minX, $dx, $w);
            $rowCls = str_repeat("\0", $w);
            $rowIn = str_repeat('0', $w);
            foreach ($spans as [$a, $b]) {
                $rowIn = substr_replace($rowIn, str_repeat('1', $b - $a + 1), $a, $b - $a + 1);
            }
            for ($x = 0; $x < $w; $x++) {
                $c = imagecolorat($img, $x, $y);
                // GD: alpha 0 = opak, 127 = transparan
                $k = $classify(($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF, 255 - ((($c >> 24) & 0x7F) * 2));
                if ($k === null) {
                    continue;
                }
                $i = $names[$k] ??= count($names) + 1;
                $rowCls[$x] = chr($i);
                if ($rowIn[$x] === '1') {
                    $classes[$k] = ($classes[$k] ?? 0) + 1;
                }
            }
            $insidePx += substr_count($rowIn, '1');
            $cls[] = $rowCls;
            $inside[] = $rowIn;
        }

        // Jarak terdekat dari petak ke piksel berkelas di luar petak.
        // Cukup periksa piksel tepi kelompok (tetangganya bukan kelas itu) supaya tidak O(piksel × sisi).
        $wanted = [];
        foreach ($names as $k => $i) {
            if ($countForDistance === null || in_array($k, $countForDistance, true)) {
                $wanted[chr($i)] = true;
            }
        }
        $hit = fn (int $x, int $y) => isset($wanted[$cls[$y][$x]]);

        $nearest = null;
        $wantedInside = array_filter(array_keys($classes), fn ($k) => isset($wanted[chr($names[$k])]));
        if ($wantedInside) {
            $nearest = 0.0;
        } elseif ($wanted) {
            for ($y = 0; $y < $h; $y++) {
                for ($x = 0; $x < $w; $x++) {
                    if ($inside[$y][$x] === '1' || ! $hit($x, $y)) {
                        continue;
                    }
                    $edge = $x === 0 || $y === 0 || $x === $w - 1 || $y === $h - 1
                        || ! $hit($x - 1, $y) || ! $hit($x + 1, $y) || ! $hit($x, $y - 1) || ! $hit($x, $y + 1);
                    if (! $edge) {
                        continue;
                    }
                    $d = self::distanceToEdges($minX + ($x + 0.5) * $dx, $maxY - ($y + 0.5) * $dy, $edges, $mx, $my);
                    $nearest = $nearest === null ? $d : min($nearest, $d);
                }
            }
        }

        return ['inside_px' => $insidePx, 'classes' => $classes, 'nearest_m' => $nearest];
    }

    /** Pasangan [xAwal, xAkhir] piksel yang ada di dalam poligon pada baris lintang $lat. */
    private static function spans(array $edges, float $lat, float $minX, float $dx, int $w): array
    {
        $xs = [];
        foreach ($edges as [$x1, $y1, $x2, $y2]) {
            if (($y1 > $lat) !== ($y2 > $lat)) {
                $xs[] = $x1 + ($lat - $y1) * ($x2 - $x1) / ($y2 - $y1);
            }
        }
        sort($xs);
        $spans = [];
        for ($i = 0; $i + 1 < count($xs); $i += 2) {
            // pusat piksel x berada di minX + (x + 0.5) dx
            $a = (int) ceil(($xs[$i] - $minX) / $dx - 0.5);
            $b = (int) floor(($xs[$i + 1] - $minX) / $dx - 0.5);
            if ($b >= 0 && $a < $w && $a <= $b) {
                $spans[] = [max(0, $a), min($w - 1, $b)];
            }
        }

        return $spans;
    }

    private static function distanceToEdges(float $px, float $py, array $edges, float $mx, float $my): float
    {
        $best = INF;
        foreach ($edges as [$x1, $y1, $x2, $y2]) {
            // ke meter, relatif terhadap titik
            $ax = ($x1 - $px) * $mx;
            $ay = ($y1 - $py) * $my;
            $bx = ($x2 - $px) * $mx;
            $by = ($y2 - $py) * $my;
            $vx = $bx - $ax;
            $vy = $by - $ay;
            $len2 = $vx * $vx + $vy * $vy;
            $t = $len2 > 0 ? max(0, min(1, -($ax * $vx + $ay * $vy) / $len2)) : 0;
            $best = min($best, hypot($ax + $t * $vx, $ay + $t * $vy));
        }

        return $best;
    }

    /** Pengklasifikasi warna terdekat dari palet; piksel transparan atau terlalu jauh = null. */
    public static function paletteClassifier(array $palette, int $tolerance = 60): callable
    {
        return function (int $r, int $g, int $b, int $a) use ($palette, $tolerance): ?string {
            if ($a < 128) {
                return null;
            }
            $best = null;
            $bestD = $tolerance * $tolerance;
            foreach ($palette as $name => [$pr, $pg, $pb]) {
                $d = ($r - $pr) ** 2 + ($g - $pg) ** 2 + ($b - $pb) ** 2;
                if ($d <= $bestD) {
                    $best = $name;
                    $bestD = $d;
                }
            }

            return $best;
        };
    }
}
