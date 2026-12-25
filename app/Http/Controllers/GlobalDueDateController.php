<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Pelanggan;
use App\Services\WhatsAppReminderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GlobalDueDateController extends Controller
{
    public function update(Request $request, WhatsAppReminderService $reminders)
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        $data = $request->validate(['due_date'=>'required|integer|between:1,31']);

        // Pengaturan, data pelanggan, dan antrean WA berubah bersama-sama:
        // jangan sampai UI membaca pengaturan baru dengan antrean lama.
        $result = DB::transaction(function () use ($data,$reminders) {
            Setting::updateOrCreate(['key'=>'due_date'], ['value'=>$data['due_date']]);
            Pelanggan::query()->update(['due_date'=>$data['due_date']]);

            $changed = $reminders->syncPendingDueDates();
            $prepared = $reminders->settings()->auto_queue
                ? $reminders->prepareToday(auth()->id()) : 0;
            return [$changed,$prepared];
        },3);

        return back()->with('success',
            'Jatuh tempo global tanggal '.$data['due_date'].' berhasil disimpan. '
            .$result[0].' antrean WA disinkronkan, '.$result[1].' reminder terjadwal disiapkan.');
    }
}
