<?php

namespace Tests\Feature\Sales;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutHttpTest extends TestCase
{
    use RefreshDatabase;

    private User $cashier;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cashier = User::factory()->cashier()->create();
        $this->product = Product::factory()->create(['cost_price' => 100, 'selling_price' => 150, 'stock_on_hand' => 5]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'lines' => [['product_id' => $this->product->id, 'quantity' => 2]],
            'discount' => '',
            'payment_type' => 'cash',
            'amount_tendered' => '500',
            'gcash_reference' => '',
        ], $overrides);
    }

    public function test_cash_checkout_redirects_to_receipt_and_reduces_stock(): void
    {
        $response = $this->actingAs($this->cashier)->post(route('sales.store'), $this->payload());

        $sale = Sale::firstOrFail();
        $response->assertRedirect(route('sales.receipt', $sale))->assertSessionHas('success', "Sale {$sale->number} completed.");
        $this->assertSame('300.00', (string) $sale->total);
        $this->assertSame('200.00', (string) $sale->change_due);
        $this->assertSame(3, $this->product->fresh()->stock_on_hand);
    }

    public function test_posted_prices_are_ignored(): void
    {
        $this->actingAs($this->cashier)->post(route('sales.store'), $this->payload([
            'lines' => [['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 1, 'price' => 1]],
            'unit_price' => 1,
        ]))->assertRedirect();

        $sale = Sale::with('items')->firstOrFail();
        $this->assertSame('300.00', (string) $sale->total);
        $this->assertSame('150.00', (string) $sale->items->first()->unit_price);
    }

    public function test_short_cash_is_refused_with_a_message(): void
    {
        $this->actingAs($this->cashier)->post(route('sales.store'), $this->payload(['amount_tendered' => '100']))
            ->assertRedirect()->assertSessionHasErrors('sale');

        $this->assertSame(0, Sale::count());
        $this->assertSame(5, $this->product->fresh()->stock_on_hand);
    }

    public function test_gcash_requires_a_reference(): void
    {
        $this->actingAs($this->cashier)->post(route('sales.store'), $this->payload(['payment_type' => 'gcash', 'amount_tendered' => '']))
            ->assertSessionHasErrors(['gcash_reference' => 'Enter the GCash reference number.']);
        $this->assertSame(0, Sale::count());

        $this->actingAs($this->cashier)->post(route('sales.store'), $this->payload(['payment_type' => 'gcash', 'amount_tendered' => '', 'gcash_reference' => 'GC123']))
            ->assertRedirect();
        $this->assertSame('GC123', Sale::firstOrFail()->gcash_reference);
    }

    public function test_over_stock_shows_the_service_message_without_a_500(): void
    {
        $this->actingAs($this->cashier)->from(route('pos.index'))
            ->post(route('sales.store'), $this->payload(['lines' => [['product_id' => $this->product->id, 'quantity' => 9]], 'amount_tendered' => '5000']))
            ->assertStatus(302)->assertRedirect(route('pos.index'))
            ->assertSessionHasErrors(['sale' => 'Only 5 sacks of '.$this->product->name.' left.']);

        $this->assertSame(0, Sale::count());
    }

    public function test_empty_cart_is_refused(): void
    {
        $this->actingAs($this->cashier)->post(route('sales.store'), $this->payload(['lines' => []]))
            ->assertSessionHasErrors(['lines' => 'Add at least one product to the sale.']);
        $this->assertSame(0, Sale::count());
    }

    public function test_guests_cannot_check_out(): void
    {
        $this->post(route('sales.store'), $this->payload())->assertRedirect(route('login'));
    }
}
