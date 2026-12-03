<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class RiskCheck extends Model
{
    use HasUlids;

    protected $guarded = ['id'];

    protected $hidden = ['geom_snapshot'];

    protected function casts(): array
    {
        return ['data_versions' => 'array', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function parcel()
    {
        return $this->belongsTo(Parcel::class);
    }

    public function findings()
    {
        return $this->hasMany(RiskFinding::class);
    }
}
