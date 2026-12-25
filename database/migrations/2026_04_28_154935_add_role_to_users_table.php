<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Reconciled: auth bootstrap creates the complete users table.
        if (!Schema::hasColumns('users', ['id', 'username', 'role'])) {
            throw new RuntimeException('Struktur akun belum lengkap; periksa migration auth bootstrap.');
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Migration rekonsiliasi tidak dapat di-rollback otomatis. Gunakan backup terverifikasi.');
    }
};
