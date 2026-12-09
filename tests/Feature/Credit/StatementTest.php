<?php

namespace Tests\Feature\Credit;

use App\Enums\PaymentMethod;
use App\Models\User;

class StatementTest extends CreditTestCase
{
    public function test_statement_shows_running_balance_and_print_layout(): void
    {
        $c = $this->customer();
        $this->utang($c, 5);
        $this->credit->recordPayment($c, 150, PaymentMethod::Gcash, 'GC1', null, $this->cashier);

        $this->actingAs($this->cashier)->get(route('customers.statement', $c))
            ->assertOk()
            ->assertSee('Statement of account')
            ->assertSee($c->name)
            ->assertSeeInOrder(['₱500.00', '₱150.00', '₱350.00'])
            ->assertSee('Balance due')
            ->assertSee('Please settle overdue utang at the counter.')
            ->assertSee('Back to customer');
    }

    public function test_voided_sales_are_excluded(): void
    {
        $c = $this->customer();
        $keep = $this->utang($c, 2);
        $void = $this->utang($c, 7);
        $this->sales->void($void, User_admin::make(), 'Mistake');

        $this->actingAs($this->cashier)->get(route('customers.statement', $c))
            ->assertOk()->assertSee($keep->number)->assertDontSee($void->number)->assertDontSee('₱900.00');
    }
}

class User_admin
{
    public static function make(): User
    {
        return User::factory()->admin()->create();
    }
}
