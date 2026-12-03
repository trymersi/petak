<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\RiskCheck;
use App\Services\CekKebun\RiskRules;
use Illuminate\Http\Request;

class CheckController extends Controller
{
    public function show(Request $request, RiskCheck $check)
    {
        $u = $request->user();
        $allowed = $check->requested_by === $u->id
            || $check->parcel()->value('owner_id') === $u->id
            || in_array('admin', $u->roles ?? [], true);
        if (! $allowed) {
            throw new ApiException('not_found', 'Data tidak ditemukan.', 404);
        }

        return response()->json(['data' => self::present($check)]);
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
            $out['disclaimer'] = 'Hasil indikatif berbasis peta skala 1:250.000, bukan dokumen hukum. Wajib dicek ke BPN dan dinas kehutanan.';
        }

        return $out;
    }
}
