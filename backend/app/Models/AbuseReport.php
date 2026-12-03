<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class AbuseReport extends Model
{
    use HasUlids;

    public const REASONS = ['penipuan' => 'Dugaan penipuan', 'bukan_pemilik' => 'Penjual bukan pemilik', 'data_salah' => 'Data atau batas salah', 'terjual' => 'Sudah terjual', 'lain' => 'Lainnya'];

    protected $guarded = ['id'];

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }
}
