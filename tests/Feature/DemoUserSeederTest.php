<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class DemoUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_demo_accounts(): void
    {
        $this->seed(DemoUserSeeder::class);

        $this->assertSame(UserRole::Admin, User::where('email', 'admin@harvesta.test')->firstOrFail()->role);
        $this->assertSame(UserRole::Cashier, User::where('email', 'cashier@harvesta.test')->firstOrFail()->role);
    }

    public function test_refuses_to_run_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->expectException(RuntimeException::class);
        (new DemoUserSeeder)->run();
    }
}
