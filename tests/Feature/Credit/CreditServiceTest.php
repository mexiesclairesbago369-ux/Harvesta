<?php

namespace Tests\Feature\Credit;

use App\Enums\PaymentMethod;
use App\Exceptions\CreditException;
use App\Exceptions\SaleException;
use App\Models\CreditPayment;
use App\Models\User;
use LogicException;

class CreditServiceTest extends CreditTestCase
{
    private function pay($customer, $amount, PaymentMethod $method = PaymentMethod::Cash, ?string $ref = null): CreditPayment
    {
        return $this->credit->recordPayment($customer, $amount, $method, $ref, null, $this->cashier);
    }

    private function refused(callable $fn, string $message): void
    {
        try {
            $fn();
            $this->fail('Expected a CreditException.');
        } catch (CreditException $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }

    public function test_balance_is_utang_sales_minus_payments(): void
    {
        $c = $this->customer();
        $this->assertSame('0.00', $this->credit->balance($c));

        $this->utang($c, 5);
        $this->utang($c, 3);
        $this->assertSame('800.00', $this->credit->balance($c));

        $this->pay($c, 250.50);
        $this->assertSame('549.50', $this->credit->balance($c));
        $this->assertSame('9450.50', $this->credit->remainingLimit($c));
    }

    public function test_cash_and_gcash_sales_do_not_count(): void
    {
        $c = $this->customer();
        $line = [['product_id' => $this->product->id, 'quantity' => 2]];
        $this->sales->checkout($this->cashier, $line, 0, ['type' => 'cash', 'amount_tendered' => 200], $c);
        $this->sales->checkout($this->cashier, $line, 0, ['type' => 'gcash', 'gcash_reference' => 'ABC123'], $c);

        $this->assertSame('0.00', $this->credit->balance($c));
    }

    public function test_voided_utang_sale_drops_out_of_balance(): void
    {
        $c = $this->customer();
        $keep = $this->utang($c, 2);
        $void = $this->utang($c, 4);
        $this->assertSame('600.00', $this->credit->balance($c));

        $this->sales->void($void, User::factory()->admin()->create(), 'Wrong customer');

        $this->assertSame('200.00', $this->credit->balance($c));
        $this->assertSame([$keep->id], $this->credit->openSales($c)->pluck('sale.id')->all());
    }

    public function test_utang_sale_already_covered_by_payments_cannot_be_voided(): void
    {
        $c = $this->customer();
        $sale = $this->utang($c, 2); // 200.00
        $this->pay($c, 150);

        try {
            $this->sales->void($sale, User::factory()->admin()->create(), 'Returned');
            $this->fail('Void should have been refused.');
        } catch (SaleException $e) {
            $this->assertStringContainsString("so it can't be voided", $e->getMessage());
        }

        $this->assertFalse($sale->fresh()->isVoided());
        $this->assertSame('50.00', $this->credit->balance($c));
    }

    public function test_remaining_limit_never_below_zero(): void
    {
        $c = $this->customer(500);
        $this->utang($c, 5);
        $c->update(['credit_limit' => 100]);

        $this->assertSame('0.00', $this->credit->remainingLimit($c->fresh()));
    }

    public function test_pay_full_balance_gives_zero(): void
    {
        $c = $this->customer();
        $this->utang($c, 3);

        $payment = $this->pay($c, '300.00');

        $this->assertSame('300.00', $payment->amount);
        $this->assertSame($this->cashier->id, $payment->received_by);
        $this->assertSame('0.00', $this->credit->balance($c));
    }

    public function test_amount_must_be_positive(): void
    {
        $c = $this->customer();
        $this->utang($c, 3);

        $this->refused(fn () => $this->pay($c, 0), 'Enter an amount greater than zero.');
        $this->refused(fn () => $this->pay($c, -5), 'Enter an amount greater than zero.');
        $this->refused(fn () => $this->pay($c, 'abc'), 'Enter an amount greater than zero.');
        $this->assertSame(0, CreditPayment::count());
    }

    public function test_amount_over_balance_is_refused(): void
    {
        $c = $this->customer();
        $this->utang($c, 3);

        $this->refused(fn () => $this->pay($c, 300.01), "That's more than the utang balance of ₱300.00.");
        $this->assertSame('300.00', $this->credit->balance($c));
    }

    public function test_customer_without_utang_cannot_pay(): void
    {
        $this->refused(fn () => $this->pay($this->customer(), 10), 'This customer has no utang to pay.');
    }

    public function test_gcash_payment_needs_a_reference(): void
    {
        $c = $this->customer();
        $this->utang($c, 3);

        $this->refused(fn () => $this->pay($c, 100, PaymentMethod::Gcash, '  '), 'Enter the GCash reference number.');

        $payment = $this->pay($c, 100, PaymentMethod::Gcash, ' 998877 ');
        $this->assertSame('998877', $payment->reference);
        $this->assertSame(PaymentMethod::Gcash, $payment->method);
    }

    public function test_payment_row_is_append_only(): void
    {
        $c = $this->customer();
        $this->utang($c, 3);
        $payment = $this->pay($c, 100);

        try {
            $payment->update(['amount' => 1]);
            $this->fail('Update should be refused.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }
        try {
            $payment->delete();
            $this->fail('Delete should be refused.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }
        $this->assertSame('100.00', $payment->fresh()->amount);
    }

    public function test_statement_has_running_balance_and_excludes_voided(): void
    {
        $c = $this->customer();
        $this->travelTo(now()->subDays(10));
        $this->utang($c, 5);
        $void = $this->utang($c, 9);
        $this->travelTo(now()->addDays(3));
        $this->pay($c, 200);
        $this->travelTo(now()->addDays(2));
        $this->utang($c, 1);
        $this->travelBack();
        $this->sales->void($void, User::factory()->admin()->create(), 'Mistake');

        $rows = $this->credit->statement($c);

        $this->assertSame(['sale', 'payment', 'sale'], $rows->pluck('type')->all());
        $this->assertSame(['500.00', '0.00', '100.00'], $rows->pluck('debit')->all());
        $this->assertSame(['500.00', '300.00', '400.00'], $rows->pluck('balance')->all());
        $this->assertSame('Payment (Cash)', $rows[1]['description']);
        $this->assertStringStartsWith('Sale HV-', $rows[0]['description']);
        $this->assertSame($this->credit->balance($c), $rows->last()['balance']);
    }
}
