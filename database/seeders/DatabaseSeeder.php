<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Production has no default/demo user or credentials.
        // Bootstrap the first administrator explicitly after migration.
    }
}
