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

        if ($ok('konsesi') && $pct('konsesi') > 0) {
            $d = $by['konsesi']['detail'] ?? [];
            $rp = (float) ($d['revoked_pct'] ?? 0);
            $holders = collect($d['holders'] ?? []);
            $revokedName = $holders->firstWhere('revoked')['name'] ?? 'konsesi yang izinnya dicabut';
            $others = $holders->reject(fn ($h) => $h['revoked'])->pluck('name')->implode(', ');
            if ($rp > $r['konsesi_dicabut_red_pct']) {
                // paling spesifik untuk pemilik tanah: jadi kalimat utama
                array_unshift($red, sprintf('%s%% petak berada di areal %s yang izinnya dicabut dan kini dikuasai negara.', self::num($rp), $revokedName));
            } elseif ($rp > 0) {
                $yellow[] = sprintf('%s%% petak beririsan dengan areal %s yang izinnya dicabut dan kini dikuasai negara.', self::num($rp), $revokedName);
            }
            if ($pct('konsesi') - $rp > 0.5) {
                $yellow[] = sprintf('%s%% petak berada di areal izin pemanfaatan hutan (PBPH)%s.', self::num($pct('konsesi') - $rp), $others ? ' milik '.$others : '');
            }
        }

        if ($ok('titik_api') && ($by['titik_api']['detail']['inside'] ?? 0) > 0) {
            $yellow[] = sprintf('Ada %d titik api di dalam petak dalam %d tahun terakhir.', $by['titik_api']['detail']['inside'], $r['hotspot_years']);
        }

        if ($ok('banjir') && $pct('banjir') >= $r['banjir_tinggi_pct']) {
            $yellow[] = sprintf('%s%% petak berada di zona bahaya banjir tinggi (InaRISK BNPB).', self::num($pct('banjir')));
        }

        // Lapisan informasi (banjir) yang gagal tidak membuat label kuning: bukan risiko hukum.
        $missing = collect($findings)->where('status', '!=', 'ok')->pluck('layer')->diff(CekKebun::INFO_LAYERS)->values()->all();
        if ($missing) {
            $yellow[] = 'Sebagian data belum bisa diperiksa: '.implode(', ', array_map(fn ($l) => self::LAYER_NAMES[$l] ?? $l, $missing)).'.';
        }

        $label = $red ? 'red' : ($yellow ? 'yellow' : 'green');
        $reasons = [...$red, ...$yellow];

        return [
            'label' => $label,
            'headline' => $reasons[0] ?? 'Tidak ditemukan irisan dengan kawasan hutan, moratorium, deforestasi, areal konsesi, maupun titik api.',
            'reasons' => $reasons,
        ];
    }

    public const LAYER_NAMES = [
        'kawasan_hutan' => 'kawasan hutan',
        'pippib' => 'moratorium (PIPPIB)',
        'deforestasi' => 'deforestasi',
        'konsesi' => 'areal konsesi (PBPH)',
        'titik_api' => 'titik api',
        'banjir' => 'bahaya banjir',
    ];

    private static function num(float $v): string
    {
        return rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',');
    }
}
