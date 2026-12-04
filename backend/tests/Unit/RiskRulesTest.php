<?php

namespace Tests\Unit;

use App\Services\CekKebun\RiskRules;
use Tests\TestCase;

class RiskRulesTest extends TestCase
{
    private function findings(array $override = []): array
    {
        $base = [
            'kawasan_hutan' => ['status' => 'ok', 'overlap_pct' => 0, 'distance_m' => null],
            'pippib' => ['status' => 'ok', 'overlap_pct' => 0, 'distance_m' => null],
            'deforestasi' => ['status' => 'ok', 'overlap_pct' => 0, 'distance_m' => null],
            'konsesi' => ['status' => 'ok', 'overlap_pct' => 0, 'distance_m' => null, 'detail' => ['revoked_pct' => 0, 'holders' => []]],
            'titik_api' => ['status' => 'ok', 'detail' => ['inside' => 0]],
            'banjir' => ['status' => 'ok', 'overlap_pct' => 0],
        ];
        foreach ($override as $layer => $f) {
            $base[$layer] = $f + $base[$layer];
        }

        return collect($base)->map(fn ($f, $layer) => ['layer' => $layer] + $f)->values()->all();
    }

    public function test_clean_parcel_is_green(): void
    {
        $this->assertSame('green', RiskRules::evaluate($this->findings())['label']);
    }

    public function test_kawasan_thresholds(): void
    {
        $this->assertSame('red', RiskRules::evaluate($this->findings(['kawasan_hutan' => ['overlap_pct' => 5.1]]))['label']);
        $this->assertSame('yellow', RiskRules::evaluate($this->findings(['kawasan_hutan' => ['overlap_pct' => 5]]))['label']);
        $this->assertSame('yellow', RiskRules::evaluate($this->findings(['kawasan_hutan' => ['overlap_pct' => 0.3]]))['label']);
    }

    public function test_near_boundary_is_yellow(): void
    {
        $v = RiskRules::evaluate($this->findings(['kawasan_hutan' => ['distance_m' => 320]]));
        $this->assertSame('yellow', $v['label']);
        $this->assertStringContainsString('320 m', $v['headline']);

        $this->assertSame('green', RiskRules::evaluate($this->findings(['kawasan_hutan' => ['distance_m' => 500]]))['label']);
    }

    public function test_pippib_deforestation_and_hotspots(): void
    {
        $this->assertSame('red', RiskRules::evaluate($this->findings(['pippib' => ['overlap_pct' => 1]]))['label']);
        $this->assertSame('yellow', RiskRules::evaluate($this->findings(['pippib' => ['overlap_pct' => 0.4]]))['label']);
        $this->assertSame('red', RiskRules::evaluate($this->findings(['deforestasi' => ['overlap_pct' => 12]]))['label']);
        $this->assertSame('yellow', RiskRules::evaluate($this->findings(['deforestasi' => ['overlap_pct' => 2]]))['label']);
        $this->assertSame('yellow', RiskRules::evaluate($this->findings(['titik_api' => ['detail' => ['inside' => 2]]]))['label']);
    }

    public function test_unavailable_layer_never_gives_green(): void
    {
        $v = RiskRules::evaluate($this->findings(['pippib' => ['status' => 'unavailable']]));
        $this->assertSame('yellow', $v['label']);
        $this->assertStringContainsString('moratorium', $v['headline']);
    }

    public function test_red_reason_comes_first(): void
    {
        $v = RiskRules::evaluate($this->findings(['kawasan_hutan' => ['distance_m' => 100], 'pippib' => ['overlap_pct' => 40]]));
        $this->assertSame('red', $v['label']);
        $this->assertStringContainsString('PIPPIB', $v['headline']);
    }

    public function test_revoked_concession_is_red_and_leads(): void
    {
        $rapp = ['name' => 'PT RIAU ANDALAN PULP & PAPER', 'sk' => null, 'type' => 'PBPH HP', 'revoked' => 'dicabut'];
        $v = RiskRules::evaluate($this->findings([
            'kawasan_hutan' => ['overlap_pct' => 100],
            'konsesi' => ['overlap_pct' => 100, 'detail' => ['revoked_pct' => 100, 'holders' => [$rapp]]],
        ]));
        $this->assertSame('red', $v['label']);
        $this->assertStringContainsString('RIAU ANDALAN', $v['headline']);

        $other = ['name' => 'PT LAIN', 'sk' => null, 'type' => 'PBPH HP', 'revoked' => null];
        $v = RiskRules::evaluate($this->findings(['konsesi' => ['overlap_pct' => 3, 'detail' => ['revoked_pct' => 0, 'holders' => [$other]]]]));
        $this->assertSame('yellow', $v['label']);
        $this->assertStringContainsString('PT LAIN', $v['headline']);
    }

    public function test_flood_is_yellow_only_when_mostly_high_and_failure_is_ignored(): void
    {
        $this->assertSame('green', RiskRules::evaluate($this->findings(['banjir' => ['overlap_pct' => 49]]))['label']);
        $this->assertSame('yellow', RiskRules::evaluate($this->findings(['banjir' => ['overlap_pct' => 100]]))['label']);
        $this->assertSame('green', RiskRules::evaluate($this->findings(['banjir' => ['status' => 'unavailable']]))['label']);
    }
}
