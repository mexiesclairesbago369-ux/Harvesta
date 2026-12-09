<?php

namespace Tests\Feature\Inventory;

use App\Enums\AdjustmentReason;
use App\Models\Delivery;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockCardTest extends TestCase
{
    use RefreshDatabase;

    private function movements(Product $product, User $admin): Delivery
    {
        $service = app(InventoryService::class);
        $delivery = $service->receiveDelivery(Supplier::factory()->create(), [
            'reference' => 'DR-7777', 'received_on' => today()->toDateString(),
        ], [['product_id' => $product->id, 'quantity' => 12, 'unit_cost' => '90.00']], $admin);
        $service->adjustStock($product, -3, AdjustmentReason::Damaged, 'Rain leak', $admin);

        return $delivery;
    }

    public function test_empty_state(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($admin)->get(route('products.show', $product))
            ->assertOk()->assertSee('No stock movements yet.');
    }

    public function test_admin_sees_signed_changes_newest_first_with_delivery_link(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['stock_on_hand' => 0]);
        $delivery = $this->movements($product, $admin);

        $this->actingAs($admin)->get(route('products.show', $product))
            ->assertOk()
            ->assertSeeInOrder(['Adjustment', 'Delivery'])
            ->assertSee('−3', false)
            ->assertSee('+12', false)
            ->assertSee('Rain leak')
            ->assertSee(route('deliveries.show', $delivery), false);
    }

    public function test_cashier_sees_card_without_delivery_link(): void
    {
        $admin = User::factory()->admin()->create();
        $cashier = User::factory()->cashier()->create();
        $product = Product::factory()->create(['stock_on_hand' => 0]);
        $delivery = $this->movements($product, $admin);

        $this->actingAs($cashier)->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Stock card')
            ->assertSee('DR DR-7777')
            ->assertDontSee(route('deliveries.show', $delivery), false)
            ->assertDontSee('Adjust stock');
    }
}
