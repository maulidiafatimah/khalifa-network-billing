<?php

namespace App\Console\Commands;

use App\Services\WhatsAppReminderService;
use App\Services\RestoreGate;
use Illuminate\Console\Command;

class PrepareWhatsAppReminders extends Command
{
    protected $signature = 'wa:prepare-reminders';
    protected $description = 'Siapkan antrean reminder WhatsApp hari ini (tidak mengirim pesan).';

    public function handle(WhatsAppReminderService $service, RestoreGate $gate): int
    {
        try {
            $gate->acquire();
            if (!$service->settings()->auto_queue) {
                $this->info('Pembuatan antrean otomatis masih nonaktif.');
                return self::SUCCESS;
            }
            $count = $service->prepareToday();
            $this->info($count.' reminder baru disiapkan. Admin harus membuka dan mengirimnya melalui WhatsApp Web.');
            return self::SUCCESS;
        } catch (\Throwable) {
            $this->warn('Sistem sibuk atau tidak tersedia. Coba lagi nanti.');
            return self::FAILURE;
        } finally {
            $gate->release();
        }
    }
}
