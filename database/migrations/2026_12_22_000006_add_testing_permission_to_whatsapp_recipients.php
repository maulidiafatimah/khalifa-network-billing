<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('whatsapp_reminder_recipients', function (Blueprint $table) {
            $table->boolean('testing_enabled')->default(false);
            $table->timestamp('testing_confirmed_at')->nullable();
            $table->unsignedBigInteger('testing_confirmed_by')->nullable();
        });
        // Pause one time on upgrade. Admin selects test recipients and checks
        // pending messages before enabling automatic sending again.
        DB::table('whatsapp_gateway_settings')->update(['auto_send'=>false]);
    }

    public function down(): void
    {
        DB::table('whatsapp_gateway_settings')->update(['auto_send'=>false]);
        Schema::table('whatsapp_reminder_recipients', function (Blueprint $table) {
            $table->dropColumn(['testing_enabled','testing_confirmed_at','testing_confirmed_by']);
        });
    }
};
