<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    // 1. Tabel Paket
    Schema::create('packages', function (Blueprint $table) {
        $table->id();
        $table->string('package_name');
        $table->decimal('price', 15, 2);
        $table->timestamps();
    });

    // 2. Tabel Pelanggan (Terhubung ke Paket)
    Schema::create('customers', function (Blueprint $table) {
        $table->id();
        $table->foreignId('package_id')->constrained('packages')->onDelete('cascade');
        $table->string('customer_name');
        $table->string('address')->nullable();
        $table->enum('status', ['active', 'inactive'])->default('active');
        $table->timestamps();
    });

    // 3. Tabel Pembayaran (History & Billing)
    Schema::create('payments', function (Blueprint $table) {
        $table->id();
        $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');
        $table->decimal('amount_paid', 15, 2);
        $table->date('payment_date');
        $table->string('status_payment'); // misal: 'paid', 'unpaid'
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('billing_tables');
    }
};
