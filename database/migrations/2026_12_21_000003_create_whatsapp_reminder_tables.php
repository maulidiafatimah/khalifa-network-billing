<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_gateway_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('auto_queue')->default(false);
            $table->json('reminder_days');
            $table->text('message_template');
            $table->timestamp('last_opened_at')->nullable();
            $table->timestamps();
        });

        Schema::create('whatsapp_reminder_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->unique()->constrained('customers')->cascadeOnDelete();
            $table->string('phone', 20);
            $table->boolean('enabled')->default(false);
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('whatsapp_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('customer_name');
            $table->string('phone', 20);
            $table->string('billing_period', 7);
            $table->date('due_on');
            $table->date('scheduled_on');
            $table->decimal('amount', 15, 2);
            $table->text('message');
            $table->string('dedupe_key', 100)->unique();
            $table->string('status', 15)->default('Queued');
            $table->string('source', 15)->default('Manual');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamps();
            $table->index(['status', 'scheduled_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_reminders');
        Schema::dropIfExists('whatsapp_reminder_recipients');
        Schema::dropIfExists('whatsapp_gateway_settings');
    }
};
