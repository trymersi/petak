<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

#[Signature('firms:import {years?* : Tahun, default 5 tahun terakhir}')]
#[Description('Impor arsip titik api NASA FIRMS (VIIRS S-NPP, Indonesia) untuk wilayah layanan ke tabel hotspots')]
class FirmsImport extends Command
{
    public function handle(): int
    {
        $years = $this->argument('years') ?: range(now()->year - 5, now()->year - 1);
        [$minX, $minY, $maxX, $maxY] = config('petak.coverage_bbox');

        foreach ($years as $year) {
            $url = str_replace('{year}', $year, config('petak.firms.country_url'));
            $tmp = tempnam(sys_get_temp_dir(), 'firms');
            $res = Http::timeout(600)->sink($tmp)->get($url);
            if (! $res->successful()) {
                $this->warn("$year: tidak tersedia (HTTP {$res->status()}), dilewati.");
                @unlink($tmp);

                continue;
            }

            $fh = fopen($tmp, 'r');
            $head = array_flip(fgetcsv($fh, escape: ''));
            $batch = [];
            $count = 0;
            $flush = function () use (&$batch, &$count) {
                if (! $batch) {
                    return;
                }
                $values = implode(',', array_fill(0, count($batch), '(ST_SetSRID(ST_MakePoint(?, ?), 4326), ?, ?, ?, ?)'));
                DB::insert("INSERT INTO hotspots (geom, acquired_on, confidence, frp, source) VALUES $values ON CONFLICT DO NOTHING", array_merge(...$batch));
                $count += count($batch);
                $batch = [];
            };

            while (($row = fgetcsv($fh, escape: '')) !== false) {
                $lat = (float) $row[$head['latitude']];
                $lon = (float) $row[$head['longitude']];
                if ($lon < $minX || $lon > $maxX || $lat < $minY || $lat > $maxY) {
                    continue;
                }
                $batch[] = [$lon, $lat, $row[$head['acq_date']], $row[$head['confidence']], (float) $row[$head['frp']], 'viirs-snpp'];
                if (count($batch) === 1000) {
                    $flush();
                }
            }
            $flush();
            fclose($fh);
            unlink($tmp);
            $this->info("$year: $count titik api di wilayah layanan.");
        }

        return self::SUCCESS;
    }
}
