<?php

namespace Tests\Feature\Credit;

use App\Enums\PaymentMethod;
use App\Models\Sale;

class PosUtangTest extends CreditTestCase
{
    private function payload(array $extra = [], int $qty = 2): array
    {
        return array_merge([
            'lines' => [['product_id' => $this->product->id, 'quantity' => $qty]],
            'payment_type' => 'utang',
        ], $extra);
    }

    public function test_pos_renders_utang_option_and_customer_json(): void
    {
        $c = $this->customer(5000);
        $c->update(['name' => 'Rolando Santos']);
        $this->utang($c, 10);
        $this->credit->recordPayment($c, 200, PaymentMethod::Cash, null, null, $this->cashier);

        $this->actingAs($this->cashier)->get(route('pos.index'))
            ->assertOk()
            ->assertSee('Utang')
            ->assertSee('Rolando Santos')
            ->assertSee('\u0022balance\u0022:800', false)
            ->assertSee('\u0022remaining\u0022:4200', false)
            ->assertSee('Add customer');
    }

    public function test_utang_checkout_with_customer_shows_due_date_on_receipt(): void
    {
        $c = $this->customer();

        $response = $this->actingAs($this->cashier)->post(route('sales.store'), $this->payload(['customer_id' => $c->id]));

        $sale = Sale::firstOrFail();
        $response->assertRedirect(route('sales.receipt', $sale));
        $due = now()->addDays(config('harvesta.credit_days'))->format('M j, Y');
        $this->actingAs($this->cashier)->get(route('sales.receipt', $sale))->assertSee('Please pay by '.$due);
        $this->actingAs($this->cashier)->get(route('sales.receipt', [$sale, 'format' => 'a4']))->assertSee('Please pay by '.$due);
        $this->actingAs($this->cashier)->get(route('sales.show', $sale))->assertSee('Due on')->assertSee($due);
        $this->assertSame('200.00', $this->credit->balance($c));
    }

    public function test_utang_checkout_without_customer_is_refused(): void
    {
        $this->actingAs($this->cashier)->post(route('sales.store'), $this->payload())
            ->assertSessionHasErrors(['customer_id' => 'Choose the customer for this utang sale.']);
        $this->assertSame(0, Sale::count());
    }

    public function test_over_the_limit_redirects_back_with_remaining_limit(): void
    {
        $c = $this->customer(150);

        $this->actingAs($this->cashier)->from(route('pos.index'))
            ->post(route('sales.store'), $this->payload(['customer_id' => $c->id]))
            ->assertStatus(302)
            ->assertRedirect(route('pos.index'))
            ->assertSessionHasErrors('sale');

        $this->assertStringContainsString('Remaining limit: ₱150.00', session('errors')->first('sale'));
        $this->assertSame(0, Sale::count());
        $this->assertSame(1000, $this->product->fresh()->stock_on_hand);
    }
}
