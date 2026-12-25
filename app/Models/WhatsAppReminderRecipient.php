<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppReminderRecipient extends Model
{
    protected $table = 'whatsapp_reminder_recipients';
    protected $fillable = ['customer_id', 'phone', 'enabled', 'confirmed_by', 'confirmed_at', 'invoice_enabled', 'testing_enabled', 'testing_confirmed_at', 'testing_confirmed_by'];
    protected $casts = ['enabled' => 'boolean', 'invoice_enabled'=>'boolean', 'testing_enabled'=>'boolean', 'testing_confirmed_at'=>'datetime', 'confirmed_at' => 'datetime'];

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class, 'customer_id');
    }
}
