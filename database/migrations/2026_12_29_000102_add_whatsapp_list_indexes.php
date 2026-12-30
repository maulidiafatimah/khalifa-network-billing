<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    // Only ordering indexes for read-heavy staff lists. No change to records,
    // unique constraints, consent, payments, or delivery de-duplication.
    private array $indexes = [
        'whatsapp_reminders' => [
            'kn_wa_list_schedule_id' => ['scheduled_on', 'id'],
            'kn_wa_list_type_schedule_id' => ['message_type', 'scheduled_on', 'id'],
        ],
        'customers' => [
            'kn_wa_list_customer_name_id' => ['customer_name', 'id'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $definitions) {
            if (!Schema::hasTable($table)) {
                throw new RuntimeException('Tabel untuk optimasi belum tersedia: '.$table);
            }
            foreach ($definitions as $name => $columns) {
                if (!Schema::hasColumns($table, $columns)) {
                    throw new RuntimeException('Kolom untuk indeks belum tersedia: '.$name);
                }
            }
        }
        foreach ($this->indexes as $table => $definitions) {
            foreach ($definitions as $name => $columns) {
                // An existing index with an identical prefix also suffices.
                $existing = collect(Schema::getIndexes($table))->contains(
                    fn($index) => array_slice($index['columns'], 0, count($columns)) === $columns
                );
                if (!$existing) {
                    Schema::table($table, fn(Blueprint $blueprint) => $blueprint->index($columns, $name));
                }
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $definitions) {
            foreach ($definitions as $name => $columns) {
                if (Schema::hasTable($table) && Schema::hasIndex($table, $name)) {
                    Schema::table($table, fn(Blueprint $blueprint) => $blueprint->dropIndex($name));
                }
            }
        }
    }
};
