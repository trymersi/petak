<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Cari nama tempat (perumahan, desa, jalan) lewat Photon (data OpenStreetMap), dibatasi wilayah cakupan.
 * Lewat server supaya bisa di-cache: layanan publik Photon minta pemakaian yang wajar.
 */
class GeocodeController extends Controller
{
    public function __invoke(Request $request)
    {
        $q = trim($request->validate(['q' => 'required|string|min:3|max:120'])['q']);
        $bbox = config('petak.coverage_bbox');

        $results = Cache::remember('geocode:'.sha1(mb_strtolower($q)), now()->addDays(7), function () use ($q, $bbox) {
            $res = Http::timeout(10)->withUserAgent('Petak-geocoder/1.0')->get('https://photon.komoot.io/api/', [
                'q' => $q, 'limit' => 6, 'bbox' => implode(',', $bbox),
                'lat' => ($bbox[1] + $bbox[3]) / 2, 'lon' => ($bbox[0] + $bbox[2]) / 2,
            ]);
            abort_unless($res->successful(), 503, 'Pencarian tempat sedang tidak tersedia.');

            return collect($res->json('features', []))->map(function ($f) {
                $p = $f['properties'];
                $area = collect([$p['district'] ?? null, $p['city'] ?? null, $p['county'] ?? null, $p['state'] ?? null])
                    ->filter()->unique()->reject(fn ($v) => $v === ($p['name'] ?? null))->take(2)->implode(', ');

                return [
                    'name' => $p['name'] ?? $p['street'] ?? 'Tanpa nama',
                    'area' => $area,
                    'lon' => $f['geometry']['coordinates'][0],
                    'lat' => $f['geometry']['coordinates'][1],
                    'extent' => $p['extent'] ?? null, // [minLon, maxLat, maxLon, minLat]
                    'kind' => $p['osm_value'] ?? null,
                ];
            })->values()->all();
        });

        return response()->json(['data' => $results]);
    }
}
