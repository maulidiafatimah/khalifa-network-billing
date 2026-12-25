<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CollectorDeposit extends Model
{
    public const PENDING = 'Pending';
    public const APPROVED = 'Approved';
    public const REJECTED = 'Rejected';

    protected $fillable = [
        'collector_id', 'collector_name', 'warung_name', 'amount',
        'deposit_date', 'deposit_time', 'status', 'collector_note',
        'validated_by', 'validated_at', 'validation_note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'deposit_date' => 'date',
        'validated_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(CollectorDepositItem::class, 'deposit_id');
    }

    public function collector()
    {
        return $this->belongsTo(Collector::class);
    }

    public function validator()
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return [
            self::PENDING => 'Menunggu Validasi',
            self::APPROVED => 'Setoran Diterima',
            self::REJECTED => 'Setoran Ditolak',
        ][$this->status] ?? $this->status;
    }

    public function getCodeAttribute(): string
    {
        return 'STR-'.$this->deposit_date->format('ym').'-'.str_pad($this->id, 5, '0', STR_PAD_LEFT);
    }
}
