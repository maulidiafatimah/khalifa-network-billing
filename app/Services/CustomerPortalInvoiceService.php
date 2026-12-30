<?php

namespace App\Services;

use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\WhatsAppReminder as Reminder;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use RuntimeException;

class CustomerPortalInvoiceService
{
    public function __construct(private WhatsAppInvoicePdfService $pdf, private CustomerPortalAccess $access) {}

    public function build(Pelanggan $owner, string $paymentId): array
    {
        // Use the same customer-first lock order as payment/notification flows.
        // Never accept a customer ID, filename, or storage path from a URL.
        return DB::transaction(function () use ($owner, $paymentId) {
            $customer = Pelanggan::with('paket')->lockForUpdate()->findOrFail($owner->id);
            $phone = $this->access->phone($owner->phone);
            if (!$phone || !$this->access->allowed($customer, $phone)) {
                throw (new ModelNotFoundException)->setModel(Pelanggan::class);
            }
            $payment = Pembayaran::where('customer_id', $customer->id)
                ->where('status_payment', 'Lunas')->lockForUpdate()->findOrFail($paymentId);
            return $this->official($customer, $payment);
        }, 3);
    }

    // Only call from a role-checked receipt route or from the authenticated portal above.
    public function official(Pelanggan $customer, Pembayaran $payment): array
    {
        if ((int)$payment->customer_id !== (int)$customer->id || $payment->status_payment !== 'Lunas') {
            throw new RuntimeException('Pembayaran resmi tidak valid.');
        }
        $entry = Reminder::where('customer_id', $customer->id)
            ->where('payment_id', $payment->id)
            ->where('message_type', 'Invoice')
            ->where('amount', $payment->amount_paid)
            ->orderByRaw("CASE WHEN status = 'Sent' THEN 0 ELSE 1 END")
            ->orderByDesc('id')->first();

        // Prefer the exact archived WhatsApp PDF, when present. Do not
        // create/modify a reminder row just to let a customer read a receipt.
        $number = 'INV-'.str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT);
        $period = Carbon::parse($payment->payment_date, 'Asia/Jakarta')->format('Y-m');
        if ($entry && $entry->pdf_path) {
            $pattern = '~^wa-invoices/'.preg_quote($period, '~').'/'.preg_quote($number, '~').'-[a-f0-9]{16}\.pdf$~D';
            if (!preg_match($pattern, $entry->pdf_path)) {
                // Do not trust a mismatched path; use the invoice snapshot.
                $entry->pdf_path = null;
            }
        }
        if ($entry && $entry->invoice_context) {
            $context = $entry->invoice_context;
            $expectedAmount = 'Rp '.number_format($payment->amount_paid, 0, ',', '.');
            if (!is_array($context)
                || ($context['number'] ?? '') !== $number
                || ($context['periodKey'] ?? '') !== $period
                || ($context['amount'] ?? '') !== $expectedAmount
                || ($context['paidDate'] ?? '') !== Carbon::parse($payment->payment_date, 'Asia/Jakarta')->format('d/m/Y')) {
                $entry = null;
            }
        }
        // No WA invoice? Build a private receipt directly from the official
        // payment, without checking messaging consent or queuing a message.
        // This model is intentionally never saved.
        if (!$entry) {
            $entry = new Reminder([
                'customer_id' => $customer->id,
                'payment_id' => $payment->id,
                'amount' => $payment->amount_paid,
                'message_type' => 'Invoice',
                'pdf_path' => null,
                'invoice_context' => null,
            ]);
        }
        $file = $this->pdf->build($entry, true);
        if (!isset($file['bytes'], $file['filename'])
            || !is_string($file['bytes']) || !str_starts_with($file['bytes'], '%PDF-')
            || strlen($file['bytes']) > 5 * 1024 * 1024
            || $file['filename'] !== $number.'.pdf') {
            throw new RuntimeException('Invoice tidak valid.');
        }
        return $file;
    }
}
