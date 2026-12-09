<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Reference data: needed in every environment.
        $this->call(CategorySeeder::class);

        // Demo data: local and testing only.
        if (app()->environment(['local', 'testing'])) {
            $this->call(DemoUserSeeder::class);
            $this->call(DemoDataSeeder::class);
        }
    }
}
