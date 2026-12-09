<?php

namespace Tests\Feature\Sales;

use App\Enums\SaleStatus;
use App\Models\Product;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoidHttpTest extends TestCase
{
    use RefreshDatabase;

    private function makeSale(): array
    {
        $product = Product::factory()->create(['selling_price' => 150, 'stock_on_hand' => 10]);
        $sale = app(SaleService::class)->checkout(User::factory()->cashier()->create(), [['product_id' => $product->id, 'quantity' => 4]], 0, ['type' => 'cash', 'amount_tendered' => 600]);

        return [$sale, $product];
    }

    public function test_cashier_cannot_void(): void
    {
        [$sale, $product] = $this->makeSale();

        $this->actingAs(User::factory()->cashier()->create())->post(route('sales.void', $sale), ['reason' => 'Mistake'])->assertForbidden();
        $this->assertSame(SaleStatus::Completed, $sale->fresh()->status);
        $this->assertSame(6, $product->fresh()->stock_on_hand);
    }

    public function test_admin_void_restores_stock_and_flashes(): void
    {
        [$sale, $product] = $this->makeSale();

        $this->actingAs(User::factory()->admin()->create())->post(route('sales.void', $sale), ['reason' => 'Wrong item'])
            ->assertRedirect(route('sales.show', $sale))
            ->assertSessionHas('success', "Sale {$sale->number} voided. Stock has been restored.");

        $this->assertSame(10, $product->fresh()->stock_on_hand);
        $this->assertSame(SaleStatus::Voided, $sale->fresh()->status);
        $this->actingAs(User::factory()->admin()->create())->get(route('sales.show', $sale))->assertSee('Wrong item');
    }

    public function test_reason_is_required(): void
    {
        [$sale, $product] = $this->makeSale();

        $this->actingAs(User::factory()->admin()->create())->post(route('sales.void', $sale), ['reason' => ''])
            ->assertSessionHasErrors(['reason' => 'Enter the reason for voiding this sale.']);
        $this->assertSame(6, $product->fresh()->stock_on_hand);
    }

    public function test_voiding_twice_shows_an_error(): void
    {
        [$sale] = $this->makeSale();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('sales.void', $sale), ['reason' => 'x']);
        $this->actingAs($admin)->post(route('sales.void', $sale), ['reason' => 'y'])
            ->assertSessionHasErrors(['reason' => 'This sale is already voided.']);
    }

    public function test_stock_card_shows_sale_reference(): void
    {
        [$sale, $product] = $this->makeSale();

        $this->actingAs(User::factory()->cashier()->create())->get(route('products.show', $product))
            ->assertOk()->assertSee("Sale {$sale->number}");
    }
}
