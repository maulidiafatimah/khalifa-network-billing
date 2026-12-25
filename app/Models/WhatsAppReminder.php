<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppReminder extends Model
{
    protected $table = 'whatsapp_reminders';
    protected $fillable = [
        'customer_id', 'customer_name', 'phone', 'billing_period', 'due_on',
        'scheduled_on', 'amount', 'message', 'dedupe_key', 'status', 'source',
        'message_type', 'payment_id', 'dispatch_key', 'dispatch_started_at', 'wa_message_id', 'dispatch_mode', 'pdf_path', 'invoice_context', 'created_by', 'opened_at', 'confirmed_at', 'confirmed_by', 'note',
    ];

    protected $casts = [
        'due_on' => 'date', 'scheduled_on' => 'date',
        'dispatch_started_at' => 'datetime',
        'invoice_context' => 'array',
        'amount' => 'decimal:2', 'opened_at' => 'datetime', 'confirmed_at' => 'datetime',
    ];

    public function getStatusLabelAttribute(): string
    {
        return [
            'Queued' => 'Menunggu Dikirim',
            'Opened' => 'WA Dibuka',
            'Sent' => $this->dispatch_mode === 'Auto' ? 'Dikirim Gateway' : 'Dikonfirmasi Terkirim',
            'Sending' => 'Sedang Diproses',
            'Uncertain' => 'Perlu Cek WA',
            'Failed' => 'Gagal Dikirim',
            'Skipped' => 'Dilewati',
            'Cancelled' => 'Dibatalkan',
        ][$this->status] ?? $this->status;
    }

    public function getTypeLabelAttribute(): string
    {
        return [
            'Reminder'=>'Reminder sebelum jatuh tempo',
            'DueToday'=>'Jatuh Tempo Hari H',
            'Invoice'=>'Invoice Pembayaran',
        ][$this->message_type] ?? 'Reminder';
    }

    public function pembayaran()
    {
        return $this->belongsTo(Pembayaran::class, 'payment_id');
    }

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class, 'customer_id');
    }
}
