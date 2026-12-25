<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('whatsapp_gateway_settings', function (Blueprint $table) {
            $table->text('collector_invoice_template')->nullable();
        });
        Schema::table('whatsapp_reminders', function (Blueprint $table) {
            // Snapshot taken when the invoice is prepared. Older sent
            // messages retain their original message and PDF path.
            $table->json('invoice_context')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_reminders', function (Blueprint $table) {
            $table->dropColumn('invoice_context');
        });
        Schema::table('whatsapp_gateway_settings', function (Blueprint $table) {
            $table->dropColumn('collector_invoice_template');
        });
    }
};
