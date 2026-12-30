<?php

namespace App\Console\Commands;

use App\Services\WhatsAppAutoDispatchService;
use App\Services\RestoreGate;
use App\Services\WhatsAppReminderService;
use Illuminate\Console\Command;

class DispatchWhatsAppGateway extends Command
{
    protected $signature='wa:dispatch {--watch : Jalankan terus sebagai worker lokal}';
    protected $description='Proses antrean WhatsApp lokal dan PDF invoice yang sudah disetujui.';

    public function handle(WhatsAppAutoDispatchService $dispatch, WhatsAppReminderService $reminders, RestoreGate $gate): int
    {
        $lockPath=storage_path('app/khalifa-wa-worker.lock');
        $lock=fopen($lockPath,'c+');
        if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) {
            if ($lock) fclose($lock);
            $this->error('Worker WA lain sudah berjalan atau lock tidak tersedia.');
            return self::FAILURE;
        }
        $lastPreparation=0;
        $lastResult='';
        $lastReconcile=0;
        $lastHeartbeat=0;
        try {
            $this->info('Worker WA aktif. Hentikan dengan Ctrl+C.');
            do {
                try {
                    $gate->acquire();
                    $settings=$reminders->settings();
                    // Connection panel considers a heartbeat valid for 125 seconds.
                    // Publish every 15s (and immediately on startup), not every tick.
                    if (time()-$lastHeartbeat>=15) {
                        $settings->update(['worker_seen_at'=>now()]);
                        $lastHeartbeat=time();
                    }
                    // Recheck at most every 5 minutes. Existing daily key prevents duplicates.
                    $local=$reminders->now();
                    if ($settings->auto_queue && $local->hour>=8 && time()-$lastPreparation>=300) {
                        $lastPreparation=time();
                        $count=$reminders->prepareToday();
                        if ($count) $this->info($count.' antrean tagihan dibuat.');
                    }
                    if ($settings->auto_send && time()-$lastReconcile>=60) {
                        $lastReconcile=time();
                        $dispatch->reconcile();
                    }
                    $result=$dispatch->dispatchOne();
                    if ($result!==$lastResult || $result==='Satu pesan terkirim.') $this->line($result);
                    $lastResult=$result;
                } catch (\Throwable $error) {
                    $this->error('Worker menunggu: sistem sibuk, restore berlangsung, atau konfigurasi bermasalah.');
                } finally {
                    $gate->release();
                }
                if ($this->option('watch')) sleep(5);
            } while ($this->option('watch'));
        } finally {
            flock($lock,LOCK_UN);
            fclose($lock);
        }
        return self::SUCCESS;
    }
}
