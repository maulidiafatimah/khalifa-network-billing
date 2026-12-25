<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | 1. Tabel Titik Layanan
        |--------------------------------------------------------------------------
        */

        if (!Schema::hasTable('service_points')) {
            Schema::create('service_points', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->timestamps();
            });
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Data awal Titik Layanan
        |--------------------------------------------------------------------------
        */

        if (DB::table('service_points')->count() === 0) {
            DB::table('service_points')->insert([
                [
                    'name' => 'Kp. Semi',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Curug',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | 3. Tambahkan service_point_id ke customers
        |--------------------------------------------------------------------------
        */

        if (!Schema::hasColumn('customers', 'service_point_id')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->foreignId('service_point_id')
                    ->nullable()
                    ->after('package_id')
                    ->constrained('service_points')
                    ->nullOnDelete();
            });
        }

        /*
        |--------------------------------------------------------------------------
        | 4. Tabel Kolektor
        |--------------------------------------------------------------------------
        */

        if (!Schema::hasTable('collectors')) {
            Schema::create('collectors', function (Blueprint $table) {
                $table->id();

                $table->foreignId('user_id')
                    ->unique()
                    ->constrained('users')
                    ->cascadeOnDelete();

                $table->foreignId('service_point_id')
                    ->constrained('service_points')
                    ->restrictOnDelete();

                $table->string('warung_name');

                $table->timestamps();
            });
        }

        /*
        |--------------------------------------------------------------------------
        | 5. Tabel Pembagian Pelanggan ke Kolektor
        |--------------------------------------------------------------------------
        */

        if (!Schema::hasTable('collector_customers')) {
            Schema::create('collector_customers', function (Blueprint $table) {
                $table->id();

                $table->foreignId('collector_id')
                    ->constrained('collectors')
                    ->cascadeOnDelete();

                $table->foreignId('customer_id')
                    ->constrained('customers')
                    ->cascadeOnDelete();

                $table->timestamps();

                /*
                | Satu pelanggan hanya boleh ditugaskan ke satu kolektor
                */
                $table->unique('customer_id');
            });
        }
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('collector_customers');
        Schema::dropIfExists('collectors');

        if (Schema::hasColumn('customers', 'service_point_id')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropForeign(['service_point_id']);
                $table->dropColumn('service_point_id');
            });
        }

        Schema::dropIfExists('service_points');

        Schema::enableForeignKeyConstraints();
    }
};