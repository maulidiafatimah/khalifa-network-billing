<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_gateway_settings', function (Blueprint $table) {
            $table->text('due_today_template')->nullable();
            $table->text('invoice_template')->nullable();
            $table->boolean('auto_invoice')->default(true);
        });
        Schema::table('whatsapp_reminder_recipients', function (Blueprint $table) {
            $table->boolean('invoice_enabled')->default(false);
        });
        Schema::table('whatsapp_reminders', function (Blueprint $table) {
            // Pesan lama tetap dipertahankan sebagai Reminder.
            $table->string('message_type', 15)->default('Reminder');
            $table->foreignId('payment_id')->nullable()->unique()->constrained('payments')->nullOnDelete();
            $table->index(['message_type','status'], 'wa_message_type_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_reminders', function (Blueprint $table) {
            $table->dropForeign(['payment_id']);
            $table->dropUnique(['payment_id']);
            $table->dropIndex('wa_message_type_status_idx');
            $table->dropColumn(['message_type','payment_id']);
        });
        Schema::table('whatsapp_reminder_recipients', function (Blueprint $table) {
            $table->dropColumn('invoice_enabled');
        });
        Schema::table('whatsapp_gateway_settings', function (Blueprint $table) {
            $table->dropColumn(['due_today_template','invoice_template','auto_invoice']);
        });
    }
};
