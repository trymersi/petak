<?php

namespace App\Services;

use App\Exceptions\ApiException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** Validasi dan ukur geometri petak dari GeoJSON, semuanya dihitung di PostGIS. */
class ParcelGeometry
{
    /**
     * @return array{geojson: string, area_m2: float, perimeter_m: float, geom_hash: string}
     */
    public static function validate(array $geometry): array
    {
        if (! in_array($geometry['type'] ?? null, ['Polygon', 'MultiPolygon'], true)) {
            throw self::fail('parcel_not_polygon', 'Petak harus berupa poligon.');
        }

        [$minX, $minY, $maxX, $maxY] = config('petak.coverage_bbox');

        try {
            $r = DB::selectOne(<<<'SQL'
                WITH g AS (SELECT ST_Multi(ST_SetSRID(ST_GeomFromGeoJSON(?), 4326)) AS geom)
                SELECT ST_IsValid(geom) AS valid,
                       ST_IsValidReason(geom) AS reason,
                       ST_NPoints(geom) AS points,
                       ST_Area(geom::geography) AS area_m2,
                       ST_Perimeter(geom::geography) AS perimeter_m,
                       ST_Within(geom, ST_MakeEnvelope(?, ?, ?, ?, 4326)) AS covered,
                       ST_AsGeoJSON(geom, 7) AS geojson,
                       encode(sha256(ST_AsBinary(ST_Normalize(geom))), 'hex') AS geom_hash
                FROM g
                SQL, [json_encode($geometry), $minX, $minY, $maxX, $maxY]);
        } catch (QueryException) {
            throw self::fail('parcel_invalid_geojson', 'Format GeoJSON tidak bisa dibaca.');
        }

        $rules = config('petak.parcel');

        if (! $r->valid) {
            // ST_IsValidReason: "Self-intersection[101.45 0.48]"
            if (str_starts_with($r->reason, 'Self-intersection')) {
                throw self::fail('parcel_self_intersection', 'Garis batas petak saling memotong. Periksa titik di sekitar '.self::where($r->reason).'.');
            }
            throw self::fail('parcel_invalid', 'Bentuk petak tidak valid: '.$r->reason);
        }
        if ($r->points > $rules['max_points']) {
            throw self::fail('parcel_too_many_points', "Petak punya {$r->points} titik, maksimal {$rules['max_points']}.");
        }
        if ($r->area_m2 < $rules['min_m2']) {
            throw self::fail('parcel_too_small', 'Luas petak minimal '.config('petak.parcel.min_m2').' m².');
        }
        if ($r->area_m2 > $rules['max_m2']) {
            throw self::fail('parcel_too_large', 'Luas petak maksimal 1.000 ha.');
        }
        if (! $r->covered) {
            throw self::fail('parcel_outside_coverage', 'Untuk saat ini Petak baru melayani wilayah Riau.');
        }

        return [
            'geojson' => $r->geojson,
            'area_m2' => round((float) $r->area_m2, 2),
            'perimeter_m' => round((float) $r->perimeter_m, 2),
            'geom_hash' => $r->geom_hash,
        ];
    }

    private static function where(string $reason): string
    {
        return preg_match('/\[([-\d.]+) ([-\d.]+)\]/', $reason, $m)
            ? sprintf('%.5f, %.5f', $m[2], $m[1])
            : 'perpotongan garis';
    }

    private static function fail(string $code, string $message): ApiException
    {
        return new ApiException($code, $message, 422, ['geometry' => [$code]]);
    }
}
