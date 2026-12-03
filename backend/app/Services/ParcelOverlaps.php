<?php

namespace App\Services;

use App\Models\Parcel;
use Illuminate\Support\Facades\DB;

/** Deteksi petak milik orang lain yang beririsan (iklan ganda atau sengketa). docs/01: irisan > 20% masuk antrean admin. */
class ParcelOverlaps
{
    public const REVIEW_PCT = 20;

    /** @return array<int, array{parcel_id: string, overlap_pct: float}> */
    public static function detect(Parcel $parcel): array
    {
        DB::insert(<<<'SQL'
            INSERT INTO parcel_overlaps (parcel_a, parcel_b, overlap_m2, overlap_pct)
            SELECT LEAST(p.id, q.id), GREATEST(p.id, q.id), x.m2,
                   LEAST(100, round((100 * x.m2 / LEAST(p.area_m2, q.area_m2))::numeric, 2))
            FROM parcels p
            JOIN parcels q ON q.id <> p.id AND q.owner_id <> p.owner_id AND q.deleted_at IS NULL
                          AND ST_Intersects(p.geom, q.geom)
            CROSS JOIN LATERAL (SELECT ST_Area(ST_Intersection(p.geom, q.geom)::geography) AS m2) x
            WHERE p.id = ? AND x.m2 > 1
            ON CONFLICT DO NOTHING
            SQL, [$parcel->id]);

        return self::of($parcel->id);
    }

    public static function of(string $parcelId): array
    {
        return array_map(fn ($r) => ['parcel_id' => $r->other, 'overlap_pct' => (float) $r->overlap_pct], DB::select(<<<'SQL'
            SELECT CASE WHEN parcel_a = ? THEN parcel_b ELSE parcel_a END AS other, overlap_pct
            FROM parcel_overlaps WHERE (parcel_a = ? OR parcel_b = ?) AND status = 'open'
            ORDER BY overlap_pct DESC
            SQL, [$parcelId, $parcelId, $parcelId]));
    }

    public static function needsReview(string $parcelId): bool
    {
        return collect(self::of($parcelId))->contains(fn ($o) => $o['overlap_pct'] > self::REVIEW_PCT);
    }
}
