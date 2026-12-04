<?php

namespace App\Services;

use App\Http\Controllers\Api\CheckController;
use App\Models\RiskCheck;
use App\Services\CekKebun\RiskRules;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

/** PDF laporan Cek Kebun (dompdf + peta statis GD, tanpa browser). */
class ReportPdf
{
    public function __construct(private StaticMap $map) {}

    public function make(RiskCheck $check): \Barryvdh\DomPDF\PDF
    {
        $parcel = $check->parcel()->withTrashed()->first();
        $geom = json_decode(DB::scalar('SELECT ST_AsGeoJSON(geom_snapshot, 7) FROM risk_checks WHERE id = ?', [$check->id]), true);
        $hotspots = array_map(fn ($h) => [$h[0], $h[1]], CheckController::hotspots($check));

        $img = $this->map->render($geom['coordinates'], $check->label, 1400, 400, withKawasan: true, points: $hotspots);
        ob_start();
        imagejpeg($img, null, 85);
        $mapData = 'data:image/jpeg;base64,'.base64_encode(ob_get_clean());

        return Pdf::loadView('pdf.report', [
            'check' => $check,
            'parcel' => $parcel,
            'findings' => $check->findings()->get(),
            'map' => $mapData,
            'names' => RiskRules::LAYER_NAMES,
        ])->setPaper('a4');
    }
}
