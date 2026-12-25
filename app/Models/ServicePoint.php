<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServicePoint extends Model
{
    protected $fillable = [
        'name',
    ];

    public function collectors(): HasMany
    {
        return $this->hasMany(Collector::class, 'service_point_id');
    }

    public function pelanggan(): HasMany
    {
        return $this->hasMany(Pelanggan::class, 'service_point_id');
    }
}