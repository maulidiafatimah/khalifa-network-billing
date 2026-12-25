<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            throw new RuntimeException('Baseline Khalifa ini ditujukan untuk MySQL.');
        }

        if (!Schema::hasColumn('customers', 'due_date')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->integer('due_date')->nullable()->default(10);
            });
        }
        if (!Schema::hasColumn('payments', 'payment_method')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->string('payment_method', 25)->default('transfer');
            });
        }

        // Expand only. Never shorten a column, change role semantics, or rewrite existing values.
        $columns = [
            ['customers','customer_name',255,false],
            ['customers','phone',30,false],
            ['customers','address',1000,true],
            ['packages','package_name',255,false],
            ['users','name',255,false],
            ['users','email',320,false],
            ['users','username',255,false],
            ['users','password',255,false],
            ['users','remember_token',100,true],
        ];
        foreach ($columns as [$table,$column,$length,$nullable]) {
            $meta = DB::selectOne(
                'SELECT DATA_TYPE AS kind, CHARACTER_MAXIMUM_LENGTH AS capacity, IS_NULLABLE AS nullable, COLUMN_DEFAULT AS default_value, COLLATION_NAME AS collation FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                [$table,$column]
            );
            if (!$meta || ($meta->nullable === 'YES') !== $nullable) {
                throw new RuntimeException("Unexpected column: $table.$column");
            }
            if (in_array($meta->kind, ['text','mediumtext','longtext'], true) && (int)$meta->capacity >= $length) {
                continue;
            }
            if ($meta->kind !== 'varchar' || $meta->default_value !== null || $meta->collation !== 'utf8mb4_unicode_ci') {
                throw new RuntimeException("Unexpected type/default/collation: $table.$column");
            }
            if ((int)$meta->capacity >= $length) continue;
            Schema::table($table, function (Blueprint $blueprint) use ($column,$length,$nullable) {
                $blueprint->string($column,$length)->nullable($nullable)->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
            });
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Migration rekonsiliasi tidak dapat di-rollback otomatis. Gunakan backup terverifikasi.');
    }
};
