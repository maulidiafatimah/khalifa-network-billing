<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    protected $table = 'payments'; // Sesuaikan dengan nama tabel di migration

    protected $fillable = [
        'customer_id',
        'amount_paid',
        'payment_date',
        'payment_time',
        'payment_method',
        'status_payment'
    ];

    /**
     * Setiap pembayaran dimiliki oleh satu pelanggan
     */
    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'customer_id');
    }
}