<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up()
{
    Schema::table('customers', function (Blueprint $table) {
        // Gunakan ->unique() agar tidak bisa kembar
        $table->string('phone')->unique()->change();
    });
}

public function down()
{
    Schema::table('customers', function (Blueprint $table) {
        $table->dropUnique(['phone']);
    });
}
};
