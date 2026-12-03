<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Parcel extends Model
{
    use HasUlids, SoftDeletes;

    protected $guarded = ['id', 'centroid'];

    protected $hidden = ['geom', 'centroid'];

    protected function casts(): array
    {
        return ['area_m2' => 'float', 'perimeter_m' => 'float', 'verification_level' => 'integer'];
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function checks()
    {
        return $this->hasMany(RiskCheck::class)->latest();
    }

    public function listings()
    {
        return $this->hasMany(Listing::class);
    }

    public function activeListing(): ?Listing
    {
        return $this->listings()->whereIn('status', [...Listing::ACTIVE, 'sold'])->latest()->first();
    }

    /** Geometri sebagai array GeoJSON. */
    public function geojson(): array
    {
        return json_decode(DB::scalar('SELECT ST_AsGeoJSON(geom, 7) FROM parcels WHERE id = ?', [$this->id]), true);
    }
}
