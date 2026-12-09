<?php

namespace Tests\Feature\Credit;

use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\User;

class AgingTest extends CreditTestCase
{
    /** Sell on utang $daysAgo days ago, with the due date $dueInDays from "today". */
    private function saleDueIn($customer, int $qty, int $dueInDays)
    {
        $days = (int) config('harvesta.credit_days');
        $this->travelTo(now()->startOfDay()->addHours(10)->addDays($dueInDays - $days));
        $sale = $this->utang($customer, $qty);
        $this->travelBack();

        return $sale;
    }

    private function pay($customer, $amount): void
    {
        $this->credit->recordPayment($customer, $amount, PaymentMethod::Cash, null, null, $this->cashier);
    }

    public function test_not_overdue_before_the_due_date_and_overdue_after(): void
    {
        $c = $this->customer();
        $this->saleDueIn($c, 1, 0);
        $this->assertFalse($this->credit->isOverdue($c));
        $this->assertNull($this->credit->overdueSince($c));

        $this->assertTrue($this->credit->isOverdue($c, now()->addDay()));
        $this->assertSame(now()->toDateString(), $this->credit->overdueSince($c, now()->addDay())->toDateString());
    }

    public function test_customer_with_no_balance_is_not_overdue(): void
    {
        $c = $this->customer();
        $this->saleDueIn($c, 1, -5);
        $this->assertTrue($this->credit->isOverdue($c));

        $this->pay($c, 100);
        $this->assertFalse($this->credit->isOverdue($c));
    }

    public function test_paying_the_oldest_sale_clears_overdue_even_if_newer_is_not_due(): void
    {
        $c = $this->customer();
        $this->saleDueIn($c, 2, -10);  // 200, overdue
        $this->saleDueIn($c, 3, 30);   // 300, not yet due
        $this->assertTrue($this->credit->isOverdue($c));

        $this->pay($c, 200);

        $this->assertFalse($this->credit->isOverdue($c));
        $this->assertSame('300.00', $this->credit->balance($c));
    }

    public function test_partial_payment_leaves_oldest_sale_overdue(): void
    {
        $c = $this->customer();
        $this->saleDueIn($c, 2, -10);
        $this->saleDueIn($c, 3, 30);
        $this->pay($c, 150);

        $open = $this->credit->openSales($c);
        $this->assertSame(['50.00', '300.00'], $open->pluck('remaining')->all());
        $this->assertTrue($this->credit->isOverdue($c));
    }

    public function test_aging_buckets_with_fifo_payment(): void
    {
        $c = $this->customer(100000);
        $this->saleDueIn($c, 1, -120); // 100, 90+
        $this->saleDueIn($c, 2, -75);  // 200, 61-90
        $this->saleDueIn($c, 3, -45);  // 300, 31-60
        $this->saleDueIn($c, 4, -10);  // 400, 1-30
        $this->saleDueIn($c, 5, 0);    // 500, due today = current
        $this->saleDueIn($c, 6, 20);   // 600, current

        $full = $this->credit->aging($c);
        $this->assertSame(['current' => '1100.00', '1_30' => '400.00', '31_60' => '300.00', '61_90' => '200.00', '90_plus' => '100.00'], $full);

        // 250 clears the 90+ sale (100) and takes 150 off the 61-90 sale (200).
        $this->pay($c, 250);
        $aging = $this->credit->aging($c);

        $this->assertSame(['current' => '1100.00', '1_30' => '400.00', '31_60' => '300.00', '61_90' => '50.00', '90_plus' => '0.00'], $aging);
        $this->assertSame($this->credit->balance($c), array_reduce($aging, fn ($sum, $v) => bcadd($sum, $v, 2), '0.00'));
    }

    public function test_bucket_boundaries(): void
    {
        $c = $this->customer(100000);
        $this->saleDueIn($c, 1, -30);  // 100, 1-30
        $this->saleDueIn($c, 2, -31);  // 200, 31-60
        $this->saleDueIn($c, 3, -90);  // 300, 61-90
        $this->saleDueIn($c, 4, -91);  // 400, 90+

        $this->assertSame(['current' => '0.00', '1_30' => '100.00', '31_60' => '200.00', '61_90' => '300.00', '90_plus' => '400.00'], $this->credit->aging($c));
    }

    public function test_voided_sale_is_not_aged(): void
    {
        $c = $this->customer();
        $sale = $this->saleDueIn($c, 2, -40);
        $this->sales->void($sale, User::factory()->admin()->create(), 'Mistake');

        $this->assertSame('0.00', $this->credit->aging($c)['31_60']);
        $this->assertFalse($this->credit->isOverdue($c));
    }

    public function test_customers_with_balances_puts_overdue_first_and_skips_zero(): void
    {
        $bigCurrent = $this->customer();
        $smallOverdue = $this->customer();
        $bigOverdue = $this->customer();
        $paidUp = $this->customer();
        $this->customer(); // no utang at all

        $this->saleDueIn($bigCurrent, 9, 40);
        $this->saleDueIn($smallOverdue, 1, -5);
        $this->saleDueIn($bigOverdue, 4, -20);
        $this->saleDueIn($paidUp, 2, -20);
        $this->pay($paidUp, 200);

        $list = $this->credit->customersWithBalances();

        $this->assertSame([$bigOverdue->id, $smallOverdue->id, $bigCurrent->id], $list->pluck('id')->all());
        $this->assertTrue($list[0]->overdue);
        $this->assertSame('400.00', $list[0]->balance);
        $this->assertSame(20, $list[0]->days_overdue);
        $this->assertSame(now()->subDays(20)->toDateString(), $list[0]->oldest_due_on->toDateString());
        $this->assertFalse($list[2]->overdue);
        $this->assertNull($list[2]->oldest_due_on);
        $this->assertSame(0, $list[2]->days_overdue);
    }

    public function test_scope_with_credit_totals_and_accessor(): void
    {
        $c = $this->customer();
        $this->utang($c, 5);
        $this->pay($c, 120);

        $loaded = Customer::withCreditTotals()->findOrFail($c->id);
        $this->assertSame('380.00', $loaded->credit_balance);

        $this->assertSame('0.00', Customer::withCreditTotals()->findOrFail($this->customer()->id)->credit_balance);
    }
}
