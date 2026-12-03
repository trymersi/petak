<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasUlids, SoftDeletes;

    protected $fillable = ['phone_e164', 'name', 'username'];

    protected function casts(): array
    {
        return [
            'roles' => 'array',
            'ktp_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function hasRole(string ...$roles): bool
    {
        return (bool) array_intersect($roles, $this->roles ?? []);
    }

    public function listings()
    {
        return $this->hasMany(Listing::class, 'seller_id');
    }

    public function parcels()
    {
        return $this->hasMany(Parcel::class, 'owner_id');
    }
}
