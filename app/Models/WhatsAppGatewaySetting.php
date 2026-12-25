<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppGatewaySetting extends Model
{
    protected $table = 'whatsapp_gateway_settings';
    protected $fillable = ['id', 'auto_queue', 'reminder_days', 'message_template', 'last_opened_at', 'due_today_template', 'invoice_template', 'collector_invoice_template', 'auto_invoice', 'auto_send', 'worker_seen_at'];
    protected $casts = [
        'auto_queue' => 'boolean',
        'auto_invoice' => 'boolean',
        'auto_send' => 'boolean',
        'worker_seen_at' => 'datetime',
        'reminder_days' => 'array',
        'last_opened_at' => 'datetime',
    ];
}
