<?php

namespace App\Services\CekKebun;

use App\Models\RiskCheck;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Jalankan semua lapisan untuk satu pemeriksaan. Satu lapisan gagal = "unavailable", tidak membatalkan yang lain. */
class CekKebun
{
    public function __construct(private KemenhutClient $kemenhut) {}

    /** @return array<int, array> temuan per lapisan */
    public function run(RiskCheck $check): array
    {
        $g = $this->grid($check);
        $layers = config('petak.kemenhut.layers');
        $findings = [];

        foreach (['kawasan_hutan', 'pippib', 'deforestasi', 'titik_api'] as $layer) {
            try {
                $findings[] = ['layer' => $layer, 'status' => 'ok', 'fetched_at' => now()] + match ($layer) {
                    'kawasan_hutan' => $this->palette($g, $layers['kawasan_hutan'], $layers['kawasan_hutan']['forest_classes']),
                    'pippib' => $this->palette($g, $layers['pippib'], null),
                    'deforestasi' => $this->deforestasi($g, $layers['deforestasi']['services']),
                    'titik_api' => $this->hotspots($check),
                };
            } catch (Throwable $e) {
                Log::warning("Cek Kebun {$check->id}: lapisan $layer gagal", ['error' => $e->getMessage()]);
                $findings[] = ['layer' => $layer, 'status' => 'unavailable', 'detail' => ['error' => $e->getMessage()]];
            }
        }

        return $findings;
    }

    /** Kotak gambar: petak + buffer, resolusi menyesuaikan ukuran petak. */
    private function grid(RiskCheck $check): array
    {
        $buffer = config('petak.rules.near_m') + 100;
        $r = DB::selectOne(<<<'SQL'
            SELECT ST_XMin(e) AS minx, ST_YMin(e) AS miny, ST_XMax(e) AS maxx, ST_YMax(e) AS maxy,
                   ST_Area(geom_snapshot::geography) AS area_m2, ST_AsGeoJSON(geom_snapshot, 7) AS geojson
            FROM (SELECT geom_snapshot, ST_Buffer(geom_snapshot::geography, ?)::geometry AS e FROM risk_checks WHERE id = ?) t
            SQL, [$buffer, $check->id]);

        $lat0 = deg2rad(($r->miny + $r->maxy) / 2);
        $wm = ($r->maxx - $r->minx) * 111_320 * cos($lat0);
        $hm = ($r->maxy - $r->miny) * 110_574;
        // target ≤10 m/piksel, dan petak kecil tetap selebar ±100 piksel; dibatasi ukuran gambar maksimal
        $res = max(max($wm, $hm) / config('petak.kemenhut.max_image_px'), min(10, sqrt($r->area_m2) / 100));

        return [
            'bbox' => [$r->minx, $r->miny, $r->maxx, $r->maxy],
            'w' => (int) ceil($wm / $res),
            'h' => (int) ceil($hm / $res),
            'polygon' => json_decode($r->geojson, true)['coordinates'],
            'area_m2' => (float) $r->area_m2,
        ];
    }

    private function palette(array $g, array $cfg, ?array $countClasses): array
    {
        $service = $cfg['services'][0];
        $img = $this->kemenhut->image($service, $g['bbox'], $g['w'], $g['h']);
        $s = RasterSampler::sample($g['polygon'], $img, $g['bbox'], RasterSampler::paletteClassifier($cfg['palette']), $countClasses);

        $share = array_map(fn ($n) => round($n / max(1, $s['inside_px']) * 100, 2), $s['classes']);
        arsort($share);
        $counted = $countClasses === null ? $share : array_intersect_key($share, array_flip($countClasses));
        $pct = min(100, round(array_sum($counted), 2));

        return $this->result($g, $pct, $s['nearest_m']) + [
            'detail' => ['classes_pct' => $share],
            'source' => $this->kemenhut->sourceUrl($service),
            'version' => $this->kemenhut->version($service),
        ];
    }

    private function deforestasi(array $g, array $services): array
    {
        $opaque = fn ($r, $gr, $b, $a) => $a >= 128 ? 'def' : null;
        $canvas = imagecreatetruecolor($g['w'], $g['h']);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));

        $periods = [];
        $versions = [];
        foreach ($services as $period => $service) {
            $img = $this->kemenhut->image($service, $g['bbox'], $g['w'], $g['h']);
            $s = RasterSampler::sample($g['polygon'], $img, $g['bbox'], $opaque, []);
            $periods[$period] = round(($s['classes']['def'] ?? 0) / max(1, $s['inside_px']) * 100, 2);
            $versions[$period] = $this->kemenhut->version($service);
            imagecopy($canvas, $img, 0, 0, 0, 0, $g['w'], $g['h']);
        }

        // Gabungan semua periode (piksel yang terdeforestasi lebih dari sekali dihitung sekali).
        $s = RasterSampler::sample($g['polygon'], $canvas, $g['bbox'], $opaque);
        $pct = round(($s['classes']['def'] ?? 0) / max(1, $s['inside_px']) * 100, 2);

        return $this->result($g, $pct, $s['nearest_m']) + [
            'detail' => ['periods_pct' => $periods],
            'source' => $this->kemenhut->sourceUrl(reset($services)),
            'version' => $versions,
        ];
    }

    private function hotspots(RiskCheck $check): array
    {
        $r = config('petak.rules');
        $latest = DB::scalar('SELECT max(acquired_on) FROM hotspots');
        if ($latest === null) {
            throw new \RuntimeException('Data titik api belum diimpor (php artisan firms:import).');
        }

        $row = DB::selectOne(<<<'SQL'
            SELECT count(*) FILTER (WHERE ST_Intersects(h.geom, c.geom_snapshot)) AS inside,
                   count(*) AS nearby,
                   min(ST_Distance(h.geom::geography, c.geom_snapshot::geography)) AS nearest_m
            FROM risk_checks c
            JOIN hotspots h ON ST_DWithin(h.geom::geography, c.geom_snapshot::geography, ?)
             AND h.acquired_on >= (current_date - make_interval(years => ?))
            WHERE c.id = ?
            SQL, [$r['hotspot_radius_m'], $r['hotspot_years'], $check->id]);

        return [
            'result' => $row->inside > 0 ? 'overlap' : ($row->nearby > 0 ? 'near' : 'clear'),
            'distance_m' => $row->nearest_m === null ? null : round((float) $row->nearest_m, 2),
            'detail' => ['inside' => (int) $row->inside, 'within_radius' => (int) $row->nearby, 'radius_m' => $r['hotspot_radius_m'], 'years' => $r['hotspot_years']],
            'source' => 'NASA FIRMS VIIRS S-NPP',
            'version' => 'sampai '.$latest,
        ];
    }

    private function result(array $g, float $pct, ?float $nearest): array
    {
        return [
            'result' => $pct > 0 ? 'overlap' : ($nearest !== null && $nearest < config('petak.rules.near_m') ? 'near' : 'clear'),
            'overlap_pct' => $pct,
            'overlap_m2' => round($pct / 100 * $g['area_m2'], 2),
            'distance_m' => $nearest === null ? null : round($nearest, 2),
        ];
    }
}
