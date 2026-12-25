<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('genieacs_device_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->unique()->constrained('customers')->cascadeOnDelete();
            $table->char('device_key', 64)->unique();
            $table->text('device_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('genieacs_device_links');
    }
};
