<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Superseded: transfer proof upload was intentionally removed.
        // Do not create a new proof_path column or delete an existing column.
        if (!Schema::hasTable('payments')) {
            throw new RuntimeException('Tabel payments belum tersedia.');
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Migration rekonsiliasi tidak dapat di-rollback otomatis. Gunakan backup terverifikasi.');
    }
};
