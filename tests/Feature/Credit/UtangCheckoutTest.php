<?php

namespace Tests\Feature\Credit;

use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Exceptions\SaleException;
use App\Models\Sale;

class UtangCheckoutTest extends CreditTestCase
{
    public function test_utang_needs_a_customer(): void
    {
        try {
            $this->sales->checkout($this->cashier, [['product_id' => $this->product->id, 'quantity' => 1]], 0, ['type' => 'utang']);
            $this->fail('Expected a SaleException.');
        } catch (SaleException $e) {
            $this->assertSame('Choose the customer for this utang sale.', $e->getMessage());
        }
        $this->assertSame(0, Sale::count());
        $this->assertSame(1000, $this->product->fresh()->stock_on_hand);
    }

    public function test_over_the_limit_is_refused_with_remaining_limit(): void
    {
        $c = $this->customer(1000);
        $c->update(['name' => 'Rolando Santos']);
        $this->utang($c, 6);

        try {
            $this->utang($c, 5);
            $this->fail('Expected a SaleException.');
        } catch (SaleException $e) {
            $this->assertSame('This sale would put Rolando Santos over the utang limit. Remaining limit: ₱400.00.', $e->getMessage());
        }
        $this->assertSame(1, Sale::count());
        $this->assertSame(994, $this->product->fresh()->stock_on_hand);
    }

    public function test_exactly_at_the_limit_is_ok(): void
    {
        $c = $this->customer(1000);
        $this->utang($c, 6);
        $sale = $this->utang($c, 4);

        $this->assertSame('1000.00', $this->credit->balance($c));
        $this->assertSame('0.00', $this->credit->remainingLimit($c));
        $this->assertSame(PaymentType::Utang, $sale->payment_type);
    }

    public function test_payments_free_up_the_limit(): void
    {
        $c = $this->customer(1000);
        $this->utang($c, 10);
        $this->credit->recordPayment($c, 300, PaymentMethod::Cash, null, null, $this->cashier);

        $this->utang($c, 3);
        $this->assertSame('1000.00', $this->credit->balance($c));
    }

    public function test_due_date_is_sale_date_plus_credit_days(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 10)->setTime(14, 30));
        $sale = $this->utang($this->customer(), 1);

        $this->assertSame('2026-06-08', $sale->credit_due_on->toDateString());
        $this->assertNull($sale->amount_tendered);
        $this->assertNull($sale->change_due);
        $this->assertNull($sale->gcash_reference);
        $this->assertNotNull($sale->customer_id);
    }

    public function test_due_date_follows_config(): void
    {
        config(['harvesta.credit_days' => 30]);
        $this->travelTo(now()->setDate(2026, 1, 1)->setTime(9, 0));

        $this->assertSame('2026-01-31', $this->utang($this->customer(), 1)->credit_due_on->toDateString());
    }

    public function test_cash_sale_has_no_due_date_and_may_carry_a_customer(): void
    {
        $c = $this->customer();
        $sale = $this->sales->checkout($this->cashier, [['product_id' => $this->product->id, 'quantity' => 1]], 0, ['type' => 'cash', 'amount_tendered' => 100], $c);

        $this->assertNull($sale->credit_due_on);
        $this->assertSame($c->id, $sale->customer_id);
    }
}
