<?php

namespace App\Services;

use App\Models\CollectorPaymentSubmission;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Setting;
use App\Models\WhatsAppGatewaySetting as Gateway;
use App\Models\WhatsAppReminder as Reminder;
use Carbon\Carbon;
use RuntimeException;

class WhatsAppInvoiceDetailsService
{
    public const DEFAULT_ADMIN_TEMPLATE = "Halo {nama},\n\nPembayaran internet {perusahaan} telah diterima.\nNo. Invoice: {invoice}\nPeriode: {periode}\nTanggal bayar: {tanggal_bayar}\nJam bayar: {jam_bayar}\nPaket: {paket}\nPembayaran melalui: {kanal_pembayaran}\nMetode: {metode}\nTotal: {nominal}\nStatus: LUNAS\n\nTerima kasih atas pembayaran Anda.";
    public const DEFAULT_COLLECTOR_TEMPLATE = "Halo {nama},\n\nPembayaran internet {perusahaan} melalui mitra telah diterima.\nNo. Invoice: {invoice}\nPeriode: {periode}\nTanggal bayar: {tanggal_bayar}\nJam bayar: {jam_bayar}\nPaket: {paket}\nPembayaran melalui: {kanal_pembayaran}\nNama mitra: {nama_mitra}\nKolektor: {nama_kolektor}\nMetode: {metode}\nTotal: {nominal}\nValidasi: {status_validasi}\nStatus: LUNAS\n\nTerima kasih atas pembayaran Anda.";

    private const LEGACY_ADMIN_TEMPLATE = "Halo {nama},\n\nPembayaran internet {perusahaan} telah diterima.\nNo. Invoice: {invoice}\nPeriode: {periode}\nTanggal bayar: {tanggal_bayar}\nPaket: {paket}\nMetode: {metode}\nTotal: {nominal}\nStatus: LUNAS\n\nTerima kasih atas pembayaran Anda.";

    public static function adminTemplate(Gateway $gateway): string
    {
        $saved=$gateway->invoice_template;
        return $saved===null || $saved===self::LEGACY_ADMIN_TEMPLATE ? self::DEFAULT_ADMIN_TEMPLATE : (string)$saved;
    }

    private static function paymentTime($value): string
    {
        if ($value instanceof \DateTimeInterface) return $value->format('H:i:s').' WIB';
        $value=trim((string)$value);
        if (preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/D',$value)) {
            return $value.' WIB';
        }
        // Do not fabricate a timestamp for imported/legacy transactions.
        return 'Tidak tercatat';
    }

    public function snapshot(Pembayaran $payment, Pelanggan $customer): array
    {
        if ($payment->status_payment!=='Lunas' || (int)$payment->customer_id!==(int)$customer->id) {
            throw new RuntimeException('Pembayaran resmi tidak valid.');
        }
        // Identify collector payments by their linked, approved submission.
        // Cash is NOT used to infer channel, because admin can record cash too.
        $submission=CollectorPaymentSubmission::where('payment_id',$payment->id)->first();
        if ($submission && ($submission->status!==CollectorPaymentSubmission::APPROVED
            || (int)$submission->customer_id!==(int)$customer->id
            || round((float)$submission->amount_paid,2)!==round((float)$payment->amount_paid,2))) {
            throw new RuntimeException('Pengajuan kolektor belum valid atau tidak sesuai pembayaran.');
        }
        $date=Carbon::parse($payment->payment_date,'Asia/Jakarta');
        if ($submission && Carbon::parse($submission->payment_date,'Asia/Jakarta')->toDateString()!==$date->toDateString()) {
            throw new RuntimeException('Tanggal pembayaran kolektor tidak sesuai.');
        }
        $months=[1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
        $method=['cash'=>'Tunai','transfer'=>'Transfer Bank'][strtolower((string)$payment->payment_method)]??(string)$payment->payment_method;
        return [
            'number'=>'INV-'.str_pad((string)$payment->id,5,'0',STR_PAD_LEFT),
            'company'=>(string)(Setting::where('key','company_name')->value('value')??'Khalifa Network'),
            'customer'=>(string)$customer->customer_name,
            'address'=>(string)($customer->address??'-'),
            'paidDate'=>$date->format('d/m/Y'),
            // A collector's original input time, not the approval time.
            'paidTime'=>self::paymentTime($submission ? $submission->payment_time : $payment->payment_time),
            'period'=>$months[$date->month].' '.$date->year,
            'periodKey'=>$date->format('Y-m'),
            'package'=>(string)($customer->paket->package_name??'Layanan Internet'),
            'method'=>$method,
            'amount'=>'Rp '.number_format($payment->amount_paid,0,',','.'),
            'channel'=>$submission?'Mitra Kolektor':'Admin',
            'isCollector'=>(bool)$submission,
            'partner'=>$submission?(string)($submission->warung_name?:'Tidak tercatat'):null,
            'collector'=>$submission?(string)($submission->collector_name?:'Tidak tercatat'):null,
            'validation'=>$submission?'Disetujui Admin':'Dicatat Admin',
            'validatedAt'=>$submission?($submission->validated_at
                ?$submission->validated_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s').' WIB'
                :'Tidak tercatat'):null,
        ];
    }

    public function message(Gateway $gateway,array $data): string
    {
        $template=$data['isCollector']
            ? ($gateway->collector_invoice_template??self::DEFAULT_COLLECTOR_TEMPLATE)
            : self::adminTemplate($gateway);
        $map=[
            '{nama}'=>$data['customer'],'{perusahaan}'=>$data['company'],'{invoice}'=>$data['number'],
            '{periode}'=>$data['period'],'{tanggal_bayar}'=>$data['paidDate'],'{jam_bayar}'=>$data['paidTime'],
            '{paket}'=>$data['package'],'{metode}'=>$data['method'],'{nominal}'=>$data['amount'],
            '{kanal_pembayaran}'=>$data['channel'],
            '{nama_mitra}'=>$data['partner']??'-','{nama_kolektor}'=>$data['collector']??'-',
            '{status_validasi}'=>$data['validation'],'{waktu_validasi}'=>$data['validatedAt']??'-',
        ];
        $message=strtr($template,$map);
        // Preserve saved/custom templates, including the legacy admin
        // template, while ensuring the requested details are present.
        $required=['{jam_bayar}'=>'Jam bayar','{kanal_pembayaran}'=>'Pembayaran melalui'];
        if ($data['isCollector']) {
            $required+=['{nama_mitra}'=>'Nama mitra','{nama_kolektor}'=>'Kolektor','{status_validasi}'=>'Validasi'];
        }
        foreach ($required as $key=>$label) {
            if (!str_contains($template,$key)) $message.="\n".$label.': '.$map[$key];
        }
        return $message;
    }

    // Caller holds the customer/reminder locks. Change only old invoices
    // that were never opened or submitted to the gateway.
    public function upgradePending(Reminder $entry,Gateway $gateway,Pembayaran $payment,Pelanggan $customer): bool
    {
        if ($entry->message_type!=='Invoice' || $entry->invoice_context || $entry->opened_at
            || $entry->dispatch_key || $entry->wa_message_id
            || !in_array($entry->status,['Queued','Failed'],true)) return false;
        $data=$this->snapshot($payment,$customer);
        $entry->fill([
            'invoice_context'=>$data,'message'=>$this->message($gateway,$data),
            // Old preview PDF lacked channel/time. It is not overwritten,
            // but a new snapshot PDF will be used for this unsent entry.
            'pdf_path'=>null,
        ])->save();
        return true;
    }
}
