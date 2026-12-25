<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Pelanggan extends Model
{
    use HasFactory;

    // Nama tabel di database
    protected $table = 'customers';

    // Kolom yang boleh diisi (Mass Assignment)
    protected $fillable = [
        'package_id',
        'service_point_id',
        'customer_name',
        'phone',
        'address',
        'status',
        'due_date',
    ];

    /**
     * Relasi ke Tabel Paket
     * Satu pelanggan memilih satu paket tertentu.
     */


    public function servicePoint(): BelongsTo
    {
        return $this->belongsTo(ServicePoint::class, 'service_point_id');
    }

    public function collectors(): BelongsToMany
    {
        return $this->belongsToMany(
            Collector::class,
            'collector_customers',
            'customer_id',
            'collector_id'
        )->withTimestamps();
    }

    public function paket(): BelongsTo
    {
        // 'package_id' adalah foreign key di tabel customers
        return $this->belongsTo(Paket::class, 'package_id');
    }

    /**
     * Relasi ke Tabel Pembayaran
     * Satu pelanggan bisa punya banyak riwayat pembayaran (invoice).
     */
    public function pembayaran(): HasMany
    {
        // 'customer_id' adalah foreign key di tabel payments
        return $this->hasMany(Pembayaran::class, 'customer_id');
    }

    /**
     * Helper Function: Cek Status Bayar Bulan Ini
     * Ini berguna banget buat nampilin badge di dashboard secara dinamis.
     */
    public function sudahBayarBulanIni()
    {
        return $this->pembayaran()
            ->whereMonth('payment_date', now()->month)
            ->whereYear('payment_date', now()->year)
            ->exists();
    }
}