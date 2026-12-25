<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Paket extends Model
{
    protected $table = 'packages'; // Sesuaikan dengan nama tabel di migration

    protected $fillable = ['package_name', 'speed','price'];

    /**
     * Satu paket bisa dipakai oleh banyak pelanggan
     */
    public function pelanggan(): HasMany
    {
        return $this->hasMany(Pelanggan::class, 'package_id');
    }
}