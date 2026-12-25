<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email', 320);
                $table->string('username')->unique();
                $table->string('password');
                $table->enum('role', ['admin', 'manager', 'kolektor', 'pelanggan'])->nullable();
                $table->rememberToken();
                $table->timestamps();
            });
        } elseif (!Schema::hasColumns('users', ['id','name','email','username','password','role','remember_token','created_at','updated_at'])) {
            throw new RuntimeException('Struktur users berbeda dari audit; hentikan dan periksa terlebih dahulu.');
        }

        if (!Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        } elseif (!Schema::hasColumns('sessions', ['id','user_id','ip_address','user_agent','payload','last_activity'])) {
            throw new RuntimeException('Struktur sessions berbeda dari audit.');
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Migration rekonsiliasi tidak dapat di-rollback otomatis. Gunakan backup terverifikasi.');
    }
};
