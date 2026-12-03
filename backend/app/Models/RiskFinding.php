<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class RiskFinding extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'detail' => 'array',
            'fetched_at' => 'datetime',
            'overlap_m2' => 'float',
            'overlap_pct' => 'float',
            'distance_m' => 'float',
        ];
    }
}
