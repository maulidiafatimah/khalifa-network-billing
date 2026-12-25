<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CollectorPaymentSubmission extends Model
{
    public const PENDING = 'Pending';
    public const APPROVED = 'Approved';
    public const CORRECTION = 'Correction';
    public const CANCELLED = 'Cancelled';

    protected $fillable = [
        'customer_id', 'collector_id', 'collector_name', 'warung_name',
        'amount_paid', 'expected_amount', 'payment_date', 'payment_time',
        'status', 'payment_id', 'validated_by', 'validated_at',
        'validation_note', 'collector_note',
    ];

    protected $casts = [
        'amount_paid' => 'decimal:2',
        'expected_amount' => 'decimal:2',
        'payment_date' => 'date',
        'validated_at' => 'datetime',
    ];

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class, 'customer_id');
    }

    public function pembayaran()
    {
        return $this->belongsTo(Pembayaran::class, 'payment_id');
    }

    public function collector()
    {
        return $this->belongsTo(Collector::class, 'collector_id');
    }

    public function validator()
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function scopeOpen($query)
    {
        return $query->whereIn('status', [self::PENDING, self::CORRECTION]);
    }

    public function scopePeriod($query, $bulan, $tahun)
    {
        return $query->whereMonth('payment_date', $bulan)->whereYear('payment_date', $tahun);
    }

    public function getStatusLabelAttribute(): string
    {
        return [
            self::PENDING => 'Menunggu Validasi',
            self::APPROVED => 'Disetujui Admin',
            self::CORRECTION => 'Perlu Koreksi',
            self::CANCELLED => 'Dibatalkan',
        ][$this->status] ?? $this->status;
    }
}
