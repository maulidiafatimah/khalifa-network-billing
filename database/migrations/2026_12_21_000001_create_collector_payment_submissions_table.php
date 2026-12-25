<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('collector_payment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('collector_id')->constrained('collectors')->restrictOnDelete();
            $table->string('collector_name');
            $table->string('warung_name');
            $table->decimal('amount_paid', 15, 2);
            $table->decimal('expected_amount', 15, 2);
            $table->date('payment_date');
            $table->time('payment_time');
            $table->string('status', 15)->default('Pending');
            $table->foreignId('payment_id')->nullable()->unique()->constrained('payments')->restrictOnDelete();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->text('validation_note')->nullable();
            $table->text('collector_note')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'payment_date', 'status'], 'cps_customer_period_status');
            $table->index(['collector_id', 'payment_date'], 'cps_collector_period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collector_payment_submissions');
    }
};
