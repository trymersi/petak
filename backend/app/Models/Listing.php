<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Listing extends Model
{
    use HasUlids;

    public const ACTIVE = ['draft', 'in_review', 'live'];

    public const LAND_USES = ['sawit' => 'Kebun sawit', 'karet' => 'Kebun karet', 'kosong' => 'Lahan kosong', 'campuran' => 'Kebun campuran', 'kapling' => 'Tanah kapling / perumahan', 'lain' => 'Lainnya'];

    public const DOC_TYPES = ['SHM' => 'SHM', 'SKGR' => 'SKGR', 'SKT' => 'SKT', 'AJB' => 'AJB', 'lain' => 'Lainnya'];

    public const ROADS = ['aspal' => 'Jalan aspal', 'tanah' => 'Jalan tanah', 'sungai' => 'Akses sungai', 'tidak_ada' => 'Tanpa akses jalan'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'negotiable' => 'boolean',
            'price_idr' => 'integer',
            'price_per_ha' => 'integer',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function parcel()
    {
        return $this->belongsTo(Parcel::class)->withTrashed();
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function photos()
    {
        return $this->hasMany(ListingPhoto::class)->orderBy('position');
    }

    /** Label Cek Kebun terakhir yang selesai untuk petak iklan ini. */
    public function latestCheck(): ?RiskCheck
    {
        return RiskCheck::where('parcel_id', $this->parcel_id)->whereIn('status', ['done', 'partial'])->latest('finished_at')->first();
    }

    public function isPublic(): bool
    {
        return in_array($this->status, ['live', 'sold'], true);
    }
}
