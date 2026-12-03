<?php

namespace App\Services\CekKebun;

/**
 * Aturan label Cek Lokasi. Fungsi murni: masukan = temuan per lapisan, keluaran = label + kalimat utama.
 *
 * Temuan: ['layer' => ..., 'status' => ok|unavailable, 'overlap_pct' => ?, 'distance_m' => ?, 'detail' => [...]]
 */
class RiskRules
{
    /** @return array{label: string, headline: string, reasons: string[]} */
    public static function evaluate(array $findings): array
    {
        $r = config('petak.rules');
        $by = collect($findings)->keyBy('layer');
        $ok = fn ($layer) => ($by[$layer]['status'] ?? null) === 'ok';
        $pct = fn ($layer) => (float) ($by[$layer]['overlap_pct'] ?? 0);

        $red = [];
        $yellow = [];

        if ($ok('kawasan_hutan')) {
            $p = $pct('kawasan_hutan');
            $d = $by['kawasan_hutan']['distance_m'];
            if ($p > $r['kawasan_red_pct']) {
                $red[] = sprintf('%s%% petak masuk kawasan hutan.', self::num($p));
            } elseif ($p > 0) {
                $yellow[] = sprintf('%s%% petak beririsan dengan kawasan hutan.', self::num($p));
            } elseif ($d !== null && $d < $r['near_m']) {
                $yellow[] = sprintf('Tidak beririsan dengan kawasan hutan, tetapi batas kawasan berjarak %d m.', round($d));
            }
        }

        if ($ok('pippib')) {
            $p = $pct('pippib');
            if ($p >= $r['pippib_red_pct']) {
                $red[] = sprintf('%s%% petak masuk peta moratorium (PIPPIB: hutan primer/gambut).', self::num($p));
            } elseif ($p > 0) {
                $yellow[] = 'Petak menyentuh tepi peta moratorium (PIPPIB).';
            }
        }

        if ($ok('deforestasi')) {
            $p = $pct('deforestasi');
            if ($p > $r['deforestasi_red_pct']) {
                $red[] = sprintf('%s%% petak terdeforestasi setelah 2020.', self::num($p));
            } elseif ($p > 0) {
                $yellow[] = sprintf('Ada deforestasi setelah 2020 di %s%% petak.', self::num($p));
            }
        }

        if ($ok('titik_api') && ($by['titik_api']['detail']['inside'] ?? 0) > 0) {
            $yellow[] = sprintf('Ada %d titik api di dalam petak dalam %d tahun terakhir.', $by['titik_api']['detail']['inside'], $r['hotspot_years']);
        }

        $missing = collect($findings)->where('status', '!=', 'ok')->pluck('layer')->all();
        if ($missing) {
            $yellow[] = 'Sebagian data belum bisa diperiksa: '.implode(', ', array_map(fn ($l) => self::LAYER_NAMES[$l] ?? $l, $missing)).'.';
        }

        $label = $red ? 'red' : ($yellow ? 'yellow' : 'green');
        $reasons = [...$red, ...$yellow];

        return [
            'label' => $label,
            'headline' => $reasons[0] ?? 'Tidak ditemukan irisan dengan kawasan hutan, moratorium, deforestasi, maupun titik api.',
            'reasons' => $reasons,
        ];
    }

    public const LAYER_NAMES = [
        'kawasan_hutan' => 'kawasan hutan',
        'pippib' => 'moratorium (PIPPIB)',
        'deforestasi' => 'deforestasi',
        'titik_api' => 'titik api',
    ];

    private static function num(float $v): string
    {
        return rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',');
    }
}
