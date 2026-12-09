<?php

namespace Tests\Feature\Credit;

use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UtangScreensTest extends CreditTestCase
{
    public function test_cashier_records_a_payment(): void
    {
        $c = $this->customer();
        $this->utang($c, 10);

        $this->actingAs($this->cashier)
            ->post(route('customers.payments.store', $c), ['amount' => '400', 'method' => 'cash'])
            ->assertRedirect(route('customers.show', $c))
            ->assertSessionHas('success', 'Payment of ₱400.00 recorded. New balance: ₱600.00.');

        $this->assertSame('600.00', $this->credit->balance($c));
    }

    public function test_payment_over_balance_is_refused(): void
    {
        $c = $this->customer();
        $this->utang($c, 1);

        $this->actingAs($this->cashier)->post(route('customers.payments.store', $c), ['amount' => '500', 'method' => 'cash'])
            ->assertSessionHasErrors('amount');
        $this->assertSame('100.00', $this->credit->balance($c));
    }

    public function test_gcash_payment_needs_a_reference(): void
    {
        $c = $this->customer();
        $this->utang($c, 1);

        $this->actingAs($this->cashier)->post(route('customers.payments.store', $c), ['amount' => '50', 'method' => 'gcash'])
            ->assertSessionHasErrors(['reference' => 'Enter the GCash reference number.']);
        $this->actingAs($this->cashier)->post(route('customers.payments.store', $c), ['amount' => '50', 'method' => 'gcash', 'reference' => 'GC123'])
            ->assertSessionHasNoErrors();
        $this->assertSame('50.00', $this->credit->balance($c));
    }

    public function test_zero_amount_is_refused(): void
    {
        $c = $this->customer();
        $this->utang($c, 1);

        $this->actingAs($this->cashier)->post(route('customers.payments.store', $c), ['amount' => '0', 'method' => 'cash'])
            ->assertSessionHasErrors('amount');
    }

    public function test_customer_page_shows_balance_overdue_and_aging(): void
    {
        $c = $this->customer();
        $this->utang($c, 5);
        $this->travel(100)->days();

        $this->actingAs($this->cashier)->get(route('customers.show', $c))
            ->assertOk()
            ->assertSee('₱500.00')
            ->assertSee('Overdue')
            ->assertSee('Record payment')
            ->assertSee('Over 90 days')
            ->assertSee('Statement of account');
    }

    public function test_pay_form_is_hidden_when_balance_is_zero(): void
    {
        $c = $this->customer();
        $this->utang($c, 1);
        $this->credit->recordPayment($c, 100, PaymentMethod::Cash, null, null, $this->cashier);

        $this->actingAs($this->cashier)->get(route('customers.show', $c))
            ->assertOk()->assertSee('No utang')->assertDontSee('Record payment')->assertDontSee('Pay utang');
    }

    public function test_utang_list_orders_overdue_first_and_excludes_zero_balances(): void
    {
        $old = $this->customer();
        $old->update(['name' => 'Aling Overdue']);
        $this->utang($old, 1);
        $this->travel(100)->days();
        $fresh = $this->customer();
        $fresh->update(['name' => 'Mang Current']);
        $this->utang($fresh, 9);
        $paid = $this->customer();
        $paid->update(['name' => 'Zero Balance']);
        $this->utang($paid, 1);
        $this->credit->recordPayment($paid, 100, PaymentMethod::Cash, null, null, $this->cashier);

        $this->actingAs($this->cashier)->get(route('utang.index'))
            ->assertOk()
            ->assertSeeInOrder(['Aling Overdue', 'Mang Current'])
            ->assertDontSee('Zero Balance')
            ->assertSee('days overdue');

        $this->actingAs($this->cashier)->get(route('utang.index', ['status' => 'overdue']))
            ->assertSee('Aling Overdue')->assertDontSee('Mang Current');
    }

    public function test_utang_list_empty_state(): void
    {
        $this->actingAs($this->cashier)->get(route('utang.index'))->assertOk()->assertSee('No unpaid utang');
    }

    public function test_guests_cannot_see_utang(): void
    {
        $this->get(route('utang.index'))->assertRedirect(route('login'));
    }

    public function test_customers_index_balance_column_has_no_lazy_loading(): void
    {
        foreach (range(1, 3) as $i) {
            $this->utang($this->customer(), $i);
        }
        Customer::preventLazyLoading();

        $this->actingAs(User::factory()->admin()->create())->get(route('customers.index'))
            ->assertOk()->assertSee('Utang balance')->assertSee('₱300.00');

        $queries = 0;
        DB::listen(function () use (&$queries) {
            $queries++;
        });
        $this->actingAs($this->cashier)->get(route('customers.index'));
        $this->assertLessThan(12, $queries);
    }
}
