<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('customer_portal_otps', function (Blueprint $table) {
            $table->string('phone_key', 64)->primary();
            $table->string('challenge_id', 64)->unique();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('code_hash', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedBigInteger('expires_at')->index();
            $table->boolean('used')->default(false);
        });
        Schema::create('customer_portal_limits', function (Blueprint $table) {
            $table->string('limit_key', 64)->primary();
            $table->unsignedInteger('hits')->default(0);
            $table->unsignedBigInteger('expires_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_portal_limits');
        Schema::dropIfExists('customer_portal_otps');
    }
};
