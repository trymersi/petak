<?php

namespace Tests\Unit;

use App\Services\CekKebun\RasterSampler;
use PHPUnit\Framework\TestCase;

class RasterSamplerTest extends TestCase
{
    private const BBOX = [0.0, 0.0, 0.01, 0.01]; // ±1,1 km persegi, 100×100 piksel → ±11 m/piksel

    private const PALETTE = ['konservasi' => [173, 63, 255], 'apl' => [255, 255, 255]];

    /** Gambar 100×100: separuh kiri ungu (konservasi), separuh kanan putih (APL). */
    private function halfImage(): \GdImage
    {
        $img = imagecreatetruecolor(100, 100);
        imagefilledrectangle($img, 0, 0, 49, 99, imagecolorallocate($img, 173, 63, 255));
        imagefilledrectangle($img, 50, 0, 99, 99, imagecolorallocate($img, 255, 255, 255));

        return $img;
    }

    private static function box(float $x1, float $y1, float $x2, float $y2): array
    {
        return [[$x1, $y1], [$x2, $y1], [$x2, $y2], [$x1, $y2], [$x1, $y1]];
    }

    public function test_overlap_share_for_parcel_covering_both_halves(): void
    {
        $s = RasterSampler::sample([[self::box(0, 0, 0.01, 0.01)]], $this->halfImage(), self::BBOX,
            RasterSampler::paletteClassifier(self::PALETTE), ['konservasi']);

        $this->assertSame(10_000, $s['inside_px']);
        $this->assertSame(5_000, $s['classes']['konservasi']);
        $this->assertSame(0.0, $s['nearest_m']);
    }

    public function test_distance_to_class_outside_parcel(): void
    {
        // Petak di separuh kanan, mulai x=0.006; tepi ungu (pusat piksel 49) di x=0.00495 → ±117 m.
        $s = RasterSampler::sample([[self::box(0.006, 0.002, 0.009, 0.008)]], $this->halfImage(), self::BBOX,
            RasterSampler::paletteClassifier(self::PALETTE), ['konservasi']);

        $this->assertArrayNotHasKey('konservasi', $s['classes']);
        $this->assertEqualsWithDelta(117, $s['nearest_m'], 3);
    }

    public function test_hole_is_excluded_from_parcel(): void
    {
        // Petak penuh dengan lubang tepat di separuh kiri: tidak ada ungu di dalam petak.
        $s = RasterSampler::sample([[self::box(0, 0, 0.01, 0.01), self::box(0, 0, 0.005, 0.01)]], $this->halfImage(), self::BBOX,
            RasterSampler::paletteClassifier(self::PALETTE), ['konservasi']);

        $this->assertArrayNotHasKey('konservasi', $s['classes']);
        $this->assertSame(5_000, $s['classes']['apl']);
    }

    public function test_transparent_and_unknown_colors_are_ignored(): void
    {
        $classify = RasterSampler::paletteClassifier(self::PALETTE);
        $this->assertNull($classify(173, 63, 255, 0));       // transparan
        $this->assertNull($classify(10, 10, 10, 255));       // warna lain
        $this->assertSame('konservasi', $classify(180, 70, 250, 255)); // tepi anti-alias
    }
}
