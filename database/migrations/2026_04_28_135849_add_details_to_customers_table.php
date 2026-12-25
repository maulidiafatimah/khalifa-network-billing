<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('customers', 'phone')) {
            if (DB::table('customers')->exists()) {
                throw new RuntimeException('Kolom phone belum ada pada database berisi data. Periksa terlebih dahulu.');
            }
            Schema::table('customers', function (Blueprint $table) {
                $table->string('phone', 30)->after('customer_name');
            });
        }
        if (!Schema::hasColumn('customers', 'address')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->string('address', 1000)->nullable()->after('phone');
            });
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Migration rekonsiliasi tidak dapat di-rollback otomatis. Gunakan backup terverifikasi.');
    }
};
