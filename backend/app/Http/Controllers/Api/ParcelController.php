<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Jobs\RunRiskCheck;
use App\Models\Parcel;
use App\Models\RiskCheck;
use App\Services\ParcelGeometry;
use App\Services\ParcelOverlaps;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ParcelController extends Controller
{
    public function index(Request $request)
    {
        $parcels = $request->user()->parcels()->with('checks')->latest()->cursorPaginate(min(100, (int) $request->query('limit', 20)));

        return response()->json([
            'data' => $parcels->getCollection()->map(fn ($p) => self::present($p, withGeometry: false)),
            'next_cursor' => $parcels->nextCursor()?->encode(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'nullable|string|max:120',
            'source' => 'required|in:drawn,gps,kml,import',
            'geometry' => 'required|array',
        ]);
        $g = ParcelGeometry::validate($data['geometry']);

        $parcel = new Parcel([
            'owner_id' => $request->user()->id,
            'name' => $data['name'] ?? null,
            'area_m2' => $g['area_m2'],
            'perimeter_m' => $g['perimeter_m'],
            'source' => $data['source'],
            // ponytail: level 1 (GPS) butuh bukti jejak GPS; diaktifkan bersama unggah gps_tracks di app.
            'verification_level' => 0,
            'geom_hash' => $g['geom_hash'],
            'geom' => DB::raw('ST_SetSRID(ST_GeomFromGeoJSON('.DB::getPdo()->quote($g['geojson']).'), 4326)'),
        ]);
        $parcel->save();
        ParcelOverlaps::detect($parcel);

        return response()->json(['data' => self::present($parcel->fresh())], 201);
    }

    public function show(Request $request, Parcel $parcel)
    {
        $this->authorizeOwner($request, $parcel);

        return response()->json(['data' => self::present($parcel)]);
    }

    public function destroy(Request $request, Parcel $parcel)
    {
        $this->authorizeOwner($request, $parcel);
        if ($parcel->activeListing()) {
            throw new ApiException('parcel_has_listing', 'Petak ini masih punya iklan aktif. Turunkan iklannya dulu.', 409);
        }
        $parcel->delete();

        return response()->noContent();
    }

    /** POST /parcels/{id}/checks: antrekan Cek Kebun. */
    public function check(Request $request, Parcel $parcel)
    {
        $this->authorizeOwner($request, $parcel);

        // Satu pemeriksaan aktif per petak: permintaan ganda mengembalikan yang sedang berjalan.
        $active = $parcel->checks()->whereIn('status', ['queued', 'running'])->first();
        if ($active) {
            return response()->json(['data' => CheckController::present($active)], 200);
        }

        // ponytail: belum dicek ke pesanan lunas/kuota; wajib saat modul pembayaran masuk (docs/04).
        $check = RiskCheck::create([
            'id' => (string) Str::ulid(),
            'parcel_id' => $parcel->id,
            'requested_by' => $request->user()->id,
            'rules_version' => config('petak.rules.version'),
            'geom_snapshot' => DB::raw('(SELECT geom FROM parcels WHERE id = '.DB::getPdo()->quote($parcel->id).')'),
        ]);
        RunRiskCheck::dispatch($check->id);

        return response()->json(['data' => CheckController::present($check->fresh())], 202);
    }

    private function authorizeOwner(Request $request, Parcel $parcel): void
    {
        $u = $request->user();
        if ($parcel->owner_id !== $u->id && ! in_array('admin', $u->roles ?? [], true)) {
            // 404, bukan 403: jangan bocorkan keberadaan petak milik orang lain.
            throw new ApiException('not_found', 'Data tidak ditemukan.', 404);
        }
    }

    public static function present(Parcel $p, bool $withGeometry = true): array
    {
        $latest = $p->relationLoaded('checks') ? $p->checks->first() : $p->checks()->first();

        $out = [
            'id' => $p->id,
            'name' => $p->name,
            'area_ha' => round($p->area_m2 / 10_000, 2),
            'perimeter_m' => round($p->perimeter_m, 1),
            'source' => $p->source,
            'verification_level' => $p->verification_level,
            'geometry' => $withGeometry ? $p->geojson() : null,
            'latest_check' => $latest ? CheckController::present($latest, withFindings: false) : null,
            'overlaps' => $withGeometry ? ParcelOverlaps::of($p->id) : null,
            'listing' => ($l = $p->activeListing()) ? ['id' => $l->id, 'slug' => $l->slug, 'status' => $l->status] : null,
            'created_at' => $p->created_at?->toIso8601ZuluString(),
        ];
        if (! $withGeometry) {
            unset($out['geometry'], $out['overlaps']);
        }

        return $out;
    }
}
