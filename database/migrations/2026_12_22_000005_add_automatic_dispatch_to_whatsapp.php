<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('whatsapp_gateway_settings', function (Blueprint $table) {
            $table->boolean('auto_send')->default(false);
            $table->timestamp('worker_seen_at')->nullable();
        });
        Schema::table('whatsapp_reminders', function (Blueprint $table) {
            $table->uuid('dispatch_key')->nullable()->unique();
            $table->timestamp('dispatch_started_at')->nullable();
            $table->string('wa_message_id', 255)->nullable();
            $table->string('dispatch_mode', 12)->nullable();
            $table->string('pdf_path', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_reminders', function (Blueprint $table) {
            $table->dropUnique(['dispatch_key']);
            $table->dropColumn(['dispatch_key','dispatch_started_at','wa_message_id','dispatch_mode','pdf_path']);
        });
        Schema::table('whatsapp_gateway_settings', function (Blueprint $table) {
            $table->dropColumn(['auto_send','worker_seen_at']);
        });
    }
};
