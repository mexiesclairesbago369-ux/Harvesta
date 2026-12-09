<?php

namespace Tests\Feature\Sales;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptTest extends TestCase
{
    use RefreshDatabase;

    private function sale(bool $voided = false): Sale
    {
        $sale = $voided ? Sale::factory()->voided()->create() : Sale::factory()->create();
        SaleItem::factory()->create(['sale_id' => $sale->id, 'product_id' => Product::factory()]);

        return $sale;
    }

    public function test_default_is_80mm(): void
    {
        $sale = $this->sale();

        $this->actingAs(User::factory()->cashier()->create())->get(route('sales.receipt', $sale))
            ->assertOk()->assertSee('receipt-80mm', false)->assertSee('Thank you!')->assertSee('TOTAL')->assertDontSee('VOIDED');
    }

    public function test_a4_format(): void
    {
        $sale = $this->sale();

        $this->actingAs(User::factory()->cashier()->create())->get(route('sales.receipt', [$sale, 'format' => 'a4']))
            ->assertOk()->assertDontSee('receipt-80mm', false)->assertSee('Unit price')->assertSee('Switch to 80 mm');
    }

    public function test_voided_sale_shows_stamp(): void
    {
        $sale = $this->sale(true);
        $user = User::factory()->cashier()->create();

        $this->actingAs($user)->get(route('sales.receipt', $sale))->assertSee('VOIDED');
        $this->actingAs($user)->get(route('sales.receipt', [$sale, 'format' => 'a4']))->assertSee('VOIDED');
    }

    public function test_guests_are_redirected(): void
    {
        $this->get(route('sales.receipt', $this->sale()))->assertRedirect(route('login'));
    }
}
