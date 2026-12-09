<?php

namespace Tests\Feature\Suppliers;

use App\Exceptions\DeletionBlockedException;
use App\Models\Delivery;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ContactDeletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('suppliers.create'))->assertOk();
        $response = $this->actingAs($admin)->post(route('suppliers.store'), ['name' => 'Nueva Ecija Agri Distributors', 'phone' => '0917 123 4567']);
        $supplier = Supplier::firstOrFail();
        $response->assertRedirect(route('suppliers.show', $supplier))->assertSessionHas('success', 'Supplier added.');

        $this->actingAs($admin)->get(route('suppliers.edit', $supplier))->assertOk();
        $this->actingAs($admin)->put(route('suppliers.update', $supplier), ['name' => 'Renamed Trading'])->assertSessionHas('success', 'Changes saved.');
        $this->assertSame('Renamed Trading', $supplier->fresh()->name);

        $this->actingAs($admin)->get(route('suppliers.show', $supplier))->assertOk()->assertSee('Renamed Trading');
        $this->actingAs($admin)->delete(route('suppliers.destroy', $supplier))->assertRedirect(route('suppliers.index'));
        $this->assertModelMissing($supplier);
    }

    public function test_cashier_gets_403_on_every_supplier_route(): void
    {
        $cashier = User::factory()->cashier()->create();
        $supplier = Supplier::factory()->create();

        $this->actingAs($cashier)->get(route('suppliers.index'))->assertForbidden();
        $this->actingAs($cashier)->get(route('suppliers.create'))->assertForbidden();
        $this->actingAs($cashier)->post(route('suppliers.store'), ['name' => 'X'])->assertForbidden();
        $this->actingAs($cashier)->get(route('suppliers.show', $supplier))->assertForbidden();
        $this->actingAs($cashier)->get(route('suppliers.edit', $supplier))->assertForbidden();
        $this->actingAs($cashier)->put(route('suppliers.update', $supplier), ['name' => 'X'])->assertForbidden();
        $this->actingAs($cashier)->delete(route('suppliers.destroy', $supplier))->assertForbidden();
        $this->assertDatabaseCount('suppliers', 1);
    }

    public function test_validation_messages_are_plain_english(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('suppliers.store'), ['name' => '', 'phone' => 'abc', 'email' => 'nope'])
            ->assertSessionHasErrors([
                'name' => 'Enter the supplier name.',
                'phone' => 'Enter a phone number like 0917 123 4567.',
                'email' => 'Enter a valid email address.',
            ]);
    }

    public function test_search_and_pagination(): void
    {
        $admin = User::factory()->admin()->create();
        Supplier::factory()->count(25)->create();
        Supplier::factory()->create(['name' => 'Zebra Findable Feeds', 'contact_person' => 'Ana']);

        $this->actingAs($admin)->get(route('suppliers.index'))->assertOk()->assertViewHas('suppliers', fn ($p) => $p->count() === 20 && $p->total() === 26);
        $this->actingAs($admin)->get(route('suppliers.index', ['q' => 'Findable']))->assertOk()
            ->assertSee('Zebra Findable Feeds')->assertViewHas('suppliers', fn ($p) => $p->total() === 1);
        $this->actingAs($admin)->get(route('suppliers.index', ['q' => 'zzzzqq']))->assertOk()->assertSee('No suppliers match your search.');
    }

    public function test_empty_state_when_no_suppliers(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('suppliers.index'))->assertOk()->assertSee('No suppliers yet');
    }

    public function test_delete_is_blocked_when_supplier_has_history(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = new class extends Supplier
        {
            protected $table = 'suppliers';

            public function hasHistory(): bool
            {
                return true;
            }
        };
        $supplier->forceFill(['name' => 'Has deliveries'])->save();

        $this->expectException(DeletionBlockedException::class);
        $this->expectExceptionMessage("This supplier has deliveries on record, so it can't be deleted.");
        app(ContactDeletionService::class)->delete($supplier);
    }

    public function test_controller_flashes_the_blocked_message(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = Supplier::factory()->create();
        $this->mock(ContactDeletionService::class)->shouldReceive('delete')->once()
            ->andThrow(new DeletionBlockedException("This supplier has deliveries on record, so it can't be deleted."));

        $this->actingAs($admin)->delete(route('suppliers.destroy', $supplier))
            ->assertRedirect(route('suppliers.show', $supplier))
            ->assertSessionHas('error', "This supplier has deliveries on record, so it can't be deleted.");
        $this->assertModelExists($supplier);
    }

    public function test_supplier_with_deliveries_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = Supplier::factory()->create();
        Delivery::factory()->create(['supplier_id' => $supplier->id]);

        $this->actingAs($admin)->delete(route('suppliers.destroy', $supplier))
            ->assertRedirect(route('suppliers.show', $supplier))
            ->assertSessionHas('error', "This supplier has deliveries on record, so it can't be deleted.");
        $this->assertModelExists($supplier);
    }
}
