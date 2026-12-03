<?php

namespace App\Jobs;

use App\Models\RiskCheck;
use App\Services\CekKebun\CekKebun;
use App\Services\CekKebun\RiskRules;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class RunRiskCheck implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 300;

    public array $backoff = [30, 120];

    public function __construct(public string $checkId)
    {
        $this->onQueue('checks');
    }

    public function handle(CekKebun $cekKebun): void
    {
        $check = RiskCheck::findOrFail($this->checkId);
        if (in_array($check->status, ['done', 'partial'], true)) {
            return;
        }
        $check->update(['status' => 'running', 'started_at' => now()]);

        $findings = $cekKebun->run($check);
        $verdict = RiskRules::evaluate($findings);

        DB::transaction(function () use ($check, $findings, $verdict) {
            $check->findings()->delete();
            foreach ($findings as $f) {
                $check->findings()->create([
                    'id' => (string) Str::ulid(),
                    'layer' => $f['layer'],
                    'status' => $f['status'],
                    'result' => $f['result'] ?? null,
                    'overlap_m2' => $f['overlap_m2'] ?? null,
                    'overlap_pct' => $f['overlap_pct'] ?? null,
                    'distance_m' => $f['distance_m'] ?? null,
                    'detail' => $f['detail'] ?? null,
                    'source' => $f['source'] ?? null,
                    'fetched_at' => $f['fetched_at'] ?? null,
                ]);
            }
            $check->update([
                'status' => collect($findings)->every(fn ($f) => $f['status'] === 'ok') ? 'done' : 'partial',
                'label' => $verdict['label'],
                'headline' => $verdict['headline'],
                'data_versions' => collect($findings)->mapWithKeys(fn ($f) => [$f['layer'] => $f['version'] ?? null])->filter()->all(),
                'finished_at' => now(),
            ]);
        });
    }

    public function failed(?Throwable $e): void
    {
        // ponytail: kuota cek ulang gratis (docs/04) menyusul bersama modul pesanan.
        RiskCheck::whereKey($this->checkId)->update(['status' => 'failed', 'finished_at' => now()]);
    }
}
