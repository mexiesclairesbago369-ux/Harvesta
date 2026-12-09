<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo data can only be seeded in local or testing environments.');
        }

        User::updateOrCreate(['email' => 'admin@harvesta.test'], [
            'name' => 'Lorna Dizon', 'password' => 'password', 'role' => UserRole::Admin, 'is_active' => true,
        ]);
        User::updateOrCreate(['email' => 'cashier@harvesta.test'], [
            'name' => 'Ramil Cruz', 'password' => 'password', 'role' => UserRole::Cashier, 'is_active' => true,
        ]);
    }
}
