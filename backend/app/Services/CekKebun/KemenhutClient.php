<?php

namespace App\Services\CekKebun;

use GdImage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Ambil gambar lapisan dari ArcGIS Server Kemenhut (operasi `export`), dengan cache. */
class KemenhutClient
{
    public function image(string $service, array $bbox, int $w, int $h, array $extra = []): GdImage
    {
        $params = $extra + [
            'bbox' => implode(',', array_map(fn ($v) => round($v, 7), $bbox)),
            'bboxSR' => 4326,
            'imageSR' => 4326,
            'size' => "$w,$h",
            'format' => 'png32',
            'transparent' => 'true',
            'layers' => 'show:0',
            'dpi' => 96,
            'f' => 'image',
        ];
        $key = 'kemenhut:img:'.sha1($service.json_encode($params));

        $png = Cache::get($key);
        if ($png === null) {
            $res = Http::timeout(45)->retry(2, 2000, throw: false)->get($this->url($service).'/export', $params);
            if (! $res->successful() || ! str_starts_with((string) $res->header('Content-Type'), 'image/png')) {
                throw new RuntimeException("Layanan $service tidak merespons dengan gambar (HTTP {$res->status()}).");
            }
            $png = $res->body();
            Cache::put($key, $png, now()->addDays(config('petak.kemenhut.cache_days')));
        }

        $img = @imagecreatefromstring($png);
        if (! $img || imagesx($img) !== $w || imagesy($img) !== $h) {
            Cache::forget($key);
            throw new RuntimeException("Gambar dari $service tidak sesuai.");
        }

        return $img;
    }

    /** Fitur yang beririsan dengan poligon (operasi `identify`): atribut saja, tanpa geometri. Di-cache. */
    public function identify(string $service, array $multipolygon, array $bbox, int $w, int $h): array
    {
        $params = [
            'geometry' => json_encode(['rings' => array_merge(...$multipolygon), 'spatialReference' => ['wkid' => 4326]]),
            'geometryType' => 'esriGeometryPolygon',
            'sr' => 4326,
            'layers' => 'all:0',
            'tolerance' => 0,
            'mapExtent' => implode(',', $bbox),
            'imageDisplay' => "$w,$h,96",
            'returnGeometry' => 'false',
            'f' => 'json',
        ];

        return Cache::remember('kemenhut:id:'.sha1($service.json_encode($params)), now()->addDays(config('petak.kemenhut.cache_days')), function () use ($service, $params) {
            $res = Http::timeout(45)->retry(2, 2000, throw: false)->asForm()->post($this->url($service).'/identify', $params);
            if (! $res->successful() || $res->json('error')) {
                throw new RuntimeException("Identify $service gagal (HTTP {$res->status()}).");
            }

            return array_map(fn ($r) => $r['attributes'] ?? [], $res->json('results') ?? []);
        });
    }

    /** Nama layer di server, misalnya KWSHUTAN_AR_250K_JUNI2026_REV1: dicatat sebagai versi data. */
    public function version(string $service): string
    {
        return Cache::remember('kemenhut:ver:'.$service, now()->addDay(), function () use ($service) {
            $name = Http::timeout(20)->get($this->url($service).'/0', ['f' => 'json'])->json('name');

            return $name ?: $service;
        });
    }

    public function sourceUrl(string $service): string
    {
        return $this->url($service);
    }

    private function url(string $service): string
    {
        return rtrim(config('petak.kemenhut.base_url'), '/')."/$service/MapServer";
    }
}
