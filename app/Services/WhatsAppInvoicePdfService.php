<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\WhatsAppReminder as Reminder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class WhatsAppInvoicePdfService
{
    public function build(Reminder $entry, bool $reprint = false): array
    {
        $payment = Pembayaran::with('pelanggan.paket')->find($entry->payment_id);
        if (!$payment || !$payment->pelanggan || $payment->status_payment !== 'Lunas'
            || (int)$payment->customer_id !== (int)$entry->customer_id
            || round((float)$payment->amount_paid,2) !== round((float)$entry->amount,2)) {
            throw new RuntimeException('Pembayaran resmi tidak valid.');
        }
        $number = 'INV-'.str_pad((string)$payment->id,5,'0',STR_PAD_LEFT);
        $filename = $number.'.pdf';
        // Keep already-created snapshots private; do not replace historical PDFs
        // when package names, addresses or company name change later.
        $disk = Storage::disk('local');
        $path = $entry->pdf_path;
        if (!$reprint && is_string($path) && preg_match('~^wa-invoices/[0-9]{4}-[0-9]{2}/'.preg_quote($number,'~').'-[a-f0-9]{16}\\.pdf$~D',$path) && $disk->exists($path)) {
            return ['bytes'=>$disk->get($path),'filename'=>$filename,'path'=>$path];
        }
        $data=$entry->invoice_context??app(WhatsAppInvoiceDetailsService::class)->snapshot($payment,$payment->pelanggan);
        $layout = 'rc2:';
        if ($reprint) {
            $layout = 'reprint:'
                .hash_file('sha256',resource_path('views/invoice/wa-pdf.blade.php')).':'
                .hash_file('sha256',public_path('khalifa/invoice-logo.png')).':'
                .hash_file('sha256',public_path('khalifa/invoice-router.png')).':';
        }
        $hash = substr(hash('sha256',$layout.json_encode($data, JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)),0,16);
        $path = ($reprint ? 'invoice-reprints/' : 'wa-invoices/').$data['periodKey'].'/'.$number.'-'.$hash.'.pdf';
        $bytes = $disk->exists($path) ? $disk->get($path) : Pdf::loadView('invoice.wa-pdf',$data)
            ->setPaper('a4','portrait')
            ->setOption(['isRemoteEnabled'=>false,'isPhpEnabled'=>false,'isJavascriptEnabled'=>false])
            ->output();
        if (!is_string($bytes) || !str_starts_with($bytes,'%PDF-') || strlen($bytes)>5*1024*1024) {
            throw new RuntimeException('PDF invoice tidak valid.');
        }
        if (!$disk->exists($path) && !$disk->put($path,$bytes)) throw new RuntimeException('PDF gagal disimpan.');
        return ['bytes'=>$bytes,'filename'=>$filename,'path'=>$path];
    }
}
