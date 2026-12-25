<?php

namespace App\Services;

use App\Models\CollectorPaymentSubmission;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Setting;
use App\Models\WhatsAppGatewaySetting as Gateway;
use App\Models\WhatsAppReminder as Reminder;
use App\Models\WhatsAppReminderRecipient as Recipient;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WhatsAppReminderService
{
    public const DEFAULT_TEMPLATE = "Halo {nama},\n\nPengingat tagihan internet {perusahaan} periode {periode}.\nPaket: {paket}\nTagihan: {nominal}\nJatuh tempo: {jatuh_tempo}\n\nMohon melakukan pembayaran sebelum jatuh tempo. Jika sudah membayar, silakan hubungi admin.\nTerima kasih.";

    public const DEFAULT_DUE_TODAY_TEMPLATE = "Halo {nama},\n\nHari ini ({jatuh_tempo}) adalah batas pembayaran tagihan internet {perusahaan} periode {periode}.\nPaket: {paket}\nTagihan: {nominal}\n\nMohon segera melakukan pembayaran. Terima kasih.";

    public const DEFAULT_INVOICE_TEMPLATE = WhatsAppInvoiceDetailsService::DEFAULT_ADMIN_TEMPLATE;
    public const DEFAULT_COLLECTOR_INVOICE_TEMPLATE = WhatsAppInvoiceDetailsService::DEFAULT_COLLECTOR_TEMPLATE;

    public function settings(): Gateway
    {
        return Gateway::firstOrCreate(['id' => 1], [
            'auto_queue' => false,
            'reminder_days' => [3, 1, 0],
            'message_template' => self::DEFAULT_TEMPLATE,
            'due_today_template'=>self::DEFAULT_DUE_TODAY_TEMPLATE,
            'invoice_template'=>self::DEFAULT_INVOICE_TEMPLATE,
            'collector_invoice_template'=>self::DEFAULT_COLLECTOR_INVOICE_TEMPLATE,
            'auto_invoice'=>true,
        ]);
    }

    public function normalizePhone($value): ?string
    {
        $value = trim((string) $value);
        if (!preg_match('/^[+0-9\-\s().]+$/D', $value)) return null;
        $digits = preg_replace('/\D+/', '', $value);
        if (str_starts_with($digits, '08')) $digits = '62'.substr($digits, 1);
        elseif (str_starts_with($digits, '8')) $digits = '62'.$digits;
        return preg_match('/^628[0-9]{7,11}$/D', $digits) ? $digits : null;
    }

    public function now(): Carbon
    {
        return Carbon::now('Asia/Jakarta');
    }

    public function dueDate(Pelanggan $customer, Carbon $today): ?Carbon
    {
        // Pengaturan Jatuh Tempo Global pada menu Admin adalah sumber utama.
        // Tanggal pelanggan hanya fallback apabila pengaturan global belum ada.
        $day = Setting::where('key', 'due_date')->value('value') ?? $customer->due_date ?? 1;
        if (!is_numeric($day) || (int) $day < 1 || (int) $day > 31) return null;
        return $today->copy()->startOfMonth()->day(min((int) $day, $today->daysInMonth));
    }

    public function blockingReason(Pelanggan $customer, Carbon $period, ?string $expectedPhone = null): ?string
    {
        $phone = $this->normalizePhone($customer->phone);
        if (!$phone || ($expectedPhone !== null && $expectedPhone !== $phone)) {
            return 'Nomor WhatsApp tidak valid atau sudah berubah.';
        }

        // Izin mencakup persetujuan pelanggan dan konfirmasi admin bahwa
        // pelanggan ini merupakan pelanggan yang boleh ditagihkan.
        $recipient = Recipient::where('customer_id', $customer->id)->first();
        if (!$recipient || !$recipient->enabled || $recipient->phone !== $phone) {
            return 'Izin reminder belum dikonfirmasi atau sudah dicabut.';
        }

        if (!$customer->paket || (float) $customer->paket->price <= 0) {
            return 'Paket atau tarif pelanggan belum tersedia.';
        }

        if (Pembayaran::where('customer_id', $customer->id)
            ->whereYear('payment_date', $period->year)->whereMonth('payment_date', $period->month)
            ->where('status_payment', 'Lunas')->exists()) {
            return 'Tagihan periode ini sudah lunas.';
        }

        if (CollectorPaymentSubmission::open()->period($period->month, $period->year)
            ->where('customer_id', $customer->id)->exists()) {
            return 'Pembayaran kolektor sedang diverifikasi.';
        }

        return null;
    }

    public function renderMessage(Gateway $gateway, Pelanggan $customer, Carbon $due, string $type = 'Reminder'): string
    {
        $company = Setting::where('key', 'company_name')->value('value') ?? 'Khalifa Network';
        $months = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
        $template = $type === 'DueToday'
            ? ($gateway->due_today_template ?? self::DEFAULT_DUE_TODAY_TEMPLATE)
            : $gateway->message_template;
        return strtr($template, [
            '{nama}' => $customer->customer_name,
            '{perusahaan}' => $company,
            '{periode}' => $months[$due->month].' '.$due->year,
            '{paket}' => $customer->paket->package_name ?? 'Internet',
            '{nominal}' => 'Rp '.number_format($customer->paket->price, 0, ',', '.'),
            '{jatuh_tempo}' => $due->format('d/m/Y'),
        ]);
    }

    public function onPaymentRecorded(int $paymentId, ?int $adminId): void
    {
        $payment = Pembayaran::find($paymentId);
        if (!$payment || $payment->status_payment !== 'Lunas') return;

        $date = Carbon::parse($payment->payment_date,'Asia/Jakarta');
        Reminder::where('customer_id',$payment->customer_id)
            ->where('billing_period',$date->format('Y-m'))
            ->whereIn('message_type',['Reminder','DueToday'])
            ->whereIn('status',['Queued','Failed'])
            ->update(['status'=>'Skipped','note'=>'Tagihan sudah dilunasi.']);

        $this->prepareInvoice($paymentId,$adminId,true);
    }

    public function invoicePermission(Pelanggan $customer, ?string $expectedPhone = null): ?string
    {
        $phone = $this->normalizePhone($customer->phone);
        if (!$phone || ($expectedPhone !== null && $phone !== $expectedPhone)) {
            return 'Nomor WhatsApp tidak valid atau sudah berubah.';
        }
        $recipient = Recipient::where('customer_id',$customer->id)->first();
        if (!$recipient || !$recipient->enabled || !$recipient->invoice_enabled || $recipient->phone !== $phone) {
            return 'Izin notifikasi invoice belum dikonfirmasi atau sudah dicabut.';
        }
        return null;
    }

    public function prepareInvoice(int $paymentId, ?int $adminId = null, bool $automatic = false): array
    {
        $gateway = $this->settings();
        if ($automatic && !$gateway->auto_invoice) return [false,'Antrean invoice otomatis nonaktif.'];
        $original = Pembayaran::find($paymentId);
        if (!$original) return [false,'Pembayaran tidak ditemukan.'];

        return DB::transaction(function () use ($original,$gateway,$adminId,$automatic) {
            $customer = Pelanggan::with('paket')->lockForUpdate()->find($original->customer_id);
            $payment = Pembayaran::lockForUpdate()->find($original->id);
            if (!$customer || !$payment || $payment->status_payment !== 'Lunas') {
                return [false,'Invoice hanya tersedia untuk pembayaran resmi yang lunas.'];
            }
            if ($reason = $this->invoicePermission($customer)) return [false,$reason];

            $paidDate = Carbon::parse($payment->payment_date,'Asia/Jakarta')->startOfDay();
            $details=app(WhatsAppInvoiceDetailsService::class);
            $context=$details->snapshot($payment,$customer);
            $message=$details->message($gateway,$context);

            $entry = Reminder::firstOrCreate(['dedupe_key'=>'invoice|'.$payment->id], [
                'customer_id'=>$customer->id,
                'customer_name'=>$customer->customer_name,
                'phone'=>$this->normalizePhone($customer->phone),
                'billing_period'=>$paidDate->format('Y-m'),
                // Kolom lama wajib terisi; invoice tidak memakai jatuh tempo.
                'due_on'=>$paidDate->toDateString(),
                'scheduled_on'=>$this->now()->toDateString(),
                'amount'=>$payment->amount_paid,
                'message'=>$message,
                'invoice_context'=>$context,
                'message_type'=>'Invoice',
                'payment_id'=>$payment->id,
                'status'=>'Queued',
                'source'=>$automatic ? 'Payment' : 'Manual',
                'created_by'=>$adminId,
            ]);
            if ($entry->wasRecentlyCreated) return [true,'Invoice masuk antrean WhatsApp.'];

            // Boleh memperbarui invoice yang belum dibuka/dikirim, tidak
            // mengirim ulang invoice yang sudah dikonfirmasi terkirim.
            $entry=Reminder::lockForUpdate()->findOrFail($entry->id);
            if (!$automatic && !$entry->opened_at && !$entry->dispatch_key && in_array($entry->status,['Queued','Skipped'],true)) {
                $entry->update([
                    'customer_name'=>$customer->customer_name,
                    'phone'=>$this->normalizePhone($customer->phone),
                    'amount'=>$payment->amount_paid,
                    'message'=>$message,
                    'invoice_context'=>$context,
                    'pdf_path'=>null,
                    'status'=>'Queued',
                    'note'=>null,
                ]);
                return [true,'Antrean invoice diperbarui.'];
            }
            return [false,'Invoice pembayaran ini sudah tercatat di antrean/riwayat WA.'];
        },3);
    }

    public function prepareOne(int $customerId, string $source, ?int $adminId = null): array
    {
        $gateway = $this->settings();

        return DB::transaction(function () use ($customerId, $source, $adminId, $gateway) {
            $today = $this->now()->startOfDay();
            $customer = Pelanggan::with('paket')->lockForUpdate()->find($customerId);
            if (!$customer) return [false, 'Pelanggan tidak tersedia.'];
            if ($reason = $this->blockingReason($customer, $today)) return [false, $reason];
            $due = $this->dueDate($customer, $today);
            if (!$due) return [false, 'Tanggal jatuh tempo tidak valid.'];

            if ($source === 'Scheduled') {
                $offset = (int) $today->diffInDays($due, false);
                if ($offset < 0 || !in_array($offset, array_map('intval', $gateway->reminder_days), true)) {
                    return [false, 'Bukan hari reminder yang dijadwalkan.'];
                }
            }

            $type = $today->toDateString() === $due->toDateString() ? 'DueToday' : 'Reminder';

            $entry = Reminder::firstOrCreate([
                'dedupe_key' => $customerId.'|'.$today->format('Y-m').'|'.$today->toDateString(),
            ], [
                'customer_id' => $customerId,
                'customer_name' => $customer->customer_name,
                'phone' => $this->normalizePhone($customer->phone),
                'billing_period' => $today->format('Y-m'),
                'due_on' => $due->toDateString(),
                'scheduled_on' => $today->toDateString(),
                'amount' => $customer->paket->price,
                'message' => $this->renderMessage($gateway, $customer, $due, $type),
                'message_type'=>$type,
                'status' => 'Queued',
                'source' => $source,
                'created_by' => $adminId,
            ]);

            if ($entry->wasRecentlyCreated) {
                return [true, 'Reminder masuk antrean.'];
            }

            // Admin boleh memperbarui antrean yang belum dikirim. Kunci baris
            // ini agar pembukaan WA dan perubahan isi tidak bertabrakan.
            // Riwayat Sent/Opened tidak diubah dan tidak dibuat ganda.
            if ($source === 'Manual') {
                $entry = Reminder::lockForUpdate()->findOrFail($entry->id);
                $recoverOldSkipped = $entry->status === 'Skipped'
                    && !$entry->opened_at
                    && in_array($entry->note, [
                        'Tanggal jatuh tempo atau nominal tagihan berubah setelah antrean dibuat.',
                        'Jadwal lama tidak lagi sesuai jatuh tempo global.',
                    ], true);

                if (in_array($entry->status, ['Queued', 'Failed'], true) || $recoverOldSkipped) {
                    $entry->update([
                        'customer_name' => $customer->customer_name,
                        'phone' => $this->normalizePhone($customer->phone),
                        'due_on' => $due->toDateString(),
                        'amount' => $customer->paket->price,
                        'message' => $this->renderMessage($gateway, $customer, $due, $type),
                        'message_type'=>$type,
                        'source' => 'Manual',
                        'status' => $entry->status === 'Failed' ? 'Failed' : 'Queued',
                        'note' => $entry->status === 'Failed' ? $entry->note : null,
                    ]);
                    return [true, 'Antrean diperbarui menggunakan jatuh tempo global. Periksa pesan sebelum dikirim.'];
                }
            }

            // Antrean terjadwal yang dilewati akibat pergeseran tanggal bisa
            // aktif kembali jika pada hari yang sama jadwalnya kembali cocok.
            if ($source === 'Scheduled') {
                $entry = Reminder::lockForUpdate()->findOrFail($entry->id);
                if ($entry->status === 'Skipped' && !$entry->opened_at
                    && $entry->note === 'Jadwal lama tidak lagi sesuai jatuh tempo global.') {
                    $entry->update([
                        'customer_name'=>$customer->customer_name,
                        'phone'=>$this->normalizePhone($customer->phone),
                        'due_on'=>$due->toDateString(),
                        'amount'=>$customer->paket->price,
                        'message'=>$this->renderMessage($gateway,$customer,$due,$type),
                        'message_type'=>$type,
                        'status'=>'Queued',
                        'source'=>'Scheduled',
                        'note'=>null,
                    ]);
                    return [true, 'Antrean terjadwal diperbarui.'];
                }
            }

            return [false, 'Reminder pelanggan untuk hari ini sudah ada.'];
        }, 3);
    }

    /**
     * Dipanggil saat jatuh tempo global disimpan. Sinkronkan hanya antrean
     * bulan berjalan yang belum dikirim; riwayat yang sudah dibuka/dikirim
     * tidak diubah, agar tidak menyebabkan pesan ganda.
     */
    public function syncPendingDueDates(): int
    {
        $gateway = $this->settings();
        $today = $this->now()->startOfDay();
        $changed = 0;

        Reminder::where('billing_period', $today->format('Y-m'))
            ->whereIn('message_type',['Reminder','DueToday'])
            ->whereIn('status', ['Queued','Failed'])
            ->select('id','customer_id')
            ->chunkById(100, function ($rows) use ($gateway, $today, &$changed) {
                foreach ($rows as $row) {
                    DB::transaction(function () use ($row,$gateway,$today,&$changed) {
                        $customer = $row->customer_id
                            ? Pelanggan::with('paket')->lockForUpdate()->find($row->customer_id)
                            : null;
                        $reminder = Reminder::lockForUpdate()->find($row->id);

                        if (!$reminder || !in_array($reminder->status, ['Queued','Failed'], true)) return;
                        $reason = !$customer ? 'Pelanggan tidak tersedia.' :
                            $this->blockingReason($customer, $today, $reminder->phone);

                        $due = !$reason ? $this->dueDate($customer,$today) : null;
                        if (!$reason && !$due) $reason = 'Tanggal jatuh tempo global tidak valid.';

                        if (!$reason && $reminder->source === 'Scheduled') {
                            $scheduled = Carbon::parse($reminder->scheduled_on->toDateString(), 'Asia/Jakarta');
                            $offset = (int) $scheduled->diffInDays($due, false);
                            if ($offset < 0 || !in_array($offset, array_map('intval', $gateway->reminder_days), true)) {
                                $reason = 'Jadwal lama tidak lagi sesuai jatuh tempo global.';
                            }
                        }

                        if ($reason) {
                            $reminder->update(['status'=>'Skipped','note'=>$reason]);
                            $changed++;
                            return;
                        }

                        $type = $reminder->scheduled_on->toDateString() === $due->toDateString() ? 'DueToday' : 'Reminder';
                        $reminder->fill([
                            'message_type'=>$type,
                            'due_on'=>$due->toDateString(),
                            'amount'=>$customer->paket->price,
                            'message'=>$this->renderMessage($gateway,$customer,$due,$type),
                        ]);
                        if ($reminder->isDirty()) {
                            $reminder->save();
                            $changed++;
                        }
                    }, 3);
                }
            });

        return $changed;
    }

    public function prepareToday(?int $adminId = null): int
    {
        $created = 0;
        Recipient::where('enabled', true)->select('id', 'customer_id')->chunkById(100, function ($rows) use (&$created, $adminId) {
            foreach ($rows as $row) {
                [$ok] = $this->prepareOne($row->customer_id, 'Scheduled', $adminId);
                if ($ok) $created++;
            }
        });
        return $created;
    }

    public function openReminder(int $id): array
    {
        $this->settings();
        $initial = Reminder::findOrFail($id);

        return DB::transaction(function () use ($initial) {
            // Global pacing untuk pekerjaan admin; bukan pengiriman otomatis.
            $gateway = Gateway::lockForUpdate()->findOrFail(1);
            $customer = $initial->customer_id ? Pelanggan::with('paket')->lockForUpdate()->find($initial->customer_id) : null;
            $reminder = Reminder::lockForUpdate()->findOrFail($initial->id);

            if (!in_array($reminder->status, ['Queued', 'Failed'], true)) {
                return [false, 'Reminder sudah dibuka, selesai, atau dibatalkan.'];
            }

            $reason = null;
            if ($reminder->message_type === 'Invoice') {
                $payment = $reminder->payment_id ? Pembayaran::find($reminder->payment_id) : null;
                if (!$customer || !$payment || (int)$payment->customer_id !== (int)$customer->id
                    || $payment->status_payment !== 'Lunas'
                    || round((float)$payment->amount_paid,2) !== round((float)$reminder->amount,2)) {
                    $reason = 'Pembayaran resmi tidak tersedia atau sudah berubah.';
                } else {
                    $reason = $this->invoicePermission($customer,$reminder->phone);
                    if (!$reason) {
                        try {
                            if (app(WhatsAppInvoiceDetailsService::class)->upgradePending($reminder,$gateway,$payment,$customer)) {
                                return [false,'Isi invoice diperbarui. Periksa pesan lalu buka WhatsApp kembali.'];
                            }
                        } catch (\Throwable $error) {
                            return [false,'Data untuk invoice belum valid. Periksa pembayaran resmi.'];
                        }
                    }
                }
            } else {
                $today = $this->now();
                $period = Carbon::createFromFormat('!Y-m', $reminder->billing_period, 'Asia/Jakarta');
                $reason = !$customer ? 'Pelanggan tidak tersedia.' : $this->blockingReason($customer, $period, $reminder->phone);
                if ($reminder->billing_period !== $today->format('Y-m')) {
                    $reason = 'Periode reminder sudah berlalu. Buat reminder baru untuk bulan berjalan.';
                }
                if ($customer && !$reason) {
                    $currentDue = $this->dueDate($customer, $today);
                    if (!$currentDue) {
                        $reason = 'Tanggal jatuh tempo global tidak valid.';
                    } elseif ($currentDue->toDateString() !== $reminder->due_on->toDateString()
                        || round((float)$customer->paket->price, 2) !== round((float)$reminder->amount, 2)) {

                        // Jadwal lama mungkin tidak lagi tepat setelah global diubah.
                        // Jangan meneruskan pengiriman otomatis atau membuka WA
                        // dengan isi lama. Admin dapat menyiapkan ulang secara manual.
                        if ($reminder->source === 'Scheduled') {
                            $reason = 'Tanggal jatuh tempo atau nominal tagihan berubah setelah antrean dibuat.';
                        } else {
                            $reminder->update([
                                'due_on' => $currentDue->toDateString(),
                                'amount' => $customer->paket->price,
                                'message_type' => $today->toDateString() === $currentDue->toDateString() ? 'DueToday' : 'Reminder',
                                'message' => $this->renderMessage($gateway, $customer, $currentDue,
                                    $today->toDateString() === $currentDue->toDateString() ? 'DueToday' : 'Reminder'),
                                'note' => 'Isi reminder diperbarui mengikuti pengaturan global.',
                            ]);
                            return [false, 'Tanggal atau nominal sudah diperbarui. Periksa isi pesan, lalu buka WhatsApp kembali.'];
                        }
                    }
                }
                if (!$reason && $reminder->source === 'Scheduled'
                    && $reminder->scheduled_on->toDateString() !== $today->toDateString()) {
                    $reason = 'Jadwal pesan sudah berlalu. Siapkan antrean baru untuk hari ini.';
                }
                if (!$reason && $reminder->message_type === 'DueToday'
                    && $reminder->due_on->toDateString() !== $today->toDateString()) {
                    $reason = 'Pesan Hari H bukan untuk tanggal hari ini. Siapkan reminder baru.';
                }
                if (!$reason && $reminder->message_type === 'Reminder'
                    && $reminder->due_on->toDateString() === $today->toDateString()) {
                    if ($reminder->scheduled_on->toDateString() !== $today->toDateString()) {
                        $reason = 'Reminder lama sudah mencapai jatuh tempo. Siapkan pesan Hari H.';
                    } else {
                        // Antrean dari versi lama dapat diubah tanpa membuat duplikat.
                        $reminder->update([
                            'message_type'=>'DueToday',
                            'message'=>$this->renderMessage($gateway,$customer,$currentDue,'DueToday'),
                            'note'=>'Template Hari H diperbarui.',
                        ]);
                        return [false,'Pesan Hari H sudah diperbarui. Periksa isi pesan lalu buka kembali.'];
                    }
                }
            }
            if ($reason) {
                $reminder->update(['status'=>'Skipped', 'note'=>$reason]);
                return [false, $reason];
            }

            $clock = now();
            if ($gateway->last_opened_at) {
                $wait = 20 - ($clock->timestamp - $gateway->last_opened_at->timestamp);
                if ($wait > 0) return [false, 'Tunggu '.$wait.' detik sebelum membuka reminder berikutnya.'];
            }

            $gateway->update(['last_opened_at' => $clock]);
            $reminder->update(['status'=>'Opened', 'opened_at'=>$clock, 'note'=>null, 'dispatch_mode'=>'Manual']);
            $url = 'https://web.whatsapp.com/send?'.http_build_query([
                'phone'=>$reminder->phone,
                'text'=>$reminder->message,
            ], '', '&', PHP_QUERY_RFC3986);

            return [true, $url];
        }, 3);
    }
}
