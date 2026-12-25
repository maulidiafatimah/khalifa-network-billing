<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Collector extends Model
{
    protected $fillable = [
        'user_id',
        'service_point_id',
        'warung_name',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function servicePoint(): BelongsTo
    {
        return $this->belongsTo(ServicePoint::class, 'service_point_id');
    }

    public function pelanggan(): BelongsToMany
    {
        return $this->belongsToMany(
            Pelanggan::class,
            'collector_customers',
            'collector_id',
            'customer_id'
        )->withTimestamps();
    }
}