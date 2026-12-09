<?php

namespace Tests\Feature\Customers;

use App\Exceptions\DeletionBlockedException;
use App\Models\CreditPayment;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use App\Services\ContactDeletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_roles_can_create_and_edit(): void
    {
        foreach ([User::factory()->admin()->create(), User::factory()->cashier()->create()] as $user) {
            $this->actingAs($user)->get(route('customers.create'))->assertOk();
            $this->actingAs($user)->post(route('customers.store'), ['name' => 'Rolando dela Cruz', 'phone' => '0917 123 4567', 'address' => 'Brgy. San Isidro, Cabanatuan City'])
                ->assertSessionHas('success', 'Customer added.');
            $customer = Customer::latest('id')->firstOrFail();
            $this->actingAs($user)->get(route('customers.edit', $customer))->assertOk();
            $this->actingAs($user)->put(route('customers.update', $customer), ['name' => 'Rolando Santos'])->assertRedirect(route('customers.show', $customer));
            $this->assertSame('Rolando Santos', $customer->fresh()->name);
            $this->actingAs($user)->get(route('customers.show', $customer))->assertOk()->assertSee('No utang');
        }
    }

    public function test_new_customer_gets_config_default_limit(): void
    {
        config(['harvesta.default_credit_limit' => 7500.0]);

        $this->actingAs(User::factory()->cashier()->create())->post(route('customers.store'), ['name' => 'Marites Pascual']);
        $this->assertSame('7500.00', Customer::firstOrFail()->credit_limit);

        $this->actingAs(User::factory()->admin()->create())->post(route('customers.store'), ['name' => 'Jun Ramos', 'credit_limit' => '']);
        $this->assertSame('7500.00', Customer::where('name', 'Jun Ramos')->firstOrFail()->credit_limit);
    }

    public function test_admin_can_set_and_change_the_credit_limit(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('customers.store'), ['name' => 'Elena Aquino', 'credit_limit' => '25000']);
        $customer = Customer::firstOrFail();
        $this->assertSame('25000.00', $customer->credit_limit);

        $this->actingAs($admin)->put(route('customers.update', $customer), ['name' => 'Elena Aquino', 'credit_limit' => '5000.50']);
        $this->assertSame('5000.50', $customer->fresh()->credit_limit);

        $this->actingAs($admin)->put(route('customers.update', $customer), ['name' => 'Elena Aquino', 'credit_limit' => '-1'])
            ->assertSessionHasErrors('credit_limit');
    }

    public function test_cashier_credit_limit_is_ignored_on_create_and_update(): void
    {
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)->post(route('customers.store'), ['name' => 'Danilo Bautista', 'credit_limit' => '999999']);
        $customer = Customer::firstOrFail();
        $this->assertSame('10000.00', $customer->credit_limit);

        $this->actingAs($cashier)->put(route('customers.update', $customer), ['name' => 'Danilo B.', 'credit_limit' => '999999'])->assertSessionHasNoErrors();
        $this->assertSame('10000.00', $customer->fresh()->credit_limit);
        $this->assertSame('Danilo B.', $customer->fresh()->name);
    }

    public function test_credit_limit_field_only_shows_for_admins(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->get(route('customers.edit', $customer))->assertSee('name="credit_limit"', false);
        $this->actingAs(User::factory()->cashier()->create())->get(route('customers.edit', $customer))->assertDontSee('name="credit_limit"', false);
        $this->actingAs(User::factory()->cashier()->create())->get(route('customers.show', $customer))->assertOk()->assertSee('Utang limit');
    }

    public function test_cashier_cannot_delete_but_admin_can(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs(User::factory()->cashier()->create())->delete(route('customers.destroy', $customer))->assertForbidden();
        $this->assertModelExists($customer);

        $this->actingAs(User::factory()->admin()->create())->delete(route('customers.destroy', $customer))->assertRedirect(route('customers.index'));
        $this->assertModelMissing($customer);
    }

    public function test_delete_is_blocked_when_customer_has_history(): void
    {
        $customer = new class extends Customer
        {
            protected $table = 'customers';

            public function hasHistory(): bool
            {
                return true;
            }
        };
        $customer->forceFill(['name' => 'Has sales'])->save();

        $this->expectException(DeletionBlockedException::class);
        $this->expectExceptionMessage("This customer has sales or utang payments on record, so they can't be deleted.");
        app(ContactDeletionService::class)->delete($customer);
    }

    public function test_customer_with_a_sale_cannot_be_deleted(): void
    {
        $customer = Customer::factory()->create();
        Sale::factory()->create(['customer_id' => $customer->id]);

        $this->actingAs(User::factory()->admin()->create())->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('customers.show', $customer))
            ->assertSessionHas('error', "This customer has sales or utang payments on record, so they can't be deleted.");
        $this->assertModelExists($customer);
    }

    public function test_customer_with_a_credit_payment_cannot_be_deleted(): void
    {
        $customer = Customer::factory()->create();
        CreditPayment::factory()->create(['customer_id' => $customer->id]);

        $this->actingAs(User::factory()->admin()->create())->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('customers.show', $customer))
            ->assertSessionHas('error', "This customer has sales or utang payments on record, so they can't be deleted.");
        $this->assertModelExists($customer);
    }

    public function test_controller_flashes_the_blocked_message(): void
    {
        $customer = Customer::factory()->create();
        $message = "This customer has sales or utang payments on record, so they can't be deleted.";
        $this->mock(ContactDeletionService::class)->shouldReceive('delete')->once()->andThrow(new DeletionBlockedException($message));

        $this->actingAs(User::factory()->admin()->create())->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('customers.show', $customer))->assertSessionHas('error', $message);
        $this->assertModelExists($customer);
    }

    public function test_validation_messages_are_plain_english(): void
    {
        $this->actingAs(User::factory()->admin()->create())->post(route('customers.store'), ['name' => '', 'phone' => '12'])
            ->assertSessionHasErrors(['name' => 'Enter the customer name.', 'phone' => 'Enter a phone number like 0917 123 4567.']);
    }

    public function test_search_pagination_and_no_lazy_loading_problems(): void
    {
        $cashier = User::factory()->cashier()->create();
        Customer::factory()->count(25)->create();
        Customer::factory()->create(['name' => 'Zacarias Findable', 'address' => 'Brgy. Uniquetown, Gapan City']);

        $this->actingAs($cashier)->get(route('customers.index'))->assertOk()->assertViewHas('customers', fn ($p) => $p->count() === 20 && $p->total() === 26);
        $this->actingAs($cashier)->get(route('customers.index', ['q' => 'Findable']))->assertOk()->assertViewHas('customers', fn ($p) => $p->total() === 1);
        $this->actingAs($cashier)->get(route('customers.index', ['q' => 'Uniquetown']))->assertOk()->assertSee('Zacarias Findable');
        $this->actingAs($cashier)->get(route('customers.index', ['q' => 'zzzzqq']))->assertOk()->assertSee('No customers match your search.');
    }

    public function test_empty_state_and_guests(): void
    {
        $this->get(route('customers.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->cashier()->create())->get(route('customers.index'))->assertOk()->assertSee('No customers yet');
    }
}
