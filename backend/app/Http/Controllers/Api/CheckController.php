<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\RiskCheck;
use App\Services\CekKebun\RiskRules;
use App\Services\ReportPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckController extends Controller
{
    public function show(Request $request, RiskCheck $check)
    {
        self::authorize($request, $check);

        return response()->json(['data' => self::present($check)]);
    }

    public function pdf(Request $request, RiskCheck $check, ReportPdf $pdf)
    {
        self::authorize($request, $check);
        if (! in_array($check->status, ['done', 'partial'], true)) {
            throw new ApiException('check_not_finished', 'Cek Lokasi belum selesai.', 409);
        }

        return $pdf->make($check)->download('cek-lokasi-'.$check->id.'.pdf');
    }

    private static function authorize(Request $request, RiskCheck $check): void
    {
        $u = $request->user();
        $allowed = $check->requested_by === $u->id
            || $check->parcel()->withTrashed()->value('owner_id') === $u->id
            || $u->hasRole('admin', 'moderator');
        if (! $allowed) {
            throw new ApiException('not_found', 'Data tidak ditemukan.', 404);
        }
    }

    /** Titik api di sekitar petak untuk digambar di peta hasil: [[lon, lat, tanggal], ...] */
    public static function hotspots(RiskCheck $c): array
    {
        $r = config('petak.rules');
        $rows = DB::select(<<<'SQL'
            SELECT ST_X(h.geom) AS lon, ST_Y(h.geom) AS lat, h.acquired_on
            FROM risk_checks c
            JOIN hotspots h ON ST_DWithin(h.geom::geography, c.geom_snapshot::geography, ?)
             AND h.acquired_on >= (current_date - make_interval(years => ?))
            WHERE c.id = ?
            ORDER BY h.acquired_on DESC LIMIT 200
            SQL, [$r['hotspot_radius_m'], $r['hotspot_years'], $c->id]);

        return array_map(fn ($h) => [round($h->lon, 5), round($h->lat, 5), $h->acquired_on], $rows);
    }

    public static function present(RiskCheck $c, bool $withFindings = true): array
    {
        $out = [
            'id' => $c->id,
            'parcel_id' => $c->parcel_id,
            'status' => $c->status,
            'label' => $c->label,
            'headline' => $c->headline,
            'rules_version' => $c->rules_version,
            'created_at' => $c->created_at?->toIso8601ZuluString(),
            'finished_at' => $c->finished_at?->toIso8601ZuluString(),
        ];
        if ($withFindings) {
            $out['findings'] = $c->findings()->get()->map(fn ($f) => [
                'layer' => $f->layer,
                'name' => RiskRules::LAYER_NAMES[$f->layer] ?? $f->layer,
                'status' => $f->status,
                'result' => $f->result,
                'overlap_pct' => $f->overlap_pct,
                'overlap_m2' => $f->overlap_m2,
                'distance_m' => $f->distance_m,
                'detail' => $f->status === 'ok' ? $f->detail : null, // pesan error teknis tidak ditampilkan
                'source' => $f->source,
                'fetched_at' => $f->fetched_at?->toIso8601ZuluString(),
            ])->all();
            $out['data_versions'] = $c->data_versions;
            $out['hotspots'] = self::hotspots($c);
            $out['disclaimer'] = 'Hasil indikatif berbasis peta skala 1:250.000, bukan dokumen hukum. Wajib dicek ke BPN dan dinas kehutanan.';
        }

        return $out;
    }
}
