<?php

namespace App\Services\CekKebun;

use App\Models\RiskCheck;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Jalankan semua lapisan untuk satu pemeriksaan. Satu lapisan gagal = "unavailable", tidak membatalkan yang lain. */
class CekKebun
{
    /** Lapisan informasi: gagal diambil tidak menghalangi label hijau (lihat RiskRules). */
    public const INFO_LAYERS = ['banjir'];

    public function __construct(private KemenhutClient $kemenhut) {}

    /** @return array<int, array> temuan per lapisan */
    public function run(RiskCheck $check): array
    {
        $g = $this->grid($check);
        $layers = config('petak.kemenhut.layers');
        $findings = [];

        foreach (['kawasan_hutan', 'pippib', 'deforestasi', 'konsesi', 'titik_api', 'banjir'] as $layer) {
            try {
                $findings[] = ['layer' => $layer, 'status' => 'ok', 'fetched_at' => now()] + match ($layer) {
                    'kawasan_hutan' => $this->palette($g, $layers['kawasan_hutan'], $layers['kawasan_hutan']['forest_classes']),
                    'pippib' => $this->palette($g, $layers['pippib'], null),
                    'deforestasi' => $this->deforestasi($g, $layers['deforestasi']['services']),
                    'konsesi' => $this->konsesi($g, $layers['konsesi']['services'][0]),
                    'banjir' => $this->banjir($check),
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

    /**
     * Areal izin PBPH (HTI/HPH). Peta aslinya hanya garis batas, jadi diminta ulang berisi warna (dynamicLayers):
     * sekali untuk semua izin, sekali khusus izin yang dicabut. Nama perusahaan dan SK dari `identify`.
     */
    private function konsesi(array $g, string $service): array
    {
        $fill = fn (?string $where) => ['dynamicLayers' => json_encode([[
            'id' => 0,
            'source' => ['type' => 'mapLayer', 'mapLayerId' => 0],
            'definitionExpression' => $where,
            'drawingInfo' => ['renderer' => ['type' => 'simple', 'symbol' => [
                'type' => 'esriSFS', 'style' => 'esriSFSSolid', 'color' => [255, 0, 0, 255],
                'outline' => ['type' => 'esriSLS', 'color' => [255, 0, 0, 255], 'width' => 0.4],
            ]]],
        ]])];
        $opaque = fn ($r, $gr, $b, $a) => $a >= 128 ? 'in' : null;

        $all = RasterSampler::sample($g['polygon'], $this->kemenhut->image($service, $g['bbox'], $g['w'], $g['h'], $fill(null)), $g['bbox'], $opaque);
        $pct = round(($all['classes']['in'] ?? 0) / max(1, $all['inside_px']) * 100, 2);

        $revoked = config('petak.konsesi_dicabut');
        $revokedPct = 0.0;
        if ($pct > 0 && $revoked) {
            $where = implode(' OR ', array_map(fn ($r) => "NAMOBJ LIKE '%".str_replace("'", "''", $r['match'])."%'", $revoked));
            $s = RasterSampler::sample($g['polygon'], $this->kemenhut->image($service, $g['bbox'], $g['w'], $g['h'], $fill($where)), $g['bbox'], $opaque, []);
            $revokedPct = round(($s['classes']['in'] ?? 0) / max(1, $s['inside_px']) * 100, 2);
        }

        $holders = [];
        if ($pct > 0) {
            foreach ($this->kemenhut->identify($service, $g['polygon'], $g['bbox'], $g['w'], $g['h']) as $a) {
                $name = $a['Nama PBPH'] ?? $a['NAMOBJ'] ?? null;
                if (! $name) {
                    continue;
                }
                $hit = collect($revoked)->first(fn ($r) => str_contains(mb_strtoupper($name), mb_strtoupper($r['match'])));
                $holders[$name] = [
                    'name' => $name,
                    'sk' => $a['Nomor SK'] ?? $a['NO_SK'] ?? null,
                    'type' => $a['Jenis PBPH'] ?? $a['JENIS'] ?? null,
                    'revoked' => $hit['note'] ?? null,
                ];
            }
        }

        return $this->result($g, $pct, $all['nearest_m']) + [
            'detail' => ['revoked_pct' => $revokedPct, 'holders' => array_values($holders)],
            'source' => $this->kemenhut->sourceUrl($service),
            'version' => $this->kemenhut->version($service),
        ];
    }

    /** Indeks bahaya banjir InaRISK: nilai semua sel 100 m di dalam petak; petak kecil → nilai di titik tengahnya. */
    private function banjir(RiskCheck $check): array
    {
        $cfg = config('petak.banjir');
        $geo = json_decode(DB::scalar('SELECT ST_AsGeoJSON(geom_snapshot, 6) FROM risk_checks WHERE id = ?', [$check->id]), true);
        $rings = array_merge(...$geo['coordinates']);
        $polygon = json_encode(['rings' => $rings, 'spatialReference' => ['wkid' => 4326]]);

        $values = Cache::remember('banjir:'.sha1($polygon), now()->addDays($cfg['cache_days']), function () use ($cfg, $polygon, $check) {
            $res = Http::timeout(45)->retry(2, 2000, throw: false)->asForm()->post($cfg['url'].'/getSamples', [
                'geometry' => $polygon, 'geometryType' => 'esriGeometryPolygon', 'returnFirstValueOnly' => 'true', 'f' => 'json',
            ]);
            if (! $res->successful() || $res->json('error')) {
                throw new \RuntimeException("InaRISK getSamples gagal (HTTP {$res->status()}).");
            }
            $vals = collect($res->json('samples') ?? [])->pluck('value');
            if ($vals->isEmpty()) {
                $c = DB::selectOne('SELECT ST_X(c) AS x, ST_Y(c) AS y FROM (SELECT ST_PointOnSurface(geom_snapshot) AS c FROM risk_checks WHERE id = ?) t', [$check->id]);
                $vals = collect([Http::timeout(30)->get($cfg['url'].'/identify', [
                    'geometry' => json_encode(['x' => $c->x, 'y' => $c->y, 'spatialReference' => ['wkid' => 4326]]),
                    'geometryType' => 'esriGeometryPoint', 'returnGeometry' => 'false', 'f' => 'json',
                ])->json('value')]);
            }

            return $vals->filter(fn ($v) => is_numeric($v))->map(fn ($v) => (float) $v)->values()->all();
        });

        $n = count($values);
        $cls = ['rendah' => 0, 'sedang' => 0, 'tinggi' => 0];
        foreach ($values as $v) {
            $cls[$v < 1 / 3 ? 'rendah' : ($v < 2 / 3 ? 'sedang' : 'tinggi')]++;
        }
        $share = array_map(fn ($c) => $n ? round($c / $n * 100, 1) : 0, $cls);

        return [
            'result' => $share['tinggi'] > 0 ? 'overlap' : ($share['sedang'] > 0 ? 'near' : 'clear'),
            'overlap_pct' => $share['tinggi'],
            'detail' => ['classes_pct' => $share, 'max' => $n ? round(max($values), 3) : null, 'cells' => $n],
            'source' => $cfg['url'],
            'version' => 'InaRISK BNPB, indeks bahaya banjir 100 m',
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
