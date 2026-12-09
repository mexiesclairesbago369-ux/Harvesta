<?php

namespace Tests\Feature\Inventory;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LowStockTest extends TestCase
{
    use RefreshDatabase;

    private function seedProducts(): void
    {
        Product::factory()->lowStock()->create(['name' => 'Lowly Urea']);
        Product::factory()->outOfStock()->create(['name' => 'Empty Seed']);
        Product::factory()->lowStock()->inactive()->create(['name' => 'Retired Feed']);
        Product::factory()->create(['name' => 'Healthy Mash', 'stock_on_hand' => 50]);
    }

    public function test_lists_only_active_low_and_out_products_for_cashier(): void
    {
        $this->seedProducts();
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)->get(route('stock.low'))
            ->assertOk()
            ->assertSeeInOrder(['Empty Seed', 'Lowly Urea'])
            ->assertDontSee('Retired Feed')
            ->assertDontSee('Healthy Mash')
            ->assertSee('Out of stock')
            ->assertDontSee('Receive delivery');
    }

    public function test_admin_sees_receive_delivery_shortcut(): void
    {
        $this->seedProducts();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('stock.low'))->assertOk()->assertSee('Receive delivery');
    }

    public function test_empty_state(): void
    {
        $admin = User::factory()->admin()->create();
        Product::factory()->create(['stock_on_hand' => 50]);

        $this->actingAs($admin)->get(route('stock.low'))->assertSee('Nothing is running low.');
    }
}
