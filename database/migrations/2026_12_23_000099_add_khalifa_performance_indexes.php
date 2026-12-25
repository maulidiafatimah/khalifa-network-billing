<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private array $indexes = [
        'payments' => [
            'kn_perf_payment_customer_date' => ['customer_id', 'payment_date'],
            'kn_perf_payment_status_date' => ['status_payment', 'payment_date'],
            'kn_perf_payment_date' => ['payment_date'],
        ],
        'collector_payment_submissions' => [
            'kn_perf_submission_status_date' => ['status', 'payment_date', 'customer_id'],
        ],
        'customers' => [
            'kn_perf_customer_point_name' => ['service_point_id', 'customer_name'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $definitions) {
            if (!Schema::hasTable($table)) {
                throw new RuntimeException('Tabel belum ada: '.$table.'. Jalankan migrasi awal yang diperlukan terlebih dahulu.');
            }
            foreach ($definitions as $name => $columns) {
                if (!Schema::hasColumns($table, $columns)) {
                    throw new RuntimeException('Kolom untuk indeks '.$name.' tidak lengkap.');
                }
            }
        }

        foreach ($this->indexes as $table => $definitions) {
            foreach ($definitions as $name => $columns) {
                // A matching leading column sequence in an existing index suffices.
                $existing = collect(Schema::getIndexes($table))->contains(function ($index) use ($columns) {
                    return array_slice($index['columns'], 0, count($columns)) === $columns;
                });
                if (!$existing) {
                    Schema::table($table, function (Blueprint $blueprint) use ($columns, $name) {
                        $blueprint->index($columns, $name);
                    });
                }
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $definitions) {
            foreach ($definitions as $name => $columns) {
                if (Schema::hasTable($table) && Schema::hasIndex($table, $name)) {
                    Schema::table($table, function (Blueprint $blueprint) use ($name) {
                        $blueprint->dropIndex($name);
                    });
                }
            }
        }
    }
};
