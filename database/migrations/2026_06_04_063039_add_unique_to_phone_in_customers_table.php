<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Superseded: customer admin permits different customers sharing a phone.
        // The portal rejects ambiguous normalized identities. Do not add a raw
        // unique constraint without agreeing a new business rule.
        if (!Schema::hasColumn('customers', 'phone')) {
            throw new RuntimeException('Kolom phone tidak ditemukan.');
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Migration rekonsiliasi tidak dapat di-rollback otomatis. Gunakan backup terverifikasi.');
    }
};
