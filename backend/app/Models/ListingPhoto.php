<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ListingPhoto extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $hidden = ['geom'];

    protected function casts(): array
    {
        return ['inside_parcel' => 'boolean', 'taken_at' => 'datetime'];
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
