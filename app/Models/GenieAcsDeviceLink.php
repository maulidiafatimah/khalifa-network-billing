<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GenieAcsDeviceLink extends Model
{
    protected $table = 'genieacs_device_links';

    protected $fillable = ['customer_id', 'device_key', 'device_id'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'customer_id');
    }
}
