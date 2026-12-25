<?php

namespace App\Services;

use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\WhatsAppGatewaySetting as Gateway;
use App\Models\WhatsAppReminder as Reminder;
use App\Models\WhatsAppReminderRecipient as Recipient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WhatsAppAutoDispatchService
{
    public function __construct(
        private WhatsAppReminderService $reminders,
        private WhatsAppNodeClient $node,
        private WhatsAppInvoicePdfService $pdf
    ) {}

    public function reconcile(): void
    {
        $entries = Reminder::whereIn('status',['Sending','Uncertain'])
            ->whereNotNull('dispatch_key')->orderByRaw("CASE WHEN status = 'Sending' THEN 0 ELSE 1 END")->orderByDesc('id')->limit(10)->get();
        foreach ($entries as $entry) {
            $reply = $this->node->receipt($entry->dispatch_key);
            if (($reply['state'] ?? '') === 'sent' && !empty($reply['messageId'])) {
                $this->record($entry,'Sent','Dikirim oleh gateway. Belum merupakan konfirmasi bahwa pelanggan membaca pesan.',$reply['messageId']);
            } elseif ($entry->status === 'Sending' && $entry->dispatch_started_at
                && now()->timestamp - $entry->dispatch_started_at->timestamp > 120) {
                $this->record($entry,'Uncertain','Pengiriman belum dapat dipastikan. Cek chat WA; tidak dikirim ulang otomatis.');
            }
        }
    }

    private function record(Reminder $entry, string $status, string $note, ?string $messageId=null): void
    {
        $values = ['status'=>$status,'note'=>mb_substr($note,0,500)];
        if ($status==='Sent') {
            $values += ['confirmed_at'=>now(),'wa_message_id'=>mb_substr((string)$messageId,0,255),'dispatch_mode'=>'Auto'];
        }
        Reminder::whereKey($entry->id)->where('dispatch_key',$entry->dispatch_key)
            ->whereIn('status',['Sending','Uncertain'])->update($values);
    }

    private function invoiceReason(Reminder $entry, Pelanggan $customer): ?string
    {
        $payment = $entry->payment_id ? Pembayaran::find($entry->payment_id) : null;
        if (!$payment || $payment->status_payment !== 'Lunas'
            || (int)$payment->customer_id !== (int)$customer->id
            || round((float)$payment->amount_paid,2) !== round((float)$entry->amount,2)) {
            return 'Pembayaran resmi tidak tersedia atau sudah berubah.';
        }
        return $this->reminders->invoicePermission($customer,$entry->phone);
    }

    private function reason(Reminder $entry, ?Pelanggan $customer): ?string
    {
        if (!$customer) return 'Pelanggan tidak tersedia.';
        if ($entry->message_type==='Invoice') return $this->invoiceReason($entry,$customer);
        $today = $this->reminders->now()->startOfDay();
        if ($entry->scheduled_on->toDateString() !== $today->toDateString()
            || $entry->billing_period !== $today->format('Y-m')) {
            return 'Jadwal sudah berlalu; tidak dikirim mundur.';
        }
        if ($reason=$this->reminders->blockingReason($customer,$today,$entry->phone)) return $reason;
        $due=$this->reminders->dueDate($customer,$today);
        if (!$due || $due->lt($today)) return 'Tanggal jatuh tempo sudah lewat atau tidak valid.';
        return null;
    }

    // Testing is a separate per-customer, per-number approval. It is never
    // inherited merely because another customer has the same phone number.
    private function testingAllowed(Reminder $entry, ?Pelanggan $customer): bool
    {
        if (!(bool)config('khalifa_whatsapp.test_mode',true)) return true;
        if (!$customer || (int)$customer->id !== (int)$entry->customer_id
            || $this->reminders->normalizePhone($customer->phone) !== $entry->phone) return false;
        return Recipient::where('customer_id',$entry->customer_id)
            ->where('phone',$entry->phone)
            ->where('enabled',true)->where('testing_enabled',true)->exists();
    }

    // Signed short-lived permission binds exactly this approved request.
    // Node also checks the existing local Bearer token. No shared phone
    // whitelist in .env and no unauthenticated sending endpoint.
    private function testingGrant(array $payload): array
    {
        $expires = time()+120;
        $input = implode("\n",[
            'dashboard-v1', $payload['key'], $payload['phone'], (string)$expires,
            hash('sha256',$payload['text']), hash('sha256',$payload['pdf']??''),
            $payload['filename']??'',
        ]);
        return ['expires'=>$expires,'signature'=>hash_hmac('sha256',$input,(string)config('khalifa_whatsapp.token'))];
    }

    public function dispatchOne(): string
    {
        $gateway=$this->reminders->settings();
        if (!$gateway->auto_send) return 'Auto-send nonaktif.';
        $testing=(bool)config('khalifa_whatsapp.test_mode',true);
        $status=$this->node->status();
        if (($status['state']??'')!=='Ready' || !empty($status['busy'])) return 'Gateway belum siap.';
        if ($testing !== (bool)($status['testMode']??true)
            || ($testing && ($status['testPolicy']??null)!=='dashboard-v1')) return 'Versi/config Node dan Laravel berbeda. Gunakan patch yang sama lalu restart kedua proses.';
        $candidate=Reminder::where('status','Queued')
            ->whereNull('dispatch_key')
            ->when($testing,fn($q)=>$q->whereExists(function ($sub) {
                $sub->selectRaw('1')->from('whatsapp_reminder_recipients as r')
                    ->whereColumn('r.customer_id','whatsapp_reminders.customer_id')
                    ->whereColumn('r.phone','whatsapp_reminders.phone')
                    ->where('r.enabled',true)->where('r.testing_enabled',true);
            }))
            ->whereDate('scheduled_on','<=',$this->reminders->now()->toDateString())
            ->orderByRaw("CASE WHEN message_type = 'Invoice' THEN 0 ELSE 1 END")
            ->orderBy('id')->first();
        if (!$candidate) return $testing ? 'Tidak ada antrean untuk penerima testing yang diizinkan.' : 'Antrean kosong.';

        $claimed = DB::transaction(function() use ($candidate) {
            $gateway=Gateway::lockForUpdate()->findOrFail(1);
            if (!$gateway->auto_send) return null;
            $customer=$candidate->customer_id ? Pelanggan::with('paket')->lockForUpdate()->find($candidate->customer_id) : null;
            $entry=Reminder::lockForUpdate()->find($candidate->id);
            if (!$entry || $entry->status!=='Queued' || $entry->dispatch_key) return null;
            if ($reason=$this->reason($entry,$customer)) {
                $entry->update(['status'=>'Skipped','note'=>$reason]);
                return null;
            }
            if (!$this->testingAllowed($entry,$customer)) return null;
            $payload=[];
            if ($entry->message_type==='Invoice') {
                try {
                    $payment=Pembayaran::findOrFail($entry->payment_id);
                    app(WhatsAppInvoiceDetailsService::class)->upgradePending($entry,$gateway,$payment,$customer);
                    $file=$this->pdf->build($entry);
                    $payload=['pdf'=>base64_encode($file['bytes']),'filename'=>$file['filename']];
                    $entry->pdf_path=$file['path'];
                } catch (\Throwable $error) {
                    $entry->update(['status'=>'Failed','dispatch_mode'=>'Auto','note'=>'PDF gagal dibuat. Periksa instalasi Dompdf / storage sebelum mencoba manual.']);
                    return null;
                }
            } else {
                $today=$this->reminders->now()->startOfDay();
                $due=$this->reminders->dueDate($customer,$today);
                $offset=(int)$today->diffInDays($due,false);
                if ($entry->source==='Scheduled' && !in_array($offset,array_map('intval',$gateway->reminder_days),true)) {
                    $entry->update(['status'=>'Skipped','note'=>'Jadwal berubah dan tidak lagi sesuai pengaturan.']);
                    return null;
                }
                $type=$today->toDateString()===$due->toDateString()?'DueToday':'Reminder';
                $entry->fill(['message_type'=>$type,'due_on'=>$due->toDateString(),
                    'amount'=>$customer->paket->price,'message'=>$this->reminders->renderMessage($gateway,$customer,$due,$type)]);
            }
            $entry->fill(['dispatch_key'=>(string)Str::uuid(),'dispatch_started_at'=>now(),'dispatch_mode'=>'Auto','status'=>'Sending','note'=>null]);
            $entry->save();
            // Commit the status before a network request; never hold a DB lock while sending.
            return [$entry,$payload+['key'=>$entry->dispatch_key,'phone'=>$entry->phone,'text'=>$entry->message]];
        },3);
        if (!$claimed) return 'Antrean berubah atau dilewati.';
        [$entry,$payload]=$claimed;

        // Recheck just before opening the network request.
        $customer=Pelanggan::with('paket')->find($entry->customer_id);
        if ($reason=$this->reason($entry,$customer)) {
            $this->record($entry,'Skipped',$reason);
            return 'Antrean sudah tidak layak dikirim.';
        }
        if (!$this->testingAllowed($entry,$customer)) {
            Reminder::whereKey($entry->id)->where('dispatch_key',$entry->dispatch_key)->where('status','Sending')->update([
                'status'=>'Queued','dispatch_key'=>null,'dispatch_started_at'=>null,'dispatch_mode'=>null,
                'note'=>'Menunggu izin penerima testing.',
            ]);
            return 'Izin testing berubah; antrean ditahan.';
        }
        if (!(Gateway::find(1)?->auto_send)) {
            Reminder::whereKey($entry->id)->where('dispatch_key',$entry->dispatch_key)->where('status','Sending')->update([
                'status'=>'Queued','dispatch_key'=>null,'dispatch_started_at'=>null,'dispatch_mode'=>null,
            ]);
            return 'Auto-send dinonaktifkan.';
        }

        if ($testing) $payload['testGrant']=$this->testingGrant($payload);
        $reply=$this->node->send($payload);
        $state=$reply['state']??'Offline';
        if ($state==='sent' && !empty($reply['messageId'])) {
            $this->record($entry,'Sent','Dikirim oleh gateway. Belum merupakan konfirmasi bahwa pelanggan membaca pesan.',$reply['messageId']);
            return 'Satu pesan terkirim.';
        }
        if ($state==='waiting') {
            // Node explicitly returned before attempting a send.
            Reminder::whereKey($entry->id)->where('dispatch_key',$entry->dispatch_key)->where('status','Sending')->update([
                'status'=>'Queued','dispatch_key'=>null,'dispatch_started_at'=>null,'dispatch_mode'=>null,
                'note'=>'Gateway belum siap. Menunggu koneksi.',
            ]);
            return 'Gateway sibuk; menunggu.';
        }
        if ($state==='rejected') {
            // Explicit pre-send rejection, safe to review and use manual mode.
            Reminder::whereKey($entry->id)->where('dispatch_key',$entry->dispatch_key)->where('status','Sending')->update([
                'status'=>'Failed','dispatch_key'=>null,'dispatch_started_at'=>null,
                'note'=>mb_substr((string)($reply['reason']??'Gateway menolak pengiriman.'),0,500),
            ]);
            return 'Satu pesan ditolak sebelum dikirim.';
        }
        $this->record($entry,'Uncertain','Pengiriman tidak dapat dipastikan. Cek percakapan WhatsApp; tidak diulang otomatis.');
        return 'Perlu cek pengiriman.';
    }
}
