<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CollectorDepositItem extends Model
{
    protected $fillable = [
        'deposit_id', 'submission_id', 'customer_name',
        'payment_date', 'amount', 'active',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
        'active' => 'boolean',
    ];

    public function deposit()
    {
        return $this->belongsTo(CollectorDeposit::class);
    }

    public function submission()
    {
        return $this->belongsTo(CollectorPaymentSubmission::class);
    }
}
