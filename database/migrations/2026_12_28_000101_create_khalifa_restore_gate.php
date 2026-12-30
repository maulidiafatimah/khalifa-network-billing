<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('khalifa_restore_gate')) {
            Schema::create('khalifa_restore_gate', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->unsignedTinyInteger('id')->primary();
            });
        }
        DB::table('khalifa_restore_gate')->insertOrIgnore(['id'=>1]);
    }

    public function down(): void
    {
        Schema::dropIfExists('khalifa_restore_gate');
    }
};
