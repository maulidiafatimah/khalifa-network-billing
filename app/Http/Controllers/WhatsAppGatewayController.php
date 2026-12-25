<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Setting;
use App\Models\WhatsAppReminder as Reminder;
use App\Models\WhatsAppReminderRecipient as Recipient;
use App\Services\WhatsAppReminderService as Service;
use App\Services\WhatsAppNodeClient;
use App\Services\WhatsAppInvoicePdfService;
use App\Services\WhatsAppInvoiceDetailsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WhatsAppGatewayController extends Controller
{
    private function guardAdmin(): void
    {
        abort_unless(auth()->user()->role === 'admin', 403);
    }

    public function index(Request $request, Service $service)
    {
        $this->guardAdmin();
        $filter = $request->validate([
            'status' => 'nullable|in:all,Queued,Opened,Sending,Uncertain,Sent,Failed,Skipped,Cancelled',
            'type'=>'nullable|in:all,Reminder,DueToday,Invoice',
            'search' => 'nullable|string|max:100',
            'customer_search' => 'nullable|string|max:100',
        ]);

        $gateway = $service->settings();
        $globalDueDate = (string) (Setting::where('key','due_date')->value('value') ?? '');
        $status = $filter['status'] ?? 'all';
        $type = $filter['type'] ?? 'all';
        $search = trim($filter['search'] ?? '');
        $customerSearch = trim($filter['customer_search'] ?? '');

        $reminders = Reminder::query()
            ->when($status !== 'all', fn($q) => $q->where('status', $status))
            ->when($type !== 'all', fn($q) => $q->where('message_type',$type))
            ->when($search !== '', fn($q) => $q->where(function ($s) use ($search) {
                $s->where('customer_name', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%');
            }))
            ->orderByDesc('scheduled_on')->orderByDesc('id')
            ->paginate(12, ['*'], 'reminder_page')->withQueryString();

        $counts = Reminder::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $customers = Pelanggan::query()
            ->whereNotNull('phone')->where('phone', '<>', '')
            ->when($customerSearch !== '', fn($q) => $q->where(function ($s) use ($customerSearch) {
                $s->where('customer_name', 'like', '%'.$customerSearch.'%')
                    ->orWhere('phone', 'like', '%'.$customerSearch.'%');
            }))
            ->orderBy('customer_name')->paginate(10, ['*'], 'customer_page')->withQueryString();

        // Hanya pelanggan di halaman ini, tanpa mengubah tabel customers.
        $recipients = Recipient::whereIn('customer_id', $customers->pluck('id'))->get()->keyBy('customer_id');
        $normalized = $customers->getCollection()->mapWithKeys(fn($c) => [$c->id => $service->normalizePhone($c->phone)]);

        $testMode = (bool)config('khalifa_whatsapp.test_mode',true);
        $queueRecipients = Recipient::whereIn('customer_id', $reminders->pluck('customer_id'))
            ->get()->keyBy('customer_id');
        $wait = $gateway->last_opened_at
            ? max(0, 20 - (now()->timestamp - $gateway->last_opened_at->timestamp)) : 0;
        return view('whatsapp.index', compact(
            'gateway','counts','reminders','customers','recipients','normalized','status','search','customerSearch','wait','globalDueDate','type','testMode','queueRecipients'
        ));
    }

    public function connection(WhatsAppNodeClient $node, Service $service)
    {
        $this->guardAdmin();
        $settings = $service->settings();
        $status = $node->status();
        $state = (string)($status['state'] ?? 'Offline');
        $qr = $status['qr'] ?? null;
        if (!is_string($qr) || !str_starts_with($qr,'data:image/png;base64,') || strlen($qr)>200000) $qr=null;
        return response()->json([
            'state'=>$state,
            'qr'=>$qr,
            'sender'=>$status['sender'] ?? null,
            'auto_send'=>(bool)$settings->auto_send,
            'worker_online'=>$settings->worker_seen_at && now()->timestamp-$settings->worker_seen_at->timestamp<125,
            'test_mode'=>(bool)config('khalifa_whatsapp.test_mode',true),
            'test_policy'=>$status['testPolicy'] ?? null,
        ])->header('Cache-Control','no-store, private');
    }

    public function invoicePdf($id, WhatsAppInvoicePdfService $pdf, Service $service)
    {
        $this->guardAdmin();
        $initial=Reminder::where('message_type','Invoice')->findOrFail($id);
        try {
            $gateway=$service->settings();
            $file=DB::transaction(function () use ($initial,$gateway,$pdf) {
                $customer=$initial->customer_id ? Pelanggan::with('paket')->lockForUpdate()->find($initial->customer_id) : null;
                $entry=Reminder::lockForUpdate()->findOrFail($initial->id);
                if ($entry->message_type!=='Invoice') throw new \RuntimeException('Invoice tidak tersedia.');
                $payment=$entry->payment_id ? Pembayaran::find($entry->payment_id) : null;
                if ($customer && $payment) {
                    app(WhatsAppInvoiceDetailsService::class)->upgradePending($entry,$gateway,$payment,$customer);
                }
                $file=$pdf->build($entry);
                if ($entry->pdf_path!==$file['path']) $entry->update(['pdf_path'=>$file['path']]);
                return $file;
            },3);
        } catch (\Throwable $error) {
            return back()->with('error','PDF belum tersedia. Periksa pembayaran dan instalasi Dompdf.');
        }
        return response($file['bytes'],200,[
            'Content-Type'=>'application/pdf',
            'Content-Disposition'=>'inline; filename="'.$file['filename'].'"',
            'Cache-Control'=>'no-store, private',
            'X-Content-Type-Options'=>'nosniff',
        ]);
    }

    public function retry($id)
    {
        $this->guardAdmin();
        $changed=Reminder::whereKey($id)->where('status','Failed')->whereNull('dispatch_key')
            ->where('dispatch_mode','Auto')->update(['status'=>'Queued','note'=>null]);
        return back()->with($changed?'success':'error',$changed
            ? 'Pesan masuk antrean ulang.' : 'Status pesan tidak mengizinkan percobaan ulang.');
    }

    public function dueDate()
    {
        $this->guardAdmin();
        return response()->json([
            'due_date' => (string) (Setting::where('key','due_date')->value('value') ?? ''),
        ])->header('Cache-Control','no-store');
    }

    public function updateSettings(Request $request, Service $service)
    {
        $this->guardAdmin();
        $data = $request->validate([
            'auto_queue' => 'nullable|boolean',
            'auto_invoice'=>'nullable|boolean',
            'auto_send'=>'nullable|boolean',
            'reminder_days' => 'required|array|min:1|max:8',
            'reminder_days.*' => 'integer|distinct|in:0,1,2,3,5,7,10,14',
            'message_template' => 'required|string|max:1200',
            'due_today_template'=>'required|string|max:1200',
            'invoice_template'=>'required|string|max:1200',
            'collector_invoice_template'=>'required|string|max:1200',
        ]);
        if ($request->boolean('auto_send') && !preg_match('/^[a-f0-9]{64}$/i',(string)config('khalifa_whatsapp.token'))) {
            return back()->withInput()->with('error','Jalankan SETUP-WA.ps1 dan php artisan config:clear sebelum mengaktifkan auto-send.');
        }
        $gateway = $service->settings();
        $gateway->update([
            'auto_queue' => $request->boolean('auto_queue'),
            'reminder_days' => array_values(array_map('intval', $data['reminder_days'])),
            'message_template' => $data['message_template'],
            'due_today_template'=>$data['due_today_template'],
            'invoice_template'=>$data['invoice_template'],
            'collector_invoice_template'=>$data['collector_invoice_template'],
            'auto_invoice'=>$request->boolean('auto_invoice'),
            'auto_send'=>$request->boolean('auto_send'),
        ]);
        return back()->with('success', 'Pengaturan reminder tersimpan. Template berlaku untuk antrean baru.');
    }

    // Preserve the existing form/redirect fallback. JSON is only requested by
    // the recipient-row enhancement; no authorization or consent is bypassed.
    private function recipientResponse(Request $request, $id, Service $service, bool $ok, string $message)
    {
        if (!$request->expectsJson()) {
            return back()->with($ok ? 'success' : 'error', $message);
        }
        if (!$ok) {
            return response()->json(['ok'=>false, 'message'=>$message], 422)
                ->header('Cache-Control', 'private, no-store');
        }
        $customer = Pelanggan::findOrFail($id);
        $recipientPhone = $service->normalizePhone($customer->phone);
        $recipientRecord = Recipient::where('customer_id', $id)->first();
        $testMode = (bool) config('khalifa_whatsapp.test_mode', true);
        $testingPhone = $recipientPhone && $recipientRecord && $recipientRecord->enabled
            && $recipientRecord->testing_enabled && $recipientRecord->phone === $recipientPhone
            ? $recipientPhone : null;
        return response()->json([
            'ok'=>true, 'message'=>$message, 'customer_id'=>$customer->id,
            'row_html'=>view('whatsapp._recipient-row', compact('customer','recipientPhone','recipientRecord','testMode'))->render(),
            'testing_phone'=>$testingPhone,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function recipient(Request $request, $id, Service $service)
    {
        $this->guardAdmin();
        $data = $request->validate([
            'permission' => 'nullable|in:reminder,testing',
            'enabled' => 'required|boolean',
            'consent' => $request->boolean('enabled') ? 'accepted' : 'nullable',
        ]);

        if ($request->boolean('enabled') && !$request->boolean('consent')) {
            return $this->recipientResponse($request, $id, $service, false, 'Konfirmasi izin pelanggan wajib diisi.');
        }

        if (($data['permission'] ?? 'reminder') === 'testing') {
            $enabled = $request->boolean('enabled');
            $ok = DB::transaction(function () use ($id, $enabled, $service) {
                $customer = Pelanggan::lockForUpdate()->findOrFail($id);
                $recipient = Recipient::where('customer_id',$customer->id)->lockForUpdate()->first();
                if (!$recipient) return false;
                if ($enabled) {
                    $phone = $service->normalizePhone($customer->phone);
                    if (!$phone || !$recipient->enabled || $recipient->phone !== $phone) return false;
                }
                $recipient->update([
                    'testing_enabled'=>$enabled,
                    'testing_confirmed_at'=>now(),
                    'testing_confirmed_by'=>auth()->id(),
                ]);
                return true;
            },3);
            return $this->recipientResponse($request, $id, $service, $ok, $ok
                ? ($enabled?'Penerima testing diizinkan.':'Izin testing dinonaktifkan.')
                : 'Aktifkan izin reminder dengan nomor WA yang valid terlebih dahulu.');
        }

        $result = DB::transaction(function () use ($id, $data, $service) {
            $customer = Pelanggan::lockForUpdate()->findOrFail($id);
            if (!$data['enabled']) {
                Recipient::where('customer_id', $customer->id)->update([
                    'enabled' => false, 'invoice_enabled'=>false, 'testing_enabled'=>false,
                    'testing_confirmed_at'=>now(), 'testing_confirmed_by'=>auth()->id(), 'confirmed_at' => now(), 'confirmed_by' => auth()->id(),
                ]);
                return true;
            }
            $phone = $service->normalizePhone($customer->phone);
            if (!$phone) return false;
            Recipient::updateOrCreate(['customer_id'=>$customer->id], [
                'phone'=>$phone,
                'enabled'=>true,
                'invoice_enabled'=>false,
                'testing_enabled'=>false,
                'testing_confirmed_at'=>null,
                'testing_confirmed_by'=>null,
                'confirmed_at'=>now(),
                'confirmed_by'=>auth()->id(),
            ]);
            return true;
        }, 3);

        return $this->recipientResponse($request, $id, $service, $result, $result
            ? 'Pengaturan izin reminder diperbarui.'
            : 'Nomor WhatsApp pelanggan tidak valid.');
    }

    public function invoiceRecipient(Request $request, $id, Service $service)
    {
        $this->guardAdmin();
        $data = $request->validate([
            'enabled'=>'required|boolean',
            'consent'=>$request->boolean('enabled') ? 'accepted' : 'nullable',
        ]);
        $ok = DB::transaction(function () use ($id,$data,$service) {
            $customer = Pelanggan::lockForUpdate()->findOrFail($id);
            $recipient = Recipient::where('customer_id',$id)->lockForUpdate()->first();
            if (!$recipient || !$recipient->enabled || $recipient->phone !== $service->normalizePhone($customer->phone)) {
                return false;
            }
            $recipient->update(['invoice_enabled'=>(bool)$data['enabled']]);
            return true;
        },3);
        return $this->recipientResponse($request, $id, $service, $ok, $ok
            ? 'Izin invoice berhasil diperbarui.'
            : 'Aktifkan izin reminder/nomor WA yang valid terlebih dahulu.');
    }

    public function queueLatestInvoice($id, Service $service)
    {
        $this->guardAdmin();
        $payment = Pembayaran::where('customer_id',$id)->where('status_payment','Lunas')
            ->orderByDesc('payment_date')->orderByDesc('id')->first();
        if (!$payment) return back()->with('error','Belum ada pembayaran resmi yang lunas.');
        [$ok,$message] = $service->prepareInvoice((int)$payment->id,auth()->id(),false);
        return back()->with($ok?'success':'error',$message);
    }

    public function queueOne($id, Service $service)
    {
        $this->guardAdmin();
        [$ok, $message] = $service->prepareOne((int)$id, 'Manual', auth()->id());
        return back()->with($ok ? 'success' : 'error', $message);
    }

    public function prepareToday(Service $service)
    {
        $this->guardAdmin();
        $created = $service->prepareToday(auth()->id());
        return back()->with('success', $created.' reminder baru masuk antrean hari ini.');
    }

    public function open($id, Service $service)
    {
        $this->guardAdmin();
        [$ok, $result] = $service->openReminder((int)$id);
        if (request()->expectsJson()) {
            return $ok
                ? response()->json(['url'=>$result])
                : response()->json(['message'=>$result], 422);
        }
        return $ok ? redirect()->away($result) : back()->with('error', $result);
    }

    public function confirm(Request $request, $id)
    {
        $this->guardAdmin();
        $data = $request->validate([
            'decision' => 'required|in:sent,failed,cancel',
            'note' => 'nullable|required_if:decision,failed,cancel|string|max:500',
        ]);

        $result = DB::transaction(function () use ($id, $data) {
            $reminder = Reminder::lockForUpdate()->findOrFail($id);
            if ($data['decision'] === 'cancel') {
                if (!in_array($reminder->status, ['Queued','Opened','Failed','Uncertain'], true)) return false;
                $status = 'Cancelled';
            } else {
                if ($reminder->status !== 'Opened' && !($reminder->status === 'Uncertain' && $data['decision'] === 'sent')) return false;
                $status = $data['decision'] === 'sent' ? 'Sent' : 'Failed';
            }
            $reminder->update([
                'status'=>$status,
                'confirmed_at'=>now(),
                'confirmed_by'=>auth()->id(),
                'note'=>$data['note'] ?? null,
            ]);
            return true;
        }, 3);

        return $result ? back()->with('success', 'Riwayat reminder diperbarui.')
            : back()->with('error', 'Status reminder sudah berubah. Muat ulang halaman.');
    }
}
