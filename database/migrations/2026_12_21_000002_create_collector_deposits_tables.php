<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collector_deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collector_id')->constrained('collectors')->restrictOnDelete();
            $table->string('collector_name');
            $table->string('warung_name');
            $table->decimal('amount', 18, 2);
            $table->date('deposit_date');
            $table->time('deposit_time');
            $table->string('status', 15)->default('Pending');
            $table->string('collector_note', 500)->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->string('validation_note', 500)->nullable();
            $table->timestamps();
            $table->index(['collector_id', 'deposit_date']);
            $table->index(['status', 'deposit_date']);
        });

        Schema::create('collector_deposit_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deposit_id')->constrained('collector_deposits')->restrictOnDelete();
            $table->foreignId('submission_id')->constrained('collector_payment_submissions')->restrictOnDelete();
            $table->string('customer_name');
            $table->date('payment_date');
            $table->decimal('amount', 15, 2);
            // 1 = terkunci dalam pengajuan/diterima. NULL = pengajuan ditolak.
            // MySQL mengizinkan beberapa NULL pada unique index sehingga
            // transaksi yang ditolak dapat diajukan kembali tanpa menghapus riwayat.
            $table->boolean('active')->nullable()->default(true);
            $table->timestamps();
            $table->unique(['submission_id', 'active'], 'cdi_submission_active_unique');
            $table->unique(['deposit_id', 'submission_id'], 'cdi_deposit_submission_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collector_deposit_items');
        Schema::dropIfExists('collector_deposits');
    }
};
