<?php

namespace Tests\Feature\Inventory;

use App\Models\Delivery;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryScreensTest extends TestCase
{
    use RefreshDatabase;

    private function payload(Supplier $supplier, array $lines, array $overrides = []): array
    {
        return array_merge([
            'supplier_id' => $supplier->id,
            'reference' => 'DR-5001',
            'received_on' => today()->toDateString(),
            'notes' => null,
            'lines' => $lines,
        ], $overrides);
    }

    public function test_cashier_is_forbidden_everywhere(): void
    {
        $cashier = User::factory()->cashier()->create();
        $delivery = Delivery::factory()->create();
        $supplier = Supplier::factory()->create();

        $this->actingAs($cashier)->get(route('deliveries.index'))->assertForbidden();
        $this->actingAs($cashier)->get(route('deliveries.create'))->assertForbidden();
        $this->actingAs($cashier)->get(route('deliveries.show', $delivery))->assertForbidden();
        $this->actingAs($cashier)->post(route('deliveries.store'), $this->payload($supplier, []))->assertForbidden();
    }

    public function test_admin_sees_pages(): void
    {
        $admin = User::factory()->admin()->create();
        $delivery = Delivery::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($admin)->get(route('deliveries.index'))->assertOk()->assertSee($delivery->reference);
        $this->actingAs($admin)->get(route('deliveries.show', $delivery))->assertOk()->assertSee("can't be changed", false);
        $this->actingAs($admin)->get(route('deliveries.create', ['product' => $product->id]))->assertOk()->assertSee('Save delivery');
    }

    public function test_index_filters_by_supplier_and_ignores_bad_dates(): void
    {
        $admin = User::factory()->admin()->create();
        $a = Delivery::factory()->create(['reference' => 'AAA-1']);
        $b = Delivery::factory()->create(['reference' => 'BBB-1']);

        $this->actingAs($admin)->get(route('deliveries.index', ['supplier' => $a->supplier_id, 'from' => 'nonsense']))
            ->assertOk()->assertSee('AAA-1')->assertDontSee('BBB-1');
    }

    public function test_valid_post_creates_delivery_and_increases_stock(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = Supplier::factory()->create();
        $p1 = Product::factory()->create(['stock_on_hand' => 2]);
        $p2 = Product::factory()->create(['stock_on_hand' => 0]);

        $response = $this->actingAs($admin)->post(route('deliveries.store'), $this->payload($supplier, [
            ['product_id' => $p1->id, 'quantity' => '10', 'unit_cost' => '100.50'],
            ['product_id' => $p2->id, 'quantity' => '5', 'unit_cost' => '20'],
        ]));

        $delivery = Delivery::firstOrFail();
        $response->assertRedirect(route('deliveries.show', $delivery));
        $response->assertSessionHas('success', 'Delivery saved. Stock updated for 2 products.');
        $this->assertSame(12, $p1->fresh()->stock_on_hand);
        $this->assertSame(5, $p2->fresh()->stock_on_hand);
        $this->assertSame('1105.00', $delivery->total_cost);
    }

    public function test_invalid_submissions_write_nothing(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = Supplier::factory()->create();
        $p = Product::factory()->create(['stock_on_hand' => 2]);
        $ok = ['product_id' => $p->id, 'quantity' => 1, 'unit_cost' => 10];

        $cases = [
            'reference' => [$this->payload($supplier, [$ok], ['reference' => '']), 'reference'],
            'future date' => [$this->payload($supplier, [$ok], ['received_on' => today()->addDay()->toDateString()]), 'received_on'],
            'no lines' => [$this->payload($supplier, []), 'lines'],
            'duplicate' => [$this->payload($supplier, [$ok, $ok]), 'lines.0.product_id'],
            'zero quantity' => [$this->payload($supplier, [['product_id' => $p->id, 'quantity' => 0, 'unit_cost' => 10]]), 'lines.0.quantity'],
        ];

        foreach ($cases as $name => [$data, $key]) {
            $this->actingAs($admin)->post(route('deliveries.store'), $data)->assertSessionHasErrors($key);
        }

        $this->assertSame(0, Delivery::count());
        $this->assertSame(2, $p->fresh()->stock_on_hand);
    }

    public function test_line_errors_name_the_line(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = Supplier::factory()->create();
        $p1 = Product::factory()->create();
        $p2 = Product::factory()->create();

        $this->actingAs($admin)->post(route('deliveries.store'), $this->payload($supplier, [
            ['product_id' => $p1->id, 'quantity' => 1, 'unit_cost' => 10],
            ['product_id' => $p2->id, 'quantity' => 0, 'unit_cost' => 10],
        ]))->assertSessionHasErrors(['lines.1.quantity' => 'Line 2: enter a quantity of at least 1.']);
    }

    public function test_a_total_too_large_for_the_money_column_is_refused_not_a_500(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = Supplier::factory()->create();
        $a = Product::factory()->create(['stock_on_hand' => 0]);
        $b = Product::factory()->create(['stock_on_hand' => 0]);

        // 2 lines x 100,000 x 99,999.99 is far above the decimal(10,2) ceiling.
        $this->actingAs($admin)->post(route('deliveries.store'), $this->payload($supplier, [
            ['product_id' => $a->id, 'quantity' => 100000, 'unit_cost' => '99999.99'],
            ['product_id' => $b->id, 'quantity' => 100000, 'unit_cost' => '99999.99'],
        ]))->assertRedirect()->assertSessionHasErrors('lines');

        $this->assertSame(0, Delivery::count());
        $this->assertSame(0, $a->fresh()->stock_on_hand);
    }

    public function test_unit_cost_above_the_cap_is_refused(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = Supplier::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($admin)->post(route('deliveries.store'), $this->payload($supplier, [
            ['product_id' => $product->id, 'quantity' => 1, 'unit_cost' => '100000'],
        ]))->assertSessionHasErrors(['lines.0.unit_cost' => 'Line 1: the unit cost can be at most ₱99,999.99.']);
    }

    public function test_the_failing_line_is_marked_for_assistive_tech(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = Supplier::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($admin)->from(route('deliveries.create'))->post(route('deliveries.store'), $this->payload($supplier, [
            ['product_id' => $product->id, 'quantity' => 0, 'unit_cost' => '10'],
        ]))->assertRedirect(route('deliveries.create'));

        $this->actingAs($admin)->get(route('deliveries.create'))
            ->assertOk()
            ->assertSee('id="line-errors"', false)
            ->assertSee('lines.0.quantity');
    }
}
